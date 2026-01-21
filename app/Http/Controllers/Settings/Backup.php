<?php

namespace App\Http\Controllers\Settings;

use App\Abstracts\Http\Controller;
use App\Jobs\Setting\CreateBackup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class Backup extends Controller
{
    /**
     * Display a listing of the backups.
     *
     * @return Response
     */
    public function index()
    {
        $backups = $this->getBackupsList();

        return view('settings.backup.index', compact('backups'));
    }

    /**
     * Create a new backup.
     *
     * @param Request $request
     * @return Response
     */
    public function create(Request $request)
    {
        $backupType = $request->get('backup_type', 'full');

        try {
            $this->ajaxDispatch(new CreateBackup([
                'company_id' => company_id(),
                'backup_type' => $backupType,
            ]));

            $message = trans('settings.backup.messages.created');
            flash($message)->success();
        } catch (\Exception $e) {
            report($e);
            $message = trans('settings.backup.messages.error');
            flash($message)->error()->important();
        }

        return redirect()->route('settings.backup.index');
    }

    /**
     * Download a backup file.
     *
     * @param string $filename
     * @return Response
     */
    public function download($filename)
    {
        $path = $this->getBackupPath($filename);

        if (!Storage::disk('backups')->exists($path)) {
            abort(404, trans('settings.backup.messages.not_found'));
        }

        return Storage::disk('backups')->download($path);
    }

    /**
     * Delete a backup file.
     *
     * @param string $filename
     * @return Response
     */
    public function destroy($filename)
    {
        $path = $this->getBackupPath($filename);

        if (Storage::disk('backups')->exists($path)) {
            Storage::disk('backups')->delete($path);
            $message = trans('settings.backup.messages.deleted');
            flash($message)->success();
        } else {
            $message = trans('settings.backup.messages.not_found');
            flash($message)->error();
        }

        return redirect()->route('settings.backup.index');
    }

    /**
     * Update backup settings.
     *
     * @param Request $request
     * @return Response
     */
    public function settings(Request $request)
    {
        $validated = $request->validate([
            'backup_schedule' => 'required|in:disabled,daily,weekly,monthly',
            'backup_time' => 'required|date_format:H:i',
            'backup_retention' => 'required|integer|min:1|max:365',
            'backup_cloud_enabled' => 'nullable|boolean',
            'backup_cloud_disk' => 'nullable|string|in:s3',
        ]);

        // Store settings
        setting()->set('backup.schedule', $validated['backup_schedule']);
        setting()->set('backup.time', $validated['backup_time']);
        setting()->set('backup.retention', $validated['backup_retention']);
        setting()->set('backup.cloud_enabled', $validated['backup_cloud_enabled'] ?? false);
        setting()->set('backup.cloud_disk', $validated['backup_cloud_disk'] ?? 's3');
        setting()->save();

        $message = trans('messages.success.updated', ['type' => trans('settings.backup.title')]);
        flash($message)->success();

        return redirect()->route('settings.backup.index');
    }

    /**
     * Upload a backup to cloud storage.
     *
     * @param string $filename
     * @return Response
     */
    public function uploadToCloud($filename)
    {
        $localPath = $this->getBackupPath($filename);

        if (!Storage::disk('backups')->exists($localPath)) {
            $message = trans('settings.backup.messages.not_found');
            flash($message)->error();
            return redirect()->route('settings.backup.index');
        }

        $cloudDisk = setting('backup.cloud_disk', 's3');

        try {
            // Get the file contents
            $contents = Storage::disk('backups')->get($localPath);

            // Upload to cloud storage
            $cloudPath = "akaunting/backups/{$localPath}";
            Storage::disk($cloudDisk)->put($cloudPath, $contents);

            $message = trans('settings.backup.messages.uploaded');
            flash($message)->success();
        } catch (\Exception $e) {
            report($e);
            $message = trans('settings.backup.messages.upload_error');
            flash($message)->error()->important();
        }

        return redirect()->route('settings.backup.index');
    }

    /**
     * Get list of available backups.
     *
     * @return array
     */
    protected function getBackupsList()
    {
        $backups = [];
        $companyId = company_id();
        $backupDir = "company-{$companyId}";

        if (!Storage::disk('backups')->exists($backupDir)) {
            return $backups;
        }

        $files = Storage::disk('backups')->files($backupDir);

        foreach ($files as $file) {
            $filename = basename($file);
            $backups[] = [
                'filename' => $filename,
                'path' => $file,
                'size' => $this->formatBytes(Storage::disk('backups')->size($file)),
                'created_at' => date('Y-m-d H:i:s', Storage::disk('backups')->lastModified($file)),
                'type' => $this->getBackupType($filename),
            ];
        }

        // Sort by created_at descending
        usort($backups, function ($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });

        return $backups;
    }

    /**
     * Get the backup path for a given filename.
     *
     * @param string $filename
     * @return string
     */
    protected function getBackupPath($filename)
    {
        $companyId = company_id();
        return "company-{$companyId}/{$filename}";
    }

    /**
     * Determine backup type from filename.
     *
     * @param string $filename
     * @return string
     */
    protected function getBackupType($filename)
    {
        if (strpos($filename, 'full') !== false) {
            return trans('settings.backup.types.full');
        } elseif (strpos($filename, 'database') !== false) {
            return trans('settings.backup.types.database');
        } elseif (strpos($filename, 'files') !== false) {
            return trans('settings.backup.types.files');
        }

        return trans('settings.backup.types.unknown');
    }

    /**
     * Format bytes to human readable format.
     *
     * @param int $bytes
     * @param int $precision
     * @return string
     */
    protected function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}

