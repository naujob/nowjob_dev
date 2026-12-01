<?php
class Member_proc extends CI_Controller
{
    // 심사용 테스트 전화번호 목록 (개발서버 더미 회원 전용 의도)
    // 주의: 환경(dev/prod) 분기가 없어 이 목록은 운영에서도 동작함 - SMS 인증 생략, 즉시 회원가입/로그인 처리
    // 목록에 실제 사용자 번호가 섞이지 않도록 관리 필요
    private $test_phone_numbers = ["01033333333","01077777777","01066666666","01055555555", "01011111111","01044444444","01022222222","01011112222","01011114444","01011115555","01011116666","01011117777"];

    function __construct()
    {
        parent::__construct();

        # 모델 로드
        $this->load->model('sitemodel', 'site_model');
        $this->load->model('membermodel', 'member_model');
    }

    /**
     * 비즈니스 로직 오류를 파일에 기록하는 함수
     */
    private function log_business_error($function_name, $error_message, $data = [])
    {
        try {
            $log_data = [
                'timestamp' => date('Y-m-d H:i:s'),
                'function' => $function_name,
                'error' => $error_message,
                'data' => $data,
                'ip' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown',
                'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : 'unknown'
            ];

            $log_file = '/website/nowapk/logs/business_error_' . date('Y-m-d') . '.log';
            $log_line = json_encode($log_data, JSON_UNESCAPED_UNICODE) . "\n";

            file_put_contents($log_file, $log_line, FILE_APPEND | LOCK_EX);
        } catch (Exception $e) {
            // 로그 기록 실패 시 무시
        }
    }

    /**
     * 휴대폰 회원 로그인 처리 (세션 설정)
     */
    private function loginPhoneMember($mem_info)
    {
        $addr_info = $this->member_model->getAddress(["ad_type" => "MEMBER", "mm_idx" => $mem_info["mm_idx"]]);
        $this->user->setUser([
            "mm_idx" => $mem_info["mm_idx"],
            "mm_id" => $mem_info["mm_id"],
            "mm_point" => $mem_info["mm_point"],
            "mm_name" => get_member_display_name($mem_info),
            "mm_type" => $mem_info["mm_type"],
            "mm_join_type" => $mem_info["mm_join_type"],
            "mm_img" => $mem_info["mm_thumb"],
            "ad_addr" => isset($addr_info["ad_addr"]) ? $addr_info["ad_addr"] : "",
            "ad_gps_x" => isset($addr_info["ad_gps_x"]) ? $addr_info["ad_gps_x"] : "",
            "ad_gps_y" => isset($addr_info["ad_gps_y"]) ? $addr_info["ad_gps_y"] : "",
            "mm_sex" => $mem_info["mm_sex"],
        ]);
    }

    /**
     * 휴대폰 회원 생성 및 로그인 처리 (심사용 테스트 번호 전용 더미 회원)
     * - mm_id(phone_번호_시각)는 예측 가능한 값으로, 실사용자 가입과 무관 (mm_pwd는 빈값)
     * - DI/CI를 저장하지 않으므로 PASS 기반 탈퇴 차단 대상이 아님
     * - 호출처: check_phone_login() 내 test_phone_numbers 분기만 사용
     */
    private function createAndLoginPhoneMember($normalized_phone)
    {
        $mm_id = "phone_" . $normalized_phone . "_" . time();
        $mm_pwd = ""; // 비밀번호 없음 (휴대폰 SMS 인증으로 로그인)

        $insert_data = [
            "mm_id" => $mm_id,
            "mm_pwd" => $mm_pwd,
            "mm_phone" => $normalized_phone,
            "mm_join_type" => "WEB",
            "mm_status" => "Y",
            "last_login_dt" => date("Y-m-d H:i:s"),
        ];

        $this->db->insert("st_member", $insert_data);
        $mm_idx = $this->db->insert_id();

        if (empty($mm_idx)) {
            return null;
        }

        $mem_info = $this->member_model->getMember(["mm_idx" => $mm_idx]);
        if ($mem_info == null) {
            return null;
        }

        $addr_info = $this->member_model->getAddress(["ad_type" => "MEMBER", "mm_idx" => $mem_info["mm_idx"]]);
        if (!is_array($addr_info)) {
            $addr_info = [];
        }

        $this->user->setUser([
            "mm_idx" => $mem_info["mm_idx"],
            "mm_id" => $mem_info["mm_id"],
            "mm_point" => $mem_info["mm_point"],
            "mm_name" => get_member_display_name($mem_info),
            "mm_type" => $mem_info["mm_type"],
            "mm_join_type" => $mem_info["mm_join_type"],
            "mm_img" => $mem_info["mm_thumb"],
            "ad_addr" => isset($addr_info["ad_addr"]) ? $addr_info["ad_addr"] : "",
            "ad_gps_x" => isset($addr_info["ad_gps_x"]) ? $addr_info["ad_gps_x"] : "",
            "ad_gps_y" => isset($addr_info["ad_gps_y"]) ? $addr_info["ad_gps_y"] : "",
            "mm_sex" => $mem_info["mm_sex"],
        ]);

        if (function_exists('session_write_close')) {
            session_write_close();
        }

        return $mem_info;
    }

    /**
     * Google ID Token 검증
     */
    private function verify_google_id_token($id_token, $allowed_client_ids = [])
    {
        if ($id_token == "") {
            return ["ok" => false, "error" => "id_token 없음"];
        }

        $url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . urlencode($id_token);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($response === false || $http_code != 200) {
            return ["ok" => false, "error" => "토큰 검증 실패: " . $curl_error];
        }

        $data = json_decode($response, true);
        if (!is_array($data) || empty($data["sub"])) {
            return ["ok" => false, "error" => "토큰 정보 파싱 실패"];
        }

        if (!empty($allowed_client_ids)) {
            $aud = isset($data["aud"]) ? $data["aud"] : "";
            if ($aud == "" || !in_array($aud, $allowed_client_ids, true)) {
                return ["ok" => false, "error" => "클라이언트 ID 불일치"];
            }
        }

        if (isset($data["exp"]) && (int)$data["exp"] < time()) {
            return ["ok" => false, "error" => "토큰 만료"];
        }

        return ["ok" => true, "data" => $data];
    }

    /**
     * SNS 액세스 토큰을 제공자(카카오/네이버) API로 검증하고 신뢰 가능한 사용자 정보를 돌려준다
     *
     * 클라이언트(앱/웹)가 보낸 mm_join_key·전화번호는 위조가 가능하므로, 토큰이 함께 온 경우
     * 서버가 직접 제공자에게 물어 확인한 값만 신뢰한다. 확인된 전화번호는 본인 번호로 간주한다.
     *
     * @param string $join_type KAKAO 또는 NAVER
     * @param string $access_token 클라이언트가 SDK로 받은 액세스 토큰
     * @return array ["ok"=>bool, "join_key"=>"", "phone"=>"", "name"=>"", "email"=>"", "gender"=>"", "birthyear"=>"", "birthday"=>""]
     *               gender는 각 제공자 원본 형식 유지 (카카오: MALE/FEMALE, 네이버: M/F)
     */
    private function verifySnsAccessToken($join_type, $access_token)
    {
        // 검증 실패 시 공통 반환값
        $fail = ["ok" => false, "join_key" => "", "phone" => "", "name" => "", "email" => "", "gender" => "", "birthyear" => "", "birthday" => ""];

        if ($access_token == "") {
            return $fail;
        }

        if ($join_type == "KAKAO") {
            $kakao_setting = getSettingInfo(["st_group" => "카카오"]);
            $kakao_client_id = isset($kakao_setting["REST_API_KEY"]) ? $kakao_setting["REST_API_KEY"] : "";
            if (empty($kakao_client_id)) {
                error_log("[verifySnsAccessToken] 카카오 REST_API_KEY 설정 없음");
                return $fail;
            }

            $this->load->library('KakaoLogin');
            $kakaoLogin = new KakaoLogin($kakao_client_id);
            $result = $kakaoLogin->getUserInfo($access_token);

            // 토큰이 만료·위조되었으면 200이 아닌 코드가 온다 (토큰 값 자체는 로그에 남기지 않는다)
            $http_code = isset($result["code"]) ? $result["code"] : 0;
            if ($http_code != 200 || empty($result["data"]["id"])) {
                error_log("[verifySnsAccessToken] 카카오 토큰 검증 실패 http_code=" . $http_code);
                return $fail;
            }

            $kakao_user = $result["data"];
            $kakao_account = isset($kakao_user["kakao_account"]) ? $kakao_user["kakao_account"] : [];

            // 이름: name 우선, 없으면 프로필 닉네임 (클라이언트 JS와 동일한 우선순위)
            $name = isset($kakao_account["name"]) ? $kakao_account["name"] : "";
            if (trim($name) === "" && isset($kakao_account["profile"]["nickname"])) {
                $name = $kakao_account["profile"]["nickname"];
            }

            // 성별: 카카오는 male/female(소문자)로 주므로 기존 처리에 맞춰 대문자로 통일
            $gender = isset($kakao_account["gender"]) ? strtoupper($kakao_account["gender"]) : "";
            if ($gender != "MALE" && $gender != "FEMALE") {
                $gender = "";
            }

            return [
                "ok" => true,
                "join_key" => (string)$kakao_user["id"],
                "phone" => normalizeSnsPhone(isset($kakao_account["phone_number"]) ? $kakao_account["phone_number"] : ""),
                "name" => $name,
                "email" => isset($kakao_account["email"]) ? $kakao_account["email"] : "",
                "gender" => $gender,
                "birthyear" => isset($kakao_account["birthyear"]) ? $kakao_account["birthyear"] : "",
                "birthday" => isset($kakao_account["birthday"]) ? $kakao_account["birthday"] : "",
            ];
        } else if ($join_type == "NAVER") {
            $this->load->library('NaverLogin');
            $naverLogin = new NaverLogin();
            $result = $naverLogin->getUserInfo($access_token);

            $http_code = isset($result["code"]) ? $result["code"] : 0;
            if ($http_code != 200 || empty($result["data"]["response"]["id"])) {
                error_log("[verifySnsAccessToken] 네이버 토큰 검증 실패 http_code=" . $http_code);
                return $fail;
            }

            $naver_user = $result["data"]["response"];

            // 성별: 네이버는 M/F로 주며 기존 login() 처리와 형식이 같다
            $gender = isset($naver_user["gender"]) ? strtoupper($naver_user["gender"]) : "";
            if ($gender != "M" && $gender != "F") {
                $gender = "";
            }

            return [
                "ok" => true,
                "join_key" => (string)$naver_user["id"],
                "phone" => normalizeSnsPhone(isset($naver_user["mobile"]) ? $naver_user["mobile"] : ""),
                "name" => isset($naver_user["name"]) ? $naver_user["name"] : "",
                "email" => isset($naver_user["email"]) ? $naver_user["email"] : "",
                "gender" => $gender,
                "birthyear" => isset($naver_user["birthyear"]) ? $naver_user["birthyear"] : "",
                "birthday" => isset($naver_user["birthday"]) ? $naver_user["birthday"] : "",
            ];
        }

        // 지원하지 않는 제공자
        return $fail;
    }

    # 로그인 처리
    function login()
    {
        $mm_id = input_post("mm_id", "");
        $mm_pwd = input_post("mm_pwd", "");
        $mm_join_type = input_post("mm_join_type", "web");
        $mm_join_key = input_post("mm_join_key", "");
        $mem_info = null;
        $idsave = input_post("idsave", "");

        // 세션 및 쿠키 정보 로그 기록 (디버깅용)
        // $debug_log = "========== [LOGIN_ATTEMPT] time: " . date("Y-m-d H:i:s") . " ==========\n";
        // $debug_log .= "SESSION: \n" . print_r($_SESSION, true) . "\n";
        // $debug_log .= "COOKIE: \n" . print_r($_COOKIE, true) . "\n";
        // $log_dir = dirname(dirname(dirname(__DIR__))) . "/logs"; // /home/nowapk/dev_nowapk/logs
        // @file_put_contents($log_dir . "/login_debug_" . date('Y-m-d') . ".log", $debug_log, FILE_APPEND | LOCK_EX);

        if ($mm_join_type == "web") {
            # 로그인처리
            if ($mm_id == "") {
                json_return("90", "아이디를 입력해주세요.");
                exit;
            }

            if ($mm_pwd == "") {
                json_return("90", "비밀번호를 입력해주세요.");
                exit;
            }

            # 정보조회후 로그인처리 (같은 아이디 행이 여러 개일 수 있어 활성 회원 먼저 조회)
            // WEB(기존·관리자 생성)과 PASS(NICE 가입) 계정 모두 아이디/비밀번호 로그인 대상
            $login_where = ["mm_id" => $mm_id, "mm_pwd" => $this->common->getSqlPass($mm_pwd)];
            $mem_info = $this->member_model->getMemberWebOrPass(array_merge($login_where, ["mm_status" => "Y"]));

            if ($mem_info == null) {
                // 활성 회원이 없으면 상태별 안내: 15일 이내 탈퇴 / 정지 / 그 외(15일 지난 탈퇴 포함)는 없는 회원
                $inactive_info = $this->member_model->getMemberWebOrPass($login_where);
                if ($inactive_info != null && get_withdrawn_rejoin_date($inactive_info) !== false) {
                    json_return("91", withdrawn_message($inactive_info));
                    exit;
                }
                if ($inactive_info != null && substr($inactive_info["mm_status"], 0, 1) == "S") {
                    json_return("90", "이용이 정지된 회원입니다.");
                    exit;
                }
                json_return("90", "아이디 또는 비밀번호가 일치하지 않습니다.<br>다시 확인 후 입력해주시기 바랍니다.");
                exit;
            }
        } else if ($mm_join_type == "KAKAO" || $mm_join_type == "APPLE" || $mm_join_type == "NAVER") {

            //json_return("99","테스트1 정상적인 접근이 아닙니다.(".$join_type."key:".$join_key.")");
            //exit;

            # 로그인처리
            if ($mm_join_key == "") {
                json_return("99", "정상적인 접근이 아닙니다.");
                exit;
            }

            // 액세스 토큰 검증 (앱이 SNS SDK로 받은 토큰을 서버가 제공자 API로 확인)
            // 토큰이 없으면 기존 동작 유지 — 구버전 앱 호환 (단, 전화번호를 신뢰하지 않는다)
            $access_token = input_post("access_token", "");
            $token_verified = false;  // 토큰으로 계정 주인이 확인되었는가
            $phone_verified = false;  // 제공자가 알려준 전화번호인가 (본인 번호로 신뢰 가능)
            $verified_sns = null;

            if ($access_token != "" && ($mm_join_type == "KAKAO" || $mm_join_type == "NAVER")) {
                $verified_sns = $this->verifySnsAccessToken($mm_join_type, $access_token);
                if (empty($verified_sns["ok"])) {
                    json_return("99", "로그인 인증에 실패했습니다. 다시 시도해주세요.");
                    exit;
                }
                // 계정 탈취 차단: 클라이언트가 보낸 ID와 제공자가 확인해준 ID가 다르면 거부
                if ((string)$verified_sns["join_key"] !== (string)$mm_join_key) {
                    error_log("[login] SNS 토큰 소유자 불일치 join_type=" . $mm_join_type . " IP=" . $this->input->ip_address());
                    json_return("99", "정상적인 접근이 아닙니다.");
                    exit;
                }
                $token_verified = true;
            }

            // 카카오 로그인 시 7개 파라미터 받기 (로깅용)
            $sns_phone = "";
            if ($mm_join_type == "KAKAO") {
                $kakaoid = input_post("kakaoid", "");
                $kakaoname = input_post("kakaoname", "");
                $kakaophone = input_post("kakaophone", "");
                $kakaogender = input_post("kakaogender", "");
                $kakaobirthyear = input_post("kakaobirthyear", "");
                $kakaobirthday = input_post("kakaobirthday", "");
                $kakaoemail = input_post("kakaoemail", "");
                // 국제표기(+82 10-...)로 올 수 있으므로 네이버·애플과 같이 국내 번호로 정규화
                $sns_phone = normalizeSnsPhone($kakaophone);

                // 토큰이 검증됐으면 클라이언트 값 대신 카카오가 확인해준 값만 사용 (위조 차단)
                if ($token_verified) {
                    $kakaoid = $verified_sns["join_key"];
                    $kakaoname = $verified_sns["name"];
                    $kakaogender = $verified_sns["gender"];
                    $kakaobirthyear = $verified_sns["birthyear"];
                    $kakaobirthday = $verified_sns["birthday"];
                    $kakaoemail = $verified_sns["email"];
                    // 카카오가 번호를 주지 않으면(스코프 미동의) 클라이언트 값을 그대로 두되 신뢰하지는 않는다
                    if ($verified_sns["phone"] != "") {
                        $sns_phone = $verified_sns["phone"];
                        $phone_verified = true;
                    }
                }

                // 로그 기록 (선택사항)
                // error_log("카카오 로그인 파라미터: kakaoid=" . $kakaoid . ", kakaoname=" . $kakaoname);
            } else if ($mm_join_type == "NAVER") {
                // 네이버 로그인 시 파라미터 받기
                $navername = input_post("navername", "");
                $naveremail = input_post("naveremail", "");
                $navergender = input_post("navergender", "");
                $naverbirthyear = input_post("naverbirthyear", "");
                $naverbirthday = input_post("naverbirthday", "");
                $sns_phone = normalizeSnsPhone(input_post("naverphone", ""));

                // 토큰이 검증됐으면 클라이언트 값 대신 네이버가 확인해준 값만 사용 (위조 차단)
                if ($token_verified) {
                    $navername = $verified_sns["name"];
                    $naveremail = $verified_sns["email"];
                    $navergender = $verified_sns["gender"];
                    $naverbirthyear = $verified_sns["birthyear"];
                    $naverbirthday = $verified_sns["birthday"];
                    // 네이버가 번호를 주지 않으면(스코프 미동의) 클라이언트 값을 그대로 두되 신뢰하지는 않는다
                    if ($verified_sns["phone"] != "") {
                        $sns_phone = $verified_sns["phone"];
                        $phone_verified = true;
                    }
                }
            } else if ($mm_join_type == "APPLE") {
                // 애플 로그인 시 전화번호 파라미터 받기
                $sns_phone = normalizeSnsPhone(input_post("applephone", ""));
            }

            $mem_info = $this->member_model->getMember(["mm_join_type" => $mm_join_type, "mm_join_key" => $mm_join_key, "mm_status" => "Y"]);
            if ($mem_info != null && $mem_info["mm_status"] == "Y") {
                //로그인 성공 하도록
            } else {
                //회원정보 없으면 탈퇴 여부 체크: 15일 이내 탈퇴(N/H)면 차단, 아니면 신규 회원과 동일하게 가입 흐름
                $withdrawn = $this->member_model->findRecentWithdrawn(["join_type" => $mm_join_type, "join_key" => $mm_join_key]);
                if ($withdrawn != null) {
                    json_return("91", withdrawn_message($withdrawn));
                    exit;
                }

                $mem_info = null;
                if ($mem_info == null) {
                    // 회원정보가 없을 때 전화번호 중복 체크
                    if (!empty($sns_phone)) {
                        $duplicate_check = $this->checkDuplicatePhoneForSnsLogin($sns_phone);
                        if (!empty($duplicate_check["is_withdrawn"])) {
                            // 15일 이내 탈퇴한 번호 → 탈퇴 안내 (join_type 없음 → 화면은 알림만 표시)
                            json_return("91", $duplicate_check["message"]);
                            exit;
                        }
                        if ($duplicate_check["is_duplicate"]) {
                            // 제공자 API가 확인해준 번호이므로 본인 번호로 신뢰한다
                            // → 화면이 이어서 호출하는 phone_auto_login이 문자 인증 없이 통과된다 (10분, 1회용)
                            if ($phone_verified) {
                                set_verified_phone($sns_phone, $mm_join_type . "_APP");
                            }

                            // 전화번호가 이미 가입되어 있으면 특별한 코드로 반환
                            json_return("91", $duplicate_check["message"], [
                                "join_type" => $duplicate_check["join_type"],
                                "mm_phone" => isset($duplicate_check["mm_phone"]) ? $duplicate_check["mm_phone"] : ""
                            ]);
                            exit;
                        }
                    }

                    // 회원이 없을 때 SNS 정보를 저장 (앱에서 전달받은 정보 포함)
                    if ($mm_join_type == "KAKAO") {
                        // 성별 변환: MALE/FEMALE -> 남/여
                        $gender_converted = "";
                        if ($kakaogender == "MALE") {
                            $gender_converted = "남";
                        } else if ($kakaogender == "FEMALE") {
                            $gender_converted = "여";
                        }

                        $sns_info = [
                            "join_type" => "KAKAO",
                            "join_key" => $mm_join_key,
                            "username" => !empty($kakaoname) ? $kakaoname : "kakao_" . $mm_join_key,
                            "email" => !empty($kakaoemail) ? $kakaoemail : "",
                            "gender" => $gender_converted,
                            "phonenum" => $sns_phone,
                            // 카카오 원본 생년월일은 변형 없이 그대로 전달 (st_member_kakao_birth에 원본 보관용)
                            "birthyear" => !empty($kakaobirthyear) ? $kakaobirthyear : "",
                            "birthday" => !empty($kakaobirthday) ? $kakaobirthday : "",
                        ];

                        // 기존 로그 삭제
                        $this->site_model->deleteSiteLog(["session_id" => session_id(), "sl_status" => "Y"]);

                        // SNS 정보 로그 저장
                        $this->site_model->setSiteLog(
                            [
                                // 현재 사용자의 세션 ID를 저장 (소셜 로그 기록, 추후 회원가입시 정보 연동 목적)
                                // session_id() 함수는 현재 세션의 고유 식별자인 세션 ID 문자열을 반환합니다. 이 값은 사용자의 세션을 구분하는 데 사용됩니다.
                                "session_id" => session_id(),
                                "sl_type" => "JOIN",
                                "sl_step" => "SNS",
                                "sl_txt" => json_encode($sns_info, JSON_UNESCAPED_UNICODE)
                            ],
                            [
                                "session_id" => session_id(),
                                "sl_type" => "JOIN",
                                "sl_step" => "SNS",
                                "sl_status" => "Y"
                            ]
                        );
                    } else if ($mm_join_type == "NAVER") {
                        // 성별 변환: M/F 또는 남/여 -> 남/여
                        $gender_converted = "";
                        if ($navergender == "M" || $navergender == "남") {
                            $gender_converted = "남";
                        } else if ($navergender == "F" || $navergender == "여") {
                            $gender_converted = "여";
                        }

                        $sns_info = [
                            "join_type" => "NAVER",
                            "join_key" => $mm_join_key,
                            "username" => !empty($navername) ? $navername : "naver_" . $mm_join_key,
                            "email" => !empty($naveremail) ? $naveremail : "",
                            "gender" => $gender_converted,
                            "phonenum" => $sns_phone,
                            // 개인정보 보호: 월·일은 저장하지 않고 출생연도만 남긴다
                            "birthyear" => !empty($naverbirthyear) ? $naverbirthyear : "",
                            "birthday" => "",
                        ];

                        // 기존 로그 삭제
                        $this->site_model->deleteSiteLog(["session_id" => session_id(), "sl_status" => "Y"]);

                        // SNS 정보 로그 저장
                        $this->site_model->setSiteLog(
                            [
                                "session_id" => session_id(),
                                "sl_type" => "JOIN",
                                "sl_step" => "SNS",
                                "sl_txt" => json_encode($sns_info, JSON_UNESCAPED_UNICODE)
                            ],
                            [
                                "session_id" => session_id(),
                                "sl_type" => "JOIN",
                                "sl_step" => "SNS",
                                "sl_status" => "Y"
                            ]
                        );
                    }

                    json_return("90", "회원정보를 찾을수 없습니다.");
                    exit;
                }
            }
        }


        //di가 있는 경우 같은 di가 있는 회원으로 로그인 전환 처리
        if ($mem_info["mm_di"] != "" && $mem_info["stop_dt"] != "0000-00-00 00:00:00" && $mem_info["mm_status"] != "Y") {
            $sql = "select * FROM st_member
                      where mm_di = '" . $mem_info["mm_di"] . "'
                      and   stop_dt = '0000-00-00 00:00:00'
                      limit 1 ";
            $query = $this->db->query($sql);
            $result = $query->result_array();
            $mem_info = $this->member_model->getMember(["mm_idx" => $result[0]["mm_idx"]]);
        }

        $addr_info = $this->member_model->getAddress(["ad_type" => "MEMBER", "mm_idx" => $mem_info["mm_idx"]]);
        $this->user->setUser([
            "mm_idx" => $mem_info["mm_idx"],
            "mm_id" => $mem_info["mm_id"],
            "mm_point" => $mem_info["mm_point"],
            "mm_name" => get_member_display_name($mem_info),
            "mm_type" => $mem_info["mm_type"],
            "mm_join_type" => $mem_info["mm_join_type"],
            "mm_img" => $mem_info["mm_thumb"],
            "ad_addr" => $addr_info["ad_addr"],
            "ad_gps_x" => $addr_info["ad_gps_x"],
            "ad_gps_y" => $addr_info["ad_gps_y"],
            "mm_sex" => $mem_info["mm_sex"],
        ]);


        # 접속 처리
        $this->member_model->updatemember(["last_login_dt" => get_today()], ["mm_id" => $mm_id]);

        # 최근 로그인 방식 저장 (세션 + 쿠키): 웹(휴대폰/아이디) 로그인도 배지 기준으로 기록
        save_last_login_type($mm_join_type == "web" ? "WEB" : $mm_join_type);

        # 헤더 정보 업데이트 : UUID로 디바이스를 찾아 현재 로그인한 회원과 연결한다.
        $headers = apache_request_headers();
        if (isset($headers["uuid"])) {
            // UUID로 디바이스 정보를 조회한다 (mm_idx 조건 없이)
            $mem_device = $this->member_model->getMemberDevice(["uuid" => $headers["uuid"]]);
            # 빈값이 아니라면
            if ($mem_device != null) {
                // 해당 디바이스를 로그인한 회원(mm_idx)과 연결 (기존 연결 관계와 무관하게 재할당)
                $this->member_model->setMemberDevice(
                    ["mm_idx" => $mem_info["mm_idx"]],
                    ["uuid" => $headers["uuid"]]
                );
            }
        }

        // iOS/Android일 때 쿠키의 UUID로 디바이스 연결 (헤더에 uuid가 없는 경우)
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
        $is_ios = preg_match('/nowjobswift|CFNetwork|Darwin/i', $user_agent) || preg_match('/\b(iPhone|iPad|iPod)\b/i', $user_agent);
        $is_android = preg_match('/NowJobApp_Android|Android/i', $user_agent);

        // 헤더에 UUID가 없고, iOS 또는 Android인 경우 쿠키의 UUID 사용
        if (($is_ios || $is_android) && (!isset($headers["uuid"]) || empty($headers["uuid"]))) {
            $uuid_cookie = isset($_COOKIE['uuid']) ? $_COOKIE['uuid'] : '';
            
            // OS 타입에 따라 토큰이 있는 디바이스를 우선적으로 찾기 (푸시 알림을 위해 토큰이 있는 디바이스가 중요)
            $os_type_for_query = $is_ios ? 'ios' : 'android';
            $sql = "SELECT * FROM st_member_device 
                    WHERE token IS NOT NULL 
                    AND token != '' 
                    AND os_type = ?
                    ORDER BY reg_dt DESC 
                    LIMIT 1";
            $query = $this->db->query($sql, [$os_type_for_query]);
            $token_device = $query->row_array();
            
            $target_uuid = null;
            
            if ($token_device && !empty($token_device["token"])) {
                // 토큰이 있는 디바이스가 있으면 이것을 우선적으로 연결
                $target_uuid = $token_device["uuid"];
            } else if ($uuid_cookie != "") {
                // 토큰이 있는 디바이스가 없으면 쿠키의 UUID 사용 (mm_idx 조건 없이)
                $cookie_device = $this->member_model->getMemberDevice(["uuid" => $uuid_cookie]);
                if ($cookie_device != null) {
                    $target_uuid = $uuid_cookie;
                } else {
                    // 쿠키의 UUID로 디바이스가 없으면 새로 생성 (안드로이드에서 디바이스 정보가 없는 경우 대비)
                    $new_device_data = [
                        "uuid" => $uuid_cookie,
                        "mm_idx" => $mem_info["mm_idx"],
                        "os_type" => $os_type_for_query,
                        "push_yn" => "N",
                        "reg_dt" => date('Y-m-d H:i:s'),
                        "up_dt" => date('Y-m-d H:i:s')
                    ];
                    $insert_result = $this->member_model->insertMemberDevice($new_device_data);
                    if ($insert_result) {
                        $target_uuid = $uuid_cookie;
                    }
                }
            }
            
            // 하나의 디바이스만 연결 (중복 방지)
            if ($target_uuid != null) {
                // 기존에 같은 mm_idx로 연결된 다른 디바이스가 있으면 mm_idx를 0으로 되돌림
                $sql = "UPDATE st_member_device 
                        SET mm_idx = 0, up_dt = NOW() 
                        WHERE mm_idx = ? AND uuid != ?";
                $this->db->query($sql, [$mem_info["mm_idx"], $target_uuid]);
                
                // 선택한 디바이스 연결
                $this->member_model->setMemberDevice(
                    ["mm_idx" => $mem_info["mm_idx"]],
                    ["uuid" => $target_uuid]
                );
            }
        }

        # 로그인 성공 시 해당 사용자의 모든 디바이스 중 토큰이 있는 경우 push_yn을 'Y'로 활성화
        // 토큰이 있는 디바이스만 푸시 알림 활성화 (토큰이 없으면 활성화하지 않음)
        $sql = "UPDATE st_member_device
                SET push_yn = 'Y', up_dt = NOW()
                WHERE mm_idx = ? AND token IS NOT NULL AND token != ''";
        $this->db->query($sql, [$mem_info["mm_idx"]]);

        # 몽고 회원정보 DB업데이트
        $mem_device = $this->member_model->getMemberDevice(["mm_idx" => $mem_info["mm_idx"]]);
        // 채팅 저장소 제거(2026-11-23): Mongo 회원 사본 등록 없음

        if ($idsave == "Y") {
            setcookie("saved_id", $mm_id, time() + (86400 * 365), "/");
        } else {
            setcookie("saved_id", "", time() + (86400 * 365), "/");
        }

        json_return("00", "로그인 완료");
    }

