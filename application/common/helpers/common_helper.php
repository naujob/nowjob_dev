<?php if (!defined('BASEPATH')) {
	exit('No direct script access allowed');
}

# 모바일 이니시스 Hash Key 선택 (P_CHKFAKE 계산용)
# 웹 SIGN KEY(sp_shop_key, sp_test_key)와 다른 값이라 별도 컬럼을 쓴다
# 테스트/실제 판별은 웹 키 선택과 같은 조건(sp_test_yn == 'N' → 테스트)을 따른다
function get_pg_mobile_hash_key($pg_info)
{
	$is_test = (isset($pg_info["sp_test_yn"]) && $pg_info["sp_test_yn"] == "N");
	$column = $is_test ? "sp_mobile_test_hash_key" : "sp_mobile_shop_hash_key";
	$hash_key = isset($pg_info[$column]) ? (string) $pg_info[$column] : "";

	return $hash_key;
}

# 배열 확인 리턴
function in_array_return($taraget, $arr, $format = "bool")
{
	$is_array = true;
	if (!is_array($arr)) {
		$is_array = false;
	}

	if ($is_array == true) {
		if (in_array($taraget, $arr)) {
			if ($format == "check") {
				return "checked";
			} else if ($format == "select") {
				return "selected";
			} else if ($format == "bool") {
				return true;
			}
		}
	}

	if ($format == "checked") {
		return "";
	} else if ($format == "selected") {
		return "";
	} else if ($format == "bool") {
		return false;
	}
}

function equal_return($data, $target, $format = "bool")
{
	if ($data == $target) {
		if ($format == "check") {
			return "checked";
		} else if ($format == "select") {
			return "selected";
		} else if ($format == "bool") {
			return true;
		}
	} else {
		if ($format == "checked") {
			return "";
		} else if ($format == "selected") {
			return "";
		} else if ($format == "bool") {
			return false;
		}
	}
}

# GET 기본값 설정
function input_get($namne, $default = "")
{
	$CI = &get_instance();
	$val = $CI->input->get($namne);
	if ($val == null) {
		$val = $default;
	}
	return $val;
}

# POST 기본값 설정
// 검색어 정리: 앞뒤 공백을 지우고 50자까지만 쓴다 (검색 팝업 입력창 maxlength와 같은 기준)
function normalize_search_text($text)
{
	$text = trim((string) $text);
	if (mb_strlen($text, 'UTF-8') > 50) {
		$text = trim(mb_substr($text, 0, 50, 'UTF-8'));
	}
	return $text;
}

// LIKE 검색어 처리: %와 _를 글자 그대로 찾도록 앞에 \를 붙인다 (inject()는 이 두 글자를 바꾸지 않음)
// 순서: 이 함수로 LIKE 이스케이프 → inject()로 SQL 이스케이프 (\ 는 두 번 이스케이프되어 올바르게 전달됨)
function escape_like_text($text)
{
	return str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), (string) $text);
}

// 검색어를 띄어쓰기 기준으로 나눈다 (예: "강남 간호" → ["강남", "간호"])
// 앞뒤·연속 공백은 무시하고, 단어는 최대 5개까지만 쓴다 (조건이 너무 많아져 조회가 느려지는 것을 막는다)
function split_search_terms($text)
{
	$text = normalize_search_text($text);
	if ($text === '') {
		return array();
	}
	$terms = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
	return array_slice($terms, 0, 5);
}

// 검색어 안의 나이 낱말(20대 ~ 79대)을 나이 범위(sage/eage)로 바꾼다.
// 나이는 숫자 범위라서 LIKE로는 찾을 수 없으므로, 낱말을 검색어에서 빼고 범위 조건으로 넘긴다.
// 나이 낱말이 여러 개면 가장 넓은 범위로 합치고, 슬라이더 범위가 이미 있으면 두 범위가 겹치는 부분만 쓴다.
// @param array $params text, sage, eage 를 가진 검색 조건
// @return array text/sage/eage 가 바뀐 검색 조건
function apply_age_search_terms($params)
{
	$rest = array();
	$age_start = null;
	$age_end = null;
	foreach (split_search_terms(isset($params["text"]) ? $params["text"] : "") as $term) {
		// 20대 ~ 79대만 나이 낱말로 본다 (숫자만 있는 검색어는 공고번호 검색이라 건드리지 않는다)
		if (preg_match('/^([2-7])0대$/u', $term, $m)) {
			$start = (int)$m[1] * 10;
			$age_start = ($age_start === null) ? $start : min($age_start, $start);
			$age_end = ($age_end === null) ? $start + 9 : max($age_end, $start + 9);
		} else {
			$rest[] = $term;
		}
	}
	if ($age_start === null) {
		return $params;
	}

	$params["text"] = implode(" ", $rest);
	$sage = isset($params["sage"]) ? (string)$params["sage"] : "";
	$eage = isset($params["eage"]) ? (string)$params["eage"] : "";
	$new_sage = ($sage === "") ? $age_start : max((int)$sage, $age_start);
	$new_eage = ($eage === "") ? $age_end : min((int)$eage, $age_end);
	if ($new_sage > $new_eage) {
		// 겹치는 나이가 없으면 아무 공고도 걸리지 않도록 빈 범위를 넘긴다
		$new_sage = 1000;
		$new_eage = 0;
	}
	$params["sage"] = (string)$new_sage;
	$params["eage"] = (string)$new_eage;
	return $params;
}

// 검색어 안의 근무요일 낱말(평일, 주말, 월 ~ 일)을 근무요일 조건(week)으로 바꾼다.
// 요일은 rc_week 열을 LIKE로 찾는 기존 조건(week)으로 처리하므로, 낱말을 검색어에서 빼고 week 에 합친다.
// 화면에서 이미 고른 요일이 있으면 그 요일과 낱말 요일을 합친 목록(요일 중 하나)으로 본다.
// @param array $params text, week 를 가진 검색 조건
// @return array text/week 가 바뀐 검색 조건
function apply_week_search_terms($params)
{
	$day_map = array('평일' => array('월', '화', '수', '목', '금'), '주말' => array('토', '일'));
	foreach (array('월', '화', '수', '목', '금', '토', '일') as $day) {
		$day_map[$day] = array($day);
	}

	$rest = array();
	$days = array();
	foreach (split_search_terms(isset($params["text"]) ? $params["text"] : "") as $term) {
		if (isset($day_map[$term])) {
			$days = array_merge($days, $day_map[$term]);
		} else {
			$rest[] = $term;
		}
	}
	if (empty($days)) {
		return $params;
	}

	$params["text"] = implode(" ", $rest);
	$panel_days = array_filter(explode("^", (string)(isset($params["week"]) ? $params["week"] : "")));
	$params["week"] = implode("^", array_values(array_unique(array_merge($panel_days, $days))));
	return $params;
}

// 검색어 안의 등록일 낱말(오늘등록, 최근일주일, 전체)을 등록 기간(reg_days, "YYYY-MM-DD~YYYY-MM-DD")으로 바꾼다.
// 날짜 조건은 LIKE로 찾을 수 없으므로 낱말을 검색어에서 빼고 reg_days 로 넘긴다.
// 기간 낱말이 여러 개면 더 넓은 기간(최근일주일)을 쓴다. "전체"는 기간 조건 없이 낱말만 뺀다.
// 기간은 한국 시간 기준 오늘과 최근 7일(오늘 포함)로 계산한다 (목록 화면 m_list_period.js 와 같은 기준).
// @param array $params text, reg_days 를 가진 검색 조건
// @return array text/reg_days 가 바뀐 검색 조건
function apply_reg_search_terms($params)
{
	$rest = array();
	$period = null;
	$found = false;
	foreach (split_search_terms(isset($params["text"]) ? $params["text"] : "") as $term) {
		if ($term === "전체") {
			$found = true;
		} elseif ($term === "오늘등록" || $term === "최근일주일") {
			$found = true;
			if ($term === "최근일주일" || $period === null) {
				$period = ($term === "최근일주일") ? "week" : "today";
			}
		} else {
			$rest[] = $term;
		}
	}
	if (!$found) {
		return $params;
	}

	$params["text"] = implode(" ", $rest);
	if ($period === null) {
		return $params;
	}

	$now = new DateTime("now", new DateTimeZone("Asia/Seoul"));
	$to = $now->format("Y-m-d");
	$from = ($period === "week") ? $now->modify("-6 days")->format("Y-m-d") : $to;
	$params["reg_days"] = $from . "~" . $to;
	return $params;
}

function input_post($namne, $default = "")
{
	$CI = &get_instance();
	$val = $CI->input->post($namne);
	if ($val == null) {
		$val = $default;
	}
	return $val;
}

# 회원 표시명 반환 (기업회원: 회사명 → 없으면 mm_name → 없으면 "기업회원", 개인회원: mm_name)
# 기업회원 가입 시 mm_comp_name을 비워 저장하므로(회사명 미입력), 빈 값일 때 대체 이름을 사용한다.
function get_member_display_name($mem_info)
{
	if (!is_array($mem_info)) {
		return "";
	}
	if ($mem_info["mm_type"] != "COMP") {
		return $mem_info["mm_name"];
	}
	if (trim((string)$mem_info["mm_comp_name"]) != "") {
		return $mem_info["mm_comp_name"];
	}
	if (trim((string)$mem_info["mm_name"]) != "") {
		return $mem_info["mm_name"];
	}
	return "기업회원";
}

# 전체 post 값 가져온다.
function input_post_all($xss = TRUE)
{
	$CI = &get_instance();
	return $CI->input->post(NULL, $xss);
}

# 전체 post 값 가져온다.
function input_get_all($xss = TRUE)
{
	$CI = &get_instance();
	return $CI->input->get(NULL, $xss);
}

# json 데이터 결과 처리
function json_return($code, $msg = "", $arr_data = array())
{
	$CI = &get_instance();
	// 응답 문구 번역 (서비스 앱 shop 한정, 관리자·API 는 원문 그대로)
	// 화면 언어가 중국어이고 사전(ui_dict·ui_dict_extra)에 같은 문구가 있을 때만 바뀐다. 한국어 화면·사전에 없는 문구는 원문 그대로
	// 화면 언어는 site_lang() 이 정한다 (상세·지도 화면에서 보낸 요청은 m_lang_switch.js 의 X-Page-Lang 헤더로 그 화면 언어를 따른다)
	$is_shop_app = defined('APPPATH') && basename(rtrim(str_replace('\\', '/', APPPATH), '/')) === 'shop';
	if ($is_shop_app && is_string($msg) && $msg !== "" && function_exists('t')) {
		$msg = t($msg);
	}
	header('Access-Control-Allow-Origin: *');
	header('Content-type: application/json');
	echo json_encode(["code" => $code, "msg" => $msg, "data" => $arr_data]);
	//$CI->output->set_content_type('application/json')->set_output(json_encode($arr_data, JSON_UNESCAPED_UNICODE));
	exit;
}

