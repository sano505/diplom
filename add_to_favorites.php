<?php
session_start();
require 'db.php';

if (!isset($_SESSION['login'])) {
    echo json_encode(['success' => false, 'message' => 'Пожалуйста, войдите в систему.']);
    exit();
}

$userId = $_SESSION['user_id'];
$mangaId = isset($_POST['mangaId']) ? intval($_POST['mangaId']) : 0;
$action = isset($_POST['action']) ? $_POST['action'] : 'add'; // Get the action

if ($action == 'add') {
    // Проверка, существует ли уже запись в избранном
    $stmt = $conn->prepare("SELECT * FROM favorites WHERE user_id = ? AND manga_id = ?");
    $stmt->execute([$userId, $mangaId]);
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'Эта манга уже в избранном.']);
        exit();
    }

    // Вставка записи в таблицу favorites
    $stmt = $conn->prepare("INSERT INTO favorites (user_id, manga_id) VALUES (?, ?)");
    if ($stmt->execute([$userId, $mangaId])) {
        echo json_encode(['success' => true, 'message' => 'Добавлено в избранное!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка при добавлении в избранное.']);
    }

} elseif ($action == 'remove') {
    // Удаление записи из таблицы favorites
    $stmt = $conn->prepare("DELETE FROM favorites WHERE user_id = ? AND manga_id = ?");
    if ($stmt->execute([$userId, $mangaId])) {
        echo json_encode(['success' => true, 'message' => 'Удалено из избранного!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка при удалении из избранного.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Неверное действие.']);
}
?>