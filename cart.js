// cart.js

// Координаты городов (центр города)
const cityCoordinates = {
    'Ростов': [47.222, 39.720],
    'Москва': [55.7558, 37.6176],
    'Санкт-Петербург': [59.9343, 30.3351]
};

// Переменные для хранения состояния
let selectedPickupPoint = null;
let pickupMap = null;

document.addEventListener("DOMContentLoaded", function() {
    // Инициализация элементов интерфейса
    const removeButtons = document.querySelectorAll('.remove-button');
    const quantityButtons = document.querySelectorAll('.quantity-button');
    const checkoutButton = document.getElementById('checkout-button');
    const bonusInput = document.getElementById('bonus-input');
    const pickupRadio = document.getElementById('pickup');
    const courierRadio = document.getElementById('courier');
    const pickupOptions = document.getElementById('pickup-options');
    const courierOptions = document.getElementById('courier-options');
    const deliveryAddress = document.getElementById('delivery-address');
    const firstNameInput = document.getElementById('first_name');
    const lastNameInput = document.getElementById('last_name');
    const middleNameInput = document.getElementById('middle_name');
    const phoneInput = document.getElementById('phone');
    const emailInput = document.getElementById('email');
    

    // Инициализация корзины
    calculateTotalPrice();
    const nameRegex = /^[а-яА-ЯёЁa-zA-Z- ]{2,50}$/;
    const phoneRegex = /^(\+7|8)[0-9]{10}$/;
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    // Функция проверки валидности поля
    function validateField(input, regex, errorMessage) {
        const isValid = regex.test(input.value.trim());
        if (!isValid && input.value.trim() !== '') {
            input.style.borderColor = 'red';
            if (!input.nextElementSibling || !input.nextElementSibling.classList.contains('error-message')) {
                const errorElement = document.createElement('div');
                errorElement.className = 'error-message';
                errorElement.style.color = 'red';
                errorElement.style.fontSize = '0.8em';
                errorElement.style.marginTop = '5px';
                errorElement.textContent = errorMessage;
                input.parentNode.insertBefore(errorElement, input.nextSibling);
            }
            return false;
        } else {
            input.style.borderColor = '#ccc';
            if (input.nextElementSibling && input.nextElementSibling.classList.contains('error-message')) {
                input.nextElementSibling.remove();
            }
            return true;
        }
    }

    // Валидация при вводе
    firstNameInput.addEventListener('input', function() {
        validateField(firstNameInput, nameRegex, 'Имя должно содержать только буквы (2-50 символов)');
    });

    lastNameInput.addEventListener('input', function() {
        validateField(lastNameInput, nameRegex, 'Фамилия должна содержать только буквы (2-50 символов)');
    });

    middleNameInput.addEventListener('input', function() {
        if (middleNameInput.value.trim() !== '') {
            validateField(middleNameInput, nameRegex, 'Отчество должно содержать только буквы (2-50 символов)');
        } else {
            middleNameInput.style.borderColor = '#ccc';
            if (middleNameInput.nextElementSibling && middleNameInput.nextElementSibling.classList.contains('error-message')) {
                middleNameInput.nextElementSibling.remove();
            }
        }
    });

    phoneInput.addEventListener('input', function() {
        // Удаляем все нецифровые символы
        phoneInput.value = phoneInput.value.replace(/[^\d+]/g, '');
        validateField(phoneInput, phoneRegex, 'Введите корректный номер телефона (+7XXXXXXXXXX или 8XXXXXXXXXX)');
    });

    emailInput.addEventListener('input', function() {
        validateField(emailInput, emailRegex, 'Введите корректный email');
    });

    // Валидация перед отправкой формы
    checkoutButton.addEventListener('click', function(e) {
        e.preventDefault();
        
        let isValid = true;
        
        // Проверка обязательных полей
        if (!validateField(firstNameInput, nameRegex, 'Имя обязательно (2-50 букв)')) isValid = false;
        if (!validateField(lastNameInput, nameRegex, 'Фамилия обязательна (2-50 букв)')) isValid = false;
        if (!validateField(phoneInput, phoneRegex, 'Телефон обязателен (+7XXXXXXXXXX или 8XXXXXXXXXX)')) isValid = false;
        if (!validateField(emailInput, emailRegex, 'Email обязателен')) isValid = false;
        
        // Проверка необязательного поля (отчество)
        if (middleNameInput.value.trim() !== '' && 
            !validateField(middleNameInput, nameRegex, 'Отчество должно содержать только буквы (2-50 символов)')) {
            isValid = false;
        }

        if (isValid) {
            // Форма валидна, можно отправлять
            
            // document.querySelector('form').submit();
        } else {
            // Прокрутка к первому невалидному полю
            const firstError = document.querySelector('.error-message');
            if (firstError) {
                firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    });
    // Обработчики событий
    removeButtons.forEach(button => {
        button.addEventListener('click', function() {
            const itemId = this.dataset.id;
            removeFromCart(itemId);
        });
    });

    quantityButtons.forEach(button => {
        button.addEventListener('click', function(event) {
            const itemId = this.dataset.id;
            const action = this.dataset.action;
            updateQuantity(itemId, action, event.target);
        });
    });

    if (bonusInput) {
        bonusInput.addEventListener('change', calculateTotalPrice);
    }

    // Обработчики доставки
    pickupRadio.addEventListener('change', function() {
        if (this.checked) {
            pickupOptions.style.display = 'flex';
            courierOptions.style.display = 'none';
            deliveryAddress.style.display = 'none';
        }
    });

    courierRadio.addEventListener('change', function() {
        if (this.checked) {
            pickupOptions.style.display = 'none';
            courierOptions.style.display = 'flex';
            deliveryAddress.style.display = 'none';
        }
    });

    document.getElementById('courier-sdek').addEventListener('click', function() {
        deliveryAddress.style.display = 'flex';
    });

    document.getElementById('courier-post').addEventListener('click', function() {
        deliveryAddress.style.display = 'flex';
    });

    // Обработчики пунктов выдачи
    document.getElementById('pickup-sdek').addEventListener('change', function() {
        if (this.checked) {
            selectedPickupPoint = null;
            document.getElementById('selected-pickup-point').style.display = 'none';
            showMapModal();
            initPickupMap('sdek');
        }
    });

    document.getElementById('pickup-post').addEventListener('change', function() {
        if (this.checked) {
            selectedPickupPoint = null;
            document.getElementById('selected-pickup-point').style.display = 'none';
            showMapModal();
            initPickupMap('post');
        }
    });

    // Обработчик закрытия модального окна
    document.getElementById('closeMapModal').addEventListener('click', function() {
        document.getElementById('mapModal').style.display = 'none';
    });

    // Обработчик изменения города
    document.getElementById('city').addEventListener('change', function() {
        const pickupSdek = document.getElementById('pickup-sdek');
        const pickupPost = document.getElementById('pickup-post');

        if (pickupSdek.checked || pickupPost.checked) {
            const type = pickupSdek.checked ? 'sdek' : 'post';
            initPickupMap(type);
        }
    });

    // Обработка оформления заказа
    checkoutButton.addEventListener('click', checkoutHandler);
});

// Функции для работы с корзиной
function updateQuantity(itemId, action, element) {
    const quantityElement = document.getElementById(`quantity-${itemId}`);
    let quantity = parseInt(quantityElement.textContent);

    if (action === "increase") {
        quantity++;
    } else if (action === "decrease" && quantity > 1) {
        quantity--;
    }

    quantityElement.textContent = quantity;
    updateItemPrice(itemId, quantity);
    calculateTotalPrice();
}

function updateItemPrice(itemId, quantity) {
    const cartItem = document.getElementById(`cart-item-${itemId}`);
    if (cartItem) {
        const priceElement = cartItem.querySelector('.cart-item-price');
        const basePrice = parseFloat(priceElement.dataset.price);
        const totalPrice = basePrice * quantity;
        priceElement.textContent = `₽${totalPrice.toFixed(2)}`;
    }
}

function calculateTotalPrice() {
    let total = 0;
    document.querySelectorAll('.cart-item').forEach(item => {
        const priceElement = item.querySelector('.cart-item-price');
        const priceText = priceElement.textContent.replace('₽', '');
        const price = parseFloat(priceText);
        total += price;
    });

    let finalTotal = total;
    let bonusUsed = 0;

    const bonusInput = document.getElementById('bonus-input');
    const bonusBalance = parseFloat(document.getElementById('bonus-balance').textContent);

    if (bonusInput) {
        bonusUsed = parseInt(bonusInput.value);
        if (isNaN(bonusUsed)) {
            bonusUsed = 0;
            bonusInput.value = 0;
        }

        const maxBonusAllowed = Math.floor(total * 0.3); // Округляем вниз
bonusUsed = Math.min(bonusUsed, maxBonusAllowed, Math.floor(bonusBalance)); // Округляем баланс

        bonusInput.value = bonusUsed;
        finalTotal = Math.max(0, total - bonusUsed);
    }

    document.getElementById('total-price').textContent = total.toFixed(2);
    document.getElementById('final-price').textContent = finalTotal.toFixed(2);

    const bonusEarned = Math.floor(finalTotal * 0.1); // Уже есть округление
document.getElementById('bonus-earned').textContent = bonusEarned;
}

// Функции для работы с картой
function showMapModal() {
    document.getElementById('mapModal').style.display = 'block';
}

function initPickupMap(type) {
    const citySelect = document.getElementById('city');
    const selectedCity = citySelect.value;
    const defaultCoords = [55.76, 37.64];
    const centerCoords = cityCoordinates[selectedCity] || defaultCoords;

    if (!window.ymaps) {
        const script = document.createElement('script');
        script.src = 'https://api-maps.yandex.ru/2.1/?apikey=ВАШ_API_КЛЮЧ&lang=ru_RU';
        script.onload = function() {
            ymaps.ready(() => createMap(type, centerCoords));
        };
        document.head.appendChild(script);
    } else {
        ymaps.ready(() => createMap(type, centerCoords));
    }
}

function createMap(type, centerCoords) {
    const mapContainer = document.getElementById('pickupMap');

    if (pickupMap) {
        pickupMap.destroy();
    }

    pickupMap = new ymaps.Map(mapContainer, {
        center: centerCoords,
        zoom: 10
    });

    const points = getPickupPoints(type, document.getElementById('city').value);

    points.forEach(point => {
        const placemark = new ymaps.Placemark(
            [point.lat, point.lon],
            {
                hintContent: point.name,
                balloonContent: `
                    <strong>${point.name}</strong><br>
                    ${point.address}<br>
                    Часы работы: ${point.hours}
                    <br><br>
                    <button class="select-pickup-point" data-point='${JSON.stringify(point)}'>
                        Выбрать этот пункт
                    </button>
                `
            },
            {
                preset: 'islands#blueDotIcon'
            }
        );

        placemark.events.add('click', function() {
            selectedPickupPoint = point;
            updateSelectedPickupPointDisplay();
            document.getElementById('mapModal').style.display = 'none';
        });

        pickupMap.geoObjects.add(placemark);
    });

    if (points.length > 0) {
        pickupMap.setBounds(pickupMap.geoObjects.getBounds());
    }
}

function updateSelectedPickupPointDisplay() {
    if (selectedPickupPoint) {
        const pickupPointInfo = document.getElementById('pickup-point-info');
        const selectedPickupDiv = document.getElementById('selected-pickup-point');

        pickupPointInfo.innerHTML = `
            <strong>${selectedPickupPoint.name}</strong><br>
            Адрес: ${selectedPickupPoint.address}<br>
            Часы работы: ${selectedPickupPoint.hours}
        `;

        selectedPickupDiv.style.display = 'block';
    }
}

// Функция оформления заказа
function checkoutHandler() {
    // Проверка заполнения обязательных полей
    const requiredFields = [
        { element: document.getElementById('first_name'), name: 'Имя' },
        { element: document.getElementById('last_name'), name: 'Фамилия' },
        { element: document.getElementById('phone'), name: 'Телефон' },
        { element: document.getElementById('email'), name: 'Email' },
        { element: document.getElementById('city'), name: 'Город' }
    ];

    for (const field of requiredFields) {
        if (!field.element || !field.element.value.trim()) {
            alert(`Пожалуйста, заполните поле "${field.name}"`);
            if (field.element) field.element.focus();
            return;
        }
    }

    // Проверка способа доставки
    const deliveryElement = document.querySelector('input[name="delivery"]:checked');
    if (!deliveryElement) {
        alert('Пожалуйста, выберите способ доставки');
        return;
    }
    const delivery = deliveryElement.value;

    // Проверка пункта выдачи для самовывоза
    if (delivery === 'pickup' && !selectedPickupPoint) {
        alert('Пожалуйста, выберите пункт выдачи на карте');
        return;
    }

    // Проверка адреса для курьерской доставки
    let delivery_address = null;
    if (delivery === 'courier') {
        const addressFields = [
            { element: document.getElementById('street'), name: 'Улица' },
            { element: document.getElementById('house'), name: 'Дом' },
            { element: document.getElementById('postal-code'), name: 'Почтовый индекс' }
        ];

        for (const field of addressFields) {
            if (!field.element || !field.element.value.trim()) {
                alert(`Пожалуйста, заполните поле "${field.name}" для адреса доставки`);
                if (field.element) field.element.focus();
                return;
            }
        }

        const street = document.getElementById('street').value;
        const house = document.getElementById('house').value;
        const apartment = document.getElementById('apartment').value || '';
        const postalCode = document.getElementById('postal-code').value;
        delivery_address = `${street}, ${house}, ${apartment ? apartment + ',' : ''} ${postalCode}`;
    } else if (delivery === 'pickup' && selectedPickupPoint) {
        delivery_address = selectedPickupPoint.address;
    }

    // Проверка способа оплаты
    const paymentElement = document.querySelector('input[name="payment"]:checked');
    if (!paymentElement) {
        alert('Пожалуйста, выберите способ оплаты');
        return;
    }
    const payment = paymentElement.value;

    // Сбор данных о товарах
    const cartItems = [];
    document.querySelectorAll('.cart-item').forEach(item => {
        const itemId = item.dataset.id;
        const quantity = parseInt(item.querySelector('.quantity').textContent);
        cartItems.push({
            id: itemId,
            quantity: quantity
        });
    });

    if (cartItems.length === 0) {
        alert('Ваша корзина пуста');
        return;
    }

    // Получение данных о бонусах
    const bonusInput = document.getElementById('bonus-input');
    let bonusUsed = 0;
    if (bonusInput) {
        bonusUsed = parseInt(bonusInput.value) || 0;
    }

    const finalPrice = parseFloat(document.getElementById('final-price').textContent);

    // Подготовка данных для отправки
    const formData = new FormData();
    formData.append('name', document.getElementById('first_name').value);
    formData.append('last_name', document.getElementById('last_name').value);
    formData.append('middle_name', document.getElementById('middle_name').value || '');
    formData.append('city', document.getElementById('city').value);
    formData.append('phone', document.getElementById('phone').value);
    formData.append('email', document.getElementById('email').value);
    formData.append('delivery', delivery);
    formData.append('delivery_address', delivery_address || '');
    formData.append('payment', payment);
    formData.append('cart_items', JSON.stringify(cartItems));
    formData.append('bonusUsed', bonusUsed);
    formData.append('finalPrice', finalPrice);

    // Отправка данных
    fetch('process_order.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Ошибка сети');
        }
        return response.text().then(text => {
            try {
                // Удаляем возможные HTML-ошибки перед JSON
                const cleanText = text.replace(/^.*?(\{.*\}).*?$/s, '$1');
                return JSON.parse(cleanText);
            } catch (err) {
                console.error('Ошибка парсинга JSON:', text);
                throw new Error('Неверный формат ответа сервера');
            }
        });
    })
    .then(data => {
        if (data.success) {
            if (data.redirect) {
                window.location.href = data.redirect;
            } else {
                window.location.href = 'cart.php?order_success=1';
            }
        } else {
            alert(data.message || 'Произошла ошибка при оформлении заказа');
        }
    })
    .catch(error => {
        console.error('Ошибка при оформлении заказа:', error);
        alert('Произошла ошибка при оформлении заказа. Пожалуйста, попробуйте еще раз.');
    });
}

