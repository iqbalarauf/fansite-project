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
        $sort = (string) $request->string('sort')->toString();

        if (! in_array($sort, ['newest', 'oldest', 'random'], true)) {
            $sort = 'newest';
        }

        $messages = MessageBoardMessage::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%");
                });
            });

        if ($sort === 'random') {
            $messages->inRandomOrder();
        } else {
            $messages->orderBy('id', $sort === 'oldest' ? 'asc' : 'desc');
        }

        $messages = $messages->paginate(24)->withQueryString();

        return view('message-board.index', [
            'messages' => $messages,
            'search' => $search,
            'sort' => $sort,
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
