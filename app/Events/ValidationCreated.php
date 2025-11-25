<?php

namespace App\Events;

use App\Models\User;
use App\Models\Partner;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ValidationCreated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public User $user;
    public Partner $partner;
    public array $validationData;

    /**
     * Create a new event instance.
     */
    public function __construct(User $user, Partner $partner, array $validationData = [])
    {
        $this->user = $user;
        $this->partner = $partner;
        $this->validationData = $validationData;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('admin'),
            new PrivateChannel('user.' . $this->user->id),
            new PrivateChannel('partner.' . $this->partner->id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'validation.created';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ],
            'partner' => [
                'id' => $this->partner->id,
                'name' => $this->partner->name,
            ],
            'validation' => $this->validationData,
            'message' => 'Nova validação realizada em ' . $this->partner->name,
        ];
    }
}
