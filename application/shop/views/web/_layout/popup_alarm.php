<?php
// 종 모양 알림 제거(2026-11-23): 알림 저장소(MongoDB)를 더 이상 읽지 않는다.
// 기본 틀(basic.php)이 이 파일을 include 하므로 파일은 남긴다.
?>
<style>
    /* 옛 화면에 남아 있는 종 버튼 숨김 */
    .btn-alarm {
        display: none !important;
    }
</style>

<script>
    // 알림 제거 후에도 다른 스크립트가 불러 오류가 나지 않도록 남긴 빈 함수
    function update_alarm_count() {}

    function message_list_refresh(ret) {}
</script>
