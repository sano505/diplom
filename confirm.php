<?php
session_start();
require 'db.php';

if (isset($_GET['token'])) {
    $token = $_GET['token'];

    if (isset($_SESSION['register_data']) && $_SESSION['register_data']['confirm_token'] === $token) {
        // Получаем данные из сессии
        $name = $_SESSION['register_data']['name'];
        $login = $_SESSION['register_data']['login'];
        $password = $_SESSION['register_data']['password'];

        try {
            // 1. Вставка в users (теперь только login и password)
            $stmtUsers = $conn->prepare("INSERT INTO users (login, password, is_confirmed) VALUES (:login, :password, 1)");
            $stmtUsers->execute([
                'login' => $login,
                'password' => $password,
            ]);

            // Получаем ID добавленного пользователя
            $user_id = $conn->lastInsertId();

            // 2. Вставка в user_info (name)
            $stmtUserInfo = $conn->prepare("INSERT INTO user_info (user_id, name) VALUES (:user_id, :name)");
            $stmtUserInfo->execute([
                'user_id' => $user_id,
                'name' => $name,
            ]);
            // 3. Вставка в bonus_program
            $stmtBonus = $conn->prepare("INSERT INTO bonus_program (user_id) VALUES (:user_id)");
            $stmtBonus->execute([
                'user_id' => $user_id,
            ]);

            // Удаление данных из сессии
            unset($_SESSION['register_data']);

            // Автоматическая авторизация
            $_SESSION['user_id'] = $user_id;
            $_SESSION['login'] = $login;

            // Перенаправление на главную страницу с сообщением
            header("Location: index.php?message=Добро пожаловать, " . urlencode($name) . "! Ваш email подтвержден.");
            exit;

        } catch (PDOException $e) {
            // Обработка ошибок
            echo "Ошибка при подтверждении аккаунта: " . $e->getMessage();
        }

    } else {
        echo "Неверная или устаревшая ссылка подтверждения.";
    }
} else {
    echo "Отсутствует токен подтверждения.";
}
?>