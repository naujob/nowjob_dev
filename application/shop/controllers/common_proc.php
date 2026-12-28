<?php
class Common_proc extends CI_Controller
{
	function __construct()
	{
		parent::__construct();

		$this->load->model('sitemodel', 'site_model');
		$this->load->model('membermodel', 'member_model');
		$this->load->model('settingmodel', 'setting_model');
		$this->load->model('commonmodel', 'common_model');
		$this->load->model('admodel', 'ad_model');
		$this->load->model('keywordmodel', 'keyword_model');

		$this->load->library('user');
		$this->load->library('common');
	}

	/**
	 * 토큰 전송 로그 기록 (클라이언트에서 호출)
	 */
	function log_token_send()
	{
		json_return("00", "로그 기록 완료");
	}

	/**
	 * 웹뷰 디버그 로깅 함수 (사용 종료)
	 */
	function log_webview_debug()
	{
		// 호출은 허용하되 더 이상 파일 기록은 하지 않음
		json_return("00", "로그 기록 완료");
	}

	/**
	 * QuickInfo 적용하기 로그 (사용 종료)
	 */
	function log_quickinfo_apply()
	{
		// 호출은 허용하되 더 이상 파일 기록은 하지 않음
		json_return("00", "로그 기록 완료");
	}


	/**
	 * 검색 팝업에서 한 검색어를 인기 검색어 집계용으로 저장
	 *
	 * 용도: 모바일 목록(채용·인재)의 검색 팝업에서 사용자가 검색을 실행했을 때 검색어를 남긴다.
	 * 호출: keyword_search_popup.php 의 logKeyword() (navigator.sendBeacon, 응답을 기다리지 않음)
	 * 저장: 날짜별 (검색어, 화면) 줄의 검색 횟수만 올린다(st_search_keyword_daily). 회원 정보는 남기지 않는다.
	 *
	 * @return void
	 */
	function search_keyword_log()
	{
		$keyword = trim((string) input_post("keyword", ""));
		$page = input_post("page", "job") === "resume" ? "resume" : "job";

		// 검색어는 50자까지만 저장한다 (테이블 컬럼 길이와 맞춤)
		$keyword = mb_substr($keyword, 0, 50, "UTF-8");
		if ($keyword !== "") {
			$this->keyword_model->insertSearchKeyword($keyword, $page);
		}

		json_return("00", "성공");
	}

	/**
	 * UUID 및 FCM 토큰 등록
	 *
	 * 용도: 기기 UUID와 푸시/마케팅 동의값을 저장하고 md_step2='Y'(동의 절차 완료) 도장을 찍는다.
	 * 호출: /home/splash 뷰의 setUUid() (splash.php)
	 * 주의: md_step2를 기록하는 유일한 지점이다. 여기가 호출되지 않으면
	 *       splash가 매 실행 grant(권한 요청) 경로를 반복하게 된다.
	 *
	 * @return void
	 */
	function set_uuid()
	{
		$uuid = input_post("uuid", "");
		$push_yn = input_post("push_yn", "N");
		$marketing_yn = input_post("marketing_yn", "N");
		$token = input_post("token", ""); // FCM 토큰 추가

		if ($uuid != "") {
			$info = [
				"uuid" => $uuid,
				"md_step2" => "Y",
			];

			// 동의값은 '올리기'만 하고 '내리지'는 않는다.
			// 모바일 splash는 동의 UI가 없어 항상 'N'을 보내므로, 그 값을 저장하면
			// 앱이 update_token으로 기록한 실제 수신 상태를 덮어쓴다(요청 도착 순서로 값이 뒤집힘).
			// 반면 웹 splash에는 동의 팝업이 남아 있어 'Y'는 사용자의 명시적 동의이므로 저장한다.
			// 'N'으로 내리는 것은 실제 상태를 아는 update_token만 할 수 있다.
			if ($push_yn == "Y") {
				$info["push_yn"] = "Y";
			}
			if ($marketing_yn == "Y") {
				$info["marketing_yn"] = "Y";
			}

			// FCM 토큰이 있으면 함께 저장
			if ($token != "") {
				$info["token"] = $token;
			}

			$result = $this->member_model->setMemberDevice($info, ["uuid" => $uuid]);

		}

		json_return("00", "성공");
	}

	/**
	 * 테스트용 FCM 토큰 등록 (현재 미사용)
	 * 
	 * 용도: 로그인 없이 FCM 토큰을 테스트로 등록하는 함수
	 * 상태: 로그 분석 결과 실제 호출되지 않음
	 * 
	 * @return void
	 */
	function test_token()
	{
		$token = input_post("token", "");
		$uuid = input_post("uuid", "");

		if ($token == "") {
			json_return("90", "FCM 토큰이 필요합니다.");
			return;
		}

		if ($uuid == "") {
			json_return("90", "UUID가 필요합니다.");
			return;
		}

		try {
			// MySQL에 토큰 저장
			$info = [
				"token" => $token,
				"push_yn" => "Y",
				"up_dt" => date('Y-m-d H:i:s')
			];
			$result = $this->member_model->setMemberDevice($info, ["uuid" => $uuid]);

			if ($result) {
				json_return("00", "테스트 FCM 토큰이 성공적으로 등록되었습니다.");
			} else {
				json_return("90", "테스트 FCM 토큰 등록에 실패했습니다.");
			}
		} catch (Exception $e) {
			json_return("90", "테스트 FCM 토큰 등록 중 오류가 발생했습니다.");
		}
	}

	/**
	 * FCM 토큰 등록/갱신 (실제 사용 중)
	 * 
	 * 용도: 안드로이드/iOS 네이티브 앱에서 FCM 토큰을 서버에 등록/갱신하는 함수
	 * 호출: 네이티브 앱이 직접 HTTP API로 호출 (웹뷰 거치지 않음)
	 * 처리:
	 *   - MySQL st_member_device 테이블에 토큰 저장
	 *   - Socket.IO 서버에도 토큰 전송
	 * 
	 * @return void
	 */
	function update_token()
	{
		// 세션 강제 시작 (앱에서 세션 문제 해결)
		if (session_status() == PHP_SESSION_NONE) {
			session_start();
		}

		// User 객체가 없으면 다시 로드 시도
		if (!isset($this->user) || !is_object($this->user)) {
			$this->load->library('user');
		}

		// User 객체 초기화 상태 확인
		$user_object_exists = isset($this->user) && is_object($this->user);
		$is_login_result = $user_object_exists ? $this->user->isLogin() : 'user_object_not_found';
		$mm_idx = $user_object_exists ? $this->user->getUserIdx() : -999;

		$token = input_post("token", "");
		$uuid = input_post("uuid", "");
		$app_mm_idx = input_post("mm_idx", 0);

		// 앱이 보낸 실제 알림 수신 상태(OS 알림 권한 기준).
		// 구버전 앱은 이 값을 보내지 않으므로, 없으면 기존 동작('Y')을 유지해 호환성을 지킨다.
		$post_push_yn = input_post("push_yn", "");
		$push_yn = ($post_push_yn == "Y" || $post_push_yn == "N") ? $post_push_yn : "Y";

		// OS 타입 감지 (iOS/Android)
		$os_type = "";
		$headers = apache_request_headers();
		if (get_app_os_type() !== '') {
			$os_type = get_app_os_type();
		} else {
			// User-Agent로 OS 타입 감지
			$user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
			if (preg_match('/nowjobswift|CFNetwork|Darwin/i', $user_agent) || preg_match('/\b(iPhone|iPad|iPod)\b/i', $user_agent)) {
				$os_type = 'ios';
			} else if (preg_match('/NowJobApp_Android|Android/i', $user_agent)) {
				$os_type = 'android';
			}
		}

		// 세션 정보 확인
		$session_user_info = $this->common->getSession("USER_INFO");

		// 앱에서는 UUID로 사용자 찾기 (세션 의존하지 않음)
		if ($uuid != "") {
			$device_info = $this->member_model->getMemberDevice(["uuid" => $uuid]);

			if ($device_info && $device_info["mm_idx"] > 0) {
				$mm_idx = $device_info["mm_idx"];
			} else {
				// UUID로 사용자를 찾을 수 없으면 현재 로그인한 사용자에게 연결
				if ($session_user_info && isset($session_user_info["mm_idx"]) && $session_user_info["mm_idx"] > 0) {
					$mm_idx = $session_user_info["mm_idx"];

					// UUID를 현재 사용자에게 연결
					$update_data = [
						"mm_idx" => $mm_idx,
						"push_yn" => $push_yn,
						"up_dt" => date('Y-m-d H:i:s')
					];
					$update_result = $this->member_model->setMemberDevice($update_data, ["uuid" => $uuid]);
				} else {
					// 세션에서 사용자 정보를 가져올 수 없으면, 앱에서 전송한 사용자 정보를 사용
					$app_mm_idx = input_post("mm_idx", 0);
					if ($app_mm_idx > 0) {
						$mm_idx = $app_mm_idx;

						// UUID를 앱에서 전송한 사용자에게 연결
						$update_data = [
							"mm_idx" => $mm_idx,
							"push_yn" => $push_yn,
							"up_dt" => date('Y-m-d H:i:s')
						];
						$update_result = $this->member_model->setMemberDevice($update_data, ["uuid" => $uuid]);
					}
				}
			}
		}
		// 세션으로 사용자 찾기 (웹에서만 사용)
		else if ($session_user_info && isset($session_user_info["mm_idx"]) && $session_user_info["mm_idx"] > 0) {
			$mm_idx = $session_user_info["mm_idx"];
		}

		// UUID가 있으면 토큰 업데이트 진행 (로그아웃 상태도 허용)
		if ($mm_idx <= 0 && $uuid == "") {
			json_return("90", "UUID가 필요합니다.");
			return;
		}

		// UUID가 있으면 로그인 상태와 무관하게 토큰 등록 허용
		if ($uuid != "" && $token != "") {
			// UUID로 디바이스 정보 업데이트 (로그인 상태 무관)
			$device_info = $this->member_model->getMemberDevice(["uuid" => $uuid]);
			if ($device_info) {
				// 토큰만 업데이트하고 사용자 연결은 나중에 처리
				$update_data = [
					"token" => $token,
					"push_yn" => $push_yn,
					"up_dt" => date('Y-m-d H:i:s')
				];

				// os_type이 있으면 업데이트 (기존 값이 없거나 변경된 경우)
				if ($os_type != "") {
					$update_data["os_type"] = $os_type;
				}

				// mm_idx 처리: 로그인한 사용자가 토큰을 업데이트할 때 mm_idx = 0인 경우 자동 연결
				if ($device_info["mm_idx"] == 0 && $mm_idx > 0) {
					// 로그인한 사용자가 mm_idx = 0인 디바이스를 업데이트하면 자동 연결
					$update_data["mm_idx"] = $mm_idx;
				} else if ($device_info["mm_idx"] == 0) {
					// 로그인하지 않은 경우 그대로 0 유지
					$update_data["mm_idx"] = 0;
				} else {
					// 기존 사용자와 연결 유지
					$update_data["mm_idx"] = $device_info["mm_idx"];
				}

				$result = $this->member_model->setMemberDevice($update_data, ["uuid" => $uuid]);


				json_return("00", "FCM 토큰이 성공적으로 등록되었습니다.");
				return;
			} else {
				// 디바이스 정보가 없으면 새로 생성 (iOS/Android 모두 동일하게 처리)
				// 새 디바이스 정보 생성
				$new_device_data = [
					"uuid" => $uuid,
					"token" => $token,
					"push_yn" => $push_yn,
					"mm_idx" => $mm_idx > 0 ? $mm_idx : 0, // 로그인 상태면 mm_idx 설정, 아니면 0
					"reg_dt" => date('Y-m-d H:i:s'),
					"up_dt" => date('Y-m-d H:i:s')
				];

				// os_type이 감지되었으면 저장
				if ($os_type != "") {
					$new_device_data["os_type"] = $os_type;
				}

				$insert_result = $this->member_model->insertMemberDevice($new_device_data);

				if ($insert_result && isset($insert_result['code']) && $insert_result['code'] == '00') {
					json_return("00", "FCM 토큰이 성공적으로 등록되었습니다.");
					return;
				} else {
					// 생성 실패해도 아래 로직으로 계속 진행
				}
			}
		}

		// UUID로 찾은 사용자가 실제로 로그인된 상태인지 확인 (기존 로직 유지)
		$member_info = $this->member_model->getMember(["mm_idx" => $mm_idx]);
		if (!$member_info || $member_info["mm_status"] != "Y") {
			json_return("90", "사용자 정보를 찾을 수 없습니다.");
			return;
		}

		// UUID로 디바이스 정보 업데이트 (로그인된 사용자의 디바이스에 토큰 저장)
		if ($uuid != "") {
			$device_info = $this->member_model->getMemberDevice(["uuid" => $uuid]);
			if ($device_info && $device_info["mm_idx"] == $mm_idx) {
				// 디바이스 확인 완료
			} else if ($device_info && $device_info["mm_idx"] != $mm_idx) {
				// 현재 사용자에게 UUID 재할당
				$this->member_model->setMemberDevice(["mm_idx" => $mm_idx], ["uuid" => $uuid]);
			}
		}

		if ($token == "") {
			json_return("90", "FCM 토큰이 필요합니다.");
			return;
		}

		// FCM 토큰 유효성 검증 (더 관대하게 수정)
		if (strlen($token) < 50) {
			json_return("90", "유효하지 않은 FCM 토큰입니다.");
			return;
		}

		// FCM 토큰 형식 검증 (Firebase FCM 토큰은 보통 163자 이상)
		if (!preg_match('/^[A-Za-z0-9:_-]+$/', $token)) {
			json_return("90", "올바르지 않은 FCM 토큰 형식입니다.");
			return;
		}

		try {
			// 기존 토큰과 중복 확인
			$existing_device = $this->member_model->getMemberDevice(["token" => $token]);
			if ($existing_device && $existing_device["mm_idx"] != $mm_idx) {
				json_return("90", "이미 다른 사용자가 사용 중인 토큰입니다.");
				return;
			}

			// MySQL에 토큰 저장
			$mysql_success = false;
			if ($uuid != "") {
				$info = [
					"token" => $token,
					"push_yn" => $push_yn, // 앱이 보낸 실제 알림 수신 상태(미전송 구버전은 'Y')
					"up_dt" => date('Y-m-d H:i:s')
				];

				// os_type이 있으면 업데이트 (기존 값이 없거나 변경된 경우)
				if ($os_type != "") {
					$info["os_type"] = $os_type;
				}

				$result = $this->member_model->setMemberDevice($info, ["uuid" => $uuid]);
				$mysql_success = $result;
			}

			// 기존 조건식 유지: 회원 정보가 있으면 "저장 성공"으로 본다
			$member_exists = false;
			$mem_info = $this->member_model->getMember(["mm_idx" => $mm_idx]);
			if ($mem_info) {
				$member_exists = true;
			}

			// 채팅 서버(Socket.IO)에 토큰을 알리던 호출은 제거됨(2026-11-23) — 채팅 서버가 꺼져 있으면 응답을 5초씩 기다리게 되므로 삭제

			// 최소 하나라도 성공하면 성공으로 처리
			if ($mysql_success || $member_exists) {
				json_return("00", "FCM 토큰이 성공적으로 등록되었습니다.");
			} else {
				json_return("90", "FCM 토큰 등록에 실패했습니다.");
			}
		} catch (Exception $e) {
			json_return("90", "FCM 토큰 등록 중 오류가 발생했습니다.");
		}
	}

