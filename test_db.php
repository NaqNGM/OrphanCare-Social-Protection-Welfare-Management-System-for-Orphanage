<?php
require_once __DIR__ . '/components/connect.php';

if (isset($conn)) {
    echo "Connected to database!<br><br>";

    $tables = $conn->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables found (" . count($tables) . "):<br>";
    foreach ($tables as $table) {
        echo "- " . htmlspecialchars($table) . "<br>";
    }
}
