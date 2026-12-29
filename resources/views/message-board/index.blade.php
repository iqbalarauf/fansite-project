@extends('layouts.public', ['title' => 'Message Board', 'active' => 'message-board'])

@section('content')
    @php
        use App\Models\MessageBoardMessage;

        $noteStyles = [
            'yellow' => 'border-amber-300 bg-amber-200',
            'pink' => 'border-pink-300 bg-pink-200',
            'blue' => 'border-sky-300 bg-sky-200',
            'green' => 'border-emerald-300 bg-emerald-200',
            'orange' => 'border-orange-300 bg-orange-200',
            'purple' => 'border-violet-300 bg-violet-200',
        ];

        $swatches = [
            'yellow' => 'bg-amber-300',
            'pink' => 'bg-pink-300',
            'blue' => 'bg-sky-300',
            'green' => 'bg-emerald-300',
            'orange' => 'bg-orange-300',
            'purple' => 'bg-violet-300',
        ];

        $rotations = ['-rotate-1', 'rotate-1', 'rotate-2', '-rotate-2', 'rotate-0'];
        $colorOptions = MessageBoardMessage::colorOptions();
        $selectedColor = (string) old('color', 'yellow');

        if (! array_key_exists($selectedColor, $colorOptions)) {
            $selectedColor = 'yellow';
        }

        $search = (string) ($search ?? request('q', ''));
        $sort = (string) ($sort ?? request('sort', 'newest'));
        $sortOptions = [
            'newest' => 'Terbaru',
            'oldest' => 'Terlama',
            'random' => 'Acak',
        ];

        if (! array_key_exists($sort, $sortOptions)) {
            $sort = 'newest';
        }
    @endphp

    {{-- Hero --}}
    <section class="relative mx-auto max-w-4xl px-4 pt-12 text-center sm:px-6 lg:px-8">
        <h1 class="mt-4 text-4xl font-black tracking-tight text-slate-900 dark:text-white sm:text-5xl">Message Board</h1>
        <p class="mx-auto mt-4 max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-300 sm:text-base">
            Tinggalkan pesan, dukungan, atau ucapan hangat untuk Oniel. Sampaikan apresiasi, dukungan dan energi positif dari kalian.
        </p>

        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <button type="button"
                    data-message-board-open
                    class="inline-flex items-center gap-2 rounded-full bg-indigo-600 px-6 py-2.5 text-xs font-extrabold uppercase tracking-widest text-white shadow-md shadow-indigo-600/20 transition hover:scale-[1.02] hover:bg-indigo-500 hover:shadow-lg">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"/>
                </svg>
                Tulis Pesan Baru
            </button>
            <a href="#papan-mading"
               class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-6 py-2.5 text-xs font-extrabold uppercase tracking-widest text-indigo-600 transition hover:scale-[1.02] hover:border-indigo-200 hover:bg-indigo-50 dark:border-slate-700 dark:bg-slate-900 dark:text-indigo-400 dark:hover:border-indigo-800 dark:hover:bg-indigo-950/40">
                Lihat Papan Pesan
            </a>
        </div>
    </section>

    @if (session('success'))
        <div class="mx-auto mt-6 max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-center text-sm font-medium text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-300">
                {{ session('success') }}
            </div>
        </div>
    @endif

    {{-- Panduan --}}
    <section class="mx-auto mt-10 max-w-5xl px-4 sm:px-6 lg:px-8">
        <div class="space-y-4 rounded-2xl border border-indigo-100 bg-gradient-to-br from-indigo-50/70 via-white to-violet-50/60 p-5 text-left shadow-sm dark:border-slate-700 dark:from-slate-900 dark:via-slate-900 dark:to-indigo-950/40 sm:p-6">
            <div class="flex items-center justify-between gap-3 border-b border-indigo-100/80 pb-3 dark:border-slate-800">
                <h2 class="flex items-center gap-2 text-base font-extrabold text-slate-900 dark:text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-5 shrink-0 text-indigo-600 dark:text-indigo-400" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.5-2.9 8.2-7 10-4.1-1.8-7-5.5-7-10V6l7-3z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>
                    </svg>
                    Jaga Kenyamanan Papan Pesan ini
                </h2>
                <span class="shrink-0 rounded-full border border-indigo-200/70 bg-indigo-100/80 px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider text-indigo-700 dark:border-indigo-900 dark:bg-indigo-950/60 dark:text-indigo-300">
                    Panduan Papan Pesan
                </span>
            </div>

            <div class="grid grid-cols-1 gap-4 text-xs text-slate-600 dark:text-slate-300 md:grid-cols-3">
                <div class="flex items-start gap-3 rounded-xl border border-slate-100 bg-white/90 p-3 shadow-xs dark:border-slate-800 dark:bg-slate-900/70">
                    <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-xs font-black text-white shadow-xs">1</span>
                    <p class="leading-relaxed">
                        <strong class="mb-0.5 block text-slate-800 dark:text-slate-100">Gunakan Kata Sopan</strong>
                        Tuliskan kata-kata yang baik, sopan, dan membangun untuk Oniel.
                    </p>
                </div>
                <div class="flex items-start gap-3 rounded-xl border border-slate-100 bg-white/90 p-3 shadow-xs dark:border-slate-800 dark:bg-slate-900/70">
                    <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-xs font-black text-white shadow-xs">2</span>
                    <p class="leading-relaxed">
                        <strong class="mb-0.5 block text-slate-800 dark:text-slate-100">Kalimat Bernada Positif &amp; Sehat</strong>
                        Tidak menyisipkan ujaran kebencian, SARA, spam, atau promosi iklan tak berizin.
                    </p>
                </div>
                <div class="flex items-start gap-3 rounded-xl border border-slate-100 bg-white/90 p-3 shadow-xs dark:border-slate-800 dark:bg-slate-900/70">
                    <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-xs font-black text-white shadow-xs">3</span>
                    <p class="leading-relaxed">
                        <strong class="mb-0.5 block text-slate-800 dark:text-slate-100">Sebarkan Semangat</strong>
                        Bagikan harapan, apresiasi tulus, dan ungkapan terima kasihmu.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 rounded-xl border border-slate-200/70 bg-slate-50/90 p-3 dark:border-slate-700 dark:bg-slate-800/60">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4 shrink-0 text-indigo-600 dark:text-indigo-400" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <path stroke-linecap="round" d="M12 16v-4m0-4h.01"/>
                </svg>
                <p class="text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                    Setiap pesan yang dikirim akan langsung tampil di papan pesan. Admin berhak menghapus pesan yang dinilai melanggar aturan.
                </p>
            </div>
        </div>
    </section>

    {{-- Pencarian & urutan --}}
    <section id="papan-pesan" class="mx-auto mt-10 max-w-6xl scroll-mt-24 px-4 sm:px-6 lg:px-8">
        <form method="GET" action="{{ route('message-board.index') }}" class="flex flex-col gap-4 border-b border-slate-200 pb-4 dark:border-slate-800 md:flex-row md:items-center md:justify-between">
            <div class="relative min-w-0 flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.34-4.34"/>
                        <circle cx="11" cy="11" r="8"/>
                    </svg>
                </span>
                <input
                    id="message-board-search"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    data-message-board-search
                    placeholder="Cari pesan, nama, atau kata dukungan..."
                    aria-label="Cari pesan atau kata dukungan"
                    class="w-full rounded-full border border-slate-200 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-700 shadow-sm outline-hidden transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                >
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <label for="mading-sort-select" class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Sort:</label>
                <select
                    id="mading-sort-select"
                    name="sort"
                    onchange="this.form.submit()"
                    class="rounded-full border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 shadow-sm outline-hidden transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                >
                    @foreach ($sortOptions as $value => $label)
                        <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                    @endforeach
                </select>

                @if ($search !== '')
                    <a href="{{ route('message-board.index', ['sort' => $sort]) }}"
                       class="rounded-full border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:border-indigo-300 hover:text-indigo-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:text-indigo-400">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    {{-- Corkboard / sticky notes --}}
    <section class="mx-auto mt-4 mb-10 max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="rounded-[2rem] border-[10px] border-amber-200/90 bg-gradient-to-br from-amber-100 via-orange-50 to-amber-200 p-3 shadow-2xl dark:border-slate-800 dark:from-slate-800 dark:via-slate-900 dark:to-slate-800 sm:p-4">
            <div class="min-h-[500px] rounded-2xl bg-amber-50/80 p-4 dark:bg-slate-900/70 sm:p-6">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.22em] text-indigo-600 dark:text-indigo-400">Papan Pesan</p>
                        <h2 class="mt-1 text-2xl font-black text-slate-900 dark:text-white">Sticky Notes Penggemar</h2>
                    </div>
                    <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-500 shadow-sm dark:bg-slate-800 dark:text-slate-300">
                        {{ $messages->total() }} pesan
                    </span>
                </div>

                @if ($messages->isEmpty())
                    <div class="flex min-h-[360px] items-center justify-center rounded-2xl border border-dashed border-amber-300 bg-white/70 p-12 text-center dark:border-slate-700 dark:bg-slate-900/50">
                        <div>
                            <p class="text-base font-semibold text-slate-700 dark:text-slate-200">
                                {{ $search !== '' ? 'Tidak ada pesan yang cocok dengan pencarian.' : 'Papan masih kosong.' }}
                            </p>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                                {{ $search !== '' ? 'Coba kata kunci lain atau reset pencarian.' : 'Jadilah yang pertama mengirim sticky note!' }}
                            </p>
                        </div>
                    </div>
                @else
                    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($messages as $message)
                            @php
                                $noteStyle = $noteStyles[$message->color] ?? $noteStyles['yellow'];
                                $rotation = $rotations[$loop->index % count($rotations)];
                            @endphp

                            <article class="flex min-h-40 flex-col rounded-sm border {{ $noteStyle }} {{ $rotation }} p-4 text-slate-800 shadow-[0_12px_24px_-10px_rgba(15,23,42,0.35)] transition duration-300 hover:rotate-0 hover:scale-[1.02]">
                                <p class="whitespace-pre-line break-words text-sm font-medium leading-6">{{ $message->message }}</p>

                                <div class="mt-auto flex items-end justify-between gap-3 border-t border-slate-900/10 pt-4">
                                    <p class="min-w-0 truncate text-xs font-black text-slate-700">— {{ $message->name }}</p>
                                    <time class="shrink-0 text-[10px] font-semibold text-slate-600" datetime="{{ $message->created_at?->toIso8601String() }}">
                                        {{ $message->created_at?->locale('id')->isoFormat('D MMM YYYY') }}
                                    </time>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="mt-8">{{ $messages->links() }}</div>
                @endif
            </div>
        </div>

        <p class="mt-3 text-center text-[10px] italic leading-relaxed text-slate-500 dark:text-slate-400">
            * Setiap sticky note berisi pesan dari penggemar. Gunakan bahasa yang sopan dan positif.
        </p>
    </section>

    {{-- Modal Kirim Pesan --}}
    <div
        data-message-board-modal
        data-auto-open="{{ $errors->any() ? 'true' : 'false' }}"
        hidden
        aria-hidden="true"
        class="hidden fixed inset-0 z-[9980] overflow-y-auto p-4 sm:p-6"
    >
        <div data-message-board-close class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm" aria-hidden="true"></div>

        <div class="relative flex min-h-full items-center justify-center">
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="message-board-form-title"
                class="relative max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-[2rem] border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-800 dark:bg-slate-900 sm:p-8"
            >
                <button
                    type="button"
                    data-message-board-close
                    aria-label="{{ __('Tutup form pesan') }}"
                    class="absolute right-4 top-4 z-10 flex size-9 items-center justify-center rounded-full text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"/>
                    </svg>
                </button>

                <p class="pr-10 text-sm font-bold uppercase tracking-[0.22em] text-indigo-600 dark:text-indigo-400">Kirim Pesan</p>
                <h2 id="message-board-form-title" class="mt-2 text-2xl font-black text-slate-900 dark:text-white">Tulis Sticky Note</h2>
                <p class="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">Isi nama, pesan, dan pilih warna sticky note favoritmu.</p>

                @if ($errors->any())
                    <div class="mt-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-300">
                        <ul class="list-inside list-disc space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('message-board.store') }}" class="mt-6 space-y-5">
                    @csrf

                    <div class="hidden" aria-hidden="true">
                        <label for="message-board-website">Website</label>
                        <input id="message-board-website" type="text" name="website" value="" tabindex="-1" autocomplete="off">
                    </div>

                    <div>
                        <label for="message-board-name" class="text-sm font-semibold text-slate-700 dark:text-slate-200">Nama</label>
                        <input
                            id="message-board-name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            maxlength="60"
                            required
                            autocomplete="name"
                            placeholder="Nama atau panggilanmu"
                            class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-800 shadow-sm outline-hidden transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950/50 dark:text-slate-100"
                        >
                        @error('name')
                            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <span class="text-sm font-semibold text-slate-700 dark:text-slate-200">Warna Sticky Note</span>
                        <div class="mt-2 grid grid-cols-3 gap-2">
                            @foreach ($colorOptions as $value => $label)
                                <label class="cursor-pointer">
                                    <input type="radio" name="color" value="{{ $value }}" class="peer sr-only" @checked($selectedColor === $value)>
                                    <span class="flex flex-col items-center gap-2 rounded-2xl border border-slate-200 bg-white px-2 py-3 text-center text-xs font-semibold text-slate-600 transition peer-checked:border-indigo-500 peer-checked:ring-2 peer-checked:ring-indigo-500/25 dark:border-slate-700 dark:bg-slate-950/40 dark:text-slate-300">
                                        <span class="size-5 rounded-full {{ $swatches[$value] ?? $swatches['yellow'] }} shadow-inner"></span>
                                        {{ $label }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('color')
                            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <label for="message-board-message" class="text-sm font-semibold text-slate-700 dark:text-slate-200">Pesan</label>
                            <span class="text-xs text-slate-400">Maks. 500 karakter</span>
                        </div>
                        <textarea
                            id="message-board-message"
                            name="message"
                            rows="5"
                            maxlength="500"
                            required
                            placeholder="Tulis pesan untuk Oniel di sini..."
                            class="mt-1.5 w-full resize-y rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm leading-6 text-slate-800 shadow-sm outline-hidden transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950/50 dark:text-slate-100"
                        >{{ old('message') }}</textarea>
                        @error('message')
                            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="inline-flex w-full items-center justify-center rounded-full bg-indigo-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-500">
                        Kirim Pesan
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
