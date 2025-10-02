<?php
session_start();
require 'db.php';

if (!isset($_SESSION['login'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Необходима авторизация']);
    exit;
}

$userId = $_SESSION['user_id'];
$name = $_POST['name'] ?? '';
$lastName = $_POST['lastName'] ?? '';
$middleName = $_POST['middleName'] ?? '';
$phone = $_POST['phone'] ?? '';
$city = $_POST['city'] ?? '';

try {
    // Обновляем данные в user_info
    $stmt = $conn->prepare("UPDATE user_info SET name = ?, last_name = ?, middle_name = ?, phone = ?, city = ? WHERE user_id = ?");
    $stmt->execute([$name, $lastName, $middleName, $phone, $city, $userId]);

    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Данные успешно обновлены']);
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Ошибка при обновлении данных: ' . $e->getMessage()]);
}