	/**
	 * FCM 토큰을 로그인한 사용자와 연결 (거의 사용되지 않음)
	 * 
	 * 용도: 로그인 전에 등록된 FCM 토큰을 로그인한 사용자(mm_idx)와 연결하는 함수
	 * 상태: 
	 *   - 로그 분석 결과 호출은 되지만 대부분 "FCM 토큰이 없음" 또는 "로그인 필요" 오류로 실패
	 *   - update_token() 함수가 이미 사용자 연결 기능을 포함하고 있어 중복 기능
	 *   - update_token()에서 mm_idx=0인 디바이스를 로그인 사용자에게 자동 연결함 (376-391줄)
	 * 호출: 로그인 성공 후 웹뷰 JavaScript에서 호출 시도 (window.connectFCMTokenToUser)
	 * 
	 * @return void
	 */
	function connect_token_to_user()
	{
		// 세션 강제 시작
		if (session_status() == PHP_SESSION_NONE) {
			session_start();
		}

		// User 객체가 없으면 다시 로드 시도
		if (!isset($this->user) || !is_object($this->user)) {
			$this->load->library('user');
		}

		$uuid = input_post("uuid", "");

		// 로그인 확인
		if ($this->user->isLogin() == false) {
			json_return("90", "로그인이 필요합니다.");
			return;
		}

		if ($uuid == "") {
			json_return("90", "UUID가 필요합니다.");
			return;
		}

		$mm_idx = $this->user->getUserIdx();

		try {
			// UUID로 디바이스 정보 조회
			$device_info = $this->member_model->getMemberDevice(["uuid" => $uuid]);
			if (!$device_info) {
				json_return("90", "디바이스 정보를 찾을 수 없습니다.");
				return;
			}

			// 토큰이 있는지 확인
			if (empty($device_info["token"])) {
				json_return("90", "FCM 토큰이 등록되지 않았습니다.");
				return;
			}

			// UUID를 현재 로그인한 사용자에게 연결 (기존 update_token 로직 활용)
			if ($device_info && $device_info["mm_idx"] == $mm_idx) {
				// 이미 연결되어 있음
			} else if ($device_info && $device_info["mm_idx"] == 0) {
				// mm_idx=0 디바이스를 현재 사용자에게 연결
				// push_yn은 건드리지 않는다 — 기기 연결은 동의 상태를 바꾸는 행위가 아니다
				$update_data = [
					"mm_idx" => $mm_idx,
					"up_dt" => date('Y-m-d H:i:s')
				];
				$result = $this->member_model->setMemberDevice($update_data, ["uuid" => $uuid]);
			} else if ($device_info && $device_info["mm_idx"] != $mm_idx) {
				// 현재 사용자에게 UUID 재할당 (위와 동일하게 push_yn은 유지)
				$update_data = [
					"mm_idx" => $mm_idx,
					"up_dt" => date('Y-m-d H:i:s')
				];
				$result = $this->member_model->setMemberDevice($update_data, ["uuid" => $uuid]);
			} else {
				json_return("90", "디바이스 정보를 찾을 수 없습니다.");
				return;
			}

			json_return("00", "FCM 토큰이 로그인한 사용자와 성공적으로 연결되었습니다.");
		} catch (Exception $e) {
			json_return("90", "FCM 토큰 연결 중 오류가 발생했습니다.");
		}
	}

	/**
	 * FCM 토큰 갱신 및 동기화 (현재 미사용)
	 * 
	 * 용도: 앱에서 주기적으로 FCM 토큰을 갱신하고 MySQL/Socket.IO에 동기화하는 함수
	 * 상태: 로그 분석 결과 실제 호출되지 않음 (update_token으로 대체)
	 * 
	 * @return void
	 */
	function refresh_token()
	{
		$mm_idx = $this->user->getUserIdx();
		$token = input_post("token", "");
		$uuid = input_post("uuid", "");

		// 로그인 확인
		if ($this->user->isLogin() == false) {
			json_return("90", "로그인이 필요합니다.");
			return;
		}

		if ($token == "") {
			json_return("90", "FCM 토큰이 필요합니다.");
			return;
		}

		// FCM 토큰 유효성 검증
		if (strlen($token) < 100) {
			json_return("90", "유효하지 않은 FCM 토큰입니다.");
			return;
		}

		try {
			// 기존 토큰과 비교하여 변경사항 확인
			$existing_device = $this->member_model->getMemberDevice(["uuid" => $uuid]);
			if ($existing_device && $existing_device["token"] == $token) {
				json_return("00", "토큰이 이미 최신 상태입니다.");
				return;
			}

			// 토큰 갱신 (update_token과 동일한 로직)
			$mysql_success = false;
			if ($uuid != "") {
				// 앱이 보낸 실제 알림 수신 상태. 미전송(구버전)이면 기존 동작 'Y' 유지
				$post_push_yn = input_post("push_yn", "");
				$push_yn = ($post_push_yn == "Y" || $post_push_yn == "N") ? $post_push_yn : "Y";

				$info = [
					"token" => $token,
					"push_yn" => $push_yn,
					"up_dt" => date('Y-m-d H:i:s')
				];
				$result = $this->member_model->setMemberDevice($info, ["uuid" => $uuid]);
				$mysql_success = $result;
			}

			// 기존 조건식 유지: 회원 정보가 있으면 "저장 성공"으로 본다
			$member_exists = false;
			$mem_info = $this->member_model->getMember(["mm_idx" => $mm_idx]);
			if ($mem_info) {
				$member_exists = true;
			}

			// 채팅 서버(Socket.IO)에 토큰을 알리던 호출은 제거됨(2026-11-23)

			// 최소 하나라도 성공하면 성공으로 처리
			if ($mysql_success || $member_exists) {
				json_return("00", "FCM 토큰이 성공적으로 갱신되었습니다.");
			} else {
				json_return("90", "FCM 토큰 갱신에 실패했습니다.");
			}
		} catch (Exception $e) {
			json_return("90", "FCM 토큰 갱신 중 오류가 발생했습니다.");
		}
	}

	/**
	 * UUID로 기존 동의 정보 조회
	 *
	 * 용도: 단말 UUID로 저장된 푸시/마케팅 동의 완료 여부를 조회한다.
	 * 호출: /home/splash 뷰의 checkExistingConsent() (splash.php)
	 * 판정: st_member_device.md_step2 == 'Y' 이면 동의 절차 완료(has_consent=true)
	 *
	 * @return void
	 */
	function get_uuid_consent()
	{
		$uuid = input_post("uuid", "");

		if ($uuid != "") {
			$mem_device = $this->member_model->getMemberDevice(["uuid" => $uuid]);

			if ($mem_device != null) {
				// 동의 완료 판정은 md_step2 기준으로 한다.
				// 행 존재만으로 판정하면 splash()가 방금 만든 빈 행 때문에 항상 참이 되어
				// setUUid()/set_uuid가 영영 호출되지 않고 md_step2가 갱신되지 않는다.
				$has_consent = (isset($mem_device["md_step2"]) && $mem_device["md_step2"] == "Y");
				$result = [
					"has_consent" => $has_consent,
					"push_yn" => $mem_device["push_yn"],
					"marketing_yn" => $mem_device["marketing_yn"],
					"md_step2" => $mem_device["md_step2"]
				];
			} else {
				// 동의 정보가 없는 경우
				$result = [
					"has_consent" => false,
					"push_yn" => "N",
					"marketing_yn" => "N",
					"md_step2" => "N"
				];
			}
		} else {
			$result = [
				"has_consent" => false,
				"push_yn" => "N",
				"marketing_yn" => "N",
				"md_step2" => "N"
			];
		}

		json_return("00", "성공", $result);
	}


