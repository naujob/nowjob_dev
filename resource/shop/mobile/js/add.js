$(document).ready(function () {
    $(".bottom-nav .menu").after().click(function () {
        $("#menu").removeClass("open");
    });

    // btn-back 클릭 핸들러
    $(".btn-back").click(function () {
        const currentPath = window.location.pathname;
        const $button = $(this);

        // onclick이 있으면 커스텀 핸들러 우선 (add.js 핸들러는 실행하지 않음)
        if ($button.attr('onclick')) {
            return;
        }

        // 알림(from=match)으로 들어온 페이지는 정해진 목적지로 이동
        const matchBackUrl = getMatchEntryBackUrl();
        if (matchBackUrl) {
            location.replace(matchBackUrl);
            return false;
        }

        const targetHref = $button.attr('href');

        // 이력서 작성 페이지에서는 각 페이지의 핸들러가 처리
        if (currentPath.indexOf('/mypage/resume_write1') > -1 ||
            currentPath.indexOf('/mypage/resume_write4') > -1) {
            return false;
        }

        // href 속성이 있으면 해당 페이지로 이동, 없으면 히스토리 백
        if (targetHref && targetHref !== '#') {
            location.href = targetHref;
        } else {
            history.back();
        }
        return false;
    });

    $(document).on("click", ".btn-replace", function () {
        var url = $(this).attr("data-url");
        _replace(url);
    });

    $(document).on("click", ".go-replace", function () {
        var url = $(this).attr("data-url");
        _replace(url);
    });

    $(".btn-home").click(function () {
        location.href = "/";
    });

    $("a,button").click(function () {
        var scrollPosition = $("#app > .page").scrollTop();
        localStorage.setItem("divScrollPositon", scrollPosition);
    });

    $(document).on("click", ".click-item", function () {
        var link = $(this).attr("data-link");
        location.href = link;
    });

    window.addEventListener('pageshow', function (event) {
        if (event.persisted || window.performance && window.performance.navigation.type == 2) {
            $("#app > .page").scrollTop(localStorage.getItem("divScrollPositon"));
        }
    });

    //북마크 처리
    $(document).on("click", ".btnBookMark", function () {
        var params = {};
        params["bk_key"] = $(this).attr("data-bk_key");
        params["bk_type"] = $(this).attr("data-bk_type");
        var target_user_id = $(this).attr("data-user_id");

        var $this = $(this);
        comAjax("/common_proc/bookmark", params, function (ret) {
            if (ret.code != "00") {
                $this.removeClass("on");
                commonAlert(ret.msg, function () { });
                return;
            } else {
                if (ret.data.yn == "Y") {
                    $this.addClass("on");
                } else {
                    $this.removeClass("on");
                }
            }
        });
    });

    $(".btn-toggle-menu").click(function () {
        callVibrate(400);
    });
});

function _replace(url) {
    if (history.replaceState) {
        // history의 replaceState 기능이 사용 가능한 경우
        history.replaceState(null, document.title, url);
        history.go(0);
    } else {
        // history의 replaceState 기능이 사용 가능하지 않은 경우
        location.replace(url);
    }
}

function callVibrate(time) {
    // 네비게이션 사용해 진동 메소드 선언
    navigator.vibrate = navigator.vibrate || navigator.webkitVibrate || navigator.mozVibrate || navigator.msVibrate;

    if (navigator.vibrate) {
        navigator.vibrate(time); // 진동 수행 1000 = 1초
        // navigator.vibrate(0); // 진동 정지
    }
}

// 열려있는 바텀시트/패널을 우선 닫는다. 여러 개가 열려 있으면 화면상 가장 위의 패널 하나만 닫는다.
// (예: join_mem_finish에서 QuickInfo 바텀시트 위에 주소 팝업(#changeArea)이 열린 경우 주소 팝업만 닫힘)
// loginGuidePanel(main_menu.php)처럼 job_post/hr_post 팝업의 DOM 바깥(형제 요소)에 렌더링된
// 패널도 감지해야 하므로 팝업 내부가 아닌 document 전체 범위에서 검색한다.
function closeOpenLayerPanel() {
    var openPanels = document.querySelectorAll('.layer-panel.on');
    if (openPanels.length === 0) {
        return false;
    }

    // 가장 위에 보이는 패널 = z-index가 가장 큰 패널 (동률이면 DOM상 뒤에 있는 패널)
    var topPanel = null;
    var topZIndex = -Infinity; // 초기값: -무한대 가장 작은 값으로 설정
    openPanels.forEach(function(panel) {
        var zIndex = parseInt(window.getComputedStyle(panel).zIndex, 10);
        if (isNaN(zIndex)) {
            zIndex = 0;
        }
        if (zIndex >= topZIndex) {
            topZIndex = zIndex;
            topPanel = panel;
        }
    });

    if (topPanel && typeof closePanel === 'function') {
        closePanel(topPanel);
    }
    return true;
}

// 회원가입 흐름 방문 플래그: 가입 페이지를 거쳐 로그인에 왔는지 기록한다
// 앱 WebView는 location.replace도 새 히스토리로 쌓으므로, 로그인 뒤로가기에서 이 값으로 가입 페이지 복귀를 막는다
var JOIN_FLOW_FLAG = 'join_flow_visited';
window.addEventListener('load', function() {
    try {
        var path = location.pathname;
        if (path.indexOf('/member/join_') === 0) {
            sessionStorage.setItem(JOIN_FLOW_FLAG, 'Y');
        } else if (path !== '/member/login') {
            sessionStorage.removeItem(JOIN_FLOW_FLAG);
        }
    } catch (e) {}
});

