<div class="page page-mypage-view">
    <div class="top-bar">
        <a href="/compage/index" class="btn-back"><span class="sr-text"><?= t('이전으로') ?></span></a>
        <h1 class="title"><?= t('포인트 충전 · 광고 구매 / 관리') ?></h1>
    </div><!-- //top-bar -->

    <div class="page-content">
        <?php $tab_on = "tab2";?>
        <?php include_once (get_base_url() . '/application/shop/views/mobile/compage/top_line.php'); ?>
        <div class="tab-panel">
            <div class="point-logs">
                <h2 class="sr-text"><?= t('포인트충전내역') ?></h3>
                <div class="log-list">
                    <ul class="list">
                        <?php foreach($order_list as $row) : ?>
                        <?php // 결제 행은 결제분+이벤트분 합계를 환불 금액으로 쓴다 (이벤트 행은 환불 버튼 없음) ?>
                        <?php $total_point = $row["pl_point"] + (($row["pt_type"]=="ORDER" && isset($event_map[$row["o_num"]])) ? $event_map[$row["o_num"]] : 0); ?>
                        <li>
                            <div class="log-info">
                                <p class="point"><strong><?=number_format($row["pl_point"])?>P</strong></p>
                                <div class="meta">
                                    <p><?= t('충전일') ?> : <em><?=$row["pl_reg_dt"]?></em></p>
                                    <?php if($row["pt_type"]=="ORDER" && $mem_info["mm_point"] > $total_point && date("Y-m-d H:i:s") <= $row["o_refund_allow_dt"] && $row["o_status"]=="결제완료") : ?>
                                    	<p><?= t('환불가능기간') ?> : <em><?=get_yyyymmdd($row["o_pay_dt"])?> ~ <?=get_yyyymmdd($row["o_refund_allow_dt"])?></em></p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="status">
                            	<p class="txt-color2"><strong><?= ($row["pt_type"]=="EVENT") ? t('결제 이벤트 포인트 지급') : t_point_desc($row["pl_desc"]) ?></strong></p>
                                 <?php if($row["pt_type"]=="ORDER" && date("Y-m-d H:i:s") <= $row["o_refund_allow_dt"] && $row["o_status"]=="결제완료" && $row["o_paymethod"]!="IOS") : ?>
                                <button type="button" aria-haspopup="dialog" class="btn-dark btn-round btnRefund" data-date="<?=get_yyyymmdd($row["o_pay_dt"])?>" data-point="<?=($total_point)?>" data-o_num="<?=$row["o_num"]?>"><?= t('환불가능') ?></button>
                                <?php endif; ?>
                            </div>
                        </li>
                        <?php endforeach; ?>
                        <?php if(count($order_list)==0) : ?>
                        <div class="is-empty">
			                <p><?= t('포인트 충전내역이 없습니다.') ?></p>
			            </div>
			            <?php endif; ?>
                    </ul>
                </div>
            </div>
            <?php if(count($order_list) > 0) : ?>
            <div class="logs-footer">
                <div class="container">
                    <p class="help-msg"><?= t('충전후 미사용시에만 환불이 가능합니다.') ?></p>
                </div>
            </div>
            <?php endif; ?>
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
