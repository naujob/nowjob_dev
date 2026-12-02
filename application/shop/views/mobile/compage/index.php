<?php
$mem_info = is_array($mem_info ?? null) ? $mem_info : [];
$gbn = $gbn ?? "";
if (in_array($gbn, ["setting", "pass", "compcert"], true)) {
  echo "<script>location.replace('/compage/mypage" . ($gbn !== "setting" ? "/" . $gbn : "") . "');</script>";
}
if (!isset($ing_recruit_cnt)) {
  $nm_rc = $this->recruit_model->getRecruitCountForTab($this->mm_idx);
  $ing_recruit_cnt = (is_array($nm_rc) && isset($nm_rc[0]["ingcnt"])) ? (int)$nm_rc[0]["ingcnt"] : 0;
}
if (!isset($ing_promo_cnt)) {
  $nm_pm = $this->site_model->getPromotionList(["mm_idx" => $this->mm_idx, "pm_status" => "Y"]);
  $ing_promo_cnt = is_array($nm_pm) ? count($nm_pm) : 0;
}
$nm_cert = !empty($mem_info["mm_comp_num"]);
$nm_name = ($nm_cert && !empty($mem_info["mm_comp_name"])) ? $mem_info["mm_comp_name"] : t('기업회원');
$nm_thumb = trim((string)($mem_info["mm_thumb"] ?? ""));
$nm_ar = '<svg class="ar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
?>
<?= getCachCss(RES_PATH . "/css/nv_mypage.css") ?>
<div class="page page-mypage nv-mypage is-home">
  <div class="page-content">

    <!-- 프로필 띠 -->
    <div class="nm-band">
      <a href="/compage/mypage" class="gear" aria-label="<?= t('회원정보 관리') ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg></a>
      <div class="nm-top">
        <form id="frm" onsubmit="return false">
          <label class="nm-lg is-logo">
            <input type="file" id="newProfile" name="mm_img1" accept="image/*">
            <?php if ($nm_thumb !== "") : ?>
              <img id="profilePhoto" src="<?= htmlspecialchars($nm_thumb, ENT_QUOTES) ?>" alt="<?= t('기업 로고') ?>" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
            <?php else : ?>
              <img id="profilePhoto" src="" alt="<?= t('기업 로고') ?>" style="display:none">
            <?php endif; ?>
            <span class="no"<?= $nm_thumb !== "" ? ' style="display:none"' : '' ?>><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V7l6-3v17M10 21h10V10l-6-2"/><path d="M7 9v.01M7 12v.01M7 15v.01M14 13h2M14 16h2"/></svg></span>
            <i class="nm-cam" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg></i>
          </label>
        </form>
        <div class="nm-who">
          <p class="nm-name"><?= htmlspecialchars($nm_name, ENT_QUOTES) ?><?php if ($nm_cert) : ?><span class="nm-ok"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg><?= t('사업자 인증') ?></span><?php endif; ?></p>
          <p class="nm-ph"><?= htmlspecialchars((string)($mem_info["mm_phone"] ?? ""), ENT_QUOTES) ?></p>
        </div>
      </div>
      <a href="/compage/point_charge_step1" class="nm-pt" title="<?= t('포인트 충전') ?>"><span><?= t('보유 포인트') ?></span><b><?= number_format((int)($mem_info["mm_point"] ?? 0)) ?>P<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></b></a>
      <div class="nm-stats" style="--n:2">
        <a href="/compage/recruit_list?gbn=ing"><span><?= t('진행중 공고') ?></span><b><?= number_format((int)$ing_recruit_cnt) ?><small><?= t('건') ?></small></b></a>
        <a href="/compage/point_promotion_list"><span><?= t('진행중 광고') ?></span><b><?= number_format((int)$ing_promo_cnt) ?><small><?= t('건') ?></small></b></a>
      </div>
    </div>

    <!-- 메뉴 -->
    <ul class="nm-menus">
      <li><a href="/compage/recruit_list"><b><?= t('채용공고') ?></b><?php if ($ing_recruit_cnt > 0) : ?><span class="nm-cnt"><?= (int)$ing_recruit_cnt ?></span><?php endif; ?><?= $nm_ar ?></a></li>
      <li><a href="/compage/bookmark_person1"><b><?= t('관심인재') ?></b><?= $nm_ar ?></a></li>
      <li><a href="/compage/match_list"><b><?= t('A.I 매칭 리스트') ?></b><?= $nm_ar ?></a></li>
      <li><a href="/compage/point_promotion_buy"><b><?= t('포인트 충전 · 광고') ?></b><?= $nm_ar ?></a></li>
      <?php if (empty($g_ios_publish)) : ?>
        <li><a href="/compage/coupon_list?gbn=N"><b><?= t('쿠폰') ?></b><?php if (!empty($coupon_cnt)) : ?><span class="nm-cnt"><?= (int)$coupon_cnt ?></span><?php endif; ?><?= $nm_ar ?></a></li>
      <?php endif; ?>
      <?php if (($mem_info["mm_comp_type"] ?? "") == "OUT" && ($mem_info["mm_comp_out_yn"] ?? "") == "Y") : ?>
        <li><a href="/compage/out_member"><b><?= t('아웃소싱 멤버관리') ?></b><?= $nm_ar ?></a></li>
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
      border: 1px solid #333;
    }

    .cropper-crop-box {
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
      $('#dimwrap, #dimcont3').show();

      newProfileImageSelected = true;

      const url = URL.createObjectURL(file);
      $previewImage.attr('src', url);

      $previewImage.on('load', function() {
        if (cropper) cropper.destroy();
        $previewImage.attr('style', '');

        // 원본 이미지 비율 계산
        const img = this;
        const aspectRatio = img.naturalWidth / img.naturalHeight;

        cropper = new Cropper(this, {
          aspectRatio: aspectRatio,
          viewMode: 1,
          background: false,
          dragMode: 'move',
          guides: true,
          highlight: false,
          cropBoxMovable: true,
          cropBoxResizable: true,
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

      // 자른 영역의 크기
      const cropBoxData = cropper.getCropBoxData();
      const width = Math.round(cropBoxData.width);
      const height = Math.round(cropBoxData.height);

      // 최대 크기 제한 (너비 기준 500px)
      const maxWidth = 500;
      let finalWidth = width;
      let finalHeight = height;

      if (finalWidth > maxWidth) {
        const ratio = maxWidth / finalWidth;
        finalWidth = maxWidth;
        finalHeight = Math.round(finalHeight * ratio);
      }

      const profileCanvas = cropper.getCroppedCanvas({
        width: finalWidth,
        height: finalHeight,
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


  // 검색 완료 선택 처리
  function selectAddrInfo(zipcode, doro, jibun, addr, x, y) {
    $("#mm_zipcode").val(zipcode);
    $("#mm_jibun").val(doro);
    $("#mm_doro").val(jibun);
    $("#mm_addr").val(addr);
    $("#mm_gps_x").val(x);
    $("#mm_gps_y").val(y);

    //$("[name=rc_addr_doro]").val(doro);
    //$("[name=changeArea]").val(addr);

    $("#changeArea").removeClass("on");
  }
</script>
<?php include_once(get_base_url() . '/application/shop/views/mobile/_layout/addr_popup.php'); ?>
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
