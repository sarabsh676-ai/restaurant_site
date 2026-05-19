<?php
session_start();
if(!isset($_SESSION['employee_logged'])){ header("Location: employee_login.php"); exit(); }
$saraName = $_SESSION['emp_name'] ?? 'سارة';

/* ══ اتصال XAMPP ══ */
$conn = new mysqli("localhost","root","","restaurant_db");
if($conn->connect_error){ die("فشل الاتصال: ".$conn->connect_error); }
$conn->set_charset("utf8mb4");
date_default_timezone_set("Africa/Algiers");
$today     = date("Y-m-d");
$thisMonth = date("Y-m");

/* ══ إنشاء الجداول تلقائياً إذا ما كانتش ══ */
$conn->query("CREATE TABLE IF NOT EXISTS expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    category VARCHAR(50) DEFAULT 'other',
    expense_date DATE NOT NULL,
    added_by VARCHAR(100),
    note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS stock_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    category VARCHAR(50) DEFAULT 'vegetables',
    quantity DECIMAL(10,3) DEFAULT 0,
    unit VARCHAR(20) DEFAULT 'كغ',
    min_stock DECIMAL(10,3) DEFAULT 5,
    price_per_unit DECIMAL(10,2) DEFAULT 0,
    last_updated DATE,
    note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS external_services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    provider VARCHAR(150),
    amount DECIMAL(10,2) NOT NULL,
    service_date DATE NOT NULL,
    category VARCHAR(50) DEFAULT 'other',
    status VARCHAR(20) DEFAULT 'paid',
    note TEXT,
    added_by VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS machines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    status VARCHAR(30) DEFAULT 'working',
    issue_note TEXT,
    last_checked DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

/* ══ POST HANDLERS ══ */

if(isset($_POST['add_expense'])){
    $t = $conn->real_escape_string(trim($_POST['title']));
    $a = floatval($_POST['amount']);
    $c = $conn->real_escape_string($_POST['category']);
    $d = $conn->real_escape_string($_POST['expense_date']);
    $n = $conn->real_escape_string($_POST['note']??'');
    $conn->query("INSERT INTO expenses(title,amount,category,expense_date,added_by,note)
                  VALUES('$t',$a,'$c','$d','$saraName','$n')");
    header("Location: sara_tasks.php?tab=expenses"); exit();
}
if(isset($_POST['delete_expense'])){
    $conn->query("DELETE FROM expenses WHERE id=".intval($_POST['exp_id']));
    header("Location: sara_tasks.php?tab=expenses"); exit();
}

if(isset($_POST['add_machine'])){
    $mn = $conn->real_escape_string(trim($_POST['machine_name']));
    $conn->query("INSERT INTO machines(name,status,last_checked)VALUES('$mn','working','$today')");
    header("Location: sara_tasks.php?tab=machines"); exit();
}
if(isset($_POST['update_machine'])){
    $mid  = intval($_POST['machine_id']);
    $ms   = $conn->real_escape_string($_POST['status']);
    $mn   = $conn->real_escape_string($_POST['issue_note']??'');
    $conn->query("UPDATE machines SET status='$ms',issue_note='$mn',last_checked='$today' WHERE id=$mid");
    header("Location: sara_tasks.php?tab=machines"); exit();
}
if(isset($_POST['delete_machine'])){
    $conn->query("DELETE FROM machines WHERE id=".intval($_POST['machine_id']));
    header("Location: sara_tasks.php?tab=machines"); exit();
}

if(isset($_POST['add_stock'])){
    $sn  = $conn->real_escape_string(trim($_POST['stock_name']));
    $sc  = $conn->real_escape_string($_POST['stock_cat']);
    $sq  = floatval($_POST['stock_qty']);
    $su  = $conn->real_escape_string($_POST['stock_unit']);
    $sm  = floatval($_POST['stock_min']??5);
    $sp  = floatval($_POST['stock_price']??0);
    $sno = $conn->real_escape_string($_POST['stock_note']??'');
    $conn->query("INSERT INTO stock_items(name,category,quantity,unit,min_stock,price_per_unit,last_updated,note)
                  VALUES('$sn','$sc',$sq,'$su',$sm,$sp,'$today','$sno')");
    header("Location: sara_tasks.php?tab=stock"); exit();
}
if(isset($_POST['update_stock'])){
    $sid = intval($_POST['stock_id']);
    $sq  = floatval($_POST['new_qty']);
    $conn->query("UPDATE stock_items SET quantity=$sq,last_updated='$today' WHERE id=$sid");
    header("Location: sara_tasks.php?tab=stock"); exit();
}
if(isset($_POST['delete_stock'])){
    $conn->query("DELETE FROM stock_items WHERE id=".intval($_POST['stock_id']));
    header("Location: sara_tasks.php?tab=stock"); exit();
}

if(isset($_POST['add_service'])){
    $st  = $conn->real_escape_string(trim($_POST['svc_title']));
    $sp  = $conn->real_escape_string($_POST['svc_provider']??'');
    $sa  = floatval($_POST['svc_amount']);
    $sd  = $conn->real_escape_string($_POST['svc_date']);
    $sc  = $conn->real_escape_string($_POST['svc_cat']);
    $ss  = $conn->real_escape_string($_POST['svc_status']);
    $sno = $conn->real_escape_string($_POST['svc_note']??'');
    $conn->query("INSERT INTO external_services(title,provider,amount,service_date,category,status,note,added_by)
                  VALUES('$st','$sp',$sa,'$sd','$sc','$ss','$sno','$saraName')");
    header("Location: sara_tasks.php?tab=services"); exit();
}
if(isset($_POST['delete_service'])){
    $conn->query("DELETE FROM external_services WHERE id=".intval($_POST['svc_id']));
    header("Location: sara_tasks.php?tab=services"); exit();
}

/* ══ جلب البيانات ══ */
$revToday = floatval($conn->query("SELECT COALESCE(SUM(price),0) as t FROM orders WHERE order_date='$today' AND status='تم التوصيل'")->fetch_assoc()['t']);
$revMonth = floatval($conn->query("SELECT COALESCE(SUM(price),0) as t FROM orders WHERE DATE_FORMAT(order_date,'%Y-%m')='$thisMonth' AND status='تم التوصيل'")->fetch_assoc()['t']);
$revTotal = floatval($conn->query("SELECT COALESCE(SUM(price),0) as t FROM orders WHERE status='تم التوصيل'")->fetch_assoc()['t']);
$expToday = floatval($conn->query("SELECT COALESCE(SUM(amount),0) as t FROM expenses WHERE expense_date='$today'")->fetch_assoc()['t']);
$expMonth = floatval($conn->query("SELECT COALESCE(SUM(amount),0) as t FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')='$thisMonth'")->fetch_assoc()['t']);
$expTotal = floatval($conn->query("SELECT COALESCE(SUM(amount),0) as t FROM expenses")->fetch_assoc()['t']);
$svcMonth = floatval($conn->query("SELECT COALESCE(SUM(amount),0) as t FROM external_services WHERE DATE_FORMAT(service_date,'%Y-%m')='$thisMonth'")->fetch_assoc()['t']);
$svcTotal = floatval($conn->query("SELECT COALESCE(SUM(amount),0) as t FROM external_services")->fetch_assoc()['t']);

$expenses   = $conn->query("SELECT * FROM expenses ORDER BY expense_date DESC,id DESC")->fetch_all(MYSQLI_ASSOC);
$services   = $conn->query("SELECT * FROM external_services ORDER BY service_date DESC,id DESC")->fetch_all(MYSQLI_ASSOC);
$machines   = $conn->query("SELECT * FROM machines ORDER BY status DESC,id ASC")->fetch_all(MYSQLI_ASSOC);
$stocks     = $conn->query("SELECT * FROM stock_items ORDER BY category,name")->fetch_all(MYSQLI_ASSOC);
$brokenCount= intval($conn->query("SELECT COUNT(*) as c FROM machines WHERE status='broken'")->fetch_assoc()['c']);
$lowStock   = array_filter($stocks,fn($s)=>floatval($s['quantity'])<=floatval($s['min_stock']));
$stockValue = array_sum(array_map(fn($s)=>floatval($s['quantity'])*floatval($s['price_per_unit']),$stocks));

$topItems=[];
foreach($conn->query("SELECT items FROM orders WHERE status='تم التوصيل'")->fetch_all(MYSQLI_ASSOC) as $row)
    foreach(json_decode($row['items'],true)??[] as $it)
        $topItems[$it['name']]=($topItems[$it['name']]??0)+$it['quantity'];
arsort($topItems); $topItems=array_slice($topItems,0,5,true);

$ordersCount= intval($conn->query("SELECT COUNT(*) as c FROM orders WHERE status='تم التوصيل'")->fetch_assoc()['c']);
$todayOrders= intval($conn->query("SELECT COUNT(*) as c FROM orders WHERE order_date='$today'")->fetch_assoc()['c']);
$delivCount = intval($conn->query("SELECT COUNT(*) as c FROM orders WHERE order_type='delivery' AND status='تم التوصيل'")->fetch_assoc()['c']);
$pickupCount= intval($conn->query("SELECT COUNT(*) as c FROM orders WHERE order_type='pickup' AND status='تم التوصيل'")->fetch_assoc()['c']);

/* رسم بياني آخر 6 أشهر */
$chartData=[];
for($i=5;$i>=0;$i--){
    $m=date("Y-m",strtotime("-$i months"));
    $r=floatval($conn->query("SELECT COALESCE(SUM(price),0) as t FROM orders WHERE DATE_FORMAT(order_date,'%Y-%m')='$m' AND status='تم التوصيل'")->fetch_assoc()['t']);
    $e=floatval($conn->query("SELECT COALESCE(SUM(amount),0) as t FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')='$m'")->fetch_assoc()['t']);
    $chartData[]=['month'=>substr($m,5),'rev'=>$r,'exp'=>$e,'profit'=>$r-$e];
}

$conn->close();

$profitToday=$revToday-$expToday;
$profitMonth=$revMonth-$expMonth-$svcMonth;
$profitTotal=$revTotal-$expTotal-$svcTotal;
$activeTab=$_GET['tab']??'overview';

$expCatLabel=['raw_material'=>'🥩 مواد خام','rent'=>'🏠 إيجار','electricity'=>'⚡ كهرباء',
              'water'=>'💧 ماء','salaries'=>'💼 رواتب','maintenance'=>'🔧 صيانة','other'=>'📦 أخرى'];
$stockCatLabel=['vegetables'=>'🥦 خضر','fruits'=>'🍎 فواكه','nuts'=>'🥜 مكسرات',
               'spices'=>'🌶️ توابل','dairy'=>'🧀 ألبان','meat'=>'🥩 لحوم','dry'=>'🌾 جافة','other'=>'📦 أخرى'];
$svcCatLabel=['maintenance'=>'🔧 صيانة','delivery'=>'🚚 توصيل مواد',
              'cleaning'=>'🧹 تنظيف','tech'=>'💻 تقنية','other'=>'📦 أخرى'];
$mStatInfo=['working'=>['l'=>'✅ تعمل','c'=>'#22c55e','b'=>'rgba(34,197,94,.12)'],
            'maintenance'=>['l'=>'🔧 صيانة','c'=>'#f97316','b'=>'rgba(249,115,22,.12)'],
            'broken'=>['l'=>'❌ عاطلة','c'=>'#ef4444','b'=>'rgba(239,68,68,.12)']];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>لوحة المحاسبة — <?php echo htmlspecialchars($saraName);?> — Foodies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<style>
:root{--gold:#c9a84c;--gold-l:#e8c97a;--dark:#0a0a0a;--dark2:#111111;--dark3:#1a1a1a;--dark4:#222;--white:#f5f0e8;--gray:#888;--green:#22c55e;--red:#ef4444;--orange:#f97316;--blue:#3b82f6;}
*{margin:0;padding:0;box-sizing:border-box;}
html{scroll-behavior:smooth;}
body{font-family:'Tajawal',sans-serif;background:var(--dark);color:var(--white);min-height:100vh;}

.navbar{position:sticky;top:0;width:100%;background:rgba(10,10,10,.97);backdrop-filter:blur(24px);padding:14px 48px;display:flex;justify-content:space-between;align-items:center;z-index:1000;border-bottom:1px solid rgba(201,168,76,.12);}
.logo{font-family:'Playfair Display',serif;font-size:20px;color:var(--gold);letter-spacing:2px;}
.logo span{font-style:italic;}
.nav-center{font-size:13px;color:rgba(245,240,232,.4);letter-spacing:1px;}
.nav-center b{color:var(--gold);}
.nav-role{font-size:10px;letter-spacing:2px;padding:2px 10px;background:rgba(201,168,76,.08);color:var(--gold);border:1px solid rgba(201,168,76,.25);margin-left:8px;}
.nav-actions{display:flex;gap:8px;}
.nav-btn{padding:7px 16px;border:1px solid rgba(201,168,76,.25);background:transparent;color:rgba(245,240,232,.5);font-family:'Tajawal',sans-serif;font-size:11px;letter-spacing:1px;text-transform:uppercase;cursor:pointer;transition:.3s;position:relative;overflow:hidden;}
.nav-btn::before{content:'';position:absolute;inset:0;background:rgba(201,168,76,.08);transform:translateX(-100%);transition:.3s;z-index:0;}
.nav-btn:hover::before{transform:translateX(0);}
.nav-btn:hover{color:var(--gold);border-color:var(--gold);}
.nav-btn span{position:relative;z-index:1;}
.nav-btn.red{border-color:rgba(239,68,68,.25);color:rgba(239,68,68,.5);}
.nav-btn.red::before{background:rgba(239,68,68,.08);}
.nav-btn.red:hover{color:var(--red);border-color:var(--red);}
.btn-pdf{padding:7px 16px;background:transparent;border:1px solid rgba(59,130,246,.35);color:var(--blue);font-family:'Tajawal',sans-serif;font-size:11px;font-weight:700;letter-spacing:1px;cursor:pointer;transition:.3s;}
.btn-pdf:hover{background:var(--blue);color:white;}

.tabs{display:flex;padding:0 48px;background:var(--dark2);border-bottom:1px solid rgba(201,168,76,.08);overflow-x:auto;}
.tab{padding:14px 20px;cursor:pointer;font-size:11px;letter-spacing:2px;text-transform:uppercase;font-weight:600;color:rgba(245,240,232,.28);border-bottom:2px solid transparent;transition:.3s;white-space:nowrap;user-select:none;}
.tab:hover{color:rgba(245,240,232,.6);}
.tab.active{color:var(--gold);border-bottom-color:var(--gold);}
.tbadge{display:inline-block;background:var(--red);color:white;font-size:9px;padding:1px 5px;margin-right:4px;vertical-align:middle;}

.tab-pane{display:none;padding:30px 48px 60px;max-width:1440px;margin:0 auto;}
.tab-pane.active{display:block;}

.stat-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:1px;background:rgba(201,168,76,.06);margin-bottom:1px;}
.scard{background:var(--dark2);padding:20px 16px;text-align:center;transition:.35s;position:relative;overflow:hidden;}
.scard::after{content:'';position:absolute;bottom:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,var(--gold),transparent);transform:scaleX(0);transition:.4s;}
.scard:hover::after{transform:scaleX(1);}
.scard:hover{background:var(--dark3);}
.sc-icon{font-size:20px;margin-bottom:7px;opacity:.7;}
.sc-num{font-family:'Playfair Display',serif;font-size:24px;font-weight:700;margin-bottom:4px;}
.sc-lbl{font-size:9px;letter-spacing:2px;text-transform:uppercase;color:rgba(245,240,232,.25);}

.profit-box{display:grid;grid-template-columns:repeat(3,1fr);gap:1px;background:rgba(201,168,76,.06);margin-bottom:20px;}
.pb-cell{background:var(--dark2);padding:22px;text-align:center;transition:.3s;position:relative;overflow:hidden;}
.pb-cell::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;}
.pb-cell.green::before{background:linear-gradient(90deg,transparent,var(--green),transparent);}
.pb-cell.red::before{background:linear-gradient(90deg,transparent,var(--red),transparent);}
.pb-cell.gold::before{background:linear-gradient(90deg,transparent,var(--gold),transparent);}
.pb-cell:hover{background:var(--dark3);}
.pb-period{font-size:9px;letter-spacing:3px;text-transform:uppercase;color:rgba(245,240,232,.22);margin-bottom:8px;}
.pb-num{font-family:'Playfair Display',serif;font-size:28px;font-weight:700;}
.pb-lbl{font-size:9px;letter-spacing:2px;text-transform:uppercase;color:rgba(245,240,232,.25);margin-top:5px;}

.chart-wrap{background:var(--dark2);border:1px solid rgba(201,168,76,.08);padding:22px;margin-bottom:18px;}
.chart-title{font-family:'Playfair Display',serif;font-size:16px;color:var(--white);margin-bottom:18px;}
.chart-title em{color:var(--gold);font-style:italic;}
.chart-bars{display:flex;align-items:flex-end;gap:8px;height:150px;}
.chart-col{flex:1;display:flex;flex-direction:column;align-items:center;gap:3px;height:100%;justify-content:flex-end;}
.bar-group{width:100%;display:flex;gap:3px;align-items:flex-end;}
.bar{flex:1;transition:.4s;position:relative;min-height:3px;}
.bar:hover::after{content:attr(data-val);position:absolute;bottom:calc(100% + 4px);left:50%;transform:translateX(-50%);background:var(--dark4);color:var(--gold);font-size:10px;padding:2px 6px;white-space:nowrap;border:1px solid rgba(201,168,76,.2);pointer-events:none;z-index:10;}
.bar.rev{background:linear-gradient(180deg,rgba(34,197,94,.8),rgba(34,197,94,.25));}
.bar.exp{background:linear-gradient(180deg,rgba(239,68,68,.8),rgba(239,68,68,.25));}
.bar.prf{background:linear-gradient(180deg,rgba(201,168,76,.8),rgba(201,168,76,.25));}
.chart-month{font-size:9px;letter-spacing:1px;color:rgba(245,240,232,.25);margin-top:5px;}
.chart-legend{display:flex;gap:14px;margin-top:12px;font-size:10px;}
.cl-item{display:flex;align-items:center;gap:5px;color:rgba(245,240,232,.4);letter-spacing:1px;}
.cl-dot{width:8px;height:8px;}

.section-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;padding-bottom:10px;border-bottom:1px solid rgba(201,168,76,.08);flex-wrap:wrap;gap:8px;}
.section-title{font-family:'Playfair Display',serif;font-size:18px;color:var(--white);}
.section-title em{color:var(--gold);font-style:italic;}
.section-count{font-size:10px;letter-spacing:2px;text-transform:uppercase;color:rgba(245,240,232,.2);}

.add-form{background:var(--dark2);border:1px solid rgba(201,168,76,.08);padding:18px;margin-bottom:16px;}
.form-label-top{font-size:9px;letter-spacing:3px;text-transform:uppercase;color:var(--gold);opacity:.5;margin-bottom:12px;display:block;}
.form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:8px;}
.fi{padding:10px 12px;background:rgba(255,255,255,.02);border:1px solid rgba(201,168,76,.12);color:var(--white);font-family:'Tajawal',sans-serif;font-size:13px;width:100%;outline:none;transition:.3s;}
.fi:focus{border-color:rgba(201,168,76,.4);background:rgba(201,168,76,.04);}
.fi::placeholder{color:rgba(245,240,232,.18);}
.fi option{background:var(--dark2);}
.btn-add{margin-top:10px;padding:10px 22px;background:transparent;border:1px solid rgba(201,168,76,.35);color:var(--gold);font-family:'Tajawal',sans-serif;font-size:12px;font-weight:700;letter-spacing:1px;cursor:pointer;transition:.4s;position:relative;overflow:hidden;}
.btn-add::before{content:'';position:absolute;inset:0;background:var(--gold);transform:translateX(-100%);transition:.4s;z-index:0;}
.btn-add:hover::before{transform:translateX(0);}
.btn-add:hover{color:var(--dark);}
.btn-add span{position:relative;z-index:1;}

