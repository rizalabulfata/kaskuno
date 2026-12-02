<?php

namespace Tests\Feature\Capture;

use App\Capture\Channels\TelegramChannel;
use App\Capture\Channels\WhatsAppChannel;
use App\Enums\ChannelProvider;
use App\Models\CaptureDraft;
use App\Models\ChannelIdentity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class CaptureSecurityTest extends TestCase
{
    use CreatesWorkspaces;
    use RefreshDatabase;

    public function test_rejects_bad_webhook_signatures(): void
    {
        config([
            'services.telegram.webhook_secret' => 'tg-sec',
            'services.whatsapp.app_secret' => 'wa-sec',
        ]);

        $this->postJson('/webhooks/telegram', ['update_id' => 1], [
            'X-Telegram-Bot-Api-Secret-Token' => 'invalid',
        ])->assertForbidden();

        $this->postJson('/webhooks/whatsapp', ['entry' => []], [
            'X-Hub-Signature-256' => 'sha256=invalid',
        ])->assertForbidden();
    }

    public function test_blocks_cross_workspace_inbox_confirm_and_rejects_non_image_web_upload(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $wsOwner = $this->workspaceFor($owner);
        $this->workspaceFor($attacker);

        $draft = CaptureDraft::factory()->create([
            'workspace_id' => $wsOwner->id,
            'user_id' => $owner->id,
        ]);

        $this->actingAs($attacker)
            ->post("/inbox/{$draft->id}/confirm")
            ->assertForbidden();

        $fakeScript = UploadedFile::fake()->createWithContent('evil.php', '<?php phpinfo();');
        $this->actingAs($attacker)
            ->postJson('/capture/receipts', ['image' => $fakeScript])
            ->assertUnprocessable();
    }

    public function test_whatsapp_media_download_blocks_ssrf_hosts(): void
    {
        config([
            'services.whatsapp.access_token' => 'token',
            'services.whatsapp.phone_number_id' => '123',
        ]);

        Http::fake([
            'graph.facebook.com/*' => Http::response(['url' => 'http://169.254.169.254/latest/meta-data', 'mime_type' => 'image/jpeg']),
        ]);

        $this->expectException(RuntimeException::class);
        (new WhatsAppChannel)->downloadMedia('media-1');
    }

    public function test_html_injection_is_escaped_and_channel_settings_isolated(): void
    {
        $this->assertSame('&lt;b&gt;xss&lt;/b&gt;', TelegramChannel::escapeHtml('<b>xss</b>'));

        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->workspaceFor($owner);
        $this->workspaceFor($other);

        $identity = ChannelIdentity::factory()->create([
            'user_id' => $owner->id,
            'provider' => ChannelProvider::Telegram,
        ]);

        $this->actingAs($other)
            ->delete("/settings/channels/{$identity->id}")
            ->assertForbidden();
    }
}
