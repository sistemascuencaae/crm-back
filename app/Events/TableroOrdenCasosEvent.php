<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// 11-dic: cambió el orden de los casos (ASC/DESC) del tablero; los tableros abiertos se recargan con el nuevo orden
class TableroOrdenCasosEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $data;

    public function __construct(int $tableroId, string $ordenCasos)
    {
        $this->data = ['tablero_id' => $tableroId, 'orden_casos' => $ordenCasos];
    }

    public function broadcastWith(): array
    {
        return ['data' => $this->data];
    }

    // El mismo canal privado del tablero que ya escuchan el Kanban y la lista
    public function broadcastOn()
    {
        return new PrivateChannel('tablero.' . $this->data['tablero_id']);
    }
}
