<div class="page page-join member-type1">
  <div class="top-bar">

    <h1 class="title"><?= t('WeChat 로그인 확인') ?></h1>
  </div>
</div>
<script>
 $(document).ready(function() {
   if ('<?= $code ?>' == '90') {
     //회원가입 확인 팝업
     openPopup('confirm', {
       id: 'permission',
       content: '<strong>' + t('회원으로 가입된 정보가 없습니다.') + '</strong><small>' + t('회원 가입을 진행하시겠습니까?') + '</small>',
       firstButton: t('취소'),
       secondButton: t('회원가입'),
       firstCallback: function() {
         location.href = "/member/login";
       },
       secondCallback: function() {
         // 위챗 정보와 함께 회원가입 페이지로 이동 (휴대폰 입력 팝업이 필요하므로 login.php로 리다이렉트)
         location.href = "/member/login?join_sns=1&join_key=<?= isset($res_id) ? $res_id : '' ?>&join_type=WECHAT";
       },
     });
   } else {
     //오류메시지
     openPopup('modal', {
       id: 'permission',
       title: t('안내'),
       content: '<div style="padding: 20px 70px;"><?= isset($msg) ? $msg : '' ?></div>',
       firstButton: t('확인'),
       firstCallback: function() {
         location.href = "/member/login";
       },
     });
   }

 });
</script>
