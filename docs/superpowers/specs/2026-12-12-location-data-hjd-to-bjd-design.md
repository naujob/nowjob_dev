# location_data 행정동 행 → 법정동 체계 정리 (설계)

작성: 2026-12-12. 선행: `2026-12-11-location-data-bcode-load-design.md`(법정동코드 적재, 완료).

## 1. 배경과 목적

법정동코드 적재 후 `location_data`에 코드가 빈 행은 행정동 이름으로 들어간 55행뿐이다
(인천 신설 구 제물포구·영종구·검단구 + 남동구·계양구 일부, 전남광주 동구·서구).
행정동 코드를 별도로 도입하지 않기로 결정(2026-12-12)했으므로, 이 행들을 지우고
해당 구의 법정동 명단을 행정안전부 파일대로 채워 팝업 전체를 법정동 한 체계로 맞춘다.

## 2. 목표 / 비목표

- 목표: 대상 7개 구의 step 3 행 = 행안부 '존재' 법정동(리 제외) 전부, 모두 bcode 보유, 좌표 보유
- 비목표: 행정동 코드(`hcode`) 도입, 팝업 UI 변경, 검색 쿼리 변경, 다른 시도 정리

## 3. 접근 (선택: A)

- A. 행정동 행 삭제 + 빠진 법정동 전부 추가 (행안부 명단과 1:1) — **선택**. 서울 종로구 등 다른 지역과 같은 기준.
- B. 행정동 행을 대표 법정동 하나로 이름만 바꾸기 — 작은 법정동이 팝업에 없어 카카오 결과와 어긋남. 기각.

## 4. 데이터 변경

대상 구: 인천 제물포구(51), 영종구(8), 검단구(10), 서해구(11), 남동구, 계양구, 전남광주 동구(34), 서구(18). 괄호는 행안부 법정동 수.

| 작업 | 규칙 |
|---|---|
| 삭제 | 대상 구의 step 3 행 중 법정동코드 매칭(`lb_match_code`)이 빈 행. 55행. |
| 추가 | 행안부 파일의 `{시도} {구} {동}` 중 step 3 형식(뒤 2자리 00, 리 제외)이고 같은 이름의 행이 없는 것. 110행(생성 결과: 제물포 48, 영종 8, 검단 7, 서해 2, 광주 동구 32, 서구 13). `step=3`, `search_b_dong`은 `{시도} {구} {동}`, 좌표 NULL, bcode 채움. |
| 좌표 | 2단계 스크립트가 카카오 주소검색으로 채운다(아래). |

옛 인천 중구·동구·서구, 옛 광주 동구·서구 행은 이미 없다(덤프 확인). 겹침 없음.

## 5. 두 단계 산출물

1. `tools/location_bcode/generate_hjd_cleanup_sql.php` (로컬 CLI)
   → `docs/sql/20261212_location_data_hjd_to_bjd.sql` (DELETE 55 + INSERT 110, 재실행 안전:
   DELETE는 `no AND search_b_dong` 조건, INSERT는 `WHERE NOT EXISTS (같은 bcode)`).
2. `tools/location_bcode/fill_coords.php` (개발 서버 CLI)
   - DB 접속: `application/common/config/{ENVIRONMENT}/database.php`의 `default` 그룹(mysqli). ENVIRONMENT는 인자(기본 development).
   - 카카오 키: `st_setting` (`st_group='카카오'`, `st_key='REST_API_KEY'`).
   - 대상: `bcode <> '' AND b_latitude IS NULL`인 step 3 행.
   - 호출: `/v2/local/search/address.json?query={search_b_dong}`; 응답 `documents[].address.b_code`가 행의 bcode와 같은 문서의 `x`(경도)·`y`(위도)만 채택. 없으면 건너뛰고 보고.
   - 출력: stdout에 `UPDATE location_data SET b_latitude = {y}, b_longitude = {x} WHERE no = {no} AND b_latitude IS NULL;`. DB에 직접 쓰지 않는다. 호출 간 100ms 대기.
   - 실행: `cd /website/dev_nowapk && php tools/location_bcode/fill_coords.php > docs/sql/20261212_location_data_coords.sql`
   - 순수 함수 `lb_pick_kakao_coord(array $resp, string $bcode): ?array` 는 lib.php에 두고 테스트한다.

## 6. 검증

- 생성 SQL 적용 후: `SELECT COUNT(*) FROM location_data WHERE bcode = '' ` → 0
- 구별 step 3 행 수가 행안부 수와 같음(제물포구 51, 영종구 8, 검단구 10, 서해구 11, 동구 34, 서구 18)
- 좌표 SQL 적용 후: `SELECT COUNT(*) FROM location_data WHERE bcode <> '' AND b_latitude IS NULL` → 0 (건너뛴 행은 보고서로)
- 화면: 팝업에서 제물포구 → 중앙동1가 선택 시 코드·좌표가 DB 값으로 저장

## 7. 운영 반영 순서

1) `20261212_location_data_hjd_to_bjd.sql` 2) `20261212_location_data_coords.sql`(개발 서버에서 생성한 파일 그대로). 운영에서는 카카오 호출 없음.
