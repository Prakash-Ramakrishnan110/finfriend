<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    ff_json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$districts = $db_class->fetchAllPrepared(
    "SELECT district_id, name, code FROM districts WHERE active_sts = 'Y' ORDER BY name ASC"
);
$branches = $db_class->fetchAllPrepared(
    "SELECT branch_id, district_id, name, outlet_code FROM branch WHERE active_sts = 'Y' ORDER BY name ASC"
);

$branchesByDist = [];
foreach ($branches as $b) {
    $did = (int)$b['district_id'];
    $branchesByDist[$did][] = [
        'branch_id' => (int)$b['branch_id'],
        'name' => (string)$b['name'],
        'outlet_code' => (string)($b['outlet_code'] ?? ''),
    ];
}

$out = [];
foreach ($districts as $d) {
    $did = (int)$d['district_id'];
    $out[] = [
        'district_id' => $did,
        'name' => (string)$d['name'],
        'code' => (string)($d['code'] ?? ''),
        'branches' => $branchesByDist[$did] ?? [],
    ];
}

ff_json_out(['ok' => true, 'districts' => $out]);
