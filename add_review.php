<?php
session_start();
require 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $mangaId = isset($_POST['mangaId']) ? intval($_POST['mangaId']) : 0;
    $reviewText = $_POST['review'];
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;

    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Пожалуйста, авторизуйтесь для добавления отзыва.']);
        exit;
    }

    $userId = $_SESSION['user_id'];

    // Проверка существования манги
    $stmt = $conn->prepare("SELECT id FROM manga_info WHERE id = ?");
    $stmt->execute([$mangaId]);
    $manga = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$manga) {
        echo json_encode(['success' => false, 'message' => 'Манга не найдена.']);
        exit;
    }

    // Вставка отзыва
    $stmt = $conn->prepare("INSERT INTO reviews (manga_id, user_id, review, rating, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([$mangaId, $userId, $reviewText, $rating]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Отзыв успешно добавлен.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Не удалось добавить отзыв. Попробуйте еще раз.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Неверный метод запроса.']);
}

// Обновления fetch_reviews.php