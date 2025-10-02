<?php
session_start();
require 'db.php'; // Подключение к базе данных
$userType = isset($_SESSION['type']) ? $_SESSION['type'] : 'guest';
$isLoggedIn = isset($_SESSION['login']); // или isset($_SESSION['user_id'])
$mangaId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0; // Get user ID

$stmt = $conn->prepare("SELECT id, name, img, price, genre, description, publisher, page_count, release_year, author, type FROM manga_info WHERE id = ?");
$stmt->execute([$mangaId]);
$manga = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$manga) {
    echo "<h2>Товар не найден</h2>";
    exit;
}

// Check if the manga is in the user's favorites
$isFavorite = false;
if ($userId) {
    $stmt = $conn->prepare("SELECT 1 FROM favorites WHERE user_id = ? AND manga_id = ?");
    $stmt->execute([$userId, $mangaId]);
    $isFavorite = $stmt->fetch() ? true : false;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($manga['name']); ?></title>
    <link rel="stylesheet" href="styles.css">
    <style>
    .product-container {
    max-width: 1200px; /* Ограничиваем ширину контейнера */
    margin: 0 auto; /* Центрируем по горизонтали */
    padding: 20px;
    background-color: #fff; /* Белый фон */
    border-radius: 8px; /* Закругленные углы */
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); /* Легкая тень */
}

.product-title {
    text-align: center; /* Центрируем заголовок */
    margin-bottom: 20px;
    font-size: 2.5em; /* Размер заголовка */
    color: #333; /* Цвет заголовка */
}

.product-details {
    display: flex;
    gap: 20px; /* Отступ между изображением и информацией */
}

.product-image {
    width: 300px; /* Фиксированная ширина */
    height: 450px; /* Фиксированная высота */
    object-fit: cover; /* Масштабирует изображение, обрезая его при необходимости */
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.product-info {
    flex-grow: 1; /* Занимает оставшееся пространство */
}

.product-info p {
    margin-bottom: 40px;
    font-size: 1.6em;
    
}

.price {
    font-size: 1.5em;
    color: #007bff; /* Цвет цены */
    margin-bottom: 15px;
}

.buy-buttons {
    display: flex;
    gap: 10px;
}

.favorite-button {
    /*  Стили для кнопки "Добавить в избранное"  */
    background-color: #f0f0f0;
    color: #333;
    padding: 10px 20px;
    border: 1px solid #ccc;
    border-radius: 5px;
    cursor: pointer;
    transition: background-color 0.2s ease, border-color 0.2s ease;
}

.favorite-button:hover {
    background-color: #ddd;
    border-color: #999;
}
.favorite-button.in-favorites {
    background-color: red; /* Красный фон */
    color: white;
    border-color: darkred;
}

.favorite-button.in-favorites:hover {
    background-color: #a50000; /* Более темный красный при наведении */
    border-color: #7f0000;
}


.product-buy-button {
    /*  Стили для кнопки "Купить"  */
    background-color: #007bff; 
    color: white;
    padding: 16px 24px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    transition: background-color 0.2s ease;
    flex-grow: 1; /*  Кнопка "Купить" занимает всю доступную ширину  */
    text-align: center;
}



.description-title {
    font-size: 1.8em;
    margin-top: 30px;
    margin-bottom: 10px;
    color: #333;
    border-bottom: 1px solid #eee; /* Линия под заголовком */
    padding-bottom: 10px;
}

.product-description {
    font-size: 1.3em;
    line-height: 1.6;
    margin-bottom:100px;
   
}
#reviewCount{
    font-size:22px
}
/* Стили для формы отзыва */
#reviewForm {
    margin-top: 20px;
    padding: 20px;
    border: 1px solid #eee;
    border-radius: 8px;
    background-color: #f9f9f9;
}

#reviewForm h3 {
    font-size: 1.5em;
    margin-bottom: 10px;
    color: #333;
}

#reviewText {
    width: 100%;
    padding: 10px;
    margin-bottom: 10px;
    border: 1px solid #ccc;
    border-radius: 4px;
    font-size: 1em;
    resize: vertical; /* Разрешаем изменение размера по вертикали */
}

