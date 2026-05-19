<?php
session_start();

if(!isset($_SESSION['client_name'])){
    die("الزبون غير معرف! يجب تسجيل الدخول أولاً");
}

$client_name = $_SESSION['client_name'];

$conn = new mysqli("localhost", "root", "", "restaurant_db");
if($conn->connect_error) die("فشل الاتصال: " . $conn->connect_error);

$items_json = $_POST['items'] ?? '';
if(empty($items_json)) die("السلة فارغة أو غير صالحة");

date_default_timezone_set("Africa/Algiers");
$order_date = date("Y-m-d");
$order_time = date("H:i:s");
$status = "قيد التحضير";

$items = json_decode($items_json, true);
$totalPrice = 0;
foreach($items as $item){
    $totalPrice += $item['price'] * $item['quantity'];
}

/* نوع الطلب */
$order_type = $_POST['order_type'] ?? 'delivery';
$order_type = in_array($order_type, ['delivery','pickup']) ? $order_type : 'delivery';

$ZONES = [
    'هيليوبوليس' => ['minutes'=>5,  'price'=>50 ],
    'بولفار'      => ['minutes'=>7,  'price'=>70 ],
    '19 جوان'     => ['minutes'=>10, 'price'=>80 ],
    'باب سوق'     => ['minutes'=>12, 'price'=>100],
    'الجامعة'     => ['minutes'=>15, 'price'=>120],
    'جوردون'      => ['minutes'=>20, 'price'=>150],
];

/* المنطقة من POST (يختارها الزبون في السلة) */
$zone = $conn->real_escape_string($_POST['selected_zone'] ?? '');

/* نحفظها في الجلسة باش تتوفر في باقي الصفحات */
$_SESSION['client_zone'] = $zone;

if($order_type === 'pickup'){
    $deliveryCost = 0;
    $deliveryTime = isset($ZONES[$zone]) ? $ZONES[$zone]['minutes'] : 10;
} elseif(isset($ZONES[$zone])){
    $deliveryCost = $ZONES[$zone]['price'];
    $deliveryTime = $ZONES[$zone]['minutes'];
} else {
    $deliveryCost = 50;
    $deliveryTime = 10;
}

$totalPrice += $deliveryCost;

$stmt = $conn->prepare("INSERT INTO orders (client_name, items, order_date, order_time, status, price, order_type) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssssds", $client_name, $items_json, $order_date, $order_time, $status, $totalPrice, $order_type);
$stmt->execute();
$stmt->close();

/* وقت الوصول المتوقع */
$timeParts = explode(":", $order_time);
$hour = (int)$timeParts[0];
$minute = (int)$timeParts[1] + $deliveryTime;
if($minute >= 60){ $hour += floor($minute/60); $minute = $minute % 60; if($hour >= 24) $hour -= 24; }
$expectedTime = sprintf("%02d:%02d", $hour, $minute);

$conn->close();

