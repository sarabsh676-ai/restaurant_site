<?php
session_start();
if(isset($_SESSION['admin_logged'])){ header("Location: admin_dashboard.php"); exit(); }

$error = "";
if(isset($_POST['login'])){
    $conn = new mysqli("localhost","root","","restaurant_db");
    $user = $conn->real_escape_string(trim($_POST['username']));
    $pass = md5(trim($_POST['password']));
    $res  = $conn->query("SELECT * FROM admins WHERE username='$user' AND password='$pass'");
    if($res->num_rows > 0){
        $admin = $res->fetch_assoc();
        $_SESSION['admin_logged'] = true;
        $_SESSION['admin_name']   = $admin['name'];
        header("Location: admin_dashboard.php"); exit();
    } else {
        $error = "اسم المستخدم أو كلمة المرور خاطئة";
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>دخول الأدمن — Foodies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>
:root{ --gold:#c9a84c; --dark:#0a0a0a; --dark2:#111111; --white:#f5f0e8; --gray:#888; }
*{margin:0;padding:0;box-sizing:border-box;}
body{ background:var(--dark); color:var(--white); font-family:'Tajawal',sans-serif; min-height:100vh; display:flex; flex-direction:column; }
.navbar{ position:fixed;top:0;width:100%; background:rgba(10,10,10,0.92); backdrop-filter:blur(20px); padding:18px 60px; display:flex;justify-content:space-between;align-items:center; z-index:1000; border-bottom:1px solid rgba(201,168,76,0.15); }
.logo{ font-family:'Playfair Display',serif; font-size:26px; color:var(--gold); letter-spacing:2px; text-decoration:none; }
.logo span{font-style:italic;}
.nav-links{display:flex;gap:35px;}
.nav-links a{ color:rgba(245,240,232,0.6); text-decoration:none; font-size:13px; letter-spacing:2px; text-transform:uppercase; font-weight:500; transition:0.3s; }
.nav-links a:hover{color:var(--gold);}
.page{ flex:1; display:flex;align-items:center;justify-content:center; padding:120px 20px 60px; position:relative;overflow:hidden; }
.page::before{ content:''; position:absolute;inset:0; background:radial-gradient(ellipse at 50% 50%, rgba(201,168,76,0.06) 0%, transparent 70%); }
.card{ position:relative;z-index:1; width:100%;max-width:440px; background:var(--dark2); border:1px solid rgba(201,168,76,0.2); animation:fadeUp 0.8s ease forwards; }
@keyframes fadeUp{ from{opacity:0;transform:translateY(30px);} to{opacity:1;transform:translateY(0);} }
.card-header{ padding:40px 40px 30px; text-align:center; border-bottom:1px solid rgba(201,168,76,0.1); }
.card-icon{font-size:44px;margin-bottom:12px;display:block;}
.card-title{ font-family:'Playfair Display',serif; font-size:30px; color:var(--white); margin-bottom:6px; }
.card-title em{color:var(--gold);font-style:italic;}
.card-sub{ font-size:11px;letter-spacing:4px;text-transform:uppercase;color:var(--gold);opacity:0.6; }
.form-body{padding:35px 40px 40px;}
.form-group{margin-bottom:22px;}
.form-label{ display:block; font-size:10px;letter-spacing:3px;text-transform:uppercase;color:var(--gold);opacity:0.7;margin-bottom:8px; }
.input-wrap{position:relative;}
.input-icon{ position:absolute;right:14px;top:50%;transform:translateY(-50%);font-size:16px;opacity:0.5;pointer-events:none; }
.form-input{ width:100%;padding:13px 44px 13px 16px; background:rgba(255,255,255,0.03); border:1px solid rgba(201,168,76,0.2); color:var(--white); font-family:'Tajawal',sans-serif; font-size:14px;outline:none;transition:0.3s; }
.form-input:focus{ border-color:var(--gold); background:rgba(201,168,76,0.05); }
.form-input::placeholder{color:rgba(245,240,232,0.2);}
.submit-btn{ width:100%;padding:15px; background:transparent; border:1px solid rgba(201,168,76,0.5); color:var(--white); font-family:'Tajawal',sans-serif; font-size:15px;font-weight:700;letter-spacing:2px;text-transform:uppercase; cursor:pointer;transition:0.4s; position:relative;overflow:hidden;margin-top:6px; }
.submit-btn::before{ content:'';position:absolute;inset:0;background:var(--gold);transform:translateX(-100%);transition:0.4s;z-index:0; }
.submit-btn:hover::before{transform:translateX(0);}
.submit-btn:hover{color:var(--dark);}
.submit-btn span{position:relative;z-index:1;}
.msg-error{ padding:12px 16px;margin-bottom:20px;font-size:13px;text-align:center; background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);color:#fca5a5; }
.hint-box{ margin-top:18px;background:rgba(255,255,255,0.02);border:1px solid rgba(201,168,76,0.1);padding:14px; }
.hint-title{font-size:10px;letter-spacing:3px;text-transform:uppercase;color:var(--gold);opacity:0.5;margin-bottom:10px;}
.hint-row{display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid rgba(255,255,255,0.03);font-size:12px;}
.hint-row:last-child{border-bottom:none;}
.hint-val{font-family:monospace;color:var(--gold);opacity:0.7;background:rgba(201,168,76,0.08);padding:2px 8px;font-size:11px;}
.back-link{text-align:center;margin-top:18px;}
.back-link a{color:rgba(245,240,232,0.3);font-size:12px;letter-spacing:1px;text-decoration:none;text-transform:uppercase;transition:0.3s;}
.back-link a:hover{color:var(--gold);}
.footer{ background:var(--dark2);border-top:1px solid rgba(201,168,76,0.1);padding:20px 60px;display:flex;justify-content:space-between;align-items:center; }
.footer-logo{font-family:'Playfair Display',serif;font-size:18px;color:var(--gold);letter-spacing:2px;}
.footer-copy{font-size:11px;color:var(--gray);letter-spacing:1px;}
</style>
</head>
<body>
<header class="navbar">
    <a href="index.html" class="logo">🍽️ <span>Foodies</span></a>
    <nav class="nav-links">
        <a href="index.html">Home</a>
        <a href="menu.html">Menu</a>
        <a href="employee_login.php">الموظفين</a>
    </nav>
</header>
<div class="page">
    <div class="card">
        <div class="card-header">
            <span class="card-icon">👑</span>
            <div class="card-title">بوابة <em>الأدمن</em></div>
            <div class="card-sub">Admin Portal — Foodies</div>
        </div>
        <div class="form-body">
            <?php if($error): ?><div class="msg-error">⚠️ <?php echo $error;?></div><?php endif;?>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">اسم المستخدم</label>
                    <div class="input-wrap">
                        <span class="input-icon">👤</span>
                        <input type="text" name="username" class="form-input" placeholder="admin" required autocomplete="off">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">كلمة المرور</label>
                    <div class="input-wrap">
                        <span class="input-icon">🔒</span>
                        <input type="password" name="password" class="form-input" placeholder="••••••••" required>
                    </div>
                </div>
                <button type="submit" name="login" class="submit-btn"><span>← دخول لوحة التحكم</span></button>
            </form>
            <div class="hint-box">
                <div class="hint-title">🔑 بيانات تجريبية</div>
                <div class="hint-row"><span>اسم المستخدم</span><span class="hint-val">admin</span></div>
                <div class="hint-row"><span>كلمة المرور</span><span class="hint-val">admin123</span></div>
            </div>
            <div class="back-link"><a href="index.html">← رجوع للموقع</a></div>
        </div>
    </div>
</div>
<footer class="footer">
    <div class="footer-logo">🍽️ Foodies</div>
    <div class="footer-copy">© 2025 Foodies Restaurant — قالمة، الجزائر</div>
</footer>
</body>
</html>