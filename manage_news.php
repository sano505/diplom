<?php
session_start();
require 'db.php';

// Проверка прав менеджера
if (!isset($_SESSION['type'])) {
    header('Location: index.php');
    exit;
}

// Обработка добавления новинки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_new'])) {
    $name = $_POST['name'];
    $img = 'img/' . basename($_FILES['img']['name']);
    $price = $_POST['price'];
    $delivery_date = $_POST['delivery_date'];
    $type = $_POST['type'];

    if (move_uploaded_file($_FILES['img']['tmp_name'], $img)) {
        $stmt = $conn->prepare("INSERT INTO new_manga (name, img, price, delivery_date, type) VALUES (:name, :img, :price, :delivery_date, :type)");
        $stmt->execute([
            'name' => $name,
            'img' => basename($_FILES['img']['name']),
            'price' => $price,
            'delivery_date' => $delivery_date,
            'type' => $type
        ]);
        $success_message = "Новинка успешно добавлена!";
    } else {
        $error_message = "Ошибка загрузки файла.";
    }
}

// Обработка удаления новинки
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $stmt = $conn->prepare("DELETE FROM new_manga WHERE id = :id");
    $stmt->execute(['id' => $_GET['id']]);
    $success_message = "Новинка успешно удалена!";
}

// Получение всех новинок
$stmt = $conn->query("SELECT * FROM new_manga ORDER BY delivery_date ASC");
$new_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление новинками</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Используем те же стили, что и в manage_products.php */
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
        textarea,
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
        select:focus,
        textarea:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(110, 72, 170, 0.2);
        }

        .manageForm {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .full-width {
            grid-column: 1 / -1;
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

        .product-img {
            width: 80px;
            height: auto;
            border-radius: 4px;
            object-fit: cover;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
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
<header>
    <h1>Управление новинками</h1>
    <nav>
        <a href="manage_products.php"><i class="fas fa-boxes"></i> Управление товарами</a>
        <a href="purchase.php"><i class="fas fa-shopping-cart"></i> Закупка товара</a>
        <a href="manager_support.php"><i class="fas fa-book"></i> Обратная связь</a>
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

        <h2>Добавить новинку</h2>
        <form method="POST" enctype="multipart/form-data" class="manageForm">
            <div class="form-group">
                <label for="name">Название</label>
                <input type="text" name="name" placeholder="Введите название" required>
            </div>

            <div class="form-group">
                <label for="img">Изображение</label>
                <input type="file" name="img" accept="image/*" required>
            </div>

            <div class="form-group">
                <label for="price">Цена</label>
                <input type="number" step="0.01" name="price" placeholder="Введите цену" required>
            </div>

            <div class="form-group">
                <label for="delivery_date">Дата поставки</label>
                <input type="date" name="delivery_date" required>
            </div>

            <div class="form-group">
                <label for="type">Тип</label>
                <select name="type" required>
                    <option value="Манга">Манга</option>
                    <option value="Манхва">Манхва</option>
                    <option value="Ранобэ">Ранобэ</option>
                </select>
            </div>

            <div class="form-group full-width">
                <button type="submit" name="add_new" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Добавить новинку
                </button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Список новинок</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Изображение</th>
                    <th>Название</th>
                    <th>Цена</th>
                    <th>Дата поставки</th>
                    <th>Тип</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($new_items as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['id']); ?></td>
                        <td>
                            <img src="img/<?php echo htmlspecialchars($item['img']); ?>" 
                                 alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                 class="product-img">
                        </td>
                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                        <td><?php echo htmlspecialchars($item['price']); ?> ₽</td>
                        <td><?php echo htmlspecialchars($item['delivery_date']); ?></td>
                        <td><?php echo htmlspecialchars($item['type']); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="edit_new.php?id=<?php echo $item['id']; ?>" 
                                   class="action-btn btn-edit">
                                    <i class="fas fa-edit"></i> Изменить
                                </a>
                                <a href="manage_news.php?action=delete&id=<?php echo $item['id']; ?>" 
                                   onclick="return confirm('Вы уверены, что хотите удалить эту новинку?');"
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
</body>
</html>