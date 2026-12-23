<?php

namespace App\Notifications;

use App\Models\Admin;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminPasswordReset extends Notification
{
    public function __construct(#[\SensitiveParameter] private readonly string $token) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(Admin $admin): MailMessage
    {
        $mailer = config('admin.reset_mailer') ?: config('mail.default');
        $url = rtrim(config()->string('app.url'), '/').route('admin.password.reset', [
            'token' => $this->token, 'email' => $admin->email,
        ], false);

        $transport = config('mail.mailers.'.$mailer.'.transport');
        $resetMailer = is_string($mailer) && in_array($transport, ['smtp', 'sendmail', 'ses', 'ses-v2', 'postmark', 'mailgun', 'resend'], true)
            ? $mailer : 'array';

        return (new MailMessage)->mailer($resetMailer)
            ->subject('Visual Vibe Media administrator password reset')
            ->line('A password reset was requested for your administrator account.')
            ->action('Reset password', $url)
            ->line('This link expires in 60 minutes. If you did not request it, you can ignore this email.');
    }
}
