# 주소 입력 정규화 + 법정동 코드 저장 설계 (2026-12-10)

## 1. 목적과 배경

주소를 받는 화면이 여섯 곳인데 팝업 형식이 조금씩 달라 `st_address`의 `ad_zipcode`·`ad_jibun`·`ad_doro`에 빈 값이 들어가거나, 가공된 값(동네 이름을 세 칸에 복사, 시도명 축약)이 들어간다. 이 때문에 검색·매칭이 글자 비교에 의존하고 표기 차이에 취약하다.

이번 작업으로 다음을 이룬다.

1. 모든 입력 경로에서 **API가 준 정식 값**을 가공 없이 `ad_zipcode`·`ad_jibun`·`ad_doro`에 저장한다.
2. **법정동 코드 10자리**(`ad_bcode`)를 함께 저장해, 이후 검색과 크론 매칭을 코드 기준으로 바꿀 수 있는 바탕을 만든다.

사용 목적(사용자가 밝힌 것): 공고·인재 검색, 크론의 기업↔개인 주소 매칭, 앞으로의 지역 기능 확장.

## 2. 목표 / 비목표 / 하면 안 되는 것

**목표**
- 여섯 화면이 같은 규칙으로 주소를 저장한다.
- 새로 저장되는 모든 `st_address` 행에 `ad_bcode`가 채워진다(코드를 얻지 못한 경우만 빈 값, 저장은 막지 않음).
- 기존 검색·매칭 동작은 그대로 유지된다(이번에는 저장 쪽만 손댄다).

**비목표(이번 범위 밖)**
- 검색·매칭 로직을 코드 기준으로 바꾸는 일. 다음 단계.
- 기존 행의 `ad_bcode` 백필. 다음 단계.
- `location_data`에 법정동 코드 **데이터 적재**와 팝업이 코드를 직접 넘기는 변경. 다음 단계. (빈 컬럼 `bcode CHAR(10)`만 이번 마이그레이션에 함께 추가, 사용자 결정 2026-12-10)
- `ad_addr`(화면 표시용 축약 주소)의 규칙 변경. 표시용이라 그대로 둔다.

**하면 안 되는 것**
- 동네 단위 주소에 사용자가 고르지 않은 건물 주소(목록 첫 건 등)를 대표값으로 넣는 것.
- 저장 로직을 고치면서 기존 데이터 형식을 바꾸거나 삭제하는 것.

## 3. 사실 관계 (설계의 근거)

주소에는 두 크기가 있다.
- **건물 주소**: 우편번호·도로명·지번이 각각 하나로 정해진다. 공고 근무지, 이력서 희망지역의 건물 단위 입력이 여기 해당.
- **동네 주소**(읍·면·동): 우편번호는 여러 개, 도로명은 없다. 공고노출지역 1·2, 이력서 희망지역의 동 선택, 가입 완료 지역 선택이 여기 해당. API에 물어봐도 "그 동의 우편번호"는 돌려주지 않는다.

따라서 동네 주소의 `ad_zipcode`·`ad_doro`는 **"해당 없음"이 맞는 값**이며 빈 문자열로 저장한다. 대신 `ad_jibun`(정식명)·좌표·`ad_bcode`로 완전한 상태가 된다.

법정동 코드는 각 입력 경로에서 이렇게 얻는다.

