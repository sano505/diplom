<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require 'db.php';

// Параметры пагинации
$itemsPerPage = 50;
$currentPage = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($currentPage - 1) * $itemsPerPage;

// Фильтры
$priceMin = isset($_GET['priceMin']) ? floatval($_GET['priceMin']) : null;
$priceMax = isset($_GET['priceMax']) ? floatval($_GET['priceMax']) : null;
$type = isset($_GET['type']) ? $_GET['type'] : null;
$publisher = isset($_GET['publisher']) ? $_GET['publisher'] : null;

try {
    // 1. Подготовка базового SQL-запроса
    $sql = "SELECT id, name, img, genre, price FROM manga_info WHERE 1=1"; // 1=1 для упрощения добавления условий
    $params = [];
    //Массив для хранения типов, издателей (чтобы использовать IN)
    $typesArray = [];
    $publishersArray = [];

    // 2. Добавление условий фильтрации
    if ($priceMin !== null) {
        $sql .= " AND price >= :priceMin";
        $params[':priceMin'] = $priceMin;
    }

    if ($priceMax !== null) {
        $sql .= " AND price <= :priceMax";
        $params[':priceMax'] = $priceMax;
    }

    if ($type !== null) {
        $typesArray = explode(',', $type);
       $sql .= " AND type IN ('" . implode("','", $typesArray) . "')";
    }

    if ($publisher !== null) {
         $publishersArray = explode(',', $publisher);
        $sql .= " AND publisher IN ('" . implode("','", $publishersArray) . "')";
    }
    // 3. Получение общего количества записей с учетом фильтров
    $countSql = "SELECT COUNT(*) FROM manga_info WHERE 1=1";

    if ($priceMin !== null) {
        $countSql .= " AND price >= :priceMin";
    }

    if ($priceMax !== null) {
        $countSql .= " AND price <= :priceMax";
    }

    if ($type !== null) {
        $countSql .= " AND type IN ('" . implode("','", $typesArray) . "')";
    }

    if ($publisher !== null) {
        $countSql .= " AND publisher IN ('" . implode("','", $publishersArray) . "')";
    }

    $countStmt = $conn->prepare($countSql);

    if ($priceMin !== null) {
          $countStmt->bindParam(':priceMin', $priceMin, PDO::PARAM_STR);
    }

    if ($priceMax !== null) {
          $countStmt->bindParam(':priceMax', $priceMax, PDO::PARAM_STR);
    }

    $countStmt->execute();

    $totalItems = $countStmt->fetchColumn();
    $totalPages = ceil($totalItems / $itemsPerPage);

    // 4. Добавление LIMIT и OFFSET для пагинации
    $sql .= " LIMIT :limit OFFSET :offset";

    // 5. Подготовка и выполнение основного запроса
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    if ($priceMin !== null) {
        $stmt->bindParam(':priceMin', $priceMin, PDO::PARAM_STR);
    }

    if ($priceMax !== null) {
        $stmt->bindParam(':priceMax', $priceMax, PDO::PARAM_STR);
    }
    $stmt->execute();

    $mangaList = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 6. Формирование ответа JSON
    $response = [
        'success' => true,
        'mangaList' => $mangaList,
        'currentPage' => $currentPage,
        'totalPages' => $totalPages,
    ];

    echo json_encode($response);

} catch (PDOException $e) {
    // Обработка ошибок
    echo json_encode(["success" => false, "message" => "Ошибка: " . $e->getMessage()]);
}

// Закрытие соединения
$conn = null;
?>