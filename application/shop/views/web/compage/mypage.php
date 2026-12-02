<?php
function fBizNoMasking($bizNo)
{
  $bizNo = (string)$bizNo;
  if ($bizNo === "") return "";
  return substr($bizNo, 0, 3) . '-' . substr($bizNo, 3, 2) . '-' . str_repeat('*', 5);
}

$info = is_array($info ?? null) ? $info : [];
$mi_name_raw = (string)($info["mm_name"] ?? "");
$mi_name = ($mi_name_raw !== "" && strpos($mi_name_raw, '010') !== 0 && strpos($mi_name_raw, 'kakao') !== 0 && strpos($mi_name_raw, 'apple') !== 0) ? $mi_name_raw : "";
$mi_join = strtoupper((string)($info["mm_join_type"] ?? ""));
$mi_join_names = ["KAKAO" => "카카오 간편로그인", "NAVER" => "네이버 간편로그인", "APPLE" => "애플 로그인", "GOOGLE" => "구글 로그인", "WECHAT" => "위챗 로그인"];
$mi_cert = !empty($info["mm_comp_num"]);
$mi_thumb = trim((string)($info["mm_thumb"] ?? ""));
$mi_agree = (($info["mm_agree_ad"] ?? "") == "Y");
$mi_arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
?>
<?= getCachCss(RES_PATH . "/css/nv_mypage.css") ?>
<div id="content" class="page page-mypage mypage-info">
  <main class="page-content">
    <div class="container">
      <?php $tab_on = "tab1"; ?>
      <?php $hide_tabs = true; ?>
      <?php include_once(get_base_url() . '/application/shop/views/web/compage/top_line.php'); ?>
      <!-- 회원정보 관리 -->
      <div class="nv-mypage">
        <div class="mi-h"><h3><?= t('회원정보 관리') ?></h3></div>
        <form id="frmAll" onsubmit="return false">
          <input type="hidden" name="proc_mode" value="<?= getProcMode($info) ?>" />
          <input type="hidden" name="bd_idx" value="<?= getData($info, "bd_idx") ?>" />
          <input type="hidden" name="mm_thumb_del" value="" />
          <div class="mi-grid">
            <div class="mi-card top">
              <div class="mi-ct"><h4><?= t('내 정보') ?></h4></div>
              <dl class="mi-rows">
                <div class="mi-row"><dt><?= t('이름') ?></dt><dd<?= $mi_name === "" ? ' class="muted"' : '' ?>><?= $mi_name !== "" ? htmlspecialchars($mi_name, ENT_QUOTES) : t('등록된 이름이 없어요') ?></dd></div>
                <div class="mi-row"><dt><?= t('연락처') ?></dt><dd><?= htmlspecialchars((string)($info["mm_phone"] ?? ""), ENT_QUOTES) ?></dd></div>
                <div class="mi-row"><dt><?= t('로그인 방법') ?></dt><dd>
                  <?php if ($mi_join === "KAKAO") : ?><span class="mi-sns"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 4C7 4 3 7.1 3 11c0 2.5 1.7 4.7 4.2 6l-1 3.6c-.1.3.3.6.6.4l4.2-2.8c.3 0 .7.1 1 .1 5 0 9-3.1 9-7S17 4 12 4z"/></svg></span><?php endif; ?>
                  <?= isset($mi_join_names[$mi_join]) ? t($mi_join_names[$mi_join]) : t('휴대폰 번호 로그인') ?>
                </dd></div>
              </dl>
            </div>

            <div class="mi-card top">
              <div class="mi-ct"><h4><?= t('기업정보') ?></h4>
                <?php if ($mi_cert) : ?><span class="mi-chip"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg><?= t('사업자 인증') ?></span><?php endif; ?>
              </div>
              <div class="mi-biz">
                <div>
                  <label class="mi-logo" title="<?= t('로고 변경') ?>">
                    <input type="file" id="newLogo" accept="image/*">
                    <span class="pv">
                      <img id="companyLogo" src="<?= htmlspecialchars($mi_thumb, ENT_QUOTES) ?>" alt="<?= t('회사 로고') ?>"<?= $mi_thumb === "" ? ' style="display:none"' : '' ?> onerror="this.style.display='none';$('#companyLogoNo').show();">
                      <span class="no" id="companyLogoNo"<?= $mi_thumb !== "" ? ' style="display:none"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V7l6-3v17M10 21h10V10l-6-2"/><path d="M7 9v.01M7 12v.01M7 15v.01M14 13h2M14 16h2"/></svg></span>
                    </span>
                    <?php if ($mi_thumb !== "") : ?>
                      <button type="button" class="del" onclick="event.preventDefault();fThumbDel();"><?= t('삭제') ?></button>
                    <?php endif; ?>
                    <span class="cam"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg></span>
                  </label>
                  <p class="mi-logo-g"><?= t('기업 로고 · 권장 800×600(4:3)') ?></p>
                </div>
                <dl class="mi-rows">
                  <div class="mi-row"><dt><?= t('사업자명') ?></dt><dd<?= $mi_cert ? '' : ' class="muted"' ?>><?= $mi_cert ? htmlspecialchars((string)($info["mm_comp_name"] ?? ""), ENT_QUOTES) : t('사업자 인증이 필요해요') ?></dd></div>
                  <div class="mi-row"><dt><?= t('사업자등록번호') ?></dt><dd<?= $mi_cert ? '' : ' class="muted"' ?>><?= $mi_cert ? fBizNoMasking($info["mm_comp_num"]) : '-' ?></dd></div>
                </dl>
              </div>
              <div class="mi-corner">
                <button type="button" id="btnBizUpdate" class="mi-btn<?= $mi_cert ? '' : ' g' ?>" onclick="fBizEdit();"><?= $mi_cert ? t('수정') : t('사업자 인증') ?></button>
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
              <a href="/compage/qna_list" class="mi-lk"><span><?= t('1:1 문의하기') ?></span><?= $mi_arrow ?></a>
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

