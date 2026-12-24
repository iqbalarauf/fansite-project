@props(['insights' => []])

@php
    $totalShows = (int) ($insights['total_shows'] ?? 0);
    $longStreak = $insights['long_streak'] ?? ['count' => 0, 'start_date' => null, 'end_date' => null];
    $longestGap = $insights['longest_gap'] ?? ['days' => 0, 'from' => null, 'to' => null];
    $busiestMonth = $insights['busiest_month'] ?? ['month' => null, 'label' => null, 'count' => 0];
    $mostCommonDay = $insights['most_common_day'] ?? ['day' => null, 'count' => 0];
    $last30Days = $insights['last_30_days'] ?? ['count' => 0, 'from' => null, 'to' => null];

    $formatDate = static fn (?string $date): string => $date
        ? \Illuminate\Support\Carbon::parse($date)->locale('id')->isoFormat('D MMMM YYYY')
        : '–';
@endphp

@once
    <div id="show-teater-detail-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4" role="dialog" aria-modal="true" aria-labelledby="show-teater-detail-title">
        <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-zinc-900">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 id="show-teater-detail-title" class="text-lg font-bold text-zinc-900 dark:text-white">Statistik Show Teater</h3>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">
                        Rekap histori show teater dari {{ number_format($totalShows) }} show yang sudah berlangsung.
                    </p>
                </div>
                <button type="button" data-stdm-close class="rounded-lg p-1.5 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200" aria-label="{{ __('Tutup') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="mt-6 grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-blue-100 bg-blue-50/60 p-5 dark:border-blue-900/40 dark:bg-blue-950/20 sm:col-span-2">
                    <p class="text-xs font-semibold uppercase tracking-wide text-blue-600 dark:text-blue-400">Long Streak</p>
                    <div class="mt-2 flex flex-wrap items-baseline gap-2">
                        <span class="text-3xl font-black text-zinc-900 dark:text-white">{{ number_format((int) ($longStreak['count'] ?? 0)) }}</span>
                        <span class="text-sm font-medium text-zinc-600 dark:text-zinc-300">show berturut-turut</span>
                    </div>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                        @if (! empty($longStreak['start_date']))
                            {{ $formatDate($longStreak['start_date']) }} – {{ $formatDate($longStreak['end_date']) }}
                        @else
                            Belum ada show yang tercatat.
                        @endif
                    </p>
                </div>

                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Jeda Terlama</p>
                    <p class="mt-2 text-2xl font-black text-zinc-900 dark:text-white">
                        {{ (int) ($longestGap['days'] ?? 0) > 0 ? number_format((int) $longestGap['days']).' hari' : '–' }}
                    </p>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                        @if (! empty($longestGap['from']))
                            {{ $formatDate($longestGap['from']) }} – {{ $formatDate($longestGap['to']) }}
                        @else
                            Belum ada jeda antar show.
                        @endif
                    </p>
                </div>

                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Bulan Tersibuk</p>
                    <p class="mt-2 text-2xl font-black text-zinc-900 dark:text-white">{{ $busiestMonth['label'] ?? '–' }}</p>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ number_format((int) ($busiestMonth['count'] ?? 0)) }} show</p>
                </div>

                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Hari Tersering</p>
                    <p class="mt-2 text-2xl font-black text-zinc-900 dark:text-white">{{ $mostCommonDay['day'] ?? '–' }}</p>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ number_format((int) ($mostCommonDay['count'] ?? 0)) }} show</p>
                </div>

                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Show 30 Hari Terakhir</p>
                    <p class="mt-2 text-2xl font-black text-zinc-900 dark:text-white">{{ number_format((int) ($last30Days['count'] ?? 0)) }} show</p>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                        {{ $formatDate($last30Days['from'] ?? null) }} – {{ $formatDate($last30Days['to'] ?? null) }}
                    </p>
                </div>

                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Pertama Tampil</p>
                    <p class="mt-2 text-2xl font-black text-zinc-900 dark:text-white">{{ $formatDate($insights['first_show'] ?? null) }}</p>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Show pertama yang tercatat</p>
                </div>

                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Show Terakhir</p>
                    <p class="mt-2 text-2xl font-black text-zinc-900 dark:text-white">{{ $formatDate($insights['last_show'] ?? null) }}</p>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Show terakhir yang sudah berlangsung</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            if (window.__showTeaterDetailModalReady) {
                return;
            }

            window.__showTeaterDetailModalReady = true;

            function getModal() {
                return document.getElementById('show-teater-detail-modal');
            }

            function close() {
                var modal = getModal();

                if (!modal) {
                    return;
                }

                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.style.overflow = '';
            }

            window.openShowTeaterDetailModal = function () {
                var modal = getModal();

                if (!modal) {
                    return;
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
            };

            document.addEventListener('click', function (event) {
                if (event.target.closest('[data-stdm-close]')) {
                    close();

                    return;
                }

                var modal = getModal();

                if (modal && event.target === modal) {
                    close();
                }
            });

            document.addEventListener('keydown', function (event) {
                var modal = getModal();

                if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                    close();
                }
            });
        })();
    </script>
@endonce
