<?php
defined('BASEPATH') or exit('No direct script access allowed');

// Cron 작업용 컨트롤러. 이 서버 안에서 부른 요청만 받는다 (crontab의 curl, 명령줄 실행)
class Cron_proc extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        // 외부에서 주소를 직접 부르면 403 (알림톡 발송·재등록·정리 작업 보호)
        require_internal_request();
        $this->load->library('common');
        $this->load->model('matchmodel', 'match_model');
        $this->load->model('membermodel', 'member_model');
        $this->load->model('ppuriokatalksettingmodel', 'ppurio_setting_model');
    }

    // 조건 기반 매칭 알림톡 발송 (설정값 기반)
    public function weekly_match_alimtalk()
    {
        // 동시에 두 번 실행되면 같은 건을 중복 발송할 수 있으므로 한 번에 하나만 실행
        if (!$this->_acquireAlimtalkLock('nowjob_match_alimtalk')) {
            echo "이미 실행 중\n";
            return;
        }

        // 1회 실행에 대상 전원을 보내므로 오래 걸릴 수 있다.
        // 실행 시간 제한을 풀고, 호출한 curl이 먼저 끊겨도(echo 중 중단 방지) 끝까지 실행한다.
        set_time_limit(0);
        ignore_user_abort(true);

        $start_time = microtime(true);
        $current_week = date('Y-W'); // 주차 식별자 (YYYY-WW)
        echo "[DEBUG] 매칭 알림톡 시작 - 주차: {$current_week}, 현재시간: " . date('Y-m-d H:i:s') . "\n";

        // 1. PpurioClient 로드
        $ppurioPath = dirname(dirname(APPPATH)) . '/application/common/libraries/PpurioClient.php';
        if (!file_exists($ppurioPath)) {
            echo "❌ PpurioClient 파일 없음: " . $ppurioPath . "\n";
            return;
        }
        require_once($ppurioPath);
        $ppurio = new CI_PpurioClient();
        echo "[DEBUG] PpurioClient 로드 성공\n";

        // 0. 발송 시각 사전 확인: 발송 시각이 아니면 이력서/공고를 읽지 않고 바로 끝낸다 (매분 실행 시 전체 조회 방지)
        $today = date('Y-m-d');
        // 기존 일정(설정 요일·시각) 발송 시각인가
        $regular_due = false;
        foreach (array('usual', 'subs') as $pre_type) {
            $pre_setting = $this->ppurio_setting_model->getSetting($pre_type);
            if (empty($pre_setting)) continue;
            if ($this->_isMatchDayToday($pre_setting['comp_match_days']) && $this->_isAlarmWindowNow($pre_setting['comp_match_alarm1_time'])) {
                $regular_due = true;
            }
            if ($this->_isMatchDayToday($pre_setting['mem_match_days']) && $this->_isAlarmWindowNow($pre_setting['mem_match_alarm1_time'])) {
                $regular_due = true;
            }
        }

        // 격주 발송 주가 아니면 기존 일정 발송은 하지 않는다 (차수 발송은 영향 없음)
        $regular_week = $this->_isRegularSendWeek();
        if (!$regular_week) $regular_due = false;

        // 차수 발송(1~3차) 슬롯 시각인가 (오전 10시 / 오후 3시). 슬롯이 아니면 null
        $stage_slot = $this->_currentStageSlotTime();
        if (!$regular_due && $stage_slot === null) {
            echo "⚠️  발송 대상 시각 아님\n";
            return;
        }

        // 차수 테이블이 아직 없으면 차수 기능을 끄고 기존 일정으로만 보낸다
        $stage_enabled = $this->match_model->hasMatchStageTables();
        if (!$stage_enabled) {
            echo "⚠️  차수 테이블(st_match_stage, st_holiday) 없음 - 기존 일정 발송만 진행\n";
        }
        // 공휴일 목록 (오늘 ~ 30일 뒤: 다음 예정일 계산에 충분한 범위)
        $holiday_map = $stage_enabled ? $this->match_model->getHolidayMap($today, date('Y-m-d', strtotime('+30 days'))) : array();
        // 차수 발송은 평일(주말·공휴일 제외) 슬롯에서만
        $stage_due = $stage_enabled && $stage_slot !== null && $this->_isBusinessDay($today, $holiday_map);
        // 공휴일이면 기존 일정 발송도 하지 않는다 (주말은 설정 요일을 그대로 따른다)
        // 공휴일 표(st_holiday)가 없으면 $holiday_map이 비어 있어 이 검사는 건너뛴다
        if (isset($holiday_map[$today])) $regular_due = false;
        echo "[DEBUG] 기존 일정 발송: " . ($regular_due ? '예' : '아니오') . ", 차수 발송: " . ($stage_due ? "예({$stage_slot})" : '아니오') . "\n";
        if (!$regular_due && !$stage_due) {
            echo "⚠️  발송 대상 시각 아님 (주말·공휴일)\n";
            return;
        }

        // 2. 활성 이력서 조회 (주소 포함) - 광고 동의(Y) + 미응답(빈값) 회원 포함, 거부(N) 제외
        $resumes = $this->match_model->getActiveResumes(true);
        if (empty($resumes)) {
            echo "⚠️  활성 이력서 없음\n";
            return;
        }
        echo "[DEBUG] 활성 이력서: " . count($resumes) . "건\n";

        // 3. 게재 중인 채용공고 조회 (주소 포함) - 광고 동의(Y) + 미응답(빈값) 회원 포함, 거부(N) 제외
        $recruits = $this->match_model->getActiveRecruits(true);
        if (empty($recruits)) {
            echo "⚠️  게재 중인 채용공고 없음\n";
            return;
        }
        echo "[DEBUG] 게재 중인 채용공고: " . count($recruits) . "건\n";

        // 두 설정 타입(usual, subs)에 대해 반복 처리
        $total_sent_corp = 0;
        $total_sent_member = 0;

        // 유료광고(C001~C004)를 사용 중인 공고 번호 (기업의 공고 우선순위용, 실행당 1회만 조회)
        $paid_map = $this->match_model->getPaidRecruitIdxMap();
        echo "[DEBUG] 유료광고 사용 공고: " . count($paid_map) . "건\n";

        // 차수(1~3차) 진행 중인 회원 집합: in_stage = 진행 중 전체, due_now = 지금 보낼 차례
        $empty_sets = array('in_stage' => array(), 'due_now' => array());
        $stage_comp = $stage_enabled ? $this->_buildStageSets('COMP', $recruits, $today) : $empty_sets;
        $stage_mem  = $stage_enabled ? $this->_buildStageSets('MEM', $resumes, $today) : $empty_sets;
        echo "[DEBUG] 차수 진행 중 - 기업: " . count($stage_comp['in_stage']) . "명(지금 대상 " . count($stage_comp['due_now']) . "명), 개인: "
            . count($stage_mem['in_stage']) . "명(지금 대상 " . count($stage_mem['due_now']) . "명)\n";

        // === 차수 발송 (1~3차): 평일 슬롯 시각에, 차례가 된 회원에게만 ===
        if ($stage_due) {
            // 매칭 조건은 usual 설정을 쓴다 (없으면 subs)
            $stage_setting = $this->ppurio_setting_model->getSetting('usual');
            if (empty($stage_setting)) {
                $stage_setting = $this->ppurio_setting_model->getSetting('subs');
            }
            // 이번 슬롯 시작 시각: 이 시각 이후 이미 받은 회원은 다시 보내지 않는다
            $slot_ts = strtotime($today . ' ' . $stage_slot);

            if (!empty($stage_setting) && !empty($stage_comp['due_now'])) {
                // 수신 쪽(공고)은 차례가 된 기업 것만, 대상 쪽(이력서)은 전체
                $stage_recruits = $this->_filterRowsByMember($recruits, $stage_comp['due_now'], true);
                $sent_map_corp = $this->_loadRecentSentMap('COMP');
                $matches = $this->_collectBoundedMatches($resumes, $stage_recruits, $this->_parseConditions($stage_setting['comp_match_cond']), true, $sent_map_corp);
                $sent_corp = $this->_sendCorpAlimtalk($matches, $current_week, $ppurio, $slot_ts, $paid_map,
                    array('done_map' => $stage_comp['due_now'], 'holiday_map' => $holiday_map));
                unset($matches, $sent_map_corp, $stage_recruits);
                echo "[DEBUG] 차수 발송(기업) 완료: {$sent_corp}건\n";
                $total_sent_corp += $sent_corp;
            }

            if (!empty($stage_setting) && !empty($stage_mem['due_now'])) {
                $stage_resumes = $this->_filterRowsByMember($resumes, $stage_mem['due_now'], true);
                $sent_map_mem = $this->_loadRecentSentMap('MEM');
                $matches = $this->_collectBoundedMatches($stage_resumes, $recruits, $this->_parseConditions($stage_setting['mem_match_cond']), false, $sent_map_mem);
                $sent_member = $this->_sendMemberAlimtalk($matches, $current_week, $ppurio, $slot_ts,
                    array('done_map' => $stage_mem['due_now'], 'holiday_map' => $holiday_map));
                unset($matches, $sent_map_mem, $stage_resumes);
                echo "[DEBUG] 차수 발송(개인) 완료: {$sent_member}건\n";
                $total_sent_member += $sent_member;
            }
        }

        // === 기존 일정 발송 (4차~, 기존 회원, 격주): 차수 진행 중인 회원은 수신 쪽에서 뺀다 ===
        $regular_recruits = $this->_filterRowsByMember($recruits, $stage_comp['in_stage'], false);
        $regular_resumes  = $this->_filterRowsByMember($resumes, $stage_mem['in_stage'], false);

        foreach (array('usual', 'subs') as $pks_type) {
            if (!$regular_due) break;
            echo "[DEBUG] === {$pks_type} 설정 처리 시작 ===\n";
            $setting = $this->ppurio_setting_model->getSetting($pks_type);
            if (empty($setting)) {
                echo "⚠️  {$pks_type} 설정 없음\n";
                continue;
            }

            // 기업 매칭 발송 여부 판단
            $comp_match_days = $setting['comp_match_days'];
            $comp_match_alarm1_time = $setting['comp_match_alarm1_time'];
            $comp_due = $this->_isMatchDayToday($comp_match_days) &&
                        $this->_isAlarmWindowNow($comp_match_alarm1_time);
            echo "[DEBUG] 기업 매칭 - 요일: {$comp_match_days}, 시간: {$comp_match_alarm1_time}, 발송 대상: " . ($comp_due ? '예' : '아니오') . "\n";

            // 개인 매칭 발송 여부 판단
            $mem_match_days = $setting['mem_match_days'];
            $mem_match_alarm1_time = $setting['mem_match_alarm1_time'];
            $mem_due = $this->_isMatchDayToday($mem_match_days) &&
                       $this->_isAlarmWindowNow($mem_match_alarm1_time);
            echo "[DEBUG] 개인 매칭 - 요일: {$mem_match_days}, 시간: {$mem_match_alarm1_time}, 발송 대상: " . ($mem_due ? '예' : '아니오') . "\n";

            // 이 타입에서는 둘 다 발송 대상이 아니면 skip
            if (!$comp_due && !$mem_due) {
                echo "[DEBUG] 이 설정에서는 발송 대상 아님\n";
                continue;
            }

            // 기업 매칭 조건 파싱
            // area^nation^sex^age^work^price^work_type
            $comp_cond_arr = $this->_parseConditions($setting['comp_match_cond']);
            echo "[DEBUG] 기업 매칭 조건: " . implode(', ', $comp_cond_arr) . "\n";

            // 개인 매칭 조건 파싱
            $mem_cond_arr = $this->_parseConditions($setting['mem_match_cond']);
            echo "[DEBUG] 개인 매칭 조건: " . implode(', ', $mem_cond_arr) . "\n";

            // 기업 매칭 처리
            if ($comp_due) {
                echo "[DEBUG] 기업 매칭 계산 시작...\n";
                // 최근 발송 이력(수신인별)을 먼저 읽고, 공고마다 "이미 보낸 수 + 한 통에 담는 건수"까지만 후보로 모은다
                $sent_map_corp = $this->_loadRecentSentMap('COMP');
                $matches_for_corp = $this->_collectBoundedMatches($resumes, $regular_recruits, $comp_cond_arr, true, $sent_map_corp);
                echo "[DEBUG] 기업 매칭 후보(공고별 상한 적용): " . count($matches_for_corp) . "건\n";
                // 이번 발송 구간의 시작 시각: 이 시각 이후 이미 받은 기업은 다시 보내지 않는다
                $comp_window_ts = strtotime(date('Y-m-d') . ' ' . $comp_match_alarm1_time);
                $sent_corp = $this->_sendCorpAlimtalk($matches_for_corp, $current_week, $ppurio, $comp_window_ts, $paid_map);
                unset($matches_for_corp, $sent_map_corp);
                echo "[DEBUG] 기업 발송 완료: {$sent_corp}건\n";
                $total_sent_corp += $sent_corp;
            }

            // 개인 매칭 처리
            if ($mem_due) {
                echo "[DEBUG] 개인 매칭 계산 시작...\n";
                $sent_map_mem = $this->_loadRecentSentMap('MEM');
                $matches_for_member = $this->_collectBoundedMatches($regular_resumes, $recruits, $mem_cond_arr, false, $sent_map_mem);
                echo "[DEBUG] 개인 매칭 후보(수신인별 상한 적용): " . count($matches_for_member) . "건\n";
                // 이번 발송 구간의 시작 시각: 이 시각 이후 이미 받은 개인은 다시 보내지 않는다
                $mem_window_ts = strtotime(date('Y-m-d') . ' ' . $mem_match_alarm1_time);
                $sent_member = $this->_sendMemberAlimtalk($matches_for_member, $current_week, $ppurio, $mem_window_ts);
                unset($matches_for_member, $sent_map_mem);
                echo "[DEBUG] 개인 발송 완료: {$sent_member}건\n";
                $total_sent_member += $sent_member;
            }
        }

        // 4. 실행 결과 출력
        $elapsed = round(microtime(true) - $start_time, 2);
        if ($total_sent_corp == 0 && $total_sent_member == 0) {
            echo "⚠️  발송된 건 없음\n";
        } else {
            echo "✅ 매칭 알림톡 발송 완료 - 기업: {$total_sent_corp}건, 개인: {$total_sent_member}건, 소요시간: {$elapsed}초\n";
        }
    }

    /**
     * 기업 대상 매칭 계산
     */
    /**
     * 같은 대상 재발송 금지 기간(일). 이 기간 안에 보낸 대상은 다시 보내지 않는다.
     */
    private function _matchCooldownDays()
    {
        return 30;
    }

    /**
     * 한 통의 알림에 함께 담는 매칭 최대 건수 (수신인 1명 기준)
     */
    private function _matchPerReceiverLimit()
    {
        return 5;
    }

    /**
     * 수신인 한 명에게 매칭 알림을 보내려면 필요한 최소 매칭 건수. 이보다 적으면 이번에는 보내지 않는다
     */
    private function _matchMinSendCount()
    {
        return 3;
    }

    /**
     * 매칭 알림 SMS 발송 사용 여부 (정보형 SMS + 광고 SMS 둘 다 해당)
     * false면 SMS를 보내지 않는다. 알림톡은 영향 없음.
     * 광고 SMS만 받는 미응답 회원은 발송 자체를 건너뛰고 이력도 남기지 않아, 다시 켜면 다음 발송 때 대상이 된다.
     */
    private function _isMatchSmsEnabled()
    {
        return false;
    }

    /**
     * 차수 발송(1~3차) 슬롯 시각. 평일 이 시각에 차례가 된 회원에게 보낸다
     */
    private function _matchStageSlotTimes()
    {
        return array('10:00', '15:00');
    }

    /**
     * 차수 발송 적용 시작 시각. 가장 처음 등록한 공고/이력서가 이 시각 이후인 회원만 1차부터 시작한다
     * (그 전에 등록한 기존 회원은 지금처럼 설정 요일·시각에만 받는다)
     * 운영 반영 시 반영일로 바꾼다
     */
    private function _matchStageStartDate()
    {
        return '2026-12-28 00:00:00';
    }

    /**
     * 차수 발송의 마지막 차수. 이 차수까지 받은 회원은 기존 일정 발송으로 넘어간다
     */
    private function _matchStageLastStep()
    {
        return 3;
    }

    /**
     * 방금 마친 차수 → 다음 차수까지 기다리는 평일 수 (1차 후 3일, 2차 후 5일). 마지막 차수면 null
     */
    private function _matchStageGapDays($done_stage)
    {
        $gaps = array(1 => 3, 2 => 5);
        return isset($gaps[$done_stage]) ? $gaps[$done_stage] : null;
    }

    /**
     * 인접동으로 보는 거리(km): 두 법정동 중심 좌표 사이 직선 거리가 이 값 이내
     */
    private function _matchNearDongKm()
    {
        return 3;
    }

    /**
     * 기존 일정 발송(격주)을 보내는 주인가
     * 기준 월요일($anchor) 주부터 2주마다 발송. 기준 주는 발송 주다. 요일·시각은 설정값을 그대로 쓴다
     */
    private function _isRegularSendWeek()
    {
        $anchor = strtotime('2026-12-28'); // 기준 주의 월요일 (운영 반영 시 확인)
        $this_monday = strtotime('monday this week', strtotime(date('Y-m-d')));
        $weeks = (int)round(($this_monday - $anchor) / (7 * 86400));
        // 음수 주차도 짝수/홀수를 맞게 판정하도록 0과만 비교한다
        return $weeks % 2 === 0;
    }

    /**
     * 평일인가 (주말 아님 + 공휴일 아님)
     * $holiday_map: array('Y-m-d' => true)
     */
    private function _isBusinessDay($date, $holiday_map)
    {
        if ((int)date('N', strtotime($date)) >= 6) return false;
        return !isset($holiday_map[$date]);
    }

    /**
     * 평일만 세어 $days일 뒤 날짜 (주말·공휴일은 세지 않는다)
     */
    private function _addBusinessDays($date, $days, $holiday_map)
    {
        $ts = strtotime($date);
        $left = (int)$days;
        while ($left > 0) {
            $ts = strtotime('+1 day', $ts);
            if ($this->_isBusinessDay(date('Y-m-d', $ts), $holiday_map)) {
                $left--;
            }
        }
        return date('Y-m-d', $ts);
    }

    /**
     * 지금이 차수 발송 슬롯 구간(슬롯 시각부터 10분)이면 그 슬롯 시각, 아니면 null
     */
    private function _currentStageSlotTime()
    {
        foreach ($this->_matchStageSlotTimes() as $slot_time) {
            if ($this->_isAlarmWindowNow($slot_time)) {
                return $slot_time;
            }
        }
        return null;
    }

    /**
     * 행 배열에서 회원 집합에 속한 행만 남기거나($keep = true) 뺀다($keep = false)
     * $mm_set: array(mm_idx => 아무 값)
     */
    private function _filterRowsByMember($rows, $mm_set, $keep)
    {
        if (empty($mm_set)) {
            return $keep ? array() : $rows;
        }
        $result = array();
        foreach ($rows as $row) {
            if (isset($mm_set[$row['mm_idx']]) === $keep) {
                $result[] = $row;
            }
        }
        return $result;
    }

    /**
     * 차수(1~3차) 진행 중인 회원 집합을 만든다
     * $rows: 수신 쪽 활성 행 (기업이면 공고, 개인이면 이력서)
     * 반환: array(
     *   'in_stage' => array(mm_idx => 마친 차수)  진행 중 전체 (기존 일정 발송에서 뺀다)
     *   'due_now'  => array(mm_idx => 마친 차수)  오늘 보낼 차례인 회원
     * )
     */
    private function _buildStageSets($sender_type, $rows, $today)
    {
        $stage_map = $this->match_model->getMatchStageMap($sender_type);
        $last_step = $this->_matchStageLastStep();
        $start_dt = $this->_matchStageStartDate();
        $start_ts = strtotime($start_dt);

        $in_stage = array();
        $due_now = array();

        // 1) 이미 차수 기록이 있는 회원: 마지막 차수 전이면 진행 중, 예정일이 됐으면 오늘 대상
        foreach ($stage_map as $mm_idx => $info) {
            if ($info['stage'] >= $last_step) continue;
            $in_stage[$mm_idx] = $info['stage'];
            if ($info['next_due'] === null || $info['next_due'] <= $today) {
                $due_now[$mm_idx] = $info['stage'];
            }
        }

        // 2) 기록이 없는 회원: 시작 시각 이후 등록 건이 있는 회원만 후보로 추린 뒤, 그것이 첫 등록인지 DB로 확인
        $candidates = array();
        foreach ($rows as $row) {
            $mm_idx = $row['mm_idx'];
            if (isset($stage_map[$mm_idx]) || isset($candidates[$mm_idx])) continue;
            if (strtotime($row['reg_dt']) >= $start_ts) {
                $candidates[$mm_idx] = true;
            }
        }
        if (!empty($candidates)) {
            $new_members = $this->match_model->getFirstRegisteredAfter($sender_type, array_keys($candidates), $start_dt);
            foreach ($new_members as $mm_idx) {
                // 1차 대기 (마친 차수 0)
                $in_stage[$mm_idx] = 0;
                $due_now[$mm_idx] = 0;
            }
        }

        return array('in_stage' => $in_stage, 'due_now' => $due_now);
    }

    /**
     * 법정동코드에서 "같은 시" 키를 구한다 (구가 있는 시의 구끼리 묶는 용도, 지역 4차 기준)
     * 도 지역이고 코드 5번째 자리가 0이 아니면 시 안의 구로 보고 앞 4자리를 키로 쓴다
     * 예: 안산시 단원구 41273, 상록구 41271 → 둘 다 'C:4127'
     * 서울·광역시·세종의 구, 구가 없는 시·군은 null (4차 없음)
     */
    private function _cityKeyFromBcode($bcode)
    {
        // 특별시·광역시·특별자치시 시도 코드: 이곳의 구는 위에 "시"가 따로 없다
        $metro_sido = array('11', '26', '27', '28', '29', '30', '31', '36');
        if (strlen($bcode) < 5) return null;
        if (in_array(substr($bcode, 0, 2), $metro_sido, true)) return null;
        if ($bcode[4] === '0') return null;
        return 'C:' . substr($bcode, 0, 4);
    }

    /**
     * 주소 행 하나의 지역 키 (지역 매칭 1~4차 기준에 쓰는 값)
     * 반환: array(
     *   'dong'    => 법정동코드 앞 8자리(읍면동) 또는 null
     *   'sigungu' => 'B:' + 앞 5자리(시군구) 또는 null
     *   'city'    => 같은 시 키(_cityKeyFromBcode) 또는 null
     *   'text'    => 'T:' + 주소 글자(시도 시군구). 코드 없는 주소와 비교할 때 쓴다
     *                코드가 있는 주소는 $with_text가 true일 때만 채운다 (주소마다 DB 조회가 들어가므로)
     *   'nocode'  => 코드가 없는 주소일 때만 text와 같은 값 (코드 없는 주소 표시)
     * )
     * 코드 없는 주소는 3차에서만 글자로 비교한다: 한쪽이라도 코드가 없으면 양쪽 text가 같을 때 3차로 본다
     */
    private function _rowAreaKeys($row, &$area_cache, $with_text = false)
    {
        $keys = array('dong' => null, 'sigungu' => null, 'city' => null, 'text' => null, 'nocode' => null);
        $bcode = isset($row['ad_bcode']) ? trim((string)$row['ad_bcode']) : '';
        $has_code = $this->_isValidBcode($bcode);

        if ($has_code) {
            $keys['sigungu'] = 'B:' . substr($bcode, 0, 5);
            $keys['city'] = $this->_cityKeyFromBcode($bcode);
            // 읍면동 자리(6~8)가 000이면 시군구까지만 있는 코드라 동 키를 두지 않는다
            if (strlen($bcode) >= 8 && substr($bcode, 5, 3) !== '000') {
                $keys['dong'] = substr($bcode, 0, 8);
            }
        }

        if (!$has_code || $with_text) {
            $text_area = $this->_rowArea($row, $area_cache);
            if ($text_area !== null) {
                $keys['text'] = 'T:' . $text_area;
                if (!$has_code) $keys['nocode'] = $keys['text'];
            }
        }
        return $keys;
    }

    /**
     * 지역 키로 쓸 수 있는 법정동코드인가 (숫자 5자리 이상)
     */
    private function _isValidBcode($bcode)
    {
        return strlen($bcode) >= 5 && ctype_digit($bcode);
    }

    /**
     * 행 목록에 법정동코드가 없는 주소가 하나라도 있는가
     * (있을 때만 전체 행의 주소 글자 키를 만든다. 전부 코드가 있으면 글자 비교용 DB 조회를 하지 않는다)
     */
    private function _hasRowWithoutBcode($rows)
    {
        foreach ($rows as $row) {
            $bcode = isset($row['ad_bcode']) ? trim((string)$row['ad_bcode']) : '';
            if (!$this->_isValidBcode($bcode)) return true;
        }
        return false;
    }

    /**
     * 두 좌표 사이 직선 거리(km, 하버사인 공식)
     */
    private function _distanceKm($lat1, $lng1, $lat2, $lng2)
    {
        $d_lat = deg2rad($lat2 - $lat1);
        $d_lng = deg2rad($lng2 - $lng1);
        $a = sin($d_lat / 2) * sin($d_lat / 2)
           + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($d_lng / 2) * sin($d_lng / 2);
        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * 기준 동의 인접동 목록: 대상 쪽에 실제로 있는 동 가운데 중심 거리가 기준(km) 이내인 동
     * $tgt_dong_index: array(동 코드 => ...) 대상 쪽 동 인덱스 (키만 쓴다)
     * $coord_map: array(동 코드 => array('lat', 'lng')) / $near_cache: 동별 계산 결과 캐시
     * 좌표가 없는 동은 인접동을 구할 수 없어 빈 배열
     */
    private function _nearDongs($dong, $tgt_dong_index, $coord_map, &$near_cache)
    {
        if (isset($near_cache[$dong])) return $near_cache[$dong];

        $near = array();
        if (isset($coord_map[$dong])) {
            $origin = $coord_map[$dong];
            $limit_km = $this->_matchNearDongKm();
            // 위도 1도는 약 111km: 위도 차이만으로 먼 동은 거리 계산 없이 건너뛴다
            $lat_gap = $limit_km / 111.0;
            foreach ($tgt_dong_index as $tgt_dong => $unused) {
                if ($tgt_dong == $dong || !isset($coord_map[$tgt_dong])) continue;
                $tgt = $coord_map[$tgt_dong];
                if (abs($tgt['lat'] - $origin['lat']) > $lat_gap) continue;
                if ($this->_distanceKm($origin['lat'], $origin['lng'], $tgt['lat'], $tgt['lng']) <= $limit_km) {
                    $near[] = $tgt_dong;
                }
            }
        }
        $near_cache[$dong] = $near;
        return $near;
    }

    /**
     * 수신 단위(공고/이력서) 하나의 후보 대상을 지역 단계별로 나눈다
     * 1차: 같은 읍면동 / 2차: 인접동 / 3차: 같은 시군구 / 4차: 같은 시(구가 있는 시만)
     * 한 대상은 가장 앞 단계에만 들어간다
     * $recv_area: array('dong' => array(키 => true), 'sigungu' => ..., 'city' => ...)
     * $tgt_index: array('dong' => array(키 => array(대상 id => true)), 'sigungu' => ..., 'city' => ...)
     * 반환: array(1 => array(대상 id, ...), 2 => ..., 3 => ..., 4 => ...)
     */
    private function _tieredCandidateIds($recv_area, $tgt_index, $coord_map, &$near_cache)
    {
        $tiers = array(1 => array(), 2 => array(), 3 => array(), 4 => array());
        $seen = array();
        $dongs = isset($recv_area['dong']) ? array_keys($recv_area['dong']) : array();

        // 단계별로 넣을 (단계, 대상 id 묶음) 목록을 순서대로 만든다
        $steps = array();
        foreach ($dongs as $dong) {
            if (isset($tgt_index['dong'][$dong])) $steps[] = array(1, $tgt_index['dong'][$dong]);
        }
        foreach ($dongs as $dong) {
            foreach ($this->_nearDongs($dong, $tgt_index['dong'], $coord_map, $near_cache) as $near_dong) {
                $steps[] = array(2, $tgt_index['dong'][$near_dong]);
            }
        }
        // 3차: 같은 시군구(코드) + 코드 없는 주소가 낀 경우의 글자 비교, 4차: 같은 시
        // array(단계, 수신 쪽 키 종류, 대상 쪽 인덱스 종류)
        $key_steps = array(
            array(3, 'sigungu', 'sigungu'),
            array(3, 'nocode', 'text'),    // 수신 쪽 주소에 코드가 없음 → 대상 쪽 전체와 글자로 비교
            array(3, 'text', 'nocode'),    // 대상 쪽 주소에 코드가 없음 → 수신 쪽 글자와 비교
            array(4, 'city', 'city'),
        );
        foreach ($key_steps as $key_step) {
            list($tier, $recv_type, $tgt_type) = $key_step;
            if (!isset($recv_area[$recv_type]) || !isset($tgt_index[$tgt_type])) continue;
            foreach ($recv_area[$recv_type] as $key => $unused) {
                if (isset($tgt_index[$tgt_type][$key])) $steps[] = array($tier, $tgt_index[$tgt_type][$key]);
            }
        }

        foreach ($steps as $step) {
            foreach ($step[1] as $tid => $unused) {
                if (isset($seen[$tid])) continue;
                $seen[$tid] = true;
                $tiers[$step[0]][] = $tid;
            }
        }
        return $tiers;
    }

    /**
     * 최근 N일 이내 발송 이력을 수신인(mm_idx)별로 읽는다 (알림톡 + SMS 이력 합침)
     * 반환: array(mm_idx => array(target_key => true))
     */
    private function _loadRecentSentMap($sender_type)
    {
        $cooldown = $this->_matchCooldownDays();
        $rows = $this->db->query(
            "SELECT receiver_mm_idx, target_key FROM st_match_alimtalk_sent
             WHERE sender_type = ? AND sent_dt >= DATE_SUB(NOW(), INTERVAL ? DAY)
             UNION
             SELECT receiver_mm_idx, target_key FROM st_match_sms_sent
             WHERE sender_type = ? AND sent_dt >= DATE_SUB(NOW(), INTERVAL ? DAY)",
            array($sender_type, $cooldown, $sender_type, $cooldown)
        )->result_array();

        $map = array();
        foreach ($rows as $row) {
            $map[$row['receiver_mm_idx']][(string)$row['target_key']] = true;
        }
        return $map;
    }

    /**
     * 행(주소 1줄)의 지역(시/도 + 시/군/구)을 구한다. 캐시로 DB 조회를 줄인다.
     */
    private function _rowArea($row, &$area_cache)
    {
        // 지번주소가 있으면 지번, 없으면 도로명주소 (기존 그룹화 기준과 동일)
        $addr = (isset($row['ad_jibun']) && $row['ad_jibun'] !== '' && $row['ad_jibun'] !== null)
            ? $row['ad_jibun']
            : (isset($row['ad_addr']) ? $row['ad_addr'] : '');
        if (!isset($area_cache[$addr])) {
            $area_cache[$addr] = $this->_extractAreaSido($addr);
        }
        return $area_cache[$addr];
    }

    /**
     * 수신인 한 명의 후보 묶음(bucket)에 항목을 넣는다.
     * 묶음에는 우선순위가 높은 $limit건만 남긴다. 우선순위: 지역 단계(tier)가 앞선 것 → 등록일이 최신인 것
     * 같은 대상은 한 번만 넣되, 더 앞선 단계로 다시 들어오면 그 단계로 바꾼다.
     * $tier: 지역 단계 (1 같은 동, 2 인접동, 3 같은 시군구, 4 같은 시)
     */
    private function _addBoundedCandidate(&$bucket, $target_id, $resume_row, $recruit_row, $reg_ts, $tier, $limit)
    {
        $item = array('resume' => $resume_row, 'recruit' => $recruit_row, 'reg_ts' => $reg_ts, 'tier' => $tier);

        if (isset($bucket[$target_id])) {
            // 같은 단계면 등록이 더 최신인 것으로 바꾼다 (개인 매칭: 같은 기업의 공고 중 최신 공고를 고른다)
            $cur = $bucket[$target_id];
            if ($tier < $cur['tier'] || ($tier == $cur['tier'] && $reg_ts > $cur['reg_ts'])) {
                $bucket[$target_id] = $item;
            }
            return;
        }

        if (count($bucket) < $limit) {
            $bucket[$target_id] = $item;
            return;
        }

        // 묶음이 가득 찼으면 우선순위가 가장 낮은 항목(가장 뒤 단계, 그중 가장 오래된 것)을 찾는다
        $worst_key = null;
        $worst = null;
        foreach ($bucket as $key => $existing) {
            if ($worst === null
                || $existing['tier'] > $worst['tier']
                || ($existing['tier'] == $worst['tier'] && $existing['reg_ts'] < $worst['reg_ts'])) {
                $worst = $existing;
                $worst_key = $key;
            }
        }
        // 새 항목이 그것보다 우선순위가 높으면 교체
        if ($tier < $worst['tier'] || ($tier == $worst['tier'] && $reg_ts > $worst['reg_ts'])) {
            unset($bucket[$worst_key]);
            $bucket[$target_id] = $item;
        }
    }

    /**
     * 묶음이 $tier보다 앞선 단계 항목만으로 이미 $limit건 찼는가 (찼으면 뒤 단계는 볼 필요가 없다)
     */
    private function _isBucketFullBeforeTier($bucket, $tier, $limit)
    {
        if (count($bucket) < $limit) return false;
        $count = 0;
        foreach ($bucket as $item) {
            if ($item['tier'] < $tier) $count++;
        }
        return $count >= $limit;
    }

    /**
     * 매칭 후보를 수신인별로 상한을 두고 모은다 (메모리 절약용, 결과는 전체 계산과 같음)
     * - 묶음별 상한 = 한 통에 담는 건수(5). 최근 이미 보낸 대상($sent_map)은 여기서 미리 뺀다
     * - 지역 조건이 켜져 있으면 지역 단계 순서로 5건을 채운다. 앞 단계에서 5건이 차면 뒤 단계는 보지 않는다
     *   1차 같은 읍면동(법정동코드 앞 8자리) → 2차 인접동(중심 거리 3km 이내)
     *   → 3차 같은 시군구(앞 5자리) → 4차 같은 시(구가 있는 시만, 앞 4자리)
     * - 묶음 단위: 개인 매칭은 수신인(mm_idx), 기업 매칭은 공고(rc_idx)
     *   (기업은 발송 때 공고 1개를 골라야 하므로 공고마다 후보를 따로 남긴다)
     * - 묶음 안의 칸: 기업 매칭은 이력서(ru_idx), 개인 매칭은 공고를 올린 기업(mm_idx) → 개인 매칭은 같은 기업 공고 1건만 남는다
     * - $is_corp: true면 수신인=기업(공고 쪽), 대상=개인(이력서 쪽)
     * 반환: array(array('resume' => 행, 'recruit' => 행, 'tier' => 지역 단계), ...)
     */
    private function _collectBoundedMatches($resumes, $recruits, $cond_arr, $is_corp, $sent_map)
    {
        $use_area = in_array('area', $cond_arr);

        // 수신 쪽/대상 쪽 행 (기업 매칭: 수신=공고, 대상=이력서 / 개인 매칭: 반대)
        $recv_rows = $is_corp ? $recruits : $resumes;
        $tgt_rows  = $is_corp ? $resumes : $recruits;
        // 한 공고(또는 이력서)가 주소 여러 줄로 여러 행이 되므로, 단위 id로 중복을 없앤다
        $recv_unit_key = $is_corp ? 'rc_idx' : 'ru_idx';
        $tgt_unit_key  = $is_corp ? 'ru_idx' : 'rc_idx';

        // 1) 단위별 첫 행 저장
        $recv_first = array();
        foreach ($recv_rows as $row) {
            $unit = $row[$recv_unit_key];
            if (!isset($recv_first[$unit])) $recv_first[$unit] = $row;
        }
        $tgt_first = array();
        foreach ($tgt_rows as $row) {
            $unit = $row[$tgt_unit_key];
            if (!isset($tgt_first[$unit])) $tgt_first[$unit] = $row;
        }

        // 2) 지역 조건이 켜져 있으면 지역 키 → 대상 목록 인덱스를 만든다 (전체 쌍 비교 대신 같은 지역만 확인)
        //    키 종류: dong(읍면동), sigungu(시군구), city(같은 시)
        $area_cache = array();
        $tgt_index = array('dong' => array(), 'sigungu' => array(), 'city' => array(), 'text' => array(), 'nocode' => array());
        $recv_areas = array();   // 수신 단위 => array(키 종류 => array(키 => true))
        $coord_map = array();    // 법정동 중심 좌표 (인접동 계산용)
        $near_cache = array();   // 동별 인접동 계산 결과
        if ($use_area) {
            // 법정동코드 없는 주소가 하나라도 있으면, 그 주소와 글자로 비교할 수 있게 전체 행의 글자 키도 만든다
            $with_text = $this->_hasRowWithoutBcode($tgt_rows) || $this->_hasRowWithoutBcode($recv_rows);
            foreach ($tgt_rows as $row) {
                foreach ($this->_rowAreaKeys($row, $area_cache, $with_text) as $type => $key) {
                    if ($key !== null) $tgt_index[$type][$key][$row[$tgt_unit_key]] = true;
                }
            }
            foreach ($recv_rows as $row) {
                foreach ($this->_rowAreaKeys($row, $area_cache, $with_text) as $type => $key) {
                    if ($key !== null) $recv_areas[$row[$recv_unit_key]][$type][$key] = true;
                }
            }
            $coord_map = $this->match_model->getDongCoordMap();
        }
        $all_tgt_ids = array_keys($tgt_first);

        // 3) 수신 단위별로 후보를 찾고, 묶음(개인=수신인, 기업=공고)에 상한을 두고 넣는다
        $per_limit = $this->_matchPerReceiverLimit();
        $buckets = array();
        foreach ($recv_first as $unit => $recv_row) {
            // 지역 단계별 후보 (지역 조건이 꺼져 있으면 전체가 1단계)
            if ($use_area) {
                if (!isset($recv_areas[$unit])) continue;
                $tiers = $this->_tieredCandidateIds($recv_areas[$unit], $tgt_index, $coord_map, $near_cache);
            } else {
                $tiers = array(1 => $all_tgt_ids);
            }

            $mm_idx = $recv_row['mm_idx'];
            // 묶음 키: 기업 매칭은 공고 번호, 개인 매칭은 회원 번호
            $bucket_key = $is_corp ? $unit : $mm_idx;
            if (!isset($buckets[$bucket_key])) $buckets[$bucket_key] = array();
            // 이 수신인에게 최근 이미 보낸 대상 (target_key => true)
            $sent_keys = isset($sent_map[$mm_idx]) ? $sent_map[$mm_idx] : array();

            foreach ($tiers as $tier => $cand_ids) {
                if (empty($cand_ids)) continue;
                // 앞 단계만으로 5건이 찼으면 뒤 단계는 확인하지 않는다
                if ($this->_isBucketFullBeforeTier($buckets[$bucket_key], $tier, $per_limit)) break;

                foreach ($cand_ids as $tid) {
                    if (isset($sent_keys[(string)$tid])) continue;

                    $tgt_row = $tgt_first[$tid];
                    if ($is_corp) {
                        $resume_row = $tgt_row;
                        $recruit_row = $recv_row;
                    } else {
                        $resume_row = $recv_row;
                        $recruit_row = $tgt_row;
                    }
                    // 조건 판정은 항상 (이력서, 공고) 순서로 넘긴다
                    if (!$this->_isMatched($resume_row, $recruit_row, $cond_arr)) continue;

                    $reg_ts = (int)strtotime($tgt_row['reg_dt']);
                    // 묶음 안의 키: 기업 매칭은 대상(ru_idx), 개인 매칭은 공고를 올린 기업(mm_idx)이라 같은 기업의 공고는 1건만 남는다
                    $cand_key = $is_corp ? $tid : $tgt_row['mm_idx'];
                    $this->_addBoundedCandidate($buckets[$bucket_key], $cand_key, $resume_row, $recruit_row, $reg_ts, $tier, $per_limit);
                }
            }
        }

        // 4) 묶음을 발송 함수가 쓰는 형태(행 배열)로 펼친다
        $result = array();
        foreach ($buckets as $bucket) {
            foreach ($bucket as $item) {
                $result[] = array('resume' => $item['resume'], 'recruit' => $item['recruit'], 'tier' => $item['tier']);
            }
        }
        return $result;
    }

    private function _calculateCorpMatches($resumes, $recruits, $comp_cond_arr)
    {
        $matches_for_corp = array();

        // 지역 조건이 켜져있으면 → 우선순위 지역 매칭
        if (in_array('area', $comp_cond_arr)) {
            // 이력서를 ru_idx별로 주소 배열로 그룹화
            $resumes_by_ru = $this->_groupResumesByRuIdx($resumes);
            // 공고를 rc_idx별로 주소 배열로 그룹화
            $recruits_by_rc = $this->_groupRecruitsByRcIdx($recruits);

            // 각 공고별로 반복
            foreach ($recruits_by_rc as $rc_idx => $recruit_data) {
                $recruit_main = $recruit_data['recruit'];
                $recruit_matched_resumes = array(); // 이 공고에 매칭된 이력서 ru_idx들

                // 각 이력서별로 반복
                foreach ($resumes_by_ru as $ru_idx => $resume_data) {
                    // 이 공고에 이미 매칭된 이력서면 skip
                    if (in_array($ru_idx, $recruit_matched_resumes)) continue;

                    $resume_main = $resume_data['resume'];
                    // 지역 키 교집합 확인 (bcode 기반, fallback은 텍스트)
                    if (!empty(array_intersect($recruit_data['area_keys'], $resume_data['area_keys']))
                        && $this->_isMatched($resume_main, $recruit_main, $comp_cond_arr)) {
                        $matches_for_corp[] = array(
                            'recruit' => $recruit_main,
                            'resume' => $resume_main
                        );
                        // 이 공고에 매칭된 이력서 기록 (같은 공고에는 한 번만)
                        $recruit_matched_resumes[] = $ru_idx;
                    }
                }
            }
        } else {
            // 지역 조건이 꺼져있으면 → 전체 매칭
            $matches_for_corp = $this->match_model->matchAllPairs($resumes, $recruits, $comp_cond_arr);
            // 형식 변환: resume/recruit 순서를 기업용으로 맞춤
            $formatted = array();
            foreach ($matches_for_corp as $match) {
                $formatted[] = array(
                    'recruit' => $match['recruit'],
                    'resume' => $match['resume']
                );
            }
            $matches_for_corp = $formatted;
        }

        return $matches_for_corp;
    }

    /**
     * 개인 대상 매칭 계산
     */
    private function _calculateMemMatches($resumes, $recruits, $mem_cond_arr)
    {
        $matches_for_member = array();

        // 지역 조건이 켜져있으면 → 우선순위 지역 매칭
        if (in_array('area', $mem_cond_arr)) {
            // 이력서를 ru_idx별로 주소 배열로 그룹화
            $resumes_by_ru = $this->_groupResumesByRuIdx($resumes);
            // 공고를 rc_idx별로 주소 배열로 그룹화
            $recruits_by_rc = $this->_groupRecruitsByRcIdx($recruits);

            // 각 이력서별로 반복
            foreach ($resumes_by_ru as $ru_idx => $resume_data) {
                $resume_main = $resume_data['resume'];
                $resume_matched_recruits = array(); // 이 이력서가 매칭된 공고 rc_idx들

                // 각 공고별로 반복
                foreach ($recruits_by_rc as $rc_idx => $recruit_data) {
                    // 이 이력서가 이미 이 공고에 매칭됨?
                    if (in_array($rc_idx, $resume_matched_recruits)) continue;

                    $recruit_main = $recruit_data['recruit'];
                    // 지역 키 교집합 확인 (bcode 기반, fallback은 텍스트)
                    if (!empty(array_intersect($resume_data['area_keys'], $recruit_data['area_keys']))
                        && $this->_isMatched($resume_main, $recruit_main, $mem_cond_arr)) {
                        $matches_for_member[] = array(
                            'resume' => $resume_main,
                            'recruit' => $recruit_main
                        );
                        // 이 이력서가 이 공고에 매칭됨 기록 (같은 이력서-공고는 한 번만)
                        $resume_matched_recruits[] = $rc_idx;
                    }
                }
            }
        } else {
            // 지역 조건이 꺼져있으면 → 전체 매칭
            $matches_for_member = $this->match_model->matchAllPairs($resumes, $recruits, $mem_cond_arr);
        }

        return $matches_for_member;
    }

    /**
     * 활성 이력서 조회 (주소 포함)
     */
    private function _getActiveResumes()
    {
        return $this->match_model->getActiveResumes();
    }

    /**
     * 게재 중인 채용공고 조회 (주소 포함)
     */
    private function _getActiveRecruits()
    {
        return $this->match_model->getActiveRecruits();
    }

    /**
     * 이력서와 채용공고의 세부 조건 매칭 확인
     * 모든 조건이 일치해야 매칭됨
     */
    private function _isMatched($resume, $recruit, $conditions = null)
    {
        return $this->match_model->isMatched($resume, $recruit, $conditions);
    }

    /**
     * 기업회원에게 매칭 이력서 알림 발송
     * - 기업마다 발송 구간에 메시지 1통, 아직 안 보낸 추천 이력서를 최신순 최대 5건 한꺼번에 기록
     * - 공고가 여러 개면 1개만 기준으로 삼는다: 유료광고 공고 → 최신 등록 순으로, 보낼 이력서가 있는 첫 공고
     * - 광고 동의(Y): 알림톡 + 푸시 + 정보형 SMS / 미응답(빈값): (광고) SMS만
     * $window_start_ts: 이번 발송 구간 시작 시각 / $paid_map: 유료광고 사용 공고 (rc_idx => true)
     * 반환: 발송 성공한 기업 수
     */
    private function _sendCorpAlimtalk($matches, $current_week, $ppurio, $window_start_ts = 0, $paid_map = array(), $stage_ctx = null)
    {
        return $this->_sendMatchNotices($matches, array(
            'stage_ctx'       => $stage_ctx,       // 차수 발송일 때만 값이 있다 (_sendMatchNotices 설명 참고)
            'single_source'   => true,             // 공고 1개의 매칭만 보낸다
            'paid_map'        => $paid_map,        // 유료광고 공고 우선
            'window_start_ts' => $window_start_ts,
            'sender_type'    => 'COMP',     // 수신인 타입 (이력 테이블 sender_type)
            'receiver_side'  => 'recruit',  // 수신인 정보가 들어 있는 쪽
            'target_side'    => 'resume',   // 추천 대상 쪽
            'target_id'      => 'ru_idx',   // 이력의 target_key
            'source_id'      => 'rc_idx',   // 이력의 source_key
            'target_name'    => 'ru_name',  // 푸시에 쓰는 대상 이름
            'label'          => '기업 매칭',
        ), $current_week, $ppurio);
    }

    /**
     * 개인회원에게 매칭 공고 알림 발송
     * - 개인마다 발송 구간에 메시지 1통, 아직 안 보낸 추천 공고를 최신순 최대 5건 한꺼번에 기록
     * - 같은 기업(공고를 올린 mm_idx)의 공고는 1건만 담는다 → 5건은 서로 다른 기업 5곳
     * - 광고 동의(Y): 알림톡 + 푸시 + 정보형 SMS / 미응답(빈값): (광고) SMS만
     * $window_start_ts: 이번 발송 구간 시작 시각
     * 반환: 발송 성공한 개인 수
     */
    private function _sendMemberAlimtalk($matches, $current_week, $ppurio, $window_start_ts = 0, $stage_ctx = null)
    {
        return $this->_sendMatchNotices($matches, array(
            'stage_ctx'       => $stage_ctx,
            'single_source'   => false,
            'paid_map'        => array(),
            'window_start_ts' => $window_start_ts,
            'sender_type'    => 'MEM',
            'receiver_side'  => 'resume',
            'target_side'    => 'recruit',
            'target_id'      => 'rc_idx',
            'source_id'      => 'ru_idx',
            'target_name'    => 'rc_name',
            'label'          => '개인 매칭',
        ), $current_week, $ppurio);
    }

    /**
     * 매칭 알림 공통 발송 (기업/개인)
     * $cfg: _sendCorpAlimtalk / _sendMemberAlimtalk 에서 넘기는 방향 설정
     * $cfg['stage_ctx']: 차수 발송(1~3차)일 때만 넘긴다. 발송에 성공하면 그 회원의 차수를 1 올린다
     *   array('done_map' => array(mm_idx => 마친 차수), 'holiday_map' => 공휴일 목록)
     */
    private function _sendMatchNotices($matches, $cfg, $current_week, $ppurio)
    {
        if (empty($matches)) return 0;

        // 수신인당 한 통에 담을 최대 매칭 건수
        $per_receiver_limit = $this->_matchPerReceiverLimit();
        // 수신인에게 알림을 보내려면 필요한 최소 매칭 건수
        $min_send_count = $this->_matchMinSendCount();
        // 기업 매칭이면 true: 공고 1개의 매칭만 보낸다
        $single_source = !empty($cfg['single_source']);
        // 유료광고 사용 공고 (rc_idx => true)
        $paid_map = isset($cfg['paid_map']) ? $cfg['paid_map'] : array();
        // 이번 발송 구간 시작 시각 (이 시각 이후 이미 받은 수신인은 건너뛴다)
        $window_start_ts = isset($cfg['window_start_ts']) ? (int)$cfg['window_start_ts'] : 0;

        // 1) 수신인(mm_idx)별로 매칭 묶기 + 같은 대상은 한 번만
        //    (기업은 같은 이력서가 여러 공고에 맞을 수 있으므로 공고+대상 조합으로 구분)
        $groups = array();
        foreach ($matches as $match) {
            $receiver = $match[$cfg['receiver_side']];
            $target = $match[$cfg['target_side']];
            $receiver_idx = $receiver['mm_idx'];
            $target_idx = $target[$cfg['target_id']];
            $source_idx = $receiver[$cfg['source_id']];
            $item_key = $single_source ? ($source_idx . '_' . $target_idx) : $target_idx;

            if (!isset($groups[$receiver_idx])) {
                $groups[$receiver_idx] = array('receiver' => $receiver, 'items' => array());
            }
            // 지역 단계 (1 같은 동 ~ 4 같은 시). 값이 없으면 1로 본다
            $tier = isset($match['tier']) ? (int)$match['tier'] : 1;
            // 같은 대상이 이미 있으면 더 앞선 단계일 때만 바꾼다
            if (isset($groups[$receiver_idx]['items'][$item_key]) && $groups[$receiver_idx]['items'][$item_key]['tier'] <= $tier) continue;

            $groups[$receiver_idx]['items'][$item_key] = array(
                'tier'          => $tier,
                'target_idx'    => $target_idx,
                'source_idx'    => $source_idx,
                'target_name'   => $target[$cfg['target_name']],
                'reg_ts'        => strtotime($target['reg_dt']),
                'source_reg_ts' => strtotime($receiver['reg_dt']), // 수신 쪽(공고/이력서) 등록 시각
                'owner_idx'     => $target['mm_idx'],              // 대상 쪽 회원 번호 (개인 매칭: 공고를 올린 기업)
            );
        }

        $sent = 0;
        foreach ($groups as $receiver_idx => $group) {
            $receiver = $group['receiver'];

            // 광고 동의 여부: Y면 정보형(알림톡+푸시+SMS), 빈값/NULL이면 광고형 SMS만, N은 보내지 않음
            $agree_ad = isset($receiver['mm_agree_ad']) ? $receiver['mm_agree_ad'] : '';
            if ($agree_ad === 'N') continue;
            $is_agreed = ($agree_ad === 'Y');

            // 2) 최근 N일 이내 이미 보낸 대상 (알림톡/SMS 이력 둘 다 — 매칭 리스트가 두 테이블을 합쳐 보여주므로 중복 표시 방지)
            $cooldown = $this->_matchCooldownDays();
            $sent_rows = $this->db->query(
                "SELECT target_key, sent_dt FROM st_match_alimtalk_sent
                 WHERE sender_type = ? AND receiver_mm_idx = ? AND sent_dt >= DATE_SUB(NOW(), INTERVAL ? DAY)
                 UNION ALL
                 SELECT target_key, sent_dt FROM st_match_sms_sent
                 WHERE sender_type = ? AND receiver_mm_idx = ? AND sent_dt >= DATE_SUB(NOW(), INTERVAL ? DAY)",
                array($cfg['sender_type'], $receiver_idx, $cooldown,
                      $cfg['sender_type'], $receiver_idx, $cooldown)
            )->result_array();
            $sent_keys = array();
            $already_in_window = false; // 이번 발송 구간에 이미 받은 수신인인가
            foreach ($sent_rows as $row) {
                $sent_keys[(string)$row['target_key']] = true;
                if ($window_start_ts > 0 && strtotime($row['sent_dt']) >= $window_start_ts) {
                    $already_in_window = true;
                }
            }
            // 크론이 발송 구간(10분) 동안 매분 다시 돌기 때문에, 이미 한 통 받은 수신인은 건너뛴다
            // (이 확인이 없으면 실행될 때마다 남은 매칭이 새 메시지로 또 나간다)
            if ($already_in_window) continue;

            // 3) 안 보낸 것만 추린다
            $items = array();
            foreach ($group['items'] as $item) {
                if (!isset($sent_keys[(string)$item['target_idx']])) {
                    $items[] = $item;
                }
            }
            if (empty($items)) continue;

            // 3-0) 개인 매칭: 같은 기업(공고를 올린 mm_idx)의 공고는 1건만 남긴다 (지역 단계 앞선 것 → 최신 공고)
            //      안 보낸 것만 추린 뒤에 고르므로, 최근 보낸 공고는 건너뛰고 같은 기업의 다른 공고가 대신 들어갈 수 있다
            if (!$single_source) {
                $by_owner = array();
                foreach ($items as $item) {
                    $owner = $item['owner_idx'];
                    if (!isset($by_owner[$owner])
                        || $item['tier'] < $by_owner[$owner]['tier']
                        || ($item['tier'] == $by_owner[$owner]['tier'] && $item['reg_ts'] > $by_owner[$owner]['reg_ts'])) {
                        $by_owner[$owner] = $item;
                    }
                }
                $items = array_values($by_owner);
            }

            // 3-1) 기업: 공고 1개만 고른다 (유료광고 공고 → 최신 등록 순, 보낼 대상이 남아 있는 첫 공고)
            if ($single_source) {
                $best = null;
                foreach ($items as $item) {
                    $cand = array(
                        'source_idx' => $item['source_idx'],
                        'paid'       => isset($paid_map[$item['source_idx']]) ? 1 : 0,
                        'reg_ts'     => (int)$item['source_reg_ts'],
                    );
                    if ($best === null
                        || $cand['paid'] > $best['paid']
                        || ($cand['paid'] == $best['paid'] && $cand['reg_ts'] > $best['reg_ts'])
                        || ($cand['paid'] == $best['paid'] && $cand['reg_ts'] == $best['reg_ts'] && $cand['source_idx'] > $best['source_idx'])) {
                        $best = $cand;
                    }
                }
                $picked = array();
                foreach ($items as $item) {
                    if ($item['source_idx'] == $best['source_idx']) {
                        $picked[] = $item;
                    }
                }
                $items = $picked;
                echo "[DEBUG] [{$cfg['label']}] 수신 mm_idx={$receiver_idx}, 기준 공고 rc_idx={$best['source_idx']}, 유료=" . ($best['paid'] ? 'Y' : 'N') . "\n";
            }

            // 3-1-1) 새로 보낼 매칭이 최소 건수(3건) 미만이면 이번에는 보내지 않는다
            //        기록도 남기지 않으므로 다음 발송 때 매칭이 쌓이면 다시 검토된다
            if (count($items) < $min_send_count) {
                echo "[DEBUG] [{$cfg['label']}] 수신 mm_idx={$receiver_idx}, 매칭 " . count($items) . "건 - 최소 {$min_send_count}건 미만이라 발송 안 함\n";
                continue;
            }

            // 3-2) 지역 단계가 앞선 것 → 최신순으로 최대 5건
            usort($items, function ($a, $b) {
                if ($a['tier'] != $b['tier']) return ($a['tier'] < $b['tier']) ? -1 : 1;
                if ($a['reg_ts'] == $b['reg_ts']) return 0;
                return ($a['reg_ts'] > $b['reg_ts']) ? -1 : 1;
            });
            $items = array_slice($items, 0, $per_receiver_limit);
            $first = $items[0];

            // 지역 단계별 건수 (예: 1차 2건, 2차 2건, 3차 1건)
            $tier_counts = array();
            foreach ($items as $item) {
                $tier_counts[$item['tier']] = isset($tier_counts[$item['tier']]) ? $tier_counts[$item['tier']] + 1 : 1;
            }
            $tier_text = array();
            foreach ($tier_counts as $tier_no => $tier_cnt) {
                $tier_text[] = "{$tier_no}차 {$tier_cnt}건";
            }
            echo "[DEBUG] [{$cfg['label']}] 수신 mm_idx={$receiver_idx}, 동의=" . ($is_agreed ? 'Y' : '빈값') . ", 기록 대상 " . count($items) . "건 (지역 " . implode(', ', $tier_text) . ")\n";

            // 4) 발송
            $sms = $this->_buildMatchSms($cfg['sender_type'], !$is_agreed, $first['target_idx'], count($items));

            if ($is_agreed) {
                // 동의 회원: 기존 알림톡
                if ($cfg['sender_type'] === 'COMP') {
                    $result = $ppurio->sendCorporateAlimtalk($receiver['mm_phone'], array(), array());
                } else {
                    $result = $ppurio->sendPersonalAlimtalk($receiver['mm_phone'], array(), array());
                }
                $ok = isset($result['ok']) && $result['ok'] === true;
                echo "[DEBUG] [{$cfg['label']}] 알림톡 ok=" . ($ok ? 'true' : 'false') . ", error=" . (isset($result['error']) ? $result['error'] : 'N/A') . "\n";
                if ($ok) {
                    $this->_insertMatchSent('st_match_alimtalk_sent', $cfg['sender_type'], $receiver_idx, $items, $current_week);
                    $this->_advanceMatchStageIfNeeded($cfg, $receiver_idx);
                    $sent++;

                    // AI 매칭 PUSH 알림 1건 (1건이면 상세 화면, 2건 이상이면 매칭 목록 화면으로 연결)
                    sendMatchPush($receiver_idx, $cfg['sender_type'], $first['target_name'], $first['target_idx'], count($items));

                    // 정보형 SMS 추가 발송 (결과는 st_sms_send_list에 기록, 실패해도 알림톡 성공은 유지)
                    if ($this->_isMatchSmsEnabled()) {
                        $sms_result = $this->common->sendNotificationSms($receiver['mm_phone'], $sms['msg'], 'LMS', $sms['subject']);
                        echo "[DEBUG] [{$cfg['label']}] 정보형 SMS code=" . (isset($sms_result['code']) ? $sms_result['code'] : 'N/A') . "\n";
                    } else {
                        echo "[DEBUG] [{$cfg['label']}] 정보형 SMS 중단 상태 - 발송 안 함\n";
                    }
                }
            } else {
                // 미응답 회원: (광고) SMS만 - SMS 중단 상태면 보내지도 기록하지도 않고 넘어간다
                if (!$this->_isMatchSmsEnabled()) {
                    echo "[DEBUG] [{$cfg['label']}] 광고 SMS 중단 상태 - 수신인 mm_idx={$receiver_idx} 건너뜀\n";
                    continue;
                }
                $sms_result = $this->common->sendNotificationSms($receiver['mm_phone'], $sms['msg'], 'LMS', $sms['subject']);
                $ok = isset($sms_result['code']) && $sms_result['code'] === '00';
                echo "[DEBUG] [{$cfg['label']}] 광고 SMS code=" . (isset($sms_result['code']) ? $sms_result['code'] : 'N/A') . "\n";

                if ($ok) {
                    $this->_insertMatchSent('st_match_sms_sent', $cfg['sender_type'], $receiver_idx, $items, $current_week);
                    $this->_advanceMatchStageIfNeeded($cfg, $receiver_idx);
                    $sent++;
                }
            }

            // API 과부하 방지
            usleep(100000); // 0.1초
        }

        return $sent;
    }

    /**
     * 차수 발송(1~3차)이면 발송에 성공한 회원의 차수를 1 올리고 다음 예정일을 기록한다
     * 기존 일정 발송·테스트 발송은 $cfg['stage_ctx']가 없어 아무 일도 하지 않는다
     */
    private function _advanceMatchStageIfNeeded($cfg, $receiver_idx)
    {
        if (empty($cfg['stage_ctx'])) return;

        $ctx = $cfg['stage_ctx'];
        // 방금 마친 차수 = 이전에 마친 차수 + 1
        $done_stage = (isset($ctx['done_map'][$receiver_idx]) ? (int)$ctx['done_map'][$receiver_idx] : 0) + 1;
        // 다음 차수 예정일: 오늘부터 평일만 세어 N일 뒤. 마지막 차수면 null
        $gap_days = $this->_matchStageGapDays($done_stage);
        $next_due = ($gap_days === null) ? null : $this->_addBusinessDays(date('Y-m-d'), $gap_days, $ctx['holiday_map']);

        $this->match_model->advanceMatchStage($cfg['sender_type'], $receiver_idx, $next_due);
        echo "[DEBUG] [{$cfg['label']}] 차수 기록 mm_idx={$receiver_idx}, {$done_stage}차 완료, 다음 예정일=" . ($next_due === null ? '없음(기존 일정으로 전환)' : $next_due) . "\n";
    }

    /**
     * 매칭 발송 이력 기록 (알림톡/SMS 이력 테이블 공통)
     * $table: 'st_match_alimtalk_sent' 또는 'st_match_sms_sent' (내부 고정값만 전달)
     */
    private function _insertMatchSent($table, $sender_type, $receiver_idx, $items, $current_week)
    {
        foreach ($items as $item) {
            $this->db->query(
                "INSERT INTO {$table}
                 (sender_type, receiver_mm_idx, target_key, source_key, sent_week, sent_dt, read_yn)
                 VALUES (?, ?, ?, ?, ?, NOW(), 'N')
                 ON DUPLICATE KEY UPDATE sent_dt = NOW(), read_yn = 'N'",
                array($sender_type, $receiver_idx, $item['target_idx'], $item['source_idx'], $current_week)
            );
        }
    }

    /**
     * 매칭 알림 SMS 내용 만들기
     * $is_ad: true면 미응답 회원용 (광고) 형식, false면 동의 회원용 정보형
     * $item_count: 이번에 기록되는 매칭 건수 (2건 이상이면 매칭 리스트로 연결)
     * 반환: array('msg' => 본문, 'subject' => LMS 제목)
     */
    private function _buildMatchSms($sender_type, $is_ad, $target_idx, $item_count)
    {
        $base_url = rtrim($this->config->item('app_base_url') ?: base_url(), '/');
        $is_corp = ($sender_type === 'COMP');
        // 본문 문구 (동의/미응답 회원 공통)
        $body = $is_corp ? '추천인재가 매칭되었습니다.' : '추천공고가 매칭되었습니다.';

        if ($item_count > 1) {
            // 여러 건: 앱 브릿지 → 매칭 목록 (브릿지 파라미터 없음)
            $link = $base_url . ($is_corp ? '/alimtalk/send_match_corp_bridge' : '/alimtalk/send_match_per_bridge');
            $button = $is_corp ? '[추천인재 보러가기]' : '[추천공고 보러가기]';
        } else {
            // 1건: 앱 브릿지 → 추천 상세 (ru_idx / rc_idx 전달)
            $link = $base_url . ($is_corp ? '/alimtalk/send_match_corp_bridge?ru_idx=' : '/alimtalk/send_match_per_bridge?rc_idx=') . (int)$target_idx;
            $button = $is_corp ? '[이력서 바로가기]' : '[채용공고 바로가기]';
        }

        if (!$is_ad) {
            // 동의 회원: [나우잡] 머리말 / 제목 / 본문 / 버튼 문구 / 링크
            return array(
                'msg'     => "[나우잡]\nNowJob AI 매칭\n" . $body . "\n\n" . $button . "\n" . $link,
                'subject' => '[나우잡] AI 매칭 알림',
            );
        }

        // 미응답 회원: (광고) 표시 + 080 수신거부 ([Web발신]은 통신사가 붙이므로 넣지 않음)
        return array(
            'msg'     => "(광고)\n[나우잡]\nNowJob AI 매칭\n" . $body . "\n\n" . $button . "\n" . $link . "\n무료거부 0808100095",
            'subject' => '(광고)[나우잡] AI 매칭',
        );
    }

    // 전날 등록된 추천인재 프로모션 발송 로그 수집
    // crontab: 0 4 * * * curl -s http://도메인/cron_proc/collect_promotion_send_log > /dev/null 2>&1
    public function collect_promotion_send_log()
    {
        // 어제 날짜로 조회
        $target_date = date('Y-m-d', strtotime('-1 day'));
       
        // 테스트: 오늘 날짜로 조회하기
       // $target_date = date('Y-m-d');
       
       // 1. 전날 등록된 M001(추천인재등록) 프로모션 조회
        $promotions = $this->db->query("
            SELECT p.pm_idx, p.rc_idx, r.ru_name, r.ru_idx
            FROM st_promotion p
            INNER JOIN st_resume r ON p.rc_idx = r.ru_idx
            WHERE p.pm_code = 'M001'
              AND DATE(p.reg_dt) = ?
              AND p.pm_status != 'C'
        ", array($target_date))->result_array();

        if (empty($promotions)) {
            echo "발송 대상 프로모션 없음 (날짜: {$target_date})\n";
            return;
        }

        echo "수집 대상 프로모션: " . count($promotions) . "건\n";

        // 2. 발송 대상 기업회원 조회 (기업명 포함)
        $companies = $this->db->query("
            SELECT mm_idx, mm_comp_name, mm_phone
            FROM st_member
            WHERE mm_type = 'COMP'
              AND mm_status = 'Y'
              AND mm_agree_ad = 'Y'
              AND alarm_adv = 'Y'
              AND mm_phone != ''
        ")->result_array();

        if (empty($companies)) {
            echo "발송 대상 기업회원 없음\n";
            return;
        }

        echo "발송 대상 기업회원: " . count($companies) . "개\n";

        // 기업명 배열 생성
        $comp_names = array_map(function($company) {
            return $company['mm_comp_name'];
        }, $companies);

        // 3. 각 프로모션별로 로그 기록
        $logged_count = 0;
        foreach ($promotions as $promo) {
            try {
                $this->db->query(
                    "INSERT INTO st_ppurio_send_log (pm_idx, ru_idx, ru_name, send_date, comp_count, comp_names, alarm_adv_count, reg_dt)
                     VALUES (?, ?, ?, ?, ?, ?, ?, NOW())",
                    array(
                        $promo['pm_idx'],
                        $promo['ru_idx'],
                        isset($promo['ru_name']) ? $promo['ru_name'] : '',
                        $target_date,
                        count($companies),
                        json_encode($comp_names),
                        count($companies)
                    )
                );
                $logged_count++;
            } catch (Exception $e) {
                echo "로그 기록 오류 (pm_idx: " . $promo['pm_idx'] . "): " . $e->getMessage() . "\n";
                continue;
            }
        }

        echo "완료 - 로그 기록 건수: {$logged_count}\n";
    }

    // 헬퍼: 지금이 설정된 알림 시각부터 재시도 구간(10분) 안에 있는가
    // 크론은 매 분 호출되므로 구간 안에서 여러 번 실행된다. 성공 건은 각 발송 이력 테이블로 중복 발송을 막는다
    private function _isAlarmWindowNow($time_str) {
        if ($time_str === '' || $time_str === null) {
            return false;
        }

        $alarm_ts = strtotime(date('Y-m-d') . ' ' . $time_str);
        if ($alarm_ts === false) {
            return false;
        }

        // 재시도 구간: 알림 시각부터 10분(600초)
        $now_ts = time();
        return $now_ts >= $alarm_ts && $now_ts < $alarm_ts + 600;
    }

    // 헬퍼: MySQL 잠금(GET_LOCK)을 잡는다. 다른 실행이 이미 잡고 있으면 false
    // 잠금은 이 요청(DB 연결)이 끝나면 자동으로 풀린다
    private function _acquireAlimtalkLock($lock_name) {
        $lock_row = $this->db->query("SELECT GET_LOCK(?, 0) AS got_lock", array($lock_name))->row_array();
        return !empty($lock_row) && $lock_row['got_lock'] == 1;
    }

    // 헬퍼: 오늘이 설정된 매칭요일에 포함되는가
    private function _isMatchDayToday($days_str) {
        if ($days_str === '' || $days_str === null) {
            return false;
        }
        $today = strtoupper(date('D')); // Mon → MON
        return in_array($today, explode('^', $days_str));
    }

    // 헬퍼: 문자열을 배열로 변환 (^ 구분자)
    private function _parseConditions($cond_str) {
        if ($cond_str === '' || $cond_str === null) {
            return array();
        }
        return explode('^', $cond_str);
    }

    // 지원/제안 접수 알림톡 배치 발송 (크론은 매 분 호출, 실제 발송은 설정 시각 구간에서만)
    public function send_request_alimtalk()
    {
        // 동시에 두 번 실행되면 같은 건을 중복 발송할 수 있으므로 한 번에 하나만 실행
        if (!$this->_acquireAlimtalkLock('nowjob_request_alimtalk')) {
            echo "이미 실행 중\n";
            return;
        }

        // 평일(월~금)만 처리 - 크론은 매일 고정시각 호출, 여기서 요일 필터링
        if ((int)date('N') >= 6) { //월요일은 1, 화요일은 2, 수요일은 3, 목요일은 4, 금요일은 5, 토요일은 6, 일요일은 7
            echo "주말 - 발송 대상 아님\n";
            return;
        }

        $ppurioPath = dirname(dirname(APPPATH)) . '/application/common/libraries/PpurioClient.php';
        if (!file_exists($ppurioPath)) {
            echo "PpurioClient 파일 없음\n";
            return;
        }
        require_once($ppurioPath);
        $ppurio = new CI_PpurioClient();

        $total_sent = 0;
        foreach (array('usual', 'subs') as $pks_type) {
            $setting = $this->ppurio_setting_model->getSetting($pks_type);
            if (empty($setting)) continue;

            // RECRUIT(지원) → 채용공고 소유자(기업)에게
            $total_sent += $this->_sendRequestBatch('RECRUIT', $setting['comp_request_alarm1_time'], $setting['comp_request_alarm2_time'], $ppurio);
            // RESUME(제안) → 이력서 소유자(개인)에게
            $total_sent += $this->_sendRequestBatch('RESUME', $setting['mem_request_alarm1_time'], $setting['mem_request_alarm2_time'], $ppurio);
        }

        if ($total_sent == 0) {
            echo "발송 대상 없음\n";
        } else {
            echo "완료 - 발송 건수: {$total_sent}\n";
        }
    }

    // 배치 발송 헬퍼: 시간창 계산 + 대상 조회 + 발송 처리
    private function _sendRequestBatch($mq_type, $alarm1_time, $alarm2_time, $ppurio)
    {
        $is_alarm1 = $this->_isAlarmWindowNow($alarm1_time);
        $is_alarm2 = $this->_isAlarmWindowNow($alarm2_time);
        if (!$is_alarm1 && !$is_alarm2) return 0;

        if ($is_alarm1) {
            // 오전 배치: 직전 영업일 alarm2_time ~ 오늘 alarm1_time
            $window_start = $this->_getPrevBusinessDay(date('Y-m-d')) . ' ' . $alarm2_time . ':00';
            $window_end   = date('Y-m-d') . ' ' . $alarm1_time . ':00';
        } else {
            // 오후 배치: 오늘 alarm1_time ~ 오늘 alarm2_time
            $window_start = date('Y-m-d') . ' ' . $alarm1_time . ':00';
            $window_end   = date('Y-m-d') . ' ' . $alarm2_time . ':00';
        }

        $rows = $this->db->query(
            "SELECT r.mq_idx, r.mm_idx, r.rc_idx, r.ru_idx
             FROM st_member_request r
             INNER JOIN st_member sm ON sm.mm_idx = r.mm_idx AND sm.mm_status = 'Y' /* 요청 보낸 사람이 탈퇴했으면 알림 안 보냄 */
             LEFT JOIN st_request_alimtalk_sent s ON s.mq_idx = r.mq_idx
             WHERE r.mq_type = ?
               AND r.reg_dt >= ?
               AND r.reg_dt < ?
               AND s.ras_idx IS NULL",
            array($mq_type, $window_start, $window_end)
        )->result_array();

        if (empty($rows)) return 0;

        return $mq_type == 'RECRUIT'
            ? $this->_processRecruitRequestAlimtalk($rows, $ppurio)
            : $this->_processResumeRequestAlimtalk($rows, $ppurio);
    }

    // 직전 영업일(평일) 계산
    private function _getPrevBusinessDay($date_str)
    {
        $timestamp = strtotime($date_str);
        do {
            $timestamp = strtotime('-1 day', $timestamp);
        } while ((int)date('N', $timestamp) >= 6);
        return date('Y-m-d', $timestamp);
    }

    // 지원(RECRUIT) 알림톡 발송 + 이력 기록
    private function _processRecruitRequestAlimtalk($rows, $ppurio)
    {
        $sent = 0;
        foreach ($rows as $row) {
            try {
                $recruit_info = $this->db->query(
                    "SELECT mm_idx, rc_comp_name, rc_phone FROM st_recruit WHERE rc_idx = ? AND rc_status = 'Y' AND rc_show_yn = 'Y'",
                    array($row['rc_idx'])
                )->row_array();
                if (!$recruit_info) continue;

                // 공고 주인(받는 기업)이 탈퇴(N/H)·정지 등 정상 회원이 아니면 발송하지 않음
                $recruit_owner = agencyMemInfo($this->member_model->getMember(array("mm_idx" => $recruit_info["mm_idx"])), $recruit_info);
                if (!$recruit_owner || $recruit_owner["mm_status"] != "Y" || empty($recruit_owner["mm_phone"])) continue;

                $company_name = !empty($recruit_owner["mm_comp_name"]) ? $recruit_owner["mm_comp_name"] : "";
                echo "[DEBUG] [지원 알림] sendUnreadNotificationAlimtalk 호출 - phone=" . $recruit_owner["mm_phone"] . ", company_name=" . $company_name . "\n";
                $result = $ppurio->sendUnreadNotificationAlimtalk(
                    $recruit_owner["mm_phone"],
                    array(),
                    array("name" => $company_name)
                );
                echo "[DEBUG] [지원 알림] API 응답 - ok=" . (isset($result['ok']) ? ($result['ok'] ? 'true' : 'false') : 'N/A') . ", error=" . (isset($result['error']) ? $result['error'] : 'N/A') . "\n";

                if (isset($result['ok']) && $result['ok'] === true) {
                    $this->db->query(
                        "INSERT IGNORE INTO st_request_alimtalk_sent (mq_idx, mq_type, sent_dt) VALUES (?, 'RECRUIT', NOW())",
                        array($row['mq_idx'])
                    );
                    $sent++;
                }
            } catch (Exception $e) {
                //log_message('error', '[PPURIO][send_request_alimtalk][RECRUIT] mq_idx=' . $row['mq_idx'] . ' ' . $e->getMessage());
            }
            usleep(100000);
        }
        return $sent;
    }

    // 제안(RESUME) 알림톡 발송 + 이력 기록
    private function _processResumeRequestAlimtalk($rows, $ppurio)
    {
        $sent = 0;
        foreach ($rows as $row) {
            try {
                // 비공개(탈퇴 시 ru_show_yn='N')된 이력서는 발송하지 않음
                $target_resume = $this->member_model->getResume(array("ru_idx" => $row['ru_idx']));
                if (!$target_resume || $target_resume["ru_show_yn"] != "Y") continue;

                // 이력서 주인(받는 개인)이 탈퇴(N/H)·정지 등 정상 회원이 아니면 발송하지 않음
                $target_member = $this->member_model->getMember(array("mm_idx" => $target_resume["mm_idx"]));
                if (!$target_member || $target_member["mm_status"] != "Y" || empty($target_member["mm_phone"])) continue;

                $candidate_name = !empty($target_member["mm_name"]) ? $target_member["mm_name"] : "";
                echo "[DEBUG] [제안 알림] sendPersonalUnreadNotificationAlimtalk 호출 - phone=" . $target_member["mm_phone"] . ", member_name=" . $candidate_name . "\n";
                $result = $ppurio->sendPersonalUnreadNotificationAlimtalk(
                    $target_member["mm_phone"],
                    array(),
                    array("name" => $candidate_name)
                );
                echo "[DEBUG] [제안 알림] API 응답 - ok=" . (isset($result['ok']) ? ($result['ok'] ? 'true' : 'false') : 'N/A') . ", error=" . (isset($result['error']) ? $result['error'] : 'N/A') . "\n";

                if (isset($result['ok']) && $result['ok'] === true) {
                    $this->db->query(
                        "INSERT IGNORE INTO st_request_alimtalk_sent (mq_idx, mq_type, sent_dt) VALUES (?, 'RESUME', NOW())",
                        array($row['mq_idx'])
                    );
                    $sent++;
                }
            } catch (Exception $e) {
                //log_message('error', '[PPURIO][send_request_alimtalk][RESUME] mq_idx=' . $row['mq_idx'] . ' ' . $e->getMessage());
            }
            usleep(100000);
        }
        return $sent;
    }

    /**
     * 이력서를 ru_idx별로 지역 키 배열로 그룹화
     * ad_bcode가 있으면 시군구 5자리 bcode 키(B:), 없으면 텍스트 추출 키(T:) 사용
     */
    private function _groupResumesByRuIdx($resumes)
    {
        $grouped = array();
        $area_cache = array();

        foreach ($resumes as $resume) {
            $ru_idx = $resume['ru_idx'];
            if (!isset($grouped[$ru_idx])) {
                $grouped[$ru_idx] = array(
                    'resume' => $resume,
                    'area_keys' => array(),
                    'area_info' => array()  // 지역 단계 판정용: array(키 종류 => array(키 => true))
                );
            }
            foreach ($this->_rowAreaKeys($resume, $area_cache, true) as $type => $area_key) {
                if ($area_key !== null) $grouped[$ru_idx]['area_info'][$type][$area_key] = true;
            }
            $grouped[$ru_idx]['area_info']['addr'][$this->_rowAddrLabel($resume)] = true; // 테스트 출력용 주소 글자
            $key = $this->_addrToAreaKey($resume);
            if ($key !== null && !in_array($key, $grouped[$ru_idx]['area_keys'])) {
                $grouped[$ru_idx]['area_keys'][] = $key;
            }
        }

        return $grouped;
    }

    /**
     * 공고를 rc_idx별로 지역 키 배열로 그룹화
     * ad_bcode가 있으면 시군구 5자리 bcode 키(B:), 없으면 텍스트 추출 키(T:) 사용
     */
    private function _groupRecruitsByRcIdx($recruits)
    {
        $grouped = array();
        $area_cache = array();

        foreach ($recruits as $recruit) {
            $rc_idx = $recruit['rc_idx'];
            if (!isset($grouped[$rc_idx])) {
                $grouped[$rc_idx] = array(
                    'recruit' => $recruit,
                    'area_keys' => array(),
                    'area_info' => array()  // 지역 단계 판정용: array(키 종류 => array(키 => true))
                );
            }
            foreach ($this->_rowAreaKeys($recruit, $area_cache, true) as $type => $area_key) {
                if ($area_key !== null) $grouped[$rc_idx]['area_info'][$type][$area_key] = true;
            }
            $grouped[$rc_idx]['area_info']['addr'][$this->_rowAddrLabel($recruit)] = true; // 테스트 출력용 주소 글자
            $key = $this->_addrToAreaKey($recruit);
            if ($key !== null && !in_array($key, $grouped[$rc_idx]['area_keys'])) {
                $grouped[$rc_idx]['area_keys'][] = $key;
            }
        }

        return $grouped;
    }

    /**
     * 주소 행에서 지역 비교 키 생성
     * ad_bcode가 있으면 시군구 5자리 prefix 사용 (B: 접두사로 텍스트 키와 충돌 방지)
     * ad_bcode가 없으면 _extractAreaSido 텍스트 결과 (T: 접두사, DB 쿼리 fallback)
     * 주소 자체가 없으면 null 반환
     */
    private function _addrToAreaKey(array $row): ?string
    {
        if (!empty($row['ad_bcode'])) {
            return 'B:' . substr((string)$row['ad_bcode'], 0, 5);
        }
        $addr = !empty($row['ad_jibun']) ? $row['ad_jibun'] : ($row['ad_addr'] ?? '');
        if ($addr === '') return null;
        $extracted = $this->_extractAreaSido($addr);
        return $extracted !== null ? 'T:' . $extracted : null;
    }

    /**
     * 주소에서 광역시도 + 시군구 추출 (2단어)
     * "경기도 안산시 단원구 773-7" → "경기도 안산시"
     * "서울특별시 강남구 역삼동" → "서울특별시 강남구"
     * 약칭 정규화: "인천시" → "인천광역시"
     * 주소가 없으면 null 반환 (빈 값끼리 오매칭되는 것을 방지하기 위해 ''이 아닌 null 사용)
     */
    private function _extractAreaSido($addr)
    {
        if (empty($addr)) return null;

        $parts = explode(' ', trim($addr));

        // 광역시 약칭 정규화 (약칭 → 정식명)
        $sido_alias = array(
            '인천시' => '인천광역시',
            '대구시' => '대구광역시',
            '광주시' => '광주광역시',
            '대전시' => '대전광역시',
            '부산시' => '부산광역시',
            '울산시' => '울산광역시',
            '서울시' => '서울특별시',
            '세종시' => '세종특별자치시',
            '제주시' => '제주특별자치도'
            
        );

        if (isset($sido_alias[$parts[0]])) {
            $parts[0] = $sido_alias[$parts[0]];
        }

        // 첫 번째 단어가 시/도인지 확인
        if (!empty($parts[0])) {
            $this->db->select('sido_name');
            $this->db->where('sido_name', $parts[0]);
            $this->db->where('step', 1);
            $this->db->limit(1);
            $result = $this->db->get('location_data')->row_array();

            if ($result) {
                // 시/도 + 두 번째 단어(시/군/구) 반환
                if (!empty($parts[1])) {
                    return $parts[0] . ' ' . $parts[1];
                } else {
                    return $parts[0];
                }
            }
        }

        // sido를 찾지 못한 경우 처음 두 단어 반환 또는 첫 단어만 반환
        if (count($parts) >= 2) {
            return $parts[0] . ' ' . $parts[1];
        }
        return $parts[0];
    }

    // 델피콤 쪽에서 자체 만료된(로컬에서 갱신하지 않은) 가상번호를 IDLE로 회수
    // crontab: 0 5 * * * curl -s https://nowjob.co.kr/cron_proc/release_expired_virtual_numbers > /dev/null 2>&1
    public function release_expired_virtual_numbers()
    {
        $this->load->model('membermodel', 'member_model');
        $released = $this->member_model->releaseExpiredVirtualNumbers();
        echo "만료된 가상번호 회수: {$released}건\n";
    }

    // 채용공고 임시 사진 24시간 경과분 삭제 (등록완료 전 임시 폴더만 대상, 정식 폴더는 건드리지 않음)
    // crontab: 0 4 * * * curl -s https://nowjob.co.kr/cron_proc/cleanup_temp_recruit_images > /dev/null 2>&1
    public function cleanup_temp_recruit_images()
    {
        $temp_base = FCPATH . 'resource/uploads/temp';
        $expire_seconds = 24 * 60 * 60; // 24시간
        $now = time();
        $deleted = 0;

        if (!is_dir($temp_base)) {
            echo "[cleanup_temp_recruit_images] 임시 폴더 없음\n";
            return;
        }

        // 회원별(temp/{mm_idx}) 하위 폴더와 resize 변형까지 재귀로 순회
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temp_base, FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (!$file->isFile()) continue;
            if (($now - $file->getMTime()) > $expire_seconds) {
                if (@unlink($file->getPathname())) {
                    $deleted++;
                }
            }
        }

        echo "[cleanup_temp_recruit_images] 삭제된 파일 수: {$deleted}\n";
    }

    // 유료상품 보유 공고 자동 재등록 (새로운 공고 row를 매일 생성)
    // crontab: 0 1 * * * curl -s https://nowjob.co.kr/cron_proc/auto_reregister_paid_recruit > /dev/null 2>&1
    public function auto_reregister_paid_recruit()
    {
        $this->load->model('recruitmodel', 'recruit_model');
        $result = $this->recruit_model->autoReregisterPaidRecruit();

        $message = $result["message"];
        $success = isset($result["success"]) ? $result["success"] : 0;
        $fail = isset($result["fail"]) ? $result["fail"] : 0;

        echo "[auto_reregister_paid_recruit] {$message} | 성공: {$success}건, 실패: {$fail}건\n";
    }

    // 5일 지난 탈퇴 회원 데이터 실제 정리 (공고/이력서/중고/파일 삭제, 주문 익명화, st_member 개인정보 삭제 등)
    // 되돌릴 수 없는 삭제 작업이라 CLI 실행이거나 서버 자신(localhost)에서 온 요청만 허용
    // 운영/개발 사이트가 같은 서버에 있어 http://localhost 는 기본 가상호스트(운영)로 가므로, 사이트를 명시해서 호출한다
    // (--resolve로 도메인을 127.0.0.1에 붙여 REMOTE_ADDR은 localhost로 유지)
    // crontab: 10 4 * * * curl -s --resolve nowjob.co.kr:443:127.0.0.1 https://nowjob.co.kr/cron_proc/cleanup_withdrawn_members > /dev/null 2>&1
    public function cleanup_withdrawn_members()
    {
        // 개발 사이트(설치 경로에 dev_nowapk 포함)에서는 실행하지 않음 - 운영에서만 실제 정리
        if (strpos(FCPATH, 'dev_nowapk') !== false) {
            echo "[cleanup_withdrawn_members] 개발 사이트라 실행을 건너뜁니다.\n";
            return;
        }

        $client_ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        $is_localhost = in_array($client_ip, array('127.0.0.1', '::1'));
        if (!is_cli() && !$is_localhost) {
            header("HTTP/1.1 403 Forbidden");
            echo "Forbidden";
            exit;
        }

        // 한 번에 처리할 최대 건수. 운영 DB에 이미 15일 지난 미정리 회원이 많이 밀려 있을 수 있어
        // 기본값을 낮게 두고, 필요하면 ?limit= 파라미터로 늘려서 수동 실행한다.
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        if ($limit <= 0 || $limit > 200) {
            $limit = 20;
        }

        $result = $this->member_model->cleanupWithdrawnMembers($limit);

        echo "[cleanup_withdrawn_members] fire_dt 보정: {$result['backfilled']}건, 정리 성공: {$result['processed']}건, 실패: {$result['fail']}건\n";
    }

    // 마감 후 30일 지난 공고 정리 (더미 rc_auto_yn='Y', 채팅방/지원·제안 연결 공고, 활성 유료 상품 공고는 제외)
    // 되돌릴 수 없는 삭제라 CLI 또는 localhost 요청만 허용, 개발 사이트에서는 실행하지 않음
    // crontab: 30 4 * * * curl -s --resolve nowjob.co.kr:443:127.0.0.1 https://nowjob.co.kr/cron_proc/cleanup_closed_recruits > /dev/null 2>&1
    public function cleanup_closed_recruits()
    {
        $client_ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        $is_localhost = in_array($client_ip, array('127.0.0.1', '::1'));
        if (!is_cli() && !$is_localhost) {
            header("HTTP/1.1 403 Forbidden");
            echo "Forbidden";
            exit;
        }

        // 한 번에 처리할 최대 건수 (기본 20, 최대 200). 밀린 건은 ?limit= 으로 조절해 수동 실행
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        if ($limit <= 0 || $limit > 200) {
            $limit = 20;
        }

        $this->load->model('recruitmodel', 'recruit_model');
        $result = $this->recruit_model->cleanupClosedRecruits($limit);

        echo "[cleanup_closed_recruits] 정리 성공: {$result['processed']}건, 실패: {$result['fail']}건\n";
    }

    // 광고(st_promotion) 종료일(pm_edate)이 90일 지난 행 삭제
    // 되돌릴 수 없는 삭제라 CLI 또는 localhost 요청만 허용
    // ?limit= : 1회 실행당 삭제 건수 (기본 1000, 최대 5000) / ?dry_run=1 : 삭제하지 않고 대상 건수만 출력
    // crontab: 40 4 * * * curl -s --resolve nowjob.co.kr:443:127.0.0.1 https://nowjob.co.kr/cron_proc/cleanup_expired_promotions > /dev/null 2>&1
    public function cleanup_expired_promotions()
    {    // $_SERVER['REMOTE_ADDR']: 접속한 사람의 IP 주소
        $client_ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        $is_localhost = in_array($client_ip, array('127.0.0.1', '::1'));
        if (!is_cli() && !$is_localhost) { // CLI가 아니고 localhost 요청도 아니면 거부
            header("HTTP/1.1 403 Forbidden");
            echo "Forbidden";
            exit;
        }

        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 1000;
        if ($limit <= 0 || $limit > 5000) {
            $limit = 1000;
        }
        $dry_run = isset($_GET['dry_run']) && $_GET['dry_run'] == '1';

        // 기준: 종료일이 지금부터 90일 이전인 광고
        $where_sql = "pm_edate < DATE_SUB(NOW(), INTERVAL 90 DAY)";

        if ($dry_run) {
            $cnt = $this->db->query("SELECT COUNT(*) AS cnt FROM st_promotion WHERE {$where_sql}")->row_array();
            echo "[cleanup_expired_promotions] 대상 {$cnt['cnt']}건 (dry_run, 삭제하지 않음)\n";
            return;
        }

        // 이번 실행에서 삭제할 pm_idx 목록 (limit 건까지만 가져와 한 번에 지움)
        $rows = $this->db->query("SELECT pm_idx FROM st_promotion WHERE {$where_sql} ORDER BY pm_idx ASC LIMIT {$limit}")->result_array();
        if (empty($rows)) {
            echo "[cleanup_expired_promotions] 삭제 대상 없음\n";
            return;
        }

        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int)$row['pm_idx'];
        }

        $this->db->query("DELETE FROM st_promotion WHERE pm_idx IN (" . implode(',', $ids) . ")");
        $deleted = $this->db->affected_rows();

        echo "[cleanup_expired_promotions] 삭제 {$deleted}건 (1회 limit: {$limit})\n";
    }

    // 보관 기간(30일) 지난 날짜의 인기 검색어 집계 줄 삭제 (st_search_keyword_daily)
    // 되돌릴 수 없는 삭제라 CLI 또는 localhost 요청만 허용
    // 한 번에 5000건씩 나눠 지우고, 최대 20번(10만 건)까지 반복한다 (밀린 데이터가 많아도 DB에 무리가 없도록)
    // crontab (운영): 0 5 * * * curl -s --resolve nowjob.co.kr:443:127.0.0.1 https://nowjob.co.kr/cron_proc/cleanup_search_keyword_log > /dev/null 2>&1
    // crontab (개발): 5 5 * * * curl -s --resolve dev.nowjob.co.kr:443:127.0.0.1 https://dev.nowjob.co.kr/cron_proc/cleanup_search_keyword_log > /dev/null 2>&1
    public function cleanup_search_keyword_log()
    {
        $client_ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        $is_localhost = in_array($client_ip, array('127.0.0.1', '::1'));
        if (!is_cli() && !$is_localhost) {
            header("HTTP/1.1 403 Forbidden");
            echo "Forbidden";
            exit;
        }

        $this->load->model('keywordmodel', 'keyword_model');
        $total = 0;
        for ($i = 0; $i < 20; $i++) {
            $deleted = $this->keyword_model->deleteExpiredKeywords(5000);
            $total += $deleted;
            if ($deleted < 5000) {
                break; // 더 지울 것이 없으면 끝
            }
        }

        echo "[cleanup_search_keyword_log] 삭제 {$total}건\n";
    }

    // 테스트용: 개발 서버에서 탈퇴 회원 1명만 지정해서 정리 실행 (15일 유예 무시)
    // 사용법: /cron_proc/test_cleanup_withdrawn_member?mm_idx=123 (CLI 또는 localhost에서만 허용)
    // 운영 사이트에서는 실행하지 않는다 - 되돌릴 수 없는 삭제라 개발 DB에서만 쓴다
    public function test_cleanup_withdrawn_member()
    {
        // 개발 사이트(설치 경로에 dev_nowapk 포함)가 아니면 거부
        if (strpos(FCPATH, 'dev_nowapk') === false) {
            header("HTTP/1.1 403 Forbidden");
            echo "Forbidden: 개발 서버에서만 실행할 수 있습니다.\n";
            exit;
        }

        $client_ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        $is_localhost = in_array($client_ip, array('127.0.0.1', '::1'));
        if (!is_cli() && !$is_localhost) {
            header("HTTP/1.1 403 Forbidden");
            echo "Forbidden";
            exit;
        }

        // 정리할 회원 번호 (필수)
        $mm_idx = isset($_GET['mm_idx']) ? (int)$_GET['mm_idx'] : 0;
        if ($mm_idx <= 0) {
            echo "[test_cleanup_withdrawn_member] mm_idx 파라미터가 필요합니다. 예: ?mm_idx=123\n";
            return;
        }

        $result = $this->member_model->cleanupWithdrawnMemberByIdx($mm_idx);

        echo "[test_cleanup_withdrawn_member] " . ($result['result'] ? '성공' : '실패') . " - {$result['message']}\n";
    }

    // 테스트용: 특정 이력서로만 매칭 테스트
    public function test_match_single_resume()
    {
        $ru_idx = 3094;
        $mm_idx = 4818;

        echo "[TEST] 이력서 테스트 시작 - ru_idx={$ru_idx}, mm_idx={$mm_idx}\n";

        // 특정 이력서 조회 (matchmodel 사용)
        $all_resumes = $this->_getActiveResumes(); // 전체 활성 이력서 조회
        $resumes = array_values(array_filter($all_resumes, function($r) use ($ru_idx, $mm_idx) {
            return $r['ru_idx'] == $ru_idx && $r['mm_idx'] == $mm_idx;
        })); // 특정 이력서만 필터링

        if (empty($resumes)) {
            echo "❌ 이력서 없음\n";
            return;
        }

        echo "[TEST] 조회된 이력서: " . count($resumes) . "건\n";
        echo "[TEST] 이력서 정보:\n";
        echo json_encode($resumes[0], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";

        // 테스트용: 처음 50개 공고만 조회 (빠른 테스트)
        $all_recruits = $this->_getActiveRecruits();
        $recruits = array_slice($all_recruits, 0, 50); // array_slice(배열, 시작위치, 개수)로 앞에서 50개만 잘라냅니다.
        echo "[TEST] 조회된 공고: " . count($recruits) . "건 (테스트용 제한, 전체 {" . count($all_recruits) . "})\n";

        // 지역 매칭만 테스트 (area 조건만)
        $comp_cond_arr = array('area');
        echo "[TEST] 매칭 조건: " . implode(',', $comp_cond_arr) . "\n";

        $matches = $this->_calculateCorpMatches($resumes, $recruits, $comp_cond_arr); // 이력서 목록, 공고 목록, 조건 목록을 넘겨 실제 매칭을 계산

        echo "[TEST] 매칭 결과: " . count($matches) . "건\n";
        if (!empty($matches)) {
            foreach ($matches as $match) {
                echo "[TEST] ✅ rc_idx={$match['recruit']['rc_idx']}, 공고지역={$match['recruit']['ad_addr']}, 매칭됨\n";
            }
        } else {
            echo "[TEST] 매칭된 공고 없음 - /var/log/php_errors.log에서 실패 원인 확인\n";
        }

        echo "[TEST] 이력서 주소 목록:\n";
        foreach ($resumes as $resume) {
            $addr = !empty($resume['ad_jibun']) ? $resume['ad_jibun'] : $resume['ad_addr'];
            if (!empty($addr)) {
                $extracted = $this->_extractAreaSido($addr);
                echo "[TEST]   주소: {$addr} → 추출: {$extracted}\n";
            }
        }
    }

    /**
     * 테스트용: 기업회원의 공고(rc_idx)에 활성 이력서가 몇 건 매칭되는지,
     * 매칭되지 않은 이력서는 어떤 조건에서 탈락했는지 출력
     * 세 번째 값이 없으면 읽기 전용 - 알림톡 발송 및 이력 기록 없음
     *
     * 사용법
     *   /cron_proc/test_match_by_recruit/125/25          확인만 (mm_idx/rc_idx)
     *   /cron_proc/test_match_by_recruit/125/25/send     이 기업 1명에게만 실제 발송 (오늘 이미 받았으면 건너뜀)
     *   /cron_proc/test_match_by_recruit/125/25/resend   오늘 받았어도 다시 발송 (반복 테스트용)
     * 실제 발송(send/resend)은 서버 자신(localhost) 또는 CLI에서 호출할 때만 된다
     */
    public function test_match_by_recruit($mm_idx = 4, $rc_idx = 313, $mode = '')
    {
        $mm_idx = intval($mm_idx);
        $rc_idx = intval($rc_idx);
        // 실제 발송 여부: send / resend 일 때만 발송
        $do_send = ($mode === 'send' || $mode === 'resend');
        if ($do_send) {
            // 실제 문자·알림톡이 나가므로 외부에서 주소만 알아도 부를 수 없게 막는다
            $client_ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
            if (!is_cli() && !in_array($client_ip, array('127.0.0.1', '::1'))) {
                header("HTTP/1.1 403 Forbidden");
                echo "Forbidden - 실제 발송 테스트는 서버 안에서만 호출할 수 있습니다.\n";
                exit;
            }
        }
        echo "[TEST] 기업 매칭 테스트 - mm_idx={$mm_idx}, rc_idx={$rc_idx}, 모드=" . ($do_send ? $mode : '확인만') . "\n";

        // 1. 대상 공고가 활성 공고 목록(발송 대상)에 있고, 해당 기업 소유인지 확인
        $target_rows = array_filter($this->_getActiveRecruits(), function ($r) use ($mm_idx, $rc_idx) {
            return $r['mm_idx'] == $mm_idx && $r['rc_idx'] == $rc_idx;
        });
        if (empty($target_rows)) {
            echo "❌ 활성 공고 목록에 없음 - 탈락 원인 확인\n";
            $this->_diagnoseInactiveRecruit($mm_idx, $rc_idx);
            return;
        }

        // 주소가 여러 개면 행이 여러 개로 나오므로 rc_idx 기준으로 묶음
        $recruits_by_rc = $this->_groupRecruitsByRcIdx($target_rows);
        $recruit_data = $recruits_by_rc[$rc_idx];
        $recruit = $recruit_data['recruit'];
        echo "✅ 활성 공고 확인 - 회사: {$recruit['mm_comp_name']}, 공고: {$recruit['rc_name']}, 직종: {$recruit['rc_work']}, 근무형태: {$recruit['rc_work_type']}, 급여타입: {$recruit['rc_price_type']}\n";
        echo "[TEST] 공고 조건 - 성별: {$recruit['rc_sex']}, 나이: {$recruit['rc_sage']}~{$recruit['rc_eage']}, 국적: {$recruit['rc_nation']}\n";

        // 2. 공고 지역 키 (area 조건용, bcode 기반)
        $recruit_areas = $recruit_data['area_keys'];
        echo "[TEST] 공고 지역 키: " . (empty($recruit_areas) ? '없음' : implode(', ', $recruit_areas)) . "\n";

        // 3. 활성 이력서 전체 + 이력서별 지역 키 미리 계산 (reg_dt 최신순)
        $resumes_by_ru = $this->_groupResumesByRuIdx($this->_getActiveResumes());
        echo "[TEST] 활성 이력서: " . count($resumes_by_ru) . "건\n";

        $resume_areas_by_ru = array();
        foreach ($resumes_by_ru as $ru_idx => $resume_data) {
            $resume_areas_by_ru[$ru_idx] = $resume_data['area_info'];
        }

        // 4. 설정 타입별(usual, subs)로 기업 매칭 조건 적용
        foreach (array('usual', 'subs') as $pks_type) {
            $setting = $this->ppurio_setting_model->getSetting($pks_type);
            if (empty($setting)) {
                echo "⚠️  {$pks_type} 설정 없음\n";
                continue;
            }

            $cond_arr = $this->_parseConditions($setting['comp_match_cond']);
            echo "\n[TEST] === {$pks_type} 설정 ===\n";
            echo "[TEST] 기업 발송 요일: {$setting['comp_match_days']}, 시간: {$setting['comp_match_alarm1_time']}\n";
            echo "[TEST] 매칭 조건: " . implode(', ', $cond_arr) . "\n";

            $matched = array();     // 매칭된 이력서 (reg_dt 최신순)
            $fail_lines = array();  // 탈락 이력서 상세
            $fail_count = array();  // 사유별 건수 (한 이력서가 여러 사유에 걸릴 수 있음)

            foreach ($resumes_by_ru as $ru_idx => $resume_data) {
                $resume = $resume_data['resume'];
                $label = "ru_idx={$ru_idx} ({$resume['ru_name']} / {$resume['ru_work']})";

                $reasons = $this->_getMatchFailReasons($resume, $recruit, $cond_arr, $resume_areas_by_ru[$ru_idx], $recruit_data['area_info']);
                if (empty($reasons)) {
                    $matched[] = $label . $this->_areaTierText($cond_arr, $resume_areas_by_ru[$ru_idx], $recruit_data['area_info']);
                    continue;
                }

                foreach ($reasons as $reason) {
                    $fail_count[$reason] = isset($fail_count[$reason]) ? $fail_count[$reason] + 1 : 1;
                }
                // 지역 탈락이면 어느 단계에서 왜 안 맞았는지 주소·코드·거리를 함께 보여 준다
                $area_detail = in_array('area', $reasons) ? "\n" . $this->_areaMismatchDetail($resume_areas_by_ru[$ru_idx], $recruit_data['area_info']) : '';
                $fail_lines[] = "  ❌ {$label} - 탈락 사유: " . implode(', ', $reasons) . $area_detail;
            }

            echo "✅ 매칭 이력서: " . count($matched) . "건\n";
            foreach ($matched as $line) {
                echo "  ✅ {$line}\n";
            }
            if (!empty($matched)) {
                echo "[TEST] 기업 발송 시 대상 이력서: 지역 단계 → 최신순 최대 " . $this->_matchPerReceiverLimit() . "건 (이 공고가 기준 공고로 골라졌을 때) → 첫 번째: {$matched[0]}\n";
            }

            echo "[TEST] 탈락 이력서: " . count($fail_lines) . "건\n";
            echo "[TEST] 사유별 건수 (중복 포함):\n";
            foreach ($fail_count as $reason => $cnt) {
                echo "  - {$reason}: {$cnt}건\n";
            }
            echo "[TEST] 탈락 상세:\n";
            foreach ($fail_lines as $line) {
                echo $line . "\n";
            }
        }

        // 5. 최근 N일 이내 발송된 기업 알림 이력 (발송 로직의 중복 방지 기준과 동일)
        $cooldown = $this->_matchCooldownDays();
        $sent_rows = $this->db->query(
            "SELECT target_key, sent_dt FROM st_match_alimtalk_sent
             WHERE sender_type = 'COMP' AND receiver_mm_idx = ? AND sent_dt >= DATE_SUB(NOW(), INTERVAL ? DAY)",
            array($mm_idx, $cooldown)
        )->result_array();
        echo "\n[TEST] 최근 {$cooldown}일 기업 매칭 발송 이력: " . count($sent_rows) . "건\n";
        foreach ($sent_rows as $sent) {
            echo "  - target_key(ru_idx)={$sent['target_key']}, 발송시각={$sent['sent_dt']}\n";
        }

        // 6. 실제 발송 (send / resend 모드일 때만)
        if ($do_send) {
            $this->_testSendCorpMatch($mm_idx, $mode === 'resend');
        }
    }

    /**
     * 테스트용: 기업 1명에게만 매칭 알림을 실제로 발송한다
     * 운영 발송(weekly_match_alimtalk)과 같은 함수를 쓰되, 공고를 이 기업 것만 남겨 다른 회원에게는 나가지 않는다
     * - 이 기업의 게재 중인 공고 전체를 넣으므로 "유료광고 → 최신 등록 순으로 공고 1개 고르기"도 함께 확인된다
     * - 발송 요일·시각 설정은 보지 않는다 (호출 즉시 발송)
     * $ignore_window: true면 오늘 이미 받았어도 다시 보낸다 (이미 보낸 이력서는 30일 규칙대로 제외됨)
     */
    private function _testSendCorpMatch($mm_idx, $ignore_window)
    {
        echo "\n[TEST] === 실제 발송 시작 (기업 mm_idx={$mm_idx}) ===\n";

        // 같은 시각에 운영 발송이 돌고 있으면 중복 발송이 될 수 있으므로 같은 잠금을 쓴다
        if (!$this->_acquireAlimtalkLock('nowjob_match_alimtalk')) {
            echo "❌ 매칭 발송이 이미 실행 중이라 중단합니다.\n";
            return;
        }

        $ppurioPath = dirname(dirname(APPPATH)) . '/application/common/libraries/PpurioClient.php';
        if (!file_exists($ppurioPath)) {
            echo "❌ PpurioClient 파일 없음\n";
            return;
        }
        require_once($ppurioPath);
        $ppurio = new CI_PpurioClient();

        // 매칭 조건은 운영 발송과 같은 설정값을 쓴다 (usual 우선, 없으면 subs)
        $setting = $this->ppurio_setting_model->getSetting('usual');
        if (empty($setting)) {
            $setting = $this->ppurio_setting_model->getSetting('subs');
        }
        if (empty($setting)) {
            echo "❌ 발송 설정 없음\n";
            return;
        }
        $cond_arr = $this->_parseConditions($setting['comp_match_cond']);
        echo "[TEST] 매칭 조건: " . implode(', ', $cond_arr) . "\n";

        // 이 기업의 공고만 남긴다 (수신인이 1명으로 고정됨)
        $recruits = array_values(array_filter($this->match_model->getActiveRecruits(true), function ($r) use ($mm_idx) {
            return $r['mm_idx'] == $mm_idx;
        }));
        if (empty($recruits)) {
            echo "❌ 이 기업의 게재 중인 공고가 없어 발송하지 않습니다.\n";
            return;
        }
        $resumes = $this->match_model->getActiveResumes(true);

        $sent_map = $this->_loadRecentSentMap('COMP');
        $matches = $this->_collectBoundedMatches($resumes, $recruits, $cond_arr, true, $sent_map);
        echo "[TEST] 매칭 후보: " . count($matches) . "건\n";

        // 오늘 0시 이후 이미 받았으면 건너뛴다. resend 모드는 이 확인을 끈다
        $window_start_ts = $ignore_window ? 0 : strtotime(date('Y-m-d') . ' 00:00:00');
        $paid_map = $this->match_model->getPaidRecruitIdxMap();
        $sent = $this->_sendCorpAlimtalk($matches, date('Y-W'), $ppurio, $window_start_ts, $paid_map);

        if ($sent > 0) {
            echo "✅ 발송 완료 - 1통 (위 로그의 '기록 대상 N건'이 한 통에 묶인 매칭 수)\n";
        } else {
            echo "⚠️  발송 없음 - 오늘 이미 받았거나(send 모드), 보낼 새 이력서가 없거나, 발송이 실패했습니다. 위 로그를 확인하세요.\n";
        }
    }

    /**
     * 테스트용: 회원 1명의 차수 발송(1~3차) 상태를 확인하고, 그 회원에게만 차수 발송을 실행한다
     * 운영 발송(weekly_match_alimtalk)과 같은 함수를 쓰되 수신 쪽을 이 회원 것만 남겨 다른 회원에게는 나가지 않는다
     * 슬롯 시각(10시/16시)은 보지 않는다 (호출 즉시 실행)
     *
     * 사용법 ($type: COMP 기업 / MEM 개인)
     *   /cron_proc/test_match_stage/COMP/125          확인만 (차수·다음 예정일·오늘 대상 여부)
     *   /cron_proc/test_match_stage/COMP/125/send     오늘 차례일 때만 실제 발송 + 차수 올림 (오늘 이미 받았으면 건너뜀)
     *   /cron_proc/test_match_stage/COMP/125/force    예정일·주말·공휴일을 무시하고 다음 차수를 바로 발송 (반복 테스트용)
     * 실제 발송(send/force)은 서버 자신(localhost) 또는 CLI에서 호출할 때만 된다
     */
    public function test_match_stage($type = 'COMP', $mm_idx = 0, $mode = '')
    {
        $sender_type = (strtoupper($type) === 'MEM') ? 'MEM' : 'COMP';
        $is_corp = ($sender_type === 'COMP');
        $mm_idx = intval($mm_idx);
        $do_send = ($mode === 'send' || $mode === 'force');
        if ($do_send) {
            // 실제 문자·알림톡이 나가므로 외부에서 주소만 알아도 부를 수 없게 막는다
            $client_ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
            if (!is_cli() && !in_array($client_ip, array('127.0.0.1', '::1'))) {
                header("HTTP/1.1 403 Forbidden");
                echo "Forbidden - 실제 발송 테스트는 서버 안에서만 호출할 수 있습니다.\n";
                exit;
            }
        }
        echo "[TEST] 차수 발송 테스트 - 유형={$sender_type}, mm_idx={$mm_idx}, 모드=" . ($do_send ? $mode : '확인만') . "\n";

        if (!$this->match_model->hasMatchStageTables()) {
            echo "❌ 차수 테이블(st_match_stage, st_holiday)이 없습니다. 테이블을 먼저 만들어 주세요.\n";
            return;
        }

        // 1. 오늘 날짜 상태
        $today = date('Y-m-d');
        $holiday_map = $this->match_model->getHolidayMap($today, date('Y-m-d', strtotime('+30 days')));
        $is_business_day = $this->_isBusinessDay($today, $holiday_map);
        echo "[TEST] 오늘 {$today}: " . ($is_business_day ? '평일(발송일)' : '주말·공휴일(운영 발송 안 함)')
            . ", 슬롯 시각: " . implode(', ', $this->_matchStageSlotTimes())
            . ", 적용 시작: " . $this->_matchStageStartDate() . "\n";

        // 2. 이 회원의 활성 공고/이력서 (발송 대상 조회와 같은 조건)
        $all_recv = $is_corp ? $this->match_model->getActiveRecruits(true) : $this->match_model->getActiveResumes(true);
        $my_rows = $this->_filterRowsByMember($all_recv, array($mm_idx => true), true);
        unset($all_recv);
        if (empty($my_rows)) {
            echo "❌ 이 회원의 발송 대상 " . ($is_corp ? '공고' : '이력서') . "가 없습니다. (test_match_by_" . ($is_corp ? 'recruit' : 'resume') . " 로 탈락 원인 확인)\n";
            return;
        }
        $unit_key = $is_corp ? 'rc_idx' : 'ru_idx';
        $unit_reg = array();
        foreach ($my_rows as $row) {
            $unit_reg[$row[$unit_key]] = $row['reg_dt'];
        }
        foreach ($unit_reg as $unit_idx => $reg_dt) {
            echo "  - {$unit_key}={$unit_idx}, 등록일={$reg_dt}\n";
        }

        // 3. 차수 상태 (운영 발송과 같은 판정 함수)
        $stage_map = $this->match_model->getMatchStageMap($sender_type);
        $sets = $this->_buildStageSets($sender_type, $my_rows, $today);
        if (isset($stage_map[$mm_idx])) {
            $info = $stage_map[$mm_idx];
            echo "[TEST] 차수 기록: {$info['stage']}차까지 완료, 다음 예정일=" . ($info['next_due'] === null ? '없음' : $info['next_due']) . "\n";
        } else {
            echo "[TEST] 차수 기록: 없음\n";
        }
        if (!isset($sets['in_stage'][$mm_idx])) {
            if (isset($stage_map[$mm_idx])) {
                echo "✅ 3차까지 끝난 회원 → 기존 일정(설정 요일·시각)으로 받습니다.\n";
            } else {
                echo "✅ 차수 대상 아님 → 처음 등록한 건이 적용 시작 시각 이전인 기존 회원이라 기존 일정으로 받습니다.\n";
            }
            return;
        }
        $done_stage = $sets['in_stage'][$mm_idx];
        $is_due = isset($sets['due_now'][$mm_idx]);
        echo "✅ 차수 진행 중 → 다음은 " . ($done_stage + 1) . "차, 오늘 차례: " . ($is_due ? '예' : '아니오(예정일 전)') . "\n";

        if (!$do_send) return;

        // 4. 실제 발송 (send: 오늘 차례 + 평일일 때만 / force: 무시하고 발송)
        if ($mode === 'send' && (!$is_due || !$is_business_day)) {
            echo "⚠️  발송 안 함 - 오늘 차례가 아니거나 주말·공휴일입니다. 바로 보내려면 force 모드를 쓰세요.\n";
            return;
        }

        // 같은 시각에 운영 발송이 돌고 있으면 중복 발송이 될 수 있으므로 같은 잠금을 쓴다
        if (!$this->_acquireAlimtalkLock('nowjob_match_alimtalk')) {
            echo "❌ 매칭 발송이 이미 실행 중이라 중단합니다.\n";
            return;
        }

        $ppurioPath = dirname(dirname(APPPATH)) . '/application/common/libraries/PpurioClient.php';
        if (!file_exists($ppurioPath)) {
            echo "❌ PpurioClient 파일 없음\n";
            return;
        }
        require_once($ppurioPath);
        $ppurio = new CI_PpurioClient();

        // 매칭 조건은 운영 차수 발송과 같다 (usual 우선, 없으면 subs)
        $setting = $this->ppurio_setting_model->getSetting('usual');
        if (empty($setting)) {
            $setting = $this->ppurio_setting_model->getSetting('subs');
        }
        if (empty($setting)) {
            echo "❌ 발송 설정 없음\n";
            return;
        }
        $cond_arr = $this->_parseConditions($setting[$is_corp ? 'comp_match_cond' : 'mem_match_cond']);
        echo "[TEST] 매칭 조건: " . implode(', ', $cond_arr) . "\n";

        // send는 오늘 0시 이후 이미 받았으면 건너뛴다. force는 이 확인을 끈다
        $window_start_ts = ($mode === 'force') ? 0 : strtotime($today . ' 00:00:00');
        $stage_ctx = array('done_map' => array($mm_idx => $done_stage), 'holiday_map' => $holiday_map);
        $sent_map = $this->_loadRecentSentMap($sender_type);

        if ($is_corp) {
            $resumes = $this->match_model->getActiveResumes(true);
            $matches = $this->_collectBoundedMatches($resumes, $my_rows, $cond_arr, true, $sent_map);
            echo "[TEST] 매칭 후보: " . count($matches) . "건\n";
            $sent = $this->_sendCorpAlimtalk($matches, date('Y-W'), $ppurio, $window_start_ts, $this->match_model->getPaidRecruitIdxMap(), $stage_ctx);
        } else {
            $recruits = $this->match_model->getActiveRecruits(true);
            $matches = $this->_collectBoundedMatches($my_rows, $recruits, $cond_arr, false, $sent_map);
            echo "[TEST] 매칭 후보: " . count($matches) . "건\n";
            $sent = $this->_sendMemberAlimtalk($matches, date('Y-W'), $ppurio, $window_start_ts, $stage_ctx);
        }

        if ($sent > 0) {
            $after = $this->match_model->getMatchStageMap($sender_type);
            $after_info = isset($after[$mm_idx]) ? $after[$mm_idx] : array('stage' => '?', 'next_due' => null);
            echo "✅ 발송 완료 → 현재 {$after_info['stage']}차까지 완료, 다음 예정일=" . ($after_info['next_due'] === null ? '없음(기존 일정으로 전환)' : $after_info['next_due']) . "\n";
        } else {
            echo "⚠️  발송 없음 - 보낼 새 매칭이 없거나, 오늘 이미 받았거나(send 모드), 발송이 실패했습니다. 차수는 올라가지 않았습니다. 위 로그를 확인하세요.\n";
        }
    }

    /**
     * 테스트용: 개인회원의 이력서(ru_idx)에 게재 중인 공고가 몇 건 매칭되는지,
     * 매칭되지 않은 공고는 어떤 조건에서 탈락했는지 출력 (test_match_by_recruit의 개인 쪽 버전)
     * 발송 대상 조회는 크론 발송과 같은 조건(미응답 포함)을 쓴다
     * 세 번째 값이 없으면 읽기 전용 - 알림톡 발송 및 이력 기록 없음
     *
     * 사용법
     *   /cron_proc/test_match_by_resume/4/313          확인만 (mm_idx/ru_idx)
     *   /cron_proc/test_match_by_resume/4/313/send     이 이력서 회원 1명에게만 실제 발송 (오늘 이미 받았으면 건너뜀)
     *   /cron_proc/test_match_by_resume/4/313/resend   오늘 받았어도 다시 발송 (반복 테스트용)
     * 실제 발송(send/resend)은 서버 자신(localhost) 또는 CLI에서 호출할 때만 된다
     */
    public function test_match_by_resume($mm_idx = 4, $ru_idx = 313, $mode = '')
    {
        $mm_idx = intval($mm_idx);
        $ru_idx = intval($ru_idx);
        // 실제 발송 여부: send / resend 일 때만 발송
        $do_send = ($mode === 'send' || $mode === 'resend');
        if ($do_send) {
            // 실제 문자·알림톡이 나가므로 외부에서 주소만 알아도 부를 수 없게 막는다
            $client_ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
            if (!is_cli() && !in_array($client_ip, array('127.0.0.1', '::1'))) {
                header("HTTP/1.1 403 Forbidden");
                echo "Forbidden - 실제 발송 테스트는 서버 안에서만 호출할 수 있습니다.\n";
                exit;
            }
        }
        echo "[TEST] 이력서 매칭 테스트 - mm_idx={$mm_idx}, ru_idx={$ru_idx}, 모드=" . ($do_send ? $mode : '확인만') . "\n";

        // 1. 대상 이력서가 활성 이력서 목록(발송 대상)에 있고, 해당 회원 소유인지 확인
        $resumes = $this->match_model->getActiveResumes(true);
        $target_rows = array_filter($resumes, function ($r) use ($mm_idx, $ru_idx) {
            return $r['mm_idx'] == $mm_idx && $r['ru_idx'] == $ru_idx;
        });
        if (empty($target_rows)) {
            echo "❌ 활성 이력서 목록에 없음 - 탈락 원인 확인\n";
            $this->_diagnoseInactiveResume($mm_idx, $ru_idx);
            return;
        }

        // 주소가 여러 개면 행이 여러 개로 나오므로 ru_idx 기준으로 묶음
        $resumes_by_ru = $this->_groupResumesByRuIdx($target_rows);
        $resume_data = $resumes_by_ru[$ru_idx];
        $resume = $resume_data['resume'];
        echo "✅ 활성 이력서 확인 - 이름: {$resume['ru_name']}, 직종: {$resume['ru_work']}, 근무형태: {$resume['ru_work_type']}, 급여타입: {$resume['ru_price_type']}\n";
        echo "[TEST] 이력서 조건 - 성별: {$resume['mm_sex']}, 생년월일: {$resume['mm_birth']}, 국적: {$resume['mm_nation']}\n";

        // 2. 이력서 지역 키 (area 조건용, bcode 기반)
        $resume_areas = $resume_data['area_keys'];
        echo "[TEST] 이력서 지역 키: " . (empty($resume_areas) ? '없음' : implode(', ', $resume_areas)) . "\n";

        // 3. 게재 중인 공고 전체 + 공고별 지역 키 미리 계산
        $recruits_by_rc = $this->_groupRecruitsByRcIdx($this->match_model->getActiveRecruits(true));
        echo "[TEST] 활성 공고: " . count($recruits_by_rc) . "건\n";

        $recruit_areas_by_rc = array();
        foreach ($recruits_by_rc as $rc_idx => $recruit_data) {
            $recruit_areas_by_rc[$rc_idx] = $recruit_data['area_info'];
        }

        // 4. 설정 타입별(usual, subs)로 개인 매칭 조건 적용
        foreach (array('usual', 'subs') as $pks_type) {
            $setting = $this->ppurio_setting_model->getSetting($pks_type);
            if (empty($setting)) {
                echo "⚠️  {$pks_type} 설정 없음\n";
                continue;
            }

            $cond_arr = $this->_parseConditions($setting['mem_match_cond']);
            echo "\n[TEST] === {$pks_type} 설정 ===\n";
            echo "[TEST] 개인 발송 요일: {$setting['mem_match_days']}, 시간: {$setting['mem_match_alarm1_time']}\n";
            echo "[TEST] 매칭 조건: " . implode(', ', $cond_arr) . "\n";

            $matched = array();     // 매칭된 공고 (등록 최신순)
            $fail_lines = array();  // 탈락 공고 상세
            $fail_count = array();  // 사유별 건수 (한 공고가 여러 사유에 걸릴 수 있음)

            foreach ($recruits_by_rc as $rc_idx => $recruit_data) {
                $recruit = $recruit_data['recruit'];
                $label = "rc_idx={$rc_idx} ({$recruit['mm_comp_name']} / {$recruit['rc_name']} / {$recruit['rc_work']})";

                $reasons = $this->_getMatchFailReasons($resume, $recruit, $cond_arr, $resume_data['area_info'], $recruit_areas_by_rc[$rc_idx]);
                if (empty($reasons)) {
                    $matched[] = $label . $this->_areaTierText($cond_arr, $resume_data['area_info'], $recruit_areas_by_rc[$rc_idx]);
                    continue;
                }

                foreach ($reasons as $reason) {
                    $fail_count[$reason] = isset($fail_count[$reason]) ? $fail_count[$reason] + 1 : 1;
                }
                // 지역 탈락이면 어느 단계에서 왜 안 맞았는지 주소·코드·거리를 함께 보여 준다
                $area_detail = in_array('area', $reasons) ? "\n" . $this->_areaMismatchDetail($resume_data['area_info'], $recruit_areas_by_rc[$rc_idx]) : '';
                $fail_lines[] = "  ❌ {$label} - 탈락 사유: " . implode(', ', $reasons) . $area_detail;
            }

            echo "✅ 매칭 공고: " . count($matched) . "건\n";
            foreach ($matched as $line) {
                echo "  ✅ {$line}\n";
            }
            if (!empty($matched)) {
                echo "[TEST] 개인 발송 시 대상 공고: 지역 단계 → 최신순 최대 " . $this->_matchPerReceiverLimit() . "건 → 첫 번째: {$matched[0]}\n";
            }

            echo "[TEST] 탈락 공고: " . count($fail_lines) . "건\n";
            echo "[TEST] 사유별 건수 (중복 포함):\n";
            foreach ($fail_count as $reason => $cnt) {
                echo "  - {$reason}: {$cnt}건\n";
            }
            echo "[TEST] 탈락 상세:\n";
            foreach ($fail_lines as $line) {
                echo $line . "\n";
            }
        }

        // 5. 최근 N일 이내 발송된 개인 매칭 이력 (발송 로직의 중복 방지 기준과 동일: 알림톡 + SMS)
        $cooldown = $this->_matchCooldownDays();
        $sent_rows = $this->db->query(
            "SELECT target_key, sent_dt FROM st_match_alimtalk_sent
             WHERE sender_type = 'MEM' AND receiver_mm_idx = ? AND sent_dt >= DATE_SUB(NOW(), INTERVAL ? DAY)
             UNION ALL
             SELECT target_key, sent_dt FROM st_match_sms_sent
             WHERE sender_type = 'MEM' AND receiver_mm_idx = ? AND sent_dt >= DATE_SUB(NOW(), INTERVAL ? DAY)",
            array($mm_idx, $cooldown, $mm_idx, $cooldown)
        )->result_array();
        echo "\n[TEST] 최근 {$cooldown}일 개인 매칭 발송 이력: " . count($sent_rows) . "건\n";
        foreach ($sent_rows as $sent) {
            echo "  - target_key(rc_idx)={$sent['target_key']}, 발송시각={$sent['sent_dt']}\n";
        }

        // 6. 실제 발송 (send / resend 모드일 때만)
        if ($do_send) {
            $this->_testSendMemMatch($mm_idx, $ru_idx, $mode === 'resend');
        }
    }

    /**
     * 테스트용: 개인회원 1명(이 이력서 1건)에게만 매칭 알림을 실제로 발송한다
     * 운영 발송(weekly_match_alimtalk)과 같은 함수(_sendMemberAlimtalk)를 쓰되, 이력서를 이 건 하나만 남겨 다른 회원에게는 나가지 않는다
     * - 이 이력서에 맞는 게재 공고 전체를 넣으므로 "최신 등록 순으로 최대 5건 고르기"도 함께 확인된다
     * - 발송 요일·시각 설정은 보지 않는다 (호출 즉시 발송)
     * $ignore_window: true면 오늘 이미 받았어도 다시 보낸다 (이미 보낸 공고는 30일 규칙대로 제외됨)
     */
    private function _testSendMemMatch($mm_idx, $ru_idx, $ignore_window)
    {
        echo "\n[TEST] === 실제 발송 시작 (개인 mm_idx={$mm_idx}, ru_idx={$ru_idx}) ===\n";

        // 같은 시각에 운영 발송이 돌고 있으면 중복 발송이 될 수 있으므로 같은 잠금을 쓴다
        if (!$this->_acquireAlimtalkLock('nowjob_match_alimtalk')) {
            echo "❌ 매칭 발송이 이미 실행 중이라 중단합니다.\n";
            return;
        }

        $ppurioPath = dirname(dirname(APPPATH)) . '/application/common/libraries/PpurioClient.php';
        if (!file_exists($ppurioPath)) {
            echo "❌ PpurioClient 파일 없음\n";
            return;
        }
        require_once($ppurioPath);
        $ppurio = new CI_PpurioClient();

        // 매칭 조건은 운영 발송과 같은 설정값을 쓴다 (usual 우선, 없으면 subs)
        $setting = $this->ppurio_setting_model->getSetting('usual');
        if (empty($setting)) {
            $setting = $this->ppurio_setting_model->getSetting('subs');
        }
        if (empty($setting)) {
            echo "❌ 발송 설정 없음\n";
            return;
        }
        $cond_arr = $this->_parseConditions($setting['mem_match_cond']);
        echo "[TEST] 매칭 조건: " . implode(', ', $cond_arr) . "\n";

        // 이 이력서 1건만 남긴다 (수신인이 이 회원 1명으로 고정됨)
        $resumes = array_values(array_filter($this->match_model->getActiveResumes(true), function ($r) use ($ru_idx) {
            return $r['ru_idx'] == $ru_idx;
        }));
        if (empty($resumes)) {
            echo "❌ 이 이력서가 발송 대상이 아니라 발송하지 않습니다.\n";
            return;
        }
        $recruits = $this->match_model->getActiveRecruits(true);

        $sent_map = $this->_loadRecentSentMap('MEM');
        $matches = $this->_collectBoundedMatches($resumes, $recruits, $cond_arr, false, $sent_map);
        echo "[TEST] 매칭 후보: " . count($matches) . "건\n";

        // 오늘 0시 이후 이미 받았으면 건너뛴다. resend 모드는 이 확인을 끈다
        $window_start_ts = $ignore_window ? 0 : strtotime(date('Y-m-d') . ' 00:00:00');
        $sent = $this->_sendMemberAlimtalk($matches, date('Y-W'), $ppurio, $window_start_ts);

        if ($sent > 0) {
            echo "✅ 발송 완료 - 1통 (위 로그의 '기록 대상 N건'이 한 통에 묶인 매칭 수)\n";
        } else {
            echo "⚠️  발송 없음 - 오늘 이미 받았거나(send 모드), 보낼 새 공고가 없거나, 발송이 실패했습니다. 위 로그를 확인하세요.\n";
        }
    }

    /**
     * 테스트용: 활성 이력서 목록에서 빠진 이력서의 원인 확인 (발송 대상 조회 조건과 동일한 항목)
     */
    private function _diagnoseInactiveResume($mm_idx, $ru_idx)
    {
        $row = $this->db->query(
            "SELECT r.mm_idx AS ru_mm_idx, r.ru_status, r.ru_show_yn,
                    m.mm_type, m.mm_status, m.mm_agree_ad, m.alarm_resume, m.mm_phone,
                    (SELECT COUNT(*) FROM st_address a
                      WHERE a.mm_idx = r.mm_idx AND a.ad_key = r.ru_idx AND a.ad_type = 'RESUME') AS addr_cnt
             FROM st_resume r
             INNER JOIN st_member m ON r.mm_idx = m.mm_idx
             WHERE r.ru_idx = ?",
            array($ru_idx)
        )->row_array();

        if (empty($row)) {
            echo "❌ st_resume/st_member에 ru_idx={$ru_idx} 이력서가 없음\n";
            return;
        }

        if ($row['ru_mm_idx'] != $mm_idx) {
            echo "❌ 이력서 소유자는 mm_idx={$row['ru_mm_idx']} 입니다 (입력한 mm_idx={$mm_idx}와 다름)\n";
        }

        // 활성 이력서 조회(getActiveResumes)의 조건과 같은 순서로 점검
        $checks = array(
            array('이력서 상태 (ru_status = Y)', $row['ru_status'] == 'Y', $row['ru_status']),
            array('이력서 노출 (ru_show_yn = Y)', $row['ru_show_yn'] == 'Y', $row['ru_show_yn']),
            array('회원 유형 (mm_type = MEM)', $row['mm_type'] == 'MEM', $row['mm_type']),
            array('회원 상태 (mm_status = Y)', $row['mm_status'] == 'Y', $row['mm_status']),
            array('광고 동의 (mm_agree_ad != N, 미응답 포함)', $row['mm_agree_ad'] != 'N', $row['mm_agree_ad']),
            array('알림 설정 (alarm_resume = Y)', $row['alarm_resume'] == 'Y', $row['alarm_resume']),
            array('휴대폰 번호 존재', $row['mm_phone'] != '', $row['mm_phone'] != '' ? '있음' : '없음'),
            array('이력서 주소 존재 (st_address RESUME)', $row['addr_cnt'] > 0, $row['addr_cnt'] . '건'),
        );

        foreach ($checks as $check) {
            echo ($check[1] ? "  ✅ " : "  ❌ ") . $check[0] . " → " . $check[2] . "\n";
        }
    }

    /**
     * 주소 목록을 시/도+시/군/구 지역 목록으로 변환 (null 제외, 중복 제거)
     * $area_cache: 주소 → 지역 캐시 (DB 조회 최소화, 참조로 공유)
     */
    private function _collectAreas($addresses, &$area_cache)
    {
        $areas = array();
        foreach ($addresses as $addr) {
            if (!isset($area_cache[$addr])) {
                $area_cache[$addr] = $this->_extractAreaSido($addr);
            }
            if ($area_cache[$addr] !== null) {
                $areas[] = $area_cache[$addr];
            }
        }
        return array_values(array_unique($areas));
    }

    /**
     * 두 지역 정보(_group* 함수의 area_info)가 지역 몇 차 기준으로 맞는지 판정 (발송 로직과 같은 기준)
     * 반환: 1 같은 읍면동 / 2 인접동 / 3 같은 시군구 / 4 같은 시 / 0 안 맞음
     */
    private function _pairAreaTier($info_a, $info_b)
    {
        $dongs_a = isset($info_a['dong']) ? $info_a['dong'] : array();
        $dongs_b = isset($info_b['dong']) ? $info_b['dong'] : array();

        if (!empty(array_intersect_key($dongs_a, $dongs_b))) return 1;

        // 인접동: 양쪽 동의 중심 거리 중 하나라도 기준(km) 이내
        if (!empty($dongs_a) && !empty($dongs_b)) {
            $coord_map = $this->match_model->getDongCoordMap();
            $limit_km = $this->_matchNearDongKm();
            foreach ($dongs_a as $dong_a => $unused_a) {
                if (!isset($coord_map[$dong_a])) continue;
                foreach ($dongs_b as $dong_b => $unused_b) {
                    if (!isset($coord_map[$dong_b])) continue;
                    $dist = $this->_distanceKm($coord_map[$dong_a]['lat'], $coord_map[$dong_a]['lng'], $coord_map[$dong_b]['lat'], $coord_map[$dong_b]['lng']);
                    if ($dist <= $limit_km) return 2;
                }
            }
        }

        // 3차: 같은 시군구(코드) 또는 한쪽이라도 코드 없는 주소가 있을 때의 글자 비교 / 4차: 같은 시
        // array(단계, A쪽 키 종류, B쪽 키 종류) - 발송 로직(_tieredCandidateIds)과 같은 순서
        $key_steps = array(
            array(3, 'sigungu', 'sigungu'),
            array(3, 'nocode', 'text'),
            array(3, 'text', 'nocode'),
            array(4, 'city', 'city'),
        );
        foreach ($key_steps as $key_step) {
            list($tier, $type_a, $type_b) = $key_step;
            if (isset($info_a[$type_a]) && isset($info_b[$type_b]) && !empty(array_intersect_key($info_a[$type_a], $info_b[$type_b]))) {
                return $tier;
            }
        }
        return 0;
    }

    /**
     * 테스트 출력용: 주소 행 하나를 "주소 글자(법정동코드)" 형태로 만든다
     * 주소 글자는 지번주소 우선, 없으면 도로명주소. 코드가 없으면 "코드없음"
     */
    private function _rowAddrLabel($row)
    {
        $addr = !empty($row['ad_jibun']) ? $row['ad_jibun'] : (isset($row['ad_addr']) ? $row['ad_addr'] : '');
        $bcode = isset($row['ad_bcode']) ? trim((string)$row['ad_bcode']) : '';
        return ($addr !== '' ? $addr : '주소없음') . '(' . ($bcode !== '' ? $bcode : '코드없음') . ')';
    }

    /**
     * 테스트 출력용: 지역이 맞지 않은 이력서-공고 1쌍에 대해 1~4차 단계별로 왜 안 맞았는지 설명한다
     * $resume_info / $recruit_info: _group* 함수가 만든 area_info
     * 반환: 여러 줄 문자열 (각 줄 앞에 들여쓰기 포함)
     */
    private function _areaMismatchDetail($resume_info, $recruit_info)
    {
        $pad = '        ';
        // 키 목록을 "a, b" 글자로 (없으면 '없음')
        $join = function ($info, $type) {
            return empty($info[$type]) ? '없음' : implode(', ', array_keys($info[$type]));
        };
        $lines = array();
        $lines[] = $pad . '이력서 주소: ' . $join($resume_info, 'addr');
        $lines[] = $pad . '공고 주소  : ' . $join($recruit_info, 'addr');

        // 1차: 같은 읍면동 (코드 앞 8자리)
        $lines[] = $pad . '1차 같은 동(앞 8자리)   - 이력서 [' . $join($resume_info, 'dong') . '] / 공고 [' . $join($recruit_info, 'dong') . '] → 겹치는 동 없음';

        // 2차: 인접동 (가장 가까운 동 쌍의 거리와, 좌표가 없어 계산하지 못한 동)
        $limit_km = $this->_matchNearDongKm();
        $coord_map = $this->match_model->getDongCoordMap();
        $min_dist = null;
        $min_pair = '';
        $no_coord = array();
        $resume_dongs = isset($resume_info['dong']) ? array_keys($resume_info['dong']) : array();
        $recruit_dongs = isset($recruit_info['dong']) ? array_keys($recruit_info['dong']) : array();
        foreach (array_merge($resume_dongs, $recruit_dongs) as $dong) {
            if (!isset($coord_map[$dong])) $no_coord[$dong] = true;
        }
        foreach ($resume_dongs as $dong_a) {
            if (!isset($coord_map[$dong_a])) continue;
            foreach ($recruit_dongs as $dong_b) {
                if (!isset($coord_map[$dong_b])) continue;
                $dist = $this->_distanceKm($coord_map[$dong_a]['lat'], $coord_map[$dong_a]['lng'], $coord_map[$dong_b]['lat'], $coord_map[$dong_b]['lng']);
                if ($min_dist === null || $dist < $min_dist) {
                    $min_dist = $dist;
                    $min_pair = "{$dong_a} ↔ {$dong_b}";
                }
            }
        }
        if (empty($resume_dongs) || empty($recruit_dongs)) {
            $near_text = '한쪽에 동 코드가 없어 계산 불가';
        } elseif ($min_dist === null) {
            $near_text = '좌표가 없어 계산 불가';
        } else {
            $near_text = '가장 가까운 동 ' . $min_pair . ' = ' . round($min_dist, 1) . 'km → 기준 초과';
        }
        if (!empty($no_coord)) {
            $near_text .= ' (좌표 없는 동: ' . implode(', ', array_keys($no_coord)) . ')';
        }
        $lines[] = $pad . "2차 인접동({$limit_km}km 이내)  - " . $near_text;

        // 3차: 같은 시군구 (B: 코드 앞 5자리)
        $lines[] = $pad . '3차 같은 시군구(앞 5자리) - 이력서 [' . $join($resume_info, 'sigungu') . '] / 공고 [' . $join($recruit_info, 'sigungu') . '] → 겹치는 시군구 없음';
        // 3차 보조: 한쪽이라도 법정동코드 없는 주소가 있으면 주소 글자(시도 시군구)로 비교한다
        if (!empty($resume_info['nocode']) || !empty($recruit_info['nocode'])) {
            $lines[] = $pad . '3차 글자 비교(코드 없는 주소) - 이력서 [' . $join($resume_info, 'text') . '] / 공고 [' . $join($recruit_info, 'text') . '] → 같은 글자 없음';
        }

        // 4차: 같은 시 (구가 있는 시만 키가 있다)
        if (empty($resume_info['city']) || empty($recruit_info['city'])) {
            $city_text = '해당 없음 (구가 있는 시가 아님: 서울·광역시·구 없는 시군은 4차가 없다)';
        } else {
            $city_text = '겹치는 시 없음';
        }
        $lines[] = $pad . '4차 같은 시(앞 4자리)   - 이력서 [' . $join($resume_info, 'city') . '] / 공고 [' . $join($recruit_info, 'city') . '] → ' . $city_text;

        return implode("\n", $lines);
    }

    /**
     * 테스트 출력용: 지역 조건이 켜져 있으면 " [지역 N차]" 문구, 아니면 빈 문자열
     */
    private function _areaTierText($cond_arr, $info_a, $info_b)
    {
        if (!in_array('area', $cond_arr)) return '';
        return ' [지역 ' . $this->_pairAreaTier($info_a, $info_b) . '차]';
    }

    /**
     * 이력서-공고 1쌍의 탈락 사유 목록 반환 (빈 배열이면 매칭)
     * 조건을 하나씩 따로 검사해서 어떤 조건에서 막혔는지 구분
     * $resume_areas / $recruit_areas: _group* 함수가 만든 area_info
     */
    private function _getMatchFailReasons($resume, $recruit, $cond_arr, $resume_areas, $recruit_areas)
    {
        $reasons = array();

        foreach ($cond_arr as $cond) {
            if ($cond === '') continue;

            if ($cond == 'area') {
                // 지역: 발송 로직과 같은 1~4차 기준 중 하나라도 맞아야 함 (같은 동 / 인접동 / 같은 시군구 / 같은 시)
                if ($this->_pairAreaTier($resume_areas, $recruit_areas) === 0) {
                    $reasons[] = 'area';
                }
                continue;
            }

            // 나머지 조건은 기존 매칭 로직에 해당 조건 하나만 넘겨서 검사
            if (!$this->_isMatched($resume, $recruit, array($cond))) {
                $reasons[] = $cond;
            }
        }

        return $reasons;
    }

    /**
     * 활성 목록에서 빠진 공고의 원인 확인 (발송 대상 조회 조건과 동일한 항목)
     */
    private function _diagnoseInactiveRecruit($mm_idx, $rc_idx)
    {
        $row = $this->db->query(
            "SELECT rc.mm_idx AS rc_mm_idx, rc.rc_status, rc.rc_show_yn, rc.rc_sdate, rc.rc_edate,
                    (rc.rc_sdate <= NOW()) AS started_yn, (rc.rc_edate >= NOW()) AS not_ended_yn,
                    m.mm_type, m.mm_status, m.mm_agree_ad, m.alarm_resume, m.mm_phone,
                    (SELECT COUNT(*) FROM st_address a
                      WHERE a.mm_idx = rc.mm_idx AND a.ad_key = rc.rc_idx
                        AND (a.ad_type = 'RECRUIT' OR a.ad_type LIKE 'recruit_expose%')) AS addr_cnt
             FROM st_recruit rc
             INNER JOIN st_member m ON rc.mm_idx = m.mm_idx
             WHERE rc.rc_idx = ?",
            array($rc_idx)
        )->row_array();

        if (empty($row)) {
            echo "❌ st_recruit/st_member에 rc_idx={$rc_idx} 공고가 없음\n";
            return;
        }

        if ($row['rc_mm_idx'] != $mm_idx) {
            echo "❌ 공고 소유자는 mm_idx={$row['rc_mm_idx']} 입니다 (입력한 mm_idx={$mm_idx}와 다름)\n";
        }

        // 활성 공고 조회(_getActiveRecruits)의 조건과 같은 순서로 점검
        $checks = array(
            array('공고 상태 (rc_status = Y)', $row['rc_status'] == 'Y', $row['rc_status']),
            array('공고 노출 (rc_show_yn = Y)', $row['rc_show_yn'] == 'Y', $row['rc_show_yn']),
            array('게재 시작 (rc_sdate <= NOW)', $row['started_yn'] == 1, $row['rc_sdate']),
            array('게재 종료 전 (rc_edate >= NOW)', $row['not_ended_yn'] == 1, $row['rc_edate']),
            array('회원 유형 (mm_type = COMP)', $row['mm_type'] == 'COMP', $row['mm_type']),
            array('회원 상태 (mm_status = Y)', $row['mm_status'] == 'Y', $row['mm_status']),
            array('광고 동의 (mm_agree_ad != N, 미응답 포함)', $row['mm_agree_ad'] != 'N', $row['mm_agree_ad']),
            array('알림 설정 (alarm_resume = Y)', $row['alarm_resume'] == 'Y', $row['alarm_resume']),
            array('휴대폰 번호 존재', $row['mm_phone'] != '', $row['mm_phone'] != '' ? '있음' : '없음'),
            array('공고 주소 존재 (st_address RECRUIT)', $row['addr_cnt'] > 0, $row['addr_cnt'] . '건'),
        );

        foreach ($checks as $check) {
            echo ($check[1] ? "  ✅ " : "  ❌ ") . $check[0] . " → " . $check[2] . "\n";
        }
    }

    /**
     * 웹 중국어 자동번역: 번역 대기열(st_translation P/E) 처리
     * crontab (1분마다):
     *   * * * * * curl -s --resolve nowjob.co.kr:443:127.0.0.1 https://nowjob.co.kr/cron_proc/translate_pending > /dev/null
     * 옵션: ?limit=50 (최대 200)
     * 보안: 로컬호스트/CLI만 허용. 원문·번역문은 출력/로그하지 않는다(이력서 개인정보).
     */
    public function translate_pending($arg_limit = null)
    {
        $stat_start = microtime(true); // 실행 소요 시간 측정 (로그용)
        // CLI 인자 지원: php index.php cron_proc translate_pending [limit]
        if (!isset($_GET['limit']) && $arg_limit !== null) {
            $_GET['limit'] = $arg_limit;
        }
        $client_ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        $is_localhost = in_array($client_ip, array('127.0.0.1', '::1'));
        // 개발서버 수동 테스트용 임시 주석처리 — 운영 배포 전 반드시 복구
        // if (!is_cli() && !$is_localhost) {
        //     header("HTTP/1.1 403 Forbidden");
        //     echo "Forbidden";
        //     exit;
        // }

        // 중복 실행 방지 (이전 실행이 아직 Google 응답을 기다리는 중이면 건너뜀)
        if (!$this->_acquireAlimtalkLock('translate_pending')) {
            // 건너뜀도 로그에 남긴다 (매분 크론이 실제로 도는지, 잠금 때문에 빠지는지 구분하기 위함)
            echo "[translate_pending] 다른 실행이 진행 중 — 건너뜀\n";
            error_log('[translate_pending] 이전 실행 진행 중 - 이번 분 건너뜀');
            return;
        }

        require_once SHAREDPATH . 'libraries/GoogleTranslateClient.php';
        $client = new GoogleTranslateClient();
        if (!$client->isEnabled()) {
            echo "[translate_pending] google_translate 설정 없음 또는 비활성 — 건너뜀\n";
            $this->db->query("SELECT RELEASE_LOCK('translate_pending')");
            return;
        }

        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
        $this->load->model('translationmodel', 'translation_model');
        $pending = $this->translation_model->getPending($limit);
        if (empty($pending)) {
            echo "[translate_pending] 대기 0건\n";
            $this->db->query("SELECT RELEASE_LOCK('translate_pending')");
            return;
        }

        // 형식(text/html)별로 묶어서 호출
        $groups = array('T' => array(), 'H' => array());
        $batch_chars = 0; // 이번 실행 대상의 총 글자 수 (로그용)
        $batch_max = 0;   // 이번 실행 대상 중 가장 긴 1건의 글자 수 (로그용)
        foreach ($pending as $row) {
            $row_len = mb_strlen($row['tr_src'], 'UTF-8');
            $batch_chars += $row_len;
            if ($row_len > $batch_max) {
                $batch_max = $row_len;
            }
            $groups[$row['tr_format'] === 'H' ? 'H' : 'T'][$row['tr_idx']] = $row['tr_src'];
        }

        $done = 0;
        $failed = 0;
        $held = 0; // 한도 초과로 보류(P 유지)된 건수
        foreach ($groups as $format => $texts) {
            if (empty($texts)) {
                continue;
            }
            $res = $client->translateBatch($texts, $format === 'H' ? 'html' : 'text');
            // 성공분은 저장 (일부 묶음만 성공해도 저장)
            foreach ($res['translations'] as $tr_idx => $text) {
                $this->translation_model->saveTranslation($tr_idx, $text);
                $done++;
            }
            if (!$res['ok']) {
                $fail_ids = array_diff(array_keys($texts), array_keys($res['translations']));

                // 한도 초과·네트워크 오류는 일시적: 재시도 횟수를 올리지 않고 P 상태로 남긴 채 이번 실행을 중단
                if (!empty($res['rate_limited'])) {
                    $held += count($fail_ids);
                    error_log('[translate_pending] 일시 오류 - 다음 실행에 재시도: ' . $res['error']);
                    break;
                }

                $this->translation_model->markError($fail_ids);
                $failed += count($fail_ids);
                // 오류 메시지에는 원문이 포함되지 않는다
                error_log('[translate_pending] ' . $res['error']);
            }
        }

        $this->db->query("SELECT RELEASE_LOCK('translate_pending')");
        echo "[translate_pending] 대상 " . count($pending) . "건 / 완료 {$done}건 / 실패 {$failed}건 / 한도 보류 {$held}건\n";

        // 실행 통계 로그: 대상 글자 수, 최장 1건, 실제 요청 횟수·전송 글자 수 (원문은 기록하지 않음)
        $stat_line = "[translate_pending] 통계 - 대상 {$batch_chars}자 (최장 1건 {$batch_max}자) / 요청 {$client->request_count}회 / 전송 {$client->sent_chars}자 / 소요 " . round(microtime(true) - $stat_start, 1) . "초";
        error_log($stat_line);
        echo $stat_line . "\n";
    }

    /**
     * 웹 중국어 자동번역: 기존 데이터 백필 (게재 중 공고 + 공개 이력서를 번역 대기열에 등록)
     * 실행: curl -s --resolve nowjob.co.kr:443:127.0.0.1 "https://nowjob.co.kr/cron_proc/translate_backfill?type=recruit&after=0&limit=200"
     * 옵션:
     *   type=recruit|resume  대상
     *   after=N              이 PK(rc_idx/ru_idx) 초과부터 (출력되는 next_after 로 이어서 실행)
     *   limit=N              1회 처리 건수 (최대 500)
     *   dry_run=1            등록하지 않고 건수·글자 수만 출력 (비용 추정용)
     * PK 범위 조회라 전체 스캔하지 않는다. 대기열 등록만 하며 실제 번역은 translate_pending 이 한다.
     */
    public function translate_backfill($arg_type = null, $arg_after = null, $arg_limit = null, $arg_dry_run = null)
    {
        // CLI 인자 지원: php index.php cron_proc translate_backfill [recruit|resume] [after] [limit] [dry_run 1|0]
        $cli_args = array('type' => $arg_type, 'after' => $arg_after, 'limit' => $arg_limit, 'dry_run' => $arg_dry_run);
        foreach ($cli_args as $key => $val) {
            if (!isset($_GET[$key]) && $val !== null) {
                $_GET[$key] = $val;
            }
        }
        $client_ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        $is_localhost = in_array($client_ip, array('127.0.0.1', '::1'));
        // if (!is_cli() && !$is_localhost) {
        //     header("HTTP/1.1 403 Forbidden");
        //     echo "Forbidden";
        //     exit;
        // }

        $type = isset($_GET['type']) && $_GET['type'] === 'resume' ? 'resume' : 'recruit';
        $after = isset($_GET['after']) ? max(0, (int)$_GET['after']) : 0;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 200;
        $dry_run = isset($_GET['dry_run']) && $_GET['dry_run'] == '1';

        $this->load->model('translationmodel', 'translation_model');
        $tm = $this->translation_model;

        $texts_t = array();
        $texts_h = array();
        $last_idx = $after;

        if ($type === 'recruit') {
            $rows = $tm->getBackfillRecruits($after, $limit);
            foreach ($rows as $row) {
                $texts_t[] = $row['rc_name'];
                $texts_t[] = $row['rc_hash'];
                $texts_h[] = $row['rc_desc'];
                $last_idx = $row['rc_idx'];
            }
        } else {
            $rows = $tm->getBackfillResumes($after, $limit);
            $ru_ids = array();
            foreach ($rows as $row) {
                $texts_t[] = $row['ru_name'];
                $texts_t[] = $row['ru_desc'];
                $ru_ids[] = $row['ru_idx'];
                $last_idx = $row['ru_idx'];
            }
            $texts_t = array_merge($texts_t, $tm->getResumeChildNames($ru_ids));
        }

        // 번역 대상(한글 포함)만 세고 글자 수 합산 (비용 추정: Google v2 는 글자 수 과금)
        $count = 0;
        $chars = 0;
        foreach (array_merge($texts_t, $texts_h) as $text) {
            if ($tm->isTranslatable($text)) {
                $count++;
                $chars += mb_strlen($text, 'UTF-8');
            }
        }

        if (!$dry_run) {
            $tm->enqueue($texts_t, 'T');
            $tm->enqueue($texts_h, 'H');
        }

        echo "[translate_backfill] type={$type} after={$after} rows=" . count($rows)
            . " texts={$count} chars={$chars}" . ($dry_run ? " (dry_run — 등록 안 함)" : " (대기열 등록)") . "\n";
        echo (count($rows) > 0)
            ? "next_after={$last_idx}\n"
            : "완료 — 더 이상 대상 없음\n";
    }

    // 검색엔진 사이트맵 생성 (sitemap.xml 인덱스 + 고정 페이지 + 게재 중 공고)
    // crontab: 0 3 * * * curl -s --resolve nowjob.co.kr:443:127.0.0.1 https://nowjob.co.kr/cron_proc/generate_sitemap > /dev/null 2>&1 (매일 새벽 3시 1회)
    public function generate_sitemap()
    {
        $client_ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        if (!is_cli() && !in_array($client_ip, array('127.0.0.1', '::1'))) {
            header("HTTP/1.1 403 Forbidden");
            echo "Forbidden";
            exit;
        }

        $base = (ENVIRONMENT === 'production') ? 'https://nowjob.co.kr' : 'https://dev.nowjob.co.kr';
        $root = FCPATH;
        $chunk_size = 5000;

        $sql = "SELECT r.rc_idx, r.reg_dt, r.up_dt
                FROM st_recruit r
                JOIN st_member m ON m.mm_idx = r.mm_idx
                WHERE m.mm_status = 'Y'
                  AND r.rc_show_yn = 'Y' AND r.rc_status = 'Y'
                  AND r.rc_sdate <= NOW() AND r.rc_edate >= NOW()
                  AND NOT EXISTS (SELECT 1 FROM st_promotion pm WHERE pm.rc_idx = r.rc_idx AND pm.pm_origin_rc_idx > 0)
                ORDER BY r.rc_idx DESC";
        $query = $this->db->query($sql);
        if (!$query) {
            echo "[generate_sitemap] 공고 조회 실패, 기존 사이트맵 유지\n";
            return;
        }
        $rows = $query->result_array();
        if (count($rows) < 10) {
            echo "[generate_sitemap] 공고 " . count($rows) . "건, 기존 사이트맵 유지\n";
            return;
        }

        $now = date('c');
        $head = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $open = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        $static_paths = array(
            '/', '/recruit/job_list', '/resume/hr_list', '/recruit/job_map', '/resume/hr_map',
            '/recruit/companies', '/community/event_list', '/community/notice_list', '/community/faq_list', '/home/about',
        );
        $xml = $head . $open;
        foreach ($static_paths as $p) {
            $xml .= "  <url><loc>{$base}{$p}</loc><lastmod>{$now}</lastmod></url>\n";
        }
        $ok = $this->_writeSitemapFile($root . 'sitemap_static.xml', $xml . "</urlset>\n");
        $files = array('sitemap_static.xml');

        foreach (array_chunk($rows, $chunk_size) as $i => $chunk) {
            $name = 'sitemap_jobs_' . ($i + 1) . '.xml';
            $xml = $head . $open;
            foreach ($chunk as $row) {
                $dt = ($row['up_dt'] > '2000-01-01') ? $row['up_dt'] : $row['reg_dt'];
                $ts = strtotime((string)$dt) ?: time();
                $xml .= "  <url><loc>{$base}/recruit/job_post/" . (int)$row['rc_idx'] . "</loc><lastmod>" . date('c', $ts) . "</lastmod></url>\n";
            }
            $ok = $this->_writeSitemapFile($root . $name, $xml . "</urlset>\n") && $ok;
            $files[] = $name;
        }

        foreach ((array)glob($root . 'sitemap_jobs_*.xml') as $f) {
            if (!in_array(basename($f), $files, true)) {
                @unlink($f);
            }
        }

        $xml = $head . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($files as $name) {
            $xml .= "  <sitemap><loc>{$base}/{$name}</loc><lastmod>{$now}</lastmod></sitemap>\n";
        }
        $ok = $this->_writeSitemapFile($root . 'sitemap.xml', $xml . "</sitemapindex>\n") && $ok;

        echo "[generate_sitemap] " . ($ok ? "완료" : "일부 파일 쓰기 실패") . " - 공고 " . count($rows) . "건\n";
    }

    // 사이트맵 파일 교체 쓰기 (임시 파일에 쓴 뒤 이름 변경)
    private function _writeSitemapFile($path, $content)
    {
        $tmp = $path . '.tmp';
        if (file_put_contents($tmp, $content) === false) {
            return false;
        }
        return rename($tmp, $path);
    }

}
