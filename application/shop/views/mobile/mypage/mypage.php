<?= getCachCss(RES_PATH . "/css/nv_head.css") ?>
<?php
$info = is_array($info ?? null) ? $info : [];
$reqgbn = $reqgbn ?? null;
$mi_name_raw = (string)($info["mm_name"] ?? "");
$mi_name = ($mi_name_raw !== "" && strpos($mi_name_raw, '010') !== 0 && strpos($mi_name_raw, 'kakao') !== 0 && strpos($mi_name_raw, 'apple') !== 0) ? $mi_name_raw : "";
$mi_join = strtoupper((string)($info["mm_join_type"] ?? ""));
$mi_join_names = ["KAKAO" => "카카오 간편로그인", "NAVER" => "네이버 간편로그인", "APPLE" => "애플 로그인", "GOOGLE" => "구글 로그인", "WECHAT" => "위챗 로그인"];
$rep_resume = (isset($rep_resume) && is_array($rep_resume) && !empty($rep_resume["ru_idx"])) ? $rep_resume : null;
$mi_sns = in_array($mi_join, ["KAKAO", "APPLE", "NAVER", "GOOGLE", "WECHAT"], true);
$mi_auth = ($mi_sns || strpos((string)($info["mm_di"] ?? ""), "MC0") === 0);
$mi_rs_cond = [];
if ($rep_resume) {
  $mi_addr = preg_split('/\s+/', trim((string)($rep_resume["ru_addr"] ?? "")));
  if (!empty($mi_addr[0])) $mi_rs_cond[] = implode(' ', array_slice($mi_addr, 0, 2));
  $mi_work = array_filter(array_map('trim', explode(',', (string)($rep_resume["ru_work"] ?? ""))));
  if ($mi_work) $mi_rs_cond[] = implode('/', array_map('t', array_slice($mi_work, 0, 2)));
  $mi_wtype = array_filter(array_map('trim', explode(',', (string)($rep_resume["ru_work_type"] ?? ""))));
  if ($mi_wtype) $mi_rs_cond[] = count($mi_wtype) > 2 ? t('근무협의') : implode('/', array_map('t', $mi_wtype));
}
$mi_agree = (($info["mm_agree_ad"] ?? "") == "Y");
$mi_ar = '<svg class="ar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
?>
<?= getCachCss(RES_PATH . "/css/nv_mypage.css") ?>
<div class="page page-mypage nv-mypage nv-head">
  <div class="top-bar">
    <a href="/mypage/index" data-url="/mypage/index" class="btn-replace"><span class="sr-text"><?= t('이전으로') ?></span></a>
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
      <?php if (!$mi_auth) : ?>
        <div class="edit"><button type="button" id="btnInfoUpdate" class="mini g" onclick="$('#dimwrap,#dimcont2').show();"><?= t('본인인증') ?></button></div>
      <?php endif; ?>
    </div>

    <div class="card me">
      <p class="card-h"><?= t('대표 이력서') ?></p>
      <?php if ($rep_resume) : ?>
        <div class="rsx">
          <p class="ti"><?= htmlspecialchars((string)($rep_resume["ru_name"] ?? ""), ENT_QUOTES) ?></p>
          <?php if ($mi_rs_cond) : ?><p class="cd"><?= htmlspecialchars(implode(' · ', $mi_rs_cond), ENT_QUOTES) ?></p><?php endif; ?>
        </div>
        <div class="row rsag">
          <span class="t"><?= t('이력서 공개') ?><small><?= t('기업이 내 이력서를 찾아서 제안을 보내요.') ?></small></span>
          <label class="sw"><input type="checkbox" id="rd_resume_show" value="<?= (int)$rep_resume["ru_idx"] ?>" role="switch" <?= (($rep_resume["ru_show_yn"] ?? "") == "Y") ? 'checked' : '' ?> onchange="toggleResumeShow();"><span></span></label>
        </div>
      <?php else : ?>
        <div class="rsx"><p class="empty"><?= t('등록된 이력서가 없어요.') ?></p></div>
      <?php endif; ?>
      <div class="edit">
        <a href="/mypage/resume_list" class="mini"><?= t('이력서 관리') ?></a>
        <?php if ($rep_resume) : ?>
          <a href="/mypage/resume_write1/<?= (int)$rep_resume["ru_idx"] ?>" class="mini g"><?= t('이력서 수정') ?></a>
        <?php else : ?>
          <a href="/mypage/resume_write1" class="mini g"><?= t('이력서 등록') ?></a>
        <?php endif; ?>
      </div>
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
      <a href="/setting/site_policy" class="row"><span class="t"><?= t('약관 및 정책') ?></span><?= $mi_ar ?></a>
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

    <?php if ($reqgbn == "pass") { ?>
      $('#dimwrap,#dimcont2').show();
    <?php } ?>
  });

  // 대표 이력서 공개/비공개
  function toggleResumeShow() {
    var $sw = $('#rd_resume_show');
    var isChecked = $sw.prop('checked');
    comAjax(isChecked ? "/mypage_proc/resume_default" : "/mypage_proc/resume_hide", {ru_idx: $sw.val()}, function(ret) {
      if (!ret || ret.code !== "00") {
        commonAlert((ret && ret.msg) ? ret.msg : t("처리에 실패했습니다."), function() {
          $sw.prop('checked', !isChecked);
        });
      }
    });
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
<div id="dimcont2" style="display:none; position: fixed; top: 30%; left: 5%; width: 90%; /* height: 252px; */ z-index: 60; background-color: #fff; padding: 40px;">
  <form id="frm21" name="frm21" onsubmit="return false">
    <div>
      <div style="font-size: 1.2em; font-weight: 600;"><?= t('가입자정보 수정') ?></div>
      <a href="javascript:$('#dimwrap,#dimcont2').hide();" style="position: absolute; right: 45px; font-size: 30px; top: 30px;">×</a>
    </div>
    <div style="font-size: 1.2em;">
      <div style="margin-top: 26px;"><?= t('연락처') ?></div>
      <div style="">
        <input type="text" name="mm_phone" id="mm_phone" readonly placeholder="<?= t('연락처(본인인증을 통해 입력)') ?>" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: calc(100% - 130px);" onfocus="commonAlert(t('본인인증을 완료하면 자동으로 입력됩니다.'),function(){});">
        <button onclick="fManCheck();" style="margin-top: 15px; font-size: 16px; padding: 5px 10px;background-color: #57CCAF; color: #fff; border: 1px solid #fff"><?= t('변경(본인인증)') ?></button>
        <input type="hidden" name="mm_di" id="mm_di">
        <input type="hidden" name="mm_sex" id="mm_sex">
      </div>
      <div style="margin-top: 30px;"><?= t('가입자명') ?></div>
      <div style="">
        <input type="text" name="mm_name" readonly placeholder="<?= t('가입자명(본인인증을 통해 입력)') ?>" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: 100%;" onfocus="commonAlert(t('본인인증을 완료하면 자동으로 입력됩니다.'),function(){});">
      </div>
      <div style="display:none;margin-top: 26px; font-size: 0.8em;">이메일주소</div>
      <div style="display:none;">
        <input type="text" name="mm_email_id" id="mm_email_id" placeholder="이메일 입력" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 14px; margin-top: 15px; width: 30%;">
        <span>@</span>
        <input type="text" name="mm_email_domain" id="mm_email_domain" placeholder="" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 14px; margin-top: 15px; width: 25%;">
        <select id="mm_email_domain_sel" style="width: 33%; padding: 5px; border: 1px solid #ccc; color:#ccc;" onchange="$('#mm_email_domain').val($(this).val());">
          <option value="">직접입력</option>
          <option value="naver.com">naver.com</option>
          <option value="hanmail.net">hanmail.net</option>
          <option value="daum.net">daum.net</option>
          <option value="nate.com">nate.com</option>
          <option value="gmail.com">gmail.com</option>
          <option value="hotmail.com">hotmail.com</option>
          <option value="lycos.com.kr">lycos.com.kr</option>
          <option value="empal.com">empal.com</option>
          <option value="cyworld.com">cyworld.com</option>
          <option value="yahoo.com">yahoo.com</option>
          <option value="paran.com">paran.com</option>
          <option value="dreamwiz.com">dreamwiz.com</option>
        </select>
        <input type="hidden" name="mm_email" id="mm_email" placeholder="이메일을 입력해 주세요" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: 100%;">
      </div>
    </div>
  </form>
  <div style="text-align: center;margin-top: 20px;">
    <button id="btnSave2" style="font-size: 16px; padding: 10px 16px;background-color: #57CCAF; color: #fff; border: 1px solid #fff"><?= t('수정완료') ?></button>
  </div>
</div>
<form name="form_chk" method="post">
  <input type="hidden" name="m" value="checkplusService">
  <input type="hidden" name="EncodeData" value="<?= $enc_data ?>">
</form>
<script>
  $("#btnSave2").click(function() {
    $("[name=mm_email]").val($("[name=mm_email_id]").val() + '@' + $("[name=mm_email_domain]").val());
    if ($("[name=mm_name]").val() == "") {
      commonAlert(t("가입자명을 입력해주세요."), function() {});
      return;
    }
    if ($("[name=mm_phone]").val() == "") {
      commonAlert(t("연락처를 입력해주세요."), function() {});
      return;
    }
    var form = $('#frm21');
    var params = new FormData(form[0]);
    fileAjax("/compage_proc/com_biz_update2", params, function(ret) {
      console.log(ret);
      if (ret.code == "00") {
        commonAlert(t("수정 되었습니다."), function() {
          location.href = '/mypage/mypage';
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
        if (os_type == "ios") {
          location.href = "https://nice.checkplus.co.kr/CheckPlusSafeModel/checkplus.cb?m=checkplusService&EncodeData=<?= $enc_data ?>";
        } else {
          window.open('', 'popupChk', 'width=500, height=550, top=100, left=100, fullscreen=no, menubar=no, status=no, toolbar=no, titlebar=yes, location=no, scrollbar=no');
          document.form_chk.action = "https://nice.checkplus.co.kr/CheckPlusSafeModel/checkplus.cb";
          document.form_chk.target = "popupChk";
          document.form_chk.submit();
        }
        //fPassSave();
      } else {
        commonAlert(ret.msg, function() {});
      }
    });
  }
</script>
