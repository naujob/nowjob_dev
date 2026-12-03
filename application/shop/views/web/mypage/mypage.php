<?php
$info = is_array($info ?? null) ? $info : [];
$rep_resume = (isset($rep_resume) && is_array($rep_resume) && !empty($rep_resume["ru_idx"])) ? $rep_resume : null;
$mi_name_raw = (string)($info["mm_name"] ?? "");
$mi_name = ($mi_name_raw !== "" && strpos($mi_name_raw, '010') !== 0 && strpos($mi_name_raw, 'kakao') !== 0 && strpos($mi_name_raw, 'apple') !== 0) ? $mi_name_raw : "";
$mi_join = strtoupper((string)($info["mm_join_type"] ?? ""));
$mi_join_names = ["KAKAO" => "카카오 간편로그인", "NAVER" => "네이버 간편로그인", "APPLE" => "애플 로그인", "GOOGLE" => "구글 로그인", "WECHAT" => "위챗 로그인"];
$mi_thumb = trim((string)($info["mm_thumb"] ?? ""));
$mi_agree = (($info["mm_agree_ad"] ?? "") == "Y");
$mi_arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';

// 대표 이력서 조건 한 줄: 지역 · 업무 · 근무형태
$mi_rs_cond = [];
if ($rep_resume) {
  $mi_addr = preg_split('/\s+/', trim((string)($rep_resume["ru_addr"] ?? "")));
  if (!empty($mi_addr[0])) $mi_rs_cond[] = implode(' ', array_slice($mi_addr, 0, 2));
  $mi_work = array_filter(array_map('trim', explode(',', (string)($rep_resume["ru_work"] ?? ""))));
  if ($mi_work) $mi_rs_cond[] = implode('/', array_map('t', array_slice($mi_work, 0, 2)));
  $mi_wtype = array_filter(array_map('trim', explode(',', (string)($rep_resume["ru_work_type"] ?? ""))));
  if ($mi_wtype) $mi_rs_cond[] = count($mi_wtype) > 2 ? t('근무협의') : implode('/', array_map('t', $mi_wtype));
}
?>
<?= getCachCss(RES_PATH . "/css/nv_mypage.css") ?>
<div id="content" class="page page-mypage">
  <main class="page-content">
    <div class="container">
      <?php $tab_on = "tab1"; ?>
      <?php $hide_tabs = true; ?>
      <?php include_once(get_base_url() . '/application/shop/views/web/mypage/top_line_2025.php'); ?>
      <!-- 회원정보 관리 -->
      <div class="nv-mypage">
        <div class="mi-h"><h3><?= t('회원정보 관리') ?></h3></div>
        <form id="frmAll" onsubmit="return false">
          <input type="hidden" name="proc_mode" value="<?= getProcMode($info) ?>" />
          <input type="hidden" name="bd_idx" value="<?= getData($info, "bd_idx") ?>" />
          <div class="mi-grid">
            <div class="mi-card top">
              <div class="mi-ct"><h4><?= t('내 정보') ?></h4></div>
              <div class="mi-biz pp">
                <div>
                  <label class="mi-logo mi-face" title="<?= t('사진 변경') ?>">
                    <input type="file" id="newProfile" name="profile2" accept="image/*">
                    <span class="pv">
                      <img id="profilePhoto" src="<?= htmlspecialchars($mi_thumb, ENT_QUOTES) ?>" alt="<?= t('프로필 이미지') ?>"<?= $mi_thumb === "" ? ' style="display:none"' : '' ?> onerror="this.style.display='none';$('#profilePhotoNo').show();">
                      <span class="no" id="profilePhotoNo"<?= $mi_thumb !== "" ? ' style="display:none"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg></span>
                    </span>
                    <span class="cam"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg></span>
                  </label>
                  <p class="mi-logo-g"><?= t('프로필 · 권장 800×800(1:1)') ?></p>
                </div>
                <dl class="mi-rows">
                  <div class="mi-row"><dt><?= t('이름') ?></dt><dd<?= $mi_name === "" ? ' class="muted"' : '' ?>><?= $mi_name !== "" ? htmlspecialchars($mi_name, ENT_QUOTES) : t('등록된 이름이 없어요') ?></dd></div>
                  <div class="mi-row"><dt><?= t('연락처') ?></dt><dd><?= htmlspecialchars((string)($info["mm_phone"] ?? ""), ENT_QUOTES) ?></dd></div>
                  <div class="mi-row"><dt><?= t('로그인 방법') ?></dt><dd>
                    <?php if ($mi_join === "KAKAO") : ?><span class="mi-sns"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 4C7 4 3 7.1 3 11c0 2.5 1.7 4.7 4.2 6l-1 3.6c-.1.3.3.6.6.4l4.2-2.8c.3 0 .7.1 1 .1 5 0 9-3.1 9-7S17 4 12 4z"/></svg></span><?php endif; ?>
                    <?= isset($mi_join_names[$mi_join]) ? t($mi_join_names[$mi_join]) : t('휴대폰 번호 로그인') ?>
                  </dd></div>
                </dl>
              </div>
            </div>

            <div class="mi-card top">
              <div class="mi-ct"><h4><?= t('대표 이력서') ?></h4></div>
              <div class="mi-rs">
                <?php if ($rep_resume) : ?>
                  <p class="ti"><?= htmlspecialchars((string)($rep_resume["ru_name"] ?? ""), ENT_QUOTES) ?></p>
                  <?php if ($mi_rs_cond) : ?><p class="cd"><?= htmlspecialchars(implode(' · ', $mi_rs_cond), ENT_QUOTES) ?></p><?php endif; ?>
                  <div class="ag">
                    <div><b><?= t('이력서 공개') ?></b><p><?= t('기업이 내 이력서를 찾아서 제안을 보내요.') ?></p></div>
                    <label class="mi-sw"><input type="checkbox" id="rd_resume_show" value="<?= (int)$rep_resume["ru_idx"] ?>" role="switch" <?= (($rep_resume["ru_show_yn"] ?? "") == "Y") ? 'checked' : '' ?> onchange="toggleResumeShow();"><span></span><i class="sr-text"><?= t('이력서 공개') ?></i></label>
                  </div>
                <?php else : ?>
                  <p class="empty"><?= t('등록된 이력서가 없어요.') ?></p>
                <?php endif; ?>
              </div>
              <div class="mi-corner">
                <a href="/mypage/resume_list" class="mi-btn"><?= t('이력서 관리') ?></a>
                <?php if ($rep_resume) : ?>
                  <a href="/mypage/resume_write/<?= (int)$rep_resume["ru_idx"] ?>" class="mi-btn g"><?= t('이력서 수정') ?></a>
                <?php else : ?>
                  <a href="/mypage/resume_write" class="mi-btn g"><?= t('이력서 등록') ?></a>
                <?php endif; ?>
              </div>
            </div>

            <div class="mi-card">
              <div class="mi-ct"><h4><?= t('알림·수신 동의') ?></h4></div>
              <div class="mi-ag">
                <div>
                  <b><?= t('맞춤형 서비스·광고 수신 동의') ?> <small><?= t('(선택)') ?></small></b>
                  <p><?= t('A.I 매칭 등 나에게 맞는 혜택 알림을 받아요.') ?></p>
                </div>
                <label class="mi-sw"><input type="checkbox" id="rd_agree_ad" name="rd_agree_ad" value="1" role="switch" <?= $mi_agree ? 'checked' : '' ?> onchange="toggleAdAgree();"><span></span><i class="sr-text"><?= t('맞춤형 서비스·광고 수신 동의') ?></i></label>
              </div>
              <button type="button" class="mi-lk" onclick="openAdAgreeTermsPanel();"><span><?= t('수신 동의 내용 보기') ?></span><?= $mi_arrow ?></button>
            </div>

            <div class="mi-card">
              <div class="mi-ct"><h4><?= t('고객지원') ?></h4></div>
              <a href="/community/notice_list" class="mi-lk"><span><?= t('공지사항') ?></span><?= $mi_arrow ?></a>
              <a href="/mypage/qna_list" class="mi-lk"><span><?= t('1:1 문의하기') ?></span><?= $mi_arrow ?></a>
            </div>
          </div>
        </form>
        <div class="mi-foot">
          <button type="button" class="mi-logout js-logout"><?= t('로그아웃') ?></button>
          <a href="/setting/fire_step1"><?= t('회원탈퇴') ?></a>
        </div>
      </div>
    </div>
  </main><!-- //page-content -->
