# 주소 입력 정규화 + 법정동 코드 저장 구현 계획

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** 여섯 주소 입력 화면이 같은 규칙으로 `st_address`의 `ad_zipcode`·`ad_jibun`·`ad_doro`에 API 원본값을 넣고, 새 컬럼 `ad_bcode`(법정동 코드 10자리)를 함께 저장한다.

**Architecture:** 주소는 세 경로(juso 건물 주소검색 → `selectAddrInfo`, 카카오 지역 팝업 → `onChangeAreaApply`, 서버 GPS → `get_gps_address`)로 들어와 hidden input → 단계 저장(`st_site_log`) → 최종 저장(`compage_proc::recruit_complete`, `mypage_proc::resume_complete`)으로 흐른다. 각 경로의 진입점에서 코드를 받아 hidden에 싣고, 중간 저장·복원·최종 저장의 키 목록에 `ad_bcode`를 끼워 넣는다. 동네 주소의 zipcode·doro 복사는 진입점에서 끊고, 서버는 노출지역 타입에 한해 두 칸을 `''`로 강제한다.

**Tech Stack:** PHP 8.3 / CodeIgniter 3.1.13, jQuery, 카카오 Maps JS SDK(`Geocoder.addressSearch`), 카카오 REST(`coord2regioncode`), juso.go.kr(`admCd`), MariaDB 10.11

**Spec:** `docs/superpowers/specs/2026-12-10-address-input-normalization-design.md`

## Global Constraints

- PHP 8.3 기준, `??` 사용 가능. 수정 파일마다 `php -l` 통과.
- 함수·변수명 영어, 설명 주석 한국어.
- `application/common/core/` 수정 금지.
- 파일명에 `_new`/날짜가 붙은 파일 수정 금지 (`recruit_write_new.php`, `recruit_write1_1_refactored.php`, `resume_write_new.php` 등은 건드리지 않는다).
- 로컬 저장 즉시 개발 서버(`/website/dev_nowapk`)에 SFTP 반영됨. 파일 삭제·이름 변경 없음.
- 커밋은 각 Task 끝에서 **사용자에게 물어본 뒤** 진행한다. 자동 커밋 금지.
- 서버가 읽는 새 키 이름은 고정: `ad_bcode`, `expose_addr1_bcode`, `expose_addr2_bcode`. 이력서(배열)는 `ad_bcode[]`.
- `ad_bcode` 값은 가공 없이 그대로 저장(10자리 숫자 문자열 또는 `''`). 코드가 비어도 저장은 진행한다.
- `RECRUIT_EXPOSE_1/2` 타입은 서버가 `ad_zipcode`·`ad_doro`를 항상 `''`로 저장한다.
- GPS 경로(가입 완료)는 동 단위 주소만 저장한다. 번지·도로명·우편번호는 쓰지 않는다.
- `ad_addr` 축약 규칙, `location_data`, 검색·매칭·`set_addr_info`는 손대지 않는다.

## Review Focus

1. **코드가 빈 채로 오는 입력** (카카오/juso 응답에 코드 없음, 네트워크 실패): 저장은 성공하고 `ad_bcode=''`여야 한다. → Task 4·7·8 검증 단계에 "코드 없는 응답" 케이스 포함.
2. **기존 공고를 열어 노출지역을 그대로 두고 저장**: 옛 형식(zipcode·doro에 지역명)이 되돌아와도 저장 결과는 `''`·`''`·코드 보존이어야 한다. → Task 3 검증 단계.
3. **"강남구 전체"처럼 동 없이 고른 지역**: `ad_jibun="서울특별시 강남구"`, `ad_bcode="1168000000"`. 카카오 `address_type`이 `REGION`이어도 `address.b_code`를 읽어야 한다. → Task 4·7 검증 단계.
4. **임시저장 → 새로고침 → 복원 → 저장**: localStorage/sessionStorage/site_log 복원 경로에서 `ad_bcode`가 떨어지면 안 된다. → Task 5·8 검증 단계.
5. **가입 완료 GPS 경로에서 `parts[6]`이 없는 옛 응답/캐시**: `undefined`가 `"undefined"` 문자열로 저장되면 안 된다. → Task 9 검증 단계.