    // 휴대폰 번호로 자동 로그인 (중복 SNS 계정 발견 시 사용)
    // mm_join_type POST 파라미터 추가: SNS 타입도 로그인 가능 (KAKAO, NAVER, WECHAT 등)
    // 보안: 서버가 본인 번호로 확인한 경우(카카오·네이버 서버 콜백, 문자 인증 완료)에만 인증 없이 로그인.
    //       그 외(사용자가 입력한 번호, 앱이 보낸 번호)는 "80" 반환 → 화면에서 휴대폰 문자 인증 로그인으로 이동
    function phone_auto_login()
    {
        $mm_phone = input_post("mm_phone", "");
        $mm_join_type = input_post("mm_join_type", "");

        if (empty($mm_phone)) {
            json_return("90", "전화번호 정보가 없습니다.");
            exit;
        }

        $normalized_phone = preg_replace('/[^0-9]/', '', $mm_phone);

        // 서버가 본인 번호로 확인한 경우(SNS 토큰 검증, 서버 OAuth 콜백, 문자 인증)에만 인증 없이 로그인
        // 그 외에는 "80"을 돌려 화면에서 휴대폰 문자 인증 로그인으로 유도한다
        // 본인확인 출처(카카오/네이버 OAuth, SMS 등)는 consume 전에 읽어 둔다 (consume 후에는 삭제됨)
        $verified_source = peek_verified_phone_source($normalized_phone);
        if (!consume_verified_phone($normalized_phone)) {
            json_return("80", "본인 확인이 필요합니다.", ["phone" => $mm_phone]);
            exit;
        }

        // 전화번호로 기존 회원 조회 (활성 회원만)
        $query = "SELECT * FROM st_member
                  WHERE REPLACE(REPLACE(REPLACE(mm_phone, '-', ''), ' ', ''), '.', '') = '" . $this->db->escape_str($normalized_phone) . "'
                  AND mm_status = 'Y'";

        // mm_join_type 지정 시에는 해당 타입만, 미지정 시에는 휴대폰 계정(WEB·PASS)만
        if (!empty($mm_join_type)) {
            $query .= " AND mm_join_type = '" . $this->db->escape_str($mm_join_type) . "'";
        } else {
            $query .= " AND mm_join_type IN ('WEB', 'PASS')";
        }

        $query .= " LIMIT 1";
        $result = $this->db->query($query);
        $mem_info = $result->row_array();

        if ($mem_info == null) {
            json_return("90", "회원정보를 찾을 수 없습니다.");
            exit;
        }

        // 주소정보 조회
        $addr_info = $this->member_model->getAddress(["ad_type" => "MEMBER", "mm_idx" => $mem_info["mm_idx"]]);

        // 세션 설정 (다른 로그인 경로와 동일한 배열 형태 사용)
        $this->user->setUser([
            "mm_idx" => $mem_info["mm_idx"],
            "mm_id" => $mem_info["mm_id"],
            "mm_point" => $mem_info["mm_point"],
            "mm_name" => get_member_display_name($mem_info),
            "mm_type" => $mem_info["mm_type"],
            "mm_join_type" => $mem_info["mm_join_type"],
            "mm_img" => $mem_info["mm_thumb"],
            "ad_addr" => isset($addr_info["ad_addr"]) ? $addr_info["ad_addr"] : "",
            "ad_gps_x" => isset($addr_info["ad_gps_x"]) ? $addr_info["ad_gps_x"] : "",
            "ad_gps_y" => isset($addr_info["ad_gps_y"]) ? $addr_info["ad_gps_y"] : "",
            "mm_sex" => $mem_info["mm_sex"],
        ]);

        // 최근 로그인 방식: 실제로 본인확인한 수단 기준 (계정의 가입 방식 mm_join_type은 쓰지 않음)
        // 예) 휴대폰 가입 계정이라도 카카오 본인확인으로 들어왔으면 KAKAO로 기록
        $login_type = get_login_type_from_verified_source($verified_source);
        // 구글/위챗 가입 시트에서 문자 인증 후 넘어온 경우 사용자가 누른 SNS 방식으로 기록 (문자 인증은 번호 확인 수단일 뿐)
        // login_via는 배지 표시용 값이며, 로그인 허용 여부는 consume_verified_phone으로만 판단한다
        $login_via = input_post("login_via", "");
        if ($verified_source == "SMS" && in_array($login_via, array("GOOGLE", "WECHAT"))) {
            $login_type = $login_via;
        }
        save_last_login_type($login_type != "" ? $login_type : "WEB");

        json_return("00", "로그인 완료");
    }

    # 구글 로그인 처리
    function google_login()
    {
        $id_token = input_post("id_token", "");
        $email = input_post("email", "");
        $name = input_post("name", "");

        if ($id_token == "") {
            json_return("99", "정상적인 접근이 아닙니다.");
            exit;
        }

        $google_setting = getSettingInfo(["st_group" => "구글"]);
        $client_ids = [];
        if (is_array($google_setting) && !empty($google_setting["WEB_CLIENT_ID"])) {
            $client_ids[] = $google_setting["WEB_CLIENT_ID"];
        }

        if (empty($client_ids)) {
            json_return("99", "구글 로그인 설정이 없습니다. 관리자에게 문의해주세요.");
            exit;
        }

        $verify = $this->verify_google_id_token($id_token, $client_ids);
        if (!$verify["ok"]) {
            $this->log_business_error("google_login", "구글 토큰 검증 실패", ["error" => $verify["error"]]);
            json_return("99", "구글 로그인에 실패했습니다.");
            exit;
        }

        $token_data = $verify["data"];
        $google_sub = $token_data["sub"];
        if ($email == "" && !empty($token_data["email"])) {
            $email = $token_data["email"];
        }
        if ($name == "" && !empty($token_data["name"])) {
            $name = $token_data["name"];
        }

        // 1) 구글 가입 회원인지 조회 (정상 회원만)
        $mem_info = $this->member_model->getMember([
            "mm_join_type" => "GOOGLE",
            "mm_join_key" => $google_sub,
            "mm_status" => "Y"
        ]);

        // 2) GOOGLE이 없으면 이메일로 기존 회원 조회는 하지 않음
        // 이유: 이메일만으로 기존 회원을 판단하면 다른 SNS로 가입된 회원이 로그인되는 문제 발생
        // 대신 신규 가입 플로우로 보내서 휴대폰 입력 단계에서 중복 감지하도록 통일

        if ($mem_info == null) {
            // 3) 15일 이내 탈퇴 회원(N/H)이면 차단, 아니면 신규 회원과 동일하게 가입 흐름 (join_key 포함 90)
            $withdrawn = $this->member_model->findRecentWithdrawn(["join_type" => "GOOGLE", "join_key" => $google_sub]);
            if ($withdrawn != null) {
                json_return("91", withdrawn_message($withdrawn));
                exit;
            }

            if ($mem_info == null) {
                // 4) 회원이 없으면 SNS 정보 임시 저장 (회원가입으로 이어질 수 있도록)
                $sns_info = [
                    "join_type" => "GOOGLE",
                    "join_key" => $google_sub,
                    "username" => !empty($name) ? $name : "google_" . $google_sub,
                    "email" => !empty($email) ? $email : "",
                ];

                // **"회원가입을 하러 온 손님의 정보를 장부에 임시로 적어두는 과정"**
                // 사용자가 구글 로그인을 성공한 직후, 실제 회원가입 버튼을 누르기 전까지 그 정보를 잃어버리지 않게 서버 데이터베이스(DB)라는 창고에 **'임시 저장'**
                $this->site_model->deleteSiteLog(["session_id" => session_id(), "sl_status" => "Y"]);
                $this->site_model->setSiteLog(
                    [
                        "session_id" => session_id(),
                        "sl_type" => "JOIN",
                        "sl_step" => "SNS",
                        "sl_txt" => json_encode($sns_info, JSON_UNESCAPED_UNICODE)
                    ],
                    [
                        "session_id" => session_id(),
                        "sl_type" => "JOIN",
                        "sl_step" => "SNS",
                        "sl_status" => "Y"
                    ]
                );
                // 회원 없음 응답 + 가입용 키/이름/이메일 전달
                json_return("90", "회원정보를 찾을수 없습니다.", [
                    "join_key"  => $google_sub,
                    "join_type" => "GOOGLE",
                    "name"      => !empty($name) ? $name : "",
                    "email"     => !empty($email) ? $email : ""
                ]);
                exit;
            }
        }

        // 5) 로그인 성공: 세션에 사용자 정보 저장
        $addr_info = $this->member_model->getAddress(["ad_type" => "MEMBER", "mm_idx" => $mem_info["mm_idx"]]);
        $this->user->setUser([
            "mm_idx" => $mem_info["mm_idx"],
            "mm_id" => $mem_info["mm_id"],
            "mm_point" => $mem_info["mm_point"],
            "mm_name" => get_member_display_name($mem_info),
            "mm_type" => $mem_info["mm_type"],
            "mm_join_type" => $mem_info["mm_join_type"],
            "mm_img" => $mem_info["mm_thumb"],
            "ad_addr" => $addr_info["ad_addr"],
            "ad_gps_x" => $addr_info["ad_gps_x"],
            "ad_gps_y" => $addr_info["ad_gps_y"],
            "mm_sex" => $mem_info["mm_sex"],
        ]);

        // 6) 최근 로그인 시각 갱신
        $this->member_model->updatemember(["last_login_dt" => get_today()], ["mm_id" => $mem_info["mm_id"]]);

        // 6-1) 최근 로그인 SNS 추적 저장 (세션 + 쿠키)
        save_last_login_type("GOOGLE");

        // 7) 헤더의 uuid로 디바이스 연결(푸시/디바이스 관리용)
        $headers = apache_request_headers();
        if (isset($headers["uuid"])) {
            $mem_device = $this->member_model->getMemberDevice(["uuid" => $headers["uuid"]]);
            if ($mem_device != null) {
                $this->member_model->setMemberDevice(
                    ["mm_idx" => $mem_info["mm_idx"]],
                    ["uuid" => $headers["uuid"]]
                );
            }
        }

        // 8) 앱/모바일 UA이면서 헤더 uuid가 없으면 쿠키 uuid로 디바이스 연결
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
        $is_ios = preg_match('/nowjobswift|CFNetwork|Darwin/i', $user_agent) || preg_match('/\b(iPhone|iPad|iPod)\b/i', $user_agent);
        $is_android = preg_match('/NowJobApp_Android|Android/i', $user_agent);

        if (($is_ios || $is_android) && (!isset($headers["uuid"]) || empty($headers["uuid"]))) {
            $uuid_cookie = isset($_COOKIE['uuid']) ? $_COOKIE['uuid'] : '';
            $os_type_for_query = $is_ios ? 'ios' : 'android';
            // 토큰이 있는 디바이스를 우선 연결 (푸시를 위해)
            $sql = "SELECT * FROM st_member_device 
                    WHERE token IS NOT NULL 
                    AND token != '' 
                    AND os_type = ?
                    ORDER BY reg_dt DESC 
                    LIMIT 1";
            $query = $this->db->query($sql, [$os_type_for_query]);
            $token_device = $query->row_array();

            $target_uuid = null;

            if ($token_device && !empty($token_device["token"])) {
                // 토큰 보유 디바이스 우선 연결
                $target_uuid = $token_device["uuid"];
            } else if ($uuid_cookie != "") {
                // 토큰 디바이스가 없으면 쿠키의 uuid 사용
                $cookie_device = $this->member_model->getMemberDevice(["uuid" => $uuid_cookie]);
                if ($cookie_device != null) {
                    $target_uuid = $uuid_cookie;
                } else {
                    // 쿠키 uuid로 디바이스가 없으면 생성
                    $new_device_data = [
                        "uuid" => $uuid_cookie,
                        "mm_idx" => $mem_info["mm_idx"],
                        "os_type" => $os_type_for_query,
                        "push_yn" => "N",
                        "reg_dt" => date('Y-m-d H:i:s'),
                        "up_dt" => date('Y-m-d H:i:s')
                    ];
                    $insert_result = $this->member_model->insertMemberDevice($new_device_data);
                    if ($insert_result) {
                        $target_uuid = $uuid_cookie;
                    }
                }
            }

            if ($target_uuid != null) {
                // 동일 사용자에 연결된 다른 디바이스는 해제 (중복 방지)
                $sql = "UPDATE st_member_device 
                        SET mm_idx = 0, up_dt = NOW() 
                        WHERE mm_idx = ? AND uuid != ?";
                $this->db->query($sql, [$mem_info["mm_idx"], $target_uuid]);

                // 선택된 디바이스만 연결
                $this->member_model->setMemberDevice(
                    ["mm_idx" => $mem_info["mm_idx"]],
                    ["uuid" => $target_uuid]
                );
            }
        }

        // 9) 토큰 보유 디바이스의 푸시 알림 활성화
        $sql = "UPDATE st_member_device 
                SET push_yn = 'Y', up_dt = NOW() 
                WHERE mm_idx = ? AND token IS NOT NULL AND token != ''";
        $this->db->query($sql, [$mem_info["mm_idx"]]);

        // 10) 몽고 DB에 사용자 정보/토큰 동기화
        $mem_device = $this->member_model->getMemberDevice(["mm_idx" => $mem_info["mm_idx"]]);
        // 채팅 저장소 제거(2026-11-23): Mongo 회원 사본 등록 없음

        // 11) 로그인 완료 응답
        json_return("00", "로그인 완료");
    }

    /**
     * 위챗 임시 code → access_token + openid 교환
     * @param string $code      위챗 임시 인증 코드
     * @param string $app_id    위챗 AppID
     * @param string $app_secret  위챗 AppSecret
     * @return array|false  성공 시 access_token·openid·unionid 포함 배열, 실패 시 false
     */
    private function verify_wechat_code($code, $app_id, $app_secret)
    {
        $url = "https://api.weixin.qq.com/sns/oauth2/access_token"
             . "?appid=" . $app_id
             . "&secret=" . $app_secret
             . "&code=" . $code
             . "&grant_type=authorization_code";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        curl_close($ch);

        if (!$response) {
            return false;
        }
        $data = json_decode($response, true);
        if (!is_array($data) || isset($data["errcode"])) {
            return false;
        }
        return $data;
    }

    /**
     * 위챗 사용자 정보 조회 (openid, sex, unionid)
     * @param string $access_token  위챗 access_token
     * @param string $openid        위챗 openid
     * @return array|false  성공 시 응답 배열, 실패 시 false
     */
    private function get_wechat_user_info($access_token, $openid)
    {
        $url = "https://api.weixin.qq.com/sns/userinfo"
             . "?access_token=" . $access_token
             . "&openid=" . $openid
             . "&lang=zh_CN";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        curl_close($ch);

        if (!$response) {
            return false;
        }
        $data = json_decode($response, true);
        if (!is_array($data) || isset($data["errcode"])) {
            return false;
        }
        return $data;
    }

    /**
     * 카카오 로그인 처리 (AJAX)
     * POST 파라미터: access_token (클라이언트에서 Kakao SDK로 취득한 토큰)
     */
    function kakao_login()
    {
        $access_token = input_post("access_token", "");

        if ($access_token == "") {
            json_return("99", "정상적인 접근이 아닙니다.");
            exit;
        }

        // KakaoLogin 라이브러리로 사용자 정보 조회
        $this->load->library('KakaoLogin');
        $kakao_setting = getSettingInfo(["st_group" => "카카오"]);
        $kakao_client_id = isset($kakao_setting["REST_API_KEY"]) ? $kakao_setting["REST_API_KEY"] : "";

        if (empty($kakao_client_id)) {
            json_return("99", "카카오 로그인 설정이 없습니다.");
            exit;
        }

        $kakaoLogin = new KakaoLogin($kakao_client_id);
        $result = $kakaoLogin->getUserInfo($access_token);

        if ($result["code"] != 200) {
            json_return("99", "카카오 로그인에 실패했습니다.");
            exit;
        }

        $kakao_user = $result["data"];
        if (empty($kakao_user["id"])) {
            json_return("99", "카카오 로그인에 실패했습니다.");
            exit;
        }

        $kakao_id = $kakao_user["id"];
        $kakao_account = isset($kakao_user["kakao_account"]) ? $kakao_user["kakao_account"] : [];
        $email = isset($kakao_account["email"]) ? $kakao_account["email"] : "";
        $name = isset($kakao_account["name"]) ? $kakao_account["name"] : "";
        $gender = isset($kakao_account["gender"]) ? ($kakao_account["gender"] == "male" ? "남" : ($kakao_account["gender"] == "female" ? "여" : "")) : "";
        $phonenum = isset($kakao_account["phone_number"]) ? $kakao_account["phone_number"] : "";

        // 전화번호 정규화: 모든 비숫자 제거 (check_sns_phone과 동일한 방식)
        if ($phonenum != "") {
            $phonenum = preg_replace('/[^0-9]/', '', $phonenum);
        }

        // 1) 카카오 가입 회원인지 조회 (정상 회원만)
        $mem_info = $this->member_model->getMember([
            "mm_join_type" => "KAKAO",
            "mm_join_key" => $kakao_id,
            "mm_status" => "Y"
        ]);

        // 2) 카카오 회원이 없으면 이메일로 기존 회원 조회는 하지 않음
        // 이유: 이메일만으로 기존 회원을 판단하면 다른 SNS로 가입된 회원이 로그인되는 문제 발생
        // 대신 신규 가입 플로우로 보내서 휴대폰 입력 단계에서 중복 감지하도록 통일

        // 3) 회원이 없으면 탈퇴 회원 확인 또는 휴대폰 중복 체크
        if ($mem_info == null) {
            // 15일 이내 탈퇴 회원(N/H)이면 차단, 아니면 신규 회원과 동일하게 가입 흐름
            $withdrawn = $this->member_model->findRecentWithdrawn(["join_type" => "KAKAO", "join_key" => $kakao_id]);
            if ($withdrawn != null) {
                json_return("91", withdrawn_message($withdrawn));
                exit;
            }

            if ($mem_info == null) {
                // 휴대폰번호 중복 체크
                if (!empty($phonenum)) {
                    $duplicate_check = $this->checkDuplicatePhoneForSnsLogin($phonenum);
                    if (!empty($duplicate_check["is_withdrawn"])) {
                        // 15일 이내 탈퇴한 번호 → 탈퇴 안내
                        json_return("91", $duplicate_check["message"]);
                        exit;
                    }
                    if ($duplicate_check["is_duplicate"]) {
                        // 중복 회원이 있으면 code 91로 반환
                        json_return("91", $duplicate_check["message"], [
                            "join_type" => $duplicate_check["join_type"],
                            "mm_phone" => isset($duplicate_check["mm_phone"]) ? $duplicate_check["mm_phone"] : ""
                        ]);
                        exit;
                    }
                }

                // 회원이 없을 때 SNS 정보 임시 저장 (회원가입으로 진행될 수 있도록)
                $sns_info = [
                    "join_type" => "KAKAO",
                    "join_key" => $kakao_id,
                    "username" => !empty($name) ? $name : "kakao_" . $kakao_id,
                    "email" => !empty($email) ? $email : "",
                    "gender" => $gender,
                    "phonenum" => $phonenum
                ];

                $this->site_model->deleteSiteLog(["session_id" => session_id(), "sl_status" => "Y"]);
                $this->site_model->setSiteLog(
                    [
                        "session_id" => session_id(),
                        "sl_type" => "JOIN",
                        "sl_step" => "SNS",
                        "sl_txt" => json_encode($sns_info, JSON_UNESCAPED_UNICODE)
                    ],
                    [
                        "session_id" => session_id(),
                        "sl_type" => "JOIN",
                        "sl_step" => "SNS",
                        "sl_status" => "Y"
                    ]
                );

                // 신규 회원 → 회원가입 유도
                json_return("90", "회원정보를 찾을 수 없습니다.", [
                    "join_key" => $kakao_id,
                    "join_type" => "KAKAO",
                    "name" => !empty($name) ? $name : "",
                    "email" => !empty($email) ? $email : ""
                ]);
                exit;
            }
        }

        // 4) 로그인 성공: 세션에 사용자 정보 저장
        $addr_info = $this->member_model->getAddress(["ad_type" => "MEMBER", "mm_idx" => $mem_info["mm_idx"]]);
        $this->user->setUser([
            "mm_idx" => $mem_info["mm_idx"],
            "mm_id" => $mem_info["mm_id"],
            "mm_point" => $mem_info["mm_point"],
            "mm_name" => get_member_display_name($mem_info),
            "mm_type" => $mem_info["mm_type"],
            "mm_join_type" => $mem_info["mm_join_type"],
            "mm_img" => $mem_info["mm_thumb"],
            "ad_addr" => $addr_info["ad_addr"],
            "ad_gps_x" => $addr_info["ad_gps_x"],
            "ad_gps_y" => $addr_info["ad_gps_y"],
            "mm_sex" => $mem_info["mm_sex"],
        ]);

        // 5) 최근 로그인 시각 갱신
        $this->member_model->updatemember(["last_login_dt" => get_today()], ["mm_id" => $mem_info["mm_id"]]);

        // 5-1) 최근 로그인 SNS 추적 저장 (세션 + 쿠키)
        save_last_login_type("KAKAO");

        // 6) 헤더의 uuid로 디바이스 연결
        $headers = apache_request_headers();
        if (isset($headers["uuid"])) {
            $mem_device = $this->member_model->getMemberDevice(["uuid" => $headers["uuid"]]);
            if ($mem_device != null) {
                $this->member_model->setMemberDevice(
                    ["mm_idx" => $mem_info["mm_idx"]],
                    ["uuid" => $headers["uuid"]]
                );
            }
        }

        // 7) 몽고 회원정보 DB 업데이트
        $mem_device = $this->member_model->getMemberDevice(["mm_idx" => $mem_info["mm_idx"]]);
        // 채팅 저장소 제거(2026-11-23): Mongo 회원 사본 등록 없음

        json_return("00", "로그인 완료");
    }