// 가입 흐름에서 온 로그인 화면이면 히스토리 대신 홈으로 보낸다 (처리했으면 true)
function backFromLoginAfterJoin(path) {
    if (path !== '/member/login') return false;
    try {
        if (sessionStorage.getItem(JOIN_FLOW_FLAG) !== 'Y') return false;
        sessionStorage.removeItem(JOIN_FLOW_FLAG);
    } catch (e) {
        return false;
    }
    _replace('/');
    return true;
}

// 알림(문자/푸시/알림톡)으로 들어온 페이지(URL에 from=match)면 정해진 뒤로가기 목적지를 반환
// 해당하지 않으면 null (평소 이동은 기존 뒤로가기 동작 유지)
function getMatchEntryBackUrl() {
    try {
        var params = new URLSearchParams(location.search);
        if (params.get('from') !== 'match') return null;

        var path = location.pathname;
        // 매칭 리스트 → 홈
        if (path.indexOf('/compage/match_list') === 0 || path.indexOf('/mypage/match_list') === 0) {
            return '/recruit/job_list';
        }
        // 기업이 본 인재 상세 → 매칭 리스트 (그 다음 뒤로가기에서 홈으로)
        if (path.indexOf('/resume/hr_post/') === 0) {
            return '/compage/match_list?from=match';
        }
        // 개인이 본 공고 상세 → 매칭 리스트
        if (path.indexOf('/recruit/job_post/') === 0) {
            return '/mypage/match_list?from=match';
        }
    } catch (e) {}
    return null;
}

