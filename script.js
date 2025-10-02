document.addEventListener("DOMContentLoaded", function() {
    // Элементы модальных окон (оставляем ваш код)
    const loginModal = document.getElementById('loginModal');
    const registerModal = document.getElementById('registerModal');
    const forgotPasswordModal = document.getElementById('forgotPasswordModal');
    const loginButton = document.getElementById('loginButton');
    const closeLoginModal = document.getElementById('closeLoginModal');
    const closeRegisterModal = document.getElementById('closeRegisterModal');
    const closeForgotPasswordModal = document.getElementById('closeForgotPasswordModal');
    const registerLink = document.getElementById('registerLink');
     const searchInput = document.getElementById('searchInput'); //Поиск
    const searchResults = document.getElementById('searchResults'); //Поиск

    // Проверка на наличие элементов
    if (!loginModal || !registerModal || !forgotPasswordModal || !loginButton || !closeLoginModal || !closeRegisterModal || !closeForgotPasswordModal || !registerLink) {
        console.error("Один из элементов модальных окон не найден");
        return; // Прекратить выполнение, если элементы отсутствуют
    }

    // Открытие и закрытие модальных окон (оставляем ваш код)
    loginButton.onclick = function() {
        loginModal.style.display = "block";
    };

    closeLoginModal.onclick = function() {
        loginModal.style.display = "none";
    };

    registerLink.onclick = function() {
        loginModal.style.display = "none";
        registerModal.style.display = "block";
    };

    closeRegisterModal.onclick = function() {
        registerModal.style.display = "none";
    };

    closeForgotPasswordModal.onclick = function() {
        forgotPasswordModal.style.display = "none";
    };

     // Обработка отправки форм для авторизации (оставляем ваш код)
 document.getElementById('submitLogin').onclick = function() {
    const login = document.getElementById('login').value;
    const password = document.getElementById('password').value;

    fetch('login.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `login=${encodeURIComponent(login)}&password=${encodeURIComponent(password)}`
    })
    .then(response => response.json())
    .then(data => {
        alert(data.message);
        if (data.success) {
            loginModal.style.display = "none";
            location.reload(); // Перезагрузить страницу
        }
    })
    .catch(error => console.error('Ошибка при авторизации:', error));
};

// Обработка отправки форм для регистрации (оставляем ваш код)
document.getElementById('submitRegister').onclick = function() {
    const name = document.getElementById('name').value;
    const regLogin = document.getElementById('regLogin').value;
    const regPassword = document.getElementById('regPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;

    if (regLogin.indexOf('@') === -1) {
        alert("Логин должен содержать символ '@'");
        return;
    }

    if (regPassword === confirmPassword) {
        fetch('register.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `name=${encodeURIComponent(name)}&login=${encodeURIComponent(regLogin)}&password=${encodeURIComponent(regPassword)}`
        })
        .then(response => response.json())
        .then(data => {
            alert(data.message);
            if (data.success) {
                registerModal.style.display = "none";
                location.reload(); // Перезагрузить страницу для отображения приветствия
            }
        })
        .catch(error => console.error('Ошибка при регистрации:', error));
    } else {
        alert("Пароли не совпадают");
    }
};

// Открытие модального окна "Восстановление пароля" (оставляем ваш код)
document.getElementById('forgotPasswordLink').onclick = function() {
    loginModal.style.display = "none"; // Закрываем окно входа
    forgotPasswordModal.style.display = "block"; // Открываем окно восстановления пароля
};

// Обработка отправки формы для восстановления пароля (оставляем ваш код)
document.getElementById('submitForgotPassword').onclick = function() {
    const email = document.getElementById('forgotPasswordEmail').value;

    fetch('forgot_password.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `email=${encodeURIComponent(email)}`
    })
    .then(response => response.json())
    .then(data => {
        document.getElementById('forgotPasswordMessage').textContent = data.message;
        if (data.success) {
            setTimeout(() => {
                forgotPasswordModal.style.display = "none"; // Закрываем модальное окно
            }, 2000);
        }
    })
    .catch(error => console.error('Ошибка при восстановлении пароля:', error));
}

// Закрытие модальных окон при клике вне их (оставляем ваш код)
window.onclick = function(event) {
    if (event.target === loginModal) {
        loginModal.style.display = "none";
    } else if (event.target === registerModal) {
        registerModal.style.display = "none";
    } else if (event.target === forgotPasswordModal) {
        forgotPasswordModal.style.display = "none";
    }
};

