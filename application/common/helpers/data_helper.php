<?php if (!defined('BASEPATH')) {
	exit('No direct script access allowed');
}

// 웹 다국어 헬퍼(t, site_lang, lang_url) 로드
// application/common/config/ 는 git 추적 대상이 아니라(.gitignore) autoload.php 대신 자동 로드되는 이 파일에서 불러온다.
require_once __DIR__ . '/i18n_helper.php';

/**
 * 반응형 이미지 변형 URL 가져오기
 * img_upload_responsive()가 한 장을 sm(400)/md(800)/lg(1200)으로 만들어 두므로,
 * DB에 저장된 lg URL에서 경로만 바꿔 원하는 크기를 꺼낸다.
 *
 * @param string $url  저장된 이미지 URL (보통 lg)
 * @param string $size sm | md | lg
 */
if (!function_exists('get_img_variant')) {
	function get_img_variant($url, $size)
	{
		if ($url == "") {
			return "";
		}
		// 반응형으로 올린 이미지가 아니면 그대로 사용
		if (preg_match('#/resize/(sm|md|lg)/#', $url) != 1) {
			return $url;
		}
		return preg_replace('#/resize/(sm|md|lg)/#', '/resize/' . $size . '/', $url);
	}
}

/**
 * srcset 속성값 생성 (브라우저가 화면 크기/해상도에 맞는 변형을 고른다)
 * 반응형 이미지가 아니면 빈 문자열 → 호출부에서 srcset을 붙이지 않는다.
 */
if (!function_exists('get_img_srcset')) {
	function get_img_srcset($url)
	{
		if ($url == "" || preg_match('#/resize/(sm|md|lg)/#', $url) != 1) {
			return "";
		}
		return get_img_variant($url, "sm") . " 400w, "
			. get_img_variant($url, "md") . " 800w, "
			. get_img_variant($url, "lg") . " 1200w";
	}
}

/**
 * 채용공고 목록 정렬용 seed 가져오기
 * - 1페이지(새로 진입/검색 변경)에서 새 seed를 만들어 세션에 저장한다
 * - 2페이지 이후는 세션의 seed를 재사용해 페이지 사이 중복/누락을 막는다
 * - seed로 정렬하면 같은 방문 안에서는 순서가 유지되고, 다시 진입하면 순서가 바뀐다
 *
 * @param int  $page 요청 페이지 번호
 * @param bool $keep true면 세션에 seed가 있을 때 1페이지여도 기존 seed를 그대로 쓴다 (언어 전환처럼 같은 목록을 다시 받을 때)
 * @return int 정렬 seed
 */
if (!function_exists('resolveRecruitListSeed')) {
	function resolveRecruitListSeed($page, $keep = false)
	{
		$seed = isset($_SESSION["RECRUIT_LIST_SEED"]) ? (int) $_SESSION["RECRUIT_LIST_SEED"] : 0;
		// 언어 전환은 같은 화면의 번역본만 받아야 하므로 순서(seed)를 바꾸지 않는다
		if ($keep && $seed > 0) {
			return $seed;
		}
		if ((int) $page <= 1 || $seed <= 0) {
			$seed = mt_rand(1, 2147483646);
			$_SESSION["RECRUIT_LIST_SEED"] = $seed;
		}
		return $seed;
	}
}

/**
 * 인재(이력서) 목록 정렬용 seed 가져오기 — resolveRecruitListSeed()와 같은 규칙, 세션 키만 다르다
 * - 1페이지에서 새 seed를 만들어 세션에 저장, 2페이지 이후·keep=true(언어 전환)는 세션 seed를 재사용
 *
 * @param int  $page 요청 페이지 번호
 * @param bool $keep true면 세션 seed가 있을 때 1페이지여도 기존 seed를 그대로 쓴다
 * @return int 정렬 seed
 */
if (!function_exists('resolveResumeListSeed')) {
	function resolveResumeListSeed($page, $keep = false)
	{
		$seed = isset($_SESSION["RESUME_LIST_SEED"]) ? (int) $_SESSION["RESUME_LIST_SEED"] : 0;
		if ($keep && $seed > 0) {
			return $seed;
		}
		if ((int) $page <= 1 || $seed <= 0) {
			$seed = mt_rand(1, 2147483646);
			$_SESSION["RESUME_LIST_SEED"] = $seed;
		}
		return $seed;
	}
}

/**
 * 업체 광고(C001~C004) 기간별 가격표 — 관리자/PC/모바일이 모두 이 표만 사용한다
 * - 키: 결제 기간(일) / days: 실제 노출일(보너스 포함) / point: 차감 포인트 / bonus: 보너스일
 * - 가격을 바꿀 때는 이 표만 수정한다 (화면 JS도 json_encode로 이 표를 받아 쓴다)
 *
 * @return array [pm_code => [duration => ['days'=>int, 'point'=>int, 'bonus'=>int]]]
 */
if (!function_exists('getPromotionPlanTable')) {
	function getPromotionPlanTable()
	{
		// 결제 기간 => 실제 노출일 (C001~C004 공통)
		$days = array(5 => 6, 10 => 13, 20 => 27, 30 => 40);
		// 상품별 결제 기간 => 차감 포인트
		$points = array(
			"C001" => array(5 => 30000, 10 => 60000, 20 => 120000, 30 => 180000), // 추천공고등록
			"C002" => array(5 => 10000, 10 => 20000, 20 => 40000, 30 => 60000),  // 점프업(4시간)
			"C003" => array(5 => 5000, 10 => 10000, 20 => 20000, 30 => 30000),   // 점프업(8시간)
			"C004" => array(5 => 10000, 10 => 20000, 20 => 40000, 30 => 60000),  // 지금뜨는 업체
		);

		$table = array();
		foreach ($points as $pm_code => $point_list) {
			foreach ($point_list as $duration => $point) {
				$table[$pm_code][$duration] = array(
					"days" => $days[$duration],
					"point" => $point,
					"bonus" => $days[$duration] - $duration,
				);
			}
		}
		return $table;
	}
}

/**
 * 업체 광고 시작/종료일시와 차감 포인트 계산 (서버 저장 시 사용)
 * - 종료일시 = 시작일시 + 실제 노출일 - 1초 (예: 11-02 10:00 시작 5일권 → 11-08 09:59:59)
 * - 표에 없는 상품/기간이거나 시작일시 형식이 틀리면 null → 호출부에서 거절한다
 *
 * @param string $pm_code     상품 코드 (C001~C004)
 * @param string $pm_duration 결제 기간(일)
 * @param string $pm_sdate    시작일시 "Y-m-d H:i" (관리자 화면은 "Y-m-d 9:0"처럼 한 자리로 보냄)
 * @return array|null ['pm_sdate'=>..., 'pm_edate'=>..., 'point'=>int, 'days'=>int]
 */
if (!function_exists('calcPromotionPlan')) {
	function calcPromotionPlan($pm_code, $pm_duration, $pm_sdate)
	{
		$table = getPromotionPlanTable();
		$duration = (int) $pm_duration;
		if (!isset($table[$pm_code][$duration]) || (string) $duration !== (string) $pm_duration) {
			return null;
		}
		if (preg_match('/^(\d{4})-(\d{2})-(\d{2}) (\d{1,2}):(\d{1,2})$/', trim($pm_sdate), $m) != 1) {
			return null;
		}
		if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1]) || (int) $m[4] > 23 || (int) $m[5] > 59) {
			return null;
		}
		$start_ts = mktime((int) $m[4], (int) $m[5], 0, (int) $m[2], (int) $m[3], (int) $m[1]);

		$plan = $table[$pm_code][$duration];
		return array(
			"pm_sdate" => date("Y-m-d H:i:s", $start_ts),
			"pm_edate" => date("Y-m-d H:i:s", strtotime("+" . $plan["days"] . " days", $start_ts) - 1),
			"point" => $plan["point"],
			"days" => $plan["days"],
		);
	}
}

//배너 리스트
function getBannerList($bg_code, $limit = 50)
{
	$db = DB('default', true);
	$bg_code = inject($bg_code);
	$sql = "SELECT bn.*
		 FROM st_banner_group bg
		inner join st_banner bn
	    	on bg.bg_idx = bn.bg_idx
		where bg.bg_status = 'Y'
		and bn.bn_status = 'Y'
		and bg.bg_code = '$bg_code'
		and (bn_period_type = 'A' OR ((date_format(bn_sdate,'%Y%m%d') <= date_format(now(),'%Y%m%d') and date_format(bn_edate,'%Y%m%d') >= date_format(now(),'%Y%m%d'))))
		order by bn.bn_sort desc,bn_idx desc
		limit 0,$limit
	";

	$qry = $db->query($sql);
	$list = $qry->result_array();

	$result = "";
	$device_type = device_type();

	$banner_list = [];
	foreach ($list as $row) {
		if (!isBannerInSchedule($row)) {
			continue;
		}
		$bn_name = $row["bn_name"];
		$bn_text1 = $row["bn_text1"];
		$bn_text2 = $row["bn_text2"];
		$bn_text3 = $row["bn_text3"];

		$bn_link_type = ($row["bn_link_type"] == "C" ? "_self" : ($row["bn_link_type"] == "N" ? "N" : "_blank"));
		$bn_link = $row["bn_link"];
		$bn_bg_color = $row["bn_bg_color"];
		$bg_img = $row["bn_pc_img"];
		$bg_thumb = $row["bn_m_img"];
		$bn_link_yn = "N";

		if ($bn_link == "") {
			$bn_link = "javascript:void(0);";
			$bn_link_type = "_self";
		}

		if ($bn_link_type != "N" && $bn_link != "") {
			$bn_link_yn = "Y";
		}

		$style = "";
		if ($bn_bg_color != "") {
			$style .= "background:#$bn_bg_color;";
		}

		$banner_list[] = [
			"bd_idx" => $row["bn_idx"],
			"bn_name" => $bn_name,
			"bn_text1" => $bn_text1,
			"bn_text2" => $bn_text2,
			"bn_text3" => $bn_text3,
			"bn_link_yn" => $bn_link_yn,
			"bn_link_type" => $bn_link_type,
			"bn_link" => $bn_link,
			"bn_bg_color" => $bn_bg_color,
			"bg_img" => $bg_img,
			"bg_thumb" => $bg_thumb,
			"style" => $style,
		];
	}

	return $banner_list;
}

# 배너 요일·시간 노출 조건
function isBannerInSchedule($row)
{
	$days = isset($row["bn_days"]) ? trim((string) $row["bn_days"]) : "";
	if ($days !== "" && !in_array(date("w"), explode(",", $days), true)) {
		return false;
	}
	$stime = isset($row["bn_stime"]) ? (string) $row["bn_stime"] : "";
	$etime = isset($row["bn_etime"]) ? (string) $row["bn_etime"] : "";
	if ($stime === "" || $etime === "" || $stime === $etime) {
		return true;
	}
	$now = date("H:i");
	return $stime < $etime ? ($now >= $stime && $now < $etime) : ($now >= $stime || $now < $etime);
}

