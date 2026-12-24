<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LiveStreaming extends Model
{
    use HasFactory;

    protected $table = 'live_streaming';

    protected $fillable = [
        'live_id',
        'platform',
        'live_date',
        'start_time',
        'end_time',
        'duration',
        'max_viewers',
        'comment_count',
        'gift_count',
        'total_gold',
        'youtube_url',
        'gifts',
        'top_senders',
        'additional_info',
    ];

    protected $casts = [
        'live_date' => 'date',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'max_viewers' => 'integer',
        'comment_count' => 'integer',
        'gift_count' => 'integer',
        'total_gold' => 'integer',
        'gifts' => 'array',
        'top_senders' => 'array',
    ];

    /**
     * Transkrip live (upload manual atau hasil speech-to-text).
     */
    public function transcript(): HasOne
    {
        return $this->hasOne(LiveTranscript::class, 'live_streaming_id');
    }

    /**
     * Payload ringkas untuk modal jadwal (Informasi Sesi tanpa daftar gift/gifter).
     *
     * @return array<string, mixed>
     */
    public function sessionDetailPayload(): array
    {
        return [
            'platform' => $this->platform,
            'live_date' => $this->live_date?->translatedFormat('d F Y'),
            'start_time' => $this->start_time?->translatedFormat('d F Y, H:i'),
            'end_time' => $this->end_time?->translatedFormat('d F Y, H:i'),
            'duration' => $this->duration,
            'max_viewers' => $this->max_viewers,
            'comment_count' => $this->comment_count,
            'gift_count' => $this->gift_count,
            'total_gold' => $this->total_gold,
        ];
    }

    /**
     * Payload detail untuk modal (dipakai dashboard).
     *
     * @return array<string, mixed>
     */
    public function detailPayload(): array
    {
        return [
            ...$this->sessionDetailPayload(),
            'gifts' => $this->gifts ?? [],
            'top_senders' => $this->top_senders ?? [],
        ];
    }
}
