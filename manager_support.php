<?php
session_start();
require 'db.php';

// Проверка прав менеджера
if (!isset($_SESSION['type']) || $_SESSION['type'] !== 'manager') {
    header('Location: index.php');
    exit;
}

// Обработка удаления сообщения
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message_id'])) {
    $messageId = $_POST['message_id'];

    try {
        $stmt = $conn->prepare("DELETE FROM help_messages WHERE id = ?");
        $stmt->execute([$messageId]);

        echo json_encode(['success' => true]);
        exit;
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Ошибка базы данных']);
        exit;
    }
}

// Обработка изменения статуса
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'], $_POST['message_id'])) {
    $messageId = $_POST['message_id'];
    $status = $_POST['status'];

    try {
        $stmt = $conn->prepare("UPDATE help_messages SET status = ? WHERE id = ?");
        $stmt->execute([$status, $messageId]);

        echo json_encode(['success' => true]);
        exit;
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Ошибка базы данных']);
        exit;
    }
}

// Получение сообщений
$stmt = $conn->prepare("
    SELECT h.*, u.login
    FROM help_messages h
    JOIN users u ON h.user_id = u.id
    ORDER BY h.created_at DESC
");
$stmt->execute();
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Сообщения поддержки</title>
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
            min-height: 100vh; /* Занимаем всю высоту экрана */
        }

        main {
            flex: 1; /* Занимает оставшееся пространство */
            /* padding: 20px; если нужен отступ сверху */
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

        h1, h2 {
            
            margin-bottom: 1.5rem;
        }

        h2 {
            font-size: 1.5rem;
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

        .status-new {
            background-color: rgba(255, 193, 7, 0.1);
            border-left: 4px solid #ffc107;
        }

        .status-in_progress {
            background-color: rgba(13, 110, 253, 0.1);
            border-left: 4px solid #0d6efd;
        }

        .status-resolved {
            background-color: rgba(25, 135, 84, 0.1);
            border-left: 4px solid #198754;
        }

        select {
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            background-color: white;
            cursor: pointer;
            transition: border-color 0.3s;
        }

        select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }

        .btn {
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-danger {
            background-color: var(--danger-color);
            color: white;
        }

        .btn-danger:hover {
            background-color: #c82333;
            transform: translateY(-2px);
        }

        .empty-message {
            text-align: center;
            padding: 2rem;
            color: #6c757d;
            background-color: white;
            border-radius: 8px;
            box-shadow: var(--shadow);
        }

        .message-content {
            max-width: 400px;
            word-wrap: break-word;
        }

        /* Footer стили */
        footer {
            background-color: var(--dark-color);
            color: white;
            text-align: center;
            padding: 1.5rem;
            margin-top: auto; /* Прижимаем footer к низу */
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        @media (max-width: 768px) {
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
            <h1>Обратная связь</h1>
            <nav>
                <a href="manage_products.php"><i class="fas fa-boxes"></i> Управление товарами</a>
                <a href="purchase.php"><i class="fas fa-shopping-cart"></i> Закупка товара</a>
                <a href="manage_news.php"><i class="fas fa-book"></i> Добавить новинку</a>
                <a href="index.php"><i class="fas fa-home"></i> На главную</a>
            </nav>
        </header>

        <main>
            <div class="container">
                <div class="card">
                    <h2>Сообщения поддержки</h2>
                    <?php if (empty($messages)): ?>
                        <div class="empty-message">
                            <p>Нет сообщений поддержки.</p>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Пользователь</th>
                                    <th>Сообщение</th>
                                    <th>Дата</th>
                                    <th>Статус</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($messages as $message): ?>
                                <tr class="status-<?php echo $message['status']; ?>">
                                    <td><?php echo $message['id']; ?></td>
                                    <td><?php echo htmlspecialchars($message['login']); ?></td>
                                    <td class="message-content"><?php echo nl2br(htmlspecialchars($message['message'])); ?></td>
                                    <td><?php echo $message['created_at']; ?></td>
                                    <td>
                                        <select onchange="updateStatus(this, <?php echo $message['id']; ?>)">
                                            <option value="new" <?php if ($message['status'] === 'new') echo 'selected'; ?>>Новое</option>
                                            <option value="in_progress" <?php if ($message['status'] === 'in_progress') echo 'selected'; ?>>В работе</option>
                                            <option value="resolved" <?php if ($message['status'] === 'resolved') echo 'selected'; ?>>Решено</option>
                                        </select>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button onclick="deleteMessage(<?php echo $message['id']; ?>)" 
                                                    class="btn btn-danger">
                                                <i class="fas fa-trash-alt"></i> Удалить
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </main>

        <footer>
            <p>© 2025 Manga Shop. Все права защищены.</p>
        </footer>
    </div>

    <script>
    function updateStatus(select, messageId) {
        const status = select.value;
        fetch('manager_support.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `status=${status}&message_id=${messageId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const row = select.closest('tr');
                // Удаляем все классы статуса
                row.classList.remove('status-new', 'status-in_progress', 'status-resolved');
                // Добавляем новый класс статуса
                row.classList.add(`status-${status}`);
            } else {
                alert('Ошибка: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Произошла ошибка при обновлении статуса');
        });
    }

    function deleteMessage(messageId) {
        if (confirm('Вы уверены, что хотите удалить это сообщение?')) {
            fetch('manager_support.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `message_id=${messageId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Ошибка: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Произошла ошибка при удалении сообщения');
            });
        }
    }
    </script>
</body>
</html>