.data-table{width:100%;border-collapse:collapse;font-size:12.5px;}
.data-table th{background:var(--dark2);padding:10px 12px;text-align:right;color:rgba(245,240,232,.25);font-size:9px;letter-spacing:2px;text-transform:uppercase;border-bottom:1px solid rgba(201,168,76,.08);font-weight:normal;}
.data-table td{padding:10px 12px;border-bottom:1px solid rgba(255,255,255,.025);vertical-align:middle;}
.data-table tr:hover td{background:rgba(201,168,76,.025);}
.badge{display:inline-block;padding:2px 9px;font-size:10px;letter-spacing:1px;border:1px solid;}
.badge-gold{background:rgba(201,168,76,.08);color:var(--gold);border-color:rgba(201,168,76,.2);}
.badge-red{background:rgba(239,68,68,.08);color:var(--red);border-color:rgba(239,68,68,.2);}
.badge-green{background:rgba(34,197,94,.08);color:var(--green);border-color:rgba(34,197,94,.2);}
.badge-blue{background:rgba(59,130,246,.08);color:var(--blue);border-color:rgba(59,130,246,.2);}
.btn-del{padding:4px 11px;background:transparent;border:1px solid rgba(239,68,68,.25);color:rgba(239,68,68,.6);cursor:pointer;font-size:10px;transition:.3s;font-family:'Tajawal',sans-serif;}
.btn-del:hover{background:var(--red);color:white;border-color:var(--red);}

