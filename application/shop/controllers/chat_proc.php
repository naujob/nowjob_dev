<?php
// 채팅 기능 제거(2026-11-23)
// 채팅방 목록·메시지·나가기 등 채팅 처리 주소(/chat_proc/...)는 모두 종료되었다.
// 이미 열려 있는 화면이나 옛 앱이 이 주소를 불러도 오류가 나지 않도록, 어떤 요청이든 정해진 응답만 돌려준다.
class Chat_proc extends CI_Controller
{
	function __construct()
	{
		parent::__construct();
	}

	// 어떤 처리 주소(/chat_proc/아무거나)로 들어와도 이 함수 하나가 처리한다
	function _remap($method, $params = array())
	{
		// 안 읽은 채팅 수 조회: 옛 화면이 결과 배열을 그대로 읽으므로 "0건"으로 답한다
		if ($method == "fSearchNoReadCount") {
			json_return("00", "조회성공", array("result" => array()));
			return;
		}

		json_return("90", "채팅 기능은 종료되었습니다.");
	}
}
