/* 통화 기록 (인재 상세의 "전화하기" 아래 "최근 통화" 한 줄) — PC·모바일 공용
   마크업 : application/shop/views/web/_partial/resume_call_history.php (.js-call-history)
   모양   : resource/shop/web/css/nv_propose_picker.css 의 "통화 기록" 부분
   서버   : POST /resume_proc/call_history (ru_idx) → data { visible, line_date, items[], more }
   날짜와 문구는 서버(data_helper.php :: buildResumeCallHistory)가 완성해서 보낸다. 이 파일은 받은 값을 그리기만 한다.

   한 줄(.js-call-history)의 상태는 data-* 속성으로 둔다
   - data-visible : true / false (통화 기록이 없으면 false → 숨김)
   - data-loading : true / false (내역을 받는 중)

   제공 (window.ResumeCallHistory)
   - markCalled()   : 전화하기로 번호를 받은 직후에 부른다. 통화를 마치고 화면으로 돌아오면 한 줄을 한 번 새로 받는다
   - refresh(ruIdx) : 한 줄의 날짜와 보임 여부를 새로 받는다

   모바일 상세는 팝업으로 여러 번 불러오므로, 이 파일이 다시 실행돼도 이벤트를 한 번만 건다 */
(function () {
  'use strict';

  if (window.ResumeCallHistory) return;

  var CALL_HISTORY_URL = '/resume_proc/call_history'; // 통화 기록 요청 주소
  var REQUEST_TIMEOUT = 10000;                        // 응답을 기다리는 시간(ms)
  var LINE_SELECTOR = '.js-call-history';             // 최근 통화 한 줄
  var DATE_SELECTOR = '.js-call-history-date';        // 한 줄 안의 날짜 칸

  // 전화하기를 누른 뒤 아직 한 줄을 새로 받지 않았는지 (화면으로 돌아올 때 한 번만 받기 위한 표시)
  var refreshPending = false;

  // 번역 함수(i18n-core.js)가 없는 화면에서도 동작하도록 감싼다
  function tr(text) {
    return (typeof window.t === 'function') ? window.t(text) : text;
  }

  // 글자를 태그로 해석하지 않도록 바꾼다
  function esc(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function noop() {}

  // 통화 기록 요청 (comAjax 는 성공 시 열려 있는 팝업을 모두 지우므로 쓰지 않는다)
  function requestHistory(ruIdx) {
    return $.ajax({
      type: 'POST',
      url: CALL_HISTORY_URL,
      data: { ru_idx: ruIdx },
      dataType: 'json',
      timeout: REQUEST_TIMEOUT
    });
  }

  // 팝업 HTML: 제목 + 통화별 한 줄(날짜·시각, 통화 시간 또는 부재중)
  function buildHistoryHtml(data) {
    var items = (data && data.items) ? data.items : [];
    var html = '<div class="ph">';
    html += '<p class="ph-title">' + esc(tr('통화 기록')) + '</p>';

    if (!items.length) {
      html += '<p class="ph-note">' + esc(tr('통화 기록이 없습니다.')) + '</p></div>';
      return html;
    }

    html += '<div class="ph-groups">';
    items.forEach(function (item) {
      html += '<div class="ch-row">';
      html += '<span class="ch-date">' + esc(item.date_text) + '</span>';
      html += '<span class="ch-status" data-connected="' + (item.connected ? 'true' : 'false') + '">' + esc(item.status_text) + '</span>';
      html += '</div>';
    });
    html += '</div>';

    if (data.more) {
      html += '<p class="ph-note">' + esc(tr('최근 30건만 표시됩니다.')) + '</p>';
    }
    html += '</div>';
    return html;
  }

  // 받은 값으로 한 줄의 날짜와 보임 여부를 고친다 (같은 이력서의 한 줄만)
  function applyLine(ruIdx, data) {
    var lines = document.querySelectorAll(LINE_SELECTOR);
    for (var i = 0; i < lines.length; i++) {
      var line = lines[i];
      if (String(line.getAttribute('data-ru_idx')) !== String(ruIdx)) continue;
      var dateEl = line.querySelector(DATE_SELECTOR);
      if (dateEl) dateEl.textContent = (data && data.line_date) ? data.line_date : '';
      line.setAttribute('data-visible', (data && data.visible) ? 'true' : 'false');
    }
  }

  // 한 줄을 누르면 통화 기록을 받아 팝업으로 보여준다
  function onLineClick(e) {
    var line = e.target && e.target.closest ? e.target.closest(LINE_SELECTOR) : null;
    if (!line) return;
    e.preventDefault();
    e.stopPropagation();

    if (line.getAttribute('data-loading') === 'true') return; // 받는 중에는 다시 보내지 않는다
    line.setAttribute('data-loading', 'true');

    var ruIdx = line.getAttribute('data-ru_idx') || '';
    var failText = tr('통화 기록을 불러오지 못했습니다.');

    requestHistory(ruIdx).done(function (ret) {
      try {
        if (ret && ret.code == '00' && ret.data) {
          applyLine(ruIdx, ret.data); // 팝업을 열 때 받은 최신 값으로 한 줄도 맞춘다
          commonAlert(buildHistoryHtml(ret.data), noop);
        } else {
          commonAlert(esc((ret && ret.msg) || failText), noop);
        }
      } catch (err) {
        commonAlert(esc(failText), noop);
      }
    }).fail(function () {
      commonAlert(esc(failText), noop);
    }).always(function () {
      line.setAttribute('data-loading', 'false');
    });
  }

  // 한 줄만 조용히 새로 받는다 (실패해도 알리지 않는다: 화면에 보이는 값은 그대로 둔다)
  function refresh(ruIdx) {
    if (!ruIdx) return;
    requestHistory(ruIdx).done(function (ret) {
      try {
        if (ret && ret.code == '00' && ret.data) applyLine(ruIdx, ret.data);
      } catch (err) {}
    });
  }

  // 전화하기로 번호를 받은 직후: 통화를 마치고 돌아올 때 한 줄을 새로 받도록 표시해 둔다
  function markCalled() {
    refreshPending = true;
  }

  // 통화 앱에서 화면으로 돌아왔을 때: 전화하기를 누른 적이 있으면 보이는 한 줄을 한 번 새로 받는다
  // (통화 기록은 통화가 끝난 뒤 비즈콜이 보내 주므로, 전화하기를 누르지 않은 화면에서는 요청하지 않는다)
  function onVisibilityChange() {
    if (document.visibilityState !== 'visible' || !refreshPending) return;
    refreshPending = false;
    var seen = {};
    var lines = document.querySelectorAll(LINE_SELECTOR);
    for (var i = 0; i < lines.length; i++) {
      var ruIdx = lines[i].getAttribute('data-ru_idx') || '';
      if (!ruIdx || seen[ruIdx]) continue;
      seen[ruIdx] = true;
      refresh(ruIdx);
    }
  }

  document.addEventListener('click', onLineClick);
  document.addEventListener('visibilitychange', onVisibilityChange);

  window.ResumeCallHistory = {
    markCalled: markCalled,
    refresh: refresh
  };
}());
