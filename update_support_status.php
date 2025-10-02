<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if ($_SESSION['type'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
    exit;
}

$message_id = $_POST['message_id'] ?? null;
$status = $_POST['status'] ?? '';

try {
    $stmt = $conn->prepare("UPDATE help_messages SET status = :status WHERE id = :id");
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':id', $message_id);
    $stmt->execute();
    
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка сервера']);
}
?>