<?php

namespace App\Support;

/**
 * Registry tunggal untuk opsi Statistic Card / blok statistic.
 *
 * Sumber kebenaran untuk: opsi dropdown page builder, dialog rich-text editor,
 * validasi metric, dan flag field (tanggal/setlist/unit song/platform/list).
 */
final class StatisticMetric
{
    public const DEFAULT = 'show_teater_all_setlist';

    /**
     * Metric lama yang tetap diterima (backward compatibility) namun tidak
     * ditampilkan lagi di dropdown.
     *
     * @var array<int, string>
     */
    public const LEGACY = ['show_teater_all'];

    /**
     * @return array<int, array{key: string, label: string, editor: bool, metrics: array<int, array{value: string, label: string}>}>
     */
    public static function groups(): array
    {
        return [
            [
                'key' => 'show',
                'label' => 'Show Teater',
                'editor' => true,
                'metrics' => [
                    ['value' => 'show_teater_setlist', 'label' => 'Jumlah Show berdasarkan Setlist'],
                    ['value' => 'show_teater_date_range', 'label' => 'Jumlah Show berdasarkan Rentang Tanggal'],
                    ['value' => 'show_teater_all_setlist', 'label' => 'Jumlah Show yang Memiliki Setlist'],
                    ['value' => 'show_teater_setlist_count_date_range', 'label' => 'Jumlah Setlist Berbeda pada Rentang Tanggal'],
                    ['value' => 'show_teater_setlist_date_range', 'label' => 'Jumlah Show berdasarkan Setlist dan Rentang Tanggal'],
                    ['value' => 'show_teater_active_setlist_count', 'label' => 'Jumlah Setlist Aktif'],
                    ['value' => 'show_teater_active_setlist_list', 'label' => 'Daftar Setlist Aktif'],
                    ['value' => 'show_teater_all_setlist_list', 'label' => 'Daftar Semua Setlist'],
                    ['value' => 'show_teater_all_setlist_list_count', 'label' => 'Daftar Semua Setlist beserta Jumlah Show'],
                    ['value' => 'show_teater_show_list_date_range', 'label' => 'Daftar Show Teater pada Rentang Tanggal'],
                    ['value' => 'show_teater_setlist_list_date_range', 'label' => 'Daftar Setlist pada Rentang Tanggal'],
                    ['value' => 'show_teater_show_list_setlist_date_range', 'label' => 'Daftar Show Teater berdasarkan Setlist dan Rentang Tanggal'],
                ],
            ],
            [
                'key' => 'unit',
                'label' => 'Unit Song',
                'editor' => true,
                'metrics' => [
                    ['value' => 'unit_song_all', 'label' => 'Jumlah Show dengan Unit Song'],
                    ['value' => 'unit_song_date_range', 'label' => 'Jumlah Show dengan Unit Song pada Rentang Tanggal'],
                    ['value' => 'unit_song_setlist', 'label' => 'Jumlah Show dengan Unit Song berdasarkan Setlist'],
                    ['value' => 'unit_song_setlist_date_range', 'label' => 'Jumlah Show dengan Unit Song berdasarkan Setlist dan Rentang Tanggal'],
                    ['value' => 'unit_song_unit_song', 'label' => 'Jumlah Show berdasarkan Unit Song'],
                    ['value' => 'unit_song_active_count', 'label' => 'Jumlah Unit Song Aktif'],
                    ['value' => 'unit_song_active_list', 'label' => 'Daftar Unit Song Aktif'],
                    ['value' => 'unit_song_all_list', 'label' => 'Daftar Semua Unit Song'],
                    ['value' => 'unit_song_all_list_count', 'label' => 'Daftar Semua Unit Song beserta Jumlah Show'],
                    ['value' => 'unit_song_show_list_date_range', 'label' => 'Daftar Show Teater dan Unit Song pada Rentang Tanggal'],
                    ['value' => 'unit_song_list_date_range', 'label' => 'Daftar Unit Song pada Rentang Tanggal'],
                    ['value' => 'unit_song_list_setlist_date_range', 'label' => 'Daftar Unit Song berdasarkan Setlist dan Rentang Tanggal'],
                ],
            ],
            [
                'key' => 'center',
                'label' => 'Center US',
                'editor' => true,
                'metrics' => [
                    ['value' => 'center_unit_song_all', 'label' => 'Jumlah Seluruh Center US'],
                    ['value' => 'center_unit_song_unit_song', 'label' => 'Jumlah Center US berdasarkan Unit Song'],
                    ['value' => 'center_unit_song_unit_song_date_range', 'label' => 'Jumlah Center US berdasarkan Unit Song dan Rentang Tanggal'],
                    ['value' => 'center_unit_song_setlist', 'label' => 'Jumlah Center US berdasarkan Setlist'],
                    ['value' => 'center_unit_song_setlist_date_range', 'label' => 'Jumlah Center US berdasarkan Setlist dan Rentang Tanggal'],
                    ['value' => 'center_unit_song_date_range', 'label' => 'Jumlah Center US pada Rentang Tanggal'],
                ],
            ],
            [
                'key' => 'global',
                'label' => 'Global Center',
                'editor' => true,
                'metrics' => [
                    ['value' => 'global_center_all', 'label' => 'Jumlah Seluruh Global Center'],
                    ['value' => 'global_center_date_range', 'label' => 'Jumlah Global Center pada Rentang Tanggal'],
                    ['value' => 'global_center_setlist', 'label' => 'Jumlah Global Center berdasarkan Setlist'],
                    ['value' => 'global_center_setlist_date_range', 'label' => 'Jumlah Global Center berdasarkan Setlist dan Rentang Tanggal'],
                ],
            ],
            [
                'key' => 'live',
                'label' => 'Live Streaming',
                'editor' => true,
                'metrics' => [
                    ['value' => 'live_streaming_time', 'label' => 'Jumlah Live Streaming pada Rentang Tanggal'],
                    ['value' => 'live_streaming_row', 'label' => 'Jumlah Seluruh Data Live Streaming'],
                    ['value' => 'live_streaming_platform', 'label' => 'Jumlah Live Streaming berdasarkan Platform'],
                    ['value' => 'live_streaming_platform_date_range', 'label' => 'Jumlah Live Streaming berdasarkan Platform dan Rentang Tanggal'],
                    ['value' => 'live_streaming_duration_date_range', 'label' => 'Total Durasi Live Streaming (Menit) pada Rentang Tanggal'],
                ],
            ],
        ];
    }

