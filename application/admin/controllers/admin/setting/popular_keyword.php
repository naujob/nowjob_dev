<?php
/**
 * 관리자 > 검색어 설정 (인기 검색어 관리)
 * 모바일 검색 팝업의 '인기 검색어' 구역에 보일 검색어를 등록·수정·숨김·삭제·순서변경한다.
 * 데이터: st_popular_keyword (db/migrations/20261207_create_st_popular_keyword.sql)
 */
// CI3는 파일 이름(popular_keyword)과 같은 클래스 이름(Popular_keyword)을 찾으므로 밑줄을 맞춘다 (version_policy.php → Version_policy 와 같은 규칙)
class Popular_keyword extends MY_Controller
{
	// 검색어 최대 길이 (테이블 컬럼 VARCHAR(50), 검색 로그와 같은 기준)
	const KEYWORD_MAX_LEN = 50;

	function __construct()
	{
		parent::__construct();

		//모델로드
		$this->load->model('keywordmodel', 'keyword_model');
	}

	//검색어 설정 목록 화면
	public function index()
	{
		//데이터 설정 (노출 여부와 관계없이 전부, 노출 순서대로)
		$data = [
			"result_list" => $this->keyword_model->getManagedKeywordList(false),
		];

		$this->layout->admin('admin/setting/popular_keyword/list', $data);
	}

	//검색어 등록 / 수정 / 삭제 / 순서변경 처리 (AJAX)
	public function proc()
	{
		//파라미터 설정
		$params = input_post_all();
		$proc_mode = isset($params["proc_mode"]) ? $params["proc_mode"] : "";

		//처리
		$result = ["code" => "90", "msg" => "잘못된 요청입니다."];

		if ($proc_mode == "insert" || $proc_mode == "update") {
			$pk_idx = ($proc_mode == "update") ? (int) $params["pk_idx"] : 0;
			$keyword = trim((string) $params["keyword"]);
			$use_yn = (isset($params["use_yn"]) && $params["use_yn"] == "N") ? "N" : "Y";

			//검색어 검사: 빈 값, 길이, 중복
			if ($keyword === "") {
				json_return("90", "검색어를 입력해주세요.", "");
				exit;
			}
			if (mb_strlen($keyword, "UTF-8") > self::KEYWORD_MAX_LEN) {
				json_return("90", "검색어는 " . self::KEYWORD_MAX_LEN . "자 이내로 입력해주세요.", "");
				exit;
			}
			if ($this->keyword_model->isManagedKeyword($keyword, $pk_idx)) {
				json_return("90", "이미 등록된 검색어입니다.", "");
				exit;
			}

			//저장
			if ($proc_mode == "insert") {
				$result = $this->keyword_model->insertManagedKeyword($keyword, $use_yn);
			} else {
				if ($this->keyword_model->getManagedKeywordRow($pk_idx) == null) {
					json_return("90", "검색어를 찾을 수 없습니다.", "");
					exit;
				}
				$result = $this->keyword_model->updateManagedKeyword($pk_idx, $keyword, $use_yn);
			}
		} else if ($proc_mode == "delete") {
			//삭제
			$result = $this->keyword_model->deleteManagedKeyword((int) $params["pk_idx"]);
		} else if ($proc_mode == "sort_change") {
			//순서변경 (▲▼: 현재 항목과 바로 옆 항목의 순서를 맞바꾼다)
			$result = $this->keyword_model->swapManagedKeywordSort((int) $params["pk_idx"], (int) $params["target_idx"]);
		}

		json_return($result["code"], $result["msg"], "");
	}
}
