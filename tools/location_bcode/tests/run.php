<?php
/**
 * lib.php 단위 테스트 — 의존성 없이 PHP assert로 검증한다.
 * 실행: php -d zend.assertions=1 tools/location_bcode/tests/run.php
 * (zend.assertions는 컴파일 시점 설정이라 ini_set만으로는 켜지지 않는다)
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; } // CLI 전용
ini_set('assert.exception', '1');
require __DIR__ . '/../lib.php';

$codes = lb_load_codes(
    "법정동코드\t법정동명\t폐지여부\n"
    . "1100000000\t서울특별시\t존재\n"
    . "1168000000\t서울특별시 강남구\t존재\n"
    . "1168010100\t서울특별시 강남구 역삼동\t존재\n"
    . "1168010101\t서울특별시 강남구 역삼동 가리\t존재\n"
    . "3611000000\t세종특별자치시\t존재\n"
    . "3611011200\t세종특별자치시 고운동\t존재\n"
    . "4159510200\t경기도 화성시 병점구 병점동\t존재\n"
    . "4146126200\t경기도 용인시 처인구 양지읍\t존재\n"
    . "4146136000\t경기도 용인시 처인구 양지면\t폐지\n"
    . "4117110100\t경기도 안양시 만안구 안양동\t존재\n"
    . "2829000000\t인천광역시 검단구\t존재\n"
    . "9900000100\t중복시 중복동\t존재\n"
    . "9900000200\t중복시 중복동\t존재\n"
);
$row = fn(int $no, int $step, string $s, string $g, string $d, $lat = null, $lng = null) =>
    ['no' => $no, 'step' => $step, 'sido' => $s, 'gugun' => $g, 'dong' => $d, 'search' => '', 'lat' => $lat, 'lng' => $lng];

// name_trims_blank_dong: 덤프의 ' ' 동 이름은 빈 값, NULL 좌표는 null
$parsed = lb_parse_dump(
    "INSERT INTO `location_data` (`no`, `step`) VALUES\n"
    . "(12036, 2, '인천광역시', '제물포구', ' ', '인천광역시 제물포구', 126.643281922795, 37.4738609917961),\n"
    . "(12093, 2, '전남광주통합특별시', '서구', '', '전남광주통합특별시 서구', NULL, NULL);"
);
assert(count($parsed) === 2, 'parse count');
assert($parsed[0]['dong'] === '' && $parsed[0]['no'] === 12036 && $parsed[0]['step'] === 2, 'parse row0');
assert($parsed[0]['lat'] === 126.643281922795, 'parse lat');
assert($parsed[1]['lat'] === null && $parsed[1]['lng'] === null, 'parse null coords');
assert(lb_build_name($parsed[0]) === '인천광역시 제물포구', 'name trims blank dong');

// 세종: 세종시 구군명 제거
assert(lb_build_name($row(2249, 2, '세종특별자치시', '세종시', '')) === '세종특별자치시', 'sejong name');
assert(lb_build_name($row(1, 3, '세종특별자치시', '세종시', '고운동')) === '세종특별자치시 고운동', 'sejong dong name');

// sejong_step1_code
assert(lb_match_code($row(2248, 1, '세종특별자치시', '', ''), $codes) === ['code' => '3611000000', 'rule' => 'exact'], 'sejong step1');
assert(lb_match_code($row(2249, 2, '세종특별자치시', '세종시', ''), $codes)['code'] === '3611000000', 'sejong step2');
assert(lb_match_code($row(1, 1, '서울특별시', '', ''), $codes)['code'] === '1100000000', 'seoul step1');
assert(lb_match_code($row(2, 2, '서울특별시', '강남구', ''), $codes)['code'] === '1168000000', 'gangnam step2');
// 리(끝 2자리 01)는 후보에서 제외되어 역삼동 하나만 남는다
assert(lb_match_code($row(3, 3, '서울특별시', '강남구', '역삼동'), $codes) === ['code' => '1168010100', 'rule' => 'exact'], 'yeoksam exact');
assert(lb_match_code($row(3185, 3, '경기도', '화성시', '병점동'), $codes) === ['code' => '4159510200', 'rule' => 'new_gu'], 'new gu');
assert(lb_match_code($row(2977, 3, '경기도', '용인시 처인구', '양지면'), $codes) === ['code' => '4146126200', 'rule' => 'eup'], 'eup');
assert(lb_match_code($row(2474, 3, '경기도', '안양시 동안구', '안양동'), $codes) === ['code' => '', 'rule' => 'none'], 'anyang none');
assert(lb_match_code($row(12078, 3, '인천광역시', '검단구', '검단동'), $codes) === ['code' => '', 'rule' => 'none'], 'hjd none');
// ambiguous_returns_empty
assert(lb_match_code($row(9, 3, '중복시', '', '중복동'), $codes) === ['code' => '', 'rule' => 'ambiguous'], 'ambiguous');
assert(lb_is_hjd_row(12036) && lb_is_hjd_row(12124) && !lb_is_hjd_row(12035) && !lb_is_hjd_row(12125), 'hjd range');

// coords(덤프 실제값, lat·lng 뒤바뀜): 12077 검단구 중심, 12078 검단동 약 2 km, 12081 당하동 약 17.7 km, 12080 원당동 약 17.8 km
// 9001: swap 대상이 아닌 정상 행(큰 군의 먼 면)은 거리와 무관하게 건드리지 않는다
$fix = lb_fix_coords([
    $row(12077, 2, '인천광역시', '검단구', '', 126.681571626731, 37.5915361392),
    $row(12078, 3, '인천광역시', '검단구', '검단동', 126.661795127194, 37.6050860335112),
    $row(12081, 3, '인천광역시', '검단구', '당하동', 126.749896226728, 37.741947848212),
    $row(12080, 3, '인천광역시', '검단구', '원당동', 126.856884767942, 37.671684571721),
    $row(12094, 2, '전남광주통합특별시', '동구', '', null, null),
    $row(12095, 3, '전남광주통합특별시', '동구', '충장동', null, null),
    $row(9000, 2, '강원특별자치도', '홍천군', '', 37.6918, 127.8886),
    $row(9001, 3, '강원특별자치도', '홍천군', '내면', 37.8396, 128.4035),
]);
assert($fix['swap'] === [12077, 12078, 12081, 12080], 'swap list');
assert($fix['nullify'] === [12081, 12080], 'nullify list');
// 교정 후 값(no => [lat, lng])도 함께 돌려준다 — SQL에 숫자를 직접 넣기 위함
assert($fix['swap_values'][12077] === ['37.5915361392', '126.681571626731'], 'swap values keep dump digits');

// 맞바꾸기는 "SET a=b, b=a" 한 문장을 쓰면 안 된다 (MariaDB는 SET을 왼쪽부터 차례로 계산해 둘 다 같은 값이 됨).
// 행마다 덤프 값을 숫자로 직접 넣고, 아직 안 고친 행(lat>90) 또는 깨진 행(lat=lng)에만 적용한다.
$sql = lb_render_sql([1234 => '1168010100'], [12077 => ['37.5915361392', '126.681571626731']], [12039, 12040]);
assert(str_contains($sql, "UPDATE location_data SET bcode = '1168010100' WHERE no = 1234 AND bcode = '';"), 'sql code');
assert(str_contains($sql, "UPDATE location_data SET b_latitude = 37.5915361392, b_longitude = 126.681571626731 WHERE no = 12077 AND (b_latitude > 90 OR b_latitude = b_longitude);"), 'sql swap per row');
assert(!str_contains($sql, "b_latitude = b_longitude, b_longitude = b_latitude"), 'no self-referencing swap');
assert(str_contains($sql, "WHERE no IN (12039, 12040);"), 'sql nullify');
$sql_no_fix = lb_render_sql([1234 => '1168010100'], [], []);
assert(!str_contains($sql_no_fix, 'b_latitude') , 'sql without coord fix');

$report = lb_render_report(
    [$row(12078, 3, '인천광역시', '검단구', '검단동'), $row(3, 3, '서울특별시', '강남구', '역삼동')],
    [12078 => ['code' => '', 'rule' => 'none'], 3 => ['code' => '1168010100', 'rule' => 'exact']],
    [12078],
    []
);
assert(str_contains($report, '행정동') && str_contains($report, '검단동') && !str_contains($report, '역삼동'), 'report');

// ---- 행정동 행 → 법정동 정리 (2026-12-12) ----
$cl_codes = lb_load_codes(
    "법정동코드\t법정동명\t폐지여부\n"
    . "2815500000\t인천광역시 영종구\t존재\n"
    . "2815510100\t인천광역시 영종구 중산동\t존재\n"
    . "2815510300\t인천광역시 영종구 운서동\t존재\n"
    . "2815510301\t인천광역시 영종구 운서동 운서리\t존재\n"
    . "2815510900\t인천광역시 영종구 폐지동\t폐지\n"
    . "1168010100\t서울특별시 강남구 역삼동\t존재\n"
);
// 덤프 행처럼 search_b_dong도 채운다 (DELETE 조건에 쓰임)
$srow = fn(int $no, int $step, string $s, string $g, string $d) =>
    ['search' => trim("$s $g $d")] + $row($no, $step, $s, $g, $d);
$cl_rows = [
    $srow(12058, 2, '인천광역시', '영종구', ''),            // 구 행: 건드리지 않음
    $srow(12059, 3, '인천광역시', '영종구', '영종동'),      // 행정동 → 삭제
    $srow(12062, 3, '인천광역시', '영종구', '운서1동'),     // 행정동 → 삭제
    $srow(12100, 3, '인천광역시', '영종구', '운서동'),      // 법정동 이미 있음 → 유지, 추가 안 함
    $srow(3, 3, '서울특별시', '강남구', '역삼동'),          // 대상 구 아님 → 무시
];
$cl = lb_hjd_cleanup($cl_rows, $cl_codes, ['인천광역시 영종구']);
assert(array_column($cl['delete'], 'no') === [12059, 12062], 'cleanup delete hjd rows only');
assert(count($cl['insert']) === 1, 'cleanup insert only missing bjd (no 리, no 폐지, no existing)');
assert($cl['insert'][0] === ['sido' => '인천광역시', 'gugun' => '영종구', 'dong' => '중산동',
    'search' => '인천광역시 영종구 중산동', 'code' => '2815510100'], 'cleanup insert row');

$cl_sql = lb_render_cleanup_sql($cl['delete'], $cl['insert']);
assert(str_contains($cl_sql, "DELETE FROM location_data WHERE no = 12059 AND search_b_dong = '인천광역시 영종구 영종동';"), 'cleanup sql delete');
assert(str_contains($cl_sql, "SELECT 3, '인천광역시', '영종구', '중산동', '인천광역시 영종구 중산동', NULL, NULL, '2815510100'"), 'cleanup sql insert values');
assert(str_contains($cl_sql, "WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '2815510100')"), 'cleanup sql insert guard');

// 카카오 주소검색 응답에서 bcode가 같은 문서의 좌표만 고른다 (x=경도, y=위도)
$kakao = ['documents' => [
    ['address' => ['b_code' => '9999999999'], 'x' => '1', 'y' => '2'],
    ['address' => ['b_code' => '2815510100'], 'x' => '126.5312', 'y' => '37.4942'],
]];
assert(lb_pick_kakao_coord($kakao, '2815510100') === ['lat' => '37.4942', 'lng' => '126.5312'], 'kakao pick by bcode');
assert(lb_pick_kakao_coord($kakao, '1111111111') === null, 'kakao no match');
assert(lb_pick_kakao_coord(['documents' => []], '2815510100') === null, 'kakao empty');
assert(lb_pick_kakao_coord(['documents' => [['address' => null, 'x' => '1', 'y' => '2']]], '2815510100') === null, 'kakao null address');

// ---- ad_bcode 백필: 주소 검색 응답에서 첫 번째 문서의 법정동코드를 고른다 ----
$kakao_addr = ['documents' => [
    ['address' => ['b_code' => '1168010100', 'address_name' => '서울특별시 강남구 역삼동 123']],
    ['address' => ['b_code' => '9999999999', 'address_name' => '다른 주소']],
]];
assert(lb_pick_kakao_bcode($kakao_addr) === '1168010100', 'bcode pick first doc');
assert(lb_pick_kakao_bcode(['documents' => []]) === null, 'bcode empty docs');
assert(lb_pick_kakao_bcode(['documents' => [['address' => null]]]) === null, 'bcode null address');
assert(lb_pick_kakao_bcode(['documents' => [['address' => ['b_code' => '123']]]]) === null, 'bcode wrong length');

echo "OK\n";
