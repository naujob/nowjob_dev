<?= getCachCss(RES_PATH . "/css/nv_head.css") ?>
<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<div class="page page-mypage-view nv-point nv-head nv-head-tabs">
    <div class="top-bar">
        <a href="/compage/index" class="btn-back"><span class="sr-text"><?= t('이전으로') ?></span></a>
        <h1 class="title"><?= t('포인트 충전 · 광고 구매 / 관리') ?></h1>
    </div><!-- //top-bar -->

    <div class="page-content">
        <?php $tab_on = "tab2";?>
        <?php include_once (get_base_url() . '/application/shop/views/mobile/compage/top_line.php'); ?>
        <?php
        $order_list = is_array($order_list ?? null) ? $order_list : [];
        $event_map = $event_map ?? [];
        $mm_point = (int)($mem_info["mm_point"] ?? 0);
        $now = date("Y-m-d H:i:s");
        $np_rows = [];
        $np_sum = 0;
        $np_can = 0;
        foreach ($order_list as $row) {
            // 결제 행은 결제분+이벤트분 합계를 환불 금액으로 쓴다 (이벤트 행은 환불 버튼 없음)
            $row += ["pt_type" => "", "o_num" => "", "o_status" => "", "o_paymethod" => "", "o_pay_dt" => "", "o_refund_allow_dt" => ""];
            $row["total_point"] = $row["pl_point"] + (($row["pt_type"] === "ORDER") ? ($event_map[$row["o_num"]] ?? 0) : 0);
            $row["show_period"] = $row["pt_type"] == "ORDER" && $mm_point > $row["total_point"] && $row["o_refund_allow_dt"] != "" && $now <= $row["o_refund_allow_dt"] && $row["o_status"] == "결제완료";
            $row["can_refund"] = $row["pt_type"] == "ORDER" && $row["o_refund_allow_dt"] != "" && $now <= $row["o_refund_allow_dt"] && $row["o_status"] == "결제완료" && $row["o_paymethod"] != "IOS";
            $np_sum += (int)$row["pl_point"];
            if ($row["can_refund"]) $np_can++;
            $np_rows[date("Y년 n월", strtotime($row["pl_reg_dt"]))][] = $row;
        }
        ?>
        <div class="tab-panel">
            <div class="np-pn point-logs">
                <div class="np-h"><h2><?= t('포인트충전내역') ?></h2></div>
                <div class="np-sb">
                    <div class="nums">
                        <div><span><?= t('충전 합계') ?></span><b class="plus" id="npSum">+<?= number_format($np_sum) ?>P</b></div>
                        <div><span><?= t('충전 건수') ?></span><b id="npCnt"><?= count($order_list) ?><?= t('건') ?></b></div>
                        <div><span><?= t('환불 가능') ?></span><b id="npCan"><?= $np_can ?><?= t('건') ?></b></div>
                    </div>
                    <div class="np-flt" data-k="charge"><button type="button" class="on" data-m="3"><?= t('3개월') ?></button><button type="button" data-m="6"><?= t('6개월') ?></button><button type="button" data-m="12"><?= t('1년') ?></button></div>
                </div>
                <div id="npList">
                    <?php foreach ($np_rows as $ym => $rows) : ?>
                    <div class="np-grp">
                        <p class="np-gh"><?= $ym ?></p>
                        <?php foreach ($rows as $row) : ?>
                        <div class="np-lr" data-dt="<?= substr($row["pl_reg_dt"], 0, 10) ?>" data-pt="<?= (int)$row["pl_point"] ?>" data-sub="<?= $row["can_refund"] ? 1 : 0 ?>">
                            <div class="mn">
                                <p class="t"><?= ($row["pt_type"]=="EVENT") ? t('결제 이벤트 포인트 지급') : t_point_desc($row["pl_desc"]) ?></p>
                                <p class="m"><?= get_yyyymmdd($row["pl_reg_dt"]) ?><?php if ($row["show_period"]) : ?><i></i><?= t('환불가능기간') ?> <?=get_yyyymmdd($row["o_pay_dt"])?> ~ <?=get_yyyymmdd($row["o_refund_allow_dt"])?><?php endif; ?></p>
                            </div>
                            <div class="r">
                                <b class="plus">+<?=number_format($row["pl_point"])?>P</b>
                                <?php if ($row["can_refund"]) : ?>
                                <button type="button" aria-haspopup="dialog" class="rf btnRefund" data-date="<?=get_yyyymmdd($row["o_pay_dt"])?>" data-point="<?=($row["total_point"])?>" data-o_num="<?=$row["o_num"]?>"><?= t('환불 신청') ?></button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <p class="np-empty" id="npEmpty"<?= count($order_list) ? ' hidden' : '' ?>><?= t('포인트 충전내역이 없습니다.') ?></p>
                <?php if (count($order_list) > 0) : ?>
                <p class="np-help">· <?= t('충전후 미사용시에만 환불이 가능합니다.') ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div><!-- //page-content -->
</div>
<input type="hidden" name="mm_point" value="<?=$mem_info["mm_point"]?>" />

<script>
$(document).ready(function(){
	$(".btnRefund").click(function(){
		var o_num = $(this).attr("data-o_num");
		var date = $(this).attr("data-date");
		var point = $(this).attr("data-point");
		var mm_point = $("[name=mm_point]").val();

		if(parseInt(mm_point) < parseInt(point)){
			commonAlert(t("보유하신 포인트가 부족합니다.") + " " + t("보유포인트") + " : " + mm_point.format(),function(){});
			return;
		}
        openPopup('confirm', {
	        content: '<span>“'+date+'”</span>'+t('건')+' <em>'+point.format()+'P</em> '+t('환불하시겠습니까?'),
	        secondCallback: function () {
	        	var params = {};
		        params["o_num"] = o_num;
		        comAjax("/order_proc/order_refund",params,function(ret){
		            if(ret.code=="00"){
		                location.reload();
		            }else{
		            	commonAlert(ret.msg,function(){});
		            }
		        });
	        },
	    });
	});
});
</script>

<script>
// 기간 필터: 고른 기간 밖의 행·빈 그룹 숨기고 합계 다시 계산
$(document).ready(function(){
	$(".np-flt[data-k=charge] button").click(function(){
		var m = parseInt($(this).attr("data-m"), 10), from = "";
		$(this).addClass("on").siblings().removeClass("on");
		if (m > 0) { var d = new Date(); d.setMonth(d.getMonth() - m); from = d.getFullYear() + "-" + ("0" + (d.getMonth() + 1)).slice(-2) + "-" + ("0" + d.getDate()).slice(-2); }
		var sum = 0, cnt = 0, sub = 0;
		$("#npList .np-lr").each(function(){
			var show = !from || $(this).attr("data-dt") >= from;
			this.hidden = !show;
			if (show) { sum += parseInt($(this).attr("data-pt"), 10) || 0; cnt++; if ($(this).attr("data-sub") == "1") sub += 1; }
		});
		$("#npList .np-grp").each(function(){ this.hidden = $(this).find(".np-lr:not([hidden])").length == 0; });
		$("#npEmpty").prop("hidden", cnt > 0);
		$("#npSum").text("+" + sum.format() + "P"); $("#npCnt").text(cnt + t("건")); $("#npCan").text(sub + t("건"));
	});
	$(".np-flt[data-k=charge] button.on").trigger("click");
});
</script>
