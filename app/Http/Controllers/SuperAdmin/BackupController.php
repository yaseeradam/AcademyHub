<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class BackupController extends Controller
{
    public function download(Request $request)
    {
        abort_unless(auth()->user()?->is_super_admin, 403);

        $dumpBin = trim((string) shell_exec('command -v mysqldump || command -v mariadb-dump'));
        if (empty($dumpBin)) {
            return back()->with('error', 'Database dump utility (mysqldump / mariadb-dump) is not available on this server.');
        }

        $db       = config('database.connections.mysql.database');
        $host     = config('database.connections.mysql.host');
        $port     = (string) config('database.connections.mysql.port', 3306);
        $user     = config('database.connections.mysql.username');
        $password = (string) config('database.connections.mysql.password');

        $filename = 'superadmin_backup_' . date('Y-m-d_His') . '.sql';
        $dir      = storage_path('app/backups/superadmin');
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
            '%s --single-transaction --quick --host=%s --port=%s --user=%s %s',
            escapeshellcmd($dumpBin),
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($user),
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
            \Illuminate\Support\Facades\Log::error('SuperAdmin DB backup failed', [
                'exit_code' => $exitCode,
                'stderr'    => $stderr,
            ]);
            return back()->with('error', 'Backup failed. Check server permissions or DB credentials.');
        }

        \App\Models\AuditLog::create([
            'user_id'  => auth()->id() ?? 1,
            'action'   => 'platform_backup_downloaded',
            'model'    => 'System',
            'model_id' => 0,
            'changes'  => json_encode(['filename' => $filename]),
        ]);

        return response()->download($tmpPath, $filename, [
            'Content-Type' => 'application/octet-stream',
        ])->deleteFileAfterSend(true);
    }
}
