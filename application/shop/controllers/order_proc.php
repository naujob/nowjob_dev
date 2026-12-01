<?php
    class Order_proc extends CI_Controller{
    	# 전역변수 선언
    	public $mm_idx;
		public $mm_id;
		public $mm_type;
		public $fail_url;
		public $finish_url;

		function __construct() {
	        parent::__construct();

			# 모델 로드
			$this->load->model('sitemodel','site_model');
            $this->load->model('settingmodel','setting_model');
            $this->load->model('membermodel','member_model');
			$this->load->model('ordermodel','order_model');

			# 로그인확인후 이동처리
			if($this->user->isLogin()==false){
				json_return("99","로그인후 이용가능한 기능입니다.");
			}

			$this->mm_id = $this->user->getUserId();
			$this->mm_idx = $this->user->getUserIdx();
			$this->mm_type = $this->user->getUserType();

			if($this->mm_type=="COMP"){
				$this->fail_url = "/compage/point_charge_step2";
				$this->finish_url = "/compage/point_charge_step3";
			}else{
				$this->fail_url = "/mypage/point_charge_step2";
				$this->finish_url = "/mypage/point_charge_step3";
			}


	    }

		# 주문생성
		function order_insert_proc(){
			$post = input_post_all();

			# 임시주문데이터 삭제
			$this->order_model->deleteTempOrder($this->mm_idx);

			# 데이터 정리
			$point_info = $this->setting_model->getCodeInfo(["cd_grp"=>"구매포인트","cd_key"=>$post["point_key"]]);


			#가입 당일 구입시 30% 할인추가.
			$mem_info = $this->member_model->getMember(["mm_idx"=>$this->mm_idx]);
			$reg_dt = substr($mem_info["reg_dt"],0,10);

			if($reg_dt==Date('Y-m-d')){
				$point_info["cd_val"] = $point_info["cd_val"] - round($point_info["cd_val"]*0.3);
			}

			$coupon_info = $this->order_model->checkCoupon($post["coupon_idx"]);
			$mem_info = $this->member_model->getMember(["mm_idx"=>$this->mm_idx]);

			$copuon_idx = $coupon_info==null ? 0:$coupon_info["cl_idx"];
			$coupon_price = 0;
			$o_con_type = $this->common->getLocation();
			$o_con_ip = $this->common->getIpAddr();
			$reg_date = date("Y-m-d H:i:s");
			$timestamp = strtotime("+2 days");
			$online_res_dt = date("Y-m-d", $timestamp) . " 23:59:59";

			# 결제 정보 검증
			if($point_info==null){
				json_return("91","결제 정보가 정상적이지 않습니다.결제를 다시 진행해주세요.","");
			}

			# 쿠폰 할인액은 서버에서만 계산한다 (화면에서 보낸 금액은 신뢰하지 않음)
				$coupon_price = 0;
				if($coupon_info!=null){
					if($coupon_info["cl_dan"]=="won"){
						$coupon_price = $coupon_info["cl_price"];
					}else{
						$coupon_price = round($point_info["cd_val"] * ($coupon_info["cl_price"]/100));
					}
				}

				# 할인 후 결제 금액 (0원 미만은 0원)
				$total_price = $point_info["cd_val"] - $coupon_price;
				if($total_price < 0){
					$total_price = 0;
				}

			if($point_info["cd_val"] <= 0){
					json_return("91","결제 금액은 0원 이상이어야 합니다. 다시 주문을 진행해주세요.","");
				}

			#결제 금액 검증
			if($post["pay_method"]=="COUPON"){
				if($total_price > 0){
					json_return("91","쿠폰 금액이 부족하여 쿠폰결제 진행이 불가능합니다. 다시 주문을 진행해주세요.","");
				}
			}else{
				if($total_price <= 0){
					json_return("91","결제 금액은 0원 이상이어야 합니다. 다시 주문을 진행해주세요.","");
				}
			}

			# 주문마스터 정보
			$array = [
				"o_num" => $this->common->getOrderKey(),
				"mm_idx" => $this->mm_idx,
				"o_status" => "XXXX",
				"o_oname" => $mem_info["mm_name"],
				"o_ophone" => $mem_info["mm_phone"],
				"o_oemail" => $mem_info["mm_id"],
				"o_goods_name" => $point_info["cd_grp"] . "(" . $point_info["cd_key"] . ")" . number_format($point_info["cd_val"]) . "원",
				"o_goods_code" => $point_info["cd_key"],
				"o_goods_price" => $point_info["cd_val"],
				"o_paymethod" => $post["pay_method"],
				"o_pay_yn" => "N",
				"o_pg_name" => $post["o_pg_name"],
				"o_con_type" => $o_con_type,
				"o_con_ip" => $o_con_ip,
				"o_coupon_idx" => $copuon_idx,
				"o_coupon_price" => $coupon_price,
				"o_total_price" => $total_price,
                "o_escrow_yn" => "N",
				"o_receipt_yn" => "N",
				"o_receipt_type" => "",
				"o_receipt_auth_type" => "",
				"o_receipt_num" => "",
			];

			$result = $this->order_model->insertOrder($array);

			json_return($result["code"],$result["msg"],$result["data"]);
		}

		//PG전송 데이터 만들기
		function order_pg_proc(){
			$http = "https://";

			//https 적용
			if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === "off") {
			    $http = "http://";
			}

			$post = input_post_all();
			$location = $this->common->getLocation();
			$order = $this->order_model->getOrderMaster($post["o_num"]);
			// 본인 주문인지 확인 (다른 회원 주문번호로 결제 정보를 받지 못하게 함)
				if($order==null || $order["mm_idx"]!=$this->mm_idx){
					json_return("91","주문 정보가 올바르지 않습니다. 다시 주문을 진행해주세요.","");
					return;
				}

				$order_goods_name = $order["o_goods_name"];

			//PG초기화
			$data["pg_info"] = $this->order_model->getPgInfo();
			if($data["pg_info"]["sp_name"]=="이니시스"){
				$inicis_info = $this->common->getPgInfo($data["pg_info"]["sp_name"],$data["pg_info"],$order["o_num"],$order["o_total_price"]);
				$inicis_info["buyername"] = $order["o_oname"];
				$inicis_info["buyertel"] = $order["o_ophone"];
				$inicis_info["buyeremail"] =$order["o_oemail"];
				$inicis_info["goodsname"] = $order_goods_name;

				if($location=="W"){
					$inicis_info["returnUrl"] = $http . $_SERVER['HTTP_HOST'] . "/order_proc/inicis_order_return";
					$inicis_info["closeUrl"] = $http . $_SERVER['HTTP_HOST'] . "/order_proc/inicis_order_cancel";

					//결제수단.
					if($order["o_paymethod"]=="CARD"){
						$inicis_info["paytype"] = "Card";
					}else if($order["o_paymethod"]=="BANK"){
						$inicis_info["paytype"] = "DirectBank";
					}else if($order["o_paymethod"]=="VBANK"){
						$inicis_info["paytype"] = "VBank";
					}else if($order["o_paymethod"]=="COUPON"){
						$inicis_info["paytype"] = "Coupon";
					}
				}else{
					$inicis_info["notiUrl"] = $http . $_SERVER['HTTP_HOST'] . "/order_proc/inicis_order_virtual";
					$inicis_info["nextUrl"] = $http . $_SERVER['HTTP_HOST'] . "/order_proc/inicis_order_next";

					//결제수단.
					if($order["o_paymethod"]=="CARD"){
						$inicis_info["paytype"] = "CARD";
					}else if($order["o_paymethod"]=="BANK"){
						$inicis_info["paytype"] = "BANK";
					}else if($order["o_paymethod"]=="VBANK"){
						$inicis_info["paytype"] = "VBANK";
					}else if($order["o_paymethod"]=="COUPON"){
						$inicis_info["paytype"] = "Coupon";
					}
				}

								json_return("00","조회성공",$inicis_info);
			}
		}

		//결제 실패 안내 문구 만들기: PG 사유를 알림창에 안전하게 넣도록 특수문자를 걸러내고 길이를 제한한다
		function inicis_fail_message($reason)
		{
			$base = "결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.";
			$reason = trim(preg_replace('/[^\p{L}\p{N}\s\.\,\(\)\-\[\]:]/u', '', (string) $reason));
			if ($reason === "") {
				return $base;
			}
			return $base . "\\n[" . mb_substr($reason, 0, 100) . "]";
		}

		//이니시스 IDC 센터코드 검증 (웹): 승인 주소는 센터 주소와 정확히 같아야 하고, 망취소 주소는 같은 센터 호스트여야 한다
		//리다이렉트 피싱으로 승인 주소가 바뀌면 승인 요청을 보내지 않는다
		function is_inicis_web_idc_ok($idc_name, $auth_url, $net_cancel_url)
		{
			if (!in_array($idc_name, ["fc", "ks", "stg"], true)) {
				return false;
			}

			$expected_host = $idc_name . "stdpay.inicis.com";
			$expected_auth = "https://" . $expected_host . "/api/payAuth";

			return $auth_url === $expected_auth
				&& parse_url($net_cancel_url, PHP_URL_SCHEME) === "https"
				&& parse_url($net_cancel_url, PHP_URL_HOST) === $expected_host;
		}

		//이니시스 IDC 센터코드 검증 (모바일): 승인 요청 주소(P_REQ_URL)가 센터 주소와 정확히 같아야 한다
		function is_inicis_mobile_idc_ok($idc_name, $req_url)
		{
			if (!in_array($idc_name, ["fc", "ks", "stg"], true)) {
				return false;
			}

			return $req_url === "https://" . $idc_name . "mobile.inicis.com/smart/payReq.ini";
		}

		//웹 망취소 (매뉴얼: netCancelUrl에 POST, 응답 resultCode "0000"이면 성공). 승인 후 금액이 다를 때만 쓴다
		//요청값: mid, authToken, timestamp, signature(authToken+timestamp), verification(authToken+signKey+timestamp)
		function inicis_web_net_cancel($net_cancel_url, $mid, $auth_token, $oid)
		{
			$util = new INIStdPayUtil();
			$pg = $this->order_model->getPgInfo();
			$sign_key = ($pg["sp_test_yn"] == "N" ? $pg["sp_test_key"] : $pg["sp_shop_key"]);
			$timestamp = $util->getTimestamp();

			$params = [
				"mid" => $mid,
				"authToken" => $auth_token,
				"timestamp" => $timestamp,
				"signature" => $util->makeSignature(["authToken" => $auth_token, "timestamp" => $timestamp]),
				"verification" => $util->makeSignature(["authToken" => $auth_token, "signKey" => $sign_key, "timestamp" => $timestamp]),
				"charset" => "UTF-8",
				"format" => "JSON",
			];

			$http = new HttpClient();
			if (!$http->processHTTP($net_cancel_url, $params)) {
				error_log("INICIS_WEB_NETCANCEL_FAIL o_num=" . $oid . " http=" . $http->errormsg);
				return false;
			}

			$res = json_decode($http->body, true);
			if (!is_array($res)) {
				error_log("INICIS_WEB_NETCANCEL_FAIL o_num=" . $oid . " 응답 형식 오류");
				return false;
			}

			$code = getData($res, "resultCode", "");
			$msg = getData($res, "resultMsg", "");
			if ($code === "0000") {
				error_log("INICIS_WEB_NETCANCEL_OK o_num=" . $oid . " msg=" . $msg);
				return true;
			}

			error_log("INICIS_WEB_NETCANCEL_FAIL o_num=" . $oid . " code=" . $code . " msg=" . $msg);
			return false;
		}

		//모바일 망취소: 승인 후 금액이 다를 때만 쓴다 (매뉴얼: {P_REQ_URL 호스트}/smart/payNetCancel.ini, 인증 TID 기준 10분 이내)
		//일반 환불은 order_refund()를 쓴다. 망취소는 일반 결제 취소 용도로 쓰면 안 된다
		function inicis_mobile_net_cancel($req_url, $auth_tid, $order)
		{
			$pg = $this->order_model->getPgInfo();
			$mid = ($pg["sp_test_yn"] == "N" ? $pg["sp_test_id"] : $pg["sp_shop_id"]);
			$hash_key = ($pg["sp_test_yn"] == "N" ? $pg["sp_test_key"] : $pg["sp_shop_key"]);

			// 망취소 주소는 승인 응답의 호스트를 쓴다 (고정 주소 금지). 호스트는 이미 IDC 검사를 통과한 값이다
			$req_host = parse_url($req_url, PHP_URL_HOST);
			$net_url = "https://" . $req_host . "/smart/payNetCancel.ini";

			// 결제 요청 때와 같은 금액·주문번호를 쓴다
			$amt = (string) (int) $order["o_total_price"];
			$oid = $order["o_num"];
			$timestamp = (string) round(microtime(true) * 1000);
			// P_CHKFAKE = base64(SHA512(P_AMT + P_OID + P_TIMESTAMP + 모바일 Hash Key)), 공백 없이 연결
			$chkfake = base64_encode(hash("sha512", $amt . $oid . $timestamp . $hash_key, true));

			$params = [
				"P_TID" => $auth_tid,
				"P_MID" => $mid,
				"P_AMT" => $amt,
				"P_OID" => $oid,
				"P_TIMESTAMP" => $timestamp,
				"P_CHKFAKE" => $chkfake,
			];

			$ch = curl_init();
			curl_setopt($ch, CURLOPT_URL, $net_url);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
			curl_setopt($ch, CURLOPT_TIMEOUT, 30);
			curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);
			curl_setopt($ch, CURLOPT_POST, 1);
			curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
			$response = curl_exec($ch);
			$curl_error = curl_error($ch);
			curl_close($ch);

			if ($response === false) {
				error_log("INICIS_MOBILE_NETCANCEL_FAIL o_num=" . $oid . " curl=" . $curl_error);
				return false;
			}

			$res = [];
			parse_str($response, $res);
			$status = getData($res, "P_STATUS", "");
			$msg = getData($res, "P_RMESG1", "");

			if ($status === "00") {
				error_log("INICIS_MOBILE_NETCANCEL_OK o_num=" . $oid . " msg=" . $msg);
				return true;
			}

			error_log("INICIS_MOBILE_NETCANCEL_FAIL o_num=" . $oid . " status=" . $status . " msg=" . $msg);
			return false;
		}

		//웹용처리
		function inicis_order_cancel()
        {
        				echo "<script>alert('결제가 취소 되었습니다.')</script>";
			echo "<script>parent.INIStdPay.viewOff();</script>";
		}

		//데이터 처리 : 주문처리
        function inicis_order_return()
        {
			require_once(getcwd() . '/application/common/pg/inicis/libs/INIStdPayUtil.php');
			require_once(getcwd() . '/application/common/pg/inicis/libs/HttpClient.php');

	        $util = new INIStdPayUtil();

			$result = [
				"code"=>"",
				"msg"=>"",
				"data"=>"",
			];

	        try {

	            //인증이 성공일 경우만
	            if (strcmp("0000", $_REQUEST["resultCode"]) == 0) {
	                //1.전문 필드 값 설정(***가맹점 개발수정***)
	                $mid 			= $_REQUEST["mid"];     					// 가맹점 ID 수신 받은 데이터로 설정
	                $timestamp 		= $util->getTimestamp();   					// util에 의해서 자동생성
	                $charset 		= "UTF-8";        							// 리턴형식[UTF-8,EUC-KR](가맹점 수정후 고정)
	                $format 		= "JSON";        							// 리턴형식[XML,JSON,NVP](가맹점 수정후 고정)
	                $authToken 		= $_REQUEST["authToken"];   				// 취소 요청 tid에 따라서 유동적(가맹점 수정후 고정)
	                $authUrl 		= $_REQUEST["authUrl"];    					// 승인요청 API url(수신 받은 값으로 설정, 임의 세팅 금지)
	                $netCancel 		= $_REQUEST["netCancelUrl"];   				// 망취소 API url(수신 받은f값으로 설정, 임의 세팅 금지)
	                $merchantData 	= $_REQUEST["merchantData"];     			// 가맹점 관리데이터 수신

	                //1-1.IDC 센터코드 검증 (리다이렉트 피싱 방지): 주소가 바뀌었으면 승인 요청을 보내지 않는다
	                $idc_name = isset($_REQUEST["idc_name"]) ? $_REQUEST["idc_name"] : "";
	                if (!$this->is_inicis_web_idc_ok($idc_name, $authUrl, $netCancel)) {
	                    error_log("INICIS_WEB_IDC_MISMATCH idc=" . $idc_name);
	                    $this->common->scriptReplace($this->fail_url,"결제 승인 정보가 올바르지 않아 결제를 중단했습니다.\\n다시 결제 진행부탁드립니다.");
	                    return;
	                }

	                //2.signature 생성
	                $signParam["authToken"] 	= $authToken;  	// 필수
	                $signParam["timestamp"] 	= $timestamp;  	// 필수
	                // signature 데이터 생성 (모듈에서 자동으로 signParam을 알파벳 순으로 정렬후 NVP 방식으로 나열해 hash)
	                $signature = $util->makeSignature($signParam);

	                //3.API 요청 전문 생성
	                $authMap["mid"] 			= $mid;   		// 필수
	                $authMap["authToken"] 		= $authToken; 	// 필수
	                $authMap["signature"] 		= $signature; 	// 필수
	                $authMap["timestamp"] 		= $timestamp; 	// 필수
	                $authMap["charset"] 		= $charset;  	// default=UTF-8
	                $authMap["format"] 			= $format;  	// default=XML

	                try {

	                    $httpUtil = new HttpClient();

	                    //4.API 통신 시작
	                    $authResultString = "";

	                    if ($httpUtil->processHTTP($authUrl, $authMap)) {
	                        $authResultString = $httpUtil->body;
	                    } else {
							//echo "<script>alert('결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.\\n[".$httpUtil->errormsg."]');location.replace('".$this->fail_url."');</script>";
							error_log("INICIS_WEB_AUTH_HTTP_FAIL errormsg=" . $httpUtil->errormsg);
							$this->common->scriptReplace($this->fail_url,"결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.\\n[".$httpUtil->errormsg."]");
	                    }

	                    $resultMap = json_decode($authResultString, true);

	                    $secureMap["mid"]		= $mid;							//mid
	                    $secureMap["tstamp"]	= $timestamp;					//timestemp
	                    $secureMap["MOID"]		= $resultMap["MOID"];			//MOID
	                    $secureMap["TotPrice"]	= $resultMap["TotPrice"];		//TotPrice

	                    // signature 데이터 생성
	                    $secureSignature = $util->makeSignatureAuth($secureMap);

						if ((strcmp("0000", $resultMap["resultCode"]) == 0) && (strcmp($secureSignature, $resultMap["authSignature"]) == 0) ){	//결제보안 추가 2016-05-18
							$info = $resultMap;

								//금액 위변조 검증: 승인 금액이 주문 금액과 다르면 망취소 후 실패 처리 (포인트 미지급)
								$order_check = $this->order_model->getOrderMaster(getData($info,"MOID",""));
								if($order_check==null || (int)getData($info,"TotPrice",0) !== (int)$order_check["o_total_price"]){
									error_log("INICIS_WEB_AMOUNT_MISMATCH o_num=" . getData($info,"MOID","") . " paid=" . getData($info,"TotPrice","") . " order=" . ($order_check==null ? "none" : $order_check["o_total_price"]));
									$cancel_ok = $this->inicis_web_net_cancel($netCancel, $mid, $authToken, getData($info,"MOID",""));
									if(!$cancel_ok){
										// 망취소 실패 시 환불 API를 자동 호출하지 않는다 (환불은 고객 요청 때만). 관리자가 직접 확인하도록 기록한다
										$this->order_model->setOrderLog($order_check["o_num"],"망취소실패","싸이트","망취소 실패 - 관리자 수동 확인 필요");
										// (환불 API 자동 호출 없음)
										error_log("INICIS_WEB_NETCANCEL_MANUAL o_num=" . getData($info,"MOID","") . " 망취소 실패 - 수동 확인 필요");
									}
																		$this->order_model->setOrderLog(getData($info,"MOID",""),"금액불일치취소","싸이트","승인금액과 주문금액이 달라 자동 취소");
									$this->common->scriptReplace($this->fail_url,"승인 금액이 주문 금액과 달라 결제가 자동 취소되었습니다.\\n다시 결제 진행부탁드립니다.");
									return;
								}

						   	//결제완료 : 결제 성공
						   	$update_info = [
								"o_num"=>getData($info,"MOID",""),
								"o_result_code"=>getData($info,"resultCode",""),
								"o_result_msg"=>getData($info,"resultMsg",""),
								"o_tid"=>getData($info,"tid",""),
								"o_card_cd"=>getData($info,"CARD_Code",""),
								"o_card_name"=>getData($info,"P_FN_NM",""),
								"o_card_ins"=>getData($info,"CARD_Quota",""),
								"o_card_num"=>getData($info,"CARD_Num",""),
								"o_bank_num"=>getData($info,"VACT_Num",""),
								"o_bank_code"=>getData($info,"VACT_BankCode",""),
								"o_bank_name"=>getData($info,"vactBankName",""),
								"o_bank_res_dt"=> date("Y-m-d H:i:s", strtotime(getData($info,"VACT_Date","") . getData($info,"VACT_Time",""))) ,
							];

							$result = $this->order_model->updateOrderResult("order",$update_info,$resultMap);
							if($result!=true){
								error_log("INICIS_WEB_DB_FAIL o_num=" . getData($info,"MOID","") . " (승인은 됐지만 주문 갱신 실패 - 망취소 시도)");
								// 승인은 됐는데 주문 저장이 실패했으므로 망취소로 승인을 취소한다 (환불 API 아님)
								$db_cancel_ok = $this->inicis_web_net_cancel($netCancel, $mid, $authToken, getData($info,"MOID",""));
								$this->order_model->setOrderLog(getData($info,"MOID",""),"DB저장실패","싸이트", $db_cancel_ok ? "망취소 성공" : "망취소 실패 - 수동 확인 필요");
							}

							if($result==true){
								//$this->common->goLocation($this->finish_url . "/" . getData($info,"MOID",""));
																$this->common->scriptReplace($this->finish_url . "/" . getData($info,"MOID",""));
							}else{
								$this->common->scriptReplace($this->fail_url,"결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.");
								//echo "<script>alert('결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.');location.replace('".$this->fail_url."');</script>";
							}
						} else {
	                        //결제오류 : 승인 단계에서 거절된 경우 PG가 준 사유를 함께 안내한다
	                        //echo "<script>alert('결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.\\n[".$resultMap["resultMsg"]."]');location.replace('".$this->fail_url."');</script>";
							error_log("INICIS_WEB_APPROVE_FAIL resultCode=" . getData($resultMap,"resultCode","") . " msg=" . getData($resultMap,"resultMsg",""));
							$this->common->scriptReplace($this->fail_url,$this->inicis_fail_message(getData($resultMap,"resultMsg","")));
	                    }

	                } catch (Exception $e) {
	                    $error_msg = $e->getMessage() . ' (오류코드:' . $e->getCode() . ')';
	                    $netcancelResultString = "";
	                    if ($httpUtil->processHTTP($netCancel, $authMap)) {
	                        $netcancelResultString = $httpUtil->body;
	                    } else {

	                    }
						//echo "<script>alert('결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.\\n[".$error_msg."]');location.replace('".$this->fail_url."');</script>";
						$this->common->scriptReplace($this->fail_url,"결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.\\n[".$error_msg."]");

	                }
	            } else {
	                //인증 단계 실패(사용자 취소 제외): PG 사유를 알리고 결제 화면으로 돌아간다
	                	                error_log("INICIS_WEB_AUTH_FAIL resultCode=" . getData($_REQUEST,"resultCode","") . " msg=" . getData($_REQUEST,"resultMsg",""));
	                $this->common->scriptReplace($this->fail_url, $this->inicis_fail_message(getData($_REQUEST,"resultMsg","")));
	            }
	        } catch (Exception $e) {
	            $error_msg = $e->getMessage() . ' (오류코드:' . $e->getCode() . ')';
				//echo "<script>alert('결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.\\n[".$error_msg."]');location.replace('".$this->fail_url."');</script>";
				$this->common->scriptReplace($this->fail_url,"결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.\\n[".$error_msg."]");
	        }
        }

		//데이터 처리 : 무통장입금
        function inicis_order_virtual()
        {

			@extract($_SERVER);

			$TEMP_IP = getenv("REMOTE_ADDR");
			$PG_IP = substr($TEMP_IP, 0, 10);

			if($PG_IP == "203.238.37" || $PG_IP == "39.115.212" || $PG_IP == "183.109.71") //PG에서 보냈는지 IP로 체크
			{
			    $no_tid = $_REQUEST["no_tid"];
			    $no_oid = $_REQUEST["no_oid"];
			    $cd_bank = $_REQUEST["cd_bank"];
			    $cd_deal = $_REQUEST["cd_deal"];
			    $dt_trans = $_REQUEST["dt_trans"];
			    $tm_trans = $_REQUEST["tm_trans"];
			    $no_vacct = $_REQUEST["no_vacct"];
			    $amt_input = $_REQUEST["amt_input"];
			    $flg_close = $_REQUEST["flg_close"];
			    $cl_close = $_REQUEST["cl_close"];
			    $type_msg = $_REQUEST["type_msg"];
			    $nm_inputbank = $_REQUEST["nm_inputbank"];
			    $nm_input = $_REQUEST["nm_input"];
			    $dt_inputstd = $_REQUEST["dt_inputstd"];
			    $dt_calculstd = $_REQUEST["dt_calculstd"];
			    $dt_transbase = $_REQUEST["dt_transbase"];
			    $cl_trans = $_REQUEST["cl_trans"];
			    $cl_kor = $_REQUEST["cl_kor"];
			    $dt_cshr = $_REQUEST["dt_cshr"];
			    $tm_cshr = $_REQUEST["tm_cshr"];
			    $no_cshr_appl = $_REQUEST["no_cshr_appl"];
			    $no_cshr_tid = $_REQUEST["no_cshr_tid"];

				//로그등록
				$this->order_model->insertOrderVbankLog($no_oid,$_REQUEST);

				//결제완료 : 결제 성공
			   	$update_info = [
					"o_num"=>$no_oid,
				];

				$result = $this->order_model->updateOrderResult("noti",$update_info,$_REQUEST);

				if($result==true){
					echo "OK";
				}else{

				}
			}
		}

		//온라인 주문처리
		function order_online_proc($o_num){
			$update_info = [
				"o_num"=>$o_num
			];
			$result = $this->order_model->updateOrderResult("order",$update_info,$update_info);

			if($result==true){
				$this->common->scriptReplace($this->finish_url . "/" . $o_num);
			}else{
				//echo "<script>alert('결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.');location.replace('".$this->fail_url."');</script>";
				$this->common->scriptReplace($this->fail_url,"결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.");
			}
		}

		//데이터 처리 : 주문처리
        function inicis_order_next()
        {
        	        	$session_check = $this->common->getSession("ORDER_PROC");
			if($session_check!="NOWJOB_STEP1"){
								}
			if($session_check!="NOWJOB_STEP1"){
				// 세션이 없으면 회원 유형에 맞는 충전 1단계로 보낸다 (기업회원을 /mypage로 보내면 "개인회원 전용" 팝업이 뜸)
				$this->common->scriptReplace($this->mm_type=="COMP" ? "/compage/point_charge_step1" : "/mypage/point_charge_step1");
				exit;
			}

			header("Content-Type: text/html; charset=utf-8");
			extract($_POST);
			extract($_GET);

	        try {

	            //인증이 성공일 경우만
	            if ($_REQUEST["P_STATUS"] === "00") {
	                $id_merchant = substr($_REQUEST["P_TID"],'10','10');     // P_TID 내 MID 구분
					$data = array(
					  'P_MID' => $id_merchant,        		 // P_MID
					  'P_TID' => $_REQUEST["P_TID"]          // P_TID
					);

					// curl 통신 시작
					//IDC 센터코드 검증 (리다이렉트 피싱 방지): 승인 요청 주소가 센터 주소와 다르면 승인 요청을 보내지 않는다
					$idc_name = isset($_REQUEST["idc_name"]) ? $_REQUEST["idc_name"] : "";
					if (!$this->is_inicis_mobile_idc_ok($idc_name, $_REQUEST["P_REQ_URL"])) {
						error_log("INICIS_MOBILE_IDC_MISMATCH idc=" . $idc_name);
						$this->common->scriptReplace($this->fail_url,"결제 승인 정보가 올바르지 않아 결제를 중단했습니다.\\n다시 결제 진행부탁드립니다.");
						exit;
					}

					$ch = curl_init(); //curl 초기화
					curl_setopt($ch, CURLOPT_URL, $_REQUEST["P_REQ_URL"]);      //URL 지정하기
					curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);    //요청 결과를 문자열로 반환
					curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);     //connection timeout 10초
					curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);           //원격 서버의 인증서가 유효한지 검사 안함
					curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));    //POST 로 $data 를 보냄
					curl_setopt($ch, CURLOPT_POST, 1);                                         //true시 post 전송

					$response = curl_exec($ch);
					if ($response === false) {
						error_log("INICIS_MOBILE_CURL_FAIL " . curl_error($ch));
					}
					curl_close($ch);

					$info = [];
					parse_str($response, $info);

					if($info["P_STATUS"] == "00"){
						//결제완료 : 결제 성공
					   	$update_info = [
							"o_num"=>getData($info,"P_OID",""),
							"o_result_code"=>getData($info,"P_STATUS",""),
							"o_result_msg"=>getData($info,"P_RMESG1",""),
							"o_tid"=>getData($info,"P_TID",""),
							"o_card_cd"=>getData($info,"P_FN_CD1",""),
							"o_card_name"=>getData($info,"P_FN_NM",""),
							"o_card_ins"=>getData($info,"P_RMESG2",""),
							"o_card_num"=>getData($info,"P_CARD_NUM",""),
							"o_bank_num"=>getData($info,"P_VACT_NUM",""),
							"o_bank_code"=>getData($info,"P_VACT_BANK_CODE",""),
							"o_bank_name"=>getData($info,"P_FN_NM",""),
							"o_bank_res_dt"=> date("Y-m-d H:i:s", strtotime(getData($info,"P_VACT_DATE","") . getData($info,"P_VACT_TIME",""))) ,
						];

						//금액 위변조 검증: 승인 금액이 주문 금액과 다르면 이니시스 취소 API로 자동 취소 (포인트 미지급)
							$order_check = $this->order_model->getOrderMaster(getData($info,"P_OID",""));
							if($order_check==null || (int)getData($info,"P_AMT",0) !== (int)$order_check["o_total_price"]){
								error_log("INICIS_MOBILE_AMOUNT_MISMATCH o_num=" . getData($info,"P_OID","") . " paid=" . getData($info,"P_AMT","") . " order=" . ($order_check==null ? "none" : $order_check["o_total_price"]));
								if($order_check!=null){
									$cancel_ok = $this->inicis_mobile_net_cancel($_REQUEST["P_REQ_URL"], $_REQUEST["P_TID"], $order_check);
									if(!$cancel_ok){
										// 망취소 실패 시 환불 API를 자동 호출하지 않는다 (환불은 고객 요청 때만). 관리자가 직접 확인하도록 기록한다
										$this->order_model->setOrderLog($order_check["o_num"],"망취소실패","싸이트","망취소 실패 - 관리자 수동 확인 필요");
										// (환불 API 자동 호출 없음)
										error_log("INICIS_MOBILE_NETCANCEL_MANUAL o_num=" . $order_check["o_num"] . " 망취소 실패 - 수동 확인 필요");
									}
									$this->order_model->setOrderLog($order_check["o_num"],"금액불일치취소","싸이트","자동 취소 결과 : " . ($cancel_ok ? "성공" : "실패 - 수동 확인 필요"));
								}
								$this->common->scriptReplace($this->fail_url,"승인 금액이 주문 금액과 달라 결제가 자동 취소되었습니다.\\n다시 결제 진행부탁드립니다.");
								exit;
							}

							$result = $this->order_model->updateOrderResult("order",$update_info,$info);
						if($result!=true){
							error_log("INICIS_MOBILE_DB_FAIL o_num=" . getData($info,"P_OID","") . " (승인은 됐지만 주문 갱신 실패 - 망취소 시도)");
							// 승인은 됐는데 주문 저장이 실패했으므로 망취소로 승인을 취소한다 (환불 API 아님)
							$db_order = $this->order_model->getOrderMaster(getData($info,"P_OID",""));
							$db_cancel_ok = ($db_order!=null && $this->inicis_mobile_net_cancel($_REQUEST["P_REQ_URL"], $_REQUEST["P_TID"], $db_order));
							$this->order_model->setOrderLog(getData($info,"P_OID",""),"DB저장실패","싸이트", $db_cancel_ok ? "망취소 성공" : "망취소 실패 - 수동 확인 필요");
						}

						if($result==true){
														$this->common->goLocation($this->finish_url . "/" . getData($info,"P_OID",""));
							//$this->common->scriptReplace($this->finish_url . "/" . getData($info,"P_OID",""));
						}else{
							//echo "<script>alert('결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.');location.replace('".$this->fail_url."');</script>";
							$this->common->scriptReplace($this->fail_url,"결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.");
						}
					}else{
						//승인 단계 거절: 승인 응답의 P_RMESG1(사유)을 함께 안내한다
						//echo "<script>alert('결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.\\n[".$resultMap["resultMsg"]."]');location.replace('".$this->fail_url."');</script>";
						error_log("INICIS_MOBILE_APPROVE_FAIL status=" . getData($info,"P_STATUS","") . " msg=" . getData($info,"P_RMESG1",""));
						$this->common->scriptReplace($this->fail_url,$this->inicis_fail_message(getData($info,"P_RMESG1","")));
					}
	            } else {
	            	if($_REQUEST["P_STATUS"] === "01"){
	            			            		$this->common->scriptReplace($this->fail_url,$this->inicis_fail_message(getData($_REQUEST,"P_RMESG1","")));
	            	}else{
	            		//인증 단계 실패: 인증 응답의 P_RMESG1(사유)을 함께 안내한다
	            		error_log("INICIS_MOBILE_AUTH_FAIL status=" . getData($_REQUEST,"P_STATUS","") . " msg=" . getData($_REQUEST,"P_RMESG1",""));
	            		$this->common->scriptReplace($this->fail_url,$this->inicis_fail_message(getData($_REQUEST,"P_RMESG1","")));
					}
	            }
	        } catch (Exception $e) {
	            $error_msg = $e->getMessage() . ' (오류코드:' . $e->getCode() . ')';
				//echo "<script>alert('결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.\\n[".$error_msg."]');location.replace('".$this->fail_url."');</script>";
				$this->common->scriptReplace($this->fail_url,"결제오류 가 발생하였습니다.\\n다시 결제 진행부탁드립니다.\\n[".$error_msg."]");
	        }
        }

		function order_refund(){
			$o_num = input_post("o_num","");
			$order_info = $this->order_model->getOrderMaster($o_num);
			$mem_info = $this->member_model->getMember(["mm_idx"=>$order_info["mm_idx"]]);
			$pg_info = $this->order_model->getPgInfo();

			if($order_info==null){
				json_return("91","결제 정보가 존재하지 않습니다.");
			}

			if($mem_info==null){
				json_return("91","회원 정보가 존재하지 않습니다.");
			}

			//포인트 확인
			$point_info = $this->setting_model->getCodeInfo(["cd_grp"=>"구매포인트","cd_key"=>$order_info["o_goods_code"]]);
			// 이벤트로 받은 포인트도 함께 회수한다 (결제분 차감 후 잔액 / 이벤트분까지 차감 후 잔액)
			$event_point = $this->order_model->getChargeEventPoint($order_info["o_num"]);
			$base_last_point = $mem_info["mm_point"] - $point_info["cd_val2"];
			$last_point = $base_last_point - $event_point;

			if($last_point < 0){
				json_return("91","보유 포인트가 부족하여 환불이 불가능합니다.");
			}

			$this->order_model->setOrderLog($order_info["o_num"],"결제취소시도","싸이트",$mem_info["mm_name"] . "님이 결제 취소 시도 하셨습니다.");

			//결제 취소 처리 : 가상계좌는
			if($order_info["o_paymethod"]=="COUPON"){

			}else if($order_info["o_paymethod"]=="CARD" || $order_info["o_paymethod"]=="BANK" || $order_info["o_paymethod"]=="HPP"){
				//익월인경우 : HPP
				if($order_info["o_paymethod"]=="HPP" && substr($order_info["o_pay_dt"],0,7)!=substr(get_today(),0,7)){
					$this->order_model->setOrderLog($order_info["o_num"],"결제취소실패","싸이트","휴대폰 익월 취소로 결제 취소 실패");
					json_return("92","취소 처리가 불가능한 상태입니다. 관리자에 문의 해주세요.");
				}else{
					$result = $this->common->gpCancel($order_info["o_pg_name"],$pg_info,$order_info["o_paymethod"],"Refund",$order_info["o_tid"],"고객요청 취소",$price,$confirm_price);
					if($result["code"]!="00"){
						$this->order_model->setOrderLog($order_info["o_num"],"결제취소실패","싸이트","이니시스 실패 이유 : " . $result["msg"]);
						json_return("92",$result["msg"]);
					}else{
						$this->order_model->setOrderLog($order_info["o_num"],"결제취소성공","싸이트", $result["msg"]);
					}
				}
			}else{
				$this->order_model->setOrderLog($order_info["o_num"],"결제취소실패","싸이트","가상계좌 취소로 결제 취소 실패");
				json_return("92","가상계좌 결제 취소는 현재 불가능합니다. 관리자에 문의해주세요.");
			}

			# 주문 상태 정보 변경.
			$update = [
				"o_status"=>"주문취소",
				"o_coupon_cancel"=>$order_info["o_coupon_price"],
				"o_total_cancel"=>$order_info["o_total_price"],
				"o_cancel_dt"=>get_today(),
				"up_dt"=>get_today()
			];
			$this->order_model->updateOrder($order_info["o_num"],$update);

			# 쿠폰 취소
			if($order_info["o_coupon_idx"]!=0 && $order_info["o_coupon_price"]>0){
				$this->site_model->updateCouponList(["cl_use_yn"=>"N"],["cl_idx"=>$order_info["o_coupon_idx"]]);
			}

			# 포인트 취소
			$insert = [
				"mm_idx" => $mem_info["mm_idx"],
				"o_num"=>$order_info["o_num"],
				"pt_type" => "ORDER",
				"pl_type" => "minus",
				"pl_point" => $point_info["cd_val2"],
				"pl_last_point" => $base_last_point,
				"pl_desc" => $order_info["o_num"] . " 결제취소",
				"reg_id" => "system",
			];
			$result_point = $this->site_model->insertPointList($insert);

			//회원 정보 갱신한다.
			if($result_point["code"]=="00"){
				// 이벤트 포인트 회수 이력 (결제분 minus 행과 따로 기록)
				if($event_point > 0){
					$event_insert = [
						"mm_idx" => $mem_info["mm_idx"],
						"o_num" => $order_info["o_num"],
						"pt_type" => "EVENT",
						"pl_sub_type" => "결제이벤트",
						"pl_type" => "minus",
						"pl_point" => $event_point,
						"pl_last_point" => $last_point,
						"pl_desc" => $order_info["o_num"] . " 결제취소 이벤트회수",
						"reg_id" => "system",
					];
					$this->site_model->insertPointList($event_insert);
				}

				$this->member_model->updateMember(["mm_point"=>$last_point],["mm_idx"=>$order_info["mm_idx"]]);
			}

			$this->order_model->setOrderLog($order_info["o_num"],"결제취소완료","싸이트", "결제 취소 최종 완료");

			json_return("00","결제 취소가 완료 되었습니다.");
		}
    }
?>
