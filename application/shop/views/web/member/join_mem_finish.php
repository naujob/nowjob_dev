<?php
// 가입 대기 상태 여부 (SNS 가입: 계정이 아직 생성되지 않음 → '적용하기'에서 생성)
$join_pending = (isset($join_pending) && $join_pending === "Y") ? "Y" : "N";

// Kakao Maps SDK 키 로드 (지오코딩 사용)
$kakao_key = $this->setting_model->getSettingInfo(["st_group" => "카카오", "st_key" => "인증키"]);

$jn_ck = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
$jn_arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
$jn_back = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>';
$jn_lock = '<span class="lk"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7.5a4 4 0 0 1 8 0V11"/></svg></span>';

// 간편 정보 미리 선택값 (가입 때 확보한 값은 잠그고, 없으면 내국인/남성 기본·출생연도는 직접 선택)
$qi_prefill = (isset($quickinfo_prefill) && is_array($quickinfo_prefill)) ? $quickinfo_prefill : [];
$qi_nation_locked = !empty($qi_prefill["nation"]);
$qi_gender_locked = !empty($qi_prefill["gender"]);
$qi_birth_locked = !empty($qi_prefill["birth_year"]);
$qi_nation = $qi_nation_locked ? $qi_prefill["nation"] : "domestic";
$qi_gender = $qi_gender_locked ? $qi_prefill["gender"] : "male";
$qi_birth_year = $qi_birth_locked ? (string)$qi_prefill["birth_year"] : "";
$qi_source_map = ["KAKAO" => "카카오", "NAVER" => "네이버", "APPLE" => "애플", "GOOGLE" => "구글", "WECHAT" => "위챗", "WEB" => "본인인증"];
$qi_source_key = isset($join_type) ? (string)$join_type : "";
$qi_source_name = isset($qi_source_map[$qi_source_key]) ? t($qi_source_map[$qi_source_key]) : t("회원");
$qi_any_locked = ($qi_nation_locked || $qi_gender_locked || $qi_birth_locked);

// 출생연도 다이얼: 올해-90년 ~ 올해-21년 (만 20세 이하는 간편 입력 대상 제외)
$qi_birth_now = (int)date("Y");
$qi_birth_seed = $qi_birth_now - 30;

// 업종(희망업무): 코드테이블 값만 쓰고, 시안 순서대로 앞에 둔다 (매장관리·디자인 제외)
$qi_work_exclude = ["매장관리", "디자인"];
$qi_work_order = ["생산", "사무직", "운전배달", "물류", "식당", "서비스", "상담", "건설", "기타"];
$qi_work_label = ["운전배달" => "운전직"];
$qi_work_all = (isset($ru_wrok_list) && is_array($ru_wrok_list)) ? $ru_wrok_list : [];
$qi_work_vals = [];
foreach ($qi_work_all as $work_row) {
    $work_val = isset($work_row["cd_val"]) ? trim($work_row["cd_val"]) : "";
    if ($work_val != "" && !in_array($work_val, $qi_work_exclude, true) && !in_array($work_val, $qi_work_vals, true)) {
        $qi_work_vals[] = $work_val;
    }
}
usort($qi_work_vals, function ($a, $b) use ($qi_work_order) {
    $ia = array_search($a, $qi_work_order, true);
    $ib = array_search($b, $qi_work_order, true);
    return ($ia === false ? 99 : $ia) <=> ($ib === false ? 99 : $ib);
});
?>
<?= getCachCss(RES_PATH . "/css/nv_join.css") ?>
<script type="text/javascript" src="//dapi.kakao.com/v2/maps/sdk.js?appkey=<?= $kakao_key["인증키"] ?? '' ?>&libraries=services"></script>

