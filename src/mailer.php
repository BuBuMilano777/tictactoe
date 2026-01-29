<?php
function send_verification_email(array $config, string $email, string $username, string $code): bool
{
    $subject = 'Dein Bestätigungscode';
    $message = "Hallo {$username},\n\n";
    $message .= "dein Bestätigungscode lautet: {$code}\n";
    $message .= "Bitte gib den Code innerhalb der nächsten {$config['app']['verification_expiry_minutes']} Minuten auf der Website ein.\n\n";
    $message .= "Viele Grüße\nTic-Tac-Toe";

    $headers = [
        'From: ' . $config['mail']['from_name'] . ' <' . $config['mail']['from_email'] . '>',
        'Content-Type: text/plain; charset=UTF-8',
    ];

    // Placeholder: For production, integrate PHPMailer or similar using config['mail']['smtp'].
    if (!$config['mail']['enabled']) {
        return true;
    }

    return mail($email, $subject, $message, implode("\r\n", $headers));
}
