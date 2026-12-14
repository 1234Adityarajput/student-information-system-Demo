<?php
/**
 * Database Auto-Migrator / Health Check Tool
 * Supports Cloudflare D1 (Primary) and local MySQL fallback.
 */
require_once('initialize.php');
require_once('classes/D1Client.php');

$page_title = "Student Information System - Database Setup (Cloudflare D1 Ready)";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="<?php echo base_url; ?>plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="<?php echo base_url; ?>dist/css/adminlte.min.css">
    <style>
        body { background: #f4f6f9; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .setup-card { width: 100%; max-width: 680px; margin: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.12); border-radius: 8px; border: none; }
        .setup-card .card-header { background: #f38020; color: white; border-top-left-radius: 8px; border-top-right-radius: 8px; }
    </style>
</head>
<body>
<div class="card setup-card">
    <div class="card-header">
        <h4 class="card-title mb-0"><i class="fas fa-database mr-2"></i> Cloudflare D1 Database Setup & Health Check</h4>
    </div>
    <div class="card-body">
        <?php
        $driver = defined('DB_DRIVER') ? DB_DRIVER : 'mysql';

        if ($driver === 'd1') {
            $cf_account  = defined('CF_ACCOUNT_ID') ? CF_ACCOUNT_ID : '';
            $cf_db_id    = defined('CF_D1_DATABASE_ID') ? CF_D1_DATABASE_ID : '';
            $cf_token    = defined('CF_API_TOKEN') ? CF_API_TOKEN : '';
            $token_label = $cf_token !== '' ? (substr($cf_token, 0, 8) . '...' . substr($cf_token, -4)) : '(missing)';

            echo "<div class='alert alert-info'><strong>Cloudflare D1 Configuration:</strong><br><ul class='mb-0' style='padding-left: 20px;'>";
            echo "<li><strong>Driver:</strong> <code>Cloudflare D1 REST API</code></li>";
            echo "<li><strong>Account ID:</strong> <code>" . htmlspecialchars($cf_account ?: '(missing)') . "</code></li>";
            echo "<li><strong>Database ID:</strong> <code>" . htmlspecialchars($cf_db_id ?: '(missing)') . "</code></li>";
            echo "<li><strong>API Token:</strong> <code>" . htmlspecialchars($token_label) . "</code></li>";
            echo "</ul></div>";

            $conn = new D1Connection($cf_account, $cf_db_id, $cf_token);
            $connected = $conn->ping();

            if (!$connected) {
                echo "<div class='alert alert-danger'>";
                echo "<h5><i class='icon fas fa-ban'></i> Cannot connect to Cloudflare D1!</h5>";
                echo "<p>" . htmlspecialchars($conn->connect_error ?: $conn->error) . "</p>";
                echo "<hr><p class='mb-0'>Please verify <code>CF_API_TOKEN</code>, <code>CF_ACCOUNT_ID</code>, and <code>CF_D1_DATABASE_ID</code> in Render Environment Variables.</p>";
                echo "</div>";
            } else {
                echo "<div class='alert alert-success'><i class='fas fa-check-circle mr-2'></i> Successfully connected to Cloudflare D1 database!</div>";

                if (isset($_POST['run_import'])) {
                    $sql_file = __DIR__ . '/database/sis_db_d1.sql';
                    if (!file_exists($sql_file)) {
                        echo "<div class='alert alert-danger'>File sis_db_d1.sql not found at " . htmlspecialchars($sql_file) . "!</div>";
                    } else {
                        $raw_sql = file_get_contents($sql_file);
                        $clean_sql = preg_replace('/--.*$/m', '', $raw_sql);
                        $statements = array_filter(array_map('trim', explode(';', $clean_sql)));
                        $success_count = 0;
                        $error_msgs = array();

                        foreach ($statements as $stmt) {
                            if ($stmt !== '') {
                                if ($conn->query($stmt) !== false) {
                                    $success_count++;
                                } else {
                                    $error_msgs[] = $conn->error;
                                }
                            }
                        }

                        echo "<div class='alert alert-success'>";
                        echo "<h5><i class='icon fas fa-check'></i> Import Completed!</h5>";
                        echo "Executed {$success_count} SQL statements into Cloudflare D1 database.";
                        if (!empty($error_msgs)) {
                            echo "<br><small class='text-danger'>Warnings (" . count($error_msgs) . "): " . htmlspecialchars(implode(' | ', $error_msgs)) . "</small>";
                        }
                        echo "</div>";
                    }
                }

                $tables_res = $conn->query("SHOW TABLES");
                $tables = array();
                if ($tables_res instanceof D1Result) {
                    while ($r = $tables_res->fetch_row()) {
                        $tables[] = $r[0];
                    }
                }

                if (in_array('system_info', $tables) && in_array('users', $tables)) {
                    echo "<div class='alert alert-success'>";
                    echo "<h5><i class='icon fas fa-check'></i> Database tables are installed and verified!</h5>";
                    echo "Tables found (" . count($tables) . "): <code>" . htmlspecialchars(implode(', ', $tables)) . "</code>";
                    echo "</div>";

                    echo "<div class='text-center mt-4'>";
                    echo "<a href='" . base_url . "admin/login.php' class='btn btn-success btn-lg'><i class='fas fa-sign-in-alt mr-2'></i> Open Admin Login</a>";
                    echo "<br><br><small class='text-muted'>Default credentials: Username: <b>admin</b> &nbsp;|&nbsp; Password: <b>admin123</b></small>";
                    echo "</div>";
                } else {
                    echo "<div class='alert alert-warning'>";
                    echo "<h5><i class='icon fas fa-exclamation-triangle'></i> Tables Not Found in Cloudflare D1</h5>";
                    echo "Found " . count($tables) . " tables. Click below to import all required tables and default admin credentials from <code>sis_db_d1.sql</code>.";
                    echo "</div>";

                    echo "<form method='post' class='text-center mt-3'>";
                    echo "<button type='submit' name='run_import' value='1' class='btn btn-primary btn-lg'><i class='fas fa-upload mr-2'></i> Import Database to Cloudflare D1 Now</button>";
                    echo "</form>";
                }
            }
        } else {
            // Local MySQL fallback
            $db_host = DB_SERVER;
            $db_user = DB_USERNAME;
            $db_pass = DB_PASSWORD;
            $db_name = DB_NAME;
            $db_port = defined('DB_PORT') ? DB_PORT : 3306;

            echo "<div class='alert alert-info'><strong>Connected Configuration (MySQL Fallback):</strong><br><ul class='mb-0' style='padding-left: 20px;'>";
            echo "<li><strong>Host:</strong> <code>" . htmlspecialchars($db_host) . "</code></li>";
            echo "<li><strong>Port:</strong> <code>" . htmlspecialchars($db_port) . "</code></li>";
            echo "<li><strong>Database:</strong> <code>" . htmlspecialchars($db_name) . "</code></li>";
            echo "<li><strong>User:</strong> <code>" . htmlspecialchars($db_user) . "</code></li>";
            echo "</ul></div>";

            mysqli_report(MYSQLI_REPORT_OFF);
            $conn = mysqli_init();
            $conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 15);
            $connected = @$conn->real_connect($db_host, $db_user, $db_pass, $db_name, (int)$db_port);

            if (!$connected || $conn->connect_error) {
                echo "<div class='alert alert-danger'>";
                echo "<h5><i class='icon fas fa-ban'></i> Cannot connect to Database!</h5>";
                echo "<p>" . htmlspecialchars($conn->connect_error ?: mysqli_connect_error()) . "</p>";
                echo "<hr><p class='mb-0'>To use Cloudflare D1 on Render, set <code>CF_API_TOKEN</code>, <code>CF_ACCOUNT_ID</code>, and <code>CF_D1_DATABASE_ID</code> in Environment Variables.</p>";
                echo "</div>";
            } else {
                echo "<div class='alert alert-success'><i class='fas fa-check-circle mr-2'></i> Successfully connected to MySQL server!</div>";
                $conn->close();
            }
        }
        ?>
    </div>
</div>
</body>
</html>