# 모바일 애드센스 대체 배너
function mobileAdBannerHtml()
{
	static $list = null;
	static $script_done = false;
	if ($list === null) {
		$list = getBannerList("BN00990001", 10);
		// 기본 배너 (관리자 등록 배너와 함께 노출)
		$default_banners = [
			["def_nyang1", "냥타일", "nyangtile1.jpg", "https://play.google.com/store/apps/details?id=smile.nyangtile"],
			["def_nyang2", "냥타일", "nyangtile2.jpg", "https://play.google.com/store/apps/details?id=smile.nyangtile"],
			["def_nyang3", "냥타일", "nyangtile3.jpg", "https://play.google.com/store/apps/details?id=smile.nyangtile"],
			["def_tteok1", "떡도쿠", "tteokdoku1.jpg", "https://play.google.com/store/apps/details?id=smile.tteokdoku"],
			["def_tteok2", "떡도쿠", "tteokdoku2.jpg", "https://play.google.com/store/apps/details?id=smile.tteokdoku"],
		];
		foreach ($default_banners as $d) {
			$list[] = [
				"bd_idx" => $d[0],
				"bn_name" => $d[1],
				"bn_link_yn" => "Y",
				"bn_link_type" => "_blank",
				"bn_link" => $d[3],
				"bg_img" => "/resource/shop/mobile/img/ad/" . $d[2],
			];
		}
		// 아이폰 앱에서는 플레이스토어 링크 배너 제외
		if (!empty($list) && get_app_os_type() === "ios") {
			$list = array_values(array_filter($list, function ($b) {
				return stripos($b["bn_link"], "intent://") !== 0 && stripos($b["bn_link"], "market://") !== 0 && stripos($b["bn_link"], "play.google.com") === false;
			}));
		}
	}
	if (empty($list)) {
		return "";
	}
	// 광고 자리마다 배너 30%, 애드센스 70%
	if (mt_rand(1, 100) > 30) {
		return "";
	}
	$bn = $list[array_rand($list)];
	$img = htmlspecialchars($bn["bg_img"], ENT_QUOTES, "UTF-8");
	if ($img === "") {
		return "";
	}
	$alt = htmlspecialchars($bn["bn_name"], ENT_QUOTES, "UTF-8");
	$img_tag = '<img src="' . $img . '" alt="' . $alt . '" loading="lazy" style="display:block;width:100%;height:auto;border-radius:8px;">';
	if ($bn["bn_link_yn"] === "Y") {
		$href = htmlspecialchars($bn["bn_link"], ENT_QUOTES, "UTF-8");
		$html = '<a href="' . $href . '" target="' . $bn["bn_link_type"] . '" class="js-m-ad-banner" data-bn="' . htmlspecialchars((string) $bn["bd_idx"], ENT_QUOTES, "UTF-8") . '" style="display:block;">' . $img_tag . '</a>';
	} else {
		$html = $img_tag;
	}
	if (!$script_done) {
		$script_done = true;
		$html .= '<script>if(!window.mAdBannerBound){window.mAdBannerBound=true;$(document).on("click",".js-m-ad-banner",function(){if(typeof comAjax==="function"){comAjax("/common_proc/log_ad_click",{page_type:"m_ad_"+$(this).data("bn")},function(){});}});}</script>';
	}
	return $html;
}

# 설정정보 가져오기
function getSettingInfo($where)
{
	$CI = &get_instance();
	$CI->load->model('settingmodel', 'setting_model');
	return $CI->setting_model->getSettingInfo($where);
}

# 회원 이미지
function getMemberImg($info)
{
	$device_type = device_type();
	$loc = ($device_type == "W" ? "web" : "mobile");
	if ($info["mm_sex"] == "남") {
		$default = "/resource/shop/web/img/profile_default_m.png";
	} else if ($info["mm_sex"] == "여") {
		$default = "/resource/shop/web/img/profile_default_w.png";
	} else {
		$default = "/resource/shop/mobile/img/common/noimage4.png";
	}

	if ($info == null) {
		return $default;
	}

	if ($info["mm_thumb"] != "") {
		return $info["mm_thumb"];
	} else if ($info["mm_img1"] != "") {
		return $info["mm_img1"];
	} else if ($info["mm_img2"] != "") {
		return $info["mm_img2"];
	} else if ($info["mm_img3"] != "") {
		return $info["mm_img3"];
	} else if ($info["mm_img4"] != "") {
		return $info["mm_img4"];
	} else if ($info["mm_img5"] != "") {
		return $info["mm_img5"];
	}
	return $default;
}

# 회원 이미지
function getCompImg($info)
{
	$default = "/resource/shop/mobile/img/common/noimage4.png";
	if ($info == null) {
		return $default;
	}

	// 회사 이미지 우선순위 반환 (mm_thumb -> mm_img1~5)
	// 한국어 주석: 가능한 실제 업로드 이미지를 우선적으로 사용
	if (!empty($info["mm_thumb"])) return $info["mm_thumb"]; // 썸네일 우선
	if (!empty($info["mm_img1"])) return $info["mm_img1"];
	if (!empty($info["mm_img2"])) return $info["mm_img2"];
	if (!empty($info["mm_img3"])) return $info["mm_img3"];
	if (!empty($info["mm_img4"])) return $info["mm_img4"];
	if (!empty($info["mm_img5"])) return $info["mm_img5"];

	// 업무 아이콘 기반 대체 이미지 (세션의 WORK_TYPE 매핑 사용)
	$CI = &get_instance();
	$target_list = $CI->common->getSessionDataList("WORK_TYPE");
	$arr_work = isset($info["ma_work"]) ? explode(",", $info["ma_work"]) : [];
	if (count($arr_work) > 0 && isset($target_list[$arr_work[0]])) {
		$img = $target_list[$arr_work[0]];
		if ($img != null) {
			return ($info["mm_idx"] % 2 == 0) ? $img["img1"] : $img["img2"];
		}
	}

	// 최종 기본 이미지 반환
	return $default;
}



# 채용 이미지 가져오기
function getRecruitImg($info, $img_type = "thumb")
{
	$device_type = device_type();
	$loc = ($device_type == "W" ? "web" : "mobile");
	$alias = ($device_type == "W" ? "pc" : "mo");
	$default = "/resource/shop/mobile/img/common/noimage4.png";

	if ($info["rc_work"] == "") {
		return $default;
	}

	$work_type = explode(",", $info["rc_work"]); //explode(",", "주간,야간,2교대") => ["주간", "야간", "2교대"]
	$type = $work_type[0];
	$random = mt_rand(1, 3); // 1~3 사이의 랜덤 숫자 생성
	/** 사용되고 있지 않는 데이터 */
	if ($img_type == "thumb") {
		$default = "/resource/shop/" . $loc . "/img/empty/" . $type . "/" . $alias . "_섬네일" . $random . ".png";
	} else {
		$default = "/resource/shop/" . $loc . "/img/empty/" . $type . "/" . $alias . "_상세" . $random . ".png";
	}


	if ($info == null) {
		return $default;
	}
	/**실제 업로드된 이미지 확인(우선순위 순서)
	 * 옛 방식(member 폴더)으로 올라가 파일이 없을 수 있는 사진은 건너뛰고 아래 admin 랜덤 이미지를 쓴다 */
	$img_fields = array("rc_thumb", "rc_img1", "rc_img2", "rc_img3", "rc_img4", "rc_img5");
	foreach ($img_fields as $img_field) {
		$img_path = isset($info[$img_field]) ? $info[$img_field] : "";
		if ($img_path != "" && strpos($img_path, "/resource/uploads/member/") === false) {
			return $img_path;
		}
	}
	/**실제 이미지가 없으면 st_code 테이블에서 admin 경로 가져오기*/
	$db = DB('default', true);
	//$sql = " SELECT CASE WHEN FLOOR(RAND() * 2) = 0 THEN cd_val3 WHEN FLOOR(RAND() * 2) = 0 THEN cd_val3 WHEN FLOOR(RAND() * 2) = 0 THEN cd_val3 ELSE cd_val4 END AS random_value FROM st_code WHERE cd_grp = '희망업무' AND cd_key = '".$type."' order by rand() limit 1 ";
	$sql = " SELECT CASE WHEN IFNULL(cd_val12,'') <> '' THEN CASE FLOOR(RAND() * 10) WHEN 0 THEN cd_val3 WHEN 1 THEN cd_val4 WHEN 2 THEN cd_val5 WHEN 3 THEN cd_val6 WHEN 4 THEN cd_val7 WHEN 5 THEN cd_val8 WHEN 6 THEN cd_val9 WHEN 7 THEN cd_val10 WHEN 8 THEN cd_val11 ELSE cd_val12 END ELSE CASE WHEN IFNULL(cd_val6,'') <> '' THEN CASE FLOOR(RAND() * 4) WHEN 0 THEN cd_val3 WHEN 1 THEN cd_val4 WHEN 2 THEN cd_val5 ELSE cd_val6 END ELSE CASE FLOOR(RAND() * 2) WHEN 0 THEN cd_val3 ELSE cd_val4 END END END AS random_value FROM st_code WHERE cd_grp = '희망업무' AND cd_key = '" . $type . "' order by rand() limit 1 ";
	$qry = $db->query($sql);
	$result = $qry->result_array();
	return $result[0]["random_value"];

	//return $default;
}

# 이력서 이미지 가져오기
function getResumeImg($info)
{
	$device_type = device_type();
	$loc = ($device_type == "W" ? "web" : "mobile");

	// if($info["mm_sex"]=="남"){
	//     //$default = "/resource/shop/".$loc."/img/empty/user/man.png";
	//     $default = "/resource/shop/web/img/profile_default_m.png";
	// }else{
	//     //$default = "/resource/shop/".$loc."/img/empty/user/girl.png";
	//     $default = "/resource/shop/web/img/profile_default_w.png";
	// }
	if ($info["mm_sex"] == "남") {
		//$default = "/resource/shop/".$loc."/img/empty/user/man.png";
		$default = "/resource/shop/web/img/avatar_icon2_m.png";
	} else if ($info["mm_sex"] == "여") {
		$default = "/resource/shop/web/img/avatar_resume_w.png";
	} else {
		//$default = "/resource/shop/".$loc."/img/empty/user/girl.png";
		//$default = "/resource/shop/web/img/profile_default_w.png";
		$default = "/resource/shop/mobile/img/common/noimage4.png";
	}

	if ($info == null) {
		return $default;
	}

	if ($info["ru_thumb"] != "") {
		return $info["ru_thumb"];
	} else if ($info["ru_img1"] != "") {
		return $info["ru_img1"];
	} else if ($info["ru_img2"] != "") {
		return $info["ru_img2"];
	} else if ($info["ru_img3"] != "") {
		return $info["ru_img3"];
	} else if ($info["ru_img4"] != "") {
		return $info["ru_img4"];
	} else if ($info["ru_img5"] != "") {
		return $info["ru_img5"];
	}
	if ($info["mm_thumb"] != "") {
		return $info["mm_thumb"];
	}
	return $default;
}



# 중고상품 이미지
function getTradeImg($info)
{
	$default = "/resource/shop/mobile/img/common/noimage4.png";
	if ($info == null) {
		return $default;
	}

	if ($info["td_thumb"] != "") {
		return $info["td_thumb"];
	} else if ($info["td_img1"] != "") {
		return $info["td_img1"];
	} else if ($info["td_img2"] != "") {
		return $info["td_img2"];
	} else if ($info["td_img3"] != "") {
		return $info["td_img3"];
	} else if ($info["td_img4"] != "") {
		return $info["td_img4"];
	} else if ($info["td_img5"] != "") {
		return $info["td_img5"];
	}
	return $default;
}


