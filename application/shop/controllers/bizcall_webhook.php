<?php
class Bizcall_webhook extends CI_Controller
{ // 통화가 끝날 때마다 통신사가 보내주는 통화 시간과 발신/착신 정보를 우리 DB에 안전하게 저장하고, 통신사에 "수신 완료" 신호를 보내는 코드
	// 지금까지 통화기록을 보내 온 통신사(델피콤) 서버 IP. 통신사가 IP를 바꿀 수 있어 차단에는 쓰지 않고 기록에만 쓴다
	private $known_sender_ips = array('210.109.108.84');

	function cdr()
	{
		// 알려진 통신사 IP가 아닌 곳에서 오면 로그만 남긴다 (차단하지 않음). 로그가 쌓이면 차단 여부를 정한다
		$sender_ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
		if (!in_array($sender_ip, $this->known_sender_ips, true) && !is_internal_request()) {
			error_log('[WEBHOOK_CHECK] 알려지지 않은 출발지의 통화기록 웹훅 path=/bizcall_webhook/cdr REMOTE_ADDR=' . $sender_ip . ' UA=' . (isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '-'));
		}

		$seq    = input_post("seq", "");
		$sdt    = input_post("sdt", ""); // 통화 시작 시각(YYYYMMDDHHMMSS)
		$vn     = input_post("vn", ""); // 050 가상번호
		$fromn  = input_post("fromn", ""); // 전화를 건 회사(기업회원)의 번호 → bizcall_logs.caller_number (전화하기 기록 조회 기준)
		$ton    = input_post("ton", ""); // 전화를 받은 구직자의 진짜 휴대폰 번호 → bizcall_logs.callee_number (화면에 노출하지 않음)
		$memo   = input_post("memo", ""); // 처음에 우리가 넘겨줬던 이력서(ru_idx) 번호 → bizcall_logs.job_post_id
		$outdur = (int) input_post("outdur", 0); // 기업이 실제로 통화한 시간 (초 단위)

		header('Content-Type: application/json; charset=utf-8');

		// 웹훅 요청 수신 로그
		if (function_exists('log_message')) {
			log_message('info', '[BIZCALL][CDR] 웹훅 요청 수신 - seq=' . $seq . ', vn=' . $vn . ', sdt=' . $sdt . ', fromn=' . $fromn . ', ton=' . $ton . ', memo=' . $memo . ', outdur=' . $outdur);
		}

		if ($seq === "" || $vn === "") {
			if (function_exists('log_message')) {
				log_message('error', '[BIZCALL][CDR] 필수 파라미터 누락 - seq=' . $seq . ', vn=' . $vn);
			}
			echo json_encode(array("rt" => 1, "rs" => "FAIL"));
			exit;
		}

		$this->load->model('membermodel', 'member_model');
		$log_data = array(
			"v_number"      => $vn,
			"caller_number" => $fromn,
			"callee_number" => $ton,
			"duration"      => $outdur,
			"job_post_id"   => $memo,
			"call_start_at" => $sdt,
		);

		// insertBizcallLog는 항상 배열을 돌려주므로 성공 여부는 code로 판단한다 (배열 자체는 항상 true)
		$insert_result = $this->member_model->insertBizcallLog($log_data);
		$insert_ok = isset($insert_result['code']) && $insert_result['code'] === '00';
		if (function_exists('log_message')) {
			log_message('info', '[BIZCALL][CDR] 통화기록 저장 완료 - vn=' . $vn . ', result=' . ($insert_ok ? 'success' : 'fail'));
		}

		// 통화 발생 → 만료시간 연장 (실패해도 웹훅 응답은 항상 SUCCESS로 반환해 델피콤 재전송 방지)
		$cfg = config_item('bizcall');
		$expireHours = isset($cfg['expire_hours']) ? (int)$cfg['expire_hours'] : 2160;

		if (function_exists('log_message')) {
			log_message('info', '[BIZCALL][CDR] 만료시간 연장 시도 - vn=' . $vn . ', expire_hours=' . $expireHours);
		}

		require_once(dirname(APPPATH) . '/common/libraries/BizCallClient.php');
		$bizcall = new CI_BizCallClient();
		$extendRes = $bizcall->extendVirtualNumberExpire($vn, $expireHours);

		if ($extendRes['ok']) {
			if (function_exists('log_message')) {
				log_message('info', '[BIZCALL][CDR] 만료시간 연장 성공 - vn=' . $vn);
			}
			$this->member_model->renewVirtualNumberExpire($vn, $expireHours);
			if (function_exists('log_message')) {
				log_message('info', '[BIZCALL][CDR] 로컬 DB expire_at 갱신 완료 - vn=' . $vn);
			}
		} else {
			if (function_exists('log_message')) {
				log_message('error', '[BIZCALL][CDR] 만료시간 연장 실패 - vn=' . $vn . ', error=' . $extendRes['error'] . ', response=' . json_encode($extendRes['response']));
			}
		}

		if (function_exists('log_message')) {
			log_message('info', '[BIZCALL][CDR] 웹훅 응답 - rt=0, rs=SUCCESS');
		}

		echo json_encode(array("rt" => 0, "rs" => "SUCCESS"));
		exit;
	}
}
