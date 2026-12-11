-- location_data 행정동 이름 행 → 법정동 정리 (인천 신설 구·남동구·계양구, 전남광주 동구·서구)
-- 생성: 2026-12-11 02:57 / tools/location_bcode/generate_hjd_cleanup_sql.php
-- 선행 조건: docs/sql/20261211_location_data_bcode_load.sql, 20261211_location_data_fix_unmatched_rows.sql 적용
-- 적용 순서: 개발 DB → 확인 쿼리 → 서버에서 fill_coords.php 실행 → 좌표 SQL 적용 → 운영 DB에 같은 순서
-- 두 번 실행해도 결과 같음.
-- 개발 적용일: 2026-12-11 (확인 쿼리 기대값 일치. 이어서 fill_coords.php로 122행 좌표 채움 → 20261212_location_data_coords.sql, b_latitude IS NULL 0)
--
-- 확인 쿼리:
-- SELECT COUNT(*) FROM location_data WHERE step = 3 AND bcode = '';   -- 0
-- SELECT CONCAT(sido_name, ' ', gugun_name) AS gu, COUNT(*) AS cnt, SUM(b_latitude IS NULL) AS null_coord
-- FROM location_data WHERE step = 3 AND CONCAT(sido_name, ' ', gugun_name) IN (
--   '인천광역시 제물포구', '인천광역시 영종구', '인천광역시 검단구', '인천광역시 서해구', '인천광역시 남동구', '인천광역시 계양구', '전남광주통합특별시 동구', '전남광주통합특별시 서구')
-- GROUP BY gu;
--
-- 구별 기대 행 수 (기존 - 삭제 + 추가 = 기대):
--   인천광역시 제물포구  21 - 18 + 48 =  51
--   인천광역시 영종구   6 -  6 +  8 =   8
--   인천광역시 검단구   7 -  4 +  7 =  10
--   인천광역시 서해구   9 -  0 +  2 =  11
--   인천광역시 남동구  13 -  2 +  0 =  11
--   인천광역시 계양구  25 -  2 +  0 =  23
--   전남광주통합특별시 동구  13 - 11 + 32 =  34
--   전남광주통합특별시 서구  17 - 12 + 13 =  18
--
-- 요약: delete=55 insert=110

