<?= getCachCss(RES_PATH . "/css/nv_head.css") ?>
<?= getCachCss(RES_PATH . "/css/nv_point.css") ?>
<div class="page page-mypage-view nv-point nv-head nv-head-tabs">
    <div class="top-bar">
        <a href="#" class="btn-back"><span class="sr-text"><?= t('이전으로') ?></span></a>
        <h1 class="title"><?= t('포인트 충전 · 광고 구매 / 관리') ?></h1>
    </div><!-- //top-bar -->

    <div class="page-content">
        <?php $tab_on = "tab4"; ?>
        <?php include_once(get_base_url() . '/application/shop/views/mobile/compage/top_line.php'); ?>
        <?php
        $promotion_list = is_array($promotion_list ?? null) ? $promotion_list : [];
        $mm_point = (int)($mem_info["mm_point"] ?? 0);
        $promo_table = getPromotionPlanTable(); // 기간별 가격표 (PC/관리자와 같은 표)
        $np_desc = [
            "C001" => t('채용정보 상단 추천공고란에 노출됩니다'),
            "C002" => t('채용정보 채용공고를 4시간마다 채용정보 리스트 상위에 노출 시킵니다.'),
            "C003" => t('채용정보 채용공고를 8시간마다 채용정보 리스트 상위에 노출 시킵니다.'),
            "C004" => t('홈화면 지금뜨는 업체란에 노출시킵니다.'),
        ];
        $np_tags = [];
        $np_first = null;
        ?>
        <div class="tab-panel">
            <div class="np-pn purchage-promo">
                <div class="np-h"><h2><?= t('광고구매') ?></h2><span class="np-have"><?= t('보유') ?> <b><?= number_format($mm_point) ?>P</b></span></div>
                <div class="np-adp">
                    <?php foreach ($promotion_list as $i => $row) : ?>
                        <?php
                        // 가장 짧은 기간의 가격을 "N일부터"로 표시 (표에 없는 상품은 기존 코드표 값)
                        $promo_min_duration = isset($promo_table[$row["cd_key"]]) ? key($promo_table[$row["cd_key"]]) : "";
                        $promo_min_point = $promo_min_duration !== "" ? $promo_table[$row["cd_key"]][$promo_min_duration]["point"] : $row["cd_val3"];
                        ?>
                        <?php if ($np_first === null) $np_first = ["code" => $row["cd_key"], "point" => $promo_min_point, "name" => t($row["cd_val"])]; ?>
                        <label class="np-opt">
                            <input type="radio" name="np_ad" value="<?= $row["cd_key"] ?>" data-point="<?= $promo_min_point ?>" data-name="<?= t($row["cd_val"]) ?>"<?= $np_first["code"] == $row["cd_key"] ? ' checked' : '' ?>>
                            <span class="np-card">
                                <span class="np-top"><?php if (isset($np_tags[$row["cd_key"]])) : ?><span class="np-pill <?= $np_tags[$row["cd_key"]][1] ?>"><?= $np_tags[$row["cd_key"]][0] ?></span><?php else : ?><span></span><?php endif; ?><span class="np-ck"></span></span>
                                <?php // 광고 상품명: 화면에 보이는 이름만 번역 (구매에 쓰는 값은 cd_key 라 영향 없음) ?>
                                <p class="nm"><?= t($row["cd_val"]) ?></p>
                                <p class="ds"><?= $np_desc[$row["cd_key"]] ?? "" ?></p>
                                <span class="np-bot"><span><?php if ($promo_min_duration !== "") : ?><?= $promo_min_duration ?><?= t('일') ?> <?= t('부터') ?><?php else : ?><?= t('차감포인트') ?><?php endif; ?></span><b><?= number_format((int)$promo_min_point) ?>P</b></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="np-help">· <?= t('메인배너 광고건은 나우잡 고객센터 032-833-0018 에 문의바랍니다') ?></p>
            </div>
        </div>
        <!-- 아래 고정 버튼 -->
        <div class="np-bar">
            <p class="np-meta" id="npMeta"></p>
            <a href="javascript:void(0);" data-code="<?= $np_first["code"] ?? "" ?>" data-point="<?= $np_first["point"] ?? 0 ?>" class="btnBuy np-go"><?= t('광고 설정하기') ?></a>
        </div>
    </div><!-- //page-content -->
</div>
<input type="hidden" name="mm_point" value="<?= $mem_info["mm_point"] ?>" />

<script>
    window.addEventListener('DOMContentLoaded', function() {
        $(".btnBuy").click(function() {
            var code = $(this).attr("data-code");
            var PRE_RC = <?= (int) ($pre_rc_idx ?? 0) ?>;
            var point = $(this).attr("data-point");
            var mm_point = $("[name=mm_point]").val();

            if (parseInt(point) > parseInt(mm_point)) {
                commonAlert(t("보유하신 포인트가 부족합니다.") + " " + t("보유포인트") + " : " + mm_point.format(), function() {});
                return;
            }

            //_replace("/compage/point_promotion_payment/" + code);
            location.href = "/compage/point_promotion_payment/" + code + (PRE_RC > 0 ? "?rc_idx=" + PRE_RC : "");
        });
    });
</script>

<script>
// 고른 광고 상품을 아래 구매 버튼에 연결
window.addEventListener('DOMContentLoaded', function() {
    var myPoint = parseInt($("[name=mm_point]").val(), 10) || 0;
    function npPick() {
        var $r = $("[name=np_ad]:checked");
        if ($r.length == 0) return;
        var pt = parseInt($r.attr("data-point"), 10) || 0;
        $(".btnBuy").attr("data-code", $r.val()).attr("data-point", pt);
        $("#npMeta").html('<span>' + $r.attr("data-name") + '</span>' + (pt > myPoint ? '<span class="r">' + t('포인트가 부족해요') + '</span>' : '<b>' + pt.format() + 'P~</b>'));
    }
    $("[name=np_ad]").change(npPick);
    npPick();
});
</script>
