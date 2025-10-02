<?php
session_start();
require 'db.php';

// Проверка прав работника склада
if (!isset($_SESSION['type']) || $_SESSION['type'] !== 'employee') {
    header('Location: index.php');
    exit;
}

// Получаем информацию о товаре
$product_id = $_GET['id'] ?? null;
$product = null;
$location = null;

if ($product_id) {
    $stmt = $conn->prepare("SELECT id, name FROM manga_info WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($product) {
        $stmt = $conn->prepare("SELECT * FROM product_locations WHERE product_id = ?");
        $stmt->execute([$product_id]);
        $location = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_location'])) {
    $section = $_POST['section'];
    $shelf = $_POST['shelf'];
    $position = $_POST['position'];
    
    try {
        if ($location) {
            // Обновляем существующую запись
            $stmt = $conn->prepare("UPDATE product_locations SET section = ?, shelf = ?, position = ? WHERE product_id = ?");
            $stmt->execute([$section, $shelf, $position, $product_id]);
        } else {
            // Создаем новую запись
            $stmt = $conn->prepare("INSERT INTO product_locations (product_id, section, shelf, position) VALUES (?, ?, ?, ?)");
            $stmt->execute([$product_id, $section, $shelf, $position]);
        }
        
        $success_message = "Местоположение товара успешно сохранено!";
        header("Location: warehouse_inventory.php");
        exit;
    } catch (PDOException $e) {
        $error_message = "Ошибка при сохранении местоположения: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование местоположения</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Стили аналогичные warehouse_inventory.php */
        :root {
            --primary-color: #6e48aa;
            --primary-hover: #5d3a99;
            --secondary-color: #6c757d;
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

        .form-group {
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        input, select {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            font-size: 1rem;
        }

        .buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-secondary {
            background-color: var(--secondary-color);
            color: white;
        }
    </style>
</head>
<body>
<header>
    <h1>Редактирование местоположения</h1>
</header>

<div class="container">
    <div class="card">
        <?php if ($product): ?>
            <h2><?php echo htmlspecialchars($product['name']); ?></h2>
            
            <form method="POST">
                <div class="form-group">
                    <label for="section">Секция</label>
                    <input type="text" id="section" name="section" value="<?php echo htmlspecialchars($location['section'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="shelf">Полка</label>
                    <input type="text" id="shelf" name="shelf" value="<?php echo htmlspecialchars($location['shelf'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="position">Позиция</label>
                    <input type="text" id="position" name="position" value="<?php echo htmlspecialchars($location['position'] ?? ''); ?>" required>
                </div>
                
                <div class="buttons">
                    <button type="submit" name="save_location" class="btn btn-primary">
                        <i class="fas fa-save"></i> Сохранить
                    </button>
                    <a href="warehouse_inventory.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Назад
                    </a>
                </div>
            </form>
        <?php else: ?>
            <p>Товар не найден</p>
            <a href="warehouse_inventory.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Назад к инвентарю
            </a>
        <?php endif; ?>
    </div>
</div>
</body>
</html>