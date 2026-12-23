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

   /* 나이 선택 그룹 스타일 */
   .age-row {
     margin-bottom: 30px;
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

   /* "전체" 선택 시 개별 항목들의 시각적 강조 */
   .form-toggle-btn2.work-type-all-selected .btn,
   .form-toggle-btn2.week-all-selected .btn,
   .form-toggle-btn2.price-type-all-selected .btn,
   .form-toggle-btn2.sex-all-selected .btn,
   .form-toggle-btn2.nationality-all-selected .btn {
     background-color: #57CCAF;
     color: white;
   }

   /* 지역 선택 UI 스타일 */
   .region-section {
     margin-bottom: 30px;
   }



   /* 상세검색 맨 위 검색 태그: 누르면 최근/인기 검색어 팝업(keyword_search_popup.php)이 열린다 */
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

   /* 하단 버튼 영역(초기화/검색)은 fixed가 아니라 상세검색 콘텐츠 끝에 붙어 함께 스크롤 (main.css의 .sticky-bottom.view-footer fixed 무효화) */
   #advancedSearch .panel-body {
     padding-bottom: 0;
   }

   #advancedSearch .panel-footer .sticky-bottom.view-footer {
     position: static;
   }

   #advancedSearch .panel-content {
     padding-bottom: 0;
   }

   .advanced-search-form .container {
     padding-top: 2.125rem;
     padding-bottom: 0;
  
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

   /* 칸(라벨) 터치 시 숨긴 체크박스가 포커스를 받아 패널이 스크롤되지 않도록 display:none 처리 (라벨 클릭 토글은 유지) */
   #advancedSearch .form-toggle-btn2 input,
   #advancedSearch .filter-any-toggle input {
     display: none;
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
       <h2 class="panel-title"><?= t('채용정보 상세검색') ?></h2>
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
               <?php /* 검색 태그: 누르면 검색어 팝업이 열린다 (팝업 열기 처리는 keyword_search_popup.php 의 click 리스너) */ ?>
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
               <div class="region-step-container" style="margin-bottom: 16px;">
                 <span class="region-label"><?= t('업직종') ?></span>
                 <span class="region-counter" id="categoryCounter" data-lang-skip><b>0</b><span class="separator"> / </span><span class="max-count">3</span></span>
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

                  // 표시할 항목만 정의 (지정된 순서대로)
                  $display_items = ['생산', '물류', '건설', '운전배달', '식당', '서비스', '사무직', '상담', '기타'];

                  // 표시할 항목만 필터링하고 순서대로 정렬
                  $filtered_list = [];
                  foreach ($display_items as $item) {
                    foreach ($work_list as $row) {
                      if ($row['cd_val'] === $item) {
                        $filtered_list[] = $row;
                        break;
                      }
                    }
                  }

                  foreach ($filtered_list as $row) : ?>
                   <label class="form-toggle-btn2 sm">
                     <input type="checkbox" name="category[]" value="<?= $row["cd_val"] ?>" data-img="<?= $row["cd_val2"] ?>" <?= in_array_return($row["cd_val"], $search_txt["category"], "check") ?>>
                     <span class="btn"><?= t($row["cd_val"]) ?></span>
                   </label>
                 <?php endforeach; ?>
               </div>
               <script>
                 // 업직종 선택 제한 및 카운터 업데이트
                 var maxCategoryCount = 3;

                 function updateCategoryCounter() {
                   var checkedCount = $('input[name="category[]"]:checked').length;
                   $('#categoryCounter').html('<b>' + checkedCount + '</b><span class="separator"> / </span><span class="max-count">' + maxCategoryCount + '</span>');
                 }

                 // 초기 카운터 설정 (페이지 로드 시)
                 $(document).ready(function() {
                   updateCategoryCounter();
                 });

                 // 체크박스 변경 이벤트
                 $(document).on('change', 'input[name="category[]"]', function() {
                   var $checkbox = $(this);
                   var checkedCount = $('input[name="category[]"]:checked').length;

                   // 체크 해제하는 경우는 항상 허용
                   if (!$checkbox.is(':checked')) {
                     updateCategoryCounter();
                     return;
                   }

                   // 3개 이상 선택하려는 경우 무응답 처리 (체크 해제)
                   if (checkedCount > maxCategoryCount) {
                     $checkbox.prop('checked', false);
                     return;
                   }

                   updateCategoryCounter();
                 });
               </script>
             </div>

             <div class="form-row work-type-row">
               <div class="form-row-header">
                 <span class="form-row-title"><?= t('근무형태') ?></span>
                 <?php
                  $work_type_selected = array_filter((array)$search_txt["work_type"]);
                  $has_work_type = !empty($work_type_selected);
                  ?>
                 <label class="filter-any-toggle">
                   <input type="checkbox" name="work_type_any" class="work-type-any" <?= $has_work_type ? "" : "checked" ?>>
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

                   <label class="form-toggle-btn2 work-type-option">
                     <input type="checkbox" name="work_type[]" value="<?= $row["cd_val"] ?>" <?= in_array_return($row["cd_val"], $search_txt["work_type"], "check") ?>>
                     <span class="btn"><?= t($row["cd_val"]) ?></span>
                   </label>
                 <?php endforeach; ?>
               </div>
             </div>

             <div class="form-row price-type-row">
               <div class="form-row-header">
                 <span class="form-row-title"><?= t('급여형태') ?></span>
                 <?php
                  $price_type_selected = array_filter((array)$search_txt["price_type"]);
                  $has_price_type = !empty($price_type_selected);
                  ?>
                 <label class="filter-any-toggle">
                   <input type="checkbox" name="price_type_any" class="price-type-any" <?= $has_price_type ? "" : "checked" ?>>
                   <span class="toggle-indicator"></span>
                   <span class="toggle-text"><?= t('전체') ?></span>
                 </label>
               </div>

               <div class="form-toggle-group option-table-group option-table-cols-4 price-type-select">
                 <?php
                  // PC 채용검색과 같은 선택지 (시급/일급/주급/월급, data_helper.php::getRecruitSearchOptions)
                  $price_type_values = getRecruitSearchOptions()["price_type"]["values"];
                  foreach ($price_type_values as $price_value) : ?>
                   <label class="form-toggle-btn2 price-type-option">
                     <input type="checkbox" name="price_type[]" value="<?= $price_value ?>" <?= in_array_return($price_value, $search_txt["price_type"], "check") ?>>
                     <span class="btn"><?= t($price_value) ?></span>
                   </label>
                 <?php endforeach; ?>
               </div>
             </div>

             <div class="form-row week-row">
               <div class="form-row-header">
                 <span class="form-row-title"><?= t('근무요일') ?></span>
                 <?php
                  $week_selected = array_filter((array)$search_txt["week"]);
                  $has_week = !empty($week_selected);
                  ?>
                 <label class="filter-any-toggle">
                   <input type="checkbox" name="week_any" class="week-any" <?= $has_week ? "" : "checked" ?>>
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

                   <label class="form-toggle-btn2 week-option">
                     <input type="checkbox" name="week[]" value="<?= $row["cd_val"] ?>" <?= in_array_return($row["cd_val"], $search_txt["week"], "check") ?>>
                     <span class="btn"><?= t($row["cd_val"]) ?></span>
                   </label>
                 <?php endforeach; ?>
               </div>
             </div>

             <div class="form-row sex-row">
               <div class="form-row-header">
                 <span class="form-row-title"><?= t('성별') ?></span>
                 <?php
                  $sex_selected = array_filter((array)$search_txt["sex"]);
                  $has_sex = !empty($sex_selected);
                  ?>
                 <label class="filter-any-toggle">
                   <input type="checkbox" name="sex_any" class="sex-any" <?= $has_sex ? "" : "checked" ?>>
                   <span class="toggle-indicator"></span>
                   <span class="toggle-text"><?= t('전체') ?></span>
                 </label>
               </div>
               <div class="form-toggle-group option-table-group option-table-cols-2 sex-select">
                 <?php
                  $sex_values = ['남자', '여자'];
                  foreach ($sex_values as $sex_value) : ?>
                   <label class="form-toggle-btn2 sex-option">
                     <input type="checkbox" name="sex[]" value="<?= $sex_value ?>" <?= in_array_return($sex_value, $search_txt["sex"], "check") ?>>
                     <span class="btn"><?= t($sex_value) ?></span>
                   </label>
                 <?php endforeach; ?>
               </div>
             </div>

             <div class="form-row nationality-row">
               <div class="form-row-header">
                 <span class="form-row-title"><?= t('국적') ?></span>
                 <?php
                  $nationality_selected = array_filter((array)$search_txt["nationality"]);
                  $has_nationality = !empty($nationality_selected);
                  ?>
                 <label class="filter-any-toggle">
                   <input type="checkbox" name="nationality_any" class="nationality-any" <?= $has_nationality ? "" : "checked" ?>>
                   <span class="toggle-indicator"></span>
                   <span class="toggle-text"><?= t('전체') ?></span>
                 </label>
               </div>
               <div class="form-toggle-group option-table-group option-table-cols-2 nationality-select">
                 <?php
                  $nationality_values = ['내국인', '외국인'];
                  foreach ($nationality_values as $nationality_value) : ?>
                   <label class="form-toggle-btn2 nationality-option">
                     <input type="checkbox" name="nationality[]" value="<?= $nationality_value ?>" <?= in_array_return($nationality_value, $search_txt["nationality"], "check") ?>>
                     <span class="btn"><?= t($nationality_value) ?></span>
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
     <div class="nvs-dim" ㄱid="nvsDim"></div>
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

 <template id="tpl_category">
   <label class="form-toggle-btn2 sm {{active}} btn-category" data-filter-key="{{filter_key}}">
     <input type="checkbox" name="filter" value="{{category_name}}">
     <span class="cate">{{category_name}}</span>
   </label>
 </template>

 <script>
   // 현재 사용자 ID 가져오기 (로그인하지 않은 경우 빈 문자열)
   var currentUserId = "<?= $this->user->isLogin() ? $this->user->getUserIdx() : '' ?>";
   var skipSearchStateLoad = <?= (isset($skip_search_state_load) && $skip_search_state_load) ? "true" : "false" ?>;
  
   // 그룹(체크박스 name)의 항목을 전부 골랐는지 확인한다 ('전체' 상태와 같다)
   function isAllOptionChecked(name) {
     var $all = $("[name='" + name + "']");
     return $all.length > 0 && $all.filter(":checked").length === $all.length;
   }

   function initCategory() { // 검색 조건을 배열 형태로 정리

     var arr_category = "";
     var arr_work_type = "";
     var arr_price_type = "";
     var arr_week = "";
     var arr_sex = "";
     var arr_nationality = "";


     for (var icnt = 0; icnt < $("[name='category[]']:checked").length; icnt++) {
       var catVal = $("[name='category[]']:checked").eq(icnt).val();

       if (catVal != "") {
         if (arr_category == "") {
           arr_category = catVal;
         } else {
           arr_category += "^" + catVal;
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

     // 근무협의 체크박스가 선택된 경우
     if ($("[name='priceNegotiable']").is(":checked")) {
       if (arr_price_type == "") {
         arr_price_type = "협의";
       } else {
         arr_price_type += "^협의";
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
     //search_array는 전역 변수로, 검색 조건을 담는 객체입니다. (예: search_array.category, search_array.work_type 등)
     // job_list.php에서 정의되어 있으며, 검색 조건을 서버로 전달할 때 사용됩니다. /recruit_proc/search_save_params2025
     // 항목을 전부 고른 그룹은 '전체'이므로 조건을 비운다
     // (전부 고른 값을 그대로 보내면 서버가 목록에 없는 값의 공고, 예: 급여 '급여협의'를 빼버린다)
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

     // 지역 정보 처리 (tab_list[0])
     var regions = window.selectedRegions || (typeof selectedRegions !== 'undefined' ? selectedRegions : []);

     if (regions.length > 0) {
       tab_list[0].text = regions.join(", ");
       tab_list[0].active = "on";
     }

     if (search_array.category != "") {

       tab_list[1].text = search_array.category.replaceAll("^", ",");
       tab_list[1].active = "on";
     }

     var workTypeTotalCount = $("[name='work_type[]']").length;
     var workTypeCheckedCount = $("[name='work_type[]']:checked").length;
     if (search_array.work_type != "" && workTypeCheckedCount < workTypeTotalCount) {
       tab_list[2].text = search_array.work_type.replaceAll("^", ",");
       tab_list[2].active = "on";
     }

     var weekTotalCount = $("[name='week[]']").length;
     var weekCheckedCount = $("[name='week[]']:checked").length;
     if (search_array.week != "" && weekCheckedCount < weekTotalCount) {
       tab_list[3].text = search_array.week.replaceAll("^", ",");
       tab_list[3].active = "on";
     }

     var priceTypeTotalCount = $("[name='price_type[]']").length;
     var priceTypeCheckedCount = $("[name='price_type[]']:checked").length;
     if (search_array.price_type != "" && priceTypeCheckedCount < priceTypeTotalCount) {
       tab_list[4].text = search_array.price_type.replaceAll("^", ",");
       tab_list[4].active = "on";
     }

     var sexTotalCount = $("[name='sex[]']").length;
     var sexCheckedCount = $("[name='sex[]']:checked").length;
     if (search_array.sex != "" && sexCheckedCount < sexTotalCount) {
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

   // 상세검색 조건을 세션 스토리지에 저장
   function saveSearchStateToStorage() {
     try {
       var state = {
         userId: currentUserId, // 현재 사용자 ID 저장
         addrName: addrName,
         searchAreaStr: searchAreaStr,
         search_addr: Array.isArray(search_addr) ? search_addr : [],
         selectedRegions: Array.isArray(window.selectedRegions) ? window.selectedRegions : [],
         category: search_array.category ? search_array.category.split("^") : [],
         work_type: search_array.work_type ? search_array.work_type.split("^") : [],
         week: search_array.week ? search_array.week.split("^") : [],
         price_type: search_array.price_type ? search_array.price_type.split("^") : [],
         sex: search_array.sex ? search_array.sex.split("^") : [],
         nationality: search_array.nationality ? search_array.nationality.split("^") : [],
         sage: search_array.sage || "",
         eage: search_array.eage || "",
         priceNegotiable: $("[name='priceNegotiable']").is(":checked"),
         workingDay: $("[name='workingDay']").is(":checked"),
       };
       // 사용자 ID를 키에 포함하여 저장
       var storageKey = window.getAdvancedSearchStorageKey ? window.getAdvancedSearchStorageKey() : "jobListAdvancedSearch_recruit_" + (currentUserId || "guest");
       sessionStorage.setItem(storageKey, JSON.stringify(state));

       // 검색 주소를 쓰는 페이지(채용목록)는 주소도 갱신
       if (typeof window.onSearchStateSaved === 'function') {
         window.onSearchStateSaved(state);
       }
     } catch (e) {

     }
   }

   // 전역 등록 (addr_popup에서 호출 가능하도록)
   window.saveSearchStateToStorage = saveSearchStateToStorage;

   // 저장된 상세검색 조건을 로드해 UI에 반영
   function loadSearchStateFromStorage() {
     // 현재 사용자 ID에 해당하는 키로 불러오기
     var storageKey = window.getAdvancedSearchStorageKey ? window.getAdvancedSearchStorageKey() : "jobListAdvancedSearch_recruit_" + (currentUserId || "guest");
     var raw = sessionStorage.getItem(storageKey);
     if (!raw) return;

     try {
       var state = JSON.parse(raw);

       // 저장된 사용자 ID와 현재 사용자 ID가 다르면 무시 (보안)
       if (state.userId !== currentUserId) {
         return;
       }

       function applyCheckedValues(selector, values) {
         $(selector).each(function() {
           $(this).prop("checked", values.indexOf($(this).val()) !== -1);
         });
       }

       // 저장값이 비었으면 '전체'(모든 항목 선택)로 복원한다 (전부 고른 그룹은 빈 값으로 저장하기 때문)
       function applyGroupValues(selector, values) {
         if (!values || !values.length) {
           values = $(selector).map(function() { return $(this).val(); }).get();
         }
         applyCheckedValues(selector, values);
       }

       applyCheckedValues("input[name='category[]']", state.category || []);
       applyGroupValues("input[name='work_type[]']", state.work_type);
       applyGroupValues("input[name='week[]']", state.week);
       applyGroupValues("input[name='price_type[]']", state.price_type);
       applyGroupValues("input[name='sex[]']", state.sex);
       applyGroupValues("input[name='nationality[]']", state.nationality);

       $("[name='priceNegotiable']").prop("checked", !!state.priceNegotiable);
       $("[name='workingDay']").prop("checked", !!state.workingDay);

       $("#sageInput").val(state.sage || "");
       $("#eageInput").val(state.eage || "");

       // 지역 복원
       if (state.selectedRegions && Array.isArray(state.selectedRegions)) {
         window.selectedRegions = state.selectedRegions.slice();
         selectedRegions = window.selectedRegions;
         updateSelectedRegionsDisplay();
       }

       // API 파라미터 전역변수 동기화 (getBoardList에서 사용)
       if (state.search_addr) search_addr = state.search_addr;
       if (state.searchAreaStr) searchAreaStr = state.searchAreaStr;
       if (state.addrName) addrName = state.addrName;

       updateCategoryCounter();
       updateWorkTypeSelectionState();
       updateWeekSelectionState();
       updatePriceTypeSelectionState();
       updateSexSelectionState();
       updateAgeSelectionState();
       updateRegionCounter();

       initCategory();
       initTabUi();

       // 서버가 이미 이 검색조건으로 목록을 그린 페이지(채용목록 job_list.php)는 다시 조회하지 않음 (이중 조회 방지)
       if (window.SEARCH_STATE_APPLIED_BY_SERVER) {
         return;
       }

       // 검색 조건이 있으면 AJAX로 새로 로드 (초기 렌더링 데이터 사용 안 함)
       // category 등은 조건이 없어도 빈 배열([])로 저장되는데 JS에서 []는 참이다.
       // 값을 그대로 쓰면 조건이 없어도 "있음"으로 판정돼, 매 진입마다 목록을 지우고 같은 내용을 재조회한다.
       var hasFilterValue = function(v) {
         if (Array.isArray(v)) {
           return v.length > 0;
         }
         return !!v && v !== '';
       };
       var hasSearchCondition = hasFilterValue(state.search_addr) ||
                                 hasFilterValue(state.category) ||
                                 hasFilterValue(state.work_type) ||
                                 hasFilterValue(state.week) ||
                                 hasFilterValue(state.price_type) ||
                                 hasFilterValue(state.sex) ||
                                 hasFilterValue(state.nationality) ||
                                 hasFilterValue(state.sage) ||
                                 hasFilterValue(state.eage);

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
  
   function initTabUi() {


     $("#tab_list").html("");
    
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
      
       $content = $content.replaceAll("form-toggle-btn2", "filter-tag-item");

       $("#tab_list").append($content);
     }

   }

   $("[name='workingDay']").click(function() {
     $("[name='week[]']").prop("checked", $(this).is(":checked"));
   });

   // 근무협의 체크박스 이벤트
   $("[name='priceNegotiable']").click(function() {
     $("[name='price_type[]']").prop("checked", $(this).is(":checked"));
   });

   $(".btn-close-panel").click(function() {
     // 백업이 있으면 복원 (초기화 취소)
     if (window.backupSearchState) {
       // 지역 복원
       window.selectedRegions = window.backupSearchState.selectedRegions.slice();
       selectedRegions = window.selectedRegions;
       // 지역명과 같은 시점의 주소 배열로 되돌려 정합성 유지
       if (Array.isArray(window.backupSearchState.search_addr)) {
         search_addr = window.backupSearchState.search_addr.slice();
       }
       updateSelectedRegionsDisplay();

       // 체크박스 복원
       var restoreCheckboxes = function(name, values) {
         $('input[name="' + name + '"]').each(function() {
           $(this).prop('checked', values.indexOf($(this).val()) !== -1);
         });
       };

       restoreCheckboxes('category[]', window.backupSearchState.category || []);
       restoreCheckboxes('work_type[]', window.backupSearchState.work_type || []);
       restoreCheckboxes('week[]', window.backupSearchState.week || []);
       restoreCheckboxes('price_type[]', window.backupSearchState.price_type || []);
       restoreCheckboxes('sex[]', window.backupSearchState.sex || []);
       restoreCheckboxes('nationality[]', window.backupSearchState.nationality || []);

       // 나이 입력값 복원
       $('#sageInput').val(window.backupSearchState.sage || '');
       $('#eageInput').val(window.backupSearchState.eage || '');

       // 추가 체크박스 복원
       $('[name="priceNegotiable"]').prop('checked', window.backupSearchState.priceNegotiable || false);
       $('[name="workingDay"]').prop('checked', window.backupSearchState.workingDay || false);

       // UI 상태 갱신
       updateCategoryCounter();
       updateWorkTypeSelectionState();
       updateWorkTypeVisuals();
       updateWeekSelectionState();
       updateWeekVisuals();
       updatePriceTypeSelectionState();
       updatePriceTypeVisuals();
       updateSexSelectionState();
       updateSexVisuals();
       updateNationalitySelectionState();
       updateNationalityVisuals();
       updateAgeSelectionState();
       updateRegionCounter();

       // 검색어 복원 (초기화 전 임시 검색어)
       if (typeof window.kwRestoreDraft === 'function') window.kwRestoreDraft(window.backupSearchState.keyword);

       // 탭 UI 갱신
       initCategory();
       initTabUi();
     }

     // 백업이 없으면 검색하기 없이 닫은 것이다: 패널 안에서만 한 검색어 지우기·임시 검색어는 되돌리고 적용된 검색어를 다시 보인다
     if (!window.backupSearchState && typeof window.kwRestoreDraft === 'function') {
       window.kwRestoreDraft(null);
     }

     // 플래그 초기화: 패널 닫기 시 main_visual 동기화 방지
     window.skipAddrNameUpdate = true;

     // 패널 닫기
     var $panel = $("#advancedSearch")[0];
     if ($panel) {
       $panel.classList.remove('on');
       document.body.style.overflow = '';
       $panel.scrollTo(0, 0);
     }

     // 플래그 해제
     setTimeout(function() {
       window.skipAddrNameUpdate = false;
       if (typeof restoreBodyScroll === 'function') restoreBodyScroll();
     }, 300);
   });

   // 우측 상단 X버튼: 검색 조건 복원 없이 패널만 닫음 (closePanel 공통 처리 사용)
   $("#btnAdvancedSearchClose").on("click", function() {
     // 기존 닫기 버튼과 같은 처리(백업 복원 후 닫기)를 실행
     $("#advancedSearch .btn-close-panel").trigger("click");
   });

   // 지역 선택 관련 변수 (전역 변수로 선언하여 job_list.php에서도 접근 가능하도록)
   if (typeof selectedRegions === 'undefined') {
     window.selectedRegions = [];
   }
   var selectedRegions = window.selectedRegions;
   var maxRegions = 3;

   // 지역 선택 버튼 클릭 시 changeArea 팝업 열기
   $("#regionSelectBtn").click(function() {
     if (typeof window.nvsOpenRegionSheet === 'function') {
       window.nvsOpenRegionSheet();
     }
   });

   // 지역 선택 개수 업데이트 함수
   function updateRegionCounter() {
     var regions = window.selectedRegions || selectedRegions || [];
     var count = regions.length;
     $("#regionCounter").html('<b>' + count + '</b><span class="separator"> / </span><span class="max-count">' + maxRegions + '</span>');
     if (typeof window.nvsDrawRegionField === 'function') {
       window.nvsDrawRegionField();
     }
   }

   // 선택된 지역 표시 업데이트 함수 (전역 함수로 등록하여 main_visual.php에서 접근 가능)
   function updateSelectedRegionsDisplay() {
     var container = $("#selectedRegionsContainer");
     container.empty();

     // 전역 변수에서 지역 정보 가져오기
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

   // 전역으로 등록하여 다른 파일에서도 접근 가능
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

   // 지역 삭제 버튼 클릭 이벤트 (이벤트 위임 사용) — UI에서만 임시 제거, 확정은 검색 버튼에서
   $(document).on('click', '.selected-region-remove', function() {
     var index = parseInt($(this).data('index'));
     window.selectedRegions.splice(index, 1);
     selectedRegions = window.selectedRegions;
     // search_addr도 같은 index에서 제거해 지역명과 주소 배열이 어긋나지 않도록 함
     if (typeof search_addr !== 'undefined' && Array.isArray(search_addr) && index < search_addr.length) {
       search_addr.splice(index, 1);
     }
     updateSelectedRegionsDisplay(); // 화면에서만 칩 제거
   });

   // 팝업에서 지역 선택 완료 시 호출될 전역 함수
   window.onRegionSelectionComplete = function(regions) {
     window.selectedRegions = regions.slice(0, maxRegions); //배열에서 앞에서부터 maxRegions 개수만큼 잘라서 새 배열을 만든다
     selectedRegions = window.selectedRegions;
     updateSelectedRegionsDisplay();

     initCategory();
     initTabUi();
   };

   // 근무형태 전체/개별 선택 동기화 로직
   var $workTypeAnyCheckbox = $('input[name="work_type_any"]');
   var $workTypeItemCheckboxes = $('input[name="work_type[]"]');
   var $weekAnyCheckbox = $('input[name="week_any"]');
   var $weekItemCheckboxes = $('input[name="week[]"]');
   var $priceTypeAnyCheckbox = $('input[name="price_type_any"]');
   var $priceTypeItemCheckboxes = $('input[name="price_type[]"]');
   var $sexAnyCheckbox = $('input[name="sex_any"]');
   var $sexItemCheckboxes = $('input[name="sex[]"]');
   var $nationalityAnyCheckbox = $('input[name="nationality_any"]');
   var $nationalityItemCheckboxes = $('input[name="nationality[]"]');
   var $ageAnyCheckbox = $('input[name="age_any"]');
   // 나이 문구: 전역에 두어 언어 전환 때 onSearchTextSynced 가 값을 바꿀 수 있게 한다
   var AGE_TXT = window.nvsAgeTxt = { any: '<?= t('나이 무관') ?>', dae: '<?= t('대') ?>' };
   // 언어 전환 때 나이 슬라이더 글자를 새 언어로 다시 그린다
   window.nvsRedrawAge = function() { paintAgeSlider(); };
  var ageA = 0, ageB = 5;
   var $sageInput = $('#sageInput');
   var $eageInput = $('#eageInput');

   // '전체' 상태에서 항목을 누르면 그 항목 하나만 고른 것으로 바꾼다
   // ('전체'일 때 항목들은 화면엔 꺼져 보이지만 실제로는 모두 체크돼 있어, 그대로 두면 누른 항목만 빠지고 나머지가 선택된다)
   function pickOnlyClickedWhenAll($anyCheckbox, $itemCheckboxes, clicked) {
     if (!$anyCheckbox.is(':checked')) return;
     $itemCheckboxes.prop('checked', false);
     $(clicked).prop('checked', true);
   }

   function updateWorkTypeSelectionState() {
     if (!$workTypeAnyCheckbox.length) return;
     // 하나도 없거나 전부 고른 상태는 모두 '전체'다 (항목 변경 시 처리와 같은 기준)
     var workTypeChecked = $workTypeItemCheckboxes.filter(':checked').length;
     if (workTypeChecked === 0 || workTypeChecked === $workTypeItemCheckboxes.length) {
       $workTypeAnyCheckbox.prop('checked', true);
     } else {
       $workTypeAnyCheckbox.prop('checked', false);
     }
   }

   updateWorkTypeSelectionState();

   function updateWorkTypeVisuals() {
     if ($workTypeAnyCheckbox.is(':checked')) {
       $workTypeItemCheckboxes.closest('label').addClass('work-type-all-selected');
     } else {
       $workTypeItemCheckboxes.closest('label').removeClass('work-type-all-selected');
     }
   }

   $workTypeAnyCheckbox.on('change', function() {
     var totalCount = $workTypeItemCheckboxes.length;
     if ($(this).is(':checked')) {
       $workTypeItemCheckboxes.prop('checked', true);
     } else if ($workTypeItemCheckboxes.filter(':checked').length === totalCount) {
       $workTypeItemCheckboxes.prop('checked', false);
     }
     updateWorkTypeVisuals();
   });

   $workTypeItemCheckboxes.on('change', function() {
     pickOnlyClickedWhenAll($workTypeAnyCheckbox, $workTypeItemCheckboxes, this);
     var totalCount = $workTypeItemCheckboxes.length;
     var checkedCount = $workTypeItemCheckboxes.filter(':checked').length;

     // 모든 항목이 선택되면 "전체" 체크 유지, 해제되면 "전체" 체크 해제
     if (checkedCount === totalCount) {
       $workTypeAnyCheckbox.prop('checked', true);
     } else {
       $workTypeAnyCheckbox.prop('checked', false);
     }
     updateWorkTypeVisuals();
   });

   updateWorkTypeVisuals();

   function updateWeekSelectionState() {
     if (!$weekAnyCheckbox.length) return;
     // 하나도 없거나 전부 고른 상태는 모두 '전체'다 (항목 변경 시 처리와 같은 기준)
     var weekChecked = $weekItemCheckboxes.filter(':checked').length;
     if (weekChecked === 0 || weekChecked === $weekItemCheckboxes.length) {
       $weekAnyCheckbox.prop('checked', true);
     } else {
       $weekAnyCheckbox.prop('checked', false);
     }
   }

   updateWeekSelectionState();

   function updateWeekVisuals() {
     if ($weekAnyCheckbox.is(':checked')) {
       $weekItemCheckboxes.closest('label').addClass('week-all-selected');
     } else {
       $weekItemCheckboxes.closest('label').removeClass('week-all-selected');
     }
   }

   $weekAnyCheckbox.on('change', function() {
     var totalCount = $weekItemCheckboxes.length;
     if ($(this).is(':checked')) {
       $weekItemCheckboxes.prop('checked', true);
     } else if ($weekItemCheckboxes.filter(':checked').length === totalCount) {
       $weekItemCheckboxes.prop('checked', false);
     }
     updateWeekVisuals();
   });

   $weekItemCheckboxes.on('change', function() {
     pickOnlyClickedWhenAll($weekAnyCheckbox, $weekItemCheckboxes, this);
     var totalCount = $weekItemCheckboxes.length;
     var checkedCount = $weekItemCheckboxes.filter(':checked').length;

     // 모든 항목이 선택되면 "전체" 체크 유지, 해제되면 "전체" 체크 해제
     if (checkedCount === totalCount) {
       $weekAnyCheckbox.prop('checked', true);
     } else {
       $weekAnyCheckbox.prop('checked', false);
     }
     updateWeekVisuals();
   });

   updateWeekVisuals();

   function updatePriceTypeSelectionState() {
     if (!$priceTypeAnyCheckbox.length) return;
     // 하나도 없거나 전부 고른 상태는 모두 '전체'다 (항목 변경 시 처리와 같은 기준)
     var priceTypeChecked = $priceTypeItemCheckboxes.filter(':checked').length;
     if (priceTypeChecked === 0 || priceTypeChecked === $priceTypeItemCheckboxes.length) {
       $priceTypeAnyCheckbox.prop('checked', true);
     } else {
       $priceTypeAnyCheckbox.prop('checked', false);
     }
   }

   updatePriceTypeSelectionState();

   function updatePriceTypeVisuals() {
     if ($priceTypeAnyCheckbox.is(':checked')) {
       $priceTypeItemCheckboxes.closest('label').addClass('price-type-all-selected');
     } else {
       $priceTypeItemCheckboxes.closest('label').removeClass('price-type-all-selected');
     }
   }

   $priceTypeAnyCheckbox.on('change', function() {
     var totalCount = $priceTypeItemCheckboxes.length;
     if ($(this).is(':checked')) {
       $priceTypeItemCheckboxes.prop('checked', true);
     } else if ($priceTypeItemCheckboxes.filter(':checked').length === totalCount) {
       $priceTypeItemCheckboxes.prop('checked', false);
     }
     updatePriceTypeVisuals();
   });

   $priceTypeItemCheckboxes.on('change', function() {
     pickOnlyClickedWhenAll($priceTypeAnyCheckbox, $priceTypeItemCheckboxes, this);
     var totalCount = $priceTypeItemCheckboxes.length;
     var checkedCount = $priceTypeItemCheckboxes.filter(':checked').length;

     // 모든 항목이 선택되면 "전체" 체크 유지, 해제되면 "전체" 체크 해제
     if (checkedCount === totalCount) {
       $priceTypeAnyCheckbox.prop('checked', true);
     } else {
       $priceTypeAnyCheckbox.prop('checked', false);
     }
     updatePriceTypeVisuals();
   });

   updatePriceTypeVisuals();

   function updateSexSelectionState() {
     if (!$sexAnyCheckbox.length) return;
     // 하나도 없거나 전부 고른 상태는 모두 '전체'다 (항목 변경 시 처리와 같은 기준)
     var sexChecked = $sexItemCheckboxes.filter(':checked').length;
     if (sexChecked === 0 || sexChecked === $sexItemCheckboxes.length) {
       $sexAnyCheckbox.prop('checked', true);
     } else {
       $sexAnyCheckbox.prop('checked', false);
     }
   }

   updateSexSelectionState();

   function updateSexVisuals() {
     if ($sexAnyCheckbox.is(':checked')) {
       $sexItemCheckboxes.closest('label').addClass('sex-all-selected');
     } else {
       $sexItemCheckboxes.closest('label').removeClass('sex-all-selected');
     }
   }

   $sexAnyCheckbox.on('change', function() {
     var totalCount = $sexItemCheckboxes.length;
     if ($(this).is(':checked')) {
       $sexItemCheckboxes.prop('checked', true);
     } else if ($sexItemCheckboxes.filter(':checked').length === totalCount) {
       $sexItemCheckboxes.prop('checked', false);
     }
     updateSexVisuals();
   });

   $sexItemCheckboxes.on('change', function() {
     pickOnlyClickedWhenAll($sexAnyCheckbox, $sexItemCheckboxes, this);
     var totalCount = $sexItemCheckboxes.length;
     var checkedCount = $sexItemCheckboxes.filter(':checked').length;

     // 모든 항목이 선택되면 "전체" 체크 유지, 해제되면 "전체" 체크 해제
     if (checkedCount === totalCount) {
       $sexAnyCheckbox.prop('checked', true);
     } else {
       $sexAnyCheckbox.prop('checked', false);
     }
     updateSexVisuals();
   });

   updateSexVisuals();

   function updateNationalitySelectionState() {
     if (!$nationalityAnyCheckbox.length) return;
     // 하나도 없거나 전부 고른 상태는 모두 '전체'다 (항목 변경 시 처리와 같은 기준)
     var nationalityChecked = $nationalityItemCheckboxes.filter(':checked').length;
     if (nationalityChecked === 0 || nationalityChecked === $nationalityItemCheckboxes.length) {
       $nationalityAnyCheckbox.prop('checked', true);
     } else {
       $nationalityAnyCheckbox.prop('checked', false);
     }
   }

   updateNationalitySelectionState();

   function updateNationalityVisuals() {
     if ($nationalityAnyCheckbox.is(':checked')) {
       $nationalityItemCheckboxes.closest('label').addClass('nationality-all-selected');
     } else {
       $nationalityItemCheckboxes.closest('label').removeClass('nationality-all-selected');
     }
   }

   $nationalityAnyCheckbox.on('change', function() {
     var totalCount = $nationalityItemCheckboxes.length;
     if ($(this).is(':checked')) {
       $nationalityItemCheckboxes.prop('checked', true);
     } else if ($nationalityItemCheckboxes.filter(':checked').length === totalCount) {
       $nationalityItemCheckboxes.prop('checked', false);
     }
     updateNationalityVisuals();
   });

   $nationalityItemCheckboxes.on('change', function() {
     pickOnlyClickedWhenAll($nationalityAnyCheckbox, $nationalityItemCheckboxes, this);
     var totalCount = $nationalityItemCheckboxes.length;
     var checkedCount = $nationalityItemCheckboxes.filter(':checked').length;

     // 모든 항목이 선택되면 "전체" 체크 유지, 해제되면 "전체" 체크 해제
     if (checkedCount === totalCount) {
       $nationalityAnyCheckbox.prop('checked', true);
     } else {
       $nationalityAnyCheckbox.prop('checked', false);
     }
     updateNationalityVisuals();
   });

   updateNationalityVisuals();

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
       var hasOtherOpenPanel = document.querySelector('.layer-panel.on') !== null;
       if (!hasOtherOpenPanel) {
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

   // 페이지 진입 시 저장된 상세검색 조건 복원
   $(document).ready(function() {
     if (!skipSearchStateLoad) {
       loadSearchStateFromStorage();
     }
   });

   // 패널 재오픈 시 저장된 검색 상태 복원
   $(document).on('click', '.btn-option', function() {
     setTimeout(function() {
       var storageKey = window.getAdvancedSearchStorageKey ? window.getAdvancedSearchStorageKey() : "jobListAdvancedSearch_recruit_" + (currentUserId || "guest");
       if (sessionStorage.getItem(storageKey)) {
         loadSearchStateFromStorage();
       }
     }, 100);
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
   // 목록 쪽에서 검색어가 바뀌었을 때 임시값을 버린다 (job_list.php 의 applyJobKeyword 등이 부른다)
   window.kwClearDraft = function() {
     advKwDraft = null;
     updateKwTag();
   };
   window.updateKwTag = updateKwTag;
   window.kwGetShown = getShownKeyword;
   // 초기화: 임시 검색어를 빈 값으로 두고(다음 검색에서 지워짐), 아래 kwApplyDraft로 바로 적용할 수 있다
   window.kwResetDraft = function() {
     advKwDraft = '';
     updateKwTag();
   };
   // 초기화 취소(X)로 복원: 백업해 둔 검색어를 임시값으로 되돌린다
   window.kwRestoreDraft = function(kw) {
     advKwDraft = (kw === undefined || kw === null) ? null : String(kw);
     updateKwTag();
   };
   // 임시 검색어를 검색 조건에 반영한다 (조회는 호출한 쪽에서 한다)
   window.kwApplyDraft = function() {
     if (advKwDraft === null) return;
     if (typeof window.setJobKeywordQuiet === 'function') window.setJobKeywordQuiet(advKwDraft);
     advKwDraft = null;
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

     // 백업 삭제 (초기화 확정, 다음 초기화를 위해 준비)
     window.backupSearchState = null;

     // 플래그 초기화: 검색 버튼 클릭 시 .addrName 동기화 허용
     window.skipAddrNameUpdate = false;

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

     // 지역 UI 업데이트
     if (typeof window.updateSelectedRegionsTags === 'function') {
       window.updateSelectedRegionsTags();
     }

     // 검색 조건 저장
     saveSearchStateToStorage();

     // 검색 실행 (팝업 닫기 전에 먼저 실행 - closePanel이 체크박스를 초기화함)
     // 목록을 응답으로 통째로 교체하는 화면(채용목록, __addrPopupKeepListOnApply=true)은 미리 비우지 않는다 (빈 화면 깜빡임 방지)
     if (!window.__addrPopupKeepListOnApply) {
       $(list_id).html("");
     }
     getBoardList("Y");

     // 팝업 닫기 (검색 실행 후에 닫기)
     // closePanel을 호출하지 않고 수동으로 처리 (closePanel이 체크박스를 초기화함)
     var $panel = $("#advancedSearch")[0];
     if ($panel) {
       $panel.classList.remove('on');
       document.body.style.overflow = '';
       $panel.scrollTo(0, 0);
     }

     // body 스타일 즉시 초기화 및 지연 후 1회
     restoreBodyScroll();
     setTimeout(restoreBodyScroll, 300);
   });

   $("#btnReset").click(function() {
     // 초기화 전 현재 상태를 백업으로 저장 (X 버튼 클릭 시 복원용)
     window.backupSearchState = {
       selectedRegions: window.selectedRegions ? window.selectedRegions.slice() : [],
      search_addr: (typeof search_addr !== 'undefined' && Array.isArray(search_addr)) ? search_addr.slice() : [],
       category: $('input[name="category[]"]:checked').map(function() { return $(this).val(); }).get(),
       work_type: $('input[name="work_type[]"]:checked').map(function() { return $(this).val(); }).get(),
       week: $('input[name="week[]"]:checked').map(function() { return $(this).val(); }).get(),
       price_type: $('input[name="price_type[]"]:checked').map(function() { return $(this).val(); }).get(),
       sex: $('input[name="sex[]"]:checked').map(function() { return $(this).val(); }).get(),
       nationality: $('input[name="nationality[]"]:checked').map(function() { return $(this).val(); }).get(),
       sage: $('#sageInput').val(),
       eage: $('#eageInput').val(),
       priceNegotiable: $('[name="priceNegotiable"]').is(':checked'),
       workingDay: $('[name="workingDay"]').is(':checked'),
       keyword: (typeof window.kwGetShown === 'function') ? window.kwGetShown() : ''
     };

     // 플래그 초기화: 초기화 버튼 클릭 시 .addrName 동기화 허용
     window.skipAddrNameUpdate = false;

     // 지역
     window.selectedRegions = [];
     selectedRegions = [];
     updateSelectedRegionsDisplay();

     // job_list.php의 지역 관련 변수 및 UI 초기화
     if (typeof addrName !== 'undefined') {
       addrName = '지역을 선택해 주세요';
       $('.addrName').text('지역을 선택해 주세요').attr('data-selected', 'false');
     }
     if (typeof search_addr !== 'undefined') {
       search_addr = [];
     }
     if (typeof searchAreaStr !== 'undefined') {
       searchAreaStr = JSON.stringify([]);
     }
     // .selbtn 요소들도 초기화 (addr_popup2025_new.php에서 관리되는 요소)
     $('.selbtn').remove();
     // 지역 선택 영역(.div2)도 비우기
     $('.addr_list_sel_box .div2').empty();
     // 지역 선택 카운트도 초기화
     $('.addr_sel_cnt').text('0');
     // addr_list 영역의 선택 상태 초기화 (addr_on 클래스 제거)
     $('.addr_list li.addr_on').removeClass('addr_on');
     $('.search_addr li.addr_on').removeClass('addr_on');
     // 동적으로 로드된 시·군·구, 읍·면·동 리스트도 비우기
     $('.addr_dept2 ul').empty();
     $('.addr_dept3 ul').empty();
     // addr_popup2025_new.php의 updateSelectedCount 함수가 있으면 호출
     if (typeof updateSelectedCount === 'function') {
       updateSelectedCount();
     }

     // 업직종
     $('input[name="category[]"]').prop('checked', false);
     updateCategoryCounter();

     // 근무형태
     $workTypeItemCheckboxes.prop('checked', false);
     if ($workTypeAnyCheckbox.length) {
       $workTypeAnyCheckbox.prop('checked', true);
     }

     // 근무요일
     $weekItemCheckboxes.prop('checked', false);
     if ($weekAnyCheckbox.length) {
       $weekAnyCheckbox.prop('checked', true);
     }

     // 급여형태
     $priceTypeItemCheckboxes.prop('checked', false);
     if ($priceTypeAnyCheckbox.length) {
       $priceTypeAnyCheckbox.prop('checked', true);
     }
     $("[name='priceNegotiable']").prop('checked', false);

     // 성별
     $sexItemCheckboxes.prop('checked', false);
     if ($sexAnyCheckbox.length) {
       $sexAnyCheckbox.prop('checked', true);
     }

     // 국적
     $nationalityItemCheckboxes.prop('checked', false);
     if ($nationalityAnyCheckbox.length) {
       $nationalityAnyCheckbox.prop('checked', true);
     }

     // 나이
     if ($ageAnyCheckbox.length) {
       setAgeRange(0, 5);
     }

     // 시각적 상태 갱신 (체크 상태 + 하이라이트 모두 업데이트)
     updateWorkTypeSelectionState();
     updateWorkTypeVisuals();
     updateWeekSelectionState();
     updateWeekVisuals();
     updatePriceTypeSelectionState();
     updatePriceTypeVisuals();
     updateSexSelectionState();
     updateSexVisuals();
     updateNationalitySelectionState();
     updateNationalityVisuals();
     updateAgeSelectionState();

     // localStorage 삭제
     var storageKey = window.getAdvancedSearchStorageKey ? window.getAdvancedSearchStorageKey() : "jobListAdvancedSearch_recruit_" + (currentUserId || "guest");
     sessionStorage.removeItem(storageKey);

     // 검색어도 지운다 (이 초기화는 바로 조회하므로 적용된 검색어도 함께 비운다)
     if (typeof window.kwResetDraft === 'function') {
       window.kwResetDraft();
       window.kwApplyDraft();
     }

     initCategory();
     initTabUi();

     // 지역 UI 업데이트
     if (typeof window.updateSelectedRegionsTags === 'function') {
       window.updateSelectedRegionsTags();
     }

     // 검색 실행 후 패널 닫기
     // 목록을 응답으로 통째로 교체하는 화면(채용목록, __addrPopupKeepListOnApply=true)은 미리 비우지 않는다 (빈 화면 깜빡임 방지)
     if (!window.__addrPopupKeepListOnApply) {
       $(list_id).html("");
     }
     getBoardList("Y");

     var $panel = $("#advancedSearch")[0];
     if ($panel) {
       $panel.classList.remove('on');
       document.body.style.overflow = '';
       $panel.scrollTo(0, 0);
     }
     setTimeout(function() {
       if (typeof restoreBodyScroll === 'function') restoreBodyScroll();
     }, 300);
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

     // 항목을 모두 뺐으면 '전체'를 켠다 (모두 고른 상태는 그대로)
     function refreshGroups() {
       $.each([
         ['work_type', 'work_type_any', updateWorkTypeVisuals],
         ['week', 'week_any', updateWeekVisuals],
         ['price_type', 'price_type_any', updatePriceTypeVisuals],
         ['sex', 'sex_any', updateSexVisuals],
         ['nationality', 'nationality_any', updateNationalityVisuals]
       ], function(i, g) {
         if (!$('input[name="' + g[0] + '[]"]:checked').length) {
           $('input[name="' + g[1] + '"]').prop('checked', true);
         }
         g[2]();
       });
       updateCategoryCounter();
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
       $('input[name="week_any"]').prop('checked', same);
       updateWeekVisuals();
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