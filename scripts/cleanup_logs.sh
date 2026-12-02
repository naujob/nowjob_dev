#!/usr/bin/env bash
# 날짜별 로그 폴더 정리 스크립트
#
# 대상: 운영(/website/nowapk)과 개발(/website/dev_nowapk)의
#       application/logs, application/shop/logs, application/admin/logs
#       (Logger 라이브러리와 logger_proc.php가 YYYY-MM-DD 폴더를 만드는 곳)
#
# 동작:
#   1. 폴더 이름이 YYYY-MM-DD 형식이고, 보관 기간(기본 30일)보다 오래된 폴더를 삭제
#   2. 그 밖에 내용이 비어 있는 날짜 폴더도 삭제
#   3. 이름이 날짜 형식이 아닌 폴더와 파일은 건드리지 않음
#
# 사용법:
#   scripts/cleanup_logs.sh            # 30일 초과 폴더 삭제
#   scripts/cleanup_logs.sh -n         # 삭제하지 않고 대상만 출력 (미리보기)
#   scripts/cleanup_logs.sh -d 14      # 보관 기간을 14일로
#
# 정기 실행 (서버 cron 예시, 매일 04시):
#   0 4 * * * /website/nowapk/scripts/cleanup_logs.sh >> /var/log/nowjob/cleanup_logs.log 2>&1

set -u

# 프로젝트 루트 (이 스크립트 위치 기준)
ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"

# 개발 서버 웹 루트 (운영과 같은 날짜 폴더 구조를 쓴다)
DEV_ROOT_DIR="/website/dev_nowapk"

# 정리 대상 로그 기본 폴더 (운영 + 개발). 존재하지 않는 폴더는 건너뜀
TARGET_DIRS=(
    "$ROOT_DIR/application/logs"
    "$ROOT_DIR/application/shop/logs"
    "$ROOT_DIR/application/admin/logs"
    "$DEV_ROOT_DIR/application/logs"
    "$DEV_ROOT_DIR/application/shop/logs"
    "$DEV_ROOT_DIR/application/admin/logs"
)

RETENTION_DAYS=30
DRY_RUN=0

while getopts "d:n" opt; do
    case "$opt" in
        d) RETENTION_DAYS="$OPTARG" ;;
        n) DRY_RUN=1 ;;
        *) echo "사용법: $0 [-n] [-d 보관일수]" >&2; exit 1 ;;
    esac
done
shift $((OPTIND - 1))

# 명령행에 폴더를 직접 주면 기본 대상 대신 그 폴더만 정리 (테스트용)
if [ "$#" -gt 0 ]; then
    TARGET_DIRS=("$@")
fi

# 보관 기간 경계 날짜 (YYYY-MM-DD). ISO 날짜 문자열은 사전순 비교가 날짜순과 같다.
CUTOFF="$(date -d "-${RETENTION_DAYS} days" +%F)"
echo "[$(date '+%F %T')] 로그 정리 시작 (보관 ${RETENTION_DAYS}일, 기준일 ${CUTOFF}, 미리보기=${DRY_RUN})"

removed=0
for base in "${TARGET_DIRS[@]}"; do
    [ -d "$base" ] || continue

    for dir in "$base"/*/; do
        [ -d "$dir" ] || continue
        name="$(basename "$dir")"

        # 날짜 형식 폴더만 대상 (그 밖의 이름은 건너뜀)
        if ! [[ "$name" =~ ^[0-9]{4}-[0-9]{2}-[0-9]{2}$ ]]; then
            continue
        fi

        # 보관 기간 이내이고 내용이 있으면 유지
        if [[ "$name" > "$CUTOFF" || "$name" == "$CUTOFF" ]] && [ -n "$(ls -A "$dir")" ]; then
            continue
        fi

        if [ "$DRY_RUN" -eq 1 ]; then
            echo "  [미리보기] 삭제 대상: $dir"
        else
            rm -rf -- "$dir" && echo "  삭제: $dir"
        fi
        removed=$((removed + 1))
    done
done

echo "[$(date '+%F %T')] 완료: 대상 ${removed}개"
