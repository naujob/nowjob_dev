<?= getCachCss(RES_PATH . "/css/nv_cs.css") ?>
<?php
$result_list = is_array($result_list ?? null) ? $result_list : [];
$sort = $sort ?? "reg_dt";
$cs_tab = "notice";
?>
<div id="content" class="page page-notice">
    <main class="page-content">
        <div class="nv-cs">
            <?php include(get_base_url() . '/application/shop/views/web/_partial/cs_head.php'); ?>

            <div class="cs-hd">
                <p class="cs-cnt"><?= t('전체') ?> <b><?= number_format((int)($result_count ?? 0)) ?></b><?= t('건') ?></p>
                <div class="cs-sort">
                    <a href="/community/notice_list?sort=reg_dt" class="<?= $sort == "reg_dt" ? "on" : "" ?>"><?= t('최신순') ?></a>
                    <a href="/community/notice_list?sort=hit" class="<?= $sort == "hit" ? "on" : "" ?>"><?= t('조회순') ?></a>
                </div>
            </div>

            <?php if (count($result_list) > 0) : ?>
            <ul class="nt-list">
                <?php foreach ($result_list as $row) : ?>
                <li>
                    <a href="/community/notice_view/<?= $row["bd_idx"] ?>">
                        <span class="nt-t"><?php if (($row["bd_notice_yn"] ?? "") == "Y") : ?><em class="pin"><?= t('공지') ?></em><?php endif; ?><?= $row["bd_subject"] ?? "" ?></span>
                        <span class="nt-m"><?= get_yyyymmdd($row["reg_dt"] ?? "") ?><i></i><?= t('조회') ?> <?= number_format((int)($row["bd_hit"] ?? 0)) ?></span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php else : ?>
            <p class="cs-empty nt-list"><?= t('등록된 공지사항이 없어요.') ?></p>
            <?php endif; ?>

            <?= $pagging ?? "" ?>
        </div>
    </main><!-- //page-content -->
</div><!-- //page -->
