<script>
    // 기업회원 가입 완료 시 완료 페이지에 머물지 않고 바로 메인으로 이동한다 (replace: 뒤로가기로 이 페이지가 남지 않게)
    location.replace("/");
</script>
<?php
$jn_ck = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
?>
<?= getCachCss(RES_PATH . "/css/nv_join.css") ?>
<div id="content" class="page nv-jn">
    <main class="page-content">
        <div class="jn-card">
            <div class="jh">
                <p class="jn-kind"><?= t('기업회원 가입') ?></p>
            </div>
            <ol class="stp" style="--p:1">
                <li class="fin"><span class="dot"><?= $jn_ck ?></span><span class="nm"><?= t('본인인증') ?></span></li>
                <li class="fin"><span class="dot"><?= $jn_ck ?></span><span class="nm"><?= t('약관 동의') ?></span></li>
                <li class="now"><span class="dot">3</span><span class="nm"><?= t('가입 완료') ?></span></li>
            </ol>
            <div class="done">
                <span class="big"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
                <h2><?= t('가입을 축하드려요!') ?></h2>
                <p class="lead"><?= t('나우잡의 채용정보와 다양한 혜택을 지금 바로 이용할 수 있어요.') ?></p>
                <div class="next">
                    <b><?= t('이제 이렇게 시작해 보세요') ?></b>
                    <ol>
                        <li><i>1</i><?= t('사업자 인증하기') ?></li>
                        <li><i>2</i><?= t('채용공고 등록하기') ?></li>
                        <li><i>3</i><?= t('인재에게 제안 보내기') ?></li>
                    </ol>
                </div>
            </div>
            <div class="form-action-wrap" id="non_mem_last_cont" style="display:none;"></div>
            <?php if ($this->user->getUserType() == 'COMP') { ?>
                <div class="act">
                    <a href="/"><?= t('메인으로 가기') ?></a>
                    <a href="/compage/recruit_write" class="go"><?= t('채용공고 등록하기') ?></a>
                </div>
            <?php } else { ?>
                <div class="act solo">
                    <a href="/" class="go"><?= t('메인으로 가기') ?></a>
                </div>
            <?php } ?>
        </div>
    </main><!-- //page-content -->
</div><!-- //page -->
<script>
    if (getCookie("non_mem_last_resume") != '' && getCookie("non_mem_last_resume") != 'null') {
        var msg = '';
        //   msg = '<a href="' + getCookie("non_mem_last_resume") + '" class="btn-round btn-tertiary" style="width: 580px;">인재정보 계속보기</a><br />';
        $('#non_mem_last_cont').append(msg);
        $('#non_mem_last_cont').show();
        setCookie('non_mem_last_resume', '', 1);
    }
</script>
