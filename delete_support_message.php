<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if ($_SESSION['type'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
    exit;
}

$message_id = $_POST['message_id'] ?? null;

try {
    $stmt = $conn->prepare("DELETE FROM help_messages WHERE id = :id");
    $stmt->bindParam(':id', $message_id);
    $stmt->execute();
    
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка сервера']);
}
?>