---

### Task 0: DB 마이그레이션

**Files:**
- Create: `docs/sql/20261210_add_ad_bcode_to_st_address.sql`

**Interfaces:**
- Produces: `st_address.ad_bcode CHAR(10) NOT NULL DEFAULT ''`, 인덱스 `idx_st_address_bcode`
- Produces: `location_data.bcode CHAR(10) NOT NULL DEFAULT ''`, 인덱스 `idx_location_data_bcode` (컬럼만 추가. 데이터 적재와 팝업 연동은 다음 단계, 사용자 결정 2026-12-10)

- [ ] **Step 1: SQL 파일 작성** — 스펙 7절의 `st_address` `ALTER TABLE` 문 그대로, 이어서 `ALTER TABLE location_data ADD COLUMN bcode CHAR(10) NOT NULL DEFAULT '' COMMENT '법정동코드 10자리 (적재 전)', ADD KEY idx_location_data_bcode (bcode);`. 파일 머리에 한국어 주석으로 목적·적용 순서(개발 → 운영은 사용자가 직접) 기재.

- [ ] **Step 2: 사용자에게 개발 DB 적용 요청** — 적용 후 `SHOW COLUMNS FROM st_address LIKE 'ad_bcode'`, `SHOW COLUMNS FROM location_data LIKE 'bcode'` 결과(Type `char(10)`, Default `''`)를 받아 확인. 이 결과가 올 때까지 Task 3 이후의 **저장 검증**은 진행하지 않는다(코드 수정은 진행 가능).

- [ ] **Step 3: 커밋 확인** — 사용자에게 "커밋하시겠습니까?" 질문 후 `docs/sql/20261210_add_ad_bcode_to_st_address.sql` 커밋. 메시지: `st_address에 법정동코드 컬럼(ad_bcode) 추가 마이그레이션`

---

### Task 1: 서버 GPS 응답에 법정동 코드 덧붙이기

**Files:**
- Modify: `application/common/helpers/common_helper.php` (kakaoRestApi 아래, 1816 근처에 함수 추가)
- Modify: `application/shop/controllers/common_proc.php:1527-1576` (`get_gps_address`)

**Interfaces:**
- Produces: `function get_bcode_by_coord(string $x, string $y): string` — 카카오 `coord2regioncode`(파라미터 `x`=경도, `y`=위도)를 호출해 `documents[]` 중 `region_type === 'B'`인 항목의 `code`를 돌려준다. 없거나 예외면 `''`. 실패 시 `error_log("GPS_BCODE 실패 x={$x} y={$y} msg=...")`.
- Produces: `get_gps_address` 응답 `data` 문자열이 `"시도 구군 동 ^지번^도로명^우편번호^x^y^bcode"`로 **끝에 한 항목 추가**된다(인덱스 6).

- [ ] **Step 1: `get_bcode_by_coord()` 추가** — `function_exists` 가드로 감싼다. `kakaoRestApi("coord2regioncode", ["x" => $x, "y" => $y])` 호출, `try/catch`.

- [ ] **Step 2: `get_gps_address`의 `$addr_name` 조립 끝(1567 뒤)에 `. "^" . get_bcode_by_coord($x, $y)` 추가** — `$x`,`$y`는 1530-1531의 입력값 그대로.

- [ ] **Step 3: 문법 검사**

Run: `php -l application/common/helpers/common_helper.php; php -l application/shop/controllers/common_proc.php`
Expected: 두 줄 모두 `No syntax errors detected`

- [ ] **Step 4: 동작 확인** — 개발 서버에 POST `/common_proc/get_gps_address` `x=127.0276, y=37.4979`(강남역). 응답 `data`를 `^`로 나눠 7개 조각, 마지막이 10자리 숫자(`1168010100` 역삼동)인지 확인. 사용자에게 브라우저 콘솔 또는 curl 결과 요청.

- [ ] **Step 5: 커밋 확인** — 메시지: `GPS 주소 응답에 법정동코드 추가 (coord2regioncode)`

---

### Task 2: juso 주소검색 경로에서 `admCd` 전달

