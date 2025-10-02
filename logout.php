<?php
session_start();
session_unset(); // Удаляем данные сессии
session_destroy(); // Закрываем сессию

// Перенаправление на главную страницу
header("Location: index.php");
exit();