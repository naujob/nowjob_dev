<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<div id="content" class="page page-mypage">
    <main class="page-content">
        <div class="container">
            <?php $tab_on = "tab1";?>
            <?php $tab_on2 = "menu3";?>
            <?php include_once (get_base_url() . '/application/shop/views/web/compage/top_line.php'); ?>
            <?php
            // 사용 내역을 월별로 묶기 (광고 구매 = pm_idx 있는 줄)
            $ul_list = is_array($use_list ?? null) ? $use_list : [];
            $ul_groups = [];
            foreach ($ul_list as $row) {
                $dt = substr((string)($row["reg_dt"] ?? ""), 0, 10);
                $meta = [get_yyyymmdd($dt)];
                if (trim((string)($row["pm_addr"] ?? "")) != "") $meta[] = $row["pm_addr"];
                $ul_groups[substr($dt, 0, 7)][] = [
                    "row" => $row,
                    "dt" => $dt,
                    "meta" => $meta,
                    "ad" => !empty($row["pm_idx"]) ? 1 : 0,
                ];
            }
            ?>
            <div class="tab-panel on">
                <div class="nv-point point-logs" data-list="use">
                    <div class="pa-h"><h3><?= t('포인트 사용내역') ?></h3></div>
                    <div class="pa-sumbar">
                        <div><span><?= t('사용 합계') ?></span><b class="minus" data-sum="pt">0P</b></div>
                        <div><span><?= t('광고') ?></span><b data-sum="ad">0P</b></div>
                        <div><span><?= t('기타') ?></span><b data-sum="etc">0P</b></div>
                        <div class="pa-filter">
                            <button type="button" class="on" data-v="3"><?= t('3개월') ?></button>
                            <button type="button" data-v="6"><?= t('6개월') ?></button>
                            <button type="button" data-v="12"><?= t('1년') ?></button>
                        </div>
                    </div>
                    <div class="pa-rows">
                        <?php foreach ($ul_groups as $ym => $rows) : ?>
                            <div class="pb-g">
                                <p class="pb-gh"><?= str_replace(["{Y}", "{M}"], [substr($ym, 0, 4), (int)substr($ym, 5, 2)], t('{Y}년 {M}월')) ?></p>
                                <div class="pb-rows">
                                    <?php foreach ($rows as $it) : ?>
                                        <?php $row = $it["row"]; ?>
                                        <div class="pb-row" data-dt="<?= $it["dt"] ?>" data-pt="<?= (int)$row["pl_point"] ?>" data-ad="<?= $it["ad"] ?>">
                                            <div class="pb-main">
                                                <p class="pb-t"><?= t_point_desc($row["pl_desc"]) ?></p>
                                                <p class="pb-m"><?= implode("<i></i>", $it["meta"]) ?></p>
                                            </div>
                                            <div class="pb-r"><b class="minus">-<?= number_format((int)$row["pl_point"]) ?>P</b></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <p class="pb-empty" hidden><?= count($ul_list) == 0 ? t('포인트 사용내역이 없습니다.') : t('해당 기간의 내역이 없어요.') ?></p>
                    </div>
                </div>
            </div>
        </div>
    </main><!-- //page-content -->
</div><!-- //page -->

<script>
// 기간 버튼으로 목록 거르고 합계 다시 계산
$(function() {
    var $w = $(".nv-point[data-list=use]");
    function ptNum(n) { return Number(n || 0).toLocaleString('ko-KR'); }
    function apply(months) {
        var from = new Date(); from.setHours(0, 0, 0, 0); from.setMonth(from.getMonth() - months);
        var tot = 0, ad = 0, n = 0;
        $w.find(".pb-row").each(function() {
            var p = String($(this).attr("data-dt")).split("-");
            var show = new Date(+p[0], p[1] - 1, +p[2]) >= from;
            var pt = parseInt($(this).attr("data-pt"), 10) || 0;
            $(this).prop("hidden", !show);
            if (show) { tot += pt; n++; if ($(this).attr("data-ad") == "1") ad += pt; }
        });
        $w.find(".pb-g").each(function() { $(this).prop("hidden", $(this).find(".pb-row:not([hidden])").length == 0); });
        $w.find(".pb-empty").prop("hidden", n > 0);
        $w.find("[data-sum=pt]").text((tot > 0 ? "-" : "") + ptNum(tot) + "P");
        $w.find("[data-sum=ad]").text(ptNum(ad) + "P");
        $w.find("[data-sum=etc]").text(ptNum(tot - ad) + "P");
    }
    $w.find(".pa-filter button").on("click", function() {
        $(this).addClass("on").siblings().removeClass("on");
        apply(parseInt($(this).attr("data-v"), 10));
    });
    apply(3);
});
</script>
