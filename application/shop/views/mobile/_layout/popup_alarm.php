<?php
// 종 모양 알림 제거(2026-11-23): 알림 저장소(MongoDB)를 더 이상 읽지 않는다.
// 여러 화면이 이 파일을 include 하므로 파일은 남기고, 알림과 무관한 공통 스크립트만 유지한다.
?>
<style>
    /* 옛 화면에 남아 있는 종 버튼 숨김 */
    .btn-alarm {
        display: none !important;
    }
</style>

<script>
    // 진동 호출 (앱/브라우저 공통)
    function callVibrate() {
        var os_type = "<?= $os_type ?>";
        if (os_type == "android") {
            APP_NOWAPK.callVibrate();
        } else if (os_type == "ios") {
            window.webkit.messageHandlers.callVibrate.postMessage({});
        } else {
            // 네비게이션 사용해 진동 메소드 선언
            navigator.vibrate = navigator.vibrate || navigator.webkitVibrate || navigator.mozVibrate || navigator.msVibrate;

            if (navigator.vibrate) {
                navigator.vibrate(1000); // 진동 수행 1000 = 1초
            }
        }
    }

    // 앱이 진동 결과를 돌려줄 때 부르는 함수
    function returnVib(ret) {
        alert(ret);
    }

    // 전체 메뉴 열기
    $(document).ready(function() {
        $(".btn-toggle-menu").click(function() {
            $("#menu").addClass("open");
        });
    });

    // 알림 제거 후에도 다른 스크립트가 불러 오류가 나지 않도록 남긴 빈 함수
    function update_alarm_count() {}

    function message_list_refresh(ret) {}
</script>
