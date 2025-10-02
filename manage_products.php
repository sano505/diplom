<?php
session_start();
require 'db.php';

// Проверка прав менеджера
if (!isset($_SESSION['type']) || $_SESSION['type'] !== 'manager') {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['purchase_list'])) {
    $_SESSION['purchase_list'] = [];
}

if (!isset($_SESSION['purchase_items'])) {
    $_SESSION['purchase_items'] = [];
}

// Изменяем обработчик добавления товара в закупку
if (isset($_GET['action']) && $_GET['action'] === 'add_to_purchase' && isset($_GET['id'])) {
    $product_id = $_GET['id'];
    $stmt = $conn->prepare("SELECT id, name, price FROM manga_info WHERE id = :id");
    $stmt->execute(['id' => $product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($product) {
        // Добавляем товар в сессию
        $_SESSION['purchase_items'][$product_id] = [
            'product_id' => $product_id,
            'name' => $product['name'],
            'price' => $product['price'],
            'quantity' => 1 // По умолчанию 1
        ];
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true, 
            'message' => 'Товар добавлен в список закупки', 
            'product_id' => $product_id, 
            'product_name' => $product['name']
        ]);
        exit;
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Товар не найден']);
        exit;
    }
}

// Обработка добавления товара
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = $_POST['name'];
    $img = 'img/' . basename($_FILES['img']['name']);
    
    if (move_uploaded_file($_FILES['img']['tmp_name'], $img)) {
        $stmt = $conn->prepare("INSERT INTO manga_info (name, img, price, quantity, genre, description, publisher, page_count, release_year, author, type) VALUES (:name, :img, :price, 0, :genre, :description, :publisher, :page_count, :release_year, :author, :type)");
        $stmt->execute([
            'name' => $name,
            'img' => basename($_FILES['img']['name']),
            'price' => $_POST['price'],
            'genre' => $_POST['genre'],
            'description' => $_POST['description'],
            'publisher' => $_POST['publisher'],
            'page_count' => $_POST['page_count'],
            'release_year' => $_POST['release_year'],
            'author' => $_POST['author'],
            'type' => $_POST['type']
        ]);
        $success_message = "Товар успешно добавлен!";
    } else {
        $error_message = "Ошибка загрузки файла.";
    }
}

// Обработка удаления товара
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $stmt = $conn->prepare("DELETE FROM manga_info WHERE id = :id");
    $stmt->execute(['id' => $_GET['id']]);
    $success_message = "Товар успешно удален!";
}

