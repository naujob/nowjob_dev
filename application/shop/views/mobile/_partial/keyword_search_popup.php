<?php
/**
 * 모바일 목록 돋보기 아이콘 → 검색 팝업 (최근 검색어 · 인기 검색어)
 * 열기: main_visual.php 의 a.sch-open (href="#keywordSearchPopup")
 * 최근 검색어는 이 기기(localStorage)에만 저장한다 (계정과 무관한 편의 기능)
 */

// 인기 검색어 = 최근 7일 검색 집계 상위 4개(DB) + 관리자가 설정한 검색어(st_popular_keyword, 노출 Y, 순서대로)를 합친다
// 같은 검색어가 두 곳에 있으면 한 번만 보이도록 중복을 뺀다 (DB 집계 쪽을 앞에 둔다)
// 값은 한국어 검색어(검색에 그대로 쓴다), 화면 글자는 중국어 페이지에서 t()로 사전 번역한다
$kw_managed_popular = get_managed_popular_keywords();
$kw_db_popular = get_popular_search_keywords(4);
$kw_popular = array();
foreach (array_merge((array) $kw_db_popular, $kw_managed_popular) as $kw_item) {
    $kw_item = trim((string) $kw_item);
    if ($kw_item !== '' && !in_array($kw_item, $kw_popular, true)) {
        $kw_popular[] = $kw_item;
    }
}

// 인기 검색어 화면 글자 번역 (중국어 페이지만 동작)
// 1) 사전(t)에 있으면 사전 번역을 쓴다 (고정 문구 우선)
// 2) 사전에 없으면 자동번역 메모리(st_translation)의 번역문을 쓴다
// 3) 번역이 아직 없으면 원문을 보이고 대기열에 등록 → cron(translate_pending)이 번역한다
// 검색에 쓰는 값(data-kw)은 항상 한국어 원문이다. 화면 글자(라벨)만 바꾼다.
$kw_rows = array();
foreach ($kw_popular as $kw) {
    $kw_rows[] = array('kw' => $kw);
}
if (function_exists('translate_rows') && !empty($kw_rows)) {
    $kw_rows = translate_rows($kw_rows, array('kw' => 'T'));
}
$kw_label = array(); // 원문 검색어 => 화면 글자
foreach ($kw_popular as $i => $kw) {
    $label = t($kw);
    if ($label === $kw && isset($kw_rows[$i]['kw'])) {
        $label = $kw_rows[$i]['kw']; // 사전에 없으면 자동번역 결과 (번역 전이면 원문)
    }
    $kw_label[$kw] = $label;
}

// 검색 로그에 남길 화면 종류 (job: 채용공고 / resume: 인재정보)
$kw_list_kind = (isset($list_kind) && $list_kind === 'resume') ? 'resume' : 'job';

