<?= getCachCss(RES_PATH . "/css/nv_head.css") ?>
<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<div class="page page-mypage-view nv-point nv-head nv-head-tabs">
    <div class="top-bar">
        <a href="#" class="btn-back"><span class="sr-text"><?= t('이전으로') ?></span></a>
        <h1 class="title"><?= t('포인트 충전 · 광고 구매 / 관리') ?></h1>
    </div><!-- //top-bar -->

    <div class="page-content">
        <?php $tab_on = "tab1"; ?>
        <?php include_once(get_base_url() . '/application/shop/views/mobile/mypage/top_line.php'); ?>
        <?php
        $mm_point = (int)($mem_info["mm_point"] ?? 0);
        $is_join_today = substr((string)($mem_info["reg_dt"] ?? ""), 0, 10) == date('Y-m-d');
        $event_codes = $event_codes ?? [];
        ?>
        <div role="tabpanel" class="tab-panel">
            <div class="np-pn point-charge step1">
                <div class="np-mine"><div><span><?= t('보유 포인트') ?></span><b><?= number_format($mm_point) ?>P</b></div></div>
                <div class="np-h">
                    <h2><?= t('포인트 충전') ?></h2>
                    <?php if ($is_join_today) : ?><p class="np-today"><?= t('회원가입 이벤트 - 오늘 하루동안 30% 추가 할인') ?></p><?php endif; ?>
                </div>
                <form action="/">
                    <div class="np-pk">
                        <?php foreach ($point_list as $row) : ?>
                            <?php
                            $pk_point = (int)$row["cd_val2"];
                            $pk_price = (int)$row["cd_val"];
                            $pk_off = ($pk_point > 0 && $pk_point != $pk_price) ? round((($pk_point - $pk_price) / $pk_point) * 100) : 0;
                            ?>
                            <label class="np-opt">
                                <input type="radio" name="point" data-point_key="<?= ($row["cd_key"]) ?>" data-pt="<?= $pk_point ?>" value="<?= ($row["cd_val"]) ?>">
                                <span class="np-card">
                                    <span class="np-top">
                                        <?php if ($pk_off > 0) : ?><span class="np-pill"><?= $pk_off ?><?= t('%할인') ?></span><?php elseif (in_array($row["cd_key"], $event_codes, true)) : ?><span class="np-pill g"><?= t('이벤트') ?></span><?php else : ?><span></span><?php endif; ?>
                                        <span class="np-ck"></span>
                                    </span>
                                    <span class="np-pt"><?= number_format($pk_point) ?><small>P</small></span>
                                    <span class="np-bot">
                                        <?php if ($pk_off > 0) : ?><del><?= number_format($pk_point) ?><?= t('원') ?></del><?php endif; ?>
                                        <b><?= number_format($pk_price) ?><?= t('원') ?></b>
                                    </span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </form>
                <div class="np-notes">
                    <details><summary><?= t('취소/환불 규정') ?></summary><div class="np-bd">· <?= t('판매상품 내 서비스 제공기간 : 1년') ?><br>· <?= t('서비스 이용기간 및 정책에 대한 내용은 이용약관을 참고하여 주시기 바랍니다.') ?></div></details>
                    <details><summary><?= t('판매자 정보') ?></summary><div class="np-bd"><?= t('(주)나우디앤아이는 통신판매중개자이며, 통신판매의 당사자가 아닙니다. 전자상거래 등에서의 소비자보호에 관한 법률 등 관련 법령 및 (주)나우디앤아이의 약관에 따라 상품, 상품정보, 거래에 관한 책임은 개별 판매자에게 귀속하고, (주)나우디앤아이는 원칙적으로 회원간 거래에 대하여 책임을 지지 않습니다. 다만, (주)나우디앤아이가 직접 판매하는 상품에 대한 책임은 (주)나우디앤아이에게 있습니다.') ?><br><?= t('연락처') ?> : 032-833-0018</div></details>
                </div>
            </div>
        </div>
        <!-- 아래 고정 버튼 -->
        <div class="np-bar">
            <p class="np-meta" id="npMeta"></p>
            <button id="btnNext" type="button" class="np-go"><?= t('충전하기') ?></button>
        </div>
    </div><!-- //page-content -->
</div>

<script>
    // 고른 포인트에 맞춰 아래 버튼 문구 바꾸기
    window.addEventListener('DOMContentLoaded', function() {
        var myPoint = <?= $mm_point ?>;
        $("[name=point]").change(function() {
            var pt = parseInt($(this).attr("data-pt"), 10) || 0, pay = parseInt($(this).val(), 10) || 0;
            var meta = '<span><b>' + pt.format() + 'P</b> ' + t('충전') + '</span>';
            meta += pt > pay ? '<span class="r">-' + (pt - pay).format() + t('원') + ' ' + t('할인') + '</span>' : '<span>' + t('충전 후') + ' ' + (myPoint + pt).format() + 'P</span>';
            $("#npMeta").html(meta);
            $("#btnNext").text(pay.format() + t('원') + ' ' + t('결제하기'));
        });
    });
</script>

 <script>
     window.addEventListener('DOMContentLoaded', function() {
         var os_type = "<?= $os_type ?>";
         $("#btnNext").click(function() {
             if ($("[name=point]").is(":checked") == false) {
                 commonAlert(t("결제하실 포인트를 선택해주세요."), function() {});
                 return;
             }

             var params = {};
             params["point_key"] = $("[name=point]:checked").attr("data-point_key");
             params["point_price"] = $("[name=point]:checked").val();
             comAjax("/mypage_proc/point_charge_step1", params, function(ret) {
                 if (ret.code == "00") {
                     showAjaxLoading();
                     if (os_type == "ios") {
                         //window.webkit.messageHandlers.inAppRequest.postMessage("NOWJOB_PC_" + params["point_price"]);
                         _replace("/mypage/point_charge_step2");
                     } else {
                         _replace("/mypage/point_charge_step2");
                     }
                 } else {
                     hideAjaxLoading();
                     commonAlert(ret.msg, function() {});
                 }
             });
         });
     });

     function returnPurchase(code, msg) {
         hideAjaxLoading();
         if (code == "90") {
             commonAlert("결제진행시 오류가 발생하였습니다. 관리자에 문의 부탁드립니다.[오류메시지:" + msg + "]", function() {});
         } else if (code == "10") {
             commonAlert(t("결제를진행을 취소 하였습니다. 다시 진행해주세요."), function() {
                 location.reload();
             });
         } else if (code == "00") {
             var params = {};
             params["pay_method"] = "IOS";
             params["o_pg_name"] = "IOS";
             params["coupon_idx"] = "";
             params["point_key"] = $("[name=point]:checked").attr("data-point_key");
             comAjax("/order_proc/order_insert_proc", params, function(ret) {
                 if (ret.code == "00") {
                     _replace("/order_proc/order_online_proc/" + ret.data.o_num);
                     return;
                 } else {
                     commonAlert(ret.msg, function() {});
                 }
             });
         }
     }
 </script>