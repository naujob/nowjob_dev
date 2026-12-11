# location_data 법정동 코드 적재 + 지역 팝업 코드 연결 — 구현 계획

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** `location_data`에 법정동 코드를 적재하는 SQL을 생성하고, 지역 팝업으로 고른 동을 서버 조회로 코드·좌표를 채우게 한다(카카오는 폴백).

**Architecture:** 로컬 PHP CLI 스크립트가 덤프와 행안부 파일을 이름으로 대조해 `docs/sql/…_load.sql`과 보고서를 만든다. 서버에는 주소 문자열 → 코드·좌표 엔드포인트 하나를 추가하고, 공통 JS 한 파일이 그것을 호출해 6개 화면의 기존 지오코더 흐름 앞단에 끼운다.

**Tech Stack:** PHP 8.3 CLI(생성 스크립트·테스트), CodeIgniter 3(`common_proc.php`), jQuery, MariaDB 10.11.

**Spec:** `docs/superpowers/specs/2026-12-11-location-data-bcode-load-design.md`

## Global Constraints

- PHP 8.3 기준, 수정 후 `php -l`. 주석·커밋 메시지는 한국어, 함수·변수명은 영어.
- 커밋은 항상 사용자에게 물어본 뒤. 메시지 끝에 `Co-Authored-By: Claude Fable 5.1 <noreply@anthropic.com>`. git은 PowerShell 도구로 실행.
- 로컬 저장이 개발 서버에 즉시 반영(SFTP uploadOnSave). 파일 삭제·이동 전 사용자에게 알린다.
- `_new`·날짜 파일 수정 금지. 팝업 파일 5종과 `application/common/core/`는 손대지 않는다.
- 새 쿼리는 바인딩(`?`) 또는 `$this->db->escape()`.
- 원격 DB 접속 불가: SQL 실행·확인 쿼리는 사용자에게 요청한다.
- 틀린 코드 불허(빈 값은 허용). 좌표는 뒤바뀜 교정 외에 새로 만들지 않는다.
- 배포 순서: SQL 적용 → 코드 반영.
- 입력 파일(`location_data.sql`, `법정동코드 전체자료.txt`)은 `tools/location_bcode/input/`에 두고 커밋하지 않는다.

## Review Focus

1. 덤프의 이름 칸에 든 공백 한 칸(`' '`)·전각 공백 → 빈 값으로 취급해 step 2 이름이 "인천광역시 제물포구"가 돼야 한다. (Task 1 테스트 `name_trims_blank_dong`)
2. 세종 step 1 코드 `3611000000`은 일반 시도 규칙(뒤 8자리 0)에 안 맞는다. 빈 값이 아니라 세종 코드가 붙어야 한다. (Task 1 테스트 `sejong_step1_code`)
3. 후보가 2개 이상이면 아무것도 넣지 않아야 한다. (Task 1 테스트 `ambiguous_returns_empty`)
4. 엔드포인트에 `addrs`가 문자열 하나·4개 이상·101자 초과로 와도 500 없이 처리돼야 한다(앞 3개만, 긴 값은 무시). (Task 3 검증 curl)
5. 서버 조회가 실패(네트워크·500)해도 화면은 지금처럼 카카오 지오코더로 저장돼야 한다. (Task 4 `fetchLocationGeo`가 실패 시 `null`로 콜백, Task 5~7 폴백 분기)

---

### Task 1: 생성 스크립트 라이브러리 + 테스트

**Files:**
- Create: `tools/location_bcode/lib.php` (순수 함수만, DB·네트워크 없음)
- Create: `tools/location_bcode/tests/run.php` (PHP `assert` 기반, 의존성 없음)
- Create: `tools/location_bcode/input/.gitkeep` 는 만들지 않는다. 대신 `.gitignore`에 `tools/location_bcode/input/` 추가
- Modify: `.gitignore` (끝에 한 줄)

