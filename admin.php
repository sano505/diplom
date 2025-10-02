<?php
session_start();
require 'db.php';

// Проверяем, авторизован ли пользователь и является ли он администратором
if (!isset($_SESSION['login']) || $_SESSION['type'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Обработка удаления пользователя
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    // Удаляем все связанные записи в таблицах reviews, orders, order_items и favorites
    $stmt = $conn->prepare("DELETE FROM reviews WHERE user_id = :id");
    $stmt->execute(['id' => $_GET['id']]);

    $stmt = $conn->prepare("DELETE FROM order_items WHERE user_id = :id");
    $stmt->execute(['id' => $_GET['id']]);

    $stmt = $conn->prepare("DELETE FROM favorites WHERE user_id = :id");
    $stmt->execute(['id' => $_GET['id']]);

    $stmt = $conn->prepare("DELETE FROM orders WHERE user_id = :id");
    $stmt->execute(['id' => $_GET['id']]);

    // Затем удаляем пользователя
    $stmt = $conn->prepare("DELETE FROM users WHERE id = :id");
    $stmt->execute(['id' => $_GET['id']]);
}

// Обработка создания нового пользователя
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    $name = $_POST['name'];
    $login = $_POST['login'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $type = $_POST['type'];
    $last_name = $_POST['last_name'] ?? '';
    $middle_name = $_POST['middle_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $city = $_POST['city'] ?? '';

    // Проверка совпадения паролей
    if ($password === $confirm_password) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        try {
            $conn->beginTransaction();

            // Вставка в users
            $stmtUsers = $conn->prepare("INSERT INTO users (login, password, type) VALUES (:login, :password, :type)");
            $stmtUsers->execute([
                'login' => $login,
                'password' => $hashed_password,
                'type' => $type
            ]);
            $user_id = $conn->lastInsertId();

            // Вставка в user_info
            $stmtUserInfo = $conn->prepare("INSERT INTO user_info (user_id, name, last_name, middle_name, phone, city) VALUES (:user_id, :name, :last_name, :middle_name, :phone, :city)");
            $stmtUserInfo->execute([
                'user_id' => $user_id,
                'name' => $name,
                'last_name' => $last_name,
                'middle_name' => $middle_name,
                'phone' => $phone,
                'city' => $city
            ]);

            // Вставка в bonus_program с начальным балансом 0.00
            $stmtBonus = $conn->prepare("INSERT INTO bonus_program (user_id, bonus_balance) VALUES (:user_id, 0.00)");
            $stmtBonus->execute([
                'user_id' => $user_id
            ]);

            $conn->commit();

        } catch (PDOException $e) {
            $conn->rollBack();
            $error_message = "Ошибка при создании пользователя: " . $e->getMessage();
        }

    } else {
        $error_message = "Пароли не совпадают!";
    }
}

// Получение списка пользователей
$stmt = $conn->prepare("SELECT u.id, u.login, u.type, ui.name, ui.last_name, ui.middle_name, ui.phone, ui.city FROM users u LEFT JOIN user_info ui ON u.id = ui.user_id");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ Панель</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #6e48aa;
            --primary-hover: #5d3a99;
            --secondary-color: #6c757d;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --border-color: #ced4da;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }

        .wrapper {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Header стили */
        header {
            background: linear-gradient(135deg, var(--primary-color) 0%, #9d50bb 100%);
            color: white;
            padding: 1.5rem 2rem;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }

        header h1 {
            font-size: 2rem;
            margin-bottom: 1rem;
        }

        nav {
            display: flex;
            gap: 1.5rem;
        }

        header a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        header a:hover {
            opacity: 0.9;
        }

        header a i {
            font-size: 1.1rem;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto 3rem;
            padding: 0 1.5rem;
        }

        .card {
            background: white;
            border-radius: 10px;
            box-shadow: var(--shadow);
            padding: 2rem;
            margin-bottom: 2rem;
        }

        h1, h2, h3 {
            
            margin-bottom: 1.5rem;
        }

        h2 {
            font-size: 1.8rem;
        }

        h3 {
            font-size: 1.5rem;
        }

        .alert {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 8px;
            font-size: 1rem;
            border-left: 4px solid transparent;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border-left-color: var(--danger-color);
        }

        .manageForm {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        input[type="text"],
        input[type="password"],
        input[type="number"],
        textarea,
        select {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        input:focus,
        select:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(110, 72, 170, 0.2);
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(110, 72, 170, 0.3);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
            border-radius: 8px;
            overflow: hidden;
        }

        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }

        th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 600;
        }

        tr:nth-child(even) {
            background-color: var(--light-color);
        }

        tr:hover {
            background-color: rgba(110, 72, 170, 0.05);
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .action-btn {
            padding: 0.5rem 0.8rem;
            border-radius: 6px;
            font-size: 0.9rem;
            text-decoration: none;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .action-btn i {
            font-size: 0.9rem;
        }

        .btn-edit {
            background-color: #ffc107;
            color: #212529;
        }

        .btn-delete {
            background-color: var(--danger-color);
            color: white;
        }

        .optional-fields {
            grid-column: 1 / -1;
            color: var(--secondary-color);
            font-style: italic;
            margin: 0.5rem 0;
        }

        footer {
            background-color: var(--dark-color);
            color: white;
            text-align: center;
            padding: 1.5rem;
            margin-top: 2rem;
        }

        @media (max-width: 768px) {
            .manageForm {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
<div class="wrapper">
    <header>
        <h1>Управление пользователями</h1>
        <nav>
            <a href="index.php"><i class="fas fa-home"></i> На главную</a>
        </nav>
    </header>

    <div class="container">
        <div class="card">
            <h3>Создать нового пользователя</h3>
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>
            <form method="POST" class="manageForm">
                <div class="form-group">
                    <label for="name">Имя</label>
                    <input type="text" name="name" placeholder="Введите имя пользователя" required>
                </div>

                <div class="form-group">
                    <label for="login">Логин</label>
                    <input type="text" name="login" placeholder="Введите логин" required>
                </div>

                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input type="password" name="password" placeholder="Введите пароль" required>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Подтвердите пароль</label>
                    <input type="password" name="confirm_password" placeholder="Подтвердите пароль" required>
                </div>

                <div class="form-group">
                    <label for="type">Тип пользователя</label>
                    <select name="type" required>
                        <option value="user">Пользователь</option>
                        <option value="manager">Менеджер</option>
                        <option value="employee">Работник</option>
                        <option value="admin">Администратор</option>
                    </select>
                </div>

                <div class="optional-fields">Необязательные поля:</div>

                <div class="form-group">
                    <label for="last_name">Фамилия</label>
                    <input type="text" name="last_name" placeholder="Введите фамилию">
                </div>

                <div class="form-group">
                    <label for="middle_name">Отчество</label>
                    <input type="text" name="middle_name" placeholder="Введите отчество">
                </div>

                <div class="form-group">
                    <label for="phone">Телефон</label>
                    <input type="text" name="phone" placeholder="Введите телефон">
                </div>

                <div class="form-group">
                    <label for="city">Город</label>
                    <input type="text" name="city" placeholder="Введите город">
                </div>

                <div class="form-group" style="grid-column: 1 / -1;">
                    <button type="submit" name="create_user" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Создать пользователя
                    </button>
                </div>
            </form>
        </div>

        <div class="card">
            <h2>Список пользователей</h2>
            <table>
                <thead>
                    <tr>
                        <th>Имя</th>
                        <th>Фамилия</th>
                        <th>Отчество</th>
                        <th>Телефон</th>
                        <th>Город</th>
                        <th>Логин</th>
                        <th>Тип</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['name'] ?? 'Нет данных'); ?></td>
                            <td><?php echo htmlspecialchars($user['last_name'] ?? 'Нет данных'); ?></td>
                            <td><?php echo htmlspecialchars($user['middle_name'] ?? 'Нет данных'); ?></td>
                            <td><?php echo htmlspecialchars($user['phone'] ?? 'Нет данных'); ?></td>
                            <td><?php echo htmlspecialchars($user['city'] ?? 'Нет данных'); ?></td>
                            <td><?php echo htmlspecialchars($user['login']); ?></td>
                            <td><?php echo htmlspecialchars($user['type']); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="action-btn btn-edit">
                                        <i class="fas fa-edit"></i> Изменить
                                    </a>
                                    <a href="?action=delete&id=<?php echo $user['id']; ?>" 
                                       onclick="return confirm('Вы уверены, что хотите удалить пользователя?');"
                                       class="action-btn btn-delete">
                                        <i class="fas fa-trash-alt"></i> Удалить
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <footer>
        <p>© 2025 Manga Shop. Все права защищены.</p>
    </footer>
</div>
</body>
</html>