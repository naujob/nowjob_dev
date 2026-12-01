<?= getCachCss(RES_PATH . "/css/nv_head.css") ?>
<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<div class="page page-mypage-view nv-point nv-head nv-head-tabs">
    <div class="top-bar">
        <a href="#" class="btn-back"><span class="sr-text"><?= t('이전으로') ?></span></a>
        <h1 class="title"><?= t('포인트 충전 · 광고 구매 / 관리') ?></h1>
    </div><!-- //top-bar -->

    <div class="page-content">
        <?php $tab_on = "tab1";?>
        <?php include_once (get_base_url() . '/application/shop/views/mobile/compage/top_line.php'); ?>
        <?php
        $coupon_list = is_array($coupon_list ?? null) ? $coupon_list : [];
        $pay_point = isset($point_info["cd_val2"]) ? (int)$point_info["cd_val2"] : 0;
        $pay_price = (int)$point_price;
        ?>
        <div class="tab-panel">
            <div class="np-pn point-charge step2">
                <h2 class="sr-text"><?= t('포인트충전 결제정보') ?></h2>
                <ol class="np-steps"><li class="done"><i>1</i><?= t('포인트 선택') ?></li><li class="on"><i>2</i><?= t('결제') ?></li><li><i>3</i><?= t('충전 완료') ?></li></ol>
                <form action="/">
                    <div class="np-box">
                        <h4><?= t('주문 상품') ?> <a id="btnPrev" href="javascript:_replace('/compage/point_charge_step1');"><?= t('다시 고르기') ?></a></h4>
                        <div class="np-item">
                            <div>
                                <?php if ($pay_point > 0) : ?>
                                    <b><?= number_format($pay_point) ?>P</b><?php if ($pay_point > $pay_price) : ?><span class="np-pill"><?= round((($pay_point - $pay_price) / $pay_point) * 100) ?>% <?= t('할인') ?></span><?php endif; ?>
                                <?php else : ?>
                                    <b><?= t('포인트 충전') ?></b>
                                <?php endif; ?>
                            </div>
                            <p><?php if ($pay_point > $pay_price) : ?><del><?= number_format($pay_point) ?><?= t('원') ?></del><?php endif; ?><strong><?= number_format($pay_price) ?><?= t('원') ?></strong></p>
                        </div>
                    </div>

                    <div class="np-box">
                        <h4><?= t('쿠폰') ?> <span><?= t('보유') ?> <b><?=$coupon_count?></b><?= t('장') ?> · <?= t('사용 가능') ?> <b><?=$valid_count?></b><?= t('장') ?></span></h4>
                        <div class="np-hide">
                            <label class="form-selectbox">
                                <span class="sr-text"><?= t('쿠폰선택') ?></span>
                                <?php if(count($coupon_list)==0) : ?>
                                <select id="coupon" disabled>
                                    <option value="" hidden><?= t('사용가능한 쿠폰이 없습니다') ?></option>
                                </select>
                                <?php else: ?>
                                <select id="coupon" name="coupon">
                                	<option value="" ><?= t('쿠폰을 선택해주세요') ?></option>
                                	<?php foreach($coupon_list as $coupon) : ?>
                                    <option value="<?=$coupon["cl_idx"]?>" data-cl_idx="<?=$coupon["cl_idx"]?>" data-cl_price="<?=$coupon["cl_price"]?>" data-cl_dan="<?=$coupon["cl_dan"]?>" data-cl_limit_price="<?=$coupon["cl_limit_price"]?>"  ><?=$coupon["cp_name"]?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php endif; ?>
                                <span class="liner"></span>
                            </label>
                            <button id="btnCoupon" type="button" tabindex="-1"><?= t('적용') ?></button>
                        </div>
                        <div class="np-cps">
                            <label class="np-opt">
                                <input type="radio" name="np_coupon" value="" checked>
                                <span class="np-cpi none"><span class="amt"><?= t('없음') ?></span><span class="tx"><b><?= t('쿠폰 사용 안 함') ?></b><small><?= count($coupon_list) ? t('할인 없이 결제해요') : t('사용가능한 쿠폰이 없습니다') ?></small></span><span class="np-ck"></span></span>
                            </label>
                            <?php foreach($coupon_list as $coupon) : ?>
                            <?php
                            $cp_amt = ($coupon["cl_dan"] ?? "") == "won" ? number_format((int)$coupon["cl_price"]) . t('원') : (int)$coupon["cl_price"] . "%";
                            $cp_sub = [];
                            if ((int)($coupon["cl_limit_price"] ?? 0) > 0) $cp_sub[] = number_format((int)$coupon["cl_limit_price"]) . t('원 이상');
                            if (!empty($coupon["cl_use_edate"])) $cp_sub[] = get_yyyymmdd($coupon["cl_use_edate"]) . t('까지');
                            ?>
                            <label class="np-opt">
                                <input type="radio" name="np_coupon" value="<?=$coupon["cl_idx"]?>">
                                <span class="np-cpi"><span class="amt"><?= $cp_amt ?></span><span class="tx"><b><?=$coupon["cp_name"]?></b><?php if ($cp_sub) : ?><small><?= implode(' · ', $cp_sub) ?></small><?php endif; ?></span><span class="np-ck"></span></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="np-box">
                        <h4><?= t('결제수단') ?></h4>
                        <div class="np-pays">
                            <label class="np-opt">
                                <input type="radio" name="payment" value="CARD" checked>
                                <span class="np-card"><span class="np-top"><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19M6.5 15h4"/></svg></span><span class="np-ck"></span></span><b><?= t('신용카드') ?></b><small><?= t('바로 충전') ?></small></span>
                            </label>
                            <label class="np-opt">
                                <input type="radio" name="payment" value="BANK">
                                <span class="np-card"><span class="np-top"><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10l9-6 9 6M5 10v8M9.5 10v8M14.5 10v8M19 10v8M3 21h18"/></svg></span><span class="np-ck"></span></span><b><?= t('계좌이체') ?></b><small><?= t('고객센터 문의') ?></small></span>
                            </label>
                            <label class="np-opt hidden payment_coupon">
                                <input type="radio" name="payment" class="paymethod_coupon" value="COUPON">
                                <span class="np-card"><span class="np-top"><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4z"/></svg></span><span class="np-ck"></span></span><b><?= t('쿠폰결제') ?></b><small><?= t('쿠폰으로 전액 결제') ?></small></span>
                            </label>
                        </div>
                        <p class="np-bank" id="npBank"><?= t('계좌이체(현금결제)는 고객센터로 문의 바랍니다.(*현금영수증 발행을 희망하는 경우 꼭 말씀해주세요.)') ?><br><?= t('고객센터') ?> : <b>032-833-0018</b></p>
                    </div>

                    <div class="np-sum">
                        <h4><?= t('최종 결제금액') ?></h4>
                        <dl>
                            <div><dt><?= t('총 상품금액') ?></dt><dd><em id="goods_price"><?=number_format($point_price);?></em><?= t('원') ?></dd></div>
                            <div class="red"><dt><?= t('총 할인금액') ?></dt><dd><em id="discount_price">0</em><?= t('원') ?></dd></div>
                            <div class="tot"><dt><?= t('총 결제금액') ?></dt><dd><em id="total_price"><?=number_format($point_price);?></em><?= t('원') ?></dd></div>
                        </dl>
                        <label class="np-agree">
                            <input type="checkbox" name="agreement" value="1" aria-required="true" required><span class="bx"></span>
                            <span><b><?= t('구매확인') ?></b><?= t('구매하실 포인트명, 및 가격을 확인하였으며,') ?> <?= t('이에 동의합니다.') ?></span>
                        </label>
                    </div>
                    <details class="np-law"><summary><?= t('전자상거래법8조 2항') ?> ⌄</summary><p><?= t('사업자와 전자결제업자등은 전자적 대금지급이 이루어지는 경우 소비자가 입력한 정보가 소비자의 진정 의사 표시에 의한 것인지를 확인함에 있어 주의를 다하여야 한다.') ?></p></details>
                </form>
            </div>
        </div>
        <!-- 아래 고정 버튼 -->
        <div class="np-bar">
            <p class="np-meta"><span><?= t('총 결제금액') ?></span><b><em id="npTotal"><?=number_format($point_price);?></em><?= t('원') ?></b></p>
            <button type="button" id="btnNext" class="np-go"><?= t('결제하기') ?></button>
        </div>
    </div><!-- //page-content -->
