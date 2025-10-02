<?php
session_start();
require 'db.php';

// Проверка прав менеджера
if (!isset($_SESSION['type']) || $_SESSION['type'] !== 'manager') {
    header('Location: index.php');
    exit;
}

// Получаем список товаров
if (isset($_GET['action']) && $_GET['action'] === 'clear_purchase') {
    $_SESSION['purchase_items'] = [];
    header('Location: purchase.php');
    exit;
}

// Получаем список товаров и выбранных товаров
$products = $conn->query("SELECT id, name, price FROM manga_info ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$selected_items = $_SESSION['purchase_items'] ?? [];

// Обработка формы закупки
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['purchase'])) {
    $delivery_date = $_POST['delivery_date'];
    $items = $_POST['items'];
    
    try {
        $conn->beginTransaction();
        
        foreach ($items as $item) {
            if (!empty($item['product_id']) && !empty($item['quantity'])) {
                $product_id = $item['product_id'];
                $quantity = (int)$item['quantity'];
                
                // Получаем данные о товаре
                $stmt = $conn->prepare("SELECT price FROM manga_info WHERE id = ?");
                $stmt->execute([$product_id]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($product) {
                    $price_per_unit = $product['price'] * 0.55;
                    $total_price = $price_per_unit * $quantity;
                    
                    // Добавляем запись о закупке
                    $stmt = $conn->prepare("INSERT INTO purchases (product_id, quantity, unit_price, total_price, delivery_date) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$product_id, $quantity, $price_per_unit, $total_price, $delivery_date]);
                    
                   
                }
            }
        }
        
        $conn->commit();
        $_SESSION['purchase_items'] = []; // Очищаем сессию
        $success_message = "Закупка успешно оформлена!";
    } catch (PDOException $e) {
        $conn->rollBack();
        $error_message = "Ошибка при оформлении закупки: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Закупка товара</title>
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

        .form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .item-row {
            background-color: var(--light-color);
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            position: relative;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .item-row:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .form-group {
            flex: 1;
            min-width: 250px;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        select, input {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        select:focus, input:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(110, 72, 170, 0.2);
        }

        .price-info {
            background-color: white;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 0.5rem;
            font-size: 1rem;
            border-left: 4px solid var(--primary-color);
        }

        .buttons {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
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

        .btn-secondary {
            background-color: var(--secondary-color);
            color: white;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(108, 117, 125, 0.3);
        }

        .remove-item {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            background: none;
            border: none;
            color: var(--danger-color);
            cursor: pointer;
            font-size: 1.5rem;
            transition: transform 0.3s;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .remove-item:hover {
            background-color: rgba(220, 53, 69, 0.1);
            transform: scale(1.1);
        }

        #delivery-date-group {
            margin-top: 1.5rem;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .item-row {
            animation: fadeIn 0.3s ease-out;
        }
    </style>
</head>
<body>
<header>
    <h1>Закупка товара</h1>
    <nav>
        <a href="manage_products.php"><i class="fas fa-boxes"></i> Управление товарами</a>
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

        <form method="POST" id="purchase-form">
    <div id="items-container">
        <?php if (!empty($selected_items)): ?>
            <?php foreach ($selected_items as $index => $item): ?>
                <div class="item-row" data-index="<?php echo $index; ?>">
                    <button type="button" class="remove-item" onclick="removeItem(this)" title="Удалить товар">
                        <i class="fas fa-times"></i>
                    </button>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="items-<?php echo $index; ?>-product_id">Товар</label>
                            <select name="items[<?php echo $index; ?>][product_id]" id="items-<?php echo $index; ?>-product_id" class="product-select" required>
                                <option value="">Выберите товар</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?php echo $product['id']; ?>" 
                                        data-price="<?php echo $product['price']; ?>"
                                        <?php echo ($product['id'] == $item['product_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="items-<?php echo $index; ?>-quantity">Количество</label>
                            <input type="number" name="items[<?php echo $index; ?>][quantity]" 
                                   id="items-<?php echo $index; ?>-quantity" min="1" 
                                   value="<?php echo $item['quantity']; ?>" class="quantity-input" required>
                        </div>

                        <div class="form-group">
                            <div class="price-info">
                                <div><strong>Цена закупки:</strong> <span class="unit-price">
                                    <?php echo number_format($item['price'] * 0.55, 2); ?></span> ₽</div>
                                <div><strong>Итого:</strong> <span class="total-price">
                                    <?php echo number_format($item['price'] * 0.55 * $item['quantity'], 2); ?></span> ₽</div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <!-- Пустая форма, если нет выбранных товаров -->
            <div class="item-row" data-index="0">
                <button type="button" class="remove-item" onclick="removeItem(this)" title="Удалить товар">
                    <i class="fas fa-times"></i>
                </button>
                <div class="form-row">
                    <div class="form-group">
                        <label for="items-0-product_id">Товар</label>
                        <select name="items[0][product_id]" id="items-0-product_id" class="product-select" required>
                            <option value="">Выберите товар</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?php echo $product['id']; ?>" data-price="<?php echo $product['price']; ?>">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="items-0-quantity">Количество</label>
                        <input type="number" name="items[0][quantity]" id="items-0-quantity" min="1" class="quantity-input" required>
                    </div>

                    <div class="form-group">
                        <div class="price-info">
                            <div><strong>Цена закупки:</strong> <span class="unit-price">0</span> ₽</div>
                            <div><strong>Итого:</strong> <span class="total-price">0</span> ₽</div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="buttons">
        <button type="button" class="btn-secondary" onclick="addItem()">
            <i class="fas fa-plus"></i> Добавить товар
        </button>
        <?php if (!empty($selected_items)): ?>
            <button type="button" class="btn-danger" onclick="clearPurchase()">
                <i class="fas fa-trash-alt"></i> Очистить список
            </button>
        <?php endif; ?>
    </div>

    <div class="form-group" id="delivery-date-group">
        <label for="delivery_date">Дата поставки</label>
        <input type="date" name="delivery_date" id="delivery_date" required>
    </div>

    <div class="buttons">
        <button type="submit" name="purchase" class="btn-primary">
            <i class="fas fa-check-circle"></i> Оформить закупку
        </button>
    </div>
</form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Инициализация обработчиков для первого элемента
        const initialSelect = document.querySelector('#items-0-product_id');
        const initialInput = document.querySelector('#items-0-quantity');
        
        if (initialSelect && initialInput) {
            initialSelect.addEventListener('change', function() {
                updatePriceForItem(this.closest('.item-row'));
            });
            
            initialInput.addEventListener('input', function() {
                updatePriceForItem(this.closest('.item-row'));
            });
        }
    });

    let itemCount = 1;

    function addItem() {
        const container = document.getElementById('items-container');
        if (!container) return;

        const newItem = document.createElement('div');
        newItem.className = 'item-row';
        newItem.dataset.index = itemCount;

        newItem.innerHTML = `
            <button type="button" class="remove-item" onclick="removeItem(this)" title="Удалить товар">
                <i class="fas fa-times"></i>
            </button>
            <div class="form-row">
                <div class="form-group">
                    <label for="items-${itemCount}-product_id">Товар</label>
                    <select name="items[${itemCount}][product_id]" id="items-${itemCount}-product_id" class="product-select" required>
                        <option value="">Выберите товар</option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?php echo $product['id']; ?>" data-price="<?php echo $product['price']; ?>">
                                <?php echo htmlspecialchars($product['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="items-${itemCount}-quantity">Количество</label>
                    <input type="number" name="items[${itemCount}][quantity]" id="items-${itemCount}-quantity" min="1" class="quantity-input" required>
                </div>

                <div class="form-group">
                    <div class="price-info">
                        <div><strong>Цена закупки:</strong> <span class="unit-price">0</span> ₽</div>
                        <div><strong>Итого:</strong> <span class="total-price">0</span> ₽</div>
                    </div>
                </div>
            </div>
        `;

        container.appendChild(newItem);

        // Добавляем обработчики для нового элемента
        const select = newItem.querySelector('.product-select');
        const input = newItem.querySelector('.quantity-input');

        if (select) {
            select.addEventListener('change', function() {
                updatePriceForItem(this.closest('.item-row'));
            });
        }

        if (input) {
            input.addEventListener('input', function() {
                updatePriceForItem(this.closest('.item-row'));
            });
        }

        itemCount++;
    }

    function removeItem(button) {
        const itemRow = button.closest('.item-row');
        if (!itemRow) return;

        if (document.querySelectorAll('.item-row').length > 1) {
            itemRow.remove();
            updateIndexes();
        } else {
            // Очищаем поля, если это последний элемент
            const select = itemRow.querySelector('.product-select');
            const input = itemRow.querySelector('.quantity-input');
            if (select) select.value = '';
            if (input) input.value = '';
            updatePriceForItem(itemRow);
        }
    }

    function updateIndexes() {
        const items = document.querySelectorAll('.item-row');
        items.forEach((item, index) => {
            item.dataset.index = index;

            const select = item.querySelector('.product-select');
            const input = item.querySelector('.quantity-input');

            if (select) {
                select.name = `items[${index}][product_id]`;
                select.id = `items-${index}-product_id`;
            }
            
            if (input) {
                input.name = `items[${index}][quantity]`;
                input.id = `items-${index}-quantity`;
            }
        });

        itemCount = items.length;
    }

    function updatePriceForItem(itemRow) {
        if (!itemRow) return;

        const select = itemRow.querySelector('.product-select');
        const input = itemRow.querySelector('.quantity-input');
        const unitPriceSpan = itemRow.querySelector('.unit-price');
        const totalPriceSpan = itemRow.querySelector('.total-price');

        if (select && input && unitPriceSpan && totalPriceSpan) {
            if (select.value && input.value) {
                const selectedOption = select.options[select.selectedIndex];
                const retailPrice = parseFloat(selectedOption.dataset.price);
                const quantity = parseInt(input.value);

                const purchasePrice = retailPrice * 0.55;
                const totalPrice = purchasePrice * quantity;

                unitPriceSpan.textContent = purchasePrice.toFixed(2);
                totalPriceSpan.textContent = totalPrice.toFixed(2);
            } else {
                unitPriceSpan.textContent = '0';
                totalPriceSpan.textContent = '0';
            }
        }
    }
    function clearPurchase() {
    if (confirm('Вы уверены, что хотите очистить список закупки?')) {
        window.location.href = 'purchase.php?action=clear_purchase';
    }
}

// Обновляем обработчик загрузки страницы
document.addEventListener('DOMContentLoaded', function() {
    // Инициализация обработчиков для всех элементов
    document.querySelectorAll('.product-select').forEach(select => {
        select.addEventListener('change', function() {
            updatePriceForItem(this.closest('.item-row'));
            updateSessionItem(this);
        });
    });
    
    document.querySelectorAll('.quantity-input').forEach(input => {
        input.addEventListener('input', function() {
            updatePriceForItem(this.closest('.item-row'));
            updateSessionItem(this);
        });
    });
});

function updateSessionItem(element) {
    const itemRow = element.closest('.item-row');
    if (!itemRow) return;
    
    const productId = itemRow.querySelector('.product-select').value;
    const quantity = itemRow.querySelector('.quantity-input').value;
    
    if (productId && quantity) {
        // Отправляем AJAX запрос для обновления сессии
        fetch('update_purchase_session.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `product_id=${productId}&quantity=${quantity}`
        }).catch(error => console.error('Error:', error));
    }
}
</script>
</body>
</html>