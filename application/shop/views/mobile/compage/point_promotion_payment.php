<?= getCachCss(RES_PATH . "/css/nv_head.css") ?>
<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<div class="page page-mypage-view nv-point nv-head nv-head-tabs">
    <div class="top-bar">
        <a href="#" class="btn-back"><span class="sr-text"><?= t('이전으로') ?></span></a>
        <h1 class="title"><?= t('포인트 충전 · 광고 구매 / 관리') ?></h1>
    </div><!-- //top-bar -->
    <div class="page-content">
        <?php $tab_on = "tab4";?>
        <?php include_once (get_base_url() . '/application/shop/views/mobile/compage/top_line.php'); ?>
        <div class="tab-panel">
          <script>
          <?php
          echo "const promotionBuyArray = [ ";
          foreach ($promotion_buy_list as $promotion_buy) {
              echo "{ idx: ".(int)$promotion_buy['rc_idx'].", code: ".json_encode((string)$promotion_buy['pm_code'])." }, ";
          }
          echo "];";
          ?>
          <?php
            echo "const recruitAddrArray = [ ";
            foreach ($recruit_list as $resume) {
                echo "{ idx: ".$resume['rc_idx'].", ad_addr: \"".$resume['ad_addr']."\" }, ";
            }
            echo "];";
          ?>
          </script>
            <?php
                // 광고 상품명: 화면 표시용으로만 번역 (사전에 없으면 원문 그대로)
                $promotion_title = t($promotion_info["cd_val"]);
                // 기간별 가격표 (data_helper::getPromotionPlanTable — PC/관리자와 같은 표)
                $promo_table = getPromotionPlanTable();
                $promo_plan_list = isset($promo_table[$type]) ? $promo_table[$type] : array();
                $promo_first_plan = reset($promo_plan_list);
                $mm_point = (int)($mem_info["mm_point"] ?? 0);
                // 광고신청으로 들어온 공고(pre_rc_idx)가 목록에 있으면 서버에서 미리 골라 그린다
                $np_pre_rc = 0; $np_pre_name = '';
                foreach ($recruit_list as $np_row) {
                    if ((int)$np_row["rc_idx"] === (int)($pre_rc_idx ?? 0)) { $np_pre_rc = (int)$np_row["rc_idx"]; $np_pre_name = $np_row["rc_name"]; break; }
                }
            ?>
            <div class="np-pn">
                <?php if($type=="C001" || $type=="C002" || $type=="C003" || $type=="C004") : ?>
                <div>
                    <div class="np-h"><h2><?=$promotion_title?></h2><span class="np-have"><?= t('보유') ?> <b><?= number_format($mm_point) ?>P</b></span></div>
                    <?php if($type=="C001") : ?>
                        <?php
                        // 숫자가 문장 중간에 끼는 안내문: 사전 키에 {days} 자리표시를 두고 통째로 번역한 뒤,
                        // 그 자리에 JS가 숫자를 바꿔 넣는 <span class="js-days">를 끼워 넣는다 (중국어는 숫자 위치가 달라 조각내서 번역할 수 없음)
                        $promo_days_span = '<span class="js-days">' . ($promo_first_plan ? $promo_first_plan["days"] : 0) . '</span>';
                        ?>
                        <p class="np-note"><?= str_replace('{days}', $promo_days_span, t('지정한 광고지역, 공고, 등록시작일부터 {days}일간 추천공고로 표시됩니다.')) ?></p>
                    <?php elseif($type=="C002" || $type=="C003") : ?>
                        <p class="np-note"><?= t('등록하신 채용공고를 상위목록으로 노출시킬 수 있습니다.') ?><br/><?= t('점프업은 광고구매하기 기준으로 업데이트 됩니다.') ?></p>
                    <?php elseif($type=="C004") : ?>
                        <?php // 위와 같은 방식: {days} 자리에 숫자 span 을 끼워 넣는다 ?>
                        <p class="np-note"><?= str_replace('{days}', '<span class="js-days">' . ($promo_first_plan ? $promo_first_plan["days"] : 0) . '</span>', t('지정한 등록시작일 부터 {days}일간 지금뜨는 업체로 표시됩니다.')) ?></p>
                    <?php endif; ?>

                    <div class="np-form">
                        <?php if($type!="C004") : ?>
                        <div class="np-row">
                            <label class="lb" for="npRcSel"><?= t('공고선택') ?></label>
                            <select id="npRcSel" name="rc_idx" class="np-in" aria-required="true" onchange="fAddrSet(this.value);">
                                <option value=""<?= $np_pre_rc ? '' : ' selected' ?>><?= t('공고선택') ?></option>
                                <?php foreach($recruit_list as $row) : ?>
                                <option value="<?=$row["rc_idx"]?>" style="" data-ad_addr="<?=trim($row["ad_addr"])?>"<?= (int)$row["rc_idx"] === $np_pre_rc ? ' selected' : '' ?>><?=$row["rc_name"]?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="np-row">
                            <p class="lb"><?= t('광고지역') ?></p>
                            <div class="np-pick" onclick="window.openPanel(document.getElementById('changeArea'));">
                                <input type="text" id="pm_addr" name="pm_addr" placeholder="<?= t('지역을 선택해주세요') ?>" autocomplete="off" aria-required="true" required="" class="np-in" readonly inputmode="none" tabindex="-1" onfocus="this.blur();">
                            </div>
                            <p class="np-note"><?= t('공고를 고르면 공고 지역이 먼저 들어가요. 눌러서 다른 지역으로 바꿀 수 있어요.') ?></p>
                        </div>
                        <?php endif; ?>
                        <div class="np-row">
                            <p class="lb"><?= t('광고시작') ?></p>
                            <div class="np-date">
                                <span class="sr-text"><?= t('등록시작일 선택') ?></span>
                                <input type="text" name="pm_sdate" value="" aria-required="true" required readonly class="form-text js-datepicker">
                            </div>
                            <script>
                                        //달력생성
                                        (function () {
                                            function chgMonth (instance) {
                                                var $con = instance.calendarContainer.querySelector('.flatpickr-month'),
                                                    month = Number(instance.currentMonth) + 1,
                                                    year = instance.currentYear;
                                                $con.innerHTML = '<span class="month">' + month + '<small><?= t('월') ?></small></span><span class="year">' + year + '</span>';
                                            }

                                            window.addEventListener('DOMContentLoaded', function () {
                                                if (typeof flatpickr == 'undefined') return false;

                                                //달력 생성
                                                flatpickr('.js-datepicker', {
                                                    locale: 'ko',
                                                    dateFormat: 'Y-m-d',
                                                    ariaDateFormat: 'Y-m-d',
                                                    altFormat: 'Y.m.d',
                                                    altInput: true,
                                                    position: 'auto right',
                                                    nextArrow: '<span class="sr-text">' + t('다음') + '</span>',
                                                    prevArrow: '<span class="sr-text">' + t('이전') + '</span>',
                                                    disableMobile: true,
                                                    defaultDate: new Date(),
                                                    minDate: 'today', // 오늘 이전 날짜는 선택할 수 없도록 설정 (웹과 동일)
                                                    onMonthChange: function (selectedDates, dateStr, instance) {
                                                        chgMonth(instance);
                                                    },
                                                    onDayCreate: function(dObj, dStr, fp, dayElem){
                                                        var day = new Date(dayElem.getAttribute('aria-label')).getDay();
                                                        if (day == 0) {
                                                            dayElem.classList.add('sun');
                                                        } else if (day == 6) {
                                                            dayElem.classList.add('sat');
                                                        }
                                                    },
                                                    onReady: function () {
                                                        chgMonth(this);
                                                    }
                                                });
                                            });
                                        }());
                                    </script>
                        </div>
                        <div class="np-row">
                            <p class="lb"><?= t('광고기간') ?></p>
                            <div class="np-hide">
                                <select name="pm_duration_sel" aria-required="true" tabindex="-1">
                                    <?php foreach ($promo_plan_list as $promo_duration => $promo_plan_row) : ?>
                                    <option value="<?=$promo_duration?>"><?=$promo_duration?><?= t('일') ?> (<?= t('추가혜택') ?> <?=$promo_plan_row["bonus"]?><?= t('일') ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="np-days">
                                <?php $np_i = 0; foreach ($promo_plan_list as $promo_duration => $promo_plan_row) : ?>
                                <label class="np-opt">
                                    <input type="radio" name="np_dur" value="<?=$promo_duration?>"<?= $np_i++ == 0 ? ' checked' : '' ?>>
                                    <span class="np-card">
                                        <span class="np-top"><b class="d"><?=$promo_duration?><?= t('일') ?></b><span class="np-ck"></span></span>
                                        <?php if ($promo_plan_row["bonus"] > 0) : ?><span class="np-pill">+<?=$promo_plan_row["bonus"]?><?= t('일') ?></span><?php endif; ?>
                                        <span class="np-bot"><b><?= number_format($promo_plan_row["point"]) ?>P</b></span>
                                    </span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="np-ads">
                        <div class="np-sum ad">
                            <h4><?= t('결제 정보') ?></h4>
                            <div class="np-ad1"><b><?=$promotion_title?></b><p id="npRc"><?= $type=="C004" ? t('업체 전체 노출') : ($np_pre_rc ? $np_pre_name : t('공고를 선택해주세요')) ?></p></div>
                            <div class="np-tl"><div class="l"><div><span><?= t('시작') ?></span><b id="npS">-</b><small>00:00</small></div><i></i><div class="r"><span><?= t('종료') ?></span><b id="npE">-</b><small>23:59</small></div></div><p class="dd" id="npDays"></p></div>
                            <dl>
                                <?php if($type!="C004") : ?><div><dt><?= t('광고지역') ?></dt><dd id="npArea">-</dd></div><?php endif; ?>
                                <div><dt><?= t('보유 포인트') ?></dt><dd><?= number_format($mm_point) ?>P</dd></div>
                                <div><dt><?= t('구매 후 포인트') ?></dt><dd id="npAfter">-</dd></div>
                                <div class="tot"><dt><?= t('결제 포인트') ?></dt><dd><em class="js-point-txt"><?=$promo_first_plan ? number_format($promo_first_plan["point"]) : 0?></em>P</dd></div>
                            </dl>
                        </div>
                        <p class="np-help">· <?= t('광고가 시작되면 환불·취소할 수 없어요.') ?> <?= t('메인배너 광고건은 나우잡 고객센터 032-833-0018 에 문의바랍니다') ?></p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php if($type=="C001" || $type=="C002" || $type=="C003" || $type=="C004") : ?>
        <!-- 아래 고정 버튼 -->
        <div class="np-bar">
            <p class="np-meta" id="npMeta"></p>
            <button type="button" id="btnNext" aria-haspopup="dialog" class="np-go"><?= t('광고구매하기') ?></button>
        </div>
        <?php endif; ?>
    </div>
</div>
<input type="hidden" name="code" value="<?=$promotion_info["cd_key"]?>" />
<input type="hidden" name="price" value="<?=$promo_first_plan ? $promo_first_plan["point"] : 0?>" />
<input type="hidden" name="mm_point" value="<?=$mem_info["mm_point"]?>" />

<script>
/* 업체 광고 가격표 (서버 data_helper::getPromotionPlanTable과 같은 값 — 화면에 숫자를 따로 적지 않는다) */
var PROMO_PLAN = <?=json_encode(getPromotionPlanTable())?>;

// 광고신청으로 넘어온 공고는 서버에서 이미 선택돼 그려진다. 여기서는 광고지역만 채운다 (값을 바꾸지 않도록 change 는 발생시키지 않음)
var PRE_RC_IDX = <?= (int) $np_pre_rc ?>;
$(window).on('load', function () {
  if (PRE_RC_IDX > 0) {
    fAddrSet(String(PRE_RC_IDX));
  }
});

/* 선택한 광고기간의 가격표 항목 */
function getSelectedPlan() {
  var code = $("[name=code]").val();
  var duration = $("[name=pm_duration_sel]").val();
  return (PROMO_PLAN[code] && PROMO_PLAN[code][duration]) ? PROMO_PLAN[code][duration] : null;
}

/* 광고기간 변경 시 차감포인트/노출일 문구 갱신 */
$(document).on('change', '[name=pm_duration_sel]', function () {
  var plan = getSelectedPlan();
  if (!plan) {
    return;
  }
  $("[name=price]").val(plan.point);
  $(".js-point-txt").text(Number(plan.point).toLocaleString());
  $(".js-days").text(plan.days);
});
</script>

<script>
$(document).ready(function(){
	$("#btnNext").click(function(){
		var code = $("[name=code]").val();
		var point = $("[name=price]").val();
		var rc_idx = $("[name=rc_idx]").val();
		var sdate = "";
		var edate = "";
		var mm_point = $("[name=mm_point]").val();
		var addr = $("[name=pm_addr]").val();
		var recuit_name = $("[name=rc_idx] option:checked").text();

		//if(code=="C001" || code=="C003"){
		//	sdate = $("[name=pm_sdate]").val();
		//	edate = getDateAdd(sdate,6,'d');
    //}else if(code=="C002"){
		//	sdate = getToday("y-m-d");
		//	edate = getDateAdd(sdate,1,'d');
		//}
    // 종료일 = 시작일 + 실제 노출일(보너스 포함) - 1 (서버 calcPromotionPlan과 같은 기간)
    var plan = getSelectedPlan();
    if(!plan){
        commonAlert(t("광고기간을 선택해주세요."),function(){});
        return;
    }
    sdate = $("[name=pm_sdate]").val();
    edate = getDateAdd(sdate,plan.days - 1,'d');

		var confirm_txt = "";
		if(parseInt(point) > parseInt(mm_point)){
			commonAlert(t("보유하신 포인트가 부족합니다.") + " " + t("보유포인트") + " : " + mm_point.format(),function(){});
			return;
		}

    if(code!="C004"){
          if($("[name=rc_idx]").val()==""){
            commonAlert(t("공고를 선택해주세요."),function(){
              $("[name=rc_idx]").focus();
            });
            return;
          }
    }


    if($("[name=pm_sdate]").val()==""){
        commonAlert(t("등록 시작일을 선택해주세요."),function(){
          $("[name=pm_sdate]").focus();
        });
        return;
    }

        if(code=="C001" || code=="C002" || code=="C003"){
        	//if(code!="C002"){
	        	if($("[name=pm_addr]").val()==""){
	        		commonAlert(t("광고지역을 선택해주세요."),function(){
	        			$("[name=pm_addr]").focus();
	        		});
	        		return;
	        	}
        	//}
        }

        	var str = "";

        	if(code=="C001"){
        		confirm_txt = //'<p><span>“'+addr+'”</span> <em>추천공고등록(7일권)</em>로<br> 등록하시겠습니까?</p>'+
              '<p><?=$promotion_title?></p>' +
	            '<ul class="dot-list">'+
	            '<li>'+t('등록기간 :')+' <span>'+sdate+' ~ '+edate+'('+plan.days+t('일간')+')</span></li>'+
	            '<li>'+t('차감포인트 :')+' <span>'+point.format()+'P</span></li>'+
	            '<li>'+t('광고지역 :')+' <span>'+addr+'</span></li>'+
	            '<li>'+t('추천공고 :')+' <span>'+recuit_name+'</span></li>'+
	            '</ul>';
        	}else if(code=="C002"){
        		confirm_txt = //'<p><em>추천공고등록(7일권)</em>로<br> 등록하시겠습니까?</p>'+
            '<p><?=$promotion_title?></p>' +
            '<ul class="dot-list">'+
            '<li>'+t('등록기간 :')+' <span>'+sdate+' ~ '+edate+'('+plan.days+t('일간')+')</span></li>'+
            '<li>'+t('차감포인트 :')+' <span>'+point.format()+'P</span></li>'+
            '<li>'+t('광고지역 :')+' <span>'+addr+'</span></li>'+
            '<li>'+t('추천공고 :')+' <span>'+recuit_name+'</span></li>'+
            '</ul>';
        	}else if(code=="C003"){
        		confirm_txt = //'<p><span>“'+addr+'”</span> <em>점프업기능</em>로<br> 등록하시겠습니까?</p>'+
              '<p><?=$promotion_title?></p>' +
	            '<ul class="dot-list">'+
	            '<li>'+t('등록기간 :')+' <span>'+sdate+' ~ '+edate+'('+plan.days+t('일간')+')</span></li>'+
	            '<li>'+t('차감포인트 :')+' <span>'+point.format()+'P</span></li>'+
	            '<li>'+t('광고지역 :')+' <span>'+addr+'</span></li>'+
	            '<li>'+t('추천공고 :')+' <span>'+recuit_name+'</span></li>'+
	            '</ul>';
          }else if(code=="C004"){
        		confirm_txt = //'<p><em>추천공고등록(7일권)</em>로<br> 등록하시겠습니까?</p>'+
              '<p><?=$promotion_title?></p>' +
	            '<ul class="dot-list">'+
	            '<li>'+t('등록기간 :')+' <span>'+sdate+' ~ '+edate+'('+plan.days+t('일간')+')</span></li>'+
	            '<li>'+t('차감포인트 :')+' <span>'+point.format()+'P</span></li>'+
	            '</ul>';
        	}

		    openPopup('confirm', {
            content: confirm_txt,
            secondCallback: function () {
                var params = {};
		        params["pm_code"] = $("[name=code]").val();
		        params["pm_sdate"] = $("[name=pm_sdate]").val()+' 00:00';
		        params["pm_addr"] = $("[name=pm_addr]").val();
		        params["rc_idx"] = $("[name=rc_idx]").val();
            params["pm_duration"] = $("[name=pm_duration_sel]").val();

		        comAjax("/compage_proc/point_promotion",params,function(ret){
		            if(ret.code=="00"){
		                _replace("/compage/point_promotion_list");
		            }else{
		            	commonAlert(ret.msg,function(){});
		            }
		        });
            }
        });

	  });//next click

    //공고 선택
    $("[name=pm_addr]").change(function(){
        if($(this).val()==""){
            $("[name=rc_idx] option").not(":eq(0)").hide();
            $("[name=rc_idx] option").eq(0).prop("selected",true);
            for(var icnt=0;icnt < $("[name=rc_idx] option").length;icnt++){
                if($("[name=rc_idx] option").eq(icnt).val()==""){
                    $("[name=rc_idx] option").eq(icnt).show();
                }
            }
        }else{
            $("[name=rc_idx] option").not(":eq(0)").hide();
            $("[name=rc_idx] option").eq(0).prop("selected",true);
            for(var icnt=0;icnt < $("[name=rc_idx] option").length;icnt++){
                if($(this).val()==$("[name=rc_idx] option").eq(icnt).attr("data-ad_addr")){
                    $("[name=rc_idx] option").eq(icnt).show();
                }
            }
        }
    });
});

function fAddrSet(addrIdx){

    // 광고지역이 비어 있을 때만 공고 주소를 기본값으로 채운다 (사용자가 이미 고른 지역은 유지)
    if ($('#pm_addr').val() == '') {
      comAjax("/compage_proc/get_recruit_addr", {rc_idx: addrIdx}, function(ret){
        if (ret.code=="00") { $('#pm_addr').val(ret.data.addr); }
      });
    }
    return;

}

</script>
<script>
// 검색 완료 선택 처리
function selectAddrInfo(zipcode,doro,jibun,addr,x,y){
    var params = {};
    params["ad_zipcode"] = zipcode;
    params["ad_jibun"] = jibun;
    params["ad_doro"] = doro;
    params["ad_addr"] = addr;
    params["ad_gps_x"] = x;
    params["ad_gps_y"] = y;
    console.log(params);
    $('#pm_addr').val(params["ad_addr"]);
    // closePanel이 body 스크롤 잠금(overflow, panel-open)까지 함께 해제함
    window.closePanel(document.getElementById('changeArea'));
}
</script>
<?php include_once (get_base_url() . '/application/shop/views/mobile/_layout/addr_popup.php'); ?>

<script>
// 기간 카드 ↔ 기간 선택, 결제 정보 요약 갱신
$(document).ready(function(){
	var myPoint = parseInt($("[name=mm_point]").val(), 10) || 0, WK = ['일','월','화','수','목','금','토'];
	function ymd(d){ return String(d.getFullYear()).slice(2) + "." + ("0" + (d.getMonth() + 1)).slice(-2) + "." + ("0" + d.getDate()).slice(-2); }
	function npSum(){
		var plan = getSelectedPlan(), sd = $("[name=pm_sdate]").val(), pt = plan ? parseInt(plan.point, 10) : 0;
		if (plan && sd) {
			var p = sd.split("-"), s = new Date(+p[0], p[1] - 1, +p[2]), e = new Date(+p[0], p[1] - 1, +p[2] + plan.days - 1);
			$("#npS").text(ymd(s) + "(" + WK[s.getDay()] + ")");
			$("#npE").text(ymd(e) + "(" + WK[e.getDay()] + ")");
			$("#npDays").html(t("기본") + " " + $("[name=pm_duration_sel]").val() + t("일") + (plan.bonus > 0 ? " <em>+ " + plan.bonus + t("일") + "</em>" : "") + " = " + t("총") + " <b>" + plan.days + t("일") + "</b> " + t("노출"));
		}
		var rc = $("[name=rc_idx]").val();
		if ($("[name=rc_idx]").length) $("#npRc").text(rc ? $("[name=rc_idx] option:checked").text() : t("공고를 선택해주세요"));
		$("#npArea").text($("#pm_addr").val() || "-");
		$("#npAfter").text(myPoint - pt < 0 ? "-" : (myPoint - pt).format() + "P");
		$("#npMeta").html("<span>" + (plan ? plan.days + t("일") + " " + t("노출") : "") + "</span>" + (pt > myPoint ? '<span class="r">' + t("포인트가 부족해요") + "</span>" : "<b>" + pt.format() + "P</b>"));
	}
	$("[name=np_dur]").change(function(){
		$("[name=pm_duration_sel]").val($(this).val()).trigger("change");
	});
	$(document).on("click change", function(){ setTimeout(npSum, 0); });
	$(document).ajaxComplete(npSum);
	setTimeout(npSum, 0);
});
</script>
