-- st_address.ad_bcode 백필 1단계: location_data JOIN으로 동네 이름 행 채우기
-- 생성: 2026-12-11 / tools/location_bcode/backfill 계획
-- 선행 조건: 20261210_add_ad_bcode_to_st_address.sql, 20261212_location_data_hjd_to_bjd.sql, 20261212_location_data_coords.sql 적용
-- 적용 대상: 개발 DB → 운영 DB (카카오 API 없이 실행 가능)
-- 2단계(카카오 호출): 운영 서버에서 php tools/location_bcode/fill_ad_bcode.php production > docs/sql/20261212_backfill_ad_bcode_kakao.sql
-- 개발 적용일: (적용 후 기록)
--
-- 원리: ad_jibun이 "서울특별시 강남구 역삼동"처럼 동 이름 그대로인 행은
--       location_data.search_b_dong과 정확히 일치 → bcode를 직접 가져온다.
--       카카오 API 호출 없음. 재실행 안전(이미 채워진 행은 건드리지 않음).
--
-- 확인 쿼리:
-- SELECT ad_type, COUNT(*) AS total, SUM(ad_bcode = '') AS still_empty
-- FROM st_address GROUP BY ad_type;

UPDATE st_address a
JOIN location_data l
  ON l.search_b_dong = a.ad_jibun
  AND l.bcode != ''
  AND l.step = 3
SET a.ad_bcode = l.bcode
WHERE a.ad_bcode = ''
  AND a.ad_jibun != '';
