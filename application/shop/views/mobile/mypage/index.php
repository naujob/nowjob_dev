<?php
$mem_info = is_array($mem_info ?? null) ? $mem_info : [];
$gbn = $gbn ?? "";
if (in_array($gbn, ["setting", "pass"], true)) {
  echo "<script>location.replace('/mypage/mypage" . ($gbn === "pass" ? "/pass" : "") . "');</script>";
}
$nm_raw = (string)($mem_info["mm_name"] ?? "");
$nm_name = ($nm_raw !== "" && strpos($nm_raw, '010') !== 0 && strpos($nm_raw, 'kakao') !== 0 && strpos($nm_raw, 'apple') !== 0) ? $nm_raw : t('회원');
$nm_thumb = trim((string)($mem_info["mm_thumb"] ?? ""));
$nm_ar = '<svg class="ar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
?>
<?= getCachCss(RES_PATH . "/css/nv_mypage.css") ?>
<div class="page page-mypage nv-mypage is-home">
  <div class="page-content">

    <!-- 프로필 띠 -->
    <div class="nm-band">
      <a href="/mypage/mypage" class="gear" aria-label="<?= t('회원정보 관리') ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg></a>
      <div class="nm-top">
        <form id="frm" onsubmit="return false">
          <label class="nm-lg">
            <input type="file" id="newProfile" name="mm_img1" accept="image/*">
            <?php if ($nm_thumb !== "") : ?>
              <img id="profilePhoto" src="<?= htmlspecialchars($nm_thumb, ENT_QUOTES) ?>" alt="<?= t('프로필 사진') ?>" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
            <?php else : ?>
              <img id="profilePhoto" src="" alt="<?= t('프로필 사진') ?>" style="display:none">
            <?php endif; ?>
            <span class="no"<?= $nm_thumb !== "" ? ' style="display:none"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg></span>
            <i class="nm-cam" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg></i>
          </label>
        </form>
        <div class="nm-who">
          <p class="nm-name"><?= htmlspecialchars($nm_name, ENT_QUOTES) ?><small><?= t('님') ?></small></p>
          <p class="nm-ph"><?= htmlspecialchars((string)($mem_info["mm_phone"] ?? ""), ENT_QUOTES) ?></p>
        </div>
      </div>
      <a href="/mypage/point_charge_step1" class="nm-pt" title="<?= t('포인트 충전') ?>"><span><?= t('보유 포인트') ?></span><b><?= number_format((int)($mem_info["mm_point"] ?? 0)) ?>P<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></b></a>
      <div class="nm-stats" style="--n:3">
        <a href="/mypage/resume_list"><span><?= t('프로필 조회') ?></span><b><?= number_format((int)($hit_cnt ?? 0)) ?><small><?= t('회') ?></small></b></a>
        <a href="/mypage/bookmark_recruit2"><span><?= t('받은 제안') ?></span><b><?= number_format((int)($req_cnt ?? 0)) ?><small><?= t('건') ?></small></b></a>
        <a href="/mypage/bookmark_recruit1"><span><?= t('즐겨찾기') ?></span><b><?= number_format((int)($fav_cnt ?? 0)) ?><small><?= t('건') ?></small></b></a>
      </div>
    </div>

    <!-- 메뉴 -->
    <ul class="nm-menus">
      <li><a href="/mypage/resume_list"><b><?= t('이력서') ?></b><?php if (!empty($resume_cnt)) : ?><span class="nm-cnt"><?= (int)$resume_cnt ?></span><?php endif; ?><?= $nm_ar ?></a></li>
      <li><a href="/mypage/bookmark_recruit1"><b><?= t('관심공고') ?></b><?= $nm_ar ?></a></li>
      <li><a href="/mypage/recruit_list"><b><?= t('지원공고') ?></b><?= $nm_ar ?></a></li>
      <li><a href="/mypage/match_list"><b><?= t('A.I 매칭 리스트') ?></b><?= $nm_ar ?></a></li>
      <li><a href="/mypage/point_charge_step1"><b><?= t('포인트 충전 · 광고') ?></b><?= $nm_ar ?></a></li>
      <?php if (empty($g_ios_publish)) : ?>
        <li><a href="/mypage/coupon_list?gbn=N"><b><?= t('쿠폰') ?></b><?php if (!empty($coupon_cnt)) : ?><span class="nm-cnt"><?= (int)$coupon_cnt ?></span><?php endif; ?><?= $nm_ar ?></a></li>
      <?php endif; ?>
    </ul>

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

