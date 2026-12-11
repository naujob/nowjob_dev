<?php
/**
 * location_data 법정동코드 적재 SQL 생성기 (로컬 1회 실행)
 *
 * 사용법 (저장소 루트에서):
 *   php tools/location_bcode/generate_bcode_sql.php
 *
 * 입력 (커밋하지 않음, .gitignore):
 *   tools/location_bcode/input/location_data.sql           phpMyAdmin 덤프
 *   tools/location_bcode/input/법정동코드 전체자료.txt       행정안전부 법정동코드 (EUC-KR 탭 구분)
 * 출력 (커밋):
 *   docs/sql/20261211_location_data_bcode_load.sql
 *   tools/location_bcode/report.md
 *
 * 설계: docs/superpowers/specs/2026-12-11-location-data-bcode-load-design.md 5-1
 */
declare(strict_types=1);
// CLI 전용: SFTP로 서버에 올라가도 웹 요청으로는 실행되지 않게 막는다
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/lib.php';

$root = dirname(__DIR__, 2);
$dump_path = __DIR__ . '/input/location_data.sql';
$code_path = __DIR__ . '/input/법정동코드 전체자료.txt';
$sql_out = $root . '/docs/sql/20261211_location_data_bcode_load.sql';
$report_out = __DIR__ . '/report.md';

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

$matches = [];     // no => ['code','rule']
$code_by_no = [];  // no => code (매칭된 행만)
$counts = ['exact' => 0, 'new_gu' => 0, 'eup' => 0, 'none' => 0, 'ambiguous' => 0];
foreach ($rows as $r) {
    $m = lb_match_code($r, $codes);
    $matches[$r['no']] = $m;
    $counts[$m['rule']]++;
    if ($m['code'] !== '') $code_by_no[$r['no']] = $m['code'];
}
$fix = lb_fix_coords($rows);

$header = "-- location_data 법정동코드 적재 + 좌표 교정\n"
    . "-- 생성: " . date('Y-m-d H:i') . " / tools/location_bcode/generate_bcode_sql.php\n"
    . "-- 선행 조건: docs/sql/20261210_add_ad_bcode_to_st_address.sql (location_data.bcode 컬럼) 적용\n"
    . "-- 적용 순서: 개발 DB → 아래 확인 쿼리 → 운영 DB. 두 번 실행해도 결과 같음.\n"
    . "-- 개발 적용일: (적용 후 기록)\n"
    . "--\n"
    . "-- 확인 쿼리:\n"
    . "-- SELECT step, COUNT(*) AS total, SUM(bcode = '') AS empty_cnt,\n"
    . "--        SUM(bcode <> '' AND LENGTH(bcode) <> 10) AS bad_len, SUM(b_latitude IS NULL) AS null_coord\n"
    . "-- FROM location_data GROUP BY step;\n"
    . "-- SELECT COUNT(*) FROM location_data WHERE b_latitude > 90;   -- 0\n"
    . "-- SELECT COUNT(*) FROM location_data WHERE b_longitude IS NOT NULL AND b_longitude < 100;   -- 0 (경도에 위도가 들어간 행 없음)\n"
    . "-- SELECT no, search_b_dong, bcode, b_latitude, b_longitude FROM location_data\n"
    . "-- WHERE no IN (12077, 12078, 12081, 1659, 4723, 2248, 3185)\n"
    . "--    OR search_b_dong IN ('서울특별시 강남구', '세종특별자치시 세종시 고운동');\n"
    . "--\n"
    . "-- 요약: rows=" . count($rows)
    . " exact={$counts['exact']} new_gu={$counts['new_gu']} eup={$counts['eup']}"
    . " none={$counts['none']} ambiguous={$counts['ambiguous']}"
    . " swap=" . count($fix['swap']) . " nullify=" . count($fix['nullify']) . "\n\n";

file_put_contents($sql_out, $header . lb_render_sql($code_by_no, $fix['swap_values'], $fix['nullify']));
file_put_contents($report_out, lb_render_report($rows, $matches, $fix['swap'], $fix['nullify']));

echo "rows=" . count($rows)
    . " exact={$counts['exact']} new_gu={$counts['new_gu']} eup={$counts['eup']}"
    . " none={$counts['none']} ambiguous={$counts['ambiguous']}"
    . " swap=" . count($fix['swap']) . " nullify=" . count($fix['nullify']) . "\n";
echo "SQL: $sql_out\nreport: $report_out\n";
