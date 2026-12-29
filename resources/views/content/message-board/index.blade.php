<x-layouts::app :title="__('Message Board')">
    <div class="admin-page">
        <div class="admin-page-header">
            <div>
                <flux:heading size="xl" class="font-bold">Message Board</flux:heading>
                <flux:subheading>Kelola pesan dan sticky notes yang dikirim pengunjung.</flux:subheading>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-800 dark:bg-green-950 dark:text-green-300">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-950 dark:text-red-300">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="admin-table-shell">
            <form method="GET" action="{{ route('content.message-board.index') }}">
                <x-admin.table-toolbar :filters="$filters" search-placeholder="Cari nama atau pesan..." />
            </form>

            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead class="admin-table-head">
                        <tr>
                            <th>ID</th>
                            <th>NAMA</th>
                            <th>PESAN</th>
                            <th>WARNA</th>
                            <th>DIKIRIM</th>
                            <th class="text-right">ACTION</th>
                        </tr>
                    </thead>
                    <tbody class="admin-table-body">
                        @forelse ($messages as $message)
                            @php
                                $colorLabel = \App\Models\MessageBoardMessage::colorOptions()[$message->color] ?? 'Kuning';
                            @endphp
                            <tr class="admin-table-row">
                                <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400">#{{ $message->id }}</td>
                                <td class="px-4 py-3 font-medium text-zinc-800 dark:text-zinc-200">{{ $message->name }}</td>
                                <td class="max-w-md px-4 py-3 text-zinc-600 dark:text-zinc-300">
                                    <p class="line-clamp-3 whitespace-pre-line">{{ $message->message }}</p>
                                </td>
                                <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">{{ $colorLabel }}</td>
                                <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">{{ $message->created_at?->translatedFormat('d F Y, H:i') }}</td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('content.message-board.destroy', $message) }}" onsubmit="return confirm('Hapus pesan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="admin-action-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-16 text-center text-zinc-500 dark:text-zinc-400">Belum ada pesan di Message Board.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @include('show-teater.partials.pagination', ['paginator' => $messages, 'perPage' => 20, 'pageParam' => 'page'])
        </div>
    </div>
</x-layouts::app>