<div id="content" class="page nv-jn">
    <main class="page-content">
        <div class="jn-card">
            <?php if ($join_pending === 'Y'): ?>
            <div id="jnQuickStep">
                <div class="jh">
                    <p class="jn-kind"><?= t('개인회원 가입') ?></p>
                </div>
                <ol class="stp" style="--p:.667">
                    <li class="fin"><span class="dot"><?= $jn_ck ?></span><span class="nm"><?= t('본인인증') ?></span></li>
                    <li class="fin"><span class="dot"><?= $jn_ck ?></span><span class="nm"><?= t('약관 동의') ?></span></li>
                    <li class="now"><span class="dot">3</span><span class="nm"><?= t('간편 정보') ?></span></li>
                    <li><span class="dot">4</span><span class="nm"><?= t('가입 완료') ?></span></li>
                </ol>
                <h2><?= t('거의 다 왔어요!') ?></h2>
                <p class="lead"><?= t('5초만 더 입력하면 나에게 딱 맞는 공고를 찾아드려요.') ?></p>

                <div class="qp" data-quickinfo-sheet="true">
                    <div class="qv on" id="qMain">
                        <div class="qh">
                            <h3><?= t('5초 간편 정보 입력') ?></h3>
                            <p><?= t('입력한 정보로 나에게 맞는 공고를 찾아드려요.') ?></p>
                        </div>
                        <?php if ($qi_any_locked): ?>
                            <p class="qsrc<?= $qi_source_key === 'KAKAO' ? ' kk' : '' ?>">
                                <?php if ($qi_source_key === 'KAKAO'): ?><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#191919" d="M12 4C7 4 3 7.1 3 11c0 2.5 1.7 4.7 4.2 6l-1 3.6c-.1.3.3.6.6.4l4.2-2.8c.3 0 .7.1 1 .1 5 0 9-3.1 9-7S17 4 12 4z"/></svg><?php else: ?><?= $jn_ck ?><?php endif; ?>
                                <?= $qi_source_name ?> <?= t('정보로 자동 입력했어요') ?>
                            </p>
                        <?php endif; ?>
                        <div class="qb">
                            <div class="qf">
                                <p class="ql lr"><?= t('근무 지역') ?><button type="button" class="gpsb" id="btnQuickInfoGps"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="7.5"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg><?= t('현재 위치로 찾기') ?></button></p>
                                <button type="button" class="sel quickinfo-region-field"><span class="quickinfo-region-text ph"><?= t('일하고 싶은 동네를 골라 주세요') ?></span><i class="me quickinfo-region-me" hidden><?= t('내 위치') ?></i><?= $jn_arrow ?></button>
                            </div>
                            <div class="qrow">
                                <div class="qf">
                                    <p class="ql"><?= t('국적') ?><?= $qi_nation_locked ? $jn_lock : '' ?></p>
                                    <div class="seg2">
                                        <label><input type="radio" name="quickinfo_nation" value="domestic" class="hide-input"<?= $qi_nation === 'domestic' ? ' checked' : '' ?><?= $qi_nation_locked ? ' disabled' : '' ?>><span><?= t('내국인') ?></span></label>
                                        <label><input type="radio" name="quickinfo_nation" value="foreign" class="hide-input"<?= $qi_nation === 'foreign' ? ' checked' : '' ?><?= $qi_nation_locked ? ' disabled' : '' ?>><span><?= t('외국인') ?></span></label>
                                    </div>
                                </div>
                                <div class="qf">
                                    <p class="ql"><?= t('성별') ?><?= $qi_gender_locked ? $jn_lock : '' ?></p>
                                    <div class="seg2">
                                        <label><input type="radio" name="quickinfo_gender" value="male" class="hide-input"<?= $qi_gender === 'male' ? ' checked' : '' ?><?= $qi_gender_locked ? ' disabled' : '' ?>><span><?= t('남성') ?></span></label>
                                        <label><input type="radio" name="quickinfo_gender" value="female" class="hide-input"<?= $qi_gender === 'female' ? ' checked' : '' ?><?= $qi_gender_locked ? ' disabled' : '' ?>><span><?= t('여성') ?></span></label>
                                    </div>
                                </div>
                            </div>
                            <div class="qf">
                                <p class="ql"><?= t('출생연도') ?><?= $qi_birth_locked ? $jn_lock : '' ?></p>
                                <input type="hidden" name="quickinfo_birth_year" id="quickinfoBirthYear" value="<?= htmlspecialchars($qi_birth_year, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="button" id="btnQuickInfoBirthYear" class="sel quickinfo-birth-trigger<?= $qi_birth_year != '' ? ' has-value on' : '' ?>"<?= $qi_birth_locked ? ' disabled' : '' ?>><span class="date-display<?= $qi_birth_year != '' ? '' : ' ph' ?>"><?= $qi_birth_year != '' ? htmlspecialchars($qi_birth_year, ENT_QUOTES, 'UTF-8') . t('년생') : t('태어난 해를 골라 주세요') ?></span><?= $qi_birth_locked ? '' : $jn_arrow ?></button>
                            </div>
                            <div class="qf">
                                <p class="ql"><?= t('관심 업종') ?> <small><?= t('최대 2개') ?></small></p>
                                <div class="chips">
                                    <?php foreach ($qi_work_vals as $work_val): ?>
                                        <label class="chip2"><input type="checkbox" name="quickinfo_work[]" data-select-limit="2" value="<?= htmlspecialchars($work_val, ENT_QUOTES, 'UTF-8') ?>" class="hide-input"><span><?= htmlspecialchars(t($qi_work_label[$work_val] ?? $work_val), ENT_QUOTES, 'UTF-8') ?></span></label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="qv" id="qYrV">
                        <div class="qsub"><button type="button" class="qback js-q-back" aria-label="<?= t('뒤로') ?>"><?= $jn_back ?></button><h3><?= t('출생연도') ?></h3></div>
                        <div class="dial">
                            <div class="dial-box">
                                <ul class="dial-ul" id="birthYearWheel">
                                    <?php for ($qi_by = $qi_birth_now - 90; $qi_by <= $qi_birth_now - 21; $qi_by++): ?>
                                        <li data-val="<?= $qi_by ?>"><?= $qi_by ?></li>
                                    <?php endfor; ?>
                                </ul>
                                <span class="dial-u"><?= t('년생') ?></span>
                            </div>
                        </div>
                        <div class="yok"><button type="button" class="go" id="btnBirthYearConfirm"><?= t('선택하기') ?></button></div>
                    </div>
                </div>
                <div class="act" id="jnQuickAct">
                    <button type="button" id="btnQuickInfoReset"><?= t('초기화') ?></button>
                    <button type="button" class="go" id="btnQuickInfoApply"><?= t('적용하기') ?></button>
                </div>
            </div>
            <?php endif; ?>
            <!-- 가입 완료 (가입 대기 상태는 적용하기 성공 후 표시) -->
            <div id="jnDoneStep"<?= $join_pending === 'Y' ? ' hidden' : '' ?>>
                <div class="jh">
                    <p class="jn-kind"><?= t('개인회원 가입') ?></p>
                </div>
                <ol class="stp" style="--p:1">
                    <li class="fin"><span class="dot"><?= $jn_ck ?></span><span class="nm"><?= t('본인인증') ?></span></li>
                    <li class="fin"><span class="dot"><?= $jn_ck ?></span><span class="nm"><?= t('약관 동의') ?></span></li>
                    <li class="fin"><span class="dot"><?= $jn_ck ?></span><span class="nm"><?= t('간편 정보') ?></span></li>
                    <li class="now"><span class="dot">4</span><span class="nm"><?= t('가입 완료') ?></span></li>
                </ol>
                <div class="done">
                    <span class="big"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
                    <h2><?= t('가입을 축하드려요!') ?></h2>
                    <p class="lead"><?= t('나우잡의 채용정보와 다양한 혜택을 지금 바로 이용할 수 있어요.') ?></p>
                    <div class="next">
                        <b><?= t('이제 이렇게 시작해 보세요') ?></b>
                        <ol>
                            <li><i>1</i><?= t('이력서 등록하기') ?></li>
                            <li><i>2</i><?= t('내 주변 일자리 보기') ?></li>
                            <li><i>3</i><?= t('기업 제안 확인하기') ?></li>
                        </ol>
                    </div>
                </div>
                <div class="act">
                    <a href="/recruit/job_list"><?= t('메인으로 가기') ?></a>
                    <a href="/mypage/resume_write" class="go"><?= t('이력서 등록하기') ?></a>
                </div>
            </div>
            <div class="form-action-wrap" id="non_mem_last_cont" style="display:none;"></div>
        </div>
    </main><!-- //page-content -->
