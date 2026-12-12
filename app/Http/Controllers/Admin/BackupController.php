<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BackupController extends Controller
{
    public function download(Request $request)
    {
        $user = auth()->user();
        abort_unless($user && $user->is_super_admin && is_null($user->tenant_id), 403, 'Full database backups are restricted to platform super administrators.');

        // Check mariadb-dump / mysqldump availability
        $dumpBin = trim((string) shell_exec('command -v mariadb-dump || command -v mysqldump'));
        if (empty($dumpBin)) {
            return back()->with('error', 'Database dump utility (mysqldump / mariadb-dump) is not available on this server.');
        }

        $versionInfo = strtolower((string) shell_exec(escapeshellcmd($dumpBin) . ' --version 2>&1'));
        $sslFlag = str_contains($versionInfo, 'mariadb') ? '--skip-ssl' : '--ssl-mode=DISABLED';

        $db       = config('database.connections.mysql.database');
        $host     = config('database.connections.mysql.host');
        $port     = (string) config('database.connections.mysql.port', 3306);
        $dbUser   = config('database.connections.mysql.username');
        $password = (string) config('database.connections.mysql.password');

        $filename = 'backup_' . $db . '_' . date('Y-m-d_His') . '.sql';
        $dir      = storage_path('app/backups');
        $tmpPath  = $dir . '/' . $filename;

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['file', $tmpPath, 'w'],
            2 => ['pipe', 'w'],
        ];

        $cmd = sprintf(
            '%s %s --single-transaction --quick --no-tablespaces --host=%s --port=%s --user=%s %s',
            escapeshellcmd($dumpBin),
            $sslFlag,
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($dbUser),
            escapeshellarg($db)
        );

        $env = array_merge($_ENV, $_SERVER, ['MYSQL_PWD' => $password]);
        $process = proc_open($cmd, $descriptors, $pipes, null, $env);

        if (!is_resource($process)) {
            return back()->with('error', 'Failed to start database backup process.');
        }

        fclose($pipes[0]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0 || !file_exists($tmpPath) || filesize($tmpPath) === 0) {
            @unlink($tmpPath);
            \Illuminate\Support\Facades\Log::error('Admin BackupController dump failed', [
                'exit_code' => $exitCode,
                'stderr'    => $stderr,
            ]);
            return back()->with('error', 'Backup failed. Check server permissions or DB credentials.');
        }

        return response()->download($tmpPath, $filename, [
            'Content-Type' => 'application/octet-stream',
        ])->deleteFileAfterSend(true);
    }
}
