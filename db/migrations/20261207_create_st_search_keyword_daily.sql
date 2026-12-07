-- 인기 검색어 집계용 일별 검색 횟수 테이블
-- 날짜 + 검색어 + 화면(job: 채용공고 / resume: 인재정보) 조합마다 한 줄만 두고 검색 횟수(skd_cnt)를 올린다.
-- 검색이 아무리 많아도 줄 수는 "하루에 나온 서로 다른 검색어 수"만큼만 늘어난다. 회원 정보는 저장하지 않는다.
-- 실행: 개발 DB(dev.nowjob.co.kr)와 운영 DB 각각에 실행해야 한다. 운영 DB는 실행 전에 사용자 확인 필요 (DB 변경)
-- cron: 개발·운영 모두 매일 한 번 cleanup_search_keyword_log 실행 (cron_proc.php 주석의 crontab 줄 참고)
-- 보관 기간: 30일. 30일 지난 날짜의 줄은 cron_proc/cleanup_search_keyword_log 가 지운다.

CREATE TABLE IF NOT EXISTS st_search_keyword_daily (
  skd_date    DATE            NOT NULL COMMENT '검색 날짜',
  skd_keyword VARCHAR(50)     NOT NULL COMMENT '검색어 (앞뒤 공백 제거, 50자 이내)',
  skd_page    VARCHAR(10)     NOT NULL DEFAULT 'job' COMMENT '검색한 화면: job(채용공고) / resume(인재정보)',
  skd_cnt     INT UNSIGNED    NOT NULL DEFAULT 0 COMMENT '그날 검색 횟수',
  PRIMARY KEY (skd_date, skd_keyword, skd_page)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 참고: 앞서 만들었던 st_search_keyword_log 테이블은 운영·개발 DB 어디에도 만들지 않는다.
-- 이미 만들어졌다면 아래 명령으로 지운다.
-- DROP TABLE IF EXISTS st_search_keyword_log;
