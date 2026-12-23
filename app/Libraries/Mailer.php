<?php

namespace App\Libraries;

/** Envoi d'e-mails via le service Email de CodeIgniter (config dans .env : email.protocol, email.SMTPHost, ...). */
class Mailer
{
    public static function send(string $to, string $subject, string $html, ?string $unsubscribeUrl = null): bool
    {
        try {
            $email = service('email');
            $email->clear(true);
            $host = parse_url(base_url(), PHP_URL_HOST) ?: 'localhost';
            $from = (string) env('email.fromEmail', '') ?: 'no-reply@' . preg_replace('/^www\./', '', $host);
            $email->setFrom($from, (string) env('email.fromName', 'Ekié-e'));
            $email->setTo($to);
            $email->setSubject($subject);
            $email->setMailType('html');
            $email->setMessage($html);
            if ($unsubscribeUrl) {
                $email->setHeader('List-Unsubscribe', '<' . $unsubscribeUrl . '>');
            }
            return (bool) $email->send(false);
        } catch (\Throwable $e) {
            log_message('error', 'Mailer: ' . $e->getMessage());
            return false;
        }
    }

    /** Corps de newsletter : paragraphes (lignes vides) + bouton facultatif, dans le gabarit de marque. */
    public static function render(string $subject, string $body, ?string $btnLabel, ?string $btnUrl, ?string $unsubUrl): string
    {
        return view('emails/newsletter', compact('subject', 'body', 'btnLabel', 'btnUrl', 'unsubUrl'));
    }
}
