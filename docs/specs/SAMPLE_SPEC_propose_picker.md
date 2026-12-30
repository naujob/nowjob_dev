# 견본 스펙: 제안할 공고 고르기 패널 (2026-12-29 정리)

> 이 문서는 `SPEC_TEMPLATE.md`를 채운 견본이다. 이미 만들어져 돌아가는 기능을 코드에서 읽어 거꾸로 정리했다.
> 새 스펙을 쓸 때 "이 정도 깊이로 쓴다"의 기준으로 삼는다. 규격은 `.claude/rules/design_rules.md`.

## 1. 목적

기업회원이 인재 상세에서 "제안하기"를 누르면, 자기 공고 중 하나를 골라 제안을 보낸다. 공고가 많은 기업회원은 상세 화면에 들어올 때마다 공고 전체를 미리 조회해 화면이 느렸다. 그래서 공고 목록을 "제안하기"를 누를 때 20건씩 받도록 한다.

## 2. 목표 / 이번에 하지 않는 것 / 하면 안 되는 것

- **목표**
  - 인재 상세에 들어올 때는 공고 목록을 조회하지 않는다.
  - 패널을 처음 열 때 첫 20건을 받고, 끝까지 내리면 다음 20건을 이어 받는다.
  - 공고 이름으로 검색할 수 있다.
  - 이 인재에게 이미 제안한 공고에는 "이미 제안" 표시가 붙는다.
  - PC와 모바일이 같은 마크업, 같은 스크립트, 같은 서버 함수를 쓴다.
- **이번에 하지 않는 것**: 제안을 보내는 처리 자체(기존 `common_proc`의 요청 처리 그대로).
- **하면 안 되는 것**: 다른 기업회원의 공고가 목록에 나오는 것. 이미 제안한 공고를 고르지 못하게 막는 것(고를 수 있고, 보내면 기존 재제안 안내가 나온다).

## 3. 확인한 사실

- 게재 중인 공고의 조건은 `mm_idx = ? AND rc_status = 'Y' AND rc_auto_yn != 'Y' AND rc_sdate <= NOW() AND rc_edate >= NOW()`이다. (`membermodel.php`의 `_recruitActiveWhere()`)
- 공고 한 건의 전체 값에는 지원 수, 본 지원자 수, 광고 이름 같은 하위 쿼리가 붙어 있어 건수가 많으면 무겁다. (`membermodel.php`의 `_recruitActiveSelectSql()`)
- 모바일 인재 상세는 팝업으로 여러 번 불러오므로 같은 스크립트가 여러 번 실행될 수 있다. (`propose_picker.js` 머리말)

## 4. 흐름

```
[화면] "제안하기" 누름
  → [스크립트] ProposePicker.open(panel, onReady)
  → [요청] POST /resume_proc/propose_recruit_list (last_idx=0, keyword='', ru_idx)
  → [컨트롤러] 로그인 확인 → 기업회원 확인 → 입력 정리 → 모델 호출 → 번역 → 표시값 덧붙임
  → [모델] 번호 21건만 먼저 고름 → 고른 20건의 전체 값 조회
  → [응답] code "00", data { list, has_more, last_idx, total }
  → [화면] data-list-state="loaded", 목록 그림 → onReady()가 패널을 연다

[화면] 목록을 바닥 가까이 내림 → 같은 요청 (last_idx=앞에서 받은 값) → 목록 뒤에 붙임
[화면] 검색 칸 입력이 0.3초 멈춤 → 앞선 요청 취소 → 같은 요청 (last_idx=0, keyword) → 목록을 비우고 새로 그림
```

## 5. 요청과 응답

| 항목 | 내용 |
|---|---|
| 주소 | `POST /resume_proc/propose_recruit_list` |
| `last_idx` | 마지막으로 받은 공고 번호. 선택. `max(0, (int))`. 0이면 처음부터 |
| `keyword` | 공고 이름 검색어. 선택. `trim` 뒤 50자까지 |
| `ru_idx` | 지금 보고 있는 인재의 이력서 번호. 선택. `max(0, (int))`. 있으면 "이미 제안" 여부를 함께 돌려준다 |
| 성공 | `code "00"`, `data.list`(공고 값 + `period`, `proposed`, `proposed_text`), `data.has_more`, `data.last_idx`, `data.total`(첫 묶음에만) |
| 실패 | `"90"` 로그인이 필요합니다. / `"97"` 기업회원만 이용 가능합니다. |

