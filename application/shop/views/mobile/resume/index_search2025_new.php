<?= getCachCss(RES_PATH . "/css/nv_search.css") ?>
<style>
  /* 근무형태, 급여, 성별 버튼 그룹 스타일 */
  .work-type-group,
  .sex-group {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }

  .work-type-group .form-toggle-btn2,
  .sex-group .form-toggle-btn2 {
    flex: 1;
    min-width: 0;
  }

  /* 카테고리, 근무형태 버튼의 span이 부모 넓이를 꽉 차도록 */
  .work-type-group .form-toggle-btn2 .btn {
    width: 100%;
    /* 부모의 넓이를 꽉 차도록 설정 */
  }

  /* 근무형태 마지막 label의 오른쪽 마진 제거 */
  .work-type-group .form-toggle-btn2:last-child {
    margin-right: 0;
  }

  /* 성별 그룹은 2개 항목이므로 각각 50% */
  .sex-group {
    flex-wrap: nowrap;
  }

  .sex-group .form-toggle-btn2 {
    flex: 0 0 calc(50% - 13px);
  }

  /* 근무요일 버튼 그룹 flex 스타일 */
  .form-toggle-group.align-justify {
    display: flex;
    justify-content: space-between;
    /* 요소들을 균등하게 분배 */
  }

  /* label 태그들 간의 간격을 margin으로 조절 */
  .form-toggle-group.align-justify .form-toggle-btn2 {
    margin-right: 7px;
    /* 오른쪽 마진으로 간격 조절 */
  }

  .form-toggle-group.align-justify .form-toggle-btn2:first-child {
    margin-left: 0;
    /* 첫 번째 요소는 왼쪽 마진 제거 */
  }

  .form-toggle-group.align-justify .form-toggle-btn2:last-child {
    margin-right: 0;
    /* 마지막 요소는 마진 제거 */
  }

  /* 근무요일 버튼의 span.btn width 조절 */
  .form-toggle-group.align-justify .form-toggle-btn2 .btn {
    width: 3.1rem;
    font-size: 1rem;
  }

  /* 지역 선택 UI 스타일 (recruit/index_search.php 패턴과 동일하게 이식) */
  .region-section {
    margin-bottom: 30px;
  }

  /* 상세검색 맨 위 검색 태그: 누르면 검색어 팝업(keyword_search_popup.php)이 열리고, 고른 검색어는 조건에만 채워진다 */
  .kw-search-tag {
    display: flex;
    align-items: center;
    gap: 10px;
    box-sizing: border-box;
    width: 100%;
    height: 56px; /* 지역 추가하기 버튼(.region-select-btn)과 같은 높이 */
    margin-bottom: 16px;
    padding: 0 16px;
    border: 1px solid #57CCAF;
    border-radius: 12px;
    background: #fff;
    color: #888;
    font-size: 19px;
    text-decoration: none;
    -webkit-tap-highlight-color: transparent;
  }
  .kw-search-tag:active { background: #EEF9F5; }
  .kw-search-tag svg { flex: none; color: #1B9D7D; }
  .kw-search-tag[data-filled="true"] { color: #222; font-weight: 600; }
  /* 검색어 칩 + 지우기(X) 버튼: X는 검색어가 있을 때만 보인다 */
  .kw-search-wrap { position: relative; margin-bottom: 16px; }
  .kw-search-wrap .kw-search-tag { margin-bottom: 0; }
  .kw-search-wrap .kw-search-tag[data-filled="true"] { padding-right: 52px; }
  .kw-search-clear { display: none; position: absolute; right: 10px; top: 50%; transform: translateY(-50%); width: 32px; height: 32px; padding: 0; border: 0; border-radius: 50%; background: #E9ECEF; color: #555; align-items: center; justify-content: center; cursor: pointer; }
  .kw-search-tag[data-filled="true"] + .kw-search-clear { display: flex; }

  .region-step-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;
    width: 100%;
  }

  .region-label {
    font-size: 16px;
    font-weight: 600;
    color: #333;
    margin-right: 8px;
  }

  .region-counter {
    font-size: 16px;
    color: #57CCAF;
    font-weight: 500;
  }

  .region-counter .separator,
  .region-counter .max-count {
    color: #333;
  }

  .region-select-btn {
    width: 100%;
    height: 56px;
    border: 1px solid #E0E0E0;
    border-radius: 12px;
    background-color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    color: #333;
    cursor: pointer;
    transition: all 0.2s ease;
    gap: 6px;
    padding: 0 16px;
    box-sizing: border-box;
  }

  .region-select-btn .add-icon {
    font-size: 18px;
    font-weight: 300;
    line-height: 1;
  }

  .region-select-btn .add-text {
    font-size: 19px;
  }

  .region-select-btn:active {
    transform: translateY(1px);
  }

  /* 하단 버튼 영역(초기화/검색)은 fixed가 아니라 상세검색 콘텐츠 끝에 붙어 함께 스크롤 (main.css의 .sticky-bottom.view-footer fixed 무효화) */
  #advancedSearch .panel-body {
    padding-bottom: 0;
  }

  #advancedSearch .panel-footer .sticky-bottom.view-footer {
    position: static;
  }

  /* 선택된 지역 표시 영역 */
  .selected-regions-container {
    margin-top: 12px;
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }

  .selected-region-item {
    background-color: #57CCAF;
    color: white;
    padding: 8px 12px;
    border-radius: 20px;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 6px;
  }

  .selected-region-remove {
    background: none;
    border: none;
    color: white;
    font-size: 16px;
    cursor: pointer;
    padding: 0;
    width: 16px;
    height: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: background-color 0.2s ease;
  }

  .selected-region-remove:hover {
    background-color: rgba(255, 255, 255, 0.2);
  }
  /* 헤더 우측 상단 X버튼 (단순 패널 닫기) */
  #advancedSearch .panel-header {
    position: relative;
  }
  #advancedSearch .btn-panel-x {
    position: absolute;
    top: 0;
    right: 0;
    width: 3.5625rem;
    height: 100%;
    padding: 0;
    border: 0;
    background: transparent;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 2;
    outline: 0;
    -webkit-tap-highlight-color: transparent;
  }
  #advancedSearch.layer-panel .panel-content {
    padding-bottom: 0;
  }
  #advancedSearch .advanced-search-form .container {
    padding-bottom: 0;
  }
  /* 반응형 대응 */
  @media (max-width: 480px) {
    .work-type-group {
      gap: 6px;
    }

    .region-select-btn {
      height: 56px;
      font-size: 17px;
    }
  }