</div><!-- //page -->
<div id="auto-resume-loading-web" class="auto-resume-loading-web" aria-hidden="true">
    <div class="loading-card" role="status" aria-live="polite">
        <p class="loading-title"><?= t('맞춤형 공고 나우잡이 찾아드립니다.') ?></p>
        <p class="loading-desc"><?= t('딱 맞는 공고만 선별중입니다. 잠시만 기다려주세요.') ?></p>
        <div class="loading-spinner" aria-hidden="true"></div>
    </div>
</div>

<!-- 주소 팝업 최대 선택 개수 미리 설정 (addr_popup 로드 전) -->
<script>
    window.__addrPopupMaxCount = 1;

    // 가입 완료 페이지의 지역 선택은 이 페이지를 떠나면 남기지 않는다.
    // addr_popup은 '적용하기' 때 sessionStorage에 저장하고 다음 방문의 로드 직후 복원하므로,
    // 진입 시점과 이탈 시점 양쪽에서 키를 지워 이전 선택이 되살아나지 않게 한다.
    (function() {
        var pageType = window.__addrPopupPageType || 'default';
        var keys = ['selectedRegions_' + pageType, 'searchAreaStr_' + pageType, 'addrName_' + pageType];

        function clearAddrPopupStorage() {
            try {
                for (var i = 0; i < keys.length; i++) {
                    sessionStorage.removeItem(keys[i]);
                }
            } catch (e) {}
        }

        // 진입 시 정리: addr_popup의 복원(ready 후 100ms)보다 먼저 실행된다
        clearAddrPopupStorage();

        // 이탈 시 정리 (beforeunload보다 신뢰도가 높은 pagehide를 쓴다)
        window.addEventListener('pagehide', clearAddrPopupStorage);

        // bfcache 복귀: 스크립트가 다시 돌지 않으므로 화면에 남은 선택 표시를 직접 비운다
        window.addEventListener('pageshow', function(e) {
            if (!e.persisted) return;
            clearAddrPopupStorage();

            var chips = document.querySelectorAll('.div2 .selbtn');
            for (var i = 0; i < chips.length; i++) {
                chips[i].parentNode.removeChild(chips[i]);
            }
            var selected = document.querySelectorAll('li.addr_on');
            for (var j = 0; j < selected.length; j++) {
                selected[j].classList.remove('addr_on');
            }
            var cnt = document.querySelector('.addr_sel_cnt');
            if (cnt) cnt.textContent = '0';
        });
    })();
</script>

<div class="nv-jn-pop">
    <?php include_once(get_base_url() . '/application/shop/views/mobile/_layout/addr_popup2025_new.php'); ?>
</div>

<script>
    if (getCookie("non_mem_last_cont") != '' && getCookie("non_mem_last_cont") != 'null') {
        var msg = '';
        // msg = '<a href="' + getCookie("non_mem_last_cont") + '" class="btn-round btn-tertiary" style="width: 564px;">채용공고 계속보기</a><br />';
        $('#non_mem_last_cont').append(msg);
        $('#non_mem_last_cont').show();
        setCookie('non_mem_last_cont', '', 1);
    }
</script>

