<?php

require_once 'connect_pdo.php';

$favorites_count = 0;
$cart_count = 0;

// Инициализация корзины
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}



if (isset($_SESSION['user_id'])) {
    try {
        // Количество избранного
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM favorites WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $favorites_count = $stmt->fetchColumn();

        // Загрузка корзины из сессии
        $cart_count = is_array($_SESSION['cart']) ? count($_SESSION['cart']) : 0;

    } catch (PDOException $e) {
        error_log("Ошибка БД: " . $e->getMessage());
    }
}





$phone_number = '+7 908 276 0032';
$whatsapp_number = preg_replace('/[^0-9]/', '', $phone_number);
$whatsapp_link = "https://wa.me/{$whatsapp_number}";
?>

<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>JEWSTORE - Ювелирные украшения</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
  <style>
    :root {
    --gold: #D4AF37;
    --dark-gold: #C5A220;
    --light-blue: #e6f7ff; 
    --light-gray: #f8f9fa; 
    --shadow: 0 10px 30px rgba(0,0,0,0.1);
}
/* Ваши оригинальные стили */
* {
box-sizing: border-box;
margin: 0;
padding: 0;
}

body {
font-family: 'Montserrat', sans-serif;
color: #1a1a1a;
line-height: 1.6;
}

a {
text-decoration: none;
color: inherit;
transition: color 0.3s ease;
}

/* Phone Menu */
.phone-wrapper {
position: relative;
}
.phone-wrapper:hover .phone-menu {
display: block !important;
}

.phone-trigger {
display: flex;
align-items: center;
gap: 8px;
padding: 8px 12px;
border-radius: 6px;
transition: background 0.3s;
}

.phone-trigger:hover {
background: #FFF6E4;
}

.phone-menu {
display: none;
position: absolute;
top: 100%;
left: 0;
border: 1px solid var(--gold);
background: #FFF9E6;
border-radius: 8px;
padding: 10px;
z-index: 1001;
min-width: 200px;
}

.phone-menu a {
display: flex;
align-items: center;
gap: 10px;
padding: 10px;
border-radius: 4px;
}

.phone-menu a:hover {
color: var(--dark-gold) !important;

}

