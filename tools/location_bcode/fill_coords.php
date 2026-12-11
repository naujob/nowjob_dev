<?php
/**
 * location_data 좌표 비어 있는 법정동 행 → 카카오 주소검색으로 좌표 UPDATE SQL 출력 (서버 CLI 1회 실행)
 *
 * DB에는 쓰지 않는다. 읽기(대상 행, 카카오 키)만 하고 UPDATE 문을 표준 출력으로 낸다.
 * 법정동코드(b_code)가 같은 문서의 좌표만 채택하므로 다른 동 좌표가 섞이지 않는다.
 * 카카오가 아직 새 구 이름을 모르면 "{시도} {동}"으로 한 번 더 찾는다 (역시 b_code 일치만 채택).
 *
 * 사용법 (서버 저장소 루트에서, 환경은 생략 시 development):
 *   php tools/location_bcode/fill_coords.php [development|production] [카카오REST키] > docs/sql/20261212_location_data_coords.sql
 *   못 채운 행은 표준 오류(stderr)로 보고한다.
 *   카카오 일일 한도 초과(HTTP 400 "API limit has been exceeded")면 바로 멈춘다(종료 코드 2).
 *   → 자정(KST) 이후 재실행하거나, 다른 앱의 REST 키를 2번째 인자로 넘긴다.
 *
 * 설계: docs/superpowers/specs/2026-12-12-location-data-hjd-to-bjd-design.md
 */
declare(strict_types=1);
// CLI 전용: SFTP로 서버에 올라가도 웹 요청으로는 실행되지 않게 막는다
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/lib.php';

$env = $argv[1] ?? 'development';
if (!in_array($env, ['development', 'production'], true)) {
    fwrite(STDERR, "환경은 development 또는 production\n");
    exit(1);
}

// CodeIgniter 설정 파일을 그대로 읽기 위한 상수 (BASEPATH 가드, ENVIRONMENT 분기)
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

// 카카오 REST 키: 2번째 인자가 있으면 그것(한도 초과 시 다른 앱 키), 없으면 관리자 설정 st_setting (kakaoRestApi()와 같은 출처)
$api_key = trim((string)($argv[2] ?? ''));
if ($api_key === '') {
    $res = $mysqli->query("SELECT st_value FROM st_setting WHERE st_group = '카카오' AND st_key = 'REST_API_KEY' LIMIT 1");
    $api_key = ($res && ($r = $res->fetch_assoc())) ? trim((string)$r['st_value']) : '';
}
if ($api_key === '') {
    fwrite(STDERR, "st_setting에 카카오 REST_API_KEY 없음\n");
    exit(1);
}

// 대상: 좌표가 비어 있고 법정동코드가 있는 동 행
$res = $mysqli->query("SELECT no, sido_name, b_dong_name, search_b_dong, bcode FROM location_data
    WHERE step = 3 AND b_latitude IS NULL AND bcode <> '' ORDER BY no");
$targets = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
$mysqli->close();

/** 카카오 주소검색 1회 호출 → 응답 배열 (실패 시 null) */
function lb_kakao_address(string $api_key, string $query): ?array
{
    $ch = curl_init('https://dapi.kakao.com/v2/local/search/address.json?' . http_build_query(['query' => $query, 'size' => 10]));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Authorization: KakaoAK ' . $api_key],
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($body === false || $status !== 200) {
        // 한도 초과·키 오류는 다음 행도 전부 실패하므로 즉시 멈춘다 (헛호출 방지)
        if (in_array($status, [400, 401, 403, 429], true)) {
            fwrite(STDERR, "카카오 호출 실패 (HTTP $status): " . substr((string)$body, 0, 200) . "\n");
            fwrite(STDERR, "한도 초과면 자정(KST) 이후 다시 실행하거나 다른 앱의 REST 키를 2번째 인자로 넘기세요.\n");
            exit(2);
        }
        return null;
    }
    $json = json_decode((string)$body, true);
    return is_array($json) ? $json : null;
}

echo "-- location_data 좌표 채우기 (카카오 주소검색, 법정동코드 일치 문서만)\n";
echo "-- 생성: " . date('Y-m-d H:i') . " / tools/location_bcode/fill_coords.php ($env, 대상 " . count($targets) . "행)\n";
echo "-- 적용 순서: 20261212_location_data_hjd_to_bjd.sql 다음. 좌표가 아직 NULL인 행만 바꾸므로 재실행 안전.\n";
echo "-- 확인 쿼리: SELECT no, search_b_dong, bcode FROM location_data WHERE step = 3 AND b_latitude IS NULL;\n\n";

$filled = 0;
$skipped = [];
foreach ($targets as $t) {
    $queries = [$t['search_b_dong'], $t['sido_name'] . ' ' . $t['b_dong_name']];
    $coord = null;
    foreach (array_unique($queries) as $q) {
        $resp = lb_kakao_address($api_key, $q);
        usleep(100000); // 카카오 호출 간격 100ms
        if ($resp === null) continue;
        $coord = lb_pick_kakao_coord($resp, (string)$t['bcode']);
        if ($coord !== null) break;
    }
    if ($coord === null) {
        $skipped[] = $t;
        continue;
    }
    $filled++;
    echo "UPDATE location_data SET b_latitude = {$coord['lat']}, b_longitude = {$coord['lng']}"
        . " WHERE no = " . (int)$t['no'] . " AND b_latitude IS NULL;\n";
}

echo "\n-- 채움: $filled / 건너뜀: " . count($skipped) . "\n";
fwrite(STDERR, "채움 $filled, 건너뜀 " . count($skipped) . "\n");
foreach ($skipped as $t) {
    fwrite(STDERR, "  건너뜀 no={$t['no']} {$t['search_b_dong']} ({$t['bcode']})\n");
}
