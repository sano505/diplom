<?php
session_start();
require 'db.php';

if (!isset($_SESSION['login']) || $_SESSION['type'] !== 'manager') {
    header("Location: index.php");
    exit;
}

if (isset($_GET['id'])) {
    $stmt = $conn->prepare("SELECT * FROM manga_info WHERE id = :id");
    $stmt->execute(['id' => $_GET['id']]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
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
    <title>Редактировать товар | Manga Shop</title>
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

        input, select, textarea {
            width: 100%;
            padding: 0.6rem 0.8rem;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 0.9rem;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        input:focus, select:focus, textarea:focus {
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

        .current-image {
            margin: 1rem 0;
            padding: 1rem;
            background: var(--light-color);
            border-radius: 8px;
            border: 1px dashed var(--border-color);
        }

        .current-image img {
            max-width: 200px;
            max-height: 200px;
            display: block;
            margin-top: 0.5rem;
            border-radius: 4px;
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
            
            .current-image img {
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
<div class="wrapper">
    <header>
        <h1>Редактировать товар</h1>
        <nav>
            <a href="manage_products.php"><i class="fas fa-arrow-left"></i> Назад к списку</a>
        </nav>
    </header>

    <div class="container">
        <div class="card">
            <h2>Редактирование товара</h2>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Название*</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="price">Цена*</label>
                        <input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($product['price']); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="genre">Жанр*</label>
                        <input type="text" name="genre" value="<?php echo htmlspecialchars($product['genre']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="type">Тип*</label>
                        <input type="text" name="type" value="<?php echo htmlspecialchars($product['type']); ?>" required>
                    </div>
                </div>

                <div class="section-title">Изображение товара</div>
                <div class="current-image">
                    <p>Текущее изображение:</p>
                    <img src="img/<?php echo htmlspecialchars($product['img']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                </div>
                <div class="form-group">
                    <label for="img">Новое изображение</label>
                    <input type="file" name="img" accept="image/*">
                </div>

                <div class="section-title">Детали товара</div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="publisher">Издатель</label>
                        <input type="text" name="publisher" value="<?php echo htmlspecialchars($product['publisher']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="author">Автор</label>
                        <input type="text" name="author" value="<?php echo htmlspecialchars($product['author']); ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="page_count">Кол-во страниц</label>
                        <input type="number" name="page_count" value="<?php echo htmlspecialchars($product['page_count']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="release_year">Год выпуска</label>
                        <input type="number" name="release_year" value="<?php echo htmlspecialchars($product['release_year']); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Описание</label>
                    <textarea name="description"><?php echo htmlspecialchars($product['description']); ?></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Сохранить
                    </button>
                    <a href="manage_products.php" class="btn btn-secondary">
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