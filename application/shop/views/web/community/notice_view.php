<?= getCachCss(RES_PATH . "/css/nv_cs.css") ?>
<?php
$info = is_array($info ?? null) ? $info : [];
$prev = $prev ?? null;
$next = $next ?? null;
$cs_tab = "notice";
?>
<div id="content" class="page page-notice">
    <main class="page-content">
        <div class="nv-cs">
            <?php include(get_base_url() . '/application/shop/views/web/_partial/cs_head.php'); ?>

            <article class="nv">
                <div class="nv-h">
                    <?php if (($info["bd_notice_yn"] ?? "") == "Y") : ?><em class="pin"><?= t('공지') ?></em><?php endif; ?>
                    <h3><?= $info["bd_subject"] ?? "" ?></h3>
                    <p class="nt-m"><?= get_yyyymmdd($info["reg_dt"] ?? "") ?><i></i><?= t('조회') ?> <?= number_format((int)($info["bd_hit"] ?? 0)) ?></p>
                </div>
                <div class="nv-b">
                    <?= str_replace("\n", "<br/>", $info["bd_content"] ?? "") ?>
                    <?php if (($info["bd_img1"] ?? "") != "") : ?><img src="<?= $info["bd_img1"] ?>" alt=""><?php endif; ?>
                    <?php if (($info["bd_img2"] ?? "") != "") : ?><img src="<?= $info["bd_img2"] ?>" alt=""><?php endif; ?>
                </div>
                <ul class="nv-nav">
                    <li>
                        <span><?= t('이전 글') ?></span>
                        <?php if (!empty($prev)) : ?>
                        <a href="/community/notice_view/<?= $prev["bd_idx"] ?>"><?= $prev["bd_subject"] ?></a>
                        <?php else : ?>
                        <em class="off"><?= t('이전 글이 없어요') ?></em>
                        <?php endif; ?>
                    </li>
                    <li>
                        <span><?= t('다음 글') ?></span>
                        <?php if (!empty($next)) : ?>
                        <a href="/community/notice_view/<?= $next["bd_idx"] ?>"><?= $next["bd_subject"] ?></a>
                        <?php else : ?>
                        <em class="off"><?= t('다음 글이 없어요') ?></em>
                        <?php endif; ?>
                    </li>
                </ul>
            </article>

            <div class="cs-btns">
                <a href="/community/notice_list" id="btnList" class="cs-b line"><?= t('목록으로') ?></a>
            </div>
        </div>
    </main><!-- //page-content -->
</div><!-- //page -->
