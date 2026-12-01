<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<div id="content" class="page page-mypage">
   <main class="page-content">
       <div class="container">
           <?php $tab_on = "tab1"; ?>
           <?php $tab_on2 = "menu1"; ?>
           <?php $pt_mem = is_array($mem_info ?? null) ? $mem_info : []; ?>
           <?php include_once (get_base_url() . '/application/shop/views/web/compage/top_line.php'); ?>
           <?php
           // 주문 상품·쿠폰 값 정리 (point_info·mem_info는 컨트롤러가 넘길 때만 씀)
           if (is_array($mem_info ?? null) && $mem_info) $pt_mem = $mem_info;
           $py_price = (int)($point_price ?? 0);
           $py_pt = (int)(is_array($point_info ?? null) ? ($point_info["cd_val2"] ?? 0) : 0);
           $py_off = ($py_pt > 0 && $py_pt > $py_price) ? round((($py_pt - $py_price) / $py_pt) * 100) : 0;
           $py_coupons = is_array($coupon_list ?? null) ? $coupon_list : [];
           ?>
           <div class="tab-panel on">
               <div class="nv-point point-charge step2">
                   <div class="pa-h">
                       <h3><?= t('포인트 충전') ?></h3>
                       <a href="/compage/point_charge_step1" class="py-back">← <?= t('포인트 다시 고르기') ?></a>
                   </div>
                   <ol class="py-steps">
                       <li class="done"><i>1</i><?= t('포인트 선택') ?></li>
                       <li class="on"><i>2</i><?= t('결제') ?></li>
                       <li><i>3</i><?= t('충전 완료') ?></li>
                   </ol>
                   <form action="/">
                       <div class="py-grid">
                           <div class="py-left">
                               <section class="py-box">
                                   <h4><?= t('주문 상품') ?></h4>
                                   <div class="py-item">
                                       <div>
                                           <b><?= $py_pt > 0 ? number_format($py_pt) . "P" : t('포인트 충전') ?></b>
                                           <?php if ($py_off > 0) : ?><span><?= $py_off ?>% <?= t('할인') ?></span><?php endif; ?>
                                       </div>
                                       <p>
                                           <?php if ($py_off > 0) : ?><del><?= number_format($py_pt) ?><?= t('원') ?></del><?php endif; ?>
                                           <strong id="goods_price"><?= number_format($py_price) ?><?= t('원') ?></strong>
                                       </p>
                                   </div>
                               </section>

                               <section class="py-box">
                                   <h4><?= t('쿠폰') ?> <span class="py-cnt"><?= t('보유') ?> <b><?= $coupon_count ?? 0 ?></b><?= t('장') ?> · <?= t('사용 가능') ?> <b><?= $valid_count ?? 0 ?></b><?= t('장') ?></span></h4>
                                   <div class="py-cp">
                                       <label class="py-cpi is-none">
                                           <input type="radio" name="coupon_pick" value="" checked>
                                           <span class="amt"><?= t('없음') ?></span>
                                           <span class="tx"><b><?= t('쿠폰 사용 안 함') ?></b><small><?= t('할인 없이 결제해요') ?></small></span>
                                           <span class="chk"></span>
                                       </label>
                                       <?php foreach ($py_coupons as $coupon) : ?>
                                           <?php
                                           $cp_won = ($coupon["cl_dan"] ?? "") == "won";
                                           $cp_val = (float)($coupon["cl_price"] ?? 0);
                                           $cp_limit = (int)($coupon["cl_limit_price"] ?? 0);
                                           $cp_edate = str_replace("-", ".", substr((string)($coupon["cl_use_edate"] ?? ""), 0, 10));
                                           $cp_sub = [];
                                           if ($cp_limit > 0) $cp_sub[] = number_format($cp_limit) . t('원 이상 결제 시');
                                           if ($cp_edate != "") $cp_sub[] = $cp_edate . t('까지');
                                           ?>
                                           <label class="py-cpi">
                                               <input type="radio" name="coupon_pick" value="<?= $coupon["cl_idx"] ?? "" ?>">
                                               <span class="amt"><?= $cp_won ? number_format($cp_val) . t('원') : ($cp_val + 0) . "%" ?></span>
                                               <span class="tx"><b><?= $coupon["cp_name"] ?? "" ?></b><?php if ($cp_sub) : ?><small><?= implode(" · ", $cp_sub) ?></small><?php endif; ?></span>
                                               <span class="chk"></span>
                                           </label>
                                       <?php endforeach; ?>
                                   </div>
                                   <div class="py-cp-src">
                                       <label class="form-selectbox">
                                           <span class="sr-text"><?= t('쿠폰선택') ?></span>
                                           <?php if (count($py_coupons) == 0) : ?>
                                               <select id="coupon" disabled>
                                                   <option value="" hidden><?= t('사용가능한 쿠폰이 없습니다') ?></option>
                                               </select>
                                           <?php else : ?>
                                               <select id="coupon" name="coupon">
                                                   <option value=""><?= t('쿠폰을 선택해주세요') ?></option>
                                                   <?php foreach ($py_coupons as $coupon) : ?>
                                                       <option value="<?= $coupon["cl_idx"] ?>" data-cl_idx="<?= $coupon["cl_idx"] ?>" data-cl_price="<?= $coupon["cl_price"] ?>" data-cl_dan="<?= $coupon["cl_dan"] ?>" data-cl_limit_price="<?= $coupon["cl_limit_price"] ?>"><?= $coupon["cp_name"] ?></option>
                                                   <?php endforeach; ?>
                                               </select>
                                           <?php endif; ?>
                                           <span class="liner"></span>
                                       </label>
                                       <button type="button" id="btnCoupon"><?= t('적용') ?></button>
                                   </div>
                               </section>

                               <section class="py-box">
                                   <h4><?= t('결제수단') ?></h4>
                                   <div class="py-pay">
                                       <label class="ad-card">
                                           <input type="radio" name="payment" value="CARD" checked>
                                           <span class="top"><span class="py-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19M6.5 15h4"/></svg></span><span class="chk"></span></span>
                                           <b><?= t('신용카드') ?></b><small><?= t('모든 카드 · 바로 충전') ?></small>
                                       </label>
                                       <label class="ad-card">
                                           <input type="radio" name="payment" value="BANK">
                                           <span class="top"><span class="py-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10l9-6 9 6M5 10v8M9.5 10v8M14.5 10v8M19 10v8M3 21h18"/></svg></span><span class="chk"></span></span>
                                           <b><?= t('계좌이체') ?></b><small><?= t('고객센터 문의 후 충전') ?></small>
                                       </label>
                                       <!--label class="ad-card">
                                           <input type="radio" name="payment" value="HPP">
                                           <b>휴대폰</b>
                                       </label>
                                       <label class="ad-card">
                                           <input type="radio" name="payment" value="VBANK">
                                           <b>가상계좌</b>
                                       </label-->
                                       <label class="ad-card hidden payment_coupon">
                                           <input type="radio" name="payment" class="paymethod_coupon" value="COUPON">
                                           <span class="top"><span class="py-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4z"/><path d="M14 6v12" stroke-dasharray="2 2"/></svg></span><span class="chk"></span></span>
                                           <b><?= t('쿠폰결제') ?></b><small><?= t('쿠폰으로 전액 결제') ?></small>
                                       </label>
                                   </div>
                                   <p class="py-bank" id="pyBank"><?= t('계좌이체(현금결제)는 고객센터로 문의 바랍니다.(*현금영수증 발행을 희망하는 경우 꼭 말씀해주세요.)') ?> <b>032-833-0018</b></p>
                               </section>

                               <details class="py-law">
                                   <summary><?= t('전자상거래법8조 2항') ?></summary>
                                   <p><?= t('사업자와 전자결제업자등은 전자적 대금지급이 이루어지는 경우 소비자가 입력한 정보가 소비자의 진정 의사 표시에 의한 것인지를 확인함에 있어 주의를 다하여야 한다.') ?></p>
                               </details>
                           </div>

                           <aside class="ad-sum py-sum">
                               <h4><?= t('최종 결제금액') ?></h4>
                               <dl>
                                   <div><dt><?= t('총 상품금액') ?></dt><dd><?= number_format($py_off > 0 ? $py_pt : $py_price) ?><?= t('원') ?></dd></div>
                                   <?php if ($py_off > 0) : ?>
                                       <div><dt><?= t('상품 할인') ?></dt><dd class="py-red">-<?= number_format($py_pt - $py_price) ?><?= t('원') ?></dd></div>
                                   <?php endif; ?>
                                   <div><dt><?= t('쿠폰 할인') ?></dt><dd class="py-red"><span id="pyCpMinus" hidden>-</span><em id="discount_price">0</em><?= t('원') ?></dd></div>
                                   <div class="tot"><dt><?= t('총 결제금액') ?></dt><dd><em id="total_price"><?= number_format($py_price) ?></em><?= t('원') ?></dd></div>
                               </dl>
                               <?php if ($py_pt > 0 && isset($pt_mem["mm_point"])) : ?>
                                   <p class="py-after"><span><?= t('충전 후 내 포인트') ?></span><b><?= number_format((int)$pt_mem["mm_point"] + $py_pt) ?>P</b></p>
                               <?php endif; ?>
                               <label class="py-agree">
                                   <input type="checkbox" name="agreement" value="1" aria-required="true" required>
                                   <span class="bx"></span>
                                   <span><b><?= t('구매확인') ?></b><?= t('구매하실 포인트명, 및 가격을 확인하였으며, 이에 동의합니다.') ?></span>
                               </label>
                               <button type="button" id="btnNext" class="ad-go"><?= t('결제하기') ?></button>
                           </aside>
                       </div>
                   </form>
               </div>
           </div>
       </div>
   </main><!-- //page-content -->
