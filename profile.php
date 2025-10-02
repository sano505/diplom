<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: index.php");
    exit();
}

require 'db.php'; // Подключение к базе данных

$userId = $_SESSION['user_id'];
$userType = isset($_SESSION['type']) ? $_SESSION['type'] : 'guest';
$isLoggedIn = isset($_SESSION['login']); // или isset($_SESSION['user_id'])
// Запрос к таблице users для получения логина и даты создания
$stmtUsers = $conn->prepare("SELECT login, DATE(created_at) as created_date FROM users WHERE id = ?");
$stmtUsers->execute([$userId]);
$user = $stmtUsers->fetch(PDO::FETCH_ASSOC);

// Запрос к таблице user_info для получения остальной информации
$stmtUserInfo = $conn->prepare("SELECT name, last_name, middle_name, phone,  city FROM user_info WHERE user_id = ?");
$stmtUserInfo->execute([$userId]);
$userInfo = $stmtUserInfo->fetch(PDO::FETCH_ASSOC);

// Запрос к таблице bonus_program для получения бонусного баланса
$stmtBonus = $conn->prepare("SELECT bonus_balance FROM bonus_program WHERE user_id = ?");
$stmtBonus->execute([$userId]);
$bonus = $stmtBonus->fetch(PDO::FETCH_ASSOC);

// Объединяем данные из всех таблиц в один массив
$userData = array_merge($user, $userInfo, $bonus);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет</title>
    <link rel="stylesheet" href="styles.css">
    <script src="script.js" defer></script>
    <script>
document.addEventListener('DOMContentLoaded', function() {
    // Элементы формы редактирования
    const editModal = document.getElementById('editModal');
    const editName = document.getElementById('editName');
    const editLastName = document.getElementById('editLastName');
    const editMiddleName = document.getElementById('editMiddleName');
    const editPhone = document.getElementById('editBirthDate');
    const editCity = document.getElementById('editCity');
    const submitEdit = document.getElementById('submitEdit');

    // Регулярные выражения для валидации
    const nameRegex = /^[а-яА-ЯёЁa-zA-Z-]{2,50}$/;
    const phoneRegex = /^(\+7|8)\d{10}$/;

    // Функция для отображения ошибки
    function showError(input, message) {
        const formControl = input.parentElement;
        let error = formControl.querySelector('.error-message');
        
        if (!error) {
            error = document.createElement('div');
            error.className = 'error-message';
            formControl.appendChild(error);
        }
        
        error.textContent = message;
        input.classList.add('invalid');
    }

    // Функция для очистки ошибки
    function clearError(input) {
        const formControl = input.parentElement;
        const error = formControl.querySelector('.error-message');
        
        if (error) {
            error.remove();
        }
        
        input.classList.remove('invalid');
    }

    // Валидация при вводе
    editName.addEventListener('input', function() {
        const value = this.value.trim();
        if (!nameRegex.test(value)) {
            showError(this, 'Имя должно содержать только буквы (2-50 символов)');
        } else {
            clearError(this);
        }
    });

    editLastName.addEventListener('input', function() {
        const value = this.value.trim();
        if (!nameRegex.test(value)) {
            showError(this, 'Фамилия должна содержать только буквы (2-50 символов)');
        } else {
            clearError(this);
        }
    });

    editMiddleName.addEventListener('input', function() {
        const value = this.value.trim();
        if (value && !nameRegex.test(value)) {
            showError(this, 'Отчество должно содержать только буквы (2-50 символов)');
        } else {
            clearError(this);
        }
    });

    editPhone.addEventListener('input', function() {
        // Автоматическое форматирование телефона
        let phone = this.value.replace(/\D/g, '');
        
        if (phone.length > 11) phone = phone.substring(0, 11);
        
        if (phone.length === 11) {
            if (phone.startsWith('8')) {
                phone = '+7' + phone.substring(1);
            } else if (phone.startsWith('7')) {
                phone = '+' + phone;
            }
        }
        
        this.value = phone;
        
        if (!phoneRegex.test(phone)) {
            showError(this, 'Введите корректный номер (+7XXXXXXXXXX или 8XXXXXXXXXX)');
        } else {
            clearError(this);
        }
    });

    // Валидация перед отправкой
    submitEdit.addEventListener('click', function(e) {
        e.preventDefault();
        
        let isValid = true;
        
        // Проверка имени
        if (!nameRegex.test(editName.value.trim())) {
            showError(editName, 'Пожалуйста, введите корректное имя');
            isValid = false;
        }
        
        // Проверка фамилии
        if (!nameRegex.test(editLastName.value.trim())) {
            showError(editLastName, 'Пожалуйста, введите корректную фамилию');
            isValid = false;
        }
        
        // Проверка телефона
        if (!phoneRegex.test(editPhone.value.trim())) {
            showError(editPhone, 'Пожалуйста, введите корректный номер телефона');
            isValid = false;
        }
        
        // Проверка отчества (необязательное поле)
        if (editMiddleName.value.trim() && !nameRegex.test(editMiddleName.value.trim())) {
            showError(editMiddleName, 'Пожалуйста, введите корректное отчество');
            isValid = false;
        }

        if (isValid) {
            // Форма валидна, можно отправлять
            const formData = new FormData();
            formData.append('name', editName.value.trim());
            formData.append('lastName', editLastName.value.trim());
            formData.append('middleName', editMiddleName.value.trim());
            formData.append('phone', editPhone.value.trim());
            formData.append('city', editCity.value.trim());

            fetch('update_user.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Данные успешно обновлены');
                    location.reload();
                } else {
                    alert('Ошибка: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Ошибка:', error);
                alert('Произошла ошибка при обновлении данных');
            });
        } else {
            // Прокрутка к первой ошибке
            const firstError = document.querySelector('.invalid');
            if (firstError) {
                firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    });

    // Закрытие модального окна при клике вне его
    window.addEventListener('click', function(event) {
        if (event.target === editModal) {
            editModal.style.display = 'none';
        }
    });
});
</script>
    <style>
