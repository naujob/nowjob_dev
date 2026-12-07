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

	# 관리자가 설정한 인기 검색어 목록 (노출 순서대로). $use_only = true 면 노출(Y)인 것만 돌려준다
	function getManagedKeywordList($use_only = false)
	{
		$this->db->from('st_popular_keyword');
		if ($use_only) {
			$this->db->where('pk_use_yn', 'Y');
		}
		$this->db->order_by('pk_sort', 'ASC');
		$this->db->order_by('pk_idx', 'ASC');
		$query = $this->db->get();
		if ($query === false) {
			return []; // DB 오류면 빈 목록 (팝업의 인기 검색어 구역이 숨겨진다)
		}
		return $query->result_array();
	}

	# 검색어 한 건 조회 (없으면 빈 배열)
	function getManagedKeywordRow($pk_idx)
	{
		return $this->db_row('st_popular_keyword', ['pk_idx' => (int) $pk_idx]);
	}

	# 같은 검색어가 이미 있는지 확인한다. $except_idx 는 수정 중인 자기 자신을 뺄 때 쓴다
	function isManagedKeyword($keyword, $except_idx = 0)
	{
		$this->db->from('st_popular_keyword');
		$this->db->where('pk_keyword', $keyword);
		if ((int) $except_idx > 0) {
			$this->db->where('pk_idx !=', (int) $except_idx);
		}
		return $this->db->count_all_results() > 0;
	}

	# 검색어 등록: 노출 순서는 맨 뒤 (현재 최댓값 + 1)
	function insertManagedKeyword($keyword, $use_yn)
	{
		$this->db->select_max('pk_sort', 'max_sort');
		$row = $this->db->get('st_popular_keyword')->row_array();
		$sort = (isset($row['max_sort']) ? (int) $row['max_sort'] : 0) + 1;

		return $this->db_insert('st_popular_keyword', [
			'pk_keyword' => $keyword,
			'pk_sort' => $sort,
			'pk_use_yn' => $use_yn,
		]);
	}

	# 검색어 수정 (검색어 문구, 노출 여부)
	function updateManagedKeyword($pk_idx, $keyword, $use_yn)
	{
		return $this->db_update('st_popular_keyword', [
			'pk_keyword' => $keyword,
			'pk_use_yn' => $use_yn,
		], ['pk_idx' => (int) $pk_idx]);
	}

	# 검색어 삭제
	function deleteManagedKeyword($pk_idx)
	{
		return $this->db_delete('st_popular_keyword', ['pk_idx' => (int) $pk_idx]);
	}

	# 두 검색어의 노출 순서를 맞바꾼다 (▲▼ 버튼). 한쪽이 없으면 실패 코드를 돌려준다
	function swapManagedKeywordSort($pk_idx, $target_idx)
	{
		$current = $this->getManagedKeywordRow($pk_idx);
		$target = $this->getManagedKeywordRow($target_idx);
		if (empty($current) || empty($target)) {
			return ['code' => '90', 'msg' => '검색어를 찾을 수 없습니다.'];
		}

		$first = $this->db_update('st_popular_keyword', ['pk_sort' => $target['pk_sort']], ['pk_idx' => $current['pk_idx']]);
		if ($first['code'] != '00') {
			return $first;
		}
		return $this->db_update('st_popular_keyword', ['pk_sort' => $current['pk_sort']], ['pk_idx' => $target['pk_idx']]);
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
