<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * 치명 오류와 처리되지 않은 예외를 PHP 오류 로그에 남긴다.
 *
 * CI가 PHP 오류를 가로채 log_message()로 넘기는데 log_threshold=0이라 전부 버려졌다.
 * 그래서 화면이 깨져도(500) 원인이 어디에도 남지 않았다.
 * 여기서는 치명 오류·예외, 그리고 CI가 직접 띄우는 500 오류 화면(뷰 파일 없음 등)만 error_log()로 남긴다.
 * 경고(Warning)·Notice는 양이 많아 남기지 않는다.
 * 확인: grep "PHP_FATAL" /var/log/php-fpm/nowjob-prod-error.log
 */
class MY_Exceptions extends CI_Exceptions {

	// 치명 오류로 보는 PHP 오류 등급
	const FATAL_LEVELS = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR | E_RECOVERABLE_ERROR;

	// CI의 오류 기록 지점. 기존 동작(log_message)은 그대로 두고 치명 오류·예외만 추가로 남긴다
	public function log_exception($severity, $message, $filepath, $line)
	{
		parent::log_exception($severity, $message, $filepath, $line);

		// 처리되지 않은 예외는 CI가 등급을 문자열 'error'로 넘긴다
		$is_exception = ($severity === 'error');
		$is_fatal = (is_int($severity) && ($severity & self::FATAL_LEVELS) !== 0);
		if (!$is_exception && !$is_fatal) {
			return;
		}

		$label = $is_exception ? 'Exception' : (isset($this->levels[$severity]) ? $this->levels[$severity] : 'Error');
		$this->write_fatal_log($label, $message, $filepath . ':' . $line);
	}

	// CI가 직접 띄우는 오류 화면. 500 이상(뷰 파일 없음, DB 오류 등)이면 원인을 남긴다
	public function show_error($heading, $message, $template = 'error_general', $status_code = 500)
	{
		if ((int) $status_code >= 500) {
			$text = is_array($message) ? implode(' / ', $message) : (string) $message;
			$this->write_fatal_log('show_error(' . (int) $status_code . ')', $text, '');
		}
		return parent::show_error($heading, $message, $template, $status_code);
	}

	// 오류 한 건을 PHP 오류 로그에 한 줄로 남긴다 ($where: 파일:줄, 없으면 빈 문자열)
	private function write_fatal_log($label, $message, $where)
	{
		// 주소는 경로만 남긴다 (쿼리스트링에 개인정보·토큰이 실릴 수 있음)
		$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'CLI';
		$path = isset($_SERVER['REQUEST_URI']) ? (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '';
		$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';

		// 한 줄로 남기고 길이를 제한한다
		$text = preg_replace('/\s+/u', ' ', strip_tags((string) $message));
		if ($text === null) {
			$text = '(메시지 변환 실패)';
		}

		error_log(
			'[PHP_FATAL] ' . $label . ': ' . mb_substr($text, 0, 600)
			. ($where !== '' ? ' in ' . $where : '')
			. ' | ' . $method . ' ' . preg_replace('/[^A-Za-z0-9.:\-]/', '', $host)
			. preg_replace('/[^A-Za-z0-9_\/.\-]/', '', substr($path, 0, 200))
		);
	}
}