.header-top {
position: fixed;
top: 0;
width: 100%;
background: #FFF9E6; 
border-bottom: 1px solid var(--gold);
box-shadow: 0 2px 10px rgba(212, 175, 55, 0.1);
z-index: 1000;
display: flex;
align-items: center;
justify-content: space-between;
padding: 15px 5%;
box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

/* Основная навигация (не фиксированная) */
.main-nav {
padding: 125px 5% 15px 5%;
background: #FFF9E6; 
}

.nav-links {
display: flex;
gap: 25px;
align-items: center;
justify-content: center;
}

.nav-links > a:hover,
.nav-item:hover > a {
border-radius: 10px;
padding: 10px 10px;
color: var(--dark-gold) !important;
background: rgba(212, 175, 55, 0.1);
}

/* Бургер меню */
.burger-menu {
display: none;
cursor: pointer;
padding: 10px;
}
/* Исправления для бургер-меню */
.burger-menu.active .burger-icon {
background: transparent;
}

.burger-menu.active .burger-icon::before {
top: 0;
transform: rotate(45deg);
}

.burger-menu.active .burger-icon::after {
top: 0;
transform: rotate(-45deg);
}

/* Мобильное меню - исправленное позиционирование */
.mobile-nav {
display: none;
position: fixed;
top: 70px; /* Высота шапки */
left: 0;
right: 0;
background: #fff;
padding: 25px;
box-shadow: 0 4px 12px rgba(0,0,0,0.1);
max-height: calc(100vh - 70px);
overflow-y: auto;
z-index: 999; /* Исправлен z-index */
background: #f0f9ff;
}
.menu-toggle i {
transition: transform 0.3s ease;
}

.burger-icon {
width: 30px;
height: 2px;
background: #333;
position: relative;
transition: all 0.3s ease;
}

.burger-icon::before,
.burger-icon::after {
content: '';
position: absolute;
width: 100%;
height: 2px;
background: #333;
transition: all 0.3s ease;
}

.burger-icon::before {
top: -8px;
}

.burger-icon::after {
top: 8px;
}


.mobile-nav.active {
display: block;
}

.mobile-nav .nav-item {
margin-bottom: 15px;
}

.mobile-nav .dropdown-content {
position: static;
box-shadow: none;
border: none;
display: none;
padding-left: 15px;
margin-top: 10px;
}

.mobile-nav .dropdown-content.show {
display: block;
}
.menu-toggle {
display: flex;
justify-content: space-between;
align-items: center;
}

.menu-toggle i {
transition: transform 0.3s;
}

.menu-toggle.active i {
transform: rotate(180deg);
}


/* Ваши оригинальные стили остаются ниже */
.nav-item {
position: relative;
}

.nav-links > a {
font-weight: 500;
padding: 8px 12px;
border-radius: 6px;
}

.nav-links > a:hover,
.nav-item:hover > a {
color: #D4AF37 !important;
background: #fff9e6;
}

.dropdown {
position: relative;
}

.dropdown-trigger {
padding: 10px 15px;
cursor: pointer;
background: #fff;
border: 1px solid #c2e0ff;
border-radius: 6px;
transition: background 0.3s, border-color 0.3s;
}

.dropdown-trigger:hover {
background: #e3f2ff;
border-color: #007bff;
}

.dropdown-content {
display: none;
position: absolute;
top: 100%;
left: 0;
background: #fff;
border: 1px solid #c2e0ff;
border-radius: 8px;
box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
z-index: 1001;
min-width: 200px;
padding: 10px;
}

.dropdown-content a {
display: block;
padding: 8px 12px;
color: #1a1a1a;
border-radius: 4px;
transition: background 0.3s, color 0.3s;
}

.dropdown-content a:hover {
background: rgba(212, 175, 55, 0.05);
color: var(--dark-gold) !important;
}

/* Показывать dropdown при наведении */
.dropdown:hover .dropdown-content {
display: block;
}

.nav-item:hover .dropdown-content {
display: block;
}

.nav-item_account {
position: relative;
}
/* Стили для мобильного каталога */
.mobile-catalog-item {
position: relative;
margin-bottom: 15px;
}

.catalog-trigger {
display: flex;
justify-content: space-between;
align-items: center;
cursor: pointer;
}

.toggle-icon {
padding: 5px 10px;
transition: transform 0.3s;
}

.toggle-icon i {
color: #D4AF37;
}


/* Icons */
.icon-group {
display: flex;
align-items: center;
gap: 20px;
}

.icon-group img {
width: 24px;
height: 24px;
transition: transform 0.3s;
filter: drop-shadow(0 2px 2px rgba(0,0,0,0.1));
}

.icon-group a:hover img {
transform: scale(1.1);
}

/* Account Menu */
.account-menu {
left: auto !important;
right: 0;
min-width: 180px;
}

.account-menu a {
padding: 10px 15px !important;
font-size: 0.9rem !important;
white-space: nowrap;
}

.account-menu i {
width: 20px;
text-align: center;
margin-right: 10px;
color: #D4AF37;
}

/* Favorites Counter */
.favorites-counter {
  position: relative;
}

.counter-badge {
position: absolute;
top: -8px;
right: -8px;
background: linear-gradient(135deg, var(--gold), var(--dark-gold));
box-shadow: 0 2px 6px rgba(0,0,0,0.1);     
color: white;
border-radius: 50%;
width: 20px;
height: 20px;
display: flex;
align-items: center;
justify-content: center;
font-size: 12px;
font-weight: 500;
}

.cart-counter {
position: relative;
}



.cart-counter .counter-badge {
background: linear-gradient(135deg, #FFD700 0%, #D4AF37 100%);
border: 1px solid #c5a642;
top: -8px;
right: -10px;
width: 22px;
height: 22px;
font-size: 13px;
font-weight: 600;
box-shadow: 0 2px 6px rgba(0,0,0,0.15);
}
/* Добавить в стили */
.search-container {
    position: relative;
    max-width: 400px;
    margin: 0 auto;
    flex-grow: 1;
    padding: 0 15px;
}

.search-input-wrapper {
    position: relative;
}

#search-input {
    width: 100%;
    padding: 12px 20px;
    border: 1px solid #ddd;
    border-radius: 30px;
    font-size: 0.95rem;
    padding-right: 45px;
    transition: all 0.3s;
}

#search-input:focus {
    outline: none;
    border-color: var(--gold);
    box-shadow: 0 0 0 2px rgba(212, 175, 55, 0.2);
}

