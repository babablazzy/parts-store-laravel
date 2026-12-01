<?php

namespace Tests\Feature\Support;

use App\Enums\ConversationStatus;
use App\Events\Chat\MessageSent;
use App\Events\Chat\MessagesRead;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\Chat\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesTestImages;
use Tests\TestCase;

class SupportChatTest extends TestCase
{
    use CreatesTestImages, RefreshDatabase;

    private User $customer;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Event::fake([MessageSent::class, MessagesRead::class]);
        Storage::fake('local');
        Storage::fake('public');
        config(['store.chat.enabled' => true]);
        $this->customer = User::factory()->create();
        $this->staff = User::factory()->admin()->create();
    }

    private function startConversation(string $body = 'Do you have the LG EAX67209001 board?'): Conversation
    {
        $this->actingAs($this->customer)->postJson(route('account.support.store'), ['subject' => 'Power board', 'body' => $body])->assertCreated();

        return Conversation::query()->latest('id')->firstOrFail();
    }

    public function test_customers_start_conversations_and_messages_are_broadcast_privately(): void
    {
        $conversation = $this->startConversation();

        $this->assertSame($this->customer->id, $conversation->user_id);
        $this->assertSame(ConversationStatus::Open, $conversation->status);
        $this->assertSame('customer', $conversation->messages()->sole()->sender_type->value);
        Event::assertDispatched(MessageSent::class, function (MessageSent $event) use ($conversation): bool {
            $channels = collect($event->broadcastOn())->map(fn ($channel) => $channel->name)->all();

            return $channels === ["private-conversations.{$conversation->id}", 'private-support.inbox']
                && ! str_contains(json_encode($event->broadcastWith()), $this->customer->email);
        });

        $this->actingAs($this->customer)->get(route('account.support'))->assertOk()->assertSee('Power board')->assertSee('LG EAX67209001');
    }

    public function test_customers_cannot_see_or_post_in_other_customers_conversations(): void
    {
        $conversation = $this->startConversation();
        $other = User::factory()->create();

        $this->actingAs($other)->getJson(route('support.messages.index', $conversation))->assertForbidden();
        $this->actingAs($other)->postJson(route('support.messages.store', $conversation), ['body' => 'hello'])->assertForbidden();
        $this->actingAs($other)->postJson(route('support.messages.read', $conversation), ['message_id' => 1])->assertForbidden();
        $this->actingAs($other)->get(route('admin.support.show', $conversation))->assertForbidden();
        $this->actingAs($other)->get(route('account.support', ['conversation' => $conversation->id]))->assertOk()->assertDontSee('LG EAX67209001');
    }

    public function test_staff_reply_from_the_inbox_and_are_auto_assigned(): void
    {
        $conversation = $this->startConversation();

        $this->actingAs($this->staff)->get(route('admin.support.index'))->assertOk()->assertSee($this->customer->name);
        $this->actingAs($this->staff)->get(route('admin.support.show', $conversation))->assertOk()->assertSee('LG EAX67209001');
        $this->actingAs($this->staff)->postJson(route('support.messages.store', $conversation), ['body' => 'Yes, in stock.'])
            ->assertCreated()
            ->assertJsonPath('message.sender_type', 'staff');

        $this->assertSame($this->staff->id, $conversation->refresh()->assigned_to);
        $this->assertSame(1, app(ChatService::class)->unreadCount($conversation, $this->customer));
    }

    public function test_customers_cannot_open_the_inbox(): void
    {
        $conversation = $this->startConversation();
        $productManager = User::factory()->create();

        $this->actingAs($productManager)->get(route('admin.support.index'))->assertForbidden();
        $this->actingAs($productManager)->getJson(route('support.messages.index', $conversation))->assertForbidden();
    }

    public function test_private_channels_only_admit_the_owner_and_support_staff(): void
    {
        $conversation = $this->startConversation();
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'key', 'broadcasting.connections.reverb.secret' => 'secret', 'broadcasting.connections.reverb.app_id' => '1']);
        require base_path('routes/channels.php');

        $auth = fn (User $user, string $channel) => $this->actingAs($user)->post('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => $channel]);

        $auth($this->customer, "private-conversations.{$conversation->id}")->assertOk();
        $auth($this->staff, "private-conversations.{$conversation->id}")->assertOk();
        $auth(User::factory()->create(), "private-conversations.{$conversation->id}")->assertForbidden();
        $auth($this->customer, 'private-support.inbox')->assertForbidden();
        $auth($this->staff, 'private-support.inbox')->assertOk();
    }

    public function test_attachments_are_validated_and_private_files_need_access(): void
    {
        $conversation = $this->startConversation();

        $this->actingAs($this->customer)->postJson(route('support.messages.store', $conversation), ['attachment' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])
            ->assertUnprocessable()->assertJsonValidationErrors('attachment');
        $this->actingAs($this->customer)->postJson(route('support.messages.store', $conversation), ['attachment' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf')])
            ->assertUnprocessable();

        $this->actingAs($this->customer)->postJson(route('support.messages.store', $conversation), ['attachment' => $this->pngUpload('board.png')])
            ->assertCreated()->assertJsonPath('message.type', 'image')->assertJsonPath('message.attachments.0.is_image', true);

        $pdf = UploadedFile::fake()->createWithContent('invoice.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $response = $this->actingAs($this->customer)->postJson(route('support.messages.store', $conversation), ['body' => 'My receipt', 'attachment' => $pdf])->assertCreated();
        $attachmentId = $response->json('message.attachments.0.id');

        $this->actingAs($this->customer)->get(route('support.attachments.show', $attachmentId))->assertOk()->assertDownload('invoice.pdf');
        $this->actingAs($this->staff)->get(route('support.attachments.show', $attachmentId))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('support.attachments.show', $attachmentId))->assertForbidden();
    }

    public function test_read_receipts_are_recorded_and_broadcast(): void
    {
        $conversation = $this->startConversation();
        $reply = app(ChatService::class)->send($conversation, $this->staff, 'We have it.');

        $this->actingAs($this->customer)->postJson(route('support.messages.read', $conversation), ['message_id' => $reply->id])->assertOk();

        $this->assertSame(0, app(ChatService::class)->unreadCount($conversation, $this->customer));
        $this->assertSame($reply->id, app(ChatService::class)->readByOtherSide($conversation, $this->staff));
        Event::assertDispatched(MessagesRead::class, fn (MessagesRead $event) => $event->readerRole === 'customer' && $event->lastReadMessageId === $reply->id);
    }

    public function test_history_can_be_reloaded_after_a_reconnect_and_resends_are_not_duplicated(): void
    {
        $conversation = $this->startConversation();
        $firstId = $conversation->messages()->value('id');
        app(ChatService::class)->send($conversation, $this->staff, 'Reply one');
        app(ChatService::class)->send($conversation, $this->staff, 'Reply two');

        $this->actingAs($this->customer)->getJson(route('support.messages.index', [$conversation, 'after' => $firstId]))
            ->assertOk()
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.1.body', 'Reply two');

        $clientId = (string) Str::uuid();
        $this->actingAs($this->customer)->postJson(route('support.messages.store', $conversation), ['body' => 'Thanks', 'client_id' => $clientId])->assertCreated();
        $this->actingAs($this->customer)->postJson(route('support.messages.store', $conversation), ['body' => 'Thanks', 'client_id' => $clientId])->assertCreated();

        $this->assertSame(1, Message::query()->where('client_id', $clientId)->count());
    }

    public function test_resolving_and_reopening_conversations(): void
    {
        $conversation = $this->startConversation();

        $this->actingAs($this->staff)->post(route('admin.support.status', $conversation), ['status' => 'resolved']);
        $this->assertSame(ConversationStatus::Resolved, $conversation->refresh()->status);
        $this->assertSame('system', $conversation->messages()->reorder('id', 'desc')->first()->sender_type->value);

        // The customer writing again reopens it.
        app(ChatService::class)->send($conversation, $this->customer, 'One more question');
        $this->assertSame(ConversationStatus::Open, $conversation->refresh()->status);
    }

    public function test_chat_can_be_switched_off(): void
    {
        config(['store.chat.enabled' => false]);

        $this->actingAs($this->customer)->postJson(route('account.support.store'), ['body' => 'Hello'])->assertForbidden();
        $this->actingAs($this->customer)->get(route('account.support'))->assertOk()->assertSee('Live chat is switched off');
    }
}