</div>
<form id="frmOrder" name="frmOrder" method="post">
	<input type="hidden" name="o_pg_name" value="<?=$pg_info["sp_name"]?>" />
	<input type="hidden" name="point_key" value="<?=$point_key?>" />
	<input type="hidden" name="point_price" value="<?=$point_price?>" />
	<input type="hidden" name="coupon_idx" value="0" />
	<input type="hidden" name="payment_coupon_yn" value="N" />
	<input type="hidden" name="pay_method" value="" />
</form>

<?php if($pg_info["sp_name"]=="이니시스") : ?>
<form id="frmInicis" name="" method="POST" target="_self" accept-charset="euc-kr" style="display:none;">
    <!-- 필수 -->
    <div style="border:2px #dddddd double;padding:10px;background-color:#f3f3f3;">
        <input type="hidden" name="P_INI_PAYMENT" value="" />
        <input type="hidden" name="P_MID" value="" />
		<input type="hidden" name="P_OID" value="" />
		<input type="hidden" name="P_AMT" value="" />
		<input type="hidden" name="P_GOODS" value="" />
		<input type="hidden" name="P_UNAME" value="" />
		<input type="hidden" name="P_NEXT_URL" value="" />
		<input type="hidden" name="P_NOTI_URL" value="" />
		<input type="hidden" name="P_HPP_METHOD" value="1" />
		<input type="hidden" name="P_RESERVED" value="" />
		<input type="hidden" name="P_CHKFAKE" value="" />
		<input type="hidden" name="P_TIMESTAMP" value="" />
		<input type="hidden" name="P_CHARSET" value="utf8" />
    </div>
