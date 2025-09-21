<?php
session_start();

require_once 'connect_pdo.php';


// AJAX запрос для подсказок
if (isset($_GET['ajax']) && $_GET['ajax'] === 'suggestions' && isset($_GET['term'])) {
    $term = trim($_GET['term']);
    
    $suggestions = [];
    
    // Подсказки по металлам
    $stmt = $pdo->prepare("SELECT DISTINCT metal FROM products WHERE metal LIKE ? LIMIT 5");
    $stmt->execute(["%$term%"]);
    $metals = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!empty($metals)) {
        $suggestions['metals'] = $metals;
    }
    
    // Подсказки по категориям
    $stmt = $pdo->prepare("SELECT name, display_name FROM categories WHERE name LIKE ? OR display_name LIKE ? LIMIT 5");
    $stmt->execute(["%$term%", "%$term%"]);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($categories)) {
        $suggestions['categories'] = $categories;
    }
    
    // Подсказки по типам колец
    if (stripos('кольцо, обручальное, помолвочное', $term) !== false || stripos('ring', $term) !== false) {
        $suggestions['ring_types'] = [
            ['value' => 'regular', 'display' => 'Обычные кольца'],
            ['value' => 'engagement', 'display' => 'Помолвочные кольца'],
            ['value' => 'wedding', 'display' => 'Обручальные кольца']
        ];
    }
    
    // Подсказки по ключевым словам из описаний
    $stmt = $pdo->prepare("SELECT description FROM products WHERE description LIKE ? LIMIT 10");
    $stmt->execute(["%$term%"]);
    $descriptions = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $keywords = [];
    foreach ($descriptions as $desc) {
        // Извлекаем слова, содержащие искомый термин
        preg_match_all('/\b\w*' . preg_quote($term, '/') . '\w*\b/ui', $desc, $matches);
        $keywords = array_merge($keywords, $matches[0]);
    }
    
    $keywords = array_unique($keywords);
    $keywords = array_slice($keywords, 0, 5);
    
    if (!empty($keywords)) {
        $suggestions['keywords'] = $keywords;
    }
    
    header('Content-Type: application/json');
    echo json_encode($suggestions);
    exit;
}

