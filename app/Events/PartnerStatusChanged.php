<?php

namespace App\Events;

use App\Models\Partner;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PartnerStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Partner $partner;
    public bool $isActive;

    /**
     * Create a new event instance.
     */
    public function __construct(Partner $partner, bool $isActive)
    {
        $this->partner = $partner;
        $this->isActive = $isActive;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('admin'),
            new PrivateChannel('partner.' . $this->partner->id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'partner.status.changed';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'partner' => [
                'id' => $this->partner->id,
                'name' => $this->partner->name,
            ],
            'is_active' => $this->isActive,
            'message' => 'Parceiro ' . $this->partner->name . ' foi ' . ($this->isActive ? 'ativado' : 'inativado'),
        ];
    }
}
