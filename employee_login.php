<?php
session_start();

if(isset($_SESSION['employee_logged'])){
    header("Location: employees.php");
    exit();
}

$error = "";

if(isset($_POST['login'])){
    $conn = new mysqli("localhost","root","","restaurant_db");
    $username = trim($_POST['username']);
    $password = md5(trim($_POST['password']));

    $stmt = $conn->prepare("SELECT id,name,role FROM employees WHERE username=? AND password=? AND status='active'");
    $stmt->bind_param("ss",$username,$password);
    $stmt->execute();
    $result = $stmt->get_result();
    $emp = $result->fetch_assoc();

    if($emp){
        $_SESSION['employee_logged'] = true;
        $_SESSION['emp_id']   = $emp['id'];
        $_SESSION['emp_name'] = $emp['name'];
        $_SESSION['emp_role'] = $emp['role'];
        header("Location: employees.php");
        exit();
    } else {
        $error = "اسم المستخدم أو كلمة المرور غير صحيحة";
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>دخول الموظفين — Foodies</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>
:root {
    --gold: #c9a84c;
    --dark: #0a0a0a;
    --dark2: #111111;
    --dark3: #1a1a1a;
    --white: #f5f0e8;
    --gray: #888;
}
* { margin:0; padding:0; box-sizing:border-box; }
body {
    background: var(--dark);
    color: var(--white);
    font-family: 'Tajawal', sans-serif;
    min-height: 100vh;
    display: flex; flex-direction: column;
}
.navbar {
    position: fixed; top:0; width:100%;
    background: rgba(10,10,10,0.92);
    backdrop-filter: blur(20px);
    padding: 18px 60px;
    display: flex; justify-content: space-between; align-items: center;
    z-index: 1000;
    border-bottom: 1px solid rgba(201,168,76,0.15);
}
.logo {
    font-family: 'Playfair Display', serif;
    font-size: 26px; color: var(--gold);
    letter-spacing: 2px; text-decoration: none;
}
.logo span { font-style: italic; }
.nav-links { display: flex; gap: 35px; }
.nav-links a {
    color: rgba(245,240,232,0.6);
    text-decoration: none; font-size: 13px;
    letter-spacing: 2px; text-transform: uppercase;
    font-weight: 500; transition: 0.3s;
}
.nav-links a:hover { color: var(--gold); }
.page {
    flex: 1;
    display: flex; align-items: center; justify-content: center;
    padding: 120px 20px 60px;
    position: relative; overflow: hidden;
}
.page::before {
    content: '';
    position: absolute; inset: 0;
    background:
        radial-gradient(ellipse at 20% 50%, rgba(201,168,76,0.05) 0%, transparent 60%),
        radial-gradient(ellipse at 80% 50%, rgba(201,168,76,0.05) 0%, transparent 60%);
}
.card {
    position: relative; z-index: 1;
    width: 100%; max-width: 440px;
    background: var(--dark2);
    border: 1px solid rgba(201,168,76,0.2);
    animation: fadeUp 0.8s ease forwards;
}
@keyframes fadeUp {
    from { opacity:0; transform: translateY(30px); }
    to   { opacity:1; transform: translateY(0); }
}
.card-header {
    padding: 40px 40px 30px;
    text-align: center;
    border-bottom: 1px solid rgba(201,168,76,0.1);
}
.card-icon { font-size: 44px; margin-bottom: 12px; display: block; }
.card-title {
    font-family: 'Playfair Display', serif;
    font-size: 30px; color: var(--white);
    margin-bottom: 6px;
}
.card-title em { color: var(--gold); font-style: italic; }
.card-sub {
    font-size: 11px; letter-spacing: 4px;
    text-transform: uppercase; color: var(--gold);
    opacity: 0.6;
}
.form-body { padding: 35px 40px 40px; }
.form-group { margin-bottom: 22px; }
.form-label {
    display: block;
    font-size: 10px; letter-spacing: 3px;
    text-transform: uppercase; color: var(--gold);
    opacity: 0.7; margin-bottom: 8px;
}
.input-wrap { position: relative; }
.input-icon {
    position: absolute; right: 14px; top: 50%;
    transform: translateY(-50%);
    font-size: 16px; opacity: 0.5;
    pointer-events: none;
}
.form-input {
    width: 100%; padding: 13px 44px 13px 16px;
    background: rgba(255,255,255,0.03);
    border: 1px solid rgba(201,168,76,0.2);
    color: var(--white);
    font-family: 'Tajawal', sans-serif;
    font-size: 14px; outline: none;
    transition: 0.3s;
}
.form-input:focus {
    border-color: var(--gold);
    background: rgba(201,168,76,0.05);
}
.form-input::placeholder { color: rgba(245,240,232,0.2); }
.submit-btn {
    width: 100%; padding: 15px;
    background: transparent;
    border: 1px solid rgba(201,168,76,0.5);
    color: var(--white);
    font-family: 'Tajawal', sans-serif;
    font-size: 15px; font-weight: 700;
    letter-spacing: 2px; text-transform: uppercase;
    cursor: pointer; transition: 0.4s;
    position: relative; overflow: hidden;
    margin-top: 6px;
}
.submit-btn::before {
    content: '';
    position: absolute; inset: 0;
    background: var(--gold);
    transform: translateX(-100%);
    transition: 0.4s; z-index: 0;
}
.submit-btn:hover::before { transform: translateX(0); }
.submit-btn:hover { color: var(--dark); }
.submit-btn span { position: relative; z-index: 1; }
.msg-error {
    padding: 12px 16px; margin-bottom: 20px;
    font-size: 13px; text-align: center;
    background: rgba(239,68,68,0.1);
    border: 1px solid rgba(239,68,68,0.3);
    color: #fca5a5;
}
.hints {
    margin-top: 20px;
    background: rgba(255,255,255,0.02);
    border: 1px solid rgba(201,168,76,0.1);
    padding: 16px;
}
.hints-title {
    font-size: 10px; letter-spacing: 3px;
    text-transform: uppercase; color: var(--gold);
    opacity: 0.5; margin-bottom: 12px;
}
.hint-row {
    display: flex; justify-content: space-between; align-items: center;
    padding: 8px 0;
    border-bottom: 1px solid rgba(255,255,255,0.03);
    font-size: 12px;
}
.hint-row:last-child { border-bottom: none; }
.hint-name { color: rgba(245,240,232,0.5); }
.hint-cred {
    font-family: monospace;
    color: var(--gold); opacity: 0.7;
    background: rgba(201,168,76,0.08);
    padding: 2px 8px; font-size: 11px;
}
.back-link { text-align: center; margin-top: 20px; }
.back-link a {
    color: rgba(245,240,232,0.3);
    font-size: 12px; letter-spacing: 1px;
    text-decoration: none; text-transform: uppercase;
    transition: 0.3s;
}
.back-link a:hover { color: var(--gold); }
.footer {
    background: var(--dark2);
    border-top: 1px solid rgba(201,168,76,0.1);
    padding: 25px 60px;
    display: flex; justify-content: space-between; align-items: center;
}
.footer-logo {
    font-family: 'Playfair Display', serif;
    font-size: 18px; color: var(--gold); letter-spacing: 2px;
}
.footer-copy { font-size: 11px; color: var(--gray); letter-spacing: 1px; }
@media(max-width:600px){
    .navbar { padding: 16px 20px; }
    .nav-links { gap: 16px; }
    .card { margin: 0 10px; }
    .card-header { padding: 30px 24px 24px; }
    .form-body { padding: 25px 24px 30px; }
    .footer { padding: 20px; flex-direction: column; gap: 10px; text-align: center; }
}
</style>
</head>
<body>

<header class="navbar">
    <a href="index.html" class="logo">🍽️ <span>Foodies</span></a>
    <nav class="nav-links">
        <a href="index.html">Home</a>
        <a href="menu.html">Menu</a>
        <a href="offers.html">Offers</a>
        <a href="Contact.html">Contact</a>
    </nav>
</header>

<div class="page">
    <div class="card">
        <div class="card-header">
            <span class="card-icon">🔐</span>
            <div class="card-title">بوابة <em>الموظفين</em></div>
            <div class="card-sub">Employee Portal — Foodies</div>
        </div>

        <div class="form-body">
            <?php if($error): ?>
            <div class="msg-error">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">اسم المستخدم</label>
                    <div class="input-wrap">
                        <span class="input-icon">👤</span>
                        <input type="text" name="username" class="form-input"
                               placeholder="أدخل اسم المستخدم" required autocomplete="off">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">كلمة المرور</label>
                    <div class="input-wrap">
                        <span class="input-icon">🔒</span>
                        <input type="password" name="password" class="form-input"
                               placeholder="••••••••" required>
                    </div>
                </div>
                <button type="submit" name="login" class="submit-btn">
                    <span>← دخول</span>
                </button>
            </form>

            <div class="hints">
                <div class="hints-title">🔑 حسابات تجريبية</div>
                <div class="hint-row">
                    <span class="hint-name">👨‍🍳 علي — شيف</span>
                    <span class="hint-cred">ali / 1234</span>
                </div>
                <div class="hint-row">
                    <span class="hint-name">🚗 محمد — توصيل</span>
                    <span class="hint-cred">med / 1234</span>
                </div>
                <div class="hint-row">
                    <span class="hint-name">سارة_موظفة محاسبة</span>
                    <span class="hint-cred">sara / 1234</span>
                </div>
            </div>

            <div class="back-link">
                <a href="index.html">← رجوع للموقع الرئيسي</a>
            </div>
        </div>
    </div>
</div>

<footer class="footer">
    <div class="footer-logo">🍽️ Foodies</div>
    <div class="footer-copy">© 2025 Foodies Restaurant — قالمة، الجزائر</div>
</footer>

</body>
</html>