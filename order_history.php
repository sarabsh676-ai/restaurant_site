<?php
session_start();

$clientName = $_SESSION['client_name'] ?? null;
if (!$clientName) {
    die("<p style='text-align:center;color:red;'>يجب تسجيل الدخول أولاً</p>");
}

$conn = new mysqli("localhost", "root", "", "restaurant_db");
$stmt = $conn->prepare("SELECT * FROM orders WHERE client_name=? ORDER BY id DESC");
$stmt->bind_param("s", $clientName);
$stmt->execute();
$result = $stmt->get_result();
$orders = $result->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>سجل طلباتي — Foodies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
<style>
:root{
    --gold:#c9a84c;--gold-lt:#e8c97a;
    --black:#0a0a0a;--dark:#111;--dark2:#1a1a1a;--dark3:#222;
    --white:#f5f0e8;--gray:#888;
    --green:#22c55e;--orange:#f97316;--red:#ef4444;
}
*{margin:0;padding:0;box-sizing:border-box;}
body{
    font-family:'Tajawal',sans-serif;
    background:var(--black);color:var(--white);
    min-height:100vh;direction:rtl;cursor:none;
}
.cr{width:10px;height:10px;background:var(--gold);border-radius:50%;position:fixed;top:0;left:0;pointer-events:none;z-index:9999;transition:transform .15s;mix-blend-mode:difference;}
.cr-ring{width:30px;height:30px;border:1px solid var(--gold);border-radius:50%;position:fixed;top:0;left:0;pointer-events:none;z-index:9998;transition:all .3s;opacity:.6;}

/* navbar */
.navbar{
    position:sticky;top:0;width:100%;
    background:rgba(10,10,10,.97);backdrop-filter:blur(20px);
    padding:14px 50px;
    display:flex;justify-content:space-between;align-items:center;
    z-index:1000;border-bottom:1px solid rgba(201,168,76,.15);
}
.logo{font-family:'Playfair Display',serif;font-size:22px;color:var(--gold);letter-spacing:2px;text-decoration:none;}
.logo span{font-style:italic;}
.nav-links{display:flex;gap:24px;}
.nav-links a{color:rgba(245,240,232,.45);text-decoration:none;font-size:12px;letter-spacing:2px;text-transform:uppercase;transition:.3s;}
.nav-links a:hover{color:var(--gold);}
.nav-action-btn{
    padding:9px 22px;
    border:1px solid rgba(201,168,76,.4);
    background:transparent;color:var(--gold);
    font-family:'Tajawal',sans-serif;font-size:13px;font-weight:700;
    cursor:pointer;transition:.4s;position:relative;overflow:hidden;
    text-decoration:none;display:inline-flex;align-items:center;
}
.nav-action-btn::before{content:'';position:absolute;inset:0;background:var(--gold);transform:translateX(-100%);transition:.4s;z-index:0;}
.nav-action-btn:hover::before{transform:translateX(0);}
.nav-action-btn:hover{color:var(--black);}
.nav-action-btn span{position:relative;z-index:1;}

/* hero */
.page-hero{max-width:1100px;margin:0 auto;padding:50px 50px 0;}
.hero-eyebrow{font-size:10px;letter-spacing:5px;text-transform:uppercase;color:var(--gold);opacity:.6;margin-bottom:12px;}
.hero-title{font-family:'Playfair Display',serif;font-size:clamp(36px,5vw,64px);font-weight:700;line-height:1;margin-bottom:8px;}
.hero-title em{color:var(--gold);font-style:italic;}
.hero-sub{font-size:12px;letter-spacing:3px;text-transform:uppercase;color:rgba(245,240,232,.22);margin-bottom:0;}
.hero-div{height:1px;background:linear-gradient(90deg,var(--gold),rgba(201,168,76,.05));margin-top:28px;}

/* list */
.orders-wrap{max-width:1100px;margin:36px auto 80px;padding:0 50px;}

/* ── card ── */
.order-card{
    background:var(--dark);
    border:1px solid rgba(255,255,255,.05);
    margin-bottom:10px;
    display:grid;
    grid-template-columns:64px 1fr auto;
    transition:.35s;
    position:relative;overflow:hidden;
}
.order-card::before{
    content:'';position:absolute;top:0;right:0;bottom:0;width:2px;
    background:var(--gold);transform:scaleY(0);transition:.4s;transform-origin:bottom;
}
.order-card:hover::before{transform:scaleY(1);}
.order-card:hover{background:var(--dark2);border-color:rgba(201,168,76,.18);}

/* رقم الطلب */
.oc-num{
    background:rgba(255,255,255,.02);
    border-left:1px solid rgba(255,255,255,.04);
    display:flex;flex-direction:column;align-items:center;justify-content:center;
    padding:16px 0;
}
.oc-hash{font-size:9px;color:rgba(245,240,232,.15);letter-spacing:1px;}
.oc-id{font-family:'Playfair Display',serif;font-size:22px;font-weight:700;color:var(--gold);}