**Interfaces:**
- Produces (모두 `lib.php`, 접두사 `lb_`):
  - `lb_parse_dump(string $sql): array` — INSERT 문에서 행 배열. 각 행 `['no'=>int,'step'=>int,'sido'=>string,'gugun'=>string,'dong'=>string,'search'=>string,'lat'=>?float,'lng'=>?float]`. 값은 trim(일반·전각 공백 `\x{3000}`).
  - `lb_load_codes(string $text): array` — 파일 내용(UTF-8로 변환된 문자열) → `['법정동명' => ['코드', …]]`. `폐지여부 === '존재'`만. 머리글 행 제외.
  - `lb_build_name(array $row): string` — 세종은 `gugun '세종시'` 제거. 빈 값 제외 후 공백 결합.
  - `lb_match_code(array $row, array $codes): array` — `['code' => string, 'rule' => 'exact'|'new_gu'|'eup'|'none'|'ambiguous']`. 스펙 5-1 규칙 1~4.
  - `lb_is_hjd_row(int $no): bool` — `12036 <= no <= 12124`.
  - `lb_fix_coords(array $rows): array` — `['swap' => int[] (lat>90인 no), 'nullify' => int[]]`. nullify: **swap 대상 행 중** step 3 행이, swap 적용 후 같은 `sido+gugun`의 step 2 행 좌표(역시 swap 적용 후)에서 15 km 초과(근사: `sqrt((Δlat*111)² + (Δlng*88)²)`). step 2 행 좌표가 NULL이거나 없으면 판단하지 않음. swap 대상이 아닌 행은 전국 어디든 비우지 않는다.
  - `lb_render_sql(array $code_by_no, array $swap_nos, array $null_nos): string` — 스펙 5-1의 SQL 구조. `swap_nos`가 비어 있지 않으면 `WHERE b_latitude > 90` 한 문장, `null_nos`가 있으면 `WHERE no IN (...)` 한 문장.
  - `lb_render_report(array $rows, array $matches, array $swap_nos, array $null_nos): string` — 마크다운: 요약 표(규칙별 건수), 미매칭 목록(no, step, 이름, 사유 — 행정동 행은 사유 `행정동`), 좌표 교정·비움 목록.

- [ ] **Step 1: 실패하는 테스트 작성** — `tools/location_bcode/tests/run.php`

