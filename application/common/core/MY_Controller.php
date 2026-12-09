<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Controller extends CI_Controller {

    // 관리자 앱에서 로그인 없이 열려 있어야 하는 주소 (디렉터리/컨트롤러 => 함수 목록)
    private $admin_public_routes = [
        "admin/home" => ["login", "admin_login_proc", "logout"],
    ];

    public function __construct()
    {
        parent::__construct();

        // 관리자 앱이면 화면·처리 함수 구분 없이 모든 요청에서 관리자 로그인을 확인한다
        $this->requireAdminLogin();
    }

    // 관리자 로그인 확인 : 관리자 앱(application/admin)의 요청만 대상으로 한다
    // 화면을 그리는 Layout::admin()에만 검사가 있어 JSON·엑셀로 바로 응답하는 처리 함수가 열려 있던 문제를 막는다
    private function requireAdminLogin()
    {
        // 메인 사이트(shop)도 이 부모 클래스를 쓰므로 관리자 앱이 아니면 검사하지 않는다
        if (basename(rtrim(APPPATH, '/\\')) !== 'admin') {
            return;
        }

        // 현재 요청 위치 (예: admin/home, admin/setting/manage)
        $route_key = strtolower(trim((string) $this->router->directory, '/') . '/' . $this->router->class);
        $route_key = trim($route_key, '/');
        $method = strtolower((string) $this->router->method);

        // 로그인 화면·로그인 처리·로그아웃은 로그인 없이 통과
        if (isset($this->admin_public_routes[$route_key]) && in_array($method, $this->admin_public_routes[$route_key], true)) {
            return;
        }

        // 관리자 세션이 있으면 통과
        if (!empty($_SESSION["ADMIN_INFO"])) {
            return;
        }

        // AJAX·POST 요청은 JSON으로, 그 외(화면·엑셀 다운로드)는 로그인 화면으로 보낸다
        if ($this->input->is_ajax_request() || $this->input->method() === 'post') {
            json_return("99", "관리자 로그인이 필요합니다.");
        }
        redirect('/admin/home/login');
        exit;
    }
}