    /**
     * Grup untuk dialog rich-text editor.
     *
     * @return array<int, array{key: string, label: string, editor: bool, metrics: array<int, array{value: string, label: string}>}>
     */
    public static function editorGroups(): array
    {
        return array_values(array_filter(self::groups(), fn (array $group): bool => $group['editor']));
    }

    /**
     * Flag field yang dipakai untuk mengetik metric.
     *
     * @return array{value: string, label: string, group: string, date: bool, setlist: bool, unit_song: bool, platform: bool, list: bool}
     */
    public static function config(string $value): array
    {
        foreach (self::groups() as $group) {
            foreach ($group['metrics'] as $metric) {
                if ($metric['value'] === $value) {
                    return [
                        'value' => $value,
                        'label' => $metric['label'],
                        'group' => $group['key'],
                        'date' => in_array($value, self::dateMetrics(), true),
                        'setlist' => in_array($value, self::setlistMetrics(), true),
                        'unit_song' => in_array($value, self::unitSongMetrics(), true),
                        'platform' => in_array($value, self::platformMetrics(), true),
                        'list' => in_array($value, self::listMetrics(), true),
                    ];
                }
            }
        }

        return self::config(self::DEFAULT);
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        $values = [];

        foreach (self::groups() as $group) {
            foreach ($group['metrics'] as $metric) {
                $values[] = $metric['value'];
            }
        }

        return array_values(array_unique(array_merge($values, self::LEGACY)));
    }

    /**
     * @return array<int, string>
     */
    public static function dateMetrics(): array
    {
        return [
            'show_teater_date_range',
            'show_teater_setlist_count_date_range',
            'show_teater_setlist_date_range',
            'show_teater_show_list_date_range',
            'show_teater_setlist_list_date_range',
            'show_teater_show_list_setlist_date_range',
            'unit_song_date_range',
            'unit_song_setlist_date_range',
            'unit_song_show_list_date_range',
            'unit_song_list_date_range',
            'unit_song_list_setlist_date_range',
            'center_unit_song_date_range',
            'center_unit_song_unit_song_date_range',
            'center_unit_song_setlist_date_range',
            'global_center_date_range',
            'global_center_setlist_date_range',
            'live_streaming_time',
            'live_streaming_platform_date_range',
            'live_streaming_duration_date_range',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function setlistMetrics(): array
    {
        return [
            'show_teater_setlist',
            'show_teater_setlist_date_range',
            'show_teater_show_list_setlist_date_range',
            'unit_song_setlist',
            'unit_song_setlist_date_range',
            'unit_song_list_setlist_date_range',
            'center_unit_song_setlist',
            'center_unit_song_setlist_date_range',
            'global_center_setlist',
            'global_center_setlist_date_range',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function unitSongMetrics(): array
    {
        return [
            'unit_song_unit_song',
            'center_unit_song_unit_song',
            'center_unit_song_unit_song_date_range',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function platformMetrics(): array
    {
        return [
            'live_streaming_platform',
            'live_streaming_platform_date_range',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function listMetrics(): array
    {
        return [
            'show_teater_active_setlist_list',
            'show_teater_all_setlist_list',
            'show_teater_all_setlist_list_count',
            'show_teater_show_list_date_range',
            'show_teater_setlist_list_date_range',
            'show_teater_show_list_setlist_date_range',
            'unit_song_active_list',
            'unit_song_all_list',
            'unit_song_all_list_count',
            'unit_song_show_list_date_range',
            'unit_song_list_date_range',
            'unit_song_list_setlist_date_range',
        ];
    }

    /**
     * Opsi untuk select page builder (flat, dengan prefiks grup).
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::groups() as $group) {
            foreach ($group['metrics'] as $metric) {
                $options[] = [
                    'value' => $metric['value'],
                    'label' => $group['label'].': '.$metric['label'],
                ];
            }
        }

        return $options;
    }
}
