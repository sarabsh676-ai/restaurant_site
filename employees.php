<?php
session_start();
if(!isset($_SESSION['employee_logged'])){
    header("Location: employee_login.php");
    exit();
}

$conn = new mysqli("localhost","root","","restaurant_db");

$employees   = $conn->query("SELECT * FROM employees ORDER BY id")->fetch_all(MYSQLI_ASSOC);
$totalOrders = $conn->query("SELECT COUNT(*) as c FROM orders")->fetch_assoc()['c'];
$pending     = $conn->query("SELECT COUNT(*) as c FROM orders WHERE status='قيد التحضير'")->fetch_assoc()['c'];
$onWay       = $conn->query("SELECT COUNT(*) as c FROM orders WHERE status='في الطريق'")->fetch_assoc()['c'];
$done        = $conn->query("SELECT COUNT(*) as c FROM orders WHERE status='تم التوصيل'")->fetch_assoc()['c'];
$conn->close();

$roleLabel = ['chef'=>'👨‍🍳 شيف','delivery'=>'🚗 توصيل','manager'=>'👔 محاسبة'];
$roleColor = ['chef'=>'#c9a84c','delivery'=>'#c9a84c','manager'=>'#c9a84c'];
$rolePage  = ['chef'=>'chef_tasks.php','delivery'=>'delivery_tasks.php','manager'=>'sara_tasks.php'];
$roleEmoji = ['chef'=>'👨‍🍳','delivery'=>'🚗','manager'=>'👔'];
?>
<!DOCTYPE html>
<html lang="ar">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>الموظفين — Foodies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>
:root {
    --gold: #c9a84c;
    --gold-light: #e8c97a;
    --dark: #0a0a0a;
    --dark2: #111111;
    --dark3: #1a1a1a;
    --white: #f5f0e8;
    --gray: #888;
}
* { margin:0; padding:0; box-sizing:border-box; }
body {
    background: var(--dark);
    color: var(--white);
    font-family: 'Tajawal', sans-serif;
    min-height: 100vh;
}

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
.logo {
    font-family: 'Playfair Display', serif;
    font-size: 22px; color: var(--gold);
    letter-spacing: 2px; text-decoration: none;
}
.logo span { font-style: italic; }
.nav-user {
    font-size: 13px;
    color: rgba(245,240,232,0.5);
    letter-spacing: 1px;
}
.nav-user b { color: var(--gold); font-weight: 600; }
.nav-actions { display: flex; gap: 10px; }
.nav-btn {
    padding: 8px 18px;
    border: 1px solid rgba(201,168,76,0.3);
    background: transparent;
    color: rgba(245,240,232,0.6);
    font-family: 'Tajawal', sans-serif;
    font-size: 12px; letter-spacing: 1px;
    cursor: pointer; transition: 0.3s;
    text-transform: uppercase;
    position: relative; overflow: hidden;
}
.nav-btn::before {
    content: '';
    position: absolute; inset: 0;
    background: rgba(201,168,76,0.08);
    transform: translateX(-100%);
    transition: 0.3s; z-index: 0;
}
.nav-btn:hover::before { transform: translateX(0); }
.nav-btn:hover { color: var(--gold); border-color: var(--gold); }
.nav-btn span { position: relative; z-index: 1; }
.nav-btn.logout { border-color: rgba(239,68,68,0.3); color: rgba(239,68,68,0.6); }
.nav-btn.logout::before { background: rgba(239,68,68,0.08); }
.nav-btn.logout:hover { color: #ef4444; border-color: #ef4444; }

/* Stats */
.stats-section {
    padding: 40px 50px 20px;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1px;
    background: rgba(201,168,76,0.08);
    max-width: 1400px; margin: 0 auto;
}
.stat-card {
    background: var(--dark2);
    padding: 30px 24px;
    text-align: center;
    transition: 0.3s;
    position: relative; overflow: hidden;
}
.stat-card::before {
    content: '';
    position: absolute; top:0; left:0; right:0;
    height: 2px;
    background: linear-gradient(90deg, transparent, var(--gold), transparent);
    transform: scaleX(0); transition: 0.4s;
}
.stat-card:hover::before { transform: scaleX(1); }
.stat-card:hover { background: var(--dark3); }
.stat-num {
    font-family: 'Playfair Display', serif;
    font-size: 42px; font-weight: 700;
    color: var(--gold); margin-bottom: 6px;
}
.stat-lbl {
    font-size: 11px; letter-spacing: 3px;
    text-transform: uppercase;
    color: rgba(245,240,232,0.3);
}

/* Divider */
.divider {
    display: flex; align-items: center; gap: 20px;
    padding: 30px 50px 10px;
    max-width: 1400px; margin: 0 auto;
    opacity: 0.25;
}
.div-line { flex:1; height:1px; background: var(--gold); }
.div-icon { color: var(--gold); font-size: 14px; }

/* Filter */
.filter-section {
    padding: 10px 50px 20px;
    max-width: 1400px; margin: 0 auto;
    display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
}
.section-title {
    font-family: 'Playfair Display', serif;
    font-size: 20px; color: var(--white);
    margin-left: 10px;
}
.section-title em { color: var(--gold); font-style: italic; }
.f-btn {
    padding: 7px 20px;
    border: 1px solid rgba(201,168,76,0.2);
    background: transparent;
    color: rgba(245,240,232,0.4);
    font-family: 'Tajawal', sans-serif;
    font-size: 12px; letter-spacing: 2px;
    text-transform: uppercase;
    cursor: pointer; transition: 0.3s;
    position: relative; overflow: hidden;
}
.f-btn::before {
    content: '';
    position: absolute; inset: 0;
    background: var(--gold);
    transform: translateX(-100%);
    transition: 0.3s; z-index: 0;
}
.f-btn:hover::before, .f-btn.active::before { transform: translateX(0); }
.f-btn:hover, .f-btn.active { color: var(--dark); border-color: var(--gold); }
.f-btn span { position: relative; z-index: 1; }

/* Grid */
.cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1px;
    background: rgba(201,168,76,0.06);
    padding: 0 50px 60px;
    max-width: 1400px; margin: 0 auto;
}

