<?php
/**
 * 인기 검색어 집계 (st_search_keyword_daily)
 * 날짜 + 검색어 + 화면(job/resume)별로 한 줄을 두고 검색 횟수만 올린다. 회원 정보는 저장하지 않는다.
 */
class keywordModel extends MY_Model
{
	// 인기 검색어 집계 기간(일), 결과 캐시 시간(초), 보여 줄 개수, 보관 기간(일)
	const POPULAR_DAYS = 7;
	const POPULAR_CACHE_SEC = 3600;
	const POPULAR_LIMIT = 4;
	const POPULAR_MIN_TODAY = 10; // 오늘 검색이 이 건수 이상이면 오늘만 집계, 미만이면 최근 7일로 집계
		const RETENTION_DAYS = 30;

	function __construct()
	{
		parent::__construct();
	}

	# 검색 한 건 반영: 오늘 날짜의 (검색어, 화면) 줄이 있으면 횟수 +1, 없으면 새 줄을 만든다
	function insertSearchKeyword($keyword, $page)
	{
		$sql = "INSERT INTO st_search_keyword_daily (skd_date, skd_keyword, skd_page, skd_cnt)
				VALUES (?, ?, ?, 1)
				ON DUPLICATE KEY UPDATE skd_cnt = skd_cnt + 1";
		return $this->db->query($sql, [date("Y-m-d"), $keyword, $page]);
	}

	# 인기 검색어 상위 N개. 오늘 검색이 POPULAR_MIN_TODAY건 이상이면 오늘만, 적으면 최근 7일로 집계한다
	# (같은 검색어는 날짜별 횟수를 합산, 횟수가 같으면 최근 검색 순)
	function getPopularKeywords($limit)
	{
		$today = date("Y-m-d");
		$today_total = $this->db->query("SELECT COALESCE(SUM(skd_cnt), 0) AS total FROM st_search_keyword_daily WHERE skd_date = ?", [$today]);
		if ($today_total === false) {
			return []; // DB 오류면 빈 집계로 보고 기본값을 쓴다
		}
		$row = $today_total->row_array();
		$today_count = isset($row["total"]) ? (int) $row["total"] : 0;

		$days = ($today_count >= self::POPULAR_MIN_TODAY) ? 1 : (int) self::POPULAR_DAYS;
		$since = date("Y-m-d", strtotime("-" . ($days - 1) . " days"));
		$sql = "SELECT skd_keyword, SUM(skd_cnt) AS cnt, MAX(skd_date) AS last_date
				FROM st_search_keyword_daily
				WHERE skd_date >= ?
				GROUP BY skd_keyword
				ORDER BY cnt DESC, last_date DESC
				LIMIT " . (int) $limit;
		$query = $this->db->query($sql, [$since]);
		if ($query === false) {
			return []; // DB 오류면 빈 집계로 보고 기본값을 쓴다
		}
		return $query->result_array();
	}

	# 보관 기간(30일)이 지난 날짜의 줄을 한 번에 최대 $batch건 삭제하고, 지운 건수를 돌려준다 (cron에서 호출)
	function deleteExpiredKeywords($batch = 5000)
	{
		$before = date("Y-m-d", strtotime("-" . (int) self::RETENTION_DAYS . " days"));
		$this->db->query("DELETE FROM st_search_keyword_daily WHERE skd_date < ? LIMIT " . (int) $batch, [$before]);
		return (int) $this->db->affected_rows();
	}

	# 인기 검색어 목록 (파일 캐시 1시간). 집계 결과가 없으면 빈 배열을 돌려준다
	function getPopularKeywordList()
	{
		$cache_dir = APPPATH . 'cache';
		if (!is_dir($cache_dir)) {
			@mkdir($cache_dir, 0755, true); // 캐시 폴더가 없으면 만든다 (없어도 화면은 동작함)
		}
		$cache_file = $cache_dir . '/popular_search_keywords.json';
		if (is_file($cache_file) && (time() - filemtime($cache_file)) < self::POPULAR_CACHE_SEC) {
			$cached = json_decode((string) file_get_contents($cache_file), true);
			// 빈 결과는 캐시로 쓰지 않는다 (데이터가 생겨도 1시간 동안 안 보이는 문제 방지)
			if (is_array($cached) && count($cached) > 0) {
				return $cached;
			}
		}

		$rows = $this->getPopularKeywords(self::POPULAR_LIMIT);
		$words = [];
		foreach ($rows as $row) {
			$words[] = $row["skd_keyword"];
		}

		// 결과가 있을 때만 캐시에 쓴다. 캐시 쓰기 실패해도 화면은 그대로 동작한다
		if (count($words) > 0) {
			@file_put_contents($cache_file, json_encode($words, JSON_UNESCAPED_UNICODE));
		}
		return $words;
	}
}
