<?php
session_start();
require 'db.php'; // Подключаем файл с настройками БД

// Проверяем, авторизован ли пользователь
if (!isset($_SESSION['login'])) {
    header("Location: login.php"); // Перенаправляем на страницу авторизации, если не авторизован
    exit;
}

// Получаем ID пользователя из сессии
$user_id = $_SESSION['user_id'];
$userType = isset($_SESSION['type']) ? $_SESSION['type'] : 'guest';
$isLoggedIn = isset($_SESSION['login']);
$sql = "SELECT
            o.id AS order_id,
            o.order_date,
            o.total_amount,
            o.bonus_used,
            o.bonus_added,
            GROUP_CONCAT(oi.manga_id) AS manga_ids,
            GROUP_CONCAT(oi.quantity) AS quantities,
            GROUP_CONCAT(oi.price) AS prices,
            GROUP_CONCAT(mi.name SEPARATOR '|||') AS manga_names,
            GROUP_CONCAT(mi.img SEPARATOR '|||') AS manga_imgs
        FROM
            orders o
        JOIN
            order_items oi ON o.id = oi.order_id
        JOIN
            manga_info mi ON oi.manga_id = mi.id
        WHERE
            o.user_id = :user_id
        GROUP BY
            o.id
        ORDER BY
            o.order_date DESC";


// Выполняем SQL-запрос
try {
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $orderHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Ошибка при получении истории заказов: " . $e->getMessage();
    $orderHistory = []; // Устанавливаем пустой массив в случае ошибки
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>История заказов</title>
    <link rel="stylesheet" href="styles.css"> <!-- Подключение стилей -->
    <script src="script.js" defer></script>
</head>

<body>
    <div class="wrapper"> <!-- Обертка с классом wrapper -->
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
        <h2>История заказов</h2>
        <div class="account-info">
            <div class="account-buttons">
                <button class="account-button" onclick="window.location.href='profile.php'">Аккаунт</button>
                <button class="account-button" onclick="window.location.href='order_history.php'">Заказы</button>
                <button class="account-button" onclick="window.location.href='favorites.php'">Избранное</button>
                <button class="account-button" onclick="logout()">Выйти</button>
            </div>
                
            <div>
                

            <?php if (empty($orderHistory)): ?>
    <p>У вас пока нет заказов.</p>
<?php else: ?>
    <?php foreach ($orderHistory as $order): 
        // Разбиваем сгруппированные данные в массивы
        $mangaIds = explode(',', $order['manga_ids']);
        $quantities = explode(',', $order['quantities']);
        $prices = explode(',', $order['prices']);
        $mangaNames = explode('|||', $order['manga_names']);
        $mangaImgs = explode('|||', $order['manga_imgs']);
    ?>
        <div class="order-item">
            <div class="order-details">
                <p class="margin">Номер заказа: <?php echo htmlspecialchars($order['order_id']); ?></p>
                <p class="margin">Дата заказа: <?php echo htmlspecialchars($order['order_date']); ?></p>
                <p class="margin">Общая сумма: <?php echo htmlspecialchars($order['total_amount']); ?> ₽</p>
                
                <?php if (isset($order['bonus_used']) && $order['bonus_used'] > 0): ?>
                    <p class="margin">Использовано бонусов: <?php echo htmlspecialchars($order['bonus_used']); ?></p>
                <?php endif; ?>
                
                <?php if (isset($order['bonus_added']) && $order['bonus_added'] > 0): ?>
                    <p class="margin">Начислено бонусов: <?php echo htmlspecialchars($order['bonus_added']); ?></p>
                <?php endif; ?>
            </div>
            
            <?php for ($i = 0; $i < count($mangaIds); $i++): ?>
                <div class="item-details">
                    <a href="product.php?id=<?php echo htmlspecialchars($mangaIds[$i]); ?>">
                        <img src="img/<?php echo rawurlencode($mangaImgs[$i]); ?>" alt="<?php echo htmlspecialchars($mangaNames[$i]); ?>">
                    </a>
                    
                    <p class="margin-name"><?php echo htmlspecialchars($mangaNames[$i]); ?></p>
                    <p class="margin-price">Цена: <?php echo htmlspecialchars($prices[$i] * $quantities[$i]); ?> ₽</p>
                    <p class="margin-quantity">Количество: <?php echo htmlspecialchars($quantities[$i]); ?></p>
                </div>
            <?php endfor; ?>
        </div>
    <?php endforeach; ?>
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
    </div> <!-- Закрываем обертку wrapper -->

    <script>
    function openEditModal() {
        document.getElementById('editModal').style.display = "block";
    }

    document.getElementById('closeEditModal').onclick = function() {
        document.getElementById('editModal').style.display = "none";
    }

    document.getElementById('submitEdit').onclick = function() {
        const name = document.getElementById('editName').value;
        const lastName = document.getElementById('editLastName').value;
        const middleName = document.getElementById('editMiddleName').value;
        const birthDate = document.getElementById('editBirthDate').value;
        const gender = document.getElementById('editGender').value;
        const city = document.getElementById('editCity').value;

        fetch('update_user.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `name=${name}&lastName=${lastName}&middleName=${middleName}&birthDate=${birthDate}&gender=${gender}&city=${city}`
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
            if (data.success) {
                location.reload();
            }
        })
        .catch(error => console.error('Ошибка при обновлении данных:', error));
    }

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