</div><!-- //page -->

<form id="frmOrder" name="frmOrder" method="post">
	<input type="hidden" name="o_pg_name" value="<?=$pg_info["sp_name"]?>" />
	<input type="hidden" name="point_key" value="<?=$point_key?>" />
	<input type="hidden" name="point_price" value="<?=$point_price?>" />
	<input type="hidden" name="coupon_idx" value="0" />
	<input type="hidden" name="payment_coupon_yn" value="N" />
	<input type="hidden" name="pay_method" value="" />
</form>

<?php if($pg_info["sp_name"]=="이니시스") : ?>
<script language="javascript" type="text/javascript" src="https://stdpay.inicis.com/stdjs/INIStdPay.js" charset="UTF-8"></script>
<form id="frmInicis" name="" method="POST" style="display:none;">
    <!-- 필수 -->
    <div style="border:2px #dddddd double;padding:10px;background-color:#f3f3f3;">
        <br/><input name="version" value="1.0" >
        <br/><input  type="text"  style="width:100%;" name="mid" value="" >
        <br/><input  type="text"  style="width:100%;" name="goodname" value="" >
        <br/><input  type="text"  style="width:100%;" name="oid" value="" >
        <br/><input  type="text"  style="width:100%;" name="price" value="" >
        <br/><input  type="text"  style="width:100%;" name="currency" value="WON" >
        <br/><input  type="text"  style="width:100%;" name="buyername" value="" >
        <br/><input  type="text"  style="width:100%;" name="buyertel" value="" >
        <br/><input  type="text"  style="width:100%;" name="buyeremail" value="" >
        <input type="text"  style="width:100%;" name="timestamp" value="" >
        <input type="text" style="width:100%;" name="signature" value="" >
        <br/><input  style="width:100%;" name="returnUrl" value="" >
        <input type="hidden"  name="mKey" value="" >
        <input type="hidden" style="width:100%;" name="gopaymethod" value="" >
        <input style="width:100%;" name="offerPeriod" value="" >
        <input style="width:100%;" id="billPrint_msg" name="billPrint_msg" value="" >
        <input style="width:100%;" name="languageView" value="" >
        <input style="width:100%;" name="charset" value="" >
        <input style="width:100%;" name="payViewType" value="" >
        <input style="width:100%;" name="closeUrl" value="" >
        <input style="width:100%;" name="popupUrl" value="" >
        <input  style="width:100%;" name="merchantData" value="" >
        <input  style="width:100%;" name="acceptmethod" value="centerCd(Y)" >
        <input style="width:100%;" name="use_chkfake" value="Y" >
        <input style="width:100%;" name="verification" value="" >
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
            });
      return;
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
            commonAlert(t("구매 약관에 동의해주세요."),function(){
            });
            return;
        }

        if($("[name=payment]:checked").val()=="BANK"){
            commonAlert(t("계좌이체(현금결제)는 고객센터로 문의 바랍니다.(*현금영수증 발행을 희망하는 경우 꼭 말씀해주세요.)<br/>고객센터 : 032-833-0018"),function(){});
            return;
        }

        $("[name=pay_method]").val($("[name=payment]:checked").val());

        $("[name=o_escrow_yn]").val("N");

      	///주문번호 생성후 결제 진행.
		var form = $('#frmOrder');
		var params = new FormData(form[0]);
		fileAjax("/order_proc/order_insert_proc",params,function(result){
			if(result.code == "00"){
				//이니시스 데이터 만들어서 결제 진행.
				var ini_params = {};
				ini_params["o_num"] = result.data.o_num;
				comAjax("/order_proc/order_pg_proc",ini_params,function(ini_result){
					if(ini_result.code == "00"){
						//온라인주문인경우 결제 대기 처리.
                        if(ini_result.data.paytype=="Coupon"){
							location.href="/order_proc/order_online_proc/" + result.data.o_num;
							return;
						}

						//여기서 데이터 설정
						$("#frmInicis").find("[name=gopaymethod ]").val(ini_result.data.paytype);
						$("#frmInicis").find("[name=mid]").val(ini_result.data.mid);//$info["sp_test_yn"] == "N" ? $info["sp_test_id"] : $info["sp_shop_id"]
						$("#frmInicis").find("[name=goodname]").val(ini_result.data.goodsname);
						$("#frmInicis").find("[name=oid]").val(ini_result.data.o_num);
						$("#frmInicis").find("[name=price]").val(ini_result.data.price);
						$("#frmInicis").find("[name=signature]").val(ini_result.data.sign);
						$("#frmInicis").find("[name=verification]").val(ini_result.data.verification);
						$("#frmInicis").find("[name=buyername]").val(ini_result.data.buyername);
						$("#frmInicis").find("[name=buyertel]").val(ini_result.data.buyertel);
						$("#frmInicis").find("[name=buyeremail]").val(ini_result.data.buyeremail);
						$("#frmInicis").find("[name=timestamp]").val(ini_result.data.timestamp);
						$("#frmInicis").find("[name=returnUrl]").val(ini_result.data.returnUrl);
						$("#frmInicis").find("[name=closeUrl]").val(ini_result.data.closeUrl);
						$("#frmInicis").find("[name=mKey]").val(ini_result.data.mKey);

						INIStdPay.pay('frmInicis');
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
// 쿠폰 카드·결제수단 카드를 기존 쿠폰 선택/계산과 연결
(function() {
	var pyCalc = window.calcTotalPrice;
	window.calcTotalPrice = function(goods_price, discount_price, coupon_idx) {
		pyCalc(goods_price, discount_price, coupon_idx);
		$("#pyCpMinus").prop("hidden", !(discount_price > 0));
		$("#pyBank").toggleClass("on", $("[name=payment]:checked").val() == "BANK");
	};
	$(function() {
		$("[name=coupon_pick]").on("change", function() {
			var v = $(this).val();
			if (v === "") {
				$("#coupon").val("");
				calcTotalPrice(parseInt($("[name=point_price]").val(), 10) || 0, 0, 0);
				return;
			}
			$("#coupon").val(v);
			$("#btnCoupon").trigger("click");
		});
		$("[name=payment]").on("change", function() {
			$("#pyBank").toggleClass("on", $(this).val() == "BANK");
		});
		var cur = $("[name=coupon_idx]").val();
		if (cur && cur != "0") {
			$("[name=coupon_pick][value='" + cur + "']").prop("checked", true);
		}
	});
})();
</script>
