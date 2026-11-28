<?php

namespace App\Console\Commands;

use App\Models\SmsLog;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SendSmsDailyReport extends Command
{
    protected $signature = 'sms:daily-report {--date= : Report for this date (Y-m-d), default today}';
    protected $description = 'Email a detailed daily report of SMS sent, skipped and failed, by route';

    public function handle(): int
    {
        $to = config('mail.admin_email');
        if (! $to) {
            $this->error('ADMIN_EMAIL is not set.');
            return self::FAILURE;
        }

        $date = $this->option('date') ? Carbon::parse($this->option('date')) : today();
        $cost = (float) config('services.hostpinnacle.cost_per_sms', 0.20);

        // One entry per collection. If any attempt succeeded it counts as sent,
        // even when earlier attempts failed.
        $rows = SmsLog::whereNotNull('collection_id')
            ->whereDate('created_at', $date)
            ->orderBy('id')->get()
            ->groupBy('collection_id')
            ->map(function ($attempts) {
                $sent   = $attempts->firstWhere('status', 'sent');
                $last   = $attempts->last();
                $status = $sent ? 'sent' : ($last->status === 'skipped' ? 'skipped' : 'failed');

                return [
                    'route'    => $last->route_name ?: 'No route',
                    'farmer'   => $last->farmer_name,
                    'farmer_id'=> $last->farmer_id,
                    'phone'    => $this->mask($last->phone),
                    'status'   => $status,
                    'tries'    => $attempts->where('status', '!=', 'skipped')->count(),
                    'reason'   => $sent ? null : Str::limit((string) $last->response, 120),
                    'parts'    => $sent ? $this->parts($sent->message) : 0,
                ];
            })->values();

        $byRoute = $rows->groupBy('route')->map(fn ($g) => [
            'total'   => $g->count(),
            'sent'    => $g->where('status', 'sent')->count(),
            'failed'  => $g->where('status', 'failed')->count(),
            'skipped' => $g->where('status', 'skipped')->count(),
        ])->sortKeys();

        $parts = $rows->sum('parts');

        $data = [
            'date'     => $date->format('l d M Y'),
            'total'    => $rows->count(),
            'sent'     => $rows->where('status', 'sent')->count(),
            'failed'   => $rows->where('status', 'failed')->count(),
            'skipped'  => $rows->where('status', 'skipped')->count(),
            'parts'    => $parts,
            'cost'     => $parts * $cost,
            'byRoute'  => $byRoute,
            'failedRows'  => $rows->where('status', 'failed')->values(),
            'skippedRows' => $rows->where('status', 'skipped')->values(),
            'waiting'     => DB::table('jobs')->count(),
            'deadJobs'    => DB::table('failed_jobs')->whereDate('failed_at', $date)->count(),
        ];

        $subject = "SMS report {$date->format('d/m/Y')}: {$data['sent']} sent, "
                 . "{$data['failed']} failed, {$data['skipped']} skipped";

        Mail::send('emails.sms-daily-report', $data, fn ($m) => $m->to($to)->subject($subject));

        $this->info($subject);
        return self::SUCCESS;
    }

    private function mask(?string $phone): string
    {
        $d = preg_replace('/\D/', '', (string) $phone);
        return strlen($d) >= 8 ? substr($d, 0, 4) . '***' . substr($d, -3) : '-';
    }

    // One part up to 160 characters, then 153 per part.
    private function parts(string $message): int
    {
        $len = strlen($message);
        return $len <= 160 ? 1 : (int) ceil($len / 153);
    }
}