.search-container button {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #777;
    cursor: pointer;
}

.search-suggestions {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #eee;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    z-index: 1000;
    display: none;
    max-height: 300px;
    overflow-y: auto;
}

.suggestion-group {
    padding: 8px 0;
    border-bottom: 1px solid #f5f5f5;
}

.suggestion-group-title {
    padding: 8px 15px;
    font-weight: 600;
    color: var(--dark-gold);
    background: rgba(212, 175, 55, 0.1);
}

.suggestion-item {
    padding: 8px 15px;
    cursor: pointer;
    transition: background 0.2s;
}

.suggestion-item:hover {
    background: #f9f9f9;
}

.suggestion-item.metal {
    color: #555;
}

.suggestion-item.category {
    color: #333;
}

.suggestion-item.keyword {
    color: #222;
    font-weight: 500;
}


/* Copy Notification */
.copy-notification {
display: none;
position: fixed;
top: 20px;
left: 50%;
transform: translateX(-50%);
color: white;
border-radius: 20px;
box-shadow: 0 2px 8px rgba(0,0,0,0.1);
animation: fadeInOut 2s ease;
}


/* Обновленные стили для логотипа и поиска */
.logo-container {
position: relative;
}

.logo {
width: 130px;
transition: all 0.3s ease;


}

.logo:hover {
transform: scale(1.03);
transform: rotate(-2deg) scale(1.05);

}



.header-decoration {
position: relative;
height: 3px;
background: linear-gradient(90deg, 
transparent 20%, 
var(--gold) 40%, 
var(--dark-gold) 60%, 
transparent 80%
);
margin-top: 5px;
}

.crystal {
position: absolute;
left: 50%;
top: -8px;
width: 16px;
height: 16px;
background: url('data:image/svg+xml,<svg viewBox="0 0 24 24" fill="%23D4AF37" xmlns="http://www.w3.org/2000/svg"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z"/></svg>');
transform: translateX(-50%);
animation: sparkle 2s infinite;
}

@keyframes sparkle {
0%, 100% { transform: translateX(-50%) scale(1); }
50% { transform: translateX(-50%) scale(1.2); }
}


/* Адаптивность */
@media (max-width: 1024px) {
.nav-links {
display: none;
}

.burger-menu {
display: block;
}

.header-top {
padding: 10px 20px;
}

.main-nav {
padding: 0;
background: none;
}

.icon-group {
gap: 15px;
}

.logo {
width: 110px;
}

/* Адаптация выпадающих меню */
.nav-item_account:hover .dropdown-content {
right: 0;
}
}
@media (max-width: 768px) {
.phone-trigger span {
display: none;
}
.search-form.active {
position: fixed;
top: 70px;
left: 0;
right: 0;
width: 100%;
border-radius: 0;
padding: 10px 15px;
box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}
.search-container {
order: 3;
width: 100%;
max-width: 100%;
padding: 10px 15px;
}

.close-search {
position: absolute;
right: 0;
top: 50%;
transform: translateY(-50%);
}
}


@media (max-width: 480px) {

.logo {
width: 90px;
}

.counter-badge {
width: 18px;
height: 18px;
font-size: 10px;
}


.mobile-nav {
top: 60px;
}
.phone-wrapper {
display: none; /* Полностью скрываем телефон */
}

.logo {
width: 60px; /* Еще меньше лого */
}

.header-top {
padding: 10px 10px; /* Минимальные отступы */
}
}


