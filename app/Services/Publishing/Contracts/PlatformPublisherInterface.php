<?php

namespace App\Services\Publishing\Contracts;

use App\Models\ScheduledPost;

interface PlatformPublisherInterface
{
    /**
     * Execute publishing or reminder handling for a single scheduled post job.
     *
     * @return array{
     *     status: string,
     *     http_status: int|null,
     *     external_id: string|null,
     *     external_url: string|null,
     *     message: string,
     *     retryable: bool,
     *     payload: array<string, mixed>
     * }
     */
    public function publish(ScheduledPost $scheduledPost): array;
}
