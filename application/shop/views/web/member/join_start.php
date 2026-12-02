<?= getCachCss(RES_PATH . "/css/nv_join.css") ?>
<div id="content" class="page nv-js">
    <main class="page-content">

        <div class="container">
            <div class="nj-in">
                <form action="/" onsubmit="return false">

                    <h2 class="nj-h"><?= t('어떤 회원으로 가입할까요?') ?></h2>
                    <p class="nj-lead"><?= t('지금 상황에 맞는 쪽을 골라 주세요.') ?></p>
                    <div class="nj-tys">
                        <label class="nj-ty">
                            <input type="radio" name="memberType" id="memberType1" value="mem" data-go="<?= t('개인회원으로 가입하기') ?>">
                            <span class="nj-rd"></span>
                            <span class="nj-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="2.5"/><path d="M9 7V5.5A1.5 1.5 0 0 1 10.5 4h3A1.5 1.5 0 0 1 15 5.5V7M3 12.5h18M10.5 12.5v2h3v-2"/></svg></span>
                            <b class="nj-nm"><?= t('개인회원') ?></b>
                            <span class="nj-ds"><?= t('일자리를 찾고 있어요') ?></span>
                            <span class="nj-ul"><span><?= t('내 주변 공고를 찾고 바로 지원해요') ?></span><span><?= t('이력서를 올리면 기업이 먼저 연락해요') ?></span><span><?= t('나에게 맞는 새 공고를 알려 드려요') ?></span></span>
                        </label>
                        <label class="nj-ty">
                            <input type="radio" name="memberType" id="memberType2" value="comp" data-go="<?= t('기업회원으로 가입하기') ?>">
                            <span class="nj-rd"></span>
                            <span class="nj-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V6.5L12 4v16M12 9h6.5a1.5 1.5 0 0 1 1.5 1.5V20M2.5 20h19M7 8.5v.5M7 12v.5M7 15.5v.5M15.5 13v.5M15.5 16.5v.5"/></svg></span>
                            <b class="nj-nm"><?= t('기업회원') ?></b>
                            <span class="nj-ds"><?= t('직원을 구하고 있어요') ?></span>
                            <span class="nj-ul"><span><?= t('채용공고를 올리고 관리해요') ?></span><span><?= t('이력서를 보고 먼저 제안해요') ?></span><span><?= t('지원자를 한곳에서 확인해요') ?></span></span>
                        </label>
                    </div>
                    <p class="nj-wn"><?= t('개인회원과 기업회원은 가입한 뒤') ?> <b><?= t('서로 바꿀 수 없어요.') ?></b></p>
                    <button type="button" class="nj-go" id="joinGo" disabled><?= t('회원 유형을 골라 주세요') ?></button>
                    <p class="nj-lg"><?= t('이미 회원이신가요?') ?><a href="/member/login"><?= t('로그인') ?></a></p>

                    <!-- 기업회원 동의내용 -->
                    <template id="agreement">
                        <h2 class="title">불건전, 부적절한 회원은<br> <em>신고 및 영구정지</em> 됩니다.</h2>
                        <div class="agreement-form">
                            <p class="headline"><strong>나우잡은 불법행위에 대해 수사기관에<br> 적극 협조하고 있습니다</strong></p>
                            <p>불건전한 공고를 올리거나 타 대화 채널로<br> 유도하는 경우 경고 없이 이용이 제환됩니다.<br><span class="txt-red">(이용제한 업종 : 유흥업소, 인터넷방송, 다단계, 구매대행 등)</span></p>
                            <ul class="terms-list">
                                <li>
                                    <a href="#termsPopup" role="button" aria-haspopup="dialog" aria-controls="termsPopup" class="js-open-popup">공고 등록 제한 규정</a>
                                    <!-- 규정내용 -->
                                    <template id="terms5Temp">
                                        <div class="terms-wrap">
                                            <p class="terms-title">공고 등록 제한 규정</p>
                                            <p><strong>제 1 조 (목적)</strong></p>
                                            <p>본 약관은 (주)나우디앤아이 유한책임회사(이하 “회사”)가 운영하는 “서비스”를 이용함에 있어 “회사”와 회원간의 이용 조건 및 제반 절차, 권리, 의무 및 책임사항, 기타 필요한 사항을 규정함을 목적으로 한다.</p>
                                            <br>
                                            <p><strong>제 2 조 (용어의 정의)</strong></p>
                                            <p>이 약관에서 사용하는 용어의 정의는 아래와 같다.</p>
                                            <br>
                                            <p>①”사이트”라 함은 회사가 서비스를 “회원”에게 제공하기 위하여 컴퓨터 등 정보통신설비를 이용하여 설정한 가상의 영업장 또는 회사가 운영하는 웹사이트, 모바일웹, 앱 등의 서비스를 제공하는 모든 매체를 통칭하며, 통합된 하나의 회원 계정(아이디 및 비밀번호) 을 이용하여 서비스를 제공받을 수 있는 아래의 사이트를 말한다.</p>
                                        </div>
                                    </template>
                                </li>
                                <li>
                                    <a href="#termsPopup" role="button" aria-haspopup="dialog" aria-controls="termsPopup" class="js-open-popup">계정 이용 정지 규정</a>
                                    <!-- 규정내용 -->
                                    <template id="terms6Temp">
                                        <div class="terms-wrap">
                                            <p class="terms-title">계정 이용 정지 규정</p>
                                            <p><strong>제 1 조 (목적)</strong></p>
                                            <p>본 약관은 (주)나우디앤아이 유한책임회사(이하 “회사”)가 운영하는 “서비스”를 이용함에 있어 “회사”와 회원간의 이용 조건 및 제반 절차, 권리, 의무 및 책임사항, 기타 필요한 사항을 규정함을 목적으로 한다.</p>
                                            <br>
                                            <p><strong>제 2 조 (용어의 정의)</strong></p>
                                            <p>이 약관에서 사용하는 용어의 정의는 아래와 같다.</p>
                                            <br>
                                            <p>①”사이트”라 함은 회사가 서비스를 “회원”에게 제공하기 위하여 컴퓨터 등 정보통신설비를 이용하여 설정한 가상의 영업장 또는 회사가 운영하는 웹사이트, 모바일웹, 앱 등의 서비스를 제공하는 모든 매체를 통칭하며, 통합된 하나의 회원 계정(아이디 및 비밀번호) 을 이용하여 서비스를 제공받을 수 있는 아래의 사이트를 말한다.</p>
                                        </div>
                                    </template>
                                </li>
                            </ul>
                        </div>
                    </template>

                    <script>
                        // URL 파라미터 가져오는 함수를 전역 스코프로 정의
                        window.getUrlParameter = function(name) {
                            name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
                            var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
                            var results = regex.exec(location.search);
                            var value = results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
                            console.log('getUrlParameter(' + name + ') = ' + value); // 디버깅 로그
                            return value;
                        };

                        window.addEventListener('DOMContentLoaded', function() {
                            /* 기업회원 선택시 동의 팝업 표시 */
                            window.joinStartComp = function() {

                                // SNS 간편로그인 경로인 경우 PASS 인증 없이 바로 회원가입 진행
                                console.log('memberType2 clicked, join_type = ' + getUrlParameter('join_type')); // 디버깅 로그
                                if (getUrlParameter('join_type') === 'sns') {
                                    console.log('SNS 간편로그인 경로 - PASS 인증 없이 바로 회원가입 진행'); // 디버깅 로그
                                    // 동의 팝업 표시 (PASS 인증 없이)
                                    var content = document.getElementById('agreement').innerHTML;
                                    openPopup('modal', {
                                        id: 'agreementPopup',
                                        content: content,
                                        firstButton: t('동의합니다'),
                                        firstCallback: function() {
                                            var params = {};
                                            params["type"] = "COMP";
                                            comAjax("/member_proc/join_auth", params, function(ret) {
                                                if (ret.code == "00") {
                                                    // PASS 인증 없이 바로 다음 단계로 이동 (웹용 경로)
                                                    location.href = './join_wcomp_step2';
                                                } else {
                                                    commonAlert(ret.msg, function() {});
                                                }
                                            });
                                        }
                                    });
                                    // 약관 팝업 이벤트 설정
                                    setTimeout(function() {
                                        document.querySelectorAll('.js-open-popup').forEach(function(btn) {
                                            btn.addEventListener('click', function(e) {
                                                e.preventDefault();
                                                var id = this.getAttribute('aria-controls');
                                                var title = this.textContent;
                                                var content = this.parentNode.querySelector('template').innerHTML;
                                                openPopup('modal', {
                                                    id: id,
                                                    title: title,
                                                    content: content,
                                                    firstButton: t('확인'),
                                                    firstCallback: function() {
                                                        closePopup(document.getElementById(id));
                                                    }
                                                });
                                            });
                                        });
                                    }, 100);
                                    return;
                                }

                                // 일반 회원가입 경로 - 동의 팝업 표시 후 PASS 인증
                                console.log('일반 회원가입 경로 - 동의 팝업 표시'); // 디버깅 로그
                                var content = document.getElementById('agreement').innerHTML;
                                openPopup('modal', {
                                    id: 'agreementPopup',
                                    content: content,
                                    firstButton: t('동의합니다'),
                                    firstCallback: function() {
                                        var params = {};
                                        params["type"] = "COMP";
                                        comAjax("/member_proc/join_auth", params, function(ret) {
                                            if (ret.code == "00") {
                                                document.frm2.action = './join_wcomp_step2';
                                                fnPopup();
                                            } else {
                                                commonAlert(ret.msg, function() {});
                                            }
                                        });
                                    }
                                });

                                // 약관 팝업 이벤트 설정
                                setTimeout(function() {
                                    document.querySelectorAll('.js-open-popup').forEach(function(btn) {
                                        btn.addEventListener('click', function(e) {
                                            e.preventDefault();
                                            var id = this.getAttribute('aria-controls');
                                            var title = this.textContent;
                                            var content = this.parentNode.querySelector('template').innerHTML;
                                            openPopup('modal', {
                                                id: id,
                                                title: title,
                                                content: content,
                                                firstButton: t('확인'),
                                                firstCallback: function() {
                                                    closePopup(document.getElementById(id));
                                                }
                                            });
                                        });
                                    });
                                }, 100);
                            };

                        });
                    </script>

                </form>
            </div>
        </div>

    </main><!-- //page-content -->
