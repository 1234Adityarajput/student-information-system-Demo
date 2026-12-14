<?php
/**
 * Imports sis/database/sis_db_d1.sql into Cloudflare D1.
 * Also supports optional migration from Aiven MySQL to D1 when Aiven args/env are supplied.
 *
 * Usage:
 *   php migrate_d1.php
 *   php migrate_d1.php <CF_ACCOUNT_ID> <CF_D1_DATABASE_ID> <CF_API_TOKEN>
 */
require_once __DIR__ . '/sis/classes/D1Client.php';

$accountId  = $argv[1] ?? getenv('CF_ACCOUNT_ID') ?: '';
$databaseId = $argv[2] ?? getenv('CF_D1_DATABASE_ID') ?: '';
$apiToken   = $argv[3] ?? getenv('CF_API_TOKEN') ?: '';

$d1 = new D1Connection($accountId, $databaseId, $apiToken);
if (!$d1->ping()) {
    fwrite(STDERR, "[ERROR] Failed to connect to Cloudflare D1: " . ($d1->connect_error ?: $d1->error) . "\n");
    exit(1);
}

$sqlFile = __DIR__ . '/sis/database/sis_db_d1.sql';
if (!file_exists($sqlFile)) {
    fwrite(STDERR, "[ERROR] SQL file not found: {$sqlFile}\n");
    exit(1);
}

$rawSql = file_get_contents($sqlFile);
$cleanSql = preg_replace('/--.*$/m', '', $rawSql);
$statements = array_filter(array_map('trim', explode(';', $cleanSql)));

$executed = 0;
$failed = 0;
foreach ($statements as $stmt) {
    if ($stmt === '') {
        continue;
    }
    if ($d1->query($stmt) !== false) {
        $executed++;
    } else {
        $failed++;
        fwrite(STDERR, "[WARN] Statement failed: {$d1->error}\nSQL: " . substr($stmt, 0, 120) . "...\n");
    }
}

echo "Executed {$executed} statements into Cloudflare D1 (failures: {$failed}).\n";

$tablesRes = $d1->query('SHOW TABLES');
if ($tablesRes instanceof D1Result) {
    while ($row = $tablesRes->fetch_row()) {
        $tbl = $row[0];
        $cntRes = $d1->query("SELECT COUNT(*) AS cnt FROM `{$tbl}`");
        $cnt = ($cntRes instanceof D1Result && ($r = $cntRes->fetch_assoc())) ? $r['cnt'] : '?';
        echo "  - {$tbl}: {$cnt} rows\n";
    }
}

exit($failed > 0 ? 1 : 0);