    /**
     * 위챗 로그인 처리
     * POST 파라미터: code (위챗 임시 인증 코드)
     * 사용 데이터: openid, sex, unionid
     */
    function wechat_login()
    {
        $code = input_post("code", "");

        if ($code == "") {
            json_return("99", "정상적인 접근이 아닙니다.");
            exit;
        }

        // st_setting 테이블에서 위챗 AppID, AppSecret 조회
        $wechat_setting = getSettingInfo(["st_group" => "위챗"]);
        $app_id     = (isset($wechat_setting["APP_ID"]) && $wechat_setting["APP_ID"] != "")
                        ? $wechat_setting["APP_ID"] : "";
        $app_secret = (isset($wechat_setting["APP_SECRET"]) && $wechat_setting["APP_SECRET"] != "")
                        ? $wechat_setting["APP_SECRET"] : "";

        if ($app_id == "" || $app_secret == "") {
            json_return("99", "위챗 로그인 설정이 없습니다. 관리자에게 문의해주세요.");
            exit;
        }

        // 1) code → access_token + openid 교환
        $token_data = $this->verify_wechat_code($code, $app_id, $app_secret);
        if (!$token_data) {
            json_return("99", "위챗 인증에 실패했습니다.");
            exit;
        }

        $access_token = $token_data["access_token"];
        $openid       = $token_data["openid"];

        // 2) 위챗 사용자 정보 조회 (openid, sex, unionid 사용)
        $user_info = $this->get_wechat_user_info($access_token, $openid);
        $sex_code  = ($user_info && isset($user_info["sex"])) ? intval($user_info["sex"]) : 0;
        $unionid   = ($user_info && isset($user_info["unionid"])) ? $user_info["unionid"] : "";

        // 위챗 sex: 1=남, 2=여, 0=미지정 → 내부 표준: MALE/FEMALE/""
        if ($sex_code == 1) {
            $gender = "MALE";
        } elseif ($sex_code == 2) {
            $gender = "FEMALE";
        } else {
            $gender = "";
        }

        // 3) 위챗 가입 회원인지 조회 (정상 회원만) - unionid 우선, openid 폴백
        // 우선순위: unionid 먼저 시도 → 없으면 openid로 시도 (기존 회원 호환성)
        $mm_join_key_for_query = ($unionid != "") ? $unionid : $openid;

        $mem_info = $this->member_model->getMember([
            "mm_join_type" => "WECHAT",
            "mm_join_key"  => $mm_join_key_for_query,
            "mm_status"    => "Y"
        ]);

        // unionid로 못 찾고 openid가 다르다면, openid로 재시도 (기존 openid 회원 호환)
        if ($mem_info == null && $unionid != "" && $unionid != $openid) {
            $mem_info = $this->member_model->getMember([
                "mm_join_type" => "WECHAT",
                "mm_join_key"  => $openid,
                "mm_status"    => "Y"
            ]);
        }

        if ($mem_info == null) {
            // 4) 15일 이내 탈퇴 회원(N/H)이면 차단 (unionid·openid 둘 다 확인), 아니면 신규 회원과 동일하게 가입 흐름
            $withdrawn = $this->member_model->findRecentWithdrawn(["join_type" => "WECHAT", "join_key" => [$unionid, $openid]]);
            if ($withdrawn != null) {
                json_return("91", withdrawn_message($withdrawn));
                exit;
            }

            if ($mem_info == null) {
                // 5) 회원이 없으면 SNS 정보 임시 저장 (회원가입으로 이어질 수 있도록)
                $sns_info = [
                    "join_type" => "WECHAT",
                    "join_key"  => $unionid,
                    "gender"    => $gender,
                    "unionid"   => $unionid,
                ];

                $this->site_model->deleteSiteLog(["session_id" => session_id(), "sl_status" => "Y"]);
                $this->site_model->setSiteLog(
                    [
                        "session_id" => session_id(),
                        "sl_type"    => "JOIN",
                        "sl_step"    => "SNS",
                        "sl_txt"     => json_encode($sns_info, JSON_UNESCAPED_UNICODE)
                    ],
                    [
                        "session_id" => session_id(),
                        "sl_type"    => "JOIN",
                        "sl_step"    => "SNS",
                        "sl_status"  => "Y"
                    ]
                );
                // 신규 회원 응답: 전화번호 인증 후 회원가입 진행
                json_return("90", "회원정보를 찾을수 없습니다.", [
                    "join_key"  => $unionid,
                    "join_type" => "WECHAT",
                ]);
                exit;
            }
        }

        // 6-1) openid로 조회된 기존 회원이면, unionid로 자동 마이그레이션
        // (PC에서 openid로 저장된 회원이 앱에서 접속할 때 자동 통합)
        if ($unionid != "" && $mem_info["mm_join_key"] != $unionid) {
            $this->member_model->updatemember(
                ["mm_join_key" => $unionid],
                ["mm_idx" => $mem_info["mm_idx"]]
            );
            // 조회 결과 객체도 업데이트
            $mem_info["mm_join_key"] = $unionid;
        }

        // 7) 로그인 성공: 세션에 사용자 정보 저장
        $addr_info = $this->member_model->getAddress(["ad_type" => "MEMBER", "mm_idx" => $mem_info["mm_idx"]]);
        $this->user->setUser([
            "mm_idx"       => $mem_info["mm_idx"],
            "mm_id"        => $mem_info["mm_id"],
            "mm_point"     => $mem_info["mm_point"],
            "mm_name"      => get_member_display_name($mem_info),
            "mm_type"      => $mem_info["mm_type"],
            "mm_join_type" => $mem_info["mm_join_type"],
            "mm_img"       => $mem_info["mm_thumb"],
            "ad_addr"      => $addr_info["ad_addr"],
            "ad_gps_x"     => $addr_info["ad_gps_x"],
            "ad_gps_y"     => $addr_info["ad_gps_y"],
            "mm_sex"       => $mem_info["mm_sex"],
        ]);

        // 8) 최근 로그인 시각 갱신
        $this->member_model->updatemember(["last_login_dt" => get_today()], ["mm_id" => $mem_info["mm_id"]]);

        // 8-1) 최근 로그인 방식 저장 (위챗)
        save_last_login_type("WECHAT");

        // 9) 헤더의 uuid로 디바이스 연결 (푸시/디바이스 관리용)
        $headers = apache_request_headers();
        if (isset($headers["uuid"])) {
            $mem_device = $this->member_model->getMemberDevice(["uuid" => $headers["uuid"]]);
            if ($mem_device != null) {
                $this->member_model->setMemberDevice(
                    ["mm_idx" => $mem_info["mm_idx"]],
                    ["uuid"   => $headers["uuid"]]
                );
            }
        }

        // 10) 앱/모바일 UA이면서 헤더 uuid가 없으면 쿠키 uuid로 디바이스 연결
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
        $is_ios     = preg_match('/nowjobswift|CFNetwork|Darwin/i', $user_agent) || preg_match('/\b(iPhone|iPad|iPod)\b/i', $user_agent);
        $is_android = preg_match('/NowJobApp_Android|Android/i', $user_agent);

        if (($is_ios || $is_android) && (!isset($headers["uuid"]) || empty($headers["uuid"]))) {
            $uuid_cookie       = isset($_COOKIE['uuid']) ? $_COOKIE['uuid'] : '';
            $os_type_for_query = $is_ios ? 'ios' : 'android';

            // 토큰이 있는 디바이스를 우선 연결 (푸시를 위해)
            $sql = "SELECT * FROM st_member_device
                    WHERE token IS NOT NULL
                    AND token != ''
                    AND os_type = ?
                    ORDER BY reg_dt DESC
                    LIMIT 1";
            $query        = $this->db->query($sql, [$os_type_for_query]);
            $token_device = $query->row_array();

            $target_uuid = null;

            if ($token_device && !empty($token_device["token"])) {
                // 토큰 보유 디바이스 우선 연결
                $target_uuid = $token_device["uuid"];
            } else if ($uuid_cookie != "") {
                // 토큰 디바이스가 없으면 쿠키의 uuid 사용
                $cookie_device = $this->member_model->getMemberDevice(["uuid" => $uuid_cookie]);
                if ($cookie_device != null) {
                    $target_uuid = $uuid_cookie;
                } else {
                    // 쿠키 uuid로 디바이스가 없으면 생성
                    $new_device_data = [
                        "uuid"    => $uuid_cookie,
                        "mm_idx"  => $mem_info["mm_idx"],
                        "os_type" => $os_type_for_query,
                        "push_yn" => "N",
                        "reg_dt"  => date('Y-m-d H:i:s'),
                        "up_dt"   => date('Y-m-d H:i:s')
                    ];
                    $insert_result = $this->member_model->insertMemberDevice($new_device_data);
                    if ($insert_result) {
                        $target_uuid = $uuid_cookie;
                    }
                }
            }

            if ($target_uuid != null) {
                // 동일 사용자에 연결된 다른 디바이스는 해제 (중복 방지)
                $sql = "UPDATE st_member_device
                        SET mm_idx = 0, up_dt = NOW()
                        WHERE mm_idx = ? AND uuid != ?";
                $this->db->query($sql, [$mem_info["mm_idx"], $target_uuid]);

                // 선택된 디바이스만 연결
                $this->member_model->setMemberDevice(
                    ["mm_idx" => $mem_info["mm_idx"]],
                    ["uuid"   => $target_uuid]
                );
            }
        }

        // 11) 토큰 보유 디바이스의 푸시 알림 활성화
        $sql = "UPDATE st_member_device
                SET push_yn = 'Y', up_dt = NOW()
                WHERE mm_idx = ? AND token IS NOT NULL AND token != ''";
        $this->db->query($sql, [$mem_info["mm_idx"]]);

        // 12) 몽고 DB에 사용자 정보/토큰 동기화
        $mem_device = $this->member_model->getMemberDevice(["mm_idx" => $mem_info["mm_idx"]]);
        // 채팅 저장소 제거(2026-11-23): Mongo 회원 사본 등록 없음

        // 13) 로그인 완료 응답
        json_return("00", "로그인 완료");
    }

    # 자동 로그인 (관리자 페이지에서 발급한 1회성 토큰으로만 로그인, 비밀번호 사용 안 함)
    function auto_login()
    {
        // 토큰은 관리자 세션에서 발급되며 60초만 유효. mm_id만 알아서는 로그인할 수 없다
        $mm_idx = verify_auto_login_token(input_get("token", ""));
        if ($mm_idx === false) {
            echo "<script>alert('유효하지 않거나 만료된 로그인 요청입니다.');self.close();</script>";
            exit;
        }

        $mem_info = $this->member_model->getMember(["mm_idx" => $mm_idx]);

        if (!$mem_info || $mem_info["mm_status"] != "Y") {
            echo "<script>alert('로그인 가능한 회원이 아닙니다.');self.close();</script>";
            exit;
        }
        $mm_id = $mem_info["mm_id"];

        $addr_info = $this->member_model->getAddress(["ad_type" => "MEMBER", "mm_idx" => $mem_info["mm_idx"]]);
        $this->user->setUser([
            "mm_idx" => $mem_info["mm_idx"],
            "mm_id" => $mem_info["mm_id"],
            "mm_point" => $mem_info["mm_point"],
            "mm_name" => get_member_display_name($mem_info),
            "mm_type" => $mem_info["mm_type"],
            "mm_join_type" => $mem_info["mm_join_type"],
            "mm_img" => $mem_info["mm_thumb"],
            "ad_addr" => $addr_info["ad_addr"],
            "ad_gps_x" => $addr_info["ad_gps_x"],
            "ad_gps_y" => $addr_info["ad_gps_y"],
            "mm_sex" => $mem_info["mm_sex"],
        ]);

        # 관리자 자동 로그인 세션에서는 추천인재 정보 제공 동의 팝업(agree_ad_popup)을 띄우지 않는다
        # (팝업 파셜은 세션 키 AGREE_AD_ASKED 값이 현재 mm_idx와 같으면 숨김)
        $this->common->setSession("AGREE_AD_ASKED", (string)$mem_info["mm_idx"]);

        # 접속 처리
        $this->member_model->updatemember(["last_login_dt" => get_today()], ["mm_id" => $mm_id]);

        # 최근 로그인 방식 저장 (세션 + 쿠키, 실제 가입 방식 기준)
        save_last_login_type(strtoupper($mem_info["mm_join_type"]));

        # 헤더 정보 업데이트 : 매칭안되어 있으면 업데이트 처리한다.
        $headers = apache_request_headers();
        if (isset($headers["uuid"])) {
            $mem_device = $this->member_model->getMemberDevice(["uuid" => $headers["uuid"], "mm_idx" => 0]);
            # 빈값이 아니라면
            if ($mem_device != null) {
                $this->member_model->setMemberDevice(["mm_idx" => $mem_info["mm_idx"]], ["uuid" => $headers["uuid"]]);
            }
        }

        # 로그인 성공 시 해당 사용자의 모든 디바이스 중 토큰이 있는 경우 push_yn을 'Y'로 활성화
        $sql = "UPDATE st_member_device
                SET push_yn = 'Y', up_dt = NOW()
                WHERE mm_idx = ? AND token IS NOT NULL AND token != ''";
        $this->db->query($sql, [$mem_info["mm_idx"]]);

        # 몽고 회원정보 DB업데이트
        $mem_device = $this->member_model->getMemberDevice(["mm_idx" => $mem_info["mm_idx"]]);
        // 채팅 저장소 제거(2026-11-23): Mongo 회원 사본 등록 없음

        echo "<script>location.href='/';</script>";
    }

    # 휴대폰번호 확인
    function check_phone()
    {
        $phone = input_post("mm_phone");
        // 활성 회원만 조회 (탈퇴 회원은 15일간 전화번호를 보관하므로 제외)
        $mem_info = $this->member_model->getMember(["mm_phone" => $phone, "mm_status" => "Y"]);

        if ($mem_info == null) {
            json_return("90", "조회 안됨");
        } else {
            json_return("00", "조회 성공", ["email" => $mem_info["mm_id"]]);
        }
    }

    # 휴대폰번호 확인
    function check_pwd()
    {
        $phone = input_post("mm_phone");
        //$email = input_post("mm_email");

        // 전화번호 정규화 (하이픈, 공백, 점 제거)
        $normalized_phone = preg_replace('/[^0-9]/', '', $phone);

        // 먼저 mm_id로 조회 시도 (일반 회원)
        $mem_info = $this->member_model->getMember(["mm_id" => $phone, "mm_status" => "Y"]);

        // mm_id로 조회되지 않으면 mm_phone으로 조회 시도 (간편가입 회원)
        if ($mem_info == null) {
            // SQL로 전화번호 조회 (하이픈 제거 후 비교)
            $query = "SELECT * FROM st_member 
                      WHERE REPLACE(REPLACE(REPLACE(mm_phone, '-', ''), ' ', ''), '.', '') = '" . $this->db->escape_str($normalized_phone) . "' 
                      AND mm_status = 'Y' 
                      LIMIT 1";
            $result = $this->db->query($query);
            $mem_info = $result->row_array();
        }

        if ($mem_info == null) {
            json_return("91", "조회 안됨");
        } else {
            // 간편가입 회원인지 확인 (NAVER, KAKAO)
            $join_type = isset($mem_info["mm_join_type"]) ? strtoupper($mem_info["mm_join_type"]) : "";
            if ($join_type == "NAVER" || $join_type == "KAKAO") {
                json_return("93", "간편가입 회원");
            } else {
                // 전화번호 일치 확인
                $mem_phone_normalized = preg_replace('/[^0-9]/', '', $mem_info["mm_phone"]);
                if ($mem_phone_normalized == $normalized_phone) {
                    //발송건수 확인 : 하루 10회이상 발송불가.
                    $count_result = $this->site_model->checkSmsSendCount($phone, "비밀번호인증");

                    if ($count_result["code"] != "00") {
                        json_return("98", "발송횟수 오버");
                    }

                    $authNum = rand(100000, 999999);
                    $result = $this->common->sendSms($phone, "나우잡 인증 번호 발송 [" . $authNum . "]", $authNum);

                    if ($result["code"] == "00") {
                        json_return("00", "조회 성공");
                    } else {
                        json_return("99", "처리 오류" . $result["text"]);
                    }
                } else {
                    json_return("92", "조회 안됨");
                }
            }
        }
    }

    # 휴대폰번호 인증번호 확인
    function check_pwd_auth()
    {
        $phone = input_post("mm_phone");
        $auth = input_post("auth");

        $check = $this->site_model->checkSmsAuth($phone, $auth);

        json_return($check["code"], $check["msg"]);
    }

    # 임시 비밀번호 발송 처리
    function send_temp_pwd()
    {
        $phone = input_post("mm_phone");
        //$email = input_post("mm_email");

        //$mem_info = $this->member_model->getMember(["mm_id"=>$email]);
        $mem_info = $this->member_model->getMember(["mm_id" => $phone]);

        if ($mem_info == null) {
            json_return("91", t("회원정보가 조회되지 않습니다.") . " 다시 진행부탁드립니다.");
        } else {
            $authNum = rand(100000, 999999);
            $authNum = "pwd" . $authNum;
            $result = $this->common->sendSms($phone, "나우잡 임시 비밀번호 발송 [" . $authNum . "]", $authNum);

            if ($result["code"] == "00") {
                $result = $this->member_model->updateMember(["mm_pwd" => $this->common->getSqlPass($authNum)], ["mm_idx" => $mem_info["mm_idx"]]);

                if ($result["code"] == "00") {
                    json_return("00", "처리완료");
                } else {
                    json_return("92", "비밀번호 업데이트시 오류가 발생하였습니다. 관리자에 문의 해주세요.");
                }
            } else {
                json_return("99", "SMS발송시 오류가 발생하였습니다. 관리자에 문의 해주세요.");
            }
        }
    }

    # 구글 회원가입용 전화번호 확인 및 SMS 인증번호 발송
    function check_google_phone()
    {
        $phone = input_post("mm_phone");

        // 전화번호 정규화 (하이픈, 공백, 점 제거)
        $normalized_phone = preg_replace('/[^0-9]/', '', $phone);

        if ($normalized_phone == '') {
            json_return("91", "전화번호를 입력해주세요.");
            return;
        }

        // 인증 전에는 가입·탈퇴 여부를 조회하지 않는다 (번호 소유 증명 없이 가입 경로가 노출되는 것을 막기 위함)
        // 모든 번호에 동일하게 SMS를 발송하고, 중복·탈퇴 판단은 인증 확인 단계(check_google_phone_auth)에서 한다
        $count_result = $this->site_model->checkSmsSendCount($phone, "구글가입인증");

        if ($count_result["code"] != "00") {
            json_return("98", "하루 SMS 발송 횟수를 초과하였습니다. 내일 다시 진행해주세요.");
            return;
        }

        $authNum = rand(100000, 999999);
        $result = $this->common->sendSms($phone, "나우잡 인증 번호 발송 [" . $authNum . "]", $authNum);

        if ($result["code"] == "00") {
            json_return("00", "인증번호를 발송하였습니다.");
        } else {
            json_return("99", "SMS 발송 오류: " . $result["text"]);
        }
    }

    # 구글 회원가입용 전화번호 인증번호 확인
    function check_google_phone_auth()
    {
        $phone = input_post("mm_phone");
        $auth  = input_post("auth");

        $check = $this->site_model->checkSmsAuth($phone, $auth);

        // 문자 인증 성공 → 본인 번호로 확인됨 (이후 중복 팝업에서 인증 없이 자동 로그인 허용)
        if ($check["code"] == "00" && $auth != "") {
            set_verified_phone($phone, "SMS");

            // 본인 확인이 끝난 번호만 가입·탈퇴 여부를 안내한다 (공용 헬퍼로 판단)
            $duplicate_check = checkDuplicatePhoneForSns($phone);
            if (!empty($duplicate_check["is_withdrawn"])) {
                // 15일 이내 탈퇴한 번호 → 탈퇴 안내 (join_type 없음)
                json_return("99", $duplicate_check["message"]);
                return;
            }
            if ($duplicate_check["is_duplicate"]) {
                // 다른 방식으로 이미 가입된 번호 → 중복 계정 팝업용 정보 반환
                json_return("99", $duplicate_check["message"], [
                    "join_type" => $duplicate_check["join_type"],
                    "mm_phone" => isset($duplicate_check["mm_phone"]) ? $duplicate_check["mm_phone"] : ""
                ]);
                return;
            }
        }

        json_return($check["code"], $check["msg"]);
    }

    # 휴대폰 OTP 로그인용 전화번호 확인 및 SMS 인증번호 발송 (가입·탈퇴 여부는 인증 후 check_phone_login_auth에서 판단)
    function check_phone_login()
    {
        $phone = input_post("mm_phone");

        // 전화번호 정규화 (하이픈, 공백, 점 제거)
        $normalized_phone = preg_replace('/[^0-9]/', '', $phone);

        if ($normalized_phone == '') {
            json_return("91", "전화번호를 입력해주세요.");
            return;
        }

        // 심사용 테스트 전화번호(test_phone_numbers): 가입 여부와 무관하게 SMS 인증 생략하고 즉시 로그인/가입 처리
        // 가입된 번호면 기존 회원으로 로그인, 미가입이면 createAndLoginPhoneMember()로 더미 회원 생성
        // 환경 분기 없음 - 운영 배포 시에도 이 분기가 실행되므로 주의
        if (in_array($normalized_phone, $this->test_phone_numbers, true)) {
            $query = "SELECT * FROM st_member
                      WHERE REPLACE(REPLACE(REPLACE(mm_phone, '-', ''), ' ', ''), '.', '') = '" . $this->db->escape_str($normalized_phone) . "'
                      AND mm_status = 'Y'
                      LIMIT 1";
            $result = $this->db->query($query);
            $existing_member = $result->row_array();

            if ($existing_member != null) {
                // 이미 가입된 테스트 번호 → 인증번호 입력 없이 바로 로그인
                $this->loginPhoneMember($existing_member);
                $this->member_model->updatemember(["last_login_dt" => get_today()], ["mm_id" => $existing_member["mm_id"]]);
                json_return("00", "테스트 계정으로 즉시 로그인되었습니다.", ["skip_auth" => true]);
                return;
            }

            // 미가입 테스트 번호 → 즉시 회원가입 + 로그인
            $mem_info = $this->createAndLoginPhoneMember($normalized_phone);
            if ($mem_info != null) {
                json_return("00", "테스트 계정으로 즉시 회원가입되었습니다.", ["skip_auth" => true]);
                return;
            }
            json_return("99", "테스트 계정 처리 중 오류가 발생했습니다.");
            return;
        }

        // 가입·탈퇴 여부는 인증 전에 알려주지 않는다 (번호 소유 확인 후 check_phone_login_auth에서 안내)
        // 따라서 모든 번호에 동일하게 SMS를 발송한다 (발송 횟수 제한은 아래 checkSmsSendCount로 유지)
        $count_result = $this->site_model->checkSmsSendCount($phone, "휴대폰로그인인증");

        if ($count_result["code"] != "00") {
            json_return("98", "하루 SMS 발송 횟수를 초과하였습니다. 내일 다시 진행해주세요.");
            return;
        }

        $authNum = rand(100000, 999999);
        $result = $this->common->sendSms($phone, "나우잡 인증 번호 발송 [" . $authNum . "]", $authNum);

        if ($result["code"] == "00") {
            json_return("00", "인증번호를 발송하였습니다.");
        } else {
            json_return("99", "SMS 발송 오류: " . $result["text"]);
        }
    }

    # 휴대폰번호로 회원 생성 및 로그인 (비밀번호 없음)
    function create_phone_member()
    {
        $phone = input_post("mm_phone");

        // 전화번호 정규화
        $normalized_phone = preg_replace('/[^0-9]/', '', $phone);

        if (empty($normalized_phone) || strlen($normalized_phone) < 10) {
            json_return("91", "전화번호를 정확히 입력해주세요.");
            return;
        }

        // 이미 존재하는지 확인
        $query = "SELECT * FROM st_member
                  WHERE REPLACE(REPLACE(REPLACE(mm_phone, '-', ''), ' ', ''), '.', '') = '" . $this->db->escape_str($normalized_phone) . "'
                  AND mm_status = 'Y'
                  LIMIT 1";
        $result = $this->db->query($query);
        $mem_info = $result->row_array();

        if ($mem_info != null) {
            // 이미 가입된 회원
            json_return("91", "이미 가입된 휴대폰번호입니다.");
            return;
        }

        // 새 회원 생성 (휴대폰번호 기반)
        $mm_id = "phone_" . $normalized_phone . "_" . time(); // 고유 아이디 자동 생성
        $mm_pwd = ""; // 비밀번호 없음 (휴대폰 SMS 인증으로 로그인)

        $insert_data = [
            "mm_id" => $mm_id,
            "mm_pwd" => $mm_pwd,
            "mm_phone" => $normalized_phone,
            "mm_join_type" => "WEB",
            "mm_status" => "Y",
            "last_login_dt" => date("Y-m-d H:i:s"),
        ];

        $this->db->insert("st_member", $insert_data);
        $mm_idx = $this->db->insert_id();

        if (empty($mm_idx)) {
            json_return("99", "회원 생성에 실패했습니다.");
            return;
        }

        // 생성된 회원 정보 조회
        $mem_info = $this->member_model->getMember(["mm_idx" => $mm_idx]);

        if ($mem_info == null) {
            json_return("99", "회원 정보를 찾을 수 없습니다.");
            return;
        }

        // 주소 정보 조회
        $addr_info = $this->member_model->getAddress(["ad_type" => "MEMBER", "mm_idx" => $mem_info["mm_idx"]]);
        if (!is_array($addr_info)) {
            $addr_info = [];
        }

        // 로그인 처리
        $this->user->setUser([
            "mm_idx" => $mem_info["mm_idx"],
            "mm_id" => $mem_info["mm_id"],
            "mm_point" => $mem_info["mm_point"],
            "mm_name" => get_member_display_name($mem_info),
            "mm_type" => $mem_info["mm_type"],
            "mm_join_type" => $mem_info["mm_join_type"],
            "mm_img" => $mem_info["mm_thumb"],
            "ad_addr" => isset($addr_info["ad_addr"]) ? $addr_info["ad_addr"] : "",
            "ad_gps_x" => isset($addr_info["ad_gps_x"]) ? $addr_info["ad_gps_x"] : "",
            "ad_gps_y" => isset($addr_info["ad_gps_y"]) ? $addr_info["ad_gps_y"] : "",
            "mm_sex" => $mem_info["mm_sex"],
        ]);

        // 최근 로그인 방식 저장 (휴대폰 가입 = WEB)
        save_last_login_type("WEB");

        // 세션 명시적 저장 (이후 요청에서 세션 데이터 보장)
        if (function_exists('session_write_close')) {
            session_write_close();
        }

        json_return("00", "회원가입 완료", ["mm_id" => $mem_info["mm_id"]]);
    }

    # 휴대폰 OTP 로그인용 인증번호 확인 및 로그인 처리
    function check_phone_login_auth()
    {
        $phone = input_post("mm_phone");
        $auth  = input_post("auth");

        // 전화번호 정규화
        $normalized_phone = preg_replace('/[^0-9]/', '', $phone);

        // 인증번호 필수 확인
        if (empty($auth)) {
            json_return("99", "인증번호를 입력해주세요.");
            return;
        }

        $check = $this->site_model->checkSmsAuth($phone, $auth);

        if ($check["code"] != "00") {
            json_return($check["code"], $check["msg"]);
            return;
        }

        // 전화번호로 회원 재조회
        $query = "SELECT * FROM st_member
                  WHERE REPLACE(REPLACE(REPLACE(mm_phone, '-', ''), ' ', ''), '.', '') = '" . $this->db->escape_str($normalized_phone) . "'
                  AND mm_status = 'Y'
                  LIMIT 1";
        $result = $this->db->query($query);
        $mem_info = $result->row_array();

        if ($mem_info == null) {
            // 15일 이내 탈퇴한 번호 → 회원가입 안내 대신 탈퇴 안내 (재가입 차단)
            $withdrawn = $this->member_model->findRecentWithdrawn(["phone" => $normalized_phone]);
            if ($withdrawn != null) {
                json_return("91", withdrawn_message($withdrawn));
                return;
            }
            // 미가입 회원 → 회원가입 페이지로 안내
            json_return("90", "회원가입이 필요합니다.", ["phone" => $normalized_phone]);
            return;
        }

        // 주소 정보 조회
        $addr_info = $this->member_model->getAddress(["ad_type" => "MEMBER", "mm_idx" => $mem_info["mm_idx"]]);

        // 로그인 처리 (setUser 배열 형식으로 호출)
        $this->user->setUser([
            "mm_idx" => $mem_info["mm_idx"],
            "mm_id" => $mem_info["mm_id"],
            "mm_point" => $mem_info["mm_point"],
            "mm_name" => get_member_display_name($mem_info),
            "mm_type" => $mem_info["mm_type"],
            "mm_join_type" => $mem_info["mm_join_type"],
            "mm_img" => $mem_info["mm_thumb"],
            "ad_addr" => $addr_info["ad_addr"],
            "ad_gps_x" => $addr_info["ad_gps_x"],
            "ad_gps_y" => $addr_info["ad_gps_y"],
            "mm_sex" => $mem_info["mm_sex"],
        ]);

        // 접속 처리 (last_login_dt 갱신)
        $this->member_model->updatemember(["last_login_dt" => get_today()], ["mm_id" => $mem_info["mm_id"]]);

        // 휴대폰 문자 인증 로그인은 WEB 방식으로 기록
        save_last_login_type("WEB");

        json_return("00", "로그인 완료");
    }

    # SNS 회원가입용 전화번호 확인 및 SMS 인증번호 발송 (위챗/애플 등)
    function check_sns_phone()
    {
        $phone = input_post("mm_phone");

        // 전화번호 정규화 (하이픈, 공백, 점 제거)
        $normalized_phone = preg_replace('/[^0-9]/', '', $phone);

        if ($normalized_phone == '') {
            json_return("91", "전화번호를 입력해주세요.");
            return;
        }

        // 인증 전에는 가입·탈퇴 여부를 조회하지 않는다 (번호 소유 증명 없이 가입 경로가 노출되는 것을 막기 위함)
        // 중복·탈퇴 판단은 인증 확인 단계(check_sns_phone_auth)에서 한다
        $count_result = $this->site_model->checkSmsSendCount($phone, "SNS가입인증");

        if ($count_result["code"] != "00") {
            json_return("98", "하루 SMS 발송 횟수를 초과하였습니다. 내일 다시 진행해주세요.");
            return;
        }

        $authNum = rand(100000, 999999);
        $result = $this->common->sendSms($phone, "나우잡 인증 번호 발송 [" . $authNum . "]", $authNum);

        if ($result["code"] == "00") {
            json_return("00", "인증번호를 발송하였습니다.");
        } else {
            json_return("99", "SMS 발송 오류: " . $result["text"]);
        }
    }

    # SNS 회원가입용 전화번호 인증번호 확인
    function check_sns_phone_auth()
    {
        $phone = input_post("mm_phone");
        $auth  = input_post("auth");

        $check = $this->site_model->checkSmsAuth($phone, $auth);

        // 문자 인증 성공 → 본인 번호로 확인됨 (이후 중복 팝업에서 인증 없이 자동 로그인 허용)
        if ($check["code"] == "00" && $auth != "") {
            set_verified_phone($phone, "SMS");

            // 본인 확인이 끝난 번호만 가입·탈퇴 여부를 안내한다 (공용 헬퍼로 판단)
            $duplicate_check = checkDuplicatePhoneForSns($phone);
            if (!empty($duplicate_check["is_withdrawn"])) {
                // 15일 이내 탈퇴한 번호 → 탈퇴 안내 (join_type 없음)
                json_return("99", $duplicate_check["message"]);
                return;
            }
            if ($duplicate_check["is_duplicate"]) {
                // 다른 방식으로 이미 가입된 번호 → 중복 계정 팝업용 정보 반환
                json_return("99", $duplicate_check["message"], [
                    "join_type" => $duplicate_check["join_type"],
                    "mm_phone" => isset($duplicate_check["mm_phone"]) ? $duplicate_check["mm_phone"] : ""
                ]);
                return;
            }
        }

        json_return($check["code"], $check["msg"]);
    }

