<style>
    .page.page-login {
        margin-top: 110px;
    }

    /* 토스트 메시지 (자동으로 사라지는 안내) */
    .gphone-toast-msg {
        position: fixed;
        bottom: 100px;
        left: 50%;
        transform: translateX(-50%);
        background: rgba(0, 0, 0, 0.75);
        color: #fff;
        padding: 14px 24px;
        border-radius: 12px;
        font-size: 15px;
        line-height: 1.5;
        z-index: 10001;
        opacity: 0;
        white-space: pre-line;
        text-align: center;
        max-width: 90%;
        transition: opacity 0.3s ease;
        pointer-events: none;
    }

    .gphone-toast-msg.gphone-toast-show {
        opacity: 1;
    }

    /* 팝업이 열려 있을 때는 모달 안 가운데에 표시 (gPhoneToast가 #sns-phone-sheet에 붙임) */
    .sns-phone-sheet .gphone-toast-msg {
        position: absolute;
        top: 50%;
        left: 50%;
        bottom: auto;
        transform: translate(-50%, -50%);
        width: max-content;
        max-width: 80%;
        z-index: 1;
    }
    .sns-phone-sheet .gphone-toast-msg.gphone-toast-show {
        opacity: 1;
    }

    /* SNS 전화번호 인증 팝업 — 모바일 gphone 팝업(main.css .bs-*, .inline-group, .form-text.gphone-input)과 값 통일, 가운데 모달 레이아웃 유지 */
    .sns-phone-sheet {
        position: relative;
        background: #fff;
        border-radius: 32px;
        padding: 32px 24px 36px;
        width: 400px;
        max-width: 90%;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    }
    .sns-phone-title-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }
    .sns-phone-title {
        font-size: 25px;
        font-weight: 700;
        color: #1B9D7D;
        margin: 0;
    }
    /* 닫기(X) 아이콘: 모바일 gphone-close-btn과 같은 SVG 배경 이미지 사용 */
    .sns-phone-btn-x {
        width: 36px;
        height: 36px;
        padding: 0;
        border: 0;
        background: transparent url("/resource/shop/mobile/img/ic_alert_close.svg") center / 1rem auto no-repeat;
        cursor: pointer;
        position: relative;
        top: -22px;
        right: -10px;
    }
    .sns-phone-desc {
        font-size: 15px;
        color: #888;
        font-weight: 600;
        margin: 0 0 28px;
    }
    .sns-phone-field {
        margin-bottom: 20px;
    }
    .sns-phone-auth-row {
        margin-bottom: 32px;
    }
    .sns-phone-label {
        font-size: 18px;
        font-weight: 700;
        color: #222;
        margin: 0 0 14px;
    }
    .sns-phone-inline {
        display: flex;
        gap: 6px;
        align-items: center;
    }
    .sns-phone-input-wrap {
        position: relative;
        flex: 1;
        min-width: 0;
        display: flex;
    }
    /* 전역 .form-text(밑줄형)를 모바일 .form-text.gphone-input과 같은 둥근 박스형으로 덮어씀 */
    .form-text.sns-phone-input {
        flex: 1;
        min-width: 0;
        width: 100%;
        height: 64px;
        padding: 0 0 0 10px;
        border: 1px solid gray;
        border-radius: 19px;
        font-size: 17px;
        font-weight: 700;
        color: #000;
        background: transparent;
        box-shadow: none;
        outline: 0;
    }
    .form-text.sns-phone-input:focus {
        border-color: #57CCAF;
        box-shadow: inset 0 0 0 1px #57CCAF, 0 0 0 3px rgba(87, 204, 175, 0.6);
    }
    .sns-phone-input-wrap .form-text.sns-phone-input {
        padding-right: 64px;
    }
    .sns-phone-timer {
        position: absolute;
        right: 6px;
        top: 50%;
        transform: translateY(-50%);
        color: #FF6D6D;
        font-size: 19px;
        font-weight: 600;
        white-space: nowrap;
        pointer-events: none;
    }
    .sns-phone-btn {
        border: none;
        cursor: pointer;
        white-space: nowrap;
    }
    /* 인증요청/확인 버튼: 모바일 .inline-group .btn:last-child 값 (90×66, radius 19, 19px/700) */
    .sns-phone-btn-tertiary {
        width: 90px;
        height: 66px;
        flex-shrink: 0;
        border-radius: 19px;
        font-size: 19px;
        font-weight: 700;
        color: #fff;
        background: #1B9D7D;
    }
    .sns-phone-btn-tertiary:active {
        background: #14715a;
    }
    .sns-phone-btn-tertiary:disabled {
        background: #ccc;
        cursor: not-allowed;
    }
    /* 하단 버튼: 모바일 .bs-actions 값 (높이 56, 24px, radius 40) */
    .sns-phone-btn-secondary {
        flex: 1;
        height: 56px;
        font-size: 24px;
        font-weight: 700;
        border-radius: 40px;
        background: #fff;
        color: #1B9D7D;
        border: 2px solid #1B9D7D;
    }
    .sns-phone-btn-secondary:active {
        background: #f0faf7;
    }
    .sns-phone-actions {
        display: flex;
        gap: 8px;
        margin-top: 8px;
    }

    /* SNS 자동 로그인 처리 중 로딩 (중복 계정 감지 → 홈 이동 전까지 빈 로그인 화면 대신 표시) */
    .login-loading {
        position: fixed;
        top: 0;
        right: 0;
        bottom: 0;
        left: 0;
        z-index: 3000;
        background: rgba(255, 255, 255, 0.92);
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
    .login-loading[data-visible="true"] {
        display: flex;
    }
    .login-loading[data-visible="false"] {
        display: none;
    }
    .login-loading-spinner {
        width: 48px;
        height: 48px;
        border: 4px solid #e0f2ed;
        border-top-color: #1B9D7D;
        border-radius: 50%;
        animation: login-loading-spin 0.8s linear infinite;
    }
    .login-loading-text {
        margin: 20px 0 0;
        font-size: 16px;
        font-weight: 600;
        color: #555;
    }
    @keyframes login-loading-spin {
        to {
            transform: rotate(360deg);
        }
    }

    /* 휴대폰 로그인 버튼 최근 로그인 배지 (간편로그인 아이콘 배지 스타일과 통일) */
    .login-form .btn-primary[data-recent="true"] {
        position: relative;
    }
    .login-form .btn-primary .recent-badge {
        position: absolute;
        top: -8px;
        right: -8px;
        background: red;
        color: #fff;
        font-size: 11px;
        font-weight: bold;
        padding: 4px 8px;
        border-radius: 12px;
        white-space: nowrap;
    }
    /* SNS 이미지(572×110)는 원래 비율을 유지: 칸 너비에 맞춰 자동 높이 (잘림·여백·늘어남 없음) */
    .page-login .social-login-buttons a {
        height: auto;
    }
    .page-login .social-login-buttons a img {
        width: 100%;
        height: auto;
    }

    /* 로그인 버튼 높이 = SNS 칸 높이 (기준 너비: .form-container, 간격 10px, 이미지 비율 572/110 ≈ 5.2)
       SNS 칸 너비 = (100cqw - 10px) / 2 → 칸 높이 = 칸 너비 / 5.2 */
    .page-login .form-container {
        container-type: inline-size;
    }
    .page-login .login-form .btn-primary {
        height: calc((100cqw - 10px) / 7.4);
        padding: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }
</style>
<?= getCachCss(RES_PATH . "/css/nv_login.css") ?>
<div id="content" class="page lg">
  <div class="lg-card">
    <div class="lg-vis">
      <img src="/resource/shop/mobile/img/member/ic-nowjob-logo.svg" alt="NOW JOB">
      <h2><?= t('지금 나우잡에서') ?><br><?= t('일자리를 찾아보세요') ?></h2>
      <p><?= t('알바부터 정직원까지') ?></p>
    </div>
    <div class="lg-form">
      <?php
                    $app_base_url = rtrim($this->config->item('app_base_url') ?: base_url(), '/');
                    // 카카오 로그인 설정
                    $kakao_redirect = urlencode($app_base_url . "/member/kakao_login_callback");
                    $kakao_setting = getSettingInfo(["st_group" => "카카오"]);
                    // OAuth 리다이렉트용 REST API Key
                    $kakao_rest_api_key = isset($kakao_setting["REST_API_KEY"]) ? $kakao_setting["REST_API_KEY"] : "";
                    // Kakao SDK 초기화용 자바스크립트 키
                    $kakao_js_key = isset($kakao_setting["인증키"]) ? $kakao_setting["인증키"] : "";
                    // Kakao state 세션에 저장 (콜백에서 검증 시 사용)
                    $this->common->setSession("kakao-oauth-state", $csrf);
                    // OAuth 리다이렉트 URL (사용하지 않음, 대신 AJAX로 변경)
                    // 카카오 로그인 (OAuth scope 없음 - 기본값으로 phonenum이 포함될 경우 사용)
                    $kakao_login = "https://kauth.kakao.com/oauth/authorize?response_type=code&client_id=" . $kakao_rest_api_key . "&redirect_uri=" . $kakao_redirect . "&state=" . urlencode($csrf) . "&prompt=login";
                    
                    // 네이버 로그인 URL 생성
                    $naver_redirect = urlencode($app_base_url . "/member/naver_login_callback");
                    // 컨트롤러에서 전달받은 네이버 클라이언트 ID 사용
                    $naver_client_id = isset($naver_client_id) ? $naver_client_id : "";
                    if (!empty($naver_client_id)) {
                        // prompt=login과 auth_type=reauthenticate 파라미터 추가: 항상 로그인 화면을 표시하도록 함
                        // 매번 고유한 state 값 사용 (타임스탬프 추가)하여 세션 우회 시도
                        $unique_state = $csrf . "_" . time() . "_" . mt_rand(1000, 9999);
                        // 네이버 state 세션에 저장 (콜백에서 검증 시 사용)
                        $this->common->setSession("naver-oauth-state", $unique_state);
                        $naver_login = "https://nid.naver.com/oauth2.0/authorize?client_id=" . $naver_client_id . "&redirect_uri=" . $naver_redirect . "&response_type=code&state=" . urlencode($unique_state) . "&prompt=login&auth_type=reauthenticate";
                    } else {
                        // 클라이언트 ID가 없으면 빈 문자열
                        $naver_login = "";
                    }

                    // 구글 로그인 URL 생성 (서버 주도 OAuth 시작)
                    $google_setting = getSettingInfo(["st_group" => "구글"]);
                    $google_client_id = isset($google_setting["WEB_CLIENT_ID"]) ? $google_setting["WEB_CLIENT_ID"] : "";
                    $google_login = !empty($google_client_id) ? ($app_base_url . "/member/google_login") : "";

                    // 위챗 로그인 설정 (서버 주도 OAuth 시작)
                    $wechat_setting = getSettingInfo(["st_group" => "위챗"]);
                    $wechat_app_id = isset($wechat_setting["WEB_APP_ID"]) ? $wechat_setting["WEB_APP_ID"] : "";
                    $wechat_login = !empty($wechat_app_id) ? ($app_base_url . "/member/wechat_login") : "";
                    ?>
      <h1><?= t('로그인') ?></h1>
      <p class="sub"><?= t('휴대폰 번호로 인증하면 바로 시작해요.') ?></p>
      <label class="lg-lb" for="lgPhone"><?= t('휴대폰 번호') ?></label>
      <div class="lg-in"><input id="lgPhone" type="tel" inputmode="numeric" placeholder="<?= t('휴대폰번호를 입력해 주세요') ?>" maxlength="13" autocomplete="tel"><button type="button" id="lgReq" disabled><?= t('인증 요청') ?></button></div>
      <div class="lg-code" id="lgCodeBox">
        <label class="lg-lb" for="lgCode"><?= t('인증번호') ?></label>
        <div class="lg-in"><input id="lgCode" type="text" inputmode="numeric" placeholder="<?= t('인증번호 6자리') ?>" maxlength="6" autocomplete="one-time-code"><span class="lg-time" id="lgTime">03:00</span><button type="button" id="lgResend"><?= t('재발송') ?></button></div>
        <p class="lg-msg" id="lgMsg"></p>
      </div>
      <button type="button" class="lg-go" id="lgGo" disabled><?= t('로그인') ?><?php if (isset($recent_login_type) && $recent_login_type === 'WEB') : ?><span class="recent"><?= t('최근') ?></span><?php endif; ?></button>
      <p class="lg-or"><?= t('간편로그인') ?></p>
      <div class="sns">
        <a href="<?= $kakao_login ?>" id="btnKakao" class="kakao" data-recent="<?= isset($recent_login_type) && $recent_login_type === 'KAKAO' ? 'true' : 'false' ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#191919" d="M12 4C7 4 3 7.1 3 11c0 2.5 1.7 4.7 4.2 6l-1 3.6c-.1.3.3.6.6.4l4.2-2.8c.3 0 .7.1 1 .1 5 0 9-3.1 9-7S17 4 12 4z"/></svg><?= t('카카오로 시작하기') ?><?php if (isset($recent_login_type) && $recent_login_type === 'KAKAO') : ?><span class="recent"><?= t('최근') ?></span><?php endif; ?></a>
        <a href="<?= !empty($naver_login) ? $naver_login : 'javascript:void(0);' ?>" id="btnNaver" class="naver" data-recent="<?= isset($recent_login_type) && $recent_login_type === 'NAVER' ? 'true' : 'false' ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#fff" d="M15.6 12.7L8.1 2H2v20h6.4V11.3L15.9 22H22V2h-6.4z" transform="scale(.8) translate(3 3)"/></svg><?= t('네이버로 시작하기') ?><?php if (isset($recent_login_type) && $recent_login_type === 'NAVER') : ?><span class="recent"><?= t('최근') ?></span><?php endif; ?></a>
        <a href="javascript:void(0);" id="btnGoogle" class="google" data-recent="<?= isset($recent_login_type) && $recent_login_type === 'GOOGLE' ? 'true' : 'false' ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M22.5 12.3c0-.8-.1-1.5-.2-2.3H12v4.3h5.9c-.3 1.4-1 2.5-2.2 3.3v2.8h3.6c2-1.9 3.2-4.7 3.2-8.1z"/><path fill="#34A853" d="M12 23c3 0 5.5-1 7.3-2.7l-3.6-2.8c-1 .7-2.2 1.1-3.7 1.1-2.9 0-5.3-1.9-6.2-4.5H2.1v2.9C3.9 20.6 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.8 14.1c-.2-.7-.4-1.4-.4-2.1s.1-1.4.4-2.1V7H2.1C1.4 8.5 1 10.2 1 12s.4 3.5 1.1 5l3.7-2.9z"/><path fill="#EA4335" d="M12 5.4c1.6 0 3.1.6 4.2 1.7l3.2-3.2C17.5 2.1 15 1 12 1 7.7 1 3.9 3.4 2.1 7l3.7 2.9C6.7 7.3 9.1 5.4 12 5.4z"/></svg><?= t('Google로 시작하기') ?><?php if (isset($recent_login_type) && $recent_login_type === 'GOOGLE') : ?><span class="recent"><?= t('최근') ?></span><?php endif; ?></a>
        <a href="<?= !empty($wechat_login) ? $wechat_login : 'javascript:void(0);' ?>" id="btnWechat" class="wechat" data-recent="<?= isset($recent_login_type) && $recent_login_type === 'WECHAT' ? 'true' : 'false' ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#07C160" d="M9 4C5.1 4 2 6.6 2 9.8c0 1.8 1 3.4 2.6 4.5L4 16.5l2.5-1.3c.8.2 1.6.4 2.5.4h.6c-.2-.6-.3-1.2-.3-1.8 0-3.3 3.1-5.9 7-5.9h.5C16.1 5.9 12.9 4 9 4zm7.3 5c-3.3 0-6 2.2-6 4.9s2.7 4.9 6 4.9c.7 0 1.4-.1 2-.3l2 1.1-.5-1.8c1.4-.9 2.4-2.3 2.4-3.9.1-2.7-2.6-4.9-5.9-4.9z"/></svg><?= t('WeChat으로 시작하기') ?><?php if (isset($recent_login_type) && $recent_login_type === 'WECHAT') : ?><span class="recent"><?= t('최근') ?></span><?php endif; ?></a>
      </div>
      <p class="lg-join"><?= t('아직 나우잡 회원이 아니세요?') ?><a href="/member/join_start"><?= t('회원가입') ?></a></p>
    </div>
  </div>
</div><!-- //page -->

<!-- Kakao SDK 제거됨: OAuth 콜백 방식으로 통일 -->
<!-- <script src="https://developers.kakao.com/sdk/js/kakao.min.js"></script> -->

<!-- SNS 자동 로그인 처리 중 로딩 (중복 계정 리다이렉트로 들어온 경우 첫 렌더링부터 표시) -->
<div id="login-loading" class="login-loading" data-visible="<?= !empty($_GET['dup_join_type']) ? 'true' : 'false' ?>" role="status" aria-live="polite">
    <div class="login-loading-spinner"></div>
    <p class="login-loading-text"><?= t('로그인 처리 중입니다...') ?></p>
</div>

<!-- SNS 회원가입 전화번호 인증 팝업 (구글, 위챗, 애플 등 공용) -->
<div id="sns-phone-popup" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0); z-index:2000; align-items:center; justify-content:center;">
    <div id="sns-phone-sheet" class="sns-phone-sheet">
        <div class="sns-phone-title-row">
            <h3 class="sns-phone-title"><?= t('전화번호 인증') ?></h3>
            <button type="button" id="sns-phone-btn-x" class="sns-phone-btn-x" aria-label="<?= t('닫기') ?>"></button>
        </div>
        <p id="sns-phone-desc" class="sns-phone-desc"><?= t('로그인을 위해 전화번호 인증이 필요합니다.') ?></p>

        <div class="sns-phone-field">
            <p class="sns-phone-label"><?= t('휴대폰번호') ?></p>
            <div class="sns-phone-inline">
                <input type="tel" id="sns-phone-input" placeholder="<?= t('휴대폰번호를 입력해 주세요') ?>" autocomplete="off" class="form-text sns-phone-input">
                <button type="button" id="sns-phone-btn-auth" class="sns-phone-btn sns-phone-btn-tertiary" disabled><?= t('인증 요청') ?></button>
            </div>
        </div>

        <div class="sns-phone-field sns-phone-auth-row" style="display:none;">
            <p class="sns-phone-label"><?= t('인증번호') ?></p>
            <div class="sns-phone-inline">
                <div class="sns-phone-input-wrap">
                    <input type="text" id="sns-phone-auth-input" placeholder="<?= t('인증번호를 입력해 주세요') ?>" autocomplete="one-time-code" inputmode="numeric" maxlength="6" class="form-text sns-phone-input">
                    <span id="sns-phone-timer" class="sns-phone-timer"></span>
                </div>
                <button type="button" id="sns-phone-btn-check" class="sns-phone-btn sns-phone-btn-tertiary" disabled><?= t('확인') ?></button>
            </div>
        </div>

        <div class="sns-phone-actions">
            <button type="button" id="sns-phone-btn-close" class="sns-phone-btn sns-phone-btn-secondary"><?= t('취소') ?></button>
        </div>
    </div>