// iOS 시스템 스와이프 뒤로가기 처리 (네이티브에서 handleSwipeBack 호출함)
// history.back()은 브라우저 기록 그대로 이동 → WebView 환경에서 예상과 다르게 동작 → 그래서 직접 어느 페이지로 갈지 정의
function customBack() {
    try {
        // 알림/확인 다이얼로그가 떠 있으면 가장 먼저 닫기
        if (window.isLayerPopupOpen && window.isLayerPopupOpen()) {
            window.closeTopLayerPopup();
            return;
        }

        // 열려있는 패널 먼저 확인 및 닫기 (로그인 안내, 길찾기, 공유하기 등)
        if (closeOpenLayerPanel()) {
            return;
        }

        // 튜토리얼은 상세 팝업 위에 떠 있으므로 가장 먼저 닫기
        if (typeof window.isTutorialOpen === 'function' && window.isTutorialOpen()) {
            window.closeTutorialPopup();
            return;
        }

        // 팝업이 열려있으면 먼저 닫기
        if (window.isJobPostPopupOpen && window.isJobPostPopupOpen()) {
            window.closeJobPostPopup();
            return;
        }

        if (window.isHrPostPopupOpen && window.isHrPostPopupOpen()) {
            window.closeHrPostPopup();
            return;
        }

        // 페이지가 스와이프 뒤로가기를 막은 경우(예: 지도 페이지 job_map) 이동하지 않음
        // (열린 팝업·패널 닫기는 위에서 먼저 처리되므로 그대로 동작)
        if (window.blockSwipeBack === true) {
            return;
        }

        const currentPath = window.location.pathname;
       // URL: https://example.com/chat/chat_view?from=applied
       // currentPath = /chat/chat_view

        // 알림(from=match)으로 들어온 페이지는 정해진 목적지로 이동
        const matchBackUrl = getMatchEntryBackUrl();
        if (matchBackUrl) {
            location.replace(matchBackUrl);
            return;
        }

        if (backFromLoginAfterJoin(currentPath)) {
            return;
        }

        // 회원가입 완료 페이지: SNS 가입은 이 페이지의 추가정보 입력(적용하기)에서 계정이 생성된다.
        // 아직 가입 전(JOIN_PENDING)이면 가입을 취소하고 로그인 화면으로 보낸다.
        // 이미 가입이 끝난 상태라면 기존처럼 아무 동작도 하지 않는다.
        if (currentPath.indexOf('/member/join_mem_finish') > -1) {
            if (typeof JOIN_PENDING !== 'undefined' && JOIN_PENDING) {
                location.replace('/member/login');
            }
            return;
        }

        // 약관 동의 단계(개인 step3 / 기업 step5): 가입을 취소하고 로그인 화면으로 보낸다.
        // history.back()으로 두면 NICE 인증 페이지로 돌아가 흐름이 꼬인다.
        if (currentPath.indexOf('/member/join_mem_step3') > -1 ||
            currentPath.indexOf('/member/join_comp_step5') > -1) {
            location.replace('/member/login');
            return;
        }

        // chat_view 페이지는 자체 뒤로가기 로직 사용 (backUrl 또는 from 파라미터)
        if (currentPath.indexOf('/chat/chat_view') > -1 || currentPath.indexOf('/chat/trade_view') > -1) {
            const params = new URLSearchParams(window.location.search);
            const userType = typeof $("[name='user_type']") !== 'undefined' ? $("[name='user_type']").val() : 'MEM';

            // backUrl 파라미터 우선 (chat_list*.php에서 전달한 명시적 URL)
            // decodeURIComponent 오류 가능성을 대비한 안전 처리
            let backUrl = null;
            if (params.get('backUrl')) {
                try {
                    backUrl = decodeURIComponent(params.get('backUrl'));
                } catch (decodeError) {
                    console.error('[customBack] backUrl 디코딩 오류:', decodeError);
                    backUrl = null;
                }
            }

            // backUrl이 없으면 사용자 타입에 따라 결정
            if (!backUrl) {
                // iOS 기업회원: 항상 index_comp로 이동
                if (userType === 'COMP') {
                    backUrl = '/chat/index_comp';
                } else {
                    // iOS 개인회원: 항상 chat_list로 이동
                    backUrl = '/chat/chat_list';
                }
            }

            // historyStack 파싱 오류(손상된 데이터)를 대비한 안전 처리
            // 히스토리 스택 정리는 선택사항이며, 실패해도 뒤로가기 이동은 반드시 진행
            try {
                const historyStackJson = sessionStorage.getItem('historyStack');
                if (historyStackJson) {
                    const historyStack = JSON.parse(historyStackJson);
                    if (Array.isArray(historyStack) && historyStack.length > 0 && historyStack[historyStack.length - 1].indexOf('/chat/chat_view') > -1) {
                        historyStack.pop(); //  historyStack에서 현재 chat_view 기록 제거 historyStack 기존: ["/home", "/chat/chat_list", "/chat/chat_view"] pop() 후:["/home", "/chat/chat_list"]
                        sessionStorage.setItem('historyStack', JSON.stringify(historyStack));
                    }
                }
            } catch (historyError) {
                console.error('[customBack] historyStack 정리 오류(무시됨):', historyError);
                // historyStack 정리 실패는 무시하고 계속 진행
            }

            // 부가 기능 오류와 무관하게 반드시 뒤로가기 이동 수행
            window.location.href = backUrl;
            return;
        }

        // chat 페이지들은 recruit/job_list로 이동
        if (currentPath.indexOf('/chat/index_comp') > -1 ||
            currentPath.indexOf('/chat/chat_list') > -1 ||
            currentPath.indexOf('/chat/chat_list2') > -1 ||
            currentPath.indexOf('/chat/chat_list3') > -1) {

            window.location.href = '/recruit/job_list';
            return;
        }

        // 채용공고 작성 페이지들은 히스토리 뒤로가기
        if (currentPath.indexOf('/compage/recruit_write1_1') > -1 ||
            currentPath.indexOf('/compage/recruit_write2_1') > -1 ||
            currentPath.indexOf('/compage/recruit_write3_1') > -1) {

            history.back();
            return;
        }

        // 채용공고 목록 → 인덱스로 이동 (삭제된 공고 방지)
        if (currentPath.indexOf('/compage/recruit_list') > -1) {
            window.location.href = '/compage/index';
            return;
        }

        // 채용공고 상세/작성 페이지들은 히스토리 뒤로가기
        if (currentPath.indexOf('/compage/recruit_view') > -1 ||
            currentPath.indexOf('/recruit/job_post') > -1) {
            history.back();
            return;
        }

        // 이력서 작성 페이지: 미리보기(hr_post)를 다녀온 경우 직전 이력이 미리보기 화면이라
        // history.back()을 쓰면 두 화면을 오가게 된다. 목록으로 직접 보낸다
        if (currentPath.indexOf('/mypage/resume_write1') > -1) {
            if (typeof clearResumeDraft === 'function') {
                clearResumeDraft($("[name='ru_idx']").val() || "0");
            }
            location.replace('/recruit/job_list');
            return;
        }

        // 이력서 상세/미리보기는 히스토리 뒤로가기 (미리보기 → 작성 페이지로 복귀)
        if (currentPath.indexOf('/resume/hr_post') > -1 ||
            currentPath.indexOf('/mypage/resume_view') > -1) {
            history.back();
            return;
        }

        // compage/index → 구인 목록
        if (currentPath.indexOf('/compage/index') > -1) {
            window.location.href = '/recruit/job_list';
            return;
        }

        // compage 포인트/북마크/쿠폰 페이지들은 히스토리 뒤로가기
        if (currentPath.indexOf('/compage/point_promotion_buy') > -1 ||
            currentPath.indexOf('/compage/point_charge_step1') > -1 ||
            currentPath.indexOf('/compage/point_charge_list') > -1 ||
            currentPath.indexOf('/compage/point_use_list') > -1 ||
            currentPath.indexOf('/compage/point_promotion_list') > -1 ||
            currentPath.indexOf('/compage/bookmark_person1') > -1 ||
            currentPath.indexOf('/compage/bookmark_person2') > -1 ||
            currentPath.indexOf('/compage/coupon_list') > -1) {

            history.back();
            return;
        }

        // mypage/index → 이력서 목록
        if (currentPath.indexOf('/mypage/index') > -1) {
            window.location.href = '/resume/hr_list';
            return;
        }

        // mypage 포인트/북마크/쿠폰 페이지들은 히스토리 뒤로가기
        if (currentPath.indexOf('/mypage/point_charge_step1') > -1 ||
            currentPath.indexOf('/mypage/point_charge_list') > -1 ||
            currentPath.indexOf('/mypage/point_use_list') > -1 ||
            currentPath.indexOf('/mypage/point_promotion_buy') > -1 ||
            currentPath.indexOf('/mypage/point_promotion_list') > -1 ||
            currentPath.indexOf('/mypage/bookmark_recruit1') > -1 ||
            currentPath.indexOf('/mypage/bookmark_recruit2') > -1 ||
            currentPath.indexOf('/mypage/coupon_list') > -1) {

            history.back();
            return;
        }

        // 이력서 목록 → 마이페이지로 이동 (삭제된 이력서 방지)
        if (currentPath.indexOf('/mypage/resume_list') > -1) {
            window.location.href = '/mypage/index';
            return;
        }

        const historyStack = JSON.parse(sessionStorage.getItem('historyStack')) || [];
        const normalizedCurrentPath = normalizePath(currentPath);

        while (historyStack.length > 0) {
            const lastPagePath = normalizePath(historyStack[historyStack.length - 1]);
            if (lastPagePath === normalizedCurrentPath) {
                historyStack.pop();
            } else {
                break;
            }
        }

        if (historyStack.length > 0) {
            let previousPage = historyStack[historyStack.length - 1];
            let normalizedPreviousPath = normalizePath(previousPage);

            while (historyStack.length > 0 && normalizedPreviousPath === '/home/splash') {
                historyStack.pop();
                if (historyStack.length > 0) {
                    previousPage = historyStack[historyStack.length - 1];
                    normalizedPreviousPath = normalizePath(previousPage);
                }
            }

            if (historyStack.length === 0) {
                previousPage = '/home/index';
            }

            sessionStorage.setItem('historyStack', JSON.stringify(historyStack));
            window.location.href = previousPage;
        } else {
            window.location.href = '/home/index';
        }

    } catch (e) {
        console.error('[customBack] 오류:', e);
    }
}

