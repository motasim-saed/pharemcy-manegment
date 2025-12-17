<!-- <?php
// addUser.php

session_start();

if (!isset($_SESSION['userId'])) {
    header('location:login.php');
    exit();
}

require 'assets/db.php';
require 'assets/function.php';

$userId = $_SESSION['userId'];
$user = null;
$userQuery = $con->query("SELECT * FROM users WHERE id = '$userId'");
if ($userQuery && $userQuery->num_rows > 0) {
    $user = $userQuery->fetch_assoc();
} else {
    header('location:logout.php');
    exit();
}

$notice = "";

if (isset($_POST['addUser'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $number = $_POST['number'];
    $pic = 'default.png'; // أو معالجة رفع صورة جديدة

    // 1. تجزئة كلمة المرور
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // 2. استخدام Prepared Statement للإدراج الآمن
    $stmt = $con->prepare("INSERT INTO users (name, email, password, number, pic, date) VALUES (?, ?, ?, ?, ?, NOW())"); // NOW() لتاريخ الانضمام
    if ($stmt) {
        $stmt->bind_param("sssss", $name, $email, $hashedPassword, $number, $pic); // 'sssss' 5 سلاسل نصية

        if ($stmt->execute()) {
            $notice = "<div class='alert alert-success'>تم إضافة المستخدم بنجاح.</div>";
        } else {
            $notice = "<div class='alert alert-danger'>خطأ في إضافة المستخدم: " . $stmt->error . "</div>";
            error_log("Error adding user: " . $stmt->error);
        }
        $stmt->close();
    } else {
        $notice = "<div class='alert alert-danger'>خطأ في إعداد استعلام الإضافة.</div>";
        error_log("Error preparing add user statement: " . $con->error);
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?php echo siteTitle(); ?> - إضافة مستخدم</title>
    <?php require "assets/autoloader.php" ?>
    <style type="text/css">
    <?php include 'css/customStyle.css'; ?>
    </style>
    <link rel="stylesheet" type="text/css" href="css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="font-awesome/css/font-awesome.min.css">
    <script src='js/jquery.js'></script>
    <script src='js/bootstrap.min.js'></script>
</head>
<body style="background: #ECF0F5;padding:0;margin:0">
<?php
// كود الشريط الجانبي
include 'sidebar.php'; // افترض وجود ملف sidebar.php منفصل
?>
<div class="marginLeft">
    <?php
    // كود الشريط العلوي ونافذة الحساب المنبثقة
    include 'topbar_account.php'; // افترض وجود ملف topbar_account.php منفصل
    ?>
    <div class="content2">
        <ol class="breadcrumb">
            <li><a href="index.php"><i class="fa fa-dashboard"></i> لوحة التحكم</a></li>
            <li class="active">إضافة مستخدم جديد</li>
        </ol>
        <?php echo $notice; ?>
        <div style="width: 55%;margin: auto;padding: 22px;" class="well well-sm center">
            <h4>إضافة مستخدم جديد</h4><hr>
            <form method="POST">
                <div class="form-group">
                    <label for="name" class="col-form-label">الاسم</label>
                    <input type="text" name="name" class="form-control" id="name" required>
                </div>
                <div class="form-group">
                    <label for="email" class="col-form-label">البريد الإلكتروني</label>
                    <input type="email" name="email" class="form-control" id="email" required>
                </div>
                <div class="form-group">
                    <label for="password" class="col-form-label">كلمة المرور</label>
                    <input type="password" name="password" class="form-control" id="password" required>
                </div>
                <div class="form-group">
                    <label for="number" class="col-form-label">رقم الهاتف</label>
                    <input type="text" name="number" class="form-control" id="number" required>
                </div>
                <div class="center">
                    <button class="btn btn-primary btn-sm btn-block" name="addUser">إضافة مستخدم</button>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>
<script type="text/javascript">
  $(document).ready(function(){$(".rightAccount").click(function(){$(".account").fadeToggle();});});
</script> -->