</div><!-- //page -->
<div id="dimwrap" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 10; background-color: #000; opacity: 0.3;"></div>
<form name="form_chk" method="post">
  <input type="hidden" name="m" value="checkplusService">
  <input type="hidden" name="EncodeData" value="<?= $enc_data ?>">
</form>
<form id="frm2" name="frm2" onsubmit="return false">
  <input type="hidden" name="mm_name" readonly placeholder="<?= t('가입자명(본인인증을 통해 입력)') ?>" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: 100%;" onfocus="commonAlert(t('본인인증을 완료하면 자동으로 입력됩니다.'),function(){});">
  <input type="hidden" name="mm_phone" id="mm_phone" readonly placeholder="<?= t('연락처(본인인증을 통해 입력)') ?>" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: calc(100% - 130px);" onfocus="commonAlert(t('본인인증을 완료하면 자동으로 입력됩니다.'),function(){});">
  <input type="hidden" name="mm_di" id="mm_di">
  <input type="hidden" name="mm_sex" id="mm_sex">
</form>

<div id="dimcont2" style="display:none; position: fixed; top: 30%; left: calc(50% - 250px); width: 500px; height: 252px; z-index: 20; background-color: #fff; padding: 40px;">
  <form id="frm21" name="frm21" onsubmit="return false">
    <div>
      <div style="font-size: 1.4em; font-weight: 600;"><?= t('가입자정보 수정') ?></div>
      <a href="javascript:$('#dimwrap,#dimcont2').hide();" style="position: absolute; right: 45px; font-size: 36px; top: 30px;">×</a>
    </div>
    <div style="font-size: 1.2em;">
      <div style="display:none;margin-top: 30px;"><?= t('가입자명') ?></div>
      <div style="display:none;">
        <!--<input type="text" name="mm_name" readonly placeholder="가입자명(본인인증을 통해 입력)" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: 100%;" onfocus="commonAlert('본인인증을 완료하면 자동으로 입력됩니다.',function(){});">-->
      </div>
      <div style="display:none;margin-top: 26px;"><?= t('연락처') ?></div>
      <div style="display:none;">
        <!--<input type="text" name="mm_phone" id="mm_phone" readonly placeholder="연락처(본인인증을 통해 입력)" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: calc(100% - 130px);" onfocus="commonAlert('본인인증을 완료하면 자동으로 입력됩니다.',function(){});">-->
        <button onclick="fManCheck();" style="margin-left: 15px; font-size: 16px; padding: 5px 10px;background-color: #57CCAF; color: #fff; border: 1px solid #fff"><?= t('변경(본인인증)') ?></button>
        <!--<input type="hidden" name="mm_di" id="mm_di">-->
      </div>
      <div style="margin-top: 26px;"><?= t('이메일주소') ?></div>
      <div>
        <input type="text" name="mm_email" id="mm_email" placeholder="<?= t('이메일을 입력해 주세요') ?>" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: 100%;">
      </div>
    </div>
  </form>
  <div style="text-align: center;margin-top: 20px;">
    <button id="btnSave2" style="font-size: 16px; padding: 10px 16px;background-color: #57CCAF; color: #fff; border: 1px solid #fff"><?= t('수정완료') ?></button>
  </div>
