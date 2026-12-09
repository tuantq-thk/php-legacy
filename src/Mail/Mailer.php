<?php

declare(strict_types=1);

namespace App\Mail;

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

final class Mailer
{
    /** @param array<string, mixed> $config */
    public function __construct(private array $config)
    {
    }

    public function sendContact(string $name, string $email, string $message): void
    {
        $required = ['host', 'username', 'password', 'from_address', 'to_address'];
        foreach ($required as $key) {
            if (trim((string) ($this->config[$key] ?? '')) === '') {
                throw new RuntimeException('SMTP configuration is incomplete.');
            }
        }

        $portValue = $this->config['port'] ?? 587;
        $encryptionValue = $this->config['encryption'] ?? '';
        $port = is_int($portValue) || is_string($portValue)
            ? filter_var($portValue, FILTER_VALIDATE_INT)
            : false;
        $encryption = is_string($encryptionValue) ? strtolower($encryptionValue) : null;
        if ($port === false || $port < 1 || $port > 65535 || !in_array($encryption, ['', 'tls', 'ssl'], true)) {
            throw new RuntimeException('SMTP configuration is invalid.');
        }

        $mailer = new PHPMailer(true);

        try {
            $mailer->isSMTP();
            $mailer->Host = (string) $this->config['host'];
            $mailer->Port = $port;
            $mailer->SMTPAuth = true;
            $mailer->Username = (string) $this->config['username'];
            $mailer->Password = (string) $this->config['password'];

            if ($encryption === 'tls') {
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($encryption === 'ssl') {
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            }

            $mailer->setFrom((string) $this->config['from_address'], 'Website contact');
            $mailer->addAddress((string) $this->config['to_address']);
            $mailer->addReplyTo($email, $name);
            $mailer->Subject = 'New contact message';
            $mailer->Body = "Name: {$name}\nEmail: {$email}\n\n{$message}";
            $mailer->AltBody = $mailer->Body;
            $mailer->send();
        } catch (Exception $exception) {
            throw new RuntimeException('Unable to send email.', 0, $exception);
        }
    }
}
