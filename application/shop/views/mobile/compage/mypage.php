<?= getCachCss(RES_PATH . "/css/nv_head.css") ?>
<?php
function fBizNoMasking($bizNo)
{
  $bizNo = (string)$bizNo;
  if ($bizNo === "") return "";
  return substr($bizNo, 0, 3) . '-' . substr($bizNo, 3, 2) . '-' . str_repeat('*', 5);
}

$info = is_array($info ?? null) ? $info : [];
$reqgbn = $reqgbn ?? null;
$mi_name_raw = (string)($info["mm_name"] ?? "");
$mi_name = ($mi_name_raw !== "" && strpos($mi_name_raw, '010') !== 0 && strpos($mi_name_raw, 'kakao') !== 0 && strpos($mi_name_raw, 'apple') !== 0) ? $mi_name_raw : "";
$mi_join = strtoupper((string)($info["mm_join_type"] ?? ""));
$mi_join_names = ["KAKAO" => "카카오 간편로그인", "NAVER" => "네이버 간편로그인", "APPLE" => "애플 로그인", "GOOGLE" => "구글 로그인", "WECHAT" => "위챗 로그인"];
$mi_cert = !empty($info["mm_comp_num"]);
$mi_agree = (($info["mm_agree_ad"] ?? "") == "Y");
$mi_ar = '<svg class="ar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
?>
<?= getCachCss(RES_PATH . "/css/nv_mypage.css") ?>
<div class="page page-mypage nv-mypage nv-head">
  <div class="top-bar">
    <a href="/compage/index" data-url="/compage/index" class="btn-replace"><span class="sr-text"><?= t('이전으로') ?></span></a>
    <h1 class="title"><?= t('회원정보 관리') ?></h1>
  </div><!-- //top-bar -->
  <div class="page-content">
    <!-- 회원정보 관리 -->
    <div class="card me">
      <p class="card-h"><?= t('내 정보') ?></p>
      <div class="row"><span class="k"><?= t('이름') ?></span><span class="v<?= $mi_name === "" ? ' muted' : '' ?>"><?= $mi_name !== "" ? htmlspecialchars($mi_name, ENT_QUOTES) : t('등록된 이름이 없어요') ?></span></div>
      <div class="row"><span class="k"><?= t('연락처') ?></span><span class="v"><?= htmlspecialchars((string)($info["mm_phone"] ?? ""), ENT_QUOTES) ?></span></div>
      <div class="row"><span class="k"><?= t('로그인 방법') ?></span><span class="v">
        <?php if ($mi_join === "KAKAO") : ?><span class="kk"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#191919" d="M12 4C7 4 3 7.1 3 11c0 2.5 1.7 4.7 4.2 6l-1 3.6c-.1.3.3.6.6.4l4.2-2.8c.3 0 .7.1 1 .1 5 0 9-3.1 9-7S17 4 12 4z"/></svg></span><?php endif; ?>
        <?= isset($mi_join_names[$mi_join]) ? t($mi_join_names[$mi_join]) : t('휴대폰 번호 로그인') ?>
      </span></div>
    </div>

    <div class="card me">
      <p class="card-h"><?= t('기업정보') ?>
        <?php if ($mi_cert) : ?><span class="chip"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg><?= t('사업자 인증') ?></span><?php endif; ?>
      </p>
      <div class="row"><span class="k"><?= t('사업자명') ?></span><span class="v<?= $mi_cert ? '' : ' muted' ?>"><?= $mi_cert ? htmlspecialchars((string)($info["mm_comp_name"] ?? ""), ENT_QUOTES) : t('사업자 인증이 필요해요') ?></span></div>
      <div class="row"><span class="k"><?= t('사업자등록번호') ?></span><span class="v<?= $mi_cert ? '' : ' muted' ?>"><?= $mi_cert ? fBizNoMasking($info["mm_comp_num"]) : '-' ?></span></div>
      <div class="edit"><button type="button" id="btnBizUpdate" class="mini<?= $mi_cert ? '' : ' g' ?>" onclick="fBizEdit();"><?= $mi_cert ? t('수정') : t('사업자 인증') ?></button></div>
    </div>

    <div class="card">
      <p class="card-h"><?= t('알림·수신 동의') ?></p>
      <a href="/setting/alarm" class="row"><span class="t"><?= t('알림 설정') ?></span><?= $mi_ar ?></a>
      <div class="row">
        <span class="t"><?= t('맞춤형 서비스·광고 수신 동의') ?> <small class="opt"><?= t('(선택)') ?></small><small><?= t('A.I 매칭 등 나에게 맞는 혜택 알림을 받아요.') ?></small></span>
        <label class="sw"><input type="checkbox" id="rd_agree_ad" name="rd_agree_ad" value="1" role="switch" <?= $mi_agree ? 'checked' : '' ?> onchange="toggleAdAgree();"><span></span></label>
      </div>
      <a href="/setting/site_terms5" class="row"><span class="t"><?= t('수신 동의 내용 보기') ?></span><?= $mi_ar ?></a>
    </div>

    <div class="card help">
      <p class="card-h"><?= t('고객지원') ?></p>
      <a href="/setting/notice" class="row"><span class="t"><?= t('공지사항') ?></span><?= $mi_ar ?></a>
      <a href="/setting/report" class="row"><span class="t"><?= t('1:1 문의하기') ?></span><?= $mi_ar ?></a>
      <a href="/setting/site_policy2" class="row"><span class="t"><?= t('약관 및 정책') ?></span><?= $mi_ar ?></a>
    </div>

    <button type="button" class="out js-logout"><?= t('로그아웃') ?></button>
    <div class="foot"><a href="/setting/fire_step1"><?= t('회원탈퇴') ?></a></div>
  </div><!-- //page-content -->

  <!-- bottom-nav: 이 화면에서는 모두 비활성 -->
  <?php
  $nm_uri = $_SERVER['REQUEST_URI'] ?? '';
  $_SERVER['REQUEST_URI'] = '';
  include_once(get_base_url() . '/application/shop/views/mobile/_layout/main_menu.php');
  $_SERVER['REQUEST_URI'] = $nm_uri;
  ?>
  <!-- //bottom-nav -->
