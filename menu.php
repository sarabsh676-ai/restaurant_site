<?php
$conn = new mysqli("localhost","root","","restaurant_db");
$result = $conn->query("SELECT * FROM menu_items ORDER BY category, name");
$items = $result->fetch_all(MYSQLI_ASSOC);
$conn->close();

$grouped = [];
foreach($items as $item){
    $grouped[$item['category']][] = $item;
}

$catLabel = [
    'traditional' => 'الأطباق التقليدية',
    'salty'       => 'الأطباق المالحة',
    'dessert'     => 'الحلويات',
    'juice'       => 'العصائر'
];

$catIcon = [
    'traditional' => '🍲',
    'salty'       => '🧂',
    'dessert'     => '🍰',
    'juice'       => '🍹'
];

$defaultImgs = [
    'traditional' => 'https://images.unsplash.com/photo-1601050690597-df0568f70950?w=400',
    'salty'       => 'https://images.unsplash.com/photo-1550547660-d9450f859349?w=400',
    'dessert'     => 'https://images.unsplash.com/photo-1563805042-7684c019e1cb?w=400',
    'juice'       => 'https://images.unsplash.com/photo-1572449043416-55f4685c9bb7?w=400'
];

$catOrder = ['traditional','salty','dessert','juice'];

$pricesJS = [];
foreach($items as $item){
    $pricesJS[$item['id']] = floatval($item['price']);
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>قائمة الطعام — Foodies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
<style>
:root {
    --gold:      #c9a84c;
    --gold-lt:   #e8c97a;
    --gold-dk:   #8a6a1e;
    --black:     #0a0a0a;
    --dark:      #111111;
    --dark2:     #1a1a1a;
    --dark3:     #222222;
    --white:     #f5f0e8;
    --gray:      #888;
    --red:       #ef4444;
}

* { margin:0; padding:0; box-sizing:border-box; }

body {
    background: var(--black);
    color: var(--white);
    font-family: 'Tajawal', sans-serif;
    direction: rtl;
    cursor: none;
    overflow-x: hidden;
}

/* ── Custom cursor ── */
.cursor { width:10px;height:10px;background:var(--gold);border-radius:50%;position:fixed;top:0;left:0;pointer-events:none;z-index:9999;transition:transform .15s; mix-blend-mode:difference; }
.cursor-ring { width:32px;height:32px;border:1px solid var(--gold);border-radius:50%;position:fixed;top:0;left:0;pointer-events:none;z-index:9998;transition:all .3s;opacity:.6; }

/* ── Navbar ── */
.navbar {
    position: fixed; top:0; width:100%;
    background: rgba(10,10,10,.96);
    backdrop-filter: blur(20px);
    padding: 14px 50px;
    display: flex; justify-content: space-between; align-items: center;
    z-index:1000;
    border-bottom: 1px solid rgba(201,168,76,.15);
}
.logo { font-family:'Playfair Display',serif; font-size:24px; color:var(--gold); letter-spacing:2px; text-decoration:none; }
.logo span { font-style:italic; }
.nav-links { display:flex; gap:28px; align-items:center; }
.nav-links a {
    color: rgba(245,240,232,.55);
    text-decoration:none; font-size:12px;
    letter-spacing:2px; text-transform:uppercase;
    font-weight:500; transition:.3s;
}
.nav-links a:hover { color:var(--gold); }
.nav-links a.active { color:var(--gold); }
.offers-link { color:#facc15!important; font-weight:700!important; }
.nav-right { display:flex; align-items:center; gap:16px; }
.lang-select {
    padding:6px 10px; border-radius:6px;
    border:1px solid rgba(201,168,76,.3);
    background:rgba(10,10,10,.8);
    color:var(--gold); font-family:'Tajawal',sans-serif;
    font-size:12px; outline:none; cursor:pointer;
}
.cart-btn {
    display:flex; align-items:center; gap:9px;
    padding:9px 20px;
    border:1px solid rgba(201,168,76,.4);
    background:transparent; color:var(--gold);
    font-family:'Tajawal',sans-serif; font-size:13px; font-weight:600;
    cursor:pointer; transition:.4s; position:relative; overflow:hidden;
}
.cart-btn::before { content:'';position:absolute;inset:0;background:var(--gold);transform:translateX(-100%);transition:.4s;z-index:0; }
.cart-btn:hover::before { transform:translateX(0); }
.cart-btn:hover { color:var(--black); }
.cart-btn span { position:relative;z-index:1; }
.cart-count { position:relative;z-index:1;background:#ef4444;color:white;font-size:10px;width:17px;height:17px;border-radius:50%;display:flex;justify-content:center;align-items:center;font-weight:bold; }

/* ── Hero banner ── */
.menu-hero {
    padding-top: 90px;
    position: relative; overflow:hidden;
    background: var(--black);
}
.hero-inner {
    max-width:1400px; margin:0 auto;
    padding: 60px 50px 0;
    display:flex; justify-content:space-between; align-items:flex-end;
}
.hero-text { position:relative; z-index:2; }
.hero-eyebrow {
    font-size:10px; letter-spacing:5px; text-transform:uppercase;
    color:var(--gold); opacity:.7; margin-bottom:14px;
}
.hero-title {
    font-family:'Playfair Display',serif;
    font-size: clamp(52px,7vw,96px);
    font-weight:700; line-height:1;
    color:var(--white);
    margin-bottom:10px;
}
.hero-title em { color:var(--gold); font-style:italic; }
.hero-sub {
    font-size:13px; letter-spacing:3px; text-transform:uppercase;
    color:rgba(245,240,232,.35); margin-bottom:40px;
}
.hero-deco {
    position:relative; z-index:1;
    display:flex; gap:3px; padding-bottom:0;
}
.hero-img-circle {
    width:140px; height:140px; border-radius:50%;
    object-fit:cover; filter:brightness(.8);
    border:2px solid rgba(201,168,76,.3);
    transition: transform 6s ease;
}
.hero-img-circle:hover { transform:scale(1.06); }
.hero-divider {
    height:3px;
    background: linear-gradient(90deg, var(--gold) 0%, rgba(201,168,76,.1) 100%);
    margin-top:40px;
}

/* ── Filter pills ── */
.filter-wrap {
    padding: 28px 50px 0;
    max-width:1400px; margin:0 auto;
    display:flex; gap:10px; flex-wrap:wrap; align-items:center;
}
.filter-label { font-size:10px; letter-spacing:3px; text-transform:uppercase; color:rgba(245,240,232,.3); margin-left:6px; }
.fpill {
    padding:8px 22px;
    border:1px solid rgba(201,168,76,.2);
    background:transparent; color:rgba(245,240,232,.4);
    font-family:'Tajawal',sans-serif; font-size:12px; letter-spacing:2px; text-transform:uppercase;
    cursor:pointer; transition:.3s; position:relative; overflow:hidden;
    border-radius:2px;
}
.fpill::before { content:'';position:absolute;inset:0;background:var(--gold);transform:scaleX(0);transform-origin:right;transition:.35s;z-index:0; }
.fpill:hover::before, .fpill.active::before { transform:scaleX(1); }
.fpill:hover, .fpill.active { color:var(--black); border-color:var(--gold); }
.fpill span { position:relative;z-index:1; }

/* ── Main grid ── */
.menu-body {
    max-width:1400px; margin:0 auto;
    padding: 36px 50px 80px;
}

/* ── Category section ── */
.cat-section { margin-bottom: 60px; }

.cat-header {
    display:flex; align-items:center; gap:20px;
    margin-bottom: 28px;
    padding-bottom: 16px;
    border-bottom: 1px solid rgba(201,168,76,.12);
    position:relative;
}
.cat-header::after {
    content:'';
    position:absolute; bottom:-1px; right:0;
    width:80px; height:1px; background:var(--gold);
}
.cat-num {
    font-family:'Playfair Display',serif;
    font-size:52px; font-weight:700; line-height:1;
    color:rgba(201,168,76,.12); letter-spacing:-2px;
    min-width:60px;
}
.cat-info {}
.cat-title {
    font-family:'Playfair Display',serif;
    font-size:28px; color:var(--white); font-weight:700;
    margin-bottom:4px;
}
.cat-title em { color:var(--gold); font-style:italic; }
.cat-sub { font-size:10px; letter-spacing:3px; text-transform:uppercase; color:rgba(245,240,232,.25); }

/* ── Items grid ── */
.items-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 2px;
    background: rgba(201,168,76,.05);
}

/* ── Item card ── */
.item-card {
    background: var(--dark);
    display:flex; flex-direction:column;
    transition:.4s; position:relative; overflow:hidden;
}
.item-card:hover { background:var(--dark2); }
.item-card::before {
    content:''; position:absolute; top:0; right:0; left:0; height:2px;
    background: linear-gradient(90deg, transparent, var(--gold), transparent);
    transform:scaleX(0); transition:.4s; z-index:2;
}
.item-card:hover::before { transform:scaleX(1); }

/* unavailable overlay */
.item-card.unavailable { opacity:.7; }
.item-card.unavailable .item-img-wrap img { filter:brightness(.45) grayscale(.7); }
.item-card.unavailable .item-img-wrap::after {
    content:'غير متوفرة حالياً';
    position:absolute; inset:0;
    background:rgba(10,10,10,.6);
    display:flex; align-items:center; justify-content:center;
    font-size:11px; letter-spacing:3px; text-transform:uppercase;
    color:#ef4444; border:1px solid rgba(239,68,68,.25);
    font-family:'Tajawal',sans-serif; font-weight:700;
}
.item-card.unavailable .item-name { text-decoration:line-through; text-decoration-color:rgba(239,68,68,.4); color:rgba(245,240,232,.4); }
.item-card.unavailable .item-price { color:rgba(201,168,76,.3); }
.item-card.unavailable .qty-btn { opacity:.3; cursor:not-allowed; }
.item-card.unavailable .avail-dot.no {
    width:10px; height:10px;
    animation: pulseRed 1.5s infinite;
}
@keyframes pulseRed {
    0%,100%{ box-shadow:0 0 0 0 rgba(239,68,68,.5); }
    50%    { box-shadow:0 0 0 6px rgba(239,68,68,0); }
}
/* شارة الحالة فوق الكارد */
.avail-status-tag {
    position:absolute; top:12px; left:12px; z-index:4;
    padding:4px 12px; font-size:10px; font-weight:700;
    letter-spacing:1px; backdrop-filter:blur(6px);
    border:1px solid;
}
.ast-on  { background:rgba(34,197,94,.15); color:#22c55e; border-color:rgba(34,197,94,.4); }
.ast-off { background:rgba(239,68,68,.15); color:#ef4444; border-color:rgba(239,68,68,.4); animation:blinkTag 2s infinite; }
@keyframes blinkTag{ 0%,100%{opacity:1;} 50%{opacity:.6;} }

.item-img-wrap {
    position:relative; height:190px; overflow:hidden;
}
.item-img-wrap img {
    width:100%; height:100%; object-fit:cover;
    filter:brightness(.78);
    transition:transform 7s ease;
    cursor:pointer;
}
.item-card:hover .item-img-wrap img { transform:scale(1.07); }

.item-cat-tag {
    position:absolute; bottom:12px; right:12px; z-index:3;
    background:rgba(10,10,10,.8);
    border:1px solid rgba(201,168,76,.3);
    padding:3px 12px;
    font-size:9px; letter-spacing:2px; text-transform:uppercase;
    color:var(--gold);
    backdrop-filter:blur(6px);
}

.avail-dot {
    position:absolute; top:12px; left:12px; z-index:3;
    width:8px; height:8px; border-radius:50%;
}
.avail-dot.yes { background:#22c55e; box-shadow:0 0 6px #22c55e; }
.avail-dot.no  { background:var(--red); }

.item-body { padding:18px 20px 20px; flex:1; display:flex; flex-direction:column; }
.item-name {
    font-family:'Playfair Display',serif;
    font-size:18px; color:var(--white); font-weight:700;
    margin-bottom:6px; line-height:1.3;
}
.item-desc {
    font-size:12px; color:rgba(245,240,232,.35);
    line-height:1.6; margin-bottom:14px; flex:1;
}
.item-footer { display:flex; justify-content:space-between; align-items:center; }
.item-price {
    font-family:'Playfair Display',serif;
    font-size:22px; font-weight:700; color:var(--gold);
}
.item-price small { font-family:'Tajawal',sans-serif; font-size:11px; color:rgba(245,240,232,.35); letter-spacing:1px; margin-right:3px; }

.qty-controls { display:flex; align-items:center; gap:10px; }
.qty-btn {
    width:30px; height:30px; border-radius:50%;
    border:1px solid rgba(201,168,76,.35);
    background:transparent; color:var(--gold);
    font-size:18px; font-weight:700; line-height:1;
    cursor:pointer; transition:.3s;
    display:flex; align-items:center; justify-content:center;
}
.qty-btn:hover { background:var(--gold); color:var(--black); border-color:var(--gold); }
.qty-num {
    font-family:'Playfair Display',serif;
    font-size:18px; font-weight:700; min-width:22px; text-align:center;
    color:var(--white);
}

/* Stars */
.stars-row { display:flex; gap:3px; padding-top:10px; border-top:1px solid rgba(201,168,76,.07); margin-top:12px; }
.star { font-size:18px; cursor:pointer; color:rgba(245,240,232,.15); transition:.2s; }
.star.selected, .star:hover { color:#facc15; }

/* ── Approval bar ── */
.approval-block {
    margin-top:8px; padding:10px 12px;
    background:rgba(255,255,255,.02);
    border:1px solid rgba(255,255,255,.05);
    border-radius:4px;
}
.approval-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; }
.approval-lbl { font-size:9px; letter-spacing:2px; text-transform:uppercase; color:rgba(245,240,232,.25); }
.approval-pct { font-family:'Playfair Display',serif; font-size:18px; color:var(--gold); }
.bar-track { height:3px; background:rgba(255,255,255,.06); overflow:hidden; border-radius:999px; }
.bar-fill {
    height:100%;
    background:linear-gradient(90deg, var(--gold), var(--gold-lt));
    width:0%; transition:width .9s cubic-bezier(.4,0,.2,1);
}
.approval-foot { display:flex; justify-content:space-between; margin-top:5px; font-size:10px; color:rgba(245,240,232,.2); }
.rbadge { font-size:9px; padding:1px 8px; border-radius:999px; letter-spacing:.5px; }
.rb-new  { background:rgba(99,102,241,.12); color:#a5b4fc; border:1px solid rgba(99,102,241,.2); }
.rb-good { background:rgba(250,204,21,.1); color:#fbbf24; border:1px solid rgba(250,204,21,.2); }
.rb-fire { background:rgba(239,68,68,.12); color:#f87171; border:1px solid rgba(239,68,68,.2); }

/* ── Toast ── */
#ft {
    position:fixed; bottom:28px; left:50%; transform:translateX(-50%) translateY(20px);
    padding:13px 26px; border-radius:999px;
    font-family:'Tajawal',sans-serif; font-size:14px; font-weight:600;
    display:flex; align-items:center; gap:10px; z-index:9999;
    opacity:0; pointer-events:none;
    transition:opacity .3s ease, transform .3s ease;
    white-space:nowrap; min-width:200px; justify-content:center;
}
#ft.show { opacity:1; transform:translateX(-50%) translateY(0); }
#ft.unavail { background:#FCEBEB; color:#791F1F; border:1px solid #F09595; }
#ft.avail   { background:#EAF3DE; color:#27500A; border:1px solid #97C459; }
#ft.cart    { background:rgba(201,168,76,.12); color:var(--gold-lt); border:1px solid rgba(201,168,76,.3); }
.ft-dot { width:7px;height:7px;border-radius:50%;flex-shrink:0; }

/* ── Image modal ── */
.img-modal {
    display:none; position:fixed; inset:0; z-index:9000;
    background:rgba(0,0,0,.92); justify-content:center; align-items:center;
}
.img-modal.open { display:flex; }
.img-modal img { max-width:82%; max-height:82%; border-radius:4px; }
.img-modal-close {
    position:absolute; top:28px; right:40px;
    font-size:38px; color:var(--white); cursor:pointer; opacity:.6; transition:.2s;
}
.img-modal-close:hover { opacity:1; }

/* ── Empty state ── */
.empty-state {
    text-align:center; padding:80px 20px;
    color:rgba(245,240,232,.1); font-size:14px; letter-spacing:3px;
    text-transform:uppercase;
}

/* ── Footer ── */
.footer {
    background:var(--dark);
    border-top:1px solid rgba(201,168,76,.1);
    padding:28px 50px;
    display:flex; justify-content:space-between; align-items:center;
}
.footer-logo { font-family:'Playfair Display',serif; font-size:20px; color:var(--gold); letter-spacing:2px; }
.footer-copy { font-size:11px; color:var(--gray); letter-spacing:1px; }
.footer-links { display:flex; gap:20px; }
.footer-links a { color:var(--gray); font-size:12px; letter-spacing:1px; text-decoration:none; text-transform:uppercase; transition:.3s; }
.footer-links a:hover { color:var(--gold); }

/* ── Divider ornament ── */
.ornament {
    display:flex; align-items:center; gap:16px;
    padding:0 50px; max-width:1400px; margin:0 auto;
    opacity:.18;
}
.orn-line { flex:1; height:1px; background:var(--gold); }
.orn-icon { color:var(--gold); font-size:14px; }

/* Responsive */
@media(max-width:900px){
    .navbar { padding:14px 20px; }
    .hero-inner { padding:50px 20px 0; flex-direction:column; gap:30px; }
    .hero-deco { display:none; }
    .filter-wrap, .menu-body { padding-right:20px; padding-left:20px; }
    .ornament { padding:0 20px; }
    .footer { padding:20px; flex-direction:column; gap:12px; text-align:center; }
    .items-grid { grid-template-columns:1fr; }
}
</style>
</head>
<body>

<div class="cursor" id="cursor"></div>
<div class="cursor-ring" id="cursor-ring"></div>

<!-- Navbar -->
<header class="navbar">
    <a href="index.html" class="logo">🍽️ <span>Foodies</span></a>
    <nav class="nav-links">
        <a href="index.html">Home</a>
        <a href="menu.php" class="active">Menu</a>
        <a href="Contact.html">Contact</a>
        <a href="offers.html" class="offers-link">Offers 🔥</a>
        <a href="order_status.php">حالة الطلب</a>

    </nav>
    <div class="nav-right">
        <select class="lang-select">
            <option>AR</option><option>EN</option><option>FR</option>
        </select>
        <button class="cart-btn" onclick="goToCart()">
            <span>🛒 السلة</span>
            <span class="cart-count" id="cart-count">0</span>
        </button>
    </div>
</header>

<!-- Hero -->
<section class="menu-hero">
    <div class="hero-inner">
        <div class="hero-text">
            <div class="hero-eyebrow">✦ مطعم Foodies — قالمة ✦</div>
            <h1 class="hero-title">قائمة<br><em>الطعام</em></h1>
            <div class="hero-sub">طعام أصيل — جودة لا تُضاهى</div>
        </div>
        <div class="hero-deco">
            <?php
            $heroImgs = [
                'https://images.unsplash.com/photo-1601050690597-df0568f70950?w=300',
                'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=300',
                'https://images.unsplash.com/photo-1563805042-7684c019e1cb?w=300',
            ];
            foreach($heroImgs as $hi):
            ?>
            <img class="hero-img-circle" src="<?php echo $hi;?>" alt="">
            <?php endforeach;?>
        </div>
    </div>
    <div class="hero-divider"></div>
</section>

<!-- Filter -->
<div class="filter-wrap">
    <span class="filter-label">تصفية</span>
    <button class="fpill active" onclick="filterCat('all',this)"><span>الكل</span></button>
    <?php foreach($catOrder as $c): if(!isset($grouped[$c])) continue; ?>
    <button class="fpill" onclick="filterCat('<?php echo $c;?>',this)">
        <span><?php echo $catIcon[$c]; ?> <?php echo $catLabel[$c];?></span>
    </button>
    <?php endforeach;?>
</div>

<!-- Menu Body -->
<div class="menu-body">
    <?php
    $catNum = 1;
    foreach($catOrder as $cat):
        if(empty($grouped[$cat])) continue;
    ?>
    <div class="cat-section" id="cat-<?php echo $cat;?>">
        <div class="cat-header">
            <div class="cat-num"><?php echo str_pad($catNum,2,'0',STR_PAD_LEFT);?></div>
            <div class="cat-info">
                <div class="cat-title"><?php echo $catIcon[$cat];?> <em><?php echo $catLabel[$cat];?></em></div>
                <div class="cat-sub"><?php echo count($grouped[$cat]);?> صنف متاح</div>
            </div>
        </div>

        <div class="items-grid">
        <?php foreach($grouped[$cat] as $item):
            $id   = $item['id'];
            $name = htmlspecialchars($item['name']);
            $price= number_format($item['price'],0);
            $desc = htmlspecialchars($item['description'] ?? '');
            $img  = !empty($item['image_url']) ? htmlspecialchars($item['image_url']) : $defaultImgs[$cat];
            $avail= (bool)$item['available'];
        ?>
        <div class="item-card <?php echo $avail?'':'unavailable';?>" data-cat="<?php echo $cat;?>">

            <div class="item-img-wrap">
                <img src="<?php echo $img;?>" onclick="openImg(this)" alt="<?php echo $name;?>">
                <div class="item-cat-tag"><?php echo $catLabel[$cat];?></div>
                <div class="avail-dot <?php echo $avail?'yes':'no';?>"></div>
                <div class="avail-status-tag <?php echo $avail?'ast-on':'ast-off';?>">
                    <?php echo $avail ? '● متوفرة' : '● غير متوفرة'; ?>
                </div>
            </div>

            <div class="item-body">
                <div class="item-name"><?php echo $name;?></div>
                <?php if($desc): ?><div class="item-desc"><?php echo $desc;?></div><?php endif;?>

                <div class="item-footer">
                    <div class="item-price"><small>DA</small><?php echo $price;?></div>
                    <div class="qty-controls">
                        <button class="qty-btn" onclick="qty('minus',<?php echo $id;?>,<?php echo $avail?'true':'false';?>)">−</button>
                        <span class="qty-num" id="qty-<?php echo $id;?>">0</span>
                        <button class="qty-btn" onclick="qty('plus',<?php echo $id;?>,<?php echo $avail?'true':'false';?>)">+</button>
                    </div>
                </div>

                <!-- Stars -->
                <div class="stars-row" data-id="<?php echo $id;?>">
                    <span class="star" data-v="1">★</span>
                    <span class="star" data-v="2">★</span>
                    <span class="star" data-v="3">★</span>
                    <span class="star" data-v="4">★</span>
                    <span class="star" data-v="5">★</span>
                </div>

                <!-- Approval bar -->
                <div class="approval-block" id="appr-<?php echo $id;?>">
                    <div class="approval-head">
                        <span class="approval-lbl">نسبة الإعجاب</span>
                        <div style="display:flex;align-items:baseline;gap:8px;">
                            <span class="approval-pct" id="apct-<?php echo $id;?>">—</span>
                            <span style="font-size:11px;color:rgba(245,240,232,.25);" id="aavg-<?php echo $id;?>">★ —</span>
                        </div>
                    </div>
                    <div class="bar-track"><div class="bar-fill" id="abar-<?php echo $id;?>"></div></div>
                    <div class="approval-foot">
                        <span id="avoters-<?php echo $id;?>">لا يوجد تقييم</span>
                        <span class="rbadge rb-new" id="abadge-<?php echo $id;?>">جديد</span>
                    </div>
                </div>

            </div>
        </div>
        <?php endforeach;?>
        </div>
    </div>

    <div class="ornament"><div class="orn-line"></div><div class="orn-icon">✦</div><div class="orn-line"></div></div>

    <?php $catNum++; endforeach;?>
</div>

<!-- Image modal -->
<div class="img-modal" id="imgModal" onclick="closeImg()">
    <span class="img-modal-close">&times;</span>
    <img id="modalImg" src="" alt="">
</div>

<!-- Toast -->
<div id="ft">
    <span class="ft-dot" id="ft-dot"></span>
    <span id="ft-msg"></span>
</div>

<!-- Footer -->
<footer class="footer">
    <div class="footer-logo">🍽️ Foodies</div>
    <div class="footer-copy">© 2025 Foodies Restaurant — قالمة، الجزائر</div>
    <div class="footer-links">
        <a href="offers.html">Offers</a>
        <a href="Contact.html">Contact</a>
        <a href="order_status.php">طلباتي</a>
    </div>
</footer>

<script>
/* ── Cursor ── */
const cur = document.getElementById('cursor');
const ring = document.getElementById('cursor-ring');
document.addEventListener('mousemove', e=>{
    cur.style.left  = e.clientX-5+'px'; cur.style.top  = e.clientY-5+'px';
    ring.style.left = e.clientX-16+'px'; ring.style.top = e.clientY-16+'px';
});
document.querySelectorAll('a,button').forEach(el=>{
    el.addEventListener('mouseenter',()=>{ cur.style.transform='scale(2)'; ring.style.transform='scale(1.5)'; });
    el.addEventListener('mouseleave',()=>{ cur.style.transform='scale(1)'; ring.style.transform='scale(1)'; });
});

/* ── Prices ── */
const prices = <?php echo json_encode($pricesJS);?>;
let cart = {};

/* ── Toast ── */
let toastTimer;
function toast(type, msg){
    const el = document.getElementById('ft');
    const dot = document.getElementById('ft-dot');
    document.getElementById('ft-msg').textContent = msg;
    el.className = 'show ' + type;
    if(type==='unavail') dot.style.background='#E24B4A';
    else if(type==='avail') dot.style.background='#22c55e';
    else dot.style.background='var(--gold)';
    clearTimeout(toastTimer);
    toastTimer = setTimeout(()=>{ el.className=''; },2800);
}

/* ── Quantity ── */
function qty(action, id, available){
    /* نجيبو اسم الأكلة */
    const card = document.querySelector('#qty-'+id)?.closest('.item-card');
    const itemName = card?.querySelector('.item-name')?.innerText || 'الأكلة';

    if(!available){
        /* نهز الكارد شوية باش يلفت الانتباه */
        if(card){
            card.style.transition='transform .15s';
            card.style.transform='scale(.98) translateX(-4px)';
            setTimeout(()=>{ card.style.transform='scale(1)'; },300);
        }
        toast('unavail', itemName + ' — غير متوفرة حالياً 🚫');
        return;
    }
    const el = document.getElementById('qty-'+id);
    let q = parseInt(el.innerText);
    if(action==='plus'){
        q++;
        toast('avail', itemName + ' — أُضيفت للسلة ✅');
    }
    if(action==='minus' && q>0) q--;
    el.innerText = q;
    if(q>0) cart[id]=q; else delete cart[id];
    updateCartCount();
}

function updateCartCount(){
    let c=0; for(let id in cart) c+=cart[id];
    document.getElementById('cart-count').innerText=c;
}

/* ── Go to cart ── */
function goToCart(){
    const arr=[];
    for(let id in cart){
        const q=cart[id];
        const n=document.querySelector('#qty-'+id).closest('.item-card').querySelector('.item-name').innerText;
        arr.push({id:parseInt(id),name:n,price:prices[id],quantity:q,type:'menu'});
    }
    localStorage.setItem('restaurantCart',JSON.stringify(arr));
    window.location.href='cart.php';
}

/* ── Image modal ── */
function openImg(img){ document.getElementById('modalImg').src=img.src; document.getElementById('imgModal').classList.add('open'); }
function closeImg(){ document.getElementById('imgModal').classList.remove('open'); }

/* ── Category filter ── */
function filterCat(cat, btn){
    document.querySelectorAll('.fpill').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.cat-section').forEach(s=>{
        s.style.display = (cat==='all' || s.id==='cat-'+cat) ? 'block' : 'none';
    });
}

/* ── Rating & Approval system ── */
function getBadge(pct,count){
    if(count===0) return {cls:'rb-new',text:'جديد'};
    if(pct>=85)   return {cls:'rb-fire',text:'🔥 الأكثر إعجاباً'};
    if(pct>=65)   return {cls:'rb-good',text:'👍 محبوب'};
    return              {cls:'rb-new', text:'جيد'};
}
function renderApproval(id, avg, count){
    const pct = count>0 ? Math.round((avg/5)*100) : 0;
    const bar = document.getElementById('abar-'+id);
    if(!bar) return;
    setTimeout(()=>{ bar.style.width=pct+'%'; },120);
    document.getElementById('apct-'+id).textContent = count>0 ? pct+'%' : '—';
    document.getElementById('aavg-'+id).textContent = count>0 ? '★ '+avg.toFixed(1) : '★ —';
    document.getElementById('avoters-'+id).innerHTML = count>0 ? `<b>${count}</b> تقييم` : 'لا يوجد تقييم';
    const b = getBadge(pct,count);
    const badgeEl = document.getElementById('abadge-'+id);
    badgeEl.className='rbadge '+b.cls;
    badgeEl.textContent=b.text;
}

document.addEventListener('DOMContentLoaded',()=>{
    let saved = JSON.parse(localStorage.getItem('menuRatings'))    || {};
    let data  = JSON.parse(localStorage.getItem('menuRatingData')) || {};

    document.querySelectorAll('.stars-row').forEach(row=>{
        const id = row.dataset.id;
        const stars = row.querySelectorAll('.star');
        if(saved[id]) highlightStars(stars,saved[id]);
        if(data[id]&&data[id].count>0) renderApproval(id, data[id].total/data[id].count, data[id].count);

        stars.forEach(s=>{
            s.addEventListener('mouseover',()=>highlightStars(stars,s.dataset.v));
            s.addEventListener('mouseleave',()=>highlightStars(stars,saved[id]||0));
            s.addEventListener('click',()=>{
                const val=parseInt(s.dataset.v);
                if(!data[id]) data[id]={total:0,count:0};
                if(saved[id]){ data[id].total-=parseInt(saved[id]); data[id].count--; }
                data[id].total+=val; data[id].count++;
                saved[id]=val;
                localStorage.setItem('menuRatings',JSON.stringify(saved));
                localStorage.setItem('menuRatingData',JSON.stringify(data));
                highlightStars(stars,val);
                renderApproval(id, data[id].total/data[id].count, data[id].count);
                toast('cart','قيّمت بـ '+val+' نجوم ⭐');
            });
        });
    });

    function highlightStars(stars,val){
        stars.forEach(s=>{ parseInt(s.dataset.v)<=parseInt(val)?s.classList.add('selected'):s.classList.remove('selected'); });
    }
});
</script>
</body>
</html>