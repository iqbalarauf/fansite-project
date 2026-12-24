<?php

namespace App\Models;

use App\Enums\LiveTranscriptStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class LiveTranscript extends Model
{
    use HasFactory;

    protected $table = 'live_transcripts';

    protected $fillable = [
        'live_streaming_id',
        'live_recording_id',
        'source',
        'format',
        'language',
        'content',
        'segments',
        'original_filename',
        'status',
        'error_message',
        'word_count',
        'processed_at',
    ];

    protected $casts = [
        'status' => LiveTranscriptStatus::class,
        'segments' => 'array',
        'word_count' => 'integer',
        'processed_at' => 'datetime',
    ];

    public function liveStreaming(): BelongsTo
    {
        return $this->belongsTo(LiveStreaming::class, 'live_streaming_id');
    }

    public function liveRecording(): BelongsTo
    {
        return $this->belongsTo(LiveRecording::class, 'live_recording_id');
    }

    public static function countWords(?string $content): int
    {
        return (int) preg_match_all('/[\p{L}\p{N}]+/u', (string) $content);
    }

    public function snippet(?string $keyword = null, int $radius = 90): string
    {
        $content = trim((string) preg_replace('/\s+/u', ' ', (string) $this->content));

        if ($content === '') {
            return '';
        }

        $keyword = trim((string) $keyword);

        if ($keyword === '') {
            return Str::limit($content, 220);
        }

        $position = mb_stripos($content, $keyword);

        if ($position === false) {
            return Str::limit($content, 220);
        }

        $start = max(0, $position - $radius);
        $snippet = mb_substr($content, $start, ($radius * 2) + mb_strlen($keyword));

        return ($start > 0 ? '…' : '')
            .$snippet
            .($start + mb_strlen($snippet) < mb_strlen($content) ? '…' : '');
    }
}
