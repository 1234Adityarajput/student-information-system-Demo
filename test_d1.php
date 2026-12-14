<?php
/**
 * CLI Tool to verify Cloudflare D1 connection and list tables
 * Usage: php test_d1.php [account_id] [database_id] [api_token]
 */
require_once __DIR__ . '/sis/classes/D1Client.php';

$accountId  = $argv[1] ?? getenv('CF_ACCOUNT_ID') ?: '';
$databaseId = $argv[2] ?? getenv('CF_D1_DATABASE_ID') ?: '';
$apiToken   = $argv[3] ?? getenv('CF_API_TOKEN') ?: '';

echo "Testing connection to Cloudflare D1...\n";
echo "Account ID: " . ($accountId ?: '(missing)') . "\n";
echo "Database ID: " . ($databaseId ?: '(missing)') . "\n";

$start = microtime(true);
$d1 = new D1Connection($accountId, $databaseId, $apiToken);
$ok = $d1->ping();
$duration = round(microtime(true) - $start, 3);

if (!$ok) {
    echo "\n[FAILED] Error: " . ($d1->connect_error ?: $d1->error) . "\n";
    exit(1);
}

echo "\n[SUCCESS] Connected to Cloudflare D1 in {$duration}s!\n";
$tablesRes = $d1->query('SHOW TABLES');
if ($tablesRes instanceof D1Result) {
    $tables = array();
    while ($row = $tablesRes->fetch_row()) {
        $tables[] = $row[0];
    }
    echo "Tables (" . count($tables) . "): " . (empty($tables) ? 'none' : implode(', ', $tables)) . "\n";
    foreach ($tables as $tbl) {
        $cntRes = $d1->query("SELECT COUNT(*) AS cnt FROM `{$tbl}`");
        $cnt = ($cntRes instanceof D1Result && ($r = $cntRes->fetch_assoc())) ? $r['cnt'] : '?';
        echo "  - {$tbl}: {$cnt} rows\n";
    }
}
exit(0);
