@props(['items' => []])

@if (count($items) > 0)
    <section id="hashtag-guide" {{ $attributes->merge(['class' => 'rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-8']) }}>
        <div class="border-b border-slate-200 pb-5 dark:border-slate-800">
            <p class="text-sm font-bold uppercase tracking-[0.22em] text-indigo-600 dark:text-indigo-400">Hashtag</p>
            <h3 class="mt-2 text-2xl font-black text-slate-900 dark:text-white">Hashtag Guide</h3>
            <p class="mt-2 text-sm leading-7 text-slate-500 dark:text-slate-400">Panduan hashtag untuk menjaga dukungan tetap rapi dan hangat di setiap momen Oniel.</p>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2">
            @foreach ($items as $item)
                <div class="rounded-2xl border border-indigo-100 bg-indigo-50/60 p-4 dark:border-indigo-900/40 dark:bg-indigo-950/30">
                    <p class="break-words text-base font-black text-indigo-700 dark:text-indigo-300">{{ $item['name'] }}</p>
                    <p class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-slate-600 dark:text-slate-300">{{ $item['description'] }}</p>
                </div>
            @endforeach
        </div>
    </section>
@endif