//  Поиск
if (searchInput) {
 searchInput.addEventListener('input', function() {
        const searchTerm = this.value;
        if (searchTerm.length < 2) {
            searchResults.innerHTML = ''; // Очищаем результаты
            return;
        }

        fetch(`search.php?query=${encodeURIComponent(searchTerm)}`)
            .then(response => response.json())
            .then(data => {
                searchResults.innerHTML = ''; // Очищаем предыдущие результаты

                data.forEach(item => {
                    const resultItem = document.createElement('div');
                    resultItem.textContent = item.name; // Предполагаем, что у вас есть поле name
                    resultItem.onclick = function() {
                        window.location.href = `product.php?id=${item.id}`; // Переход на страницу товара
                    };
                    searchResults.appendChild(resultItem);
                });
            })
            .catch(error => console.error('Ошибка при поиске:', error));
    });

    // Обработчик нажатия Enter
    searchInput.addEventListener('keypress', function(event) {
        if (event.key === 'Enter') {
            const searchTerm = this.value;
            window.location.href = `search_results.php?query=${encodeURIComponent(searchTerm)}`; // Перенаправление на новую страницу
        }
    });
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
    // Основные функции
    function initPage() {
       addEventListenersToCards();

        // Настройка фильтров и пагинации
        setupFilters();
    }

    // Универсальная функция для добавления обработчиков
    function addEventListenersToCards() {
        document.querySelectorAll('.manga-card').forEach(card => {
            // Проверяем, есть ли уже обработчики (предотвращает двойное назначение)
            if (!card.classList.contains('event-listeners-added')) {
                 card.classList.add('event-listeners-added');

                // Клик по карточке
                card.addEventListener('click', function(e) {
                    // Проверяем, не был ли клик по кнопке
                    if (!e.target.classList.contains('buy-button')) {
                        const mangaId = this.dataset.mangaId;
                        if (mangaId) {
                            window.location.href = `product.php?id=${mangaId}`;
                        }
                    }
                });

                // Клик по кнопке "Купить"
                const buyButton = card.querySelector('.buy-button');
                if (buyButton) {
                    buyButton.addEventListener('click', function(e) {
                        e.stopPropagation();
                        addToCart(this.dataset.id);
                    });
                }
            }
        });
    }

    // Функция загрузки товаров
    function fetchManga(page = 1, filters = {}) {
        let url = `fetch_manga.php?page=${page}`;

        // Добавляем фильтры
        if (filters.priceMin) url += `&priceMin=${filters.priceMin}`;
        if (filters.priceMax) url += `&priceMax=${filters.priceMax}`;
        if (filters.type) url += `&type=${filters.type}`;
        if (filters.publisher) url += `&publisher=${filters.publisher}`;

        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderMangaList(data.mangaList);
                    updatePagination(data.currentPage, data.totalPages, filters);
                }
            })
            .catch(error => console.error('Ошибка:', error));
    }

    // Рендер списка товаров
    function renderMangaList(mangaList) {
        const container = document.getElementById('mangaContainer');
        container.innerHTML = '';

        if (mangaList.length === 0) {
            container.innerHTML = '<p>Товары не найдены.</p>';
            return;
        }

        mangaList.forEach(manga => {
            const card = document.createElement('div');
            card.className = 'manga-card';
            card.dataset.mangaId = manga.id;
            card.innerHTML = `
            <img src="img/${manga.img}" alt="${manga.name}">
                <h4>${manga.name}</h4>
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <p>Цена: ${manga.price} ₽</p>
                    <button class="buy-button" data-id="${manga.id}">Купить</button>
                </div>
            `;
            container.appendChild(card);
        });

        // Добавляем обработчики к новым карточкам
        addEventListenersToCards();
    }

    // Настройка фильтров
    function setupFilters() {
        const priceMinInput = document.getElementById('priceMin');
        const priceMaxInput = document.getElementById('priceMax');
        const typeCheckboxes = document.querySelectorAll('.type-filter input[type="checkbox"]');
        const publisherCheckboxes = document.querySelectorAll('.publisher-filter input[type="checkbox"]');
        const resetButton = document.getElementById('resetFilters');

        function applyFilters() {
            const filters = {
                priceMin: priceMinInput.value,
                priceMax: priceMaxInput.value,
                type: Array.from(typeCheckboxes)
                    .filter(cb => cb.checked)
                    .map(cb => cb.value)
                    .join(','),
                publisher: Array.from(publisherCheckboxes)
                    .filter(cb => cb.checked)
                    .map(cb => cb.value)
                    .join(',')
            };
            fetchManga(1, filters);
        }

        // Назначаем обработчики
        priceMinInput.addEventListener('change', applyFilters);
        priceMaxInput.addEventListener('change', applyFilters);
        typeCheckboxes.forEach(cb => cb.addEventListener('change', applyFilters));
        publisherCheckboxes.forEach(cb => cb.addEventListener('change', applyFilters));
        resetButton.addEventListener('click', function() {
            priceMinInput.value = '';
            priceMaxInput.value = '';
            typeCheckboxes.forEach(cb => cb.checked = false);
            publisherCheckboxes.forEach(cb => cb.checked = false);
            applyFilters();
        });
    }

    // Пагинация
    function updatePagination(currentPage, totalPages, filters) {
        const container = document.querySelector('.pagination');
        container.innerHTML = '';

        for (let i = 1; i <= totalPages; i++) {
            const link = document.createElement('a');
            link.href = '#';
            link.textContent = i;
            if (i === currentPage) link.classList.add('active');

            link.addEventListener('click', (e) => {
                e.preventDefault();
                fetchManga(i, filters);
            });

            container.appendChild(link);
        }
    }

    // Функции для работы с корзиной
    function addToCart(mangaId) {
        fetch('add_to_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `mangaId=${mangaId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateCartCounter(data.count);
            }
        })
        .catch(error => console.error('Ошибка:', error));
    }
    
    function updateCartCounter(count) {
        const counter = document.getElementById('cartCounter');
        if (counter) {
            counter.textContent = count > 9 ? '9+' : count;
        }
    }
    
    // Инициализация счетчика при загрузке страницы
    document.addEventListener('DOMContentLoaded', function() {
        // Запрашиваем количество товаров в корзине при загрузке
        fetch('get_cart_count.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateCartCounter(data.count);
                }
            })
            .catch(error => console.error('Ошибка:', error));
    });

    // Инициализация
    initPage();
    fetchManga(); //Загружаем данные при загрузке страницы
});