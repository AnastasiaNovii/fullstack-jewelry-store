<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once 'connect_pdo.php';

// Обработка отправки отзыва
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        $errorMessage = "Для отправки отзыва необходимо авторизоваться";
    } else {
        try {
            $productId = (int)$_POST['product_id'];
            $rating = (int)$_POST['rating'];
            $comment = $_POST['comment'];
            $userId = $_SESSION['user_id'];

            // Проверка наличия заказа
            $checkOrder = $pdo->prepare("
                SELECT COUNT(*) 
                FROM orders o
                JOIN order_items oi ON o.id = oi.order_id
                WHERE o.user_id = :userId 
                AND oi.product_id = :productId
            ");
            $checkOrder->execute([
                ':userId' => $userId,
                ':productId' => $productId
            ]);
            
            if ($checkOrder->fetchColumn() == 0) {
                $errorMessage = "Вы можете оставить отзыв только на товары, которые вы заказывали.";
            } else {
                // Проверка существующего отзыва
                $checkReview = $pdo->prepare("
                    SELECT COUNT(*) 
                    FROM product_reviews 
                    WHERE user_id = :userId 
                    AND product_id = :productId
                ");
                $checkReview->execute([
                    ':userId' => $userId,
                    ':productId' => $productId
                ]);
                
                if ($checkReview->fetchColumn() > 0) {
                    $errorMessage = "Вы уже оставляли отзыв на этот товар.";
                } else {
                    // Добавление отзыва
                    $stmt = $pdo->prepare("
                        INSERT INTO product_reviews 
                        (user_id, product_id, rating, comment, status, created_at) 
                        VALUES (:userId, :productId, :rating, :comment, 'pending', NOW())
                    ");
                    $stmt->execute([
                        ':userId' => $userId,
                        ':productId' => $productId,
                        ':rating' => $rating,
                        ':comment' => $comment
                    ]);
                    $successMessage = "Ваш отзыв отправлен на модерацию. Спасибо!";
                }
            }
        } catch (PDOException $e) {
            $errorMessage = "Ошибка базы данных: " . $e->getMessage();
        }
    }
}

// Загрузка категорий из БД (используем display_name для русского названия)
try {
    $stmt = $pdo->query("SELECT name, display_name FROM categories ORDER BY display_name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Ошибка загрузки категорий: " . $e->getMessage());
}

// Получаем параметры
$selectedCategory = $_GET['category'] ?? null;
$selectedProductId = $_GET['product_id'] ?? null;

// Загрузка товаров выбранной категории
$products = null;
if ($selectedCategory) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                p.id, 
                p.name,
                (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as image,
                COALESCE(
                    (SELECT AVG(rating) 
                     FROM product_reviews 
                     WHERE product_id = p.id 
                     AND status = 'approved'
                    ), 0
                ) as avg_rating,
                (SELECT COUNT(*) 
                 FROM product_reviews 
                 WHERE product_id = p.id 
                 AND status = 'approved'
                ) as reviews_count
            FROM products p
            WHERE category = :category
            ORDER BY name
        ");
        $stmt->execute([':category' => $selectedCategory]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        die("Ошибка загрузки товаров: " . $e->getMessage());
    }
}
// Загрузка информации о товаре
$selectedProduct = null;
if ($selectedProductId) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                p.id,
                p.name,
                p.category,
                COALESCE(
                    (SELECT AVG(rating) 
                     FROM product_reviews 
                     WHERE product_id = p.id 
                     AND status = 'approved'
                    ), 0
                ) as avg_rating,
                (SELECT COUNT(*) 
                 FROM product_reviews 
                 WHERE product_id = p.id 
                 AND status = 'approved'
                ) as reviews_count,
                (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as main_image
            FROM products p
            WHERE id = :productId
        ");
        $stmt->execute([':productId' => (int)$selectedProductId]);
        $selectedProduct = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        die("Ошибка загрузки товара: " . $e->getMessage());
    }
}

// Загрузка отзывов
$sort = $_GET['sort'] ?? 'newest';
$allowedSorting = [
    'newest' => 'pr.created_at DESC',
    'highest' => 'pr.rating DESC',
    'lowest' => 'pr.rating ASC'
];
$orderBy = $allowedSorting[$sort] ?? $allowedSorting['newest'];

try {
    $reviewsQuery = "
        SELECT pr.*, u.username, p.name as product_name, 
               (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) as product_image
        FROM product_reviews pr
        JOIN products p ON pr.product_id = p.id
        LEFT JOIN users u ON pr.user_id = u.id
        WHERE pr.status = 'approved'
    ";

    $params = [];
    if ($selectedProductId) {
        $reviewsQuery .= " AND pr.product_id = :productId";
        $params = [':productId' => $selectedProductId];
    }

    $reviewsQuery .= " ORDER BY $orderBy LIMIT 20";
    
    $stmt = $pdo->prepare($reviewsQuery);
    $stmt->execute($params);
    $allReviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Ошибка загрузки отзывов: " . $e->getMessage());
}

function getNumEnding($number, $endings) {
    $n = $number % 100;
    if ($n >= 11 && $n <= 19) return $endings[2];
    $n = $n % 10;
    switch ($n) {
        case 1: return $endings[0];
        case 2:
        case 3:
        case 4: return $endings[1];
        default: return $endings[2];
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Отзывы о ювелирных изделиях | JEWSTORE</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
    :root {
        --gold: #D4AF37;
        --dark-gold: #B79530;
        --light-bg: #FFF9E6;
        --light-gray: #f5f5f5;
        --border-radius: 12px;
        --box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        --transition: all 0.3s ease;
    }

    body {
        font-family: 'Montserrat', sans-serif;
        background: #fafafa;
        color: #333;
        margin: 0;
        line-height: 1.6;
    }

    .container {
        display: flex;
        max-width: 1400px;
        margin: 0 auto;
        padding: 30px 5%;
        gap: 40px;
    }

    .sidebar {
        width: 280px;
        flex-shrink: 0;
        position: sticky;
        top: 20px;
        align-self: flex-start;
    }

    .main-content {
        flex-grow: 1;
        min-width: 0;
    }

    .page-title {
        font-size: 2.2rem;
        color: var(--dark-gold);
        margin-top: 0;
        margin-bottom: 30px;
        font-weight: 600;
    }

    /* Категории */
    .category-menu {
        background: white;
        padding: 25px;
        border-radius: var(--border-radius);
        box-shadow: var(--box-shadow);
    }

    .category-menu h3 {
        font-size: 1.3rem;
        color: var(--dark-gold);
        margin-top: 0;
        margin-bottom: 20px;
        font-weight: 600;
    }

    .category-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .category-item {
        margin-bottom: 12px;
    }

    .category-link {
        display: block;
        padding: 12px 18px;
        color: #444;
        text-decoration: none;
        border-radius: 8px;
        transition: var(--transition);
        font-weight: 500;
    }

    .category-link:hover, 
    .category-link.active {
        background: rgba(212, 175, 55, 0.15);
        color: var(--dark-gold);
    }

    .product-list {
        list-style: none;
        padding-left: 10px;
        margin-top: 10px;
        display: none;
    }

    .category-item.active .product-list {
        display: block;
    }

    .product-item {
        margin-bottom: 8px;
    }

    .product-link {
        display: block;
        padding: 10px 15px 10px 25px;
        color: #666;
        text-decoration: none;
        border-radius: 6px;
        font-size: 0.95rem;
        transition: var(--transition);
        position: relative;
    }

    .product-link:before {
        content: "→";
        position: absolute;
        left: 10px;
        color: var(--gold);
        opacity: 0;
        transition: var(--transition);
    }

    .product-link:hover:before,
    .product-link.active:before {
        opacity: 1;
        left: 12px;
    }

    .product-link:hover,
    .product-link.active {
        background: rgba(212, 175, 55, 0.1);
        color: var(--dark-gold);
        padding-left: 30px;
    }

    .all-reviews-link {
        display: inline-flex;
        align-items: center;
        margin-top: 20px;
        padding: 12px 20px;
        background: rgba(212, 175, 55, 0.1);
        color: var(--dark-gold);
        border-radius: 8px;
        text-decoration: none;
        font-weight: 500;
        transition: var(--transition);
        gap: 8px;
    }

    .all-reviews-link:hover {
        background: rgba(212, 175, 55, 0.2);
        transform: translateY(-2px);
    }

    /* Сортировка */
    .sorting-container {
        margin-bottom: 25px;
        background: white;
        padding: 15px 20px;
        border-radius: var(--border-radius);
        box-shadow: var(--box-shadow);
    }

    .sort-form {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .sort-form label {
        font-weight: 500;
        color: #555;
    }

    .sort-form select {
        padding: 10px 20px;
        border: 1px solid #e0e0e0;
        border-radius: 30px;
        font-size: 0.95rem;
        background: white;
        appearance: none;
        background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="%23D4AF37"><path d="M7 10l5 5 5-5z"/></svg>');
        background-repeat: no-repeat;
        background-position: right 15px center;
        background-size: 12px;
        padding-right: 40px;
        cursor: pointer;
        transition: var(--transition);
    }

    .sort-form select:hover {
        border-color: var(--gold);
    }

    /* Оповещения */
    .alert {
        padding: 16px 20px;
        margin-bottom: 25px;
        border-radius: var(--border-radius);
        font-weight: 500;
        box-shadow: var(--box-shadow);
    }

    .alert-success {
        background: #e8f5e9;
        color: #2e7d32;
        border-left: 4px solid #4caf50;
    }

    .alert-error {
        background: #ffebee;
        color: #c62828;
        border-left: 4px solid #f44336;
    }

    /* Текущий товар */
    .back-link {
        display: inline-flex;
        align-items: center;
        margin-bottom: 20px;
        color: var(--dark-gold);
        text-decoration: none;
        font-weight: 500;
        gap: 8px;
        transition: var(--transition);
    }

    .back-link:hover {
        color: var(--gold);
    }

    .current-product {
        font-size: 1.6rem;
        font-weight: 600;
        margin-bottom: 25px;
        color: #333;
    }

    /* Рейтинг товара */
    .product-rating-summary {
        background: white;
        padding: 30px;
        border-radius: var(--border-radius);
        box-shadow: var(--box-shadow);
        margin-bottom: 40px;
    }

    .summary-header h2 {
        margin-top: 0;
        margin-bottom: 25px;
        color: var(--dark-gold);
        font-size: 1.4rem;
        font-weight: 600;
    }

    .product-image-and-rating {
        display: flex;
        align-items: center;
        gap: 40px;
    }

    .product-image-container {
        width: 150px;
        height: 150px;
        flex-shrink: 0;
        border-radius: var(--border-radius);
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }

    .product-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: var(--transition);
    }

    .product-image-container:hover .product-image {
        transform: scale(1.05);
    }

    .rating-container {
        flex-grow: 1;
    }

    .rating-stars-large {
        font-size: 2.2rem;
        color: var(--gold);
        letter-spacing: 3px;
        margin-bottom: 15px;
    }

    .rating-details {
        display: flex;
        gap: 30px;
        margin-top: 20px;
    }

    .average-rating {
        font-size: 1.3rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .reviews-count {
        color: #666;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .rating-icon {
        font-size: 1.1rem;
        color: var(--gold);
    }

    /* Форма отзыва */
    .review-form-container {
        background: white;
        padding: 30px;
        border-radius: var(--border-radius);
        box-shadow: var(--box-shadow);
        margin-bottom: 40px;
    }

    .review-form-title {
        margin-top: 0;
        margin-bottom: 25px;
        color: var(--dark-gold);
        font-size: 1.4rem;
        font-weight: 600;
    }

    .rating {
        display: flex;
        align-items: center;
        margin-bottom: 20px;
        gap: 10px;
    }

    .rating-legend {
        font-weight: 500;
        color: #555;
    }

    .rating input[type="radio"] {
        display: none;
    }

    .rating label {
        font-size: 2rem;
        color: #e0e0e0;
        cursor: pointer;
        transition: var(--transition);
        line-height: 1;
    }

    .rating input[type="radio"]:checked ~ label,
    .rating label:hover,
    .rating label:hover ~ label {
        color: var(--gold);
    }

    .rating input[type="radio"]:checked + label {
        color: var(--gold);
    }

    .review-textarea {
        width: 100%;
        padding: 18px;
        border: 1px solid #e0e0e0;
        border-radius: var(--border-radius);
        min-height: 150px;
        margin-bottom: 20px;
        font-family: inherit;
        resize: vertical;
        transition: var(--transition);
    }

    .review-textarea:focus {
        border-color: var(--gold);
        outline: none;
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.2);
    }

    .submit-review {
        background: linear-gradient(135deg, var(--gold), var(--dark-gold));
        color: white;
        border: none;
        padding: 14px 30px;
        border-radius: 30px;
        font-family: inherit;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        box-shadow: 0 4px 15px rgba(212, 175, 55, 0.3);
    }

    .submit-review:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 20px rgba(212, 175, 55, 0.4);
    }

    /* Список отзывов */
    .reviews-list h2 {
        color: var(--dark-gold);
        font-size: 1.4rem;
        margin-top: 0;
        margin-bottom: 25px;
        font-weight: 600;
    }

    .reviews-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 25px;
    }

    .review-card {
        background: white;
        padding: 25px;
        border-radius: var(--border-radius);
        box-shadow: var(--box-shadow);
        transition: var(--transition);
        display: flex;
        flex-direction: column;
    }

    .review-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
    }

    .review-meta {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 20px;
        gap: 15px;
    }

    .user-info {
        display: flex;
        flex-direction: column;
        flex-grow: 1;
    }

    .username {
        font-weight: 600;
        color: #333;
    }

    .review-date {
        font-size: 0.85rem;
        color: #888;
    }

    .rating-stars {
        color: var(--gold);
        font-size: 1.2rem;
        white-space: nowrap;
    }

    .product-info {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 15px;
        padding-bottom: 15px;
        border-bottom: 1px solid #f0f0f0;
    }

    .product-image-small {
        width: 60px;
        height: 60px;
        border-radius: 8px;
        object-fit: cover;
        flex-shrink: 0;
    }

    .product-name {
        font-weight: 600;
        color: var(--dark-gold);
        margin: 0;
        font-size: 1rem;
    }

    .review-text {
        margin: 0;
        line-height: 1.7;
        color: #444;
        flex-grow: 1;
    }

    .no-reviews {
        background: white;
        padding: 40px;
        text-align: center;
        border-radius: var(--border-radius);
        box-shadow: var(--box-shadow);
        color: #666;
    }

    .no-reviews-icon {
        font-size: 3rem;
        color: var(--gold);
        margin-bottom: 20px;
    }

    /* Адаптивность */
    @media (max-width: 1200px) {
        .container {
            gap: 30px;
        }
        
        .sidebar {
            width: 240px;
        }
    }

    @media (max-width: 992px) {
        .container {
            flex-direction: column;
        }
        
        .sidebar {
            width: 100%;
            position: static;
        }
        
        .product-image-and-rating {
            flex-direction: column;
            align-items: flex-start;
            gap: 25px;
        }

        .rating-details {
            flex-direction: column;
            gap: 10px;
        }
    }

    @media (max-width: 768px) {
        .container {
            padding: 20px;
        }

        .reviews-grid {
            grid-template-columns: 1fr;
        }

        .page-title {
            font-size: 1.8rem;
        }

        .review-card {
            padding: 20px;
        }
    }

    @media (max-width: 480px) {
        .rating label {
            font-size: 1.8rem;
        }

        .review-form-container {
            padding: 20px;
        }

        .product-rating-summary {
            padding: 25px;
        }

        .product-image-container {
            width: 120px;
            height: 120px;
        }
    }
    </style>