```php
<?php
declare(strict_types=1);
require __DIR__ . '/../lib.php';
$codes = lb_load_codes("법정동코드\t법정동명\t폐지여부\n1100000000\t서울특별시\t존재\n1168000000\t서울특별시 강남구\t존재\n1168010100\t서울특별시 강남구 역삼동\t존재\n1168010101\t서울특별시 강남구 역삼동 가리\t존재\n3611000000\t세종특별자치시\t존재\n3611011200\t세종특별자치시 고운동\t존재\n4159510200\t경기도 화성시 병점구 병점동\t존재\n4146126200\t경기도 용인시 처인구 양지읍\t존재\n4146136000\t경기도 용인시 처인구 양지면\t폐지\n4117110100\t경기도 안양시 만안구 안양동\t존재\n2829000000\t인천광역시 검단구\t존재\n9900000000\t중복시 중복동\t존재\n9900000001\t중복시 중복동\t존재\n");
$row = fn(int $no, int $step, string $s, string $g, string $d, $lat = null, $lng = null) => ['no'=>$no,'step'=>$step,'sido'=>$s,'gugun'=>$g,'dong'=>$d,'search'=>'', 'lat'=>$lat,'lng'=>$lng];

// name_trims_blank_dong
$parsed = lb_parse_dump("INSERT INTO `location_data` VALUES\n(12036, 2, '인천광역시', '제물포구', ' ', '인천광역시 제물포구', 126.643281922795, 37.4738609917961),\n(12093, 2, '전남광주통합특별시', '서구', '', '전남광주통합특별시 서구', NULL, NULL);");
assert(count($parsed) === 2 && $parsed[0]['dong'] === '' && $parsed[1]['lat'] === null);
assert(lb_build_name($parsed[0]) === '인천광역시 제물포구');
// sejong
assert(lb_build_name($row(2249, 2, '세종특별자치시', '세종시', '')) === '세종특별자치시');
assert(lb_match_code($row(2248, 1, '세종특별자치시', '', ''), $codes) === ['code'=>'3611000000','rule'=>'exact']);  // sejong_step1_code
assert(lb_match_code($row(1, 1, '서울특별시', '', ''), $codes)['code'] === '1100000000');
assert(lb_match_code($row(2, 2, '서울특별시', '강남구', ''), $codes)['code'] === '1168000000');
assert(lb_match_code($row(3, 3, '서울특별시', '강남구', '역삼동'), $codes) === ['code'=>'1168010100','rule'=>'exact']); // 리(…01)는 후보 제외
assert(lb_match_code($row(3185, 3, '경기도', '화성시', '병점동'), $codes) === ['code'=>'4159510200','rule'=>'new_gu']);
assert(lb_match_code($row(2977, 3, '경기도', '용인시 처인구', '양지면'), $codes) === ['code'=>'4146126200','rule'=>'eup']);
assert(lb_match_code($row(2474, 3, '경기도', '안양시 동안구', '안양동'), $codes) === ['code'=>'','rule'=>'none']);
assert(lb_match_code($row(12078, 3, '인천광역시', '검단구', '검단동'), $codes) === ['code'=>'','rule'=>'none']);
assert(lb_match_code($row(9, 3, '중복시', '', '중복동'), $codes) === ['code'=>'','rule'=>'ambiguous']); // ambiguous_returns_empty
assert(lb_is_hjd_row(12036) && lb_is_hjd_row(12124) && !lb_is_hjd_row(12035));
// coords(덤프 실제값, lat·lng 뒤바뀜): 12077 검단구 중심, 12078 검단동 약 2 km, 12081 당하동 약 17.7 km, 12080 원당동 약 17.8 km
// 9001: swap 대상이 아닌 정상 행(큰 군의 먼 면)은 거리와 무관하게 건드리지 않는다
$fix = lb_fix_coords([
  $row(12077, 2, '인천광역시', '검단구', '', 126.681571626731, 37.5915361392),
  $row(12078, 3, '인천광역시', '검단구', '검단동', 126.661795127194, 37.6050860335112),
  $row(12081, 3, '인천광역시', '검단구', '당하동', 126.749896226728, 37.741947848212),
  $row(12080, 3, '인천광역시', '검단구', '원당동', 126.856884767942, 37.671684571721),
  $row(12094, 2, '전남광주통합특별시', '동구', '', null, null),
  $row(12095, 3, '전남광주통합특별시', '동구', '충장동', null, null),
  $row(9000, 2, '강원특별자치도', '홍천군', '', 37.6918, 127.8886),
  $row(9001, 3, '강원특별자치도', '홍천군', '내면', 37.8396, 128.4035),
]);
assert($fix['swap'] === [12077, 12078, 12081, 12080]);
assert($fix['nullify'] === [12081, 12080]);
$sql = lb_render_sql([1234 => '1168010100'], [12077], [12039, 12040]);
assert(str_contains($sql, "UPDATE location_data SET bcode = '1168010100' WHERE no = 1234 AND bcode = '';"));
assert(str_contains($sql, "SET b_latitude = b_longitude, b_longitude = b_latitude WHERE b_latitude > 90;"));
assert(str_contains($sql, "WHERE no IN (12039, 12040);"));
echo "OK\n";
```

(`assert`가 동작하도록 파일 첫 줄 뒤에 `ini_set('zend.assertions', '1'); ini_set('assert.exception', '1');` 를 두되, `php -d zend.assertions=1` 로 실행한다. 컴파일 시점 설정이라 `ini_set`만으로는 켜지지 않는다.)

- [ ] **Step 2: 실패 확인**

Run: `php -d zend.assertions=1 tools/location_bcode/tests/run.php`
Expected: `Fatal error: Uncaught Error: Call to undefined function lb_load_codes()`

