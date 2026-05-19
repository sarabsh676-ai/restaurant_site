<?php
session_start();
if(!isset($_SESSION['employee_logged'])){ header("Location: employee_login.php"); exit(); }
$chefName = $_SESSION['emp_name'] ?? 'الشيف';

$conn = new mysqli("localhost","root","","restaurant_db");

if(isset($_POST['toggle_item'])){
    $iid = intval($_POST['item_id']);
    $cur = intval($_POST['current']);
    $conn->query("UPDATE menu_items SET available=".($cur?0:1)." WHERE id=$iid");
    header("Location: chef_tasks.php"); exit();
}

if(isset($_POST['accept_order'])){
    $oid = intval($_POST['order_id']);
    date_default_timezone_set("Africa/Algiers");
    $now = date("H:i:s");
    $r = $conn->query("SELECT order_type FROM orders WHERE id=$oid LIMIT 1")->fetch_assoc();
    $newStatus = (isset($r['order_type']) && $r['order_type']==='pickup')
        ? 'جاهز للاستلام'
        : 'جاهز للتوصيل';
    $stmt = $conn->prepare("UPDATE orders SET status=?,accepted_by_chef=?,accepted_at_chef=? WHERE id=?");
    $stmt->bind_param("sssi",$newStatus,$chefName,$now,$oid);
    $stmt->execute();
    header("Location: chef_tasks.php"); exit();
}

