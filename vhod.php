<?php
session_start();
require 'connect_pdo.php'; // Файл с подключением PDO

$message = '';

// Обработка входа
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login_submit'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        $message = "Пожалуйста, заполните все поля.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, username, password, is_admin, cart_data FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['is_admin'] = $user['is_admin'];
                $_SESSION['cart'] = unserialize($user['cart_data']) ?? [];

                header("Location: " . ($user['is_admin'] == 1 ? "adminka_1.php" : "kabinet.php"));
                exit();
            } else {
                $message = "Неверный email или пароль.";
            }
        } catch (PDOException $e) {
            $message = "Ошибка базы данных: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в аккаунт</title>
    <style>
        :root {
            --gold: #D4AF37;
            --dark-gold: #b8982d;
            --light-bg: #FFF9E6;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f8f8f8;
            color: #1a1a1a;
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }
        
        .login-container {
            max-width: 500px;
            margin: 80px auto 40px;
            padding: 40px;
            background: var(--light-bg);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(212, 175, 55, 0.15);
            position: relative;
        }
        
        .login-container:before {
            content: '';
            position: absolute;
            top: -3px;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, 
                transparent 20%, 
                var(--gold) 40%, 
                var(--dark-gold) 60%, 
                transparent 80%
            );
        }
        
        .crystal {
            position: absolute;
            top: -8px;
            left: 50%;
            transform: translateX(-50%);
            width: 16px;
            height: 16px;
            background: url('data:image/svg+xml,<svg viewBox="0 0 24 24" fill="%23D4AF37" xmlns="http://www.w3.org/2000/svg"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z"/></svg>');
            animation: sparkle 2s infinite;
        }
        
        @keyframes sparkle {
            0%, 100% { transform: translateX(-50%) scale(1); }
            50% { transform: translateX(-50%) scale(1.2); }
        }
        
        .login-container h2 {
            text-align: center;
            color: #1a1a1a;
            margin-bottom: 30px;
            font-weight: 600;
            font-size: 28px;
        }
        
        .login-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .form-group label {
            font-weight: 500;
            color: #1a1a1a;
            padding-left: 5px;
        }
        
        .form-group input {
            padding: 14px 18px;
            border: 1px solid #e0d6b8;
            border-radius: 10px;
            background: #fff;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.2);
            outline: none;
        }
        
        .submit-btn {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: white;
            border: none;
            padding: 16px;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            box-shadow: 0 4px 10px rgba(212, 175, 55, 0.3);
        }
        
        .submit-btn:hover {
            background: linear-gradient(135deg, var(--dark-gold), #9c7f25);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(212, 175, 55, 0.4);
        }
        
        
        .link {
            color: var(--dark-gold);
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 15px;
        }
        
        .link:hover {
            color: #9c7f25;
            text-decoration: underline;
        }
        
        .error-message {
            color: #e74c3c;
            background: rgba(231, 76, 60, 0.1);
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid rgba(231, 76, 60, 0.2);
            font-weight: 500;
        }
        
        .register-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e0d6b8;
        }
        
        .register-link h3 {
            margin-bottom: 10px;
            font-weight: 500;
        }
        
        @media (max-width: 1024px) {
            .login-container {
                margin: 195px auto;
            }
        }
         
        
        @media (max-width: 480px) {
            .login-container {
                padding: 25px 15px;
            }
            
            .login-container h2 {
                font-size: 24px;
            }
            
            .submit-btn {
                padding: 14px;
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <?php include('header.php'); ?>

    <div class="login-container">
        <div class="crystal"></div>
        <h2>Вход в аккаунт</h2>
        
        <?php if (!empty($message)): ?>
            <div class="error-message"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="login-form">
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label for="password">Пароль:</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" name="login_submit" class="submit-btn">Войти</button>
            
        </form>

        <div class="register-link">
            <h3>Нет аккаунта?</h3>
            <a href="registr.php" class="link">Создать новый аккаунт</a>
        </div>
    </div>
    <?php include('footer.php'); ?>

</body>
</html>