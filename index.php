<?php
session_start();
require_once 'connect_pdo.php';

// Получаем категории из БД
$categories = [];
try {
    $stmt = $pdo->query("SELECT id, name, display_name FROM categories");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Ошибка получения категорий: " . $e->getMessage());
}

$popular = $pdo->query("
    SELECT p.*, 
           COALESCE(SUM(oi.quantity), 0) as total_sold,
           (SELECT image_url FROM product_images 
            WHERE product_id = p.id 
            ORDER BY id ASC 
            LIMIT 1) as main_image
    FROM products p
    LEFT JOIN order_items oi ON p.id = oi.product_id
    GROUP BY p.id
    HAVING total_sold > 0
    ORDER BY total_sold DESC 
    LIMIT 3
")->fetchAll();

$newProducts = $pdo->query("
    SELECT p.*, 
           (SELECT image_url FROM product_images 
            WHERE product_id = p.id 
            ORDER BY id ASC 
            LIMIT 1) as main_image
    FROM products p
    WHERE p.is_new = 1
    ORDER BY p.created_at DESC
")->fetchAll(); 

$heroSlides = [
    [
        'title' => 'JEWSTORE',
        'subtitle' => 'Ювелирные украшения ручной работы',
        'text' => 'Уникальные дизайны от лучших мастеров',
        'btn_text' => 'Смотреть коллекцию',
        'btn_link' => 'catalog.php',
        'image' => 'img/hero-slide1.jpg'
    ],
    [
        'title' => 'Свадебная коллекция',
        'subtitle' => 'Идеальные украшения для вашего дня',
        'text' => 'Элегантность и роскошь в каждой детали',
        'btn_text' => 'Выбрать украшения',
        'btn_link' => 'wedding.php',
        'image' => 'img/hero-slide2.jpg'
    ],
    [
        'title' => 'Новые поступления',
        'subtitle' => 'Свежие идеи для вашего образа',
        'text' => 'Последние тенденции ювелирной моды',
        'btn_text' => 'Смотреть новинки',
        'btn_link' => 'new_products.php',
        'image' => 'img/hero-slide3.jpg'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <title>JEWSTORE - Ювелирные украшения</title>
    <style>
        :root {
            --gold: #D4AF37;
            --dark-gold: #C5A220;
            --light-blue: #e6f7ff; 
            --light-gray: #f8f9fa; 
            --shadow: 0 10px 30px rgba(0,0,0,0.1);
            --transition: all 0.4s cubic-bezier(0.65, 0, 0.35, 1);
        }

        body {
            font-family: 'Montserrat', sans-serif;
            line-height: 1.6;
            overflow-x: hidden;
            background-color: #f9f9f9;
            color: #333;
            background-image: url('https://images.unsplash.com/photo-1611591437281-460bfbe1220a?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-attachment: fixed;
            background-size: cover;
            background-position: center;
            background-blend-mode: overlay;
            background-color: rgba(255, 255, 255, 0.9);
        }

        /* Герой-слайдер */
        .hero-slider {
            position: relative;
            width: 100%;
            height: 90vh;
            margin-top: 7px;
            min-height: 600px;
            overflow: hidden;
        }

        .hero-slide {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            opacity: 0;
            transition: opacity 1.2s ease-in-out, transform 1.2s cubic-bezier(0.22, 1, 0.36, 1);
            background-size: cover;
            background-position: center;
            z-index: 1;
            transform: scale(1.05);
        }

        .hero-slide.active {
            opacity: 1;
            transform: scale(1);
            z-index: 2;
        }

        .hero-slide::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.3);
            z-index: 1;
        }

        .hero-content {
            position: relative;
            z-index: 3;
            max-width: 1200px;
            margin: 0 auto;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 0 15%;
            color: white;
            transform: translateY(50px);
            opacity: 0;
            transition: all 1s ease 0.3s;
        }

        .hero-slide.active .hero-content {
            transform: translateY(0);
            opacity: 1;
        }

        .hero-content h1 {
            font-family: 'Playfair Display', serif;
            font-size: 3.5rem;
            margin-bottom: 1rem;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }

        .hero-content h2 {
            font-size: 1.5rem;
            font-weight: 400;
            margin-bottom: 1.5rem;
            text-shadow: 0 2px 5px rgba(0,0,0,0.3);
        }

        .hero-content p {
            font-size: 1.1rem;
            max-width: 600px;
            margin-bottom: 2.5rem;
            text-shadow: 0 1px 3px rgba(0,0,0,0.3);
        }

        .hero-btn {
            display: inline-block;
            width: fit-content;
            padding: 15px 40px;
            background: linear-gradient(45deg, var(--gold), var(--dark-gold));
            color: white;
            text-decoration: none;
            font-weight: 600;
            border-radius: 30px;
            transition: var(--transition);
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.9rem;
        }

        .hero-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.3);
        }

        .hero-nav {
            position: absolute;
            bottom: 40px;
            left: 0;
            right: 0;
            z-index: 4;
            display: flex;
            justify-content: center;
            gap: 10px;
        }

        .hero-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: rgba(255,255,255,0.5);
            cursor: pointer;
            transition: var(--transition);
        }

        .hero-dot.active {
            background: var(--gold);
            transform: scale(1.3);
        }

        .hero-arrows {
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            transform: translateY(-50%);
            display: flex;
            justify-content: space-between;
            padding: 0 3%;
            z-index: 4;
            pointer-events: none;
        }

        .hero-arrow {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            pointer-events: all;
            transition: var(--transition);
            backdrop-filter: blur(5px);
            border: none;
            color: white;
            font-size: 1.2rem;
        }

        .hero-arrow:hover {
            background: var(--gold);
            transform: scale(1.1);
        }

        /* Стили для продуктовых слайдеров */
        .slider-section {
            position: relative;
            padding: 80px 0;
            overflow: hidden;
            background-color: rgba(255, 255, 255, 0.95);
            margin: 40px 0;
            border-radius: 15px;
            box-shadow: var(--shadow);
        }

        .slider-header {
            text-align: center;
            margin-bottom: 50px;
            padding: 0 20px;
        }

        .slider-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            color: var(--gold);
            margin-bottom: 10px;
            position: relative;
            display: inline-block;
        }

        .slider-header h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: var(--gold);
            border-radius: 3px;
        }

        .slider-header span {
            font-size: 1.1rem;
            color: #666;
            display: block;
            margin-top: 15px;
        }

        .slider-container {
            max-width: 1400px;
            margin: 0 auto;
            position: relative;
        }

        .slider-track {
            display: flex;
            transition: var(--transition);
            will-change: transform;
        }

        .slider-item {
            min-width: 100%;
            padding: 0 40px;
            display: flex;
            align-items: center;
            gap: 50px;
        }

        .slider-content {
            flex: 1;
            padding: 40px;
            background: rgba(255,255,255,0.95);
            border-radius: 15px;
            box-shadow: var(--shadow);
            transform: translateX(-30px);
            opacity: 0;
            transition: var(--transition);
        }

        .slider-item.active .slider-content {
            transform: translateX(0);
            opacity: 1;
        }

        .slider-image {
            flex: 1;
            height: 400px;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow);
            position: relative;
            transform: translateX(30px);
            opacity: 0;
            transition: var(--transition);
        }

        .slider-item.active .slider-image {
            transform: translateX(0);
            opacity: 1;
        }

        .slider-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .slider-item:hover .slider-image img {
            transform: scale(1.05);
        }

        .slider-content h3 {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: var(--gold);
            margin-bottom: 15px;
        }

        .slider-content p {
            margin-bottom: 25px;
            color: #555;
        }

        .slider-price {
            font-size: 1.5rem;
            font-weight: 600;
            color: #222;
            margin-bottom: 25px;
        }

        .slider-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 35px;
            background: linear-gradient(45deg, var(--gold), var(--dark-gold));
            color: white;
            border-radius: 30px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(212, 175, 55, 0.3);
        }

        .slider-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(212, 175, 55, 0.4);
        }

        .slider-nav {
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            transform: translateY(-50%);
            display: flex;
            justify-content: space-between;
            padding: 0 20px;
            pointer-events: none;
        }

        .nav-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            pointer-events: all;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: var(--transition);
            border: none;
            color: var(--gold);
            font-size: 1.2rem;
        }

        .nav-btn:hover {
            background: var(--gold);
            color: white;
            transform: scale(1.1);
        }

        .slider-dots {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 40px;
        }

        .dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #ddd;
            cursor: pointer;
            transition: var(--transition);
        }

        .dot.active {
            background: var(--gold);
            transform: scale(1.2);
        }

        /* Специфичные стили для каждого слайдера */
        .popular-slider {
            background: rgba(248, 249, 250, 0.95);
        }

        .new-slider {
            background: rgba(230, 247, 255, 0.95);
        }

        /* Стили для категорий */
        .categories-section {
            max-width: 1200px;
            margin: 80px auto;
            padding: 0 20px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 40px 20px;
            box-shadow: var(--shadow);
        }

        .categories-section h3 {
            text-align: center;
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: var(--gold);
            margin-bottom: 40px;
            position: relative;
        }

        .categories-section h3::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: var(--gold);
            border-radius: 3px;
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 25px;
        }

        .section {
            padding: 80px 0;
            position: relative;
        }

        .section-light {
            background-color: rgba(255, 255, 255, 0.95);
        }

        .section-gold {
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.1), rgba(212, 175, 55, 0.05));
        }        .benefits {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }

        .benefit-item {
            text-align: center;
            padding: 30px 20px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .benefit-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }

        .benefit-icon {
            width: 70px;
            height: 70px;
            margin: 0 auto 20px;
            background: var(--light-gold);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gold);
            font-size: 1.8rem;
        }

        .benefit-title {
            font-weight: 600;
            margin-bottom: 10px;
            font-size: 1.2rem;
        }

        .benefit-text {
            color: #666;
            font-size: 0.95rem;
        }

        .category-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .category-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.1), rgba(212, 175, 55, 0.05));
            opacity: 0;
            transition: var(--transition);
            z-index: -1;
        }

        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }

        .category-card:hover::before {
            opacity: 1;
        }

        .category-card a {
            display: block;
            padding: 30px 20px;
            text-decoration: none;
            color: #333;
            font-weight: 600;
            font-size: 1.1rem;
            transition: var(--transition);
        }

        .category-card:hover a {
            color: var(--gold);
        }

        /* Адаптация для планшетов */
        @media (max-width: 1024px) {
            .hero-slider {
                height: 70vh;
                min-height: 500px;
            }
            
            .hero-content h1 {
                font-size: 2.5rem;
            }
            
            .hero-content h2 {
                font-size: 1.2rem;
            }
            
            .slider-item {
                flex-direction: column;
                gap: 30px;
                padding: 0 20px;
                max-height: 520px;
            }

            .slider-content {
                order: 2;
                padding: 30px;
                transform: translateY(30px);
                flex: inherit;

            }

            .slider-image {
                order: 1;
                height: 350px;
                width: 100%;
                max-width: 500px;
                margin: 0 auto;
                transform: translateY(-30px);
            }

            .slider-item.active .slider-content {
                transform: translateY(0);
            }

            .slider-item.active .slider-image {
                transform: translateY(0);
            }

            .slider-header h2 {
                font-size: 2.2rem;
            }
        }

        /* Адаптация для мобильных */
        @media (max-width: 768px) {
            body {
                background-image: none;
                background-color: #f9f9f9;
            }
            
            .hero-slider {
                height: 60vh;
                min-height: 400px;
            }
            
            .hero-content h1 {
                font-size: 2rem;
                margin-bottom: 0.5rem;
            }
            
            .hero-content {
                padding: 0 8%;
                text-align: center;
                align-items: center;
            }
            
            .hero-content h2 {
                font-size: 1.1rem;
                margin-bottom: 1rem;
            }
            
            .hero-content p {
                font-size: 0.95rem;
                margin-bottom: 1.5rem;
            }
            
            .hero-btn {
                padding: 12px 25px;
                font-size: 0.8rem;
            }
            
            .hero-nav {
                bottom: 15px;
            }

            .slider-section {
                padding: 40px 0;
                margin: 20px 0;
                border-radius: 0;
            }

            .slider-header h2 {
                font-size: 1.8rem;
                margin-bottom: 5px;
            }

            .slider-header span {
                font-size: 0.95rem;
                margin-top: 10px;
            }

            .slider-content {
                padding: 20px;
                flex: inherit;
            }

            .slider-content h3 {
                font-size: 1.5rem;
                margin-bottom: 10px;
            }

            .slider-content p {
                font-size: 0.9rem;
                margin-bottom: 15px;
            }

            .slider-price {
                font-size: 1.3rem;
                margin-bottom: 15px;
            }

            .slider-image {
                height: 250px;
            }

            .slider-btn {
                padding: 10px 25px;
                font-size: 0.9rem;
            }

            .nav-btn {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }

            .categories-section {
                margin: 40px auto;
                padding: 30px 15px;
                border-radius: 0;
            }

            .categories-section h3 {
                font-size: 1.8rem;
                margin-bottom: 30px;
            }

            .categories-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 15px;
            }

            .category-card a {
                padding: 20px 15px;
                font-size: 1rem;
            }
        }

        @media (max-width: 480px) {
            .hero-slider {
                height: 80vh;
                min-height: 300px;
            }
            
            .hero-content h1 {
                font-size: 1.6rem;
            }

            .hero-arrows {
                display: flex;
                justify-content: center;
                top: 400px;
            }
            
            .hero-content h2 {
                font-size: 1rem;
            }
            
            .hero-content p {
                font-size: 0.9rem;
                margin-bottom: 1rem;
            }
            
            .hero-btn {
                padding: 10px 20px;
                font-size: 0.75rem;
            }

            .slider-section {
                padding: 30px 0;
            }

            .slider-header h2 {
                font-size: 1.5rem;
            }

            .slider-content {
                padding: 15px;
                flex: inherit;
            }

            .slider-image {
                height: 200px;
            }

            .slider-content h3 {
                font-size: 1.3rem;
            }

            .slider-price {
                font-size: 1.2rem;
            }

            .slider-btn {
                padding: 8px 20px;
                font-size: 0.8rem;
            }

            .categories-grid {
                grid-template-columns: 1fr 1fr;
            }

            .category-card a {
                padding: 15px 10px;
                font-size: 0.9rem;
            }
        }

        @media (max-width: 360px) {
            .categories-grid {
                grid-template-columns: 1fr;
            }
            
            .slider-item {
                padding: 0 15px;
            }
            
            .nav-btn {
                width: 35px;
                height: 35px;
                font-size: 0.9rem;
            }
            
            
        }
    </style>
