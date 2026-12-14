/* 언어 전환 스위치(KO / 中文) 핵심 동작 — 모든 모바일 화면에서 로드 (_layout/basic.php)
   마크업: _partial/lang_switch.php / 모양: css/m_lang_switch.css
   상태(data-lang, aria-pressed)는 HTML 속성으로만 관리한다
   이 파일이 하는 일: 버튼 교체, 화면·상세·지도별 언어 규칙, X-Page-Lang 요청 헤더, 클릭 처리
   같이 로드되는 파일: m_lang_text.js(글자 옮기기), m_lang_detail.js(상세 팝업 갱신), m_lang_float.js(플로팅 숨김) */
(function () {
  'use strict';

  var moving = false; // 화면 이동 대기 중 다시 누르는 것을 막는 표시

  // 현재 언어 값 (첫 번째 스위치 기준)
  function currentLang() {
    var box = document.querySelector('.lang-switch, .lang-dropdown');
    return box ? box.getAttribute('data-lang') : '';
  }

  // 버튼 하나짜리 토글(플로팅·상세 상단·지도 상단)은 누른 뒤 버튼이 반대 언어 모양으로 바뀌어야 다음 누름이 먹는다
  // 서버는 처음 로드 때 버튼을 한 번만 그리므로, 여기서 버튼 내용과 값을 반대쪽(data-alt-*, <template>)과 맞바꾼다
  function flipSingleToggle(btn) {
    var box = btn.parentNode;
    // 플로팅 항목(a)은 data-count 를 버튼 자체에 가진다. 그 밖의 토글은 부모 틀의 값을 본다
    var count = btn.getAttribute('data-count') || (box ? box.getAttribute('data-count') : '');
    if (!box || count !== '1') return;
    var tpl = box.querySelector('template.lang-switch-alt');
    var altValue = btn.getAttribute('data-alt-value');
    if (!tpl || !altValue) return;

    var nowHtml = btn.innerHTML;          // 지금 보이는 언어 (눌러서 떠나는 쪽)
    var nowValue = btn.getAttribute('data-lang-value');
    var nowLang = btn.getAttribute('lang');

    btn.innerHTML = tpl.innerHTML;        // 반대 언어 모양으로 교체
    btn.setAttribute('data-lang-value', altValue);
    btn.setAttribute('lang', btn.getAttribute('data-alt-lang') || '');
    btn.setAttribute('data-alt-value', nowValue);
    btn.setAttribute('data-alt-lang', nowLang);
    tpl.innerHTML = nowHtml;              // 떠난 언어 모양은 다음 번 교체를 위해 보관
  }

  // 화면의 모든 스위치(헤더·플로팅·상세 상단·헤더 펼침 목록)를 같은 언어 상태로 맞춘다
  function syncBoxes(lang) {
    var boxes = document.querySelectorAll('.lang-switch, .lang-dropdown');
    for (var i = 0; i < boxes.length; i++) {
      boxes[i].setAttribute('data-lang', lang);
      var btns = boxes[i].querySelectorAll('.lang-switch-btn, .lang-dd-item');
      for (var j = 0; j < btns.length; j++) {
        btns[j].setAttribute('aria-pressed', btns[j].getAttribute('data-lang-value') === lang ? 'true' : 'false');
      }
    }
    // 펼침 목록의 현재 언어 글자: 고른 항목의 내용(국기+글자)을 그대로 복사한다 (서버가 만든 마크업)
    var cur = document.querySelector('.lang-dd-current');
    var src = document.querySelector('.lang-dd-item[data-lang-value="' + lang + '"]');
    if (cur && src) cur.innerHTML = src.innerHTML;
  }

  // 펼침 목록(헤더 3개 이상)을 모두 닫는다
  function closeDropdowns() {
    var boxes = document.querySelectorAll('.lang-dropdown');
    for (var i = 0; i < boxes.length; i++) {
      boxes[i].setAttribute('data-open', 'false');
      var ddBtn = boxes[i].querySelector('.lang-dd-btn');
      if (ddBtn) ddBtn.setAttribute('aria-expanded', 'false');
    }
  }

  // ---------- 화면 전용 언어 ----------
  // 쿠키 이름과 주소 패턴은 서버 i18n_helper.php :: site_lang_scope_rules() 가 정하고, basic.php 가 window.SITE_LANG_SCOPE_RULES 로 내려준다
  //  - detail(공고·인재 상세): 그 상세 전체에 적용 (공고 A에서 中文을 고르면 공고 B·C 상세도 中文. 목록 화면은 그대로)
  //  - map(지도 화면): 그 지도 화면에만 적용
  // 모두 path=/ 세션 쿠키. 전역 언어를 바꾸면 이 쿠키를 모두 지운다 (SCOPE_COOKIES)
  var SCOPE_RULES = window.SITE_LANG_SCOPE_RULES || {};
  var SCOPE_KEYS = Object.keys(SCOPE_RULES);
  var SCOPE_COOKIES = SCOPE_KEYS.map(function (k) { return SCOPE_RULES[k].cookie; });

  // 지금 주소에 맞는 규칙 키 (type 을 주면 그 종류만 본다). 맞는 규칙이 없으면 ''
  function scopeKeyForPath(type) {
    for (var i = 0; i < SCOPE_KEYS.length; i++) {
      var rule = SCOPE_RULES[SCOPE_KEYS[i]];
      if (type && rule.type !== type) continue;
      if (new RegExp(rule.path_re).test(location.pathname)) return SCOPE_KEYS[i];
    }
    return '';
  }

  // 누른 스위치의 언어 적용 범위 (전역 전환이면 null)
  //  - { type: 'detail', cookie, popup }: 공고·인재 상세 (목록·지도 위 상세 팝업, 상세 페이지)
  //  - { type: 'page', cookie }: 지도 화면 자체의 스위치
  function langScope(btn) {
    var popupEl = btn && btn.closest ? btn.closest('#jobPostPopup, #hrPostPopup') : null;
    // 팝업은 열린 요소로 종류를 정한다 (목록 주소에서 열려도 공고·인재 중 어느 쪽인지 알아야 하므로 주소로는 못 정함)
    var kind = popupEl ? (popupEl.id === 'jobPostPopup' ? 'job' : 'hr') : scopeKeyForPath('detail');
    if (kind) {
      return { type: 'detail', cookie: SCOPE_RULES[kind].cookie, popup: !!popupEl };
    }
    var mapKey = scopeKeyForPath('map');
    if (mapKey) return { type: 'page', cookie: SCOPE_RULES[mapKey].cookie };
    return null;
  }

  // 지금 열려 있는 상세 팝업 (없으면 null)
  function openDetailPopup() {
    return document.querySelector('#jobPostPopup[data-state="open"], #jobPostPopup[data-state="opening"], #hrPostPopup[data-state="open"], #hrPostPopup[data-state="opening"]');
  }

  // 상세 팝업의 지금 언어: 팝업 안 언어 버튼의 data-alt-value (버튼을 누를 때마다 flipSingleToggle 이 맞춰 둔다)
  function popupLang(popup) {
    var b = popup ? popup.querySelector('.lang-action-item[data-alt-value], .lang-switch-btn[data-alt-value]') : null;
    var v = b ? b.getAttribute('data-alt-value') : '';
    return /^(ko|zh)$/.test(v) ? v : '';
  }

  // 서버에 X-Page-Lang 으로 보낼 "지금 보고 있는 화면 언어" ('' 이면 헤더 없음 → 서버는 전역 언어)
  //  1) 상세 팝업이 열려 있으면 그 팝업 언어 (팝업 안에서 누른 지원·스크랩 등의 응답 문구가 팝업 언어를 따르도록)
  //  2) 독립 상세 페이지·지도 화면이면 그 화면 언어(window.__pageLang)
  function requestLang() {
    var l = popupLang(openDetailPopup());
    return l || window.__pageLang || '';
  }

  // 화면 전용 언어를 쓰는 화면(독립 상세 페이지·지도)은 서버가 그린 언어로 시작한다
  if (scopeKeyForPath()) {
    window.__pageLang = document.documentElement.lang === 'zh-CN' ? 'zh' : 'ko';
  }

  // 같은 사이트로 보내는 jQuery AJAX에 지금 화면 언어를 X-Page-Lang 헤더로 붙인다 (서버 i18n_helper.php :: site_lang_scoped)
  // 지원·스크랩(*_proc), 지도 핀·카드 목록처럼 화면 주소가 아닌 다른 주소로 가는 요청도 그 화면 언어로 답하게 하기 위함
  if (window.jQuery) {
    window.jQuery(document).ajaxSend(function (e, xhr, opts) {
      var lang = requestLang();
      if (!lang) return;
      var url = opts && opts.url ? String(opts.url) : '';
      // 외부 주소로는 화면 언어를 보내지 않는다
      var sameSite = !/^([a-z][a-z0-9+.-]*:)?\/\//i.test(url) || url.indexOf(location.origin + '/') === 0;
      if (sameSite) xhr.setRequestHeader('X-Page-Lang', lang);
    });
  }

  // 상세 팝업이 열려 있는 동안 JS 문구(t)도 팝업 언어를 따르고, 닫히면 밑 화면(목록·지도) 언어로 되돌린다
  var baseI18nLang = null; // 팝업이 열리기 전 화면 언어 (팝업이 없으면 null)
  function syncPopupI18n() {
    var l = popupLang(openDetailPopup());
    if (l) {
      if (baseI18nLang === null) baseI18nLang = window.I18N_LANG;
      window.I18N_LANG = l;
    } else if (baseI18nLang !== null) {
      window.I18N_LANG = baseI18nLang;
      baseI18nLang = null;
    }
  }
  if (window.MutationObserver && document.body) {
    // 팝업 열림·닫힘(data-state 변화)만 본다
    new MutationObserver(syncPopupI18n).observe(document.body, {
      subtree: true,
      attributes: true,
      attributeFilter: ['data-state']
    });
  }

  // 펼침 목록: 현재 언어 버튼을 누르면 열고 닫는다, 바깥을 누르면 닫는다
  document.addEventListener('click', function (e) {
    var ddBtn = e.target && e.target.closest ? e.target.closest('.lang-dd-btn') : null;
    if (ddBtn) {
      var box = ddBtn.parentNode;
      var willOpen = box.getAttribute('data-open') !== 'true';
      closeDropdowns();
      box.setAttribute('data-open', willOpen ? 'true' : 'false');
      ddBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      return;
    }
    if (!(e.target && e.target.closest && e.target.closest('.lang-dropdown'))) closeDropdowns();
  }, false);

  // Esc 키로 펼침 목록을 닫는다
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' || e.key === 'Esc') closeDropdowns();
  });

  // 어떤 스위치든 누르면 처리 (이벤트 위임: 상세 팝업 안에 새로 그려진 스위치도 동작)
  document.addEventListener('click', function (e) {
    var btn = e.target && e.target.closest ? e.target.closest('.lang-switch-btn, .lang-dd-item, .lang-action-item') : null;
    if (!btn) return;
    if (btn.tagName === 'A') e.preventDefault(); // 플로팅 항목은 링크(href="#")라 페이지 이동을 막는다
    if (moving) return;

    // 언어 코드는 짧은 영문 소문자만 허용 (사용 가능 여부는 서버가 버튼을 그릴 때 이미 정한다)
    var nextLang = btn.getAttribute('data-lang-value') || '';
    if (!/^[a-z]{2}$/.test(nextLang)) return;
    // 상세 화면·지도 화면의 스위치는 그 화면 언어만 바꾼다: 현재 언어도 버튼 기준으로 본다
    var scope = langScope(btn);
    var nowLang = scope ? (btn.getAttribute('data-alt-value') || '') : currentLang();
    if (nextLang === nowLang) {
      closeDropdowns(); // 이미 고른 언어를 다시 눌러도 펼침 목록은 닫는다
      return;
    }

    flipSingleToggle(btn);
    if (scope && scope.popup) {
      // 팝업 안 스위치: 팝업이 열려 있는 동안만 JS 문구가 새 언어를 따른다 (닫으면 밑 화면 언어로 돌아감)
      syncPopupI18n();
    } else {
      // JS가 그린 문구(t 번역)가 새 언어를 따르도록 화면 언어를 먼저 바꾼다
      window.I18N_LANG = nextLang === 'zh' ? 'zh' : 'ko';
    }
    // 독립 상세 페이지: 이후 이 화면에서 보내는 요청(지원·스크랩 등)도 새 언어로 답하도록 (X-Page-Lang)
    if (scope && scope.type === 'detail' && !scope.popup) window.__pageLang = nextLang;
    if (!scope || scope.type === 'page') {
      syncBoxes(nextLang);
      // 화면 전체 언어가 바뀌었음을 알린다 (m_list_v2.js 등이 다시 그린다)
      window.dispatchEvent(new CustomEvent('site-lang-change', { detail: nextLang }));
    }
    // KO로 바뀌면 data-hide-when-ko 가 붙은 스위치(job_map·hr_map 상단)를 바로 숨긴다 (서버 렌더 규칙과 같은 결과)
    // 누른 스위치와 같은 화면(같은 팝업 안 / 팝업 밖)의 것만 숨긴다: 지도 위 상세 팝업에서 KO를 눌러도 지도 상단 스위치는 남는다
    if (nextLang === 'ko') {
      var ownPopup = btn.closest ? btn.closest('#jobPostPopup, #hrPostPopup') : null;
      var hideEls = document.querySelectorAll('[data-hide-when-ko="true"]');
      for (var h = 0; h < hideEls.length; h++) {
        var elPopup = hideEls[h].closest ? hideEls[h].closest('#jobPostPopup, #hrPostPopup') : null;
        if (elPopup === ownPopup) hideEls[h].style.display = 'none';
      }
    }
    closeDropdowns();
    if (scope && scope.type === 'detail') {
      // 전역 site_lang 쿠키와 목록은 건드리지 않고, 공고(인재) 상세 화면 언어만 세션 동안 기록한다
      document.cookie = scope.cookie + '=' + nextLang + '; path=/; SameSite=Lax';
      if (scope.popup) {
        window.refreshOpenPostPopup(); // 팝업이면 팝업 글자만 새 언어로 받는다 (목록은 갱신하지 않음)
        return;
      }
      if (typeof window.onLangSwitch === 'function') {
        // 상세 페이지 자체: 본문과 바텀시트를 새 언어로 받는다
        var detailSheetUrl = location.pathname + (location.search ? location.search + '&' : '?') + 'lang_refresh=1';
        window.refreshSheets(detailSheetUrl, document, 'page');
        try { window.onLangSwitch(nextLang, function () {}); } catch (err) {}
        return;
      }
      location.reload();
      return;
    }
    if (scope && scope.type === 'page') {
      // 지도 화면: 전역 언어는 그대로 두고 이 지도 화면 언어만 바꾼다
      // 이후 지도에서 보내는 AJAX(카드 목록·상세 팝업)는 X-Page-Lang 헤더로 이 언어를 따른다
      document.cookie = scope.cookie + '=' + nextLang + '; path=/; SameSite=Lax';
      window.__pageLang = nextLang;
    } else {
      // 전역 언어를 바꾸면 화면 전용 언어(공고·인재 상세, 지도)를 모두 지운다 (남아 있으면 그 화면이 새 전역 언어를 가려 버린다)
      for (var c = 0; c < SCOPE_COOKIES.length; c++) {
        document.cookie = SCOPE_COOKIES[c] + '=; path=/; max-age=0';
      }
      document.cookie = 'site_lang=' + nextLang + '; path=/; max-age=31536000';
      // 외국어를 고르면 기억해 둔다 (한국어로 돌아간 뒤에도 그 외국어 버튼을 다시 보여주기 위함)
      if (nextLang !== 'ko') {
        document.cookie = 'site_lang_pref=' + nextLang + '; path=/; max-age=31536000';
      }
    }

    // 목록 교체 화면(job_list / hr_list / job_map / hr_map)은 새로고침 없이 카드만 새 언어로 바꾼다
    // 연타를 막지 않는다: 각 onLangSwitch 가 이전 요청을 취소하므로 마지막에 누른 언어가 남는다
    if (typeof window.onLangSwitch === 'function') {
      // 바텀시트와 목록 밖 조각(onLangSwitch 안)은 같은 주소를 받으므로 한 묶음으로 실행해 한 번만 받는다 (m_lang_text.js)
      window.runLangBatch(function () {
        // 페이지에 놓인 바텀시트(메뉴·로그인 안내 등)도 새 언어로 맞춘다 (새로고침 없이 바뀌는 화면이라 따로 받아야 한다)
        // 주소의 화면 기준 쿼리(목록의 desc_seed 등)는 페이지가 langPageExtra 로 알려 준다 (글자 조각과 같은 주소가 되도록)
        var extra = (typeof window.langPageExtra === 'function') ? window.langPageExtra() : '';
        window.refreshSheets(window.langPageUrl(extra), document, 'page');
        // 상세 팝업이 열려 있으면 팝업 글자만 새 언어로 받는다 (목록·페이지 조각 요청은 보내지 않음)
        // 목록 갱신은 팝업을 닫을 때 한 번만 한다 (job_list.php 의 __closeJobPostPopupNow 가 __listLangPending 을 본다)
        if (window.refreshOpenPostPopup()) {
          window.__listLangPending = nextLang;
          return;
        }
        window.__listLangPending = null;
        try {
          window.onLangSwitch(nextLang, function () {}); // 완료 콜백은 잠금을 쓰지 않으므로 할 일 없음
        } catch (err) {}
      });
      return;
    }

    // 그 밖의 화면: 새로고침 중 다시 눌려 꼬이지 않도록 잠근 뒤, 보던 자리를 기억해 두고 새로고침 (민트 배경이 미끄러지는 모습이 보이도록 잠시 후)
    moving = true;
    if (typeof window.onBeforeLangSwitch === 'function') {
      try {
        window.onBeforeLangSwitch();
      } catch (err) {}
    }
    setTimeout(function () {
      if (/^\/zh(\/|$)/.test(location.pathname)) {
        // /zh 링크로 들어온 화면: /zh 주소는 서버가 쿠키를 다시 zh 로 바꾸므로 /zh 를 뗀 주소로 이동
        var basePath = location.pathname.replace(/^\/zh(?=\/|$)/, '') || '/';
        location.replace(basePath + location.search + location.hash);
      } else {
        location.reload();
      }
    }, 250);
  }, false);
})();
