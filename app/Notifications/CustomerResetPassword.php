<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomerResetPassword extends Notification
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
        $url = route('customer.password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);

        return (new MailMessage)
            ->subject('Atur ulang password Burn & Bliss')
            ->greeting("Halo, {$notifiable->namaDepan()}!")
            ->line('Kami menerima permintaan untuk membuat password baru akun Burn & Bliss kamu.')
            ->action('Buat Password Baru', $url)
            ->line('Tautan ini berlaku 60 menit. Jika bukan kamu yang meminta, abaikan saja email ini.');
    }
}
