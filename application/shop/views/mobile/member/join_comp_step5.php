<?= getCachCss(RES_PATH . "/css/nv_join.css") ?>
<?php
$jn_chk = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
$jn_ar = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
?>
<div class="page nv-jn">
    <div class="jn-tb has-bk">
        <!-- 가입 취소: 히스토리를 교체해 이전 가입 단계로 되돌아가지 않도록 한다 -->
        <a href="/member/login" class="jn-bk" onclick="location.replace('/member/login'); return false;" aria-label="<?= t('이전으로') ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></a>
        <h1><?= t('기업 회원가입') ?></h1>
    </div>

    <ol class="jn-stp" style="--p:.5" aria-label="<?= t('가입 단계') ?>">
        <li class="fin"><span class="dot"><?= $jn_chk ?></span><span class="nm"><?= t('본인인증') ?></span></li>
        <li class="now" aria-current="step"><span class="dot">2</span><span class="nm"><?= t('약관 동의') ?></span></li>
        <li><span class="dot">3</span><span class="nm"><?= t('가입 완료') ?></span></li>
    </ol>

    <div class="jn-in">
        <h2 class="jn-h"><?= t('나우잡 이용약관에') ?><br><?= t('동의해 주세요') ?></h2>

        <label class="jn-all">
            <input type="checkbox" name="rd_agree0" value="0" onclick="toggleAll(this);">
            <span class="jn-allbg"></span>
            <span class="jn-ck"><?= $jn_chk ?></span>
            <span class="jn-t"><b><?= t('약관 전체 동의하기') ?></b><small><?= t('선택 항목을 포함해 모두 동의해요') ?></small></span>
        </label>

        <ul class="jn-list">
            <li class="jn-it">
                <label class="jn-lb"><input type="checkbox" name="rd_agree6" value="6" onclick="fClickChk();"><span class="jn-ic"><?= $jn_chk ?></span><span class="jn-tx"><em><?= t('[필수]') ?></em><?= t('불건전 이용자 신고 및 영구정지 동의') ?></span></label>
                <a href="#terms6Panel" role="button" aria-haspopup="dialog" aria-controls="terms6Panel" class="jn-see js-toggle-panel" aria-label="<?= t('내용 보기') ?>"><?= $jn_ar ?></a>
            </li>
            <li class="jn-it">
                <label class="jn-lb"><input type="checkbox" name="rd_agree1" value="1" onclick="fClickChk();"><span class="jn-ic"><?= $jn_chk ?></span><span class="jn-tx"><em><?= t('[필수]') ?></em><?= t('서비스 이용약관') ?></span></label>
                <a href="#terms1Panel" role="button" aria-haspopup="dialog" aria-controls="terms1Panel" class="jn-see js-toggle-panel" aria-label="<?= t('내용 보기') ?>"><?= $jn_ar ?></a>
            </li>
            <li class="jn-it">
                <label class="jn-lb"><input type="checkbox" name="rd_agree2" value="2" onclick="fClickChk();"><span class="jn-ic"><?= $jn_chk ?></span><span class="jn-tx"><em><?= t('[필수]') ?></em><?= t('개인정보 처리방침') ?></span></label>
                <a href="#terms2Panel" role="button" aria-haspopup="dialog" aria-controls="terms2Panel" class="jn-see js-toggle-panel" aria-label="<?= t('내용 보기') ?>"><?= $jn_ar ?></a>
            </li>
            <li class="jn-it">
                <label class="jn-lb"><input type="checkbox" name="rd_agree3" value="3" onclick="fClickChk();"><span class="jn-ic"><?= $jn_chk ?></span><span class="jn-tx"><em><?= t('[필수]') ?></em><?= t('위치기반서비스 이용약관') ?></span></label>
                <a href="#terms3Panel" role="button" aria-haspopup="dialog" aria-controls="terms3Panel" class="jn-see js-toggle-panel" aria-label="<?= t('내용 보기') ?>"><?= $jn_ar ?></a>
            </li>
            <li class="jn-it">
                <label class="jn-lb"><input type="checkbox" name="rd_agree4" value="4" onclick="fClickChk();"><span class="jn-ic"><?= $jn_chk ?></span><span class="jn-tx"><em class="opt"><?= t('[선택]') ?></em><?= t('개인정보 수집 및 이용 동의') ?></span></label>
                <a href="#terms4Panel" role="button" aria-haspopup="dialog" aria-controls="terms4Panel" class="jn-see js-toggle-panel" aria-label="<?= t('내용 보기') ?>"><?= $jn_ar ?></a>
            </li>
            <li class="jn-it">
                <label class="jn-lb"><input type="checkbox" name="rd_agree5" value="5" onclick="fClickChk();"><span class="jn-ic"><?= $jn_chk ?></span><span class="jn-tx"><em class="opt"><?= t('[선택]') ?></em><?= t('맞춤형 서비스·광고 수신 동의') ?><small><?= t('A.I 매칭 등 나에게 맞는 혜택 알림을 받아요') ?></small></span></label>
                <a href="#terms5Panel" role="button" aria-haspopup="dialog" aria-controls="terms5Panel" class="jn-see js-toggle-panel" aria-label="<?= t('내용 보기') ?>"><?= $jn_ar ?></a>
            </li>
        </ul>
    </div>

    <div class="jn-foot">
        <button type="button" id="btnStep" class="jn-go"><?= t('동의하고 가입하기') ?></button>
    </div>

