<?php
	// 관리자 화면의 첨부파일 내려받기
	// 보안: 주소의 url 값으로 서버의 아무 파일이나 읽을 수 없도록
	//       resource/ 폴더 안의 허용된 확장자 파일만 내려준다.

	// 요청 거절 (이유는 화면에 노출하지 않음)
	function download_deny($status)
	{
		header('HTTP/1.1 ' . $status);
		exit;
	}

	// 사이트 최상위 폴더와 내려받기를 허용하는 기준 폴더들 (심볼릭 링크는 실제 경로로 풀어서 비교)
	$site_root = realpath(dirname(__FILE__) . '/..');
	$allow_bases = array();
	foreach (array('/resource', '/resource/uploads') as $allow_dir) {
		$allow_real = realpath($site_root . $allow_dir);
		if ($allow_real !== false) {
			$allow_bases[] = rtrim(str_replace('\\', '/', $allow_real), '/') . '/';
		}
	}

	// 내려받기를 허용하는 확장자 (실행 파일·소스 파일은 제외)
	$allow_exts = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'pdf', 'xls', 'xlsx', 'csv', 'doc', 'docx', 'hwp', 'hwpx', 'ppt', 'pptx', 'txt', 'zip');

	$req_path = isset($_GET["url"]) ? (string) $_GET["url"] : '';
	$req_name = isset($_GET["name"]) ? (string) $_GET["name"] : '';
	if ($req_path === '' || strpos($req_path, "\0") !== false) {
		download_deny('400 Bad Request');
	}

	// 기존 호출부는 절대경로를 넘기지만, 상대경로가 와도 사이트 최상위 기준으로 해석한다
	$real_path = realpath($req_path);
	if ($real_path === false) {
		$real_path = realpath($site_root . '/' . ltrim($req_path, '/\\'));
	}
	if ($real_path === false || !is_file($real_path)) {
		download_deny('404 Not Found');
	}
	$real_path_cmp = str_replace('\\', '/', $real_path);

	// 허용 폴더 안의 파일인지 확인
	$is_allowed = false;
	foreach ($allow_bases as $allow_base) {
		if (strpos($real_path_cmp, $allow_base) === 0) {
			$is_allowed = true;
			break;
		}
	}
	$file_ext = strtolower(pathinfo($real_path, PATHINFO_EXTENSION));
	if (!$is_allowed || !in_array($file_ext, $allow_exts, true)) {
		download_deny('403 Forbidden');
	}

	// 내려받을 때 보일 파일명: 경로·줄바꿈·따옴표 제거 (응답 헤더 조작 방지)
	$down_name = basename(str_replace('\\', '/', $req_name));
	$down_name = str_replace(array("\r", "\n", '"', ';'), '', $down_name);
	if ($down_name === '') {
		$down_name = basename($real_path);
	}

	header('Content-Type: application/octet-stream');
	header('X-Content-Type-Options: nosniff');
	header('Content-Length: ' . filesize($real_path));
	// 한글 파일명은 filename* 로 전달 (구형 브라우저용 filename 도 함께)
	header('Content-Disposition: attachment; filename="' . rawurlencode($down_name) . '"; filename*=UTF-8\'\'' . rawurlencode($down_name));
	header('Content-Transfer-Encoding: binary');

	$fp = fopen($real_path, "rb");
	if ($fp === false) {
		download_deny('404 Not Found');
	}
	fpassthru($fp);
	fclose($fp);
