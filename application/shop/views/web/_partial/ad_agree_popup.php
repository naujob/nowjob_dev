<?= getCachCss(RES_PATH . "/css/nv_ad_agree.css") ?>
<!-- 맞춤형 서비스·광고 수신 동의 내용 팝업 -->
<div class="nv-ap-dim" id="nvAdAgree">
  <div class="nv-ap" role="dialog" aria-modal="true" aria-labelledby="nvAdAgreeT">
    <div class="nv-ap-hd"><h3 id="nvAdAgreeT"><?= t('맞춤형 서비스·광고 수신 동의') ?><small><?= t('(선택)') ?></small></h3></div>
    <div class="nv-ap-bd">
      <section>
        <h4><i>1</i><?= t('수집·이용 항목 및 목적') ?></h4>
        <table class="nv-ap-tb">
          <thead><tr><th><?= t('구분') ?></th><th><?= t('수집 항목') ?></th><th><?= t('이용 목적') ?></th></tr></thead>
          <tbody><tr><td class="c"><?= t('개인회원·기업회원') ?></td><td><?= t('(선택) 휴대폰번호, 이메일, 앱 알림 수신 정보') ?></td><td><?= t('회사가 제공하는 상품 및 서비스의 안내, 설문, 이벤트 관련 정보 및 참여 기회 제공, 광고 및 마케팅 정보 제공') ?></td></tr></tbody>
        </table>
      </section>
      <section>
        <h4><i>2</i><?= t('받게 되는 정보') ?></h4>
        <ul class="nv-ap-ul">
          <li><?= t('내 지역의 새 채용공고 및 인재 추천 안내') ?></li>
          <li><?= t('이벤트, 할인, 포인트 혜택 안내') ?></li>
          <li><?= t('새로운 서비스 안내 및 설문') ?></li>
        </ul>
      </section>
      <section>
        <h4><i>3</i><?= t('전송 방법') ?></h4>
        <p><?= t('문자메시지(SMS·LMS·MMS), 카카오 알림톡, 앱 푸시 알림, 이메일로 보내드립니다.') ?></p>
        <p><?= t('오후 9시부터 다음 날 오전 8시까지는 광고성 정보를 보내지 않습니다.') ?></p>
      </section>
      <section>
        <h4><i>4</i><?= t('보유 및 이용 기간') ?></h4>
        <p><?= t('동의를 철회하거나 회원탈퇴 시까지 보유·이용합니다. 「정보통신망법」에 따라 2년마다 수신 동의 여부를 다시 안내해 드립니다.') ?></p>
      </section>
      <section>
        <h4><i>5</i><?= t('동의 거부 및 철회') ?></h4>
        <p><?= t('광고성 정보 수신 동의는 선택 사항이며, 동의하지 않아도 나우잡 서비스는 그대로 이용할 수 있습니다. 동의 후에도 언제든지 철회할 수 있습니다.') ?></p>
        <ul class="nv-ap-ul">
          <li><?= t('마이페이지 > 회원정보 관리에서 수신 동의 해제') ?></li>
          <li><?= t('무료 수신거부 080-810-0095') ?></li>
          <li><?= t('고객센터 032-833-0018') ?></li>
        </ul>
      </section>
    </div>
    <div class="nv-ap-ft">
      <button type="button" class="nv-ap-no" onclick="closeAdAgreeTerms();"><?= t('닫기') ?></button>
      <button type="button" class="nv-ap-go nv-ap-agree" onclick="checkAdAgreeContent();"><?= t('동의하기') ?></button>
      <button type="button" class="nv-ap-go nv-ap-ok" onclick="closeAdAgreeTerms();"><?= t('확인') ?></button>
    </div>
  </div>
</div>
<script>
function openAdAgreeTermsPanel() {
  $('#nvAdAgree').toggleClass('agreed', $('#rd_agree_ad').prop('checked')).addClass('on');
  $('#nvAdAgree .nv-ap-bd').scrollTop(0);
}

function closeAdAgreeTerms() {
  $('#nvAdAgree').removeClass('on');
}

function checkAdAgreeContent() {
  comAjax("/setting_proc/agree_ad", {}, function(ret) {
    if (ret && ret.code === "00") {
      $('#rd_agree_ad').prop('checked', true);
      closeAdAgreeTerms();
    } else {
      commonAlert((ret && ret.msg) ? ret.msg : t("처리에 실패했습니다."), function(){});
    }
  });
}

$('#nvAdAgree').on('click', function(e) {
  if (e.target === this) closeAdAgreeTerms();
});
</script>
