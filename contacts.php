<?php
session_start(); // Инициализация сессии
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
    <title>Контакты</title>
    <link rel="stylesheet" href="styles.css">
    <script src="script.js" defer></script> <!-- Подключаем JavaScript файл -->
    <style>
        .contacts-container {
            max-width: 900px;
            margin: 20px auto;
            padding: 30px;
            background-color: #f9f9f9;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            font-family: Arial, sans-serif;
            color: #333;
        }

        .contact-section {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }

        .contact-section h2 {
            font-size: 1.6em;
            margin-bottom: 15px;
            color: #333;
        }

        .contact-section p, .contact-section a {
            font-size: 1.1em;
            line-height: 1.6;
            color: #555;
            text-decoration: none; /* Убираем подчеркивание у ссылок */
        }

        .contact-section a:hover {
            text-decoration: underline; /* Подчеркиваем ссылки при наведении */
        }

        .contact-section .phone {
            font-weight: bold;
            color: #007bff;
        }

        .contact-section .email {
            color: #007bff;
        }

        .contact-section .bold-title {
            font-weight: bold;
            margin-bottom: 5px;
            display: block; /* Чтобы занимал всю ширину */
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
    <div class="contacts-container">
        <h1>Контакты</h1>

        <section class="contact-section">
            <h2>Покупателям</h2>
            <p>Напишите и расскажите обо всём подробно. Ответим с 9:00 до 21:00 по Москве.</p>
            <a href="#">Отправить обращение</a>
        </section>

        <section class="contact-section">
            <h2>Позвоните</h2>
            <p>И решите всё быстро. Мы круглосуточно на связи!</p>
            <p class="phone">8 (495) 424-84-44</p>
        </section>

        <section class="contact-section">
            <h2>Корпоративным клиентам</h2>
            <p>Отвечаем по будням с 9:00 до 18:00</p>
            <a href="mailto:corp@bookcentre.ru" class="email">corp@bookcentre.ru</a>
            <p>Поможем оформить большой заказ для компании или библиотеки. Предлагаем и доставляем книги, сувениры, канцелярию!</p>
            <a href="mailto:certificate@bookcentre.ru" class="email">certificate@bookcentre.ru</a>
            <p>Подарочный сертификат — прекрасный способ порадовать сотрудников. Давайте обсудим, как это сделать!</p>
        </section>

        <section class="contact-section">
            <h2>Поставщикам</h2>
            <a href="mailto:partners@bookcentre.ru" class="email">partners@bookcentre.ru</a>
            <p>Отдайте книги, канцелярию, сувениры в хорошие руки! Ждём ваших вопросов.</p>
        </section>

        <section class="contact-section">
            <h2>Партнёрам</h2>
            <a href="mailto:arenda@bookcentre.ru" class="email">arenda@bookcentre.ru</a>
            <p>Всегда рады расширить книжный город. Пишите, если сдаёте помещения в аренду!</p>
            <a href="mailto:reklamashops@bookcentre.ru" class="email">reklamashops@bookcentre.ru</a>
            <p>Мы — за удобство и комфорт читателей. Обращайтесь, если знаете, какие товары или услуги сделают наши магазины ещё лучше!</p>
        </section>

        <section class="contact-section">
            <h2>Для прессы</h2>
            <a href="mailto:pr@bookcentre.ru" class="email">pr@bookcentre.ru</a>
            <p>Возможно, мы — герои ваших историй или участники будущих проектов. Поделитесь идеями!</p>
        </section>

        <section class="contact-section">
            <h2>Тем, кто хочет работать у нас</h2>
            <a href="#" class="bold-title">Открытые вакансии</a>
            <a href="#" class="bold-title">Заполнить анкету</a>
            <a href="#" class="bold-title">Что мы предлагаем</a>
            <a href="mailto:personal@bookcentre.ru" class="email">personal@bookcentre.ru</a>
            <p>Отправьте резюме на интересующую должность</p>
            <p class="phone">8 800 700-19-79</p>
            <p>Позвоните, чтобы спросить о вакансиях</p>
        </section>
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