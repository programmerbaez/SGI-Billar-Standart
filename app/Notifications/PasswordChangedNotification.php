<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChangedNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Alerta de seguridad: contraseña actualizada')
            ->greeting('Hola:')
            ->line('La contraseña de tu cuenta se ha actualizado correctamente.')
            ->line('Si realizaste este cambio, no necesitas realizar ninguna acción adicional.')
            ->line('Si no reconoces esta actividad, comunícate inmediatamente con la administración.')
            ->line('Por seguridad, las sesiones anteriores de tu cuenta han sido invalidadas.')
            ->salutation('Equipo de seguridad de '.config('app.name'));
    }
}
