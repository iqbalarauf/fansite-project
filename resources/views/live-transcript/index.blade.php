<x-layouts::app :title="__('Live Transcript')">
    <div class="admin-page">
        <div class="admin-page-header">
            <div>
                <flux:heading size="xl" class="font-bold">Live Transcript</flux:heading>
                <flux:subheading>Cari transkrip di semua live streaming</flux:subheading>
            </div>
            <div class="admin-page-actions">
                <flux:button variant="outline" icon="arrow-left" :href="route('live-streaming.index')">
                    Live Streaming
                </flux:button>
            </div>
        </div>

        <div class="admin-card p-4">
            <form method="GET" action="{{ route('live-transcript.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="transcript-q" class="mb-1 block text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                        Cari Transkrip Semua Live
                    </label>
                    <input
                        id="transcript-q"
                        type="search"
                        name="transcript_q"
                        value="{{ $transcriptSearch }}"
                        placeholder="Ketik kata kunci yang dicari di transkrip semua live..."
                        class="w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-700 shadow-xs focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300"
                    />
                </div>
                <div class="flex items-center gap-2">
                    <flux:button type="submit" variant="primary" icon="magnifying-glass">{{ __('Cari Transkrip') }}</flux:button>
                    @if ($transcriptSearch !== '')
                        <a href="{{ route('live-transcript.index') }}" class="admin-filter-reset">{{ __('Reset') }}</a>
                    @endif
                </div>
            </form>

            @if ($transcriptSearch !== '')
                <div class="mt-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                    <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">
                        {{ __('Hasil pencarian transkrip') }}: "{{ $transcriptSearch }}"
                        <span class="ml-1 rounded-full bg-zinc-100 px-2 py-0.5 text-xs font-medium text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">{{ $transcriptMatches->count() }} live</span>
                    </p>

                    @forelse ($transcriptMatches as $match)
                        <div class="mt-3 flex flex-col gap-3 rounded-xl border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-700 dark:bg-zinc-800/50 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-200">
                                    {{ $match->platform }} • {{ $match->live_date?->translatedFormat('d F Y') }}
                                </p>
                                @if ($match->additional_info)
                                    <p class="text-xs text-zinc-400">{{ $match->additional_info }}</p>
                                @endif
                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $match->transcript?->snippet($transcriptSearch) }}</p>
                            </div>
                            <button
                                type="button"
                                class="admin-action-link shrink-0"
                                onclick="openTranscriptModal({{ $match->id }})"
                            >
                                Lihat Transkrip
                            </button>
                        </div>
                    @empty
                        <p class="mt-3 rounded-xl border border-dashed border-zinc-300 px-4 py-6 text-center text-sm text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                            {{ __('Tidak ada transkrip yang cocok dengan kata kunci tersebut.') }}
                        </p>
                    @endforelse
                </div>
            @else
                <div class="mt-4 rounded-xl border border-dashed border-zinc-300 px-4 py-10 text-center text-sm text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                    {{ __('Masukkan kata kunci untuk mencari transkrip di semua live streaming.') }}
                </div>
            @endif
        </div>
    </div>

    <x-live-transcript-modal />
</x-layouts::app>