<script>
    // 간편 정보 화면 전환·출생연도 다이얼
    var JN_TXT = {
        regionPh: <?= json_encode(t('일하고 싶은 동네를 골라 주세요'), JSON_UNESCAPED_UNICODE) ?>,
        locating: <?= json_encode(t('위치 확인 중...'), JSON_UNESCAPED_UNICODE) ?>,
        birthPh: <?= json_encode(t('태어난 해를 골라 주세요'), JSON_UNESCAPED_UNICODE) ?>,
        yearUnit: <?= json_encode(t('년생'), JSON_UNESCAPED_UNICODE) ?>,
        gpsFail: <?= json_encode(t('현재 위치를 찾지 못했어요. 근무 지역을 직접 골라 주세요.'), JSON_UNESCAPED_UNICODE) ?>
    };
    (function() {
        function qv(id) {
            var p = document.querySelector('.nv-jn .qp');
            if (p) p.style.height = (id !== 'qMain') ? p.offsetHeight + 'px' : '';
            [].forEach.call(document.querySelectorAll('.nv-jn .qv'), function(v) {
                v.classList.toggle('on', v.id === id);
            });
            var act = document.getElementById('jnQuickAct');
            if (act) act.classList.toggle('off', id !== 'qMain');
        }
        window.jnQuickView = qv;

        // 주소 팝업 '적용하기' 뒤 돌아올 때 호출된다 (addr_popup의 __returnToQuickInfo)
        window.openQuickInfoPanel = function() {
            document.body.style.overflow = '';
            document.body.classList.remove('panel-open');
            qv('qMain');
        };

        [].forEach.call(document.querySelectorAll('.js-q-back'), function(b) {
            b.addEventListener('click', function() { qv('qMain'); });
        });

        var dl = document.getElementById('birthYearWheel');
        var hidden = document.getElementById('quickinfoBirthYear');
        var trig = document.getElementById('btnQuickInfoBirthYear');
        if (!dl || !hidden || !trig) return;
        var IH = 44, timer = null;

        function paint() {
            var n = dl.children.length;
            var i = Math.max(0, Math.min(n - 1, Math.round(dl.scrollTop / IH)));
            [].forEach.call(dl.children, function(li, k) { li.classList.toggle('on', k === i); });
            return dl.children[i];
        }
        function goTo(val) {
            var li = dl.querySelector('li[data-val="' + val + '"]') || dl.children[0];
            dl.scrollTop = [].indexOf.call(dl.children, li) * IH;
            paint();
        }
        dl.addEventListener('scroll', function() {
            paint();
            clearTimeout(timer);
            timer = setTimeout(paint, 40);
        });
        dl.addEventListener('click', function(e) {
            var li = e.target.closest('li');
            if (li) dl.scrollTo({ top: [].indexOf.call(dl.children, li) * IH, behavior: 'smooth' });
        });
        // 마우스 휠은 한 칸(44px)씩만 움직인다
        dl.addEventListener('wheel', function(e) {
            e.preventDefault();
            dl.scrollTop = Math.round(dl.scrollTop / IH) * IH + (e.deltaY > 0 ? IH : -IH);
        }, { passive: false });

        trig.addEventListener('click', function() {
            if (trig.disabled) return;
            qv('qYrV');
            goTo(hidden.value || '<?= $qi_birth_seed ?>');
        });
        document.getElementById('btnBirthYearConfirm').addEventListener('click', function() {
            var li = paint();
            if (li) {
                hidden.value = li.getAttribute('data-val');
                trig.classList.add('has-value', 'on');
                var txt = trig.querySelector('.date-display');
                txt.textContent = hidden.value + JN_TXT.yearUnit;
                txt.classList.remove('ph');
            }
            qv('qMain');
        });
    })();
</script>

