<?php
session_start();
require "config.php";

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit;
}



if (isset($_POST["add"])) {
    $name = $_POST["name"];
    $model = $_POST["model"];
    $price = $_POST["price"];
    $stock = $_POST["stock"];

    if (!is_dir("uploads")) mkdir("uploads", 0777, true);

    if (!empty($_FILES["image"]["name"])) {
        $imgName = time() . "_" . basename($_FILES["image"]["name"]);
        move_uploaded_file($_FILES["image"]["tmp_name"], "uploads/" . $imgName);
    } else $imgName = "";

    $stmt = $pdo->prepare("INSERT INTO motorcycles (name, model, price, stock, image) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $model, $price, $stock, $imgName]);
}

if (isset($_POST["update"])) {
    $stmt = $pdo->prepare("UPDATE motorcycles SET name=?, model=?, price=?, stock=? WHERE id=?");
    $stmt->execute([$_POST["name"], $_POST["model"], $_POST["price"], $_POST["stock"], $_POST["id"]]);
}

if (isset($_POST["delete"])) {
    $id = $_POST["id"];
    $stmt = $pdo->prepare("SELECT image FROM motorcycles WHERE id=?");
    $stmt->execute([$id]);
    $moto = $stmt->fetch();
    if ($moto && $moto["image"] && file_exists("uploads/" . $moto["image"])) @unlink("uploads/" . $moto["image"]);
    $stmt = $pdo->prepare("DELETE FROM motorcycles WHERE id=?");
    $stmt->execute([$id]);
}

$motos = $pdo->query("SELECT * FROM motorcycles ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$reserv = $pdo->query("SELECT r.*, m.name AS moto FROM reservations r LEFT JOIN motorcycles m ON m.id = r.motorcycle_id ORDER BY r.id DESC")->fetchAll(PDO::FETCH_ASSOC);
$loans = $pdo->query("SELECT l.*, m.name AS moto FROM loans l LEFT JOIN motorcycles m ON m.id = l.motorcycle_id ORDER BY l.id DESC")->fetchAll(PDO::FETCH_ASSOC);

function status_color($s) {
    switch (strtolower($s)) {
        case 'approved': return 'success';
        case 'declined': return 'danger';
        default: return 'warning';
    }
}



$page = $_GET["page"] ?? "home";
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>RUSI Admin Panel</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    body { background:#f8f9fa; }
    .sidebar {
        width: 250px;
        height: 100vh;
        position: fixed;
        background: #ffc107;
        padding-top: 20px;
    }
    .sidebar a {
        display: block;
        padding: 12px 20px;
        color: #000;
        font-weight: bold;
        text-decoration: none;
        border-radius: 6px;
        margin: 4px 12px;
    }
    .sidebar a.active, .sidebar a:hover {
        background: #000;
        color: #ffc107;
    }
    .content {
        margin-left: 260px;
        padding: 20px;
    }
</style>

</head>
<body>


<div class="sidebar">
    <h4 class="text-center fw-bold mb-4">RUSI MOTORCYCLES</h4>

    <a href="?page=home"        class="<?= $page=='home' ? 'active':'' ?>">Home</a>
    <a href="?page=inventory"   class="<?= $page=='inventory' ? 'active':'' ?>">Inventory</a>
    <a href="?page=reserv"      class="<?= $page=='reserv' ? 'active':'' ?>">Reservations</a>
    <a href="?page=loans"       class="<?= $page=='loans' ? 'active':'' ?>">Loans</a>

    <div class="text-center mt-5">
        <a href="logout.php" class="btn btn-dark w-75 text-warning fw-bold">Logout</a>
    </div>
</div>


<div class="content">

<?php if ($page == "home"): ?>
    <h2 class="fw-bold">Admin Dashboard</h2>
    <p>Welcome to RUSI admin control panel.</p>
<?php endif; ?>


<!-- INVENTORY PAGE -->
<?php if ($page == "inventory"): ?>
<h2 class="fw-bold mb-3">Motorcycle Inventory</h2>

<div class="card mb-4">
    <div class="card-header"><h5>Add Motorcycle</h5></div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="add" value="1">
            <div class="mb-3"><input type="text" name="name" class="form-control" placeholder="Model Name" required></div>
            <div class="mb-3"><input type="text" name="model" class="form-control" placeholder="Model Type" required></div>
            <div class="mb-3"><input type="number" step="0.01" name="price" class="form-control" placeholder="Price" required></div>
            <div class="mb-3"><input type="number" name="stock" class="form-control" placeholder="Stock" required></div>
            <div class="mb-3"><input type="file" name="image" class="form-control"></div>
            <button class="btn btn-warning fw-bold">Add</button>
        </form>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header"><h5>Motorcycle List</h5></div>
    <div class="card-body table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="table-warning">
                <tr>
                    <th>ID</th><th>Name</th><th>Model</th><th>Price</th><th>Stock</th><th>Image</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($motos as $m): ?>
                <tr>
                    <td><?= $m['id'] ?></td>
                    <td><?= htmlspecialchars($m['name']) ?></td>
                    <td><?= htmlspecialchars($m['model']) ?></td>
                    <td>₱<?= number_format($m['price'],2) ?></td>
                    <td><?= $m['stock'] ?></td>
                    <td>
                        <?php if ($m["image"] && file_exists("uploads/".$m["image"])): ?>
                            <img src="uploads/<?= $m['image'] ?>" width="70" class="img-thumbnail">
                        <?php else: ?>
                            <span class="text-muted">No Image</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-warning"
                                data-bs-toggle="modal"
                                data-bs-target="#editModal"
                                onclick='setEditModal(<?= json_encode($m) ?>)'>Edit</button>

                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete?');">
                            <input type="hidden" name="delete" value="1">
                            <input type="hidden" name="id" value="<?= $m['id'] ?>">
                            <button class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; ?>



<!-- RESERVATIONS PAGE -->
<?php if ($page == "reserv"): ?>
<h2 class="fw-bold mb-3">Motorcycle Reservations</h2>

<div class="card">
    <div class="card-body table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="table-warning">
                <tr>
                    <th>ID</th><th>Name</th><th>Motorcycle</th><th>Date</th><th>Status</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($reserv as $r): ?>
                <tr>
                    <td><?= $r['id'] ?></td>
                    <td><?= htmlspecialchars($r['name']) ?></td>
                    <td><?= htmlspecialchars($r['moto']) ?></td>
                    <td><?= htmlspecialchars($r['reservation_date']) ?></td>
                    <td><span class="badge bg-<?= status_color($r['status']) ?>"><?= $r['status'] ?></span></td>
                    <td>
                        <?php if($r['status']=="Pending"): ?>
                            <button class="btn btn-sm btn-success" onclick="updateReservation(<?= $r['id'] ?>,'Approved',this)">Approve</button>
                            <button class="btn btn-sm btn-danger" onclick="updateReservation(<?= $r['id'] ?>,'Declined',this)">Decline</button>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; ?>




<?php if ($page == "loans"): ?>
<h2 class="fw-bold mb-3">Loan Applications</h2>

<div class="card">
    <div class="card-body table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="table-warning">
                <tr>
                    <th>ID</th><th>Name</th><th>Motorcycle</th><th>Monthly</th><th>Months</th><th>Status</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($loans as $l): ?>
                <tr>
                    <td><?= $l['id'] ?></td>
                    <td><?= htmlspecialchars($l['name']) ?></td>
                    <td><?= htmlspecialchars($l['moto']) ?></td>
                    <td>₱<?= number_format($l['monthly_payment'],2) ?></td>
                    <td><?= $l['terms'] ?></td>
                    <td><span class="badge bg-<?= status_color($l['status']) ?>"><?= $l['status'] ?></span></td>
                    <td>
                        <?php if($l['status']=="Pending"): ?>
                            <button class="btn btn-sm btn-success" onclick="updateLoan(<?= $l['id'] ?>,'Approved',this)">Approve</button>
                            <button class="btn btn-sm btn-danger" onclick="updateLoan(<?= $l['id'] ?>,'Declined',this)">Decline</button>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; ?>


</div> <!-- END CONTENT -->


<div class="modal fade" id="editModal" tabindex="-1">
<div class="modal-dialog">
<div class="modal-content">

<form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="update" value="1">
    <input type="hidden" name="id" id="edit_id">

    <div class="modal-header">
        <h5>Edit Motorcycle</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>

    <div class="modal-body">
        <div class="mb-3"><input type="text" name="name" id="edit_name" class="form-control" required></div>
        <div class="mb-3"><input type="text" name="model" id="edit_model" class="form-control" required></div>
        <div class="mb-3"><input type="number" name="price" id="edit_price" step="0.01" class="form-control" required></div>
        <div class="mb-3"><input type="number" name="stock" id="edit_stock" class="form-control" required></div>
        <div class="mb-3"><input type="file" name="image" class="form-control"></div>
    </div>

    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button class="btn btn-warning fw-bold">Save</button>
    </div>
</form>

</div>
</div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
function setEditModal(m) {
    document.getElementById("edit_id").value = m.id;
    document.getElementById("edit_name").value = m.name;
    document.getElementById("edit_model").value = m.model;
    document.getElementById("edit_price").value = m.price;
    document.getElementById("edit_stock").value = m.stock;
}

function updateReservation(id, status, btn) {
    fetch(`update_reservation.php?id=${id}&status=${status}`)
    .then(r=>r.json())
    .then(data=>{
        if(data.success){
            const row = btn.closest("tr");
            let badge = row.querySelector(".badge");
            badge.textContent = status;
            badge.className = "badge bg-" + (status=="Approved" ? "success":"danger");
            row.querySelectorAll("button").forEach(b=>b.remove());
        }
    });
}

function updateLoan(id, status, btn) {
    fetch(`update_loan.php?id=${id}&status=${status}`)
    .then(r=>r.json())
    .then(data=>{
        if(data.success){
            const row = btn.closest("tr");
            let badge = row.querySelector(".badge");
            badge.textContent = status;
            badge.className = "badge bg-" + (status=="Approved" ? "success":"danger");
            row.querySelectorAll("button").forEach(b=>b.remove());
        }
    });
}
</script>

</body>
</html>
