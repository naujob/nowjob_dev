<?php
// 인재 상세(PC) 표시값 — 뷰(web/resume/hr_post.php)와 JSON 응답(format=pcdata)이 이 파일의 함수 하나로 값을 만든다.
// 언어에 따라 바뀌는 칸만 모은다 (이름·자기소개·경력·자격증은 컨트롤러에서 번역 적용 후 넘어온다).
// 반환 값은 모두 innerHTML 에 넣는 마크업이다. 서버가 이스케이프한 값만 들어간다.

if (!function_exists('convertHashtagString')) {
  /**
   * 해시태그 문자열 정리: '#' 제거, 쉼표로 나눠 빈 값 제거, ', ' 로 다시 합친다
   * @param string $input 원본 해시태그 문자열
   * @return string 정리된 문자열
   */
  function convertHashtagString($input)
  {
    // 1. 해시태그(#) 제거
    $cleaned = preg_replace('/#/', '', $input);

    // 2. 쉼표(,)로 나누고 공백 제거
    $words = array_map('trim', explode(',', $cleaned));

    // 3. 빈 요소 제거
    $words = array_filter($words, function ($word) {
      return !empty($word);
    });

    // 4. 합치기
    $rtn = implode(', ', $words);
    $rtn = str_replace(' ', ', ', $rtn);

    return $rtn;
  }
}

if (!function_exists('hrPostPcFields')) {
  /**
   * 인재 상세(PC) 표시값 계산
   * @param array  $info             이력서 정보 (번역 적용 후)
   * @param array  $mem_info         회원 정보
   * @param array  $addr             희망지역 주소 목록
   * @param array  $career_list      경력 목록 (번역 적용 후)
   * @param array  $certi_list       자격증 목록 (번역 적용 후)
   * @param array  $view_list        내가 본 인재 목록 (번역 적용 후)
   * @param string $auto_notice_text 자동번역 안내 문구 ('' 이면 숨김)
   * @return array 칸 이름 => 마크업, 그리고 'recent' (카드별 칸 배열)
   */
  function hrPostPcFields($info, $mem_info, $addr, $career_list, $certi_list, $view_list, $auto_notice_text)
  {
    $f = array();

    // 이름 (본문 제목)
    $f["title"] = htmlspecialchars((string) $info["ru_name"], ENT_QUOTES, 'UTF-8');

    // 근무 표시 (본문 칸과 오른쪽 요약 칸이 같이 쓴다)
    $f["work_badge"] = getWorkingBadge($info["ru_work"]);
    $f["pay"] = getConvertResumePriceType($info["ru_price_type"]);
    $f["wt"] = getWorkType2025($info["ru_work_type"]);

    // 근무요일: 무관이거나 비어 있거나 모든 요일이면 전체 요일을 보여준다
    $week_any = (isset($info["ru_week_yn"]) && $info["ru_week_yn"] === "Y");
    $week_src = isset($info["ru_week"]) ? trim((string) $info["ru_week"]) : "";
    $is_all_week = ($week_src === "" || $week_src === "월,화,수,목,금,토,일");
    $f["week"] = ($week_any || $is_all_week) ? getWeekYoil("") : getWeekYoil($week_src);

    // 해시태그 (태그 이름을 번역한다)
    $f["hashtag"] = getHashTag(implode(',', array_map('t', array_map('trim', explode(',', convertHashtagString($info["ru_my_type"]))))));

    // 자기소개 (줄바꿈을 <br/>로)
    $f["intro"] = str_replace("\n", "<br/>", (string) $info["ru_desc"]);

    // 자동번역 안내 (빈 값이면 뷰에서 숨긴다)
    $f["notice"] = (string) $auto_notice_text;

    // 근무지역 줄: 국적 · 나이 · 주소 (사이 구분선은 값이 있을 때만 보인다)
    $nation = trim((string) $mem_info["mm_nation"]);
    $ma_age = isset($mem_info["ma_age"]) ? trim((string) $mem_info["ma_age"]) : "";
    $ad_addr = isset($addr[0]["ad_addr"]) ? (string) $addr[0]["ad_addr"] : "";
    $gap1 = ($nation !== "" && ($ma_age !== "" || trim($ad_addr) !== "")) ? "" : "display:none;";
    $addr_txt = htmlspecialchars($ad_addr, ENT_QUOTES, 'UTF-8');
    $f["type"] = '<span>' . t_list($mem_info["mm_nation"]) . '</span>'
      . '<span class="gapbar1" style="' . $gap1 . '"></span>'
      . '<span>' . getKoreanAge($mem_info["mm_birth"]) . t('대') . '</span>'
      . '<span class="gapbar2" style=""></span>'
      . '<span class="area-addr" data-addr="' . $addr_txt . '">' . $addr_txt . '</span>';

    // 경력 목록 (ul 안에 들어가는 li 들)
    $career_html = '';
    foreach ($career_list as $row) {
      $is_date = false;
      $sdate = "";
      $edate = "";
      $arr_date = explode("~", $row["rc_date"]);
      if (count($arr_date) > 1) {
        $is_date = true;
        $sdate = str_replace(".", "-", trim($arr_date[0])) . "-01";
        $edate = str_replace(".", "-", trim($arr_date[1])) . "-01";
      }
      $career_html .= '<li><span>' . $row["rc_name"] . '</span> &nbsp;<em>' . $row["rc_date"] . ($is_date ? "(" . get_date_diff_txt($sdate, $edate) . ")" : "") . '</em></li>';
    }
    $f["career"] = $career_html;

    // 자격증 목록 (ul 안에 들어가는 li 들)
    $certi_html = '';
    foreach ($certi_list as $row) {
      $certi_html .= '<li><span>' . $row["rc_name"] . '</span> &nbsp;<em>' . $row["rc_dt"] . '</em></li>';
    }
    $f["certi"] = $certi_html;

    // 내가 본 인재 카드 (뷰의 카드 순서와 같다)
    $f["recent"] = array();
    foreach ($view_list as $row) {
      $f["recent"][] = array(
        "work_badge" => getWorkingBadge($row["ru_work"]),
        "title" => htmlspecialchars((string) $row["ru_name"], ENT_QUOTES, 'UTF-8'),
        "week" => (string) $row["ru_week"], // 컨트롤러에서 이미 요일 마크업으로 바꾼 값
        "nation" => t_list($row["mm_nation"]),
        "age" => ($row["mm_age"] > 0 ? $row["mm_age"] . t('대') : t('무관')),
        "price" => getPriceType($row["ru_price_type"]),
        "wtype" => getWorkTypeWithColor($row["ru_work_type"]),
      );
    }

    return $f;
  }
}
