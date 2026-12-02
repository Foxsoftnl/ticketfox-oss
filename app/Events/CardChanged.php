<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/**
 * Live update: één of meer kaarten in deze omgeving zijn gewijzigd. Bewust klein (alleen adressen + wie),
 * de browser haalt zelf de nieuwe gegevens op als die kaart/lijst open staat.
 */
class CardChanged implements ShouldBroadcastNow
{
    use InteractsWithSockets;

    /** @param list<array{url: string, kind: string}> $cards */
    public function __construct(
        public string $tenantId,
        public array $cards,
        public ?int $byId,
        public string $by,
        public string $at,
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('tf.'.$this->tenantId);
    }

    public function broadcastAs(): string
    {
        return 'card.changed';
    }

    public function broadcastWith(): array
    {
        return ['cards' => $this->cards, 'by_id' => $this->byId, 'by' => $this->by, 'at' => $this->at];
    }
}
