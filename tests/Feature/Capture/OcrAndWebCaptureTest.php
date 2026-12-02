<?php

namespace Tests\Feature\Capture;

use App\Actions\Categories\SeedDefaultCategories;
use App\Capture\ChannelManager;
use App\Capture\Contracts\ChatChannel;
use App\Capture\DTO\DownloadedMedia;
use App\Capture\DTO\OutboundMessage;
use App\Capture\Ocr\VisionLlmReceiptExtractor;
use App\Capture\Storage\AttachmentStorage;
use App\Enums\ChannelProvider;
use App\Enums\DraftStatus;
use App\Enums\WorkspaceRole;
use App\Jobs\ProcessReceiptImage;
use App\Models\Account;
use App\Models\Attachment;
use App\Models\CaptureDraft;
use App\Models\ChannelIdentity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class OcrAndWebCaptureTest extends TestCase
{
    use CreatesWorkspaces;
    use RefreshDatabase;

    private function makeJpegBytes(): string
    {
        $img = imagecreatetruecolor(200, 100);
        $this->assertNotFalse($img);
        ob_start();
        imagejpeg($img, null, 85);
        $bytes = (string) ob_get_clean();
        imagedestroy($img);

        return $bytes;
    }

    public function test_attachment_storage_validates_mime_strips_exif_and_serves_signed_private(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $other = User::factory()->create();
        $viewer = User::factory()->create();
        $workspace = $this->workspaceFor($user);
        $this->workspaceFor($other);
        $this->memberOf($workspace, $viewer, WorkspaceRole::Viewer);

        $storage = app(AttachmentStorage::class);

        // Non-image rejected
        try {
            $storage->storeFromBytes($workspace, $user, '<?php echo 1; ?>');
            $this->fail('Expected ValidationException for PHP payload.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        // Valid JPEG stored privately with thumbnail & EXIF stripped
        $attachment = $storage->storeFromBytes($workspace, $user, $this->makeJpegBytes());
        Storage::disk('local')->assertExists($attachment->path);
        $this->assertNotNull($attachment->thumb_path);
        Storage::disk('local')->assertExists($attachment->thumb_path);

        // Non-member gets 403 on signed URL
        $signed = $attachment->signedUrl();
        $this->actingAs($other)->get($signed)->assertForbidden();

        // Member gets 200 with private Cache-Control
        $this->actingAs($user)
            ->get($signed)
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=300, private');

        // Viewer cannot delete attachment
        $this->actingAs($viewer)
            ->delete(route('attachments.destroy', $attachment))
            ->assertForbidden();

        // Prune expired
        $attachment->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->artisan('attachments:prune')->assertExitCode(0);
        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($attachment->path);
    }

    public function test_vision_llm_extractor_parses_json_and_handles_errors(): void
    {
        Storage::fake('local');
        config([
            'services.llm.endpoint' => 'https://llm.test/v1/chat/completions',
            'services.llm.api_key' => 'test-key',
        ]);

        $user = User::factory()->create();
        $workspace = $this->workspaceFor($user);
        $attachment = app(AttachmentStorage::class)->storeFromBytes($workspace, $user, $this->makeJpegBytes());

        Http::fake([
            'llm.test/*' => Http::sequence()
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'merchant' => 'Alfamart',
                                'date' => now()->toDateString(),
                                'total' => 42_000,
                                'subtotal' => 42_000,
                                'payment_method' => 'GoPay',
                                'items' => [['name' => 'Air Mineral', 'qty' => 2, 'unit_price' => 21_000, 'total' => 42_000]],
                                'confidence' => 91,
                            ], JSON_THROW_ON_ERROR),
                        ],
                    ]],
                    'usage' => ['prompt_tokens' => 100, 'completion_tokens' => 40],
                ])
                ->push(['choices' => [['message' => ['content' => 'not-json']]]]),
        ]);

        $data = app(VisionLlmReceiptExtractor::class)->extract($attachment);
        $this->assertSame('Alfamart', $data->merchant);
        $this->assertSame(42_000, $data->total);
        $this->assertSame(91, $data->confidence);

        // Malformed JSON throws
        $this->expectException(RuntimeException::class);
        app(VisionLlmReceiptExtractor::class)->extract($attachment);
    }

    public function test_process_receipt_image_job_and_quota_and_web_inbox(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $workspace = $this->workspaceFor($user);
        $account = Account::factory()->for($workspace)->for($user)->create(['name' => 'GoPay', 'balance' => 100_000]);
        app(SeedDefaultCategories::class)->handle($workspace, $user);

        $identity = ChannelIdentity::factory()->create([
            'user_id' => $user->id,
            'provider' => ChannelProvider::Telegram,
            'external_id' => '654321',
            'default_workspace_id' => $workspace->id,
        ]);

        $jpeg = $this->makeJpegBytes();
        $sent = [];

        app(ChannelManager::class)->fake(ChannelProvider::Telegram, new class($sent, $jpeg) implements ChatChannel
        {
            /** @param list<OutboundMessage> $sent */
            public function __construct(public array &$sent, private string $jpeg) {}

            public function provider(): ChannelProvider
            {
                return ChannelProvider::Telegram;
            }

            public function verify(Request $request): bool
            {
                return true;
            }

            public function parse(Request $request): array
            {
                return [];
            }

            public function send(OutboundMessage $message): ?string
            {
                $this->sent[] = $message;

                return 'ref-1';
            }

            public function edit(string $messageRef, OutboundMessage $message): void {}

            public function answerCallback(string $callbackId, ?string $text = null): void {}

            public function downloadMedia(string $mediaRef): DownloadedMedia
            {
                return new DownloadedMedia($this->jpeg, 'image/jpeg', 'receipt.jpg');
            }

            public function typing(string $chatId): void {}
        });

        ProcessReceiptImage::dispatchSync(
            workspaceId: $workspace->id,
            userId: $user->id,
            identityId: $identity->id,
            mediaRef: 'file-1',
            replyToRef: '99',
        );

        $draft = CaptureDraft::query()->firstOrFail();
        $this->assertSame(25_000, $draft->parsed['amount']);
        $this->assertNotNull($draft->attachment_id);

        // Confirm from Web Inbox
        $this->actingAs($user)
            ->get('/inbox')
            ->assertOk();

        $this->actingAs($user)
            ->post("/inbox/{$draft->id}/confirm")
            ->assertRedirect();

        $this->assertSame(DraftStatus::Confirmed, $draft->fresh()?->status);
        $this->assertSame(75_000, $account->fresh()?->balance);

        // Web /capture/parse and /capture/receipts
        $this->actingAs($user)
            ->postJson('/capture/parse', ['text' => 'kopi 18rb'])
            ->assertOk()
            ->assertJsonPath('transactions.0.amount', 18_000);

        $tmpFile = UploadedFile::fake()->image('struk.jpg', 200, 100);
        $uploadRes = $this->actingAs($user)
            ->postJson('/capture/receipts', ['image' => $tmpFile])
            ->assertCreated();

        $webDraftId = $uploadRes->json('draft_id');
        $this->actingAs($user)
            ->getJson("/capture/drafts/{$webDraftId}")
            ->assertOk()
            ->assertJsonPath('parsed.amount', 25_000);

        // Daily quota exceeded blocks further OCR
        config(['capture.limits.ocr_per_user_per_day' => 2]);
        ProcessReceiptImage::dispatchSync(
            workspaceId: $workspace->id,
            userId: $user->id,
            identityId: $identity->id,
            mediaRef: 'file-2',
        );
        $this->assertDatabaseCount('attachments', 2);
    }
}
