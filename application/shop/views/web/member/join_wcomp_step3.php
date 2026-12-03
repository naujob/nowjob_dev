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
            <ol class="stp" style="--p:.5">
                <li class="fin"><span class="dot"><?= $jn_ck ?></span><span class="nm"><?= t('본인인증') ?></span></li>
                <li class="now"><span class="dot">2</span><span class="nm"><?= t('약관 동의') ?></span></li>
                <li><span class="dot">3</span><span class="nm"><?= t('가입 완료') ?></span></li>
            </ol>
            <h2><?= t('나우잡 이용약관에 동의해 주세요') ?></h2>

            <div class="jn-sec">
                <label class="all">
                    <input type="checkbox" name="AgreementAll" value="all" class="js-check-all hide-input">
                    <span class="ck"><?= $jn_ck ?></span>
                    <span class="t"><b><?= t('약관 전체 동의하기') ?></b><small><?= t('선택 항목을 포함해 모두 동의해요') ?></small></span>
                </label>
                <div class="list">
                    <div class="it">
                        <label class="lb"><input type="checkbox" id="agree6" name="agreement" aria-required="true" required value="6" class="hide-input"><span class="ck"><?= $jn_ck ?></span><span><em>[<?= t('필수') ?>]</em><?= t('불건전 이용자 신고 및 영구정지 동의') ?></span></label>
                        <button type="button" class="see" data-idx="6" data-title="<?= t('불건전 이용자 신고 및 영구정지 동의') ?>"><?= t('보기') ?></button>
                        <template id="terms6Temp"><div class="terms-wrap">
                            <p><strong>불건전, 부적절한 회원은 신고 및 영구정지 됩니다.</strong></p>
                            <p><strong>나우잡은 불법행위에 대해 수사기관에 적극 협조하고 있습니다</strong></p>
                            <p>불건전한 공고를 올리거나 타 대화 채널로 유도하는 경우 경고 없이 이용이 제한됩니다.<br><span class="txt-red">(이용제한 업종 : 유흥업소, 인터넷방송, 다단계, 구매대행 등)</span></p>
                            <br>
                            <p><strong>[공고 등록 제한 규정]</strong></p>
                            <p><strong>제 1 조 (목적)</strong></p>
                            <p>본 약관은 (주)나우디앤아이 유한책임회사(이하 “회사”)가 운영하는 “서비스”를 이용함에 있어 “회사”와 회원간의 이용 조건 및 제반 절차, 권리, 의무 및 책임사항, 기타 필요한 사항을 규정함을 목적으로 한다.</p>
                            <p><strong>제 2 조 (용어의 정의)</strong></p>
                            <p>이 약관에서 사용하는 용어의 정의는 아래와 같다.</p>
                            <p>①”사이트”라 함은 회사가 서비스를 “회원”에게 제공하기 위하여 컴퓨터 등 정보통신설비를 이용하여 설정한 가상의 영업장 또는 회사가 운영하는 웹사이트, 모바일웹, 앱 등의 서비스를 제공하는 모든 매체를 통칭하며, 통합된 하나의 회원 계정(아이디 및 비밀번호) 을 이용하여 서비스를 제공받을 수 있는 아래의 사이트를 말한다.</p>
                            <br>
                            <p><strong>[계정 이용 정지 규정]</strong></p>
                            <p><strong>제 1 조 (목적)</strong></p>
                            <p>본 약관은 (주)나우디앤아이 유한책임회사(이하 “회사”)가 운영하는 “서비스”를 이용함에 있어 “회사”와 회원간의 이용 조건 및 제반 절차, 권리, 의무 및 책임사항, 기타 필요한 사항을 규정함을 목적으로 한다.</p>
                            <p><strong>제 2 조 (용어의 정의)</strong></p>
                            <p>이 약관에서 사용하는 용어의 정의는 아래와 같다.</p>
                            <p>①”사이트”라 함은 회사가 서비스를 “회원”에게 제공하기 위하여 컴퓨터 등 정보통신설비를 이용하여 설정한 가상의 영업장 또는 회사가 운영하는 웹사이트, 모바일웹, 앱 등의 서비스를 제공하는 모든 매체를 통칭하며, 통합된 하나의 회원 계정(아이디 및 비밀번호) 을 이용하여 서비스를 제공받을 수 있는 아래의 사이트를 말한다.</p>
                        </div></template>
                    </div>
                    <div class="it">
                        <label class="lb"><input type="checkbox" id="agree1" name="agreement" aria-required="true" required value="1" class="hide-input"><span class="ck"><?= $jn_ck ?></span><span><em>[<?= t('필수') ?>]</em><?= t('서비스 이용약관') ?></span></label>
                        <button type="button" class="see" data-idx="1" data-title="<?= t('서비스 이용약관') ?>"><?= t('보기') ?></button>
                        <template id="terms1Temp"><div class="terms-wrap"><?= $policy1["policy2_pc"] ?? '' ?></div></template>
                    </div>
                    <div class="it">
                        <label class="lb"><input type="checkbox" id="agree2" name="agreement" aria-required="true" required value="2" class="hide-input"><span class="ck"><?= $jn_ck ?></span><span><em>[<?= t('필수') ?>]</em><?= t('개인정보 처리방침') ?></span></label>
                        <button type="button" class="see" data-idx="2" data-title="<?= t('개인정보 처리방침') ?>"><?= t('보기') ?></button>
                        <template id="terms2Temp"><div class="terms-wrap"><?= $policy2["privacy_pc"] ?? '' ?></div></template>
                    </div>
                    <div class="it">
                        <label class="lb"><input type="checkbox" id="agree3" name="agreement" aria-required="true" required value="3" class="hide-input"><span class="ck"><?= $jn_ck ?></span><span><em>[<?= t('필수') ?>]</em><?= t('위치기반서비스 이용약관') ?></span></label>
                        <button type="button" class="see" data-idx="3" data-title="<?= t('위치기반서비스 이용약관') ?>"><?= t('보기') ?></button>
                        <template id="terms3Temp"><div class="terms-wrap"><?= $policy3["location_pc"] ?? '' ?></div></template>
                    </div>
                    <div class="it">
                        <label class="lb"><input type="checkbox" id="agree4" name="agreement" value="4" class="hide-input"><span class="ck"><?= $jn_ck ?></span><span><em class="opt">[<?= t('선택') ?>]</em><?= t('개인정보 수집 및 이용 동의') ?></span></label>
                        <button type="button" class="see" data-idx="4" data-title="<?= t('개인정보 수집 및 이용 동의') ?>"><?= t('보기') ?></button>
                        <template id="terms4Temp"><div class="terms-wrap"><?= $policy4["privacy3_pc"] ?? '' ?></div></template>
                    </div>
                    <div class="it">
                        <label class="lb"><input type="checkbox" id="agree5" name="agreement" value="5" class="hide-input"><span class="ck"><?= $jn_ck ?></span><span><em class="opt">[<?= t('선택') ?>]</em><?= t('맞춤형 서비스·광고 수신 동의') ?><small><?= t('A.I 매칭 등 나에게 맞는 혜택 알림을 받아요') ?></small></span></label>
                        <button type="button" class="see" data-idx="5" data-title="<?= t('맞춤형 서비스·광고 수신 동의') ?>"><?= t('보기') ?></button>
                        <template id="terms5Temp"><div class="terms-wrap"><?= $policy5["adv_pc"] ?? '' ?></div></template>
                    </div>
                </div>
            </div>

            <div class="act">
                <button type="button" class="js-jn-quit"><?= t('취소') ?></button>
                <button type="button" class="go" id="btnNext" disabled><?= t('동의하고 가입하기') ?></button>
            </div>
        </div>

        <!-- 약관 보기 -->
        <div class="mdim" id="jnTerms" role="dialog" aria-modal="true" aria-labelledby="jnTermsT">
            <div class="modal">
                <div class="mh"><h3 id="jnTermsT"></h3><button type="button" id="jnTermsX" aria-label="<?= t('닫기') ?>">×</button></div>
                <div class="mb" id="jnTermsB"></div>
                <div class="mf"><button type="button" id="jnTermsOk"><?= t('동의하기') ?></button></div>
            </div>
        </div>

        <!-- 가입 그만두기 확인 -->
        <div class="mdim" id="jnQuit" role="dialog" aria-modal="true">
            <div class="cdlg">
                <p><?= t('가입을 그만두시겠어요?') ?></p>
                <small><?= t('지금 나가시면 처음부터 다시 해야 해요.') ?></small>
                <div class="bt"><button type="button" class="no" id="jnQuitNo"><?= t('계속 가입하기') ?></button><button type="button" class="yes" id="jnQuitYes"><?= t('그만두기') ?></button></div>
            </div>
        </div>

    </main><!-- //page-content -->
