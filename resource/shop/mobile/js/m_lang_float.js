/* 언어 전환 플로팅 버튼 숨김·축소 — _layout/basic.php 에서 플로팅 마크업 뒤에 로드 (언어 동작과는 무관)
   열린 패널·팝업, 키보드가 올라온 동안은 숨기고, 스크롤 중에는 작게 줄인다
   상태는 #langSwitchFloat 의 data-hidden / data-compact 속성으로만 관리한다 (모양: css/m_lang_switch.css) */
(function () {
  'use strict';

  var floatBox = document.getElementById('langSwitchFloat');
  var compactTimer = null;
  var frameQueued = false;

  // 가리면 안 되는 레이어가 열려 있는지
  function layerOpen() {
    return !!document.querySelector('.layer-panel.on, .layer-popup.in, #hrPostPopup[data-state="open"], #jobPostPopup[data-state="open"]');
  }

  // 글 입력 중이고 키보드가 실제로 올라와 있는지 (플로팅이 입력창을 가리지 않도록)
  // 입력창 포커스만으로는 판단하지 않는다: 뒤로가기로 키보드만 내리면 포커스는 남아 있기 때문
  function keyboardOpen() {
    var a = document.activeElement;
    // 글 입력창만 본다 (type=file 등 선택 도구는 포커스가 남아도 키보드가 올라오지 않으므로 제외)
    var typing = !!(a && a.matches && a.matches('input[type="text"], input[type="search"], input[type="tel"], input[type="email"], input[type="url"], input[type="number"], input[type="password"], input:not([type]), textarea, [contenteditable="true"]'));
    if (!typing) return false;
    var vv = window.visualViewport;
    // visualViewport를 지원하지 않는 환경에서는 포커스 기준으로만 판단
    if (!vv) return true;
    // 키보드가 올라오면 보이는 영역이 줄어든다
    return vv.height < window.innerHeight * 0.75;
  }

  // 상태 반영 (data-hidden만 바꾼다; CSS가 표시를 정함)
  function updateFloat() {
    frameQueued = false;
    if (!floatBox) return;
    floatBox.setAttribute('data-hidden', (layerOpen() || keyboardOpen()) ? 'true' : 'false');
  }

  // 여러 번 바뀌어도 한 프레임에 한 번만 계산
  function queueUpdate() {
    if (frameQueued) return;
    frameQueued = true;
    window.requestAnimationFrame ? window.requestAnimationFrame(updateFloat) : setTimeout(updateFloat, 16);
  }

  if (floatBox) {
    // 스크롤 중에는 작게, 멈추면 원래 크기 (capture로 안쪽 스크롤 영역도 잡음)
    document.addEventListener('scroll', function () {
      floatBox.setAttribute('data-compact', 'true');
      clearTimeout(compactTimer);
      compactTimer = setTimeout(function () {
        floatBox.setAttribute('data-compact', 'false');
      }, 900);
    }, { capture: true, passive: true });

    document.addEventListener('focusin', queueUpdate);
    document.addEventListener('focusout', function () { setTimeout(queueUpdate, 150); });
    if (window.visualViewport) window.visualViewport.addEventListener('resize', queueUpdate);

    // 패널·팝업이 열리거나 닫히는 것(class, data-state 변화)을 감시
    if (window.MutationObserver) {
      new MutationObserver(queueUpdate).observe(document.body, {
        subtree: true,
        attributes: true,
        attributeFilter: ['class', 'data-state']
      });
    }
    updateFloat();
  }
})();
