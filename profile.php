<?php
// profile.php

// 1. يجب أن يكون session_start() هو أول سطر في أي ملف يستخدم الجلسات
session_start();

// 2. التحقق من تسجيل الدخول. إذا لم يكن المستخدم مسجل الدخول، أعد التوجيه فوراً.
if(!isset($_SESSION['userId']))
{
  header('location:login.php');
  exit(); // هام جداً: توقف عن تنفيذ الكود بعد إعادة التوجيه
}

// 3. ترتيب التضمين الصحيح للملفات الأساسية:
//    - db.php أولاً: لأنه ينشئ الاتصال $con الذي تحتاجه الدوال الأخرى.
//    - function.php ثانياً: لأنه قد يحتوي على دوال تستخدم $con.
require 'assets/db.php';      // أولاً: اتصال قاعدة البيانات
require 'assets/function.php'; // ثانياً: ملف الدوال

// 4. جلب بيانات المستخدم من قاعدة البيانات وتخزينها في متغير $user.
//    يجب أن يتم هذا الجزء *بعد* تضمين db.php و *قبل* أي استخدام لـ $user في HTML.
$userId = $_SESSION['userId'];
$user = null; // تهيئة المتغير بقيمة null افتراضيا لتجنب تحذيرات Undefined variable
$userQuery = $con->query("SELECT * FROM users WHERE id = '$userId'");
if ($userQuery && $userQuery->num_rows > 0) {
    $user = $userQuery->fetch_assoc(); // تخزين بيانات المستخدم في $user
} else {
    // إذا لم يتم العثور على المستخدم في قاعدة البيانات (حالة غير طبيعية)،
    // قم بتسجيل الخروج لمنع أخطاء أخرى ولأسباب أمنية.
    header('location:logout.php');
    exit();
}

$notice = ""; // تهيئة متغير الملاحظة لرسائل التنبيه

// 5. معالجة تحديث الملف الشخصي بأمان (باستخدام Prepared Statements).
//    هذا الجزء يجب أن يأتي بعد جلب بيانات المستخدم، حيث قد يعتمد على $userId.
if (isset($_POST['saveSetting'])) {
    $name = $_POST['name'];
    $number = $_POST['number'];

    // استخدام Prepared Statement لتحديث آمن
    $stmt = $con->prepare("UPDATE users SET name=?, number=? WHERE id=?");
    if ($stmt) {
        $stmt->bind_param("ssi", $name, $number, $userId); // 'ssi' تعني: 2 strings, 1 integer

        if ($stmt->execute()) {
            // تحديث بيانات $user في الذاكرة بعد التحديث الناجح لقاعدة البيانات
            // هذا يضمن أن القيم الجديدة تظهر فورًا في الصفحة دون الحاجة لـ refresh كامل
            $user['name'] = $name;
            $user['number'] = $number;
            $notice = "<div class='alert alert-success'>تم الحفظ بنجاح</div>";
            // يمكنك إعادة التوجيه هنا إذا أردت، ولكن عرض الرسالة مباشرة أفضل في هذه الحالة
            // header("location:profile.php?notice=Successfully saved");
            // exit();
        } else {
            // تسجيل الخطأ بدلاً من عرضه مباشرة للمستخدم
            error_log("Error saving profile: " . $stmt->error);
            $notice = "<div class='alert alert-danger'>خطأ في الحفظ: " . $stmt->error . "</div>";
        }
        $stmt->close();
    } else {
        error_log("Error preparing profile update statement: " . $con->error);
        $notice = "<div class='alert alert-danger'>خطأ في إعداد الاستعلام. يرجى الاتصال بالدعم الفني.</div>";
    }
}