// Вспомогательные функции
function removeFromCart(itemId) {
    fetch('remove_from_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `mangaId=${itemId}`
    })
    .then(response => response.json())
    .then(data => {
        alert(data.message);
        if (data.success) {
            location.reload();
        }
    })
    .catch(error => console.error('Ошибка при удалении товара:', error));
}

function getPickupPoints(type, city) {
    if (city === 'Москва') {
        if (type === 'sdek') {
            return [
                {
                    name: 'Пункт выдачи СДЭК Москва 1',
                    address: 'г. Москва, ул. Тверская, д. 10',
                    hours: '09:00-20:00 (пн-пт), 10:00-18:00 (сб)',
                    lat: 55.76,
                    lon: 37.61
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 2',
                    address: 'г. Москва, ул. Арбат, д. 25',
                    hours: '10:00-19:00 (ежедневно)',
                    lat: 55.75,
                    lon: 37.59
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 3',
                    address: 'г. Москва, пр. Ленинский, д. 32',
                    hours: '09:00-21:00 (пн-пт)',
                    lat: 55.70,
                    lon: 37.58
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 4',
                    address: 'г. Москва, ул. Новый Арбат, д. 15',
                    hours: '10:00-20:00 (ежедневно)',
                    lat: 55.75,
                    lon: 37.58
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 5',
                    address: 'г. Москва, ул. Кутузовский пр-т, д. 48',
                    hours: '09:00-20:00 (пн-сб)',
                    lat: 55.74,
                    lon: 37.53
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 6',
                    address: 'г. Москва, ул. Профсоюзная, д. 56',
                    hours: '10:00-19:00 (пн-пт)',
                    lat: 55.68,
                    lon: 37.56
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 7',
                    address: 'г. Москва, ул. Ленинградский пр-т, д. 62',
                    hours: '09:00-21:00 (ежедневно)',
                    lat: 55.79,
                    lon: 37.55
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 8',
                    address: 'г. Москва, ул. Дмитровское ш., д. 73',
                    hours: '10:00-20:00 (пн-пт)',
                    lat: 55.87,
                    lon: 37.56
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 9',
                    address: 'г. Москва, ул. Щелковское ш., д. 75',
                    hours: '09:00-19:00 (пн-сб)',
                    lat: 55.81,
                    lon: 37.80
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 10',
                    address: 'г. Москва, ул. Варшавское ш., д. 125',
                    hours: '10:00-18:00 (пн-пт)',
                    lat: 55.61,
                    lon: 37.62
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 11',
                    address: 'г. Москва, ул. Мичуринский пр-т, д. 18',
                    hours: '09:00-20:00 (ежедневно)',
                    lat: 55.70,
                    lon: 37.48
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 12',
                    address: 'г. Москва, ул. Рязанский пр-т, д. 30',
                    hours: '10:00-19:00 (пн-пт)',
                    lat: 55.73,
                    lon: 37.79
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 13',
                    address: 'г. Москва, ул. Шаболовка, д. 34',
                    hours: '09:00-21:00 (пн-сб)',
                    lat: 55.72,
                    lon: 37.61
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 14',
                    address: 'г. Москва, ул. Большая Дорогомиловская, д. 5',
                    hours: '10:00-20:00 (ежедневно)',
                    lat: 55.74,
                    lon: 37.53
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 15',
                    address: 'г. Москва, ул. Маршала Жукова, д. 59',
                    hours: '09:00-19:00 (пн-пт)',
                    lat: 55.77,
                    lon: 37.45
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 16',
                    address: 'г. Москва, ул. Авиамоторная, д. 10',
                    hours: '10:00-18:00 (пн-сб)',
                    lat: 55.75,
                    lon: 37.72
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 17',
                    address: 'г. Москва, ул. Стромынка, д. 19',
                    hours: '09:00-21:00 (ежедневно)',
                    lat: 55.79,
                    lon: 37.71
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 18',
                    address: 'г. Москва, ул. Большая Семёновская, д. 40',
                    hours: '10:00-20:00 (пн-пт)',
                    lat: 55.78,
                    lon: 37.72
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 19',
                    address: 'г. Москва, ул. Преображенская пл., д. 8',
                    hours: '09:00-19:00 (пн-сб)',
                    lat: 55.80,
                    lon: 37.71
                },
                {
                    name: 'Пункт выдачи СДЭК Москва 20',
                    address: 'г. Москва, ул. Борисовские Пруды, д. 26',
                    hours: '10:00-18:00 (ежедневно)',
                    lat: 55.63,
                    lon: 37.72
                }
            ];
        } else if (type === 'post') {
            return [
                {
                    name: 'Отделение Почты России Москва №123',
                    address: 'г. Москва, ул. Тверская, д. 7',
                    hours: '08:00-20:00 (пн-пт), 09:00-18:00 (сб)',
                    lat: 55.76,
                    lon: 37.61
                },
                {
                    name: 'Отделение Почты России Москва №124',
                    address: 'г. Москва, ул. Новый Арбат, д. 20',
                    hours: '08:30-20:30 (пн-пт), 09:00-17:00 (сб)',
                    lat: 55.75,
                    lon: 37.58
                },
                {
                    name: 'Отделение Почты России Москва №125',
                    address: 'г. Москва, ул. Ленинский пр-т, д. 90',
                    hours: '08:00-21:00 (ежедневно)',
                    lat: 55.70,
                    lon: 37.58
                },
                {
                    name: 'Отделение Почты России Москва №126',
                    address: 'г. Москва, ул. Профсоюзная, д. 102',
                    hours: '08:00-20:00 (пн-пт)',
                    lat: 55.68,
                    lon: 37.56
                },
                {
                    name: 'Отделение Почты России Москва №127',
                    address: 'г. Москва, ул. Кутузовский пр-т, д. 57',
                    hours: '08:30-20:30 (пн-сб)',
                    lat: 55.74,
                    lon: 37.53
                },
                {
                    name: 'Отделение Почты России Москва №128',
                    address: 'г. Москва, ул. Дмитровское ш., д. 85',
                    hours: '08:00-21:00 (пн-пт)',
                    lat: 55.87,
                    lon: 37.56
                },
                {
                    name: 'Отделение Почты России Москва №129',
                    address: 'г. Москва, ул. Щелковское ш., д. 100',
                    hours: '08:30-20:30 (ежедневно)',
                    lat: 55.81,
                    lon: 37.80
                },
                {
                    name: 'Отделение Почты России Москва №130',
                    address: 'г. Москва, ул. Варшавское ш., д. 150',
                    hours: '08:00-20:00 (пн-пт)',
                    lat: 55.61,
                    lon: 37.62
                },
                {
                    name: 'Отделение Почты России Москва №131',
                    address: 'г. Москва, ул. Мичуринский пр-т, д. 25',
                    hours: '08:30-20:30 (пн-сб)',
                    lat: 55.70,
                    lon: 37.48
                },
                {
                    name: 'Отделение Почты России Москва №132',
                    address: 'г. Москва, ул. Рязанский пр-т, д. 45',
                    hours: '08:00-21:00 (ежедневно)',
                    lat: 55.73,
                    lon: 37.79
                },
                {
                    name: 'Отделение Почты России Москва №133',
                    address: 'г. Москва, ул. Шаболовка, д. 50',
                    hours: '08:00-20:00 (пн-пт)',
                    lat: 55.72,
                    lon: 37.61
                },
                {
                    name: 'Отделение Почты России Москва №134',
                    address: 'г. Москва, ул. Большая Дорогомиловская, д. 10',
                    hours: '08:30-20:30 (пн-сб)',
                    lat: 55.74,
                    lon: 37.53
                },
                {
                    name: 'Отделение Почты России Москва №135',
                    address: 'г. Москва, ул. Маршала Жукова, д. 75',
                    hours: '08:00-21:00 (ежедневно)',
                    lat: 55.77,
                    lon: 37.45
                },
                {
                    name: 'Отделение Почты России Москва №136',
                    address: 'г. Москва, ул. Авиамоторная, д. 20',
                    hours: '08:00-20:00 (пн-пт)',
                    lat: 55.75,
                    lon: 37.72
                },
                {
                    name: 'Отделение Почты России Москва №137',
                    address: 'г. Москва, ул. Стромынка, д. 25',
                    hours: '08:30-20:30 (пн-сб)',
                    lat: 55.79,
                    lon: 37.71
                },
                {
                    name: 'Отделение Почты России Москва №138',
                    address: 'г. Москва, ул. Большая Семёновская, д. 50',
                    hours: '08:00-21:00 (ежедневно)',
                    lat: 55.78,
                    lon: 37.72
                },
                {
                    name: 'Отделение Почты России Москва №139',
                    address: 'г. Москва, ул. Преображенская пл., д. 15',
                    hours: '08:00-20:00 (пн-пт)',
                    lat: 55.80,
                    lon: 37.71
                },
                {
                    name: 'Отделение Почты России Москва №140',
                    address: 'г. Москва, ул. Борисовские Пруды, д. 30',
                    hours: '08:30-20:30 (пн-сб)',
                    lat: 55.63,
                    lon: 37.72
                },
                {
                    name: 'Отделение Почты России Москва №141',
                    address: 'г. Москва, ул. Ленинские горы, д. 1',
                    hours: '08:00-21:00 (ежедневно)',
                    lat: 55.70,
                    lon: 37.53
                },
                {
                    name: 'Отделение Почты России Москва №142',
                    address: 'г. Москва, ул. Крымский Вал, д. 10',
                    hours: '08:00-20:00 (пн-пт)',
                    lat: 55.73,
                    lon: 37.60
                }
            ];
        }
    } else if (city === 'Санкт-Петербург') {
        if (type === 'sdek') {
            return [
                {
                    name: 'Пункт выдачи СДЭК СПб 1',
                    address: 'г. Санкт-Петербург, Невский пр., д. 100',
                    hours: '09:00-20:00 (пн-пт)',
                    lat: 59.93,
                    lon: 30.32
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 2',
                    address: 'г. Санкт-Петербург, ул. Литейный пр., д. 55',
                    hours: '10:00-19:00 (ежедневно)',
                    lat: 59.94,
                    lon: 30.35
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 3',
                    address: 'г. Санкт-Петербург, ул. Марата, д. 25',
                    hours: '09:00-21:00 (пн-сб)',
                    lat: 59.92,
                    lon: 30.34
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 4',
                    address: 'г. Санкт-Петербург, ул. Гороховая, д. 40',
                    hours: '10:00-20:00 (пн-пт)',
                    lat: 59.93,
                    lon: 30.31
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 5',
                    address: 'г. Санкт-Петербург, ул. Садовая, д. 15',
                    hours: '09:00-19:00 (ежедневно)',
                    lat: 59.93,
                    lon: 30.30
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 6',
                    address: 'г. Санкт-Петербург, ул. Большая Морская, д. 20',
                    hours: '10:00-18:00 (пн-пт)',
                    lat: 59.94,
                    lon: 30.31
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 7',
                    address: 'г. Санкт-Петербург, ул. Вознесенский пр., д. 30',
                    hours: '09:00-20:00 (пн-сб)',
                    lat: 59.92,
                    lon: 30.30
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 8',
                    address: 'г. Санкт-Петербург, ул. Московский пр., д. 100',
                    hours: '10:00-19:00 (ежедневно)',
                    lat: 59.91,
                    lon: 30.32
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 9',
                    address: 'г. Санкт-Петербург, ул. Ленинский пр., д. 150',
                    hours: '09:00-21:00 (пн-пт)',
                    lat: 59.85,
                    lon: 30.28
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 10',
                    address: 'г. Санкт-Петербург, ул. Просвещения, д. 50',
                    hours: '10:00-20:00 (пн-сб)',
                    lat: 60.03,
                    lon: 30.37
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 11',
                    address: 'г. Санкт-Петербург, ул. Комсомола, д. 25',
                    hours: '09:00-19:00 (ежедневно)',
                    lat: 59.96,
                    lon: 30.35
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 12',
                    address: 'г. Санкт-Петербург, ул. Гражданский пр., д. 70',
                    hours: '10:00-18:00 (пн-пт)',
                    lat: 60.01,
                    lon: 30.39
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 13',
                    address: 'г. Санкт-Петербург, ул. Партизанская, д. 10',
                    hours: '09:00-20:00 (пн-сб)',
                    lat: 59.98,
                    lon: 30.25
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 14',
                    address: 'г. Санкт-Петербург, ул. Коллонтай, д. 20',
                    hours: '10:00-19:00 (ежедневно)',
                    lat: 59.93,
                    lon: 30.45
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 15',
                    address: 'г. Санкт-Петербург, ул. Бухарестская, д. 30',
                    hours: '09:00-21:00 (пн-пт)',
                    lat: 59.86,
                    lon: 30.38
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 16',
                    address: 'г. Санкт-Петербург, ул. Салова, д. 40',
                    hours: '10:00-20:00 (пн-сб)',
                    lat: 59.88,
                    lon: 30.37
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 17',
                    address: 'г. Санкт-Петербург, ул. Белы Куна, д. 5',
                    hours: '09:00-19:00 (ежедневно)',
                    lat: 59.84,
                    lon: 30.40
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 18',
                    address: 'г. Санкт-Петербург, ул. Фучика, д. 15',
                    hours: '10:00-18:00 (пн-пт)',
                    lat: 59.89,
                    lon: 30.36
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 19',
                    address: 'г. Санкт-Петербург, ул. Типанова, д. 25',
                    hours: '09:00-20:00 (пн-сб)',
                    lat: 59.85,
                    lon: 30.35
                },
                {
                    name: 'Пункт выдачи СДЭК СПб 20',
                    address: 'г. Санкт-Петербург, ул. Кузнецовская, д. 30',
                    hours: '10:00-19:00 (ежедневно)',
                    lat: 59.90,
                    lon: 30.34
                }
            ];
        } else if (type === 'post') {
            return [
                {
                    name: 'Отделение Почты России СПб №456',
                    address: 'г. Санкт-Петербург, Невский пр., д. 120',
                    hours: '08:00-21:00 (ежедневно)',
                    lat: 59.93,
                    lon: 30.32
                },
                {
                    name: 'Отделение Почты России СПб №457',
                    address: 'г. Санкт-Петербург, ул. Литейный пр., д. 60',
                    hours: '08:30-20:30 (пн-пт), 09:00-17:00 (сб)',
                    lat: 59.94,
                    lon: 30.35
                },
                {
                    name: 'Отделение Почты России СПб №458',
                    address: 'г. Санкт-Петербург, ул. Марата, д. 30',
                    hours: '08:00-20:00 (пн-сб)',
                    lat: 59.92,
                    lon: 30.34
                },
                {
                    name: 'Отделение Почты России СПб №459',
                    address: 'г. Санкт-Петербург, ул. Гороховая, д. 45',
                    hours: '08:30-20:30 (ежедневно)',
                    lat: 59.93,
                    lon: 30.31
                },
                {
                    name: 'Отделение Почты России СПб №460',
                    address: 'г. Санкт-Петербург, ул. Садовая, д. 20',
                    hours: '08:00-21:00 (пн-пт)',
                    lat: 59.93,
                    lon: 30.30
                },
                {
                    name: 'Отделение Почты России СПб №461',
                    address: 'г. Санкт-Петербург, ул. Большая Морская, д. 25',
                    hours: '08:30-20:30 (пн-сб)',
                    lat: 59.94,
                    lon: 30.31
                },
                {
                    name: 'Отделение Почты России СПб №462',
                    address: 'г. Санкт-Петербург, ул. Вознесенский пр., д. 35',
                    hours: '08:00-20:00 (ежедневно)',
                    lat: 59.92,
                    lon: 30.30
                },
                {
                    name: 'Отделение Почты России СПб №463',
                    address: 'г. Санкт-Петербург, ул. Московский пр., д. 110',
                    hours: '08:30-20:30 (пн-пт)',
                    lat: 59.91,
                    lon: 30.32
                },
                {
                    name: 'Отделение Почты России СПб №464',
                    address: 'г. Санкт-Петербург, ул. Ленинский пр., д. 160',
                    hours: '08:00-21:00 (пн-сб)',
                    lat: 59.85,
                    lon: 30.28
                },
                {
                    name: 'Отделение Почты России СПб №465',
                    address: 'г. Санкт-Петербург, ул. Просвещения, д. 55',
                    hours: '08:30-20:30 (ежедневно)',
                    lat: 60.03,
                    lon: 30.37
                },
                {
                    name: 'Отделение Почты России СПб №466',
                    address: 'г. Санкт-Петербург, ул. Комсомола, д. 30',
                    hours: '08:00-20:00 (пн-пт)',
                    lat: 59.96,
                    lon: 30.35
                },
                {
                    name: 'Отделение Почты России СПб №467',
                    address: 'г. Санкт-Петербург, ул. Гражданский пр., д. 75',
                    hours: '08:30-20:30 (пн-сб)',
                    lat: 60.01,
                    lon: 30.39
                },
                {
                    name: 'Отделение Почты России СПб №468',
                    address: 'г. Санкт-Петербург, ул. Партизанская, д. 15',
                    hours: '08:00-21:00 (ежедневно)',
                    lat: 59.98,
                    lon: 30.25
                },
                {
                    name: 'Отделение Почты России СПб №469',
                    address: 'г. Санкт-Петербург, ул. Коллонтай, д. 25',
                    hours: '08:30-20:30 (пн-пт)',
                    lat: 59.93,
                    lon: 30.45
                },
                {
                    name: 'Отделение Почты России СПб №470',
                    address: 'г. Санкт-Петербург, ул. Бухарестская, д. 35',
                    hours: '08:00-20:00 (пн-сб)',
                    lat: 59.86,
                    lon: 30.38
                },
                {
                    name: 'Отделение Почты России СПб №471',
                    address: 'г. Санкт-Петербург, ул. Салова, д. 45',
                    hours: '08:30-20:30 (ежедневно)',
                    lat: 59.88,
                    lon: 30.37
                },
                {
                    name: 'Отделение Почты России СПб №472',
                    address: 'г. Санкт-Петербург, ул. Белы Куна, д. 10',
                    hours: '08:00-21:00 (пн-пт)',
                    lat: 59.84,
                    lon: 30.40
                },
                {
                    name: 'Отделение Почты России СПб №473',
                    address: 'г. Санкт-Петербург, ул. Фучика, д. 20',
                    hours: '08:30-20:30 (пн-сб)',
                    lat: 59.89,
                    lon: 30.36
                },
                {
                    name: 'Отделение Почты России СПб №474',
                    address: 'г. Санкт-Петербург, ул. Типанова, д. 30',
                    hours: '08:00-20:00 (ежедневно)',
                    lat: 59.85,
                    lon: 30.35
                },
                {
                    name: 'Отделение Почты России СПб №475',
                    address: 'г. Санкт-Петербург, ул. Кузнецовская, д. 35',
                    hours: '08:30-20:30 (пн-пт)',
                    lat: 59.90,
                    lon: 30.34
                }
            ];
        }
    }    if (city === 'Ростов') {
        if (type === 'sdek') {
            return [
                {
                    name: 'Пункт выдачи СДЭК Ростов Центральный',
                    address: 'г. Ростов-на-Дону, ул. Большая Садовая, 115',
                    hours: '09:00-20:00 (пн-пт), 10:00-17:00 (сб)',
                    lat: 47.222,
                    lon: 39.713
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов ЖД Вокзал',
                    address: 'г. Ростов-на-Дону, пр. Сиверса, 1',
                    hours: '08:00-21:00 (ежедневно)',
                    lat: 47.218,
                    lon: 39.692
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Западный',
                    address: 'г. Ростов-на-Дону, ул. Таганрогская, 112/2',
                    hours: '09:00-19:00 (пн-сб)',
                    lat: 47.235,
                    lon: 39.682
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Северный',
                    address: 'г. Ростов-на-Дону, пр. Космонавтов, 2/2',
                    hours: '10:00-20:00 (пн-пт)',
                    lat: 47.258,
                    lon: 39.720
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Восточный',
                    address: 'г. Ростов-на-Дону, ул. Волкова, 33',
                    hours: '09:00-18:00 (пн-пт), 10:00-15:00 (сб)',
                    lat: 47.240,
                    lon: 39.750
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Южный',
                    address: 'г. Ростов-на-Дону, ул. 339 Стрелковой Дивизии, 17',
                    hours: '10:00-19:00 (ежедневно)',
                    lat: 47.198,
                    lon: 39.723
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Левенцовка',
                    address: 'г. Ростов-на-Дону, ул. Лелюшенко, 15',
                    hours: '09:00-20:00 (пн-пт)',
                    lat: 47.227,
                    lon: 39.653
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Темерник',
                    address: 'г. Ростов-на-Дону, ул. Шеболдаева, 4',
                    hours: '10:00-18:00 (пн-сб)',
                    lat: 47.232,
                    lon: 39.703
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Нахичевань',
                    address: 'г. Ростов-на-Дону, пл. Толстого, 8',
                    hours: '09:00-19:00 (ежедневно)',
                    lat: 47.228,
                    lon: 39.742
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Заречный',
                    address: 'г. Ростов-на-Дону, ул. Таганрогская, 132',
                    hours: '10:00-20:00 (пн-пт)',
                    lat: 47.238,
                    lon: 39.678
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Аэропорт',
                    address: 'г. Ростов-на-Дону, пр. Шолохова, 270',
                    hours: '08:00-21:00 (ежедневно)',
                    lat: 47.258,
                    lon: 39.758
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Сельмаш',
                    address: 'г. Ростов-на-Дону, пр. Сельмаш, 3',
                    hours: '09:00-19:00 (пн-сб)',
                    lat: 47.273,
                    lon: 39.712
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов ЗЖМ',
                    address: 'г. Ростов-на-Дону, ул. Малиновского, 33',
                    hours: '10:00-18:00 (пн-пт)',
                    lat: 47.203,
                    lon: 39.668
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Северный-2',
                    address: 'г. Ростов-на-Дону, ул. Ларина, 19',
                    hours: '09:00-20:00 (ежедневно)',
                    lat: 47.267,
                    lon: 39.732
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Центральный рынок',
                    address: 'г. Ростов-на-Дону, ул. Станиславского, 54',
                    hours: '08:00-20:00 (пн-сб)',
                    lat: 47.225,
                    lon: 39.717
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Западный-2',
                    address: 'г. Ростов-на-Дону, ул. 2-я Краснодарская, 145',
                    hours: '10:00-19:00 (пн-пт)',
                    lat: 47.242,
                    lon: 39.665
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Восточный-2',
                    address: 'г. Ростов-на-Дону, ул. Вавилова, 65',
                    hours: '09:00-18:00 (ежедневно)',
                    lat: 47.248,
                    lon: 39.768
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Южный-2',
                    address: 'г. Ростов-на-Дону, ул. Еременко, 58/3',
                    hours: '10:00-20:00 (пн-сб)',
                    lat: 47.190,
                    lon: 39.742
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Левенцовка-2',
                    address: 'г. Ростов-на-Дону, пр. Стачки, 231',
                    hours: '09:00-19:00 (пн-пт)',
                    lat: 47.220,
                    lon: 39.638
                },
                {
                    name: 'Пункт выдачи СДЭК Ростов Нахичевань-2',
                    address: 'г. Ростов-на-Дону, ул. Береговая, 29',
                    hours: '10:00-18:00 (ежедневно)',
                    lat: 47.233,
                    lon: 39.752
                }
            ];
        } else if (type === 'post') {
            return [
                {
                    name: 'Отделение Почты России №344000',
                    address: 'г. Ростов-на-Дону, ул. Большая Садовая, 68',
                    hours: '08:00-20:00 (пн-пт), 09:00-18:00 (сб)',
                    lat: 47.222,
                    lon: 39.713
                },
                {
                    name: 'Отделение Почты России №344002',
                    address: 'г. Ростов-на-Дону, пр. Ворошиловский, 55',
                    hours: '08:30-20:30 (ежедневно)',
                    lat: 47.231,
                    lon: 39.723
                },
                {
                    name: 'Отделение Почты России №344004',
                    address: 'г. Ростов-на-Дону, ул. Пушкинская, 140',
                    hours: '08:00-20:00 (пн-сб)',
                    lat: 47.228,
                    lon: 39.742
                },
                {
                    name: 'Отделение Почты России №344006',
                    address: 'г. Ростов-на-Дону, пр. Стачки, 104',
                    hours: '08:30-20:30 (пн-пт)',
                    lat: 47.240,
                    lon: 39.710
                },
                {
                    name: 'Отделение Почты России №344008',
                    address: 'г. Ростов-на-Дону, ул. Социалистическая, 74',
                    hours: '08:00-21:00 (ежедневно)',
                    lat: 47.225,
                    lon: 39.705
                },
                {
                    name: 'Отделение Почты России №344010',
                    address: 'г. Ростов-на-Дону, пр. Ленина, 57',
                    hours: '08:30-20:30 (пн-сб)',
                    lat: 47.235,
                    lon: 39.735
                },
                {
                    name: 'Отделение Почты России №344012',
                    address: 'г. Ростов-на-Дону, ул. Красноармейская, 112',
                    hours: '08:00-20:00 (пн-пт)',
                    lat: 47.230,
                    lon: 39.715
                },
                {
                    name: 'Отделение Почты России №344014',
                    address: 'г. Ростов-на-Дону, пр. Сельмаш, 15',
                    hours: '08:30-20:30 (ежедневно)',
                    lat: 47.273,
                    lon: 39.712
                },
                {
                    name: 'Отделение Почты России №344016',
                    address: 'г. Ростов-на-Дону, ул. Малиновского, 40',
                    hours: '08:00-20:00 (пн-сб)',
                    lat: 47.203,
                    lon: 39.668
                },
                {
                    name: 'Отделение Почты России №344018',
                    address: 'г. Ростов-на-Дону, пр. Космонавтов, 32',
                    hours: '08:30-20:30 (пн-пт)',
                    lat: 47.258,
                    lon: 39.720
                },
                {
                    name: 'Отделение Почты России №344020',
                    address: 'г. Ростов-на-Дону, ул. Таганрогская, 122',
                    hours: '08:00-21:00 (ежедневно)',
                    lat: 47.235,
                    lon: 39.682
                },
                {
                    name: 'Отделение Почты России №344022',
                    address: 'г. Ростов-на-Дону, ул. Волкова, 45',
                    hours: '08:30-20:30 (пн-сб)',
                    lat: 47.240,
                    lon: 39.750
                },
                {
                    name: 'Отделение Почты России №344024',
                    address: 'г. Ростов-на-Дону, ул. 339 Стрелковой Дивизии, 25',
                    hours: '08:00-20:00 (пн-пт)',
                    lat: 47.198,
                    lon: 39.723
                },
                {
                    name: 'Отделение Почты России №344026',
                    address: 'г. Ростов-на-Дону, ул. Лелюшенко, 20',
                    hours: '08:30-20:30 (ежедневно)',
                    lat: 47.227,
                    lon: 39.653
                },
                {
                    name: 'Отделение Почты России №344028',
                    address: 'г. Ростов-на-Дону, ул. Шеболдаева, 10',
                    hours: '08:00-20:00 (пн-сб)',
                    lat: 47.232,
                    lon: 39.703
                },
                {
                    name: 'Отделение Почты России №344030',
                    address: 'г. Ростов-на-Дону, пл. Толстого, 15',
                    hours: '08:30-20:30 (пн-пт)',
                    lat: 47.228,
                    lon: 39.742
                },
                {
                    name: 'Отделение Почты России №344032',
                    address: 'г. Ростов-на-Дону, ул. Таганрогская, 140',
                    hours: '08:00-21:00 (ежедневно)',
                    lat: 47.238,
                    lon: 39.678
                },
                {
                    name: 'Отделение Почты России №344034',
                    address: 'г. Ростов-на-Дону, пр. Шолохова, 280',
                    hours: '08:30-20:30 (пн-сб)',
                    lat: 47.258,
                    lon: 39.758
                },
                {
                    name: 'Отделение Почты России №344036',
                    address: 'г. Ростов-на-Дону, ул. Ларина, 25',
                    hours: '08:00-20:00 (пн-пт)',
                    lat: 47.267,
                    lon: 39.732
                },
                {
                    name: 'Отделение Почты России №344038',
                    address: 'г. Ростов-на-Дону, ул. Станиславского, 60',
                    hours: '08:30-20:30 (ежедневно)',
                    lat: 47.225,
                    lon: 39.717
                }
            ];
        }
    }
 
    return points[city]?.[type] || [];
}