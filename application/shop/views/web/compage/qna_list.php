<?= getCachCss(RES_PATH . "/css/nv_cs.css") ?>
<?php
$result_list = is_array($result_list ?? null) ? $result_list : [];
$cs_tab = "qna";
$cs_login = true;
$cs_type = "COMP";
?>
<div id="content" class="page page-mypage">
    <main class="page-content">
        <div class="nv-cs">
            <?php include(get_base_url() . '/application/shop/views/web/_partial/cs_head.php'); ?>

            <div class="cs-hd">
                <p class="cs-cnt"><?= t('내 문의') ?> <b><?= number_format((int)($result_count ?? 0)) ?></b><?= t('건') ?></p>
                <a href="/compage/qna_write" class="cs-b fill sm"><?= t('문의하기') ?></a>
            </div>

            <?php if (count($result_list) > 0) : ?>
            <ul class="q-list">
                <?php foreach ($result_list as $row) :
                    $is_done = ($row["bd_aws_yn"] ?? "N") == "Y";
                ?>
                <li>
                    <a href="/compage/qna_view/<?= $row["bd_idx"] ?>">
                        <span class="q-top"><em class="cat"><?= t($row["bd_cate"] ?? "") ?></em><em class="st<?= $is_done ? " ok" : "" ?>"><?= $is_done ? t('답변 완료') : t('답변 대기') ?></em></span>
                        <span class="q-t"><?= $row["bd_subject"] ?? "" ?></span>
                        <span class="nt-m"><?= get_yyyymmdd($row["reg_dt"] ?? "") ?></span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php else : ?>
            <p class="cs-empty q-list"><?= t('아직 남긴 문의가 없어요.') ?></p>
            <?php endif; ?>

            <?= $pagging ?? "" ?>

            <ul class="cs-help">
                <li><?= t('답변이 달리면 알림으로 알려 드려요.') ?></li>
                <li><?= t('답변이 달린 문의는 고치거나 지울 수 없어요.') ?></li>
            </ul>
        </div>
    </main><!-- //page-content -->
</div><!-- //page -->