//쿠키 설정
var setCookie = function (name, value, day) {
    var date = new Date();
    date.setTime(date.getTime() + day * 60 * 60 * 24 * 1000);
    document.cookie = name + '=' + value + ';expires=' + date.toUTCString() + ';path=/';
};

//쿠키 가져오기
var getCookie = function (name) {
    var value = document.cookie.match('(^|;) ?' + name + '=([^;]*)(;|$)');
    return value ? value[2] : null;
};

//쿠키 삭제
var deleteCookie = function (name) {
    var date = new Date();
    document.cookie = name + "= " + "; expires=" + date.toUTCString() + "; path=/";
}

//윈도우 센터 열기
function PopupCenter(url, title, w, h) {
    // Fixes dual-screen position                         Most browsers      Firefox
    var dualScreenLeft = window.screenLeft != undefined ? window.screenLeft : window.screenX;
    var dualScreenTop = window.screenTop != undefined ? window.screenTop : window.screenY;

    var width = window.innerWidth ? window.innerWidth : document.documentElement.clientWidth ? document.documentElement.clientWidth : screen.width;
    var height = window.innerHeight ? window.innerHeight : document.documentElement.clientHeight ? document.documentElement.clientHeight : screen.height;

    var left = ((width / 2) - (w / 2)) + dualScreenLeft;
    var top = ((height / 2) - (h / 2)) + dualScreenTop;
    var newWindow = window.open(url, title, 'scrollbars=yes, width=' + w + ', height=' + h + ', top=' + top + ', left=' + left);

    // Puts focus on the newWindow
    if (window.focus) {
        newWindow.focus();
    }
}


/**
 * 숫자 포맷
 */
Number.prototype.format = function () {
    if (this == 0) return 0;

    var reg = /(^[+-]?\d+)(\d{3})/;
    var n = (this + '');

    while (reg.test(n)) n = n.replace(reg, '$1' + ',' + '$2');

    return n;
};

/**
* 숫자 포맷
 */
String.prototype.format = function () {
    var num = parseFloat(this);
    if (isNaN(num)) return "0";

    return num.format();
};

String.prototype.replaceAll = function (org, dest) {
    return this.split(org).join(dest);
}

// 주소 텍스트에서 광역·도 명칭을 정리해 짧은 주소로 반환
function fRemoveBigAdrJS(arg) {
    if (typeof arg !== "string") {
        return "";
    }

    var raw = arg.trim();
    if (raw === "") {
        return "";
    }

    // 쉼표 포함 시 첫 토큰만 사용
    var firstPart = raw.split(",")[0];

    var replacements = [
        ["서울특별시 ", "서울시 "],
        ["경기도 ", ""],
        ["강원특별자치도 ", ""],
        ["충청남도 ", ""],
        ["충청북도 ", ""],
        ["경상남도 ", ""],
        ["경상북도 ", ""],
        ["전라남도 ", ""],
        ["전북특별자치도 ", ""],
        ["제주특별자치도 ", ""],
        ["세종특별자치시 ", "세종시 "],
        ["광주광역시 ", "광주시 "],
        ["인천광역시 ", "인천시 "],
        ["울산광역시 ", "울산시 "],
        ["부산광역시 ", "부산시 "],
        ["대구광역시 ", "대구시 "],
        ["대전광역시 ", "대전시 "],
        ["경기 ", ""],
        ["강원 ", ""],
        ["충남 ", ""],
        ["충북 ", ""],
        ["경남 ", ""],
        ["경북 ", ""],
        ["전남 ", ""],
        ["전북 ", ""],
        ["제주 ", ""]
    ];

    replacements.forEach(function (pair) {
        firstPart = firstPart.replace(pair[0], pair[1]);
    });

    var parts = firstPart.split(" ");
    if (parts.length >= 3) {
        // 세 번째 토큰이 숫자를 포함하면 첫 두 토큰만 사용
        if (/\d/.test(parts[2])) {
            return parts[0] + " " + parts[1];
        }
        return parts[0] + " " + parts[2];
    }

    return firstPart;
}


function showAjaxLoading() {
    $("body").append("<div id='ajax_loding'><img src='/resource/shop/mobile/img/common/loading.svg' alt='로딩 중' /></div>")
}

