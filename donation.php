<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مساهمة بالمال</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="form-page form-page-donation">
        <div class="container">
            <form action="actions/submit_donation.php" method="post" class="form-card">
                <div class="form-header">
                    <h1>نموذج مساهمة بالمال</h1>
                    <p>املأ البيانات التالية ليتم التواصل معك وتأكيد المساهمة.</p>
                </div>

                <div class="form-grid">
                    <label class="field">الاسم
                        <input type="text" name="name" placeholder="الاسم الكامل" required>
                    </label>
                    <label class="field">رقم الهاتف
                        <input type="tel" name="phone" placeholder="05xxxxxxxx" required>
                    </label>
                </div>

                <label class="field">قيمة المبلغ
                    <input type="number" step="0.01" min="1" name="amount" placeholder="مثال: 250" required>
                </label>
                <label class="field">المكان
                    <input type="text" name="location" placeholder="المدينة / الحي" required>
                </label>
                <label class="field">ملاحظة
                    <textarea name="note" rows="4" placeholder="أي تفاصيل إضافية (اختياري)"></textarea>
                </label>

                <div class="form-actions">
                    <button type="submit">إرسال الطلب</button>
                    <a class="back-link" href="index.php">العودة للرئيسية</a>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
