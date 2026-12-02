<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TelegramSetCommandsCommand extends Command
{
    protected $signature = 'telegram:set-commands';

    protected $description = 'Register Telegram bot slash commands in Indonesian';

    public function handle(): int
    {
        $token = (string) config('services.telegram.token', '');
        if ($token === '') {
            $this->error('TELEGRAM_BOT_TOKEN must be set.');

            return self::FAILURE;
        }

        $commands = [
            ['command' => 'bantuan', 'description' => 'Lihat daftar perintah & contoh'],
            ['command' => 'saldo', 'description' => 'Cek saldo semua akun'],
            ['command' => 'hariini', 'description' => 'Ringkasan transaksi hari ini'],
            ['command' => 'minggu', 'description' => 'Ringkasan 7 hari terakhir'],
            ['command' => 'budget', 'description' => 'Top 5 anggaran periode ini'],
            ['command' => 'akun', 'description' => 'Daftar akun aktif'],
            ['command' => 'hutang', 'description' => 'Ringkasan hutang & piutang'],
            ['command' => 'ws', 'description' => 'Pilih workspace aktif'],
            ['command' => 'undo', 'description' => 'Batalkan transaksi bot terakhir'],
            ['command' => 'batal', 'description' => 'Batalkan proses saat ini'],
            ['command' => 'putus', 'description' => 'Putuskan tautan akun chat'],
        ];

        $response = Http::baseUrl("https://api.telegram.org/bot{$token}")
            ->timeout(10)
            ->post('setMyCommands', ['commands' => $commands]);

        if ($response->failed() || ! $response->json('ok')) {
            $this->error('Failed to set commands: '.$response->body());

            return self::FAILURE;
        }

        $this->info('Telegram bot commands registered.');

        return self::SUCCESS;
    }
}
