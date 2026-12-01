<?= getCachCss(RES_PATH . "/css/nv_withdraw.css") ?>
<?php
# 회원탈퇴 화면 데이터 (기업/개인별 사라지는 것, 재가입 가능일)
$wd_type = $wd_type ?? (string)$this->user->getUserType();
$wd_rows = [];
if ($wd_type == "COMP") {
    if (isset($wd_point)) $wd_rows[] = [t('보유 포인트'), number_format((int)$wd_point) . "P", t('모두 없어지고 환불되지 않아요'), true];
    if (isset($wd_coupon_cnt)) $wd_rows[] = [t('쿠폰'), number_format((int)$wd_coupon_cnt) . t('장'), t('모두 없어져요'), false];
    if (isset($wd_ad_cnt)) $wd_rows[] = [t('진행 중 광고'), number_format((int)$wd_ad_cnt) . t('건'), t('바로 끝나요'), true];
    if (isset($wd_recruit_cnt)) $wd_rows[] = [t('채용공고'), number_format((int)$wd_recruit_cnt) . t('건'), t('더 이상 보이지 않아요'), false];
} elseif ($wd_type == "MEM") {
    if (isset($wd_resume_cnt)) $wd_rows[] = [t('이력서'), number_format((int)$wd_resume_cnt) . t('개'), t('기업이 더 이상 볼 수 없어요'), true];
    if (isset($wd_apply_cnt)) $wd_rows[] = [t('지원한 공고'), number_format((int)$wd_apply_cnt) . t('건'), t('지원 기록이 없어져요'), false];
    if (isset($wd_fav_cnt)) $wd_rows[] = [t('관심 공고'), number_format((int)$wd_fav_cnt) . t('건'), t('모두 없어져요'), false];
}
$wd_rejoin_ts = strtotime("+" . WITHDRAW_BLOCK_DAYS . " days");
$wd_yoil = [t('일'), t('월'), t('화'), t('수'), t('목'), t('금'), t('토')];
$wd_rejoin = date("Y.m.d", $wd_rejoin_ts) . "(" . $wd_yoil[(int)date("w", $wd_rejoin_ts)] . ")";
$wd_reasons = ["이용이 불편해요 (오류·장애)", "포인트가 비싸요", "다른 사이트가 더 좋아요", "쓸 일이 없어요", "다른 회원의 비매너 때문에", "개인정보를 지우고 싶어요", "기타"];
?>
<div class="page nv-withdraw">
    <div class="top-bar">
        <a href="#" class="btn-back" onclick="return wdBack()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg><span class="sr-text"><?= t('이전으로') ?></span></a>
        <h1 class="title"><?= t('회원탈퇴') ?></h1>
        <span class="wd-step" id="wdStep">1 / 2</span>
    </div>
    <div class="wd-body">

    <section class="wd-st on" data-s="1">
        <h2><?= t('탈퇴하기 전에') ?><br><?= t('꼭 확인해 주세요') ?></h2>
        <p class="wd-lead"><?= t('탈퇴하면 아래 정보가 모두 지워지고 되돌릴 수 없어요.') ?></p>
        <?php if (count($wd_rows) > 0) : ?>
        <p class="wd-sec"><?= t('탈퇴하면 사라지는 것') ?></p>
        <ul class="wd-lose">
            <?php foreach ($wd_rows as $row) : ?>
            <li><span class="k"><?= $row[0] ?></span><b class="v<?= $row[3] ? " red" : "" ?>"><?= $row[1] ?></b><span class="d"><?= $row[2] ?></span></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <ul class="wd-note">
            <li><?= t('작성한 게시글은 지워지지 않고 남아요.') ?></li>
            <li><?= t('같은 정보로 다시 가입하는 건') ?> <b><?= WITHDRAW_BLOCK_DAYS ?><?= t('일 뒤') ?></b><?= t('부터 할 수 있어요.') ?></li>
        </ul>
        <p class="wd-sec"><?= t('탈퇴 대신 이런 방법도 있어요') ?></p>
        <div class="wd-alt">
            <a class="wd-alt-i" href="/setting/alarm"><span><b><?= t('알림만 끄기') ?></b><?= t('앱 알림·문자를 받지 않게 바꿔요') ?></span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></a>
            <?php if ($wd_type == "COMP") : ?>
            <a class="wd-alt-i" href="/compage/recruit_list"><span><b><?= t('채용공고 내리기') ?></b><?= t('공고를 비공개로 바꾸고 계정은 남겨요') ?></span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></a>
            <?php elseif ($wd_type == "MEM") : ?>
            <a class="wd-alt-i" href="/mypage/resume_list"><span><b><?= t('이력서 비공개로 바꾸기') ?></b><?= t('기업이 내 이력서를 찾지 못하게 해요') ?></span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></a>
            <?php endif; ?>
        </div>
        <label class="wd-ok"><input type="checkbox" id="wdOk"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></i><?= t('위 내용을 모두 확인했어요') ?></label>
        <div class="wd-btns">
            <button type="button" class="wd-b line js-wd-cancel"><?= t('탈퇴 안 할래요') ?></button>
            <button type="button" class="wd-b fill" id="wdNext" disabled><?= t('다음') ?></button>
        </div>
    </section>

    <section class="wd-st" data-s="2">
        <form id="frm" onsubmit="return false">
            <h2><?= t('나우잡을 떠나는 이유를') ?><br><?= t('알려 주세요') ?></h2>
            <p class="wd-lead"><?= t('더 나은 나우잡을 만드는 데 쓸게요.') ?></p>
            <div class="wd-rs">
                <?php foreach ($wd_reasons as $reason) : ?>
                <label class="wd-r"><input type="radio" name="fire_reason" value="<?= $reason ?>"><i></i><?= t($reason) ?></label>
                <?php endforeach; ?>
            </div>
            <div class="wd-ta">
                <textarea id="fire_reason_desc" name="fire_reason_desc" maxlength="500" placeholder="<?= t('불편했던 점이나 바라는 점을 적어 주세요 (선택)') ?>"></textarea>
                <span class="cnt"><b id="wdCnt">0</b> / 500</span>
            </div>
            <div class="wd-btns">
                <button type="button" class="wd-b line js-wd-cancel"><?= t('탈퇴 안 할래요') ?></button>
                <button type="button" class="wd-b red" id="wdGo" disabled><?= t('탈퇴하기') ?></button>
            </div>
        </form>
    </section>

    <section class="wd-st" data-s="3">
        <div class="wd-fin">
            <span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
            <h2><?= t('탈퇴가 끝났어요') ?></h2>
            <p><?= t('그동안 나우잡을 이용해 주셔서 고마워요.') ?></p>
            <div class="wd-re"><?= t('같은 정보로 다시 가입은') ?><br><b><?= $wd_rejoin ?></b><?= t('부터 할 수 있어요') ?></div>
        </div>
        <div class="wd-btns one"><a class="wd-b fill" href="/"><?= t('나우잡 처음으로') ?></a></div>
    </section>
    </div>

    <div class="wd-dim" id="wdDim">
        <div class="wd-mo">
            <h3><?= t('정말 탈퇴할까요?') ?></h3>
            <?php if ($wd_type == "COMP") : ?>
            <p><?= t('보유 포인트') ?><?php if (isset($wd_point)) : ?> <b><?= number_format((int)$wd_point) ?>P</b><?php endif; ?><?= t('와 진행 중 광고가 모두 사라지고 되돌릴 수 없어요.') ?></p>
            <?php elseif ($wd_type == "MEM") : ?>
            <p><?= t('이력서와 지원 기록이 모두 사라지고 되돌릴 수 없어요.') ?></p>
            <?php else : ?>
            <p><?= t('탈퇴하면 되돌릴 수 없어요.') ?></p>
            <?php endif; ?>
            <div class="wd-mo-b">
                <button type="button" class="wd-b line" id="wdNo"><?= t('취소') ?></button>
                <button type="button" class="wd-b red" id="wdYes"><?= t('탈퇴하기') ?></button>
            </div>
        </div>
    </div>