/**
 * 국세청 사업자등록 상태조회 API 서비스키 (키 값은 코드·뷰에 두지 않는다)
 * 우선순위: 1) st_setting 테이블 (st_group='국세청', st_key='SERVICE_KEY')
 *          2) 환경변수 (환경별 _DEV/_PROD 우선, 공통 NTS_BUSINESS_SERVICE_KEY)
 * 값은 공공데이터포털에서 받은 "Encoding" 키를 그대로 넣는다 (URL에 그대로 붙여 쓴다)
 * @return string 서비스키, 설정되어 있지 않으면 빈 문자열
 */
function get_nts_service_key()
{
	// 1순위: DB 설정 (카카오 키와 같은 st_setting 방식)
	$nts_setting = getSettingInfo(["st_group" => "국세청"]);
	if (!empty($nts_setting["SERVICE_KEY"])) {
		return $nts_setting["SERVICE_KEY"];
	}

	// 2순위: 환경변수
	$environment = defined('ENVIRONMENT') ? strtolower(ENVIRONMENT) : '';
	$is_dev_env = in_array($environment, ['development', 'dev', 'local', 'test', 'testing', 'stage', 'staging'], true);

	$candidates = [
		getenv($is_dev_env ? 'NTS_BUSINESS_SERVICE_KEY_DEV' : 'NTS_BUSINESS_SERVICE_KEY_PROD'),
		getenv('NTS_BUSINESS_SERVICE_KEY'),
	];

	foreach ($candidates as $candidate) {
		if (!empty($candidate)) {
			return $candidate;
		}
	}
	return '';
}

# 최근 로그인 방식 허용 목록 (로그인 화면 배지 표시 기준)
function get_allowed_last_login_types()
{
	return array('KAKAO', 'NAVER', 'GOOGLE', 'WECHAT', 'APPLE', 'WEB');
}

# 최근 로그인 방식 저장 (세션 + 쿠키 365일) - 허용되지 않은 값은 저장하지 않음
function save_last_login_type($login_type)
{
	if (empty($login_type) || !in_array($login_type, get_allowed_last_login_types())) {
		return false;
	}
	$CI = &get_instance();
	$CI->common->setSession("last_login_type", $login_type);
	setcookie("last_login_type", $login_type, time() + (86400 * 365), "/");
	return true;
}

# 최근 로그인 방식 조회 (세션 우선, 없으면 쿠키) - 허용되지 않은 값이면 빈 문자열
function get_last_login_type()
{
	$CI = &get_instance();
	$session_value = $CI->common->getSession("last_login_type");
	$login_type = $session_value !== null ? $session_value : (isset($_COOKIE["last_login_type"]) ? $_COOKIE["last_login_type"] : null);
	if ($login_type !== null && in_array($login_type, get_allowed_last_login_types())) {
		return $login_type;
	}
	return "";
}

//체크박스 처리
function get_chk_string($chk_list, $digit = "^")
{
	$str_checked = "";
	foreach ($chk_list as $ins) {
		if ($str_checked == "") {
			$str_checked = $ins;
		} else {
			$str_checked .=  $digit . $ins;
		}
	}
	return $str_checked;
}

function check_app_type()
{
	$sUserAgent = $_SERVER['HTTP_USER_AGENT'];
	if (strpos($sUserAgent, 'iPhone') || strpos($sUserAgent, 'itouch') || strpos($sUserAgent, 'ipod')) {
	} else {
	}
}

function get_yyyymmdd($date)
{
	return str_replace("-", ".", substr($date, 0, 10));
}

# yyyy-mm-dd 리턴
function get_date($date)
{
	return substr($date, 0, 10);
}

# 요일 구하기
function get_yoil($date)
{
	if ($date == null || $date == "") {
		return "";
	}

	$yoil = array("일", "월", "화", "수", "목", "금", "토");
	return $yoil[date('w', strtotime($date))];
}

# 두날짜 비교하여 년월 구하기
function get_date_diff_txt($firstDate, $secondDate)
{
	if ($firstDate == null || $secondDate == "" || $secondDate == null || $secondDate == "") {
		return "";
	}

	$dateDifference = abs(strtotime($secondDate) - strtotime($firstDate));
	$years  = floor($dateDifference / (365 * 60 * 60 * 24));
	$months = floor(($dateDifference - $years * 365 * 60 * 60 * 24) / (30 * 60 * 60 * 24));

	if ($years > 0) {
		return $years . "년 " . $months . "개월";
	} else {
		return $months . "개월";
	}
}

function arr_implode($dig, $arr)
{
	if ($arr == null || $arr == "") {
		return "";
	} else {
		return implode($dig, $arr);
	}
}

function chk_remote_file($url)
{
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $url);
	// don't download content
	curl_setopt($ch, CURLOPT_NOBODY, 1);
	curl_setopt($ch, CURLOPT_FAILONERROR, 1);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	if (curl_exec($ch) !== FALSE) {
		return true;
	} else {
		return false;
	}
}

//엑셀 컬럼 가져오기
function excel_colnm($num)
{
	$numeric = $num % 26;
	$letter = chr(65 + $numeric);
	$num2 = intval($num / 26);
	if ($num2 > 0) {
		return excel_colnm($num2 - 1) . $letter;
	} else {
		return $letter;
	}
}

//현재 URL
function current_url()
{
	return parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
}

//웹 root 경로
// 예시: /var/www/html/
function get_base_url()
{
	return $_SERVER['DOCUMENT_ROOT'];
}

function make_token($num = 16)
{
	$token = openssl_random_pseudo_bytes(16);
	$token = bin2hex($token);
	return $token;
}

function make_unique($disit)
{
	return strtoupper(sprintf($disit . '-' . '%04x-%04x-%04x', mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)));
}

function make_pwd()
{
	return "pw" . mt_rand(100000, 999999);
}

function get_today()
{
	return Date('Y-m-d H:i:s');
}

/**
 * 검색 팝업 인기 검색어 목록 (최근 7일 검색 집계 상위 $limit개)
 * 집계가 없거나 DB 오류면 빈 배열을 돌려주며, 호출부는 빈 배열이면 인기 검색어 구역을 숨긴다.
 *
 * @param int $limit 보여 줄 개수
 * @return array 검색어 목록 (집계 결과가 없으면 빈 배열)
 */
function get_popular_search_keywords($limit = 4)
{
	$list = array();
	try {
		$CI =& get_instance();
		$CI->load->model('keywordmodel', 'keyword_model');
		$list = $CI->keyword_model->getPopularKeywordList();
	} catch (Exception $e) {
		$list = array(); // 집계 실패 시 인기 검색어를 보이지 않게 한다
	}

	$merged = array();
	foreach ($list as $kw) {
		if ($kw === '' || in_array($kw, $merged, true)) {
			continue;
		}
		$merged[] = $kw;
		if (count($merged) >= $limit) {
			break;
		}
	}
	return $merged;
}

/**
 * 검색 팝업에 고정으로 보일 인기 검색어 목록 (관리자 > 검색어 설정에서 노출 = Y 인 것, 순서대로)
 * DB 오류면 빈 배열을 돌려주며, 호출부는 빈 배열이면 해당 항목을 건너뛴다.
 *
 * @return array 검색어 목록
 */
function get_managed_popular_keywords()
{
	$list = array();
	try {
		$CI =& get_instance();
		$CI->load->model('keywordmodel', 'keyword_model');
		$rows = $CI->keyword_model->getManagedKeywordList(true);
	} catch (Exception $e) {
		return array();
	}

	foreach ($rows as $row) {
		$kw = trim((string) $row['pk_keyword']);
		if ($kw !== '' && !in_array($kw, $list, true)) {
			$list[] = $kw;
		}
	}
	return $list;
}

function get_app_result($code, $msg = "", $data = null)
{
	return array(
		"code" => $code,
		"msg" => $msg,
		"data" => $data
	);
}

function get_page_info($page, $total, $size)
{
	$paging['last_page'] = ceil($total / $size);
	$paging['current_page'] = $page;
	$paging['suffix'] = '';
	$paging['url'] =  remove_param("page", $page);

	return get_pagenation($paging);
}

function get_page_ajax($page, $total, $size)
{
	$paging['last_page'] = ceil($total / $size);
	$paging['current_page'] = $page;
	$paging['suffix'] = '';
	$paging['url'] =  remove_param("page", $page);

	return get_pagenation_ajax($paging);
}

function get_excel_null($value)
{
	if (is_numeric($value) || is_float($value)) {
		return "" . $value;
	}

	if (strtoupper($value) == "NULL" || $value == null) {
		return "";
	} else {
		return $value;
	}
}

//파라미터제거
function remove_param($param, $data)
{
	$url = $_SERVER['REQUEST_URI'];
	$url = str_replace("?" . $param . "=" . $data, "", $url);
	$url = str_replace("&" . $param . "=" . $data, "", $url);
	return $url;
}

// 이 서버 안에서 온 요청인지 판정한다 (크론·내부 배치 주소 보호용)
// 허용: 명령줄 실행, 127.0.0.1/::1, 그리고 서버가 자기 공인 IP로 자신을 부른 경우(crontab의 curl)
// REMOTE_ADDR은 실제 접속 IP라 요청 헤더로 속일 수 없다. X-Forwarded-For 같은 헤더는 보지 않는다
function is_internal_request()
{
	if (is_cli()) {
		return true;
	}
	// $client_ip: 접속한 쪽 IP, $server_ip: 이 요청을 받은 서버 쪽 IP
	$client_ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
	$server_ip = isset($_SERVER['SERVER_ADDR']) ? (string) $_SERVER['SERVER_ADDR'] : '';
	if ($client_ip === '') {
		return false;
	}
	if (in_array($client_ip, array('127.0.0.1', '::1'), true)) {
		return true;
	}
	return ($server_ip !== '' && $client_ip === $server_ip);
}

// 전화하기 실제 통화 기록: 통화 시작 시각을 "2026.12.20 14:03" 형태로 바꾼다
// call_start_at 은 웹훅이 받은 YYYYMMDDHHMMSS 문자열이거나 DATETIME 값일 수 있어 둘 다 읽는다. 못 읽으면 빈 문자열
if (!function_exists('bizcallCallTimeText')) {
	function bizcallCallTimeText($raw)
	{
		$raw = trim((string) $raw);
		if ($raw === '') {
			return '';
		}
		if (preg_match('/^(\d{4})(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})$/', $raw, $m)) {
			return $m[1] . '.' . $m[2] . '.' . $m[3] . ' ' . $m[4] . ':' . $m[5];
		}
		$ts = strtotime($raw);
		return ($ts === false) ? '' : date('Y.m.d H:i', $ts);
	}
}

// 전화하기 실제 통화 기록: 통화 시간(초)을 "3분 10초" 형태로 바꾼다 (분 단위가 없으면 "45초", 초가 0이면 "3분")
if (!function_exists('bizcallDurationText')) {
	function bizcallDurationText($sec)
	{
		$sec = max(0, (int) $sec);
		$min = intdiv($sec, 60);
		$rest = $sec % 60;
		if ($min === 0) {
			return $rest . t('초');
		}
		return $min . t('분') . ($rest > 0 ? ' ' . $rest . t('초') : '');
	}
}

