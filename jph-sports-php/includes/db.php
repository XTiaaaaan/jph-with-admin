<?php
// ============================================================
//  includes/db.php  –  MySQL connection via MySQLi
//  Edit DB_HOST / DB_NAME / DB_USER / DB_PASS to match your
//  XAMPP setup. Default XAMPP credentials are used below.
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'jph_sports');
define('DB_USER', 'root');
define('DB_PASS', '');       // XAMPP default: empty password
define('DB_CHARSET', 'utf8mb4');

function db_connect(): mysqli {
    static $conn = null;
    if ($conn !== null) return $conn;

    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        // Show a friendly error instead of crashing
        die('<div style="font-family:sans-serif;padding:30px;color:#c00;">
             <strong>Database connection failed.</strong><br>
             Please make sure XAMPP MySQL is running and the database
             <em>' . DB_NAME . '</em> exists.<br>
             Error: ' . htmlspecialchars($conn->connect_error) . '
             </div>');
    }

    $conn->set_charset(DB_CHARSET);
    return $conn;
}

// Convenience alias
function db(): mysqli {
    return db_connect();
}
