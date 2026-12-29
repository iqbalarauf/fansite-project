<?php

namespace App\Models;

use App\Support\Timezone;
use Database\Factories\MessageBoardMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

#[Fillable(['name', 'message', 'color'])]
class MessageBoardMessage extends Model
{
    /** @use HasFactory<MessageBoardMessageFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    public static function colorOptions(): array
    {
        return [
            'yellow' => 'Kuning',
            'pink' => 'Merah Muda',
            'blue' => 'Biru',
            'green' => 'Hijau',
            'orange' => 'Oranye',
            'purple' => 'Ungu',
        ];
    }

    public static function sanitizeName(?string $value): string
    {
        $value = str_replace(["\r", "\n", "\t"], ' ', (string) $value);
        $value = strip_tags($value);
        $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? $value;
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value);
    }

    public static function sanitizeMessage(?string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", (string) $value);
        $value = strip_tags($value);
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', $value) ?? $value;
        $value = preg_replace('/[ \t]+\n/u', "\n", $value) ?? $value;
        $value = preg_replace('/\n{3,}/u', "\n\n", $value) ?? $value;

        return trim($value);
    }

    /**
     * @return Attribute<string, string>
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            set: static fn (?string $value): string => self::sanitizeName($value),
        );
    }

    /**
     * @return Attribute<string, string>
     */
    protected function message(): Attribute
    {
        return Attribute::make(
            set: static fn (?string $value): string => self::sanitizeMessage($value),
        );
    }

    /**
     * @return Attribute<string, string>
     */
    protected function color(): Attribute
    {
        return Attribute::make(
            set: static fn (?string $value): string => array_key_exists((string) $value, self::colorOptions())
                ? (string) $value
                : 'yellow',
        );
    }

    /**
     * @return Attribute<Carbon|null, never>
     */
    protected function createdAt(): Attribute
    {
        return Attribute::make(
            get: static fn (mixed $value): ?Carbon => Timezone::toLocal($value),
        );
    }

    /**
     * @return Attribute<Carbon|null, never>
     */
    protected function updatedAt(): Attribute
    {
        return Attribute::make(
            get: static fn (mixed $value): ?Carbon => Timezone::toLocal($value),
        );
    }
}