.stock-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(215px,1fr));gap:1px;background:rgba(201,168,76,.04);margin-bottom:14px;}
.stock-card{background:var(--dark2);padding:18px;transition:.35s;position:relative;overflow:hidden;}
.stock-card:hover{background:var(--dark3);}
.stock-card.low{border-left:2px solid rgba(239,68,68,.5);}
.low-tag{position:absolute;top:10px;left:10px;background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.3);color:var(--red);font-size:9px;padding:2px 7px;letter-spacing:1px;animation:blinkTag 2s infinite;}
@keyframes blinkTag{0%,100%{opacity:1;}50%{opacity:.5;}}
.sk-cat{font-size:9px;letter-spacing:2px;text-transform:uppercase;color:rgba(245,240,232,.2);margin-bottom:5px;}
.sk-name{font-family:'Playfair Display',serif;font-size:16px;margin-bottom:8px;}
.sk-qty{font-family:'Playfair Display',serif;font-size:28px;font-weight:700;line-height:1;margin-bottom:3px;}
.sk-unit{font-size:10px;color:rgba(245,240,232,.3);margin-bottom:8px;}
.sk-bar-wrap{height:3px;background:rgba(255,255,255,.05);margin-bottom:10px;overflow:hidden;}
.sk-bar{height:100%;transition:.6s;}
.sk-price{font-size:11px;color:rgba(201,168,76,.45);margin-bottom:12px;}
.sk-form{display:flex;gap:6px;margin-top:10px;}
.sk-input{flex:1;padding:7px 9px;background:rgba(255,255,255,.02);border:1px solid rgba(201,168,76,.12);color:var(--white);font-size:12px;outline:none;font-family:'Tajawal',sans-serif;transition:.3s;}
.sk-input:focus{border-color:rgba(201,168,76,.35);}
.sk-btn{padding:7px 13px;background:transparent;border:1px solid rgba(201,168,76,.25);color:var(--gold);cursor:pointer;font-size:11px;font-weight:700;transition:.3s;font-family:'Tajawal',sans-serif;}
.sk-btn:hover{background:var(--gold);color:var(--dark);}

