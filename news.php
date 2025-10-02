<?php
session_start();
require 'db.php';

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}
// Определение, авторизован ли пользователь
$isLoggedIn = isset($_SESSION['login']);

$username = $isLoggedIn && isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : '';
$userType = $isLoggedIn && isset($_SESSION['type']) ? $_SESSION['type'] : '';

try {
    $stmt = $pdo->prepare("SELECT id, name, price, img, delivery_date, type FROM new_manga ORDER BY delivery_date ASC");
    $stmt->execute();
    $newManga = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Ошибка запроса к базе данных: " . $e->getMessage());
}

// Разделяем товары по типам
$mangaList = array_filter($newManga, function($item) { return $item['type'] === 'Манга'; });
$manhwaList = array_filter($newManga, function($item) { return $item['type'] === 'Манхва'; });
$ranobeList = array_filter($newManga, function($item) { return $item['type'] === 'Ранобэ'; });

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Новинки</title>
    <link rel="stylesheet" href="styles.css">
    <script src="new_script.js" defer></script>
    <script src="script.js" defer></script> <!-- Подключаем JavaScript файл -->
    <style>
/* Общие стили для контейнера и карточек товаров */
.new-manga-container {
    display: flex;
    flex-wrap: wrap; /* Разрешаем перенос на новую строку */
    justify-content: center; /* Центрируем карточки по горизонтали */
    gap: 20px; /* Отступ между карточками */
    padding: 20px;
}

/* Стили для отдельной карточки товара */
.new-manga-card {
    width: 250px; /* Фиксированная ширина */
    /*  Увеличиваем высоту по умолчанию */
    height: auto;  /*  Автоматическая высота в зависимости от контента  */
    border: 1px solid #ddd;
    border-radius: 8px;
    overflow: hidden; /* Обрезаем содержимое, выходящее за рамки */
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); /* Легкая тень */
    transition: transform 0.2s ease; /* Плавная анимация при наведении */
    cursor: pointer; /* Изменение курсора при наведении */
    background: white;
}

/* Эффект при наведении на карточку */
.new-manga-card:hover {
    transform: translateY(-5px); /* Сдвигаем вверх при наведении */
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}

/* Стили для изображения товара */
.new-manga-card img {
    width: 100%; /* Изображение занимает всю ширину карточки */
    height: 350px; /* Фиксированная высота */
    object-fit: cover; /* Масштабируем изображение с сохранением пропорций */
    display: block; /* Убираем отступ снизу у блочных элементов */
}

/* Стили для информации о товаре (заголовок, цена и т.д.) */
.new-manga-info {
    padding: 15px;
    text-align: center; /* Центрируем текст */
}

/* Стили для заголовка товара */
.new-manga-info h4 {
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2; /* Максимум 2 строки */
    -webkit-box-orient: vertical;
    word-break: break-word;
    line-height: 1.47; /*  Устанавливаем line-height для имитации двух строк  */
    /*  Рассчитываем высоту, учитывая font-size и line-height  */
    height: calc(1.2em * 2 * 1.4); /*  Пример расчета для 2 строк */
}

/* Стили для цены товара */
.new-manga-info p {
    margin: 5px 0;
    font-size: 1em;
   
}
.price{
    font-size: 1.5em;
}
/*Стили для даты поставки*/
.new-manga-info .new-delivery-date {
    font-style: italic;
   
}




/* Стили для секций с новинками */
.new-new-section {
    margin-bottom: 30px;
}

.new-new-section h2 {
    font-size: 1.8em;
    margin-bottom: 15px;
    text-align: center;
}
.newText{
    font-size:22px;
    text-align:center;
}

.bout-new-new-amanga{
    margin-bottom:50px;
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
    <section class="bout-new-new-amanga">
            <h2>Что такое раздел "Новинки"?</h2>
            <p class="newText">В этом разделе мы представляем анонсы новых поступлений манги, которые еще не поступили в продажу. Вы можете следить за интересующими вас сериями, чтобы не пропустить их появление на сайте. Как только товар появится в наличии, вы сможете его заказать!</p>
            <p class="newText">Мы постоянно работаем над расширением ассортимента, чтобы радовать вас самыми свежими и интересными новинками мира манги.</p>
        </section>
       
            <h2>Новая Манга</h2>
            <div class="new-manga-container">
                <?php if (count($mangaList) > 0): ?>
                    <?php foreach ($mangaList as $manga): ?>
                         <div class="new-manga-card" data-manga-id="<?php echo htmlspecialchars($manga['id']); ?>">
                         <img src="img/<?php echo htmlspecialchars($manga['img']); ?>"  alt="<?php echo htmlspecialchars($ranobe['name']); ?>">
                            <div class="new-manga-info">
                                <h4><?php echo htmlspecialchars($manga['name']); ?></h4>
                                <p class="price">Цена: <?php echo htmlspecialchars($manga['price']); ?> ₽.</p>
                              
                                <p class="new-delivery-date">Дата поставки: <?php echo htmlspecialchars($manga['delivery_date']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>К сожалению, в данный момент новинок манги не ожидается.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="new-new-section">
            <h2>Новая Манхва</h2>
            <div class="new-manga-container">
                <?php if (count($manhwaList) > 0): ?>
                    <?php foreach ($manhwaList as $manhwa): ?>
                         <div class="new-manga-card" data-manga-id="<?php echo htmlspecialchars($manhwa['id']); ?>">
                         <img src="img/<?php echo htmlspecialchars($manhwa['img']); ?>"  alt="<?php echo htmlspecialchars($ranobe['name']); ?>">
                            <div class="new-manga-info">
                                <h4><?php echo htmlspecialchars($manhwa['name']); ?></h4>
                                <p class="price">Цена: <?php echo htmlspecialchars($manhwa['price']); ?> ₽.</p>
                                <p class="new-delivery-date">Дата поставки: <?php echo htmlspecialchars($manhwa['delivery_date']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>К сожалению, в данный момент новинок манхвы не ожидается.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="new-new-section">
            <h2>Новое Ранобэ</h2>
            <div class="new-manga-container">
                <?php if (count($ranobeList) > 0): ?>
                    <?php foreach ($ranobeList as $ranobe): ?>
                        <div class="new-manga-card" data-manga-id="<?php echo htmlspecialchars($ranobe['id']); ?>">
                        <img src="img/<?php echo htmlspecialchars($ranobe['img']); ?>"  alt="<?php echo htmlspecialchars($ranobe['name']); ?>">
                            <div class="new-manga-info">
                                <h4><?php echo htmlspecialchars($ranobe['name']); ?></h4>
                                <p class="price">Цена: <?php echo htmlspecialchars($ranobe['price']); ?> ₽.</p>
                                <p class="new-delivery-date">Дата поставки: <?php echo htmlspecialchars($ranobe['delivery_date']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>К сожалению, в данный момент новинок ранобэ не ожидается.</p>
                <?php endif; ?>
            </div>
        </section>
        </section>

        
    </main>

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

    <!-- Модальное окно регистрации -->
    <div id="registerModal" class="modal">
        <div class="modal-content">
            <span class="close" id="closeRegisterModal">&times;</span>
            <h2>Регистрация</h2>
            <input type="text" id="name" placeholder="Имя" required>
            <input type="text" id="regLogin" placeholder="Логин" required>
            <input type="password" id="regPassword" placeholder="Пароль" required>
            <input type="password" id="confirmPassword" placeholder="Подтвердите пароль" required>
            <button id="submitRegister">Зарегистрироваться</button>
        </div>
    </div>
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