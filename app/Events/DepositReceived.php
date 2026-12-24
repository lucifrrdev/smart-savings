<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DepositReceived implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(public array $data)
    {
    }

    public function broadcastOn(): Channel
    {
        return new Channel('smart-savings');
    }

    public function broadcastAs(): string
    {
        return 'iot.deposit';
    }

    public function broadcastWith(): array
    {
        return $this->data;
    }
}
