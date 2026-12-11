<?php
/**
 * location_data 행정동 행 → 법정동 정리 SQL 생성기 (로컬 1회 실행)
 *
 * 인천 신설 구(제물포·영종·검단·서해)와 남동구·계양구, 전남광주통합특별시 동구·서구에
 * 행정동 이름으로 들어간 행을 지우고, 행안부 법정동 중 빠진 것을 추가하는 SQL을 만든다.
 * 좌표는 NULL로 넣고 서버의 fill_coords.php가 카카오로 채운다.
 *
 * 사용법 (저장소 루트에서):
 *   php tools/location_bcode/generate_hjd_cleanup_sql.php
 *
 * 입력 (커밋하지 않음): tools/location_bcode/input/location_data.sql, 법정동코드 전체자료.txt
 * 출력 (커밋):          docs/sql/20261212_location_data_hjd_to_bjd.sql
 *
 * 설계: docs/superpowers/specs/2026-12-12-location-data-hjd-to-bjd-design.md
 */
declare(strict_types=1);
// CLI 전용: SFTP로 서버에 올라가도 웹 요청으로는 실행되지 않게 막는다
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/lib.php';

/** 정리 대상 구 (시도 + 구군) */
const LB_CLEANUP_TARGETS = [
    '인천광역시 제물포구',
    '인천광역시 영종구',
    '인천광역시 검단구',
    '인천광역시 서해구',
    '인천광역시 남동구',
    '인천광역시 계양구',
    '전남광주통합특별시 동구',
    '전남광주통합특별시 서구',
];

$root = dirname(__DIR__, 2);
$dump_path = __DIR__ . '/input/location_data.sql';
$code_path = __DIR__ . '/input/법정동코드 전체자료.txt';
$sql_out = $root . '/docs/sql/20261212_location_data_hjd_to_bjd.sql';

foreach ([$dump_path, $code_path] as $p) {
    if (!is_file($p)) {
        fwrite(STDERR, "입력 파일 없음: $p\n");
        exit(1);
    }
}

// 법정동코드 파일: UTF-8 BOM이면 그대로, 아니면 EUC-KR(CP949)로 보고 변환 (로컬 PHP에는 iconv만 있음)
$raw = file_get_contents($code_path);
if (str_starts_with($raw, "\xEF\xBB\xBF")) {
    $code_text = substr($raw, 3);
} else {
    $code_text = iconv('CP949', 'UTF-8//IGNORE', $raw);
    if ($code_text === false) {
        fwrite(STDERR, "법정동코드 파일 인코딩 변환 실패\n");
        exit(1);
    }
}

$rows = lb_parse_dump(file_get_contents($dump_path));
$codes = lb_load_codes($code_text);
$cl = lb_hjd_cleanup($rows, $codes, LB_CLEANUP_TARGETS);

// 구별 기대 행 수: (기존 step 3 행 - 삭제) + 추가 = 행안부 법정동 수와 같아야 한다
$per_gu = []; // 구 이름 => ['before','delete','insert']
foreach (LB_CLEANUP_TARGETS as $g) $per_gu[$g] = ['before' => 0, 'delete' => 0, 'insert' => 0];
foreach ($rows as $r) {
    $g = $r['sido'] . ' ' . $r['gugun'];
    if ($r['step'] === 3 && isset($per_gu[$g])) $per_gu[$g]['before']++;
}
foreach ($cl['delete'] as $r) $per_gu[$r['sido'] . ' ' . $r['gugun']]['delete']++;
foreach ($cl['insert'] as $i) $per_gu[$i['sido'] . ' ' . $i['gugun']]['insert']++;

$header = "-- location_data 행정동 이름 행 → 법정동 정리 (인천 신설 구·남동구·계양구, 전남광주 동구·서구)\n"
    . "-- 생성: " . date('Y-m-d H:i') . " / tools/location_bcode/generate_hjd_cleanup_sql.php\n"
    . "-- 선행 조건: docs/sql/20261211_location_data_bcode_load.sql, 20261211_location_data_fix_unmatched_rows.sql 적용\n"
    . "-- 적용 순서: 개발 DB → 확인 쿼리 → 서버에서 fill_coords.php 실행 → 좌표 SQL 적용 → 운영 DB에 같은 순서\n"
    . "-- 두 번 실행해도 결과 같음.\n"
    . "-- 개발 적용일: (적용 후 기록)\n"
    . "--\n"
    . "-- 확인 쿼리:\n"
    . "-- SELECT COUNT(*) FROM location_data WHERE step = 3 AND bcode = '';   -- 0\n"
    . "-- SELECT CONCAT(sido_name, ' ', gugun_name) AS gu, COUNT(*) AS cnt, SUM(b_latitude IS NULL) AS null_coord\n"
    . "-- FROM location_data WHERE step = 3 AND CONCAT(sido_name, ' ', gugun_name) IN (\n"
    . "--   '" . implode("', '", LB_CLEANUP_TARGETS) . "')\n"
    . "-- GROUP BY gu;\n"
    . "--\n"
    . "-- 구별 기대 행 수 (기존 - 삭제 + 추가 = 기대):\n";
foreach ($per_gu as $g => $c) {
    $after = $c['before'] - $c['delete'] + $c['insert'];
    $header .= sprintf("--   %-18s %3d - %2d + %2d = %3d\n", $g, $c['before'], $c['delete'], $c['insert'], $after);
}
$header .= "--\n-- 요약: delete=" . count($cl['delete']) . " insert=" . count($cl['insert']) . "\n\n";

file_put_contents($sql_out, $header . lb_render_cleanup_sql($cl['delete'], $cl['insert']));

echo "delete=" . count($cl['delete']) . " insert=" . count($cl['insert']) . "\n";
foreach ($per_gu as $g => $c) {
    echo sprintf("  %-18s before=%d delete=%d insert=%d after=%d\n", $g, $c['before'], $c['delete'], $c['insert'], $c['before'] - $c['delete'] + $c['insert']);
}
echo "SQL: $sql_out\n";
