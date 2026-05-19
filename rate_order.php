<?php
session_start();

$clientName = $_SESSION['client_name'] ?? null;

if (!$clientName) {
    echo "<p style='text-align:center;color:red;'>يجب تسجيل الدخول أولاً</p>";
    exit();
}

$conn = new mysqli("localhost", "root", "", "restaurant_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$stmt = $conn->prepare("SELECT * FROM orders WHERE client_name=? ORDER BY id DESC LIMIT 1");
$stmt->bind_param("s", $clientName);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();
$conn->close();

$statusStep = 0;
if($order){
    if($order['status'] == 'قيد التحضير')     $statusStep = 1;
    if($order['status'] == 'جاهز للتوصيل')   $statusStep = 2;
    if($order['status'] == 'تم التوصيل')      $statusStep = 3;
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>حالة الطلب - Foodies</title>
<style>
body { font-family:Arial; background:#0f172a; color:white; padding:40px; }
h1 { text-align:center; color:#ffeb3b; margin-bottom:30px; }

/* خط التقدم */
.progress-bar {
    display:flex;
    justify-content:center;
    align-items:center;
    margin:30px auto;
    max-width:700px;
    position:relative;
}
.step {
    display:flex;
    flex-direction:column;
    align-items:center;
    z-index:1;
}
.step-circle {
    width:55px;
    height:55px;
    border-radius:50%;
    background:#1a202c;
    border:3px solid #334155;
    display:flex;
    justify-content:center;
    align-items:center;
    font-size:22px;
    transition:0.4s;
}
.step-circle.active {
    background:#f97316;
    border-color:#f97316;
    box-shadow:0 0 15px rgba(249,115,22,0.6);
}
.step-circle.done {
    background:#22c55e;
    border-color:#22c55e;
}
.step-label {
    font-size:12px;
    margin-top:8px;
    color:#94a3b8;
    text-align:center;
    max-width:80px;
}
.step-label.active { color:#f97316; font-weight:bold; }
.step-label.done   { color:#22c55e; }

.connector {
    flex:1;
    height:4px;
    background:#334155;
    margin:0 5px;
    margin-bottom:28px;
    transition:0.4s;
}
.connector.done { background:#22c55e; }

/* تفاصيل الطلب */
.order-card {
    max-width:700px;
    margin:20px auto;
    background:#0f1a2b;
    border:2px solid #ffeb00;
    border-radius:15px;
    padding:25px;
}
.order-row {
    display:flex;
    justify-content:space-between;
    padding:10px 0;
    border-bottom:1px solid #1e293b;
    font-size:14px;
}
.order-row:last-child { border-bottom:none; }
.label { color:#94a3b8; }
.value { font-weight:bold; color:#ffd86b; }
.value.green { color:#22c55e; }
.value.orange { color:#f97316; }

/* بادج الحالة */
.status-badge {
    display:inline-block;
    padding:5px 14px;
    border-radius:20px;
    font-size:13px;
    font-weight:bold;
}
.badge-prep     { background:#f97316; }
.badge-ready    { background:#3b82f6; }
.badge-delivered{ background:#22c55e; }

/* تحديث تلقائي */
.refresh-info {
    text-align:center;
    font-size:12px;
    color:#64748b;
    margin-top:15px;
}
.countdown { color:#f97316; font-weight:bold; }

/* أزرار */
.btn-row { text-align:center; margin-top:25px; display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
.btn { padding:10px 20px; border:none; border-radius:8px; cursor:pointer; font-weight:bold; transition:0.3s; }
.btn-orange { background:#f97316; color:white; }
.btn-orange:hover { background:#ea580c; }
.btn-blue   { background:#3b82f6; color:white; }
.btn-blue:hover   { background:#2563eb; }
.btn-print  { background:#475569; color:white; }
.btn-print:hover  { background:#334155; }

/* تقييم */
.rating-section {
    max-width:700px;
    margin:20px auto;
    background:#0f1a2b;
    border:2px solid #334155;
    border-radius:15px;
    padding:20px;
    text-align:center;
    display:<?php echo ($statusStep==3 && (!$order['rating'])) ? 'block' : 'none'; ?>;
}
.rating-section h3 { color:#ffeb3b; margin-bottom:15px; }
.stars { font-size:36px; cursor:pointer; }
.stars span { color:#334155; transition:0.2s; }
.stars span:hover,
.stars span.selected { color:#facc15; }
textarea.review-input {
    width:100%;
    margin-top:10px;
    padding:10px;
    background:#1a202c;
    border:1px solid #334155;
    color:white;
    border-radius:8px;
    resize:none;
    height:80px;
    box-sizing:border-box;
}
</style>
</head>
<body>

<h1>🍽️ حالة طلبك</h1>

<?php if($order): ?>

<!-- خط التقدم -->
<div class="progress-bar">
    <div class="step">
        <div class="step-circle <?php echo $statusStep>=1?'done':''; ?>">✅</div>
        <div class="step-label <?php echo $statusStep==1?'active':($statusStep>1?'done':''); ?>">تم الطلب</div>
    </div>
    <div class="connector <?php echo $statusStep>=1?'done':''; ?>"></div>
    <div class="step">
        <div class="step-circle <?php echo $statusStep==1?'active':($statusStep>1?'done':''); ?>">👨‍🍳</div>
        <div class="step-label <?php echo $statusStep==1?'active':($statusStep>1?'done':''); ?>">قيد التحضير</div>
    </div>
    <div class="connector <?php echo $statusStep>=2?'done':''; ?>"></div>
    <div class="step">
        <div class="step-circle <?php echo $statusStep==2?'active':($statusStep>2?'done':''); ?>">🚗</div>
        <div class="step-label <?php echo $statusStep==2?'active':($statusStep>2?'done':''); ?>">جاري التوصيل</div>
    </div>
    <div class="connector <?php echo $statusStep>=3?'done':''; ?>"></div>
    <div class="step">
        <div class="step-circle <?php echo $statusStep==3?'done':''; ?>">🎉</div>
        <div class="step-label <?php echo $statusStep==3?'done':''; ?>">تم التسليم</div>
    </div>
</div>

<!-- تفاصيل الطلب -->
<div class="order-card">
    <div class="order-row">
        <span class="label">الزبون</span>
        <span class="value"><?php echo htmlspecialchars($order['client_name']); ?></span>
    </div>
    <div class="order-row">
        <span class="label">الطلب</span>
        <span class="value">
            <?php
            $items = json_decode($order['items'], true);
            if($items) foreach($items as $item) echo htmlspecialchars($item['name'])." x".$item['quantity']."<br>";
            ?>
        </span>
    </div>
    <div class="order-row">
        <span class="label">وقت الطلب</span>
        <span class="value"><?php echo $order['order_date'].' - '.$order['order_time']; ?></span>
    </div>
    <div class="order-row">
        <span class="label">الحالة</span>
        <span class="value">
            <?php
            $badge = '';
            if($order['status']=='قيد التحضير')   $badge='badge-prep';
            if($order['status']=='جاهز للتوصيل') $badge='badge-ready';
            if($order['status']=='تم التوصيل')    $badge='badge-delivered';
            echo "<span class='status-badge $badge'>".$order['status']."</span>";
            ?>
        </span>
    </div>

    <?php if($order['accepted_by_chef']): ?>
    <div class="order-row">
        <span class="label">قبله الشيف</span>
        <span class="value orange"><?php echo htmlspecialchars($order['accepted_by_chef']); ?> - الساعة <?php echo $order['accepted_at_chef']; ?></span>
    </div>
    <?php endif; ?>

    <?php if($order['accepted_by_delivery']): ?>
    <div class="order-row">
        <span class="label">عامل التوصيل</span>
        <span class="value orange"><?php echo htmlspecialchars($order['accepted_by_delivery']); ?></span>
    </div>
    <?php endif; ?>

    <?php if($order['delivered_at']): ?>
    <div class="order-row">
        <span class="label">وقت التسليم</span>
        <span class="value green">✅ <?php echo $order['delivered_at']; ?></span>
    </div>
    <?php endif; ?>

    <div class="order-row">
        <span class="label">السعر الإجمالي</span>
        <span class="value"><?php echo $order['price']; ?> DA</span>
    </div>
</div>

<!-- تقييم (يظهر فقط بعد التسليم) -->
<?php if($statusStep == 3 && !$order['rating']): ?>
<div class="rating-section" id="rating-section">
    <h3>⭐ كيف كانت تجربتك؟</h3>
    <div class="stars" id="stars">
        <span data-v="1">★</span>
        <span data-v="2">★</span>
        <span data-v="3">★</span>
        <span data-v="4">★</span>
        <span data-v="5">★</span>
    </div>
    <textarea class="review-input" id="review-text" placeholder="اكتب تعليقك هنا (اختياري)..."></textarea>
    <br><br>
    <button class="btn btn-orange" onclick="submitRating(<?php echo $order['id']; ?>)">إرسال التقييم</button>
</div>
<?php endif; ?>

<?php if($order['rating']): ?>
<p style="text-align:center;color:#22c55e;font-size:16px;margin-top:10px;">
    ✅ شكراً على تقييمك! أعطيت <?php echo $order['rating']; ?> نجوم
</p>
<?php endif; ?>

<!-- تحديث تلقائي -->
<?php if($statusStep < 3): ?>
<p class="refresh-info">يتحدث الصفحة تلقائياً كل <span class="countdown" id="cd">10</span> ثواني</p>
<?php endif; ?>

<div class="btn-row">
    <button class="btn btn-orange" onclick="window.location.href='menu.html'">رجوع للقائمة</button>
    <button class="btn btn-blue" onclick="window.location.href='order_history.php'">سجل طلباتي</button>
    <button class="btn btn-print" onclick="printOrder()">🖨️ طباعة الفاتورة</button>
</div>

<?php else: ?>
<p style="text-align:center;color:#94a3b8;">لا يوجد طلبات حالياً</p>
<div class="btn-row">
    <button class="btn btn-orange" onclick="window.location.href='menu.html'">اطلب الآن</button>
</div>
<?php endif; ?>

<script>
// عداد تنازلي + تحديث تلقائي
<?php if($statusStep < 3): ?>
let count = 10;
const cd = document.getElementById('cd');
setInterval(()=>{
    count--;
    if(cd) cd.innerText = count;
    if(count <= 0){ window.location.reload(); }
}, 1000);
<?php endif; ?>

// تقييم النجوم
const stars = document.querySelectorAll('#stars span');
let selectedRating = 0;
stars.forEach(s => {
    s.addEventListener('mouseover', ()=>{
        stars.forEach(x => x.classList.remove('selected'));
        for(let i=0; i<s.dataset.v; i++) stars[i].classList.add('selected');
    });
    s.addEventListener('click', ()=>{
        selectedRating = parseInt(s.dataset.v);
    });
    s.addEventListener('mouseleave', ()=>{
        stars.forEach((x,i) => {
            x.classList.toggle('selected', i < selectedRating);
        });
    });
});

// إرسال التقييم
function submitRating(orderId){
    if(!selectedRating){ alert("اختر عدد النجوم أولاً"); return; }
    const notes = document.getElementById('review-text').value;
    fetch('rate_order.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`id=${orderId}&rating=${selectedRating}&notes=${encodeURIComponent(notes)}`
    }).then(()=>{
        document.getElementById('rating-section').innerHTML = "<p style='color:#22c55e;font-size:18px;'>✅ شكراً على تقييمك!</p>";
    });
}

// طباعة الفاتورة
function printOrder(){
    window.print();
}
</script>
</body>
</html>