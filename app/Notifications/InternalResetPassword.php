<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email tautan reset password untuk akun internal (Admin, Koordinator, Staf).
 */
class InternalResetPassword extends Notification
{
    public function __construct(private string $token) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);
        $menit = (int) config('auth.passwords.users.expire');

        return (new MailMessage)
            ->subject('Atur ulang password Panel Internal Burn & Bliss')
            ->greeting("Halo, {$notifiable->name}!")
            ->line('Kami menerima permintaan untuk membuat password baru akun Panel Internal Burn & Bliss kamu.')
            ->action('Buat Password Baru', $url)
            ->line("Tautan ini berlaku {$menit} menit. Jika bukan kamu yang meminta, abaikan saja email ini dan beri tahu Admin toko.");
    }
}
