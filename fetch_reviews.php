<?php
require 'db.php';

$mangaId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Получаем отзывы, используя JOIN для получения имени пользователя
$stmt = $conn->prepare("SELECT r.review, r.rating, r.created_at, ui.name AS user_name FROM reviews r LEFT JOIN user_info ui ON r.user_id = ui.user_id WHERE r.manga_id = ? ORDER BY r.created_at DESC");
$stmt->execute([$mangaId]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Получаем средний рейтинг
$stmt = $conn->prepare("SELECT AVG(rating) AS average_rating, COUNT(*) AS review_count FROM reviews WHERE manga_id = ?");
$stmt->execute([$mangaId]);
$ratingData = $stmt->fetch(PDO::FETCH_ASSOC);
$averageRating = round(floatval($ratingData['average_rating'] ?? 0), 1);
$reviewCount = intval($ratingData['review_count'] ?? 0);


header('Content-Type: application/json');
echo json_encode(['reviews' => $reviews, 'average_rating' => $averageRating, 'review_count' => $reviewCount]);
?>