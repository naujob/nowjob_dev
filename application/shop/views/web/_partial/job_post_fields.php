<?php
// 공고 상세(PC) 표시값 — 뷰(web/recruit/job_post.php)와 JSON 응답(format=pcdata)이 이 파일의 함수 하나로 값을 만든다.
// 언어에 따라 바뀌는 칸만 모은다 (공고명·설명·해시태그는 컨트롤러에서 번역 적용 후 넘어온다).
// 반환 값은 모두 innerHTML 에 넣는 마크업이다. 서버가 이스케이프한 값만 들어간다.

if (!function_exists('convertHashtagString')) {
  /**
   * 해시태그 문자열 정리: '#' 제거, 쉼표로 나눠 빈 값 제거, ', ' 로 다시 합친다
   * @param string $input 원본 해시태그 문자열
   * @return string 정리된 문자열
   */
  function convertHashtagString($input)
  {
    $cleaned = preg_replace('/#/', '', $input);
    $words = array_map('trim', explode(',', $cleaned));
    $words = array_filter($words, function ($word) {
      return !empty($word);
    });
    $rtn = implode(', ', $words);
    return str_replace(' ', ', ', $rtn);
  }
}

if (!function_exists('jobPostPcFields')) {
  /**
   * 공고 상세(PC) 표시값 계산
   * @param array  $info             공고 정보 (번역 적용 후)
   * @param array  $view_list        내가 본 공고 목록 (번역 적용 후, 카드 순서대로)
   * @param string $auto_notice_text 자동번역 안내 문구 ('' 이면 숨김)
   * @return array 칸 이름 => 마크업, 그리고 'recent' (카드별 칸 배열)
   */
  function jobPostPcFields($info, $view_list, $auto_notice_text)
  {
    $f = array();

    // 공고명 (본문 제목)
    $f["title"] = $info["rc_name"];

    // 업무구분 (본문 칸, 오른쪽 요약 칸)
    $f["work_badge"] = getWorkingBadge($info["rc_work"]);
    $f["work_badge_aside"] = getWorkingBadge($info["rc_work"], 2);

    // 급여 라벨: 한국어 화면은 글자 사이를 띄운다 (뷰와 같은 규칙)
    $pay_label = t('급여');
    $f["pay_label"] = $pay_label === '급여' ? '급&nbsp;&nbsp;&nbsp;&nbsp;여' : $pay_label;

    // 대표 급여형태 표시 (여러 형태 목록은 노출하지 않음)
    $rc_price_rep = isset($info["rc_price_rep"]) ? $info["rc_price_rep"] : "";
    $price_type_html = $rc_price_rep !== "" ? '<em class="on">' . htmlspecialchars(t($rc_price_rep), ENT_QUOTES, 'UTF-8') . '</em>' : "";
    $is_nego = (strpos($info["rc_price_type"], "협의") !== false);

    // 구인정보 표의 급여 칸 (span.pay 안쪽)
    if ($is_nego) {
      $f["pay_info"] = '<em class="amount">' . t('급여협의') . '</em>';
    } else {
      $f["pay_info"] = '<em class="amount">' . number_format($info["rc_price_pay"]) . ' ' . t('원') . '</em><span>(' . $price_type_html . ')</span>';
    }

    // 지급정보 (제목 위·아래 두 곳에서 같이 쓴다)
    if ($is_nego) {
      $f["pay_meta"] = '<em></em>';
      $f["pay_amount"] = '<em>' . t('급여협의') . '</em>';
    } else {
      $f["pay_meta"] = $price_type_html;
      $f["pay_amount"] = '<em>' . number_format($info["rc_price_pay"]) . '</em>' . t('원');
    }

    // 근무형태: 근무협의면 한 줄, 아니면 주간·야간 시간
    $work_items = array();
    if (preg_match_all('/<span>(.*?)<\/span>/', $info["rc_work_type"], $matches)) {
      $work_items = $matches[1];
    } else {
      $work_items = preg_split('/\s*,\s*/', $info["rc_work_type"]);
    }
    $item_set = array_unique(array_map('trim', $work_items));
    $is_consultation = in_array('근무협의', $item_set) ||
      (in_array('주간', $item_set) && in_array('야간', $item_set) && in_array('2교대', $item_set));

    if ($is_consultation) {
      $f["worktype"] = '<div class="worktype"><em class="wtype0">' . t('근무협의') . '</em></div>';
    } else {
      $inner = '';
      if (strpos($info["rc_work_type"], "2교대") !== false) {
        if ($info["rc_am_stime"] != "" && $info["rc_am_etime"]) {
          $inner .= '<div><em class="wtype1">' . t('주간') . '</em><em>' . $info["rc_am_stime"] . '~' . $info["rc_am_etime"] . '</em></div>';
        }
        if ($info["rc_pm_stime"] != "" && $info["rc_pm_etime"]) {
          $inner .= '<div><em class="wtype2">' . t('야간') . '</em><em>' . $info["rc_pm_stime"] . '~' . $info["rc_pm_etime"] . '</em></div>';
        }
      } else {
        if (strpos($info["rc_work_type"], "주간") !== false && $info["rc_am_stime"] != "" && $info["rc_am_etime"]) {
          $inner .= '<div><em class="wtype1">' . t('주간') . '</em><em>' . $info["rc_am_stime"] . '~' . $info["rc_am_etime"] . '</em></div>';
        }
        if (strpos($info["rc_work_type"], "야간") !== false && $info["rc_pm_stime"] != "" && $info["rc_pm_etime"]) {
          $inner .= '<div><em class="wtype2">' . t('야간') . '</em><em>' . $info["rc_pm_stime"] . '~' . $info["rc_pm_etime"] . '</em></div>';
        }
      }
      $f["worktype"] = '<div class="worktype">' . $inner . '</div>';
    }

    // 희망국적 · 성별 · 나이
    $f["nation"] = t_list($info["rc_nation_nm"]);
    $f["sex"] = t_list($info["rc_sex_nm"]);
    $f["age"] = formatAgeRange($info["rc_sage"], $info["rc_eage"]);

    // 근무요일: 무관이면 글자, 아니면 요일 표시 (저장값이 없으면 기본 요일)
    $isWeekUnlimited = (isset($info["rc_week_yn"]) && $info["rc_week_yn"] === "Y");
    $hasSavedWeek = trim((string) $info["rc_week"]) !== "";
    $weekDisplaySource = $hasSavedWeek ? $info["rc_week"] : "월,화,수,목,금";
    $f["week"] = $isWeekUnlimited ? t('무관') : '<ul class="working-day week-display-36">' . getWeekYoil($weekDisplaySource) . '</ul>';

    // 복리후생 (목록 안쪽)
    $f["life"] = isset($info["rc_life_type"]) && $info["rc_life_type"] != "" ? getLifeType($info["rc_life_type"], "-v2") : "";

    // 상세업무정보: 설명 본문 + 해시태그 (두 칸을 한 번에 채운다)
    // 본문은 rc-desc-body로 감싸 저장된 글자 크기와 상관없이 17px로 보이게 한다 (main.css)
    $f["desc"] = '<div class="rc-desc-body">' . $info["rc_desc"] . '</div><div class="hashtag">' . getHashTag(convertHashtagString($info["rc_hash"])) . '</div>';

    // 마감 표시 글자 (D-day 칸, 마감이면 번역된 '마감')
    $dday_text = "";
    if (!empty($info["rc_edate"])) {
      if (strtotime($info["rc_edate"]) <= time()) {
        $dday_text = "마감";
      } else {
        $dday_left = (int) floor((strtotime(substr($info["rc_edate"], 0, 10)) - strtotime(date("Y-m-d"))) / 86400);
        $dday_text = $dday_left <= 0 ? "D-Day" : "D-" . $dday_left;
      }
    }
    $f["dday"] = ($dday_text === "마감") ? t('마감') : $dday_text;

    // 자동번역 안내 (빈 값이면 뷰에서 숨긴다)
    $f["notice"] = (string) $auto_notice_text;

    // 내가 본 공고 카드 (뷰의 카드 순서와 같다)
    $f["recent"] = array();
    foreach ($view_list as $row) {
      $row_nego = (strpos($row["rc_price_type"], "협의") !== false);
      if ($row_nego) {
        $price_html = '<p class="period">&nbsp;</p><p class="amount">' . t('급여협의') . '</p>';
      } else {
        $price_html = '<p class="period">' . getConvertPriceType($row["rc_price_type"], $row["rc_price_rep"]) . '</p>'
          . '<p class="amount">' . number_format($row["rc_price_pay"]) . ' ' . t('원') . '</p>';
      }
      $f["recent"][] = array(
        "work_badge" => getWorkingBadge($row["rc_work"]),
        "title" => $row["rc_name"],
        "nation" => t_list($row["rc_nation_nm"]),
        "age" => $row["rc_age_nm"],
        "price" => $price_html,
        "wtype" => getWorkTypeWithColor($row["rc_work_type"]),
      );
    }

    return $f;
  }
}