# 스마트에디터 HTML(채용공고 상세 설명) 출력용 정제
# strip_tags는 태그만 거르고 속성(onerror, javascript: 링크)을 남기므로,
# 허용 태그/속성만 남기고 나머지는 제거한다. 허용 안 된 태그는 내용만 남기고 벗긴다.
function sanitizeEditorHtml($html)
{
	$html = (string)$html;
	if (trim($html) === "") {
		return "";
	}

	$drop_tags = array("script", "style", "iframe", "object", "embed", "form", "input", "button", "textarea", "select", "svg", "math");
	$allowed_tags = array("p", "br", "b", "i", "u", "strong", "em", "a", "img", "ul", "ol", "li", "blockquote", "h1", "h2", "h3", "h4", "h5", "h6", "span", "div");
	$allowed_attrs = array("href", "target", "src", "alt", "title", "style", "class", "width", "height", "align");
	$url_attrs = array("href", "src");

	libxml_use_internal_errors(true);
	$dom = new DOMDocument("1.0", "UTF-8");
	$dom->loadHTML('<?xml encoding="UTF-8"><div id="sanitize_wrap">' . $html . '</div>');
	libxml_clear_errors();

	// 문서 순서상 첫 번째 div가 위에서 넣은 래퍼다
	$wrap_list = $dom->getElementsByTagName("div");
	if ($wrap_list->length === 0) {
		return "";
	}
	$wrap = $wrap_list->item(0);

	// 순회 중 DOM이 바뀌므로 먼저 목록을 고정한다
	$nodes = array();
	foreach ($wrap->getElementsByTagName("*") as $node) {
		$nodes[] = $node;
	}

	foreach ($nodes as $node) {
		$tag = strtolower($node->nodeName);

		if (in_array($tag, $drop_tags)) {
			$node->parentNode->removeChild($node);
			continue;
		}

		if (!in_array($tag, $allowed_tags)) {
			// 허용되지 않은 태그는 자식만 남기고 벗긴다
			while ($node->firstChild) {
				$node->parentNode->insertBefore($node->firstChild, $node);
			}
			$node->parentNode->removeChild($node);
			continue;
		}

		// 속성 검사: 허용 목록 밖이거나 javascript:/vbscript:/data: URL이면 제거
		$remove = array();
		foreach ($node->attributes as $attr) {
			$name = strtolower($attr->nodeName);
			if (!in_array($name, $allowed_attrs) || strpos($name, "on") === 0) {
				$remove[] = $attr->nodeName;
				continue;
			}
			if (in_array($name, $url_attrs)) {
				$value = strtolower(preg_replace('/[\x00-\x20]+/', '', $attr->nodeValue));
				if (strpos($value, "javascript:") === 0 || strpos($value, "vbscript:") === 0 || strpos($value, "data:") === 0) {
					$remove[] = $attr->nodeName;
				}
			}
		}
		foreach ($remove as $attr_name) {
			$node->removeAttribute($attr_name);
		}
	}

	$out = "";
	foreach ($wrap->childNodes as $child) {
		$out .= $dom->saveHTML($child);
	}
	return $out;
}

# 구분
function getWorkingImg($work, $max = 10)
{
	$CI = &get_instance();
	if ($work == null || $work == "") {
		return "";
	}

	$target_list = $CI->common->getSessionDataList("WORK_TYPE");
	$arr = explode(",", $work);
	$return = "";

	foreach ($arr as $key => $txt) {
		if ($key + 1 <= $max) {
			$src = $target_list[$txt];
			$return .= " <img src='" . $src["icon"] . "' class='category-label'> ";
		}
	}
	return $return;
}

# 구분 (글자 배지, 새 화면에서만 사용)
function getWorkingBadge($work, $max = 10)
{
	$CI = &get_instance();
	if ($work == null || $work == "") {
		return "";
	}

	$target_list = $CI->common->getSessionDataList("WORK_TYPE");
	$arr = explode(",", $work);
	$return = "";

	foreach ($arr as $key => $txt) {
		if ($key + 1 <= $max) {
			$return .= " " . getWorkBadge($txt, isset($target_list[$txt]) ? $target_list[$txt] : null) . " ";
		}
	}
	return $return;
}

# 업종 배지 (그림 대신 글자 + 색 상자, DB 값 운전배달은 운전직으로 표시)
function getWorkBadge($work, $src = null)
{
	$colors = [
		"생산" => "#084DD6",
		"사무직" => "#148927",
		"운전배달" => "#7424E1",
		"물류" => "#28837C",
		"식당" => "#EE6D0B",
		"서비스" => "#A20D0D",
		"상담" => "#CE4559",
		"건설" => "#00946B",
		"기타" => "#777777",
		"추천" => "#D6336C",
	];
	$labels = ["운전배달" => "운전직"];

	$work = trim($work);
	if (!isset($colors[$work])) {
		if (!empty($src["icon"])) {
			return "<img src='" . $src["icon"] . "' class='category-label'>";
		}
		$colors[$work] = "#777777";
	}
	// 색상 조회($colors[$work])는 원문 기준, 화면 표시($label)만 번역
	$label = isset($labels[$work]) ? $labels[$work] : $work;
	return "<span class='category-label work-badge' style='--wb:" . $colors[$work] . ";background-color:" . $colors[$work] . "'>" . htmlspecialchars(t($label), ENT_QUOTES, 'UTF-8') . "</span>";
}

# 가능 요일
function getWeekYoil($week)
{
	$arr_week = ["월", "화", "수", "목", "금", "토", "일"];

	// 빈값이면 모든 요일 표시
	$week = trim($week);
	if ($week === "" || $week === null) {
		$return = "";
		foreach ($arr_week as $yo) {
			$return .= "<li aria-hidden='false'>" . t($yo) . "</li>";
		}
		return $return;
	}

	$arr_check = explode(",", $week);

	$return = "";
	foreach ($arr_week as $yo) {
		$check = "true";
		foreach ($arr_check as $tmp) {
			if (trim($tmp) == $yo) {
				$check = "false";
			}
		}

		// 비교($yo)는 원문 기준, 화면 표시만 번역
		$return .= "<li aria-hidden='$check'>" . t($yo) . "</li>";
	}

	return $return;
}


# 나의 타입
function getMyType($type, $max = 3)
{
	if ($type == null || $type == "") {
		return "";
	}
	//echo "1:[".$type."]";
	$type = str_replace("</p>", "", $type);
	//echo "2:[".$type."]";
	$type = str_replace("#", "", $type);
	$type = str_replace(" ", ",", $type);
	$arr_type = explode(",", $type);
	//print_r($arr_type);
	// 웹 중국어 페이지: 나의강점 태그를 사전으로 번역 (한국어 페이지·사전에 없는 태그는 원문 그대로)
	$arr_type = array_map(function ($v) { return t(trim($v)); }, $arr_type);
	$return = "<p class='tag' style='width:100%;'> ";
	//echo "\nreturn:[".$return."]";
	# 3개까지만 노출
	foreach ($arr_type as $key => $tag) {
		//echo "[".$tag."]";
		if (trim($tag) == "") $max++;
		if (trim($tag) != "" && $key < $max) {
			$return .= " #$tag";
		}
		//echo "\nreturn:[".$return."]";
	}
	$return .= "</p>";
	//echo "\nreturn:[".$return."]";
	return $return;
}

# 나의 타입
function getMyTypeLeft($type, $max = 3)
{
	if ($type == null || $type == "") {
		return "";
	}
	//echo "1:[".$type."]";
	$type = str_replace("<p class='tag' style='width:auto;text-align:left;'>", "", $type);
	$type = str_replace("</p>", "", $type);
	//echo "2:[".$type."]";
	$type = str_replace("#", "", $type);
	$type = str_replace(" ", ",", $type);
	$arr_type = explode(",", $type);
	//print_r($arr_type);
	$return = "<p class='tag' style='width:auto;text-align:left;'> ";
	//echo "\nreturn:[".$return."]";
	# 3개까지만 노출
	foreach ($arr_type as $key => $tag) {
		//echo "[".$tag."]";
		if (trim($tag) == "") $max++;
		if (trim($tag) != "" && $key < $max) {
			$return .= " #$tag";
		}
		//echo "\nreturn:[".$return."]";
	}
	$return .= "</p>";
	//echo "\nreturn:[".$return."]";
	return $return;
}

# 나의 타입
function getRecuitPrice($info, $class_name = "num")
{
	if ($info == null) {
		return "";
	}

	// 한국어 주석: 급여 유형에 "협의"나 "무관"이 포함되면 금액 유무와 관계없이 "급여협의"를 노출
	if (strpos($info["rc_price_type"], "협의") !== false || strpos($info["rc_price_type"], "무관") !== false) {
		return "<span>" . t("급여협의") . "</span>";
	}

	if ($info["rc_price_type"] == "일급,주급,월급") { //$info["rc_price_type"]=="주급"
		return "<span>" . t("급여협의") . "</span>";
		//}else if(strpos($info["rc_price_type"],"주급")!==false){
		//	return "<span >급여협의</span>";
	} else if ($info["rc_price_type"] == "월급") {
		if ($info["rc_month_price"] == "") {
			return "<em class='$class_name'></em>";
		} else {
			return "<em class='$class_name'>" . number_format($info["rc_month_price"]) . "</em> " . t("원");
		}
	} else if ($info["rc_price_type"] == "일급") {
		if ($info["rc_day_price"] == "") {
			return "<em class='$class_name'></em>";
		} else {
			return "<em class='$class_name'>" . number_format($info["rc_day_price"]) . "</em> " . t("원");
		}
	} else if ($info["rc_price_type"] == "주급") {
		if ($info["rc_week_price"] == "") {
			return "<em class='$class_name'></em>";
		} else {
			return "<em class='$class_name'>" . number_format($info["rc_week_price"]) . "</em> " . t("원");
		}
	} else {
		//if($info["rc_day_price"]==""){ return "<em class='$class_name'></em>"; }
		//else{ return "<em class='$class_name'>".number_format($info["rc_day_price"])."</em> 원"; }

		//두개가 선택된 경우
		if ($info["rc_day_price"] != "0") {
			return "<em class='$class_name'>" . number_format($info["rc_day_price"]) . "</em> " . t("원");
		} else if ($info["rc_week_price"] != "0") {
			return "<em class='$class_name'>" . number_format($info["rc_week_price"]) . "</em> " . t("원");
		} else if ($info["rc_month_price"] != "0") {
			return "<em class='$class_name'>" . number_format($info["rc_month_price"]) . "</em> " . t("원");
		} else {
			return "<em class='$class_name'></em>";
		}
	}
	// todo

	/*
	}else if(strpos($info["rc_price_type"],"주급")!==false && strpos($info["rc_price_type"],"일급")!==false){
		return "<em class='$class_name'>".number_format($info["rc_day_price"])."</em> 원";
	}else if(strpos($info["rc_price_type"],"일급")!==false && strpos($info["rc_price_type"],"월급")!==false){
        if($info["rc_month_price"] >= $info["rc_day_price"]){
            return "<em class='$class_name'>".number_format($info["rc_month_price"])."</em> 원";
        }else{
            return "<em class='$class_name'>".number_format($info["rc_day_price"])."</em> 원";
        }
		//return "<em class='$class_name'>".number_format($info["rc_day_price"])."</em> 원(일급), <em class='$class_name'>".number_format($info["rc_month_price"])."</em> 원(월급)";
	}else if(strpos($info["rc_price_type"],"일급")!==false){
		return "<em class='$class_name'>".number_format($info["rc_day_price"])."</em> 원";
	}else if(strpos($info["rc_price_type"],"월급")!==false){
		return "<em class='$class_name'>".number_format($info["rc_month_price"])."</em> 원";
	}
  */

	return "-";
}

# 나의 타입
function getPriceType($price_type, $max = 3)
{
	$num = 0;
	$return = "";
	$count = 0;

	if (count(explode(",", $price_type)) > 2) {
		return $return . "<em>" . t("급여협의") . "</em>";
	}

	if (strpos($price_type, "일급") !== false) {
		if ($count > 0) {
			$return .= "<em class='off'>" . t("일급") . "</em>";
		} else {
			$return .= "<em>" . t("일급") . "</em>";
		}
		$count++;
		$num++;
	}

	if ($num >= $max) {
		return $return;
	}

	if (strpos($price_type, "주급") !== false) {
		if ($count > 0) {
			$return .= "<em class='off'>" . t("주급") . "</em>";
		} else {
			$return .= "<em>" . t("주급") . "</em>";
		}
		$count++;
		$num++;
	}

	if ($num >= $max) {
		return $return;
	}

	if (strpos($price_type, "월급") !== false) {
		if ($count > 0) {
			$return .= "<em class='off'>" . t("월급") . "</em>";
		} else {
			$return .= "<em>" . t("월급") . "</em>";
		}
		$count++;
		$num++;
	}
	return $return;
}

