<?php
/**
 * location_data 법정동코드 적재 — 순수 함수 라이브러리 (DB·네트워크 없음)
 *
 * 덤프(location_data.sql)와 행정안전부 법정동코드 파일을 이름으로 대조해
 * no별 코드, 좌표 교정 대상, SQL·보고서 문자열을 만든다.
 * 설계: docs/superpowers/specs/2026-12-11-location-data-bcode-load-design.md 5-1
 */
declare(strict_types=1);

/** 행정동 이름으로 들어간 행 번호 범위 (인천 신설 구, 광주 동구·서구 재추가분) */
const LB_HJD_NO_MIN = 12036;
const LB_HJD_NO_MAX = 12124;

/** 좌표 비우기 기준 거리(km). 뒤바뀜 교정 대상 행에만 적용한다 */
const LB_FAR_KM = 15.0;

/** 일반·전각 공백을 모두 지운 trim */
function lb_trim(string $s): string
{
    return trim(preg_replace('/^[\s\x{3000}]+|[\s\x{3000}]+$/u', '', $s) ?? '');
}

/**
 * phpMyAdmin 덤프의 INSERT 값 행을 파싱한다.
 * 반환: [['no','step','sido','gugun','dong','search','lat','lng'], ...] (lat/lng는 NULL이면 null)
 */
function lb_parse_dump(string $sql): array
{
    $re = "/\\((\\d+), (\\d), '([^']*)', '([^']*)', '([^']*)', '([^']*)', (NULL|-?[\\d.]+), (NULL|-?[\\d.]+)\\)/u";
    preg_match_all($re, $sql, $m, PREG_SET_ORDER);
    $rows = [];
    foreach ($m as $g) {
        $rows[] = [
            'no' => (int)$g[1],
            'step' => (int)$g[2],
            'sido' => lb_trim($g[3]),
            'gugun' => lb_trim($g[4]),
            'dong' => lb_trim($g[5]),
            'search' => lb_trim($g[6]),
            'lat' => $g[7] === 'NULL' ? null : (float)$g[7],
            'lng' => $g[8] === 'NULL' ? null : (float)$g[8],
            // 덤프 원문 숫자 문자열 (SQL에 자릿수 손실 없이 그대로 넣기 위해 보관)
            'lat_raw' => $g[7] === 'NULL' ? null : $g[7],
            'lng_raw' => $g[8] === 'NULL' ? null : $g[8],
        ];
    }
    return $rows;
}

/**
 * 법정동코드 파일(UTF-8 문자열, 탭 구분, 머리글 1행) → ['법정동명' => ['코드', ...]]
 * 폐지여부가 '존재'인 행만 담는다.
 */
function lb_load_codes(string $text): array
{
    $codes = [];
    foreach (preg_split('/\r\n|\n|\r/', $text) as $i => $line) {
        if ($i === 0 || $line === '') continue;
        $f = explode("\t", $line);
        if (count($f) < 3) continue;
        if (lb_trim($f[2]) !== '존재') continue;
        $name = lb_trim($f[1]);
        $codes[$name][] = lb_trim($f[0]);
    }
    return $codes;
}

/** 덤프 행 → 파일과 비교할 법정동명. 세종은 '세종시' 구군명을 뺀다 */
function lb_build_name(array $row): string
{
    $gugun = $row['gugun'];
    if ($row['sido'] === '세종특별자치시' && $gugun === '세종시') {
        $gugun = '';
    }
    $parts = array_filter([$row['sido'], $gugun, $row['dong']], fn($p) => $p !== '');
    return implode(' ', $parts);
}

/** step별 코드 형식 필터: 1=뒤 8자리 0(세종 3611000000 예외), 2=뒤 5자리 0, 3=뒤 2자리 0(리 제외) */
function lb_filter_codes(array $cands, int $step): array
{
    $suffix = [1 => '00000000', 2 => '00000', 3 => '00'][$step] ?? '00';
    return array_values(array_filter($cands, function (string $c) use ($step, $suffix) {
        if ($step === 1 && $c === '3611000000') return true;
        return str_ends_with($c, $suffix);
    }));
}

/**
 * 덤프 행에 코드를 매칭한다. ['code' => string, 'rule' => exact|new_gu|eup|none|ambiguous]
 * 후보가 2개 이상이면 채우지 않는다(틀린 값 불허).
 */