// 전화하기 실제 통화 기록 HTML (PC·모바일 공용)
// 최근 통화 1줄 요약 버튼 + 상세 목록(template). 상세는 js/bizcall_call_log.js 가 팝업으로 띄운다
// 기록이 없으면 빈 문자열을 돌려 화면에 아무것도 그리지 않는다
if (!function_exists('bizcallCallLogHtml')) {
	function bizcallCallLogHtml($call_log)
	{
		$rows = (isset($call_log['rows']) && is_array($call_log['rows'])) ? $call_log['rows'] : array();
		$total = isset($call_log['total']) ? (int) $call_log['total'] : 0;
		if ($total <= 0 || empty($rows)) {
			return '';
		}

		$latest = $rows[0];
		$latest_text = bizcallCallTimeText($latest['call_start_at']) . ' · ' . bizcallDurationText($latest['duration']);

		$html = '<div class="call-log" data-field="call_log">';
		$html .= '<button type="button" class="call-log-summary js-call-log-open">';
		$html .= '<span class="call-log-label">' . htmlspecialchars(t('실제 통화'), ENT_QUOTES, 'UTF-8') . '</span>';
		$html .= '<span class="call-log-text">' . htmlspecialchars($latest_text, ENT_QUOTES, 'UTF-8') . '</span>';
		$html .= '<span class="call-log-count">' . $total . t('건') . '</span>';
		$html .= '</button>';

		// 상세 목록은 template 에 담아 두고, 버튼을 누를 때 팝업 내용으로 복사한다
		$html .= '<template class="call-log-tpl"><ul class="call-log-list">';
		foreach ($rows as $row) {
			$html .= '<li><span class="when">' . htmlspecialchars(bizcallCallTimeText($row['call_start_at']), ENT_QUOTES, 'UTF-8') . '</span>';
			$html .= '<span class="dur">' . htmlspecialchars(bizcallDurationText($row['duration']), ENT_QUOTES, 'UTF-8') . '</span></li>';
		}
		$html .= '</ul>';
		if ($total > count($rows)) {
			$html .= '<p class="call-log-more">' . t('최근') . ' ' . count($rows) . t('건만 표시합니다.') . '</p>';
		}
		$html .= '</template></div>';

		return $html;
	}
}

