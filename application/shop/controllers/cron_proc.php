<?php
defined('BASEPATH') or exit('No direct script access allowed');

// Cron 작업용 컨트롤러 (보안 설정 필요: IP 제한 등)
class Cron_proc extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('common');
        $this->load->model('matchmodel', 'match_model');
        $this->load->model('membermodel', 'member_model');
        $this->load->model('ppuriokatalksettingmodel', 'ppurio_setting_model');
    }

    // 지원 미확인 기업회원에게 알림톡 발송 (설정값 기반)
    public function check_unread_alimtalk()
    {
        // 채팅 기능 제거(2026-11-23): 채팅 메시지의 읽음 여부로 대상을 고르던 작업이라 더 이상 할 일이 없다
        echo "채팅 기능 제거로 중단된 작업입니다.\n";
        return;

        // 동시에 두 번 실행되면 같은 건을 중복 발송할 수 있으므로 한 번에 하나만 실행
        if (!$this->_acquireAlimtalkLock('nowjob_unread_alimtalk_comp')) {
            echo "이미 실행 중\n";
            return;
        }

        // 공통 기본 조건
        $base_where = "
            WHERE r.rc_idx > 0
              AND m.mm_type = 'COMP'
              AND m.mm_status = 'Y'
              AND m.mm_agree_ad = 'Y'
              AND m.alarm_apply = 'Y'
              AND m.mm_phone != ''
              AND (om.mm_idx IS NULL OR om.mm_status NOT IN ('N','H')) /* 채팅 상대(개인)가 탈퇴한 방은 알림 안 보냄 */
        ";

        // 두 설정 타입(usual, subs)에 대해 반복 처리
        $all_sent = 0;
        foreach (array('usual', 'subs') as $pks_type) {
            echo "[DEBUG] === {$pks_type} 설정 처리 시작 ===\n";
            $setting = $this->ppurio_setting_model->getSetting($pks_type);
            if (empty($setting)) {
                echo "⚠️  {$pks_type} 설정 없음\n";
                continue;
            }

            // 시간 조건 확인: 1차 또는 2차 알림 시각에 해당하는가
            $alarm1_time = $setting['comp_apply_alarm1_time'];
            $alarm2_time = $setting['comp_apply_alarm2_time'];
            $is_alarm1 = $this->_isAlarmWindowNow($alarm1_time);
            $is_alarm2 = $this->_isAlarmWindowNow($alarm2_time);
            echo "[DEBUG] {$pks_type} - 1차시간: {$alarm1_time} (일치: " . ($is_alarm1 ? '예' : '아니오') . "), 2차시간: {$alarm2_time} (일치: " . ($is_alarm2 ? '예' : '아니오') . ")\n";

            // 이 타입에서는 시간 조건이 맞지 않으면 skip
            if (!$is_alarm1 && !$is_alarm2) {
                echo "⚠️  {$pks_type} - 시간 조건 미충족, skip\n";
                continue;
            }

            // 설정에서 미열람 알림 재발송 일수 읽기
            $unread_day = (int)$setting['comp_apply_unread_day'];
            echo "[DEBUG] {$pks_type} - 재발송 일수: {$unread_day}일\n";

            // 2차 알림 시각인 경우 신규 채팅방 + N일 주기 재발송
            if ($is_alarm2 && !$is_alarm1) {
                // 2차: 오늘 1차 알림시간 이후 새로 생긴 채팅방 + N일 후 1회 재발송 (날짜 기준)
                $alarm_time_hm = $setting['comp_apply_alarm1_time'];
                $time_where = "
                  AND r.reg_dt >= CONCAT(CURDATE(), ' {$alarm_time_hm}:00')
                  AND (s.as_idx IS NULL OR (s.sent_count = 1 AND DATE(s.sent_dt) <= DATE_SUB(CURDATE(), INTERVAL ? DAY)))
                ";
                echo "[DEBUG] {$pks_type} - 2차 알림 모드 (신규 채팅방 + {$unread_day}일 재발송)\n";
            } else {
                // 1차: 미발송 또는 N일 이상 지난 대상 (날짜 기준) - 1회 재발송만 수행
                $time_where = "
                  AND (s.as_idx IS NULL OR (s.sent_count = 1 AND DATE(s.sent_dt) <= DATE_SUB(CURDATE(), INTERVAL ? DAY)))
                ";
                echo "[DEBUG] {$pks_type} - 1차 알림 모드 (미발송 또는 {$unread_day}일 이상 지난 대상)\n";
            }

            $where_condition = $base_where . $time_where;

            // 발송 대상 조회 (2차, 1차 모두 bind 파라미터 필요)
            $rooms = $this->db->query("
                SELECT r.rm_idx, r.rc_idx, r.ru_idx,
                       rc.mm_idx AS comp_mm_idx,
                       m.mm_id AS comp_mm_id, m.mm_phone, m.mm_comp_name
                FROM st_room r
                INNER JOIN st_recruit rc ON r.rc_idx = rc.rc_idx
                INNER JOIN st_member m ON rc.mm_idx = m.mm_idx
                LEFT JOIN st_resume oru ON r.ru_idx = oru.ru_idx
                LEFT JOIN st_member om ON oru.mm_idx = om.mm_idx
                LEFT JOIN st_alimtalk_sent s ON r.rm_idx = s.rm_idx
                {$where_condition}
            ", array($unread_day))->result_array();

            echo "[DEBUG] {$pks_type} - 발송 대상 조회 결과: " . count($rooms) . "건\n";

            if (empty($rooms)) {
                echo "⚠️  {$pks_type} - 발송 대상 없음\n";
                continue;
            }

            $sent = $this->_processUnreadAlimtalk($rooms);
            $all_sent += $sent;
        }

        if ($all_sent == 0) {
            echo "⚠️  전체 발송 대상 없음\n";
        } else {
            echo "✅ 완료 - 전체 발송 건수: {$all_sent}\n";
        }
    }

    // check_unread_alimtalk의 실제 발송 로직 (MongoDB 조회 및 알림톡 발송)
    private function _processUnreadAlimtalk($rooms)
    {
        // MongoDB 연결
        $uri = get_mongo_uri();
        $dbName = get_mongo_db_name();

        try {
            @$mongo = new Mongo($uri);
            $db = $mongo->$dbName;
            $collection = $db->room;
            echo "[DEBUG] MongoDB 연결 성공\n";
        } catch (Exception $e) {
            echo "❌ MongoDB 연결 오류: " . $e->getMessage() . "\n";
            return 0;
        }

        // PpurioClient 로드
        $ppurioPath = dirname(dirname(APPPATH)) . '/application/common/libraries/PpurioClient.php';
        if (!file_exists($ppurioPath)) {
            echo "❌ PpurioClient 파일 없음: " . $ppurioPath . "\n";
            return 0;
        }
        require_once($ppurioPath);
        $ppurio = new CI_PpurioClient();
        echo "[DEBUG] PpurioClient 로드 성공\n";

        $sent_count = 0;
        echo "[DEBUG] 처리할 채팅방 개수: " . count($rooms) . "\n";

        // 각 채팅방에서 미확인 메시지 확인 후 발송
        foreach ($rooms as $row) {
            try {
                $room = $collection->findOne(array('rm_idx' => (int)$row['rm_idx']));
                if (!$room || !isset($room['rm_messages']) || empty($room['rm_messages'])) {
                    echo "[DEBUG] rm_idx={$row['rm_idx']}: 메시지 없음\n";
                    continue;
                }

                // chat_type="recruit"인 메시지 중 기업회원이 읽지 않은 것이 있는지 확인
                $has_unread_recruit_msg = false;
                foreach ($room['rm_messages'] as $msg) {
                    if (!isset($msg['chat_type']) || $msg['chat_type'] != 'recruit') {
                        continue;
                    }
                    if (!isset($msg['mg_reads'])) continue;

                    foreach ($msg['mg_reads'] as $read) {
                        if (isset($read['user_id']) && $read['user_id'] == $row['comp_mm_id']
                            && isset($read['read_yn']) && $read['read_yn'] == 'N') {
                            $has_unread_recruit_msg = true;
                            break 2;
                        }
                    }
                }

                if (!$has_unread_recruit_msg) {
                    echo "[DEBUG] rm_idx={$row['rm_idx']}: 미읽음 메시지 없음\n";
                    continue;
                }

                echo "[DEBUG] rm_idx={$row['rm_idx']}, comp_mm_idx={$row['comp_mm_idx']}, 전화={$row['mm_phone']}: 발송 시도\n";

                // 미확인 → 카카오 알림톡 발송
                $result = $ppurio->sendUnreadNotificationAlimtalk(
                    $row['mm_phone'],
                    array(),
                    array()
                );

                $is_success = isset($result['ok']) && $result['ok'] === true;
                echo "[DEBUG] API 응답: " . json_encode($result) . "\n";

                if ($is_success) {
                    // 발송 성공 시에만 이력 기록
                    $db_result = $this->db->query(
                        "INSERT INTO st_alimtalk_sent (rm_idx, comp_mm_idx, sent_dt, sent_count)
                         VALUES (?, ?, NOW(), 1)
                         ON DUPLICATE KEY UPDATE sent_dt = NOW(), sent_count = sent_count + 1",
                        array($row['rm_idx'], $row['comp_mm_idx'])
                    );

                    if ($db_result) {
                        echo "✅ rm_idx={$row['rm_idx']}: 발송 및 DB 저장 성공\n";
                        $sent_count++;
                    } else {
                        echo "❌ rm_idx={$row['rm_idx']}: DB 저장 실패 - " . $this->db->last_query() . "\n";
                    }
                } else {
                    echo "❌ rm_idx={$row['rm_idx']}: 뿌리오 API 발송 실패\n";
                }

            } catch (Exception $e) {
                echo "❌ rm_idx={$row['rm_idx']}: 예외 발생 - " . $e->getMessage() . "\n";
                continue;
            }
        }

        echo "[DEBUG] 총 발송 건수: {$sent_count}\n";
        return $sent_count;
    }

    // 공고 미확인 개인회원에게 알림톡 발송 (설정값 기반)
    public function check_unread_alimtalk_mem()
    {
        // 채팅 기능 제거(2026-11-23): 채팅 메시지의 읽음 여부로 대상을 고르던 작업이라 더 이상 할 일이 없다
        echo "채팅 기능 제거로 중단된 작업입니다.\n";
        return;

        // 동시에 두 번 실행되면 같은 건을 중복 발송할 수 있으므로 한 번에 하나만 실행
        if (!$this->_acquireAlimtalkLock('nowjob_unread_alimtalk_mem')) {
            echo "이미 실행 중\n";
            return;
        }

        // 공통 기본 조건
        $base_where = "
            WHERE r.ru_idx > 0
              AND m.mm_type = 'MEM'
              AND m.mm_status = 'Y'
              AND m.mm_agree_ad = 'Y'
              AND m.alarm_chat = 'Y'
              AND m.alarm_apply = 'Y'
              AND m.mm_phone != ''
              AND (om.mm_idx IS NULL OR om.mm_status NOT IN ('N','H')) /* 채팅 상대(기업)가 탈퇴한 방은 알림 안 보냄 */
        ";

        // 두 설정 타입(usual, subs)에 대해 반복 처리
        $all_sent = 0;
        foreach (array('usual', 'subs') as $pks_type) {
            echo "[DEBUG] === {$pks_type} 설정 처리 시작 ===\n";
            $setting = $this->ppurio_setting_model->getSetting($pks_type);
            if (empty($setting)) {
                echo "⚠️  {$pks_type} 설정 없음\n";
                continue;
            }

            // 시간 조건 확인: 1차 또는 2차 알림 시각에 해당하는가
            $alarm1_time = $setting['comp_apply_alarm1_time'];
            $alarm2_time = $setting['comp_apply_alarm2_time'];
            $is_alarm1 = $this->_isAlarmWindowNow($alarm1_time);
            $is_alarm2 = $this->_isAlarmWindowNow($alarm2_time);
            echo "[DEBUG] {$pks_type} - 1차시간: {$alarm1_time} (일치: " . ($is_alarm1 ? '예' : '아니오') . "), 2차시간: {$alarm2_time} (일치: " . ($is_alarm2 ? '예' : '아니오') . ")\n";

            // 이 타입에서는 시간 조건이 맞지 않으면 skip
            if (!$is_alarm1 && !$is_alarm2) {
                echo "⚠️  {$pks_type} - 시간 조건 미충족, skip\n";
                continue;
            }

            // 설정에서 미열람 알림 재발송 일수 읽기
            $unread_day = (int)$setting['mem_apply_unread_day'];
            echo "[DEBUG] {$pks_type} - 재발송 일수: {$unread_day}일\n";

            // 2차 알림 시각인 경우 신규 채팅방 + N일 주기 재발송
            if ($is_alarm2 && !$is_alarm1) {
                // 2차: 오늘 1차 알림시간 이후 새로 생긴 채팅방 + N일 후 1회 재발송 (날짜 기준)
                $alarm_time_hm = $setting['mem_apply_alarm1_time'];
                $time_where = "
                  AND r.reg_dt >= CONCAT(CURDATE(), ' {$alarm_time_hm}:00')
                  AND (s.as_idx IS NULL OR (s.sent_count = 1 AND DATE(s.sent_dt) <= DATE_SUB(CURDATE(), INTERVAL ? DAY)))
                ";
                echo "[DEBUG] {$pks_type} - 2차 알림 모드 (신규 채팅방 + {$unread_day}일 재발송)\n";
            } else {
                // 1차: 미발송 또는 N일 이상 지난 대상 (날짜 기준) - 1회 재발송만 수행
                $time_where = "
                  AND (s.as_idx IS NULL OR (s.sent_count = 1 AND DATE(s.sent_dt) <= DATE_SUB(CURDATE(), INTERVAL ? DAY)))
                ";
                echo "[DEBUG] {$pks_type} - 1차 알림 모드 (미발송 또는 {$unread_day}일 이상 지난 대상)\n";
            }

            $where_condition = $base_where . $time_where;

            // 발송 대상 조회 (2차, 1차 모두 bind 파라미터 필요)
            $rooms = $this->db->query("
                SELECT r.rm_idx, r.rc_idx, r.ru_idx,
                       ru.mm_idx AS mem_mm_idx,
                       m.mm_id AS mem_mm_id, m.mm_phone, m.mm_name
                FROM st_room r
                INNER JOIN st_resume ru ON r.ru_idx = ru.ru_idx
                INNER JOIN st_member m ON ru.mm_idx = m.mm_idx
                LEFT JOIN st_recruit orc ON r.rc_idx = orc.rc_idx
                LEFT JOIN st_member om ON orc.mm_idx = om.mm_idx
                LEFT JOIN st_alimtalk_sent_mem s ON r.rm_idx = s.rm_idx
                {$where_condition}
            ", array($unread_day))->result_array();

            echo "[DEBUG] {$pks_type} - 발송 대상 조회 결과: " . count($rooms) . "건\n";

            if (empty($rooms)) {
                echo "⚠️  {$pks_type} - 발송 대상 없음\n";
                continue;
            }

            $sent = $this->_processUnreadAlimtalkMem($rooms);
            $all_sent += $sent;
        }

        if ($all_sent == 0) {
            echo "⚠️  전체 발송 대상 없음\n";
        } else {
            echo "✅ 완료 - 전체 발송 건수: {$all_sent}\n";
        }
    }

    // check_unread_alimtalk_mem의 실제 발송 로직 (MongoDB 조회 및 알림톡 발송)
    private function _processUnreadAlimtalkMem($rooms)
    {
        // MongoDB 연결
        $uri = get_mongo_uri();
        $dbName = get_mongo_db_name();

        try {
            @$mongo = new Mongo($uri);
            $db = $mongo->$dbName;
            $collection = $db->room;
            echo "[DEBUG] MongoDB 연결 성공\n";
        } catch (Exception $e) {
            echo "❌ MongoDB 연결 오류: " . $e->getMessage() . "\n";
            return 0;
        }

        // PpurioClient 로드
        $ppurioPath = dirname(dirname(APPPATH)) . '/application/common/libraries/PpurioClient.php';
        if (!file_exists($ppurioPath)) {
            echo "❌ PpurioClient 파일 없음: " . $ppurioPath . "\n";
            return 0;
        }
        require_once($ppurioPath);
        $ppurio = new CI_PpurioClient();
        echo "[DEBUG] PpurioClient 로드 성공\n";

        $sent_count = 0;
        echo "[DEBUG] 처리할 채팅방 개수: " . count($rooms) . "\n";

        // 각 채팅방에서 미확인 메시지 확인 후 발송
        foreach ($rooms as $row) {
            try {
                $room = $collection->findOne(array('rm_idx' => (int)$row['rm_idx']));
                if (!$room || !isset($room['rm_messages']) || empty($room['rm_messages'])) {
                    echo "[DEBUG] rm_idx={$row['rm_idx']}: 메시지 없음\n";
                    continue;
                }

                // chat_type="recruit"인 메시지 중 개인회원이 읽지 않은 것이 있는지 확인
                $has_unread_recruit_msg = false;
                foreach ($room['rm_messages'] as $msg) {
                    if (!isset($msg['chat_type']) || $msg['chat_type'] != 'recruit') {
                        continue;
                    }
                    if (!isset($msg['mg_reads'])) continue;

                    foreach ($msg['mg_reads'] as $read) {
                        if (isset($read['user_id']) && $read['user_id'] == $row['mem_mm_id']
                            && isset($read['read_yn']) && $read['read_yn'] == 'N') {
                            $has_unread_recruit_msg = true;
                            break 2;
                        }
                    }
                }

                if (!$has_unread_recruit_msg) {
                    echo "[DEBUG] rm_idx={$row['rm_idx']}: 미읽음 메시지 없음\n";
                    continue;
                }

                echo "[DEBUG] rm_idx={$row['rm_idx']}, mem_mm_idx={$row['mem_mm_idx']}, 전화={$row['mm_phone']}: 발송 시도\n";

                // 미확인 → 카카오 알림톡 발송
                $result = $ppurio->sendPersonalUnreadNotificationAlimtalk(
                    $row['mm_phone'],
                    array(),
                    array()
                );

                $is_success = isset($result['ok']) && $result['ok'] === true;
                echo "[DEBUG] API 응답: " . json_encode($result) . "\n";

                if ($is_success) {
                    // 발송 성공 시에만 이력 기록
                    $db_result = $this->db->query(
                        "INSERT INTO st_alimtalk_sent_mem (rm_idx, mem_mm_idx, sent_dt, sent_count)
                         VALUES (?, ?, NOW(), 1)
                         ON DUPLICATE KEY UPDATE sent_dt = NOW(), sent_count = sent_count + 1",
                        array($row['rm_idx'], $row['mem_mm_idx'])
                    );

                    if ($db_result) {
                        echo "✅ rm_idx={$row['rm_idx']}: 발송 및 DB 저장 성공\n";
                        $sent_count++;
                    } else {
                        echo "❌ rm_idx={$row['rm_idx']}: DB 저장 실패 - " . $this->db->last_query() . "\n";
                    }
                } else {
                    echo "❌ rm_idx={$row['rm_idx']}: 뿌리오 API 발송 실패\n";
                }

            } catch (Exception $e) {
                echo "❌ rm_idx={$row['rm_idx']}: 예외 발생 - " . $e->getMessage() . "\n";
                continue;
            }
        }

        echo "[DEBUG] 총 발송 건수: {$sent_count}\n";
        return $sent_count;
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
        $any_due = false;
        foreach (array('usual', 'subs') as $pre_type) {
            $pre_setting = $this->ppurio_setting_model->getSetting($pre_type);
            if (empty($pre_setting)) continue;
            if ($this->_isMatchDayToday($pre_setting['comp_match_days']) && $this->_isAlarmWindowNow($pre_setting['comp_match_alarm1_time'])) {
                $any_due = true;
            }
            if ($this->_isMatchDayToday($pre_setting['mem_match_days']) && $this->_isAlarmWindowNow($pre_setting['mem_match_alarm1_time'])) {
                $any_due = true;
            }
        }
        if (!$any_due) {
            echo "⚠️  발송 대상 시각 아님\n";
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

        foreach (array('usual', 'subs') as $pks_type) {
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
                // 이번 주 발송 이력(수신인별)을 먼저 읽고, 수신인당 "이미 보낸 수 + 5"건까지만 후보로 모은다
                $sent_map_corp = $this->_loadRecentSentMap('COMP');
                $matches_for_corp = $this->_collectBoundedMatches($resumes, $recruits, $comp_cond_arr, true, $sent_map_corp);
                echo "[DEBUG] 기업 매칭 후보(수신인별 상한 적용): " . count($matches_for_corp) . "건\n";
                $sent_corp = $this->_sendCorpAlimtalk($matches_for_corp, $current_week, $ppurio);
                unset($matches_for_corp, $sent_map_corp);
                echo "[DEBUG] 기업 발송 완료: {$sent_corp}건\n";
                $total_sent_corp += $sent_corp;
            }

            // 개인 매칭 처리
            if ($mem_due) {
                echo "[DEBUG] 개인 매칭 계산 시작...\n";
                $sent_map_mem = $this->_loadRecentSentMap('MEM');
                $matches_for_member = $this->_collectBoundedMatches($resumes, $recruits, $mem_cond_arr, false, $sent_map_mem);
                echo "[DEBUG] 개인 매칭 후보(수신인별 상한 적용): " . count($matches_for_member) . "건\n";
                $sent_member = $this->_sendMemberAlimtalk($matches_for_member, $current_week, $ppurio);
                unset($matches_for_member, $sent_map_mem);
                echo "[DEBUG] 개인 발송 완료: {$sent_member}건\n";
                $total_sent_member += $sent_member;
            }
        }

        // 4. 실행 결과 출력
        $elapsed = round(microtime(true) - $start_time, 2);
        if ($total_sent_corp == 0 && $total_sent_member == 0) {
            echo "⚠️  발송 대상 시각 아님\n";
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
     * 묶음에는 최신 $limit건(등록일 기준)만 남긴다. 같은 대상은 한 번만 넣는다.
     */
    private function _addBoundedCandidate(&$bucket, $target_id, $resume_row, $recruit_row, $reg_ts, $limit)
    {
        if (isset($bucket[$target_id])) return;

        $item = array('resume' => $resume_row, 'recruit' => $recruit_row, 'reg_ts' => $reg_ts);
        if (count($bucket) < $limit) {
            $bucket[$target_id] = $item;
            return;
        }

        // 묶음이 가득 찼으면 가장 오래된 항목과 비교해서 더 최신이면 교체
        $min_key = null;
        $min_ts = null;
        foreach ($bucket as $key => $existing) {
            if ($min_ts === null || $existing['reg_ts'] < $min_ts) {
                $min_ts = $existing['reg_ts'];
                $min_key = $key;
            }
        }
        if ($reg_ts > $min_ts) {
            unset($bucket[$min_key]);
            $bucket[$target_id] = $item;
        }
    }

    /**
     * 매칭 후보를 수신인별로 상한을 두고 모은다 (메모리 절약용, 결과는 전체 계산과 같음)
     * - 수신인별 상한 = 5 + 이번 주 이미 보낸 대상 수
     *   (이미 보낸 것이 최대 그만큼 섞여 있어도, 미발송 최신 5건은 항상 상한 안에 들어간다)
     * - $is_corp: true면 수신인=기업(공고 쪽), 대상=개인(이력서 쪽)
     * 반환: array(array('resume' => 행, 'recruit' => 행), ...)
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

        // 2) 지역 조건이 켜져 있으면 지역 → 대상 목록 인덱스를 만든다 (전체 쌍 비교 대신 같은 지역만 확인)
        $area_cache = array();
        $tgt_by_area = array();
        $recv_areas = array();
        if ($use_area) {
            foreach ($tgt_rows as $row) {
                $area = $this->_rowArea($row, $area_cache);
                if ($area !== null) {
                    $tgt_by_area[$area][$row[$tgt_unit_key]] = true;
                }
            }
            foreach ($recv_rows as $row) {
                $area = $this->_rowArea($row, $area_cache);
                if ($area !== null) {
                    $recv_areas[$row[$recv_unit_key]][$area] = true;
                }
            }
        }
        $all_tgt_ids = array_keys($tgt_first);

        // 3) 수신 단위별로 후보를 찾고, 수신인(mm_idx) 묶음에 상한을 두고 넣는다
        $buckets = array();
        foreach ($recv_first as $unit => $recv_row) {
            if ($use_area) {
                if (!isset($recv_areas[$unit])) continue;
                $cand_ids = array();
                foreach ($recv_areas[$unit] as $area => $flag) {
                    if (!isset($tgt_by_area[$area])) continue;
                    foreach ($tgt_by_area[$area] as $tid => $flag2) {
                        $cand_ids[$tid] = true;
                    }
                }
                $cand_ids = array_keys($cand_ids);
            } else {
                $cand_ids = $all_tgt_ids;
            }
            if (empty($cand_ids)) continue;

            $mm_idx = $recv_row['mm_idx'];
            if (!isset($buckets[$mm_idx])) $buckets[$mm_idx] = array();
            $limit = 5 + (isset($sent_map[$mm_idx]) ? count($sent_map[$mm_idx]) : 0);

            foreach ($cand_ids as $tid) {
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
                $this->_addBoundedCandidate($buckets[$mm_idx], $tid, $resume_row, $recruit_row, $reg_ts, $limit);
            }
        }

        // 4) 묶음을 발송 함수가 쓰는 형태(행 배열)로 펼친다
        $result = array();
        foreach ($buckets as $bucket) {
            foreach ($bucket as $item) {
                $result[] = array('resume' => $item['resume'], 'recruit' => $item['recruit']);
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

            // 주소 → 지역 매핑 캐시 (DB 쿼리 최소화)
            $area_cache = array();

            // 각 공고별로 반복
            foreach ($recruits_by_rc as $rc_idx => $recruit_data) {
                $recruit_main = $recruit_data['recruit'];
                $recruit_matched_resumes = array(); // 이 공고에 매칭된 이력서 ru_idx들

                // 공고의 첫번째 주소부터 순서대로 시도 (RECRUIT 우선, 그 다음 expose)
                foreach ($recruit_data['addresses'] as $recruit_addr) {
                    // 캐시 확인
                    if (!isset($area_cache[$recruit_addr])) {
                        $area_cache[$recruit_addr] = $this->_extractAreaSido($recruit_addr);
                    }
                    $recruit_area = $area_cache[$recruit_addr];

                    // 각 이력서별로 반복
                    foreach ($resumes_by_ru as $ru_idx => $resume_data) {
                        // 이 공고에 이미 매칭된 이력서면 skip
                        if (in_array($ru_idx, $recruit_matched_resumes)) continue;

                        $resume_main = $resume_data['resume'];
                        // 이력서의 주소를 첫번째부터 순서대로 시도
                        foreach ($resume_data['addresses'] as $resume_addr) {
                            // 캐시 확인
                            if (!isset($area_cache[$resume_addr])) {
                                $area_cache[$resume_addr] = $this->_extractAreaSido($resume_addr);
                            }
                            $resume_area = $area_cache[$resume_addr];

                            // 지역 일치 확인 (둘 다 null이면 매칭 제외)
                            if ($recruit_area !== null && $resume_area !== null
                                && $recruit_area === $resume_area
                                && $this->_isMatched($resume_main, $recruit_main, $comp_cond_arr)) {
                                $matches_for_corp[] = array(
                                    'recruit' => $recruit_main,
                                    'resume' => $resume_main
                                );
                                // 이 공고에 매칭된 이력서 기록 (같은 공고에는 한 번만)
                                $recruit_matched_resumes[] = $ru_idx;
                                break; // 이력서의 주소 루프 탈출 (이 이력서는 이 공고에 한 번만)
                            }
                        }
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

            // 주소 → 지역 매핑 캐시 (DB 쿼리 최소화)
            $area_cache = array();

            // 각 이력서별로 반복
            foreach ($resumes_by_ru as $ru_idx => $resume_data) {
                $resume_main = $resume_data['resume'];
                $resume_matched_recruits = array(); // 이 이력서가 매칭된 공고 rc_idx들

                // 이력서의 첫번째 주소부터 순서대로 시도
                foreach ($resume_data['addresses'] as $resume_addr) {
                    // 캐시 확인
                    if (!isset($area_cache[$resume_addr])) {
                        $area_cache[$resume_addr] = $this->_extractAreaSido($resume_addr);
                    }
                    $resume_area = $area_cache[$resume_addr];

                    // 각 공고별로 반복
                    foreach ($recruits_by_rc as $rc_idx => $recruit_data) {
                        // 이 이력서가 이미 이 공고에 매칭됨?
                        if (in_array($rc_idx, $resume_matched_recruits)) continue;

                        $recruit_main = $recruit_data['recruit'];
                        // 공고의 주소를 첫번째부터 순서대로 시도 (RECRUIT 우선, 그 다음 expose)
                        foreach ($recruit_data['addresses'] as $recruit_addr) {
                            // 캐시 확인
                            if (!isset($area_cache[$recruit_addr])) {
                                $area_cache[$recruit_addr] = $this->_extractAreaSido($recruit_addr);
                            }
                            $recruit_area = $area_cache[$recruit_addr];

                            // 지역 일치 확인 (둘 다 null이면 매칭 제외)
                            if ($recruit_area !== null && $resume_area !== null
                                && $recruit_area === $resume_area
                                && $this->_isMatched($resume_main, $recruit_main, $mem_cond_arr)) {
                                $matches_for_member[] = array(
                                    'resume' => $resume_main,
                                    'recruit' => $recruit_main
                                );
                                // 이 이력서가 이 공고에 매칭됨 기록 (같은 이력서-공고는 한 번만)
                                $resume_matched_recruits[] = $rc_idx;
                                break; // 공고의 주소 루프 탈출 (이 공고는 이 이력서에 한 번만)
                            }
                        }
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
     * - 기업마다 메시지 1통, 이번 주 아직 안 보낸 추천 이력서를 최신순 최대 5건 기록
     * - 광고 동의(Y): 알림톡 + 푸시 + 정보형 SMS / 미응답(빈값): (광고) SMS만
     * 반환: 발송 성공한 기업 수
     */
    private function _sendCorpAlimtalk($matches, $current_week, $ppurio)
    {
        return $this->_sendMatchNotices($matches, array(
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
     * - 개인마다 메시지 1통, 이번 주 아직 안 보낸 추천 공고를 최신순 최대 5건 기록
     * - 광고 동의(Y): 알림톡 + 푸시 + 정보형 SMS / 미응답(빈값): (광고) SMS만
     * 반환: 발송 성공한 개인 수
     */
    private function _sendMemberAlimtalk($matches, $current_week, $ppurio)
    {
        return $this->_sendMatchNotices($matches, array(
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
     */
    private function _sendMatchNotices($matches, $cfg, $current_week, $ppurio)
    {
        if (empty($matches)) return 0;

        // 수신인당 기록할 최대 매칭 건수
        $per_receiver_limit = 5;

        // 1) 수신인(mm_idx)별로 매칭 묶기 + 같은 대상은 한 번만
        $groups = array();
        foreach ($matches as $match) {
            $receiver = $match[$cfg['receiver_side']];
            $target = $match[$cfg['target_side']];
            $receiver_idx = $receiver['mm_idx'];
            $target_idx = $target[$cfg['target_id']];

            if (!isset($groups[$receiver_idx])) {
                $groups[$receiver_idx] = array('receiver' => $receiver, 'items' => array());
            }
            if (isset($groups[$receiver_idx]['items'][$target_idx])) continue;

            $groups[$receiver_idx]['items'][$target_idx] = array(
                'target_idx'  => $target_idx,
                'source_idx'  => $match[$cfg['receiver_side']][$cfg['source_id']],
                'target_name' => $target[$cfg['target_name']],
                'reg_ts'      => strtotime($target['reg_dt']),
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
                "SELECT target_key FROM st_match_alimtalk_sent
                 WHERE sender_type = ? AND receiver_mm_idx = ? AND sent_dt >= DATE_SUB(NOW(), INTERVAL ? DAY)
                 UNION
                 SELECT target_key FROM st_match_sms_sent
                 WHERE sender_type = ? AND receiver_mm_idx = ? AND sent_dt >= DATE_SUB(NOW(), INTERVAL ? DAY)",
                array($cfg['sender_type'], $receiver_idx, $cooldown,
                      $cfg['sender_type'], $receiver_idx, $cooldown)
            )->result_array();
            $sent_keys = array();
            foreach ($sent_rows as $row) {
                $sent_keys[(string)$row['target_key']] = true;
            }

            // 3) 안 보낸 것만 최신순으로 최대 5건
            $items = array();
            foreach ($group['items'] as $item) {
                if (!isset($sent_keys[(string)$item['target_idx']])) {
                    $items[] = $item;
                }
            }
            if (empty($items)) continue;
            usort($items, function ($a, $b) {
                if ($a['reg_ts'] == $b['reg_ts']) return 0;
                return ($a['reg_ts'] > $b['reg_ts']) ? -1 : 1;
            });
            $items = array_slice($items, 0, $per_receiver_limit);
            $first = $items[0];

            echo "[DEBUG] [{$cfg['label']}] 수신 mm_idx={$receiver_idx}, 동의=" . ($is_agreed ? 'Y' : '빈값') . ", 기록 대상 " . count($items) . "건\n";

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
                    $sent++;

                    // AI 매칭 PUSH 알림 (가장 최신 1건)
                    sendMatchPush($receiver_idx, $cfg['sender_type'], $first['target_name'], $first['target_idx']);

                    // 정보형 SMS 추가 발송 (결과는 st_sms_send_list에 기록, 실패해도 알림톡 성공은 유지)
                    $sms_result = $this->common->sendNotificationSms($receiver['mm_phone'], $sms['msg'], 'LMS', $sms['subject']);
                    echo "[DEBUG] [{$cfg['label']}] 정보형 SMS code=" . (isset($sms_result['code']) ? $sms_result['code'] : 'N/A') . "\n";
                }
            } else {
                // 미응답 회원: (광고) SMS만
                $sms_result = $this->common->sendNotificationSms($receiver['mm_phone'], $sms['msg'], 'LMS', $sms['subject']);
                $ok = isset($sms_result['code']) && $sms_result['code'] === '00';
                echo "[DEBUG] [{$cfg['label']}] 광고 SMS code=" . (isset($sms_result['code']) ? $sms_result['code'] : 'N/A') . "\n";

                if ($ok) {
                    $this->_insertMatchSent('st_match_sms_sent', $cfg['sender_type'], $receiver_idx, $items, $current_week);
                    $sent++;
                }
            }

            // API 과부하 방지
            usleep(100000); // 0.1초
        }

        return $sent;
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
            // from=match: 알림으로 들어왔음을 표시 (뒤로가기 목적지 규칙용, add.js getMatchEntryBackUrl)
            $link = $base_url . ($is_corp ? '/compage/match_list' : '/mypage/match_list') . '?from=match';
            $button = $is_corp ? '[추천인재 보러가기]' : '[추천공고 보러가기]';
        } else {
            $link = $base_url . ($is_corp ? '/resume/hr_post/' : '/recruit/job_post/') . (int)$target_idx . '?from=match';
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
                    "SELECT mm_idx FROM st_recruit WHERE rc_idx = ? AND rc_status = 'Y' AND rc_show_yn = 'Y'",
                    array($row['rc_idx'])
                )->row_array();
                if (!$recruit_info) continue;

                // 공고 주인(받는 기업)이 탈퇴(N/H)·정지 등 정상 회원이 아니면 발송하지 않음
                $recruit_owner = $this->member_model->getMember(array("mm_idx" => $recruit_info["mm_idx"]));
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
     * 이력서를 ru_idx별로 주소 배열로 그룹화
     * 각 이력서의 주소들을 ad_idx 순서대로 배열에 저장 (지번주소 기준)
     */
    private function _groupResumesByRuIdx($resumes)
    {
        $grouped = array();

        foreach ($resumes as $resume) {
            $ru_idx = $resume['ru_idx'];
            if (!isset($grouped[$ru_idx])) {
                $grouped[$ru_idx] = array(
                    'resume' => $resume,
                    'addresses' => array()
                );
            }
            // 주소 배열에 추가 (중복 방지) - 지번(ad_jibun) 없으면 일반주소(ad_addr)로 대체
            $addr = !empty($resume['ad_jibun']) ? $resume['ad_jibun'] : $resume['ad_addr'];
            if (!in_array($addr, $grouped[$ru_idx]['addresses'])) {
                $grouped[$ru_idx]['addresses'][] = $addr;
            }
        }

        return $grouped;
    }

    /**
     * 공고를 rc_idx별로 주소 배열로 그룹화
     * 각 공고의 주소들을 ad_idx 순서대로 배열에 저장 (지번주소 기준)
     */
    private function _groupRecruitsByRcIdx($recruits)
    {
        $grouped = array();

        foreach ($recruits as $recruit) {
            $rc_idx = $recruit['rc_idx'];
            if (!isset($grouped[$rc_idx])) {
                $grouped[$rc_idx] = array(
                    'recruit' => $recruit,
                    'addresses' => array()
                );
            }
            // 주소 배열에 추가 (중복 방지) - 지번(ad_jibun) 없으면 일반주소(ad_addr)로 대체
            $addr = !empty($recruit['ad_jibun']) ? $recruit['ad_jibun'] : $recruit['ad_addr'];
            if (!in_array($addr, $grouped[$rc_idx]['addresses'])) {
                $grouped[$rc_idx]['addresses'][] = $addr;
            }
        }

        return $grouped;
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

    // 채팅 첨부파일 30일 경과분 자동 삭제
    // crontab: 0 2 * * * curl -s https://nowjob.co.kr/cron_proc/cleanup_expired_chat_files > /dev/null 2>&1
    public function cleanup_expired_chat_files()
    {
        $target_dirs = [
            FCPATH . 'resource/uploads/chat',
            FCPATH . 'resource/uploads/chat/resize',
        ];
         $expire_seconds = 30 * 24 * 60 * 60; // 30일
        //$expire_seconds = 1 * 24 * 60 * 60; // 1일 (테스트용)
        $now = time(); // 현재 시간
        $deleted = 0;

        foreach ($target_dirs as $dir) {
            if (!is_dir($dir)) continue;
            foreach (glob($dir . '/*') as $file) {
                if (!is_file($file)) continue;
                // filemtime은 파일의 마지막 수정 시간
                // 채팅 파일은 업로드 후 수정되지 않으므로 filemtime = 업로드 시간
                if (($now - filemtime($file)) > $expire_seconds) {
                    if (@unlink($file)) {
                        $deleted++;
                    }
                }
            }
        }

        echo "[cleanup_expired_chat_files] 삭제된 파일 수: {$deleted}\n";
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

    // 전원 퇴장(CLOSED) 후 30일 경과한 채팅방 메시지 삭제
    // crontab: 0 3 * * * curl -s https://nowjob.co.kr/cron_proc/cleanup_closed_room_messages > /dev/null 2>&1
    public function cleanup_closed_room_messages()
    {
        // 채팅 기능 제거(2026-11-23): 채팅 저장소를 쓰지 않으므로 정리할 대상이 없다
        echo "채팅 기능 제거로 중단된 작업입니다.\n";
        return;

        $uri = get_mongo_uri();
        $dbName = get_mongo_db_name();
        $expire_seconds = 30 * 24 * 60 * 60; // 30일
        //$expire_seconds = 1 * 24 * 60 * 60; // 1일 (테스트용)

        try {
            @$mongo = new Mongo($uri);
            $db = $mongo->$dbName;
            $collection = $db->room;
            echo "[DEBUG] MongoDB 연결 성공\n";
        } catch (Exception $e) {
            echo "❌ MongoDB 연결 오류: " . $e->getMessage() . "\n";
            return;
        }

        $cursor = $collection->find(
            ['rm_status' => 'CLOSED'],
            ['rm_idx' => 1, 'rm_users' => 1, 'rm_messages' => 1]
        );

        $now = time();
        $cleared = 0;
        $checked = 0;

        foreach ($cursor as $room) {
            $checked++;

            // 이미 비어있으면 skip (멱등성)
            if (empty($room['rm_messages'])) continue;

            // rm_users[].exit_dt 중 최댓값 = 방이 CLOSED된 시점
            $max_exit_sec = null;
            if (!empty($room['rm_users'])) {
                foreach ($room['rm_users'] as $u) {
                    if (isset($u['exit_dt']) && $u['exit_dt'] instanceof MongoDate) {
                        if ($max_exit_sec === null || $u['exit_dt']->sec > $max_exit_sec) {
                            $max_exit_sec = $u['exit_dt']->sec;
                        }
                    }
                }
            }

            // exit_dt를 알 수 없으면 판단 불가 - skip
            if ($max_exit_sec === null) continue;

            if (($now - $max_exit_sec) < $expire_seconds) continue;

            $collection->update(
                ['rm_idx' => $room['rm_idx']],
                ['$set' => ['rm_messages' => []]]
            );
            $cleared++;
            echo "[DEBUG] rm_idx={$room['rm_idx']}: 메시지 삭제 완료\n";
        }

        echo "[cleanup_closed_room_messages] 확인: {$checked}건, 메시지 삭제: {$cleared}건\n";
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
     * 읽기 전용 - 알림톡 발송 및 이력 기록 없음
     *
     * 사용법: /cron_proc/test_match_by_recruit/125/25   (mm_idx/rc_idx)
     */
    public function test_match_by_recruit($mm_idx = 4, $rc_idx = 313)
    {
        $mm_idx = intval($mm_idx);
        $rc_idx = intval($rc_idx);
        echo "[TEST] 기업 매칭 테스트 - mm_idx={$mm_idx}, rc_idx={$rc_idx}\n";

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

        // 2. 공고 지역 (area 조건용)
        $area_cache = array();
        $recruit_areas = $this->_collectAreas($recruit_data['addresses'], $area_cache);
        echo "[TEST] 공고 지역: " . (empty($recruit_areas) ? '없음' : implode(', ', $recruit_areas)) . "\n";

        // 3. 활성 이력서 전체 + 이력서별 지역 미리 계산 (reg_dt 최신순)
        $resumes_by_ru = $this->_groupResumesByRuIdx($this->_getActiveResumes());
        echo "[TEST] 활성 이력서: " . count($resumes_by_ru) . "건\n";

        $resume_areas_by_ru = array();
        foreach ($resumes_by_ru as $ru_idx => $resume_data) {
            $resume_areas_by_ru[$ru_idx] = $this->_collectAreas($resume_data['addresses'], $area_cache);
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

                $reasons = $this->_getMatchFailReasons($resume, $recruit, $cond_arr, $resume_areas_by_ru[$ru_idx], $recruit_areas);
                if (empty($reasons)) {
                    $matched[] = $label;
                    continue;
                }

                foreach ($reasons as $reason) {
                    $fail_count[$reason] = isset($fail_count[$reason]) ? $fail_count[$reason] + 1 : 1;
                }
                $fail_lines[] = "  ❌ {$label} - 탈락 사유: " . implode(', ', $reasons);
            }

            echo "✅ 매칭 이력서: " . count($matched) . "건\n";
            foreach ($matched as $line) {
                echo "  ✅ {$line}\n";
            }
            if (!empty($matched)) {
                echo "[TEST] 기업 발송 시 대상 이력서: 최신 1건 → {$matched[0]}\n";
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
     * 이력서-공고 1쌍의 탈락 사유 목록 반환 (빈 배열이면 매칭)
     * 조건을 하나씩 따로 검사해서 어떤 조건에서 막혔는지 구분
     */
    private function _getMatchFailReasons($resume, $recruit, $cond_arr, $resume_areas, $recruit_areas)
    {
        $reasons = array();

        foreach ($cond_arr as $cond) {
            if ($cond === '') continue;

            if ($cond == 'area') {
                // 지역: 이력서와 공고가 시/도+시/군/구 기준으로 하나라도 겹쳐야 함
                $area_common = array_intersect($resume_areas, $recruit_areas);
                if (empty($area_common)) {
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

}