$menuItems   = $conn->query("SELECT * FROM menu_items ORDER BY category,name")->fetch_all(MYSQLI_ASSOC);
$orders      = $conn->query("SELECT * FROM orders WHERE status='قيد التحضير' ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);
$doneToday   = $conn->query("SELECT COUNT(*) as c FROM orders WHERE accepted_by_chef='$chefName'")->fetch_assoc()['c'];
$arrivedCount= $conn->query("SELECT COUNT(*) as c FROM orders WHERE status='قيد التحضير' AND order_type='pickup' AND client_arrived=1")->fetch_assoc()['c'];

/* ══ قائمة الأكلات المعطّلة فقط ══ */
$unavailItems = array_filter($menuItems, fn($i) => !$i['available']);
$availCount   = count(array_filter($menuItems, fn($i) => $i['available']));
$unavailCount = count($unavailItems);

$conn->close();

$catLabel = ['traditional'=>'🍲 تقليدية','salty'=>'🧂 مالحة','dessert'=>'🍰 حلويات','juice'=>'🍹 عصائر'];
?>
<!DOCTYPE html>
<html lang="ar">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>مهام الشيف — Foodies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>
:root{--gold:#c9a84c;--dark:#0a0a0a;--dark2:#111111;--dark3:#1a1a1a;--white:#f5f0e8;--gray:#888;}
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Tajawal',sans-serif;background:var(--dark);color:var(--white);min-height:100vh;}
.navbar{position:sticky;top:0;width:100%;background:rgba(10,10,10,0.95);backdrop-filter:blur(20px);padding:16px 50px;display:flex;justify-content:space-between;align-items:center;z-index:1000;border-bottom:1px solid rgba(201,168,76,0.15);}
.logo{font-family:'Playfair Display',serif;font-size:20px;color:var(--gold);letter-spacing:2px;}
.logo span{font-style:italic;}
.nav-title{font-size:14px;color:rgba(245,240,232,0.5);letter-spacing:1px;}
.nav-title b{color:var(--gold);}
.nav-actions{display:flex;gap:10px;}
.nav-btn{padding:8px 18px;border:1px solid rgba(201,168,76,0.3);background:transparent;color:rgba(245,240,232,0.6);font-family:'Tajawal',sans-serif;font-size:12px;letter-spacing:1px;text-transform:uppercase;cursor:pointer;transition:0.3s;position:relative;overflow:hidden;}
.nav-btn::before{content:'';position:absolute;inset:0;background:rgba(201,168,76,0.08);transform:translateX(-100%);transition:0.3s;z-index:0;}
.nav-btn:hover::before{transform:translateX(0);}
.nav-btn:hover{color:var(--gold);border-color:var(--gold);}
.nav-btn span{position:relative;z-index:1;}
.nav-btn.logout{border-color:rgba(239,68,68,0.3);color:rgba(239,68,68,0.6);}
.nav-btn.logout::before{background:rgba(239,68,68,0.08);}
.nav-btn.logout:hover{color:#ef4444;border-color:#ef4444;}
.stats-section{display:grid;grid-template-columns:repeat(4,1fr);gap:1px;background:rgba(201,168,76,0.08);padding:30px 50px 0;max-width:1400px;margin:0 auto;}
.stat-card{background:var(--dark2);padding:24px;text-align:center;transition:0.3s;position:relative;overflow:hidden;}
.stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,var(--gold),transparent);transform:scaleX(0);transition:0.4s;}
.stat-card:hover::before{transform:scaleX(1);}
.stat-card:hover{background:var(--dark3);}
.stat-num{font-family:'Playfair Display',serif;font-size:38px;font-weight:700;color:var(--gold);margin-bottom:4px;}
.stat-lbl{font-size:10px;letter-spacing:3px;text-transform:uppercase;color:rgba(245,240,232,0.3);}
.stat-card.arrived-alert .stat-num{color:#22c55e;}
.stat-card.arrived-alert::before{background:linear-gradient(90deg,transparent,#22c55e,transparent);}
.stat-card.unavail-alert .stat-num{color:#ef4444;}
.stat-card.unavail-alert::before{background:linear-gradient(90deg,transparent,#ef4444,transparent);}
.refresh-info{text-align:center;font-size:11px;color:rgba(201,168,76,0.3);padding:10px;letter-spacing:1px;}
.divider{display:flex;align-items:center;gap:20px;padding:20px 50px 10px;max-width:1400px;margin:0 auto;opacity:0.2;}
.div-line{flex:1;height:1px;background:var(--gold);}
.div-icon{color:var(--gold);font-size:14px;}
.layout{display:flex;gap:1px;background:rgba(201,168,76,0.06);padding:0 50px 50px;max-width:1400px;margin:0 auto;flex-wrap:wrap;}
.menu-col{flex:1;min-width:280px;max-width:380px;background:var(--dark2);padding:24px;}
.panel-head{font-family:'Playfair Display',serif;font-size:16px;color:var(--white);margin-bottom:18px;padding-bottom:12px;border-bottom:1px solid rgba(201,168,76,0.15);}
.panel-head em{color:var(--gold);font-style:italic;}
.cat-title{font-size:9px;letter-spacing:3px;text-transform:uppercase;color:var(--gold);opacity:0.5;padding:10px 0 6px;margin-bottom:6px;border-bottom:1px solid rgba(201,168,76,0.08);}
.item-row{display:flex;justify-content:space-between;align-items:center;padding:10px 12px;margin-bottom:6px;border:1px solid rgba(201,168,76,0.1);background:rgba(255,255,255,0.02);transition:0.3s;}
.item-row:hover{border-color:rgba(201,168,76,0.3);background:rgba(201,168,76,0.04);}
.item-row.off{opacity:0.4;border-color:rgba(239,68,68,0.2);}
.iname{font-size:13px;color:var(--white);margin-bottom:2px;}
.iprice{font-size:11px;color:var(--gold);opacity:0.7;}
.item-right{display:flex;align-items:center;gap:8px;}
.avail{font-size:10px;padding:2px 8px;letter-spacing:1px;}
.av-yes{background:rgba(34,197,94,0.1);color:#22c55e;border:1px solid rgba(34,197,94,0.2);}
.av-no{background:rgba(239,68,68,0.1);color:#ef4444;border:1px solid rgba(239,68,68,0.2);}
.toggle{padding:5px 12px;border:none;cursor:pointer;font-family:'Tajawal',sans-serif;font-size:11px;font-weight:600;transition:0.3s;}
.t-on{background:rgba(34,197,94,0.15);color:#22c55e;border:1px solid rgba(34,197,94,0.3);}
.t-off{background:rgba(239,68,68,0.15);color:#ef4444;border:1px solid rgba(239,68,68,0.3);}
.t-on:hover{background:#22c55e;color:white;}
.t-off:hover{background:#ef4444;color:white;}
.orders-col{flex:2;min-width:300px;background:var(--dark2);padding:24px;}
.order-card{background:rgba(255,255,255,0.02);border:1px solid rgba(201,168,76,0.1);padding:18px;margin-bottom:14px;transition:0.3s;}
.order-card:hover{border-color:rgba(201,168,76,0.3);}
.order-card.urgent{border-color:rgba(239,68,68,0.4);}
.order-card.pickup-waiting{border-color:rgba(201,168,76,0.2);opacity:0.65;background:rgba(201,168,76,0.02);}
.order-card.pickup-arrived{border-color:rgba(34,197,94,0.5);background:rgba(34,197,94,0.04);animation:pulse-green 2s infinite;}
@keyframes pulse-green{0%,100%{box-shadow:0 0 0 0 rgba(34,197,94,0);}50%{box-shadow:0 0 0 6px rgba(34,197,94,0.15);}}
.order-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:6px;}
.oid{font-size:11px;letter-spacing:2px;color:rgba(245,240,232,0.3);text-transform:uppercase;}
.elapsed{font-size:12px;color:rgba(245,240,232,0.4);}
.urgent-tag{font-size:11px;color:#ef4444;font-weight:bold;animation:urg 2s infinite;}
@keyframes urg{0%,100%{opacity:1;}50%{opacity:0.4;}}
.type-badge{padding:4px 14px;font-size:12px;font-weight:700;letter-spacing:1px;}
.badge-delivery{background:rgba(249,115,22,0.12);border:1px solid rgba(249,115,22,0.3);color:#f97316;}
.badge-pickup{background:rgba(201,168,76,0.1);border:1px solid rgba(201,168,76,0.25);color:#c9a84c;}
.badge-arrived{background:rgba(34,197,94,0.15);border:1px solid rgba(34,197,94,0.4);color:#22c55e;padding:4px 14px;font-size:12px;font-weight:700;letter-spacing:1px;animation:blink-green 1.2s infinite;}
@keyframes blink-green{0%,100%{opacity:1;}50%{opacity:0.5;}}
.cname{font-family:'Playfair Display',serif;font-size:17px;color:var(--gold);margin-bottom:12px;}
.items-table{width:100%;border-collapse:collapse;margin-bottom:14px;font-size:13px;}
.items-table td{padding:7px 8px;border-bottom:1px solid rgba(255,255,255,0.03);color:rgba(245,240,232,0.7);}
.items-table td:last-child{text-align:left;color:var(--gold);}
.ok-icon{color:#22c55e;}
.no-icon{color:#ef4444;}
.order-foot{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding-top:12px;border-top:1px solid rgba(201,168,76,0.08);}
.total{font-size:14px;font-weight:bold;color:var(--gold);}
.warn{font-size:11px;color:#ef4444;}
.btn-accept{padding:10px 22px;background:transparent;border:1px solid rgba(34,197,94,0.4);color:#22c55e;font-family:'Tajawal',sans-serif;font-size:13px;font-weight:700;cursor:pointer;transition:0.4s;position:relative;overflow:hidden;}
.btn-accept::before{content:'';position:absolute;inset:0;background:#22c55e;transform:translateX(-100%);transition:0.4s;z-index:0;}
.btn-accept:hover::before{transform:translateX(0);}
.btn-accept:hover{color:white;}
.btn-accept span{position:relative;z-index:1;}
.btn-waiting{padding:10px 22px;background:transparent;border:1px solid rgba(201,168,76,0.2);color:rgba(201,168,76,0.35);font-family:'Tajawal',sans-serif;font-size:13px;font-weight:700;cursor:not-allowed;letter-spacing:1px;}
.empty{text-align:center;color:rgba(201,168,76,0.2);padding:60px;font-size:15px;letter-spacing:1px;}
.footer{background:var(--dark2);border-top:1px solid rgba(201,168,76,0.1);padding:20px 50px;display:flex;justify-content:space-between;align-items:center;}
.footer-logo{font-family:'Playfair Display',serif;font-size:16px;color:var(--gold);letter-spacing:2px;}
.footer-copy{font-size:11px;color:var(--gray);letter-spacing:1px;}

/* ══════════════════════════════════════════
   قسم الأكلات غير المتوفرة — تصميم جديد
══════════════════════════════════════════ */
.unavail-section{
    max-width:1400px;margin:0 auto;
    padding:0 50px 10px;
}

.unavail-header{
    display:flex;align-items:center;justify-content:space-between;
    margin-bottom:20px;
    flex-wrap:wrap;gap:12px;
}
.unavail-title-wrap{display:flex;align-items:center;gap:14px;}
.unavail-icon-box{
    width:48px;height:48px;
    background:rgba(239,68,68,0.1);
    border:1px solid rgba(239,68,68,0.3);
    display:flex;align-items:center;justify-content:center;
    font-size:22px;
    position:relative;
}
.unavail-icon-box::after{
    content:'';position:absolute;top:0;left:0;right:0;height:2px;
    background:linear-gradient(90deg,transparent,#ef4444,transparent);
}
.unavail-title{
    font-family:'Playfair Display',serif;
    font-size:22px;color:var(--white);
}
.unavail-title em{color:#ef4444;font-style:italic;}
.unavail-badge{
    padding:4px 14px;font-size:11px;font-weight:700;letter-spacing:2px;
    background:rgba(239,68,68,0.1);color:#ef4444;
    border:1px solid rgba(239,68,68,0.3);
}
.unavail-note{
    font-size:11px;color:rgba(245,240,232,0.25);letter-spacing:1px;
    margin-top:4px;
}

/* grid الأكلات المعطّلة */
.unavail-grid{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(260px,1fr));
    gap:1px;
    background:rgba(239,68,68,0.08);
    margin-bottom:30px;
}

.unavail-card{
    background:var(--dark2);
    position:relative;overflow:hidden;
    transition:0.4s;
}
.unavail-card:hover{background:var(--dark3);}
.unavail-card::before{
    content:'';position:absolute;top:0;left:0;right:0;height:2px;
    background:linear-gradient(90deg,transparent,#ef4444,transparent);
    transform:scaleX(0);transition:0.4s;
}
.unavail-card:hover::before{transform:scaleX(1);}

/* صورة الأكلة مع overlay */
.uc-img-wrap{position:relative;height:150px;overflow:hidden;}
.uc-img-wrap img{
    width:100%;height:100%;object-fit:cover;
    filter:brightness(0.45) grayscale(0.6);
    transition:transform 6s ease;
}
.unavail-card:hover .uc-img-wrap img{transform:scale(1.06);}
.uc-overlay{
    position:absolute;inset:0;
    display:flex;flex-direction:column;
    align-items:center;justify-content:center;
    gap:6px;
    background:rgba(10,10,10,0.55);
}
.uc-overlay-icon{font-size:28px;opacity:0.7;}
.uc-overlay-txt{
    font-size:10px;letter-spacing:2px;text-transform:uppercase;
    color:#ef4444;
    padding:3px 12px;
    border:1px solid rgba(239,68,68,0.4);
    background:rgba(239,68,68,0.1);
}

/* body */
.uc-body{padding:16px 18px 18px;}
.uc-cat{
    font-size:9px;letter-spacing:2px;text-transform:uppercase;
    color:rgba(245,240,232,0.2);margin-bottom:6px;
}
.uc-name{
    font-family:'Playfair Display',serif;
    font-size:17px;color:rgba(245,240,232,0.55);
    margin-bottom:4px;text-decoration:line-through;
    text-decoration-color:rgba(239,68,68,0.4);
}
.uc-price{
    font-size:14px;color:rgba(201,168,76,0.4);
    margin-bottom:14px;
}

/* زر التفعيل */
.btn-activate{
    width:100%;padding:11px;
    background:transparent;
    border:1px solid rgba(34,197,94,0.35);
    color:#22c55e;
    font-family:'Tajawal',sans-serif;
    font-size:13px;font-weight:700;letter-spacing:1px;
    cursor:pointer;transition:0.4s;
    position:relative;overflow:hidden;
    display:flex;align-items:center;justify-content:center;gap:8px;
}
.btn-activate::before{
    content:'';position:absolute;inset:0;
    background:linear-gradient(135deg,#22c55e,#16a34a);
    transform:translateX(-100%);transition:0.4s;z-index:0;
}
.btn-activate:hover::before{transform:translateX(0);}
.btn-activate:hover{color:white;border-color:#22c55e;}
.btn-activate span{position:relative;z-index:1;}

/* حالة فارغة */
.unavail-empty{
    padding:50px;text-align:center;
    background:var(--dark2);
    border:1px solid rgba(34,197,94,0.1);
}
.ue-icon{font-size:44px;margin-bottom:14px;opacity:0.5;}
.ue-title{
    font-family:'Playfair Display',serif;
    font-size:20px;color:rgba(34,197,94,0.7);
    margin-bottom:6px;
}
.ue-sub{font-size:11px;letter-spacing:2px;text-transform:uppercase;color:rgba(245,240,232,0.2);}

/* separator خاص */
.red-divider{
    display:flex;align-items:center;gap:16px;
    padding:14px 50px 14px;
    max-width:1400px;margin:0 auto;
    opacity:0.25;
}
.rd-line{flex:1;height:1px;background:#ef4444;}
.rd-icon{color:#ef4444;font-size:12px;}

@media(max-width:900px){
    .navbar{padding:14px 20px;}
    .stats-section{grid-template-columns:1fr 1fr;padding:20px 20px 0;}
    .layout{padding:0 20px 40px;}
    .divider,.red-divider{padding:16px 20px;}
    .unavail-section{padding:0 20px 10px;}
    .menu-col{max-width:100%;}
    .footer{padding:16px 20px;flex-direction:column;gap:8px;text-align:center;}
}
</style>
</head>
<body>

<nav class="navbar">
    <div class="logo">🍽️ <span>Foodies</span></div>
    <div class="nav-title">👨‍🍳 مهام الشيف — <b><?php echo htmlspecialchars($chefName); ?></b></div>
    <div class="nav-actions">
        <button class="nav-btn" onclick="location.href='employees.php'"><span>← رجوع</span></button>
        <form method="POST" action="logout.php" style="display:inline;">
            <button type="submit" class="nav-btn logout"><span>خروج</span></button>
        </form>
    </div>
</nav>

<!-- Stats — زدنا بطاقة غير المتوفرة -->
<div class="stats-section">
    <div class="stat-card"><div class="stat-num"><?php echo count($orders); ?></div><div class="stat-lbl">طلبات معلقة</div></div>
    <div class="stat-card"><div class="stat-num"><?php echo $doneToday; ?></div><div class="stat-lbl">أنجزتها</div></div>
    <div class="stat-card <?php echo $arrivedCount>0?'arrived-alert':''; ?>">
        <div class="stat-num"><?php echo $arrivedCount; ?></div>
        <div class="stat-lbl">زبون وصل ⚡</div>
    </div>
    <div class="stat-card <?php echo $unavailCount>0?'unavail-alert':''; ?>">
        <div class="stat-num"><?php echo $unavailCount; ?></div>
        <div class="stat-lbl">غير متوفرة ❌</div>
    </div>
</div>

<div class="refresh-info">تحديث تلقائي كل <span id="cd">15</span> ثانية</div>
<div class="divider"><div class="div-line"></div><div class="div-icon">✦</div><div class="div-line"></div></div>

<!-- ══════════════════════════════════════
     قسم الأكلات غير المتوفرة — جديد كلياً
══════════════════════════════════════ -->
<div class="unavail-section">
    <div class="unavail-header">
        <div class="unavail-title-wrap">
            <div class="unavail-icon-box">❌</div>
            <div>
                <div class="unavail-title">غير <em>متوفرة</em> حالياً</div>
                <div class="unavail-note">اضغط "تفعيل" باش ترجع الأكلة للقائمة</div>
            </div>
        </div>
        <?php if($unavailCount > 0): ?>
        <div class="unavail-badge"><?php echo $unavailCount; ?> أكلة معطّلة</div>
        <?php endif; ?>
    </div>

    <?php if(empty($unavailItems)): ?>
    <div class="unavail-empty">
        <div class="ue-icon">✅</div>
        <div class="ue-title">كل الأكلات متوفرة!</div>
        <div class="ue-sub">لا توجد أكلات معطّلة حالياً</div>
    </div>
    <?php else: ?>
    <div class="unavail-grid">
    <?php foreach($unavailItems as $item):
        $img = !empty($item['image_url']) ? htmlspecialchars($item['image_url'])
             : 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=400';
    ?>
    <div class="unavail-card">
        <div class="uc-img-wrap">
            <img src="<?php echo $img; ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
            <div class="uc-overlay">
                <div class="uc-overlay-icon">🚫</div>
                <div class="uc-overlay-txt">غير متوفرة</div>
            </div>
        </div>
        <div class="uc-body">
            <div class="uc-cat"><?php echo $catLabel[$item['category']]??$item['category']; ?></div>
            <div class="uc-name"><?php echo htmlspecialchars($item['name']); ?></div>
            <div class="uc-price"><?php echo number_format($item['price']); ?> DA</div>
            <form method="POST">
                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                <input type="hidden" name="current" value="0">
                <button type="submit" name="toggle_item" class="btn-activate">
                    <span>✅ تفعيل — إرجاع للقائمة</span>
                </button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<div class="red-divider"><div class="rd-line"></div><div class="rd-icon">✦</div><div class="rd-line"></div></div>
<!-- نهاية قسم غير المتوفرة -->

<!-- باقي الصفحة الأصلية بدون تغيير -->
<div class="layout">
    <div class="menu-col">
        <div class="panel-head">قائمة <em>الأكلات</em></div>
        <?php
        $grouped = [];
        foreach($menuItems as $m) $grouped[$m['category']][] = $m;
        foreach($grouped as $cat => $items):
        ?>
        <div class="cat-title"><?php echo $catLabel[$cat]??$cat; ?></div>
        <?php foreach($items as $item): $av=$item['available']; ?>
        <div class="item-row <?php echo $av?'':'off'; ?>">
            <div>
                <div class="iname"><?php echo htmlspecialchars($item['name']); ?></div>
                <div class="iprice"><?php echo $item['price']; ?> DA</div>
            </div>
            <div class="item-right">
                <span class="avail <?php echo $av?'av-yes':'av-no'; ?>"><?php echo $av?'✔':'✗'; ?></span>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                    <input type="hidden" name="current" value="<?php echo $av; ?>">
                    <button type="submit" name="toggle_item" class="toggle <?php echo $av?'t-on':'t-off'; ?>"><?php echo $av?'تعطيل':'تفعيل'; ?></button>
                </form>
            </div>
        </div>
        <?php endforeach; endforeach; ?>
    </div>

    <div class="orders-col">
        <div class="panel-head">طلبات <em>قيد التحضير</em> (<?php echo count($orders); ?>)</div>
        <?php if(!$orders): ?>
        <div class="empty">✦ لا توجد طلبات معلقة حالياً ✦</div>
        <?php else: foreach($orders as $o):
            $items         = json_decode($o['items'],true) ?: [];
            $otype         = $o['order_type']    ?? 'delivery';
            $isPickup      = ($otype === 'pickup');
            $clientArrived = isset($o['client_arrived']) && $o['client_arrived'] == 1;
            date_default_timezone_set("Africa/Algiers");
            $elapsed = max(0,round((time()-strtotime($o['order_date'].' '.$o['order_time']))/60));
            $urgent  = !$isPickup && $elapsed >= 15;
            $allOk   = true;
            $itemStatus = [];
            $conn3 = new mysqli("localhost","root","","restaurant_db");
            foreach($items as $item){
                $esc = $conn3->real_escape_string($item['name']);
                $row = $conn3->query("SELECT available FROM menu_items WHERE name='$esc' LIMIT 1")->fetch_assoc();
                $ok  = $row ? (bool)$row['available'] : true;
                if(!$ok) $allOk = false;
                $itemStatus[$item['name']] = $ok;
            }
            $conn3->close();
            $cardClass = '';
            if($isPickup && !$clientArrived) $cardClass = 'pickup-waiting';
            if($isPickup &&  $clientArrived) $cardClass = 'pickup-arrived';
            if($urgent)                      $cardClass .= ' urgent';
        ?>
        <div class="order-card <?php echo $cardClass; ?>">
            <div class="order-head">
                <span class="oid">طلب #<?php echo $o['id']; ?></span>
                <?php if($isPickup): ?>
                    <?php if($clientArrived): ?>
                        <span class="badge-arrived">⚡ الزبون وصل — ابدأ التحضير!</span>
                    <?php else: ?>
                        <span class="type-badge badge-pickup">🏃 استلام — ينتظر وصول الزبون</span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="type-badge badge-delivery">🛵 توصيل</span>
                <?php endif; ?>
                <span class="elapsed">⏱ منذ <?php echo $elapsed; ?> دقيقة</span>
                <?php if($urgent) echo '<span class="urgent-tag">⚠️ عاجل</span>'; ?>
            </div>
            <div class="cname">👤 <?php echo htmlspecialchars($o['client_name']); ?></div>
            <table class="items-table">
                <?php foreach($items as $item): $ok=$itemStatus[$item['name']]??true; ?>
                <tr>
                    <td><span class="<?php echo $ok?'ok-icon':'no-icon'; ?>"><?php echo $ok?'✔':'✗'; ?></span> <?php echo htmlspecialchars($item['name']); ?></td>
                    <td>x<?php echo $item['quantity']; ?></td>
                    <td><?php echo $item['price']*$item['quantity']; ?> DA</td>
                </tr>
                <?php endforeach; ?>
            </table>
            <div class="order-foot">
                <span class="total"><?php echo $o['price']; ?> DA</span>
                <?php if(!$allOk) echo '<span class="warn">⚠️ بعض الأكلات غير متوفرة</span>'; ?>
                <?php if($isPickup && !$clientArrived): ?>
                    <span class="btn-waiting">⏳ في انتظار وصول الزبون...</span>
                <?php else: ?>
                    <form method="POST">
                        <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                        <button type="submit" name="accept_order" class="btn-accept">
                            <span><?php echo $isPickup ? '✅ جاهز — سلّم للزبون' : '✅ قبول وإرسال للتوصيل'; ?></span>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<footer class="footer">
    <div class="footer-logo">🍽️ Foodies</div>
    <div class="footer-copy">© 2025 Foodies Restaurant — قالمة، الجزائر</div>
</footer>

<script>
let c=15; const cd=document.getElementById('cd');
setInterval(()=>{ c--; if(cd)cd.innerText=c; if(c<=0)location.reload(); },1000);
</script>
</body>
</html>