// Получение всех товаров
$stmt = $conn->query("SELECT * FROM manga_info ORDER BY id DESC");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление товарами</title>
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
            max-width: 1500px;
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

        textarea {
            resize: vertical;
            min-height: 100px;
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

        .btn-success {
            background-color: var(--success-color);
            color: white;
        }

        .btn-success:hover {
            background-color: #218838;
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

        th:nth-child(4),
td:nth-child(4) {
    padding-left: 2rem;
    padding-right: 2rem;
    min-width: 120px;
}

/* Стили для столбца "Кол-во" (5-й столбец) */
th:nth-child(5),
td:nth-child(5) {
    padding-left: 2rem;
    padding-right: 2rem;
    min-width: 120px;
}

/* Общие стили для всех ячеек таблицы (чтобы выравнивание было одинаковым) */
th, td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid var(--border-color);
    vertical-align: middle; /* Добавлено для вертикального выравнивания */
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

        .btn-show {
            background-color: #17a2b8;
            color: white;
        }

        .btn-edit {
            background-color: #ffc107;
            color: #212529;
        }

        .btn-delete {
            background-color: var(--danger-color);
            color: white;
        }

        .btn-purchase {
            background-color: var(--success-color);
            color: white;
        }

        .description-row {
            background-color: var(--light-color);
        }

        .description-content {
            padding: 1rem;
            line-height: 1.6;
        }

        footer {
            background-color: var(--dark-color);
            color: white;
            text-align: center;
            padding: 1.5rem;
            margin-top: 2rem;
        }

        .go-to-purchase {
            display: inline-block;
            margin-top: 1rem;
            color: var(--primary-color);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s;
        }

        .go-to-purchase:hover {
            color: var(--primary-hover);
            text-decoration: underline;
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
    <h1>Управление товарами</h1>
    <nav>
        <a href="purchase.php"><i class="fas fa-shopping-cart"></i> Закупка товара</a>
        <a href="manager_support.php"><i class="fas fa-headset"></i> Обратная связь</a>
        <a href="manage_news.php"><i class="fas fa-book"></i> Добавить новинку</a>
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

        <h2>Создать новую карточку с товаром</h2>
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
                <label for="genre">Жанр</label>
                <input type="text" name="genre" placeholder="Введите жанр" required>
            </div>

            <div class="form-group">
                <label for="publisher">Издатель</label>
                <select name="publisher" required>
                    <option value="Азбука-Аттикус">Азбука-Аттикус</option>
                    <option value="Фабрика Комиксов">Фабрика Комиксов</option>
                    <option value="Xl Media">Xl Media</option>
                    <option value="АСТ">АСТ</option>
                </select>
            </div>

            <div class="form-group">
                <label for="page_count">Количество страниц</label>
                <input type="number" name="page_count" placeholder="Введите кол-во страниц">
            </div>

            <div class="form-group">
                <label for="release_year">Год выпуска</label>
                <input type="number" name="release_year" placeholder="Введите год выпуска">
            </div>

            <div class="form-group">
                <label for="author">Автор</label>
                <input type="text" name="author" placeholder="Введите автора">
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
                <label for="description">Описание</label>
                <textarea name="description" placeholder="Введите описание"></textarea>
            </div>

            <div class="form-group full-width">
                <button type="submit" name="add_product" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Добавить товар
                </button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Список товаров</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Изображение</th>
                    <th>Название</th>
                    <th>Цена</th>
                    <th>Кол-во</th>
                    <th>Жанр</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($product['id']); ?></td>
                        <td>
                            <img src="img/<?php echo htmlspecialchars($product['img']); ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                 class="product-img">
                        </td>
                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                        <td><?php echo htmlspecialchars($product['price']); ?> ₽</td>
                        <td><?php echo htmlspecialchars($product['quantity'] ?? 0); ?></td>
                        <td><?php echo htmlspecialchars($product['genre']); ?></td>
                        <td>
                            <div class="action-buttons">
                                <button onclick="toggleDescription(<?php echo $product['id']; ?>)" 
                                        class="action-btn btn-show">
                                    <i class="fas fa-info-circle"></i> Описание
                                </button>
                                <a href="edit_product.php?id=<?php echo $product['id']; ?>" 
                                   class="action-btn btn-edit">
                                    <i class="fas fa-edit"></i> Изменить
                                </a>
                                <a href="manage_products.php?action=delete&id=<?php echo $product['id']; ?>" 
                                   onclick="return confirm('Вы уверены, что хотите удалить этот товар?');"
                                   class="action-btn btn-delete">
                                    <i class="fas fa-trash-alt"></i> Удалить
                                </a>
                                <button onclick="addToPurchase(<?php echo $product['id']; ?>)" 
                                        class="action-btn btn-purchase">
                                    <i class="fas fa-cart-plus"></i> Закупить
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr id="desc-<?php echo $product['id']; ?>" class="description-row" style="display: none;">
                        <td colspan="7">
                            <div class="description-content">
                                <h4>Подробная информация:</h4>
                                <p><strong>Издатель:</strong> <?php echo htmlspecialchars($product['publisher']); ?></p>
                                <p><strong>Страниц:</strong> <?php echo htmlspecialchars($product['page_count']); ?></p>
                                <p><strong>Год выпуска:</strong> <?php echo htmlspecialchars($product['release_year']); ?></p>
                                <p><strong>Автор:</strong> <?php echo htmlspecialchars($product['author']); ?></p>
                                <p><strong>Тип:</strong> <?php echo htmlspecialchars($product['type']); ?></p>
                                <p><strong>Описание:</strong></p>
                                <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <a href="purchase.php" class="go-to-purchase">
            <i class="fas fa-arrow-right"></i> Перейти к закупке
        </a>
    </div>
</div>

<footer>
    <p>© 2025 Manga Shop. Все права защищены.</p>
</footer>

<script>
    function toggleDescription(id) {
        const desc = document.getElementById("desc-" + id);
        if (desc.style.display === "none") {
            desc.style.display = "table-row";
        } else {
            desc.style.display = "none";
        }
    }

    function addToPurchase(id) {
        fetch(`manage_products.php?action=add_to_purchase&id=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    // Убрано перенаправление на purchase.php
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Произошла ошибка при добавлении товара');
            });
    }
</script>
</body>
</html>