/* البطاقة */
.emp-card {
    background: var(--dark2);
    transition: 0.4s;
    position: relative;
    overflow: hidden;
}
.emp-card:hover { background: var(--dark3); }
.emp-card::after {
    content: '';
    position: absolute; top:0; left:0; right:0;
    height: 2px;
    background: linear-gradient(90deg, transparent, var(--gold), transparent);
    transform: scaleX(0); transition: 0.4s;
}
.emp-card:hover::after { transform: scaleX(1); }

/* رأس البطاقة */
.card-head {
    padding: 28px 24px 20px;
    display: flex; gap: 16px; align-items: center;
    border-bottom: 1px solid rgba(201,168,76,0.06);
}
.avatar {
    width: 64px; height: 64px;
    border-radius: 50%;
    background: rgba(201,168,76,0.08);
    border: 1px solid rgba(201,168,76,0.3);
    display: flex; justify-content: center; align-items: center;
    font-size: 28px; flex-shrink: 0;
}
.emp-name {
    font-family: 'Playfair Display', serif;
    font-size: 20px; color: var(--white);
    margin-bottom: 6px;
}
.role-badge {
    display: inline-block;
    padding: 3px 12px;
    background: rgba(201,168,76,0.1);
    border: 1px solid rgba(201,168,76,0.3);
    font-size: 11px; letter-spacing: 2px;
    color: var(--gold); text-transform: uppercase;
}

/* badge طلبات */
.notif-badge {
    position: absolute; top: 16px; left: 16px;
    background: #ef4444;
    color: white; font-size: 11px; font-weight: bold;
    padding: 3px 10px;
    animation: blink 1.5s infinite;
}
@keyframes blink { 0%,100%{opacity:1;} 50%{opacity:0.5;} }

