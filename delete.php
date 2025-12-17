<?php
// delete.php

session_start();

// 1. التحقق من تسجيل الدخول أولاً
if (!isset($_SESSION['userId'])) {
    header('location:login.php');
    exit();
}

// تضمين ملف اتصال قاعدة البيانات
include 'assets/db.php';

// 2. معالجة حذف التصنيفات بأمان
if (isset($_GET['category'])) {
    $categoryId = $_GET['category'];

    // استخدام Prepared Statement للحذف الآمن
    $stmt = $con->prepare("DELETE FROM categories WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $categoryId); // 'i' تعني أن المتغير عدد صحيح
        if ($stmt->execute()) {
            header("location:manageCat.php");
            exit();
        } else {
            // سجل الخطأ بدلاً من عرضه مباشرة للمستخدم (لأسباب أمنية)
            error_log("Error deleting category: " . $stmt->error);
            echo "حدث خطأ أثناء حذف التصنيف. يرجى المحاولة مرة أخرى.";
        }
        $stmt->close();
    } else {
        error_log("Error preparing category delete statement: " . $con->error);
        echo "حدث خطأ في النظام. يرجى الاتصال بالدعم الفني.";
    }
}

// 3. معالجة حذف الأدوية بأمان
if (isset($_GET['item'])) {
    $itemId = $_GET['item'];

    // استخدام Prepared Statement للحذف الآمن
    $stmt = $con->prepare("DELETE FROM inventeries WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $itemId); // 'i' تعني أن المتغير عدد صحيح
        if ($stmt->execute()) {
            // إعادة التوجيه إلى inventeries.php مع الحفاظ على catId إذا كان موجودًا
            $redirectUrl = "inventeries.php";
            if (isset($_GET['catId']) && !empty($_GET['catId'])) {
                // تأكد من أن catId رقمي أو قم بتنظيفه بشكل صحيح
                $redirectCatId = htmlspecialchars($_GET['catId']);
                $redirectUrl .= "?catId=" . $redirectCatId;
            }
            header("location:" . $redirectUrl);
            exit();
        } else {
            error_log("Error deleting item: " . $stmt->error);
            echo "حدث خطأ أثناء حذف الدواء. يرجى المحاولة مرة أخرى.";
        }
        $stmt->close();
    } else {
        error_log("Error preparing item delete statement: " . $con->error);
        echo "حدث خطأ في النظام. يرجى الاتصال بالدعم الفني.";
    }
}

// إذا لم يتم تمرير أي من 'category' أو 'item'، يمكنك إعادة التوجيه إلى صفحة معينة أو عرض رسالة
// header('location:index.php'); // مثال: إعادة التوجيه للصفحة الرئيسية
// exit();

?>