**Files:**
- Modify: `application/shop/views/web/_layout/addr_search_api.php:261, 333`
- Modify: `application/shop/views/mobile/_layout/addr_search_api.php:253, 293`

**Interfaces:**
- Produces: `selectAddrInfo(zipcode, doro, jibun, addr, x, y, detail, bcode)` — 8번째 인자 `bcode`에 `admCd`(문자열, 없으면 `''`). 7번째 `detail`은 웹에서 `""`로 채워 자리 유지.
- 기존 `selectAddrInfo(…6인자)` 정의는 8번째를 무시하므로 다른 화면(`point_promotion_buy`, `join_wmem_step2` 등)은 영향 없음.

- [ ] **Step 1: 웹 261, 333 호출을 `selectAddrInfo(post, doro, jibun, selectedAddr, xpos, ypos, "", admCd || "")` / `(…, p.x, p.y, "", admCd || "")`로 변경**

- [ ] **Step 2: 모바일 253, 293 호출의 마지막 `""` 뒤에 `, admCd || ""` 추가**

- [ ] **Step 3: 문법 검사** — PHP 뷰 파일이므로 `php -l` 두 파일 모두 `No syntax errors detected`.

- [ ] **Step 4: 동작 확인** — 공고 근무지 팝업(PC·모바일)에서 "서울특별시 강남구 역삼동 815-2"를 골랐을 때 브라우저 콘솔에서 `selectAddrInfo` 8번째 인자가 `"1168010100"`인지 확인(임시 `console.log`는 확인 후 제거).

- [ ] **Step 5: 커밋 확인** — 메시지: `juso 주소검색 선택 시 법정동코드(admCd)를 selectAddrInfo로 전달`

---

### Task 3: 공고 서버 저장 — `ad_bcode` 수신·저장 + 노출지역 정규화

**Files:**
- Modify: `application/shop/controllers/compage_proc.php`
  - `recruit_write` 1657-1791 (PC 단계 저장)
  - `recruit_write1_1` 2476-2600 (모바일 단계 저장)
  - `recruit_complete` 3144-3227 (수정), 3448-3536 (신규)
- Modify: `application/shop/controllers/compage.php:679-706` (PC 복원), `1742-1774` (모바일 복원)

**Interfaces:**
- Consumes: POST `ad_bcode`, `expose_addr1_bcode`, `expose_addr2_bcode` (Task 4·5가 보냄)
- Produces: `$step1["ad_bcode"]`, `$step1["expose_addr1_bcode"]`, `$step1["expose_addr2_bcode"]` (site_log), `$info["addr"]["ad_bcode"]`, `$info["expose_addr1"]["ad_bcode"]`, `$info["expose_addr2"]["ad_bcode"]` (뷰 프리필)

- [ ] **Step 1: `recruit_write`(1664 근처, 1724-1735)에 `$ad_bcode = input_post("ad_bcode", "")`, `$expose_addr1_bcode`, `$expose_addr2_bcode` 수신 추가, `$sl_txt`(1768-1791)에 세 키 추가**

- [ ] **Step 2: `recruit_write1_1`(2484-2504)과 `$sl_txt`(2577-2600)에 같은 세 키 추가**

- [ ] **Step 3: `recruit_complete` 두 곳의 `$arr_addr`에 `"ad_bcode" => $step1["ad_bcode"] ?? ""` 추가**(3144-3155, 3448-3459)

- [ ] **Step 4: `recruit_complete` 두 곳의 `$expose_list`에 `"bcode" => $step1["expose_addrN_bcode"] ?? ""` 추가하고, `$arr_expose`를 다음으로 바꾼다**(3198-3208, 3508-3518):
  - `"ad_zipcode" => ""`, `"ad_doro" => ""` (스펙 5-2 결정: 노출지역은 항상 빈 값)
  - `"ad_jibun" => $expose["jibun"]`, `"ad_addr" => $expose["addr"]`, `"ad_bcode" => $expose["bcode"]`, 좌표는 기존대로
  - 한국어 주석: "동네 주소에는 우편번호·도로명이 없으므로 항상 빈 값 (옛 형식이 프리필로 되돌아와도 정규화)"

