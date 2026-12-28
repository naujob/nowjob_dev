/* 제안·지원 이력과 전화 시도 내역 안내 (인재 상세·공고 상세) — PC·모바일 공용
   모양  : resource/shop/web/css/nv_propose_picker.css 의 "제안 이력" 부분
   서버  : /resume_proc/todayapply, /recruit_proc/todayapply, /common_proc/member_request (code 02 응답의 data.history)
           /resume_proc/call_history, /recruit_proc/call_history (전화 시도 내역)
   문구와 날짜는 서버(membermodel::getRequestSendHistory, formatCallLogResult)가 완성해서 보낸다.
   이 파일은 받은 값을 그리기만 한다.

   제공
   - ProposeHistory.show(ret, onResend, onClose) : "이미 제안한 인재" 이력 팝업
       ret      : code 02 응답 전체
       onResend : [다시 제안하기]를 눌렀을 때 실행 (다시 제안할 수 있을 때만 버튼이 나온다)
       onClose  : [확인]·[닫기]를 눌렀을 때 실행
   - ProposeHistory.setCallText(text) : 전화하기 버튼 근처 한 줄 문구를 바꾼다 (빈 값이면 숨김)

   - 제안·지원 한 줄(.js-propose-history)을 누르면 내역 팝업을 띄운다
       인재 상세: 이 인재에게 제안을 보낸 공고별 내역 (/resume_proc/propose_history)
       공고 상세: 이 공고에 지원한 내역 (data-url="/recruit_proc/apply_history")

   전화 한 줄(.js-call-history)·제안 한 줄(.js-propose-history)의 상태는 data-* 속성으로 둔다
   - data-visible : true / false (기록이 없으면 false)
   - data-loading : true / false (내역을 받는 중)
   모바일 상세는 팝업으로 여러 번 불러오므로, 이 파일이 다시 실행돼도 이벤트를 한 번만 건다 */
