<?php
ob_start();
session_start();
require 'db.php';

// Функция для отправки JSON-ответа
function sendJsonResponse($success, $message, $debug = null) {
    $response = ['success' => $success, 'message' => $message];
    if (isset($_ENV['APP_DEBUG']) && $_ENV['APP_DEBUG'] === 'true' && $debug !== null) {
        $response['debug'] = $debug;
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response);
    exit;
}

// Проверяем, авторизован ли пользователь
if (!isset($_SESSION['login'])) {
    sendJsonResponse(false, 'Пожалуйста, авторизуйтесь для оформления заказа.');
}

// Получаем ID пользователя из сессии
$user_id = $_SESSION['user_id'] ?? null;
if ($user_id === null) {
    sendJsonResponse(false, 'Произошла ошибка при оформлении заказа. Попробуйте позже.');
}

// Получаем данные из POST-запроса
$first_name = $_POST['name'] ?? '';
$last_name = $_POST['last_name'] ?? '';
$middle_name = $_POST['middle_name'] ?? '';
$phone = $_POST['phone'] ?? '';
$email = $_POST['email'] ?? '';
$city = $_POST['city'] ?? '';
$delivery_type = $_POST['delivery'] ?? '';
$delivery_address = $_POST['delivery_address'] ?? null;
$payment_method = $_POST['payment'] ?? '';
$bonusUsed = (int)($_POST['bonusUsed'] ?? 0);
$finalPrice = (float)($_POST['finalPrice'] ?? 0);

// Валидация данных
if (empty($first_name) || empty($last_name) || empty($phone) || empty($email)) {
    sendJsonResponse(false, 'Пожалуйста, заполните все обязательные поля.');
}

// Обновляем или создаем запись о пользователе в user_info
try {
    $stmt = $conn->prepare("SELECT user_id FROM user_info WHERE user_id = :user_id");
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $user_exists = $stmt->fetch(PDO::FETCH_ASSOC);

    $sql = $user_exists ?
        "UPDATE user_info SET name = :name, last_name = :last_name, middle_name = :middle_name, phone = :phone, city = :city WHERE user_id = :user_id" :
        "INSERT INTO user_info (user_id, name, last_name, middle_name, phone, city) VALUES (:user_id, :name, :last_name, :middle_name, :phone, :city)";

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':name', $first_name, PDO::PARAM_STR);
    $stmt->bindParam(':last_name', $last_name, PDO::PARAM_STR);
    $stmt->bindParam(':middle_name', $middle_name, PDO::PARAM_STR);
    $stmt->bindParam(':phone', $phone, PDO::PARAM_STR);
    $stmt->bindParam(':city', $city, PDO::PARAM_STR);
    $stmt->execute();

} catch (PDOException $e) {
    error_log('Ошибка при обновлении данных пользователя: ' . $e->getMessage());
    // Не прерываем выполнение, так как это не критично для заказа
}

// Получаем данные корзины из POST-запроса
$cart_items = json_decode($_POST['cart_items'] ?? '[]', true);
if (empty($cart_items)) {
    sendJsonResponse(false, 'Ваша корзина пуста.');
}

// Рассчитываем общую сумму заказа
$total_amount = 0;
$order_items = [];
$ids = implode(',', array_column($cart_items, 'id'));

try {
    $stmt = $conn->prepare("SELECT id, price FROM manga_info WHERE id IN ($ids)");
    $stmt->execute();
    $mangaItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Создаем ассоциативный массив для быстрого поиска количества по ID товара
    $itemQuantities = [];
    foreach ($cart_items as $item) {
        $itemQuantities[$item['id']] = $item['quantity'];
    }

    foreach ($mangaItems as $item) {
        $manga_id = $item['id'];
        $price = $item['price'];
        $quantity = $itemQuantities[$manga_id] ?? 1;
        $total_amount += $price * $quantity;
        $order_items[] = [
            'manga_id' => $manga_id,
            'quantity' => $quantity,
            'price' => $price
        ];
    }
} catch (PDOException $e) {
    error_log('Ошибка при расчете суммы заказа: ' . $e->getMessage());
    sendJsonResponse(false, 'Произошла ошибка при расчете суммы заказа. Попробуйте позже.');
}

