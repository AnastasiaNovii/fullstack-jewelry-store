<?php
require_once 'connect_pdo.php';

// Получаем категории из БД
$categories = [];
try {
    $stmt = $pdo->query("SELECT id, name, display_name FROM categories");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Ошибка получения категорий: " . $e->getMessage());
}

// Обработка формы подписки
$subscribeStatus = '';
$subscribeMessage = '';
$submittedPhone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['phone'])) {
    $submittedPhone = trim($_POST['phone']);
    
    // Проверка формата телефона
    if (!preg_match('/^\+7\d{10}$/', $submittedPhone)) {
        $subscribeStatus = 'error';
        $subscribeMessage = 'Неверный формат номера телефона';
    } else {
        try {
            // Проверяем, есть ли уже такой номер в базе
            $stmt = $pdo->prepare("SELECT id FROM subscribers WHERE phone = ?");
            $stmt->execute([$submittedPhone]);
            
            if ($stmt->rowCount() > 0) {
                $subscribeStatus = 'warning';
                $subscribeMessage = 'Вы уже подписаны на рассылку!';
            } else {
                // Добавляем новый номер
                $stmt = $pdo->prepare("INSERT INTO subscribers (phone) VALUES (?)");
                $stmt->execute([$submittedPhone]);
                
                $subscribeStatus = 'success';
                $subscribeMessage = 'Благодарим за подписку';
                $submittedPhone = ''; 
                
                // Добавляем JavaScript для очистки URL
                echo '<script>history.replaceState(null, "", window.location.pathname);</script>';
            }
        } catch (PDOException $e) {
            error_log("Ошибка подписки: " . $e->getMessage());
            $subscribeStatus = 'error';
            $subscribeMessage = 'Ошибка при отправке. Попробуйте еще раз.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JEWSTORE</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        /* Общие стили футера */
        .site-footer {
            background: #FFF9E6;
            border-top: 1px solid #c2e0ff;
            padding: 40px 0 20px;
            font-family: 'Montserrat', sans-serif;
            color: #1a1a1a;
        }

        .footer-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            padding: 0 5%;
        }

        .footer-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 25px;
            color: #2a2a2a;
            position: relative;
        }

        .footer-title::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: -8px;
            width: 50px;
            height: 3px;
            background: linear-gradient(90deg, #D4AF37 0%, #FFD700 100%);
        }

        .footer-links {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-links li {
            margin-bottom: 15px;
        }

        .footer-links a {
            color: #555;
            font-size: 1rem;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .footer-links a:hover {
            color: #D4AF37;
            transform: translateX(5px);
        }

        /* Контакты */
        .contact-block {
            margin-bottom: 25px;
        }

        .contact-line {
            margin-bottom: 20px;
        }

        .contact-label {
            display: block;
            font-size: 0.95rem;
            color: #666;
            margin-bottom: 8px;
        }

        .contact-phone {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .contact-icon {
            width: 24px;
            height: 24px;
            padding: 6px;
            background: rgba(212, 175, 55, 0.1);
            border-radius: 6px;
        }

        .contact-link {
            font-size: 1.1rem;
            font-weight: 500;
            color: #2a2a2a;
        }

        /* Форма подписки */
        .subscribe-form {
            margin-bottom: 20px;
            position: relative;
        }

        .subscribe-form input {
            width: 100%;
            padding: 15px 20px;
            border: 1px solid #ddd;
            border-radius: 30px;
            font-size: 1rem;
            background: #f8f8f8;
            transition: all 0.3s;
            box-sizing: border-box;
        }

        .subscribe-form input:focus {
            border-color: #D4AF37;
            box-shadow: 0 0 0 2px rgba(212, 175, 55, 0.2);
            outline: none;
        }

        .subscribe-btn {
            position: absolute;
            right: 5px;
            top: 5px;
            background: linear-gradient(135deg, #D4AF37 0%, #FFD700 100%);
            color: #fff;
            border: none;
            padding: 10px 25px;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .subscribe-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(212, 175, 55, 0.3);
        }

        .subscribe-text {
            font-size: 0.9rem;
            color: #666;
            line-height: 1.5;
            margin-top: 10px;
        }

        /* Сообщения */
        .subscribe-message {
            padding: 15px;
            margin: 15px 0;
            border-radius: 8px;
            font-size: 0.95rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .message-success {
            background-color: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #4caf50;
        }

        .message-error {
            background-color: #ffebee;
            color: #c62828;
            border-left: 4px solid #f44336;
        }

        .message-warning {
            background-color: #fff8e1;
            color: #f57f17;
            border-left: 4px solid #ffc107;
        }

        .message-close {
            background: none;
            border: none;
            color: inherit;
            font-size: 1.2rem;
            cursor: pointer;
            padding: 0 0 0 10px;
        }

        /* Нижняя часть */
        .footer-bottom {
            margin-top: 50px;
            padding-top: 30px;
            border-top: 1px solid rgba(212, 175, 55, 0.1);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .footer-logo img {
            width: 120px;
            opacity: 0.9;
            transition: opacity 0.3s;
        }

        .footer-logo:hover img {
            opacity: 1;
        }

        .footer-copyright {
            font-size: 0.9rem;
            color: #777;
            margin-top: 20px;
        }

        /* Адаптивность */
        @media (max-width: 992px) {
            .footer-grid {
                gap: 30px;
            }
        }

        @media (max-width: 768px) {
            .footer-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .footer-section {
                text-align: center;
            }
            
            .footer-title::after {
                left: 50%;
                transform: translateX(-50%);
            }
            
            .footer-links a:hover {
                transform: none;
            }
            
            .contact-phone {
                justify-content: center;
            }
        }

        @media (max-width: 576px) {
            .footer-grid {
                grid-template-columns: 1fr;
            }
            
            .subscribe-form input {
                padding: 12px 15px;
            }
            
            .subscribe-btn {
                padding: 8px 20px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>

    <footer class="site-footer">
        <div class="footer-container">
            <div class="footer-grid">
                <!-- Контакты -->
                <div class="footer-section">
                    <div class="footer-contacts">
                        <div class="contact-block">
                            <div class="contact-line">
                                <span class="contact-label">Бесплатный звонок по России</span>
                                <div class="contact-phone">
                                    <img src="img/menu-tel.svg" alt="Телефон" class="contact-icon">
                                    <span class="contact-link"><?= $phone_number ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Каталог -->
                <div class="footer-section">
                    <h3 class="footer-title">Каталог</h3>
                    <ul class="footer-links">
                        <li><a href="new_products.php">Новинки</a></li>
                        <?php foreach ($categories as $category): ?>
                            <li>
                                <a href="category.php?name=<?= urlencode($category['name']) ?>">
                                    <?= htmlspecialchars($category['display_name']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                        <li><a href="wedding.php">Свадьба</a></li>
                    </ul>
                </div>

                <!-- Информация -->
                <div class="footer-section">
                    <h3 class="footer-title">Информация</h3>
                    <ul class="footer-links">
                        <li><a href="about.php">О бренде</a></li>
                        <li><a href="contacts.php">Контакты</a></li>
                        <li><a href="guarantees.php">Гарантии</a></li>
                        <li><a href="storage_and_care.php">Хранение и уход</a></li>
                    </ul>
                </div>

                <!-- Форма подписки -->
                <div class="footer-section">
                    <h3 class="footer-title">Подписаться на новости</h3>
                    <form class="subscribe-form" method="POST" action="">
                        <input type="tel" 
                               name="phone" 
                               value="<?= htmlspecialchars($submittedPhone) ?>"
                               placeholder="Ваш телефон +7XXXXXXXXXX" 
                               pattern="\+7\d{10}" 
                               required
                               title="Формат: +7XXXXXXXXXX">
                        <button type="submit" class="subscribe-btn">Подписаться</button>
                    </form>
                    <p class="subscribe-text">Узнавайте первыми о новых коллекциях и специальных предложениях</p>
                    
                    <?php if ($subscribeMessage): ?>
                        <div class="subscribe-message message-<?= $subscribeStatus ?>">
                            <span><?= $subscribeMessage ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Нижняя часть -->
            <div class="footer-bottom">
                <div class="footer-logo">
                    <a href="index.php"><img src="img/logo.svg" alt="JEWSTORE"></a>
                </div>
                <div class="footer-copyright">
                    <p>&copy; <?= date('Y') ?> JEWSTORE. Все права защищены.</p>
                </div>
            </div>
        </div>
    </footer>

</body>
</html>