- [ ] **Step 3: `lib.php` 구현** — Interfaces의 시그니처대로. 매칭 규칙: `new_gu`는 `codes`의 키 중 `"{sido} {gugun} " `로 시작하고 `" {dong}"`으로 끝나며 그 사이가 공백 없는 한 단어인 것; `eup`은 `dong`이 `면`으로 끝날 때 `읍`으로 바꿔 exact 재시도. 후보 필터(step별 코드 끝자리, 세종 예외)는 모든 규칙에 공통 적용. `nullify` 결과는 입력 순서를 유지한다.

- [ ] **Step 4: 통과 확인**

Run: `php -d zend.assertions=1 tools/location_bcode/tests/run.php`
Expected: `OK`

- [ ] **Step 5: `.gitignore`에 `tools/location_bcode/input/` 추가, `php -l` 두 파일, 커밋**

```bash
git add tools/location_bcode/lib.php tools/location_bcode/tests/run.php .gitignore
git commit -m "location_data 법정동코드 적재 생성 라이브러리와 테스트 추가"
```

---

### Task 2: 생성 스크립트 실행 → SQL·보고서 산출

**Files:**
- Create: `tools/location_bcode/generate_bcode_sql.php` (CLI 진입점)
- Create: `docs/sql/20261211_location_data_bcode_load.sql` (생성물)
- Create: `tools/location_bcode/report.md` (생성물)
- Move(사용자에게 먼저 알림): 루트 `location_data.sql` → `tools/location_bcode/input/location_data.sql`, 루트 `법정동코드 전체자료.txt` → `tools/location_bcode/input/법정동코드 전체자료.txt`

**Interfaces:**
- Consumes: Task 1 `lb_*` 전부.
- Produces: `php tools/location_bcode/generate_bcode_sql.php` 실행 시 두 산출물 생성, 표준 출력에 요약(총 행수, 규칙별 건수, swap·nullify 건수).

- [ ] **Step 1: 진입점 작성** — 입력 경로 2개는 `input/` 고정. txt는 `mb_convert_encoding($raw, 'UTF-8', 'EUC-KR')`로 변환(이미 UTF-8 BOM이면 변환 생략). SQL 파일 머리 주석: 선행 조건(`20261210_add_ad_bcode_to_st_address.sql`), 적용 순서(개발 → 확인 쿼리 → 운영), 스펙 6절 확인 쿼리 3개.

- [ ] **Step 2: 파일 이동(사용자 확인 후) 및 실행**

Run: `php tools/location_bcode/generate_bcode_sql.php`
Expected 요약(스펙 예비 실행값과 일치해야 함):
```
rows=4992 exact=4912 new_gu=23 eup=3 none=53 ambiguous=0 swap=49 nullify=N
```
`none` 53 = 행정동 약 50 + 안양동 1 (+ 세종 step1 등 규칙 보정으로 바뀌면 보고서로 확인). `nullify` 건수와 목록은 보고서에서 눈으로 확인: 제물포구 신흥동 2행(12039, 12040), 검단구 당하동·원당동·마전동(12081, 12080, 12083), 서해구 가좌동(12076)이 포함되고, 영종구 용유동(12064)은 포함되지 않아야 한다.

- [ ] **Step 3: 생성된 SQL 점검** — `UPDATE … WHERE no =` 줄 수 = exact+new_gu+eup(4,938). `b_latitude > 90` 문장 1개, `no IN` 문장 1개. `php -l` 진입점.

- [ ] **Step 4: 커밋**

```bash
git add tools/location_bcode/generate_bcode_sql.php docs/sql/20261211_location_data_bcode_load.sql tools/location_bcode/report.md
git commit -m "location_data 법정동코드 적재 SQL과 보고서 생성"
```

- [ ] **Step 5: 사용자에게 개발 DB 적용 요청** — SQL 파일 경로와 스펙 6절 확인 쿼리 3개를 전달. 결과를 받아 기대값(검단구 `2829000000`, 당하동 `2829010400`, 검단동 빈 값, 세종 `3611000000`, 병점동 `4159510200`, 강남구 `1168000000`, 고운동 `3611011200`, `b_latitude > 90` 0건)과 대조. 불일치면 생성 스크립트를 고쳐 다시 생성(재실행 안전).

---

### Task 3: 엔드포인트 `get_location_geo`