// Основная логика каталога
try {
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = 12;
    $offset = ($page - 1) * $limit;

    $user_id = $_SESSION['user_id'] ?? 0;
    $selected_category = $_GET['category'] ?? 'all';
    
    $min_price = isset($_GET['min_price']) ? max(0, (float)$_GET['min_price']) : 0;
    $max_price = isset($_GET['max_price']) ? min(1000000, (float)$_GET['max_price']) : 1000000;
    if ($min_price > $max_price) {
        $min_price = 0;
        $max_price = 1000000;
    }
    
    $selected_metals = isset($_GET['metal']) ? (array)$_GET['metal'] : [];
    $selected_ring_type = isset($_GET['ring_type']) ? $_GET['ring_type'] : '';
    $sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
    $search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

   // Обработка добавления в корзину
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'])) {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: vhod.php");
        exit();
    }

    $item_id = filter_input(INPUT_POST, 'item_id', FILTER_SANITIZE_NUMBER_INT);
    
    $stmt_product = $pdo->prepare("
        SELECT p.*, 
            COALESCE(c.display_name, p.category) as category_display,
            CASE 
                WHEN p.category IN ('rings', 'bracelets') THEN 
                (SELECT SUM(quantity) FROM product_sizes WHERE product_id = p.id)
                ELSE p.quantity
            END as available_quantity
        FROM products p
        LEFT JOIN categories c ON p.category = c.name
        WHERE p.id = ?
    ");
    $stmt_product->execute([$item_id]);
    
    if ($product = $stmt_product->fetch()) {
        // Перенаправление для товаров с размерами
        if (in_array($product['category'], ['rings', 'bracelets'])) {
            $_SESSION['error_message'] = 'Для этого товара необходимо выбрать размер';
            header("Location: product.php?id=" . $item_id);
            exit();
        }
        
        $available_quantity = (int)$product['available_quantity'];
        
        if ($available_quantity < 1) {
            $_SESSION['error_message'] = 'Товар закончился';
            header("Location: " . $_SERVER['HTTP_REFERER']);
            exit();
        }
        
        $cart_key = $product['category'] . '_' . $item_id;
        $current_qty = $_SESSION['cart'][$cart_key]['quantity'] ?? 0;
        
        if (($current_qty + 1) > $available_quantity) {
            $_SESSION['error_message'] = 'Превышено доступное количество';
            header("Location: " . $_SERVER['HTTP_REFERER']);
            exit();
        }
        
        $_SESSION['cart'][$cart_key] = [
            'id' => $item_id,
            'name' => $product['name'],
            'price' => $product['price'],
            'quantity' => ($current_qty + 1),
            'category' => $product['category'],
            'max_quantity' => $available_quantity
        ];
        
        $_SESSION['added_to_cart'] = true;
    }
    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit();
}
    // Формируем SQL запрос
    $sql = "SELECT SQL_CALC_FOUND_ROWS p.*, c.display_name as category_display, 
            (SELECT image_url FROM product_images 
             WHERE product_id = p.id 
             ORDER BY is_main DESC, id ASC 
             LIMIT 1) as main_image,
            (SELECT COUNT(*) FROM favorites f 
             WHERE f.item_id = p.id AND f.user_id = ?) as is_favorited,
            CASE 
                WHEN p.category IN ('rings', 'bracelets') THEN 
                    EXISTS (SELECT 1 FROM product_sizes WHERE product_id = p.id AND quantity > 0)
                ELSE p.quantity > 0
            END as in_stock,
            COALESCE((
                SELECT SUM(oi.quantity) 
                FROM order_items oi 
                WHERE oi.product_id = p.id AND oi.product_type = p.category
            ), 0) as total_sold
           FROM products p
           LEFT JOIN categories c ON p.category = c.name
           WHERE p.price BETWEEN ? AND ?";
    
    $params = [$user_id, $min_price, $max_price];
    
    // Добавляем поиск по ключевым словам
    if (!empty($search_query)) {
        $search_terms = explode(' ', $search_query);
        $search_conditions = [];
        
        foreach ($search_terms as $term) {
            if (strlen($term) < 2) continue;
            
            $search_conditions[] = "(p.name LIKE ? OR p.description LIKE ? OR p.metal LIKE ? OR c.name LIKE ? OR c.display_name LIKE ?)";
            
            $term_param = "%$term%";
            array_push($params, $term_param, $term_param, $term_param, $term_param, $term_param);
        }
        
        if (!empty($search_conditions)) {
            $sql .= " AND (" . implode(" AND ", $search_conditions) . ")";
        }
    }
    
    // Фильтр по категории
    if ($selected_category !== 'all') {
        $sql .= " AND c.name = ?";
        $params[] = $selected_category;
    }
    
    // Фильтр по металлу
    if (!empty($selected_metals)) {
        $metal_conditions = [];
        $other_metals = false;
        
        foreach ($selected_metals as $metal) {
            if ($metal === 'other') {
                $other_metals = true;
            } else {
                $metal_conditions[] = "p.metal = ?";
                $params[] = $metal;
            }
        }
        
        $sql .= " AND (";
        $conditions = [];
        
        if (!empty($metal_conditions)) {
            $conditions[] = "(" . implode(" OR ", $metal_conditions) . ")";
        }
        
        if ($other_metals) {
            $conditions[] = "p.metal NOT IN ('Золото', 'Серебро', 'Белое золото')";
        }
        
        $sql .= implode(" OR ", $conditions);
        $sql .= ")";
    }
    
    // Фильтр по типу кольца
    if ($selected_category === 'rings' && $selected_ring_type) {
        $sql .= " AND p.ring_type = ?";
        $params[] = $selected_ring_type;
    }
    
    // Сортировка
    switch ($sort) {
        case 'price_asc':
            $sql .= " ORDER BY p.price ASC";
            break;
        case 'price_desc':
            $sql .= " ORDER BY p.price DESC";
            break;
        case 'popular':
            $sql .= " ORDER BY total_sold DESC";
            break;
        case 'newest':
        default:
            $sql .= " ORDER BY p.is_new DESC, p.created_at DESC";
            break;
    }
    
    $sql .= " LIMIT ? OFFSET ?";
    array_push($params, $limit, $offset);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    // Получаем общее количество товаров
    $totalRows = $pdo->query("SELECT FOUND_ROWS()")->fetchColumn();
    $totalPages = ceil($totalRows / $limit);
    $page = max(1, min($page, $totalPages));

    // Получаем категории и металлы для фильтров
    $categories = $pdo->query("SELECT * FROM categories")->fetchAll();
    $metals = $pdo->query("SELECT DISTINCT metal FROM products")->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    die("Ошибка базы данных: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Каталог ювелирных изделий</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
         :root {
            --gold: #D4AF37;
            --dark-gold: #B79530;
            --light-bg: #FFF9E6;
            --light-gray: #f5f5f5;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: #fff;
            color: #1a1a1a;
            margin: 0;
        }

        /* Шапка каталога */
        .catalog-header {
            padding: 25px 5% 30px;
            background: var(--light-bg);
            border-bottom: 1px solid rgba(212, 175, 55, 0.15);
        }

        .catalog-header h1 {
            font-size: 2.2rem;
            color: var(--dark-gold);
            text-align: center;
        }

        /* Контейнер фильтров */
        .filters-container {
            max-width: 1400px;
            margin: 0 auto 30px;
            padding: 0 5%;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .filter-group {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .filter-group h3 {
            margin-top: 0;
            margin-bottom: 15px;
            font-size: 1.1rem;
            color: var(--dark-gold);
            display: flex;
            align-items: center;
        }

        .filter-group h3 i {
            margin-right: 10px;
        }

        /* Фильтры */
        .filter-option {
            margin-bottom: 12px;
        }

        .filter-option label {
            display: flex;
            align-items: center;
            cursor: pointer;
            font-size: 0.95rem;
        }

        .filter-option input[type="checkbox"],
        .filter-option input[type="radio"] {
            margin-right: 10px;
            width: 18px;
            height: 18px;
        }

        .price-inputs {
            display: flex;
            gap: 10px;
        }

        .price-inputs input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.95rem;
        }

        select.filter-select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.95rem;
            background: white;
            appearance: none;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="%23D4AF37"><path d="M7 10l5 5 5-5z"/></svg>');
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 12px;
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .apply-filters, .reset-filters {
            padding: 12px 20px;
            border: none;
            border-radius: 30px;
            font-family: 'Montserrat', sans-serif;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            flex: 1;
        }

        .apply-filters {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: white;
        }

        .reset-filters {
            background: #f0f0f0;
            color: #666;
        }

        .apply-filters:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(212, 175, 55, 0.25);
        }

        .reset-filters:hover {
            background: #e0e0e0;
        }

        /* Сортировка */
        .sorting-container {
            max-width: 1400px;
            margin: 0 auto 20px;
            padding: 0 5%;
            display: flex;
            justify-content: flex-end;
        }

        .sort-select {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 30px;
            font-size: 0.95rem;
            background: white;
            appearance: none;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="%23D4AF37"><path d="M7 10l5 5 5-5z"/></svg>');
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 12px;
            padding-right: 40px;
            min-width: 200px;
        }

        /* Сетка товаров */
        .products-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
            padding: 20px 5%;
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Карточка товара */
        .product-card {
            display: flex;
            flex-direction: column;
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 25px rgba(0,0,0,0.12);
        }

        .product-link {
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .product-card img {
            width: 100%;
            height: auto;
            max-height: 240px;
            object-fit: contain;
            border-radius: 8px;
            margin-bottom: 15px;
            background: #fff;
            transition: transform 0.3s ease;
        }

        .product-card:hover img {
            transform: scale(1.05);
        }

        .product-card h3 {
            font-size: 1.1rem;
            color: #333;
            margin: 0 0 10px;
            min-height: 50px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .product-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .category {
            font-size: 0.9rem;
            color: var(--dark-gold);
            background: rgba(212, 175, 55, 0.1);
            padding: 4px 10px;
            border-radius: 20px;
        }

        .price {
            font-weight: 600;
            color: #2c2c2c;
            font-size: 1.1rem;
        }

        /* Кнопки действий */
        .actions-wrapper {
            margin-top: auto;
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .heart-button {
            background: rgba(212, 175, 55, 0.1);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            color: #999;
            transition: all 0.3s ease;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .heart-button.active,
        .heart-button:hover {
            color: var(--dark-gold);
            background: rgba(212, 175, 55, 0.2);
        }

        .add-to-cart {
            font-family: 'Montserrat', sans-serif;
            flex-grow: 1;
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: white;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 500;
            transition: transform 0.3s ease;
            flex: 1;
            padding: 12px;
            font-size: 0.95rem;
        }

        .add-to-cart:hover {
            transform: scale(1.02);
            box-shadow: 0 4px 15px rgba(212, 175, 55, 0.3);
        }

        /* Бейдж новинки */
        .new-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            z-index: 10;
        }

        /* Бейдж популярности */
        .popular-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: #e74c3c;
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            z-index: 10;
        }

        /* Нет в наличии */
        .out-of-stock {
            text-align: center;
            color: #dc3545;
            font-weight: 500;
            padding: 10px;
            border: 1px solid #ffe3e6;
            border-radius: 6px;
            background: #fff5f6;
        }

        /* Стили пагинации */
        .pagination {
            display: flex;
            justify-content: center;
            margin: 40px 0;
            gap: 8px;
            flex-wrap: wrap;
        }

        .pagination a, 
        .pagination span {
            padding: 10px 16px;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s;
            font-size: 0.9rem;
        }

        .pagination a:hover {
            background: #f8f8f8;
        }

        .pagination .active {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: white;
            border-color: transparent;
        }

        .pagination .disabled {
            opacity: 0.5;
            pointer-events: none;
        }

        /* Адаптивность */
        @media (max-width: 992px) {
            .filters-container {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 768px) {
            .catalog-header {
                padding: 80px 3% 20px;
            }

            .filters-container {
                grid-template-columns: 1fr;
                padding: 0 3%;
            }
            
            .products-container {
                grid-template-columns: 1fr 1fr;
                gap: 20px;
                padding: 20px 3%;
            }
            
            .product-card img {
                height: 180px;
            }
            
            .sorting-container {
                padding: 0 3%;
            }
        }

        @media (max-width: 480px) {
            .products-container {
                grid-template-columns: 1fr;
            }
            
            .catalog-header h1 {
                font-size: 1.8rem;
            }
            
            .filter-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

<?php include('header.php'); ?>

<div class="catalog-header">
    <h1>Ювелирные украшения
</h1>
</div>

<form method="GET" id="filters-form">
    <div class="filters-container">
        <!-- Фильтр по категориям -->
        <div class="filter-group">
            <h3><i class="fas fa-list"></i> Категория</h3>
            <select class="filter-select" name="category" onchange="this.form.submit()">
                <option value="all" <?= $selected_category === 'all' ? 'selected' : '' ?>>Все категории</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['name'] ?>" <?= $selected_category === $cat['name'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['display_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <!-- Фильтр по цене -->
        <div class="filter-group">
            <h3><i class="fas fa-tag"></i> Цена</h3>
            <div class="price-inputs">
                <input type="number" name="min_price" placeholder="От" min="0" value="<?= $min_price ?>">
                <input type="number" name="max_price" placeholder="До" min="0" value="<?= $max_price ?>">
            </div>
        </div>
        
        <!-- Фильтр по металлу -->
        <div class="filter-group">
            <h3><i class="fas fa-gem"></i> Металл</h3>
            <div class="filter-option">
                <label>
                    <input type="checkbox" name="metal[]" value="Золото" <?= in_array('Золото', $selected_metals) ? 'checked' : '' ?>>
                    Золото
                </label>
            </div>
            <div class="filter-option">
                <label>
                    <input type="checkbox" name="metal[]" value="Серебро" <?= in_array('Серебро', $selected_metals) ? 'checked' : '' ?>>
                    Серебро
                </label>
            </div>
            <div class="filter-option">
                <label>
                    <input type="checkbox" name="metal[]" value="Белое золото" <?= in_array('Белое золото', $selected_metals) ? 'checked' : '' ?>>
                    Белое золото
                </label>
            </div>
            <div class="filter-option">
                <label>
                    <input type="checkbox" name="metal[]" value="other" <?= in_array('other', $selected_metals) ? 'checked' : '' ?>>
                    Остальное
                </label>
            </div>
        </div>
        
        <!-- Фильтр по типу кольца (только для категории "кольца") -->
        <?php if ($selected_category === 'rings'): ?>
        <div class="filter-group">
            <h3><i class="fas fa-ring"></i> Тип кольца</h3>
            <select class="filter-select" name="ring_type" onchange="this.form.submit()">
                <option value="">Все типы</option>
                <option value="regular" <?= $selected_ring_type === 'regular' ? 'selected' : '' ?>>Обычные</option>
                <option value="engagement" <?= $selected_ring_type === 'engagement' ? 'selected' : '' ?>>Помолвочные</option>
                <option value="wedding" <?= $selected_ring_type === 'wedding' ? 'selected' : '' ?>>Обручальные</option>
            </select>
        </div>
        <?php endif; ?>
        
        <div class="filter-group">
            <div class="filter-buttons">
                <button type="submit" class="apply-filters">Применить фильтры</button>
                <button type="reset" class="reset-filters" onclick="resetFilters()">Сбросить</button>
            </div>
        </div>
    </div>
     <!-- +++ ПЕРЕМЕЩЕННЫЙ БЛОК СОРТИРОВКИ ВНУТРЬ ФОРМЫ +++ -->
     <div class="sorting-container">
        <select class="sort-select" name="sort" onchange="this.form.submit()">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Сначала новинки</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Цена по возрастанию</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Цена по убыванию</option>
            <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Сначала популярные</option>
        </select>
    </div>
</form>

<div class="products-container">
    <?php if (empty($products)): ?>
        <p class="empty-message">Товары не найдены</p>
    <?php else: ?>
        <?php foreach ($products as $product): ?>
            <div class="product-card">
                <?php if ($product['is_new']): ?>
                    <span class="new-badge">new</span>
                <?php endif; ?>
                
                <?php if ($product['total_sold'] > 5): ?>
                    <span class="popular-badge">Популярный</span>
                <?php endif; ?>
                
                <a href="product.php?id=<?= $product['id'] ?>" class="product-link">
                    <img src="<?= htmlspecialchars($product['main_image'] ?? 'images/no-image.jpg') ?>" 
                         alt="<?= htmlspecialchars($product['name']) ?>"
                         onerror="this.src='img/no-image.jpg'">
                    
                    <h3><?= htmlspecialchars($product['name']) ?></h3>
                    
                    <div class="product-meta">
                        <span class="category"><?= htmlspecialchars($product['category_display'] ?? 'Без категории') ?></span>
                        <span class="price"><?= number_format($product['price'], 0, ',', ' ') ?> руб.</span>
                    </div>
                </a>
                
                <?php if ($product['in_stock']): ?>
                    <div class="actions-wrapper">
                        <form method="POST" action="favorites.php">
                            <input type="hidden" name="item_id" value="<?= $product['id'] ?>">
                            <button type="submit" class="heart-button <?= $product['is_favorited'] ? 'active' : '' ?>">
                                <i class="fas fa-heart"></i>
                            </button>
                        </form>
                        
                        <form method="POST">
                            <input type="hidden" name="item_id" value="<?= $product['id'] ?>">
                            <button type="submit" class="add-to-cart">В корзину</button>
                        </form>
                    </div>
                <?php else: ?>
                    <p class="out-of-stock">Нет в наличии</p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>


<!-- Пагинация -->
<?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <!-- +++ ИСПРАВЛЕННЫЕ ССЫЛКИ ПАГИНАЦИИ +++ -->
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>">Первая</a>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">&laquo;</a>
        <?php endif; ?>

        <?php 
        $start = max(1, $page - 2);
        $end = min($totalPages, $page + 2);
        
        for ($i = $start; $i <= $end; $i++): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
               class="<?= $i === $page ? 'active' : '' ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">&raquo;</a>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $totalPages])) ?>">Последняя</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<script>
    function resetFilters() {
        // Получаем форму
        const form = document.getElementById('filters-form');
        
        // Сбрасываем значения полей формы
        form.reset();
        
        // Удаляем параметры из URL
        const url = new URL(window.location.href);
        const params = ['category', 'min_price', 'max_price', 'metal', 'ring_type', 'sort', 'page'];
        params.forEach(param => url.searchParams.delete(param));
        
        // Перенаправляем без параметров
        window.location.href = url.toString();
    }
</script>
<?php include('footer.php'); ?>
<a href="#" class="back-to-top" title="Наверх">
    <i class="fas fa-arrow-up"></i>
</a>

<style>
    /* Стили для кнопки "Наверх" */
    .back-to-top {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 50px;
        height: 50px;
        background-color: var(--primary-color);
        color: white;
        border-radius: 50%;
        text-align: center;
        line-height: 50px;
        font-size: 20px;
        z-index: 999;
        box-shadow: 0 2px 15px rgba(0, 0, 0, 0.2);
        opacity: 0.9;
        transition: all 0.3s ease;
        display: none; /* Сначала скрыта */
    }

    .back-to-top:hover {
        opacity: 1;
        background-color: #C62828;
        transform: translateY(-3px);
    }

    /* Показываем кнопку при прокрутке */
    .back-to-top.visible {
        display: block;
    }

    /* Адаптация для мобильных */
    @media (max-width: 768px) {
        .back-to-top {
            bottom: 20px;
            right: 20px;
            width: 45px;
            height: 45px;
            line-height: 45px;
            font-size: 18px;
        }
    }
</style>

<script>
    // Плавный скролл наверх
    document.querySelector('.back-to-top').addEventListener('click', function(e) {
        e.preventDefault();
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });

    // Показываем кнопку при прокрутке
    window.addEventListener('scroll', function() {
        const backToTopButton = document.querySelector('.back-to-top');
        if (window.pageYOffset > 300) {
            backToTopButton.classList.add('visible');
        } else {
            backToTopButton.classList.remove('visible');
        }
    });
</script>
</body>
</html>