- [ ] **Step 5: `compage.php` 679-706에 `$info["addr"]["ad_bcode"]`, `expose_addr1/2`의 `"ad_bcode" => $step1["expose_addrN_bcode"] ?? ""` 추가; 1742-1774에도 `$temp_info` 기준으로 같은 키 추가.** 597의 기본 `addr` 배열에도 `"ad_bcode" => ""` 추가.

- [ ] **Step 6: 문법 검사**

Run: `php -l application/shop/controllers/compage_proc.php; php -l application/shop/controllers/compage.php`
Expected: `No syntax errors detected` ×2

- [ ] **Step 7: 재저장 정규화 검증(Review Focus 2)** — 개발 DB에서 `ad_zipcode`에 지역명이 든 `RECRUIT_EXPOSE_1` 행이 있는 공고를 PC에서 열고 노출지역을 건드리지 않은 채 저장. 결과 확인:

```sql
SELECT ad_type, ad_zipcode, ad_jibun, ad_doro, ad_bcode FROM st_address WHERE ad_key = {rc_idx} AND ad_type LIKE 'RECRUIT%';
```
Expected: EXPOSE 행의 `ad_zipcode=''`, `ad_doro=''`, `ad_jibun`은 기존 지역명 유지. (`ad_bcode`는 Task 4 전이므로 `''`)

- [ ] **Step 8: 커밋 확인** — 메시지: `공고 저장 시 법정동코드 수신·저장, 노출지역 우편번호·도로명 빈 값으로 정규화`

---

### Task 4: 공고 PC 화면 (`recruit_write.php`)

**Files:**
- Modify: `application/shop/views/web/compage/recruit_write.php`
  - hidden 1586-1592 (근무지), 1794-1806 (노출지역)
  - `selectAddrInfo` 3211-3232
  - `onChangeAreaApply` 3235-3268
  - 미리보기 params 4266-4277
  - 초기화 4447-4449

**Interfaces:**
- Consumes: Task 2의 `selectAddrInfo(…, detail, bcode)`; Task 3의 `$info[...]["ad_bcode"]`
- Produces: hidden `ad_bcode`, `expose_addr1_bcode`, `expose_addr2_bcode` (폼은 `FormData(form)`으로 전체 전송되므로 hidden만 있으면 `recruit_write`에 도달; 미리보기는 params에 명시 필요)

- [ ] **Step 1: hidden 추가** — 1588 아래 `<input type="hidden" id="ad_bcode" name="ad_bcode" value="<?= $info["addr"]["ad_bcode"] ?? '' ?>" />`; 1796·1803 아래 `expose_addrN_bcode` hidden(값은 `$info['expose_addrN']['ad_bcode'] ?? ''`).

- [ ] **Step 2: `selectAddrInfo(zipcode, doro, jibun, addr, x, y, detail, bcode)`로 시그니처 확장, `target === "recruit"` 분기에 `$("#ad_bcode").val(bcode || "")` 추가**

- [ ] **Step 3: `onChangeAreaApply` 재작성(3243-3265)** — 초기화 목록에 `_bcode` 추가. 선택 후:
  - `_zipcode`·`_doro_val`에는 **`""`** (지역명 복사 제거), `_jibun`에 `area.addr`, `_addr`에 `addr_short`.
  - `kakao.maps.services.Geocoder` 사용 가능하면 `addressSearch(area.addr, cb)`로 `result[0].x/y` → `_gps_x/_gps_y`, `result[0].address && result[0].address.b_code` → `_bcode`. 실패·불가 시 세 값 `""`.
  - 화면 표시(`#expose_addrN_doro`, clear 버튼)는 geocode 결과와 무관하게 즉시 반영.

- [ ] **Step 4: 미리보기 params(4266-4277)에 `expose_addr1_bcode`, `expose_addr2_bcode` 추가; 초기화(4447-4449)에 `_bcode` 비우기 추가**

- [ ] **Step 5: 문법 검사** — `php -l application/shop/views/web/compage/recruit_write.php` → `No syntax errors detected`