- `period`는 화면에 그대로 쓰는 기간 글자(`2026.01.01 ~ 2026.01.31`)다. 날짜 모양은 서버가 만든다.
- `total`은 첫 묶음(`last_idx = 0`)에서만 센다. 이어 받을 때는 다시 세지 않는다.

## 6. 권한

| 확인 | 방법 | 실패 시 |
|---|---|---|
| 로그인 | `$this->user->isLogin()` (함수 첫 줄. `resume_proc`는 로그인 없이 열리는 함수가 섞여 있다) | `json_return("90", "로그인이 필요합니다.")` |
| 회원 종류 | `$this->user->getUserType() != "COMP"` | `json_return("97", "기업회원만 이용 가능합니다.")` |
| 본인 것인지 | 회원 번호를 요청값이 아니라 `$this->user->getUserIdx()`에서 읽고, 모든 쿼리에 `mm_idx = ?`를 넣는다 | 다른 회원의 공고는 결과에 나오지 않는다 |

## 7. 데이터

- **쓰는 테이블과 컬럼**: `st_recruit`의 `rc_idx`, `mm_idx`, `rc_name`, `rc_status`, `rc_auto_yn`, `rc_sdate`, `rc_edate`. (출처: `membermodel.php`의 `_recruitActiveWhere()`)
- **새 컬럼·테이블·인덱스**: 없음.
- **쿼리와 인덱스**
  1. 번호만 고르는 쿼리: `SELECT rc_idx FROM st_recruit WHERE (게재 중 조건) [AND rc_idx < ?] ORDER BY rc_idx DESC LIMIT 21`. 한 회원의 공고 안에서만 찾고, 정렬이 공고 번호라 앞에서 필요한 만큼만 읽는다.
  2. 전체 값 쿼리: 1에서 고른 20건에 대해서만 `WHERE aa.rc_idx IN (...) AND aa.mm_idx = ?`. 무거운 하위 쿼리가 20건에만 돈다.
  3. 검색: `rc_name LIKE ? ESCAPE '!'`. 앞에 `%`가 붙지만 `mm_idx`로 먼저 좁힌 범위 안에서만 비교한다. 검색어의 `%`, `_`, `!`는 `!`를 붙여 글자 그대로 찾는다.
  4. 건수: `SELECT COUNT(*) ... WHERE (같은 조건)`. 첫 묶음에서만 실행한다.
  - `st_recruit.mm_idx` 인덱스가 있다는 것은 코드 주석을 근거로 한 것이다. 실제 인덱스 목록은 **확인 필요**.
- **값 넣는 방법**: 모두 `?` 값 묶음. `IN (...)`의 번호는 하나씩 `(int)`로 바꾼 뒤 넣는다. `LIMIT`은 `max(1, min(50, (int) $limit))`로 정리한 숫자다.
- **이어 받기**: `LIMIT 시작, 개수`가 아니라 `rc_idx < 마지막 번호`로 잇는다. 한 건 더(21건) 읽어 `has_more`를 정한다. 받는 사이 새 공고가 등록돼도 같은 공고가 두 번 나오지 않는다.
- **동시에 눌렀을 때**: 조회만 하므로 해당 없음.
- **트랜잭션**: 조회만 하므로 해당 없음.

## 8. 파일별 할 일

| 파일 | 맡는 일 한 가지 |
|---|---|
| `application/shop/controllers/resume_proc.php` — `propose_recruit_list()` | 권한 확인, 입력 정리, 응답 조립 |
| `application/common/models/membermodel.php` — `getRecruitActaiveListPage()` | 공고 한 묶음 조회 |
| 같은 파일 — `getRecruitActaiveCount()` | 전체 건수 |
| 같은 파일 — `_recruitActiveWhere()` | 게재 중 조건과 검색 조건 (목록과 건수가 같이 쓴다) |
| 같은 파일 — `getProposedStatusMap()` | 이 인재에게 이미 제안한 공고 찾기 |
| `application/shop/views/web/_partial/propose_picker.php` | 패널 마크업 (PC·모바일 공용) |
| `resource/shop/web/js/propose_picker.js` | 받기, 이어 받기, 검색, 상태 바꾸기 |
| `resource/shop/web/css/nv_propose_picker.css` | 상태에 따라 보이고 숨기기 |

## 9. 화면

