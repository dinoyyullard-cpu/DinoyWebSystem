<?php
session_start();
require "config.php";

if (isset($_SESSION["role"])) {
    if ($_SESSION["role"] === "admin") {
        header("Location: admin.php");
        exit;
    } else {
        header("Location: index.php");
        exit;
    }
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && $password === $user["password"]) { 
      
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["role"] = $user["role"];
        $_SESSION["user_email"] = $user["email"]; 
        if ($user["role"] === "admin") {
            header("Location: admin.php");
            exit;
        } else {
            header("Location: index.php");
            exit;
        }
    } else {
        $error = "Invalid login!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>RUSI Login</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
<style>
body { background: #111; font-family: 'Poppins', sans-serif; }
.rusi-card { background: #FFD400; border-radius: 15px; padding: 2rem; max-width: 400px; width: 100%; box-shadow: 0 0 20px rgba(0,0,0,0.6); }
.rusi-card h3 { color: #111; font-weight: 700; margin-bottom: 1.5rem; }
.rusi-input { border-radius: 10px; padding: 12px; border: 1px solid #000; padding-right: 40px; }
.rusi-btn { background: #111; color: #FFD400; font-weight: 700; border-radius: 10px; width: 100%; }
.rusi-btn:hover { opacity: 0.9; background: #000; color: #FFD400; }
.back-link { color: #111; font-weight: 600; text-decoration: none; }
.back-link:hover { text-decoration: underline; }
.password-wrapper { position: relative; }
.toggle-password { position: absolute; top: 50%; right: 12px; transform: translateY(-50%); cursor: pointer; color: #111; font-size: 1.2rem; }
</style>
</head>
<body class="d-flex align-items-center justify-content-center" style="height:100vh;">

<div class="rusi-card text-center">
    <h3>RUSI Login</h3>

    <?php if($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <div class="mb-3">
            <input type="email" name="email" class="form-control rusi-input" placeholder="Email" required>
        </div>
        <div class="mb-3 password-wrapper">
            <input type="password" id="password" name="password" class="form-control rusi-input" placeholder="Password" required>
            <i class="fa-solid fa-motorcycle toggle-password" id="togglePassword" title="Show/Hide Password"></i>
        </div>
        <button type="submit" class="btn rusi-btn">Login</button>
    </form>

    <div class="mt-3">
        <a href="register.php" class="back-link">Create Account Here</a>
    </div>
    <div class="mt-2">
        <a href="login.php" class="back-link">Back to Home</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const togglePassword = document.getElementById('togglePassword');
const password = document.getElementById('password');
togglePassword.addEventListener('click', () => {
    const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
    password.setAttribute('type', type);
    togglePassword.classList.toggle('active');
});
</script>
</body>
</html>