<?= getCashJs("/resource/shop/common/js/location-geo.js") ?>
<script>
    (function() {
        // 위치 권한 동의 시 자동 이력서 작성 흐름 (웹)
        var LOCATION_PERMISSION_KEY = "nowjob_location_permission_status";
        var isLogin = <?= $this->user->isLogin() ? 'true' : 'false' ?>;
        var isMem = <?= ($this->user->isLogin() && $this->user->getUserType() === 'MEM') ? 'true' : 'false' ?>;
        // 컨트롤러가 넘긴 값을 쓴다. 가입 대기 상태는 비로그인이라 getJoinType()이 비기 때문.
        var JOIN_TYPE = "<?= isset($join_type) ? $join_type : '' ?>";
        // 가입 대기 상태: 계정이 아직 없고 '적용하기' 시점에 생성한다
        var JOIN_PENDING = ("<?= $join_pending ?>" === "Y");
        // join_complete_proc에 넘길 SNS 식별값
        var JOIN_KEY = "<?= isset($join_key) ? $join_key : '' ?>";
        var JOIN_UUID = "<?= isset($uuid) ? $uuid : '' ?>";
        // QuickInfo 상태 플래그
        window.__quickInfoExpectLocation = false; // 위치 확인 플로우 진행 중 여부 (true면 위치 확인 UI를 기대)
        window.__quickInfoApplyFlow = false; // QuickInfo '적용하기'로 제출하는 흐름인지 여부
        window.__quickInfoSelections = null; // 사용자가 선택한 QuickInfo 값 캐시 (nation/gender/age)
        window.__quickInfoManualAddrMode = false; // 주소 팝업이 QuickInfo 수동 선택 모드로 열렸는지 여부
        window.__quickInfoManualAddr = null; // 수동 선택된 주소 payload 캐시 (있으면 GPS 결과보다 우선)
        window.__returnToQuickInfo = false; // 주소 팝업 적용 후 QuickInfo 패널을 다시 열지 여부
        window.__disableChangeAreaClose = false; // QuickInfo에서 연 changeArea를 X/배경/ESC로 닫지 않도록 제어


        // 가입 대기(SNS) 상태는 비로그인이므로 로그인 가드를 우회한다
        if (!JOIN_PENDING && (!isLogin || !isMem)) {
            return;
        }

        function getStoredPermissionStatus() {
            // 로컬스토리지에 저장된 위치 권한 상태 조회
            try {
                return localStorage.getItem(LOCATION_PERMISSION_KEY);
            } catch (e) {
                return null;
            }
        }

        function showAutoResumeLoading() {
            var el = document.getElementById("auto-resume-loading-web");
            if (!el) return;
            el.style.display = "flex";
            el.setAttribute("aria-hidden", "false");
        }

        function hideAutoResumeLoading() {
            var el = document.getElementById("auto-resume-loading-web");
            if (!el) return;
            el.style.display = "none";
            el.setAttribute("aria-hidden", "true");
        }

        // 주소 선택 팝업을 열고 필요한 필터/상태를 세팅
        function openManualAddressPopup() {
            // 주소 직접 입력 팝업 열기
            window.__hideAllRegionsInAddrPopup = true;
            if (typeof window.applyAddrPopupAllRegionFilter === 'function') {
                window.applyAddrPopupAllRegionFilter();
            }
            var panel = document.getElementById("changeArea");
            if (!panel) return;
            if (typeof window.openPanel === 'function') {
                window.openPanel(panel);
            } else {
                $("#changeArea").addClass("on");
                panel.hidden = false;
                document.body.style.overflow = 'hidden';
            }
        }

        // 근무 지역 칸 문구 갱신 (안내 문구면 흐린 글씨, 현재 위치로 채웠으면 '내 위치' 표시)
        function setQuickInfoRegionText(text, isGps) {
            var el = document.querySelector('.quickinfo-region-text');
            if (!el) return;
            el.textContent = text;
            var empty = (text === JN_TXT.regionPh || text === JN_TXT.locating);
            el.classList.toggle('ph', empty);
            var field = el.closest('.quickinfo-region-field');
            if (field) field.classList.toggle('on', !empty);
            var me = document.querySelector('.quickinfo-region-me');
            if (me) me.hidden = !(isGps === true && !empty);
        }

        // QuickInfo에서 선택된 값(국적/성별/출생연도/업종)을 수집
        function getQuickInfoSelections() {
            var nationVal = $('input[name="quickinfo_nation"]:checked').val() || "";
            var genderVal = $('input[name="quickinfo_gender"]:checked').val() || "";
            // 출생연도는 연도 휠이 채우는 hidden 값(YYYY)을 읽는다
            var birthYearVal = $('input[name="quickinfo_birth_year"]').val() || "";

            // 업종은 다중 선택(최대 2개)이므로 배열로 수집
            var workVals = [];
            $('input[name="quickinfo_work[]"]:checked').each(function() {
                workVals.push($(this).val());
            });

            var nationText = "";
            if (nationVal === "foreign") {
                nationText = "외국인";
            } else if (nationVal === "domestic") {
                nationText = "내국인";
            }

            var genderText = "";
            if (genderVal === "male") {
                genderText = "남";
            } else if (genderVal === "female") {
                genderText = "여";
            }

            return {
                nation: nationText,
                gender: genderText,
                birth_year: birthYearVal,
                work: workVals
            };
        }

        // 선택된 QuickInfo 값을 서버 전송 payload에 병합
        function applyQuickInfoToPayload(payload, selections) {
            var sel = selections || window.__quickInfoSelections || getQuickInfoSelections();
            if (!sel) return payload;

            if (sel.nation) {
                payload.ru_nationality = sel.nation;
            }
            if (sel.gender) {
                payload.quickinfo_gender = sel.gender;
            }
            if (sel.birth_year) {
                payload.quickinfo_birth_year = sel.birth_year;
            }
            // 선택한 업종을 이력서 희망업무(ru_work)로 전달. 없으면 서버 기본값이 적용된다
            if (sel.work && sel.work.length > 0) {
                payload.ru_work = sel.work;
            }
            return payload;
        }

        // 주소 + QuickInfo 값을 합쳐 서버로 제출
        function submitQuickInfoWithAddress(addrPayload, selections) {
            var payload = applyQuickInfoToPayload(Object.assign({}, addrPayload), selections);
            submitQuickInfoToServer(payload);
        }

        // SNS 임시 키 정리 (가입 완료 후에만 호출한다)
        function clearJoinSnsKeys() {
            try {
                localStorage.removeItem("join_sns_type");
                localStorage.removeItem("join_sns_key");
                sessionStorage.removeItem("join_sns_type");
                sessionStorage.removeItem("join_sns_key");
                document.cookie = "join_sns_type=; path=/; max-age=0";
                document.cookie = "join_sns_key=; path=/; max-age=0";
            } catch (e) {}
        }

        // QuickInfo 최종 제출
        // 가입 대기(SNS) 상태면 계정 생성 -> 자동이력서 순으로 2단계 처리한다.
        // mypage_proc는 로그인 세션을 요구하므로 계정 생성이 반드시 선행되어야 한다.
        function submitQuickInfoToServer(payload) {
            if (window.__quickInfoSubmitting) return;
            window.__quickInfoSubmitting = true; // QuickInfo 중복 제출 방지 플래그
            showAutoResumeLoading();

            if (JOIN_PENDING) {
                var joinParams = {
                    ma_type: "MEM",
                    proc_type: "PART",
                    uuid: JOIN_UUID,
                    join_type: JOIN_TYPE,
                    join_key: JOIN_KEY
                };
                comAjax("/member_proc/join_complete_proc", joinParams, function(ret) {
                    if (ret && ret.code === "00") {
                        // 계정 생성 + 로그인 세션 확보 완료
                        clearJoinSnsKeys();
                        JOIN_PENDING = false;
                        doResumeAutofill(payload);
                        return;
                    }
                    window.__quickInfoSubmitting = false;
                    hideAutoResumeLoading();
                    // 가입 임시 데이터가 만료된 경우(code 10)는 재시도해도 소용없으므로 처음부터 다시
                    if (ret && ret.code === "10") {
                        commonAlert(t("가입 정보가 만료되었습니다. 다시 진행해주세요."), function() {
                            location.replace("/member/login");
                        });
                        return;
                    }
                    commonAlert((ret && ret.msg) ? ret.msg : t("회원가입 처리에 실패했습니다."), function() {});
                });
                return;
            }

            doResumeAutofill(payload);
        }

        // 자동이력서 생성 (로그인 세션이 있는 상태에서만 호출된다)
        function doResumeAutofill(payload) {
            var params = Object.assign({}, payload || {}); // 서버 전송 파라미터 기본값: ru_name/ru_addr, ad_addr/ad_jibun/ad_doro/ad_zipcode/ad_detail, ad_gps_x/ad_gps_y 등 주소 정보
            params.ru_name = params.ru_name || params.ru_name_seed_addr || "";
            params.ru_addr = params.ru_addr || params.ad_addr || params.ru_name_seed_addr || "";
            params.ad_type = "resume"; // st_address 테이블에 이력서 주소로 저장

            // 희망업무는 서버가 $_POST["ru_work"]를 배열로 받으므로 배열로 보정
            if (params.ru_work && !Array.isArray(params.ru_work)) params.ru_work = [params.ru_work];

            if (params.ad_addr && !Array.isArray(params.ad_addr)) params.ad_addr = [params.ad_addr];
            if (params.ad_jibun && !Array.isArray(params.ad_jibun)) params.ad_jibun = [params.ad_jibun];
            if (params.ad_doro && !Array.isArray(params.ad_doro)) params.ad_doro = [params.ad_doro];
            if (params.ad_zipcode && !Array.isArray(params.ad_zipcode)) params.ad_zipcode = [params.ad_zipcode];
            if (params.ad_detail && !Array.isArray(params.ad_detail)) params.ad_detail = [params.ad_detail];
            if (params.ad_gps_x && !Array.isArray(params.ad_gps_x)) params.ad_gps_x = [params.ad_gps_x];
            if (params.ad_gps_y && !Array.isArray(params.ad_gps_y)) params.ad_gps_y = [params.ad_gps_y];
            if (params.ad_bcode && !Array.isArray(params.ad_bcode)) params.ad_bcode = [params.ad_bcode];


            comAjax("/mypage_proc/resume_autofill_quick", params, function(ret) {
                window.__quickInfoSubmitting = false;
                hideAutoResumeLoading();
                if (ret && ret.code === "00") {
                    showJoinDone();
                } else {
                    commonAlert((ret && ret.msg) ? ret.msg : t("자동이력서 생성에 실패했습니다."), function() {});
                }
            });
        }

        // 가입 완료 화면 표시 (4단계)
        function showJoinDone() {
            var quick = document.getElementById('jnQuickStep');
            var done = document.getElementById('jnDoneStep');
            if (!done) {
                location.replace("/recruit/job_list");
                return;
            }
            window.__jnJoinDone = true;
            window.__quickInfoSubmitting = true;
            if (quick) quick.hidden = true;
            done.hidden = false;
            window.scrollTo(0, 0);
        }

        // autoSaveResume / buildResumeTitle / getRegionName / safeCommonAlert 는 제거되었다.
        // 이력서 생성은 resume_autofill_quick 하나로 통일한다(제목 생성도 서버가 담당).

        // 주소 선택(모바일 UI) 시 자동 이력서 작성 플로우
        // 주소 팝업 적용 시 선택된 주소를 처리
        window.onChangeAreaApply = function(payload) {
            // 주소 선택 팝업에서 선택된 주소를 받아 자동 이력서 저장 실행
            var areaList = (payload && Array.isArray(payload.searchArea)) ? payload.searchArea : []; // 주소 팝업에서 선택된 지역 목록
            if (areaList.length === 0 || !areaList[0] || !areaList[0].addr) {
                commonAlert(t("주소를 선택해 주세요."), function() {});
                return true;
            }
            // addr 고덕동
            var addr = String(areaList[0].addr || "").trim(); // 선택된 첫 번째 지역 문자열(예: "서울특별시 강동구 고덕동")
            if (!addr) {
                commonAlert(t("주소를 선택해 주세요."), function() {});
                return true;
            }

            // 주소 선택 직후 UI 텍스트를 먼저 갱신 (PC에서 중복 alert 방지)
            var displayAddr = (typeof fRemoveBigAdrJS === 'function' ? (fRemoveBigAdrJS(addr) || addr) : addr); // 화면에 표시할 축약 주소
            setQuickInfoRegionText(displayAddr);

            // 좌표·코드가 정해진 뒤의 공통 처리 (DB 경로와 카카오 경로가 같이 쓴다)
            // 팝업에서 고른 주소(읍·면·동까지 포함)를 그대로 쓴다.
            // 과거에는 get_gps_address로 다시 조회해 ad_jibun을 덮어썼으나,
            // 그 응답에 동이 빠지는 경우가 있어 사용자가 고른 주소가 유실됐다.
            function applyRegionPayload(x, y, bcode) {
                var addrPayload = { // 서버에 전달할 주소 payload
                    ru_name_seed_addr: addr,
                    ad_zipcode: "",
                    ad_jibun: addr,
                    ad_doro: "",
                    ad_addr: addr,
                    ad_detail: "",
                    ad_gps_x: x,
                    ad_gps_y: y,
                    ad_bcode: bcode || "" // 법정동코드 10자리
                };

                // QuickInfo 수동 주소 선택 모드라면: 주소만 캐시 + UI 갱신
                if (window.__quickInfoManualAddrMode) {
                    window.__quickInfoManualAddrMode = false;
                    window.__quickInfoManualAddr = addrPayload;
                    setQuickInfoRegionText(displayAddr);
                    return;
                }

                // 적용하기 흐름이든 아니든 동일하게 자동이력서를 생성한다
                submitQuickInfoWithAddress(addrPayload);
            }

            // 카카오 지오코더로 좌표를 받는다. dbBcode가 있으면 코드는 DB 값을 유지한다.
            function resolveByKakao(dbBcode) {
                var geocoderAvailable = (window.kakao && kakao.maps && kakao.maps.services && kakao.maps.services.Geocoder); // 카카오 지오코더 사용 가능 여부
                if (!geocoderAvailable) {
                    commonAlert(t("주소 좌표 변환에 실패했습니다. 다시 시도해 주세요."), function() {
                        location.reload();
                    });
                    return;
                }
                // 주소 -> 좌표 / addr 고덕동
                var geocoder = new kakao.maps.services.Geocoder();
                geocoder.addressSearch(addr, function(result, status) {
                    if (status !== kakao.maps.services.Status.OK || !result || !result[0] || !result[0].x || !result[0].y) {
                        commonAlert(t("주소 좌표 변환에 실패했습니다. 다시 시도해 주세요."), function() {
                            location.reload();
                        });
                        return;
                    }
                    var bcode = dbBcode || (result[0].address && result[0].address.b_code) || "";
                    applyRegionPayload(result[0].x, result[0].y, bcode);
                });
            }

            // 우리 DB(location_data)를 먼저 본다: 코드·좌표가 다 있으면 카카오 호출 없이 진행, 코드만 있으면 좌표만 카카오로
            if (typeof window.fetchLocationGeo === 'function') {
                window.fetchLocationGeo([addr], function(map) {
                    var geo = map && map[addr];
                    if (geo && geo.bcode && geo.lat !== null && geo.lng !== null && geo.lat !== undefined && geo.lng !== undefined) {
                        applyRegionPayload(String(geo.lng), String(geo.lat), geo.bcode);
                        return;
                    }
                    resolveByKakao(geo && geo.bcode ? geo.bcode : "");
                });
            } else {
                resolveByKakao("");
            }

            return true;
        };

        // 현재 위치로 근무 지역 채우기 (fromUser: '현재 위치로 찾기'를 직접 누른 경우 수동 선택을 덮어쓴다)
        function locateQuickInfo(fromUser) {
            if (fromUser) {
                window.__quickInfoManualAddr = null;
                window.__quickInfoManualAddrMode = false;
            }
            setQuickInfoRegionText(JN_TXT.locating);
            function fail() {
                if (!window.__quickInfoManualAddr && !window.__quickInfoManualAddrMode) {
                    setQuickInfoRegionText(JN_TXT.regionPh);
                    if (fromUser) commonAlert(JN_TXT.gpsFail, function() {});
                }
            }
            if (!navigator.geolocation) {
                fail();
                return;
            }
            navigator.geolocation.getCurrentPosition(function(position) {
                var lat = position.coords.latitude;
                var lng = position.coords.longitude;
                comAjax("/common_proc/get_gps_address", {
                    x: lng,
                    y: lat
                }, function(ret) {
                    // 사용자가 이미 수동으로 주소를 선택했으면 GPS 결과로 덮어쓰지 않음
                    if (window.__quickInfoManualAddr || window.__quickInfoManualAddrMode) {
                        return;
                    }
                    if (ret.code === "00" && ret.data) {
                        var parts = String(ret.data).split("^");
                        var fullAddr = (parts[0] || "").trim(); // 시/도 풀네임이 포함된 정식 주소 (ad_jibun용)
                        // 7번째 조각: 법정동코드 10자리 (옛 응답에는 없으므로 "undefined"가 되지 않게 방어)
                        var bcode = (parts.length > 6 && parts[6]) ? String(parts[6]).trim() : "";
                        var frontPart = fullAddr; // 화면 표시/ad_addr용 축약 주소
                        if (typeof fRemoveBigAdrJS === 'function') {
                            frontPart = fRemoveBigAdrJS(fullAddr) || fullAddr;
                        }
                        if (!frontPart) {
                            fail();
                            return;
                        }
                        setQuickInfoRegionText(frontPart, true);
                        window.__quickInfoManualAddr = {
                            ru_name_seed_addr: frontPart,
                            ad_zipcode: "",
                            ad_jibun: fullAddr,
                            ad_doro: "",
                            ad_addr: frontPart,
                            ad_detail: "",
                            ad_gps_x: lng,
                            ad_gps_y: lat,
                            ad_bcode: bcode
                        };
                    } else {
                        fail();
                    }
                });
            }, fail, {
                enableHighAccuracy: false,
                maximumAge: 0,
                timeout: 6000
            });
        }

        // 페이지가 열리면 현재 위치로 근무 지역을 먼저 채운다
        document.addEventListener('DOMContentLoaded', function() {
            locateQuickInfo(false);
        });

        $(document).on('click', '#btnQuickInfoGps', function(e) {
            e.preventDefault();
            locateQuickInfo(true);
        });

        // QuickInfo 지역 선택 클릭 시 주소 팝업 오픈
        $(document).on('click', '.quickinfo-region-field', function(e) {
            e.preventDefault();
            window.__quickInfoManualAddrMode = true;
            // 주소 팝업 적용 후 QuickInfo 패널로 돌아가기 위한 플래그
            window.__returnToQuickInfo = true;
            // QuickInfo에서 열린 주소 팝업은 배경/X로 닫히지 않게
            window.__disableChangeAreaClose = true;
            openManualAddressPopup();
        });

        // QuickInfo "적용하기" 클릭 핸들러
        window.handleQuickInfoApplyClick = function() {
            if (window.__quickInfoApplyClickLock) return;
            // 한 번에 여러 번 클릭되는 것을 방지하기 위한 lock 변수 (중복 클릭 방지)
            window.__quickInfoApplyClickLock = true;
            setTimeout(function() {
                window.__quickInfoApplyClickLock = false;
            }, 300);

            var selections = getQuickInfoSelections(); // QuickInfo 폼에서 수집한 선택값 (nation/gender/age)
            var regionEl = document.querySelector('.quickinfo-region-text'); // 지역 텍스트가 표시되는 DOM
            var regionText = regionEl ? regionEl.textContent.trim() : ""; // 현재 화면에 보이는 지역 문자열

            if (!regionText || regionText === JN_TXT.regionPh || regionText === JN_TXT.locating) {
                // 안내 팝업 없이 바로 주소 선택 팝업 오픈 (가장 단순하고 확실)
                window.__quickInfoManualAddrMode = true;
                window.__returnToQuickInfo = true;
                openManualAddressPopup();
                return;
            }
            if (!selections.nation) {
                commonAlert(t("국적을 선택해주세요."), function() {});
                return;
            }
            if (!selections.gender) {
                commonAlert(t("성별을 선택해주세요."), function() {});
                return;
            }
            if (!selections.birth_year) {
                commonAlert(t("출생연도를 선택해주세요."), function() {});
                return;
            }
            if (!selections.work || selections.work.length === 0) {
                commonAlert(t("업종을 선택해주세요."), function() {});
                return;
            }

            window.__quickInfoSelections = selections;
            window.__quickInfoApplyFlow = true;
            window.__quickInfoExpectLocation = false;

            if (window.__quickInfoManualAddr) {
                submitQuickInfoWithAddress(window.__quickInfoManualAddr, selections);
                return;
            }
            $('.quickinfo-region-field').trigger('click');
        };

        $(document).on('click', '#btnQuickInfoApply', function(e) {
            e.preventDefault();
            if (typeof window.handleQuickInfoApplyClick === 'function') {
                window.handleQuickInfoApplyClick();
            }
        });

        // 업종 선택 개수 제한 (data-select-limit) — 모바일과 동일한 규칙
        $(document).on('change', 'input[name="quickinfo_work[]"]', function() {
            var limit = parseInt($(this).attr('data-select-limit'), 10);
            if (!limit) return;

            var checkedCount = $('input[name="quickinfo_work[]"]:checked').length;
            if (this.checked && checkedCount > limit) {
                this.checked = false;
                commonAlert(t("최대 ") + limit + t("개까지 선택 가능합니다."), function() {});
            }
        });

        // QuickInfo 초기화 버튼: 모든 선택값과 지역을 선택 없음 상태로 되돌린다
        $(document).on('click', '#btnQuickInfoReset', function(e) {
            e.preventDefault();

            // 서버가 확보해 잠근 값(disabled)은 초기화 대상에서 제외한다.
            // jQuery의 .prop()는 disabled를 무시하므로 .not(':disabled')가 반드시 필요하다.
            $('input[name="quickinfo_nation"], input[name="quickinfo_gender"], input[name="quickinfo_work[]"]')
                .not(':disabled')
                .prop('checked', false).trigger('change');

            // 출생연도: 서버가 잠근 값(버튼 disabled)이 아니면 값과 트리거 문구를 비운다
            var birthBtn = document.getElementById('btnQuickInfoBirthYear');
            if (birthBtn && !birthBtn.disabled) {
                var birthHidden = document.getElementById('quickinfoBirthYear');
                if (birthHidden) birthHidden.value = '';
                birthBtn.classList.remove('has-value', 'on');
                var birthTxt = birthBtn.querySelector('.date-display');
                if (birthTxt) {
                    birthTxt.textContent = JN_TXT.birthPh;
                    birthTxt.classList.add('ph');
                }
            }

            setQuickInfoRegionText(JN_TXT.regionPh);
            window.__quickInfoSelections = null;
            window.__quickInfoManualAddrMode = false;
            window.__quickInfoManualAddr = null;
            window.__quickInfoExpectLocation = false;
            window.__quickInfoApplyFlow = false;
        });

    })(); // IIFE 페이지 열리면 즉시 실행됨
