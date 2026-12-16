<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MercadoNuevo extends Notification
{
    use Queueable;

    public function __construct(public string $nombreLiga, public bool $hayLegendaria) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'tipo' => 'mercado_nuevo',
            'titulo' => $this->hayLegendaria ? '🛒 Mercado nuevo… ¡con una Legendaria!' : '🛒 Mercado nuevo',
            'mensaje' => "Hay 3 cartas nuevas en el Mercado de {$this->nombreLiga}. Pásate por Mis Cartas → Mercado.",
            'importante' => false,
        ];
    }
}
