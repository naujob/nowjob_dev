<?php
// 마이페이지 위 프로필 띠: top_line.php 들이 $mem_info, $mb_kind('c' 기업 / 'p' 개인)를 정해 놓고 include
$mb_kind = (isset($mb_kind) && $mb_kind === 'p') ? 'p' : 'c';
$mb = is_array($mem_info ?? null) ? $mem_info : [];
$mb_base = $mb_kind === 'c' ? '/compage' : '/mypage';
$mb_thumb = trim((string)($mb['mm_thumb'] ?? ''));
$mb_phone = (string)($mb['mm_phone'] ?? '');
$mb_point = (int)($mb['mm_point'] ?? 0);
$mb_on = !empty($hide_tabs);

if ($mb_kind === 'c') {
    $mb_cert = !empty($mb['mm_comp_num']);
    $mb_name = ($mb_cert && !empty($mb['mm_comp_name'])) ? $mb['mm_comp_name'] : t('기업회원');
    if (!isset($ing_recruit_cnt)) {
        $mb_rc = $this->recruit_model->getRecruitCountForTab($this->mm_idx);
        $ing_recruit_cnt = (is_array($mb_rc) && isset($mb_rc[0]['ingcnt'])) ? (int)$mb_rc[0]['ingcnt'] : 0;
    }
    if (!isset($ing_promo_cnt)) {
        $mb_pm = $this->site_model->getPromotionList(["mm_idx" => $this->mm_idx, "pm_status" => "Y"]);
        $ing_promo_cnt = is_array($mb_pm) ? count($mb_pm) : 0;
    }
} else {
    $mb_cert = false;
    $mb_raw = (string)($mb['mm_name'] ?? '');
    $mb_name = ($mb_raw !== '' && strpos($mb_raw, '010') !== 0 && strpos($mb_raw, 'kakao') !== 0 && strpos($mb_raw, 'apple') !== 0) ? $mb_raw : t('회원');
}

$mb_svg = function ($d, $w = '2', $cls = '') {
    return '<svg' . ($cls ? ' class="' . $cls . '"' : '') . ' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $w . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
};
$mb_ic_biz = '<path d="M4 21V7l6-3v17M10 21h10V10l-6-2"/><path d="M7 9v.01M7 12v.01M7 15v.01M14 13h2M14 16h2"/>';
$mb_ic_me = '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>';
?>
<?= getCachCss(RES_PATH . "/css/nv_topline.css") ?>
<div class="mp2b">
    <span class="lg<?= $mb_kind === 'p' ? ' is-face' : '' ?>">
        <?php if ($mb_thumb !== '') : ?>
            <img src="<?= htmlspecialchars($mb_thumb, ENT_QUOTES) ?>" alt="<?= $mb_kind === 'c' ? t('기업 로고') : t('프로필 사진') ?>" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
        <?php endif; ?>
        <span class="no"<?= $mb_thumb !== '' ? ' style="display:none"' : '' ?>><?= $mb_svg($mb_kind === 'c' ? $mb_ic_biz : $mb_ic_me, '1.8') ?></span>
        <label class="cam" title="<?= $mb_kind === 'c' ? t('기업 로고 바꾸기') : t('프로필 사진 바꾸기') ?>"><input type="file" id="mbPhoto" accept="image/*" data-kind="<?= $mb_kind ?>"><?= $mb_svg('<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>', '2') ?></label>
        <span class="cam-menu" hidden><button type="button" data-a="change"><?= t('사진 변경') ?></button><button type="button" data-a="del" class="del"><?= t('사진 삭제') ?></button></span>
    </span>
    <div class="who">
        <p class="nm" onclick="location.href='<?= $mb_base ?>/mypage'"><span class="n"><?= htmlspecialchars($mb_name, ENT_QUOTES) ?></span><?php if ($mb_name !== '') : ?><small><?= t('님') ?></small><?php endif; ?><?php if ($mb_cert) : ?><span class="ok"><?= $mb_svg('<path d="M5 12.5l4.5 4.5L19 7.5"/>', '3.2') ?><?= t('사업자 인증') ?></span><?php endif; ?></p>
        <p class="ph"><?= htmlspecialchars($mb_phone, ENT_QUOTES) ?></p>
    </div>
    <div class="st">
        <a href="<?= $mb_base ?>/point_charge_step1" class="pt" title="<?= t('포인트 충전') ?>"><span class="ic"><?= $mb_svg('<circle cx="12" cy="12" r="9"/><path d="M10 16V8h3a2.5 2.5 0 0 1 0 5h-3"/>') ?></span><p><span><?= t('보유 포인트') ?></span><b><?= number_format($mb_point) ?>P<?= $mb_svg('<path d="M9 6l6 6-6 6"/>', '2.6', 'arr') ?></b></p></a>
        <?php if ($mb_kind === 'c') : ?>
            <a href="/compage/recruit_list?gbn=ing"><span class="ic"><?= $mb_svg('<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>') ?></span><p><span><?= t('진행중 공고') ?></span><b><?= number_format((int)$ing_recruit_cnt) ?><small><?= t('건') ?></small></b></p></a>
            <a href="/compage/point_promotion_list"><span class="ic"><?= $mb_svg('<path d="M3 11v2a1 1 0 0 0 1 1h3l6 4V6L7 10H4a1 1 0 0 0-1 1z"/><path d="M17 9a4 4 0 0 1 0 6"/>') ?></span><p><span><?= t('진행중 광고') ?></span><b><?= number_format((int)$ing_promo_cnt) ?><small><?= t('건') ?></small></b></p></a>
        <?php else : ?>
            <a href="/mypage/resume_list"><span class="ic"><?= $mb_svg('<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>') ?></span><p><span><?= t('프로필 조회') ?></span><b><?= number_format((int)($mb['hit_cnt'] ?? 0)) ?><small><?= t('회') ?></small></b></p></a>
            <a href="/mypage/bookmark_recruit2"><span class="ic"><?= $mb_svg('<path d="M4 6h16v12H4z"/><path d="M4 7l8 6 8-6"/>') ?></span><p><span><?= t('받은 제안') ?></span><b><?= number_format((int)($mb['req_cnt'] ?? 0)) ?><small><?= t('건') ?></small></b></p></a>
            <a href="/mypage/bookmark_recruit1"><span class="ic"><?= $mb_svg('<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>') ?></span><p><span><?= t('즐겨찾기') ?></span><b><?= number_format((int)($mb['fav_cnt'] ?? 0)) ?><small><?= t('건') ?></small></b></p></a>
        <?php endif; ?>
    </div>
    <a href="<?= $mb_base ?>/mypage" class="set<?= $mb_on ? ' on' : '' ?>" title="<?= t('회원정보 관리') ?>"><?= $mb_svg('<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>') ?></a>
