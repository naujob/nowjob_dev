-- 인기 검색어 관리 테이블 (관리자 > 검색어 설정에서 등록·순서·노출을 관리한다)
-- 모바일 검색 팝업(_partial/keyword_search_popup.php)의 '인기 검색어' 구역에 노출 = Y 인 검색어를 pk_sort 순서로 보여 준다.
-- 최근 7일 검색 집계 상위 검색어(st_search_keyword_daily)는 이 목록과 별도로 자동 집계되어 함께 보인다.
-- 실행: 개발 DB(dev.nowjob.co.kr)와 운영 DB 각각에 실행해야 한다. 운영 DB는 실행 전에 사용자 확인 필요 (DB 변경)
-- 초기 데이터: 기존에 코드에 고정되어 있던 검색어 8개를 같은 순서로 넣는다 (팝업 화면이 바뀌지 않도록).

CREATE TABLE IF NOT EXISTS st_popular_keyword (
  pk_idx      INT UNSIGNED    NOT NULL AUTO_INCREMENT COMMENT '검색어 번호',
  pk_keyword  VARCHAR(50)     NOT NULL COMMENT '검색어 (앞뒤 공백 제거, 50자 이내, 중복 불가)',
  pk_sort     INT             NOT NULL DEFAULT 0 COMMENT '노출 순서 (작을수록 앞)',
  pk_use_yn   CHAR(1)         NOT NULL DEFAULT 'Y' COMMENT '노출 여부: Y(노출) / N(숨김)',
  reg_dt      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '등록일시',
  PRIMARY KEY (pk_idx),
  UNIQUE KEY uk_pk_keyword (pk_keyword),
  KEY idx_pk_sort (pk_sort)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO st_popular_keyword (pk_keyword, pk_sort, pk_use_yn) VALUES
  ('생산', 1, 'Y'),
  ('월급', 2, 'Y'),
  ('주간', 3, 'Y'),
  ('당일지급', 4, 'Y'),
  ('공장', 5, 'Y'),
  ('일당', 6, 'Y'),
  ('정왕', 7, 'Y'),
  ('경기', 8, 'Y');
