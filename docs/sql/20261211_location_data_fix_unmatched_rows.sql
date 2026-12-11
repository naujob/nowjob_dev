-- location_data 미매칭 행 정리 (법정동코드 적재 후 남은 비행정동 3건)
-- 선행 조건: docs/sql/20261211_location_data_bcode_load.sql 적용
-- 적용 순서: 개발 DB → 아래 확인 쿼리 → 운영 DB. 두 번 실행해도 결과 같음.
-- 근거: 행안부 법정동코드 전체자료(2026-11-11)
--   4159012900 경기도 화성시 오산동          폐지 (동탄구 오산동 4159710400도 폐지)
--   4117300100 경기도 안양시 동안구 안양동   폐지 (안양동은 만안구에만 존재, no 2458)
--   4159510300 경기도 화성시 병점구 능동     존재
--   4159710100 경기도 화성시 동탄구 능동     존재 (옛 화성시 능동 4159011800이 두 구로 나뉨)

-- 1) 폐지된 동 삭제
DELETE FROM location_data WHERE no = 3200 AND search_b_dong = '경기도 화성시 오산동';
DELETE FROM location_data WHERE no = 2474 AND search_b_dong = '경기도 안양시 동안구 안양동';

-- 2) 화성시 능동: 기존 행은 동탄구로 지정, 병점구 능동은 새 행 추가
--    기존 좌표(37.2090, 127.0603)는 분할 전 능동 중심이라 두 구 경계 부근이다.
--    동탄구 행은 그대로 두고, 병점구 행은 좌표를 비워 화면에서 카카오로 보충한다.
UPDATE location_data
   SET gugun_name = '화성시 동탄구', bcode = '4159710100'
 WHERE no = 3182 AND bcode = '';

INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)
SELECT 3, '경기도', '화성시 병점구', '능동', '경기도 화성시 능동', NULL, NULL, '4159510300'
 WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '4159510300');

-- 확인 쿼리:
-- SELECT no, gugun_name, b_dong_name, search_b_dong, bcode, b_latitude, b_longitude
-- FROM location_data WHERE search_b_dong = '경기도 화성시 능동';            -- 2행 (동탄구/병점구)
-- SELECT COUNT(*) FROM location_data WHERE no IN (3200, 2474);          -- 0
-- SELECT COUNT(*) FROM location_data WHERE bcode = '' AND no < 12036;    -- 0 (남은 빈 코드는 행정동 행뿐)
