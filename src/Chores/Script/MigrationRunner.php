<?php

namespace Chores\Script;

use LogicException;
use PDO;

final class MigrationRunner
{
    public static function run(PDO $pdo, string $dir): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS schema_migrations (
                version TEXT PRIMARY KEY,
                executed_at TIMESTAMPTZ NOT NULL DEFAULT now()
            )
        ");

        $files = glob($dir . '/*.sql');
        if (!$files) {
            throw new LogicException("No files found in '$dir'");
        }
        sort($files);

        foreach ($files as $file) {
            $version = basename($file, '.sql');

            $stmt = $pdo->prepare(
                "SELECT 1 FROM schema_migrations WHERE version = ?"
            );
            $stmt->execute([$version]);

            if ($stmt->fetchColumn()) {
                continue;
            }

            $sql = file_get_contents($file);
            if ($sql === false) {
                throw new LogicException("Unable to read '$file'");
            }

            $pdo->beginTransaction();
            try {
                $pdo->exec($sql);

                $insert = $pdo->prepare(
                    "INSERT INTO schema_migrations(version) VALUES (?)"
                );
                $insert->execute([$version]);

                $pdo->commit();
                echo "Applied migration: $version\n";
            } catch (\Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
        }
    }
}