$foodOnly = $totalPrice - $deliveryCost;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>تأكيد الطلب — Foodies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>
:root{--gold:#c9a84c;--black:#0a0a0a;--dark:#111111;--dark2:#1a1a1a;--white:#f5f0e8;--gray:#888;}
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Tajawal',sans-serif;background:var(--black);color:var(--white);min-height:100vh;padding:40px 20px 80px;}

.page{max-width:660px;margin:0 auto;}

.success-banner{text-align:center;padding:50px 20px 40px;}
.success-icon{font-size:56px;margin-bottom:16px;}
.success-title{font-family:'Playfair Display',serif;font-size:36px;font-weight:700;color:var(--white);margin-bottom:8px;}
.success-title em{color:var(--gold);font-style:italic;}
.success-sub{font-size:12px;letter-spacing:3px;text-transform:uppercase;color:rgba(245,240,232,.3);}

.divider{display:flex;align-items:center;gap:16px;margin:0 0 28px;opacity:.15;}
.div-line{flex:1;height:1px;background:var(--gold);}
.div-icon{color:var(--gold);font-size:13px;}

.receipt{background:var(--dark);border:1px solid rgba(201,168,76,.12);overflow:hidden;margin-bottom:2px;}
.receipt-head{padding:16px 22px;border-bottom:1px solid rgba(201,168,76,.08);display:flex;justify-content:space-between;align-items:center;}
.receipt-label{font-size:9px;letter-spacing:3px;text-transform:uppercase;color:rgba(245,240,232,.25);}
.receipt-val{font-family:'Playfair Display',serif;font-size:16px;color:var(--gold);}

.r-row{display:flex;justify-content:space-between;align-items:center;padding:13px 22px;border-bottom:1px solid rgba(255,255,255,.03);font-size:13px;}
.r-row:last-child{border-bottom:none;}
.r-lbl{color:rgba(245,240,232,.4);}
.r-val{font-weight:600;color:var(--white);}
.r-val.gold{color:var(--gold);}
.r-val.green{color:#22c55e;}
.r-val.orange{color:#f97316;}
.r-val.red{color:#ef4444;}
.r-val.blue{color:#3b82f6;}
.r-total .r-lbl{font-size:15px;font-weight:700;color:var(--white);}
.r-total .r-val{font-family:'Playfair Display',serif;font-size:22px;color:var(--gold);}

.items-block{padding:14px 22px;background:rgba(255,255,255,.01);}
.items-title{font-size:9px;letter-spacing:3px;text-transform:uppercase;color:rgba(245,240,232,.2);margin-bottom:10px;}
.item-line{display:flex;justify-content:space-between;font-size:13px;padding:5px 0;border-bottom:1px solid rgba(255,255,255,.03);}
.item-line:last-child{border-bottom:none;}
.item-line span{color:rgba(245,240,232,.55);}
.item-line b{color:var(--gold);}

.status-track{display:flex;align-items:center;padding:20px 22px;gap:0;background:rgba(255,255,255,.01);border-top:1px solid rgba(201,168,76,.06);}
.st-step{display:flex;flex-direction:column;align-items:center;flex:1;}
.st-circle{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:14px;border:1px solid rgba(201,168,76,.2);background:rgba(201,168,76,.06);color:rgba(245,240,232,.3);}
.st-circle.active{background:rgba(201,168,76,.15);border-color:var(--gold);color:var(--gold);}
.st-lbl{font-size:9px;letter-spacing:1px;text-transform:uppercase;color:rgba(245,240,232,.2);margin-top:5px;text-align:center;}
.st-lbl.active{color:var(--gold);}
.st-line{flex:1;height:1px;background:rgba(201,168,76,.1);margin-bottom:22px;}

.btn-row{display:grid;grid-template-columns:1fr 1fr;gap:1px;margin-top:2px;}
.action-btn{padding:15px;background:transparent;border:1px solid rgba(201,168,76,.25);color:rgba(245,240,232,.5);font-family:'Tajawal',sans-serif;font-size:13px;font-weight:600;letter-spacing:1px;cursor:pointer;transition:.4s;position:relative;overflow:hidden;text-align:center;text-decoration:none;display:flex;align-items:center;justify-content:center;}
.action-btn::before{content:'';position:absolute;inset:0;background:var(--gold);transform:translateX(-100%);transition:.4s;z-index:0;}
.action-btn:hover::before{transform:translateX(0);}
.action-btn:hover{color:var(--black);}
.action-btn span{position:relative;z-index:1;}
</style>
</head>
<body>
<div class="page">

<div class="success-banner">
    <div class="success-icon"><?php echo $order_type==='pickup'?'🏃':'🛵';?></div>
    <div class="success-title">تم <em>تأكيد</em> الطلب</div>
    <div class="success-sub"><?php echo $order_type==='pickup'?'استلام شخصي من المطعم':'توصيل للبيت';?></div>
</div>

<div class="divider"><div class="div-line"></div><div class="div-icon">✦</div><div class="div-line"></div></div>

<!-- Receipt -->
<div class="receipt">
    <div class="receipt-head">
        <span class="receipt-label">ملخص الطلب</span>
        <span class="receipt-val"><?php echo $order_date;?></span>
    </div>

    <div class="r-row"><span class="r-lbl">الزبون</span><span class="r-val"><?php echo htmlspecialchars($client_name);?></span></div>

    <div class="r-row">
        <span class="r-lbl">نوع الطلب</span>
        <span class="r-val <?php echo $order_type==='pickup'?'green':'orange';?>">
            <?php echo $order_type==='pickup'?'🏃 استلام شخصي':'🛵 توصيل للبيت';?>
        </span>
    </div>

    <?php if($order_type==='delivery' && $zone): ?>
    <div class="r-row"><span class="r-lbl">المنطقة</span><span class="r-val gold">📍 <?php echo htmlspecialchars($zone);?></span></div>
    <?php endif;?>

    <div class="items-block">
        <div class="items-title">الأصناف المطلوبة</div>
        <?php foreach($items as $item): ?>
        <div class="item-line">
            <span><?php echo htmlspecialchars($item['name']);?> <b>×<?php echo $item['quantity'];?></b></span>
            <b><?php echo number_format($item['price']*$item['quantity']);?> DA</b>
        </div>
        <?php endforeach;?>
    </div>

    <div class="r-row"><span class="r-lbl">سعر الأكلات</span><span class="r-val"><?php echo number_format($foodOnly);?> DA</span></div>

    <?php if($order_type==='delivery'): ?>
    <div class="r-row">
        <span class="r-lbl">حق التوصيل<?php echo $zone?' — '.htmlspecialchars($zone):'';?></span>
        <span class="r-val orange"><?php echo number_format($deliveryCost);?> DA</span>
    </div>
    <?php else: ?>
    <div class="r-row"><span class="r-lbl">التوصيل</span><span class="r-val green">مجاناً 🎁</span></div>
    <?php endif;?>

    <div class="r-row r-total">
        <span class="r-lbl">المجموع الكلي</span>
        <span class="r-val gold"><?php echo number_format($totalPrice);?> DA</span>
    </div>

    <div class="r-row">
        <span class="r-lbl">الوقت المتوقع</span>
        <span class="r-val blue">🕐 <?php echo $expectedTime;?></span>
    </div>

    <!-- Status tracker -->
    <div class="status-track">
        <div class="st-step">
            <div class="st-circle active">✅</div>
            <div class="st-lbl active">الطلب</div>
        </div>
        <div class="st-line"></div>
        <div class="st-step">
            <div class="st-circle">👨‍🍳</div>
            <div class="st-lbl">التحضير</div>
        </div>
        <div class="st-line"></div>
        <div class="st-step">
            <div class="st-circle"><?php echo $order_type==='pickup'?'🏃':'🚗';?></div>
            <div class="st-lbl"><?php echo $order_type==='pickup'?'الاستلام':'التوصيل';?></div>
        </div>
        <div class="st-line"></div>
        <div class="st-step">
            <div class="st-circle">🎉</div>
            <div class="st-lbl">تم</div>
        </div>
    </div>
</div>

<div class="btn-row">
    <a href="order_status.php" class="action-btn"><span>📍 تتبع الطلب</span></a>
    <a href="menu.php" class="action-btn"><span>🍽️ طلب جديد</span></a>
</div>

</div>
<script>localStorage.removeItem('restaurantCart');</script>
</body>
</html>