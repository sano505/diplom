<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

$priceMin = $data['priceMin'] ?? 0;
$priceMax = $data['priceMax'] ?? 10000;
$publishers = $data['publishers'] ?? [];
$types = $data['types'] ?? [];

// Начинаем строить запрос
$query = "SELECT * FROM manga_info WHERE price BETWEEN :priceMin AND :priceMax";
$params = [
    ':priceMin' => $priceMin,
    ':priceMax' => $priceMax
];


if (!empty($types)) {
    $typePlaceholders = [];
    foreach ($types as $index => $type) {
        $typePlaceholders[] = ":type{$index}";
        $params[":type{$index}"] = $type;
    }
    $typePlaceholdersList = implode(', ', $typePlaceholders);
    $query .= " AND type IN ($typePlaceholdersList)";
}

if (!empty($publishers)) {
    $publisherPlaceholders = [];
    foreach ($publishers as $index => $publisher) {
        $publisherPlaceholders[] = ":publisher{$index}";
        $params[":publisher{$index}"] = $publisher;
    }
    $publisherPlaceholdersList = implode(', ', $publisherPlaceholders);
    $query .= " AND publisher IN ($publisherPlaceholdersList)";
}



// Подготовка и выполнение запроса
$stmt = $conn->prepare($query);

try {
    $stmt->execute($params); // Передаем именованные параметры
} catch (PDOException $e) {
    echo json_encode(['error' => 'Ошибка выполнения запроса', 'details' => $e->getMessage()]);
    exit; // Останавливаем выполнение
}

$mangas = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($mangas);
exit; // Останавливаем выполнение и предотвращаем вывод лишнего
?>