	# 즐겨찾기 처리
	function bookmark()
	{
		try {
			$bk_type = input_post("bk_type", "");
			$bk_key = input_post("bk_key", "");
			$mm_idx = $this->user->getUserIdx();
			$mm_id = $this->user->getUserId();
			$mm_name = $this->user->getUserName();

			// 로그인 체크
			if ($this->user->isLogin() == false) {
				json_return("10", "로그인후 이용해주세요.");
			}

			// 파라미터 검증
			if (empty($bk_type) || empty($bk_key) || empty($mm_idx)) {
				json_return("90", "필수 파라미터가 누락되었습니다.");
			}

			// 즐겨찾기 처리
			$result = $this->site_model->setBookmark(["bk_type" => $bk_type, "bk_key" => $bk_key, "mm_idx" => $mm_idx]);

			if ($result == "Y") {
				try {
					$book_user_info = $this->site_model->getBookmarkUser(["bk_type" => $bk_type, "bk_key" => $bk_key]);

					if ($book_user_info && !empty($book_user_info["mm_id"])) {
						#####################################################
						# 푸시 발송
						#####################################################
						$temp = $book_user_info;
						$token_list = [];
						$yoil = get_yoil(get_today());
						$time = get_today("H:i");

						$skip = false;
						if (!empty($temp["token"]) && $temp["alarm_deny_yn"] == "Y" && $temp["alarm_deny_yoil"] == $yoil && ($temp["alarm_deny_stime"] < $time && $temp["alarm_deny_etime"] > $time)) {
							$skip = true;
						}

						if ($skip == false && !empty($temp["token"])) {
							$token_list[] = $temp["token"];
						}

						if (!empty($token_list)) {
							$info = [
								"title" => "NowJob 관심등록 알림",
								"body" => $mm_name . "님이 즐겨찾기 등록 했습니다.",
								"img" => "",
								"url" => "",
							];
							$fcm_result = sendFcm($info, $token_list);
						}
						#####################################################
						// 종 모양 알림 등록은 제거됨(2026-11-23) — 소식은 위의 푸시로만 전달
					}
				} catch (Exception $push_error) {
					// 푸시/알림 에러는 무시하고 계속 진행
				}
			}

			json_return("00", "처리완료", ["yn" => $result, "user_name" => $mm_name]);
		} catch (Exception $e) {
			json_return("90", "처리 중 오류가 발생했습니다.");
		}
	}

	function update_alarm_show()
	{
		$user_id = $this->user->getUserId();

		// 종 모양 알림 제거(2026-11-23): 저장소를 쓰지 않는다. 옛 화면이 이 주소를 불러도 오류가 나지 않게 성공만 돌려준다
		json_return("00", "조회성공");
	}

	function get_member_info()
	{
		$mm_idx = $this->user->getUserIdx();

		# 로그인 유무 확인
		if ($this->user->isLogin() == false) {
			json_return("90", "로그인이 필요합니다.");
		}

		$mem_info = $this->member_model->getMember(["mm_idx" => $mm_idx]);

		if ($mem_info == null) {
			json_return("90", "로그인후 이용해주세요.");
		} else {
			json_return("00", "조회 성공", $mem_info);
		}
	}

	// splash 화면에서 로그인 상태 및 회원 유형 확인
	function get_login_status()
	{
		$is_login = $this->user->isLogin();

		if (!$is_login) {
			// 로그인 안됨
			json_return("00", "미로그인", array(
				"is_login" => false,
				"member_type" => null
			));
		} else {
			// 로그인됨 - 회원 유형 확인
			$mm_idx = $this->user->getUserIdx();
			$mem_info = $this->member_model->getMember(["mm_idx" => $mm_idx]);

			if ($mem_info == null) {
				json_return("00", "미로그인", array(
					"is_login" => false,
					"member_type" => null
				));
			} else {
				$member_type = isset($mem_info["mm_type"]) && $mem_info["mm_type"] == "COMP" ? "COMP" : "MEM";
				json_return("00", "로그인됨", array(
					"is_login" => true,
					"member_type" => $member_type
				));
			}
		}
	}

	// 제안/지원 대상(idx)의 상대방 mm_idx를 알아낸다.
	// RECRUIT 타입: idx=rc_idx(지원 대상 공고) → 공고 소유자
	// RESUME  타입: idx=ru_idx(제안 대상 인재) → 이력서 소유자
	private function get_opponent_mm_idx($mq_type, $idx)
	{
		if ($mq_type == "RECRUIT") {
			$row = $this->db->query("SELECT mm_idx FROM st_recruit WHERE rc_idx = ?", [$idx])->row_array();
		} else if ($mq_type == "RESUME") {
			$row = $this->db->query("SELECT mm_idx FROM st_resume WHERE ru_idx = ?", [$idx])->row_array();
		} else {
			$row = null;
		}
		return ($row && !empty($row["mm_idx"])) ? $row["mm_idx"] : null;
	}

	// 나(my_mm_idx)와 상대방(opponent_mm_idx) 사이에 이미 존재하는 recruit 타입 방을 찾는다.
	// 방에 연결된 공고 주인/이력서 주인의 쌍으로 판별하며, 정식(지원/제안)과 다이렉트(채팅하기)를
	// 구분하지 않는다 — 같은 기업↔개인 쌍은 방 하나를 쓴다. (더미 공고/이력서도 소유자가 같으므로 동일 쌍으로 매칭됨)
	// mq_type은 방향(내가 공고 주인인지, 이력서 주인인지) 판정에만 쓴다.
	private function find_existing_room_by_opponent($my_mm_idx, $opponent_mm_idx, $mq_type)
	{
		if (empty($my_mm_idx) || empty($opponent_mm_idx) || $my_mm_idx == $opponent_mm_idx) {
			return null; // 자기 자신과의 매칭 방지, 신규 생성 경로로 폴백
		}

		if (strpos($mq_type, "RESUME") === 0) {
			// 제안/기업 채팅하기: 나=공고 주인, 상대=이력서 주인
			return $this->member_model->findRecruitRoomByPair($my_mm_idx, $opponent_mm_idx);
		} else if (strpos($mq_type, "RECRUIT") === 0) {
			// 지원/개인 채팅하기: 나=이력서 주인, 상대=공고 주인
			return $this->member_model->findRecruitRoomByPair($opponent_mm_idx, $my_mm_idx);
		}
		return null;
	}

	// 지원·제안 기록과 목록을 잇는 방 번호(st_room.rm_idx) 신규 생성. 성공 시 rm_idx, 실패 시 null
	private function _create_recruit_room($rc_idx, $ru_idx, $mm_idx, $direct_yn = "N")
	{
		$info_chat = [
			"rm_idx" => '',
			"rc_idx" => $rc_idx,
			"ru_idx" => $ru_idx,
			"td_idx" => 0,
			"mm_idx" => $mm_idx,
			"point_yn" => 'N',
			"direct_yn" => $direct_yn, // 다이렉트 채팅 이력 표시 ("이미 채팅중" 판단용)
		];

		$result_chat = $this->common_model->insertRoom($info_chat);
		if (!$result_chat || $result_chat["code"] != "00") {
			return null;
		}

		return $result_chat["key"];
	}

	// 채팅하기 사전 확인 (읽기 전용 — 방 생성/기록 없음)
	// 확인 팝업을 띄우기 전에 "이미 채팅중"인 상대인지 먼저 알려준다.
	// 응답: { already_chatting: "Y"|"N", rm_idx }
	function direct_chat_check()
	{
		if ($this->user->isLogin() == false) {
			json_return("90", "로그인후 이용해주세요.");
		}

		$mq_type = input_post("mq_type");
		$target_idx = input_post("target_idx");
		$mm_idx = $this->user->getUserIdx();
		if (empty($target_idx) || empty($mm_idx)) {
			json_return("90", "요청 데이터가 올바르지 않습니다.");
		}

		// 채팅 기능 제거(2026-11-23): 채팅하기는 종료됨
		json_return("90", "채팅 기능은 종료되었습니다.");
	}

	// 다이렉트 채팅(채팅하기): 채팅 기능 제거(2026-11-23)로 종료 안내만 돌려준다 (옛 화면·앱의 호출 대비)
	private function _start_direct_chat($mq_type, $mq_idxs, $mm_idx)
	{
		json_return("90", "채팅 기능은 종료되었습니다.");
	}