</div>

<script>
  window.addEventListener('DOMContentLoaded', function() {
    $('.js-logout').on('click', function(e) {
      e.preventDefault();
      openPopup('confirm', {
        content: t('로그아웃 하시겠습니까?'),
        secondCallback: function() {
          location.href = "/member/logout";
        }
      });
    });

    <?php if ($reqgbn == "compcert") { ?>
      setTimeout(fBizEdit, 700);
    <?php } else if ($reqgbn == "pass") { ?>
      $('#dimwrap,#dimcont2').show();
    <?php } ?>
  });

  // 사업자 정보 수정 (레이아웃 comp_info_popup 바텀시트)
  function fBizEdit() {
    if (typeof fMemUpdateType === 'function') {
      fMemUpdateType('all');
    }
  }

  function toggleAdAgree() {
    var $sw = $('#rd_agree_ad');
    var isChecked = $sw.prop('checked');
    comAjax(isChecked ? "/setting_proc/agree_ad" : "/setting_proc/disagree_ad", {}, function(ret) {
      if (ret && ret.code !== "00") {
        commonAlert((ret && ret.msg) ? ret.msg : t("처리에 실패했습니다."), function() {
          $sw.prop('checked', !isChecked);
        });
      }
    });
  }
</script>

<div id="dimwrap" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 50; background-color: #000; opacity: 0.3;"></div>
<form name="form_chk" method="post">
  <input type="hidden" name="m" value="checkplusService">
  <input type="hidden" name="EncodeData" value="<?= $enc_data ?>">
