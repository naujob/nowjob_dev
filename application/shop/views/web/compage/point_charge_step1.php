<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<div id="content" class="page page-mypage">
    <main class="page-content">
        <div class="container">
            <?php $tab_on = "tab1"; ?>
            <?php $tab_on2 = "menu1"; ?>
            <?php $pt_mem = is_array($mem_info ?? null) ? $mem_info : []; ?>
            <?php include_once(get_base_url() . '/application/shop/views/web/compage/top_line.php'); ?>
            <?php
            // 내 포인트·가입 당일 여부
            if (is_array($mem_info ?? null) && $mem_info) $pt_mem = $mem_info;
            $pt_my = (int)($pt_mem["mm_point"] ?? 0);
            $pt_today = substr((string)($pt_mem["reg_dt"] ?? ""), 0, 10) == date("Y-m-d");
            ?>

            <div class="tab-panel on">
                <div class="nv-point point-charge step1">
                    <div class="pa-h">
                        <h3><?= t('포인트 충전') ?></h3>
                        <?php if ($pt_today) : ?>
                            <p class="pt-today"><?= t('회원가입 이벤트 - 오늘 하루동안 30% 추가 할인을 해드려요') ?></p>
                        <?php endif; ?>
                    </div>
                    <form action="/">
                        <div class="pc2-grid">
                            <div class="pc2-list">
                                <?php foreach ((is_array($point_list ?? null) ? $point_list : []) as $row) : ?>
                                    <?php
                                    $pt_val = (int)($row["cd_val2"] ?? 0);
                                    $pt_pay = (int)($row["cd_val"] ?? 0);
                                    $pt_off = ($pt_val > 0 && $pt_val != $pt_pay) ? round((($pt_val - $pt_pay) / $pt_val) * 100) : 0;
                                    ?>
                                    <label class="pc2-item">
                                        <input type="radio" name="point" data-point_key="<?= ($row["cd_key"] ?? "") ?>" data-pt="<?= $pt_val ?>" value="<?= ($row["cd_val"] ?? "") ?>">
                                        <span class="pc2-top">
                                            <?php if ($pt_off > 0) : ?>
                                                <span class="pc2-off"><?= $pt_off ?>% <?= t('할인') ?></span>
                                            <?php else : ?>
                                                <span></span>
                                            <?php endif; ?>
                                            <span class="pc2-chk"></span>
                                        </span>
                                        <span class="pc2-pt"><?= number_format($pt_val) ?><small>P</small></span>
                                        <span class="pc2-bot">
                                            <?php if ($pt_off > 0) : ?>
                                                <del><?= number_format($pt_val) ?><?= t('원') ?></del>
                                            <?php endif; ?>
                                            <span class="pc2-pay"><?= number_format($pt_pay) ?><?= t('원') ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <aside class="pc2-sum">
                                <h4><?= t('결제 정보') ?></h4>
                                <dl>
                                    <div><dt><?= t('충전 포인트') ?></dt><dd id="sPt">-</dd></div>
                                    <div><dt><?= t('상품 금액') ?></dt><dd id="sOrg">-</dd></div>
                                    <div class="disc"><dt><?= t('할인 금액') ?></dt><dd id="sDisc">-</dd></div>
                                    <div class="tot"><dt><?= t('결제 금액') ?></dt><dd id="sPay">-</dd></div>
                                </dl>
                                <p class="pc2-after"><span><?= t('충전 후 내 포인트') ?></span><b id="sAfter" data-my="<?= $pt_my ?>">-</b></p>
                                <button id="btnNext" type="button" class="pc2-btn" disabled><?= t('충전할 포인트를 고르세요') ?></button>
                            </aside>
                        </div>
                    </form>
                    <div class="pc2-note">
                        <details>
                            <summary><?= t('취소/환불 규정') ?></summary>
                            <div class="bd">
                                <p>· <?= t('판매상품 내 서비스 제공기간') ?> : <?= t('1년') ?></p>
                                <p>· <?= t('서비스 이용기간 및 정책에 대한 내용은 이용약관을 참고하여 주시기 바랍니다.') ?></p>
                            </div>
                        </details>
                        <details>
                            <summary><?= t('판매자 정보') ?></summary>
                            <div class="bd">
                                <p><?= t('(주)나우디앤아이는 통신판매중개자이며, 통신판매의 당사자가 아닙니다.전자상거래 등에서의 소비자보호에 관한 법률 등 관련 법령 및 (주)나우디앤아이의 약관에 따라 상품, 상품정보, 거래에 관한 책임은 개별 판매자에게 귀속하고,') ?>
                                    <?= t('(주)나우디앤아이는 원칙적으로 회원간 거래에 대하여 책임을 지지 않습니다. 다만, (주)나우디앤아이가 직접 판매하는 상품에 대한 책임은 (주)나우디앤아이에게 있습니다.') ?></p>
                                <p><?= t('연락처') ?> : 032-833-0018</p>
                            </div>
                        </details>
                    </div>
                </div>
            </div>
        </div>
    </main><!-- //page-content -->
</div><!-- //page -->


<script>
    $(document).ready(function() {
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
                    location.href = "/compage/point_charge_step2"
                } else {
                    commonAlert(ret.msg, function() {});
                }
            });
        });

        // 고른 상품을 오른쪽 결제 정보에 표시
        function ptNum(n) { return Number(n || 0).toLocaleString('ko-KR'); }
        $("[name=point]").on("change", function() {
            var pt = parseInt($(this).attr("data-pt"), 10) || 0;
            var pay = parseInt($(this).val(), 10) || 0;
            var my = parseInt($("#sAfter").attr("data-my"), 10) || 0;
            $("#sPt").text(ptNum(pt) + "P");
            $("#sOrg").text(ptNum(pt) + t("원"));
            $("#sDisc").text(pt - pay > 0 ? "-" + ptNum(pt - pay) + t("원") : "0" + t("원"));
            $("#sPay").text(ptNum(pay) + t("원"));
            $("#sAfter").text(ptNum(my + pt) + "P");
            $("#btnNext").prop("disabled", false).text(ptNum(pay) + t("원 결제하기"));
        });
    });
</script>
