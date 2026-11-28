<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Process;
use ZipArchive;

class BackupDatabaseEmail extends Command
{
    protected $signature = 'backup:email';
    protected $description = 'Dump the database, zip it with a password and email it';

    private const MAX_EMAIL_MB = 20;   // most mailboxes reject attachments above 20 to 25 MB
    private const KEEP_LOCAL   = 4;    // keep the last 4 zips on the server

    public function handle(): int
    {
        $to       = config('mail.admin_email');
        $password = config('services.backup.zip_password');

        if (! $to || ! $password) {
            $this->error('Set ADMIN_EMAIL and BACKUP_ZIP_PASSWORD first.');
            return self::FAILURE;
        }

        $dir = storage_path('app/backups');
        if (! is_dir($dir)) mkdir($dir, 0750, true);

        $stamp   = now()->format('Y-m-d_His');
        $sqlPath = "{$dir}/db_{$stamp}.sql";
        $zipPath = "{$dir}/db_{$stamp}.zip";
        $c       = config('database.connections.' . config('database.default'));

        // 1. Dump (password passed by environment variable, not on the command line)
        $cmd = sprintf(
            'mysqldump --single-transaction --no-tablespaces -h %s -P %s -u %s %s > %s',
            escapeshellarg($c['host']),
            escapeshellarg((string) ($c['port'] ?? 3306)),
            escapeshellarg($c['username']),
            escapeshellarg($c['database']),
            escapeshellarg($sqlPath)
        );
        Process::env(['MYSQL_PWD' => $c['password']])->run($cmd);

        if (! file_exists($sqlPath) || filesize($sqlPath) < 1024) {
            @unlink($sqlPath);
            Log::error('Weekly backup: mysqldump failed or produced an empty file.');
            $this->error('Dump failed. Check that mysqldump exists: which mysqldump');
            return self::FAILURE;
        }

        // 2. Zip with AES-256 password
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($sqlPath);
            Log::error('Weekly backup: could not create zip.');
            return self::FAILURE;
        }
        $zip->addFile($sqlPath, basename($sqlPath));
        $zip->setPassword($password);
        $zip->setEncryptionName(basename($sqlPath), ZipArchive::EM_AES_256);
        $zip->close();
        unlink($sqlPath);   // never leave the plain SQL on disk

        $sizeMb = round(filesize($zipPath) / 1048576, 2);

        // 3. Email it (or tell you it was too big)
        try {
            if ($sizeMb > self::MAX_EMAIL_MB) {
                Mail::raw(
                    "The weekly backup is {$sizeMb} MB, too large to attach.\n"
                    . "It is saved on the server at storage/app/backups/" . basename($zipPath),
                    fn ($m) => $m->to($to)->subject('Weekly DB backup: too large to email')
                );
            } else {
                Mail::raw(
                    "Weekly database backup attached ({$sizeMb} MB).\n"
                    . 'Created: ' . now()->format('d M Y H:i') . "\n"
                    . 'The zip is password protected.',
                    fn ($m) => $m->to($to)
                        ->subject('Weekly DB backup ' . now()->format('d M Y'))
                        ->attach($zipPath)
                );
            }
        } catch (\Throwable $e) {
            Log::error('Weekly backup email failed: ' . $e->getMessage());
            $this->error('Email failed: ' . $e->getMessage());
            return self::FAILURE;
        }

        // 4. Keep only the newest few copies on the server
        $files = glob($dir . '/db_*.zip');
        rsort($files);
        foreach (array_slice($files, self::KEEP_LOCAL) as $old) unlink($old);

        Log::info("Weekly backup done ({$sizeMb} MB), emailed to {$to}");
        $this->info("Backup emailed ({$sizeMb} MB).");
        return self::SUCCESS;
    }
}