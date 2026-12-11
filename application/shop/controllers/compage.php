<?php
class Compage extends CI_Controller
{
	# 전역변수 선언
	public $mm_idx;
	public $mm_id;
	public $mm_type;

	function __construct()
	{
		parent::__construct();

		$this->load->model('membermodel', 'member_model');
		$this->load->model('sitemodel', 'site_model');
		$this->load->model('settingmodel', 'setting_model');
		$this->load->model('ordermodel', 'order_model');
		$this->load->model('commonmodel', 'common_model');
		$this->load->model('boardmodel', 'board_model');
		$this->load->model('recruitmodel', 'recruit_model');

		# 로그인확인후 이동처리
		if ($this->user->isLogin() == false) {
			// 로그인 후 원래 페이지로 돌아오도록 목적지 저장 (GET 요청만)
			if (isset($_SERVER['REQUEST_URI'])) {
				set_login_return_url($_SERVER['REQUEST_URI']);
			}
			// redirect(302): 보호 페이지를 히스토리에 남기지 않고 로그인 화면으로 바로 보낸다
			redirect("/member/login");
		}

		$this->mm_id = $this->user->getUserId();
		$this->mm_idx = $this->user->getUserIdx();
		$this->mm_type = $this->user->getUserType();

		# 로그인확인후 이동처리
		if ($this->mm_type != "COMP") {
		  go_location("/recruit/job_list", "기업회원 전용 서비스입니다.");
      }

		# 자동 쿠폰 발급 처리
		if ($this->mm_idx != "") {
			$this->site_model->getAutoRegistCoupon($this->mm_idx);
		}
	}

	# 회원용 마이페이지
	function index()
	{
		$data = [];

		$gbn = $this->input->get('gbn');

		$mm_id = $this->user->getUserId();
		$data["mem_info"] = $this->member_model->getMember(["mm_id" => $mm_id]);
		$data["hit_cnt"] = 20;
		$data["req_cnt"] = 24;
		$data["fav_cnt"] = 12;
		$data["enc_data"] = $this->member_model->getNiceEncData();
		$data["gbn"] = $gbn;

		# 웹접속인경우 경로 이동처리
		if (device_type() == "W") {
			go_location("/compage/point_charge_step1");
		}

		// 띠 숫자·메뉴 배지
		$rc = $this->recruit_model->getRecruitCountForTab($this->mm_idx);
		$data["ing_recruit_cnt"] = isset($rc[0]["ingcnt"]) ? (int)$rc[0]["ingcnt"] : 0;
		$data["ing_promo_cnt"] = count($this->site_model->getPromotionList(["mm_idx" => $this->mm_idx, "pm_status" => "Y"]) ?: []);
		$data["coupon_cnt"] = (int)$this->site_model->getCouponListCount($this->mm_idx, "", "N");

		$this->layout->shop('/compage/index', $data);
	}

	# 회원용 마이페이지(검토용)
	function index_new()
	{
		$data = [];

		$gbn = $this->input->get('gbn');

		$mm_id = $this->user->getUserId();
		$data["mem_info"] = $this->member_model->getMember(["mm_id" => $mm_id]);
		$data["hit_cnt"] = 20;
		$data["req_cnt"] = 24;
		$data["fav_cnt"] = 12;
		$data["enc_data"] = $this->member_model->getNiceEncData();
		$data["gbn"] = $gbn;

		# 웹접속인경우 경로 이동처리
		if (device_type() == "W") {
			go_location("/compage/point_charge_step1");
		}

		$this->layout->shop('/compage/index_new', $data);
	}

	# 마이페이지(검토용)
	function mypage_new($reqgbn = null)
	{
		$data = [];

		$data["info"] = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
		$data["enc_data"] = $this->member_model->getNiceEncData();
		$data["reqgbn"] = $reqgbn;
		$data["comp_popup_info"] = $data["info"];
		$data["comp_popup_enc_data"] = $data["enc_data"];
		$data["comp_popup_reqgbn"] = $reqgbn;
		$this->layout->shop('/compage/mypage_new', $data);
	}

	# 마이페이지
	function mypage($reqgbn = null)
	{
		$data = [];

		$data["info"] = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
		$data["enc_data"] = $this->member_model->getNiceEncData();
		$data["reqgbn"] = $reqgbn;
		$data["comp_popup_info"] = $data["info"];
		$data["comp_popup_enc_data"] = $data["enc_data"];
		$data["comp_popup_reqgbn"] = $reqgbn;

		// 약관동의 정보
		$adv_info = $this->setting_model->getSettingInfo(["st_group"=>"이용약관","st_key"=>"adv_pc"]);
		$data["info"]["adv_pc"] = isset($adv_info["adv_pc"]) ? $adv_info["adv_pc"] : "약관 내용이 등록되지 않았습니다.";

		$this->layout->shop('/compage/mypage', $data);
	}

	# 포인트 충전 스텝1
	function point_charge_step1()
	{
		$data = [];

		$data["mem_info"] = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
		$data["point_list"] = $this->setting_model->getCodeList(["cd_grp" => "구매포인트", "use_yn" => "Y"]);

		#가입 당일 구입시 30% 할인추가.
		$mem_info = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
		$reg_dt = substr($mem_info["reg_dt"], 0, 10);

		if ($reg_dt == Date('Y-m-d')) {
			foreach ($data["point_list"] as $key => $row) {
				$data["point_list"][$key]["cd_val"] = $data["point_list"][$key]["cd_val"] - round($data["point_list"][$key]["cd_val"] * 0.3);
			}
		}

		// 이벤트 대상 상품 코드 (기간 밖이면 빈 배열이라 뱃지가 안 나옴)
		$data["event_codes"] = $this->order_model->getChargeEventCodes();
		$this->layout->shop('/compage/point_charge_step1', $data);
	}

