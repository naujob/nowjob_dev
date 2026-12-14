<?php
$app_base_url = rtrim($this->config->item('app_base_url') ?: base_url(), '/');
$app_base_host = parse_url($app_base_url, PHP_URL_HOST);
$is_nowjob_domain = ($app_base_host === 'nowjob.co.kr');
// 날짜·시간 선택 도구(wheel, rolldate, flatpickr)를 쓰지 않는 화면 묶음: 채용(recruit)·인재(resume)·홈(home)·회원(member)
// 이 화면들에서는 해당 파일을 불러오지 않는다. 이 컨트롤러의 화면에 날짜 선택을 새로 넣게 되면 목록에서 빼야 한다.
$skip_date_libs = in_array(strtolower($this->router->fetch_class()), array('recruit', 'resume', 'home', 'member'), true);
?>
<!DOCTYPE html>
<!-- 모바일 다국어: 주소는 그대로 두고 site_lang 쿠키로만 언어를 정한다 (data-lang-mode="cookie" → JS lang_url()이 /zh 를 붙이지 않음) -->
<html lang="<?= site_lang_html_attr() ?>" data-lang-mode="cookie">

<head>
  <meta charset="UTF-8">
  <?php // JS 번역 함수 t() + 중국어일 때 문구 사전(zh.js) 로드 — PC와 같은 파일을 사용 ?>
  <?= site_lang_head_tags($app_base_url, true) ?>
  <script>
    // NICE 본인인증에서 뒤로가기로 회원가입 시작 페이지(join_start)에 돌아온 경우:
    // 화면이 한 번도 그려지지 않도록 head에서 숨기고 로그인 페이지로 보낸다.
    // (join_start가 NICE 이동 직전에 남긴 플래그 nice_auth_started 기준)
    (function() {
      try {
        if (sessionStorage.getItem('nice_auth_started') !== 'Y') return;
        sessionStorage.removeItem('nice_auth_started');
        var nav = (window.performance && performance.getEntriesByType) ? performance.getEntriesByType('navigation')[0] : null;
        if (nav && nav.type === 'back_forward' && location.pathname.indexOf('/member/join_start') === 0) {
          document.documentElement.style.visibility = 'hidden';
          location.replace('/member/login');
        }
      } catch (e) {}
    })();
  </script>
  <!-- <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0"> -->
  <meta name="viewport" content="width=460, user-scalable=no">
  <title>나우잡 | 내 주변 일자리. 맞춤형 구인구직 플랫폼</title>
  <?php if ($is_nowjob_domain) : ?>
    <meta name="description" content="내 주변 지금 뜨는, 좋은 일자리 나우잡(NOWJOB)! 나에게 딱맞는 채용 정보와 전국 직종별 공고를 지금 바로 확인해보세요.">
    <meta name="format-detection" content="address=no, email=no, telephone=no">
    <meta name="naver-site-verification" content="20459c5bd907c133c314dd88161a57f212fce831" />
    <meta property="og:description" content="내 주변 지금 뜨는, 좋은 일자리 나우잡(NOWJOB)! 나에게 딱맞는 채용 정보와 전국 직종별 공고를 지금 바로 확인해보세요.">
    <meta name="keywords" content="나우잡, NOWJOB,구인구직, 외국인채용, 알바, 급구, 일자리, 채용, 일당">
  <?php endif; ?>
  <?php
  $request_uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
  $is_login_page = (strpos($request_uri, '/member/login') !== false) || (strpos($request_uri, '/member/nowjob_login') !== false);
  $is_home_page = (strpos($request_uri, '/home') !== false) || (strpos($request_uri, '/index_mem') !== false);
  $is_splash_page = (strpos($request_uri, '/home/splash') !== false);
  ?>
  <?php if ($is_login_page) : ?>
    <link rel="preload" as="image" href="/resource/shop/mobile/img/member/nowjob-back-logo.v3.jpg?vs=<?= getFileVersion('/resource/shop/mobile/img/member/nowjob-back-logo.v3.jpg') ?>" fetchpriority="high">
    <link rel="preload" as="image" href="/resource/shop/mobile/img/member/ic-naver-login.svg?vs=<?= getFileVersion('/resource/shop/mobile/img/member/ic-naver-login.svg') ?>">
    <link rel="preload" as="image" href="/resource/shop/mobile/img/member/ic-kakao-login.svg?vs=<?= getFileVersion('/resource/shop/mobile/img/member/ic-kakao-login.svg') ?>">
    <link rel="preload" as="image" href="/resource/shop/mobile/img/member/ic-google-login.svg?vs=<?= getFileVersion('/resource/shop/mobile/img/member/ic-google-login.svg') ?>">
    <link rel="preload" as="image" href="/resource/shop/mobile/img/member/ic-nowjob-login.svg?vs=<?= getFileVersion('/resource/shop/mobile/img/member/ic-nowjob-login.svg') ?>">
  <?php elseif ($is_splash_page) : ?>
    <link rel="preload" as="image" href="/resource/shop/mobile/img/splash.jpg?vs=<?= getFileVersion('/resource/shop/mobile/img/splash.jpg') ?>">
  <?php elseif ($is_home_page) : ?>
    <link rel="prefetch" as="image" href="/resource/shop/mobile/img/member/nowjob-back-logo.v3.jpg">
  <?php endif; ?>
  <link rel="shortcut icon" href="/resource/favicon.ico">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <!-- Script -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
  <?= getCashJs(RES_PATH . "/js/lib/jquery-3.5.1.min.js") ?>
  <!-- <?= getCashJs(RES_PATH . "/js/lib/mobiscroll.jquery.min.js") ?> -->
  <?php // proj4.js(좌표 변환)는 유일한 사용처인 _layout/addr_search_api.php 에서 직접 불러온다 ?>
  <?= getCashJs(RES_PATH . "/js/lib/preview/jquery.magnific-popup.min.js") ?>
  <?= getCashJs(RES_PATH . "/js/add.js") ?>
  <?= getCashJs(RES_PATH . "/js/format-utils.js") ?>
  <?= getCashJs(RES_PATH . "/js/logger.js") ?>
  <?= getCashJs(RES_PATH . "/js/kakao-map-loader.js") ?>
  <!-- 파일 수정 시간 기반 버전 관리 (파일 변경 시 자동으로 새 버전 로드) -->
  <script src="/resource/shop/common/js/common.js?vs=<?= getFileVersion('/resource/shop/common/js/common.js') ?>"></script>

  <!-- Style -->
  <?= getCachCss(RES_PATH . "/css/keen-slider.min.css") ?>
  <!-- <?= getCachCss(RES_PATH . "/js/lib/mobiscroll.jquery.min.css") ?> -->
  <?= getCachCss(RES_PATH . "/css/main.css") ?>
  <?= getCachCss(RES_PATH . "/js/lib/preview/magnific-popup.css") ?>
  <?= getCachCss(RES_PATH . "/css/add.css") ?>
  <?= getCachCss("/resource/shop/mobile/css/m_lang_switch.css") ?>

  <!-- Google tag (gtag.js) -->
  <script async src="https://www.googletagmanager.com/gtag/js?id=G-PXR9Q1W94K"></script>
  <script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
      dataLayer.push(arguments);
    }
    gtag('js', new Date());
    gtag('config', 'G-PXR9Q1W94K');
  </script>

  <!-- Google Tag Manager -->
  <script>
    (function(w, d, s, l, i) {
      w[l] = w[l] || [];
      w[l].push({
        'gtm.start': new Date().getTime(),
        event: 'gtm.js'
      });
      var f = d.getElementsByTagName(s)[0],
        j = d.createElement(s),
        dl = l != 'dataLayer' ? '&l=' + l : '';
      j.async = true;
      j.src =
        'https://www.googletagmanager.com/gtm.js?id=' + i + dl;
      f.parentNode.insertBefore(j, f);
    })(window, document, 'script', 'dataLayer', 'GTM-TQC25Z8B');
  </script>
  <!-- End Google Tag Manager -->

  <!-- Meta Pixel Code -->
  <script>
    ! function(f, b, e, v, n, t, s) {
      if (f.fbq) return;
      n = f.fbq = function() {
        n.callMethod ?
          n.callMethod.apply(n, arguments) : n.queue.push(arguments)
      };
      if (!f._fbq) f._fbq = n;
      n.push = n;
      n.loaded = !0;
      n.version = '2.0';
      n.queue = [];
      t = b.createElement(e);
      t.async = !0;
      t.src = v;
      s = b.getElementsByTagName(e)[0];
      s.parentNode.insertBefore(t, s)
    }(window, document, 'script',
      'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '869026064607445');
    fbq('track', 'PageView');
  </script>
  <noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id=869026064607445&ev=PageView&noscript=1" /></noscript>
  <!-- End Meta Pixel Code -->
  <?php if (is_app_ad_enabled()) : ?>
  <!-- Google AdSense 광고 스크립트: 모바일 앱 WebView 신버전에서만 로드 (목록 광고 칸 채우기는 inline-ads.js) -->
  <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-7573726661605583"
    crossorigin="anonymous"></script>
  <?php endif; ?>
</head>

<body>
  <!-- Google Tag Manager (noscript) -->
  <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-TQC25Z8B"
      height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
  <!-- End Google Tag Manager (noscript) -->

  <style>
    /* 기본 스타일 */
    body {
      margin: 0;
      overflow: hidden;
    }

    /*
      .page-transition {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background: #fff;
        z-index: 9999;
        / * transform-origin: right center; * /
        transform-origin: left center; / * 반대 방향에서 시작 * /
        transform: scaleX(0);
        / * transition: transform 0.6s ease-in-out; * /
        transition: transform 0.6s ease-in-out, box-shadow 0.6s ease-in-out;
        box-shadow: none;
      }
      .page-transition.active {
        / * perspective: 1000px;
        transform: rotateY(90deg);
        transition: transform 0.6s ease-in-out; * /
        transform: scaleX(1);
        box-shadow: -5px 0 15px rgba(0, 0, 0, 0.5); / * 흐릿한 음영 효과 * /
      }
      */
  </style>
  <!-- <div id="pageTransition" class="page-transition"></div> -->

  <div id="app">
    <?= $contents ?>
  </div><!-- //#app -->

  <?php
  // 언어 전환 플로팅 버튼 (모든 화면 공통)
  // 화면 안에 이미 스위치가 있으면(목록 헤더, 상세 상단) 중복이라 생략
  // 하단 메뉴가 있는 화면이면 data-nav="true"로 메뉴 위에 올린다 (위치: css/m_lang_switch.css)
  $has_bottom_nav = (strpos((string)$contents, 'class="bottom-nav"') !== false);
  // 화면 본문(헤더·상세 상단)에서 이미 스위치를 그렸는지: partial 이 그릴 때 남긴 표시로 판단 (HTML 문자열 검사 대신)
  $lang_switch_drawn = !empty($GLOBALS['lang_switch_drawn']);
  // 플로팅 스위치를 그릴 화면 목록 (class/method 쌍). 본문에 스위치가 없는 화면만 넣는다
  //  - job_post, hr_post: 플로팅 액션 그룹(stack 스위치)이 있는 화면. 미리보기(?preview=1)는 그룹을 빼므로 뷰가 $GLOBALS['lang_switch_drawn']을 남겨 플로팅도 막는다
  //  - job_list, hr_list, company 는 뺐다: list_v2 상단 바에 헤더 스위치가 항상 그려져 플로팅 조건($lang_switch_drawn)에서 걸러지므로 뜨지 않았다
  //    상단 바 스위치를 끄는 화면이 생기면 그때 여기에 다시 넣는다
  //  - job_map, hr_map 은 플로팅 대상이 아니다 (상단 바 스위치를 뺐고, 본문에 숨김 규칙이 따로 있다)
  $lang_switch_float_pages = array(
    'recruit' => array('job_post'),
    'resume'  => array('hr_post'),
  );
  // 현재 화면이 플로팅 대상인지 (class/method 는 소문자로 비교)
  $lang_switch_fetch_class = strtolower($this->router->fetch_class());
  $lang_switch_fetch_method = strtolower($this->router->fetch_method());
  $lang_switch_float_page = (isset($lang_switch_float_pages[$lang_switch_fetch_class]) && in_array($lang_switch_fetch_method, $lang_switch_float_pages[$lang_switch_fetch_class], true));
  // 플로팅 스위치 출력 조건: 본문에 스위치가 없고($lang_switch_drawn = false) 현재 화면이 플로팅 대상($lang_switch_float_page = true)일 때만 그린다
  // 두 조건이 모두 참일 때만 partial 을 'float' 모드로 include 한다 (보일 버튼이 없으면 partial 이 아무것도 그리지 않음)
  if (!$lang_switch_drawn && $lang_switch_float_page) :
    $lang_switch_variant = 'float';
    $lang_switch_nav = $has_bottom_nav;
    include(APPPATH . 'views/mobile/_partial/lang_switch.php');
  endif;
  ?>

  <?php
  // 기업회원일 때 기업정보 입력 팝업 포함
  if ($this->user->isLogin() && $this->user->getUserType() == 'COMP') {
    include_once(get_base_url() . '/application/shop/views/mobile/_partial/comp_info_popup.php');
  }
  // 추천인재 정보 제공 동의 팝업 (mm_agree_ad 빈값 회원, 로그인 세션당 1회)
  include_once(get_base_url() . '/application/shop/views/_partial/agree_ad_popup.php');
  ?>


  <!-- Script -->
  <?= getCashJs(RES_PATH . "/js/lib/lozad.min.js") ?>
  <?= getCashJs(RES_PATH . "/js/lib/keen-slider.js") ?>
  <?php if (!$skip_date_libs) : // 날짜·시간 선택 도구: 쓰는 화면에서만 불러온다 ?>
  <?= getCashJs(RES_PATH . "/js/lib/wheel.min.js") ?>
  <?= getCashJs(RES_PATH . "/js/lib/rolldate.min.js") ?>
  <?= getCashJs(RES_PATH . "/js/lib/flatpickr.js") ?>
  <?= getCashJs(RES_PATH . "/js/lib/l10n/ko.js") ?>
  <?= getCashJs(RES_PATH . "/js/lib/plugins/monthSelect/index.js") ?>
  <?php endif; ?>

  <?= getCashJs(RES_PATH . "/js/main.js") ?>
  <?php // 화면 전용 언어 규칙 표 (쿠키 이름·주소 패턴의 단일 출처: i18n_helper.php :: site_lang_scope_rules) ?>
  <script>window.SITE_LANG_SCOPE_RULES = <?= json_encode(site_lang_scope_rules(), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
  <?php // 언어 전환 스크립트: 글자 옮기기 → 상세 팝업 갱신 → 스위치 동작 순서 (앞의 것이 뒤의 것이 쓰는 window 함수를 만든다). 플로팅 숨김은 마크업 뒤에서 따로 돈다 ?>
  <?= getCashJs("/resource/shop/mobile/js/m_lang_text.js") ?>
  <?= getCashJs("/resource/shop/mobile/js/m_lang_detail.js") ?>
  <?= getCashJs("/resource/shop/mobile/js/m_lang_switch.js") ?>
  <?= getCashJs("/resource/shop/mobile/js/m_lang_float.js") ?>

  <input type="hidden" id="is_login" name="is_login" value="<?= $this->user->isLogin() == true ? "Y" : "N" ?>" />
  <input type="hidden" id="user_id" name="user_id" value="<?= $this->user->isLogin() == true ? $this->user->getUserId() : "" ?>" />
  <input type="hidden" id="os_type" name="os_type" value="<?= $this->common->getSession("os_type") ?>" />
  <?php $current_user_info = $this->user->isLogin() ? $this->user->getCurrentUserInfo() : []; ?>
  <script>
    window.NOWJOB_COMP_INFO = {
      isLogin: <?= $this->user->isLogin() ? 'true' : 'false' ?>,
      userType: '<?= $this->user->isLogin() ? $this->user->getUserType() : '' ?>',
      // hasCompCert: true면 "기업회원이고 사업자등록번호가 입력/인증된 상태"를 의미합니다.
      hasCompCert: <?= ($this->user->isLogin() && $this->user->getUserType() == 'COMP' && !empty($current_user_info["mm_comp_num"])) ? 'true' : 'false' ?>
    };
  </script>

  <!-- 푸시 알림 클릭 처리 전역 스크립트 -->
  <script>
    /**
     * 푸시 알림 클릭 시 Android/iOS 네이티브 앱에서 호출되는 함수
     * @param {string} url - 푸시 알림으로 전달받은 URL
     * 
     * Android: 네이티브 앱에서 직접 JavaScript 함수 호출
     * iOS: 네이티브 앱에서 window.onPushOpen(url) 호출 필요
     */
    window.onPushOpen = function(url) {
      // URL이 유효한지 확인
      if (!url || url.trim() === '') {
        return;
      }

      try {
        // URL 정규화 (상대 경로인 경우 절대 경로로 변환)
        var normalizedUrl = url;
        if (url.startsWith('/')) {
          normalizedUrl = window.location.origin + url;
        }

        // 페이지 이동
        window.location.href = normalizedUrl;

      } catch (error) {
        // 에러 발생 시 기본 동작으로 fallback
        try {
          window.location.href = url;
        } catch (fallbackError) {
          // Fallback도 실패하면 무시
        }
      }
    };

    console.log('📱 onPushOpen 함수가 전역에 등록되었습니다.');








    // 쿠키 가져오기 함수
    function getCookie(name) {
      var value = "; " + document.cookie;
      var parts = value.split("; " + name + "=");
      if (parts.length == 2) return parts.pop().split(";").shift();
      return '';
    }

    function setCookie(name, value, days) {
      var expires = "";
      if (days) {
        var date = new Date();
        date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
        expires = "; expires=" + date.toUTCString();
      }
      document.cookie = name + "=" + (value || "") + expires + "; path=/";
    }


    // 로그인 성공 후 FCM 토큰을 로그인한 사용자와 연결하는 함수 (Promise 반환)
    window.connectFCMTokenToUser = function() {
      return new Promise(function(resolve, reject) {
        var deviceUuid = getCookie('uuid') || '';
        console.log('🔐 로그인 성공 후 FCM 토큰을 사용자와 연결 시작', deviceUuid);

        if (!deviceUuid) {
          console.warn('⚠️ 디바이스 UUID가 없어서 연결을 건너뜁니다.');
          resolve(false); // UUID 없어도 페이지 이동은 진행
          return;
        }

        $.ajax({
          url: '/common_proc/connect_token_to_user',
          type: 'POST',
          data: {
            uuid: deviceUuid
          },
          timeout: 3000, // 3초 타임아웃 설정
          success: function(response) {
            console.log('🔐 FCM 토큰 사용자 연결 성공 - 응답: ' + JSON.stringify(response));
            if (response.code === "00") {
              console.log('✅ FCM 토큰이 로그인한 사용자와 성공적으로 연결되었습니다.');
              resolve(true);
            } else {
              console.error('❌ FCM 토큰 사용자 연결 실패: ' + response.msg);
              resolve(false); // 실패해도 페이지 이동은 진행
            }
          },
          error: function(xhr, status, error) {
            console.error('🔐 FCM 토큰 사용자 연결 실패:', error);
            console.error('상태 코드:', xhr.status);
            console.error('응답 텍스트:', xhr.responseText);
            resolve(false); // 에러가 나도 페이지 이동은 진행
          }
        });
      });
    };
  </script>
</body>

</html>
<script>
  // iOS 권한 결과 콜백이 없는 페이지에서도 공통 처리
  (function initLocationPermissionHandler() {
    if (typeof window.onLocationPermissionResult === 'function') return;

    function normalizePermissionStatus(value) {
      if (value === true || value === "true" || value === "granted" || value === 1 || value === "1") {
        return "granted";
      }
      if (value === false || value === "false" || value === "denied" || value === 0 || value === "0" || value === "never_ask_again") {
        return value === "never_ask_again" ? "never_ask_again" : "denied";
      }
      if (value === "restricted") return "restricted";
      if (value === "not_determined") return "not_determined";
      return null;
    }

    window.onLocationPermissionResult = function(status) {
      var normalized = normalizePermissionStatus(status);
      if (!normalized) return;

      try {
        localStorage.setItem("nowjob_location_permission_status", normalized);
      } catch (e) {}

      if (normalized === "denied" || normalized === "never_ask_again") {
        if (window.location.pathname !== "/member/join_mem_finish") {
          window.location.href = "/member/join_mem_finish";
        }
      }
    };
  })();

  // 경로 정규화 함수 (trailing slash, 동적 ID 등 일관성 유지)
  function normalizePath(path) {
    if (!path) return '';
    // 쿼리 파라미터 제거
    return path.split('?')[0].replace(/\/$/, ''); // trailing slash 제거
  }

  // 커스텀 방문 기록 관리 같은 페이지 중복 방지(히스토리에 push 하지 않음), splash 페이지 예외 처리 포함
  (function manageHistory() {
    const rawCurrentPath = window.location.pathname;
    const currentPath = normalizePath(rawCurrentPath); // 정규화된 경로
    const currentPageFull = window.location.pathname + window.location.search;
    const currentPage = normalizePath(currentPageFull); // 정규화된 full URL ex) /chat/chat_view/123?from=applied 
    // 문자열 -> 객체로 변환 historyStack = ['/home/main', '/product/list', '/product/list/']
    const historyStack = JSON.parse(sessionStorage.getItem('historyStack')) || []; // 방문 기록 스택

    // splash 페이지는 히스토리 스택에 추가하지 않음 (뒤로가기 시 splash로 이동하는 문제 방지)
    if (currentPath === '/home/splash') {
      return;
    }

    // ⭐ 연속된 중복 제거 ['/home/main', '/product/list', '/product/list/'] => ['/home/main', '/product/list']
    while (historyStack.length > 1) {
      const last = normalizePath(historyStack[historyStack.length - 1]);
      const prev = normalizePath(historyStack[historyStack.length - 2]);
      if (last === prev) {
        historyStack.pop();
      } else {
        break;
      }
    }

    // 마지막 페이지 확인
    const lastPageRaw = historyStack[historyStack.length - 1]; // 마지막 페이지를 의미
    const lastPath = normalizePath(lastPageRaw);

    // ⭐ 같은 페이지면 무시
    if (lastPath === currentPath) {
      return;
    }

    // ⭐ 새로운 항목 추가 (모든 다른 페이지)
    historyStack.push(currentPage);

    sessionStorage.setItem('historyStack', JSON.stringify(historyStack));

  })();

  // ⭐ customBack() 함수는 add.js에서 로드됨 (모든 페이지에서 사용 가능)
  // iOS 스와이프 뒤로가기 시 네이티브에서 호출



  // Android는 네이티브 앱에서 customBack() 함수를 직접 호출하여 뒤로가기 처리
  // iOS는 네이티브 앱의 allowsBackForwardNavigationGestures 설정으로 제어
</script>