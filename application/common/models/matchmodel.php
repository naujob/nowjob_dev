<?php

// 매칭 로직 공유 모델
class Matchmodel extends CI_Model {

    public function __construct() {
        parent::__construct();
    }

    /**
     * 동의 조건 SQL 조각
     * $include_unanswered: false면 동의(Y) 회원만, true면 동의(Y) + 미응답(빈값/NULL) 회원 (거부 N은 항상 제외)
     */
    private function _agreeAdCondition($include_unanswered) {
        if ($include_unanswered) {
            return "(m.mm_agree_ad = 'Y' OR m.mm_agree_ad = '' OR m.mm_agree_ad IS NULL)";
        }
        return "m.mm_agree_ad = 'Y'";
    }

    /**
     * 활성 이력서 조회 (주소 포함)
     * $include_unanswered: true면 mm_agree_ad 미응답 회원도 포함 (크론 매칭 발송용)
     */
    public function getActiveResumes($include_unanswered = false) {
        $agree_cond = $this->_agreeAdCondition($include_unanswered);
        $sql = "
            SELECT r.ru_idx, r.mm_idx, r.ru_name, r.ru_work, r.ru_work_type, r.ru_price_type, r.reg_dt,
                   r.ru_status, r.ru_show_yn, r.ru_work_dt,
                   m.mm_name, m.mm_phone, m.mm_sex, m.mm_birth, m.mm_nation, m.mm_agree_ad,
                   a.ad_jibun, a.ad_addr, a.ad_idx
            FROM st_resume r
            INNER JOIN st_member m ON r.mm_idx = m.mm_idx
            INNER JOIN st_address a ON r.mm_idx = a.mm_idx
                AND a.ad_type = 'RESUME' AND a.ad_key = r.ru_idx
            WHERE r.ru_show_yn = 'Y'
              AND r.ru_status = 'Y'
              AND m.mm_type = 'MEM'
              AND m.mm_status = 'Y'
              AND {$agree_cond}
              AND m.alarm_resume = 'Y'
              AND m.mm_phone != ''
            ORDER BY r.reg_dt DESC, a.ad_idx ASC
        ";
        return $this->db->query($sql)->result_array();
    }

    /**
     * 게재 중인 채용공고 조회 (주소 포함)
     * $include_unanswered: true면 mm_agree_ad 미응답 회원도 포함 (크론 매칭 발송용)
     */
    public function getActiveRecruits($include_unanswered = false) {
        $agree_cond = $this->_agreeAdCondition($include_unanswered);
        $sql = "
            SELECT rc.rc_idx, rc.mm_idx, rc.rc_name, rc.rc_work, rc.rc_work_type, rc.rc_price_type,
                   rc.rc_sex, rc.rc_sage, rc.rc_eage, rc.rc_nation, rc.reg_dt,
                   rc.rc_status, rc.rc_show_yn, rc.rc_sdate, rc.rc_edate,
                   m.mm_comp_name, m.mm_phone, m.mm_agree_ad,
                   a.ad_jibun, a.ad_addr, a.ad_idx, a.ad_type
            FROM st_recruit rc
            INNER JOIN st_member m ON rc.mm_idx = m.mm_idx
            INNER JOIN st_address a ON rc.mm_idx = a.mm_idx
                AND a.ad_key = rc.rc_idx
                AND (a.ad_type = 'RECRUIT' OR a.ad_type LIKE 'recruit_expose%')
            WHERE rc.rc_status = 'Y'
              AND rc.rc_show_yn = 'Y'
              AND rc.rc_sdate <= NOW()
              AND rc.rc_edate >= NOW()
              AND m.mm_type = 'COMP'
              AND m.mm_status = 'Y'
              AND {$agree_cond}
              AND m.alarm_resume = 'Y'
              AND m.mm_phone != ''
            ORDER BY rc.reg_dt DESC,
                     CASE WHEN a.ad_type = 'RECRUIT' THEN 0
                          WHEN a.ad_type LIKE 'recruit_expose%' THEN 1
                          ELSE 2 END ASC,
                     a.ad_idx ASC
        ";
        return $this->db->query($sql)->result_array();
    }

    /**
     * 유료광고(C001~C004)를 현재 사용 중인 공고 번호 목록
     * 매칭 발송에서 기업의 공고 우선순위(유료 먼저)를 정할 때 쓴다
     * 반환: array(rc_idx => true)
     */
    public function getPaidRecruitIdxMap() {
        $sql = "
            SELECT DISTINCT rc_idx
            FROM st_promotion
            WHERE pm_status = 'Y'
              AND pm_code IN ('C001', 'C002', 'C003', 'C004')
              AND pm_sdate <= NOW()
              AND pm_edate >= NOW()
        ";
        $rows = $this->db->query($sql)->result_array();

        $map = array();
        foreach ($rows as $row) {
            $map[$row['rc_idx']] = true;
        }
        return $map;
    }