(function () {
  'use strict';

  if (window.ProposeHistory) return;

  var CALL_HISTORY_URL = '/resume_proc/call_history'; // 전화 시도 내역 요청 주소
  var PROPOSE_HISTORY_URL = '/resume_proc/propose_history'; // 제안 내역 요청 주소 (이 인재에게 보낸 공고별 이력)
  var REQUEST_TIMEOUT = 10000;                         // 응답을 기다리는 시간(ms)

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

  // 이력 한 묶음의 줄들: 회차별 한 줄 + 지원 여부 (중복 안내 팝업과 제안 내역 팝업이 함께 쓴다)
  function buildHistoryRows(history) {
    var html = '';

    (history.sends || []).forEach(function (send) {
      // 푸시·확인 정보는 있는 것만 가운뎃점으로 잇는다 (배포 전 제안은 둘 다 빈 값)
      var sub = [send.push, send.view].filter(function (text) { return !!text; }).join(' · ');
      html += '<li class="ph-row">' +
        '<span class="ph-label">' + esc(send.title) + '</span>' +
        '<span class="ph-value">' + esc(send.date) +
        (sub ? '<span class="ph-sub">' + esc(sub) + '</span>' : '') +
        '</span></li>';
    });

    if (history.apply) {
      html += '<li class="ph-row" data-done="' + (history.apply.done ? 'true' : 'false') + '">' +
        '<span class="ph-label">' + esc(history.apply_label || tr('지원')) + '</span>' +
        '<span class="ph-value">' + esc(history.apply.text) + '</span></li>';
    }
    return html;
  }

  // 제안 이력 목록 HTML: 회차별 한 묶음 + 지원 여부 + 다시 제안 안내
  function buildHistoryHtml(msg, history) {
    var html = '<div class="ph">';
    html += '<p class="ph-title">' + esc(msg) + '</p>';
    html += '<ul class="ph-list">' + buildHistoryRows(history) + '</ul>';
    if (history.resend_text) {
      html += '<p class="ph-note">' + esc(history.resend_text) + '</p>';
    }
    html += '</div>';
    return html;
  }

  // "이미 제안한 인재" 이력 팝업을 띄운다
  function show(ret, onResend, onClose) {
    var done = (typeof onClose === 'function') ? onClose : noop;
    var msg = (ret && ret.msg) ? ret.msg : tr('이미 제안한 인재입니다.');
    var history = (ret && ret.data && ret.data.history) ? ret.data.history : null;

    // 이력이 없으면(회원이 먼저 지원한 공고 등) 기존처럼 서버 문구만 알린다 (서버 문구에는 줄바꿈 태그가 들어 있다)
    if (!history || !history.sends || !history.sends.length) {
      commonAlert(msg, done);
      return;
    }

    var html = buildHistoryHtml(msg, history);

    // 다시 제안할 수 있을 때만 버튼 두 개짜리 팝업으로 묻는다
    if (history.can_resend && typeof onResend === 'function') {
      openPopup('confirm', {
        content: html,
        firstButton: tr('닫기'),
        secondButton: history.resend_label || tr('다시 제안하기'), // 지원 이력이면 서버가 "다시 지원하기"를 보낸다
        firstCallback: done,
        secondCallback: onResend
      });
      return;
    }

    commonAlert(html, done);
  }

  // 전화 시도 내역 목록 HTML
  function buildCallsHtml(data) {
    var html = '<div class="ph">';
    html += '<p class="ph-title">' + esc(data.title) + '</p>';

    if (data.empty_text) {
      html += '<p class="ph-note">' + esc(data.empty_text) + '</p></div>';
      return html;
    }

    html += '<ul class="ph-list">';
    (data.list || []).forEach(function (row) {
      html += '<li class="ph-row">' +
        '<span class="ph-label">' + esc(row.no) + '</span>' +
        '<span class="ph-value">' + esc(row.date) + '</span></li>';
    });
    html += '</ul>';

    if (data.more_text) {
      html += '<p class="ph-note">' + esc(data.more_text) + '</p>';
    }
    if (data.older_text) {
      html += '<p class="ph-note">' + esc(data.older_text) + '</p>';
    }
    html += '</div>';
    return html;
  }

  // 전화하기 버튼 근처 한 줄 문구를 바꾼다 (전화하기 성공 응답의 call_text). 빈 값이면 줄을 숨긴다
  function setCallText(text) {
    var lines = document.querySelectorAll('.js-call-history');
    Array.prototype.forEach.call(lines, function (line) {
      var textEl = line.querySelector('.call-history-text');
      if (textEl) {
        textEl.textContent = text || '';
      }
      line.setAttribute('data-visible', text ? 'true' : 'false');
    });
  }

  // 제안 내역 HTML: 이 인재에게 제안을 보낸 공고별로 한 묶음씩 (공고 이름 + 회차별 이력 + 다시 제안 안내)
  function buildProposeListHtml(data) {
    var html = '<div class="ph">';
    html += '<p class="ph-title">' + esc(data.title) + '</p>';

    if (data.empty_text) {
      html += '<p class="ph-note">' + esc(data.empty_text) + '</p></div>';
      return html;
    }

    html += '<div class="ph-groups">';
    (data.jobs || []).forEach(function (job) {
      var history = job.history || {};
      html += '<div class="ph-group">';
      html += '<p class="ph-job">' + esc(job.name) + '</p>';
      html += '<ul class="ph-list">' + buildHistoryRows(history) + '</ul>';
      if (history.resend_text) {
        html += '<p class="ph-note">' + esc(history.resend_text) + '</p>';
      }
      html += '</div>';
    });
    html += '</div>';

    if (data.more_text) {
      html += '<p class="ph-note">' + esc(data.more_text) + '</p>';
    }
    html += '</div>';
    return html;
  }

  // 한 줄 문구를 누르면 내역을 받아 팝업으로 보여준다 (전화 시도 내역 / 제안 내역)
  // comAjax 는 성공 시 열려 있는 팝업을 모두 지우므로 쓰지 않는다
  function onCallLineClick(e) {
    var line = e.target && e.target.closest ? e.target.closest('.js-call-history, .js-propose-history') : null;
    if (!line) return;
    e.preventDefault();

    if (line.getAttribute('data-loading') === 'true') return; // 받는 중에는 다시 보내지 않는다
    line.setAttribute('data-loading', 'true');

    // isPropose: true=제안·지원 내역 줄(.js-propose-history), false=전화 시도 줄(.js-call-history)
    var isPropose = line.classList.contains('js-propose-history');
    var buildHtml = isPropose ? buildProposeListHtml : buildCallsHtml;
    var failText = isPropose ? tr('내역을 불러오지 못했습니다.') : tr('전화 시도 내역을 불러오지 못했습니다.');

    // 인재 상세는 data-ru_idx, 공고 상세는 data-rc_idx + data-url(/recruit_proc/call_history, /recruit_proc/apply_history)을 쓴다
    $.ajax({
      type: 'POST',
      url: line.getAttribute('data-url') || (isPropose ? PROPOSE_HISTORY_URL : CALL_HISTORY_URL),
      data: {
        ru_idx: line.getAttribute('data-ru_idx') || '',
        rc_idx: line.getAttribute('data-rc_idx') || ''
      },
      dataType: 'json',
      timeout: REQUEST_TIMEOUT
    }).done(function (ret) {
      try {
        if (ret && ret.code == '00' && ret.data) {
          commonAlert(buildHtml(ret.data), noop);
        } else {
          commonAlert(esc((ret && ret.msg) || failText), noop);
        }
      } catch (err) {
        commonAlert(failText, noop);
      }
    }).fail(function () {
      commonAlert(failText, noop);
    }).always(function () {
      line.setAttribute('data-loading', 'false');
    });
  }

  document.addEventListener('click', onCallLineClick);

  window.ProposeHistory = {
    show: show,
    setCallText: setCallText
  };
}());
