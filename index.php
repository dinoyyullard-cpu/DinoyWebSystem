<?php
require 'config.php';
session_start();


function go($p) {
    header("Location: ?page=$p");
    exit;
}


if ($_SERVER["REQUEST_METHOD"] === "POST") {

   
    if (isset($_POST["submit_reservation"])) {
        $motorcycle_id = (int)$_POST["motorcycle_id"];
        $quantity = (int)$_POST["quantity"];
        $reservation_date = $_POST["reservation_date"];
        $customer_name = trim($_POST["customer_name"]);
        $customer_email = trim($_POST["customer_email"]);
        $customer_phone = trim($_POST["customer_phone"]);

  
        if (strlen($customer_name) > 50) die("Full name cannot exceed 50 characters.");
        if ($quantity < 1 || $quantity > 99) die("Quantity must be between 1 and 99.");
        if (strtotime($reservation_date) < strtotime(date("Y-m-d"))) die("Reservation date cannot be in the past.");
        if (!preg_match('/^\d{11}$/', $customer_phone)) die("Phone number must be exactly 11 digits.");

       
        $stmt = $pdo->prepare("SELECT stock FROM motorcycles WHERE id = ?");
        $stmt->execute([$motorcycle_id]);
        $stock = (int)$stmt->fetchColumn();
        if ($quantity > $stock) die("Not enough stock for this reservation.");

       
        $stmt = $pdo->prepare("
            INSERT INTO reservations 
                (motorcycle_id, quantity, reservation_date, name, email, phone, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'Pending')
        ");
        $stmt->execute([
            $motorcycle_id,
            $quantity,
            $reservation_date,
            $customer_name,
            $customer_email,
            $customer_phone
        ]);

        go("my_reservations");
    }

   
    if (isset($_POST["submit_loan"])) {
        $loan_motorcycle_id = (int)$_POST["loan_motorcycle_id"];
        $loan_name = trim($_POST["loan_name"]);
        $loan_email = trim($_POST["loan_email"]);
        $loan_phone = trim($_POST["loan_phone"]);
        $loan_terms = intval($_POST["loan_terms"]);

        if (!preg_match('/^\d{11}$/', $loan_phone)) die("Phone number must be exactly 11 digits.");

       
        $stmt = $pdo->prepare("SELECT price FROM motorcycles WHERE id = ?");
        $stmt->execute([$loan_motorcycle_id]);
        $price = (float)$stmt->fetchColumn();

        $monthly_payment = $price / $loan_terms;

      
        $stmt = $pdo->prepare("
            INSERT INTO loans 
                (motorcycle_id, name, email, phone, terms, monthly_payment, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'Pending')
        ");
        $stmt->execute([
            $loan_motorcycle_id,
            $loan_name,
            $loan_email,
            $loan_phone,
            $loan_terms,
            $monthly_payment
        ]);

        go("loans_process.php");
    }
}

$page = $_GET['page'] ?? 'home';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Rusi Motorcycles</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root { --rusi-black:#000; --rusi-gold:#FFD700; --rusi-light:#f4f7f9; }
body { font-family: 'Poppins', sans-serif; background: var(--rusi-light); }
#sidebar { min-height:100vh; background: var(--rusi-black); color:#fff; transition:.3s; }
#sidebar .sidebar-header img { width:120px; border-radius:50%; background:#fff; padding:5px; cursor:pointer; }
#sidebar .sidebar-header h2 { color: var(--rusi-gold); margin-top:10px; font-weight:700; }
#sidebar a { color:#fff; text-decoration:none; margin-bottom:5px; display:block; padding:10px 15px; border-radius:6px; }
#sidebar a:hover, #sidebar a.active { background: var(--rusi-gold); color: var(--rusi-black); font-weight:600; }
.header { background: var(--rusi-gold); padding:15px 25px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 5px rgba(0,0,0,0.2); }
.header h1 { color:#000; font-size:1.3rem; }
.header .btn { font-weight:600; }
.header .btn.logout { background:red; color:#fff; }
.main { padding:25px; }
.motorcycle-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:18px; margin-top:20px; }
.moto-card { background:#fff; border-radius:12px; padding:12px; box-shadow:0 6px 15px rgba(0,0,0,0.08); text-align:center; }
.moto-card img { width:100%; height:150px; object-fit:cover; border-radius:8px; background:#eee; }
.moto-name { font-weight:700; margin-bottom:4px; }
.moto-model { color:#666; font-size:.9rem; margin-bottom:6px; }
.moto-price { font-weight:800; color:#000; margin-bottom:6px; }
.moto-card button { background: var(--rusi-black); color: var(--rusi-gold); border:none; padding:8px 12px; border-radius:8px; cursor:pointer; font-weight:700; }
.table-container { overflow-x:auto; margin-top:20px; }
.status-pill { padding:6px 10px; border-radius:999px; color:#fff; font-weight:700; font-size:.9rem; }

.modal .modal-content { background: var(--rusi-black); color:#fff; border-radius:12px; padding:20px; max-width:520px; margin:80px auto; }
.modal-content h2 { color: var(--rusi-gold); }
.modal-content input, .modal-content select { background:#111; border:1px solid #fff; color:#fff; border-radius:6px; padding:10px; width:100%; margin-top:6px; }
.modal-content button { background: var(--rusi-gold); color:#000; border:none; padding:10px 14px; border-radius:6px; font-weight:700; margin-top:12px; cursor:pointer; }

/* ============================
   MODAL ANIMATIONS (Added)
   ============================ */
.modal {
    animation: modalFadeIn .35s ease forwards;
    backdrop-filter: blur(3px);
}
.modal-content {
    transform: translateY(-40px);
    opacity:0;
    animation: modalSlideDown .4s ease forwards;
}
@keyframes modalFadeIn {
    from { background: rgba(0,0,0,0); }
    to { background: rgba(0,0,0,0.6); }
}
@keyframes modalSlideDown {
    from { transform: translateY(-40px); opacity:0; }
    to { transform: translateY(0); opacity:1; }
}

@media (max-width: 820px) {
    #sidebar { position: fixed; top: 0; left: -260px; width: 260px; height: 100vh; z-index: 9999; transition: 0.3s ease; }
    #sidebar.active { left: 0; }
    .d-flex { flex-direction: column !important; }
    .header-links { display: flex; flex-direction: column; gap: 10px; align-items: flex-end; }
    .header-links .btn { width: auto; }
    .main { padding: 18px !important; }
}
</style>
</head>
<body>

<button class="btn btn-dark d-md-none m-2 position-fixed" style="z-index:10000;" onclick="toggleSidebar()">
    <i class="fa-solid fa-bars"></i>
</button>

<div class="d-flex">
    <div id="sidebar" class="p-3">
        <div class="sidebar-header text-center mb-3">
            <a href="?page=home"><img src="https://playerendgame.github.io/mp1retroridehub/files/Logos/rusi.png" alt="logo"></a>
            <h2>RUSI MOTORCYCLES</h2>
        </div>

        <?php $active = "active"; ?>
        <a href="?page=home" class="<?= $page=='home' ? $active : '' ?>"><i class="fa-solid fa-house me-2"></i> Home</a>
        <a href="?page=motorcycles" class="<?= $page=='motorcycles' ? $active : '' ?>"><i class="fa-solid fa-motorcycle me-2"></i> Motorcycle Reservation</a>
        <a href="?page=loan" class="<?= $page=='loan' ? $active : '' ?>"><i class="fa-solid fa-hand-holding-dollar me-2"></i> Loan Unit</a>
        <a href="?page=about" class="<?= $page=='about' ? $active : '' ?>"><i class="fa-solid fa-circle-info me-2"></i> About Us</a>
        <a href="?page=contact" class="<?= $page=='contact' ? $active : '' ?>"><i class="fa-solid fa-envelope me-2"></i> Contact</a>

        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="?page=my_reservations" class="<?= $page=='my_reservations' ? $active : '' ?>"><i class="fa-solid fa-list-check me-2"></i> My Reservations</a>
            <a href="?page=my_loans" class="<?= $page=='my_loans' ? $active : '' ?>"><i class="fa-solid fa-money-bill-wave me-2"></i> My Loans</a>
            <a href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Logout</a>
        <?php endif; ?>

        <?php if (isset($_SESSION['admin_id'])): ?>
            <a href="?page=admin" class="<?= $page=='admin' ? $active : '' ?>"><i class="fa-solid fa-gear me-2"></i> Admin Dashboard</a>
            <a href="#" onclick="openAddModal()"><i class="fa-solid fa-plus me-2"></i> Add Motorcycle</a>
            <a href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Logout</a>
        <?php endif; ?>
    </div>

    <div class="flex-grow-1">
        <div class="header d-flex justify-content-between align-items-center">
            <h1>
                <?= $page === 'motorcycles' ? "Motorcycle Reservation" : ($page === 'loan' ? "Loan Unit" : ($page === 'about' ? "About Us" : ($page === 'contact' ? "Contact Us" : "Home"))) ?>
            </h1>
            <div class="header-links">
                <?php if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])): ?>
                    <a href="login.php" class="btn btn-dark">Login</a>
                <?php else: ?>
                    <?php if (isset($_SESSION['admin_id'])): ?>
                        <a href="?page=admin" class="btn btn-dark">Admin</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="main container-fluid">
        <?php
        switch ($page) {
            case 'home':
                echo '<div class="bg-warning rounded p-4 d-flex align-items-center gap-3 shadow flex-wrap">
                        <div class="flex-grow-1">
                            <h2>RUSI Motorcycles</h2>
                            <p>RUSI Motorcycles can help you loan or reserve the unit you dream of. Fast approval, easy payments, and trusted quality.</p>
                            <a href="?page=motorcycles" class="btn btn-dark fw-bold">Get Started</a>
                        </div>
                        <img src="https://playerendgame.github.io/mp1retroridehub/files/Logos/rusi.png" style="width:220px;max-width:40%;"></div>';
                break;

            case 'motorcycles':
                $bikes = $pdo->query("SELECT * FROM motorcycles ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
                echo '<h2>Available Motorcycles</h2><div class="motorcycle-grid">';
                foreach($bikes as $b){
                    $imgPath = "uploads/" . ($b['image'] ?? '');
                    $img = (!empty($b['image']) && file_exists($imgPath)) ? $imgPath : 'https://via.placeholder.com/400x300?text=No+Image';
                    echo '<div class="moto-card">
                            <img src="'.htmlspecialchars($img).'" alt="'.htmlspecialchars($b['name']).'">
                            <div class="moto-name">'.htmlspecialchars($b['name']).'</div>
                            <div class="moto-model">'.htmlspecialchars($b['model']).'</div>
                            <div class="moto-price">₱'.number_format($b['price'],2).'</div>
                            <div class="stock">Stock: '.htmlspecialchars($b['stock']).'</div>';
                    if (isset($_SESSION['user_id'])){
                        echo '<button onclick="reserve('.(int)$b['id'].', '.(int)$b['stock'].')">Reserve</button>';
                    } else {
                        echo '<a href="login.php"><button class="btn btn-dark">Login to Reserve</button></a>';
                    }
                    echo '</div>';
                }
                echo '</div>';
                break;

            case 'loan':
                $bikes = $pdo->query("SELECT * FROM motorcycles ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
                echo '<h2>Apply for Loan</h2><div class="motorcycle-grid">';
                foreach($bikes as $b){
                    $imgPath = "uploads/" . ($b['image'] ?? '');
                    $img = (!empty($b['image']) && file_exists($imgPath)) ? $imgPath : 'https://via.placeholder.com/400x300?text=No+Image';
                    echo '<div class="moto-card">
                            <img src="'.htmlspecialchars($img).'" alt="'.htmlspecialchars($b['name']).'">
                            <div class="moto-name">'.htmlspecialchars($b['name']).'</div>
                            <div class="moto-model">'.htmlspecialchars($b['model']).'</div>
                            <div class="moto-price">₱'.number_format($b['price'],2).'</div>';
                    if (isset($_SESSION['user_id'])){
                        echo '<button onclick="loan('.(int)$b['id'].')">Apply for Loan</button>';
                    } else {
                        echo '<a href="login.php"><button class="btn btn-dark">Login to Apply</button></a>';
                    }
                    echo '</div>';
                }
                echo '</div>';
                break;

            case 'my_reservations':
                if (!isset($_SESSION['user_email'])) break;
                $stmt = $pdo->prepare("SELECT r.*, m.name AS moto_name FROM reservations r LEFT JOIN motorcycles m ON r.motorcycle_id = m.id WHERE r.email = ? ORDER BY r.id DESC");
                $stmt->execute([$_SESSION['user_email']]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo '<h2>Your Reservations</h2><div class="table-container"><table class="table table-striped">
                        <thead class="table-dark"><tr>
                            <th>Motorcycle</th><th>Quantity</th><th>Reservation Date</th><th>Status</th>
                        </tr></thead><tbody>';
                if ($rows) {
                    foreach ($rows as $r) {
                        $status = htmlspecialchars($r['status']);
                        $color = ($status === 'Approved') ? 'green' : (($status === 'Declined') ? 'red' : 'orange');
                        echo "<tr>
                            <td>".htmlspecialchars($r['moto_name'] ?? 'Unit #' . $r['motorcycle_id'])."</td>
                            <td>".htmlspecialchars($r['quantity'])."</td>
                            <td>".htmlspecialchars($r['reservation_date'])."</td>
                            <td><span class='status-pill' style='background:$color;'>$status</span></td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='4' class='text-center'>No reservations yet.</td></tr>";
                }
                echo '</tbody></table></div>';
                break;

            case 'my_loans':
                if (!isset($_SESSION['user_email'])) break;
                $stmt = $pdo->prepare("SELECT l.*, m.name AS moto_name FROM loans l LEFT JOIN motorcycles m ON l.motorcycle_id = m.id WHERE l.email = ? ORDER BY l.id DESC");
                $stmt->execute([$_SESSION['user_email']]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo '<h2>Your Loans</h2><div class="table-container"><table class="table table-striped">
                        <thead class="table-dark"><tr>
                            <th>Motorcycle</th><th>Monthly Payment</th><th>Months</th><th>Status</th>
                        </tr></thead><tbody>';
                if ($rows) {
                    foreach ($rows as $r) {
                        $status = htmlspecialchars($r['status']);
                        $color = ($status === 'Approved') ? 'green' : (($status === 'Declined') ? 'red' : 'orange');
                        echo "<tr>
                            <td>".htmlspecialchars($r['moto_name'] ?? 'Unit #' . $r['motorcycle_id'])."</td>
                            <td>₱".number_format($r['monthly_payment'],2)."</td>
                            <td>".htmlspecialchars($r['terms'])."</td>
                            <td><span class='status-pill' style='background:$color;'>$status</span></td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='4' class='text-center'>No loans yet.</td></tr>";
                }
                echo '</tbody></table></div>';
                break;

            case 'about':
                echo '<h2>About Us</h2><p>Welcome to RUSI Motorcycles! We provide top-quality motorcycles for reservation and loan, helping you get the ride of your dreams.</p>';
                break;

            case 'contact':
                echo '<h2>Contact Us</h2><p>Email: info@rusimotorcycles.com</p><p>Phone: +63 995 028 6676</p><p>Address: RUSI Bansalan, Davao Del Sur</p>';
                break;

            default:
                echo '<h2>Page not found</h2><p>The page you are looking for does not exist.</p>';
        }
        ?>
        </div>
    </div>
</div>


<div id="reserveModal" class="modal" style="display:none;">
    <div class="modal-content">
        <span class="close float-end" style="cursor:pointer;" onclick="closeReserveModal()">&times;</span>
        <h2>Reserve Motorcycle</h2>
        <form method="POST" onsubmit="return validateReservationForm()">
            <input type="hidden" id="reserve_motorcycle_id" name="motorcycle_id">
            <input type="text" id="customer_name" name="customer_name" placeholder="Full Name (max 50 chars)" maxlength="50" required>
            <input type="email" id="customer_email" name="customer_email" placeholder="Email" required>
            <input type="text" id="customer_phone" name="customer_phone" placeholder="Phone Number" required pattern="\d{11}" title="Phone number must be 11 digits">
            <input type="number" id="quantity" name="quantity" placeholder="Quantity (1-99)" min="1" max="99" required>
            <input type="date" id="reservation_date" name="reservation_date" required>
            <button type="submit" name="submit_reservation">Reserve</button>
        </form>
    </div>
</div>

<div id="loanModal" class="modal" style="display:none;">
    <div class="modal-content">
        <span class="close float-end" style="cursor:pointer;" onclick="closeLoanModal()">&times;</span>
        <h2>Apply for Loan</h2>
        <form method="POST">
            <input type="hidden" id="loan_motorcycle_id" name="loan_motorcycle_id">
            <input type="text" name="loan_name" placeholder="Full Name" required>
            <input type="email" name="loan_email" placeholder="Email" required>
            <input type="text" name="loan_phone" placeholder="Phone Number" required pattern="\d{11}" title="Phone number must be 11 digits">
            <input type="number" name="loan_terms" placeholder="Number of Months" min="1" required>
            <button type="submit" name="submit_loan">Apply</button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar() { document.getElementById('sidebar').classList.toggle('active'); }

let currentStock = 0;
function reserve(id, stock) {
    currentStock = stock;
    document.getElementById("reserve_motorcycle_id").value = id;
    document.getElementById("quantity").value = 1;
    document.getElementById("customer_name").value = '';
    document.getElementById("customer_email").value = '';
    document.getElementById("customer_phone").value = '';
    document.getElementById("reservation_date").value = '';

    const modal = document.getElementById("reserveModal");
    modal.style.display = "block";
}

function loan(id) {
    document.getElementById("loan_motorcycle_id").value = id;
    const modal = document.getElementById("loanModal");
    modal.style.display = "block";
}


function closeReserveModal() {
    const modal = document.getElementById("reserveModal");
    const content = modal.querySelector(".modal-content");

    content.style.animation = "modalSlideDown .4s ease reverse forwards";
    modal.style.animation = "modalFadeIn .35s ease reverse forwards";

    setTimeout(() => {
        modal.style.display = "none";
        content.style.animation = "";
        modal.style.animation = "";
    }, 300);
}

function closeLoanModal() {
    const modal = document.getElementById("loanModal");
    const content = modal.querySelector(".modal-content");

    content.style.animation = "modalSlideDown .4s ease reverse forwards";
    modal.style.animation = "modalFadeIn .35s ease reverse forwards";

    setTimeout(() => {
        modal.style.display = "none";
        content.style.animation = "";
        modal.style.animation = "";
    }, 300);
}

window.onclick = function(e) { 
    if (e.target === document.getElementById("reserveModal")) closeReserveModal(); 
    if (e.target === document.getElementById("loanModal")) closeLoanModal(); 
}

function validateReservationForm() {
    const quantity = Number(document.getElementById('quantity').value);
    const name = document.getElementById('customer_name').value.trim();
    const phone = document.getElementById('customer_phone').value.trim();
    const reservationDate = document.getElementById('reservation_date').value;

    if (name.length > 50) { alert("Full Name cannot exceed 50 characters."); return false; }
    if (quantity < 1 || quantity > 99) { alert("Quantity must be between 1 and 99."); return false; }
    if (quantity > currentStock) { alert("Quantity cannot exceed available stock (" + currentStock + ")."); return false; }
    if (!reservationDate) { alert("Please select a reservation date."); return false; }
    const today = new Date(); const selectedDate = new Date(reservationDate);
    today.setHours(0,0,0,0); selectedDate.setHours(0,0,0,0);
    if (selectedDate < today) { alert("Reservation date cannot be in the past."); return false; }
    if (!/^\d{11}$/.test(phone)) { alert("Phone number must be exactly 11 digits."); return false; }
    return true;
}
</script>
</body>
</html>