</style>
<div id="advancedSearch" class="layer-panel nv-search" tabindex="-1" data-disable-form-reset="true">
  <?php // 스크립트가 쓰는 문구 모음. 언어 전환 때 글자가 함께 바뀌고, onSearchTextSynced 가 다시 읽는다 ?>
  <script type="application/json" id="nvsTxtData"><?= json_encode([
    'max' => t('근무지역은 3곳까지 고를 수 있어요'),
    'all' => t('전체'),
    'more' => t('외'),
    'add' => t('지역 추가하기'),
    'pickGu' => t('왼쪽에서 시·군·구를 고르세요'),
    'none' => t('찾는 지역이 없어요'),
    'empty' => t('아직 고른 지역이 없어요'),
    'search' => t('검색하기'),
    'cond' => t('조건'),
    'weekday' => t('평일'),
    'weekend' => t('주말'),
    'ageAny' => t('나이 무관'),
    'dae' => t('대'),
  ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
  <div class="panel-container">
    <div class="panel-header top-bar">
      <?php // 화면 문구는 t()로 번역. 단, 체크박스 value(검색에 쓰는 값)는 한국어 그대로 두고 보이는 글자만 번역한다 ?>
      <h2 class="panel-title"><?= t('인재정보 상세검색') ?></h2>
      <button type="button" class="btn-close-panel js-toggle-panel"><span class="sr-text"><?= t('닫기') ?></span></button>
      <!-- 우측 상단 X버튼: 조건 복원 없이 패널만 닫기 -->
      <button type="button" id="btnAdvancedSearchClose" class="btn-panel-x" aria-label="<?= t('닫기') ?>">
        <svg width="14" height="14" viewBox="0 0 14 14" aria-hidden="true" focusable="false">
          <path d="M1 1L13 13M13 1L1 13" stroke="#333" stroke-width="2" stroke-linecap="round" fill="none"/>
        </svg>
      </button>
    </div>
    <div class="panel-body">
      <div class="panel-content">

        <div class="section advanced-search-form">
          <div class="container">

            <!-- 지역 선택 섹션 -->
            <div class="region-section">
              <?php /* 검색 태그: 누르면 검색어 팝업이 열리고, 고른 검색어는 조건에만 채워진다 (검색하기 버튼에서 조회) */ ?>
              <div class="kw-search-wrap">
                <a href="#keywordSearchPopup" id="kwSearchTag" class="kw-search-tag" data-filled="false" data-kw-mode="condition" role="button" aria-haspopup="dialog" aria-controls="keywordSearchPopup">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L20 20"/></svg>
                  <span id="kwTagText"><?= t('검색어 입력') ?></span>
                  <span id="kwTagEmpty" hidden><?= t('검색어 입력') ?></span>
                </a>
                <?php /* 검색어 지우기: 칩의 × 와 같은 동작 (검색어·임시값·팝업 입력창을 지우고 목록을 다시 받는다) */ ?>
                <button type="button" class="kw-search-clear" id="kwSearchClear" aria-label="<?= t('검색어 지우기') ?>">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
              </div>
              <div class="region-step-container">
                <span class="region-label"><?= t('근무지역') ?></span>
                <span class="region-counter" id="regionCounter" data-lang-skip><b>0</b><span class="separator"> / </span><span class="max-count">3</span></span>
              </div>
              <button type="button" class="region-select-btn" id="regionSelectBtn" data-lang-skip>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                <span class="add-text"><?= t('지역 추가하기') ?></span>
              </button>
              <div class="selected-regions-container" id="selectedRegionsContainer" data-lang-skip>
                <!-- 선택된 지역들이 여기에 동적으로 추가됩니다 -->
              </div>
            </div>

            <div class="form-row">
              <div class="region-step-container">
                <span class="region-label"><?= t('업직종') ?></span>
                <span class="region-counter" data-lang-skip><b id="category-selected-count">0</b><span class="separator"> / </span><span class="max-count">3</span></span>
              </div>
              <div class="form-toggle-group category-toggle-group option-table-group option-table-cols-3">
                  <?php
                  // 변수 안전성 확인
                  if (!isset($work_list)) {
                    $work_list = [];
                  }
                  if (!isset($search_txt)) {
                    $search_txt = [];
                  }

                  $desired_categories = ['생산', '물류', '건설', '운전배달', '식당', '서비스', '사무직', '상담', '기타'];
                  foreach ($desired_categories as $category_name) {
                    $found_category = null;
                    foreach ($work_list as $row) {
                      // $row 예: ['cd_idx' => '2', 'cd_val' => '생산', 'cd_key' => '생산', 'cd_sort' => '1', ...]
                      if ($row["cd_val"] == $category_name) {
                        $found_category = $row;
                        break;
                      }
                    }
                    if ($found_category) {
                      $isChecked = in_array_return($found_category["cd_val"], $search_txt["category"], "check");
                  ?>
                      <label class="form-toggle-btn2 sm">
                        <input type="checkbox" name="category[]" value="<?= $found_category["cd_val"] ?>" data-img="<?= $found_category["cd_val2"] ?>" <?= $isChecked ?> data-category-checkbox>
                        <span class="btn"><?= t($found_category["cd_val"]) ?></span>
                      </label>
                  <?php
                    }
                  }
                  ?>
              </div>
            </div>

            <div class="form-row">
              <?php
              $has_work_selected = false;
              if (!empty($search_txt["work_type"])) {
                if (is_array($search_txt["work_type"])) {
                  foreach ($search_txt["work_type"] as $wt) {
                    if (trim($wt) !== "") {
                      $has_work_selected = true;
                      break;
                    }
                  }
                } else if (trim($search_txt["work_type"]) !== "") {
                  $has_work_selected = true;
                }
              }
              ?>
              <div class="form-row-header">
                <span class="form-row-title"><?= t('근무형태') ?></span>
                <label class="filter-any-toggle">
                  <input type="checkbox" class="work-any" <?= $has_work_selected ? '' : 'checked' ?> data-work-any>
                  <span class="toggle-indicator"></span>
                  <span class="toggle-text"><?= t('전체') ?></span>
                </label>
              </div>
              <div class="form-toggle-group option-table-group option-table-cols-3 work-type-select">
                <?php
                if (!isset($work_type_list)) {
                  $work_type_list = [];
                }
                foreach ($work_type_list as $key => $row) : ?>

                  <?php

                  $checkedAttr = in_array_return($row["cd_val"], $search_txt["work_type"], "check");
                  $isChecked = !empty($checkedAttr);
                  ?>
                  <label class="form-toggle-btn2">
                    <input type="checkbox" name="work_type[]" value="<?= $row["cd_val"] ?>" <?= $checkedAttr ?> data-work-checkbox>
                    <span class="btn"><?= t($row["cd_val"]) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="form-row">
              <?php
              // 이력서에는 시급이 없으므로 PC 인재검색과 같은 선택지 (일급/주급/월급, data_helper.php::getResumeSearchOptions)
              $available_price = getResumeSearchOptions()["price_type"]["values"];
              $has_price_selected = false;
              if (!empty($search_txt["price_type"])) {
                if (is_array($search_txt["price_type"])) {
                  foreach ($search_txt["price_type"] as $pt) {
                    if (trim($pt) !== "") {
                      $has_price_selected = true;
                      break;
                    }
                  }
                } else if (trim($search_txt["price_type"]) !== "") {
                  $has_price_selected = true;
                }
              }
              ?>
              <div class="form-row-header">
                <span class="form-row-title"><?= t('급여형태') ?></span>
                <label class="filter-any-toggle">
                  <input type="checkbox" class="price-any" <?= $has_price_selected ? '' : 'checked' ?> data-price-any>
                  <span class="toggle-indicator"></span>
                  <span class="toggle-text"><?= t('전체') ?></span>
                </label>
              </div>
              <div class="form-toggle-group option-table-group option-table-cols-3 price-type-select">
                <?php foreach ($available_price as $price_label) : ?>
                  <?php
                  $is_checked = in_array_return($price_label, $search_txt["price_type"], "check");
                  ?>
                  <label class="form-toggle-btn2">
                    <input type="checkbox" name="price_type[]" value="<?= $price_label ?>" <?= $is_checked ?> data-price-checkbox>
                    <span class="btn"><?= t($price_label) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="form-row">
              <?php
              $has_week_selected = false;
              if (!empty($search_txt["week"])) {
                if (is_array($search_txt["week"])) {
                  foreach ($search_txt["week"] as $wk) {
                    if (trim($wk) !== "") {
                      $has_week_selected = true;
                      break;
                    }
                  }
                } else if (trim($search_txt["week"]) !== "") {
                  $has_week_selected = true;
                }
              }
              ?>
              <div class="form-row-header">
                <span class="form-row-title"><?= t('근무요일') ?></span>
                <label class="filter-any-toggle">
                  <input type="checkbox" class="week-any" <?= $has_week_selected ? '' : 'checked' ?> data-week-any>
                  <span class="toggle-indicator"></span>
                  <span class="toggle-text"><?= t('전체') ?></span>
                </label>
              </div>
              <!-- 평일·주말 빠른 선택 -->
              <div class="nvs-week-quick">
                <button type="button" data-days="월,화,수,목,금"><?= t('평일') ?></button>
                <button type="button" data-days="토,일"><?= t('주말') ?></button>
              </div>
              <div class="form-toggle-group option-table-group option-table-cols-week week-select">
                <?php
                if (!isset($week_list)) {
                  $week_list = [];
                }
                foreach ($week_list as $row) : ?>

                  <?php
                  $checkedWeek = in_array_return($row["cd_val"], $search_txt["week"], "check");
                  $isWeekChecked = !empty($checkedWeek);
                  ?>
                  <label class="form-toggle-btn2">
                    <input type="checkbox" name="week[]" value="<?= $row["cd_val"] ?>" <?= $checkedWeek ?> data-week-checkbox>
                    <span class="btn"><?= t($row["cd_val"]) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="form-row">
              <?php
              $has_sex_selected = false;
              if (!empty($search_txt["sex"])) {
                if (is_array($search_txt["sex"])) {
                  foreach ($search_txt["sex"] as $sx) {
                    if (trim($sx) !== "") {
                      $has_sex_selected = true;
                      break;
                    }
                  }
                } else if (trim($search_txt["sex"]) !== "") {
                  $has_sex_selected = true;
                }
              }
              ?>
              <div class="form-row-header">
                <span class="form-row-title"><?= t('성별') ?></span>
                <label class="filter-any-toggle">
                  <input type="checkbox" class="gender-any" <?= $has_sex_selected ? '' : 'checked' ?> data-gender-any>
                  <span class="toggle-indicator"></span>
                  <span class="toggle-text"><?= t('전체') ?></span>
                </label>
              </div>
              <div class="form-toggle-group option-table-group option-table-cols-2 sex-select">
                <?php $gender_options = ['남자', '여자']; ?>
                <?php foreach ($gender_options as $gender_label) : ?>
                  <?php
                  $genderChecked = in_array_return($gender_label, $search_txt["sex"], "check");
                  ?>
                  <label class="form-toggle-btn2">
                    <input type="checkbox" name="sex[]" value="<?= $gender_label ?>" <?= $genderChecked ?> data-gender-checkbox>
                    <span class="btn"><?= t($gender_label) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="form-row">
              <?php
              $has_nationality_selected = false;
              if (!empty($search_txt["nationality"])) {
                if (is_array($search_txt["nationality"])) {
                  foreach ($search_txt["nationality"] as $nat) {
                    if (trim($nat) !== "") {
                      $has_nationality_selected = true;
                      break;
                    }
                  }
                } else if (trim($search_txt["nationality"]) !== "") {
                  $has_nationality_selected = true;
                }
              }
              ?>
              <div class="form-row-header">
                <span class="form-row-title"><?= t('국적') ?></span>
                <label class="filter-any-toggle">
                  <input type="checkbox" class="nationality-any" <?= $has_nationality_selected ? '' : 'checked' ?> data-nationality-any>
                  <span class="toggle-indicator"></span>
                  <span class="toggle-text"><?= t('전체') ?></span>
                </label>
              </div>
              <div class="form-toggle-group option-table-group option-table-cols-2 nationality-select">
                <?php $nationality_options = ['내국인', '외국인']; ?>
                <?php foreach ($nationality_options as $nationality_label) : ?>
                  <?php
                  $nationalityChecked = in_array_return($nationality_label, $search_txt["nationality"], "check");
                  ?>
                  <label class="form-toggle-btn2">
                    <input type="checkbox" name="nationality[]" value="<?= $nationality_label ?>" <?= $nationalityChecked ?> data-nationality-checkbox>
                    <span class="btn"><?= t($nationality_label) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="form-row age-row">
              <div class="form-row-header">
                <span class="form-row-title"><?= t('나이') ?></span>
                <?php
                $has_age = !empty($search_txt["sage"]) || !empty($search_txt["eage"]);
                ?>
                <label class="filter-any-toggle">
                  <input type="checkbox" name="age_any" class="age-any" <?= $has_age ? "" : "checked" ?>>
                  <span class="toggle-indicator"></span>
                  <span class="toggle-text"><?= t('전체') ?></span>
                </label>
              </div>
              <div class="ags" id="ageSlider">
                <div class="ags-val" id="agsVal" data-lang-skip></div>
                <div class="ags-track" id="agsTrack">
                  <span class="ags-rail"></span><span class="ags-fill" id="agsFill"></span>
                  <button type="button" class="ags-th" id="agsA" aria-label="<?= t('최소 나이') ?>"></button>
                  <button type="button" class="ags-th" id="agsB" aria-label="<?= t('최대 나이') ?>"></button>
                </div>
                <div class="ags-ticks" id="agsTicks">
                  <?php foreach (['20', '30', '40', '50', '60', '70+'] as $i => $tk) : ?>
                    <button type="button" data-i="<?= $i ?>"><?= $tk ?></button>
                  <?php endforeach; ?>
                </div>
              </div>
              <input type="hidden" name="sage" id="sageInput" value="<?= $search_txt["sage"] ?>">
              <input type="hidden" name="eage" id="eageInput" value="<?= $search_txt["eage"] ?>">
            </div>

          </div>
        </div>

        <div class="panel-footer">
          <div class="sticky-bottom view-footer">
            <button id="btnReset" type="button" class="btn btn-reset"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12a8 8 0 1 0 2.4-5.7M4 4v4.5h4.5"/></svg><?= t('초기화') ?></button>
            <button id="btnSearch" type="button" class="btn btn-primary btn-search" data-lang-skip><?= t('검색하기') ?></button>
          </div>
        </div>
      </div>
    </div>
    <!-- 근무지역 선택 시트 -->
    <div class="nvs-dim" id="nvsDim"></div>
    <section class="nvs-sheet" id="nvsSheet" aria-label="<?= t('근무지역 선택') ?>">
      <div class="nvs-top">
        <div class="nvs-grab"></div>
        <h3><?= t('근무지역 선택') ?></h3>
        <button type="button" class="nvs-x" id="nvsClose" aria-label="<?= t('닫기') ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
      </div>
      <div class="nvs-find">
        <input type="search" id="nvsFind" placeholder="<?= t('지역명 검색 예) 정왕동, 남동구') ?>" autocomplete="off">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L20 20"/></svg>
      </div>
      <div class="nvs-cols">
        <div class="nvs-col" id="nvsCol1"><div class="nvs-col-h"><?= t('시·도') ?></div><div class="nvs-list" data-lang-skip></div></div>
        <div class="nvs-col" id="nvsCol2"><div class="nvs-col-h"><?= t('시·군·구') ?></div><div class="nvs-list" data-lang-skip></div></div>
        <div class="nvs-col" id="nvsCol3"><div class="nvs-col-h"><?= t('읍·면·동') ?></div><div class="nvs-list" data-lang-skip></div></div>
      </div>
      <div class="nvs-results" id="nvsResults" data-lang-skip></div>
      <div class="nvs-sel">
        <div class="nvs-sel-h"><span><?= t('선택한 지역') ?></span><span><b id="nvsCnt">0</b> / 3</span></div>
        <div class="nvs-chips" id="nvsChips" data-lang-skip></div>
      </div>
      <div class="nvs-foot">
        <button type="button" class="nvs-btn nvs-btn-reset" id="nvsReset"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12a8 8 0 1 0 2.4-5.7M4 4v4.5h4.5"/></svg><?= t('초기화') ?></button>
        <!-- 확인: 고른 지역은 이미 적용돼 있으므로 시트만 닫는다 -->
        <button type="button" class="nvs-btn nvs-btn-ok" id="nvsOk"><?= t('확인') ?></button>
      </div>
    </section>
  </div>
</div>

<script>
  var currentUserId = "<?= $this->user->isLogin() ? $this->user->getUserIdx() : '' ?>";

  // 상세검색 UI 초기화 함수 (저장된 상태가 없을 때 모든 항목 초기화)
  function resetAdvancedSearchUI() {
    // 업직종 초기화
    document.querySelectorAll('[data-category-checkbox]').forEach(function(input) {
      input.checked = false;
    });
    var categoryCounter = document.getElementById('category-selected-count');
    if (categoryCounter) categoryCounter.textContent = '0';

    // 근무형태/근무요일/급여형태/성별 초기화 (전역 함수 호출 - 체크박스 해제 후 "전체" 버튼 상태 자동 갱신)
    document.querySelectorAll('[data-work-checkbox]').forEach(function(inp) {
      inp.checked = false; // 찾아낸 체크박스들을 하나씩 꺼내서(forEach), 체크를 해제(checked = false)
    });
    updateWorkTypeState();

    document.querySelectorAll('[data-week-checkbox]').forEach(function(inp) {
      inp.checked = false;
    });
    updateWeekState();

    document.querySelectorAll('[data-price-checkbox]').forEach(function(inp) {
      inp.checked = false;
    });
    updatePriceState();

    document.querySelectorAll('[data-gender-checkbox]').forEach(function(inp) {
      inp.checked = false;
    });
    updateGenderState();

    document.querySelectorAll('[data-nationality-checkbox]').forEach(function(inp) {
      inp.checked = false;
    });
    updateNationalityState();

    // 나이 초기화
    setAgeRange(0, 5);

    // tab_list 초기화
    initCategory();
    initTabUi();
  }

  // 그룹의 모든 칸이 체크된 상태(= "전체")인지 확인: 이 경우 필터 탭을 표시하지 않음
  function isGroupAllChecked(inputSelector) {
    var $inputs = $(inputSelector);
    return $inputs.length > 0 && $inputs.filter(':checked').length === $inputs.length;
  }

  // 그룹(체크박스 name)의 항목을 전부 골랐는지 확인한다 ('전체' 상태와 같다)
  function isAllOptionChecked(name) {
    var $all = $("[name='" + name + "']");
    return $all.length > 0 && $all.filter(":checked").length === $all.length;
  }

  function initCategory() {
    var arr_category = "";
    var arr_work_type = "";
    var arr_price_type = "";
    var arr_week = "";
    var arr_sex = "";
    var arr_nationality = "";

    for (var icnt = 0; icnt < $("[name='category[]']:checked").length; icnt++) {
      if ($("[name='category[]']:checked").eq(icnt).val() != "") {
        if (arr_category == "") {
          arr_category = $("[name='category[]']:checked").eq(icnt).val();
        } else {
          arr_category += "^" + $("[name='category[]']:checked").eq(icnt).val();
        }
      }
    }

    for (var icnt = 0; icnt < $("[name='work_type[]']:checked").length; icnt++) {
      if ($("[name='work_type[]']:checked").eq(icnt).val() != "") {
        if (arr_work_type == "") {
          arr_work_type = $("[name='work_type[]']:checked").eq(icnt).val();
        } else {
          arr_work_type += "^" + $("[name='work_type[]']:checked").eq(icnt).val();
        }
      }
    }

    for (var icnt = 0; icnt < $("[name='price_type[]']:checked").length; icnt++) {
      if ($("[name='price_type[]']:checked").eq(icnt).val() != "") {
        if (arr_price_type == "") {
          arr_price_type = $("[name='price_type[]']:checked").eq(icnt).val();
        } else {
          arr_price_type += "^" + $("[name='price_type[]']:checked").eq(icnt).val();
        }
      }
    }

    for (var icnt = 0; icnt < $("[name='week[]']:checked").length; icnt++) {
      if ($("[name='week[]']:checked").eq(icnt).val() != "") {
        if (arr_week == "") {
          arr_week = $("[name='week[]']:checked").eq(icnt).val();
        } else {
          arr_week += "^" + $("[name='week[]']:checked").eq(icnt).val();
        }
      }
    }

    for (var icnt = 0; icnt < $("[name='sex[]']:checked").length; icnt++) {
      if ($("[name='sex[]']:checked").eq(icnt).val() != "") {
        if (arr_sex == "") {
          arr_sex = $("[name='sex[]']:checked").eq(icnt).val();
        } else {
          arr_sex += "^" + $("[name='sex[]']:checked").eq(icnt).val();
        }
      }
    }

    for (var icnt = 0; icnt < $("[name='nationality[]']:checked").length; icnt++) {
      if ($("[name='nationality[]']:checked").eq(icnt).val() != "") {
        if (arr_nationality == "") {
          arr_nationality = $("[name='nationality[]']:checked").eq(icnt).val();
        } else {
          arr_nationality += "^" + $("[name='nationality[]']:checked").eq(icnt).val();
        }
      }
    }

    // 항목을 전부 고른 그룹은 '전체'이므로 조건을 비운다
    // (전부 고른 값을 그대로 보내면 서버가 목록에 없는 값의 데이터를 빼버린다)
    search_array.category = isAllOptionChecked("category[]") ? "" : arr_category;
    search_array.work_type = isAllOptionChecked("work_type[]") ? "" : arr_work_type;
    search_array.week = isAllOptionChecked("week[]") ? "" : arr_week;
    search_array.price_type = isAllOptionChecked("price_type[]") ? "" : arr_price_type;
    search_array.sex = isAllOptionChecked("sex[]") ? "" : arr_sex;
    search_array.nationality = isAllOptionChecked("nationality[]") ? "" : arr_nationality;
    search_array.sage = $("[name='sage']").val();
    search_array.eage = $("[name='eage']").val();

    for (var icnt = 0; icnt < tab_list.length; icnt++) {
      tab_list[icnt].text = "";
      tab_list[icnt].active = "";
    }

    // 지역 정보 처리 (tab_list[0]) — recruit/index_search.php와 동일 패턴
    var regions = window.selectedRegions || (typeof selectedRegions !== 'undefined' ? selectedRegions : []);

    if (regions.length > 0) {
      tab_list[0].text = regions.join(", ");
      tab_list[0].active = "on";
    }

    if (search_array.category != "") {
      tab_list[1].text = search_array.category.replaceAll("^", ",");
      tab_list[1].active = "on";
    }

    if (search_array.work_type != "" && !isGroupAllChecked('[data-work-checkbox]')) {
      tab_list[2].text = search_array.work_type.replaceAll("^", ",");
      tab_list[2].active = "on";
    }

    if (search_array.week != "" && !isGroupAllChecked('[data-week-checkbox]')) {
      if (search_array.week == "일^월^화^수^목^금^토") {
        tab_list[3].text = "일~토";
      } else {
        tab_list[3].text = search_array.week.replaceAll("^", ",");
      }
      tab_list[3].active = "on";
    }

    if (search_array.price_type != "" && !isGroupAllChecked('[data-price-checkbox]')) {
      tab_list[4].text = search_array.price_type.replaceAll("^", ",");
      tab_list[4].active = "on";
    }

    if (search_array.sex != "" && !isGroupAllChecked('[data-gender-checkbox]')) {
      tab_list[5].text = search_array.sex.replaceAll("^", ",");
      tab_list[5].active = "on";
    }

    if (search_array.sage != "" || search_array.eage != "") {
      if (search_array.sage != "" && search_array.eage == "") {
        tab_list[6].text = search_array.sage + "세 ~";
        tab_list[6].active = "on";
      } else if (search_array.sage == "" && search_array.eage != "") {
        tab_list[6].text = " ~" + search_array.eage + "대";
        tab_list[6].active = "on";
      } else if (search_array.sage != "" && search_array.eage != "") {
        var sDae = Math.floor(search_array.sage / 10) * 10, eDae = Math.floor(search_array.eage / 10) * 10;
        tab_list[6].text = sDae === eDae ? sDae + "대" : sDae + "대 ~ " + eDae + "대";
        tab_list[6].active = "on";
      }
    }

    // 국적 (tab_list[7]): 고른 값(내국인·외국인)을 selRow 칩에 보여준다
    if (search_array.nationality) {
      tab_list[7].text = String(search_array.nationality).replaceAll("^", ",");
      tab_list[7].active = "on";
    }
  }

  // ========================================
  // 지역 선택 (근무지역) 관련 로직 — recruit/index_search.php와 동일 패턴 (resume 페이지 전용, pageType='resume'으로 격리됨)
  // ========================================

  // 전역 변수로 선언하여 hr_list.php에서도 접근 가능하도록 함 (recruit의 job_list.php와 동일한 규약)
  if (typeof selectedRegions === 'undefined') {
    window.selectedRegions = window.selectedRegions || [];
  }
  var selectedRegions = window.selectedRegions;
  var maxRegions = 3;

  // 지역 선택 개수 카운터 갱신 함수
  function updateRegionCounter() {
    var regions = window.selectedRegions || selectedRegions || [];
    var count = regions.length;
    $("#regionCounter").html('<b>' + count + '</b><span class="separator"> / </span><span class="max-count">' + maxRegions + '</span>');
    if (typeof window.nvsDrawRegionField === 'function') {
      window.nvsDrawRegionField();
    }
  }

  // 선택된 지역 표시(칩) 갱신 함수 — 전역 등록하여 main_visual.php/hr_list.php에서도 호출 가능
  function updateSelectedRegionsDisplay() {
    var container = $("#selectedRegionsContainer");
    container.empty();

    var regions = window.selectedRegions || selectedRegions || [];
    regions.forEach(function(region, index) {
      var regionItem = $('<div class="selected-region-item">' +
        '<span>' + region + '</span>' +
        '<button type="button" class="selected-region-remove" data-index="' + index + '">×</button>' +
        '</div>');
      container.append(regionItem);
    });

    updateRegionCounter();
  }
  window.updateSelectedRegionsDisplay = updateSelectedRegionsDisplay;

  // window.selectedRegions / search_addr를 기준으로 addrName, searchAreaStr,
  // addr_popup sessionStorage, (가능하면) .div2 .selbtn DOM까지 재동기화하는 함수
  // - 칩 삭제 직후, 그리고 #btnSearch 클릭 시 안전망으로 호출
  function syncAddrPopupRegionState(keepAddrNameText) {
    var regions = window.selectedRegions || [];
    var addrs = (typeof search_addr !== 'undefined' && Array.isArray(search_addr)) ? search_addr : [];

    // search_addr 배열 길이를 regions 배열 길이에 맞춤 (칩 삭제로 인덱스가 어긋난 경우 대비)
    if (addrs.length > regions.length) {
      addrs = addrs.slice(0, regions.length);
    }

    // addr 문자열의 공백 개수(+1)로 step(1~3) 유추 — addr_popup2025_new.php의 data-step 규칙과 동일
    // 지역 번호(no)는 기존 searchAreaStr에서 같은 주소의 값을 이어받음
    var prevArea = [];
    try {
      prevArea = JSON.parse(searchAreaStr || '[]') || [];
    } catch (e) {}
    var searchArea = addrs.map(function(addr) {
      var prev = $.grep(prevArea, function(area) { return area && area.addr === addr; })[0];
      return { addr: addr, step: prev && prev.step ? parseInt(prev.step, 10) : addr.trim().split(' ').length, no: prev && prev.no ? prev.no : '' };
    });

    addrName = regions.length > 0 ? regions.join(', ') : '지역을 선택해 주세요';
    search_addr = addrs;
    searchAreaStr = JSON.stringify(searchArea);

    // addr_popup의 sessionStorage 갱신 (팝업이 닫혀 있어도 다음에 열 때 정확한 상태로 복원되도록)
    var pageType = window.__addrPopupPageType || 'default';
    sessionStorage.setItem('selectedRegions_' + pageType, JSON.stringify(regions));
    sessionStorage.setItem('searchAreaStr_' + pageType, searchAreaStr);
    sessionStorage.setItem('addrName_' + pageType, addrName);

    // .addrName 표시 텍스트도 함께 갱신 (main_visual.php 상단 버튼)
    if (!keepAddrNameText) {
      $('.addrName').text(addrName).attr('data-selected', regions.length > 0 ? 'true' : 'false');
    }

    // .div2가 존재하면(팝업 DOM은 항상 렌더링되어 있음) 항상 완전히 재구성 — 인덱스 매칭 대신 전체 재생성으로
    // "팝업이 닫혀 있어 .div2 .selbtn을 못 찾는" 상황과 무관하게 항상 정확한 상태 보장
    var $div2 = $('.div2');
    if ($div2.length) {
      $div2.find('.selbtn').remove();
      $('li[data-step][data-addr]').removeClass('addr_on');

      searchArea.forEach(function(area, idx) {
        var $selbtn = $('<div>').addClass('selbtn')
          .attr('data-step', area.step)
          .attr('data-addr', area.addr)
          .attr('data-no', area.no || '')
          .text(regions[idx] || '')
          .append($('<div>').addClass('selbtnclose').text('x'));
        $div2.append($selbtn);
        $('li[data-step="' + area.step + '"][data-addr="' + area.addr + '"]').addClass('addr_on');
      });

      if (typeof updateSelectedCount === 'function') {
        updateSelectedCount();
      }
    }
  }
  window.syncAddrPopupRegionState = syncAddrPopupRegionState;

  // 지역 칩 삭제 버튼 클릭 (이벤트 위임) — UI에서만 임시 제거, 확정은 검색 버튼에서
  $(document).on('click', '.selected-region-remove', function() {
    var index = parseInt($(this).data('index'));
    window.selectedRegions.splice(index, 1); // 선택된 지역 배열에서 제거 window.selectedRegions = ["강남", "서초", "종로"] ->window.selectedRegions = ["서초", "종로"]
    // search_addr도 같은 index에서 제거해 지역명과 주소 배열이 어긋나지 않도록 함
    if (typeof search_addr !== 'undefined' && Array.isArray(search_addr) && index < search_addr.length) {
      search_addr.splice(index, 1);
    }
    selectedRegions = window.selectedRegions;
    updateSelectedRegionsDisplay(); // 화면에서만 칩 제거
  });

  // 지역 선택 버튼 클릭 시 changeArea 팝업 열기
  $("#regionSelectBtn").click(function() {
    if (typeof window.nvsOpenRegionSheet === 'function') {
      window.nvsOpenRegionSheet();
    }
  });

  // addr_popup2025_new.php에서 지역 선택 완료(적용하기) 시 호출되는 전역 함수
  window.onRegionSelectionComplete = function(regions) {
    window.selectedRegions = regions.slice(0, maxRegions);
    selectedRegions = window.selectedRegions;
    updateSelectedRegionsDisplay();

    initCategory();
    initTabUi();
  };

  document.addEventListener('DOMContentLoaded', function() {
    var CATEGORY_LIMIT = 3;
    var categoryInputs = document.querySelectorAll('[data-category-checkbox]');
    var counterEl = document.getElementById('category-selected-count');

    if (!categoryInputs.length || !counterEl) {
      return;
    }

    var getSelectedCount = function() {
      return Array.from(categoryInputs).filter(function(input) {
        return input.checked;
      }).length;
    };

    var updateCategoryState = function() {
      var selectedCount = 0;
      categoryInputs.forEach(function(input) {
        var cell = input.closest('label');
        if (input.checked) {
          selectedCount++;
          if (cell) {
            cell.classList.add('selected');
          }
        } else if (cell) {
          cell.classList.remove('selected');
        }
      });
      counterEl.textContent = selectedCount;
    };

    categoryInputs.forEach(function(input) {
      input.addEventListener('change', function() {
        if (this.checked) {
          var currentCount = getSelectedCount();
          if (currentCount > CATEGORY_LIMIT) {
            this.checked = false;
            updateCategoryState();
            return;
          }
        }
        updateCategoryState();
      });
    });

    updateCategoryState();
  });

  // 그룹별 상태 업데이트 함수 (전역) - loadSearchStateFromStorage 등 어디서도 호출 가능
  // 체크 그룹 공통 상태 갱신 (근무형태/근무요일/급여형태/성별/국적 공통)
  // - 칸의 selected는 checked와 1:1로 맞춤
  // - "전체"는 모든 칸이 체크됐을 때 체크됨
  // - emptyIsAll: 아무것도 체크 안 된 상태를 검색 기본값("전체")으로 볼지 여부 (true면 "전체" 체크 + 모든 칸 강조)
  function syncCheckGroup(anyBtn, inputs, cellSelector, emptyIsAll) {
    var hasSelection = Array.prototype.some.call(inputs, function(input) {
      return input.checked;
    });
    var showAll = emptyIsAll && !hasSelection; // 기본 "전체" 표시 상태
    anyBtn.checked = showAll || Array.prototype.every.call(inputs, function(input) {
      return input.checked;
    });
    inputs.forEach(function(input) {
      var cell = input.closest(cellSelector);
      if (cell) cell.classList.toggle('nvs-all-selected', anyBtn.checked);
    });
  }

  // 체크 그룹 이벤트 바인딩 + 초기 상태 적용
  function bindCheckGroup(anyBtnSelector, inputSelector, cellSelector) {
    var anyBtn = document.querySelector(anyBtnSelector);
    var inputs = document.querySelectorAll(inputSelector);
    if (!anyBtn || !inputs.length) return;

    inputs.forEach(function(input) {
      input.addEventListener('change', function() {
        // '전체' 상태에서 항목을 누르면 그 항목 하나만 고른 것으로 바꾼다
        // ('전체'일 때 항목들은 화면엔 꺼져 보이지만 실제로는 모두 체크돼 있을 수 있어, 그대로 두면 누른 항목만 빠지고 나머지가 선택된다)
        if (anyBtn.checked) {
          var clicked = this;
          inputs.forEach(function(other) {
            other.checked = (other === clicked);
          });
        }
        syncCheckGroup(anyBtn, inputs, cellSelector, true);
      });
    });
    anyBtn.addEventListener('change', function() {
      var checked = this.checked;
      inputs.forEach(function(input) {
        input.checked = checked;
      });
      syncCheckGroup(anyBtn, inputs, cellSelector, true);
    });
    syncCheckGroup(anyBtn, inputs, cellSelector, true);
  }

  function updateWorkTypeState() {
    var anyBtn = document.querySelector('[data-work-any]');
    var inputs = document.querySelectorAll('[data-work-checkbox]');
    if (!anyBtn || !inputs.length) return;
    syncCheckGroup(anyBtn, inputs, '.form-toggle-btn2', true);
  }

  // 근무요일 상태 갱신: 칸의 selected는 checked와 1:1로 맞추고, "전체"는 아무것도 선택 안 됐을 때만 체크
  function updateWeekState() {
    var anyBtn = document.querySelector('[data-week-any]');
    var inputs = document.querySelectorAll('[data-week-checkbox]');
    if (!anyBtn || !inputs.length) return;
    syncCheckGroup(anyBtn, inputs, '.form-toggle-btn2', true);
  }

  // 급여형태 상태 갱신: 칸의 selected는 checked와 1:1로 맞추고, "전체"는 아무것도 선택 안 됐을 때만 체크
  function updatePriceState() {
    var anyBtn = document.querySelector('[data-price-any]');
    var inputs = document.querySelectorAll('[data-price-checkbox]');
    if (!anyBtn || !inputs.length) return;
    syncCheckGroup(anyBtn, inputs, '.form-toggle-btn2', true);
  }

  // 성별 상태 갱신: 칸의 selected는 checked와 1:1로 맞추고, "전체"는 아무것도 선택 안 됐을 때만 체크
  function updateGenderState() {
    var anyBtn = document.querySelector('[data-gender-any]');
    var inputs = document.querySelectorAll('[data-gender-checkbox]');
    if (!anyBtn || !inputs.length) return;
    syncCheckGroup(anyBtn, inputs, '.form-toggle-btn2', true);
  }

  // 국적 상태 갱신: 칸의 selected는 checked와 1:1로 맞추고, "전체"는 아무것도 선택 안 됐을 때만 체크
  function updateNationalityState() {
    var anyBtn = document.querySelector('[data-nationality-any]');
    var inputs = document.querySelectorAll('[data-nationality-checkbox]');
    if (!anyBtn || !inputs.length) return;
    syncCheckGroup(anyBtn, inputs, '.form-toggle-btn2', true);
  }

  // 각 그룹 이벤트 바인딩 + 초기 상태 적용
  document.addEventListener('DOMContentLoaded', function() {
    bindCheckGroup('[data-work-any]', '[data-work-checkbox]', '.form-toggle-btn2');
    bindCheckGroup('[data-week-any]', '[data-week-checkbox]', '.form-toggle-btn2');

    bindCheckGroup('[data-price-any]', '[data-price-checkbox]', '.form-toggle-btn2');
    bindCheckGroup('[data-gender-any]', '[data-gender-checkbox]', '.form-toggle-btn2');
    bindCheckGroup('[data-nationality-any]', '[data-nationality-checkbox]', '.form-toggle-btn2');
  });

  var $ageAnyCheckbox = $('input[name="age_any"]');
  var $sageInput = $('#sageInput');
  var $eageInput = $('#eageInput');
  // 나이 문구: 전역에 두어 언어 전환 때 onSearchTextSynced 가 값을 바꿀 수 있게 한다
  var AGE_TXT = window.nvsAgeTxt = { any: '<?= t('나이 무관') ?>', dae: '<?= t('대') ?>' };
  // 언어 전환 때 나이 슬라이더 글자를 새 언어로 다시 그린다
  window.nvsRedrawAge = function() { paintAgeSlider(); };
  var ageA = 0, ageB = 5;

  function ageLabel(i) {
    return (20 + i * 10) + AGE_TXT.dae;
  }

  function paintAgeSlider() {
    var pa = ageA * 20, pb = ageB * 20;
    $('#agsA').css('left', pa + '%');
    $('#agsB').css('left', pb + '%');
    $('#agsFill').css({ left: pa + '%', width: (pb - pa) + '%' });
    var full = ageA === 0 && ageB === 5;
    $('#agsVal').html(full ? AGE_TXT.any : '<b>' + (ageA === ageB ? ageLabel(ageA) : ageLabel(ageA) + ' ~ ' + ageLabel(ageB)) + '</b>');
    $('#agsTicks button').each(function() {
      var i = +$(this).data('i');
      $(this).toggleClass('in', !full && i >= ageA && i <= ageB);
    });
  }

  function setAgeRange(a, b) {
    ageA = Math.min(a, b);
    ageB = Math.max(a, b);
    var full = ageA === 0 && ageB === 5;
    $sageInput.val(full ? '' : 20 + ageA * 10);
    $eageInput.val(full ? '' : 29 + ageB * 10);
    $ageAnyCheckbox.prop('checked', full);
    paintAgeSlider();
    if (window.nvsDrawSummary) window.nvsDrawSummary();
  }

  function updateAgeSelectionState() {
    if (!$ageAnyCheckbox.length) return;
    var s = parseInt($sageInput.val(), 10), e = parseInt($eageInput.val(), 10);
    ageA = isNaN(s) ? 0 : Math.max(0, Math.min(5, Math.round((s - 20) / 10)));
    ageB = isNaN(e) ? 5 : Math.max(0, Math.min(5, Math.floor((e - 20) / 10)));
    if (ageA > ageB) ageB = ageA;
    $ageAnyCheckbox.prop('checked', isNaN(s) && isNaN(e));
    paintAgeSlider();
  }

  updateAgeSelectionState();

  // 나이 슬라이더 드래그·눈금 선택
  (function() {
    var $track = $('#agsTrack'), drag = null;
    function idxAt(x) {
      var r = $track[0].getBoundingClientRect();
      return Math.max(0, Math.min(5, Math.round((x - r.left) / r.width * 5)));
    }
    $('#agsA, #agsB').on('pointerdown', function(ev) {
      drag = this.id === 'agsA' ? 'a' : 'b';
      $(this).addClass('drag');
      this.setPointerCapture(ev.originalEvent.pointerId);
      ev.preventDefault();
    }).on('pointermove', function(ev) {
      if (!drag) return;
      var i = idxAt(ev.originalEvent.clientX);
      if (drag === 'a') setAgeRange(Math.min(i, ageB), ageB);
      else setAgeRange(ageA, Math.max(i, ageA));
    }).on('pointerup pointercancel', function() {
      drag = null;
      $(this).removeClass('drag');
    });
    $track.on('pointerdown', function(ev) {
      if ($(ev.target).hasClass('ags-th')) return;
      var i = idxAt(ev.originalEvent.clientX);
      if (Math.abs(i - ageA) <= Math.abs(i - ageB) && i <= ageB) setAgeRange(i, ageB);
      else setAgeRange(ageA, i);
    });
    $('#agsTicks').on('click', 'button', function() {
      var i = +$(this).data('i');
      if (Math.abs(i - ageA) <= Math.abs(i - ageB) && i <= ageB) setAgeRange(i, ageB);
      else setAgeRange(ageA, i);
    });
  })();

  $ageAnyCheckbox.on('change', function() {
    if ($(this).is(':checked')) {
      setAgeRange(0, 5);
    } else if (ageA === 0 && ageB === 5) {
      $(this).prop('checked', true);
    }
  });

  document.addEventListener('DOMContentLoaded', function() {
    var resetBtn = document.getElementById('btnReset');
    if (!resetBtn) return;

    resetBtn.addEventListener('click', function() {
      // 백업 저장 (초기화 취소를 위해)
      window.backupSearchState = {
        selectedRegions: window.selectedRegions ? window.selectedRegions.slice() : [],
        search_addr: (typeof search_addr !== 'undefined' && Array.isArray(search_addr)) ? search_addr.slice() : [],
        category: Array.from(document.querySelectorAll('[data-category-checkbox]:checked')).map(function(el) { return el.value; }),
        work_type: Array.from(document.querySelectorAll('[data-work-checkbox]:checked')).map(function(el) { return el.value; }),
        week: Array.from(document.querySelectorAll('[data-week-checkbox]:checked')).map(function(el) { return el.value; }),
        price_type: Array.from(document.querySelectorAll('[data-price-checkbox]:checked')).map(function(el) { return el.value; }),
        sex: Array.from(document.querySelectorAll('[data-gender-checkbox]:checked')).map(function(el) { return el.value; }),
        nationality: Array.from(document.querySelectorAll('[data-nationality-checkbox]:checked')).map(function(el) { return el.value; }),
        sage: document.getElementById('sageInput') ? document.getElementById('sageInput').value : '',
        eage: document.getElementById('eageInput') ? document.getElementById('eageInput').value : '',
        keyword: (typeof window.kwGetShown === 'function') ? window.kwGetShown() : ''
      };

      // UI만 초기화 (localStorage 유지, 검색 실행 안 함, 패널 닫기 안 함)
      resetAdvancedSearchUI();

      // 검색어 초기화 (검색하기를 누르면 적용되어 검색어가 지워진다)
      if (typeof window.kwResetDraft === 'function') window.kwResetDraft();

      // 지역 초기화
      window.selectedRegions = [];
      selectedRegions = window.selectedRegions;
      if (typeof window.updateSelectedRegionsDisplay === 'function') {
        window.updateSelectedRegionsDisplay();
      }
      if (typeof updateRegionCounter === 'function') {
        updateRegionCounter();
      }
      if (typeof window.updateSelectedRegionsTags === 'function') {
        window.updateSelectedRegionsTags();
      }
    });
  });

  // 저장된 상세검색 조건을 로드해 UI에 반영
  function loadSearchStateFromStorage() {
    var storageKey = window.getAdvancedSearchStorageKey ? window.getAdvancedSearchStorageKey() : "jobListAdvancedSearch_resume_" + (currentUserId || "guest");
    var raw = sessionStorage.getItem(storageKey);
    if (!raw) return;

    try {
      var state = JSON.parse(raw);

      // 저장된 사용자 ID와 현재 사용자 ID가 다르면 무시 (보안)
      if (state.userId !== currentUserId) {
        return;
      }

      // 주소 정보 복원
      if (state.addrName) {
        addrName = state.addrName;
        $(".addrName").text(state.addrName).attr('data-selected', state.addrName !== '지역을 선택해 주세요' ? 'true' : 'false');
      }
      if (Array.isArray(state.search_addr)) {
        search_addr = state.search_addr.slice();
      }
      if (state.searchAreaStr) {
        searchAreaStr = state.searchAreaStr;
      }

      // selectedRegions 복원 — 저장된 state.selectedRegions을 우선 사용, 없으면 addrName에서 추출 (하위호환)
      var names = [];
      if (Array.isArray(state.selectedRegions) && state.selectedRegions.length > 0) {
        names = state.selectedRegions.slice();
      } else if (state.addrName && state.addrName !== '지역을 선택해 주세요') {
        names = state.addrName.split(',').map(function(name) {
          return name.trim();
        }).filter(function(name) {
          return name.length > 0;
        });
      }
      window.selectedRegions = names.slice(0, 3);
      selectedRegions = window.selectedRegions;
      updateSelectedRegionsDisplay();

      // 선택된 지역 태그 표시 (main_visual.php의 updateSelectedRegionsTags와 동일 로직)
      var addrBtn = document.querySelector('.addrName');
      var regionsList = document.getElementById('selected-regions-list');

      if (regionsList) {
        regionsList.innerHTML = '';

        // data-selected가 'true'이고 텍스트가 '지역을 선택해 주세요'가 아닐 때만 태그 생성
        if (addrBtn && addrBtn.getAttribute('data-selected') === 'true' &&
          addrBtn.textContent.trim() !== '지역을 선택해 주세요') {
          var regions = addrBtn.textContent.trim().split(',').map(function(r) {
            return r.trim();
          });

          regions.forEach(function(region, index) {
            if (region && region !== '지역을 선택해 주세요') {
              var tag = document.createElement('div');
              tag.className = 'region-tag';
              tag.innerHTML = region;

              // 지역 태그 클릭 시 팝업 열기
              tag.addEventListener('click', function(e) {
                e.stopPropagation();
                var changeAreaBtn = document.querySelector('a.js-toggle-panel[aria-controls="changeArea"]');
                if (changeAreaBtn) {
                  changeAreaBtn.click();
                }
              });

              regionsList.appendChild(tag);
            }
          });
        }
      }

      // 체크박스 상태 복원
      function applyCheckedValues(selector, values) {
        $(selector).each(function() {
          var isChecked = values.indexOf($(this).val()) !== -1;
          $(this).prop('checked', isChecked);
          var cell = $(this).closest('[class*="-cell"]');
          if (cell) {
            if (isChecked) {
              cell.addClass('selected');
            } else {
              cell.removeClass('selected');
            }
          }
        });
      }

      // 저장값이 비었으면 '전체'(모든 항목 선택)로 복원한다 (전부 고른 그룹은 빈 값으로 저장하기 때문)
      function applyGroupValues(selector, values) {
        if (!values || !values.length) {
          values = $(selector).map(function() { return $(this).val(); }).get();
        }
        applyCheckedValues(selector, values);
      }

      applyCheckedValues("[data-category-checkbox]", state.category || []);
      applyGroupValues("[data-work-checkbox]", state.work_type);
      applyGroupValues("[data-week-checkbox]", state.week);
      applyGroupValues("[data-price-checkbox]", state.price_type);
      applyGroupValues("[data-gender-checkbox]", state.sex);
      applyGroupValues("[data-nationality-checkbox]", state.nationality);

      // "전체" 버튼 상태 동기화 (전역 함수 호출)
      updateWorkTypeState();
      updateWeekState();
      updatePriceState();
      updateGenderState();
      updateNationalityState();

      // 나이 복원
      $("#sageInput").val(state.sage || "");
      $("#eageInput").val(state.eage || "");
      updateAgeSelectionState();

      // UI 상태 업데이트 함수들 호출 (있으면)
      if (document.querySelector('[data-category-checkbox]')) {
        var selectedCount = document.querySelectorAll('[data-category-checkbox]:checked').length;
        var counterEl = document.getElementById('category-selected-count');
        if (counterEl) counterEl.textContent = selectedCount;
      }

      // 초기 상태 설정
      initCategory();
      initTabUi();

      // 서버가 이미 이 검색조건으로 목록을 그린 페이지(인재목록 hr_list.php)는 다시 조회하지 않음
      if (window.SEARCH_STATE_APPLIED_BY_SERVER) {
        return;
      }

      // 검색 조건이 있으면 AJAX로 새로 로드 (초기 렌더링 데이터 사용 안 함)
      var hasSearchCondition = (state.search_addr && state.search_addr.length > 0) ||
                                 state.category.length > 0 ||
                                 state.work_type.length > 0 ||
                                 state.week.length > 0 ||
                                 state.price_type.length > 0 ||
                                 state.sex.length > 0 ||
                                 state.nationality.length > 0 ||
                                 state.sage ||
                                 state.eage;

      if (hasSearchCondition && typeof window.getBoardList === 'function') {
        window.searchStateLoaded = true; // 플래그 설정 (initLoadData에서 중복 호출 방지)
        // 검색 조건이 있으면 기존 초기 렌더링 데이터 제거 (깜빡임 방지)
        if (typeof jQuery !== 'undefined' && jQuery('#ajaxList').length) {
          jQuery('#ajaxList').empty();
        }
        setTimeout(function() {
          window.getBoardList('');
        }, 100);
      }
    } catch (e) {

    }
  }
  // 현재 검색 조건을 세션 스토리지에 저장 (main_visual.php에서 검색 버튼 클릭 시 호출)
  function saveSearchStateToStorage() {
    try {
      var categoryArray = search_array.category ? search_array.category.split("^").filter(function(cat) {
        return cat.trim() !== '';
      }) : [];
      var workTypeArray = search_array.work_type ? search_array.work_type.split("^").filter(function(wt) {
        return wt.trim() !== '';
      }) : [];
      var weekArray = search_array.week ? search_array.week.split("^").filter(function(w) {
        return w.trim() !== '';
      }) : [];
      var priceTypeArray = search_array.price_type ? search_array.price_type.split("^").filter(function(pt) {
        return pt.trim() !== '';
      }) : [];
      var sexArray = search_array.sex ? search_array.sex.split("^").filter(function(s) {
        return s.trim() !== '';
      }) : [];
      var nationalityArray = search_array.nationality ? search_array.nationality.split("^").filter(function(n) {
        return n.trim() !== '';
      }) : [];

      var state = {
        userId: currentUserId,
        addrName: (typeof addrName !== 'undefined') ? addrName : '',
        searchAreaStr: (typeof searchAreaStr !== 'undefined') ? searchAreaStr : '',
        search_addr: (typeof search_addr !== 'undefined' && Array.isArray(search_addr)) ? search_addr.slice() : [],
        selectedRegions: Array.isArray(window.selectedRegions) ? window.selectedRegions.slice() : [],
        category: categoryArray,
        work_type: workTypeArray,
        week: weekArray,
        price_type: priceTypeArray,
        sex: sexArray,
        nationality: nationalityArray,
        sage: search_array.sage || "",
        eage: search_array.eage || ""
      };

      var storageKey = window.getAdvancedSearchStorageKey ? window.getAdvancedSearchStorageKey() : "jobListAdvancedSearch_resume_" + (currentUserId || "guest");
      sessionStorage.setItem(storageKey, JSON.stringify(state));

      // 검색 주소를 쓰는 페이지(인재목록)는 주소도 갱신
      if (typeof window.onSearchStateSaved === 'function') {
        window.onSearchStateSaved(state);
      }
    } catch (e) {

    }
  }

  function initTabUi() {
    $("#tab_list").html("");
    // tab_list[0]은 지역(area) 정보이며 main_visual.php의 addrName/selected-regions-list에서 별도 표시되므로 1부터 순회
    for (var icnt = 1; icnt < tab_list.length; icnt++) {
      var $clone = $("#tpl_category").clone();
      var $content = $clone.html();
      $content = $content.replaceAll("{{active}}", tab_list[icnt].active);
      $content = $content.replaceAll("{{filter_key}}", tab_list[icnt].key || "");
      if (tab_list[icnt].active == "on") {
        $content = $content.replaceAll("{{category_name}}", tab_list[icnt].text);
      } else {
        $content = $content.replaceAll("{{category_name}}", tab_list[icnt].df);
      }
      $("#tab_list").append($content);
    }
  }

  // 전역 함수로 등록 (main_visual.php에서 접근 가능하도록)
  window.initCategory = initCategory;
  window.initTabUi = initTabUi;
  window.loadSearchStateFromStorage = loadSearchStateFromStorage;
  window.saveSearchStateToStorage = saveSearchStateToStorage;

  // 페이지 로드 완료 후 저장된 검색 조건 복원
  $(document).ready(function() {
    try {
      if (typeof loadSearchStateFromStorage === 'function') {
        loadSearchStateFromStorage();
      }
     
    } catch (e) {
      console.error('[index_search2025_new.php] 복원 중 오류:', e);
    }
  });

  $("[name='workingDay']").click(function() {
    $("[name='week[]']").prop("checked", $(this).is(":checked"));
  });

  // body 스타일 초기화 함수 (재사용) - iOS 웹뷰 대응 (개선 버전)
  function restoreBodyScroll() {
    forceRestoreBodyScroll();
  }

  // iOS 웹뷰 대응: 강제 스크롤 복원 함수 (개선 버전)
  // - removeProperty() 사용으로 더 확실한 스타일 제거
  // - 조건부 overflow 복원 (잠금 흔적이 있을 때만)
  // - 실제 스크롤 컨테이너에도 -webkit-overflow-scrolling 적용
  function forceRestoreBodyScroll() {
    const b = document.body;
    const h = document.documentElement;

    // 잠금 흔적이 없으면 조기 리턴 (선택적 - 주석 처리하면 항상 복원)
    // const hasLock = b && (b.classList.contains('no-scroll') || b.style.position === 'fixed');
    // if (!hasLock && (!b || b.style.overflow !== 'hidden')) return;

    // 인라인 스타일 제거 (removeProperty로 더 확실하게)
    const propsToRemove = ['position', 'top', 'left', 'right', 'overflow', 'width', 'height'];

    if (b) {
      propsToRemove.forEach(p => {
        if (b.style.getPropertyValue(p)) {
          b.style.removeProperty(p);
        }
      });
      b.classList.remove('no-scroll');
      // 다른 패널이 열려있으면 panel-open 유지
      var hasOtherOpenPanel = document.querySelector('.layer-panel.on') !== null; // 다른 패널이 열려있는지 체크
      if (!hasOtherOpenPanel) { // 다른 패널이 없으면 panel-open 제거
        b.classList.remove('panel-open');
      }
    }

    if (h) {
      propsToRemove.forEach(p => {
        if (h.style.getPropertyValue(p)) {
          h.style.removeProperty(p);
        }
      });
    }

    // 조건부 overflow 복원 (잠금 흔적이 있거나 기본이 hidden인 경우만)
    const shouldForceOverflow = (b && (b.classList.contains('no-scroll') ||
        b.style.position === 'fixed' ||
        getComputedStyle(b).overflow === 'hidden')) ||
      (h && getComputedStyle(h).overflow === 'hidden');

    if (shouldForceOverflow) {
      $("body").css({
        "overflow": "auto",
        "overflow-y": "auto",
        "-webkit-overflow-scrolling": "touch"
      }).removeClass('no-scroll');

      $("html").css({
        "overflow": "auto",
        "overflow-y": "auto"
      });
    }

    // 실제 스크롤 컨테이너에도 iOS 관성 스크롤 적용
    const scrollContainers = ['.page-recruit', '.page-content', '#app'];
    scrollContainers.forEach(selector => {
      const $container = $(selector);
      if ($container.length && $container.css('overflow') !== 'hidden') {
        $container.css('-webkit-overflow-scrolling', 'touch');
      }
    });
  }

  // panel 열릴 때 검색 상태 복원
  $(document).on('click', '.btn-option', function(e) {
    setTimeout(function() {
      var storageKey = window.getAdvancedSearchStorageKey ? window.getAdvancedSearchStorageKey() : "jobListAdvancedSearch_resume_" + (currentUserId || "guest");
      var hasSavedState = sessionStorage.getItem(storageKey);
      if (hasSavedState) {
        // 저장된 검색 상태가 있으면 localStorage 기준으로 복원
        loadSearchStateFromStorage();
      } else {
        // 저장된 상태 없으면 search_array 기준으로 복원
        restoreCheckboxStateFromSearch();
      }
    }, 100);
  });

  function restoreCheckboxStateFromSearch() {
    // search_array 기반으로 체크박스 복원

    // 업직종 복원
    if (search_array.category && search_array.category.trim() !== '') {
      var categories = search_array.category.split('^').filter(function(cat) {
        return cat.trim() !== '';
      });

      $('[data-category-checkbox]').each(function() {
        var $checkbox = $(this);
        var isChecked = categories.indexOf($checkbox.val()) !== -1;
        $checkbox.prop('checked', isChecked);
        var $label = $checkbox.closest('label');
        if (isChecked) {
          $label.addClass('selected');
        } else {
          $label.removeClass('selected');
        }
      });

      // 카운터 업데이트
      var counterEl = document.getElementById('category-selected-count');
      if (counterEl) {
        counterEl.textContent = categories.length;
      }
    }

    // 근무형태 체크박스 복원
    var workTypes = search_array.work_type ? search_array.work_type.split('^').filter(function(v) {
      return v.trim() !== '';
    }) : [];
    $('[data-work-checkbox]').each(function() {
      $(this).prop('checked', workTypes.indexOf($(this).val()) !== -1);
    });
    updateWorkTypeState();

    // 근무요일 체크박스 복원
    var weeks = search_array.week ? search_array.week.split('^').filter(function(v) {
      return v.trim() !== '';
    }) : [];
    $('[data-week-checkbox]').each(function() {
      $(this).prop('checked', weeks.indexOf($(this).val()) !== -1);
    });
    updateWeekState();

    // 급여형태 체크박스 복원
    var prices = search_array.price_type ? search_array.price_type.split('^').filter(function(v) {
      return v.trim() !== '';
    }) : [];
    $('[data-price-checkbox]').each(function() {
      $(this).prop('checked', prices.indexOf($(this).val()) !== -1);
    });
    updatePriceState();

    // 성별 체크박스 복원
    var sexes = search_array.sex ? search_array.sex.split('^').filter(function(v) {
      return v.trim() !== '';
    }) : [];
    $('[data-gender-checkbox]').each(function() {
      $(this).prop('checked', sexes.indexOf($(this).val()) !== -1);
    });
    updateGenderState();

    // 국적 체크박스 복원
    var nationalities = search_array.nationality ? search_array.nationality.split('^').filter(function(v) {
      return v.trim() !== '';
    }) : [];
    $('[data-nationality-checkbox]').each(function() {
      $(this).prop('checked', nationalities.indexOf($(this).val()) !== -1);
    });
    updateNationalityState();

    // 나이 복원
    $('#sageInput').val(search_array.sage || '');
    $('#eageInput').val(search_array.eage || '');
    updateAgeSelectionState();

    // 지역 UI 복원 (window.selectedRegions는 hr_list.php의 sessionStorage 복원 로직에서 이미 최신 상태)
    selectedRegions = window.selectedRegions || [];
    if (typeof updateSelectedRegionsDisplay === 'function') {
      updateSelectedRegionsDisplay();
    }
  }

  // 우측 상단 X버튼: 검색 조건 복원 없이 패널만 닫음 (closePanel 공통 처리 사용)
  $("#btnAdvancedSearchClose").on("click", function() {
    // 기존 닫기 버튼과 같은 처리(백업 복원 후 닫기)를 실행
    $("#advancedSearch .btn-close-panel").trigger("click");
  });

  $(".btn-close-panel").click(function() {
    if (window.backupSearchState) {
      // 백업 복원 (초기화 취소)
      window.selectedRegions = window.backupSearchState.selectedRegions.slice();
      selectedRegions = window.selectedRegions;
      // 지역명과 같은 시점의 주소 배열로 되돌려 정합성 유지
      if (Array.isArray(window.backupSearchState.search_addr)) {
        search_addr = window.backupSearchState.search_addr.slice();
      }
      updateSelectedRegionsDisplay();

      // 체크박스 복원 헬퍼
      var restoreCheckboxes = function(selector, values) {
        document.querySelectorAll(selector).forEach(function(input) {
          input.checked = values.indexOf(input.value) !== -1;
        });
      };
      restoreCheckboxes('[data-category-checkbox]', window.backupSearchState.category || []);
      restoreCheckboxes('[data-work-checkbox]', window.backupSearchState.work_type || []);
      restoreCheckboxes('[data-week-checkbox]', window.backupSearchState.week || []);
      restoreCheckboxes('[data-price-checkbox]', window.backupSearchState.price_type || []);
      restoreCheckboxes('[data-gender-checkbox]', window.backupSearchState.sex || []);
      restoreCheckboxes('[data-nationality-checkbox]', window.backupSearchState.nationality || []);

      // 나이 복원
      document.getElementById('sageInput').value = window.backupSearchState.sage || '';
      document.getElementById('eageInput').value = window.backupSearchState.eage || '';
      updateAgeSelectionState();
      // 검색어 복원 (초기화 전 임시 검색어)
      if (typeof window.kwRestoreDraft === 'function') window.kwRestoreDraft(window.backupSearchState.keyword);

      // UI 상태 갱신 (resume 버전 함수명 사용)
      updateWorkTypeState();
      updateWeekState();
      updatePriceState();
      updateGenderState();
      updateNationalityState();

      // 카테고리 카운터 갱신
      var counterEl = document.getElementById('category-selected-count');
      if (counterEl) {
        counterEl.textContent = document.querySelectorAll('[data-category-checkbox]:checked').length;
      }

      // tab_list 갱신
      initCategory();
      initTabUi();

      // 지역 UI 갱신
      if (typeof window.updateSelectedRegionsDisplay === 'function') {
        window.updateSelectedRegionsDisplay();
      }
      if (typeof window.updateSelectedRegionsTags === 'function') {
        window.updateSelectedRegionsTags();
      }

      // 백업 초기화
      window.backupSearchState = null;
    } else {
      // 백업이 없으면 검색하기 없이 닫은 것이다: 패널 안에서만 한 검색어 지우기·임시 검색어는 되돌리고 적용된 검색어를 다시 보인다
      if (typeof window.kwRestoreDraft === 'function') window.kwRestoreDraft(null);
      // 기존 로직: localStorage에서 복원 (백업이 없을 때만)
      var storageKey = window.getAdvancedSearchStorageKey ? window.getAdvancedSearchStorageKey() : "jobListAdvancedSearch_resume_" + (currentUserId || "guest");
      var hasSavedState = sessionStorage.getItem(storageKey);

      if (hasSavedState) {
        // 저장된 검색 상태가 있으면 UI를 저장된 상태로 복원
        loadSearchStateFromStorage();
      } else {
        // 저장된 상태가 없으면 UI 초기화 (모든 임시 선택사항 제거)
        resetAdvancedSearchUI();
      }
    }

    var $panel = $("#advancedSearch")[0];
    $("#advancedSearch").removeClass("on");

    // closePanel 함수 호출 (main.js의 함수 활용)
    if (typeof window.closePanel === 'function' && $panel) {
      window.closePanel($panel);
    }

    // body 스타일 복구
    setTimeout(function() {
      restoreBodyScroll();
    }, 50);
    setTimeout(function() {
      restoreBodyScroll();
    }, 200);
  });

  $("[name='sage']").change(function() {
    if ($("[name='sage']").val() != "" && $("[name='eage']").val() != "") {
      if ($("[name='sage']").val() > $("[name='eage']").val()) {
        $("[name='eage']").val($("[name='sage']").val());
      }
    }
  });

  $("[name='eage']").change(function() {
    if ($("[name='sage']").val() != "" && $("[name='eage']").val() != "") {
      if ($("[name='eage']").val() < $("[name='sage']").val()) {
        $("[name='sage']").val($("[name='eage']").val());
      }
    }
  });

  // 검색 태그에서 고른 검색어: 임시값(advKwDraft)으로 보관했다가 검색하기를 눌러야 조건에 반영된다
  var advKwDraft = null; // null이면 임시값 없음 (현재 적용된 검색어를 표시)
  function getShownKeyword() {
    if (advKwDraft !== null) return advKwDraft;
    return (typeof search_array !== 'undefined' && search_array.text) ? search_array.text : '';
  }
  function updateKwTag() {
    var $tag = $('#kwSearchTag');
    if (!$tag.length) return;
    var kw = getShownKeyword();
    $('#kwTagText').text(kw || $('#kwTagEmpty').text());
    $tag.attr('data-filled', kw ? 'true' : 'false');
  }
  // 검색 팝업에서 검색어를 골랐을 때 (팝업이 이 함수를 부른다)
  window.kwFillCondition = function(kw) {
    advKwDraft = String(kw || '').trim();
    updateKwTag();
  };
  // 목록 쪽에서 검색어가 바뀌었을 때 임시값을 버린다 (hr_list.php 의 applyJobKeyword 등이 부른다)
  window.kwClearDraft = function() {
    advKwDraft = null;
    updateKwTag();
  };
  window.updateKwTag = updateKwTag;
  window.kwGetShown = getShownKeyword;
  // 초기화: 임시 검색어를 빈 값으로 둔다 (검색하기를 누르면 적용되어 검색어가 지워진다)
  window.kwResetDraft = function() {
    advKwDraft = '';
    updateKwTag();
  };
  // 초기화 취소(X)로 복원: 백업해 둔 검색어를 임시값으로 되돌린다
  window.kwRestoreDraft = function(kw) {
    advKwDraft = (kw === undefined || kw === null) ? null : String(kw);
    updateKwTag();
  };
  updateKwTag();

  // 검색어 지우기 (X): 패널 안의 임시 검색어만 비운다. 목록은 "검색하기"를 눌러야 반영된다 (패널 조건과 같은 흐름)
  $("#kwSearchClear").on("click", function(e) {
    e.preventDefault();
    if (typeof window.kwResetDraft === "function") window.kwResetDraft();
  });

  $("#btnSearch").click(function() {
    // 검색 태그에서 고른 검색어를 검색 조건에 반영한다 (이 검색 실행에서 함께 조회된다)
    if (advKwDraft !== null) {
      // 검색하기로 실행되는 상세검색 검색어는 인기 검색어 집계에 넣는다 (빈 값은 제외)
      if (advKwDraft.trim() !== '' && typeof window.kwLogPopularKeyword === 'function') window.kwLogPopularKeyword(advKwDraft.trim());
      if (typeof window.setJobKeywordQuiet === 'function') window.setJobKeywordQuiet(advKwDraft);
      advKwDraft = null;
    }
    updateKwTag();

    // 백업 삭제 (초기화 확정)
    window.backupSearchState = null;

    list_page = 1;

    // 팝업을 닫기 전에 먼저 검색 조건을 읽어야 함 (closePanel이 체크박스를 초기화함)
    // initCategory()는 체크박스 상태를 읽어서 search_array를 설정하므로 팝업 닫기 전에 호출
    initCategory();
    initTabUi();

    // 안전망: search_addr/addr_popup sessionStorage가 최신 window.selectedRegions와
    // 어긋나 있을 수 있으므로(팝업을 안 열고 칩만 삭제한 경우 등) 검색 직전 재동기화
    if (typeof syncAddrPopupRegionState === 'function') {
      syncAddrPopupRegionState();
    }

    // 지역 UI 업데이트 (main_visual.php의 상단 지역 태그와 동기화)
    if (typeof window.updateSelectedRegionsTags === 'function') {
      window.updateSelectedRegionsTags();
    }

    // 검색 조건 저장
    saveSearchStateToStorage();

    // 검색 실행 (팝업 닫기 전에 먼저 실행 - closePanel이 체크박스를 초기화함)
    getBoardList("Y");

    // 팝업 닫기 (검색 실행 후에 닫기)
    // closePanel을 호출하지 않고 수동으로 처리 (closePanel이 체크박스를 초기화함)
    var $panel = $("#advancedSearch")[0];
    if ($panel) {
      $panel.classList.remove('on');
      document.body.style.overflow = '';
      $panel.scrollTo(0, 0);
    }

    // body 스타일 즉시 초기화
    restoreBodyScroll();

    // 여러 시점에서 body 스타일 확인 및 복구
    setTimeout(restoreBodyScroll, 50);
    setTimeout(restoreBodyScroll, 100);
    setTimeout(restoreBodyScroll, 200);
    setTimeout(restoreBodyScroll, 500);

    // 검색 완료 후에도 확인
    setTimeout(restoreBodyScroll, 1000);
  });


</script>
<script>
  // 근무지역 선택 시트 (옛 지역 팝업과 같은 지역 상태를 쓴다)
  (function() {
    // 문구는 #nvsTxtData (패널 안 JSON) 에서 읽는다. 언어 전환 시 같은 자리의 값이 바뀌므로 다시 읽으면 된다
    var TXT = JSON.parse(document.getElementById('nvsTxtData').textContent);
    var SHORT = {
      "서울특별시": "서울", "부산광역시": "부산", "대구광역시": "대구", "인천광역시": "인천", "대전광역시": "대전",
      "울산광역시": "울산", "세종특별자치시": "세종", "경기도": "경기", "강원특별자치도": "강원", "충청북도": "충북",
      "충청남도": "충남", "전북특별자치도": "전북", "전라남도": "전남광주통합특별시", "전남광주통합특별시": "전남광주통합특별시",
      "경상북도": "경북", "경상남도": "경남", "제주특별자치도": "제주"
    };
    var ORDER = ["서울특별시", "경기도", "인천광역시", "강원특별자치도", "대전광역시", "세종특별자치시", "충청남도", "충청북도", "부산광역시", "울산광역시", "경상남도", "경상북도", "대구광역시", "전남광주통합특별시", "전라남도", "광주광역시", "전북특별자치도", "제주특별자치도"];
    var ICON_X = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M7 7l10 10M17 7L7 17"/></svg>';
    var ICON_PLUS = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>';
    var ICON_PIN = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>';
    var ICON_NEXT = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>';

    // 언어 전환 뒤 불린다 (m_lang_switch.js): 새 문구를 다시 읽고, JS가 그린 칸(지역·나이·검색 버튼·지역 시트)을 새 언어로 다시 그린다
    window.onSearchTextSynced = function() {
      var el = document.getElementById('nvsTxtData');
      if (el) {
        try {
          var fresh = JSON.parse(el.textContent);
          Object.keys(fresh).forEach(function(k) { TXT[k] = fresh[k]; });
        } catch (e) {}
      }
      if (window.nvsAgeTxt) {
        window.nvsAgeTxt.any = TXT.ageAny;
        window.nvsAgeTxt.dae = TXT.dae;
      }
      if (typeof window.nvsRedrawAge === 'function') window.nvsRedrawAge();
      if (typeof window.nvsDrawRegionField === 'function') window.nvsDrawRegionField();
      if (typeof window.nvsDrawSummary === 'function') window.nvsDrawSummary();
      drawSheet();
    };

    var $panel = $('#advancedSearch');
    var $sheet = $('#nvsSheet');
    var T = [];
    var openKey = ''; // 시트를 열었을 때 고른 지역 (닫을 때 바뀌었는지 비교)
    var NVS_CLOSE_MS = 320; // 시트가 닫히는 시간 (nv_search.css 의 .nvs-sheet transition 과 같은 값)
    var sidoRows = null;
    var guRows = {};
    var dongRows = {};
    var cur1 = '';
    var cur2 = '';
    var findTimer = null;
    var findSeq = 0;
    var lastFind = { q: '', rows: [] };

    function shortSido(s) {
      return SHORT[s] || s;
    }

    function esc(s) {
      return $('<i></i>').text(s).html();
    }

    function mark(text, q) {
      var i = q ? text.indexOf(q) : -1;
      if (i < 0) return esc(text);
      return esc(text.slice(0, i)) + '<b>' + esc(q) + '</b>' + esc(text.slice(i + q.length));
    }

    function notify(msg) {
      if (typeof toastShow === 'function' && typeof ToasterBox === 'function') {
        toastShow(msg);
      } else if (typeof commonAlert === 'function') {
        commonAlert(msg, function() {});
      } else {
        alert(msg);
      }
    }

    function loc(params, done) {
      $.ajax({
        url: params.search_keyword ? '/common_proc/get_location_search' : '/common_proc/get_location_data',
        type: 'post',
        data: params,
        dataType: 'json',
        success: function(r) {
          done(r && r.code == '00' && $.isArray(r.data) ? r.data : []);
        },
        error: function() {
          done([]);
        }
      });
    }

    // 지금 고른 지역(selectedRegions·search_addr·searchAreaStr)을 시트용 목록으로
    function readState() {
      var regions = window.selectedRegions || [];
      var addrs = (typeof search_addr !== 'undefined' && $.isArray(search_addr)) ? search_addr : [];
      var areas = [];
      try {
        areas = JSON.parse(searchAreaStr || '[]') || [];
      } catch (e) {}
      var out = [];
      $.each(regions, function(i, name) {
        var addr = addrs[i] || (areas[i] && areas[i].addr) || '';
        if (!addr) return;
        var area = $.grep(areas, function(a) {
          return a && a.addr === addr;
        })[0] || {};
        out.push({ addr: addr, step: parseInt(area.step, 10) || $.trim(addr).split(' ').length, no: area.no || '', label: name });
      });
      return out.slice(0, maxRegions);
    }

    function hasPick(addr) {
      for (var i = 0; i < T.length; i++) {
        if (T[i].addr === addr) return true;
      }
      return false;
    }

    function related(a, b) {
      return a.indexOf(b + ' ') === 0 || b.indexOf(a + ' ') === 0;
    }

    // 고르기/빼기: 위·아래 단계가 겹치면 바꿔 끼우고, 3곳이 넘으면 막는다
    function togglePick(r) {
      if (hasPick(r.addr)) {
        T = $.grep(T, function(x) {
          return x.addr !== r.addr;
        });
      } else {
        var rest = $.grep(T, function(x) {
          return !related(x.addr, r.addr);
        });
        if (rest.length >= maxRegions) {
          notify(TXT.max);
          return;
        }
        rest.push(r);
        T = rest;
      }
      commitPicks();
      drawSheet();
    }

    function row(text, cls, onClick) {
      var $b = $('<button type="button" class="nvs-row"></button>').addClass(cls || '').text(text);
      $b.on('click', onClick);
      return $b;
    }

    function note(text) {
      return $('<p class="nvs-note"></p>').text(text);
    }

    function drawCols() {
      var $c1 = $('#nvsCol1 .nvs-list').empty();
      var $c2 = $('#nvsCol2 .nvs-list').empty();
      var $c3 = $('#nvsCol3 .nvs-list').empty();

      $.each(sidoRows || [], function(i, s) {
        $c1.append(row(s.sido_name === '전남광주통합특별시' ? '전남광주' : shortSido(s.sido_name), s.sido_name === cur1 ? 'on' : '', function() {
          cur1 = s.sido_name;
          cur2 = '';
          drawSheet();
          $('#nvsCol2').scrollTop(0);
        }));
      });
      if (!cur1) return;

      var sido = $.grep(sidoRows || [], function(s) {
        return s.sido_name === cur1;
      })[0] || {};
      var sidoAll = { addr: cur1, step: 1, no: sido.no || '', label: shortSido(cur1) + ' 전체' };
      $c2.append(row(shortSido(cur1) + ' ' + TXT.all, 'all' + (hasPick(cur1) ? ' pick' : ''), function() {
        togglePick(sidoAll);
      }));
      if (guRows[cur1] === undefined) {
        loadGu(cur1);
        return;
      }
      $.each(guRows[cur1] || [], function(i, g) {
        var addr = cur1 + ' ' + g.gugun_name;
        $c2.append(row(g.gugun_name, (g.gugun_name === cur2 ? 'on' : '') + (hasPick(addr) ? ' pick' : ''), function() {
          cur2 = g.gugun_name;
          drawSheet();
          $('#nvsCol3').scrollTop(0);
        }));
      });

      if (!cur2) {
        $c3.append(note(TXT.pickGu));
        return;
      }
      var gu = $.grep(guRows[cur1] || [], function(g) {
        return g.gugun_name === cur2;
      })[0] || {};
      var guAddr = cur1 + ' ' + cur2;
      var guAll = { addr: guAddr, step: 2, no: gu.no || '', label: cur2 + ' 전체' };
      $c3.append(row(cur2 + ' ' + TXT.all, 'all' + (hasPick(guAddr) ? ' pick' : ''), function() {
        togglePick(guAll);
      }));
      if (dongRows[guAddr] === undefined) {
        loadDong(cur1, cur2);
        return;
      }
      $.each(dongRows[guAddr] || [], function(i, d) {
        var r = { addr: guAddr + ' ' + d.b_dong_name, step: 3, no: d.no || '', label: d.b_dong_name };
        $c3.append(row(d.b_dong_name, hasPick(r.addr) ? 'pick' : '', function() {
          togglePick(r);
        }));
      });
    }

    function loadSido() {
      if (sidoRows) {
        drawSheet();
        return;
      }
      loc({ step: 1 }, function(rows) {
        rows = $.grep(rows, function(r) {
          return r && r.sido_name;
        });
        rows.sort(function(a, b) {
          var x = ORDER.indexOf(a.sido_name), y = ORDER.indexOf(b.sido_name);
          return (x < 0 ? 99 : x) - (y < 0 ? 99 : y);
        });
        sidoRows = rows;
        if (!cur1 || !$.grep(rows, function(r) { return r.sido_name === cur1; }).length) {
          cur1 = rows.length ? rows[0].sido_name : '';
          cur2 = '';
        }
        drawSheet();
        scrollToOn();
      });
    }

    function loadGu(sido) {
      guRows[sido] = null;
      loc({ step: 2, sido_name: sido }, function(rows) {
        guRows[sido] = $.grep(rows, function(r) {
          return r && $.trim(r.gugun_name || '') !== '';
        });
        drawSheet();
        scrollToOn();
      });
    }

    function loadDong(sido, gugun) {
      var key = sido + ' ' + gugun;
      dongRows[key] = null;
      loc({ step: 3, sido_name: sido, gugun_name: gugun }, function(rows) {
        dongRows[key] = $.grep(rows, function(r) {
          return r && $.trim(r.b_dong_name || '') !== '';
        });
        drawSheet();
      });
    }

    // 열 때 고른 시·도, 시·군·구가 보이게
    function scrollToOn() {
      $('#nvsCol1, #nvsCol2').each(function() {
        var on = $(this).find('.nvs-row.on')[0];
        if (on && on.offsetTop > this.clientHeight - 60) {
          this.scrollTop = on.offsetTop - 60;
        }
      });
    }

    function drawResults() {
      var $box = $('#nvsResults').empty();
      var q = lastFind.q;
      if (q.length < 2) return;
      var count = 0;
      $.each(lastFind.rows.slice(0, 60), function(i, it) {
        var addr = $.trim(it.search_b_dong || '');
        if (!addr) return;
        var parts = addr.split(' ');
        var step = parseInt(it.step, 10) || parts.length;
        var label = step === 1 ? shortSido(parts[0]) + ' 전체' : (step === 2 ? parts.slice(1).join(' ') + ' 전체' : parts[parts.length - 1]);
        var shown = shortSido(parts[0]) + (parts.length > 1 ? ' ' + parts.slice(1).join(' ') : '') + (step < 3 ? ' ' + TXT.all : '');
        var r = { addr: addr, step: step, no: (it.alt == 1 ? 's' : '') + (it.no || ''), label: label };
        var $b = $('<button type="button" class="nvs-row"></button>').toggleClass('pick', hasPick(addr)).append($('<span></span>').html(mark(shown, q)));
        $b.on('click', function() {
          togglePick(r);
        });
        $box.append($b);
        count++;
      });
      if (!count) $box.append(note(TXT.none));
    }

    function drawChips() {
      var $c = $('#nvsChips');
      var x = $c.scrollLeft();
      $c.empty();
      if (!T.length) $c.append($('<span class="nvs-empty"></span>').text(TXT.empty));
      $.each(T, function(i, r) {
        var $chip = $('<button type="button" class="nvs-chip"></button>').text(r.label).append(ICON_X);
        $chip.on('click', function() {
          togglePick(r);
        });
        $c.append($chip);
      });
      $c.scrollLeft(x);
    }

    function drawSheet() {
      drawCols();
      drawChips();
      $('#nvsCnt').text(T.length);
      if ($sheet.hasClass('searching')) drawResults();
    }

    function openSheet() {
      T = readState();
      openKey = pickKey();
      var last = T[T.length - 1];
      if (last) {
        var p = last.addr.split(' ');
        cur1 = p[0];
        cur2 = last.step === 1 ? '' : (last.step === 2 ? p.slice(1).join(' ') : p.slice(1, -1).join(' '));
      }
      $('#nvsFind').val('');
      lastFind = { q: '', rows: [] };
      $sheet.removeClass('searching');
      $('#nvsResults').empty();
      $panel.addClass('nvs-open');
      loadSido();
      setTimeout(scrollToOn, 0);
    }

    // 시트를 닫는다. 열려 있는 동안 지역이 바뀌었으면 닫을 때 한 번만 목록에 반영한다
    function closeSheet() {
      var wasOpen = $panel.hasClass('nvs-open');
      $panel.removeClass('nvs-open');
      $('#nvsFind').blur();
      if (wasOpen && pickKey() !== openKey) {
        openKey = pickKey();
        // 목록 갱신은 닫히는 움직임이 끝난 뒤에 한다 (같이 하면 화면이 끊겨 보인다)
        setTimeout(applyPicksToList, NVS_CLOSE_MS);
      }
    }

    // 지금 고른 지역의 주소를 이어 붙인 값 (시트를 연 뒤 바뀌었는지 비교용)
    function pickKey() {
      return $.map(T, function(r) {
        return r.addr;
      }).join('|');
    }

    // 고른 지역(T)을 지역 상태 변수로 옮긴다
    function picksToState() {
      var regions = [];
      var addrs = [];
      var areas = [];
      $.each(T, function(i, r) {
        regions.push(r.label);
        addrs.push(r.addr);
        areas.push({ addr: r.addr, step: r.step, no: r.no || '' });
      });
      window.selectedRegions = regions;
      selectedRegions = window.selectedRegions;
      search_addr = addrs;
      searchAreaStr = JSON.stringify(areas);
      syncAddrPopupRegionState(true);
      return { regions: regions, areas: areas };
    }

    // 고르거나 뺄 때마다: 지역 상태를 바꾸고 근무지역 칸(#regionSelectBtn)에 바로 보여준다 (요청 없음)
    function commitPicks() {
      picksToState();
      updateSelectedRegionsDisplay();
    }

    // 시트를 닫을 때: 옛 '적용하기'와 같은 순서로 검색 조건을 확정하고 목록을 다시 불러온다
    function applyPicksToList() {
      var state = picksToState();
      var regions = state.regions;
      var areas = state.areas;

      if (typeof window.onRegionSelectionComplete === 'function') {
        window.onRegionSelectionComplete(regions);
      }
      saveSearchStateToStorage();
      if (typeof window.onChangeAreaApply === 'function') {
        try {
          window.onChangeAreaApply({ addrNames: regions, addrNameText: addrName, searchArea: areas, searchAreaStr: searchAreaStr });
        } catch (e) {}
      }

      if (typeof list_page !== 'undefined') list_page = 1;
      if (typeof list_id !== 'undefined' && typeof getBoardList === 'function') {
        if (!window.__addrPopupKeepListOnApply) {
          $(list_id).html('');
        }
        getBoardList('Y');
      }
    }

    window.nvsOpenRegionSheet = openSheet;
    // 기기 뒤로가기(안드로이드)·스와이프(iOS)에서 시트만 먼저 닫을 수 있게 add.js 에 열림 여부와 닫기를 내준다
    window.isNvsRegionSheetOpen = function() {
      return $panel.hasClass('nvs-open');
    };
    window.closeNvsRegionSheet = closeSheet;

    $('#nvsClose, #nvsDim, #nvsOk, #nvsSheet .nvs-grab').on('click', closeSheet);
    $('#nvsReset').on('click', function() {
      T = [];
      commitPicks();
      drawSheet();
    });
    $('#nvsFind').on('input', function() {
      var q = $.trim(this.value);
      $sheet.toggleClass('searching', q !== '');
      clearTimeout(findTimer);
      if (q.length < 2) {
        lastFind = { q: q, rows: [] };
        drawResults();
        return;
      }
      var seq = ++findSeq;
      findTimer = setTimeout(function() {
        loc({ search_keyword: q }, function(rows) {
          if (seq !== findSeq) return;
          lastFind = { q: q, rows: rows };
          drawResults();
        });
      }, 300);
    });

    // 근무지역 칸: 비었으면 '지역 추가하기', 고르면 한 줄 요약
    window.nvsDrawRegionField = function() {
      var regions = window.selectedRegions || [];
      var $btn = $('#regionSelectBtn');
      if (!regions.length) {
        $btn.removeClass('has-region').html(ICON_PLUS + '<span class="add-text"></span>');
        $btn.find('.add-text').text(TXT.add);
        return;
      }
      var text = regions.length > 2 ? regions.slice(0, 2).join(', ') + ' ' + TXT.more + ' ' + (regions.length - 2) : regions.join(', ');
      $btn.addClass('has-region').html(ICON_PIN + '<span class="nvs-reg-t" data-lang-skip></span>' + ICON_NEXT);
      $btn.find('.nvs-reg-t').text(text);
    };

    function weekKey() {
      return $('input[name="week[]"]:checked').map(function() {
        return this.value;
      }).get().join(',');
    }

    // 항목을 모두 뺐으면 '전체'를 켠다
    function refreshGroups() {
      updateWorkTypeState();
      updateWeekState();
      updatePriceState();
      updateGenderState();
      updateNationalityState();
      $('#category-selected-count').text($('[data-category-checkbox]:checked').length);
      updateAgeSelectionState();
    }

    function pushGroup(items, name) {
      var $all = $('input[name="' + name + '[]"]');
      var $on = $all.filter(':checked');
      if (!$on.length || $on.length === $all.length) return;
      $on.each(function() {
        var $in = $(this);
        items.push([$in.siblings('.btn').text(), function() {
          $in.prop('checked', false).trigger('change');
        }]);
      });
    }

    // 위쪽 조건 요약과 검색 버튼의 조건 개수
    window.nvsDrawSummary = function() {
      var items = [];
      var regions = window.selectedRegions || [];
      if (regions.length) {
        items.push([regions.length > 1 ? regions[0] + ' ' + TXT.more + ' ' + (regions.length - 1) : regions[0], function() {
          window.selectedRegions = [];
          selectedRegions = window.selectedRegions;
          search_addr = [];
          updateSelectedRegionsDisplay();
        }]);
      }
      pushGroup(items, 'category');
      pushGroup(items, 'work_type');
      pushGroup(items, 'price_type');
      var $w = $('input[name="week[]"]');
      var $wOn = $w.filter(':checked');
      var wk = weekKey();
      if ($wOn.length && $wOn.length < $w.length) {
        var wText = wk === '월,화,수,목,금' ? TXT.weekday : (wk === '토,일' ? TXT.weekend : $wOn.map(function() {
          return $(this).siblings('.btn').text();
        }).get().join('·'));
        items.push([wText, function() {
          $w.prop('checked', false);
        }]);
      }
      pushGroup(items, 'sex');
      pushGroup(items, 'nationality');
      if (!(ageA === 0 && ageB === 5)) {
        items.push([ageA === ageB ? ageLabel(ageA) : ageLabel(ageA) + ' ~ ' + ageLabel(ageB), function() {
          setAgeRange(0, 5);
        }]);
      }

      $('#btnSearch').html(esc(TXT.search) + (items.length ? '<small>' + esc(TXT.cond) + ' ' + items.length + '</small>' : ''));
      $('.nvs-week-quick button').each(function() {
        $(this).toggleClass('on', String($(this).data('days')) === wk);
      });
    };

    $(document).on('click', '.nvs-week-quick button', function() {
      var days = String($(this).data('days')).split(',');
      var same = weekKey() === days.join(',');
      $('input[name="week[]"]').each(function() {
        $(this).prop('checked', !same && days.indexOf(this.value) > -1);
      });
      updateWeekState();
    });

    $panel.on('click change', function() {
      setTimeout(window.nvsDrawSummary, 0);
    });
    $(document).on('click', '.btn-option', function() {
      closeSheet();
      setTimeout(window.nvsDrawSummary, 150);
    });
    $(document).on('click', '#btnSearch, #btnReset, #advancedSearch .btn-close-panel', closeSheet);
    $(document).ready(function() {
      window.nvsDrawRegionField();
      window.nvsDrawSummary();
    });
  })();
</script>