- [ ] **Step 6: 저장 검증** — PC에서 새 공고: 근무지 "서울특별시 강남구 역삼동 815-2", 노출지역1 "서울특별시 강남구 역삼동", 노출지역2 "서울특별시 강남구 전체" 선택 후 등록.

```sql
SELECT ad_type, ad_zipcode, ad_jibun, ad_doro, ad_bcode, ad_gps_x, ad_gps_y FROM st_address WHERE ad_key = {rc_idx} AND ad_type LIKE 'RECRUIT%' ORDER BY ad_type;
```
Expected:
- `RECRUIT`: zipcode `06129`(5자리), jibun·doro juso 원본, bcode `1168010100`
- `RECRUIT_EXPOSE_1`: zipcode `''`, jibun `서울특별시 강남구 역삼동`, doro `''`, bcode `1168010100`, 좌표 있음
- `RECRUIT_EXPOSE_2`: jibun `서울특별시 강남구`, bcode `1168000000` (Review Focus 3)

- [ ] **Step 7: 코드 없는 응답 검증(Review Focus 1)** — 브라우저 개발자도구에서 `dapi.kakao.com` 요청을 차단한 상태로 노출지역 선택·저장 → 저장 성공, `ad_bcode=''`, 좌표 `''`.

- [ ] **Step 8: 커밋 확인** — 메시지: `공고 PC 화면 법정동코드 전달, 노출지역 우편번호·도로명 복사 제거`

---

### Task 5: 공고 모바일 화면 (`recruit_write1_1.php`)

**Files:**
- Modify: `application/shop/views/mobile/compage/recruit_write1_1.php`
  - hidden 46-64
  - `savePage1Data` 1968-1990, 복원 2132-2214, 서버 데이터 복원 2305-2330
  - `selectAddrInfo` 2711-2738
  - `onChangeAreaApply` 4512-4559
  - 초기화 4012-4021, 4527-4532

**Interfaces:**
- Consumes: Task 2, Task 3과 동일
- Produces: hidden `ad_bcode`, `expose_addr1_bcode`, `expose_addr2_bcode` (`$("#frm").serialize()`로 전송되므로 hidden이 폼 안에 있으면 `recruit_write1_1`에 도달)

- [ ] **Step 1: hidden 3개 추가(46-64 블록, `id`=`name`)** — 값은 `$info["addr"]["ad_bcode"] ?? ''`, `$info['expose_addrN']['ad_bcode'] ?? ''`.

- [ ] **Step 2: `savePage1Data` formData에 `ad_bcode`, `expose_addr1_bcode`, `expose_addr2_bcode` 추가; 복원(2132-2214)에 같은 패턴(`formData.ad_bcode || formData.addr?.ad_bcode`, `formData.expose_addrN_bcode`)으로 세 값 복원; 서버 데이터 복원(2308-2313, 2323-2328)에 `serverAddrDataN.ad_bcode || ""` 추가**

- [ ] **Step 3: `selectAddrInfo(zipcode, doro, jibun, addr, x, y, detail, bcode)` — `$("#ad_bcode").val(bcode || "")` 추가**

- [ ] **Step 4: `onChangeAreaApply`(4527-4557)** — Task 4 Step 3과 같은 규칙으로: 초기화에 `_bcode`, `_zipcode`·`_doro_val`은 `""`, `_jibun`=`area.addr`, geocode로 좌표·`b_code` 채움. 4542의 주석("PC와 동일하게 전체 문자열 저장")은 새 규칙으로 바꾼다.

- [ ] **Step 5: 초기화 4012-4021, 4527-4532에 `_bcode` 비우기 추가**

- [ ] **Step 6: 문법 검사** — `php -l application/shop/views/mobile/compage/recruit_write1_1.php` → `No syntax errors detected`

- [ ] **Step 7: 임시저장 복원 검증(Review Focus 4)** — 모바일에서 근무지·노출지역 선택 → 페이지 새로고침 → hidden `#ad_bcode`, `#expose_addr1_bcode` 값이 유지되는지 콘솔 확인 → 등록 → Task 4 Step 6과 같은 SQL로 세 행 확인.

