<?php

namespace Tests\Unit\Capture;

use App\Capture\Presenters\DraftCardPresenter;
use App\Enums\DraftSource;
use App\Models\Account;
use App\Models\CaptureDraft;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class DraftCardPresenterTest extends TestCase
{
    use CreatesWorkspaces;
    use RefreshDatabase;

    public function test_presents_expense_and_low_confidence_card_with_short_callbacks(): void
    {
        $user = User::factory()->create();
        $workspace = $this->workspaceFor($user);
        $account = Account::factory()->for($workspace)->for($user)->create(['name' => 'GoPay']);
        $category = Category::factory()->for($workspace)->for($user)->create(['name' => 'Makan & Minum']);

        $draft = CaptureDraft::factory()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'source' => DraftSource::Telegram,
            'confidence' => 35,
            'parsed' => [
                'type' => 'expense',
                'amount' => 25_000,
                'occurred_on' => now()->toDateString(),
                'account_id' => $account->id,
                'category_id' => $category->id,
                'note' => 'kopi <script>',
                'items' => [],
                'confidence' => 35,
                'candidate_category_ids' => [],
            ],
        ]);

        $message = (new DraftCardPresenter)->present($draft, '12345');

        $this->assertStringContainsString('Pengeluaran', $message->text);
        $this->assertStringContainsString('Rp 25.000', $message->text);
        $this->assertStringContainsString('GoPay', $message->text);
        $this->assertStringContainsString('Makan &amp; Minum', $message->text);
        $this->assertStringContainsString('&lt;script&gt;', $message->text);
        $this->assertStringContainsString('Mohon cek nominal', $message->text);

        $this->assertCount(3, $message->buttons);
        foreach ($message->buttons as $button) {
            $this->assertLessThanOrEqual(64, strlen($button->callbackData));
        }
    }
}
