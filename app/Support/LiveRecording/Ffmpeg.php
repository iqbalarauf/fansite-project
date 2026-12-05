<?php

namespace App\Support\LiveRecording;

use Illuminate\Support\Facades\Process;
use Throwable;

final class Ffmpeg
{
    /**
     * Verify the configured ffmpeg binary can be executed.
     *
     * Returns null when ffmpeg is available, or an actionable error message
     * that explains why it cannot be started (missing binary, wrong path,
     * missing shared library, etc.).
     */
    public function preflight(): ?string
    {
        $binary = $this->binary();

        try {
            $result = Process::timeout(15)->run([$binary, '-version']);
        } catch (Throwable $exception) {
            return "ffmpeg tidak bisa dijalankan ({$binary}): ".$this->truncate($exception->getMessage())
                .' Periksa LIVE_RECORDING_FFMPEG_PATH dan pastikan ffmpeg dapat dieksekusi.';
        }

        if ($result->successful()) {
            return null;
        }

        $detail = trim($result->errorOutput()) ?: trim($result->output());

        return "ffmpeg tidak bisa dijalankan ({$binary})"
            .($detail !== '' ? ': '.$this->truncate($detail) : '.')
            .' Periksa LIVE_RECORDING_FFMPEG_PATH dan pastikan ffmpeg dapat dieksekusi.';
    }

    /**
     * Read the last lines of an ffmpeg log to surface the real failure reason.
     */
    public function tailLog(string $logPath, int $lines = 5): ?string
    {
        if (! is_file($logPath) || ! is_readable($logPath)) {
            return null;
        }

        $content = trim((string) @file_get_contents($logPath));

        if ($content === '') {
            return null;
        }

        $tail = array_filter(
            array_slice(preg_split('/\R/', $content) ?: [], -$lines),
            fn (string $line): bool => trim($line) !== '',
        );

        return $tail === [] ? null : $this->truncate(implode("\n", $tail), 500);
    }

    /**
     * Start a detached ffmpeg process and return its PID.
     *
     * Recording is written to MPEG-TS first so a sudden stop never leaves a
     * corrupted MP4 behind. The process is detached from the scheduler command
     * and keeps running until it is signalled to stop.
     */
    public function start(string $sourceUrl, string $segmentPath, string $logPath): ?int
    {
        $result = Process::timeout(30)->run(
            PHP_OS_FAMILY === 'Windows'
                ? $this->windowsStartCommand($sourceUrl, $segmentPath, $logPath)
                : $this->startCommand($sourceUrl, $segmentPath, $logPath)
        );

        if (! $result->successful()) {
            return null;
        }

        $pid = (int) trim($result->output());

        if ($pid <= 0) {
            return null;
        }

        // A detached shell returns the PID before ffmpeg actually initializes.
        // Give it a moment so a missing binary or an invalid URL is reported as
        // a failed start instead of a healthy recording.
        usleep(300_000);

        return $this->isRunning($pid) ? $pid : null;
    }

    public function isRunning(?int $pid): bool
    {
        if ($pid === null || $pid <= 0) {
            return false;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $result = Process::timeout(10)->run(['tasklist', '/FI', 'PID eq '.$pid, '/NH']);

            return $result->successful() && preg_match('/\b'.$pid.'\b/', $result->output()) === 1;
        }

        return Process::timeout(10)->run(['kill', '-0', (string) $pid])->successful();
    }

    /**
     * Ask ffmpeg to finish gracefully. SIGINT lets it close the TS file cleanly.
     */
    public function stop(?int $pid): void
    {
        if ($pid === null || $pid <= 0) {
            return;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            Process::timeout(15)->run(['taskkill', '/PID', (string) $pid, '/T', '/F']);

            return;
        }

        Process::timeout(15)->run(['kill', '-INT', (string) $pid]);
    }

    /**
     * Remux the recorded MPEG-TS file into an MP4 without re-encoding.
     */
    public function remux(string $segmentPath, string $outputPath): bool
    {
        $result = Process::timeout((int) config('live-recording.remux_timeout', 1800))->run([
            $this->binary(),
            '-hide_banner',
            '-loglevel',
            'warning',
            '-nostdin',
            '-y',
            '-i',
            $segmentPath,
            '-c',
            'copy',
            '-movflags',
            '+faststart',
            $outputPath,
        ]);

        return $result->successful();
    }

    private function startCommand(string $sourceUrl, string $segmentPath, string $logPath): string
    {
        $binary = escapeshellarg($this->binary());
        $log = escapeshellarg($logPath);

        $arguments = ' '.implode(' ', array_map('escapeshellarg', $this->options()))
            .' -i '.escapeshellarg($sourceUrl)
            .' -c copy -f mpegts '.escapeshellarg($segmentPath);

        return 'nohup '.$binary.$arguments.' >> '.$log.' 2>&1 & echo $!';
    }

    /**
     * Launch ffmpeg detached on Windows through PowerShell.
     *
     * `start /B` never reports the PID of the spawned process, so a healthy
     * recording was treated as failed and retried on every scheduler run. It
     * also inherits the stdio pipes of the PHP process. Start-Process creates
     * an independent process, redirects its stderr to the log, and returns the
     * real ffmpeg PID.
     *
     * @return array<int, string>
     */
    private function windowsStartCommand(string $sourceUrl, string $segmentPath, string $logPath): array
    {
        $arguments = implode(' ', array_map(
            fn (string $value): string => $this->quoteArgument($value),
            $this->options(),
        ))
            .' -i '.$this->quoteArgument($sourceUrl)
            .' -c copy -f mpegts '.$this->quoteArgument($segmentPath);

        $script = '$p = Start-Process -FilePath '.$this->powershellLiteral($this->binary())
            .' -ArgumentList '.$this->powershellLiteral($arguments)
            .' -RedirectStandardError '.$this->powershellLiteral($logPath)
            .' -RedirectStandardOutput NUL -WindowStyle Hidden -PassThru; $p.Id';

        return [
            'powershell',
            '-NoProfile',
            '-NonInteractive',
            '-ExecutionPolicy',
            'Bypass',
            '-Command',
            $script,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function options(): array
    {
        $options = [
            '-hide_banner',
            '-loglevel',
            'warning',
            '-nostdin',
            '-y',
            '-reconnect',
            '1',
            '-reconnect_streamed',
            '1',
            '-reconnect_delay_max',
            '5',
        ];

        $userAgent = trim((string) config('live-recording.user_agent', ''));

        if ($userAgent !== '') {
            $options[] = '-user_agent';
            $options[] = $userAgent;
        }

        $headers = array_values(array_filter((array) config('live-recording.headers', []), 'is_string'));

        if ($headers !== []) {
            $options[] = '-headers';
            $options[] = implode("\r\n", $headers)."\r\n";
        }

        return $options;
    }

    private function quoteArgument(string $value): string
    {
        if ($value === '') {
            return '""';
        }

        if (preg_match('/[\s"]/', $value) !== 1) {
            return $value;
        }

        return '"'.str_replace('"', '\\"', $value).'"';
    }

    private function powershellLiteral(string $value): string
    {
        return "'".str_replace("'", "''", $value)."'";
    }

    private function binary(): string
    {
        $path = trim((string) config('live-recording.ffmpeg_path', 'ffmpeg'));

        return $path !== '' ? $path : 'ffmpeg';
    }

    private function truncate(string $value, int $limit = 300): string
    {
        $value = trim(preg_replace('/\s+/', ' ', $value) ?? $value);

        return mb_strlen($value) > $limit
            ? mb_substr($value, 0, $limit - 1).'…'
            : $value;
    }
}
