/* 언어 전환 글자 옮기기 (공용 도구) — _layout/basic.php 에서 m_lang_switch.js 보다 먼저 로드
   화면을 새로고침하지 않고, 서버가 새 언어로 그린 같은 주소의 HTML에서 글자만 옮겨 온다
   제공: window.refreshTextFragments (목록 밖 조각), window.refreshSheets (바텀시트)
   쓰는 곳: m_lang_switch.js (스위치 클릭), m_lang_detail.js (상세 팝업) */
(function () {
  'use strict';

  // 같은 모양의 요소끼리 글자(텍스트 노드·aria-label·title)만 옮긴다
  // 요소 순서·종류가 한 개라도 다르면 아무것도 바꾸지 않고 false를 돌려준다 (뱃지·상태 속성·이벤트가 붙은 요소 보호)
  // 무한 넘김용 복제 슬라이드(data-loop-clone, m_list_v2.js)는 서버 HTML에 없으므로 비교에서 뺀다
  // data-lang-skip 이 붙은 요소(와 그 안쪽 전부)는 사용자 조작·JS로 값이 바뀌는 영역이라 글자를 건드리지 않는다
  //   예: 지역 칩, 선택 카운터(0/3), 필터 칩, 지역 버튼 (main_visual.php · index_search.php 에 붙어 있음)
  function collectTreeNodes(root) {
    var out = [];
    var walker = document.createTreeWalker(root, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, {
      acceptNode: function (n) {
        if (n.nodeType === 1 && (n.hasAttribute('data-loop-clone') || n.hasAttribute('data-lang-skip'))) {
          return NodeFilter.FILTER_REJECT;
        }
        return NodeFilter.FILTER_ACCEPT;
      }
    }, false);
    while (walker.nextNode()) out.push(walker.currentNode);
    return out;
  }

  // 글자를 바꾼 뒤 복제 슬라이드를 새 첫 슬라이드로 다시 만든다 (옛 언어 글자가 남지 않도록)
  function refreshLoopClones(root) {
    var clones = root.querySelectorAll('[data-loop-clone]');
    for (var i = 0; i < clones.length; i++) {
      var track = clones[i].parentNode;
      // 복제본이 아닌 첫 장 (배너는 .mvb-slide, 추천 슬라이더는 .keen-slider__slide 를 쓰므로 자식 순서로 찾는다)
      var first = null;
      for (var c = 0; track && c < track.children.length; c++) {
        if (!track.children[c].hasAttribute('data-loop-clone')) { first = track.children[c]; break; }
      }
      if (!first) continue;
      var fresh = first.cloneNode(true);
      fresh.setAttribute('aria-hidden', 'true');
      fresh.setAttribute('data-loop-clone', 'true');
      track.replaceChild(fresh, clones[i]);
    }
  }

  // cur(지금 화면의 영역)에 fresh(새 언어 HTML의 같은 영역)의 글자를 옮긴다. 모양이 다르면 false
  function syncTextOnly(cur, fresh) {
    var a = collectTreeNodes(cur);
    var b = collectTreeNodes(fresh);
    if (a.length !== b.length) return false;
    for (var i = 0; i < a.length; i++) {
      if (a[i].nodeType !== b[i].nodeType || a[i].nodeName !== b[i].nodeName) return false;
    }
    for (var j = 0; j < a.length; j++) {
      if (a[j].nodeType === 3) {
        a[j].nodeValue = b[j].nodeValue;
      } else {
        var attrs = ['aria-label', 'title', 'alt', 'placeholder']; // 검색 입력란 안내 문구(placeholder)도 같이 옮긴다
        for (var k = 0; k < attrs.length; k++) {
          var v = b[j].getAttribute(attrs[k]);
          if (v !== null) a[j].setAttribute(attrs[k], v);
        }
        // 배너 이미지처럼 언어마다 다른 그림은 주소가 달랐을 때만 바꾼다 (같으면 다시 받지 않음)
        if (a[j].nodeName === 'IMG') {
          var src = b[j].getAttribute('src');
          if (src !== null && a[j].getAttribute('src') !== src) a[j].setAttribute('src', src);
        }
      }
    }
    return true;
  }

  // ---------- 같은 주소는 한 번만 받기 ----------
  // 스위치 한 번(runLangBatch 안)에서 같은 주소를 여러 곳이 요청하면 처음 요청을 함께 쓴다
  // (목록 화면의 바텀시트 갱신과 글자 조각 갱신이 같은 페이지를 두 번 받던 것을 한 번으로 줄인다)
  var pageBatch = null;

  // 언어 전환용 페이지 주소: 지금 주소 + lang_refresh=1 (+ 화면 기준 쿼리, 예: desc_seed=N)
  // 같은 입력이면 항상 같은 문자열이 나와야 묶음에서 같은 요청으로 본다
  window.langPageUrl = function (extraQuery) {
    var base = location.pathname + location.search;
    var query = 'lang_refresh=1' + (extraQuery ? '&' + extraQuery : '');
    return base + (location.search ? '&' : '?') + query;
  };

  // 페이지 HTML 텍스트를 받는다 (묶음 안이면 같은 주소의 진행 중 요청을 재사용)
  function fetchPageText(url) {
    if (pageBatch && pageBatch[url]) return pageBatch[url];
    var req = fetch(url, { credentials: 'same-origin', cache: 'no-store' })
      .then(function (res) {
        if (!res.ok) throw new Error('http ' + res.status);
        return res.text();
      });
    if (pageBatch) pageBatch[url] = req;
    return req;
  }

  // fn 을 한 묶음으로 실행한다 (fn 안에서 같은 주소는 한 번만 받는다). 묶음 밖의 요청은 그대로 받는다
  window.runLangBatch = function (fn) {
    var prev = pageBatch;
    pageBatch = {};
    try { return fn(); } finally { pageBatch = prev; }
  };

  // 목록 밖의 조각(마퀴 배너·하단 메뉴 등)을 새 언어로 바꾼다 (새로고침·자리 이동 없음)
  // 같은 주소를 다시 받아 selectors 에 해당하는 요소의 글자만 옮긴다. 연타 시 마지막 요청만 반영한다
  var textFragmentSeq = 0;
  // extraQuery: 주소에 덧붙일 쿼리 (예: desc_seed=123). 돌려주는 Promise 는 글자를 다 옮긴 뒤에 끝난다
  window.refreshTextFragments = function (selectors, onDone, extraQuery) {
    if (!window.fetch || !window.DOMParser || !window.Promise) {
      if (onDone) onDone(false);
      return null;
    }
    var seq = ++textFragmentSeq;
    return fetchPageText(window.langPageUrl(extraQuery))
      .then(function (html) {
        if (seq !== textFragmentSeq) return; // 더 나중에 누른 언어가 있으면 이 응답은 버린다
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var ok = true;
        for (var i = 0; i < selectors.length; i++) {
          var cur = document.querySelector(selectors[i]);
          var fresh = doc.querySelector(selectors[i]);
          if (cur && fresh) {
            if (syncTextOnly(cur, fresh)) refreshLoopClones(cur);
            else ok = false;
          }
        }
        // 검색 패널처럼 JS가 그린 칸을 새 언어로 다시 그려야 하는 화면은 onSearchTextSynced 를 등록해 둔다
        if (typeof window.onSearchTextSynced === 'function') {
          try { window.onSearchTextSynced(); } catch (err) {}
        }
        // 검색 바 칩처럼 서버 글자를 바탕으로 JS가 다시 그리는 칸을 위해 글자 옮기기 끝을 알린다
        window.dispatchEvent(new CustomEvent('site-lang-synced'));
        if (onDone) onDone(ok);
      })
      .catch(function () {
        if (onDone) onDone(false);
      });
  };

  // 바텀시트(.layer-panel.card-type[id])의 글자만 새 언어로 맞춘다 (새로고침 없이 바뀌는 화면용)
  // root: 시트를 찾을 영역 (생략하면 문서 전체), url: 그 시트가 들어 있는 서버 페이지 주소
  // key: 같은 종류 요청끼리만 최신 응답을 고르는 이름 (페이지용·팝업용 따로)
  // 구조가 달라 옮길 수 없는 시트는 건드리지 않는다. onDone(ok)는 끝난 뒤 한 번 부른다
  var sheetSeq = {};
  window.refreshSheets = function (url, root, key, onDone) {
    var scope = root || document;
    var sheets = scope.querySelectorAll('.layer-panel.card-type[id]');
    if (!sheets.length || !window.fetch || !window.DOMParser) {
      if (onDone) onDone(false);
      return null;
    }
    var ids = [];
    for (var i = 0; i < sheets.length; i++) ids.push(sheets[i].id);
    sheetSeq[key] = (sheetSeq[key] || 0) + 1;
    var seq = sheetSeq[key];
    return fetchPageText(url)
      .then(function (html) {
        if (seq !== sheetSeq[key]) return; // 더 나중에 누른 언어가 있으면 이 응답은 버린다
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var ok = true;
        for (var j = 0; j < ids.length; j++) {
          var cur = document.getElementById(ids[j]);
          var fresh = doc.getElementById(ids[j]);
          if (cur && fresh && !syncTextOnly(cur, fresh)) ok = false;
        }
        if (onDone) onDone(ok);
      })
      .catch(function () {
        if (onDone) onDone(false);
      });
  };

  // 서버가 JSON(sheets_html)으로 준 바텀시트 HTML에서 글자만 옮긴다 (추가 요청 없음)
  // root: 시트가 있는 팝업 영역, html: 새 언어로 만든 시트 묶음 HTML
  // root 안의 시트(.layer-panel.card-type[id]) 중 같은 id 가 html 에 있고 구조가 같은 것만 글자를 맞춘다
  window.syncSheetsHtml = function (root, html) {
    if (!root || typeof html !== 'string' || !window.DOMParser) return false;
    var doc = new DOMParser().parseFromString(html, 'text/html');
    var sheets = root.querySelectorAll('.layer-panel.card-type[id]');
    var ok = true;
    for (var i = 0; i < sheets.length; i++) {
      var fresh = doc.getElementById(sheets[i].id);
      if (fresh && !syncTextOnly(sheets[i], fresh)) ok = false;
    }
    return ok;
  };
})();
