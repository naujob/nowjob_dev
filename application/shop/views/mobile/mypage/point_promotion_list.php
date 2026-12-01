<?= getCachCss(RES_PATH . "/css/nv_head.css") ?>
<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<div class="page page-mypage-view nv-point nv-head nv-head-tabs">
    <div class="top-bar">
        <a href="/mypage/index" class="btn-back"><span class="sr-text"><?= t('이전으로') ?></span></a>
        <h1 class="title"><?= t('포인트 충전 · 광고 구매 / 관리') ?></h1>
    </div><!-- //top-bar -->

    <div class="page-content">
        <?php $tab_on = "tab5";?>
        <?php include_once (get_base_url() . '/application/shop/views/mobile/mypage/top_line.php'); ?>
        <?php
        $promotion_list = is_array($promotion_list ?? null) ? $promotion_list : [];
        $today = get_today();
        $np_grp = ["ing" => [], "wait" => []];
        foreach ($promotion_list as $row) {
            $pm_edate = (string)$row["pm_edate"];
            if (substr($pm_edate, -8) === "00:00:59") {
                $pm_edate = date("Y-m-d H:i:s", strtotime($pm_edate) - 60);
            }
            $s = strtotime($row["pm_sdate"]);
            $e = strtotime($pm_edate);
            $now = strtotime($today);
            $row["np_edate"] = $pm_edate;
            $row["np_total"] = max(1, (int)ceil(($e - $s) / 86400));
            if ($row["pm_sdate"] > $today) {
                $row["np_prog"] = 0;
                $row["np_note"] = str_replace('{n}', (string)max(1, (int)ceil(($s - $now) / 86400)), t('{n}일 후 시작'));
                $np_grp["wait"][] = $row;
            } else {
                $row["np_prog"] = $e > $s ? min(100, max(0, round(($now - $s) / ($e - $s) * 100))) : 100;
                $left = (int)floor(($e - $now) / 86400);
                $row["np_note"] = $left < 1 ? t('오늘 종료') : str_replace('{n}', (string)$left, t('{n}일 남음'));
                $np_grp["ing"][] = $row;
            }
        }
        $np_label = ["ing" => t('진행중'), "wait" => t('예약')];
        ?>
        <div class="tab-panel">
            <div class="np-pn point-logs">
                <div class="np-h"><h2><?= t('광고관리') ?></h2></div>
                <div class="np-sb">
                    <div class="nums">
                        <div><span><?= t('진행중') ?></span><b class="plus"><?= count($np_grp["ing"]) ?><?= t('건') ?></b></div>
                        <div><span><?= t('예약') ?></span><b><?= count($np_grp["wait"]) ?><?= t('건') ?></b></div>
                    </div>
                    <div class="np-flt" data-k="ad"><button type="button" class="on" data-g=""><?= t('전체') ?></button><button type="button" data-g="ing"><?= t('진행중') ?></button><button type="button" data-g="wait"><?= t('예약') ?></button></div>
                </div>
                <?php foreach ($np_grp as $gk => $rows) : ?>
                <?php if (count($rows) == 0) continue; ?>
                <div class="np-grp" data-g="<?= $gk ?>">
                    <p class="np-gh"><?= $np_label[$gk] ?><em><?= count($rows) ?></em></p>
                    <?php foreach ($rows as $row) : ?>
                    <div class="np-lr">
                        <div class="mn">
                            <p class="t"><?= t_point_desc($row["pm_name"]) ?></p>
                            <p class="m"><?php if (($row["rc_name"] ?? "") != "") : ?><?= $row["rc_name"] ?><i></i><?php endif; ?><?=get_yyyymmdd($row["pm_sdate"])?> ~ <?=get_yyyymmdd($row["np_edate"])?><?php if (($row["pm_addr"] ?? "") != "") : ?><i></i><?= $row["pm_addr"] ?><?php endif; ?></p>
                            <div class="np-prog"><i style="width:<?= $row["np_prog"] ?>%"></i></div>
                            <p class="m"><?= $row["np_note"] ?></p>
                        </div>
                        <div class="r">
                            <b class="minus">-<?=number_format($row["pm_point"])?>P</b>
                            <?php if($row["pm_sdate"] > get_today() && $row["pm_edate"] > get_today()) : ?>
                            <button type="button" data-pm_idx="<?=$row["pm_idx"]?>" data-pm_name="<?=$row["pm_name"]?>" aria-haspopup="dialog" class="rf btnCancel"><?= t('취소하기') ?></button>
                            <?php endif;?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
                <?php if(count($promotion_list)==0) : ?>
                <p class="np-empty"><?= t('구매하신 광고 이력이 없습니다.') ?></p>
                <?php else : ?>
                <p class="np-help">· <?= t('사용중이신 광고는 취소가 불가합니다.') ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div><!-- //page-content -->
</div>

<script>
$(document).ready(function(){
	$(".btnCancel").click(function(){
		var pm_name = $(this).attr("data-pm_name");
		var pm_idx = $(this).attr("data-pm_idx");

		openPopup('confirm', {
            // 상품명은 보이는 글자만 번역(사전에 없으면 원문), 문장 조각은 기업회원 화면과 같은 키 사용
            content: '<span>“'+t(pm_name)+'”</span>'+t('건')+'<br> <em>'+t('광고 취소')+'</em> '+t('하시겠습니까?'),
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
});
</script>

<script>
// 상태 필터
$(document).ready(function(){
	$(".np-flt[data-k=ad] button").click(function(){
		var g = $(this).attr("data-g");
		$(this).addClass("on").siblings().removeClass("on");
		$(".np-grp[data-g]").each(function(){ this.hidden = g != "" && $(this).attr("data-g") != g; });
	});
});
</script>