/* body */
.oc-body{padding:14px 18px;display:flex;flex-direction:column;gap:8px;}
.oc-top{display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
.oc-status{
    padding:3px 12px;font-size:10px;font-weight:700;letter-spacing:1px;
    border:1px solid;
}
.st-prep    {background:rgba(249,115,22,.1);color:#f97316;border-color:rgba(249,115,22,.3);}
.st-way     {background:rgba(59,130,246,.1);color:#60a5fa;border-color:rgba(59,130,246,.3);}
.st-done    {background:rgba(34,197,94,.1);color:var(--green);border-color:rgba(34,197,94,.3);}
.st-ready   {background:rgba(168,85,247,.1);color:#c084fc;border-color:rgba(168,85,247,.3);}
.oc-date{font-size:11px;color:rgba(245,240,232,.22);letter-spacing:1px;}
.oc-type{
    font-size:9px;padding:2px 8px;letter-spacing:1px;border:1px solid;
}
.oct-del {background:rgba(249,115,22,.07);color:#f97316;border-color:rgba(249,115,22,.2);}
.oct-pick{background:rgba(34,197,94,.07);color:var(--green);border-color:rgba(34,197,94,.2);}

.oc-items{
    font-size:13px;color:rgba(245,240,232,.55);line-height:1.5;
}
.oc-footer{display:flex;align-items:center;gap:12px;flex-wrap:wrap;}
.oc-price{
    font-family:'Playfair Display',serif;font-size:18px;font-weight:700;color:var(--gold);
}
.oc-price small{font-family:'Tajawal',sans-serif;font-size:10px;color:rgba(245,240,232,.25);margin-right:2px;}

/* rating display */
.oc-rating{display:flex;gap:2px;}
.rstar{font-size:12px;}
.rstar.on{color:#facc15;}
.rstar.off{color:rgba(245,240,232,.1);}

/* ── زر إعادة الطلب ── */
.oc-actions{
    display:flex;flex-direction:column;align-items:stretch;
    justify-content:center;
    padding:14px 16px;
    border-left:1px solid rgba(255,255,255,.04);
    gap:8px;
    min-width:140px;
}

.btn-reorder{
    padding:11px 16px;
    background:transparent;
    border:1px solid rgba(201,168,76,.35);
    color:var(--gold);
    font-family:'Tajawal',sans-serif;font-size:13px;font-weight:700;
    letter-spacing:1px;
    cursor:pointer;transition:.4s;
    position:relative;overflow:hidden;
    text-align:center;white-space:nowrap;
    text-decoration:none;display:block;
}
.btn-reorder::before{
    content:'';position:absolute;inset:0;
    background:linear-gradient(135deg,var(--gold),var(--gold-lt));
    transform:translateX(-100%);transition:.4s;z-index:0;
}
.btn-reorder:hover::before{transform:translateX(0);}
.btn-reorder:hover{color:var(--black);}
.btn-reorder span{position:relative;z-index:1;}

/* زر حالة الطلب (للطلبات الجارية) */
.btn-status{
    padding:9px 14px;
    background:transparent;
    border:1px solid rgba(59,130,246,.3);
    color:#60a5fa;
    font-family:'Tajawal',sans-serif;font-size:12px;font-weight:600;
    cursor:pointer;transition:.3s;
    text-align:center;text-decoration:none;display:block;
    position:relative;overflow:hidden;
}
.btn-status::before{content:'';position:absolute;inset:0;background:rgba(59,130,246,.1);transform:translateX(-100%);transition:.3s;z-index:0;}
.btn-status:hover::before{transform:translateX(0);}
.btn-status:hover{color:white;border-color:#60a5fa;}
.btn-status span{position:relative;z-index:1;}

/* empty */
.empty-wrap{
    padding:80px 24px;text-align:center;
    background:var(--dark);border:1px solid rgba(201,168,76,.08);
}
.empty-icon{font-size:52px;margin-bottom:16px;opacity:.2;}
.empty-title{font-family:'Playfair Display',serif;font-size:24px;color:rgba(245,240,232,.25);margin-bottom:8px;}
.btn-go{
    display:inline-block;margin-top:20px;
    padding:12px 28px;border:1px solid rgba(201,168,76,.4);
    background:transparent;color:var(--gold);
    font-family:'Tajawal',sans-serif;font-size:14px;font-weight:700;
    cursor:pointer;text-decoration:none;transition:.4s;
    position:relative;overflow:hidden;
}
.btn-go::before{content:'';position:absolute;inset:0;background:var(--gold);transform:translateX(-100%);transition:.4s;z-index:0;}
.btn-go:hover::before{transform:translateX(0);}
.btn-go:hover{color:var(--black);}
.btn-go span{position:relative;z-index:1;}

/* footer */
.footer{
    background:var(--dark);border-top:1px solid rgba(201,168,76,.1);
    padding:22px 50px;
    display:flex;justify-content:space-between;align-items:center;
}
.footer-logo{font-family:'Playfair Display',serif;font-size:18px;color:var(--gold);letter-spacing:2px;}
.footer-copy{font-size:11px;color:var(--gray);letter-spacing:1px;}

@media(max-width:700px){
    .navbar,.footer{padding:14px 16px;}
    .page-hero,.orders-wrap{padding-right:16px;padding-left:16px;}
    .order-card{grid-template-columns:50px 1fr;}
    .oc-actions{display:none;}
    .order-card{grid-template-columns:50px 1fr auto;}
    .oc-actions{min-width:110px;padding:10px;}
    .footer{flex-direction:column;gap:8px;text-align:center;}
}
</style>
</head>
<body>

<div class="cr" id="cr"></div>
<div class="cr-ring" id="crr"></div>

<nav class="navbar">
    <a href="index.html" class="logo">🍽️ <span>Foodies</span></a>
    <div class="nav-links">
        <a href="menu.php">القائمة</a>
        <a href="order_status.php">الجارية</a>
        <a href="reorder.php">إعادة طلب</a>
    </div>
    <a href="menu.php" class="nav-action-btn"><span>🍽️ طلب جديد</span></a>
</nav>

<!-- Hero -->
<div class="page-hero">
    <div class="hero-eyebrow">✦ مرحباً <?php echo htmlspecialchars($clientName);?></div>
    <h1 class="hero-title">سجل <em>طلباتي</em></h1>
    <div class="hero-sub"><?php echo count($orders);?> طلب في السجل</div>
    <div class="hero-div"></div>
</div>

<!-- Orders -->
<div class="orders-wrap">

<?php if(empty($orders)): ?>
<div class="empty-wrap">
    <div class="empty-icon">🛒</div>
    <div class="empty-title">لا توجد طلبات بعد</div>
    <a href="menu.php" class="btn-go"><span>← اطلب الآن</span></a>
</div>

<?php else: foreach($orders as $o):
    $items    = json_decode($o['items'],true) ?: [];
    $names    = implode(' · ', array_map(fn($i)=>$i['name'].'×'.$i['quantity'],$items));
    $status   = $o['status'];
    $otype    = $o['order_type'] ?? 'delivery';
    $isDone   = in_array($status,['تم التوصيل','تم الاستلام','جاهز للاستلام']);
    $isActive = !$isDone;

    /* badge class */
    $stClass = match(true){
        $status==='قيد التحضير'   => 'st-prep',
        $status==='في الطريق'     => 'st-way',
        $status==='جاهز للتوصيل' => 'st-ready',
        $status==='جاهز للاستلام'=> 'st-ready',
        default                   => 'st-done',
    };
?>
<div class="order-card">

    <!-- رقم -->
    <div class="oc-num">
        <span class="oc-hash">#</span>
        <span class="oc-id"><?php echo $o['id'];?></span>
    </div>

    <!-- body -->
    <div class="oc-body">
        <div class="oc-top">
            <span class="oc-status <?php echo $stClass;?>"><?php echo $status;?></span>
            <span class="oc-date"><?php echo $o['order_date'];?> — <?php echo substr($o['order_time'],0,5);?></span>
            <span class="oc-type <?php echo $otype==='pickup'?'oct-pick':'oct-del';?>">
                <?php echo $otype==='pickup'?'🏃 استلام':'🛵 توصيل';?>
            </span>
        </div>
        <div class="oc-items"><?php echo htmlspecialchars($names);?></div>
        <div class="oc-footer">
            <span class="oc-price"><small>DA</small><?php echo number_format($o['price']);?></span>
            <?php if($o['rating']): ?>
            <div class="oc-rating">
                <?php for($s=1;$s<=5;$s++): ?>
                <span class="rstar <?php echo $s<=$o['rating']?'on':'off';?>">★</span>
                <?php endfor;?>
            </div>
            <?php endif;?>
        </div>
    </div>

    <!-- actions -->
    <div class="oc-actions">
        <?php if($isDone): ?>
        <!-- طلب مكتمل — يمكن إعادته -->
        <a href="reorder.php?id=<?php echo $o['id'];?>" class="btn-reorder">
            <span>🔁 إعادة طلب</span>
        </a>
        <?php else: ?>
        <!-- طلب جاري — نوجّهو لصفحة الحالة -->
        <a href="order_status.php" class="btn-status">
            <span>👁 تتبع الطلب</span>
        </a>
        <?php endif;?>
    </div>

</div>
<?php endforeach; endif;?>

</div>

<footer class="footer">
    <div class="footer-logo">🍽️ Foodies</div>
    <div class="footer-copy">© 2025 Foodies Restaurant — قالمة، الجزائر</div>
</footer>

<script>
const cr=document.getElementById('cr'),crr=document.getElementById('crr');
document.addEventListener('mousemove',e=>{
    cr.style.left=e.clientX-5+'px';cr.style.top=e.clientY-5+'px';
    crr.style.left=e.clientX-15+'px';crr.style.top=e.clientY-15+'px';
});
document.querySelectorAll('a,button,.order-card').forEach(el=>{
    el.addEventListener('mouseenter',()=>{cr.style.transform='scale(2)';crr.style.transform='scale(1.5)';});
    el.addEventListener('mouseleave',()=>{cr.style.transform='scale(1)';crr.style.transform='scale(1)';});
});
</script>
</body>
</html>