</div>
<div id="dimcont3" style="display:none; position: fixed; top: 30%; left: calc(50% - 250px); width: 500px; height: 500px; z-index: 20; background-color: #fff; padding: 40px;">
  <form id="frm3" name="frm3" onsubmit="return false">
    <div>
      <div style="font-size: 1.4em; font-weight: 600;"><?= t('비밀번호 수정') ?></div>
      <a href="javascript:$('#dimwrap,#dimcont3').hide();" style="position: absolute; right: 45px; font-size: 36px; top: 30px;">×</a>
    </div>
    <div style="font-size: 1.2em;">
      <div style="margin-top: 30px;"><?= t('기존 비밀번호') ?></div>
      <div>
        <input type="password" name="mm_pass_old" placeholder="<?= t('현재 비밀번호 입력') ?>" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: 100%;">
      </div>
      <div style="margin-top: 26px;"><?= t('새 비밀번호') ?></div>
      <div>
        <input type="password" name="mm_pass" id="mm_pass" placeholder="<?= t('새 비밀번호 입력') ?>" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: 100%;">
      </div>
      <div style="font-size: 16px; margin-top: 10px; color: #F86048;"><?= t('비밀번호는 8~20자의 영문,숫자,최소한 하나의 특수문자(@,$,!,%,*,?,&)를 포함해야 합니다.') ?></div>
      <div style="margin-top: 26px;"><?= t('새 비밀번호 확인') ?></div>
      <div>
        <input type="password" name="mm_pass2" id="mm_pass2" placeholder="<?= t('새 비밀번호 확인') ?>" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: 100%;">
      </div>
    </div>
  </form>
  <div style="text-align: center;margin-top: 20px;">
    <button id="btnSave3" style="font-size: 16px; padding: 10px 16px;background-color: #57CCAF; color: #fff; border: 1px solid #fff"><?= t('수정완료') ?></button>
  </div>
