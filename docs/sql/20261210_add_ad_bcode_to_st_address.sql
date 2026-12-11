-- ------------------------------------------------------------
-- 법정동 코드(10자리) 컬럼 추가
-- 목적: 주소 입력 정규화 작업에서 st_address에 법정동 코드를 함께 저장하고,
--       location_data에는 다음 단계 적재를 위한 빈 컬럼을 미리 준비한다.
-- 설계: docs/superpowers/specs/2026-12-10-address-input-normalization-design.md
-- 적용 순서: 개발 DB(dev) 먼저 적용 → 코드 검증 후 운영 DB는 사용자가 직접 적용
-- ------------------------------------------------------------

-- st_address: 저장되는 모든 주소에 법정동 코드 (없으면 '')
ALTER TABLE st_address
  ADD COLUMN ad_bcode CHAR(10) NOT NULL DEFAULT '' COMMENT '법정동코드 10자리' AFTER ad_doro,
  ADD KEY idx_st_address_bcode (ad_bcode);

-- location_data: 컬럼만 추가. 데이터 적재와 지역 팝업 연동은 다음 단계
ALTER TABLE location_data
  ADD COLUMN bcode CHAR(10) NOT NULL DEFAULT '' COMMENT '법정동코드 10자리 (적재 전)',
  ADD KEY idx_location_data_bcode (bcode);

-- 확인
-- SHOW COLUMNS FROM st_address LIKE 'ad_bcode';
-- SHOW COLUMNS FROM location_data LIKE 'bcode';