</div>

<script>
var wdStepNow = 1;
function wdBack(){
    if (wdStepNow == 2) wdGo(1);
    else if (wdStepNow == 3) location.replace("/");
    else history.back();
    return false;
}
function wdGo(n){
    wdStepNow = n;
    $(".nv-withdraw .wd-st").removeClass("on").filter("[data-s=" + n + "]").addClass("on");
    $("#wdStep").text(n == 3 ? "" : n + " / 2");
    $(".nv-withdraw").scrollTop(0);
    window.scrollTo(0, 0);
}
$(document).ready(function(){
    $("#wdOk").change(function(){ $("#wdNext").prop("disabled", !this.checked); });
    $("#wdNext").click(function(){ wdGo(2); });
    $("[name=fire_reason]").change(function(){ $("#wdGo").prop("disabled", false); });
    $("#fire_reason_desc").on("input", function(){ $("#wdCnt").text(this.value.length); });
    $(".js-wd-cancel").click(function(){
        if (document.referrer.indexOf(location.host) > -1) history.back();
        else location.href = "/";
    });
    $("#wdGo").click(function(){
        if ($("[name=fire_reason]:checked").length == 0) {
            commonAlert(t("탈퇴 사유를 선택해주세요."), function(){});
            return;
        }
        $("#wdDim").addClass("on");
    });
    $("#wdNo").click(function(){ $("#wdDim").removeClass("on"); });
    $("#wdYes").click(function(){
        $("#wdDim").removeClass("on");
        comAjax("/setting_proc/member_fire", $("#frm").serialize(), function(ret){
            if (ret.code == "00") {
                wdGo(3);
            } else {
                commonAlert(ret.msg, function(){});
            }
        });
    });
});
</script>