#reviewForm button[type="submit"] {
    background-color: #007bff;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 4px;
    cursor: pointer;
    transition: background-color 0.2s ease;
}

#reviewForm button[type="submit"]:hover {
    background-color: #0056b3;
}

/* Стили для списка отзывов */
#reviewsContainer {
    margin-top: 20px;
}

#reviewsContainer div {
    border-bottom: 1px solid #eee;
    padding: 15px 0;
}

#reviewsContainer strong {
    font-weight: bold;
    color: #333;
}

#reviewsContainer span {
    
    font-size: 1.2em;
}

/*  Стили для отображения рейтинга  */
.rating-display {
    margin-bottom: 10px;
}

.average-star {
    font-size: 1.6em; /*  Размер звездочек  */
}
.star{
    margin-bottom:10px;
}

/*  Медиа-запрос для адаптивности  */
@media (max-width: 768px) {
    .product-details {
        flex-direction: column; /*  В мобильной версии изображение и информация будут друг под другом  */
        align-items: center; /*  Центрируем элементы по горизонтали  */
    }

    .product-image {
        width: 100%; /*  Изображение на всю ширину экрана  */
        height: auto; /*  Автоматическая высота  */
        margin-bottom: 15px;
    }

    .product-info {
        text-align: center; /*  Центрируем информацию  */
    }
}
.mnen{
    margin-top:60px;
}
.review-rating {
    color: gold; /* Цвет звездочек */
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
    <div class="product-container">
        <h2 class="product-title"><?php echo htmlspecialchars($manga['name']); ?></h2>
        
        <!-- Отображение среднего рейтинга и количества отзывов -->
        <div class="rating-display">
            <div id="averageRating" class="rating-container">
                <span class="average-star" data-value="1">★</span>
                <span class="average-star" data-value="2">★</span>
                <span class="average-star" data-value="3">★</span>
                <span class="average-star" data-value="4">★</span>
                <span class="average-star" data-value="5">★</span>
            </div>
            <p id="reviewCount"></p>
        </div>

        <div class="product-details">
        <img src="img/<?php echo htmlspecialchars($manga['img']); ?>" alt="<?php echo htmlspecialchars($manga['name']); ?>" class="product-image">
            <div class="product-info">
                <p><strong>Издатель:</strong> <?php echo htmlspecialchars($manga['publisher']); ?></p>
                <p><strong>Количество страниц:</strong> <?php echo htmlspecialchars($manga['page_count']); ?></p>
                <p><strong>Год выпуска:</strong> <?php echo htmlspecialchars($manga['release_year']); ?></p>
                <p><strong>Автор:</strong> <?php echo htmlspecialchars($manga['author']); ?></p>
                <p><strong>Жанр:</strong> <?php echo htmlspecialchars($manga['genre']); ?></p>
                <p><strong>Тип:</strong> <?php echo htmlspecialchars($manga['type']); ?></p>
            </div>
            <div class="button-group">
                <p class="price"><strong>Цена:</strong>  ₽<?php echo htmlspecialchars($manga['price']); ?></p>
                <div class="buy-buttons">
                    <button class="favorite-button <?php echo $isFavorite ? 'in-favorites' : ''; ?>" data-manga-id="<?php echo htmlspecialchars($manga['id']); ?>">
                        <?php echo $isFavorite ? 'Удалить из Избранного' : 'Добавить в Избранное'; ?>
                    </button>
                    <button id="addToCartButton" data-id="<?php echo htmlspecialchars($manga['id']); ?>" class="product-buy-button">Купить</button>
                </div>
            </div>
        </div>
        <h3 class="description-title">Описание</h3>
        <p class="product-description"><?php echo htmlspecialchars($manga['description']); ?></p>
        
        <!-- Форма для оставления отзыва -->
        <h3>Оставить отзыв</h3>
        <form id="reviewForm">
            <div class="rating-container">
                <span class="star" data-value="1">★</span>
                <span class="star" data-value="2">★</span>
                <span class="star" data-value="3">★</span>
                <span class="star" data-value="4">★</span>
                <span class="star" data-value="5">★</span>
            </div>
            <textarea id="reviewText" placeholder="Ваш отзыв" required></textarea>
            <button type="submit">Отправить отзыв</button>
        </form>

        <h3 class="mnen">Отзывы</h3>
        <div id="reviewsContainer"></div>
    </div>
</main>

<script>
    let selectedRating = 0;

    // Обработчик для звездочек в форме отзыва
    document.querySelectorAll('.star').forEach(star => {
        star.onclick = function() {
            selectedRating = this.getAttribute('data-value'); // Получаем значение звезды
            updateRatingDisplay(); // Обновляем отображение звезд
        };
    });

    function updateRatingDisplay() {
        document.querySelectorAll('.star').forEach(star => {
            star.style.color = star.getAttribute('data-value') <= selectedRating ? 'gold' : 'gray';
        });
    }

    // Функция для добавления товара в корзину
    document.getElementById('addToCartButton').onclick = function() {
        const mangaId = this.getAttribute('data-id');
        fetch('add_to_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `mangaId=${mangaId}`
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
        })
        .catch(error => console.error('Ошибка при добавлении товара:', error));
    };

    // Функция для добавления/удаления товара из избранного
    document.querySelector('.favorite-button').onclick = function() {
        const mangaId = this.getAttribute('data-manga-id');
        const isFavorite = this.classList.contains('in-favorites');
        const action = isFavorite ? 'remove' : 'add'; // Определяем действие

        fetch('add_to_favorites.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `mangaId=${mangaId}&action=${action}` // Передаем действие
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
            if (data.success) {
                // Toggle button appearance
                this.classList.toggle('in-favorites');
                this.textContent = isFavorite ? 'Добавить в Избранное' : 'Удалить из Избранного';
            }
        })
        .catch(error => console.error('Ошибка при добавлении/удалении из избранного:', error));
    };


    function loadReviews() {
        const mangaId = <?php echo json_encode($mangaId); ?>;
        fetch(`fetch_reviews.php?id=${mangaId}`)
            .then(response => response.json())
            .then(data => {
                const reviewsContainer = document.getElementById('reviewsContainer');
                const averageRating = data.average_rating;
                const reviewCount = data.review_count;
                
                // Обновление отображения общего рейтинга
                updateAverageRating(averageRating);
                document.getElementById('reviewCount').textContent = `${reviewCount} отзыв(ов)`;

                reviewsContainer.innerHTML = ''; // Очищаем контейнер
                            data.reviews.forEach(review => {
                const reviewElement = document.createElement('div');
                reviewElement.innerHTML = `<strong>${review.user_name}</strong> (${new Date(review.created_at).toLocaleDateString()})<br>
                                        <span class="review-rating">${'★'.repeat(review.rating)}${'☆'.repeat(5 - review.rating)}</span><br>
                                        ${review.review}`;
                reviewsContainer.appendChild(reviewElement);
            });
            })
            .catch(error => console.error('Ошибка при загрузке отзывов:', error));
    }

    function updateAverageRating(averageRating) {
        const averageStars = document.querySelectorAll('.average-star');
        averageStars.forEach(star => {
            star.style.color = star.getAttribute('data-value') <= averageRating ? 'gold' : 'gray';
        });
    }

    loadReviews(); // Загрузка отзывов при загрузке страницы

    document.getElementById('reviewForm').onsubmit = function(event) {
        event.preventDefault(); // Предотвратить стандартное поведение формы
        const reviewText = document.getElementById('reviewText').value;
        const mangaId = <?php echo json_encode($mangaId); ?>; // Передаем ID манги

        fetch('add_review.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `mangaId=${mangaId}&review=${encodeURIComponent(reviewText)}&rating=${selectedRating}`
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
            if (data.success) {
                loadReviews(); // Обновляем список отзывов
                document.getElementById('reviewText').value = ''; // Очищаем поле ввода
                selectedRating = 0; // Сбрасываем рейтинг
                updateRatingDisplay(); // Обновляем отображение звезд
            }
        })
        .catch(error => console.error('Ошибка при добавлении отзыва:', error));
    };
</script>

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