.machine-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:1px;background:rgba(201,168,76,.04);}
.mcard{background:var(--dark2);padding:20px;transition:.35s;position:relative;}
.mcard:hover{background:var(--dark3);}
.mcard-top{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px;}
.mname{font-family:'Playfair Display',serif;font-size:16px;}
.mstatus{padding:3px 9px;font-size:10px;letter-spacing:1px;border:1px solid;}
.mnote{font-size:11px;color:rgba(245,240,232,.25);margin:7px 0;min-height:16px;}
.mdate{font-size:9px;color:rgba(245,240,232,.15);margin-bottom:12px;letter-spacing:1px;}
.mform select,.mform input{width:100%;padding:8px 10px;margin-bottom:7px;background:rgba(255,255,255,.02);border:1px solid rgba(201,168,76,.12);color:var(--white);font-family:'Tajawal',sans-serif;font-size:11px;outline:none;transition:.3s;}
.mform select:focus,.mform input:focus{border-color:rgba(201,168,76,.35);}
.mform select option{background:var(--dark2);}
.mform input::placeholder{color:rgba(245,240,232,.18);}
.mform-btns{display:flex;gap:6px;}
.btn-save{flex:1;padding:8px;background:transparent;border:1px solid rgba(201,168,76,.25);color:var(--gold);font-family:'Tajawal',sans-serif;font-size:11px;font-weight:700;cursor:pointer;transition:.4s;position:relative;overflow:hidden;}
.btn-save::before{content:'';position:absolute;inset:0;background:var(--gold);transform:translateX(-100%);transition:.4s;z-index:0;}
.btn-save:hover::before{transform:translateX(0);}
.btn-save:hover{color:var(--dark);}
.btn-save span{position:relative;z-index:1;}