@keyframes fadeInOut {
0%, 100% { opacity: 0; transform: translate(-50%, -10px); }
10%, 90% { opacity: 1; transform: translate(-50%, 0); }
}
  </style>
</head>
<body>
<header>
    <div class="header-top">
        <div class="phone-wrapper">
            <a href="#" class="phone-trigger">
                <img src="img/menu-tel.svg" alt="Телефон">
                <span><?= $phone_number ?></span>
            </a>
            <div class="phone-menu">
                <a href="<?= $whatsapp_link ?>" target="_blank">
                    <i class="fab fa-whatsapp"></i> WhatsApp
                </a>
                <a href="#" onclick="copyPhone(event)">
                    <i class="far fa-copy"></i> Скопировать
                </a>
            </div>
        </div>

        <div class="logo-container">
            <a href="index.php"><img src="img/logo.svg" alt="JEWSTORE" class="logo"></a>
        </div>

        <div class="icon-group">
        <div class="search-container">
    <form action="catalog.php" method="GET" id="search-form">
        <div class="search-input-wrapper">
            <input type="text" name="search" id="search-input" placeholder="Поиск по каталогу..." 
                   value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            <button type="submit"><i class="fas fa-search"></i></button>
            <div class="search-suggestions" id="search-suggestions"></div>
        </div>
    </form>
