<?php

namespace App\Capture;

use App\Actions\Capture\LinkChannelIdentity;
use App\Capture\Commands\AccountsCommand;
use App\Capture\Commands\BudgetCommand;
use App\Capture\Commands\CancelCommand;
use App\Capture\Commands\DebtsCommand;
use App\Capture\Commands\HelpCommand;
use App\Capture\Commands\SaldoCommand;
use App\Capture\Commands\TodayCommand;
use App\Capture\Commands\UndoCommand;
use App\Capture\Commands\UnlinkCommand;
use App\Capture\Commands\WeekCommand;
use App\Capture\Commands\WorkspaceCommand;
use App\Capture\Contracts\CommandHandler;
use App\Capture\DTO\OutboundMessage;
use App\Capture\Handlers\CallbackHandler;
use App\Capture\Handlers\ReplyStateHandler;
use App\Capture\Handlers\TextCaptureHandler;
use App\Enums\ChannelProvider;
use App\Enums\InboundMessageStatus;
use App\Enums\InboundMessageType;
use App\Enums\WorkspacePermission;
use App\Jobs\ProcessReceiptImage;
use App\Models\ChannelIdentity;
use App\Models\InboundMessage;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Cache;
use Throwable;

class MessageRouter
{
    /** @var array<string, CommandHandler> */
    private array $commandMap = [];

    public function __construct(
        private readonly ChannelManager $channels,
        private readonly LinkChannelIdentity $linkIdentity,
        private readonly TextCaptureHandler $textCapture,
        private readonly CallbackHandler $callbackHandler,
        private readonly ReplyStateHandler $replyState,
        HelpCommand $help,
        SaldoCommand $saldo,
        TodayCommand $today,
        WeekCommand $week,
        BudgetCommand $budget,
        AccountsCommand $accounts,
        DebtsCommand $debts,
        WorkspaceCommand $workspace,
        UnlinkCommand $unlink,
        CancelCommand $cancel,
        UndoCommand $undo,
    ) {
        $handlers = [
            $help,
            $saldo,
            $today,
            $week,
            $budget,
            $accounts,
            $debts,
            $workspace,
            $unlink,
            $cancel,
            $undo,
        ];

        foreach ($handlers as $handler) {
            foreach ($handler->names() as $name) {
                $this->commandMap[$name] = $handler;
            }
        }
    }

    public function route(InboundMessage $message): void
    {
        $message->forceFill(['status' => InboundMessageStatus::Processing])->save();
        $channel = $this->channels->channel($message->provider);

        try {
            /** @var array<string, mixed> $payload */
            $payload = $message->payload;
            $text = isset($payload['text']) && is_string($payload['text']) ? trim($payload['text']) : '';
            $username = isset($payload['username']) && is_string($payload['username']) ? $payload['username'] : null;

            if ($this->tryHandleLinkCommand($message->provider, $message->external_chat_id, $text, $username)) {
                $message->forceFill([
                    'status' => InboundMessageStatus::Done,
                    'processed_at' => now(),
                ])->save();

                return;
            }

            $identity = ChannelIdentity::query()
                ->where('provider', $message->provider->value)
                ->where('external_id', $message->external_chat_id)
                ->first();

            if ($identity === null) {
                $this->handleUnknownSender($message);

                return;
            }

            $identity->forceFill(['last_seen_at' => now()])->save();
            $message->forceFill(['identity_id' => $identity->id])->save();

            $user = $identity->user;
            $workspace = $this->resolveWorkspace($identity, $user);

            if ($workspace === null) {
                $channel->send(new OutboundMessage(
                    chatId: $identity->external_id,
                    text: (string) __('capture.viewer_blocked', [], 'id'),
                ));
                $message->forceFill([
                    'status' => InboundMessageStatus::Ignored,
                    'processed_at' => now(),
                ])->save();

                return;
            }

            if ($message->type === InboundMessageType::Command) {
                $this->handleCommand($identity, $user, $workspace, $text);
                $message->forceFill([
                    'status' => InboundMessageStatus::Done,
                    'processed_at' => now(),
                ])->save();

                return;
            }

            if ($message->type === InboundMessageType::Callback) {
                $callbackId = isset($payload['callback_id']) && is_string($payload['callback_id']) ? $payload['callback_id'] : null;
                $callbackData = isset($payload['callback_data']) && is_string($payload['callback_data']) ? $payload['callback_data'] : '';
                $replyToRef = isset($payload['reply_to_ref']) && is_string($payload['reply_to_ref']) ? $payload['reply_to_ref'] : null;
                $this->callbackHandler->handle($identity, $user, $callbackId, $callbackData, $replyToRef);
                $message->forceFill([
                    'status' => InboundMessageStatus::Done,
                    'processed_at' => now(),
                ])->save();

                return;
            }

            if (! $user->hasWorkspacePermission($workspace, WorkspacePermission::CreateTransaction)) {
                $channel->send(new OutboundMessage(
                    chatId: $identity->external_id,
                    text: (string) __('capture.viewer_blocked', [], 'id'),
                ));
                $message->forceFill([
                    'status' => InboundMessageStatus::Ignored,
                    'processed_at' => now(),
                ])->save();

                return;
            }

            if ($message->type === InboundMessageType::Unsupported) {
                $channel->send(new OutboundMessage(
                    chatId: $identity->external_id,
                    text: (string) __('capture.unsupported_message', [], 'id'),
                ));
                $message->forceFill([
                    'status' => InboundMessageStatus::Ignored,
                    'processed_at' => now(),
                ])->save();

                return;
            }

            if ($message->type === InboundMessageType::Text) {
                $replyToRef = isset($payload['reply_to_ref']) && is_string($payload['reply_to_ref']) ? $payload['reply_to_ref'] : null;
                if (! $this->replyState->tryHandle($identity, $text)) {
                    $this->textCapture->handle($identity, $user, $workspace, $text, $replyToRef);
                }

                $message->forceFill([
                    'status' => InboundMessageStatus::Done,
                    'processed_at' => now(),
                ])->save();

                return;
            }

            $mediaRef = isset($payload['media_ref']) && is_string($payload['media_ref']) ? $payload['media_ref'] : null;
            $replyToRef = isset($payload['reply_to_ref']) && is_string($payload['reply_to_ref']) ? $payload['reply_to_ref'] : null;

            if ($mediaRef !== null && $mediaRef !== '') {
                ProcessReceiptImage::dispatch(
                    workspaceId: $workspace->id,
                    userId: $user->id,
                    identityId: $identity->id,
                    mediaRef: $mediaRef,
                    replyToRef: $replyToRef,
                )->onQueue((string) config('capture.queue', 'capture'));
            }

            $message->forceFill([
                'status' => InboundMessageStatus::Done,
                'processed_at' => now(),
            ])->save();
        } catch (Throwable $e) {
            report($e);
            $message->forceFill([
                'status' => InboundMessageStatus::Failed,
                'error' => mb_substr($e->getMessage(), 0, 500),
                'processed_at' => now(),
            ])->save();

            $channel->send(new OutboundMessage(
                chatId: $message->external_chat_id,
                text: (string) __('capture.unexpected_error', [], 'id'),
            ));
        }
    }

