<?php

namespace App\Http\Controllers;

use App\Actions\Capture\ConfirmDraft;
use App\Actions\Capture\RejectDraft;
use App\Enums\DraftStatus;
use App\Enums\WorkspacePermission;
use App\Models\CaptureDraft;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class InboxController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless((bool) config('capture.enabled'), 404);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null, 403);
        abort_unless($user->roleIn($workspace) !== null, 403);

        $drafts = CaptureDraft::query()
            ->inWorkspace($workspace)
            ->where('status', DraftStatus::Pending->value)
            ->where('expires_at', '>', now())
            ->with(['attachment', 'user:id,name'])
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(function (CaptureDraft $draft): array {
                return [
                    'id' => $draft->id,
                    'source' => $draft->source->value,
                    'source_label' => $draft->source->label(),
                    'input_type' => $draft->input_type,
                    'raw_text' => $draft->raw_text,
                    'confidence' => $draft->confidence,
                    'parsed' => $draft->parsed,
                    'attachment_url' => $draft->attachment?->signedUrl(),
                    'attachment_thumb_url' => $draft->attachment !== null
                        ? $draft->attachment->signedUrl().'&thumb=1'
                        : null,
                    'created_by_name' => $draft->user->name,
                    'created_at' => $draft->created_at?->toIso8601String(),
                ];
            })
            ->values();

        return Inertia::render('inbox/Index', [
            'drafts' => $drafts,
        ]);
    }

    public function confirm(Request $request, CaptureDraft $draft, ConfirmDraft $action): RedirectResponse
    {
        abort_unless((bool) config('capture.enabled'), 404);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null && $draft->workspace_id === $workspace->id, 403);
        abort_unless($user->hasWorkspacePermission($workspace, WorkspacePermission::CreateTransaction), 403);

        $action->handle($draft);
        Cache::forget("capture:inbox_count:{$workspace->id}");

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Draf berhasil disimpan ke transaksi.',
        ]);
    }

    public function reject(Request $request, CaptureDraft $draft, RejectDraft $action): RedirectResponse
    {
        abort_unless((bool) config('capture.enabled'), 404);

        $user = $request->user();
        $workspace = Workspace::current();
        abort_unless($user !== null && $workspace !== null && $draft->workspace_id === $workspace->id, 403);
        abort_unless(
            $draft->user_id === $user->id
            || $user->hasWorkspacePermission($workspace, WorkspacePermission::EditOthersTransaction),
            403,
        );

        $action->handle($draft);
        Cache::forget("capture:inbox_count:{$workspace->id}");

        return back()->with('toast', [
            'type' => 'info',
            'message' => 'Draf dibuang.',
        ]);
    }
}
