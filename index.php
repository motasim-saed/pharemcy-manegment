<?php
// index.php

session_start();

if(!isset($_SESSION['userId']))
{
  header('location:login.php');
  exit();
}

require 'assets/db.php';
require 'assets/function.php';

// جلب بيانات المستخدم من قاعدة البيانات وتخزينها في متغير $user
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

if (isset($_POST['safeIn']))
{
    $categoryName = $_POST['inName'];
    $filename = $_FILES['inPic']['name'];

    $target_dir = "photo/";
    $target_file = $target_dir . basename($filename);

    if (move_uploaded_file($_FILES["inPic"]["tmp_name"], $target_file)) {
        $stmt = $con->prepare("INSERT INTO categories (name, pic) VALUES (?, ?)");
        if ($stmt) {
            $stmt->bind_param("ss", $categoryName, $filename);
            if ($stmt->execute()) {
                $notice = "<div class='alert alert-success'>تم الحفظ بنجاح.</div>";
            } else {
                $notice = "<div class='alert alert-danger'>لم يتم الحفظ. خطأ: " . $stmt->error . "</div>";
            }
            $stmt->close();
        } else {
            $notice = "<div class='alert alert-danger'>خطأ في إعداد الاستعلام: " . $con->error . "</div>";
        }
    } else {
        $notice = "<div class='alert alert-danger'>حدث خطأ أثناء رفع الصورة.</div>";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title><?php echo siteTitle(); ?></title>
  <?php require "assets/autoloader.php" ?>
  <style type="text/css">
  <?php include 'css/customStyle.css'; ?>
  </style>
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
        <a href="index.php"><li style="color: white"><i class="fa fa-circle-o fa-fw"></i> الرئيسية</li></a>
        <a href="inventeries.php"><li><i class="fa fa-circle-o fa-fw"></i> الادوية</li></a>
       <a href="addnew.php"><li><i class="fa fa-circle-o fa-fw"></i> اضافة دواء جديد</li></a>
        <a href="reports.php"><li><i class="fa fa-circle-o fa-fw"></i> الفواتير</li></a>
      </ul>
    </div>
  </div>
  <div style="background:#1E282C;color: white;padding: 13px 17px;border-left: 3px solid #3C8DBC;"><span><i class="fa fa-globe fa-fw"></i> اعدادات اخرى</span></div>
  <div class="item">
      <ul class="nostyle zero">
        <a href="sitesetting.php"><li><i class="fa fa-circle-o fa-fw"></i> اعدادات النظام</li></a>
       <a href="profile.php"><li><i class="fa fa-circle-o fa-fw"></i> الملف الشخصي</li></a>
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
    <?php echo $notice; ?>
    <div>
      <span style="font-size: 16pt;color: #333333">التصنيفات </span>
      <a href="manageCat.php"><button class="btn btn-primary btn-sm pull-right" data-toggle="modal" data-target="#addIn"><i class="fa fa-gear  fa-fw"> </i>ادارة التصنيفات</button></a>

    </div>

  <?php
    $array = $con->query("SELECT id, name, pic FROM categories"); // تحديد الأعمدة المطلوبة
    if ($array) { // التحقق من نجاح الاستعلام
        while ($row = $array->fetch_assoc())
        {
            // استخدام Prepared Statement لعد الأدوية
            $stmt_count = $con->prepare("SELECT COUNT(*) AS total_medicines FROM inventeries WHERE catId = ?");
            $totalMedicines = 0; // قيمة افتراضية

            if ($stmt_count) {
                $stmt_count->bind_param("i", $row['id']);
                $stmt_count->execute();
                $result_count = $stmt_count->get_result();
                $row2 = $result_count->fetch_assoc();
                
                // هنا نستخدم الاسم المستعار 'total_medicines' الذي عرفناه في الاستعلام
                if ($row2 && isset($row2['total_medicines'])) {
                    $totalMedicines = $row2['total_medicines'];
                }
                $stmt_count->close();
            } else {
                error_log("Error preparing count statement in index.php: " . $con->error);
            }
  ?>
    <a href="inventeries.php?catId=<?php echo htmlspecialchars($row['id']) ?>"><div class="box2 col-md-3">
      <div class="center"> <img src="photo/<?php echo htmlspecialchars($row['pic']) ?>" style="width: 155px;height: 122px;" class='img-thumbnail'></div>
      <hr style="margin: 7px;">
      <span style="padding: 11px"><strong style="font-size: 10pt">الاسم</strong><span class="pull-right" style="color:blue;margin-right: 11px;"><?php echo htmlspecialchars($row['name']) ?></span></span>
      <hr style="margin: 7px;">
      <span style="padding: 11px"><strong style="font-size: 10pt">الادوية المتوفرة</strong><span class="pull-right" style="color:blue;margin-right: 11px"><?php echo $totalMedicines; ?></span></span>
    </div></a>
  <?php
        }
    } else {
        error_log("Error fetching categories in index.php: " . $con->error);
    }
   ?>
  </div>
</div>

<div id="addIn" class="modal fade" role="dialog">
  <div class="modal-dialog">

    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">اضافة تصنيف جديد</h4>
      </div>
      <div class="modal-body"> <form method="POST" enctype="multipart/form-data">
        <div style="width: 77%;margin: auto;">
          
          <div class="form-group">
            <label for="some" class="col-form-label">الاسم</label>
            <input type="text" name="inName" class="form-control" id="some" required>
          </div>
          <div class="form-group">
            <label for="2" class="col-form-label">الصورة</label>
            <input type="file" name="inPic" class="form-control" id="2" required>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">الغاء</button>
        <button type="submit" class="btn btn-primary" name="safeIn">حفظ</button>
      </div>
    </form>
    </div>

  </div>
</div>

</body>
</html>

<script type="text/javascript">
  $(document).ready(function(){$(".rightAccount").click(function(){$(".account").fadeToggle();});});
</script>