-- 1) 행정동 이름 행 삭제 (55행, no와 search_b_dong을 함께 확인)
DELETE FROM location_data WHERE no = 12038 AND search_b_dong = '인천광역시 제물포구 연안동';
DELETE FROM location_data WHERE no = 12039 AND search_b_dong = '인천광역시 제물포구 신흥동';
DELETE FROM location_data WHERE no = 12040 AND search_b_dong = '인천광역시 제물포구 신흥동';
DELETE FROM location_data WHERE no = 12042 AND search_b_dong = '인천광역시 제물포구 동인천동';
DELETE FROM location_data WHERE no = 12043 AND search_b_dong = '인천광역시 제물포구 개항동';
DELETE FROM location_data WHERE no = 12045 AND search_b_dong = '인천광역시 제물포구 화수1화평동';
DELETE FROM location_data WHERE no = 12046 AND search_b_dong = '인천광역시 제물포구 화수2동';
DELETE FROM location_data WHERE no = 12047 AND search_b_dong = '인천광역시 제물포구 송현2동';
DELETE FROM location_data WHERE no = 12048 AND search_b_dong = '인천광역시 제물포구 송현1동';
DELETE FROM location_data WHERE no = 12049 AND search_b_dong = '인천광역시 제물포구 송현1·2동';
DELETE FROM location_data WHERE no = 12050 AND search_b_dong = '인천광역시 제물포구 화수1·화평동';
DELETE FROM location_data WHERE no = 12051 AND search_b_dong = '인천광역시 제물포구 송현3동';
DELETE FROM location_data WHERE no = 12052 AND search_b_dong = '인천광역시 제물포구 송림1동';
DELETE FROM location_data WHERE no = 12053 AND search_b_dong = '인천광역시 제물포구 송림2동';
DELETE FROM location_data WHERE no = 12054 AND search_b_dong = '인천광역시 제물포구 송림3·5동';
DELETE FROM location_data WHERE no = 12055 AND search_b_dong = '인천광역시 제물포구 송림4동';
DELETE FROM location_data WHERE no = 12056 AND search_b_dong = '인천광역시 제물포구 송림6동';
DELETE FROM location_data WHERE no = 12057 AND search_b_dong = '인천광역시 제물포구 금창동';
DELETE FROM location_data WHERE no = 12059 AND search_b_dong = '인천광역시 영종구 영종동';
DELETE FROM location_data WHERE no = 12060 AND search_b_dong = '인천광역시 영종구 영종1동';
DELETE FROM location_data WHERE no = 12061 AND search_b_dong = '인천광역시 영종구 영종2동';
DELETE FROM location_data WHERE no = 12062 AND search_b_dong = '인천광역시 영종구 운서1동';
DELETE FROM location_data WHERE no = 12063 AND search_b_dong = '인천광역시 영종구 운서2동';
DELETE FROM location_data WHERE no = 12064 AND search_b_dong = '인천광역시 영종구 용유동';
DELETE FROM location_data WHERE no = 12065 AND search_b_dong = '인천광역시 남동구 논현고잔동';
DELETE FROM location_data WHERE no = 12066 AND search_b_dong = '인천광역시 남동구 장수서창동';
DELETE FROM location_data WHERE no = 12067 AND search_b_dong = '인천광역시 계양구 작전서운동';
DELETE FROM location_data WHERE no = 12068 AND search_b_dong = '인천광역시 계양구 계양동';
DELETE FROM location_data WHERE no = 12078 AND search_b_dong = '인천광역시 검단구 검단동';
DELETE FROM location_data WHERE no = 12079 AND search_b_dong = '인천광역시 검단구 불로대곡동';
DELETE FROM location_data WHERE no = 12082 AND search_b_dong = '인천광역시 검단구 오류왕길동';
DELETE FROM location_data WHERE no = 12084 AND search_b_dong = '인천광역시 검단구 아라동';
DELETE FROM location_data WHERE no = 12095 AND search_b_dong = '전남광주통합특별시 동구 충장동';
DELETE FROM location_data WHERE no = 12097 AND search_b_dong = '전남광주통합특별시 동구 계림1동';
DELETE FROM location_data WHERE no = 12098 AND search_b_dong = '전남광주통합특별시 동구 계림2동';
DELETE FROM location_data WHERE no = 12099 AND search_b_dong = '전남광주통합특별시 동구 산수1동';
DELETE FROM location_data WHERE no = 12100 AND search_b_dong = '전남광주통합특별시 동구 산수2동';
DELETE FROM location_data WHERE no = 12101 AND search_b_dong = '전남광주통합특별시 동구 지산1동';
DELETE FROM location_data WHERE no = 12102 AND search_b_dong = '전남광주통합특별시 동구 지산2동';
DELETE FROM location_data WHERE no = 12103 AND search_b_dong = '전남광주통합특별시 동구 서남동';
DELETE FROM location_data WHERE no = 12105 AND search_b_dong = '전남광주통합특별시 동구 학운동';
DELETE FROM location_data WHERE no = 12106 AND search_b_dong = '전남광주통합특별시 동구 지원1동';
DELETE FROM location_data WHERE no = 12107 AND search_b_dong = '전남광주통합특별시 동구 지원2동';
DELETE FROM location_data WHERE no = 12109 AND search_b_dong = '전남광주통합특별시 서구 양3동';
DELETE FROM location_data WHERE no = 12110 AND search_b_dong = '전남광주통합특별시 서구 농성1동';
DELETE FROM location_data WHERE no = 12111 AND search_b_dong = '전남광주통합특별시 서구 농성2동';
DELETE FROM location_data WHERE no = 12113 AND search_b_dong = '전남광주통합특별시 서구 유덕동';
DELETE FROM location_data WHERE no = 12115 AND search_b_dong = '전남광주통합특별시 서구 상무1동';
DELETE FROM location_data WHERE no = 12116 AND search_b_dong = '전남광주통합특별시 서구 상무2동';
DELETE FROM location_data WHERE no = 12117 AND search_b_dong = '전남광주통합특별시 서구 화정1동';
DELETE FROM location_data WHERE no = 12118 AND search_b_dong = '전남광주통합특별시 서구 화정2동';
DELETE FROM location_data WHERE no = 12119 AND search_b_dong = '전남광주통합특별시 서구 화정3동';
DELETE FROM location_data WHERE no = 12120 AND search_b_dong = '전남광주통합특별시 서구 화정4동';
DELETE FROM location_data WHERE no = 12122 AND search_b_dong = '전남광주통합특별시 서구 금호1동';
DELETE FROM location_data WHERE no = 12123 AND search_b_dong = '전남광주통합특별시 서구 금호2동';

