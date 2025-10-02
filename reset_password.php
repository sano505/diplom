<?php
session_start();
require 'db.php'; // Подключение к базе данных

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    $stmt = $conn->prepare("SELECT * FROM users WHERE reset_token = :token");
    $stmt->execute(['token' => $token]);
    $user = $stmt->fetch();

    if (!$user) {
        echo "Неверный или устаревший токен.";
        exit;
    }
} else {
    echo "Токен не передан.";
    exit;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Сброс пароля</title>
    <style>
        body {
    font-family: Arial, sans-serif;
    background-color: #f4f4f4;
    margin: 0;
    padding: 0;
    display: flex;          /* Use flexbox */
    flex-direction: column; /* Stack items vertically */
    justify-content: center;  /* Center vertically */
    align-items: center;    /* Center horizontally */
    min-height: 100vh;
    text-align:center;  /*Центрирует заголовок */
}

h1 {
    text-align: center;
    margin-bottom: 20px;
    color: #333;
}

#resetPasswordForm {
    background-color: #fff;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    width: 300px;
    margin: 0 auto; /* Center horizontally */
}

label {
    display: block;
    margin-bottom: 5px;
    color: #555;
}

input[type="password"] {
    width: 100%;
    padding: 10px;
    margin-bottom: 15px;
    border: 1px solid #ccc;
    border-radius: 4px;
    box-sizing: border-box;
}

button[type="submit"] {
    background-color: #007bff;
    color: white;
    padding: 12px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 1em;
    width: 100%;
    transition: background-color 0.3s ease;
}

button[type="submit"]:hover {
    background-color: #0056b3;
}

#message {
    margin-top: 15px;
    text-align: center;
    color: #d9534f; /* Red for errors */
}
    </style>
</head>
<body>
    <h1>Сброс пароля</h1>
    <form id="resetPasswordForm">
        <input type="hidden" id="email" value="<?php echo htmlspecialchars($user['login']); ?>">
        <label for="newPassword">Новый пароль:</label>
        <input type="password" id="newPassword" required>
        <label for="confirmPassword">Подтвердите пароль:</label>
        <input type="password" id="confirmPassword" required>
        <button type="submit">Изменить пароль</button>
    </form>
    <div id="message"></div>

    <script>
    document.getElementById('resetPasswordForm').onsubmit = function(event) {
        event.preventDefault();
        
        const email = document.getElementById('email').value;
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;

        if (newPassword !== confirmPassword) {
            document.getElementById('message').textContent = 'Пароли не совпадают.';
            return;
        }

        fetch('update_password.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `email=${encodeURIComponent(email)}&password=${encodeURIComponent(newPassword)}`
        })
        .then(response => response.json())
        .then(data => {
            document.getElementById('message').textContent = data.message;
            if (data.success) {
                setTimeout(() => {
                    window.location.href = 'index.php'; // Перенаправление на главную страницу
                }, 2000);
            }
        })
        .catch(error => console.error('Ошибка при обновлении пароля:', error));
    };
    </script>
</body>
</html>