<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Layout {
    var $template_data = array();

    function set($name, $value)
    {
        $this->template_data[$name] = $value;
    }

	// 화면을 그릴 기기(web/mobile) 결정.
	// 화면 파일이 한쪽 기기용만 있는 페이지(공지사항·약관은 PC만, 일부 가입 단계는 모바일만)를
	// 반대쪽 기기로 열면 500 오류가 났다. 요청 기기용 파일이 없고 반대쪽에만 있으면 그쪽 화면·레이아웃으로 그린다.
	private function resolveViewDevice($view)
	{
		$device_type = getDeviceType();
		$other_type = ($device_type == "web") ? "mobile" : "web";
		$view_file = ltrim((string) $view, '/') . '.php';

		if (!is_file(VIEWPATH . $device_type . '/' . $view_file) && is_file(VIEWPATH . $other_type . '/' . $view_file)) {
			// 이후 getDeviceType() 호출(뷰·헬퍼)도 같은 기기로 답하도록 맞춘다
			$GLOBALS['nowjob_device_override'] = $other_type;
			return $other_type;
		}
		return $device_type;
	}

	//쇼핑몰
	function shop($view = '' , $view_data = array(), $return = FALSE)
    {
		// PHP 8: 빈 문자열 등 배열이 아닌 값이 넘어오면 배열 키 대입에서 Error가 나므로 배열로 바로잡는다
		if (!is_array($view_data)) { $view_data = array(); }
        $this->CI =& get_instance();
		$setting = getSettingInfo([]);
		$device_type = $this->resolveViewDevice($view);
		$user_info =  $this->CI->common->getSession("USER_INFO");
		$work_list = $this->CI->common->getSessionDataList("WORK_TYPE");
		$addr_list = $this->CI->common->getSessionDataList("ADDR_LIST",60*24);
		$tag_list = $this->CI->common->getSessionDataList("TAG_LIST",30);

		# 설정정보 설정
        $view_data["g_ios_publish"] = false;
		// 앱 OS 종류 (android / ios / 빈 값). 로그인 화면 등 뷰에서 사용
		$app_os_type = get_app_os_type();
		$view_data["os_type"] = $app_os_type;
		$view_data["g_setting"] = $setting;
		$view_data["g_addr_list"] = $addr_list;
		$view_data["g_tag_list"] = $tag_list;

		# 세션정보 설정
		if ($app_os_type !== '') {
			$this->CI->common->setSession("os_type", $app_os_type);
		}

		//경로 설정
		$site_path = "";
		if($device_type=="web"){
			//$site_path = "/" . "web";
			$site_path = "/" . "web";
		}else{
			$site_path = "/" . "mobile";
		}

		# 검색 정보 조회
		if($device_type=="web"){
			$view_data["g_wrok_list"]  = $work_list;
			$view_data["g_price_type_list"] = [
				["cd_val"=>"일급"],
				["cd_val"=>"주급"],
				["cd_val"=>"월급"],
			];
			$view_data["g_work_type_list"] = [
				["cd_val"=>"주간"],
				["cd_val"=>"야간"],
				["cd_val"=>"2교대"],
			];;
			$view_data["g_week_list"] = [
				["cd_val"=>"일"],
				["cd_val"=>"월"],
				["cd_val"=>"화"],
				["cd_val"=>"수"],
				["cd_val"=>"목"],
				["cd_val"=>"금"],
				["cd_val"=>"토"],
			];
		}

        # 알림 카운트: 종 모양 알림 제거(2026-11-23)로 항상 0 (옛 화면이 변수를 참조하므로 값만 남김)
        $view_data["g_alarm_cnt"] = 0;

		# 개인회원 이력서 등록 말풍선용: 현재 노출 중인 본인 이력서 ID 목록 (main_menu.php가 저장된 ID와 대조)
			# 목록 화면과 같은 조건(ru_status='Y', ru_auto_yn!='Y')을 써서, 삭제·비공개된 이력서는 목록에서 빠진다
			$view_data["my_resume_idx_list"] = [];
			if($this->CI->user->isLogin() && $this->CI->user->getUserType() === "MEM") {
				$resume_rows = $this->CI->db->query(
					"SELECT ru_idx FROM st_resume WHERE mm_idx = ? AND ru_status = 'Y' AND ru_auto_yn != 'Y'",
					[$this->CI->user->getUserIdx()]
				)->result_array();
				$view_data["my_resume_idx_list"] = array_map('intval', array_column($resume_rows, 'ru_idx'));
			}

			# 채용공고 등록 여부 확인 (COMP 사용자용 말풍선 표시)
		$view_data["show_recruit_bubble"] = false;
		if($this->CI->user->isLogin() && $this->CI->user->getUserType() === "COMP") {
			$this->CI->load->model('recruitmodel', 'recruit_model');
			$recruit_counts = $this->CI->recruit_model->getRecruitCountForTab($this->CI->user->getUserIdx());

			if (is_array($recruit_counts)) {
				if (empty($recruit_counts)) {
					// 결과행이 없음 = 채용공고가 없음
					$view_data["show_recruit_bubble"] = true;
				} else {
					// allcnt 값 확인 (NULL 또는 0이면 말풍선 표시)
					$allcnt = null;
					foreach ($recruit_counts[0] as $key => $value) {
						if (strtolower($key) === 'allcnt') {
							$allcnt = $value;
							break;
						}
					}

					if ($allcnt === null || $allcnt == 0) {
						$view_data["show_recruit_bubble"] = true;
					}
				}
			}
		}

		//assets 경로 정의
		defined('RES_PATH') || define('RES_PATH', "/resource/shop" . $site_path);
        $this->set('contents', $this->CI->load->view($site_path . "/" . $view, $view_data, TRUE));
        return $this->CI->load->view( $site_path . "/" .  "_layout/basic", $this->template_data, $return);
    }

	//쇼핑몰 팝업
	function shop_popup($view = '' , $view_data = array(), $return = FALSE)
    {
        $this->CI =& get_instance();
		$setting = getSettingInfo([]);
		$device_type = $this->resolveViewDevice($view);
		$user_info =  $this->CI->common->getSession("USER_INFO");
		$this->CI->common->sessionWrokCodeList();

		//경로 설정
		$site_path = "";
		if($device_type=="web"){
			$site_path = "/" . "web";
		}else{
			$site_path = "/" . "mobile";
		}

		//assets 경로 정의
		defined('RES_PATH') || define('RES_PATH', "/resource/shop" . $site_path);
        $this->set('contents', $this->CI->load->view($site_path . "/" . $view, $view_data, TRUE));
        return $this->CI->load->view( $site_path . "/" .  "_layout/popup", $this->template_data, $return);
    }

	//쇼핌올 빈값
	function shop_empty($view = '' , $view_data = array(), $return = FALSE)
    {
        $this->CI =& get_instance();
		$setting = getSettingInfo();
		$device_type = $this->resolveViewDevice($view);
		$user_info =  $this->CI->common->getSession("USER_INFO");
		$this->CI->common->sessionWrokCodeList();


		//경로 설정
		$site_path = "";
		if($device_type=="web"){
			$site_path = "/" . "web";
		}else{
			$site_path = "/" . "mobile";
		}

		//assets 경로 정의
		defined('RES_PATH') || define('RES_PATH', "/resource/shop" . $site_path);
        $this->set('contents', $this->CI->load->view($site_path . "/" . $view, $view_data, TRUE));
        return $this->CI->load->view( $site_path . "/" .  "_layout/popup", $this->template_data, $return);
    }

	//관리자
	function admin($view = '' , $view_data = array(), $return = FALSE)
    {
		// PHP 8: 빈 문자열 등 배열이 아닌 값이 넘어오면 배열 키 대입에서 Error가 나므로 배열로 바로잡는다
		if (!is_array($view_data)) { $view_data = array(); }
        $this->CI =& get_instance();
		$setting = getSettingInfo([]);	//@TODO:수정해야함.

		//변경해야함.
		$admin_info = $this->CI->common->getSession("ADMIN_INFO");

		if($admin_info==null){
			$this->CI->common->goLocation('/admin/home/login');
            exit;
		}

		$admin_menu_list = $this->CI->admin->getAdminMenuList($setting["st_admin_type"]);
		$admin_menu = $this->getActiveMenu($admin_menu_list);
		$fav_menu = $this->CI->admin->getFavMenuList();

		if(strpos($_SERVER['REQUEST_URI'],"/admin/member/grade_list")!==false
		){
			$view_data["show_caution1"] = true;
		}else{
			$view_data["show_caution1"] = false;
		}
		if(strpos($_SERVER['REQUEST_URI'],"/admin/goods/goods_edit")!==false
		){
			$view_data["show_caution2"] = true;
		}else{
			$view_data["show_caution2"] = false;
		}
		if(strpos($_SERVER['REQUEST_URI'],"/admin/goods/option_add_info")!==false
		){
			$view_data["show_caution3"] = true;
		}else{
			$view_data["show_caution3"] = false;
		}

		$view_data["g_setting"] = $setting;
		$view_data["g_setting_etc"] = $setting_etc;
		$view_data["is_home"] = $admin_menu["is_home"];
		$view_data["top_menu"] = $admin_menu["top_menu"];
		$view_data["left_menu"] = $admin_menu["left_menu"];
		$view_data["short_menu_title"] = $admin_menu["short_menu_title"];
		$view_data["short_menu"] = $admin_menu["short_menu"];
		$view_data["admin_info"] = $admin_info;
		$view_data["fav_menu"] = $fav_menu;

    $this->CI->load->model('boardmodel','board_model');
    $result1 = $this->CI->board_model->getBoardNewCnt("community");
    $result2 = $this->CI->board_model->getBoardNewCnt("report");

    $view_data["community_cnt"] = $result1;
    $view_data["report_cnt"] = $result2;

        $this->set('contents', $this->CI->load->view($view, $view_data, TRUE));
        return $this->CI->load->view('admin/_layout/basic', $this->template_data, $return);
    }

	//관리자 빈값
	function admin_empty($view = '' , $view_data = array(), $return = FALSE)
    {
		// PHP 8: 빈 문자열 등 배열이 아닌 값이 넘어오면 배열 키 대입에서 Error가 나므로 배열로 바로잡는다
		if (!is_array($view_data)) { $view_data = array(); }
        $this->CI =& get_instance();
		$setting = getSettingInfo([]);
		$view_data["g_setting"] = $setting;
        $this->set('contents', $this->CI->load->view($view, $view_data, TRUE));
        return $this->CI->load->view('admin/_layout/empty', $this->template_data, $return);
    }

	//관리자 팝업
	function admin_popup($view = '' , $view_data = array(), $return = FALSE)
    {
		// PHP 8: 빈 문자열 등 배열이 아닌 값이 넘어오면 배열 키 대입에서 Error가 나므로 배열로 바로잡는다
		if (!is_array($view_data)) { $view_data = array(); }
        $this->CI =& get_instance();

		//변경해야함.
		$admin_info = $this->CI->common->getSession("ADMIN_INFO");
		$setting = getSettingInfo([]);
		$view_data["g_setting"] = $setting;
		$view_data["admin_info"] = $admin_info;
		$this->set('contents', $this->CI->load->view($view, $view_data, TRUE));
        return $this->CI->load->view('admin/_layout/popup', $this->template_data, $return);
    }

	//홈페이지
	function home($view = '' , $view_data = array(), $return = FALSE)
    {
        $this->CI =& get_instance();
        $this->set('contents', $this->CI->load->view($view, $view_data, TRUE));
        return $this->CI->load->view('_layout/basic', $this->template_data, $return);
    }

	function getQuickType(){
		$type = "";
		$url = strtolower($_SERVER['REQUEST_URI']);
		if(false!==strpos($url,"/board/list")){
			$type = "board";
		}else if(false!==strpos($url,"/board/board_view")){
			$type = "board_view";
		}
		return $type;
	}

	function getBankList($info){
		$bank_list = [];
		$st_bank_list = $info["st_bank_list"];

		if($st_bank_list==""){
			return $bank_list;
		}

		$arr_bank_temp = explode("#",$st_bank_list);
		foreach($arr_bank_temp as $key=> $bank){
			$arr_bank = explode(":",$bank);
			$idx = ($key + 1);
			$bank_list[] = [
				"bank"  =>$arr_bank[0],
				"acc_name"   =>$arr_bank[1],
				"acc_num"  =>$arr_bank[2],
			];
		}

		return $bank_list;
	}

	//관리자 메뉴 리스트
	function getActiveMenu($admin_list){
		$top_menu = array();
		$left_menu = array();
		$menu_list = "";
		$short_menu_title = "";
		$short_menu = [];
		$currentUrl = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

		$current_menu_idx = -1;
		foreach($admin_list as $num_idx => $row){
			$active = "";

			//1뎁스 메뉴 처리
			$top = [
				'name'=>$row["name"],
				'action'=>$row["action"],
			];

			//2뎁스 메뉴 처리
			if(isset($row["children"])){
				$arr_sub = array();
				foreach($row["children"] as $p_menu){

					$p_menu["active"] = "";
					if(strtolower($p_menu["action"]) == strtolower($currentUrl))
					{
						$short_menu[] = $p_menu;
						$current_menu_idx = $num_idx;
						$active = "on";
						$p_menu["active"] = $active;
						$short_menu_title = $p_menu["name"];
					}

					$arr_menu = [];
					foreach($p_menu["children"] as $menu){
						$menu["active"] = "";

						if(strtolower($menu["action"]) == strtolower($currentUrl))
						{
							$short_menu[] = $menu;
							$current_menu_idx = $num_idx;
							$active = "on";
							$p_menu["active"] = $active;
							$menu["active"] = $active;
							$short_menu_title = $menu["name"];
						}

						//관련 메뉴 찾아서 처리
						if(isset($menu["pages"])){
							foreach($menu["pages"] as $rel){
								if(strtolower($rel["action"]) == strtolower($currentUrl))
								{
									$short_menu[] = $rel;
									$current_menu_idx = $num_idx;
									$active = "on";
									$p_menu["active"] = $active;
									$menu["active"] = $active;
									$short_menu_title = $rel["name"];
								}
							}
						}
						$arr_menu[] = $menu;
					}

					$p_menu["children"] = $arr_menu;
					$arr_sub[] = $p_menu;
				}
				$row["left_list"] = $arr_sub;
			}

			if($active == "on"){
				array_unshift($short_menu,$top);
			}
			$top["active"] = $active;
			$row["active"] = $active;

			$left_menu[] = $row["left_list"];
			$top_menu[] = $top;
		}

		if($current_menu_idx==-1){
			return [
				"is_home"=> true,
				"top_menu"=>$top_menu,
				"left_menu" => [],
				"short_menu_title"=>$short_menu_title,
				"short_menu"=>$short_menu,
			];
		}else{

			return [
				"is_home" => false,
				"top_menu" => $top_menu,
				"left_menu" => $left_menu[$current_menu_idx],
				"short_menu_title"=>$short_menu_title,
				"short_menu"=>$short_menu,
			];
		}
	}

	function getMenuList(){
		$result ="";
		$db = DB('default', true);
		$sql = "SELECT   menu_name
						,menu_id
						,menu_url
						,is_parent
						,parent_id
						,icon
						,(SELECT count(*) FROM st_admin_menu BB where BB.parent_id = AA.menu_id) as child_cnt
		        FROM st_admin_menu AA
		        WHERE is_use = 'Y'
		        ORDER BY sort ASC;";

		$query = $db->query($sql);
        return $query->result_array();
	}

	function getCartCount(){
		$cart_qty = $this->CI->common->getCartCount();
		return $cart_qty;
	}
}
