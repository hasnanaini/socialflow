<?php

namespace App\Services\Publishing;

use App\Models\ScheduledPost;
use App\Models\WorkspaceNotification;
use App\Services\Publishing\Contracts\PlatformPublisherInterface;

class WhatsAppStatusReminderHandler implements PlatformPublisherInterface
{
    public function publish(ScheduledPost $scheduledPost): array
    {
        $title = $scheduledPost->post?->title ?: 'Konten WhatsApp Status';

        WorkspaceNotification::create([
            'workspace_id' => $scheduledPost->workspace_id,
            'title' => 'Pengingat WhatsApp Status',
            'message' => "\"{$title}\" siap diunggah manual ke WhatsApp Status sesuai jadwal ({$scheduledPost->scheduled_at->format('H:i')} {$scheduledPost->timezone}).",
            'type' => 'warning',
            'action_url' => route('whatsapp-status', [], false),
        ]);

        return [
            'status' => 'Reminder Sent',
            'http_status' => 200,
            'external_id' => null,
            'external_url' => null,
            'message' => 'Pengingat dikirim ke Dashboard. Silakan unduh media 9:16, salin caption, lalu tandai sudah diposting secara manual.',
            'retryable' => false,
            'payload' => ['reminder_sent_at' => now()->toIso8601String()],
        ];
    }
}
