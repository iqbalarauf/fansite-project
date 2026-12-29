<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMessageBoardMessageRequest;
use App\Models\MessageBoardMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicMessageBoardController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('q')->toString());

        $messages = MessageBoardMessage::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%");
                });
            })
            ->inRandomOrder()
            ->paginate(24)
            ->withQueryString();

        return view('message-board.index', [
            'messages' => $messages,
            'search' => $search,
        ]);
    }

    public function store(StoreMessageBoardMessageRequest $request): RedirectResponse
    {
        MessageBoardMessage::query()->create([
            'name' => $request->validated('name'),
            'message' => $request->validated('message'),
            'color' => $request->validated('color'),
        ]);

        return redirect()->route('message-board.index')
            ->with('success', 'Pesan berhasil dikirim ke Message Board.');
    }
}
