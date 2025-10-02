<?php
session_start();
require 'db.php';

// Проверка прав доступа (только для сотрудников склада)
if (!isset($_SESSION['login']) || ($_SESSION['type'] ?? '') !== 'employee') {
    header("Location: login.php");
    exit;
}

// Получение списка заказов, готовых к сборке
try {
    $sql = "SELECT 
                o.id AS order_id,
                o.order_date,
                o.delivery_type,
                o.delivery_address,
                oi.manga_id,
                oi.quantity,
                mi.name AS manga_name,
                mi.img AS manga_img,
                mi.quantity AS stock_quantity,
                pl.section,
                pl.shelf,
                pl.position
            FROM 
                orders o
            JOIN 
                order_items oi ON o.id = oi.order_id
            JOIN 
                manga_info mi ON oi.manga_id = mi.id
            LEFT JOIN
                product_locations pl ON oi.manga_id = pl.product_id
            WHERE
                o.id NOT IN (
                    SELECT DISTINCT order_id 
                    FROM order_items 
                    WHERE collected_at IS NOT NULL
                )
            ORDER BY 
                o.order_date ASC";

    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Группируем товары по заказам
    $orders = [];
    foreach ($orderItems as $item) {
        $orderId = $item['order_id'];
        if (!isset($orders[$orderId])) {
            $orders[$orderId] = [
                'order_date' => $item['order_date'],
                'delivery_type' => $item['delivery_type'],
                'delivery_address' => $item['delivery_address'],
                'items' => []
            ];
        }
        $orders[$orderId]['items'][] = $item;
    }
} catch (PDOException $e) {
    $error = "Ошибка при получении списка заказов: " . $e->getMessage();
}

