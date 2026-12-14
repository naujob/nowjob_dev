/* 언어 전환 상세 팝업 갱신 (공고·인재 상세) — _layout/basic.php 에서 m_lang_text.js 다음, m_lang_switch.js 앞에 로드
   상세 HTML을 다시 받지 않고 JSON 표시값을 data-field 노드에 채운다 (실패하면 기존 HTML 갱신으로 돌아간다)
   제공: window.refreshDetailPopupText, window.refreshJobPostPopupText, window.refreshOpenPostPopup,
         window.hoistPopupStylesheets, window.JOB_POST_JSON_REFRESH, window.HR_POST_JSON_REFRESH
   쓰는 곳: m_lang_switch.js (스위치 클릭), job_list.php·hr_list.php·job_post.php·hr_post.php·company.php, m_post_popup.js */
(function () {
  'use strict';

  // 공고 상세(팝업·독립 페이지) 언어 전환을 JSON 값 + 고정 라벨 번역표로 처리할지 여부 (기본 켜짐)
  // 문제가 있으면 콘솔에서 window.JOB_POST_JSON_REFRESH = false 로 끄면 이전 HTML 갱신 방식으로 돌아간다.
  if (typeof window.JOB_POST_JSON_REFRESH === 'undefined') {
    window.JOB_POST_JSON_REFRESH = true;
  }
  // 인재 상세 팝업도 같은 방식 (문제 시 콘솔에서 window.HR_POST_JSON_REFRESH = false)
  if (typeof window.HR_POST_JSON_REFRESH === 'undefined') {
    window.HR_POST_JSON_REFRESH = true;
  }

  // 고정 라벨 바꾸기 (2b): data-field 밖의 텍스트 노드와 aria-label·title·alt·placeholder 속성에서
  // 글자가 map 의 키와 정확히 같으면 map 의 값으로 바꾼다. 앞뒤 공백은 그대로 둔다.
  function applyJobPostLabels(root, map) {
    if (!root || !map) return;
    var has = function (k) { return Object.prototype.hasOwnProperty.call(map, k); };

    var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null, false);
    var nodes = [];
    while (walker.nextNode()) nodes.push(walker.currentNode);
    nodes.forEach(function (n) {
      var p = n.parentNode;
      if (!p || !p.closest || p.closest('[data-field], script, style')) return; // DB 값 영역은 건드리지 않는다
      var m = n.nodeValue.match(/^(\s*)([\s\S]*?)(\s*)$/);
      if (m && m[2] !== '' && has(m[2])) {
        n.nodeValue = m[1] + map[m[2]] + m[3];
      }
    });

    var attrs = ['aria-label', 'title', 'alt', 'placeholder'];
    var els = root.querySelectorAll('[aria-label],[title],[alt],[placeholder]');
    for (var i = 0; i < els.length; i++) {
      for (var a = 0; a < attrs.length; a++) {
        var v = els[i].getAttribute(attrs[a]);
        if (v !== null && v !== '' && has(v)) els[i].setAttribute(attrs[a], map[v]);
      }
    }
  }

  // 공고 표시값(JSON, format=data)을 data-field 노드에 채운다 (화면 HTML·CSS·스크립트는 그대로)
  function applyJobPostFields(root, d) {
    Object.keys(d).forEach(function (key) {
      var val = d[key];
      if (key === 'sheets_html') return; // 바텀시트 HTML 은 아래 syncSheetsHtml 에서 따로 처리한다
      if (key === 'labels') {
        applyJobPostLabels(root, val); // 고정 라벨 번역표 (2b)
        return;
      }
      if (typeof val === 'boolean') {
        if (key === 'dday_closed') {
          var ddayEl = root.querySelector('[data-field="dday_txt"]');
          if (ddayEl) ddayEl.classList.toggle('is-closed', val);
        }
        return; // has_ben 은 섹션 구조에 쓰이므로 언어로 바뀌지 않는다
      }
      var el = root.querySelector('[data-field="' + key + '"]');
      if (!el) return; // 화면에 없는 값(1단계 키 등)은 건너뛴다
      if (key === 'dday_txt' || key === 'auto_notice_text') {
        el.style.display = (val === '') ? 'none' : ''; // 문구가 없으면 숨긴다
      }
      el.innerHTML = val; // 서버가 이스케이프한 값만 들어온다
    });
    // 길찾기 버튼이 쓰는 회사명 속성도 같이 맞춘다
    if (typeof d.comp_txt === 'string') {
      var routes = root.querySelectorAll('.jd-route');
      for (var r = 0; r < routes.length; r++) {
        routes[r].setAttribute('data-name', d.comp_txt);
      }
    }
  }

  // 상세 화면 공통: url(format=data 를 붙이지 않은 주소)의 표시값 JSON을 root 안에 채운다
  // root: 값을 채울 영역 (팝업 또는 독립 상세 페이지의 .jd-page). 실패하면 fallback(기존 HTML 갱신)을 부른다
  // onDone: JSON 적용이 끝났을 때 부른다
  window.refreshDetailPopupText = function (url, fallback, root, onDone) {
    var popup = root;
    if (!popup || !window.jQuery) {
      fallback();
      return;
    }
    $.ajax({
      url: url,
      data: { format: 'data' },
      cache: false,
      dataType: 'json'
    }).done(function (ret) {
      if (!ret || ret.code !== '00' || !ret.data) {
        fallback();
        return;
      }
      applyJobPostFields(popup, ret.data);
      var done = function () { if (typeof onDone === 'function') onDone(); };
      // 공고: JSON 에 바텀시트 HTML(sheets_html)이 같이 오므로 추가 요청 없이 글자만 맞춘다
      if (typeof ret.data.sheets_html === 'string') {
        window.syncSheetsHtml(popup, ret.data.sheets_html);
        done();
        return;
      }
      // 인재 등 sheets_html 이 없는 경우: 같은 주소를 언어 재요청(lang_refresh=1)으로 받아 바텀시트 글자만 맞춘다
      var sheetUrl = url + (url.indexOf('?') === -1 ? '?' : '&') + 'lang_refresh=1';
      window.refreshSheets(sheetUrl, popup, 'popup', done);
    }).fail(function () {
      fallback();
    });
  };

  // 공고 상세 (기존 이름 유지)
  window.refreshJobPostPopupText = function (rcIdx, fallback, root, onDone) {
    window.refreshDetailPopupText('/recruit/job_post/' + rcIdx, fallback, root || document.getElementById('jobPostPopup'), onDone);
  };

  // 열려 있는 인재·채용 상세 팝업의 내용만 새 언어로 바꾼다 (닫기·열기 없이 그 자리에서)
  // 팝업 HTML은 서버가 쿠키 언어로 그리므로, 열기 함수에 inPlace=true를 넘겨 다시 받아 끼운다
  // 열린 팝업을 갱신했으면 true를 돌려준다 (m_lang_switch.js 가 부른다)
  window.refreshOpenPostPopup = function () {
    var targets = [
      { popupId: 'hrPostPopup', inputName: 'ru_idx', openFn: 'openHrPostPopup' },
      { popupId: 'jobPostPopup', inputName: 'rc_idx', openFn: 'openJobPostPopup' }
    ];
    for (var i = 0; i < targets.length; i++) {
      var t = targets[i];
      var popup = document.getElementById(t.popupId);
      if (!popup || popup.getAttribute('data-state') !== 'open') continue;
      var input = popup.querySelector('input[name="' + t.inputName + '"]');
      var idx = input ? input.value : '';
      if (!idx || typeof window[t.openFn] !== 'function') return false;
      // 인재 팝업: JSON 표시값만 받아 채운다 (HR_POST_JSON_REFRESH). 실패하면 기존 HTML 갱신
      if (t.popupId === 'hrPostPopup' && window.HR_POST_JSON_REFRESH && typeof window.refreshDetailPopupText === 'function') {
        window.refreshDetailPopupText('/resume/hr_post/' + idx, function () { window[t.openFn](idx, true); }, popup);
        return true;
      }
      // 공고 팝업: JSON 표시값만 받아 채운다 (플래그가 켜진 경우). 실패하면 기존 HTML 갱신
      if (t.popupId === 'jobPostPopup' && window.JOB_POST_JSON_REFRESH && typeof window.refreshJobPostPopupText === 'function') {
        window.refreshJobPostPopupText(idx, function () { window[t.openFn](idx, true); });
        return true;
      }
      window[t.openFn](idx, true);
      return true;
    }
    return false;
  };

  // 팝업 언어 재요청 응답(HTML)의 스타일시트 link를 처리한다
  // 같은 CSS를 팝업 안에서 매번 다시 받지 않도록, 아직 문서 head에 없는 것만 head로 옮기고 HTML에서는 뺀다
  // (팝업 안에 있던 link는 innerHTML 교체 때 사라지므로 head에 두어야 스타일이 유지된다)
  // 새로 붙인 CSS가 모두 로드된 뒤에 onReady(html)을 부른다 (CSS·JS 없이 HTML만 보이는 깜빡임 방지)
  // 이미 붙어 있는 CSS만 있으면 바로 부른다
  window.hoistPopupStylesheets = function (html, onReady) {
    var tpl = document.createElement('template');
    tpl.innerHTML = html;
    var links = tpl.content.querySelectorAll('link[rel="stylesheet"]');
    var pending = [];
    for (var i = 0; i < links.length; i++) {
      var href = links[i].getAttribute('href') || '';
      var loaded = href && document.head.querySelector('link[rel="stylesheet"][href="' + href + '"]');
      if (href && !loaded) {
        document.head.appendChild(links[i]); // 처음 보는 CSS: head로 옮겨 한 번만 붙인다
        pending.push(links[i]);
      } else {
        links[i].parentNode.removeChild(links[i]); // 이미 붙어 있는 CSS: 다시 받지 않도록 뺀다
      }
    }
    var out = tpl.innerHTML;
    if (!pending.length) {
      onReady(out);
      return;
    }
    var finished = false;
    var left = pending.length;
    var finish = function () {
      if (finished) return;
      left--;
      if (left <= 0) {
        finished = true;
        onReady(out);
      }
    };
    pending.forEach(function (link) {
      link.addEventListener('load', finish);
      link.addEventListener('error', finish);
    });
    setTimeout(function () { // 응답이 오지 않아도 화면이 멈추지 않도록 안전 시간
      if (!finished) { finished = true; onReady(out); }
    }, 3000);
  };
})();
