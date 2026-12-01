<?php
// 중고거래 기능 제거(2026-11-23)
// 중고거래 화면(목록·지도·상세·등록)은 모두 없어졌다. 즐겨찾기 목록, 신고 내역, 옛 링크 등에
// 거래 주소(/trade/...)가 남아 있으므로, 오류 화면 대신 메인으로 넘겨 준다.
class Trade extends CI_Controller
{
	function __construct()
	{
		parent::__construct();
	}

	// 어떤 거래 주소(/trade/아무거나)로 들어와도 이 함수 하나가 처리한다
	function _remap($method, $params = array())
	{
		redirect("/");
	}
}