</head>
<body>
    <? include('header.php'); ?>

    <main>
        <!-- Новый герой-слайдер -->
        <section class="hero-slider">
            <?php foreach ($heroSlides as $index => $slide): ?>
                <div class="hero-slide <?= $index === 0 ? 'active' : '' ?>" 
                     style="background-image: url('<?= $slide['image'] ?>')">
                    <div class="hero-content">
                        <h1><?= $slide['title'] ?></h1>
                        <h2><?= $slide['subtitle'] ?></h2>
                        <p><?= $slide['text'] ?></p>
                        <a href="<?= $slide['btn_link'] ?>" class="hero-btn"><?= $slide['btn_text'] ?></a>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div class="hero-nav">
                <?php foreach ($heroSlides as $index => $slide): ?>
                    <div class="hero-dot <?= $index === 0 ? 'active' : '' ?>" data-index="<?= $index ?>"></div>
                <?php endforeach; ?>
            </div>
            
            <div class="hero-arrows">
                <button class="hero-arrow prev-arrow"><i class="fas fa-chevron-left"></i></button>
                <button class="hero-arrow next-arrow"><i class="fas fa-chevron-right"></i></button>
            </div>
        </section>

        <!-- Популярные товары -->
        <section class="slider-section popular-slider">
            <div class="slider-header">
                <h2>ТОП COLLECTION</h2>
                <span>JEW STORE</span>
            </div>

            <div class="slider-container">
                <div class="slider-track" id="popular-track">
                    <?php if (!empty($popular)): ?>
                        <?php foreach($popular as $index => $product): ?>
                            <div class="slider-item <?= $index === 0 ? 'active' : '' ?>" data-index="<?= $index ?>">
                                <div class="slider-content">
                                    <h3><?= htmlspecialchars($product['name']) ?></h3>
                                    <p class="slider-price"><?= number_format($product['price'], 0, ',', ' ') ?> руб.</p>
                                    <p><?= htmlspecialchars(mb_substr($product['description'] ?? 'Эксклюзивное ювелирное изделие от JEWSTORE', 0, 150)) ?>...</p>
                                    <a href="product.php?id=<?= $product['id'] ?>" class="slider-btn">
                                        Подробнее <i class="fas fa-chevron-right"></i>
                                    </a>
                                </div>
                                <div class="slider-image">
                                <img src="<?= htmlspecialchars($product['main_image'] ?? 'images/no-image.jpg') ?>" 
                                    alt="<?= htmlspecialchars($product['name']) ?>"
                                    onerror="this.src='img/no-image.jpg'">                                
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="slider-item active" data-index="0">
                            <div class="slider-content">
                                <h3>Популярные товары</h3>
                                <p class="slider-price">Скоро здесь появятся наши хиты продаж!</p>
                                <p>Следите за обновлениями нашей коллекции</p>
                                <a href="catalog.php" class="slider-btn">
                                    Перейти в каталог <i class="fas fa-chevron-right"></i>
                                </a>
                            </div>
                            <div class="slider-image">
                                <img src="img/no-image.jpg" alt="Нет изображения">
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="slider-nav">
                    <button class="nav-btn prev-btn" aria-label="Previous slide">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="nav-btn next-btn" aria-label="Next slide">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>

                <div class="slider-dots" id="popular-dots">
                    <?php for($i = 0; $i < max(count($popular), 1); $i++): ?>
                        <div class="dot <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>"></div>
                    <?php endfor; ?>
                </div>
            </div>
        </section>


        <!-- Новинки -->
        <section class="slider-section new-slider">
            <div class="slider-header">
                <h2>НОВИНКИ</h2>
                <span>Самые свежие поступления</span>
            </div>

            <div class="slider-container">
                <div class="slider-track" id="new-track">
                    <?php if (!empty($newProducts)): ?>
                        <?php foreach($newProducts as $index => $product): ?>
                            <div class="slider-item <?= $index === 0 ? 'active' : '' ?>" data-index="<?= $index ?>">
                                <div class="slider-content">
                                    <h3><?= htmlspecialchars($product['name']) ?></h3>
                                    <p class="slider-price"><?= number_format($product['price'], 0, ',', ' ') ?> руб.</p>
                                    <p><?= htmlspecialchars(mb_substr($product['description'] ?? 'Новое эксклюзивное ювелирное изделие', 0, 150)) ?>...</p>
                                    <a href="product.php?id=<?= $product['id'] ?>" class="slider-btn">
                                        Подробнее <i class="fas fa-chevron-right"></i>
                                    </a>
                                </div>
                                <div class="slider-image">
                                <img src="<?= htmlspecialchars($product['main_image'] ?? 'images/no-image.jpg') ?>" 
                                    alt="<?= htmlspecialchars($product['name']) ?>"
                                    onerror="this.src='img/no-image.jpg'">                                
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="slider-item active" data-index="0">
                            <div class="slider-content">
                                <h3>Новые поступления</h3>
                                <p class="slider-price">Скоро здесь появятся наши новинки!</p>
                                <p>Мы постоянно обновляем нашу коллекцию</p>
                                <a href="catalog.php" class="slider-btn">
                                    Перейти в каталог <i class="fas fa-chevron-right"></i>
                                </a>
                            </div>
                            <div class="slider-image">
                                <img src="img/no-image.jpg" alt="Нет изображения">
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="slider-nav">
                    <button class="nav-btn prev-btn" aria-label="Previous slide">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button class="nav-btn next-btn" aria-label="Next slide">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>

                <div class="slider-dots" id="new-dots">
                    <?php for($i = 0; $i < max(count($newProducts), 1); $i++): ?>
                        <div class="dot <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>"></div>
                    <?php endfor; ?>
                </div>
            </div>
        </section>

         <!-- Наши преимущества -->
         <section class="section section-gold">
            <div class="container">
                <h2 class="section-title">Почему выбирают нас</h2>
                <span class="section-subtitle">Наши преимущества</span>
                
                <div class="benefits">
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-gem"></i>
                        </div>
                        <h3 class="benefit-title">Качество материалов</h3>
                        <p class="benefit-text">Используем только драгоценные металлы и камни высшего качества</p>
                    </div>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-handshake"></i>
                        </div>
                        <h3 class="benefit-title">Гарантия подлинности</h3>
                        <p class="benefit-text">Все изделия сопровождаются сертификатами подлинности</p>
                    </div>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-truck"></i>
                        </div>
                        <h3 class="benefit-title">Быстрая доставка</h3>
                        <p class="benefit-text">Доставка по всей России от 1 дня с надежной упаковкой</p>
                    </div>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h3 class="benefit-title">Поддержка 24/7</h3>
                        <p class="benefit-text">Наши консультанты всегда готовы помочь с выбором</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <? include('footer.php'); ?>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Класс для управления герой-слайдером
        class HeroSlider {
            constructor() {
                this.slides = document.querySelectorAll('.hero-slide');
                this.dots = document.querySelectorAll('.hero-dot');
                this.prevBtn = document.querySelector('.prev-arrow');
                this.nextBtn = document.querySelector('.next-arrow');
                this.currentIndex = 0;
                this.interval = 6000;
                this.intervalId = null;
                this.isAnimating = false;
                this.touchStartX = 0;
                this.touchEndX = 0;
                
                this.init();
            }
            
            init() {
                if (this.slides.length === 0) return;
                
                // Автопрокрутка
                this.startAutoPlay();
                
                // Обработчики событий
                if (this.prevBtn) this.prevBtn.addEventListener('click', () => this.prev());
                if (this.nextBtn) this.nextBtn.addEventListener('click', () => this.next());
                
                this.dots.forEach(dot => {
                    dot.addEventListener('click', () => {
                        const index = parseInt(dot.dataset.index);
                        this.goTo(index);
                    });
                });
                
                // Свайпы для мобильных
                document.querySelector('.hero-slider').addEventListener('touchstart', (e) => {
                    this.touchStartX = e.changedTouches[0].screenX;
                    this.pause();
                }, {passive: true});
                
                document.querySelector('.hero-slider').addEventListener('touchend', (e) => {
                    this.touchEndX = e.changedTouches[0].screenX;
                    this.handleSwipe();
                    this.resume();
                }, {passive: true});
                
                // Пауза при наведении
                document.querySelector('.hero-slider').addEventListener('mouseenter', () => this.pause());
                document.querySelector('.hero-slider').addEventListener('mouseleave', () => this.resume());
            }
            
            updateSlider() {
                // Обновляем активные слайды
                this.slides.forEach((slide, index) => {
                    slide.classList.toggle('active', index === this.currentIndex);
                });
                
                // Обновляем точки навигации
                this.dots.forEach((dot, index) => {
                    dot.classList.toggle('active', index === this.currentIndex);
                });
            }
            
            next() {
                if (this.isAnimating) return;
                this.isAnimating = true;
                
                this.currentIndex = (this.currentIndex + 1) % this.slides.length;
                this.updateSlider();
                
                setTimeout(() => {
                    this.isAnimating = false;
                }, 1200);
            }
            
            prev() {
                if (this.isAnimating) return;
                this.isAnimating = true;
                
                this.currentIndex = (this.currentIndex - 1 + this.slides.length) % this.slides.length;
                this.updateSlider();
                
                setTimeout(() => {
                    this.isAnimating = false;
                }, 1200);
            }
            
            goTo(index) {
                if (this.isAnimating || index === this.currentIndex) return;
                this.isAnimating = true;
                
                this.currentIndex = index;
                this.updateSlider();
                
                setTimeout(() => {
                    this.isAnimating = false;
                }, 1200);
            }
            
            handleSwipe() {
                const threshold = 50;
                const difference = this.touchStartX - this.touchEndX;
                
                if (difference > threshold) {
                    this.next(); // Свайп влево
                } else if (difference < -threshold) {
                    this.prev(); // Свайп вправо
                }
            }
            
            startAutoPlay() {
                this.intervalId = setInterval(() => this.next(), this.interval);
            }
            
            pause() {
                if (this.intervalId) {
                    clearInterval(this.intervalId);
                    this.intervalId = null;
                }
            }
            
            resume() {
                if (!this.intervalId) {
                    this.startAutoPlay();
                }
            }
        }
        
        // Класс для управления продуктовыми слайдерами
        class ProductSlider {
            constructor(trackId, dotsId, autoPlay = true, interval = 5000) {
                this.track = document.getElementById(trackId);
                this.dotsContainer = document.getElementById(dotsId);
                this.slides = this.track.querySelectorAll('.slider-item');
                this.dots = this.dotsContainer ? this.dotsContainer.querySelectorAll('.dot') : [];
                this.prevBtn = this.track.closest('.slider-container').querySelector('.prev-btn');
                this.nextBtn = this.track.closest('.slider-container').querySelector('.next-btn');
                this.currentIndex = 0;
                this.autoPlay = autoPlay;
                this.interval = interval;
                this.intervalId = null;
                this.isAnimating = false;
                this.touchStartX = 0;
                this.touchEndX = 0;
                
                this.init();
            }
            
            init() {
                if (this.slides.length === 0) return;
                
                // Активируем первый слайд
                this.slides[0].classList.add('active');
                
                // Настройка обработчиков событий
                if (this.prevBtn) this.prevBtn.addEventListener('click', () => this.prev());
                if (this.nextBtn) this.nextBtn.addEventListener('click', () => this.next());
                
                // Настройка точек навигации
                this.dots.forEach(dot => {
                    dot.addEventListener('click', () => {
                        const index = parseInt(dot.dataset.index);
                        this.goTo(index);
                    });
                });
                
                // Настройка свайпов для мобильных устройств
                this.track.addEventListener('touchstart', (e) => {
                    this.touchStartX = e.changedTouches[0].screenX;
                    this.pause();
                }, {passive: true});
                
                this.track.addEventListener('touchend', (e) => {
                    this.touchEndX = e.changedTouches[0].screenX;
                    this.handleSwipe();
                    this.resume();
                }, {passive: true});
                
                // Пауза при наведении
                this.track.addEventListener('mouseenter', () => this.pause());
                this.track.addEventListener('mouseleave', () => this.resume());
                
                // Запуск автопрокрутки
                if (this.autoPlay) this.startAutoPlay();
            }
            
            updateSlider() {
                // Обновляем позицию трека
                this.track.style.transform = `translateX(-${this.currentIndex * 100}%)`;
                
                // Обновляем активные слайды
                this.slides.forEach((slide, index) => {
                    slide.classList.toggle('active', index === this.currentIndex);
                });
                
                // Обновляем точки навигации
                this.dots.forEach((dot, index) => {
                    dot.classList.toggle('active', index === this.currentIndex);
                });
            }
            
            next() {
                if (this.isAnimating) return;
                this.isAnimating = true;
                
                this.currentIndex = (this.currentIndex + 1) % this.slides.length;
                this.updateSlider();
                
                setTimeout(() => {
                    this.isAnimating = false;
                }, 400);
            }
            
            prev() {
                if (this.isAnimating) return;
                this.isAnimating = true;
                
                this.currentIndex = (this.currentIndex - 1 + this.slides.length) % this.slides.length;
                this.updateSlider();
                
                setTimeout(() => {
                    this.isAnimating = false;
                }, 400);
            }
            
            goTo(index) {
                if (this.isAnimating || index === this.currentIndex) return;
                this.isAnimating = true;
                
                this.currentIndex = index;
                this.updateSlider();
                
                setTimeout(() => {
                    this.isAnimating = false;
                }, 400);
            }
            
            handleSwipe() {
                const threshold = 50;
                const difference = this.touchStartX - this.touchEndX;
                
                if (difference > threshold) {
                    this.next(); // Свайп влево
                } else if (difference < -threshold) {
                    this.prev(); // Свайп вправо
                }
            }
            
            startAutoPlay() {
                this.intervalId = setInterval(() => this.next(), this.interval);
            }
            
            pause() {
                if (this.intervalId) {
                    clearInterval(this.intervalId);
                    this.intervalId = null;
                }
            }
            
            resume() {
                if (this.autoPlay && !this.intervalId) {
                    this.startAutoPlay();
                }
            }
        }
        
        // Инициализация всех слайдеров
        const heroSlider = new HeroSlider();
        const popularSlider = new ProductSlider('popular-track', 'popular-dots');
        const newSlider = new ProductSlider('new-track', 'new-dots');
    });
    </script>
</body>
</html>