function lb_match_code(array $row, array $codes): array
{
    $step = $row['step'];
    $name = lb_build_name($row);

    // 1) 완전 일치
    $cands = lb_filter_codes($codes[$name] ?? [], $step);
    if (count($cands) === 1) return ['code' => $cands[0], 'rule' => 'exact'];
    if (count($cands) > 1) return ['code' => '', 'rule' => 'ambiguous'];

    if ($step !== 3 || $row['dong'] === '') return ['code' => '', 'rule' => 'none'];

    // 2) 구가 새로 생긴 시: "{시도} {구군} {한 단어} {동}"
    $prefix = lb_build_name(['sido' => $row['sido'], 'gugun' => $row['gugun'], 'dong' => '']) . ' ';
    $suffix = ' ' . $row['dong'];
    $found = [];
    foreach ($codes as $key => $list) {
        if (!str_starts_with($key, $prefix) || !str_ends_with($key, $suffix)) continue;
        $middle = substr($key, strlen($prefix), strlen($key) - strlen($prefix) - strlen($suffix));
        if ($middle === '' || str_contains($middle, ' ')) continue;
        foreach (lb_filter_codes($list, $step) as $c) $found[] = $c;
    }
    if (count($found) === 1) return ['code' => $found[0], 'rule' => 'new_gu'];
    if (count($found) > 1) return ['code' => '', 'rule' => 'ambiguous'];

    // 3) 읍 승격: "…면" → "…읍"
    if (str_ends_with($row['dong'], '면')) {
        $eup = preg_replace('/면$/u', '읍', $row['dong']); // 로컬 PHP에 mbstring이 없어 preg로 처리
        $eup_name = lb_build_name(['sido' => $row['sido'], 'gugun' => $row['gugun'], 'dong' => $eup]);
        $cands = lb_filter_codes($codes[$eup_name] ?? [], $step);
        if (count($cands) === 1) return ['code' => $cands[0], 'rule' => 'eup'];
        if (count($cands) > 1) return ['code' => '', 'rule' => 'ambiguous'];
    }

    return ['code' => '', 'rule' => 'none'];
}

/** 행정동 이름으로 들어간 행인지 (no 범위로 판단) */
function lb_is_hjd_row(int $no): bool
{
    return $no >= LB_HJD_NO_MIN && $no <= LB_HJD_NO_MAX;
}

/** 위경도 차 근사 거리(km) */
function lb_distance_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    return sqrt((($lat1 - $lat2) * 111.0) ** 2 + (($lng1 - $lng2) * 88.0) ** 2);
}

/**
 * 좌표 교정 대상을 고른다.
 * swap: b_latitude > 90 (위·경도 뒤바뀜) 행의 no
 * swap_values: no => [교정 후 lat 문자열, 교정 후 lng 문자열] (덤프 원문 자릿수 유지)
 * nullify: swap 대상 step 3 행 중, 교정 후 같은 시도+구군의 step 2 행(역시 교정 후)에서 LB_FAR_KM 초과인 no
 * swap 대상이 아닌 행은 비우지 않는다. 입력 순서를 유지한다.
 */
function lb_fix_coords(array $rows): array
{
    $swap = [];
    $swap_values = [];
    $fixed = [];   // no => [lat, lng] (교정 후)
    foreach ($rows as $r) {
        if ($r['lat'] === null || $r['lng'] === null) continue;
        if ($r['lat'] > 90) {
            $swap[] = $r['no'];
            $fixed[$r['no']] = [$r['lng'], $r['lat']];
            // 원문 문자열이 없으면 소수 12자리로 찍어 자릿수 손실을 막는다 ((string)float는 14자리 유효숫자로 잘림)
            $fmt = fn(float $v): string => rtrim(rtrim(sprintf('%.12F', $v), '0'), '.');
            $swap_values[$r['no']] = [
                $r['lng_raw'] ?? $fmt($r['lng']),
                $r['lat_raw'] ?? $fmt($r['lat']),
            ];
        } else {
            $fixed[$r['no']] = [$r['lat'], $r['lng']];
        }
    }
    // 구군 중심: step 2 행
    $centers = [];
    foreach ($rows as $r) {
        if ($r['step'] === 2 && isset($fixed[$r['no']])) {
            $centers[$r['sido'] . '|' . $r['gugun']] = $fixed[$r['no']];
        }
    }
    $swap_set = array_flip($swap);
    $nullify = [];
    foreach ($rows as $r) {
        if ($r['step'] !== 3 || !isset($swap_set[$r['no']])) continue;
        $center = $centers[$r['sido'] . '|' . $r['gugun']] ?? null;
        if ($center === null) continue;
        [$lat, $lng] = $fixed[$r['no']];
        if (lb_distance_km($lat, $lng, $center[0], $center[1]) > LB_FAR_KM) {
            $nullify[] = $r['no'];
        }
    }
    return ['swap' => $swap, 'swap_values' => $swap_values, 'nullify' => $nullify];
}

