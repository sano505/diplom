<?php
session_start();
require 'db.php'; // Подключение к базе данных

$userType = isset($_SESSION['type']) ? $_SESSION['type'] : 'guest';
$isLoggedIn = isset($_SESSION['login']); // или isset($_SESSION['user_id'])
$query = isset($_GET['query']) ? $_GET['query'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Результаты поиска</title>
    <link rel="stylesheet" href="styles.css"> 
    <script src="script.js" defer></script> 
    <style>
        .wrapper {
            display: flex;
            flex-direction: column;
            min-height: 100vh; /* Занимает как минимум всю высоту окна браузера */
        }

        main {
            flex: 1; /* Занимает все доступное пространство между header и footer */
            padding: 20px; /* Отступы для контента */
        }
    </style>
</head>
<body>
    <div class="wrapper"> <!-- Обертка с классом wrapper -->
    </head>
<body>
<header>
    <div class="bghead">
        <li class="logo"><a href="index.php">Manga world</a></li>
        <nav>
            <ul class="nav">
                <li><a href="cart.php">Корзина
                <span id="cartCounter" class="cart-counter"><?php 
            echo isset($_SESSION['cart']) ? count(json_decode($_SESSION['cart'], true)) : 0;
        ?></span>
                </a></li>
                <li><a href="news.php">Новинки</a></li>
                <li><a href="contacts.php">Контакты</a></li>
                <li><a href="about_us.php">О нас</a></li>
                <li><a href="bonus_programm.php">Бонусная программа</a></li>
                <?php if ($userType === 'admin'): ?>
            <li><button id="adminButton" onclick="window.location.href='admin.php'">Админ</button></li>
        <?php endif; ?>
        <?php if ($userType === 'manager'): ?>
            <li><button id="managementButton" onclick="window.location.href='manager_support.php'">Менеджмент</button></li>
        <?php endif; ?>
        <?php if ($userType === 'employee'): ?>
            <li><button id="warehouseInventoryButton" onclick="window.location.href='warehouse_inventory.php'">Склад</button></li>
        <?php endif; ?>
            </ul>
        </nav>
        <input type="text" id="searchInput" placeholder="Поиск товара..." />
        <?php if ($isLoggedIn): ?>
            <button id="profileButton" onclick="window.location.href='profile.php'">Личный кабинет</button>
            <button id="loginButton" style="display: none;">Войти</button>
        <?php else: ?>
            <button id="loginButton">Войти</button>
        <?php endif; ?>
    </div>
</header>

    <!-- Модальное окно авторизации -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <span class="close" id="closeLoginModal">&times;</span>
            <h2>Авторизация</h2>
            <input type="text" class="modal-input" id="login" placeholder="Логин" required>
            <input type="password" class="modal-input" id="password" placeholder="Пароль" required>
            <p><a href="#" id="forgotPasswordLink">Забыли пароль?</a></p>
            
            <button class="modal-button" id="submitLogin">Войти</button>
            <p>Нет аккаунта? <button id="registerLink" class="link-button">Зарегистрироваться</button></p>
            
        </div>
    </div>

    <!-- Модальное окно регистрации -->
    <div id="registerModal" class="modal">
        <div class="modal-content">
            <span class="close" id="closeRegisterModal">&times;</span>
            <h2>Регистрация</h2>
            <input type="text" class="modal-input" id="name" placeholder="Имя" required>
            <input type="text" class="modal-input" id="regLogin" placeholder="Логин" required>
            <input type="password" class="modal-input" id="regPassword" placeholder="Пароль" required>
            <input type="password" class="modal-input" id="confirmPassword" placeholder="Подтвердите пароль" required>
            <button class="modal-button" id="submitRegister">Зарегистрироваться</button>
        </div>
    </div>

    <!-- Модальное окно восстановления пароля -->
    <div id="forgotPasswordModal" class="modal">
        <div class="modal-content">
            <span class="close" id="closeForgotPasswordModal">&times;</span>
            <h2>Восстановление пароля</h2>
            <input type="email" class="modal-input" id="forgotPasswordEmail" placeholder="Введите ваш email" required>
            <button class="modal-button" id="submitForgotPassword">Отправить ссылку для восстановления</button>
            <p id="forgotPasswordMessage"></p>
        </div>
    </div>

        <main>
            <h2>Результаты поиска для: "<?php echo htmlspecialchars($query); ?>"</h2>
            <div id="SmangaContainer" class="manga-container">
                <?php
                if ($query) {
                    $stmt = $conn->prepare("SELECT * FROM manga_info WHERE name LIKE ?");
                    $stmt->execute(["%$query%"]);
                    $mangas = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    if ($mangas) {
                        foreach ($mangas as $manga) {
                            echo '<div class="manga-card" data-id="' . htmlspecialchars($manga['id']) . '">';
                            echo '<a href="product.php?id=' . htmlspecialchars($manga['id']) . '">';
                            echo '<img src="img/' . htmlspecialchars($manga['img']) . '" alt="' . htmlspecialchars($manga['name']) . '" class="manga-image">';
                            echo '</a>'; // Здесь обернули изображение в ссылку
                            echo '<h4>' . htmlspecialchars($manga['name']) . '</h4>';
                            echo '<div style="display: flex; justify-content: space-between; align-items: center;">';
                            echo '<p>Цена: ₽' . htmlspecialchars($manga['price']) . '</p>';
                            echo '<button class="buy-button" data-id="' . htmlspecialchars($manga['id']) . '">Купить</button>';
                            echo '</div>';
                            echo '</div>';
                        }
                    } else {
                        echo '<p>Товары не найдены.</p>';
                    }
                }
                ?>
            </div>
        </main>

        <footer class="footer">
        <div class="footer-container">
            <div class="footer-column">
                <h4>Навигация</h4>
                <ul>
                    <li><a href="index.php">Главная</a></li>
                    <li><a href="news.php">Новинки</a></li>
                    <li><a href="about.php">О нас</a></li>
                    <li><a href="contact.php">Контакты</a></li>
                    <li><a href="bonus_programm.php">Бонусная программа</a></li>
                </ul>
               
            </div>
            <div class="footer-column2">
                <h4 class="footerContackts">О магазине</h4>
                <p>Мы предоставляем широкий ассортимент манги и комиксов для всех любителей. Узнайте больше о наших предложениях и акциях.</p>
            </div>
            <div class="footer-column1">
                <h4 > Контакты</h4>
                <p>Email: support@mangashop.com</p>
                <p>Телефон: 8 (495) 424-84-44</p>
                <p>Адрес: пр. Космонавтов, 2/2, Ростов-на-Дону, Россия</p>
            </div>
        </div>
        <p class="footer-rights">© 2025 Manga Shop. Все права защищены.</p>
    </footer>
    </div> <!-- Закрываем обертку wrapper -->
</body>
</html>