    # 가입 인증 문자 발송 처리
    function sendSmsAuth()
    {
        $phone = input_post("hpno");

        // 활성 회원만 중복으로 본다 (탈퇴 회원은 15일간 전화번호를 보관하므로 별도 확인)
        $mem_info = $this->member_model->getMember(["mm_phone" => $phone, "mm_status" => "Y"]);

        if ($mem_info == null) {
            // 15일 이내 탈퇴한 번호 → 재가입 차단
            $withdrawn = $this->member_model->findRecentWithdrawn(["phone" => $phone]);
            if ($withdrawn != null) {
                json_return("99", withdrawn_message($withdrawn), [""]);
                return;
            }
        } else {
            // 가입 경로별 메시지 생성 (조사 로/으로/에서는 한국어 문법이라 번역하지 않음)
            $join_type = isset($mem_info["mm_join_type"]) ? strtoupper($mem_info["mm_join_type"]) : "";
            if ($join_type === "WEB" || $join_type === "PASS") {
                $provider_label = t("핸드폰번호");
                $postposition = "로";
            } elseif ($join_type === "NAVER") {
                $provider_label = t("네이버");
                $postposition = "로";
            } elseif ($join_type === "KAKAO") {
                $provider_label = t("카카오톡");
                $postposition = "으로";
            } elseif ($join_type === "WECHAT") {
                $provider_label = t("위쳇");
                $postposition = "으로";
            }  elseif ($join_type === "GOOGLE") {
                $provider_label = t("구글");
                $postposition = "에서";
            }else {
                $provider_label = "NOWJOB"; // 자체 서비스명(고유명사)이라 번역하지 않음
                $postposition = "에서";
            }

            $alert_msg = $provider_label . $postposition . t(" 가입된 회원 정보 입니다.");

            json_return("99", $alert_msg, [""]);
            return;
        }


        $authNum = rand(100000, 999999);
        $result = $this->common->sendSms($phone, "나우잡 인증문자 발송 [" . $authNum . "]", $authNum);

        if ($result["code"] == "00") {
            json_return("00", "처리완료");
        } else {
            json_return("99", "인증문자 발송에 실패하였습니다.");
        }
    }

    # 가입 인증 문자 확인
    function confSmsAuth()
    {
        $phone = input_post("hpno");
        $confno = input_post("confno");

        $authNum = rand(100000, 999999);
        $result = $this->common->sendSms($phone, "나우잡 인증문자 발송 [" . $authNum . "]", $authNum);

        if ($result["code"] == "00") {
            json_return("00", "처리완료");
        } else {
            json_return("99", "인증문자 발송에 실패하였습니다.");
        }
    }

    # 본인인증 타입 처리
    function join_auth()
    {
        // POST로 전달받은 회원 타입: "MEM" (개인회원) 또는 "COMP" (기업회원)
        $type = input_post("type", "");

        // 세션에 본인인증 타입 저장 (나중에 nice_success()에서 사용)
        // 값: "MEM" (개인회원) 또는 "COMP" (기업회원)
        $this->common->setSession("AUTH_TYPE", $type);

        if ($type == "MEM") {
            # 로그 남기기
            $this->site_model->setSiteLog(
                [
                    // 현재 세션 ID (세션별 로그 추적용)
                    "session_id" => session_id(),
                    // 로그 타입: "JOIN" (회원가입 관련 로그)
                    "sl_type" => "JOIN",
                    // 로그 단계: "개인_인증진행" (개인회원 본인인증 진행 중)
                    "sl_step" => "개인_인증진행",
                    // 로그 텍스트: JSON 형식의 추가 데이터 (현재 $return 변수가 정의되지 않아 빈 값 저장됨 - 버그 가능성)
                    "sl_txt" => json_encode($return, JSON_UNESCAPED_UNICODE)
                ]
            );
        } else {
            # 로그 남기기
            $this->site_model->setSiteLog(
                [
                    // 현재 세션 ID (세션별 로그 추적용)
                    "session_id" => session_id(),
                    // 로그 타입: "JOIN" (회원가입 관련 로그)
                    "sl_type" => "JOIN",
                    // 로그 단계: "기업_인증진행" (기업회원 본인인증 진행 중)
                    "sl_step" => "기업_인증진행",
                    // 로그 텍스트: JSON 형식의 추가 데이터 (현재 $return 변수가 정의되지 않아 빈 값 저장됨 - 버그 가능성)
                    "sl_txt" => json_encode($return, JSON_UNESCAPED_UNICODE)
                ]
            );
        }

        // 세션에 기업회원 본인인증 요청 시간 저장 (5분 이내 인증 완료 체크용)
        // 값: "Y-m-d H:i:s" 형식의 현재 시간 (예: "2025-01-20 14:30:00")
        $this->common->setSession("COM_MAN_REQ", date("Y-m-d H:i:s"));

        // 세션에 본인인증 요청 경로 저장 (회원가입 플로우인지 구분용) 어떤 상황에서 인증을 하는지
        // 값: "JOIN" (회원가입 경로임을 표시)
        $this->common->setSession("PASS_REQ_PATH", "JOIN");

        json_return("00", "처리완료");
    }

    function com_man_update()
    {
        $this->common->setSession("COM_MAN_REQ", date("Y-m-d H:i:s"));
        json_return("00", "처리완료");
    }

    function com_man_retire()
    {
        // 로그인 검사 없음 → 비로그인 상태로도 탈퇴 플래그를 세울 수 있었음 (nice_success에서 본인 확인도 안 했으므로 문제가 더 커짐)
        if ($this->user->isLogin() == false) {
            json_return("10", "로그인후 이용해주세요.");
            exit;
        }

        // DI가 없는 SNS 가입 회원은 PASS 본인인증으로 본인 여부를 확인할 수 없음 → 일반 탈퇴로 안내
        $mem_info = $this->member_model->getMember(["mm_idx" => $this->user->getUserIdx()]);
        if ($mem_info == null || empty($mem_info["mm_di"])) {
            json_return("90", "본인인증 정보가 없는 계정입니다. 마이페이지의 회원탈퇴를 이용해주세요.");
            exit;
        }

        $this->common->setSession("COM_MAN_RETIRE", date("Y-m-d H:i:s"));
        json_return("00", "처리완료");
    }