// 서버 내부 요청이 아니면 403으로 끝낸다. 크론·배치·진단용 주소의 맨 앞에서 부른다
// 차단한 사실은 경로만 로그에 남긴다 (IP는 웹 서버 접속 로그에 있다)
function require_internal_request()
{
	if (is_internal_request()) {
		return;
	}
	$path = isset($_SERVER['REQUEST_URI']) ? (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '';
	error_log('[CRON_BLOCK] 외부에서 내부 전용 주소 호출 차단 path=' . $path);
	header('HTTP/1.1 403 Forbidden');
	echo 'Forbidden';
	exit;
}

//SQL 인젠션 처리
// mysql_real_escape_string은 PHP 7에서 삭제되어 사이트 DB 연결(mysqli)의 이스케이프로 대체
function inject($str)
{
	// 이스케이프에 쓸 DB 연결 (요청당 한 번만 준비)
	static $db = null;
	if ($db === null) {
		$CI = &get_instance();
		$db = (isset($CI->db) && is_object($CI->db)) ? $CI->db : DB('default', true);
	}
	return $db->escape_str(is_array($str) ? $str : (string) $str);
}

function get_pagenation($configure = false)
{
	if (is_array($configure) && ($configure['last_page'] >= $configure['current_page'])) {
		$digit = strpos($configure['url'], "?") == false ? "?" : "&";
		$configure['last_page'] = (int)$configure['last_page'];

		$html_return_string = '<div class="pagination">';
		$page = (int)(($configure['current_page'] - 1) / 10) * 10;

		if (($page != 0) && ($configure['last_page'] > 10)) {
			if (($configure['last_page'] > 20) && ($configure['current_page'] > 20)) {
				$html_return_string .= '<a class="btn page-front" href="' . ($configure['url'] . $digit . 'page=1' . $configure['suffix']) . '"><span class="sr-text">맨앞으로</span></a>';
			} else {
				$html_return_string .= '<a class="btn page-front" href="' . ($configure['url'] . $digit . 'page=' . (1) . $configure['suffix']) . '"><span class="sr-text">첫 페이지</span></a>';
			}
			//$html_return_string .= '<a class="btn page-prev" href="' . ($configure['url'] . $digit . 'page=' . ($page-9) . $configure['suffix']) . '"><span class="sr-text">이전페이지</span></a>';
			$html_return_string .= '<a class="btn page-prev" href="' . ($configure['url'] . $digit . 'page=' . ($configure['current_page'] - 1) . $configure['suffix']) . '"><span class="sr-text">이전페이지</span></a>';
		} else {
			$html_return_string .= '<a class="btn page-front" href="' . ($configure['url'] . $digit . 'page=' . (1) . $configure['suffix']) . '"><span class="sr-text"><span class="sr-text">맨앞으로</span></span></a>';
			//$html_return_string .= '<a class="btn page-prev" href="' . ($configure['url'] . $digit . 'page=' . (1) . $configure['suffix']) . '"><span class="sr-text"><span class="sr-text">이전페이지</span></span></a>';
			if ($configure['current_page'] > 1) {
				$html_return_string .= '<a class="btn page-prev" href="' . ($configure['url'] . $digit . 'page=' . ($configure['current_page'] - 1) . $configure['suffix']) . '"><span class="sr-text"><span class="sr-text">이전페이지</span></span></a>';
			}
		}

		$loop_page_count = (($configure['last_page'] - $page) >= 10) ? 10 : $configure['last_page'] - $page;

		for ($i = $page + 1; $i <= $page + $loop_page_count; $i++) {
			if ($i == $configure['current_page']) {
				$html_return_string .= '<span class="page-link current">' . $i . '</span>';
			} else {
				$html_return_string .= '<a class="page-link" href="' . ($configure['url'] . $digit . 'page=' . $i . $configure['suffix']) . '">' . $i . '</a>';
			}
		}

		if (($configure['last_page'] > 10) && ($page + 10 < $configure['last_page'])) {
			//$html_return_string .= '<a class="btn page-next" href="' . ($configure['url'] . $digit . 'page=' . ($page+11) . $configure['suffix']) . '" ><span class="sr-text">다음</span></a>';
			$html_return_string .= '<a class="btn page-next" href="' . ($configure['url'] . $digit . 'page=' . ($configure['current_page'] + 1) . $configure['suffix']) . '" ><span class="sr-text">다음</span></a>';
			if (($configure['last_page'] - $page) > 20) {
				//if(is_int($configure['last_page'] / 10)) {
				//	$html_return_string .= '<a class="btn page-last" href="' . ($configure['url'] . $digit . 'page=' . (((int)($configure['last_page'] / 10))*10) . $configure['suffix']) . '"><span class="sr-text">맨뒤로</span></a>';
				//} else {
				//	$html_return_string .= '<a class="btn page-last" href="' . ($configure['url'] . $digit . 'page=' . (((int)($configure['last_page'] / 10))*10 + 1) . $configure['suffix']) . '"><span class="sr-text">맨뒤로</span></a>';
				//}
				$html_return_string .= '<a class="btn page-last" href="' . ($configure['url'] . $digit . 'page=' . ($configure['last_page']) . $configure['suffix']) . '"><span class="sr-text">맨뒤로</span></a>';
			} else {
				$html_return_string .= '<a class="btn page-last" href="' . ($configure['url'] . $digit . 'page=' . ($configure['last_page']) . $configure['suffix']) . '"><span class="sr-text">맨뒤로</span></a>';
			}
		} else {
			//$html_return_string .= '<a class="btn page-next" href="javascript:void(0);"><span class="sr-text">다음페이지</span></a>';
			if ($configure['current_page'] + 1 <= $configure['last_page']) {
				$html_return_string .= '<a class="btn page-next" href="' . ($configure['url'] . $digit . 'page=' . ($configure['current_page'] + 1) . $configure['suffix']) . '">' . ($configure['current_page'] + 1) . '</a>';
			}
			//$html_return_string .= '<a class="btn page-last" href="javascript:void(0);"><span class="sr-text">맨뒤로</span></a>';
			$html_return_string .= '<a class="btn page-last" href="' . ($configure['url'] . $digit . 'page=' . ($configure['last_page']) . $configure['suffix']) . '"><span class="sr-text">맨뒤로</span></a>';
		}

		$html_return_string .= '</div>';

		return $html_return_string;
	} else {
		return false;
	}
}

function get_pagenation_ajax($configure = false)
{
	if (is_array($configure) && ($configure['last_page'] >= $configure['current_page'])) {
		$digit = strpos($configure['url'], "?") == false ? "?" : "&";
		$configure['last_page'] = (int)$configure['last_page'];

		$html_return_string = '<div class="pagination">';
		$page = (int)(($configure['current_page'] - 1) / 10) * 10;

		if (($page != 0) && ($configure['last_page'] > 10)) {
			if (($configure['last_page'] > 20) && ($configure['current_page'] > 20)) {
				$html_return_string .= '<a class="btn page-front" href="javascript:goPage(1);"><span class="sr-text">맨앞으로</span></a>';
			} else {
				$html_return_string .= '<a class="btn page-front" href="javascript:void(0);"><span class="sr-text">첫 페이지</span></a>';
			}
			$html_return_string .= '<a class="btn page-prev" href="javascript:goPage(' . ($page - 9) . ');"><span class="sr-text">이전페이지</span></a>';
		} else {
			$html_return_string .= '<a class="btn page-front" href="javascript:goPage(1);"><span class="sr-text"><span class="sr-text">맨앞으로</span></span></a>';
			$html_return_string .= '<a class="btn page-prev" href="javascript:goPage(' . ($configure['current_page'] == '1' ? '1' : ($configure['current_page'] - 1)) . ');"><span class="sr-text"><span class="sr-text">이전페이지</span></span></a>';
		}

		$loop_page_count = (($configure['last_page'] - $page) >= 10) ? 10 : $configure['last_page'] - $page;

		for ($i = $page + 1; $i <= $page + $loop_page_count; $i++) {
			if ($i == $configure['current_page']) {
				$html_return_string .= '<span class="page-link current">' . $i . '</span>';
			} else {
				$html_return_string .= '<a class="page-link" href="javascript:goPage(' . ($i) . ');">' . $i . '</a>';
			}
		}

		if (($configure['last_page'] > 10) && ($page + 10 < $configure['last_page'])) {
			$html_return_string .= '<a class="btn page-next" href="javascript:goPage(' . (($page + 11)) . ');"><span class="sr-text">다음</span></a>';
			if (($configure['last_page'] - $page) > 20) {
				if (is_int($configure['last_page'] / 10)) {
					$html_return_string .= '<a class="btn page-last" href="javascript:goPage(' . (((int)($configure['last_page'] / 10)) * 10) . ');"><span class="sr-text">다음페이지</span></a>';
				} else {
					$html_return_string .= '<a class="btn page-last" href="javascript:goPage(' . (((int)($configure['last_page'] / 10)) * 10 + 1) . ');"><span class="sr-text">맨뒤로</span></a>';
				}
			}
		} else {
			$html_return_string .= '<a class="btn page-next" href="javascript:goPage(' . ($configure['current_page'] == $configure['last_page'] ? $configure['last_page'] : ($configure['current_page'] + 1)) . ');"><span class="sr-text">다음페이지</span></a>';
			$html_return_string .= '<a class="btn page-last" href="javascript:goPage(' . ($configure['last_page']) . ');"><span class="sr-text">맨뒤로</span></a>';
		}

		$html_return_string .= '</div>';

		return $html_return_string;
	} else {
		return false;
	}
}

function get_pagenation_mobile($configure = false)
{
	if (is_array($configure) && ($configure['last_page'] >= $configure['current_page'])) {
		$digit = strpos($configure['url'], "?") == false ? "?" : "&";
		$configure['last_page'] = (int)$configure['last_page'];

		$html_return_string = '<div class="box-pagenation"><ul>';
		$page = (int)(($configure['current_page'] - 1) / 5) * 5;

		if (($page != 0) && ($configure['last_page'] > 5)) {
			$html_return_string .= '<li class="prev"><a href="' . ($configure['url'] . $digit . 'page=' . ($page - 4) . $configure['suffix']) . '"><img src="/resource/shop/basic/mobile/img/icon/angle-left.svg" /></a></li>';
		} else {
			$html_return_string .= '<li class="prev disable"><a href="javascript:void(0);"><img src="/resource/shop/basic/mobile/img/icon/angle-left.svg" /></a></li>';
		}

		$loop_page_count = (($configure['last_page'] - $page) >= 5) ? 5 : $configure['last_page'] - $page;

		for ($i = $page + 1; $i <= $page + $loop_page_count; $i++) {
			if ($i == $configure['current_page']) {
				$html_return_string .= '<li><a href="' . ($configure['url'] . $digit . 'page=' . $i . $configure['suffix']) . '" class="current">' . $i . '</a></li>';
			} else {
				$html_return_string .= '<li><a href="' . ($configure['url'] . $digit . 'page=' . $i . $configure['suffix']) . '">' . $i . '</a></li>';
			}
		}

		if (($configure['last_page'] > 5) && ($page + 5 < $configure['last_page'])) {
			if (($configure['last_page'] - $page) > 5) {
				$html_return_string .= '<li class="next"><a href="' . ($configure['url'] . $digit . 'page=' . ($page + 6) . $configure['suffix']) . '" class="nextpage"><img src="/resource/shop/basic/mobile/img/icon/angle-right.svg" /></a></li>';
			}
		} else {
			$html_return_string .= '<li class="next disable"><a href="javascript:void(0);" class="nextpage"><img src="/resource/shop/basic/mobile/img/icon/angle-right.svg" /></a></li>';
		}

		$html_return_string .= '</ul></div>';

		return $html_return_string;
	} else {
		return false;
	}
}

function device_type()
{
	// 앱이면 모바일(M)로 판단 (헤더 또는 user-agent 이름표 기준)
	if (get_app_os_type() !== '') {
		return "M";
	}

	$mobilechk = '/(iPod|iPad|iPhone|Android|BlackBerry|SymbianOS|SCH-M\d+|Opera Mini|Windows CE|Nokia|SonyEricsson|webOS|PalmOS)/i';
	if (empty($_SERVER['HTTP_USER_AGENT'])) {
		return "W";
	}

	if (preg_match($mobilechk, $_SERVER['HTTP_USER_AGENT'])) {
		return "M";
	} else {
		return "W";
	}
}


function go_location($loc, $msg = "")
{
	if ($msg != "") {
		$msg = str_replace("'", "\'", $msg);
		echo "<script>alert('" . $msg . "');</script>";
	}

	if (strpos($loc, "http") === false) {
		$loc = get_current_domain() . $loc;
	}

	redirect($loc, 'refresh');
	exit;
}

/**
 * SNS 간편로그인을 팝업 창에서 시작했는지 여부
 * 로그인 화면(login.php)이 팝업을 열기 전에 oauth_popup=1 쿠키를 설정한다.
 */
function is_oauth_popup_request()
{
	return isset($_COOKIE["oauth_popup"]) && $_COOKIE["oauth_popup"] === "1";
}

/**
 * 팝업에서 끝난 SNS 로그인 결과를 본창(로그인 화면)에 전달하고 팝업을 닫는다.
 * 본창은 $loc으로 이동하며, $msg가 있으면 이동 전에 안내한다. 이후 실행은 중단된다.
 *
 * @param string $loc  본창이 이동할 주소 (상대 경로 또는 같은 도메인 URL)
 * @param string $msg  본창에 띄울 안내 문구 (없으면 빈 문자열)
 */
function oauth_popup_relay($loc, $msg = "")
{
	$payload = json_encode(
		["type" => "nowjob-oauth-done", "next" => $loc, "msg" => $msg],
		JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
	);
	echo "<script>
		(function() {
			var data = " . $payload . ";
			// 본창 로그인 화면이 같은 사이트 채널로 결과를 받는다 (COOP로 opener가 끊겨도 동작)
			if (typeof BroadcastChannel !== 'undefined') {
				var ch = new BroadcastChannel('nowjob_oauth');
				ch.postMessage(data);
				ch.close();
			} else if (window.opener) {
				window.opener.postMessage(data, window.location.origin);
			}
			window.close();
			// 팝업이 스스로 닫히지 않는 경우 화면이 빈 채로 남지 않도록 다음 주소로 이동
			setTimeout(function() {
				location.replace(data.next);
			}, 300);
		})();
	</script>";
	exit;
}

/**
 * SNS 콜백의 페이지 이동: 팝업이면 본창에 전달, 아니면 기존 go_location과 동일하게 이동
 */
function oauth_go($loc, $msg = "")
{
	if (is_oauth_popup_request()) {
		oauth_popup_relay($loc, $msg);
	}
	go_location($loc, $msg);
}

function go_href($loc, $msg = "")
{
	if ($msg != "") {
		$msg = str_replace("'", "\'", $msg);
		echo "<script>alert('" . $msg . "');</script>";
	}

	if (strpos($loc, "http") === false) {
		//$loc = get_current_domain() . $loc;
	}

	header('HTTP/1.1 301 Moved Permanently');
	header('Location: ' . $loc);
	exit;
}

// 로그인 후 돌아갈 경로가 안전한 내부 경로인지 검사 (오픈 리다이렉트 방지)
if (!function_exists('is_safe_return_path')) {
	function is_safe_return_path($path)
	{
		if (!is_string($path) || $path === '' || strlen($path) > 255) {
			return false;
		}
		// "/"로 시작해야 하고, "//"나 "/\" 는 외부 호스트로 해석되므로 거부
		if ($path[0] !== '/' || (isset($path[1]) && ($path[1] === '/' || $path[1] === '\\'))) {
			return false;
		}
		if (strpos($path, '\\') !== false) {
			return false;
		}
		// 개행 등 제어문자 포함 거부
		if (preg_match('/[\x00-\x1F\x7F]/', $path)) {
			return false;
		}
		// 로그인 페이지로 되돌아가는 루프 방지
		if (strpos($path, '/member/login') === 0 || strpos($path, '/member/nowjob_login') === 0) {
			return false;
		}
		return true;
	}
}

// 로그인 필요 페이지에서 로그인 화면으로 보내기 전에 원래 목적지를 세션에 저장
if (!function_exists('set_login_return_url')) {
	function set_login_return_url($path)
	{
		if (!is_safe_return_path($path)) {
			return;
		}
		$_SESSION['login_return_url'] = array('url' => $path, 'time' => time());
	}
}

// 저장된 복귀 경로를 1회용으로 꺼냄 (10분 지나면 무효)
if (!function_exists('pop_login_return_url')) {
	function pop_login_return_url()
	{
		$saved = isset($_SESSION['login_return_url']) ? $_SESSION['login_return_url'] : null;
		unset($_SESSION['login_return_url']);

		if (!is_array($saved) || !isset($saved['url']) || !isset($saved['time'])) {
			return '';
		}
		if (time() - (int) $saved['time'] > 600) {
			return '';
		}
		return is_safe_return_path($saved['url']) ? $saved['url'] : '';
	}
}

function go_back($msg = "")
{
	if ($msg != "") {
		$msg = str_replace("'", "\'", $msg);
		echo "<script>alert('" . $msg . "');</script>";
	}
	echo "<script>history.go(-1);</script>";
	exit;
}

function get_current_domain()
{
	return $location = 'https://' . $_SERVER['HTTP_HOST'];
}

//API 호출
function sys_api($api_name, $data)
{
	$post_field_string = http_build_query($data, '', '&');
	$ch = curl_init(); // curl 초기화
	curl_setopt($ch, CURLOPT_URL, "http://api.sysnet.kr/app/" . $api_name);	// url 지정하기
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);	// 요청결과를 문자열로 반환
	curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);	// connection timeout : 10초
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);	// 원격 서버의 인증서가 유효한지 검사 여부
	curl_setopt($ch, CURLOPT_POSTFIELDS, $post_field_string);	// POST DATA
	curl_setopt($ch, CURLOPT_POST, true);	// POST 전송 여부
	$response = curl_exec($ch);
	//echo $response;
	curl_close($ch);
	$data = json_decode($response, true);
	return $data;
}

function call_curl_post($url, $data)
{
	$post_field_string = http_build_query($data, '', '&');
	$ch = curl_init(); // curl 초기화
	curl_setopt($ch, CURLOPT_URL, $url);	// url 지정하기
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);	// 요청결과를 문자열로 반환
	curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);	// connection timeout : 10초
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);	// 원격 서버의 인증서가 유효한지 검사 여부
	curl_setopt($ch, CURLOPT_POSTFIELDS, $post_field_string);	// POST DATA
	curl_setopt($ch, CURLOPT_POST, true);	// POST 전송 여부
	$response = curl_exec($ch);
	curl_close($ch);
	$data = json_decode($response, true);
	return $data;
}

function call_curl_get($url)
{
	$ch = curl_init(); // curl 초기화
	curl_setopt($ch, CURLOPT_URL, $url);	// url 지정하기
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);	// 요청결과를 문자열로 반환
	curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);	// connection timeout : 10초
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);	// 원격 서버의 인증서가 유효한지 검사 여부
	$response = curl_exec($ch);
	curl_close($ch);
	$data = json_decode($response, true);
	return $data;
}

