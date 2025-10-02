<?php
session_start();
require 'db.php';

if (!isset($_SESSION['login']) || $_SESSION['type'] !== 'admin') {
    header("Location: index.php");
    exit;
}

if (isset($_GET['id'])) {
    $stmtUsers = $conn->prepare("SELECT u.id, u.login, u.type, ui.name, ui.last_name, ui.middle_name, ui.phone, ui.city FROM users u LEFT JOIN user_info ui ON u.id = ui.user_id WHERE u.id = :id");
    $stmtUsers->execute(['id' => $_GET['id']]);
    $user = $stmtUsers->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ... (прежний код обработки формы) ...
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактировать пользователя | Manga Shop</title>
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

        header {
            background: linear-gradient(135deg, var(--primary-color) 0%, #9d50bb 100%);
            color: white;
            padding: 1rem 2rem;
            box-shadow: var(--shadow);
        }

        header h1 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        nav {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 0.5rem;
        }

        header a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }

        header a:hover {
            opacity: 0.9;
        }

        .container {
            max-width: 1200px;
            margin: 1rem auto;
            padding: 0 1.5rem;
        }

        .card {
            background: white;
            border-radius: 8px;
            box-shadow: var(--shadow);
            padding: 1.5rem;
        }

        h2 {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: var(--primary-color);
        }

        .alert {
            padding: 0.8rem;
            margin-bottom: 1rem;
            border-radius: 6px;
            font-size: 0.9rem;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 4px solid var(--danger-color);
        }

        .form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            margin-bottom: 1rem;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
        }

        label {
            display: block;
            margin-bottom: 0.3rem;
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--dark-color);
        }

        input, select {
            width: 100%;
            padding: 0.6rem 0.8rem;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 0.9rem;
        }

        input:focus, select:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 2px rgba(110, 72, 170, 0.2);
        }

        .btn {
            padding: 0.7rem 1.2rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-hover);
        }

        .btn-secondary {
            background-color: var(--secondary-color);
            color: white;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border-color);
        }

        .section-title {
            font-size: 1.1rem;
            margin: 1.5rem 0 1rem;
            color: var(--primary-color);
            font-weight: 600;
        }

        footer {
            background-color: var(--dark-color);
            color: white;
            text-align: center;
            padding: 1rem;
            margin-top: 2rem;
            font-size: 0.9rem;
        }

        @media (max-width: 768px) {
            .form-group {
                min-width: 100%;
            }
            
            .form-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
<div class="wrapper">
    <header>
        <h1>Редактировать пользователя</h1>
        <nav>
            <a href="admin.php"><i class="fas fa-arrow-left"></i> Назад к списку</a>
        </nav>
    </header>

    <div class="container">
        <div class="card">
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <h2>Основная информация</h2>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Имя*</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="last_name">Фамилия</label>
                        <input type="text" name="last_name" value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="middle_name">Отчество</label>
                        <input type="text" name="middle_name" value="<?php echo htmlspecialchars($user['middle_name'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="login">Логин*</label>
                        <input type="text" name="login" value="<?php echo htmlspecialchars($user['login']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="type">Тип пользователя*</label>
                        <select name="type" required>
                            <option value="user" <?php echo ($user['type'] ?? '') === 'user' ? 'selected' : ''; ?>>Пользователь</option>
                            <option value="manager" <?php echo ($user['type'] ?? '') === 'manager' ? 'selected' : ''; ?>>Менеджер</option>
                            <option value="employee" <?php echo ($user['type'] ?? '') === 'employee' ? 'selected' : ''; ?>>Работник</option>
                            <option value="admin" <?php echo ($user['type'] ?? '') === 'admin' ? 'selected' : ''; ?>>Администратор</option>
                        </select>
                    </div>
                </div>

                <div class="section-title">Контактная информация</div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="phone">Телефон</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="city">Город</label>
                        <input type="text" name="city" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>">
                    </div>
                </div>

                <div class="section-title">Смена пароля</div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Новый пароль</label>
                        <input type="password" name="password" placeholder="Оставьте пустым, если не нужно менять">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Подтверждение пароля</label>
                        <input type="password" name="confirm_password" placeholder="Подтвердите новый пароль">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Сохранить
                    </button>
                    <a href="admin.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Отмена
                    </a>
                </div>
            </form>
        </div>
    </div>

    <footer>
        <p>© 2025 Manga Shop. Все права защищены.</p>
    </footer>
</div>
</body>
</html>