    # 본인인증 성공
    function nice_success()
    {

        //echo "<script>alert('nice_success');</script>"; //test

        $headers = apache_request_headers();
        $os_type = get_app_os_type(); // 밑줄 헤더 대신 공통 함수로 판별
        if ($os_type === '') {
            $ua = $_SERVER['HTTP_USER_AGENT'] ? $_SERVER['HTTP_USER_AGENT'] : '';
            $isIOS = preg_match('/\b(iPhone|iPad|iPod)\b/i', $ua) || (stripos($ua, 'Macintosh') !== false && stripos($ua, 'Mobile') !== false);
            $isAndroid = preg_match('/NowJobApp_Android|Android/i', $ua);

            if ($isIOS) {
                $os_type = 'ios';
            } else if ($isAndroid) {
                $os_type = 'android';
            }
        }

        //echo "<script>alert('".$os_type."');</script>";//test

        $return = $this->member_model->getNiceReturnData("success");

        $return["name"] = urldecode($return["name"]);

        if ($return["code"] != "00") {
            # 로그 남기기
            $this->site_model->setSiteLog(
                [
                    "session_id" => session_id(),
                    "sl_type" => "JOIN",
                    "sl_step" => "본인인증_오류",
                    "sl_txt" => json_encode($return, JSON_UNESCAPED_UNICODE)
                ]
            );

            if ($os_type == "ios") {
                echo "<script>alert('인증 오류가 발생했습니다.다시 진행해주세요.');location.href='" . "/member/login" . "';</script>";
            } else if ($os_type == "android") {
                // 2025-01-17: 안드로이드 앱 전용 처리 - opener 없이 직접 이동 (WebView 보안 정책 문제 해결)
                echo "<script>alert('인증 오류가 발생했습니다.다시 진행해주세요.');location.href='" . "/member/login" . "';</script>";
            } else {
                echo "<script>alert('인증 오류가 발생했습니다.다시 진행해주세요.');opener.location.href='" . "/member/login" . "';self.close();</script>";
            }
            exit;
        }

        // 탈퇴 회원 차단: PASS 인증 대상(DI)이 WITHDRAW_BLOCK_DAYS일 이내 탈퇴(N/H) 회원이면 본인확인·탈퇴·가입 흐름 모두 여기서 중단
        $pass_dupinfo = isset($return["dupinfo"]) ? trim($return["dupinfo"]) : "";
        $pass_withdrawn = ($pass_dupinfo != "") ? $this->member_model->findRecentWithdrawn(["di" => $pass_dupinfo]) : null;
        if ($pass_withdrawn != null) {
            // 안내 문구에 줄바꿈이 있으므로 json_encode로 JS 문자열 리터럴을 만들어 구문 오류(흰 화면) 방지
            $withdrawn_js_msg = json_encode(withdrawn_message($pass_withdrawn), JSON_UNESCAPED_UNICODE);
            $withdrawn_login_url = "/member/login?alert_msg=" . urlencode(withdrawn_message($pass_withdrawn));
            if ($os_type == "ios" || $os_type == "android") {
                echo "<script>alert(" . $withdrawn_js_msg . ");location.href='/member/login';</script>";
            } else {
                echo "<script>if(window.opener){opener.location.href='" . $withdrawn_login_url . "';self.close();}else{location.href='" . $withdrawn_login_url . "';}</script>";
            }
            exit;
        }

        // SNS 회원가입인지 확인 (SNS 회원가입의 경우 탈퇴 신청 체크 건너뛰기)
        $check_sns = $this->site_model->getSiteLog(
            ["session_id" => session_id(), "sl_type" => "JOIN", "sl_step" => "SNS", "sl_status" => "Y"]
        );
        $is_sns_join = ($check_sns != null);

        // 회원가입 플로우인지 확인 (회원가입의 경우 탈퇴 신청 체크 건너뛰기)
        $PASS_REQ_PATH = $this->common->getSession("PASS_REQ_PATH");
        $is_join_flow = ($PASS_REQ_PATH == "JOIN");

        $COM_MAN_RETIRE = $this->common->getSession("COM_MAN_RETIRE");
        // 회원가입 플로우가 아니고 SNS 회원가입이 아닐 때만 탈퇴 신청 체크
        if ($COM_MAN_RETIRE != null && !$is_sns_join && !$is_join_flow) {
            $now = new DateTime(); // 현재 시간
            $comManReqDateTime = new DateTime($COM_MAN_RETIRE); // 비교할 시간
            $interval = $now->getTimestamp() - $comManReqDateTime->getTimestamp();
            if ($interval > 5 * 60) {
                //5분이 경과했으면 오류처리
                if ($os_type == "ios") {
                    echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>인증 오류</title>
</head>
<body>
    <script>
        alert('5분이내에 인증 해주세요.(탈퇴신청)');
        location.href='/mypage/mypage';
    </script>
</body>
</html>";
                } else if ($os_type == "android") {
                    // 2025-01-17: 안드로이드 앱 전용 처리 - opener 없이 직접 이동 (WebView 보안 정책 문제 해결)
                    echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>인증 오류</title>
</head>
<body>
    <script>
        alert('5분이내에 인증 해주세요.(탈퇴신청)');
        location.href='/mypage/mypage';
    </script>
</body>
</html>";
                } else {
                    echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>인증 오류</title>
</head>
<body>
    <script>
        alert('5분이내에 인증 해주세요.(탈퇴신청)');
        window.close();
    </script>
</body>
</html>";
                }
                exit;
            } else {
                //5분이내 정상 - 본인 확인 후 탈퇴 처리
                // 로그인 세션이 끊겼거나(다른 기기 로그아웃 등), PASS 인증 결과(DI)가 로그인한 본인의 DI와 다르면
                // 남의 PASS 인증으로 로그인 중인 계정을 탈퇴시킬 수 있으므로 반드시 비교한다.
                $return_dupinfo = isset($return["dupinfo"]) ? trim($return["dupinfo"]) : "";
                $is_self_verified = false;
                if ($this->user->isLogin() == true) {
                    $session_mem_info = $this->member_model->getMember(["mm_idx" => $this->user->getUserIdx()]);
                    if ($session_mem_info != null && !empty($session_mem_info["mm_di"]) && $return_dupinfo != "" && $session_mem_info["mm_di"] === $return_dupinfo) {
                        $is_self_verified = true;
                    }
                }

                if (!$is_self_verified) {
                    // 진행 중이던 탈퇴 신청 플래그 제거 (방치 시 5분 내 다른 PASS 인증이 엉뚱하게 탈퇴로 이어지는 것 방지)
                    $this->common->setSession("COM_MAN_RETIRE", null);
                    echo "<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'><title>인증 오류</title></head>
<body>
    <script>
        alert('본인 명의로 인증해주세요.');
        if (window.opener) { window.opener.location.reload(); }
        window.close();
    </script>
</body>
</html>";
                    exit;
                }

                echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>인증 완료</title>
    <script src='https://code.jquery.com/jquery-3.6.0.min.js'></script>
</head>
<body>
    <div style='text-align: center; padding: 50px;'>
        <h2>인증이 완료되었습니다.</h2>
        <p>탈퇴 처리를 진행합니다...</p>
    </div>
    <script>
        // 탈퇴 처리 API 호출
        var params = {
            fire_reason: 'PASS인증 탈퇴',
            fire_reason_desc: 'PASS 인증을 통한 탈퇴'
        };
        
        $.ajax({
            type: 'POST',
            url: '/setting_proc/member_fire',
            data: params,
            success: function(ret) {
                if (ret.code == '00') {
                    alert('탈퇴가 완료되었습니다.');
                    // 부모 창으로 리다이렉트
                    if (window.opener) {
                        try {
                            window.opener.location.href = '/member/login';
                        } catch (e) {
                            // 부모 창 리다이렉트 실패 시 무시
                        }
                    }
                    setTimeout(function() {
                        window.close();
                    }, 1000);
                } else {
                    alert('탈퇴 처리 중 오류가 발생했습니다: ' + ret.msg);
                    if (window.opener) {
                        window.opener.location.reload();
                    }
                    setTimeout(function() {
                        window.close();
                    }, 2000);
                }
            },
            error: function(xhr, status, error) {
                alert('서버 통신 오류가 발생했습니다. 다시 시도해주세요.');
                if (window.opener) {
                    window.opener.location.reload();
                }
                setTimeout(function() {
                    window.close();
                }, 2000);
            }
        });
    </script>
</body>
</html>";
                exit;
            }
        }


        //echo "<script>alert('test');</script>";//test
        //print_r($return); //test
        //Array ( [code] => 00 [msg] => 처리 성공 [errcode] => [requestnumber] =>  [responsenumber] =>  [authtype] => M [name] => 홍길동 [birthdate] => 19990101 [gender] => 1 [nationalinfo] => 0 [dupinfo] =>  [conninfo] => [mobileno] => 01012345678 [mobileco] => )

        // 회원가입 플로우일 때 기 가입 확인 (전화번호로 확인)
        if ($is_join_flow) {
            // 본인인증 로그 기록
            $sl_txt = [
                "mm_name" => $return["name"],
                "mm_sex" => ($return["gender"] == "1" ? "남" : "여"),
                "mm_nation" => ($return["nationalinfo"] == "0" ? "내국인" : "외국인"),
                "mm_birth" => $return["birthdate"],
                "mm_phone" => $return["mobileno"],
                "mm_ci" => "",
                "mm_di" => $return["dupinfo"],
            ];

            # 로그 남기기
            $type = $this->common->getSession("AUTH_TYPE");
            $this->site_model->setSiteLog(
                [
                    "session_id" => session_id(),
                    "sl_type" => "JOIN_" . $type,
                    "sl_step" => "본인인증",
                    "sl_txt" => json_encode($sl_txt, JSON_UNESCAPED_UNICODE)
                ],
                [
                    "session_id" => session_id(),
                    "sl_type" => "JOIN_" . $type,
                    "sl_step" => "본인인증",
                    "sl_status" => "Y"
                ]
            );

            // 전화번호 형식 정규화 (하이픈 제거)
            $normalized_phone = preg_replace('/[^0-9]/', '', $return["mobileno"]);

            // SQL로 전화번호 조회 (하이픈 제거 후 비교)
            // DB에는 '010-9002-5528' 형식으로 저장되어 있으므로 REPLACE로 하이픈 제거 후 비교
            $query = "SELECT * FROM st_member
                      WHERE REPLACE(REPLACE(REPLACE(mm_phone, '-', ''), ' ', ''), '.', '') = '" . $this->db->escape_str($normalized_phone) . "'
                      AND mm_status = 'Y'
                      LIMIT 1";
            $result = $this->db->query($query);
            $mem_info = $result->row_array();

            // 활성 회원이 없으면 15일 이내 탈퇴한 번호·DI 확인 → 재가입 차단 (이동 처리는 기존 중복과 동일, 문구만 탈퇴 안내)
            $withdrawn_join = null;
            if ($mem_info == null) {
                $withdrawn_join = $this->member_model->findRecentWithdrawn(["phone" => $normalized_phone, "di" => $return["dupinfo"]]);
            }

            if (($mem_info != null && !empty($mem_info)) || $withdrawn_join != null) {
                // 가입 경로별 알림 문구 생성 (WEB: NOWJOB에서, NAVER: 네이버로, KAKAO: 카카오로) — 조사(로/에서)는 번역하지 않음
                $join_type = isset($mem_info["mm_join_type"]) ? strtoupper($mem_info["mm_join_type"]) : "";
                if ($join_type === "WEB" || $join_type === "PASS") {
                    $provider_label = "NOWJOB"; // 자체 서비스명(고유명사)이라 번역하지 않음
                    $postposition = "에서";
                } elseif ($join_type === "NAVER") {
                    $provider_label = t("네이버");
                    $postposition = "로";
                } elseif ($join_type === "KAKAO") {
                    $provider_label = t("카카오");
                    $postposition = "로";
                } elseif ($join_type === "GOOGLE") {
                    $provider_label = t("구글");
                    $postposition = "에서";
                }elseif ($join_type === "WECHAT") {
                    $provider_label = t("위쳇");
                    $postposition = "에서";
                }else {
                    $provider_label = "NOWJOB"; // 자체 서비스명(고유명사)이라 번역하지 않음
                    $postposition = "에서";
                }

                $alert_msg = $provider_label . $postposition . t(" 이미 가입된 전화번호 입니다.");
                if ($withdrawn_join != null) {
                    $alert_msg = withdrawn_message($withdrawn_join);
                }
                // 탈퇴 안내 문구에는 줄바꿈이 있어 JS alert('...') 안에서 구문 오류(흰 화면)가 나므로 이스케이프
                $alert_msg = str_replace(array("\\", "'", "\n"), array("\\\\", "\\'", "\\n"), $alert_msg);

                if ($os_type == "ios") {
                    echo "<script>alert('" . $alert_msg . "');location.href='/member/login';</script>";
                } else if ($os_type == "android") {
                    echo "<script>alert('" . $alert_msg . "');location.href='/member/login';</script>";
                } else {
                    // 웹 브라우저: 팝업창이므로 부모 창을 로그인 페이지로 이동 후 팝업 닫기
                    echo "<script>
                        alert('" . $alert_msg . "');
                        if (window.opener) {
                            try {
                                window.opener.location.href = '/member/login';
                            } catch (e) {
                                // 부모 창 접근 실패 시 현재 창에서 이동
                                location.href = '/member/login';
                            }
                        } else {
                            location.href = '/member/login';
                        }
                        setTimeout(function() {
                            window.close();
                        }, 100);
                    </script>";
                }
                exit;
            }
        }

        $COM_MAN_REQ = $this->common->getSession("COM_MAN_REQ");
        // 회원가입 플로우가 아니고 SNS 회원가입이 아닐 때만 기업회원 본인인증 체크
        if ($COM_MAN_REQ != null && !$is_sns_join && !$is_join_flow) {
            $now = new DateTime(); // 현재 시간
            $comManReqDateTime = new DateTime($COM_MAN_REQ); // 비교할 시간
            $interval = $now->getTimestamp() - $comManReqDateTime->getTimestamp();
            if ($interval > 5 * 60) {
                //5분이 경과했으면 오류처리
                if ($os_type == "ios") {
                    echo "<script>alert('5분이내에 인증 해주세요.');location.href='" . "/compage/mypage" . "';</script>";
                } else if ($os_type == "android") {
                    // 2025-01-17: 안드로이드 앱 전용 처리 - opener 없이 직접 이동 (WebView 보안 정책 문제 해결)
                    echo "<script>alert('5분이내에 인증 해주세요.');location.href='" . "/compage/mypage" . "';</script>";
                } else {
                    echo "<script>alert('5분이내에 인증 해주세요.');self.close();</script>";
                }
                exit;
            } else {

                // 본인인증 로그 기록 start 25.02.26
                $sl_txt = [
                    "mm_name" => $return["name"],
                    "mm_sex" => ($return["gender"] == "1" ? "남" : "여"),
                    "mm_nation" => ($return["nationalinfo"] == "0" ? "내국인" : "외국인"),
                    "mm_birth" => $return["birthdate"],
                    "mm_phone" => $return["mobileno"],
                    "mm_ci" => "",
                    "mm_di" => $return["dupinfo"],
                ];

                # 로그 남기기
                $type = $this->common->getSession("AUTH_TYPE");

                $this->site_model->setSiteLog(
                    [
                        "session_id" => session_id(),
                        "sl_type" => "JOIN_" . $type,
                        "sl_step" => "본인인증",
                        "sl_txt" => json_encode($sl_txt, JSON_UNESCAPED_UNICODE)
                    ],
                    [
                        "session_id" => session_id(),
                        "sl_type" => "JOIN_" . $type,
                        "sl_step" => "본인인증",
                        "sl_status" => "Y"
                    ]
                );
                // 본인인증 로그 기록 end 25.02.26

                //echo "<script>alert('ok');</script>"; //test

                //5분이내 정상
                $gender = "";
                if ($return["gender"] == "1") $gender = "남";
                if ($return["gender"] == "2") $gender = "여";

                $nationalinfo = "";
                if ($return["nationalinfo"] == "0") $nationalinfo = "내국인";
                else $nationalinfo = "외국인";

                // 기 가입 확인 시작 25.02.26 (활성 회원만: 탈퇴 회원은 15일간 전화번호를 보관하므로 제외)
                $mem_info = $this->member_model->getMember(["mm_phone" => $return["mobileno"], "mm_status" => "Y"]);
                if ($mem_info == null) {
                    //json_return("90","조회 안됨");
                } else {
                    // 가입 경로별 알림 문구 생성 (WEB: NOWJOB에서, NAVER: 네이버로, KAKAO: 카카오로) — 조사(로/에서)는 번역하지 않음
                    $join_type = isset($mem_info["mm_join_type"]) ? strtoupper($mem_info["mm_join_type"]) : "";
                    if ($join_type === "WEB" || $join_type === "PASS") {
                        $provider_label = "NOWJOB"; // 자체 서비스명(고유명사)이라 번역하지 않음
                        $postposition = "에서"; // NOWJOB에서
                    } elseif ($join_type === "NAVER") {
                        $provider_label = t("네이버");
                        $postposition = "로"; // 네이버로
                    } elseif ($join_type === "KAKAO") {
                        $provider_label = t("카카오");
                        $postposition = "로"; // 카카오로
                    } elseif ($join_type === "GOOGLE") {
                        $provider_label = t("구글");
                        $postposition = "에서";
                    }elseif ($join_type === "WECHAT") {
                        $provider_label = t("위쳇");
                        $postposition = "에서";
                    }else {
                        // 알 수 없는 타입일 경우 NOWJOB으로 처리
                        $provider_label = "NOWJOB"; // 자체 서비스명(고유명사)이라 번역하지 않음
                        $postposition = "에서";
                    }

                    $alert_msg = $provider_label . $postposition . t(" 이미 가입된 전화번호 입니다.");

                    if ($os_type == "ios") {
                        echo "<script>alert('" . $alert_msg . "');location.replace('/member/join_start');</script>";
                        exit;
                    } else if ($os_type == "android") {
                        // 2025-01-17: 안드로이드 앱 전용 처리 - opener 없이 직접 이동 (WebView 보안 정책 문제 해결)
                        echo "<script>alert('" . $alert_msg . "');location.replace('/member/join_start');</script>";
                        exit;
                    } else {
                        echo "<script>alert('" . $alert_msg . "');self.close();</script>";
                        exit;
                    }
                }
                // 기 가입 확인 종료 25.02.26

                if ($os_type == "ios") {

                    //echo "<script>alert('userIdx:".$this->user->getUserIdx()."');</script>";//test

                    //echo '//인증 저장 후 화면 이동';
                    // echo '  <input id="mm_name"  name="mm_name"  value="'.$return["name"].'">';
                    // echo '  <input id="mm_phone" name="mm_phone" value="'.$return["mobileno"].'">';
                    // echo '  <input id="mm_di"    name="mm_di"    value="'.$return["dupinfo"].'">';
                    // echo '  <input id="mm_sex"   name="mm_sex"   value="'.$gender.'">';
                    // echo '</form>';
                    // echo '<script>';
                    // echo 'var form = $(\'#frm2\');';
                    // echo 'var params = new FormData(form[0]);';
                    // echo 'console.log(params);';

                    //   echo 'fileAjax("/compage_proc/com_biz_update2",params,function(ret){';
                    //   echo '    //alert(ret);';
                    //   echo '    console.log(ret);';
                    //   echo '    if(ret.code=="00"){';
                    //   echo '      location.href=\'"."/compage/index?gbn=setting"."\';';
                    //   echo '    }else{';
                    //   echo '      commonAlert(ret.msg,function(){});';
                    //   echo '      history.back();';
                    //   echo '    }';
                    //   echo '});';
                    //   echo '</script>';
                    // echo '</div>';

                    $result = $this->member_model->updateMember(["mm_name" => $return["name"]], ["mm_idx" => $this->user->getUserIdx()]);
                    $result = $this->member_model->updateMember(["mm_phone" => $return["mobileno"]], ["mm_idx" => $this->user->getUserIdx()]);
                    $result = $this->member_model->updateMember(["mm_di" => $return["dupinfo"]], ["mm_idx" => $this->user->getUserIdx()]);
                    $result = $this->member_model->updateMember(["mm_sex" => $gender], ["mm_idx" => $this->user->getUserIdx()]);

                    $mem_info = $this->member_model->getMember(["mm_idx" => $this->user->getUserIdx()]);

                    //echo "<script>alert('update');</script>";//test
                    //echo "<script>alert('".$type."');</script>";//test

                    if ($type == "COMP") { //$mem_info["mm_comp_type"]=="COMP"
                        //echo "<script> location.href='/compage/index?gbn=setting'; </script>";
                        echo "<script> location.href='/member/join_comp_toturial'; </script>";
                    } else {
                        //echo "<script>alert('go mem');</script>";//test
                        //echo "<script> location.href='/mypage/index?gbn=setting'; </script>";
                        echo "<script> location.href='/member/join_mem_toturial'; </script>";
                    }
                    exit;
                } else {
                    // 안드로이드 앱인 경우 별도 처리
                    if ($os_type == "android") {
                        echo "<script>
                            // PASS 인증 콜백 페이지가 히스토리를 생성하지 못하게 강제 제거
                            window.history.replaceState(null, '', '/member/join_start');
                            // 튜토리얼 페이지로 이동 (히스토리에 추가하지 않음)
                            location.replace('/member/join_mem_toturial');
                        </script>";
                    } else {
                        // 웹 브라우저용 기존 로직 (opener 사용)
                        echo "<script>
                            // 전역 오류 처리 추가
                            window.onerror = function() { return true; };
                            
                            // opener 안전성 검사
                            if (typeof opener === 'undefined' || opener === null) {
                                location.href='/member/join_mem_toturial';
                                return;
                            }
                            
                            try {
                                // opener.document 접근 시도 전 안전성 검사
                                if (!opener.document) {
                                    location.href='/member/join_mem_toturial';
                                    return;
                                }
                                
                                //alert(opener.document.getElementsByName('bizPhone')[0].value);
                                //alert(opener.document.getElementsByName('bizName' )[0].value);
                                //alert(opener.document.getElementsByName('mm_name')[0].value);
                                //alert(opener.document.getElementsByName('mm_phone')[0].value);
                                //alert(opener.document.getElementsByName('mm_di')[0].value);
                                //alert(opener.document.getElementsByName('mm_sex').length);
                                //alert('test0');//test
                                
                                var bizPhoneElements = opener.document.getElementsByName('bizPhone');
                                if (bizPhoneElements.length > 0 && bizPhoneElements[0].value.indexOf('010') > -1){
                                    var bizNameElements = opener.document.getElementsByName('bizName');
                                    if (true ||
                                       (bizPhoneElements.length > 0 && bizPhoneElements[0].value == '" . $return["mobileno"] . "') ||
                                       (bizNameElements.length > 0 && bizNameElements[0].value == '" . $return["mobileno"] . "')) {
                                      
                                      // 안전하게 요소에 값 설정
                                      var mmNameElements = opener.document.getElementsByName('mm_name');
                                      var mmPhoneElements = opener.document.getElementsByName('mm_phone');
                                      var mmDiElements = opener.document.getElementsByName('mm_di');
                                      
                                      if (mmNameElements.length > 0) mmNameElements[0].value = '" . $return["name"] . "';
                                      if (mmPhoneElements.length > 0) mmPhoneElements[0].value = '" . $return["mobileno"] . "';
                                      if (mmDiElements.length > 0) mmDiElements[0].value = '" . $return["dupinfo"] . "';

                                      //alert('test1');//test
                                      var mmSexElements = opener.document.getElementsByName('mm_sex');
                                      if (mmSexElements.length > 0) {
                                          // 첫 번째 요소에 값 설정
                                          mmSexElements[0].value = '" . $gender . "';
                                      } else {
                                          console.log('mm_sex 요소가 존재하지 않습니다.');
                                      }
                                      //alert('test2');//test

                                      // 부모창의 URL 가져오기
                                      try {
                                          let parentUrl = opener.location.href;
                                          //alert(parentUrl);
                                          if(parentUrl.indexOf('member/join_start') > -1){
                                              self.close();
                                              if (typeof opener.fsubmit === 'function') {
                                                  opener.fsubmit();
                                              }
                                          }else{
                                              self.close();
                                          }
                                      } catch(e) {
                                          self.close();
                                      }

                                    }else{
                                      try {
                                          var dimcont6 = opener.document.getElementById('dimcont6');
                                          if (dimcont6) {
                                              dimcont6.style.display = 'block';
                                          }
                                      } catch(e) {
                                          console.log('dimcont6 요소 접근 오류');
                                      }
                                      self.close();
                                    }
                                } else {
                                    //전화번호가 아니면 (카카오톡, 아이폰가입이면)
                                    //전화번호를 update
                                    var mmNameElements = opener.document.getElementsByName('mm_name');
                                    var mmPhoneElements = opener.document.getElementsByName('mm_phone');
                                    var mmDiElements = opener.document.getElementsByName('mm_di');
                                    
                                    if (mmNameElements.length > 0) mmNameElements[0].value = '" . $return["name"] . "';
                                    if (mmPhoneElements.length > 0) mmPhoneElements[0].value = '" . $return["mobileno"] . "';
                                    if (mmDiElements.length > 0) mmDiElements[0].value = '" . $return["dupinfo"] . "';

                                    var mmSexElements = opener.document.getElementsByName('mm_sex');
                                    if (mmSexElements.length > 0) {
                                        // 첫 번째 요소에 값 설정
                                        mmSexElements[0].value = '" . $gender . "';
                                    } else {
                                        console.log('mm_sex 요소가 존재하지 않습니다.');
                                    }

                                    self.close();
                                }
                            } catch(e) {
                                // opener 관련 오류 발생 시 대체 처리
                                console.log('opener 접근 오류:', e);
                                location.href='/member/join_mem_toturial';
                            }
                        </script>";
                    }

                    exit; // 하단에서 '본인인증' 등록하도록 주석처리 25.02.26

                }
            }
        }

        # 중복확인 (DI 기준)
        # - 같은 DI의 정상·정지 회원 → 기존 계정 안내(join_error)
        # - 15일 이내 탈퇴 회원(N/H) → 탈퇴 안내 후 로그인 화면 (기존 30일 로직은 조건이 반대로 되어 있어 교체)
        # - 15일 지난 탈퇴 회원 → 신규 가입 허용
        $dupinfo = isset($return["dupinfo"]) ? trim($return["dupinfo"]) : "";
        $mem_info = null;
        if ($dupinfo != "") {
            $mem_info = $this->db->query(
                "SELECT * FROM st_member WHERE mm_di = ? AND (mm_status = 'Y' OR mm_status LIKE 'S%') ORDER BY mm_idx DESC LIMIT 1",
                [$dupinfo]
            )->row_array();

            if (empty($mem_info)) {
                $mem_info = null;
                $withdrawn = $this->member_model->findRecentWithdrawn(["di" => $dupinfo]);
                if ($withdrawn != null) {
                    // JS 작은따옴표 문자열에 넣기 위해 역슬래시, 작은따옴표, 줄바꿈을 이스케이프 (줄바꿈 그대로 넣으면 JS 문법 오류)
                    $withdrawn_msg = str_replace(array("\\", "'", "\n"), array("\\\\", "\\'", "\\n"), withdrawn_message($withdrawn));
                    // PC: alert 대신 로그인 페이지의 alertdialog로 표시하도록 alert_msg 쿼리로 전달
                    $withdrawn_login_url = "/member/login?alert_msg=" . urlencode(withdrawn_message($withdrawn));
                    if ($os_type == "ios" || $os_type == "android") {
                        echo "<script>alert('" . $withdrawn_msg . "');location.href='/member/login';</script>";
                    } else {
                        echo "<script>if(window.opener){opener.location.href='" . $withdrawn_login_url . "';self.close();}else{location.href='" . $withdrawn_login_url . "';}</script>";
                    }
                    exit;
                }
            }
        }
        if ($mem_info != null) {
            $this->common->setSession("AUTH_DI", $return["dupinfo"]);
            if ($os_type == "ios") {
                echo "<script>location.href='" . "/member/join_error" . "';</script>";
            } else if ($os_type == "android") {
                // 2025-01-17: 안드로이드 앱 전용 처리 - opener 없이 직접 이동 (WebView 보안 정책 문제 해결)
                echo "<script>location.href='" . "/member/join_error" . "';</script>";
            } else {
                echo "<script>opener.location.href='" . "/member/join_error" . "';self.close();</script>";
            }
            exit;
        }

        $sl_txt = [
            "mm_name" => $return["name"],
            "mm_sex" => ($return["gender"] == "1" ? "남" : "여"),
            "mm_nation" => ($return["nationalinfo"] == "0" ? "내국인" : "외국인"),
            // 개인정보 보호: 로그에도 출생연도 4자리만 남긴다
            "mm_birth" => maskBirthToYear($return["birthdate"]),
            "mm_phone" => $return["mobileno"],
            "mm_ci" => "",
            "mm_di" => $return["dupinfo"],
        ];

        # 로그 남기기
        $type = $this->common->getSession("AUTH_TYPE");

        $this->site_model->setSiteLog(
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_" . $type,
                "sl_step" => "본인인증",
                "sl_txt" => json_encode($sl_txt, JSON_UNESCAPED_UNICODE)
            ],
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_" . $type,
                "sl_step" => "본인인증",
                "sl_status" => "Y"
            ]
        );

        // mm_id/mm_pwd 자동생성 (SNS 회원가입이면 SNS 기반, 일반가입이면 휴대폰번호 기반)
        // 기존 join_mem_toturial()/join_comp_toturial()과 동일한 우선순위 로직 적용
        $check_sns = $this->site_model->getSiteLog(
            ["session_id" => session_id(), "sl_type" => "JOIN", "sl_step" => "SNS", "sl_status" => "Y"]
        );
        if (!empty($check_sns)) {
            // SNS 회원가입인 경우
            $sns_info = json_decode($check_sns["sl_txt"], true);
            $auto_id = ($sns_info["join_type"] == "KAKAO") ? uniqid("kakao_") : uniqid("apple_");
        } else if (!empty($return["mobileno"])) {
            // 일반가입(NICE): 휴대폰번호를 mm_id로 사용
            $auto_id = preg_replace('/[^0-9]/', '', $return["mobileno"]);
        } else {
            // 폴백
            $auto_id = uniqid("web_");
        }

        $sl_txt_id = ["mm_id" => $auto_id, "mm_pwd" => $auto_id];
      

        if ($type == "COMP") {
            // 기업회원: join_complete_proc이 "스텝3"에서 mm_id를 읽음
            $this->site_model->setSiteLog(
                [
                    "session_id" => session_id(),
                    "sl_type" => "JOIN_COMP",
                    "sl_step" => "스텝3",
                    "sl_txt" => json_encode($sl_txt_id, JSON_UNESCAPED_UNICODE)
                ],
                [
                    "session_id" => session_id(),
                    "sl_type" => "JOIN_COMP",
                    "sl_step" => "스텝3",
                    "sl_status" => "Y"
                ]
            );

            # 기업회원 가입 이동 - 약관동의 페이지를 거친 후 진행
            // 주석처리: 기업회원 SNS는 NICE 본인인증을 하지 않으므로 이 코드는 실행되지 않음
            /*
            // SNS 회원가입인 경우 본인인증 완료 후 동의 팝업 표시
            if ($is_sns_join) {
                // 세션에 동의 팝업 표시 플래그 저장
                $this->common->setSession("SHOW_AGREEMENT_POPUP", "Y");

                if (getDeviceType() == "web") {
                    echo "<script>alert('본인인증이 완료 되었습니다.');opener.location.href='" . "/member/join_start?join_type=sns&show_agreement=comp" . "';self.close();</script>";
                } else {
                    if ($os_type == "ios") {
                        echo "<script>alert('본인인증이 완료 되었습니다.');location.href='" . "/member/join_start?join_type=sns&show_agreement=comp" . "';</script>";
                    } else if ($os_type == "android") {
                        // 2025-01-17: 안드로이드 앱 전용 처리 - opener 없이 직접 이동 (WebView 보안 정책 문제 해결)
                        echo "<script>alert('본인인증이 완료 되었습니다.');location.href='" . "/member/join_start?join_type=sns&show_agreement=comp" . "';</script>";
                    } else {
                        echo "<script>alert('본인인증이 완료 되었습니다.');opener.location.href='" . "/member/join_start?join_type=sns&show_agreement=comp" . "';self.close();</script>";
                    }
                }
                exit;
            }
            */

            // 약관동의 페이지로 이동
            if (getDeviceType() == "web") {
                echo "<script>alert('본인인증이 완료 되었습니다.');opener.location.href='" . "/member/join_wcomp_step2" . "';self.close();</script>";
            } else {
                if ($os_type == "ios") {
                    echo "<script>location.href='" . "/member/join_comp_step5" . "';</script>";
                } else if ($os_type == "android") {
                    echo "<script>location.href='" . "/member/join_comp_step5" . "';</script>";
                } else {
                    echo "<script>alert('본인인증이 완료 되었습니다.');opener.location.href='" . "/member/join_comp_step5" . "';self.close();</script>";
                }
            }
            exit;
        } else {
            // 개인회원: join_complete_proc이 "스텝1"에서 mm_id를 읽음
            $this->site_model->setSiteLog(
                [
                    "session_id" => session_id(),
                    "sl_type" => "JOIN_MEM",
                    "sl_step" => "스텝1",
                    "sl_txt" => json_encode($sl_txt_id, JSON_UNESCAPED_UNICODE)
                ],
                [
                    "session_id" => session_id(),
                    "sl_type" => "JOIN_MEM",
                    "sl_step" => "스텝1",
                    "sl_status" => "Y"
                ]
            );

            # 개인회원 가입 이동 - 약관동의 페이지를 거친 후 진행
            if (getDeviceType() == "web") {
                echo "<script>alert('본인인증이 완료 되었습니다.');opener.location.href='" . "/member/join_wmem_step1" . "';self.close();</script>";
            } else {
                if ($os_type == "ios") {
                    echo "<script>location.href='" . "/member/join_mem_step3" . "';</script>";
                } else if ($os_type == "android") {
                    echo "<script>location.href='" . "/member/join_mem_step3" . "';</script>";
                } else {
                    echo "<script>alert('본인인증이 완료 되었습니다.');opener.location.href='" . "/member/join_mem_step3" . "';self.close();</script>";
                }
            }
            exit;
        }
    }

    function nice_fail()
    {
        $headers = apache_request_headers();
        $os_type = get_app_os_type(); // 밑줄 헤더 대신 공통 함수로 판별

        $return = $this->member_model->getNiceReturnData("fail");

        # 로그 남기기
        $this->site_model->setSiteLog(
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN",
                "sl_step" => "본인인증_오류",
                "sl_txt" => json_encode($return, JSON_UNESCAPED_UNICODE)
            ]
        );

        if ($os_type == "ios") {
            echo "<script>alert('본인인증시 오류가 발생하였습니다. 다시 시도해주세요.');location.href='" . "/member/login" . "';self.close();</script>";
        } else if ($os_type == "android") {
            // 2025-01-17: 안드로이드 앱 전용 처리 - opener 없이 직접 이동 (WebView 보안 정책 문제 해결)
            echo "<script>alert('본인인증시 오류가 발생하였습니다. 다시 시도해주세요.');location.href='" . "/member/login" . "';</script>";
        } else {
            echo "<script>alert('본인인증시 오류가 발생하였습니다. 다시 시도해주세요.');opener.location.href='" . "/member/login" . "';self.close();</script>";
        }
        exit;
    }

    function nice_pass()
    {
        $sl_txt = [
            "mm_name" => "게스트",
            "mm_sex" => ("남"),
            "mm_nation" => ("내국인"),
            "mm_birth" => "2000",
            "mm_phone" => "010-0000-0000",
            "mm_ci" => "",
            "mm_di" => "pass_" . uniqid(),
        ];

        # 로그 남기기
        $type = $this->common->getSession("AUTH_TYPE");

        $this->site_model->setSiteLog(
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_" . $type,
                "sl_step" => "본인인증",
                "sl_txt" => json_encode($sl_txt, JSON_UNESCAPED_UNICODE)
            ],
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_" . $type,
                "sl_step" => "본인인증",
                "sl_status" => "Y"
            ]
        );

        if ($type == "COMP") {
            # 기업회원 가입 이동
            if (device_type() == "W") {
                echo "<script>location.href='" . "/member/join_wcomp_step2" . "';self.close();</script>";
            } else {
                if ($os_type == "ios") {
                    echo "<script>location.href='" . "/member/join_comp_toturial" . "';</script>";
                } else {
                    echo "<script>location.href='" . "/member/join_comp_toturial" . "';self.close();</script>";
                }
            }
            exit;
        } else {
            # 일반 회원가입: 비밀번호 입력 단계 없이 mm_id/mm_pwd를 자동 생성해 "스텝1"에 저장 (nice_success()와 동일 방식)
            $auto_pass_id = uniqid("pass_");
            $this->site_model->setSiteLog(
                [
                    "session_id" => session_id(),
                    "sl_type" => "JOIN_MEM",
                    "sl_step" => "스텝1",
                    "sl_txt" => json_encode(["mm_id" => $auto_pass_id, "mm_pwd" => $auto_pass_id], JSON_UNESCAPED_UNICODE)
                ],
                [
                    "session_id" => session_id(),
                    "sl_type" => "JOIN_MEM",
                    "sl_step" => "스텝1",
                    "sl_status" => "Y"
                ]
            );

            # 일반 회원가입 화면 이동
            if (device_type() == "W") {
                echo "<script>location.href='" . "/member/join_wmem_step1" . "';self.close();</script>";
            } else {
                if ($os_type == "ios") {
                    echo "<script>location.href='" . "/member/join_mem_toturial" . "';</script>";
                } else {
                    echo "<script>location.href='" . "/member/join_mem_toturial" . "';self.close();</script>";
                }
            }
            exit;
        }
    }


    function join_error_proc()
    {
        $session_di = $this->common->getSession("AUTH_DI");
        $mem_info = $this->member_model->getMember(["mm_di" => $session_di, "mm_status" => "Y"]);

        if ($mem_info == null) {
            json_return("90", "회원정보를 찾을수 없습니다.");
        }

        $addr_info = $this->member_model->getAddress(["ad_type" => "MEMBER", "mm_idx" => $mem_info["mm_idx"]]);
        $this->user->setUser([
            "mm_idx" => $mem_info["mm_idx"],
            "mm_id" => $mem_info["mm_id"],
            "mm_point" => $mem_info["mm_point"],
            "mm_name" => get_member_display_name($mem_info),
            "mm_type" => $mem_info["mm_type"],
            "mm_join_type" => $mem_info["mm_join_type"],
            "ad_addr" => $addr_info["ad_addr"],
            "ad_gps_x" => $addr_info["ad_gps_x"],
            "ad_gps_y" => $addr_info["ad_gps_y"],
            "mm_sex" => $mem_info["mm_sex"],
        ]);

        # 접속 처리
        $this->member_model->updatemember(["last_login_dt" => get_today()], ["mm_id" => $mm_id]);

        # 로그인 성공 시 해당 사용자의 모든 디바이스 중 토큰이 있는 경우 push_yn을 'Y'로 활성화
        $sql = "UPDATE st_member_device 
                SET push_yn = 'Y', up_dt = NOW() 
                WHERE mm_idx = ? AND token IS NOT NULL AND token != ''";
        $this->db->query($sql, [$mem_info["mm_idx"]]);

        json_return("00", "로그인 완료");
    }

    function join_mem_step1()
    {
        # 데이터 추가.
        $mm_id = input_post("mm_id", "");
        $mm_pwd = input_post("mm_pwd", "");

        # 데이터 검증
        if ($mm_id == "" || $mm_pwd == "") {
            json_return("99", "데이터가 비어 있습니다.");
        }


        # 아이디 중복체크
        $info = $this->member_model->getMember(["mm_id" => $mm_id]);

        //if($info!=null){
        //	json_return("11","이미 가입된 이메일 주소가 있습니다.");
        //}

        #로그 생성
        $sl_txt = [
            "mm_id" => $mm_id,
            "mm_pwd" => $mm_pwd
        ];

        $this->site_model->setSiteLog(
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_MEM",
                "sl_step" => "스텝1",
                "sl_txt" => json_encode($sl_txt, JSON_UNESCAPED_UNICODE)
            ],
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_MEM",
                "sl_step" => "스텝1",
                "sl_status" => "Y"
            ]
        );

        json_return("00", "처리완료");
    }

    function join_mem_step3()
    {
        $agree1 = input_post("agree1", "");
        $agree2 = input_post("agree2", "");
        $agree3 = input_post("agree3", "");
        $agree4 = input_post("agree4", "");
        $agree5 = input_post("agree5", "");

        $sl_txt = [
            "agree1" => $agree1,
            "agree2" => $agree2,
            "agree3" => $agree3,
            "agree4" => $agree4,
            "agree5" => $agree5
        ];

        $this->site_model->setSiteLog(
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_MEM",
                "sl_step" => "스텝3",
                "sl_txt" => json_encode($sl_txt, JSON_UNESCAPED_UNICODE)
            ],
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_MEM",
                "sl_step" => "스텝3",
                "sl_status" => "Y"
            ]
        );

        json_return("00", "처리완료");
    }

    function join_comp_step1()
    {
        $this->site_model->setSiteLog(
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_COMP",
                "sl_step" => "스텝1",
                "sl_txt" => ""
            ],
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_COMP",
                "sl_step" => "스텝1",
                "sl_status" => "Y"
            ]
        );
        json_return("00", "처리완료");
    }

    function join_comp_step3()
    {
        # 데이터 추가.
        $mm_id = input_post("mm_id", "");
        $mm_pwd = input_post("mm_pwd", "");

        # 데이터 검증
        if ($mm_id == "" || $mm_pwd == "") {
            json_return("99", "데이터가 비어 있습니다.");
        }

        # 아이디 중복체크
        $info = $this->member_model->getMember(["mm_id" => $mm_id, "mm_status" => "Y"]);

        if ($info != null) {
            //json_return("11","이미 가입된 이메일 주소가 있습니다.");
            json_return("11", "이미 가입된 아이디가 있습니다.");
        }

        #로그 생성
        $sl_txt = [
            "mm_id" => $mm_id,
            "mm_pwd" => $mm_pwd
        ];

        $this->site_model->setSiteLog(
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_COMP",
                "sl_step" => "스텝3",
                "sl_txt" => json_encode($sl_txt, JSON_UNESCAPED_UNICODE)
            ],
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_COMP",
                "sl_step" => "스텝3",
                "sl_status" => "Y"
            ]
        );

        json_return("00", "처리완료");
    }

    // 기업 약관 동의 저장 (웹·모바일 공통). 가입 완료(join_complete_proc PART)가 "스텝4→스텝5"에서 약관을 읽는다.
    function join_comp_step5()
    {
        $agree1 = input_post("agree1", "");
        $agree2 = input_post("agree2", "");
        $agree3 = input_post("agree3", "");
        $agree4 = input_post("agree4", "");
        $agree5 = input_post("agree5", "");

        // 필수 약관(1~3)은 서버에서도 검증한다 (클라이언트 검증만 믿지 않음)
        if ($agree1 != "Y" || $agree2 != "Y" || $agree3 != "Y") {
            json_return("99", "필수 약관에 동의해주세요.");
        }

        $sl_txt = [
            "agree1" => $agree1,
            "agree2" => $agree2,
            "agree3" => $agree3,
            "agree4" => $agree4,
            "agree5" => $agree5
        ];

        $this->site_model->setSiteLog(
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_COMP",
                "sl_step" => "스텝5",
                "sl_txt" => json_encode($sl_txt, JSON_UNESCAPED_UNICODE)
            ],
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_COMP",
                "sl_step" => "스텝5",
                "sl_status" => "Y"
            ]
        );

        json_return("00", "처리완료");
    }


    # 회원가입 완료 처리
    // 카카오 가입 시 SNS 세션 정보의 생년월일 원본을 st_member_kakao_birth에 그대로 저장
    // (st_member.mm_birth는 출생연도만 저장하므로 원본은 이 테이블에만 남음), 카카오가 아니면 true
    function saveKakaoBirthOriginal($mm_idx, $step_sns)
    {
        if (!is_array($step_sns) || !isset($step_sns["join_type"]) || strtoupper($step_sns["join_type"]) != "KAKAO") {
            return true;
        }
        $birthyear = isset($step_sns["birthyear"]) ? (string)$step_sns["birthyear"] : "";
        $birthday = isset($step_sns["birthday"]) ? (string)$step_sns["birthday"] : "";
        return $this->member_model->insertMemberKakaoBirth($mm_idx, $birthyear, $birthday);
    }

    function join_complete_proc()
    {
        $proc_type = input_post("proc_type", "");
        $ma_type = input_post("ma_type", "");
        $uuid = input_post("uuid", "");
        $join_type = input_post("join_type", "");
        $join_key = input_post("join_key", "");

        // 허용된 SNS 타입 목록 (WEB 등 SNS가 아닌 값은 일반 가입(NICE)으로 처리)
        $allowed_sns_types = ["GOOGLE", "WECHAT", "KAKAO", "NAVER", "APPLE"];

        // 쿠키 폴백: 이전 SNS 시도 때 남은 값이 일반 가입에 섞이지 않도록 허용 타입만 사용
        if ($join_type == "" && isset($_COOKIE["join_sns_type"]) && in_array(strtoupper($_COOKIE["join_sns_type"]), $allowed_sns_types)) {
            $join_type = $_COOKIE["join_sns_type"];
        }
        if ($join_key == "" && isset($_COOKIE["join_sns_key"])) {
            $join_key = $_COOKIE["join_sns_key"];
        }
        $alarm = [
            "uuid" => "",
            "alarm_chat" => "Y",
            "alarm_resume" => "Y",
            "alarm_fav" => "Y",
            "alarm_adv" => "Y",
            "alarm_deny_yn" => "N",
            "token" => "",
        ];

        if ($uuid != "") {
            $mem_device = $this->member_model->getMemberDevice(["uuid" => $uuid]);
            # 빈값이 아니라면
            if ($mem_device != null) {
                // 알림 스위치(alarm_*)는 계정 단위 설정이므로 기본값 'Y'를 그대로 쓰고,
                // 기기 행에서는 발송에 필요한 uuid/token만 가져온다.
                // push_yn은 OS 알림 권한, marketing_yn은 기기 단위 값이라 계정 설정의 근거가 될 수 없다
                // (권한 거부 상태로 가입하면 채팅/이력서 알림까지 꺼진 채 고정되고,
                //  한 기기로 여러 계정이 가입하면 남의 동의가 섞인다).
                // 광고 발송 여부는 가입 약관 동의값인 mm_agree_ad가 최종 결정한다.
                $alarm["uuid"] = $mem_device["uuid"];
                $alarm["token"] = $mem_device["token"];
            }
        }

        # 회원및 회사 정보 처리
        $arr_mem = [];

        if ($ma_type == "MEM") {
          

            $list = $this->site_model->getSiteLogList(
                ["session_id" => session_id(), "sl_type" => "JOIN_MEM", "sl_status" => "Y"]
            );

            if ($list == null) {
            
                json_return("10", "등록 데이터가 존재하지 않습니다.", $list);
            }

            
            $step1_info = $this->site_model->getStepData($list, "스텝1");
         

            $step_sns = $this->site_model->getStepTempData("JOIN", "SNS");
            $step_auth = $this->site_model->getStepData($list, "본인인증");
            $step1_info = $this->site_model->getStepData($list, "스텝1");
            $step2_info = $this->site_model->getStepData($list, "스텝2");
            $step3_info = $this->site_model->getStepData($list, "스텝3");
            $step4_1_info = $this->site_model->getStepData($list, "스텝4_1");
            $step4_2_info = $this->site_model->getStepData($list, "스텝4_2");
            $step4_3_info = $this->site_model->getStepData($list, "스텝4_3");
            $step4_4_info = $this->site_model->getStepData($list, "스텝4_4");

            // 방어 처리: 누락된 단계 데이터 기본값 세팅 (iOS 500 방지)
            if (!is_array($step_auth)) $step_auth = [];
            if (!is_array($step1_info)) $step1_info = [];
            if (!is_array($step2_info)) $step2_info = [];
            if (!is_array($step3_info)) $step3_info = [];
            if (!is_array($step4_1_info)) $step4_1_info = [];
            if (!is_array($step4_2_info)) $step4_2_info = [];
            if (!is_array($step4_3_info)) $step4_3_info = [];
            if (!is_array($step4_4_info)) $step4_4_info = [];

            // join_key가 JS의 undefined/null이 문자열로 들어온 경우 빈 값과 동일하게 취급
            // (empty()는 "undefined" 같은 비어있지 않은 문자열을 걸러내지 못하므로 별도 체크)
            $join_key_invalid = ($join_key === "" || in_array(strtolower(trim($join_key)), ["undefined", "null"]));

            // 클라이언트에서 전달된 join_type/join_key가 있고 SNS 로그가 없으면 보완
            // 허용된 SNS 타입 + join_key가 모두 있을 때만 보완 (WEB 등은 NICE 일반 가입으로 처리)
            if ((!is_array($step_sns) || empty($step_sns)) && in_array(strtoupper($join_type), $allowed_sns_types) && !$join_key_invalid) {
                $step_sns = [
                    "join_type" => $join_type,
                    "join_key" => $join_key,
                    "username" => "",
                    "email" => "",
                    "gender" => "",
                    "birthyear" => "",
                    "birthday" => "",
                    "phonenum" => ""
                ];
            }

            // SNS 가입 정보가 불완전하면 중단 (빈 값/'undefined' join_key면 'google_undefined' 등 잘못된 계정이 생김)
            $step_sns_join_key_invalid = !isset($step_sns["join_key"]) || $step_sns["join_key"] === "" || in_array(strtolower(trim($step_sns["join_key"])), ["undefined", "null"]);
            if (!empty($step_sns) && (!isset($step_sns["join_type"]) || !in_array(strtoupper($step_sns["join_type"]), $allowed_sns_types) || $step_sns_join_key_invalid)) {
                json_return("91", "SNS 가입 정보가 누락되었습니다. 다시 진행해주세요.");
            }

            // 디버깅 로그: SNS 데이터 확인
            if ($proc_type == "ALL") {
                # 트랜젝션 시작
                $this->db->trans_begin();

                # 데이터 처리
                // SNS 회원가입인지 일반 회원가입인지에 따라 초기값 분기 처리
                if (!empty($step_sns)) {
                    // SNS 회원가입: SNS 정보만 사용 (본인인증 없음)
                    $mm_name_init = !empty($step_sns["username"]) ? $step_sns["username"] : "";
                    $mm_phone_init = !empty($step_sns["phonenum"]) ? $step_sns["phonenum"] : "";
                    // 성별 변환: 카카오의 경우 MALE/FEMALE -> 남/여
                    $mm_sex_init = "X";
                    if (!empty($step_sns["gender"])) {
                        if ($step_sns["gender"] == "MALE") {
                            $mm_sex_init = "남";
                        } else if ($step_sns["gender"] == "FEMALE") {
                            $mm_sex_init = "여";
                        } else if ($step_sns["gender"] == "남" || $step_sns["gender"] == "여") {
                            $mm_sex_init = $step_sns["gender"];
                        } else {
                            $mm_sex_init = $step_sns["gender"]; // 기타 값은 그대로 사용
                        }
                    }
                    // SNS의 birthyear와 birthday를 YYYYMMDD 형식으로 변환
                    // birthday는 "MMDD" 또는 "MM-DD" 형식일 수 있으므로 하이픈 제거
                    // 네이버의 경우 birthday가 없을 수 있으므로 birthyear만 있어도 처리
                    $mm_birth_init = "";
                    if (!empty($step_sns["birthyear"])) {
                        if (!empty($step_sns["birthday"])) {
                            // birthyear와 birthday 모두 있는 경우
                            $birthday_clean = str_replace("-", "", $step_sns["birthday"]); // 하이픈 제거
                            $mm_birth_init = $step_sns["birthyear"] . $birthday_clean;
                        } else {
                            // birthyear만 있는 경우 (네이버 API에서 birthday가 제공되지 않을 수 있음)
                            // 생년만 저장 (YYYY0000 형식)
                            $mm_birth_init = $step_sns["birthyear"] . "0101";
                        }
                    } else {
                    }
                    $mm_nation_init = "";
                    $mm_ci_init = "";
                    $mm_di_init = "";
                } else {
                    // 일반 회원가입: 본인인증 정보 사용
                    $mm_name_init = isset($step_auth["mm_name"]) ? $step_auth["mm_name"] : "";
                    $mm_phone_init = isset($step_auth["mm_phone"]) ? $step_auth["mm_phone"] : "";
                    $mm_sex_init = isset($step_auth["mm_sex"]) ? $step_auth["mm_sex"] : "";
                    $mm_birth_init = isset($step_auth["mm_birth"]) ? $step_auth["mm_birth"] : "";
                    $mm_nation_init = isset($step_auth["mm_nation"]) ? $step_auth["mm_nation"] : "";
                    $mm_ci_init = isset($step_auth["mm_ci"]) ? $step_auth["mm_ci"] : "";
                    $mm_di_init = isset($step_auth["mm_di"]) ? $step_auth["mm_di"] : "";
                }

                // agree4/agree5: step2_info 우선, 없으면 step3_info에서 가져옴
                $agree4 = !empty($step2_info["agree4"]) ? $step2_info["agree4"] : (!empty($step3_info["agree4"]) ? $step3_info["agree4"] : "");
                $agree5 = !empty($step2_info["agree5"]) ? $step2_info["agree5"] : (!empty($step3_info["agree5"]) ? $step3_info["agree5"] : "");

                $arr_mem = [
                    "mm_type" => "MEM",
                    "mm_id" => isset($step1_info["mm_id"]) ? $step1_info["mm_id"] : "",
                    "mm_pwd" => "", // NICE 가입은 비밀번호 입력 화면이 없어 자동 생성값을 저장하지 않음 (로그인은 SMS 인증)
                    "mm_name" => $mm_name_init,
                    "mm_status" => "Y",
                    "mm_phone" => $mm_phone_init,
                    "mm_sex" => $mm_sex_init,
                    "mm_birth" => $mm_birth_init,
                    "mm_nation" => $mm_nation_init,
                    "mm_ci" => $mm_ci_init,
                    "mm_di" => $mm_di_init,
                    "mm_thumb" => isset($step4_4_info["mm_thumb"]) ? $step4_4_info["mm_thumb"] : "",
                    "mm_img1" => isset($step4_4_info["mm_img1"]) ? $step4_4_info["mm_img1"] : "",
                    "mm_img2" => isset($step4_4_info["mm_img2"]) ? $step4_4_info["mm_img2"] : "",
                    "mm_img3" => isset($step4_4_info["mm_img3"]) ? $step4_4_info["mm_img3"] : "",
                    "mm_img4" => isset($step4_4_info["mm_img4"]) ? $step4_4_info["mm_img4"] : "",
                    "mm_img5" => isset($step4_4_info["mm_img5"]) ? $step4_4_info["mm_img5"] : "",
                    "mm_join_ip" => $this->common->getIpAddr(),
                    "alarm_chat" => $alarm["alarm_chat"],
                    "alarm_resume" => $alarm["alarm_resume"],
                    "alarm_fav" => $alarm["alarm_fav"],
                    "alarm_adv" => $alarm["alarm_adv"],
                    "alarm_deny_yn" => $alarm["alarm_deny_yn"],
                    "alarm_deny_yoil" => "",
                    "alarm_deny_stime" => "",
                    "alarm_deny_etime" => "",
                    "mm_agree_privget" => $agree4,
                    "mm_agree_ad" => $agree5,
                ];

                if (!empty($step_sns)) {
                    $arr_mem["mm_join_type"] = $step_sns["join_type"];
                    $arr_mem["mm_join_key"] = $step_sns["join_key"];
                    $arr_mem["mm_id"] = strtolower($step_sns["join_type"]) . "_" . $step_sns["join_key"];
                    $arr_mem["mm_ci"] = $arr_mem["mm_id"];

                    // SNS 정보로 덮어쓰기 (이미 초기값에서 설정했지만, 재확인)
                    if (!empty($step_sns["username"])) {
                        $arr_mem["mm_name"] = $step_sns["username"];
                    } else if (empty($arr_mem["mm_name"])) {
                        $arr_mem["mm_name"] = $arr_mem["mm_id"];
                    }

                    if (!empty($step_sns["phonenum"])) {
                        $arr_mem["mm_phone"] = $step_sns["phonenum"];
                    } else if (empty($arr_mem["mm_phone"])) {
                        $arr_mem["mm_phone"] = $arr_mem["mm_id"];
                    }

                    // 성별 변환: 카카오의 경우 MALE/FEMALE -> 남/여
                    if (!empty($step_sns["gender"])) {
                        if ($step_sns["gender"] == "MALE") {
                            $arr_mem["mm_sex"] = "남";
                        } else if ($step_sns["gender"] == "FEMALE") {
                            $arr_mem["mm_sex"] = "여";
                        } else if ($step_sns["gender"] == "남" || $step_sns["gender"] == "여") {
                            $arr_mem["mm_sex"] = $step_sns["gender"];
                        } else {
                            $arr_mem["mm_sex"] = $step_sns["gender"]; // 기타 값은 그대로 사용
                        }
                    } else if (empty($arr_mem["mm_sex"])) {
                        $arr_mem["mm_sex"] = "X";
                    }

                    // mm_birth: SNS의 birthyear와 birthday 합치기 (YYYYMMDD 형식)
                    // birthday는 "MMDD" 또는 "MM-DD" 형식일 수 있으므로 하이픈 제거
                    // 네이버의 경우 birthday가 없을 수 있으므로 birthyear만 있어도 처리
                    if (!empty($step_sns["birthyear"])) {
                        if (!empty($step_sns["birthday"])) {
                            // birthyear와 birthday 모두 있는 경우
                            $birthday_clean = str_replace("-", "", $step_sns["birthday"]); // 하이픈 제거
                            $arr_mem["mm_birth"] = $step_sns["birthyear"] . $birthday_clean;
                        } else {
                            // birthyear만 있는 경우 (네이버 API에서 birthday가 제공되지 않을 수 있음)
                            // 생년만 저장 (YYYY0000 형식)
                            $arr_mem["mm_birth"] = $step_sns["birthyear"] . "0101";
                        }
                    } else {
                        // SNS에서 생년월일 정보가 없으면 빈 문자열로 명시적 설정
                        $arr_mem["mm_birth"] = "";
                    }

                    // 디버깅 로그: mm_birth 설정 후 확인
                    if (empty($arr_mem["mm_di"])) {
                        $arr_mem["mm_di"] = $arr_mem["mm_id"];
                    }

                    if (empty($arr_mem["mm_nation"])) {
                        $arr_mem["mm_nation"] = "";
                    }
                } else {
                    $arr_mem["mm_join_type"] = "PASS";
                    $arr_mem["mm_join_key"] = "";
                }

                // 디버깅 로그: mm_id 누락 시 원인 추적 (iOS 500 대응)
                // mm_id 누락 시 500 방지
                if (empty($arr_mem["mm_id"])) {
                    json_return("91", "가입 정보가 누락되었습니다. 다시 로그인해주세요.");
                    exit;
                }

                // DB 저장
                // 가입 직전 확인: 15일 이내 탈퇴한 전화번호·DI·SNS계정이면 차단, 15일 지난 탈퇴 행은 mm_id/SNS키 충돌 정리
                $join_check = $this->member_model->prepareJoinIdentity($arr_mem);
                if ($join_check["code"] != "00") {
                    $this->db->trans_rollback();
                    json_return($join_check["code"], $join_check["msg"]);
                    exit;
                }

                // 기업회원 포함 모든 가입 경로: 생년월일은 출생연도 4자리만 저장 (SNS 원본 월일은 st_member_kakao_birth에만 보관)
                $arr_mem["mm_birth"] = maskBirthToYear($arr_mem["mm_birth"]);
                $result_join = $this->member_model->insertMember($arr_mem);

                // 회원 INSERT 결과 검증
                if (!is_array($result_join) || $result_join["code"] != "00") {
                    $this->db->trans_rollback();
                    json_return("91", "[01]회원가입시 오류가 발생하였습니다.");
                    exit;
                }

                // mm_idx NULL 체크 (INSERT ID 생성 실패 시)
                if (empty($result_join["key"])) {
                    $this->db->trans_rollback();
                    json_return("91", "[01]회원 ID 생성에 실패했습니다. 다시 시도해주세요.");
                    exit;
                }

                $mm_idx = $result_join["key"];

                // 카카오 생년월일 원본은 st_member_kakao_birth에 그대로 보관 (저장 실패 시 가입 롤백)
                if (!$this->saveKakaoBirthOriginal($mm_idx, $step_sns)) {
                    $this->db->trans_rollback();
                    json_return("91", "[01]회원가입시 오류가 발생하였습니다.");
                    exit;
                }

                # 토큰정보 연동
                if ($alarm["uuid"] != "") {
                    $this->member_model->setMemberDevice(["mm_idx" => $mm_idx], ["uuid" => $alarm["uuid"]]);
                }

                // SNS 가입 시 $arr_mem["mm_birth"] 사용, 일반 가입 시 $step_auth["mm_birth"] 사용
                $birth_for_age = !empty($step_sns) ? $arr_mem["mm_birth"] : (isset($step_auth["mm_birth"]) ? $step_auth["mm_birth"] : "");
                $ma_age = getKoreanAge($birth_for_age);
                $arr_mem_info = [
                    "mm_idx" => $mm_idx,
                    "ma_work" => arr_implode(",", isset($step4_1_info["ma_work"]) ? $step4_1_info["ma_work"] : []),
                    "ma_price_type" => arr_implode(",", isset($step4_1_info["ma_price_type"]) ? $step4_1_info["ma_price_type"] : []),
                    "ma_age" => $ma_age,
                    "ma_work_type" => arr_implode(",", isset($step4_1_info["ma_work_type"]) ? $step4_1_info["ma_work_type"] : []),
                    "ma_week_yn" => isset($step4_1_info["ma_week_yn"]) ? $step4_1_info["ma_week_yn"] : "",
                    "ma_week" => arr_implode(",", isset($step4_1_info["ma_week"]) ? $step4_1_info["ma_week"] : []),
                    "ma_edu" => isset($step4_2_info["ma_edu"]) ? $step4_2_info["ma_edu"] : "",
                    "ma_work_dt" => isset($step4_2_info["ma_work_dt"]) ? $step4_2_info["ma_work_dt"] : "",
                    "ma_my_type" => arr_implode(",", isset($step4_3_info["ma_my_type"]) ? $step4_3_info["ma_my_type"] : []),
                    "ma_desc" => isset($step4_4_info["ma_desc"]) ? $step4_4_info["ma_desc"] : "",
                ];

                $result_info = $this->member_model->insertMemberInfo($arr_mem_info);

                if ($result_info["code"] != "00") {
                    $this->db->trans_rollback();
                    json_return("93", "[03]회원가입시 오류가 발생하였습니다.");
                }

                if (isset($step4_3_info["arr_career"]) && $step4_3_info["arr_career"] != "") {
                    $arr_temp = explode("&&&", $step4_3_info["arr_career"]);
                    foreach ($arr_temp as $row) {
                        $arr_data = explode("|||", $row);

                        $info = [
                            "mm_idx" => $mm_idx,
                            "mc_type" => isset($arr_data[0]) ? $arr_data[0] : "",
                            "mc_name" => isset($arr_data[1]) ? $arr_data[1] : "",
                            "mc_date" => isset($arr_data[2]) ? $arr_data[2] : "",
                        ];

                        $this->member_model->insertMemberCareer($info);
                    }
                }

                if (isset($step4_4_info["arr_certi"]) && $step4_4_info["arr_certi"] != "") {
                    $arr_temp = explode("&&&", $step4_4_info["arr_certi"]);
                    foreach ($arr_temp as $row) {
                        $arr_data = explode("|||", $row);

                        $info = [
                            "mm_idx" => $mm_idx,
                            "mc_name" => isset($arr_data[0]) ? $arr_data[0] : "",
                            "mc_dt" => isset($arr_data[1]) ? $arr_data[1] : "",
                        ];

                        $this->member_model->insertMemberCerti($info);
                    }
                }

                # 포인트 추가
                $pay_point = 5000;
                $insert = [
                    "mm_idx" => $mm_idx,
                    "o_num" => "",
                    "pm_idx" => 0,
                    "pt_type" => "JOIN",
                    "pl_type" => "plus",
                    "pl_point" => $pay_point,
                    "pl_last_point" => $pay_point,
                    "pl_desc" => "회원가입 포인트 지급(5,000P)",
                    "reg_id" => "system",
                ];
                $result_point = $this->site_model->insertPointList($insert);

                #회원 정보 수정
                $this->member_model->updateMember(["mm_point" => $pay_point], ["mm_idx" => $mm_idx]);

                #  정보조회후 로그인처리
                $mem_info = $this->member_model->getMember(["mm_idx" => $mm_idx]); // 방금 가입한 행 (mm_id 중복 행 대비 mm_idx로 조회)

                $this->user->setUser([
                    "mm_idx" => $mem_info["mm_idx"],
                    "mm_id" => $mem_info["mm_id"],
                    "mm_point" => $mem_info["mm_point"],
                    "mm_name" => get_member_display_name($mem_info),
                    "mm_type" => $mem_info["mm_type"],
                    "mm_join_type" => $mem_info["mm_join_type"],
                    "ad_addr" => $step2_info["ad_addr"],
                    "ad_gps_x" => $step2_info["ad_gps_x"],
                    "ad_gps_y" => $step2_info["ad_gps_y"],
                    "mm_sex" => $mem_info["mm_sex"],
                ]);

                # 접속 처리
                $this->member_model->updatemember(["last_login_dt" => get_today()], ["mm_id" => $arr_mem["mm_id"]]);

                # 로그인 성공 시 해당 사용자의 모든 디바이스 중 토큰이 있는 경우 push_yn을 'Y'로 활성화
                $sql = "UPDATE st_member_device 
                        SET push_yn = 'Y', up_dt = NOW() 
                        WHERE mm_idx = ? AND token IS NOT NULL AND token != ''";
                $this->db->query($sql, [$mem_info["mm_idx"]]);

                # 완료 로그
                $this->site_model->setSiteLog(
                    [
                        "session_id" => session_id(),
                        "sl_type" => "JOIN_MEM",
                        "sl_step" => "가입완료",
                        "sl_txt" => ""
                    ],
                    [
                        "session_id" => session_id(),
                        "sl_type" => "JOIN_MEM",
                        "sl_step" => "가입완료",
                        "sl_status" => "Y"
                    ]
                );

                # 로그 업데이트
                $this->site_model->updateSiteLog(["sl_status" => "N", "mm_idx" => $mem_info["mm_idx"]], ["session_id" => session_id()]);

                # 몽고 디비 추가
                
                $this->db->trans_commit();

                // 로그인 세션 설정 (join_mem_finish에서 isLogin = true가 되도록)
                $addr_info = $this->member_model->getAddress(["ad_type" => "MEMBER", "mm_idx" => $mm_idx]);
                if (!is_array($addr_info)) {
                    $addr_info = [];
                }
                $this->user->setUser([
                    "mm_idx" => $mm_idx,
                    "mm_id" => $arr_mem["mm_id"],
                    "mm_point" => $arr_mem["mm_point"],
                    "mm_name" => $arr_mem["mm_name"],
                    "mm_type" => $arr_mem["mm_type"],
                    "mm_join_type" => $arr_mem["mm_join_type"],
                    "mm_img" => $arr_mem["mm_thumb"],
                    "ad_addr" => isset($addr_info["ad_addr"]) ? $addr_info["ad_addr"] : "",
                    "ad_gps_x" => isset($addr_info["ad_gps_x"]) ? $addr_info["ad_gps_x"] : "",
                    "ad_gps_y" => isset($addr_info["ad_gps_y"]) ? $addr_info["ad_gps_y"] : "",
                    "mm_sex" => $arr_mem["mm_sex"],
                ]);

                return json_return("00", "회원가입 완료", ["mm_id" => $arr_mem["mm_id"]]);
            } else {
                //PART

                # 트랜젝션 시작
                $this->db->trans_begin();

                /*
                    $arr_mem = [
						"mm_type"=>"MEM",
						"mm_id"=>$step1_info["mm_id"],
	                    "mm_pwd"=>$this->common->getSqlPass($step1_info["mm_pwd"]),
		                //"mm_name"=>$step_auth["mm_name"],
						"mm_name"=>$step1_info["mm_id"],
		                "mm_status"=>"Y",
		                //"mm_phone"=>$step_auth["mm_phone"],
						"mm_phone"=>$step1_info["mm_id"],
		                //"mm_sex"=>$step_auth["mm_sex"],
						"mm_sex"=>"X",
		                "mm_birth"=>$step_auth["mm_birth"],
		                "mm_nation"=>$step_auth["mm_nation"],
	                    "mm_ci"=>$step_auth["mm_ci"],
	                    "mm_di"=>$step_auth["mm_di"],
	                    "mm_join_ip"=>$this->common->getIpAddr($arr_mem),
	                    "alarm_chat"=>$alarm["alarm_chat"],
	                    "alarm_resume"=>$alarm["alarm_resume"],
	                    "alarm_fav"=>$alarm["alarm_fav"],
	                    "alarm_adv"=>$alarm["alarm_adv"],
	                    "alarm_deny_yn"=>$alarm["alarm_deny_yn"],
	                    "alarm_deny_yoil"=>"",
	                    "alarm_deny_stime"=>"",
	                    "alarm_deny_etime"=>"",
	                ]; */

                $agree1 = !empty($step2_info["agree1"]) ? $step2_info["agree1"] : (!empty($step3_info["agree1"]) ? $step3_info["agree1"] : "");
                $agree2 = !empty($step2_info["agree2"]) ? $step2_info["agree2"] : (!empty($step3_info["agree2"]) ? $step3_info["agree2"] : "");
                $agree3 = !empty($step2_info["agree3"]) ? $step2_info["agree3"] : (!empty($step3_info["agree3"]) ? $step3_info["agree3"] : "");
                $agree4 = !empty($step2_info["agree4"]) ? $step2_info["agree4"] : (!empty($step3_info["agree4"]) ? $step3_info["agree4"] : "");
                $agree5 = !empty($step2_info["agree5"]) ? $step2_info["agree5"] : (!empty($step3_info["agree5"]) ? $step3_info["agree5"] : "");

                //print_r($step_auth);
                //exit; //test
                //test

                // SNS 회원가입인지 일반 회원가입인지에 따라 초기값 분기 처리
                if (!empty($step_sns)) {
                    // SNS 회원가입: SNS 정보만 사용 (본인인증 없음)
                    $mm_name_init = !empty($step_sns["username"]) ? $step_sns["username"] : "";
                    $mm_phone_init = !empty($step_sns["phonenum"]) ? $step_sns["phonenum"] : "";
                    // 성별 변환: 카카오의 경우 MALE/FEMALE -> 남/여
                    $mm_sex_init = "X";
                    if (!empty($step_sns["gender"])) {
                        if ($step_sns["gender"] == "MALE") {
                            $mm_sex_init = "남";
                        } else if ($step_sns["gender"] == "FEMALE") {
                            $mm_sex_init = "여";
                        } else if ($step_sns["gender"] == "남" || $step_sns["gender"] == "여") {
                            $mm_sex_init = $step_sns["gender"];
                        } else {
                            $mm_sex_init = $step_sns["gender"]; // 기타 값은 그대로 사용
                        }
                    }
                    // SNS의 birthyear와 birthday를 YYYYMMDD 형식으로 변환
                    // birthday는 "MMDD" 또는 "MM-DD" 형식일 수 있으므로 하이픈 제거
                    // 네이버의 경우 birthday가 없을 수 있으므로 birthyear만 있어도 처리
                    $mm_birth_init = "";
                    if (!empty($step_sns["birthyear"])) {
                        if (!empty($step_sns["birthday"])) {
                            // birthyear와 birthday 모두 있는 경우
                            $birthday_clean = str_replace("-", "", $step_sns["birthday"]); // 하이픈 제거
                            $mm_birth_init = $step_sns["birthyear"] . $birthday_clean;
                        } else {
                            // birthyear만 있는 경우 (네이버 API에서 birthday가 제공되지 않을 수 있음)
                            // 생년만 저장 (YYYY0000 형식)
                            $mm_birth_init = $step_sns["birthyear"] . "0101";
                        }
                    }
                    $mm_nation_init = "";
                    $mm_di_init = "";
                } else {
                    // 일반 회원가입: 본인인증 정보 사용
                    $mm_name_init = isset($step_auth["mm_name"]) ? $step_auth["mm_name"] : "";
                    $mm_phone_init = isset($step_auth["mm_phone"]) ? $step_auth["mm_phone"] : "";
                    $mm_sex_init = isset($step_auth["mm_sex"]) ? $step_auth["mm_sex"] : "";
                    $mm_birth_init = isset($step_auth["mm_birth"]) ? $step_auth["mm_birth"] : "";
                    $mm_nation_init = isset($step_auth["mm_nation"]) ? $step_auth["mm_nation"] : "";
                    $mm_di_init = isset($step_auth["mm_di"]) ? $step_auth["mm_di"] : "";
                }

                $arr_mem = [
                    "mm_type" => "MEM",
                    "mm_id" => $step1_info["mm_id"],
                    "mm_pwd" => "", // NICE 가입은 비밀번호 입력 화면이 없어 자동 생성값을 저장하지 않음 (로그인은 SMS 인증)
                    "mm_name" => $mm_name_init,
                    "mm_status" => "Y",
                    "mm_phone" => $mm_phone_init,
                    "mm_sex" => $mm_sex_init,
                    "mm_birth" => $mm_birth_init,
                    "mm_nation" => $mm_nation_init,
                    "mm_ci" => $step1_info["mm_id"],
                    "mm_di" => $mm_di_init,
                    "mm_join_ip" => $this->common->getIpAddr($arr_mem),
                    "alarm_chat" => $alarm["alarm_chat"],
                    "alarm_resume" => $alarm["alarm_resume"],
                    "alarm_fav" => $alarm["alarm_fav"],
                    "alarm_adv" => $alarm["alarm_adv"],
                    "alarm_deny_yn" => $alarm["alarm_deny_yn"],
                    "alarm_deny_yoil" => "",
                    "alarm_deny_stime" => "",
                    "alarm_deny_etime" => "",
                    "mm_agree_service" => $agree1,
                    "mm_agree_privacy" => $agree2,
                    "mm_agree_location" => $agree3,
                    "mm_agree_privget" => $agree4,
                    "mm_agree_ad" => $agree5
                ];

                if (!empty($step_sns)) {
                    $arr_mem["mm_join_type"] = $step_sns["join_type"];
                    $arr_mem["mm_join_key"] = $step_sns["join_key"];
                    $arr_mem["mm_id"] = strtolower($step_sns["join_type"]) . "_" . $step_sns["join_key"];
                    $arr_mem["mm_ci"] = $arr_mem["mm_id"];

                    // SNS 정보로 덮어쓰기 (이미 초기값에서 설정했지만, 재확인)
                    if (!empty($step_sns["username"])) {
                        $arr_mem["mm_name"] = $step_sns["username"];
                    } else if (empty($arr_mem["mm_name"])) {
                        $arr_mem["mm_name"] = $arr_mem["mm_id"];
                    }

                    if (!empty($step_sns["phonenum"])) {
                        $arr_mem["mm_phone"] = $step_sns["phonenum"];
                    } else if (empty($arr_mem["mm_phone"])) {
                        $arr_mem["mm_phone"] = $arr_mem["mm_id"];
                    }

                    // 성별 변환: 카카오의 경우 MALE/FEMALE -> 남/여
                    if (!empty($step_sns["gender"])) {
                        if ($step_sns["gender"] == "MALE") {
                            $arr_mem["mm_sex"] = "남";
                        } else if ($step_sns["gender"] == "FEMALE") {
                            $arr_mem["mm_sex"] = "여";
                        } else if ($step_sns["gender"] == "남" || $step_sns["gender"] == "여") {
                            $arr_mem["mm_sex"] = $step_sns["gender"];
                        } else {
                            $arr_mem["mm_sex"] = $step_sns["gender"]; // 기타 값은 그대로 사용
                        }
                    } else if (empty($arr_mem["mm_sex"])) {
                        $arr_mem["mm_sex"] = "X";
                    }

                    // mm_birth: SNS의 birthyear와 birthday 합치기 (YYYYMMDD 형식)
                    // birthday는 "MMDD" 또는 "MM-DD" 형식일 수 있으므로 하이픈 제거
                    // 카카오: birthyear와 birthday 모두 제공 가능
                    // 네이버: birthyear는 제공함, birthday는 제공하지 않음 (null)
                    // 네이버의 경우 birthyear만 있으면 YYYY0000 형식으로 저장됨
                    if (!empty($step_sns["birthyear"])) {
                        if (!empty($step_sns["birthday"])) {
                            // birthyear와 birthday 모두 있는 경우 (카카오)
                            $birthday_clean = str_replace("-", "", $step_sns["birthday"]); // 하이픈 제거
                            $arr_mem["mm_birth"] = $step_sns["birthyear"] . $birthday_clean;
                        } else {
                            // birthyear만 있는 경우
                            // 생년만 저장 (YYYY0000 형식)
                            $arr_mem["mm_birth"] = $step_sns["birthyear"] . "0101";
                        }
                    } else {
                        // birthyear가 없는 경우 (네이버: 출생연도 제공 안 함)
                        // birthday만 있어도 YYYYMMDD 형식을 만들 수 없으므로 빈 문자열로 저장
                        $arr_mem["mm_birth"] = "";
                    }

                    if (empty($arr_mem["mm_di"])) {
                        $arr_mem["mm_di"] = $arr_mem["mm_id"];
                    }

                    if (empty($arr_mem["mm_nation"])) {
                        $arr_mem["mm_nation"] = "";
                    }

                    // 성별 정보는 SNS에서 가져온 값으로 덮어쓰기
                    // 성별 변환: 카카오의 경우 MALE/FEMALE -> 남/여
                    if ($arr_mem["mm_sex"] == "X" && $step_sns["gender"] != "") {
                        if ($step_sns["gender"] == "MALE") {
                            $arr_mem["mm_sex"] = "남";
                        } else if ($step_sns["gender"] == "FEMALE") {
                            $arr_mem["mm_sex"] = "여";
                        } else if ($step_sns["gender"] == "남" || $step_sns["gender"] == "여") {
                            $arr_mem["mm_sex"] = $step_sns["gender"];
                        } else {
                            $arr_mem["mm_sex"] = $step_sns["gender"]; // 기타 값은 그대로 사용
                        }
                    }
                } else {
                    $arr_mem["mm_join_type"] = "PASS";
                    $arr_mem["mm_join_key"] = "";
                }

                //json_return("99","TEST mm_name ".$arr_mem["mm_name"]);//test
                //json_return("99","TEST mm_phone ".$arr_mem["mm_phone"]);//test
                //json_return("99","TEST mm_di ".$arr_mem["mm_di"]);//test
                //json_return("99","TEST mm_ci ".$arr_mem["mm_ci"]);//test
                //json_return("99","TEST mm_sex ".$arr_mem["mm_sex"]);//test
                //json_return("99","TEST mm_birth [".$arr_mem["mm_birth"]."]");//test
                //json_return("99","TEST mm_nation [".$arr_mem["mm_nation"]."]");//test
                //exit;

                //$string = implode(", ", $list[2]);
                //$string = implode(", ", $arr_mem);
                //json_return("99","TEST MEM8 ".$string);//test

                //exit;
                // 가입 직전 확인: 15일 이내 탈퇴한 전화번호·DI·SNS계정이면 차단, 15일 지난 탈퇴 행은 mm_id/SNS키 충돌 정리
                $join_check = $this->member_model->prepareJoinIdentity($arr_mem);
                if ($join_check["code"] != "00") {
                    $this->db->trans_rollback();
                    json_return($join_check["code"], $join_check["msg"]);
                    exit;
                }

                // 기업회원 포함 모든 가입 경로: 생년월일은 출생연도 4자리만 저장 (SNS 원본 월일은 st_member_kakao_birth에만 보관)
                $arr_mem["mm_birth"] = maskBirthToYear($arr_mem["mm_birth"]);
                $result_join = $this->member_model->insertMember($arr_mem);
                //json_return("99","TEST : ".implode(", ", $result_join));//test
                //json_return("99","TEST result: ".$result_join["code"]);//test
                //exit;

                if ($result_join["code"] != "00") {
                    $this->db->trans_rollback();
                    json_return("91", "[01]회원가입시 오류가 발생하였습니다.");
                }

                // mm_idx NULL 체크 (INSERT ID 생성 실패 시)
                if (empty($result_join["key"])) {
                    $this->db->trans_rollback();
                    json_return("91", "[01]회원 ID 생성에 실패했습니다. 다시 시도해주세요.");
                    exit;
                }

                $mm_idx = $result_join["key"];

                // 카카오 생년월일 원본은 st_member_kakao_birth에 그대로 보관 (저장 실패 시 가입 롤백)
                if (!$this->saveKakaoBirthOriginal($mm_idx, $step_sns)) {
                    $this->db->trans_rollback();
                    json_return("91", "[01]회원가입시 오류가 발생하였습니다.");
                    exit;
                }

                //json_return("91",$ma_type."오류가1".$proc_type);
                //exit;

                # 토큰정보 연동
                if ($alarm["uuid"] != "") {
                    $this->member_model->setMemberDevice(["mm_idx" => $result_join["key"]], ["uuid" => $alarm["uuid"]]);
                }

                //json_return("91",$ma_type."오류가2".$proc_type);
                //exit;

                // SNS 가입 시 $arr_mem["mm_birth"] 사용, 일반 가입 시 $step_auth["mm_birth"] 사용
                $birth_for_age = !empty($step_sns) ? $arr_mem["mm_birth"] : (isset($step_auth["mm_birth"]) ? $step_auth["mm_birth"] : "");
                $ma_age = getKoreanAge($birth_for_age);
                $arr_mem_info = [
                    "mm_idx" => $mm_idx,
                    "ma_age" => $ma_age,
                ];

                $result_info = $this->member_model->insertMemberInfo($arr_mem_info);
                if ($result_info["code"] != "00") {
                    $this->db->trans_rollback();
                    return json_return("93", "[03]회원가입시 오류가 발생하였습니다.");
                }

                # 포인트 추가
                $pay_point = 5000;
                $insert = [
                    "mm_idx" => $mm_idx,
                    "o_num" => "",
                    "pm_idx" => 0,
                    "pt_type" => "JOIN",
                    "pl_type" => "plus",
                    "pl_point" => $pay_point,
                    "pl_last_point" => $pay_point,
                    "pl_desc" => "회원가입 포인트 지급(5,000P)",
                    "reg_id" => "system",
                ];
                $result_point = $this->site_model->insertPointList($insert);

                #회원 정보 수정
                $this->member_model->updateMember(["mm_point" => $pay_point], ["mm_idx" => $mm_idx]);

                # 회원정보 조회
                $mem_info = $this->member_model->getMember(["mm_idx" => $mm_idx]); // 방금 가입한 행 (mm_id 중복 행 대비 mm_idx로 조회)

                $this->user->setUser([
                    "mm_idx" => $mem_info["mm_idx"],
                    "mm_id" => $mem_info["mm_id"],
                    "mm_point" => $mem_info["mm_point"],
                    "mm_name" => get_member_display_name($mem_info),
                    "mm_type" => $mem_info["mm_type"],
                    "mm_join_type" => $mem_info["mm_join_type"],
                    "ad_addr" => $step2_info["ad_addr"],
                    "ad_gps_x" => $step2_info["ad_gps_x"],
                    "ad_gps_y" => $step2_info["ad_gps_y"],
                    "mm_sex" => $mem_info["mm_sex"],
                ]);

                # 접속 처리
                $this->member_model->updatemember(["last_login_dt" => get_today()], ["mm_id" => $arr_mem["mm_id"]]);

                # 로그인 성공 시 해당 사용자의 모든 디바이스 중 토큰이 있는 경우 push_yn을 'Y'로 활성화
                $sql = "UPDATE st_member_device 
                        SET push_yn = 'Y', up_dt = NOW() 
                        WHERE mm_idx = ? AND token IS NOT NULL AND token != ''";
                $this->db->query($sql, [$mem_info["mm_idx"]]);

                # 완료 로그
                $this->site_model->setSiteLog(
                    [
                        "session_id" => session_id(),
                        "sl_type" => "JOIN_COMP",
                        "sl_step" => "가입완료",
                        "sl_txt" => ""
                    ],
                    [
                        "session_id" => session_id(),
                        "sl_type" => "JOIN_COMP",
                        "sl_step" => "가입완료",
                        "sl_status" => "Y"
                    ]
                );

                # 로그 업데이트
                $this->site_model->updateSiteLog(["sl_status" => "N", "mm_idx" => $mem_info["mm_idx"]], ["session_id" => session_id()]);

                # 몽고 디비 추가
                
                $this->db->trans_commit();
         
                json_return("00", "회원가입 완료", ["mm_id" => $arr_mem["mm_id"]]);
            }
        } else if ($ma_type == "COMP") {


            $list = $this->site_model->getSiteLogList(
                ["session_id" => session_id(), "sl_type" => "JOIN_COMP", "sl_status" => "Y"]
            );

            if ($list == null) {
                json_return("10", "등록 데이터가 존재하지 않습니다.", $list);
            }

            $step_sns = $this->site_model->getStepTempData("JOIN", "SNS");
            $step_auth = $this->site_model->getStepData($list, "본인인증");
            $step1_info = $this->site_model->getStepData($list, "스텝1");
            $step2_info = $this->site_model->getStepData($list, "스텝2");
            $step3_info = $this->site_model->getStepData($list, "스텝3");
            $step4_info = $this->site_model->getStepData($list, "스텝4");
            $step5_info = $this->site_model->getStepData($list, "스텝5");
            $step6_info = $this->site_model->getStepData($list, "스텝6");

            // 방어 처리: 누락된 단계 데이터 기본값 세팅 (iOS 500 방지)
            if (!is_array($step_auth)) $step_auth = [];
            if (!is_array($step1_info)) $step1_info = [];
            if (!is_array($step2_info)) $step2_info = [];
            if (!is_array($step3_info)) $step3_info = [];
            if (!is_array($step4_info)) $step4_info = [];
            if (!is_array($step5_info)) $step5_info = [];
            if (!is_array($step6_info)) $step6_info = [];

            if ($proc_type == "ALL") {
                # 트랜젝션 시작
                $this->db->trans_begin();

                # 데이터 수집
                // SNS 회원가입인지 일반 회원가입인지에 따라 초기값 분기 처리
                if (!empty($step_sns)) {
                    // SNS 회원가입: SNS 정보만 사용 (본인인증 없음)
                    $mm_name_init = !empty($step_sns["username"]) ? $step_sns["username"] : "";
                    $mm_phone_init = !empty($step_sns["phonenum"]) ? $step_sns["phonenum"] : "";
                    // 성별 변환: 카카오의 경우 MALE/FEMALE -> 남/여
                    $mm_sex_init = "X";
                    if (!empty($step_sns["gender"])) {
                        if ($step_sns["gender"] == "MALE") {
                            $mm_sex_init = "남";
                        } else if ($step_sns["gender"] == "FEMALE") {
                            $mm_sex_init = "여";
                        } else if ($step_sns["gender"] == "남" || $step_sns["gender"] == "여") {
                            $mm_sex_init = $step_sns["gender"];
                        } else {
                            $mm_sex_init = $step_sns["gender"]; // 기타 값은 그대로 사용
                        }
                    }
                    // SNS의 birthyear와 birthday를 YYYYMMDD 형식으로 변환
                    // birthday는 "MMDD" 또는 "MM-DD" 형식일 수 있으므로 하이픈 제거
                    $mm_birth_init = "";
                    if (!empty($step_sns["birthyear"]) && !empty($step_sns["birthday"])) {
                        $birthday_clean = str_replace("-", "", $step_sns["birthday"]); // 하이픈 제거
                        $mm_birth_init = $step_sns["birthyear"] . $birthday_clean;
                    }
                    $mm_nation_init = "";
                    $mm_ci_init = "";
                    $mm_di_init = "";
                } else {
                    // 일반 회원가입: 본인인증 정보 사용
                    $mm_name_init = isset($step_auth["mm_name"]) ? $step_auth["mm_name"] : "";
                    $mm_phone_init = isset($step_auth["mm_phone"]) ? $step_auth["mm_phone"] : "";
                    $mm_sex_init = isset($step_auth["mm_sex"]) ? $step_auth["mm_sex"] : "";
                    $mm_birth_init = isset($step_auth["mm_birth"]) ? $step_auth["mm_birth"] : "";
                    $mm_nation_init = isset($step_auth["mm_nation"]) ? $step_auth["mm_nation"] : "";
                    $mm_ci_init = isset($step_auth["mm_ci"]) ? $step_auth["mm_ci"] : "";
                    $mm_di_init = isset($step_auth["mm_di"]) ? $step_auth["mm_di"] : "";
                }

                $arr_mem = [
                    "mm_type" => "COMP",
                    "mm_status" => "Y",
                    "mm_id" => isset($step3_info["mm_id"]) ? $step3_info["mm_id"] : "",
                    "mm_img1" => isset($step6_info["mm_img1"]) ? $step6_info["mm_img1"] : "",
                    "mm_thumb" => isset($step6_info["mm_thumb"]) ? $step6_info["mm_thumb"] : "",
                    "mm_pwd" => "", // 비밀번호를 입력받지 않으므로 빈값 저장 (로그인은 SMS 인증)
                    "mm_name" => $mm_name_init,
                    "mm_sex" => $mm_sex_init,
                    "mm_nation" => $mm_nation_init,
                    "mm_birth" => $mm_birth_init,
                    "mm_phone" => $mm_phone_init,
                    "mm_comp_type" => isset($step2_info["mm_comp_type"]) ? $step2_info["mm_comp_type"] : "",
                    "mm_comp_name" => isset($step2_info["mm_comp_name"]) ? $step2_info["mm_comp_name"] : "",
                    "mm_comp_num" => isset($step2_info["mm_comp_num"]) ? $step2_info["mm_comp_num"] : "",
                    "mm_comp_auth" => isset($step2_info["mm_comp_auth"]) ? $step2_info["mm_comp_auth"] : "",
                    "mm_ci" => $mm_ci_init,
                    "mm_di" => $mm_di_init,
                    "mm_join_ip" => $this->common->getIpAddr(),
                    "alarm_chat" => $alarm["alarm_chat"],
                    "alarm_resume" => $alarm["alarm_resume"],
                    "alarm_fav" => $alarm["alarm_fav"],
                    "alarm_adv" => $alarm["alarm_adv"],
                    "alarm_deny_yn" => $alarm["alarm_deny_yn"],
                    "alarm_deny_yoil" => "",
                    "alarm_deny_stime" => "",
                    "alarm_deny_etime" => "",
                ];

                if (!empty($step_sns)) {
                    $arr_mem["mm_join_type"] = $step_sns["join_type"];
                    $arr_mem["mm_join_key"] = $step_sns["join_key"];
                    $arr_mem["mm_id"] = strtolower($step_sns["join_type"]) . "_" . $step_sns["join_key"];
                    $arr_mem["mm_ci"] = $arr_mem["mm_id"];

                    // SNS 정보로 덮어쓰기 (이미 초기값에서 설정했지만, 재확인)
                    if (!empty($step_sns["username"])) {
                        $arr_mem["mm_name"] = $step_sns["username"];
                    } else if (empty($arr_mem["mm_name"])) {
                        $arr_mem["mm_name"] = $arr_mem["mm_id"];
                    }

                    if (!empty($step_sns["phonenum"])) {
                        $arr_mem["mm_phone"] = $step_sns["phonenum"];
                    } else if (empty($arr_mem["mm_phone"])) {
                        $arr_mem["mm_phone"] = $arr_mem["mm_id"];
                    }

                    // 성별 변환: 카카오의 경우 MALE/FEMALE -> 남/여
                    if (!empty($step_sns["gender"])) {
                        if ($step_sns["gender"] == "MALE") {
                            $arr_mem["mm_sex"] = "남";
                        } else if ($step_sns["gender"] == "FEMALE") {
                            $arr_mem["mm_sex"] = "여";
                        } else if ($step_sns["gender"] == "남" || $step_sns["gender"] == "여") {
                            $arr_mem["mm_sex"] = $step_sns["gender"];
                        } else {
                            $arr_mem["mm_sex"] = $step_sns["gender"]; // 기타 값은 그대로 사용
                        }
                    } else if (empty($arr_mem["mm_sex"])) {
                        $arr_mem["mm_sex"] = "X";
                    }

                    // mm_birth: SNS의 birthyear와 birthday 합치기 (YYYYMMDD 형식)
                    // birthday는 "MMDD" 또는 "MM-DD" 형식일 수 있으므로 하이픈 제거
                    // 카카오: birthyear와 birthday 모두 제공 가능
                    // 네이버: birthyear는 제공함, birthday는 제공하지 않음 (null)
                    // 네이버의 경우 birthyear만 있으면 YYYY0000 형식으로 저장됨
                    if (!empty($step_sns["birthyear"])) {
                        if (!empty($step_sns["birthday"])) {
                            // birthyear와 birthday 모두 있는 경우 (카카오)
                            $birthday_clean = str_replace("-", "", $step_sns["birthday"]); // 하이픈 제거
                            $arr_mem["mm_birth"] = $step_sns["birthyear"] . $birthday_clean;
                        } else {
                            // birthyear만 있는 경우
                            // 생년만 저장 (YYYY0000 형식)
                            $arr_mem["mm_birth"] = $step_sns["birthyear"] . "0101";
                        }
                    } else {
                        // birthyear가 없는 경우 (네이버: 출생연도 제공 안 함)
                        // birthday만 있어도 YYYYMMDD 형식을 만들 수 없으므로 빈 문자열로 저장
                        $arr_mem["mm_birth"] = "";
                    }

                    if (empty($arr_mem["mm_di"])) {
                        $arr_mem["mm_di"] = $arr_mem["mm_id"];
                    }

                    if (empty($arr_mem["mm_nation"])) {
                        $arr_mem["mm_nation"] = "";
                    }
                } else {
                    $arr_mem["mm_join_type"] = "PASS";
                    $arr_mem["mm_join_key"] = "";
                }

                // 가입 직전 확인: 15일 이내 탈퇴한 전화번호·DI·SNS계정이면 차단, 15일 지난 탈퇴 행은 mm_id/SNS키 충돌 정리
                $join_check = $this->member_model->prepareJoinIdentity($arr_mem);
                if ($join_check["code"] != "00") {
                    $this->db->trans_rollback();
                    json_return($join_check["code"], $join_check["msg"]);
                    exit;
                }

                // 기업회원 포함 모든 가입 경로: 생년월일은 출생연도 4자리만 저장 (SNS 원본 월일은 st_member_kakao_birth에만 보관)
                $arr_mem["mm_birth"] = maskBirthToYear($arr_mem["mm_birth"]);
                $result_join = $this->member_model->insertMember($arr_mem);

                // 회원 INSERT 결과 검증
                if (!is_array($result_join) || $result_join["code"] != "00") {
                    $this->db->trans_rollback();
                    json_return("91", "[01]회원가입시 오류가 발생하였습니다.");
                    exit;
                }

                // mm_idx NULL 체크 (INSERT ID 생성 실패 시)
                if (empty($result_join["key"])) {
                    $this->db->trans_rollback();
                    json_return("91", "[01]회원 ID 생성에 실패했습니다. 다시 시도해주세요.");
                    exit;
                }

                $mm_idx = $result_join["key"];

                // 카카오 생년월일 원본은 st_member_kakao_birth에 그대로 보관 (저장 실패 시 가입 롤백)
                if (!$this->saveKakaoBirthOriginal($mm_idx, $step_sns)) {
                    $this->db->trans_rollback();
                    json_return("91", "[01]회원가입시 오류가 발생하였습니다.");
                    exit;
                }

                # 토큰정보 연동
                if ($alarm["uuid"] != "") {
                    $this->member_model->setMemberDevice(["mm_idx" => $mm_idx], ["uuid" => $alarm["uuid"]]);
                }

                // SNS 가입 시 $arr_mem["mm_birth"] 사용, 일반 가입 시 $step_auth["mm_birth"] 사용
                $birth_for_age = !empty($step_sns) ? $arr_mem["mm_birth"] : (isset($step_auth["mm_birth"]) ? $step_auth["mm_birth"] : "");
                $ma_age = getKoreanAge($birth_for_age);
                $arr_mem_info = [
                    "mm_idx" => $mm_idx,
                    "ma_work" => arr_implode(",", isset($step6_info["ma_work"]) ? $step6_info["ma_work"] : []),
                    "ma_price_type" => arr_implode(",", isset($step6_info["ma_price_type"]) ? $step6_info["ma_price_type"] : []),
                    "ma_age" => $ma_age,
                    "ma_work_type" => arr_implode(",", isset($step6_info["ma_work_type"]) ? $step6_info["ma_work_type"] : []),
                    "ma_week_yn" => isset($step6_info["ma_week_yn"]) ? $step6_info["ma_week_yn"] : "",
                    "ma_week" => arr_implode(",", isset($step6_info["ma_week"]) ? $step6_info["ma_week"] : []),
                    "ma_sage" => isset($step6_info["ma_sage"]) ? $step6_info["ma_sage"] : "",
                    "ma_eage" => isset($step6_info["ma_eage"]) ? $step6_info["ma_eage"] : "",
                    "ma_sex" => arr_implode(",", isset($step6_info["ma_sex"]) ? $step6_info["ma_sex"] : []),
                    "ma_nation" => arr_implode(",", isset($step6_info["ma_nation"]) ? $step6_info["ma_nation"] : []),
                    "ma_edu" => isset($step6_info["ma_edu"]) ? $step6_info["ma_edu"] : "",
                    "ma_life_type" => arr_implode(",", isset($step6_info["ma_life_type"]) ? $step6_info["ma_life_type"] : []),
                    "ma_desc" => "",
                ];

                $result_info = $this->member_model->insertMemberInfo($arr_mem_info);

                if ($result_info["code"] != "00") {
                    $this->db->trans_rollback();
                    return json_return("93", "[03]회원가입시 오류가 발생하였습니다.");
                }

                # 포인트 추가
                $pay_point = 10000;
                $insert = [
                    "mm_idx" => $mm_idx,
                    "o_num" => "",
                    "pm_idx" => 0,
                    "pt_type" => "JOIN",
                    "pl_type" => "plus",
                    "pl_point" => $pay_point,
                    "pl_last_point" => $pay_point,
                    "pl_desc" => "회원가입 포인트 지급(10,000P)",
                    "reg_id" => "system",
                ];
                $result_point = $this->site_model->insertPointList($insert);

                #회원 정보 수정
                $this->member_model->updateMember(["mm_point" => $pay_point], ["mm_idx" => $mm_idx]);


                # 정보조회후 로그인처리
                $mem_info = $this->member_model->getMember(["mm_idx" => $mm_idx]); // 방금 가입한 행 (mm_id 중복 행 대비 mm_idx로 조회)

                $this->user->setUser([
                    "mm_idx" => $mem_info["mm_idx"],
                    "mm_id" => $mem_info["mm_id"],
                    "mm_point" => $mem_info["mm_point"],
                    "mm_name" => get_member_display_name($mem_info),
                    "mm_type" => $mem_info["mm_type"],
                    "mm_join_type" => $mem_info["mm_join_type"],
                    "ad_addr" => isset($step4_info["ad_addr"]) ? $step4_info["ad_addr"] : "",
                    "ad_gps_x" => isset($step4_info["ad_gps_x"]) ? $step4_info["ad_gps_x"] : "",
                    "ad_gps_y" => isset($step4_info["ad_gps_y"]) ? $step4_info["ad_gps_y"] : "",
                    "mm_sex" => $mem_info["mm_sex"],
                ]);

                # 접속 처리
                $this->member_model->updatemember(["last_login_dt" => get_today()], ["mm_id" => $arr_mem["mm_id"]]);

                # 로그인 성공 시 해당 사용자의 모든 디바이스 중 토큰이 있는 경우 push_yn을 'Y'로 활성화
                $sql = "UPDATE st_member_device
                        SET push_yn = 'Y', up_dt = NOW()
                        WHERE mm_idx = ? AND token IS NOT NULL AND token != ''";
                $this->db->query($sql, [$mem_info["mm_idx"]]);

                # 완료 로그
                $this->site_model->setSiteLog(
                    [
                        "session_id" => session_id(),
                        "sl_type" => "JOIN_COMP",
                        "sl_step" => "가입완료",
                        "sl_txt" => ""
                    ],
                    [
                        "session_id" => session_id(),
                        "sl_type" => "JOIN_COMP",
                        "sl_step" => "가입완료",
                        "sl_status" => "Y"
                    ]
                );

                # 로그 업데이트
                $this->site_model->updateSiteLog(["sl_status" => "N", "mm_idx" => $mem_info["mm_idx"]], ["session_id" => session_id()]);

                # 몽고 디비 추가
                
                $this->db->trans_commit();

                // 로그인 세션 설정 (join_comp_finish에서 isLogin = true가 되도록)
                $addr_info = $this->member_model->getAddress(["ad_type" => "MEMBER", "mm_idx" => $arr_mem["mm_idx"]]);
                if (!is_array($addr_info)) {
                    $addr_info = [];
                }
                $this->user->setUser([
                    "mm_idx" => $mm_idx,
                    "mm_id" => $arr_mem["mm_id"],
                    "mm_point" => $arr_mem["mm_point"],
                    "mm_name" => isset($arr_mem["mm_comp_name"]) ? $arr_mem["mm_comp_name"] : $arr_mem["mm_name"],
                    "mm_type" => $arr_mem["mm_type"],
                    "mm_join_type" => $arr_mem["mm_join_type"],
                    "mm_img" => $arr_mem["mm_thumb"],
                    "ad_addr" => isset($addr_info["ad_addr"]) ? $addr_info["ad_addr"] : "",
                    "ad_gps_x" => isset($addr_info["ad_gps_x"]) ? $addr_info["ad_gps_x"] : "",
                    "ad_gps_y" => isset($addr_info["ad_gps_y"]) ? $addr_info["ad_gps_y"] : "",
                    "mm_sex" => $arr_mem["mm_sex"],
                ]);

           
                return json_return("00", "회원가입 완료", ["mm_id" => $arr_mem["mm_id"]]);
            } else {
                //PART

                //json_return("99","TEST2","");

                # 트랜젝션 시작
                $this->db->trans_begin();
                /*
                    # 데이터 수집
                    $arr_mem = [
                        "mm_type"=>"COMP",
                        "mm_status"=>"Y",
                        "mm_id"=>$step3_info["mm_id"],
                        "mm_pwd"=>$this->common->getSqlPass($step3_info["mm_pwd"]),
                        "mm_name"=>$step_auth["mm_name"],
                        "mm_sex"=>$step_auth["mm_sex"],
                        "mm_nation"=>$step_auth["mm_nation"],
                        "mm_birth"=>$step_auth["mm_birth"],
                        "mm_phone"=>$step_auth["mm_phone"],
                        "mm_comp_type"=>$step2_info["mm_comp_type"],
                        "mm_comp_name"=>$step2_info["mm_comp_name"],
                        "mm_comp_num"=>$step2_info["mm_comp_num"],
                        "mm_comp_auth"=>$step2_info["mm_comp_auth"],
                        "mm_ci"=>$step_auth["mm_ci"],
                        "mm_di"=>$step_auth["mm_di"],
	                    "mm_join_ip"=>$this->common->getIpAddr(),
	                    "alarm_chat"=>$alarm["alarm_chat"],
	                    "alarm_resume"=>$alarm["alarm_resume"],
	                    "alarm_fav"=>$alarm["alarm_fav"],
	                    "alarm_adv"=>$alarm["alarm_adv"],
	                    "alarm_deny_yn"=>$alarm["alarm_deny_yn"],
	                    "alarm_deny_yoil"=>"",
	                    "alarm_deny_stime"=>"",
	                    "alarm_deny_etime"=>"",
	                ];
					*/

                $agree1 = !empty($step4_info["agree1"]) ? $step4_info["agree1"] : (!empty($step5_info["agree1"]) ? $step5_info["agree1"] : "");
                $agree2 = !empty($step4_info["agree2"]) ? $step4_info["agree2"] : (!empty($step5_info["agree2"]) ? $step5_info["agree2"] : "");
                $agree3 = !empty($step4_info["agree3"]) ? $step4_info["agree3"] : (!empty($step5_info["agree3"]) ? $step5_info["agree3"] : "");
                $agree4 = !empty($step4_info["agree4"]) ? $step4_info["agree4"] : (!empty($step5_info["agree4"]) ? $step5_info["agree4"] : "");
                $agree5 = !empty($step4_info["agree5"]) ? $step4_info["agree5"] : (!empty($step5_info["agree5"]) ? $step5_info["agree5"] : "");

                # 데이터 수집
                // SNS 회원가입인지 일반 회원가입인지에 따라 초기값 분기 처리
                if (!empty($step_sns)) {
                    // SNS 회원가입: SNS 정보만 사용 (본인인증 없음)
                    $mm_name_init = !empty($step_sns["username"]) ? $step_sns["username"] : "";
                    $mm_phone_init = !empty($step_sns["phonenum"]) ? $step_sns["phonenum"] : "";
                    // 성별 변환: 카카오의 경우 MALE/FEMALE -> 남/여
                    $mm_sex_init = "X";
                    if (!empty($step_sns["gender"])) {
                        if ($step_sns["gender"] == "MALE") {
                            $mm_sex_init = "남";
                        } else if ($step_sns["gender"] == "FEMALE") {
                            $mm_sex_init = "여";
                        } else if ($step_sns["gender"] == "남" || $step_sns["gender"] == "여") {
                            $mm_sex_init = $step_sns["gender"];
                        } else {
                            $mm_sex_init = $step_sns["gender"]; // 기타 값은 그대로 사용
                        }
                    }
                    // SNS의 birthyear와 birthday를 YYYYMMDD 형식으로 변환
                    // birthday는 "MMDD" 또는 "MM-DD" 형식일 수 있으므로 하이픈 제거
                    $mm_birth_init = "";
                    if (!empty($step_sns["birthyear"]) && !empty($step_sns["birthday"])) {
                        $birthday_clean = str_replace("-", "", $step_sns["birthday"]); // 하이픈 제거
                        $mm_birth_init = $step_sns["birthyear"] . $birthday_clean;
                    }
                    $mm_nation_init = "";
                    $mm_di_init = "";
                } else {
                    // 일반 회원가입: 본인인증 정보 사용
                    $mm_name_init = isset($step_auth["mm_name"]) ? $step_auth["mm_name"] : "";
                    $mm_phone_init = isset($step_auth["mm_phone"]) ? $step_auth["mm_phone"] : "";
                    $mm_sex_init = isset($step_auth["mm_sex"]) ? $step_auth["mm_sex"] : "";
                    $mm_birth_init = isset($step_auth["mm_birth"]) ? $step_auth["mm_birth"] : "";
                    $mm_nation_init = isset($step_auth["mm_nation"]) ? $step_auth["mm_nation"] : "";
                    $mm_di_init = isset($step_auth["mm_di"]) ? $step_auth["mm_di"] : "";
                }

                $arr_mem = [
                    "mm_type" => "COMP",
                    "mm_status" => "Y",
                    "mm_id" => $step3_info["mm_id"],
                    "mm_pwd" => "", // 비밀번호를 입력받지 않으므로 빈값 저장 (로그인은 SMS 인증)
                    "mm_name" => $mm_name_init,
                    "mm_sex" => $mm_sex_init,
                    "mm_nation" => $mm_nation_init,
                    "mm_birth" => $mm_birth_init,
                    "mm_phone" => $mm_phone_init,
                    "mm_comp_type" => "COMP",
                    "mm_comp_name" => "", // 회사명은 가입 시 입력받지 않으므로 빈 값 (아이디를 넣으면 SNS 자동 아이디가 회사명으로 노출됨)
                    "mm_comp_num" => "",
                    "mm_comp_auth" => "",
                    "mm_ci" => $step3_info["mm_id"],
                    "mm_di" => $mm_di_init,
                    "mm_join_ip" => $this->common->getIpAddr(),
                    "alarm_chat" => $alarm["alarm_chat"],
                    "alarm_resume" => $alarm["alarm_resume"],
                    "alarm_fav" => $alarm["alarm_fav"],
                    "alarm_adv" => $alarm["alarm_adv"],
                    "alarm_deny_yn" => $alarm["alarm_deny_yn"],
                    "alarm_deny_yoil" => "",
                    "alarm_deny_stime" => "",
                    "alarm_deny_etime" => "",
                    "mm_agree_service" => $agree1,
                    "mm_agree_privacy" => $agree2,
                    "mm_agree_location" => $agree3,
                    "mm_agree_privget" => $agree4,
                    "mm_agree_ad" => $agree5

                ];

                if (!empty($step_sns)) {
                    $arr_mem["mm_join_type"] = $step_sns["join_type"];
                    $arr_mem["mm_join_key"] = $step_sns["join_key"];
                    $arr_mem["mm_id"] = strtolower($step_sns["join_type"]) . "_" . $step_sns["join_key"];
                    $arr_mem["mm_ci"] = $arr_mem["mm_id"];

                    // SNS 정보로 덮어쓰기 (이미 초기값에서 설정했지만, 재확인)
                    if (!empty($step_sns["username"])) {
                        $arr_mem["mm_name"] = $step_sns["username"];
                    } else if (empty($arr_mem["mm_name"])) {
                        $arr_mem["mm_name"] = $arr_mem["mm_id"];
                    }

                    if (!empty($step_sns["phonenum"])) {
                        $arr_mem["mm_phone"] = $step_sns["phonenum"];
                    } else if (empty($arr_mem["mm_phone"])) {
                        $arr_mem["mm_phone"] = $arr_mem["mm_id"];
                    }

                    // 성별 변환: 카카오의 경우 MALE/FEMALE -> 남/여
                    if (!empty($step_sns["gender"])) {
                        if ($step_sns["gender"] == "MALE") {
                            $arr_mem["mm_sex"] = "남";
                        } else if ($step_sns["gender"] == "FEMALE") {
                            $arr_mem["mm_sex"] = "여";
                        } else if ($step_sns["gender"] == "남" || $step_sns["gender"] == "여") {
                            $arr_mem["mm_sex"] = $step_sns["gender"];
                        } else {
                            $arr_mem["mm_sex"] = $step_sns["gender"]; // 기타 값은 그대로 사용
                        }
                    } else if (empty($arr_mem["mm_sex"])) {
                        $arr_mem["mm_sex"] = "X";
                    }

                    // mm_birth: SNS의 birthyear와 birthday 합치기 (YYYYMMDD 형식)
                    // birthday는 "MMDD" 또는 "MM-DD" 형식일 수 있으므로 하이픈 제거
                    // 카카오: birthyear와 birthday 모두 제공 가능
                    // 네이버: birthyear는 제공함, birthday는 제공하지 않음 (null)
                    // 네이버의 경우 birthyear만 있으면 YYYY0000 형식으로 저장됨
                    if (!empty($step_sns["birthyear"])) {
                        if (!empty($step_sns["birthday"])) {
                            // birthyear와 birthday 모두 있는 경우 (카카오)
                            $birthday_clean = str_replace("-", "", $step_sns["birthday"]); // 하이픈 제거
                            $arr_mem["mm_birth"] = $step_sns["birthyear"] . $birthday_clean;
                        } else {
                            // birthyear만 있는 경우
                            // 생년만 저장 (YYYY0000 형식)
                            $arr_mem["mm_birth"] = $step_sns["birthyear"] . "0101";
                        }
                    } else {
                        // birthyear가 없는 경우 (네이버: 출생연도 제공 안 함)
                        // birthday만 있어도 YYYYMMDD 형식을 만들 수 없으므로 빈 문자열로 저장
                        $arr_mem["mm_birth"] = "";
                    }

                    if (empty($arr_mem["mm_di"])) {
                        $arr_mem["mm_di"] = $arr_mem["mm_id"];
                    }

                    if (empty($arr_mem["mm_nation"])) {
                        $arr_mem["mm_nation"] = "";
                    }

                    // 성별 정보는 SNS에서 가져온 값으로 덮어쓰기
                    // 성별 변환: 카카오의 경우 MALE/FEMALE -> 남/여
                    if ($arr_mem["mm_sex"] == "X" && $step_sns["gender"] != "") {
                        if ($step_sns["gender"] == "MALE") {
                            $arr_mem["mm_sex"] = "남";
                        } else if ($step_sns["gender"] == "FEMALE") {
                            $arr_mem["mm_sex"] = "여";
                        } else if ($step_sns["gender"] == "남" || $step_sns["gender"] == "여") {
                            $arr_mem["mm_sex"] = $step_sns["gender"];
                        } else {
                            $arr_mem["mm_sex"] = $step_sns["gender"]; // 기타 값은 그대로 사용
                        }
                    }
                } else {
                    $arr_mem["mm_join_type"] = "PASS";
                    $arr_mem["mm_join_key"] = "";
                }

                // 가입 직전 확인: 15일 이내 탈퇴한 전화번호·DI·SNS계정이면 차단, 15일 지난 탈퇴 행은 mm_id/SNS키 충돌 정리
                $join_check = $this->member_model->prepareJoinIdentity($arr_mem);
                if ($join_check["code"] != "00") {
                    $this->db->trans_rollback();
                    json_return($join_check["code"], $join_check["msg"]);
                    exit;
                }

                // 기업회원 포함 모든 가입 경로: 생년월일은 출생연도 4자리만 저장 (SNS 원본 월일은 st_member_kakao_birth에만 보관)
                $arr_mem["mm_birth"] = maskBirthToYear($arr_mem["mm_birth"]);
                $result_join = $this->member_model->insertMember($arr_mem);

                if ($result_join["code"] != "00") {
                    $this->db->trans_rollback();
                    return json_return("91", "[01]회원가입시 오류가 발생하였습니다.");
                }

                // mm_idx NULL 체크 (INSERT ID 생성 실패 시)
                if (empty($result_join["key"])) {
                    $this->db->trans_rollback();
                    return json_return("91", "[01]회원 ID 생성에 실패했습니다. 다시 시도해주세요.");
                }

                $mm_idx = $result_join["key"];

                // 카카오 생년월일 원본은 st_member_kakao_birth에 그대로 보관 (저장 실패 시 가입 롤백)
                if (!$this->saveKakaoBirthOriginal($mm_idx, $step_sns)) {
                    $this->db->trans_rollback();
                    json_return("91", "[01]회원가입시 오류가 발생하였습니다.");
                    exit;
                }

                # 토큰정보 연동
                if ($alarm["uuid"] != "") {
                    $this->member_model->setMemberDevice(["mm_idx" => $result_join["key"]], ["uuid" => $alarm["uuid"]]);
                }

                // SNS 가입 시 $arr_mem["mm_birth"] 사용, 일반 가입 시 $step_auth["mm_birth"] 사용
                $birth_for_age = !empty($step_sns) ? $arr_mem["mm_birth"] : (isset($step_auth["mm_birth"]) ? $step_auth["mm_birth"] : "");
                $ma_age = getKoreanAge($birth_for_age);
                $arr_mem_info = [
                    "mm_idx" => $mm_idx,
                    "ma_age" => $ma_age,
                ];

                $result_info = $this->member_model->insertMemberInfo($arr_mem_info);
                if ($result_info["code"] != "00") {
                    $this->db->trans_rollback();
                    return json_return("93", "[03]회원가입시 오류가 발생하였습니다.");
                }

                # 포인트 추가
                $pay_point = 10000;
                $insert = [
                    "mm_idx" => $mm_idx,
                    "o_num" => "",
                    "pm_idx" => 0,
                    "pt_type" => "JOIN",
                    "pl_type" => "plus",
                    "pl_point" => $pay_point,
                    "pl_last_point" => $pay_point,
                    "pl_desc" => "회원가입 포인트 지급(10,000P)",
                    "reg_id" => "system",
                ];
                $result_point = $this->site_model->insertPointList($insert);

                #회원 정보 수정
                $this->member_model->updateMember(["mm_point" => $pay_point], ["mm_idx" => $mm_idx]);

                # 회원정보 조회
                $mem_info = $this->member_model->getMember(["mm_idx" => $mm_idx]); // 방금 가입한 행 (mm_id 중복 행 대비 mm_idx로 조회)

                $this->user->setUser([
                    "mm_idx" => $mem_info["mm_idx"],
                    "mm_id" => $mem_info["mm_id"],
                    "mm_point" => $mem_info["mm_point"],
                    "mm_name" => get_member_display_name($mem_info),
                    "mm_type" => $mem_info["mm_type"],
                    "mm_join_type" => $mem_info["mm_join_type"],
                    "ad_addr" => isset($step4_info["ad_addr"]) ? $step4_info["ad_addr"] : "",
                    "ad_gps_x" => isset($step4_info["ad_gps_x"]) ? $step4_info["ad_gps_x"] : "",
                    "ad_gps_y" => isset($step4_info["ad_gps_y"]) ? $step4_info["ad_gps_y"] : "",
                    "mm_sex" => $mem_info["mm_sex"],
                ]);

                # 접속 처리
                $this->member_model->updatemember(["last_login_dt" => get_today()], ["mm_id" => $arr_mem["mm_id"]]);

                # 로그인 성공 시 해당 사용자의 모든 디바이스 중 토큰이 있는 경우 push_yn을 'Y'로 활성화
                $sql = "UPDATE st_member_device 
                        SET push_yn = 'Y', up_dt = NOW() 
                        WHERE mm_idx = ? AND token IS NOT NULL AND token != ''";
                $this->db->query($sql, [$mem_info["mm_idx"]]);

                # 완료 로그
                $this->site_model->setSiteLog(
                    [
                        "session_id" => session_id(),
                        "sl_type" => "JOIN_COMP",
                        "sl_step" => "가입완료",
                        "sl_txt" => ""
                    ],
                    [
                        "session_id" => session_id(),
                        "sl_type" => "JOIN_COMP",
                        "sl_step" => "가입완료",
                        "sl_status" => "Y"
                    ]
                );

                # 로그 업데이트
                $this->site_model->updateSiteLog(["sl_status" => "N", "mm_idx" => $mem_info["mm_idx"]], ["session_id" => session_id()]);

                # 몽고 디비 추가
                // 커밋 전에 실행하므로 실패 시 롤백한다. 예외를 방치하면 PHP 치명 오류(500)가 나고 로그인 세션만 남는다.
                try {
                                    } catch (Exception $e) {
                    error_log("[join_complete_proc COMP-PART] MongoDB 회원 등록 실패: " . $e->getMessage());
                    $this->db->trans_rollback();
                    // 롤백된 회원 행을 가리키는 로그인 세션 제거
                    $this->user->clearLoginSession();
                    return json_return("94", "회원 정보 연동 중 일시적인 오류가 발생했습니다. 잠시 후 다시 시도해주세요.");
                }

                $this->db->trans_commit();

                return json_return("00", "회원가입 완료", ["mm_id" => $arr_mem["mm_id"]]);
            }
        }
    }

    // 웹 회원가입 step3 — 제거됨 (step2로 이전, join_wmem_step3.php 파일 삭제)
    // function join_wmem_step3() {
    // 기존 코드 주석 처리됨
    /*
    function join_wmem_step3()
    {
        # 데이터 추가.
        $ma_work = input_post("ma_work", "");
        $ma_price_type = input_post("ma_price_type", "");
        $ma_work_type = input_post("ma_work_type", "");
        $ma_week = input_post("ma_week", "");
        $ma_week_yn = input_post("ma_week_yn", "");
        $ma_work_dt = input_post("ma_work_dt", "");
        $ma_edu = input_post("ma_edu", "");
        $ma_my_type = input_post("ma_my_type", "");
        $ma_desc = input_post("ma_desc", "");
        $arr_certi = input_post("arr_certi", "");
        $arr_career = input_post("arr_career", "");


        # 기존 등록 이미지 있으면 삭제
        $log_info = $this->site_model->getSiteLog(
            ["session_id" => session_id(), "sl_type" => "JOIN_MEM", "sl_step" => "스텝4_4"]
        );

        if ($log_info != null) {
            try {
                $json_info = json_decode($log_info["sl_txt"], true);
                file_remove($json_info["mm_img1"]);
                file_remove($json_info["mm_img2"]);
                file_remove($json_info["mm_img3"]);
                file_remove($json_info["mm_img4"]);
                file_remove($json_info["mm_img5"]);
            } catch (Exception $ex) {
            }
        }

        # 이미지 처리.
        $mm_img1 = $this->common->img_upload_resize_url("member", "mm_img1", 1200);
        $mm_img2 = $this->common->img_upload_resize_url("member", "mm_img2", 1200);
        $mm_img3 = $this->common->img_upload_resize_url("member", "mm_img3", 1200);
        $mm_img4 = $this->common->img_upload_resize_url("member", "mm_img4", 1200);
        $mm_img5 = $this->common->img_upload_resize_url("member", "mm_img5", 1200);
        $mm_thumb = $this->common->img_upload_resize_url("member", "mm_img1", 600);

        #로그 생성
        $sl_txt = [
            "ma_work" => $ma_work,
            "ma_price_type" => $ma_price_type,
            "ma_work_type" => $ma_work_type,
            "ma_week_yn" => $ma_week_yn,
            "ma_week" => $ma_week
        ];

        $this->site_model->setSiteLog(
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_MEM",
                "sl_step" => "스텝4_1",
                "sl_txt" => json_encode($sl_txt, JSON_UNESCAPED_UNICODE)
            ],
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_MEM",
                "sl_step" => "스텝4_1",
                "sl_status" => "Y"
            ]
        );

        #로그 생성
        $sl_txt = [
            "ma_edu" => $ma_edu,
            "ma_work_dt" => $ma_work_dt
        ];

        $this->site_model->setSiteLog(
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_MEM",
                "sl_step" => "스텝4_2",
                "sl_txt" => json_encode($sl_txt, JSON_UNESCAPED_UNICODE)
            ],
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_MEM",
                "sl_step" => "스텝4_2",
                "sl_status" => "Y"
            ]
        );

        #로그 생성
        $sl_txt = [
            "arr_career" => $arr_career,
            "ma_my_type" => $ma_my_type
        ];

        $this->site_model->setSiteLog(
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_MEM",
                "sl_step" => "스텝4_3",
                "sl_txt" => json_encode($sl_txt, JSON_UNESCAPED_UNICODE)
            ],
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_MEM",
                "sl_step" => "스텝4_3",
                "sl_status" => "Y"
            ]
        );

        #로그 생성
        $sl_txt = [
            "arr_certi" => $arr_certi,
            "ma_desc" => $ma_desc,
            "mm_img1" => $mm_img1,
            "mm_img2" => $mm_img2,
            "mm_img3" => $mm_img3,
            "mm_img4" => $mm_img4,
            "mm_img5" => $mm_img5,
            "mm_thumb" => $mm_thumb,
        ];

        $this->site_model->setSiteLog(
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_MEM",
                "sl_step" => "스텝4_4",
                "sl_txt" => json_encode($sl_txt, JSON_UNESCAPED_UNICODE)
            ],
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_MEM",
                "sl_step" => "스텝4_4",
                "sl_status" => "Y"
            ]
        );

        # 전체 등록 파일 조회 후 리턴
        $return_data = [];
        $list = $this->site_model->getSiteLogList(
            ["session_id" => session_id(), "sl_type" => "JOIN_MEM", "sl_status" => "Y"]
        );

        if ($list == null) {
            json_return("10", "등록 데이터가 존재하지 않습니다.", $list);
        }

        $step_auth = $this->site_model->getStepData($list, "본인인증");
        $step1_info = $this->site_model->getStepData($list, "스텝1");
        $step2_info = $this->site_model->getStepData($list, "스텝2");
        $step4_1_info = $this->site_model->getStepData($list, "스텝4_1");
        $step4_2_info = $this->site_model->getStepData($list, "스텝4_2");
        $step4_3_info = $this->site_model->getStepData($list, "스텝4_3");
        $step4_4_info = $this->site_model->getStepData($list, "스텝4_4");

        $arr_mem = [
            "mm_name" => $step_auth["mm_name"],
            "mm_sex" => $step_auth["mm_sex"],
            "mm_nation" => $step_auth["mm_nation"],
            "mm_birth" => $step_auth["mm_birth"],
            "mm_phone" => $step_auth["mm_phone"],
            //"mm_ci"=>$step_auth["mm_ci"],
            //"mm_di"=>$step_auth["mm_di"],
            "mm_id" => $step1_info["mm_id"],
            //"mm_pwd"=>$step1_info["mm_pwd"],
            //"mm_gps_x"=>$step2_info["mm_gps_x"],
            //"mm_gps_y"=>$step2_info["mm_gps_y"],
            "mm_zipcode" => $step2_info["mm_zipcode"],
            "mm_doro" => $step2_info["mm_doro"],
            "mm_jibun" => $step2_info["mm_jibun"],
            "ad_addr" => $step2_info["ad_addr"],
            "ma_work" => $step4_1_info["ma_work"],
            "ma_work_img" => getWorkingImg(arr_implode(",", $step4_1_info["ma_work"])),
            "ma_price_type" => $step4_1_info["ma_price_type"],
            "ma_work_type" => $step4_1_info["ma_work_type"],
            "ma_week_yn" => $step4_1_info["ma_week_yn"],
            "ma_week" => $step4_1_info["ma_week"],
            "ma_edu" => $step4_2_info["ma_edu"],
            "ma_work_dt" => substr($step4_2_info["ma_work_dt"], 0, 10),
            "ma_work_dt_yoil" => get_yoil($step4_2_info["ma_work_dt"]),
            "arr_career" => $step4_3_info["arr_career"],
            "ma_my_type" => $step4_3_info["ma_my_type"],
            "arr_certi" => $step4_4_info["arr_certi"],
            "ma_desc" => $step4_4_info["ma_desc"],
            "mm_img1" => $step4_4_info["mm_img1"],
            "mm_img2" => $step4_4_info["mm_img2"],
            "mm_img3" => $step4_4_info["mm_img3"],
            "mm_img4" => $step4_4_info["mm_img4"],
            "mm_img5" => $step4_4_info["mm_img5"],
        ];

        json_return("00", "처리완료", $arr_mem);
    }
    */
    // } — 함수 주석 끝

    function join_wcomp_step4()
    {
        $ma_work = input_post("ma_work", "");
        $ma_price_type = input_post("ma_price_type", "");
        $ma_work_type = input_post("ma_work_type", "");
        $ma_week_yn = input_post("ma_week_yn", "N");
        $ma_week_yn = ($ma_week_yn == "" ? "N" : $ma_week_yn);
        $ma_week = input_post("ma_week", "");
        $ma_sex = input_post("ma_sex", "");
        $ma_sage = input_post("ma_sage", "");
        $ma_eage = input_post("ma_eage", "");
        $ma_life_type = input_post("ma_life_type", "");
        $ma_nation = input_post("ma_nation", "");
        $ma_edu = input_post("ma_edu", "");

        # 데이터 검증
        if ($ma_work == "") {
            json_return("99", "희망업무 선택이 확인되지 않습니다.");
        }

        if ($ma_price_type == "") {
            json_return("99", "희망급여 선택이 확인되지 않습니다.");
        }

        if ($ma_work_type == "") {
            json_return("99", "근무형태 선택이 확인되지 않습니다.");
        }

        if ($ma_week_yn == "N" && $ma_week == "") {
            json_return("99", "근무요일 선택이 확인되지 않습니다.");
        }

        if ($ma_sex == "") {
            json_return("99", "희망성별이 선택이 확인되지 않습니다.");
        }

        # 기존 등록 이미지 있으면 삭제
        $log_info = $this->site_model->getSiteLog(
            ["session_id" => session_id(), "sl_type" => "JOIN_COMP", "sl_step" => "스텝6"]
        );

        if ($log_info != null) {
            try {
                $json_info = json_decode($log_info["sl_txt"], true);
                file_remove($json_info["mm_img1"]);
            } catch (Exception $ex) {
            }
        }

        # 이미지 처리.
        $mm_img1 = $this->common->img_upload_resize_url("member", "mm_img1", 1200);
        $mm_thumb = $this->common->img_upload_resize_url("member", "mm_img1", 600);

        #로그 생성
        $sl_txt = [
            "ma_work" => $ma_work,
            "ma_price_type" => $ma_price_type,
            "ma_work_type" => $ma_work_type,
            "ma_week_yn" => $ma_week_yn,
            "ma_week" => $ma_week,
            "ma_sex" => $ma_sex,
            "ma_sage" => $ma_sage,
            "ma_eage" => $ma_eage,
            "ma_life_type" => $ma_life_type,
            "ma_nation" => $ma_nation,
            "ma_edu" => $ma_edu,
            "mm_img1" => $mm_img1,
            "mm_thumb" => $mm_thumb
        ];

        $this->site_model->setSiteLog(
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_COMP",
                "sl_step" => "스텝6",
                "sl_txt" => json_encode($sl_txt, JSON_UNESCAPED_UNICODE)
            ],
            [
                "session_id" => session_id(),
                "sl_type" => "JOIN_COMP",
                "sl_step" => "스텝6",
                "sl_status" => "Y"
            ]
        );

        # 전체 등록 파일 조회 후 리턴
        $return_data = [];
        $list = $this->site_model->getSiteLogList(
            ["session_id" => session_id(), "sl_type" => "JOIN_COMP", "sl_status" => "Y"]
        );

        if ($list == null) {
            json_return("10", "등록 데이터가 존재하지 않습니다.", $list);
        }

        $step_sns = $this->site_model->getStepTempData("JOIN", "SNS");
        $step_auth = $this->site_model->getStepData($list, "본인인증");
        $step1_info = $this->site_model->getStepData($list, "스텝1");
        $step2_info = $this->site_model->getStepData($list, "스텝2");
        $step3_info = $this->site_model->getStepData($list, "스텝3");
        $step4_info = $this->site_model->getStepData($list, "스텝4");
        $step5_info = $this->site_model->getStepData($list, "스텝5");
        $step6_info = $this->site_model->getStepData($list, "스텝6");

        // SNS 회원가입인지 일반 회원가입인지에 따라 데이터 분기 처리
        if (!empty($step_sns)) {
            // SNS 회원가입: SNS 정보 사용
            $mm_name = !empty($step_sns["username"]) ? $step_sns["username"] : "";
            $mm_phone = !empty($step_sns["phonenum"]) ? $step_sns["phonenum"] : "";
            // 성별 변환: 카카오의 경우 MALE/FEMALE -> 남/여
            $mm_sex = "";
            if (!empty($step_sns["gender"])) {
                if ($step_sns["gender"] == "MALE") {
                    $mm_sex = "남";
                } else if ($step_sns["gender"] == "FEMALE") {
                    $mm_sex = "여";
                } else if ($step_sns["gender"] == "남" || $step_sns["gender"] == "여") {
                    $mm_sex = $step_sns["gender"];
                }
            }
            // SNS의 birthyear와 birthday를 YYYYMMDD 형식으로 변환
            // birthday는 "MMDD" 또는 "MM-DD" 형식일 수 있으므로 하이픈 제거
            // 카카오: birthyear와 birthday 모두 제공 가능
            // 네이버: birthyear는 제공함, birthday는 제공하지 않음 (null)
            // 네이버의 경우 birthyear만 있으면 YYYY0000 형식으로 저장됨
            $mm_birth = "";
            if (!empty($step_sns["birthyear"])) {
                if (!empty($step_sns["birthday"])) {
                    // birthyear와 birthday 모두 있는 경우 (카카오)
                    $birthday_clean = str_replace("-", "", $step_sns["birthday"]); // 하이픈 제거
                    $mm_birth = $step_sns["birthyear"] . $birthday_clean;
                } else {
                    // birthyear만 있는 경우
                    // 생년만 저장 (YYYY0000 형식)
                    $mm_birth = $step_sns["birthyear"] . "0101";
                }
            } else {
                // birthyear가 없는 경우
                // birthday만 있어도 YYYYMMDD 형식을 만들 수 없으므로 빈 문자열로 저장
            }
            $mm_nation = "";
        } else {
            // 일반 회원가입: 본인인증 정보 사용
            $mm_name = isset($step_auth["mm_name"]) ? $step_auth["mm_name"] : "";
            $mm_phone = isset($step_auth["mm_phone"]) ? $step_auth["mm_phone"] : "";
            $mm_sex = isset($step_auth["mm_sex"]) ? $step_auth["mm_sex"] : "";
            $mm_birth = isset($step_auth["mm_birth"]) ? $step_auth["mm_birth"] : "";
            $mm_nation = isset($step_auth["mm_nation"]) ? $step_auth["mm_nation"] : "";
        }

        $arr_mem = [
            "mm_name" => $mm_name,
            "mm_sex" => $mm_sex,
            "mm_nation" => $mm_nation,
            "mm_birth" => $mm_birth,
            "mm_phone" => $mm_phone,
            "mm_id" => $step3_info["mm_id"],
            "mm_comp_type" => $step2_info["mm_comp_type"],
            "mm_comp_name" => $step2_info["mm_comp_name"],
            "mm_comp_num" => $step2_info["mm_comp_num"],
            "mm_zipcode" => $step4_info["mm_zipcode"],
            "mm_doro" => $step4_info["mm_doro"],
            "mm_jibun" => $step4_info["mm_jibun"],
            "ma_work" => $step6_info["ma_work"],
            "ma_work_img" => getWorkingImg(arr_implode(",", $step6_info["ma_work"])),
            "ma_price_type" => $step6_info["ma_price_type"],
            "ma_work_type" => $step6_info["ma_work_type"],
            "ma_week_yn" => $step6_info["ma_week_yn"],
            "ma_week" => $step6_info["ma_week"],
            "ma_sage" => $step6_info["ma_sage"],
            "ma_eage" => $step6_info["ma_eage"],
            "ma_sex" => $step6_info["ma_sex"],
            "ma_life_type" => $step6_info["ma_life_type"],
            "ma_nation" => $step6_info["ma_nation"],
            "ma_edu" => $step6_info["ma_edu"],
            "mm_img1" => $step6_info["mm_img1"],
        ];

        json_return("00", "처리완료", $arr_mem);
    }


    /**
     * 간편로그인 로그인 시 전화번호로 기존 회원 존재 여부 확인 (로그인용)
     * @param string $phone 전화번호
     * @return array ["is_duplicate" => bool, "message" => string]
     */
    private function checkDuplicatePhoneForSnsLogin($phone)
    {
        // 공통 함수 사용
        return checkDuplicatePhoneForSns($phone);
    }

    /**
     * 간편로그인 회원가입 시 전화번호로 기존 회원 존재 여부 확인
     * @param string $phone 전화번호
     * @return bool 중복이 있으면 true 반환하고 에러 메시지 반환, 없으면 false
     */
    private function checkDuplicatePhoneForSns($phone)
    {
        // 공통 함수 사용
        $result = checkDuplicatePhoneForSns($phone);

        if ($result["is_duplicate"]) {
            $this->db->trans_rollback();
            json_return("90", $result["message"]);
            return true;
        }

        return false;
    }

    /**
     * 최근 로그인 타입을 세션에 저장
     */
    /**
     * 최근 로그인 타입을 세션에 저장 (쿠키로도 저장해 로그아웃 후에도 유지)
     */
    public function set_last_login_type()
    {
        $login_type = $this->input->post('login_type');

        // 세션 + 쿠키 저장은 공통 헬퍼로 처리 (허용 목록 검증 포함)
        if (save_last_login_type($login_type)) {
            session_write_close();
            json_return("00", "success");
        } else {
            json_return("99", "invalid login type");
        }
    }
}