function curl_post_normal($url, $data)
{
	$post_field_string = http_build_query($data, '', '&');
	$ch = curl_init(); // curl 초기화
	curl_setopt($ch, CURLOPT_URL, $url);	// url 지정하기
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);	// 요청결과를 문자열로 반환
	curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);	// connection timeout : 10초
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);	// 원격 서버의 인증서가 유효한지 검사 여부
	curl_setopt($ch, CURLOPT_POSTFIELDS, $post_field_string);	// POST DATA
	curl_setopt($ch, CURLOPT_POST, true);	// POST 전송 여부
	$response = curl_exec($ch);

	return $response;
}



//암호화
function sys_encrypt($str, $secret_key = 'secret key', $secret_iv = 'secret iv')
{
	$key = hash('sha256', $secret_key);
	$iv = substr(hash('sha256', $secret_iv), 0, 16);
	return str_replace(
		"=",
		"",
		base64_encode(
			openssl_encrypt($str, "AES-256-CBC", $key, 0, $iv)
		)
	);
}

function sys_decrypt($str, $secret_key = 'secret key', $secret_iv = 'secret iv')
{
	$key = hash('sha256', $secret_key);
	$iv = substr(hash('sha256', $secret_iv), 0, 16);
	return openssl_decrypt(
		base64_decode($str),
		"AES-256-CBC",
		$key,
		0,
		$iv
	);
}

//자동 로그인 토큰 생성 (관리자 전용, 60초 유효)
//형식: base64url("mm_idx|만료시각|HMAC-SHA256") / 서명 키(auto_login_secret)가 없으면 빈 문자열
function make_auto_login_token($mm_idx)
{
	$CI = &get_instance();
	$secret = $CI->config->item('auto_login_secret');
	if (!$secret) {
		return '';
	}

	$payload = $mm_idx . '|' . (time() + 60);
	$sig = hash_hmac('sha256', $payload, $secret);
	return rtrim(strtr(base64_encode($payload . '|' . $sig), '+/', '-_'), '=');
}

//자동 로그인 토큰 검증 → 성공 시 mm_idx, 실패(위조/만료/설정 없음) 시 false
function verify_auto_login_token($token)
{
	$CI = &get_instance();
	$secret = $CI->config->item('auto_login_secret');
	if (!$secret || $token === '' || $token === null) {
		return false;
	}

	$parts = explode('|', base64_decode(strtr($token, '-_', '+/')));
	if (count($parts) != 3) {
		return false;
	}
	list($mm_idx, $expire, $sig) = $parts;

	//서명 비교는 시간차 공격을 막기 위해 전체 길이를 모두 비교 (hash_equals는 PHP 5.6+라 직접 구현)
	$expect = hash_hmac('sha256', $mm_idx . '|' . $expire, $secret);
	if (strlen($expect) != strlen($sig)) {
		return false;
	}
	$diff = 0;
	for ($i = 0; $i < strlen($expect); $i++) {
		$diff |= ord($expect[$i]) ^ ord($sig[$i]);
	}
	if ($diff !== 0) {
		return false;
	}

	if ((int) $expire < time() || !ctype_digit((string) $mm_idx)) {
		return false;
	}
	return $mm_idx;
}

//설정정보로 스토어 키값 획득
function get_store_key($setting)
{
	return sys_encrypt(($setting["st_admin_type"] == "admin" ? "admin" : $setting["st_store_code"]), $setting["st_sec_key"], $setting["st_sec_vi"]);
}

function get_site_domain()
{
	$server_name = $_SERVER['SERVER_NAME'];
	$server_name = str_replace("admin.", "", $server_name);
	$server_name = str_replace("home.", "", $server_name);
	$server_name = str_replace("api.", "", $server_name);
	return "https://" . $server_name;
}

function get_admin_domain()
{
	$server_name = $_SERVER['SERVER_NAME'];
	$server_name = str_replace("admin.", "", $server_name);
	$server_name = str_replace("home.", "", $server_name);
	return "http://" . "admin." . $server_name;
}

function file_ext($filename)
{
	if ($filename == "") {
		return "";
	}
	$fileinfo = pathinfo($filename);
	$ext = $fileinfo['extension'];
	return $ext;
}

function file_remove($path)
{
	if ($path != "") {
		if (is_file(get_base_url() . $path) == true) {
			unlink(get_base_url() . $path);
		}
	}
}

/* 소수점 계산 오류 수정 */
function toFixed($value, $digit = 0)
{
	return fixedPos($value) * numFloor(abs($value), $digit);
}

function numFloor($value, $digit)
{
	return floor($value * pow(10, $digit)) / pow(10, $digit);
}

function fixedPos($n = 1)
{
	if ($n > 0) {
		return 1;
	} else {
		return -1;
	}
}


//캐싱 css
function getCachCss($path)
{
	return "<link type='text/css' rel='stylesheet' href='" . $path . "?vs=" . getFileVersion($path) . "' />\n";
}

//캐싱 js
function getCashJs($path)
{
	return "<script src='" . $path . "?vs=" . getFileVersion($path) . "'></script>\n";
}


//파일 수정시간 세션설정
function getFileVersion($filepath)
{
	if (file_exists(getcwd() . $filepath)) {
		return  filemtime(getcwd() . $filepath);
	} else {
		return  "failversion";
	}
}

/**
 * Firebase 서비스 계정 JSON 파일 경로 결정 (키 경로를 읽는 곳은 이 함수 하나)
 * 우선순위: 1) 환경별 환경변수(_DEV/_PROD) 2) 공통 환경변수
 * 웹 폴더 안의 파일은 찾지 않는다 (키는 /etc/nowjob/ 같은 웹 밖 경로를 환경변수로 지정)
 * @return string 존재하는 키 파일 경로, 없으면 빈 문자열
 */
function get_firebase_service_account_path()
{
	$environment = defined('ENVIRONMENT') ? strtolower(ENVIRONMENT) : '';
	$is_dev_env = in_array($environment, ['development', 'dev', 'local', 'test', 'testing', 'stage', 'staging'], true);

	$candidate_paths = [];

	// 1) 환경별 전용 환경변수 우선
	if ($is_dev_env) {
		$env_service_account_file = getenv('FIREBASE_SERVICE_ACCOUNT_PATH_DEV');
		if (!$env_service_account_file) {
			$env_service_account_file = getenv('CHAT_FIREBASE_SERVICE_ACCOUNT_PATH_DEV');
		}
	} else {
		$env_service_account_file = getenv('FIREBASE_SERVICE_ACCOUNT_PATH_PROD');
		if (!$env_service_account_file) {
			$env_service_account_file = getenv('CHAT_FIREBASE_SERVICE_ACCOUNT_PATH_PROD');
		}
	}
	if (!empty($env_service_account_file)) {
		$candidate_paths[] = $env_service_account_file;
	}

	// 2) 공통 환경변수
	$env_service_account_file = getenv('FIREBASE_SERVICE_ACCOUNT_PATH');
	if (!$env_service_account_file) {
		$env_service_account_file = getenv('CHAT_FIREBASE_SERVICE_ACCOUNT_PATH');
	}
	if (!empty($env_service_account_file)) {
		$candidate_paths[] = $env_service_account_file;
	}

	// 웹 폴더 안의 파일명 규칙 fallback은 쓰지 않는다 (키는 웹 밖 환경변수 경로에만 둔다)

	// 존재하는 첫 번째 파일을 채택
	foreach ($candidate_paths as $candidate_path) {
		if (!empty($candidate_path) && file_exists($candidate_path)) {
			return $candidate_path;
		}
	}

	return '';
}

