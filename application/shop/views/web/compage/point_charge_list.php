<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<div id="content" class="page page-mypage">
    <main class="page-content">
        <div class="container">
            <?php $tab_on = "tab1";?>
            <?php $tab_on2 = "menu2";?>
            <?php $pt_mem = is_array($mem_info ?? null) ? $mem_info : []; ?>
            <?php include_once (get_base_url() . '/application/shop/views/web/compage/top_line.php'); ?>
            <?php
            // 충전 내역을 월별로 묶기
            if (is_array($mem_info ?? null) && $mem_info) $pt_mem = $mem_info;
            $cl_my = (int)($pt_mem["mm_point"] ?? 0);
            $cl_now = date("Y-m-d H:i:s");
            $cl_list = is_array($order_list ?? null) ? $order_list : [];
            $cl_groups = [];
            foreach ($cl_list as $row) {
                // 결제 행은 결제분+이벤트분 합계를 환불 금액으로 쓴다 (이벤트 행은 환불 버튼 없음)
                $total_point = $row["pl_point"] + (($row["pt_type"] === "ORDER") ? ($event_map[$row["o_num"]] ?? 0) : 0);
                $can = $row["pt_type"] == "ORDER" && $cl_now <= ($row["o_refund_allow_dt"] ?? "") && ($row["o_status"] ?? "") == "결제완료";
                $description = (string)$row["pl_desc"];
                if (strpos($description, "첫 공고 등록 포인트 지급") === 0) {
                    $description = preg_replace('/\s*\([^)]*\)$/', "", $description);
                }
                $dt = substr((string)$row["pl_reg_dt"], 0, 10);
                $meta = [get_yyyymmdd($dt)];
                if ($can && $cl_my > $total_point) $meta[] = t('환불 가능') . " ~" . get_yyyymmdd($row["o_refund_allow_dt"]);
                $cl_groups[substr($dt, 0, 7)][] = [
                    "row" => $row,
                    "dt" => $dt,
                    "title" => ($row["pt_type"] == "EVENT") ? t('결제 이벤트 포인트 지급') : t_point_desc($description),
                    "meta" => $meta,
                    "can" => $can,
                    "total" => $total_point,
                ];
            }
            ?>
            <div class="tab-panel on">
                <div class="nv-point point-logs" data-list="charge">
                    <div class="pa-h"><h3><?= t('포인트 충전내역') ?></h3></div>
                    <div class="pa-sumbar">
                        <div><span><?= t('충전 합계') ?></span><b class="plus" data-sum="pt">+0P</b></div>
                        <div><span><?= t('충전 건수') ?></span><b data-sum="n">0<?= t('건') ?></b></div>
                        <div><span><?= t('환불 가능') ?></span><b data-sum="can">0<?= t('건') ?></b></div>
                        <div class="pa-filter">
                            <button type="button" class="on" data-v="3"><?= t('3개월') ?></button>
                            <button type="button" data-v="6"><?= t('6개월') ?></button>
                            <button type="button" data-v="12"><?= t('1년') ?></button>
                        </div>
                    </div>
                    <div class="pa-rows">
                        <?php foreach ($cl_groups as $ym => $rows) : ?>
                            <div class="pb-g">
                                <p class="pb-gh"><?= str_replace(["{Y}", "{M}"], [substr($ym, 0, 4), (int)substr($ym, 5, 2)], t('{Y}년 {M}월')) ?></p>
                                <div class="pb-rows">
                                    <?php foreach ($rows as $it) : ?>
                                        <?php $row = $it["row"]; ?>
                                        <div class="pb-row" data-dt="<?= $it["dt"] ?>" data-pt="<?= (int)$row["pl_point"] ?>" data-can="<?= $it["can"] ? 1 : 0 ?>">
                                            <div class="pb-main">
                                                <p class="pb-t"><?= $it["title"] ?></p>
                                                <p class="pb-m"><?= implode("<i></i>", $it["meta"]) ?></p>
                                            </div>
                                            <div class="pb-r">
                                                <?php if ($it["can"]) : ?>
                                                    <button type="button" aria-haspopup="dialog" class="pa-btn-s btnRefund" data-date="<?= get_yyyymmdd($row["o_pay_dt"]) ?>" data-point="<?= ($it["total"]) ?>" data-o_num="<?= $row["o_num"] ?>"><?= t('환불 신청') ?></button>
                                                <?php endif; ?>
                                                <b class="plus">+<?= number_format((int)$row["pl_point"]) ?>P</b>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <p class="pb-empty" hidden><?= count($cl_list) == 0 ? t('포인트 충전내역이 없습니다.') : t('해당 기간의 내역이 없어요.') ?></p>
                    </div>
                    <p class="pa-help"><?= t('충전후 미사용시에만 환불이 가능합니다.') ?></p>
                </div>
            </div>
        </div>
    </main><!-- //page-content -->
</div><!-- //page -->
<input type="hidden" name="mm_point" value="<?= $cl_my ?>" />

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
	        danger: true,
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
// 기간 버튼으로 목록 거르고 합계 다시 계산
$(function() {
    var $w = $(".nv-point[data-list=charge]");
    function ptNum(n) { return Number(n || 0).toLocaleString('ko-KR'); }
    function apply(months) {
        var from = new Date(); from.setHours(0, 0, 0, 0); from.setMonth(from.getMonth() - months);
        var tot = 0, n = 0, can = 0;
        $w.find(".pb-row").each(function() {
            var p = String($(this).attr("data-dt")).split("-");
            var show = new Date(+p[0], p[1] - 1, +p[2]) >= from;
            $(this).prop("hidden", !show);
            if (show) { tot += parseInt($(this).attr("data-pt"), 10) || 0; n++; if ($(this).attr("data-can") == "1") can++; }
        });
        $w.find(".pb-g").each(function() { $(this).prop("hidden", $(this).find(".pb-row:not([hidden])").length == 0); });
        $w.find(".pb-empty").prop("hidden", n > 0);
        $w.find("[data-sum=pt]").text("+" + ptNum(tot) + "P");
        $w.find("[data-sum=n]").text(n + t("건"));
        $w.find("[data-sum=can]").text(can + t("건"));
    }
    $w.find(".pa-filter button").on("click", function() {
        $(this).addClass("on").siblings().removeClass("on");
        apply(parseInt($(this).attr("data-v"), 10));
    });
    apply(3);
});
</script>
