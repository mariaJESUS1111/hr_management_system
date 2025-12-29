<?php
include 'db.php';

// 1. Pagination and Search settings
$limit = 50; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$where_clause = "";
if (!empty($search)) {
    $where_clause = "WHERE name LIKE '%$search%' OR telephone LIKE '%$search%'";
}

// Sorting logic
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'id_desc';
$allowed_sorts = ['id_asc','id_desc','name_asc','name_desc','tel'];
if (!in_array($sort, $allowed_sorts)) $sort = 'id_desc';
switch ($sort) {
    case 'id_asc': $order_by = 'id ASC'; break;
    case 'id_desc': $order_by = 'id DESC'; break;
    case 'name_asc': $order_by = 'name ASC'; break;
    case 'name_desc': $order_by = 'name DESC'; break;
    case 'tel': $order_by = 'telephone ASC'; break;
    default: $order_by = 'id DESC'; break;
} 

// 2. Fetch workers with Total Vacation Days calculation
$sql = "SELECT w.id, w.name, w.telephone, 
        DATE_FORMAT(w.hiring_date, '%d-%m-%Y') AS h_date, 
        DATE_FORMAT(w.birth_date, '%d-%m-%Y') AS b_date,
        w.hiring_date, w.birth_date,
        (SELECT COUNT(*) FROM vacations WHERE worker_id = w.id) AS vac_count
        FROM workers w $where_clause 
        ORDER BY $order_by LIMIT $limit OFFSET $offset";

$result = mysqli_query($conn, $sql);
$workers = mysqli_fetch_all($result, MYSQLI_ASSOC);