/**
 * 적재 SQL 본문 (머리 주석은 진입점이 붙인다)
 * $swap_values: no => [lat, lng] 교정 후 값. "SET a=b, b=a" 한 문장은 MariaDB가 왼쪽부터 차례로 계산해
 * 두 칸이 같은 값이 되므로 쓰지 않는다. 행마다 숫자를 직접 넣고, 아직 안 고친 행(lat>90)이나
 * 그 한 문장으로 깨진 행(lat=lng)에만 적용해 재실행·복구 모두 안전하게 한다.
 */
function lb_render_sql(array $code_by_no, array $swap_values, array $null_nos): string
{
    $out = "-- 1) 코드 적재 (no = PK, 이미 채워진 행은 건너뜀 → 재실행 안전)\n";
    foreach ($code_by_no as $no => $code) {
        $out .= "UPDATE location_data SET bcode = '" . $code . "' WHERE no = " . (int)$no . " AND bcode = '';\n";
    }
    if ($swap_values) {
        $nos = array_keys($swap_values);
        $out .= "\n-- 2) 좌표 교정: 위·경도 뒤바뀜 (" . count($nos) . "행, no " . min($nos) . "~" . max($nos) . ")\n";
        $out .= "--    행별로 값을 직접 넣는다. 조건: 아직 뒤바뀐 행(lat>90) 또는 잘못된 맞바꾸기로 lat=lng가 된 행\n";
        foreach ($swap_values as $no => $v) {
            $lat = is_numeric($v[0]) ? $v[0] : 'NULL';
            $lng = is_numeric($v[1]) ? $v[1] : 'NULL';
            $out .= "UPDATE location_data SET b_latitude = {$lat}, b_longitude = {$lng} WHERE no = " . (int)$no
                . " AND (b_latitude > 90 OR b_latitude = b_longitude);\n";
        }
    }
    if ($null_nos) {
        $out .= "\n-- 3) 좌표 비우기: 교정 후에도 구 중심에서 " . LB_FAR_KM . " km 넘게 떨어진 행 (화면에서 카카오로 보충)\n";
        $out .= "UPDATE location_data SET b_latitude = NULL, b_longitude = NULL WHERE no IN (" . implode(', ', $null_nos) . ");\n";
    }
    return $out;
}

/** 마크다운 보고서: 규칙별 건수, 미매칭 목록, 좌표 처리 목록 */
function lb_render_report(array $rows, array $matches, array $swap_nos, array $null_nos): string
{
    $by_no = [];
    foreach ($rows as $r) $by_no[$r['no']] = $r;

    $counts = ['exact' => 0, 'new_gu' => 0, 'eup' => 0, 'none' => 0, 'ambiguous' => 0];
    foreach ($matches as $m) $counts[$m['rule']] = ($counts[$m['rule']] ?? 0) + 1;

    $out = "# location_data 법정동코드 적재 보고서\n\n";
    $out .= "생성: " . date('Y-m-d H:i') . "\n\n";
    $out .= "## 요약\n\n| 규칙 | 건수 |\n|---|---|\n";
    $labels = ['exact' => '완전 일치', 'new_gu' => '구 신설 보정', 'eup' => '읍 승격 보정', 'none' => '미매칭', 'ambiguous' => '후보 2개 이상'];
    foreach ($counts as $k => $v) $out .= "| " . $labels[$k] . " (`$k`) | $v |\n";
    $out .= "| 좌표 뒤바뀜 교정 | " . count($swap_nos) . " |\n";
    $out .= "| 좌표 비움 | " . count($null_nos) . " |\n";

    $out .= "\n## 미매칭 (bcode 빈 값으로 남김)\n\n| no | step | 이름 | 사유 |\n|---|---|---|---|\n";
    foreach ($matches as $no => $m) {
        if ($m['code'] !== '') continue;
        $r = $by_no[$no] ?? null;
        $name = $r ? lb_build_name($r) : '';
        $reason = $m['rule'] === 'ambiguous' ? '후보 2개 이상' : (lb_is_hjd_row((int)$no) ? '행정동' : '법정동 자료에 없음');
        $out .= "| $no | " . ($r['step'] ?? '') . " | $name | $reason |\n";
    }

    $out .= "\n## 좌표 뒤바뀜 교정 (b_latitude > 90)\n\n";
    $out .= $swap_nos ? ("no: " . implode(', ', $swap_nos) . "\n") : "없음\n";

    $out .= "\n## 좌표 비움 (구 중심에서 " . LB_FAR_KM . " km 초과)\n\n";
    if ($null_nos) {
        $out .= "| no | 이름 |\n|---|---|\n";
        foreach ($null_nos as $no) {
            $r = $by_no[$no] ?? null;
            $out .= "| $no | " . ($r ? lb_build_name($r) : '') . " |\n";
        }
    } else {
        $out .= "없음\n";
    }
    return $out;
}

