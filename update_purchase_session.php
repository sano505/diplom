<?php
session_start();
require 'db.php';

// Проверка прав менеджера
if (!isset($_SESSION['type']) || $_SESSION['type'] !== 'manager') {
    header('HTTP/1.1 403 Forbidden');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'] ?? null;
    $quantity = $_POST['quantity'] ?? 1;
    
    if ($product_id) {
        if (!isset($_SESSION['purchase_items'])) {
            $_SESSION['purchase_items'] = [];
        }
        
        // Получаем информацию о товаре
        $stmt = $conn->prepare("SELECT id, name, price FROM manga_info WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product) {
            $_SESSION['purchase_items'][$product_id] = [
                'product_id' => $product_id,
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => max(1, (int)$quantity)
            ];
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
}
?>