<script>
  // 기업 로고: 고르면 800×600으로 맞춰 바로 저장
  $(document).ready(function() {
    const $newInput = $('#newLogo');
    const $resultCanvas = $('#companyLogo');

    $newInput.on('click', function() {
      this.value = null;
    });

    $newInput.on('change', function(e) {
      const file = e.target.files[0];
      if (!file) return;

      if (!file.type.match('image.*')) {
        commonAlert(t('이미지 파일만 업로드 가능합니다.'), function() {});
        return;
      }

      const reader = new FileReader();
      reader.onload = function(event) {
        const img = new Image();
        img.onload = function() {
          const targetWidth = 800;
          const targetHeight = 600;
          const profileCanvas = document.createElement('canvas');
          profileCanvas.width = targetWidth;
          profileCanvas.height = targetHeight;
          const ctx = profileCanvas.getContext('2d');
          ctx.fillStyle = '#ffffff';
          ctx.fillRect(0, 0, targetWidth, targetHeight);
          ctx.drawImage(img, 0, 0, targetWidth, targetHeight);

          const newProfile = profileCanvas.toDataURL('image/png');
          profileCanvas.toBlob(function(blob) {
            if (!blob) {
              commonAlert(t('이미지 생성 실패. 다시 시도해주세요.'), function() {});
              return;
            }
            fLogoSave(blob, function() {
              $resultCanvas.attr('src', newProfile).show();
              $('#companyLogoNo').hide();
            });
          }, 'image/png');
        };
        img.src = event.target.result;
      };
      reader.readAsDataURL(file);
    });

    $('.js-logout').on('click', function() {
      openPopup('confirm', {
        content: t('로그아웃 하시겠습니까?'),
        secondCallback: function() {
          location.href = "/member/logout";
        }
      });
    });
  });

  function fLogoSave(blob, done) {
    var params = new FormData($('#frmAll')[0]);
    if (blob) {
      params.append('mm_thumb', blob, 'newlogo.png');
    }
    fileAjax("/compage_proc/com_biz_updateAll", params, function(ret) {
      if (ret.code == "00") {
        commonAlert(t("수정 되었습니다."), function() {
          if (done) {
            done();
          } else {
            location.reload();
          }
        });
      } else {
        commonAlert(ret.msg, function() {});
      }
    });
  }

  // 기업로고 삭제 함수
  function fThumbDel() {
    openPopup('confirm', {
      content: t("삭제 하시겠습니까?"),
      danger: true,
      firstButton: t('취소'),
      secondButton: t('확인'),
      firstCallback: function() {},
      secondCallback: function() {
        $('input[name=mm_thumb_del]').val('Y');
        fLogoSave(null);
      },
    });
  }

  // 사업자 정보 수정 팝업 (레이아웃 comp_info_popup)
  function fBizEdit() {
    $('#dimwrap,#dimcont').show();
    if (typeof fMemUpdateType === 'function') {
      fMemUpdateType('all');
    }
  }

  // 비밀번호 유효성 검사 함수
  function fPassValid() {
    var password = $("[name=mm_pass]").val();
    var regex = /^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,20}$/;
    return regex.test(password);
  }

  // 비밀번호 변경 버튼 클릭 이벤트
  $(document).ready(function() {
    $("#btnSave3").click(function() {
      // 기존 비밀번호 확인
      if ($("[name=mm_pass_old]").val() == "") {
        commonAlert(t("기존 비밀번호를 입력해주세요."), function() {
          $("[name=mm_pass_old]").focus();
        });
        return;
      }

      // 새 비밀번호 확인
      if ($("[name=mm_pass]").val() == "") {
        commonAlert(t("새 비밀번호를 입력해주세요."), function() {
          $("[name=mm_pass]").focus();
        });
        return;
      }

      // 비밀번호 규칙 검증
      if (fPassValid() === false) {
        commonAlert(t("비밀번호 규칙에 맞지 않습니다.<br>비밀번호는 8~20자의 영문,숫자,최소한 하나의 특수문자(@,$,!,%,*,?,&)를 포함해야 합니다."), function() {
          $("[name=mm_pass]").focus();
        });
        return;
      }

      // 새 비밀번호 확인 입력 확인
      if ($("[name=mm_pass2]").val() == "") {
        commonAlert(t("새 비밀번호 확인을 입력해주세요."), function() {
          $("[name=mm_pass2]").focus();
        });
        return;
      }

      // 비밀번호 일치 확인
      if ($("[name=mm_pass]").val() != $("[name=mm_pass2]").val()) {
        commonAlert(t("새 비밀번호 확인이 일치하지 않습니다."), function() {
          $("[name=mm_pass2]").focus();
        });
        return;
      }

      // 서버에 전송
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
    });

    // 비밀번호 입력 시 실시간 규칙 검증
    $("[name=mm_pass]").on("input", function() {
      var password = $(this).val();
      var regex = /^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,20}$/;

      if (regex.test(password)) {
        $(this).css("border-bottom-color", "#57CCAF");
      } else {
        $(this).css("border-bottom-color", "#F86048");
      }
    });
  });
