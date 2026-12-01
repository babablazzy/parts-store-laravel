<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ConversationStatus;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Services\Chat\ChatPresenter;
use App\Services\Chat\ChatService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Support inbox: list, open, reply to, resolve and reopen customer conversations.
 */
class SupportInboxController extends Controller
{
    public function __construct(private ChatService $chat) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(ConversationStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? ConversationStatus::Open->value;

        $conversations = Conversation::query()
            ->with(['customer:id,name,email', 'assignee:id,name', 'latestMessage'])
            ->where('status', $status)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $query) => $query->where('subject', 'like', $like)
                    ->orWhereHas('customer', fn (Builder $customer) => $customer->where('name', 'like', $like)->orWhere('email', 'like', $like)));
            })
            ->latest('last_message_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.support.index', [
            'conversations' => $conversations,
            'unread' => $this->unreadCounts($conversations->getCollection()->pluck('id')->all()),
            'filters' => ['status' => $status, 'q' => $search],
            'openCount' => Conversation::query()->where('status', ConversationStatus::Open)->count(),
        ]);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $conversation->load(['customer:id,name,first_name,last_name,email,phone,country_code,created_at', 'assignee:id,name']);
        $this->chat->staffHeartbeat();

        return view('admin.support.show', [
            'conversation' => $conversation,
            'messages' => $this->chat->latestMessages($conversation, 100)->map(fn ($message) => ChatPresenter::message($message))->values()->all(),
            'readByCustomer' => $this->chat->readByOtherSide($conversation, $request->user()),
            'orders' => $request->user()->can('view-orders')
                ? $conversation->customer->orders()->latest('placed_at')->limit(5)->get(['id', 'number', 'status', 'payment_status', 'grand_total', 'currency', 'placed_at'])
                : collect(),
        ]);
    }

    public function updateStatus(Request $request, Conversation $conversation): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::enum(ConversationStatus::class)]]);
        $this->chat->setStatus($conversation, ConversationStatus::from($validated['status']), $request->user());

        return back()->with('toast', 'Conversation '.ConversationStatus::from($validated['status'])->label().'.');
    }

    /**
     * Keeps "Support online" lit for customers while a staff member has the inbox open.
     */
    public function heartbeat(): JsonResponse
    {
        $this->chat->staffHeartbeat();

        return response()->json([
            'open' => Conversation::query()->where('status', ConversationStatus::Open)->count(),
        ]);
    }

    /**
     * Unread customer messages per conversation (messages after the furthest staff read).
     *
     * @param  array<int, int>  $conversationIds
     * @return array<int, int>
     */
    private function unreadCounts(array $conversationIds): array
    {
        if ($conversationIds === []) {
            return [];
        }

        $lastRead = ConversationParticipant::query()
            ->whereIn('conversation_id', $conversationIds)
            ->where('role', 'staff')
            ->groupBy('conversation_id')
            ->selectRaw('conversation_id, MAX(last_read_message_id) as last_read')
            ->pluck('last_read', 'conversation_id');

        return collect($conversationIds)->mapWithKeys(fn (int $id): array => [$id => Message::query()
            ->where('conversation_id', $id)
            ->where('sender_type', 'customer')
            ->where('id', '>', (int) ($lastRead[$id] ?? 0))
            ->count()])->all();
    }
}
