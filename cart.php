<?php
session_start();
$orderSuccess = isset($_GET['order_success']) && $_GET['order_success'] == '1';
require 'db.php';
// Добавляем обработчик успешного оформления заказа
$orderSuccess = false;
if (isset($_SESSION['order_success'])) {
    $orderSuccess = true;
    unset($_SESSION['order_success']); // Удаляем флаг, чтобы сообщение показывалось только один раз
}
// Определение, авторизован ли пользователь
$isLoggedIn = isset($_SESSION['login']);

$username = $isLoggedIn && isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : '';
$userType = $isLoggedIn && isset($_SESSION['type']) ? $_SESSION['type'] : '';
$user_id = $_SESSION['user_id'] ?? null;

// Получаем данные пользователя из таблицы user_info и бонусы
$userInfo = [];
$bonusBalance = 0;
if ($isLoggedIn && $user_id) {
    try {
        // Получаем информацию о пользователе
        $stmt = $conn->prepare("SELECT name, last_name, middle_name, phone, city FROM user_info WHERE user_id = :user_id");
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $userInfo = $stmt->fetch(PDO::FETCH_ASSOC);

        // Получаем бонусы пользователя
        $stmt = $conn->prepare("SELECT bonus_balance FROM bonus_program WHERE user_id = :user_id");
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $bonusData = $stmt->fetch(PDO::FETCH_ASSOC);
        $bonusBalance = $bonusData['bonus_balance'] ?? 0;
    } catch(PDOException $e) {
        error_log("Ошибка при получении данных пользователя: " . $e->getMessage());
    }
}

// Получаем данные из сессии
$cart = json_decode($_SESSION['cart'] ?? '[]', true);
$mangaItems = []; // Массив для хранения товаров