# 나의 타입
function getPriceTypePoint($price_type, $info = [])
{
	$point = "";
	$return = "";
	$arr_type = explode(",", $price_type);

	/*
    if($info["rc_price_type"]=="주급"){
		$point = "주급";
	}else if(strpos($info["rc_price_type"],"주급")!==false){
		$point = "주급";
	}else if(strpos($info["rc_price_type"],"주급")!==false && strpos($info["rc_price_type"],"일급")!==false){
		$point = "일급";
	}else if(strpos($info["rc_price_type"],"일급")!==false && strpos($info["rc_price_type"],"월급")!==false){
		$point = "일급";
		//return "<em class='$class_name'>".number_format($info["rc_day_price"])."</em> 원(일급), <em class='$class_name'>".number_format($info["rc_month_price"])."</em> 원(월급)";
	}else if(strpos($info["rc_price_type"],"일급")!==false){
		$point = "일급";
	}else if(strpos($info["rc_price_type"],"월급")!==false){
		$point = "월급";
	}
    */

	if ($info["rc_price_type"] == "일급,월급") {
		if ($info["rc_month_price"] != "0") {
			$point = "월급";
		} else if ($info["rc_day_price"] != "0") {
			$point = "일급";
		}
	} else if ($info["rc_price_type"] == "주급") {
		$point = "주급";
	} else if (strpos($info["rc_price_type"], "주급") !== false) {
		$point = "주급";
	} else if (strpos($info["rc_price_type"], "주급") !== false && strpos($info["rc_price_type"], "일급") !== false) {
		$point = "일급";
	} else if (strpos($info["rc_price_type"], "일급") !== false && strpos($info["rc_price_type"], "월급") !== false) {
		if ($info["rc_month_price"] >= $info["rc_day_price"]) {
			$point = "월급";
		} else {
			$point = "일급";
		}

		if ($info["rc_day_price"] == 0) {
			unset($arr_type[0]);
		}

		if ($info["rc_month_price"] == 0) {
			unset($arr_type[1]);
		}
		//return "<em class='$class_name'>".number_format($info["rc_day_price"])."</em> 원(일급), <em class='$class_name'>".number_format($info["rc_month_price"])."</em> 원(월급)";
	} else if (strpos($info["rc_price_type"], "일급") !== false) {
		$point = "일급";
	} else if (strpos($info["rc_price_type"], "월급") !== false) {
		$point = "월급";
	}

	if ($info["rc_price_rep"] == "일급" || $info["rc_price_rep"] == "주급" || $info["rc_price_rep"] == "월급") {
		$point = $info["rc_price_rep"];
	}


	if (count($arr_type) > 2) {
		return "<em>" . t("급여협의") . "</em>";
	} else {
		foreach ($arr_type as $key => $txt) {
			// 비교($txt == $point)는 원문 기준, 표시만 번역
			if ($txt == $point) {
				$return .= ($return != "" ? "," : "") . "<em>" . t($txt) . "</em>";
			} else {
				$return .= ($return != "" ? "," : "") . "<span>" . t($txt) . "</span>";
			}
		}
	}
	return $return;
}


# 나의 타입
function getWorkType($work_type, $tag = "span", $max = 10)
{
	$return = "";
	$arr_type = explode(",", $work_type);

	if (count(explode(",", $work_type)) > 2) {
		return "<$tag>" . t("근무협의") . "</$tag>";
	}

	foreach ($arr_type as $key => $txt) {
		if ($key < $max) {
			$return .= "<$tag>" . t($txt) . "</$tag>";
		}
	}

	return $return;
}
// getWorkType() 동일하지만 쉼표 제외
function getWorkTypeWithoutComma($work_type, $tag = "span", $max = 10)
{
	$return = "";
	$arr_type = explode(",", $work_type);

	if (count(explode(",", $work_type)) > 2) {
		return "<$tag>" . t("근무협의") . "</$tag>";
	}

	foreach ($arr_type as $key => $txt) {
		if ($key < $max) {
			$return .= "<$tag>" . t($txt) . "</$tag>";
		}
	}

	return $return;
}
function getWorkTypeV2($work_type)
{
	$arr_type = explode(",", $work_type);
	if (count(explode(",", $work_type)) > 2) {
		return "<span>" . t("근무협의") . "</span>";
	}
	// 쉼표로 묶인 값 전체이므로 항목별로 나눠 번역 후 다시 합침
	return implode(",", array_map("t", $arr_type));
}

# 나의 타입
function getWorkTypePoint($work_type)
{
	$return = "";
	$arr_type = explode(",", $work_type);

	if (count($arr_type) > 2) {
		return "<span>" . t("근무협의") . "</span>";
	} else {
		$return = "<span>";
		foreach ($arr_type as $key => $txt) {
			$return .= ($return != "<span>" ? ", " : "") . "" . t($txt) . "";
		}
		// foreach($arr_type as $key=>$txt){
		// 	if($txt=="주간"){
		// 		$return .= ($return!="" ? ",":"") . "<span>" . $txt . "</span>";
		// 	}else{
		// 		$return .= ($return!="" ? ", ":"") . "<span>" . $txt . "</span>";
		// 	}
		// }
		$return .= "</span>";
	}
	return $return;
}

# 근무타입 색상 포함 버전 (색상 클래스 + em 태그 래핑)
function getWorkTypeWithColor($work_type)
{
	$arr_type = explode(",", $work_type); // 쉼표로 구분된 근무 타입 문자열을 배열로 변환 ex: "주간,야간,2교대" => ["주간", "야간", "2교대"]

	// 3개 이상이면 "근무협의"만 표시
	if (count($arr_type) > 2) {
		return '<div class="worktype"><em class="wtype0">' . t('근무협의') . '</em></div>';
	}

	$worktype_map = [
		"주간"  => "wtype1",
		"야간"  => "wtype2",
		"2교대" => "wtype3",
		"근무협의" => "wtype0"
	];

	$return = '<div class="worktype">';
	foreach ($arr_type as $key => $txt) {
		$txt = trim($txt);
		$class = isset($worktype_map[$txt]) ? $worktype_map[$txt] : "wtype0";
		// 표시 문구만 번역 (클래스 판정은 원문 기준)
		$return .= '<em class="' . $class . '">' . t($txt) . '</em>';
	}
	$return .= '</div>';

	return $return;
}

# 나의 타입
function getLifeType($type, $add_class = "")
{
	$arr_target = [
		"국민연금"	=> "benefit1-1" . $add_class,
		"고용보험"	=> "benefit1-2" . $add_class,
		"산재보험"	=> "benefit1-3" . $add_class,
		"건강보험"	=> "benefit1-4" . $add_class,
		"연차" => "benefit2-1" . $add_class,
		"월차" => "benefit2-2" . $add_class,
		"여름휴가" => "benefit2-3" . $add_class,
		"야근근로수당" => "benefit3-1" . $add_class,
		"휴일근로수당" => "benefit3-2" . $add_class,
		"장기근속수당" => "benefit3-3" . $add_class,
		"연장근로수당" => "benefit3-4" . $add_class,
		"인센티브제" => "benefit3-5" . $add_class,
		"퇴직금" => "benefit3-6" . $add_class,
		"조식제공"	=> "benefit4-1" . $add_class,
		"중식제공"	=> "benefit4-2" . $add_class,
		"석식제공"	=> "benefit4-3" . $add_class,
		"근무복지급" => "benefit4-4" . $add_class,
		"통근버스운행" => "benefit4-5" . $add_class,
		"차량유류비지원" => "benefit4-6" . $add_class,
		"기숙사운영" => "benefit4-7" . $add_class
	];

	// 저장값(원문) → 화면 표시 문구. 저장값은 그대로 두고 표시만 바꾼다(기존 공고 데이터 호환)
	$arr_label = [
		"야근근로수당" => "야근수당",
		"휴일근로수당" => "휴일수당",
		"장기근속수당" => "근속수당",
		"연장근로수당" => "잔업수당",
		"인센티브제" => "인센티브",
		"근무복지급" => "근무복",
		"통근버스운행" => "통근버스",
		"차량유류비지원" => "교통비",
		"기숙사운영" => "기숙사"
	];

	$return = "";
	if ($type == null || $type == "") {
		return "";
	}

	$arr_type = explode(",", $type);
	foreach ($arr_type as $txt) {
		// 클래스 조회($arr_target[$txt])는 원문 기준, 화면 표시만 번역
		$class = $arr_target[$txt];
		// 표시 문구: 매핑에 있으면 새 문구, 없으면 저장값 그대로
		$label = isset($arr_label[$txt]) ? $arr_label[$txt] : $txt;
		$return .= "<li class='item'><p class='benefit-label " . $class . "'>" . t($label) . "</p></li>";
	}
	return $return;
}

function getHashTag($hash, $max = 10)
{
	$return = "";
	if ($hash == null || $hash == "") {
		return "";
	}
	//echo "1:[".$hash."]";
	$arr_hash = explode(",", $hash);
	//print_r($arr_hash);
	foreach ($arr_hash as $key => $txt) {
		if ($key < $max) {
			if (strpos($txt, "#") === false && trim($txt) != "") {
				$txt = "#" . trim($txt);
			}
			if (trim($txt) != "") {
				$return .= " <p class='tag'>$txt</p>";
			}
		}
	}
	return $return;
}


function getAstrik($txt)
{
	if (strlen($txt) >= 3) {
		$strim = mb_substr($txt, 0, 1, "UTF-8") . "**";
	} else if (strlen($txt) < 3) {
		$strim = mb_substr($txt, 0, 1, "UTF-8") . "*";
	}

	return $strim;
}

function getAstrikEmail($txt)
{
	if (strlen($txt) < 5) {
		return $txt;
	}

	$temp = explode("@", $txt);

	if (count($temp) > 1) {
		return "" . substr($temp[0], 0, 1) . "*****@" . $temp[1];
	} else {
		return $txt;
	}
}

function getAstrikKakao($txt)
{
	$result = "";
	if (strlen($txt) < 5) {
		return "*****";
	}

	for ($icnt = 0; $icnt < strlen($txt); $icnt++) {
		$result .= "*";
	}

	return $result;
}

function getAstrik2($txt)
{
	$strim = mb_substr($txt, '0', -2) . "**";
	return $strim;
}

function getAgeList($type)
{
	$return = [];
	for ($icnt = 20; $icnt < 60; $icnt++) {
		$return[] = $icnt;
	}
	return $return;
}

# 결제 상태
function getOrderStatus($order_status)
{
	$str = "";

	if ($order_status == "결제대기") {
		return "<span class='order-wait'>$order_status</span>";
	} else if ($order_status == "결제완료") {
		return "<span class='order-payed'>$order_status</span>";
	} else if ($order_status == "주문취소") {
		return "<span class='order-cancel'>결제취소</span>";
	}

	return $str;
}

# 적립상태
function getPointStatus($order_status)
{
	$str = "";

	if ($order_status == "plus") {
		return "<span class='order-payed'>적립</span>";
	} else if ($order_status == "minus") {
		return "<span class='order-cancel'>사용</span>";
	}

	return $str;
}

# 적립상태
function getCompTYpe($order_status)
{
	$str = "";

	if ($order_status == "PERSON") {
		return "<span class='order-wait'>개인</span>";
	} else if ($order_status == "COMP") {
		return "<span class='order-payed'>사업자</span>";
	} else if ($order_status == "OUT") {
		return "<span class='order-dlv-send'>아웃소싱</span>";
	}

	return $str;
}

function getUseYn($use_yn)
{
	$str = "";

	if ($use_yn == "Y") {
		return "<span class='order-payed'>사용</span>";
	} else if ($use_yn == "N") {
		return "<span class='order-cancel'>미사용</span>";
	}
	return $str;
}

function getLabel($str)
{
	switch ($str) {
		case "업무":
			return "cate1";
			break;
		case "일상":
			return "cate2";
			break;
		case "질문":
			return "cate3";
			break;
		case "자유":
			return "cate4";
			break;
	}
}

function getVisibled($use_yn)
{
	$str = "";

	if ($use_yn == "Y") {
		return "<span class='order-payed'>노출</span>";
	} else if ($use_yn == "N") {
		return "<span class='order-wait'>비노출</span>";
	}

	return $str;
}

# 공고 노출여부
function getRecruitStatus($yn)
{
	$str = "";

	if ($yn == "Y") {
		return "<span class='order-payed'>공개채용</span>";
	} else if ($yn == "N") {
		return "-";
	}

	return $str;
}

