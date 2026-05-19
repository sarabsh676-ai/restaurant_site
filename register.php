<?php
session_start();
$conn = new mysqli("localhost","root","","restaurant_db");

$error = '';
$success = '';
$activeTab = 'login';

if(isset($_POST['register'])){
    $activeTab = 'register';
    $name    = $conn->real_escape_string($_POST['name']);
    $address = $conn->real_escape_string($_POST['address']);
    $phone   = $conn->real_escape_string($_POST['phone']);
    $pass    = $_POST['password'];
    $hash    = password_hash($pass, PASSWORD_DEFAULT);
    $check   = $conn->query("SELECT id FROM customers WHERE phone='$phone'");
    if($check->num_rows > 0){
        $error = "رقم الهاتف مسجّل مسبقاً";
    } else {
        $conn->query("INSERT INTO customers (name,address,phone,password) VALUES ('$name','$address','$phone','$hash')");
        $success = "تم إنشاء الحساب بنجاح!";
        $activeTab = 'login';
    }
}

if(isset($_POST['login'])){
    $activeTab = 'login';
    $phone = $conn->real_escape_string($_POST['phone']);
    $pass  = $_POST['password'];
    $res   = $conn->query("SELECT * FROM customers WHERE phone='$phone'");
    if($res->num_rows > 0){
        $user = $res->fetch_assoc();
        if(password_verify($pass, $user['password'])){
            $_SESSION['client_name']    = $user['name'];
            $_SESSION['client_address'] = $user['address'];
            $_SESSION['client_phone']   = $user['phone'];
            $_SESSION['client_zone']    = '';
            header("Location: menu.php");
            exit();
        } else {
            $error = "كلمة السر خاطئة";
        }
    } else {
        $error = "رقم الهاتف غير موجود";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>حساب الزبون — Foodies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>
:root{ --gold:#c9a84c; --dark:#0a0a0a; --dark2:#111111; --dark3:#1a1a1a; --white:#f5f0e8; --gray:#888; }
*{margin:0;padding:0;box-sizing:border-box;}
body{background:var(--dark);color:var(--white);font-family:'Tajawal',sans-serif;min-height:100vh;display:flex;flex-direction:column;cursor:none;}
.cursor{width:12px;height:12px;background:var(--gold);border-radius:50%;position:fixed;top:0;left:0;pointer-events:none;z-index:9999;transition:transform .15s;mix-blend-mode:difference;}
.cursor-ring{width:36px;height:36px;border:1px solid var(--gold);border-radius:50%;position:fixed;top:0;left:0;pointer-events:none;z-index:9998;transition:all .35s;opacity:.6;}
.navbar{position:fixed;top:0;width:100%;background:rgba(10,10,10,.92);backdrop-filter:blur(20px);padding:18px 60px;display:flex;justify-content:space-between;align-items:center;z-index:1000;border-bottom:1px solid rgba(201,168,76,.15);}
.logo{font-family:'Playfair Display',serif;font-size:26px;color:var(--gold);letter-spacing:2px;text-decoration:none;}
.logo span{font-style:italic;}
.nav-links{display:flex;gap:35px;}
.nav-links a{color:rgba(245,240,232,.6);text-decoration:none;font-size:13px;letter-spacing:2px;text-transform:uppercase;font-weight:500;transition:.3s;}
.nav-links a:hover{color:var(--gold);}
.page{flex:1;display:flex;align-items:center;justify-content:center;padding:120px 20px 60px;position:relative;overflow:hidden;}
.page::before{content:'';position:absolute;inset:0;background:radial-gradient(ellipse at 20% 50%,rgba(201,168,76,.05) 0%,transparent 60%),radial-gradient(ellipse at 80% 50%,rgba(201,168,76,.05) 0%,transparent 60%);}
.card{position:relative;z-index:1;width:100%;max-width:480px;background:var(--dark2);border:1px solid rgba(201,168,76,.2);animation:fadeUp .8s ease forwards;}
@keyframes fadeUp{from{opacity:0;transform:translateY(30px);}to{opacity:1;transform:translateY(0);}}
.card-header{padding:40px 40px 0;text-align:center;}
.card-icon{font-size:40px;margin-bottom:12px;}
.card-title{font-family:'Playfair Display',serif;font-size:32px;color:var(--white);margin-bottom:6px;}
.card-title em{color:var(--gold);font-style:italic;}
.card-sub{font-size:12px;letter-spacing:3px;text-transform:uppercase;color:var(--gold);opacity:.7;margin-bottom:30px;}
.tabs{display:flex;border-bottom:1px solid rgba(201,168,76,.15);margin:0 40px;}
.tab-btn{flex:1;padding:14px;background:transparent;border:none;color:rgba(245,240,232,.4);font-family:'Tajawal',sans-serif;font-size:13px;letter-spacing:2px;text-transform:uppercase;font-weight:600;cursor:pointer;transition:.3s;border-bottom:2px solid transparent;margin-bottom:-1px;}
.tab-btn.active{color:var(--gold);border-bottom-color:var(--gold);}
.form-body{padding:35px 40px 40px;}
.form-group{margin-bottom:20px;}
.form-label{display:block;font-size:10px;letter-spacing:3px;text-transform:uppercase;color:var(--gold);opacity:.7;margin-bottom:8px;}
.form-input{width:100%;padding:13px 16px;background:rgba(255,255,255,.03);border:1px solid rgba(201,168,76,.2);color:var(--white);font-family:'Tajawal',sans-serif;font-size:14px;outline:none;transition:.3s;}
.form-input:focus{border-color:var(--gold);background:rgba(201,168,76,.05);}
.form-input::placeholder{color:rgba(245,240,232,.2);}
.submit-btn{width:100%;padding:15px;background:transparent;border:1px solid rgba(201,168,76,.5);color:var(--white);font-family:'Tajawal',sans-serif;font-size:15px;font-weight:700;letter-spacing:2px;text-transform:uppercase;cursor:pointer;transition:.4s;position:relative;overflow:hidden;margin-top:8px;}
.submit-btn::before{content:'';position:absolute;inset:0;background:var(--gold);transform:translateX(-100%);transition:.4s;z-index:0;}
.submit-btn:hover::before{transform:translateX(0);}
.submit-btn:hover{color:var(--dark);}
.submit-btn span{position:relative;z-index:1;}
.msg{padding:12px 16px;margin-bottom:20px;font-size:13px;text-align:center;}
.msg-error{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.3);color:#fca5a5;}
.msg-success{background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.3);color:#86efac;}
.or-divider{display:flex;align-items:center;gap:12px;margin:20px 0;opacity:.3;}
.or-line{flex:1;height:1px;background:var(--gold);}
.or-text{font-size:11px;letter-spacing:2px;color:var(--gold);}
.form-section{display:none;}
.form-section.active{display:block;}
.footer{background:var(--dark2);border-top:1px solid rgba(201,168,76,.1);padding:25px 60px;display:flex;justify-content:space-between;align-items:center;}
.footer-logo{font-family:'Playfair Display',serif;font-size:18px;color:var(--gold);letter-spacing:2px;}
.footer-copy{font-size:11px;color:var(--gray);letter-spacing:1px;}
@media(max-width:600px){.navbar{padding:16px 20px;}.nav-links{gap:16px;}.card{margin:0 10px;}.card-header{padding:30px 24px 0;}.tabs{margin:0 24px;}.form-body{padding:25px 24px 30px;}.footer{padding:20px;flex-direction:column;gap:10px;text-align:center;}}
</style>
</head>
<body>
<div class="cursor" id="cursor"></div>
<div class="cursor-ring" id="cursor-ring"></div>

<header class="navbar">
    <a href="index.html" class="logo">🍽️ <span>Foodies</span></a>
    <nav class="nav-links">
        <a href="index.html">Home</a>
        <a href="menu.php">Menu</a>
        <a href="offers.html">Offers</a>
        <a href="Contact.html">Contact</a>
    </nav>
</header>

<div class="page">
    <div class="card">
        <div class="card-header">
            <div class="card-icon">🍽️</div>
            <div class="card-title">أهلاً في <em>Foodies</em></div>
            <div class="card-sub">Your Culinary Journey Begins</div>
        </div>
        <div class="tabs">
            <button class="tab-btn <?php echo $activeTab=='login'?'active':'';?>" id="btn-login" onclick="showTab('login')">دخول</button>
            <button class="tab-btn <?php echo $activeTab=='register'?'active':'';?>" id="btn-register" onclick="showTab('register')">حساب جديد</button>
        </div>
        <div class="form-body">
            <?php if($error): ?><div class="msg msg-error">⚠️ <?php echo $error;?></div><?php endif;?>
            <?php if($success): ?><div class="msg msg-success">✅ <?php echo $success;?></div><?php endif;?>

            <!-- دخول -->
            <div class="form-section <?php echo $activeTab=='login'?'active':'';?>" id="section-login">
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">رقم الهاتف</label>
                        <input type="text" name="phone" class="form-input" placeholder="0550 000 000" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">كلمة السر</label>
                        <input type="password" name="password" class="form-input" placeholder="••••••••" required>
                    </div>
                    <button type="submit" name="login" class="submit-btn"><span>🔑 دخول</span></button>
                </form>
                <div class="or-divider"><div class="or-line"></div><div class="or-text">أو</div><div class="or-line"></div></div>
                <button class="submit-btn" onclick="showTab('register')" style="border-color:rgba(201,168,76,.2);"><span>✨ إنشاء حساب جديد</span></button>
            </div>

            <!-- تسجيل — بدون خانة المنطقة -->
            <div class="form-section <?php echo $activeTab=='register'?'active':'';?>" id="section-register">
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">الاسم الكامل</label>
                        <input type="text" name="name" class="form-input" placeholder="اسمك هنا" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">العنوان</label>
                        <input type="text" name="address" class="form-input" placeholder="حيّك وشارعك" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">رقم الهاتف</label>
                        <input type="text" name="phone" class="form-input" placeholder="0550 000 000" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">كلمة السر</label>
                        <input type="password" name="password" class="form-input" placeholder="••••••••" required>
                    </div>
                    <button type="submit" name="register" class="submit-btn"><span>🍽️ إنشاء الحساب</span></button>
                </form>
                <div class="or-divider"><div class="or-line"></div><div class="or-text">أو</div><div class="or-line"></div></div>
                <button class="submit-btn" onclick="showTab('login')" style="border-color:rgba(201,168,76,.2);"><span>🔑 عندي حساب — دخول</span></button>
            </div>
        </div>
    </div>
</div>

<footer class="footer">
    <div class="footer-logo">🍽️ Foodies</div>
    <div class="footer-copy">© 2025 Foodies Restaurant — قالمة، الجزائر</div>
</footer>

<script>
const cursor=document.getElementById('cursor'),ring=document.getElementById('cursor-ring');
document.addEventListener('mousemove',e=>{cursor.style.left=e.clientX-6+'px';cursor.style.top=e.clientY-6+'px';ring.style.left=e.clientX-18+'px';ring.style.top=e.clientY-18+'px';});
document.querySelectorAll('a,button').forEach(el=>{el.addEventListener('mouseenter',()=>{cursor.style.transform='scale(2)';ring.style.transform='scale(1.5)';});el.addEventListener('mouseleave',()=>{cursor.style.transform='scale(1)';ring.style.transform='scale(1)';});});
function showTab(tab){document.querySelectorAll('.form-section').forEach(s=>s.classList.remove('active'));document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));document.getElementById('section-'+tab).classList.add('active');document.getElementById('btn-'+tab).classList.add('active');}
</script>
</body>
</html>