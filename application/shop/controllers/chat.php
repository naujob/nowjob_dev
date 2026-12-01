<?php
// 채팅 기능 제거(2026-11-23)
// 채팅·거래 대화 화면은 모두 없어졌다. 다만 예전에 보낸 알림톡 링크, 앱에 저장된 주소, 즐겨찾기 등으로
// 옛 채팅 주소(/chat/...)에 들어오는 경우가 남아 있으므로, 오류 화면 대신 지원·제안 내역 화면으로 넘겨 준다.
class Chat extends CI_Controller
{
  function __construct()
  {
    parent::__construct();
  }

  // 어떤 채팅 주소(/chat/아무거나)로 들어와도 이 함수 하나가 처리한다
  function _remap($method, $params = array())
  {
    // 비로그인: 로그인 화면으로
    if ($this->user->isLogin() == false) {
      redirect("/member/login");
      return;
    }

    // 기업회원: 지원자 목록 / 개인회원: 지원한 공고 목록
    if ($this->user->getUserType() == "COMP") {
      redirect("/compage/applicant_list");
    } else {
      redirect("/mypage/recruit_list");
    }
  }
}
