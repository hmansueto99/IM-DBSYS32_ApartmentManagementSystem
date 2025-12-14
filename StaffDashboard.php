<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit();
}

include('oci_connect.php');

// Get statistics
$total_tenants_sql = "SELECT COUNT(*) AS TOTAL FROM TENANT";
$total_tenants_stmt = oci_parse($conn, $total_tenants_sql);
oci_execute($total_tenants_stmt);
$total_tenants = oci_fetch_assoc($total_tenants_stmt)['TOTAL'];
oci_free_statement($total_tenants_stmt);

$pending_maintenance_sql = "SELECT COUNT(*) AS TOTAL FROM Maintenance WHERE Status IN ('Pending', 'In Progress')";
$pending_maintenance_stmt = oci_parse($conn, $pending_maintenance_sql);
oci_execute($pending_maintenance_stmt);
$pending_maintenance = oci_fetch_assoc($pending_maintenance_stmt)['TOTAL'];
oci_free_statement($pending_maintenance_stmt);

$my_tasks_sql = "SELECT COUNT(*) AS TOTAL FROM Maintenance WHERE StaffID = :staff_id";
$my_tasks_stmt = oci_parse($conn, $my_tasks_sql);
oci_bind_by_name($my_tasks_stmt, ":staff_id", $_SESSION['user_id']);
oci_execute($my_tasks_stmt);
$my_tasks = oci_fetch_assoc($my_tasks_stmt)['TOTAL'];
oci_free_statement($my_tasks_stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background: #f4f6f9; }
        .sidebar {
            height: 100vh;
            background-color: #1f2937;
            padding-top: 20px;
            position: fixed;
            overflow-y: auto;
        }
        .sidebar a {
            color: #cbd5e1;
            text-decoration: none;
            display: block;
            padding: 12px 20px;
        }
        .sidebar a:hover {
            background: #374151;
            color: #fff;
        }
        .main-content {
            margin-left: 16.66%;
            padding: 20px;
        }
    </style>
</head>

<body>

<div class="container-fluid">
    <div class="row">

        <!-- SIDEBAR -->
        <div class="col-md-2 sidebar">
            <h4 class="text-white text-center mb-4">Staff Panel</h4>
            <a href="#overview">Dashboard</a>
            <a href="#apartments">Apartments</a>
            <a href="#tenants">Tenants</a>
            <a href="#maintenance">Maintenance</a>
            <a href="logout.php" class="text-danger">Logout</a>
        </div>

        <!-- MAIN CONTENT -->
        <div class="col-md-10 main-content">

            <!-- NAVBAR -->
            <nav class="navbar bg-white shadow-sm p-3 mb-4 rounded" id="overview">
                <h4 class="m-0">Staff Dashboard</h4>
                <span class="text-muted">Welcome, <?php echo htmlspecialchars($_SESSION['email']); ?></span>
            </nav>

            <!-- DASHBOARD CARDS -->
            <div class="row mb-4">
                <div class="col-md-4 mb-3">
                    <div class="card p-3 shadow-sm">
                        <h6>Total Tenants</h6>
                        <h2 class="text-primary"><?php echo $total_tenants; ?></h2>
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <div class="card p-3 shadow-sm">
                        <h6>Pending Maintenance</h6>
                        <h2 class="text-danger"><?php echo $pending_maintenance; ?></h2>
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <div class="card p-3 shadow-sm">
                        <h6>My Assigned Tasks</h6>
                        <h2 class="text-info"><?php echo $my_tasks; ?></h2>
                    </div>
                </div>
            </div>

            <!-- APARTMENTS TABLE -->
            <div class="card shadow-sm mb-4" id="apartments">
                <div class="card-header bg-success text-white">
                    Available Apartments
                </div>
                <div class="card-body">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Building</th>
                                <th>Unit</th>
                                <th>Floor</th>
                                <th>Monthly Rent</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $apt_sql = "SELECT * FROM Apartment ORDER BY BuildingName, UnitNumber";
                            $apt_stmt = oci_parse($conn, $apt_sql);
                            oci_execute($apt_stmt);
                            
                            while ($apt = oci_fetch_assoc($apt_stmt)) {
                                $badge = $apt['STATUS'] == 'Vacant' ? 'bg-success' : 'bg-danger';
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($apt['BUILDINGNAME']) . "</td>";
                                echo "<td>" . htmlspecialchars($apt['UNITNUMBER']) . "</td>";
                                echo "<td>" . htmlspecialchars($apt['FLOORNUMBER']) . "</td>";
                                echo "<td>₱" . number_format($apt['MONTHLYRENT'], 2) . "</td>";
                                echo "<td><span class='badge {$badge}'>" . htmlspecialchars($apt['STATUS']) . "</span></td>";
                                echo "</tr>";
                            }
                            
                            oci_free_statement($apt_stmt);
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TENANTS TABLE -->
            <div class="card shadow-sm mb-4" id="tenants">
                <div class="card-header bg-info text-white">
                    Tenant List
                </div>
                <div class="card-body">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Unit</th>
                                <th>Email</th>
                                <th>Contact</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $tenant_sql = "SELECT T.*, A.BuildingName, A.UnitNumber 
                                         FROM TENANT T 
                                         LEFT JOIN Apartment A ON T.ApartmentID = A.ApartmentID";
                            $tenant_stmt = oci_parse($conn, $tenant_sql);
                            oci_execute($tenant_stmt);
                            
                            while ($tenant = oci_fetch_assoc($tenant_stmt)) {
                                $unit = $tenant['BUILDINGNAME'] && $tenant['UNITNUMBER'] 
                                      ? htmlspecialchars($tenant['BUILDINGNAME']) . " - " . htmlspecialchars($tenant['UNITNUMBER'])
                                      : "Not Assigned";
                                      
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($tenant['FULLNAME']) . "</td>";
                                echo "<td>" . $unit . "</td>";
                                echo "<td>" . htmlspecialchars($tenant['EMAIL']) . "</td>";
                                echo "<td>" . htmlspecialchars($tenant['PHONENUMBER']) . "</td>";
                                echo "</tr>";
                            }
                            
                            oci_free_statement($tenant_stmt);
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- MAINTENANCE SECTION -->
            <div class="card shadow-sm" id="maintenance">
                <div class="card-header bg-warning d-flex justify-content-between align-items-center">
                    <span>Maintenance Requests</span>
                    <button class="btn btn-dark btn-sm" data-bs-toggle="modal" data-bs-target="#addMaintenanceModal">
                        + Add Task
                    </button>
                </div>
                <div class="card-body">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tenant</th>
                                <th>Unit</th>
                                <th>Description</th>
                                <th>Date</th>
                                <th>Cost</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $maint_sql = "SELECT M.*, T.FULLNAME AS TENANT_NAME, 
                                         A.BuildingName, A.UnitNumber 
                                         FROM Maintenance M
                                         LEFT JOIN TENANT T ON M.TenantID = T.TENANTID
                                         LEFT JOIN Apartment A ON M.ApartmentID = A.ApartmentID
                                         ORDER BY M.RequestDate DESC";
                            $maint_stmt = oci_parse($conn, $maint_sql);
                            oci_execute($maint_stmt);
                            
                            while ($maint = oci_fetch_assoc($maint_stmt)) {
                                $status_badge = '';
                                switch($maint['STATUS']) {
                                    case 'Pending': $status_badge = 'bg-warning text-dark'; break;
                                    case 'In Progress': $status_badge = 'bg-info'; break;
                                    case 'Completed': $status_badge = 'bg-success'; break;
                                }
                                
                                $unit = $maint['BUILDINGNAME'] && $maint['UNITNUMBER'] 
                                      ? htmlspecialchars($maint['BUILDINGNAME']) . " - " . htmlspecialchars($maint['UNITNUMBER'])
                                      : "N/A";
                                      
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($maint['MAINTENANCEID']) . "</td>";
                                echo "<td>" . htmlspecialchars($maint['TENANT_NAME']) . "</td>";
                                echo "<td>" . $unit . "</td>";
                                echo "<td>" . htmlspecialchars($maint['DESCRIPTION']) . "</td>";
                                echo "<td>" . date('M d, Y', strtotime($maint['REQUESTDATE'])) . "</td>";
                                echo "<td>₱" . number_format($maint['COST'] ? $maint['COST'] : 0, 2) . "</td>";
                                echo "<td><span class='badge {$status_badge}'>" . htmlspecialchars($maint['STATUS']) . "</span></td>";
                                echo "<td>
                                        <button class='btn btn-sm btn-primary' data-bs-toggle='modal' 
                                                data-bs-target='#updateMaintenanceModal' 
                                                onclick='setMaintenanceId(" . $maint['MAINTENANCEID'] . ")'>
                                            Update
                                        </button>
                                      </td>";
                                echo "</tr>";
                            }
                            
                            oci_free_statement($maint_stmt);
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- ADD MAINTENANCE MODAL -->
<div class="modal fade" id="addMaintenanceModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5>Add Maintenance Task</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="add_maintenance_staff.php">
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Apartment</label>
                        <select name="apartment_id" class="form-select" required>
                            <option value="">-- Select Apartment --</option>
                            <?php
                            $apt_list_sql = "SELECT ApartmentID, BuildingName, UnitNumber FROM Apartment";
                            $apt_list_stmt = oci_parse($conn, $apt_list_sql);
                            oci_execute($apt_list_stmt);
                            
                            while ($apt = oci_fetch_assoc($apt_list_stmt)) {
                                echo "<option value='" . $apt['APARTMENTID'] . "'>" 
                                   . htmlspecialchars($apt['BUILDINGNAME']) . " - " 
                                   . htmlspecialchars($apt['UNITNUMBER']) . "</option>";
                            }
                            oci_free_statement($apt_list_stmt);
                            ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label>Estimated Cost (₱)</label>
                        <input type="number" step="0.01" name="cost" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- UPDATE MAINTENANCE MODAL -->
<div class="modal fade" id="updateMaintenanceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">Update Maintenance Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="update_maintenance_staff.php">
                <div class="modal-body">
                    <input type="hidden" name="maintenance_id" id="maintenance_id">
                    
                    <div class="mb-3">
                        <label>Status</label>
                        <select name="status" class="form-select" required>
                            <option value="Pending">Pending</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Completed">Completed</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label>Cost (₱)</label>
                        <input type="number" step="0.01" name="cost" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-warning">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function setMaintenanceId(id) {
    document.getElementById('maintenance_id').value = id;
}
</script>

</body>
</html>