<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<div id="content" class="page page-mypage">
    <main class="page-content">
        <div class="container">
            <?php $tab_on = "tab1";?>
            <?php $tab_on2 = "menu5";?>
        	<?php include_once (get_base_url() . '/application/shop/views/web/compage/top_line.php'); ?>
            <?php
            // 광고를 진행중·예약·종료로 묶기
            $pl_list = is_array($promotion_list ?? null) ? $promotion_list : [];
            $pl_now = time();
            $pl_today = date("Y-m-d");
            $pl_groups = ["ing" => [], "wait" => [], "end" => []];
            foreach ($pl_list as $row) {
                $s = strtotime((string)($row["pm_sdate"] ?? "")) ?: $pl_now;
                $e = strtotime((string)($row["pm_edate"] ?? "")) ?: $s;
                $total_days = max(1, (int)ceil(($e - $s) / 86400));
                if ($pl_now < $s) {
                    $st = "wait";
                    $prog = 0;
                    $left = (int)ceil((strtotime(date("Y-m-d", $s)) - strtotime($pl_today)) / 86400);
                    $note = $left <= 0 ? t('오늘 시작') : str_replace("{N}", $left, t('{N}일 후 시작'));
                } elseif ($pl_now > $e) {
                    $st = "end";
                    $prog = 100;
                    $note = t('종료');
                } else {
                    $st = "ing";
                    $prog = max(1, min(100, (int)round(($pl_now - $s) / max(1, $e - $s) * 100)));
                    $day = min($total_days, (int)floor(($pl_now - $s) / 86400) + 1);
                    $note = date("Y-m-d", $e) == $pl_today ? t('오늘 종료') : str_replace(["{T}", "{N}"], [$total_days, $day], t('{T}일 중 {N}일째'));
                }
                $pl_groups[$st][] = ["row" => $row, "prog" => $prog, "note" => $note];
            }
            $pl_names = ["ing" => t('진행중'), "wait" => t('예약'), "end" => t('종료')];
            ?>
            <div class="tab-panel on">
                <div class="nv-point point-logs" data-list="ad">
                    <div class="pa-h"><h3><?= t('광고관리') ?></h3></div>
                    <div class="pa-sumbar">
                        <div><span><?= t('진행중') ?></span><b class="plus"><?= count($pl_groups["ing"]) ?><?= t('건') ?></b></div>
                        <div><span><?= t('예약') ?></span><b><?= count($pl_groups["wait"]) ?><?= t('건') ?></b></div>
                        <div><span><?= t('종료') ?></span><b><?= count($pl_groups["end"]) ?><?= t('건') ?></b></div>
                        <div class="pa-filter">
                            <button type="button" class="on" data-v="all"><?= t('전체') ?></button>
                            <button type="button" data-v="ing"><?= t('진행중') ?></button>
                            <button type="button" data-v="wait"><?= t('예약') ?></button>
                            <button type="button" data-v="end"><?= t('종료') ?></button>
                        </div>
                    </div>
                    <div class="pa-rows">
                        <?php foreach ($pl_groups as $st => $rows) : ?>
                            <?php if (count($rows) == 0) continue; ?>
                            <div class="pb-g" data-st="<?= $st ?>">
                                <p class="pb-gh"><?= $pl_names[$st] ?><em><?= count($rows) ?></em></p>
                                <div class="pb-rows">
                                    <?php foreach ($rows as $it) : ?>
                                        <?php $row = $it["row"]; ?>
                                        <?php $pl_rc = ($row["pm_code"] ?? "") != "C004" && trim((string)($row["rc_name"] ?? "")) != ""; ?>
                                        <div class="pb-row">
                                            <div class="pb-main">
                                                <p class="pb-t"><?= t_point_desc($row["pm_name"] ?? "") ?><?php if ($pl_rc) : ?> · <a href="/compage/recruit_view/<?= $row["rc_idx"] ?? "" ?>"><?= $row["rc_name"] ?></a><?php endif; ?></p>
                                                <p class="pb-m"><?php if (($row["pm_code"] ?? "") != "C004" && trim((string)($row["pm_addr"] ?? "")) != "") : ?><span class="loc" data-addr="<?= htmlspecialchars((string)$row["pm_addr"], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$row["pm_addr"], ENT_QUOTES, 'UTF-8') ?></span><i></i><?php endif; ?><?= get_yyyymmdd($row["pm_sdate"] ?? "") ?> ~ <?= get_yyyymmdd($row["pm_edate"] ?? "") ?></p>
                                            </div>
                                            <div class="pb-ad">
                                                <?php if ($st != "end") : ?><div class="pa-bar"><i style="width:<?= $it["prog"] ?>%"></i></div><?php endif; ?>
                                                <small><?= $it["note"] ?></small>
                                            </div>
                                            <div class="pb-r pb-pt"><b class="minus">-<?= number_format((int)($row["pm_point"] ?? 0)) ?>P</b></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <p class="pb-empty"<?= count($pl_list) > 0 ? " hidden" : "" ?>><?= t('구매하신 광고 이력이 없습니다.') ?></p>
                    </div>
                    <p class="pa-help"><?= t('사용중이신 광고는 환불 및 취소가 불가합니다.') ?></p>
                </div>
            </div>
        </div>
    </main><!-- //page-content -->
</div><!-- //page -->


<script>
$(document).ready(function(){
    $(".loc").each(function(){
        var addr = $(this).data("addr");
        if (!addr) {
            $(this).text("-");
            return;
        }
        if (typeof fRemoveBigAdrJS === "function") {
            $(this).text(fRemoveBigAdrJS(addr));
        } else {
            $(this).text(addr);
        }
    });
	$(".btnCancel").click(function(){
		var pm_name = $(this).attr("data-pm_name");
		var pm_idx = $(this).attr("data-pm_idx");

		openPopup('confirm', {
            content: '<span>“'+pm_name+'”</span>'+t('건')+'<br> <em>'+t('광고 취소')+'</em> '+t('하시겠습니까?'),
            danger: true,
            secondCallback: function () {
                var params = {};
		        params["pm_idx"] = pm_idx;
		        comAjax("/mypage_proc/point_promotion_cancel",params,function(ret){
		            if(ret.code=="00"){
		                location.href = "/mypage/point_charge_list";
		            }else{
		            	commonAlert(ret.msg,function(){});
		            }
		        });
            }
        });
	});

    // 상태 버튼으로 묶음 거르기
    var $w = $(".nv-point[data-list=ad]");
    $w.find(".pa-filter button").on("click", function() {
        var v = $(this).attr("data-v"), n = 0;
        $(this).addClass("on").siblings().removeClass("on");
        $w.find(".pb-g").each(function() {
            var show = v == "all" || $(this).attr("data-st") == v;
            $(this).prop("hidden", !show);
            if (show) n++;
        });
        $w.find(".pb-empty").prop("hidden", n > 0);
    });
});
</script>