	# 포인트 충전 스텝2
	function point_charge_step2($reqidx = 0)
	{
		$data = [];

		# 데이터 검증및 뒤로가기 처리
		//$is_check = $this->site_model->checkSiteLog("POINT_ORDER","스텝1");
		//if($is_check==false){
		//	go_location("/compage/point_charge_step1","정상적인 결제 진행이 아닙니다. 포인트 결제를 다시 진행해주세요.");
		//}

		$info = $this->site_model->getStepTempData("POINT_ORDER", "스텝1");
		$data["point_key"] = $info["point_key"] ?? "";
		$data["point_price"] = $info["point_price"] ?? "";

		if ($reqidx != "" && $reqidx != "0") {

			$query_point  = "select * from st_coupon_list ";
			$query_point .= "where cl_idx = '" . (int)$reqidx . "' ";

			$result_point = $this->db->query($query_point);
			$count_point = $result_point->row_array();
			$cnt_point = 0;
			if ($count_point != null) {
				// % 쿠폰은 할인 금액 대신 최소 충전 금액 기준으로 상품을 고름
				$cnt_point = ($count_point["cl_dan"] ?? "won") == "won" ? (int)$count_point["cl_price"] : (int)$count_point["cl_limit_price"];
			}
			if ($cnt_point < 2000) {
				$data["point_key"] = "P001";
				$data["point_price"] = "1000";
			} else if ($cnt_point < 5000) {
				$data["point_key"] = "P002";
				$data["point_price"] = "2000";
			} else if ($cnt_point < 10000) {
				$data["point_key"] = "P003";
				$data["point_price"] = "5000";
			} else if ($cnt_point < 50000) {
				$data["point_key"] = "P004";
				$data["point_price"] = "10000";
			} else if ($cnt_point < 100000) {
				$data["point_key"] = "P005";
				$data["point_price"] = "50000";
			} else {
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
		$data["coupon_count"] = $this->site_model->getCouponListCount($this->mm_idx);
		$data["valid_count"] = $this->site_model->getCouponListCount($this->mm_idx, $data["point_price"], "N");
		$data["pg_info"] = $this->order_model->getPgInfo();
		$data["reqidx"] = "" . $reqidx;


		// 주문 상품 충전 포인트·충전 후 포인트 표시용
		$data["point_info"] = $this->setting_model->getCodeInfo(["cd_grp" => "구매포인트", "cd_key" => $data["point_key"] ?? ""]);
		$data["mem_info"] = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
		$this->layout->shop('/compage/point_charge_step2', $data);
	}

	# 포인트 충전 스텝3
	function point_charge_step3($o_num)
	{
		$data = [];

		if ($o_num == null) {
			go_location("/compage/point_charge_step1", "정상적인 결제 진행아 아닙니다. 포인트 결제를 다시 진행해주세요.");
		}

		$order_info = $this->order_model->getOrderMaster($o_num);

		if ($order_info == null || (int)($order_info["mm_idx"] ?? 0) !== (int)$this->mm_idx) {
			go_location("/compage/point_charge_step1", "정상적인 결제 진행아 아닙니다. 포인트 결제를 다시 진행해주세요.");
		}

		$data["order_info"] = $order_info;

		$point_info = $this->setting_model->getCodeInfo(["cd_grp" => "구매포인트", "cd_key" => $order_info["o_goods_code"]]);
		$data["point_info"] = $point_info;

		$data["mem_info"] = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
		$this->layout->shop('/compage/point_charge_step3', $data);
	}


	# 포인트 충전 리스트
	function point_charge_list()
	{
		$data = [];
		$data["mem_info"] = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
		$data["order_list"] = $this->order_model->getChargePointList($this->mm_idx);
		// 주문별 이벤트 포인트 합계 (환불 시 결제분과 함께 회수되는 금액 표시용)
		$data["event_map"] = $this->order_model->getChargeEventPointMap($this->mm_idx);
		$this->layout->shop('/compage/point_charge_list', $data);
	}

	# 포인트 사용 리스트
	function point_use_list()
	{
		$data = [];
		$data["use_list"] = $this->order_model->getUsePointList($this->mm_idx);
		$this->layout->shop('/compage/point_use_list', $data);
	}

	# 광고 구매
	function point_promotion_buy()
	{
		$data = [];

		$recruit_list = $this->member_model->getAddrRecruitList($this->mm_idx);

		$addr_list = [];
		foreach ($recruit_list as $row) {
			$addr_list[] = trim($row["ad_addr"]);
		}

		$addr_list = array_unique($addr_list);

		$data["mem_info"] = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
		$data["addr_list"] = $addr_list;
		// 웹 중국어 페이지: 공고명을 자동번역문으로 (선택 목록 표시용)
		$data["recruit_list"] = translate_rows($recruit_list, array('rc_name' => 'T'));
		$data["point1"] = $this->setting_model->getCodeInfo(["cd_key" => "C001"]);
		$data["point2"] = $this->setting_model->getCodeInfo(["cd_key" => "C002"]);
		$data["point3"] = $this->setting_model->getCodeInfo(["cd_key" => "C003"]);
		$data["point4"] = $this->setting_model->getCodeInfo(["cd_key" => "C004"]);
		$data["promotion_list"] = $this->setting_model->getCodeList(["cd_grp" => "업체광고구매"]);

		$data["promotion_buy_list"] = $this->site_model->getPromotionList(["mm_idx" => $this->mm_idx, "pm_status" => "Y"]);

		// 공고 관리 등에서 광고신청으로 들어오면 그 공고를 공고선택에 미리 고른다
		$data["pre_rc_idx"] = (int) $this->input->get("rc_idx");
		$this->layout->shop('/compage/point_promotion_buy', $data);
	}

	# 광고 구매 진행.
	function point_promotion_payment($type)
	{
		$data = [];
		$sdate = "";
		$edate = "";
		if ($type == null) {
			go_location("/compage/point_promotion_buy", "잘못된 접근입니다.");
		}

		$promotion_info = $this->setting_model->getCodeInfo(["cd_grp" => "업체광고구매", "cd_key" => $type]);
		if ($promotion_info == null) {
			go_location("/compage/point_promotion_buy", "잘못된 접근입니다.");
		}

		$recruit_list = $this->member_model->getAddrRecruitList($this->mm_idx);
		$addr_list = [];
		foreach ($recruit_list as $row) {
			$addr = trim($row["ad_addr"]);
			$addr_list[$addr] = $addr;
		}

		$addr_list = array_unique($addr_list);

		$data["type"] = $type;
		// 중국어 화면: 공고 제목을 자동번역문으로 (광고 대상 공고 선택 목록 표시용)
		// 번역은 st_translation 의 원문 해시로 찾으며, 아직 번역이 없으면 원문 그대로 나온다. rc_idx·주소 등 다른 값은 바뀌지 않는다
		$data["recruit_list"] = translate_rows($recruit_list, array('rc_name' => 'T'));
		$data["addr_list"] = $addr_list;
		$data["mem_info"] = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
		$data["promotion_info"] = $promotion_info;

		$data["promotion_buy_list"] = $this->site_model->getPromotionList(["mm_idx" => $this->mm_idx, "pm_status" => "Y"]);

		// 모바일 광고 구매 흐름에서 넘어온 공고를 공고선택에 미리 고른다
		$data["pre_rc_idx"] = (int) $this->input->get("rc_idx");
		$this->layout->shop('/compage/point_promotion_payment', $data);
	}

	# 광고 관리
	function point_promotion_list()
	{
		$data = [];
		$data["promotion_list"] = translate_rows($this->site_model->getPromotionList(["mm_idx" => $this->mm_idx, "pm_status" => "Y"]), array('rc_name' => 'T'));
		$this->layout->shop('/compage/point_promotion_list', $data);
	}

	# 채용공고 리스트(확인용)
	function recruit_list_new()
	{

		$gbn = $this->input->get('gbn');

		$data = [];
		if ($gbn == 'ing') {
			$data["recruit_list"] = $this->recruit_model->getRecruitActaiveList($this->mm_idx);
		} elseif ($gbn == 'wait') {
			$data["recruit_list"] = $this->recruit_model->getRecruitWaitList($this->mm_idx);
		} elseif ($gbn == 'close') {
			$data["recruit_list"] = $this->recruit_model->getRecruitCloseList($this->mm_idx);
		} else {
			$data["recruit_list"] = $this->recruit_model->getRecruitAllList($this->mm_idx);
		}

		$data["recruit_count"] = $this->recruit_model->getRecruitCountForTab($this->mm_idx);
		$this->layout->shop('/compage/recruit_list_new', $data);
	}

	# 채용공고 리스트
	function recruit_list()
	{

		$gbn = $this->input->get('gbn');

		// 페이징: 한 페이지 30개, 페이지 번호는 GET page (1부터)
		$pagesize = 30;
		$page = (int) $this->input->get('page');
		if ($page < 1) {
			$page = 1;
		}

		// 모바일은 공개(rc_show_yn='Y') 공고만 보여준다. 웹은 비공개 포함 전체
		$public_only = (getDeviceType() !== 'web');

		$data = [];
		$data["recruit_count"] = $this->recruit_model->getRecruitCountForTab($this->mm_idx, $public_only);

		// 탭별 전체 건수 (목록 조건과 동일한 기준의 count 쿼리 결과)
		if ($gbn == 'ing') {
			$total = (int) $data["recruit_count"][0]["ingcnt"];
		} elseif ($gbn == 'wait') {
			$total = (int) $data["recruit_count"][0]["waitcnt"];
		} elseif ($gbn == 'close') {
			$total = (int) $data["recruit_count"][0]["closecnt"];
		} else {
			$total = (int) $data["recruit_count"][0][$public_only ? "allcnt" : "totcnt"];
		}

		// 총 페이지 수 계산 및 범위 밖 페이지 보정
		$total_page = max(1, (int) ceil($total / $pagesize));
		if ($page > $total_page) {
			$page = $total_page;
		}
		$offset = ($page - 1) * $pagesize;

		if ($gbn == 'ing') {
			$data["recruit_list"] = $this->recruit_model->getRecruitActaiveList($this->mm_idx, $offset, $pagesize, $public_only);
		} elseif ($gbn == 'wait') {
			$data["recruit_list"] = $this->recruit_model->getRecruitWaitList($this->mm_idx, $offset, $pagesize, $public_only);
		} elseif ($gbn == 'close') {
			$data["recruit_list"] = $this->recruit_model->getRecruitCloseList($this->mm_idx, $offset, $pagesize, $public_only);
		} else {
			$data["recruit_list"] = $this->recruit_model->getRecruitAllList($this->mm_idx, $offset, $pagesize, $public_only, !$public_only);
		}

		$data["recruit_list"] = translate_rows($data["recruit_list"], array('rc_name' => 'T'));
		// 유료상품 칸에 공고마다 진행 중인 광고를 모두 보여주기 위해 한 번에 조회한다
		$data["promo_map"] = $this->recruit_model->getActivePromotionMap(array_column($data["recruit_list"], "rc_idx"));
		$data["paging"] = array(
			'gbn' => $gbn,
			'page' => $page,
			'total' => $total,
			'total_page' => $total_page,
		);
		$this->layout->shop('/compage/recruit_list', $data);
	}

	# 채용공고 등록 - 웹(검토용)
	function recruit_write_new($rc_idx = 0)
	{
		# 데이터 조회
		$info = [
			"rc_idx" => $rc_idx,
			"rc_name" => "",
			"rc_sdate" => "",
			"rc_edate" => "",
			"addr" => "",
			"expose_addr1" => null,
			"expose_addr2" => null,
			"rc_work" => "",
			"rc_sex" => "",
			"rc_nation" => "",
			"rc_sage" => "",
			"rc_eage" => "",
			"rc_work_type" => "",
			"rc_week_yn" => "",
			"rc_am_stime" => "",
			"rc_am_etime" => "",
			"rc_pm_stime" => "",
			"rc_pm_etime" => "",
			"rc_work_dt" => "",
			"rc_price_type" => "",
			"rc_price_rep" => "",
			"rc_price_pay" => "",
			"rc_week" => "",
			"rc_desc" => "",
			"rc_hash" => "",
			"rc_img1" => "",
			"rc_img2" => "",
			"rc_img3" => "",
			"rc_img4" => "",
			"rc_img5" => "",
			"rc_detail_img1" => "",
			"rc_detail_img2" => "",
			"rc_detail_img3" => "",
		];

		$recruit_info = $this->recruit_model->getRecruit(["rc_idx" => $rc_idx]);
		if ($rc_idx != 0 && $recruit_info == null) {
			go_location("/compage/recruit_list_new", "채용공고가 존재하지 않습니다.");
		}

		if ($this->mm_idx != $recruit_info["mm_idx"] && $recruit_info != null) {
			go_location("/compage/recruit_list_new", "경고! 넌 누구냐?");
		}

		if ($recruit_info != null) {
			$info["rc_name"] = $recruit_info["rc_name"];
			$info["rc_sdate"] = get_date($recruit_info["rc_sdate"]);
			$info["rc_edate"] = get_date($recruit_info["rc_edate"]);
			$info["addr"] = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $recruit_info["rc_idx"], "ad_type" => "RECRUIT"]);
			$info["expose_addr1"] = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $recruit_info["rc_idx"], "ad_type" => "RECRUIT_EXPOSE_1"]);
			$info["expose_addr2"] = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $recruit_info["rc_idx"], "ad_type" => "RECRUIT_EXPOSE_2"]);

			$info["rc_work"] = explode(",", $recruit_info["rc_work"]);
			$info["rc_sex"] = explode(",", $recruit_info["rc_sex"]);
			$info["rc_nation"] = explode(",", $recruit_info["rc_nation"]);
			$info["rc_sage"] = $recruit_info["rc_sage"];
			$info["rc_eage"] = $recruit_info["rc_eage"];

			$info["rc_work_type"] = explode(",", $recruit_info["rc_work_type"]);
			$info["rc_week_yn"] = $recruit_info["rc_week_yn"];
			$info["rc_am_stime"] = $recruit_info["rc_am_stime"];
			$info["rc_am_etime"] = $recruit_info["rc_am_etime"];
			$info["rc_pm_stime"] = $recruit_info["rc_pm_stime"];
			$info["rc_pm_etime"] = $recruit_info["rc_pm_etime"];
			$info["rc_work_dt"] = $recruit_info["rc_work_dt"];
			$info["rc_price_type"] = $recruit_info["rc_price_type"];
			$info["rc_price_rep"] = $recruit_info["rc_price_rep"];
			$info["rc_price_pay"] = $recruit_info["rc_price_pay"];

			/* 전체 시급 적용전까지 임시 */
			$info["rc_day_price"] = $recruit_info["rc_day_price"];
			$info["rc_week_price"] = $recruit_info["rc_week_price"];
			$info["rc_month_price"] = $recruit_info["rc_month_price"];

			$info["rc_week"] = explode(",", $recruit_info["rc_week"]);
			$info["rc_life_type"] = explode(",", $recruit_info["rc_life_type"]);
			$info["rc_desc"] = $recruit_info["rc_desc"];
			$info["rc_hash"] = $recruit_info["rc_hash"];
			$info["rc_img1"] = $recruit_info["rc_img1"];
			$info["rc_img2"] = $recruit_info["rc_img2"];
			$info["rc_img3"] = $recruit_info["rc_img3"];
			$info["rc_img4"] = $recruit_info["rc_img4"];
			$info["rc_img5"] = $recruit_info["rc_img5"];
			$info["rc_detail_img1"] = isset($recruit_info["rc_detail_img1"]) ? $recruit_info["rc_detail_img1"] : "";
			$info["rc_detail_img2"] = isset($recruit_info["rc_detail_img2"]) ? $recruit_info["rc_detail_img2"] : "";
			$info["rc_detail_img3"] = isset($recruit_info["rc_detail_img3"]) ? $recruit_info["rc_detail_img3"] : "";

			$add_info = $this->member_model->getMemberInfo($this->mm_idx);
			$info["mem_info"] = $add_info;
			$info["mm_comp_num"] = $add_info["mm_comp_num"];
		} else {
			$add_info = $this->member_model->getMemberInfo($this->mm_idx);
			$mem_addr = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $this->mm_idx, "ad_type" => "MEMBER"]);
			$info["mem_info"] = $add_info;

			if ($add_info != null) {
				$info["rc_name"] = "";
				$info["rc_sdate"] = "";
				$info["rc_edate"] = "";
				$info["addr"] = $mem_addr;
				$info["rc_work"] = explode(",", $add_info["ma_work"]);
				$info["rc_sex"] = explode(",", $add_info["ma_sex"]);
				$info["rc_nation"] = explode(",", $add_info["ma_nation"]);
				$info["rc_sage"] = $add_info["ma_sage"];
				$info["rc_eage"] = $add_info["ma_eage"];
				$info["rc_work_type"] = explode(",", $add_info["ma_work_type"]);
				$info["rc_week_yn"] = $add_info["ma_week_yn"];
				$info["rc_am_stime"] = "";
				$info["rc_am_etime"] = "";
				$info["rc_pm_stime"] = "";
				$info["rc_pm_etime"] = "";
				$info["rc_work_dt"] = "";
				$info["rc_price_type"] = "";
				$info["rc_price_rep"] = "";
				$info["rc_price_pay"] = "";
				$info["rc_life_type"] = explode(",", $add_info["ma_life_type"]);
				$info["rc_week"] = explode(",", $add_info["ma_week"]);
				$info["rc_desc"] = $add_info["ma_desc"];
				$info["rc_hash"] = "";
				$info["rc_img1"] = "";
				$info["rc_img2"] = "";
				$info["rc_img3"] = "";
				$info["rc_img4"] = "";
				$info["rc_img5"] = "";
				$info["rc_detail_img1"] = "";
				$info["rc_detail_img2"] = "";
				$info["rc_detail_img3"] = "";
				$info["mm_comp_num"] = $add_info["mm_comp_num"];
			}
		}

		$time_list = [];
		for ($icnt = 0; $icnt < 24; $icnt++) {
			$time_list[] = ($icnt < 10 ? "0" . $icnt : $icnt) . ":00";
			$time_list[] = ($icnt < 10 ? "0" . $icnt : $icnt) . ":30";
		}


		$data["time_list"] = $time_list;
		$data["rc_wrok_list"]  = $this->site_model->getCodeList(["cd_grp" => "희망업무"]);
		$data["rc_price_type_list"]  = $this->site_model->getCodeList(["cd_grp" => "희망급여"]);
		$data["rc_work_type_list"]  = $this->site_model->getCodeList(["cd_grp" => "근무형태"]);
		$data["rc_week_list"]  = $this->site_model->getCodeList(["cd_grp" => "근무요일"]);
		$data["rc_last_recruite_list"]  = $this->member_model->getRecruitList(["mm_idx" => $this->mm_idx]);



		# 데이터 리스트
		$data["info"] = $info;

		$this->layout->shop('/compage/recruit_write_new', $data);
	}

	# 채용공고 등록 - 웹
	function recruit_write($rc_idx = 0)
	{
		# 데이터 조회
		$info = [
			"rc_idx" => $rc_idx,
			"rc_name" => "",
			"rc_sdate" => "",
			"rc_edate" => "",
			"addr" => ["ad_zipcode" => "", "ad_jibun" => "", "ad_doro" => "", "ad_detail" => "", "ad_addr" => "", "ad_gps_x" => "", "ad_gps_y" => "", "ad_bcode" => ""],
			"expose_addr1" => null,
			"expose_addr2" => null,
			"rc_work" => "",
			"rc_sex" => "",
			"rc_nation" => "",
			"rc_sage" => "",
			"rc_eage" => "",
			"rc_work_type" => "",
			"rc_week_yn" => "",
			"rc_am_stime" => "",
			"rc_am_etime" => "",
			"rc_pm_stime" => "",
			"rc_pm_etime" => "",
			"rc_work_dt" => "",
			"rc_price_type" => "",
			"rc_price_rep" => "",
			"rc_price_pay" => "",
			"rc_week" => "",
			"rc_desc" => "",
			"rc_hash" => "",
			"rc_img1" => "",
			"rc_img2" => "",
			"rc_img3" => "",
			"rc_img4" => "",
			"rc_img5" => "",
			"rc_detail_img1" => "",
			"rc_detail_img2" => "",
			"rc_detail_img3" => "",
		];

		$recruit_info = $this->recruit_model->getRecruit(["rc_idx" => $rc_idx]);
		if ($rc_idx != 0 && $recruit_info == null) {
			go_location("/compage/recruit_list", "채용공고가 존재하지 않습니다.");
		}

		if ($this->mm_idx != $recruit_info["mm_idx"] && $recruit_info != null) {
			go_location("/compage/recruit_list", "경고! 넌 누구냐?");
		}

		# site_log에서 데이터 로드 (신규 작성 또는 preview 후 편집)
		$list = $this->site_model->getSiteLogList(
			["mm_idx" => $this->mm_idx, "sl_type" => "RECRUIT"]
		);
		
		// echo '<pre>';
		// echo json_encode($list, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
		// echo '</pre>';
		// die();

		$step1 = $this->site_model->getStepData($list, "스텝1"); //  Step1이 있고 rc_name이 있으면 → site_log에 임시 데이터가 있다!

		if (is_array($step1) && !empty($step1) && isset($step1["rc_name"])) {
			// site_log에 데이터가 있으면 site_log에서 로드 (신규 작성 중이거나 preview 후 편집)
			$step2 = $this->site_model->getStepData($list, "스텝2");
			$step3 = $this->site_model->getStepData($list, "스텝3");
			$step5 = $this->site_model->getStepData($list, "스텝5");
				$info["rc_name"] = isset($step1["rc_name"]) ? $step1["rc_name"] : "";
				$info["rc_work"] = isset($step2["rc_work"]) ? (is_array($step2["rc_work"]) ? $step2["rc_work"] : explode(",", $step2["rc_work"])) : (isset($step1["rc_work"]) ? (is_array($step1["rc_work"]) ? $step1["rc_work"] : explode(",", $step1["rc_work"])) : []);
				$info["rc_work_type"] = isset($step3["rc_work_type"]) ? (is_array($step3["rc_work_type"]) ? $step3["rc_work_type"] : explode(",", $step3["rc_work_type"])) : (isset($step1["rc_work_type"]) ? (is_array($step1["rc_work_type"]) ? $step1["rc_work_type"] : explode(",", $step1["rc_work_type"])) : []);
				$info["rc_price_type"] = isset($step3["rc_price_type"]) ? $step3["rc_price_type"] : (isset($step1["rc_price_type_main"]) ? $step1["rc_price_type_main"] : "");
				$info["rc_price_rep"] = isset($step3["rc_price_rep"]) ? $step3["rc_price_rep"] : (isset($step1["rc_price_type_main"]) ? $step1["rc_price_type_main"] : "");
				$info["rc_price_pay"] = isset($step3["rc_price_pay"]) ? intval($step3["rc_price_pay"]) : (isset($step1["rc_price_amount"]) ? intval($step1["rc_price_amount"]) : 0);
				$info["rc_week"] = isset($step3["rc_week"]) ? (is_array($step3["rc_week"]) ? $step3["rc_week"] : explode(",", $step3["rc_week"])) : (isset($step3["rc_day"]) ? (is_array($step3["rc_day"]) ? $step3["rc_day"] : explode(",", $step3["rc_day"])) : []);
				$info["rc_am_stime"] = isset($step3["rc_am_stime"]) ? $step3["rc_am_stime"] : (isset($step1["rc_am_stime"]) ? $step1["rc_am_stime"] : "");
				$info["rc_am_etime"] = isset($step3["rc_am_etime"]) ? $step3["rc_am_etime"] : (isset($step1["rc_am_etime"]) ? $step1["rc_am_etime"] : "");
				$info["rc_pm_stime"] = isset($step3["rc_pm_stime"]) ? $step3["rc_pm_stime"] : (isset($step1["rc_pm_stime"]) ? $step1["rc_pm_stime"] : "");
				$info["rc_pm_etime"] = isset($step3["rc_pm_etime"]) ? $step3["rc_pm_etime"] : (isset($step1["rc_pm_etime"]) ? $step1["rc_pm_etime"] : "");
				$info["rc_life_type"] = isset($step2["rc_life_type"]) ? (is_array($step2["rc_life_type"]) ? $step2["rc_life_type"] : explode(",", $step2["rc_life_type"])) : [];
				$info["rc_nation"] = isset($step3["rc_nation"]) ? (is_array($step3["rc_nation"]) ? $step3["rc_nation"] : explode(",", $step3["rc_nation"])) : [];
				$info["rc_sex"] = isset($step3["rc_sex"]) ? (is_array($step3["rc_sex"]) ? $step3["rc_sex"] : explode(",", $step3["rc_sex"])) : [];
				$info["rc_sage"] = isset($step3["rc_sage"]) ? $step3["rc_sage"] : "";
				$info["rc_eage"] = isset($step3["rc_eage"]) ? $step3["rc_eage"] : "";
				$info["rc_desc"] = isset($step3["rc_desc"]) ? $step3["rc_desc"] : (isset($step5["rc_desc"]) ? $step5["rc_desc"] : "");
				$info["rc_hash"] = isset($step3["rc_hash"]) ? $step3["rc_hash"] : (isset($step5["rc_hash"]) ? $step5["rc_hash"] : "");
				$info["rc_sdate"] = isset($step3["rc_sdate"]) ? $step3["rc_sdate"] : "";
				$info["rc_edate"] = isset($step3["rc_edate"]) ? $step3["rc_edate"] : "";
				$info["rc_img1"] = isset($step5["rc_img1"]) ? $step5["rc_img1"] : (isset($step3["rc_img1"]) ? $step3["rc_img1"] : "");
				$info["rc_img2"] = isset($step5["rc_img2"]) ? $step5["rc_img2"] : (isset($step3["rc_img2"]) ? $step3["rc_img2"] : "");
				$info["rc_img3"] = isset($step5["rc_img3"]) ? $step5["rc_img3"] : (isset($step3["rc_img3"]) ? $step3["rc_img3"] : "");
				$info["rc_img4"] = isset($step5["rc_img4"]) ? $step5["rc_img4"] : (isset($step3["rc_img4"]) ? $step3["rc_img4"] : "");
				$info["rc_img5"] = isset($step5["rc_img5"]) ? $step5["rc_img5"] : "";
				$info["addr"]["ad_zipcode"] = isset($step1["ad_zipcode"]) ? $step1["ad_zipcode"] : "";
				$info["addr"]["ad_jibun"] = isset($step1["ad_jibun"]) ? $step1["ad_jibun"] : "";
				$info["addr"]["ad_doro"] = isset($step1["ad_doro"]) ? $step1["ad_doro"] : "";
				$info["addr"]["ad_detail"] = isset($step1["ad_detail"]) ? $step1["ad_detail"] : "";
				$info["addr"]["ad_addr"] = isset($step1["ad_addr"]) ? $step1["ad_addr"] : "";
				$info["addr"]["ad_gps_x"] = isset($step1["ad_gps_x"]) ? $step1["ad_gps_x"] : "";
				$info["addr"]["ad_gps_y"] = isset($step1["ad_gps_y"]) ? $step1["ad_gps_y"] : "";
				$info["addr"]["ad_bcode"] = $step1["ad_bcode"] ?? "";
				// 공고노출지역 (site_log에서 우선 로드, 없으면 DB에서 로드)
				if (!empty($step1["expose_addr1_addr"])) {
					$info["expose_addr1"] = [
						"ad_zipcode" => $step1["expose_addr1_zipcode"],
						"ad_jibun" => $step1["expose_addr1_jibun"],
						"ad_doro" => $step1["expose_addr1_doro_val"],
						"ad_addr" => $step1["expose_addr1_addr"],
						"ad_gps_x" => $step1["expose_addr1_gps_x"],
						"ad_gps_y" => $step1["expose_addr1_gps_y"],
						"ad_bcode" => $step1["expose_addr1_bcode"] ?? ""
					];
				}
				if (!empty($step1["expose_addr2_addr"])) {
					$info["expose_addr2"] = [
						"ad_zipcode" => $step1["expose_addr2_zipcode"],
						"ad_jibun" => $step1["expose_addr2_jibun"],
						"ad_doro" => $step1["expose_addr2_doro_val"],
						"ad_addr" => $step1["expose_addr2_addr"],
						"ad_gps_x" => $step1["expose_addr2_gps_x"],
						"ad_gps_y" => $step1["expose_addr2_gps_y"],
						"ad_bcode" => $step1["expose_addr2_bcode"] ?? ""
					];
				}
				// DB에서 추가 로드 (site_log에 없는 경우)
				$rc_idx_for_addr = isset($step1["rc_idx"]) ? $step1["rc_idx"] : $rc_idx;
				if ($rc_idx_for_addr != 0) {
					if (empty($info["expose_addr1"])) {
						$info["expose_addr1"] = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $rc_idx_for_addr, "ad_type" => "RECRUIT_EXPOSE_1"]);
					}
					if (empty($info["expose_addr2"])) {
						$info["expose_addr2"] = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $rc_idx_for_addr, "ad_type" => "RECRUIT_EXPOSE_2"]);
					}
				}
				// 회원정보에서 사업자정보 로드
				$add_info = $this->member_model->getMemberInfo($this->mm_idx);
				$info["mem_info"] = $add_info;
				$info["mm_comp_num"] = $add_info["mm_comp_num"];
		} elseif ($recruit_info != null) { // 기존 채용공고가 있으면 기존 채용공고에서 로드
			$info["rc_name"] = $recruit_info["rc_name"];
			$info["rc_sdate"] = get_date($recruit_info["rc_sdate"]);
			$info["rc_edate"] = get_date($recruit_info["rc_edate"]);
			// 마감된 공고(종료일이 지남)를 수정하면 오늘부터 2개월로 자동 설정한다 (과거 종료일로 저장되어 다시 마감되는 것을 막는다)
			if (strtotime($info["rc_edate"]) < strtotime(date("Y-m-d"))) {
				$info["rc_sdate"] = date("Y-m-d");
				$info["rc_edate"] = date("Y-m-d", strtotime("+2 months"));
			}
			$info["addr"] = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $recruit_info["rc_idx"], "ad_type" => "RECRUIT"]);
			$info["expose_addr1"] = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $recruit_info["rc_idx"], "ad_type" => "RECRUIT_EXPOSE_1"]);
			$info["expose_addr2"] = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $recruit_info["rc_idx"], "ad_type" => "RECRUIT_EXPOSE_2"]);

			$info["rc_work"] = explode(",", $recruit_info["rc_work"]);
			$info["rc_sex"] = explode(",", $recruit_info["rc_sex"]);
			$info["rc_nation"] = explode(",", $recruit_info["rc_nation"]);
			$info["rc_sage"] = $recruit_info["rc_sage"];
			$info["rc_eage"] = $recruit_info["rc_eage"];

			$info["rc_work_type"] = explode(",", $recruit_info["rc_work_type"]);
			$info["rc_week_yn"] = $recruit_info["rc_week_yn"];
			$info["rc_am_stime"] = $recruit_info["rc_am_stime"];
			$info["rc_am_etime"] = $recruit_info["rc_am_etime"];
			$info["rc_pm_stime"] = $recruit_info["rc_pm_stime"];
			$info["rc_pm_etime"] = $recruit_info["rc_pm_etime"];
			$info["rc_work_dt"] = $recruit_info["rc_work_dt"];
			$info["rc_price_type"] = $recruit_info["rc_price_type"];
			$info["rc_price_rep"] = $recruit_info["rc_price_rep"];
			$info["rc_price_pay"] = $recruit_info["rc_price_pay"];

			/* 전체 시급 적용전까지 임시 */
			$info["rc_day_price"] = $recruit_info["rc_day_price"];
			$info["rc_week_price"] = $recruit_info["rc_week_price"];
			$info["rc_month_price"] = $recruit_info["rc_month_price"];

			$info["rc_week"] = explode(",", $recruit_info["rc_week"]);
			$info["rc_life_type"] = explode(",", $recruit_info["rc_life_type"]);
			$info["rc_desc"] = $recruit_info["rc_desc"];
			$info["rc_hash"] = $recruit_info["rc_hash"];
			$info["rc_img1"] = $recruit_info["rc_img1"];
			$info["rc_img2"] = $recruit_info["rc_img2"];
			$info["rc_img3"] = $recruit_info["rc_img3"];
			$info["rc_img4"] = $recruit_info["rc_img4"];
			$info["rc_img5"] = $recruit_info["rc_img5"];
			$info["rc_detail_img1"] = isset($recruit_info["rc_detail_img1"]) ? $recruit_info["rc_detail_img1"] : "";
			$info["rc_detail_img2"] = isset($recruit_info["rc_detail_img2"]) ? $recruit_info["rc_detail_img2"] : "";
			$info["rc_detail_img3"] = isset($recruit_info["rc_detail_img3"]) ? $recruit_info["rc_detail_img3"] : "";

			$add_info = $this->member_model->getMemberInfo($this->mm_idx);
			$info["mem_info"] = $add_info;
			$info["mm_comp_num"] = $add_info["mm_comp_num"];
		} else { // 신규 작성 시 회원정보에서 로드
			$add_info = $this->member_model->getMemberInfo($this->mm_idx);
			$mem_addr = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $this->mm_idx, "ad_type" => "MEMBER"]);
			$info["mem_info"] = $add_info;

			if ($add_info != null) {
				$info["rc_name"] = "";
				$info["rc_sdate"] = "";
				$info["rc_edate"] = "";
				$info["addr"] = $mem_addr;
				$info["rc_work"] = explode(",", $add_info["ma_work"]);
				$info["rc_sex"] = explode(",", $add_info["ma_sex"]);
				$info["rc_nation"] = explode(",", $add_info["ma_nation"]);
				$info["rc_sage"] = $add_info["ma_sage"];
				$info["rc_eage"] = $add_info["ma_eage"];
				$info["rc_work_type"] = explode(",", $add_info["ma_work_type"]);
				$info["rc_week_yn"] = $add_info["ma_week_yn"];
				$info["rc_am_stime"] = "";
				$info["rc_am_etime"] = "";
				$info["rc_pm_stime"] = "";
				$info["rc_pm_etime"] = "";
				$info["rc_work_dt"] = "";
				$info["rc_price_type"] = "";
				$info["rc_price_rep"] = "";
				$info["rc_price_pay"] = "";
				$info["rc_life_type"] = explode(",", $add_info["ma_life_type"]);
				$info["rc_week"] = explode(",", $add_info["ma_week"]);
				$info["rc_desc"] = $add_info["ma_desc"];
				$info["rc_hash"] = "";
				$info["rc_img1"] = "";
				$info["rc_img2"] = "";
				$info["rc_img3"] = "";
				$info["rc_img4"] = "";
				$info["rc_img5"] = "";
				$info["rc_detail_img1"] = "";
				$info["rc_detail_img2"] = "";
				$info["rc_detail_img3"] = "";
				$info["mm_comp_num"] = $add_info["mm_comp_num"];
			}
		}

		$time_list = [];
		for ($icnt = 0; $icnt < 24; $icnt++) {
			$time_list[] = ($icnt < 10 ? "0" . $icnt : $icnt) . ":00";
			$time_list[] = ($icnt < 10 ? "0" . $icnt : $icnt) . ":30";
		}


		$data["time_list"] = $time_list;
		$data["rc_wrok_list"]  = $this->site_model->getCodeList(["cd_grp" => "희망업무"]);
		$data["rc_price_type_list"]  = $this->site_model->getCodeList(["cd_grp" => "희망급여"]);
		$data["rc_work_type_list"]  = $this->site_model->getCodeList(["cd_grp" => "근무형태"]);
		$data["rc_week_list"]  = $this->site_model->getCodeList(["cd_grp" => "근무요일"]);
		$data["rc_last_recruite_list"]  = $this->member_model->getRecruitList(["mm_idx" => $this->mm_idx]);



		# 데이터 리스트
		$data["info"] = $info;

		# 대행 공고 계정: 업체 상호·연락처 입력값
		$data["agency"] = null;
		if (isAgencyMember($this->mm_idx)) {
			$step1 = $this->site_model->getStepData($list, "스텝1");
			$data["agency"] = [
				"rc_comp_name" => isset($step1["rc_comp_name"]) ? $step1["rc_comp_name"] : ($recruit_info ? $recruit_info["rc_comp_name"] : ""),
				"rc_phone" => isset($step1["rc_phone"]) ? $step1["rc_phone"] : ($recruit_info ? $recruit_info["rc_phone"] : ""),
			];
		}

		# 노출지역 좌표·법정동코드 조회용 카카오 지도 SDK 키
		$data["kakao_key"] = $this->setting_model->getSettingInfo(["st_group" => "카카오", "st_key" => "인증키"]);

		$this->layout->shop('/compage/recruit_write', $data);
	}

	/* 사용하지 않는 함수 - recruit_write1_1로 대체됨
	# 채용공고 등록1(검토용)
	function recruit_write1_new($rc_idx = 0)
	{
		$data = [];

		# 데이터 조회
		$info = [
			"rc_idx" => $rc_idx,
			"rc_name" => "",
			"rc_sdate" => "",
			"rc_edate" => "",
			"addr" => "",
			"rc_idx" => $rc_idx,
			"rc_work" => "",
			"rc_sex" => "",
			"rc_nation" => "",
			"rc_sage" => "",
			"rc_eage" => "",
		];

		$recruit_info = $this->recruit_model->getRecruit(["rc_idx" => $rc_idx]);
		if ($rc_idx != 0 && $recruit_info == null) {
			//go_location("/compage/recruit_list","채용공고가 존재하지 않습니다.");
			$this->common->scriptReplace("/compage/index");
		}
		if ($this->mm_idx != $recruit_info["mm_idx"] && $recruit_info != null) {
			go_location("/compage/recruit_list_new", "경고! 넌 누구냐?");
		}

		if ($recruit_info != null) {
			$info["rc_name"] = $recruit_info["rc_name"];
			$info["rc_sdate"] = get_date($recruit_info["rc_sdate"]);
			$info["rc_edate"] = get_date($recruit_info["rc_edate"]);
			$info["addr"] = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $recruit_info["rc_idx"], "ad_type" => "RECRUIT"]);
		} else {
			$temp_info  = $this->site_model->getStepTempDataMember($this->mm_idx, "RECRUIT", "스텝1");
			if ($temp_info != null) {
				$rc_sdate = "";
				$rc_edate = "";
				$arr_date = explode("~", $temp_info["rc_date"]);
				$rc_sdate = trim($arr_date[0]);
				$rc_edate = trim($arr_date[1]);

				$info["rc_name"] = $temp_info["rc_name"];
				$info["rc_sdate"] = $rc_sdate;
				$info["rc_edate"] = $rc_edate;
				$info["addr"] = [
					"ad_zipcode" => $temp_info["ad_zipcode"],
					"ad_jibun" => $temp_info["ad_jibun"],
					"ad_doro" => $temp_info["ad_doro"],
					"ad_addr" => $temp_info["ad_addr"],
					"ad_detail" => $temp_info["ad_detail"],
					"ad_gps_x" => $temp_info["ad_gps_x"],
					"ad_gps_y" => $temp_info["ad_gps_y"],
				];
			} else {
				$add_info = $this->member_model->getMemberInfo($this->mm_idx);
				$mem_addr = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $this->mm_idx, "ad_type" => "MEMBER"]);
				if ($add_info != null) {
					$info["rc_name"] = "";
					$info["rc_sdate"] = "";
					$info["rc_edate"] = "";
					$info["addr"] = $mem_addr;
				}
			}
		}

		# 데이터 리스트
		$data["info"] = $info;
		$this->layout->shop('/compage/recruit_write1_new', $data);
	}
	*/

	/* 사용하지 않는 함수 - recruit_write2_1로 대체됨
	# 채용공고 등록2(검토용)
	function recruit_write2_new($rc_idx = 0)
	{
		$data = [];

		# 데이터 검증및 뒤로가기 처리
		$is_check = $this->site_model->checkSiteLog("RECRUIT", "스텝1");
		if ($is_check == false) {
			//go_location("/compage/recruit_list","데이터 가 유효하지 않습니다. 채용공고등록을 다시 진행해주세요.");
			$this->common->scriptReplace("/compage/index");
		}

		# 데이터 조회
		$info = [
			"rc_idx" => $rc_idx,
			"rc_work" => "",
			"rc_sex" => "",
			"rc_nation" => "",
			"rc_sage" => "",
			"rc_eage" => "",
		];

		$recruit_info = $this->recruit_model->getRecruit(["rc_idx" => $rc_idx]);
		if ($rc_idx != 0 && $recruit_info == null) {
			go_location("/compage/recruit_list", "채용공고가 존재하지 않습니다.");
		}
		if ($this->mm_idx != $recruit_info["mm_idx"] && $recruit_info != null) {
			go_location("/compage/recruit_list_new", "경고! 넌 누구냐?");
		}

		if ($recruit_info != null) {
			$info["rc_work"] = explode(",", $recruit_info["rc_work"]);
			$info["rc_sex"] = explode(",", $recruit_info["rc_sex"]);
			$info["rc_nation"] = explode(",", $recruit_info["rc_nation"]);
			$info["rc_sage"] = $recruit_info["rc_sage"];
			$info["rc_eage"] = $recruit_info["rc_eage"];
		} else {
			$temp_info  = $this->site_model->getStepTempDataMember($this->mm_idx, "RECRUIT", "스텝2");
			if ($temp_info != null) {
				$info["rc_work"] = $temp_info["rc_work"];
				$info["rc_sex"] = $temp_info["rc_sex"];
				$info["rc_nation"] = $temp_info["rc_nation"];
				$info["rc_sage"] = $temp_info["rc_sage"];
				$info["rc_eage"] = $temp_info["rc_eage"];
			} else {
				$add_info = $this->member_model->getMemberInfo($this->mm_idx);
				if ($add_info != null) {
					$info["rc_work"] = explode(",", $add_info["ma_work"]);
					$info["rc_sex"] = explode(",", $add_info["ma_sex"]);
					$info["rc_nation"] = explode(",", $add_info["ma_nation"]);
					$info["rc_sage"] = $add_info["ma_sage"];
					$info["rc_eage"] = $add_info["ma_eage"];
				}
			}
		}

		# 데이터 리스트
		$data["rc_wrok_list"]  = $this->site_model->getCodeList(["cd_grp" => "희망업무"]);
		$data["info"] = $info;
		$this->layout->shop('/compage/recruit_write2_new', $data);
	}
	*/

	/* 사용하지 않는 함수 - recruit_write3_1로 대체됨
	# 채용공고 등록3(검토용)
	function recruit_write3_new($rc_idx = 0)
	{
		$data = [];

		# 데이터 검증및 뒤로가기 처리
		$is_check = $this->site_model->checkSiteLog("RECRUIT", "스텝2");
		if ($is_check == false) {
			$this->common->scriptReplace("/compage/index");
		}

		# 데이터 조회
		$info = [
			"rc_idx" => $rc_idx,
			"rc_work_type" => "",
			"rc_week_yn" => "",
			"rc_am_stime" => "",
			"rc_am_etime" => "",
			"rc_pm_stime" => "",
			"rc_pm_etime" => "",
			"rc_work_dt" => "",
			"rc_price_type" => "",
			"rc_day_price" => "",
			"rc_month_price" => "",
			"rc_week" => "",
		];

		$recruit_info = $this->recruit_model->getRecruit(["rc_idx" => $rc_idx]);
		if ($rc_idx != 0 && $recruit_info == null) {
			go_location("/compage/recruit_list", "채용공고가 존재하지 않습니다.");
		}
		if ($this->mm_idx != $recruit_info["mm_idx"] && $recruit_info != null) {
			go_location("/compage/recruit_list_new", "경고! 넌 누구냐?");
		}

		if ($recruit_info != null) {
			$info["rc_work_type"] = explode(",", $recruit_info["rc_work_type"]);
			$info["rc_week_yn"] = $recruit_info["rc_week_yn"];
			$info["rc_am_stime"] = $recruit_info["rc_am_stime"];
			$info["rc_am_etime"] = $recruit_info["rc_am_etime"];
			$info["rc_pm_stime"] = $recruit_info["rc_pm_stime"];
			$info["rc_pm_etime"] = $recruit_info["rc_pm_etime"];
			$info["rc_work_dt"] = $recruit_info["rc_work_dt"];
			$info["rc_price_type"] = $recruit_info["rc_price_type"];
			$info["rc_price_rep"] = $recruit_info["rc_price_rep"];
			$info["rc_price_pay"] = $recruit_info["rc_price_pay"];
			$info["rc_day_price"] = $recruit_info["rc_day_price"];
			$info["rc_week_price"] = $recruit_info["rc_week_price"];
			$info["rc_month_price"] = $recruit_info["rc_month_price"];
			$info["rc_week"] = explode(",", $recruit_info["rc_week"]);
		} else {
			$temp_info  = $this->site_model->getStepTempDataMember($this->mm_idx, "RECRUIT", "스텝3");
			if ($temp_info != null) {
				$info["rc_work_type"] = $temp_info["rc_work_type"];
				$info["rc_week_yn"] = $temp_info["rc_week_yn"];
				$info["rc_am_stime"] = $temp_info["rc_am_stime"];
				$info["rc_am_etime"] = $temp_info["rc_am_etime"];
				$info["rc_pm_stime"] = $temp_info["rc_pm_stime"];
				$info["rc_pm_etime"] = $temp_info["rc_pm_etime"];
				$info["rc_work_dt"] = $temp_info["rc_work_dt"];
				$info["rc_price_type"] = $temp_info["rc_price_type"];
				$info["rc_day_price"] = $temp_info["rc_day_price"];
				$info["rc_month_price"] = $temp_info["rc_month_price"];
				$info["rc_week"] = $temp_info["rc_week"];
			} else {
				$add_info = $this->member_model->getMemberInfo($this->mm_idx);
				if ($add_info != null) {
					$info["rc_work_type"] = explode(",", $add_info["ma_work_type"]);
					$info["rc_week_yn"] = $add_info["ma_week_yn"];
					$info["rc_am_stime"] = "";
					$info["rc_am_etime"] = "";
					$info["rc_pm_stime"] = "";
					$info["rc_pm_etime"] = "";
					$info["rc_work_dt"] = "";
					$info["rc_price_type"] = explode(",", $add_info["ma_price_type"]);
					$info["rc_day_price"] = "";
					$info["rc_month_price"] = "";
					$info["rc_week"] = explode(",", $add_info["ma_week"]);
				}
			}
		}

		# 데이터 리스트
		$data["info"] = $info;
		$data["rc_price_type_list"]  = $this->site_model->getCodeList(["cd_grp" => "희망급여"]);
		$data["rc_work_type_list"]  = $this->site_model->getCodeList(["cd_grp" => "근무형태"]);
		$data["rc_week_list"]  = $this->site_model->getCodeList(["cd_grp" => "근무요일"]);
		$this->layout->shop('/compage/recruit_write3_new', $data);
	}
	*/

	/* 사용하지 않는 함수 - recruit_write2_1로 대체됨
	# 채용공고 등록4(검토용)
	function recruit_write4_new($rc_idx = 0)
	{
		$data = [];

		# 데이터 검증및 뒤로가기 처리
		$is_check = $this->site_model->checkSiteLog("RECRUIT", "스텝3");
		if ($is_check == false) {
			$this->common->scriptReplace("/compage/index");
		}

		# 데이터 조회
		$info = [
			"rc_idx" => $rc_idx,
			"rc_life_type" => ""
		];

		$recruit_info = $this->recruit_model->getRecruit(["rc_idx" => $rc_idx]);
		if ($rc_idx != 0 && $recruit_info == null) {
			go_location("/compage/recruit_list", "채용공고가 존재하지 않습니다.");
		}
		if ($this->mm_idx != $recruit_info["mm_idx"] && $recruit_info != null) {
			go_location("/compage/recruit_list_new", "경고! 넌 누구냐?");
		}

		if ($recruit_info != null) {
			$info["rc_life_type"] = explode(",", $recruit_info["rc_life_type"]);
		} else {
			$temp_info  = $this->site_model->getStepTempDataMember($this->mm_idx, "RECRUIT", "스텝4");
			if ($temp_info != null) {
				$info["rc_life_type"] = $temp_info["rc_life_type"];
			} else {
				$add_info = $this->member_model->getMemberInfo($this->mm_idx);
				if ($add_info != null) {
					$info["rc_life_type"] = explode(",", $add_info["ma_life_type"]);
				}
			}
		}

		$data["info"] = $info;
		$this->layout->shop('/compage/recruit_write4_new', $data);
	}
	*/

	/* 사용하지 않는 함수 - recruit_write3_1로 대체됨
	# 채용공고 등록5(검토용)
	function recruit_write5_new($rc_idx = 0)
	{
		$data = [];

		# 데이터 검증및 뒤로가기 처리
		$is_check = $this->site_model->checkSiteLog("RECRUIT", "스텝4");
		if ($is_check == false) {
			$this->common->scriptReplace("/compage/index");
		}

		$mem_info = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);

		# 데이터 조회
		$info = [
			"rc_idx" => $rc_idx,
			"rc_desc" => "",
			"rc_hash" => "",
			"rc_img1" => "",
			"rc_img2" => "",
			"rc_img3" => "",
			"rc_img4" => "",
			"rc_img5" => "",
		];

		$recruit_info = $this->recruit_model->getRecruit(["rc_idx" => $rc_idx]);
		if ($rc_idx != 0 && $recruit_info == null) {
			go_location("/compage/recruit_list", "채용공고가 존재하지 않습니다.");
		}
		if ($this->mm_idx != $recruit_info["mm_idx"] && $recruit_info != null) {
			go_location("/compage/recruit_list_new", "경고! 넌 누구냐?");
		}

		if ($recruit_info != null) {
			$info["rc_desc"] = $recruit_info["rc_desc"];
			$info["rc_hash"] = $recruit_info["rc_hash"];
			$info["rc_img1"] = $recruit_info["rc_img1"];
			$info["rc_img2"] = $recruit_info["rc_img2"];
			$info["rc_img3"] = $recruit_info["rc_img3"];
			$info["rc_img4"] = $recruit_info["rc_img4"];
			$info["rc_img5"] = $recruit_info["rc_img5"];
		} else {
			$temp_info  = $this->site_model->getStepTempDataMember($this->mm_idx, "RECRUIT", "스텝5");
			if ($temp_info != null) {
				$info["rc_desc"] = $temp_info["rc_desc"];
				$info["rc_hash"] = $temp_info["rc_hash"];
				$info["rc_img1"] = $temp_info["rc_img1"];
				$info["rc_img2"] = $temp_info["rc_img2"];
				$info["rc_img3"] = $temp_info["rc_img3"];
				$info["rc_img4"] = $temp_info["rc_img4"];
				$info["rc_img5"] = $temp_info["rc_img5"];
			} else {
				$add_info = $this->member_model->getMemberInfo($this->mm_idx);
				if ($add_info != null) {
					$info["rc_desc"] = $add_info["ma_desc"];
					$info["rc_hash"] = "";
					$info["rc_img1"] = "";
					$info["rc_img2"] = "";
					$info["rc_img3"] = "";
					$info["rc_img4"] = "";
					$info["rc_img5"] = "";
				}
			}
		}

		# 데이터 리스트
		$data["info"] = $info;
		$data["mem_info"] = $mem_info;
		$this->layout->shop('/compage/recruit_write5_new', $data);
	}
	*/

	# 채용공고 미리보기(검토용)
	function recruit_view_new($rc_idx = 0)
	{
		$data = [];
		$info = $this->recruit_model->getRecruitDetail($rc_idx, "");
		$addr = $this->member_model->getAddress(["ad_type" => "RECRUIT", "mm_idx" => $info["mm_idx"], "ad_key" => $rc_idx]);
		$kakao_key = $this->setting_model->getSettingInfo(["st_group" => "카카오", "st_key" => "인증키"]);

		if ($info == null) {
			go_location("/compage/recruit_list", "이력서 정보를 조회 하지 못하였습니다.");
		}
		if ($this->mm_idx != $info["mm_idx"] && $info != null) {
			go_location("/compage/recruit_list_new", "경고! 넌 누구냐?");
		}
		# 상세 이미지 추가 : 이미지 없으면 추가이미지 생성 : 랜덤값 가져와 처리
		if ($info["rc_img1"] == "" && $info["rc_img2"] == "" && $info["rc_img3"] == "" && $info["rc_img4"] == "" && $info["rc_img5"] == "") {
			$info["rc_img99"] = getRecruitImg($info, "detail");
		} else {
			$info["rc_img99"] = "";
		}

		$data["info"] = $info;
		$data["addr"] = $addr;
		$data["kakao_key"] = $kakao_key;
		$data["mem_info"] = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
		$this->layout->shop('/compage/recruit_view_new', $data);
	}

	/* 사용하지 않는 함수 - recruit_write1_1로 대체됨
	# 채용공고 등록1
	function recruit_write1($rc_idx = 0)
	{
		$data = [];

		# 데이터 조회
		$info = [
			"rc_idx" => $rc_idx,
			"rc_name" => "",
			"rc_sdate" => "",
			"rc_edate" => "",
			"addr" => "",
			"rc_idx" => $rc_idx,
			"rc_work" => "",
			"rc_sex" => "",
			"rc_nation" => "",
			"rc_sage" => "",
			"rc_eage" => "",
		];

		$recruit_info = $this->recruit_model->getRecruit(["rc_idx" => $rc_idx]);
		if ($rc_idx != 0 && $recruit_info == null) {
			//go_location("/compage/recruit_list","채용공고가 존재하지 않습니다.");
			$this->common->scriptReplace("/compage/index");
		}
		if ($this->mm_idx != $recruit_info["mm_idx"] && $recruit_info != null) {
			go_location("/compage/recruit_list", "경고! 넌 누구냐?");
		}

		if ($recruit_info != null) {
			$info["rc_name"] = $recruit_info["rc_name"];
			$info["rc_sdate"] = get_date($recruit_info["rc_sdate"]);
			$info["rc_edate"] = get_date($recruit_info["rc_edate"]);
			$info["addr"] = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $recruit_info["rc_idx"], "ad_type" => "RECRUIT"]);
		} else {
			$temp_info  = $this->site_model->getStepTempDataMember($this->mm_idx, "RECRUIT", "스텝1");
			if ($temp_info != null) {
				$rc_sdate = "";
				$rc_edate = "";
				$arr_date = explode("~", $temp_info["rc_date"]);
				$rc_sdate = trim($arr_date[0]);
				$rc_edate = trim($arr_date[1]);

				$info["rc_name"] = $temp_info["rc_name"];
				$info["rc_sdate"] = $rc_sdate;
				$info["rc_edate"] = $rc_edate;
				$info["addr"] = [
					"ad_zipcode" => $temp_info["ad_zipcode"],
					"ad_jibun" => $temp_info["ad_jibun"],
					"ad_doro" => $temp_info["ad_doro"],
					"ad_addr" => $temp_info["ad_addr"],
					"ad_detail" => $temp_info["ad_detail"],
					"ad_gps_x" => $temp_info["ad_gps_x"],
					"ad_gps_y" => $temp_info["ad_gps_y"],
				];
			} else {
				$add_info = $this->member_model->getMemberInfo($this->mm_idx);
				$mem_addr = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $this->mm_idx, "ad_type" => "MEMBER"]);
				if ($add_info != null) {
					$info["rc_name"] = "";
					$info["rc_sdate"] = "";
					$info["rc_edate"] = "";
					$info["addr"] = $mem_addr;
				}
			}
		}

		# 데이터 리스트
		$data["info"] = $info;
		$this->layout->shop('/compage/recruit_write1', $data);
	}
	*/

	/* 사용하지 않는 함수 - recruit_write2_1로 대체됨
	# 채용공고 등록2
	function recruit_write2($rc_idx = 0)
	{
		$data = [];

		# 데이터 검증및 뒤로가기 처리
		$is_check = $this->site_model->checkSiteLog("RECRUIT", "스텝1");
		if ($is_check == false) {
			//go_location("/compage/recruit_list","데이터 가 유효하지 않습니다. 채용공고등록을 다시 진행해주세요.");
			$this->common->scriptReplace("/compage/index");
		}

		# 데이터 조회
		$info = [
			"rc_idx" => $rc_idx,
			"rc_work" => "",
			"rc_sex" => "",
			"rc_nation" => "",
			"rc_sage" => "",
			"rc_eage" => "",
		];

		$recruit_info = $this->recruit_model->getRecruit(["rc_idx" => $rc_idx]);
		if ($rc_idx != 0 && $recruit_info == null) {
			go_location("/compage/recruit_list", "채용공고가 존재하지 않습니다.");
		}
		if ($this->mm_idx != $recruit_info["mm_idx"] && $recruit_info != null) {
			go_location("/compage/recruit_list", "경고! 넌 누구냐?");
		}

		if ($recruit_info != null) {
			$info["rc_work"] = explode(",", $recruit_info["rc_work"]);
			$info["rc_sex"] = explode(",", $recruit_info["rc_sex"]);
			$info["rc_nation"] = explode(",", $recruit_info["rc_nation"]);
			$info["rc_sage"] = $recruit_info["rc_sage"];
			$info["rc_eage"] = $recruit_info["rc_eage"];
		} else {
			$temp_info  = $this->site_model->getStepTempDataMember($this->mm_idx, "RECRUIT", "스텝2");
			if ($temp_info != null) {
				$info["rc_work"] = $temp_info["rc_work"];
				$info["rc_sex"] = $temp_info["rc_sex"];
				$info["rc_nation"] = $temp_info["rc_nation"];
				$info["rc_sage"] = $temp_info["rc_sage"];
				$info["rc_eage"] = $temp_info["rc_eage"];
			} else {
				$add_info = $this->member_model->getMemberInfo($this->mm_idx);
				if ($add_info != null) {
					$info["rc_work"] = explode(",", $add_info["ma_work"]);
					$info["rc_sex"] = explode(",", $add_info["ma_sex"]);
					$info["rc_nation"] = explode(",", $add_info["ma_nation"]);
					$info["rc_sage"] = $add_info["ma_sage"];
					$info["rc_eage"] = $add_info["ma_eage"];
				}
			}
		}

		# 데이터 리스트
		$data["rc_wrok_list"]  = $this->site_model->getCodeList(["cd_grp" => "희망업무"]);
		$data["info"] = $info;
		$this->layout->shop('/compage/recruit_write2', $data);
	}
	*/

	/* 사용하지 않는 함수 - recruit_write3_1로 대체됨
	# 채용공고 등록3
	function recruit_write3($rc_idx = 0)
	{
		$data = [];

		# 데이터 검증및 뒤로가기 처리
		$is_check = $this->site_model->checkSiteLog("RECRUIT", "스텝2");
		if ($is_check == false) {
			$this->common->scriptReplace("/compage/index");
		}

		# 데이터 조회
		$info = [
			"rc_idx" => $rc_idx,
			"rc_work_type" => "",
			"rc_week_yn" => "",
			"rc_am_stime" => "",
			"rc_am_etime" => "",
			"rc_pm_stime" => "",
			"rc_pm_etime" => "",
			"rc_work_dt" => "",
			"rc_price_type" => "",
			"rc_day_price" => "",
			"rc_month_price" => "",
			"rc_week" => "",
		];

		$recruit_info = $this->recruit_model->getRecruit(["rc_idx" => $rc_idx]);
		if ($rc_idx != 0 && $recruit_info == null) {
			go_location("/compage/recruit_list", "채용공고가 존재하지 않습니다.");
		}
		if ($this->mm_idx != $recruit_info["mm_idx"] && $recruit_info != null) {
			go_location("/compage/recruit_list", "경고! 넌 누구냐?");
		}

		if ($recruit_info != null) {
			$info["rc_work_type"] = explode(",", $recruit_info["rc_work_type"]);
			$info["rc_week_yn"] = $recruit_info["rc_week_yn"];
			$info["rc_am_stime"] = $recruit_info["rc_am_stime"];
			$info["rc_am_etime"] = $recruit_info["rc_am_etime"];
			$info["rc_pm_stime"] = $recruit_info["rc_pm_stime"];
			$info["rc_pm_etime"] = $recruit_info["rc_pm_etime"];
			$info["rc_work_dt"] = $recruit_info["rc_work_dt"];
			$info["rc_price_type"] = $recruit_info["rc_price_type"];
			$info["rc_price_rep"] = $recruit_info["rc_price_rep"];
			$info["rc_price_pay"] = $recruit_info["rc_price_pay"];
			$info["rc_day_price"] = $recruit_info["rc_day_price"];
			$info["rc_week_price"] = $recruit_info["rc_week_price"];
			$info["rc_month_price"] = $recruit_info["rc_month_price"];
			$info["rc_week"] = explode(",", $recruit_info["rc_week"]);
		} else {
			$temp_info  = $this->site_model->getStepTempDataMember($this->mm_idx, "RECRUIT", "스텝3");
			if ($temp_info != null) {
				$info["rc_work_type"] = $temp_info["rc_work_type"];
				$info["rc_week_yn"] = $temp_info["rc_week_yn"];
				$info["rc_am_stime"] = $temp_info["rc_am_stime"];
				$info["rc_am_etime"] = $temp_info["rc_am_etime"];
				$info["rc_pm_stime"] = $temp_info["rc_pm_stime"];
				$info["rc_pm_etime"] = $temp_info["rc_pm_etime"];
				$info["rc_work_dt"] = $temp_info["rc_work_dt"];
				$info["rc_price_type"] = $temp_info["rc_price_type"];
				$info["rc_day_price"] = $temp_info["rc_day_price"];
				$info["rc_month_price"] = $temp_info["rc_month_price"];
				$info["rc_week"] = $temp_info["rc_week"];
			} else {
				$add_info = $this->member_model->getMemberInfo($this->mm_idx);
				if ($add_info != null) {
					$info["rc_work_type"] = explode(",", $add_info["ma_work_type"]);
					$info["rc_week_yn"] = $add_info["ma_week_yn"];
					$info["rc_am_stime"] = "";
					$info["rc_am_etime"] = "";
					$info["rc_pm_stime"] = "";
					$info["rc_pm_etime"] = "";
					$info["rc_work_dt"] = "";
					$info["rc_price_type"] = explode(",", $add_info["ma_price_type"]);
					$info["rc_day_price"] = "";
					$info["rc_month_price"] = "";
					$info["rc_week"] = explode(",", $add_info["ma_week"]);
				}
			}
		}

		# 데이터 리스트
		$data["info"] = $info;
		$data["rc_price_type_list"]  = $this->site_model->getCodeList(["cd_grp" => "희망급여"]);
		$data["rc_work_type_list"]  = $this->site_model->getCodeList(["cd_grp" => "근무형태"]);
		$data["rc_week_list"]  = $this->site_model->getCodeList(["cd_grp" => "근무요일"]);
		$this->layout->shop('/compage/recruit_write3', $data);
	}
	*/

	/* 사용하지 않는 함수 - recruit_write2_1로 대체됨
	# 채용공고 등록4
	function recruit_write4($rc_idx = 0)
	{
		$data = [];

		# 데이터 검증및 뒤로가기 처리
		$is_check = $this->site_model->checkSiteLog("RECRUIT", "스텝3");
		if ($is_check == false) {
			$this->common->scriptReplace("/compage/index");
		}

		# 데이터 조회
		$info = [
			"rc_idx" => $rc_idx,
			"rc_life_type" => ""
		];

		$recruit_info = $this->recruit_model->getRecruit(["rc_idx" => $rc_idx]);
		if ($rc_idx != 0 && $recruit_info == null) {
			go_location("/compage/recruit_list", "채용공고가 존재하지 않습니다.");
		}
		if ($this->mm_idx != $recruit_info["mm_idx"] && $recruit_info != null) {
			go_location("/compage/recruit_list", "경고! 넌 누구냐?");
		}

		if ($recruit_info != null) {
			$info["rc_life_type"] = explode(",", $recruit_info["rc_life_type"]);
		} else {
			$temp_info  = $this->site_model->getStepTempDataMember($this->mm_idx, "RECRUIT", "스텝4");
			if ($temp_info != null) {
				$info["rc_life_type"] = $temp_info["rc_life_type"];
			} else {
				$add_info = $this->member_model->getMemberInfo($this->mm_idx);
				if ($add_info != null) {
					$info["rc_life_type"] = explode(",", $add_info["ma_life_type"]);
				}
			}
		}

		$data["info"] = $info;
		$this->layout->shop('/compage/recruit_write4', $data);
	}
	*/

	/* 사용하지 않는 함수 - recruit_write3_1로 대체됨
	# 채용공고 등록5
	function recruit_write5($rc_idx = 0)
	{
		$data = [];

		# 데이터 검증및 뒤로가기 처리
		$is_check = $this->site_model->checkSiteLog("RECRUIT", "스텝4");
		if ($is_check == false) {
			$this->common->scriptReplace("/compage/index");
		}

		$mem_info = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);

		# 데이터 조회
		$info = [
			"rc_idx" => $rc_idx,
			"rc_desc" => "",
			"rc_hash" => "",
			"rc_img1" => "",
			"rc_img2" => "",
			"rc_img3" => "",
			"rc_img4" => "",
			"rc_img5" => "",
		];

		$recruit_info = $this->recruit_model->getRecruit(["rc_idx" => $rc_idx]);
		if ($rc_idx != 0 && $recruit_info == null) {
			go_location("/compage/recruit_list", "채용공고가 존재하지 않습니다.");
		}
		if ($this->mm_idx != $recruit_info["mm_idx"] && $recruit_info != null) {
			go_location("/compage/recruit_list", "경고! 넌 누구냐?");
		}

		if ($recruit_info != null) {
			$info["rc_desc"] = $recruit_info["rc_desc"];
			$info["rc_hash"] = $recruit_info["rc_hash"];
			$info["rc_img1"] = $recruit_info["rc_img1"];
			$info["rc_img2"] = $recruit_info["rc_img2"];
			$info["rc_img3"] = $recruit_info["rc_img3"];
			$info["rc_img4"] = $recruit_info["rc_img4"];
			$info["rc_img5"] = $recruit_info["rc_img5"];
		} else {
			$temp_info  = $this->site_model->getStepTempDataMember($this->mm_idx, "RECRUIT", "스텝5");
			if ($temp_info != null) {
				$info["rc_desc"] = $temp_info["rc_desc"];
				$info["rc_hash"] = $temp_info["rc_hash"];
				$info["rc_img1"] = $temp_info["rc_img1"];
				$info["rc_img2"] = $temp_info["rc_img2"];
				$info["rc_img3"] = $temp_info["rc_img3"];
				$info["rc_img4"] = $temp_info["rc_img4"];
				$info["rc_img5"] = $temp_info["rc_img5"];
			} else {
				$add_info = $this->member_model->getMemberInfo($this->mm_idx);
				if ($add_info != null) {
					$info["rc_desc"] = $add_info["ma_desc"];
					$info["rc_hash"] = "";
					$info["rc_img1"] = "";
					$info["rc_img2"] = "";
					$info["rc_img3"] = "";
					$info["rc_img4"] = "";
					$info["rc_img5"] = "";
				}
			}
		}

		# 데이터 리스트
		$data["info"] = $info;
		$data["mem_info"] = $mem_info;
		$this->layout->shop('/compage/recruit_write5', $data);
	}
	*/

	# 채용공고 등록1_1
	function recruit_write1_1($rc_idx = 0)
	{
		// 작성 페이지 진입(미리보기 복귀 포함) 때 임시 사진의 청소 타이머를 다시 시작
			$this->common->touch_recruit_temp($this->mm_idx);

			// query string에서도 rc_idx 수신 (미리보기에서 돌아올 때 ?rc_idx= 형식 대응)
		if ($rc_idx == 0 && $this->input->get('rc_idx')) {
			$rc_idx = intval($this->input->get('rc_idx'));
		}

		// 복사 모드 체크 (true면 복사본으로 새로 생성)
		$copy_mode = $this->input->get('gbn') === 'copy';

		$data = [];

		# 데이터 조회
		$info = [
			"rc_idx" => $copy_mode ? 0 : $rc_idx,
			"rc_name" => "",
			"rc_sdate" => "",
			"rc_edate" => "",
			"addr" => "",
			"expose_addr1" => null,
			"expose_addr2" => null,
			"rc_work" => "",
			"rc_work_type" => "",
			"rc_work_negotiation" => "Y",
			"rc_am_stime" => "",
			"rc_am_etime" => "",
			"rc_pm_stime" => "",
			"rc_pm_etime" => "",
			"rc_price_type_main" => "",
			"rc_price_amount" => "",
			"rc_price_possible" => "",
			"rc_price_daily" => "",
			"rc_price_weekly" => "",
			"rc_price_monthly" => "",
			"rc_desc" => "",
			"rc_hash" => "",
			"rc_life_type" => [],
			"rc_day" => [],
			"rc_day_all" => "",
			"rc_sex" => [],
			"rc_sex_all" => "",
			"rc_nation" => [],
			"rc_nation_all" => "",
			"rc_sage" => "",
			"rc_eage" => "",
			"rc_age_all" => "",
			"rc_img1" => "",
			"rc_thumb" => "", // 목록 썸네일용 md 변형 URL
			"rc_img2" => "",
			"rc_img3" => "",
			"rc_img4" => "",
			"rc_detail_img1" => "",
			"rc_detail_img2" => "",
			"rc_detail_img3" => "",
		];

		$recruit_info = $this->recruit_model->getRecruit(["rc_idx" => $rc_idx]);
		if ($rc_idx != 0 && $recruit_info == null) {
			$this->common->scriptReplace("/compage/index");
		}
		if ($this->mm_idx != $recruit_info["mm_idx"] && $recruit_info != null) {
			go_location("/compage/recruit_list", "경고! 넌 누구냐?");
		}

		// rc_idx가 0이 아닐 때만 DB 데이터를 info에 로드 (기존 공고 수정 + 복사 모드)
		if ($recruit_info != null && $rc_idx != 0) {
			$info["rc_name"] = $recruit_info["rc_name"];
			// 복사 모드(재등록)에서는 날짜를 초기화하기 위해 빈 값으로 유지, 일반 수정에서만 기존 값 사용
			if (!$copy_mode) {
				$info["rc_sdate"] = get_date($recruit_info["rc_sdate"]);
				$info["rc_edate"] = get_date($recruit_info["rc_edate"]);
			}
			$info["addr"] = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $recruit_info["rc_idx"], "ad_type" => "RECRUIT"]);
			$info["expose_addr1"] = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $recruit_info["rc_idx"], "ad_type" => "RECRUIT_EXPOSE_1"]);
			$info["expose_addr2"] = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $recruit_info["rc_idx"], "ad_type" => "RECRUIT_EXPOSE_2"]);
			$info["rc_work"] = explode(",", $recruit_info["rc_work"]);
			$info["rc_work_type"] = explode(",", $recruit_info["rc_work_type"]);
			$info["rc_work_negotiation"] = isset($recruit_info["rc_work_negotiation"]) ? $recruit_info["rc_work_negotiation"] : "";
			$info["rc_am_stime"] = isset($recruit_info["rc_am_stime"]) ? $recruit_info["rc_am_stime"] : "";
			$info["rc_am_etime"] = isset($recruit_info["rc_am_etime"]) ? $recruit_info["rc_am_etime"] : "";
			$info["rc_pm_stime"] = isset($recruit_info["rc_pm_stime"]) ? $recruit_info["rc_pm_stime"] : "";
			$info["rc_pm_etime"] = isset($recruit_info["rc_pm_etime"]) ? $recruit_info["rc_pm_etime"] : "";

			// 급여형태 정보 변환: DB 필드(rc_price_rep, rc_price_pay, rc_price_type)를 폼 필드(rc_price_type_main, rc_price_amount, rc_price_possible)로 변환
			// 급여협의 처리: rc_price_type이 "급여협의"이거나 rc_price_rep이 "협의"/"급여협의"인 경우
			$is_negotiation = false;
			if (isset($recruit_info["rc_price_type"]) && $recruit_info["rc_price_type"] == "급여협의") {
				$is_negotiation = true;
			} else if (isset($recruit_info["rc_price_rep"]) && ($recruit_info["rc_price_rep"] == "협의" || $recruit_info["rc_price_rep"] == "급여협의")) {
				$is_negotiation = true;
			}

			if ($is_negotiation) {
				// 급여협의인 경우
				$info["rc_price_type_main"] = "급여협의";
				$info["rc_price_amount"] = "";
				$info["rc_price_possible"] = "";
			} else {
				// 급여협의가 아닌 경우
				// rc_price_rep가 있으면 우선 사용, 없으면 rc_price_type에서 첫 번째 값 추출
				if (isset($recruit_info["rc_price_rep"]) && $recruit_info["rc_price_rep"] != "") {
					$info["rc_price_type_main"] = $recruit_info["rc_price_rep"];
				} else if (isset($recruit_info["rc_price_type"]) && $recruit_info["rc_price_type"] != "") {
					// rc_price_type에서 첫 번째 값 추출 (예: "시급,일급" → "시급")
					$price_type_parts = explode(",", $recruit_info["rc_price_type"]);
					$info["rc_price_type_main"] = trim($price_type_parts[0]);
				} else {
					$info["rc_price_type_main"] = "";
				}

				// 급여 금액: rc_price_pay 사용
				$info["rc_price_amount"] = isset($recruit_info["rc_price_pay"]) && $recruit_info["rc_price_pay"] > 0 ? $recruit_info["rc_price_pay"] : "";

				// rc_price_possible: rc_price_type에서 서브 타입 파싱 (예: "시급,일급" → "일급가능")
				$info["rc_price_possible"] = "";
				if (isset($recruit_info["rc_price_type"]) && $recruit_info["rc_price_type"] != "" && $recruit_info["rc_price_type"] != "급여협의") {
					$price_type_parts = explode(",", $recruit_info["rc_price_type"]);
					if (count($price_type_parts) > 1) {
						// 서브 타입이 있는 경우 (예: "시급,일급")
						$sub_type = trim($price_type_parts[1]);
						$info["rc_price_possible"] = $sub_type . "가능"; // "일급" → "일급가능"
					}
				}
			}

			$info["rc_price_daily"] = isset($recruit_info["rc_price_daily"]) ? $recruit_info["rc_price_daily"] : "";
			$info["rc_price_weekly"] = isset($recruit_info["rc_price_weekly"]) ? $recruit_info["rc_price_weekly"] : "";
			$info["rc_price_monthly"] = isset($recruit_info["rc_price_monthly"]) ? $recruit_info["rc_price_monthly"] : "";

			// 추가 정보 로드
			$info["rc_desc"] = isset($recruit_info["rc_desc"]) ? $recruit_info["rc_desc"] : "";
			$info["rc_hash"] = isset($recruit_info["rc_hash"]) ? $recruit_info["rc_hash"] : "";
			$info["rc_life_type"] = isset($recruit_info["rc_life_type"]) && $recruit_info["rc_life_type"] != "" ? array_map('trim', explode(",", $recruit_info["rc_life_type"])) : [];
			// rc_day는 rc_week 필드에 저장되므로 rc_week에서 로드
			$info["rc_day"] = isset($recruit_info["rc_week"]) && $recruit_info["rc_week"] != "" ? array_map('trim', explode(",", $recruit_info["rc_week"])) : [];
			$info["rc_day_all"] = isset($recruit_info["rc_day_all"]) ? $recruit_info["rc_day_all"] : "";
			$info["rc_sex"] = isset($recruit_info["rc_sex"]) && $recruit_info["rc_sex"] != "" ? array_map('trim', explode(",", $recruit_info["rc_sex"])) : [];
			$info["rc_sex_all"] = isset($recruit_info["rc_sex_all"]) ? $recruit_info["rc_sex_all"] : "";
			$info["rc_nation"] = isset($recruit_info["rc_nation"]) && $recruit_info["rc_nation"] != "" ? array_map('trim', explode(",", $recruit_info["rc_nation"])) : [];
			$info["rc_nation_all"] = isset($recruit_info["rc_nation_all"]) ? $recruit_info["rc_nation_all"] : "";
			$info["rc_sage"] = isset($recruit_info["rc_sage"]) ? $recruit_info["rc_sage"] : "";
			$info["rc_eage"] = isset($recruit_info["rc_eage"]) ? $recruit_info["rc_eage"] : "";
			// rc_age_all은 DB 컬럼이 없으므로 rc_sage/rc_eage가 모두 비어 있으면 "나이무관"으로 판단 (compage_proc 저장 규칙과 동일)
			$info["rc_age_all"] = (empty($info["rc_sage"]) && empty($info["rc_eage"])) ? "Y" : "";
			$info["rc_img1"] = isset($recruit_info["rc_img1"]) ? $recruit_info["rc_img1"] : "";
			$info["rc_thumb"] = isset($recruit_info["rc_thumb"]) ? $recruit_info["rc_thumb"] : "";
			$info["rc_img2"] = isset($recruit_info["rc_img2"]) ? $recruit_info["rc_img2"] : "";
			$info["rc_img3"] = isset($recruit_info["rc_img3"]) ? $recruit_info["rc_img3"] : "";
			$info["rc_img4"] = isset($recruit_info["rc_img4"]) ? $recruit_info["rc_img4"] : "";
			$info["rc_detail_img1"] = isset($recruit_info["rc_detail_img1"]) ? $recruit_info["rc_detail_img1"] : "";
			$info["rc_detail_img2"] = isset($recruit_info["rc_detail_img2"]) ? $recruit_info["rc_detail_img2"] : "";
			$info["rc_detail_img3"] = isset($recruit_info["rc_detail_img3"]) ? $recruit_info["rc_detail_img3"] : "";
		} else if ($rc_idx != 0) {  // 신규 작성이 아닐 때만 (기존 공고 스텝 이동)
			$temp_info  = $this->site_model->getStepTempDataMember($this->mm_idx, "RECRUIT", "스텝1");
			if ($temp_info != null) {
				$rc_sdate = "";
				$rc_edate = "";
				if (isset($temp_info["rc_sdate"]) && isset($temp_info["rc_edate"])) {
					$rc_sdate = get_date($temp_info["rc_sdate"]);
					$rc_edate = get_date($temp_info["rc_edate"]);
				} else if (isset($temp_info["rc_date"])) {
					$arr_date = explode("~", $temp_info["rc_date"]);
					$rc_sdate = trim($arr_date[0]);
					$rc_edate = isset($arr_date[1]) ? trim($arr_date[1]) : "";
				}

				$info["rc_name"] = isset($temp_info["rc_name"]) ? $temp_info["rc_name"] : "";
				$info["rc_sdate"] = $rc_sdate;
				$info["rc_edate"] = $rc_edate;
				$info["addr"] = [
					"ad_zipcode" => isset($temp_info["ad_zipcode"]) ? $temp_info["ad_zipcode"] : "",
					"ad_jibun" => isset($temp_info["ad_jibun"]) ? $temp_info["ad_jibun"] : "",
					"ad_doro" => isset($temp_info["ad_doro"]) ? $temp_info["ad_doro"] : "",
					"ad_addr" => isset($temp_info["ad_addr"]) ? $temp_info["ad_addr"] : "",
					"ad_detail" => isset($temp_info["ad_detail"]) ? $temp_info["ad_detail"] : "",
					"ad_gps_x" => isset($temp_info["ad_gps_x"]) ? $temp_info["ad_gps_x"] : "",
					"ad_gps_y" => isset($temp_info["ad_gps_y"]) ? $temp_info["ad_gps_y"] : "",
					"ad_bcode" => $temp_info["ad_bcode"] ?? "",
				];
				// 공고노출지역 1 복원
				$info["expose_addr1"] = null;
				if (isset($temp_info["expose_addr1_addr"]) && $temp_info["expose_addr1_addr"] !== "") {
					$info["expose_addr1"] = [
						"ad_zipcode" => isset($temp_info["expose_addr1_zipcode"]) ? $temp_info["expose_addr1_zipcode"] : "",
						"ad_jibun" => isset($temp_info["expose_addr1_jibun"]) ? $temp_info["expose_addr1_jibun"] : "",
						"ad_doro" => isset($temp_info["expose_addr1_doro_val"]) ? $temp_info["expose_addr1_doro_val"] : "",
						"ad_addr" => isset($temp_info["expose_addr1_addr"]) ? $temp_info["expose_addr1_addr"] : "",
						"ad_gps_x" => isset($temp_info["expose_addr1_gps_x"]) ? $temp_info["expose_addr1_gps_x"] : "",
						"ad_gps_y" => isset($temp_info["expose_addr1_gps_y"]) ? $temp_info["expose_addr1_gps_y"] : "",
						"ad_bcode" => $temp_info["expose_addr1_bcode"] ?? "",
					];
				}
				// 공고노출지역 2 복원
				$info["expose_addr2"] = null;
				if (isset($temp_info["expose_addr2_addr"]) && $temp_info["expose_addr2_addr"] !== "") {
					$info["expose_addr2"] = [
						"ad_zipcode" => isset($temp_info["expose_addr2_zipcode"]) ? $temp_info["expose_addr2_zipcode"] : "",
						"ad_jibun" => isset($temp_info["expose_addr2_jibun"]) ? $temp_info["expose_addr2_jibun"] : "",
						"ad_doro" => isset($temp_info["expose_addr2_doro_val"]) ? $temp_info["expose_addr2_doro_val"] : "",
						"ad_addr" => isset($temp_info["expose_addr2_addr"]) ? $temp_info["expose_addr2_addr"] : "",
						"ad_gps_x" => isset($temp_info["expose_addr2_gps_x"]) ? $temp_info["expose_addr2_gps_x"] : "",
						"ad_gps_y" => isset($temp_info["expose_addr2_gps_y"]) ? $temp_info["expose_addr2_gps_y"] : "",
						"ad_bcode" => $temp_info["expose_addr2_bcode"] ?? "",
					];
				}
				$info["rc_work"] = isset($temp_info["rc_work"]) && is_array($temp_info["rc_work"]) ? $temp_info["rc_work"] : (isset($temp_info["rc_work"]) ? explode(",", $temp_info["rc_work"]) : []);
				$info["rc_work_type"] = isset($temp_info["rc_work_type"]) && is_array($temp_info["rc_work_type"]) ? $temp_info["rc_work_type"] : (isset($temp_info["rc_work_type"]) ? explode(",", $temp_info["rc_work_type"]) : []);
				$info["rc_work_negotiation"] = isset($temp_info["rc_work_negotiation"]) ? $temp_info["rc_work_negotiation"] : "";
				$info["rc_price_type_main"] = isset($temp_info["rc_price_type_main"]) ? $temp_info["rc_price_type_main"] : "";
				$info["rc_price_amount"] = isset($temp_info["rc_price_amount"]) ? $temp_info["rc_price_amount"] : "";
				$info["rc_price_possible"] = isset($temp_info["rc_price_possible"]) ? $temp_info["rc_price_possible"] : "";
				$info["rc_price_daily"] = isset($temp_info["rc_price_daily"]) ? $temp_info["rc_price_daily"] : "";
				$info["rc_price_weekly"] = isset($temp_info["rc_price_weekly"]) ? $temp_info["rc_price_weekly"] : "";
				$info["rc_price_monthly"] = isset($temp_info["rc_price_monthly"]) ? $temp_info["rc_price_monthly"] : "";
				$info["rc_desc"] = isset($temp_info["rc_desc"]) ? $temp_info["rc_desc"] : "";
				$info["rc_hash"] = isset($temp_info["rc_hash"]) ? $temp_info["rc_hash"] : "";
				$info["rc_detail_img1"] = isset($temp_info["rc_detail_img1"]) ? $temp_info["rc_detail_img1"] : "";
				$info["rc_detail_img2"] = isset($temp_info["rc_detail_img2"]) ? $temp_info["rc_detail_img2"] : "";
				$info["rc_detail_img3"] = isset($temp_info["rc_detail_img3"]) ? $temp_info["rc_detail_img3"] : "";
				$info["rc_life_type"] = isset($temp_info["rc_life_type"]) && is_array($temp_info["rc_life_type"]) ? $temp_info["rc_life_type"] : (isset($temp_info["rc_life_type"]) ? array_map('trim', explode(",", $temp_info["rc_life_type"])) : []);
				$info["rc_day"] = isset($temp_info["rc_day"]) && is_array($temp_info["rc_day"]) ? $temp_info["rc_day"] : (isset($temp_info["rc_day"]) ? array_map('trim', explode(",", $temp_info["rc_day"])) : []);
				$info["rc_day_all"] = isset($temp_info["rc_day_all"]) ? $temp_info["rc_day_all"] : "";
				$info["rc_sex"] = isset($temp_info["rc_sex"]) && is_array($temp_info["rc_sex"]) ? $temp_info["rc_sex"] : (isset($temp_info["rc_sex"]) ? array_map('trim', explode(",", $temp_info["rc_sex"])) : []);
				$info["rc_sex_all"] = isset($temp_info["rc_sex_all"]) ? $temp_info["rc_sex_all"] : "";
				$info["rc_nation"] = isset($temp_info["rc_nation"]) && is_array($temp_info["rc_nation"]) ? $temp_info["rc_nation"] : (isset($temp_info["rc_nation"]) ? array_map('trim', explode(",", $temp_info["rc_nation"])) : []);
				$info["rc_nation_all"] = isset($temp_info["rc_nation_all"]) ? $temp_info["rc_nation_all"] : "";
				$info["rc_sage"] = isset($temp_info["rc_sage"]) ? $temp_info["rc_sage"] : "";
				$info["rc_eage"] = isset($temp_info["rc_eage"]) ? $temp_info["rc_eage"] : "";
				$info["rc_age_all"] = (empty($info["rc_sage"]) && empty($info["rc_eage"])) ? "Y" : "";
			} else {
				$add_info = $this->member_model->getMemberInfo($this->mm_idx);
				$mem_addr = $this->member_model->getAddress(["mm_idx" => $this->mm_idx, "ad_key" => $this->mm_idx, "ad_type" => "MEMBER"]);
				if ($add_info != null) {
					$info["rc_name"] = "";
					$info["rc_sdate"] = "";
					$info["rc_edate"] = "";
					$info["addr"] = $mem_addr;
				}
			}
		}

		# 데이터 리스트
		$data["rc_wrok_list"]  = $this->site_model->getCodeList(["cd_grp" => "희망업무"]);
		$data["orig_rc_idx"] = $rc_idx;
		$data["gbn"] = $this->input->get('gbn');
		$data["info"] = $info;
		$data["mem_info"] = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
		# 노출지역 좌표·법정동코드 조회용 카카오 지도 SDK 키
		$data["kakao_key"] = $this->setting_model->getSettingInfo(["st_group" => "카카오", "st_key" => "인증키"]);
		$this->layout->shop('/compage/recruit_write1_1', $data);
	}

	# 채용공고 등록2_1
	function recruit_write2_1($rc_idx = 0)
	{
		$data = [];

		# 데이터 검증및 뒤로가기 처리
		$is_check = $this->site_model->checkSiteLog("RECRUIT", "스텝1");
		if ($is_check == false) {
			$this->common->scriptReplace("/compage/index");
		}

		# 데이터 조회
		$info = [
			"rc_idx" => $rc_idx,
			"rc_life_type" => "",
		];

		$recruit_info = $this->recruit_model->getRecruit(["rc_idx" => $rc_idx]);
		if ($rc_idx != 0 && $recruit_info == null) {
			go_location("/compage/recruit_list", "채용공고가 존재하지 않습니다.");
		}
		if ($this->mm_idx != $recruit_info["mm_idx"] && $recruit_info != null) {
			go_location("/compage/recruit_list", "경고! 넌 누구냐?");
		}

		if ($recruit_info != null) {
			$info["rc_life_type"] = explode(",", $recruit_info["rc_life_type"]);
		} else {
			$temp_info  = $this->site_model->getStepTempDataMember($this->mm_idx, "RECRUIT", "스텝2");
			if ($temp_info != null) {
				$info["rc_life_type"] = isset($temp_info["rc_life_type"]) && is_array($temp_info["rc_life_type"]) ? $temp_info["rc_life_type"] : (isset($temp_info["rc_life_type"]) ? explode(",", $temp_info["rc_life_type"]) : []);
			}
		}

		# 데이터 리스트
		$data["info"] = $info;
		$this->layout->shop('/compage/recruit_write2_1', $data);
	}

	# 채용공고 등록3_1
	function recruit_write3_1($rc_idx = 0)
	{
		$data = [];

		# 데이터 검증및 뒤로가기 처리
		$is_check = $this->site_model->checkSiteLog("RECRUIT", "스텝2");
		if ($is_check == false) {
			$this->common->scriptReplace("/compage/index");
		}

		# 데이터 조회
		$info = [
			"rc_idx" => $rc_idx,
			"rc_desc" => "",
			"rc_hash" => "",
			"rc_sdate" => "",
			"rc_edate" => "",
			"rc_sex" => "",
			"rc_sex_all" => "",
			"rc_nation" => "",
			"rc_nation_all" => "",
			"rc_sage" => "",
			"rc_eage" => "",
			"rc_age_all" => "",
			"rc_img1" => "",
			"rc_img2" => "",
			"rc_img3" => "",
			"rc_img4" => "",
		];

		$recruit_info = $this->recruit_model->getRecruit(["rc_idx" => $rc_idx]);
		if ($rc_idx != 0 && $recruit_info == null) {
			go_location("/compage/recruit_list", "채용공고가 존재하지 않습니다.");
		}
		if ($this->mm_idx != $recruit_info["mm_idx"] && $recruit_info != null) {
			go_location("/compage/recruit_list", "경고! 넌 누구냐?");
		}

		if ($recruit_info != null) {
			$info["rc_desc"] = $recruit_info["rc_desc"];
			$info["rc_hash"] = $recruit_info["rc_hash"];
			$info["rc_sdate"] = get_date($recruit_info["rc_sdate"]);
			$info["rc_edate"] = get_date($recruit_info["rc_edate"]);
			$info["rc_sex"] = explode(",", $recruit_info["rc_sex"]);
			$info["rc_sex_all"] = isset($recruit_info["rc_sex_all"]) ? $recruit_info["rc_sex_all"] : "";
			$info["rc_nation"] = explode(",", $recruit_info["rc_nation"]);
			$info["rc_nation_all"] = isset($recruit_info["rc_nation_all"]) ? $recruit_info["rc_nation_all"] : "";
			$info["rc_sage"] = $recruit_info["rc_sage"];
			$info["rc_eage"] = $recruit_info["rc_eage"];
			$info["rc_age_all"] = (empty($info["rc_sage"]) && empty($info["rc_eage"])) ? "Y" : "";
			$info["rc_img1"] = $recruit_info["rc_img1"];
			$info["rc_img2"] = $recruit_info["rc_img2"];
			$info["rc_img3"] = $recruit_info["rc_img3"];
			$info["rc_img4"] = $recruit_info["rc_img4"];
		} else {
			$temp_info  = $this->site_model->getStepTempDataMember($this->mm_idx, "RECRUIT", "스텝3");
			if ($temp_info != null) {
				$info["rc_desc"] = isset($temp_info["rc_desc"]) ? $temp_info["rc_desc"] : "";
				$info["rc_hash"] = isset($temp_info["rc_hash"]) ? $temp_info["rc_hash"] : "";
				if (isset($temp_info["rc_sdate"]) && isset($temp_info["rc_edate"])) {
					$info["rc_sdate"] = get_date($temp_info["rc_sdate"]);
					$info["rc_edate"] = get_date($temp_info["rc_edate"]);
				} else {
					$info["rc_sdate"] = "";
					$info["rc_edate"] = "";
				}
				$info["rc_sex"] = isset($temp_info["rc_sex"]) && is_array($temp_info["rc_sex"]) ? $temp_info["rc_sex"] : (isset($temp_info["rc_sex"]) ? explode(",", $temp_info["rc_sex"]) : []);
				$info["rc_sex_all"] = isset($temp_info["rc_sex_all"]) ? $temp_info["rc_sex_all"] : "";
				$info["rc_nation"] = isset($temp_info["rc_nation"]) && is_array($temp_info["rc_nation"]) ? $temp_info["rc_nation"] : (isset($temp_info["rc_nation"]) ? explode(",", $temp_info["rc_nation"]) : []);
				$info["rc_nation_all"] = isset($temp_info["rc_nation_all"]) ? $temp_info["rc_nation_all"] : "";
				$info["rc_sage"] = isset($temp_info["rc_sage"]) ? $temp_info["rc_sage"] : "";
				$info["rc_eage"] = isset($temp_info["rc_eage"]) ? $temp_info["rc_eage"] : "";
				$info["rc_age_all"] = (empty($info["rc_sage"]) && empty($info["rc_eage"])) ? "Y" : "";
				$info["rc_img1"] = isset($temp_info["rc_img1"]) ? $temp_info["rc_img1"] : "";
				$info["rc_img2"] = isset($temp_info["rc_img2"]) ? $temp_info["rc_img2"] : "";
				$info["rc_img3"] = isset($temp_info["rc_img3"]) ? $temp_info["rc_img3"] : "";
				$info["rc_img4"] = isset($temp_info["rc_img4"]) ? $temp_info["rc_img4"] : "";
			}
		}

		# 데이터 리스트
		$data["info"] = $info;
		$this->layout->shop('/compage/recruit_write3_1', $data);
	}

	# 채용공고 미리보기
	function recruit_view($rc_idx = 0)
	{
		$data = [];
		$info = $this->recruit_model->getRecruitDetail($rc_idx, "");
		$addr = $this->member_model->getAddress(["ad_type" => "RECRUIT", "mm_idx" => $info["mm_idx"], "ad_key" => $rc_idx]);
		$kakao_key = $this->setting_model->getSettingInfo(["st_group" => "카카오", "st_key" => "인증키"]);

		if ($info == null) {
			go_location("/compage/recruit_list", "이력서 정보를 조회 하지 못하였습니다.");
		}
		if ($this->mm_idx != $info["mm_idx"] && $info != null) {
			go_location("/compage/recruit_list", "경고! 넌 누구냐?");
		}
		# 상세 이미지 추가 : 이미지 없으면 추가이미지 생성 : 랜덤값 가져와 처리
		if ($info["rc_img1"] == "" && $info["rc_img2"] == "" && $info["rc_img3"] == "" && $info["rc_img4"] == "" && $info["rc_img5"] == "") {
			$info["rc_img99"] = getRecruitImg($info, "detail");
		} else {
			$info["rc_img99"] = "";
		}

		// 웹 중국어 페이지: 공고명·해시태그·상세내용을 자동번역문으로 (한국어 페이지면 원문 그대로)
		$info = translate_row($info, array("rc_name" => "T", "rc_hash" => "T", "rc_desc" => "H"));

		$data["info"] = $info;
		$data["addr"] = $addr;
		$data["kakao_key"] = $kakao_key;
		$data["mem_info"] = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
		// 기간 안의 광고(종류 무관)가 있으면 재등록 버튼을 숨긴다 (뷰에서 사용)
		$data["has_active_ad"] = $this->recruit_model->hasActiveRecruitAd($rc_idx);
		// 희망나이: DB에 "0"으로 저장된 나이무관 값을 빈 값으로 정규화 (뷰의 무관 판정 기준과 맞춤)
			foreach (["rc_sage", "rc_eage"] as $age_key) {
				if (trim((string) $data["info"][$age_key]) === "0") {
					$data["info"][$age_key] = "";
				}
			}
			$this->layout->shop('/compage/recruit_view', $data);
	}

	# 관심인재
	function bookmark_person1_new()
	{
		$data = [];

		$params = [
			"pagesize" => 200,
			"page" => 1,
			"mm_idx" => $this->mm_idx,
		];
		$result = $this->member_model->getBookMarkResumeList($params);

		$data["list"] = $result["list"];
		$data["count"] = $result["count"];
		$this->layout->shop('/compage/bookmark_person1_new', $data);
	}

	# 관심인재
	function bookmark_person1()
	{
		$data = [];

		//데이터 설정
		$params = [
			"pagesize" => 200,
			"page" => 1,
			"mm_idx" => $this->mm_idx,
		];
		$result = $this->member_model->getBookMarkResumeList($params);

		$data["list"] = $result["list"];
		$data["count"] = $result["count"];
		$data["list"] = translate_rows($data["list"], array('ru_name' => 'T'));
		$data["recruit_list"] = $this->member_model->getRecruitActaiveListAll($this->mm_idx);
		$this->layout->shop('/compage/bookmark_person1', $data);
	}

	# 공고지원 인재
	function bookmark_person2($gbn = "")
	{
		$data = [];
		//if($gbn==null) $gbn="";
		//데이터 설정
		$params = [
			"pagesize" => 200,
			"page" => 1,
			"mm_idx" => $this->mm_idx,
			"gbn" => $gbn
		];
		$result = $this->member_model->getBookMarkRequestResumeList($params);

		$data["list"] = $result["list"];
		$data["count"] = $result["count"];
		$this->layout->shop('/compage/bookmark_person2', $data);
	}

	# 제안보낸 인재
	function bookmark_person3($gbn = "")
	{
		$data = [];
		//if($gbn==null) $gbn="";
		//데이터 설정
		$params = [
			"pagesize" => 200,
			"page" => 1,
			"mm_idx" => $this->mm_idx,
			"gbn" => $gbn
		];
		//$result = $this->member_model->getBookMarkRequestResumeList($params);
		$result = $this->member_model->getRequestRecruitList2($params);

		$data["list"] = $result["list"];
		$data["count"] = $result["count"];
		$this->layout->shop('/compage/bookmark_person3', $data);
	}

	# 면점자 리스트
	function interv_list()
	{
		$data = [];

		//데이터 설정
		$params = [
			"mm_idx" => $this->mm_idx,
		];
		$result = $this->common_model->getInterviewList($params);

		$data["result_list"] = $result;
		$this->layout->shop('/compage/interv_list', $data);
	}

	# 면점자 상세
	function interv_detail($iv_idx = 0)
	{
		$data = [];
		$info = $this->common_model->getInterview(["iv_idx" => $iv_idx]);

		if ($info == null) {
			go_back("잘못된 접근입니다.");
		}

		$data["resume"] = $this->member_model->getResumeDetail($info["ru_idx"], "");
		$data["info"] = $info;
		$this->layout->shop('/compage/interv_detail', $data);
	}

	# 아웃소싱 멤버관리
	function out_member()
	{
		$data = [];

		$mem_info = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
		$data["mem_info"] = $mem_info;
		$data["result_list"] = $this->member_model->getOutSourcingList($mem_info["mm_comp_num"]);
		$this->layout->shop('/compage/out_member', $data);
	}

	# 아웃소싱 광고관리
	function out_promotion()
	{
		$data = [];

		$mem_info = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
		$data["mem_info"] = $mem_info;
		$data["result_list"] = $this->member_model->getOutSourcingList($mem_info["mm_comp_num"]);
		$this->layout->shop('/compage/out_promotion', $data);
	}

	# 쿠폰 리스트
	function coupon_list()
	{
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
		];
		$result = $this->site_model->getCouponListList($params);

		$data["coupon_list"] = $result["list"];
		$data["coupon_count"] = $result["count"];
		$data["gbn"] = $gbn;
		$this->layout->shop('/compage/coupon_list', $data);
	}

	// 중고거래 즐겨찾기 화면은 기능 제거(2026-11-23)로 없어졌다. 옛 주소로 들어오면 마이페이지로 넘긴다
	function bookmark_list()
	{
		redirect("/compage/index");
	}

	// 중고거래 기능 제거(2026-11-23): 옛 주소로 들어오면 마이페이지로 넘긴다
	function trade_list()
	{
		redirect("/compage/index");
	}

	// 중고거래 기능 제거(2026-11-23): 옛 주소로 들어오면 마이페이지로 넘긴다
	function trade_edit($td_idx = 0)
	{
		redirect("/compage/index");
	}

	# 문의하기 리스트
	function qna_list()
	{
		$page = input_get("page", 1);
		$tb_id = "report";
		$sort = input_get("sort", "reg_dt");
		$mm_id_yn = input_get("mm_id_yn", "N");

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
			"sort" => $sort,
			"start" => ($result["count"] - (($page - 1) * $params["pagesize"])),
			"setting" => null,
			"result_list" => $result["list"],
			"result_count" => $result["count"],
			"pagging" => $result["pagenation"]
		];

		$this->layout->shop('/compage/qna_list', $data);
	}

	# 문의하기 상세
	function qna_view($bd_idx)
	{
		$data = [];
		$date_status = input_get("date_status", "ing");

		if ($bd_idx == null) {
			$this->common->goBack("잘못된 접근입니다.");
		}

		$data["info"] = $this->board_model->getBoard($bd_idx);
		// 본인 문의만
		if (empty($data["info"]) || ($data["info"]["tb_id"] ?? "") != "report" || ($data["info"]["mm_id"] ?? "") != $this->user->getUserId()) {
			$this->common->goBack("잘못된 접근입니다.");
		}
		$this->board_model->updateBoard(["bd_hit" => $data["info"]["bd_hit"] + 1], ["bd_idx" => $bd_idx]);
		$this->layout->shop('/compage/qna_view', $data);
	}

	# 문의하기 등록
	function qna_write($bd_idx = 0)
	{
		$data = [];

		$data["info"] = $this->board_model->getBoard($bd_idx);
		// 수정은 본인 문의·답변 전만
		if (!empty($data["info"]) && (($data["info"]["mm_id"] ?? "") != $this->user->getUserId() || ($data["info"]["bd_aws_yn"] ?? "") == "Y")) {
			$this->common->goBack("잘못된 접근입니다.");
		}
		$data["mem_info"] = $this->member_model->getMember(["mm_idx" => $this->mm_idx]);
		$this->layout->shop('/compage/qna_write', $data);
	}

	# 문의하기 리스트
	function my_report_list()
	{
		$page = input_get("page", 1);

		$data = [];
		$params = [
			"pagesize" => 20,
			"page" => $page,
			"mm_id" => ($mm_id_yn == "Y" ? $mm_id : "")
		];

		$result = $this->board_model->getMyReportList($params);

		//리턴 설정
		$data = [
			"start" => ($result["count"] - (($page - 1) * $params["pagesize"])),
			"setting" => $setting,
			"result_list" => $result["list"],
			"result_count" => $result["count"],
		];

		$this->layout->shop('/compage/my_report_list', $data);
	}

	# 문의하기 상세
	function my_report_view($br_idx)
	{
		$data = [];
		if ($br_idx == null) {
			$this->common->goBack("잘못된 접근입니다.");
		}

		$data["info"] = $this->board_model->getBoardReport($br_idx);
		$this->layout->shop('/compage/my_report_view', $data);
	}

	# 지원자 리스트
	function applicant_list()
	{
		$gbn = $this->input->get('gbn');
		$mq_status = $this->input->get('mq_status');
		$rcidx = $this->input->get('rcidx');
		$data = [];
		$params1 = [
			"pagesize" => 200,
			"page" => 1,
			"mm_idx" => $this->mm_idx,
			"gbn" => "all",
			"mq_status" => "",
			"rc_idx" => $rcidx
		];
		$result1 = $this->member_model->getBookMarkRequestResumeList($params1);

		$params2 = [
			"pagesize" => 200,
			"page" => 1,
			"mm_idx" => $this->mm_idx,
			"gbn" => "yet",
			"mq_status" => "",
			"rc_idx" => $rcidx
		];
		$result2 = $this->member_model->getBookMarkRequestResumeList($params2);
		$params3 = [
			"pagesize" => 200,
			"page" => 1,
			"mm_idx" => $this->mm_idx,
			"gbn" => "",
			"mq_status" => "pass",
			"rc_idx" => $rcidx
		];
		$result3 = $this->member_model->getBookMarkRequestResumeList($params3);
		$params4 = [
			"pagesize" => 200,
			"page" => 1,
			"mm_idx" => $this->mm_idx,
			"gbn" => "",
			"mq_status" => "fail",
			"rc_idx" => $rcidx
		];
		$result4 = $this->member_model->getBookMarkRequestResumeList($params4);

		if ($mq_status == "pass") $data["applicant_list"] = $result3["list"];
		else if ($mq_status == "fail") $data["applicant_list"] = $result4["list"];
		else if ($gbn == "yet") $data["applicant_list"] = $result2["list"];
		else $data["applicant_list"] = $result1["list"];

		$data["applicant_allcnt"] = count($result1["list"]);
		$data["applicant_yetcnt"] = count($result2["list"]);
		$data["applicant_passcnt"] = count($result3["list"]);
		$data["applicant_failcnt"] = count($result4["list"]);
		$this->layout->shop('/compage/applicant_list', $data);
	}

	# A.I 매칭 리스트
	function match_list()
	{
		$data = [];

		$page = (int) $this->input->get('page');
		if ($page < 1) $page = 1;

		// 매칭 리스트 열람 시 안읽음 상태 해제
		$this->member_model->markMatchResumeAsRead($this->mm_idx);

		$result = $this->member_model->getMatchResumeListByDate($this->mm_idx, $page, 3, 14);

		$data["groups"] = $result["groups"];
		$data["page"] = $result["page"];
		$data["total_pages"] = $result["total_pages"];
		$data["user_type"] = $this->user->getUserType();
		$this->layout->shop('/compage/match_list', $data);
	}
} //class
