<?php
session_start();

if(!isset($_SESSION['client_name'])){
    header("Location: register.php"); exit();
}

/* ══ بيانات جاية من cart.php عبر POST ══ */
$items_json  = $_POST['items']         ?? ($_SESSION['pending_items']  ?? '');
$order_type  = $_POST['order_type']    ?? ($_SESSION['pending_type']   ?? 'delivery');

if(empty($items_json)){
    header("Location: cart.php"); exit();
}

/* ══ نحفظ المنطقة من POST في session (cart.php يبعثها كـ selected_zone) ══ */
if(!empty($_POST['selected_zone'])){
    $_SESSION['client_zone'] = $_POST['selected_zone'];
    $_SESSION['pending_zone'] = $_POST['selected_zone'];
}

/* نحفظ في session باش ما تضيعش عند تبديل طريقة الدفع */
$_SESSION['pending_items'] = $items_json;
$_SESSION['pending_type']  = $order_type;

/* ══ حساب المبلغ ══ */
$ZONES = [
    'هيليوبوليس' => ['minutes'=>5,  'price'=>50],
    'بولفار'      => ['minutes'=>7,  'price'=>70],
    '19 جوان'     => ['minutes'=>10, 'price'=>80],
    'باب سوق'     => ['minutes'=>12, 'price'=>100],
    'الجامعة'     => ['minutes'=>15, 'price'=>120],
    'جوردون'      => ['minutes'=>20, 'price'=>150],
];
/* نجيب المنطقة: من POST أولاً، ثم session ══ */
$zone = $_POST['selected_zone'] ?? ($_SESSION['client_zone'] ?? '');
$zoneInfo = $ZONES[$zone] ?? ['minutes'=>10,'price'=>50];
$items        = json_decode($items_json, true) ?: [];
$foodTotal    = array_sum(array_map(fn($i)=>$i['price']*$i['quantity'], $items));
$deliveryCost = $order_type==='pickup' ? 0 : $zoneInfo['price'];
$grandTotal   = $foodTotal + $deliveryCost;
$clientName   = $_SESSION['client_name'];

