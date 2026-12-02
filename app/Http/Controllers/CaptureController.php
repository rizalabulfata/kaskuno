<?php

namespace App\Http\Controllers;

use App\Capture\DTO\ParsedTransaction;
use App\Capture\Parsers\TextTransactionParser;
use App\Capture\Storage\AttachmentStorage;
use App\Enums\DraftSource;
use App\Enums\DraftStatus;
use App\Enums\WorkspacePermission;
use App\Jobs\ProcessReceiptImage;
use App\Models\CaptureDraft;
use App\Models\Workspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaptureController extends Controller
{
    public function parse(Request $request, TextTransactionParser $parser): JsonResponse
    {
        abort_unless((bool) config('capture.enabled'), 404);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null, 403);
        abort_unless($user->hasWorkspacePermission($workspace, WorkspacePermission::CreateTransaction), 403);

        /** @var array{text: string} $validated */
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:2000'],
        ]);

        $result = $parser->parse($validated['text'], $workspace);

        return response()->json([
            'transactions' => array_map(
                fn (ParsedTransaction $tx): array => $tx->toArray(),
                $result['transactions'],
            ),
            'unsupported_intent' => $result['unsupported_intent'],
            'future_date_rejected' => $result['future_date_rejected'],
        ]);
    }

    public function storeReceipt(Request $request, AttachmentStorage $storage): JsonResponse
    {
        abort_unless((bool) config('capture.enabled'), 404);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null, 403);
        abort_unless($user->hasWorkspacePermission($workspace, WorkspacePermission::CreateTransaction), 403);

        $maxKb = (int) config('capture.ocr.max_image_mb', 10) * 1024;
        $request->validate([
            'image' => ['required', 'file', "max:{$maxKb}"],
        ]);

        $file = $request->file('image');
        abort_unless($file !== null, 422);

        $bytes = (string) file_get_contents($file->getRealPath());
        $attachment = $storage->storeFromBytes($workspace, $user, $bytes, $file->getClientOriginalName());

        $draft = CaptureDraft::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'source' => DraftSource::Web,
            'input_type' => 'image',
            'attachment_id' => $attachment->id,
            'parsed' => [
                'type' => 'expense',
                'amount' => null,
                'occurred_on' => now($workspace->timezone ?: 'Asia/Jakarta')->toDateString(),
            ],
            'confidence' => 0,
            'status' => DraftStatus::Pending,
            'expires_at' => now()->addHours((int) config('capture.draft_ttl_hours', 24)),
        ]);

        ProcessReceiptImage::dispatch(
            workspaceId: $workspace->id,
            userId: $user->id,
            existingDraftId: $draft->id,
        )->onQueue((string) config('capture.queue', 'capture'));

        return response()->json([
            'draft_id' => $draft->id,
        ], 201);
    }

    public function showDraft(Request $request, CaptureDraft $draft): JsonResponse
    {
        abort_unless((bool) config('capture.enabled'), 404);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null && $draft->workspace_id === $workspace->id, 403);

        return response()->json([
            'id' => $draft->id,
            'status' => $draft->status->value,
            'parsed' => $draft->parsed,
            'confidence' => $draft->confidence,
            'attachment_url' => $draft->attachment?->signedUrl(),
        ]);
    }
}