# FCM 발송 (HTTP v1 API 버전)
# Firebase Admin SDK를 사용한 새로운 API
function sendFcm($info, $token_list)
{
	// 디버그 로그 추가


	// 토큰 로그 추가
	//error_log("FCM 발송 시도 - 제목: " . (isset($info['title']) ? $info['title'] : '없음') . ", 토큰 개수: " . (is_array($token_list) ? count($token_list) : 0));

	// 입력값 검증
	if (!is_array($info) || !isset($info['title']) || !isset($info['body'])) {
	
		//error_log("FCM 발송 실패 - 필수 정보 누락 (title, body)");
		return [
			'success' => false,
			'error' => '필수 정보가 누락되었습니다 (title, body)',
			'result' => null
		];
	}

	// body 값이 0이거나 빈 값인 경우 기본값 설정
	if ($info['body'] === 0 || $info['body'] === '0' || empty($info['body'])) {
	
		$info['body'] = "알림이 도착했습니다.";
	}

	if (!is_array($token_list) || empty($token_list)) {
		//error_log("FCM 발송 실패 - 토큰 리스트가 비어있음");
		return [
			'success' => false,
			'error' => '토큰 리스트가 비어있습니다',
			'result' => null
		];
	}

	// 토큰 상세 로그 추가
	foreach ($token_list as $index => $token) {
		//error_log("FCM 토큰[" . $index . "]: " . (strlen($token) > 20 ? substr($token, 0, 20) . '...' : $token));
	}

	// 환경 판별 (아래 프로젝트 ID 선택에도 사용)
	$environment = defined('ENVIRONMENT') ? strtolower(ENVIRONMENT) : '';
	$is_dev_env = in_array($environment, ['development', 'dev', 'local', 'test', 'testing', 'stage', 'staging'], true);

	// 서비스 계정 키 경로는 get_firebase_service_account_path()에서만 결정한다
	$service_account_file = get_firebase_service_account_path();

	// 서비스 계정 키 파일 존재 확인
	if (empty($service_account_file) || !file_exists($service_account_file)) {
		
		return [
			'success' => false,
			'error' => 'Firebase 서비스 계정 파일을 찾을 수 없습니다',
			'result' => null
		];
	}

	// FCM HTTP v1 API 설정 (환경변수 > 서비스계정 > 기본값)
	$service_account_json = json_decode(file_get_contents($service_account_file), true);
	if ($is_dev_env) {
		$project_id = getenv('CHAT_FIREBASE_PROJECT_ID_DEV');
	} else {
		$project_id = getenv('CHAT_FIREBASE_PROJECT_ID_PROD');
	}
	if (!$project_id) {
		$project_id = getenv('CHAT_FIREBASE_PROJECT_ID');
	}
	if (!$project_id && is_array($service_account_json) && isset($service_account_json['project_id'])) {
		$project_id = $service_account_json['project_id'];
	}
	if (!$project_id) {
		$project_id = 'nowjob-cb256';
	}
	$fcmUrl = "https://fcm.googleapis.com/v1/projects/{$project_id}/messages:send";

	// jwt 토큰 생성 및 액세스 토큰 획득
	$access_token = getFirebaseAccessToken($service_account_file);
	if (!$access_token) {
	
		return [
			'success' => false,
			'error' => 'Firebase Access Token 생성 실패',
			'result' => null
		];
	}

	// iOS 배지 숫자: 종 모양 알림 제거(2026-11-23)로 항상 0 (배지 숨김)
	$badge_count = 0;

	// FCM HTTP v1 API 메시지 구성
	$messages = [];

	foreach ($token_list as $token) {
		// 토큰 유효성 검사
		if (empty($token) || $token === null || $token === '') {
			
			continue;
		}

		// 각 알림마다 고유한 notificationId 생성 (네이티브 앱의 PendingIntent 고유성 보장을 위해)
		// 타임스탬프 + 마이크로초 + 랜덤 값 조합으로 고유성 보장
		$notificationId = (int)((microtime(true) * 1000) % PHP_INT_MAX) + mt_rand(1, 1000);

	

		$message = [
			'message' => [
				'token' => $token,
				// notification 페이로드 제거: 안드로이드 13+에서 OS가 알림을 자동 생성하여 onMessageReceived()가 호출되지 않음
				// data 페이로드만 사용하여 onMessageReceived()가 항상 호출되도록 보장
				'data' => [
					'title' => $info['title'],
					'body' => $info['body'],
					'url' => isset($info['url']) ? $info['url'] : '',
					'type' => isset($info['type']) ? $info['type'] : 'general',
					'timestamp' => (string)time(),
					'notificationId' => (string)$notificationId,  // 네이티브 앱에서 PendingIntent의 requestCode로 사용
					'click_action' => isset($info['url']) ? $info['url'] : ''
				],
				'android' => [
					'priority' => 'high',  // 메시지 우선순위 (high로 설정 시 즉시 전달)
					'ttl' => '3600s'
					// android.notification 제거: data 페이로드만 사용하여 클라이언트에서 커스텀 알림 생성
				],
				'apns' => [
					'headers' => [
						'apns-priority' => '10',
						'apns-push-type' => 'alert'  // iOS 알림 타입 명시 (소리 재생을 위해 필수)
					],
					'payload' => [
						'aps' => [
							'alert' => [
								'title' => $info['title'],
								'body' => $info['body']
							],
							'sound' => 'default',  // iOS 알림 소리 (커스텀 사운드 사용 시 네이티브 앱에 파일 추가 필요)
							'badge' => $badge_count  // 실제 미확인 알림 개수로 설정
						],
						'url' => isset($info['url']) ? $info['url'] : ''  // iOS용 커스텀 데이터 (알림 클릭 시 이동할 URL)
					]
				]
			]
		];
		$messages[] = $message;
	}

	$headers = [
		'Authorization: Bearer ' . $access_token,
		'Content-Type: application/json'
	];

	// cURL 초기화 및 설정
	$ch = curl_init();
	if (!$ch) {
		return [
			'success' => false,
			'error' => 'cURL 초기화 실패',
			'result' => null
		];
	}

	// FCM HTTP v1 API는 한 번에 하나의 메시지만 전송 가능
	$results = [];
	$success_count = 0;
	$fail_count = 0;

	// 테스트용: 토큰이 유효하지 않은 경우 건너뛰기


	foreach ($messages as $message) {
		// 재시도 로직 (최대 3회)
		$max_retries = 3;
		$retry_count = 0;
		$message_sent = false;

		while ($retry_count < $max_retries && !$message_sent) {
			$retry_count++;
		
			curl_setopt($ch, CURLOPT_URL, $fcmUrl);
			curl_setopt($ch, CURLOPT_POST, true);
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
			curl_setopt($ch, CURLOPT_TIMEOUT, 30); // 30초 타임아웃
			curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10); // 10초 연결 타임아웃

			// cURL 실행
			
			$result = curl_exec($ch);
			$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
			$error = curl_error($ch);
		

			// 결과 처리
			if ($error) {
				
				if ($retry_count >= $max_retries) {
					$fail_count++;
					$results[] = [
						'token' => $message['message']['token'],
						'success' => false,
						'error' => 'cURL 오류 (재시도 완료): ' . $error,
						'http_code' => $httpCode,
						'retry_count' => $retry_count
					];
					$message_sent = true; // 재시도 완료
				} else {
					// 재시도 대기 (지수 백오프)
					$wait_time = pow(2, $retry_count - 1); // 1초, 2초, 4초
					
					sleep($wait_time);
				}
			} else if ($result === false) {
			
				if ($retry_count >= $max_retries) {
					$fail_count++;
					$results[] = [
						'token' => $message['message']['token'],
						'success' => false,
						'error' => 'FCM 서버 응답 없음 (재시도 완료)',
						'http_code' => $httpCode,
						'retry_count' => $retry_count
					];
					$message_sent = true; // 재시도 완료
				} else {
					// 재시도 대기
					$wait_time = pow(2, $retry_count - 1);
				
					sleep($wait_time);
				}
			} else {
				$json_result = json_decode($result, true);
				if (json_last_error() !== JSON_ERROR_NONE) {
				
					if ($retry_count >= $max_retries) {
						$fail_count++;
						$results[] = [
							'token' => $message['message']['token'],
							'success' => false,
							'error' => 'JSON 파싱 오류 (재시도 완료): ' . json_last_error_msg(),
							'http_code' => $httpCode,
							'result' => $result,
							'retry_count' => $retry_count
						];
						$message_sent = true; // 재시도 완료
					} else {
						// 재시도 대기
						$wait_time = pow(2, $retry_count - 1);
					
						sleep($wait_time);
					}
				} else {
					$success = ($httpCode >= 200 && $httpCode < 300);
					if ($success) {
						$success_count++;
					
						$results[] = [
							'token' => $message['message']['token'],
							'success' => true,
							'error' => null,
							'http_code' => $httpCode,
							'result' => $json_result,
							'retry_count' => $retry_count
						];
						$message_sent = true; // 성공
					} else {
						// HTTP 오류 상세 정보 추출
						$error_code = null;
						$error_message = null;
						if (isset($json_result['error'])) {
							$error_code = isset($json_result['error']['code']) ? $json_result['error']['code'] : null;
							$error_message = isset($json_result['error']['message']) ? $json_result['error']['message'] : null;

							// FCM 에러 코드 추출
							if (isset($json_result['error']['details']) && is_array($json_result['error']['details'])) {
								foreach ($json_result['error']['details'] as $detail) {
									if (isset($detail['errorCode'])) {
										$error_code = $detail['errorCode'];
										break;
									}
								}
							}
						}

						// iOS 토큰 타입 감지 (토큰 길이로 판단)
						$token_length = strlen($message['message']['token']);
						$is_ios_token = ($token_length > 140); // iOS FCM 토큰은 보통 150자 이상

					

						// SENDER_ID_MISMATCH 같은 특정 에러는 재시도하지 않음
						$should_retry = true;
						if ($error_code === 'SENDER_ID_MISMATCH' || $error_code === 'UNREGISTERED') {
							$should_retry = false; // 재시도해도 의미 없음
							
						}

						if ($retry_count >= $max_retries || !$should_retry) {
							$fail_count++;
							$results[] = [
								'token' => $message['message']['token'],
								'success' => false,
								'error' => $error_message ? $error_message : ('HTTP 오류 (재시도 완료): ' . $httpCode),
								'http_code' => $httpCode,
								'error_code' => $error_code,
								'error_message' => $error_message,
								'result' => $json_result,
								'retry_count' => $retry_count,
								'token_type' => $is_ios_token ? 'iOS' : 'Android'
							];
							$message_sent = true; // 재시도 완료
						} else {
							// 재시도 대기
							$wait_time = pow(2, $retry_count - 1);
							
							sleep($wait_time);
						}
					}
				}
			}
		}
	}

	// cURL 리소스 정리
	curl_close($ch);

	// 최종 결과 반환
	$overall_success = ($success_count > 0);


	return [
		'success' => $overall_success,
		'error' => $overall_success ? null : '모든 메시지 전송 실패',
		'success_count' => $success_count,
		'fail_count' => $fail_count,
		'total_count' => count($messages),
		'results' => $results
	];
}

/**
 * AI 매칭 PUSH 알림 발송
 * @param int $receiver_mm_idx 수신자 회원 idx
 * @param string $type 수신자 타입 ('COMP' or 'MEM')
 * @param string $target_name 대상 이름 (이력서명 또는 공고명)
 * @param int $target_idx 대상 idx (ru_idx 또는 rc_idx)
 * @param int $item_count 이번에 함께 알리는 매칭 건수 (2건 이상이면 매칭 목록 화면으로 연결)
 */
function sendMatchPush($receiver_mm_idx, $type, $target_name, $target_idx, $item_count = 1)
{
	try {
		// 토큰 조회 - 정상 회원(mm_status='Y')만 (탈퇴 후 앱 실행으로 push_yn이 다시 Y가 되어도 발송 안 되게)
		$CI =& get_instance();
		$token_result = $CI->db->query(
			"SELECT ifnull(d.token,'') as token, d.push_yn
			 FROM st_member_device d
			 INNER JOIN st_member m ON m.mm_idx = d.mm_idx AND m.mm_status = 'Y'
			 WHERE d.mm_idx = ? AND d.push_yn = 'Y'
			 ORDER BY d.up_dt DESC LIMIT 1",
			array($receiver_mm_idx)
		);
		$token_info = $token_result->row_array();

		// 토큰 없으면 조용히 return
		if (!$token_info || empty($token_info['token'])) {
			\error_log("[AI 매칭 PUSH] 토큰 없음 - mm_idx: " . $receiver_mm_idx . ", type: " . $type);
			return false;
		}

		// 메시지 구성 (타입별 분기)
		if ($type === 'COMP') {
			// 기업 수신: 이력서 매칭
			$info = array(
				'title' => 'NowJob AI 매칭',
				'body' => '추천인재가 매칭되었습니다.',
				'url' => '/resume/hr_post/' . $target_idx . '?from=match',
				'type' => 'match_resume'
			);
		} else {
			// 개인 수신: 공고 매칭
			$info = array(
				'title' => 'NowJob AI 매칭',
				'body' => '추천공고가 매칭되었습니다.',
				'url' => '/recruit/job_post/' . $target_idx . '?from=match',
				'type' => 'match_recruit'
			);
		}

		// 여러 건을 한 번에 알릴 때는 상세 화면 대신 매칭 목록 화면으로 연결 (SMS 링크 규칙과 동일)
		if ((int)$item_count > 1) {
			$info['url'] = ($type === 'COMP' ? '/compage/match_list' : '/mypage/match_list') . '?from=match';
		}

		// PUSH 발송
		$token_list = array($token_info['token']);
		$result = sendFcm($info, $token_list);

		// 발송 결과 로그
		if (isset($result['success']) && $result['success']) {
			\error_log("[AI 매칭 PUSH] 발송 성공 - mm_idx: " . $receiver_mm_idx . ", type: " . $type . ", target: " . $target_name);
			return true;
		} else {
			$error_msg = isset($result['error']) ? $result['error'] : '미상의 오류';
			\error_log("[AI 매칭 PUSH] 발송 실패 - mm_idx: " . $receiver_mm_idx . ", type: " . $type . ", error: " . $error_msg);
			return false;
		}
	} catch (Exception $e) {
		// 예외 발생 시에도 호출부로 전파되지 않도록 로그만 남김
		\error_log("[AI 매칭 PUSH] 예외 발생 - mm_idx: " . $receiver_mm_idx . ", error: " . $e->getMessage());
		return false;
	}
}

