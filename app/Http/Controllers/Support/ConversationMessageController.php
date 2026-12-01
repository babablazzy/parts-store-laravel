<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\MessageAttachment;
use App\Services\Chat\ChatPresenter;
use App\Services\Chat\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * JSON endpoints used by both the customer chat and the staff inbox. Access
 * is decided by ConversationPolicy, so customers only reach their own conversations.
 */
class ConversationMessageController extends Controller
{
    public function __construct(private ChatService $chat) {}

    /**
     * Messages after ?after=<id>, used for history and to catch up after a reconnect.
     */
    public function index(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);
        $after = max(0, (int) $request->integer('after'));

        return response()->json([
            'messages' => $this->chat->messagesAfter($conversation, $after)->map(fn ($message) => ChatPresenter::message($message))->values(),
            'conversation' => ChatPresenter::conversation($conversation),
            'read_by_other_side' => $this->chat->readByOtherSide($conversation, $request->user()),
            'support_online' => $this->chat->isSupportOnline(),
        ]);
    }

    public function store(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('reply', $conversation);

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:4000'],
            'attachment' => ['nullable', 'file', 'max:'.(int) config('store.chat.max_attachment_kb'), 'mimes:'.implode(',', array_keys(ChatService::ALLOWED_FILES))],
            'client_id' => ['nullable', 'uuid'],
        ]);

        $message = $this->chat->send($conversation, $request->user(), $validated['body'] ?? null, $request->file('attachment'), $validated['client_id'] ?? null);

        return response()->json(['message' => ChatPresenter::message($message)], 201);
    }

    public function read(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);
        $validated = $request->validate(['message_id' => ['required', 'integer', 'min:1']]);

        $this->chat->markRead($conversation, $request->user(), (int) $validated['message_id']);

        return response()->json(['ok' => true]);
    }

    /**
     * Download an attachment after checking the viewer may see its conversation.
     */
    public function attachment(MessageAttachment $attachment): Response
    {
        $attachment->loadMissing('message.conversation');
        Gate::authorize('view', $attachment->message->conversation);

        if ($attachment->disk === 'local') {
            abort_unless(Storage::disk('local')->exists($attachment->path), 404);

            return Storage::disk('local')->download($attachment->path, $attachment->original_name, [
                'Content-Type' => $attachment->mime_type,
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        abort_if(blank($attachment->url), 404);

        return redirect()->away(str_starts_with((string) $attachment->url, 'http') ? (string) $attachment->url : asset((string) $attachment->url));
    }
}
