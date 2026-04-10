<?php
declare(strict_types=1);
$homeProjects = [];
try {
    require_once __DIR__ . "/config/db.php";
    $stmt = $pdo->query("SELECT id, title, description, location, before_image, after_image, project_date, created_at FROM projects ORDER BY created_at DESC");
    $homeProjects = $stmt->fetchAll();
} catch (Throwable $e) {
    $homeProjects = [];
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>منصة مبادرة - للحملات التطوعية والإنسانية</title>
    <meta name="description" content="منصة مبادرة للحملات التطوعية - ساهم بالمال أو الجهد في بناء مجتمع أفضل">
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="home-page">
    <!-- شريط التنقل المحسن -->
    <nav class="navbar">
        <div class="container nav-content">
            <div class="logo-wrap home-brand">
                <div class="logo-icon">
                    <i class="fas fa-hands-helping"></i>
                </div>
                <span class="home-brand-name">منصة مبادرة</span>
            </div>
            <div class="nav-links home-nav">
                <a href="#about"><i class="fas fa-info-circle"></i> نبذة عنا</a>
                <?php if (count($homeProjects) > 0): ?>
                <a href="#projects"><i class="fas fa-project-diagram"></i> المشاريع</a>
                <?php endif; ?>
                <a href="#contact"><i class="fas fa-envelope"></i> تواصل</a>
                <a href="admin.php" class="admin-link"><i class="fas fa-user-shield"></i> لوحة التحكم</a>
            </div>
            <button class="mobile-menu-btn" id="mobileMenuBtn">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <!-- سلايدر محسن -->
    <header class="hero">
        <div class="slider" id="slider">
            <div class="slide active" style="background-image:url('/mnasa/IMG_1406.PNG');">
                <div class="overlay"></div>
                <div class="overlay-text">
                    <h1>بالعطاء نرفع مدينتنا ونفخر بها</h1>
                    <p>كن جزءاً من التغيير</p>
                </div>
            </div>
            <div class="slide" style="background-image:url('/mnasa/IMG_1405.PNG');">
                <div class="overlay"></div>
                <div class="overlay-text">
                    <h1>تبرعك اليوم يبني أملاً جديداً</h1>
                    <p>لكل مساهمة أثر</p>
                </div>
            </div>
            <div class="slide" style="background-image:url('/mnasa/IMG_1404.PNG');">
                <div class="overlay"></div>
                <div class="overlay-text">
                    <h1>تطوع بوقتك لبناء مجتمع أفضل</h1>
                    <p>معاً نصنع الفارق</p>
                </div>
            </div>
            <button class="slider-btn prev" id="prevSlide"><i class="fas fa-chevron-right"></i></button>
            <button class="slider-btn next" id="nextSlide"><i class="fas fa-chevron-left"></i></button>
            <div class="slider-dots" id="sliderDots"></div>
        </div>
    </header>

    <!-- قسم نبذة عنا محسن -->
    <section id="about" class="about home-about">
        <div class="container">
            <div class="section-header">
                <div class="section-icon">
                    <i class="fas fa-heart"></i>
                </div>
                <h2 class="home-about-title">نبذة عن منصة مبادرة</h2>
                <div class="section-divider"></div>
            </div>
            <div class="about-content">
                <p>
                    منصة <strong>مبادرة</strong> للحملات التطوعية تهدف إلى تسهيل مشاركة الأفراد في دعم الحملات الإنسانية
                    والمجتمعية عبر التبرع بالمال أو الجهد، بالإضافة إلى الإبلاغ عن حملات تحتاج إلى دعم سريع.
                    نؤمن أن العمل التطوعي يصنع مجتمعاً أكثر ترابطاً واستدامة.
                </p>
               
        </div>
    </section>

    <!-- بطاقات الإجراءات المحسنة -->
    <section class="actions home-actions">
        <div class="container">
            <div class="section-header">
                <div class="section-icon">
                    <i class="fas fa-star-of-life"></i>
                </div>
                <h2>كيف يمكنك المساهمة؟</h2>
                <div class="section-divider"></div>
            </div>
            <div class="actions-grid home-actions-grid">
                <a class="action-card money home-action-card" href="donation.php">
                    <div class="card-icon">
                        <i class="fas fa-hand-holding-heart"></i>
                    </div>
                    <h3>مساهمة بالمال</h3>
                    <p>ادعم الحملات بقيمة مالية مناسبة لقدرتك</p>
                    <span class="card-link">ساهم الآن <i class="fas fa-arrow-left"></i></span>
                </a>
                <a class="action-card effort home-action-card" href="effort.php">
                    <div class="card-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>مساهمة بالجهد</h3>
                    <p>شارك بوقتك وخبرتك في الأنشطة التطوعية</p>
                    <span class="card-link">تطوع الآن <i class="fas fa-arrow-left"></i></span>
                </a>
                <a class="action-card report home-action-card" href="report.php">
                    <div class="card-icon">
                        <i class="fas fa-bullhorn"></i>
                    </div>
                    <h3>إبلاغ عن حملة</h3>
                    <p>بلغ عن حملة تحتاج دعماً في منطقتك</p>
                    <span class="card-link">أبلغ الآن <i class="fas fa-arrow-left"></i></span>
                </a>
            </div>
        </div>
    </section>

    <!-- المشاريع المنفذة محسنة -->
    <?php if (count($homeProjects) > 0): ?>
    <section id="projects" class="home-projects">
        <div class="container home-projects-inner">
            <div class="section-header">
                <div class="section-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h2 class="home-projects-title">المشاريع المنفذة</h2>
                <div class="section-divider"></div>
                <p class="home-projects-intro">لمحات من حملاتنا قبل وبعد التنفيذ - شاهد أثر التغيير</p>
            </div>
            <div class="home-projects-grid">
                <?php foreach ($homeProjects as $proj): ?>
                    <article class="home-project-card">
                        <div class="home-project-media">
                            <div class="home-project-images">
                                <figure class="home-project-img-wrap before-img">
                                    <span class="home-project-label before-label">
                                        <i class="fas fa-hourglass-start"></i> قبل
                                    </span>
                                    <img src="<?= htmlspecialchars($proj["before_image"]) ?>" alt="قبل التنفيذ" loading="lazy">
                                </figure>
                                <div class="arrow-icon">
                                    <i class="fas fa-arrow-left"></i>
                                </div>
                                <figure class="home-project-img-wrap after-img">
                                    <span class="home-project-label after-label">
                                        <i class="fas fa-check-circle"></i> بعد
                                    </span>
                                    <img src="<?= htmlspecialchars($proj["after_image"]) ?>" alt="بعد التنفيذ" loading="lazy">
                                </figure>
                            </div>
                        </div>
                        <div class="home-project-body">
                            <h3 class="home-project-title"><?= htmlspecialchars($proj["title"]) ?></h3>
                            <div class="project-meta">
                                <?php if (!empty($proj["project_date"])): ?>
                                    <span class="home-project-date">
                                        <i class="far fa-calendar-alt"></i> <?= htmlspecialchars($proj["project_date"]) ?>
                                    </span>
                                <?php endif; ?>
                                <span class="home-project-location">
                                    <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($proj["location"]) ?>
                                </span>
                            </div>
                            <p class="home-project-desc"><?= nl2br(htmlspecialchars($proj["description"])) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- تذييل محسن -->
    <footer id="contact" class="footer home-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4><i class="fas fa-envelope"></i> تواصل معنا</h4>
                    <p><i class="fas fa-envelope"></i> volunteer@initiative.org</p>
                    <p><i class="fas fa-phone"></i> 0000-000-000</p>
                </div>
                <div class="footer-section">
                    <h4><i class="fas fa-share-alt"></i> تابعنا</h4>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>
                <div class="footer-section">
                    <h4><i class="fas fa-clock"></i> أوقات العمل</h4>
                    <p>السبت - الخميس: 9ص - 5م</p>
                    <p>الجمعة: مغلق</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 منصة مبادرة - جميع الحقوق محفوظة</p>
            </div>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
    <script>
        // JavaScript محسن للسلايدر والقائمة المتنقلة
        document.addEventListener('DOMContentLoaded', function() {
            // السلايدر
            let currentSlide = 0;
            const slides = document.querySelectorAll('.slide');
            const dotsContainer = document.getElementById('sliderDots');
            
            if (slides.length > 0 && dotsContainer) {
                // إنشاء النقاط
                slides.forEach((_, index) => {
                    const dot = document.createElement('div');
                    dot.classList.add('dot');
                    if (index === 0) dot.classList.add('active');
                    dot.addEventListener('click', () => goToSlide(index));
                    dotsContainer.appendChild(dot);
                });
                
                function goToSlide(index) {
                    slides[currentSlide].classList.remove('active');
                    slides[index].classList.add('active');
                    document.querySelectorAll('.dot')[currentSlide].classList.remove('active');
                    document.querySelectorAll('.dot')[index].classList.add('active');
                    currentSlide = index;
                }
                
                function nextSlide() {
                    let next = (currentSlide + 1) % slides.length;
                    goToSlide(next);
                }
                
                function prevSlide() {
                    let prev = (currentSlide - 1 + slides.length) % slides.length;
                    goToSlide(prev);
                }
                
                const prevBtn = document.getElementById('prevSlide');
                const nextBtn = document.getElementById('nextSlide');
                if (prevBtn) prevBtn.addEventListener('click', prevSlide);
                if (nextBtn) nextBtn.addEventListener('click', nextSlide);
                
                setInterval(nextSlide, 6500);
            }
            
            // القائمة المتنقلة
            const mobileBtn = document.getElementById('mobileMenuBtn');
            const navLinks = document.querySelector('.nav-links');
            if (mobileBtn && navLinks) {
                mobileBtn.addEventListener('click', function() {
                    navLinks.classList.toggle('show');
                });
            }
        });
    </script>
</body>
</html>