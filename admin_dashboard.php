<?php
session_start();
if(!isset($_SESSION['admin_logged'])){ header("Location: admin_login.php"); exit(); }
$adminName = $_SESSION['admin_name'] ?? 'الأدمن';
$conn = new mysqli("localhost","root","","restaurant_db");
date_default_timezone_set("Africa/Algiers");
$today = date("Y-m-d");
$thisMonth = date("Y-m");

// ===== إضافة موظف =====
if(isset($_POST['add_employee'])){
    $name  = $conn->real_escape_string($_POST['emp_name']);
    $role  = $conn->real_escape_string($_POST['emp_role']);
    $age   = intval($_POST['emp_age']);
    $exp   = intval($_POST['emp_exp']);
    $phone = $conn->real_escape_string($_POST['emp_phone']);
    $sal   = floatval($_POST['emp_salary']);
    $user  = $conn->real_escape_string($_POST['emp_username']);
    $pass  = md5(trim($_POST['emp_password']));
    $conn->query("INSERT INTO employees (name,role,age,years_exp,phone,salary,username,password,status)
                  VALUES ('$name','$role',$age,$exp,'$phone',$sal,'$user','$pass','active')");
    header("Location: admin_dashboard.php?tab=employees&msg=added"); exit();
}

// ===== حذف موظف =====
if(isset($_POST['delete_employee'])){
    $id = intval($_POST['emp_id']);
    $conn->query("DELETE FROM employees WHERE id=$id");
    header("Location: admin_dashboard.php?tab=employees&msg=deleted"); exit();
}

// ===== تعديل راتب موظف =====
if(isset($_POST['update_salary'])){
    $id  = intval($_POST['emp_id']);
    $sal = floatval($_POST['salary']);
    $conn->query("UPDATE employees SET salary=$sal WHERE id=$id");
    header("Location: admin_dashboard.php?tab=employees"); exit();
}

// ===== تسجيل دفع راتب =====
if(isset($_POST['pay_salary'])){
    $eid    = intval($_POST['emp_id']);
    $amount = floatval($_POST['amount']);
    $month  = $conn->real_escape_string($_POST['month']);
    $note   = $conn->real_escape_string($_POST['note']??'');
    $conn->query("INSERT INTO salary_payments (employee_id,amount,month,paid_by,note)
                  VALUES ($eid,$amount,'$month','$adminName','$note')");
    header("Location: admin_dashboard.php?tab=salaries"); exit();
}

// ===== إضافة عطلة =====
if(isset($_POST['add_vacation'])){
    $eid   = intval($_POST['emp_id']);
    $start = $conn->real_escape_string($_POST['start_date']);
    $end   = $conn->real_escape_string($_POST['end_date']);
    $reason= $conn->real_escape_string($_POST['reason']??'');
    $conn->query("INSERT INTO vacations (employee_id,start_date,end_date,reason,status)
                  VALUES ($eid,'$start','$end','$reason','approved')");
    header("Location: admin_dashboard.php?tab=vacations"); exit();
}

// ===== تسجيل حضور =====
if(isset($_POST['save_attendance'])){
    $eid    = intval($_POST['emp_id']);
    $date   = $conn->real_escape_string($_POST['att_date']);
    $status = $conn->real_escape_string($_POST['att_status']);
    $note   = $conn->real_escape_string($_POST['att_note']??'');
    $conn->query("INSERT INTO attendance (employee_id,work_date,status,note)
                  VALUES ($eid,'$date','$status','$note')
                  ON DUPLICATE KEY UPDATE status='$status',note='$note'");
    header("Location: admin_dashboard.php?tab=attendance"); exit();
}

// ===== إضافة أكلة =====
if(isset($_POST['add_item'])){
    $name  = $conn->real_escape_string($_POST['item_name']);
    $cat   = $conn->real_escape_string($_POST['item_cat']);
    $price = floatval($_POST['item_price']);
    $desc  = $conn->real_escape_string($_POST['item_desc']??'');
    $img   = $conn->real_escape_string($_POST['item_img']??'');
    $conn->query("INSERT INTO menu_items (name,category,price,available,description,image_url)
                  VALUES ('$name','$cat',$price,1,'$desc','$img')");
    header("Location: admin_dashboard.php?tab=menu"); exit();
}

// ===== حذف أكلة =====
if(isset($_POST['delete_item'])){
    $id = intval($_POST['item_id']);
    $conn->query("DELETE FROM menu_items WHERE id=$id");
    header("Location: admin_dashboard.php?tab=menu"); exit();
}

// ===== تعديل سعر أكلة =====
if(isset($_POST['update_item_price'])){
    $id    = intval($_POST['item_id']);
    $price = floatval($_POST['new_price']);
    $conn->query("UPDATE menu_items SET price=$price WHERE id=$id");
    header("Location: admin_dashboard.php?tab=menu"); exit();
}

// ===== تبديل توفر أكلة =====
if(isset($_POST['toggle_item'])){
    $id  = intval($_POST['item_id']);
    $cur = intval($_POST['current']);
    $conn->query("UPDATE menu_items SET available=".($cur?0:1)." WHERE id=$id");
    header("Location: admin_dashboard.php?tab=menu"); exit();
}

// ===== حذف طلب =====
if(isset($_POST['delete_order'])){
    $id = intval($_POST['order_id']);
    $conn->query("DELETE FROM orders WHERE id=$id");
    header("Location: admin_dashboard.php?tab=orders"); exit();
}

// ===== جلب البيانات =====
$employees   = $conn->query("SELECT * FROM employees ORDER BY id")->fetch_all(MYSQLI_ASSOC);
$menuItems   = $conn->query("SELECT * FROM menu_items ORDER BY category,name")->fetch_all(MYSQLI_ASSOC);
$orders      = $conn->query("SELECT * FROM orders ORDER BY id DESC LIMIT 50")->fetch_all(MYSQLI_ASSOC);
$vacations   = $conn->query("SELECT v.*,e.name as emp_name FROM vacations v JOIN employees e ON v.employee_id=e.id ORDER BY v.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$salaries    = $conn->query("SELECT s.*,e.name as emp_name FROM salary_payments s JOIN employees e ON s.employee_id=e.id ORDER BY s.paid_at DESC LIMIT 30")->fetch_all(MYSQLI_ASSOC);
$attendance  = $conn->query("SELECT a.*,e.name as emp_name FROM attendance a JOIN employees e ON a.employee_id=e.id ORDER BY a.work_date DESC LIMIT 50")->fetch_all(MYSQLI_ASSOC);

// إحصائيات
$totalRev    = $conn->query("SELECT COALESCE(SUM(price),0) as t FROM orders WHERE status='تم التوصيل'")->fetch_assoc()['t'];
$monthRev    = $conn->query("SELECT COALESCE(SUM(price),0) as t FROM orders WHERE DATE_FORMAT(order_date,'%Y-%m')='$thisMonth' AND status='تم التوصيل'")->fetch_assoc()['t'];
$totalOrders = $conn->query("SELECT COUNT(*) as c FROM orders")->fetch_assoc()['c'];
$pendingOrders=$conn->query("SELECT COUNT(*) as c FROM orders WHERE status='قيد التحضير'")->fetch_assoc()['c'];
$totalEmp    = count($employees);
$totalItems  = count($menuItems);
$totalSalPaid= $conn->query("SELECT COALESCE(SUM(amount),0) as t FROM salary_payments WHERE DATE_FORMAT(paid_at,'%Y-%m')='$thisMonth'")->fetch_assoc()['t'];

$conn->close();

$roleLabel = ['chef'=>'👨‍🍳 شيف','delivery'=>'🚗 توصيل','manager'=>'💼 محاسبة'];
$catLabel  = ['traditional'=>'تقليدية','salty'=>'مالحة','dessert'=>'حلويات','juice'=>'عصائر'];
$statusColors=['تم التوصيل'=>'#22c55e','في الطريق'=>'#f97316','قيد التحضير'=>'#3b82f6','جاهز للتوصيل'=>'#a78bfa'];
$activeTab = $_GET['tab'] ?? 'overview';
$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="ar">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>لوحة الأدمن — Foodies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>
:root{ --gold:#c9a84c; --dark:#0a0a0a; --dark2:#111111; --dark3:#1a1a1a; --white:#f5f0e8; --gray:#888; }
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Tajawal',sans-serif;background:var(--dark);color:var(--white);min-height:100vh;}

/* Navbar */
.navbar{position:sticky;top:0;width:100%;background:rgba(10,10,10,0.97);backdrop-filter:blur(20px);padding:14px 40px;display:flex;justify-content:space-between;align-items:center;z-index:1000;border-bottom:1px solid rgba(201,168,76,0.15);}
.logo{font-family:'Playfair Display',serif;font-size:22px;color:var(--gold);letter-spacing:2px;}
.logo span{font-style:italic;}
.nav-title{font-size:13px;color:rgba(245,240,232,0.4);letter-spacing:1px;}
.nav-title b{color:var(--gold);}
.nav-actions{display:flex;gap:10px;}
.nav-btn{padding:8px 16px;border:1px solid rgba(201,168,76,0.3);background:transparent;color:rgba(245,240,232,0.6);font-family:'Tajawal',sans-serif;font-size:12px;letter-spacing:1px;text-transform:uppercase;cursor:pointer;transition:0.3s;position:relative;overflow:hidden;}
.nav-btn::before{content:'';position:absolute;inset:0;background:rgba(201,168,76,0.08);transform:translateX(-100%);transition:0.3s;z-index:0;}
.nav-btn:hover::before{transform:translateX(0);}
.nav-btn:hover{color:var(--gold);border-color:var(--gold);}
.nav-btn span{position:relative;z-index:1;}
.nav-btn.logout{border-color:rgba(239,68,68,0.3);color:rgba(239,68,68,0.6);}
.nav-btn.logout::before{background:rgba(239,68,68,0.08);}
.nav-btn.logout:hover{color:#ef4444;border-color:#ef4444;}

/* Tabs */
.tabs{display:flex;background:var(--dark2);border-bottom:1px solid rgba(201,168,76,0.1);overflow-x:auto;padding:0 40px;}
.tab{padding:15px 20px;cursor:pointer;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:rgba(245,240,232,0.3);border-bottom:2px solid transparent;transition:0.3s;font-weight:600;white-space:nowrap;}
.tab:hover{color:var(--gold);}
.tab.active{color:var(--gold);border-bottom-color:var(--gold);}

.tab-content{display:none;padding:30px 40px 50px;max-width:1400px;margin:0 auto;}
.tab-content.active{display:block;}

/* Stats */
.stat-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:1px;background:rgba(201,168,76,0.08);margin-bottom:20px;}
.scard{background:var(--dark2);padding:22px;text-align:center;transition:0.3s;position:relative;overflow:hidden;}
.scard::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,var(--gold),transparent);transform:scaleX(0);transition:0.4s;}
.scard:hover::before{transform:scaleX(1);}
.scard:hover{background:var(--dark3);}
.scard .n{font-family:'Playfair Display',serif;font-size:30px;font-weight:700;color:var(--gold);margin-bottom:4px;}
.scard .l{font-size:9px;letter-spacing:2px;text-transform:uppercase;color:rgba(245,240,232,0.3);}

/* Panel */
.panel-head{font-family:'Playfair Display',serif;font-size:20px;color:var(--white);margin-bottom:18px;padding-bottom:12px;border-bottom:1px solid rgba(201,168,76,0.1);}
.panel-head em{color:var(--gold);font-style:italic;}

/* Form */
.add-form{background:var(--dark2);border:1px solid rgba(201,168,76,0.1);padding:22px;margin-bottom:20px;}
.form-title{font-size:10px;letter-spacing:3px;text-transform:uppercase;color:var(--gold);opacity:0.6;margin-bottom:14px;}
.form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;}
.fi{padding:10px 13px;background:rgba(255,255,255,0.03);border:1px solid rgba(201,168,76,0.15);color:var(--white);font-family:'Tajawal',sans-serif;font-size:13px;width:100%;outline:none;transition:0.3s;}
.fi:focus{border-color:var(--gold);background:rgba(201,168,76,0.05);}
.fi::placeholder{color:rgba(245,240,232,0.2);}
.fi option{background:var(--dark2);}
.btn-submit{margin-top:12px;padding:10px 22px;background:transparent;border:1px solid rgba(201,168,76,0.4);color:var(--gold);font-family:'Tajawal',sans-serif;font-size:13px;font-weight:700;letter-spacing:1px;cursor:pointer;transition:0.4s;position:relative;overflow:hidden;}
.btn-submit::before{content:'';position:absolute;inset:0;background:var(--gold);transform:translateX(-100%);transition:0.4s;z-index:0;}
.btn-submit:hover::before{transform:translateX(0);}
.btn-submit:hover{color:var(--dark);}
.btn-submit span{position:relative;z-index:1;}

/* Table */
.data-table{width:100%;border-collapse:collapse;font-size:13px;}
.data-table th{background:var(--dark2);padding:11px 13px;text-align:right;color:rgba(245,240,232,0.3);font-size:9px;letter-spacing:2px;text-transform:uppercase;border-bottom:1px solid rgba(201,168,76,0.1);font-weight:normal;}
.data-table td{padding:11px 13px;border-bottom:1px solid rgba(255,255,255,0.03);vertical-align:middle;}
.data-table tr:hover td{background:rgba(201,168,76,0.03);}

/* Badges */
.badge{padding:3px 10px;font-size:10px;letter-spacing:1px;}
.b-active{background:rgba(34,197,94,0.1);color:#22c55e;border:1px solid rgba(34,197,94,0.2);}
.b-inactive{background:rgba(239,68,68,0.1);color:#ef4444;border:1px solid rgba(239,68,68,0.2);}
.b-gold{background:rgba(201,168,76,0.1);color:var(--gold);border:1px solid rgba(201,168,76,0.2);}
.b-blue{background:rgba(59,130,246,0.1);color:#3b82f6;border:1px solid rgba(59,130,246,0.2);}
.b-green{background:rgba(34,197,94,0.1);color:#22c55e;border:1px solid rgba(34,197,94,0.2);}
.b-red{background:rgba(239,68,68,0.1);color:#ef4444;border:1px solid rgba(239,68,68,0.2);}

/* Delete btn */
.btn-del{padding:5px 12px;background:transparent;border:1px solid rgba(239,68,68,0.3);color:rgba(239,68,68,0.7);cursor:pointer;font-size:11px;transition:0.3s;font-family:'Tajawal',sans-serif;}
.btn-del:hover{background:#ef4444;color:white;border-color:#ef4444;}
.btn-sm-gold{padding:5px 12px;background:transparent;border:1px solid rgba(201,168,76,0.3);color:var(--gold);cursor:pointer;font-size:11px;transition:0.3s;font-family:'Tajawal',sans-serif;}
.btn-sm-gold:hover{background:var(--gold);color:var(--dark);}

/* Divider */
.divider{display:flex;align-items:center;gap:16px;margin:24px 0;opacity:0.2;}
.div-line{flex:1;height:1px;background:var(--gold);}
.div-icon{color:var(--gold);font-size:12px;}

/* Alert */
.alert-success{background:rgba(34,197,94,0.08);border:1px solid rgba(34,197,94,0.3);color:#86efac;padding:12px 16px;margin-bottom:16px;font-size:13px;}
.alert-danger{background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.3);color:#fca5a5;padding:12px 16px;margin-bottom:16px;font-size:13px;}

/* Menu cards */
.menu-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:1px;background:rgba(201,168,76,0.06);margin-top:16px;}
.menu-card{background:var(--dark2);padding:0;overflow:hidden;transition:0.3s;}
.menu-card:hover{background:var(--dark3);}
.menu-card img{width:100%;height:120px;object-fit:cover;filter:brightness(0.8);}
.mc-body{padding:14px;}
.mc-name{font-size:14px;font-weight:600;margin-bottom:4px;}
.mc-cat{font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--gold);opacity:0.6;margin-bottom:8px;}
.mc-price{font-family:'Playfair Display',serif;font-size:20px;color:var(--gold);margin-bottom:12px;}
.mc-actions{display:flex;gap:6px;flex-wrap:wrap;}

/* Footer */
.footer{background:var(--dark2);border-top:1px solid rgba(201,168,76,0.1);padding:18px 40px;display:flex;justify-content:space-between;align-items:center;margin-top:20px;}
.footer-logo{font-family:'Playfair Display',serif;font-size:16px;color:var(--gold);letter-spacing:2px;}
.footer-copy{font-size:11px;color:var(--gray);letter-spacing:1px;}

@media(max-width:900px){
    .navbar,.footer{padding:14px 16px;}
    .tabs{padding:0 16px;}
    .tab-content{padding:20px 16px 40px;}
    .stat-grid{grid-template-columns:1fr 1fr;}
}
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="logo">🍽️ <span>Foodies</span></div>
    <div class="nav-title">👑 لوحة التحكم — <b><?php echo htmlspecialchars($adminName);?></b></div>
    <div class="nav-actions">
        <button class="nav-btn" onclick="location.href='index.html'"><span>🏠 الموقع</span></button>
        <button class="nav-btn" onclick="location.href='employees.php'"><span>👥 الموظفين</span></button>
        <form method="POST" action="admin_logout.php" style="display:inline;">
            <button type="submit" class="nav-btn logout"><span>خروج ←</span></button>
        </form>
    </div>
</nav>

<!-- Tabs -->
<div class="tabs">
    <div class="tab <?php echo $activeTab=='overview'?'active':'';?>" onclick="showTab('overview',this)">📊 نظرة عامة</div>
    <div class="tab <?php echo $activeTab=='employees'?'active':'';?>" onclick="showTab('employees',this)">👥 الموظفون</div>
    <div class="tab <?php echo $activeTab=='salaries'?'active':'';?>" onclick="showTab('salaries',this)">💰 الرواتب</div>
    <div class="tab <?php echo $activeTab=='attendance'?'active':'';?>" onclick="showTab('attendance',this)">📅 الحضور</div>
    <div class="tab <?php echo $activeTab=='vacations'?'active':'';?>" onclick="showTab('vacations',this)">🏖️ العطل</div>
    <div class="tab <?php echo $activeTab=='menu'?'active':'';?>" onclick="showTab('menu',this)">🍽️ القائمة</div>
    <div class="tab <?php echo $activeTab=='orders'?'active':'';?>" onclick="showTab('orders',this)">📦 الطلبات</div>
</div>

<!-- ===== نظرة عامة ===== -->
<div class="tab-content <?php echo $activeTab=='overview'?'active':'';?>" id="tab-overview">
    <div class="stat-grid">
        <div class="scard"><div class="n"><?php echo $totalEmp;?></div><div class="l">موظفون</div></div>
        <div class="scard"><div class="n"><?php echo $totalItems;?></div><div class="l">أكلات</div></div>
        <div class="scard"><div class="n"><?php echo $totalOrders;?></div><div class="l">طلبات</div></div>
        <div class="scard"><div class="n" style="color:#f97316;"><?php echo $pendingOrders;?></div><div class="l">طلبات معلقة</div></div>
        <div class="scard"><div class="n" style="color:#22c55e;"><?php echo number_format($monthRev);?></div><div class="l">DA إيراد الشهر</div></div>
        <div class="scard"><div class="n" style="color:var(--gold);"><?php echo number_format($totalRev);?></div><div class="l">DA إجمالي</div></div>
        <div class="scard"><div class="n" style="color:#ef4444;"><?php echo number_format($totalSalPaid);?></div><div class="l">DA رواتب الشهر</div></div>
        <div class="scard"><div class="n" style="color:#a78bfa;"><?php echo count($vacations);?></div><div class="l">طلبات عطلة</div></div>
    </div>
    <div class="divider"><div class="div-line"></div><div class="div-icon">✦</div><div class="div-line"></div></div>
    <!-- ملخص الموظفين -->
    <div class="panel-head">ملخص <em>الموظفين</em></div>
    <table class="data-table">
        <thead><tr><th>الاسم</th><th>الدور</th><th>الراتب</th><th>الحالة</th></tr></thead>
        <tbody>
        <?php foreach($employees as $e): ?>
        <tr>
            <td style="font-weight:600;"><?php echo htmlspecialchars($e['name']);?></td>
            <td><span class="badge b-gold"><?php echo $roleLabel[$e['role']]??$e['role'];?></span></td>
            <td style="color:var(--gold);font-weight:600;"><?php echo number_format($e['salary']??0);?> DA</td>
            <td><span class="badge <?php echo $e['status']=='active'?'b-active':'b-inactive';?>"><?php echo $e['status']=='active'?'نشط':'متوقف';?></span></td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table>
</div>

<!-- ===== الموظفون ===== -->
<div class="tab-content <?php echo $activeTab=='employees'?'active':'';?>" id="tab-employees">
    <?php if($msg=='added') echo '<div class="alert-success">✅ تمت إضافة الموظف بنجاح</div>';?>
    <?php if($msg=='deleted') echo '<div class="alert-danger">🗑️ تم حذف الموظف</div>';?>

    <div class="panel-head">إضافة <em>موظف</em></div>
    <div class="add-form">
        <div class="form-title">✦ موظف جديد</div>
        <form method="POST">
            <div class="form-grid">
                <input type="text"   name="emp_name"     class="fi" placeholder="الاسم الكامل *" required>
                <select name="emp_role" class="fi">
                    <option value="chef">👨‍🍳 شيف</option>
                    <option value="delivery">🚗 توصيل</option>
                    <option value="manager">💼 محاسبة</option>
                </select>
                <input type="number" name="emp_age"      class="fi" placeholder="العمر" min="18" max="70">
                <input type="number" name="emp_exp"      class="fi" placeholder="سنوات الخبرة" min="0">
                <input type="text"   name="emp_phone"    class="fi" placeholder="رقم الهاتف">
                <input type="number" name="emp_salary"   class="fi" placeholder="الراتب (DA)" min="0">
                <input type="text"   name="emp_username" class="fi" placeholder="اسم المستخدم *" required>
                <input type="password" name="emp_password" class="fi" placeholder="كلمة المرور *" required>
            </div>
            <button type="submit" name="add_employee" class="btn-submit"><span>➕ إضافة موظف</span></button>
        </form>
    </div>

    <div class="panel-head">قائمة <em>الموظفين</em></div>
    <table class="data-table">
        <thead><tr><th>#</th><th>الاسم</th><th>الدور</th><th>الهاتف</th><th>الراتب</th><th>المستخدم</th><th>الحالة</th><th>تعديل الراتب</th><th>حذف</th></tr></thead>
        <tbody>
        <?php foreach($employees as $e): ?>
        <tr>
            <td style="color:rgba(245,240,232,0.2);font-size:11px;"><?php echo $e['id'];?></td>
            <td style="font-weight:600;"><?php echo htmlspecialchars($e['name']);?></td>
            <td><span class="badge b-gold"><?php echo $roleLabel[$e['role']]??$e['role'];?></span></td>
            <td style="color:rgba(245,240,232,0.5);"><?php echo $e['phone']??'—';?></td>
            <td style="color:var(--gold);font-weight:600;"><?php echo number_format($e['salary']??0);?> DA</td>
            <td style="font-family:monospace;color:rgba(245,240,232,0.4);"><?php echo $e['username'];?></td>
            <td><span class="badge <?php echo $e['status']=='active'?'b-active':'b-inactive';?>"><?php echo $e['status']=='active'?'نشط':'متوقف';?></span></td>
            <td>
                <form method="POST" style="display:flex;gap:5px;align-items:center;">
                    <input type="hidden" name="emp_id" value="<?php echo $e['id'];?>">
                    <input type="number" name="salary" class="fi" style="width:100px;padding:5px 8px;" value="<?php echo $e['salary']??0;?>" min="0">
                    <button type="submit" name="update_salary" class="btn-sm-gold">حفظ</button>
                </form>
            </td>
            <td>
                <form method="POST" onsubmit="return confirm('حذف <?php echo htmlspecialchars($e['name']);?>؟')">
                    <input type="hidden" name="emp_id" value="<?php echo $e['id'];?>">
                    <button type="submit" name="delete_employee" class="btn-del">حذف</button>
                </form>
            </td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table>
</div>

<!-- ===== الرواتب ===== -->
<div class="tab-content <?php echo $activeTab=='salaries'?'active':'';?>" id="tab-salaries">
    <div class="panel-head">تسجيل <em>دفع راتب</em></div>
    <div class="add-form">
        <div class="form-title">✦ دفع راتب جديد</div>
        <form method="POST">
            <div class="form-grid">
                <select name="emp_id" class="fi" required>
                    <option value="">اختر الموظف *</option>
                    <?php foreach($employees as $e) echo "<option value='{$e['id']}'>{$e['name']} — ".number_format($e['salary']??0)." DA</option>";?>
                </select>
                <input type="number" name="amount"  class="fi" placeholder="المبلغ المدفوع (DA) *" required min="0">
                <input type="month"  name="month"   class="fi" value="<?php echo $thisMonth;?>" required>
                <input type="text"   name="note"    class="fi" placeholder="ملاحظة">
            </div>
            <button type="submit" name="pay_salary" class="btn-submit"><span>💰 تسجيل الدفع</span></button>
        </form>
    </div>

    <div class="panel-head">سجل <em>الرواتب</em></div>
    <table class="data-table">
        <thead><tr><th>#</th><th>الموظف</th><th>المبلغ</th><th>الشهر</th><th>التاريخ</th><th>ملاحظة</th></tr></thead>
        <tbody>
        <?php if(!$salaries): ?>
        <tr><td colspan="6" style="text-align:center;color:rgba(245,240,232,0.1);padding:30px;letter-spacing:2px;">✦ لا توجد سجلات ✦</td></tr>
        <?php else: foreach($salaries as $s): ?>
        <tr>
            <td style="color:rgba(245,240,232,0.2);font-size:11px;"><?php echo $s['id'];?></td>
            <td style="font-weight:600;"><?php echo htmlspecialchars($s['emp_name']);?></td>
            <td style="color:#22c55e;font-weight:700;"><?php echo number_format($s['amount']);?> DA</td>
            <td><span class="badge b-gold"><?php echo $s['month'];?></span></td>
            <td style="color:rgba(245,240,232,0.4);font-size:12px;"><?php echo $s['paid_at'];?></td>
            <td style="color:rgba(245,240,232,0.3);font-size:12px;"><?php echo htmlspecialchars($s['note']??'—');?></td>
        </tr>
        <?php endforeach; endif;?>
        </tbody>
    </table>
</div>

<!-- ===== الحضور ===== -->
<div class="tab-content <?php echo $activeTab=='attendance'?'active':'';?>" id="tab-attendance">
    <div class="panel-head">تسجيل <em>الحضور</em></div>
    <div class="add-form">
        <div class="form-title">✦ تسجيل يومي</div>
        <form method="POST">
            <div class="form-grid">
                <select name="emp_id" class="fi" required>
                    <option value="">اختر الموظف *</option>
                    <?php foreach($employees as $e) echo "<option value='{$e['id']}'>{$e['name']}</option>";?>
                </select>
                <input type="date" name="att_date"   class="fi" value="<?php echo $today;?>" required>
                <select name="att_status" class="fi">
                    <option value="present">✅ حاضر</option>
                    <option value="absent">❌ غائب</option>
                    <option value="late">⏰ متأخر</option>
                </select>
                <input type="text" name="att_note" class="fi" placeholder="ملاحظة">
            </div>
            <button type="submit" name="save_attendance" class="btn-submit"><span>📅 تسجيل</span></button>
        </form>
    </div>

    <div class="panel-head">سجل <em>الحضور</em></div>
    <table class="data-table">
        <thead><tr><th>الموظف</th><th>التاريخ</th><th>الحالة</th><th>ملاحظة</th></tr></thead>
        <tbody>
        <?php if(!$attendance): ?>
        <tr><td colspan="4" style="text-align:center;color:rgba(245,240,232,0.1);padding:30px;letter-spacing:2px;">✦ لا توجد سجلات ✦</td></tr>
        <?php else: foreach($attendance as $a):
            $sc=['present'=>'b-active','absent'=>'b-red','late'=>'b-blue'];
            $sl=['present'=>'✅ حاضر','absent'=>'❌ غائب','late'=>'⏰ متأخر'];
        ?>
        <tr>
            <td style="font-weight:600;"><?php echo htmlspecialchars($a['emp_name']);?></td>
            <td style="color:rgba(245,240,232,0.4);"><?php echo $a['work_date'];?></td>
            <td><span class="badge <?php echo $sc[$a['status']]??'b-gold';?>"><?php echo $sl[$a['status']]??$a['status'];?></span></td>
            <td style="color:rgba(245,240,232,0.3);font-size:12px;"><?php echo htmlspecialchars($a['note']??'—');?></td>
        </tr>
        <?php endforeach; endif;?>
        </tbody>
    </table>
</div>

<!-- ===== العطل ===== -->
<div class="tab-content <?php echo $activeTab=='vacations'?'active':'';?>" id="tab-vacations">
    <div class="panel-head">إضافة <em>عطلة</em></div>
    <div class="add-form">
        <div class="form-title">✦ عطلة جديدة</div>
        <form method="POST">
            <div class="form-grid">
                <select name="emp_id" class="fi" required>
                    <option value="">اختر الموظف *</option>
                    <?php foreach($employees as $e) echo "<option value='{$e['id']}'>{$e['name']}</option>";?>
                </select>
                <input type="date" name="start_date" class="fi" value="<?php echo $today;?>" required>
                <input type="date" name="end_date"   class="fi" value="<?php echo $today;?>" required>
                <input type="text" name="reason"     class="fi" placeholder="سبب الإجازة">
            </div>
            <button type="submit" name="add_vacation" class="btn-submit"><span>🏖️ إضافة عطلة</span></button>
        </form>
    </div>

    <div class="panel-head">سجل <em>العطل</em></div>
    <table class="data-table">
        <thead><tr><th>الموظف</th><th>من</th><th>إلى</th><th>الأيام</th><th>السبب</th><th>الحالة</th></tr></thead>
        <tbody>
        <?php if(!$vacations): ?>
        <tr><td colspan="6" style="text-align:center;color:rgba(245,240,232,0.1);padding:30px;letter-spacing:2px;">✦ لا توجد عطل ✦</td></tr>
        <?php else: foreach($vacations as $v):
            $days = (strtotime($v['end_date'])-strtotime($v['start_date']))/86400+1;
        ?>
        <tr>
            <td style="font-weight:600;"><?php echo htmlspecialchars($v['emp_name']);?></td>
            <td style="color:rgba(245,240,232,0.5);"><?php echo $v['start_date'];?></td>
            <td style="color:rgba(245,240,232,0.5);"><?php echo $v['end_date'];?></td>
            <td><span class="badge b-gold"><?php echo $days;?> أيام</span></td>
            <td style="color:rgba(245,240,232,0.3);font-size:12px;"><?php echo htmlspecialchars($v['reason']??'—');?></td>
            <td><span class="badge b-active">✅ مقبول</span></td>
        </tr>
        <?php endforeach; endif;?>
        </tbody>
    </table>
</div>

<!-- ===== القائمة ===== -->
<div class="tab-content <?php echo $activeTab=='menu'?'active':'';?>" id="tab-menu">
    <div class="panel-head">إضافة <em>أكلة</em></div>
    <div class="add-form">
        <div class="form-title">✦ أكلة جديدة</div>
        <form method="POST">
            <div class="form-grid">
                <input type="text"   name="item_name"  class="fi" placeholder="اسم الأكلة *" required>
                <select name="item_cat" class="fi">
                    <option value="traditional">🍲 تقليدية</option>
                    <option value="salty">🧂 مالحة</option>
                    <option value="dessert">🍰 حلويات</option>
                    <option value="juice">🍹 عصائر</option>
                </select>
                <input type="number" name="item_price" class="fi" placeholder="السعر (DA) *" required min="0">
                <input type="text"   name="item_desc"  class="fi" placeholder="وصف قصير">
                <input type="text"   name="item_img"   class="fi" placeholder="رابط الصورة (URL)">
            </div>
            <button type="submit" name="add_item" class="btn-submit"><span>➕ إضافة أكلة</span></button>
        </form>
    </div>

    <div class="panel-head">قائمة <em>الأكلات</em></div>
    <div class="menu-grid">
    <?php foreach($menuItems as $item): ?>
    <div class="menu-card">
        <?php if($item['image_url']): ?>
        <img src="<?php echo htmlspecialchars($item['image_url']);?>" alt="<?php echo htmlspecialchars($item['name']);?>">
        <?php else: ?>
        <div style="height:120px;background:#1a1a1a;display:flex;align-items:center;justify-content:center;font-size:36px;">🍽️</div>
        <?php endif;?>
        <div class="mc-body">
            <div class="mc-name"><?php echo htmlspecialchars($item['name']);?></div>
            <div class="mc-cat"><?php echo $catLabel[$item['category']]??$item['category'];?></div>
            <div class="mc-price"><?php echo number_format($item['price']);?> DA</div>
            <div class="mc-actions">
                <!-- تعديل السعر -->
                <form method="POST" style="display:flex;gap:4px;width:100%;margin-bottom:5px;">
                    <input type="hidden" name="item_id" value="<?php echo $item['id'];?>">
                    <input type="number" name="new_price" class="fi" style="padding:4px 8px;font-size:12px;" value="<?php echo $item['price'];?>" min="0">
                    <button type="submit" name="update_item_price" class="btn-sm-gold" style="white-space:nowrap;">سعر</button>
                </form>
                <!-- تفعيل/تعطيل -->
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="item_id" value="<?php echo $item['id'];?>">
                    <input type="hidden" name="current" value="<?php echo $item['available'];?>">
                    <button type="submit" name="toggle_item" class="<?php echo $item['available']?'btn-sm-gold':'btn-del';?>" style="font-size:11px;">
                        <?php echo $item['available']?'✅ متوفر':'❌ معطّل';?>
                    </button>
                </form>
                <!-- حذف -->
                <form method="POST" style="display:inline;" onsubmit="return confirm('حذف هذه الأكلة؟')">
                    <input type="hidden" name="item_id" value="<?php echo $item['id'];?>">
                    <button type="submit" name="delete_item" class="btn-del">حذف</button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach;?>
    </div>
</div>

<!-- ===== الطلبات ===== -->
<div class="tab-content <?php echo $activeTab=='orders'?'active':'';?>" id="tab-orders">
    <div class="panel-head">إدارة <em>الطلبات</em></div>
    <table class="data-table">
        <thead><tr><th>#</th><th>الزبون</th><th>التاريخ</th><th>الوقت</th><th>المبلغ</th><th>الحالة</th><th>الشيف</th><th>التوصيل</th><th>حذف</th></tr></thead>
        <tbody>
        <?php foreach($orders as $o):
            $color = $statusColors[$o['status']] ?? 'var(--gold)';
        ?>
        <tr>
            <td style="color:rgba(245,240,232,0.2);font-size:11px;">#<?php echo $o['id'];?></td>
            <td style="font-weight:600;"><?php echo htmlspecialchars($o['client_name']);?></td>
            <td style="color:rgba(245,240,232,0.4);font-size:12px;"><?php echo $o['order_date'];?></td>
            <td style="color:rgba(245,240,232,0.4);font-size:12px;"><?php echo $o['order_time'];?></td>
            <td style="color:var(--gold);font-weight:700;"><?php echo number_format($o['price']);?> DA</td>
            <td><span style="padding:3px 10px;font-size:10px;letter-spacing:1px;background:<?php echo $color;?>22;color:<?php echo $color;?>;border:1px solid <?php echo $color;?>44;"><?php echo $o['status'];?></span></td>
            <td style="color:rgba(245,240,232,0.4);font-size:12px;"><?php echo $o['accepted_by_chef']??'—';?></td>
            <td style="color:rgba(245,240,232,0.4);font-size:12px;"><?php echo $o['accepted_by_delivery']??'—';?></td>
            <td>
                <form method="POST" onsubmit="return confirm('حذف الطلب #<?php echo $o['id'];?>؟')">
                    <input type="hidden" name="order_id" value="<?php echo $o['id'];?>">
                    <button type="submit" name="delete_order" class="btn-del">حذف</button>
                </form>
            </td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table>
</div>

<!-- Footer -->
<footer class="footer">
    <div class="footer-logo">🍽️ Foodies</div>
    <div class="footer-copy">© 2025 Foodies Restaurant — قالمة، الجزائر</div>
</footer>

<script>
function showTab(id, btn){
    document.querySelectorAll('.tab-content').forEach(t=>t.classList.remove('active'));
    document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
    document.getElementById('tab-'+id).classList.add('active');
    btn.classList.add('active');
    history.replaceState(null,'','?tab='+id);
}
</script>
</body>
</html>