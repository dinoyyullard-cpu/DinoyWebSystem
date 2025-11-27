<?php
session_start();
require "config.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);
    $confirm_password = trim($_POST["confirm_password"]);
    $email = trim($_POST["email"]);

    // Basic validations
    if (empty($username) || empty($password) || empty($confirm_password) || empty($email)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Check if username or email exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetchColumn() > 0) {
            $error = "Username or email already exists.";
        } else {
            // Insert new user - default role 'user'
            $stmt = $pdo->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, 'user')");
            // Password stored in plain text per your existing code - strongly recommend hashing in real use!
            $stmt->execute([$username, $password, $email]);
            $success = "Account created successfully! You can now <a href='login.php'>login</a>.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>RUSI Register</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
<style>
    body {
        background: #111;
        font-family: 'Poppins', sans-serif;
    }
    .rusi-card {
        background: #FFD400;
        border-radius: 15px;
        padding: 2rem;
        max-width: 450px;
        width: 100%;
        box-shadow: 0 0 20px rgba(0,0,0,0.6);
    }
    .rusi-card h3 {
        color: #111;
        font-weight: 700;
        margin-bottom: 1.5rem;
    }
    .rusi-input {
        border-radius: 10px;
        padding: 12px;
        border: 1px solid #000;
        padding-right: 40px;
    }
    .rusi-btn {
        background: #111;
        color: #FFD400;
        font-weight: 700;
        border-radius: 10px;
        width: 100%;
    }
    .rusi-btn:hover {
        opacity: 0.9;
        background: #000;
        color: #FFD400;
    }
    .back-link {
        color: #111;
        font-weight: 600;
        text-decoration: none;
    }
    .back-link:hover {
        text-decoration: underline;
    }
    .password-wrapper {
        position: relative;
    }
    .toggle-password {
        position: absolute;
        top: 50%;
        right: 12px;
        transform: translateY(-50%);
        cursor: pointer;
        color: #111;
        font-size: 1.2rem;
    }
</style>
</head>
<body class="d-flex align-items-center justify-content-center" style="height:100vh;">

<div class="rusi-card text-center">
    <h3>Create Account</h3>

    <?php if($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php elseif($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <form method="POST" action="register.php">
        <div class="mb-3 text-start">
            <input type="text" name="username" class="form-control rusi-input" placeholder="Username" required>
        </div>
        <div class="mb-3 text-start">
            <input type="email" name="email" class="form-control rusi-input" placeholder="Email" required>
        </div>
        <div class="mb-3 password-wrapper text-start">
            <input type="password" id="password" name="password" class="form-control rusi-input" placeholder="Password" required>
            <i class="fa-solid fa-motorcycle toggle-password" id="togglePassword" title="Show/Hide Password"></i>
        </div>
        <div class="mb-3 password-wrapper text-start">
            <input type="password" id="confirm_password" name="confirm_password" class="form-control rusi-input" placeholder="Confirm Password" required>
            <i class="fa-solid fa-motorcycle toggle-password" id="toggleConfirmPassword" title="Show/Hide Password"></i>
        </div>
        <button type="submit" class="btn rusi-btn">Register</button>
    </form>

    <div class="mt-3">
        <a href="login.php" class="back-link">Already have an account? Login here</a>
    </div>

    <div class="mt-2">
        <a href="index.php" class="back-link">Back to Home</a>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  function toggleInputVisibility(toggleId, inputId) {
    const toggle = document.getElementById(toggleId);
    const input = document.getElementById(inputId);

    toggle.addEventListener('click', () => {
      const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
      input.setAttribute('type', type);
      toggle.classList.toggle('active');
    });
  }

  toggleInputVisibility('togglePassword', 'password');
  toggleInputVisibility('toggleConfirmPassword', 'confirm_password');
</script>
</body>
</html>
