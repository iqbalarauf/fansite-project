@php
    use App\Support\SettingBag;
    use Illuminate\Support\Facades\Storage;

    $__popup = SettingBag::popupInformation();
@endphp

@if ($__popup['enabled'])
    <div
        data-popup-information
        data-popup-storage-key="fansite-popup-information-seen"
        hidden
        aria-hidden="true"
        class="hidden fixed inset-0 z-[9990] overflow-y-auto p-4 sm:p-6"
    >
        <div data-popup-information-backdrop class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm" aria-hidden="true"></div>

        <div class="relative flex min-h-full items-center justify-center">
            <div
                role="dialog"
                aria-modal="true"
                @if ($__popup['title'] !== '') aria-labelledby="popup-information-title" @endif
                class="relative w-full max-w-lg overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900"
            >
                <button
                    type="button"
                    data-popup-information-close
                    aria-label="{{ __('Tutup pop-up') }}"
                    class="absolute right-4 top-4 z-10 flex size-9 items-center justify-center rounded-full bg-white/90 text-slate-500 shadow-sm backdrop-blur transition hover:bg-white hover:text-slate-800 dark:bg-slate-900/90 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>

                @if ($__popup['image'] !== null)
                    <img
                        src="{{ Storage::url($__popup['image']) }}"
                        alt="{{ $__popup['title'] ?: 'Pop-Up Information' }}"
                        class="max-h-72 w-full object-cover"
                        loading="eager"
                        decoding="async"
                    />
                @endif

                <div class="p-6 sm:p-8">
                    @if ($__popup['title'] !== '')
                        <h2 id="popup-information-title" class="pr-8 text-2xl font-black text-slate-900 dark:text-white">{{ $__popup['title'] }}</h2>
                    @endif

                    @if ($__popup['description'] !== '')
                        <p class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-600 dark:text-slate-300">{{ $__popup['description'] }}</p>
                    @endif

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            data-popup-information-close
                            class="inline-flex items-center justify-center rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-slate-600"
                        >
                            {{ __('Tutup') }}
                        </button>

                        @if ($__popup['button'] !== null)
                            <a
                                href="{{ $__popup['button']['url'] }}"
                                data-popup-information-button
                                @if ($__popup['button']['external']) target="_blank" rel="noopener noreferrer" @endif
                                class="inline-flex items-center justify-center rounded-full bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-500"
                            >
                                {{ $__popup['button']['label'] }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