**Files:**
- Modify: `application/shop/controllers/common_proc.php` (`get_location_by_no` 바로 뒤, 1885행 근처)

**Interfaces:**
- Produces: `POST /common_proc/get_location_geo`, 파라미터 `addrs[]`(문자열 배열). 응답 `json_return("00", "조회 성공", $map)`; `$map`은 `{"<요청 문자열>": {"bcode": "1168010100", "lat": 37.49, "lng": 127.03, "step": 3}}`. `lat`/`lng`는 DB가 NULL이면 `null`. 못 찾은 키는 없음. 입력이 없으면 `{}`(빈 객체 — `json_encode(new stdClass)` 또는 `(object)[]`).
- 입력 정규화: 배열이 아니면 `[]`로, 앞 3개만, 각 trim 후 빈 값·`mb_strlen > 100` 제거.
- 쿼리(바인딩):
  ```sql
  SELECT no, step, bcode, b_latitude, b_longitude, search_b_dong,
         TRIM(CONCAT_WS(' ', sido_name, NULLIF(gugun_name, ''), NULLIF(b_dong_name, ''))) AS full_addr
  FROM location_data
  WHERE search_b_dong IN (?, ?, ?) OR TRIM(CONCAT_WS(' ', sido_name, NULLIF(gugun_name, ''), NULLIF(b_dong_name, ''))) IN (?, ?, ?)
  ```
  (자리 수는 입력 개수만큼). 행마다 `search_b_dong`과 `full_addr` 둘 다 요청 키와 비교해 맞는 키에 넣는다. 같은 키에 여러 행이면 `bcode <> ''` > 좌표 있음 > `no` 작음 순으로 우선.

- [ ] **Step 1: 구현** — 위 명세대로 함수 추가. 한국어 설명 주석 1~2줄.

- [ ] **Step 2: 문법 검사**

Run: `php -l application/shop/controllers/common_proc.php`
Expected: `No syntax errors detected`

- [ ] **Step 3: 개발 서버에서 검증(저장 즉시 반영)** — 브라우저 콘솔(개발 사이트 아무 페이지)에서:
```js
$.post('/common_proc/get_location_geo', {addrs: ['서울특별시 강남구 역삼동', '전라남도 목포시 용당동', '전남광주통합특별시 목포시 용당동', '없는 주소']}, r => console.log(JSON.stringify(r)), 'json');
```
Expected: `data`에 키 3개(역삼동 `1168010100`, 용당동 두 표기 모두 `1211010100`), '없는 주소' 키 없음, 4번째 입력은 잘려도 오류 없음. 이어서 `{addrs: 'x'}`와 `{addrs: ['a'.repeat(101)]}` → `data` 빈 객체 `{}`.

- [ ] **Step 4: 커밋**

```bash
git add application/shop/controllers/common_proc.php
git commit -m "지역 팝업 주소 문자열로 법정동코드·좌표 조회하는 get_location_geo 추가"
```

---

### Task 4: 공통 JS `fetchLocationGeo`

**Files:**
- Create: `resource/shop/common/js/location-geo.js`

**Interfaces:**
- Produces: `window.fetchLocationGeo(addrs, callback)` — `addrs`: 문자열 배열(최대 3). `callback(map)`: 성공 시 Task 3의 `data` 객체, 요청 실패·`code !== "00"`·타임아웃(5초) 시 `null`. 예외는 삼키고 `null`. jQuery `$.ajax` 사용(`timeout: 5000`, `dataType: 'json'`). `traditional: true`는 쓰지 않는다(배열이 `addrs=a&addrs=b`로 가서 PHP가 마지막 값만 받음).
- 사용처(Task 5~7)는 `typeof window.fetchLocationGeo === 'function'` 체크 후 호출하고, 없으면 기존 지오코더 흐름.

- [ ] **Step 1: 작성** — 파일 머리에 역할 주석(한국어). 전역 하나만 노출.