// 6. عرض رسالة 'notice' إذا تم تمريرها عبر GET (بعد إعادة التوجيه، إذا تم استخدامها سابقاً)
if (isset($_GET['notice']) && $_GET['notice'] == 'Successfully saved') {
    $notice = "<div class='alert alert-success'>تم الحفظ بنجاح</div>";
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8"> <title><?php echo siteTitle(); ?></title>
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
<div class="dashboard" style="position: fixed;width: 18%;height: 100%;background:#222D32">
  <div style="background:#357CA5;padding: 14px 3px;color:white;font-size: 15pt;text-align: center;text-shadow: 1px 1px 11px black">
    <a href="index.php" style="color: white;text-decoration: none;"><?php echo strtoupper(siteName()); ?> </a>
  </div>
  <div class="flex" style="padding: 3px 7px;margin:5px 2px;">
    <div><img src="photo/<?php echo htmlspecialchars($user['pic']) ?>" class='img-circle' style='width: 77px;height: 66px'></div>
    <div style="color:lightgreen;font-size: 13pt;padding: 14px 7px;margin-left: 11px;"><?php echo htmlspecialchars(ucfirst($user['name'])); ?></div>
  </div>
  <div style="background: #1A2226;font-size: 10pt;padding: 11px;color: #79978F">القائمة</div>
  <div>
    <div style="background:#1E282C;color: white;padding: 13px 17px;border-left: 3px solid #3C8DBC;"><span><i class="fa fa-dashboard fa-fw"></i> لوحة التحكم</span></div>
    <div class="item">
      <ul class="nostyle zero">
        <a href="index.php"><li ><i class="fa fa-circle-o fa-fw"></i> الرئيسية</li></a>
        <a href="inventeries.php"><li><i class="fa fa-circle-o fa-fw"></i> الادوية</li></a>
       <a href="addnew.php"><li ><i class="fa fa-circle-o fa-fw"></i> اضافة دواء جديد</li></a>
        <a href="reports.php"><li><i class="fa fa-circle-o fa-fw"></i> الفواتير</li></a>
      </ul>
    </div>
  </div>
  <div style="background:#1E282C;color: white;padding: 13px 17px;border-left: 3px solid #3C8DBC;"><span><i class="fa fa-globe fa-fw"></i> اعدادات اخرى</span></div>
  <div class="item">
      <ul class="nostyle zero">
        <a href="sitesetting.php"><li><i class="fa fa-circle-o fa-fw"></i> اعدادات النظام</li></a>
       <a href="profile.php"><li style="color: white"><i class="fa fa-circle-o fa-fw"></i>  الملف الشخصي</li></a>
        <a href="accountSetting.php"><li><i class="fa fa-circle-o fa-fw"></i> بيانات الحساب</li></a>
        <a href="logout.php"><li><i class="fa fa-circle-o fa-fw"></i> تسجيل الخروج</li></a>
      </ul>
    </div>
</div>
<div class="marginLeft" >
  <div style="color:white;background:#3C8DBC" >
    <div class="pull-right flex rightAccount" style="padding-right: 11px;padding: 7px;">
      <div><img src="photo/<?php echo htmlspecialchars($user['pic']) ?>" style='width: 41px;height: 33px;' class='img-circle'></div>
      <div style="padding: 8px"><?php echo htmlspecialchars(ucfirst($user['name'])) ?></div>
    </div>
    <div class="clear"></div>
  </div>
<div class="account" style="display: none;">
  <div style="background: #3C8DBC;padding: 22px;" class="center">
    <img src="photo/<?php echo htmlspecialchars($user['pic']) ?>" style='width: 100px;height: 100px; margin:auto;' class='img-circle img-thumbnail'>
    <br><br>
    <span style="font-size: 13pt;color:#CEE6F0"><?php echo htmlspecialchars($user['name']) ?></span><br>
    <span style="color: #CEE6F0;font-size: 10pt">عضو منذ:<?php echo htmlspecialchars($user['date']); ?></span>
  </div>
  <div style="padding: 11px;">
    <a href="profile.php"><button class="btn btn-default" style="border-radius:0">الملف الشخصي</button></a>
    <a href="logout.php"><button class="btn btn-default pull-right" style="border-radius: 0">تسجيل الخروج</button></a>
  </div>
</div>

  <div class="content2">
<ol class="breadcrumb ">
        <li><a href="index.php"><i class="fa fa-dashboard"></i> لوحة التحكم</a></li>
        <li class="active">الملف الشخصي</li>
    </ol>
    <?php echo $notice ?>
    <div style="width: 55%;margin: auto;padding: 22px;" class="well well-sm center">

      <h4>اعدادات الملف الشخصي
      </h4><hr>
      <form method="POST">
           <div class="form-group">
             <label for="some" class="col-form-label">الاسم</label>
             <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name'] ?? '') ?>" id="some" required>
           </div>
           <div class="form-group">
             <label for="some" class="col-form-label">رقم الهاتف</label>
             <input type="text" name="number" value="<?php echo htmlspecialchars($user['number'] ?? '') ?>" class="form-control" id="some"  required>
           </div>
           <div class="center">
             <button class="btn btn-primary btn-sm btn-block" name="saveSetting">حفظ</button>
           </div>
         </form>
    </div>
</div>

</body>
</html>

<script type="text/javascript">
  $(document).ready(function(){$(".rightAccount").click(function(){$(".account").fadeToggle();});});
</script>