function getMemberStatus($yn)
{
	$str = "";

	if ($yn == "Y") {
		return "<span class='status-able'>회원가입</span>";
	} else if ($yn == "N") {
		return "<span class='status-disable'>탈퇴회원</span>";
	} else if ($yn == "S") {
		return "<span class='order-payed' style='color:#f33;border:solid 1px #f33;'>자격정지</span>";
	} else if ($yn == "H") {
		return "<span class='status-disable'>비노출</span>";
	}

	return $str;
}

# 공고 노출여부
function getRecruitUseYn($yn)
{
	$str = "";

	if ($yn == "Y") {
		return "<span class='order-payed'>정상</span>";
	} else if ($yn == "H") {
		return "<span class='order-payed' style='color:#f33;border:solid 1px #f33;'>관리자비공개</span>";
	}

	return $str;
}


# 이력서 노출여부
function getResumeStatus($yn)
{
	$str = "";

	if ($yn == "Y") {
		return "<span class='order-payed'>공개이력서</span>";
	} else if ($yn == "N") {
		return "-";
	}

	return $str;
}

# 이력서 노출여부
function getPayMethod($paymethod)
{
	$str = "";

	if ($paymethod == "CARD") {
		return "카드결제";
	} else if ($paymethod == "BANK") {
		return "실시간계좌이체";
	} else if ($paymethod == "VBANK") {
		return "가상계좌";
	} else if ($paymethod == "COUPON") {
		return "쿠폰결제";
	}

	return $str;
}


# 업무 구분
function getAdminWorkingImg($work)
{
	$CI = &get_instance();
	if ($work == null || $work == "") {
		return "";
	}

	$target_list = $CI->common->getSessionDataList("WORK_TYPE");
	$arr = explode(",", $work);
	$return = "";

	foreach ($arr as $txt) {
		$src = $target_list[$txt];
		$return .= " <img style='height:22px;' src='" . $src["icon"] . "' class='category-label'> ";
	}
	return $return;
}

function getKoreanAge($birth)
{
	if ($birth == null || $birth == "") {
		return 0;
	}

	$birth = trim((string)$birth);
	// Normalize to YYYYMMDD (strip non-digits like "-" and ".")
	$birth = preg_replace('/[^0-9]/', '', $birth);
	// 출생연도 4자리(개인정보 보호로 월·일을 뺀 저장값)면 올해 - 연도로 나이 계산
	if (strlen($birth) === 4) {
		$year_age = intval(date('Y')) - intval($birth);
		if ($year_age <= 0) {
			return 0;
		}
		return (string)((int)($year_age / 10) * 10);
	}
	// Expect YYYYMMDD. If invalid, return 0 to avoid exceptions.
	if (strlen($birth) !== 8 || !ctype_digit($birth)) {
		return 0;
	}
	$month = substr($birth, 4, 2);
	$day = substr($birth, 6, 2);
	if ($month === "00" || $day === "00") {
		return 0;
	}

	try {
		$birthday = DateTime::createFromFormat('Ymd', $birth);
		if (!$birthday) {
			return 0;
		}
		$referenceDate = new DateTime(Date('Y-m-d'));
		$age = $birthday->diff($referenceDate)->y;

		// 나이를 범위로 변환 (20세 → "20", 26세 → "20", 30세 → "30" 등)
		if ($age == 0) {
			return 0;
		}
		$age_range = (int)($age / 10) * 10;
		return (string)$age_range;
	} catch (Exception $e) {
		return 0;
	}
}

/**
 * 생년월일을 출생연도 4자리로 축약 (월·일 제거, 개인정보 보호)
 * st_member.mm_birth에는 이 값만 저장한다.
 *
 * @param  string $birth YYYYMMDD / YYYY-MM-DD / YYYY0000 / YYYY
 * @return string YYYY 형식 문자열. 빈 값이거나 해석할 수 없으면 빈 문자열
 */
if (!function_exists('maskBirthToYear')) {
	function maskBirthToYear($birth)
	{
		if ($birth == null || trim((string)$birth) == "") {
			return "";
		}
		$digits = preg_replace('/[^0-9]/', '', trim((string)$birth));
		if (strlen($digits) < 4) {
			return "";
		}
		$year = intval(substr($digits, 0, 4));
		// 현재 연도보다 미래이거나 1900년 이전이면 잘못된 값으로 보고 저장하지 않는다
		if ($year < 1900 || $year > intval(date('Y'))) {
			return "";
		}
		return sprintf('%04d', $year);
	}
}

// function getTimeText($time)
// {
// 	// 빈값 또는 유효하지 않은 값 처리
// 	if (empty($time) || $time == '0000-00-00 00:00:00') {
// 		return '';
// 	}

// 	// 타임스탐프로 변환
// 	$time_unix = strtotime($time);
// 	if ($time_unix === false) {
// 		return '';
// 	}

// 	$now_unix = time();
// 	$diff_seconds = $now_unix - $time_unix;

// 	// 24시간 이내 (86400초 = 24시간)
// 	if ($diff_seconds < 86400) {
// 		$diff_minutes = floor($diff_seconds / 60);

// 		// 1시간 미만 (60분 미만)
// 		if ($diff_minutes < 60) {
// 			// 1분 미만일 경우 "방금 전"으로 표시
// 			if ($diff_minutes < 1) {
// 				return "방금 전";
// 			}
// 			return $diff_minutes . "분 전";
// 		}
// 		// 1시간 이상
// 		else {
// 			$diff_hours = floor($diff_minutes / 60);
// 			return $diff_hours . "시간 전";
// 		}
// 	}
// 	// 24시간 이후
// 	else {
// 		$diff_days = floor($diff_seconds / 86400);
// 		if ($diff_days < 30) {
// 			return $diff_days . "일 전";
// 		} else {
// 			$diff_months = floor($diff_days / 30);
// 			return $diff_months . "달 전";
// 		}
// 	}
// }
function getTimeText($time)
{
	$time = strtotime($time);
	$timeLater = time() - $time;
	if ($timeLater < 60) return t("방금 전");
	else if ($timeLater < 60 * 60) return floor($timeLater / 60) . t("분 전");
	else if ($timeLater < 60 * 60 * 24) return floor($timeLater / (60 * 60)) . t("시간 전");
	else if ($timeLater < 60 * 60 * 24 * 30) return floor($timeLater / (60 * 60 * 24)) . t("일 전");
	else return floor($timeLater / (60 * 60 * 24 * 30)) . t("달 전");
}
function getAddrSimple($addr)
{
	$arr = explode(" ", $addr);
	$return = "";
	for ($i = 0; $i < count($arr); $i++) {
		if ($i > 0) {
			$return .= " " . $arr[$i];
		}
	}
	return $return;
}

// ============================================================
// 인재 카드 공통 함수 (bookmark_person, hr_list 공유)
// ============================================================

/**
 * 주소 축약 - 도/시 이름을 짧게 변환
 * 예: "서울특별시 강남구 역삼동" → "서울시 역삼동"
 */
function fRemoveBigAdr($arg)
{
	$parts1 = explode(",", $arg);
	$arg = $parts1[0];

	$replacements = [
		"서울특별시 " => "서울시 ",
		"경기도 " => "",
		"강원특별자치도 " => "",
		"충청남도 " => "",
		"충청북도 " => "",
		"경상남도 " => "",
		"경상북도 " => "",
		"전라남도 " => "",
		"전북특별자치도 " => "",
		"제주특별자치도 " => "",
		"세종특별자치시 " => "세종시 ",
		"광주광역시 " => "광주시 ",
		"인천광역시 " => "인천시 ",
		"울산광역시 " => "울산시 ",
		"부산광역시 " => "부산시 ",
		"대구광역시 " => "대구시 ",
		"대전광역시 " => "대전시 ",
		"경기 " => "",
		"강원 " => "",
		"충남 " => "",
		"충북 " => "",
		"경남 " => "",
		"경북 " => "",
		"전남 " => "",
		"전북 " => "",
		"제주 " => ""
	];

	foreach ($replacements as $search => $replace) {
		$arg = str_replace($search, $replace, $arg);
	}

	$parts = explode(" ", $arg);
	if (count($parts) >= 3) {
		return $parts[0] . " " . $parts[2];
	} else {
		return $arg;
	}
}



/**
 * 근무형태를 <em class="wtypeN"> HTML로 변환
 * 주간+야간+2교대 모두 선택 시 "근무협의"로 통합
 */
function getWorkType2025($work_type)
{
	if (!$work_type) {
		return "";
	}

	$items = [];

	if (preg_match_all('/<span>(.*?)<\/span>/', $work_type, $matches)) {
		$items = $matches[1];
	} else {
		$items = preg_split('/\s*,\s*/', $work_type);
	}

	$item_set = array_unique(array_map('trim', $items));

	$has_jugan = in_array('주간', $item_set);
	$has_yagan = in_array('야간', $item_set);
	$has_2shift = in_array('2교대', $item_set);

	if ($has_jugan && $has_yagan && $has_2shift) {
		return '<em class="wtype0">' . t('근무협의') . '</em>';
	}

	$result = '';
	foreach ($item_set as $text) {
		if ($text === '') continue;

		// 클래스 판정은 원문 기준, 표시 문구만 번역
		$cls = '';
		if ($text === '주간') {
			$cls = 'wtype1';
		} else if ($text === '야간') {
			$cls = 'wtype2';
		} else if ($text === '2교대') {
			$cls = 'wtype3';
		}

		$result .= '<em class="' . $cls . '">' . t($text) . '</em>';
	}
	return $result;
}

// ============================================================
// 채용공고 카드 공통 함수 (recruit_card_row 파셜 공유)
// ============================================================

/**
 * 채용공고 근무형태를 <em class="wtypeN"> HTML로 변환 (공고 카드 파셜용)
 * getWorkType2025 래퍼 함수
 */
function getConvertWorkType($work_type)
{
	return getWorkType2025($work_type);
}

/**
 * 채용공고 급여유형을 <em> HTML로 변환
 * 2개 이상일 때: rc_price_rep과 일치하는 것은 #1b9d7d, 다른 것은 #777 색상 적용
 */
function getConvertPriceType($rc_price_type, $rc_price_rep)
{
	// rc_price_type: "일급,주급", rc_price_rep: "주급"
	// 1개: 기본색 #1b9d7d
	// 2개 이상: rc_price_rep과 일치하는 것은 기본색, 다른 것은 회색
	if (!$rc_price_type) {
		return '';
	}
	$types = array_map('trim', explode(',', $rc_price_type));

	// 표시 문구만 번역 (대표 급여 판정은 원문 기준)
	if (count($types) === 1) {
		return '<em>' . t($types[0]) . '</em>';
	}

	$result = '';
	foreach ($types as $type) {
		if ($type === $rc_price_rep) {
			$result .= '<em class="on">' . t($type) . '</em>';
		} else {
			$result .= '<em class="off">' . t($type) . '</em>';
		}
	}

	return $result;
}

/**
 * 채용공고 급여금액 포맷 변환
 */
function getConvertPrice($rc_price_pay, $rc_price_type = '')
{
	if (!$rc_price_pay || $rc_price_type === '급여협의') {
		return '';
	}
	return number_format($rc_price_pay) . " " . t('원');
}

/**
 * 급여유형을 <em> HTML로 변환
 * 일급+주급+월급 모두 포함 시 "급여협의"로 통합
 * 2개 이상일 때: 첫 번째 항목은 기본색(#1b9d7d), 나머지는 회색(#777, off 클래스)
 */
function getConvertResumePriceType($price_type)
{
	$allTypes = ['일급', '주급', '월급'];

	$containsAll = true;
	foreach ($allTypes as $type) {
		if (strpos($price_type, $type) === false) {
			$containsAll = false;
			break;
		}
	}

	if ($containsAll) {
		return '<em>' . t('급여협의') . '</em>';
	}
	// 쉼표로 분리 후 공백 제거
	$types = preg_split('/\s*,\s*/', $price_type);
	// types = ["일급", "주급"] 또는 ["일급", "주급", "월급"] 등
	$result = '';
	$count = 0;
	$validTypes = array();
	foreach ($types as $type) {
		$type = trim($type);
		if ($type !== '') {
			$validTypes[] = $type;
		}
	}

	// 2개 이상일 때는 첫 번째만 기본색, 나머지는 off 클래스
	foreach ($validTypes as $index => $type) {
		if (count($validTypes) > 1 && $index > 0) {
			$result .= '<em class="off">' . t($type) . '</em>';
		} else {
			$result .= '<em>' . t($type) . '</em>';
		}
	}

	return $result;
}