- [ ] **Step 2: 검증** — 아직 어느 뷰에도 안 실렸으므로 개발 사이트 콘솔에서 스크립트를 직접 로드해 확인:
```js
$.getScript('/resource/shop/common/js/location-geo.js', () => fetchLocationGeo(['인천광역시 검단구 당하동'], console.log));
```
Expected: `{ "인천광역시 검단구 당하동": { bcode: "2829010400", lat: 37.59…, lng: 126.68…, step: 3 } }` (Task 2의 SQL이 개발 DB에 적용된 뒤). `fetchLocationGeo('x', console.log)` → `null`.

- [ ] **Step 3: 커밋**

```bash
git add resource/shop/common/js/location-geo.js
git commit -m "지역 팝업 주소로 법정동코드·좌표 조회하는 공통 JS 추가"
```

---

### Task 5: 공고 노출지역 2화면 연결

**Files:**
- Modify: `application/shop/views/web/compage/recruit_write.php:3241-3298` (`fillExposeAreaGeo`)
- Modify: `application/shop/views/mobile/compage/recruit_write1_1.php:4534-4558` (`fillExposeAreaGeo`), 4534행 `getCashJs` 줄 옆에 공통 JS 로드 추가

**Interfaces:**
- Consumes: `fetchLocationGeo(addrs, cb)` (Task 4).
- 변경: `fillExposeAreaGeo(fieldIndex, addr)`를 다음 순서로: ① `fetchLocationGeo([addr], map)` → `map && map[addr] && map[addr].bcode`이면 bcode hidden 채움, `lat`·`lng`가 둘 다 있으면 gps_y·gps_x도 채우고 끝(모바일은 `savePage1Data()` 호출 유지). ② 코드는 있는데 좌표가 `null`이면 기존 지오코더로 **좌표만** 채운다(bcode는 덮지 않음). ③ `map`이 `null`이거나 키가 없거나 bcode가 빈 값이면 기존 지오코더 코드 그대로(코드·좌표 모두). 기존 지오코더 로직은 내부 함수 `fillExposeAreaGeoByKakao(fieldIndex, addr, keepBcode)`로 분리.
- 공통 JS 로드: 웹은 `fillExposeAreaGeo` 정의 바로 위 `<script>` 블록 앞에 `<?= getCashJs("/resource/shop/common/js/location-geo.js") ?>`, 모바일은 4534행 옆.

- [ ] **Step 1: 두 파일 수정**, `php -l` 둘 다 통과.

- [ ] **Step 2: 개발 사이트 검증** — PC 공고 작성: 노출지역 1에 "서울 강남구 역삼동" 선택 → 콘솔에서 `$("[name='expose_addr1_bcode']").val()` = `1168010100`, gps_x `127.0…`, gps_y `37.4…`, 네트워크 탭에 카카오 `addressSearch` 호출 없음. "인천 검단구 당하동" → bcode `2829010400`(DB), 좌표는 카카오 호출로 채워짐(x `126.6…`, y `37.5…`). "강남구 전체" → `1168000000`. 모바일 공고 작성도 같은 값(hidden id `#expose_addr1_bcode`).

- [ ] **Step 3: 커밋**

```bash
git add application/shop/views/web/compage/recruit_write.php application/shop/views/mobile/compage/recruit_write1_1.php
git commit -m "공고 노출지역 팝업 선택 시 location_data 코드·좌표 우선 사용"
```

---

### Task 6: 이력서 희망지역 2화면 연결

**Files:**
- Modify: `application/shop/views/web/mypage/resume_write.php:1952-1971` (`processItem`)
- Modify: `application/shop/views/mobile/mypage/resume_write1.php:1731-1750` (`processItem`)
- 각 파일의 해당 `<script>` 앞에 공통 JS `getCashJs` 추가

**Interfaces:**
- Consumes: `fetchLocationGeo`, 기존 `addAddrFromRegion(addr, x, y, bcode)`.
- 변경: `onChangeAreaApply` 안에서 `toProcess` 전체 주소로 `fetchLocationGeo` **한 번** 호출한 뒤 `toProcess.forEach(processItem)`. `processItem(addr, geo)`: `geo && geo.bcode`이면 좌표 있을 때 `addAddrFromRegion(addr, geo.lng, geo.lat, geo.bcode)` 즉시; 좌표 없으면 지오코더로 x·y만 받아 `addAddrFromRegion(addr, x, y, geo.bcode)`; `geo` 없으면 기존 흐름. 주소 추가 순서가 선택 순서와 같아야 한다(즉시 추가와 비동기 추가가 섞이면 순서가 바뀔 수 있으므로, 모든 결과를 모아 `toProcess` 순서대로 `addAddrFromRegion`을 호출한다).

