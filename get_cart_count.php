<?php
session_start();
require 'db.php';

$cart = json_decode($_SESSION['cart'] ?? '[]', true);
$count = count($cart);

echo json_encode([
    'success' => true,
    'count' => $count
]);