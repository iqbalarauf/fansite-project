<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Models\MessageBoardMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessageBoardController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search')->toString());

        $messages = MessageBoardMessage::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('content.message-board.index', [
            'messages' => $messages,
            'filters' => [
                'search' => $search,
                'per_page' => 20,
            ],
        ]);
    }

    public function destroy(MessageBoardMessage $messageBoardMessage): RedirectResponse
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $messageBoardMessage->delete();

        return redirect()->route('content.message-board.index')
            ->with('success', 'Pesan Message Board berhasil dihapus.');
    }
}