</div>
<!-- 약관동의 모달 팝업 -->
<div id="dimcont6" style="display:none; position: fixed; top: 10%; left: calc(50% - 300px); width: 600px; max-height: 80%; z-index: 20; background-color: #fff; padding: 40px; overflow-y: auto; border-radius: 8px;">
  <div>
    <div style="font-size: 1.4em; font-weight: 600;"><?= t('맞춤형 서비스/광고 개인정보 수집 및 이용동의(선택)') ?></div>
    <a href="javascript:$('#dimwrap,#dimcont6').hide();" style="position: absolute; right: 45px; font-size: 36px; top: 30px; cursor: pointer;">×</a>
  </div>
  <div class="terms-wrap" style="margin-top: 30px; font-size: 0.95em; line-height: 1.8; color: #333;">
    <?php
      echo isset($info["adv_pc"]) ? $info["adv_pc"] : t("약관 내용이 등록되지 않았습니다.");
    ?>
  </div>
  <div style="text-align: center; margin-top: 30px;">
      <button type="button" onclick="checkAdAgreeContent();" style="font-size: 16px; padding: 10px 16px; background-color: #57CCAF; color: #fff; border: 1px solid #fff; cursor: pointer;"><?= t('확인') ?></button>
  </div>
</div>

<script>
function openAdAgreeTermsPanel() {
    $('#dimwrap,#dimcont6').show();
}

function checkAdAgreeContent() {
    var params = {};
    comAjax("/setting_proc/agree_ad", params, function(ret) {
        if (ret && ret.code === "00") {
            $('#rd_agree_ad').prop('checked', true);
            $('#dimwrap,#dimcont6').hide();
        } else {
            commonAlert((ret && ret.msg) ? ret.msg : t("처리에 실패했습니다."), function(){});
        }
    });
}

function toggleAdAgree() {
    var isChecked = $('#rd_agree_ad').prop('checked');
    var params = {};

    if (isChecked) {
        // 체크된 경우 - 동의
        comAjax("/setting_proc/agree_ad", params, function(ret) {
            if (ret && ret.code !== "00") {
                commonAlert((ret && ret.msg) ? ret.msg : t("처리에 실패했습니다."), function(){
                    $('#rd_agree_ad').prop('checked', false);
                });
            }
        });
    } else {
        // 체크 해제된 경우 - 해제
        comAjax("/setting_proc/disagree_ad", params, function(ret) {
            if (ret && ret.code !== "00") {
                commonAlert((ret && ret.msg) ? ret.msg : t("처리에 실패했습니다."), function(){
                    $('#rd_agree_ad').prop('checked', true);
                });
            }
        });
    }
}
</script>
<div id="dimcont8" style="display:none; position: fixed; top: 33%; left: calc(50% - 230px); width: 460px; height: 410px; z-index: 20; background-color: #fff; padding: 40px;">
  <div style="font-size: 1.2em;">
    <div style="margin-top: 30px; font-size: 1.2em; font-weight: 600; text-align: center; margin-bottom: 50px;"><?= t('인증된 전화번호와') ?> <font style="color:red;"><?= t('일치') ?></font><?= t('하지 않습니다.') ?></div>
    <div style="font-size: 0.9em;">
      <?= t('인증된 전화번호로 PASS 인증을 진행해주세요.') ?><br>
      <?= t('기타 사유로 전화번호 변경시 고객센터(032-833-0018)에') ?><br><?= t('문의해주세요.') ?>
    </div>
  </div>
  <div style="text-align: center;margin-top: 20px;">
    <button onclick="$('#dimcont8').hide();" style="font-size: 16px; padding: 10px 16px;background-color: #57CCAF; color: #fff; border: 1px solid #fff"><?= t('확인') ?></button>
  </div>