	function member_request()
	{
		try {
			// 출력 버퍼 시작
			ob_start();

			$mq_type = input_post("mq_type");
			$mq_idxs = input_post("mq_idxs"); // [rc_idx] 배열 or [ru_idx] 배열 mq_idxs: [12345]
			$rc_idx = input_post("rc_idx");
			$is_direct_chat_param = input_post("is_direct_chat");
			$is_direct_chat = ($is_direct_chat_param === "Y"); // 다이렉트 채팅 여부 (기본 false)

			$mm_idx = $this->user->getUserIdx();

			// 입력값 검증
		
			if (empty($mq_type)) {
			
				json_return("90", "요청 타입이 올바르지 않습니다.");
			}

			if (empty($mq_idxs) || !is_array($mq_idxs)) {
			
				json_return("90", "요청 데이터가 올바르지 않습니다.");
			}

			if (empty($mm_idx)) {
			
				json_return("90", "사용자 정보가 올바르지 않습니다.");
			}

			# 로그인 유무 확인
		
			if ($this->user->isLogin() == false) {
			
				json_return("90", "로그인후 이용해주세요.");
			}

			# 다이렉트 채팅(채팅하기): 지원/제안 기록 없이 순수 채팅방만 연결하고 바로 응답 (포인트/푸시 없음)
			if ($is_direct_chat) {
				$this->_start_direct_chat($mq_type, $mq_idxs, $mm_idx);
				return;
			}

			# rc_idx 유효성 검사 (RESUME 타입일 때)
			if ($mq_type == "RESUME" && (empty($rc_idx) || $rc_idx == "")) {
				
				json_return("90", "채용공고를 선택해주세요.");
			}

			# 채용공고 존재 여부만 확인 (소유권 검증 제거 - 다른 사용자 채용공고에 제안하는 것이 정상)
			if ($mq_type == "RESUME" && !empty($rc_idx)) {
			
				$sql = "SELECT mm_idx FROM st_recruit WHERE rc_idx = '$rc_idx' AND rc_status = 'Y'";
				$query = $this->db->query($sql);
				$recruit_info = $query->row_array();

				if (!$recruit_info) {
					
					json_return("90", "선택한 채용공고가 존재하지 않습니다.");
				}
			}

			# 이력서 정보 가져오기
		
			$resume = null;
			if ($mq_type == "RESUME") {
				$resume = $this->member_model->getResume(["mm_idx" => $mm_idx, "ru_show_yn" => "Y"]);
				if (!$resume) {
					$resume = $this->member_model->getResume(["ru_idx" => $mq_idxs[0]]);
				}
			} else if ($mq_type == "RECRUIT") {
				$resume = $this->member_model->getResume(["mm_idx" => $mm_idx, "ru_show_yn" => "Y"]);
			}

			if (!$resume) {
				
				json_return("99", "이력서 정보를 찾을 수 없습니다.");
			}
		

			# 중복체크
			$user_id = $this->user->getUserId();
			$user_phone = $this->user->getUserPhone();
			$request_idxs = array(); // 실제로 등록할 대상
			$dup_rm_idx = null;      // 이미 보낸 요청의 채팅방 번호
			$dup_ru_idx = null;      // 이미 보낸 요청의 이력서 번호 (재전송 메시지 카드용)
			$dup_exited_before = "N"; // 나갔다가 들어온 이력 유무 (팝업 표시 여부 분기용)
			$sms_targets = array(); // 신규 지원/제안 건 (응답 후 상대방에게 SMS 발송용)
			// 다시 제안·다시 지원 요청 여부: 상세 화면에서 1건을 보낼 때만 받는다 (일괄 제안은 대상 아님)
			$is_resend = (in_array($mq_type, array("RESUME", "RECRUIT")) && input_post("resend", "") === "Y" && count($mq_idxs) == 1);
			$resend_key = null;  // 다시 보내기로 처리할 대상 (공고 번호 rc_idx + 이력서 번호 ru_idx)
			$resend_ms_idx = 0;  // 다시 보내기로 등록한 발송 이력 번호 (st_member_request_send.ms_idx)
			$dup_rc_idx = null;  // 이미 보낸 요청의 공고 번호 (이력 안내용)
			$proposal_reply_idxs = array(); // 기업이 먼저 제안한 공고에 지원하는 건 (제안에 대한 응답 → 포인트 차감 제외)
			foreach ($mq_idxs as $idx) {
				$data["mq_type"] = $mq_type;
				$data["mm_idx"] = $mm_idx;
				if ($mq_type == "RECRUIT") {
					$data["rc_idx"] = $idx;
					$data["ru_idx"] = $resume["ru_idx"];

					// 공고 소유 기업의 mm_idx 조회
					$recruit_row = $this->db->where('rc_idx', $data["rc_idx"])->get('st_recruit')->row_array();
					if (!$recruit_row) {
						json_return("99", "공고 정보를 찾을 수 없습니다.");
					}
					$owner_mm_idx = $recruit_row["mm_idx"];

					// 기업이 이미 이 이력서로 제안한 공고인지 확인
					// 제안받은 공고에도 지원할 수 있다 (제안에 대한 응답). 막지 않고, 포인트 차감 대상에서만 뺀다
					$proposal_rm_idx = $this->member_model->findActiveRequestRoom("RESUME", $owner_mm_idx, $data["rc_idx"], $data["ru_idx"], $user_id, $user_phone);
					if ($proposal_rm_idx) {
						$proposal_reply_idxs[] = $idx;
					}
				} else if ($mq_type == "RESUME") {
					$data["ru_idx"] = $idx;
					$data["rc_idx"] = $rc_idx;
					// 기업회원이 제안할 때는 이력서 작성자 정보가 필요
					if (!$resume) {
						continue;
					}
				}
				// 같은 공고 + 같은 이력서로 이미 보낸 요청이면 다시 등록하지 않고 기존 채팅방으로 안내
				$active_rm_idx = $this->member_model->findActiveRequestRoom($mq_type, $mm_idx, $data["rc_idx"], $data["ru_idx"], $user_id, $user_phone);
				if ($active_rm_idx) {
					// 다시 보내기(resend=Y): 이미 보낸 제안·지원이지만 조건(대기 기간 경과, 횟수 미만 등)이 맞으면 통과시킨다
					// 여기서는 미리 걸러내기만 하고, 실제 허용은 아래 claimProposeResend 가 한 번에 판단한다
					if ($is_resend) {
						$resend_history = $this->member_model->getRequestSendHistory($mq_type, $mm_idx, $data["rc_idx"], $data["ru_idx"]);
						if (!empty($resend_history["can_resend"])) {
							$resend_key = array("rc_idx" => $data["rc_idx"], "ru_idx" => $data["ru_idx"]);
							$request_idxs[] = $idx;
							continue;
						}
					}
					$dup_rm_idx = $active_rm_idx;
					$dup_ru_idx = $data["ru_idx"];
					$dup_rc_idx = $data["rc_idx"];
					continue;
				}

				$request_idxs[] = $idx;
			}

			// 중복 안내 문구 (제안·지원)
			$dup_msg = ($mq_type == "RECRUIT") ? "이미 지원한 공고입니다." : "이미 제안한 인재입니다.";

			// 모든 대상이 이미 보낸 요청이면 기록/포인트/메시지 없이 기존 채팅방 번호만 반환
			if (empty($request_idxs)) {
				$dup_data = ["rm_idx" => $dup_rm_idx, "ru_idx" => $dup_ru_idx, "exited_before" => $dup_exited_before];
				// 언제 보냈고 어떻게 됐는지 이력을 함께 보낸다 (화면: propose_history.js)
				if (!empty($dup_ru_idx) && !empty($dup_rc_idx)) {
					$dup_data["history"] = $this->member_model->getRequestSendHistory($mq_type, $mm_idx, $dup_rc_idx, $dup_ru_idx);
				}
				json_return("02", $dup_msg, $dup_data);
			}
			// 여러 대상(웹 일괄 제안) 중 일부만 중복이면 남은 대상만 처리 (포인트도 남은 대상 기준으로 계산)
			$mq_idxs = $request_idxs;

			// 다시 보내기 자리 잡기: 조건 판단과 발송 이력 등록을 한 쿼리로 처리한다 (동시에 두 번 눌러도 한 번만 성공)
			// 실패하면(그 사이 조건이 바뀜) 포인트·푸시 없이 이력만 안내한다
			if ($resend_key !== null) {
				$resend_ms_idx = $this->member_model->claimProposeResend($mm_idx, $resend_key["rc_idx"], $resend_key["ru_idx"], $mq_type);
				if (!$resend_ms_idx) {
					json_return("02", $dup_msg, [
						"rm_idx" => null,
						"ru_idx" => $resend_key["ru_idx"],
						"exited_before" => "N",
						"history" => $this->member_model->getRequestSendHistory($mq_type, $mm_idx, $resend_key["rc_idx"], $resend_key["ru_idx"]),
					]);
				}
			}

			# 포인트 차감 처리 (다이렉트 채팅은 위에서 이미 분기되어 여기 오지 않음)
			if (!$is_direct_chat) {
				$point_data = [];
				$point_data["mq_type"] = $mq_type;
				// 제안받은 공고에 지원하는 건은 포인트를 계산하지 않는다 (기업의 제안에 응답하는 것이므로)
				$point_data["mq_idxs"] = array_values(array_diff($mq_idxs, $proposal_reply_idxs));
				$point_data["mm_idx"] = $mm_idx;

				# 제안갯수 확인및 과금 포인트 갯수 확인
				$point_price = 0;
				$point_yn = "Y";
				$point_cnt = empty($point_data["mq_idxs"]) ? 0 : $this->member_model->checkMemberRequestPoint($point_data);

				# 회원 포인트 확인
				if ($point_cnt > 0) {
					# 포인트 정보
					$point_info = $this->setting_model->getCodeInfo(["cd_grp" => "사용포인트", "cd_key" => "U020"]);

					# 회원 포인트 정보
					$mem_info = $this->member_model->getMember(["mm_idx" => $mm_idx]);

					$point_price = ($point_info["cd_val3"] * $point_cnt);
					if ($mem_info["mm_point"] < $point_price) {
						// 포인트 부족으로 보내지 못하면 방금 잡은 다시 제안 이력을 되돌린다 (다시 제안 기회를 쓰지 않은 것으로)
						$this->member_model->cancelProposeSend($resend_ms_idx);
						json_return("90", "매일 2회 무료 제안보내기를 사용하셨습니다.<br/>포인트가 부족하여 인재정보 제안하기를 진행 할 수 없습니다. 포인트를 충전해주세요.<br/>보유포인트 : " . $mem_info["mm_point"] . "P<br/>사용포인트 : " . $point_price . "P");
					} else {
						# 포인트 차감: 잔액 변경과 장부 기록을 한 트랜잭션으로 묶는다 (동시 요청 시 잔액 손실 방지)
						$this->db->trans_begin();
						$last_point = $this->member_model->changeMemberPoint($mm_idx, -$point_price);
						if ($last_point === null) {
							$this->db->trans_rollback();
							$this->member_model->cancelProposeSend($resend_ms_idx);
							json_return("90", "포인트가 부족하여 인재정보 제안하기를 진행 할 수 없습니다. 다시 확인해 주세요.");
						}
						$insert = [
							"mm_idx" => $mm_idx,
							"o_num" => "",
							"pm_idx" => 0,
							"pt_type" => "EVENT",
							"pl_type" => "minus",
							"pl_point" => $point_price,
							"pl_last_point" => $last_point,
							"pl_desc" => "인재정보 제안하기(" . $point_price . "P차감)",
							"reg_id" => "system",
						];
						$result_point = $this->site_model->insertPointList($insert);

						if ($result_point["code"] != "00") {
							$this->db->trans_rollback();
							$this->member_model->cancelProposeSend($resend_ms_idx);
							json_return("92", "포인트 차감시 문제가 발생하였습니다. 관리자에 문의 바랍니다.");
						}
						$this->db->trans_commit();
					}
				}
			}

			# 등록처리
			foreach ($mq_idxs as $idx) {
				$data = [
					"mq_type" => $mq_type,
					"mm_idx" => $mm_idx,
				];

				# RECRUIT_FAV : 즐겨찾기 공고,RECRUIT_RECV : 제안받은 공고,TRADE_FAV : 중고상품 즐겨찾기,RESUME_FAV : 즐겨찾기한인재
				if ($mq_type == "RECRUIT") {
					$data["rc_idx"] = $idx;
					$data["ru_idx"] = $resume ? $resume["ru_idx"] : 0;
					$data["origin_rc_idx"] = null;
				} else if ($mq_type == "RESUME") {
					$data["ru_idx"] = $idx;
					$data["rc_idx"] = $rc_idx;
					$data["origin_rc_idx"] = null;
				}

				// 채팅방 처리: 상대방과의 기존 방이 있으면 재사용, 없으면 신규 생성
				// (방을 먼저 결정한 뒤 지원 기록을 저장해야 rm_idx를 포함시킬 수 있음)
				$rm_idx = null;
				try {
					// 1. 상대방 mm_idx 구하기
					$opponent_mm_idx = $this->get_opponent_mm_idx($mq_type, $idx);

					// 2. 기존 방 찾기 (같은 기업↔개인 쌍이면 정식/다이렉트 구분 없이 같은 방)
					$existing_rm_idx = $this->find_existing_room_by_opponent($mm_idx, $opponent_mm_idx, $mq_type);

					if ($existing_rm_idx) {
						// 기존 방이 있으면: 방의 공고/이력서를 이번 요청 값으로 갱신 (순수 채팅방이었다면 정식 방으로 승격)
						$rm_idx = $existing_rm_idx;
						
						$this->common_model->updateRoom(
							["rc_idx" => $data["rc_idx"], "ru_idx" => $data["ru_idx"], "up_dt" => get_today()],
							["rm_idx" => $existing_rm_idx]
						);
					} else {
						// 기존 방이 없으면: 신규 생성
						$rm_idx = $this->_create_recruit_room($data["rc_idx"], $data["ru_idx"], $mm_idx, "N");
					}
				} catch (Exception $chat_error) {
					// 채팅방 생성 오류 로그 추가 (조용한 실패 방지)

				}

				// 이제 rm_idx가 정해졌으므로 data에 추가하고 지원 기록 저장
				if (!is_null($rm_idx)) {
					$data["rm_idx"] = $rm_idx;
				}

				$propose_ms_idx = 0; // 이번 제안·지원의 발송 이력 번호 (푸시 발송 여부를 기록할 행)
				if ($resend_ms_idx) {
					// 다시 보내기: 기존 행을 지우지 않고 보낸 시각만 지금으로 바꾼다 (발송 이력은 위에서 이미 등록됨)
					$this->member_model->touchProposeRequest($mm_idx, $data["rc_idx"], $data["ru_idx"], $mq_type);
					$propose_ms_idx = $resend_ms_idx;
				} else {
					// 지원/제안 기록: DELETE 후 INSERT (중복 시 덮어씌우기)
					$result = $this->member_model->setMemberRequest($data, $data);
					// 발송 이력 1행 추가 (언제 몇 번째로 보냈는지 — 이력 안내용)
					if (!empty($data["rc_idx"]) && !empty($data["ru_idx"])) {
						$propose_ms_idx = $this->member_model->addProposeSend($mq_type, $mm_idx, $data["rc_idx"], $data["ru_idx"]);
					}
				}

				// 신규 지원(RECRUIT)/제안(RESUME)을 SMS 발송 대상으로 모아둔다 (응답 후 발송)
				// ms_idx: 문자 발송 여부를 기록할 발송 이력 행 번호
				if ($mq_type == "RECRUIT") {
					$sms_targets[] = array("mq_type" => "RECRUIT", "rc_idx" => $idx, "ru_idx" => $data["ru_idx"], "ms_idx" => $propose_ms_idx);
				} else if ($mq_type == "RESUME") {
					$sms_targets[] = array("mq_type" => "RESUME", "rc_idx" => $data["rc_idx"], "ru_idx" => $idx, "ms_idx" => $propose_ms_idx);
				}

				// 지원하기 푸시알림 (채용공고 소유자에게)
				if ($mq_type == "RECRUIT") {
					$apply_push_yn = "N"; // 이번 지원의 푸시 발송 여부 (기업이 알림을 꺼 두었거나 토큰이 없으면 N으로 남는다)
					try {
						// error_log("[PUSH_APPLICATION] 지원하기 푸시 알림 시작 - rc_idx: " . $idx . ", mm_idx: " . $mm_idx . ", ru_idx: " . $data["ru_idx"]);

						// 채용공고 소유자의 mm_idx 조회
						$recruit_sql = "SELECT mm_idx FROM st_recruit WHERE rc_idx = ? AND rc_show_yn = 'Y'";
						$recruit_result = $this->db->query($recruit_sql, [$idx]);
						$recruit_info = $recruit_result->row_array();

						if (!$recruit_info) {
							// error_log("[PUSH_APPLICATION_ERROR] 채용공고 정보 없음 - rc_idx: " . $idx);
						} elseif ($recruit_info) {
							// 회원 정보 조회
							$member_sql = "SELECT mm_id FROM st_member WHERE mm_idx = ? AND mm_status = 'Y'";
							$member_result = $this->db->query($member_sql, [$recruit_info['mm_idx']]);
							$member_info = $member_result->row_array();

							if (!$member_info) {
								// error_log("[PUSH_APPLICATION_ERROR] 회원 정보 없음 - recruit_owner_mm_idx: " . $recruit_info['mm_idx']);
							} elseif ($member_info) {
								// error_log("[PUSH_APPLICATION] 회원 정보 조회 성공 - mm_id: " . $member_info['mm_id']);

								// FCM 토큰 조회 (여러 방법으로 시도)
								// 1. mm_idx로 조회 시도
								$token_sql = "SELECT ifnull(token,'') as token, push_yn FROM st_member_device WHERE mm_idx = ? AND push_yn = 'Y' ORDER BY up_dt DESC LIMIT 1";
								$token_result = $this->db->query($token_sql, [$recruit_info['mm_idx']]);
								$token_info = $token_result->row_array();

								// 2. mm_idx로 조회 실패 시 mm_id로 조회 시도
								if (!$token_info || empty($token_info['token'])) {
									$token_sql2 = "SELECT ifnull(token,'') as token, push_yn FROM st_member_device WHERE mm_idx = (SELECT mm_idx FROM st_member WHERE mm_id = ? AND mm_status = 'Y') AND push_yn = 'Y' ORDER BY up_dt DESC LIMIT 1";
									$token_result2 = $this->db->query($token_sql2, [$member_info['mm_id']]);
									$token_info = $token_result2->row_array();
								}

								// 토큰은 일반 DB(st_member_device)에서만 찾는다 (채팅 저장소 제거 2026-11-23)
								$final_token = null;
								if ($token_info && !empty($token_info['token'])) {
									$final_token = $token_info['token'];
									// error_log("[PUSH_APPLICATION] FCM 토큰 조회 성공 (MySQL) - mm_id: " . $member_info['mm_id']);
								} else {
									// error_log("[PUSH_APPLICATION_WARN] FCM 토큰 없음 - mm_id: " . $member_info['mm_id']);
								}

								// 지원한 구직자 정보 조회
								$applicant_info = $this->member_model->getMember(["mm_idx" => $mm_idx]);

								if (!$applicant_info) {
									// error_log("[PUSH_APPLICATION_ERROR] 지원자 정보 없음 - applicant_mm_idx: " . $mm_idx);
								} elseif ($applicant_info && !empty($applicant_info["mm_name"])) {
									$applicant_name = !empty($applicant_info["mm_name"]) ? $applicant_info["mm_name"] : "구직자";
									// error_log("[PUSH_APPLICATION] 지원자 정보 - applicant_name: " . $applicant_name);

									// FCM 푸시알림 발송 (토큰이 있는 경우에만)
									if ($final_token) {
										$token_list = [$final_token];
										$info = [
											"title" => "NowJob 지원 알림",
											"body" => $applicant_name . "님이 채용공고에 지원했습니다.",
											"url" => "/resume/hr_post/" . $data["ru_idx"],
											"type" => "job_application"
										];

										$fcm_result = sendFcm($info, $token_list);
										$apply_push_yn = "Y";
										// error_log("[PUSH_APPLICATION] FCM 푸시 발송 - recipient_mm_id: " . $member_info['mm_id'] . ", applicant: " . $applicant_name);
									} else {
										// error_log("[PUSH_APPLICATION_WARN] FCM 토큰 없어 푸시 발송 스킵 - recipient_mm_id: " . $member_info['mm_id']);
									}

									// 종 모양 알림 등록은 제거됨(2026-11-23) — 지원 소식은 위의 푸시로만 전달
								}
							}
						}
					} catch (Exception $push_error) {
						// error_log("[PUSH_APPLICATION_ERROR] 지원하기 푸시 알림 처리 중 예외 발생 - rc_idx: " . $idx . ", error: " . $push_error->getMessage());
					}
					// 푸시 발송 여부를 이번 발송 이력 행에 남긴다 (지원 이력 팝업의 "푸시 발송됨/푸시 알림 꺼짐")
					$this->member_model->setProposeSendPush($propose_ms_idx, $apply_push_yn);
				}

				// 제안하기 푸시알림 (이력서 소유자에게)
				if ($mq_type == "RESUME") {
					$propose_push_yn = "N"; // 이번 제안의 푸시 발송 여부 (토큰이 없거나 알림을 꺼 두면 N으로 남는다)
					try {
						// error_log("[PUSH_OFFER] 제안하기 푸시 알림 시작 - ru_idx: " . $idx . ", mm_idx: " . $mm_idx . ", rc_idx: " . $data["rc_idx"]);

						// 이력서 소유자의 mm_idx 조회
						$resume_sql = "SELECT mm_idx FROM st_resume WHERE ru_idx = ? AND ru_show_yn = 'Y'";
						$resume_result = $this->db->query($resume_sql, [$idx]);
						$resume_info = $resume_result->row_array();

						if (!$resume_info) {
							// error_log("[PUSH_OFFER_ERROR] 이력서 정보 없음 - ru_idx: " . $idx);
						} elseif ($resume_info) {
							// 회원 정보 조회
							$member_sql = "SELECT mm_id FROM st_member WHERE mm_idx = ? AND mm_status = 'Y'";
							$member_result = $this->db->query($member_sql, [$resume_info['mm_idx']]);
							$member_info = $member_result->row_array();

							if (!$member_info) {
								// error_log("[PUSH_OFFER_ERROR] 회원 정보 없음 - resume_owner_mm_idx: " . $resume_info['mm_idx']);
							} elseif ($member_info) {
								// error_log("[PUSH_OFFER] 회원 정보 조회 성공 - mm_id: " . $member_info['mm_id']);

								// FCM 토큰 조회 (여러 방법으로 시도)
								// 1. mm_idx로 조회 시도
								$token_sql = "SELECT ifnull(token,'') as token, push_yn FROM st_member_device WHERE mm_idx = ? AND push_yn = 'Y' ORDER BY up_dt DESC LIMIT 1";
								$token_result = $this->db->query($token_sql, [$resume_info['mm_idx']]);
								$token_info = $token_result->row_array();

								// 2. mm_idx로 조회 실패 시 mm_id로 조회 시도
								if (!$token_info || empty($token_info['token'])) {
									$token_sql2 = "SELECT ifnull(token,'') as token, push_yn FROM st_member_device WHERE mm_idx = (SELECT mm_idx FROM st_member WHERE mm_id = ? AND mm_status = 'Y') AND push_yn = 'Y' ORDER BY up_dt DESC LIMIT 1";
									$token_result2 = $this->db->query($token_sql2, [$member_info['mm_id']]);
									$token_info = $token_result2->row_array();
								}

								// 토큰은 일반 DB(st_member_device)에서만 찾는다 (채팅 저장소 제거 2026-11-23)
								$final_token = null;
								if ($token_info && !empty($token_info['token'])) {
									$final_token = $token_info['token'];
									// error_log("[PUSH_OFFER] FCM 토큰 조회 성공 (MySQL) - mm_id: " . $member_info['mm_id']);
								} else {
									// error_log("[PUSH_OFFER_WARN] FCM 토큰 없음 - mm_id: " . $member_info['mm_id']);
								}

								// 제안한 기업 정보 조회
								$company_info = $this->member_model->getMember(["mm_idx" => $mm_idx]);

								if (!$company_info) {
									// error_log("[PUSH_OFFER_ERROR] 제안 기업 정보 없음 - company_mm_idx: " . $mm_idx);
								} elseif ($company_info && !empty($company_info["mm_comp_name"])) {
									$company_name = !empty($company_info["mm_comp_name"]) ? $company_info["mm_comp_name"] : "기업";
									// error_log("[PUSH_OFFER] 제안 기업 정보 - company_name: " . $company_name);

									// FCM 푸시알림 발송 (토큰이 있는 경우에만)
									if ($final_token) {
										$token_list = [$final_token];
										$info = [
											"title" => "NowJob 제안 알림",
											"body" => $company_name . "에서 채용 제안을 보냈습니다.",
											"url" => "/recruit/job_post/" . $data["rc_idx"],
											"type" => "job_offer"
										];

										$fcm_result = sendFcm($info, $token_list);
										$propose_push_yn = "Y";
										// error_log("[PUSH_OFFER] FCM 푸시 발송 - recipient_mm_id: " . $member_info['mm_id'] . ", company: " . $company_name);
									} else {
										// error_log("[PUSH_OFFER_WARN] FCM 토큰 없어 푸시 발송 스킵 - recipient_mm_id: " . $member_info['mm_id']);
									}

									// 종 모양 알림 등록은 제거됨(2026-11-23) — 제안 소식은 위의 푸시로만 전달
								}
							}
						}
					} catch (Exception $push_error) {
						// error_log("[PUSH_OFFER_ERROR] 제안하기 푸시 알림 처리 중 예외 발생 - ru_idx: " . $idx . ", error: " . $push_error->getMessage());
					}
					// 푸시 발송 여부를 이번 발송 이력 행에 남긴다 (이력 팝업의 "푸시 발송됨/푸시 알림 꺼짐")
					$this->member_model->setProposeSendPush($propose_ms_idx, $propose_push_yn);
				}
			}

			// JSON 응답 전에 출력 버퍼 정리
			ob_end_clean();

			// 직접 JSON 응답 처리 (header 문제 방지)
		
			header('Content-type: application/json');
			echo json_encode(["code" => "00", "msg" => "처리완료", "data" => ["rm_idx" => $rm_idx, "rc_idx" => $rc_idx, "ru_idx" => (isset($data["ru_idx"]) ? $data["ru_idx"] : 0), "mq_type" => $mq_type]]);

			// 응답을 먼저 내보낸 뒤 공고 기업에게 SMS 발송 (SMS 지연이 지원 응답을 늦추지 않도록)
			if (function_exists('fastcgi_finish_request')) {
				fastcgi_finish_request();
			}
			ignore_user_abort(true);
			foreach ($sms_targets as $sms_target) {
				$sms_sent = $this->_send_request_sms($sms_target["mq_type"], $sms_target["rc_idx"], $sms_target["ru_idx"], $mm_idx);
				// 문자를 보냈는지 발송 이력에 남긴다 (이력 팝업의 "문자 발송됨" 안내용)
				$this->member_model->setProposeSendSms($sms_target["ms_idx"], $sms_sent ? "Y" : "N");
			}
			exit;
		} catch (Exception $e) {
			// JSON 응답 전에 출력 버퍼 정리
			ob_end_clean();

			json_return("90", "처리 중 오류가 발생했습니다. 다시 시도해주세요.");
		} catch (Error $e) {
			// JSON 응답 전에 출력 버퍼 정리
			ob_end_clean();

			json_return("90", "시스템 오류가 발생했습니다. 관리자에게 문의해주세요.");
		}
	}

