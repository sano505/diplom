<?php
session_start();
require 'db.php';

if (isset($_POST['mangaId'])) {
    $mangaId = intval($_POST['mangaId']);
    $cart = json_decode($_SESSION['cart'] ?? '[]', true);
    
    if (!in_array($mangaId, $cart)) {
        $cart[] = $mangaId;
    }

    $_SESSION['cart'] = json_encode($cart);
    
    // Возвращаем количество товаров в корзине
    $count = count($cart);
    echo json_encode([
        'success' => true, 
  
        'count' => $count
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Ошибка при добавлении товара.']);
}