/* ══ معالجة الدفع والإرسال ══ */
if(isset($_POST['pay_submit'])){
    $method = $_POST['pay_method'] ?? 'cash';

    $conn = new mysqli("localhost","root","","restaurant_db");
    $conn->set_charset("utf8mb4");
    date_default_timezone_set("Africa/Algiers");
    $order_date = date("Y-m-d");
    $order_time = date("H:i:s");
    $status     = "قيد التحضير";

    /* المنطقة الصحيحة من session */
    $fzone     = $_SESSION['client_zone'] ?? $zone;
    $fzoneInfo = $ZONES[$fzone] ?? ['minutes'=>10,'price'=>50];
    $fDelivery = ($order_type==='pickup') ? 0 : (int)$fzoneInfo['price'];
    $fMins     = (int)$fzoneInfo['minutes'];
    $fItems    = json_decode($items_json, true) ?: [];
    $fFood     = array_sum(array_map(fn($i)=>$i['price']*$i['quantity'], $fItems));
    $fTotal    = $fFood + $fDelivery;

    /* نضيف الأعمدة تلقائياً */
    $conn->query("ALTER TABLE orders ADD COLUMN IF NOT EXISTS payment_method VARCHAR(20) DEFAULT 'cash'");
    $conn->query("ALTER TABLE orders ADD COLUMN IF NOT EXISTS zone VARCHAR(100) DEFAULT ''");
    $conn->query("ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_price INT DEFAULT 0");
    $conn->query("ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_mins INT DEFAULT 0");

    $stmt = $conn->prepare(
        "INSERT INTO orders
         (client_name,items,order_date,order_time,status,price,order_type,payment_method,zone,delivery_price,delivery_mins)
         VALUES (?,?,?,?,?,?,?,?,?,?,?)"
    );
    $stmt->bind_param("sssssdsssis",
        $clientName,$items_json,$order_date,$order_time,
        $status,$fTotal,$order_type,$method,
        $fzone,$fDelivery,$fMins
    );
    $stmt->execute();
    $conn->close();

    $_SESSION['last_pay_method'] = $method;
    unset($_SESSION['pending_items'],$_SESSION['pending_type']);

    header("Location: order_status.php"); exit();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>الدفع — Foodies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
<style>
:root{
    --gold:#c9a84c; --gold-lt:#e8c97a; --gold-dk:#8a6a1e;
    --black:#0a0a0a; --dark:#111; --dark2:#1a1a1a; --dark3:#222;
    --white:#f5f0e8; --gray:#888;
    --green:#22c55e; --orange:#f97316; --red:#ef4444; --blue:#3b82f6;
}
*{margin:0;padding:0;box-sizing:border-box;}
body{
    font-family:'Tajawal',sans-serif;
    background:var(--black);
    color:var(--white);
    min-height:100vh;
    direction:rtl;
    cursor:none;
    overflow-x:hidden;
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
.nav-back{
    padding:8px 20px;
    border:1px solid rgba(201,168,76,.3);
    background:transparent;color:rgba(245,240,232,.5);
    font-family:'Tajawal',sans-serif;font-size:12px;letter-spacing:1px;text-transform:uppercase;
    cursor:pointer;transition:.3s;position:relative;overflow:hidden;
}
.nav-back::before{content:'';position:absolute;inset:0;background:rgba(201,168,76,.08);transform:translateX(-100%);transition:.3s;z-index:0;}
.nav-back:hover::before{transform:translateX(0);}
.nav-back:hover{color:var(--gold);border-color:var(--gold);}
.nav-back span{position:relative;z-index:1;}

/* ── page layout ── */
.page{
    max-width:1100px;margin:0 auto;
    padding:50px 24px 80px;
    display:grid;
    grid-template-columns:1fr 400px;
    gap:2px;
    align-items:start;
}
@media(max-width:900px){.page{grid-template-columns:1fr;}}

/* ══════════ LEFT — payment methods ══════════ */
.pay-panel{background:var(--dark);padding:40px;}

.pay-eyebrow{
    font-size:10px;letter-spacing:4px;text-transform:uppercase;
    color:var(--gold);opacity:.6;margin-bottom:12px;
}
.pay-title{
    font-family:'Playfair Display',serif;
    font-size:34px;font-weight:700;margin-bottom:6px;
}
.pay-title em{color:var(--gold);font-style:italic;}
.pay-sub{font-size:12px;letter-spacing:2px;text-transform:uppercase;color:rgba(245,240,232,.2);margin-bottom:36px;}

/* steps indicator */
.steps-row{display:flex;align-items:center;gap:0;margin-bottom:40px;}
.step-item{display:flex;align-items:center;gap:8px;}
.step-num{
    width:28px;height:28px;border-radius:50%;
    display:flex;align-items:center;justify-content:center;
    font-size:11px;font-weight:700;
}
.step-num.done{background:rgba(34,197,94,.15);color:var(--green);border:1px solid rgba(34,197,94,.3);}
.step-num.active{background:rgba(201,168,76,.15);color:var(--gold);border:1px solid rgba(201,168,76,.4);}
.step-num.idle{background:rgba(255,255,255,.04);color:rgba(245,240,232,.2);border:1px solid rgba(255,255,255,.06);}
.step-lbl{font-size:11px;letter-spacing:1px;color:rgba(245,240,232,.35);}
.step-lbl.active{color:var(--gold);}
.step-lbl.done{color:var(--green);}
.step-sep{flex:1;height:1px;background:rgba(255,255,255,.06);margin:0 10px;}

/* method cards */
.methods-grid{display:flex;flex-direction:column;gap:12px;margin-bottom:36px;}

.method-card{
    position:relative;
    border:1px solid rgba(255,255,255,.07);
    background:rgba(255,255,255,.02);
    padding:20px 22px;
    cursor:pointer;
    transition:.35s;
    overflow:hidden;
}
.method-card::before{
    content:'';position:absolute;top:0;right:0;left:0;height:2px;
    background:linear-gradient(90deg,transparent,var(--gold),transparent);
    transform:scaleX(0);transition:.4s;
}
.method-card:hover{background:rgba(255,255,255,.04);border-color:rgba(201,168,76,.2);}
.method-card:hover::before{transform:scaleX(1);}
.method-card.selected{
    border-color:rgba(201,168,76,.5);
    background:rgba(201,168,76,.06);
    box-shadow:inset 0 0 0 1px rgba(201,168,76,.2);
}
.method-card.selected::before{transform:scaleX(1);}

/* radio hidden */
.method-card input[type=radio]{display:none;}

.method-top{display:flex;align-items:center;gap:16px;}
.method-icon-wrap{
    width:52px;height:52px;
    border:1px solid rgba(201,168,76,.2);
    display:flex;align-items:center;justify-content:center;
    flex-shrink:0;transition:.3s;
    position:relative;
}
.method-card.selected .method-icon-wrap{border-color:var(--gold);}
.method-icon{font-size:24px;}
.method-info{flex:1;}
.method-name{font-size:17px;font-weight:700;margin-bottom:3px;}
.method-desc{font-size:12px;color:rgba(245,240,232,.3);line-height:1.5;}

/* check mark */
.method-check{
    width:22px;height:22px;border-radius:50%;
    border:1px solid rgba(255,255,255,.1);
    display:flex;align-items:center;justify-content:center;
    transition:.3s;flex-shrink:0;
}
.method-card.selected .method-check{
    background:var(--gold);border-color:var(--gold);
}
.check-inner{
    width:8px;height:8px;border-radius:50%;
    background:var(--black);
    opacity:0;transition:.2s;
}
.method-card.selected .check-inner{opacity:1;}

/* card number input */
.card-fields{
    margin-top:16px;padding-top:16px;
    border-top:1px solid rgba(255,255,255,.05);
    display:none;
    flex-direction:column;gap:10px;
    animation:slideDown .3s ease;
}
.card-fields.show{display:flex;}
@keyframes slideDown{from{opacity:0;transform:translateY(-8px);}to{opacity:1;transform:translateY(0);}}

.field-row{display:grid;grid-template-columns:1fr 1fr;gap:10px;}
.field-lbl{font-size:9px;letter-spacing:2px;text-transform:uppercase;color:rgba(201,168,76,.5);margin-bottom:6px;}
.field-inp{
    width:100%;padding:12px 14px;
    background:rgba(255,255,255,.03);
    border:1px solid rgba(201,168,76,.15);
    color:var(--white);
    font-family:'Tajawal',sans-serif;font-size:14px;
    outline:none;transition:.3s;
    letter-spacing:.5px;
}
.field-inp:focus{border-color:var(--gold);background:rgba(201,168,76,.05);}
.field-inp::placeholder{color:rgba(245,240,232,.15);}

/* card brands */
.card-brands{display:flex;gap:8px;margin-bottom:12px;}
.brand-pill{
    padding:4px 12px;font-size:10px;letter-spacing:1px;
    border:1px solid rgba(255,255,255,.1);color:rgba(245,240,232,.3);
    transition:.3s;cursor:pointer;
}
.brand-pill.active{border-color:var(--gold);color:var(--gold);}

/* RIB field */
.rib-field{
    margin-top:16px;padding-top:16px;
    border-top:1px solid rgba(255,255,255,.05);
    display:none;
    animation:slideDown .3s ease;
}
.rib-field.show{display:block;}
.rib-info{
    background:rgba(59,130,246,.06);
    border:1px solid rgba(59,130,246,.2);
    padding:14px 16px;
    margin-bottom:14px;
    font-size:12px;color:rgba(59,130,246,.8);
    line-height:1.8;
}
.rib-info b{color:#60a5fa;}
.rib-proof{
    width:100%;padding:12px 14px;
    background:rgba(255,255,255,.03);
    border:1px solid rgba(201,168,76,.15);
    color:var(--white);font-family:'Tajawal',sans-serif;font-size:13px;
    outline:none;transition:.3s;
}
.rib-proof:focus{border-color:var(--gold);}
.rib-proof::placeholder{color:rgba(245,240,232,.15);}

/* cash info */
.cash-info{
    margin-top:16px;padding-top:16px;
    border-top:1px solid rgba(255,255,255,.05);
    display:none;
}
.cash-info.show{display:block;}
.cash-badge{
    display:inline-flex;align-items:center;gap:8px;
    padding:10px 18px;
    background:rgba(34,197,94,.07);
    border:1px solid rgba(34,197,94,.25);
    font-size:13px;color:rgba(34,197,94,.9);
}

/* submit button */
.btn-pay{
    width:100%;padding:17px;
    background:transparent;
    border:1px solid rgba(201,168,76,.5);
    color:var(--white);
    font-family:'Tajawal',sans-serif;
    font-size:16px;font-weight:800;letter-spacing:2px;text-transform:uppercase;
    cursor:pointer;transition:.5s;
    position:relative;overflow:hidden;
}
.btn-pay::before{
    content:'';position:absolute;inset:0;
    background:linear-gradient(135deg,var(--gold) 0%,var(--gold-lt) 100%);
    transform:translateX(-100%);transition:.5s;z-index:0;
}
.btn-pay:hover::before{transform:translateX(0);}
.btn-pay:hover{color:var(--black);}
.btn-pay span{position:relative;z-index:1;}

.secure-note{
    display:flex;align-items:center;justify-content:center;gap:8px;
    margin-top:14px;font-size:11px;color:rgba(245,240,232,.2);
    letter-spacing:1px;
}

/* ══════════ RIGHT — order summary ══════════ */
.summary-panel{
    background:var(--dark2);
    border:1px solid rgba(201,168,76,.1);
    position:sticky;top:80px;
}

.sum-head{
    padding:24px 24px 20px;
    border-bottom:1px solid rgba(201,168,76,.08);
    background:rgba(255,255,255,.02);
}
.sum-title{
    font-family:'Playfair Display',serif;
    font-size:20px;color:var(--white);margin-bottom:4px;
}
.sum-title em{color:var(--gold);font-style:italic;}
.sum-sub{font-size:10px;letter-spacing:2px;text-transform:uppercase;color:rgba(245,240,232,.25);}

/* items list */
.sum-items{padding:20px 24px;border-bottom:1px solid rgba(255,255,255,.04);}
.sum-item{
    display:flex;justify-content:space-between;align-items:center;
    padding:9px 0;
    border-bottom:1px solid rgba(255,255,255,.03);
    font-size:13px;
}
.sum-item:last-child{border-bottom:none;}
.si-name{color:rgba(245,240,232,.65);}
.si-qty{
    font-size:10px;padding:2px 8px;
    background:rgba(201,168,76,.08);color:var(--gold);
    border:1px solid rgba(201,168,76,.15);
    margin-right:8px;
}
.si-price{color:var(--gold);font-weight:600;}

/* totals */
.sum-totals{padding:16px 24px;}
.tot-row{
    display:flex;justify-content:space-between;
    padding:8px 0;font-size:13px;
    border-bottom:1px solid rgba(255,255,255,.03);
}
.tot-row:last-child{border-bottom:none;}
.tot-lbl{color:rgba(245,240,232,.4);}
.tot-val{font-weight:600;}
.tot-del{color:var(--orange);}
.tot-free{color:var(--green);}
.grand-row{
    display:flex;justify-content:space-between;align-items:center;
    padding:16px 24px;
    border-top:1px solid rgba(201,168,76,.15);
    background:rgba(201,168,76,.04);
}
.grand-lbl{font-size:13px;color:rgba(245,240,232,.5);letter-spacing:1px;}
.grand-val{
    font-family:'Playfair Display',serif;
    font-size:28px;font-weight:700;color:var(--gold);
}
.grand-val small{font-family:'Tajawal',sans-serif;font-size:12px;color:rgba(245,240,232,.3);margin-right:3px;}

/* delivery info */
.del-info{
    padding:14px 24px;
    border-top:1px solid rgba(255,255,255,.03);
    font-size:12px;color:rgba(245,240,232,.3);
    display:flex;flex-direction:column;gap:5px;
}
.del-info span{display:flex;align-items:center;gap:8px;}

/* type badge */
.type-row{padding:14px 24px;border-top:1px solid rgba(255,255,255,.04);}
.type-badge-big{
    display:flex;align-items:center;gap:10px;
    padding:12px 16px;
    border:1px solid;font-size:13px;font-weight:700;
}
.tbig-delivery{background:rgba(249,115,22,.08);color:#f97316;border-color:rgba(249,115,22,.3);}
.tbig-pickup  {background:rgba(34,197,94,.07);color:var(--green);border-color:rgba(34,197,94,.3);}

/* ornament divider */
.orn{display:flex;align-items:center;gap:14px;opacity:.12;margin:30px 0 24px;}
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
    .pay-panel{padding:28px 20px;}
    .page{padding:30px 16px 60px;}
    .footer{padding:18px;flex-direction:column;gap:8px;text-align:center;}
    .field-row{grid-template-columns:1fr;}
}
</style>
</head>
<body>

<div class="cr"  id="cr"></div>
<div class="cr-ring" id="crr"></div>

<!-- Navbar -->
<nav class="navbar">
    <a href="index.html" class="logo">🍽️ <span>Foodies</span></a>
    <button class="nav-back" onclick="history.back()"><span>← رجوع للسلة</span></button>
</nav>

<!-- Page -->
<form method="POST" action="payment.php" id="payForm">
<input type="hidden" name="pay_submit" value="1">
<input type="hidden" name="items"      value="<?php echo htmlspecialchars($items_json);?>">
<input type="hidden" name="order_type" value="<?php echo htmlspecialchars($order_type);?>">
<input type="hidden" name="pay_method" id="pay_method_input" value="cash">

<div class="page">

    <!-- ═══ LEFT: Payment ═══ -->
    <div class="pay-panel">

        <div class="pay-eyebrow">الخطوة الأخيرة</div>
        <div class="pay-title">اختر <em>طريقة</em> الدفع</div>
        <div class="pay-sub">آمن ✦ سريع ✦ مضمون</div>

        <!-- Steps -->
        <div class="steps-row">
            <div class="step-item">
                <div class="step-num done">✓</div>
                <div class="step-lbl done">السلة</div>
            </div>
            <div class="step-sep"></div>
            <div class="step-item">
                <div class="step-num done">✓</div>
                <div class="step-lbl done">التوصيل</div>
            </div>
            <div class="step-sep"></div>
            <div class="step-item">
                <div class="step-num active">3</div>
                <div class="step-lbl active">الدفع</div>
            </div>
            <div class="step-sep"></div>
            <div class="step-item">
                <div class="step-num idle">4</div>
                <div class="step-lbl">التأكيد</div>
            </div>
        </div>

        <!-- Methods -->
        <div class="methods-grid">

            <!-- ── بطاقة بنكية ── -->
            <div class="method-card" id="mc-card" onclick="selectMethod('card')">
                <input type="radio" name="_m" value="card">
                <div class="method-top">
                    <div class="method-icon-wrap">
                        <span class="method-icon">💳</span>
                    </div>
                    <div class="method-info">
                        <div class="method-name">بطاقة بنكية</div>
                        <div class="method-desc">Visa · Mastercard · CIB · Baridimob</div>
                    </div>
                    <div class="method-check"><div class="check-inner"></div></div>
                </div>

                <!-- Card fields -->
                <div class="card-fields" id="card-fields">
                    <div class="card-brands">
                        <div class="brand-pill active" onclick="event.stopPropagation()">VISA</div>
                        <div class="brand-pill"        onclick="event.stopPropagation()">MC</div>
                        <div class="brand-pill"        onclick="event.stopPropagation()">CIB</div>
                        <div class="brand-pill"        onclick="event.stopPropagation()">Baridimob</div>
                    </div>
                    <div>
                        <div class="field-lbl">رقم البطاقة</div>
                        <input type="text" class="field-inp" id="cardNum"
                               placeholder="0000  0000  0000  0000"
                               maxlength="19" oninput="formatCard(this)"
                               onclick="event.stopPropagation()">
                    </div>
                    <div class="field-row">
                        <div>
                            <div class="field-lbl">تاريخ الانتهاء</div>
                            <input type="text" class="field-inp" placeholder="MM / YY"
                                   maxlength="7" oninput="formatExp(this)"
                                   onclick="event.stopPropagation()">
                        </div>
                        <div>
                            <div class="field-lbl">CVV</div>
                            <input type="text" class="field-inp" placeholder="• • •"
                                   maxlength="3" onclick="event.stopPropagation()">
                        </div>
                    </div>
                    <div>
                        <div class="field-lbl">اسم حامل البطاقة</div>
                        <input type="text" class="field-inp"
                               placeholder="<?php echo htmlspecialchars($clientName);?>"
                               onclick="event.stopPropagation()">
                    </div>
                </div>
            </div>

            <!-- ── تحويل بنكي ── -->
            <div class="method-card" id="mc-transfer" onclick="selectMethod('transfer')">
                <input type="radio" name="_m" value="transfer">
                <div class="method-top">
                    <div class="method-icon-wrap">
                        <span class="method-icon">🏦</span>
                    </div>
                    <div class="method-info">
                        <div class="method-name">تحويل بنكي</div>
                        <div class="method-desc">CCP · Baridi · تحويل مباشر</div>
                    </div>
                    <div class="method-check"><div class="check-inner"></div></div>
                </div>

                <div class="rib-field" id="rib-field">
                    <div class="rib-info">
                        <b>RIB:</b> 00799999 00012345678900 67<br>
                        <b>CCP:</b> 1234567 — Clé 89<br>
                        <b>البريد:</b> 1234 5678 9012 3456 789<br>
                        <small style="color:rgba(59,130,246,.5);">حوّل المبلغ وأرسل رقم الإيصال أدناه</small>
                    </div>
                    <div class="field-lbl">رقم الإيصال / الحوالة</div>
                    <input type="text" class="rib-proof" name="transfer_ref"
                           placeholder="أدخل رقم الإيصال بعد التحويل"
                           onclick="event.stopPropagation()">
                </div>
            </div>

            <!-- ── عند التسليم ── -->
            <div class="method-card selected" id="mc-cash" onclick="selectMethod('cash')">
                <input type="radio" name="_m" value="cash" checked>
                <div class="method-top">
                    <div class="method-icon-wrap">
                        <span class="method-icon">💵</span>
                    </div>
                    <div class="method-info">
                        <div class="method-name">الدفع عند التسليم</div>
                        <div class="method-desc">ادفع كاش عند وصول الطلب — بدون رسوم إضافية</div>
                    </div>
                    <div class="method-check"><div class="check-inner"></div></div>
                </div>

                <div class="cash-info show" id="cash-info">
                    <div class="cash-badge">
                        ✅ لا توجد أي رسوم إضافية — ادفع فقط عند الاستلام
                    </div>
                </div>
            </div>

        </div><!-- /methods-grid -->

        <div class="orn"><div class="orn-line"></div><div class="orn-icon">✦</div><div class="orn-line"></div></div>

        <button type="submit" class="btn-pay" id="btnPay">
            <span id="btnPayTxt">💵 تأكيد الطلب — الدفع عند التسليم</span>
        </button>

        <div class="secure-note">🔒 معاملاتك آمنة ومشفّرة</div>

    </div><!-- /pay-panel -->

    <!-- ═══ RIGHT: Summary ═══ -->
    <div class="summary-panel">

        <div class="sum-head">
            <div class="sum-title">ملخص <em>الطلب</em></div>
            <div class="sum-sub"><?php echo count($items);?> صنف · <?php echo htmlspecialchars($clientName);?></div>
        </div>

        <!-- Type badge -->
        <div class="type-row">
            <?php if($order_type==='pickup'): ?>
            <div class="type-badge-big tbig-pickup">
                🏃 استلام شخصي من المطعم — مجاناً
            </div>
            <?php else: ?>
            <div class="type-badge-big tbig-delivery">
                🛵 توصيل للدار
                <?php if($zone): ?> — <?php echo htmlspecialchars($zone);?><?php endif;?>
            </div>
            <?php endif;?>
        </div>

        <!-- Items -->
        <div class="sum-items">
            <?php foreach($items as $it): ?>
            <div class="sum-item">
                <div>
                    <span class="si-qty">×<?php echo $it['quantity'];?></span>
                    <span class="si-name"><?php echo htmlspecialchars($it['name']);?></span>
                </div>
                <span class="si-price"><?php echo number_format($it['price']*$it['quantity']);?> DA</span>
            </div>
            <?php endforeach;?>
        </div>

        <!-- Totals -->
        <div class="sum-totals">
            <div class="tot-row">
                <span class="tot-lbl">سعر الأكلات</span>
                <span class="tot-val"><?php echo number_format($foodTotal);?> DA</span>
            </div>
            <div class="tot-row">
                <span class="tot-lbl">التوصيل</span>
                <?php if($order_type==='pickup'): ?>
                <span class="tot-val tot-free">مجاناً 🎁</span>
                <?php else: ?>
                <span class="tot-val tot-del"><?php echo number_format($deliveryCost);?> DA</span>
                <?php endif;?>
            </div>
        </div>

        <div class="grand-row">
            <span class="grand-lbl">المجموع الكلي</span>
            <span class="grand-val"><small>DA</small><?php echo number_format($grandTotal);?></span>
        </div>

        <!-- Delivery ETA -->
        <?php if($order_type!=='pickup'): ?>
        <div class="del-info">
            <span>📍 المنطقة: <b style="color:var(--gold);"><?php echo htmlspecialchars($zone?:'—');?></b></span>
            <span>⏱ وقت التوصيل المتوقع: <b style="color:var(--gold);"><?php echo $zoneInfo['minutes'];?> دقيقة</b></span>
        </div>
        <?php else: ?>
        <div class="del-info">
            <span>🏠 الاستلام من المطعم مباشرة</span>
            <span>⏱ جاهز خلال ~<?php echo $zoneInfo['minutes'];?> دقيقة</span>
        </div>
        <?php endif;?>

    </div><!-- /summary-panel -->

</div><!-- /page -->
</form>

<!-- Footer -->
<footer class="footer">
    <div class="footer-logo">🍽️ Foodies</div>
    <div class="footer-copy">© 2025 Foodies Restaurant — قالمة، الجزائر</div>
</footer>

<script>
/* ── cursor ── */
const cr=document.getElementById('cr'),crr=document.getElementById('crr');
document.addEventListener('mousemove',e=>{
    cr.style.left=e.clientX-5+'px'; cr.style.top=e.clientY-5+'px';
    crr.style.left=e.clientX-15+'px'; crr.style.top=e.clientY-15+'px';
});
document.querySelectorAll('a,button,.method-card').forEach(el=>{
    el.addEventListener('mouseenter',()=>{cr.style.transform='scale(2)';crr.style.transform='scale(1.5)';});
    el.addEventListener('mouseleave',()=>{cr.style.transform='scale(1)';crr.style.transform='scale(1)';});
});

/* ── Method selection ── */
let currentMethod = 'cash';
const btnTxt = document.getElementById('btnPayTxt');
const methodLabels = {
    card:     '💳 تأكيد الطلب — الدفع بالبطاقة',
    transfer: '🏦 تأكيد الطلب — دفعت بالتحويل',
    cash:     '💵 تأكيد الطلب — الدفع عند التسليم'
};

function selectMethod(m){
    currentMethod = m;
    document.getElementById('pay_method_input').value = m;

    /* reset all */
    ['card','transfer','cash'].forEach(id=>{
        document.getElementById('mc-'+id).classList.remove('selected');
    });
    /* hide all extras */
    document.getElementById('card-fields').classList.remove('show');
    document.getElementById('rib-field').classList.remove('show');
    document.getElementById('cash-info').classList.remove('show');

    /* activate chosen */
    document.getElementById('mc-'+m).classList.add('selected');
    if(m==='card')     document.getElementById('card-fields').classList.add('show');
    if(m==='transfer') document.getElementById('rib-field').classList.add('show');
    if(m==='cash')     document.getElementById('cash-info').classList.add('show');

    btnTxt.textContent = methodLabels[m];
}

/* ── Card number formatting ── */
function formatCard(el){
    let v = el.value.replace(/\D/g,'').substring(0,16);
    el.value = v.replace(/(.{4})/g,'$1  ').trim();
}
function formatExp(el){
    let v = el.value.replace(/\D/g,'');
    if(v.length>=2) v = v.substring(0,2)+' / '+v.substring(2,4);
    el.value = v;
}

/* ── Brand pill toggle ── */
document.querySelectorAll('.brand-pill').forEach(p=>{
    p.addEventListener('click',function(e){
        e.stopPropagation();
        document.querySelectorAll('.brand-pill').forEach(x=>x.classList.remove('active'));
        this.classList.add('active');
    });
});

/* ── Form validation ── */
document.getElementById('payForm').addEventListener('submit',function(e){
    if(currentMethod==='card'){
        const num = document.getElementById('cardNum').value.replace(/\s/g,'');
        if(num.length < 16){
            e.preventDefault();
            alert('أدخل رقم البطاقة كاملاً (16 رقم)');
            return;
        }
    }
    /* payment_method already set via hidden input */
});
</script>
</body>
</html>