/**
 * 회사명과 랜덤 설명을 조합한 회사 설명 생성
 * @param string $comp_name 회사명
 * @return string 회사명 다음 줄바꿈 후 랜덤 설명이 담긴 HTML
 */
function getRandomCompDesc($comp_name)
{
	// 회사명 다음 줄에 표시될 설명 문구 (회사명 뒤에 붙으므로 "에서" 없이 작성)
	$descriptions = [
		"내일을 만들어 나갈 인재를 모집합니다.",
		"함께 할 인재를 모집합니다.",
		"직원을 모집합니다.",
		"함께 성장할 인재를 모집합니다.",
		"함께 할 인재를 찾습니다."
	];

	// 랜덤 인덱스 선택 (0 ~ count-1)
	$randomIndex = mt_rand(0, count($descriptions) - 1);

	// 회사명(검정) → "에서"(조사, 번역 안 함) + 줄바꿈 + 설명(회색, 번역) 순으로 조합, 회사명은 HTML 이스케이프
	return '<span style="color: #222;">' . htmlspecialchars($comp_name, ENT_QUOTES, 'UTF-8') . '</span>'
		. '<span style="color: #666;">에서</span>'
		. '<br><span style="color: #666;">' . t($descriptions[$randomIndex]) . '</span>';
}

# 회사 설명 문구 원문 목록 (한국어). 추천기업 문구의 단일 출처
function getCompDescSourceList()
{
	return [
		"내일을 만들어 나갈 인재를 모집합니다.",
		"함께 할 인재를 모집합니다.",
		"직원을 모집합니다.",
		"함께 성장할 인재를 모집합니다.",
		"함께 할 인재를 찾습니다."
	];
}

# 회사 설명 문구만 (글자, 모바일 추천기업 카드용)
# $seed 를 주면 같은 값마다 같은 문구를 고른다 (언어 전환 때 문구가 다시 뽑히지 않도록). 없으면 무작위
function getRandomCompDescText($seed = null)
{
	$descriptions = getCompDescSourceList();
	$index = ($seed === null) ? mt_rand(0, count($descriptions) - 1) : ((int) $seed) % count($descriptions);
	return t($descriptions[$index]);
}

# 회사 설명 문구를 한국어·중국어 둘 다 돌려준다 (언어 전환 때 서버를 다시 부르지 않도록 화면에 함께 넣는다)
# 반환: ['ko' => 한국어 문구, 'zh' => 중국어 문구]
function getCompDescPair($seed)
{
	$descriptions = getCompDescSourceList();
	$ko = $descriptions[((int) $seed) % count($descriptions)];
	return ['ko' => $ko, 'zh' => t_lang($ko, 'zh')];
}

/**
 * 나이 범위를 포맷팅된 문자열로 변환
 * @param string $rc_sage 시작 나이 (예: "20", "0", "")
 * @param string $rc_eage 종료 나이 (예: "50", "0", "")
 * @return string 포맷팅된 나이 문자열
 * 예: ("20", "50") → "20 ~ 50대"
 *     ("20", "") → "20세 ~"
 *     ("", "50") → "~ 50대"
 *     ("", "") → "나이무관"
 *     ("0", "0") → "나이무관"
 */
function formatAgeRange($rc_sage, $rc_eage)
{
	$sage = trim((string)$rc_sage);
	$eage = trim((string)$rc_eage);

	if (($sage === '' || $sage === '0') && ($eage === '' || $eage === '0')) {
		return t('나이무관');
	}

	if ($sage !== '' && $sage !== '0' && $eage !== '' && $eage !== '0') {
		return $sage . ' ~ ' . $eage . t('대');
	}

	if ($sage !== '' && $sage !== '0') {
		return $sage . t('세 ~');
	}

	if ($eage !== '' && $eage !== '0') {
		return '~ ' . $eage . t('대');
	}

	return t('나이무관');
}

/**
 * 급여 타입 포맷팅 (첫 번째 값만)
 * 추천인재 슬라이더에서 사용
 * @param string $price_type 급여 타입 (예: "일급,주급,월급")
 * @return string 첫 번째 급여 타입 HTML (예: "<em>일급</em>")
 */
function getPriceTypeFirst($price_type)
{
	if (!$price_type) {
		return "";
	}

	if ($price_type === "일급,주급,월급") {
		return "<em>" . t("급여협의") . "</em>";
	}

	$types = array_map('trim', explode(',', $price_type));
	$types = array_filter($types);

	if (empty($types)) {
		return "";
	}

	return "<em>" . t(reset($types)) . "</em>";
}

/**
 * 근무 형태 포맷팅 (첫 번째 값만)
 * 추천인재 슬라이더에서 사용
 * @param string $work_type 근무 형태 (예: "주간,야간,2교대" 또는 HTML <span>주간</span><span>야간</span>)
 * @return string 첫 번째 근무 형태 HTML (예: "<em class='wtype1'>주간</em>")
 */
function getWorkTypeFirst($work_type)
{
	if (!$work_type) {
		return "";
	}

	$items = [];

	// HTML span 형식 처리
	if (strpos($work_type, '<span>') !== false) {
		if (preg_match_all('/<span>(.*?)<\/span>/', $work_type, $matches)) {
			$items = $matches[1];
		}
	} else {
		// 쉼표로 구분된 일반 문자열 처리
		$items = preg_split('/\s*,\s*/', $work_type);
	}

	$items = array_filter(array_map('trim', $items));

	if (empty($items)) {
		return "";
	}

	// 첫 번째 값만 처리
	$text = reset($items);
	$cls = '';
	if ($text === '주간') {
		$cls = 'wtype1';
	} else if ($text === '야간') {
		$cls = 'wtype2';
	} else if ($text === '2교대') {
		$cls = 'wtype3';
	}

	// 클래스 판정은 원문 기준, 표시 문구만 번역
	return '<em class="' . $cls . '">' . t($text) . '</em>';
}

/**
 * 모바일/PC 구분하여 제목 길이 반환
 * @return int 모바일은 25, PC는 50
 */
function getTruncateLength()
{
	$isMobile = preg_match('/(Mobile|Android|iPhone|iPad|iPod)/', $_SERVER['HTTP_USER_AGENT']);
	return $isMobile ? 25 : 50;
}

/**
 * 채용공고 목록 행 포맷팅 (recruitModel::getRecruitList() 결과 → 화면 표시용)
 * recruit.php(채용목록 첫 화면)와 recruit_proc.php(getRecruitList AJAX)가 같은 결과를 내도록 한 곳에서 처리
 * rt_* 값은 화면에 그대로 출력하는 HTML, 그 외 텍스트는 출력하는 쪽에서 이스케이프한다
 *
 * @param array $list 공고 목록
 * @param int $truncate_length 공고명 최대 길이 (보통 getTruncateLength())
 * @return array
 */
// 인재 목록 한 행을 화면 표시용 값으로 변환 (첫 화면 SSR과 목록 AJAX가 함께 쓴다)
// 필드는 AJAX 응답(resume_proc)과 같은 합집합이다. 카드 파셜은 필요한 것만 읽는다
if (!function_exists('formatResumeListRows')) {
	function formatResumeListRows($list, $truncate_length = 18)
	{
		// 중국어 페이지면 이력서 제목을 번역문으로 (말줄임 전에 적용)
		$list = translate_rows($list, array('ru_name' => 'T'));
		$formatted_list = array();
		foreach ($list as $row) {
			$ru_work = isset($row['ru_work']) ? $row['ru_work'] : '';
			$ru_work_type = isset($row['ru_work_type']) ? $row['ru_work_type'] : '';
			$ru_price_type = isset($row['ru_price_type']) ? $row['ru_price_type'] : '';
			$ru_week = isset($row['ru_week']) ? trim($row['ru_week']) : '';
			$mm_birth = isset($row['mm_birth']) ? $row['mm_birth'] : '';
			$mm_nation = isset($row['mm_nation']) ? $row['mm_nation'] : '';
			$ad_addr = isset($row['ad_addr']) ? $row['ad_addr'] : '';

			// 근무희망요일 처리: 간편등록시 ru_week가 비어있으면 기본값(월~금) 사용
			if (($ru_week === "" || $ru_week === null)) {
				$ru_week = "월,화,수,목,금";
			}

			$formatted_list[] = array(
				'ru_idx' => isset($row['ru_idx']) ? $row['ru_idx'] : '',
				'mm_idx' => isset($row['mm_idx']) ? $row['mm_idx'] : '',
				'pm_idx' => isset($row['pm_idx']) ? $row['pm_idx'] : null,
				'ru_recom_badge' => getRecomBadgeHtml(isset($row['pm_idx']) ? $row['pm_idx'] : null),
				'book_yn' => isset($row['book_yn']) ? $row['book_yn'] : 'N',
				'ru_name' => (mb_strlen($row['ru_name']) > $truncate_length) ? mb_substr($row['ru_name'], 0, $truncate_length) . '...' : $row['ru_name'],
				'ru_resume_img' => getResumeImg($row),
				'ru_work_img' => getWorkingImg($ru_work),
				'ru_work_badge' => getWorkingBadge($ru_work),
				'ru_work_type' => getWorkTypeWithColor($ru_work_type),
				'ru_price_type' => getPriceType($ru_price_type),
				'ru_price_type_raw' => $ru_price_type,
				'ru_work_type_raw' => $ru_work_type,
				'ru_week_raw' => $ru_week,
				'rc_idx' => isset($row['rc_idx']) ? $row['rc_idx'] : '',
				'ru_week' => getWeekYoil($ru_week),
				'mm_nation' => $mm_nation,
				'mm_age' => getKoreanAge($mm_birth),
				'ad_addr' => removeBigAddr($ad_addr),
				'ru_my_type' => isset($row['ru_my_type']) ? $row['ru_my_type'] : '',
				'up_dt_timestamp' => isset($row['up_dt']) ? getTimeText($row['up_dt']) : '',
				'distance' => isset($row['distance']) ? $row['distance'] : '',
				'chat_rm_idx' => '',
				'chat_type' => ''
			);
		}
		return $formatted_list;
	}
}

// PC 목록 첫 화면을 서버에서 그릴지 판단: 검색·페이지 URL 파라미터가 하나도 없는 PC 진입이면 true
// 조건이 있으면 JS가 URL 조건을 복원해 AJAX로 조회하므로 서버는 그리지 않는다 (칩·목록 불일치 방지)
if (!function_exists('isPcListSsrEntry')) {
	function isPcListSsrEntry()
	{
		$keys = array('area', 'category', 'work', 'pay', 'price_type', 'week', 'sex', 'nation', 'age', 'reg', 'sort', 'page', 'text', 'sage', 'eage');
		foreach ($keys as $key) {
			if (isset($_GET[$key]) && $_GET[$key] !== '') {
				return false;
			}
		}
		return getDeviceType() == 'web';
	}
}

