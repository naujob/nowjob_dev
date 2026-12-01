# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## 📋 규칙 파일 가이드

자세한 규칙은 `.claude/rules/` 디렉토리에서 확인하세요:

| 파일 | 내용 |
|------|------|
| `loging.md` | PHP, 모바일 JS 로그 출력 및 확인 방법 |
| `architecture.md` | 프로젝트 구조, MVC, 데이터베이스 설정 |
| `php_coding_standards.md` | PHP 8.3 기준 코딩 규칙, Null 병합 처리, 리팩토링 전략 |
| `javascript_state_management.md` | Data 속성 패턴을 활용한 상태 관리 |
| `rendering_strategy.md` | 서버사이드/클라이언트사이드 렌더링 선택 기준 |
| `chat_exit_policy.md` | 채팅방 나가기 정책 (**과거 기록**, 채팅 기능 제거됨) |
| `onboarding_funnel.md` | 앱 온보딩 퍼널(md_step1/2/3), splash의 step 분기, 퍼널 조회 쿼리 |
| `gstack.md` | gstack 스킬 목록 및 사용 지침 |

---

## 언어 및 커뮤니케이션 규칙

- **기본 응답 언어**: 한국어
- **코드 주석**: 한국어로 작성 / 주요함수와 변수에 대한 설명 주석 넣기
- **커밋 메시지**: 한국어로 작성
- **문서화**: 한국어로 작성
- **변수명/함수명**: 영어 (코드 표준 준수)

## 프로젝트 개요

구인/구직 플랫폼 (잡 보드). PHP CodeIgniter 3.x 기반의 멀티 도메인 웹 서비스. (채팅용 Node.js Socket.IO 서버는 기능 제거 중)

### 프로젝트 파일 경로

| 프로젝트 | 경로 |
|---------|------|
| **웹 서버 (로컬)** | `c:\Users\ssi06\nowapk_dev\dev_nowapk` |
| **웹 서버 (원격 개발)** | `/website/dev_nowapk` (SFTP 배포 대상) |
| **웹 서버 (원격 운영)** | `/website/nowapk` (사용자가 직접 반영) |
| **iOS (Swift)** | `C:\Users\ssi06\Documents\nowjob_google\nowjobswift 2510\nowjobswift\nowjobswift` |
| **안드로이드 (Java)** | `C:\Users\ssi06\Documents\nowjob_google\nowjob_android_2509_new` |
| **계획/문서** | `C:\Users\ssi06\.claude\plans` |

### 환경 구성

**로컬 개발 환경**
- Windows 11, PHP 8.3.6 (`php -l` 문법 검사용)
- 코드 기준: **PHP 8.3**

**서버 (전환 진행 중)**

| 구분 | 옛 서버 (현재 운영 중) | 신규 서버 (전환 대상) |
|------|------------------------|------------------------|
| 호스팅 | 카페24 SSD 가상서버 | 이지업 서버호스팅 (클라우드 가상서버, root) |
| OS | CentOS 7.9 | Rocky Linux 9 |
| PHP | 5.4.16 (mod_php) | **8.3 (php-fpm)** |
| CodeIgniter | 3.1.11 | 3.1.13 |
| DB | MariaDB 5.5.68 | MariaDB 10.11 |
| MongoDB | 4.4.21 | 설치하지 않음 (채팅 제거) |
| Node.js 채팅 서버 | 운영 중 (제거 예정) | 설치하지 않음 |

- 전환 계획과 체크리스트: `.claude/plans/pasted-content-id-04d5-centos-enchanted-tome.md`
- 전환 전까지 도메인은 옛 서버를 가리키며, 옛 서버는 전환 후 1~2주 유지 후 해지
- 보안 프로그램이 PHP 8.3에서만 정상 작동하므로 코드는 8.3 기준으로 작성한다

**포트 구성**
- Apache: 80/443 (운영), 8080 (추가 리슨)
- MySQL/MariaDB: 3306
- MongoDB: 27017 (옛 서버 한정, 채팅 제거 후 사용처 없음)
- Node.js 채팅 서버: 3030 (운영), 3031 (개발) — 운영 반영 후 종료 예정, 신규 서버에는 포트 불필요

