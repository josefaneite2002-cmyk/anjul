<?php
class Mailer {
    public static function send($to, $subject, $html) {
        $headers = [
            'From' => Config::get('SMTP_FROM'),
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/html; charset=UTF-8'
        ];

        // En producción usa PHPMailer con SMTP real
        // Aquí un ejemplo simplificado con mail() nativo
        $headersStr = '';
        foreach ($headers as $k => $v) $headersStr .= "$k: $v\r\n";

        return @mail($to, $subject, $html, $headersStr);

        /* Ejemplo con PHPMailer:
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = Config::get('SMTP_HOST');
        $mail->SMTPAuth = true;
        $mail->Username = Config::get('SMTP_USER');
        $mail->Password = Config::get('SMTP_PASS');
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = Config::get('SMTP_PORT');
        $mail->setFrom(Config::get('SMTP_FROM'), 'Sistema');
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        return $mail->send();
        */
    }
}