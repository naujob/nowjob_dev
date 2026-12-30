<?php
class Alimtalk extends CI_Controller
{
	function __construct()
	{
		parent::__construct();

		$this->load->model('membermodel', 'member_model');
		$this->load->model('commonmodel', 'common_model');

		// 모든 요청에서 os_type 헤더를 세션에 저장 (앱 웹뷰 판별용)
		$headers = apache_request_headers();
		if(get_app_os_type() !== ''){
			$this->common->setSession("os_type", get_app_os_type());
		}
	}

	// 현재 요청 도메인이 개발(dev.) 서브도메인인지 판별 (index.php의 host 판별 로직과 동일)
	private function _is_dev_domain()
	{
		$server_name = '';
		if (isset($_SERVER['HTTP_X_FORWARDED_HOST']) && $_SERVER['HTTP_X_FORWARDED_HOST'] !== '') {
			$tmp = explode(',', $_SERVER['HTTP_X_FORWARDED_HOST']);
			$server_name = trim($tmp[0]);
		} elseif (isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== '') {
			$server_name = $_SERVER['HTTP_HOST'];
		} elseif (isset($_SERVER['SERVER_NAME']) && $_SERVER['SERVER_NAME'] !== '') {
			$server_name = $_SERVER['SERVER_NAME'];
		}

		$server_name = strtolower($server_name);
		$host_no_port = $server_name;
		$pos = strpos($host_no_port, ':');
		if ($pos !== false) {
			$host_no_port = substr($host_no_port, 0, $pos);
		}

		return strpos($host_no_port, 'dev.') === 0;
	}

	// 일반 브라우저(아이폰 등)는 브릿지 화면 없이 웹 목적지로 바로 이동
	// 안드로이드·인앱 브라우저는 앱 딥링크 실행이 필요하므로 브릿지 화면을 유지 (뷰 JS와 판별 기준 동일)
	private function _go_web_if_plain_browser($web_path)
	{
		// 개발(dev.) 도메인은 기존 브릿지 동작 유지
		if ($this->_is_dev_domain()) {
			return;
		}

		// 모바일(아이폰·안드로이드)과 인앱 브라우저는 브릿지 화면을 보여 주고 '앱으로 열기' 버튼으로 연다
		// PC 브라우저만 바로 웹 목적지로 보낸다 (브릿지 JS는 모바일 기준이라 PC에서는 화면이 멈춤)
		$user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? strtolower($_SERVER['HTTP_USER_AGENT']) : '';
		if (preg_match('/iphone|ipad|ipod|android|kakaotalk|line|fban|fbav|naver|navercorp/', $user_agent)) {
			return;
		}

		go_location($web_path);
	}

	// 공용 앱 브릿지 뷰 출력: $web_path(웹 경로)를 앱 딥링크(nowjob://)로 바꿔 앱을 먼저 연다
	private function _render_bridge($web_path, $is_login = true)
	{
		$this->load->view('mobile/alimtalk/bridge', array('web_url' => $web_path, 'is_login' => $is_login));
	}

	// 비로그인 회원의 로그인 후 복귀 주소를 저장하고, 로그인 여부를 돌려준다 (브릿지 화면은 그대로 거친다)
		// 로그인 상태면 true, 비로그인이면 false (로그인 화면 이동은 브릿지 뷰가 처리)
		private function _save_login_return_if_guest()
		{
			if ($this->user->isLogin()) {
				return true;
			}

			if (isset($_SERVER['REQUEST_URI'])) {
				set_login_return_url($_SERVER['REQUEST_URI']);
			}
			// 비로그인이면 false를 돌려주고, 뷰 JS가 로그인 화면으로 보낸다
			return false;
		}

		// 쿼리스트링의 양의 정수 id만 받는다 (없거나 잘못되면 0)
	private function _int_param($name)
	{
		$value = $this->input->get($name);
		return (is_string($value) && ctype_digit($value) && (int)$value > 0) ? (int)$value : 0;
	}

	// 개인 사용자용 브릿지
	function send_per_bridge()
	{
		$this->_go_web_if_plain_browser('/chat/index_comp');

		$data = [];
		$is_login = $this->user->isLogin();
		$user_type = $this->user->getUserType();
		$is_person = $is_login && $user_type != 'COMP';

		$data['is_login'] = $is_login ? 'true' : 'false';
		$data['is_person'] = $is_person ? 'true' : 'false';

		// 운영(non-dev 도메인)에서는 개선된 브릿지 뷰(per.php) 사용, 개발(dev.) 도메인은 기존 뷰 유지
		$view_name = $this->_is_dev_domain() ? 'mobile/alimtalk/send_per_bridge' : 'mobile/alimtalk/per';

		$this->load->view($view_name, $data);
	}

	// 기업용 브릿지
	function send_corp_bridge()
	{
		$this->_go_web_if_plain_browser('/chat/chat_list');

		$data = [];
		$is_login = $this->user->isLogin();
		$user_type = $this->user->getUserType();
		$is_corp = $is_login && $user_type == 'COMP';

		$data['is_login'] = $is_login ? 'true' : 'false';
		$data['is_corp'] = $is_corp ? 'true' : 'false';

		// 운영(non-dev 도메인)에서는 개선된 브릿지 뷰(corp.php) 사용, 개발(dev.) 도메인은 기존 뷰 유지
		$view_name = $this->_is_dev_domain() ? 'mobile/alimtalk/send_corp_bridge' : 'mobile/alimtalk/corp';

		$this->load->view($view_name, $data);
	}

	// 기업 매칭용 브릿지
	// ?ru_idx=N 이면 추천 이력서 상세, 없으면 매칭 목록으로 연결
	function send_match_corp_bridge()
	{
		$is_login = $this->_save_login_return_if_guest();

		$ru_idx = $this->_int_param('ru_idx');
		$web_path = $ru_idx ? '/resume/hr_post/' . $ru_idx . '?from=match' : '/compage/match_list?from=match';

		$this->_go_web_if_plain_browser($web_path);
		$this->_render_bridge($web_path, $is_login);
	}

	// 개인 매칭용 브릿지
	// ?rc_idx=N 이면 추천 공고 상세, 없으면 매칭 목록으로 연결
	function send_match_per_bridge()
	{
		$is_login = $this->_save_login_return_if_guest();

		$rc_idx = $this->_int_param('rc_idx');
		$web_path = $rc_idx ? '/recruit/job_post/' . $rc_idx . '?from=match' : '/mypage/match_list?from=match';

		$this->_go_web_if_plain_browser($web_path);
		$this->_render_bridge($web_path, $is_login);
	}

	// 지원 알림 브릿지 (기업이 받는 지원): ?ru_idx=N 지원 이력서 상세
	function send_apply_bridge()
	{
		$ru_idx = $this->_int_param('ru_idx');
		if (!$ru_idx) {
			show_404();
			return;
		}

		$web_path = '/resume/hr_post/' . $ru_idx;

		$this->_go_web_if_plain_browser($web_path);
		$this->_render_bridge($web_path);
	}

	// 제안 알림 브릿지 (개인이 받는 제안): ?rc_idx=N 제안 공고 상세
	function send_propose_bridge()
	{
		$rc_idx = $this->_int_param('rc_idx');
		if (!$rc_idx) {
			show_404();
			return;
		}

		$web_path = '/recruit/job_post/' . $rc_idx;

		$this->_go_web_if_plain_browser($web_path);
		$this->_render_bridge($web_path);
	}

}
