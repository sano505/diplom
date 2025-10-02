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
    <title>Бонусная программа</title>
    <link rel="stylesheet" href="styles.css">
    <script src="script.js" defer></script> <!-- Подключаем JavaScript файл -->
    <style>
        .bonus-program-container {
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

        .bonus-program-container h1 {
            font-size: 2.2em;
            margin-bottom: 20px;
            text-align: center;
            color: #333;
        }

        .bonus-program-container h2 {
            font-size: 1.6em;
            margin-bottom: 15px;
            color: #333;
        }

        .bonus-program-container p {
            margin-bottom: 15px;
        }

        .bonus-program-container ul {
            list-style-type: disc;
            margin-left: 30px;
            margin-bottom: 15px;
        }

        .bonus-program-container ul li {
            margin-bottom: 8px;
        }

        .bonus-program-container .highlight {
            font-weight: bold;
            color: #007bff;
        }

        .bonus-program-container .example {
            font-style: italic;
            color: #777;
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
    <div class="bonus-program-container">
        <h1>Бонусная программа</h1>

        <h2>Что такое бонусная программа Manga world?</h2>
        <p>Бонусная программа Manga world – это отличная возможность экономить на любимых товарах! Участвуйте в программе и получайте бонусы за каждую покупку, а затем используйте их для оплаты следующих заказов.</p>

        <h2>Как это работает?</h2>
        <ul>
            <li><span class="highlight">Регистрация:</span> Зарегистрируйтесь на нашем сайте и автоматически станьте участником бонусной программы.</li>
            <li><span class="highlight">Начисление бонусов:</span> Получайте бонусы за каждую покупку. Количество начисляемых бонусов зависит от суммы заказа.</li>
            <li><span class="highlight">Использование бонусов:</span> Оплачивайте бонусами до 30% стоимости заказа. <span class="example">1 бонус = 1 рубль.</span></li>
            <li><span class="highlight">Специальные акции:</span> Участвуйте в специальных акциях и получайте еще больше бонусов!</li>
        </ul>

        <h2>Преимущества бонусной программы</h2>
        <ul>
            <li><span class="highlight">Экономия:</span> Экономьте на каждой покупке.</li>
            <li><span class="highlight">Удобство:</span> Легко накапливайте и используйте бонусы.</li>
            <li><span class="highlight">Эксклюзивные предложения:</span> Получайте доступ к специальным акциям и скидкам только для участников бонусной программы.</li>
        </ul>

        <h2>Как узнать свой бонусный баланс?</h2>
        <p>Узнать свой бонусный баланс можно в личном кабинете на нашем сайте. Там вы также сможете увидеть историю начисления и списания бонусов.</p>

        <h2>Присоединяйтесь к бонусной программе Manga world и получайте еще больше удовольствия от покупок!</h2>
        <p>С уважением, команда Manga world.</p>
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