## 주요 명령어

### PHP 애플리케이션

Apache(옛 서버) 또는 php-fpm(신규 서버)에서 실행되며 별도 빌드 과정 없음. 파일 수정 즉시 반영.

### 채팅 서버 (Node.js) — 제거 예정

> 채팅 기능은 2026-11-23 제거가 결정되었다. 운영 반영 후 PM2 프로세스를 끈다. 그 전까지 `chatting/` 폴더는 지우지 않는다 (푸시용 Firebase 설정과 공통 JS가 들어 있음).

```bash
cd /website/dev_nowapk/chatting/chat

# 개발 서버 재시작
pm2 restart chat_server_dev

# 운영 서버 재시작
pm2 restart chat_server_prod

# 상태 확인
pm2 list
```

**로깅 및 상세 명령어**: `.claude/rules/loging.md` 참조

### 환경 설정

- 채팅 서버 환경 변수는 `chatting/chat/.env` (템플릿: `chatting/chat/.env.example`)
- **Firebase 서비스 계정 키**: 웹 루트 밖 `/etc/nowjob/`에 둔다. 경로는 환경변수 `FIREBASE_SERVICE_ACCOUNT_PATH`(환경별 `_DEV`/`_PROD` 우선)로만 지정한다. 컨트롤러나 헬퍼에 키 경로를 직접 쓰지 않는다. 경로 결정은 `application/common/helpers/common_helper.php`의 `get_firebase_service_account_path()` 한 곳에서만 한다.

## 아키텍처

### 뷰 레이어 (View Layer)

**모바일 뷰** (`application/shop/views/mobile/`)
- 안드로이드 (Java), iOS (Swift) 앱과 연동
- WebView를 통한 하이브리드 앱 구현
- 모바일 최적화된 반응형 디자인

**웹 뷰** (`application/shop/views/web/`)
- PC 브라우저용 완전한 웹 UI
- 독립적인 레이아웃 및 스타일

→ 상세 내용: `.claude/rules/architecture.md` 참조

## PHP 코딩 표준

- **기준 버전: PHP 8.3** (보안 프로그램이 8.3에서만 정상 작동)
- PHP 5.4 호환은 더 이상 필요하지 않다. 8.3에서 쓸 수 있는 문법을 사용한다.
- 검증: 로컬 `php -l` (PHP 8.3) 통과 + 8.3 기준 동작 확인
- 함수·변수명은 영어, 설명 주석은 한국어

→ 상세 내용: `.claude/rules/php_coding_standards.md` 참조

## Git 커밋 규칙

- **커밋은 항상 사용자에게 물어보고 진행**
- 수정 작업 완료 후 변경사항을 정리해서 보여주고 "커밋하시겠습니까?"라고 묻기
- 사용자 승인 없이 자동으로 커밋하지 않기

## 수정 후 워크플로우

코드 수정 후 반드시 다음 단계를 거치세요:

1. **문법 체크** - 수정한 코드에 문법 오류가 없는지 확인 (`php -l`, PHP 8.3)
2. **린트 통과** - 프로젝트의 코드 스타일 규칙 준수 확인
3. **테스트 실행** - 수정 전후 동작 차이 확인 (가능한 경우)
4. **리뷰 요청** - 사용자에게 변경사항 설명 및 승인 요청

```
코드 수정 → 문법/린트 체크 → 테스트 → 리뷰 요청 → 커밋
```

**SFTP 자동 반영 주의**: `.vscode/sftp.json`의 `uploadOnSave`/`autoDelete` 설정으로 로컬 저장·삭제가 개발 서버에 즉시 반영된다. 파일 삭제·이름 변경·대량 교체 전에는 사용자에게 먼저 알린다.

## JavaScript 상태관리 (Data 속성 패턴)

→ 상세 내용: `.claude/rules/javascript_state_management.md` 참조

## 서버사이드 vs 클라이언트사이드 렌더링 선택 기준

→ 상세 내용: `.claude/rules/rendering_strategy.md` 참조
