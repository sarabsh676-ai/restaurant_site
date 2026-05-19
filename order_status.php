
<?php
session_start();

$clientName = $_SESSION['client_name'] ?? null;
if (!$clientName) {
    echo "<p style='text-align:center;color:red;'>يجب تسجيل الدخول أولاً</p>";
    exit();
}

$conn = new mysqli("localhost", "root", "", "restaurant_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

/* ════ معالجة "وصلت للمطعم" ════ */
if(isset($_POST['client_arrived']) && isset($_POST['order_id'])){
    $oid = intval($_POST['order_id']);
    date_default_timezone_set("Africa/Algiers");
    $now = date("H:i:s");
    $upd = $conn->prepare("UPDATE orders SET client_arrived=1, client_arrived_at=? WHERE id=? AND client_name=?");
    $upd->bind_param("sis", $now, $oid, $clientName);
    $upd->execute();
    $upd->close();
    header("Location: order_status.php");
    exit();
}

/*
 ════════════════════════════════════════════════════════
  نجيبو كل الطلبات المعلقة للزبون:
  - طلبات التوصيل اللي ما توصلتش بعد
  - طلبات الاستلام اللي ما تسلمش بعد
  (مهما كان وقتها — قديمة أو جديدة)
 ════════════════════════════════════════════════════════
*/
$stmt = $conn->prepare("
    SELECT * FROM orders
    WHERE client_name = ?
      AND status NOT IN ('تم التوصيل', 'تم الاستلام')
    ORDER BY id ASC
");
$stmt->bind_param("s", $clientName);
$stmt->execute();
$activeOrders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* آخر طلب مكتمل — للتقييم */
$stmt2 = $conn->prepare("
    SELECT * FROM orders
    WHERE client_name = ?
      AND status IN ('تم التوصيل', 'تم الاستلام')
    ORDER BY id DESC LIMIT 1
");
$stmt2->bind_param("s", $clientName);
$stmt2->execute();
$lastDone = $stmt2->get_result()->fetch_assoc();
$stmt2->close();

$conn->close();

/* دالة مساعدة: رقم الخطوة حسب الحالة */
function getStep($status) {
    if($status == 'قيد التحضير')       return 1;
    if($status == 'جاهز للتوصيل')     return 2;
    if($status == 'في الطريق')         return 2;
    if($status == 'جاهز للاستلام')    return 2;
    if($status == 'تم التوصيل')        return 3;
    if($status == 'تم الاستلام')       return 3;
    return 1;
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>حالة الطلبات - Foodies</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700&family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>
:root {
    --gold:#c9a84c; --dark:#0a0a0a; --dark2:#111; --dark3:#1a1a1a;
    --white:#f5f0e8; --gray:#888;
    --green:#22c55e; --orange:#f97316; --blue:#3b82f6; --red:#ef4444;
}
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Tajawal',sans-serif;background:var(--dark);color:var(--white);min-height:100vh;direction:rtl;}

/* ── Navbar ── */
.navbar{
    position:sticky;top:0;width:100%;
    background:rgba(10,10,10,.97);
    backdrop-filter:blur(20px);
    padding:14px 50px;
    display:flex;justify-content:space-between;align-items:center;
    z-index:1000;
    border-bottom:1px solid rgba(201,168,76,.15);
}
.logo{font-family:'Playfair Display',serif;font-size:22px;color:var(--gold);letter-spacing:2px;text-decoration:none;}
.logo span{font-style:italic;}
.nav-links{display:flex;gap:24px;}
.nav-links a{color:rgba(245,240,232,.5);text-decoration:none;font-size:12px;letter-spacing:2px;text-transform:uppercase;transition:.3s;}
.nav-links a:hover{color:var(--gold);}
.btn-new-order{
    padding:9px 22px;
    border:1px solid rgba(201,168,76,.4);
    background:transparent;color:var(--gold);
    font-family:'Tajawal',sans-serif;font-size:13px;font-weight:700;
    cursor:pointer;transition:.4s;position:relative;overflow:hidden;
}
.btn-new-order::before{content:'';position:absolute;inset:0;background:var(--gold);transform:translateX(-100%);transition:.4s;z-index:0;}
.btn-new-order:hover::before{transform:translateX(0);}
.btn-new-order:hover{color:var(--dark);}
.btn-new-order span{position:relative;z-index:1;}

/* ── Header section ── */
.page-header{
    max-width:900px;margin:0 auto;
    padding:40px 24px 0;
    display:flex;justify-content:space-between;align-items:flex-end;
    flex-wrap:wrap;gap:16px;
}
.page-title{font-family:'Playfair Display',serif;font-size:36px;}
.page-title em{color:var(--gold);font-style:italic;}
.page-sub{font-size:12px;letter-spacing:2px;text-transform:uppercase;color:rgba(245,240,232,.3);margin-top:6px;}

/* ── Empty state ── */
.empty-wrap{
    max-width:900px;margin:60px auto;
    padding:60px 24px;
    text-align:center;
    background:var(--dark2);
    border:1px solid rgba(201,168,76,.1);
}
.empty-icon{font-size:52px;margin-bottom:20px;opacity:.4;}
.empty-title{font-family:'Playfair Display',serif;font-size:24px;color:rgba(245,240,232,.4);margin-bottom:10px;}
.empty-sub{font-size:13px;color:rgba(245,240,232,.2);letter-spacing:1px;margin-bottom:30px;}
.btn-go{
    display:inline-block;padding:13px 32px;
    border:1px solid rgba(201,168,76,.4);
    background:transparent;color:var(--gold);
    font-family:'Tajawal',sans-serif;font-size:14px;font-weight:700;
    cursor:pointer;text-decoration:none;transition:.4s;
    position:relative;overflow:hidden;
}
.btn-go::before{content:'';position:absolute;inset:0;background:var(--gold);transform:translateX(-100%);transition:.4s;z-index:0;}
.btn-go:hover::before{transform:translateX(0);}
.btn-go:hover{color:var(--dark);}
.btn-go span{position:relative;z-index:1;}

/* ── Orders list ── */
.orders-wrap{max-width:900px;margin:30px auto 60px;padding:0 24px;}

/* ── Single order card ── */
.order-card{
    background:var(--dark2);
    border:1px solid rgba(201,168,76,.1);
    margin-bottom:20px;
    position:relative;overflow:hidden;
    transition:.3s;
}
.order-card:hover{border-color:rgba(201,168,76,.25);}
.order-card::before{
    content:'';position:absolute;top:0;right:0;left:0;height:2px;
    background:linear-gradient(90deg,transparent,var(--gold),transparent);
    transform:scaleX(0);transition:.4s;
}
.order-card:hover::before{transform:scaleX(1);}

/* card top bar */
.card-top{
    display:flex;justify-content:space-between;align-items:center;
    padding:14px 20px;
    border-bottom:1px solid rgba(255,255,255,.04);
    flex-wrap:wrap;gap:8px;
    background:rgba(255,255,255,.02);
}
.order-id{font-size:11px;letter-spacing:2px;color:rgba(245,240,232,.25);text-transform:uppercase;}
.order-type-badge{
    padding:4px 14px;font-size:11px;font-weight:700;letter-spacing:1px;
    border:1px solid;
}
.badge-delivery{background:rgba(249,115,22,.1);color:#f97316;border-color:rgba(249,115,22,.3);}
.badge-pickup  {background:rgba(201,168,76,.1);color:var(--gold);border-color:rgba(201,168,76,.3);}
.badge-arrived {background:rgba(34,197,94,.12);color:var(--green);border-color:rgba(34,197,94,.35);animation:blink 1.4s infinite;}
@keyframes blink{0%,100%{opacity:1;}50%{opacity:.5;}}

.card-time{font-size:11px;color:rgba(245,240,232,.25);}

/* progress bar */
.progress-wrap{padding:20px 24px 16px;}
.progress-bar{
    display:flex;justify-content:space-between;align-items:center;
    max-width:100%;position:relative;
}
.step{display:flex;flex-direction:column;align-items:center;z-index:1;gap:6px;}
.step-circle{
    width:46px;height:46px;border-radius:50%;
    background:var(--dark3);border:2px solid rgba(255,255,255,.1);
    display:flex;justify-content:center;align-items:center;
    font-size:18px;transition:.4s;
}
.step-circle.done {background:rgba(34,197,94,.15);border-color:rgba(34,197,94,.5);box-shadow:0 0 12px rgba(34,197,94,.2);}
.step-circle.active{background:rgba(249,115,22,.12);border-color:rgba(249,115,22,.5);animation:pulse 2s infinite;}
@keyframes pulse{0%,100%{box-shadow:0 0 0 0 rgba(249,115,22,.3);}50%{box-shadow:0 0 0 8px rgba(249,115,22,0);}}
.step-label{font-size:10px;letter-spacing:1px;color:rgba(245,240,232,.3);text-align:center;max-width:70px;}
.step-label.done  {color:var(--green);}
.step-label.active{color:var(--orange);font-weight:600;}
.connector{
    flex:1;height:2px;background:rgba(255,255,255,.06);
    margin:0 6px;margin-bottom:28px;transition:.4s;
}
.connector.done{background:var(--green);}

/* items list */
.card-items{
    padding:14px 20px;
    border-top:1px solid rgba(255,255,255,.04);
    display:flex;flex-wrap:wrap;gap:6px;
}
.item-chip{
    padding:4px 12px;font-size:12px;
    background:rgba(255,255,255,.03);
    border:1px solid rgba(201,168,76,.1);
    color:rgba(245,240,232,.6);
}

/* card footer */
.card-footer{
    padding:14px 20px;
    border-top:1px solid rgba(255,255,255,.04);
    display:flex;justify-content:space-between;align-items:center;
    flex-wrap:wrap;gap:10px;
}
.card-price{font-family:'Playfair Display',serif;font-size:22px;color:var(--gold);}
.card-price small{font-family:'Tajawal',sans-serif;font-size:11px;color:rgba(245,240,232,.3);margin-right:3px;}

/* ── Arrived box ── */
.arrived-box{
    margin:0 20px 16px;
    padding:20px;
    border-radius:2px;
    text-align:center;
}
.arrived-box.waiting{
    background:rgba(201,168,76,.05);
    border:1px dashed rgba(201,168,76,.3);
}
.arrived-box.confirmed{
    background:rgba(34,197,94,.06);
    border:1px solid rgba(34,197,94,.35);
}
.arrived-title{font-size:15px;font-weight:700;margin-bottom:6px;}
.arrived-sub{font-size:12px;color:rgba(245,240,232,.35);line-height:1.7;margin-bottom:16px;}
.btn-arrived{
    padding:13px 32px;
    background:var(--green);border:none;
    color:white;border-radius:2px;
    font-family:'Tajawal',sans-serif;font-size:15px;font-weight:700;
    cursor:pointer;transition:.3s;
    box-shadow:0 4px 18px rgba(34,197,94,.25);
    letter-spacing:1px;
}
.btn-arrived:hover{background:#16a34a;transform:translateY(-2px);}
.arrived-done{font-size:18px;font-weight:700;color:var(--green);margin-bottom:6px;}
.arrived-time{font-size:12px;color:rgba(245,240,232,.3);}

/* ── Refresh ── */
.refresh-bar{
    text-align:center;padding:10px;
    font-size:11px;color:rgba(201,168,76,.25);
    letter-spacing:1px;
}

/* ── Done order card (rating) ── */
.done-wrap{
    max-width:900px;margin:0 auto 50px;padding:0 24px;
}
.done-card{
    background:var(--dark2);border:1px solid rgba(201,168,76,.1);
    padding:24px;
}
.done-title{font-family:'Playfair Display',serif;font-size:18px;margin-bottom:16px;}
.done-title em{color:var(--gold);font-style:italic;}
.rating-stars{font-size:32px;cursor:pointer;margin-bottom:12px;}
.rating-stars span{color:rgba(245,240,232,.15);transition:.2s;}
.rating-stars span.sel{color:#facc15;}
textarea.review{
    width:100%;padding:12px;
    background:rgba(255,255,255,.03);
    border:1px solid rgba(201,168,76,.15);
    color:var(--white);font-family:'Tajawal',sans-serif;
    font-size:13px;resize:none;height:72px;outline:none;
    transition:.3s;margin-bottom:12px;
}
textarea.review:focus{border-color:var(--gold);}
.btn-rate{
    padding:10px 24px;background:transparent;
    border:1px solid rgba(201,168,76,.4);color:var(--gold);
    font-family:'Tajawal',sans-serif;font-size:13px;font-weight:700;
    cursor:pointer;transition:.4s;position:relative;overflow:hidden;
}
.btn-rate::before{content:'';position:absolute;inset:0;background:var(--gold);transform:translateX(-100%);transition:.4s;z-index:0;}
.btn-rate:hover::before{transform:translateX(0);}
.btn-rate:hover{color:var(--dark);}
.btn-rate span{position:relative;z-index:1;}
.rated-msg{color:var(--green);font-size:15px;font-weight:600;}

/* ── Footer ── */
.footer{
    background:var(--dark2);border-top:1px solid rgba(201,168,76,.1);
    padding:20px 50px;
    display:flex;justify-content:space-between;align-items:center;
}
.footer-logo{font-family:'Playfair Display',serif;font-size:16px;color:var(--gold);letter-spacing:2px;}
.footer-copy{font-size:11px;color:var(--gray);letter-spacing:1px;}

@media(max-width:700px){
    .navbar{padding:14px 16px;}
    .page-header,.orders-wrap,.done-wrap{padding-right:16px;padding-left:16px;}
    .footer{padding:16px;flex-direction:column;gap:8px;text-align:center;}
    .step-circle{width:38px;height:38px;font-size:15px;}
    .step-label{font-size:9px;}
}
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <a href="index.html" class="logo">🍽️ <span>Foodies</span></a>
    <div class="nav-links">
        <a href="menu.php">القائمة</a>
        <a href="order_history.php">سجل الطلبات</a>
    </div>
    <button class="btn-new-order" onclick="location.href='menu.php'">
        <span>🍽️ طلب جديد</span>
    </button>
</nav>

<!-- Page header -->
<div class="page-header">
    <div>
        <div class="page-title">طلباتي <em>الجارية</em></div>
        <div class="page-sub">مرحباً <?php echo htmlspecialchars($clientName);?> — تابع طلباتك هنا</div>
    </div>
    <?php if(count($activeOrders) > 0): ?>
    <div class="refresh-bar">تحديث تلقائي كل <span id="cd">15</span> ثانية</div>
    <?php endif;?>
</div>

<!-- ── Active orders ── -->
<div class="orders-wrap">

<?php if(empty($activeOrders)): ?>
<div class="empty-wrap">
    <div class="empty-icon">🍽️</div>
    <div class="empty-title">لا توجد طلبات جارية</div>
    <div class="empty-sub">كل طلباتك اكتملت — شكراً لثقتك في Foodies!</div>
    <a href="menu.php" class="btn-go"><span>← اطلب الآن</span></a>
</div>

<?php else: foreach($activeOrders as $o):
    $step      = getStep($o['status']);
    $isPickup  = isset($o['order_type']) && $o['order_type'] === 'pickup';
    $arrived   = isset($o['client_arrived']) && $o['client_arrived'] == 1;
    $items     = json_decode($o['items'], true) ?: [];
    date_default_timezone_set("Africa/Algiers");
    $elapsed   = max(0, round((time() - strtotime($o['order_date'].' '.$o['order_time'])) / 60));

    /* نوع البادج */
    if($isPickup && $arrived)       $badgeClass = 'badge-arrived';
    elseif($isPickup && !$arrived)  $badgeClass = 'badge-pickup';
    else                             $badgeClass = 'badge-delivery';

    if($isPickup && $arrived)       $badgeText = '⚡ وصلت للمطعم';
    elseif($isPickup && !$arrived)  $badgeText = '🏃 استلام شخصي';
    else                             $badgeText = '🛵 توصيل للدار';
?>
<div class="order-card">
    <!-- Top bar -->
    <div class="card-top">
        <span class="order-id">طلب #<?php echo $o['id'];?></span>
        <span class="order-type-badge <?php echo $badgeClass;?>"><?php echo $badgeText;?></span>
        <span class="card-time">⏱ منذ <?php echo $elapsed;?> دقيقة</span>
    </div>

    <!-- Progress -->
    <div class="progress-wrap">
        <div class="progress-bar">
            <!-- خطوة 1: قيد التحضير -->
            <div class="step">
                <div class="step-circle <?php echo $step>=1?'done':'';?>">👨‍🍳</div>
                <div class="step-label <?php echo $step==1?'active':($step>1?'done':'');?>">التحضير</div>
            </div>
            <div class="connector <?php echo $step>=2?'done':'';?>"></div>
            <!-- خطوة 2: في الطريق / جاهز للاستلام -->
            <div class="step">
                <div class="step-circle <?php echo $step==2?'active':($step>2?'done':'');?>">
                    <?php echo $isPickup ? '🏃' : '🛵'; ?>
                </div>
                <div class="step-label <?php echo $step==2?'active':($step>2?'done':'');?>">
                    <?php echo $isPickup ? 'جاهز للاستلام' : 'في الطريق'; ?>
                </div>
            </div>
            <div class="connector <?php echo $step>=3?'done':'';?>"></div>
            <!-- خطوة 3: تم التسليم -->
            <div class="step">
                <div class="step-circle <?php echo $step==3?'done':'';?>">🎉</div>
                <div class="step-label <?php echo $step==3?'done':'';?>">تم التسليم</div>
            </div>
        </div>
    </div>

    <!-- Arrived box — استلام شخصي فقط -->
    <?php if($isPickup && $step < 3): ?>
    <div class="arrived-box <?php echo $arrived?'confirmed':'waiting';?>">
        <?php if(!$arrived): ?>
            <div class="arrived-title" style="color:var(--gold);">🏃 استلام شخصي</div>
            <div class="arrived-sub">
                وصلت للمطعم؟ اضغط الزر باش يعرف الشيف ويبدأ يجهّز طلبك<br>
                <small style="color:rgba(245,240,232,.2);">لازم تضغط الزر — طلبك ما يمشيش</small>
            </div>
            <form method="POST">
                <input type="hidden" name="order_id" value="<?php echo $o['id'];?>">
                <button type="submit" name="client_arrived" class="btn-arrived">
                    🏁 وصلت للمطعم — ابدأ التحضير!
                </button>
            </form>
        <?php else: ?>
            <div class="arrived-done">✅ أشعرنا الشيف بوصولك!</div>
            <div class="arrived-time">
                وصلت الساعة <strong style="color:var(--green);"><?php echo $o['client_arrived_at']??'—';?></strong>
                — طلبك يتحضر الآن 🍽️
            </div>
        <?php endif;?>
    </div>
    <?php endif;?>

    <!-- Items -->
    <div class="card-items">
        <?php foreach($items as $it): ?>
        <span class="item-chip"><?php echo htmlspecialchars($it['name']);?> ×<?php echo $it['quantity'];?></span>
        <?php endforeach;?>
    </div>

    <!-- Footer -->
    <div class="card-footer">
        <div>
            <?php if($o['accepted_by_chef']): ?>
            <div style="font-size:12px;color:rgba(245,240,232,.3);margin-bottom:3px;">
                👨‍🍳 <?php echo htmlspecialchars($o['accepted_by_chef']);?>
                <?php if($o['accepted_at_chef']): ?> — <?php echo $o['accepted_at_chef'];?><?php endif;?>
            </div>
            <?php endif;?>
            <?php if(!$isPickup && $o['accepted_by_delivery']): ?>
            <div style="font-size:12px;color:rgba(245,240,232,.3);">
                🛵 <?php echo htmlspecialchars($o['accepted_by_delivery']);?>
            </div>
            <?php endif;?>
        </div>
        <div class="card-price"><small>DA</small><?php echo number_format($o['price']);?></div>
    </div>
</div>

<?php endforeach; endif;?>

</div><!-- /orders-wrap -->

<!-- ── Last completed order — rating ── -->
<?php if($lastDone && !$lastDone['rating']): ?>
<div class="done-wrap">
    <div class="done-card">
        <div class="done-title">طلب #<?php echo $lastDone['id'];?> — <em>كيف كانت التجربة؟</em></div>
        <div class="rating-stars" id="rstars">
            <span data-v="1">★</span><span data-v="2">★</span>
            <span data-v="3">★</span><span data-v="4">★</span><span data-v="5">★</span>
        </div>
        <textarea class="review" id="rnote" placeholder="اكتب تعليقك (اختياري)..."></textarea>
        <button class="btn-rate" onclick="submitRating(<?php echo $lastDone['id'];?>)">
            <span>إرسال التقييم ✓</span>
        </button>
    </div>
</div>
<?php elseif($lastDone && $lastDone['rating']): ?>
<div class="done-wrap">
    <div class="done-card" style="text-align:center;">
        <div class="rated-msg">✅ شكراً على تقييمك — أعطيت <?php echo $lastDone['rating'];?> نجوم ⭐</div>
        <div style="margin-top:12px;">
            <a href="menu.php" class="btn-go"><span>← اطلب مجدداً</span></a>
        </div>
    </div>
</div>
<?php endif;?>

<!-- Footer -->
<footer class="footer">
    <div class="footer-logo">🍽️ Foodies</div>
    <div class="footer-copy">© 2025 Foodies Restaurant — قالمة، الجزائر</div>
</footer>

<script>
/* ── عداد تنازلي للتحديث التلقائي ── */
<?php if(!empty($activeOrders)): ?>
let c = 15;
const cdEl = document.getElementById('cd');
setInterval(()=>{
    c--;
    if(cdEl) cdEl.innerText = c;
    if(c <= 0) location.reload();
}, 1000);
<?php endif;?>

/* ── تقييم ── */
const stars = document.querySelectorAll('#rstars span');
let selRating = 0;
if(stars.length){
    stars.forEach(s=>{
        s.addEventListener('mouseover',()=>{
            stars.forEach(x=>x.classList.remove('sel'));
            for(let i=0;i<s.dataset.v;i++) stars[i].classList.add('sel');
        });
        s.addEventListener('click',()=>{ selRating=parseInt(s.dataset.v); });
        s.addEventListener('mouseleave',()=>{
            stars.forEach((x,i)=>{ x.classList.toggle('sel',i<selRating); });
        });
    });
}

function submitRating(orderId){
    if(!selRating){ alert('اختر عدد النجوم أولاً'); return; }
    const notes = document.getElementById('rnote')?.value || '';
    fetch('rate_order.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`id=${orderId}&rating=${selRating}&notes=${encodeURIComponent(notes)}`
    }).then(()=>{
        document.querySelector('.done-card').innerHTML =
            '<div class="rated-msg" style="text-align:center;">✅ شكراً على تقييمك!</div>' +
            '<div style="text-align:center;margin-top:14px;"><a href="menu.php" class="btn-go"><span>← اطلب مجدداً</span></a></div>';
    });
}
</script>
</body>
</html>