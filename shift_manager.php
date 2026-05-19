<?php
session_start();
if(!isset($_SESSION['employee_logged']) && !isset($_SESSION['admin_logged'])){
    header("Location: employee_login.php"); exit();
}
$managerName = $_SESSION['admin_name'] ?? $_SESSION['emp_name'] ?? 'المدير';

$conn = new mysqli("localhost","root","","restaurant_db");
$conn->set_charset("utf8mb4");
date_default_timezone_set("Africa/Algiers");
$today     = date("Y-m-d");
$thisWeek  = [];
for($i=0; $i<7; $i++){
    $thisWeek[] = date("Y-m-d", strtotime("monday this week +$i days"));
}

/* ══ إنشاء الجداول ══ */
$conn->query("CREATE TABLE IF NOT EXISTS shifts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    shift_date DATE NOT NULL,
    shift_type VARCHAR(20) DEFAULT 'normal',
    start_time TIME DEFAULT '09:00:00',
    end_time TIME DEFAULT '22:00:00',
    note TEXT,
    added_by VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_shift (employee_id, shift_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS backup_staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    main_employee_id INT NOT NULL,
    backup_employee_id INT NOT NULL,
    role VARCHAR(30) NOT NULL,
    active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_backup (main_employee_id, role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("ALTER TABLE employees ADD COLUMN IF NOT EXISTS is_on_shift TINYINT(1) DEFAULT 1");
$conn->query("ALTER TABLE employees ADD COLUMN IF NOT EXISTS shift_note VARCHAR(200) DEFAULT NULL");

/* ══ POST HANDLERS ══ */

// تسجيل مناوبة
if(isset($_POST['save_shift'])){
    $eid   = intval($_POST['emp_id']);
    $date  = $conn->real_escape_string($_POST['shift_date']);
    $type  = $conn->real_escape_string($_POST['shift_type']);
    $start = $conn->real_escape_string($_POST['start_time']??'09:00');
    $end   = $conn->real_escape_string($_POST['end_time']??'22:00');
    $note  = $conn->real_escape_string($_POST['shift_note']??'');
    $conn->query("INSERT INTO shifts(employee_id,shift_date,shift_type,start_time,end_time,note,added_by)
                  VALUES($eid,'$date','$type','$start','$end','$note','$managerName')
                  ON DUPLICATE KEY UPDATE
                  shift_type='$type',start_time='$start',end_time='$end',note='$note',added_by='$managerName'");
    // تحديث حالة الموظف إذا كان اليوم
    if($date === $today){
        $isOn = ($type==='off') ? 0 : 1;
        $conn->query("UPDATE employees SET is_on_shift=$isOn,shift_note='$note' WHERE id=$eid");
    }
    header("Location: shift_manager.php?ok=shift"); exit();
}

// تسجيل احتياطي
if(isset($_POST['save_backup'])){
    $main   = intval($_POST['main_id']);
    $backup = intval($_POST['backup_id']);
    $role   = $conn->real_escape_string($_POST['backup_role']);
    $conn->query("INSERT INTO backup_staff(main_employee_id,backup_employee_id,role)
                  VALUES($main,$backup,'$role')
                  ON DUPLICATE KEY UPDATE backup_employee_id=$backup,active=1");
    header("Location: shift_manager.php?ok=backup"); exit();
}

// تفعيل/إيقاف موظف اليوم يدوياً
if(isset($_POST['toggle_shift'])){
    $eid  = intval($_POST['emp_id']);
    $cur  = intval($_POST['current']);
    $note = $conn->real_escape_string($_POST['toggle_note']??'');
    $new  = $cur ? 0 : 1;
    $conn->query("UPDATE employees SET is_on_shift=$new,shift_note='$note' WHERE id=$eid");
    // سجّل في shifts
    $type = $new ? 'normal' : 'off';
    $conn->query("INSERT INTO shifts(employee_id,shift_date,shift_type,added_by)
                  VALUES($eid,'$today','$type','$managerName')
                  ON DUPLICATE KEY UPDATE shift_type='$type',added_by='$managerName'");
    header("Location: shift_manager.php"); exit();
}

// حذف مناوبة
if(isset($_POST['delete_shift'])){
    $conn->query("DELETE FROM shifts WHERE id=".intval($_POST['shift_id']));
    header("Location: shift_manager.php?tab=schedule"); exit();
}

/* ══ جلب البيانات ══ */
$employees = $conn->query("SELECT * FROM employees WHERE status='active' ORDER BY role,name")->fetch_all(MYSQLI_ASSOC);
$chefs     = array_filter($employees, fn($e)=>$e['role']==='chef');
$delivery  = array_filter($employees, fn($e)=>$e['role']==='delivery');

// مناوبات الأسبوع
$weekShifts = [];
$weekStart  = $thisWeek[0];
$weekEnd    = $thisWeek[6];
$shiftsRes  = $conn->query("SELECT s.*,e.name as emp_name,e.role as emp_role
                             FROM shifts s JOIN employees e ON s.employee_id=e.id
                             WHERE s.shift_date BETWEEN '$weekStart' AND '$weekEnd'
                             ORDER BY s.shift_date,e.role,e.name");
while($r=$shiftsRes->fetch_assoc()) $weekShifts[]=$r;

// الاحتياطيون
$backups = $conn->query("SELECT b.*,
                          e1.name as main_name, e1.role as main_role,
                          e2.name as backup_name
                          FROM backup_staff b
                          JOIN employees e1 ON b.main_employee_id=e1.id
                          JOIN employees e2 ON b.backup_employee_id=e2.id
                          WHERE b.active=1")->fetch_all(MYSQLI_ASSOC);

// حالة اليوم
$todayShifts = $conn->query("SELECT s.*,e.name,e.role FROM shifts s
                              JOIN employees e ON s.employee_id=e.id
                              WHERE s.shift_date='$today'")->fetch_all(MYSQLI_ASSOC);

// طلبات معلقة اليوم
$pendingOrders = intval($conn->query("SELECT COUNT(*) as c FROM orders WHERE status='قيد التحضير' AND order_date='$today'")->fetch_assoc()['c']);

// إحصائيات
$onShift  = intval($conn->query("SELECT COUNT(*) as c FROM employees WHERE is_on_shift=1 AND status='active'")->fetch_assoc()['c']);
$offShift = intval($conn->query("SELECT COUNT(*) as c FROM employees WHERE is_on_shift=0 AND status='active'")->fetch_assoc()['c']);

$conn->close();

$activeTab = $_GET['tab'] ?? 'today';
$ok        = $_GET['ok'] ?? '';

$roleLabel = ['chef'=>'👨‍🍳 شيف','delivery'=>'🚗 توصيل','manager'=>'💼 محاسبة','accountant'=>'💼 محاسبة'];
$shiftColors = [
    'normal'  => ['bg'=>'rgba(34,197,94,.12)','color'=>'#22c55e','label'=>'✅ يعمل'],
    'backup'  => ['bg'=>'rgba(201,168,76,.12)','color'=>'#c9a84c','label'=>'🔄 احتياطي'],
    'off'     => ['bg'=>'rgba(239,68,68,.12)', 'color'=>'#ef4444','label'=>'❌ إجازة'],
    'half'    => ['bg'=>'rgba(249,115,22,.12)','color'=>'#f97316','label'=>'⏰ نصف يوم'],
];
$dayNames = ['الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت','الأحد'];
?>
<!DOCTYPE html>
<html lang="ar">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>جدول المناوبات — Foodies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>
:root{--gold:#c9a84c;--dark:#0a0a0a;--dark2:#111;--dark3:#1a1a1a;--dark4:#222;--white:#f5f0e8;--gray:#888;--green:#22c55e;--red:#ef4444;--orange:#f97316;--blue:#3b82f6;}
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Tajawal',sans-serif;background:var(--dark);color:var(--white);min-height:100vh;}

.navbar{position:sticky;top:0;width:100%;background:rgba(10,10,10,.97);backdrop-filter:blur(20px);padding:14px 50px;display:flex;justify-content:space-between;align-items:center;z-index:1000;border-bottom:1px solid rgba(201,168,76,.15);}
.logo{font-family:'Playfair Display',serif;font-size:20px;color:var(--gold);letter-spacing:2px;}
.logo span{font-style:italic;}
.nav-title{font-size:13px;color:rgba(245,240,232,.45);}
.nav-title b{color:var(--gold);}
.nav-actions{display:flex;gap:8px;}
.nav-btn{padding:7px 16px;border:1px solid rgba(201,168,76,.3);background:transparent;color:rgba(245,240,232,.55);font-family:'Tajawal',sans-serif;font-size:11px;letter-spacing:1px;text-transform:uppercase;cursor:pointer;transition:.3s;position:relative;overflow:hidden;}
.nav-btn::before{content:'';position:absolute;inset:0;background:rgba(201,168,76,.08);transform:translateX(-100%);transition:.3s;z-index:0;}
.nav-btn:hover::before{transform:translateX(0);}
.nav-btn:hover{color:var(--gold);border-color:var(--gold);}
.nav-btn span{position:relative;z-index:1;}
.nav-btn.red{border-color:rgba(239,68,68,.3);color:rgba(239,68,68,.55);}
.nav-btn.red::before{background:rgba(239,68,68,.08);}
.nav-btn.red:hover{color:var(--red);border-color:var(--red);}

/* stats */
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:1px;background:rgba(201,168,76,.08);padding:28px 50px 0;max-width:1400px;margin:0 auto;}
.scard{background:var(--dark2);padding:20px;text-align:center;transition:.3s;position:relative;overflow:hidden;}
.scard::after{content:'';position:absolute;bottom:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,var(--gold),transparent);transform:scaleX(0);transition:.4s;}
.scard:hover::after{transform:scaleX(1);}
.scard:hover{background:var(--dark3);}
.sc-num{font-family:'Playfair Display',serif;font-size:34px;font-weight:700;color:var(--gold);margin-bottom:4px;}
.sc-lbl{font-size:9px;letter-spacing:2px;text-transform:uppercase;color:rgba(245,240,232,.28);}

/* tabs */
.tabs-wrap{background:var(--dark2);border-bottom:1px solid rgba(201,168,76,.08);padding:0 50px;display:flex;overflow-x:auto;}
.tab{padding:14px 20px;cursor:pointer;font-size:11px;letter-spacing:2px;text-transform:uppercase;font-weight:600;color:rgba(245,240,232,.28);border-bottom:2px solid transparent;transition:.3s;white-space:nowrap;user-select:none;}
.tab:hover{color:rgba(245,240,232,.6);}
.tab.active{color:var(--gold);border-bottom-color:var(--gold);}

.pane{display:none;padding:28px 50px 60px;max-width:1400px;margin:0 auto;}
.pane.active{display:block;}

/* section title */
.stitle{font-family:'Playfair Display',serif;font-size:18px;margin:20px 0 16px;padding-bottom:10px;border-bottom:1px solid rgba(201,168,76,.08);}
.stitle em{color:var(--gold);font-style:italic;}

/* alert */
.alert{display:flex;align-items:center;gap:10px;padding:12px 16px;margin-bottom:14px;font-size:13px;border:1px solid;}
.al-red{background:rgba(239,68,68,.06);border-color:rgba(239,68,68,.3);color:#fca5a5;}
.al-green{background:rgba(34,197,94,.06);border-color:rgba(34,197,94,.3);color:#86efac;}
.al-gold{background:rgba(201,168,76,.06);border-color:rgba(201,168,76,.25);color:var(--gold);}

/* today grid */
.today-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1px;background:rgba(201,168,76,.06);margin-bottom:20px;}
.emp-card{background:var(--dark2);padding:20px;transition:.35s;position:relative;overflow:hidden;}
.emp-card:hover{background:var(--dark3);}
.emp-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;transition:.4s;transform:scaleX(0);}
.emp-card:hover::before{transform:scaleX(1);}
.emp-card.on::before{background:linear-gradient(90deg,transparent,var(--green),transparent);}
.emp-card.off::before{background:linear-gradient(90deg,transparent,var(--red),transparent);}
.ec-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;}
.ec-name{font-family:'Playfair Display',serif;font-size:17px;}
.ec-role{font-size:10px;padding:2px 9px;letter-spacing:1px;border:1px solid;color:var(--gold);background:rgba(201,168,76,.08);border-color:rgba(201,168,76,.25);}
.ec-status{display:flex;align-items:center;gap:8px;margin-bottom:12px;}
.status-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;}
.dot-on{background:var(--green);box-shadow:0 0 8px rgba(34,197,94,.5);}
.dot-off{background:var(--red);}
.ec-note{font-size:12px;color:rgba(245,240,232,.3);margin-bottom:12px;min-height:16px;font-style:italic;}
.ec-backup{font-size:11px;color:rgba(201,168,76,.5);margin-bottom:12px;}
.ec-backup b{color:var(--gold);}

/* toggle form */
.toggle-form{display:flex;gap:6px;flex-wrap:wrap;}
.toggle-note-inp{flex:1;min-width:120px;padding:7px 10px;background:rgba(255,255,255,.03);border:1px solid rgba(201,168,76,.15);color:var(--white);font-family:'Tajawal',sans-serif;font-size:12px;outline:none;transition:.3s;}
.toggle-note-inp:focus{border-color:var(--gold);}
.toggle-note-inp::placeholder{color:rgba(245,240,232,.18);}
.btn-toggle-on{padding:8px 14px;background:transparent;border:1px solid rgba(34,197,94,.35);color:var(--green);font-family:'Tajawal',sans-serif;font-size:11px;font-weight:700;cursor:pointer;transition:.3s;}
.btn-toggle-on:hover{background:var(--green);color:white;}
.btn-toggle-off{padding:8px 14px;background:transparent;border:1px solid rgba(239,68,68,.35);color:var(--red);font-family:'Tajawal',sans-serif;font-size:11px;font-weight:700;cursor:pointer;transition:.3s;}
.btn-toggle-off:hover{background:var(--red);color:white;}

/* weekly schedule */
.week-table{width:100%;border-collapse:collapse;font-size:12px;}
.week-table th{background:var(--dark2);padding:10px 8px;text-align:center;font-size:9px;letter-spacing:2px;text-transform:uppercase;color:rgba(245,240,232,.28);border-bottom:1px solid rgba(201,168,76,.08);font-weight:normal;}
.week-table th.today-col{color:var(--gold);border-bottom-color:var(--gold);}
.week-table td{padding:6px 4px;border-bottom:1px solid rgba(255,255,255,.03);text-align:center;vertical-align:middle;}
.week-table tr:hover td{background:rgba(201,168,76,.025);}
.week-table .emp-col{text-align:right;padding:10px 12px;font-size:13px;font-weight:600;white-space:nowrap;}
.shift-pill{display:inline-block;padding:3px 9px;font-size:10px;border:1px solid;border-radius:2px;letter-spacing:.5px;cursor:default;}
.shift-empty{color:rgba(245,240,232,.12);font-size:18px;}

/* form */
.add-form{background:var(--dark2);border:1px solid rgba(201,168,76,.08);padding:20px;margin-bottom:16px;}
.form-tag{font-size:9px;letter-spacing:3px;text-transform:uppercase;color:var(--gold);opacity:.5;margin-bottom:12px;display:block;}
.fgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:8px;}
.fi{padding:10px 12px;background:rgba(255,255,255,.02);border:1px solid rgba(201,168,76,.12);color:var(--white);font-family:'Tajawal',sans-serif;font-size:13px;width:100%;outline:none;transition:.3s;}
.fi:focus{border-color:rgba(201,168,76,.4);background:rgba(201,168,76,.04);}
.fi::placeholder{color:rgba(245,240,232,.18);}
.fi option{background:var(--dark2);}
.btn-add{margin-top:10px;padding:10px 22px;background:transparent;border:1px solid rgba(201,168,76,.35);color:var(--gold);font-family:'Tajawal',sans-serif;font-size:12px;font-weight:700;letter-spacing:1px;cursor:pointer;transition:.4s;position:relative;overflow:hidden;}
.btn-add::before{content:'';position:absolute;inset:0;background:var(--gold);transform:translateX(-100%);transition:.4s;z-index:0;}
.btn-add:hover::before{transform:translateX(0);}
.btn-add:hover{color:var(--dark);}
.btn-add span{position:relative;z-index:1;}

/* backup cards */
.backup-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1px;background:rgba(201,168,76,.05);}
.bcard{background:var(--dark2);padding:20px;transition:.3s;position:relative;}
.bcard:hover{background:var(--dark3);}
.bcard::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,var(--gold),transparent);transform:scaleX(0);transition:.4s;}
.bcard:hover::before{transform:scaleX(1);}
.bc-role{font-size:9px;letter-spacing:2px;text-transform:uppercase;color:rgba(245,240,232,.2);margin-bottom:8px;}
.bc-arrow{display:flex;align-items:center;gap:12px;margin-bottom:12px;}
.bc-main{font-family:'Playfair Display',serif;font-size:16px;color:var(--white);}
.bc-arr{color:rgba(201,168,76,.4);font-size:20px;}
.bc-backup{font-family:'Playfair Display',serif;font-size:16px;color:var(--gold);}
.bc-note{font-size:11px;color:rgba(245,240,232,.25);}

/* data table */
.dtable{width:100%;border-collapse:collapse;font-size:12.5px;}
.dtable th{background:var(--dark2);padding:10px 12px;text-align:right;color:rgba(245,240,232,.25);font-size:9px;letter-spacing:2px;text-transform:uppercase;border-bottom:1px solid rgba(201,168,76,.08);font-weight:normal;}
.dtable td{padding:10px 12px;border-bottom:1px solid rgba(255,255,255,.025);vertical-align:middle;}
.dtable tr:hover td{background:rgba(201,168,76,.025);}
.btn-del{padding:4px 11px;background:transparent;border:1px solid rgba(239,68,68,.25);color:rgba(239,68,68,.6);cursor:pointer;font-size:10px;transition:.3s;font-family:'Tajawal',sans-serif;}
.btn-del:hover{background:var(--red);color:white;}

.divider{display:flex;align-items:center;gap:14px;margin:20px 0;opacity:.15;}
.div-line{flex:1;height:1px;background:var(--gold);}
.div-icon{color:var(--gold);font-size:12px;}

.empty-state{text-align:center;color:rgba(245,240,232,.1);padding:40px;letter-spacing:2px;font-size:11px;}

.footer{background:var(--dark2);border-top:1px solid rgba(201,168,76,.08);padding:16px 50px;display:flex;justify-content:space-between;align-items:center;}
.footer-logo{font-family:'Playfair Display',serif;font-size:16px;color:var(--gold);letter-spacing:2px;}
.footer-copy{font-size:10px;color:var(--gray);letter-spacing:1px;}

@media(max-width:900px){
    .navbar,.footer{padding:12px 16px;}
    .stats-row{grid-template-columns:1fr 1fr;padding:20px 16px 0;}
    .tabs-wrap{padding:0 16px;}
    .pane{padding:20px 16px 40px;}
    .week-table{display:block;overflow-x:auto;}
}
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="logo">🍽️ <span>Foodies</span></div>
    <div class="nav-title">🗓️ جدول المناوبات — <b><?php echo htmlspecialchars($managerName);?></b></div>
    <div class="nav-actions">
        <button class="nav-btn" onclick="location.href='<?php echo isset($_SESSION['admin_logged'])?'admin_dashboard.php':'employees.php';?>'"><span>← رجوع</span></button>
        <form method="POST" action="logout.php" style="display:inline;">
            <button type="submit" class="nav-btn red"><span>خروج</span></button>
        </form>
    </div>
</nav>

<!-- Stats -->
<div class="stats-row">
    <div class="scard"><div class="sc-num" style="color:var(--green);"><?php echo $onShift;?></div><div class="sc-lbl">موظف حاضر اليوم</div></div>
    <div class="scard"><div class="sc-num" style="color:var(--red);"><?php echo $offShift;?></div><div class="sc-lbl">في إجازة</div></div>
    <div class="scard"><div class="sc-num" style="color:var(--orange);"><?php echo $pendingOrders;?></div><div class="sc-lbl">طلبات معلقة</div></div>
    <div class="scard"><div class="sc-num" style="color:var(--gold);"><?php echo count($backups);?></div><div class="sc-lbl">احتياطيون مسجّلون</div></div>
</div>

<!-- Tabs -->
<div class="tabs-wrap">
    <div class="tab <?php echo $activeTab=='today'?'active':'';?>"    onclick="showTab('today',this)">📅 حالة اليوم</div>
    <div class="tab <?php echo $activeTab=='schedule'?'active':'';?>" onclick="showTab('schedule',this)">🗓️ جدول الأسبوع</div>
    <div class="tab <?php echo $activeTab=='backup'?'active':'';?>"   onclick="showTab('backup',this)">🔄 الموظفون الاحتياطيون</div>
    <div class="tab <?php echo $activeTab=='add'?'active':'';?>"      onclick="showTab('add',this)">➕ تسجيل مناوبة</div>
</div>

<!-- ══ TAB: حالة اليوم ══ -->
<div class="pane <?php echo $activeTab=='today'?'active':'';?>" id="pane-today">

    <?php if($ok==='shift'): ?>
    <div class="alert al-green">✅ تم حفظ المناوبة بنجاح</div>
    <?php elseif($ok==='backup'): ?>
    <div class="alert al-green">✅ تم حفظ الاحتياطي بنجاح</div>
    <?php endif;?>

    <?php if($offShift>0): ?>
    <div class="alert al-red">
        ⚠️ <strong><?php echo $offShift;?> موظف</strong> غائب اليوم —
        <?php
        $absent=array_filter($employees,fn($e)=>!$e['is_on_shift']);
        echo implode('، ',array_map(fn($e)=>$e['name'],array_values($absent)));
        ?>
    </div>
    <?php endif;?>

    <?php if($pendingOrders>0 && $offShift>0): ?>
    <div class="alert al-gold">
        🔄 يوجد <?php echo $pendingOrders;?> طلب معلق — تحقق من الاحتياطيين أدناه
    </div>
    <?php endif;?>

    <div class="stitle">حضور <em>اليوم</em> — <?php echo $today;?></div>
    <div class="today-grid">
    <?php foreach($employees as $e):
        $isOn = (bool)$e['is_on_shift'];
        // ابحث عن احتياطيه
        $myBackup = null;
        foreach($backups as $b){
            if($b['main_employee_id']==$e['id']){
                $myBackup=$b; break;
            }
        }
    ?>
    <div class="emp-card <?php echo $isOn?'on':'off';?>">
        <div class="ec-top">
            <div class="ec-name"><?php echo htmlspecialchars($e['name']);?></div>
            <span class="ec-role"><?php echo $roleLabel[$e['role']]??$e['role'];?></span>
        </div>
        <div class="ec-status">
            <div class="status-dot <?php echo $isOn?'dot-on':'dot-off';?>"></div>
            <span style="font-size:13px;font-weight:600;color:<?php echo $isOn?'var(--green)':'var(--red)';?>">
                <?php echo $isOn?'حاضر ✅':'غائب / إجازة ❌';?>
            </span>
        </div>
        <?php if($e['shift_note']): ?>
        <div class="ec-note">"<?php echo htmlspecialchars($e['shift_note']);?>"</div>
        <?php endif;?>
        <?php if(!$isOn && $myBackup): ?>
        <div class="ec-backup">🔄 الاحتياطي: <b><?php echo htmlspecialchars($myBackup['backup_name']);?></b></div>
        <?php elseif(!$isOn): ?>
        <div class="ec-backup" style="color:rgba(239,68,68,.4);">⚠️ لا يوجد احتياطي مسجّل</div>
        <?php endif;?>
        <form method="POST" class="toggle-form">
            <input type="hidden" name="emp_id" value="<?php echo $e['id'];?>">
            <input type="hidden" name="current" value="<?php echo (int)$isOn;?>">
            <input type="text" name="toggle_note" class="toggle-note-inp"
                   placeholder="<?php echo $isOn?'سبب الغياب...':'ملاحظة الحضور...';?>">
            <?php if($isOn): ?>
            <button type="submit" name="toggle_shift" class="btn-toggle-off">غائب ❌</button>
            <?php else: ?>
            <button type="submit" name="toggle_shift" class="btn-toggle-on">حاضر ✅</button>
            <?php endif;?>
        </form>
    </div>
    <?php endforeach;?>
    </div>
</div>

<!-- ══ TAB: جدول الأسبوع ══ -->
<div class="pane <?php echo $activeTab=='schedule'?'active':'';?>" id="pane-schedule">
    <div class="stitle">جدول <em>الأسبوع</em></div>

    <?php
    // نبني matrix: emp_id → date → shift
    $matrix = [];
    foreach($employees as $e) $matrix[$e['id']] = array_fill_keys($thisWeek, null);
    foreach($weekShifts as $s) $matrix[$s['employee_id']][$s['shift_date']] = $s;
    ?>

    <table class="week-table">
        <thead>
            <tr>
                <th style="text-align:right;">الموظف</th>
                <?php foreach($thisWeek as $i=>$d): ?>
                <th class="<?php echo $d===$today?'today-col':'';?>">
                    <?php echo $dayNames[$i];?><br>
                    <span style="font-size:10px;opacity:.6;"><?php echo substr($d,8);?>/<?php echo substr($d,5,2);?></span>
                    <?php if($d===$today) echo '<br><span style="color:var(--gold);font-size:9px;">● اليوم</span>';?>
                </th>
                <?php endforeach;?>
            </tr>
        </thead>
        <tbody>
        <?php foreach($employees as $e): ?>
        <tr>
            <td class="emp-col">
                <?php echo explode(' ',$roleLabel[$e['role']]??'')[0];?>
                <?php echo htmlspecialchars($e['name']);?>
            </td>
            <?php foreach($thisWeek as $d):
                $shift = $matrix[$e['id']][$d] ?? null;
                $si = $shift ? ($shiftColors[$shift['shift_type']]??$shiftColors['normal']) : null;
            ?>
            <td style="<?php echo $d===$today?'background:rgba(201,168,76,.04);':'';?>">
                <?php if($shift): ?>
                <span class="shift-pill"
                      style="background:<?php echo $si['bg'];?>;color:<?php echo $si['color'];?>;border-color:<?php echo $si['color'];?>44;"
                      title="<?php echo htmlspecialchars($shift['note']??'');?>">
                    <?php echo $si['label'];?>
                </span>
                <?php else: ?>
                <span class="shift-empty">—</span>
                <?php endif;?>
            </td>
            <?php endforeach;?>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table>

    <div class="divider"><div class="div-line"></div><div class="div-icon">✦</div><div class="div-line"></div></div>

    <!-- سجل المناوبات -->
    <div class="stitle">سجل <em>المناوبات</em></div>
    <?php if(empty($weekShifts)): ?>
    <div class="empty-state">✦ لا توجد مناوبات مسجّلة هذا الأسبوع ✦</div>
    <?php else: ?>
    <table class="dtable">
        <thead><tr><th>#</th><th>الموظف</th><th>الدور</th><th>التاريخ</th><th>النوع</th><th>من</th><th>إلى</th><th>ملاحظة</th><th>حذف</th></tr></thead>
        <tbody>
        <?php foreach($weekShifts as $s):
            $si=$shiftColors[$s['shift_type']]??$shiftColors['normal'];
        ?>
        <tr>
            <td style="color:rgba(245,240,232,.18);font-size:10px;"><?php echo $s['id'];?></td>
            <td style="font-weight:600;"><?php echo htmlspecialchars($s['emp_name']);?></td>
            <td><?php echo $roleLabel[$s['emp_role']]??$s['emp_role'];?></td>
            <td style="color:rgba(245,240,232,.4);font-size:11px;"><?php echo $s['shift_date'];?></td>
            <td><span style="padding:2px 9px;font-size:10px;background:<?php echo $si['bg'];?>;color:<?php echo $si['color'];?>;border:1px solid <?php echo $si['color'];?>44;"><?php echo $si['label'];?></span></td>
            <td style="color:rgba(245,240,232,.4);font-size:11px;"><?php echo substr($s['start_time'],0,5);?></td>
            <td style="color:rgba(245,240,232,.4);font-size:11px;"><?php echo substr($s['end_time'],0,5);?></td>
            <td style="color:rgba(245,240,232,.25);font-size:11px;"><?php echo htmlspecialchars($s['note']??'—');?></td>
            <td>
                <form method="POST" onsubmit="return confirm('حذف؟')">
                    <input type="hidden" name="shift_id" value="<?php echo $s['id'];?>">
                    <button type="submit" name="delete_shift" class="btn-del">حذف</button>
                </form>
            </td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table>
    <?php endif;?>
</div>

<!-- ══ TAB: الاحتياطيون ══ -->
<div class="pane <?php echo $activeTab=='backup'?'active':'';?>" id="pane-backup">

    <div class="stitle">إضافة <em>موظف احتياطي</em></div>
    <div class="add-form">
        <span class="form-tag">✦ كي الموظف الأصلي يكون غائب — من يحل محله؟</span>
        <form method="POST">
            <div class="fgrid">
                <select name="main_id" class="fi" required>
                    <option value="">الموظف الأصلي *</option>
                    <?php foreach($employees as $e): ?>
                    <option value="<?php echo $e['id'];?>"><?php echo htmlspecialchars($e['name']);?> — <?php echo $roleLabel[$e['role']]??$e['role'];?></option>
                    <?php endforeach;?>
                </select>
                <select name="backup_id" class="fi" required>
                    <option value="">الموظف الاحتياطي *</option>
                    <?php foreach($employees as $e): ?>
                    <option value="<?php echo $e['id'];?>"><?php echo htmlspecialchars($e['name']);?> — <?php echo $roleLabel[$e['role']]??$e['role'];?></option>
                    <?php endforeach;?>
                </select>
                <select name="backup_role" class="fi">
                    <option value="chef">👨‍🍳 يحل محل الشيف</option>
                    <option value="delivery">🚗 يحل محل التوصيل</option>
                </select>
            </div>
            <button type="submit" name="save_backup" class="btn-add"><span>💾 حفظ الاحتياطي</span></button>
        </form>
    </div>

    <div class="stitle">الاحتياطيون <em>المسجّلون</em></div>
    <?php if(empty($backups)): ?>
    <div class="empty-state">✦ لا يوجد احتياطيون مسجّلون بعد ✦</div>
    <?php else: ?>
    <div class="backup-grid">
    <?php foreach($backups as $b): ?>
    <div class="bcard">
        <div class="bc-role"><?php echo $b['role']==='chef'?'👨‍🍳 شيف':'🚗 توصيل';?></div>
        <div class="bc-arrow">
            <div class="bc-main"><?php echo htmlspecialchars($b['main_name']);?></div>
            <div class="bc-arr">→</div>
            <div class="bc-backup"><?php echo htmlspecialchars($b['backup_name']);?></div>
        </div>
        <div class="bc-note">إذا غاب <b><?php echo htmlspecialchars($b['main_name']);?></b> — يحل محله <b style="color:var(--gold);"><?php echo htmlspecialchars($b['backup_name']);?></b></div>
    </div>
    <?php endforeach;?>
    </div>
    <?php endif;?>
</div>

<!-- ══ TAB: تسجيل مناوبة ══ -->
<div class="pane <?php echo $activeTab=='add'?'active':'';?>" id="pane-add">
    <div class="stitle">تسجيل <em>مناوبة</em></div>
    <div class="add-form">
        <span class="form-tag">✦ سجّل مناوبة لأي موظف في أي يوم</span>
        <form method="POST">
            <div class="fgrid">
                <select name="emp_id" class="fi" required>
                    <option value="">اختر الموظف *</option>
                    <?php foreach($employees as $e): ?>
                    <option value="<?php echo $e['id'];?>"><?php echo htmlspecialchars($e['name']);?> — <?php echo $roleLabel[$e['role']]??$e['role'];?></option>
                    <?php endforeach;?>
                </select>
                <input type="date" name="shift_date" class="fi" value="<?php echo $today;?>" required>
                <select name="shift_type" class="fi">
                    <option value="normal">✅ يعمل</option>
                    <option value="off">❌ إجازة / غياب</option>
                    <option value="backup">🔄 احتياطي</option>
                    <option value="half">⏰ نصف يوم</option>
                </select>
                <input type="time" name="start_time" class="fi" value="09:00">
                <input type="time" name="end_time"   class="fi" value="22:00">
                <input type="text" name="shift_note" class="fi" placeholder="سبب الإجازة / ملاحظة">
            </div>
            <button type="submit" name="save_shift" class="btn-add"><span>💾 تسجيل المناوبة</span></button>
        </form>
    </div>

    <!-- تسجيل سريع للأسبوع -->
    <div class="stitle">تسجيل <em>سريع</em> لكامل الأسبوع</div>
    <div class="add-form">
        <span class="form-tag">✦ سجّل جدول موظف لكل أيام الأسبوع دفعة واحدة</span>
        <form method="POST" id="weekForm">
            <div class="fgrid" style="margin-bottom:12px;">
                <select name="emp_id" class="fi" required>
                    <option value="">اختر الموظف *</option>
                    <?php foreach($employees as $e): ?>
                    <option value="<?php echo $e['id'];?>"><?php echo htmlspecialchars($e['name']);?></option>
                    <?php endforeach;?>
                </select>
            </div>
            <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:4px;margin-bottom:10px;">
                <?php foreach($thisWeek as $i=>$d): ?>
                <div style="text-align:center;">
                    <div style="font-size:9px;letter-spacing:1px;color:rgba(245,240,232,.3);margin-bottom:4px;"><?php echo $dayNames[$i];?></div>
                    <select name="day_<?php echo $d;?>" class="fi" style="font-size:11px;padding:6px 4px;text-align:center;">
                        <option value="normal">✅</option>
                        <option value="off">❌</option>
                        <option value="half">⏰</option>
                    </select>
                </div>
                <?php endforeach;?>
            </div>
            <button type="button" class="btn-add" onclick="submitWeek()"><span>💾 حفظ الأسبوع كامل</span></button>
        </form>
    </div>
</div>

<footer class="footer">
    <div class="footer-logo">🍽️ Foodies</div>
    <div class="footer-copy">© 2025 Foodies Restaurant — قالمة · جدول المناوبات</div>
</footer>

<script>
function showTab(id,btn){
    document.querySelectorAll('.pane').forEach(p=>p.classList.remove('active'));
    document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
    document.getElementById('pane-'+id).classList.add('active');
    btn.classList.add('active');
    history.replaceState(null,'','?tab='+id);
}

/* تسجيل الأسبوع كامل — يرسل طلب لكل يوم تباعاً */
async function submitWeek(){
    const form  = document.getElementById('weekForm');
    const empId = form.querySelector('[name="emp_id"]').value;
    if(!empId){ alert('اختر الموظف أولاً'); return; }

    const days = <?php echo json_encode($thisWeek);?>;
    let count = 0;

    for(const d of days){
        const sel = form.querySelector('[name="day_'+d+'"]');
        const type = sel ? sel.value : 'normal';

        const fd = new FormData();
        fd.append('save_shift','1');
        fd.append('emp_id', empId);
        fd.append('shift_date', d);
        fd.append('shift_type', type);
        fd.append('start_time','09:00');
        fd.append('end_time','22:00');

        await fetch('shift_manager.php',{method:'POST',body:fd});
        count++;
    }
    alert('✅ تم حفظ '+count+' يوم بنجاح!');
    location.reload();
}

/* init tab from URL */
(function(){
    const t = '<?php echo $activeTab;?>';
    const p = document.getElementById('pane-'+t);
    if(p){
        document.querySelectorAll('.pane').forEach(x=>x.classList.remove('active'));
        document.querySelectorAll('.tab').forEach(x=>x.classList.remove('active'));
        p.classList.add('active');
        document.querySelectorAll('.tab').forEach(b=>{
            if(b.getAttribute('onclick')&&b.getAttribute('onclick').indexOf("'"+t+"'")!==-1)
                b.classList.add('active');
        });
    }
})();
</script>
</body>
</html>