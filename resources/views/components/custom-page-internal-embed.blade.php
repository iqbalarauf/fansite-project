@props(['data' => [], 'preview' => false])

@php
    use Illuminate\Support\Facades\Storage;

    $contentType = (string) ($data['content_type'] ?? '');
    $itemId = (int) ($data['item_id'] ?? 0);

    $embedded = match ($contentType) {
        'magazine' => $itemId > 0 ? \App\Models\Magazine::query()->find($itemId) : null,
        'trivia' => $itemId > 0 ? \App\Models\Trivia::query()->find($itemId) : null,
        'merchandise' => $itemId > 0 ? \App\Models\MerchandiseProduct::query()->active()->find($itemId) : null,
        default => null,
    };
@endphp

@if (! $embedded)
    @if ($preview)
        <div class="flex h-32 items-center justify-center rounded-xl border border-dashed border-zinc-300 text-sm text-zinc-500">
            {{ __('Pilih konten internal untuk di-embed') }}
        </div>
    @endif
@elseif ($contentType === 'magazine')
    @php
        $magazineCover = $embedded->cover ? Storage::url($embedded->cover) : null;
        $cardRounded = $preview ? 'rounded-xl' : 'rounded-[2rem]';
    @endphp

    <article class="overflow-hidden {{ $cardRounded }} border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="grid gap-0 md:grid-cols-[minmax(0,14rem)_minmax(0,1fr)]">
            <a href="{{ route('magazine.show', $embedded) }}" class="block bg-slate-100 dark:bg-slate-800">
                @if ($magazineCover)
                    <img src="{{ $magazineCover }}" alt="{{ $embedded->title }}" class="h-full max-h-80 w-full object-cover" loading="lazy" decoding="async" />
                @else
                    <div class="flex min-h-64 w-full items-center justify-center text-4xl font-black text-indigo-600 dark:text-indigo-400">
                        {{ \Illuminate\Support\Str::of($embedded->title)->substr(0, 1) }}
                    </div>
                @endif
            </a>

            <div class="flex flex-col p-6">
                <span class="inline-flex w-fit rounded-full bg-yellow-300 px-3 py-1 text-xs font-bold uppercase tracking-[0.18em] text-slate-900">{{ __('Majalah') }}</span>
                <h3 class="mt-3 text-2xl font-black text-slate-900 dark:text-white">{{ $embedded->title }}</h3>
                @if ($embedded->description)
                    <p class="mt-3 line-clamp-4 text-sm leading-7 text-slate-600 dark:text-slate-300">{{ $embedded->description }}</p>
                @endif

                <div class="mt-5 flex flex-wrap gap-3">
                    @if ($preview)
                        <span class="rounded-full bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white">{{ __('Baca Sekarang') }}</span>
                        <span class="rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm font-bold text-slate-900 dark:border-slate-700 dark:bg-slate-900 dark:text-white">{{ __('Download PDF') }}</span>
                    @else
                        <a href="{{ route('magazine.show', $embedded) }}" class="rounded-full bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-indigo-500">{{ __('Baca Sekarang') }}</a>
                        <a href="{{ route('magazine.download', $embedded) }}" class="rounded-full border border-slate-200 bg-white px-5 py-2.5 text-sm font-bold text-slate-900 transition hover:border-indigo-300 hover:text-indigo-600 dark:border-slate-700 dark:bg-slate-900 dark:text-white dark:hover:text-indigo-400">{{ __('Download PDF') }}</a>
                    @endif
                </div>
            </div>
        </div>
    </article>
