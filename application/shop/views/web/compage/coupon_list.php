<?= getCachCss(RES_PATH . "/css/nv_coupon.css") ?>
<?php
// 쿠폰 상태 나누기
$cp_now = date("Y-m-d H:i:s");
$cp_today = strtotime(date("Y-m-d"));
$cp_gbn = $gbn ?? ($_GET["gbn"] ?? "");
$cp_rows = [];
$cp_ok_cnt = 0;
foreach ((is_array($coupon_list ?? null) ? $coupon_list : []) as $row) {
    $edate = (string)($row["cl_use_edate"] ?? "");
    $used = ($row["cl_use_yn"] ?? "") == "Y";
    $expired = !$used && $edate != "" && $edate < $cp_now;
    $price = $row["cl_price"] ?? 0;
    $limit = (int)($row["cl_limit_price"] ?? 0);
    $days = $edate != "" ? (int)floor((strtotime(substr($edate, 0, 10)) - $cp_today) / 86400) : -1;
    $cp_rows[] = [
        "idx" => $row["cl_idx"] ?? "",
        "name" => $row["cp_name"] ?? "",
        "price" => $price,
        "price_txt" => is_numeric($price) ? number_format((float)$price) : $price,
        "dan" => $row["cl_dan"] ?? "",
        "sdate" => str_replace("-", ".", substr((string)($row["cl_use_sdate"] ?? ""), 0, 10)),
        "edate" => str_replace("-", ".", substr($edate, 0, 10)),
        "limit" => $limit,
        "days" => $days,
        "state" => $used ? "used" : ($expired ? "exp" : "ok"),
    ];
    if (!$used && !$expired) $cp_ok_cnt++;
}
$cp_off_cnt = count($cp_rows) - $cp_ok_cnt;
?>
<div id="content" class="page page-mypage">
    <main class="page-content">
        <div class="container">
            <?php $tab_on = "tab6";?>
            <?php $tab_on2 = "menu1";?>
            <?php include_once (get_base_url() . '/application/shop/views/web/compage/top_line.php'); ?>
            <div class="tab-panel on">
                <div class="nv-coupon">
                    <div class="cp-h"><h3><?= t('쿠폰관리') ?></h3></div>
                    <div class="cp-tabs">
                        <button type="button" data-k="ok"<?= $cp_gbn != "Y" ? ' class="on"' : '' ?>><?= t('사용 가능') ?><b><?= $cp_ok_cnt ?></b></button>
                        <button type="button" data-k="off"<?= $cp_gbn == "Y" ? ' class="on"' : '' ?>><?= t('사용 · 만료') ?><b><?= $cp_off_cnt ?></b></button>
                    </div>
                    <ul class="cp-list">
                        <?php foreach ($cp_rows as $cp) : ?>
                        <?php $cp_off = $cp["state"] != "ok"; ?>
                        <li class="cp<?= $cp_off ? ' off' : '' ?>"<?= ($cp_off xor $cp_gbn == "Y") ? ' hidden' : '' ?>>
                            <div class="cp-main">
                                <div class="cp-head">
                                    <p class="cp-nm"><?= htmlspecialchars($cp["name"]) ?></p>
                                    <?php if ($cp["state"] == "exp") : ?>
                                    <span class="cp-dd gray"><?= $cp["edate"] ?> <?= t('만료') ?></span>
                                    <?php elseif (!$cp_off && $cp["days"] >= 0) : ?>
                                    <span class="cp-dd<?= $cp["days"] <= 7 ? ' hot' : '' ?>"><?= $cp["days"] == 0 ? 'D-DAY' : 'D-' . $cp["days"] ?></span>
                                    <?php endif; ?>
                                </div>
                                <p class="cp-amt"><b><?= $cp["price_txt"] ?></b><?= $cp["dan"] == "won" ? t("원") : "%" ?> <?= t('할인') ?></p>
                                <p class="cp-meta"><?= $cp["sdate"] ?> ~ <?= $cp["edate"] ?><i></i><?= $cp["limit"] > 0 ? number_format($cp["limit"]) . t('원 이상 충전 시') : t('금액 제한 없음') ?></p>
                            </div>
                            <?php if ($cp["state"] == "ok") : ?>
                            <button type="button" class="cp-stub" onclick="fGoPointPay('<?= $cp["price"] ?>','<?= $cp["dan"] ?>','<?= $cp["idx"] ?>');"><b><?= t('사용하기') ?></b><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></button>
                            <?php else : ?>
                            <div class="cp-stub"><b><?= $cp["state"] == "used" ? t('사용완료') : t('기간만료') ?></b></div>
                            <?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="cp-empty"<?= ($cp_gbn == "Y" ? $cp_off_cnt : $cp_ok_cnt) > 0 ? ' hidden' : '' ?>><?= t('쿠폰이 없어요.') ?></p>
                    <ul class="cp-help">
                        <li><?= t('쿠폰은 포인트 충전할 때 결제 금액에서 할인돼요.') ?></li>
                        <li><?= t('[사용하기]를 누르면 쿠폰이 적용된 충전 결제 화면으로 이동해요.') ?></li>
                        <li><?= t('사용기간이 지난 쿠폰은 쓸 수 없어요.') ?></li>
                    </ul>
                </div>
            </div>
        </div>
    </main><!-- //page-content -->
</div><!-- //page -->

<script>
// 쿠폰 탭 전환
(function(){
  var tabs = document.querySelectorAll('.nv-coupon .cp-tabs button'), cards = document.querySelectorAll('.nv-coupon .cp'), em = document.querySelector('.nv-coupon .cp-empty');
  [].forEach.call(tabs, function(b){
    b.onclick = function(){
      var k = b.getAttribute('data-k'), n = 0;
      [].forEach.call(tabs, function(x){ x.classList.toggle('on', x === b); });
      [].forEach.call(cards, function(c){ var v = (k === 'off') === c.classList.contains('off'); c.hidden = !v; if (v) n++; });
      em.hidden = n > 0;
    };
  });
})();

function fGoPointPay(cl_price,cl_dan, cl_idx){
  var params = {};
  if(cl_dan=='won'){
    if(cl_price < 0 || cl_price > 999999999){
      commonAlert(t('금액이 맞지 않습니다.'), function() {});
      return;
    }
    if(cl_price < 2000){
      params["point_key"] = "P001";
      params["point_price"] = "1000";
    }else if(cl_price < 5000){
      params["point_key"] = "P002";
      params["point_price"] = "2000";
    }else if(cl_price < 10000){
      params["point_key"] = "P003";
      params["point_price"] = "5000";
    }else if(cl_price < 50000){
      params["point_key"] = "P004";
      params["point_price"] = "10000";
    }else if(cl_price < 100000){
      params["point_key"] = "P005";
      params["point_price"] = "50000";
    }else{
      params["point_key"] = "P006";
      params["point_price"] = "100000";
    }
    comAjax("/mypage_proc/point_charge_step1",params,function(ret){
        if(ret.code=="00"){
            location.href="/compage/point_charge_step2/"+cl_idx
        }else{
          commonAlert(ret.msg,function(){});
        }
    });
  }else{
    location.href="/compage/point_charge_step2/"+cl_idx;
  }

}
</script>
