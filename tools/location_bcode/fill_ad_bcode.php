<?php
/**
 * st_address.ad_bcode 백필 2단계: 카카오 주소검색으로 나머지 행 채우기 (서버 CLI)
 *
 * 1단계(location_data JOIN SQL)를 먼저 적용한 뒤 실행한다.
 * ad_jibun으로 카카오 주소검색을 불러 첫 번째 결과의 b_code를 저장한다.
 * DB에는 직접 쓰지 않고 UPDATE SQL을 표준 출력으로 낸다.
 * 카카오 한도 초과(HTTP 400)면 즉시 멈춘다(종료 코드 2).
 *
 * 사용법 (서버 저장소 루트에서):
 *   php tools/location_bcode/fill_ad_bcode.php [development|production] [카카오REST키] > docs/sql/20261212_backfill_ad_bcode_kakao.sql
 *   못 채운 행은 표준 오류(stderr)로 보고한다.
 *
 * 설계: docs/superpowers/specs/2026-12-10-address-input-normalization-design.md 8절
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/lib.php';

$env = $argv[1] ?? 'development';
if (!in_array($env, ['development', 'production'], true)) {
    fwrite(STDERR, "환경은 development 또는 production\n");
    exit(1);
}

define('ENVIRONMENT', $env);
define('BASEPATH', dirname(__DIR__, 2) . '/system/');
$db_config = dirname(__DIR__, 2) . '/application/common/config/' . $env . '/database.php';
if (!is_file($db_config)) {
    fwrite(STDERR, "DB 설정 없음: $db_config\n");
    exit(1);
}
require $db_config;
$cfg = $db['default'];

$mysqli = @new mysqli($cfg['hostname'], $cfg['username'], $cfg['password'], $cfg['database']);
if ($mysqli->connect_errno) {
    fwrite(STDERR, "DB 접속 실패: " . $mysqli->connect_error . "\n");
    exit(1);
}
$mysqli->set_charset($cfg['char_set']);

// 카카오 REST 키: 2번째 인자 우선, 없으면 st_setting
$api_key = trim((string)($argv[2] ?? ''));
if ($api_key === '') {
    $res = $mysqli->query("SELECT st_value FROM st_setting WHERE st_group = '카카오' AND st_key = 'REST_API_KEY' LIMIT 1");
    $api_key = ($res && ($r = $res->fetch_assoc())) ? trim((string)$r['st_value']) : '';
}
if ($api_key === '') {
    fwrite(STDERR, "카카오 REST_API_KEY 없음\n");
    exit(1);
}

// 대상: 1단계(location_data JOIN)를 거친 뒤에도 ad_bcode가 비어 있는 행
$res = $mysqli->query(
    "SELECT ad_idx, ad_type, ad_jibun FROM st_address
     WHERE ad_bcode = '' AND ad_jibun != ''
     ORDER BY ad_idx"
);
$targets = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
$mysqli->close();

/** 카카오 주소검색 1회 호출. 한도 초과·키 오류면 즉시 종료. */
function lb_kakao_addr_search(string $api_key, string $query): ?array
{
    $ch = curl_init('https://dapi.kakao.com/v2/local/search/address.json?' . http_build_query(['query' => $query, 'size' => 1]));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Authorization: KakaoAK ' . $api_key],
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($body === false || $status !== 200) {
        if (in_array($status, [400, 401, 403, 429], true)) {
            fwrite(STDERR, "카카오 호출 실패 (HTTP $status): " . substr((string)$body, 0, 200) . "\n");
            fwrite(STDERR, "한도 초과면 자정(KST) 이후 재실행하거나 다른 앱 REST 키를 2번째 인자로 넘기세요.\n");
            exit(2);
        }
        return null;
    }
    $json = json_decode((string)$body, true);
    return is_array($json) ? $json : null;
}

echo "-- st_address.ad_bcode 백필 2단계: 카카오 주소검색\n";
echo "-- 생성: " . date('Y-m-d H:i') . " / tools/location_bcode/fill_ad_bcode.php ($env, 대상 " . count($targets) . "행)\n";
echo "-- 선행 조건: 20261212_backfill_ad_bcode.sql(1단계) 먼저 적용\n";
echo "-- 재실행 안전: ad_bcode가 아직 비어 있는 행만 바꿈\n";
echo "-- 확인 쿼리: SELECT ad_type, SUM(ad_bcode = '') AS still_empty FROM st_address GROUP BY ad_type;\n\n";

$filled = 0;
$skipped = [];
foreach ($targets as $t) {
    $resp = lb_kakao_addr_search($api_key, (string)$t['ad_jibun']);
    usleep(100000); // 카카오 호출 간격 100ms
    $bcode = $resp !== null ? lb_pick_kakao_bcode($resp) : null;
    if ($bcode === null) {
        $skipped[] = $t;
        continue;
    }
    $filled++;
    // ad_jibun 값도 확인 조건에 넣어 엉뚱한 행을 바꾸지 않는다
    $safe_jibun = str_replace("'", "''", (string)$t['ad_jibun']);
    echo "UPDATE st_address SET ad_bcode = '$bcode'"
        . " WHERE ad_idx = " . (int)$t['ad_idx']
        . " AND ad_bcode = '' AND ad_jibun = '$safe_jibun';\n";
}

echo "\n-- 채움: $filled / 건너뜀: " . count($skipped) . "\n";
fwrite(STDERR, "채움 $filled, 건너뜀 " . count($skipped) . "\n");
foreach ($skipped as $t) {
    fwrite(STDERR, "  건너뜀 ad_idx={$t['ad_idx']} [{$t['ad_type']}] {$t['ad_jibun']}\n");
}