.alert{display:flex;align-items:center;gap:8px;padding:11px 14px;margin-bottom:14px;font-size:12px;border:1px solid;}
.alert-red{background:rgba(239,68,68,.06);border-color:rgba(239,68,68,.25);color:#fca5a5;}
.alert-gold{background:rgba(201,168,76,.06);border-color:rgba(201,168,76,.2);color:var(--gold-l);}

.top-list{list-style:none;}
.top-list li{display:flex;align-items:center;gap:12px;padding:11px 0;border-bottom:1px solid rgba(201,168,76,.05);}
.top-list li:last-child{border-bottom:none;}
.rank{width:24px;height:24px;border-radius:50%;background:rgba(201,168,76,.07);color:var(--gold);border:1px solid rgba(201,168,76,.18);display:flex;justify-content:center;align-items:center;font-size:10px;font-weight:bold;flex-shrink:0;}
.bar-wrap{flex:1;height:3px;background:rgba(255,255,255,.04);}
.bar-fill{height:100%;background:linear-gradient(90deg,var(--gold),var(--gold-l));}

.divider{display:flex;align-items:center;gap:14px;margin:18px 0;opacity:.15;}
.div-line{flex:1;height:1px;background:var(--gold);}
.div-icon{color:var(--gold);font-size:12px;}

.empty-state{text-align:center;color:rgba(245,240,232,.1);padding:40px;letter-spacing:2px;font-size:11px;}

.footer{background:var(--dark2);border-top:1px solid rgba(201,168,76,.08);padding:16px 48px;display:flex;justify-content:space-between;align-items:center;}
.footer-logo{font-family:'Playfair Display',serif;font-size:16px;color:var(--gold);letter-spacing:2px;}
.footer-copy{font-size:10px;color:var(--gray);letter-spacing:1px;}

@media(max-width:900px){
    .navbar,.footer{padding:12px 16px;}
    .tabs{padding:0 16px;}
    .tab-pane{padding:20px 16px 40px;}
    .profit-box{grid-template-columns:1fr;}
    .stat-grid{grid-template-columns:1fr 1fr;}
}
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="logo">🍽️ <span>Foodies</span></div>
    <div class="nav-center">
        <span class="nav-role">💼 محاسبة</span>
        <b><?php echo htmlspecialchars($saraName);?></b>
    </div>
    <div class="nav-actions">
        <button class="btn-pdf" onclick="generatePDF()">🖨️ PDF</button>
        <button class="nav-btn" onclick="location.href='employees.php'"><span>← رجوع</span></button>
        <form method="POST" action="logout.php" style="display:inline;">
            <button type="submit" class="nav-btn red"><span>خروج</span></button>
        </form>
    </div>
</nav>

<!-- Tabs -->
<div class="tabs" id="tabs-bar">
    <div class="tab <?php echo $activeTab=='overview'?'active':'';?>"  onclick="showTab('overview',this)">📊 نظرة عامة</div>
    <div class="tab <?php echo $activeTab=='expenses'?'active':'';?>"  onclick="showTab('expenses',this)">💸 المصاريف</div>
    <div class="tab <?php echo $activeTab=='services'?'active':'';?>"  onclick="showTab('services',this)">🔧 خدمات خارجية</div>
    <div class="tab <?php echo $activeTab=='stock'?'active':'';?>"     onclick="showTab('stock',this)">
        📦 السلع <?php if(count($lowStock)>0) echo '<span class="tbadge">'.count($lowStock).'</span>';?>
    </div>
    <div class="tab <?php echo $activeTab=='machines'?'active':'';?>"  onclick="showTab('machines',this)">
        ⚙️ الآلات <?php if($brokenCount>0) echo '<span class="tbadge">'.$brokenCount.'</span>';?>
    </div>
    <div class="tab <?php echo $activeTab=='top'?'active':'';?>"       onclick="showTab('top',this)">🏆 الأكثر مبيعاً</div>
</div>

<!-- ══ TAB: نظرة عامة ══ -->
<div class="tab-pane <?php echo $activeTab=='overview'?'active':'';?>" id="tab-overview">
    <div class="stat-grid" style="margin-bottom:1px;">
        <div class="scard"><div class="sc-icon">📈</div><div class="sc-num" style="color:var(--green);"><?php echo number_format($revToday);?></div><div class="sc-lbl">إيرادات اليوم DA</div></div>
        <div class="scard"><div class="sc-icon">📅</div><div class="sc-num" style="color:var(--green);"><?php echo number_format($revMonth);?></div><div class="sc-lbl">إيرادات الشهر DA</div></div>
        <div class="scard"><div class="sc-icon">💸</div><div class="sc-num" style="color:var(--red);"><?php echo number_format($expToday);?></div><div class="sc-lbl">مصاريف اليوم DA</div></div>
        <div class="scard"><div class="sc-icon">🔧</div><div class="sc-num" style="color:var(--orange);"><?php echo number_format($svcMonth);?></div><div class="sc-lbl">خدمات الشهر DA</div></div>
        <div class="scard"><div class="sc-icon">📦</div><div class="sc-num" style="color:var(--gold);"><?php echo number_format($stockValue);?></div><div class="sc-lbl">قيمة المخزون DA</div></div>
        <div class="scard"><div class="sc-icon">🛵</div><div class="sc-num"><?php echo $delivCount;?></div><div class="sc-lbl">طلبات موصّلة</div></div>
        <div class="scard"><div class="sc-icon">🏃</div><div class="sc-num"><?php echo $pickupCount;?></div><div class="sc-lbl">استلام شخصي</div></div>
        <div class="scard"><div class="sc-icon">⚙️</div><div class="sc-num" style="color:<?php echo $brokenCount>0?'var(--red)':'var(--green)';?>"><?php echo $brokenCount;?></div><div class="sc-lbl">آلات عاطلة</div></div>
    </div>

    <div class="profit-box">
        <div class="pb-cell <?php echo $profitToday>=0?'green':'red';?>">
            <div class="pb-period">اليوم</div>
            <div class="pb-num" style="color:<?php echo $profitToday>=0?'var(--green)':'var(--red)';?>"><?php echo ($profitToday>=0?'+':'').number_format($profitToday);?> DA</div>
            <div class="pb-lbl">فائدة صافية</div>
        </div>
        <div class="pb-cell <?php echo $profitMonth>=0?'green':'red';?>">
            <div class="pb-period">هذا الشهر</div>
            <div class="pb-num" style="color:<?php echo $profitMonth>=0?'var(--green)':'var(--red)';?>"><?php echo ($profitMonth>=0?'+':'').number_format($profitMonth);?> DA</div>
            <div class="pb-lbl">فائدة صافية</div>
        </div>
        <div class="pb-cell <?php echo $profitTotal>=0?'gold':'red';?>">
            <div class="pb-period">الإجمالي</div>
            <div class="pb-num" style="color:<?php echo $profitTotal>=0?'var(--gold)':'var(--red)';?>"><?php echo ($profitTotal>=0?'+':'').number_format($profitTotal);?> DA</div>
            <div class="pb-lbl">فائدة إجمالية</div>
        </div>
    </div>

    <div class="chart-wrap">
        <div class="chart-title">تطور الإيرادات والمصاريف — <em>آخر 6 أشهر</em></div>
        <?php $maxVal=max(1,...array_map(fn($c)=>max($c['rev'],$c['exp'],abs($c['profit'])),$chartData));?>
        <div class="chart-bars">
            <?php foreach($chartData as $cd):
                $rh=max(3,round(($cd['rev']/$maxVal)*140));
                $eh=max(3,round(($cd['exp']/$maxVal)*140));
                $ph=max(3,round((abs($cd['profit'])/$maxVal)*140));
            ?>
            <div class="chart-col">
                <div class="bar-group">
                    <div class="bar rev" style="height:<?php echo $rh;?>px" data-val="<?php echo number_format($cd['rev']);?> DA"></div>
                    <div class="bar exp" style="height:<?php echo $eh;?>px" data-val="<?php echo number_format($cd['exp']);?> DA"></div>
                    <div class="bar prf" style="height:<?php echo $ph;?>px" data-val="<?php echo ($cd['profit']>=0?'+':'').number_format($cd['profit']);?> DA"></div>
                </div>
                <div class="chart-month"><?php echo $cd['month'];?></div>
            </div>
            <?php endforeach;?>
        </div>
        <div class="chart-legend">
            <div class="cl-item"><div class="cl-dot" style="background:var(--green)"></div>إيرادات</div>
            <div class="cl-item"><div class="cl-dot" style="background:var(--red)"></div>مصاريف</div>
            <div class="cl-item"><div class="cl-dot" style="background:var(--gold)"></div>فائدة</div>
        </div>
    </div>

    <?php if($brokenCount>0): ?><div class="alert alert-red">⚠️ <strong><?php echo $brokenCount;?> آلة عاطلة</strong> — راجعي تبويب الآلات</div><?php endif;?>
    <?php if(count($lowStock)>0): ?><div class="alert alert-gold">📦 <strong><?php echo count($lowStock);?> سلعة</strong> وصلت للحد الأدنى — تحتاج تموين</div><?php endif;?>
</div>

<!-- ══ TAB: المصاريف ══ -->
<div class="tab-pane <?php echo $activeTab=='expenses'?'active':'';?>" id="tab-expenses">
    <div class="section-head">
        <div class="section-title">إضافة <em>مصروف</em></div>
        <div class="section-count"><?php echo count($expenses);?> سجل · إجمالي <?php echo number_format($expTotal);?> DA</div>
    </div>
    <div class="add-form">
        <span class="form-label-top">✦ مصروف جديد</span>
        <form method="POST">
            <div class="form-grid">
                <input type="text"   name="title"        class="fi" placeholder="عنوان المصروف *" required>
                <input type="number" name="amount"        class="fi" placeholder="المبلغ DA *" required min="0" step="0.01">
                <select name="category" class="fi"><?php foreach($expCatLabel as $k=>$v) echo "<option value='$k'>$v</option>";?></select>
                <input type="date"   name="expense_date" class="fi" value="<?php echo $today;?>" required>
                <input type="text"   name="note"         class="fi" placeholder="ملاحظة">
            </div>
            <button type="submit" name="add_expense" class="btn-add"><span>➕ إضافة مصروف</span></button>
        </form>
    </div>
    <?php if(empty($expenses)): ?>
    <div class="empty-state">✦ لا توجد مصاريف مسجّلة بعد ✦</div>
    <?php else: ?>
    <table class="data-table">
        <thead><tr><th>#</th><th>العنوان</th><th>المبلغ</th><th>الفئة</th><th>التاريخ</th><th>ملاحظة</th><th>حذف</th></tr></thead>
        <tbody>
        <?php foreach($expenses as $ex): ?>
        <tr>
            <td style="color:rgba(245,240,232,.18);font-size:10px;"><?php echo $ex['id'];?></td>
            <td style="font-weight:600;"><?php echo htmlspecialchars($ex['title']);?></td>
            <td style="color:var(--red);font-weight:700;"><?php echo number_format($ex['amount']);?> DA</td>
            <td><span class="badge badge-gold"><?php echo $expCatLabel[$ex['category']]??$ex['category'];?></span></td>
            <td style="color:rgba(245,240,232,.35);font-size:11px;"><?php echo $ex['expense_date'];?></td>
            <td style="color:rgba(245,240,232,.25);font-size:11px;"><?php echo htmlspecialchars($ex['note']??'—');?></td>
            <td><form method="POST" onsubmit="return confirm('حذف؟')"><input type="hidden" name="exp_id" value="<?php echo $ex['id'];?>"><button type="submit" name="delete_expense" class="btn-del">حذف</button></form></td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table>
    <?php endif;?>
</div>

<!-- ══ TAB: خدمات خارجية ══ -->
<div class="tab-pane <?php echo $activeTab=='services'?'active':'';?>" id="tab-services">
    <div class="section-head">
        <div class="section-title">إضافة <em>خدمة خارجية</em></div>
        <div class="section-count"><?php echo count($services);?> سجل · <?php echo number_format($svcTotal);?> DA</div>
    </div>
    <div class="add-form">
        <span class="form-label-top">✦ خدمة جديدة</span>
        <form method="POST">
            <div class="form-grid">
                <input type="text"   name="svc_title"    class="fi" placeholder="عنوان الخدمة *" required>
                <input type="text"   name="svc_provider" class="fi" placeholder="المزود / الشركة">
                <input type="number" name="svc_amount"   class="fi" placeholder="المبلغ DA *" required min="0" step="0.01">
                <input type="date"   name="svc_date"     class="fi" value="<?php echo $today;?>" required>
                <select name="svc_cat" class="fi"><?php foreach($svcCatLabel as $k=>$v) echo "<option value='$k'>$v</option>";?></select>
                <select name="svc_status" class="fi"><option value="paid">✅ مدفوع</option><option value="pending">⏳ معلّق</option></select>
                <input type="text"   name="svc_note"     class="fi" placeholder="ملاحظة">
            </div>
            <button type="submit" name="add_service" class="btn-add"><span>➕ إضافة خدمة</span></button>
        </form>
    </div>
    <?php if(empty($services)): ?>
    <div class="empty-state">✦ لا توجد خدمات مسجّلة بعد ✦</div>
    <?php else: ?>
    <table class="data-table">
        <thead><tr><th>#</th><th>الخدمة</th><th>المزود</th><th>المبلغ</th><th>الفئة</th><th>التاريخ</th><th>الحالة</th><th>ملاحظة</th><th>حذف</th></tr></thead>
        <tbody>
        <?php foreach($services as $sv): ?>
        <tr>
            <td style="color:rgba(245,240,232,.18);font-size:10px;"><?php echo $sv['id'];?></td>
            <td style="font-weight:600;"><?php echo htmlspecialchars($sv['title']);?></td>
            <td style="color:rgba(245,240,232,.4);font-size:11px;"><?php echo htmlspecialchars($sv['provider']??'—');?></td>
            <td style="color:var(--orange);font-weight:700;"><?php echo number_format($sv['amount']);?> DA</td>
            <td><span class="badge badge-gold"><?php echo $svcCatLabel[$sv['category']]??$sv['category'];?></span></td>
            <td style="color:rgba(245,240,232,.35);font-size:11px;"><?php echo $sv['service_date'];?></td>
            <td><span class="badge <?php echo $sv['status']==='paid'?'badge-green':'badge-red';?>"><?php echo $sv['status']==='paid'?'✅ مدفوع':'⏳ معلّق';?></span></td>
            <td style="color:rgba(245,240,232,.25);font-size:11px;"><?php echo htmlspecialchars($sv['note']??'—');?></td>
            <td><form method="POST" onsubmit="return confirm('حذف؟')"><input type="hidden" name="svc_id" value="<?php echo $sv['id'];?>"><button type="submit" name="delete_service" class="btn-del">حذف</button></form></td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table>
    <?php endif;?>
</div>

<!-- ══ TAB: السلع ══ -->
<div class="tab-pane <?php echo $activeTab=='stock'?'active':'';?>" id="tab-stock">
    <?php if(count($lowStock)>0): ?>
    <div class="alert alert-red">⚠️ <?php echo count($lowStock);?> سلعة وصلت للحد الأدنى: <strong><?php echo implode(' · ',array_map(fn($s)=>$s['name'],array_values($lowStock)));?></strong></div>
    <?php endif;?>
    <div class="section-head">
        <div class="section-title">إضافة <em>سلعة</em></div>
        <div class="section-count"><?php echo count($stocks);?> سلعة · قيمة <?php echo number_format($stockValue);?> DA</div>
    </div>
    <div class="add-form">
        <span class="form-label-top">✦ خضر، فواكه، مكسرات، عجائن...</span>
        <form method="POST">
            <div class="form-grid">
                <input type="text"   name="stock_name"  class="fi" placeholder="اسم السلعة *" required>
                <select name="stock_cat" class="fi"><?php foreach($stockCatLabel as $k=>$v) echo "<option value='$k'>$v</option>";?></select>
                <input type="number" name="stock_qty"   class="fi" placeholder="الكمية *" required min="0" step="0.01">
                <select name="stock_unit" class="fi">
                    <option value="كغ">كغ</option><option value="غ">غ</option>
                    <option value="ل">لتر</option><option value="علبة">علبة</option>
                    <option value="حبة">حبة</option><option value="كرتون">كرتون</option>
                </select>
                <input type="number" name="stock_min"   class="fi" placeholder="الحد الأدنى" min="0" step="0.01" value="5">
                <input type="number" name="stock_price" class="fi" placeholder="سعر الوحدة DA" min="0" step="0.01">
                <input type="text"   name="stock_note"  class="fi" placeholder="ملاحظة">
            </div>
            <button type="submit" name="add_stock" class="btn-add"><span>➕ إضافة للمخزون</span></button>
        </form>
    </div>
    <?php
    $bycat=[];
    foreach($stocks as $s) $bycat[$s['category']][]=$s;
    foreach($bycat as $cat=>$items):
    ?>
    <div class="divider"><div class="div-line"></div><div class="div-icon"><?php echo $stockCatLabel[$cat]??$cat;?></div><div class="div-line"></div></div>
    <div class="stock-grid">
    <?php foreach($items as $s):
        $isLow=floatval($s['quantity'])<=floatval($s['min_stock']);
        $pct=$s['min_stock']>0?min(100,round((floatval($s['quantity'])/floatval($s['min_stock']))*50)):100;
        $clr=$isLow?'var(--red)':'var(--green)';
    ?>
    <div class="stock-card <?php echo $isLow?'low':'';?>">
        <?php if($isLow): ?><div class="low-tag">⚠️ منخفض</div><?php endif;?>
        <div class="sk-cat"><?php echo $stockCatLabel[$s['category']]??$s['category'];?></div>
        <div class="sk-name"><?php echo htmlspecialchars($s['name']);?></div>
        <div class="sk-qty" style="color:<?php echo $clr;?>"><?php echo number_format(floatval($s['quantity']),2);?></div>
        <div class="sk-unit"><?php echo $s['unit'];?> · حد أدنى: <?php echo $s['min_stock'];?></div>
        <div class="sk-bar-wrap"><div class="sk-bar" style="width:<?php echo $pct;?>%;background:<?php echo $clr;?>"></div></div>
        <div class="sk-price"><?php echo number_format($s['price_per_unit']);?> DA/<?php echo $s['unit'];?></div>
        <div class="sk-form">
            <form method="POST" style="display:flex;gap:6px;flex:1">
                <input type="hidden" name="stock_id" value="<?php echo $s['id'];?>">
                <input type="number" name="new_qty" class="sk-input" placeholder="كمية جديدة" step="0.01" min="0">
                <button type="submit" name="update_stock" class="sk-btn">✓</button>
            </form>
            <form method="POST" onsubmit="return confirm('حذف؟')">
                <input type="hidden" name="stock_id" value="<?php echo $s['id'];?>">
                <button type="submit" name="delete_stock" class="sk-btn" style="border-color:rgba(239,68,68,.25);color:var(--red);">✕</button>
            </form>
        </div>
    </div>
    <?php endforeach;?>
    </div>
    <?php endforeach;?>
    <?php if(empty($stocks)): ?><div class="empty-state">✦ لا توجد سلع مسجّلة بعد ✦</div><?php endif;?>
</div>

<!-- ══ TAB: الآلات ══ -->
<div class="tab-pane <?php echo $activeTab=='machines'?'active':'';?>" id="tab-machines">
    <?php if($brokenCount>0): ?><div class="alert alert-red">⚠️ <strong><?php echo $brokenCount;?> آلة عاطلة</strong> تحتاج إصلاح فوري</div><?php endif;?>
    <div class="section-head">
        <div class="section-title">إضافة <em>آلة</em></div>
        <div class="section-count"><?php echo count($machines);?> آلة</div>
    </div>
    <div class="add-form">
        <form method="POST" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;">
            <input type="text" name="machine_name" class="fi" style="flex:1;min-width:200px;" placeholder="اسم الآلة الجديدة *" required>
            <button type="submit" name="add_machine" class="btn-add"><span>➕ إضافة آلة</span></button>
        </form>
    </div>
    <div class="machine-grid">
    <?php foreach($machines as $m):
        $si=$mStatInfo[$m['status']]??$mStatInfo['working'];
    ?>
    <div class="mcard">
        <div class="mcard-top">
            <div class="mname">⚙️ <?php echo htmlspecialchars($m['name']);?></div>
            <span class="mstatus" style="background:<?php echo $si['b'];?>;color:<?php echo $si['c'];?>;border-color:<?php echo $si['c'];?>44;"><?php echo $si['l'];?></span>
        </div>
        <div class="mnote"><?php echo htmlspecialchars($m['issue_note']??'');?></div>
        <div class="mdate">آخر فحص: <?php echo $m['last_checked']??'—';?></div>
        <form method="POST" class="mform">
            <input type="hidden" name="machine_id" value="<?php echo $m['id'];?>">
            <select name="status">
                <option value="working"     <?php echo $m['status']==='working'?'selected':'';?>>✅ تعمل</option>
                <option value="maintenance" <?php echo $m['status']==='maintenance'?'selected':'';?>>🔧 صيانة</option>
                <option value="broken"      <?php echo $m['status']==='broken'?'selected':'';?>>❌ عاطلة</option>
            </select>
            <input type="text" name="issue_note" placeholder="ملاحظة العطل..." value="<?php echo htmlspecialchars($m['issue_note']??'');?>">
            <div class="mform-btns">
                <button type="submit" name="update_machine" class="btn-save"><span>💾 حفظ</span></button>
                <form method="POST" style="display:contents;" onsubmit="return confirm('حذف هذه الآلة؟')">
                    <input type="hidden" name="machine_id" value="<?php echo $m['id'];?>">
                    <button type="submit" name="delete_machine" class="btn-del">🗑</button>
                </form>
            </div>
        </form>
    </div>
    <?php endforeach;?>
    <?php if(empty($machines)): ?><div class="empty-state" style="grid-column:span 3;">✦ لا توجد آلات مسجّلة بعد ✦</div><?php endif;?>
    </div>
</div>

<!-- ══ TAB: الأكثر مبيعاً ══ -->
<div class="tab-pane <?php echo $activeTab=='top'?'active':'';?>" id="tab-top">
    <div class="section-head">
        <div class="section-title">أكثر <em>الأكلات</em> مبيعاً</div>
        <div class="section-count"><?php echo $ordersCount;?> طلب مكتمل · <?php echo $todayOrders;?> اليوم</div>
    </div>
    <?php if(empty($topItems)): ?>
    <div class="empty-state">✦ لا توجد بيانات كافية بعد ✦</div>
    <?php else: $maxQty=max($topItems); $rank=1;?>
    <ul class="top-list">
    <?php foreach($topItems as $name=>$qty): ?>
    <li>
        <span class="rank"><?php echo $rank++;?></span>
        <span style="flex:0 0 180px;font-size:13px;"><?php echo htmlspecialchars($name);?></span>
        <div class="bar-wrap"><div class="bar-fill" style="width:<?php echo round(($qty/$maxQty)*100);?>%"></div></div>
        <span style="color:var(--gold);font-weight:700;font-size:14px;"><?php echo $qty;?> <span style="font-size:9px;opacity:.4;">قطعة</span></span>
    </li>
    <?php endforeach;?>
    </ul>
    <?php endif;?>
</div>

<footer class="footer">
    <div class="footer-logo">🍽️ Foodies</div>
    <div class="footer-copy">© 2025 Foodies Restaurant — قالمة، الجزائر · <?php echo htmlspecialchars($saraName);?></div>
</footer>

<script>
/* ══ TABS — يشتغلو 100% ══ */
function showTab(id, btn){
    document.querySelectorAll('.tab-pane').forEach(function(p){ p.classList.remove('active'); });
    document.querySelectorAll('.tab').forEach(function(t){ t.classList.remove('active'); });
    var pane = document.getElementById('tab-'+id);
    if(pane) pane.classList.add('active');
    if(btn)  btn.classList.add('active');
    history.replaceState(null,'','?tab='+id);
}

/* ══ إعادة التبويب عند تحميل الصفحة ══ */
(function(){
    var tab = '<?php echo $activeTab;?>';
    var pane = document.getElementById('tab-'+tab);
    if(pane){
        document.querySelectorAll('.tab-pane').forEach(function(p){ p.classList.remove('active'); });
        document.querySelectorAll('.tab').forEach(function(t){ t.classList.remove('active'); });
        pane.classList.add('active');
        var btns = document.querySelectorAll('.tab');
        btns.forEach(function(b){
            if(b.getAttribute('onclick') && b.getAttribute('onclick').indexOf("'"+tab+"'") !== -1){
                b.classList.add('active');
            }
        });
    }
})();

/* ══ PDF ══ */
function generatePDF(){
    var jspdf = window.jspdf;
    if(!jspdf){ alert('جاري تحميل مكتبة PDF...'); return; }
    var doc = new jspdf.jsPDF({orientation:'p',unit:'mm',format:'a4'});
    var today = new Date().toLocaleDateString('fr-DZ');
    doc.setFillColor(10,10,10); doc.rect(0,0,210,297,'F');
    doc.setFillColor(201,168,76); doc.rect(0,0,210,18,'F');
    doc.setTextColor(10,10,10); doc.setFontSize(13); doc.setFont('helvetica','bold');
    doc.text('Foodies - Rapport Comptable', 105, 11, {align:'center'});
    doc.setTextColor(201,168,76); doc.setFontSize(10); doc.setFont('helvetica','normal');
    doc.text('Date: '+today, 15, 27);
    doc.text('Responsable: <?php echo addslashes($saraName);?>', 15, 33);
    var rows = [
        ['Revenus du jour','<?php echo number_format($revToday);?> DA'],
        ['Revenus du mois','<?php echo number_format($revMonth);?> DA'],
        ['Revenus total','<?php echo number_format($revTotal);?> DA'],
        ['Depenses du mois','<?php echo number_format($expMonth);?> DA'],
        ['Services du mois','<?php echo number_format($svcMonth);?> DA'],
        ['Benefice du mois','<?php echo number_format($profitMonth);?> DA'],
        ['Benefice total','<?php echo number_format($profitTotal);?> DA'],
        ['Valeur stock','<?php echo number_format($stockValue);?> DA'],
    ];
    var y = 45;
    doc.setFillColor(30,30,30); doc.rect(0,y-5,210,8,'F');
    doc.setTextColor(201,168,76); doc.setFontSize(10); doc.setFont('helvetica','bold');
    doc.text('INDICATEURS FINANCIERS', 15, y);
    y += 8;
    rows.forEach(function(r,i){
        doc.setFillColor(i%2===0?18:23,i%2===0?18:23,i%2===0?18:23);
        doc.rect(0,y-4,210,7,'F');
        doc.setTextColor(180,180,180); doc.setFont('helvetica','normal'); doc.setFontSize(9);
        doc.text(r[0], 15, y);
        var v = parseFloat(r[1].replace(/\s/g,'').replace('DA',''));
        doc.setTextColor(v>=0?34:239, v>=0?197:68, v>=0?94:68);
        doc.text(r[1], 195, y, {align:'right'});
        y += 7;
    });
    doc.setFillColor(201,168,76); doc.rect(0,289,210,8,'F');
    doc.setTextColor(10,10,10); doc.setFontSize(8);
    doc.text('Foodies Restaurant - Guelma, Algerie - '+today, 105, 294, {align:'center'});
    doc.save('rapport_foodies_'+today.replace(/\//g,'-')+'.pdf');
}
</script>
</body>
</html>