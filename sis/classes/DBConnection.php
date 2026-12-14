<?php
if(!defined('CF_D1_DATABASE_ID')){
    require_once(__DIR__ . "/../initialize.php");
}
require_once(__DIR__ . "/D1Client.php");

class DBConnection{

    public $conn;
    
    public function __construct(){
        if (!isset($this->conn)) {
            $this->conn = new D1Connection(
                defined('CF_ACCOUNT_ID') ? CF_ACCOUNT_ID : '',
                defined('CF_D1_DATABASE_ID') ? CF_D1_DATABASE_ID : '',
                defined('CF_API_TOKEN') ? CF_API_TOKEN : ''
            );

            if ($this->conn->connect_error) {
                echo "<div style='font-family: Arial, sans-serif; padding: 25px; background: #fff5f5; border: 1px solid #fed7d7; border-radius: 8px; margin: 20px; max-width: 700px; line-height: 1.6;'>";
                echo "<h3 style='color: #c53030; margin-top: 0;'>&#9888;&#65039; Cloudflare D1 Connection Error</h3>";
                echo "<p>" . htmlspecialchars($this->conn->connect_error) . "</p>";
                echo "<p>Please ensure <code>CF_API_TOKEN</code>, <code>CF_ACCOUNT_ID</code>, and <code>CF_D1_DATABASE_ID</code> are set in your Render Environment Variables.</p>";
                echo "<p style='margin-top: 15px;'><a href='" . base_url . "db_setup.php' style='display: inline-block; padding: 10px 18px; background: #f38020; color: #fff; text-decoration: none; border-radius: 4px; font-weight: bold;'>Open Cloudflare D1 Setup & Health Check</a></p>";
                echo "</div>";
                exit;
            }
        }
    }

    public function __destruct(){
        if ($this->conn && !($this->conn->connect_error)) {
            @$this->conn->close();
        }
    }
}
?>