</div><!-- //page -->

<script>
// 약관 체크·보기·그만두기
(function() {
    var agreements = [].slice.call(document.querySelectorAll('input[name="agreement"]'));
    var allCheck = document.querySelector('.js-check-all');
    var btn = document.getElementById('btnNext');
    var dim = document.getElementById('jnTerms');
    var quit = document.getElementById('jnQuit');
    var curIdx = 0;

    function sync() {
        var all = agreements.every(function(i) { return i.checked; });
        var req = agreements.every(function(i) { return !i.required || i.checked; });
        allCheck.checked = all;
        allCheck.closest('.all').classList.toggle('on', all);
        btn.disabled = !req;
    }
    allCheck.addEventListener('change', function() {
        agreements.forEach(function(i) { i.checked = allCheck.checked; });
        sync();
    });
    agreements.forEach(function(i) { i.addEventListener('change', sync); });
    window.jnSyncAgree = sync;

    [].forEach.call(document.querySelectorAll('.nv-jn .see'), function(b) {
        b.addEventListener('click', function() {
            curIdx = b.getAttribute('data-idx');
            document.getElementById('jnTermsT').textContent = b.getAttribute('data-title');
            document.getElementById('jnTermsB').innerHTML = b.parentNode.querySelector('template').innerHTML;
            document.getElementById('jnTermsB').scrollTop = 0;
            dim.classList.add('on');
        });
    });
    document.getElementById('jnTermsX').addEventListener('click', function() { dim.classList.remove('on'); });
    document.getElementById('jnTermsOk').addEventListener('click', function() {
        if (curIdx) checkContent(curIdx);
        dim.classList.remove('on');
    });

    [].forEach.call(document.querySelectorAll('.js-jn-quit'), function(b) {
        b.addEventListener('click', function() { quit.classList.add('on'); });
    });
    document.getElementById('jnQuitNo').addEventListener('click', function() { quit.classList.remove('on'); });
    // 가입 취소: 히스토리를 교체해 이전 가입 단계로 되돌아가지 않도록 한다
    document.getElementById('jnQuitYes').addEventListener('click', function() { location.replace('/member/login'); });

    sync();
}());

