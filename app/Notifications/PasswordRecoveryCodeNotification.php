<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordRecoveryCodeNotification extends Notification
{
    public function __construct(public readonly string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Código de recuperación de contraseña | '.config('app.name'))
            ->greeting('Hola:')
            ->line('Recibimos una solicitud para restablecer la contraseña de tu cuenta.')
            ->line('Tu código de verificación es:')
            ->line('**'.$this->code.'**')
            ->line('Este código es válido durante 10 minutos y solo puede utilizarse una vez.')
            ->line('Si no solicitaste este cambio, ignora este mensaje. Nunca compartas el código.')
            ->salutation('Equipo de seguridad de '.config('app.name'));
    }
}