// Обработка отметки о собранном заказе
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $orderId = $_POST['order_id'];
    
    try {
        $conn->beginTransaction();
        
        // Проверяем, все ли товары в наличии
        $checkSql = "SELECT 
                        oi.manga_id, 
                        oi.quantity, 
                        mi.quantity AS stock 
                    FROM 
                        order_items oi
                    JOIN 
                        manga_info mi ON oi.manga_id = mi.id
                    WHERE 
                        oi.order_id = :order_id";
        
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
        $checkStmt->execute();
        $itemsToCheck = $checkStmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($itemsToCheck as $item) {
            if ($item['quantity'] > $item['stock']) {
                throw new Exception("Товар ID {$item['manga_id']} отсутствует в достаточном количестве на складе");
            }
        }
        
        // Обновляем количество товаров на складе
        $updateSql = "UPDATE manga_info mi
                      JOIN order_items oi ON mi.id = oi.manga_id
                      SET mi.quantity = mi.quantity - oi.quantity
                      WHERE oi.order_id = :order_id";
        
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
        $updateStmt->execute();
        
        // Помечаем товары как собранные (добавляем дату сбора)
        $statusSql = "UPDATE order_items 
                      SET collected_at = NOW(), 
                          collected_by = :employee_id
                      WHERE order_id = :order_id";
        
        $statusStmt = $conn->prepare($statusSql);
        $statusStmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
        $statusStmt->bindParam(':employee_id', $_SESSION['user_id'], PDO::PARAM_INT);
        $statusStmt->execute();
        
        $conn->commit();
        $success = "Заказ #$orderId успешно помечен как собранный";
        
        // Обновляем список заказов после изменения
        header("Location: warehouse_zakaz.php");
        exit;
    } catch (Exception $e) {
        $conn->rollBack();
        $error = "Ошибка при обработке заказа: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление заказами - Склад</title>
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

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left-color: var(--success-color);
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

        .btn-success {
            background-color: var(--success-color);
            color: white;
        }

        .btn-success:hover {
            background-color: #218838;
        }

        .order-container {
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .order-items {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .order-item {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1rem;
            display: flex;
            transition: all 0.3s;
        }

        .order-item:hover {
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .item-img {
            width: 80px;
            height: 120px;
            object-fit: cover;
            border-radius: 4px;
            margin-right: 1rem;
        }

        .item-info {
            flex-grow: 1;
        }

        .item-info p {
            margin-bottom: 0.5rem;
        }

        .item-info strong {
            color: var(--dark-color);
        }

        .location-info {
            background-color: var(--light-color);
            padding: 0.5rem;
            border-radius: 6px;
            margin-top: 0.5rem;
            font-size: 0.9rem;
        }

        .stock-info {
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }

        .stock-low {
            color: var(--danger-color);
            font-weight: 600;
        }

        .stock-ok {
            color: var(--success-color);
        }

        .no-orders {
            text-align: center;
            padding: 2rem;
            color: var(--secondary-color);
            font-size: 1.1rem;
        }

        footer {
            background-color: var(--dark-color);
            color: white;
            text-align: center;
            padding: 1.5rem;
            margin-top: auto;
        }

        @media (max-width: 768px) {
            .order-items {
                grid-template-columns: 1fr;
            }
            
            .order-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
<div class="wrapper">
    <header>
        <h1>Управление заказами - Склад</h1>
        <nav>
            <a href="index.php"><i class="fas fa-home"></i> На главную</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Выйти</a>
        </nav>
    </header>

    <div class="container">
        <div class="card">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <h2>Заказы для сборки</h2>
            
            <?php if (empty($orders)): ?>
                <div class="no-orders">
                    <p>Нет заказов для обработки</p>
                </div>
            <?php else: ?>
                <?php foreach ($orders as $orderId => $order): ?>
                    <div class="order-container">
                        <div class="order-header">
                            <div>
                                <h3>Заказ #<?php echo htmlspecialchars($orderId); ?></h3>
                                <p><strong>Дата:</strong> <?php echo htmlspecialchars($order['order_date']); ?></p>
                                <p><strong>Тип доставки:</strong> <?php echo htmlspecialchars($order['delivery_type'] === 'pickup' ? 'Самовывоз' : 'Курьер'); ?></p>
                                <?php if ($order['delivery_type'] !== 'pickup'): ?>
                                    <p><strong>Адрес:</strong> <?php echo htmlspecialchars($order['delivery_address']); ?></p>
                                <?php endif; ?>
                            </div>
                            <form method="post">
                                <input type="hidden" name="order_id" value="<?php echo $orderId; ?>">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-check-circle"></i> Заказ собран
                                </button>
                            </form>
                        </div>
                        
                        <h4>Товары в заказе:</h4>
                        <div class="order-items">
                            <?php foreach ($order['items'] as $item): 
                                $isLowStock = $item['quantity'] > $item['stock_quantity'];
                            ?>
                                <div class="order-item">
                                    <img src="img/<?php echo htmlspecialchars($item['manga_img']); ?>" 
                                         alt="<?php echo htmlspecialchars($item['manga_name']); ?>" 
                                         class="item-img"
                                         onerror="this.src='img/no-image.jpg'">
                                    <div class="item-info">
                                        <p><strong><?php echo htmlspecialchars($item['manga_name']); ?></strong></p>
                                        <p><strong>Количество:</strong> <?php echo htmlspecialchars($item['quantity']); ?></p>
                                        <p><strong>ID товара:</strong> <?php echo htmlspecialchars($item['manga_id']); ?></p>
                                        <div class="stock-info <?php echo $isLowStock ? 'stock-low' : 'stock-ok'; ?>">
                                            <strong>На складе:</strong> <?php echo htmlspecialchars($item['stock_quantity']); ?>
                                            <?php if ($isLowStock): ?>
                                                (недостаточно)
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($item['section'])): ?>
                                            <div class="location-info">
                                                <strong>Местоположение:</strong><br>
                                                Секция <?php echo htmlspecialchars($item['section']); ?>, 
                                                Полка <?php echo htmlspecialchars($item['shelf']); ?>, 
                                                Позиция <?php echo htmlspecialchars($item['position']); ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="location-info">Местоположение не указано</div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p>© 2025 Manga Shop. Все права защищены.</p>
    </footer>
</div>
</body>
</html>