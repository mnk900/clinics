<?php

namespace App\Domain\Security;

use App\Domain\Governance\AuditLogger;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Automated Encrypted Database & Private Medical Document Backup Service.
 *
 * Stores encrypted backups strictly inside private non-web storage (`storage/app/private/backups/`),
 * enforces retention pruning, and supports non-destructive cryptographic restoration verification.
 */
class EncryptedBackupService
{
    public const BACKUP_DIR = 'backups';

    /**
     * Create an encrypted backup bundle containing database snapshot + private medical vault files.
     *
     * @return array<string, mixed>
     */
    public function createBackup(int $retentionDays = 30): array
    {
        $backupId = 'maxcare-backup-' . now()->format('Ymd-His') . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
        $disk = Storage::disk('local');

        $dbSnapshot = $this->captureDatabaseSnapshot();
        $documentBundle = $this->capturePrivateDocuments();

        $payload = [
            'backup_id' => $backupId,
            'created_at' => now()->toIso8601String(),
            'app_env' => config('app.env'),
            'db_driver' => DB::connection()->getDriverName(),
            'database' => $dbSnapshot,
            'private_documents' => $documentBundle,
        ];

        $plainJson = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($plainJson === false) {
            throw new RuntimeException('Failed to serialize backup payload.');
        }

        $compressed = function_exists('gzencode') ? gzencode($plainJson, 6) : $plainJson;
        $encrypted = Crypt::encryptString(base64_encode((string) $compressed));

        $bundlePath = self::BACKUP_DIR . '/' . $backupId . '.mcbackup.enc';
        $manifestPath = self::BACKUP_DIR . '/' . $backupId . '.manifest.json';

        $disk->put($bundlePath, $encrypted);

        $manifest = [
            'backup_id' => $backupId,
            'created_at' => now()->toIso8601String(),
            'expires_at' => now()->addDays(max(1, $retentionDays))->toIso8601String(),
            'bundle_path' => $bundlePath,
            'encrypted' => true,
            'cipher' => config('app.cipher', 'AES-256-CBC'),
            'compressed' => function_exists('gzencode'),
            'size_bytes' => strlen($encrypted),
            'sha256_checksum' => hash('sha256', $encrypted),
            'table_count' => count($dbSnapshot['tables']),
            'document_count' => count($documentBundle),
        ];

        $disk->put($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $pruned = $this->pruneExpiredBackups($retentionDays);

        AuditLogger::record('backup_created', null, null, [
            'backup_id' => $backupId,
            'table_count' => $manifest['table_count'],
            'document_count' => $manifest['document_count'],
            'size_bytes' => $manifest['size_bytes'],
            'pruned_old_backups' => $pruned,
        ]);

        return $manifest;
    }

    /**
     * Perform a non-destructive cryptographic & structural restoration verification test.
     *
     * @return array<string, mixed>
     */
    public function verifyRestoration(?string $backupId = null): array
    {
        $disk = Storage::disk('local');
        $manifestPath = $this->resolveManifestPath($backupId);
        if (! $manifestPath || ! $disk->exists($manifestPath)) {
            throw new RuntimeException('No encrypted backup manifest found to verify.');
        }

        $manifest = json_decode((string) $disk->get($manifestPath), true);
        if (! is_array($manifest) || empty($manifest['bundle_path'])) {
            throw new RuntimeException('Invalid backup manifest format.');
        }

        $bundlePath = $manifest['bundle_path'];
        if (! $disk->exists($bundlePath)) {
            throw new RuntimeException("Backup bundle missing at {$bundlePath}.");
        }

        $encrypted = (string) $disk->get($bundlePath);
        $actualChecksum = hash('sha256', $encrypted);
        if (! hash_equals((string) ($manifest['sha256_checksum'] ?? ''), $actualChecksum)) {
            throw new RuntimeException('Backup SHA-256 integrity checksum mismatch — possible corruption or tampering.');
        }

        $decryptedB64 = Crypt::decryptString($encrypted);
        $rawBinary = base64_decode($decryptedB64, true);
        if ($rawBinary === false) {
            throw new RuntimeException('Failed to base64-decode decrypted backup stream.');
        }

        $plainJson = ! empty($manifest['compressed']) && function_exists('gzdecode')
            ? @gzdecode($rawBinary)
            : $rawBinary;

        $restored = json_decode((string) $plainJson, true);
        if (! is_array($restored) || empty($restored['database']['tables'])) {
            throw new RuntimeException('Decrypted backup payload failed structural verification.');
        }

        // Validate every backed-up private document entry has intact SHA-256 & base64 payload
        $verifiedDocs = 0;
        foreach (($restored['private_documents'] ?? []) as $docEntry) {
            $bytes = base64_decode((string) ($docEntry['content_b64'] ?? ''), true);
            if ($bytes === false || ! hash_equals((string) ($docEntry['sha256'] ?? ''), hash('sha256', $bytes))) {
                throw new RuntimeException('Private document entry failed integrity check during restoration test.');
            }
            $verifiedDocs++;
        }

        $result = [
            'verified' => true,
            'backup_id' => $restored['backup_id'],
            'checksum_valid' => true,
            'tables_verified' => count($restored['database']['tables']),
            'documents_verified' => $verifiedDocs,
            'verified_at' => now()->toIso8601String(),
        ];

        AuditLogger::record('backup_restoration_verified', null, null, $result);

        return $result;
    }

    /**
     * Prune expired encrypted backups beyond retention period.
     */
    public function pruneExpiredBackups(int $retentionDays = 30): int
    {
        $disk = Storage::disk('local');
        if (! $disk->exists(self::BACKUP_DIR)) {
            return 0;
        }

        $pruned = 0;
        $cutoff = now()->subDays(max(1, $retentionDays));

        foreach ($disk->files(self::BACKUP_DIR) as $file) {
            if (! str_ends_with($file, '.manifest.json')) {
                continue;
            }
            $manifest = json_decode((string) $disk->get($file), true);
            $expiresAt = isset($manifest['expires_at']) ? \Carbon\Carbon::parse($manifest['expires_at']) : null;
            $createdAt = isset($manifest['created_at']) ? \Carbon\Carbon::parse($manifest['created_at']) : null;

            if (($expiresAt && $expiresAt->isPast()) || ($createdAt && $createdAt->lt($cutoff))) {
                if (! empty($manifest['bundle_path']) && $disk->exists($manifest['bundle_path'])) {
                    $disk->delete($manifest['bundle_path']);
                }
                $disk->delete($file);
                $pruned++;
            }
        }

        return $pruned;
    }

    private function resolveManifestPath(?string $backupId): ?string
    {
        $disk = Storage::disk('local');
        if ($backupId) {
            $safe = preg_replace('/[^A-Za-z0-9._-]/', '', $backupId);

            return self::BACKUP_DIR . '/' . $safe . '.manifest.json';
        }

        $manifests = array_values(array_filter(
            $disk->files(self::BACKUP_DIR),
            fn (string $f) => str_ends_with($f, '.manifest.json')
        ));
        rsort($manifests);

        return $manifests[0] ?? null;
    }

    /**
     * Capture portable database snapshot across all application tables.
     *
     * @return array{tables: array<string, array{row_count: int, rows: array<int, array<string, mixed>>}>}
     */
    private function captureDatabaseSnapshot(): array
    {
        $tables = [];
        $driver = DB::connection()->getDriverName();

        $tableNames = match ($driver) {
            'sqlite' => collect(DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"))->pluck('name')->all(),
            'mysql', 'mariadb' => collect(DB::select('SHOW TABLES'))->map(fn ($row) => array_values((array) $row)[0])->all(),
            default => Schema::getTableListing(),
        };

        foreach ($tableNames as $table) {
            if (in_array($table, ['sessions', 'cache', 'cache_locks'], true)) {
                continue; // Transient ephemeral state excluded from backup snapshot
            }
            $rows = DB::table($table)->get()->map(fn ($r) => (array) $r)->all();
            $tables[$table] = [
                'row_count' => count($rows),
                'rows' => $rows,
            ];
        }

        return ['tables' => $tables];
    }

    /**
     * Capture encrypted private clinical vault & raw transformation originals.
     *
     * @return array<int, array{path: string, sha256: string, content_b64: string}>
     */
    private function capturePrivateDocuments(): array
    {
        $disk = Storage::disk('local');
        $entries = [];

        foreach (['vault', 'transformations'] as $dir) {
            if (! $disk->exists($dir)) {
                continue;
            }
            foreach ($disk->allFiles($dir) as $filePath) {
                $bytes = (string) $disk->get($filePath);
                $entries[] = [
                    'path' => $filePath,
                    'sha256' => hash('sha256', $bytes),
                    'content_b64' => base64_encode($bytes),
                ];
            }
        }

        return $entries;
    }
}
