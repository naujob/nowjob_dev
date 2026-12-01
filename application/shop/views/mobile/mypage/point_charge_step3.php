<?= getCachCss(RES_PATH . "/css/nv_head.css") ?>
<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<?php
$o = is_array($order_info ?? null) ? $order_info : [];
$charge_point = (int)($point_info["cd_val2"] ?? 0);
$goods_price = (int)($o["o_goods_price"] ?? ($point_info["cd_val"] ?? 0));
$coupon_price = (int)($o["o_coupon_price"] ?? 0);
$total_price = (int)($o["o_total_price"] ?? 0);
$paymethod = (string)($o["o_paymethod"] ?? "");
$is_wait = $paymethod == "VBANK" && ($o["o_status"] ?? "") != "결제완료";
$pay_names = ["CARD" => t('신용카드'), "BANK" => t('계좌이체'), "VBANK" => t('가상계좌'), "HPP" => t('휴대폰'), "COUPON" => t('쿠폰결제'), "IOS" => t('앱 결제')];
$pay_name = $pay_names[$paymethod] ?? $paymethod;
if ($paymethod == "CARD" && !empty($o["o_card_name"])) $pay_name .= " (" . $o["o_card_name"] . ")";
$pay_dt = (string)($o["o_pay_dt"] ?? "");
if ($pay_dt == "" || substr($pay_dt, 0, 4) == "0000") $pay_dt = (string)($o["reg_dt"] ?? "");
$bank_due = (string)($o["o_bank_res_dt"] ?? "");
$week = ['일', '월', '화', '수', '목', '금', '토'];
$bank_due_txt = ($bank_due != "" && strtotime($bank_due)) ? date("Y.m.d", strtotime($bank_due)) . "(" . $week[date("w", strtotime($bank_due))] . ") " . date("H:i", strtotime($bank_due)) : "";
?>
<div class="page page-mypage-view nv-point np-done nv-head">
    <div class="top-bar">
        <a href="javascript:void(0);" class="btn-back"><span class="sr-text">이전으로</span></a>
        <h1 class="title">포인트 충전</h1>
    </div><!-- //top-bar -->
    <div class="page-content">
        <?php if (!$is_wait) : ?>
        <!-- 결제 완료 -->
        <div class="cdw">
            <div class="cd-top">
                <span class="cd-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
                <h2>포인트 충전이 완료됐어요</h2>
                <p class="cd-big"><b>+<?= number_format($charge_point) ?></b>P</p>
                <?php if (isset($mem_info["mm_point"])) : ?><p class="cd-sub">지금 보유 포인트 <b><?= number_format((int)$mem_info["mm_point"]) ?>P</b></p><?php endif; ?>
            </div>
            <dl class="cd-box">
                <div class="cd-r"><dt>주문번호</dt><dd><?= $o["o_num"] ?? "" ?></dd></div>
                <div class="cd-r"><dt>충전 포인트</dt><dd><?= number_format($charge_point) ?>P</dd></div>
                <div class="cd-r"><dt>상품 금액</dt><dd><?= number_format($goods_price) ?>원</dd></div>
                <?php if ($coupon_price > 0) : ?><div class="cd-r red"><dt>쿠폰 할인</dt><dd>-<?= number_format($coupon_price) ?>원</dd></div><?php endif; ?>
                <div class="cd-r"><dt>결제 수단</dt><dd><?= $pay_name ?></dd></div>
                <?php if ($pay_dt != "") : ?><div class="cd-r"><dt>결제 일시</dt><dd><?= date("Y.m.d H:i", strtotime($pay_dt)) ?></dd></div><?php endif; ?>
                <div class="cd-r sum"><dt>결제 금액</dt><dd><?= number_format($total_price) ?>원</dd></div>
            </dl>
            <ul class="cd-help">
                <li>충전한 포인트를 쓰지 않았다면 충전 내역에서 결제를 취소할 수 있어요.</li>
            </ul>
            <div class="cd-btns">
                <a id="btnGoHistory" href="javascript:void(0);" class="cd-b line">충전 내역 보기</a>
                <a href="javascript:_replace('/mypage/point_promotion_buy');" class="cd-b fill">광고 구매하러 가기</a>
            </div>
        </div>
        <?php else : ?>
        <!-- 가상계좌 입금 대기 -->
        <div class="cdw wait">
            <div class="cd-top">
                <span class="cd-ic wait"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg></span>
                <h2>입금하면 충전이 끝나요</h2>
                <p class="cd-big"><b><?= number_format($total_price) ?></b>원</p>
                <p class="cd-sub"><?php if ($bank_due_txt != "") : ?><b><?= $bank_due_txt ?></b>까지 <?php endif; ?>아래 계좌로 입금해 주세요</p>
            </div>
            <dl class="cd-box acct">
                <div class="cd-r"><dt>은행</dt><dd><?= $o["o_bank_name"] ?? "" ?></dd></div>
                <div class="cd-r"><dt>계좌번호</dt><dd><span class="cd-num"><?= $o["o_bank_num"] ?? "" ?></span><button type="button" class="cd-copy" id="btnCopyBank"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/></svg><span>복사</span></button></dd></div>
            </dl>
            <dl class="cd-box">
                <div class="cd-r"><dt>주문번호</dt><dd><?= $o["o_num"] ?? "" ?></dd></div>
                <div class="cd-r"><dt>충전 포인트</dt><dd><?= number_format($charge_point) ?>P</dd></div>
                <div class="cd-r"><dt>상품 금액</dt><dd><?= number_format($goods_price) ?>원</dd></div>
                <?php if ($coupon_price > 0) : ?><div class="cd-r red"><dt>쿠폰 할인</dt><dd>-<?= number_format($coupon_price) ?>원</dd></div><?php endif; ?>
                <div class="cd-r"><dt>결제 수단</dt><dd><?= $pay_name ?></dd></div>
                <div class="cd-r sum"><dt>입금할 금액</dt><dd><?= number_format($total_price) ?>원</dd></div>
            </dl>
            <ul class="cd-help">
                <li>입금이 확인되면 포인트가 바로 들어와요.</li>
                <li>입금 기한이 지나면 계좌가 없어져요. 다시 충전해 주세요.</li>
                <li>금액이 다르면 입금이 되지 않아요.</li>
            </ul>
            <div class="cd-btns">
                <a id="btnGoHistory" href="javascript:void(0);" class="cd-b line">충전 내역 보기</a>
                <a href="javascript:_replace('/mypage/point_charge_step1');" class="cd-b fill">확인</a>
            </div>
        </div>
        <?php endif; ?>
    </div><!-- //page-content -->
</div>

<script>
    $("#btnGoHistory").click(function(){
        _replace("/mypage/point_charge_list");
    });
    // 계좌번호 복사
    $("#btnCopyBank").click(function(){
        var $b = $(this), num = $b.prev(".cd-num").text().replace(/-/g, "");
        if (navigator.clipboard) navigator.clipboard.writeText(num);
        $b.addClass("ok").find("span").text("복사됨");
        setTimeout(function(){ $b.removeClass("ok").find("span").text("복사"); }, 1500);
    });
</script>