	# 지원하기/제안하기 시 상대방에게 LMS 발송 (실패해도 지원/제안 처리에는 영향 없음)
	# RECRUIT: 공고 기업에게 지원 알림 / RESUME: 이력서 주인(개인)에게 제안 알림
	# 반환: 문자를 실제로 보냈으면 true, 조건이 안 맞거나 발송에 실패했으면 false (발송 이력의 문자 여부 기록용)
	private function _send_request_sms($mq_type, $rc_idx, $ru_idx, $applicant_mm_idx)
	{
		try {
			if ($mq_type == "RECRUIT") {
				$recruit_row = $this->db->where('rc_idx', $rc_idx)->get('st_recruit')->row_array();
				if (!$recruit_row) {
					return false;
				}
				$receiver_mm_idx = $recruit_row["mm_idx"];
			} else {
				$resume_row = $this->db->where('ru_idx', $ru_idx)->get('st_resume')->row_array();
				if (!$resume_row) {
					return false;
				}
				$receiver_mm_idx = $resume_row["mm_idx"];
			}

			$receiver = $this->member_model->getMember(["mm_idx" => $receiver_mm_idx]);
			if ($mq_type == "RECRUIT") {
				$receiver = agencyMemInfo($receiver, $recruit_row);
			}
			// 정상 회원 + 연락처 + 알림 설정 ON인 경우만 발송
			if (!$receiver || $receiver["mm_status"] != "Y" || empty($receiver["mm_phone"])) {
				return false;
			}
			if ($receiver["alarm_apply"] != "Y") {
				return false;
			}

			// 광고 수신 동의값: Y(동의) / N(거부) / 빈값(미응답)
			// 거부(N)는 발송하지 않고, 미응답(빈값)은 (광고) 표기 + 무료거부 번호를 붙여 발송
			$agree_ad = isset($receiver["mm_agree_ad"]) ? trim((string)$receiver["mm_agree_ad"]) : '';
			if ($agree_ad == "N") {
				return false;
			}
			$is_ad_format = ($agree_ad != "Y");

			$base_url = rtrim($this->config->item('app_base_url') ?: base_url(), '/');
			if ($mq_type == "RECRUIT") {
				$company_name = !empty($receiver["mm_comp_name"]) ? $receiver["mm_comp_name"] : "기업";
				// 지원자 이력서 링크: 앱 브릿지 경유 (브릿지가 앱 실행 후 이력서 상세로 연결)
				$link = $base_url . "/alimtalk/send_apply_bridge?ru_idx=" . (int)$ru_idx;
				$msg = "[나우잡]\n" . $company_name . "에 인재가 지원하였습니다.\n\n[이력서 바로가기]\n" . $link;
				$subject = '[나우잡] 지원 알림';
			} else {
				$applicant = $this->member_model->getMember(["mm_idx" => $applicant_mm_idx]);
				$company_name = ($applicant && !empty($applicant["mm_comp_name"])) ? $applicant["mm_comp_name"] : "기업";
				// 제안한 공고 링크: 앱 브릿지 경유 (브릿지가 앱 실행 후 공고 상세로 연결)
				$link = $base_url . "/alimtalk/send_propose_bridge?rc_idx=" . (int)$rc_idx;
				$msg = "[나우잡]\n" . $company_name . "에서 채용제안을 보냈습니다.\n\n[채용공고 바로가기]\n" . $link;
				$subject = '[나우잡] 제안 알림';
			}

			// 광고 미응답 회원: 상단 (광고) 표기, 링크 아래 무료거부 번호 추가
			if ($is_ad_format) {
				$msg = "(광고)\n" . $msg . "\n무료거부 0808100095";
			}
			$sms_result = $this->common->sendNotificationSms($receiver["mm_phone"], $msg, 'LMS', $subject);
			// 문자 업체가 접수했을 때만 보낸 것으로 본다 (code 00)
			return is_array($sms_result) && isset($sms_result["code"]) && $sms_result["code"] === "00";
		} catch (Exception $sms_error) {
			// SMS 실패는 지원 처리 결과에 영향을 주지 않는다 (발송 결과는 st_sms_send_list에 남음)
			return false;
		}
	}

