document.addEventListener('DOMContentLoaded', function() {
    const pickupSdekRadio = document.getElementById('pickup-sdek-radio'); // Получаем radio button
    const deliveryAddress = document.getElementById('delivery-address');
    const mapContainer = document.getElementById('map-container');

    pickupSdekRadio.addEventListener('change', function() { // Слушаем событие change на radio button
        if (this.checked) {
            deliveryAddress.style.display = 'flex';
            mapContainer.style.display = 'block';
            initMap();
        } else {
            mapContainer.style.display = 'none'; // Скрываем карту, если переключатель не выбран
        }
    });

    function initMap() {
        ymaps.ready(function() {
            var myMap = new ymaps.Map("map", {
                center: [55.76, 37.64],
                zoom: 10
            });

            var sdekOffices = [
                { coords: [55.75, 37.62], address: "Москва, ул. Тверская, д. 10" },
                { coords: [55.77, 37.65], address: "Москва, ул. Арбат, д. 20" }
            ];

            function addSdekOffice(coords, address) {
                var myPlacemark = new ymaps.Placemark(coords, {
                    hintContent: address,
                    balloonContent: address
                });
                myMap.geoObjects.add(myPlacemark);
            }

            sdekOffices.forEach(function(office) {
                addSdekOffice(office.coords, office.address);
            });
        });
    }
});