</form>
<?php endif; ?>

<script>
$(document).ready(function(){
	$("[name=payment]").click(function(){
		if($(this).val()!="COUPON" && $("[name=payment_coupon_yn]").val()=="Y"){
			commonAlert(t("결제수단이 변경되었습니다.<br/>쿠폰을 다시 선택해주세요."),function(){
				location.reload();
			});
		}
	});

	$("#btnCoupon").click(function(){
		var $coupon = $("#coupon");

		if($coupon.val()==""){
			commonAlert(t("적용할 쿠폰을 선택해주세요."),function(){
				$("#coupon").focus();
        return false;
            });
        return false;
		}

		var goods_price = $("[name=point_price]").val();
		var discount_price = 0;
		var cl_price = $coupon.find('option:selected').attr('data-cl_price');
		var cl_limit_price = $coupon.find('option:selected').attr('data-cl_limit_price');
		var cl_dan = $coupon.find('option:selected').attr('data-cl_dan');
		var cl_idx = $coupon.find('option:selected').attr('data-cl_idx');

		if(cl_dan=="won"){
			discount_price = cl_price;
		}else{
			discount_price = Math.round(goods_price * (cl_price/100));
		}
		calcTotalPrice(parseInt(goods_price),parseInt(discount_price),cl_idx);
	});

	$("#btnNext").click(function(){
        if($("[name=payment]").is(":checked")==false){
            commonAlert(t("결제 수단을 선택해주세요."),function(){
            });
            return;
        }

        if($("[name=agreement]").is(":checked")==false){
            commonAlert(t("구매확인에 동의해주세요."),function(){
            });
            return;
        }

        if($("[name=payment]:checked").val()=="BANK"){
            commonAlert(t("계좌이체(현금결제)는 고객센터로 문의 바랍니다.(*현금영수증 발행을 희망하는 경우 꼭 말씀해주세요.)<br/>고객센터 : 032-833-0018"),function(){});
            return;
        }

        $("[name=pay_method]").val($("[name=payment]:checked").val());

      	//주문번호 생성후 결제 진행.
		var form = $('#frmOrder');
		var params = new FormData(form[0]);
		fileAjax("/order_proc/order_insert_proc",params,function(result){
			if(result.code == "00"){
				//이니시스 데이터 만들어서 결제 진행.
				var ini_params = {};
				ini_params["o_num"] = result.data.o_num;

				comAjax("/order_proc/order_pg_proc",ini_params,function(ini_result){
					if(ini_result.code == "00"){
						//쿠폰결제인 경우 바이패스
						if(ini_result.data.paytype=="Coupon"){
							location.href="/order_proc/order_online_proc/" + result.data.o_num;
							return;
						}

						//여기서 데이터 설정
						$("#frmInicis").find("[name=P_INI_PAYMENT ]").val(ini_result.data.paytype);
						$("#frmInicis").find("[name=P_MID]").val(ini_result.data.mid);
						$("#frmInicis").find("[name=P_GOODS]").val(ini_result.data.goodsname);
						$("#frmInicis").find("[name=P_OID]").val(ini_result.data.o_num);
						$("#frmInicis").find("[name=P_AMT]").val(ini_result.data.price);
						$("#frmInicis").find("[name=P_NEXT_URL]").val(ini_result.data.nextUrl);
						$("#frmInicis").find("[name=P_NOTI_URL]").val(ini_result.data.notiUrl);
						$("#frmInicis").find("[name=P_CHKFAKE]").val(ini_result.data.p_chkfake);
						$("#frmInicis").find("[name=P_TIMESTAMP]").val(ini_result.data.p_timestamp);
						$("#frmInicis").find("[name=P_RESERVED]").val("ismart_use_sign=Y&twotrs_isp=Y&twotrs_isp_noti=N&block_isp=Y&vbank_receipt=Y&bank_receipt=Y&apprun_check=Y&app_scheme=nowjob2://&extension_enable=Y&centerCd=Y"); // [개발 확인용] amt_hash=Y 제거됨: 금액 도장 검사 꺼짐. 모바일 Hash Key 확정 후 복원, 운영 반영 금지
						$("#frmInicis").attr("action", ini_result.data.mobile_pay_url);
						$("#frmInicis").attr("target","_self");
						$("#frmInicis").submit();
					}else{
						commonAlert(t("데이터 처리시 오류가 발생하였습니다."),function(){});
					}
				});

			}else{
				commonAlert(result.msg,function(){});
			}
		});
	});

  var reqidx = '<?=$reqidx?>';
  if(reqidx != '0'){
      $('#coupon').val(reqidx);
      var optionText = $('#coupon option:selected').text();
      $('.liner').html(optionText);
      $('#btnCoupon').trigger('click');
  }

});//ready

