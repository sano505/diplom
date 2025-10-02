<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['login'])) {
    echo json_encode(['success' => false, 'message' => 'Необходима авторизация']);
    exit;
}

$user_id = $_SESSION['user_id'] ?? null;
$message = $_POST['message'] ?? '';

if (empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Сообщение не может быть пустым']);
    exit;
}

try {
    $stmt = $conn->prepare("INSERT INTO help_messages (user_id, message) VALUES (:user_id, :message)");
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':message', $message, PDO::PARAM_STR);
    $stmt->execute();
    
    echo json_encode(['success' => true, 'message' => 'Сообщение отправлено']);
} catch (PDOException $e) {
    error_log('Ошибка при отправке сообщения: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Ошибка сервера']);
}
?>