/**
 * 행정동 이름으로 들어간 행을 법정동으로 정리한다 (2026-12-12 설계).
 * $targets: ['인천광역시 영종구', ...] 대상 구 이름(시도 + 구군).
 * 반환: ['delete' => 덤프 행 배열(대상 구의 step 3 중 코드가 안 잡히는 행),
 *        'insert' => [['sido','gugun','dong','search','code'], ...] (행안부 법정동 중 같은 이름 행이 없는 것)]
 */
function lb_hjd_cleanup(array $rows, array $codes, array $targets): array
{
    $target_set = array_fill_keys($targets, true);
    $delete = [];
    $existing = []; // 대상 구에 이미 있는 "{시도} {구} {동}" 이름
    foreach ($rows as $r) {
        if ($r['step'] !== 3) continue;
        $gu_name = $r['sido'] . ' ' . $r['gugun'];
        if (!isset($target_set[$gu_name])) continue;
        $existing[lb_build_name($r)] = true;
        if (lb_match_code($r, $codes)['code'] === '') {
            $delete[] = $r;
        }
    }

    $insert = [];
    foreach ($targets as $gu_name) {
        [$sido, $gugun] = explode(' ', $gu_name, 2);
        $prefix = $gu_name . ' ';
        foreach ($codes as $name => $list) {
            if (!str_starts_with($name, $prefix)) continue;
            $dong = substr($name, strlen($prefix));
            if ($dong === '' || str_contains($dong, ' ')) continue; // 리(里) 단계 제외
            if (isset($existing[$name])) continue;
            $cands = lb_filter_codes($list, 3);
            if (count($cands) !== 1) continue;
            $insert[] = ['sido' => $sido, 'gugun' => $gugun, 'dong' => $dong, 'search' => $name, 'code' => $cands[0]];
        }
    }
    return ['delete' => $delete, 'insert' => $insert];
}

/** 작은따옴표만 이스케이프 (값은 행안부·덤프의 한글 지명이라 그 외 특수문자 없음) */
function lb_sql_str(string $s): string
{
    return "'" . str_replace("'", "''", $s) . "'";
}

/** 정리 SQL 본문: 행정동 행 DELETE + 빠진 법정동 INSERT (둘 다 재실행 안전) */
function lb_render_cleanup_sql(array $delete, array $insert): string
{
    $out = "-- 1) 행정동 이름 행 삭제 (" . count($delete) . "행, no와 search_b_dong을 함께 확인)\n";
    foreach ($delete as $r) {
        $out .= "DELETE FROM location_data WHERE no = " . (int)$r['no']
            . " AND search_b_dong = " . lb_sql_str($r['search']) . ";\n";
    }
    $out .= "\n-- 2) 빠진 법정동 추가 (" . count($insert) . "행, 좌표는 NULL → fill_coords.php로 채움, 같은 bcode가 있으면 건너뜀)\n";
    foreach ($insert as $i) {
        $out .= "INSERT INTO location_data (step, sido_name, gugun_name, b_dong_name, search_b_dong, b_latitude, b_longitude, bcode)\n"
            . " SELECT 3, " . lb_sql_str($i['sido']) . ", " . lb_sql_str($i['gugun']) . ", " . lb_sql_str($i['dong'])
            . ", " . lb_sql_str($i['search']) . ", NULL, NULL, '" . $i['code'] . "'\n"
            . "  WHERE NOT EXISTS (SELECT 1 FROM location_data WHERE bcode = '" . $i['code'] . "');\n";
    }
    return $out;
}

/**
 * 카카오 주소검색 응답에서 첫 번째 문서의 법정동코드를 고른다.
 * 건물·지번 주소로 검색하면 첫 항목이 가장 정확하므로 bcode 비교 없이 그대로 쓴다.
 * 반환: 10자리 bcode 문자열 또는 없으면 null
 */
function lb_pick_kakao_bcode(array $resp): ?string
{
    $addr = ($resp['documents'][0] ?? null);
    if (!is_array($addr)) return null;
    $addr = $addr['address'] ?? null;
    if (!is_array($addr)) return null;
    $code = (string)($addr['b_code'] ?? '');
    return strlen($code) === 10 ? $code : null;
}

/**
 * 카카오 주소검색 응답에서 법정동코드(b_code)가 같은 문서의 좌표를 고른다.
 * 반환: ['lat' => y, 'lng' => x] (문자열 그대로) 또는 없으면 null
 */
function lb_pick_kakao_coord(array $resp, string $bcode): ?array
{
    foreach ($resp['documents'] ?? [] as $doc) {
        $addr = $doc['address'] ?? null;
        if (!is_array($addr)) continue;
        if (($addr['b_code'] ?? '') !== $bcode) continue;
        if (!is_numeric($doc['x'] ?? null) || !is_numeric($doc['y'] ?? null)) continue;
        return ['lat' => (string)$doc['y'], 'lng' => (string)$doc['x']];
    }
    return null;
}