function calcTotalPrice(goods_price,discount_price,coupon_idx){
	$("[name=coupon_idx]").val(coupon_idx);
	$("#discount_price").html(discount_price.format());

	if(goods_price > discount_price){
		if($("[name=payment_coupon_yn]").val()=="Y"){
			$("[name=payment]").eq(0).prop("checked",true);
		}

		$("[name=payment_coupon_yn]").val("N");
		$(".payment_coupon").addClass("hidden");
		$("#total_price").html((goods_price - discount_price).format());
	}else{
		//결제 수단 모두 제거
		$("[name=payment_coupon_yn]").val("Y");
		$(".payment_coupon").removeClass("hidden");
		$(".paymethod_coupon").prop("checked",true);
		$("#total_price").html((0).format());
	}

}
</script>

<script>
// 쿠폰 카드·결제수단 카드를 기존 쿠폰 선택/적용과 연결
$(document).ready(function(){
	function npSync(){
		$("#npBank").toggleClass("on", $("[name=payment]:checked").val()=="BANK");
		$("#npTotal").text($("#total_price").text());
	}
	$("[name=np_coupon]").change(function(){
		var v = $(this).val();
		if(v==""){
			calcTotalPrice(parseInt($("[name=point_price]").val()),0,0);
		}else{
			$("#coupon").val(v);
			$("#btnCoupon").trigger("click");
		}
		npSync();
	});
	$("[name=payment]").change(npSync);
	if($("#coupon").val()){
		$("[name=np_coupon][value='" + $("#coupon").val() + "']").prop("checked",true);
	}
	npSync();
});
</script>
