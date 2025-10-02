<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require 'db.php'; // Подключение к базе данных

session_start(); // Начинаем сессию

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = $_POST['login'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE login = :login");
    $stmt->execute(['login' => $login]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        // Установка сессии
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['login'] = $login;
        $_SESSION['type'] = $user['type']; // Добавьте это
        echo json_encode(['success' => true, 'message' => 'Успешная авторизация']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Неверный логин или пароль']);
    }
    
    $conn = null; // Закрываем соединение
}