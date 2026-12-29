/* 전화하기 실제 통화 기록 (PC·모바일 공용)
 * 요약 버튼(.js-call-log-open)을 누르면 같은 .call-log 안의 template 목록을 팝업으로 띄운다.
 * 목록은 서버가 이미 그려 둔 값이라 추가 요청을 보내지 않는다.
 * 네임스페이스(click.callLog)로 등록해, 페이지를 AJAX로 다시 그려도 이벤트가 두 번 붙지 않게 한다.
 */
(function () {
  $(document).off('click.callLog').on('click.callLog', '.call-log .js-call-log-open', function (e) {
    e.preventDefault();

    // 같은 블록 안의 상세 목록(template)을 찾는다
    var tpl = $(this).closest('.call-log').find('template.call-log-tpl')[0];
    if (!tpl || typeof openPopup !== 'function') return false;

    openPopup('modal', {
      id: 'callLogPopup',
      title: t('실제 통화 기록'),
      content: tpl.innerHTML,
      firstButton: t('닫기')
    });
    return false;
  });
})();