</div>


<script>
    // SNS 회원가입 파라미터 감지 (WeChat/Apple 콜백)
    var urlParams = new URLSearchParams(window.location.search);
    var joinSns = urlParams.get('join_sns');
    var joinKey = urlParams.get('join_key');
    var joinType = urlParams.get('join_type');
    var snsUsername = urlParams.get('username');
    var snsEmail = urlParams.get('email');
    var snsGender = urlParams.get('gender');

    // WeChat: PHP 서버에서 session으로부터 unionid를 JavaScript로 전달받음 (크로스 플랫폼 지원)
    var sPhoneUnionId = '<?= isset($sPhoneUnionId) ? $sPhoneUnionId : "" ?>';


    // 구글 클라이언트 ID 전역 선언 (구글 버튼 클릭 시 설정 여부 확인용)
    var google_client_id = '<?= isset($google_client_id) ? $google_client_id : "" ?>';

    // Kakao SDK 제거됨: OAuth 콜백 방식으로 통일


    $(document).ready(function() {
        // 구글 로그인 실패 코드 감지 (msg_code 쿼리파라미터)
        var msgCode = urlParams.get('msg_code');
        if (msgCode) {
            setTimeout(function() {
                var errorMessages = {
                    '91': t('탈퇴한 회원입니다.'),
                    '98': t('구글 로그인 요청 횟수를 초과했습니다.'),
                    '99': t('구글 로그인 처리 중 오류가 발생했습니다.')
                };
                var errorMsg = errorMessages[msgCode] || t('구글 로그인에 실패했습니다.');
                commonAlert(errorMsg, function() {});
                window.history.replaceState({}, document.title, '/member/login');
            }, 100);
        }

        // 탈퇴 등 로그인 차단 안내 (alert_msg 쿼리파라미터, PHP loginAlertReplace / member_proc에서 전달) → alertdialog로 표시
        var alertMsg = urlParams.get('alert_msg');
        if (alertMsg) {
            setTimeout(function() {
                commonAlert(alertMsg, function() {});
                window.history.replaceState({}, document.title, '/member/login');
            }, 100);
        }

        // 네이버 중복 계정 감지 (dup_join_type 쿼리파라미터)
        var dupJoinType = urlParams.get('dup_join_type');
        var dupMmPhone = urlParams.get('dup_mm_phone');
        if (dupJoinType) {
            setTimeout(function() {
                showDuplicateProviderPopup(dupJoinType, dupMmPhone || '');
                window.history.replaceState({}, document.title, '/member/login');
            }, 100);
        }

        // WeChat/Apple 콜백으로부터의 phone popup 자동 호출
        if (joinSns && joinKey && joinType) {
            setTimeout(function() {
                openSnsPhonePopup(joinKey, snsEmail, snsUsername, joinType);
                // URL에서 파라미터 제거 (뒤로가기 시 재호출 방지)
                window.history.replaceState({}, document.title, '/member/login');
            }, 100);
        }

        // 휴대폰 로그인 버튼 클릭
        $("#btnPhoneLogin").click(function(e) {
            e.preventDefault();
            e.stopPropagation();

            var state = $(this).data("state");
            if (state === "idle") {
                checkPhoneLogin();
            }
            return false;
        });

        // 카카오 로그인 - 설정 미비 시 안내
        $("#btnKakao").click(function(e) {
            <?php if (empty($kakao_rest_api_key)) : ?>
                e.preventDefault();
                alert(t("카카오 로그인이 설정되지 않았습니다."));
            <?php endif; ?>
        });

        // 네이버 로그인 - 설정 미비 시 안내
        $("#btnNaver").click(function(e) {
            <?php if (empty($naver_login)) : ?>
                e.preventDefault();
                alert(t("네이버 로그인이 설정되지 않았습니다."));
            <?php endif; ?>
        });

        // 위챗 로그인 - 서버사이드 OAuth로 직접 이동 (href로 직접 이동하므로 클릭 이벤트는 필요 없지만, 설정되지 않은 경우만 처리)
        $("#btnWechat").click(function(e) {
            <?php if (empty($wechat_login)) : ?>
                // 위챗 AppID가 설정되지 않은 경우
                e.preventDefault();
                alert(t("위챗 로그인이 설정되지 않았습니다."));
            <?php endif; ?>
        });
        // 카카오/네이버/위챗 - 외부 인증은 팝업 창에서 진행한다 (본창 히스토리에 외부 페이지가 남지 않게)
        // 설정 미비 시 위의 클릭 핸들러가 preventDefault 하므로 그 경우는 건너뛴다
        $("#btnKakao, #btnNaver, #btnWechat").on("click", function(e) {
            var href = $(this).attr("href");
            if (e.isDefaultPrevented() || !href || href.indexOf("javascript:") === 0) return;
            e.preventDefault();
            openOauthPopup(href);
        });

        // 구글 로그인 - 서버사이드 OAuth 팝업 (One Tap 미사용)
        $("#btnGoogle").click(function(e) {
            e.preventDefault();
            <?php if (!empty($google_login)) : ?>
            openOauthPopup('<?= $google_login ?>');
            <?php else : ?>
            alert(t("구글 로그인이 설정되지 않았습니다."));
            <?php endif; ?>
        });
        //애플 로그인
        //$("#btnApple").click(function(){
        //alert("애플 로그인");
        //location.href="/";
        //});

        //애플 로그인
        $("#btnGuest").click(function() {
            alert(t("비회원 둘러보기"));
            location.href = "/";
        });

        $('#toggle-password').click(function() {
            // Get the current type of the password input
            const input = $('#password');
            const type = input.attr('type') === 'password' ? 'text' : 'password';

            // Set the new type (text or password)
            input.attr('type', type);

            if (type === 'password') {
                $('#eye_icon').attr('src', '/resource/shop/web/img/eye_close.png');
                $('#eye_icon').css('margin-top', '15px');
                $('#eye_icon').css('margin-right', '10px');
            } else {
                $('#eye_icon').attr('src', '/resource/shop/web/img/eye_view.png');
                $('#eye_icon').css('margin-top', '15px');
                $('#eye_icon').css('margin-right', '10px');
            }

            // Toggle the eye icon (optional)
            //$(this).text(type === 'password' ? '👁️' : '👁️‍🗨️');

            /*
            const eyeIcon = $('#eye-icon');

            if (type === 'password') {
                // Switch to the "hidden eye" icon
                eyeIcon.replaceWith(`
                    <svg id="eye-icon" class="icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                        <path d="M12 4.5C7.5 4.5 3.8 7.3 2 12c1.2 3.1 3.6 5.6 7 6.8L3.3 6.1 4.7 4.7 20.3 20.3 18.9 21.7l-3.1-3.1c-1.4.3-2.8.4-4.3.4-4.5 0-8.2-2.8-10-7.5C3.8 7.3 7.5 4.5 12 4.5zm7.5 7.5c-.5 1.2-1.3 2.3-2.3 3.2L15 13c0-1.7-1.3-3-3-3l-1.8-1.8c.7-.2 1.5-.2 2.3-.2 3.1 0 5.7 2 7.5 4.5zM9 11.1l3.9 3.9c-.3.1-.6.1-.9.1-1.7 0-3-1.3-3-3 0-.3 0-.6.1-.9z"/>
                    </svg>
                `);
            } else {
                // Switch to the "visible eye" icon
                eyeIcon.replaceWith(`
                    <svg id="eye-icon" class="icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                        <path d="M12 4.5C7.5 4.5 3.8 7.3 2 12c1.8 4.7 5.5 7.5 10 7.5s8.2-2.8 10-7.5C20.2 7.3 16.5 4.5 12 4.5zm0 12.5c-2.5 0-4.5-2-4.5-4.5s2-4.5 4.5-4.5 4.5 2 4.5 4.5-2 4.5-4.5 4.5zm0-7.5c-1.7 0-3 1.3-3 3s1.3 3 3 3 3-1.3 3-3-1.3-3-3-3z"/>
                    </svg>
                `);
            }
            */


        });

    }); //ready

    // 휴대폰 로그인 버튼 클릭 → 번호 없이 팝업 바로 열기 (모바일과 동일 방식)
    function checkPhoneLogin() {
        openPhoneLoginPopup();
    }

    // 휴대폰번호 로그인 SMS 발송 → 인증 페이지 이동 (입력란 로그인, 중복 계정 팝업 인증에서 공통 사용)
    function requestPhoneLoginSms(phone) {
        phone = String(phone || "").replace(/[^0-9]/g, "");
        var params = { mm_phone: phone };
        postLoginAjax("/member_proc/check_phone_login", params, function(ret) {
            if (ret.code == "00") {
                // 테스트 번호는 SMS 인증 생략하고 바로 홈으로 이동 (로딩 유지)
                if (ret.data && ret.data.skip_auth) {
                    sessionStorage.removeItem("chat_user_connect");
                    // replace: 로그인 화면 히스토리를 남기지 않아 홈에서 뒤로가기 시 로그인 화면으로 돌아가지 않게 한다
                    location.replace("/");
                    return;
                }
                // SMS 발송 성공 - 안내 팝업 없이 바로 인증 페이지로 리다이렉트 (로딩 유지)
                location.replace("/member/phone_login_auth?phone=" + encodeURIComponent(phone));
            } else if (ret.code == "90") {
                // 미가입 회원 - 회원가입 안내 후 로그인 페이지에 머무름
                hideLoginLoading();
                commonAlert(ret.msg || t("회원가입이 필요합니다."), function() {});
            } else if (ret.code == "98" || ret.code == "99") {
                hideLoginLoading();
                commonAlert(ret.msg || t("오류가 발생했습니다. 다시 시도해주세요."), function() {});
            } else {
                hideLoginLoading();
                commonAlert(ret.msg || t("오류가 발생했습니다."), function() {});
            }
        });
    }