</head>
<body>

<?php include('header.php'); ?>

    <div class="container">
        <aside class="sidebar">
            <div class="category-menu">
                <h3>Категории товаров</h3>
                <ul class="category-list">
                    <?php foreach ($categories as $category): ?>
                        <li class="category-item <?= ($selectedCategory == $category['name'] && $products) ? 'active' : '' ?>">
                            <a href="?category=<?= htmlspecialchars($category['name']) ?>" 
                            class="category-link <?= ($selectedCategory == $category['name']) ? 'active' : '' ?>">
                                <?= htmlspecialchars($category['display_name']) ?>
                            </a>
                            
                            <?php if ($selectedCategory == $category['name'] && $products): ?>
                                <ul class="product-list">
                                    <?php foreach ($products as $product): ?>
                                        <li class="product-item">
                                            <a href="?category=<?= htmlspecialchars($category['name']) ?>&product_id=<?= $product['id'] ?>" 
                                            class="product-link <?= ($selectedProductId == $product['id']) ? 'active' : '' ?>">
                                                <?= htmlspecialchars($product['name']) ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="?" class="all-reviews-link">
                    <i class="fas fa-list"></i> Все отзывы
                </a>
            </div>
        </aside>
        
        <main class="main-content">
            <h1 class="page-title">
                <?= $selectedProduct ? 'Отзывы о товаре' : 'Отзывы покупателей' ?>
            </h1>
            
            <?php if (!isset($_GET['category']) && !isset($_GET['product_id'])): ?>
            <div class="sorting-container">
                <form method="GET" class="sort-form">
                    <label for="sort">Сортировка:</label>
                    <select name="sort" id="sort" onchange="this.form.submit()">
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Сначала новые</option>
                        <option value="highest" <?= $sort === 'highest' ? 'selected' : '' ?>>По убыванию рейтинга</option>
                        <option value="lowest" <?= $sort === 'lowest' ? 'selected' : '' ?>>По возрастанию рейтинга</option>
                    </select>
                </form>
            </div>
            <?php endif; ?>

            <?php if (isset($successMessage)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($successMessage) ?>
                </div>
            <?php elseif (isset($errorMessage)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($errorMessage) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($selectedProductId && $selectedProduct): ?>
                <a href="?category=<?= htmlspecialchars($selectedCategory) ?>" class="back-link">
                    <i class="fas fa-arrow-left"></i> Назад к списку товаров
                </a>
                <div class="current-product">
                    <?= htmlspecialchars($selectedProduct['name']) ?>
                </div>
                
                <div class="product-rating-summary">
                    <div class="summary-header">
                        <h2>Рейтинг товара</h2>
                        <div class="product-image-and-rating">
                            <?php if ($selectedProduct['main_image']): ?>
                                <div class="product-image-container">
                                    <img src="<?= htmlspecialchars($selectedProduct['main_image']) ?>" 
                                    alt="<?= htmlspecialchars($selectedProduct['name']) ?>" class="product-image">
                                </div>
                            <?php endif; ?>
                            <div class="rating-container">
                                <div class="rating-stars-large">
                                    <?= str_repeat('★', round($selectedProduct['avg_rating'])) ?>
                                    <?= str_repeat('☆', 5 - round($selectedProduct['avg_rating'])) ?>
                                </div>
                                <div class="rating-details">
                                    <div class="average-rating">
                                        <i class="fas fa-star rating-icon"></i>
                                        <?= number_format($selectedProduct['avg_rating'], 1) ?> из 5
                                    </div>
                                    <div class="reviews-count">
                                        <i class="fas fa-comment rating-icon"></i>
                                        <?= $selectedProduct['reviews_count'] ?> 
                                        <?= getNumEnding($selectedProduct['reviews_count'], ['отзыв', 'отзыва', 'отзывов']) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="review-section">
                <?php if ($selectedProductId): ?>
                    <div class="review-form-container">
                        <h2 class="review-form-title">
                            Оставить отзыв
                        </h2>
                        <form method="POST">
                            <div class="rating">
                                <span class="rating-legend">Ваша оценка:</span>
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <input type="radio" name="rating" value="<?= $i ?>" id="star<?= $i ?>">
                                    <label for="star<?= $i ?>">★</label>
                                <?php endfor; ?>
                            </div>
                            <textarea class="review-textarea" name="comment" placeholder="Поделитесь вашим мнением о товаре..." required></textarea>
                            <input type="hidden" name="product_id" value="<?= $selectedProductId ?>">
                            <button type="submit" name="submit_review" class="submit-review">
                                <i class="fas fa-paper-plane"></i> Отправить отзыв
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
                
                <div class="reviews-list">
                    <h2>
                        <?= ($selectedProductId) ? 'Отзывы покупателей' : 'Последние отзывы' ?>
                    </h2>
                    
                    <?php if (!empty($allReviews)): ?>
                        <div class="reviews-grid">
                            <?php foreach ($allReviews as $review): ?>
                                <div class="review-card">
                                    <?php if (!$selectedProductId && !empty($review['product_image'])): ?>
                                        <div class="product-info">
                                            <img src="<?= htmlspecialchars($review['product_image']) ?>" 
                                                 alt="<?= htmlspecialchars($review['product_name']) ?>" 
                                                 class="product-image-small">
                                            <div class="product-name"><?= htmlspecialchars($review['product_name']) ?></div>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="review-meta">
                                        <div class="user-info">
                                            <span class="username">
                                                <?= htmlspecialchars($review['username'] ?? 'Анонимный покупатель') ?>
                                            </span>
                                            <span class="review-date">
                                                <?= date('d.m.Y', strtotime($review['created_at'])) ?>
                                            </span>
                                        </div>
                                        <div class="product-rating">
                                            <div class="rating-stars">
                                                <?= str_repeat('★', $review['rating']) ?>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="review-text"><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-reviews">
                            <div class="no-reviews-icon">
                                <i class="far fa-comment-dots"></i>
                            </div>
                            <p><?= ($selectedProductId) ? 'Пока нет отзывов об этом товаре. Будьте первым!' : 'Отзывы не найдены' ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    <?php include('footer.php'); ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Раскрытие/скрытие списка товаров при клике на категорию
            document.querySelectorAll('.category-link').forEach(link => {
                link.addEventListener('click', function(e) {
                    const categoryItem = this.closest('.category-item');
                    const productList = categoryItem.querySelector('.product-list');
                    
                    if (productList) {
                        e.preventDefault();
                        categoryItem.classList.toggle('active');
                    }
                });
            });
        });
    </script>
</body>
</html>