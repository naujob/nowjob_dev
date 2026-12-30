/* 제안할 공고 고르기 패널 (인재 상세의 "제안하기") — PC·모바일 공용
   마크업: application/shop/views/web/_partial/propose_picker.php
   모양  : resource/shop/web/css/nv_propose_picker.css
   서버  : /resume_proc/propose_recruit_list (공고 번호 최신순 20건씩 + 공고명 검색)

   하는 일
   - 패널을 처음 열 때 첫 20건을 받는다 (페이지 진입 때는 아무것도 받지 않는다)
   - 목록을 끝까지 내리면 다음 20건을 이어 받는다
   - 검색 칸에 입력하면 처음부터 다시 받는다

   상태는 패널의 data-* 속성으로 둔다 (CSS가 그 값으로 보이고 숨긴다)
   - data-list-state : idle / loading / loaded / error
   - data-empty      : none / all(등록된 공고 없음) / search(검색 결과 없음)
   - data-more       : true(아래로 더 있음) / false

   공고 한 줄(.pp-row)의 상태
   - data-proposed   : true(이 인재에게 이미 제안을 보낸 공고 → "이미 제안" 표시)

   제공: window.ProposePicker.open(panel, onReady), window.ProposePicker.markProposed(panel, rc_idx)
   모바일 상세는 팝업으로 여러 번 불러오므로, 이 파일이 다시 실행돼도 이벤트를 한 번만 건다 */
