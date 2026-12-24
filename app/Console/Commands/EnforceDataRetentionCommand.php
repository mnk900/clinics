<?php

namespace App\Console\Commands;

use App\Domain\Governance\PatientPrivacyService;
use Illuminate\Console\Command;

class EnforceDataRetentionCommand extends Command
{
    protected $signature = 'maxcare:enforce-retention {--dry-run : Report expired records without purging}';

    protected $description = 'Enforce MAXCARE clinical document retention policies and purge expired password reset tokens.';

    public function handle(PatientPrivacyService $privacy): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $result = $privacy->enforceRetentionPolicies($dryRun);

        $mode = $dryRun ? '[DRY RUN] ' : '';
        $this->info("{$mode}Retention check complete: {$result['expired_documents']} expired clinical document(s), {$result['expired_reset_tokens']} expired reset token(s).");

        return self::SUCCESS;
    }
}
