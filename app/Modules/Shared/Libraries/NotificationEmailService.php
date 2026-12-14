<?php

namespace Modules\Shared\Libraries;

use Throwable;

class NotificationEmailService
{
    public function send(
        string $recipient,
        string $recipientName,
        string $title,
        string $message,
        string $url
    ): bool {
        $config = config('Email');

        if (
            $config->protocol !== 'smtp' ||
            $config->fromEmail === '' ||
            $config->SMTPHost === '' ||
            $config->SMTPUser === '' ||
            $config->SMTPPass === '' ||
            !filter_var($recipient, FILTER_VALIDATE_EMAIL)
        ) {
            log_message('debug', 'Email notification skipped because SMTP is not fully configured.');
            return false;
        }

        $email = null;

        try {
            $email = service('email');
            $email->clear(true);
            $email->setFrom($config->fromEmail, $config->fromName ?: 'Ngobrol.in');
            $email->setTo($recipient);
            $email->setSubject($title);
            $email->setMessage(
                'Halo ' . $recipientName . ",\n\n"
                . $message . "\n\n"
                . 'Buka aplikasi untuk melihat detail: ' . site_url($url) . "\n\n"
                . 'Email ini dikirim otomatis oleh Ngobrol.in.'
            );

            $sent = $email->send(false);
            if (!$sent) {
                log_message('error', 'Email notification could not be sent.');
            }

            return $sent;
        } catch (Throwable $exception) {
            // Do not interrupt the in-app notification if the mail service is unavailable.
            log_message('error', 'Email notification failed.');
            return false;
        } finally {
            if ($email !== null) {
                $email->clear(true);
            }
        }
    }
}
