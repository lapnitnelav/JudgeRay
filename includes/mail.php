<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/PHPMailer/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function send_mail(string $to, string $subject, string $body_html): bool {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(SMTP_USER, MAIL_FROM_NAME);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body_html;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mailer error: ' . $mail->ErrorInfo);
        return false;
    }
}

function mail_confirmation(string $to_email, string $to_name, string $stage_name, string $contest_name, string $token): bool {
    $link = BASE_URL . '/confirm.php?token=' . urlencode($token);
    $subject = 'Confirm your participation — ' . $contest_name;
    $body = <<<HTML
    <p>Hi {$to_name},</p>
    <p>Your act <strong>{$stage_name}</strong> has been approved for <strong>{$contest_name}</strong>.</p>
    <p>Please confirm your participation by clicking the link below:</p>
    <p><a href="{$link}">{$link}</a></p>
    <p>If you did not register, you can ignore this email.</p>
    <p>— The JudgeRay Team</p>
    HTML;
    return send_mail($to_email, $subject, $body);
}
