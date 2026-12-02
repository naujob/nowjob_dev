<?php
$jn_ck = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
?>
<?= getCachCss(RES_PATH . "/css/nv_join.css") ?>
<div id="content" class="page nv-jn">
    <main class="page-content">

        <div class="jn-card">
            <div class="jh">
                <p class="jn-kind"><?= t('개인회원 가입') ?></p>
                <button type="button" class="jx js-jn-quit" aria-label="<?= t('가입 그만두기') ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
            </div>
            <ol class="stp" style="--p:.333">
                <li class="fin"><span class="dot"><?= $jn_ck ?></span><span class="nm"><?= t('본인인증') ?></span></li>
                <li class="now"><span class="dot">2</span><span class="nm"><?= t('약관 동의') ?></span></li>
                <li><span class="dot">3</span><span class="nm"><?= t('간편 정보') ?></span></li>
                <li><span class="dot">4</span><span class="nm"><?= t('가입 완료') ?></span></li>
            </ol>
            <h2><?= t('나우잡 이용약관에 동의해 주세요') ?></h2>

            <div class="find-loc-form" style="display:none;">
                <form id="frm" onsubmit="return false">
                    <input type="hidden" id="ad_zipcode" name="ad_zipcode" value="" />
                    <input type="hidden" id="ad_jibun" name="ad_jibun" value="" />
                    <input type="hidden" id="ad_doro" name="ad_doro" value="" />
                    <input type="hidden" id="ad_detail" name="ad_detail" value="" />
                    <input type="hidden" id="ad_addr" name="ad_addr" value="" />
                    <input type="hidden" id="ad_gps_x" name="ad_gps_x" value="" />
                    <input type="hidden" id="ad_gps_y" name="ad_gps_y" value="" />
                    <input type="text" id="txt_addr" name="txt_addr" autocomplete="off" class="form-text">
                    <button type="button" id="btnGps"></button>
                    <ol class="post-list"></ol>
                </form>
            </div>

            <div class="jn-sec">
                <label class="all">
                    <input type="checkbox" name="AgreementAll" value="all" class="js-check-all hide-input">
                    <span class="ck"><?= $jn_ck ?></span>
                    <span class="t"><b><?= t('약관 전체 동의하기') ?></b><small><?= t('선택 항목을 포함해 모두 동의해요') ?></small></span>
                </label>
                <div class="list">
                    <div class="it">
                        <label class="lb"><input type="checkbox" id="agree1" name="agreement" aria-required="true" required value="1" class="hide-input"><span class="ck"><?= $jn_ck ?></span><span><em>[<?= t('필수') ?>]</em><?= t('서비스 이용약관') ?></span></label>
                        <button type="button" class="see" data-idx="1" data-title="<?= t('서비스 이용약관') ?>"><?= t('보기') ?></button>
                        <template id="terms1Temp"><div class="terms-wrap"><?= $policy1["policy_pc"] ?? '' ?></div></template>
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
                <button type="button" class="go" id="btnNextMem" disabled><?= t('동의하고 가입하기') ?></button>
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
        var btn = document.getElementById('btnNextMem');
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

    $(document).ready(function() {
        // 위치 권한 팝업: 위치 서비스 이용약관/모두 동의 체크 시 요청
        var LOCATION_PERMISSION_KEY = "nowjob_location_permission_status";

        function getStoredPermissionStatus() {
            try {
                return localStorage.getItem(LOCATION_PERMISSION_KEY);
            } catch (e) {
                return null;
            }
        }

        function setStoredPermissionStatus(status) {
            try {
                if (status) {
                    localStorage.setItem(LOCATION_PERMISSION_KEY, status);
                }
            } catch (e) {}
        }

        function requestLocationPermissionByCheckbox() {
            var stored = getStoredPermissionStatus();
            if (stored === "granted" || stored === "denied") {
                return;
            }
            if (!navigator.geolocation) {
                return;
            }
            navigator.geolocation.getCurrentPosition(
                function() {
                    setStoredPermissionStatus("granted");
                },
                function(err) {
                    // 사용자 선택 없이 타임아웃된 경우도 거부로 처리
                    setStoredPermissionStatus("denied");
                }, {
                    enableHighAccuracy: false,
                    maximumAge: 0
                }
            );
        }

        function isTrustedEvent(e) {
            if (!e) return false;
            if (e.isTrusted === true) return true;
            if (e.originalEvent && e.originalEvent.isTrusted === true) return true;
            return false;
        }

        function maybeRequestLocationFromClick(e) {
            if (!isTrustedEvent(e)) {
                return;
            }
            // 클릭 후 체크 상태 확인
            setTimeout(function() {
                if ($("#agree3").is(":checked") || $(".js-check-all").is(":checked")) {
                    requestLocationPermissionByCheckbox();
                }
            }, 0);
        }

        $(document).on("click", "#agree3, .js-check-all, #jnTermsOk", function(e) {
            maybeRequestLocationFromClick(e);
        });

        $(document).on("click", ".nv-jn .see[data-idx=\"3\"]", function(e) {
            maybeRequestLocationFromClick(e);
        });

        $("#btnSearchAddr").click(function() {
            searchText();
        });

        $("#txt_addr").keyup(function(e) {
            if (e.keyCode == 13) {
                searchText();
            }
        })

        //위치 정보 검색
        $("#btnGps").click(function() {
            window.__nowjobGpsRequested = true;
            getJoinMemLocation(true);
        });

        $("#btnNextMem").click(function() {
            var agree1 = 'N';
            var agree2 = 'N';
            var agree3 = 'N';
            var agree4 = 'N';
            var agree5 = 'N';

            if ($("#agree1").is(":checked") == false) {
                commonAlert('서비스 이용약관(필수)에 동의해주세요.', function() {
                    $("#agree1").focus();
                });
                return;
            }
            agree1 = 'Y';

            if ($("#agree2").is(":checked") == false) {
                commonAlert('개인정보 처리방침(필수)에 동의해주세요.', function() {
                    $("#agree2").focus();
                });
                return;
            }
            agree2 = 'Y';

            if ($("#agree3").is(":checked") == false) {
                commonAlert('위치 서비스 이용약관(필수)에 동의해주세요.', function() {
                    $("#agree3").focus();
                });
                return;
            }
            agree3 = 'Y';

            if ($("#agree4").is(":checked")) {
                agree4 = 'Y';
            }
            if ($("#agree5").is(":checked")) {
                agree5 = 'Y';
            }


            var params = $("#frm").serialize();
            params += '&agree1=' + agree1;
            params += '&agree2=' + agree2;
            params += '&agree3=' + agree3;
            params += '&agree4=' + agree4;
            params += '&agree5=' + agree5;

            // 약관 동의값을 st_site_log의 JOIN_MEM/스텝3에 저장한다.
            // (구 join_mem_step2 엔드포인트는 제거되어 404가 났다. 모바일과 동일한 경로를 쓴다.
            //  join_complete_proc은 약관을 "스텝2 → 없으면 스텝3" 순으로 읽으므로 동작이 같다)
            comAjax("/member_proc/join_mem_step3", params, function(ret2) {
                if (ret2.code == "00") {
                    // 약관 저장 완료 후 회원가입 완료 처리 (PART)
                    fPassClickFromStep2();
                } else {
                    commonAlert(ret2.msg, function() {});
                }
            });
        });
    });

    function searchText() {
        if ($("#txt_addr").val() == "") {
            commonAlert('검색하실 주소를 입력해주세요.', function() {
                $("#txt_addr").focus();
            });
            return;
        }

        $("#ad_zipcode").val("");
        $("#ad_jibun").val("");
        $("#ad_doro").val("");
        $("#ad_addr").val("");
        $("#ad_gps_x").val("");
        $("#ad_gps_y").val("");

        searchApi($("#txt_addr").val());
    }

    function searchApi(keyword) {
        getSearchApi($("#txt_addr").val(), "search", function(html) {
            $(".post-list").removeClass("hidden");
            $(".post-list").html("");
            $(".post-list").append(html);
        })
    }

    // 검색 완료 선택 처리
    function selectAddrInfo(zipcode, doro, jibun, addr, x, y) {
        $("#ad_zipcode").val(zipcode);
        $("#ad_jibun").val(doro);
        $("#ad_doro").val(jibun);
        $("#ad_addr").val(addr);
        $("#ad_gps_x").val(x);
        $("#ad_gps_y").val(y);
    }

    function getJoinMemLocation(fromUser) {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                //alert(position.coords.longitude + "::" + position.coords.latitude);
                comAjax("/common_proc/get_gps_address", {
                    x: position.coords.longitude,
                    y: position.coords.latitude
                }, function(ret) {
                    if (ret.code == "00") {

                        getSearchApi(ret.data, "gps", function(html) {
                            $(".post-list").removeClass("hidden");
                            $(".post-list").html("");
                            $(".post-list").append(html);
                        })
                    } else {
                        commonAlert('주소검색이 되지 않는 지역입니다.직접 검색해주세요.', function() {});
                    }
                });
            }, function(error) {
                if (error.message == "User denied Geolocation") {
                    if (fromUser === true || window.__nowjobGpsRequested === true) {
                        commonAlert('위치사용을 허용 또는  주소를 입력하여 조회 해주세요.', function() {});
                    }
                }
            }, {
                enableHighAccuracy: false,
                maximumAge: 0,
                timeout: Infinity
            });
        } else {
            showDaum("");
            //alert('GPS를 지원하지 않습니다');
            if (fromUser === true || window.__nowjobGpsRequested === true) {
                commonAlert('GPS를 지원하지 않습니다.  주소를 입력하여 조회 해주세요.', function() {});
            }
        }
    }

    function checkContent(arg) {
        $('#agree' + arg + '').prop('checked', true); // rd_agree1 체크
        if (typeof window.jnSyncAgree === 'function') window.jnSyncAgree();
    }

    // 약관 동의 후 가입 완료 페이지로 이동
    // 계정 생성은 join_mem_finish의 QuickInfo '적용하기'에서 수행한다 (SNS/비SNS 공통).
    // 추가 정보를 입력하지 않고 이탈하면 계정이 만들어지지 않아야 하기 때문.
    // 가입 임시 데이터는 st_site_log에 session_id 기준으로 그대로 남아 있다.
    function fPassClickFromStep2(){
        location.href = "/member/join_mem_finish";
    }

    // 가입 중간 단계가 뒤로/앞으로 이동으로 다시 열리면 가입을 취소하고 로그인 화면으로 보낸다
    // (브라우저가 join_mem_finish의 pushState 기록을 건너뛰고 이 페이지로 바로 돌아오는 경우 대비)
    (function() {
        function goLogin() {
            location.replace('/member/login');
        }
        var nav = (window.performance && performance.getEntriesByType) ? performance.getEntriesByType('navigation')[0] : null;
        var isBackForward = nav ? (nav.type === 'back_forward') : (performance.navigation && performance.navigation.type === 2);
        if (isBackForward) {
            goLogin();
            return;
        }
        // bfcache로 복원된 경우도 로그인으로 보낸다
        window.addEventListener('pageshow', function(e) {
            if (e.persisted) {
                goLogin();
            }
        });
    })();

    // 브라우저 뒤로가기: 1차는 열린 약관 모달 닫기, 다시 누르면 가입을 취소하고 로그인 화면으로
    // 그냥 두면 이전 단계(본인인증 완료 후 자동 진행되는 join_wmem_step1 리다이렉트)로 돌아가 흐름이 꼬인다.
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
<?php include_once(get_base_url() . '/application/shop/views/web/_layout/addr_search_api.php'); ?>