</div><!-- //page -->

<form name="form_chk" method="post">
    <input type="hidden" name="m" value="checkplusService">
    <input type="hidden" name="EncodeData" value="<?= $enc_data ?>">
</form>
<!--인증 결과를 받아서 가입에 필요한 회원정보를 담아 보낼 폼
(nice_success)에서 인증 데이터를 opener.document로 밀어넣고, 그 직후 fsubmit()을 호출해 전송함으로써 처리
-->
<form id="frm2" name="frm2" action="./join_wmem_step1" method="post" onsubmit="/* return false */">
    <input type="hidden" name="mm_name" readonly placeholder="<?= t('가입자명(본인인증을 통해 입력)') ?>" style="height: 32px;border: none; border-bottom: 1px solid #ccc; font-size: 16px; margin-top: 15px; width: 100%;" onfocus="commonAlert(t('본인인증을 완료하면 자동으로 입력됩니다.'),function(){});">
    <input type="hidden" name="mm_phone" id="mm_phone">
    <input type="hidden" name="mm_di" id="mm_di">
    <input type="hidden" name="mm_sex" id="mm_sex">
    <input type="hidden" name="mm_birth" id="mm_birth">
    <input type="hidden" name="mm_nation" id="mm_nation">
    <input type="hidden" name="bizPhone" id="bizPhone" value="01012341234">
