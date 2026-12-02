<?php
function convertHashtagString($input)
{
  //echo "1:".$input."<br>";
  // 1. 해시태그(#) 제거 및 앞뒤 공백 제거
  $cleaned = preg_replace('/#/', '', $input);

  //echo "2:".$cleaned."<br>";
  // 2. 쉼표(,)를 기준으로 분할 및 공백 제거
  $words = array_map('trim', explode(',', $cleaned));

  //echo "3:".$words."<br>";
  // 3. 빈 요소 제거 (공백 또는 잘못된 쉼표 처리)
  $words = array_filter($words, function ($word) {
    return !empty($word);
  });

  // 4. 변환된 문자열 반환
  $rtn = implode(', ', $words);
  //echo "4:".$rtn."<br>";

  $rtn = str_replace(' ', ', ', $rtn);
  //echo "5:".$rtn."<br>";

  return $rtn;
}

function formatPhoneNumber($number)
{
  $number = preg_replace('/[^0-9]/', '', $number);

  if (preg_match('/^01[016789]\d{7,8}$/', $number)) {
    return preg_replace('/^(\d{3})(\d{3,4})(\d{4})$/', '$1-$2-$3', $number);
  }

  if (preg_match('/^02\d{7,8}$/', $number)) {
    return preg_replace('/^(02)(\d{3,4})(\d{4})$/', '$1-$2-$3', $number);
  }

  if (preg_match('/^0[3-9]{1}[0-9]{1}\d{7,8}$/', $number)) {
    return preg_replace('/^(0\d{2})(\d{3,4})(\d{4})$/', '$1-$2-$3', $number);
  }

  if (preg_match('/^(15|16|18)\d{6}$/', $number)) {
    return preg_replace('/^(\d{4})(\d{4})$/', '$1-$2', $number);
  }

  return $number;
}

// function getWorkType2025($work_type)
// {
//   if (!$work_type) {
//     return "";
//   }

//   $items = [];

//   if (preg_match_all('/<span>(.*?)<\/span>/', $work_type, $matches)) {
//     $items = $matches[1];
//   } else {
//     $items = preg_split('/\s*,\s*/', $work_type);
//   }

//   $item_set = array_unique(array_map('trim', $items));

//   $has_jugan = in_array('주간', $item_set);
//   $has_yagan = in_array('야간', $item_set);
//   $has_2shift = in_array('2교대', $item_set);

//   if ($has_jugan && $has_yagan && $has_2shift) {
//     return '<em class="wtype0">근무협의</em>';
//   }

//   $result = '';
//   foreach ($item_set as $text) {
//     if ($text === '') continue;

//     $cls = '';
//     if ($text === '주간') {
//       $cls = 'wtype1';
//     } else if ($text === '야간') {
//       $cls = 'wtype2';
//     } else if ($text === '2교대') {
//       $cls = 'wtype3';
//     }

//     $result .= '<em class="' . $cls . '">' . $text . '</em>';
//   }

//   return $result;
// }

// function getConvertPriceType($rc_price_type, $rc_price_rep)
// {
//   $allTypes = ['일급', '주급', '월급'];

//   // 모든 급여 유형이 포함된 경우
//   $containsAll = true;
//   foreach ($allTypes as $type) {
//     if (strpos($rc_price_type, $type) === false) {
//       $containsAll = false;
//       break;
//     }
//   }

//   if ($containsAll) {
//     return '<em>급여협의</em>';
//   }

//   // 쉼표로 분리
//   $types = preg_split('/\s*,\s*/', $rc_price_type);

//   if (count($types) === 1) {
//     return '<em class="on">' . $types[0] . '</em>';
//   }

//   // 다중 유형 처리
//   $result = '';
//   foreach ($types as $type) {
//     $type = trim($type);
//     if ($type === $rc_price_rep) {
//       $result .= '<em class="on">' . $type . '</em>';
//     } else {
//       $result .= '<em>' . $type . '</em>';
//     }
//   }

//   return $result;
// }

$app_base_url = rtrim($this->config->item('app_base_url') ?: base_url(), '/');
$job_posting_title = !empty($info["rc_name"]) ? $info["rc_name"] : "내 주변 일자리 - 채용공고 확인하기";
$job_posting_url = $app_base_url . '/recruit/job_post/' . (!empty($info["rc_idx"]) ? $info["rc_idx"] : '');
$job_posting_desc = "나우잡에서 당신의 집 주변 딱 맞는 일자리를 지금 바로 확인하세요!";
$job_posting_company = !empty($mem_info["mm_comp_name"]) ? $mem_info["mm_comp_name"] : "나우잡";
$job_posting_date_raw = !empty($info["reg_dt"]) ? $info["reg_dt"] : (!empty($info["rc_sdate"]) ? $info["rc_sdate"] : date('Y-m-d'));
$job_posting_date_ts = strtotime($job_posting_date_raw);
$job_posting_date = $job_posting_date_ts ? date('Y-m-d', $job_posting_date_ts) : date('Y-m-d');

// fRemoveBigAdr PHP 함수 제거 - JavaScript의 fRemoveBigAdrJS 함수 사용 (resource/shop/web/js/add.js)
$isPreview = isset($_GET['preview']) && $_GET['preview'] == '1';
?>

