/**
 * 목록 카드 사이 AdSense 광고 칸 채우기 (모바일 앱 WebView 전용)
 *
 * 서버 카드 파셜이 10개마다 빈 광고 칸(<ins class="adsbygoogle">)을 끼워 준다.
 * 이 파일은 그 빈 칸에 광고를 채우라고 AdSense에 신호를 보낸다.
 * - 광고 칸은 서버가 허용 조건(운영 도메인 + 신버전 앱)일 때만 만들기 때문에, 조건이 아니면 여기서 할 일이 없다.
 * - 첫 화면, "더 불러오기", 언어 전환 복원 등 카드가 목록에 붙는 모든 경우를 MutationObserver로 잡는다.
 * - 이미 채운 칸은 data-adsbygoogle-status 속성으로 구분해 두 번 채우지 않는다.
 */
(function () {
  'use strict';

  // 목록 안의 아직 안 채워진 광고 칸마다 광고 요청을 한 번씩 보낸다
  // 광고 스크립트가 아직 로드되지 않아도 window.adsbygoogle 배열에 쌓였다가 로드 후 처리된다
  function fillInlineAds(list) {
    if (!list) {
      return;
    }
    var slots = list.querySelectorAll('ins.adsbygoogle:not([data-adsbygoogle-status])');
    for (var i = 0; i < slots.length; i++) {
      try {
        (window.adsbygoogle = window.adsbygoogle || []).push({});
      } catch (e) {
        // 광고 요청이 실패해도 목록은 그대로 보여야 하므로 조용히 넘긴다 (광고 칸은 빈 상태로 남는다)
      }
    }
  }

  // 목록(#ajaxList)에 카드가 추가되면 광고 칸을 다시 확인한다
  function watchList() {
    var list = document.getElementById('ajaxList');
    if (!list) {
      return;
    }
    fillInlineAds(list); // 첫 화면에 서버가 그려 준 광고 칸
    if (typeof MutationObserver === 'undefined') {
      return;
    }
    var observer = new MutationObserver(function () {
      fillInlineAds(list);
    });
    observer.observe(list, { childList: true });
  }

  watchList();
})();
