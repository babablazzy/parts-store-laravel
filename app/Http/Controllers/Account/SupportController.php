<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Services\Chat\ChatPresenter;
use App\Services\Chat\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The customer's support chat page in their account.
 */
class SupportController extends Controller
{
    public function __construct(private ChatService $chat) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $conversations = Conversation::query()->where('user_id', $user->id)->latest('last_message_at')->latest('id')->limit(20)->get();
        $active = $request->filled('conversation')
            ? $conversations->firstWhere('id', (int) $request->query('conversation'))
            : $conversations->first();

        if ($active !== null) {
            Gate::authorize('view', $active);
        }

        return view('account.support', [
            'conversations' => $conversations->map(fn (Conversation $conversation): array => ChatPresenter::conversation($conversation) + [
                'unread' => $this->chat->unreadCount($conversation, $user),
            ])->all(),
            'active' => $active ? ChatPresenter::conversation($active) : null,
            'messages' => $active ? $this->chat->latestMessages($active)->map(fn ($message) => ChatPresenter::message($message))->values()->all() : [],
            'readByStaff' => $active ? $this->chat->readByOtherSide($active, $user) : null,
            'supportOnline' => $this->chat->isSupportOnline(),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        abort_unless(config('store.chat.enabled'), 403, 'Live chat is switched off right now.');

        $validated = $request->validate([
            'subject' => ['nullable', 'string', 'max:150'],
            'body' => ['required_without:attachment', 'nullable', 'string', 'max:4000'],
            'attachment' => ['nullable', 'file', 'max:'.(int) config('store.chat.max_attachment_kb'), 'mimes:'.implode(',', array_keys(ChatService::ALLOWED_FILES))],
            'client_id' => ['nullable', 'uuid'],
        ]);

        $conversation = $this->chat->start($request->user(), $validated['subject'] ?? null, $validated['body'] ?? null, $request->file('attachment'), $validated['client_id'] ?? null);

        return $request->expectsJson()
            ? response()->json(['conversation' => ChatPresenter::conversation($conversation), 'url' => route('account.support', ['conversation' => $conversation->id])], 201)
            : redirect()->route('account.support', ['conversation' => $conversation->id]);
    }
}
