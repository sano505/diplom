<?php
session_start();
require 'db.php'; // Подключение к базе данных

// Определение, авторизован ли пользователь
$isLoggedIn = isset($_SESSION['login']);

$username = $isLoggedIn && isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : '';
$userType = $isLoggedIn && isset($_SESSION['type']) ? $_SESSION['type'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>О нас</title>
    <link rel="stylesheet" href="styles.css">
    <script src="script.js" defer></script> <!-- Подключаем JavaScript файл -->
    <style>
        .about-us-container {
            max-width: 900px;
            margin: 20px auto;
            padding: 30px;
            background-color: #f9f9f9;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            font-family: Arial, sans-serif;
            color: #333;
            line-height: 1.6;
            font-size: 1.1em;
        }

        .about-us-container h1 {
            font-size: 2.2em;
            margin-bottom: 20px;
            text-align: center;
            color: #333;
        }

        .about-us-container p {
            margin-bottom: 15px;
        }

        .about-us-container ul {
            list-style-type: disc;
            margin-left: 30px;
            margin-bottom: 15px;
        }

      

        /* Добавим небольшой отступ сверху для лучшей читаемости */
        .about-us-container ul {
            margin-top: 10px;
        }
      

    </style>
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

<div id="loginModal" class="modal">
    <div class="modal-content">
        <span class="close" id="closeLoginModal">&times;</span>
        <h2>Авторизация</h2>
        <input type="text" id="login" placeholder="Логин" required>
        <input type="password" id="password" placeholder="Пароль" required>
        <label>
            Запомнить пароль <input type="checkbox" id="rememberMe">
        </label>
        <br>
        <button id="submitLogin">Войти</button>
        <p>Нет аккаунта? <span id="registerLink">Зарегистрироваться</span></p>
    </div>
</div>

 <!-- Модальное окно авторизации -->
 <div id="loginModal" class="modal">
        <div class="modal-content">
            <span class="close" id="closeLoginModal">&times;</span>
            <h2>Авторизация</h2>
            <input type="text" class="modal-input" id="login" placeholder="Логин" required>
            <input type="password" class="modal-input" id="password" placeholder="Пароль" required>
            <br>
            <button class="modal-button" id="submitLogin">Войти</button>
            <p>Нет аккаунта? <button id="registerLink" class="link-button">Зарегистрироваться</button></p>
            <p><a href="#" id="forgotPasswordLink">Забыли пароль?</a></p>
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
    <div class="about-us-container">
        <h1>О нас</h1>
        <p>Интернет-магазин аниме-товаров Manga world является фирменным магазином издательства манги и комиксов. Здесь вы сможете купить продукцию нашего издательства из первых рук по самым низким ценам и получить ее в самые кратчайшие сроки. Помимо собственной продукции компании Manga world в нашем интернет-магазине вы сможете приобрести также следующие группы товаров:</p>

        <ul>
            <li>мангу, ранобэ, манхву,  всех ведущих издательств России;</li>
            
        </ul>

        <p>Наш интернет-магазин предлагает самые удобные и быстрые способы доставки и огромное количество вариантов оплаты для ваших будущих заказов.</p>

        <p>Компания Manga world с нетерпением ждет ваших покупок и будет рада помочь вам по любому интересующему вас вопросу. Вы всегда сможете связаться с нами по указанным на сайте контактам или через нашего онлайн-консультанта.</p>

        <p>С уважением, аниме интернет-магазин Manga world.</p>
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
</body>
</html>