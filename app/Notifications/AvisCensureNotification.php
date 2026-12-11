<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class AvisCensureNotification extends Notification
{
    public function __construct(
        public string $nomJeu,
        public string $commentaire,
        public string $raison,
        public string $user
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'nomJeu' => $this->nomJeu,
            'commentaire' => $this->commentaire,
            'raison' => $this->raison,
            'user' => $this->user,
        ];
    }
}
