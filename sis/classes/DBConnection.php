<?php
if(!defined('DB_SERVER')){
    require_once(__DIR__ . "/../initialize.php");
}
require_once(__DIR__ . "/D1Client.php");

class DBConnection{

    private $host;
    private $username;
    private $password;
    private $database;
    private $port;
    
    public $conn;
    
    public function __construct(){
        if (!isset($this->conn)) {
            if (defined('DB_DRIVER') && DB_DRIVER === 'd1') {
                $this->conn = new D1Connection(
                    defined('CF_ACCOUNT_ID') ? CF_ACCOUNT_ID : '',
                    defined('CF_D1_DATABASE_ID') ? CF_D1_DATABASE_ID : '',
                    defined('CF_API_TOKEN') ? CF_API_TOKEN : ''
                );

                if ($this->conn->connect_error) {
                    echo "<div style='font-family: Arial, sans-serif; padding: 25px; background: #fff5f5; border: 1px solid #fed7d7; border-radius: 8px; margin: 20px; max-width: 700px; line-height: 1.6;'>";
                    echo "<h3 style='color: #c53030; margin-top: 0;'>&#9888;&#65039; Cloudflare D1 Configuration Error</h3>";
                    echo "<p>" . htmlspecialchars($this->conn->connect_error) . "</p>";
                    echo "<p>Please ensure <code>CF_API_TOKEN</code>, <code>CF_ACCOUNT_ID</code>, and <code>CF_D1_DATABASE_ID</code> are set in your Render Environment Variables.</p>";
                    echo "<p style='margin-top: 15px;'><a href='" . base_url . "db_setup.php' style='display: inline-block; padding: 10px 18px; background: #3182ce; color: #fff; text-decoration: none; border-radius: 4px; font-weight: bold;'>Open Database Setup & Health Check</a></p>";
                    echo "</div>";
                    exit;
                }
                return;
            }

            // Local MySQL fallback
            $this->host = defined('DB_SERVER') ? DB_SERVER : 'localhost';
            $this->username = defined('DB_USERNAME') ? DB_USERNAME : 'root';
            $this->password = defined('DB_PASSWORD') ? DB_PASSWORD : '';
            $this->database = defined('DB_NAME') ? DB_NAME : 'sis_db';
            $this->port = defined('DB_PORT') ? (int)DB_PORT : 3306;

            mysqli_report(MYSQLI_REPORT_OFF);

            $this->conn = mysqli_init();
            if (!$this->conn) {
                echo "mysqli_init failed";
                exit;
            }

            $this->conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 15);

            $is_cloud_db = ((int)$this->port !== 3306) || 
                           (strpos($this->host, 'aivencloud.com') !== false) || 
                           (getenv('DB_SSL') === 'true' || getenv('DB_SSL') === '1');

            if ($is_cloud_db) {
                $this->conn->ssl_set(NULL, NULL, NULL, NULL, NULL);
                $flags = MYSQLI_CLIENT_SSL;
            } else {
                $flags = 0;
            }

            $connected = @$this->conn->real_connect(
                $this->host,
                $this->username,
                $this->password,
                $this->database,
                (int)$this->port,
                NULL,
                $flags
            );

            if (!$connected && $flags !== 0) {
                $this->conn = mysqli_init();
                $this->conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 15);
                $connected = @$this->conn->real_connect(
                    $this->host,
                    $this->username,
                    $this->password,
                    $this->database,
                    (int)$this->port
                );
            }

            if (!$connected || $this->conn->connect_error) {
                echo "<div style='font-family: Arial, sans-serif; padding: 25px; background: #fff5f5; border: 1px solid #fed7d7; border-radius: 8px; margin: 20px; max-width: 700px; line-height: 1.6;'>";
                echo "<h3 style='color: #c53030; margin-top: 0;'>&#9888;&#65039; Database Connection Error</h3>";
                echo "<p>Could not connect to the database server. Please check your Environment Variables (Cloudflare D1 or MySQL).</p>";
                echo "<table style='width: 100%; border-collapse: collapse; margin-top: 10px;'>";
                echo "<tr><td style='padding: 6px; font-weight: bold;'>Host:</td><td style='padding: 6px;'><code>" . htmlspecialchars($this->host) . "</code></td></tr>";
                echo "<tr><td style='padding: 6px; font-weight: bold;'>Port:</td><td style='padding: 6px;'><code>" . htmlspecialchars($this->port) . "</code></td></tr>";
                echo "<tr><td style='padding: 6px; font-weight: bold;'>Database:</td><td style='padding: 6px;'><code>" . htmlspecialchars($this->database) . "</code></td></tr>";
                echo "<tr><td style='padding: 6px; font-weight: bold;'>User:</td><td style='padding: 6px;'><code>" . htmlspecialchars($this->username) . "</code></td></tr>";
                echo "<tr><td style='padding: 6px; font-weight: bold; color: #c53030;'>Error Details:</td><td style='padding: 6px; color: #c53030;'><code>" . htmlspecialchars($this->conn->connect_error ?: mysqli_connect_error()) . "</code></td></tr>";
                echo "</table>";
                echo "<p style='margin-top: 15px;'><a href='" . base_url . "db_setup.php' style='display: inline-block; padding: 10px 18px; background: #3182ce; color: #fff; text-decoration: none; border-radius: 4px; font-weight: bold;'>Open Database Setup & Health Check</a></p>";
                echo "</div>";
                exit;
            }

            $this->conn->set_charset("utf8mb4");
        }    
        
    }
    public function __destruct(){
        if ($this->conn && !($this->conn->connect_error)) {
            @$this->conn->close();
        }
    }
}
?>