- **PC·모바일**: 마크업, 스크립트, CSS 모두 한 벌이다. PC는 `web/resume/hr_post.php`가, 모바일은 `mobile/_partial/hr_post_sheets.php`가 같은 조각을 include 한다. 다른 것은 패널 id(`$pp_id`)와 "보내기"를 누를 때 패널을 닫을지(`$pp_submit_controls`)뿐이다.
- **처음 그릴 때**: 서버는 빈 패널과 고정 문구만 그린다. 목록은 그리지 않는다(이 기능의 목적).
- **조작 뒤**: 목록, 전체 건수, "이미 제안" 표시.
- **상태 속성** (패널에 둔다)

  | 속성 | 값 |
  |---|---|
  | `data-list-state` | `idle`(아직 안 받음) / `loading` / `loaded` / `error` |
  | `data-empty` | `none`(목록 있음) / `all`(등록된 공고 없음) / `search`(검색 결과 없음) |
  | `data-more` | `true`(아래로 더 있음) / `false` |
  | `data-ru_idx` | 이력서 번호 (서버가 넣는다) |
  | 줄의 `data-proposed` | `true`(이미 제안한 공고) |

- **실패**: 첫 묶음 실패는 패널을 열지 않고 안내를 띄운다. 이어 받기 실패는 "다시 시도" 버튼을 보인다.
- **빈 결과**: 공고가 없을 때와 검색 결과가 없을 때의 문구를 나눈다.
- **느린 응답**: 10초 시간 제한. 받는 중 다시 누르면 무시한다.
- **검색어를 빠르게 바꿀 때**: 앞선 요청을 취소하고, 요청 순번으로 늦게 온 옛 응답을 버린다.
- **출력**: 공고 이름은 `textContent`로만 넣는다. 패널 id는 `htmlspecialchars`를 거친다.
- **스크립트 구조**: 한 번만 실행되게 막고(`if (window.ProposePicker) return;`), 이벤트는 `document`에 한 번만 건다. 밖에 내놓는 것은 `window.ProposePicker.open`, `markProposed` 둘이다.

## 10. 다국어

- 고정 문구는 `t()`로 감쌌다: 진행중인 채용공고, 닫기, 공고명 검색, 검색어 지우기, 등록된 채용공고가 없습니다., 검색 결과가 없습니다., 공고 목록을 불러오지 못했습니다., 다시 시도, 보내기, 이미 제안.
- 공고 이름(회원이 쓴 글)은 `translate_rows($result["list"], ['rc_name' => 'T'])`로 바꾼다.
- 스크립트가 글자를 바꾸는 요소(`.pp-n`, `.pp-list`)에는 `data-lang-skip`을 붙였다.
- 언어를 바꾼 뒤 패널을 다시 열면 새 언어로 처음부터 다시 받는다(앞 묶음과 뒤 묶음의 언어가 섞이지 않게).

## 11. 보안과 개인정보

- 돌려주는 값은 요청한 기업회원 본인의 공고뿐이다. 다른 회원의 개인정보는 담기지 않는다.
- "이미 제안" 여부는 본인이 보낸 제안만 확인한다.
- 로그에 남기는 값 없음. 주소에 붙는 값 없음(POST).
- 다른 경로 확인: PC와 모바일이 같은 주소 하나를 쓰므로 따로 확인할 경로가 없다.

## 12. 알림·크론·외부 호출

알림·크론 해당 없음 — 조회만 한다. 중국어 화면에서는 `translate_rows()`가 저장된 번역을 읽고, 아직 번역이 없는 공고 이름은 원문으로 두고 번역 대기로 등록한다(`i18n_helper.php` 주석 기준).

## 13. 확인 방법

- `php -l`: `resume_proc.php`, `membermodel.php`, `propose_picker.php`.
- 화면
  1. 기업회원으로 인재 상세에 들어간다. 개발자 도구에서 이 주소로 가는 요청이 없어야 한다.
  2. "제안하기"를 누른다. 요청 1건, 목록 20건, 전체 건수 표시.
  3. 끝까지 내린다. 다음 20건이 붙고 같은 공고가 두 번 나오지 않는다.
  4. 검색어를 넣는다. 목록이 처음부터 다시 그려진다. `%`만 넣으면 `%`가 들어간 이름만 나온다.
  5. 로그아웃 상태에서 주소를 직접 부른다. `"90"`.
  6. 개인회원으로 부른다. `"97"`.
  7. PC와 모바일 양쪽에서 1~4를 확인한다.

## 14. 운영 반영

DDL 없음. 8장의 파일 5개를 함께 반영한다. 되돌릴 때는 같은 파일들을 이전 커밋으로 돌린다.

## 15. 정해지지 않은 것

- `st_recruit`의 실제 인덱스 목록 (7장).
