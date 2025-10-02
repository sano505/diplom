<?php
session_start();
require 'db.php'; // Подключение к базе данных

$query = isset($_GET['query']) ? $_GET['query'] : '';

// Подготовка запроса к базе данных
$stmt = $conn->prepare("SELECT * FROM manga_info WHERE name LIKE ?");
$stmt->execute(["%$query%"]);
$mangas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Возвращаем данные в формате JSON
header('Content-Type: application/json');
echo json_encode($mangas);
?>