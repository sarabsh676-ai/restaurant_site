<?php
session_start();

if(!isset($_SESSION['client_name'])){
    header("Location: register.php"); exit();
}

$clientName = $_SESSION['client_name'];

$conn = new mysqli("localhost","root","","restaurant_db");
if($conn->connect_error) die("Connection failed");

$ZONES = [
    'هيليوبوليس' => ['minutes'=>5,  'price'=>50],
    'بولفار'      => ['minutes'=>7,  'price'=>70],
    '19 جوان'     => ['minutes'=>10, 'price'=>80],
    'باب سوق'     => ['minutes'=>12, 'price'=>100],
    'الجامعة'     => ['minutes'=>15, 'price'=>120],
    'جوردون'      => ['minutes'=>20, 'price'=>150],
];
$zone     = $_SESSION['client_zone'] ?? '';
$zoneInfo = $ZONES[$zone] ?? ['minutes'=>10,'price'=>50];

/* ══ تأكيد إعادة الطلب ══ */
if(isset($_POST['confirm_reorder'])){
    $items_json  = $_POST['items_json']  ?? '';
    $order_type  = $_POST['order_type']  ?? 'delivery';
    $pay_method  = $_POST['pay_method']  ?? 'cash';
    $items       = json_decode($items_json, true) ?: [];
    $foodTotal   = array_sum(array_map(fn($i)=>$i['price']*$i['quantity'], $items));
    $deliveryCost= $order_type==='pickup' ? 0 : $zoneInfo['price'];
    $grandTotal  = $foodTotal + $deliveryCost;

    date_default_timezone_set("Africa/Algiers");
    $order_date = date("Y-m-d");
    $order_time = date("H:i:s");
    $status     = "قيد التحضير";

    /* تحقق من عمود payment_method */
    $colCheck = $conn->query("SHOW COLUMNS FROM orders LIKE 'payment_method'");
    if(!$colCheck || $colCheck->num_rows===0){
        $conn->query("ALTER TABLE orders ADD COLUMN payment_method VARCHAR(20) DEFAULT 'cash'");
    }

    $stmt = $conn->prepare(
        "INSERT INTO orders
         (client_name,items,order_date,order_time,status,price,order_type,payment_method)
         VALUES (?,?,?,?,?,?,?,?)"
    );
    $stmt->bind_param("sssssdss",
        $clientName,$items_json,$order_date,$order_time,
        $status,$grandTotal,$order_type,$pay_method
    );
    $stmt->execute();
    $conn->close();

    $_SESSION['last_pay_method'] = $pay_method;
    header("Location: order_status.php"); exit();
}

/* ══ جلب طلب معين ══ */
$reorder_id = intval($_GET['id'] ?? 0);
$order = null;
if($reorder_id){
    $stmt = $conn->prepare(
        "SELECT * FROM orders WHERE id=? AND client_name=? LIMIT 1"
    );
    $stmt->bind_param("is",$reorder_id,$clientName);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
}

/* ══ جلب كل الطلبات السابقة المكتملة ══ */
$stmt2 = $conn->prepare(
    "SELECT * FROM orders
     WHERE client_name=? AND status IN ('تم التوصيل','تم الاستلام','جاهز للاستلام')
     ORDER BY id DESC LIMIT 20"
);
$stmt2->bind_param("s",$clientName);
$stmt2->execute();
$history = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
$conn->close();

