<?php
session_start();
require 'db.php';

// Проверка прав работника склада
if (!isset($_SESSION['type']) || $_SESSION['type'] !== 'employee') {
    header('Location: index.php');
    exit;
}

// Обработка принятия поставки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accept_delivery'])) {
    $delivery_id = $_POST['delivery_id'];
    
    try {
        $conn->beginTransaction();
        
        // Получаем информацию о поставке
        $stmt = $conn->prepare("SELECT product_id, quantity FROM purchases WHERE id = ? AND status = 'pending'");
        $stmt->execute([$delivery_id]);
        $delivery = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($delivery) {
            // Обновляем статус поставки
            $stmt = $conn->prepare("UPDATE purchases SET status = 'completed', accepted_at = NOW() WHERE id = ?");
            $stmt->execute([$delivery_id]);
            
            // Увеличиваем количество товара на складе
            $stmt = $conn->prepare("UPDATE manga_info SET quantity = quantity + ? WHERE id = ?");
            $stmt->execute([$delivery['quantity'], $delivery['product_id']]);
            
            $conn->commit();
            $success_message = "Поставка успешно принята!";
        } else {
            $error_message = "Поставка не найдена или уже принята";
        }
    } catch (PDOException $e) {
        $conn->rollBack();
        $error_message = "Ошибка при принятии поставки: " . $e->getMessage();
    }
}

// Получаем список ожидающих поставок
$deliveries = $conn->query("
    SELECT p.*, m.name as product_name 
    FROM purchases p
    JOIN manga_info m ON p.product_id = m.id
    WHERE p.status = 'pending'
    ORDER BY p.delivery_date
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Прием поставок</title>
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
            max-width: 1200px;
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

        h1 {
            
            margin-bottom: 1.5rem;
            font-size: 1.8rem;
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

        .delivery-list {
            display: grid;
            gap: 1.5rem;
        }

        .delivery-item {
            background-color: var(--light-color);
            padding: 1.5rem;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 1rem;
            align-items: center;
        }

        .delivery-item:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .delivery-info {
            display: flex;
            flex-direction: column;
        }

        .delivery-label {
            font-size: 0.9rem;
            color: var(--secondary-color);
            margin-bottom: 0.3rem;
        }

        .delivery-value {
            font-weight: 600;
            color: var(--dark-color);
        }

        .delivery-product {
            font-weight: 600;
            color: var(--primary-color);
        }

        .buttons {
            display: flex;
            gap: 1rem;
        }

        button {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            display: flex;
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
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
        }

        .no-deliveries {
            text-align: center;
            padding: 2rem;
            color: var(--secondary-color);
            font-size: 1.1rem;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .delivery-item {
            animation: fadeIn 0.3s ease-out;
        }
    </style>
</head>
<body>
<header>
    <h1>Прием поставок</h1>
    <nav>
        <a href="warehouse_inventory.php"><i class="fas fa-boxes"></i> Инвентарь</a>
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

        <h1>Ожидающие поставки</h1>

        <?php if (empty($deliveries)): ?>
            <div class="no-deliveries">
                <i class="fas fa-check-circle" style="font-size: 2rem; margin-bottom: 1rem; color: var(--success-color);"></i>
                <p>Нет ожидающих поставок</p>
            </div>
        <?php else: ?>
            <div class="delivery-list">
                <?php foreach ($deliveries as $delivery): ?>
                    <div class="delivery-item">
                        <div class="delivery-info">
                            <span class="delivery-label">Товар</span>
                            <span class="delivery-product"><?php echo htmlspecialchars($delivery['product_name']); ?></span>
                        </div>
                        
                        <div class="delivery-info">
                            <span class="delivery-label">Количество</span>
                            <span class="delivery-value"><?php echo $delivery['quantity']; ?> шт.</span>
                        </div>
                        
                        <div class="delivery-info">
                            <span class="delivery-label">Дата поставки</span>
                            <span class="delivery-value"><?php echo date('d.m.Y', strtotime($delivery['delivery_date'])); ?></span>
                        </div>
                        
                        <form method="POST" style="margin: 0;">
                            <input type="hidden" name="delivery_id" value="<?php echo $delivery['id']; ?>">
                            <button type="submit" name="accept_delivery" class="btn-success">
                                <i class="fas fa-check"></i> Принять
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>