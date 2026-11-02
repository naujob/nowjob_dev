<?php
/**
 * 바텀시트 공통 헬퍼 (initPanelSwipe)
 * openPanel/closePanel은 main.js에 정의되어 있다고 가정
 */
?>
<script>
  // Bottom sheet styles are in main.css

  /**
   * 바텀시트 Handlebar Swipe 기능 초기화 (공통 함수)
   * 카카오톡/네이버지도 방식의 부드러운 바텀시트 모션
   * @param {string} panelId - 바텀시트 패널 ID
   */
  function initPanelSwipe(panelId) {
    var panel = document.getElementById(panelId);
    if (!panel) return;

    // 공통 클래스명으로 컨테이너와 핸들바 찾기
    var container = panel.querySelector('.bottom-sheet-container');
    var handlebar = panel.querySelector('.bottom-sheet-handlebar');
    if (!container || !handlebar) return;

    // 개별 핸들러가 붙은 핸들바임을 표시 (문서 위임 핸들러와 중복 처리 방지)
    handlebar.setAttribute('data-swipe-init', 'true');

    var startY = 0;
    var currentY = 0;
    var dragging = false;    
    var SWIPE_CLOSE_DISTANCE = 120; // 닫히는 기준 (px)
    var wasDragged = false; // 방금 끝난 제스처가 드래그였는지 (드래그 후 발생하는 click으로 닫히는 것 방지)

    // touchstart - 터치 시작 (iOS WebView 최적화)
    handlebar.addEventListener('touchstart', function(e) {
      // 패널이 열리는 중이면 스와이프 동작 차단 (깜빡임 방지)
      if (panel.isOpening) return;

      if (e.touches.length === 0) return;

      startY = e.touches[0].clientY;
      // 이동이 없는 탭에서 currentY=0 으로 남아 wasDragged가 잘못 true가 되는 것을 막는다
      currentY = startY;
      dragging = true;
      container.style.transition = 'none'; // 드래그 중에는 transition 제거

      // iOS에서 터치 이벤트가 즉시 전달되도록 보장
      e.stopPropagation();
    }, {
      passive: false // iOS에서 preventDefault 가능하도록
    });

    // touchmove - 터치 이동 (iOS WebView 최적화)
    handlebar.addEventListener('touchmove', function(e) {
      // 패널이 열리는 중이면 스와이프 동작 차단 (깜빡임 방지)
      if (panel.isOpening) {
        dragging = false;
        return;
      }

      if (!dragging || e.touches.length === 0) return;

      currentY = e.touches[0].clientY;
      var deltaY = currentY - startY;

      // 아래로만 이동
      if (deltaY > 0) {
        container.style.transform = 'translateY(' + deltaY + 'px)';
        e.preventDefault(); // iOS에서 스크롤 방지
        e.stopPropagation(); // 이벤트 전파 방지
      }
    }, {
      passive: false // preventDefault 필수
    });

    // touchend - 터치 종료 (iOS WebView 최적화)
    handlebar.addEventListener('touchend', function(e) {
      if (!dragging) return;

      var deltaY = currentY - startY;
      dragging = false;
      wasDragged = Math.abs(deltaY) > 5;

      // 이벤트 전파 방지
      e.stopPropagation();

      // 닫힘 조건 (120px 이상)
      if (deltaY > SWIPE_CLOSE_DISTANCE) {
        // 실제 패널 닫기 (인라인 스타일 정리는 closePanel이 담당)
        if (window.logHandlebarClose) window.logHandlebarClose('touchend-swipe', panel); // [디버그]
        if (typeof closePanel === 'function') {
          closePanel(panel);
        } else {
          panel.classList.remove('on');
          document.body.style.overflow = 'auto';
        }
      } else if (wasDragged) {
        // 원래 위치로 부드럽게 복귀
        container.style.transition = 'transform 0.25s ease';
        container.style.transform = 'translateY(0)';
      } else {
        // 탭(드래그 없음)은 인라인 스타일을 남기지 않아 X버튼과 같은 CSS 상태를 유지
        container.style.transition = '';
        container.style.transform = '';
      }

      // 상태 초기화
      startY = 0;
      currentY = 0;
    }, {
      passive: false
    });

    // 마우스 이벤트도 지원 (데스크톱 테스트용)
    var mouseMoveHandler = function(e) {
      // 패널이 열리는 중이면 스와이프 동작 차단 (깜빡임 방지)
      if (panel.isOpening) {
        dragging = false;
        return;
      }

      if (!dragging) return;
      currentY = e.clientY;
      var deltaY = currentY - startY;

      if (deltaY > 0) {
        container.style.transform = 'translateY(' + deltaY + 'px)';
        e.preventDefault();
      }
    };

    var mouseUpHandler = function() {
      if (!dragging) return;

      var deltaY = currentY - startY;
      dragging = false;
      wasDragged = Math.abs(deltaY) > 5;

      if (deltaY > SWIPE_CLOSE_DISTANCE) {
        if (window.logHandlebarClose) window.logHandlebarClose('mouseup-swipe', panel); // [디버그]
        if (typeof closePanel === 'function') {
          closePanel(panel);
        } else {
          panel.classList.remove('on');
          document.body.style.overflow = 'auto';
        }
      } else if (wasDragged) {
        container.style.transition = 'transform 0.25s ease';
        container.style.transform = 'translateY(0)';
      } else {
        // 탭(드래그 없음)은 인라인 스타일을 남기지 않아 X버튼과 같은 CSS 상태를 유지
        container.style.transition = '';
        container.style.transform = '';
      }

      startY = 0;
      currentY = 0;

      // 이벤트 리스너 제거
      document.removeEventListener('mousemove', mouseMoveHandler);
      document.removeEventListener('mouseup', mouseUpHandler);
    };

    handlebar.addEventListener('mousedown', function(e) {
      // 패널이 열리는 중이면 스와이프 동작 차단 (깜빡임 방지)
      if (panel.isOpening) return;

      startY = e.clientY;
      // 이동이 없는 클릭에서 currentY=0 으로 남아 wasDragged가 잘못 true가 되는 것을 막는다
      currentY = startY;
      dragging = true;
      container.style.transition = 'none';
      e.preventDefault();

      document.addEventListener('mousemove', mouseMoveHandler);
      document.addEventListener('mouseup', mouseUpHandler);
    });

    // 핸들바 탭 시 바텀시트 닫기 (드래그로 끝난 제스처는 닫지 않음)
    handlebar.addEventListener('click', function() {
      if (wasDragged) return;
      if (!panel.classList.contains('on')) return;

      if (window.logHandlebarClose) window.logHandlebarClose('click-initPanelSwipe', panel); // [디버그]
      if (typeof closePanel === 'function') {
        closePanel(panel);
      } else {
        panel.classList.remove('on');
        document.body.style.overflow = 'auto';
      }
    });
  }
</script>
