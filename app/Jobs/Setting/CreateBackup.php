<?php

namespace App\Jobs\Setting;

use App\Abstracts\Job;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CreateBackup extends Job
{
    protected $companyId;
    protected $backupType;

    /**
     * Create a new job instance.
     *
     * @param array $request
     * @return void
     */
    public function __construct(array $request)
    {
        $this->companyId = $request['company_id'];
        $this->backupType = $request['backup_type'] ?? 'full';
    }

    /**
     * Execute the job.
     *
     * @return string The path to the created backup file.
     */
    public function handle()
    {
        $timestamp = date('Y-m-d_H-i-s');
        $backupDir = "company-{$this->companyId}";

        // Ensure backup directory exists
        if (!Storage::disk('backups')->exists($backupDir)) {
            Storage::disk('backups')->makeDirectory($backupDir);
        }

        $filename = "{$this->backupType}-backup-{$timestamp}.sql";
        $fullPath = "{$backupDir}/{$filename}";

        switch ($this->backupType) {
            case 'database':
                $this->createDatabaseBackup($fullPath);
                break;
            case 'full':
            default:
                $this->createDatabaseBackup($fullPath);
                break;
        }

        // Upload to cloud storage if enabled
        $this->uploadToCloudIfEnabled($fullPath);

        return $fullPath;
    }

    /**
     * Upload the backup to cloud storage if enabled.
     *
     * @param string $path
     * @return void
     */
    protected function uploadToCloudIfEnabled($path)
    {
        // Check if cloud upload is enabled for this company
        company($this->companyId);
        
        if (!setting('backup.cloud_enabled', false)) {
            return;
        }

        $cloudDisk = setting('backup.cloud_disk', 's3');

        try {
            $contents = Storage::disk('backups')->get($path);
            $cloudPath = "akaunting/backups/{$path}";
            Storage::disk($cloudDisk)->put($cloudPath, $contents);
        } catch (\Exception $e) {
            report($e);
        }
    }

    /**
     * Create a database backup.
     *
     * @param string $path
     * @return void
     */
    protected function createDatabaseBackup($path)
    {
        $tables = $this->getCompanyTables();
        $content = $this->getDatabaseDump($tables);

        Storage::disk('backups')->put($path, $content);
    }

    /**
     * Get tables related to the company.
     *
     * @return array
     */
    protected function getCompanyTables()
    {
        // Get all tables from the database
        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        $tables = DB::select('SHOW TABLES');
        $tableKey = "Tables_in_{$database}";

        $allTables = [];
        foreach ($tables as $table) {
            $allTables[] = $table->$tableKey;
        }

        // Tables that have company_id column - filter for this company's data
        $companyTables = [
            'accounts', 'categories', 'contacts', 'currencies', 'dashboard_widgets',
            'documents', 'document_histories', 'document_items', 'document_item_taxes',
            'document_totals', 'email_templates', 'items', 'item_taxes', 'media',
            'mediables', 'recurring', 'reports', 'settings', 'taxes', 'transactions',
            'transfers', 'widgets',
        ];

        return array_intersect($allTables, $companyTables);
    }

    /**
     * Generate SQL dump for the given tables.
     *
     * @param array $tables
     * @return string
     */
    protected function getDatabaseDump($tables)
    {
        $output = "-- Akaunting Database Backup\n";
        $output .= "-- Company ID: {$this->companyId}\n";
        $output .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
        $output .= "-- ------------------------------------------\n\n";

        $output .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $output .= $this->getTableDump($table);
        }

        $output .= "SET FOREIGN_KEY_CHECKS=1;\n";

        return $output;
    }

    /**
     * Generate SQL dump for a single table.
     *
     * @param string $table
     * @return string
     */
    protected function getTableDump($table)
    {
        $output = "-- Table: {$table}\n";
        $output .= "-- ------------------------------------------\n";

        // Get table structure
        $createTable = DB::select("SHOW CREATE TABLE `{$table}`");
        if (!empty($createTable)) {
            $output .= $createTable[0]->{'Create Table'} . ";\n\n";
        }

        // Get table data (filtered by company_id)
        $rows = DB::table($table)
            ->where('company_id', $this->companyId)
            ->get();

        if ($rows->isEmpty()) {
            $output .= "-- No data for this company\n\n";
            return $output;
        }

        // Get column names
        $columns = array_keys((array) $rows->first());
        $columnList = '`' . implode('`, `', $columns) . '`';

        foreach ($rows as $row) {
            $values = [];
            foreach ((array) $row as $value) {
                if (is_null($value)) {
                    $values[] = 'NULL';
                } else {
                    $values[] = "'" . addslashes($value) . "'";
                }
            }

            $output .= "INSERT INTO `{$table}` ({$columnList}) VALUES (" . implode(', ', $values) . ");\n";
        }

        $output .= "\n";

        return $output;
    }
}