/* إذا في طلب محدد نحسب تفاصيله */
$selItems     = [];
$selFoodTotal = 0;
if($order){
    $selItems     = json_decode($order['items'],true) ?: [];
    $selFoodTotal = array_sum(array_map(fn($i)=>$i['price']*$i['quantity'],$selItems));
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>إعادة الطلب — Foodies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
<style>
:root{
    --gold:#c9a84c; --gold-lt:#e8c97a;
    --black:#0a0a0a; --dark:#111; --dark2:#1a1a1a; --dark3:#222;
    --white:#f5f0e8; --gray:#888;
    --green:#22c55e; --orange:#f97316; --red:#ef4444; --blue:#3b82f6;
}
*{margin:0;padding:0;box-sizing:border-box;}
body{
    font-family:'Tajawal',sans-serif;
    background:var(--black); color:var(--white);
    min-height:100vh; direction:rtl;
    cursor:none; overflow-x:hidden;
}

/* cursor */
.cr{width:10px;height:10px;background:var(--gold);border-radius:50%;position:fixed;top:0;left:0;pointer-events:none;z-index:9999;transition:transform .15s;mix-blend-mode:difference;}
.cr-ring{width:30px;height:30px;border:1px solid var(--gold);border-radius:50%;position:fixed;top:0;left:0;pointer-events:none;z-index:9998;transition:all .3s;opacity:.6;}

/* navbar */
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
.nav-links a{color:rgba(245,240,232,.45);text-decoration:none;font-size:12px;letter-spacing:2px;text-transform:uppercase;transition:.3s;}
.nav-links a:hover{color:var(--gold);}
.nav-btn{
    padding:8px 20px;
    border:1px solid rgba(201,168,76,.3);
    background:transparent;color:rgba(245,240,232,.5);
    font-family:'Tajawal',sans-serif;font-size:12px;letter-spacing:1px;text-transform:uppercase;
    cursor:pointer;transition:.3s;position:relative;overflow:hidden;text-decoration:none;
    display:inline-flex;align-items:center;
}
.nav-btn::before{content:'';position:absolute;inset:0;background:rgba(201,168,76,.08);transform:translateX(-100%);transition:.3s;z-index:0;}
.nav-btn:hover::before{transform:translateX(0);}
.nav-btn:hover{color:var(--gold);border-color:var(--gold);}
.nav-btn span{position:relative;z-index:1;}

/* ══ hero ══ */
.page-hero{
    padding:50px 50px 0;
    max-width:1300px;margin:0 auto;
}
.hero-eyebrow{font-size:10px;letter-spacing:5px;text-transform:uppercase;color:var(--gold);opacity:.6;margin-bottom:12px;}
.hero-title{font-family:'Playfair Display',serif;font-size:clamp(38px,5vw,68px);font-weight:700;line-height:1;margin-bottom:8px;}
.hero-title em{color:var(--gold);font-style:italic;}
.hero-sub{font-size:12px;letter-spacing:3px;text-transform:uppercase;color:rgba(245,240,232,.25);margin-bottom:0;}
.hero-divider{height:1px;background:linear-gradient(90deg,var(--gold),rgba(201,168,76,.05));margin-top:30px;}

/* ══ layout ══ */
.page-body{
    max-width:1300px;margin:0 auto;
    padding:36px 50px 80px;
    display:grid;
    grid-template-columns:1fr 420px;
    gap:2px;
    align-items:start;
}
@media(max-width:960px){.page-body{grid-template-columns:1fr;padding:24px 20px 60px;}}

/* ══ history list (LEFT) ══ */
.history-panel{background:var(--dark);}

.hp-head{
    padding:22px 24px 18px;
    border-bottom:1px solid rgba(201,168,76,.08);
    display:flex;justify-content:space-between;align-items:center;
}
.hp-title{font-family:'Playfair Display',serif;font-size:18px;}
.hp-title em{color:var(--gold);font-style:italic;}
.hp-count{
    font-size:10px;letter-spacing:2px;padding:3px 12px;
    background:rgba(201,168,76,.08);color:var(--gold);
    border:1px solid rgba(201,168,76,.2);
}

.order-list{padding:12px;}

.oitem{
    display:flex;align-items:stretch;
    border:1px solid rgba(255,255,255,.05);
    background:rgba(255,255,255,.02);
    margin-bottom:8px;
    cursor:pointer;transition:.35s;position:relative;overflow:hidden;
}
.oitem::before{
    content:'';position:absolute;top:0;right:0;bottom:0;width:2px;
    background:var(--gold);transform:scaleY(0);transition:.35s;transform-origin:bottom;
}
.oitem:hover::before,.oitem.selected::before{transform:scaleY(1);}
.oitem:hover{background:rgba(255,255,255,.04);border-color:rgba(201,168,76,.2);}
.oitem.selected{
    background:rgba(201,168,76,.06);
    border-color:rgba(201,168,76,.4);
    box-shadow:inset 0 0 0 1px rgba(201,168,76,.1);
}

/* رقم الطلب */
.oi-num{
    width:56px;flex-shrink:0;
    background:rgba(255,255,255,.02);
    display:flex;flex-direction:column;align-items:center;justify-content:center;
    border-left:1px solid rgba(255,255,255,.04);
    padding:10px 0;
}
.oi-hash{font-size:9px;letter-spacing:1px;color:rgba(245,240,232,.2);}
.oi-id{font-family:'Playfair Display',serif;font-size:20px;font-weight:700;color:var(--gold);}

/* محتوى */
.oi-body{flex:1;padding:12px 14px;}
.oi-items{
    font-size:13px;color:rgba(245,240,232,.65);
    margin-bottom:6px;line-height:1.5;
    display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;
}
.oi-meta{display:flex;gap:10px;flex-wrap:wrap;align-items:center;}
.oi-date{font-size:10px;letter-spacing:1px;color:rgba(245,240,232,.2);}
.oi-price{
    font-family:'Playfair Display',serif;font-size:14px;color:var(--gold);
}
.oi-type{
    font-size:9px;padding:2px 8px;letter-spacing:1px;
    border:1px solid;
}
.oit-del{background:rgba(249,115,22,.08);color:#f97316;border-color:rgba(249,115,22,.25);}
.oit-pick{background:rgba(34,197,94,.08);color:var(--green);border-color:rgba(34,197,94,.25);}

/* زر اختيار */
.oi-action{
    width:52px;flex-shrink:0;
    display:flex;align-items:center;justify-content:center;
    border-left:1px solid rgba(255,255,255,.04);
}
.oi-arrow{
    font-size:18px;color:rgba(245,240,232,.15);
    transition:.3s;
}
.oitem:hover .oi-arrow,.oitem.selected .oi-arrow{color:var(--gold);}

/* empty */
.list-empty{
    padding:50px;text-align:center;
    color:rgba(245,240,232,.12);font-size:13px;letter-spacing:2px;text-transform:uppercase;
}

/* ══ detail panel (RIGHT) ══ */
.detail-panel{
    background:var(--dark2);
    border:1px solid rgba(201,168,76,.1);
    position:sticky;top:80px;
}

/* placeholder */
.dp-placeholder{
    padding:60px 24px;text-align:center;
}
.dp-icon{font-size:48px;margin-bottom:16px;opacity:.2;}
.dp-hint{
    font-family:'Playfair Display',serif;
    font-size:18px;color:rgba(245,240,232,.25);margin-bottom:8px;
}
.dp-hint em{color:rgba(201,168,76,.4);font-style:italic;}
.dp-sub{font-size:11px;letter-spacing:2px;text-transform:uppercase;color:rgba(245,240,232,.1);}

/* detail content */
.dp-content{display:none;}
.dp-content.show{display:block;}

.dp-head{
    padding:20px 22px 16px;
    border-bottom:1px solid rgba(201,168,76,.08);
    background:rgba(255,255,255,.02);
}
.dp-order-id{
    font-size:10px;letter-spacing:3px;text-transform:uppercase;
    color:rgba(245,240,232,.25);margin-bottom:6px;
}
.dp-name{font-family:'Playfair Display',serif;font-size:22px;}
.dp-name em{color:var(--gold);font-style:italic;}
.dp-date{font-size:11px;color:rgba(245,240,232,.25);margin-top:4px;letter-spacing:1px;}

/* items recap */
.dp-items{padding:16px 22px;border-bottom:1px solid rgba(255,255,255,.04);}
.dp-item-row{
    display:flex;justify-content:space-between;align-items:center;
    padding:8px 0;border-bottom:1px solid rgba(255,255,255,.03);font-size:13px;
}
.dp-item-row:last-child{border-bottom:none;}
.dir-name{color:rgba(245,240,232,.65);}
.dir-qty{
    font-size:10px;padding:1px 8px;
    background:rgba(201,168,76,.08);color:var(--gold);
    border:1px solid rgba(201,168,76,.15);margin-right:8px;
}
.dir-price{color:var(--gold);font-weight:600;}

/* type selector */
.type-selector{padding:18px 22px;border-bottom:1px solid rgba(255,255,255,.04);}
.sel-label{font-size:9px;letter-spacing:3px;text-transform:uppercase;color:rgba(201,168,76,.5);margin-bottom:12px;}
.type-btns{display:grid;grid-template-columns:1fr 1fr;gap:8px;}
.type-btn{
    padding:14px 10px;border:1px solid rgba(255,255,255,.08);
    background:rgba(255,255,255,.02);
    cursor:pointer;transition:.3s;text-align:center;
    font-family:'Tajawal',sans-serif;font-size:13px;font-weight:600;
    position:relative;overflow:hidden;color:rgba(245,240,232,.45);
}
.type-btn::before{content:'';position:absolute;inset:0;transform:scaleX(0);transition:.35s;z-index:0;transform-origin:right;}
.type-btn:hover{border-color:rgba(255,255,255,.15);color:var(--white);}
.type-btn.active-del::before{background:rgba(249,115,22,.1);}
.type-btn.active-del{border-color:rgba(249,115,22,.5);color:#f97316;}
.type-btn.active-pick::before{background:rgba(34,197,94,.1);transform:scaleX(1);}
.type-btn.active-pick{border-color:rgba(34,197,94,.5);color:var(--green);}
.type-btn.active-del::before{transform:scaleX(1);}
.tb-icon{font-size:22px;display:block;margin-bottom:6px;}
.tb-name{font-size:13px;font-weight:700;display:block;position:relative;z-index:1;}
.tb-sub{font-size:10px;letter-spacing:1px;display:block;opacity:.6;position:relative;z-index:1;margin-top:3px;}

/* pay method */
.pay-selector{padding:18px 22px;border-bottom:1px solid rgba(255,255,255,.04);}
.pay-btns{display:flex;flex-direction:column;gap:7px;}
.pay-btn{
    display:flex;align-items:center;gap:12px;
    padding:12px 14px;
    border:1px solid rgba(255,255,255,.06);
    background:rgba(255,255,255,.02);
    cursor:pointer;transition:.3s;
    font-family:'Tajawal',sans-serif;font-size:13px;
    color:rgba(245,240,232,.45);
    position:relative;overflow:hidden;
}
.pay-btn::before{content:'';position:absolute;inset:0;background:rgba(201,168,76,.06);transform:translateX(-100%);transition:.35s;z-index:0;}
.pay-btn:hover::before{transform:translateX(0);}
.pay-btn:hover{border-color:rgba(201,168,76,.2);color:var(--white);}
.pay-btn.active{
    border-color:rgba(201,168,76,.45);
    background:rgba(201,168,76,.07);color:var(--gold);
}
.pay-btn.active::before{transform:translateX(0);}
.pb-icon{font-size:20px;flex-shrink:0;position:relative;z-index:1;}
.pb-info{flex:1;position:relative;z-index:1;}
.pb-name{font-size:13px;font-weight:700;display:block;}
.pb-sub{font-size:10px;opacity:.5;letter-spacing:.5px;}
.pb-check{
    width:18px;height:18px;border-radius:50%;
    border:1px solid rgba(255,255,255,.1);
    display:flex;align-items:center;justify-content:center;
    transition:.3s;flex-shrink:0;position:relative;z-index:1;
}
.pay-btn.active .pb-check{background:var(--gold);border-color:var(--gold);}
.pb-dot{width:7px;height:7px;border-radius:50%;background:var(--black);opacity:0;transition:.2s;}
.pay-btn.active .pb-dot{opacity:1;}

/* totals */
.dp-totals{padding:14px 22px;border-bottom:1px solid rgba(255,255,255,.04);}
.tot-row{display:flex;justify-content:space-between;padding:6px 0;font-size:13px;border-bottom:1px solid rgba(255,255,255,.03);}
.tot-row:last-child{border-bottom:none;}
.tot-lbl{color:rgba(245,240,232,.35);}
.tot-val{font-weight:600;}
.tv-del{color:var(--orange);}
.tv-free{color:var(--green);}
.grand-row{
    display:flex;justify-content:space-between;align-items:center;
    padding:16px 22px;
    background:rgba(201,168,76,.04);
    border-top:1px solid rgba(201,168,76,.12);
}
.gr-lbl{font-size:12px;color:rgba(245,240,232,.4);letter-spacing:1px;}
.gr-val{font-family:'Playfair Display',serif;font-size:28px;font-weight:700;color:var(--gold);}
.gr-val small{font-family:'Tajawal',sans-serif;font-size:11px;color:rgba(245,240,232,.3);margin-right:3px;}

/* ETA */
.dp-eta{
    padding:10px 22px;font-size:11px;
    color:rgba(245,240,232,.25);
    display:flex;gap:16px;flex-wrap:wrap;
    border-bottom:1px solid rgba(255,255,255,.03);
}
.dp-eta span{display:flex;align-items:center;gap:5px;}
.dp-eta b{color:var(--gold);}

/* submit */
.dp-submit{padding:18px 22px 22px;}
.btn-reorder{
    width:100%;padding:16px;
    background:transparent;
    border:1px solid rgba(201,168,76,.5);
    color:var(--white);
    font-family:'Tajawal',sans-serif;
    font-size:15px;font-weight:800;letter-spacing:2px;text-transform:uppercase;
    cursor:pointer;transition:.5s;
    position:relative;overflow:hidden;
}
.btn-reorder::before{
    content:'';position:absolute;inset:0;
    background:linear-gradient(135deg,var(--gold),var(--gold-lt));
    transform:translateX(-100%);transition:.5s;z-index:0;
}
.btn-reorder:hover::before{transform:translateX(0);}
.btn-reorder:hover{color:var(--black);}
.btn-reorder span{position:relative;z-index:1;}
.secure-note{
    display:flex;align-items:center;justify-content:center;gap:6px;
    margin-top:10px;font-size:10px;color:rgba(245,240,232,.15);letter-spacing:1px;
}

/* ornament */
.orn{display:flex;align-items:center;gap:14px;opacity:.15;margin:30px 0 24px;}
.orn-line{flex:1;height:1px;background:var(--gold);}
.orn-icon{color:var(--gold);font-size:12px;}

/* footer */
.footer{
    background:var(--dark);
    border-top:1px solid rgba(201,168,76,.1);
    padding:22px 50px;
    display:flex;justify-content:space-between;align-items:center;
}
.footer-logo{font-family:'Playfair Display',serif;font-size:18px;color:var(--gold);letter-spacing:2px;}
.footer-copy{font-size:11px;color:var(--gray);letter-spacing:1px;}

@media(max-width:700px){
    .navbar{padding:14px 16px;}
    .page-hero{padding:36px 16px 0;}
    .footer{padding:18px;flex-direction:column;gap:8px;text-align:center;}
}
</style>
</head>
<body>

<div class="cr" id="cr"></div>
<div class="cr-ring" id="crr"></div>

<!-- Navbar -->
<nav class="navbar">
    <a href="index.html" class="logo">🍽️ <span>Foodies</span></a>
    <div class="nav-links">
        <a href="menu.php">القائمة</a>
        <a href="order_status.php">طلباتي</a>
    </div>
    <a href="menu.php" class="nav-btn"><span>← طلب جديد</span></a>
</nav>

<!-- Hero -->
<div class="page-hero">
    <div class="hero-eyebrow">✦ اختر طلباً سابقاً وكرّره بنقرة واحدة</div>
    <h1 class="hero-title">إعادة <em>الطلب</em></h1>
    <div class="hero-sub">طلباتك السابقة — اختر وادفع مباشرة</div>
    <div class="hero-divider"></div>
</div>

<!-- Body -->
<div class="page-body">

    <!-- ═══ LEFT: History ═══ -->
    <div class="history-panel">
        <div class="hp-head">
            <div class="hp-title">طلباتي <em>السابقة</em></div>
            <span class="hp-count"><?php echo count($history);?> طلب</span>
        </div>

        <div class="order-list">
        <?php if(empty($history)): ?>
            <div class="list-empty">✦ لا توجد طلبات سابقة ✦</div>
        <?php else: foreach($history as $h):
            $hitems    = json_decode($h['items'],true) ?: [];
            $hnames    = implode('، ', array_map(fn($i)=>$i['name'].'×'.$i['quantity'], $hitems));
            $htype     = $h['order_type'] ?? 'delivery';
            $isSelected= ($reorder_id && $reorder_id==$h['id']);
        ?>
        <div class="oitem <?php echo $isSelected?'selected':'';?>"
             onclick="selectOrder(<?php echo $h['id'];?>)">
            <div class="oi-num">
                <span class="oi-hash">#</span>
                <span class="oi-id"><?php echo $h['id'];?></span>
            </div>
            <div class="oi-body">
                <div class="oi-items"><?php echo htmlspecialchars($hnames);?></div>
                <div class="oi-meta">
                    <span class="oi-date"><?php echo $h['order_date'];?></span>
                    <span class="oi-price"><?php echo number_format($h['price']);?> DA</span>
                    <span class="oi-type <?php echo $htype==='pickup'?'oit-pick':'oit-del';?>">
                        <?php echo $htype==='pickup'?'🏃 استلام':'🛵 توصيل';?>
                    </span>
                </div>
            </div>
            <div class="oi-action">
                <span class="oi-arrow">←</span>
            </div>
        </div>
        <?php endforeach; endif; ?>
        </div>
    </div>

    <!-- ═══ RIGHT: Detail + Config ═══ -->
    <div class="detail-panel">

        <!-- Placeholder -->
        <div class="dp-placeholder" id="dp-placeholder"
             style="<?php echo $order?'display:none':'';?>">
            <div class="dp-icon">🍽️</div>
            <div class="dp-hint">اختر طلباً <em>من اليسار</em></div>
            <div class="dp-sub">ثم حدد التوصيل والدفع</div>
        </div>

        <!-- Detail content -->
        <div class="dp-content <?php echo $order?'show':'';?>" id="dp-content">

            <form method="POST" action="reorder.php" id="reorderForm">
                <input type="hidden" name="confirm_reorder" value="1">
                <input type="hidden" name="items_json" id="inp-items"
                       value="<?php echo $order?htmlspecialchars($order['items']):'';?>">
                <input type="hidden" name="order_type" id="inp-type" value="delivery">
                <input type="hidden" name="pay_method" id="inp-pay" value="cash">

            <!-- Head -->
            <div class="dp-head">
                <div class="dp-order-id">طلب <span id="dp-id">#<?php echo $order?$order['id']:'';?></span></div>
                <div class="dp-name">طلب <em id="dp-client"><?php echo htmlspecialchars($clientName);?></em></div>
                <div class="dp-date" id="dp-date"><?php echo $order?$order['order_date']:'';?></div>
            </div>

            <!-- Items recap -->
            <div class="dp-items" id="dp-items">
                <?php if($order): foreach($selItems as $si): ?>
                <div class="dp-item-row">
                    <div>
                        <span class="dir-qty">×<?php echo $si['quantity'];?></span>
                        <span class="dir-name"><?php echo htmlspecialchars($si['name']);?></span>
                    </div>
                    <span class="dir-price"><?php echo number_format($si['price']*$si['quantity']);?> DA</span>
                </div>
                <?php endforeach; endif; ?>
            </div>

            <!-- Type selector -->
            <div class="type-selector">
                <div class="sel-label">اختر طريقة التسليم</div>
                <div class="type-btns">
                    <button type="button" class="type-btn active-del" id="btn-del"
                            onclick="setType('delivery')">
                        <span class="tb-icon">🛵</span>
                        <span class="tb-name">توصيل للدار</span>
                        <span class="tb-sub"><?php echo $zoneInfo['price'];?> DA
                            <?php if($zone): ?>— <?php echo htmlspecialchars($zone);?><?php endif;?>
                        </span>
                    </button>
                    <button type="button" class="type-btn" id="btn-pick"
                            onclick="setType('pickup')">
                        <span class="tb-icon">🏃</span>
                        <span class="tb-name">استلام شخصي</span>
                        <span class="tb-sub">مجاناً 🎁</span>
                    </button>
                </div>
            </div>

            <!-- Pay method -->
            <div class="pay-selector">
                <div class="sel-label">طريقة الدفع</div>
                <div class="pay-btns">
                    <div class="pay-btn" id="pb-cash" onclick="setPay('cash')">
                        <span class="pb-icon">💵</span>
                        <div class="pb-info">
                            <span class="pb-name">عند التسليم</span>
                            <span class="pb-sub">ادفع كاش — بدون رسوم</span>
                        </div>
                        <div class="pb-check"><div class="pb-dot"></div></div>
                    </div>
                    <div class="pay-btn" id="pb-card" onclick="setPay('card')">
                        <span class="pb-icon">💳</span>
                        <div class="pb-info">
                            <span class="pb-name">بطاقة بنكية</span>
                            <span class="pb-sub">Visa · CIB · Baridimob</span>
                        </div>
                        <div class="pb-check"><div class="pb-dot"></div></div>
                    </div>
                    <div class="pay-btn" id="pb-transfer" onclick="setPay('transfer')">
                        <span class="pb-icon">🏦</span>
                        <div class="pb-info">
                            <span class="pb-name">تحويل بنكي</span>
                            <span class="pb-sub">CCP · Baridi</span>
                        </div>
                        <div class="pb-check"><div class="pb-dot"></div></div>
                    </div>
                </div>
            </div>

            <!-- Totals -->
            <div class="dp-totals">
                <div class="tot-row">
                    <span class="tot-lbl">سعر الأكلات</span>
                    <span class="tot-val" id="food-total">
                        <?php echo number_format($selFoodTotal);?> DA
                    </span>
                </div>
                <div class="tot-row">
                    <span class="tot-lbl">التوصيل</span>
                    <span class="tot-val tv-del" id="del-cost">
                        <?php echo $zoneInfo['price'];?> DA
                    </span>
                </div>
            </div>
            <div class="grand-row">
                <span class="gr-lbl">المجموع الكلي</span>
                <span class="gr-val"><small>DA</small><span id="grand-total">
                    <?php echo number_format($selFoodTotal + $zoneInfo['price']);?>
                </span></span>
            </div>

            <!-- ETA -->
            <div class="dp-eta" id="dp-eta">
                <?php if($zone): ?>
                <span>📍 <b><?php echo htmlspecialchars($zone);?></b></span>
                <?php endif;?>
                <span>⏱ وقت التوصيل: <b id="eta-time"><?php echo $zoneInfo['minutes'];?> دقيقة</b></span>
            </div>

            <!-- Submit -->
            <div class="dp-submit">
                <button type="submit" class="btn-reorder">
                    <span id="btn-reorder-txt">🔁 تأكيد إعادة الطلب</span>
                </button>
                <div class="secure-note">🔒 طلبك آمن ومضمون</div>
            </div>

            </form>
        </div><!-- /dp-content -->
    </div><!-- /detail-panel -->

</div><!-- /page-body -->

<footer class="footer">
    <div class="footer-logo">🍽️ Foodies</div>
    <div class="footer-copy">© 2025 Foodies Restaurant — قالمة، الجزائر</div>
</footer>

<!-- بيانات PHP للـ JS -->
<script>
const ZONE_PRICE   = <?php echo $zoneInfo['price'];?>;
const ZONE_MINUTES = <?php echo $zoneInfo['minutes'];?>;

/* cursor */
const cr=document.getElementById('cr'),crr=document.getElementById('crr');
document.addEventListener('mousemove',e=>{
    cr.style.left=e.clientX-5+'px';cr.style.top=e.clientY-5+'px';
    crr.style.left=e.clientX-15+'px';crr.style.top=e.clientY-15+'px';
});
document.querySelectorAll('a,button,.oitem,.pay-btn,.type-btn').forEach(el=>{
    el.addEventListener('mouseenter',()=>{cr.style.transform='scale(2)';crr.style.transform='scale(1.5)';});
    el.addEventListener('mouseleave',()=>{cr.style.transform='scale(1)';crr.style.transform='scale(1)';});
});

/* ══ state ══ */
let currentType    = 'delivery';
let currentPay     = 'cash';
let currentFoodTotal = <?php echo $selFoodTotal ?: 0;?>;

/* ══ اختيار طلب من القائمة ══ */
function selectOrder(id){
    window.location.href = 'reorder.php?id=' + id;
}

/* ══ نوع التسليم ══ */
function setType(type){
    currentType = type;
    document.getElementById('inp-type').value = type;

    const btnDel  = document.getElementById('btn-del');
    const btnPick = document.getElementById('btn-pick');
    btnDel.className  = 'type-btn' + (type==='delivery'?' active-del':'');
    btnPick.className = 'type-btn' + (type==='pickup'?' active-pick':'');

    const delCost = type==='delivery' ? ZONE_PRICE : 0;
    const delEl   = document.getElementById('del-cost');
    delEl.textContent = type==='delivery' ? ZONE_PRICE+' DA' : 'مجاناً 🎁';
    delEl.className   = 'tot-val '+(type==='delivery'?'tv-del':'tv-free');

    const eta = document.getElementById('eta-time');
    if(eta) eta.textContent = ZONE_MINUTES + (type==='delivery'?' دقيقة':' دقيقة (تحضير)');

    updateGrand(delCost);

    const btnTxt = document.getElementById('btn-reorder-txt');
    if(btnTxt) btnTxt.textContent = type==='delivery'
        ? '🛵 تأكيد — توصيل للدار'
        : '🏃 تأكيد — سأستلم بنفسي';
}

/* ══ طريقة الدفع ══ */
function setPay(m){
    currentPay = m;
    document.getElementById('inp-pay').value = m;
    ['cash','card','transfer'].forEach(id=>{
        document.getElementById('pb-'+id).classList.toggle('active', id===m);
    });
}

/* ══ حساب المجموع ══ */
function updateGrand(delCost){
    const total = currentFoodTotal + delCost;
    document.getElementById('grand-total').textContent =
        total.toLocaleString('fr-DZ');
}

/* ══ init defaults ══ */
document.addEventListener('DOMContentLoaded',()=>{
    setPay('cash');
    setType('delivery');
    <?php if($reorder_id && $order): ?>
    /* نفعّل الطلب المختار تلقائياً */
    document.getElementById('dp-placeholder').style.display='none';
    document.getElementById('dp-content').classList.add('show');
    <?php endif;?>
});
</script>
</body>
</html>