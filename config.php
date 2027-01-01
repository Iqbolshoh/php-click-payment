<?php
// ==============================
// 📊 DATABASE CONFIGURATION
// ==============================
// Every value can come from an environment variable; the second argument is the fallback.

define("DB_SERVER", getenv('DB_SERVER') ?: "YOUR_DB_SERVER");          // 🌐 Database host (e.g., 'localhost' or '127.0.0.1')
define("DB_USERNAME", getenv('DB_USERNAME') ?: "YOUR_DB_USERNAME");    // 👤 Database username
define("DB_PASSWORD", getenv('DB_PASSWORD') ?: "YOUR_DB_PASSWORD");    // 🔒 Database password (use a strong password)
define("DB_NAME", getenv('DB_NAME') ?: "click_payment");               // 💾 Database name for storing payment data

// ==============================
// 💸 CLICK PAYMENT INTEGRATION
// ==============================

define("MERCHANT_ID", getenv('CLICK_MERCHANT_ID') ?: "YOUR_MERCHANT_ID");                // 🏷️ Merchant ID provided by Click
define("SERVICE_ID", getenv('CLICK_SERVICE_ID') ?: "YOUR_SERVICE_ID");                   // 💡 Service ID of your service
define("MERCHANT_USER_ID", getenv('CLICK_MERCHANT_USER_ID') ?: "YOUR_MERCHANT_USER_ID"); // 👥 Merchant User ID assigned by Click
define("SECRET_KEY", getenv('CLICK_SECRET_KEY') ?: "YOUR_SECRET_KEY");                   // 🛡️ Secret key that signs every callback (KEEP IT SAFE!)

define("PAYMENT_AMOUNT", (float) (getenv('PAYMENT_AMOUNT') ?: 1000));   // 💰 Demo order amount in UZS
define("RETURN_URL", getenv('CLICK_RETURN_URL') ?: "");                 // ↩️ Optional page Click sends the buyer back to

// 📝 Callback log. Keep it outside the web root in production (logs/.htaccess denies it on Apache only).
define("LOG_FILE", getenv('CLICK_LOG_FILE') ?: __DIR__ . '/logs/click.log');

date_default_timezone_set('Asia/Tashkent');

class Database
{
    private mysqli $conn;

    public function __construct()
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
        $this->conn->set_charset('utf8mb4');
    }

    /** Runs a prepared statement and returns it. Throws mysqli_sql_exception on failure. */
    public function executeQuery(string $sql, array $params = []): mysqli_stmt
    {
        $stmt = $this->conn->prepare($sql);

        if ($params) {
            $stmt->bind_param(str_repeat('s', count($params)), ...$params);
        }

        $stmt->execute();

        return $stmt;
    }

    public function selectOne(string $sql, array $params = []): ?array
    {
        return $this->executeQuery($sql, $params)->get_result()->fetch_assoc() ?: null;
    }

    public function insert(string $table, array $data): int
    {
        $keys = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $this->executeQuery("INSERT INTO $table ($keys) VALUES ($placeholders)", array_values($data));

        return $this->conn->insert_id;
    }

    /** Returns the number of changed rows. */
    public function update(string $table, array $data, string $condition, array $params = []): int
    {
        $set = implode(", ", array_map(fn($k) => "$k = ?", array_keys($data)));

        return $this->executeQuery(
            "UPDATE $table SET $set WHERE $condition",
            array_merge(array_values($data), $params)
        )->affected_rows;
    }
}
