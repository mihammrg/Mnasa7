<?php
declare(strict_types=1);

/**
 * Ensures schema supports admin workflow statuses (idempotent).
 */
function runMigrations(PDO $pdo): void
{
    try {
        $pdo->exec("ALTER TABLE donations MODIFY COLUMN status VARCHAR(32) NOT NULL DEFAULT 'pending_receipt'");
    } catch (Throwable $e) {
        // table may not exist yet
    }
    try {
        $pdo->exec("ALTER TABLE efforts MODIFY COLUMN status VARCHAR(32) NOT NULL DEFAULT 'pending_approval'");
    } catch (Throwable $e) {
    }
    try {
        $pdo->exec("ALTER TABLE reports MODIFY COLUMN status VARCHAR(32) NOT NULL DEFAULT 'pending'");
    } catch (Throwable $e) {
    }

    try {
        $pdo->exec("UPDATE donations SET status = 'pending_receipt' WHERE status IN ('pending','rejected')");
        $pdo->exec("UPDATE donations SET status = 'received' WHERE status = 'accepted'");
    } catch (Throwable $e) {
    }
    try {
        $pdo->exec("UPDATE efforts SET status = 'pending_approval' WHERE status IN ('pending','rejected','pending_receipt')");
        $pdo->exec("UPDATE efforts SET status = 'approved' WHERE status IN ('accepted','received')");
    } catch (Throwable $e) {
    }

    try {
        $pdo->exec("ALTER TABLE projects ADD COLUMN project_date DATE NULL");
    } catch (Throwable $e) {
        // column may already exist
    }
}
