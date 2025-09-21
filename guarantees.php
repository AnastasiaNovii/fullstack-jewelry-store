<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>JEWSTORE - Гарантии</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --gold: #D4AF37;
      --dark-gold: #C5A220;
      --light-gold: #f8f4e9;
      --text-dark: #1a1a1a;
      --text-light: #555;
      --shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Montserrat', sans-serif;
      color: var(--text-dark);
      line-height: 1.6;
      background-color: #fff;
      padding-top: 80px;
    }

    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
    }
    
    .page-hero {
      background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), 
                  url('img/about5.jpg') 
                  no-repeat center center/cover;
      height: 50vh;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      color: white;
      margin-bottom: 60px;
    }
    
    .hero-content {
      max-width: 800px;
      padding: 0 20px;
    }
    
    .hero-content h1 {
      font-family: 'Playfair Display', serif;
      font-size: 2.5rem;
      margin-bottom: 20px;
      letter-spacing: 1px;
    }
    
    .section-title {
      font-family: 'Playfair Display', serif;
      font-size: 2.2rem;
      text-align: center;
      margin: 0 0 40px;
      padding-bottom: 20px;
      position: relative;
    }
    
    .section-title:after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 50%;
      transform: translateX(-50%);
      width: 80px;
      height: 3px;
      background: var(--gold);
    }
    
    .guarantee-card {
      background: var(--light-gold);
      border-radius: 10px;
      padding: 30px;
      margin-bottom: 30px;
      box-shadow: var(--shadow);
    }
    
    .guarantee-card h3 {
      font-size: 1.5rem;
      margin-bottom: 20px;
      color: var(--dark-gold);
      display: flex;
      align-items: center;
      gap: 12px;
    }
    
    .guarantee-card h3 i {
      color: var(--gold);
    }
    
    .guarantee-card p {
      margin-bottom: 15px;
      color: var(--text-light);
      line-height: 1.7;
    }
    
    .guarantee-card ul {
      padding-left: 25px;
      margin: 20px 0;
    }
    
    .guarantee-card li {
      margin-bottom: 10px;
      position: relative;
      padding-left: 25px;
    }
    
    .guarantee-card li:before {
      content: '•';
      color: var(--gold);
      position: absolute;
      left: 0;
      font-size: 1.5rem;
      top: -5px;
    }
    
    .legal-note {
      background: #fff;
      border-left: 4px solid var(--gold);
      padding: 20px;
      margin: 30px 0;
      font-size: 0.9rem;
    }
    
    /* Responsive Design */
    @media (max-width: 768px) {
      body {
        padding-top: 70px;
      }
      
      .page-hero {
        height: 40vh;
      }
      
      .hero-content h1 {
        font-size: 2.5rem;
      }
      
      .section-title {
        font-size: 1.8rem;
      }
      
      .guarantee-card {
        padding: 20px 15px;
      }
    }
    
    @media (max-width: 480px) {
      .hero-content h1 {
        font-size: 2rem;
      }
    }
  </style>
</head>
<body>
<?php include('header.php'); ?>

<section class="page-hero">
  <div class="hero-content">
    <h1>Наши гарантии</h1>
    <p>Ваша уверенность в качестве и долговечности наших украшений</p>
  </div>
</section>

<div class="container">
  <section>
    <h2 class="section-title">Гарантийные обязательства</h2>
    
    <div class="legal-note">
      <p><strong>Важно:</strong> В соответствии с законодательством РФ, ювелирные изделия относятся к товарам, не подлежащим возврату или обмену (Постановление Правительства РФ №55 от 19.01.1998).</p>
    </div>
    
    <div class="guarantee-card">
      <h3><i class="fas fa-medal"></i> Гарантия на материалы</h3>
      <p>Мы гарантируем подлинность всех материалов, используемых в наших украшениях:</p>
      <ul>
        <li>Бриллианты и драгоценные камни натурального происхождения</li>
        <li>Золото 585 и 750 пробы</li>
        <li>Платина 950 пробы</li>
        <li>Серебро 925 пробы</li>
      </ul>
      <p>Каждое изделие сопровождается сертификатом подлинности.</p>
    </div>
    
    <div class="guarantee-card">
      <h3><i class="fas fa-tools"></i> Гарантия на изготовление</h3>
      <p>Мы предоставляем пожизненную гарантию на качество изготовления:</p>
      <ul>
        <li>Гарантия от дефектов пайки и литья</li>
        <li>Гарантия на закрепку камней</li>
        <li>Гарантия на целостность конструкции</li>
      </ul>
      <p>При обнаружении производственного дефекта мы бесплатно устраним его.</p>
    </div>
    
    <div class="guarantee-card">
      <h3><i class="fas fa-calendar-check"></i> Сроки гарантии</h3>
      <p>Стандартные гарантийные сроки:</p>
      <ul>
        <li>Ювелирные изделия с бриллиантами: 5 лет</li>
        <li>Изделия с драгоценными камнями: 3 года</li>
        <li>Золотые и платиновые изделия: 2 года</li>
        <li>Серебряные изделия: 1 год</li>
      </ul>
      <p>Гарантия начинает действовать с момента покупки.</p>
    </div>
    
    <div class="guarantee-card">
      <h3><i class="fas fa-headset"></i> Гарантийное обслуживание</h3>
      <p>Мы предоставляем следующие гарантийные услуги:</p>
      <ul>
        <li>Бесплатная диагностика изделий</li>
        <li>Ремонт производственных дефектов</li>
        <li>Чистка и полировка в течение гарантийного срока</li>
        <li>Регулировка размера колец (1 раз бесплатно)</li>
      </ul>
      <p>Для обслуживания необходим гарантийный талон и чек.</p>
    </div>
  </section>
</div>
<?php include('footer.php'); ?>

</body>
</html>