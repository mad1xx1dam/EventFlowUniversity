<?php
namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use App\Core\HttpException;
use App\Core\Config; 

class EmailService {
    private array $config;
    private string $appUrl;

    public function __construct() {
        $this->config = Config::get('smtp');
        $this->appUrl = Config::get('app_url');
    }

    public function sendVerificationEmail(string $toEmail, string $toName, string $token): void {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $this->config['host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $this->config['username'];
            $mail->Password   = $this->config['password'];
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = $this->config['port'];
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom($this->config['from_email'], $this->config['from_name']);
            $mail->addAddress($toEmail, $toName);

            $mail->isHTML(true);
            $mail->Subject = 'Подтверждение регистрации EventFlow';
            
            // Ссылка ведет на фронтенд, который затем отправит токен на наш API
            $verifyLink = $this->appUrl . '/verify.html?token=' . $token;
            
            $mail->Body = "Привет, $toName!<br><br>Для завершения регистрации перейди по ссылке:<br><a href='$verifyLink'>$verifyLink</a>";

            $mail->send();
        } catch (Exception $e) {
            throw new HttpException("Не удалось отправить письмо: " . $mail->ErrorInfo, 500);
        }
    }

    public function sendInviteEmail(string $toEmail, string $eventTitle, string $guestToken): void {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $this->config['host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $this->config['username'];
            $mail->Password   = $this->config['password'];
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = $this->config['port'];
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom($this->config['from_email'], $this->config['from_name']);
            $mail->addAddress($toEmail);

            $mail->isHTML(true);
            $mail->Subject = "Приглашение на мероприятие: $eventTitle";
            
            // Ссылка ведет на страницу гостя на фронтенде
            $inviteLink = $this->appUrl . '/event-guest-view.html?token=' . $guestToken;
            
            $mail->Body = "Здравствуйте!<br><br>Вас пригласили на мероприятие <b>$eventTitle</b>.<br>Пожалуйста, подтвердите свое присутствие по ссылке:<br><br><a href='$inviteLink'>$inviteLink</a>";

            $mail->send();
        } catch (Exception $e) {
            // Ошибку почты можно логировать, но лучше не прерывать весь процесс
            error_log("Не удалось отправить приглашение на $toEmail: " . $mail->ErrorInfo);
        }
    }
}