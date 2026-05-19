<?php
session_start();
if(!isset($_SESSION['employee_logged'])){ header("Location: employee_login.php"); exit(); }
$dName = $_SESSION['emp_name'] ?? 'محمد';
$conn  = new mysqli("localhost","root","","restaurant_db");
date_default_timezone_set("Africa/Algiers");
$today = date("Y-m-d");

if(isset($_POST['start_delivery'])){
    $oid=intval($_POST['order_id'] ?? 0);
    $now=date("H:i:s");
    $s=$conn->prepare("UPDATE orders SET status='في الطريق',accepted_by_delivery=?,delivery_started_at=? WHERE id=?");
    $s->bind_param("ssi",$dName,$now,$oid); $s->execute();
    header("Location: delivery_tasks.php"); exit();
}
if(isset($_POST['confirm_delivery'])){
    $oid=intval($_POST['order_id'] ?? 0);
    $now=date("H:i:s");
    $s=$conn->prepare("UPDATE orders SET status='تم التوصيل',delivered_at=? WHERE id=?");
    $s->bind_param("si",$now,$oid); $s->execute();
    $earn=50;
    $conn->query("INSERT INTO delivery_points (employee_name,points,deliveries_count,earn,record_date)
        VALUES ('$dName',1,1,$earn,'$today')
        ON DUPLICATE KEY UPDATE points=points+1,deliveries_count=deliveries_count+1,earn=earn+$earn");
    header("Location: delivery_tasks.php"); exit();
}

$readyOrders = $conn->query("SELECT * FROM orders WHERE status='جاهز للتوصيل' ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);
$onWayOrders = $conn->query("SELECT * FROM orders WHERE status='في الطريق' AND accepted_by_delivery='$dName'")->fetch_all(MYSQLI_ASSOC);
$todayRow    = $conn->query("SELECT * FROM delivery_points WHERE employee_name='$dName' AND record_date='$today'")->fetch_assoc();
$todayCount  = $todayRow['deliveries_count'] ?? 0;
$todayEarn   = $todayRow['earn'] ?? 0;
$totalAll    = $conn->query("SELECT COUNT(*) as c FROM orders WHERE accepted_by_delivery='$dName' AND status='تم التوصيل'")->fetch_assoc()['c'];
$avgRes      = $conn->query("SELECT AVG(TIMESTAMPDIFF(MINUTE,order_time,delivered_at)) as avg FROM orders WHERE accepted_by_delivery='$dName' AND delivered_at IS NOT NULL")->fetch_assoc();
$avgTime     = round($avgRes['avg'] ?? 0);
$conn->close();

$target = 10;
$pct    = min(100, $target>0 ? round(($todayCount/$target)*100) : 0);
if($todayCount < 3)      $lvl = ['bronze','مبتدئ 🥉'];
elseif($todayCount < 7)  $lvl = ['silver','محترف 🥈'];
else                     $lvl = ['gold','نجم 🥇'];
?>
<!DOCTYPE html>
<html lang="ar">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>مهام التوصيل — Foodies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>
:root {
    --gold: #c9a84c;
    --dark: #0a0a0a;
    --dark2: #111111;
    --dark3: #1a1a1a;
    --white: #f5f0e8;
    --gray: #888;
}
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: 'Tajawal', sans-serif; background: var(--dark); color: var(--white); min-height: 100vh; }

/* Navbar */
.navbar {
    position: sticky; top:0; width:100%;
    background: rgba(10,10,10,0.95);
    backdrop-filter: blur(20px);
    padding: 16px 50px;
    display: flex; justify-content: space-between; align-items: center;
    z-index: 1000;
    border-bottom: 1px solid rgba(201,168,76,0.15);
}
.logo { font-family: 'Playfair Display', serif; font-size: 20px; color: var(--gold); letter-spacing: 2px; }
.logo span { font-style: italic; }
.nav-title { font-size: 14px; color: rgba(245,240,232,0.5); letter-spacing: 1px; }
.nav-title b { color: var(--gold); }
.nav-actions { display: flex; gap: 10px; }
.nav-btn {
    padding: 8px 18px;
    border: 1px solid rgba(201,168,76,0.3);
    background: transparent;
    color: rgba(245,240,232,0.6);
    font-family: 'Tajawal', sans-serif;
    font-size: 12px; letter-spacing: 1px; text-transform: uppercase;
    cursor: pointer; transition: 0.3s;
    position: relative; overflow: hidden;
}
.nav-btn::before {
    content: ''; position: absolute; inset: 0;
    background: rgba(201,168,76,0.08);
    transform: translateX(-100%); transition: 0.3s; z-index: 0;
}
.nav-btn:hover::before { transform: translateX(0); }
.nav-btn:hover { color: var(--gold); border-color: var(--gold); }
.nav-btn span { position: relative; z-index: 1; }
.nav-btn.logout { border-color: rgba(239,68,68,0.3); color: rgba(239,68,68,0.6); }
.nav-btn.logout::before { background: rgba(239,68,68,0.08); }
.nav-btn.logout:hover { color: #ef4444; border-color: #ef4444; }

/* Stats */
.stats-section {
    display: grid; grid-template-columns: repeat(6,1fr);
    gap: 1px; background: rgba(201,168,76,0.08);
    padding: 30px 50px 0; max-width: 1400px; margin: 0 auto;
}
.stat-card {
    background: var(--dark2); padding: 20px;
    text-align: center; transition: 0.3s;
    position: relative; overflow: hidden;
}
.stat-card::before {
    content: ''; position: absolute; top:0; left:0; right:0; height: 2px;
    background: linear-gradient(90deg, transparent, var(--gold), transparent);
    transform: scaleX(0); transition: 0.4s;
}
.stat-card:hover::before { transform: scaleX(1); }
.stat-card:hover { background: var(--dark3); }
.stat-num { font-family: 'Playfair Display', serif; font-size: 32px; font-weight: 700; color: var(--gold); margin-bottom: 4px; }
.stat-lbl { font-size: 10px; letter-spacing: 2px; text-transform: uppercase; color: rgba(245,240,232,0.3); }

/* شريط التقدم */
.prog-section { padding: 20px 50px 0; max-width: 1400px; margin: 0 auto; }
.prog-label { display: flex; justify-content: space-between; font-size: 12px; color: rgba(245,240,232,0.4); margin-bottom: 8px; }
.prog-bar { height: 4px; background: rgba(201,168,76,0.1); overflow: hidden; }
.prog-fill { height: 100%; background: linear-gradient(90deg, var(--gold), var(--gold-light, #e8c97a)); transition: width 1s; }
.lv {
    display: inline-block; padding: 3px 12px;
    font-size: 11px; font-weight: 600; letter-spacing: 1px;
}
.lv-bronze { background: rgba(217,119,6,0.1); color: #d97706; border: 1px solid rgba(217,119,6,0.3); }
.lv-silver { background: rgba(148,163,184,0.1); color: #94a3b8; border: 1px solid rgba(148,163,184,0.3); }
.lv-gold   { background: rgba(201,168,76,0.1); color: var(--gold); border: 1px solid rgba(201,168,76,0.3); }

.refresh-info { text-align: center; font-size: 11px; color: rgba(201,168,76,0.25); padding: 10px; letter-spacing: 1px; }

/* Divider */
.divider {
    display: flex; align-items: center; gap: 20px;
    padding: 10px 50px; max-width: 1400px; margin: 0 auto; opacity: 0.2;
}
.div-line { flex:1; height:1px; background: var(--gold); }
.div-icon { color: var(--gold); font-size: 14px; }

/* Sections */
.section { padding: 0 50px 20px; max-width: 1400px; margin: 0 auto; }
.sec-title {
    font-family: 'Playfair Display', serif;
    font-size: 18px; color: var(--white);
    margin-bottom: 16px; padding-bottom: 10px;
    border-bottom: 1px solid rgba(201,168,76,0.1);
    display: flex; justify-content: space-between; align-items: center;
}
.sec-title em { color: var(--gold); font-style: italic; }
.sec-count {
    font-family: 'Tajawal', sans-serif;
    font-size: 12px; letter-spacing: 2px;
    color: var(--gold); opacity: 0.6;
    background: rgba(201,168,76,0.08);
    border: 1px solid rgba(201,168,76,0.2);
    padding: 2px 10px;
}

/* بطاقة الطلب */
.ocard {
    background: var(--dark2);
    border: 1px solid rgba(201,168,76,0.1);
    padding: 20px; margin-bottom: 12px;
    max-width: 700px; transition: 0.3s;
    position: relative; overflow: hidden;
}
.ocard::before {
    content: ''; position: absolute; top:0; left:0; right:0; height: 2px;
    background: linear-gradient(90deg, transparent, var(--gold), transparent);
    transform: scaleX(0); transition: 0.4s;
}
.ocard:hover::before { transform: scaleX(1); }
.ocard:hover { border-color: rgba(201,168,76,0.3); background: var(--dark3); }
.ocard.onway { border-color: rgba(201,168,76,0.4); }

.otop { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 5px; }
.oid { font-size: 11px; letter-spacing: 2px; color: rgba(245,240,232,0.3); text-transform: uppercase; }
.badge { padding: 3px 12px; font-size: 10px; font-weight: 600; letter-spacing: 1px; }
.b-ready { background: rgba(34,197,94,0.1); color: #22c55e; border: 1px solid rgba(34,197,94,0.2); }
.b-way   { background: rgba(201,168,76,0.1); color: var(--gold); border: 1px solid rgba(201,168,76,0.3); }

.crow { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 7px; }
.cname { font-family: 'Playfair Display', serif; font-size: 18px; color: var(--gold); }

.map-btn {
    padding: 7px 16px;
    border: 1px solid rgba(201,168,76,0.3);
    background: transparent; color: var(--gold);
    font-family: 'Tajawal', sans-serif;
    font-size: 12px; font-weight: 600;
    cursor: pointer; text-decoration: none; display: inline-block;
    transition: 0.3s; position: relative; overflow: hidden;
}
.map-btn::before {
    content: ''; position: absolute; inset: 0;
    background: var(--gold); transform: translateX(-100%); transition: 0.3s; z-index: 0;
}
.map-btn:hover::before { transform: translateX(0); }
.map-btn:hover { color: var(--dark); }
.map-btn span { position: relative; z-index: 1; }

.ibox {
    background: rgba(255,255,255,0.02);
    border: 1px solid rgba(201,168,76,0.08);
    padding: 10px 14px; margin-bottom: 10px;
    font-size: 13px; color: rgba(245,240,232,0.6); line-height: 2;
}

.chips { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; }
.chip {
    background: rgba(255,255,255,0.02);
    border: 1px solid rgba(201,168,76,0.1);
    padding: 5px 12px; font-size: 12px; color: rgba(245,240,232,0.4);
}
.chip span { color: var(--gold); font-weight: 600; }

.timer-box {
    background: rgba(201,168,76,0.05);
    border: 1px solid rgba(201,168,76,0.2);
    padding: 10px; text-align: center; margin-bottom: 12px;
    font-size: 11px; letter-spacing: 2px; color: rgba(245,240,232,0.3);
    text-transform: uppercase;
}
.timer-num { font-family: 'Playfair Display', serif; font-size: 28px; font-weight: 700; color: var(--gold); display: block; margin-top: 4px; }

.brow { display: flex; gap: 10px; }
.btn-start {
    flex: 1; padding: 12px;
    background: transparent;
    border: 1px solid rgba(201,168,76,0.4);
    color: var(--gold);
    font-family: 'Tajawal', sans-serif;
    font-size: 13px; font-weight: 700; letter-spacing: 1px;
    cursor: pointer; transition: 0.4s;
    position: relative; overflow: hidden;
}
.btn-start::before {
    content: ''; position: absolute; inset: 0;
    background: var(--gold); transform: translateX(-100%); transition: 0.4s; z-index: 0;
}
.btn-start:hover::before { transform: translateX(0); }
.btn-start:hover { color: var(--dark); }
.btn-start span { position: relative; z-index: 1; }

.btn-done {
    flex: 1; padding: 12px;
    background: transparent;
    border: 1px solid rgba(34,197,94,0.4);
    color: #22c55e;
    font-family: 'Tajawal', sans-serif;
    font-size: 13px; font-weight: 700; letter-spacing: 1px;
    cursor: pointer; transition: 0.4s;
    position: relative; overflow: hidden;
}
.btn-done::before {
    content: ''; position: absolute; inset: 0;
    background: #22c55e; transform: translateX(-100%); transition: 0.4s; z-index: 0;
}
.btn-done:hover::before { transform: translateX(0); }
.btn-done:hover { color: white; }
.btn-done span { position: relative; z-index: 1; }

.empty { text-align: center; color: rgba(201,168,76,0.2); padding: 50px; font-size: 14px; letter-spacing: 2px; }

/* Footer */
.footer {
    background: var(--dark2);
    border-top: 1px solid rgba(201,168,76,0.1);
    padding: 20px 50px;
    display: flex; justify-content: space-between; align-items: center;
    margin-top: 20px;
}
.footer-logo { font-family: 'Playfair Display', serif; font-size: 16px; color: var(--gold); letter-spacing: 2px; }
.footer-copy { font-size: 11px; color: var(--gray); letter-spacing: 1px; }

@media(max-width:900px){
    .navbar { padding: 14px 20px; }
    .stats-section { grid-template-columns: repeat(3,1fr); padding: 20px 20px 0; }
    .prog-section, .section { padding-right: 20px; padding-left: 20px; }
    .divider { padding: 10px 20px; }
    .footer { padding: 16px 20px; flex-direction: column; gap: 8px; text-align: center; }
}
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="logo">🍽️ <span>Foodies</span></div>
    <div class="nav-title">🚗 مهام التوصيل — <b><?php echo htmlspecialchars($dName); ?></b></div>
    <div class="nav-actions">
        <button class="nav-btn" onclick="location.href='employees.php'"><span>← رجوع</span></button>
        <form method="POST" action="logout.php" style="display:inline;">
            <button type="submit" class="nav-btn logout"><span>خروج</span></button>
        </form>
    </div>
</nav>

<!-- Stats -->
<div class="stats-section">
    <div class="stat-card"><div class="stat-num"><?php echo count($readyOrders);?></div><div class="stat-lbl">جاهزة</div></div>
    <div class="stat-card"><div class="stat-num"><?php echo count($onWayOrders);?></div><div class="stat-lbl">في الطريق</div></div>
    <div class="stat-card"><div class="stat-num"><?php echo $todayCount;?></div><div class="stat-lbl">اليوم</div></div>
    <div class="stat-card"><div class="stat-num"><?php echo number_format($todayEarn);?></div><div class="stat-lbl">DA كسبت</div></div>
    <div class="stat-card"><div class="stat-num"><?php echo $avgTime;?></div><div class="stat-lbl">د متوسط</div></div>
    <div class="stat-card"><div class="stat-num"><?php echo $totalAll;?></div><div class="stat-lbl">الإجمالي</div></div>
</div>

<!-- شريط التقدم -->
<div class="prog-section">
    <div class="prog-label">
        <span>
            <span class="lv lv-<?php echo $lvl[0];?>"><?php echo $lvl[1];?></span>
            &nbsp; <?php echo $todayCount;?> / <?php echo $target;?> توصيلة
        </span>
        <span style="color:var(--gold);opacity:0.6;"><?php echo $pct;?>%</span>
    </div>
    <div class="prog-bar"><div class="prog-fill" style="width:<?php echo $pct;?>%"></div></div>
</div>
<div class="refresh-info">تحديث تلقائي كل <span id="cd">15</span> ثانية</div>

<div class="divider"><div class="div-line"></div><div class="div-icon">✦</div><div class="div-line"></div></div>

<!-- في الطريق -->
<?php if($onWayOrders): ?>
<div class="section">
    <div class="sec-title">
        في <em>الطريق</em>
        <span class="sec-count"><?php echo count($onWayOrders);?></span>
    </div>
    <?php foreach($onWayOrders as $o):
        $items=json_decode($o['items'],true)?:[];
        $startTs=strtotime($o['order_date'].' '.($o['delivery_started_at']??'00:00:00'));
        $elMin=max(0,round((time()-$startTs)/60));
    ?>
    <div class="ocard onway">
        <div class="otop">
            <span class="oid">طلب #<?php echo $o['id'];?></span>
            <span class="badge b-way">🚗 في الطريق</span>
        </div>
        <div class="crow">
            <div class="cname"><?php echo htmlspecialchars($o['client_name']);?></div>
            <a class="map-btn" href="https://maps.google.com?q=<?php echo urlencode($o['client_name'].' الجزائر');?>" target="_blank">
                <span>🗺️ خريطة</span>
            </a>
        </div>
        <div class="timer-box">
            وقت التوصيل
            <span class="timer-num" id="tmr-<?php echo $o['id'];?>" data-min="<?php echo $elMin;?>">
                <?php echo str_pad($elMin,2,'0',STR_PAD_LEFT);?>:00
            </span>
        </div>
        <div class="ibox"><?php foreach($items as $it) echo htmlspecialchars($it['name']).' x'.$it['quantity'].'<br>';?></div>
        <div class="chips">
            <div class="chip">الإجمالي: <span><?php echo $o['price'];?> DA</span></div>
            <div class="chip">بدأ: <span><?php echo $o['delivery_started_at'];?></span></div>
        </div>
        <form method="POST">
            <input type="hidden" name="order_id" value="<?php echo $o['id'];?>">
            <div class="brow">
                <button type="submit" name="confirm_delivery" class="btn-done"><span>✅ تم التسليم</span></button>
            </div>
        </form>
    </div>
    <?php endforeach;?>
</div>
<div class="divider"><div class="div-line"></div><div class="div-icon">✦</div><div class="div-line"></div></div>
<?php endif;?>

<!-- جاهزة -->
<div class="section">
    <div class="sec-title">
        جاهزة <em>للتوصيل</em>
        <span class="sec-count"><?php echo count($readyOrders);?></span>
    </div>
    <?php if(!$readyOrders): ?>
    <div class="empty">✦ لا توجد طلبات جاهزة حالياً ✦</div>
    <?php else: foreach($readyOrders as $o):
        $items=json_decode($o['items'],true)?:[];
        $elapsed=max(0,round((time()-strtotime($o['order_date'].' '.$o['order_time']))/60));
    ?>
    <div class="ocard">
        <div class="otop">
            <span class="oid">طلب #<?php echo $o['id'];?> — منذ <?php echo $elapsed;?> دقيقة</span>
            <span class="badge b-ready">✔ جاهز</span>
        </div>
        <div class="crow">
            <div class="cname"><?php echo htmlspecialchars($o['client_name']);?></div>
            <a class="map-btn" href="https://maps.google.com?q=<?php echo urlencode($o['client_name'].' الجزائر');?>" target="_blank">
                <span>🗺️ خريطة</span>
            </a>
        </div>
        <div class="ibox"><?php foreach($items as $it) echo htmlspecialchars($it['name']).' x'.$it['quantity'].'<br>';?></div>
        <div class="chips">
            <div class="chip">الإجمالي: <span><?php echo $o['price'];?> DA</span></div>
            <div class="chip">أجرة التوصيل: <span>50 DA</span></div>
            <?php if($o['accepted_by_chef']): ?>
            <div class="chip">الشيف: <span><?php echo htmlspecialchars($o['accepted_by_chef']);?></span></div>
            <?php endif;?>
        </div>
        <form method="POST">
            <input type="hidden" name="order_id" value="<?php echo $o['id'];?>">
            <div class="brow">
                <button type="submit" name="start_delivery" class="btn-start"><span>🚗 ابدأ التوصيل</span></button>
            </div>
        </form>
    </div>
    <?php endforeach; endif;?>
</div>

<!-- Footer -->
<footer class="footer">
    <div class="footer-logo">🍽️ Foodies</div>
    <div class="footer-copy">© 2025 Foodies Restaurant — قالمة، الجزائر</div>
</footer>

<script>
let c=15; const cd=document.getElementById('cd');
setInterval(()=>{ c--; if(cd)cd.innerText=c; if(c<=0)location.reload(); },1000);
document.querySelectorAll('[id^="tmr-"]').forEach(el=>{
    let m=parseInt(el.dataset.min)||0, s=0;
    setInterval(()=>{
        s++; if(s>=60){s=0;m++;}
        el.innerText=String(m).padStart(2,'0')+':'+String(s).padStart(2,'0');
        el.style.color=m>=20?'#ef4444':'var(--gold)';
    },1000);
});
</script>
</body>
</html>