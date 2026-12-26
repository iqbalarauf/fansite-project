<?php

namespace App\Support;

use App\Models\AboutSettings;
use App\Models\AppSettings;
use Illuminate\Support\Facades\Cache;

final class SettingBag
{
    /**
     * @return array<string, mixed>
     */
    public static function about(): array
    {
        return Cache::remember('about_settings', 3600, fn (): array => AboutSettings::query()->pluck('value', 'key')->all());
    }

    /**
     * @return array<string, mixed>
     */
    public static function app(): array
    {
        return Cache::remember('app_settings', 3600, fn (): array => AppSettings::query()->pluck('value', 'key')->all());
    }

    /**
     * Typed accessor for an app or about setting.
     *
     * @param  'app'|'about'  $bag
     */
    public static function string(string $key, string $default = '', string $bag = 'app'): string
    {
        $value = self::bag($bag)[$key] ?? null;

        return $value === null ? $default : (string) $value;
    }

    /**
     * @param  'app'|'about'  $bag
     */
    public static function bool(string $key, bool $default = false, string $bag = 'app'): bool
    {
        $value = self::bag($bag)[$key] ?? null;

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  'app'|'about'  $bag
     */
    public static function int(string $key, int $default = 0, string $bag = 'app'): int
    {
        $value = self::bag($bag)[$key] ?? null;

        return $value === null ? $default : (int) $value;
    }

    /**
     * @param  array<int|string, mixed>  $default
     * @param  'app'|'about'  $bag
     * @return array<int|string, mixed>
     */
    public static function array(string $key, array $default = [], string $bag = 'app'): array
    {
        $decoded = json_decode((string) (self::bag($bag)[$key] ?? ''), true);

        return is_array($decoded) ? $decoded : $default;
    }

    /**
     * @param  'app'|'about'  $bag
     * @return array<string, mixed>
     */
    private static function bag(string $bag): array
    {
        return $bag === 'about' ? self::about() : self::app();
    }

    /**
     * Determine whether a content feature (e.g. "news", "blog") is enabled.
     * Defaults to enabled when the setting has never been saved.
     */
    public static function featureEnabled(string $feature): bool
    {
        return self::bool($feature.'_enabled', true);
    }

    /**
     * Gallery display mode for the public page: photos, videos, or both.
     */
    public static function galleryMode(): string
    {
        $mode = (string) (self::app()['gallery_mode'] ?? 'photos');

        return in_array($mode, ['photos', 'videos', 'both'], true) ? $mode : 'photos';
    }

    /**
     * Content source for the welcome "Berita Terbaru" card: news, blog, magazines, or trivia.
     */
    public static function welcomeFeedSource(): string
    {
        $source = (string) (self::app()['welcome_feed_source'] ?? 'news');

        return in_array($source, ['news', 'blog', 'magazines', 'trivia'], true) ? $source : 'news';
    }

    /**
     * Whether the Google Sheet integration feature is enabled (default: disabled).
     */
    public static function sheetIntegrationEnabled(): bool
    {
        return self::bool('sheet_integration_enabled');
    }

    /**
     * Apakah fitur Predictor Unit Song pada Show Teater diaktifkan (default: aktif).
     */
    public static function showTeaterPredictorEnabled(): bool
    {
        return self::bool('show_teater_predictor_enabled', true);
    }

    /**
     * Link toko global untuk tombol "Belanja" merchandise.
     */
    public static function merchandiseShopUrl(): ?string
    {
        $url = trim(self::string('merchandise_shop_url'));

        return $url !== '' ? $url : null;
    }

    /**
     * Konfigurasi pop-up informasi untuk kunjungan pertama pengunjung publik.
     *
     * @return array{
     *     enabled: bool,
     *     image: string|null,
     *     title: string,
     *     description: string,
     *     button: array{label: string, url: string, external: bool}|null
     * }
     */
    public static function popupInformation(): array
    {
        $app = self::app();

        $image = trim((string) ($app['popup_information_image'] ?? ''));

        if ($image === '') {
            $image = null;
        }

        $title = trim((string) ($app['popup_information_title'] ?? ''));
        $description = trim((string) ($app['popup_information_description'] ?? ''));
        $buttonEnabled = filter_var($app['popup_information_button_enabled'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
        $buttonLabel = trim((string) ($app['popup_information_button_label'] ?? ''));
        $buttonUrl = trim((string) ($app['popup_information_button_url'] ?? ''));
        $button = null;

        if ($buttonEnabled && $buttonLabel !== '' && LinkUrl::isValid($buttonUrl)) {
            $button = [
                'label' => $buttonLabel,
                'url' => $buttonUrl,
                'external' => LinkUrl::isExternal($buttonUrl),
            ];
        }

        $enabled = filter_var($app['popup_information_enabled'] ?? 'false', FILTER_VALIDATE_BOOLEAN)
            && ($title !== '' || $description !== '' || $image !== null || $button !== null);

        return [
            'enabled' => $enabled,
            'image' => $image,
            'title' => $title,
            'description' => $description,
            'button' => $button,
        ];
    }

    /**
     * Daftar hashtag (nama + penjelasan) untuk kartu Hashtag Guide.
     *
     * @param  array<string, mixed>|null  $app
     * @return array<int, array{name: string, description: string}>
     */
    public static function hashtagGuideItems(?array $app = null): array
    {
        $app ??= self::app();
        $decoded = json_decode((string) ($app['hashtag_guide_items'] ?? ''), true);

        if (! is_array($decoded)) {
            return [];
        }

        $items = array_map(static function (mixed $item): ?array {
            if (! is_array($item)) {
                return null;
            }

            $name = trim((string) ($item['name'] ?? ''));
            $description = trim((string) ($item['description'] ?? ''));

            if ($name === '' || $description === '') {
                return null;
            }

            return ['name' => $name, 'description' => $description];
        }, $decoded);

        return array_slice(array_values(array_filter($items)), 0, 20);
    }

    /**
     * @param  array<string, mixed>  $about
     * @return array<int, array{photo: string|null, title: string, duration_from: string|null, duration_to: string|null}>
     */
    public static function kabeshaItems(array $about): array
    {
        $items = json_decode((string) ($about['kabesha_items'] ?? ''), true);

        if (is_array($items) && $items !== []) {
            return array_values(array_map(fn (array $item): array => [
                'photo' => filled($item['photo'] ?? null) ? (string) $item['photo'] : null,
                'title' => (string) ($item['title'] ?? ''),
                'duration_from' => ($item['duration_from'] ?? null) ?: null,
                'duration_to' => ($item['duration_to'] ?? null) ?: null,
            ], array_filter($items, 'is_array')));
        }

        $legacyPhotos = json_decode((string) ($about['kabesha_photos'] ?? ''), true);

        if (! is_array($legacyPhotos) || $legacyPhotos === []) {
            $legacyPhotos = filled($about['kabesha_photo'] ?? null) ? [(string) $about['kabesha_photo']] : [];
        }

        $legacyTitle = (string) ($about['kabesha_title'] ?? '');
        $legacyFrom = ($about['kabesha_duration_from'] ?? null) ?: null;
        $legacyTo = ($about['kabesha_duration_to'] ?? null) ?: null;

        return array_values(array_map(fn (string $path): array => [
            'photo' => $path,
            'title' => $legacyTitle,
            'duration_from' => $legacyFrom,
            'duration_to' => $legacyTo,
        ], array_values(array_filter(array_map('strval', is_array($legacyPhotos) ? $legacyPhotos : [])))));
    }

    /**
     * @param  array<string, mixed>  $about
     * @return array<int, array{photo: string|null, caption: string}>
     */
    public static function fanbaseGalleryItems(array $about): array
    {
        $items = json_decode((string) ($about['fanbase_gallery_items'] ?? ''), true);

        if (is_array($items) && $items !== []) {
            return array_slice(array_values(array_map(fn (array $item): array => [
                'photo' => filled($item['photo'] ?? null) ? (string) $item['photo'] : null,
                'caption' => (string) ($item['caption'] ?? ''),
            ], array_filter($items, 'is_array'))), 0, 20);
        }

        $legacy = json_decode((string) ($about['fanbase_gallery'] ?? '[]'), true);

        return array_slice(array_values(array_map(fn (string $path): array => [
            'photo' => $path,
            'caption' => '',
        ], array_values(array_filter(array_map('strval', is_array($legacy) ? $legacy : []))))), 0, 20);
    }

    /**
     * @param  array<string, mixed>  $about
     * @return array<int, array{photo: string|null, description: string}>
     */
    public static function fanbaseHistoryItems(array $about): array
    {
        $items = json_decode((string) ($about['fanbase_history_items'] ?? ''), true);

        if (! is_array($items) || $items === []) {
            return [];
        }

        return array_slice(array_values(array_map(fn (array $item): array => [
            'photo' => filled($item['photo'] ?? null) ? (string) $item['photo'] : null,
            'description' => (string) ($item['description'] ?? ''),
        ], array_filter($items, 'is_array'))), 0, 20);
    }
}
