<?php
  class Mypage extends CI_Controller{
    # 전역변수 선언
    public $mm_idx;
    public $mm_id;
    public $mm_type;

    # 생성자
    function __construct() {
      parent::__construct();

      $this->load->model('membermodel','member_model');
      $this->load->model('sitemodel','site_model');
      $this->load->model('settingmodel','setting_model');
      $this->load->model('ordermodel','order_model');
      $this->load->model('boardmodel','board_model');
      $this->load->model('recruitmodel','recruit_model');

      # 로그인확인후 이동처리
      if($this->user->isLogin()==false){
        // 로그인 후 원래 페이지로 돌아오도록 목적지 저장 (GET 요청만)
        if (isset($_SERVER['REQUEST_URI'])) {
          set_login_return_url($_SERVER['REQUEST_URI']);
        }
        // redirect(302): 보호 페이지를 히스토리에 남기지 않고 로그인 화면으로 바로 보낸다 (go_location의 refresh 방식은 원래 페이지가 기록에 남음)
        redirect("/member/login");
      }

      $this->mm_id = $this->user->getUserId();
      $this->mm_idx = $this->user->getUserIdx();
      $this->mm_type = $this->user->getUserType();

      # 로그인확인후 이동처리
      if($this->mm_type!="MEM"){
        go_location("/recruit/job_list", "개인회원 전용 서비스입니다.");
      }

      # 자동 쿠폰 발급 처리
      if($this->mm_idx!=""){
        $this->site_model->getAutoRegistCoupon($this->mm_idx);
      }
    }

		# 분기 처리 회원,사업자
		function index(){
			$data = [];

      $gbn = $this->input->get('gbn');

			$data["mem_info"] = $this->member_model->getMemberInfo($this->mm_idx);
			$data["hit_cnt"] = $data["mem_info"]["hit_cnt"];
			$data["req_cnt"] = $data["mem_info"]["req_cnt"];
			$data["fav_cnt"] = $data["mem_info"]["fav_cnt"];
      $data["enc_data"] = $this->member_model->getNiceEncData();
      $data["gbn"] = $gbn;

			# 자동 쿠폰 발급 처리
			$this->site_model->getAutoRegistCoupon($this->mm_idx);

      # 웹접속인경우 경로 이동처리
      if(device_type()=="W"){
          //go_location("/mypage/point_charge_step1");
          go_location("/mypage/mypage");
      }

			// 메뉴 배지 숫자
			$data["resume_cnt"] = (int)$this->member_model->getResumeCount(["mm_idx" => $this->mm_idx, "ru_status" => "Y", "ru_auto_yn !=" => "Y"]);
			$data["coupon_cnt"] = (int)$this->site_model->getCouponListCount($this->mm_idx, "", "N");

			$this->layout->shop('/mypage/index',$data);
		}
    
    # 마이페이지
		function mypage($reqgbn = null){
      $data = [];

			$data["info"] = $this->member_model->getMember(["mm_idx"=>$this->mm_idx]);
      $data["enc_data"] = $this->member_model->getNiceEncData();
      $data["reqgbn"] = $reqgbn;

      // 약관동의 정보
      $adv_info = $this->setting_model->getSettingInfo(["st_group"=>"이용약관","st_key"=>"adv_pc"]);
      $data["info"]["adv_pc"] = isset($adv_info["adv_pc"]) ? $adv_info["adv_pc"] : "약관 내용이 등록되지 않았습니다.";

      // 대표 이력서 (대표 우선, 없으면 최신)
      $ru_idx = $this->member_model->getChatResumeIdx($this->mm_idx);
      $data["rep_resume"] = $ru_idx ? $this->member_model->getResume(["ru_idx" => $ru_idx]) : null;

			$this->layout->shop('/mypage/mypage',$data);
		}
    
    # 마이페이지(검토용)
		function index_new(){
			$data = [];

      $gbn = $this->input->get('gbn');

			$data["mem_info"] = $this->member_model->getMemberInfo($this->mm_idx);
			$data["hit_cnt"] = $data["mem_info"]["hit_cnt"];
			$data["req_cnt"] = $data["mem_info"]["req_cnt"];
			$data["fav_cnt"] = $data["mem_info"]["fav_cnt"];
      $data["enc_data"] = $this->member_model->getNiceEncData();
      $data["gbn"] = $gbn;

			# 자동 쿠폰 발급 처리
			$this->site_model->getAutoRegistCoupon($this->mm_idx);

      # 웹접속인경우 경로 이동처리
      if(device_type()=="W"){
          //go_location("/mypage/point_charge_step1");
          go_location("/mypage/mypage_new");
      }

			$this->layout->shop('/mypage/index_new',$data);
		}    
    
    # 마이페이지(검토용)
		function mypage_new($reqgbn = null){
      $data = [];

			$data["info"] = $this->member_model->getMember(["mm_idx"=>$this->mm_idx]);
      $data["enc_data"] = $this->member_model->getNiceEncData();
      $data["reqgbn"] = $reqgbn;
			$this->layout->shop('/mypage/mypage_new',$data);
		}

		# 포인트 충전 스텝1
		function point_charge_step1(){
			$data = [];

			$data["mem_info"] = $this->member_model->getMember(["mm_idx"=>$this->mm_idx]);
			$data["point_list"] = $this->setting_model->getCodeList(["cd_grp"=>"구매포인트","use_yn"=>"Y"]);

			#가입 당일 구입시 30% 할인추가.
			$mem_info = $this->member_model->getMember(["mm_idx"=>$this->mm_idx]);
			$reg_dt = substr($mem_info["reg_dt"],0,10);

			if($reg_dt==Date('Y-m-d')){
				foreach($data["point_list"] as $key=>$row){
					$data["point_list"][$key]["cd_val"] = $data["point_list"][$key]["cd_val"] - round($data["point_list"][$key]["cd_val"]*0.3);
				}
			}

			// 이벤트 대상 상품 코드 (기간 밖이면 빈 배열이라 뱃지가 안 나옴)
			$data["event_codes"] = $this->order_model->getChargeEventCodes();
			$this->layout->shop('/mypage/point_charge_step1',$data);
		}

		# 포인트 충전 스텝2
		function point_charge_step2($reqidx = 0){
			$data = [];

			# 데이터 검증및 뒤로가기 처리
			//$is_check = $this->site_model->checkSiteLog("POINT_ORDER","스텝1");
			//if($is_check==false){
			//	$this->common->scriptReplace("/mypage/point_charge_step1","정상적인 결제 진행이 아닙니다. 포인트 결제를 다시 진행해주세요.");
			//}

			# 자동 쿠폰 발급 처리
			$this->site_model->getAutoRegistCoupon($this->mm_idx);

			$info = $this->site_model->getStepTempData("POINT_ORDER","스텝1");
			$data["point_key"] = $info["point_key"] ?? "";
			$data["point_price"] = $info["point_price"] ?? "";

      if($reqidx != "" && $reqidx != "0" ){

        $query_point  = "select * from st_coupon_list ";
        $query_point .= "where cl_idx = '".(int)$reqidx."' ";

        $result_point = $this->db->query($query_point);
        $count_point = $result_point->row_array();
        $cnt_point = 0;
        if ($count_point != null) {
        	// % 쿠폰은 할인 금액 대신 최소 충전 금액 기준으로 상품을 고름
        	$cnt_point = ($count_point["cl_dan"] ?? "won") == "won" ? (int)$count_point["cl_price"] : (int)$count_point["cl_limit_price"];
        }

          if($cnt_point < 2000){
            $data["point_key"] = "P001";
            $data["point_price"] = "1000";
          }else if($cnt_point < 5000){
            $data["point_key"] = "P002";
            $data["point_price"] = "2000";
          }else if($cnt_point < 10000){
            $data["point_key"] = "P003";
            $data["point_price"] = "5000";
          }else if($cnt_point < 50000){
            $data["point_key"] = "P004";
            $data["point_price"] = "10000";
          }else if($cnt_point < 100000){
            $data["point_key"] = "P005";
            $data["point_price"] = "50000";
          }else{
            $data["point_key"] = "P006";
            $data["point_price"] = "100000";
          }
      }

			# 사용가능 쿠폰조회
			$params = [
		        "pagesize" => 100,
		        "page" => 1,
		       	"cp_idx" => "",
		        "search_type" => "",
		        "search_value" => "",
		        "mm_idx" => $this->mm_idx,
		        "cl_use_yn" => "N",
		        "cl_limit_price" => $data["point_price"],
		    ];
			$result = $this->site_model->getCouponListList($params);

			$data["coupon_list"] = $result["list"];
			$data["coupon_count"] = $this->site_model->getCouponListCount($this->mm_idx,"","N");
			$data["valid_count"] = $this->site_model->getCouponListCount($this->mm_idx,$data["point_price"],"N");
			$data["pg_info"] = $this->order_model->getPgInfo();
      $data["reqidx"] = "".$reqidx;


			// 주문 상품 충전 포인트·충전 후 포인트 표시용
			$data["point_info"] = $this->setting_model->getCodeInfo(["cd_grp" => "구매포인트", "cd_key" => $data["point_key"] ?? ""]);
			$data["mem_info"] = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
			$this->layout->shop('/mypage/point_charge_step2',$data);
		}

		# 포인트 충전 스텝3
		function point_charge_step3($o_num){
			$data = [];

			$this->common->removeSession("ORDER_PROC");

			if($o_num==null){
				go_location("/mypage/point_charge_step1","정상적인 결제 진행아 아닙니다. 포인트 결제를 다시 진행해주세요.");
			}

			$order_info = $this->order_model->getOrderMaster($o_num);

			if($order_info==null || (int)($order_info["mm_idx"] ?? 0) !== (int)$this->mm_idx){
				go_location("/mypage/point_charge_step1","정상적인 결제 진행아 아닙니다. 포인트 결제를 다시 진행해주세요.");
			}

			$data["order_info"] = $order_info;

			$point_info = $this->setting_model->getCodeInfo(["cd_grp"=>"구매포인트","cd_key"=>$order_info["o_goods_code"]]);
			$data["point_info"] = $point_info;

			$data["mem_info"] = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
			$this->layout->shop('/mypage/point_charge_step3',$data);
		}

		# 포인트 충전 리스트
		function point_charge_list(){
			$data = [];
			$data["mem_info"] = $this->member_model->getMember(["mm_idx"=>$this->mm_idx]);
			$data["order_list"] = $this->order_model->getChargePointList($this->mm_idx);
			// 주문별 이벤트 포인트 합계 (환불 시 결제분과 함께 회수되는 금액 표시용)
			$data["event_map"] = $this->order_model->getChargeEventPointMap($this->mm_idx);
			$this->layout->shop('/mypage/point_charge_list',$data);
		}

		# 포인트 사용 리스트
		function point_use_list(){
			$data = [];
			$data["use_list"] = $this->order_model->getUsePointList($this->mm_idx);
			$this->layout->shop('/mypage/point_use_list',$data);
		}

		# 광고 구매
		function point_promotion_buy(){
			$data = [];

			$data["mem_info"] = $this->member_model->getMember(["mm_idx"=>$this->mm_idx]);
			$data["point1"] = $this->setting_model->getCodeInfo(["cd_key"=>"M001"]);
			$data["point2"] = $this->setting_model->getCodeInfo(["cd_key"=>"M002"]);
      $data["point3"] = $this->setting_model->getCodeInfo(["cd_key"=>"M003"]);
			$data["addr_list"]  = $this->member_model->getAddressList(["ad_type"=>"MEMBER","mm_idx"=>$this->mm_idx,"ad_key"=>$this->mm_idx]);
			$data["promotion_list"] = $this->setting_model->getCodeList(["cd_grp"=>"광고구매"]);
      // 웹 중국어 페이지: 이력서 제목을 자동번역문으로 (선택 목록 표시용)
      $data["resume_list"] = translate_rows($this->member_model->getResumeList(["mm_idx"=>$this->mm_idx,"ru_status"=>"Y","ru_show_yn"=>"Y"]), array('ru_name' => 'T'));
			$this->layout->shop('/mypage/point_promotion_buy',$data);
		}

		# 광고 구매 진행.
		function point_promotion_payment($type){
			$data = [];
			$sdate = "";
			$edate = "";
			if($type==null){
				go_location("/mypage/point_promotion_buy","잘못된 접근입니다.");
			}

			$promotion_info = $this->setting_model->getCodeInfo(["cd_grp"=>"광고구매","cd_key"=>$type]);
			if($promotion_info==null){
				go_location("/mypage/point_promotion_buy","잘못된 접근입니다.");
			}

			$data["type"] = $type;
			$data["addr_list"]  = $this->member_model->getAddressList(["ad_type"=>"MEMBER","mm_idx"=>$this->mm_idx,"ad_key"=>$this->mm_idx]);
			$data["mem_info"] = $this->member_model->getMember(["mm_idx"=>$this->mm_idx]);
			$data["promotion_info"] = $promotion_info;

      // 중국어 화면: 이력서 제목을 자동번역문으로 (광고 대상 이력서 표시용, 광고 구매 화면 point_promotion_buy 와 같은 방식)
      // 번역은 st_translation 의 원문 해시로 찾으며, 아직 번역이 없으면 원문 그대로 나온다. ru_idx 등 다른 값은 바뀌지 않는다
      $data["resume_list"] = translate_rows($this->member_model->getResumeList(["mm_idx"=>$this->mm_idx,"ru_status"=>"Y","ru_show_yn"=>"Y"]), array('ru_name' => 'T'));

			$this->layout->shop('/mypage/point_promotion_payment',$data);
		}

		# 광고 관리
		function point_promotion_list(){
			$data = [];
			$data["promotion_list"] = $this->site_model->getPromotionList(["mm_idx"=>$this->mm_idx,"pm_status"=>"Y"]);
			$this->layout->shop('/mypage/point_promotion_list',$data);
		}

		# 이력서 리스트
		function resume_list(){
			$data = [];

			// 중국어 페이지: 이력서 이름(ru_name)을 번역문으로 (한국어 페이지면 원문 그대로, 처음 보는 이름은 바로 번역)
				$data["resume_list"] = translate_rows_now($this->member_model->getResumeList(["mm_idx"=>$this->mm_idx,"ru_status"=>"Y","ru_auto_yn !="=>"Y"]), array('ru_name' => 'T'));
			// 이력서별 희망지역
			$data["resume_addr"] = [];
			foreach ($data["resume_list"] as $rs_row) {
				$data["resume_addr"][$rs_row["ru_idx"]] = $this->member_model->getAddressList(["ad_type"=>"RESUME","ad_key"=>$rs_row["ru_idx"]]);
			}
			$this->layout->shop('/mypage/resume_list',$data);
		}

		# 이력서 리스트(검토용)
		function resume_list_new(){
			$data = [];

			$data["resume_list"] = $this->member_model->getResumeList(["mm_idx"=>$this->mm_idx,"ru_status"=>"Y"]);
			$this->layout->shop('/mypage/resume_list_new',$data);
		}
    
		# 이력서 상세(검토용)
		function resume_view_new($ru_idx = 0){
			$data = [];
			$info = $this->member_model->getResumeDetail($ru_idx,$this->mm_idx);

			if($info==null){
				go_location("/mypage/resume_list","이력서 정보를 조회 하지 못하였습니다.");
			}

			$data["info"] = $info;
			$data["addr"] = $this->member_model->getAddressList(["ad_type"=>"RESUME","ad_key"=>$ru_idx]);
			$data["mem_info"] = $this->member_model->getMemberInfo($this->mm_idx);
			$data["career_list"] = $this->member_model->getResumeCareerList(["ru_idx"=>$info["ru_idx"]]);
			$data["certi_list"] = $this->member_model->getResumeCertiList(["ru_idx"=>$info["ru_idx"]]);
			$this->layout->shop('/mypage/resume_view_new',$data);
		}

		# 이력서 상세
		function resume_view($ru_idx = 0){
			$data = [];
			$info = $this->member_model->getResumeDetail($ru_idx,$this->mm_idx);

			if($info==null){
				go_location("/mypage/resume_list","이력서 정보를 조회 하지 못하였습니다.");
			}

			$data["info"] = $info;
			$data["addr"] = $this->member_model->getAddressList(["ad_type"=>"RESUME","ad_key"=>$ru_idx]);
			$data["mem_info"] = $this->member_model->getMemberInfo($this->mm_idx);
			$data["career_list"] = $this->member_model->getResumeCareerList(["ru_idx"=>$info["ru_idx"]]);
			$data["certi_list"] = $this->member_model->getResumeCertiList(["ru_idx"=>$info["ru_idx"]]);
			// 웹 중국어 페이지: 이력서 제목(ru_name)·자기소개(ru_desc)를 자동번역문으로 (한국어 페이지면 원문 그대로)
			$data["info"] = translate_row($data["info"], array("ru_name" => "T", "ru_desc" => "T"));
			$this->layout->shop('/mypage/resume_view',$data);
		}

    # 웹용 이력서 등록(검토용)
		function resume_write_new($ru_idx = 0){
			$data = [];
			$proc_mode = "";

			# 이력서 갯수 확인후 처리
			$count = $this->member_model->getResumeCount(["mm_idx"=>$this->mm_idx,"ru_status"=>"Y","ru_auto_yn !="=>"Y"]);

			if($ru_idx == 0 && $count >=2){
        //이력서 최대 2개 제한
				go_location("/mypage/resume_list","이력서는 최대 2개 까지만 등록가능합니다.");
			}

			# 데이터 조회
			$info = [
				"ru_idx"=>$ru_idx,
				"ru_name"=>"",
				"ru_work"=>"",
				"ru_addr"=>"",
				"ru_price_type"=>"",
				"ru_work_type"=>"",
			];
			$resume_info = $this->member_model->getResume(["ru_idx"=>$ru_idx]);

			if($ru_idx !=0 && $resume_info==null){
				go_location("/mypage/resume_list","이력서가 존재하지 않습니다.");
			}

			# 데이터 리스트
			$data["info"]  = $resume_info;
			$data["career_list"] = $this->member_model->getResumeCareerList(["ru_idx"=>$info["ru_idx"]]);
			$data["certi_list"] = $this->member_model->getResumeCertiList(["ru_idx"=>$info["ru_idx"]]);     
      $data["addr_list"] = $this->member_model->getAddressList(["ad_type"=>"RESUME","mm_idx"=>$this->mm_idx,"ad_key"=>$ru_idx]);
			$data["ru_wrok_list"]  = $this->site_model->getCodeList(["cd_grp"=>"희망업무"]);
			$data["ru_price_type_list"]  = $this->site_model->getCodeList(["cd_grp"=>"희망급여"]);
			$data["ru_work_type_list"]  = $this->site_model->getCodeList(["cd_grp"=>"근무형태"]);
			$data["ru_week_list"]  = $this->site_model->getCodeList(["cd_grp"=>"근무요일"]);
      $data["ru_edu_list"]  = $this->site_model->getCodeList(["cd_grp"=>"최종학력"]);
      $data["ru_wrok_list"]  = $this->site_model->getCodeList(["cd_grp"=>"희망업무"]);
			$data["ru_my_type_list"]  = $this->site_model->getCodeList(["cd_grp"=>"나의강점"]);
      $data["mem_info"] = $this->member_model->getMemberInfo($this->mm_idx);

			$this->layout->shop('/mypage/resume_write_new',$data);
		}
    
    # 웹용 이력서 등록
		function resume_write($ru_idx = 0){
			$data = [];
			$proc_mode = "";

			$from = $this->input->get('from');  // URL 파라미터로 미리보기 구분

			# 신규등록 시 이전 draft 정리 (미리보기에서 "수정하기"로 돌아온 경우는 draft 유지)
			if($ru_idx == 0 && $from != 'preview'){
				$this->site_model->deleteSiteLog([
					"mm_idx" => $this->mm_idx,
					"sl_type" => "RESUME"
				]);
			}

			# 이력서 갯수 확인후 처리
			$count = $this->member_model->getResumeCount(["mm_idx"=>$this->mm_idx,"ru_status"=>"Y","ru_auto_yn !="=>"Y"]);

			if($ru_idx == 0 && $count >=2){
        //이력서 최대 2개 제한
				go_location("/mypage/resume_list","이력서는 최대 2개 까지만 등록가능합니다.");
			}

			# 데이터 조회
			$info = [
				"ru_idx"=>$ru_idx,
				"ru_name"=>"",
				"ru_work"=>"",
				"ru_addr"=>"",
				"ru_price_type"=>"",
				"ru_work_type"=>"",
			];
			$resume_info = $this->member_model->getResume(["ru_idx"=>$ru_idx]);

			if($ru_idx !=0 && $resume_info==null){
				go_location("/mypage/resume_list","이력서가 존재하지 않습니다.");
			}

			// site_log 우선 로드 (신규 작성 중이거나 미리보기 후 "수정하기"로 돌아온 경우)
			$list = $this->site_model->getSiteLogList(["mm_idx" => $this->mm_idx, "session_id" => session_id(), "sl_type" => "RESUME"]);
			$step1 = $this->site_model->getStepData($list, "스텝1");

			if (is_array($step1) && !empty($step1) && isset($step1["ru_name"])) {
				$step2 = $this->site_model->getStepData($list, "스텝2");
				$step3 = $this->site_model->getStepData($list, "스텝3");
				$step4 = $this->site_model->getStepData($list, "스텝4");

				$info = [
					"ru_idx" => $ru_idx,
					"ru_name" => isset($step1["ru_name"]) ? $step1["ru_name"] : "",
					"ru_work" => isset($step1["ru_work"]) && is_array($step1["ru_work"]) ? arr_implode(",", $step1["ru_work"]) : (isset($step1["ru_work"]) ? $step1["ru_work"] : ""),
					"ru_addr" => isset($step1["ru_addr"]) ? $step1["ru_addr"] : "",
					"ru_price_type" => isset($step1["ru_price_type"]) && is_array($step1["ru_price_type"]) ? arr_implode(",", $step1["ru_price_type"]) : (isset($step1["ru_price_type"]) ? $step1["ru_price_type"] : ""),
					"ru_work_type" => isset($step1["ru_work_type"]) && is_array($step1["ru_work_type"]) ? arr_implode(",", $step1["ru_work_type"]) : (isset($step1["ru_work_type"]) ? $step1["ru_work_type"] : ""),
					"ru_month_price" => isset($step1["ru_month_price"]) ? $step1["ru_month_price"] : "",
					"ru_nationality" => isset($step1["ru_nationality"]) ? $step1["ru_nationality"] : "",
					"ru_edu" => isset($step2["ru_edu"]) ? $step2["ru_edu"] : (isset($step4["ru_edu"]) ? $step4["ru_edu"] : ""),
					"ru_work_dt" => isset($step2["ru_work_dt"]) ? $step2["ru_work_dt"] : (isset($step4["ru_work_dt"]) ? $step4["ru_work_dt"] : ""),
					"ru_week_yn" => isset($step2["ru_week_yn"]) ? $step2["ru_week_yn"] : (isset($step4["ru_week_yn"]) ? $step4["ru_week_yn"] : "N"),
					"ru_week" => isset($step2["ru_week"]) ? (is_array($step2["ru_week"]) ? arr_implode(",", $step2["ru_week"]) : $step2["ru_week"]) : (isset($step4["ru_week"]) ? (is_array($step4["ru_week"]) ? arr_implode(",", $step4["ru_week"]) : $step4["ru_week"]) : ""),
					"ru_my_type" => isset($step3["ru_my_type"]) ? (is_array($step3["ru_my_type"]) ? arr_implode(",", $step3["ru_my_type"]) : $step3["ru_my_type"]) : "",
					"ru_desc" => isset($step4["ru_desc"]) ? $step4["ru_desc"] : "",
					"ru_img1" => isset($step4["ru_img1"]) ? $step4["ru_img1"] : "",
					"ru_img2" => isset($step4["ru_img2"]) ? $step4["ru_img2"] : "",
					"ru_img3" => isset($step4["ru_img3"]) ? $step4["ru_img3"] : "",
					"ru_img4" => isset($step4["ru_img4"]) ? $step4["ru_img4"] : "",
					"ru_img5" => isset($step4["ru_img5"]) ? $step4["ru_img5"] : "",
				];

				// 경력 파싱
				$career_list = [];
				$arr_career = isset($step3["arr_career"]) && $step3["arr_career"] != "" ? $step3["arr_career"] : (isset($step4["arr_career"]) ? $step4["arr_career"] : "");
				if ($arr_career != "") {
					foreach (explode("&&&", $arr_career) as $row) {
						$d = explode("|||", $row);
						if (count($d) >= 2) $career_list[] = ["rc_name" => $d[0], "rc_date" => $d[1]];
					}
				}

				// 자격증 파싱
				$certi_list = [];
				if (isset($step4["arr_certi"]) && $step4["arr_certi"] != "") {
					foreach (explode("&&&", $step4["arr_certi"]) as $row) {
						$d = explode("|||", $row);
						if (count($d) >= 2) $certi_list[] = ["rc_name" => $d[0], "rc_dt" => $d[1]];
					}
				}

				// 주소 배열 구성
				$ad_addr_raw = isset($step1["ad_addr"]) ? $step1["ad_addr"] : "";
				$ad_addr_arr = is_array($ad_addr_raw) ? $ad_addr_raw : ($ad_addr_raw != "" ? [$ad_addr_raw] : []);
				$ad_zipcode_raw = isset($step1["ad_zipcode"]) ? $step1["ad_zipcode"] : "";
				$ad_zipcode_arr = is_array($ad_zipcode_raw) ? $ad_zipcode_raw : ($ad_zipcode_raw != "" ? [$ad_zipcode_raw] : []);
				$ad_jibun_raw = isset($step1["ad_jibun"]) ? $step1["ad_jibun"] : "";
				$ad_jibun_arr = is_array($ad_jibun_raw) ? $ad_jibun_raw : ($ad_jibun_raw != "" ? [$ad_jibun_raw] : []);
				$ad_doro_raw = isset($step1["ad_doro"]) ? $step1["ad_doro"] : "";
				$ad_doro_arr = is_array($ad_doro_raw) ? $ad_doro_raw : ($ad_doro_raw != "" ? [$ad_doro_raw] : []);
				$ad_gps_x_raw = isset($step1["ad_gps_x"]) ? $step1["ad_gps_x"] : "";
				$ad_gps_x_arr = is_array($ad_gps_x_raw) ? $ad_gps_x_raw : ($ad_gps_x_raw != "" ? [$ad_gps_x_raw] : []);
				$ad_gps_y_raw = isset($step1["ad_gps_y"]) ? $step1["ad_gps_y"] : "";
				$ad_gps_y_arr = is_array($ad_gps_y_raw) ? $ad_gps_y_raw : ($ad_gps_y_raw != "" ? [$ad_gps_y_raw] : []);

				$addr_list = [];
				foreach ($ad_addr_arr as $idx => $addrVal) {
					if ($addrVal == "") continue;
					$addr_list[] = [
						"ad_zipcode" => isset($ad_zipcode_arr[$idx]) ? $ad_zipcode_arr[$idx] : "",
						"ad_jibun" => isset($ad_jibun_arr[$idx]) ? $ad_jibun_arr[$idx] : "",
						"ad_doro" => isset($ad_doro_arr[$idx]) ? $ad_doro_arr[$idx] : "",
						"ad_addr" => $addrVal,
						"ad_gps_x" => isset($ad_gps_x_arr[$idx]) ? $ad_gps_x_arr[$idx] : "",
						"ad_gps_y" => isset($ad_gps_y_arr[$idx]) ? $ad_gps_y_arr[$idx] : "",
					];
				}
			} else {
				$info = $resume_info;
				$career_list = $this->member_model->getResumeCareerList(["ru_idx" => $ru_idx]);
				$certi_list = $this->member_model->getResumeCertiList(["ru_idx" => $ru_idx]);
				$addr_list = $this->member_model->getAddressList(["ad_type" => "RESUME", "mm_idx" => $this->mm_idx, "ad_key" => $ru_idx]);
			}

			# 데이터 리스트
			$data["info"]  = $info;
			$data["career_list"] = $career_list;
			$data["certi_list"] = $certi_list;
      		$data["addr_list"] = $addr_list;
			$data["ru_wrok_list"]  = $this->site_model->getCodeList(["cd_grp"=>"희망업무"]);
			$data["ru_price_type_list"]  = $this->site_model->getCodeList(["cd_grp"=>"희망급여"]);
			$data["ru_work_type_list"]  = $this->site_model->getCodeList(["cd_grp"=>"근무형태"]);
			$data["ru_week_list"]  = $this->site_model->getCodeList(["cd_grp"=>"근무요일"]);
      		$data["ru_edu_list"]  = $this->site_model->getCodeList(["cd_grp"=>"최종학력"]);
      		$data["ru_wrok_list"]  = $this->site_model->getCodeList(["cd_grp"=>"희망업무"]);
			$data["ru_my_type_list"]  = $this->site_model->getCodeList(["cd_grp"=>"나의강점"]);
      		$data["mem_info"] = $this->member_model->getMemberInfo($this->mm_idx);

			$this->layout->shop('/mypage/resume_write',$data);
		}

		# 이력서 등록1
		function resume_write1($ru_idx = 0){
			$data = [];
			$proc_mode = "";

			$from = $this->input->get('from');  // URL 파라미터로 미리보기 구분

			# 신규등록 시 이전 draft 정리
			if($ru_idx == 0){
				$this->site_model->deleteSiteLog([
					"mm_idx" => $this->mm_idx,
					"sl_type" => "RESUME"
				]);
			}

			# 이력서 갯수 확인후 처리
			$count = $this->member_model->getResumeCount(["mm_idx"=>$this->mm_idx,"ru_status"=>"Y","ru_auto_yn !="=>"Y"]);

			if($ru_idx == 0 && $count >=5){
				go_location("/mypage/resume_list","이력서는 최대 5개 까지만 등록가능합니다.");
			}

			# 데이터 조회
			// 회원의 국적 정보 불러오기
			$mem_info = $this->member_model->getMember(["mm_idx"=>$this->mm_idx]);
			$info = [
				"ru_idx"=>$ru_idx,
				"ru_name"=>"",
				"ru_work"=>"",
				"ru_addr"=>"",
				"ru_price_type"=>"",
				"ru_work_type"=>"",
				"ru_desc"=>"",
				"ru_my_type"=>"",
				"ru_week_yn"=>"N",
				"ru_week"=>"",
				"arr_career"=>"",
				"arr_certi"=>"",
				"ru_nationality"=>isset($mem_info["mm_nation"]) ? $mem_info["mm_nation"] : "내국인", // 회원의 국적 정보 불러오기
			];
			$resume_info = $this->member_model->getResume(["ru_idx"=>$ru_idx]);

			if($ru_idx !=0 && $resume_info==null){
				go_location("/mypage/resume_list","이력서가 존재하지 않습니다.");
			}

			// draft 조회 (조건에 따라 사용 여부 결정)
			$list = $this->site_model->getSiteLogList(["mm_idx" => $this->mm_idx, "session_id" => session_id(), "sl_type" => "RESUME"]);
			$step1 = $this->site_model->getStepData($list, "스텝1");
			$step4 = $this->site_model->getStepData($list, "스텝4");

			// draft 사용 판단:
			// 1. from=preview 인 경우: draft 유지 (미리보기에서 돌아온 경우)
			// 2. ru_idx != 0 && from != preview: draft 무시, DB 로드 (다시 진입한 경우)
			// 3. ru_idx == 0: draft 유지 (신규 작성 중)
			if($from != 'preview' && $ru_idx != 0){
				$step1 = null;  // draft 무시
				$step4 = null;
			}

			if(isset($step1) && is_array($step1) && !empty($step1) && isset($step1["ru_name"])){
				// site_log에 스텝1이 있으면 → 신규 작성 중 또는 미리보기 후 돌아온 경우
				$info["ru_name"] = isset($step1["ru_name"]) ? $step1["ru_name"] : "";
				$info["ru_work"] = isset($step1["ru_work"]) ? (is_array($step1["ru_work"]) ? $step1["ru_work"] : explode(",", $step1["ru_work"])) : [];
				$info["ru_addr"] = isset($step1["ru_addr"]) ? $step1["ru_addr"] : "";
				$info["ru_price_type"] = isset($step1["ru_price_type"]) ? (is_array($step1["ru_price_type"]) ? $step1["ru_price_type"] : explode(",", $step1["ru_price_type"])) : [];
				$info["ru_work_type"] = isset($step1["ru_work_type"]) ? (is_array($step1["ru_work_type"]) ? $step1["ru_work_type"] : explode(",", $step1["ru_work_type"])) : [];
				if(isset($step1["ru_nationality"]) && $step1["ru_nationality"] != ""){
					$info["ru_nationality"] = $step1["ru_nationality"];
				}

				$info["ru_desc"] = isset($step4["ru_desc"]) ? $step4["ru_desc"] : "";
				$info["ru_my_type"] = isset($step4["ru_my_type"]) ? (is_array($step4["ru_my_type"]) ? $step4["ru_my_type"] : explode(",", $step4["ru_my_type"])) : [];
				$info["ru_week_yn"] = isset($step4["ru_week_yn"]) ? $step4["ru_week_yn"] : "N";
				$info["ru_week"] = isset($step4["ru_week"]) ? $step4["ru_week"] : "";
				$info["arr_career"] = isset($step4["arr_career"]) ? $step4["arr_career"] : "";
				$info["arr_certi"] = isset($step4["arr_certi"]) ? $step4["arr_certi"] : "";

				// site_log의 주소 배열 처리
				$data["addr_list"] = [];
				$ad_addr_arr = isset($step1["ad_addr"]) && is_array($step1["ad_addr"]) ? $step1["ad_addr"] : [];
				foreach($ad_addr_arr as $idx => $addrVal){
					if($addrVal == "") continue;
					$data["addr_list"][] = [
						"ad_zipcode"=>isset($step1["ad_zipcode"][$idx]) ? $step1["ad_zipcode"][$idx] : "",
						"ad_jibun"=>isset($step1["ad_jibun"][$idx]) ? $step1["ad_jibun"][$idx] : "",
						"ad_doro"=>isset($step1["ad_doro"][$idx]) ? $step1["ad_doro"][$idx] : "",
						"ad_detail"=>isset($step1["ad_detail"][$idx]) ? $step1["ad_detail"][$idx] : "",
						"ad_addr"=>$addrVal,
						"ad_gps_x"=>isset($step1["ad_gps_x"][$idx]) ? $step1["ad_gps_x"][$idx] : "",
						"ad_gps_y"=>isset($step1["ad_gps_y"][$idx]) ? $step1["ad_gps_y"][$idx] : "",
					];
				}
			}else if($ru_idx !=0 && $resume_info!=null){
				// site_log는 없고, ru_idx != 0이고, DB에 데이터 있으면 → 기존 이력서 수정 (DB 우선 로드)
				$info["ru_name"] = $resume_info["ru_name"];
				$info["ru_work"] = array_map('trim', explode(",",$resume_info["ru_work"]));
				$info["ru_addr"] = $resume_info["ru_addr"];
				$info["ru_price_type"] = array_map('trim', explode(",",$resume_info["ru_price_type"]));
				$info["ru_work_type"] = array_map('trim', explode(",",$resume_info["ru_work_type"]));
				$info["ru_desc"] = $resume_info["ru_desc"];
				$info["ru_my_type"] = isset($resume_info["ru_my_type"]) ? array_map('trim', explode(",", $resume_info["ru_my_type"])) : [];
				$info["ru_week_yn"] = isset($resume_info["ru_week_yn"]) ? $resume_info["ru_week_yn"] : "N";
				$info["ru_week"] = isset($resume_info["ru_week"]) ? $resume_info["ru_week"] : "";

				$data["addr_list"] = $this->member_model->getAddressList(["ad_type"=>"RESUME","mm_idx"=>$this->mm_idx,"ad_key"=>$ru_idx]);

				$arr_career = "";
				$career_list = $this->member_model->getResumeCareerList(["ru_idx"=>$ru_idx]);
				if($career_list!=null){
					foreach($career_list as $row){
						$company = isset($row["rc_name"]) ? trim($row["rc_name"]) : "";
						$period = isset($row["rc_date"]) ? trim($row["rc_date"]) : "";

						if($company != "" || $period != ""){
							if($arr_career==""){
								$arr_career = $company . "|||" . $period;
							}else{
								$arr_career .= "&&&" . $company . "|||" . $period;
							}
						}
					}
					$info["arr_career"] = $arr_career;
				}

				$arr_certi = "";
				$certi_list = $this->member_model->getResumeCertiList(["ru_idx"=>$ru_idx]);
				if($certi_list!=null){
					foreach($certi_list as $row){
						$license = isset($row["rc_name"]) ? trim($row["rc_name"]) : "";
						$regdate = isset($row["rc_dt"]) ? trim($row["rc_dt"]) : "";

						if($license != "" || $regdate != ""){
							if($arr_certi==""){
								$arr_certi = $license . "|||" . $regdate;
							}else{
								$arr_certi .= "&&&" . $license . "|||" . $regdate;
							}
						}
					}
					$info["arr_certi"] = $arr_certi;
				}
			}else{
				// 그 외: 회원 기본정보만 로드
				$add_info = $this->member_model->getMemberInfo($this->mm_idx);
				if($add_info!=null){
					$info["ru_name"] = "";
					$info["ru_work"] = explode(",",$add_info["ma_work"]);
					$info["ru_addr"] = "";
					$info["ru_price_type"] = explode(",",$add_info["ma_price_type"]);
					$info["ru_work_type"] = explode(",",$add_info["ma_work_type"]);
					$data["addr_list"]  = $this->member_model->getAddressList(["ad_type"=>"MEMBER","mm_idx"=>$this->mm_idx,"ad_key"=>$this->mm_idx]);
				}else{
					$data["addr_list"] = [];
				}
			}

			# 데이터 리스트
			$data["info"]  = $info;

			$data["ru_wrok_list"]  = $this->site_model->getCodeList(["cd_grp"=>"희망업무"]);
			$data["ru_price_type_list"]  = $this->site_model->getCodeList(["cd_grp"=>"희망급여"]);
			$data["ru_work_type_list"]  = $this->site_model->getCodeList(["cd_grp"=>"근무형태"]);
			$data["ru_week_list"]  = $this->site_model->getCodeList(["cd_grp"=>"근무요일"]);
			$data["ru_my_type_list"]  = $this->site_model->getCodeList(["cd_grp"=>"나의강점"]);

			$this->layout->shop('/mypage/resume_write1',$data);
		}

		# 이력서 등록2
		function resume_write2($ru_idx = 0){
			$data = [];

			# 데이터 검증및 뒤로가기 처리
			$is_check = $this->site_model->checkSiteLog("RESUME","스텝1");
			if($is_check==false){
				//go_location("/mypage/resume_list","데이터 가 유효하지 않습니다. 이력서 등록을 다시 진행해주세요.");
				$this->common->scriptReplace("/mypage/index");
			}

			# 데이터 조회
			$info = [
				"ru_idx"=>$ru_idx,
				"ru_week"=>"ru_name",
				"ru_week_yn"=>"",
				"ru_work_dt"=>"",
				"ru_edu"=>"",
			];
			$resume_info = $this->member_model->getResume(["ru_idx"=>$ru_idx]);

			if($ru_idx !=0 && $resume_info==null){
				go_location("/mypage/resume_list","이력서가 존재하지 않습니다.");
			}

			if($resume_info!=null){
				$info["ru_week"] = explode(",",$resume_info["ru_week"]);
				$info["ru_week_yn"] = $resume_info["ru_week_yn"];
				$info["ru_work_dt"] = $resume_info["ru_work_dt"];
				$info["ru_edu"] = $resume_info["ru_edu"];
			}else{
				$temp_info  = $this->site_model->getStepTempDataMember($this->mm_idx,"RESUME","스텝2");
				if($temp_info!=null){
					$info["ru_week"] = $temp_info["ru_week"];
					$info["ru_week_yn"] = $temp_info["ru_week_yn"];
					$info["ru_work_dt"] = $temp_info["ru_work_dt"];
					$info["ru_edu"] = $temp_info["ru_edu"];
				}else{
					$add_info = $this->member_model->getMemberInfo($this->mm_idx);
					if($add_info!=null){
						$info["ru_week"] = explode(",",$add_info["ma_week"]);
						$info["ru_week_yn"] = $add_info["ma_week_yn"];
						$info["ru_work_dt"] = $add_info["ma_work_dt"];
						$info["ru_edu"] = $add_info["ma_edu"];
					}
				}
			}

			# 데이터 리스트
			$data["info"] = $info;
			$data["ru_edu_list"]  = $this->site_model->getCodeList(["cd_grp"=>"최종학력"]);
			$data["ru_week_list"]  = $this->site_model->getCodeList(["cd_grp"=>"근무요일"]);

			$this->layout->shop('/mypage/resume_write2',$data);
		}

		# 이력서 등록3
		function resume_write3($ru_idx = 0){
			$data = [];

			# 데이터 검증및 뒤로가기 처리
			$is_check = $this->site_model->checkSiteLog("RESUME","스텝2");
			if($is_check==false){
				//go_location("/mypage/resume_list","데이터 가 유효하지 않습니다. 이력서 등록을 다시 진행해주세요.");
				$this->common->scriptReplace("/mypage/index");
			}

			# 데이터 조회
			$info = [
				"ru_idx"=>$ru_idx,
				"arr_career"=>"",
				"ru_my_type"=>"",
			];
			$resume_info = $this->member_model->getResume(["ru_idx"=>$ru_idx]);

			if($ru_idx !=0 && $resume_info==null){
				go_location("/mypage/resume_list","이력서가 존재하지 않습니다.");
			}

			if($resume_info!=null){
				$arr_career = "";
				$career_list = $this->member_model->getResumeCareerList(["ru_idx"=>$ru_idx]);

				foreach($career_list as $row){
					if($arr_career==""){
						$arr_career = $row["rc_name"] . "|||" . $row["rc_date"];
					}else{
						$arr_career .= "&&&" . $row["rc_name"] . "|||" . $row["rc_date"];
					}
				}

				$info["arr_career"] = $arr_career;
				$info["ru_my_type"] = explode(",",$resume_info["ru_my_type"]);
			}else{
				$temp_info  = $this->site_model->getStepTempDataMember($this->mm_idx,"RESUME","스텝3");
				if($temp_info!=null){
					$info["arr_career"] = $temp_info["arr_career"];
					$info["ru_my_type"] = $temp_info["ru_my_type"];
				}else{
					$add_info = $this->member_model->getMemberInfo($this->mm_idx);
					if($add_info!=null){
						$arr_career = "";
						$career_list = $this->member_model->getMemberCareerList(["mm_idx"=>$this->mm_idx]);

						$info["arr_career"] = "";
						if($career_list!=null){
							foreach($career_list as $row){
								if($arr_career==""){
									$arr_career = $row["mc_name"] . "|||" . $row["mc_date"];
								}else{
									$arr_career .= "&&&" . $row["mc_name"] . "|||" . $row["mc_date"];
								}
							}
							$info["arr_career"] = $arr_career;
						}
						$info["ru_my_type"] = $add_info["ma_my_type"];
					}
				}
			}

			# 데이터 리스트
			$data["info"] = $info;
			$data["ru_wrok_list"]  = $this->site_model->getCodeList(["cd_grp"=>"희망업무"]);
			$data["ru_my_type_list"]  = $this->site_model->getCodeList(["cd_grp"=>"나의강점"]);

			$this->layout->shop('/mypage/resume_write3',$data);
		}

		# 이력서 등록4
		function resume_write4($ru_idx = 0){
			$target = ($ru_idx && $ru_idx != 0) ? "/mypage/resume_write1/" . $ru_idx : "/mypage/resume_write1";
			$this->common->scriptReplace($target);
		}

		# 북마크 공고(검토용)
		function bookmark_recruit1_new(){
      $data = [];

			$params = [
        "pagesize" => 200,
        "page" => 1,
        "mm_idx"=>$this->mm_idx,
		  ];
      
			$result = $this->recruit_model->getBookMarkRecruitList($params);

			$data["resume"] = $this->member_model->getResume(["mm_idx"=>$this->mm_idx,"ru_show_yn"=>"Y"]);
      $data["list"] = $result["list"];
			$data["count"] = $result["count"];
      
			$this->layout->shop('/mypage/bookmark_recruit1_new',$data);
		}
    
		# 제안받은 공고(검토용)
		function bookmark_recruit2_new(){
      $data = [];

			$params = [
        "pagesize" => 200,
        "page" => 1,
        "mm_idx"=>$this->mm_idx,
		  ];
      
			$result = $this->recruit_model->getBookMarkRequestRecruitList($params);

			$data["resume"] = $this->member_model->getResume(["mm_idx"=>$this->mm_idx,"ru_show_yn"=>"Y"]);
      $data["list"] = $result["list"];
			$data["count"] = $result["count"];
      
			$this->layout->shop('/mypage/bookmark_recruit2_new',$data);
		}

		# 지원한 공고(검토용)
		function recruit_list_new(){
      $data = [];

			$params = [
        "pagesize" => 200,
        "page" => 1,
        "mm_idx"=>$this->mm_idx,
      ];
			$result = $this->recruit_model->getMemRequestRecruitList($params);

			$data["resume"] = $this->member_model->getResume(["mm_idx"=>$this->mm_idx,"ru_show_yn"=>"Y"]);
      $data["list"] = $result["list"];
			$data["count"] = $result["count"];
			$this->layout->shop('/mypage/recruit_list_new',$data);
		}

		# 북마크 공고
		function bookmark_recruit1(){
      $data = [];

			$params = [
        "pagesize" => 200,
        "page" => 1,
        "mm_idx"=>$this->mm_idx,
		  ];

			$result = $this->recruit_model->getBookMarkRecruitList($params);

			// 웹 중국어 페이지: 공고명을 자동번역문으로
			$temp_list = translate_rows($result["list"], array('rc_name' => 'T'));
			foreach ($temp_list as $key => $row) {
				$temp_list[$key]["rc_age_nm"] = formatAgeRange($row["rc_sage"], $row["rc_eage"]);
			}
			$result["list"] = $temp_list;

			$data["resume"] = $this->member_model->getResume(["mm_idx"=>$this->mm_idx,"ru_show_yn"=>"Y"]);
      $data["list"] = $result["list"];
			$data["count"] = $result["count"];

			$this->layout->shop('/mypage/bookmark_recruit1',$data);
		}
    
		# 제안받은 공고
		function bookmark_recruit2(){
      $data = [];

			$params = [
        "pagesize" => 200,
        "page" => 1,
        "mm_idx"=>$this->mm_idx,
		  ];

			$result = $this->recruit_model->getBookMarkRequestRecruitList($params);

			$temp_list = $result["list"];
			foreach ($temp_list as $key => $row) {
				$temp_list[$key]["rc_age_nm"] = formatAgeRange($row["rc_sage"], $row["rc_eage"]);
			}
			$result["list"] = $temp_list;

			$data["resume"] = $this->member_model->getResume(["mm_idx"=>$this->mm_idx,"ru_show_yn"=>"Y"]);
      $data["list"] = $result["list"];
			$data["count"] = $result["count"];

			$this->layout->shop('/mypage/bookmark_recruit2',$data);
		}

		# 지원한 공고
		function recruit_list(){
      $data = [];

			$params = [
        "pagesize" => 200,
        "page" => 1,
        "mm_idx"=>$this->mm_idx,
      ];
			$result = $this->recruit_model->getMemRequestRecruitList($params);

			$temp_list = $result["list"];
			foreach ($temp_list as $key => $row) {
				$temp_list[$key]["rc_age_nm"] = formatAgeRange($row["rc_sage"], $row["rc_eage"]);
			}
			$result["list"] = $temp_list;

			$data["resume"] = $this->member_model->getResume(["mm_idx"=>$this->mm_idx,"ru_show_yn"=>"Y"]);
      $data["list"] = $result["list"];
			$data["count"] = $result["count"];
			$this->layout->shop('/mypage/recruit_list',$data);
		}

		# 즐겨찾기 관리
		function bookmark_list(){
            $data = [];

            //데이터 설정
			$params = [
		        "pagesize" => 200,
		        "page" => 1,
                "mm_idx"=>$this->mm_idx,
		    ];
			$result = $this->member_model->getBookMarkTradeList($params);

            $data["list"] = $result["list"];
			$data["count"] = $result["count"];
			$this->layout->shop('/compage/bookmark_list',$data);
		}

		function coupon_list(){
      $gbn = $this->input->get('gbn');
			$data = [];

			//데이터 설정
			$params = [
		        "pagesize" => 100,
		        "page" => 1,
		       	"cp_idx" => "",
		        "search_type" => "",
		        "search_value" => "",
		        "mm_idx" => $this->mm_idx,
            "cl_use_yn" => "",
		        //"cl_use_yn" => "N",
		    ];
			$result = $this->site_model->getCouponListList($params);

			$data["coupon_list"] = $result["list"];
			$data["coupon_count"] = $result["count"];
			$data["gbn"] = $gbn;
			$this->layout->shop('/mypage/coupon_list',$data);
		}

		// 중고거래 기능 제거(2026-11-23): 옛 주소로 들어오면 마이페이지로 넘긴다 (아래 옛 처리는 실행되지 않음)
		function trade_list(){
			redirect("/mypage/index");
			return;
			$data = [];

			//데이터 설정
			$params = [
		        "pagesize" => 100,
		        "page" => 1,
		        "mm_idx" => $this->mm_idx,
		    ];
			$result = $this->site_model->getTradeSearchListV2($params);

			$data["result_list"] = $result["list"];
			$data["result_count"] = $result["count"];
			$this->layout->shop('/mypage/trade_list',$data);
		}

		// 중고거래 기능 제거(2026-11-23): 옛 주소로 들어오면 마이페이지로 넘긴다 (아래 옛 처리는 실행되지 않음)
		function trade_edit($td_idx = 0){
			redirect("/mypage/index");
			return;
			$data = [];

			# 로그인확인후 이동처리
			if($this->user->isLogin()==false){
				go_back("로그인후 이용 가능합니다.");
			}

			$mm_idx = $this->user->getUserIdx();
			$trade_info = $this->site_model->getTrade(["td_idx"=>$td_idx]);

			if($td_idx !=0 && $trade_info==null){
				go_location("/trade","잘못된 접근입니다.");
			}

			$data["info"] = $trade_info;
			$data["addr_list"]  = $this->member_model->getAddressList(["ad_type"=>"TRADE","mm_idx"=>$mm_idx,"ad_key"=>$td_idx]);
			$data["td_category_list"]  = $this->site_model->getCodeList(["cd_grp"=>"중고카테고리"]);
			$data["td_hash_list"]  = $this->site_model->getCodeList(["cd_grp"=>"중고해시태그"]);

      if($this->common->getLocation()=="W"){
				$data["term1"] = $this->setting_model->getSettingInfo(["st_group"=>"이용약관","st_key"=>"trade_goods_pc"]);
				$data["term2"] = $this->setting_model->getSettingInfo(["st_group"=>"이용약관","st_key"=>"trade_term_pc"]);
			}else{
				$data["term1"] = $this->setting_model->getSettingInfo(["st_group"=>"이용약관","st_key"=>"trade_goods_m"]);
				$data["term2"] = $this->setting_model->getSettingInfo(["st_group"=>"이용약관","st_key"=>"trade_term_m"]);
			}

			$this->layout->shop('/mypage/trade_edit',$data);
		}

		# 문의하기 리스트
		function qna_list(){
			$page = input_get("page",1);
			$tb_id = "report";
			$sort = input_get("sort","reg_dt");
			$mm_id_yn = input_get("mm_id_yn","N");

			$data = [];

			$params = [
		        "pagesize" => 20,
		        "page" => $page,
		        "search_type" => "",
		        "search_value" => "",
		        "bd_aws_yn" => "",
		        "tb_id" => $tb_id,
		        "sort" => $sort,
		        "mm_id" => $this->mm_id,
		    ];

			$result = $this->board_model->getBoardList($params);

			//리턴 설정
			$data = [
				"sort"=>$sort,
				"start" => ($result["count"] - (($page - 1) * $params["pagesize"])),
				"setting" => null,
				"result_list" => $result["list"],
				"result_count" => $result["count"],
                "pagging"=> $result["pagenation"]
			];

			$this->layout->shop('/mypage/qna_list',$data);
		}

		# 문의하기 상세
		function qna_view($bd_idx){
			$data = [];
			$date_status = input_get("date_status","ing");

			if($bd_idx==null){
				$this->common->goBack("잘못된 접근입니다.");
			}

			$data["info"] = $this->board_model->getBoard($bd_idx);
			// 본인 문의만
			if (empty($data["info"]) || ($data["info"]["tb_id"] ?? "") != "report" || ($data["info"]["mm_id"] ?? "") != $this->user->getUserId()) {
				$this->common->goBack("잘못된 접근입니다.");
			}
			$this->board_model->updateBoard(["bd_hit"=>$data["info"]["bd_hit"] + 1],["bd_idx"=>$bd_idx]);
			$this->layout->shop('/mypage/qna_view',$data);
		}

		# 문의하기 등록
		function qna_write($bd_idx = 0){
			$data = [];

			$data["info"] = $this->board_model->getBoard($bd_idx);
			// 수정은 본인 문의·답변 전만
			if (!empty($data["info"]) && (($data["info"]["mm_id"] ?? "") != $this->user->getUserId() || ($data["info"]["bd_aws_yn"] ?? "") == "Y")) {
				$this->common->goBack("잘못된 접근입니다.");
			}
			$this->layout->shop('/mypage/qna_write',$data);
		}

		# 문의하기 리스트
		function my_report_list(){
			$page = input_get("page",1);

			$data = [];
			$params = [
		        "pagesize" => 20,
		        "page" => $page,
		        "mm_id" => ($mm_id_yn=="Y" ? $mm_id:"")
		    ];

			$result = $this->board_model->getMyReportList($params);

			//리턴 설정
			$data = [
				"start" => ($result["count"] - (($page - 1) * $params["pagesize"])),
				"setting" => $setting,
				"result_list" => $result["list"],
				"result_count" => $result["count"],
			];

			$this->layout->shop('/mypage/my_report_list',$data);
		}

		# 문의하기 상세
		function my_report_view($br_idx){
			$data = [];
			if($br_idx==null){
				$this->common->goBack("잘못된 접근입니다.");
			}

			$data["info"] = $this->board_model->getBoardReport($br_idx);
			$this->layout->shop('/mypage/my_report_view',$data);
		}

		# A.I 매칭 리스트 (개인회원)
		function match_list()
		{
			$data = [];

			$page = (int) $this->input->get('page');
			if ($page < 1) $page = 1;

			// 매칭 리스트 열람 시 안읽음 상태 해제
			$this->member_model->markMatchRecruitAsRead($this->mm_idx);

			$result = $this->member_model->getMatchRecruitListByDate($this->mm_idx, $page, 3, 14);

			$data["groups"] = $result["groups"];
			$data["page"] = $result["page"];
			$data["total_pages"] = $result["total_pages"];
			$data["user_type"] = $this->user->getUserType();
			$this->layout->shop('/mypage/match_list', $data);
		}

  }
?>
