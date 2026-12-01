<?php if (! defined('BASEPATH')) exit('No direct script access allowed');

class common
{
	private $ci;

	// 뿌리오 v1 토큰 캐시 (getPpurioAccessToken에서 사용): 토큰 값, 발급 시각(unix time)
	private $_ppurio_token = '';
	private $_ppurio_token_at = 0;
	private $_ppurio_config;

	function __construct()
	{
		$ci = &get_instance();
	}

	function today()
	{
		return date("Y-m-d H:i:s");
	}

	//현재 URL
	function currentUrl()
	{
		return parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
	}

	//게스트 등록
	function insertGuest($info)
	{
		$db = DB('default', true);

		//중복확인
		$sql = "select *
    			FROM st_guest
    			where gt_session_id = '" . ($info["gt_session_id"]) . "' ";

		$tmp_result = $db->query($sql);
		$guest_info = $tmp_result->row_array();

		if ($guest_info != null) {
			return $guest_info;
		} else {
			if (!$result = $db->insert("st_guest", $info)) {
				return null;
			}
			$tmp_result = $db->query($sql);
			$guest_info = $tmp_result->row_array();
			return $guest_info;
		}
	}


	//카테고리 리스트 가져오기
	function getCategory()
	{
		$db = DB('default', true);
		$sql = "select *
    			FROM st_category
    			where del_yn = 'N'
				order by ct_sort asc ";

		$tmp_result = $db->query($sql);
		$category_list = $tmp_result->result_array();

		$result = [];
		foreach ($category_list as  $ct) {
			if ($ct["ct_depth"] == "1") {
				$result[] = array(
					"ct_idx" => $ct["ct_idx"],
					"ct_name" => $ct["ct_name"],
					"list" => []
				);
			}
		}

		//2댑스 처리
		foreach ($result as $pt_key => $pt) {
			foreach ($category_list as  $ct) {
				if ($ct["ct_depth"] == "2") {
					if ($pt["ct_idx"] == $ct["ct_parent"]) {
						$result[$pt_key]["list"][] = [
							"ct_idx" => $ct["ct_idx"],
							"ct_name" => $ct["ct_name"],
							"list" => []
						];
					}
				}
			}
		}

		//3댑스 처리
		foreach ($result as $pt_key => $pt) {
			foreach ($pt["list"] as $pt_key2 => $pt2) {
				foreach ($category_list as  $ct) {
					if ($ct["ct_depth"] == "3") {
						if ($pt2["ct_idx"] == $ct["ct_parent"]) {
							$result[$pt_key]["list"][$pt_key2]["list"][] = [
								"ct_idx" => $ct["ct_idx"],
								"ct_name" => $ct["ct_name"]
							];
						}
					}
				}
			}
		}

		return $result;
	}

	//설정정보 가져오기
	function getSetting()
	{
		$db = DB('default', true);
		$sql = "select *
    			FROM st_setting
				where st_use_yn = 'Y'";

		$result = $db->query($sql);
		$row = $result->row();

		if ($row != null) {
			return $this->getClsArray($row);
		} else {
			return null;
		}
	}

	//세션 설정정보 가져오기
	function getSessionDataList($session_key, $minute = 60)
	{
		if ($force == false && $this->getSession($session_key) != null) {
			if (time() - $_SESSION[$session_key . "_TIME"] > $minute * 60) {
				//세션 재생성
			} else {
				return $this->getSession($session_key);
			}
		}

		if ($session_key == "WORK_TYPE") {
			$db = DB('default', true);
			$sql = "select *
	    			FROM st_code
					where use_yn = 'Y'
					and cd_grp = '희망업무'
					";

			$stmt = $db->query($sql);
			$list = $stmt->result_array();

			$return = [];
			foreach ($list as $row) {
				$return[$row["cd_val"]] = ["icon" => $row["cd_val2"], "img1" => $row["cd_val3"], "img2" => $row["cd_val4"]];
			}
		} else if ($session_key == "ADDR_LIST") {
			$db = DB('default', true);
			$sql = "select ca_ad1,ca_num
	    			FROM st_code_addr
	    			group by ca_ad1,ca_num
	    			order by ca_num asc
					";
			$stmt = $db->query($sql);
			$list = $stmt->result_array();

			$return = $list;
		} else if ($session_key == "TAG_LIST") {
			$db = DB('default', true);
			$sql = "select *
	    			FROM st_setting
	    			where st_group = '태그'
	    			and st_key = 'search'
					";
			$stmt = $db->query($sql);
			$info = $stmt->row_array();

			if ($info != null) {
				$return = explode(",", $info["st_value"]);
			} else {
				return [];
			}
		}

		# 세션 처리
		$this->setSession($session_key, $return);
		$this->setSession($session_key . "_TIME", time());

		return $return;
	}

	//결제 정보 획득
	function getPgInfo($pg_name, $info, $o_num, $price)
	{
		if ($pg_name == "이니시스") {
			require_once(getcwd() . '/application/common/pg/inicis/libs/INIStdPayUtil.php');
			$SignatureUtil = new INIStdPayUtil();

			$mid = ($info["sp_test_yn"] == "N" ? $info["sp_test_id"] : $info["sp_shop_id"]);
			$signKey = ($info["sp_test_yn"] == "N" ? $info["sp_test_key"] : $info["sp_shop_key"]);
			$timestamp = $SignatureUtil->getTimestamp();

			$is_test_mode = ($info["sp_test_yn"] == "N");
			$price = $price;
			$mKey = $SignatureUtil->makeHash($signKey, "sha256");

			$params = array(
				"oid" => $o_num,
				"price" => $price,
				"timestamp" => $timestamp
			);
			$sign = $SignatureUtil->makeSignature($params);

			// 웹 위변조 방지값 (INIStdPay verification): SHA256("oid=..&price=..&signKey=..&timestamp=..")
			// 키 순서는 makeSignature 내부에서 알파벳 정렬되므로 위 형식과 일치한다
			$verification = $SignatureUtil->makeSignature([
				"oid" => $o_num,
				"price" => $price,
				"signKey" => $signKey,
				"timestamp" => $timestamp
			]);

			// 모바일 위변조 방지값 (INIpay P_CHKFAKE): base64(SHA512(P_AMT + P_OID + P_TIMESTAMP + HashKey)), 공백 없이 연결
			// 모바일 타임스탬프는 매뉴얼대로 밀리초 단위(13자리, TimeInMillis)를 쓴다
			$p_timestamp = (string) round(microtime(true) * 1000);
			$p_amt = (string) (int) $price;
			$p_chkfake = base64_encode(hash("sha512", $p_amt . $o_num . $p_timestamp . $signKey, true));

			// 모바일 결제 요청 주소: 테스트 모드(N)는 이니시스 테스트 서버, 운영(Y)은 운영 서버 (매뉴얼 기준)
			// 테스트 MID를 운영 주소로 보내면 실제 승인이 날 수 있으므로 모드에 따라 주소를 고른다
			$mobile_pay_url = $is_test_mode ? "https://stgmobile.inicis.com/smart/payment/" : "https://mobile.inicis.com/smart/payment/";

			return [
				"proc_mode" => $info["sp_test_yn"],
				"mobile_pay_url" => $mobile_pay_url,
				"mid" => $mid,
				"mKey" => $mKey,
				"timestamp" => $timestamp,
				"sign" => $sign,
				"verification" => $verification,
				"p_timestamp" => $p_timestamp,
				"p_chkfake" => $p_chkfake,
				"price" => $price,
				"o_num" => $o_num,
			];
		}
	}

