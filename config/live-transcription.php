<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Live Transcription (Speech to Text)
    |--------------------------------------------------------------------------
    |
    | Transkripsi memakai Whisper melalui library Python faster-whisper.
    | Whisper mendukung bahasa Indonesia (language code "id").
    |
    | Instalasi sekali di server:
    |   pip install faster-whisper
    |
    | Model diunduh otomatis saat pertama kali dipakai, jadi pastikan server
    | memiliki koneksi internet atau sediakan model secara lokal.
    |
    */

    'enabled' => filter_var(env('LIVE_TRANSCRIPTION_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

    'auto' => filter_var(env('LIVE_TRANSCRIPTION_AUTO', true), FILTER_VALIDATE_BOOLEAN),

    'python_binary' => env('LIVE_TRANSCRIPTION_PYTHON', 'python'),

    'script' => app_path('Support/LiveTranscription/transcribe.py'),

    'model' => env('LIVE_TRANSCRIPTION_MODEL', 'small'),

    'language' => env('LIVE_TRANSCRIPTION_LANGUAGE', 'id'),

    'device' => env('LIVE_TRANSCRIPTION_DEVICE', 'cpu'),

    'compute_type' => env('LIVE_TRANSCRIPTION_COMPUTE_TYPE', 'int8'),

    'timeout_seconds' => max(60, (int) env('LIVE_TRANSCRIPTION_TIMEOUT', 3600)),

    'max_upload_kb' => max(1, (int) env('LIVE_TRANSCRIPTION_MAX_UPLOAD_KB', 5120)),

];
