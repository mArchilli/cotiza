<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Se envía en el momento: el hosting no tiene queue workers. */
class InvitacionContratista extends Notification
{
    public function __construct(public string $url, public int $horas) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Te damos la bienvenida a Cotizá')
            ->greeting("¡Hola, {$notifiable->name}!")
            ->line('Te damos la bienvenida a Cotizá. Ya tenés una cuenta para armar tus presupuestos de obra.')
            ->line('Para empezar, elegí tu contraseña:')
            ->action('Elegir mi contraseña', $this->url)
            ->line("El enlace vence en {$this->horas} horas y se puede usar una sola vez.")
            ->salutation('Saludos, Cotizá');
    }
}
