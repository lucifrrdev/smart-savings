<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class IotTestMessage implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $message,
        public string $topic = 'smart-savings/test',
        public string $receivedAt = ''
    ) {
        if ($this->receivedAt === '') {
            $this->receivedAt = now()->toDateTimeString();
        }
    }

    public function broadcastOn(): Channel
    {
        return new Channel('smart-savings');
    }

    public function broadcastAs(): string
    {
        return 'iot.test';
    }

    public function broadcastWith(): array
    {
        return [
            'message' => $this->message,
            'topic' => $this->topic,
            'received_at' => $this->receivedAt,
        ];
    }
}