</div>

            <div class="nav-item_account">
                <a href="kabinet.php" class="account-trigger">
                    <img src="img/menu-account.svg" alt="Аккаунт">
                </a>
            </div>

            <div class="favorites-counter">
                <a href="favorites.php">
                    <img src="img/menu-favorities.svg" alt="Избранное">
                    <?php if ($favorites_count > 0): ?>
                        <span class="counter-badge"><?= $favorites_count ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <div class="cart-counter">
                <a href="cart.php">
                    <img src="img/menu-corzina.svg" alt="Корзина">
                    <?php if ($cart_count > 0): ?>
                        <span class="counter-badge"><?= $cart_count ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
      

        <!-- Бургер меню -->
        <div class="burger-menu" id="burgerMenu">
            <div class="burger-icon"></div>
        </div>
    </div>
 

    
    <nav class="main-nav">
        <!-- Десктопное меню -->
        <div class="nav-links">
            <a href="new_products.php">Новинки</a>
            <div class="nav-item">
                <a href="catalog.php">Каталог</a>
                <div class="dropdown-content">
                    <?php
                    $categories = $pdo->query("SELECT * FROM categories")->fetchAll();
                    foreach ($categories as $cat): 
                    ?>
                        <a href="category.php?name=<?= urlencode($cat['name']) ?>">
                            <?= htmlspecialchars($cat['display_name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <a href="wedding.php">Свадьба</a>
            <a href="order_reviews.php">Отзывы</a>
            <a href="about.php">О компании</a>
        </div>

        <!-- Мобильное меню -->
<div class="mobile-nav" id="mobileNav">
    <a href="new_products.php">Новинки</a>
    
    <div class="mobile-catalog-item">
        <div class="catalog-trigger">
            <a href="catalog.php">Каталог</a>
            <span class="toggle-icon"><i class="fas fa-chevron-down"></i></span>
        </div>
        <div class="dropdown-content">
            <?php foreach ($categories as $cat): ?>
                <a href="category.php?name=<?= urlencode($cat['name']) ?>">
                    <?= htmlspecialchars($cat['display_name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    
    <a href="wedding.php">Свадьба</a>
    <a href="order_reviews.php">Отзывы</a>
    <a href="about.php">О бренде</a>
</div>
    </nav>
    <div class="header-decoration">
    <div class="gold-line"></div>
    <div class="crystal"></div>
</div>

</header>

<div class="copy-notification" id="copyNotification">Номер скопирован!</div>


<script>
// Функция для копирования телефона
function copyPhone(e) {
  e.preventDefault();
  const phone = '<?= $phone_number ?>';
  const notification = document.getElementById('copyNotification');
  
  // Fallback для старых браузеров
  const copyFallback = () => {
    const textarea = document.createElement('textarea');
    textarea.value = phone;
    textarea.style.position = 'fixed';
    document.body.appendChild(textarea);
    textarea.select();
    
    try {
      document.execCommand('copy');
      showNotification(notification);
    } catch (err) {
      handleError(notification, err);
    } finally {
      document.body.removeChild(textarea);
    }
  };

  // Основной метод с Clipboard API
  if (navigator.clipboard) {
    navigator.clipboard.writeText(phone)
      .then(() => showNotification(notification))
      .catch(err => handleError(notification, err));
  } else {
    copyFallback();
  }
}

function showNotification(notification) {
  notification.textContent = 'Номер скопирован!';
  notification.style.backgroundColor = '#007bff';
  notification.style.display = 'block';
  setTimeout(() => notification.style.display = 'none', 2000);
}

function handleError(notification, err) {
  console.error('Ошибка копирования:', err);
  notification.textContent = 'Ошибка копирования!';
  notification.style.backgroundColor = '#ff4444';
  notification.style.display = 'block';
  setTimeout(() => {
    notification.style.display = 'none';
    notification.style.backgroundColor = '#007bff';
    notification.textContent = 'Номер скопирован!';
  }, 2000);
}

// Основной код после загрузки DOM
document.addEventListener('DOMContentLoaded', function() {
    // Элементы меню
    const burgerMenu = document.getElementById('burgerMenu');
    const mobileNav = document.getElementById('mobileNav');
    const searchTrigger = document.getElementById('searchTrigger');
    const searchForm = document.getElementById('searchForm');
    const closeSearch = document.getElementById('closeSearch');
    const searchInput = document.getElementById('searchInput');
    const catalogTrigger = document.querySelector('.catalog-trigger');
    const catalogDropdown = document.querySelector('.mobile-nav .dropdown-content');
    const catalogToggleIcon = document.querySelector('.toggle-icon i');
    
    // Переменная для отслеживания состояния каталога
    let catalogOpen = false;

    // Обработчик бургер-меню
    burgerMenu.addEventListener('click', function(e) {
        e.stopPropagation();
        this.classList.toggle('active');
        mobileNav.classList.toggle('active');
        document.body.classList.toggle('nav-open');
    });

    // Обработчик для пункта "Каталог"
    if (catalogTrigger) {
        catalogTrigger.addEventListener('click', function(e) {
            // Разрешаем переход по ссылке если кликнули на текст
            if (e.target.tagName === 'A') return;
            
            e.stopPropagation();
            catalogOpen = !catalogOpen;
            
            if (catalogOpen) {
                catalogDropdown.classList.add('show');
                catalogToggleIcon.style.transform = 'rotate(180deg)';
            } else {
                catalogDropdown.classList.remove('show');
                catalogToggleIcon.style.transform = 'rotate(0deg)';
            }
        });
    }

    // Закрытие меню при клике вне области
    document.addEventListener('click', function(e) {
        // Закрываем основное меню
        if (!burgerMenu.contains(e.target) && 
            !mobileNav.contains(e.target) && 
            mobileNav.classList.contains('active')) {
            burgerMenu.classList.remove('active');
            mobileNav.classList.remove('active');
            document.body.classList.remove('nav-open');
        }
        
        // Закрываем выпадающий каталог
        if (catalogOpen && !catalogTrigger.contains(e.target)) {
            catalogDropdown.classList.remove('show');
            catalogToggleIcon.style.transform = 'rotate(0deg)';
            catalogOpen = false;
        }
    });
 
});
    document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search-input');
    const searchSuggestions = document.getElementById('search-suggestions');
    let lastRequest = null;
    
    // Обработчик ввода в поисковую строку
    searchInput.addEventListener('input', function() {
        const term = this.value.trim();
        
        if (term.length < 2) {
            searchSuggestions.style.display = 'none';
            return;
        }
        
        // Отменяем предыдущий запрос, если он есть
        if (lastRequest) {
            lastRequest.abort();
        }
        
        // Создаем новый запрос
        lastRequest = new XMLHttpRequest();
        lastRequest.open('GET', 'catalog.php?ajax=suggestions&term=' + encodeURIComponent(term));
        lastRequest.onload = function() {
            if (this.status === 200) {
                try {
                    const data = JSON.parse(this.responseText);
                    showSuggestions(data);
                } catch (e) {
                    console.error('Error parsing JSON', e);
                }
            }
        };
        lastRequest.send();
    });
    
    // Показываем подсказки
    function showSuggestions(data) {
        searchSuggestions.innerHTML = '';
        
        if (!data || Object.keys(data).length === 0) {
            searchSuggestions.style.display = 'none';
            return;
        }
        
        // Металлы
        if (data.metals && data.metals.length > 0) {
            const group = document.createElement('div');
            group.className = 'suggestion-group';
            
            const title = document.createElement('div');
            title.className = 'suggestion-group-title';
            title.textContent = 'Металлы';
            group.appendChild(title);
            
            data.metals.forEach(metal => {
                const item = document.createElement('div');
                item.className = 'suggestion-item metal';
                item.textContent = metal;
                item.addEventListener('click', () => {
                    searchInput.value = metal;
                    searchSuggestions.style.display = 'none';
                    document.getElementById('search-form').submit();
                });
                group.appendChild(item);
            });
            
            searchSuggestions.appendChild(group);
        }
        
        // Категории
        if (data.categories && data.categories.length > 0) {
            const group = document.createElement('div');
            group.className = 'suggestion-group';
            
            const title = document.createElement('div');
            title.className = 'suggestion-group-title';
            title.textContent = 'Категории';
            group.appendChild(title);
            
            data.categories.forEach(cat => {
                const item = document.createElement('div');
                item.className = 'suggestion-item category';
                item.textContent = cat.display_name;
                item.addEventListener('click', () => {
                    searchInput.value = cat.display_name;
                    searchSuggestions.style.display = 'none';
                    document.getElementById('search-form').submit();
                });
                group.appendChild(item);
            });
            
            searchSuggestions.appendChild(group);
        }
        
        // Типы колец
        if (data.ring_types && data.ring_types.length > 0) {
            const group = document.createElement('div');
            group.className = 'suggestion-group';
            
            const title = document.createElement('div');
            title.className = 'suggestion-group-title';
            title.textContent = 'Типы колец';
            group.appendChild(title);
            
            data.ring_types.forEach(type => {
                const item = document.createElement('div');
                item.className = 'suggestion-item category';
                item.textContent = type.display;
                item.addEventListener('click', () => {
                    searchInput.value = type.display;
                    searchSuggestions.style.display = 'none';
                    document.getElementById('search-form').submit();
                });
                group.appendChild(item);
            });
            
            searchSuggestions.appendChild(group);
        }
        
        // Ключевые слова
        if (data.keywords && data.keywords.length > 0) {
            const group = document.createElement('div');
            group.className = 'suggestion-group';
            
            const title = document.createElement('div');
            title.className = 'suggestion-group-title';
            title.textContent = 'Ключевые слова';
            group.appendChild(title);
            
            data.keywords.forEach(keyword => {
                const item = document.createElement('div');
                item.className = 'suggestion-item keyword';
                item.textContent = keyword;
                item.addEventListener('click', () => {
                    searchInput.value = keyword;
                    searchSuggestions.style.display = 'none';
                    document.getElementById('search-form').submit();
                });
                group.appendChild(item);
            });
            
            searchSuggestions.appendChild(group);
        }
        
        searchSuggestions.style.display = 'block';
    }
    
    // Скрываем подсказки при клике вне поиска
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !searchSuggestions.contains(e.target)) {
            searchSuggestions.style.display = 'none';
        }
    });
    
    // Обработчик нажатия Enter в поиске
    searchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            searchSuggestions.style.display = 'none';
        }
    });
});  

</script>
</body>
</html>