/**
 * Firebase Access Token 생성 함수
 * @param string $service_account_file 서비스 계정 JSON 파일 경로
 * @return string|false Access Token 또는 false
 */
function getFirebaseAccessToken($service_account_file)
{
	

	// 서비스 계정 파일 읽기
	$service_account = json_decode(file_get_contents($service_account_file), true);
	if (!$service_account) {
		
		return false;
	}

	// 액세스 토큰 캐시: Google 발급 토큰은 1시간 유효하므로 만료 5분 전까지 재사용 (요청마다 새로 받지 않음)
	$cache_file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'nowjob_fcm_token_' . md5($service_account['client_email']) . '.json';
	if (is_file($cache_file)) {
		$cached = json_decode((string) @file_get_contents($cache_file), true);
		if (is_array($cached) && !empty($cached['access_token']) && isset($cached['expires_at']) && $cached['expires_at'] > time() + 300) {
			return $cached['access_token'];
		}
	}

	// JWT 헤더
	$header = [
		'alg' => 'RS256',
		'typ' => 'JWT'
	];

	// JWT 페이로드
	$now = time();
	$payload = [
		'iss' => $service_account['client_email'],
		'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
		'aud' => 'https://oauth2.googleapis.com/token',
		'exp' => $now + 3600, // 1시간
		'iat' => $now
	];

	// JWT 생성
	$header_encoded = base64url_encode(json_encode($header));
	$payload_encoded = base64url_encode(json_encode($payload));
	$signature_input = $header_encoded . '.' . $payload_encoded;

	// 개인키로 서명
	$private_key = $service_account['private_key'];
	$signature = '';
	openssl_sign($signature_input, $signature, $private_key, OPENSSL_ALGO_SHA256);
	$signature_encoded = base64url_encode($signature);

	$jwt = $signature_input . '.' . $signature_encoded;

	// Google OAuth2 토큰 요청
	$token_url = 'https://oauth2.googleapis.com/token';
	$post_data = [
		'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
		'assertion' => $jwt
	];

	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $token_url);
	curl_setopt($ch, CURLOPT_POST, true);
	curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	curl_setopt($ch, CURLOPT_TIMEOUT, 30);

	$response = curl_exec($ch);
	$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	$error = curl_error($ch);
	curl_close($ch);

	if ($error) {
		error_log("[FCM_TOKEN] 토큰 요청 curl 오류: " . $error);
		
		return false;
	}

	if ($http_code !== 200) {
		error_log("[FCM_TOKEN] 토큰 발급 실패 HTTP " . $http_code);
		
		return false;
	}

	$token_data = json_decode($response, true);
	if (!$token_data || !isset($token_data['access_token'])) {
	
		return false;
	}


	// 발급받은 토큰을 캐시에 저장 (다른 사용자가 읽지 못하도록 권한 600을 먼저 적용)
	$expires_in = isset($token_data['expires_in']) ? (int) $token_data['expires_in'] : 3600;
	@touch($cache_file);
	@chmod($cache_file, 0600);
	@file_put_contents($cache_file, json_encode(['access_token' => $token_data['access_token'], 'expires_at' => time() + $expires_in]), LOCK_EX);

	return $token_data['access_token'];
}

/**
 * Base64 URL 인코딩
 * @param string $data 인코딩할 데이터
 * @return string Base64 URL 인코딩된 문자열
 */
function base64url_encode($data)
{
	return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}


# GPS정보로 주소 검색
//카카오 rest api 함수
function kakaoRestApi($type, $parameter = array(), $content_type = 'json')
{
	// Request 정보
	$host = "https://dapi.kakao.com";
	$setting = getSettingInfo(["st_group" => "카카오"]);
	$api_key = isset($setting["REST_API_KEY"]) ? $setting["REST_API_KEY"] : "";
	$headers = array("Authorization: KakaoAK {$api_key}");

	$query = http_build_query($parameter);

	$path = "";

	switch ($type) {
		case "coord2address":      // 좌표로 주소변환
			$path = "/v2/local/geo/coord2address";
			break;

		case "address":            // 주소 검색
			$path = "/v2/local/search/address";
			break;

		case "coord2regioncode":   // 좌표로 행정구역정보 받기
			$path = "/v2/local/geo/coord2regioncode";
			break;

		default:
			// 올바른 API 구분이 아닌 경우 return;
			return array('api_result' => false, 'err_msg' => 'API 구분을 올바르게 입력해 주세요.');
	}

	$opts = array(
		CURLOPT_URL => $host . $path . '.' . $content_type . '?' . $query,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_SSL_VERIFYPEER => false,
		CURLOPT_SSLVERSION => 1,
		CURLOPT_HEADER => false,
		CURLOPT_HTTPHEADER => $headers
	);

	$curl_session = curl_init();
	curl_setopt_array($curl_session, $opts);
	$return_data = curl_exec($curl_session);

	// response 정보
	$decode = json_decode($return_data, true);

	if (curl_errno($curl_session)) {
		throw new Exception(curl_error($curl_session));
		$decode['api_result'] = false;
	} else {
		curl_close($curl_session);
		$decode['api_result'] = true;
	}

	return $decode;
}

if (!function_exists('get_bcode_by_coord')) {
	/**
	 * 좌표로 법정동 코드(10자리) 조회
	 * 카카오 coord2regioncode 응답 중 region_type='B'(법정동) 항목의 code를 돌려준다.
	 * @param string $x 경도
	 * @param string $y 위도
	 * @return string 법정동 코드 10자리, 없거나 실패하면 ''
	 */
	function get_bcode_by_coord($x, $y)
	{
		if ($x === '' || $y === '' || $x === null || $y === null) {
			return '';
		}
		try {
			$res = kakaoRestApi("coord2regioncode", ["x" => $x, "y" => $y]);
			foreach ($res['documents'] ?? [] as $doc) {
				if (($doc['region_type'] ?? '') === 'B' && !empty($doc['code'])) {
					return (string)$doc['code'];
				}
			}
		} catch (Exception $e) {
			error_log("GPS_BCODE 실패 x={$x} y={$y} msg=" . $e->getMessage());
		}
		return '';
	}
}

/**
 * 디버그 로그 기록 함수
 * @param string $message 로그 메시지
 * @param string $type 로그 타입 (INFO, ERROR, DEBUG)
 * @param array $data 추가 데이터
 */
function debug_log($message, $type = 'INFO', $data = [])
{
	// 로그 비활성화 처리 - 로그 기록하지 않음
	return;
	
	$log_dir = './debug_log';
	if (!is_dir($log_dir)) {
		mkdir($log_dir, 0755, true);
	}

	$log_file = $log_dir . '/debug_' . date('Y-m-d') . '.log';
	$timestamp = date('Y-m-d H:i:s');
	$log_message = "[{$timestamp}] [{$type}] {$message}";

	if (!empty($data)) {
		$log_message .= " | DATA: " . json_encode($data, JSON_UNESCAPED_UNICODE);
	}

	$log_message .= PHP_EOL;

	//file_put_contents($log_file, $log_message, FILE_APPEND | LOCK_EX);
}

/**
 * 제안보내기 디버그 로그
 * @param string $step 단계
 * @param string $message 메시지
 * @param array $data 데이터
 */
function proposal_debug_log($step, $message, $data = [])
{
	
}

/**
 * 간편로그인(SNS) 전화번호를 숫자만 남긴 형식으로 정규화
 * "010-9002-5528" → "01090025528", "+82 10-9002-5528" → "01090025528"
 * @param string $phone 원본 전화번호
 * @return string 숫자만 있는 전화번호 (없으면 빈 문자열)
 */
if (!function_exists('normalizeSnsPhone')) {
	function normalizeSnsPhone($phone)
	{
		$digits = preg_replace('/[^0-9]/', '', (string)$phone);
		// 국제번호(82) 형식이면 국내 번호(0 + 나머지)로 변환 (국내 번호는 0으로 시작하므로 충돌 없음)
		if (strpos($digits, '82') === 0 && strlen($digits) >= 11) {
			$digits = '0' . substr($digits, 2);
		}
		return $digits;
	}
}

/**
 * 간편로그인 회원가입 시 전화번호로 기존 회원 존재 여부 확인
 * @param string $phone 전화번호
 * @return array ["is_duplicate" => bool, "message" => string]
 */
function checkDuplicatePhoneForSns($phone)
{
	$CI = &get_instance();
	$result = ["is_duplicate" => false, "message" => ""];

	if (empty($phone)) {
		return $result;
	}

	// 전화번호 형식 정규화 (하이픈 제거)
	$normalized_phone = preg_replace('/[^0-9]/', '', $phone);

	// SQL로 전화번호 조회 (하이픈 제거 후 비교)
	// DB에는 '010-9002-5528' 형식으로 저장되어 있으므로 REPLACE로 하이픈 제거 후 비교
	$query = "SELECT * FROM st_member 
			  WHERE REPLACE(REPLACE(REPLACE(mm_phone, '-', ''), ' ', ''), '.', '') = '" . $CI->db->escape_str($normalized_phone) . "' 
			  AND mm_status = 'Y' 
			  LIMIT 1";
	$db_result = $CI->db->query($query);
	$mem_info = $db_result->row_array();

	if ($mem_info != null && !empty($mem_info)) {
		// 이미 가입된 회원인 경우
		// 가입 경로별 알림 문구 생성
		$join_type = isset($mem_info["mm_join_type"]) ? strtoupper($mem_info["mm_join_type"]) : "";
		// 접속사(로/으로/에서)는 한국어 조사라 번역하지 않음. 플랫폼명과 안내 문구만 번역
		if ($join_type === "WEB" || $join_type === "PASS") {
			$provider_label = t("핸드폰번호");
			$postposition = "로";
		} elseif ($join_type === "NAVER") {
			$provider_label = t("네이버");
			$postposition = "로";
		} elseif ($join_type === "KAKAO") {
			$provider_label = t("카카오톡");
			$postposition = "으로";
		} elseif ($join_type === "APPLE") {
			$provider_label = t("애플");
			$postposition = "로";
		} elseif ($join_type === "GOOGLE") {
			$provider_label = t("구글");
			$postposition = "에서";
		} elseif ($join_type === "WECHAT") {
			$provider_label = t("위쳇");
			$postposition = "으로";
		} else {
			$provider_label = "NOWJOB"; // 자체 서비스명(고유명사)이라 번역하지 않음
			$postposition = "에서";
		}

		$result["is_duplicate"] = true;
		$result["message"] = $provider_label . $postposition . t(" 이미 가입된 전화번호 입니다.");
		$result["join_type"] = $join_type;
		$result["mm_phone"] = $mem_info["mm_phone"]; // 중복 회원의 전화번호
	} else {
		// 활성 회원이 없으면 15일 이내 탈퇴 회원 확인 → 재가입 차단 (중복 계정 팝업이 아닌 탈퇴 안내)
		// is_withdrawn=true, join_type 없음 → 호출부는 탈퇴 문구만 보여준다
		$CI->load->model('membermodel', 'member_model');
		$withdrawn = $CI->member_model->findRecentWithdrawn(["phone" => $normalized_phone]);
		if ($withdrawn != null) {
			$result["is_duplicate"] = true;
			$result["is_withdrawn"] = true;
			$result["message"] = withdrawn_message($withdrawn);
		}
	}

	return $result;
}

