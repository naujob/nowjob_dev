<?= getCachCss(RES_PATH . "/css/nv_event.css") ?>
<?php
$date_status = ($date_status ?? "ing") == "end" ? "end" : "ing";
$result_list = is_array($result_list ?? null) ? $result_list : [];
$cnt_ing = $ing_count ?? ($date_status == "ing" ? ($result_count ?? "") : "");
$cnt_end = $end_count ?? ($date_status == "end" ? ($result_count ?? "") : "");
$today_ts = strtotime(date("Y-m-d"));
?>
<div id="content" class="page page-event nv-event">
    <main class="page-content">

        <!-- 머리 띠 -->
        <section class="nv-ev-hero">
            <div class="nv-ev-in">
                <div>
                    <h2 class="nv-ev-h"><?= t('이벤트') ?></h2>
                    <p class="nv-ev-desc"><?= t('회원가입부터 포인트 할인까지, 나우잡이 준비한 혜택을 확인하세요.') ?></p>
                </div>
                <div class="nv-ev-tabs<?= $date_status == "end" ? " is-end" : "" ?>">
                    <a href="/community/event_list?date_status=ing" class="<?= $date_status == "ing" ? "on" : "" ?>"><?= t('진행중') ?><em><?= $cnt_ing ?></em></a>
                    <a href="/community/event_list?date_status=end" class="<?= $date_status == "end" ? "on" : "" ?>"><?= t('종료') ?><em><?= $cnt_end ?></em></a>
                </div>
            </div>
        </section>

        <div class="nv-ev-in">
            <ol class="nv-ev-list">
                <?php foreach ($result_list as $row) :
                    $is_end = $date_status == "end";
                    $sdate = substr($row["bd_sdate"] ?? "", 0, 10);
                    $edate = substr($row["bd_edate"] ?? "", 0, 10);
                    $dday = $edate != "" ? (int)round((strtotime($edate) - $today_ts) / 86400) : null;
                ?>
                    <li>
                        <a href="/community/event_view/<?= $row["bd_idx"] ?? "" ?>" class="nv-ev-card<?= $is_end ? " is-end" : "" ?>">
                            <div class="nv-ev-img" data-end="<?= t('종료된 이벤트') ?>">
                                <img src="<?= $row["bd_list_img1"] ?? "" ?>" alt="">
                                <?php if (!$is_end && $dday !== null && $dday >= 0) : ?>
                                    <span class="nv-ev-dday<?= $dday <= 7 ? " is-soon" : "" ?>"><?= $dday == 0 ? t('오늘 마감') : "D-" . $dday ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="nv-ev-body">
                                <p class="nv-ev-title"><?= $row["bd_subject"] ?? "" ?></p>
                                <p class="nv-ev-sub"><?= $row["bd_subtext"] ?? "" ?></p>
                                <div class="nv-ev-foot">
                                    <span class="nv-ev-date"><?= str_replace("-", ".", $sdate) ?> ~ <?= str_replace("-", ".", $edate) ?></span>
                                    <span class="nv-ev-go"><?= t('자세히 보기') ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
                                </div>
                            </div>
                        </a>
                    </li>
                <?php endforeach; ?>
                <?php if (count($result_list) == 0) : ?>
                    <li class="nv-ev-empty"><?= t('해당하는 이벤트가 없습니다.') ?></li>
                <?php endif; ?>
            </ol>
            <div class="nv-ev-pg"><?= $pagging ?? "" ?></div>
        </div>
    </main><!-- //page-content -->
</div><!-- //page -->