</script>


<script src="https://res.wx.qq.com/connect/zh_CN/htmledition/js/wxLogin.js"></script>
<!-- <script type="text/javascript" src="https://appleid.cdn-apple.com/appleauth/static/jsapi/appleid/1/en_US/appleid.auth.js"></script> -->
<!--div id="appleid-signin" data-color="black" data-border="true" data-type="sign in" style="height:40px;margin-top:10px;"></div-->
<script type="text/javascript">
    // AppleID.auth.init({
    //     clientId: 'com.nowapk.app.nowjob2.login',
    //     scope: 'name email',
    //     redirectURI: 'https://nowjob.co.kr/member/apple_login_callback',
    //     state: 'app_ecm_apple_sign_in',
    //     nonce: 'nounce',
    //     usePopup: true //or false defaults to false
    // });

    //회원 인증 완료
    // document.addEventListener('AppleIDSignInOnSuccess', (data) => {
       
    //     var app_token = data.detail.authorization["id_token"];
    //     var decodedToken = parseJWT(app_token);
    //     var c_hash = decodedToken['c_hash'];
    //     var email = decodedToken['email'];
    //     var sub = decodedToken['sub'];

    //     var params = {};
    //     params["mm_join_type"] = "APPLE";
    //     params["mm_join_key"] = sub;
     
    //     comAjax("/member_proc/login", params, function(ret) {
    //         if (ret.code == "00") {
    //             sessionStorage.removeItem("chat_user_connect");
    //             location.href = "/";
    //         } else if (ret.code == "90") {
               
    //             openPopup('confirm', {
    //                 id: 'permission',
    //                 content: '<strong>회원으로 가입된 정보가 없습니다.</strong><small>회원 가입을 진행하시겠습니까?</small>',
    //                 firstButton: '취소',
    //                 secondButton: '회원가입',
    //                 firstCallback: function() {

    //                 },
    //                 secondCallback: function() {
                     
    //                     location.href = "/member/join_sns_start?join_key=" + sub + "&join_type=" + "APPLE";
    //                 },
    //             });
    //         } else if (ret.code == "91" && ret.data && ret.data.join_type) {
               
    //             showDuplicateProviderPopup(ret.data.join_type, ret.data.mm_phone || "");
    //         } else {
    //             commonAlert(ret.msg, function() {});
    //         }
    //     });
    // });

    //로그인 오류처리
    // document.addEventListener('AppleIDSignInOnFailure', (error) => {
       
    //     alert("애플 로그인시 오류가 발생하였습니다! 다시 진행부탁드립니다.");
    //     location.reload();
    // });

    // JWT 파싱
    // function parseJWT(token) {
    //     let base64Url = token.split('.')[1];
    //     let base64 = base64Url.replace(/-/g, '+').replace(/_/g, '/');
    //     let jsonPayload = decodeURIComponent(atob(base64).split('').map(function(c) {
    //         return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2);
    //     }).join(''));
    //     return JSON.parse(jsonPayload);
    // }

    // 카카오 AJAX 함수 제거됨: OAuth 콜백 방식으로 통일

    /**
     * SNS 자동 로그인 처리 중 로딩 표시/숨김
     * 성공 시에는 홈으로 이동하므로 숨기지 않고, 다른 화면으로 넘어가거나 실패할 때만 숨긴다
     */
    function showLoginLoading() {
        $('#login-loading').attr('data-visible', 'true');
    }
    function hideLoginLoading() {
        $('#login-loading').attr('data-visible', 'false');
    }

    // SNS 간편로그인 팝업: 외부 인증 페이지를 팝업 창에서 열어 본창 히스토리에 외부 페이지가 남지 않게 한다
    // 팝업의 최종 결과(홈 이동, 오류, 중복 계정 로그인 등)는 같은 사이트 채널로 본창에 전달되고, 본창은 그 주소로 이동한다
    var oauthPopup = null;      // 열린 팝업 참조
    var oauthPopupWatch = null; // 팝업 닫힘 감시 타이머
    var oauthPopupTimer = null; // 팝업이 닫힌 뒤 결과 메시지를 기다리는 타이머
    var oauthDone = false;      // 결과를 한 번만 처리하기 위한 플래그

    // 팝업 열기 (차단되면 본창에서 직접 이동)
    function openOauthPopup(url) {
        oauthDone = false;
        // 서버 콜백이 이 쿠키를 보고 결과를 본창에 넘긴다 (팝업 전용 표시)
        document.cookie = 'oauth_popup=1; path=/; max-age=600';
        var popup = window.open(url, 'nowjob_oauth', 'width=500,height=720');
        if (!popup) {
            clearOauthPopupCookie();
            location.replace(url);
            return;
        }
        oauthPopup = popup;
        oauthPopupWatch = setInterval(function() {
            if (!oauthPopup.closed) return;
            clearInterval(oauthPopupWatch);
            oauthPopupWatch = null;
            // 결과 메시지가 팝업 닫힘보다 늦게 도착할 수 있어 잠시 기다린 뒤 정리한다 (사용자가 그냥 닫은 경우)
            oauthPopupTimer = setTimeout(function() {
                if (!oauthDone) stopOauthPopup();
            }, 1500);
        }, 500);
    }

    function clearOauthPopupCookie() {
        document.cookie = 'oauth_popup=; path=/; max-age=0';
    }

    function stopOauthPopup() {
        clearInterval(oauthPopupWatch);
        clearTimeout(oauthPopupTimer);
        oauthPopupWatch = null;
        oauthPopupTimer = null;
        oauthPopup = null;
        clearOauthPopupCookie();
    }

    // 팝업 결과 처리: 같은 사이트 주소만 허용하고 본창을 그 주소로 이동한다
    function onOauthPopupResult(data) {
        if (oauthDone || !data || data.type !== 'nowjob-oauth-done') return;
        oauthDone = true;
        if (oauthPopup && !oauthPopup.closed) oauthPopup.close();
        stopOauthPopup();

        var next = '/';
        try {
            var target = new URL(String(data.next || '/'), location.origin);
            if (target.origin === location.origin) next = target.pathname + target.search + target.hash;
        } catch (e) {}

        if (data.msg) {
            commonAlert(data.msg, function() {
                location.replace(next);
            });
            return;
        }
        showLoginLoading();
        location.replace(next);
    }

    // 팝업(같은 사이트)이 결과를 보내는 채널: BroadcastChannel, 없으면 postMessage
    if (typeof BroadcastChannel !== 'undefined') {
        new BroadcastChannel('nowjob_oauth').onmessage = function(e) {
            onOauthPopupResult(e.data);
        };
    }
    window.addEventListener('message', function(e) {
        if (e.origin === location.origin) onOauthPopupResult(e.data);
    });

    /**
     * 로그인 전용 AJAX (통신 실패 시 로딩을 내리기 위해 comAjax 대신 사용)
     * @param url        호출 URL
     * @param params     전송 파라미터
     * @param onSuccess  응답 처리 콜백 (ret)
     */
    function postLoginAjax(url, params, onSuccess) {
        $.ajax({
            type: 'POST',
            url: url,
            data: params,
            success: onSuccess,
            error: function() {
                hideLoginLoading();
                commonAlert(t('통신오류가 발생했습니다. 다시 시도해주세요.'), function() {});
            }
        });
    }

    // 중복 계정 처리 (SNS 로그인 시 다른 SNS/휴대폰으로 이미 가입된 경우)
    // 안내 팝업 없이 기존 가입 방식으로 바로 로그인한다
    // viaType(선택): 문자 인증 가입 팝업을 거친 SNS 방식(GOOGLE/WECHAT) → 서버가 최근 로그인 배지를 이 값으로 기록
    function showDuplicateProviderPopup(joinType, mmPhone, viaType) {
        // 번호가 없으면 자동 로그인 불가 → 구글은 버튼 클릭(GIS/OAuth 흐름)으로 로그인
        if (!mmPhone) {
            hideLoginLoading();
            if (joinType === 'GOOGLE') {
                $('#btnGoogle').click();
            }
            return;
        }
        // 구글 포함 모든 타입이 동일한 엔드포인트 사용 (mm_join_type으로 SNS 타입 지정)
        // 서버가 본인 번호로 확인한 경우(카카오/네이버 콜백, 문자 인증)에는 구글 재인증 없이 바로 로그인
        // 자동 로그인 완료(홈 이동)까지 로딩을 유지한다
        showLoginLoading();
        postLoginAjax('/member_proc/phone_auto_login', {
            mm_phone: mmPhone,
            mm_join_type: joinType,
            login_via: viaType || ''
        }, function(ret) {
            if (ret.code == '00') {
                sessionStorage.removeItem('chat_user_connect');
                location.replace('/');
            } else if (ret.code == '80') {
                // 본인 확인이 안 된 번호 → 구글은 기존 방식(구글 버튼), 그 외는 휴대폰 문자 인증 로그인으로 이동
                if (joinType === 'GOOGLE') {
                    // One Tap 팝업이 로딩 레이어에 가려지지 않도록 먼저 숨긴다
                    hideLoginLoading();
                    $('#btnGoogle').click();
                } else {
                    requestPhoneLoginSms((ret.data && ret.data.phone) ? ret.data.phone : mmPhone);
                }
            } else {
                hideLoginLoading();
                commonAlert(ret.msg || t('로그인 실패'), function() {});
            }
        });
    }