	//결제 정보 획득
	function gpCancel($pg_name, $pg_info, $paymethod, $type, $tid, $msg, $price, $confirm_price)
	{
		try {
			$this->CI = &get_instance();
			if ($pg_name == "이니시스") {
				$clientIp = $this->CI->common->getIpAddr();
				$mid = ($pg_info["sp_test_yn"] == "N" ? $pg_info["sp_test_id"] : $pg_info["sp_shop_id"]);
				$signKey = ($pg_info["sp_test_yn"] == "N" ? $pg_info["sp_test_cancel_key"] : $pg_info["sp_shop_cancel_key"]);
				$timestamp = date("YmdHis");

				if ($paymethod == "CARD") {
					$paymethod = "Card";
				}

				//해쉬키 생성
				if ($type == "Refund") {
					$hashData = hash("sha512", $signKey . $type . $paymethod . $timestamp . $clientIp . $mid . $tid);
				} else {
					$hashData = hash("sha512", $signKey . $type . $paymethod . $timestamp . $clientIp . $mid . $tid . $price . $confirm_price);
				}

				$params = array(
					'type' => $type,
					'paymethod' => $paymethod,
					'timestamp' => $timestamp,
					'clientIp' => $clientIp,
					'mid' => $mid,
					'tid' => $tid,
					'msg' => $msg,
					'hashData' => $hashData
				);

				if ($type == "PartialRefund") {
					$params["price"] = $price;
					$params["confirmPrice"] = $confirm_price;
				}

				$url = "https://iniapi.inicis.com/api/v1/refund";  		// 전송 URL

				$ch = curl_init();                                      //curl 초기화
				curl_setopt($ch, CURLOPT_URL, $url);                    // 전송 URL 지정하기
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);     	//요청 결과를 문자열로 반환
				curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);      		//connection timeout 10초
				curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));       //POST data
				curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/x-www-form-urlencoded; charset=utf-8')); // 전송헤더 설정
				curl_setopt($ch, CURLOPT_POST, 1);                       // post 전송

				$response = curl_exec($ch);
				curl_close($ch);

				$json_result = json_decode($response);

				return [
					"code" => $json_result->resultCode,
					"msg" => "[이니시스 메시지]" . $json_result->resultMsg,
					"log" => $response,
				];
			}
		} catch (Exception $ex) {
			return [
				"code" => "91",
				"msg" => "[취소 처리 오류]" . $ex->getMessage(),
				"log" => "오류내용 : " . $ex->getMessage()
			];
		}
	}

	//테이블 기본키 얻기
	function getTblIdx($table)
	{
		$db = DB('default', true);
		$db->set('idx', 'idx + 1', FALSE)->where(array("table_name" => $table))->update('st_table_idx');
		$query = $db->get_where("st_table_idx", array("table_name" => $table));
		$row = $query->row_array();
		$ret = ($row["alias"] . str_pad(($row["idx"]), $row["size"] - strlen($row["alias"]), "0", STR_PAD_LEFT));
		return $ret;
	}

	//주문키 생성
	function getOrderKey()
	{
		$db = DB('default', true);

		$o_num = "";
		for ($i = 0; $i < 10; $i++) {
			$rand = $this->getRandNum();
			$o_num =  strtoupper(sprintf("OD" . substr(date("Y"), 2, 2) . '-' . date("md") . '-' . '%04x', mt_rand(0, 0xffff)));
			$query = $db->get_where("st_order", array("o_num" => $o_num));
			$row = $query->row_array();
			if ($row == null) {
				break;
			}
		}

		//없으면 새로 생성하여 리턴
		return $o_num;
	}

	//랜덤 숫자 생성 4자리
	function getRandNum()
	{
		$rand = mt_rand(10, 10000);
		return str_pad($rand, 4, "0", STR_PAD_LEFT);
	}

	//랜덤 숫자 생성 6자리
	function getRandNum6()
	{
		$rand = mt_rand(10, 1000000);
		return str_pad($rand, 6, "0", STR_PAD_LEFT);
	}

	//**'배열(Array)'**강제로 변환
	function getClsArray($data)
	{   
		return json_decode(json_encode($data), true);
	}

	//DB 데이터 암호화
	function getSqlPass($value)
	{
		$db = DB('default', true);
		$sql = "select password('" . $value . "') as pass;";
		$query = $db->query($sql);
		$row = $query->row_array();
		//var_dump($row["pass"]);
		return $row["pass"];
	}

	// 페이지 이동처리
	function goLocation($loc, $msg = "")
	{
		if ($msg != "") {
			// JS 작은따옴표 문자열용 이스케이프: 역슬래시, 작은따옴표, 줄바꿈 (줄바꿈 그대로 넣으면 JS 문법 오류로 alert가 안 뜸)
			$msg = str_replace(array("\\", "'", "\n", "\r"), array("\\\\", "\\'", "\\n", ""), $msg);
			echo "<script>alert('" . $msg . "');</script>";
		}

		if (strpos($loc, "http") === false) {
			$loc = get_current_domain() . $loc;
		}

		redirect($loc, 'refresh');
		exit;
	}

	// 페이지 이동처리
	function scriptReplace($loc, $msg = "")
	{
		// SNS 팝업 로그인은 결과를 본창에 넘기고 팝업을 닫는다
		if (is_oauth_popup_request()) {
			oauth_popup_relay($loc, $msg);
		}

		//안드로이드용 replace
		echo "
			<script>
			function _replace(url){
			  if(history.replaceState){
			    history.replaceState(null, document.title, url);
			    history.go(0);
			  }else{
			    location.replace(url);
			  }
			}
			</script>
		";

		if ($msg != "") {
			// JS 작은따옴표 문자열용 이스케이프: 역슬래시, 작은따옴표, 줄바꿈 (줄바꿈 그대로 넣으면 JS 문법 오류로 alert가 안 뜸)
			$msg = str_replace(array("\\", "'", "\n", "\r"), array("\\\\", "\\'", "\\n", ""), $msg);
			echo "<script>alert('" . $msg . "');</script>";
		}

		if (strpos($loc, "http") === false) {
			$loc = get_current_domain() . $loc;
		}

		echo "<script>_replace('$loc');</script>";
		exit;
	}

	/**
		 * 탈퇴 등 로그인 차단 안내 후 로그인 화면 이동
		 * - PC(web): alert 대신 /member/login?alert_msg= 로 넘겨 페이지의 alertdialog(commonAlert)로 표시
		 * - 모바일: 기존 scriptReplace(네이티브 alert) 유지
		 * @param string $msg  안내 문구 (\n 포함 가능)
		 */
		function loginAlertReplace($msg)
		{
			if (getDeviceType() == "web") {
				$this->scriptReplace("/member/login?alert_msg=" . urlencode($msg));
			}
			$this->scriptReplace("/member/login", $msg);
		}

		// 뒤로가기 처리
	function goBack($msg = "")
	{
		if ($msg != "") {
			// JS 작은따옴표 문자열용 이스케이프: 역슬래시, 작은따옴표, 줄바꿈 (줄바꿈 그대로 넣으면 JS 문법 오류로 alert가 안 뜸)
			$msg = str_replace(array("\\", "'", "\n", "\r"), array("\\\\", "\\'", "\\n", ""), $msg);
			echo "<script>alert('" . $msg . "');</script>";
		}
		echo "<script>history.go(-1);</script>";
		exit;
	}

	//파라미터제거
	function removeParam($param, $data)
	{
		$url = $_SERVER['REQUEST_URI'];
		$url = str_replace("?" . $param . "=" . $data, "", $url);
		$url = str_replace("&" . $param . "=" . $data, "", $url);
		return $url;
	}

	//세션등록
	function setSession($name, $data)
	{
		$_SESSION[$name] = $data;
	}

	//세션얻기
	function getSession($name)
	{
		if (!isset($_SESSION[$name])) {
			return null;
		} else {
		// $array: 데이터를 쓰기 쉽게 하기 위해서 배열로 변환
			$array = $this->getClsArray($_SESSION[$name]);
			return $array;
		}
	}

	//세션삭제
	function removeSession($name)
	{
		if (isset($_SESSION[$name])) {
			$_SESSION[$name] = null;
		}
	}

	//접속경로 확인 (태블릿은 PC로 취급)
	function getLocation()
	{
		// 앱이면 모바일(M)로 판단 (헤더 또는 user-agent 이름표 기준)
		if (get_app_os_type() !== '') {
			return "M";
		}

		$user_agent = $_SERVER['HTTP_USER_AGENT'];

		// 태블릿 감지 (iPad, Android 태블릿 등) → PC로 처리
		if (preg_match('/(iPad|Android)/i', $user_agent)) {
			// iPad는 무조건 태블릿
			if (preg_match('/iPad/i', $user_agent)) {
				return "W";
			}
			// Android의 경우, "Mobile" 키워드가 없으면 태블릿
			if (preg_match('/Android/i', $user_agent) && !preg_match('/Mobile/i', $user_agent)) {
				return "W";
			}
		}

		// 모바일 기기 감지
		$mobilechk = '/(iPod|iPhone|Android|BlackBerry|SymbianOS|SCH-M\d+|Opera Mini|Windows CE|Nokia|SonyEricsson|webOS|PalmOS)/i';
		if (preg_match($mobilechk, $user_agent)) {
			return "M";
		} else {
			return "W";
		}
	}

	//접속 아이피 가져오기
	function getIpAddr()
	{
		if (
			!empty($_SERVER['HTTP_CLIENT_IP']) &&
			getenv('HTTP_CLIENT_IP')
		) {
			return $_SERVER['HTTP_CLIENT_IP'];
		} elseif (
			!empty($_SERVER['HTTP_X_FORWARDED_FOR']) &&
			getenv('HTTP_X_FORWARDED_FOR')
		) {
			return $_SERVER['HTTP_X_FORWARDED_FOR'];
		} elseif (
			!empty($_SERVER['REMOTE_HOST']) &&
			getenv('REMOTE_HOST')
		) {
			return $_SERVER['REMOTE_HOST'];
		} elseif (
			!empty($_SERVER['REMOTE_ADDR']) &&
			getenv('REMOTE_ADDR')
		) {
			return $_SERVER['REMOTE_ADDR'];
		}
		return "";
	}

	function getBrowser()
	{
		$userAgent = $_SERVER["HTTP_USER_AGENT"];

		if (preg_match("/MSIE*/", $userAgent)) {
			// 익스플로러

			if (preg_match("/MSIE 6.0[0-9]*/", $userAgent)) {
				$browser = "Explorer 6";
			} elseif (preg_match("/MSIE 7.0*/", $userAgent)) {
				$browser = "Explorer 7";
			} elseif (preg_match("/MSIE 8.0*/", $userAgent)) {
				$browser = "Explorer 8";
			} elseif (preg_match("/MSIE 9.0*/", $userAgent)) {
				$browser = "Explorer 9";
			} elseif (preg_match("/MSIE 10.0*/", $userAgent)) {
				$browser = "Explorer 10";
			} else {
				// 익스플로러 기타
				$browser = "Explorer ETC";
			}
		} elseif (preg_match("/Trident*/", $userAgent &&  preg_match("/rv:11.0*/", $userAgent &&  preg_match("/Gecko*/", $userAgent)))) {
			$browser = "Explorer 11";
		} elseif (preg_match("/(Mozilla)*/", $userAgent)) {
			// 모질라 (파이어폭스)
			$browser = "mozilla";
		} elseif (preg_match("/(Nav|Gold|X11|Mozilla|Nav|Netscape)*/", $userAgent)) {
			// 네스케이프, 모질라(파이어폭스)
			$browser = "Netscape/mozilla";
		} elseif (preg_match("/Opera*/", $userAgent)) {
			// 오페라
			$browser = "Opera";
		} else {
			$browser = "Other";
		}

		return  $browser;
	}

	//OS정로 리턴
	function getOS()
	{
		$user_agent = $_SERVER['HTTP_USER_AGENT'];
		$os_platform  = "Unknown";
		$os_array     = array(
			'/windows nt 10/i'      =>  'Windows 10',
			'/windows nt 6.3/i'     =>  'Windows 8.1',
			'/windows nt 6.2/i'     =>  'Windows 8',
			'/windows nt 6.1/i'     =>  'Windows 7',
			'/windows nt 6.0/i'     =>  'Windows Vista',
			'/windows nt 5.2/i'     =>  'Windows Server 2003/XP x64',
			'/windows nt 5.1/i'     =>  'Windows XP',
			'/windows xp/i'         =>  'Windows XP',
			'/windows nt 5.0/i'     =>  'Windows 2000',
			'/windows me/i'         =>  'Windows ME',
			'/win98/i'              =>  'Windows 98',
			'/win95/i'              =>  'Windows 95',
			'/win16/i'              =>  'Windows 3.11',
			'/macintosh|mac os x/i' =>  'Mac OS X',
			'/mac_powerpc/i'        =>  'Mac OS 9',
			'/linux/i'              =>  'Linux',
			'/ubuntu/i'             =>  'Ubuntu',
			'/iphone/i'             =>  'iPhone',
			'/ipod/i'               =>  'iPod',
			'/ipad/i'               =>  'iPad',
			'/android/i'            =>  'Android',
			'/blackberry/i'         =>  'BlackBerry',
			'/webos/i'              =>  'Mobile'
		);

		foreach ($os_array as $regex => $value)
			if (preg_match($regex, $user_agent))
				$os_platform = $value;

		return $os_platform;
	}

	function getRefers()
	{
		$refer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : null;

		if ($refer == null) {
			return "";
		} else {
			return $refer;
		}
	}

	function getCurrentUrl()
	{
		if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
			$link = "https";
		} else {
			$link = "http";
		}

		$link .= "://";
		$link .= $_SERVER['HTTP_HOST'];
		$link .= $_SERVER['REQUEST_URI'];
		return  $link;
	}

	//이미지 업로드
	// $_FILES는 원본 파일을 가리키는 입력 정보이고, $result는 그 파일을 처리한 결과표
	// $ipt_name: input type="file" name 속성값
	//$_FILES를 읽어서 $result를 채우는 함수
	function img_upload($path, $ipt_name)
	{
		$this->CI = &get_instance();

		$real_upload_path = "resource/uploads/";
		$upload_base = FCPATH . $real_upload_path;

		if (!file_exists($upload_base . $path)) {
			mkdir($upload_base . $path, 0755, true);
		}

		$root = $upload_base . $path;

		$config['upload_path'] = $root;     //'/website/mall/resource/upload/' . $path;
		$config['allowed_types'] = '*';
		$config['max_size']	= '1000048';
		$config['encrypt_name'] = TRUE; // 파일 이름을 무작위로 바꾸기
		$config['remove_spaces'] = TRUE;

		if (isset($_FILES[$ipt_name]) == false) {
			$result["SUCCESS"] = FALSE;
			$result["URL"] = "";
			$result["FILE_NAME"] = "";
			$result["ERROR"] = "파일이 존재하지 않습니다.";
			return $result;
		}

		$chk_ext = $this->file_type_chk($_FILES[$ipt_name]["name"], "img");
		if ($chk_ext == false) {
			$result["SUCCESS"] = FALSE;
			$result["URL"] = "";
			$result["FILE_NAME"] = "";
			$result["ERROR"] = "허용되지 않은 파일 확장자 입니다.";
			return $result;
		}

		$info = $this->CI->load->library('upload', $config);
		$result = array(
			'IS_FILE' => FALSE,
			'URL' => "",
			'ERROR' => "",
			'FILE_NAME' => ""
		);

		if (! $this->CI->upload->do_upload($ipt_name)) { // 파일 전송 실행
			$error = array('error' => $this->CI->upload->display_errors()); // display_errors:업로드 실패 원인을 알고 싶을 때
			//var_dump($error);
			$result["IS_FILE"] = FALSE;
			$result["URL"] = "";
			$result["FILE_NAME"] = "";
			$result["ERROR"] = $this->CI->upload->display_errors('', '');
			$result["SUCCESS"] = false;
			if (empty($_FILES[$ipt_name]['name'])) {
				$result["EMPTY"] = "EMPTY";
			} else {
				$result["EMPTY"] = "";
			}
		} else {  // 업로드 성공 시 실행 코드
			$data = array('upload_data' => $this->CI->upload->data()); // 업로드 성공 후에 정보가져오기/업로드된 파일의 모든 정보(파일명, 크기, 확장자 등)를 가져와서 $data 안에 저장
				// 저장 URL은 "/"로 시작해야 목록/미리보기 <img src>에서 깨지지 않는다 (상대경로 금지)
				$real_upload_path = "/" . $real_upload_path;
			$file_name = $data['upload_data']['raw_name'];
			$url = $real_upload_path . $path . "/" . $file_name . $data['upload_data']['file_ext'];
			$result["IS_FILE"] = TRUE;
			$result["URL"] = $url;
			$result["FILE_NAME"] = $file_name . $data['upload_data']['file_ext'];
			$result["ORIG_NAME"] = $data['upload_data']['orig_name'];
			$result["ERROR"] = "";
			$result["WIDTH"] = $data['upload_data']['image_width'];
			$result["HEIGHT"] = $data['upload_data']['image_height'];
			$result["SIZE"] = $data['upload_data']['file_size'];
			$result["TYPE"] = $data['upload_data']['image_type'];
			$result["EMPTY"] = "";
			$result["SUCCESS"] = true;
			$result["TYPE_NUM"] = $this->getExtNum($data['upload_data']['file_ext']);
		}

		return $result;
	}

	//이미지 업르도 리사이즈
	function img_upload_resize($path, $ipt_name, $size = 800)
	{
		$this->CI = &get_instance();
		$real_upload_path = "resource/uploads/";
		$upload_base = FCPATH . $real_upload_path;

		if (!file_exists($upload_base . $path)) {
			mkdir($upload_base . $path, 0755, true);
		}

		$root = $upload_base . $path;

		//리자이즈 경로 추가
		if (!file_exists($root . "/resize")) {
			mkdir($root . "/resize", 0755, true);
		}

		$config['upload_path'] = $root;     //'/website/mall/resource/upload/' . $path;
		$config['allowed_types'] = '*';
		$config['max_size']	= '8192';
		$config['encrypt_name'] = TRUE;
		$config['remove_spaces'] = TRUE;

		if (isset($_FILES[$ipt_name]) == false) {
			$result["SUCCESS"] = FALSE;
			$result["URL"] = "";
			$result["FILE_NAME"] = "";
			$result["ERROR"] = "파일이 존재하지 않습니다.";
			return $result;
		}

		$chk_ext = $this->file_type_chk($_FILES[$ipt_name]["name"], "img");
		if ($chk_ext == false) {
			$result["SUCCESS"] = FALSE;
			$result["URL"] = "";
			$result["FILE_NAME"] = "";
			$result["ERROR"] = "허용되지 않은 파일 확장자 입니다.";
			return $result;
		}

		$info = $this->CI->load->library('upload', $config);
		$result = array(
			'IS_FILE' => FALSE,
			'URL' => "",
			'ERROR' => "",
			'FILE_NAME' => ""
		);

		if (! $this->CI->upload->do_upload($ipt_name)) {
			$error = array('error' => $this->CI->upload->display_errors());
			$result["IS_FILE"] = FALSE;
			$result["URL"] = "";
			$result["FILE_NAME"] = "";
			$result["ERROR"] = $this->CI->upload->display_errors('', '');
			$result["SUCCESS"] = false;
			if (empty($_FILES[$ipt_name]['name'])) {
				$result["EMPTY"] = "EMPTY";
			} else {
				$result["EMPTY"] = "";
			}
		} else {

			$data = array('upload_data' => $this->CI->upload->data());
			$file_name = $data['upload_data']['raw_name'];
			$url = "/resource/uploads/" . $path . "/" . $file_name . $data['upload_data']['file_ext'];
			$file_ext = strtolower($data['upload_data']['file_ext']);

			#모바일 이미지 돌리기 (GIF 제외)
			if ($file_ext !== '.gif') {
				$this->img_rotate($root . "/" . $file_name . $data['upload_data']['file_ext']);
			}

			#파일 사이즈
			$img_size = filesize($root . "/" . $file_name . $data['upload_data']['file_ext']);
			$img_size = $img_size / 1024;
			$quilty = 100;

			if ($img_size > 3000) {
				$quilty = 77;
			} else if ($img_size > 2000) {
				$quilty = 83;
			} else if ($img_size > 1000) {
				$quilty = 85;
			} else if ($img_size > 100) {
				$quilty = 90;
			}

			//1MB가 넘는 이미지는 퀄리티를 낮춘다. 77%
			$file_ext = strtolower($data['upload_data']['file_ext']);

			// GIF 파일인 경우 애니메이션 유지를 위해 리사이징 스킵 (GD2는 GIF 애니메이션 미지원)
			if ($file_ext === '.gif') {
				$url = '/resource/uploads/' . $path . '/' . $file_name . $data['upload_data']['file_ext'];
				$result["RESIZE"] = false;
			} else {
				// GIF가 아닌 경우 리사이징 진행
				$config_resize['image_library'] = 'gd2';
				$config_resize['source_image'] =  $root . "/" . $file_name . $data['upload_data']['file_ext'];
				$config_resize['new_image'] =  $root . "/resize/" . $file_name . $data['upload_data']['file_ext'];
				$config_resize['maintain_ratio']   = TRUE;
				$config_resize['quality']       = $quilty;
				$config_resize['width']       = $size;
				$config_resize['height']       = $size;

				$this->CI->load->library('image_lib');
				$this->CI->image_lib->initialize($config_resize);
				if (! $this->CI->image_lib->resize()) {
					echo $this->CI->image_lib->display_errors();
					$this->CI->image_lib->clear();
					return "";
				} else {
					$this->CI->image_lib->clear();
					$url = '/resource/uploads/' . $path . '/resize/'  . $file_name . $data['upload_data']['file_ext'];

					//리사이즈 성공시 기존파일 삭제
					if (unlink($root . "/" . $file_name . $data['upload_data']['file_ext'])) {
					}
					$result["RESIZE"] = true;
				}
			}

			$result["IS_FILE"] = TRUE;
			$result["URL"] = $url;
			$result["FILE_NAME"] = $file_name . $data['upload_data']['file_ext'];
			$result["ORIG_NAME"] = $data['upload_data']['orig_name'];
			$result["ERROR"] = "";
			$result["WIDTH"] = $size;
			$result["HEIGHT"] = $size;
			$result["SIZE"] = $data['upload_data']['file_size'];
			$result["TYPE"] = $data['upload_data']['image_type'];
			$result["EMPTY"] = "";
			$result["SUCCESS"] = true;
			$result["TYPE_NUM"] = $this->getExtNum($data['upload_data']['file_ext']);
		}

		return $result;
	}

	// 채용공고 임시 업로드 폴더 경로 (회원 mm_idx 기준, resource/uploads 기준 상대경로)
	// 사진은 등록완료 전까지 여기 머물고, 24시간 지나면 cron(cleanup_temp_recruit_images)이 지운다.
	function recruit_temp_path($mm_idx)
	{
		// 경로에 쓸 수 없는 문자는 제거 (mm_idx는 숫자 키라 정상 값은 그대로 남는다)
		$safe_idx = preg_replace('/[^0-9A-Za-z_]/', '', (string) $mm_idx);
		return "temp/" . ($safe_idx !== "" ? $safe_idx : "0");
	}

	// 임시 폴더의 사진을 정식 폴더(recruit)로 복사하고, 저장할 데이터 안의 경로를 바꾼다.
	// 복사로 두는 이유: DB 저장이 실패해도 임시 원본이 남아 있어 작성 화면의 사진이 깨지지 않는다.
	function promote_recruit_temp_images(&$data, $mm_idx)
	{
		$upload_base = FCPATH . "resource/uploads/";
		$temp_url = "/resource/uploads/" . $this->recruit_temp_path($mm_idx) . "/";
		$temp_dir = $upload_base . $this->recruit_temp_path($mm_idx) . "/";
		$new_url = "/resource/uploads/recruit/";

		// 메인, 썸네일, 본문(rc_desc HTML 안의 이미지), 상세사진 1~3
		$fields = ["rc_img1", "rc_img2", "rc_img3", "rc_img4", "rc_img5", "rc_thumb", "rc_detail_img1", "rc_detail_img2", "rc_detail_img3", "rc_desc"];

		foreach ($fields as $field) {
			if (!isset($data[$field]) || strpos($data[$field], $temp_url) === false) {
				continue;
			}

			// 데이터에 실제로 쓰인 파일명만 골라서 원본과 sm/md/lg 변형을 함께 복사
			// 본문 이미지(se2)는 resize/파일명, 메인 사진은 resize/sm|md|lg/파일명 형태라서 둘 다 잡는다
			preg_match_all('#' . preg_quote($temp_url, '#') . '(?:resize/(?:(?:sm|md|lg)/)?)?([A-Za-z0-9_.\-]+)#', $data[$field], $matches);
			foreach (array_unique($matches[1]) as $file_name) {
				$this->copy_recruit_temp_file($upload_base, $temp_dir, $file_name);
			}

			$data[$field] = str_replace($temp_url, $new_url, $data[$field]);
		}
	}

	// 임시 폴더의 한 장(원본 + resize/sm, md, lg)을 recruit 폴더로 복사
	function copy_recruit_temp_file($upload_base, $temp_dir, $file_name)
	{
		$dest_base = $upload_base . "recruit/";

		// 원본, resize/(본문 이미지), resize/sm|md|lg/(메인 사진 변형)을 모두 복사
		foreach (["", "resize/", "resize/sm/", "resize/md/", "resize/lg/"] as $sub) {
			$src = $temp_dir . $sub . $file_name;
			if (!is_file($src)) {
				continue;
			}

			$dest = $dest_base . $sub . $file_name;
			if (!is_dir(dirname($dest))) {
				mkdir(dirname($dest), 0755, true);
			}
			copy($src, $dest);
		}
	}

	// 임시 폴더 사진의 수정 시각을 지금으로 갱신 (24시간 청소 타이머를 다시 시작)
	// 작성 페이지 진입, 단계 저장, 미리보기 호출 때 불러서 작성 중인 사진이 지워지지 않게 한다.
	function touch_recruit_temp($mm_idx)
	{
		$temp_dir = FCPATH . "resource/uploads/" . $this->recruit_temp_path($mm_idx);
		if (!is_dir($temp_dir)) {
			return;
		}

		$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temp_dir, FilesystemIterator::SKIP_DOTS));
		foreach ($files as $file) {
			if ($file->isFile()) {
				@touch($file->getPathname());
			}
		}
	}

	// 반응형 이미지: 3가지 크기(sm:400px, md:800px, lg:1200px) 자동 생성
	function img_upload_responsive($path, $ipt_name)
	{
		$this->CI = &get_instance();
		$real_upload_path = "resource/uploads/";
		// FCPATH: CodeIgniter의 상수로, 애플리케이션의 루트 디렉토리 경로를 나타냅니다. 따라서 업로드된 파일을 저장할 기본 경로를 설정합니다.
		$upload_base = FCPATH . $real_upload_path;

		// 기존 이미지 URL 및 삭제 여부 확인 (img_upload_url와 동일한 폴백 로직)
		$ori_url = isset($_POST[$ipt_name . "_ori"]) ? ($_POST[$ipt_name . "_ori"]) : "";
		$del = isset($_POST[$ipt_name . "_del"]) ? ($_POST[$ipt_name . "_del"]) : "N";

		// 명시적 삭제 요청
		if ($del == "Y") {
			return [
				"SUCCESS" => false,
				"ERROR" => "삭제됨",
				"URL_SM" => "", "URL_MD" => "", "URL_LG" => ""
			];
		}

		if (!file_exists($upload_base . $path)) {
			mkdir($upload_base . $path, 0755, true);
		}

		$root = $upload_base . $path;

		// resize 폴더 생성 (sm, md, lg)
		foreach (['sm', 'md', 'lg'] as $size) {
			if (!file_exists($root . "/resize/{$size}")) {
				mkdir($root . "/resize/{$size}", 0755, true);
			}
		}

		$config['upload_path'] = $root;
		$config['allowed_types'] = '*';
		$config['max_size'] = '8192';
		$config['encrypt_name'] = TRUE;
		$config['remove_spaces'] = TRUE;

		if (isset($_FILES[$ipt_name]) == false) {
			// 새 파일이 없으면 기존 URL 반환 (수정 시 파일 미변경)
			return [
				"SUCCESS" => false,
				"ERROR" => "파일이 존재하지 않습니다.",
				"URL_SM" => $ori_url, "URL_MD" => $ori_url, "URL_LG" => $ori_url
			];
		}

		$chk_ext = $this->file_type_chk($_FILES[$ipt_name]["name"], "img");
		if ($chk_ext == false) {
			// 확장자 검증 실패 시 기존 URL 반환
			return [
				"SUCCESS" => false,
				"ERROR" => "허용되지 않은 파일 확장자입니다.",
				"URL_SM" => $ori_url, "URL_MD" => $ori_url, "URL_LG" => $ori_url
			];
		}

		$this->CI->load->library('upload', $config); // 파일 업로드 라이브러리 로드
		if (!$this->CI->upload->do_upload($ipt_name)) { // 파일 업로드 실행
			// 업로드 실패 시 기존 URL 반환
			return [
				"SUCCESS" => false,
				"ERROR" => $this->CI->upload->display_errors('', ''),
				"URL_SM" => $ori_url, "URL_MD" => $ori_url, "URL_LG" => $ori_url
			];
		}

		$data = $this->CI->upload->data(); // 업로드된 파일의 정보 가져오기
		$file_name = $data['raw_name'];
		$file_ext = $data['file_ext'];
		$orig_path = $root . "/" . $file_name . $file_ext;

		// 이미지 회전 처리 (GIF 제외)
		if (strtolower($file_ext) !== '.gif') {
			$this->img_rotate($orig_path);
		}

		// 파일 크기에 따른 품질 설정
		$img_size = filesize($orig_path) / 1024;
		$quality = 90;
		if ($img_size > 3000) $quality = 77;
		else if ($img_size > 2000) $quality = 83;
		else if ($img_size > 1000) $quality = 85;

		// 3가지 크기로 리사이징
		$sizes = [
			'sm' => 400,
			'md' => 800,
			'lg' => 1200
		];

		$urls = [];
		$file_ext_lower = strtolower($file_ext);

		// GIF 파일인 경우 애니메이션 유지를 위해 리사이징 스킵
		if ($file_ext_lower === '.gif') {
			// GIF는 리사이징하지 않고 원본을 lg 폴더에 복사하여 보관
			copy($orig_path, $root . "/resize/lg/" . $file_name . $file_ext);

			// 3가지 크기 모두 같은 원본 파일 URL 반환
			$orig_url = "/resource/uploads/{$path}/resize/lg/{$file_name}{$file_ext}";
			foreach ($sizes as $size_name => $size_px) {
				$urls["URL_" . strtoupper($size_name)] = $orig_url;
			}
		} else {
			// GIF가 아닌 경우 3가지 크기로 리사이징 (원본 비율 유지)
			$this->CI->load->library('image_lib');
			$max_sizes = ['sm' => 400, 'md' => 800, 'lg' => 1200];

			foreach ($sizes as $size_name => $size_px) {
				$config_resize = [
					'image_library' => 'gd2',
					'source_image' => $orig_path,
					'new_image' => $root . "/resize/{$size_name}/" . $file_name . $file_ext,
					'maintain_ratio' => TRUE,
					'quality' => $quality,
					'width' => $max_sizes[$size_name],
					'height' => $max_sizes[$size_name]
				];

				$this->CI->image_lib->clear();
				$this->CI->image_lib->initialize($config_resize);

				if (!$this->CI->image_lib->resize()) {
					$this->CI->image_lib->clear();
					continue;
				}

				$urls["URL_" . strtoupper($size_name)] = "/resource/uploads/{$path}/resize/{$size_name}/{$file_name}{$file_ext}";
				$this->CI->image_lib->clear();
			}
		}

		// 원본 삭제 (GIF는 lg 폴더에 복사했으므로 안전하게 삭제)
		if (file_exists($orig_path)) {
			unlink($orig_path);
		}

		return [
			"SUCCESS" => true,
			"URL_SM" => isset($urls["URL_SM"]) ? $urls["URL_SM"] : "",
			"URL_MD" => isset($urls["URL_MD"]) ? $urls["URL_MD"] : "",
			"URL_LG" => isset($urls["URL_LG"]) ? $urls["URL_LG"] : "",
			"FILE_NAME" => $file_name . $file_ext,
			"SIZE" => $data['file_size'],
			"TYPE" => $data['image_type']
		];
	}

	function img_rotate($img_path)
	{
		//이미지 정보 가져오기.(정보가 없는 이미지는 패스)
		try {
			$exifData = @exif_read_data($img_path);

			// 시계방향으로 90도 돌려줘야 정상인데 270도 돌려야 정상적으로 출력됨
			if (isset($exifData['Orientation'])) {
				if ($exifData['Orientation'] == 6) {
					$degree = 270;
				}
				// 반시계방향으로 90도 돌려줘야 정상
				else if ($exifData['Orientation'] == 8) {
					$degree = 90;
				} else if ($exifData['Orientation'] == 3) {
					$degree = 180;
				}

				if ($degree) {
					if ($exifData['FileType'] == 1) {
						$source = imagecreatefromgif($img_path);
						$source = imagerotate($source, $degree, 0);
						imagegif($source, $img_path);
					} else if ($exifData['FileType'] == 2) {
						$source = imagecreatefromjpeg($img_path); // imagecreatefromjpeg:GD 라이브러리
						$source = imagerotate($source, $degree, 0);
						imagejpeg($source, $img_path);
					} else if ($exifData['FileType'] == 3) {
						$source = imagecreatefrompng($img_path);
						$source = imagerotate($source, $degree, 0);
						imagepng($source, $img_path);
					}
					imagedestroy($source);
				}
			}
		} catch (Exception $ex) {
		}
	}

	//이미지 업로드후 URL을얻는다.
	function file_upload_url($path, $ipt_name)
	{
		$url = isset($_POST[$ipt_name . "_ori"]) ? ($_POST[$ipt_name . "_ori"]) : "";;
		$del = isset($_POST[$ipt_name . "_del"]) ? ($_POST[$ipt_name . "_del"]) : "N";

		if ($del == "Y") {
			return "";
		} else {
			$img = $this->file_upload($path, $ipt_name);

			if ($img["SUCCESS"] == true) {
				$url = $img["URL"];
			}
			return $url;
		}
	}

	//파일 업로드
	function file_upload($path, $ipt_name)
	{
		$this->CI = &get_instance();
		$real_upload_path = "/resource/uploads/";

		if (!file_exists(getcwd() . $real_upload_path . $path)) {
			mkdir(getcwd() . $real_upload_path . $path, 0755, true);
		}

		$root =  getcwd() . $real_upload_path . $path;

		$config['upload_path'] = $root;
		$config['max_size']	= '40048';
		$config['allowed_types'] = "*";
		$config['encrypt_name'] = TRUE;
		$config['remove_spaces'] = TRUE;

		if (isset($_FILES[$ipt_name]) == false) {
			$result["SUCCESS"] = FALSE;
			$result["URL"] = "";
			$result["FILE_NAME"] = "";
			$result["ERROR"] = "";
			return $result;
		}

		if ($_FILES[$ipt_name]["name"] == "") {
			$result["SUCCESS"] = FALSE;
			$result["URL"] = "";
			$result["FILE_NAME"] = "";
			$result["ERROR"] = "";
			return $result;
		}

		$chk_ext = $this->file_type_chk($_FILES[$ipt_name]["name"], "file");

		if ($chk_ext == false) {
			$result["SUCCESS"] = FALSE;
			$result["URL"] = "";
			$result["FILE_NAME"] = "";
			$result["ERROR"] = "허용되지 않은 파일 확장자 입니다.";
			return $result;
		}

		$info = $this->CI->load->library('upload', $config);
		$result = array(
			'IS_FILE' => FALSE,
			'URL' => "",
			'ERROR' => "",
			'FILE_NAME' => ""
		);

		if (! $this->CI->upload->do_upload($ipt_name)) {
			$error = array('error' => $this->CI->upload->display_errors());
			$result["IS_FILE"] = FALSE;
			$result["URL"] = "";
			$result["FILE_NAME"] = "";
			$result["ERROR"] = $this->CI->upload->display_errors('', '');
			$result["SUCCESS"] = false;
			if (empty($_FILES[$ipt_name]['name'])) {
				$result["EMPTY"] = "EMPTY";
			} else {
				$result["EMPTY"] = "";
			}
		} else {
			$data = array('upload_data' => $this->CI->upload->data());
			$file_name = $data['upload_data']['raw_name'];
			$url = $real_upload_path . $path . "/" . $file_name . $data['upload_data']['file_ext'];
			$result["IS_FILE"] = TRUE;
			$result["URL"] = $url;
			$result["FILE_NAME"] = $file_name . $data['upload_data']['file_ext'];
			$result["ORIG_NAME"] = $data['upload_data']['orig_name'];
			$result["ERROR"] = "";
			$result["WIDTH"] = $data['upload_data']['image_width'];
			$result["HEIGHT"] = $data['upload_data']['image_height'];
			$result["SIZE"] = $data['upload_data']['file_size'];
			$result["TYPE"] = $data['upload_data']['image_type'];
			$result["EMPTY"] = "";
			$result["SUCCESS"] = true;
			$result["TYPE_NUM"] = $this->getExtNum($data['upload_data']['file_ext']);
		}

		return $result;
	}

	//이미지 업로드후 URL + 원본파일명을 리턴받는다.
	function img_upload_url_name($path, $ipt_name)
	{
		$url = isset($_POST[$ipt_name . "_ori"]) ? ($_POST[$ipt_name . "_ori"]) : "";;
		$name = isset($_POST[$ipt_name . "_name_ori"]) ? ($_POST[$ipt_name . "_name_ori"]) : "";;
		$del = isset($_POST[$ipt_name . "_del"]) ? ($_POST[$ipt_name . "_del"]) : "N";
		if ($del == "Y") {
			return array("name" => "", "url" => "");
		} else {
			$img = $this->img_upload($path, $ipt_name);

			if ($img["SUCCESS"] == true) {
				$url = $img["URL"];
				$name = $_FILES[$ipt_name]["name"];
			}
			return array("name" => $name, "url" => $url);
		}
	}

	//업로드후 URL + 원본파일명을 리턴받는다.
	// ex: img_upload_url("member", "rc_img1");
	function img_upload_url($path, $ipt_name)
	{
		$url = isset($_POST[$ipt_name . "_ori"]) ? ($_POST[$ipt_name . "_ori"]) : "";;
		$del = isset($_POST[$ipt_name . "_del"]) ? ($_POST[$ipt_name . "_del"]) : "N";

		if ($del == "Y") {
			return "";
		} else {
			$img = $this->img_upload($path, $ipt_name);
			//$img = $this->img_upload_resize($path, $ipt_name);

			if ($img["SUCCESS"] == true) {
				$url = $img["URL"];
			}

			return $url;
		}
	}

	//업로드후 URL + 원본파일명을 리턴받는다.
	function img_upload_resize_url($path, $ipt_name, $size = 800)
	{
		$url = isset($_POST[$ipt_name . "_ori"]) ? ($_POST[$ipt_name . "_ori"]) : "";;
		$del = isset($_POST[$ipt_name . "_del"]) ? ($_POST[$ipt_name . "_del"]) : "N";

		if ($del == "Y") {
			return "";
		} else {
			//$img = $this->img_upload($path, $ipt_name);
			$img = $this->img_upload_resize($path, $ipt_name, $size);

			if ($img["SUCCESS"] == true) {
				$url = $img["URL"];
			}
			return $url;
		}
	}

	//업로드후 URL + 원본파일명을 리턴받는다.
	function img_upload_url_auto($path, $ipt_name)
	{
		$url = isset($_POST[$ipt_name . "_ori"]) ? ($_POST[$ipt_name . "_ori"]) : "";;
		$del = isset($_POST[$ipt_name . "_del"]) ? ($_POST[$ipt_name . "_del"]) : "N";
		if ($del == "Y") {
			return "";
		} else {
			$img = $this->img_upload($path, $ipt_name);
			if ($img["SUCCESS"] == true) {
				$url = $img["URL"];
			}
			return $url;
		}
	}

	//이미지 리사이즈 업로드후 URL + 원본파일명을 리턴받는다.
	function img_upload_url_name_resize($path, $ipt_name)
	{
		$url = isset($_POST[$ipt_name . "_ori"]) ? ($_POST[$ipt_name . "_ori"]) : "";;
		$name = isset($_POST[$ipt_name . "_name_ori"]) ? ($_POST[$ipt_name . "_name_ori"]) : "";;
		$del = isset($_POST[$ipt_name . "_del"]) ? ($_POST[$ipt_name . "_del"]) : "N";
		if ($del == "Y") {
			return array("name" => "", "url" => "");
		} else {
			$img = $this->img_upload_resize($path, $ipt_name);
			if ($img["SUCCESS"] == true) {
				$url = $img["URL"];
				$name = $_FILES[$ipt_name]["name"];
			}
			return array("name" => $name, "url" => $url);
		}
	}

	//업로드후 URL + 원본파일명을 리턴받는다.
	function file_upload_url_name($path, $ipt_name)
	{
		$url = isset($_POST[$ipt_name . "_ori"]) ? ($_POST[$ipt_name . "_ori"]) : "";;
		$name = isset($_POST[$ipt_name . "_name_ori"]) ? ($_POST[$ipt_name . "_name_ori"]) : "";;
		$del = isset($_POST[$ipt_name . "_del"]) ? ($_POST[$ipt_name . "_del"]) : "N";
		$error = "";
		if ($del == "Y") {
			return array("name" => "", "url" => "", "error" => "");
		} else {
			$img = $this->file_upload($path, $ipt_name);
			if ($img["SUCCESS"] == true) {
				$url = $img["URL"];
				$name = $_FILES[$ipt_name]["name"];
			}
			return array("name" => $name, "url" => $url, "error" => $error);
		}
	}

	//파일 유형 검증
	function file_type_chk($file_name, $type = "img")
	{
		try {
			$return = false;
			$extension = pathinfo($file_name, PATHINFO_EXTENSION);
			if ($type == "file") {
				$extArray = ['hwp', 'xls', 'doc', 'xlsx', 'docx', 'pdf', 'jpg', 'jpeg', 'gif', 'png', 'txt', 'ppt', 'pptx', 'zip'];
				foreach ($extArray as $ext) {
					if (strtolower($ext) == strtolower($extension)) {
						$return = true;
					}
				}
				return $return;
			} else if ($type == "img") {
				$extArray = ['jpg', 'jpeg', 'gif', 'png'];
				foreach ($extArray as $ext) {
					if (strtolower($ext) == strtolower($extension)) {
						$return = true;
					}
				}
				return $return;
			}
		} catch (Exception $ex) {
			return false;
		}
	}

	//확장자별 각도
	function getExtNum($ext)
	{
		if (strtolower($ext) == ".pdf") {
			return 0;
		} else if (strtolower($ext) == ".gif") {
			return 1;
		} else if (strtolower($ext) == ".jpg") {
			return 2;
		} else if (strtolower($ext) == ".jpg2") {
			return 2;
		} else if (strtolower($ext) == ".png") {
			return 3;
		} else if (strtolower($ext) == ".bmp") {
			return 6;
		} else {
			return 9;
		}
	}

	//CURL GET방식 처리한다.
	function httpGet($url)
	{
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		$output = curl_exec($ch);

		curl_close($ch);
		return $output;
	}

	//이메일 발송 로직
	function mailer($sendor, $sendor_email, $_email, $_title, $_content)
	{
		$sender = $sendor;
		$sender_mail = $sendor_email;

		//네이버 깨짐현상
		if (preg_match("/@naver.com/i", $_email)) {
			$_header = "From: \"" . $sender . "\" <" . $sender_mail . "> \r\n";
		} else {
			$_header = "From: \"" . "=?UTF-8?B?" . base64_encode($sender) . "?="  . "\" <" . $sender_mail . "> \r\n";
		}
		$_header .= "MIME-Version: 1.0\r\n";
		$_header .= "Content-Type: text/html; charset=utf-8\r\n";
		$_header .= "Reply-To:" . $sender_mail . "\r\n";

		return @mail($_email, '=?UTF-8?B?' . base64_encode($_title) . '?=', $_content, $_header,  "-f" . $sender_mail);
	}

	function getReturn($code, $msg = "")
	{
		return ["code" => $code, "msg" => $msg];
	}

	function getRemainCoin($sms_id, $sms_key)
	{

		$postvars = '"username":"' . $sms_id . '"';
		$postvars = $postvars . ', "key":"' . $sms_key . '"';
		$postvars = '{' . $postvars . '}';      //JSON 데이터

		$url = "https://directsend.co.kr/index.php/api_v2/remaining_money";

		//헤더정보
		$headers = array(
			"cache-control: no-cache",
			"content-type: application/json; charset=utf-8"
		);

		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $postvars);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
		curl_setopt($ch, CURLOPT_TIMEOUT, 20);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		$response = curl_exec($ch);
		curl_close($ch);

		return json_decode($response, TRUE);
	}

	function getSmsData($data, $array)
	{
		$template = [
			"USER_NAME" => "{{USER_NAME}}",
			"USER_ID" => "{{USER_ID}}",
			"USER_EMAIL" => "{{USER_EMAIL}}",
			"USER_JOIN_DT" => "{{USER_JOIN_DT}}",
			"ORDER_NO" => "{{ORDER_NO}}",
			"ORDER_USER_NAME" => "{{ORDER_USER_NAME}}",
			"ORDER_PRICE" => "{{ORDER_PRICE}}",
			"ORDER_STATUS" => "{{ORDER_STATUS}}",
			"ORDER_DT" => "{{ORDER_DT}}",
			"PAY_METHOD" => "{{PAY_METHOD}}",
			"CANCEL_PRICE" => "{{CANCEL_PRICE}}",
			"CANCEL_DT" => "{{CANCEL_DT}}",
			"REFUND_PRICE" => "{{REFUND_PRICE}}",
			"REFUND_DT" => "{{REFUND_DT}}",
			"CHANGE_PRICE" => "{{CHANGE_PRICE}}",
			"CHANGE_DT" => "{{CHANGE_DT}}",
			"SMS_AUTH" => "{{SMS_AUTH}}",
			"ACC_INFO" => "{{ACC_INFO}}",
			"BANK_RES_DT" => "{{BANK_RES_DT}}",
			"URL" => "{{URL}}",
			"PWD" => "{{PWD}}",
		];


		foreach ($template as $key => $tmp) {
			if (isset($array[$key])) {
				$data = str_replace($tmp, $array[$key], $data);
			}
		}
		return $data;
	}

	//sms 발송처리 뿌리오 (v1 공식 API, account=nau2025 기준 - 구 send_utf8_json.php/dongwonstec124 계정은 미사용 계정이라 폐기)
	function sendSms($phone, $msg, $auth = "")
	{
		$db = DB('default', true);

		// Android SMS Retriever API용 앱 해시값 (AppSignatureHelper로 추출한 11자리 값)
		// 해시값 추출 방법: 앱에서 AppSignatureHelper 실행 후 로그 확인
		$android_hash = "b7Yd0JKDM2U"; // Android SMS Retriever API 앱 해시값 (릴리즈 서명 기준)
		$msg = $msg . "\n" . $android_hash;

		$tokenResult = $this->getPpurioAccessToken();
		if (!isset($tokenResult['ok']) || !$tokenResult['ok']) {
			$error_msg = isset($tokenResult['error']) ? $tokenResult['error'] : '토큰 발급 실패';

			$sms_insert = [
				"sl_type" => "비밀번호인증",
				"sl_phone" => $phone,
				"sl_content" => $msg,
				"sl_status" => "N",
				"sl_auth" => $auth,
				"sl_result" => "token_error: " . $error_msg,
				"reg_id" => "system"
			];
			$db->insert('st_sms_send_list', $sms_insert);

			return [
				"code" => "99",
				"text" => $error_msg,
			];
		}

		$accessToken = $tokenResult['access_token'];
		$api_url = 'https://message.ppurio.com/v1/message';

		$ppurio_config = $this->getPpurioConfig();
		$account = isset($ppurio_config['account']) ? $ppurio_config['account'] : '';
		$fromNumber = isset($ppurio_config['from']) ? $ppurio_config['from'] : '0328330018';

		$target = ['to' => preg_replace('/[^0-9]/', '', $phone)];

		// 인증번호 메시지는 짧아 SMS(단문)로 충분
		$payload = [
			'account' => $account,
			'messageType' => 'SMS',
			'from' => $fromNumber,
			'duplicateFlag' => 'N',
			'content' => $msg,
			'targetCount' => 1,
			'targets' => [$target],
			'refKey' => 'otp-' . date('YmdHis') . '-' . mt_rand(10000, 99999),
		];

		$ch = curl_init();
		curl_setopt_array($ch, [
			CURLOPT_URL => $api_url,
			CURLOPT_POST => true,
			CURLOPT_HTTPHEADER => [
				'Authorization: Bearer ' . $accessToken,
				'Content-Type: application/json',
			],
			CURLOPT_POSTFIELDS => json_encode($payload),
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_TIMEOUT => 15,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_SSL_VERIFYHOST => 2,
		]);

		$response = curl_exec($ch);
		$httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curl_error = curl_error($ch);
		curl_close($ch);

		$is_success = ($response !== false && $httpStatus >= 200 && $httpStatus < 300);
		$result_text = $response !== false ? ('HTTP_' . $httpStatus) : ('curl_error: ' . $curl_error);

		//발송 리스트 입력
		$sms_insert = [
			"sl_type" => "비밀번호인증",
			"sl_phone" => $phone,
			"sl_content" => $msg,
			"sl_status" => $is_success ? "Y" : "N",
			"sl_auth" => $auth,
			"sl_result" => $result_text,
			"reg_id" => "system"
		];
		$db->insert('st_sms_send_list', $sms_insert);

		return [
			"code" => $is_success ? "00" : "99",
			"text" => $result_text,
		];
	}

	// 뿌리오 설정 로드 (PpurioClient와 동일한 방식)
	private function getPpurioConfig()
	{
		if (!isset($this->_ppurio_config)) {
			$this->_ppurio_config = array();
			if (function_exists('config_item')) {
				$cfg = config_item('ppurio');
				if (is_array($cfg)) {
					$this->_ppurio_config = $cfg;
				}
			}

			if (empty($this->_ppurio_config)) {
				// SHAREDPATH:/var/www/html/DEV_NOWAPK/application/common/
				// APPPATH:/var/www/html/DEV_NOWAPK/application/shop/

				$configPath = (defined('SHAREDPATH') ? SHAREDPATH : APPPATH . 'common/') . 'config/ppurio.php';
				if (file_exists($configPath)) {
					$config = array();
					include $configPath;
					if (isset($config['ppurio']) && is_array($config['ppurio'])) {
						$this->_ppurio_config = $config['ppurio'];
					}
				}
			}
		}

		// access_key는 설정 파일에 두지 않고 st_setting(st_group='뿌리오', st_key='액세스키')에서 읽는다 (PpurioClient와 동일)
		if (empty($this->_ppurio_config['access_key'])) {
			$db = DB('default', true);
			$query = $db->query(
				"SELECT st_value FROM st_setting WHERE st_group = ? AND st_key = ? LIMIT 1",
				array('뿌리오', '액세스키')
			);
			$row = $query->row_array();
			if (!empty($row['st_value'])) {
				$this->_ppurio_config['access_key'] = $row['st_value'];
			}
		}

		return $this->_ppurio_config;
	}

	// 뿌리오 토큰 발급 (24시간 유효) - v1 공식 API
	// 같은 요청(크론 1회 실행 등) 안에서는 발급받은 토큰을 23시간까지 재사용한다 (문자마다 토큰 API 호출 방지)
	private function getPpurioAccessToken()
	{
		if (!empty($this->_ppurio_token) && !empty($this->_ppurio_token_at)
			&& (time() - $this->_ppurio_token_at) < 23 * 3600) {
			return ['ok' => true, 'access_token' => $this->_ppurio_token];
		}

		$token_url = 'https://message.ppurio.com/v1/token';
		$ppurio_config = $this->getPpurioConfig();

		$account = isset($ppurio_config['account']) ? $ppurio_config['account'] : '';
		$access_key = isset($ppurio_config['access_key']) ? $ppurio_config['access_key'] : '';

		if (empty($account) || empty($access_key)) {
			return ['ok' => false, 'error' => 'ppurio 설정 누락(account/access_key)'];
		}

		$authHeader = 'Basic ' . base64_encode($account . ':' . $access_key);

		$ch = curl_init();
		curl_setopt_array($ch, [
			CURLOPT_URL => $token_url,
			CURLOPT_POST => true,
			CURLOPT_HTTPHEADER => ['Authorization: ' . $authHeader],
			CURLOPT_POSTFIELDS => '',
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_TIMEOUT => 15,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_SSL_VERIFYHOST => 2,
		]);

		$response = curl_exec($ch);
		$httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curl_error = curl_error($ch);
		curl_close($ch);

		if ($response === false) {
			return ['ok' => false, 'error' => 'cURL 오류: ' . $curl_error];
		}

		if ($httpStatus < 200 || $httpStatus >= 300) {
			return ['ok' => false, 'error' => 'HTTP ' . $httpStatus];
		}

		$decoded = json_decode($response, true);
		$token = isset($decoded['token']) ? $decoded['token'] : (isset($decoded['access_token']) ? $decoded['access_token'] : '');

		if (empty($token)) {
			// API 응답 전체를 로그에 남김 (디버깅용)
			
			return ['ok' => false, 'error' => 'token 누락'];
		}

		// 성공한 토큰만 캐시 (실패는 캐시하지 않아 다음 호출에서 다시 발급 시도)
		$this->_ppurio_token = $token;
		$this->_ppurio_token_at = time();

		return ['ok' => true, 'access_token' => $token];
	}

	// 알림 발송용 SMS - Ppurio 공식 API v1 기준
	// $subject: LMS 제목 (기본값은 기존 관리자 매칭 발송과 동일)
	function sendNotificationSms($phone, $msg, $messageType = 'LMS', $subject = '[AI 매칭 알림]')
	{
		// 파라미터 유효성 검사
		if (empty($phone) || empty($msg)) {
			return [
				"code" => "99",
				"text" => "phone 또는 msg가 비어있습니다.",
				"result" => "fail"
			];
		}

		$db = DB('default', true);

		// 토큰 발급
		$tokenResult = $this->getPpurioAccessToken();
		if (!isset($tokenResult['ok']) || !$tokenResult['ok']) {
			$error_msg = isset($tokenResult['error']) ? $tokenResult['error'] : '토큰 발급 실패';

			$sms_insert = [
				"sl_type" => "알림발송",
				"sl_phone" => $phone,
				"sl_content" => $msg,
				"sl_status" => "N",
				"sl_auth" => "",
				"sl_result" => "token_error: " . $error_msg,
				"reg_id" => "system"
			];
			$db->insert('st_sms_send_list', $sms_insert);

			return [
				"code" => "99",
				"text" => "토큰 발급 실패: " . $error_msg,
				"result" => "fail"
			];
		}

		$accessToken = $tokenResult['access_token'];
		$api_url = 'https://message.ppurio.com/v1/message';

		$ppurio_config = $this->getPpurioConfig();
		$account = isset($ppurio_config['account']) ? $ppurio_config['account'] : '';
		$fromNumber = isset($ppurio_config['from']) ? $ppurio_config['from'] : '0328330018';

		// 수신자 정보 구성
		$target = [
			'to' => preg_replace('/[^0-9]/', '', $phone) // 숫자만 추출
		];

		// 요청 본문 구성 (공식 API v1 기준)
		$payload = [
			'account' => $account,
			'messageType' => $messageType, // SMS/LMS/MMS
			'from' => $fromNumber,
			'subject' => $subject,
			'duplicateFlag' => 'N',
			'content' => $msg,
			'targetCount' => 1,
			'targets' => [$target],
			'refKey' => 'notify-' . date('YmdHis') . '-' . mt_rand(10000, 99999)
		];

		// cURL 요청
		$ch = curl_init();
		curl_setopt_array($ch, [
			CURLOPT_URL => $api_url,
			CURLOPT_POST => true,
			CURLOPT_HTTPHEADER => [
				'Authorization: Bearer ' . $accessToken,
				'Content-Type: application/json'
			],
			CURLOPT_POSTFIELDS => json_encode($payload),
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_TIMEOUT => 15,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_SSL_VERIFYHOST => 2,
		]);

		$response = curl_exec($ch);
		$httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$curl_error = curl_error($ch);
		curl_close($ch);

		// 응답 처리
		if ($response === false) {
			$sms_insert = [
				"sl_type" => "알림발송",
				"sl_phone" => $phone,
				"sl_content" => $msg,
				"sl_status" => "N",
				"sl_auth" => "",
				"sl_result" => "curl_error: " . $curl_error,
				"reg_id" => "system"
			];
			$db->insert('st_sms_send_list', $sms_insert);

			return [
				"code" => "99",
				"text" => "API 통신 오류: " . $curl_error,
				"result" => "fail"
			];
		}

		$is_success = ($httpStatus >= 200 && $httpStatus < 300);
		$arr_info = json_decode($response, true);

		// 발송 결과 로그
		$sms_insert = [
			"sl_type" => "알림발송",
			"sl_phone" => $phone,
			"sl_content" => $msg,
			"sl_status" => $is_success ? "Y" : "N",
			"sl_auth" => "",
			"sl_result" => "HTTP_" . $httpStatus,
			"reg_id" => "system"
		];
		$db->insert('st_sms_send_list', $sms_insert);

		if (!$is_success) {
			return [
				"code" => "99",
				"text" => "HTTP " . $httpStatus,
				"result" => "fail",
				"response" => $arr_info
			];
		}

		return [
			"code" => "00",
			"text" => "발송 성공",
			"result" => "ok",
			"response" => $arr_info
		];
	}

	//sms 발송처리
	function sendTalk($data)
	{
		//데이터 가져오기
		$setting = $this->getSettingEtc();

		//미발송처리면 발송하지 않는다.
		if ($setting["st_kakao_yn"] == "N") {
			return getReturn("10", "발송 설정  하지 않음");
		}

		//SMS발송 기본정보 설정
		$key = $setting["st_direct_key"];
		$username = $setting["st_direct_id"];
		$sendor = $setting["st_sms_sendor"];
		$kakao_plus_id = "";

		//데이터 가져오기
		$ss_code = $data["setting"]["code"];
		$db = DB('default', true);
		$sql = "select *
    			FROM st_sms_setting
    			where ss_code ='$ss_code'";

		$qry = $db->query($sql);
		$setting_sms = $qry->row_array();

		if ($setting_sms == null) {
			return null;
		}

		//발송 내용 처리
		$content = $this->getSmsData($setting_sms["ss_content"], $data["data"]);

		//발송 데이터 설정
		$receiver = array();
		$receiver_info = array("name" => "박현종", "mobile" => $data["setting"]["mobile"], "note1" => "", "note2" => "", "note3" => "", "note4" => "", "note5" => "");
		array_push($receiver, $receiver_info);

		$postvars = array(
			'sender' => $sendor,
			'username' => $username,
			'key' => urlencode($key),
			'title' => $setting_sms["ss_subject"],
			'message' => $content,
			'receiver' => $receiver
		);

		//URL
		$url = "https://directsend.co.kr/index.php/api_v2/sms_change_word";

		//헤더정보
		$headers = array(
			"cache-control: no-cache",
			"content-type: application/json; charset=utf-8"
		);

		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postvars));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
		curl_setopt($ch, CURLOPT_TIMEOUT, 20);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		$response = curl_exec($ch);

		//결과값 확인
		$arr_info = json_decode($response);

		//발송 리스트 입력
		$sms_insert = [
			"ss_type" => $setting_sms["ss_type"],
			"ss_code" => $setting_sms["ss_code"],
			"ss_subject" => $setting_sms["ss_subject"],
			"sl_phone" => $data["setting"]["mobile"],
			"sl_email" => "",
			"sl_content" => $content,
			"sl_status" => "Y",
			"sl_auth" => (isset($data["data"]["SMS_AUTH"]) ? $data["data"]["SMS_AUTH"] : ""),
			"sl_return" => "",
			"reg_id" => "system"
		];
		if (!$result = $db->insert('st_sms_send_list', $sms_insert)) {
		}

		return $arr_info;
	}

	//페이지 가져오기
	function getPageInfo($page, $total, $size)
	{
		$paging['last_page'] = ceil($total / $size);
		$paging['current_page'] = $page;
		$paging['suffix'] = '';
		$paging['url'] =  $this->removeParam("page", $page);
		return $this->getPagination($paging);
	}

	//페이지 처리
	function getPagination($configure = false)
	{
		if (is_array($configure) && ($configure['last_page'] >= $configure['current_page'])) {
			$digit = strpos($configure['url'], "?") == false ? "?" : "&";
			$configure['last_page'] = (int)$configure['last_page'];

			$html_return_string = '<div class="box-pagenation"><ul>';
			$page = (int)(($configure['current_page'] - 1) / 10) * 10;

			if (($page != 0) && ($configure['last_page'] > 10)) {
				if (($configure['last_page'] > 20) && ($configure['current_page'] > 20)) {
					$html_return_string .= '<li><a href="' . ($configure['url'] . $digit . 'page=1' . $configure['suffix']) . '">처음</a></li>';
				}
				$html_return_string .= '<li><a href="' . ($configure['url'] . $digit . 'page=' . ($page - 9) . $configure['suffix']) . '">&laquo;</a></li>';
			}

			$loop_page_count = (($configure['last_page'] - $page) >= 10) ? 10 : $configure['last_page'] - $page;

			for ($i = $page + 1; $i <= $page + $loop_page_count; $i++) {
				if ($i == $configure['current_page']) {
					$html_return_string .= '<li><a href="' . ($configure['url'] . $digit . 'page=' . $i . $configure['suffix']) . '" class="current">' . $i . '</a></li>';
				} else {
					$html_return_string .= '<li><a href="' . ($configure['url'] . $digit . 'page=' . $i . $configure['suffix']) . '">' . $i . '</a></li>';
				}
			}

			if (($configure['last_page'] > 10) && ($page + 10 < $configure['last_page'])) {
				$html_return_string .= '<li><a href="' . ($configure['url'] . $digit . 'page=' . ($page + 11) . $configure['suffix']) . '" class="nextpage">다음</a></li>';
				if (($configure['last_page'] - $page) > 20) {
					if (is_int($configure['last_page'] / 10)) {
						$html_return_string .= '<li><a href="' . ($configure['url'] . $digit . 'page=' . (((int)($configure['last_page'] / 10)) * 10) . $configure['suffix']) . '">&raquo;</a></li>';
					} else {
						$html_return_string .= '<li><a href="' . ($configure['url'] . $digit . 'page=' . (((int)($configure['last_page'] / 10)) * 10 + 1) . $configure['suffix']) . '">&raquo;</a></li>';
					}
				}
			}

			$html_return_string .= '</ul></div>';

			return $html_return_string;
		} else {
			return false;
		}
	}

	function getMailBody($mode, $info)
	{
		$http_host = $_SERVER['HTTP_HOST'];
		$current_url = "http://" . $http_host;

		if ($mode == "order") {
			$body = "
			<div style='border:none;max-width:800px;text-align:center;margin-top:30px;border:solid 1px #eee;padding:20px;'>
				<main role='main'>
					<div>
						<h2>주문완료 안내메일</h2>
					</div>
					<section style='width:100%;margin-top:30px;'>
						<table style='border:solid 1px #ddd;width:100%;border-collapse:collapse;' >
							<caption style='text-align:left;color:#333;height:30px;'>결제정보</caption>
							<tbody>
								<tr>
									<th style='background:#eee;height:40px;padding:0 10px;width:140px;border:solid 1px #ddd;'>주문번호</th>
									<td style='padding:0 10px;height:35px;border:solid 1px #ddd;text-align:left;'>" . $info["order"]["o_num"] . "</td>
								</tr>
								<tr>
									<th style='background:#eee;height:40px;padding:0 10px;width:140px;border:solid 1px #ddd;'>주문일시</th>
									<td style='padding:0 10px;height:35px;border:solid 1px #ddd;text-align:left;'>" . $info["order"]["reg_dt"] . "</td>
								</tr>
								<tr>
									<th style='background:#eee;height:40px;padding:0 10px;width:140px;border:solid 1px #ddd;'>결제수단</th>
									<td style='padding:0 10px;height:35px;border:solid 1px #ddd;text-align:left;'>" . $info["order"]["o_paymethod"] . "</td>
								</tr>

								<tr>
									<th style='background:#eee;height:40px;padding:0 10px;width:140px;border:solid 1px #ddd;'>총 결제금액</th>
									<td style='padding:0 10px;height:35px;border:solid 1px #ddd;text-align:left;'>" . number_format($info["order"]["o_total_price"]) . "원</td>
								</tr>
			";

			if ($info["order"]["o_paymethod"] == "VBANK") {
				$body .= "
									<tr>
										<th style='background:#eee;height:40px;padding:0 10px;width:140px;border:solid 1px #ddd;'>입금은행</th>
										<td style='padding:0 10px;height:35px;border:solid 1px #ddd;text-align:left;'>" . $info["order"]["o_bank_name"] . "</td>
									</tr>
									<tr>
										<th style='background:#eee;height:40px;padding:0 10px;width:140px;border:solid 1px #ddd;'>계좌정보</th>
										<td style='padding:0 10px;height:35px;border:solid 1px #ddd;text-align:left;'>" . $info["order"]["o_bank_num"] . "</td>
									</tr>
									<tr>
										<th style='background:#eee;height:40px;padding:0 10px;width:140px;border:solid 1px #ddd;'>입금기한</th>
										<td style='padding:0 10px;height:35px;border:solid 1px #ddd;text-align:left;'>" . $info["order"]["o_bank_res_dt"] . "</td>
									</tr>
				";
			}

			$body .= "
							</tbody>
						</table>
					</section>
			";

			$body .= "
					<section style='width:100%;margin-top:30px;'>
						<table style='border:solid 1px #ddd;width:100%;border-collapse:collapse;' >
							<caption style='text-align:left;color:#333;height:30px;'>주문상품</caption>
							<colgroup>
							</colgroup>
							<thead>
								<tr>
									<th style='background:#eee;height:40px;padding:0 10px;width:140px;border:solid 1px #ddd;width:100px;'>이미지</th>
									<th style='background:#eee;height:40px;padding:0 10px;width:140px;border:solid 1px #ddd;'>상품명</th>
									<th style='background:#eee;height:40px;padding:0 10px;width:140px;border:solid 1px #ddd;'>주문정보</th>
									<th style='background:#eee;height:40px;padding:0 10px;width:140px;border:solid 1px #ddd;'>결제금액</th>
								</tr>
							</thead>
							<tbody>
			";

			foreach ($info["order"]["seller"] as $seller) {
				foreach ($seller["goods"] as $prd) {
					$body .= "
										<tr>
											<td style='padding:0 10px;height:35px;border:solid 1px #ddd;padding:10px;'>
												<a href='$current_url/goods/detail/" . $prd["gd_idx"] . "' target='_blank'><img style='width:100px;' src='$current_url" . getGoodsListImg($prd) . "' alt='detail' /></a>
											</td>
											<td style='padding:0 10px;height:35px;border:solid 1px #ddd;'>
												" . $prd["gd_name"] . "
											</td>
											<td style='padding:0 10px;height:35px;border:solid 1px #ddd;text-align:center;'>
												" . $prd["op_price"] . "원 * " . $prd["op_cnt"] . "개
											</td>
											<td style='padding:0 10px;height:35px;border:solid 1px #ddd;text-align:center;'>
												" . ($prd["op_price"] * $prd["op_cnt"]) . "원
											</td>
										</tr>
					";
				}
			}
			$body .= "
							</tbody>
						</table>
					</section>
					<section style='width:100%;margin-top:30px;'>
						<table style='border:solid 1px #ddd;width:100%;border-collapse:collapse;' >
							<caption style='text-align:left;color:#333;height:30px;'>주문정보</caption>
							<tbody>
								<tr>
									<th style='background:#eee;height:40px;padding:0 10px;width:140px;border:solid 1px #ddd;'>이름</th>
									<td style='padding:0 10px;height:35px;border:solid 1px #ddd;text-align:left;'>" . $info["order"]["o_oname"] . "</td>
								</tr>
								<tr>
									<th style='background:#eee;height:40px;padding:0 10px;width:140px;border:solid 1px #ddd;'>연락처</th>
									<td style='padding:0 10px;height:35px;border:solid 1px #ddd;text-align:left;'>" . $info["order"]["o_ohp"] . "</td>
								</tr>
								<tr>
									<th style='background:#eee;height:40px;padding:0 10px;width:140px;border:solid 1px #ddd;'>주소</th>
									<td style='padding:0 10px;height:35px;border:solid 1px #ddd;text-align:left;'>" . $info["order"]["o_raddr_doro"] . " " . $info["order"]["o_raddr_dtl"] . "</td>
								</tr>
								<tr>
									<th style='background:#eee;height:40px;padding:0 10px;width:140px;border:solid 1px #ddd;'>배송문구</th>
									<td style='padding:0 10px;height:35px;border:solid 1px #ddd;text-align:left;'>" . $info["order"]["o_message"] . "</td>
								</tr>
							</tbody>
						</table>
						<div style='margin-top:30px;'>
							<a style='display:inline-block;padding:12px 30px;background:#eee;border:solid 1px #ccc;' target='_blank' href='$current_url/mypage'>주문확인</a>
						</div>
					</section>
				</main>
			</div>
			";

			return $body;
		}
	}

	/**
	 * 업로드 이미지를 지운다. 반응형 이미지는 sm/md/lg 변형까지 함께 지운다.
	 * (file_remove()는 URL 하나만 지워서 나머지 변형이 고아로 남는다)
	 */
	function remove_upload_image($url)
	{
		if ($url == "") {
			return;
		}

		$target_urls = [$url];
		if (preg_match('#/resize/(sm|md|lg)/#', $url) == 1) {
			$target_urls = [];
			$sizes = ["sm", "md", "lg"];
			foreach ($sizes as $size) {
				$target_urls[] = preg_replace('#/resize/(sm|md|lg)/#', '/resize/' . $size . '/', $url);
			}
		}

		foreach ($target_urls as $target_url) {
			$path = FCPATH . ltrim($target_url, "/");
			if (is_file($path)) {
				@unlink($path);
			}
		}
	}

}
