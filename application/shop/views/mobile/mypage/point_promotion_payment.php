<?= getCachCss(RES_PATH . "/css/nv_head.css") ?>
<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<?php
$np_resume = (is_array($resume_list ?? null) && isset($resume_list[0]) && is_array($resume_list[0])) ? $resume_list[0] : [];
$np_types = [
    "M001" => ["title" => t('추천인재등록'), "point" => "2,000"],
    "M002" => ["title" => t('점프업(4시간)'), "point" => "1,000"],
    "M003" => ["title" => t('점프업(8시간)'), "point" => "800"],
];
$np_type = $np_types[$type] ?? null;
$mm_point = (int)($mem_info["mm_point"] ?? 0);
?>
<div class="page page-mypage-view nv-point nv-head nv-head-tabs">
    <div class="top-bar">
        <a href="#" class="btn-back"><span class="sr-text"><?= t('이전으로') ?></span></a>
        <h1 class="title"><?= t('포인트 충전 · 광고 구매 / 관리') ?></h1>
    </div><!-- //top-bar -->
    <div class="page-content">
        <?php $tab_on = "tab4";?>
        <?php include_once (get_base_url() . '/application/shop/views/mobile/mypage/top_line.php'); ?>
        <div class="tab-panel">
            <div class="np-pn">
                <input type="hidden" id="ru_idx" value="<?= $np_resume["ru_idx"] ?? "" ?>">
                <?php if($np_type) : ?>
                <div class="np-h"><h2><?= $np_type["title"] ?></h2><span class="np-have"><?= t('보유') ?> <b><?= number_format($mm_point) ?>P</b></span></div>
                <?php if($type=="M001") : ?>
                    <?php // 숫자가 문장 중간에 끼는 안내문: 사전 키에 {point}·{days} 자리표시를 두고 통째로 번역한 뒤, JS가 숫자를 바꿔 넣는 span 을 그 자리에 끼워 넣는다 ?>
                    <p class="np-note"><?= str_replace('{point}', '<span class="js-point-txt">2,000</span>', t('포인트는 {point}P가 차감되며,')) ?><br> <?= str_replace('{days}', '<span class="js-days">2</span>', t('지정한 등록지역, 공고, 등록시작에 {days}일간 추천공고로 표시됩니다.')) ?></p>
                <?php else : ?>
                    <p class="np-note"><?= t('등록하신 이력서를 상위목록으로 노출시킬 수 있습니다.') ?><br> <?= t('점프업은 광고구매하기 기준으로 업데이트 됩니다.') ?></p>
                <?php endif; ?>

                <div class="np-form">
                    <div class="np-row">
                        <p class="lb"><?= t('이력서') ?></p>
                        <p class="np-in ro"><?= $np_resume["ru_name"] ?? "" ?></p>
                    </div>
                    <div class="np-hide">
                        <select name="pm_addr" aria-required="true" tabindex="-1">
                            <option value="" selected>지역선택</option>
                            <?php foreach(($addr_list ?? []) as $addr) : ?>
                            <option value="<?=$addr["ad_addr"]?>"><?=$addr["ad_addr"]?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="np-row">
                        <p class="lb"><?= t('등록시작일') ?></p>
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
                                                $con.innerHTML = '<span class="month">' + month + '<small>월</small></span><span class="year">' + year + '</span>';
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
                            <select name="pm_duration_sel" aria-required="true" class="js-duration" tabindex="-1"><option value="2"><?= t('2일 (추가혜택 1일)') ?></option><option value="5"><?= t('5일 (추가혜택 2일)') ?></option><option value="10"><?= t('10일 (추가혜택 5일)') ?></option><option value="20"><?= t('20일 (추가혜택 10일)') ?></option><option value="30"><?= t('30일 (추가혜택 15일)') ?></option></select>
                        </div>
                        <div class="np-days" id="npDur"></div>
                    </div>
                </div>

                <div class="np-ads">
                    <div class="np-sum ad">
                        <h4><?= t('결제 정보') ?></h4>
                        <div class="np-ad1"><b><?= $np_type["title"] ?></b><p><?= $np_resume["ru_name"] ?? "" ?></p></div>
                        <div class="np-tl"><div class="l"><div><span><?= t('시작') ?></span><b id="npS">-</b></div><i></i><div class="r"><span><?= t('종료') ?></span><b id="npE">-</b></div></div><p class="dd" id="npDays"></p></div>
                        <dl>
                            <div><dt><?= t('보유 포인트') ?></dt><dd><?= number_format($mm_point) ?>P</dd></div>
                            <div><dt><?= t('구매 후 포인트') ?></dt><dd id="npAfter">-</dd></div>
                            <div class="tot"><dt><?= t('결제 포인트') ?></dt><dd><em class="js-point-txt"><?= $np_type["point"] ?></em>P</dd></div>
                        </dl>
                    </div>
                    <p class="np-help">· <?= t('광고가 시작되면 환불·취소할 수 없어요.') ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php if($np_type) : ?>
        <!-- 아래 고정 버튼 -->
        <div class="np-bar">
            <p class="np-meta" id="npMeta"></p>
            <button type="button" id="btnNext" aria-haspopup="dialog" class="np-go"><?= t('광고구매하기') ?></button>
        </div>
        <?php endif; ?>
    </div>