if (!empty($cart)) {
    // Подготовка запроса для получения товаров по их ID
    $ids = implode(',', array_map('intval', $cart));

    try {
        $stmt = $conn->prepare("SELECT id, name, genre, price, img FROM manga_info WHERE id IN ($ids)");
        $stmt->execute();
        $mangaItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        die("Ошибка запроса: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Корзина</title>
    <link rel="stylesheet" href="styles.css"> <!-- Подключение стилей -->
    <script src="cart.js" defer></script>
    <script src="script.js" defer></script> <!-- Подключаем основной JavaScript файл -->
    <style>
.order-success-message {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background-color: #4CAF50;
            color: white;
            padding: 20px 40px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            z-index: 1001;
            display: none;
            animation: fadeInOut 3s ease-in-out;
        }

        @keyframes fadeInOut {
            0% { opacity: 0; }
            20% { opacity: 1; }
            80% { opacity: 1; }
            100% { opacity: 0; }
        }
        .cart-item-img{
            margin-right:340px;
            border-radius:4px;
            width: 170px;
            height: 230px;
        }
        .cart-item-name{
            font-size:22px;

        }

        .total-price{
            font-size:30px;
        }
        .cart-item-quantity{
            margin-right:80px;
        }
        .cart-item-price{
             margin-right:80px;
              font-size:22px;
        }
        .quantity{
            font-size:22px;
        }
   .contact-info-container {
    display: flex;
    flex-wrap: nowrap; /*  Важно:  Запрещаем перенос на новую строку  */
    gap: 15px;
    margin: 20px auto;
    max-width: 1200px; /*  Ограничиваем ширину  */
    justify-content: center; /*  Центрируем  */
    overflow-x: auto;  /* Добавляем горизонтальную прокрутку, если поля не помещаются */
}

/* Стили для полей ввода контактной информации */
.contact-info-container input[type="text"],
.contact-info-container input[type="email"] {
    width: calc(55% - 5px); /* Ширина полей  */
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 8px;
    font-size: 1em;
    box-sizing: border-box;
    transition: border-color 0.2s ease;
    background-color: #fff;
}
/* Стили для полей ввода при фокусе */
.contact-info-container input[type="text"]:focus,
.contact-info-container input[type="email"]:focus {
    border-color: #007bff;
    outline: none;
    box-shadow: 0 0 5px rgba(0, 123, 255, 0.3);
}

@media (max-width: 768px) {
    .contact-info-container input[type="text"],
    .contact-info-container input[type="email"] {
        width: 100%; /* На всю ширину на мобильных */
    }
}

       .delivery-options-container {
    display: flex; /* Используем flexbox */
    justify-content: center; /* Центрируем по горизонтали */
    align-items: center; /* Центрируем по вертикали (если нужно) */
    margin-bottom: 50px;
   
}

/* Стили для каждой метки (label) с чекбоксом */
.delivery-options-container label {
    display: flex; /* Используем flexbox для выравнивания внутри label */
    align-items: center; /* Выравнивание по вертикали */
    justify-content: flex-start; /* Выравнивание содержимого label по левому краю */
    width: 400px; /* Фиксированная ширина */
    height: 100px; /* Фиксированная высота */
    border: 2px solid #ccc; /* Граница */
    border-radius: 8px; /* Закругление углов */
    padding: 15px; /* Отступы внутри (увеличено для читаемости) */
    box-shadow: 0 0 0 1.7px #ccc; 
   
    cursor: pointer; /* Курсор при наведении */
    transition: background-color 0.2s ease, border-color 0.2s ease; /* Плавные переходы */
    box-sizing: border-box; /* Важно: Учитываем padding и border при расчете ширины/высоты */
    
}

.delivery-options-container label:hover {
    background-color: #f0f0f0; /* Легкий эффект при наведении */
}

/* Стили для чекбокса (скрываем стандартный) */
.delivery-options-container input[type="radio"] {
    appearance: none; /* Скрываем стандартный вид */
    width: 24px;  /*  Размер,  можно увеличить */
    height: 24px; /*  Размер,  можно увеличить */
    border-radius: 50%; /* Делаем круглым */
    border: 2px solid #ccc; /* Граница */
    margin-right: 15px; /* Отступ между чекбоксом и текстом */
    cursor: pointer;
    transition: border-color 0.2s ease, background-color 0.2s ease;
}

/* Стили для выбранного чекбокса */
.delivery-options-container input[type="radio"]:checked {
    border-color: #007bff; /* Цвет границы при выборе */
    background-color: #007bff; /* Фон при выборе */
    
    
}

/* Стили для галочки (псевдоэлемент) */
.delivery-options-container input[type="radio"]:checked::before {
    content: "";
    display: block;
    width: 10px;
    height: 10px;
    background-color: white;
    border-radius: 50%;
    position: relative;
    left: 50%;
    top: 50%;
    transform: translate(-50%, -50%);
}

/* Стили для названия (текста) опции */
.delivery-options-container label span {
    font-size: 1.4em;  /*  Размер шрифта  */
}

       .delivery-options {
    display: flex; /* Используем flexbox */
    justify-content: center; /* Центрируем по горизонтали */
    align-items: center; /* Центрируем по вертикали (если нужно) */
    margin-bottom: 20px;
}

/* Стили для каждой метки (label) с чекбоксом */
.delivery-options label {
    display: flex; /* Используем flexbox для выравнивания внутри label */
    align-items: center; /* Выравнивание по вертикали */
    justify-content: flex-start; /* Выравнивание содержимого label по левому краю */
    width: 400px; /* Фиксированная ширина */
    height: 100px; /* Фиксированная высота */
    border: 2px solid #ccc; /* Граница */
    border-radius: 8px; /* Закругление углов */
    padding: 15px; /* Отступы внутри (увеличено для читаемости) */
    box-shadow: 0 0 0 1.7px #ccc; 
    cursor: pointer; /* Курсор при наведении */
    transition: background-color 0.2s ease, border-color 0.2s ease; /* Плавные переходы */
    box-sizing: border-box; /* Важно: Учитываем padding и border при расчете ширины/высоты */
    
}

.delivery-options label:hover {
    background-color: #f0f0f0; /* Легкий эффект при наведении */
}

/* Стили для чекбокса (скрываем стандартный) */
.delivery-options input[type="radio"] {
    appearance: none; /* Скрываем стандартный вид */
    width: 24px;  /*  Размер,  можно увеличить */
    height: 24px; /*  Размер,  можно увеличить */
    border-radius: 50%; /* Делаем круглым */
    border: 2px solid #ccc; /* Граница */
    margin-right: 15px; /* Отступ между чекбоксом и текстом */
    cursor: pointer;
    transition: border-color 0.2s ease, background-color 0.2s ease;
}

/* Стили для выбранного чекбокса */
.delivery-options input[type="radio"]:checked {
    border-color: #007bff; /* Цвет границы при выборе */
    background-color: #007bff; /* Фон при выборе */
    
    
}

/* Стили для галочки (псевдоэлемент) */
.delivery-options input[type="radio"]:checked::before {
    content: "";
    display: block;
    width: 10px;
    height: 10px;
    background-color: white;
    border-radius: 50%;
    position: relative;
    left: 50%;
    top: 50%;
    transform: translate(-50%, -50%);
}

/* Стили для названия (текста) опции */
.delivery-options label span {
    font-size: 1.4em;  /*  Размер шрифта  */
}

/* Стили для блока адреса */
#delivery-address {
    margin-top: 20px;
    padding: 20px; /* Увеличенный отступ внутри блока */
    border-radius: 8px; /* Закругленные углы */
    background-color: #f9f9f9; /* Светлый фон для блока */
    border: 1px solid #ddd; /* Легкая рамка */
    display: flex;
    flex-direction: column;
    flex-wrap: wrap;
}

/* Стили для заголовка "Место вручения" */
#delivery-address h3 {
    font-size: 1.5em; /* Увеличенный размер заголовка */
    margin-bottom: 15px; /* Отступ снизу для заголовка */
    color: #333; /* Цвет заголовка */
}

/* Стили для контейнера полей ввода (address-fields) */
.address-fields {
    width: 100%;
    display: flex;
    flex-wrap: wrap; /* Разрешаем перенос на новую строку для полей */
    gap: 15px; /* Пространство между полями */
}

/* Стили для полей ввода */
.address-fields input[type="text"] {
    width: calc(50% - 15px); /* Поля занимают 50% ширины блока минус половина gap */
    padding: 12px; /* Внутренние отступы */
    border: 1px solid #ccc;
    border-radius: 8px;
    font-size: 1em;
    box-sizing: border-box; /* Важно для правильного расчета ширины */
    transition: border-color 0.2s ease; /* Плавный переход цвета рамки */
    background-color: #fff; /* Белый фон полей */
}

/* Стили для полей ввода при фокусе */
.address-fields input[type="text"]:focus {
    border-color: #007bff; /* Цвет рамки при фокусе */
    outline: none; /* Убираем стандартный контур при фокусе */
    box-shadow: 0 0 5px rgba(0, 123, 255, 0.3); /* Легкая тень при фокусе */
}

/*  Корректировка для узких экранов (мобильные устройства)  */
@media (max-width: 768px) {  /*  Например,  для экранов шириной до 768px */
    .address-fields input[type="text"] {
        width: 100%; /*  На всю ширину  */
    }
}

/* Стили для модального окна */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.7);
}

.modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.close {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.close:hover {
    color: black;
}
.select-pickup-point {
    padding: 8px 12px;
    background-color: #007bff;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    margin-top: 10px;
}

.select-pickup-point:hover {
    background-color: #0056b3;
}
<style>
    .order-summary {
        margin: 20px 0;
        padding: 15px;
        background-color: #f5f5f5;
        border-radius: 8px;
    }
    .bonus-info {
        margin-top: 10px;
        font-size: 16px;
    }
</style>
    </style>
</head>
<body>
    <div class="wrapper">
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

        <main>
        <div id="orderSuccessMessage" class="order-success-message" 
                 style="<?php echo $orderSuccess ? 'display: block;' : 'display: none;' ?>">
                Заказ успешно оформлен!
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

    <div id="mapModal" class="modal">
    <div class="modal-content" style="width: 80%; max-width: 800px;">
        <span class="close" id="closeMapModal">&times;</span>
        <h2>Выберите пункт выдачи</h2>
        <div id="pickupMap" style="width: 100%; height: 500px;"></div>
    </div>
</div>

            <h1>Корзина</h1>
            <?php if (empty($mangaItems)): ?>
                <p>Корзина пуста.</p>
            <?php else: ?>
                <div class="cart-items">
                    <?php foreach ($mangaItems as $item): ?>
                        <div class="cart-item" id="cart-item-<?php echo $item['id']; ?>" data-id="<?php echo $item['id']; ?>">
    <span class="item-number">1.</span>
    <a href="product.php?id=<?php echo $item['id']; ?>">
    <img src="img/<?php echo htmlspecialchars($item['img']); ?>" class="cart-item-img">
    </a>
    <span class="cart-item-name"><?php echo htmlspecialchars($item['name']); ?></span>
    <div class="cart-item-quantity">
        <button class="quantity-button" data-action="decrease" data-id="<?php echo $item['id']; ?>">-</button>
        <span class="quantity" id="quantity-<?php echo $item['id']; ?>">1</span>
        <button class="quantity-button" data-action="increase" data-id="<?php echo $item['id']; ?>">+</button>
    </div>
    <span class="cart-item-price" data-price="<?php echo htmlspecialchars($item['price']); ?>">₽<?php echo htmlspecialchars($item['price']); ?></span>
    <button class="remove-button" data-id="<?php echo $item['id']; ?>">Удалить</button>
</div>
                    <?php endforeach; ?>
                </div>
                <div class="total-price">
                    <strong>Итого:  ₽<span id="total-price">0</span></strong>
                </div>
                <select id="city" required>
    <option value="">Выберите город</option>
    <option value="Ростов" <?php echo (isset($userInfo['city']) && $userInfo['city'] === 'Ростов') ? 'selected' : ''; ?>>Ростов</option>
    <option value="Москва" <?php echo (isset($userInfo['city']) && $userInfo['city'] === 'Москва') ? 'selected' : ''; ?>>Москва</option>
    <option value="Санкт-Петербург" <?php echo (isset($userInfo['city']) && $userInfo['city'] === 'Санкт-Петербург') ? 'selected' : ''; ?>>Санкт-Петербург</option>
</select>
                <!-- Новая секция для контактной информации -->
                <h2>Контактная информация</h2>
                <div class="contact-info-container">  <!-- Родительский контейнер для flexbox -->
                    <?php if (!isset($_SESSION['login'])): ?>
                        <p>Пожалуйста, авторизуйтесь для оформления заказа.</p>
                    <?php else: ?>
                        <input type="text" id="first_name" placeholder="Имя" value="<?php echo htmlspecialchars($userInfo['name'] ?? ''); ?>" required>
                        <input type="text" id="last_name" placeholder="Фамилия" value="<?php echo htmlspecialchars($userInfo['last_name'] ?? ''); ?>" required>
                        <input type="text" id="middle_name" placeholder="Отчество" value="<?php echo htmlspecialchars($userInfo['middle_name'] ?? ''); ?>">
                        <input type="text" id="phone" placeholder="Телефон" value="<?php echo htmlspecialchars($userInfo['phone'] ?? ''); ?>" required>
                        <input type="email" id="email" placeholder="Email" value="<?php echo htmlspecialchars($_SESSION['login']); ?>" required>
                    <?php endif; ?>
                </div>

                <!-- Секция для способа доставки -->

                <h2>Способ доставки</h2>
                <div class="delivery-options-container">
                <div class="bg">
                 <label>
                    <input type="radio" name="delivery" value="pickup" id="pickup" >
                    <span>Самовывоз</span>
                </label>
                    </div>
                    <div class="size">
                    </div>
                <div class="bg">
                <label>
                    <input type="radio" name="delivery" value="courier" id="courier">
                    <span>Курьерская служба</span>
                </label>
                    </div>
                </div>
                <div id="pickup-options" class="delivery-options" style="display: none;">
                <div class="bg">
                    <label>
                        <input type="radio" name="pickupLocation" value="sdek" id="pickup-sdek">
                        <span>Пункт выдачи заказа СДЭК</span>
                    </label>
                    </div>
                    <div id="selected-pickup-point" style="display: none; margin: 20px 0; padding: 15px; background-color: #f5f5f5; border-radius: 8px;">
    <h3>Выбранный пункт выдачи:</h3>
    <p id="pickup-point-info"></p>
</div>
                    <div class="size">
                    </div>
                    <div class="bg">
                    <label>
                        <input type="radio" name="pickupLocation" value="post" id="pickup-post">
                        <span> Отделение Почты России</span>
                    </label>
                    </div>
                </div>

                <div id="courier-options" class="delivery-options" style="display: none;">
                <div class="bg">
                    <label>
                        <input type="radio" name="courierService" value="sdek" id="courier-sdek">
                        <span>Курьерская служба СДЭК</span>
                    </label>
                    </div>
                    <div class="size">
                    </div>
                    <div class="bg">
                    <label>
                        <input type="radio" name="courierService" value="post" id="courier-post">
                        <span>Курьерская служба Почты России</span>
                    </label>
                    </div>
                </div>

                            <div id="delivery-address" style="display: none;">
                <h3>Место вручения</h3>
                <div class="address-fields">
                    <input type="text" id="street" placeholder="Улица" required>
                    <input type="text" id="house" placeholder="Дом/Корпус" required>
                    <input type="text" id="apartment" placeholder="Квартира" required>
                    <input type="text" id="postal-code" placeholder="Почтовый индекс" required>
                </div>
            </div>

                <h2>Способ оплаты</h2>
            <div id="pay-options" class="delivery-options">
            <div class="bg">
                <label>
                    <input type="radio" name="payment" value="online" id="paymentOnline">
                    <span>Оплата онлайн (Visa/Mastercard)</span>
                </label>
                    </div>
                    <div class="size">
                    </div>
                    <div class="bg">
                <label>
                    <input type="radio" name="payment" value="cashOnDelivery" id="paymentCash">
                    <span>При вручении (Наличными)</span>
                </label>
                    </div>
            </div>
            <div class="order-summary">
    <div class="total-price">
        <strong>Итого к оплате: ₽<span id="final-price">0</span></strong>
    </div>
    <?php if ($isLoggedIn): ?>
        <div class="bonus-info">
        <p>Ваши бонусы: <span id="bonus-balance"><?php echo (int)$bonusBalance; ?></span></p>
            <p>Использовать бонусы: вы можете использовать бонусы на сумму не больше 30% от заказа  <input type="number" id="bonus-input" min="0" value="0"></p>
            <p>После оформления заказа вам будет начислено: <span id="bonus-earned">0</span> бонусов (10% от суммы заказа)</p>
        </div>
    <?php endif; ?>
</div>
<button id="checkout-button">Оформить заказ</button>
        
            <?php endif; ?>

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
    </div>
    <script>
document.addEventListener('DOMContentLoaded', function() {
    // Проверяем параметр URL и показываем сообщение
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('order_success')) {
        const successMessage = document.getElementById('orderSuccessMessage');
        if (successMessage) {
            successMessage.style.display = 'block';
            
            // Скрываем сообщение через 5 секунд
            setTimeout(() => {
                successMessage.style.display = 'none';
                
                // Удаляем параметр из URL без перезагрузки страницы
                const newUrl = window.location.pathname;
                window.history.replaceState({}, document.title, newUrl);
            }, 5000);
        }
    }
});
</script>
    <script>
        // Этот код должен быть в cart.js, но для полноты примера я включаю его здесь
        document.addEventListener('DOMContentLoaded', function() {
            const courierOptions = document.getElementById('courier-options');
            const deliveryAddress = document.getElementById('delivery-address');
            const courierRadio = document.getElementById('courier');

            courierRadio.addEventListener('change', function() {
                if (courierRadio.checked) {
                    courierOptions.style.display = 'block';
                    deliveryAddress.style.display = 'block';
                } else {
                    courierOptions.style.display = 'none';
                    deliveryAddress.style.display = 'none';
                }
            });

            // Скрыть пункты выдачи заказа при выборе курьерской доставки
            document.getElementById('pickup').addEventListener('change', function() {
                if (this.checked) {
                    courierOptions.style.display = 'none';
                    deliveryAddress.style.display = 'none';
                }
            });
        });
        
    </script>

</body>
</html>