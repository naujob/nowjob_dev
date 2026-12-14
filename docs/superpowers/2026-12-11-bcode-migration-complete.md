# 법정동코드(bcode) 도입 작업 완료 보고

**작업 기간**: 2026-12-10 ~ 2026-12-11  
**브랜치**: develop

---

## 목표

기존 텍스트 LIKE(`%경기도%`) 기반 주소 처리를 **법정동코드(bcode) prefix 조건**으로 전환하여 검색 성능 향상 및 주소 데이터 정합성 확보.

---

## 1단계: DB 스키마 준비 (2026-12-10)

### 커밋: `abc510bc`
**st_address · location_data에 법정동코드 컬럼 추가 마이그레이션**

- `st_address.ad_bcode` VARCHAR(10) 추가
- `location_data.bcode` VARCHAR(10) 추가, 인덱스 추가

---

## 2단계: 법정동코드 전달 경로 구축 (2026-12-10)

### 커밋: `f1a4be67`
**GPS 주소 응답과 juso 주소검색에 법정동코드 전달**

- GPS 역지오코딩 응답에 `bcode` 포함
- juso.go.kr 도로명 주소 검색 응답에 `bcode` 포함

### 커밋: `806acee3`
**공고 주소에 법정동코드 저장, 노출지역 우편번호·도로명 정규화**

- 공고 등록/수정 시 `ad_bcode` 저장
- 노출지역(expose_addr) 우편번호·도로명 정규화

### 커밋: `fb748f9d`
**이력서 주소에 법정동코드 저장, 우편번호 키 오타 수정**

- 이력서 등록/수정 시 `ad_bcode` 저장

### 커밋: `575d1ee3`
**가입 완료 지역 선택·GPS 경로에 법정동코드 추가 (동 단위 유지)**

- 회원가입 완료 화면 지역 선택 시 bcode 저장

---

## 3단계: location_data bcode 적재 (2026-12-11)

### 커밋: `14e640ee`
**location_data 법정동코드 적재 생성 라이브러리와 테스트 추가**

- bcode 적재 PHP 라이브러리 작성
- 단위 테스트 추가

### 커밋: `c0315588`
**location_data 법정동코드 적재 SQL과 보고서 생성**

- `location_data` 전체 행에 bcode 채우는 SQL 생성
- 적재 보고서 작성

### 커밋: `d729b114`
**법정동코드 적재 검증 결과 기록**

- 적재 결과 검증 (매칭률, 미매칭 행 등)

### 커밋: `e4e156ec`
**법정동코드 적재 리뷰 수정: 좌표 맞바꾸기 행별 UPDATE, JS 배열 전송 옵션 제거, CLI 가드**

### 커밋: `b503d7fa`
**법정동코드 적재 개발 적용 기록 및 미매칭 3행 정리 SQL 추가**

### 커밋: `5ea2e144`
**location_data 행정동 행 55건을 법정동으로 정리하고 좌표 채우기 스크립트 추가**

- 행정동으로 잘못 들어간 55행을 법정동으로 교체
- 행정동 행은 새로 넣지 않기로 확정

---

## 4단계: 지역 팝업 → bcode 조회 연동 (2026-12-11)

### 커밋: `08fef5a2`
**지역 팝업 주소 문자열로 법정동코드·좌표 조회하는 get_location_geo 추가**

- `membermodel.php`에 `get_location_geo()` 메서드 추가
- 주소 문자열 → bcode, 위경도 반환

### 커밋: `149ce460`
**지역 팝업 주소로 법정동코드·좌표 조회하는 공통 JS 추가**

- 지역 팝업 선택 시 `get_location_geo` API 호출하여 bcode 받아오는 공통 JS

### 커밋: `a5b68521`
**공고 노출지역 팝업 선택 시 location_data 코드·좌표 우선 사용**

### 커밋: `16c21a3e`
**이력서 희망지역 팝업 선택 시 location_data 코드·좌표 우선 사용**

### 커밋: `12298033`
**가입 완료 지역 선택 시 location_data 코드·좌표 우선 사용**

---

## 5단계: 검색 로직 bcode 전환 (2026-12-11)

### bcode prefix 길이 규칙

| step | 단계 | prefix 길이 | 예시 |
|------|------|-------------|------|
| 1 | 시도 | 2자리 | `41%` → 경기도 |
| 2 | 시군구 | 5자리 | `41135%` → 성남시 분당구 |
| 3 | 읍면동 | 8자리 | `41135107%` → 삼평동 |

### 최종 전략: **bcode 있으면 bcode만, 없으면 텍스트 LIKE fallback**

- bcode 조건 생성 성공 → bcode 조건만 사용 (인덱스 사용, 빠름)
- bcode 조건 생성 실패 → 텍스트 LIKE fallback
- `pm_addr`(광고 주소) → 항상 텍스트 LIKE (bcode 미보유)
- OR 병행 금지: 텍스트 `%값%`은 인덱스 미사용 → 풀스캔

### 커밋: `a9551719`
**크론 매칭 로직을 bcode 기반으로 전환**

- `cron_proc.php` 매칭 발송 로직의 주소 조건을 bcode prefix로 전환

### 커밋: `6f04f9a5`
**공고 검색 bcode 기반으로 전환 및 search-result-count 버그 수정**

- `getRecruitSearchList2025` 등 공고 검색 함수 bcode 전환
- search-result-count 표시 버그 수정

### 커밋: `d8684f2b` → `d7575c5b` → `cea0df78` (최종)
**membermodel.php 주소 검색 조건을 bcode 기반으로 전환**

전환된 함수:

| 함수 | 비고 |
|------|------|
| `getRecruitSearchList2025` | bcode 3개 컬럼 추가, search_addr_step 파라미터 추가 |
| `getRecruitPinsMapList2025` | 지도 핀 목록, bcode 1컬럼 |
| `getRecruitMapList2025` | 지도 전체 목록, 동일 패턴 |
| `getResumeSearchList2025` | GROUP BY → `MIN(cc.ad_bcode) AS ad_bcode` |

추가된 헬퍼: `make_addr_bcode_condition($bcode_cols, $addr_array, $step_array)`

---

## 개발 서버 vs 운영 서버 차이

개발 서버에서 bcode 기반 12건 / 텍스트 기반 18건 차이 발생.  
→ 개발 서버 `st_address.ad_bcode` NULL 6건 (데이터 문제, 코드 문제 아님).  
→ 운영 서버는 `ad_bcode` 모두 채워져 있으므로 정상 동작.

---

## 미완료 / 추후 검토

- `job_post.php` 지도 표시용 Kakao Maps SDK 대체 여부
  - bcode는 행정구역 단위(읍면동)라 GPS 핀 표시 대체 불가
  - 카카오톡 공유 기능 `kakao.js` SDK 별도 필요 → SDK 완전 제거 불가
  - 옵션: 정적 이미지 URL 방식 또는 지도 영역 제거 후 길찾기 링크만 유지