/**
 * 서버가 본인 번호로 확인한 전화번호를 세션에 기록 (중복 계정 팝업의 자동 로그인 허용용, 10분)
 * - 기록하는 곳: 카카오·네이버 서버 OAuth 콜백(제공자 API가 준 번호), 문자 인증 성공
 * - 클라이언트가 보낸 번호(앱 SNS 로그인 POST, 사용자가 입력한 번호)는 기록하지 않는다
 * @param string $phone  전화번호 (형식 무관, 숫자만 저장)
 * @param string $source 확인 출처 (KAKAO_OAUTH, NAVER_OAUTH, SMS 등, 로그용)
 */
function set_verified_phone($phone, $source)
{
	$CI = &get_instance();
	$normalized_phone = preg_replace('/[^0-9]/', '', $phone);
	if ($normalized_phone == "") {
		return;
	}
	$CI->common->setSession("VERIFIED_PHONE", [
		"phone" => $normalized_phone,
		"source" => $source,
		"expire" => time() + 600,
	]);
}

/**
 * 세션의 확인된 전화번호와 일치하고 만료 전이면 true (사용 즉시 삭제, 1회용)
 * @param string $phone 전화번호 (형식 무관)
 * @return bool
 */
function consume_verified_phone($phone)
{
	$CI = &get_instance();
	$normalized_phone = preg_replace('/[^0-9]/', '', $phone);
	$verified = $CI->common->getSession("VERIFIED_PHONE");
	if ($normalized_phone == "" || !is_array($verified) || !isset($verified["phone"], $verified["expire"])) {
		return false;
	}
	if ($verified["phone"] !== $normalized_phone || (int)$verified["expire"] < time()) {
		return false;
	}
	$CI->common->removeSession("VERIFIED_PHONE");
	return true;
}

/**
 * 확인된 전화번호의 본인확인 출처를 삭제하지 않고 조회 (유효하지 않으면 빈 문자열)
 * consume_verified_phone 호출 전에 사용해서 어떤 수단으로 본인확인했는지 알아낸다
 * @param string $phone 전화번호 (형식 무관)
 * @return string 출처 (예: KAKAO_OAUTH, NAVER_OAUTH, KAKAO_APP, SMS)
 */
function peek_verified_phone_source($phone)
{
	$CI = &get_instance();
	$normalized_phone = preg_replace('/[^0-9]/', '', $phone);
	$verified = $CI->common->getSession("VERIFIED_PHONE");
	if ($normalized_phone == "" || !is_array($verified) || !isset($verified["phone"], $verified["expire"], $verified["source"])) {
		return "";
	}
	if ($verified["phone"] !== $normalized_phone || (int)$verified["expire"] < time()) {
		return "";
	}
	return $verified["source"];
}

/**
 * 본인확인 출처를 최근 로그인 방식 코드로 변환
 * KAKAO_OAUTH / KAKAO_APP → KAKAO, SMS → WEB (휴대폰 문자 인증), 알 수 없으면 빈 문자열
 * @param string $source 본인확인 출처
 * @return string 로그인 방식 코드
 */
function get_login_type_from_verified_source($source)
{
	if ($source == "SMS") {
		return "WEB";
	}
	if (preg_match('/^([A-Z]+)_(OAUTH|APP)$/', $source, $matches)) {
		return $matches[1];
	}
	return "";
}

/**
 * 주소에서 시/도 부분을 제거 또는 축약하는 함수
 * JavaScript의 fRemoveBigAdrJS와 동일한 로직 (PHP 버전)
 */
function removeBigAddr($addr) {
	if (empty($addr) || !is_string($addr)) {
		return '';
	}

	$raw = trim($addr);
	if (empty($raw)) {
		return '';
	}

	// 쉼표 포함 시 첫 토큰만 사용
	$parts = explode(',', $raw);
	$firstPart = trim($parts[0]);

	// 시/도 부분 제거 또는 축약
	$replacements = array(
		'서울특별시 ' => '서울시 ',
		'경기도 ' => '',
		'강원특별자치도 ' => '',
		'충청남도 ' => '',
		'충청북도 ' => '',
		'경상남도 ' => '',
		'경상북도 ' => '',
		'전라남도 ' => '',
		'전북특별자치도 ' => '',
		'제주특별자치도 ' => '',
		'전남광주통합특별시 ' => '전남광주통합시 ',
		'세종특별자치시 ' => '세종시 ',
		'광주광역시 ' => '광주시 ',
		'인천광역시 ' => '인천시 ',
		'울산광역시 ' => '울산시 ',
		'부산광역시 ' => '부산시 ',
		'대구광역시 ' => '대구시 ',
		'대전광역시 ' => '대전시 ',
		'경기 ' => '',
		'강원 ' => '',
		'충남 ' => '',
		'충북 ' => '',
		'경남 ' => '',
		'경북 ' => '',
		'전남 ' => '',
		'전북 ' => '',
		'제주 ' => ''
	);

	foreach ($replacements as $from => $to) {
		$firstPart = str_replace($from, $to, $firstPart);
	}

	// 공백으로 분리하여 토큰 수 확인
	$tokens = explode(' ', $firstPart);
	$tokenCount = count($tokens);

	if ($tokenCount >= 3) {
		// 동/면/읍 등 행정구역 단위로 끝나는 토큰 찾기 (괄호 포함 처리)
		$districtSuffixes = ['동', '면', '읍'];
		$districtToken = null;

		foreach ($tokens as $token) {
			// 괄호 제거
			$cleanToken = trim($token, '()');
			// 동/면/읍 등으로 끝나는지 확인
			foreach ($districtSuffixes as $suffix) {
				if (strlen($cleanToken) > strlen($suffix) &&
					substr($cleanToken, -strlen($suffix)) === $suffix) {
					$districtToken = $cleanToken;
					break 2;
				}
			}
		}

		// 동/면/읍이 있으면 첫 토큰 + 동 조합 반환
		if ($districtToken) {
			return trim($tokens[0] . ' ' . $districtToken);
		}

		// 동/면/읍이 없으면 기존 로직 (도로명/번지 기반)
		// 세 번째 토큰이 숫자를 포함하면 첫 두 토큰만 사용
		if (preg_match('/\d/', $tokens[2])) {
			return trim($tokens[0] . ' ' . $tokens[1]);
		}
		// 세 번째 토큰이 숫자를 포함하지 않으면 첫 번째 + 세 번째 토큰 사용
		return trim($tokens[0] . ' ' . $tokens[2]);
	}

	// 3개 미만의 토큰이면 그대로 반환
	return trim($firstPart);
}

/**
 * 공고 등록 임시저장(site_log) 데이터에서 모집기간(rc_sdate, rc_edate) 추출
 * 모바일 3단계 플로우(스텝3의 rc_sdate/rc_edate)와 웹 플로우(스텝1의 rc_date 복합 문자열)
 * 저장 형식이 서로 달라 compage_proc.php의 최종 등록 로직과 동일한 우선순위로 파싱한다
 * @param array $step1 site_log 스텝1 데이터
 * @param array $step3 site_log 스텝3 데이터
 * @return array [rc_sdate, rc_edate] ("Y-m-d H:i:s" 형식, 없으면 빈 문자열)
 */
if (!function_exists('get_draft_recruit_dates')) {
	function get_draft_recruit_dates($step1, $step3)
	{
		$rc_sdate = "";
		$rc_edate = "";

		if (isset($step3["rc_sdate"]) && isset($step3["rc_edate"]) && !empty($step3["rc_sdate"]) && !empty($step3["rc_edate"])) {
			// 모바일 버전: 스텝3에 rc_sdate, rc_edate가 있음
			$rc_sdate = $step3["rc_sdate"] . " 00:00:00";
			$rc_edate = $step3["rc_edate"] . " 23:59:59";
		} elseif (isset($step1["rc_date"]) && !empty($step1["rc_date"])) {
			// 웹 버전: 스텝1의 rc_date를 파싱
			// 형식1: "[모집시작일] 2025-10-22 ~ [모집종료일] 2025-12-22"
			// 형식2: "2025-10-22 ~ 2025-12-22"
			// 형식3: "2025.10.22 ~ 2025.12.22" (Flatpickr altInput)
			$rc_date = $step1["rc_date"];
			$rc_date = str_replace(".", "-", $rc_date);
			$rc_date = str_replace("[모집시작일]", "", $rc_date);
			$rc_date = str_replace("[모집종료일]", "", $rc_date);

			$date_parts = explode(" ~ ", trim($rc_date));
			if (count($date_parts) == 2) {
				$start_date = trim($date_parts[0]);
				$end_date = trim($date_parts[1]);

				if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) {
					$rc_sdate = $start_date . " 00:00:00";
					$rc_edate = $end_date . " 23:59:59";
				}
			}
		} elseif (isset($step1["rc_sdate"]) && isset($step1["rc_edate"])) {
			// 기존 형식 지원
			$rc_sdate = $step1["rc_sdate"] . " 00:00:00";
			$rc_edate = $step1["rc_edate"] . " 23:59:59";
		}

		return array($rc_sdate, $rc_edate);
	}
}

// 대행 공고 등록 계정 회원번호 (st_code 대행공고/계정)
if (!function_exists('agencyMmIdx')) {
	function agencyMmIdx()
	{
		static $mm_idx = null;
		if ($mm_idx === null) {
			$CI = &get_instance();
			$row = $CI->db->get_where("st_code", ["cd_grp" => "대행공고", "cd_key" => "계정"])->row_array();
			$mm_idx = $row ? (int) $row["cd_val"] : 0;
		}
		return $mm_idx;
	}
}

// 대행 공고 등록 계정인지
if (!function_exists('isAgencyMember')) {
	function isAgencyMember($mm_idx)
	{
		return (int) $mm_idx > 0 && (int) $mm_idx === agencyMmIdx();
	}
}

// 대행 공고면 회원 정보의 상호·연락처를 공고에 적힌 업체 것으로 바꿈
if (!function_exists('agencyMemInfo')) {
	function agencyMemInfo($mem_info, $info)
	{
		if (!is_array($mem_info) || !is_array($info)) {
			return $mem_info;
		}
		if (!empty($info["rc_comp_name"])) {
			$mem_info["mm_comp_name"] = $info["rc_comp_name"];
		}
		if (!empty($info["rc_phone"])) {
			$mem_info["mm_phone"] = $info["rc_phone"];
		}
		return $mem_info;
	}
}