</div>

<!-- 불건전 이용자 신고 및 영구정지 동의 -->
<div id="terms6Panel" class="layer-panel card-type jn-sh" tabindex="-1">
    <div class="panel-container">
        <div class="panel-header">
            <h2 class="panel-title"><?= t('불건전 이용자 신고 및 영구정지 동의') ?></h2>
            <button type="button" class="jn-shx js-toggle-panel" aria-controls="terms6Panel" aria-label="<?= t('닫기') ?>">&times;</button>
        </div>
        <div class="panel-body">
            <div class="panel-content">
                <div class="terms-wrap">
                    <p><strong>불건전, 부적절한 회원은 신고 및 영구정지 됩니다.</strong></p>
                    <p><strong>나우잡은 불법행위에 대해 수사기관에 적극 협조하고 있습니다</strong></p>
                    <p>불건전한 공고를 올리거나 타 대화 채널로 유도하는 경우 경고 없이 이용이 제한됩니다.<br><span class="txt-red">(이용제한 업종 : 유흥업소, 인터넷방송, 다단계, 구매대행 등)</span></p>
                    <br>
                    <p><strong>[공고 등록 제한 규정]</strong></p>
                    <p><strong>제 1 조 (목적)</strong></p>
                    <p>본 약관은 (주)나우디앤아이 유한책임회사(이하 "회사")가 운영하는 "서비스"를 이용함에 있어 "회사"와 회원간의 이용 조건 및 제반 절차, 권리, 의무 및 책임사항, 기타 필요한 사항을 규정함을 목적으로 한다.</p>
                    <p><strong>제 2 조 (용어의 정의)</strong></p>
                    <p>이 약관에서 사용하는 용어의 정의는 아래와 같다.</p>
                    <p>①"사이트"라 함은 회사가 서비스를 "회원"에게 제공하기 위하여 컴퓨터 등 정보통신설비를 이용하여 설정한 가상의 영업장 또는 회사가 운영하는 웹사이트, 모바일웹, 앱 등의 서비스를 제공하는 모든 매체를 통칭하며, 통합된 하나의 회원 계정(아이디 및 비밀번호) 을 이용하여 서비스를 제공받을 수 있는 아래의 사이트를 말한다.</p>
                    <br>
                    <p><strong>[계정 이용 정지 규정]</strong></p>
                    <p><strong>제 1 조 (목적)</strong></p>
                    <p>본 약관은 (주)나우디앤아이 유한책임회사(이하 "회사")가 운영하는 "서비스"를 이용함에 있어 "회사"와 회원간의 이용 조건 및 제반 절차, 권리, 의무 및 책임사항, 기타 필요한 사항을 규정함을 목적으로 한다.</p>
                    <p><strong>제 2 조 (용어의 정의)</strong></p>
                    <p>이 약관에서 사용하는 용어의 정의는 아래와 같다.</p>
                    <p>①"사이트"라 함은 회사가 서비스를 "회원"에게 제공하기 위하여 컴퓨터 등 정보통신설비를 이용하여 설정한 가상의 영업장 또는 회사가 운영하는 웹사이트, 모바일웹, 앱 등의 서비스를 제공하는 모든 매체를 통칭하며, 통합된 하나의 회원 계정(아이디 및 비밀번호) 을 이용하여 서비스를 제공받을 수 있는 아래의 사이트를 말한다.</p>
                </div>
            </div>
        </div>
        <div class="panel-footer">
            <button type="button" aria-controls="terms6Panel" class="jn-go js-toggle-panel" onclick="checkContent(6);"><?= t('동의하기') ?></button>
        </div>
    </div>
</div>
<!-- //불건전 이용자 신고 및 영구정지 동의 -->

