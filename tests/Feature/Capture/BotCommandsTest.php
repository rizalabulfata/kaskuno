<?php

namespace Tests\Feature\Capture;

use App\Capture\ChannelManager;
use App\Capture\MessageRouter;
use App\Enums\ChannelProvider;
use App\Enums\DebtDirection;
use App\Enums\DebtStatus;
use App\Enums\InboundMessageType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\ChannelIdentity;
use App\Models\Debt;
use App\Models\InboundMessage;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\Concerns\FakeChatChannel;
use Tests\TestCase;

class BotCommandsTest extends TestCase
{
    use CreatesWorkspaces;
    use RefreshDatabase;

    public function test_bot_commands_return_expected_indonesian_responses(): void
    {
        $user = User::factory()->create();
        $workspace = $this->workspaceFor($user);

        $bca = Account::factory()->for($workspace)->for($user)->create([
            'name' => 'BCA',
            'balance' => 500_000,
            'include_in_total' => true,
        ]);
        Account::factory()->for($workspace)->for($user)->create([
            'name' => 'Deposito',
            'balance' => 1_000_000,
            'include_in_total' => false,
        ]);
        $cat = Category::factory()->for($workspace)->for($user)->create(['name' => 'Makan']);
        Budget::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'category_id' => $cat->id,
            'amount' => 200_000,
            'rollover' => false,
        ]);
        Transaction::factory()->for($workspace)->for($user)->create([
            'type' => TransactionType::Expense,
            'account_id' => $bca->id,
            'category_id' => $cat->id,
            'amount' => 50_000,
            'occurred_on' => now($workspace->timezone)->toDateString(),
        ]);
        Debt::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'direction' => DebtDirection::Payable,
            'counterparty' => 'Budi',
            'principal' => 100_000,
            'remaining' => 100_000,
            'started_on' => now($workspace->timezone)->toDateString(),
            'status' => DebtStatus::Active,
        ]);

        ChannelIdentity::factory()->create([
            'user_id' => $user->id,
            'provider' => ChannelProvider::Telegram,
            'external_id' => '101010',
            'default_workspace_id' => $workspace->id,
        ]);

        $fakeTelegram = new FakeChatChannel(ChannelProvider::Telegram);
        app(ChannelManager::class)->fake(ChannelProvider::Telegram, $fakeTelegram);
        $router = app(MessageRouter::class);

        $commands = ['/saldo', '/hariini', '/minggu', '/budget', '/akun', '/hutang', '/ws', '/bantuan'];
        foreach ($commands as $idx => $cmd) {
            $m = InboundMessage::recordIfNew(
                ChannelProvider::Telegram,
                "cmd:{$idx}",
                '101010',
                InboundMessageType::Command,
                ['text' => $cmd],
            );
            $this->assertNotNull($m);
            $router->route($m);
        }

        $this->assertCount(count($commands), $fakeTelegram->sent);
        // /saldo respects include_in_total
        $this->assertStringContainsString('Total: Rp 500.000', $fakeTelegram->sent[0]->text);
        // /hariini
        $this->assertStringContainsString('Keluar: Rp 50.000', $fakeTelegram->sent[1]->text);
        // /minggu
        $this->assertStringContainsString('Ringkasan 7 Hari', $fakeTelegram->sent[2]->text);
        // /budget
        $this->assertStringContainsString('Makan: 25%', $fakeTelegram->sent[3]->text);
        // /akun
        $this->assertStringContainsString('BCA', $fakeTelegram->sent[4]->text);
        // /hutang
        $this->assertStringContainsString('Rp 100.000', $fakeTelegram->sent[5]->text);
        // /ws
        $this->assertNotEmpty($fakeTelegram->sent[6]->buttons);
        // /bantuan
        $this->assertStringContainsString('Perintah KasKuno', $fakeTelegram->sent[7]->text);
    }
}
