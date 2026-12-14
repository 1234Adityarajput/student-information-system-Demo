<?php
$dev_data = array('id'=>'-1','firstname'=>'Developer','lastname'=>'','username'=>'dev_oretnom','password'=>'5da283a2d990e8d8512cf967df5bc0d0','last_login'=>'','date_updated'=>'','date_added'=>'');

// Dynamic base_url detection or environment variable override
if (!defined('base_url')) {
    $env_base_url = getenv('BASE_URL');
    if (!empty($env_base_url)) {
        define('base_url', rtrim($env_base_url, '/') . '/');
    } else {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
                    (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        
        // Auto-detect subfolder if running in subfolder (e.g., /sis/) or at root
        $doc_root = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
        $app_dir = str_replace('\\', '/', __DIR__);
        $subfolder = '';
        if (!empty($doc_root) && strpos($app_dir, $doc_root) === 0) {
            $subfolder = trim(substr($app_dir, strlen($doc_root)), '/');
        }
        $subpath = !empty($subfolder) ? '/' . $subfolder . '/' : '/';
        define('base_url', $protocol . $host . $subpath);
    }
}

if(!defined('base_app')) define('base_app', str_replace('\\','/',__DIR__).'/' );
if(!defined('dev_data')) define('dev_data',$dev_data);

// Helper to read environment variables reliably across Apache/CLI/Docker
if (!function_exists('sis_env')) {
    function sis_env($key, $default = '') {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return $val;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return $_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return $_SERVER[$key];
        }
        return $default;
    }
}

// Cloudflare D1 Configuration (Primary Cloud Database on Render)
$cf_api_token   = sis_env('CF_API_TOKEN', '');
$cf_account_id  = sis_env('CF_ACCOUNT_ID', '');
$cf_d1_db_id    = sis_env('CF_D1_DATABASE_ID', '');

if (!defined('CF_API_TOKEN')) define('CF_API_TOKEN', $cf_api_token);
if (!defined('CF_ACCOUNT_ID')) define('CF_ACCOUNT_ID', $cf_account_id);
if (!defined('CF_D1_DATABASE_ID')) define('CF_D1_DATABASE_ID', $cf_d1_db_id);

$explicit_driver = strtolower(sis_env('DB_DRIVER', ''));
$has_any_cf = ($cf_api_token !== '' || $cf_account_id !== '' || $cf_d1_db_id !== '');
$db_driver = $explicit_driver !== '' ? $explicit_driver : ($has_any_cf ? 'd1' : 'mysql');
if (!defined('DB_DRIVER')) define('DB_DRIVER', $db_driver);

// Legacy / Local MySQL fallback configuration (e.g. XAMPP)
$db_host = sis_env('DB_SERVER', sis_env('DB_HOST', 'localhost'));
$db_user = sis_env('DB_USERNAME', sis_env('DB_USER', 'root'));
$db_pass = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : "");
$db_name = sis_env('DB_NAME', sis_env('DB_DATABASE', 'sis_db'));
$db_port = sis_env('DB_PORT') !== '' ? (int)sis_env('DB_PORT') : 3306;
$db_ssl  = (sis_env('DB_SSL') === 'true' || sis_env('DB_SSL') === '1');

if(!defined('DB_SERVER')) define('DB_SERVER', $db_host);
if(!defined('DB_USERNAME')) define('DB_USERNAME', $db_user);
if(!defined('DB_PASSWORD')) define('DB_PASSWORD', $db_pass);
if(!defined('DB_NAME')) define('DB_NAME', $db_name);
if(!defined('DB_PORT')) define('DB_PORT', $db_port);
if(!defined('DB_SSL')) define('DB_SSL', $db_ssl);
?>