</script>

<script>
    // join_mem_finish: 주소 팝업 닫기 / 뒤로가기 처리
    (function() {
        var JOIN_PENDING_PANEL = ("<?= $join_pending ?>" === "Y");

        function initPanelExit() {
            // 배경 클릭·ESC로는 닫히지 않게 유지한다
            var el = document.getElementById('changeArea');
            if (el) {
                el.setAttribute('data-disable-bg-close', 'true');
                el.setAttribute('data-disable-esc-close', 'true');
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initPanelExit);
        } else {
            initPanelExit();
        }

        // 브라우저 뒤로가기: 1차는 열린 팝업·연도 선택 닫기, 다시 누르면 가입을 취소하고 로그인 화면으로
        // 가입 대기 상태에서만 건다 - 이미 가입이 끝난 사용자의 뒤로가기는 막지 않는다.
        if (JOIN_PENDING_PANEL) {
            history.pushState(null, '', location.href);
            window.addEventListener('popstate', function() {
                if (window.__jnJoinDone) {
                    location.replace('/recruit/job_list');
                    return;
                }
                var area = document.getElementById('changeArea');
                if (area && area.classList.contains('on')) {
                    if (typeof closePanel === 'function') closePanel(area);
                    window.__disableChangeAreaClose = false;
                    history.pushState(null, '', location.href); // 소비한 항목 복구
                    return;
                }
                var yr = document.getElementById('qYrV');
                if (yr && yr.classList.contains('on') && typeof window.jnQuickView === 'function') {
                    window.jnQuickView('qMain');
                    history.pushState(null, '', location.href);
                    return;
                }
                location.replace('/member/login');
            });
        }
    })();
</script>