.user-details {
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    padding: 40px; /* Увеличенные отступы внутри контейнера */
    margin: 30px auto; /* Центрирование и увеличенные внешние отступы */
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    width: 90%; /* Ширина контейнера */
    max-width: 1000px; /* Максимальная ширина */
}

.detail-row {
    display: grid;
    grid-template-columns: 1fr 1fr; /* Две колонки */
    gap: 30px; /* Увеличенное расстояние между элементами */
    margin-bottom: 25px; /* Увеличенный отступ между строками */
    padding-bottom: 25px;
    border-bottom: 1px solid #f0f0f0;
    align-items: center;
}

.detail-row:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.detail-item {
    margin: 0;
    color: #333;
    font-size: 14px; /* Уменьшенный размер шрифта */
    line-height: 1.5;
    display: flex;
    align-items: center;
    min-height: 40px; /* Фиксированная высота строки */
}

.detail-item strong {
    color: #555;
    font-weight: 600;
    display: inline-block;
    width: 180px; /* Увеличенная ширина для меток */
    flex-shrink: 0;
}

.detail-value {
    flex-grow: 1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 300px;
}

.bonus-balance {
    background: linear-gradient(135deg, #f5f7fa 0%, #e4e8eb 100%);
    padding: 15px 25px;
    border-radius: 8px;
    font-size: 16px; /* Уменьшенный размер шрифта */
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 30px;
    display: flex;
    align-items: center;
    width: 100%;
    box-sizing: border-box;
}

.bonus-balance strong {
    margin-right: 15px; /* Увеличенный отступ */
}

.change-button {
    background-color: #4a6fa5;
    color: white;
    border: none;
    padding: 12px 30px; /* Увеличенные отступы */
    border-radius: 6px;
    font-size: 14px; /* Уменьшенный размер шрифта */
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-top: 20px;
    width: auto;
    display: block;
    margin-left: auto; /* Выравнивание по правому краю */
}

.change-button:hover {
    background-color: #3a5a8a;
}



/* Для мобильных устройств */
@media (max-width: 768px) {
    .user-details {
        padding: 25px;
        width: 95%;
    }
    
    .detail-row {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .detail-item strong {
        width: 140px; /* Уменьшенная ширина для мобильных */
    }
    
    .account-buttons {
        justify-content: center;
    }
    
    .change-button {
        width: 100%;
    }
}
.detail-item1{
    margin-right: 10px;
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
        <h2>Ваш аккаунт</h2>
        <div class="account-info">
            <div class="account-buttons">
                <button class="account-button">Аккаунт</button>
                <button class="account-button" onclick="window.location.href='order_history.php'">Заказы</button>
                <button class="account-button" onclick="window.location.href='favorites.php'">Избранное</button>
                <button class="account-button" onclick="logout()">Выйти</button>
            </div>
            <div class="user-details">
            <div class="detail-row1">

            <p class="bonus-balance"><strong>Бонусный баланс:</strong> <?php echo htmlspecialchars($userData['bonus_balance'] ?? '0.00'); ?> руб.</p>
        </div>
            <div class="detail-row">
            <p class="detail-item"><strong>Фамилия:</strong> <?php echo htmlspecialchars($userData['last_name'] ?? 'Нет данных'); ?></p>

            <p class="detail-item"><strong>Имя:</strong> <?php echo htmlspecialchars($userData['name'] ?? 'Нет данных'); ?></p>
                <p class="detail-item"><strong>Отчество:</strong> <?php echo htmlspecialchars($userData['middle_name'] ?? 'Нет данных'); ?></p>
            </div>
            <div class="detail-row">
                <p class="detail-item"><strong>E-mail:</strong> <?php echo htmlspecialchars($userData['login'] ?? 'Нет данных'); ?></p>
                <p class="detail-item1"><strong>Дата регистрации:</strong> <?php echo htmlspecialchars($user['created_date'] ?? 'Нет данных'); ?></p>            </div>
            <div class="detail-row">
            <p class="detail-item"><strong>Телефон:</strong> <?php echo htmlspecialchars($userData['phone'] ?? 'Нет данных'); ?></p>

                <p class="detail-item1"><strong>Город проживания:</strong> <?php echo htmlspecialchars($userData['city'] ?? 'Нет данных'); ?></p>
                <button class="change-button" onclick="openEditModal()">Изменить данные</button>
            </div>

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
        const phone = document.getElementById('editBirthDate').value; // Обратите внимание: это поле phone, несмотря на ID
        const city = document.getElementById('editCity').value;

        fetch('update_user.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `name=${name}&lastName=${lastName}&middleName=${middleName}&phone=${phone}&city=${city}`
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
        fetch('logout.php')
            .then(response => {
                if (response.ok) {
                    window.location.href = 'index.php';
                }
            })
            .catch(error => console.error('Ошибка при выходе:', error));
    }

    // Добавляем проверку существования bonus-input перед добавлением обработчика
    const bonusInput = document.getElementById('bonus-input');
    if (bonusInput) {
        bonusInput.addEventListener('change', calculateTotalPrice);
    }
</script>

</body>
</html>