- [ ] **Step 8: 커밋 확인** — 메시지: `공고 모바일 화면 법정동코드 전달·임시저장 복원, 노출지역 복사 제거`

---

### Task 6: 이력서 서버 저장 — `ad_bcode[]` 수신·저장·프리필

**Files:**
- Modify: `application/shop/controllers/mypage_proc.php`
  - `resume_write` 414-497 (PC 단계 저장)
  - `resume_write1` 705-752 (모바일 단계 저장)
  - `resume_autofill_complete` 792-898 (가입 완료 자동이력서)
  - `resume_complete` 1391-1426 (수정), 1598-1634 (신규)
- Modify: `application/shop/controllers/mypage.php:503-527`, `631-644`
- Modify: `application/shop/controllers/resume.php:594-618`

**Interfaces:**
- Consumes: POST `ad_bcode[]` (배열; PC `FormData`, 모바일 `serialize`, 자동이력서 payload 모두 배열)
- Produces: `$step1["ad_bcode"]`(배열), `$addr_list[i]["ad_bcode"]` / `$data["addr_list"][i]["ad_bcode"]` / `$addr[i]["ad_bcode"]` (뷰 프리필)

- [ ] **Step 1: `resume_write`(425-430)에 `$ad_bcode = input_post("ad_bcode", "")`, `$sl_txt`(491-496)에 `"ad_bcode" => $ad_bcode` 추가**

- [ ] **Step 2: `resume_write1`(705-711)과 `resume_autofill_complete`(792-798)에 `$ad_bcode = isset($_POST["ad_bcode"]) ? (array)$_POST["ad_bcode"] : [];` 추가, 각 `$sl_txt`(746-752, 892-898)에 키 추가**

- [ ] **Step 3: `resume_complete` 두 곳** — 1391-1410 패턴으로 `$ad_bcode_raw`/`$ad_bcode` 배열화 추가, `$arr_addr`(1415-1426, 1623-1634)에 `"ad_bcode" => $ad_bcode[$idx] ?? ""` 추가

- [ ] **Step 4: 프리필 3곳**(`mypage.php` 503-527 → `$addr_list[]`, 631-644 → `$data["addr_list"][]`, `resume.php` 594-618 → `$addr[]`)에 `"ad_bcode" => ...[$idx] ?? ""` 추가. 503-514 패턴은 `$ad_bcode_arr` 배열화도 함께.

- [ ] **Step 5: 문법 검사**

Run: `php -l application/shop/controllers/mypage_proc.php; php -l application/shop/controllers/mypage.php; php -l application/shop/controllers/resume.php`
Expected: `No syntax errors detected` ×3

- [ ] **Step 6: 커밋 확인** — 메시지: `이력서 저장·프리필 경로에 법정동코드(ad_bcode[]) 추가`

---

### Task 7: 이력서 PC 화면 (`resume_write.php`)

**Files:**
- Modify: `application/shop/views/web/mypage/resume_write.php`
  - `createAddressListItem` 1771-1794
  - `selectAddrInfo`/`finalizeAddrInfo` 1834-1899
  - `onChangeAreaApply`/`addAddrFromRegion`/`processItem` 1902-1967
  - 자동이력서 payload 호출 2045-2052

**Interfaces:**
- Consumes: Task 2 `selectAddrInfo(…, detail, bcode)`; Task 6 `addr_list[i].ad_bcode`
- Produces: hidden `ad_bcode[]` (폼 `#frmAll` `FormData`로 전송)

- [ ] **Step 1: `createAddressListItem`** — `var bcode = addrData.ad_bcode || ""` 추가, hidden `<input type="hidden" name="ad_bcode[]" value="…">` 추가. **1773의 `addrData.ad_zip_code`를 `addrData.ad_zipcode`로 수정**(스펙 5-3 E: 서버 데이터는 `ad_zipcode` 키라 기존 우편번호가 빈 값으로 다시 그려지던 버그).

- [ ] **Step 2: `selectAddrInfo(zipcode, doro, jibun, addr, x, y, detail, bcode)`로 확장, `finalizeAddrInfo`의 `item`에 `ad_zipcode: zipcode`(키 이름 교정), `ad_bcode: bcode || ""` 추가**. 1876의 `ad_zip_code` 키도 `ad_zipcode`로.