// Начинаем транзакцию
try {
    $conn->beginTransaction();
    
    // 1. Создаем заказ
    $sql = "INSERT INTO orders (user_id, total_amount, first_name, last_name, middle_name, phone, email, delivery_type, delivery_address, payment_method, bonus_used, bonus_added)
    VALUES (:user_id, :total_amount, :first_name, :last_name, :middle_name, :phone, :email, :delivery_type, :delivery_address, :payment_method, :bonus_used, :bonus_added)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindValue(':total_amount', $finalPrice, PDO::PARAM_STR);
    $stmt->bindValue(':first_name', $first_name, PDO::PARAM_STR);
    $stmt->bindValue(':last_name', $last_name, PDO::PARAM_STR);
    $stmt->bindValue(':middle_name', $middle_name, PDO::PARAM_STR);
    $stmt->bindValue(':phone', $phone, PDO::PARAM_STR);
    $stmt->bindValue(':email', $email, PDO::PARAM_STR);
    $stmt->bindValue(':delivery_type', $delivery_type, PDO::PARAM_STR);
    $stmt->bindValue(':delivery_address', $delivery_address, PDO::PARAM_STR);
    $stmt->bindValue(':payment_method', $payment_method, PDO::PARAM_STR);
    $stmt->bindValue(':bonus_used', $bonusUsed, PDO::PARAM_INT);
    
    $bonusToAdd = floor($finalPrice * 0.1);
    $stmt->bindValue(':bonus_added', $bonusToAdd, PDO::PARAM_INT);
    $stmt->execute();

    $order_id = $conn->lastInsertId();

    // 2. Добавляем товары в заказ
    $sql_items = "INSERT INTO order_items (order_id, user_id, manga_id, quantity, price) VALUES (:order_id, :user_id, :manga_id, :quantity, :price)";
    $stmt_items = $conn->prepare($sql_items);

    foreach ($order_items as $item) {
        $stmt_items->bindValue(':order_id', $order_id, PDO::PARAM_INT);
        $stmt_items->bindValue(':user_id', $user_id, PDO::PARAM_INT);
        $stmt_items->bindValue(':manga_id', $item['manga_id'], PDO::PARAM_INT);
        $stmt_items->bindValue(':quantity', $item['quantity'], PDO::PARAM_INT);
        $stmt_items->bindValue(':price', $item['price'], PDO::PARAM_STR);
        $stmt_items->execute();
    }

    // 3. Обрабатываем бонусы
    $stmt = $conn->prepare("SELECT user_id, bonus_balance FROM bonus_program WHERE user_id = :user_id");
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $bonusData = $stmt->fetch(PDO::FETCH_ASSOC);
    $currentBalance = $bonusData['bonus_balance'] ?? 0;

    if ($bonusData) {
        if ($bonusUsed > $currentBalance) {
            $conn->rollBack();
            sendJsonResponse(false, 'Ошибка: У вас недостаточно бонусов для списания.');
        }
        
        // Списываем бонусы
        $sql_bonus = "UPDATE bonus_program SET bonus_balance = bonus_balance - :bonusUsed WHERE user_id = :user_id";
        $stmt_bonus = $conn->prepare($sql_bonus);
        $stmt_bonus->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt_bonus->bindParam(':bonusUsed', $bonusUsed, PDO::PARAM_INT);
        $stmt_bonus->execute();
        
        // Начисляем бонусы
        $sql_add = "UPDATE bonus_program SET bonus_balance = bonus_balance + :bonus WHERE user_id = :user_id";
        $stmt_add = $conn->prepare($sql_add);
        $stmt_add->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt_add->bindParam(':bonus', $bonusToAdd, PDO::PARAM_INT);
        $stmt_add->execute();
    } else {
        // Создаем запись о бонусах
        $sql = "INSERT INTO bonus_program (user_id, bonus_balance) VALUES (:user_id, :bonus)";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':bonus', $bonusToAdd, PDO::PARAM_INT);
        $stmt->execute();
    }

    // Фиксируем транзакцию
    $conn->commit();
    
    // Очищаем корзину
    $_SESSION['cart'] = json_encode([]);
    
    // Возвращаем JSON-ответ с флагом для перенаправления
    sendJsonResponse(true, "Заказ успешно оформлен! Вам начислено $bonusToAdd бонусов" . ($bonusUsed > 0 ? " и списано $bonusUsed бонусов" : "") . ".", ['redirect' => 'cart.php?order_success=1']);

} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('Ошибка при оформлении заказа: ' . $e->getMessage());
    sendJsonResponse(false, 'Произошла ошибка при оформлении заказа. Пожалуйста, попробуйте еще раз. ' . $e->getMessage());
}

ob_end_flush();
?>