	# 제안보내기 갯수 확인
	function member_request_check()
	{
		$mq_type = input_post("mq_type");
		$mq_idxs = input_post("mq_idxs");
		$rc_idx = input_post("rc_idx");
		$mm_idx = $this->user->getUserIdx();

		# 로그인 유무 확인
		if ($this->user->isLogin() == false) {
			json_return("90", "로그인후 이용해주세요.");
		}

		$data = [];
		$data["mq_type"] = $mq_type;
		$data["mq_idxs"] = $mq_idxs;
		$data["mm_idx"] = $mm_idx;

		# 제안갯수 확인및 과금 포인트 갯수 확인
		$point_price = 0;
		$point_yn = "N";
		$point_cnt = $this->member_model->checkMemberRequestPoint($data);

		# 회원 포인트 확인
		if ($point_cnt > 0) {
			# 포인트 정보
			$point_info = $this->setting_model->getCodeInfo(["cd_grp" => "사용포인트", "cd_key" => "U020"]);

			# 회원 포인트 정보
			$mem_info = $this->member_model->getMember(["mm_idx" => $mm_idx]);

			$point_price = ($point_info["cd_val3"] * $point_cnt);
			if ($mem_info["mm_point"] < $point_price) {
				json_return("90", "매일 2회 무료 제안보내기를 사용하셨습니다.<br/>포인트가 부족하여 인재정보 제안하기를 진행 할 수 없습니다. 포인트를 충전해주세요.<br/>보유포인트 : " . $mem_info["mm_point"] . "P<br/>사용포인트 : " . $point_price . "P");
			}
			$point_yn = "Y";
		}

		json_return("00", "처리완료", ["point_price" => $point_price, "point_yn" => $point_yn]);
	}

	function request_cancel()
	{
		$proc_type = input_post("proc_type");
		$mq_idxs = input_post("mq_idxs");

		// 로그인한 회원만 처리한다
		if ($this->user->isLogin() == false) {
			json_return("99", "로그인후 이용가능한 기능입니다.");
		}
		// $login_mm_idx: 로그인한 회원 번호. 아래 처리에서 "내 것"만 건드리도록 조건에 넣는다
		$login_mm_idx = $this->user->getUserIdx();
		if (!is_array($mq_idxs)) {
			$mq_idxs = array();
		}

		if ($proc_type == "member_request") {
			// 트랙젝션 시작
			$this->db->trans_begin();

			foreach ($mq_idxs as $idx) {
				// MySQL에서 지원 정보 상태를 'cancel'로 변경 (삭제 대신 상태 변경)
				// 내가 보낸 지원(mm_idx = 로그인 회원)만 취소된다. 남의 번호를 넣으면 0건이라 아래에서 오류로 끝난다
				$sql = "UPDATE st_member_request SET mq_status = 'cancel' WHERE mq_idx = ? AND mm_idx = ?";
				$query = $this->db->query($sql, array($idx, $login_mm_idx));
				$affectedRows = $this->db->affected_rows();

				if (!$query || $affectedRows != 1) {
					// 상태 변경 실패 시 롤백
					$this->db->trans_rollback();
					json_return("01", "지원취소 처리 중 오류가 발생하였습니다.");
					return;
				}
			}
			
			// 트랙젝션 완료
			$this->db->trans_commit();
		} else if ($proc_type == "bookmark") {
			foreach ($mq_idxs as $idx) {
				// 내 즐겨찾기만 삭제된다
				$result = $this->member_model->deleteBookmark(["bk_idx" => $idx, "mm_idx" => $login_mm_idx]);
			}
		}

		json_return("00", "처리완료");
	}

	function set_addr_info()
	{
		# GPS 정보 저장
		$ad_zipcode = input_post("ad_zipcode", "");
		$ad_jibun = input_post("ad_jibun", "");
		$ad_doro = input_post("ad_doro", "");
		$ad_addr = input_post("ad_addr", "");
		$ad_detail = input_post("ad_detail", "");
		$ad_gps_x = input_post("ad_gps_x", "");
		$ad_gps_y = input_post("ad_gps_y", "");


		$info = [
			"ad_zipcode" => $ad_zipcode,
			"ad_jibun" => $ad_jibun,
			"ad_doro" => $ad_doro,
			"ad_addr" => $ad_addr,
			"ad_detail" => $ad_detail,
			"ad_gps_x" => $ad_gps_x,
			"ad_gps_y" => $ad_gps_y,
		];


		if ($this->user->isLogin() == true) {
			$mm_idx = $this->user->getUserIdx();
			$this->member_model->updateAddress($info, ["ad_type" => "MEMBER", "mm_idx" => $mm_idx]);

			# 세션 다시 생성
			$user_info = $this->member_model->getMember(["mm_idx" => $mm_idx]);

			$user = [
				"mm_idx" => $user_info["mm_idx"],
				"mm_id" => $user_info["mm_id"],
				"mm_name" => $user_info["mm_name"],
				"mm_type" => $user_info["mm_type"],
				"ad_addr" => $ad_addr,
				"ad_gps_x" => $ad_gps_x,
				"ad_gps_y" => $ad_gps_y,
			];

			$this->common->setSession("USER_INFO", $user);


			$addr_info = $this->member_model->getAddress(["mm_idx" => $mm_idx, "ad_type" => "MEMBER"]);
			if ($addr_info == null) {
				# 본인 주소 다시 설정
				$arr_addr = [
					"mm_idx" => $user_info["mm_idx"],
					"ad_type" => "MEMBER",
					"ad_key" => $user_info["mm_idx"],
					"ad_zipcode" => $ad_zipcode,
					"ad_jibun" => $ad_jibun,
					"ad_doro" => $ad_doro,
					"ad_detail" => $ad_detail,
					"ad_addr" => $ad_addr,
					"ad_gps_x" => $ad_gps_x,
					"ad_gps_y" => $ad_gps_y,
				];

				$result_addr = $this->member_model->insertAddress($arr_addr);
			} else {
				# 본인 주소 다시 설정
				$arr_addr = [
					"mm_idx" => $user_info["mm_idx"],
					"ad_type" => "MEMBER",
					"ad_key" => $user_info["mm_idx"],
					"ad_zipcode" => $ad_zipcode,
					"ad_jibun" => $ad_jibun,
					"ad_doro" => $ad_doro,
					"ad_detail" => $ad_detail,
					"ad_addr" => $ad_addr,
					"ad_gps_x" => $ad_gps_x,
					"ad_gps_y" => $ad_gps_y,
				];
				$result_addr = $this->member_model->updateAddress($arr_addr, ["ad_idx" => $addr_info["ad_idx"]]);
			}
		} else {
			//비회원
			$session_idx = session_id();
			$this->member_model->updateGuest($info, ["gt_session_id" => $session_idx]);

			# 세션 다시 생성
			//$guest_info = $this->member_model->getGuest(["gt_session_id"=>$session_idx]);
			$guest_info = [
				"mm_idx" => "",
				"mm_id" => "",
				"mm_name" => "",
				"mm_type" => "",
				"ad_addr" => $ad_addr,
				"ad_gps_x" => $ad_gps_x,
				"ad_gps_y" => $ad_gps_y,
			];

			$this->common->setSession("GUEST_INFO", $guest_info);
		}
		json_return("00", "처리완료");
	}

	// location_data 테이블에서 정확한 시도명 조회
	private function getFullSidoName($abbr_sido) {
		try {
			// LIKE 앞부분 검색: 값의 특수문자(% _ !)를 '!'로 이스케이프하고 ESCAPE '!'를 함께 지정
			$escaped = $this->db->escape_like_str($abbr_sido);
			$sql = "SELECT DISTINCT sido_name FROM location_data WHERE sido_name LIKE '{$escaped}%' ESCAPE '!' LIMIT 1";
			$result = $this->db->query($sql)->row_array();
			return !empty($result['sido_name']) ? $result['sido_name'] : $abbr_sido;
		} catch (Exception $e) {
			return $abbr_sido;
		}
	}