<!-- 서비스 이용약관 -->
<div id="terms1Panel" class="layer-panel card-type jn-sh" tabindex="-1">
    <div class="panel-container">
        <div class="panel-header">
            <h2 class="panel-title"><?= t('서비스 이용약관') ?></h2>
            <button type="button" class="jn-shx js-toggle-panel" aria-controls="terms1Panel" aria-label="<?= t('닫기') ?>">&times;</button>
        </div>
        <div class="panel-body">
            <div class="panel-content">
                <div class="terms-wrap">
                    <?= $policy1["policy2_m"] ?? "" ?>
                </div>
            </div>
        </div>
        <div class="panel-footer">
            <button type="button" aria-controls="terms1Panel" class="jn-go js-toggle-panel" onclick="checkContent(1);"><?= t('동의하기') ?></button>
        </div>
    </div>
</div>
<!-- //서비스 이용약관 -->

<!-- 개인정보 처리방침 -->
<div id="terms2Panel" class="layer-panel card-type jn-sh" tabindex="-1">
    <div class="panel-container">
        <div class="panel-header">
            <h2 class="panel-title"><?= t('개인정보 처리방침') ?></h2>
            <button type="button" class="jn-shx js-toggle-panel" aria-controls="terms2Panel" aria-label="<?= t('닫기') ?>">&times;</button>
        </div>
        <div class="panel-body">
            <div class="panel-content">
                <div class="terms-wrap">
                    <?= $policy2["privacy_m"] ?? "" ?>
                </div>
            </div>
        </div>
        <div class="panel-footer">
            <button type="button" aria-controls="terms2Panel" class="jn-go js-toggle-panel" onclick="checkContent(2);"><?= t('동의하기') ?></button>
        </div>
    </div>
</div>
<!-- //개인정보 처리방침 -->

<!-- 위치기반서비스 이용약관 -->
<div id="terms3Panel" class="layer-panel card-type jn-sh" tabindex="-1">
    <div class="panel-container">
        <div class="panel-header">
            <h2 class="panel-title"><?= t('위치기반서비스 이용약관') ?></h2>
            <button type="button" class="jn-shx js-toggle-panel" aria-controls="terms3Panel" aria-label="<?= t('닫기') ?>">&times;</button>
        </div>
        <div class="panel-body">
            <div class="panel-content">
                <div class="terms-wrap">
                    <?= $policy3["location_m"] ?? "" ?>
                </div>
            </div>
        </div>
        <div class="panel-footer">
            <button type="button" aria-controls="terms3Panel" class="jn-go js-toggle-panel" onclick="checkContent(3);"><?= t('동의하기') ?></button>
        </div>
    </div>
</div>
<!-- //위치기반서비스 이용약관 -->

<!-- 개인정보 수집 및 이용 동의 -->
<div id="terms4Panel" class="layer-panel card-type jn-sh" tabindex="-1">
    <div class="panel-container">
        <div class="panel-header">
            <h2 class="panel-title"><?= t('개인정보 수집 및 이용 동의') ?></h2>
            <button type="button" class="jn-shx js-toggle-panel" aria-controls="terms4Panel" aria-label="<?= t('닫기') ?>">&times;</button>
        </div>
        <div class="panel-body">
            <div class="panel-content">
                <div class="terms-wrap">
                    <?= $policy4["privacy3_m"] ?? "" ?>
                </div>
            </div>
        </div>
        <div class="panel-footer">
            <button type="button" aria-controls="terms4Panel" class="jn-go js-toggle-panel" onclick="checkContent(4);"><?= t('동의하기') ?></button>
        </div>
    </div>
</div>
<!-- //개인정보 수집 및 이용 동의 -->

<!-- 맞춤형 서비스·광고 수신 동의 -->
<div id="terms5Panel" class="layer-panel card-type jn-sh" tabindex="-1">
    <div class="panel-container">
        <div class="panel-header">
            <h2 class="panel-title"><?= t('맞춤형 서비스·광고 수신 동의') ?></h2>
            <button type="button" class="jn-shx js-toggle-panel" aria-controls="terms5Panel" aria-label="<?= t('닫기') ?>">&times;</button>
        </div>
        <div class="panel-body">
            <div class="panel-content">
                <div class="terms-wrap">
                    <?= $policy5["adv_m"] ?? "" ?>
                </div>
            </div>
        </div>
        <div class="panel-footer">
            <button type="button" aria-controls="terms5Panel" class="jn-go js-toggle-panel" onclick="checkContent(5);"><?= t('동의하기') ?></button>
        </div>
    </div>
