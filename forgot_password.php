<?php
session_start(); // Начинаем сессию
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php'; // Подключение к базе данных

// Укажите путь к PHPMailer
$phpmailer_path = 'phpmailer/PHPMailer-master/';

// Подключаем классы PHPMailer
require $phpmailer_path . 'src/Exception.php';
require $phpmailer_path . 'src/PHPMailer.php';
require $phpmailer_path . 'src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Обработка запроса на восстановление пароля
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];

    // Проверка, есть ли пользователь с таким email
    $stmt = $conn->prepare("SELECT * FROM users WHERE login = :email");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user) {
        // Генерируем токен для сброса пароля
        $token = bin2hex(random_bytes(32));
        $stmt = $conn->prepare("UPDATE users SET reset_token = :token WHERE login = :email");
        $stmt->execute(['token' => $token, 'email' => $email]);

        // Формируем ссылку для сброса пароля
        $resetLink = "http://localhost/bshop10/reset_password.php?token=$token";

        // Отправляем письмо с подтверждением
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.mail.ru';
            $mail->SMTPAuth = true;
            $mail->Username = 'manga_shop@mail.ru';
            $mail->Password = 'LePPj7vDzsMmA6XW6kyE'; // Используйте пароль приложения
            $mail->SMTPSecure = 'ssl';
            $mail->Port = 465;

            $mail->setFrom('manga_shop@mail.ru', 'Manga Shop');
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8'; // Устанавливаем кодировку
            $mail->Subject = 'Сброс пароля';
            $mail->Body = '
                <h1>Сброс пароля</h1>
                <p>Для сброса пароля нажмите на кнопку ниже:</p>
                <a href="' . htmlspecialchars($resetLink) . '" style="display: inline-block; padding: 10px 20px; background-color: #4CAF50; color: white; text-decoration: none; border-radius: 5px;">Сбросить пароль</a>
            ';
            $mail->AltBody = 'Для сброса пароля скопируйте и вставьте следующую ссылку в браузер: ' . htmlspecialchars($resetLink);

            $mail->send();
            echo json_encode(['success' => true, 'message' => 'На ваш email отправлено письмо для сброса пароля.']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Не удалось отправить письмо: ' . $mail->ErrorInfo]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Пользователь с таким email не найден.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Неверный метод запроса.']);
}
?>