    /**
     * 이력서와 채용공고의 세부 조건 매칭 확인
     * 모든 조건이 일치해야 매칭됨
     * $conditions: null이면 전체 검사, 배열이면 해당 조건만 검사 (예: ['area', 'work', 'sex'])
     */
    public function isMatched($resume, $recruit, $conditions = null) {
        // 1. 직종 매칭 (1개 이상 겹침)
        if ($conditions === null || in_array('work', $conditions)) {
            $ru_works = array_map('trim', explode(',', $resume['ru_work']));
            $rc_works = array_map('trim', explode(',', $recruit['rc_work']));
            $work_intersect = array_intersect($ru_works, $rc_works);
            if (empty($work_intersect)) return false;
        }

        // 2. 성별 매칭
        if ($conditions === null || in_array('sex', $conditions)) {
            if ($resume['mm_sex'] !== '') {
                $sex_map = array('남' => '남자', '여' => '여자');
                $member_sex = isset($sex_map[$resume['mm_sex']]) ? $sex_map[$resume['mm_sex']] : '';
                if ($member_sex !== '') {
                    $rc_sex_arr = array_map('trim', explode(',', $recruit['rc_sex']));
                    if (!in_array($member_sex, $rc_sex_arr)) return false;
                }
            }
        }

        // 3. 나이 매칭 (mm_birth가 0 이상일 때만 검사)
        if ($conditions === null || in_array('age', $conditions)) {
            if (((int)$resume['mm_birth']) > 0 && ((int)$recruit['rc_sage']) > 0 && ((int)$recruit['rc_eage']) > 0) {
                // mm_birth는 YYYYMMDD 형식이므로 처음 4자리(연도)만 추출
                $birth_year = (int)substr((string)$resume['mm_birth'], 0, 4);
                $korean_age = (int)date('Y') - $birth_year + 1;
                $normalized = round($korean_age / 10) * 10;
                if ($normalized < 20) $normalized = 20;
                if ($normalized > 70) $normalized = 70;
                if ($normalized < (int)$recruit['rc_sage'] || $normalized > (int)$recruit['rc_eage']) return false;
            }
        }

        // 4. 국적 매칭
        if ($conditions === null || in_array('nation', $conditions)) {
            if ($resume['mm_nation'] != '') {
                $rc_nations = array_map('trim', explode(',', $recruit['rc_nation']));
                if (in_array($resume['mm_nation'], array('내국인', '외국인'))) {
                    if (!in_array($resume['mm_nation'], $rc_nations)) return false;
                }
            }
        }

        // 5. 근무형태 매칭 (1개 이상 겹침)
        if ($conditions === null || in_array('work_type', $conditions)) {
            $ru_types = array_map('trim', explode(',', $resume['ru_work_type']));
            $rc_types = array_map('trim', explode(',', $recruit['rc_work_type']));
            $type_intersect = array_intersect($ru_types, $rc_types); // 공통 데이터 찾기 (교집합)
            if (empty($type_intersect)) return false;
        }

        // 6. 급여타입 매칭 (1개 이상 겹침, 또는 "시급" ↔ "월급" 매핑, 또는 "급여협의")
        if ($conditions === null || in_array('price', $conditions)) {
            $ru_price_type = isset($resume['ru_price_type']) ? trim($resume['ru_price_type']) : '';
            $rc_price_type = isset($recruit['rc_price_type']) ? trim($recruit['rc_price_type']) : '';

            // 급여 타입이 없거나 "급여협의"면 스킵 (매칭 조건으로 제약하지 않음)
            if ($ru_price_type === '' || $rc_price_type === '' || $rc_price_type === '급여협의') {
                // 급여 타입 정보 없거나 협의 가능하면 통과
            } else {
                $ru_prices = array_map('trim', explode(',', $ru_price_type));
                $rc_prices = array_map('trim', explode(',', $rc_price_type));

                $price_intersect = array_intersect($ru_prices, $rc_prices);
                if (!empty($price_intersect)) {
                    // 직접 일치
                } else if (in_array('시급', $rc_prices) && in_array('월급', $ru_prices)) {
                    // 매핑: 채용공고의 "시급"이 이력서의 "월급"과 일치
                } else {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * 지역 조건 없이 모든 이력서와 모든 공고를 매칭 (전체 이중 루프)
     * $conditions: 검사할 조건 배열 (예: ['nation', 'sex', 'work'])
     */
    public function matchAllPairs($resumes, $recruits, $conditions = null) {
        $matches = array();
        foreach ($resumes as $resume) {
            foreach ($recruits as $recruit) {
                if ($this->isMatched($resume, $recruit, $conditions)) {
                    $matches[] = array(
                        'resume' => $resume,
                        'recruit' => $recruit
                    );
                }
            }
        }
        return $matches;
    }
}
?>
