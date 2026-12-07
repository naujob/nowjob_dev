<?php
    class Setting extends My_Controller{
		function __construct() {
	        parent::__construct();
			$this->load->model('membermodel','member_model');
			$this->load->model('settingmodel','setting_model');
			$this->load->model('boardmodel','board_model');
			$this->load->model('sitemodel','site_model');
			$this->load->model('recruitmodel','recruit_model');
	    }

		# 설정메인
		function index(){
			// 옛 설정 화면 대신 회원정보 관리로 (비로그인은 로그인 후 돌아옴)
			if($this->user->isLogin()==false){
				set_login_return_url($_SERVER['REQUEST_URI']);
				redirect("/member/login");
			}
			redirect($this->user->getUserType()=="COMP" ? "/compage/mypage" : "/mypage/mypage");
		}

		# 비밀번호 변경
		function change_pwd(){
			$data = [];
			$this->layout->shop('/setting/change_pwd',$data);
		}

		# 회원탈퇴1
		function fire_step1(){
			$data = [];
			$mm_idx = $this->user->getUserIdx();
			$data["wd_type"] = $this->user->getUserType();

			// 탈퇴하면 사라지는 것 개수
			if($data["wd_type"]=="COMP"){
				$mem_info = $this->member_model->getMember(["mm_idx"=>$mm_idx]);
				$recruit_count = $this->recruit_model->getRecruitCountForTab($mm_idx);
				$data["wd_point"] = (int)($mem_info["mm_point"] ?? 0);
				$data["wd_coupon_cnt"] = (int)$this->site_model->getCouponListCount($mm_idx, "", "N");
				$data["wd_ad_cnt"] = count($this->site_model->getPromotionList(["mm_idx"=>$mm_idx, "pm_status"=>"Y"]) ?: []);
				$data["wd_recruit_cnt"] = (int)($recruit_count[0]["allcnt"] ?? 0);
			}else if($data["wd_type"]=="MEM"){
				$data["wd_resume_cnt"] = (int)$this->member_model->getResumeCount(["mm_idx"=>$mm_idx,"ru_status"=>"Y","ru_auto_yn !="=>"Y"]);
				$data["wd_apply_cnt"] = (int)$this->db->where("mm_idx",$mm_idx)->count_all_results("st_member_request");
				$data["wd_fav_cnt"] = (int)$this->db->where(["mm_idx"=>$mm_idx,"bk_type"=>"RECRUIT"])->count_all_results("st_bookmark");
			}
			$this->layout->shop('/setting/fire_step1',$data);
		}

		# 회원탈퇴2
		function fire_step2(){
			$data = [];
			$this->layout->shop('/setting/fire_step2',$data);
		}

		# 알림
		function alarm(){
			$data = [];

            # 회원정보 조회
            $mm_id = $this->user->getUserId();
            $data["mem_info"] = $this->member_model->getMember(["mm_id"=>$mm_id]);

            $data["alarm_all_checked"] = "";
            if($data["mem_info"]["alarm_chat"]=="Y" || $data["mem_info"]["alarm_resume"]=="Y" || $data["mem_info"]["alarm_fav"]=="Y" || $data["mem_info"]["alarm_adv"]=="Y"){
                $data["alarm_all_checked"] = "checked";
            }

            $data["alarm_yoil_list"] = ["일","월","화","수","목","금","토"];
            $data["alarm_deny_yoil_array"] = explode(",",$data["mem_info"]["alarm_deny_yoil"]);

			$this->layout->shop('/setting/alarm',$data);
		}

		# 공지사항
		function notice(){
			$page = input_get("page",1);
			$data = [];

			$params = [
		        "pagesize" => 20,
		        "page" => $page,
		        "search_type" => $search_type,
		        "search_value" => $search_value,
		        "bd_aws_yn" => $bd_aws_yn,
		        "tb_id" => $tb_id
		    ];

			$result = $this->board_model->getBoardList($params);

			//리턴 설정
			$data = [
				"start" => ($result["count"] - (($page - 1) * $params["pagesize"])),
				"setting" => $setting,
				"result_list" => $result["list"],
				"result_count" => $result["count"],
				"pagenation" => $result["pagenation"],
			];

			$this->layout->shop('/setting/notice',$data);
		}

		# 공지사항 상세
		function notice_view($bd_idx){
			$data = [];


			if($bd_idx==null){
				$this->common->goBack("잘못된 접근입니다.");
			}

			$data["info"] = $this->board_model->getBoard($bd_idx);
			$data["prev"] = $this->board_model->getBoardNextPrev($bd_idx,"notice","prev");
			$data["next"] = $this->board_model->getBoardNextPrev($bd_idx,"notice","next");
			$this->board_model->updateBoard(["bd_hit"=>$data["info"]["bd_hit"] + 1],["bd_idx"=>$bd_idx]);

			$this->layout->shop('/setting/notice_view',$data);
		}

		# 커뮤니티
		function community(){
			$data = [];
			$this->layout->shop('/setting/community',$data);
		}

		# 커뮤니티 상세
		function community_view($bd_idx){
            $data = [];

			if($bd_idx==null){
				$this->common->goBack("잘못된 접근입니다.");
			}

			$data["info"] = $this->board_model->getBoard($bd_idx);
			$data["fav_cnt"] = $this->board_model->getBoardCmtFavCnt($bd_idx);
			$data["cmt_list"] = $this->board_model->getBoardCommentList($bd_idx);
			$this->board_model->updateBoard(["bd_hit"=>$data["info"]["bd_hit"] + 1],["bd_idx"=>$bd_idx]);

			$this->layout->shop('/setting/community_view',$data);
		}

		# 커뮤니티 등록
		function community_write($bd_idx = 0){
			$data = [];

			$mm_id = $this->user->getUserId();
			$data["info"] = $this->board_model->getBoard($bd_idx);

			if($data["info"]!=null && $mm_id!=$data["info"]["mm_id"]){
				go_back("잘못된 접근입니다.");
			}
			$this->layout->shop('/setting/community_write',$data);
		}

		# 이벤트
		function event(){
			$data = [];
			$date_status = input_get("date_status","ing");

			// 진행중·종료 탭 개수
			$cnt_params = [
				"pagesize" => 1, "page" => 1, "search_type" => "", "search_value" => "", "bd_aws_yn" => "",
				"bd_show_type" => ($this->user->isLogin() ? $this->user->getUserType() : "MEM"), "tb_id" => "event", "mm_id" => "", "date_status" => "ing"
			];
			$data["ing_count"] = $this->board_model->getBoardList($cnt_params)["count"];
			$cnt_params["date_status"] = "end";
			$data["end_count"] = $this->board_model->getBoardList($cnt_params)["count"];

			$data["date_status"] = $date_status;
			$this->layout->shop('/setting/event',$data);
		}

		# 이벤트 상세
		function event_view($bd_idx){
			$data = [];
			$date_status = input_get("date_status","ing");

			if($bd_idx==null){
				$this->common->goBack("잘못된 접근입니다.");
			}

			$data["date_status"] = $date_status;
			$data["info"] = $this->board_model->getBoard($bd_idx);
			$data["fav_cnt"] = $this->board_model->getBoardCmtFavCnt($bd_idx);
			$data["cmt_list"] = $this->board_model->getBoardCommentList($bd_idx);
			$this->board_model->updateBoard(["bd_hit"=>$data["info"]["bd_hit"] + 1],["bd_idx"=>$bd_idx]);
			$this->layout->shop('/setting/event_view',$data);
		}

		# FAQ
		function faq(){
			$data = [];

			// 고객센터 FAQ: 전체를 한 번에 받아 칩·검색은 화면에서
			$bd_cate = input_get("bd_cate","전체");

			$params = [
		        "pagesize" => 500,
		        "page" => 1,
		        "search_type" => "",
		        "search_value" => "",
		        "bd_aws_yn" => "",
		        "bd_cate" => ($bd_cate=="전체" ? "" : $bd_cate),
		        "bd_show_type" => ($this->user->isLogin() ? $this->user->getUserType() : ""),
		        "date_status" => "",
		        "tb_id" => "faq"
		    ];

            $setting = $this->board_model->getTable(0,"faq");
		$result = $this->board_model->getBoardList($params);
		// 모바일 중국어 페이지: FAQ 제목·본문을 자동번역문으로 (분류 표시명은 view 에서 t()로 번역, 링크·검색 조건은 원문 유지)
		$result["list"] = translate_rows($result["list"], array('bd_subject' => 'T', 'bd_content' => 'H'));

			//리턴 설정
			$data = [
                "category_list"=> explode(";",$setting["tb_category"]),
				"bd_cate"=>$bd_cate,
				"faq_all"=>true,
				"setting" => $setting,
				"result_list" => $result["list"],
				"result_count" => $result["count"],
			];

			$this->layout->shop('/setting/faq',$data);
		}

		# 문의하기
		function report(){
			$data = [];
			// 1:1 문의는 로그인 회원만
			if($this->user->isLogin()==false){
				set_login_return_url($_SERVER['REQUEST_URI']);
				redirect("/member/login");
			}
			$this->layout->shop('/setting/report',$data);
		}

		# 문의하기 상세
		function report_view($bd_idx = 0){
			$data = [];
			// 1:1 문의는 로그인 회원만
			if($this->user->isLogin()==false){
				set_login_return_url($_SERVER['REQUEST_URI']);
				redirect("/member/login");
			}
			$date_status = input_get("date_status","ing");

			if($bd_idx==null){
				$this->common->goBack("잘못된 접근입니다.");
			}

			$data["info"] = $this->board_model->getBoard($bd_idx);
			// 본인 문의만
			if(empty($data["info"]) || ($data["info"]["tb_id"] ?? "") != "report" || ($data["info"]["mm_id"] ?? "") != $this->user->getUserId()){
				$this->common->goBack("잘못된 접근입니다.");
			}
			$this->board_model->updateBoard(["bd_hit"=>$data["info"]["bd_hit"] + 1],["bd_idx"=>$bd_idx]);
			$this->layout->shop('/setting/report_view',$data);
		}

		# 문의하기 등록
		function report_write($bd_idx = 0){
			$data = [];
			// 1:1 문의는 로그인 회원만
			if($this->user->isLogin()==false){
				set_login_return_url($_SERVER['REQUEST_URI']);
				redirect("/member/login");
			}

			$data["info"] = $this->board_model->getBoard($bd_idx);
			// 수정은 본인 문의·답변 전만
			if(!empty($data["info"]) && (($data["info"]["mm_id"] ?? "") != $this->user->getUserId() || ($data["info"]["bd_aws_yn"] ?? "") == "Y")){
				$this->common->goBack("잘못된 접근입니다.");
			}
			// 세금계산서 칸 미리 채우기 (기업회원)
			if($this->user->getUserType()=="COMP"){
				$mem = $this->member_model->getMember(["mm_idx"=>$this->user->getUserIdx()]) ?: [];
				$data["tax_info"] = [
					"bizTitle" => $mem["mm_comp_name"] ?? "", "bizCode" => $mem["mm_comp_num"] ?? "", "bizName" => "",
					"bizPhone" => $mem["mm_phone"] ?? "", "bizEmail" => $mem["mm_email"] ?? "", "bizAddr" => $mem["mm_addr"] ?? "",
				];
			}
			$this->layout->shop('/setting/report_write',$data);
		}

		# 나의신고내역
		function my_report(){
			$data = [];
			$this->layout->shop('/setting/my_report',$data);
		}

		# 나의신고내역 상세
		function my_report_view($br_idx){
			$data = [];
			if($br_idx==null){
				$this->common->goBack("잘못된 접근입니다.");
			}

			$data["info"] = $this->board_model->getBoardReport($br_idx);
			$this->layout->shop('/setting/my_report_view',$data);
		}

		# 개인정보 취급방침
		function site_introduce(){
			$data = [];
			$this->layout->shop('/setting/site_introduce',$data);
		}

		# 개인정보 취급방침
		function site_policy(){
			$data = [];
			$info = $this->setting_model->getSettingInfo(["st_group"=>"이용약관","st_key"=>"policy_m"]);
			$data["info"] = $info;
			$this->layout->shop('/setting/site_policy',$data);
		}

		# 개인정보 취급방침 기업
		function site_policy2(){
			$data = [];
			$info = $this->setting_model->getSettingInfo(["st_group"=>"이용약관","st_key"=>"policy2_m"]);
			$data["info"] = $info;
			$this->layout->shop('/setting/site_policy2',$data);
		}

		# 서비스이용약관
		function site_privacy(){
			$data = [];
			$info = $this->setting_model->getSettingInfo(["st_group"=>"이용약관","st_key"=>"privacy_m"]);
			$data["info"] = $info;
			$this->layout->shop('/setting/site_privacy',$data);
		}

		# 제3자 개인정보 수집동의
		function site_terms2(){
			$data = [];
			$info = $this->setting_model->getSettingInfo(["st_group"=>"이용약관","st_key"=>"privacy3_m"]);
			$data["info"] = $info;
			$this->layout->shop('/setting/site_terms2',$data);
		}

		# 위치정보이용약관
		function site_terms3(){
			$data = [];
			$info = $this->setting_model->getSettingInfo(["st_group"=>"이용약관","st_key"=>"location_m"]);
			$data["info"] = $info;
			$this->layout->shop('/setting/site_terms3',$data);
		}

		# 중고거래 이용약관
		function site_terms4(){
			$data = [];
			$info = $this->setting_model->getSettingInfo(["st_group"=>"이용약관","st_key"=>"trade_goods_m"]);

			$data["info"] = $info;
			$this->layout->shop('/setting/site_terms4',$data);
		}

		# 광고 수신동의
		function site_terms5(){
			// 광고성 정보 수신 동의는 개인정보 수집 및 이용 동의 문서로 합침
			redirect("/setting/site_terms2");
		}

        # 중고거래 이용약관
        function site_terms6(){
            $data = [];
            $info = $this->setting_model->getSettingInfo(["st_group"=>"이용약관","st_key"=>"trade_term_m"]);

            $data["info"] = $info;
            $this->layout->shop('/setting/site_terms6',$data);
        }

        # 맞춤형 서비스/광고 개인정보 수집 및 이용 동의
        function site_terms5_new(){
            $data = [];
            $mm_id = $this->user->getUserId();
            $mem_info = $this->member_model->getMember(["mm_id"=>$mm_id]);

            $info = $this->setting_model->getSettingInfo(["st_group"=>"이용약관","st_key"=>"adv_m"]);

            $data["info"] = $info;
            $data["mem_info"] = $mem_info;
            $this->layout->shop('/setting/site_terms5_new',$data);
        }
    }
?>