	# GPS정보로 주소 검색
	function get_gps_address()
	{
		try {
			$x = input_post("x", "");
			$y = input_post("y", "");
			$params = array(
				'x' => $x,
				'y' => $y,
			);

			$result = kakaoRestApi("coord2address", $params);
			if ($result["meta"]["total_count"] == 0) {
				json_return("10", "검색된 주소가 없습니다.");
			} else {
				if (count($result["documents"]) > 0) {
					$addr_name = "";
					// 지번 주소(address)는 읍·면·동이 항상 채워지므로 폴백 기준으로 사용
					$jibun = isset($result["documents"][0]["address"]) ? $result["documents"][0]["address"] : array();
					$jibun_2depth = isset($jibun["region_2depth_name"]) ? $jibun["region_2depth_name"] : "";
					$jibun_3depth = isset($jibun["region_3depth_name"]) ? $jibun["region_3depth_name"] : "";

					if ($result["documents"][0]["road_address"] == null) {
						$region1 = $this->getFullSidoName(isset($jibun["region_1depth_name"]) ? $jibun["region_1depth_name"] : "");
						$region2 = $jibun_2depth;
						$region3 = $jibun_3depth;
					} else {
						$road = $result["documents"][0]["road_address"];
						$region1 = $this->getFullSidoName($road["region_1depth_name"]);
						// 카카오 coord2address의 road_address는 region_3depth_name(법정동)이 비어 오는 경우가 많다
						// → 빈 값일 때만 지번 주소 값으로 보충해 읍·면·동이 유실되지 않게 한다
						$region2 = (isset($road["region_2depth_name"]) && $road["region_2depth_name"] !== "") ? $road["region_2depth_name"] : $jibun_2depth;
						$region3 = (isset($road["region_3depth_name"]) && $road["region_3depth_name"] !== "") ? $road["region_3depth_name"] : $jibun_3depth;
					}
					$addr_name  = $region1 . " ";
					$addr_name .= $region2 . " ";
					$addr_name .= $region3 . " ";
					$addr_name .= "^" . $result["documents"][0]["address"]["address_name"] . "";
					$addr_name .= "^" . $result["documents"][0]["road_address"]["address_name"] . "";
					$addr_name .= "^" . $result["documents"][0]["road_address"]["zone_no"] . "";
					$addr_name .= "^" . $result["documents"][0]["address"]["x"] . "";
					$addr_name .= "^" . $result["documents"][0]["address"]["y"] . "";
					// 7번째 조각: 법정동 코드 10자리 (조회 실패 시 '')
					$addr_name .= "^" . get_bcode_by_coord($x, $y);
					json_return("00", "조회성공", $addr_name);
				} else {
					json_return("10", "검색된 주소가 없습니다.");
				}
			}
		} catch (Exception $ex) {
			json_return("90", "주소 검색시 오류 발생");
		}
	}

	# 주소 리스트 검색
	function get_address_list()
	{
		try {
			$query = input_post("query", "");
			$page = input_post("page", "1");
			$params = array(
				'query' => $query,
				'page' => $page,
				'analyze_type' => 'similar',
				'size' => '20'
			);


			$result = kakaoRestApi("address", $params);

			if (count($result["documents"]) == 0) {
				json_return("10", "검색된 주소가 없습니다.");
			} else {
				$addr_list = [];



				foreach ($result["documents"] as $row) {
					$addr_list[] = [
						"address_name" => $row["road_address"]["address_name"],
						"zone_no" => $row["road_address"]["zone_no"],
						"x" => $row["x"],
						"y" => $row["y"],
					];
				}

				$data = [
					"addr_list" => $addr_list,
					"is_end" => $result["meta"]["is_end"],
					"pageable_count" => $result["meta"]["pageable_count"],
					"total_count" => $result["meta"]["total_count"],
				];

				json_return("00", "조회성공", $addr_name);
			}
		} catch (Exception $ex) {
			json_return("90", "주소 검색시 오류 발생");
		}
	}

	# 주소로 GPS정보 찾기
	function get_gps_info()
	{
		try {
			$query = input_post("query", "");
			$params = array(
				'query' => $query,
				'exact' => 'exact',
				'size' => '3'
			);

			$result = kakaoRestApi("address", $params);

			if (count($result["documents"]) == 0) {
				json_return("10", "GPS정보를 조회하지 못했습니다.");
			} else {
				$return = [
					"x" => $result["documents"][0]["x"],
					"y" => $result["documents"][0]["y"]
				];

				//쇼트 주소 검색
				$ad_addr = $this->site_model->getAddrShort($query);

				if ($ad_addr == "") {
					json_return("11", "매칭되는 주소 정보가 없습니다.");
				} else {
					$return["addr"] = $ad_addr;
					json_return("00", "조회성공", $return);
				}
			}
		} catch (Exception $ex) {
			json_return("90", "주소 검색시 오류 발생");
		}
	}

	# 주소로 GPS정보 찾기
	function get_addr_name()
	{
		try {
			$query = input_post("query", "");
			$ad_addr = $this->site_model->getAddrShort($query);

			if ($ad_addr == "") {
				json_return("11", "매칭되는 주소 정보가 없습니다.");
			} else {
				$return["addr"] = $ad_addr;
				json_return("00", "조회성공", $return);
			}
		} catch (Exception $ex) {
			json_return("90", "주소 검색시 오류 발생");
		}
	}

	# 이미지 변경
	function change_img()
	{
		$mm_idx = $this->user->getUserIdx();

		# 기존 등록 이미지 있으면 삭제
		$mem_info = $this->member_model->getMember(["mm_idx" => $mm_idx]);

		# 이미지 처리.
		$mm_thumb = $this->common->img_upload_resize_url("member", "mm_img1", 600);

		if ($mm_thumb != "") {
			if ($mem_info["mm_thumb"] != "") {
				file_remove($mem_info["mm_thumb"]);
			}

			$result = $this->member_model->updateMember(["mm_thumb" => $mm_thumb, "mm_img1" => $mm_thumb], ["mm_idx" => $mm_idx]);

			$update = [
				"user_id" => $mem_info["mm_id"],
				"user_img" => $mm_thumb,
			];
			$update["mm_id"] = $mem_info["mm_id"];

			json_return($result["code"], $result["msg"]);
		} else {
			json_return("90", "이미지가 업로드 되지 않았습니다.");
		}
	}

	# 프로필 사진 삭제
	function delete_img()
	{
		if ($this->user->isLogin() == false) {
			json_return("99", "로그인이 필요합니다.");
		}
		$mm_idx = $this->user->getUserIdx();
		$mem_info = $this->member_model->getMember(["mm_idx" => $mm_idx]);
		if (!empty($mem_info["mm_thumb"])) {
			file_remove($mem_info["mm_thumb"]);
		}
		$result = $this->member_model->updateMember(["mm_thumb" => "", "mm_img1" => ""], ["mm_idx" => $mm_idx]);
		json_return($result["code"], $result["msg"]);
	}