@elseif ($contentType === 'trivia')
    @php
        $triviaImage = $embedded->image ? Storage::url($embedded->image) : null;
        $cardRounded = $preview ? 'rounded-xl' : 'rounded-[2rem]';
    @endphp

    @if ($preview)
        <article class="flex flex-col overflow-hidden {{ $cardRounded }} border border-slate-200 bg-white text-left shadow-sm dark:border-slate-800 dark:bg-slate-900">
            @if ($triviaImage)
                <img src="{{ $triviaImage }}" alt="{{ $embedded->title }}" class="aspect-video w-full object-cover" loading="lazy" decoding="async" />
            @endif
            <div class="flex flex-1 flex-col p-5">
                <h3 class="text-lg font-black text-slate-900 dark:text-white">{{ $embedded->title }}</h3>
                @if ($embedded->description)
                    <p class="mt-2 line-clamp-4 text-sm leading-6 text-slate-500 dark:text-slate-400">{{ $embedded->description }}</p>
                @endif
            </div>
        </article>
    @else
        <button type="button" onclick="openMediaLightbox(this)"
                data-lightbox-image="{{ $triviaImage ?? '' }}"
                data-lightbox-title="{{ $embedded->title }}"
                data-lightbox-description="{{ $embedded->description }}"
                class="flex w-full cursor-zoom-in flex-col overflow-hidden {{ $cardRounded }} border border-slate-200 bg-white text-left shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-slate-800 dark:bg-slate-900">
            @if ($triviaImage)
                <img src="{{ $triviaImage }}" alt="{{ $embedded->title }}" class="aspect-video w-full object-cover" loading="lazy" decoding="async" />
            @endif
            <div class="flex flex-1 flex-col p-5">
                <h3 class="text-lg font-black text-slate-900 dark:text-white">{{ $embedded->title }}</h3>
                @if ($embedded->description)
                    <p class="mt-2 line-clamp-4 text-sm leading-6 text-slate-500 dark:text-slate-400">{{ $embedded->description }}</p>
                @endif
            </div>
        </button>
    @endif
@elseif ($contentType === 'merchandise')
    @php
        $productCover = $embedded->coverUrl();
        $productShopUrl = $embedded->shop_url ?: \App\Support\SettingBag::merchandiseShopUrl();
        $cardRounded = $preview ? 'rounded-xl' : 'rounded-[2rem]';
    @endphp

    <article class="flex flex-col overflow-hidden {{ $cardRounded }} border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <a href="{{ route('merchandise.show', $embedded) }}" class="block">
            <div class="aspect-[4/3] w-full overflow-hidden bg-slate-100 dark:bg-slate-800">
                @if ($productCover)
                    <img src="{{ $productCover }}" alt="{{ $embedded->name }}" class="h-full w-full object-cover transition duration-500 hover:scale-105" loading="lazy" decoding="async" />
                @else
                    <div class="flex h-full w-full items-center justify-center text-3xl font-black text-indigo-600 dark:text-indigo-400">
                        {{ \Illuminate\Support\Str::of($embedded->name)->substr(0, 1) }}
                    </div>
                @endif
            </div>
        </a>

        <div class="flex flex-1 flex-col p-5">
            <span class="inline-flex w-fit rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold uppercase tracking-[0.18em] text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-300">{{ __('Merchandise') }}</span>
            <h3 class="mt-2 line-clamp-2 text-lg font-black text-slate-900 dark:text-white">
                <a href="{{ route('merchandise.show', $embedded) }}" class="transition hover:text-indigo-600 dark:hover:text-indigo-400">{{ $embedded->name }}</a>
            </h3>
            @if ($embedded->price !== null)
                <p class="mt-2 text-base font-bold text-indigo-600 dark:text-indigo-400">Rp {{ number_format((float) $embedded->price, 0, ',', '.') }}</p>
            @endif
            @if ($embedded->description)
                <p class="mt-2 line-clamp-3 text-sm leading-6 text-slate-500 dark:text-slate-400">{{ $embedded->description }}</p>
            @endif

            <div class="mt-auto flex flex-col gap-2 pt-5 sm:flex-row">
                @if ($preview)
                    <span class="inline-flex w-full items-center justify-center rounded-full border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-700 sm:w-auto dark:border-slate-700 dark:text-slate-200">{{ __('Detail') }}</span>
                    @if ($productShopUrl)
                        <span class="inline-flex w-full items-center justify-center rounded-full bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white sm:w-auto">{{ __('Belanja') }}</span>
                    @endif
                @else
                    <a href="{{ route('merchandise.show', $embedded) }}" class="inline-flex w-full items-center justify-center rounded-full border border-slate-200 px-5 py-2.5 text-sm font-bold text-slate-700 transition hover:border-indigo-300 hover:text-indigo-600 sm:w-auto dark:border-slate-700 dark:text-slate-200 dark:hover:text-indigo-400">{{ __('Detail') }}</a>
                    @if ($productShopUrl)
                        <a href="{{ $productShopUrl }}" target="_blank" rel="noopener" class="inline-flex w-full items-center justify-center rounded-full bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-500 sm:w-auto">{{ __('Belanja') }}</a>
                    @endif
                @endif
            </div>
        </div>
    </article>
@endif