</div>
<input type="hidden" name="code" value="<?=$promotion_info["cd_key"]?>" />
<input type="hidden" name="price" value="<?=$promotion_info["cd_val3"]?>" />
<input type="hidden" name="mm_point" value="<?=$mem_info["mm_point"]?>" />
<input type="hidden" name="pm_duration" value="">
<script>
/* 상품코드별 기간(일)별 차감포인트 - mypage_proc.php point_promotion과 동일 값 유지 */
var DURATION_POINT = {M001:{'2':2000,'5':5000,'10':10000,'20':20000,'30':30000},M002:{'2':1000,'5':2500,'10':5000,'20':10000,'30':15000},M003:{'2':800,'5':2000,'10':4000,'20':8000,'30':12000}};
/* 기간(일)별 추가혜택일 */
var DURATION_BONUS = {'2':1,'5':2,'10':5,'20':10,'30':15};
/* 기간(일)별 종료일 가산일 - 서버 strtotime 계산과 동일 */
var SERVER_EDATE_ADD = {'2':2,'5':6,'10':14,'20':29,'30':44};
/* 광고기간 변경 시 차감포인트/설명 문구 갱신 */
$(document).on('change', '[name=pm_duration_sel]', function () {
  var d = $(this).val();
  var code = $("[name=code]").val();
  $("[name=price]").val(DURATION_POINT[code][d]);
  $(".js-point-txt").text(Number(DURATION_POINT[code][d]).toLocaleString());
  $(".js-days").text(d);
});
</script>