- [ ] **Step 3: `addAddrFromRegion(addr, x, y, bcode)`로 확장** — `item`에 `ad_zipcode: ""`, `ad_doro: ""`, `ad_bcode: bcode || ""`. `processItem`의 `addressSearch` 콜백에서 `var bcode = (result[0].address && result[0].address.b_code) || ""`를 꺼내 넘긴다. geocoder 불가 시 `addAddrFromRegion(addr, "", "", "")`.

- [ ] **Step 4: 자동이력서 호출(2045-2052)에 7·8번째 인자 `"", payload.ad_bcode || ""` 추가**

- [ ] **Step 5: 문법 검사** — `php -l application/shop/views/web/mypage/resume_write.php` → `No syntax errors detected`

- [ ] **Step 6: 저장 검증** — PC 이력서: 희망지역1 건물 주소(juso), 희망지역2 "서울특별시 강남구 전체"(지역 팝업) 선택 후 저장.

```sql
SELECT ad_zipcode, ad_jibun, ad_doro, ad_bcode FROM st_address WHERE ad_type='RESUME' AND ad_key={ru_idx} ORDER BY ad_idx;
```
Expected: 1행 zipcode 5자리·juso 원본·코드 10자리 / 2행 zipcode `''`, jibun `서울특별시 강남구`, doro `''`, bcode `1168000000`. 이어서 같은 이력서를 다시 열었을 때 1행의 우편번호가 화면 hidden에 그대로 남는지 확인(Step 1 버그 수정 확인).

- [ ] **Step 7: 커밋 확인** — 메시지: `이력서 PC 화면 법정동코드 전달, 우편번호 키 이름 오류 수정`

---

### Task 8: 이력서 모바일 화면 (`resume_write1.php`)

**Files:**
- Modify: `application/shop/views/mobile/mypage/resume_write1.php`
  - `createAddressListItem` 927-955
  - `saveResumeStep1Data` addr_list 1018-1029
  - 자동작성 addrItem 1516-1524
  - `selectAddrInfo`/`finalizeAddrInfo` 1575-1652
  - `onChangeAreaApply`/`addAddrFromRegion`/`processItem` 1673-1745

**Interfaces:**
- Consumes: Task 2, Task 6
- Produces: hidden `ad_bcode[]` (`$("#frm").serialize()`로 전송)

- [ ] **Step 1: `createAddressListItem`에 `ad_bcode` hidden 추가(944-951 블록)**

- [ ] **Step 2: `saveResumeStep1Data`의 addr_list 항목(1020-1028)에 `ad_bcode: $item.find("input[name='ad_bcode[]']").val() || ""` 추가** — `rebuildAddressList`는 `createAddressListItem`을 쓰므로 복원은 자동.

- [ ] **Step 3: 자동작성 addrItem(1516-1524)에 `ad_bcode: payload.ad_bcode || ""` 추가**

- [ ] **Step 4: `selectAddrInfo(…, detail, bcode)` 확장, `finalizeAddrInfo` item에 `ad_bcode: bcode || ""`**

- [ ] **Step 5: `addAddrFromRegion(addr, x, y, bcode)` 확장, `processItem`에서 `result[0].address.b_code` 추출** — Task 7 Step 3과 동일 규칙.

- [ ] **Step 6: 문법 검사** — `php -l application/shop/views/mobile/mypage/resume_write1.php` → `No syntax errors detected`

- [ ] **Step 7: 임시저장 복원 검증(Review Focus 4)** — 모바일 이력서에서 희망지역 2곳 선택 → 다음 단계 → 뒤로 → hidden `ad_bcode[]` 2개 값 유지 확인 → 저장 → Task 7 Step 6 SQL로 확인.

- [ ] **Step 8: 커밋 확인** — 메시지: `이력서 모바일 화면 법정동코드 전달·임시저장 복원`

---

### Task 9: 가입 완료 화면 (모바일·PC)