</script>

<script>
    // 전역 변수 (SNS 회원가입 공용)
    var sPhoneJoinKey = '', sPhoneJoinType = 'GOOGLE', sPhoneEmail = '', sPhoneName = '';
    var sPhoneIsAuth = false, sPhoneTimer = null, sPhoneRemainTime = 0, sPhoneAuthCount = 0;
    var sPhoneAuthPhone = ''; // 인증 완료된 전화번호 (번호 변경 감지용)
    var sPhoneMode = 'SNS'; // 팝업 용도: SNS(가입 인증) / LOGIN(휴대폰 로그인 인증)
    // 재발송 대기 제한 없음 — 버튼 텍스트 전환용으로만 유지
    var sPhoneResendWait = 0, sPhoneResendTimer = null;

    /**
     * 자동으로 사라지는 토스트 메시지 (alert 대신 사용)
     * @param {string} msg       표시할 메시지
     * @param {number} duration  표시 시간(ms), 기본 2000
     */
    function gPhoneToast(msg, duration) {
        duration = duration || 2000;
        var $t = $('<div class="gphone-toast-msg">' + msg + '</div>');
        // 팝업이 열려 있으면 모달 안(가운데), 아니면 화면 하단에 표시
        var $host = $('#sns-phone-popup').is(':visible') ? $('#sns-phone-sheet') : $('body');
        $host.append($t);
        setTimeout(function() {
            $t.addClass('gphone-toast-show');
        }, 10);
        setTimeout(function() {
            $t.removeClass('gphone-toast-show');
            setTimeout(function() {
                $t.remove();
            }, 350);
        }, duration);
    }

    // SNS 전화번호 인증 팝업 오픈 (구글, 위챗, 애플 등 공용)
    function openSnsPhonePopup(joinKey, email, name, joinType) {
        sPhoneMode = 'SNS';
        $('#sns-phone-desc').text(t('로그인을 위해 전화번호 인증이 필요합니다.'));
        sPhoneJoinKey = joinKey;
        sPhoneJoinType = joinType || 'GOOGLE';
        sPhoneEmail = email || '';
        sPhoneName = name || '';
        sPhoneIsAuth = false;
        sPhoneAuthPhone = '';
        sPhoneAuthCount = 0;
        sPhoneResetResend();

        // 팝업 열림 동안 뒤 화면 스크롤 잠금
        $('html, body').css('overflow', 'hidden');

        $('#sns-phone-input').val('');
        $('#sns-phone-auth-input').val('');
        sPhoneApplyConfirmBtnState();
        // 처음부터 인증번호 입력란 표시 (모바일과 UI 통일)
        $('.sns-phone-auth-row').show();
        $('#sns-phone-btn-auth').css('background-color', '#ccc');
        $('#sns-phone-timer').text('');
        $('#sns-phone-popup').css({display:'flex', background:'rgba(0,0,0,0)'});
        // 팝업이 보인 뒤 휴대폰번호 입력칸에 포커스
        $('#sns-phone-input').focus();
        setTimeout(function() {
            $('#sns-phone-popup').css('background', 'rgba(0,0,0,0.5)');
        }, 10);
    }

    // 휴대폰 로그인 팝업 열기
    // phone이 없으면: 팝업만 열고 입력 대기 (로그인 버튼 클릭 흐름)
    // phone이 있으면: 번호를 채우고 즉시 발송 (중복 계정 자동 처리 흐름)
    function openPhoneLoginPopup(phone) {
        openSnsPhonePopup('', '', '', 'WEB');
        sPhoneMode = 'LOGIN';
        $('#sns-phone-desc').text(t('로그인을 위해 전화번호를 입력해주세요.'));

        var digits = String(phone || '').replace(/[^0-9]/g, '');
        if (digits) {
            // 번호가 있으면 채우고 즉시 발송
            $('#sns-phone-input').val(digits).trigger('input');
            requestPhoneLoginAuth(digits);
        } else {
            // 번호가 없으면 입력 대기 (포커스는 openSnsPhonePopup에서 처리)
            $('#sns-phone-input').val('').trigger('input');
        }
    }

    // 휴대폰 로그인: 인증번호 발송 (check_phone_login은 가입된 회원에게만 발송)
    function requestPhoneLoginAuth(phone) {
        comAjax('/member_proc/check_phone_login', {mm_phone: phone}, function(ret) {
            if (ret.code == '00' && ret.data && ret.data.skip_auth) {
                // 테스트 번호: 인증 없이 바로 로그인 완료 (replace: 뒤로가기로 로그인 화면이 남지 않게)
                sessionStorage.removeItem('chat_user_connect');
                location.replace('/');
                return;
            }
            if (ret.code == '00') {
                $('.sns-phone-auth-row').show();
                clearInterval(sPhoneTimer);
                sPhoneRemainTime = 180;
                sPhoneTimer = setInterval(sPhoneUpdateTime, 1000);
                sPhoneUpdateTime();
                // 재발송 시 이전 인증 무효화
                sPhoneIsAuth = false;
                // 인증번호 발송 후 인증번호 입력칸으로 포커스 이동 → 이후 Enter는 확인 버튼으로 동작
                $('#sns-phone-auth-input').focus();
                // 자동 발송 직후부터 재발송 대기 (버튼 클릭으로 같은 번호가 연달아 발송되지 않게)
                sPhoneStartResendWait();
            } else if (ret.code == '90' || ret.code == '91') {
                // 미가입 또는 탈퇴 번호: 팝업을 닫고 안내 (회원가입은 로그인 화면에서 안내)
                closeSnsPhonePopup();
                commonAlert(ret.msg || t('회원가입이 필요합니다.'), function() {});
            } else {
                // 발송 횟수 초과, SMS 오류 등: 팝업을 잠시 숨기고 안내 후 복귀
                var phonePopupDisplay = $('#sns-phone-popup').css('display');
                $('#sns-phone-popup').hide();
                commonAlert(ret.msg || t('오류가 발생하였습니다.'), function() {
                    $('#sns-phone-popup').css('display', phonePopupDisplay);
                });
            }
        });
    }

    // 휴대폰 로그인: 인증번호 확인 및 로그인 (check_phone_login_auth 응답 코드는 휴대폰 인증 페이지와 동일하게 처리)
    function confirmPhoneLoginAuth(phone, auth) {
        comAjax('/member_proc/check_phone_login_auth', {mm_phone: phone, auth: auth}, function(ret) {
            if (ret.code == '00') {
                // 로그인 성공 → 인증 완료 표시 후 홈으로 이동 (중복 요청 방지)
                sPhoneIsAuth = true;
                sPhoneAuthPhone = phone;
                clearInterval(sPhoneTimer);
                sessionStorage.removeItem('chat_user_connect');
                comAjax('/member_proc/set_last_login_type', {login_type: 'WEB'}, function() {
                    location.replace('/');
                });
            } else if (ret.code == '90') {
                // 미가입 회원 → 안내 없이 회원가입 페이지로 바로 이동 (회원가입 링크 클릭과 동일, 전화번호 전달)
                clearInterval(sPhoneTimer);
                showLoginLoading();
                location.href = '/member/join_start?phone=' + encodeURIComponent(phone);
            } else if (ret.code == '91') {
                // 탈퇴 번호 안내
                clearInterval(sPhoneTimer);
                closeSnsPhonePopup();
                commonAlert(ret.msg || t('탈퇴한 회원입니다.'), function() {});
            } else if (ret.code == '92') {
                // 인증번호 불일치 (3회 실패 시 처음부터 다시)
                sPhoneAuthCount++;
                if (sPhoneAuthCount >= 3) {
                    clearInterval(sPhoneTimer);
                    closeSnsPhonePopup();
                    commonAlert(t('인증번호 입력이 3회 이상 실패했습니다.\n처음부터 다시 진행해주세요.'), function() {});
                } else {
                    gPhoneToast(t('인증번호가 일치하지 않습니다. (') + (3 - sPhoneAuthCount) + t('회 남음)'), 1500);
                    $('#sns-phone-auth-input').val('').focus();
                    sPhoneApplyConfirmBtnState();
                }
            } else {
                commonAlert(ret.msg || t('오류가 발생했습니다. 다시 시도해주세요.'), function() {});
            }
        });
    }

    function closeSnsPhonePopup() {
        clearInterval(sPhoneTimer);
        $('#sns-phone-popup').css('background', 'rgba(0,0,0,0)');
        setTimeout(function() {
            $('#sns-phone-popup').hide();
            // 뒤 화면 스크롤 잠금 해제
            $('html, body').css('overflow', '');
        }, 200);
    }

    // 재발송 대기 초기화 (팝업을 새로 열 때 호출)
    function sPhoneResetResend() {
        clearInterval(sPhoneResendTimer);
        sPhoneResendWait = 0;
        $('#sns-phone-btn-auth').text(t('인증 요청'));
    }

    // 인증번호 입력 여부에 따라 확인 버튼 활성/비활성 전환 (입력 전에는 disabled, 회색은 CSS :disabled에서 처리)
    function sPhoneApplyConfirmBtnState() {
        var hasAuth = $.trim($('#sns-phone-auth-input').val()) !== '';
        $('#sns-phone-btn-check').prop('disabled', !hasAuth);
    }

    // 발송 직후 버튼을 "재발송"으로 변경 (대기 제한 없음)
    function sPhoneStartResendWait() {
        sPhoneResendWait = 0;
        $('#sns-phone-btn-auth').text(t('재발송'));
        $('#sns-phone-input').trigger('input');
    }

    function sPhoneUpdateTime() {
        sPhoneRemainTime--;
        if (sPhoneRemainTime <= 0) {
            clearInterval(sPhoneTimer);
            $('#sns-phone-timer').text(t('만료'));
            return;
        }
        var m = Math.floor(sPhoneRemainTime / 60);
        var s = sPhoneRemainTime % 60;
        $('#sns-phone-timer').text(m + ' : ' + (s < 10 ? '0' + s : s));
    }

    // 전화번호 입력 실시간 검증 및 버튼 색상 변경
    $('#sns-phone-input').on('input keyup', function() {
        var phone = $(this).val().replace(/[^0-9]/g, '');
        var isValid = /^01[016789][0-9]{7,8}$/.test(phone);

        // 인증 완료 후 번호가 바뀌면 인증 무효화 + 계속 버튼 비활성
        if (sPhoneIsAuth && phone !== sPhoneAuthPhone) {
            sPhoneIsAuth = false;
        }

        // 재발송 대기 중에는 번호가 유효해도 버튼을 켜지 않는다
        if (isValid && sPhoneResendWait <= 0) {
            $('#sns-phone-btn-auth').prop('disabled', false).css({
                'background-color': '#1B9D7D',
                'cursor': 'pointer'
            });
        } else {
            $('#sns-phone-btn-auth').prop('disabled', true).css({
                'background-color': '#ccc',
                'cursor': 'not-allowed'
            });
        }
    });

    // 인증번호 요청
    $('#sns-phone-btn-auth').click(function() {
        var phone = $('#sns-phone-input').val().replace(/[^0-9]/g, '');
        if (!/^01[016789][0-9]{7,8}$/.test(phone)) {
            gPhoneToast(t('올바른 휴대폰번호를 입력해주세요.'), 1500);
            return;
        }
        if (sPhoneMode === 'LOGIN') {
            requestPhoneLoginAuth(phone);
            return;
        }
        comAjax('/member_proc/check_sns_phone', {mm_phone: phone}, function(ret) {
            if (ret.code == '00') {
                $('.sns-phone-auth-row').show();
                clearInterval(sPhoneTimer);
                sPhoneRemainTime = 180;
                sPhoneTimer = setInterval(sPhoneUpdateTime, 1000);
                sPhoneUpdateTime();
                // 재발송 시 이전 인증 무효화
                sPhoneIsAuth = false;
                // 인증번호 발송 후 인증번호 입력칸으로 포커스 이동 → 이후 Enter는 확인 버튼으로 동작
                $('#sns-phone-auth-input').focus();
                // 발송 직후 재발송 대기 (연속 발송 방지)
                sPhoneStartResendWait();
            } else if (ret.code == '99') {
                // phone popup 임시 숨기고 alert 띄우기
                var phonePopupDisplay = $('#sns-phone-popup').css('display');
                $('#sns-phone-popup').hide();
                commonAlert(ret.msg, function() {
                    $('#sns-phone-popup').css('display', phonePopupDisplay);
                });
            } else if (ret.code == '98') {
                var phonePopupDisplay = $('#sns-phone-popup').css('display');
                $('#sns-phone-popup').hide();
                commonAlert(t('하루 SMS 발송 횟수를 초과하였습니다.'), function() {
                    $('#sns-phone-popup').css('display', phonePopupDisplay);
                });
            } else {
                var phonePopupDisplay = $('#sns-phone-popup').css('display');
                $('#sns-phone-popup').hide();
                commonAlert(ret.msg || t('오류가 발생하였습니다.'), function() {
                    $('#sns-phone-popup').css('display', phonePopupDisplay);
                });
            }
        });
    });

    // 인증번호 확인
    $('#sns-phone-btn-check').click(function() {
        // 인증 완료 후 이동 대기 중이면 중복 요청 방지
        if (sPhoneIsAuth) { return; }

        var phone = $('#sns-phone-input').val().replace(/[^0-9]/g, '');
        var auth = $('#sns-phone-auth-input').val();

        // 인증번호 미입력 상태의 Enter/확인 클릭은 서버로 보내지 않음 (잘못된 시도 횟수 차감 방지)
        if (!auth) {
            gPhoneToast(t('인증번호를 입력해주세요.'), 1500);
            return;
        }

        // 유효시간(3분) 초과 시 서버 요청 없이 안내
        if (sPhoneRemainTime <= 0) {
            gPhoneToast(t('인증번호 유효시간이 초과되었습니다.\n다시 발송해주세요.'), 2000);
            return;
        }

        if (sPhoneMode === 'LOGIN') {
            confirmPhoneLoginAuth(phone, auth);
            return;
        }

        comAjax('/member_proc/check_sns_phone_auth', {mm_phone: phone, auth: auth}, function(ret) {
            if (ret.code == '00') {
                // 인증 성공 — 인증된 번호 기록 후 바로 가입 페이지로 이동
                sPhoneIsAuth = true;
                sPhoneAuthPhone = phone;
                clearInterval(sPhoneTimer);
                sPhoneGoJoin();
            } else if (ret.code == '99') {
                // 본인 인증은 성공 — 이미 가입된 번호(중복 계정) 또는 15일 이내 탈퇴 번호
                closeSnsPhonePopup();
                if (ret.data && ret.data.join_type) {
                    // 팝업 닫기 애니메이션 이후 중복 계정 팝업 표시
                    setTimeout(function() {
                        // sPhoneJoinType: 사용자가 누른 SNS(GOOGLE/WECHAT) → 최근 로그인 배지 기록에 사용
                        showDuplicateProviderPopup(ret.data.join_type, ret.data.mm_phone || '', sPhoneJoinType);
                    }, 400);
                } else {
                    commonAlert(ret.msg, function() {});
                }
            } else {
                sPhoneAuthCount++;
                if (sPhoneAuthCount > 3) {
                    var phonePopupDisplay = $('#sns-phone-popup').css('display');
                    $('#sns-phone-popup').hide();
                    commonAlert(t('인증 오류가 3회 초과되었습니다.'), function() {
                        closeSnsPhonePopup();
                    });
                } else {
                    // 불일치 — 입력값 비우고 다시 입력 유도
                    gPhoneToast(t('잘못된 인증번호입니다. (') + sPhoneAuthCount + '/3)', 1500);
                    $('#sns-phone-auth-input').val('').focus();
                    sPhoneApplyConfirmBtnState();
                }
            }
        });
    });

    // Enter 키 처리: 휴대폰번호 입력칸 → 인증 요청(버튼 활성 상태일 때만), 인증번호 입력칸 → 확인
    $('#sns-phone-input').on('keydown', function(e) {
        if (e.which === 13 && !$('#sns-phone-btn-auth').prop('disabled')) {
            e.preventDefault();
            $('#sns-phone-btn-auth').click();
        }
    });
    // 인증번호 입력란 값이 바뀔 때마다 확인 버튼 활성/비활성 갱신
    $('#sns-phone-auth-input').on('input', sPhoneApplyConfirmBtnState);
    $('#sns-phone-auth-input').on('keydown', function(e) {
        // 비활성 상태(인증번호 미입력)에서는 Enter로도 확인 요청을 보내지 않음
        if (e.which === 13) {
            e.preventDefault();
            if (!$('#sns-phone-btn-check').prop('disabled')) {
                $('#sns-phone-btn-check').click();
            }
        }
    });

    /**
     * 인증 완료 후 join_sns_start로 이동 (phonenum 포함)
     * 인증 성공 콜백에서 바로 호출
     */
    function sPhoneGoJoin() {
        var phone = $('#sns-phone-input').val().replace(/[^0-9]/g, '');
        // WeChat: unionid가 있으면 우선 사용 (크로스 플랫폼 지원)
        var joinKey = (sPhoneJoinType === 'WECHAT' && sPhoneUnionId) ? sPhoneUnionId : sPhoneJoinKey;
        // 개인정보(전화번호)는 URL 쿼리가 아니라 POST 폼으로 보낸다 (접근 로그에 남지 않도록)
        // 이름·이메일은 SNS 로그인 단계에서 세션에 저장되어 있어 따로 보내지 않는다
        var $joinForm = $('<form method="post" action="/member/join_sns_start"></form>');
        $joinForm.append($('<input type="hidden" name="join_key">').val(joinKey));
        $joinForm.append($('<input type="hidden" name="join_type">').val(sPhoneJoinType));
        $joinForm.append($('<input type="hidden" name="phonenum">').val(phone));
        $joinForm.appendTo('body').submit();
    }

    // 하단 취소 버튼 / 우상단 X 버튼 — 동일하게 닫기
    $('#sns-phone-btn-close, #sns-phone-btn-x').click(function() {
        closeSnsPhonePopup();
    });
