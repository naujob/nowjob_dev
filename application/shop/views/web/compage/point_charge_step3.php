<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<div id="content" class="page page-mypage">
    <main class="page-content">
        <div class="container">
            <?php $tab_on = "tab1"; ?>
            <?php $tab_on2 = "menu1"; ?>
            <?php $pt_mem = is_array($mem_info ?? null) ? $mem_info : []; ?>
            <?php include_once(get_base_url() . '/application/shop/views/web/compage/top_line.php'); ?>
            <?php
            // 주문 결과 값 정리 (가상계좌 미입금이면 입금 대기)
            if (is_array($mem_info ?? null) && $mem_info) $pt_mem = $mem_info;
            $cd_o = is_array($order_info ?? null) ? $order_info : [];
            $cd_p = is_array($point_info ?? null) ? $point_info : [];
            $cd_method = (string)($cd_o["o_paymethod"] ?? "");
            $cd_wait = $cd_method == "VBANK" && ($cd_o["o_status"] ?? "") != "결제완료";
            $cd_pt = (int)($cd_p["cd_val2"] ?? 0);
            $cd_goods = (int)($cd_o["o_goods_price"] ?? ($cd_p["cd_val"] ?? 0));
            $cd_total = (int)($cd_o["o_total_price"] ?? $cd_goods);
            $cd_coupon = max(0, $cd_goods - $cd_total);
            $cd_names = ["CARD" => t('신용카드'), "BANK" => t('계좌이체'), "VBANK" => t('가상계좌'), "HPP" => t('휴대폰'), "COUPON" => t('쿠폰결제')];
            $cd_method_txt = $cd_names[$cd_method] ?? $cd_method;
            if ($cd_method == "CARD" && trim((string)($cd_o["o_card_name"] ?? "")) != "") $cd_method_txt .= " (" . trim($cd_o["o_card_name"]) . ")";
            $cd_pay_dt = (string)($cd_o["o_pay_dt"] ?? "");
            if ($cd_pay_dt == "") $cd_pay_dt = (string)($cd_o["reg_dt"] ?? "");
            $cd_pay_dt = $cd_pay_dt != "" ? date("Y.m.d H:i", strtotime($cd_pay_dt)) : "";
            $cd_week = [t('일'), t('월'), t('화'), t('수'), t('목'), t('금'), t('토')];
            $cd_due_ts = !empty($cd_o["o_bank_res_dt"]) ? strtotime($cd_o["o_bank_res_dt"]) : false;
            $cd_due = $cd_due_ts ? date("Y.m.d", $cd_due_ts) . "(" . $cd_week[(int)date("w", $cd_due_ts)] . ") " . date("H:i", $cd_due_ts) : "";
            $cd_has_my = isset($pt_mem["mm_point"]) && $pt_mem["mm_point"] !== "";
            ?>
            <div class="tab-panel on">
                <div class="nv-point">
                    <div class="cdw<?= $cd_wait ? " is-wait" : "" ?>">
                        <?php if ($cd_wait) : ?>
                            <div class="cd-top">
                                <span class="cd-ic wait"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg></span>
                                <h2><?= t('입금하면 충전이 끝나요') ?></h2>
                                <p class="cd-big"><b><?= number_format($cd_total) ?></b><?= t('원') ?></p>
                                <?php if ($cd_due != "") : ?>
                                    <p class="cd-sub"><b><?= $cd_due ?></b><?= t('까지 아래 계좌로 입금해 주세요') ?></p>
                                <?php endif; ?>
                            </div>
                            <dl class="cd-box acct">
                                <div class="cd-r"><dt><?= t('은행') ?></dt><dd><?= $cd_o["o_bank_name"] ?? "" ?></dd></div>
                                <div class="cd-r"><dt><?= t('계좌번호') ?></dt><dd><span class="cd-num"><?= $cd_o["o_bank_num"] ?? "" ?></span><button type="button" class="cd-copy"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/></svg><span><?= t('복사') ?></span></button></dd></div>
                            </dl>
                        <?php else : ?>
                            <div class="cd-top">
                                <span class="cd-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
                                <h2><?= t('포인트 충전이 완료됐어요') ?></h2>
                                <p class="cd-big"><b>+<?= number_format($cd_pt) ?></b>P</p>
                                <?php if ($cd_has_my) : ?>
                                    <p class="cd-sub"><?= t('지금 보유 포인트') ?> <b><?= number_format((int)$pt_mem["mm_point"]) ?>P</b></p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <dl class="cd-box">
                            <div class="cd-r"><dt><?= t('주문번호') ?></dt><dd><?= $cd_o["o_num"] ?? "" ?></dd></div>
                            <div class="cd-r"><dt><?= t('충전 포인트') ?></dt><dd><?= number_format($cd_pt) ?>P</dd></div>
                            <div class="cd-r"><dt><?= t('상품 금액') ?></dt><dd><?= number_format($cd_goods) ?><?= t('원') ?></dd></div>
                            <?php if ($cd_coupon > 0) : ?>
                                <div class="cd-r red"><dt><?= t('쿠폰 할인') ?></dt><dd>-<?= number_format($cd_coupon) ?><?= t('원') ?></dd></div>
                            <?php endif; ?>
                            <div class="cd-r"><dt><?= t('결제 수단') ?></dt><dd><?= $cd_method_txt ?></dd></div>
                            <?php if (!$cd_wait && $cd_pay_dt != "") : ?>
                                <div class="cd-r"><dt><?= t('결제 일시') ?></dt><dd><?= $cd_pay_dt ?></dd></div>
                            <?php endif; ?>
                            <div class="cd-r sum"><dt><?= $cd_wait ? t('입금할 금액') : t('결제 금액') ?></dt><dd><?= number_format($cd_total) ?><?= t('원') ?></dd></div>
                        </dl>
                        <ul class="cd-help">
                            <?php if ($cd_wait) : ?>
                                <li><?= t('입금이 확인되면 포인트가 바로 들어와요.') ?></li>
                                <li><?= t('입금 기한이 지나면 계좌가 없어져요. 다시 충전해 주세요.') ?></li>
                                <li><?= t('금액이 다르면 입금이 되지 않아요.') ?></li>
                            <?php else : ?>
                                <li><?= t('충전한 포인트를 쓰지 않았다면 환불 기간 안에 충전 내역에서 환불할 수 있어요.') ?></li>
                            <?php endif; ?>
                        </ul>
                        <div class="cd-btns">
                            <a href="/compage/point_charge_list" class="cd-b line"><?= t('충전 내역 보기') ?></a>
                            <?php if ($cd_wait) : ?>
                                <a href="/" class="cd-b fill"><?= t('확인') ?></a>
                            <?php else : ?>
                                <a href="/compage/point_promotion_buy" class="cd-b fill"><?= t('광고 구매하러 가기') ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main><!-- //page-content -->
</div><!-- //page -->

<script>
// 가상계좌 번호 복사
$(document).on("click", ".nv-point .cd-copy", function() {
    var $b = $(this), num = $b.siblings(".cd-num").text().replace(/[^0-9]/g, "");
    if (navigator.clipboard) navigator.clipboard.writeText(num);
    $b.addClass("ok").find("span").text(t("복사됨"));
    setTimeout(function() { $b.removeClass("ok").find("span").text(t("복사")); }, 1500);
});
</script>
