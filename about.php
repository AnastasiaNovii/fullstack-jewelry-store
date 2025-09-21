<?php
session_start();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>О бренде | JEWSTORE - Ювелирные украшения</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --gold: #D4AF37;
      --dark-gold: #C5A220;
      --light-gold: #f8f4e9;
      --light-gray: #f8f9fa;
      --shadow: 0 10px 30px rgba(0,0,0,0.1);
      --text-dark: #1a1a1a;
      --text-light: #555;
    }
    
    /* Header styles - same as provided */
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
    }

    a {
      text-decoration: none;
      color: inherit;
      transition: color 0.3s ease;
    }
    
    /* About Page Styles */
    .about-hero {
      background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('img/about1.jpg') no-repeat center center/cover;
      height: 70vh;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      color: white;
      padding: 0 20px;
      margin-top: 10px;
    }
    
    .hero-content {
      max-width: 800px;
    }
    
    .hero-content h1 {
      font-family: 'Playfair Display', serif;
      font-size: 4rem;
      margin-bottom: 20px;
      letter-spacing: 2px;
      text-shadow: 0 2px 10px rgba(0,0,0,0.3);
    }
    
    .hero-content p {
      font-size: 1.4rem;
      margin-bottom: 30px;
      max-width: 700px;
      margin-left: auto;
      margin-right: auto;
    }
    
    .section-title {
      font-family: 'Playfair Display', serif;
      font-size: 2.5rem;
      text-align: center;
      margin: 60px 0 40px;
      position: relative;
      padding-bottom: 20px;
      color: var(--text-dark);
    }
    
    .section-title:after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 50%;
      transform: translateX(-50%);
      width: 100px;
      height: 3px;
      background: linear-gradient(to right, transparent, var(--gold), transparent);
    }
    
    .about-content {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
    }
    
    .about-story {
      display: flex;
      align-items: center;
      gap: 60px;
      margin-bottom: 80px;
    }
    
    .story-text {
      flex: 1;
    }
    
    .story-text h2 {
      font-family: 'Playfair Display', serif;
      font-size: 2.2rem;
      margin-bottom: 20px;
      color: var(--dark-gold);
    }
    
    .story-text p {
      margin-bottom: 20px;
      color: var(--text-light);
      line-height: 1.8;
      font-size: 1.1rem;
    }
    
    .story-image {
      flex: 1;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: var(--shadow);
      height: 450px;
      background: #f0f0f0;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #ccc;
      font-style: italic;
      position: relative;
    }
    
    .story-image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    
    .values-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 40px;
      margin-bottom: 80px;
    }
    
    .value-card {
      background: var(--light-gold);
      border-radius: 10px;
      padding: 40px 30px;
      text-align: center;
      box-shadow: var(--shadow);
      transition: transform 0.3s ease;
    }
    
    .value-card:hover {
      transform: translateY(-10px);
    }
    
    .value-icon {
      font-size: 3rem;
      color: var(--gold);
      margin-bottom: 20px;
    }
    
    .value-card h3 {
      font-size: 1.6rem;
      margin-bottom: 15px;
      color: var(--text-dark);
    }
    
    .value-card p {
      color: var(--text-light);
      line-height: 1.7;
    }
    
    .team-section {
      background: var(--light-gold);
      padding: 60px 0;
      margin-bottom: 80px;
    }
    
    .team-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 30px;
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
    }
    
    .team-member {
      background: white;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: var(--shadow);
      text-align: center;
    }
    
    .member-image {
      height: 300px;
      background: #e0e0e0;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #aaa;
      font-style: italic;
      overflow: hidden;
    }
    
    .member-image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    
    .member-info {
      padding: 25px 20px;
    }
    
    .member-info h3 {
      font-size: 1.4rem;
      margin-bottom: 8px;
      color: var(--text-dark);
    }
    
    .member-info p {
      color: var(--gold);
      font-style: italic;
      margin-bottom: 15px;
    }
    
    .member-social {
      display: flex;
      justify-content: center;
      gap: 15px;
    }
    
    .member-social a {
      color: var(--text-light);
      font-size: 1.2rem;
      transition: color 0.3s;
    }
    
    .member-social a:hover {
      color: var(--gold);
    }
    
    .craftsmanship {
      display: flex;
      align-items: center;
      gap: 60px;
      margin-bottom: 80px;
    }
    
    .craft-image {
      flex: 1;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: var(--shadow);
      height: 450px;
      background: #f0f0f0;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #ccc;
      font-style: italic;
    }
    
    .craft-image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    
    .craft-text {
      flex: 1;
    }
    
    .craft-text h2 {
      font-family: 'Playfair Display', serif;
      font-size: 2.2rem;
      margin-bottom: 20px;
      color: var(--dark-gold);
    }
    
    .craft-text p {
      margin-bottom: 20px;
      color: var(--text-light);
      line-height: 1.8;
      font-size: 1.1rem;
    }
    
    .process-steps {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 30px;
      margin-bottom: 80px;
    }
    
    .process-step {
      text-align: center;
      padding: 30px;
      background: var(--light-gold);
      border-radius: 10px;
      box-shadow: var(--shadow);
    }
    
    .step-number {
      display: inline-block;
      width: 50px;
      height: 50px;
      background: var(--gold);
      color: white;
      border-radius: 50%;
      line-height: 50px;
      font-size: 1.5rem;
      font-weight: bold;
      margin-bottom: 20px;
    }
    
    .process-step h3 {
      font-size: 1.4rem;
      margin-bottom: 15px;
      color: var(--text-dark);
    }
    
    .process-step p {
      color: var(--text-light);
      line-height: 1.7;
    }
    
    .cta-section {
      background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('https://images.unsplash.com/photo-1602173574767-37ac01994b2a?ixlib=rb-4.0.3') no-repeat center center/cover;
      padding: 100px 20px;
      text-align: center;
      color: white;
    }
    
    .cta-content {
      max-width: 800px;
      margin: 0 auto;
    }
    
    .cta-content h2 {
      font-family: 'Playfair Display', serif;
      font-size: 3rem;
      margin-bottom: 20px;
    }
    
    .cta-content p {
      font-size: 1.2rem;
      margin-bottom: 30px;
      max-width: 600px;
      margin-left: auto;
      margin-right: auto;
    }
    
    .cta-button {
      display: inline-block;
      background: var(--gold);
      color: white;
      padding: 15px 40px;
      border-radius: 30px;
      font-weight: 600;
      font-size: 1.1rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      transition: all 0.3s ease;
      border: 2px solid var(--gold);
    }
    
    .cta-button:hover {
      background: transparent;
      color: var(--gold);
      transform: translateY(-3px);
      box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }
    
    footer {
      background: #1a1a1a;
      color: #ccc;
      padding: 60px 0 30px;
    }
    
    .footer-content {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 40px;
      margin-bottom: 40px;
    }
    
    .footer-column h3 {
      color: white;
      font-size: 1.4rem;
      margin-bottom: 25px;
      position: relative;
      padding-bottom: 10px;
    }
    
    .footer-column h3:after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      width: 50px;
      height: 2px;
      background: var(--gold);
    }
    
    .footer-column ul {
      list-style: none;
    }
    
    .footer-column ul li {
      margin-bottom: 12px;
    }
    
    .footer-column ul li a {
      color: #ccc;
      transition: color 0.3s;
      display: block;
      padding: 5px 0;
    }
    
    .footer-column ul li a:hover {
      color: var(--gold);
      padding-left: 5px;
    }
    
    .social-links {
      display: flex;
      gap: 15px;
      margin-top: 20px;
    }
    
    .social-links a {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 40px;
      height: 40px;
      background: #333;
      border-radius: 50%;
      color: white;
      font-size: 1.2rem;
      transition: all 0.3s;
    }
    
    .social-links a:hover {
      background: var(--gold);
      transform: translateY(-3px);
    }
    
    .contact-info p {
      margin-bottom: 12px;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    .copyright {
      text-align: center;
      padding-top: 30px;
      border-top: 1px solid #333;
      max-width: 1200px;
      margin: 0 auto;
      font-size: 0.9rem;
      color: #777;
    }
    
    /* Responsive Design */
    @media (max-width: 1024px) {
      .about-story, .craftsmanship {
        gap: 40px;
      }
      
      .hero-content h1 {
        font-size: 3.5rem;
      }
    }
    
    @media (max-width: 768px) {
      .about-story, .craftsmanship {
        flex-direction: column;
      }
      
      .craftsmanship {
        flex-direction: column-reverse;
      }
      
      .hero-content h1 {
        font-size: 2.8rem;
      }
      
      .hero-content p {
        font-size: 1.2rem;
      }
      
      .section-title {
        font-size: 2rem;
      }
    }
    
    @media (max-width: 480px) {
      .hero-content h1 {
        font-size: 2.2rem;
      }
      
      .section-title {
        font-size: 1.8rem;
      }
      
      .story-image, .craft-image {
        height: 300px;
      }
    }

  </style>
</head>
<body>
<?php include('header.php'); ?>


<section class="about-hero">
  <div class="hero-content">
    <h1>О бренде JEWSTORE</h1>
    <p>Эксклюзивные ювелирные украшения, созданные с любовью и вниманием к деталям</p>
  </div>
</section>

<section class="about-content">
  <h2 class="section-title">Наша история</h2>
  
  <div class="about-story">
    <div class="story-text">
      <h2>Страсть к прекрасному с 2010 года</h2>
      <p>История JEWSTORE началась с маленькой мастерской, где наш основатель, известный ювелир Алексей Волков, создавал уникальные украшения для своих близких. Его страсть к искусству и безупречное чувство стиля быстро привлекли внимание ценителей прекрасного.</p>
      <p>Уже через год после основания мы открыли первый бутик в центре Москвы. Каждое украшение создавалось вручную с любовью и вниманием к деталям. Наши клиенты ценили не только красоту изделий, но и ту особую энергетику, которую мастер вкладывал в свою работу.</p>
      <p>Сегодня JEWSTORE - это международный бренд, представленный в 15 странах мира. Но несмотря на рост, мы сохранили главное - ручную работу, индивидуальный подход и любовь к своему делу.</p>
    </div>
    <div class="story-image">
      <img src="https://images.unsplash.com/photo-1605100804763-247f67b3557e?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80" alt="Ювелир за работой">
    </div>
  </div>
  
  <h2 class="section-title">Наши ценности</h2>
  
  <div class="values-grid">
    <div class="value-card">
      <div class="value-icon">
        <i class="fas fa-gem"></i>
      </div>
      <h3>Качество</h3>
      <p>Мы используем только лучшие материалы: золото 585 пробы, платину, бриллианты высшей чистоты и натуральные драгоценные камни. Каждое изделие проходит 12 этапов контроля качества.</p>
    </div>
    
    <div class="value-card">
      <div class="value-icon">
        <i class="fas fa-hand-sparkles"></i>
      </div>
      <h3>Ручная работа</h3>
      <p>Каждое украшение создается вручную нашими мастерами с многолетним опытом. Это не просто изделия - это произведения искусства, в которые вложена душа создателя.</p>
    </div>
    
    <div class="value-card">
      <div class="value-icon">
        <i class="fas fa-heart"></i>
      </div>
      <h3>Любовь к клиентам</h3>
      <p>Для нас каждый клиент - особенный. Мы создаем украшения, которые становятся частью вашей истории, подчеркивают вашу индивидуальность и хранят ваши самые важные моменты.</p>
    </div>
  </div>
</section>

<section class="team-section">
  <div class="about-content">
    <h2 class="section-title">Наша команда</h2>
    
    <div class="team-grid">
      <div class="team-member">
        <div class="member-image"><img src="img/alexey_volkov.jpg" alt="Алексей Волков"></div>
        <div class="member-info">
          <h3>Алексей Волков</h3>
          <p>Основатель и главный дизайнер</p>
        </div>
      </div>
      
      <div class="team-member">
        <div class="member-image"><img src="img/ekaterina_smirnova.jpg" alt="Екатерина Смирнова"></div>
        <div class="member-info">
          <h3>Екатерина Смирнова</h3>
          <p>Ведущий ювелир</p>
        </div>
      </div>
      
      <div class="team-member">
        <div class="member-image"><img src="img/dmitriy_ivanov.jpg" alt="Дмитрий Иванов"></div>
        <div class="member-info">
          <h3>Дмитрий Иванов</h3>
          <p>Эксперт по драгоценным камням</p>
        </div>
      </div>
      
      <div class="team-member">
        <div class="member-image"><img src="img/olga_petrova.jpg" alt="Ольга Петрова"></div>
        <div class="member-info">
          <h3>Ольга Петрова</h3>
          <p>Менеджер по клиентскому сервису</p>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="about-content">
  <div class="craftsmanship">
    <div class="craft-image">
      <img src="img/about3.jpg" alt="Процесс создания украшений">
    </div>
    <div class="craft-text">
      <h2>Искусство создания украшений</h2>
      <p>Процесс создания каждого украшения в JEWSTORE - это настоящее искусство, сочетающее вековые традиции и современные технологии. Наши мастера начинают с эскиза, который создается с учетом последних трендов и пожеланий клиента.</p>
      <p>После утверждения дизайна начинается работа с металлом. Мы используем только экологически чистое золото и платину, которые проходят многоступенчатую очистку. Камни для наших украшений отбираются лично экспертом по драгоценным камням.</p>
      <p>Финальная сборка украшения происходит вручную. Мастер тратит от 20 до 200 часов на создание одного изделия, уделяя внимание каждой детали. Результат - украшение, которое становится настоящим произведением искусства.</p>
    </div>
  </div>
  
  <h2 class="section-title">Процесс создания</h2>
  
  <div class="process-steps">
    <div class="process-step">
      <div class="step-number">1</div>
      <h3>Идея и эскиз</h3>
      <p>Создание концепции и детального эскиза будущего украшения с учетом всех пожеланий клиента</p>
    </div>
    
    <div class="process-step">
      <div class="step-number">2</div>
      <h3>Подбор материалов</h3>
      <p>Тщательный отбор драгоценных металлов и камней, проверка их качества и происхождения</p>
    </div>
    
    <div class="process-step">
      <div class="step-number">3</div>
      <h3>Изготовление модели</h3>
      <p>Создание восковой модели и ее преобразование в металл с использованием современных технологий</p>
    </div>
    
    <div class="process-step">
      <div class="step-number">4</div>
      <h3>Ручная сборка</h3>
      <p>Кропотливая работа мастера по сборке всех элементов украшения и закреплению камней</p>
    </div>
  </div>
</section>

<?php include('footer.php'); ?>

</body>
</html>