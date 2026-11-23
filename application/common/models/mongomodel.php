<?php
// 채팅 기능 제거(2026-11-23): 채팅 저장소(MongoDB)에 회원 사본을 만들지 않는다.
// 여러 컨트롤러가 이 모델을 load 하고 함수를 부르므로, 아무 일도 하지 않는 껍데기로 남겨 둔다.
class mongoModel extends MY_Model
{
	function __construct()
	{
		parent::__construct();
	}

	// (제거됨) 회원가입·로그인 시 회원 사본 등록
	function insertUserInfo($mem_info, $token)
	{
		return;
	}

	// (제거됨) 회원 사본 존재 확인 — 항상 없음
	function isUserData($mm_id)
	{
		return null;
	}

	// (제거됨) 회원 사본 갱신 — 호출부가 결과를 성공으로 보도록 true 반환
	function updateUserInfo($mem_info)
	{
		return true;
	}
}