</script>

<!-- 팝업 배경 -->
<div id="dimwrap" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); z-index: 15;"></div>

<!-- 비밀번호 변경 팝업 -->
<div id="dimcont3" style="display:none; position: fixed; top: 30%; left: calc(50% - 250px); width: 500px; height: 500px; z-index: 20; background-color: #fff; padding: 40px;">
  <form id="frm3" name="frm3" onsubmit="return false">
  <div>
    <div style="font-size: 1.4em; font-weight: 600;"><?= t('비밀번호 변경') ?></div>
    <a href="javascript:$('#dimwrap,#dimcont3').hide();" style="position: absolute; right: 45px; font-size: 36px; top: 30px;">×</a>
  </div>
  <div style="font-size: 1.2em;">
    <div style="margin-top: 30px;"><?= t('기존 비밀번호') ?></div>
    <div style="position:relative;">
      <input type="password" name="mm_pass_old" id="mm_pass_old" placeholder="<?= t('현재 비밀번호 입력') ?>" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: 100%;">
      <span class="toggle-password" id="toggle-password0" style="position:absolute;right:0;top:3px;">
        <img id="eye_icon0" src="/resource/shop/web/img/eye_close.png" style="margin-top:15px; margin-right: 10px; width: 24px;">
      </span>
    </div>
    <div style="margin-top: 26px;"><?= t('새 비밀번호') ?></div>
    <div style="position:relative;">
      <input type="password" name="mm_pass" id="mm_pass" placeholder="<?= t('새 비밀번호 입력') ?>" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: 100%;">
      <span class="toggle-password" id="toggle-password1" style="position:absolute;right:0;top:3px;">
        <img id="eye_icon1" src="/resource/shop/web/img/eye_close.png" style="margin-top:15px; margin-right: 10px; width: 24px;">
      </span>
    </div>
    <div style="font-size: 16px; margin-top: 10px; color: #F86048;"><?= t('비밀번호는 8~20자의 영문,숫자,최소한 하나의 특수문자(@,$,!,%,*,?,&)를 포함해야 합니다.') ?></div>
    <div style="margin-top: 26px;"><?= t('새 비밀번호 확인') ?></div>
    <div style="position:relative;">
      <input type="password" name="mm_pass2" id="mm_pass2" placeholder="<?= t('새 비밀번호 확인') ?>" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: 100%;">
      <span class="toggle-password" id="toggle-password2" style="position:absolute;right:0;top:3px;">
        <img id="eye_icon2" src="/resource/shop/web/img/eye_close.png" style="margin-top:15px; margin-right: 10px; width: 24px;">
      </span>
    </div>
  </div>
  </form>
  <div style="text-align: center;margin-top: 20px;">
      <button id="btnSave3" style="font-size: 16px; padding: 10px 16px;background-color: #57CCAF; color: #fff; border: 1px solid #fff"><?= t('변경완료') ?></button>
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
      echo isset($info["adv_pc"]) ? $info["adv_pc"] : t("약관 내용을 로드할 수 없습니다.");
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
