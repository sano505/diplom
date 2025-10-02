<?php
session_start();
require 'db.php'; // Подключаем файл с настройками БД

if (isset($_POST['mangaId'])) {
    $mangaId = intval($_POST['mangaId']); // Получаем ID товара

    // Получаем текущее состояние корзины из сессии
    $cart = json_decode($_SESSION['cart'] ?? '[]', true);
    
    // Удаляем товар из корзины, если он там есть
    if (($key = array_search($mangaId, $cart)) !== false) {
        unset($cart[$key]);
    }

    // Сохраняем обновлённую корзину в сессии
    $_SESSION['cart'] = json_encode(array_values($cart)); // Сбрасываем индексы

    // Возвращаем успешный ответ
    echo json_encode(['success' => true, 'message' => 'Товар удалён из корзины!']);
} else {
    // Если ID товара не передан, возвращаем ошибку
    echo json_encode(['success' => false, 'message' => 'Ошибка при удалении товара.']);
}