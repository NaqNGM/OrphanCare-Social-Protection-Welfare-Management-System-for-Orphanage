<?php

require_once __DIR__ . '/../components/connect.php';


try {

    // Create migration tracking table if it doesn't exist
    $conn->exec("
    CREATE TABLE IF NOT EXISTS database_migrations (
        migration_id INT AUTO_INCREMENT PRIMARY KEY,
        migration_name VARCHAR(255) NOT NULL UNIQUE,
        description TEXT,
        executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");
    // Get all SQL migration files
    $migrationFiles = glob(__DIR__ . '/migrations/*.sql');

    sort($migrationFiles);

    if (empty($migrationFiles)) {
        echo "No migration files found.";
        exit;
    }

    foreach ($migrationFiles as $migrationPath) {

        try {
            $migrationFile = basename($migrationPath);

            // Check whether this migration has already been executed
            $checkSql = "SELECT COUNT(*) FROM database_migrations WHERE migration_name = ?";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->execute([$migrationFile]);

            if ($checkStmt->fetchColumn() > 0) {
                echo "$migrationFile has already been executed.<br>";
                continue;
            }

            // Read SQL commands from migration file
            $sql = file_get_contents($migrationPath);

            if ($sql === false || trim($sql) === '') {
                throw new Exception("Unable to read migration file: " . $migrationFile);
            }

            // Execute migration
            $conn->exec($sql);

            // Record successful migration
            $insertSql = "INSERT INTO database_migrations (migration_name, description)
                VALUES (?, ?)";

            $insertStmt = $conn->prepare($insertSql);

            $insertStmt->execute([
                $migrationFile,
                'Database structure updated'
            ]);

            echo "$migrationFile migrated successfully!<br>";
        } catch (PDOException $e) {

            echo "Failed to migrate $migrationFile: " . $e->getMessage() . "<br>";
        } catch (Exception $e) {

            echo "Error processing $migrationFile: " . $e->getMessage() . "<br>";
        }
    }
} catch (PDOException $e) {

    echo "Database migration failed: " . $e->getMessage();
} catch (Exception $e) {

    echo "Error: " . $e->getMessage();
}