| 경로 | 코드 출처 | 비고 |
|---|---|---|
| juso 주소검색 (`addr_search_api.php`) | 응답의 `admCd` | 이미 받아 `#gpsApiFrm`에 넣고 있으나 `selectAddrInfo`에 넘기지 않음 ([web/_layout/addr_search_api.php:191,241](../../../application/shop/views/web/_layout/addr_search_api.php#L191)) |
| 지역 선택 팝업 (카카오 JS `Geocoder.addressSearch`) | 결과 `result[0].address.b_code` | 좌표를 얻으려고 이미 호출 중이라 추가 호출 없음 |
| GPS (서버 `get_gps_address`) | 카카오 REST `coord2regioncode`의 `region_type='B'` 항목 `code` | `kakaoRestApi()`가 이 엔드포인트를 이미 지원 ([common_helper.php:1782](../../../application/common/helpers/common_helper.php#L1782)) |

## 4. 접근 방식 비교

| | 내용 | 장점 | 단점 |
|---|---|---|---|
| **(가) 채택** | 동네 주소는 zipcode·doro 빈 값 + `ad_bcode` 저장. 저장 로직과 전달 경로만 정리 | 입력 UX 불변, 검색 호환, 되돌리기 쉬움, 코드로 확장 가능 | 동네 행의 zipcode·doro는 계속 빈 값 |
| (나) | 동네 선택 화면도 juso 건물 주소검색으로 교체 | 모든 행에 세 값 채워짐 | 노출지역·희망지역의 뜻("이 동네")과 안 맞음, 입력 부담 증가, 화면 교체 범위 큼 |
| (다) | 동네 주소에 대표 건물 주소를 임의로 채움 | 빈 칸 없음 | 사용자가 고르지 않은 주소 저장 → 가짜 데이터. 금지 |

사용자가 (가)를 택했다(2026-12-10 대화).

## 5. 결정 사항

### 5-1. DB
- `st_address`에 `ad_bcode CHAR(10) NOT NULL DEFAULT ''` 추가, 인덱스 `idx_st_address_bcode (ad_bcode)`.
  - 앞자리 검색(`LIKE '11680%'`)이 인덱스를 타도록 CHAR 고정 길이.
- 마이그레이션 SQL 파일로 제공한다(기존 관례: 날짜 접두 파일명).

### 5-2. 저장 규칙 (모든 경로 공통)

| 컬럼 | 건물 주소(juso) | 동네 주소(지역 팝업) | GPS(가입 완료) |
|---|---|---|---|
| `ad_zipcode` | `zipNo` 원본 | `''` | `''` |
| `ad_jibun` | `jibunAddr` 원본 | `location_data` 정식명 "시도 시군구 읍면동" | "시도 시군구 읍면동" (지금과 같음, 번지 없음) |
| `ad_doro` | `roadAddr` 원본 | `''` | `''` |
| `ad_bcode` | `admCd` | `address.b_code` | `coord2regioncode` B코드 |

- **GPS 경로는 동 단위를 유지한다(사용자 결정 2026-12-10, (ㄱ))**: 가입 완료의 GPS 주소는 회원의 현재 위치라 이력서 주소로 기업에 노출되므로, 기존 코드가 일부러 동 단위까지만 저장하던 결정([mobile/member/join_mem_finish.php:500](../../../application/shop/views/mobile/member/join_mem_finish.php#L500))을 그대로 둔다. 이번에는 `ad_bcode`만 덧붙인다.
| `ad_gps_x/y` | 기존 방식 유지 | 기존 방식 유지 | 기존 방식 유지 |
| `ad_addr` | 기존(축약) 유지 | 기존 유지 | 기존 유지 |

- 서버는 받은 값을 **가공하지 않고** 저장한다. 길이 초과만 잘라내지 말고 그대로 저장이 안 되면 오류로 돌려준다(아래 "확인 필요").
- 코드가 비어 와도 저장은 진행한다(기존 사용자 흐름을 막지 않음). 빈 코드 비율은 운영 후 집계한다.
- **코드 체계 확인(답변됨)**: juso `admCd`와 카카오 `b_code`·`coord2regioncode`의 B코드는 모두 행정안전부 **법정동코드 10자리**(시도2+시군구3+읍면동3+리2)로 같은 체계다. 예: 역삼동 = `1168010100` 양쪽 동일. 구현 시 샘플 주소 1건으로 두 값이 같은지 눈으로 한 번 확인하고 시작한다.
- **"구/시 전체" 선택(설계자 결정)**: 지역 팝업에서 읍면동 없이 "서울특별시 강남구"까지만 고르면 `ad_jibun`="서울특별시 강남구", `ad_bcode`는 카카오가 주는 그대로 `1168000000`(뒷자리 0)을 저장한다. 이것이 법정동코드 체계의 시군구 코드이므로 가공이 아니다. 다음 단계 검색에서 뒷자리 `00000`은 "그 시군구 전체"로 읽는다. "코드 없음"은 빈 문자열로만 표현한다.
- **수정 화면에서 노출지역을 재선택하지 않고 저장하는 경우(설계자 결정)**: hidden에 DB 값이 프리필되어 옛 형식(zipcode·doro에 지역명, bcode 빈 값)이 그대로 되돌아온다. 서버는 `RECRUIT_EXPOSE_1/2` 타입에 한해 `ad_zipcode`·`ad_doro`를 항상 `''`로 저장한다(동네 주소에는 원래 없는 값이므로 규칙 적용이지 API 값 가공이 아님). `ad_bcode`는 받은 값 그대로(빈 값이면 빈 값) 저장하고, 프리필 hidden에도 `ad_bcode`를 포함해 이미 있는 코드가 재저장 때 사라지지 않게 한다. 백필은 여전히 다음 단계다.

### 5-3. 경로별 수정 지점

**A. juso 경로 (`selectAddrInfo` 호출부)**
- `web/_layout/addr_search_api.php`, `mobile/_layout/addr_search_api.php`: `selectAddrInfo(post, doro, jibun, selectedAddr, x, y, detail?, admCd)`처럼 코드를 마지막 인자로 넘긴다. 기존 인자 순서는 유지해 다른 호출부가 깨지지 않게 한다.
- 받는 쪽 4곳: `web/compage/recruit_write.php` `selectAddrInfo`, `mobile/compage/recruit_write1_1.php` `selectAddrInfo`, `web/mypage/resume_write.php` `selectAddrInfo`/`createAddressListItem`, `mobile/mypage/resume_write1.php` 같은 함수. hidden `ad_bcode`(또는 `ad_bcode[]`)를 추가해 담는다.
- 참고: `isResumeWritePage`에서 `selectedAddr`를 지번으로 고정하는 기존 분기는 그대로 둔다.

**B. 지역 선택 팝업 경로 (`onChangeAreaApply`)**
- 공고노출지역(`recruit_write.php` 3235-3268, `recruit_write1_1.php` 4512-4559): `_zipcode`·`_doro_val`에 지역명 복사를 **중단**하고 `''`, `_jibun`에 정식명, 새 hidden `expose_addrN_bcode`에 코드. 좌표는 지금 비워 두는데, 카카오 `addressSearch`를 호출해 좌표와 코드를 함께 받는다(이력서 희망지역과 같은 방식으로 통일).
- 이력서 희망지역 동 선택(`resume_write.php` 1902-1960대, `resume_write1.php` 1673-1745): 이미 `addressSearch`를 호출하므로 `result[0].address.b_code`를 `ad_bcode[]`에 담는다.
- 가입 완료 수동 선택(`mobile/member/join_mem_finish.php` 677-752, `web/member/join_mem_finish.php` 566-628): 같은 `addressSearch` 결과에서 코드를 payload에 추가.
- `addressSearch`가 실패하면 코드·좌표를 빈 값으로 두고 저장은 진행한다(현재 동작 유지).

**C. GPS 경로 (`common_proc.php :: get_gps_address` 1527-1576)**
- 응답 형식 `"시도 구군 동 ^지번^도로명^우편번호^x^y"`는 유지하고, 끝에 `^bcode`를 덧붙인다. `coord2regioncode`를 추가 호출해 `region_type='B'` 항목의 `code`를 넣는다. 실패하면 빈 값.
- 받는 쪽 `join_mem_finish.php` 두 파일(mobile 494-558, web 650-689): 지금처럼 `parts[0]`(동 단위)만 `ad_jibun`에 쓰고, 새 `parts[6]`을 `ad_bcode`에 넣는다. `parts[1~3]`(번지 지번·도로명·우편번호)은 **계속 쓰지 않는다**(개인정보 보호 결정 유지).
- `getFullSidoName`은 그대로 둔다(화면 표시용 `parts[0]`에만 영향).

**D. 서버 저장**
- `compage_proc.php :: recruit_complete` 3144-3227 (수정) 및 3448-3536 (신규): `ad_bcode`, `expose_addrN_bcode`를 읽어 `$arr_addr`·`$arr_expose`에 포함.
- `mypage_proc.php` 1384-1434 (이력서 수정) 및 1590-1640 (신규): `ad_bcode[]` 배열을 다른 주소 배열과 같은 방식으로 처리.
- `mypage_proc.php :: resume_autofill_quick`(가입 완료 자동이력서): payload의 `ad_bcode` 저장.
- `common_proc.php :: set_addr_info`(MEMBER 행): 이번에는 손대지 않는다. 호출 화면이 코드를 보내지 않으므로 빈 값으로 저장된다. (다음 단계에서 지도 저장 경로와 함께 처리)
- 공고 복사(`recruitmodel.php` 2076, 2155-2211, `compage_proc.php` 3742-3790)는 `SELECT *` → insert 통째 복사라 컬럼 추가만으로 `ad_bcode`가 자동 포함된다(검토 확인). 별도 수정 없음.
- **단계 저장·임시 복원 경로(검토에서 추가)**: 공고 주소는 `recruit_complete`가 직접 POST를 읽지 않고 단계 저장(`site_log`의 `$step1`)에서 읽는다. 따라서 단계 저장 함수(`compage_proc.php :: recruit_write1_1` 2493~, 웹 쪽 1724~2600대)와 미리보기·임시 복원(`compage.php:689`, `:1755`, `recruit_write1_1.php:1978`, `:2177`)에도 `ad_bcode`, `expose_addr1_bcode`, `expose_addr2_bcode`를 넣어야 실제 저장까지 도달한다.

**E. 보조 정리(이번 범위에 포함, 작음)**
- 노출지역 행의 `ad_zipcode`·`ad_doro`에 지역명이 들어가던 것을 멈추므로, 이 두 칸을 읽는 곳이 없는지 확인. 조사 결과 노출지역 표시는 `ad_addr`·`ad_jibun`만 쓰며 `expose_s_addr`(doro+jibun 결합) 검색 조건은 jibun만으로도 동일하게 걸린다. 구현 시 재확인한다.
- `resume_write.php`의 `createAddressListItem`이 `ad_zip_code` 키를 읽는데 hidden 이름은 `ad_zipcode[]`다. 서버 데이터는 `ad_zipcode`로 오므로 기존 주소를 다시 그릴 때 우편번호가 빈 값이 된다. 키를 `ad_zipcode`로 맞춘다.

### 5-4. 바꾸지 않는 것
- 검색(`make_addr_like_condition`)·크론 매칭·지도 핀 저장(`set_addr_info`) 로직.
- `ad_addr` 축약 규칙과 `fRemoveBigAdrJS`.
- `location_data` 테이블.

## 6. 구현자에게 맡기는 것
- hidden input 이름과 `onChangeAreaApply` payload 키 이름(단, 서버가 읽는 이름은 `ad_bcode`, `expose_addr1_bcode`, `expose_addr2_bcode`로 고정).
- `coord2regioncode` 실패 시 로그 메시지 형식(`error_log`, 접두어 `GPS_BCODE`).
- 마이그레이션 파일 경로(기존 SQL 파일이 모여 있는 위치를 따른다).

## 7. 테이블 구조 확인 결과 (2026-12-10, 사용자 제공)

```
ad_zipcode varchar(10) NOT NULL
ad_jibun   varchar(100) NOT NULL
ad_doro    varchar(100) NOT NULL
ad_detail  varchar(100) NOT NULL
ad_addr    varchar(100) DEFAULT NULL
ad_gps_x/y decimal(14,10) DEFAULT NULL
ad_type    enum('MEMBER','RESUME','RECRUIT','RECRUIT_EXPOSE_1','RECRUIT_EXPOSE_2','TRADE')
charset utf8mb3, KEY (ad_key), (mm_idx), (ad_type), (mm_idx, ad_type, ad_key)
```

- **"잘림"의 원인 확정**: 노출지역 선택 시 `ad_zipcode`(10자)에 "서울특별시 강남구 역삼동"(12자)을 넣어 잘렸다. 설계대로 동네 주소의 `ad_zipcode`를 `''`로 바꾸면 해결된다. 컬럼 길이는 늘리지 않는다(우편번호는 5자).
- `ad_jibun`·`ad_doro` 100자는 juso 원본(건물명 포함 보통 30~50자)에 충분하다. 늘리지 않는다.
- `ad_bcode` 컬럼은 없다. 아래 마이그레이션으로 추가한다.
- `TRADE` 타입은 이번 범위 밖.

### 마이그레이션 SQL
```sql
ALTER TABLE st_address
  ADD COLUMN ad_bcode CHAR(10) NOT NULL DEFAULT '' COMMENT '법정동코드 10자리' AFTER ad_doro,
  ADD KEY idx_st_address_bcode (ad_bcode);
```
- 기존 행은 `''`로 시작한다. 운영 반영은 사용자가 직접 한다(개발 서버에서 먼저 적용).

## 8. 다음 단계(이 문서 범위 밖, 순서 제안)
1. `location_data`에 법정동 코드 컬럼 추가 + 행안부 법정동코드 1회 적재 → 지역 팝업이 코드를 직접 넘기게 전환(카카오 의존 제거).
2. 기존 `st_address` 행 `ad_bcode` 백필(지번 → 카카오 주소검색).
3. 검색 조건을 `ad_bcode LIKE '시군구5자리%'` / `= 읍면동8자리` 로 전환, 크론 매칭을 코드 앞자리 비교로 전환.
4. `set_addr_info`(MEMBER)·지도 저장 경로에 코드 저장.

## 9. 검증 방법
- 여섯 화면 각각에서 저장 후 `SELECT ad_type, ad_zipcode, ad_jibun, ad_doro, ad_bcode, ad_gps_x, ad_gps_y FROM st_address WHERE ad_key=? ORDER BY ad_idx DESC`로 확인.
  - 건물 주소: 세 값 원본 + 코드 10자리.
  - 동네 주소: zipcode·doro `''`, jibun 정식명, 코드 10자리.
  - GPS: jibun 동 단위 정식명, zipcode·doro `''`, 코드 10자리.
- 공고노출지역을 고른 뒤 `ad_zipcode`가 더 이상 잘린 지역명이 아니라 `''`인지 확인(잘림 문제 해결 확인).
- 저장 전후로 공고 목록 지역 검색 결과 건수가 같은지 비교(검색 로직 불변 확인).
- `php -l`(8.3) 통과.