	function send_sms($phone, $msg)
	{
		exit;
		$_api_url = 'https://message.ppurio.com/api/send_utf8_json.php';     // UTF-8 인코딩과 JSON 응답용 호출 페이지
		$_param['userid'] = 'nau2025';           // [필수] 뿌리오 아이디 (dongwonstec124는 미사용 계정이라 폐기)
		$_param['callback'] = '07077122610';    // [필수] 발신번호 - 숫자만
		$_param['phone'] = '01091190227';       // [필수] 수신번호 - 여러명일 경우 |로 구분 '010********|010********|010********'
		$_param['msg'] = '진우씨 테스트발송입니다.';   // [필수] 문자내용 - 이름(names)값이 있다면 [*이름*]가 치환되서 발송됨
		$_param['names'] = '';            // [선택] 이름 - 여러명일 경우 |로 구분 '홍길동|이순신|김철수'
		$_param['appdate'] = '';  // [선택] 예약발송 (현재시간 기준 10분이후 예약가능)
		$_param['subject'] = '';          // [선택] 제목 (30byte)
		$_param['file1'] = ''; // [선택] 포토발송 (jpg, jpeg만 지원  300 K  이하)

		$_curl = curl_init();
		curl_setopt($_curl, CURLOPT_URL, $_api_url);
		curl_setopt($_curl, CURLOPT_POST, true);
		curl_setopt($_curl, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($_curl, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($_curl, CURLOPT_POSTFIELDS, $_param);
		$_result = curl_exec($_curl);
		curl_close($_curl);
		$_result = json_decode($_result);
	}

	function get_addrlist()
	{
		$depth = input_post("depth", 1);
		$addr1 = input_post("addr1", "");
		$addr2 = input_post("addr2", "");
		$list = $this->site_model->getDepthAddrList($depth, $addr1, $addr2);

		json_return("00", "조회성공", ["list" => $list]);
	}

	function get_addrlist_keylike()
	{
		$addr = input_post("addr", "");
		$list = $this->site_model->getAddrListKeyLike($addr);

		json_return("00", "조회성공", ["list" => $list]);
	}

	function alarm_count()
	{
		# 알림 카운트
		if ($this->user->isLogin() == false) {
			return 0;
		}

		// 종 모양 알림 제거(2026-11-23): 항상 0건 (옛 화면이 이 주소를 불러도 오류가 나지 않게 남김)
		json_return("00", "조회성공", ["count" => 0]);
	}

	function get_location_data()
	{
		$step = $this->db->escape_str(input_post('step', 1));
		$sido_name = $this->db->escape_str(input_post('sido_name', ''));
		$gugun_name = $this->db->escape_str(input_post('gugun_name', ''));

		$sql = "";

		if ($step == 1) {
			$sql .= "
					SELECT sido_name, MIN(no) AS no
					FROM location_data
					WHERE step = 1
					GROUP BY sido_name
					ORDER BY sido_name ASC
				";
		} else if ($step == 2 && $sido_name) {
			$sql .= "
					SELECT gugun_name, MIN(no) AS no,
					  (SELECT MIN(no) FROM location_data WHERE step = 1 AND sido_name = '" . $sido_name . "') AS parent_no
					FROM location_data
					WHERE step = 2
					  AND sido_name = '" . $sido_name . "'
					GROUP BY gugun_name
					ORDER BY gugun_name ASC
				";
		} else if ($step == 3 && $sido_name && $gugun_name) {
			$sql .= "
					SELECT b_dong_name, MIN(no) AS no,
					  (SELECT MIN(no) FROM location_data WHERE step = 2 AND sido_name = '" . $sido_name . "' AND gugun_name = '" . $gugun_name . "') AS parent_no
					FROM location_data
					WHERE step = 3
					  AND sido_name = '" . $sido_name . "'
					  AND gugun_name = '" . $gugun_name . "'
					GROUP BY b_dong_name
					ORDER BY b_dong_name ASC
				";
		} else {
			json_return("99", "요청 파라미터 오류", null);
			return;
		}

		$result = $this->db->query($sql)->result_array();
		json_return("00", "조회 성공", $result);
	}

	function get_location_search()
	{
		$keyword = $this->db->escape_str(input_post('search_keyword', ''));

		if ($keyword) {
			$sql = "
          SELECT search_b_dong, step, MIN(no) AS no,
            MAX(search_b_dong <> TRIM(CONCAT_WS(' ', sido_name, NULLIF(gugun_name, ''), NULLIF(b_dong_name, '')))) AS alt
          FROM location_data
          WHERE search_b_dong LIKE '%{$keyword}%'
          GROUP BY search_b_dong, step
          ORDER BY search_b_dong ASC
        ";
		} else {
			json_return("99", "요청 파라미터 오류", null);
			return;
		}

		$result = $this->db->query($sql)->result_array();
		json_return("00", "조회 성공", $result);
	}

	// 지역 번호로 지역 정보 조회 (s접두사는 검색목록 주소)
	function get_location_by_no()
	{
		$tokens = array_slice(explode(',', input_post('nos', '')), 0, 3);
		$nos = array();
		foreach ($tokens as $token) {
			if (preg_match('/^s?([0-9]+)$/', trim($token), $m)) {
				$nos[] = intval($m[1]);
			}
		}
		if (empty($nos)) {
			json_return("00", "조회 성공", array());
			return;
		}

		$sql = "
				SELECT no, step, sido_name, gugun_name, b_dong_name, search_b_dong,
				  TRIM(CONCAT_WS(' ', sido_name, NULLIF(gugun_name, ''), NULLIF(b_dong_name, ''))) AS full_addr
				FROM location_data
				WHERE no IN (" . implode(',', $nos) . ")
			";
		$rows = array();
		foreach ($this->db->query($sql)->result_array() as $row) {
			$rows[$row['no']] = $row;
		}

		$result = array();
		foreach ($tokens as $token) {
			$token = trim($token);
			if (!preg_match('/^(s?)([0-9]+)$/', $token, $m) || !isset($rows[$m[2]])) continue;
			$row = $rows[$m[2]];
			$row['key'] = $token;
			$row['is_search'] = $m[1] === 's' ? 1 : 0;
			$row['addr'] = $m[1] === 's' ? $row['search_b_dong'] : $row['full_addr'];
			$result[] = $row;
		}
		json_return("00", "조회 성공", $result);
	}

	// 지역 팝업이 넘긴 주소 문자열(최대 3개) → location_data의 법정동코드·좌표
	// 팝업은 목록 탐색 때 이름 결합값("전남광주통합특별시 목포시 용당동"), 검색 때 search_b_dong("전라남도 목포시 용당동")을
	// 넘기므로 둘 다로 찾는다. 응답: {"<요청 문자열>": {bcode, lat, lng, step}} (좌표 없으면 null, 못 찾으면 키 없음)
	function get_location_geo()
	{
		$raw = $this->input->post('addrs');
		$addrs = array();
		if (is_array($raw)) {
			foreach (array_slice($raw, 0, 3) as $a) {
				$a = is_string($a) ? trim($a) : '';
				if ($a === '' || mb_strlen($a) > 100) continue;
				$addrs[] = $a;
			}
		}
		$addrs = array_values(array_unique($addrs));
		if (empty($addrs)) {
			json_return("00", "조회 성공", new stdClass());
			return;
		}

		$marks = implode(',', array_fill(0, count($addrs), '?'));
		$sql = "
				SELECT no, step, bcode, b_latitude, b_longitude, search_b_dong,
				  TRIM(CONCAT_WS(' ', sido_name, NULLIF(gugun_name, ''), NULLIF(b_dong_name, ''))) AS full_addr
				FROM location_data
				WHERE search_b_dong IN ({$marks})
				   OR TRIM(CONCAT_WS(' ', sido_name, NULLIF(gugun_name, ''), NULLIF(b_dong_name, ''))) IN ({$marks})
			";
		$rows = $this->db->query($sql, array_merge($addrs, $addrs))->result_array();

		// 같은 문자열에 여러 행이면 bcode 있음 > 좌표 있음 > no 작음 순으로 고른다
		$rank = function ($row) {
			return array(
				$row['bcode'] !== '' ? 0 : 1,
				($row['b_latitude'] !== null && $row['b_longitude'] !== null) ? 0 : 1,
				(int)$row['no'],
			);
		};
		$best = array();
		foreach ($rows as $row) {
			foreach (array_unique(array($row['search_b_dong'], $row['full_addr'])) as $key) {
				if (!in_array($key, $addrs, true)) continue;
				if (!isset($best[$key]) || $rank($row) < $rank($best[$key])) {
					$best[$key] = $row;
				}
			}
		}

		$result = array();
		foreach ($best as $key => $row) {
			$has_coord = $row['b_latitude'] !== null && $row['b_longitude'] !== null;
			$result[$key] = array(
				'bcode' => (string)$row['bcode'],
				'lat' => $has_coord ? (float)$row['b_latitude'] : null,
				'lng' => $has_coord ? (float)$row['b_longitude'] : null,
				'step' => (int)$row['step'],
			);
		}
		json_return("00", "조회 성공", empty($result) ? new stdClass() : $result);
	}

	function get_search_b_dong()
	{
		$lat = $this->db->escape_str(input_post('lat', ''));
		$lng = $this->db->escape_str(input_post('lng', ''));
		$dong = $this->db->escape_str(input_post('dong', ''));
		$nKm = $this->db->escape_str(input_post('nKm', ''));

		$sql = "";

		if ($lat && $lng && $dong && $nKm) {
			$sql .= "
SELECT 
    search_b_dong, 
    MIN(distance_km) AS distance_km
FROM (
    SELECT 
        ld1.search_b_dong,
        ROUND(
            6371 * ACOS(
                COS(RADIANS(" . $lat . ")) * COS(RADIANS(ld1.b_latitude)) *
                COS(RADIANS(ld1.b_longitude) - RADIANS(" . $lng . ")) +
                SIN(RADIANS(" . $lat . ")) * SIN(RADIANS(ld1.b_latitude))
            ),
            2
        ) AS distance_km
    FROM location_data ld1
    WHERE ld1.step = 3
    HAVING distance_km <= " . $nKm . "

    UNION ALL

    SELECT 
        ld2.search_b_dong,
        ROUND(
            6371 * ACOS(
                COS(RADIANS(center.center_lat)) *
                COS(RADIANS(ld2.b_latitude)) *
                COS(RADIANS(ld2.b_longitude) - RADIANS(center.center_lng)) +
                SIN(RADIANS(center.center_lat)) *
                SIN(RADIANS(ld2.b_latitude))
            ),
            2
        ) AS distance_km
    FROM location_data ld2
    JOIN (
        SELECT b_latitude AS center_lat, b_longitude AS center_lng
        FROM location_data
        WHERE step = 3
          AND search_b_dong LIKE '" . $dong . "'
        LIMIT 1
    ) AS center
    WHERE ld2.step = 3
    HAVING distance_km <= " . $nKm . "
) AS combined
GROUP BY search_b_dong
ORDER BY distance_km ASC;

				";
		} else {
			json_return("99", "요청 파라미터 오류", null);
			return;
		}

		$result = $this->db->query($sql)->result_array();
		json_return("00", "조회 성공", $result);
	}

	/**
	 * 이력서 소유자 정보 조회
	 */
	private function getMemberInfoByResume($ru_idx)
	{
		$sql = "
			SELECT aa.mm_idx, aa.mm_name, aa.mm_phone, aa.mm_img1, aa.mm_desc
			FROM st_member aa
			INNER JOIN st_resume bb ON aa.mm_idx = bb.mm_idx
			WHERE bb.ru_idx = '$ru_idx'
		";
		$query = $this->db->query($sql);
		return $query->row_array();
	}

	/**
	 * 채용공고 소유자 정보 조회
	 */
	private function getMemberInfoByRecruit($rc_idx)
	{
		try {
			$sql = "
				SELECT aa.mm_idx, aa.mm_name, aa.mm_phone, aa.mm_img1, aa.mm_desc
				FROM st_member aa
				INNER JOIN st_recruit bb ON aa.mm_idx = bb.mm_idx
				WHERE bb.rc_idx = '$rc_idx'
			";

			// SQL 쿼리 타임아웃 설정 (30초로 증가)
			$this->db->query("SET SESSION wait_timeout = 30");
			$query = $this->db->query($sql);
			$result = $query->row_array();
			return $result;
		} catch (Exception $e) {
			return null;
		}
	}

	/**
	 * 사용자 저장된 주소 정보 조회
	 * hr_map 등에서 초기 로드 시 사용자의 저장된 주소를 조회
	 */
	function get_addr_info()
	{
		if ($this->user->isLogin() == false) {
			json_return("90", "로그인이 필요합니다.");
			return;
		}

		$mm_idx = $this->user->getUserIdx();
		$addr_info = $this->member_model->getAddress(["mm_idx" => $mm_idx, "ad_type" => "MEMBER"]);

		if ($addr_info && !empty($addr_info["ad_addr"])) {
			json_return("00", "주소 조회 성공", [
				"ad_addr" => $addr_info["ad_addr"],
				"ad_gps_x" => isset($addr_info["ad_gps_x"]) ? $addr_info["ad_gps_x"] : "",
				"ad_gps_y" => isset($addr_info["ad_gps_y"]) ? $addr_info["ad_gps_y"] : ""
			]);
		} else {
			json_return("00", "저장된 주소 없음", [
				"ad_addr" => "",
				"ad_gps_x" => "",
				"ad_gps_y" => ""
			]);
		}
	}

	/**
	 * 광고 배너 클릭 로그 저장
	 *
	 * @param page_type (recruit/hr)
	 * @return json
	 */
	function log_ad_click()
	{
		$page_type = input_post("page_type", "");
		$mm_idx    = $this->user->isLogin() ? $this->user->getUserIdx() : null;
		$mm_type   = $this->user->isLogin() ? $this->user->getUserType() : "비회원";

		$data = array(
			"page_type"   => $page_type,
			"mm_idx"      => $mm_idx,
			"mm_type"     => $mm_type,
			"acl_ip"      => $this->common->getIpAddr(),
			"acl_session" => session_id(),
			"reg_dt"      => date("Y-m-d H:i:s"),
		);

		$this->ad_model->insertAdClickLog($data);
		json_return("00", "success");
	}

	/**
	 * 국세청 사업자등록 상태조회 중계
	 * 서비스키를 브라우저에 내리지 않도록 서버가 대신 호출한다.
	 * 요청: POST JSON {"b_no": ["1234567890"]} (사업자번호 1개, 하이픈 허용)
	 * 응답: 국세청 API 응답 JSON 그대로 (status_code, data)
	 * 회원가입 단계에서도 호출하므로 로그인 검사는 하지 않는다.
	 */
	function nts_biz_status()
	{
		header('Content-type: application/json');

		$request_method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '';
		if ($request_method !== 'POST') {
			http_response_code(405);
			echo json_encode(["status_code" => "ERROR", "msg" => "POST 요청만 가능합니다."]);
			exit;
		}

		// 요청 본문(JSON)에서 사업자번호를 꺼내 숫자 10자리만 남긴다
		$body = json_decode(file_get_contents('php://input'), true);
		$raw_list = (is_array($body) && isset($body['b_no']) && is_array($body['b_no'])) ? $body['b_no'] : [];

		$clean_list = [];
		foreach ($raw_list as $raw_no) {
			$digits = preg_replace('/[^0-9]/', '', (string) $raw_no);
			if (strlen($digits) === 10) {
				$clean_list[] = $digits;
			}
		}

		// 조회는 1건씩만 허용 (대량 조회 방지)
		if (count($clean_list) !== 1) {
			http_response_code(400);
			echo json_encode(["status_code" => "ERROR", "msg" => "사업자등록번호 형식이 올바르지 않습니다."]);
			exit;
		}

		$service_key = get_nts_service_key();
		if ($service_key === '') {
			// 키 값은 로그에 남기지 않는다 (설정 누락 여부만 기록)
			error_log('[NTS] 서비스키 환경변수가 설정되지 않았습니다.');
			http_response_code(500);
			echo json_encode(["status_code" => "ERROR", "msg" => "사업자번호 조회 설정이 없습니다."]);
			exit;
		}

		$ch = curl_init('https://api.odcloud.kr/api/nts-businessman/v1/status?serviceKey=' . $service_key);
		curl_setopt_array($ch, [
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => json_encode(["b_no" => $clean_list]),
			CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT        => 10,
			CURLOPT_SSL_VERIFYPEER => true,
		]);
		$response  = curl_exec($ch);
		$http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curl_errno = curl_errno($ch);
		curl_close($ch);

		// 통신 실패·국세청 오류 응답은 502로 넘겨 JS의 error 콜백이 처리하게 한다
		if ($response === false || $curl_errno !== 0 || $http_code !== 200) {
			error_log('[NTS] 국세청 API 호출 실패 http=' . $http_code . ' curl_errno=' . $curl_errno);
			http_response_code(502);
			echo json_encode(["status_code" => "ERROR", "msg" => "국세청 조회에 실패했습니다."]);
			exit;
		}

		echo $response;
		exit;
	}
}
