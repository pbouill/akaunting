<?php

namespace App\Http\Controllers\Settings;

use App\Abstracts\Http\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class Logs extends Controller
{
    /**
     * Instantiate a new controller instance.
     */
    public function __construct()
    {
        // Only admins should be able to view logs
        $this->middleware('permission:read-admin-panel');
    }

    /**
     * Display a listing of log files.
     *
     * @return Response
     */
    public function index(Request $request)
    {
        $logPath = storage_path('logs');
        $files = File::glob($logPath . '/*.log');
        
        // Sort files by modification time, newest first
        usort($files, function ($a, $b) {
            return filemtime($b) - filemtime($a);
        });

        $logFiles = collect($files)->map(function ($file) {
            return [
                'name' => basename($file),
                'path' => $file,
                'size' => $this->formatBytes(filesize($file)),
                'modified' => date('Y-m-d H:i:s', filemtime($file)),
            ];
        });

        // Get selected log file
        $selectedFile = $request->get('file', $logFiles->first()['name'] ?? null);
        $level = $request->get('level', 'all');
        $search = $request->get('search', '');
        
        $logEntries = collect();
        if ($selectedFile) {
            $filePath = $logPath . '/' . $selectedFile;
            if (File::exists($filePath)) {
                $logEntries = $this->parseLogFile($filePath, $level, $search);
            }
        }

        $levels = ['all', 'emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

        return view('settings.logs.index', compact('logFiles', 'logEntries', 'selectedFile', 'level', 'search', 'levels'));
    }

    /**
     * Download a log file.
     *
     * @param Request $request
     * @return Response
     */
    public function download(Request $request)
    {
        $fileName = $request->get('file');
        $filePath = storage_path('logs/' . $fileName);

        if (!File::exists($filePath) || !str_ends_with($fileName, '.log')) {
            abort(404);
        }

        return response()->download($filePath);
    }

    /**
     * Clear a log file.
     *
     * @param Request $request
     * @return Response
     */
    public function clear(Request $request)
    {
        $fileName = $request->get('file');
        $filePath = storage_path('logs/' . $fileName);

        if (File::exists($filePath) && str_ends_with($fileName, '.log')) {
            File::put($filePath, '');
            flash(trans('settings.logs.cleared'))->success();
        }

        return redirect()->route('settings.logs.index', ['file' => $fileName]);
    }

    /**
     * Parse a Laravel log file.
     *
     * @param string $filePath
     * @param string $level
     * @param string $search
     * @return \Illuminate\Support\Collection
     */
    protected function parseLogFile($filePath, $level = 'all', $search = '')
    {
        $content = File::get($filePath);
        $pattern = '/\[(\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}\.?\d*\+?\d*:?\d*)\]\s+(\w+)\.(\w+):\s+(.*?)(?=\[\d{4}-\d{2}-\d{2}|$)/s';
        
        preg_match_all($pattern, $content, $matches, PREG_SET_ORDER);
        
        $entries = collect($matches)->map(function ($match) {
            return [
                'datetime' => $match[1] ?? '',
                'environment' => $match[2] ?? '',
                'level' => strtolower($match[3] ?? ''),
                'message' => trim($match[4] ?? ''),
            ];
        })->filter(function ($entry) use ($level, $search) {
            // Filter by level
            if ($level !== 'all' && $entry['level'] !== $level) {
                return false;
            }
            
            // Filter by search
            if ($search && !str_contains(strtolower($entry['message']), strtolower($search))) {
                return false;
            }
            
            return true;
        })->reverse()->values()->take(500); // Limit to last 500 entries for performance
        
        return $entries;
    }

    /**
     * Format bytes to human readable format.
     *
     * @param int $bytes
     * @return string
     */
    protected function formatBytes($bytes)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
}