// 등록일 조건(reg) 파싱: 하루(YYMMDD 6자리) 또는 기간(YYMMDDYYMMDD 12자리, 시작+종료)
// 이미 변환된 "YYYY-MM-DD~YYYY-MM-DD" 문자열도 그대로 받는다 (컨트롤러 변환 후 모델이 다시 읽는 경우)
// 결과: "시작~종료" (YYYY-MM-DD~YYYY-MM-DD), 형식이 틀리거나 날짜가 없거나 시작이 종료보다 늦으면 ""
// 기간 길이는 제한하지 않는다
if (!function_exists('parseRegRange')) {
	function parseRegRange($value)
	{
		if (!is_string($value)) {
			return "";
		}
		if (preg_match('/^(\d{4})-(\d{2})-(\d{2})~(\d{4})-(\d{2})-(\d{2})$/', $value, $p)) {
			$from = regDateSafe($p[1], $p[2], $p[3]);
			$to = regDateSafe($p[4], $p[5], $p[6]);
		} elseif (preg_match('/^\d{6}$/', $value)) {
			$from = regDateFromYYMMDD(substr($value, 0, 6));
			$to = $from;
		} elseif (preg_match('/^\d{12}$/', $value)) {
			$from = regDateFromYYMMDD(substr($value, 0, 6));
			$to = regDateFromYYMMDD(substr($value, 6, 6));
		} else {
			return "";
		}
		if ($from === "" || $to === "" || $from > $to) {
			return "";
		}
		return $from . "~" . $to;
	}

	// 년·월·일을 검사해서 YYYY-MM-DD로 만든다 (실제 없는 날짜면 "")
	function regDateSafe($y, $m, $d)
	{
		return checkdate((int) $m, (int) $d, (int) $y) ? sprintf('%04d-%02d-%02d', (int) $y, (int) $m, (int) $d) : "";
	}

	// YYMMDD 6자리를 YYYY-MM-DD로 바꾼다 (20xx년으로 본다)
	function regDateFromYYMMDD($s)
	{
		return regDateSafe(2000 + (int) substr($s, 0, 2), substr($s, 2, 2), substr($s, 4, 2));
	}
}

// 주소의 reg 값을 읽어 "시작~종료" 형식으로 돌려준다 (없거나 잘못된 값이면 "")
// 채용공고(recruit.php)와 인재 목록(resume.php) 컨트롤러가 함께 쓴다
if (!function_exists('getUrlRegDate')) {
	function getUrlRegDate()
	{
		return parseRegRange(input_get("reg", ""));
	}
}

// getWorkingImg()가 만든 업종 아이콘 HTML에서 앞 $max개만 남긴다 (PC 카드 공간 제한, 기존 JS slice(2)와 같은 동작)
if (!function_exists('trimCategoryLabelImg')) {
	function trimCategoryLabelImg($html, $max = 2)
	{
		if (!$html || !preg_match_all('/<img[^>]*class=[\'"]category-label[\'"][^>]*>/', $html, $matches)) {
			return '';
		}
		return implode(' ', array_slice($matches[0], 0, $max));
	}
}

// 추천공고 슬라이더 카드 포맷 (recruit_proc::getRecruitRecoList와 같은 값 + web/_partial/recruit_reco_card.php 키)
if (!function_exists('formatRecruitRecoRows')) {
	function formatRecruitRecoRows($list, $truncate_length)
	{
		// 중국어 페이지면 공고명을 번역문으로 (말줄임 전에 적용)
		$list = translate_rows($list, array('rc_name' => 'T'));
		$formatted = array();
		foreach ($list as $row) {
			$rc_name = isset($row['rc_name']) ? $row['rc_name'] : '';
			if (mb_strlen($rc_name) > $truncate_length) {
				$rc_name = mb_substr($rc_name, 0, $truncate_length) . '...';
			}
			$rc_price_type = isset($row['rc_price_type']) ? $row['rc_price_type'] : '';
			$rc_nation = isset($row['rc_nation_nm']) ? $row['rc_nation_nm'] : '';
			$formatted[] = array(
				'rc_idx' => $row['rc_idx'],
				'book_yn' => isset($row['book_yn']) ? $row['book_yn'] : 'N',
				'rc_name' => $rc_name,
				'rt_recruit_img' => getRecruitImg($row),
				'rt_work_img' => getWorkingImg(isset($row['rc_work']) ? $row['rc_work'] : ''),
				'rt_work_badge' => getWorkingBadge(isset($row['rc_work']) ? $row['rc_work'] : '', 2),
				'rc_work_type' => isset($row['rc_work_type']) ? $row['rc_work_type'] : '',
				'rt_work_type' => getWorkTypeWithColor(isset($row['rc_work_type']) ? $row['rc_work_type'] : ''),
				'rt_price_type' => getConvertPriceType($rc_price_type, isset($row['rc_price_rep']) ? $row['rc_price_rep'] : ''),
				'rc_price_type' => $rc_price_type,
				'rc_price_rep' => isset($row['rc_price_rep']) ? $row['rc_price_rep'] : '',
				'rc_price_pay' => isset($row['rc_price_pay']) ? $row['rc_price_pay'] : 0,
				'rc_nation_nm' => str_replace('만', '', $rc_nation),
				'rc_age_nm' => formatAgeRange(isset($row['rc_sage']) ? $row['rc_sage'] : 0, isset($row['rc_eage']) ? $row['rc_eage'] : 0),
				'ad_addr' => removeBigAddr(isset($row['ad_addr']) ? $row['ad_addr'] : '')
			);
		}
		return $formatted;
	}
}

// 추천인재 슬라이더 카드 포맷 (search_reco_list2025와 같은 기준, 첫 화면·AJAX 공용)
if (!function_exists('formatResumeRecoRows')) {
	function formatResumeRecoRows($list)
	{
		// 중국어 페이지면 이력서 제목을 번역문으로 (말줄임 전에 적용)
		$list = translate_rows($list, array('ru_name' => 'T'));
		$truncate_length = getTruncateLength();
		$formatted_list = array();
		foreach ($list as $row) {
			$ru_work = isset($row['ru_work']) ? $row['ru_work'] : '';
			$ru_work_type = isset($row['ru_work_type']) ? $row['ru_work_type'] : '';
			$ru_price_type = isset($row['ru_price_type']) ? $row['ru_price_type'] : '';
			$ru_week = isset($row['ru_week']) ? trim($row['ru_week']) : '';
			$ru_week_yn = isset($row['ru_week_yn']) ? $row['ru_week_yn'] : 'N';
			$mm_birth = isset($row['mm_birth']) ? $row['mm_birth'] : '';
			$mm_nation = isset($row['mm_nation']) ? $row['mm_nation'] : '';
			$ad_addr = isset($row['ad_addr']) ? $row['ad_addr'] : '';

			// 근무희망요일 처리: 간편등록시 ru_week가 비어있으면 기본값(월~금) 사용
			if ($ru_week_yn !== "Y" && ($ru_week === "" || $ru_week === null)) {
				$ru_week = "월,화,수,목,금";
			}

			$formatted_list[] = array(
				'ru_idx' => isset($row['ru_idx']) ? $row['ru_idx'] : '',
				'mm_idx' => isset($row['mm_idx']) ? $row['mm_idx'] : '',
				'book_yn' => isset($row['book_yn']) ? $row['book_yn'] : 'N',
				'ru_name' => (isset($row['ru_name']) && mb_strlen($row['ru_name']) > $truncate_length) ? mb_substr($row['ru_name'], 0, $truncate_length) . '...' : (isset($row['ru_name']) ? $row['ru_name'] : ''),
				'ru_resume_img' => getResumeImg($row),
				'ru_work_img' => getWorkingImg($ru_work),
				'ru_work_badge' => getWorkingBadge($ru_work),
				'ru_price_type_raw' => $ru_price_type,
				'ru_work_type' => getWorkTypeFirst($ru_work_type),
				'ru_price_type' => getPriceTypeFirst($ru_price_type),
				'ru_week' => getWeekYoil($ru_week),
				'mm_nation' => $mm_nation,
				'mm_age' => getKoreanAge($mm_birth),
				'ad_addr' => removeBigAddr($ad_addr),
				'ru_my_type' => isset($row['ru_my_type']) ? getMyType($row['ru_my_type']) : ''
			);
		}
		return $formatted_list;
	}
}

// 상세검색 지역(searchAreaStr JSON: [{"addr":"인천광역시 강화군 강화읍","step":3,"no":"123"}]) 파싱
// 클라이언트가 만든 값이므로 형식이 맞는 항목만 사용 (addr 문자열, step 1~3, 최대 10곳)
if (!function_exists('parseSearchAreaList')) {
	function parseSearchAreaList($searchAreaStr)
	{
		$result = array();
		$area_list = is_string($searchAreaStr) ? json_decode($searchAreaStr, true) : null;
		if (!is_array($area_list)) {
			return $result;
		}
		foreach ($area_list as $area) {
			if (count($result) >= 10) {
				break;
			}
			if (!is_array($area) || !isset($area["addr"]) || !is_string($area["addr"]) || trim($area["addr"]) == "") {
				continue;
			}
			$step = isset($area["step"]) ? (int) $area["step"] : 3;
			if ($step < 1 || $step > 3) {
				$step = 3;
			}
			$result[] = array(
				"addr" => trim($area["addr"]),
				"step" => $step,
				"no" => (isset($area["no"]) && (is_string($area["no"]) || is_int($area["no"]))) ? (string) $area["no"] : "",
			);
		}
		return $result;
	}
}

/**
 * 인재검색(hr_list) 상세검색 선택지 — PC·모바일 화면과 서버 검색 조건 정리가 함께 쓰는 기준 목록
 * - 이력서에는 '시급'이 없으므로 급여형태는 일급/주급/월급
 *   '협의'는 선택지로 두지 않는다: 이력서의 협의는 일급·주급·월급을 전부 고른 값으로 저장되고,
 *   모델의 "급여 3개 이상은 어떤 급여 검색에도 포함" 규칙으로 이미 모든 급여 검색에 나온다
 * - strict: true면 목록에 없는 값은 버린다. false면 그대로 두고 '전체 선택' 판단에만 쓴다
 * - 근무형태·근무요일은 st_code(근무형태·근무요일, use_yn='Y') 값과 같다 (2026-12-14 확인). 코드표를 바꾸면 여기도 맞춘다
 *
 * @return array [필드 => ['values' => string[], 'strict' => bool]]
 */
if (!function_exists('getResumeSearchOptions')) {
	function getResumeSearchOptions()
	{
		return array(
			"category" => array("values" => array("생산", "물류", "건설", "운전배달", "식당", "서비스", "사무직", "상담", "기타"), "strict" => true),
			"work_type" => array("values" => array("주간", "야간", "2교대"), "strict" => true),
			"week" => array("values" => array("월", "화", "수", "목", "금", "토", "일"), "strict" => true),
			"price_type" => array("values" => array("일급", "주급", "월급"), "strict" => true),
			"sex" => array("values" => array("남자", "여자"), "strict" => true),
			"nationality" => array("values" => array("내국인", "외국인"), "strict" => true),
		);
	}
}

/**
 * 채용공고 검색(job_list) 상세검색 선택지 — PC·모바일 화면과 서버 검색 조건 정리가 함께 쓰는 기준 목록
 * - 급여형태는 시급/일급/주급/월급. '협의'는 선택지로 두지 않는다:
 *   급여협의 공고(rc_price_type='급여협의' 또는 급여 3개 이상)는 모델 규칙으로 어떤 급여 검색에도 포함된다
 * - 나머지 항목은 인재검색과 같은 값
 *
 * @return array [필드 => ['values' => string[], 'strict' => bool]]
 */
if (!function_exists('getRecruitSearchOptions')) {
	function getRecruitSearchOptions()
	{
		$options = getResumeSearchOptions();
		$options["price_type"] = array("values" => array("시급", "일급", "주급", "월급"), "strict" => true);
		return $options;
	}
}

/**
 * 인재검색 조건 정리 — 목록 AJAX·주소 진입·저장된 조건이 모두 이 함수를 거쳐 같은 조건을 만든다
 *
 * @param array $raw normalizeListSearchParams() 참고
 * @return array getResumeSearchList2025()가 받는 검색 조건 (page·pagesize·mm_idx·seed·ru_work는 호출부가 넣는다)
 */
if (!function_exists('normalizeResumeSearchParams')) {
	function normalizeResumeSearchParams($raw)
	{
		return normalizeListSearchParams($raw, getResumeSearchOptions());
	}
}

/**
 * 채용공고 검색 조건 정리 — 목록 AJAX·주소 진입·저장된 조건이 모두 이 함수를 거쳐 같은 조건을 만든다
 *
 * @param array $raw normalizeListSearchParams() 참고
 * @return array getRecruitList()가 받는 검색 조건 (page·pagesize·mm_idx·seed·compidx는 호출부가 넣는다)
 */
