<?php
session_start();
require 'db.php'; // Подключение к базе данных

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Обновляем пароль в базе данных
    $stmt = $conn->prepare("UPDATE users SET password = :password, reset_token = NULL WHERE login = :email");
    if ($stmt->execute(['password' => $password, 'email' => $email])) {
        echo json_encode(['success' => true, 'message' => 'Пароль успешно изменён.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Не удалось изменить пароль.']);
    }
}
?>