</form>
<script>
    // 가입 중간 단계가 뒤로/앞으로 이동으로 다시 열리면 가입을 취소하고 로그인 화면으로 보낸다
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

    window.name = "Parent_window";
    var name_ver = 1;

    function fnPopup() {
        if ($("[name=EncodeData]").val() == "") {
            alert(t("본인인증 모듈생성에 문제가 있습니다. 관리자에 문의해주세요."));
            return;
        }
        window.open('', 'popupChk', 'width=500, height=550, top=100, left=100, fullscreen=no, menubar=no, status=no, toolbar=no, titlebar=yes, location=no, scrollbar=no');
        document.form_chk.action = "https://nice.checkplus.co.kr/CheckPlusSafeModel/checkplus.cb";
        document.form_chk.target = "popupChk"; // 본인인증 데이터의 결과 화면을 보여줄 팝업 창 
        document.form_chk.submit();
    }
</script>
<script>
    $(document).ready(function() {
        window.joinStartMem = function() {
            // SNS 간편로그인 경로인 경우 PASS 인증 없이 바로 회원가입 진행
            if (getUrlParameter('join_type') === 'sns') {
                console.log('SNS 간편로그인 경로 - PASS 인증 없이 바로 회원가입 진행'); // 디버깅 로그
                var params = {};
                params["type"] = "MEM";
                comAjax("/member_proc/join_auth", params, function(ret) {
                    if (ret.code == "00") {
                        // PASS 인증 없이 바로 다음 단계로 이동 (웹용 경로)
                        location.href = './join_wmem_step1';
                    } else {
                        commonAlert(ret.msg, function() {});
                    }
                });
                return;
            }

            // 일반 회원가입 경로 - NICE 본인인증 팝업 호출
            console.log('개인회원 선택 - NICE 본인인증 팝업 호출'); // 디버깅 로그
            var params = {};
            params["type"] = "MEM";
            comAjax("/member_proc/join_auth", params, function(ret) {
                if (ret.code == "00") {
                    document.frm2.action = './join_wmem_step1';
                    fnPopup();
                } else {
                    commonAlert(ret.msg, function() {});
                }
            });
        };

        // 회원 유형 카드 선택 → [가입하기] 버튼으로 진행
        $("[name=memberType]").on('change', function() {
            $(".nj-ty").removeClass('on');
            $(this).closest('.nj-ty').addClass('on');
            $("#joinGo").prop('disabled', false).text($(this).data('go'));
        });
        $("#joinGo").on('click', function() {
            var v = $("[name=memberType]:checked").val();
            if (v == 'mem') joinStartMem();
            else if (v == 'comp') joinStartComp();
        });
    });

    function fsubmit() {
        //location.href = '/member/join_wmem_step1';
        $('#frm2').submit();
    }
</script>