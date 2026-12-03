<?php

namespace App\Jobs;

use App\Models\PublicationLog;
use App\Models\ScheduledPost;
use App\Models\UsageRecord;
use App\Services\Publishing\PublisherFactory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessScheduledPostJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public int $scheduledPostId
    ) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(PublisherFactory $publisherFactory): void
    {
        $scheduledPost = ScheduledPost::query()
            ->with(['post.mediaFile', 'postPlatform.socialAccount', 'postPlatform.wordpressSite'])
            ->find($this->scheduledPostId);

        if (! $scheduledPost) {
            return;
        }

        // Idempotency guard: never re-publish a job already published or externally confirmed
        if (in_array($scheduledPost->status, ['Published', 'Published Manually', 'Cancelled'], true)
            || $scheduledPost->external_post_id !== null) {
            return;
        }

        $claimed = ScheduledPost::query()
            ->where('id', $scheduledPost->id)
            ->whereIn('status', ['Pending', 'Scheduled Reminder', 'Failed'])
            ->update([
                'status' => 'Processing',
                'attempts' => $scheduledPost->attempts + 1,
                'updated_at' => now(),
            ]);

        if ($claimed === 0) {
            return;
        }

        $scheduledPost->refresh();

        $adapter = $publisherFactory->make($scheduledPost->platform);
        $result = $adapter->publish($scheduledPost);

        PublicationLog::create([
            'workspace_id' => $scheduledPost->workspace_id,
            'scheduled_post_id' => $scheduledPost->id,
            'attempt_number' => $scheduledPost->attempts,
            'status' => $result['status'],
            'http_status' => $result['http_status'],
            'message' => $result['message'],
            'response_payload' => $result['payload'],
        ]);

        if ($result['status'] === 'Published') {
            $scheduledPost->update([
                'status' => 'Published',
                'published_at' => now(),
                'external_post_id' => $result['external_id'],
                'external_post_url' => $result['external_url'],
                'last_error' => null,
            ]);

            UsageRecord::query()
                ->where('workspace_id', $scheduledPost->workspace_id)
                ->where('period', now()->format('Y-m'))
                ->increment('posts_published_count');

            return;
        }

        if ($result['status'] === 'Reminder Sent') {
            $scheduledPost->update([
                'status' => 'Reminder Sent',
                'note' => $result['message'],
                'last_error' => null,
            ]);

            return;
        }

        $finalStatus = (! $result['retryable'] || $scheduledPost->attempts >= $scheduledPost->max_attempts)
            ? ($result['retryable'] ? 'Failed' : 'Needs Action')
            : 'Failed';

        $scheduledPost->update([
            'status' => $finalStatus,
            'last_error' => $result['message'],
        ]);

        if ($result['retryable'] && $scheduledPost->attempts < $scheduledPost->max_attempts) {
            $delay = $this->backoff()[$scheduledPost->attempts - 1] ?? 300;
            $this->release($delay);
        }
    }
}
