<?php

namespace App\Services\Publishing;

use App\Services\Publishing\Contracts\PlatformPublisherInterface;

class PublisherFactory
{
    public function make(string $platform): PlatformPublisherInterface
    {
        return match ($platform) {
            'wordpress' => app(WordPressPublisher::class),
            'whatsapp' => app(WhatsAppStatusReminderHandler::class),
            default => app(SocialPlatformPublisher::class),
        };
    }
}
