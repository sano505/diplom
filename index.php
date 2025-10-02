<?php
session_start();
require 'db.php'; // Подключение к базе данных

// Определение, авторизован ли пользователь
$isLoggedIn = isset($_SESSION['login']);

$username = $isLoggedIn && isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : '';
$userType = $isLoggedIn && isset($_SESSION['type']) ? $_SESSION['type'] : '';

// Параметры пагинации
$itemsPerPage = 50; // Количество товаров на странице
$currentPage = isset($_GET['page']) ? intval($_GET['page']) : 1; // Текущая страница (по умолчанию 1)
$offset = ($currentPage - 1) * $itemsPerPage; // Вычисляем смещение

// Получение товаров с учетом пагинации
$stmt = $conn->prepare("SELECT id, name, img, price FROM manga_info LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$mangaList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Получение общего количества товаров
$stmt = $conn->prepare("SELECT COUNT(*) FROM manga_info");
$stmt->execute();
$totalItems = $stmt->fetchColumn();
$totalPages = ceil($totalItems / $itemsPerPage); // Вычисляем общее количество страниц
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manga Shop</title>
    <link rel="stylesheet" href="styles.css">
    
    <script src="script.js" defer></script>
    
  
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
        <div class="main-container">
            <div class="container">
                <div class="filter-container">
                    <button id="resetFilters">Сбросить фильтры</button>
                    <div class="price-filter">
                        <label for="priceMin">Цена от:</label>
                        <input type="number" id="priceMin" placeholder="0">
                        <label for="priceMax">Цена до:</label>
                        <input type="number" id="priceMax" placeholder="10000">
                    </div>

                    <div class="type-filter">
                        <h4>Тип:</h4>
                        <label class="checkbox-label"><input type="checkbox" value="манга"> Манга</label>
                        <label class="checkbox-label"><input type="checkbox" value="манхва"> Манхва</label>
                        <label class="checkbox-label"><input type="checkbox" value="ранобэ"> Ранобэ</label>
                    </div>

                    <div class="publisher-filter">
                        <h4>Издатель</h4>
                        <label class="checkbox-label"><input type="checkbox" value="Азбука-Аттикус"> Азбука-Аттикус</label>
                        <label class="checkbox-label"><input type="checkbox" value="Фабрика Комиксов"> Фабрика Комиксов</label>
                        <label class="checkbox-label"><input type="checkbox" value="Xl Media"> Xl Media</label>
                        <label class="checkbox-label"><input type="checkbox" value="АСТ"> АСТ</label>
                    </div>
                </div>

                <div id="mangaContainer" class="manga-container" data-load-manga="true">
                    <?php if (count($mangaList) > 0): ?>
                        <?php foreach ($mangaList as $manga): ?>
                            <div class="manga-card">
                                <img src="img/<?php echo htmlspecialchars($manga['img']); ?>" alt="<?php echo htmlspecialchars($manga['name']); ?>">
                                <h4><?php echo htmlspecialchars($manga['name']); ?></h4>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                <p>Цена: <?php echo htmlspecialchars($manga['price']); ?> ₽</p>
                                <button class="buy-button" data-id="<?php echo htmlspecialchars($manga['id']); ?>">Купить</button>
                        </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>Товары не найдены.</p>
                    <?php endif; ?>
                </div>

                
            </div>
        </div>
        <div class="pagination">
                    <?php if ($totalPages > 1): ?>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>" <?php if ($i == $currentPage) echo 'class="active"'; ?>><?php echo $i; ?></a>
                        <?php endfor; ?>
                    <?php endif; ?>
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
    <div id="supportWidget" class="support-widget">
    <div class="support-header" onclick="toggleSupportForm()">
        <span>Поддержка</span>
    </div>
    <div class="support-form" style="display: none;">
        <textarea id="supportMessage" placeholder="Опишите вашу проблему..."></textarea>
        <button onclick="sendSupportMessage()">Отправить</button>
    </div>
</div>
<script>
function toggleSupportForm() {
    const form = document.querySelector('.support-form');
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
}

function sendSupportMessage() {
    const message = document.getElementById('supportMessage').value;
    const userId = <?php echo $isLoggedIn ? $_SESSION['user_id'] : 'null'; ?>;
    
    if (!userId) {
        alert('Пожалуйста, авторизуйтесь для отправки сообщения в поддержку.');
        return;
    }
    
    if (!message.trim()) {
        alert('Пожалуйста, введите сообщение.');
        return;
    }
    
    fetch('send_support_message.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `user_id=${userId}&message=${encodeURIComponent(message)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Сообщение отправлено!');
            document.getElementById('supportMessage').value = '';
            toggleSupportForm();
        } else {
            alert('Ошибка: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Ошибка:', error);
        alert('Произошла ошибка при отправке сообщения.');
    });
}
</script>
</body>
</html>