</div>
<!-- //맞춤형 서비스·광고 수신 동의 -->
<script>
	//$(document).ready(function(){
  window.addEventListener('load', function(){
		$("#btnStep").click(function(){
      var agree1 = 'N';
      var agree2 = 'N';
      var agree3 = 'N';
      var agree4 = 'N';
      var agree5 = 'N';
      if ($('input[name="rd_agree6"]:checked').length == 0) {
        commonAlert("불건전 이용자 신고 및 영구정지(필수)를 동의해주세요",function(){});
        return;
      }
      if ($('input[name="rd_agree1"]:checked').length > 0) {
              agree1 = 'Y';
              console.log('rd_agree1 is checked');
      } else {
        commonAlert("서비스 이용약관(필수)을 동의해주세요",function(){});
        return;
      }
      if ($('input[name="rd_agree2"]:checked').length > 0) {
              agree2 = 'Y';
              console.log('rd_agree2 is checked');
      } else {
        commonAlert("개인정보 처리방침(필수)을 동의해주세요",function(){});
        return;
      }
      if ($('input[name="rd_agree3"]:checked').length > 0) {
              agree3 = 'Y';
              console.log('rd_agree3 is checked');
      } else {
        commonAlert("위치 서비스 이용약관(필수)을 동의해주세요",function(){});
        return;
      }
      if ($('input[name="rd_agree4"]:checked').length > 0) {
              agree4 = 'Y';
              console.log('rd_agree4 is checked');
      }
      if ($('input[name="rd_agree5"]:checked').length > 0) {
              agree5 = 'Y';
              console.log('rd_agree5 is checked');
      }

			var params = {};
      params["proc_type"] = "join_comp_step5";
      params["agree1"] = agree1;
      params["agree2"] = agree2;
      params["agree3"] = agree3;
      params["agree4"] = agree4;
      params["agree5"] = agree5;
      comAjax("/member_proc/join_comp_step5",params,function(ret){
        if (ret.code === "00") {
          // step5 완료 후 곧바로 회원가입 완료 (PART)
          fPassClickFromStep5();
        } else {
          commonAlert((ret && ret.msg) ? ret.msg : "약관 동의 처리에 실패했습니다.", function(){});
        }
      });

		});
	});

  function fClickChk() {
      // 모든 체크박스를 선택
      const checkboxes = $('input[name^="rd_agree"]');
      const agreeCheckboxes = checkboxes.not('[value="0"]'); // value="0" 제외
      const agreeAllChecked = agreeCheckboxes.filter(':checked').length === agreeCheckboxes.length; // 1~5 모두 체크 확인

      if (agreeAllChecked) {
          // 1~5 모두 체크된 경우
          $('input[name="rd_agree0"]').prop('checked', true); // 0번 체크 활성화
      } else {
          // 1~5 중 하나라도 체크되지 않은 경우
          $('input[name="rd_agree0"]').prop('checked', false); // 0번 체크 비활성화
      }

      // 필수 4개가 모두 체크되면 버튼을 초록색으로
      $('#btnStep').toggleClass('on',
        $('input[name="rd_agree6"]').prop('checked') &&
        $('input[name="rd_agree1"]').prop('checked') &&
        $('input[name="rd_agree2"]').prop('checked') &&
        $('input[name="rd_agree3"]').prop('checked'));

  }

  // toggleAll 함수: rd_agree0 상태에 따라 전체 체크/해제
  function toggleAll(checkbox) {
      const isChecked = $(checkbox).prop('checked');
      $('input[name^="rd_agree"]').not('[value="0"]').prop('checked', isChecked); // 1~5 체크 상태 변경
      fClickChk(); // 상태 변경 후 fClickChk 호출
  }

  // checkContent 함수: rd_agree1 체크하고 fClickChk 호출
  function checkContent(arg) {
      $('input[name="rd_agree'+arg+'"]').prop('checked', true); // rd_agree1 체크
      fClickChk(); // 상태 변경 후 fClickChk 호출
  }

  // step5에서 회원가입 완료 처리 (PART)
  function fPassClickFromStep5(){
    var params = {};
    params["ma_type"] = "COMP";
    params["proc_type"] = "PART";
    params["uuid"] = "<?=$uuid?>";
    try {
      var joinType = localStorage.getItem("join_sns_type") || sessionStorage.getItem("join_sns_type") || "";
      var joinKey = localStorage.getItem("join_sns_key") || sessionStorage.getItem("join_sns_key") || "";
      if (joinType) params["join_type"] = joinType;
      if (joinKey) params["join_key"] = joinKey;
    } catch (e) {}

    comAjax("/member_proc/join_complete_proc",params,function(ret){
      if(ret.code=="00"){
        try {
          localStorage.removeItem("join_sns_type");
          localStorage.removeItem("join_sns_key");
          sessionStorage.removeItem("join_sns_type");
          sessionStorage.removeItem("join_sns_key");
          document.cookie = "join_sns_type=; path=/; max-age=0";
          document.cookie = "join_sns_key=; path=/; max-age=0";
        } catch (e) {}
        location.href="/member/join_comp_finish";
      }else{
        commonAlert(ret.msg,function(){});
        return;
      }
    });
  }

</script>
