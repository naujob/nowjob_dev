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
                    <a href="/compage/recruit_write" class="go" onclick="return fGoRecruitWrite(this.href);"><?= t('채용공고 등록하기') ?></a>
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
    /**
     * 채용공고 등록하기 버튼 처리
     * 사업자등록번호가 없으면 사업자정보 인증 팝업을 먼저 띄우고,
     * 인증이 끝나면 채용공고 작성 페이지로 이동한다 (top_line.php의 fRecruitWriteStart와 같은 방식).
     * true를 반환하면 링크가 그대로 이동하고, false면 이동을 막는다.
     */
    function fGoRecruitWrite(url) {
        if (!window.NOWJOB_COMP_INFO || NOWJOB_COMP_INFO.hasCompCert) return true;
        // 기업회원이 아니면 인증 팝업 대상이 아니므로 기존 링크 동작 유지
        if (NOWJOB_COMP_INFO.userType !== 'COMP') return true;
        $('#dimcont').data('from-recruit-write', true);
        $('#dimwrap, #dimcont').show();
        return false;
    }

    if (getCookie("non_mem_last_resume") != '' && getCookie("non_mem_last_resume") != 'null') {
        var msg = '';
        //   msg = '<a href="' + getCookie("non_mem_last_resume") + '" class="btn-round btn-tertiary" style="width: 580px;">인재정보 계속보기</a><br />';
        $('#non_mem_last_cont').append(msg);
        $('#non_mem_last_cont').show();
        setCookie('non_mem_last_resume', '', 1);
    }
</script>