function hideAjaxLoading() {
    $("#ajax_loding").remove();
}

/**
 * ajax 실패 원인을 사용자 메시지로 변환 (HTTP 상태 코드를 함께 표시해 서버 오류와 네트워크 오류를 구분)
 * @param xhr : jqXHR 객체 (xhr.status = HTTP 상태 코드, 0이면 응답 없음)
 * @param status : jQuery 오류 구분값 (timeout, parsererror, abort, error)
 * @param error : HTTP 상태 문구 (예: Internal Server Error)
 * @return string : 표시할 오류 메시지
 */
function fAjaxErrorMessage(xhr, status, error) {
    var code = (xhr && xhr.status) ? xhr.status : 0;
    if (status === 'timeout') {
        return '통신오류 : 서버 응답 시간이 초과되었습니다.';
    }
    if (status === 'parsererror') {
        return '통신오류 : 서버 응답을 해석하지 못했습니다. (HTTP ' + code + ')';
    }
    if (status === 'abort') {
        return '통신오류 : 요청이 취소되었습니다.';
    }
    if (code) {
        return '통신오류 : 서버 오류 (HTTP ' + code + (error ? ' ' + error : '') + ')';
    }
    return '통신오류 : 네트워크 연결을 확인해주세요.';
}

/**
 * 공용 ajax 처리
 * @param url : 호출URL
 * @param params : 파라미터
 * @param callback : 콜백
 */
var ajax_first_num = 0;
function comAjax(url, params, callback) {
    $.ajax({
        type: "POST",
        url: url,
        data: params,
        beforeSend: function (xhr, opts) {
            ajax_first_num = ajax_first_num + 1;
            if (ajax_first_num != 1) {
                commonAlert("데이터 처리중입니다.", function () { });
                xhr.abort();
                return false;
            }
        },
        success: function (result) {
            ajax_first_num = 0;
            $(".layer-popup").remove();
            callback(result);
        },
        error: function (xhr, status, error) {
            ajax_first_num = 0;
            commonAlert(fAjaxErrorMessage(xhr, status, error), function () { });
        }
    });
}

/**
 * 공용 ajax 처리
 * @param url : 호출URL
 * @param params : 파라미터
 * @param callback : 콜백
 */
function fileAjax(url, params, callback) {
    $.ajax({
        type: "POST",
        url: url,
        data: params,
        contentType: false,
        cache: false,
        processData: false,
        beforeSend: function (xhr, opts) {
            ajax_first_num = ajax_first_num + 1;
            if (ajax_first_num != 1) {
                commonAlert("데이터 처리중입니다.", function () { });
                xhr.abort();
                return false;
            }
        },
        success: function (result) {
            ajax_first_num = 0;
            $(".layer-popup").remove();
            callback(result);
        },
        error: function (xhr, status, error) {
            ajax_first_num = 0;
            commonAlert(fAjaxErrorMessage(xhr, status, error), function () { });
        }
    });
}

var ajax_first_num = 0;
function comAjaxLoading(url, params, callback) {
    $.ajax({
        type: "POST",
        url: url,
        data: params,
        beforeSend: function (xhr, opts) {
            ajax_first_num = ajax_first_num + 1;
            if (ajax_first_num != 1) {
                commonAlert("데이터 처리중입니다.", function () { });
                xhr.abort();
                return false;
            }
            showAjaxLoading();
        },
        success: function (result) {
            hideAjaxLoading();
            $(".layer-popup").remove();
            ajax_first_num = 0;
            callback(result);
        },
        error: function (xhr, status, error) {
            hideAjaxLoading();
            ajax_first_num = 0;
            commonAlert(fAjaxErrorMessage(xhr, status, error), function () { });
        }
    });
}

/**
 * 공용 ajax 처리
 * @param url : 호출URL
 * @param params : 파라미터
 * @param callback : 콜백
 */
function fileAjaxLoading(url, params, callback) {
    $.ajax({
        type: "POST",
        url: url,
        data: params,
        contentType: false,
        cache: false,
        processData: false,
        beforeSend: function (xhr, opts) {
            ajax_first_num = ajax_first_num + 1;
            if (ajax_first_num != 1) {
                commonAlert("데이터 처리중입니다.", function () { });
                xhr.abort();
                return false;
            }
            showAjaxLoading();
        },
        success: function (result) {
            hideAjaxLoading();
            $(".layer-popup").remove();
            ajax_first_num = 0;
            callback(result);
        },
        error: function (xhr, status, error) {
            hideAjaxLoading();
            ajax_first_num = 0;
            commonAlert(fAjaxErrorMessage(xhr, status, error), function () { });
        }
    });
}

function getDateAdd(sDate, nNum, type) {
    var yy = parseInt(sDate.substr(0, 4), 10);
    var mm = parseInt(sDate.substr(5, 2), 10);
    var dd = parseInt(sDate.substr(8), 10);

    var dt;
    if (type == "d") {
        dt = new Date(yy, mm - 1, dd + nNum);
    } else if (type == "m") {
        dt = new Date(yy, mm - 1, dd + (nNum * 31));
    } else if (type == "y") {
        dt = new Date(yy + nNum, mm - 1, dd);
    }

    yy = dt.getFullYear();
    mm = dt.getMonth() + 1;
    mm = (mm < 10) ? '0' + mm : mm;
    dd = dt.getDate();
    dd = (dd < 10) ? '0' + dd : dd;

    return '' + yy + '-' + mm + '-' + dd;
}

