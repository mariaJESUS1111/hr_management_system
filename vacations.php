<?php
// Display errors to help debug issues
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'db.php';

// 1. Ensure worker ID is received
$worker_id = isset($_GET['worker_id']) ? (int)$_GET['worker_id'] : 0;

if ($worker_id <= 0) {
    die("Error: Invalid Worker ID. <a href='index.php'>Go Back</a>");
}

// 2. Fetch worker name - ensure table 'workers' and column 'name'
$query = "SELECT name FROM workers WHERE id = $worker_id";
$worker_res = mysqli_query($conn, $query);

if (!$worker_res) {
    die("Database Query Failed: " . mysqli_error($conn));
}

$worker = mysqli_fetch_assoc($worker_res);

if (!$worker) {
    die("Worker not found in database! <a href='index.php'>Go Back</a>");
}

// 3. Fetch vacations
$vac_res = mysqli_query($conn, "SELECT *, 
            DATE_FORMAT(start_date, '%d-%m-%Y') as s_date, 
            DATE_FORMAT(end_date, '%d-%m-%Y') as e_date 
            FROM vacations WHERE worker_id = $worker_id ORDER BY start_date DESC");
$vacations = $vac_res ? mysqli_fetch_all($vac_res, MYSQLI_ASSOC) : [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Vacations - <?php echo htmlspecialchars($worker['name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7f6; padding: 50px 0; }
        .card { border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); border: none; }
        .table-info { background-color: #d1ecf1 !important; }
    </style>
</head>
<body>

<div class="container">
    <div class="card p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold">Vacations: <span class="text-primary"><?php echo htmlspecialchars($worker['name']); ?></span></h3>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">← Back to Workers</a>
        </div>

        <form id="vacationForm" class="row g-2 mb-4 p-3 bg-light rounded shadow-sm border">
            <input type="hidden" name="worker_id" value="<?php echo $worker_id; ?>">
            <div class="col-md-3">
                <label class="form-label small fw-bold">Start Date</label>
                <input type="date" name="start_date" id="start_date" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">End Date</label>
                <input type="date" name="end_date" id="end_date" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold">Reason</label>
                <input type="text" name="reason" class="form-control" placeholder="Vacation reason...">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-success w-100 fw-bold">Add Vacation</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Reason</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($vacations) > 0): ?>
                        <?php foreach($vacations as $v): ?>
                        <tr>
                            <td><?php echo $v['s_date']; ?></td>
                            <td><?php echo $v['e_date']; ?></td>
                            <td><?php echo htmlspecialchars($v['reason']); ?></td>
                            <td>
                                <button class="btn btn-sm btn-danger" onclick="deleteVacation(<?php echo $v['id']; ?>)">Delete</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">No vacation history found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.getElementById('vacationForm').onsubmit = function(e) {
        e.preventDefault();
        
        const start = document.getElementById('start_date').value;
        const end = document.getElementById('end_date').value;

        if (new Date(start) > new Date(end)) {
            alert("Error: Start date must be before end date.");
            return;
        }

        fetch('save_vacation.php', {
            method: 'POST',
            body: new FormData(this)
        })
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                location.reload();
            } else {
                alert(data.message);
            }
        })
        .catch(err => {
            console.error(err);
            alert("Check if save_vacation.php exists and is working.");
        });
    };

    function deleteVacation(id) {
        if(confirm('Delete this record?')) {
            const formData = new FormData();
            formData.append('id', id);
            fetch('delete_vacation.php', { method: 'POST', body: formData })
            .then(() => location.reload());
        }
    }
</script>
</body>
</html>