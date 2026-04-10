<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إبلاغ عن حملة</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="form-page form-page-report">
        <div class="container">
            <form action="actions/submit_report.php" method="post" enctype="multipart/form-data" class="form-card">
                <div class="form-header">
                    <h1>نموذج إبلاغ عن حملة</h1>
                    <p>أرسل تفاصيل الموقع مع صورة لتسهيل المراجعة والمتابعة.</p>
                </div>

                <div class="form-grid">
                    <label class="field">الاسم
                        <input type="text" name="name" placeholder="الاسم الكامل" required>
                    </label>
                    <label class="field">رقم الهاتف
                        <input type="tel" name="phone" placeholder="05xxxxxxxx" required>
                    </label>
                </div>

                <label class="field">المكان
                    <input type="text" name="location" placeholder="وصف مختصر للموقع" required>
                </label>
                <label class="field">رابط موقع المكان (Google Maps)
                    <input type="url" name="map_link" placeholder="https://maps.google.com/..." required>
                </label>
                <label class="field">رفع صورة
                    <input type="file" name="image" accept="image/*" required>
                </label>
                <label class="field">ملاحظة
                    <textarea name="note" rows="4" placeholder="تفاصيل إضافية عن الحالة (اختياري)"></textarea>
                </label>

                <div class="form-actions">
                    <button type="submit">إرسال البلاغ</button>
                    <a class="back-link" href="index.php">العودة للرئيسية</a>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