function getToday(format) {
    var date = new Date();
    return getTempDate(date, format);
}

function getTempDate(date, format) {
    var year = date.getFullYear();
    var month = (1 + date.getMonth());
    var day = date.getDate();
    var hours = date.getHours();
    var minute = date.getMinutes();
    var second = date.getSeconds();

    month = month >= 10 ? month : '0' + month;
    day = day >= 10 ? day : '0' + day;

    if (format == "ymd") {
        return year + '' + month + '' + day;
    } else if (format == "y-m-d") {
        return year + '-' + month + '-' + day;
    }
}


function getFormatDate(date, format) {
    var year = date.getFullYear();
    var month = (1 + date.getMonth());
    var day = date.getDate();
    var hours = date.getHours();
    var minute = date.getMinutes();
    var second = date.getSeconds();

    month = month >= 10 ? month : '0' + month;
    day = day >= 10 ? day : '0' + day;

    if (format == "ymd") {
        return year + '' + month + '' + day;
    } else if (format == "y-m-d") {
        return year + '-' + month + '-' + day;
    }
}


function commonAlert(msg, callback) {
    openPopup('alert2', {
        content: msg,
        firstButton: '확인',
        firstCallback: function () {
            callback();
        },
    });
}

function commonLogin() {
    commonAlert("로그인후 이용해주세요!", function () {

    });
}

function toastShow(msg) {
    new ToasterBox({
        msg: msg,
        html: true,
        duration: 2000,
        className: null,
        closeButton: true,
        maxWidth: '100%',
        autoOpen: true,
        position: 'top-center',
        backgroundColor: null,
        closeIcon: null
    });
}

function removeElement(ele) {
    $(ele).fadeOut("normal", function () { $(this).remove(); });
}


//사용자가 목록 페이지에서 상세 페이지로 갔다가 뒤로가기로 돌아왔을 때, 보던 목록 화면을 그대로 복원해주는 AJAX 캐싱 유틸리티
$.CashingAjax = function (pm) {
   

    $(document).click(function () {
     
        sessionStorage.setItem(pm.cashing_id + "_list_data", $(pm.list_id).html());
        sessionStorage.setItem(pm.cashing_id + "_category_list", $(pm.category_list_id).html());
        sessionStorage.setItem(pm.cashing_id + "_scroll_top", $(window).scrollTop());
        sessionStorage.setItem(pm.cashing_id + "_page", $(pm.list_id).attr("data-page"));

        if (pm.list_params != null && pm.list_params != "") {
            if (pm.list_params.length > 0) {
                for (var icnt = 0; icnt < pm.list_params.length; icnt++) {
                    sessionStorage.setItem(pm.cashing_id + pm.list_params[icnt], getParameter(pm.list_params[icnt]));
                }
            }
        }
        if (pm.more_id != "") {
            sessionStorage.setItem(pm.cashing_id + "more_list", $(pm.more_id).hasClass("hidden") ? "TRUE" : "FALSE");
        }

        if (pm.total_cnt_id != "") {
            sessionStorage.setItem(pm.cashing_id + "total_cnt", $(pm.total_cnt_id).text());
        }
    });

    //뒤로왔을때 상품 유지
    window.addEventListener('pageshow', function (event) {
       
        if (event.persisted || window.performance && window.performance.navigation.type == 2) {
         
            //데이터 가져오기
            var list_data = sessionStorage.getItem(pm.cashing_id + "_list_data");
            var scroll_top = sessionStorage.getItem(pm.cashing_id + "_scroll_top");
            var category_list = sessionStorage.getItem(pm.cashing_id + "_category_list");
            var page = sessionStorage.getItem(pm.cashing_id + "_page");

         
            //데이터 설정
            $(pm.list_id).html(list_data);
            $(pm.list_id).attr("data-page", page);
            //pm.scroll_obj.scrollTop(scroll_top);
            $(window).scrollTop(scroll_top);

            // 카테고리 캐싱 설정
            // @TODO: 선택한 카테고리 표기
            $(pm.category_list_id).html(category_list);
            if ($('.swiper-slide').length > 1) {
                new Swiper('.category-wrap.swiper-container', {
                    slidesPerView: 'auto',
                    spaceBetween: 0,
                    speed: 200,
                    pagination: {
                        el: '.swiper-pagination'
                    }
                });
            }

            //파라미터 설정
            if (pm.list_params != null && pm.list_params != "") {
                if (pm.list_params.length > 0) {
                    for (var icnt = 0; icnt < pm.list_params.length; icnt++) {
                        var param_data = sessionStorage.getItem(pm.cashing_id + pm.list_params[icnt]);
                        setParameter(pm.list_params[icnt], param_data);

                        //파라미터 옵션 예외처리
                        if (pm.list_params[icnt] == "data-option") {
                            $(".jsFilter").removeClass("on");
                            for (var jcnt = 0; jcnt < $(".jsFilter").length; jcnt++) {
                                if ($(".jsFilter").eq(jcnt).attr("data-option") == param_data) {
                                    $(".jsFilterOpen").html($(".jsFilter").eq(jcnt).html());
                                    $(".jsFilter").eq(jcnt).addClass("on");
                                }
                            }
                        }
                    }
                }
            }

            //수량 처리
            if (pm.total_cnt_id != "") {
                var total_cnt = sessionStorage.getItem(pm.cashing_id + "total_cnt");
                $(pm.total_cnt_id).text(total_cnt);
            }

            //더보기 처리
            if (pm.more_id != "") {
                var more_list = sessionStorage.getItem(pm.cashing_id + "more_list");
                if (more_list == "FALSE") {
                    $(pm.more_id).removeClass("hidden")
                }
            }
            pm.fn_cashing();
        } else {
          
            pm.fn_load();
        }
    }, false);

    function getParameter(key) {
        return $(pm.list_id).attr(key);
    }

    function setParameter(key, val) {
        $(pm.list_id).attr(key, val);
    }
};