<div id="dimwrap" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 50; background-color: #000; opacity: 0.3;"></div>
<div id="dimcont3" style="display:none; position: fixed; top: 0; left: 5%; width: 90%; /* height: 252px; */ z-index: 60; background-color: #fff; padding: 40px;">
  <div>
    <div style="font-size: 1.2em; font-weight: 600;"><?= t('프로필사진 변경') ?></div>
    <div id="profileCancel" style="position: absolute; right: 45px; font-size: 30px; top: 30px;">×</div>
  </div>
  <link type="text/css" rel="stylesheet" href="/resource/shop/web/css/cropper.min.css?vs=1753162724">
  <script src='/resource/shop/web/js/lib/cropper.min.js?vs=1753162724'></script>
  <style>
    .crop-wrapper {
      position: relative;
      width: 100%;
      height: 100%;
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
  <div>
    <div class="crop-wrapper">
      <img id="previewImage" style="max-width: 100%;" />
    </div>
  </div>
  <div style="text-align: center;margin-top: 20px;">
    <button id="profileCrop" style="font-size: 16px; padding: 10px 16px;background-color: #57CCAF; color: #fff; border: 1px solid #fff"><?= t('수정완료') ?></button>
  </div>
</div>

<script>
  let profileBlob = null;
  let newProfileImageSelected = false;
  //$(document).ready(function(){
  window.addEventListener('DOMContentLoaded', function() {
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
      $('#dimwrap, #dimcont3').show();

      newProfileImageSelected = true;

      const url = URL.createObjectURL(file);
      $previewImage.attr('src', url);

      $previewImage.on('load', function() {
        if (cropper) cropper.destroy();
        $previewImage.attr('style', '');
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
          responsive: true,
          zoomOnTouch: true,
        });
      });
    });

    $cancel.on('click', function() {
      profileBlob = null;
      newProfileImageSelected = false;
      $('#dimwrap, #dimcont3').hide();
    });

    $crop.on('click', function() {
      if (!cropper) return;

      const profileCanvas = cropper.getCroppedCanvas({
        width: 300,
        height: 300,
        imageSmoothingQuality: 'high',
      });
      if (!profileCanvas) {
        commonAlert(t("이미지가 생성되지 않았습니다."), function() {});
        return;
      }
      const newProfile = profileCanvas.toDataURL('image/png');
      profileCanvas.toBlob(function(blob) {
        profileBlob = blob;
        var form = $('#frm');
        var params = new FormData(form[0]);

        if (newProfileImageSelected && !profileBlob) {
          commonAlert(t("새로운 프로필사진을 확인해주세요."), function() {});
          return;
        }
        if (profileBlob) {
          params.append('mm_img1', profileBlob, 'newProfile.png');
        }
        fileAjaxLoading("/common_proc/change_img", params, function(ret) {
          if (ret.code == "00") {
            $resultCanvas.attr('src', newProfile).show().next('.no').hide();
            $('#dimwrap, #dimcont3').hide();
          } else {
            commonAlert(ret.msg, function() {});
            return;
          }
        });
      }, 'image/png');
    });
  });

  // 히스토리 상태 저장
  history.pushState({page: 'mypage_index'}, null, location.href);

  window.addEventListener('popstate', function(e) {
    // mypage/index에서 뒤로가기 → 이력서 목록으로 이동
    if (!e.state || e.state.page === 'mypage_index') {
      location.href = "/resume/hr_list";
    }
  });
</script>
<script>
  // 프로필 사진: 사진이 있으면 변경·삭제 고르기
  $(function() {
    var $img = $('#profilePhoto');
    var $sh = $('<div class="nm-sheet" hidden><div class="in">' +
      '<button type="button" data-a="change">' + t('사진 변경') + '</button>' +
      '<button type="button" data-a="del" class="del">' + t('사진 삭제') + '</button>' +
      '<button type="button" data-a="x" class="x">' + t('취소') + '</button></div></div>').appendTo('body');
    function has() { return $img.attr('src') && $img.css('display') !== 'none'; }
    $('.nm-lg').on('click', function(e) {
      if (e.target.id === 'newProfile' || !has()) return;
      e.preventDefault();
      $sh.prop('hidden', false);
    });
    $sh.on('click', function(e) {
      var a = $(e.target).closest('[data-a]').attr('data-a');
      if (e.target !== this && !a) return;
      $sh.prop('hidden', true);
      if (a === 'change') {
        document.getElementById('newProfile').click();
      } else if (a === 'del') {
        openPopup('confirm', {
          content: t('프로필 사진을 삭제할까요?'),
          secondCallback: function() {
            comAjax('/common_proc/delete_img', {}, function(ret) {
              if (ret.code == '00') {
                $img.attr('src', '').hide().next('.no').css('display', 'flex');
              } else {
                commonAlert(ret.msg, function() {});
              }
            });
          }
        });
      }
    });
  });
</script>
