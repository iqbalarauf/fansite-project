<?php

namespace App\Support\LiveTranscription;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;

final class Transcriber
{
    /**
     * @return array{text: string, segments: array<int, array{start: float|null, end: float|null, text: string}>, language: string}
     */
    public function transcribe(string $audioPath, string $language = 'id'): array
    {
        if (! filter_var(config('live-transcription.enabled', true), FILTER_VALIDATE_BOOLEAN)) {
            throw new RuntimeException('Fitur transkripsi sedang dinonaktifkan.');
        }

        if (! is_file($audioPath) || ! is_readable($audioPath)) {
            throw new RuntimeException('Berkas rekaman tidak ditemukan atau tidak dapat dibaca.');
        }

        $script = (string) config('live-transcription.script', app_path('Support/LiveTranscription/transcribe.py'));

        if (! is_file($script)) {
            throw new RuntimeException('Script transkripsi tidak ditemukan.');
        }

        $timeout = max(60, (int) config('live-transcription.timeout_seconds', 3600));

        $result = Process::timeout($timeout)->run([
            (string) config('live-transcription.python_binary', 'python'),
            $script,
            '--audio',
            $audioPath,
            '--model',
            (string) config('live-transcription.model', 'small'),
            '--language',
            $language !== '' ? $language : (string) config('live-transcription.language', 'id'),
            '--device',
            (string) config('live-transcription.device', 'cpu'),
            '--compute-type',
            (string) config('live-transcription.compute_type', 'int8'),
        ]);

        if (! $result->successful()) {
            $detail = trim($result->errorOutput()) ?: trim($result->output());
            $detail = $detail !== '' ? Str::limit($detail, 350) : 'proses keluar dengan kode '.$result->exitCode();

            throw new RuntimeException('Transkripsi gagal: '.$detail);
        }

        $payload = json_decode(trim($result->output()), true);

        if (! is_array($payload) || ! is_string($payload['text'] ?? null)) {
            throw new RuntimeException('Hasil transkripsi tidak valid.');
        }

        $segments = [];

        foreach (($payload['segments'] ?? []) as $segment) {
            if (! is_array($segment) || ! is_string($segment['text'] ?? null)) {
                continue;
            }

            $text = trim($segment['text']);

            if ($text === '') {
                continue;
            }

            $segments[] = [
                'start' => is_numeric($segment['start'] ?? null) ? round((float) $segment['start'], 3) : null,
                'end' => is_numeric($segment['end'] ?? null) ? round((float) $segment['end'], 3) : null,
                'text' => $text,
            ];
        }

        $text = trim($payload['text']);

        if ($text === '' && $segments !== []) {
            $text = implode("\n", array_column($segments, 'text'));
        }

        return [
            'text' => $text,
            'segments' => $segments,
            'language' => is_string($payload['language'] ?? null) && $payload['language'] !== ''
                ? $payload['language']
                : $language,
        ];
    }
}