/* 쿠키추가 */
function setCookie(cookie_name, value, days) {
    var exdate = new Date();
    var cookie_value;

    exdate.setDate(exdate.getDate() + days);
    cookie_value = escape(value) + ((days == null) ? '' : '; expires =' + exdate.toUTCString());
    document.cookie = cookie_name + '=' + cookie_value;
}

/* 쿠키 가져오기 */
function getCookie(cookie_name) {
    return document.cookie.indexOf(cookie_name);
}

/* 쿠키체크 후 팝업 열기 */
function showNotice(selector, cookie_name) {
    if (getCookie(cookie_name) < 0) {
        openPanel(document.querySelector(selector));
    }
}

/* 모바일 유형 */
function checkMobile() {
    var varUA = navigator.userAgent.toLowerCase(); //userAgent 값 얻기
    if (varUA.indexOf('android') > -1) {
        //안드로이드
        return "android";
    } else if (varUA.indexOf("iphone") > -1 || varUA.indexOf("ipad") > -1 || varUA.indexOf("ipod") > -1) {
        //IOS
        return "ios";
    } else {
        //아이폰, 안드로이드 외
        return "other";
    }
}

/**
 * 팝업 열림 여부 확인 (네이티브에서 호출용)
 *
 * 사용법:
 * - window.isAnyPopupOpen() → true/false 반환
 * - 채용공고 팝업 또는 인재 팝업이 열려있으면 true
 */
/**
 * 알림/확인 다이얼로그(layer-popup) 열림 여부
 * - commonAlert, commonConfirm 등 openPopup()으로 띄운 팝업은 body에 .layer-popup.in 으로 붙음
 */
window.isLayerPopupOpen = function() {
    return document.querySelectorAll('.layer-popup.in').length > 0;
};

/**
 * 가장 위에 열린 다이얼로그 1개를 닫음 (뒤로가기용)
 * - 닫았으면 true, 열린 다이얼로그가 없으면 false 반환
 */
window.closeTopLayerPopup = function() {
    var openPopups = document.querySelectorAll('.layer-popup.in');
    var topPopup = openPopups[openPopups.length - 1];
    if (!topPopup) {
        return false;
    }
    if (typeof window.closePopup === 'function') {
        window.closePopup(topPopup);
    } else {
        topPopup.classList.remove('in');
    }
    return true;
};

window.isAnyPopupOpen = function() {
    if (typeof window.isJobPostPopupOpen === 'function' && window.isJobPostPopupOpen()) {
        return true;
    }
    if (typeof window.isHrPostPopupOpen === 'function' && window.isHrPostPopupOpen()) {
        return true;
    }

    return false;
};

/**
 * Android/iOS WebView 뒤로가기 버튼 커스텀 핸들러 (네이티브 → JS 호출)
 *
 * 사용법:
 * - Android onBackPressed()에서: mWebView.evaluateJavascript("handleAndroidBack()", null);
 * - iOS WKNavigationDelegate에서: webView.evaluateJavaScript("handleAndroidBack();", completionHandler: nil)
 *
 * 동작:
 * - 홈 화면(/)에서는 JS에서 절대 뒤로가기 실행하지 않음 (네이티브에서도 차단)
 * - 커스텀 규칙에 등록된 페이지는 지정한 URL로 이동
 * - 그 외 페이지는 일반 history.back() 처리
 */