(function () {
  'use strict';

  if (window.ProposePicker) return;

  var LIST_URL = '/resume_proc/propose_recruit_list'; // 공고 목록 요청 주소
  var REQUEST_TIMEOUT = 10000;                         // 응답을 기다리는 시간(ms)
  var SEARCH_DELAY = 300;                              // 입력이 멈춘 뒤 검색을 보내기까지(ms)
  var NEAR_BOTTOM = 120;                               // 바닥에서 이만큼(px) 남으면 다음 묶음을 받는다

  // 번역 함수(i18n-core.js)가 없는 화면에서도 동작하도록 감싼다
  function tr(text) {
    return (typeof window.t === 'function') ? window.t(text) : text;
  }

  // 패널마다 따로 두는 값: 마지막으로 받은 공고 번호, 검색어, 진행 중인 요청, 요청 순번, 그린 공고 번호, 목록을 받은 언어
  function stateOf(panel) {
    if (!panel.__pp) {
      panel.__pp = { lastIdx: 0, keyword: '', xhr: null, seq: 0, ready: false, seen: {}, timer: null, lang: '' };
    }
    return panel.__pp;
  }

  // 지금 화면 언어 ('zh' | 'ko'). i18n-core.js 의 window.I18N_LANG 을 따른다 (언어 전환 시 m_lang_switch.js 가 바꾼다)
  function currentLang() {
    return window.I18N_LANG === 'zh' ? 'zh' : 'ko';
  }

  // 요소가 들어 있는 패널을 찾는다
  function panelOf(el) {
    return el && el.closest ? el.closest('.pp-panel') : null;
  }

  // 숫자에 천 단위 쉼표를 넣는다 (1298 → 1,298)
  function withComma(n) {
    return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }

  // 공고 한 줄에 "이미 제안" 표시와 재제안 가능 시각(waitText)을 붙인다. 상태는 줄(label)의 data-proposed 로 둔다
  // label: 줄(.pp-row), text: 글자 묶음(.pp-tx), waitText: 서버가 만든 안내 문구 (없으면 생략)
  // sentText: 서버가 만든 "언제 보냈는지" 문구 (없으면 생략). 재제안 안내보다 먼저 보여준다
  function setProposed(label, text, waitText, sentText) {
    if (!label || !text || label.getAttribute('data-proposed') === 'true') return;
    label.setAttribute('data-proposed', 'true');
    var badge = document.createElement('em');
    badge.className = 'pp-done';
    badge.textContent = tr('이미 제안');
    text.appendChild(badge);
    if (sentText) {
      var sent = document.createElement('span');
      sent.className = 'pp-wait pp-sent';
      sent.textContent = sentText;
      text.appendChild(sent);
    }
    if (waitText) {
      var wait = document.createElement('span');
      wait.className = 'pp-wait';
      wait.textContent = waitText;
      text.appendChild(wait);
    }
  }

  // 공고 한 줄을 만든다. 공고 이름은 글자로만 넣는다 (태그로 해석하지 않음)
  // 줄 전체가 label 이라 어디를 눌러도 그 공고가 선택된다
  function buildRow(row) {
    var li = document.createElement('li');
    var label = document.createElement('label');
    label.className = 'pp-row';

    var radio = document.createElement('input');
    radio.type = 'radio';
    radio.className = 'pp-radio';
    radio.name = 'chk_request[]';
    radio.value = row.rc_idx;
    radio.setAttribute('data-rc_name', row.rc_name == null ? '' : row.rc_name);

    var card = document.createElement('span');
    card.className = 'pp-card';
    var check = document.createElement('span');
    check.className = 'pp-chk';
    var text = document.createElement('span');
    text.className = 'pp-tx';
    var name = document.createElement('b');
    name.className = 'pp-nm';
    name.textContent = row.rc_name == null ? '' : row.rc_name;
    var period = document.createElement('i');
    period.className = 'pp-dt';
    period.textContent = row.period || '';

    text.appendChild(name);
    text.appendChild(period);
    // 이 인재에게 이미 제안을 보낸 공고면 표시를 붙인다 (고를 수는 있고, 보내면 다시 제안 안내가 나온다)
    if (row.proposed) setProposed(label, text, row.proposed_text, row.proposed_sent_text);
    card.appendChild(check);
    card.appendChild(text);
    label.appendChild(radio);
    label.appendChild(card);
    li.appendChild(label);
    return li;
  }

  // 받은 묶음을 목록에 그린다. reset 이면 목록을 비우고 처음부터 그린다
  function render(panel, data, reset) {
    var s = stateOf(panel);
    var listEl = panel.querySelector('.pp-list');
    var bodyEl = panel.querySelector('.pp-b');
    var rows = data.list || [];

    if (reset) {
      listEl.textContent = '';
      s.seen = {};
      if (bodyEl) bodyEl.scrollTop = 0;
    }

    var frag = document.createDocumentFragment();
    for (var i = 0; i < rows.length; i++) {
      var key = String(rows[i].rc_idx);
      // 이어 받는 사이 공고가 새로 등록돼도 같은 공고를 두 번 그리지 않는다
      if (!rows[i].rc_idx || s.seen[key]) continue;
      s.seen[key] = true;
      frag.appendChild(buildRow(rows[i]));
    }
    listEl.appendChild(frag);

    if (data.last_idx) s.lastIdx = data.last_idx;
    panel.setAttribute('data-more', data.has_more ? 'true' : 'false');

    if (reset) {
      // 전체 건수는 첫 묶음에만 온다
      var countEl = panel.querySelector('.pp-n');
      if (countEl) countEl.textContent = (typeof data.total === 'number' && data.total > 0) ? withComma(data.total) : '';
      panel.setAttribute('data-empty', listEl.children.length > 0 ? 'none' : (s.keyword === '' ? 'all' : 'search'));
    }
  }

  // 목록이 짧아 스크롤이 생기지 않으면 다음 묶음을 바로 받는다 (스크롤로는 더 받을 방법이 없으므로)
  function fillIfShort(panel) {
    var bodyEl = panel.querySelector('.pp-b');
    if (!bodyEl || bodyEl.clientHeight === 0) return;
    if (panel.getAttribute('data-more') !== 'true') return;
    if (bodyEl.scrollHeight <= bodyEl.clientHeight + NEAR_BOTTOM) load(panel, false);
  }

  /**
   * 공고 묶음을 받는다
   * @param {Element}  panel  패널
   * @param {boolean}  reset  true 면 처음부터(검색·첫 열기), false 면 이어 받기(스크롤)
   * @param {Function} onDone 끝난 뒤 한 번 부른다: onDone(성공 여부, 서버 안내 문구)
   */
  function load(panel, reset, onDone) {
    var s = stateOf(panel);
    // 받던 도중 언어가 바뀌었으면 이어 받기도 처음부터 다시 받는다 (앞 묶음과 뒤 묶음의 언어가 섞이지 않도록)
    if (!reset && s.lang !== currentLang()) reset = true;
    if (reset) {
      // 앞선 요청은 버린다 (검색어를 빠르게 바꿀 때 옛 응답이 뒤늦게 덮어쓰지 않도록)
      if (s.xhr) s.xhr.abort();
      s.lastIdx = 0;
      s.lang = currentLang(); // 이 목록을 받는 시점의 화면 언어
    } else if (panel.getAttribute('data-list-state') === 'loading') {
      return; // 이어 받는 중에는 또 받지 않는다
    }

    var seq = ++s.seq;
    panel.setAttribute('data-list-state', 'loading');

    function fail(msg) {
      panel.setAttribute('data-list-state', 'error');
      if (onDone) onDone(false, msg);
    }

    s.xhr = window.jQuery.ajax({
      type: 'POST',
      url: LIST_URL,
      dataType: 'json',
      timeout: REQUEST_TIMEOUT,
      // ru_idx: 지금 보고 있는 인재의 이력서 번호 (패널의 data-ru_idx). 공고마다 "이미 제안" 여부를 받는 데 쓴다
      data: { last_idx: s.lastIdx, keyword: s.keyword, ru_idx: panel.getAttribute('data-ru_idx') || '' }
    }).done(function (ret) {
      if (seq !== s.seq) return; // 더 나중 요청이 있으면 이 응답은 버린다
      if (!ret || ret.code != '00' || !ret.data) {
        fail(ret && ret.msg);
        return;
      }
      try {
        render(panel, ret.data, reset);
      } catch (err) {
        fail();
        return;
      }
      panel.setAttribute('data-list-state', 'loaded');
      s.ready = true;
      if (onDone) onDone(true);
      fillIfShort(panel);
    }).fail(function (xhr, status) {
      if (seq !== s.seq || status === 'abort') return;
      fail();
    });
  }

  // 검색어가 바뀌었으면 처음부터 다시 받는다
  function search(panel, input) {
    var s = stateOf(panel);
    var keyword = (input.value || '').replace(/^\s+|\s+$/g, '');
    if (keyword === s.keyword) return;
    s.keyword = keyword;
    load(panel, true);
  }

  // ---------- 이벤트 (문서에 한 번만 건다. 나중에 들어온 패널도 그대로 동작한다) ----------

  // 검색 칸: 입력이 잠깐 멈추면 검색한다
  document.addEventListener('input', function (e) {
    if (!e.target.classList || !e.target.classList.contains('pp-q')) return;
    var panel = panelOf(e.target);
    if (!panel) return;
    var s = stateOf(panel);
    var input = e.target;
    clearTimeout(s.timer);
    s.timer = setTimeout(function () { search(panel, input); }, SEARCH_DELAY);
  });

  // 검색 칸: Enter 는 기다리지 않고 바로 검색한다 (한글 조합 중의 Enter 는 넘긴다)
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' || e.isComposing) return;
    if (!e.target.classList || !e.target.classList.contains('pp-q')) return;
    e.preventDefault();
    var panel = panelOf(e.target);
    if (!panel) return;
    clearTimeout(stateOf(panel).timer);
    search(panel, e.target);
    e.target.blur(); // 모바일 키보드를 내린다
  });

  // 검색어 지우기(x): 입력 칸을 비우고 전체 목록을 처음부터 다시 받는다
  document.addEventListener('click', function (e) {
    var btn = e.target.closest ? e.target.closest('.pp-clear') : null;
    if (!btn) return;
    e.preventDefault(); // 버튼이 label 안에 있으므로 label 기본 동작과 겹치지 않게 한다
    var panel = panelOf(btn);
    var input = panel ? panel.querySelector('.pp-q') : null;
    if (!input) return;
    input.value = '';
    clearTimeout(stateOf(panel).timer); // 기다리던 검색은 취소한다
    search(panel, input);
    input.focus();                      // 바로 이어서 입력할 수 있게 한다
  });

  // 다시 시도: 그려 둔 목록이 있으면 이어 받고, 없으면 처음부터 받는다
  document.addEventListener('click', function (e) {
    if (!e.target.classList || !e.target.classList.contains('pp-retry')) return;
    var panel = panelOf(e.target);
    if (!panel) return;
    load(panel, panel.querySelector('.pp-list').children.length === 0);
  });

  // 목록을 바닥 가까이 내리면 다음 묶음을 받는다
  // scroll 은 위로 전달되지 않으므로 문서에서 캡처 단계로 받는다. 스크롤되는 요소는 .pp-b 다
  document.addEventListener('scroll', function (e) {
    var bodyEl = e.target;
    if (!bodyEl.classList || !bodyEl.classList.contains('pp-b')) return;
    var panel = panelOf(bodyEl);
    if (!panel) return;
    if (panel.getAttribute('data-more') !== 'true' || panel.getAttribute('data-list-state') !== 'loaded') return;
    if (bodyEl.scrollTop + bodyEl.clientHeight >= bodyEl.scrollHeight - NEAR_BOTTOM) load(panel, false);
  }, true);

  window.ProposePicker = {
    /**
     * 방금 제안을 보낸 공고 줄에 "이미 제안" 표시를 붙인다 (화면에 그대로 머무르는 모바일에서 쓴다)
     * @param {Element} panel  패널 (.pp-panel)
     * @param {string|number} rc_idx 제안을 보낸 공고 번호
     */
    markProposed: function (panel, rc_idx) {
      if (!panel) return;
      var radios = panel.querySelectorAll('.pp-radio');
      for (var i = 0; i < radios.length; i++) {
        if (String(radios[i].value) !== String(rc_idx)) continue;
        var label = radios[i].closest('.pp-row');
        setProposed(label, label ? label.querySelector('.pp-tx') : null);
      }
    },

    /**
     * 패널을 열 준비를 한다. 목록이 준비되면 onReady 를 부른다 (여기서 패널을 여는 것은 화면 쪽 몫)
     * 처음이면 첫 묶음을 받은 뒤에, 이미 받았으면 바로 부른다. 처음 받기에 실패하면 안내만 띄우고 열지 않는다
     * @param {Element}  panel   패널 (.pp-panel)
     * @param {Function} onReady 목록이 준비된 뒤 실행할 함수
     */
    open: function (panel, onReady) {
      if (!panel) return;
      var s = stateOf(panel);
      // 받아 둔 목록이 지금 언어와 같을 때만 그대로 쓴다 (언어를 바꿨으면 새 언어로 다시 받는다)
      if (s.ready && s.lang === currentLang()) {
        onReady();
        return;
      }
      if (panel.getAttribute('data-list-state') === 'loading') return; // 받는 중에 또 누른 경우

      load(panel, true, function (ok, msg) {
        if (ok) {
          onReady();
          return;
        }
        panel.setAttribute('data-list-state', 'idle');
        var text = msg || tr('공고 목록을 불러오지 못했습니다.');
        if (typeof window.commonAlert === 'function') window.commonAlert(text, function () {});
      });
    }
  };
})();
