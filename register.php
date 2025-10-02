<?php
session_start(); // Начинаем сессию
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php'; // Подключение к базе данных

$phpmailer_path = 'phpmailer/PHPMailer-master/';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require $phpmailer_path . 'src/Exception.php';
require $phpmailer_path . 'src/PHPMailer.php';
require $phpmailer_path . 'src/SMTP.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $login = $_POST['login'];
    $password = $_POST['password'];

    // Массив для хранения ответа
    $response = ['success' => false, 'message' => ''];

    try {
        // Проверка логина
        if (strpos($login, '@') === false) {
            $response['message'] = 'Логин должен содержать символ "@"';
            throw new Exception($response['message']); // Выбрасываем исключение для упрощения обработки
        }

        // Проверка на уникальность логина
        $stmt = $conn->prepare("SELECT * FROM users WHERE login = :login");
        $stmt->execute(['login' => $login]);
        if ($stmt->fetch()) {
            $response['message'] = 'Этот логин уже занят';
            throw new Exception($response['message']);
        }

        // Проверка пароля
        if (!preg_match('/^(?=.*[0-9])(?=.{8,})/', $password)) {
            $response['message'] = 'Пароль должен содержать минимум 8 символов и хотя бы одну цифру';
            throw new Exception($response['message']);
        }

        // Сохранение данных в сессии
        $_SESSION['register_data'] = [
            'name' => $name,
            'login' => $login,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'confirm_token' => bin2hex(random_bytes(32)), // Генерируем токен
        ];

        // Формируем ссылку для обработки регистрации
        $confirmLink = "http://localhost/bshop10/confirm.php?token=" . $_SESSION['register_data']['confirm_token'];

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
            $mail->addAddress($login, $name);
            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8'; // Устанавливаем кодировку
            $mail->Subject = 'Подтверждение регистрации';
            $mail->Body    = '
                <h1>Подтверждение регистрации</h1>
                <p>Для завершения регистрации нажмите на кнопку ниже:</p>
                <a href="' . htmlspecialchars($confirmLink) . '" style="display: inline-block; padding: 10px 20px; background-color: #4CAF50; color: white; text-decoration: none; border-radius: 5px;">Подтвердить регистрацию</a>
            ';
            $mail->AltBody = 'Для подтверждения регистрации скопируйте и вставьте следующую ссылку в браузер: ' . htmlspecialchars($confirmLink);

            $mail->send();

            // Все прошло успешно, готовим сообщение для пользователя
            $response['success'] = true;
            $response['message'] = 'Регистрация успешна. Подтвердите почту, перейдя по ссылке, отправленной на ваш email.';


        } catch (Exception $e) {
            $response['message'] = 'Регистрация успешна, но не удалось отправить письмо для подтверждения. Ошибка: ' . $mail->ErrorInfo;
        }

    } catch (Exception $e) {
       // Ловим исключение, которое было выброшено ранее, если что-то пошло не так
       $response['message'] = $e->getMessage();

    } finally {
        // В любом случае отправляем JSON-ответ
        echo json_encode($response);
    }


    $conn = null; // Закрываем соединение с базой данных
}
?>