</div>
<script>
// 띠 사진 바꾸기: 개인은 가운데를 정사각형으로 잘라서, 기업 로고는 그대로 올림
(function () {
    var input = document.getElementById('mbPhoto');
    if (!input) return;
    function send(blob, name) {
        var fd = new FormData();
        fd.append('mm_img1', blob, name);
        fileAjax('/common_proc/change_img', fd, function (ret) {
            if (ret.code != '00') { commonAlert(ret.msg, function () {}); return; }
            location.reload();
        });
    }
    // 사진이 있으면 변경·삭제 고르기
    var lg = input.closest('.lg'), menu = lg.querySelector('.cam-menu'), cam = lg.querySelector('.cam');
    function has() { var im = lg.querySelector('img'); return im && im.style.display !== 'none' && im.getAttribute('src'); }
    cam.addEventListener('click', function (e) {
        if (e.target === input || !has()) return;
        e.preventDefault();
        e.stopPropagation();
        menu.hidden = !menu.hidden;
    });
    document.addEventListener('click', function (e) { if (!menu.contains(e.target)) menu.hidden = true; });
    menu.addEventListener('click', function (e) {
        var a = e.target.getAttribute('data-a');
        menu.hidden = true;
        if (a === 'change') input.click();
        if (a === 'del') {
            openPopup('confirm', {
                content: t('프로필 사진을 삭제할까요?'),
                danger: true,
                secondButton: t('삭제'),
                secondCallback: function () {
                    comAjax('/common_proc/delete_img', {}, function (ret) {
                        if (ret.code != '00') { commonAlert(ret.msg, function () {}); return; }
                        location.reload();
                    });
                }
            });
        }
    });
    input.addEventListener('change', function () {
        var file = this.files && this.files[0];
        this.value = '';
        if (!file) return;
        if (input.getAttribute('data-kind') !== 'p') { send(file, file.name); return; }
        var img = new Image();
        img.onload = function () {
            var side = Math.min(img.width, img.height), out = Math.min(side, 800);
            var cv = document.createElement('canvas');
            cv.width = cv.height = out;
            cv.getContext('2d').drawImage(img, (img.width - side) / 2, (img.height - side) / 2, side, side, 0, 0, out, out);
            cv.toBlob(function (b) { send(b, 'profile.jpg'); }, 'image/jpeg', 0.9);
            URL.revokeObjectURL(img.src);
        };
        img.src = URL.createObjectURL(file);
    });
})();
</script>
