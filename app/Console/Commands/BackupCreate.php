<?php

namespace App\Console\Commands;

use App\Jobs\Setting\CreateBackup;
use App\Models\Common\Company;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class BackupCreate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backup:create 
                            {--company= : Company ID to backup (optional, all companies if not specified)}
                            {--type=database : Backup type (database, files, full)}
                            {--retention=30 : Number of days to retain backups}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a database backup for one or all companies';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $companyId = $this->option('company');
        $backupType = $this->option('type');
        $retentionDays = (int) $this->option('retention');

        if ($companyId) {
            $this->createBackupForCompany($companyId, $backupType);
        } else {
            $companies = Company::enabled()->cursor();

            foreach ($companies as $company) {
                $this->createBackupForCompany($company->id, $backupType);
            }
        }

        // Clean up old backups based on retention policy
        $this->cleanupOldBackups($retentionDays, $companyId);

        return Command::SUCCESS;
    }

    /**
     * Create a backup for a specific company.
     *
     * @param int $companyId
     * @param string $backupType
     * @return void
     */
    protected function createBackupForCompany($companyId, $backupType)
    {
        $this->info("Creating {$backupType} backup for company {$companyId}...");

        try {
            $job = new CreateBackup([
                'company_id' => $companyId,
                'backup_type' => $backupType,
            ]);

            $path = $job->handle();

            $this->info("Backup created: {$path}");
        } catch (\Exception $e) {
            $this->error("Error creating backup for company {$companyId}: " . $e->getMessage());
            report($e);
        }
    }

    /**
     * Clean up old backups based on retention policy.
     *
     * @param int $retentionDays
     * @param int|null $companyId
     * @return void
     */
    protected function cleanupOldBackups($retentionDays, $companyId = null)
    {
        $this->info("Cleaning up backups older than {$retentionDays} days...");

        $cutoffDate = now()->subDays($retentionDays)->timestamp;

        if ($companyId) {
            $this->cleanupCompanyBackups($companyId, $cutoffDate);
        } else {
            $companies = Company::enabled()->cursor();

            foreach ($companies as $company) {
                $this->cleanupCompanyBackups($company->id, $cutoffDate);
            }
        }
    }

    /**
     * Clean up old backups for a specific company.
     *
     * @param int $companyId
     * @param int $cutoffDate
     * @return void
     */
    protected function cleanupCompanyBackups($companyId, $cutoffDate)
    {
        $backupDir = "company-{$companyId}";

        if (!Storage::disk('backups')->exists($backupDir)) {
            return;
        }

        $files = Storage::disk('backups')->files($backupDir);

        foreach ($files as $file) {
            $lastModified = Storage::disk('backups')->lastModified($file);

            if ($lastModified < $cutoffDate) {
                Storage::disk('backups')->delete($file);
                $this->info("Deleted old backup: {$file}");
            }
        }
    }
}