- [ ] **Step 1: 두 파일 수정**, `php -l` 통과.

- [ ] **Step 2: 개발 사이트 검증** — 모바일 이력서 1단계: 희망지역 "검단구 당하동" + "강남구 역삼동" 순서로 선택 → 목록 순서 동일, hidden `ad_bcode[]` = `2829010400`, `1168010100`. 저장 후 사용자에게 `SELECT ad_type, ad_jibun, ad_bcode, ad_gps_x, ad_gps_y FROM st_address WHERE mm_idx = ? AND ad_type LIKE 'RESUME%'` 요청 → 당하동 좌표 x 126.6x, y 37.5x(카카오 보충), 역삼동 좌표 DB 값. 콘솔 `window.kakao = undefined` 후 역삼동만 다시 선택 → 코드·좌표 모두 들어감(Review Focus 5).

- [ ] **Step 3: 커밋**

```bash
git add application/shop/views/web/mypage/resume_write.php application/shop/views/mobile/mypage/resume_write1.php
git commit -m "이력서 희망지역 팝업 선택 시 location_data 코드·좌표 우선 사용"
```

---

### Task 7: 가입 완료 2화면 연결

**Files:**
- Modify: `application/shop/views/web/member/join_mem_finish.php:585-627`
- Modify: `application/shop/views/mobile/member/join_mem_finish.php:697-727`
- 공통 JS `getCashJs` 추가

**Interfaces:**
- Consumes: `fetchLocationGeo`.
- 변경: 지오코더 가용성 검사 **앞에** `fetchLocationGeo([addr], map)` 호출. `map[addr]`에 bcode와 좌표가 모두 있으면 payload를 `ad_gps_x: lng, ad_gps_y: lat, ad_bcode`로 만들어 기존 이후 흐름(수동 모드 캐시 / `submitQuickInfoWithAddress` 또는 autoPayload 처리)을 그대로 탄다. payload 생성 이후 코드는 함수 `applyRegionPayload(payload)`로 묶어 두 경로가 공유한다. 코드만 있고 좌표가 없으면 기존 지오코더 경로를 타되 `ad_bcode`는 DB 값을 우선한다. `map`이 없으면 기존 경로 그대로(지오코더 없을 때의 `location.reload()` 동작도 유지).

- [ ] **Step 1: 두 파일 수정**, `php -l` 통과.

- [ ] **Step 2: 개발 사이트 검증** — 모바일 가입 완료에서 수동 지역 선택 "검단구 당하동" → 생성된 이력서의 `st_address` RESUME 행 `ad_bcode=2829010400`(사용자에게 쿼리 요청). 카카오 SDK가 막힌 상태(콘솔에서 `window.kakao = undefined` 후 선택)에서도 저장되는지 확인.

- [ ] **Step 3: 커밋**

```bash
git add application/shop/views/web/member/join_mem_finish.php application/shop/views/mobile/member/join_mem_finish.php
git commit -m "가입 완료 지역 선택 시 location_data 코드·좌표 우선 사용"
```

---

### Task 8: 문서 마무리

**Files:**
- Modify: `docs/superpowers/specs/2026-12-11-location-data-bcode-load-design.md` — 6절 검증 결과(실제 집계값)와 보고서 경로 추가
- Modify: `docs/sql/20261211_location_data_bcode_load.sql` 머리 주석에 개발 적용일 기록

- [ ] **Step 1: 수정 후 커밋**

```bash
git add docs/superpowers/specs/2026-12-11-location-data-bcode-load-design.md docs/sql/20261211_location_data_bcode_load.sql
git commit -m "법정동코드 적재 검증 결과 기록"
```
