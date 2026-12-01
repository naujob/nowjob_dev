<?php
// 중고거래 기능 제거(2026-11-23)
// 거래 등록·수정·상태 변경·검색 등 처리 주소(/trade_proc/...)는 모두 종료되었다.
// 이미 열려 있는 화면이 이 주소를 불러도 오류가 나지 않도록, 어떤 요청이든 종료 안내만 돌려준다.
class Trade_proc extends CI_Controller
{
	function __construct()
	{
		parent::__construct();
	}

	// 어떤 처리 주소(/trade_proc/아무거나)로 들어와도 이 함수 하나가 처리한다
	function _remap($method, $params = array())
	{
		json_return("90", "중고거래 기능은 종료되었습니다.");
	}
}