</div>
<div id="dimcont7" style="display:none; position: fixed; top: 30%; left: calc(50% - 250px); width: 380px; height: 625px; z-index: 20; background-color: #fff; padding: 40px;">
  <div>
    <div style="font-size: 1.4em; font-weight: 600;"><?= t('프로필사진 변경') ?></div>
    <div id="profileCancel" style="position: absolute; right: 45px; font-size: 36px; top: 30px;cursor:pointer;">×</div>
  </div>
  <div style="">
    <link type='text/css' rel='stylesheet' href='/resource/shop/web/css/cropper.min.css?vs=1753162724' />
    <script src='/resource/shop/web/js/lib/cropper.min.js?vs=1753162724'></script>
    <style>
      .crop-wrapper {
        position: relative;
        width: 300px;
        height: 450px;
        margin: 20px 0;
      }

      .cropper-view-box {
        border-radius: 50%;
      }

      .cropper-crop-box {
        border-radius: 50%;
        overflow: hidden;
      }
    </style>
    <div class="crop-wrapper">
      <img id="previewImage" style="max-width: 100%;" />
    </div>
    <div style="text-align: center;margin-top: 20px;">
      <button id="profileCrop" style="font-size: 16px; padding: 10px 16px;background-color: #57CCAF; color: #fff; border: 1px solid #fff"><?= t('수정완료') ?></button>
    </div>
  </div>