// 급여·근무 방식·등록일 조건 칩은 목록 화면(채용공고 job / 인재정보 resume)에서만 그린다
$kw_is_list_page = isset($list_kind) && in_array($list_kind, array('job', 'resume'), true);
// 등록일 구역 제목: 채용공고 목록이면 채용공고 등록일, 인재정보 목록이면 인재공고 등록일
$kw_reg_title = ($kw_list_kind === 'resume') ? '인재정보 등록일' : '채용공고 등록일';
?>
<style>
  /* 검색 팝업: body 바로 아래로 옮겨서 쓰므로 페이지 쌓임 맥락의 영향을 받지 않는다 */
  #keywordSearchPopup {
    /* 상세검색 패널(.nv-search)과 같은 글꼴 */
    font-family: Pretendard, 'Noto Sans KR', sans-serif;
    -webkit-font-smoothing: antialiased;
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    z-index: 10000;
    display: none;
    flex-direction: column;
    background: #fff;
    color: #222;
  }
  #keywordSearchPopup.on { display: flex; }
  html.kw-pop-open,
  html.kw-pop-open body { overflow: hidden; }

  #keywordSearchPopup .kw-head {
    flex: none;
    display: flex;
    align-items: center;
    height: 56px;
    padding: 0 12px;
    background: #57CCAF;
    color: #fff;
  }
  #keywordSearchPopup .kw-back {
    flex: none;
    width: 40px;
    height: 40px;
    margin: 0;
    padding: 0;
    border: 0;
    background: none;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    -webkit-tap-highlight-color: transparent;
  }
  #keywordSearchPopup .kw-title {
    margin: 0 0 0 4px;
    font-size: 21px;
    font-weight: 700;
    letter-spacing: -0.3px;
    color: #fff;
  }

  #keywordSearchPopup .kw-body {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
    padding: 18px 16px 32px;
  }

  #keywordSearchPopup .kw-form {
    display: flex;
    align-items: center;
    /* 높이 56px: 상세검색 검색 태그(.kw-search-tag)와 같은 높이 */
    height: 56px;
    margin: 0;
    padding: 0 6px 0 16px;
    border: 1px solid #57CCAF;
    border-radius: 12px;
    background: #fff;
  }
  #keywordSearchPopup .kw-form input {
    flex: 1;
    min-width: 0;
    height: 100%;
    margin: 0;
    padding: 0;
    border: 0;
    outline: 0;
    background: none;
    color: #222;
    font-family: inherit;
    font-size: 19px;
    -webkit-appearance: none;
    appearance: none;
  }
  #keywordSearchPopup .kw-form input::placeholder { color: #888; }
  /* 입력창 지우기(×): 안드로이드 WebView에서 기본 지우기 버튼이 안 나오므로 직접 만든다. 기본 버튼은 숨긴다 */
  #keywordSearchPopup .kw-form input::-webkit-search-cancel-button,
  #keywordSearchPopup .kw-form input::-webkit-search-decoration { -webkit-appearance: none; display: none; }
  #keywordSearchPopup .kw-input-clear {
    flex: none;
    width: 25px;
    height: 25px;
    margin: 0;
    padding: 0;
    border: 0;
    border-radius: 50%;
    background: #BBBBBB;
    color: #fff;
    font-size: 18px;
    line-height: 1;
    -webkit-tap-highlight-color: transparent;
  }
  #keywordSearchPopup .kw-input-clear[hidden] { display: none; }
  #keywordSearchPopup .kw-submit {
    flex: none;
    width: 40px;
    height: 40px;
    margin: 0;
    padding: 0;
    border: 0;
    background: none;
    color: #222;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  /* 돋보기 아이콘 크기: svg 의 width/height 속성(20)을 이긴다 */
  #keywordSearchPopup .kw-submit svg { width: 26px; height: 26px; }

  #keywordSearchPopup .kw-sec { margin-top: 26px; }
  #keywordSearchPopup .kw-sec-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 12px;
  }
  #keywordSearchPopup .kw-sec h3 {
    margin: 0;
    font-size: 19px;
    font-weight: 700;
    letter-spacing: -0.3px;
    color: #111;
  }
  #keywordSearchPopup .kw-sec > h3 { margin-bottom: 12px; }
  #keywordSearchPopup .kw-clear {
    margin: 0;
    padding: 4px 0;
    border: 0;
    background: none;
    color: #888;
    font-size: 16px;
  }

  #keywordSearchPopup .kw-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }
  #keywordSearchPopup .kw-chip {
    /* 높이 56px, 글자 19px: 상세검색 칸(.form-toggle-btn2 .btn)과 같은 규격 */
    height: 56px;
    margin: 0;
    padding: 0 18px;
    border: 1px solid #E1E7E4;
    border-radius: 12px;
    background: #fff;
    color: #333;
    font-family: inherit;
    font-size: 19px;
    font-weight: 600;
    letter-spacing: -0.3px;
    white-space: nowrap;
    -webkit-tap-highlight-color: transparent;
  }
  #keywordSearchPopup .kw-chip:active { background: #EEF9F5; }
  /* 고른 칸: 상세검색에서 고른 칸과 같은 초록 테두리·배경 */
  #keywordSearchPopup .kw-chip.is-pop,
  #keywordSearchPopup .kw-chip.is-sel {
    border-color: #1B9D7D;
    box-shadow: inset 0 0 0 1px #1B9D7D;
    background: #E8F6F1;
    color: #11654E;
    font-weight: 700;
  }
  /* 최근 검색어 칩: 검색 버튼(kw-chip)과 삭제 버튼(kw-chip-x)을 하나의 알약 모양 틀로 묶는다 */
  #keywordSearchPopup .kw-chip-wrap {
    display: inline-flex;
    align-items: center;
    height: 56px;
    border: 1px solid #E1E7E4;
    border-radius: 12px;
    background: #fff;
  }
  #keywordSearchPopup .kw-chip-wrap .kw-chip {
    height: 54px;
    margin: 0;
    padding: 0 2px 0 17px;
    border: 0;
    border-radius: 12px;
    background: none;
  }
  #keywordSearchPopup .kw-chip-wrap .kw-chip:active { background: #EEF9F5; }
  #keywordSearchPopup .kw-chip-x {
    flex: none;
    width: 32px;
    height: 54px;
    margin: 0;
    padding: 0 10px 0 0;
    border: 0;
    background: none;
    color: #999;
    font-size: 21px;
    line-height: 1;
    -webkit-tap-highlight-color: transparent;
  }
  /* 급여·근무 방식·등록일 조건 칩 (kw-chip 모양을 그대로 쓴다) */
  #keywordSearchPopup .kw-opt { cursor: pointer; }
  /* 상세검색 검색 태그에서 연 경우에는 등록일 칩만 남기고 나머지 조건 칩은 숨긴다 (등록일은 검색어로 바로 들어가 날짜 필터가 된다) */
  #keywordSearchPopup.is-condition .kw-filter-sec:not(.kw-reg-sec) { display: none; }
  #keywordSearchPopup .kw-empty {
    margin: 4px 0 0;
    color: #999;
    font-size: 16px;
  }
  #keywordSearchPopup .kw-empty[hidden] { display: none; }
  #keywordSearchPopup .kw-sr {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
  }
