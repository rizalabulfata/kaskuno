<?php

namespace App\Capture;

use App\Capture\Channels\TelegramChannel;
use App\Capture\Channels\WhatsAppChannel;
use App\Capture\Contracts\ChatChannel;
use App\Enums\ChannelProvider;
use InvalidArgumentException;

class ChannelManager
{
    /** @var array<string, ChatChannel> */
    private array $fakes = [];

    public function channel(ChannelProvider $provider): ChatChannel
    {
        if (isset($this->fakes[$provider->value])) {
            return $this->fakes[$provider->value];
        }

        return match ($provider) {
            ChannelProvider::Telegram => app(TelegramChannel::class),
            ChannelProvider::Whatsapp => app(WhatsAppChannel::class),
        };
    }

    public function driver(string $provider): ChatChannel
    {
        $enum = ChannelProvider::tryFrom($provider);
        if ($enum === null) {
            throw new InvalidArgumentException("Unsupported channel provider [{$provider}].");
        }

        return $this->channel($enum);
    }

    public function fake(ChannelProvider $provider, ChatChannel $channel): void
    {
        $this->fakes[$provider->value] = $channel;
    }

    public function clearFakes(): void
    {
        $this->fakes = [];
    }
}
