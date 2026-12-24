<?php

namespace App\Console\Commands;

use App\Domain\Security\EncryptedBackupService;
use Illuminate\Console\Command;

class VerifyEncryptedBackupCommand extends Command
{
    protected $signature = 'maxcare:backup-verify {backup_id? : Optional specific backup ID to verify (defaults to latest)}';

    protected $description = 'Perform a non-destructive integrity and decryption restoration test on an encrypted MAXCARE backup.';

    public function handle(EncryptedBackupService $backups): int
    {
        $backupId = $this->argument('backup_id') ? (string) $this->argument('backup_id') : null;
        $result = $backups->verifyRestoration($backupId);

        $this->info("Restoration verification PASSED for {$result['backup_id']}: {$result['tables_verified']} tables and {$result['documents_verified']} private documents verified.");

        return self::SUCCESS;
    }
}
