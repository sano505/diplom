document.addEventListener("DOMContentLoaded", function() {
    const mangaContainer = document.getElementById('mangaContainer');
    const priceMinInput = document.getElementById('priceMin');
    const priceMaxInput = document.getElementById('priceMax');
    const typeCheckboxes = document.querySelectorAll('.type-filter input[type="checkbox"]');
    const publisherCheckboxes = document.querySelectorAll('.publisher-filter input[type="checkbox"]');
    const resetFiltersButton = document.getElementById('resetFilters');

    // Функция для добавления товара в корзину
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
            alert(data.message);
        })
        .catch(error => console.error('Ошибка при добавлении товара:', error));
    }

    // Функция для назначения обработчиков событий карточкам
    function attachCardEventListeners(card) {
        // Клик на карточке -> переход на страницу товара
        card.addEventListener('click', function() {
            const mangaId = this.dataset.mangaId;
            window.location.href = `product.php?id=${mangaId}`;
        });

        // Клик на кнопке "Купить"
        const buyButton = card.querySelector('.buy-button');
        if (buyButton) {
            buyButton.addEventListener('click', function(event) {
                event.stopPropagation(); // Остановить всплытие, чтобы не сработал клик по карточке
                const mangaId = this.dataset.id;
                addToCart(mangaId);
            });
        }
    }

    // Функция для создания карточки товара
    function createMangaCard(manga) {
        const mangaCard = document.createElement('div');
        mangaCard.className = 'manga-card';
        mangaCard.dataset.mangaId = manga.id; // Важно: устанавливаем data-manga-id
        mangaCard.innerHTML = `
        <img src="img/${manga.img}" alt="${manga.name}">
            <h4>${manga.name}</h4>
            <div style="display: flex; justify-content: space-between; align-items: center;">
            <p>Цена: ${manga.price} ₽</p>
            <button class="buy-button" data-id="${manga.id}">Купить</button>
            </div>
        `;
        attachCardEventListeners(mangaCard); // Назначаем обработчики событий сразу при создании
        return mangaCard;
    }

    // Функция для получения и отображения отфильтрованных товаров
    function fetchFilteredManga() {
        const priceMin = priceMinInput.value;
        const priceMax = priceMaxInput.value;
        const types = Array.from(typeCheckboxes)
            .filter(cb => cb.checked)
            .map(cb => cb.value)
            .join(',');
        const publishers = Array.from(publisherCheckboxes)
            .filter(cb => cb.checked)
            .map(cb => cb.value)
            .join(',');

            let url = `fetch_manga.php?`; //  Замените на ваш URL
            if (priceMin) url += `priceMin=${encodeURIComponent(priceMin)}&`;
            if (priceMax) url += `priceMax=${encodeURIComponent(priceMax)}&`;
            if (types) url += `types=${encodeURIComponent(types)}&`;
            if (publishers) url += `publishers=${encodeURIComponent(publishers)}&`;

        fetch(url)
        .then(response => response.json())
        .then(data => {
            mangaContainer.innerHTML = ''; // Очищаем контейнер

            if (data && data.success && data.mangaList && data.mangaList.length > 0) {
                data.mangaList.forEach(manga => {
                    const card = createMangaCard(manga); // Создаем карточку
                    mangaContainer.appendChild(card);       // Добавляем в контейнер
                });
            } else {
                mangaContainer.innerHTML = '<p>Товары не найдены.</p>';
            }
        })
        .catch(error => console.error('Ошибка при получении данных:', error));
}

    // Назначение обработчиков событий фильтрам
    priceMinInput.addEventListener('change', fetchFilteredManga);
    priceMaxInput.addEventListener('change', fetchFilteredManga);
    typeCheckboxes.forEach(cb => cb.addEventListener('change', fetchFilteredManga));
    publisherCheckboxes.forEach(cb => cb.addEventListener('change', fetchFilteredManga));

    // Сброс фильтров
    resetFiltersButton.addEventListener('click', () => {
        priceMinInput.value = '';
        priceMaxInput.value = '';
        typeCheckboxes.forEach(cb => cb.checked = false);
        publisherCheckboxes.forEach(cb => cb.checked = false);
        fetchFilteredManga(); // Обновляем товары
    });

    // Первоначальная загрузка товаров
    fetchFilteredManga();
});