<?php

namespace App\Console\Commands;

use App\Domain\Security\EncryptedBackupService;
use Illuminate\Console\Command;

class CreateEncryptedBackupCommand extends Command
{
    protected $signature = 'maxcare:backup {--retention=30 : Number of days to retain encrypted backups}';

    protected $description = 'Create an AES-256 encrypted database and private medical document backup stored outside public webroot.';

    public function handle(EncryptedBackupService $backups): int
    {
        $days = max(1, (int) $this->option('retention'));
        $manifest = $backups->createBackup($days);

        $this->info("Encrypted backup created: {$manifest['backup_id']} ({$manifest['table_count']} tables, {$manifest['document_count']} private documents, {$manifest['size_bytes']} bytes).");

        return self::SUCCESS;
    }
}
