<?php
session_start();

$ZONES = [
    'هيليوبوليس' => ['minutes'=>5,  'price'=>50 ],
    'بولفار'      => ['minutes'=>7,  'price'=>70 ],
    '19 جوان'     => ['minutes'=>10, 'price'=>80 ],
    'باب سوق'     => ['minutes'=>12, 'price'=>100],
    'الجامعة'     => ['minutes'=>15, 'price'=>120],
    'جوردون'      => ['minutes'=>20, 'price'=>150],
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>السلة — Foodies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>
:root{ --gold:#c9a84c; --gold-lt:#e8c97a; --black:#0a0a0a; --dark:#111111; --dark2:#1a1a1a; --dark3:#222222; --white:#f5f0e8; --gray:#888; }
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Tajawal',sans-serif;background:var(--black);color:var(--white);min-height:100vh;cursor:none;}
.cursor{width:10px;height:10px;background:var(--gold);border-radius:50%;position:fixed;top:0;left:0;pointer-events:none;z-index:9999;transition:transform .15s;mix-blend-mode:difference;}
.cursor-ring{width:32px;height:32px;border:1px solid var(--gold);border-radius:50%;position:fixed;top:0;left:0;pointer-events:none;z-index:9998;transition:all .3s;opacity:.6;}

/* Navbar */
.navbar{position:sticky;top:0;width:100%;background:rgba(10,10,10,.96);backdrop-filter:blur(20px);padding:14px 50px;display:flex;justify-content:space-between;align-items:center;z-index:1000;border-bottom:1px solid rgba(201,168,76,.15);}
.logo{font-family:'Playfair Display',serif;font-size:22px;color:var(--gold);letter-spacing:2px;text-decoration:none;}
.logo span{font-style:italic;}
.nav-btn{padding:9px 22px;border:1px solid rgba(201,168,76,.3);background:transparent;color:rgba(245,240,232,.6);font-family:'Tajawal',sans-serif;font-size:12px;letter-spacing:1px;text-transform:uppercase;cursor:pointer;transition:.3s;position:relative;overflow:hidden;}
.nav-btn::before{content:'';position:absolute;inset:0;background:rgba(201,168,76,.08);transform:translateX(-100%);transition:.3s;z-index:0;}
.nav-btn:hover::before{transform:translateX(0);}
.nav-btn:hover{color:var(--gold);border-color:var(--gold);}
.nav-btn span{position:relative;z-index:1;}

/* Page layout */
.page{max-width:900px;margin:0 auto;padding:40px 24px 80px;display:grid;grid-template-columns:1fr 380px;gap:24px;align-items:start;}
@media(max-width:800px){.page{grid-template-columns:1fr;}.navbar{padding:14px 20px;}}

/* Panel */
.panel{background:var(--dark);border:1px solid rgba(201,168,76,.1);overflow:hidden;}
.panel-head{padding:18px 22px;border-bottom:1px solid rgba(201,168,76,.08);display:flex;align-items:center;justify-content:space-between;}
.panel-title{font-family:'Playfair Display',serif;font-size:18px;color:var(--white);}
.panel-title em{color:var(--gold);font-style:italic;}
.panel-badge{font-size:11px;padding:3px 10px;background:rgba(201,168,76,.1);color:var(--gold);border:1px solid rgba(201,168,76,.25);letter-spacing:1px;}

/* Cart items */
.cart-empty{padding:60px 20px;text-align:center;color:rgba(245,240,232,.12);font-size:12px;letter-spacing:3px;text-transform:uppercase;}
.cart-item{display:flex;align-items:center;gap:14px;padding:16px 22px;border-bottom:1px solid rgba(255,255,255,.03);transition:.2s;}
.cart-item:hover{background:var(--dark2);}
.cart-item:last-child{border-bottom:none;}
.ci-name{flex:1;font-size:14px;font-weight:600;color:var(--white);}
.ci-qty{font-family:'Playfair Display',serif;font-size:13px;color:rgba(245,240,232,.4);min-width:30px;text-align:center;}
.ci-price{font-family:'Playfair Display',serif;font-size:16px;color:var(--gold);min-width:80px;text-align:left;}
.del-btn{width:28px;height:28px;border:1px solid rgba(239,68,68,.3);background:transparent;color:rgba(239,68,68,.6);cursor:pointer;font-size:16px;transition:.3s;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.del-btn:hover{background:#ef4444;color:white;border-color:#ef4444;}

/* ── Order type selector ── */
.ot-wrap{padding:16px 22px;border-bottom:1px solid rgba(201,168,76,.08);}
.ot-label{font-size:9px;letter-spacing:3px;text-transform:uppercase;color:rgba(245,240,232,.25);margin-bottom:10px;}
.ot-box{display:grid;grid-template-columns:1fr 1fr;gap:1px;background:rgba(201,168,76,.08);}
.ot-btn{padding:16px 10px;border:none;cursor:pointer;background:var(--dark2);color:rgba(245,240,232,.4);font-family:'Tajawal',sans-serif;font-size:13px;font-weight:600;text-align:center;transition:.3s;position:relative;overflow:hidden;}
.ot-btn .oi{font-size:22px;display:block;margin-bottom:5px;}
.ot-btn .os{font-size:10px;letter-spacing:1px;color:rgba(245,240,232,.2);display:block;margin-top:3px;}
.ot-btn:hover{background:var(--dark3);color:var(--white);}
.ot-btn.active{background:rgba(201,168,76,.08);color:var(--white);}
.ot-btn.active::after{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:var(--gold);}
.ot-btn.active .os{color:var(--gold);}

/* ── Zone list ── */
.zone-wrap{overflow:hidden;transition:max-height .4s ease,opacity .4s ease;max-height:0;opacity:0;}
.zone-wrap.open{max-height:600px;opacity:1;}
.zone-head{padding:12px 22px;background:rgba(201,168,76,.04);border-top:1px solid rgba(201,168,76,.08);border-bottom:1px solid rgba(201,168,76,.08);font-size:9px;letter-spacing:3px;text-transform:uppercase;color:rgba(245,240,232,.25);}
.zone-row{display:flex;align-items:center;gap:14px;padding:13px 22px;border-bottom:1px solid rgba(255,255,255,.03);cursor:pointer;transition:.25s;}
.zone-row:last-child{border-bottom:none;}
.zone-row:hover{background:var(--dark2);}
.zone-row.selected{background:rgba(201,168,76,.06);}
.zone-radio{width:18px;height:18px;border-radius:50%;border:1px solid rgba(201,168,76,.3);flex-shrink:0;display:flex;align-items:center;justify-content:center;transition:.2s;}
.zone-row.selected .zone-radio{border-color:var(--gold);background:var(--gold);}
.zr-dot{width:7px;height:7px;border-radius:50%;background:var(--black);display:none;}
.zone-row.selected .zr-dot{display:block;}
.zone-name{flex:1;font-size:14px;font-weight:600;color:var(--white);}
.zone-meta{text-align:left;}
.zone-price{font-family:'Playfair Display',serif;font-size:14px;color:var(--gold);display:block;}
.zone-time{font-size:10px;color:rgba(245,240,232,.25);letter-spacing:1px;display:block;margin-top:2px;}

/* ── Pickup info ── */
.pickup-info{padding:16px 22px;border-top:1px solid rgba(34,197,94,.15);background:rgba(34,197,94,.04);display:none;}
.pickup-info.show{display:flex;}
.pi-icon{font-size:22px;flex-shrink:0;}
.pi-text{font-size:13px;color:rgba(245,240,232,.6);line-height:1.6;}
.pi-text strong{color:#22c55e;}

/* ── Summary ── */
.summary-wrap{padding:18px 22px;background:var(--dark);}
.s-row{display:flex;justify-content:space-between;align-items:center;padding:9px 0;font-size:13px;border-bottom:1px solid rgba(255,255,255,.04);}
.s-row:last-child{border-bottom:none;}
.s-lbl{color:rgba(245,240,232,.4);}
.s-val{font-weight:600;color:var(--white);}
.s-val.gold{color:var(--gold);}
.s-val.green{color:#22c55e;}
.s-val.orange{color:#f97316;}
.s-total .s-lbl{font-size:15px;font-weight:700;color:var(--white);}
.s-total .s-val{font-family:'Playfair Display',serif;font-size:22px;color:var(--gold);}

/* ── Confirm button ── */
.confirm-btn{width:100%;padding:16px;background:transparent;border:1px solid rgba(201,168,76,.5);color:var(--gold);font-family:'Tajawal',sans-serif;font-size:15px;font-weight:700;letter-spacing:2px;cursor:pointer;transition:.4s;position:relative;overflow:hidden;margin-top:1px;}
.confirm-btn::before{content:'';position:absolute;inset:0;background:var(--gold);transform:translateX(-100%);transition:.4s;z-index:0;}
.confirm-btn:hover::before{transform:translateX(0);}
.confirm-btn:hover{color:var(--black);}
.confirm-btn span{position:relative;z-index:1;}
.confirm-btn:disabled{opacity:.35;cursor:not-allowed;}
.confirm-btn:disabled::before{display:none;}

.back-btn{width:100%;padding:12px;background:transparent;border:1px solid rgba(255,255,255,.08);color:rgba(245,240,232,.3);font-family:'Tajawal',sans-serif;font-size:13px;cursor:pointer;transition:.3s;margin-top:1px;}
.back-btn:hover{color:var(--white);border-color:rgba(255,255,255,.2);}

/* hidden form */
#confirmForm{display:none;}
</style>
</head>
<body>
<div class="cursor" id="cursor"></div>
<div class="cursor-ring" id="cursor-ring"></div>

<nav class="navbar">
    <a href="index.html" class="logo">🍽️ <span>Foodies</span></a>
    <button class="nav-btn" onclick="location.href='menu.php'"><span>← رجوع للقائمة</span></button>
</nav>

<div class="page">
    <!-- Right: cart items -->
    <div class="panel">
        <div class="panel-head">
            <span class="panel-title">سلة <em>الطلب</em></span>
            <span class="panel-badge" id="item-count">0 صنف</span>
        </div>
        <div id="cart-list"><div class="cart-empty">✦ السلة فارغة ✦</div></div>
    </div>

    <!-- Left: type + summary -->
    <div>
        <!-- Order type -->
        <div class="panel" style="margin-bottom:1px;">
            <div class="ot-wrap">
                <div class="ot-label">اختر طريقة الاستلام</div>
                <div class="ot-box">
                    <button class="ot-btn" id="btn-delivery" onclick="selectType('delivery')">
                        <span class="oi">🛵</span>
                        توصيل للبيت
                        <span class="os">اختر منطقتك</span>
                    </button>
                    <button class="ot-btn active" id="btn-pickup" onclick="selectType('pickup')">
                        <span class="oi">🏃</span>
                        استلام بنفسي
                        <span class="os">من المطعم — مجاناً</span>
                    </button>
                </div>
            </div>

            <!-- Zone list (hidden until delivery selected) -->
            <div class="zone-wrap" id="zone-wrap">
                <div class="zone-head">📍 اختر منطقتك</div>
                <?php foreach($ZONES as $zname=>$zinfo): ?>
                <div class="zone-row" data-zone="<?php echo htmlspecialchars($zname);?>" data-price="<?php echo $zinfo['price'];?>" data-mins="<?php echo $zinfo['minutes'];?>" onclick="selectZone(this)">
                    <div class="zone-radio"><div class="zr-dot"></div></div>
                    <div class="zone-name"><?php echo htmlspecialchars($zname);?></div>
                    <div class="zone-meta">
                        <span class="zone-price">+<?php echo $zinfo['price'];?> DA</span>
                        <span class="zone-time">⏱ <?php echo $zinfo['minutes'];?> دقيقة</span>
                    </div>
                </div>
                <?php endforeach;?>
            </div>

            <!-- Pickup info -->
            <div class="pickup-info show" id="pickup-info">
                <span class="pi-icon">🎁</span>
                <div class="pi-text">استلام شخصي من المطعم — التوصيل <strong>مجاناً</strong><br>
                <span style="font-size:11px;opacity:.6;">جاهز خلال ~10 دقائق</span></div>
            </div>
        </div>

        <!-- Summary -->
        <div class="panel summary-wrap">
            <div class="s-row"><span class="s-lbl">سعر الأكلات</span><span class="s-val gold" id="s-food">0 DA</span></div>
            <div class="s-row" id="s-del-row" style="display:none;"><span class="s-lbl" id="s-del-lbl">حق التوصيل</span><span class="s-val orange" id="s-del-val">— DA</span></div>
            <div class="s-row" id="s-free-row"><span class="s-lbl">استلام شخصي</span><span class="s-val green">مجاناً 🎁</span></div>
            <div class="s-row" id="s-time-row"><span class="s-lbl">وقت التوصيل</span><span class="s-val" id="s-time">~10 دقائق</span></div>
            <div class="s-row s-total"><span class="s-lbl">المجموع الكلي</span><span class="s-val gold" id="s-total">0 DA</span></div>
        </div>

        <button class="confirm-btn" id="confirm-btn" onclick="confirmOrder()" disabled><span>← تأكيد الطلب</span></button>
        <button class="back-btn" onclick="location.href='menu.php'">رجوع للقائمة</button>
    </div>
</div>

<form id="confirmForm" action="payment.php" method="POST">
    <input type="hidden" name="items" id="itemsInput">
    <input type="hidden" name="order_type" id="orderTypeInput" value="pickup">
    <input type="hidden" name="selected_zone" id="zoneInput" value="">
</form>

<script>
/* cursor */
const cur=document.getElementById('cursor'),ring=document.getElementById('cursor-ring');
document.addEventListener('mousemove',e=>{cur.style.left=e.clientX-5+'px';cur.style.top=e.clientY-5+'px';ring.style.left=e.clientX-16+'px';ring.style.top=e.clientY-16+'px';});
document.querySelectorAll('a,button').forEach(el=>{el.addEventListener('mouseenter',()=>{cur.style.transform='scale(2)';ring.style.transform='scale(1.5)';});el.addEventListener('mouseleave',()=>{cur.style.transform='scale(1)';ring.style.transform='scale(1)';});});

/* state */
let cart = JSON.parse(localStorage.getItem('restaurantCart')) || [];
let currentType = 'pickup';
let selectedZone = null;

/* render cart */
function renderCart(){
    const list = document.getElementById('cart-list');
    let foodTotal = 0, count = 0;
    if(!cart.length){ list.innerHTML='<div class="cart-empty">✦ السلة فارغة ✦</div>'; }
    else {
        list.innerHTML = cart.map((item,i)=>{
            const sub = item.price * item.quantity;
            foodTotal += sub; count += item.quantity;
            return `<div class="cart-item">
                <div class="ci-name">${item.name}</div>
                <div class="ci-qty">x${item.quantity}</div>
                <div class="ci-price">${sub} DA</div>
                <button class="del-btn" onclick="removeItem(${i})">×</button>
            </div>`;
        }).join('');
    }
    document.getElementById('item-count').textContent = count + ' صنف';
    document.getElementById('s-food').textContent = foodTotal + ' DA';
    updateSummary(foodTotal);
}

function removeItem(i){
    cart.splice(i,1);
    localStorage.setItem('restaurantCart',JSON.stringify(cart));
    renderCart();
}

/* order type */
function selectType(type){
    currentType = type;
    document.getElementById('btn-delivery').classList.toggle('active', type==='delivery');
    document.getElementById('btn-pickup').classList.toggle('active',  type==='pickup');
    document.getElementById('zone-wrap').classList.toggle('open', type==='delivery');
    document.getElementById('pickup-info').classList.toggle('show', type==='pickup');
    document.getElementById('orderTypeInput').value = type;
    if(type==='pickup'){ selectedZone=null; document.querySelectorAll('.zone-row').forEach(r=>r.classList.remove('selected')); }
    renderCart();
}

/* select zone */
function selectZone(row){
    document.querySelectorAll('.zone-row').forEach(r=>r.classList.remove('selected'));
    row.classList.add('selected');
    selectedZone = {
        name:  row.dataset.zone,
        price: parseInt(row.dataset.price),
        mins:  parseInt(row.dataset.mins)
    };
    document.getElementById('zoneInput').value = selectedZone.name;
    renderCart();
}

/* summary */
function updateSummary(foodTotal){
    const isDelivery = currentType==='delivery';
    const delCost = (isDelivery && selectedZone) ? selectedZone.price : 0;
    const total = foodTotal + delCost;

    document.getElementById('s-del-row').style.display  = isDelivery ? 'flex' : 'none';
    document.getElementById('s-free-row').style.display = isDelivery ? 'none' : 'flex';

    if(isDelivery && selectedZone){
        document.getElementById('s-del-lbl').textContent = 'حق التوصيل — ' + selectedZone.name;
        document.getElementById('s-del-val').textContent = '+' + selectedZone.price + ' DA';
        document.getElementById('s-time').textContent = selectedZone.mins + ' دقيقة';
    } else if(isDelivery){
        document.getElementById('s-del-lbl').textContent = 'حق التوصيل';
        document.getElementById('s-del-val').textContent = 'اختر المنطقة';
        document.getElementById('s-time').textContent = '—';
    } else {
        document.getElementById('s-time').textContent = '~10 دقائق';
    }

    document.getElementById('s-total').textContent = total + ' DA';

    /* enable confirm only if cart not empty + zone chosen when delivery */
    const canConfirm = cart.length > 0 && (currentType==='pickup' || selectedZone);
    document.getElementById('confirm-btn').disabled = !canConfirm;
}

/* confirm */
function confirmOrder(){
    if(!cart.length) return;
    if(currentType==='delivery' && !selectedZone){ alert('اختر منطقتك أولاً'); return; }
    document.getElementById('itemsInput').value = JSON.stringify(cart);
    /* حفظ المنطقة في session عبر hidden field — يُعالج في confirm_order.php */
    document.getElementById('confirmForm').submit();
}

renderCart();
</script>
</body>
</html>