</style>
<div id="keywordSearchPopup" role="dialog" aria-modal="true" aria-labelledby="kwPopTitle" aria-hidden="true"
     data-list-kind="<?= $kw_list_kind ?>">
  <div class="kw-head">
    <button type="button" class="kw-back" id="kwBack" aria-label="<?= htmlspecialchars(t('닫기'), ENT_QUOTES, 'UTF-8') ?>">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
    </button>
    <h2 class="kw-title" id="kwPopTitle"><?= t('검색') ?></h2>
  </div>

  <div class="kw-body">
    <?php /* 빈 검색어 안내 문구: 화면에는 안 보이고 JS가 읽는다. 언어 전환 때 글자를 옮기려면 텍스트 노드로 있어야 한다 (data-* 속성은 옮기지 않음) */ ?>
    <span id="kwMsgBlank" hidden><?= t('검색어를 입력해주세요.') ?></span>
    <?php /* 최근 검색어 삭제 버튼의 읽기용 글자 (aria-label에 쓰며, 화면에는 안 보인다) */ ?>
    <span id="kwMsgDel" hidden><?= t('삭제') ?></span>
    <form class="kw-form" id="kwForm" autocomplete="off">
      <label class="kw-sr" for="kwInput"><?= t('검색어 입력') ?></label>
      <input type="search" id="kwInput" name="g_keyword" maxlength="50" placeholder="<?= htmlspecialchars(t('내 주변 지금 뜨는, 좋은 일자리'), ENT_QUOTES, 'UTF-8') ?>">
      <button type="button" class="kw-input-clear" id="kwInputClear" hidden aria-label="<?= htmlspecialchars(t('삭제'), ENT_QUOTES, 'UTF-8') ?>">×</button>
      <button type="submit" class="kw-submit" aria-label="<?= htmlspecialchars(t('검색'), ENT_QUOTES, 'UTF-8') ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L20 20"/></svg>
      </button>
    </form>

    <?php /* 인기 검색어: 최근 검색어보다 위에 둔다. 집계·고정 목록이 모두 비어 있으면 구역 자체를 그리지 않는다 */ ?>
    <?php if (!empty($kw_popular)) : ?>
    <section class="kw-sec" aria-labelledby="kwPopularTitle">
      <h3 id="kwPopularTitle"><?= t('인기 검색어') ?></h3>
      <div class="kw-chips">
        <?php foreach ($kw_popular as $kw) : ?>
          <button type="button" class="kw-chip" data-kw="<?= htmlspecialchars($kw, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($kw_label[$kw], ENT_QUOTES, 'UTF-8') ?></button>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <section class="kw-sec" aria-labelledby="kwRecentTitle">
      <div class="kw-sec-head">
        <h3 id="kwRecentTitle"><?= t('최근 검색어') ?></h3>
        <button type="button" class="kw-clear" id="kwClear"><?= t('전체 삭제') ?></button>
      </div>
      <div class="kw-chips" id="kwRecent" data-lang-skip>
      <p class="kw-empty" id="kwRecentEmpty"><?= t('최근 검색 기록이 없습니다.') ?></p>
      </div>
    </section>

    <?php /* 조건 칩: 누르면 그 조건으로 목록을 바로 다시 받는다 (급여·근무 방식은 상세검색 체크박스를 맞춘 뒤 검색하기 버튼을 누른다) */ ?>
    <?php if ($kw_is_list_page) : ?>
    <section class="kw-sec kw-filter-sec" aria-labelledby="kwCategoryTitle">
      <h3 id="kwCategoryTitle"><?= t('업직종') ?></h3>
      <div class="kw-chips">
        <?php /* 상세검색 업직종 칸과 같은 항목·순서 (값은 한국어 cd_val 그대로 검색에 쓴다) */ ?>
        <?php foreach (array('생산', '물류', '건설', '운전배달', '식당', '서비스', '사무직', '상담', '기타') as $kw_cat) : ?>
          <button type="button" class="kw-chip kw-opt" data-kw="<?= htmlspecialchars($kw_cat, ENT_QUOTES, 'UTF-8') ?>" aria-pressed="false"><?= htmlspecialchars(t($kw_cat), ENT_QUOTES, 'UTF-8') ?></button>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="kw-sec kw-filter-sec" aria-labelledby="kwSexTitle">
      <h3 id="kwSexTitle"><?= t('성별') ?></h3>
      <div class="kw-chips">
        <?php /* 상세검색 성별 칸과 같은 항목 (값은 한국어 그대로 검색에 쓴다) */ ?>
        <?php foreach (array('남자', '여자') as $kw_sex) : ?>
          <button type="button" class="kw-chip kw-opt" data-kw="<?= htmlspecialchars($kw_sex, ENT_QUOTES, 'UTF-8') ?>" aria-pressed="false"><?= htmlspecialchars(t($kw_sex), ENT_QUOTES, 'UTF-8') ?></button>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="kw-sec kw-filter-sec" aria-labelledby="kwNationTitle">
      <h3 id="kwNationTitle"><?= t('국적') ?></h3>
      <div class="kw-chips">
        <?php /* 상세검색 국적 칸과 같은 항목 */ ?>
        <?php foreach (array('내국인', '외국인') as $kw_nation) : ?>
          <button type="button" class="kw-chip kw-opt" data-kw="<?= htmlspecialchars($kw_nation, ENT_QUOTES, 'UTF-8') ?>" aria-pressed="false"><?= htmlspecialchars(t($kw_nation), ENT_QUOTES, 'UTF-8') ?></button>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="kw-sec kw-filter-sec" aria-labelledby="kwAgeTitle">
      <h3 id="kwAgeTitle"><?= t('나이') ?></h3>
      <div class="kw-chips">
        <?php /* 검색어로 보내면 서버가 나이 범위로 바꾼다 (20대 = 20~29세 범위). 여러 개 고르면 가장 넓은 범위 */ ?>
        <?php foreach (array('20대', '30대', '40대', '50대', '60대', '70대') as $kw_age) : ?>
          <button type="button" class="kw-chip kw-opt" data-kw="<?= htmlspecialchars($kw_age, ENT_QUOTES, 'UTF-8') ?>" aria-pressed="false"><?= htmlspecialchars(t($kw_age), ENT_QUOTES, 'UTF-8') ?></button>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="kw-sec kw-filter-sec" aria-labelledby="kwWeekTitle">
      <h3 id="kwWeekTitle"><?= t('근무요일') ?></h3>
      <div class="kw-chips">
        <?php /* 평일·주말은 요일 묶음이다. 서버가 요일 조건으로 바꾼다 */ ?>
        <?php foreach (array('평일', '주말', '월', '화', '수', '목', '금', '토', '일') as $kw_week) : ?>
          <button type="button" class="kw-chip kw-opt" data-kw="<?= htmlspecialchars($kw_week, ENT_QUOTES, 'UTF-8') ?>" aria-pressed="false"><?= htmlspecialchars(t($kw_week), ENT_QUOTES, 'UTF-8') ?></button>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="kw-sec kw-filter-sec" aria-labelledby="kwPayTitle">
      <h3 id="kwPayTitle"><?= t('급여') ?></h3>
      <div class="kw-chips">
        <?php foreach (array('시급', '일급', '주급', '월급') as $kw_pay) : ?>
          <button type="button" class="kw-chip kw-opt" data-kw="<?= htmlspecialchars($kw_pay, ENT_QUOTES, 'UTF-8') ?>" aria-pressed="false"><?= htmlspecialchars(t($kw_pay), ENT_QUOTES, 'UTF-8') ?></button>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="kw-sec kw-filter-sec" aria-labelledby="kwWorkTitle">
      <h3 id="kwWorkTitle"><?= t('근무 방식') ?></h3>
      <div class="kw-chips">
        <?php foreach (array('주간', '야간', '2교대') as $kw_work) : ?>
          <button type="button" class="kw-chip kw-opt" data-kw="<?= htmlspecialchars($kw_work, ENT_QUOTES, 'UTF-8') ?>" aria-pressed="false"><?= htmlspecialchars(t($kw_work), ENT_QUOTES, 'UTF-8') ?></button>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="kw-sec kw-filter-sec kw-reg-sec" aria-labelledby="kwRegTitle">
      <h3 id="kwRegTitle"><?= t($kw_reg_title) ?></h3>
      <div class="kw-chips">
        <?php /* 검색어 낱말(키)은 서버가 등록 기간으로 바꾼다. 화면 글자(값)는 번역해서 보여준다 */ ?>
        <?php foreach (array('전체' => '전체', '오늘등록' => '오늘등록', '최근일주일' => '최근 일주일') as $kw_reg_token => $kw_reg_label) : ?>
          <button type="button" class="kw-chip kw-opt" data-kw="<?= htmlspecialchars($kw_reg_token, ENT_QUOTES, 'UTF-8') ?>" aria-pressed="false"><?= htmlspecialchars(t($kw_reg_label), ENT_QUOTES, 'UTF-8') ?></button>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>
  </div>
