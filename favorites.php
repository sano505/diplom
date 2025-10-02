<?php
session_start();
require 'db.php';

// Проверяем, авторизован ли пользователь
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

// Получаем ID пользователя из сессии
$user_id = $_SESSION['user_id'];
$userType = isset($_SESSION['type']) ? $_SESSION['type'] : 'guest';
$isLoggedIn = isset($_SESSION['login']); // или isset($_SESSION['user_id'])
// Обработка удаления из избранного
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['remove_id'])) {
    $remove_id = $_POST['remove_id'];

    // Проверяем, принадлежит ли этот товар избранному данного пользователя
    $stmt = $conn->prepare("SELECT id FROM favorites WHERE user_id = :user_id AND manga_id = :manga_id");
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':manga_id', $remove_id, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        // Удаляем из избранного
        $stmt = $conn->prepare("DELETE FROM favorites WHERE user_id = :user_id AND manga_id = :manga_id");
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':manga_id', $remove_id, PDO::PARAM_INT);
        $stmt->execute();
    }

    header("Location: favorites.php"); // Перезагружаем страницу, чтобы обновить список
    exit;
}

// Получаем список избранного
$sql = "SELECT mi.id, mi.name, mi.img, mi.price FROM favorites f JOIN manga_info mi ON f.manga_id = mi.id WHERE f.user_id = :user_id";

try {
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Ошибка при получении избранного: " . $e->getMessage();
    $favorites = [];
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Избранное</title>
    <link rel="stylesheet" href="styles.css">
    <script src="script.js" defer></script>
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
            <h2>Избранное</h2>
            <div class="account-info">
                <div class="account-buttons">
                    <button class="account-button" onclick="window.location.href='profile.php'">Аккаунт</button>
                    <button class="account-button" onclick="window.location.href='order_history.php'">Заказы</button>
                    <button class="account-button" onclick="window.location.href='favorites.php'">Избранное</button>
                    <button class="account-button" onclick="logout()">Выйти</button>
                </div>

                <div>
                <div id="mangaContainer" class="manga-container" data-load-manga="true" style=" width: 1200px;   ">
                    <?php if (count($favorites) > 0): ?>
                        <?php foreach ($favorites as $favorite): ?>
                            <div class="manga-card" >
                                <a href="product.php?id=<?php echo htmlspecialchars($favorite['id']); ?>">
                                   <img src="img/<?php echo htmlspecialchars($favorite['img']); ?>" alt="<?php echo htmlspecialchars($favorite['name']); ?>">
                                </a>
                                <h4 class="favorith4"><?php echo htmlspecialchars($favorite['name']); ?></h4>
                                <div class="favoritPD" >
                                    <p>Цена: <?php echo htmlspecialchars($favorite['price']); ?> ₽</p>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="remove_id" value="<?php echo htmlspecialchars($favorite['id']); ?>">
                                        <button class="deleteFavorite" type="submit">Удалить</button>
                                        <br>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>В вашем списке избранного пока ничего нет.</p>
                    <?php endif; ?>
                </div>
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
    </div>

    <script>
    function logout() {
        // Выполняем запрос на выход
        fetch('logout.php')
            .then(response => {
                if (response.ok) {
                    window.location.href = 'index.php'; // Перенаправление на главную страницу после выхода
                }
            })
            .catch(error => console.error('Ошибка при выходе:', error));
    }
</script>
</body>
</html>