/* معلومات */
.card-info {
    display: grid; grid-template-columns: 1fr 1fr;
    gap: 1px; background: rgba(201,168,76,0.05);
    margin: 0;
}
.info-box {
    background: var(--dark2);
    padding: 14px 18px;
}
.emp-card:hover .info-box { background: var(--dark3); }
.info-box .k {
    font-size: 9px; letter-spacing: 2px;
    text-transform: uppercase; color: var(--gold);
    opacity: 0.5; margin-bottom: 4px;
}
.info-box .v {
    font-size: 14px; font-weight: 500;
    color: rgba(245,240,232,0.8);
}

/* حالة */
.status-row {
    padding: 14px 24px;
    display: flex; justify-content: space-between; align-items: center;
    border-top: 1px solid rgba(201,168,76,0.06);
}
.status-txt { font-size: 12px; color: rgba(245,240,232,0.3); letter-spacing: 1px; }
.online-dot {
    width: 7px; height: 7px; border-radius: 50%;
    display: inline-block; margin-left: 6px;
}
.dot-on  { background: #22c55e; box-shadow: 0 0 6px #22c55e; }
.dot-off { background: #475569; }
.notif-txt { font-size: 11px; color: #ef4444; font-weight: bold; }

/* زر الدخول */
.card-foot { padding: 0 24px 24px; }
.btn-enter {
    width: 100%; padding: 13px;
    background: transparent;
    border: 1px solid rgba(201,168,76,0.4);
    color: var(--gold);
    font-family: 'Tajawal', sans-serif;
    font-size: 14px; font-weight: 700;
    letter-spacing: 1px;
    cursor: pointer; transition: 0.4s;
    position: relative; overflow: hidden;
}
.btn-enter::before {
    content: '';
    position: absolute; inset: 0;
    background: var(--gold);
    transform: translateX(-100%);
    transition: 0.4s; z-index: 0;
}
.btn-enter:hover::before { transform: translateX(0); }
.btn-enter:hover { color: var(--dark); }
.btn-enter span { position: relative; z-index: 1; }

/* Footer */
.footer {
    background: var(--dark2);
    border-top: 1px solid rgba(201,168,76,0.1);
    padding: 25px 50px;
    display: flex; justify-content: space-between; align-items: center;
}
.footer-logo {
    font-family: 'Playfair Display', serif;
    font-size: 18px; color: var(--gold); letter-spacing: 2px;
}
.footer-copy { font-size: 11px; color: var(--gray); letter-spacing: 1px; }

@media(max-width:900px){
    .navbar { padding: 14px 20px; }
    .stats-section { grid-template-columns: 1fr 1fr; padding: 20px; }
    .cards-grid { padding: 0 20px 40px; }
    .filter-section { padding: 10px 20px 16px; }
    .divider { padding: 20px 20px 10px; }
    .footer { padding: 20px; flex-direction: column; gap: 10px; text-align: center; }
}
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <a href="index.html" class="logo">🍽️ <span>Foodies</span></a>
    <div class="nav-user">
        مرحباً — <b><?php echo htmlspecialchars($_SESSION['emp_name']); ?></b>
        &nbsp;·&nbsp; <?php echo $roleLabel[$_SESSION['emp_role']] ?? ''; ?>
    </div>
    <div class="nav-actions">
        <button class="nav-btn" onclick="location.href='index.html'">
            <span>🏠 الرئيسية</span>
        </button>
        <form method="POST" action="logout.php" style="display:inline;">
            <button type="submit" class="nav-btn logout">
                <span>خروج ←</span>
            </button>
        </form>
    </div>
</nav>

<!-- Stats -->
<div class="stats-section">
    <div class="stat-card">
        <div class="stat-num"><?php echo $totalOrders; ?></div>
        <div class="stat-lbl">إجمالي الطلبات</div>
    </div>
    <div class="stat-card">
        <div class="stat-num"><?php echo $pending; ?></div>
        <div class="stat-lbl">قيد التحضير</div>
    </div>
    <div class="stat-card">
        <div class="stat-num"><?php echo $onWay; ?></div>
        <div class="stat-lbl">في الطريق</div>
    </div>
    <div class="stat-card">
        <div class="stat-num"><?php echo $done; ?></div>
        <div class="stat-lbl">تم التوصيل</div>
    </div>
</div>

<!-- Divider -->
<div class="divider">
    <div class="div-line"></div>
    <div class="div-icon">✦</div>
    <div class="div-line"></div>
</div>

<!-- Filter -->
<div class="filter-section">
    <div class="section-title">فريق <em>Foodies</em></div>
    <button class="f-btn active" onclick="filter('all',this)">
        <span>الكل (<?php echo count($employees); ?>)</span>
    </button>
    <button class="f-btn" onclick="filter('chef',this)">
        <span>👨‍🍳 الشيف</span>
    </button>
    <button class="f-btn" onclick="filter('delivery',this)">
        <span>🚗 التوصيل</span>
    </button>
    <button class="f-btn" onclick="filter('manager',this)">
        <span>👔 المحاسب</span>
    </button>
</div>

<!-- Cards -->
<div class="cards-grid" id="cards">
<?php foreach($employees as $e):
    $role  = $e['role'];
    $page  = $rolePage[$role]  ?? '#';
    $emoji = $roleEmoji[$role] ?? '👤';
    $label = $roleLabel[$role] ?? $role;

    $conn2 = new mysqli("localhost","root","","restaurant_db");
    $notifCount = 0;
    if($role=='chef')     $notifCount = $conn2->query("SELECT COUNT(*) as c FROM orders WHERE status='قيد التحضير'")->fetch_assoc()['c'];
    if($role=='delivery') $notifCount = $conn2->query("SELECT COUNT(*) as c FROM orders WHERE status='جاهز للتوصيل' OR status='في الطريق'")->fetch_assoc()['c'];
    $conn2->close();
?>
<div class="emp-card" data-role="<?php echo $role; ?>">

    <?php if($notifCount > 0): ?>
    <div class="notif-badge"><?php echo $notifCount; ?> 🔔</div>
    <?php endif; ?>

    <div class="card-head">
        <div class="avatar"><?php echo $emoji; ?></div>
        <div>
            <div class="emp-name"><?php echo htmlspecialchars($e['name']); ?></div>
            <span class="role-badge"><?php echo $label; ?></span>
        </div>
    </div>

    <div class="card-info">
        <div class="info-box">
            <div class="k">العمر</div>
            <div class="v"><?php echo $e['age']??'-'; ?> سنة</div>
        </div>
        <div class="info-box">
            <div class="k">سنوات الخدمة</div>
            <div class="v"><?php echo $e['years_exp']??'0'; ?> سنوات</div>
        </div>
        <div class="info-box">
            <div class="k">الهاتف</div>
            <div class="v"><?php echo $e['phone']??'-'; ?></div>
        </div>
        <div class="info-box">
            <div class="k">الراتب</div>
            <div class="v"><?php echo number_format($e['salary']??0); ?> DA</div>
        </div>
    </div>

    <div class="status-row">
        <span class="status-txt">
            <span class="online-dot <?php echo $e['status']=='active'?'dot-on':'dot-off'; ?>"></span>
            <?php echo $e['status']=='active'?'نشط الآن':'غير نشط'; ?>
        </span>
        <?php if($notifCount > 0): ?>
        <span class="notif-txt">⚠️ <?php echo $notifCount; ?> طلب ينتظر</span>
        <?php endif; ?>
    </div>

    <div class="card-foot">
        <button class="btn-enter" onclick="location.href='<?php echo $page; ?>'">
            <span>دخول — <?php echo $label; ?> ←</span>
        </button>
    </div>
</div>
<?php endforeach; ?>
</div>

<!-- Footer -->
<footer class="footer">
    <div class="footer-logo">🍽️ Foodies</div>
    <div class="footer-copy">© 2025 Foodies Restaurant — قالمة، الجزائر</div>
</footer>

<script>
function filter(role, btn){
    document.querySelectorAll('.f-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.emp-card').forEach(c => {
        c.style.display = (role==='all' || c.dataset.role===role) ? 'block' : 'none';
    });
}
setTimeout(() => location.reload(), 30000);
</script>
<?php
/*
 ╔══════════════════════════════════════════════════════════════╗
 ║  ADDON — بطاقات العطلة والراتب في employees.php             ║
 ║  أضف سطراً واحداً قبل </body> في employees.php :            ║
 ║                                                              ║
 ║      <?php include 'vacation_cards_addon.php'; ?>            ║
 ║                                                              ║
 ║  لا تغيّر أي شيء في employees.php                          ║
 ║  البيانات تُقرأ من جداول: vacations + employees              ║
 ║  التي أنشأها admin_dashboard.php                            ║
 ╚══════════════════════════════════════════════════════════════╝
*/

// ── جلب آخر عطلة + راتب لكل موظف ──────────────────────────
$conn_addon = new mysqli("localhost","root","","restaurant_db");

// آخر عطلة مقبولة لكل موظف
$vac_res = $conn_addon->query("
    SELECT v.employee_id, v.start_date, v.end_date, v.reason,
           e.salary, e.name
    FROM vacations v
    JOIN employees e ON v.employee_id = e.id
    WHERE v.status = 'approved'
    ORDER BY v.created_at DESC
");

$vacMap = []; // emp_id => row
while($row = $vac_res->fetch_assoc()){
    if(!isset($vacMap[$row['employee_id']])) // فقط الأحدث
        $vacMap[$row['employee_id']] = $row;
}
$conn_addon->close();
?>

<style>
/* ══════ Vacation mini-card ══════════════════════════════════ */
.vac-mini {
    margin: 0 0 0 0;
    border-top: 1px solid rgba(201,168,76,0.08);
    overflow: hidden;
    position: relative;
}

/* شريط جانبي ذهبي */
.vac-mini::before {
    content: '';
    position: absolute;
    left: 0; top: 0; bottom: 0;
    width: 2px;
    background: linear-gradient(180deg,
        rgba(201,168,76,0.8) 0%,
        rgba(201,168,76,0.2) 100%);
}

/* رأس البطاقة الصغيرة */
.vac-mini-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 18px 9px 18px;
    background: rgba(201,168,76,0.03);
    border-bottom: 1px solid rgba(201,168,76,0.06);
}
.vac-mini-label {
    font-size: 8.5px;
    letter-spacing: 2.5px;
    text-transform: uppercase;
    color: var(--gold);
    opacity: 0.55;
    font-weight: 600;
}
/* شارة الحالة */
.vac-badge {
    font-size: 9px;
    padding: 2px 9px;
    letter-spacing: 1px;
    border: 1px solid;
    font-weight: 600;
}
.vac-badge.on   { color:#f87171; border-color:rgba(248,113,113,0.3); background:rgba(239,68,68,0.08); }
.vac-badge.soon { color:var(--gold); border-color:rgba(201,168,76,0.3); background:rgba(201,168,76,0.07); }
.vac-badge.done { color:#86efac; border-color:rgba(134,239,172,0.2); background:rgba(34,197,94,0.06); }

/* شبكة البيانات */
.vac-mini-grid {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 1px;
    background: rgba(201,168,76,0.04);
}
.vac-mini-cell {
    background: var(--dark2);
    padding: 11px 14px;
    transition: background 0.3s;
}
.emp-card:hover .vac-mini-cell { background: var(--dark3); }
.vac-mini-cell .mk {
    font-size: 8px;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: var(--gold);
    opacity: 0.4;
    margin-bottom: 5px;
}
.vac-mini-cell .mv {
    font-size: 13px;
    font-weight: 500;
    color: rgba(245,240,232,0.72);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.mv.gold {
    color: var(--gold);
    font-family: 'Playfair Display', serif;
    font-size: 14px;
}

/* صف الملاحظة */
.vac-mini-note {
    padding: 7px 18px 9px;
    font-size: 10.5px;
    color: rgba(245,240,232,0.22);
    font-style: italic;
    letter-spacing: 0.3px;
    border-top: 1px solid rgba(201,168,76,0.04);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* حالة — لا عطلة */
.vac-empty {
    padding: 12px 18px;
    font-size: 9px;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: rgba(245,240,232,0.12);
    text-align: center;
    border-top: 1px solid rgba(201,168,76,0.06);
}
</style>

<script>
(function(){
    /* بيانات العطلات من PHP */
    const VAC = <?php echo json_encode($vacMap, JSON_UNESCAPED_UNICODE); ?>;

    /* مساعد: تنسيق التاريخ */
    function fmt(d){
        const dt = new Date(d);
        return dt.toLocaleDateString('fr-DZ',{day:'2-digit',month:'2-digit',year:'numeric'});
    }

    /* مساعد: عدد الأيام */
    function days(a,b){
        return Math.round((new Date(b)-new Date(a))/86400000)+1;
    }

    /* مساعد: حالة العطلة */
    function vacStatus(from,to){
        const t = new Date(); t.setHours(0,0,0,0);
        const f = new Date(from), e = new Date(to);
        if(t>=f && t<=e) return {cls:'on',  lbl:'في عطلة الآن'};
        if(t<f)          return {cls:'soon', lbl:'مجدولة'};
        return              {cls:'done', lbl:'انتهت'};
    }

    /* مساعد: تنسيق الأرقام */
    function num(n){
        return parseInt(n).toLocaleString('fr-DZ');
    }

    document.addEventListener('DOMContentLoaded', function(){
        document.querySelectorAll('.emp-card').forEach(function(card){
            /* نحدد الموظف من الاسم */
            const nameEl  = card.querySelector('.emp-name');
            const footEl  = card.querySelector('.card-foot');
            if(!nameEl || !footEl) return;

            const empName = nameEl.innerText.trim();

            /* نبحث عن بياناته في الـ map */
            let vacRow = null;
            for(const id in VAC){
                if(VAC[id].name && VAC[id].name.trim() === empName){
                    vacRow = VAC[id]; break;
                }
            }

            const mini = document.createElement('div');
            mini.className = 'vac-mini';

            if(vacRow){
                const st   = vacStatus(vacRow.start_date, vacRow.end_date);
                const d    = days(vacRow.start_date, vacRow.end_date);
                const sal  = parseInt(vacRow.salary||0);
                const grant= Math.round(sal * d / 30);
                const note = vacRow.reason ? vacRow.reason : '';

                mini.innerHTML =
                    '<div class="vac-mini-head">'
                  +   '<span class="vac-mini-label">العطلة السنوية</span>'
                  +   '<span class="vac-badge '+st.cls+'">'+st.lbl+'</span>'
                  + '</div>'
                  + '<div class="vac-mini-grid">'
                  +   '<div class="vac-mini-cell"><div class="mk">من</div><div class="mv">'+fmt(vacRow.start_date)+'</div></div>'
                  +   '<div class="vac-mini-cell"><div class="mk">إلى</div><div class="mv">'+fmt(vacRow.end_date)+'</div></div>'
                  +   '<div class="vac-mini-cell"><div class="mk">المدة</div><div class="mv">'+d+' يوم</div></div>'
                  +   '<div class="vac-mini-cell"><div class="mk">الراتب</div><div class="mv gold">'+num(sal)+' DA</div></div>'
                  +   '<div class="vac-mini-cell" style="grid-column:span 2"><div class="mk">منحة العطلة</div><div class="mv gold">'+num(grant)+' DA</div></div>'
                  + '</div>'
                  + (note ? '<div class="vac-mini-note">📝 '+note+'</div>' : '');
            } else {
                mini.innerHTML = '<div class="vac-empty">✦ لا توجد عطلة مسجّلة</div>';
            }

            /* نضيف البطاقة مباشرة فوق زر الدخول */
            footEl.before(mini);
        });
    });
})();
</script>
</body>
</html>