</div>
<script>
(function () {
  var KEY = 'mobileJobKeywordRecent'; // 최근 검색어 저장 키 (이 기기 전용)
  var MAX = 10;                        // 최근 검색어 최대 개수

  var pop = document.getElementById('keywordSearchPopup');
  var opener = null; // 팝업을 연 링크 (닫을 때 포커스 복귀용)
  var pushed = false; // 열 때 뒤로가기용 기록(history)을 하나 넣었는지 여부
  var pickMode = 'search'; // 'search': 검색 실행(기본) / 'condition': 상세검색 조건의 검색어로만 넣기 (여는 링크의 data-kw-mode="condition"으로 정한다)
  if (!pop) return;

  // 팝업을 body 바로 아래로 옮겨 페이지 쌓임 맥락(z-index:-1 등)의 영향을 피한다
  document.body.appendChild(pop);

  var input = document.getElementById('kwInput');
  var clearBtn = document.getElementById('kwInputClear'); // 입력창 지우기(×) 버튼: 글자가 있을 때만 보인다
  var form = document.getElementById('kwForm');
  var recentBox = document.getElementById('kwRecent');
  var recentEmpty = document.getElementById('kwRecentEmpty');

  // 최근 검색어 읽기 (localStorage 접근 실패 시 빈 목록)
  function loadRecent() {
    try {
      var list = JSON.parse(localStorage.getItem(KEY) || '[]');
      return Array.isArray(list) ? list.filter(function (s) { return typeof s === 'string' && s !== ''; }) : [];
    } catch (e) {
      return [];
    }
  }

  // 최근 검색어 저장 (실패해도 검색은 계속 진행)
  function saveRecent(list) {
    try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) { /* 저장 불가 환경 무시 */ }
  }

  // 최근 검색어 맨 앞에 넣는다 (같은 검색어는 한 번만 남기고, 최대 MAX개). 검색 실행과 상세검색 검색 태그의 조건 넣기에서 같이 쓴다
  function addRecentKeyword(kw) {
    var list = loadRecent().filter(function (s) { return s !== kw; });
    list.unshift(kw);
    saveRecent(list.slice(0, MAX));
  }

  // 최근 검색어 칩 그리기 (textContent로 넣어 입력값이 HTML로 해석되지 않게 한다)
  // 칩 하나 = 검색 버튼(kw-chip) + 삭제 버튼(kw-chip-x)을 kw-chip-wrap으로 묶은 것
  function renderRecent() {
    var list = loadRecent();
    var delLabel = document.getElementById('kwMsgDel').textContent;
    recentBox.textContent = '';
    list.forEach(function (kw) {
      var wrap = document.createElement('span');
      wrap.className = 'kw-chip-wrap';

      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'kw-chip';
      btn.setAttribute('data-kw', kw);
      btn.textContent = kw;

      var del = document.createElement('button');
      del.type = 'button';
      del.className = 'kw-chip-x';
      del.setAttribute('data-del', kw);
      del.setAttribute('aria-label', kw + ' ' + delLabel);
      del.textContent = '×'; // 곱하기 기호(×)

      wrap.appendChild(btn);
      wrap.appendChild(del);
      recentBox.appendChild(wrap);
    });
    recentEmpty.hidden = list.length > 0;
  }

  // 최근 검색어 한 개 삭제 (이 기기 저장값에서만 뺀다)
  function removeRecent(kw) {
    saveRecent(loadRecent().filter(function (s) { return s !== kw; }));
    renderRecent();
  }

  // 검색 실행: 최근 검색어 맨 앞에 저장 후 통합검색으로 이동
  function goSearch(keyword) {
    var kw = (keyword || '').trim().slice(0, 50).trim(); // PC 헤더 검색과 같은 기준: 앞뒤 공백 제거 후 50자 제한
    if (kw === '') {
      if (typeof commonAlert === 'function') {
        commonAlert(document.getElementById('kwMsgBlank').textContent, function () { input.focus(); });
      } else {
        input.focus();
      }
      return;
    }
    addRecentKeyword(kw);

    // 상세검색 패널의 검색 태그에서 열었으면: 검색어를 조건에만 채우고 닫는다 (조회는 패널의 검색하기 버튼에서)
    if (pickMode === 'condition') {
      pickMode = 'search';
      if (typeof window.kwFillCondition === 'function') window.kwFillCondition(kw);
      close();
      return;
    }

    // 실제 검색을 실행한 검색어만 집계에 남긴다 (상세검색 검색 태그에서 고른 경우는 위에서 이미 빠져나간다)
    logKeyword(kw);

    // 채용 목록 화면이면 그 목록에서 바로 검색한다 (팝업은 닫는다)
    if (typeof window.applyJobKeyword === 'function') {
      window.applyJobKeyword(kw);
      close();
      return;
    }

    // 다른 페이지로 넘어가기 전에 팝업용 기록을 지운다 (그대로 두면 뒤로가기 때 빈 팝업 기록을 한 번 더 거치게 된다)
    if (pushed) {
      history.replaceState(null, '', location.href);
      pushed = false;
    }
    var url = '/home/search?text=' + encodeURIComponent(kw);
    location.href = (typeof lang_url === 'function') ? lang_url(url) : url;
  }

  // 검색어를 인기 검색어 집계용으로 서버에 보낸다 (응답을 기다리지 않는다. 실패해도 검색은 그대로 진행)
  // sendBeacon은 바로 뒤에 페이지가 이동해도 요청이 끊기지 않는다
  function logKeyword(keyword) {
    try {
      var body = new URLSearchParams();
      body.append('keyword', keyword);
      body.append('page', pop.getAttribute('data-list-kind') || 'job');
      if (navigator.sendBeacon) {
        navigator.sendBeacon('/common_proc/search_keyword_log', body);
      }
    } catch (e) { /* 집계 실패는 무시 */ }
  }

  // 팝업 열기: 화면을 띄우고 뒤로가기 기록을 하나 쌓는다 (안드로이드 뒤로가기·iOS 스와이프 뒤로가기가 팝업부터 닫도록)
  function open(src) {
    if (pop.classList.contains('on')) return;
    pickMode = (src && src.getAttribute('data-kw-mode') === 'condition') ? 'condition' : 'search';
    pop.classList.toggle('is-condition', pickMode === 'condition'); // 상세검색 검색 태그에서 열면 조건 칩을 숨긴다
    pop.classList.add('on');
    pop.setAttribute('aria-hidden', 'false');
    document.documentElement.classList.add('kw-pop-open');
    renderRecent();
    picked = input.value.split(/\s+/).filter(function (s) { return s !== ''; });
    syncFilterOpts();
    syncClearBtn();
    history.pushState({ kwPopup: true }, '', location.href);
    pushed = true;
    setTimeout(function () { input.focus(); }, 60);
  }

  // 고른 칩 값 목록 (입력창 글자와 같은 내용). 고른 칩은 is-sel 과 aria-pressed 로 표시한다
  var picked = [];
  function syncFilterOpts() {
    var chips = pop.querySelectorAll('.kw-chip[data-kw]');
    for (var i = 0; i < chips.length; i++) {
      var on = picked.indexOf(chips[i].getAttribute('data-kw')) > -1;
      chips[i].classList.toggle('is-sel', on);
      chips[i].setAttribute('aria-pressed', on ? 'true' : 'false');
    }
  }

  // 입력창 글자를 바꾸고 칩 강조를 맞춘다
  function setInput(value) {
    input.value = value;
    syncClearBtn();
    syncFilterOpts();
  }

  // 칩 하나를 고르거나 푼다. 고른 값은 띄어쓰기로 나열해 입력창에 넣는다 (바로 검색하지 않는다. 검색은 검색 버튼으로)
  function togglePick(val) {
    var i = picked.indexOf(val);
    if (i > -1) picked.splice(i, 1);
    else picked.push(val);
    setInput(picked.join(' '));
  }


  // 화면만 닫는다 (기록은 이미 처리된 뒤에 호출한다)
  function hidePopup() {
    pushed = false;
    pop.classList.remove('on');
    pop.setAttribute('aria-hidden', 'true');
    document.documentElement.classList.remove('kw-pop-open');
    input.blur();
    if (opener && typeof opener.focus === 'function') opener.focus();
  }

  // 닫기 요청 (× 버튼, Escape, 뒤로가기): 쌓아 둔 기록이 있으면 history.back()으로 먼저 되돌리고, 실제 닫기는 popstate에서 한다
  function close() {
    if (!pop.classList.contains('on')) return;
    if (pushed) {
      history.back();
      return;
    }
    hidePopup();
  }

  // 돋보기 아이콘(a.sch-open) 또는 상세검색 패널 안의 검색 태그(a.kw-search-tag) 클릭 → 팝업 열기 (상세검색 패널 열기 동작은 건드리지 않음)
  document.addEventListener('click', function (e) {
    var link = e.target && e.target.closest ? e.target.closest('a.sch-open[href="#keywordSearchPopup"], a.kw-search-tag[href="#keywordSearchPopup"]') : null;
    if (!link) return;
    e.preventDefault();
    opener = link;
    open(link);
  });

  // 입력창 글자 유무에 따라 × 버튼을 보이거나 숨긴다
  function syncClearBtn() {
    clearBtn.hidden = input.value === '';
  }

  input.addEventListener('input', function () {
    // 직접 고친 글자는 띄어쓰기 기준으로 고른 값 목록에 반영한다
    picked = input.value.split(/\s+/).filter(function (s) { return s !== ''; });
    syncClearBtn();
    syncFilterOpts();
  });

  // × 버튼: 입력창을 비우고 다시 입력할 수 있게 포커스를 준다 (검색은 하지 않는다)
  clearBtn.addEventListener('click', function () {
    picked = [];
    setInput('');
    input.focus();
  });

  // 조건 칩 줄의 초기화에서 부른다: 입력창에 직접 쓴 글자도 지운다 (검색은 하지 않음)
  window.kwClearInput = function () {
    picked = [];
    setInput('');
  };

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    goSearch(input.value);
  });

  // 최근 검색어 / 인기 검색어 칩 클릭 → 바로 검색
  pop.addEventListener('click', function (e) {
    // 최근 검색어 삭제 (×) 버튼: 검색하지 않고 목록에서만 뺀다
    var del = e.target.closest ? e.target.closest('.kw-chip-x[data-del]') : null;
    if (del) {
      removeRecent(del.getAttribute('data-del') || '');
      return;
    }
    // 칩(인기·최근 검색어, 급여·근무 방식·등록일, 업직종): 바로 검색하지 않고 여러 개 고를 수 있게 입력창에 나열한다
    var chip = e.target.closest ? e.target.closest('.kw-chip[data-kw]') : null;
    if (!chip) return;
    // 상세검색 검색 태그에서 연 경우: 누른 칩 하나를 바로 검색 조건으로 넣고 닫는다 (검색하기 버튼은 패널에서 누른다)
    if (pickMode === 'condition') {
      pickMode = 'search';
      var picked1 = chip.getAttribute('data-kw') || '';
      addRecentKeyword(picked1); // 상세검색 태그에서 고른 칩도 최근 검색어에 남긴다 (직접 쓴 검색어와 같은 방식)
      if (typeof window.kwFillCondition === 'function') window.kwFillCondition(picked1);
      close();
      return;
    }
    togglePick(chip.getAttribute('data-kw') || '');
  });

  document.getElementById('kwClear').addEventListener('click', function () {
    saveRecent([]);
    renderRecent();
  });

  document.getElementById('kwBack').addEventListener('click', close);

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && pop.classList.contains('on')) close();
  });

  // 뒤로가기(popstate)로 기록이 빠졌으면 팝업을 닫는다
  window.addEventListener('popstate', function () {
    if (pop.classList.contains('on')) hidePopup();
  });

  // 상세검색 검색하기로 실행된 검색어를 인기 검색어 집계에 넣는다 (상세검색 검색 태그에서 고른 검색어용)
  window.kwLogPopularKeyword = logKeyword;

  // 공용 뒤로가기 핸들러(add.js customBack / handleAndroidBack, isAnyPopupOpen)에서 쓰는 함수
  window.isKeywordSearchPopupOpen = function () {
    return pop.classList.contains('on');
  };
  window.closeKeywordSearchPopup = function () {
    close();
  };
})();
</script>