</form>
<div id="dimcont2" style="display:none; position: fixed; top: 30%; left: 5%; width: 90%; /* height: 360px; */ z-index: 21; background-color: #fff; padding: 40px;">
  <form id="frm2" name="frm2" onsubmit="return false">
    <div>
      <div style="font-size: 1.4em; font-weight: 600;"><?= t('가입자정보 수정') ?></div>
      <a href="javascript:$('#dimwrap,#dimcont2').hide();" style="position: absolute; right: 45px; font-size: 36px; top: 30px;">×</a>
    </div>
    <div style="font-size: 1.2em;">
      <div style="margin-top: 26px;font-size: 1rem;"><?= t('연락처') ?></div>
      <div>
        <input type="text" name="mm_phone" id="mm_phone" readonly placeholder="<?= t('(본인인증을 통해 입력)') ?>" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: calc(100% - 130px);">
        <button onclick="fManCheck();" style="margin-left: 9px; font-size: 16px; padding: 5px 10px;background-color: #57CCAF; color: #fff; border: 1px solid #fff"><?= t('변경(본인인증)') ?></button>
        <input type="hidden" name="mm_di" id="mm_di">
      </div>
      <div style="margin-top: 30px;font-size: 1rem;"><?= t('가입자명') ?></div>
      <div>
        <input type="text" name="mm_name" readonly placeholder="<?= t('(본인인증을 통해 입력)') ?>" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: 100%;">
      </div>
    </div>
  </form>
  <div style="text-align: center;margin-top: 20px;">
    <button id="btnSave2" style="font-size: 16px; padding: 10px 16px;background-color: #57CCAF; color: #fff; border: 1px solid #fff"><?= t('완료') ?></button>
  </div>
</div>

<script>
  function fManCheck() {
    if ($("[name=EncodeData]").val() == "") {
      alert(t("본인인증 모듈생성에 문제가 있습니다. 관리자에 문의해주세요."));
      return;
    }

    var form = $('#form_chk');
    var params = new FormData(form[0]);
    fileAjax("/member_proc/com_man_update", params, function(ret) {
      console.log(ret);
      if (ret.code == "00") {

        var os_type = "<?= $os_type ?>";
        //alert('00:'+os_type);

        if (os_type == "ios") {

          location.href = "https://nice.checkplus.co.kr/CheckPlusSafeModel/checkplus.cb?m=checkplusService&EncodeData=<?= $enc_data ?>";

        } else {

          window.open('', 'popupChk', 'width=500, height=550, top=100, left=100, fullscreen=no, menubar=no, status=no, toolbar=no, titlebar=yes, location=no, scrollbar=no');
          document.form_chk.action = "https://nice.checkplus.co.kr/CheckPlusSafeModel/checkplus.cb";
          document.form_chk.target = "popupChk";
          document.form_chk.submit();

        }


      } else {
        commonAlert(ret.msg, function() {});
      }
    });

  }

  $("#btnSave2").click(function() {

    if ($("[name=mm_name]").val() == "") {
      commonAlert(t("가입자명을 입력해주세요."), function() {
        $("[name=mm_name]").focus();
      });
      return;
    }

    if ($("[name=mm_phone]").val() == "") {
      commonAlert(t("연락처를 입력해주세요."), function() {
        $("[name=mm_phone]").focus();
      });
      return;
    }


    var form = $('#frm2');
    var params = new FormData(form[0]);
    console.log(params);
    //alert('submit');
    fileAjax("/compage_proc/com_biz_update2", params, function(ret) {
      //alert(ret);
      console.log(ret);
      if (ret.code == "00") {
        commonAlert(t("수정 되었습니다."), function() {
          //location.reload();
          location.href = '/compage/mypage';
        });
      } else if (ret.code == "01") {
        commonAlert(ret.msg, function() {
          location.href = "/member/logout";
        });
      } else {
        commonAlert(ret.msg, function() {});
      }
    });
  }); //btnSave2
</script>