</script>
<script>
  // 휴대폰 번호 로그인: 화면에서 바로 인증 (서버 주소·응답 처리는 팝업 방식과 같음)
  $(function() {
    var ph = document.getElementById('lgPhone'), req = document.getElementById('lgReq'), box = document.getElementById('lgCodeBox'),
      code = document.getElementById('lgCode'), go = document.getElementById('lgGo'), tm = document.getElementById('lgTime'),
      msg = document.getElementById('lgMsg'), rs = document.getElementById('lgResend'), timer = null, left = 180, sent = false, fail = 0, busy = false;
    function digits() { return ph.value.replace(/[^0-9]/g, ''); }
    function fmt(v) { v = v.replace(/[^0-9]/g, '').slice(0, 11); return v.length > 7 ? v.slice(0, 3) + '-' + v.slice(3, 7) + '-' + v.slice(7) : v.length > 3 ? v.slice(0, 3) + '-' + v.slice(3) : v; }
    function ok11() { return digits().length === 11; }
    function reset() {
      sent = false; clearInterval(timer); ph.disabled = false; req.textContent = t('인증 요청'); req.disabled = !ok11();
      box.classList.remove('on'); code.value = ''; go.disabled = true; msg.textContent = ''; fail = 0;
    }
    function tick() {
      left--;
      var l = Math.max(left, 0);
      tm.textContent = ('0' + Math.floor(l / 60)).slice(-2) + ':' + ('0' + l % 60).slice(-2);
      if (left === 120) rs.disabled = false;
      if (left <= 0) { clearInterval(timer); msg.textContent = t('인증 시간이 지났어요. 재발송을 눌러 주세요.'); go.disabled = true; rs.disabled = false; }
    }
    function send() {
      if (busy) return;
      busy = true;
      comAjax('/member_proc/check_phone_login', { mm_phone: digits() }, function(ret) {
        busy = false;
        if (ret.code == '00' && ret.data && ret.data.skip_auth) {
          sessionStorage.removeItem('chat_user_connect');
          location.replace('/');
          return;
        }
        if (ret.code == '00') {
          sent = true; ph.disabled = true; req.textContent = t('번호 변경'); req.disabled = false; box.classList.add('on');
          left = 181; clearInterval(timer); rs.disabled = true; tick(); timer = setInterval(tick, 1000);
          msg.innerHTML = '<b>' + $('<i>').text(ph.value).html() + '</b>' + t('로 인증번호를 보냈어요.');
          code.value = ''; go.disabled = true; fail = 0; code.focus();
        } else {
          commonAlert(ret.msg || (ret.code == '90' ? t('회원가입이 필요합니다.') : t('오류가 발생했습니다.')), function() {});
        }
      });
    }
    function login() {
      if (go.disabled || busy) return;
      busy = true;
      var phone = digits();
      comAjax('/member_proc/check_phone_login_auth', { mm_phone: phone, auth: code.value }, function(ret) {
        busy = false;
        if (ret.code == '00') {
          clearInterval(timer);
          sessionStorage.removeItem('chat_user_connect');
          comAjax('/member_proc/set_last_login_type', { login_type: 'WEB' }, function() { location.replace('/'); });
        } else if (ret.code == '90') {
          clearInterval(timer);
          location.href = '/member/join_start?phone=' + encodeURIComponent(phone);
        } else if (ret.code == '92') {
          fail++;
          if (fail >= 3) {
            reset();
            commonAlert(t('인증번호 입력이 3회 이상 실패했습니다.\n처음부터 다시 진행해주세요.'), function() {});
            return;
          }
          msg.textContent = t('인증번호가 일치하지 않습니다. (') + (3 - fail) + t('회 남음)');
          code.value = ''; go.disabled = true; code.focus();
        } else {
          commonAlert(ret.msg || t('오류가 발생했습니다. 다시 시도해주세요.'), function() {});
        }
      });
    }
    ph.addEventListener('input', function() { ph.value = fmt(ph.value); req.disabled = !ok11(); });
    ph.addEventListener('keydown', function(e) { if (e.key === 'Enter' && !req.disabled && !sent) send(); });
    req.addEventListener('click', function() { if (sent) { reset(); ph.focus(); } else send(); });
    rs.addEventListener('click', send);
    code.addEventListener('input', function() { code.value = code.value.replace(/[^0-9]/g, ''); go.disabled = code.value.length < 6 || left <= 0; });
    code.addEventListener('keydown', function(e) { if (e.key === 'Enter') login(); });
    go.addEventListener('click', login);
  });
</script>
