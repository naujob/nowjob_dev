<?= getCachCss(RES_PATH . "/css/nv_head.css") ?>
<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<div class="page page-mypage-view nv-point nv-head nv-head-tabs">
    <div class="top-bar">
        <a href="/mypage/index" class="btn-back"><span class="sr-text"><?= t('이전으로') ?></span></a>
        <h1 class="title"><?= t('포인트 충전 · 광고 구매 / 관리') ?></h1>
    </div><!-- //top-bar -->

    <div class="page-content">
        <?php $tab_on = "tab3";?>
        <?php include_once (get_base_url() . '/application/shop/views/mobile/mypage/top_line.php'); ?>
        <?php
        $use_list = is_array($use_list ?? null) ? $use_list : [];
        $np_rows = [];
        $np_sum = 0;
        $np_ad = 0;
        foreach ($use_list as $row) {
            $row["is_ad"] = !empty($row["pm_idx"]);
            $np_sum += (int)$row["pl_point"];
            if ($row["is_ad"]) $np_ad += (int)$row["pl_point"];
            $np_rows[date("Y년 n월", strtotime($row["reg_dt"]))][] = $row;
        }
        ?>
        <div class="tab-panel">
            <div class="np-pn point-logs">
                <div class="np-h"><h2><?= t('포인트사용내역') ?></h2></div>
                <div class="np-sb">
                    <div class="nums">
                        <div><span><?= t('사용 합계') ?></span><b class="minus" id="npSum">-<?= number_format($np_sum) ?>P</b></div>
                        <div><span><?= t('광고') ?></span><b id="npAd"><?= number_format($np_ad) ?>P</b></div>
                        <div><span><?= t('기타') ?></span><b id="npEtc"><?= number_format($np_sum - $np_ad) ?>P</b></div>
                    </div>
                    <div class="np-flt" data-k="use"><button type="button" class="on" data-m="3"><?= t('3개월') ?></button><button type="button" data-m="6"><?= t('6개월') ?></button><button type="button" data-m="12"><?= t('1년') ?></button></div>
                </div>
                <div id="npList">
                    <?php foreach ($np_rows as $ym => $rows) : ?>
                    <div class="np-grp">
                        <p class="np-gh"><?= $ym ?></p>
                        <?php foreach ($rows as $row) : ?>
                        <div class="np-lr" data-dt="<?= substr($row["reg_dt"], 0, 10) ?>" data-pt="<?= (int)$row["pl_point"] ?>" data-sub="<?= $row["is_ad"] ? 1 : 0 ?>">
                            <div class="mn">
                                <p class="t"><?= t_point_desc($row["pl_desc"]) ?></p>
                                <p class="m"><?= get_yyyymmdd($row["reg_dt"]) ?><?php if (($row["pm_addr"] ?? "") != "") : ?><i></i><?= $row["pm_addr"] ?><?php endif; ?></p>
                            </div>
                            <div class="r"><b class="minus">-<?= number_format((int)$row["pl_point"]) ?>P</b></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <p class="np-empty" id="npEmpty"<?= count($use_list) ? ' hidden' : '' ?>><?= t('포인트 사용내역이 없습니다.') ?></p>
            </div>
        </div>
    </div><!-- //page-content -->
</div>

<script>
// 기간 필터: 고른 기간 밖의 행·빈 그룹 숨기고 합계 다시 계산
$(document).ready(function(){
	$(".np-flt[data-k=use] button").click(function(){
		var m = parseInt($(this).attr("data-m"), 10), from = "";
		$(this).addClass("on").siblings().removeClass("on");
		if (m > 0) { var d = new Date(); d.setMonth(d.getMonth() - m); from = d.getFullYear() + "-" + ("0" + (d.getMonth() + 1)).slice(-2) + "-" + ("0" + d.getDate()).slice(-2); }
		var sum = 0, cnt = 0, sub = 0;
		$("#npList .np-lr").each(function(){
			var show = !from || $(this).attr("data-dt") >= from;
			this.hidden = !show;
			if (show) { sum += parseInt($(this).attr("data-pt"), 10) || 0; cnt++; if ($(this).attr("data-sub") == "1") sub += (parseInt($(this).attr("data-pt"), 10) || 0); }
		});
		$("#npList .np-grp").each(function(){ this.hidden = $(this).find(".np-lr:not([hidden])").length == 0; });
		$("#npEmpty").prop("hidden", cnt > 0);
		$("#npSum").text("-" + sum.format() + "P"); $("#npAd").text(sub.format() + "P"); $("#npEtc").text((sum - sub).format() + "P");
	});
	$(".np-flt[data-k=use] button.on").trigger("click");
});
</script>