$(document).ready(function(){
	$("#btnNext").click(function(){
		// 약관 동의값은 모바일과 같은 경로(/member_proc/join_comp_step5 → st_site_log 스텝5)로 저장한다.
		// 가입 완료(join_complete_proc PART)가 스텝5에서 약관을 읽으므로 이 경로여야 DB에 남는다.
		var agree1 = $("#agree1").is(":checked") ? 'Y' : 'N';
		var agree2 = $("#agree2").is(":checked") ? 'Y' : 'N';
		var agree3 = $("#agree3").is(":checked") ? 'Y' : 'N';
		var agree4 = $("#agree4").is(":checked") ? 'Y' : 'N';
		var agree5 = $("#agree5").is(":checked") ? 'Y' : 'N';

		if (!$("#agree6").is(":checked")) {
			commonAlert('불건전 이용자 신고 및 영구정지(필수)에 동의해주세요.', function(){ $("#agree6").focus(); });
			return;
		}
		if (agree1 != 'Y') {
			commonAlert('서비스 이용약관(필수)에 동의해주세요.', function(){ $("#agree1").focus(); });
			return;
		}
		if (agree2 != 'Y') {
			commonAlert('개인정보 처리방침(필수)에 동의해주세요.', function(){ $("#agree2").focus(); });
			return;
		}
		if (agree3 != 'Y') {
			commonAlert('위치 서비스 이용약관(필수)에 동의해주세요.', function(){ $("#agree3").focus(); });
			return;
		}

		var params = {
			agree1: agree1,
			agree2: agree2,
			agree3: agree3,
			agree4: agree4,
			agree5: agree5
		};

		comAjax("/member_proc/join_comp_step5", params, function(ret2){
			if(ret2.code=="00"){
				// 약관 저장 완료 후 회원가입 완료 처리 (PART)
				fPassClickFromStep3();
			}else{
				commonAlert(ret2.msg,function(){});
			}
		});
	});
});

function checkContent(arg) {
    $('#agree'+arg+'').prop('checked', true); // 약관 팝업 확인 시 체크
    if (typeof window.jnSyncAgree === 'function') window.jnSyncAgree();
}

// 회원가입 완료 처리 (PART)
// 기업회원은 QuickInfo 바텀시트가 없어(join_comp_finish로 이동) 계정 생성을 미룰 곳이 없다.
// 따라서 개인회원과 달리 여기서 그대로 계정을 생성한다.
function fPassClickFromStep3(){
    var params = {};
    params["ma_type"] = "COMP";
    params["proc_type"] = "PART";
    params["uuid"] = "";

    comAjax("/member_proc/join_complete_proc", params, function(ret){
        if(ret.code=="00"){
            // replace: 가입 단계 페이지를 히스토리에서 교체해 완료 후 뒤로가기로 이 페이지로 돌아오지 않게 한다
            location.replace("/member/join_comp_finish");
        }else{
            commonAlert(ret.msg, function(){});
            return;
        }
    });
}

// 브라우저 뒤로가기: 1차는 열린 약관 모달 닫기, 다시 누르면 가입을 취소하고 로그인 화면으로
// 그냥 두면 이전 가입 단계로 돌아가 흐름이 꼬인다.
(function() {
    history.pushState(null, '', location.href);
    window.addEventListener('popstate', function() {
        var openDim = document.querySelector('.nv-jn .mdim.on');
        var openPopupEl = document.querySelector('.layer-popup.in');
        if (openDim || openPopupEl) {
            if (openDim) openDim.classList.remove('on');
            if (openPopupEl && typeof closePopup === 'function') {
                closePopup(openPopupEl);
            }
            history.pushState(null, '', location.href); // 소비한 항목 복구
            return;
        }
        location.replace('/member/login');
    });
})();

</script>
