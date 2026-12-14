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

// Cloudflare D1 Configuration
if (!defined('CF_API_TOKEN')) define('CF_API_TOKEN', sis_env('CF_API_TOKEN', ''));
if (!defined('CF_ACCOUNT_ID')) define('CF_ACCOUNT_ID', sis_env('CF_ACCOUNT_ID', ''));
if (!defined('CF_D1_DATABASE_ID')) define('CF_D1_DATABASE_ID', sis_env('CF_D1_DATABASE_ID', ''));
?>