<script>
$(document).ready(function(){
	// 대표이력서의 주소(st_address)를 조회해 등록지역으로 사용 (저장 시에도 서버가 같은 주소로 다시 채움)
	var resumeAddr;
	var ruIdx = $("#ru_idx").val();
	if(ruIdx){
		comAjax("/mypage_proc/get_resume_addr",{ru_idx:ruIdx},function(ret){
			resumeAddr = ret.code=="00" ? ret.data.addr : "";
		});
	}

	$("#btnNext").click(function(){
		var code = $("[name=code]").val();
		var point = $("[name=price]").val();
		var sdate = "";
		var edate = "";
		var mm_point = $("[name=mm_point]").val();
		var addr = $("[name=pm_addr]").val();

		if(code=="M001"){
			sdate = $("[name=pm_sdate]").val();
      edate = getDateAdd(sdate,SERVER_EDATE_ADD[$("[name=pm_duration_sel]").val()],'d');
			//edate = getDateAdd(sdate,6,'d');
      $("[name=pm_duration]").val($("[name=pm_duration_sel]").val());
		}else if(code=="M002"){
      sdate = $("[name=pm_sdate]").val();
			//sdate = getToday("y-m-d");
			edate = getDateAdd(sdate,SERVER_EDATE_ADD[$("[name=pm_duration_sel]").val()],'d');
      $("[name=pm_duration]").val($("[name=pm_duration_sel]").val());
    }else if(code=="M003"){
      sdate = $("[name=pm_sdate]").val();
			//sdate = getToday("y-m-d");
			edate = getDateAdd(sdate,SERVER_EDATE_ADD[$("[name=pm_duration_sel]").val()],'d');
      $("[name=pm_duration]").val($("[name=pm_duration_sel]").val());
		}

		var confirm_txt = "";
		if(parseInt(point) > parseInt(mm_point)){
			commonAlert(t("보유하신 포인트가 부족합니다. 보유포인트 : ") + mm_point.format(),function(){});
			return;
		}

        if(code=="M001"){
        	//if($("[name=pm_addr]").val()==""){
        	//	commonAlert("등록지역을 선택해주세요.",function(){
        	//		$("[name=pm_addr]").focus();
        	//	});
        	//	return;
        	//}

        	if($("[name=pm_sdate]").val()==""){
        		commonAlert(t("등록 시작일을 선택해주세요."),function(){
        			$("[name=pm_sdate]").focus();
        		});
        		return;
        	}

          //<em>“'+addr+'”</em>
        	confirm_txt = '<p><span>'+t('추천인재')+'</span>로<br> '+t('등록하시겠습니까?')+'</p>'+
            '<ul class="dot-list">'+
            '<li>'+t('등록기간 :')+' <span>'+sdate+' ~ '+edate+''+$("[name=pm_duration_sel]").val()+'일 결제 / 추가혜택 '+DURATION_BONUS[$("[name=pm_duration_sel]").val()]+'일)</span></li>'+
            '<li>'+t('차감포인트 :')+' <span>'+point.format()+'P</span></li>'+
            //'<li>등록지역 : <span>'+addr+'</span></li>'+
            '</ul>';
    	}else if(code=="M002"){
        if($("[name=pm_sdate]").val()==""){
          commonAlert(t("등록 시작일을 선택해주세요."),function(){
            $("[name=pm_sdate]").focus();
          });
          return;
        }
    		confirm_txt = '<p><span>'+t('점프업')+'</span><br> '+t('등록하시겠습니까?')+'</p>'+
            '<ul class="dot-list">'+
            '<li>'+t('등록기간 :')+' <span>'+sdate+' ~ '+edate+''+$("[name=pm_duration_sel]").val()+'일 결제 / 추가혜택 '+DURATION_BONUS[$("[name=pm_duration_sel]").val()]+'일)</span></li>'+
            '<li>'+t('차감포인트 :')+' <span>'+point.format()+'P</span></li>'+
            '</ul>';
      }else if(code=="M003"){
        if($("[name=pm_sdate]").val()==""){
          commonAlert(t("등록 시작일을 선택해주세요."),function(){
            $("[name=pm_sdate]").focus();
          });
          return;
        }
    		confirm_txt = '<p><span>'+t('점프업')+'</span><br> '+t('등록하시겠습니까?')+'</p>'+
            '<ul class="dot-list">'+
            '<li>'+t('등록기간 :')+' <span>'+sdate+' ~ '+edate+''+$("[name=pm_duration_sel]").val()+'일 결제 / 추가혜택 '+DURATION_BONUS[$("[name=pm_duration_sel]").val()]+'일)</span></li>'+
            '<li>'+t('차감포인트 :')+' <span>'+point.format()+'P</span></li>'+
            '</ul>';
    	}

		// 이력서 주소가 없으면 구매 진행하지 않음 (서버에서도 동일하게 검사)
			if(resumeAddr === ""){
				commonAlert(t("이력서 주소가 없습니다. 이력서에 근무지역을 등록해주세요."),function(){});
				return;
			}
			if(resumeAddr){
				confirm_txt = confirm_txt.replace('</ul>', '<li>'+t('등록지역 :')+' <span>'+resumeAddr+'</span></li></ul>');
			}

			openPopup('confirm', {
            content: confirm_txt,
            secondCallback: function () {
                var params = {};
		        params["pm_code"] = $("[name=code]").val();
		        params["pm_sdate"] = $("[name=pm_sdate]").val()+' 00:00';
		        params["pm_addr"] = $("[name=pm_addr]").val();
            params["pm_resume"] = $("#ru_idx").val();
            params["pm_duration"] = $("[name=pm_duration]").val();

		        comAjax("/mypage_proc/point_promotion",params,function(ret){
		            if(ret.code=="00"){
		                _replace("/mypage/point_promotion_list");
		            }else{
		            	commonAlert(ret.msg,function(){});
		            }
		        });
            }
        });
	});

  <?php if($resume_list == null || $resume_list[0] == null || $resume_list[0]["ru_name"] == null){ ?>
    commonAlert(t("대표이력서가 설정되지 않았습니다. 이력서 등록, 대표이력서 설정 후 광고를 구매해주세요"),function(){ location.href='/mypage/resume_list'; });
  <?php }  ?>

});
</script>

