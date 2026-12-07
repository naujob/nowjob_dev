<?php
/**
 * 모바일 목록 돋보기 아이콘 → 검색 팝업 (최근 검색어 · 인기 검색어)
 * 열기: main_visual.php 의 a.sch-open (href="#keywordSearchPopup")
 * 최근 검색어는 이 기기(localStorage)에만 저장한다 (계정과 무관한 편의 기능)
 */

// 인기 검색어: 최근 7일 검색 집계 상위 4개 (집계가 없으면 빈 배열 → 구역을 숨긴다)
// 값은 한국어 검색어(검색에 그대로 쓴다), 화면 글자는 중국어 페이지에서 t()로 사전 번역한다
$kw_popular = get_popular_search_keywords(4);

// 검색 로그에 남길 화면 종류 (job: 채용공고 / resume: 인재정보)
$kw_list_kind = (isset($list_kind) && $list_kind === 'resume') ? 'resume' : 'job';

// 등록일 기간 칩의 제목: 여는 목록이 $list_kind = 'resume'(인재정보)면 인재 제목, 아니면 채용공고 제목
// (채용공고·인재정보 목록은 각각 자기 기간만 바꾼다)
$kw_period_title = (isset($list_kind) && $list_kind === 'resume') ? t('인재정보 등록일') : t('채용공고 등록일');
?>
<style>
  /* 검색 팝업: body 바로 아래로 옮겨서 쓰므로 페이지 쌓임 맥락의 영향을 받지 않는다 */
  #keywordSearchPopup {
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
    height: 48px;
    margin: 0;
    padding: 0 6px 0 18px;
    border: 1px solid #57CCAF;
    border-radius: 999px;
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
    font-size: 17px;
    -webkit-appearance: none;
    appearance: none;
  }
  #keywordSearchPopup .kw-form input::placeholder { color: #999; }
  /* 입력창 지우기(×): 안드로이드 WebView에서 기본 지우기 버튼이 안 나오므로 직접 만든다. 기본 버튼은 숨긴다 */
  #keywordSearchPopup .kw-form input::-webkit-search-cancel-button,
  #keywordSearchPopup .kw-form input::-webkit-search-decoration { -webkit-appearance: none; display: none; }
  #keywordSearchPopup .kw-input-clear {
    flex: none;
    width: 32px;
    height: 32px;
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

  #keywordSearchPopup .kw-sec { margin-top: 26px; }
  #keywordSearchPopup .kw-sec-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 12px;
  }
  #keywordSearchPopup .kw-sec h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 700;
    color: #222;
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
    height: 40px;
    margin: 0;
    padding: 0 18px;
    border: 1px solid #BBBBBB;
    border-radius: 999px;
    background: #fff;
    color: #333;
    font-size: 17px;
    font-weight: 500;
    letter-spacing: -0.3px;
    white-space: nowrap;
    -webkit-tap-highlight-color: transparent;
  }
  #keywordSearchPopup .kw-chip:active { background: #EEF9F5; }
  #keywordSearchPopup .kw-chip.is-pop {
    border-color: #57CCAF;
    color: #1B9D7D;
    font-weight: 600;
  }
  /* 등록일 기간 칩: 지금 적용된 기간은 aria-pressed="true"로 표시한다 */
  #keywordSearchPopup .kw-chip[aria-pressed="true"] {
    border-color: #57CCAF;
    background: #EEF9F5;
    color: #1B9D7D;
    font-weight: 600;
  }
  #keywordSearchPopup .kw-sec[hidden] { display: none; }
  /* 빠른 조건 칩: 지역·급여·근무 방식 묶음 사이 간격 */
  #keywordSearchPopup .kw-quick-group + .kw-quick-group { margin-top: 18px; }
  #keywordSearchPopup .kw-quick-group > h3 { margin-bottom: 12px; }
  /* 최근 검색어 칩: 검색 버튼(kw-chip)과 삭제 버튼(kw-chip-x)을 하나의 알약 모양 틀로 묶는다 */
  #keywordSearchPopup .kw-chip-wrap {
    display: inline-flex;
    align-items: center;
    height: 40px;
    border: 1px solid #BBBBBB;
    border-radius: 999px;
    background: #fff;
  }
  #keywordSearchPopup .kw-chip-wrap .kw-chip {
    height: 38px;
    margin: 0;
    padding: 0 2px 0 17px;
    border: 0;
    border-radius: 999px;
    background: none;
  }
  #keywordSearchPopup .kw-chip-wrap .kw-chip:active { background: #EEF9F5; }
  #keywordSearchPopup .kw-chip-x {
    flex: none;
    width: 32px;
    height: 38px;
    margin: 0;
    padding: 0 10px 0 0;
    border: 0;
    background: none;
    color: #999;
    font-size: 21px;
    line-height: 1;
    -webkit-tap-highlight-color: transparent;
  }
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

    <?php /* 빠른 조건 칩 (채용·인재 목록 공통): 상세검색 패널의 체크박스(price_type[], work_type[])와 같은 값을 바로 고른다. condition 모드면 JS가 숨긴다 */ ?>
    <section class="kw-sec" id="kwQuickSec">
      <div class="kw-quick-group">
        <h3><?= t('급여') ?></h3>
        <div class="kw-chips">
          <?php foreach (array('시급', '일급', '주급', '월급') as $qv) : ?>
            <button type="button" class="kw-chip" data-quick="price" data-value="<?= $qv ?>" aria-pressed="false"><?= t($qv) ?></button>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="kw-quick-group">
        <h3><?= t('근무 방식') ?></h3>
        <div class="kw-chips">
          <?php foreach (array('주간', '야간', '2교대') as $qv) : ?>
            <button type="button" class="kw-chip" data-quick="work" data-value="<?= $qv ?>" aria-pressed="false"><?= t($qv) ?></button>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <?php /* 등록일 기간 칩: 상세검색 검색 태그(condition 모드)에서 열면 JS가 이 구역을 숨긴다 (기간은 목록에서만 바꾼다) */ ?>
    <section class="kw-sec" id="kwPeriodSec" aria-labelledby="kwPeriodTitle">
      <h3 id="kwPeriodTitle"><?= htmlspecialchars($kw_period_title, ENT_QUOTES, 'UTF-8') ?></h3>
      <div class="kw-chips" id="kwPeriod" role="group" aria-labelledby="kwPeriodTitle">
        <button type="button" class="kw-chip" data-period="all" aria-pressed="false"><?= t('전체') ?></button>
        <button type="button" class="kw-chip" data-period="today" aria-pressed="false"><?= t('오늘 등록') ?></button>
        <button type="button" class="kw-chip" data-period="week" aria-pressed="false"><?= t('최근 일주일 등록') ?></button>
      </div>
    </section>

    <section class="kw-sec" aria-labelledby="kwRecentTitle">
      <div class="kw-sec-head">
        <h3 id="kwRecentTitle"><?= t('최근 검색어') ?></h3>
        <button type="button" class="kw-clear" id="kwClear"><?= t('전체 삭제') ?></button>
      </div>
      <div class="kw-chips" id="kwRecent" data-lang-skip>
      <p class="kw-empty" id="kwRecentEmpty"><?= t('최근 검색 기록이 없습니다.') ?></p>
    </section>

    <?php /* 인기 검색어: 집계 결과가 없으면 구역 자체를 그리지 않는다 */ ?>
    <?php if (!empty($kw_popular)) : ?>
    <section class="kw-sec" aria-labelledby="kwPopularTitle">
      <h3 id="kwPopularTitle"><?= t('인기 검색어') ?></h3>
      <div class="kw-chips">
        <?php foreach ($kw_popular as $kw) : ?>
          <button type="button" class="kw-chip is-pop" data-kw="<?= htmlspecialchars($kw, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(t($kw), ENT_QUOTES, 'UTF-8') ?></button>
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
    var list = loadRecent().filter(function (s) { return s !== kw; });
    list.unshift(kw);
    saveRecent(list.slice(0, MAX));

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
    pop.classList.add('on');
    pop.setAttribute('aria-hidden', 'false');
    document.documentElement.classList.add('kw-pop-open');
    renderRecent();
    syncClearBtn();
    syncPeriodChips();
    syncQuickChips();
    history.pushState({ kwPopup: true }, '', location.href);
    pushed = true;
    setTimeout(function () { input.focus(); }, 60);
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

  // 빠른 조건 칩(급여·근무 방식): 상세검색 패널의 체크박스 상태에 맞춰 눌린 칩을 표시한다
  function syncQuickChips() {
    var sec = document.getElementById('kwQuickSec');
    if (!sec) return;
    sec.hidden = (pickMode === 'condition');
    var chips = sec.querySelectorAll('.kw-chip[data-quick="price"], .kw-chip[data-quick="work"]');
    for (var i = 0; i < chips.length; i++) {
      var name = chips[i].getAttribute('data-quick') === 'price' ? 'price_type[]' : 'work_type[]';
      var value = chips[i].getAttribute('data-value');
      var on = false;
      var inputs = document.querySelectorAll('input[name="' + name + '"]');
      for (var j = 0; j < inputs.length; j++) {
        if (inputs[j].value === value && inputs[j].checked) on = true;
      }
      chips[i].setAttribute('aria-pressed', on ? 'true' : 'false');
    }
  }

  // 빠른 조건 칩 클릭: 같은 묶음에서 이 값만 체크하고 상세검색의 검색하기(#btnSearch)를 누른다.
  // 이미 눌린 칩을 다시 누르면 그 묶음을 전체(해제)로 되돌린다.
  function applyQuickChip(chip) {
    var type = chip.getAttribute('data-quick');
    var name = type === 'price' ? 'price_type[]' : 'work_type[]';
    var value = chip.getAttribute('data-value');
    var wasOn = chip.getAttribute('aria-pressed') === 'true';
    var inputs = document.querySelectorAll('input[name="' + name + '"]');
    for (var i = 0; i < inputs.length; i++) {
      inputs[i].checked = !wasOn && inputs[i].value === value;
    }
    var btn = document.getElementById('btnSearch');
    close();
    if (btn) btn.click();
  }

  // 등록일 기간 칩: 목록이 지금 쓰는 기간(window.kwGetPeriod)에 맞춰 하나만 눌린 상태로 보인다
  // 상세검색 검색 태그(condition 모드)에서 열면 기간 구역을 숨긴다 (그 경로는 검색어만 고른다)
  function syncPeriodChips() {
    var sec = document.getElementById('kwPeriodSec');
    sec.hidden = (pickMode === 'condition') || (typeof window.kwApplyPeriod !== 'function');
    // 자정이 지났으면 고른 기간을 새 날짜로 맞춘다 (목록을 다시 받을 수 있어 칩을 그리기 전에 부른다)
    if (typeof window.kwPeriodCheck === 'function') window.kwPeriodCheck();
    var cur = (typeof window.kwGetPeriod === 'function') ? window.kwGetPeriod() : '';
    var chips = pop.querySelectorAll('.kw-chip[data-period]');
    for (var i = 0; i < chips.length; i++) {
      chips[i].setAttribute('aria-pressed', chips[i].getAttribute('data-period') === cur ? 'true' : 'false');
    }
  }

  input.addEventListener('input', syncClearBtn);

  // × 버튼: 입력창을 비우고 다시 입력할 수 있게 포커스를 준다 (검색은 하지 않는다)
  clearBtn.addEventListener('click', function () {
    input.value = '';
    syncClearBtn();
    input.focus();
  });

  // 조건 칩 줄의 초기화에서 부른다: 입력창에 직접 쓴 글자도 지운다 (검색은 하지 않음)
  window.kwClearInput = function () {
    input.value = '';
    syncClearBtn();
  };

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    goSearch(input.value);
  });

  // 최근 검색어 / 인기 검색어 칩 클릭 → 바로 검색
  pop.addEventListener('click', function (e) {
    // 빠른 조건 칩(급여 / 근무 방식): 상세검색 체크박스를 맞춰 검색한다
    var quickChip = e.target.closest ? e.target.closest('.kw-chip[data-quick]') : null;
    if (quickChip) {
      applyQuickChip(quickChip);
      return;
    }
    // 등록일 기간 칩(전체 / 오늘 / 최근 일주일): 목록의 기간만 바꾸고 팝업을 닫는다 (검색어는 건드리지 않음)
    var periodChip = e.target.closest ? e.target.closest('.kw-chip[data-period]') : null;
    if (periodChip) {
      if (typeof window.kwApplyPeriod === 'function') window.kwApplyPeriod(periodChip.getAttribute('data-period') || 'all');
      close();
      return;
    }
    // 최근 검색어 삭제 (×) 버튼: 검색하지 않고 목록에서만 뺀다
    var del = e.target.closest ? e.target.closest('.kw-chip-x[data-del]') : null;
    if (del) {
      removeRecent(del.getAttribute('data-del') || '');
      return;
    }
    var chip = e.target.closest ? e.target.closest('.kw-chip[data-kw]') : null;
    if (!chip) return;
    var kw = chip.getAttribute('data-kw') || '';
    input.value = kw; // 입력창에 먼저 채운 뒤 그 값으로 검색한다
    syncClearBtn();
    goSearch(kw);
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

  // 공용 뒤로가기 핸들러(add.js customBack / handleAndroidBack, isAnyPopupOpen)에서 쓰는 함수
  window.isKeywordSearchPopupOpen = function () {
    return pop.classList.contains('on');
  };
  window.closeKeywordSearchPopup = function () {
    close();
  };
})();
</script>