**Files:**
- Modify: `application/shop/views/mobile/member/join_mem_finish.php:498-545` (GPS 콜백), `709-719` (수동 선택 payload)
- Modify: `application/shop/views/web/member/join_mem_finish.php:604-613` (수동 선택 payload), `658-679` (GPS)

**Interfaces:**
- Consumes: Task 1의 응답 `parts[6]`; 카카오 JS `addressSearch` 결과 `result[0].address.b_code`
- Produces: payload 키 `ad_bcode`(문자열) → `doResumeAutofill`이 배열화하여 `resume_autofill_quick`으로 전송

- [ ] **Step 1: 모바일 GPS 콜백** — `var bcode = (parts.length > 6 && parts[6]) ? String(parts[6]).trim() : "";` 를 `frontPart` 아래에 추가. `__quickInfoGpsAddr`(520-528)과 `payload`(537-545)에 `ad_bcode: bcode` 추가. 지번·도로명·우편번호 칸은 **그대로**(동 단위 유지).

- [ ] **Step 2: 모바일 수동 선택 `autoPayload`(709-719)에 `ad_bcode: (result[0].address && result[0].address.b_code) || ""` 추가**

- [ ] **Step 3: 모바일 `doResumeAutofill`(369-390)의 배열화 목록에 `ad_bcode` 추가**

- [ ] **Step 4: PC** — `addrPayload`(604-613)에 `ad_bcode` 추가(Step 2와 같은 식), GPS `__quickInfoManualAddr`(670-679)에 `ad_bcode: bcode` 추가(`parts[6]` 추출은 Step 1과 같은 식), `doResumeAutofill`(526-532) 배열화에 `ad_bcode` 추가.

- [ ] **Step 5: 문법 검사** — `php -l` 두 파일 → `No syntax errors detected`

- [ ] **Step 6: 옛 응답 방어 검증(Review Focus 5)** — 콘솔에서 `returnLocation` 콜백 전에 `get_gps_address` 응답을 6조각짜리로 바꿔 넣어도(`parts.length === 6`) payload의 `ad_bcode`가 `""`이고 `"undefined"`가 아닌지 확인.

- [ ] **Step 7: 저장 검증** — 모바일 가입 완료에서 (a) GPS 허용 → 적용하기, (b) 지역 수동 선택 → 적용하기 각각:

```sql
SELECT ad_zipcode, ad_jibun, ad_doro, ad_bcode FROM st_address WHERE ad_type='RESUME' AND mm_idx={mm_idx} ORDER BY ad_idx DESC LIMIT 1;
```
Expected: 두 경우 모두 zipcode `''`, doro `''`, jibun 동 단위 정식명, bcode 10자리.

- [ ] **Step 8: 커밋 확인** — 메시지: `가입 완료 지역 선택·GPS 경로에 법정동코드 추가 (동 단위 유지)`

---

### Task 10: 전체 검증과 마무리

**Files:**
- Modify: `docs/superpowers/specs/2026-12-10-address-input-normalization-design.md` (검증 결과 기록)

- [ ] **Step 1: 수정 파일 전체 문법 검사**

Run (PowerShell): `git diff --name-only develop | Where-Object { $_ -like '*.php' } | ForEach-Object { php -l $_ }`
Expected: 모든 줄 `No syntax errors detected`

- [ ] **Step 2: 검색 결과 불변 확인(스펙 9절)** — 작업 전후로 같은 조건의 공고 목록 지역 검색(`/recruit/job_list?area=…`) 건수가 같은지 사용자에게 비교 요청. 다르면 Task 3 Step 4의 `ad_jibun` 보존 여부를 먼저 의심한다.

- [ ] **Step 3: 빈 코드 비율 집계 쿼리 전달** — 운영 반영 후 쓰라고 스펙 9절 끝에 추가:

```sql
SELECT ad_type, SUM(ad_bcode = '') AS no_code, COUNT(*) AS total
FROM st_address WHERE reg_dt >= '2026-12-10' GROUP BY ad_type;
```

- [ ] **Step 4: 변경 요약을 사용자에게 보고하고 마지막 커밋 확인** — 메시지: `주소 입력 정규화 검증 결과 기록`