<script>
// 기간 카드 만들기(가격표는 위 DURATION_POINT), 결제 정보 요약 갱신
$(document).ready(function(){
	var code = $("[name=code]").val(), myPoint = parseInt($("[name=mm_point]").val(), 10) || 0, WK = ['일','월','화','수','목','금','토'];
	if (!DURATION_POINT[code]) return;
	var h = "";
	$("[name=pm_duration_sel] option").each(function(i){
		var d = $(this).val(), b = DURATION_BONUS[d];
		h += '<label class="np-opt"><input type="radio" name="np_dur" value="' + d + '"' + (i == 0 ? ' checked' : '') + '><span class="np-card"><span class="np-top"><b class="d">' + d + t('일') + '</b><span class="np-ck"></span></span>' +
			(b ? '<span class="np-pill">+' + b + t('일') + '</span>' : '') + '<span class="np-bot"><b>' + Number(DURATION_POINT[code][d]).toLocaleString() + 'P</b></span></span></label>';
	});
	$("#npDur").html(h);
	function ymd(d){ return String(d.getFullYear()).slice(2) + "." + ("0" + (d.getMonth() + 1)).slice(-2) + "." + ("0" + d.getDate()).slice(-2) + "(" + WK[d.getDay()] + ")"; }
	function npSum(){
		var d = $("[name=pm_duration_sel]").val(), pt = parseInt(DURATION_POINT[code][d], 10) || 0, sd = $("[name=pm_sdate]").val(), days = parseInt(d, 10) + (DURATION_BONUS[d] || 0);
		if (sd) {
			var p = sd.split("-");
			$("#npS").text(ymd(new Date(+p[0], p[1] - 1, +p[2])));
			$("#npE").text(ymd(new Date(+p[0], p[1] - 1, +p[2] + SERVER_EDATE_ADD[d])));
		}
		$("#npDays").html(t("기본") + " " + d + t("일") + " <em>+ " + (DURATION_BONUS[d] || 0) + t("일") + "</em> = " + t("총") + " <b>" + days + t("일") + "</b> " + t("노출"));
		$("#npAfter").text(myPoint - pt < 0 ? "-" : (myPoint - pt).toLocaleString() + "P");
		$("#npMeta").html("<span>" + days + t("일") + " " + t("노출") + "</span>" + (pt > myPoint ? '<span class="r">' + t("포인트가 부족해요") + "</span>" : "<b>" + pt.toLocaleString() + "P</b>"));
	}
	$(document).on("change", "[name=np_dur]", function(){
		$("[name=pm_duration_sel]").val($(this).val()).trigger("change");
	});
	$(document).on("click change", function(){ setTimeout(npSum, 0); });
	npSum();
});
</script>
