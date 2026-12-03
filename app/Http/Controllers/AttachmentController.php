<?php

namespace App\Http\Controllers;

use App\Capture\Storage\AttachmentStorage;
use App\Enums\WorkspacePermission;
use App\Models\Attachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class AttachmentController extends Controller
{
    public function show(Request $request, Attachment $attachment): Response
    {
        $user = $request->user();
        abort_unless($user !== null && $user->roleIn($attachment->workspace) !== null, 403);

        $useThumb = $request->boolean('thumb') && $attachment->thumb_path !== null;
        $path = $useThumb ? (string) $attachment->thumb_path : $attachment->path;
        $disk = Storage::disk($attachment->disk);

        abort_unless($disk->exists($path), 404);

        $etag = '"'.$attachment->sha256.($useThumb ? '-thumb' : '').'"';
        if ($request->headers->get('If-None-Match') === $etag) {
            return response('', 304, [
                'ETag' => $etag,
                'Cache-Control' => 'private, max-age=300',
            ]);
        }

        return $disk->response($path, null, [
            'Content-Type' => $attachment->mime,
            'Cache-Control' => 'private, max-age=300',
            'ETag' => $etag,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, Attachment $attachment, AttachmentStorage $storage): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $workspace = $attachment->workspace;
        $canDelete = $user->hasWorkspacePermission($workspace, WorkspacePermission::EditOthersTransaction)
            || ($user->hasWorkspacePermission($workspace, WorkspacePermission::EditOwnTransaction) && $attachment->user_id === $user->id);

        abort_unless($canDelete, 403);

        $storage->deleteFiles($attachment);

        return back()->with('toast', [
            'type' => 'info',
            'message' => 'Foto struk dihapus.',
        ]);
    }
}
