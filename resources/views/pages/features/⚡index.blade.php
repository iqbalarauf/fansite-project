<?php

use App\Support\SettingsStore;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Features Activation')] class extends Component
{
    public bool $newsEnabled = true;

    public bool $blogEnabled = true;

    public bool $magazineEnabled = true;

    public bool $triviaEnabled = true;

    public bool $messageBoardEnabled = true;

    public bool $timelineEnabled = true;

    public bool $photoboothEnabled = true;

    public bool $merchandiseEnabled = true;

    public bool $liveTranscriptEnabled = true;

    public bool $liveRecordingEnabled = true;

    public bool $sheetIntegrationEnabled = false;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $settings = DB::table('app_settings')->pluck('value', 'key')->all();

        $this->newsEnabled = filter_var($settings['news_enabled'] ?? 'true', FILTER_VALIDATE_BOOLEAN);
        $this->blogEnabled = filter_var($settings['blog_enabled'] ?? 'true', FILTER_VALIDATE_BOOLEAN);
        $this->magazineEnabled = filter_var($settings['magazines_enabled'] ?? 'true', FILTER_VALIDATE_BOOLEAN);
        $this->triviaEnabled = filter_var($settings['trivia_enabled'] ?? 'true', FILTER_VALIDATE_BOOLEAN);
        $this->messageBoardEnabled = filter_var($settings['message_board_enabled'] ?? 'true', FILTER_VALIDATE_BOOLEAN);
        $this->timelineEnabled = filter_var($settings['timeline_enabled'] ?? 'true', FILTER_VALIDATE_BOOLEAN);
        $this->photoboothEnabled = filter_var($settings['photobooth_enabled'] ?? 'true', FILTER_VALIDATE_BOOLEAN);
        $this->merchandiseEnabled = filter_var($settings['merchandise_enabled'] ?? 'true', FILTER_VALIDATE_BOOLEAN);
        $this->liveTranscriptEnabled = filter_var($settings['live_transcript_enabled'] ?? 'true', FILTER_VALIDATE_BOOLEAN);
        $this->liveRecordingEnabled = filter_var($settings['live_recording_enabled'] ?? 'true', FILTER_VALIDATE_BOOLEAN);
        $this->sheetIntegrationEnabled = filter_var($settings['sheet_integration_enabled'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
    }

    public function save(): void
    {
        SettingsStore::setApp([
            'news_enabled' => $this->newsEnabled ? 'true' : 'false',
            'blog_enabled' => $this->blogEnabled ? 'true' : 'false',
            'magazines_enabled' => $this->magazineEnabled ? 'true' : 'false',
            'trivia_enabled' => $this->triviaEnabled ? 'true' : 'false',
            'message_board_enabled' => $this->messageBoardEnabled ? 'true' : 'false',
            'timeline_enabled' => $this->timelineEnabled ? 'true' : 'false',
            'photobooth_enabled' => $this->photoboothEnabled ? 'true' : 'false',
            'merchandise_enabled' => $this->merchandiseEnabled ? 'true' : 'false',
            'live_transcript_enabled' => $this->liveTranscriptEnabled ? 'true' : 'false',
            'live_recording_enabled' => $this->liveRecordingEnabled ? 'true' : 'false',
            'sheet_integration_enabled' => $this->sheetIntegrationEnabled ? 'true' : 'false',
        ]);

        Flux::toast(variant: 'success', text: __('Features updated.'));
    }
}; ?>

<section class="w-full">
    <div>
        <flux:heading level="1" size="xl">{{ __('Features Activation') }}</flux:heading>
        <flux:subheading>{{ __('Aktifkan atau nonaktifkan fitur konten yang tampil di situs publik dan panel admin.') }}</flux:subheading>
    </div>

    <div class="mt-5 w-full">
        <form wire:submit="save" class="space-y-6">
            @php
                $featureToggles = [
                    [
                        'property' => 'newsEnabled',
                        'label' => __('News'),
                        'description' => __('Tampilkan menu dan halaman publik News.'),
                    ],
                    [
                        'property' => 'blogEnabled',
                        'label' => __('Blog'),
                        'description' => __('Tampilkan menu dan halaman publik Blog.'),
                    ],
                    [
                        'property' => 'magazineEnabled',
                        'label' => __('Majalah'),
                        'description' => __('Tampilkan menu dan halaman publik Majalah.'),
                    ],
                    [
                        'property' => 'triviaEnabled',
                        'label' => __('Trivia'),
                        'description' => __('Tampilkan menu dan halaman publik Trivia.'),
                    ],
                    [
                        'property' => 'messageBoardEnabled',
                        'label' => __('Message Board'),
                        'description' => __('Tampilkan menu, halaman publik, dan pengelolaan pesan Message Board.'),
                    ],
                    [
                        'property' => 'timelineEnabled',
                        'label' => __('Timeline'),
                        'description' => __('Tampilkan menu, halaman publik, dan pengelolaan Timeline.'),
                    ],
                    [
                        'property' => 'photoboothEnabled',
                        'label' => __('Photobooth'),
                        'description' => __('Tampilkan menu dan halaman publik Photobooth.'),
                    ],
                    [
                        'property' => 'merchandiseEnabled',
                        'label' => __('Merchandise'),
                        'description' => __('Tampilkan menu dan halaman katalog Merchandise.'),
                    ],
                    [
                        'property' => 'liveTranscriptEnabled',
                        'label' => __('Live Transcript'),
                        'description' => __('Aktifkan halaman Live Transcript, aksi transkrip di Live Streaming, pencarian, upload, dan speech to text.'),
                    ],
                    [
                        'property' => 'liveRecordingEnabled',
                        'label' => __('Live Recording'),
                        'description' => __('Aktifkan perekaman live otomatis dan tampilkan menu Rekaman Live.'),
                    ],
                    [
                        'property' => 'sheetIntegrationEnabled',
                        'label' => __('Sheet Integration'),
                        'description' => __('Tampilkan menu Sheet Integration (sinkronisasi Master Data dengan Google Sheet). Nonaktif secara default.'),
                    ],
                ];
            @endphp

            <div class="grid gap-6">
                <div class="space-y-5 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    @foreach ($featureToggles as $toggle)
                        <div class="flex items-center justify-between gap-4" wire:key="feature-toggle-{{ $toggle['property'] }}">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-zinc-700 dark:text-zinc-200">{{ $toggle['label'] }}</p>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $toggle['description'] }}</p>
                            </div>

                            <flux:switch
                                wire:model="{{ $toggle['property'] }}"
                                :aria-label="$toggle['label']"
                                class="shrink-0"
                            />
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-end">
                <flux:button variant="primary" type="submit">
                    {{ __('Save') }}
                </flux:button>
            </div>
        </form>
    </div>
</section>