    private function tryHandleLinkCommand(
        ChannelProvider $provider,
        string $chatId,
        string $text,
        ?string $username,
    ): bool {
        if ($text === '') {
            return false;
        }

        $code = null;
        if (preg_match('/^\/start\s+([A-Za-z0-9]{6})$/i', $text, $matches) === 1) {
            $code = $matches[1];
        } elseif (preg_match('/^(?:\/link|link)\s+([A-Za-z0-9]{6})$/i', $text, $matches) === 1) {
            $code = $matches[1];
        }

        if ($code === null) {
            return false;
        }

        $result = $this->linkIdentity->handle($provider, $chatId, $code, $username);
        $this->channels->channel($provider)->send(new OutboundMessage(
            chatId: $chatId,
            text: $result['message'],
        ));

        return true;
    }

    private function handleUnknownSender(InboundMessage $message): void
    {
        $hash = hash('sha256', $message->external_chat_id);
        $cacheKey = "capture:unknown:{$message->provider->value}:{$hash}";

        if (Cache::add($cacheKey, true, now()->addHour())) {
            $this->channels->channel($message->provider)->send(new OutboundMessage(
                chatId: $message->external_chat_id,
                text: (string) __('capture.unknown_sender', [], 'id'),
            ));
        }

        $message->forceFill([
            'status' => InboundMessageStatus::Ignored,
            'processed_at' => now(),
        ])->save();
    }

    private function resolveWorkspace(ChannelIdentity $identity, User $user): ?Workspace
    {
        $candidateIds = array_filter([
            $identity->default_workspace_id,
            $user->current_workspace_id,
        ]);

        foreach ($candidateIds as $id) {
            $ws = Workspace::query()->whereNull('archived_at')->find($id);
            if ($ws !== null && $user->roleIn($ws) !== null) {
                return $ws;
            }
        }

        $personal = $user->personalWorkspace();
        if ($personal !== null && $user->roleIn($personal) !== null) {
            return $personal;
        }

        return null;
    }

    private function handleCommand(
        ChannelIdentity $identity,
        User $user,
        Workspace $workspace,
        string $text,
    ): void {
        $normalized = ltrim(mb_strtolower(trim($text)), '/');
        if ($normalized === 'hari ini') {
            $commandName = 'hari ini';
            $args = '';
        } else {
            $parts = preg_split('/\s+/', $normalized, 2) ?: [];
            $commandName = $parts[0] ?? 'bantuan';
            $commandName = explode('@', $commandName)[0];
            $args = $parts[1] ?? '';
        }

        $handler = $this->commandMap[$commandName] ?? $this->commandMap['bantuan'];
        $reply = $handler->handle($identity, $user, $workspace, $args);

        $this->channels->channel($identity->provider)->send($reply);
    }
}
