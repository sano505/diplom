<?php
session_start();
require 'db.php';

// Проверка прав менеджера
if (!isset($_SESSION['type']) || $_SESSION['type'] !== 'manager') {
    header('Location: index.php');
    exit;
}

// Получение данных новинки для редактирования
if (isset($_GET['id'])) {
    $stmt = $conn->prepare("SELECT * FROM new_manga WHERE id = :id");
    $stmt->execute(['id' => $_GET['id']]);
    $new_item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$new_item) {
        header('Location: manage_news.php');
        exit;
    }
} else {
    header('Location: manage_news.php');
    exit;
}

// Обработка формы редактирования
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_new'])) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $delivery_date = $_POST['delivery_date'];
    $type = $_POST['type'];
    
    // Если загружено новое изображение
    if (!empty($_FILES['img']['name'])) {
        $img = 'img/' . basename($_FILES['img']['name']);
        if (move_uploaded_file($_FILES['img']['tmp_name'], $img)) {
            // Удаляем старое изображение
            if (file_exists('img/' . $new_item['img'])) {
                unlink('img/' . $new_item['img']);
            }
            $img_name = basename($_FILES['img']['name']);
        } else {
            $error_message = "Ошибка загрузки файла.";
        }
    } else {
        $img_name = $new_item['img'];
    }
    
    if (!isset($error_message)) {
        $stmt = $conn->prepare("UPDATE new_manga SET name = :name, img = :img, price = :price, delivery_date = :delivery_date, type = :type WHERE id = :id");
        $stmt->execute([
            'name' => $name,
            'img' => $img_name,
            'price' => $price,
            'delivery_date' => $delivery_date,
            'type' => $type,
            'id' => $_GET['id']
        ]);
        $success_message = "Новинка успешно обновлена!";
        // Обновляем данные для отображения
        $new_item = array_merge($new_item, [
            'name' => $name,
            'img' => $img_name,
            'price' => $price,
            'delivery_date' => $delivery_date,
            'type' => $type
        ]);
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование новинки</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Используем те же стили, что и в manage_news.php */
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
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }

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
            max-width: 800px;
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

        .alert {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 8px;
            font-size: 1rem;
            border-left: 4px solid transparent;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left-color: var(--success-color);
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border-left-color: var(--danger-color);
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
        input[type="number"],
        input[type="date"],
        select,
        input[type="file"] {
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

        .current-image {
            width: 150px;
            height: auto;
            border-radius: 8px;
            margin-bottom: 1rem;
            display: block;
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

        .btn-danger {
            background-color: var(--danger-color);
            color: white;
        }

        .btn-danger:hover {
            background-color: #c82333;
            transform: translateY(-2px);
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
<header>
    <h1>Редактирование новинки</h1>
    <nav>
        <a href="manage_news.php"><i class="fas fa-arrow-left"></i> Назад к списку</a>
        <a href="index.php"><i class="fas fa-home"></i> На главную</a>
    </nav>
</header>

<div class="container">
    <div class="card">
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <h2>Редактировать новинку</h2>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Текущее изображение</label>
                <img src="img/<?php echo htmlspecialchars($new_item['img']); ?>" 
                     alt="<?php echo htmlspecialchars($new_item['name']); ?>" 
                     class="current-image">
                <label for="img">Новое изображение (оставьте пустым, чтобы не изменять)</label>
                <input type="file" name="img" accept="image/*">
            </div>

            <div class="form-group">
                <label for="name">Название</label>
                <input type="text" name="name" placeholder="Введите название" 
                       value="<?php echo htmlspecialchars($new_item['name']); ?>" required>
            </div>

            <div class="form-group">
                <label for="price">Цена</label>
                <input type="number" step="0.01" name="price" placeholder="Введите цену" 
                       value="<?php echo htmlspecialchars($new_item['price']); ?>" required>
            </div>

            <div class="form-group">
                <label for="delivery_date">Дата поставки</label>
                <input type="date" name="delivery_date" 
                       value="<?php echo htmlspecialchars($new_item['delivery_date']); ?>" required>
            </div>

            <div class="form-group">
                <label for="type">Тип</label>
                <select name="type" required>
                    <option value="Манга" <?php echo $new_item['type'] === 'Манга' ? 'selected' : ''; ?>>Манга</option>
                    <option value="Манхва" <?php echo $new_item['type'] === 'Манхва' ? 'selected' : ''; ?>>Манхва</option>
                    <option value="Ранобэ" <?php echo $new_item['type'] === 'Ранобэ' ? 'selected' : ''; ?>>Ранобэ</option>
                </select>
            </div>

            <div class="action-buttons">
                <button type="submit" name="update_new" class="btn btn-primary">
                    <i class="fas fa-save"></i> Сохранить изменения
                </button>
                <a href="manage_news.php" class="btn btn-danger">
                    <i class="fas fa-times"></i> Отмена
                </a>
            </div>
        </form>
    </div>
</div>

<footer>
    <p>© 2025 Manga Shop. Все права защищены.</p>
</footer>
</body>
</html>