// 3. Calculate pages
$count_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM workers $where_clause");
$total_workers = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_workers / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR System - Workers List</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <style>
        body { background-color: #f4f7f6; }
        .container { margin-top: 50px; }
        .card { border-radius: 15px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .btn-add { background-color: #2c3e50; color: white; border-radius: 20px; }
        .table-info { background-color: #d1ecf1 !important; }
        
        /* Modal UI Improvements */
        .modal-body label {
            font-weight: 600;
            margin-bottom: 5px;
            color: #34495e;
            font-size: 0.9rem;
        }
        .form-control, .form-select {
            border-radius: 8px;
            padding: 10px;
            border: 1px solid #dce4ec;
        }

        /* FIX: Ensures the date boxes match the text boxes perfectly in width and alignment */
        .flatpickr-wrapper {
            display: block !important;
            width: 100% !important;
        }
        .flatpickr-input { 
            width: 100% !important; 
        }

        #vacationForm {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #e9ecef;
        }
        .sortable-indicator { font-size: 0.8em; color: #666; }
    </style>
</head>
<body>

<div class="container">
    <div class="card p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Workers Management (<?php echo $total_workers; ?>)</h2>
            <button class="btn btn-add" id="addWorkerBtn">+ Add New Worker</button>
        </div>

        <form method="GET" class="row mb-3">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search by name or telephone..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-3">
                <select name="sort" class="form-select">
                    <option value="id_desc"<?php if($sort=='id_desc') echo ' selected'; ?>>ID (Newest First)</option>
                    <option value="id_asc"<?php if($sort=='id_asc') echo ' selected'; ?>>ID (Oldest First)</option>
                    <option value="name_asc"<?php if($sort=='name_asc') echo ' selected'; ?>>Name (A → Z)</option>
                    <option value="name_desc"<?php if($sort=='name_desc') echo ' selected'; ?>>Name (Z → A)</option>
                    <option value="tel"<?php if($sort=='tel') echo ' selected'; ?>>Telephone</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-info w-100">Apply</button>
            </div>
        </form>

        <table class="table table-hover mt-3">
            <thead class="table-info">
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Telephone</th>
                    <th>Hiring Date</th>
                    <th>Birth Date</th>
                    <th>Vacations</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="workersTableBody">
                <?php if (count($workers) > 0): ?>
                    <?php foreach ($workers as $worker): ?>
                    <tr>
                        <td><?php echo $worker['id']; ?></td>
                        <td><?php echo $worker['name']; ?></td>
                        <td><?php echo $worker['telephone']; ?></td>
                        <td><?php echo $worker['h_date']; ?></td>
                        <td><?php echo $worker['b_date']; ?></td>
                        <td><span class="badge bg-secondary"><?php echo $worker['vac_count'] ?? 0; ?> Vacations</span></td>
                        <td>
                            <button class="btn btn-sm "  style="background-color: paleturquoise;"         onclick='openEditModal(<?php echo json_encode($worker); ?>)'> ✍🏻</button>
                            <button class="btn btn-sm"   style="background-color:indianred;"                                                  onclick="deleteWorker(<?php echo $worker['id']; ?>)">🗑️</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center">No workers found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <nav>
            <ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php if($page == $i) echo 'active'; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>"><?php echo $i; ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
</div>

<div class="modal fade" id="workerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Worker Management</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="workerForm" class="mb-4">
                    <input type="hidden" name="id" id="workerId">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label>Full Name</label>
                            <input type="text" name="name" id="workerName" class="form-control" placeholder="Enter full name" required>
                        </div>
                        <div class="col-md-6">
                            <label>Telephone</label>
                            <input type="text" name="telephone" id="workerTel" class="form-control" placeholder="01xxxxxxxxx" required>
                        </div>
                        <div class="col-md-6">
                            <label>Hiring Date</label>
                            <input type="text" name="hiring_date" id="workerHiring" class="form-control date-picker-main" placeholder="Select Date" required>
                        </div>
                        <div class="col-md-6">
                            <label>Birth Date</label>
                            <input type="text" name="birth_date" id="workerBirth" class="form-control date-picker-main" placeholder="Select Date" required>
                        </div>
                        <div class="col-12 text-center">
                            <button type="submit" id="submitWorkerBtn" class="btn btn-primary w-50 fw-bold py-2 mt-2">Save Worker Info</button>
                        </div>
                    </div>
                </form>

                <div id="vacationSection" style="display:none;">
                    <hr class="my-4">
                    <h5 class="mb-3 fw-bold text-primary">Add Vacation & History</h5>
                    
                    <form id="vacationForm">
                        <input type="hidden" name="worker_id" id="v_worker_id">
                        <div class="row g-2">
                            <div class="col-md-3">
                                <label>Type</label>
                                <select name="type" class="form-select" required>
                                    <option value="Annual">Annual</option>
                                    <option value="Sick">Sick</option>
                                    <option value="Unpaid">Unpaid Leave</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label>Start Date</label>
                                <input type="text" name="start_date" class="form-control v-datepicker" placeholder="Start" required>
                            </div>
                            <div class="col-md-3">
                                <label>End Date</label>
                                <input type="text" name="end_date" class="form-control v-datepicker" placeholder="End" required>
                            </div>
                            <div class="col-md-2">
                                <label>Reason</label>
                                <input type="text" name="reason" class="form-control" placeholder="Optional">
                            </div>
                            <div class="col-md-1 d-flex align-items-end">
                                <button type="submit" class="btn btn-success w-100 py-2">Add</button>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive mt-4">
                        <table class="table table-hover align-middle border">
                            <thead class="table-light">
                                <tr>
                                    <th>From</th><th>To</th><th>Type</th><th>Reason</th><th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody id="vacationTableBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<script>
    const bootstrapModal = new bootstrap.Modal(document.getElementById('workerModal'));

    // Config for User Friendly Dropdown Calendars
    const datePickerConfig = {
        dateFormat: "Y-m-d", 
        altInput: true,      
        altFormat: "d/m/Y",  
        monthSelectorType: "dropdown",
        yearSelectorType: "dropdown",
        static: true 
    };

    const mainPickers = flatpickr(".date-picker-main", datePickerConfig);
    const vPickers = flatpickr(".v-datepicker", datePickerConfig);

    document.getElementById('addWorkerBtn').addEventListener('click', function() {
        document.getElementById('workerForm').reset();
        document.getElementById('workerId').value = '';
        mainPickers.forEach(fp => fp.clear());
        document.getElementById('vacationSection').style.display = 'none';
        document.getElementById('modalTitle').innerText = "Add New Worker";
        document.getElementById('submitWorkerBtn').innerText = "Save New Worker";
        bootstrapModal.show();
    });

    function openEditModal(worker) {
        document.getElementById('workerId').value = worker.id;
        document.getElementById('workerName').value = worker.name;
        document.getElementById('workerTel').value = worker.telephone;
        
        mainPickers[0].setDate(worker.hiring_date);
        mainPickers[1].setDate(worker.birth_date);

        document.getElementById('modalTitle').innerText = "Edit Worker Info & Vacations";
        document.getElementById('submitWorkerBtn').innerText = "Update Worker Info";
        document.getElementById('vacationSection').style.display = 'block';
        document.getElementById('v_worker_id').value = worker.id;
        loadVacations(worker.id);
        
        bootstrapModal.show();
    }

    document.getElementById('workerForm').addEventListener('submit', function(e) {
        e.preventDefault();
        fetch('save_worker.php', { method: 'POST', body: new FormData(this) })
        .then(res => res.json()).then(data => {
            if(data.status === 'success') {
                Swal.fire('Success!', data.message, 'success').then(() => location.reload());
            } else {
                Swal.fire({ icon: 'error', title: 'Oops...', text: data.message });
            }
        });
    });

    function sortTable(column) {
        const tbody = document.getElementById('workersTableBody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        if (!rows.length) return;
        const colIndex = column === 'name' ? 1 : 2;
        const header = document.getElementById(column === 'name' ? 'th-name' : 'th-tel');
        let dir = header.dataset.sortDir || 'asc';
        dir = dir === 'asc' ? 'desc' : 'asc';
        header.dataset.sortDir = dir;

        rows.sort((a, b) => {
            const aText = a.children[colIndex].textContent.trim().toLowerCase();
            const bText = b.children[colIndex].textContent.trim().toLowerCase();
            let cmp = column === 'tel' ? 
                (aText.replace(/\D/g, '') || '0').localeCompare(bText.replace(/\D/g, '') || '0', undefined, {numeric: true}) : 
                aText.localeCompare(bText);
            return dir === 'asc' ? cmp : -cmp;
        });

        tbody.innerHTML = '';
        rows.forEach(r => tbody.appendChild(r));
        const ind = header.querySelector('.sortable-indicator');
        if (ind) ind.textContent = dir === 'asc' ? ' ▲' : ' ▼';
    }

    function loadVacations(workerId) {
        fetch('get_vacations.php?worker_id=' + workerId)
        .then(res => res.json())
        .then(data => {
            let html = '';
            data.forEach(v => {
                html += `<tr>
                    <td>${v.s_date}</td> <td>${v.e_date}</td>
                    <td><span class="badge bg-info text-dark">${v.type}</span></td>
                    <td>${v.reason || '-'}</td>
                    <td><button class="btn btn-sm btn-danger" onclick="deleteVacation(${v.id}, ${workerId})">Delete</button></td>
                </tr>`;
            });
            document.getElementById('vacationTableBody').innerHTML = html || '<tr><td colspan="5" class="text-center">No vacations recorded</td></tr>';
        });
    }

    document.getElementById('vacationForm').addEventListener('submit', function(e) {
        e.preventDefault();
        fetch('save_vacation.php', { method: 'POST', body: new FormData(this) })
        .then(res => res.json()).then(data => {
            if(data.status === 'success') {
                Swal.fire({ icon: 'success', title: 'Saved!', timer: 1500, showConfirmButton: false });
                loadVacations(document.getElementById('v_worker_id').value);
                this.reset();
                vPickers.forEach(fp => fp.clear());
            } else {
                Swal.fire({ icon: 'warning', title: 'Invalid Date', text: data.message });
            }
        });
    });

    function deleteWorker(id) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This will delete the worker and all their vacations!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete!'
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('id', id);
                fetch('delete_worker.php', { method: 'POST', body: formData })
                .then(res => res.json()).then(data => {
                    if(data.status === 'success') { location.reload(); }
                });
            }
        });
    }

    function deleteVacation(id, workerId) {
        if(confirm('Delete this record?')) {
            const formData = new FormData();
            formData.append('id', id);
            fetch('delete_vacation.php', { method: 'POST', body: formData })
            .then(res => res.json()).then(() => loadVacations(workerId));
        }
    }
</script>
</body>
</html>