function handleAndroidBack() {
    try {
        // 알림/확인 다이얼로그가 떠 있으면 가장 먼저 닫기
        if (window.isLayerPopupOpen && window.isLayerPopupOpen()) {
            window.closeTopLayerPopup();
            return;
        }

        // 열려있는 패널 먼저 확인 및 닫기 (로그인 안내, 길찾기, 공유하기 등)
        if (closeOpenLayerPanel()) {
            return;
        }

        // 튜토리얼은 상세 팝업 위에 떠 있으므로 가장 먼저 닫기
        if (typeof window.isTutorialOpen === 'function' && window.isTutorialOpen()) {
            window.closeTutorialPopup();
            return;
        }

        if (window.isJobPostPopupOpen && window.isJobPostPopupOpen()) {
            window.closeJobPostPopup();
            return;
        }

        if (window.isHrPostPopupOpen && window.isHrPostPopupOpen()) {
            window.closeHrPostPopup();
            return;
        }

        if (typeof window.isChangeAreaOpen === 'function' && window.isChangeAreaOpen()) {
            $('#changeArea').removeClass('on');
            if (typeof window.isAdvancedSearchOpen === 'function' && window.isAdvancedSearchOpen()) {
                $('body, html').css({
                    'overflow': 'auto', 'overflow-y': 'auto', 'position': 'relative',
                    'top': 'auto', 'left': 'auto', 'right': 'auto', 'width': 'auto', 'height': 'auto'
                }).removeClass('no-scroll');
            } else {
                window.restorePanelClosedState();
            }
            return;
        }

        if (typeof window.isAdvancedSearchOpen === 'function' && window.isAdvancedSearchOpen()) {
            $('#advancedSearch').removeClass('on');
            window.restorePanelClosedState();
            return;
        }

        // 현재 경로만 추출 (쿼리 파라미터 제외)
        const current = location.pathname;

        // 홈 화면(/)에서는 JS에서 절대 뒤로가기 실행하지 않음
        if (current === "/") {
            return;
        }

        // 알림(from=match)으로 들어온 페이지는 정해진 목적지로 이동
        var matchBackUrl = getMatchEntryBackUrl();
        if (matchBackUrl) {
            location.replace(matchBackUrl);
            return;
        }

        if (backFromLoginAfterJoin(current)) {
            return;
        }

        // 회원가입 완료 페이지: SNS 가입은 이 페이지의 추가정보 입력(적용하기)에서 계정이 생성된다.
        // 아직 가입 전(JOIN_PENDING)이면 가입을 취소하고 로그인 화면으로 보낸다.
        // 이미 가입이 끝난 상태라면 기존처럼 아무 동작도 하지 않는다.
        if (current.indexOf('/member/join_mem_finish') > -1) {
            if (typeof JOIN_PENDING !== 'undefined' && JOIN_PENDING) {
                location.replace('/member/login');
            }
            return;
        }

        // 약관 동의 단계(개인 step3 / 기업 step5): 가입을 취소하고 로그인 화면으로 보낸다.
        // history.back()으로 두면 NICE 인증 페이지로 돌아가 흐름이 꼬인다.
        if (current.indexOf('/member/join_mem_step3') > -1 ||
            current.indexOf('/member/join_comp_step5') > -1) {
            location.replace('/member/login');
            return;
        }

        // chat_view / trade_view 페이지는 backUrl(또는 from) 파라미터 기반으로 뒤로가기 처리
        if (current.indexOf('/chat/chat_view') > -1 || current.indexOf('/chat/trade_view') > -1) {
            const params = new URLSearchParams(window.location.search);
            let backUrl = params.get('backUrl') ? decodeURIComponent(params.get('backUrl')) : null;

            if (!backUrl) {
                const from = params.get('from') || '';
                const backMap = {
                    applied: '/chat/chat_list',
                    proposed_job: '/chat/chat_list',
                    talent_received: '/chat/index_comp',
                    talent_sent: '/chat/index_comp',
                    hr_list: '/chat/index_comp',
                    job_list: '/chat/chat_list'
                };
                backUrl = backMap[from] || '/chat/index_comp';
            }

            location.replace(backUrl);
            return;
        }

        // 이력서 작성 페이지: 미리보기(hr_post)를 다녀온 경우 직전 이력이 미리보기 화면이라
        // history.back()을 쓰면 두 화면을 오가게 된다. 목록으로 직접 보낸다
        // (미리보기 화면 자체는 아래 history.back()을 타서 작성 페이지로 복귀한다)
        if (current.indexOf('/mypage/resume_write1') > -1) {
            if (typeof clearResumeDraft === 'function') {
                clearResumeDraft($("[name='ru_idx']").val() || "0");
            }
            location.replace('/recruit/job_list');
            return;
        }

        // 뒤로가기 커스텀 규칙 맵
        const backCustomMap = {
            // /compage/index → 홈화면
            "/compage/index": "/",
            // 채팅 페이지 → 구인 목록
            "/chat/index_comp": "/recruit/job_list",
            "/chat/chat_list": "/recruit/job_list"
        };

        // 현재 페이지가 커스텀 목록에 포함되어 있나요?
        for (const key in backCustomMap) {
            // startsWith를 사용하여 경로 패턴 매칭
            if (current.startsWith(key)) {
                // 커스텀 대상 페이지 → 지정한 URL로 이동 (히스토리에 쌓이지 않도록 replace 사용)
                location.replace(backCustomMap[key]);
                return;
            }
        }

        // 커스텀 페이지가 아니면 일반 history.back() 처리
        if (window.history.length > 1) {
            history.back();
        } else {
            // 히스토리가 없으면 홈으로 이동 (replace 사용)
            location.replace("/");
        }

    } catch (error) {
        // 오류 발생 시 기본 동작 (뒤로가기)
        if (window.history.length > 1) {
            history.back();
        } else {
            // 히스토리가 없으면 홈으로 이동 (replace 사용)
            location.replace("/");
        }
    }
}

// 네이티브 다운로드 브릿지 호출
function triggerNativeDownload(url, fileName) {
    if (!url) {
        console.log("[NATIVE_DOWNLOAD] URL 없음");
        return;
    }

    var payload = JSON.stringify({ url: url, fileName: fileName ? fileName : "" });
   

    if (typeof APP_NOWAPK !== 'undefined' && APP_NOWAPK.downloadFile) {
    
        APP_NOWAPK.downloadFile(payload);
    } else if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.downloadFile) {
     
        window.webkit.messageHandlers.downloadFile.postMessage(payload);
    } else {
       
        window.open(url, "_blank");
    }
}

function triggerNativeOpen(url, fileName) {
    if (!url) {
        console.log("[NATIVE_OPEN] URL 없음");
        return;
    }

    var payload = JSON.stringify({ url: url, fileName: fileName ? fileName : "" });
   

    if (typeof APP_NOWAPK !== 'undefined' && APP_NOWAPK.openFile) {
       
        APP_NOWAPK.openFile(payload);
    } else if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.downloadFile) {
       
        window.webkit.messageHandlers.downloadFile.postMessage(payload);
    } else {
       
        window.open(url, "_blank");
    }
}