-- 2) 빠진 법정동 추가 (110행, 좌표는 NULL → fill_coords.php로 채움, 같은 bcode가 있으면 건너뜀)
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '화수동', '인천광역시 제물포구 화수동', NULL, NULL, '2812510200'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812510200');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '송현동', '인천광역시 제물포구 송현동', NULL, NULL, '2812510300'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812510300');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '화평동', '인천광역시 제물포구 화평동', NULL, NULL, '2812510400'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812510400');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '창영동', '인천광역시 제물포구 창영동', NULL, NULL, '2812510500'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812510500');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '금곡동', '인천광역시 제물포구 금곡동', NULL, NULL, '2812510600'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812510600');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '송림동', '인천광역시 제물포구 송림동', NULL, NULL, '2812510700'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812510700');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '중앙동1가', '인천광역시 제물포구 중앙동1가', NULL, NULL, '2812510800'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812510800');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '중앙동2가', '인천광역시 제물포구 중앙동2가', NULL, NULL, '2812510900'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812510900');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '중앙동3가', '인천광역시 제물포구 중앙동3가', NULL, NULL, '2812511000'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812511000');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '중앙동4가', '인천광역시 제물포구 중앙동4가', NULL, NULL, '2812511100'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812511100');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '해안동1가', '인천광역시 제물포구 해안동1가', NULL, NULL, '2812511200'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812511200');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '해안동2가', '인천광역시 제물포구 해안동2가', NULL, NULL, '2812511300'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812511300');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '해안동3가', '인천광역시 제물포구 해안동3가', NULL, NULL, '2812511400'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812511400');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '해안동4가', '인천광역시 제물포구 해안동4가', NULL, NULL, '2812511500'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812511500');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '관동1가', '인천광역시 제물포구 관동1가', NULL, NULL, '2812511600'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812511600');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '관동2가', '인천광역시 제물포구 관동2가', NULL, NULL, '2812511700'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812511700');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '관동3가', '인천광역시 제물포구 관동3가', NULL, NULL, '2812511800'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812511800');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '항동1가', '인천광역시 제물포구 항동1가', NULL, NULL, '2812511900'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812511900');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '항동2가', '인천광역시 제물포구 항동2가', NULL, NULL, '2812512000'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812512000');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '항동3가', '인천광역시 제물포구 항동3가', NULL, NULL, '2812512100'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812512100');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '항동4가', '인천광역시 제물포구 항동4가', NULL, NULL, '2812512200'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812512200');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '항동5가', '인천광역시 제물포구 항동5가', NULL, NULL, '2812512300'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812512300');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '항동6가', '인천광역시 제물포구 항동6가', NULL, NULL, '2812512400'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812512400');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '항동7가', '인천광역시 제물포구 항동7가', NULL, NULL, '2812512500'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812512500');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '송학동1가', '인천광역시 제물포구 송학동1가', NULL, NULL, '2812512600'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812512600');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '송학동2가', '인천광역시 제물포구 송학동2가', NULL, NULL, '2812512700'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812512700');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '송학동3가', '인천광역시 제물포구 송학동3가', NULL, NULL, '2812512800'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812512800');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '사동', '인천광역시 제물포구 사동', NULL, NULL, '2812512900'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812512900');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '신생동', '인천광역시 제물포구 신생동', NULL, NULL, '2812513000'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812513000');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '답동', '인천광역시 제물포구 답동', NULL, NULL, '2812513200'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812513200');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '신흥동1가', '인천광역시 제물포구 신흥동1가', NULL, NULL, '2812513300'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812513300');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '신흥동2가', '인천광역시 제물포구 신흥동2가', NULL, NULL, '2812513400'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812513400');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '신흥동3가', '인천광역시 제물포구 신흥동3가', NULL, NULL, '2812513500'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812513500');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '선화동', '인천광역시 제물포구 선화동', NULL, NULL, '2812513600'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812513600');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '유동', '인천광역시 제물포구 유동', NULL, NULL, '2812513700'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812513700');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '도원동', '인천광역시 제물포구 도원동', NULL, NULL, '2812513900'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812513900');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '내동', '인천광역시 제물포구 내동', NULL, NULL, '2812514000'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812514000');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '경동', '인천광역시 제물포구 경동', NULL, NULL, '2812514100'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812514100');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '용동', '인천광역시 제물포구 용동', NULL, NULL, '2812514200'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812514200');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '인현동', '인천광역시 제물포구 인현동', NULL, NULL, '2812514300'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812514300');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '전동', '인천광역시 제물포구 전동', NULL, NULL, '2812514400'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812514400');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '북성동1가', '인천광역시 제물포구 북성동1가', NULL, NULL, '2812514500'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812514500');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '북성동2가', '인천광역시 제물포구 북성동2가', NULL, NULL, '2812514600'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812514600');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '북성동3가', '인천광역시 제물포구 북성동3가', NULL, NULL, '2812514700'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812514700');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '선린동', '인천광역시 제물포구 선린동', NULL, NULL, '2812514800'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812514800');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '송월동1가', '인천광역시 제물포구 송월동1가', NULL, NULL, '2812514900'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812514900');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '송월동2가', '인천광역시 제물포구 송월동2가', NULL, NULL, '2812515000'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812515000');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '제물포구', '송월동3가', '인천광역시 제물포구 송월동3가', NULL, NULL, '2812515100'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2812515100');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '영종구', '중산동', '인천광역시 영종구 중산동', NULL, NULL, '2815510100'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2815510100');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '영종구', '운남동', '인천광역시 영종구 운남동', NULL, NULL, '2815510200'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2815510200');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '영종구', '운서동', '인천광역시 영종구 운서동', NULL, NULL, '2815510300'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2815510300');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '영종구', '운북동', '인천광역시 영종구 운북동', NULL, NULL, '2815510400'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2815510400');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '영종구', '을왕동', '인천광역시 영종구 을왕동', NULL, NULL, '2815510500'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2815510500');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '영종구', '남북동', '인천광역시 영종구 남북동', NULL, NULL, '2815510600'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2815510600');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '영종구', '덕교동', '인천광역시 영종구 덕교동', NULL, NULL, '2815510700'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2815510700');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '영종구', '무의동', '인천광역시 영종구 무의동', NULL, NULL, '2815510800'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2815510800');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '검단구', '백석동', '인천광역시 검단구 백석동', NULL, NULL, '2829010100'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2829010100');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '검단구', '시천동', '인천광역시 검단구 시천동', NULL, NULL, '2829010200'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2829010200');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '검단구', '대곡동', '인천광역시 검단구 대곡동', NULL, NULL, '2829010600'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2829010600');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '검단구', '금곡동', '인천광역시 검단구 금곡동', NULL, NULL, '2829010700'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2829010700');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '검단구', '오류동', '인천광역시 검단구 오류동', NULL, NULL, '2829010800'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2829010800');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '검단구', '왕길동', '인천광역시 검단구 왕길동', NULL, NULL, '2829010900'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2829010900');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '검단구', '불로동', '인천광역시 검단구 불로동', NULL, NULL, '2829011000'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2829011000');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '서해구', '공촌동', '인천광역시 서해구 공촌동', NULL, NULL, '2827510300'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2827510300');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '인천광역시', '서해구', '심곡동', '인천광역시 서해구 심곡동', NULL, NULL, '2827510500'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2827510500');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '대인동', '전남광주통합특별시 동구 대인동', NULL, NULL, '1221010100'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221010100');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '금남로5가', '전남광주통합특별시 동구 금남로5가', NULL, NULL, '1221010200'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221010200');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '충장로5가', '전남광주통합특별시 동구 충장로5가', NULL, NULL, '1221010300'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221010300');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '수기동', '전남광주통합특별시 동구 수기동', NULL, NULL, '1221010400'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221010400');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '대의동', '전남광주통합특별시 동구 대의동', NULL, NULL, '1221010500'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221010500');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '궁동', '전남광주통합특별시 동구 궁동', NULL, NULL, '1221010600'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221010600');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '장동', '전남광주통합특별시 동구 장동', NULL, NULL, '1221010700'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221010700');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '계림동', '전남광주통합특별시 동구 계림동', NULL, NULL, '1221010900'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221010900');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '산수동', '전남광주통합특별시 동구 산수동', NULL, NULL, '1221011000'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221011000');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '지산동', '전남광주통합특별시 동구 지산동', NULL, NULL, '1221011100'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221011100');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '남동', '전남광주통합특별시 동구 남동', NULL, NULL, '1221011200'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221011200');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '광산동', '전남광주통합특별시 동구 광산동', NULL, NULL, '1221011300'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221011300');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '금동', '전남광주통합특별시 동구 금동', NULL, NULL, '1221011400'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221011400');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '호남동', '전남광주통합특별시 동구 호남동', NULL, NULL, '1221011500'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221011500');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '불로동', '전남광주통합특별시 동구 불로동', NULL, NULL, '1221011600'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221011600');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '황금동', '전남광주통합특별시 동구 황금동', NULL, NULL, '1221011700'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221011700');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '서석동', '전남광주통합특별시 동구 서석동', NULL, NULL, '1221011800'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221011800');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '소태동', '전남광주통합특별시 동구 소태동', NULL, NULL, '1221011900'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221011900');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '용연동', '전남광주통합특별시 동구 용연동', NULL, NULL, '1221012000'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221012000');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '운림동', '전남광주통합특별시 동구 운림동', NULL, NULL, '1221012100'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221012100');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '월남동', '전남광주통합특별시 동구 월남동', NULL, NULL, '1221012300'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221012300');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '선교동', '전남광주통합특별시 동구 선교동', NULL, NULL, '1221012400'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221012400');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '내남동', '전남광주통합특별시 동구 내남동', NULL, NULL, '1221012500'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221012500');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '용산동', '전남광주통합특별시 동구 용산동', NULL, NULL, '1221012600'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221012600');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '충장로1가', '전남광주통합특별시 동구 충장로1가', NULL, NULL, '1221012700'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221012700');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '충장로2가', '전남광주통합특별시 동구 충장로2가', NULL, NULL, '1221012800'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221012800');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '충장로3가', '전남광주통합특별시 동구 충장로3가', NULL, NULL, '1221012900'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221012900');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '충장로4가', '전남광주통합특별시 동구 충장로4가', NULL, NULL, '1221013000'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221013000');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '금남로1가', '전남광주통합특별시 동구 금남로1가', NULL, NULL, '1221013100'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221013100');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '금남로2가', '전남광주통합특별시 동구 금남로2가', NULL, NULL, '1221013200'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221013200');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '금남로3가', '전남광주통합특별시 동구 금남로3가', NULL, NULL, '1221013300'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221013300');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '동구', '금남로4가', '전남광주통합특별시 동구 금남로4가', NULL, NULL, '1221013400'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1221013400');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '서구', '농성동', '전남광주통합특별시 서구 농성동', NULL, NULL, '1224010600'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1224010600');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '서구', '유촌동', '전남광주통합특별시 서구 유촌동', NULL, NULL, '1224011600'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1224011600');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '서구', '덕흥동', '전남광주통합특별시 서구 덕흥동', NULL, NULL, '1224011700'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1224011700');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '서구', '쌍촌동', '전남광주통합특별시 서구 쌍촌동', NULL, NULL, '1224011800'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1224011800');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '서구', '화정동', '전남광주통합특별시 서구 화정동', NULL, NULL, '1224011900'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1224011900');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '서구', '내방동', '전남광주통합특별시 서구 내방동', NULL, NULL, '1224012100'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1224012100');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '서구', '세하동', '전남광주통합특별시 서구 세하동', NULL, NULL, '1224012600'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1224012600');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '서구', '용두동', '전남광주통합특별시 서구 용두동', NULL, NULL, '1224012700'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1224012700');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '서구', '벽진동', '전남광주통합특별시 서구 벽진동', NULL, NULL, '1224012900'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1224012900');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '서구', '금호동', '전남광주통합특별시 서구 금호동', NULL, NULL, '1224013000'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1224013000');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '서구', '마륵동', '전남광주통합특별시 서구 마륵동', NULL, NULL, '1224013100'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1224013100');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '서구', '매월동', '전남광주통합특별시 서구 매월동', NULL, NULL, '1224013200'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1224013200');
INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
 SELECT 3, '전남광주통합특별시', '서구', '동천동', '전남광주통합특별시 서구 동천동', NULL, NULL, '1224013300'
  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '1224013300');
