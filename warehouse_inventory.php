<?php
session_start();
require 'db.php';

// Проверка прав работника склада (исправлено с 'manager' на 'warehouse')
if (!isset($_SESSION['type']) || $_SESSION['type'] !== 'employee') {
    header('Location: index.php');
    exit;
}

// Получаем список товаров с их адресами
$inventory = $conn->query("
    SELECT m.id, m.name, m.price, m.quantity, m.img, 
           pl.section, pl.shelf, pl.position
    FROM manga_info m
    LEFT JOIN product_locations pl ON m.id = pl.product_id
    ORDER BY m.name
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Инвентарь склада</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Стили остаются без изменений */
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
    max-width: 1260px; /* Было 1200px, увеличили на 60px */
    margin: 0 auto 3rem;
    padding: 0 1.5rem;
}

.card {
    background: white;
    border-radius: 10px;
    box-shadow: var(--shadow);
    padding: 2rem;
    margin-bottom: 2rem;
    /* Убрали предыдущие изменения */
}

        h1 {
          
            margin-bottom: 1.5rem;
            font-size: 1.8rem;
        }

        .inventory-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.5rem;
        }

        .inventory-table th, .inventory-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }

        .inventory-table th {
            background-color: var(--light-color);
            font-weight: 600;
        }

        .inventory-table tr:hover {
            background-color: rgba(110, 72, 170, 0.05);
        }

        .product-image {
            width: 180px;
            height: 260px;
            object-fit: cover;
            border-radius: 4px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .location-cell span {
    display: inline-block;
    margin-right: 10px;
}

.location-cell span:last-child {
    margin-right: 0;
}
        .location-label {
            font-size: 0.8rem;
            color: var(--secondary-color);
        }

        .no-image {
            width: 60px;
            height: 80px;
            background-color: var(--light-color);
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            color: var(--secondary-color);
        }

        .quantity-low {
            color: #dc3545;
            font-weight: 600;
        }

        .quantity-normal {
            color: #28a745;
            font-weight: 600;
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
    border: none;
    cursor: pointer;
}

.btn-edit:hover {
    background-color: #e0a800;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}
    </style>
</head>
<body>
<header>
    <h1>Инвентарь склада</h1>
    <nav>
        <a href="deliveries.php"><i class="fas fa-truck"></i> Поставки</a>
        <a href="index.php"><i class="fas fa-home"></i> На главную</a>
    </nav>
</header>

<div class="container">
    <div class="card">
        <h1>Товары на складе</h1>
        
        <table class="inventory-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Изображение</th>
            <th>Название</th>
            <th>Количество</th>
            <th>Местоположение</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($inventory as $item): ?>
        <tr>
            <td><?php echo $item['id']; ?></td>
            <td>
                <?php if (!empty($item['img'])): ?>
                    <img src="img/<?php echo htmlspecialchars($item['img']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="product-image">
                <?php else: ?>
                    <div class="no-image">
                        <i class="fas fa-image"></i>
                    </div>
                <?php endif; ?>
            </td>
            <td><?php echo htmlspecialchars($item['name']); ?></td>
            <td class="<?php echo $item['quantity'] < 10 ? 'quantity-low' : 'quantity-normal'; ?>">
                <?php echo $item['quantity']; ?> шт.
            </td>
            <td>
                <div class="location-cell">
                    <?php if (!empty($item['section'])): ?>
                        <span>Секция: <?php echo htmlspecialchars($item['section']); ?> | 
                        Полка: <?php echo htmlspecialchars($item['shelf']); ?> | 
                        Позиция: <?php echo htmlspecialchars($item['position']); ?></span>
                    <?php else: ?>
                        <span>Местоположение не указано</span>
                    <?php endif; ?>
                </div>
            </td>
            <td>
    <div class="action-buttons">
        <a href="edit_location.php?id=<?php echo $item['id']; ?>" class="action-btn btn-edit">
            <i class="fas fa-edit"></i> Изменить
        </a>
    </div>
</td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
    </div>
</div>
</body>
</html>