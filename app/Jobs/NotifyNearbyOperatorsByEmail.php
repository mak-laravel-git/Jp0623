<?php

namespace App\Jobs;

use App\Services\NearbyOperatorEmailNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class NotifyNearbyOperatorsByEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public string $leadType,
        public int $leadId,
    ) {
        $this->afterCommit = true;
    }

    public function handle(NearbyOperatorEmailNotifier $notifier): void
    {
        $notifier->notify($this->leadType, $this->leadId);
    }
}