<?php if (defined('ENVIRONMENT') && ENVIRONMENT === 'production') : ?>
  <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "JobPosting",
      "title": <?= json_encode($job_posting_title, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
      "url": <?= json_encode($job_posting_url, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
      "description": <?= json_encode($job_posting_desc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
      "datePosted": "<?= $job_posting_date ?>",
      "hiringOrganization": {
        "@type": "Organization",
        "name": <?= json_encode($job_posting_company, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        "sameAs": "<?= $app_base_url ?>",
        "logo": "<?= $app_base_url ?>/resource/shop/web/img/nowjob_info_logo.png"
      },
      "jobLocation": {
        "@type": "Place",
        "address": {
          "@type": "PostalAddress",
          "addressLocality": "전국",
          "addressRegion": "스마트 매칭"
        }
      }
    }
  </script>
<?php endif; ?>

<?= getCachCss(RES_PATH . "/css/recruit_card.css") ?>
<?= getCachCss(RES_PATH . "/css/job_post.css") ?><?= getCachCss(RES_PATH . "/css/nv_reco.css") ?>
<style>
  :root {

    /* page-recruit 폰트 크기 변수 (기본 15px 기준) */
    --page-recruit-font-size: 15px;
    --page-recruit-font-size-xs: 9px;      /* 9px */

    --page-recruit-font-size-10: 10px;     /* 10px */
    --page-recruit-font-size-sm: 12px;      /* 12px */
    --page-recruit-font-size-13: 13px;     /* 13px */
    --page-recruit-font-size-md: 14px;     /* 14px */
    --page-recruit-font-size-base: 15px;      /* 15px */
    --page-recruit-font-size-lg: 16px;     /* 16px */
    --page-recruit-font-size-18: 18px;      /* 18px */
    --page-recruit-font-size-xl: 21px;     /* 21px */
    --page-recruit-font-size-2xl: 27px;     /* 27px */
}
  #header { 
    margin-bottom: 0;
  }
  .adBanner {
    position: relative;
    margin-bottom: 15px;
  }

  .adBanner:after {
    content: "AD";
    display: block;
    position: absolute;
    top: 5px;
    left: 5px;
    padding: 0 6px;
    font-size: 10px;
    color: #fff;
    line-height: 14px;
    background: #ddd;
    border-radius: 2px;
    z-index: 1;
  }

  .adBanner.adBanner3 {
    width: 970px;
    height: 400px;
    margin-top: 10px;
  }

  .item-view .info-table .category-label {
    height: 26px;
  }

  .info-table .time {
    display: block;
  }

  .info-table .pay {
    align-items: center;
  }

  .info-table .pay span {
    display: flex;
    gap: 5px;
    align-items: center;
  }

  .info-table .pay span em {
    position: relative;
    display: inline-block;
    font-style: normal;
    color: #1b9d7d;
  }

  .info-table .pay span em:not(:first-child) {
    padding-left: 8px;
  }

  .info-table .pay span em:not(:last-child) {
    padding-right: calc(8px + 0.05em);
  }

  .info-table .pay span em.off {
    color: #222;
  }

  .info-table .pay span em:not(:last-child)::after {
    content: "";
    position: absolute;
    top: 0;
    right: -0.875px;
    bottom: 0;
    width: 1.75px;
    height: 0.7em;
    margin: auto;
    background: #777777;
  }

  .hashtag {
    margin-top: 30px;
  }


  .summary-card .meta {
    display: flex;
    gap: 0;
    justify-content: flex-start;
    position: relative;
    font-size: 21px;
    font-weight: 600;
    margin: 16px 0 0;
    color: #777;
  }

  .summary-card .meta em {
    position: relative;
    display: inline-block;
    font-style: normal;
    color: #1b9d7d;
  }

  .summary-card .meta em:not(:first-child) {
    padding-left: 8px;
  }

  .summary-card .meta em:not(:last-child) {
    padding-right: calc(8px + 0.05em);
  }

  .summary-card .meta em.off {
    color: #222;
  }

  .summary-card .meta em:not(:last-child)::after {
    content: "";
    position: absolute;
    top: 0;
    right: -0.875px;
    bottom: 0;
    width: 1.75px;
    height: 0.7em;
    margin: auto;
    background: #777777;
  }

  .recent-history .history-body {
    padding: 10px 5px;
  }

  .recent-history .keen-slider__slide {
    border: 0px;
  }

  .recent-history .recently-slider {
    height: 620px;
  }

  .history-body .content-li {
    position: relative;
    width: 333px;
    height: 95px;
    overflow: hidden;
    font-size: 12px;
    line-height: 1.5;
    border-radius: 10px;
    border: 1px solid #57CCAF;
    overflow: hidden;
    background: #fff;
    margin-bottom: 10px;
    transition: background 0.2s ease;
    cursor: pointer;
  }

  .history-body .content-li:hover {
    background: #f8f8f8;
  }

  .history-body .content-li * {
    padding: 0;
    margin: 0;
  }

  .history-body .content-li .content-info {
    width: 100%;
    height: 100%;
    padding: 5px;
  }

  .history-body .content-info .wicon img {
    height: 18px;
  }

  .history-body .content-info .title {
    font-size: 15px;
    font-weight: bold;
    line-height: 25px;
  }

  .history-body .content-info .content-body {
    position: relative;
    overflow: hidden;
  }

  .history-body .content-info .desc {
    position: relative;
    height: 84px;
    margin: 0;
    display: flex;
    flex-direction: column;
  }

  .history-body .content-info .desc .ellipsis {
    width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .history-body .content-info .img {
    position: absolute;
    width: 84px;
    height: 84px;
    border: 0;
    border-radius: 5px;
    color: #888;
    overflow: hidden;
  }

  .history-body .content-info .img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }

  .history-body .content-info .link {
    color: #5085BB;
  }

  .history-body .content-info .summary {
    display: flex;
    font-size: var(--page-recruit-font-size-md);
    gap: 0;
    position: relative;
  }

  .history-body .content-info .summary p {
    position: relative;
    padding-right: calc(8px + 0.05em);
    margin: 0;
    color: #999;
  }

  .history-body .content-info .summary p:not(:first-child) {
    padding-left: 8px;
  }

  .history-body .content-info .summary p:not(:last-child)::after {
    content: "";
    position: absolute;
    top: 0;
    right: -0.875px;
    bottom: 0;
    width: 1.75px;
    height: 0.7em;
    margin: auto;
    background: #777777;
  }

  .history-body .content-info .summary>* {
    min-width: 0;
    max-width: 100%;
    margin-right: 4px;
    margin-bottom: -3px;
  }

  .history-body .content-info .summary.area p {
    color: #000;
    font-weight: 600;
  }

  .history-body .content-info .summary.reco p {
    color: #1b9d7d;
    font-weight: 600;
  }

  .history-body .content-info .summary2 {
    position: absolute;
    right: 2px;
    top: 38px;
    font-size: 16px;
    font-weight: 700;
    letter-spacing: 0;
    color: #222;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
  }

  .history-body .content-info .summary2 p {
    margin: 0;
    text-align: right;
  }

  .history-body .content-info .summary2 .period {
    display: flex;
    gap: 0;
    justify-content: flex-end;
    position: relative;
    font-size: 14px;
    font-weight: 600;
  }

  .history-body .content-info .summary2 .amount {
    color: #1b9d7d;
  }

  .history-body .content-info .summary2 .amount em {
    font-style: normal;
  }

  .history-body .content-info .summary2 .period em {
    position: relative;
    display: inline-block;
    font-style: normal;
  }

  .history-body .content-info .summary2 .period em:not(:first-child) {
    padding-left: 8px;
  }

  .history-body .content-info .summary2 .period em:not(:last-child) {
    padding-right: calc(8px + 0.05em);
  }

  .history-body .content-info .summary2 .period em.on {
    color: #1b9d7d;
  }

  .history-body .content-info .summary2 .period em:not(:last-child)::after {
    content: "";
    position: absolute;
    top: 0;
    right: -0.875px;
    bottom: 0;
    width: 1.75px;
    height: 0.7em;
    margin: auto;
    background: #777777;
  }

  .history-body .content-info .summary3 {
    position: absolute;
    top: 0px;
    right: 2px;
    color: #000;
    width: auto;
    height: 16px;
    cursor: pointer;
    font-size: var(--page-recruit-font-size-md);
    font-weight: 600;
  }

  .history-body .content-info .summary3 .wtype {
    display: flex;
    gap: 0;
    justify-content: flex-end;
    position: relative;
    font-size: 14px;
    font-weight: 600;
  }

  .history-body .content-info .summary3 .wtype em {
    position: relative;
    display: inline-block;
    font-style: normal;
    color: #000;
  }

  .history-body .content-info .summary3 .wtype em:not(:first-child) {
    padding-left: 8px;
  }

  .history-body .content-info .summary3 .wtype em:not(:last-child) {
    padding-right: calc(8px + 0.05em);
  }



  .history-body .content-info .summary3 .wtype em.wtype1 {
    color: #000;
  }

  .history-body .content-info .summary3 .wtype em.wtype2 {
    color: #000;
  }

  .history-body .content-info .summary3 .wtype em.wtype3 {
    color: #000;
  }

  /* 기업회원이 자신의 채용공고를 볼 때 btn-request:before 비활성화 */
  .item-view.recruit .view-aside .sticky-group.own-recruit .btn-request:before {
    display: none;
    content: none;
  }

  /* 기업회원이 자신의 채용공고를 볼 때 광고신청 버튼만 배경색 변경 */
  .item-view.recruit .view-aside .sticky-group.own-recruit #btnPromotionRecruit {
    background-color: #1B9D7D;
  }

  /* 기업회원이 자신의 채용공고를 볼 때: 지급정보와 타이틀 간격 늘리기 */
  .item-view.recruit .view-aside .sticky-group.own-recruit .summary-card .amount {
    margin-bottom: 20px;
  }

  .item-view.recruit .view-aside .sticky-group.own-recruit .summary-card .title {
    margin-top: 20px;
  }

  /* 수정 버튼 스타일 (공통) */
  .btn-edit-icon {
    background-image: url('/resource/shop/web/img/reviseBtn.svg');
    background-repeat: no-repeat;
    background-position: 77px center;
    background-size: 35px 35px;
    padding-left: 35px;
  }

  /* 기업회원이 자신의 채용공고를 볼 때: 수정 버튼 스타일 */
  .item-view.recruit .view-aside .sticky-group.own-recruit #btnEditRecruit {
    margin-bottom: -12px;
  }

  /* 광고신청 버튼 스타일 (공통) */
  .btn-promotion-icon {
    background-image: url('/resource/shop/web/img/adBtn.svg');
    background-repeat: no-repeat;
    background-position: 73px center;
    background-size: 35px 35px;
    padding-left: 45px;
  }

  /* 근무요일 스타일 */
  .item-view.recruit .view-content .working-day.week-display-36>li {
    width: 36px;
    height: 36px;
    line-height: 36px;
    font-size: 18px;
  }

  .content-info .worktype em.wtype1 {
    color: #000;
  }

  .content-info .worktype em.wtype2 {
    color: #000;
  }
 .content-info .worktype em.wtype3 {
  }
  .content-info .worktype em {
    position: relative;
    display: inline-block;
    font-style: normal;
  }

  .content-info .worktype em:not(:first-child) {
    padding-left: 8px;
  }

  .content-info .worktype em:not(:last-child) {
    padding-right: calc(8px + 0.05em);
  }

  .content-info .worktype em:not(:last-child)::after {
    content: "";
    position: absolute;
    top: 0;
    right: -0.875px;
    bottom: 0;
    width: 1.75px;
    height: 0.7em;
    margin: auto;
    background: #777777;
  }



  /* 길찾기 드롭다운 */
  .map-nav-wrap {
    display: inline-block;
    position: absolute;
    top: 122px;
    right: 7px;
  }

  .map-nav-wrap .dropdown {
    right: 0;
    left: auto;
    min-width: 110px;
    margin-top: 4px;
    padding: 4px 0;
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 6px;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.12);
  }

  .map-nav-wrap .dropdown a {
    display: block;
    padding: 8px 14px;
    font-size: 13px;
    color: #333;
    text-decoration: none;
    white-space: nowrap;
  }

  .map-nav-wrap .dropdown a:hover {
    background: #f5f5f5;
    color: #1B9D7D;
  }
  .value.txt-color2 .worktype {
    display: flex;
    flex-direction: column;
    gap: 0px;
    align-items: normal;
  }

  .item-view .view-visual .inline-group {
    height: auto;
    max-width: 100%;
  }

  .item-view .visual-slider {
    width: 100%;
    height: auto !important;
    aspect-ratio: auto;
    overflow: visible !important;
    background: none;
  }

  .item-view .visual-slider img {
    display: block;
    width: auto;
    height: auto;
    max-width: 600px;
    margin: 0 auto;
    object-fit: contain;
  }

  .item-view .visual-slider .keen-slider__slide {
    width: 100%;
    overflow: visible;
    text-align: center;
  }

  /* 미리보기 모드: 액션 바 */
  .summary-card .preview-action-bar {
    display: flex;
    flex-direction: column;
  }

  .summary-card .preview-action-bar .btn {
    width: 100%;
    text-align: center;
    border-radius: 4px;
    text-decoration: none;
    cursor: pointer;
    border: none;
    padding: 12px;
        background: #57CCAF;
            color: #fff;
            font-weight: 500;
  }

  

  .summary-card .preview-action-bar .btn.btn-primary {
    background-color: #31A182;
    color: white;
  }

  /* 하단 미리보기 액션 바 */
  .preview-action-bar-bottom {
    text-align: center;
    padding: 20px;
    margin-bottom: 20px;
  }

  .preview-action-bar-bottom .btn-register {
    min-width: 300px;
    border-radius: 4px;
    padding: 12px 24px;
    background: #31A182;
    color: #fff;
    font-weight: 500;
    border: none;
    cursor: pointer;
    text-decoration: none;
    height: 65px;
    font-size: 26px;
  }

  .preview-action-bar-bottom .btn-register:hover {
    background: #25845a;
  }

  /* 오른쪽 카드 업종 배지 */
  .item-view.recruit .summary-card .top .inline-group {
    display: flex;
    align-items: center;
    gap: 6px;
  }

  .item-view.recruit .summary-card .top .category-label.work-badge {
    height: 32px;
    margin: 0;
    padding: 0 11px;
    border: 2px solid var(--wb, #084DD6);
    border-radius: 4px;
    font-size: 19px;
    font-weight: 700;
    letter-spacing: -0.8px;
  }

</style>
<input type="hidden" name="rc_idx" value="<?= $info["rc_idx"] ?>" />
<div id="content" class="page page-view page-job-post">
  <main class="page-content">
    <div class="item-view recruit">
      <div class="container">
        <!-- 컨텐츠 영역 -->
        <div class="view-content">
          <div class="view-visual">
            <div class="inline-group">
              <div class="visual-slider keen-slider">
                <?php if ($info["rc_img1"] != "") : ?>
                  <div class="keen-slider__slide" style="--bg: url('<?= $info["rc_img1"] ?>');">
                    <img data-src="<?= $info["rc_img1"] ?>"
                         data-srcset-sm="<?= preg_replace('#/resize/lg/#', '/resize/sm/', $info["rc_img1"]) ?>"
                         data-srcset-md="<?= preg_replace('#/resize/lg/#', '/resize/md/', $info["rc_img1"]) ?>"
                         data-srcset-lg="<?= $info["rc_img1"] ?>"
                         alt="" class="lozad lozad-responsive">
                  </div>
                <?php endif; ?>
                <?php if ($info["rc_img2"] != "") : ?>
                  <div class="keen-slider__slide" style="--bg: url('<?= $info["rc_img2"] ?>');">
                    <img data-src="<?= $info["rc_img2"] ?>"
                         data-srcset-sm="<?= preg_replace('#/resize/lg/#', '/resize/sm/', $info["rc_img2"]) ?>"
                         data-srcset-md="<?= preg_replace('#/resize/lg/#', '/resize/md/', $info["rc_img2"]) ?>"
                         data-srcset-lg="<?= $info["rc_img2"] ?>"
                         alt="" class="lozad lozad-responsive">
                  </div>
                <?php endif; ?>
                <?php if ($info["rc_img3"] != "") : ?>
                  <div class="keen-slider__slide" style="--bg: url('<?= $info["rc_img3"] ?>');">
                    <img data-src="<?= $info["rc_img3"] ?>"
                         data-srcset-sm="<?= preg_replace('#/resize/lg/#', '/resize/sm/', $info["rc_img3"]) ?>"
                         data-srcset-md="<?= preg_replace('#/resize/lg/#', '/resize/md/', $info["rc_img3"]) ?>"
                         data-srcset-lg="<?= $info["rc_img3"] ?>"
                         alt="" class="lozad lozad-responsive">
                  </div>
                <?php endif; ?>
                <?php if ($info["rc_img4"] != "") : ?>
                  <div class="keen-slider__slide" style="--bg: url('<?= $info["rc_img4"] ?>');">
                    <img data-src="<?= $info["rc_img4"] ?>"
                         data-srcset-sm="<?= preg_replace('#/resize/lg/#', '/resize/sm/', $info["rc_img4"]) ?>"
                         data-srcset-md="<?= preg_replace('#/resize/lg/#', '/resize/md/', $info["rc_img4"]) ?>"
                         data-srcset-lg="<?= $info["rc_img4"] ?>"
                         alt="" class="lozad lozad-responsive">
                  </div>
                <?php endif; ?>
                <?php if ($info["rc_img5"] != "") : ?>
                  <div class="keen-slider__slide" style="--bg: url('<?= $info["rc_img5"] ?>');">
                    <img data-src="<?= $info["rc_img5"] ?>"
                         data-srcset-sm="<?= preg_replace('#/resize/lg/#', '/resize/sm/', $info["rc_img5"]) ?>"
                         data-srcset-md="<?= preg_replace('#/resize/lg/#', '/resize/md/', $info["rc_img5"]) ?>"
                         data-srcset-lg="<?= $info["rc_img5"] ?>"
                         alt="" class="lozad lozad-responsive">
                  </div>
                <?php endif; ?>

                <?php if ($info["rc_img99"] != "") : ?>
                  <div class="keen-slider__slide" style="--bg: url('<?= $info["rc_img99"] ?>');">
                    <img data-src="<?= $info["rc_img99"] ?>"
                         data-srcset-sm="<?= preg_replace('#/resize/lg/#', '/resize/sm/', $info["rc_img99"]) ?>"
                         data-srcset-md="<?= preg_replace('#/resize/lg/#', '/resize/md/', $info["rc_img99"]) ?>"
                         data-srcset-lg="<?= $info["rc_img99"] ?>"
                         alt="" class="lozad lozad-responsive">
                  </div>
                <?php endif; ?>
              </div>
              <div class="thumb-slider">
                <div class="slider-wrap keen-slider">
                  <?php if ($info["rc_img1"] != "") : ?>
                    <div class="keen-slider__slide">
                      <img data-src="<?= $info["rc_img1"] ?>" alt="" class="lozad">
                    </div>
                  <?php endif; ?>
                  <?php if ($info["rc_img2"] != "") : ?>
                    <div class="keen-slider__slide">
                      <img data-src="<?= $info["rc_img2"] ?>" alt="" class="lozad">
                    </div>
                  <?php endif; ?>
                  <?php if ($info["rc_img3"] != "") : ?>
                    <div class="keen-slider__slide">
                      <img data-src="<?= $info["rc_img3"] ?>" alt="" class="lozad">
                    </div>
                  <?php endif; ?>
                  <?php if ($info["rc_img4"] != "") : ?>
                    <div class="keen-slider__slide">
                      <img data-src="<?= $info["rc_img4"] ?>" alt="" class="lozad">
                    </div>
                  <?php endif; ?>
                  <?php if ($info["rc_img5"] != "") : ?>
                    <div class="keen-slider__slide">
                      <img data-src="<?= $info["rc_img5"] ?>" alt="" class="lozad">
                    </div>
                  <?php endif; ?>
                  <?php if ($info["rc_img99"] != "") : ?>
                    <div class="keen-slider__slide">
                      <img data-src="<?= $info["rc_img99"] ?>" alt="" class="lozad">
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <a href="javascript:void(0);" class="bigsize"><img src="/resource/shop/web/img/bigsize.png" /></a>
            <script>
              // 이미지 갤러리 슬라이더는 main.js의 initThumbnailSlider에서 자동 초기화됨
            </script>
          </div>

          <div class="section view-header">
            <div class="title-wrap">
              <!-- 공고번호 · 조회수 · 즐겨찾기수 -->
              <ul class="jp-stats">
                <li class="no"><span class="sr-text"><?= t('공고번호') ?></span>No. <em><?= $info["rc_idx"] ?></em></li>
                <li class="view"><span class="sr-text"><?= t('조회수') ?></span><em><?= $info["rc_hit"] ?></em></li>
                <li class="book"><span class="sr-text"><?= t('총 즐겨찾기수') ?></span><em><?= $info["fav_cnt"] ?></em></li>
              </ul>
              <!-- 제목 -->
              <h2 class="view-title"><?= $info["rc_name"] ?></h2>
              <!-- 모집기간 -->
              <?php
              $dday_text = "";
              if (!empty($info["rc_edate"])) {
                if (strtotime($info["rc_edate"]) <= time()) {
                  $dday_text = "마감";
                } else {
                  $dday_left = (int) floor((strtotime(substr($info["rc_edate"], 0, 10)) - strtotime(date("Y-m-d"))) / 86400);
                  $dday_text = $dday_left <= 0 ? "D-Day" : "D-" . $dday_left;
                }
              }
              ?>
              <div class="jp-meta-row">
                <p class="jp-period">
                  <span class="lb"><?= t('모집기간') ?></span>
                  <em><?= get_yyyymmdd($info["rc_sdate"]) ?> ~ <?= get_yyyymmdd($info["rc_edate"]) ?></em>
                  <?php if ($dday_text != "") { ?><b class="dday<?= $dday_text == "마감" ? " closed" : "" ?>"><?= $dday_text == "마감" ? t('마감') : $dday_text ?></b><?php } ?>
                </p>
              </div>
            </div>

            <!-- 신고하기 양식 -->
            <template id="ReportTemp">
              <div class="alert-msg">
                <p><?= t('해당 게시글을 신고하시겠습니까?') ?><br> <?= t('신고사유를 작성해주세요') ?></p>
                <div class="report-form">
                  <label>
                    <span class="sr-text"><?= t('신고사유입력') ?></span>
                    <textarea name="br_desc" placeholder="<?= t('신고사유') ?>" autofocus class="form-textarea js-autoheight"></textarea>
                  </label>
                </div>
              </div>
            </template>
            <!-- //신고하기 양식 -->

            <script>
              /* 신고내용 작성 팝업 */
              window.addEventListener('DOMContentLoaded', function() {
                (document.querySelector('.js-report') || document.createElement('i')).addEventListener('click', function() {
                  var content = document.querySelector('#ReportTemp').innerHTML;
                  openPopup('modal', {
                    id: 'reportForm',
                    title: t('신고하기'),
                    content: content,
                    firstButton: t('취소'),
                    secondButton: t('신고하기'),
                    secondCallback: function() {
                      if ($("[name=br_desc]").val() == "") {
                        commonAlert(t("내용을 입력해주세요."), function() {
                          $("[name=br_desc]").focus();
                        });
                        return false;
                      }
                      var params = {};
                      params["bd_idx"] = $("[name=rc_idx]").val();
                      params["br_type"] = "recruit";
                      params["br_desc"] = $("[name=br_desc]").val();
                      comAjax("/setting_proc/board_report", params, function(ret) {
                        if (ret.code == "00") {
                          removeElement("#ReportWriter1");
                          commonAlert(t("신고 처리 되었습니다."), function() {});
                        } else {
                          commonAlert(t("신고 처리시 오류가 발생하였습니다."), function() {});
                        }
                      });
                    }
                  });
                });
              });
            </script>
          </div>

          <nav class="jp-tabs" aria-label="<?= t('공고 항목') ?>">
            <div class="jp-tabs-in">
              <button type="button" class="on" data-go="#jpInfo"><?= t('구인정보') ?></button>
              <button type="button" data-go="#jpBenefit"><?= t('복리후생') ?></button>
              <button type="button" data-go="#jpDesc"><?= t('상세업무정보') ?></button>
              <button type="button" data-go="#jpExt"><?= t('기본정보') ?></button>
            </div>
          </nav>

            <div class="summary" id="jpInfo">
              <h3 class="secondary-title"><?= t('구인정보') ?></h3>
              <table class="info-table">
                <caption><span class="sr-text"><?= t('구인정보') ?></span></caption>
                <colgroup>
                  <col>
                  <col>
                </colgroup>
                <tbody>
                  <tr>
                    <td class="label"><?= t('업무구분') ?></td>
                    <td class="value work-value"><?= getWorkingBadge($info["rc_work"]) ?></td>
                  </tr>
                  <tr>
                    <td class="label"><?php $pay_label = t('급여'); echo $pay_label === '급여' ? '급&nbsp;&nbsp;&nbsp;&nbsp;여' : $pay_label; ?></td>
                    <td class="value txt-color2">
                      <span class="pay">
                        <?php if (strpos($info["rc_price_type"], "협의") !== false) { ?>
                          <em class="amount"><?= t('급여협의') ?></em>
                        <?php } else {
                          // getConvertPriceType 함수를 사용하여 job_list.php와 동일한 형식으로 표시
                          $rc_price_rep = isset($info["rc_price_rep"]) ? $info["rc_price_rep"] : "";
                          // 대표 급여형태(rc_price_rep)만 표시 (여러 형태 목록은 노출하지 않음)
                          $price_type_html = $rc_price_rep !== "" ? '<em class="on">' . htmlspecialchars(t($rc_price_rep), ENT_QUOTES, 'UTF-8') . '</em>' : "";
                        ?>
                          <em class="amount"><?= number_format($info["rc_price_pay"]) ?> <?= t('원') ?></em>
                          <span>(<?= $price_type_html ?>)</span>
                        <?php } ?>
                      </span>
                    </td>
                  </tr>
                  <tr>
                    <td class="label"><?= t('근무형태') ?></td>
                    <td class="value txt-color2">
                      <?php
                        $work_items = [];
                        if (preg_match_all('/<span>(.*?)<\/span>/', $info["rc_work_type"], $matches)) {
                          $work_items = $matches[1];
                        } else {
                          $work_items = preg_split('/\s*,\s*/', $info["rc_work_type"]);
                        }
                        $item_set = array_unique(array_map('trim', $work_items));
                        $is_consultation = in_array('근무협의', $item_set) ||
                          (in_array('주간', $item_set) && in_array('야간', $item_set) && in_array('2교대', $item_set));

                        if ($is_consultation) {
                          echo '<div class="worktype"><em class="wtype0">' . t('근무협의') . '</em></div>';
                        } else {
                      ?>
                        <div class="worktype">
                          <?php
                            if (strpos($info["rc_work_type"], "2교대") !== false) {
                              if ($info["rc_am_stime"] != "" && $info["rc_am_etime"]) {
                                echo '<div><em class="wtype1">' . t('주간') . '</em><em>' . $info["rc_am_stime"] . '~' . $info["rc_am_etime"] . '</em></div>';
                              }
                              if ($info["rc_pm_stime"] != "" && $info["rc_pm_etime"]) {
                                echo '<div><em class="wtype2">' . t('야간') . '</em><em>' . $info["rc_pm_stime"] . '~' . $info["rc_pm_etime"] . '</em></div>';
                              }
                            } else {
                              if (strpos($info["rc_work_type"], "주간") !== false && $info["rc_am_stime"] != "" && $info["rc_am_etime"]) {
                                echo '<div><em class="wtype1">' . t('주간') . '</em><em>' . $info["rc_am_stime"] . '~' . $info["rc_am_etime"] . '</em></div>';
                              }
                              if (strpos($info["rc_work_type"], "야간") !== false && $info["rc_pm_stime"] != "" && $info["rc_pm_etime"]) {
                                echo '<div><em class="wtype2">' . t('야간') . '</em><em>' . $info["rc_pm_stime"] . '~' . $info["rc_pm_etime"] . '</em></div>';
                              }
                            }
                          ?>
                        </div>
                      <?php } ?>
                    </td>
                  </tr>
                  <tr>
                    <td class="label"><?= t('희망국적') ?></td>
                    <td class="value"><?= t_list($info["rc_nation_nm"]) ?></td>
                  </tr>
                  <tr>
                    <td class="label"><?= t('희망성별') ?></td>
                    <td class="value"><?= t_list($info["rc_sex_nm"]) ?></td>
                  </tr>
                  <tr>
                    <td class="label"><?= t('희망나이') ?></td>
                    <td class="value"><?= formatAgeRange($info["rc_sage"], $info["rc_eage"]) ?></td>
                  </tr>
                  <tr>
                    <td class="label"><?= t('근무요일') ?></td>
                    <td class="value">
                      <?php
                      $isWeekUnlimited = (isset($info["rc_week_yn"]) && $info["rc_week_yn"] === "Y");
                      $hasSavedWeek = trim((string) $info["rc_week"]) !== "";
                      $weekDisplaySource = $hasSavedWeek ? $info["rc_week"] : "월,화,수,목,금"; // 간편등록 기본값을 그대로 노출
                      ?>
                      <?php if ($isWeekUnlimited) { ?>
                        <?= t('무관') ?>
                      <?php } else { ?>
                        <ul class="working-day week-display-36">
                          <?= getWeekYoil($weekDisplaySource) ?>
                        </ul>
                      <?php } ?>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

          <?php if ($info["rc_life_type"] != "") { ?>
            <div class="section view-benefit" id="jpBenefit">
              <h3 class="secondary-title"><?= t('복리후생') ?></h3>
              <ul class="benefit-group">
                <?= getLifeType($info["rc_life_type"], "-v2") ?>
              </ul>
            </div>
          <?php } ?>

          <div class="section view-desc" id="jpDesc">
            <h3 class="secondary-title"><?= t('상세업무정보') ?></h3>
            <!-- 작성내용 -->
            <div class="desc" style="clear:both;">
              <?= $info["rc_desc"] ?>
              <div class="hashtag">
                <?= getHashTag(convertHashtagString($info["rc_hash"])) ?>
              </div>
            </div>
            <?php // 언어별 자동번역 안내가 있을 때만 출력 (desc 박스 밖, 아래) (auto_notice_text 는 컨트롤러 recruit.php job_post 에서 설정) ?>
            <?php if ($auto_notice_text !== '') { ?>
              <p class="auto-translate-notice"><?= $auto_notice_text ?></p>
            <?php } ?>
          </div>

          <div class="section view-ext" id="jpExt">
            <div class="inline-group">
              <div class="col">
                <h3 class="secondary-title"><?= t('기본정보') ?></h3>
                <table class="info-table">
                  <caption><span class="sr-text"><?= t('상호') ?></span></caption>
                  <colgroup>
                    <col>
                    <col>
                  </colgroup>
                  <tbody>
                    <tr>
                      <td class="label"><?= t('상호') ?></td>
                      <td class="value"><?= $mem_info["mm_comp_name"] ?></td>
                    </tr>
                    <tr>
                      <td class="label"><?= t('연락처') ?></td>
                      <td class="value"><?= formatPhoneNumber($mem_info["mm_phone"]) ?></td>
                    </tr>
                    <tr class="ext-addr">
                      <td class="label"><?= t('근무지 주소') ?></td>
                      <td class="value"><?= $addr["ad_jibun"] ?> <?= $addr["ad_detail"] ?></td>
                      <td class="ext-nav">
                        <div class="jp-route">
                          <a class="kakao" href="javascript:kakaoMap('<?= htmlspecialchars($mem_info["mm_comp_name"], ENT_QUOTES, 'UTF-8') ?>',<?= $addr["ad_gps_y"] ?>,<?= $addr["ad_gps_x"] ?>);"><i aria-hidden="true"></i>카카오 길찾기</a>
                          <a class="naver" href="javascript:naverMap('<?= htmlspecialchars($mem_info["mm_comp_name"], ENT_QUOTES, 'UTF-8') ?>',<?= $addr["ad_gps_y"] ?>,<?= $addr["ad_gps_x"] ?>);"><i aria-hidden="true">N</i>네이버 길찾기</a>
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>
                <div class="map" style="position:relative; height: 420px;">
                  <!-- 회사 지도 좌표  -->
                  <input type="hidden" id="geocoder" value="<?= $addr["ad_gps_y"] ?>,<?= $addr["ad_gps_x"] ?>">
                  <div id="jsMap" class="js-map"></div>
                </div>
                <script type="text/javascript" src="//dapi.kakao.com/v2/maps/sdk.js?appkey=<?= $kakao_key["인증키"] ?>&libraries=services"></script>
                <script>
                  window.addEventListener('load', function() {
                    var mapContainer = document.getElementById('jsMap');
                    var geocoder = document.getElementById('geocoder').value;
                    var coords, map, marker;

                    if (!geocoder) {
                      mapContainer.parentNode.setAttribute('hidden', '');
                      return;
                    }

                    geocoder = geocoder.split(','); // 문자열을 쉼표로 분리하여 배열로 변환 geocoder:["37.5665", "126.9780"]
                    coords = new kakao.maps.LatLng(geocoder[0], geocoder[1]); // 좌표 객체로 생성하여 사용

                    map = new kakao.maps.Map(mapContainer, { // 지도를 만드는 핵심 코드
                      center: coords,
                      level: 3, // 지도의 확대/축소 정도 -> 숫자가 클수록 지도가 축소됨
                      maxLevel: 8 // 2km 범위까지만 축소 가능
                    });

                    map.setZoomable(true); //  마우스 휠로 지도 확대, 축소 가능 여부를 설정

                    marker = new kakao.maps.Marker({ // 마커(핀) 만들기
                      position: coords, // 마커를 찍을 위치
                      image: new kakao.maps.MarkerImage(
                        '/resource/shop/web/img/ic_loc_pin2.svg', // 기본 마커 대신 커스텀 이미지를 사용
                        new kakao.maps.Size(56, 74), {
                          offset: new kakao.maps.Point(38, 56)
                        }
                      )
                    });

                    marker.setMap(map); // 마커를 지도에 표시
                  });
                </script>

              </div>
            </div>
          </div>



          <script>
            /* 이동 탭: 누르면 섹션으로 이동, 스크롤하면 현재 섹션 표시 */
            (function() {
              var nav = document.querySelector('.jp-tabs');
              if (!nav) return;
              var btns = [].slice.call(nav.querySelectorAll('button')).filter(function(b) {
                if (document.querySelector(b.getAttribute('data-go'))) return true;
                b.parentNode.removeChild(b);
                return false;
              });
              nav.querySelector('.jp-tabs-in').style.gridTemplateColumns = 'repeat(' + btns.length + ', 1fr)';
              var lock = 0;
              function setOn(b) {
                btns.forEach(function(x) {
                  x.classList.toggle('on', x === b);
                  x.setAttribute('aria-current', x === b ? 'true' : 'false');
                });
              }
              btns.forEach(function(b) {
                b.addEventListener('click', function() {
                  var t = document.querySelector(b.getAttribute('data-go'));
                  setOn(b);
                  lock = Date.now();
                  var y = t.getBoundingClientRect().top + window.pageYOffset - nav.offsetHeight - 80;
                  var smooth = !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
                  window.scrollTo({ top: y, behavior: smooth ? 'smooth' : 'auto' });
                });
              });
              function spy() {
                nav.classList.toggle('stuck', nav.getBoundingClientRect().top <= 1 && window.pageYOffset > 0);
                if (Date.now() - lock < 700) return;
                var cur = btns[0], line = nav.offsetHeight + 120;
                btns.forEach(function(b) {
                  var t = document.querySelector(b.getAttribute('data-go'));
                  if (t.getBoundingClientRect().top - line <= 0) cur = b;
                });
                setOn(cur);
              }
              window.addEventListener('scroll', spy, { passive: true });
              spy();
            })();
          </script>

        </div>
        <!-- 컨텐츠 영역 -->

        <!-- aside -->
        <div class="view-aside">

          <?php
          // 기업회원이 자신의 채용공고를 볼 경우를 판단 (변수 재사용)
          $isOwnRecruit = ($this->user->getUserType() === "COMP" && isset($info["mm_idx"]) && $info["mm_idx"] == $this->user->getUserIdx());
          ?>
          <div class="sticky-group<?php if ($isOwnRecruit) : ?> own-recruit<?php endif; ?>">
            <div class="summary-card">
              <div class="top">
                <div class="inline-group">
                  <!-- 카테고리 라벨 -->
                  <?= getWorkingBadge($info["rc_work"], 2) ?>
                </div>

                <?php if (!$isOwnRecruit) : ?>
                  <!-- 신고하기 -->
                  <button type="button" aria-haspopup="dialog" aria-controls="reportForm1" class="btn-report js-report"><span class="sr-text"><?= t('신고하기') ?></span></button>
                <?php endif; ?>
                <!-- 공유하기 -->
                <div class="share-wrap">
                  <button type="button" class="btn-share js-toggle-dropdown"><span class="sr-text"><?= t('공유하기') ?></span></button>
                  <div class="dropdown">
                    <!-- 카카오톡 공유 기능 주석처리 -->

                    <a href="javascript:void(0);" onclick="shareMessage();return false;" class="share-link1">
                      <span class="ico"><img src="/resource/shop/web/img/ic_share_vendor1.svg" alt=""></span>
                      <span><?= t('카카오톡') ?></span>
                    </a>

                    <a href="javascript:void(0);" onclick="CopyUrl();return false;" class="share-link2">
                      <span class="ico"><img src="/resource/shop/web/img/ic_share_copy_url.svg" alt=""></span>
                      <span><?= t('URL복사') ?></span>
                    </a>
                  </div>

                  <!-- 카카오 SDK 스크립트 주석처리 -->
                  <script defer src="https://developers.kakao.com/sdk/js/kakao.js"></script>
                  <script>
                    /* 카카오톡 공유 기능 주석처리 */

                    // 카카오 공유 내용 (앱 공유에서도 사용)
                    function getShareKakaoData() {
                      return {
                        title: <?= json_encode(trim($info["rc_name"]), JSON_UNESCAPED_UNICODE) ?>,
                        description: <?= json_encode(implode(' | ', array_values(array_filter(array(
                          (trim($info["rc_nation"]) == "내국인,외국인" || trim($info["rc_nation"]) == "") ? t("국적무관") : t_list(trim($info["rc_nation"])),
                          formatAgeRange($info["rc_sage"], $info["rc_eage"]),
                          removeBigAddr(!empty($addr["ad_jibun"]) ? $addr["ad_jibun"] : (!empty($info["ad_jibun"]) ? $info["ad_jibun"] : ""))
                        )))), JSON_UNESCAPED_UNICODE) ?>,
                        buttonTitle: t('확인하기'),
                        url: location.href
                      };
                    }

                    function shareMessage() {
                      if (!Kakao.isInitialized()) {
                        Kakao.init("<?= $kakao_key["인증키"] ?>");
                      }

                      var data = getShareKakaoData();

                      setTimeout(function() {
                        Kakao.Share.sendDefault({
                          objectType: 'feed',
                          content: {
                            title: data.title,
                            description: data.description,
                            imageUrl: location.origin + '/resource/shop/web/img/nowjob_info.png',
                            link: {
                              mobileWebUrl: data.url,
                              webUrl: data.url
                            },
                          },
                          buttons: [{
                            title: data.buttonTitle,
                            link: {
                              mobileWebUrl: data.url,
                              webUrl: data.url
                            },
                          }],
                        });
                      }, 100);
                    }


                    /* URL 복사 */
                    function CopyUrl() {
                      var dummy = document.createElement('input'),
                        url = location.href;

                      document.body.appendChild(dummy);
                      dummy.value = url;
                      dummy.select();
                      document.execCommand('copy');
                      document.body.removeChild(dummy);
                      openPopup('alert', {
                        content: t('URL을 복사했습니다.')
                      });
                    }
                  </script>
                </div>

                <!-- 즐겨찾기 -->
                <button type="button" data-bk_type="RECRUIT" data-bk_key="<?= $info["rc_idx"] ?>" ata-user_id="<?= $mem_info["mm_id"] ?>" class="btnBookMark btn-view-bookmark js-toggle-bookmark <?= $book_yn == "Y" ? "on" : "" ?>">
                  <span class="sr-text"><?= t('즐겨찾기 추가') ?></span>
                </button>
              </div>
              <?php if ($isOwnRecruit) : ?>
                <!-- 기업회원이 자신의 채용공고를 볼 때: 지급정보를 타이틀 위에 표시 -->
                <!-- 지급정보 -->
                <?php if (strpos($info["rc_price_type"], "협의") !== false) { ?>
                  <p class="meta"><em></em></p>
                  <p class="amount"><em><?= t('급여협의') ?></em></p>
                <?php } else {
                  // getConvertPriceType 함수를 사용하여 job_list.php와 동일한 형식으로 표시
                  $rc_price_rep = isset($info["rc_price_rep"]) ? $info["rc_price_rep"] : "";
                  // 대표 급여형태(rc_price_rep)만 표시 (여러 형태 목록은 노출하지 않음)
                  $price_type_html = $rc_price_rep !== "" ? '<em class="on">' . htmlspecialchars(t($rc_price_rep), ENT_QUOTES, 'UTF-8') . '</em>' : "";
                ?>
                  <p class="meta"><?= $price_type_html ?></p>
                  <p class="amount"><em><?= number_format($info["rc_price_pay"]) ?></em><?= t('원') ?></p>
                <?php } ?>
              <?php endif; ?>
              <!-- 타이틀 -->
              <p class="title"><?= $info["rc_name"] ?></p>
              <?php if (!$isOwnRecruit) : ?>
                <!-- 일반 사용자가 볼 때: 지급정보를 타이틀 아래에 표시 -->
                <!-- 지급정보 -->
                <?php if (strpos($info["rc_price_type"], "협의") !== false) { ?>
                  <p class="meta"><em></em></p>
                  <p class="amount"><em><?= t('급여협의') ?></em></p>
                <?php } else {
                  // getConvertPriceType 함수를 사용하여 job_list.php와 동일한 형식으로 표시
                  $rc_price_rep = isset($info["rc_price_rep"]) ? $info["rc_price_rep"] : "";
                  // 대표 급여형태(rc_price_rep)만 표시 (여러 형태 목록은 노출하지 않음)
                  $price_type_html = $rc_price_rep !== "" ? '<em class="on">' . htmlspecialchars(t($rc_price_rep), ENT_QUOTES, 'UTF-8') . '</em>' : "";
                ?>
                  <p class="meta"><?= $price_type_html ?></p>
                  <p class="amount"><em><?= number_format($info["rc_price_pay"]) ?></em><?= t('원') ?></p>
                <?php } ?>
              <?php endif; ?>

              <?php if ($isOwnRecruit && !$isPreview) { ?>
                <!-- 기업회원이 자신의 채용공고를 볼 때: 수정 및 광고신청 버튼 -->
                <button type="button" id="btnEditRecruit" class="btn-request btn-primary btn-edit-icon"><?= t('수정') ?></button>
                <button type="button" id="btnPromotionRecruit" class="btn-request btn-primary btn-promotion-icon"><?= t('광고신청') ?></button>
              <?php } else if (!$isPreview) { ?>
                <!-- 개인회원이 볼 때: 지원하기 버튼 -->
                <?php if ($this->user->getUserType() == "COMP") { ?>
                  <button id="btnRecruit" type="button" aria-haspopup="dialog" class="btn-request btn-primary" style="background-color:#ccc;" disabled><?= t('지원하기') ?></button>
                <?php } else { ?>
                  <button id="btnRecruit" type="button" aria-haspopup="dialog" class="btn-request btn-primary"><?= t('지원하기') ?></button>
                <?php } ?>
                <!-- 전화하기 버튼: 누구나 클릭 가능 (이미 공개된 기업 연락처를 그대로 표시, 서버 호출 없음) -->
                <button type="button" id="btnCallRecruit" class="btn-request btn-primary" data-state="idle" data-phone="<?= htmlspecialchars(formatPhoneNumber($mem_info["mm_phone"]), ENT_QUOTES, 'UTF-8') ?>">
                  <span class="call-text"><?= t('전화하기') ?></span>
                </button>
              <?php } ?>

              <?php if ($isPreview) { ?>
                <!-- 미리보기 모드: 액션 바 -->
                <div class="preview-action-bar">
                  <a href="/compage/recruit_write/<?= $info['rc_idx'] ?>" class="btn-primary btn-edit-icon"><?= t('수정하기') ?></a>
                  <button type="button" class="btn-primary btn-register" onclick="submitPreviewComplete()"><?= t('등록하기') ?></button>
                </div>
              <?php } ?>
            </div>

            <?php if (!$isPreview) : ?>
            <!-- 히스토리 목록 -->
            <div class="recent-history" style="width: 100%;">
              <div class="history-header">
                <p class="title"><?= t('내가 본 공고') ?></p>
              </div>
              <div class="history-body">
                <div class="recently-slider keen-slider">
                  <?php foreach ($view_list as $row) : ?>
                    <!-- 목록 -->
                    <div class="keen-slider__slide">

                      <div class="content-li" data-rc_idx="<?= $row["rc_idx"] ?>">
                        <div class="content-info">
                          <div class="content-body">
                            <div class="desc">
                              <div class="wicon"><?= getWorkingBadge($row["rc_work"]) ?></div>
                              <div class="title ellipsis"><?= $row["rc_name"] ?></div>
                              <div class="summary">
                                <p><?= t_list($row["rc_nation_nm"]) ?></p>
                                <p><?= $row["rc_age_nm"] ?></p>
                              </div>
                              <div class="summary area">
                                <p class="area-addr" data-addr="<?= htmlspecialchars($row["ad_addr"], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($row["ad_addr"], ENT_QUOTES, 'UTF-8') ?></p>
                              </div>
                              <div class="summary2">
                                <?php if (strpos($row["rc_price_type"], "협의") !== false) { ?>
                                  <p class="period">&nbsp;</p>
                                  <p class="amount"><?= t('급여협의') ?></p>
                                <?php } else {  ?>
                                  <p class="period"><?= getConvertPriceType($row["rc_price_type"], $row["rc_price_rep"]) ?></p>
                                  <p class="amount"><?= number_format($row["rc_price_pay"]) ?> <?= t('원') ?></p>
                                <?php } ?>
                              </div>
                              <div class="summary3">
                                <p class="wtype"><?= getWorkTypeWithColor($row["rc_work_type"]) ?></p>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>

                    </div>

                  <?php endforeach; ?>
                </div>
              </div>

              <script>
                // 내가 본 공고: 슬라이더 해제하고 스크롤 목록으로 (인재상세와 동일)
                window.addEventListener('DOMContentLoaded', function() {
                  if (typeof initVerticalSlider === 'function') {
                    var recentSlider = document.querySelector('.recently-slider');
                    if (recentSlider && recentSlider.__KeenSliderInstance) recentSlider.__KeenSliderInstance.destroy();
                  }
                });
              </script>
            </div>
            <?php endif; ?>
            <!-- //히스토리 목록 -->

          </div>

        </div>
        <!-- //aside -->

      </div>
    </div>

    <div class="view-footer">
      <div class="container">

        <?php if ($isPreview) { ?>
          <!-- 미리보기 모드: 하단 액션 바 -->
          <div class="preview-action-bar-bottom">
            <button type="button" class="btn-register" onclick="submitPreviewComplete()"><?= t('등록하기') ?></button>
          </div>
        <?php } ?>

        <!-- 하단 관련 공고 -->
        <div class="recomm-slider recruit">
          <h3 class="sr-text"><?= t('관련공고') ?></h3>
          <div class="rv-grid" id="rvJobs"></div>
        </div>
        <!-- //하단 관련 공고 -->

      </div>
    </div>

  </main><!-- //page-content -->
</div><!-- //page -->
<style>
  .summary-card .meta::after {
    display: none !important;
  }

  .meta .worktype em {
    font-style: normal;
  }

  .recruit-card .meta em:after {
    display: none;
  }
</style>

<input type="hidden" name="rc_idx" value="<?= $info["rc_idx"] ?>" />
<input type="hidden" name="rc_name" value="<?= $info["rc_name"] ?>" />
<input type="hidden" name="resume_yn" value="<?= $resume == null ? "N" : "Y" ?>" />
<?php
// 모집 마감 여부: 종료일이 현재 시각보다 과거면 마감 처리
$is_closed = (!empty($info["rc_edate"]) && strtotime($info["rc_edate"]) <= time());
?>
<input type="hidden" id="is_closed" value="<?= $is_closed ? "Y" : "N" ?>" />
<script>
  //티맵 길안내
  function tMap(name, lat, lng) {
    window.open("https://apis.openapi.sk.com/tmap/app/routes?appKey=l7xx7179ddde21ca4bfb8e6b03c710138f41&name=" + name + "&lon=" + lng + "&lat=" + lat);
  }

  //카카오맵 길안내
  function kakaoMap(name, lat, lng) {
    window.open("https://map.kakao.com/link/to/" + name + "," + lat + "," + lng);
  }

  //네이버맵 길안내
  function naverMap(name, lat, lng) {
    var url = "http://map.naver.com/index.nhn?menu=route&pathType=1&elng=" + lng + "&elat=" + lat + "&etext=" + encodeURIComponent(name);
    window.open(url);
  }
</script>

<script>
  // 반응형 이미지 로드 처리
  function loadResponsiveImages() {
    const viewport_width = window.innerWidth;
    document.querySelectorAll('img.lozad-responsive').forEach(function(img) {
      if (viewport_width <= 640) {
        // 모바일: sm (400px)
        if (img.dataset.srcsetSm) {
          img.dataset.src = img.dataset.srcsetSm;
        }
      } else if (viewport_width <= 1024) {
        // 태블릿: md (800px)
        if (img.dataset.srcsetMd) {
          img.dataset.src = img.dataset.srcsetMd;
        }
      } else {
        // 데스크톱: lg (1200px)
        if (img.dataset.srcsetLg) {
          img.dataset.src = img.dataset.srcsetLg;
        }
      }
    });

    // lozad 다시 초기화 (이미지 로드)
    if (typeof lozad !== 'undefined') {
      lozad().observe();
    }
  }

  // 페이지 로드 시 실행
  window.addEventListener('load', loadResponsiveImages);

  // 화면 크기 변경 시 반응형 이미지 재로드
  window.addEventListener('resize', function() {
    loadResponsiveImages();
  });

  $(document).ready(function() {
    // 초기 반응형 이미지 로드
    loadResponsiveImages();

    // 이미지 경로 변환 함수 (반응형 이미지 경로)
    function getFullSizeImagePath(imagePath) {
      if (!imagePath) return null;
      return imagePath.replace(/\/resize\/(sm|md)\//, '/resize/lg/');
    }

    var imageUrls = [
      <?php if ($info["rc_img1"] != "") : ?>'<?= $info["rc_img1"] ?>'<?php endif; ?>,
      <?php if ($info["rc_img2"] != "") : ?>'<?= $info["rc_img2"] ?>'<?php endif; ?>,
      <?php if ($info["rc_img3"] != "") : ?>'<?= $info["rc_img3"] ?>'<?php endif; ?>,
      <?php if ($info["rc_img4"] != "") : ?>'<?= $info["rc_img4"] ?>'<?php endif; ?>,
      <?php if ($info["rc_img5"] != "") : ?>'<?= $info["rc_img5"] ?>'<?php endif; ?>
    ];

    imageUrls = imageUrls.filter(function(url) { return url !== ''; });

    var popupItems = imageUrls.map(function(url) {
      return { src: getFullSizeImagePath(url), type: 'image' };
    });

    if (popupItems.length > 0) {
      $('.bigsize').attr('href', popupItems[0].src);
    }

    $('.bigsize').magnificPopup({
      mainClass: 'mfp-img-mobile',
      type: 'image',
      gallery: {
        enabled: true,
        preload: [0, 1]
      },
      image: {
        verticalFit: true
      },
      items: popupItems
    });

    $('.visual-slider').on('click', 'img', function() {
      $('.bigsize').trigger('click');
    });

    var check_user_type = "<?= $this->user->getUserType(); ?>";
    // 모집 마감 여부 (마감 시 즉시 안내 후 중단)
    var isClosedRecruit = $("#is_closed").val() === "Y";
    /* 지원 완료 후 토스트를 띄울 수 있도록 메시지를 저장하고 목적지로 이동한다 (채팅 제거로 인사 메시지 저장은 없음) */
    var goWithToast = function(url, toastMsg) {
      try {
        sessionStorage.setItem('pendingToastMsg', toastMsg);
      } catch (e) {}
      location.href = url;
    };

    $("#btnRecruit").click(function() {
      // PC 채용정보 지원하기 분석 (운영 환경에서만)
      var isProdEnvironment = !window.location.pathname.includes('/dev_nowapk');
      if (isProdEnvironment && typeof my_analytics !== 'undefined') {
        my_analytics.goal('pc_recruit');
      }

      if (isClosedRecruit) {
        commonAlert(t("마감된 공고입니다"), function() {});
        return;
      }
      //로그인 여부 확인
      if ($("#is_login").val() != "Y") {
        //commonLogin();

        commonAlert(t("로그인후 이용가능한 기능입니다."), function() {
          // 확인 버튼 클릭 시 팝업만 닫히도록 처리
        });
        return;
      }

      if (check_user_type != "MEM") {
        commonAlert(t("기업 회원은 지원 할 수 없습니다."), function() {});
        return;
      }

      //이력서 여부 확인
      if ($("[name=resume_yn]").val() == "N") {
        commonAlert(t("이력서 작성및 공개이력서 설정후 지원해주세요."), function() {});
        return;
      }

      //오늘 지원여부 확인
      var paramsToday = {};
      paramsToday["rc_idx"] = $("[name=rc_idx]").val();

      comAjax("/recruit_proc/todayapply", paramsToday, function(ret) {
        if (ret.code == "00") {
          openPopup('confirm', {
            content: '<em>“' + $("[name=rc_name]").val() + '”</em>' + t('으로') + '<br> ' + t('지원하시겠습니까?'),
            secondCallback: function() {
              var params = {};
              var mq_idxs = [];
              mq_idxs.push($("[name=rc_idx]").val());
              params["mq_idxs"] = mq_idxs;
              params["mq_type"] = "RECRUIT";

              comAjax("/common_proc/member_request", params, function(ret) {
                if (ret.code == "00") {
                  // 지원 완료 후 "지원한 공고" 목록으로 이동
                  goWithToast("/mypage/recruit_list", t("지원이 완료되었습니다."));
                  return;
                } else {
                  //console.error("지원하기 오류:", ret);
                  commonAlert(ret.msg, function() {});
                  return;
                }
              });
            }
          });

        } else if (ret.code == "01") {
          commonAlert("<em>" + t("5분 후") + "</em> " + t("다시 지원이 가능합니다."), function() {});
          return;
        } else if (ret.code == "90") {
          // 제안이 이미 있는 경우
          commonAlert(ret.msg, function() {});
          return;
        } else {
          commonAlert(ret.msg, function() {});
          return;
        }
      });

    });

    //추천공고
    function getRecoList() {
      var params = {};
      params["addr1"] = $("[name='searchArea']:checked").val() == "전국" ? "" : $("[name='searchArea']:checked").val();
      params["addr2"] = $("[name='searchArea2']:checked").val();
      params["addr3"] = $("[name='searchArea3']:checked").val();
      params["comp_idx"] = <?= $info["mm_idx"] ?>;
      params["rc_idx"] = <?= $info["rc_idx"] ?>;
      params["limit"] = 4;
      params["render"] = "html";
      comAjax("/recruit_proc/getCompRecruitList", params, function(ret) {
        if (ret.code == "00") $("#rvJobs").html(ret.data.list_html);
      });
    }

    // fRemoveBigAdrJS 함수는 resource/shop/web/js/add.js에 정의되어 있으므로 중복 정의 제거



    function getHashTagJS(hash, max = 10, rc_work) {
      let result = "";
      let tmp = [...hash.matchAll(/<p[^>]*>#?([^<]+)<\/p>/g)]
        .map(match => match[1])
        .join(',');

      let arr_hash = tmp.split(",");
      let arr_work = rc_work.split(",");
      arr_work.forEach(function(txt, key) {
        if (key < max) {
          if (txt.trim() !== "") {
            arr_hash.push(typeof t === "function" ? t(txt) : txt);
          }
        }
      });

      arr_hash.forEach(function(txt, key) {
        if (key < max) {
          if (!txt.includes("#") && txt.trim() !== "") {
            txt = "#" + txt.trim();
          }
          if (txt.trim() !== "") {
            result += ` <p class='tag'>${txt}</p>`;
          }
        }
      });

      return result;
    }

    $(document).on('click', '.desc', function() {
      var rcIdx = $(this).closest('.content-li').data('rc_idx');
      if (rcIdx) {
        var url = '/recruit/job_post/' + rcIdx;
        window.open(url, '_blank');
      }
    });

    // 기업회원이 자신의 채용공고를 볼 때: 수정 버튼 클릭 이벤트
    $(document).on('click', '#btnEditRecruit', function() {
      var rcIdx = $("[name=rc_idx]").val();
      if (rcIdx) {
        location.href = "/compage/recruit_write/" + rcIdx;
      }
    });

    // 기업회원이 자신의 채용공고를 볼 때: 광고신청 버튼 클릭 이벤트
    $(document).on('click', '#btnPromotionRecruit', function() {
      location.href = "/compage/point_promotion_buy";
    });

    // 전화하기 버튼: 누구나 클릭 가능, 서버 호출 없이 이미 렌더링된 연락처를 바로 표시
    $(document).off('click', '#btnCallRecruit').on('click', '#btnCallRecruit', function(e) {
      e.preventDefault();
      var $btn = $(this);

      if ($btn.attr('data-state') === 'revealed') {
        return false;
      }

      var phone = $btn.attr('data-phone');
      $btn.attr('data-state', 'revealed');
      $btn.find('.call-text').text(phone);

      return false;
    });

    // 미리보기 모드: 등록/수정 완료 버튼 클릭 이벤트
    window.submitPreviewComplete = function() {
      var rcIdx = $("[name=rc_idx]").val();
      comAjax("/compage_proc/recruit_complete", { rc_idx: rcIdx }, function(ret) {
        if (ret.code == "00") {
          commonAlert(t("채용공고가 등록되었습니다."), function() {
            location.href = "/compage/recruit_list";
          });
        } else {
          commonAlert(ret.msg || t("등록 처리 중 오류가 발생했습니다."), function() {});
        }
      });
    };

    getRecoList();

    // 주소 정리 함수 적용 (fRemoveBigAdrJS 사용)
    $(document).ready(function() {
      $('.area-addr[data-addr]').each(function() {
        var $this = $(this);
        var originalAddr = $this.data('addr');
        if (originalAddr && typeof fRemoveBigAdrJS === 'function') {
          var formattedAddr = fRemoveBigAdrJS(originalAddr);
          if ($this.closest('.recent-history').length) {
            formattedAddr = $.trim(formattedAddr).split(/\s+/).slice(-2).join(' ');
          }
          $this.text(formattedAddr);
        }
      });
    });

  });
</script>