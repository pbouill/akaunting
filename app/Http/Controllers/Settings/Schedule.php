<?php

namespace App\Http\Controllers\Settings;

use App\Abstracts\Http\SettingController;
use Illuminate\Console\Scheduling\Schedule as LaravelSchedule;

class Schedule extends SettingController
{
    /**
     * Show the form for editing the scheduling settings.
     *
     * @return Response
     */
    public function edit()
    {
        return view('settings.schedule.edit');
    }

    /**
     * Display a listing of scheduled tasks.
     *
     * @return Response
     */
    public function index()
    {
        // Get the schedule from the kernel
        $schedule = app(LaravelSchedule::class);
        
        $events = collect($schedule->events())->map(function ($event) {
            return [
                'command' => $this->getCommandName($event->command),
                'expression' => $event->expression,
                'description' => $event->description ?? '',
                'next_run' => $this->getNextRunDate($event),
                'timezone' => $event->timezone ?? config('app.timezone'),
                'runs_in_background' => $event->runInBackground,
                'without_overlapping' => $event->withoutOverlapping,
            ];
        });

        return view('settings.schedule.index', compact('events'));
    }

    /**
     * Get the command name from the full command string.
     *
     * @param string|null $command
     * @return string
     */
    protected function getCommandName($command)
    {
        if (empty($command)) {
            return 'Closure';
        }

        // Extract the artisan command from the full shell command
        if (preg_match("/artisan['\"]?\s+([^\s]+)/", $command, $matches)) {
            return $matches[1];
        }

        return $command;
    }

    /**
     * Get the next run date for a scheduled event.
     *
     * @param \Illuminate\Console\Scheduling\Event $event
     * @return string
     */
    protected function getNextRunDate($event)
    {
        try {
            $cron = new \Cron\CronExpression($event->expression);
            $nextRun = $cron->getNextRunDate();
            return $nextRun->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            return 'Unable to calculate';
        }
    }
}