if (!function_exists('normalizeRecruitSearchParams')) {
	function normalizeRecruitSearchParams($raw)
	{
		return normalizeListSearchParams($raw, getRecruitSearchOptions());
	}
}

/**
 * 목록 검색 조건 정리 (인재·공고 공통) — PC와 모바일이 같은 조건을 고르면 같은 결과가 나오게 하는 한 곳
 * - 여러 값 항목: "^" 또는 ","로 나눔 → 허용 값만 남김 → 선택지를 전부 골랐으면 ""(전체)
 * - 나이: 20대~70대 전체(sage<=20, eage>=79)면 ""(나이 무관)
 * - 지역: searchAreaStr(JSON) 기준 최대 3곳, 없으면 search_addr 배열을 최대 3곳까지 그대로 사용
 *
 * @param array $raw     원본 값 (text, category, work_type, week, price_type, sex, nationality, sage, eage,
 *                       search_addr, searchAreaStr, addrName, reg_days, order_by — 없는 키는 빈 값)
 * @param array $options 선택지 목록 (getResumeSearchOptions() / getRecruitSearchOptions())
 * @return array 정리된 검색 조건
 */
if (!function_exists('normalizeListSearchParams')) {
	function normalizeListSearchParams($raw, $options)
	{
		$raw = is_array($raw) ? $raw : array();
		$get_str = function ($key) use ($raw) {
			return (isset($raw[$key]) && (is_string($raw[$key]) || is_int($raw[$key]))) ? trim((string) $raw[$key]) : "";
		};

		$result = array(
			"text" => $get_str("text"),
			"addrName" => $get_str("addrName"),
			"reg_days" => $get_str("reg_days"),
			"order_by" => $get_str("order_by") !== "" ? $get_str("order_by") : "recent",
		);

		// 여러 값 항목 정리
		foreach ($options as $key => $option) {
			$picked = array();
			foreach (preg_split('/[\^,]/', $get_str($key)) as $val) {
				$val = trim($val);
				if ($val === "" || in_array($val, $picked, true)) {
					continue;
				}
				if ($option["strict"] && !in_array($val, $option["values"], true)) {
					continue;
				}
				$picked[] = $val;
			}
			// 선택지를 전부 골랐으면 '전체'와 같으므로 조건을 비운다 (값을 그대로 보내면 목록에 없는 값의 글이 빠진다)
			$all_picked = count(array_diff($option["values"], $picked)) === 0;
			$result[$key] = $all_picked ? "" : implode("^", $picked);
		}

		// 나이 (출생연도 비교에 그대로 들어가므로 정수만)
		$sage = (int) $get_str("sage");
		$eage = (int) $get_str("eage");
		if ($sage > 0 && $eage > 0 && $sage <= 20 && $eage >= 79) {
			$sage = 0;
			$eage = 0;
		}
		$result["sage"] = $sage > 0 ? (string) $sage : "";
		$result["eage"] = $eage > 0 ? (string) $eage : "";

		// 지역 (최대 3곳)
		$max_area = 3;
		$area_list = array_slice(parseSearchAreaList($get_str("searchAreaStr")), 0, $max_area);
		if (count($area_list) > 0) {
			$result["search_addr"] = array_map(function ($area) { return $area["addr"]; }, $area_list);
			$result["search_addr_step"] = array_map(function ($area) { return $area["step"]; }, $area_list);
			$result["searchAreaStr"] = json_encode($area_list, JSON_UNESCAPED_UNICODE);
		} else {
			$addr_list = isset($raw["search_addr"]) ? (array) $raw["search_addr"] : array();
			$addr_list = array_values(array_filter(array_map(function ($addr) {
				return is_string($addr) ? trim($addr) : "";
			}, $addr_list), "strlen"));
			$result["search_addr"] = array_slice($addr_list, 0, $max_area);
			$result["search_addr_step"] = array();
			$result["searchAreaStr"] = "";
		}

		return $result;
	}
}

if (!function_exists('formatRecruitListRows')) {
	function formatRecruitListRows($list, $truncate_length)
	{
		// 중국어 페이지면 공고명을 번역문으로 (말줄임 전에 적용)
		$list = translate_rows($list, array('rc_name' => 'T'));
		$formatted_list = array();
		foreach ($list as $row) {
			$rc_work = isset($row['rc_work']) ? $row['rc_work'] : '';
			$rc_work_type = isset($row['rc_work_type']) ? $row['rc_work_type'] : '';
			$rc_price_type = isset($row['rc_price_type']) ? $row['rc_price_type'] : '';
			$rc_price_rep = isset($row['rc_price_rep']) ? $row['rc_price_rep'] : '';
			$rc_price_pay = isset($row['rc_price_pay']) ? $row['rc_price_pay'] : '';
			$rc_sage = isset($row['rc_sage']) ? $row['rc_sage'] : '';
			$rc_eage = isset($row['rc_eage']) ? $row['rc_eage'] : '';
			$rc_nation_nm = isset($row['rc_nation_nm']) ? $row['rc_nation_nm'] : '';
			$ad_addr = isset($row['ad_addr']) ? $row['ad_addr'] : '';
			$pm_idx = isset($row['pm_idx']) ? $row['pm_idx'] : null;

			$formatted_list[] = array(
				'rc_idx' => isset($row['rc_idx']) ? $row['rc_idx'] : '',
				'mm_idx' => isset($row['mm_idx']) ? $row['mm_idx'] : '',
				'pm_idx' => $pm_idx,
				'rt_recom_badge' => getRecomBadgeHtml($pm_idx),
				'book_yn' => isset($row['book_yn']) ? $row['book_yn'] : 'N',
				'rc_name' => (mb_strlen($row['rc_name']) > $truncate_length) ? mb_substr($row['rc_name'], 0, $truncate_length) . '...' : $row['rc_name'],
				'rt_recruit_img' => getRecruitImg($row),
				'rt_work_img' => getWorkingImg($rc_work),
				'rt_work_badge' => getWorkingBadge($rc_work, 2),
				'rt_work_type' => getWorkTypeWithColor($rc_work_type),
				'rt_price_type' => getConvertPriceType($rc_price_type, $rc_price_rep),
				'rt_price_pay' => getConvertPrice($rc_price_pay, $rc_price_type),
				'rc_price_type' => $rc_price_type,
				'rc_price_rep' => $rc_price_rep,
				'rc_price_pay' => $rc_price_pay,
				'rc_work_type' => $rc_work_type,
				'mq_idx' => isset($row['mq_idx']) ? $row['mq_idx'] : '',
				'rc_nation_nm' => (in_array($rc_nation_nm, array("무관", "내국인,외국인"))) ? "국적무관" : $rc_nation_nm,
				'rc_age_nm' => formatAgeRange($rc_sage, $rc_eage),
				'ad_addr' => removeBigAddr($ad_addr),
				'mm_id' => isset($row['mm_id']) ? $row['mm_id'] : '',
				'up_dt' => (isset($row['up_dt']) && $row['up_dt'] != '') ? getTimeText($row['up_dt']) : ''
			);
		}
		return $formatted_list;
	}
}

// 탈퇴 후 같은 정보(전화번호·DI·SNS계정)로 로그인·재가입을 막는 기간(일)
// 이 기간이 지나면 정리 배치(cleanup_withdrawn_members)가 개인정보를 삭제한다 - 차단 기간과 정리 시점은 항상 같은 값이어야 함
// (2026-10-21 15일 → 5일로 변경. 코드 주석의 "15일"은 이 상수를 뜻함. 화면 안내 문구도 이 상수를 출력)
if (!defined('WITHDRAW_BLOCK_DAYS')) {
	define('WITHDRAW_BLOCK_DAYS', 5);
}

/**
 * 최근 탈퇴(WITHDRAW_BLOCK_DAYS일 이내) 회원이면 재가입 가능일(Y-m-d), 아니면 false
 * - 대상 상태: 'N'(본인 탈퇴), 'H'(관리자 삭제)
 * - fire_dt가 비어 있으면 false (영구 차단 방지, 정리 배치가 fire_dt를 채움)
 * @param array|null $mem_info st_member 행
 * @return string|false
 */
if (!function_exists('get_withdrawn_rejoin_date')) {
	function get_withdrawn_rejoin_date($mem_info)
	{
		if (empty($mem_info) || !isset($mem_info["mm_status"]) || !in_array($mem_info["mm_status"], ["N", "H"], true)) {
			return false;
		}
		if (empty($mem_info["fire_dt"]) || substr($mem_info["fire_dt"], 0, 4) == "0000") {
			return false;
		}
		$rejoin_ts = strtotime($mem_info["fire_dt"] . " +" . WITHDRAW_BLOCK_DAYS . " days");
		if ($rejoin_ts === false || $rejoin_ts <= time()) {
			return false;
		}
		return date("Y-m-d", $rejoin_ts);
	}
}

/**
 * 탈퇴 회원 공통 안내 문구 (모든 로그인·재가입 경로에서 동일하게 사용)
 * @param array $mem_info 최근 탈퇴 회원 행 (findRecentWithdrawn 결과)
 * @return string
 */
if (!function_exists('withdrawn_message')) {
	function withdrawn_message($mem_info)
	{
		$rejoin_dt = get_withdrawn_rejoin_date($mem_info);
		if ($rejoin_dt === false) {
			return t("탈퇴한 회원입니다.");
		}
		return t("탈퇴한 회원입니다.") . "\n(" . $rejoin_dt . t(" 이후 재가입 가능합니다.)");
	}
}

/**
 * 안심번호 통화 기록(bizcall_logs 행)을 화면 표시값으로 바꾼다.
 * 인재 상세의 "최근 통화" 한 줄(첫 화면)과 통화 기록 팝업(/resume_proc/call_history)이 같이 쓴다. PC·모바일 공용.
 *
 * @param array $rows  membermodel::getResumeCallLogs() 결과 (최근 순, $limit 보다 한 건 더 들어올 수 있다)
 * @param int   $limit 보여 줄 최대 건수
 * @return array visible(기록 있음), line_date(가장 최근 통화 "12.30 14:05"),
 *               items[](date_text "2026.12.30 14:05", connected 연결 여부, status_text "2분 13초" 또는 "부재중"), more(더 있음)
 */
if (!function_exists('buildResumeCallHistory')) {
	function buildResumeCallHistory($rows, $limit = 30)
	{
		$rows = is_array($rows) ? array_values($rows) : array();
		$limit = max(1, (int) $limit);
		$more = count($rows) > $limit;
		$rows = array_slice($rows, 0, $limit);

		$items = array();
		$line_date = "";
		foreach ($rows as $row) {
			// 통화 시작 시각: 비즈콜이 보낸 YYYYMMDDHHMMSS. 모양이 다르면 우리가 기록한 시각(created_at)을 쓴다
			$start = isset($row["call_start_at"]) ? (string) $row["call_start_at"] : "";
			$ts = false;
			if (preg_match('/^\d{14}$/', $start)) {
				$dt = DateTime::createFromFormat('YmdHis', $start);
				$ts = $dt ? $dt->getTimestamp() : false;
			}
			if ($ts === false && !empty($row["created_at"])) {
				$ts = strtotime((string) $row["created_at"]);
			}
			if ($ts === false) {
				continue;
			}

			// 통화 시간(초): 0초는 상대가 받지 않은 통화
			$sec = isset($row["duration"]) ? max(0, (int) $row["duration"]) : 0;
			if ($sec <= 0) {
				$status_text = t("부재중");
			} else if ($sec < 60) {
				$status_text = $sec . t("초");
			} else {
				$status_text = intdiv($sec, 60) . t("분") . " " . ($sec % 60) . t("초");
			}

			if ($line_date === "") {
				$line_date = date("m.d H:i", $ts);
			}
			$items[] = array(
				"date_text" => date("Y.m.d H:i", $ts),
				"connected" => $sec > 0,
				"status_text" => $status_text,
			);
		}

		return array(
			"visible" => !empty($items),
			"line_date" => $line_date,
			"items" => $items,
			"more" => $more,
		);
	}
}