</div>
<script>
  let profileBlob = null;
  $(document).ready(function() {
    const $previewImage = $('#previewImage');
    const $newInput = $('#newProfile');
    const $resultCanvas = $('#profilePhoto');
    const $cancel = $('#profileCancel');
    const $crop = $('#profileCrop');
    let cropper;

    $newInput.on('click', function() {
      this.value = null;
    });

    $newInput.on('change', function(e) {
      const file = e.target.files[0];
      if (!file) return;
      $('#dimwrap, #dimcont7').show();

      const url = URL.createObjectURL(file);
      $previewImage.attr('src', url);

      $previewImage.on('load', function() {
        if (cropper) cropper.destroy();
        cropper = new Cropper(this, {
          aspectRatio: 1,
          viewMode: 1,
          background: false,
          dragMode: 'move',
          guides: true,
          highlight: false,
          cropBoxMovable: false,
          cropBoxResizable: false,
          autoCropArea: 1,
        });
      });
    });

    $cancel.on('click', function() {
      profileBlob = null;
      $('#dimwrap, #dimcont7').hide();
    });

    // 사진을 자르면 바로 저장
    $crop.on('click', function() {
      if (!cropper) return;

      const profileCanvas = cropper.getCroppedCanvas({
        width: 300,
        height: 300,
        imageSmoothingQuality: 'high',
      });
      if (!profileCanvas) {
        commonAlert(t('이미지가 생성되지 않았습니다.'), function() {});
        return;
      }
      const newProfile = profileCanvas.toDataURL('image/png');

      profileCanvas.toBlob(function(blob) {
        profileBlob = blob;
        if (!profileBlob) {
          commonAlert(t('새로운 프로필사진을 확인해주세요.'), function() {});
          return;
        }
        var params = new FormData($('#frmAll')[0]);
        params.append('mm_thumb', profileBlob, 'newProfile.png');
        fileAjax("/compage_proc/com_biz_updateAll", params, function(ret) {
          if (ret.code == "00") {
            $resultCanvas.attr('src', newProfile).show();
            $('#profilePhotoNo').hide();
            $('#dimwrap, #dimcont7').hide();
            commonAlert(t("수정 되었습니다."), function() {});
          } else {
            commonAlert(ret.msg, function() {});
          }
        });
      }, 'image/png');
    });

    $('.js-logout').on('click', function() {
      openPopup('confirm', {
        content: t('로그아웃 하시겠습니까?'),
        secondCallback: function() {
          location.href = "/member/logout";
        }
      });
    });

    $("#btnSave2").click(function() {
      if ($("[name=mm_email]").val() == "") {
        commonAlert(t("이메일을 입력 해주세요."), function() {
          $("[name=mm_email]").focus();
        });
        return;
      }

      var form = $('#frm21');
      var params = new FormData(form[0]);
      fileAjax("/compage_proc/com_biz_update4", params, function(ret) {
        if (ret.code == "00") {
          commonAlert(t("수정 되었습니다."), function() {
            location.reload();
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

    $("#btnSave3").click(function() {
      if ($("[name=mm_pass_old]").val() == "") {
        commonAlert(t("기존 비밀번호을 입력해주세요."), function() {
          $("[name=mm_pass_old]").focus();
        });
        return;
      }

      if ($("[name=mm_pass]").val() == "") {
        commonAlert(t("새 비밀번호를 입력해주세요."), function() {
          $("[name=mm_pass]").focus();
        });
        return;
      }

      if (fPassValid() === false) {
        commonAlert(t("비밀번호 규칙에 맞지 않습니다.<br>비밀번호는 8~20자의 영문,숫자,최소한 하나의 특수문자(@,$,!,%,*,?,&)를 포함해야 합니다."), function() {
          $("[name=mm_pass]").focus();
        });
        return;
      }

      if ($("[name=mm_pass2]").val() == "") {
        commonAlert(t("새 비밀번호 확인을 입력 해주세요."), function() {
          $("[name=mm_pass2]").focus();
        });
        return;
      }

      if ($("[name=mm_pass]").val() != $("[name=mm_pass2]").val()) {
        commonAlert(t("새 비밀번호 확인이 일치하지 않습니다."), function() {
          $("[name=mm_pass2]").focus();
        });
        return;
      }

      var form = $('#frm3');
      var params = new FormData(form[0]);
      fileAjax("/compage_proc/com_biz_update3", params, function(ret) {
        if (ret.code == "00") {
          commonAlert(t("수정 되었습니다."), function() {
            location.reload();
          });
        } else {
          commonAlert(ret.msg, function() {});
        }
      });
    }); //btnSave3

    <?php if (($reqgbn ?? null) == "pass") { ?>
      $('#dimwrap,#dimcont2').show();
    <?php } ?>
  }); //ready

  // 대표 이력서 공개/비공개
  function toggleResumeShow() {
    var $sw = $('#rd_resume_show');
    var isChecked = $sw.prop('checked');
    var url = isChecked ? "/mypage_proc/resume_default" : "/mypage_proc/resume_hide";
    comAjax(url, {ru_idx: $sw.val()}, function(ret) {
      if (ret && ret.code == "00") {
        commonAlert(isChecked ? t("이력서를 공개했어요.") : t("이력서를 비공개로 바꿨어요."), function() {});
      } else {
        commonAlert((ret && ret.msg) ? ret.msg : t("처리에 실패했습니다."), function() {
          $sw.prop('checked', !isChecked);
        });
      }
    });
  }

  function fPassValid() {
    var password = $("[name=mm_pass]").val();
    var regex = /^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&#]{8,20}$/;
    return regex.test(password);
  }

  function fManCheck() {
    if ($("[name=EncodeData]").val() == "") {
      commonAlert(t("본인인증 모듈생성에 문제가 있습니다. 관리자에 문의해주세요."), function() {});
      return;
    }

    var form = $('#form_chk');
    var params = new FormData(form[0]);
    fileAjax("/member_proc/com_man_update", params, function(ret) {
      if (ret.code == "00") {
        window.open('', 'popupChk', 'width=500, height=550, top=100, left=100, fullscreen=no, menubar=no, status=no, toolbar=no, titlebar=yes, location=no, scrollbar=no');
        document.form_chk.action = "https://nice.checkplus.co.kr/CheckPlusSafeModel/checkplus.cb";
        document.form_chk.target = "popupChk";
        document.form_chk.submit();
        fPassSave();
      } else {
        commonAlert(ret.msg, function() {});
      }
    });
  }

  function fPassSave() {
    if ($('#mm_di').val() == '') {
      setTimeout(function() {
        fPassSave();
      }, 1000);
      return;
    }

    setTimeout(function() {
      var form = $('#frm2');
      var params = new FormData(form[0]);
      fileAjax("/compage_proc/com_biz_update2", params, function(ret) {
        if (ret.code == "00") {
          commonAlert(t("인증이 완료 되었습니다."), function() {
            location.reload();
          });
        } else {
          commonAlert(ret.msg, function() {});
        }
      });
    }, 1000);
  }
</script>
