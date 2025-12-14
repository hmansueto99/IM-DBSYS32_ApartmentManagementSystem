<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

include('oci_connect.php');

// Handle tenant assignment
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['assign_tenant'])) {
    $tenant_id = trim($_POST['tenant_id']);
    $apartment_id = trim($_POST['apartment_id']);
    
    // Assign tenant to apartment
    $update_tenant_sql = "UPDATE TENANT SET ApartmentID = :apartment_id WHERE TENANTID = :tenant_id";
    $update_tenant_stmt = oci_parse($conn, $update_tenant_sql);
    oci_bind_by_name($update_tenant_stmt, ":apartment_id", $apartment_id);
    oci_bind_by_name($update_tenant_stmt, ":tenant_id", $tenant_id);
    
    if (oci_execute($update_tenant_stmt)) {
        // Update apartment status to Occupied
        $update_apt_sql = "UPDATE Apartment SET Status = 'Occupied' WHERE ApartmentID = :apartment_id";
        $update_apt_stmt = oci_parse($conn, $update_apt_sql);
        oci_bind_by_name($update_apt_stmt, ":apartment_id", $apartment_id);
        oci_execute($update_apt_stmt);
        
        oci_commit($conn);
        oci_free_statement($update_apt_stmt);
    }
    
    oci_free_statement($update_tenant_stmt);
    
    header("Location: AdminDashboard.php#assign");
    exit();
}

// Handle tenant unassignment
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['unassign_tenant'])) {
    $tenant_id = trim($_POST['tenant_id']);
    $apartment_id = trim($_POST['apartment_id']);
    
    // Remove tenant from apartment
    $update_tenant_sql = "UPDATE TENANT SET ApartmentID = NULL WHERE TENANTID = :tenant_id";
    $update_tenant_stmt = oci_parse($conn, $update_tenant_sql);
    oci_bind_by_name($update_tenant_stmt, ":tenant_id", $tenant_id);
    
    if (oci_execute($update_tenant_stmt)) {
        // Update apartment status to Vacant
        $update_apt_sql = "UPDATE Apartment SET Status = 'Vacant' WHERE ApartmentID = :apartment_id";
        $update_apt_stmt = oci_parse($conn, $update_apt_sql);
        oci_bind_by_name($update_apt_stmt, ":apartment_id", $apartment_id);
        oci_execute($update_apt_stmt);
        
        oci_commit($conn);
        oci_free_statement($update_apt_stmt);
    }
    
    oci_free_statement($update_tenant_stmt);
    
    header("Location: AdminDashboard.php#assign");
    exit();
}

// Get statistics
$total_tenants_sql = "SELECT COUNT(*) AS TOTAL FROM TENANT";
$total_tenants_stmt = oci_parse($conn, $total_tenants_sql);
oci_execute($total_tenants_stmt);
$total_tenants = oci_fetch_assoc($total_tenants_stmt)['TOTAL'];
oci_free_statement($total_tenants_stmt);

$vacant_units_sql = "SELECT COUNT(*) AS TOTAL FROM Apartment WHERE Status = 'Vacant'";
$vacant_units_stmt = oci_parse($conn, $vacant_units_sql);
oci_execute($vacant_units_stmt);
$vacant_units = oci_fetch_assoc($vacant_units_stmt)['TOTAL'];
oci_free_statement($vacant_units_stmt);

$total_revenue_sql = "SELECT SUM(MonthlyRent) AS TOTAL FROM Apartment WHERE Status = 'Occupied'";
$total_revenue_stmt = oci_parse($conn, $total_revenue_sql);
oci_execute($total_revenue_stmt);
$total_revenue_row = oci_fetch_assoc($total_revenue_stmt);
$total_revenue = $total_revenue_row['TOTAL'] ? $total_revenue_row['TOTAL'] : 0;
oci_free_statement($total_revenue_stmt);

$pending_maintenance_sql = "SELECT COUNT(*) AS TOTAL FROM Maintenance WHERE Status = 'Pending'";
$pending_maintenance_stmt = oci_parse($conn, $pending_maintenance_sql);
oci_execute($pending_maintenance_stmt);
$pending_maintenance = oci_fetch_assoc($pending_maintenance_stmt)['TOTAL'];
oci_free_statement($pending_maintenance_stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #f4f6f9;
        }
        .sidebar {
            height: 100vh;
            background: #343a40;
            padding-top: 20px;
            position: fixed;
            overflow-y: auto;
        }
        .sidebar a {
            color: #dadada;
            display: block;
            padding: 12px 20px;
            text-decoration: none;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #495057;
            color: #fff;
        }
        .dashboard-card {
            border-radius: 12px;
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
            <h4 class="text-white text-center mb-4">Admin Panel</h4>
            <a href="#overview" class="active">Dashboard</a>
            <a href="#apartments">Apartments</a>
            <a href="#tenants">Tenants</a>
            <a href="#assign">Assign Tenants</a>
            <a href="#maintenance">Maintenance</a>
            <a href="logout.php" class="text-danger">Logout</a>
        </div>

        <!-- MAIN CONTENT -->
        <div class="col-md-10 main-content">

            <!-- TOP NAV -->
            <nav class="navbar navbar-light bg-white shadow-sm mb-4 p-3 rounded" id="overview">
                <h4 class="m-0">Dashboard Overview</h4>
                <span class="text-muted">Welcome, <?php echo htmlspecialchars($_SESSION['email']); ?></span>
            </nav>

            <!-- DASHBOARD CARDS -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="card dashboard-card shadow-sm p-3">
                        <h6>Total Tenants</h6>
                        <h2 class="text-primary"><?php echo $total_tenants; ?></h2>
                    </div>
                </div>

                <div class="col-md-3 mb-3">
                    <div class="card dashboard-card shadow-sm p-3">
                        <h6>Vacant Units</h6>
                        <h2 class="text-success"><?php echo $vacant_units; ?></h2>
                    </div>
                </div>

                <div class="col-md-3 mb-3">
                    <div class="card dashboard-card shadow-sm p-3">
                        <h6>Monthly Revenue</h6>
                        <h2 class="text-success">₱<?php echo number_format($total_revenue, 2); ?></h2>
                    </div>
                </div>

                <div class="col-md-3 mb-3">
                    <div class="card dashboard-card shadow-sm p-3">
                        <h6>Pending Maintenance</h6>
                        <h2 class="text-danger"><?php echo $pending_maintenance; ?></h2>
                    </div>
                </div>
            </div>

            <!-- APARTMENTS TABLE -->
            <div class="card shadow-sm mb-4" id="apartments">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <span>Apartment Units</span>
                    <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#addApartmentModal">
                        + Add Apartment
                    </button>
                </div>

                <div class="card-body">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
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
                                echo "<td>" . htmlspecialchars($apt['APARTMENTID']) . "</td>";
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
                    Tenants
                </div>
                <div class="card-body">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Unit</th>
                                <th>Contact</th>
                                <th>Move-in Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $tenant_sql = "SELECT T.*, A.BuildingName, A.UnitNumber 
                                         FROM TENANT T 
                                         LEFT JOIN Apartment A ON T.ApartmentID = A.ApartmentID 
                                         ORDER BY T.MOVEINDATE DESC";
                            $tenant_stmt = oci_parse($conn, $tenant_sql);
                            oci_execute($tenant_stmt);
                            
                            while ($tenant = oci_fetch_assoc($tenant_stmt)) {
                                $unit = $tenant['BUILDINGNAME'] && $tenant['UNITNUMBER'] 
                                      ? htmlspecialchars($tenant['BUILDINGNAME']) . " - " . htmlspecialchars($tenant['UNITNUMBER'])
                                      : "Not Assigned";
                                      
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($tenant['FULLNAME']) . "</td>";
                                echo "<td>" . htmlspecialchars($tenant['EMAIL']) . "</td>";
                                echo "<td>" . $unit . "</td>";
                                echo "<td>" . htmlspecialchars($tenant['PHONENUMBER']) . "</td>";
                                echo "<td>" . htmlspecialchars($tenant['MOVEINDATE']) . "</td>";
                                echo "</tr>";
                            }
                            
                            oci_free_statement($tenant_stmt);
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ASSIGN TENANT SECTION -->
            <div class="card shadow-sm mb-4" id="assign">
                <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                    <span>Assign Tenants to Apartments</span>
                    <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#assignTenantModal">
                        + Assign Tenant
                    </button>
                </div>
                <div class="card-body">
                    <h5>Current Assignments</h5>
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Tenant</th>
                                <th>Building</th>
                                <th>Unit</th>
                                <th>Monthly Rent</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $assigned_sql = "SELECT T.TENANTID, T.FULLNAME, A.APARTMENTID, A.BuildingName, 
                                            A.UnitNumber, A.MonthlyRent 
                                            FROM TENANT T 
                                            INNER JOIN Apartment A ON T.ApartmentID = A.ApartmentID";
                            $assigned_stmt = oci_parse($conn, $assigned_sql);
                            oci_execute($assigned_stmt);
                            
                            while ($row = oci_fetch_assoc($assigned_stmt)) {
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['FULLNAME']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['BUILDINGNAME']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['UNITNUMBER']) . "</td>";
                                echo "<td>₱" . number_format($row['MONTHLYRENT'], 2) . "</td>";
                                echo "<td>
                                        <form method='POST' action='unassign_tenant.php' style='display:inline;'>
                                            <input type='hidden' name='tenant_id' value='" . $row['TENANTID'] . "'>
                                            <input type='hidden' name='apartment_id' value='" . $row['APARTMENTID'] . "'>
                                            <button type='submit' class='btn btn-sm btn-danger' 
                                                    onclick='return confirm(\"Remove this tenant from the apartment?\")'>
                                                Unassign
                                            </button>
                                        </form>
                                      </td>";
                                echo "</tr>";
                            }
                            
                            oci_free_statement($assigned_stmt);
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- MAINTENANCE TABLE -->
            <div class="card shadow-sm mb-4" id="maintenance">
                <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                    <span>Maintenance Requests</span>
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
                                <th>Payment</th>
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
                                
                                $payment_badge = $maint['PAYMENTSTATUS'] == 'Paid' ? 'bg-success' : 'bg-danger';
                                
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
                                echo "<td><span class='badge {$payment_badge}'>" . htmlspecialchars($maint['PAYMENTSTATUS']) . "</span></td>";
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

<!-- ADD APARTMENT MODAL -->
<div class="modal fade" id="addApartmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Add New Apartment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="add_apartment.php">
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Building Name</label>
                        <input type="text" name="building" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Unit Number</label>
                        <input type="text" name="unit" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Floor Number</label>
                        <input type="number" name="floor" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Monthly Rent (₱)</label>
                        <input type="number" step="0.01" name="rent" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Add Apartment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ASSIGN TENANT MODAL -->
<div class="modal fade" id="assignTenantModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Assign Tenant to Apartment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="assign_tenant_process.php">
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Select Tenant (Unassigned)</label>
                        <select name="tenant_id" class="form-select" required>
                            <option value="">-- Select Tenant --</option>
                            <?php
                            $unassigned_sql = "SELECT * FROM TENANT WHERE ApartmentID IS NULL";
                            $unassigned_stmt = oci_parse($conn, $unassigned_sql);
                            oci_execute($unassigned_stmt);
                            
                            while ($tenant = oci_fetch_assoc($unassigned_stmt)) {
                                echo "<option value='" . $tenant['TENANTID'] . "'>" 
                                   . htmlspecialchars($tenant['FULLNAME']) . " (" 
                                   . htmlspecialchars($tenant['EMAIL']) . ")</option>";
                            }
                            oci_free_statement($unassigned_stmt);
                            ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label>Select Apartment (Vacant)</label>
                        <select name="apartment_id" class="form-select" required>
                            <option value="">-- Select Apartment --</option>
                            <?php
                            $vacant_sql = "SELECT * FROM Apartment WHERE Status = 'Vacant'";
                            $vacant_stmt = oci_parse($conn, $vacant_sql);
                            oci_execute($vacant_stmt);
                            
                            while ($apt = oci_fetch_assoc($vacant_stmt)) {
                                echo "<option value='" . $apt['APARTMENTID'] . "'>" 
                                   . htmlspecialchars($apt['BUILDINGNAME']) . " - Unit " 
                                   . htmlspecialchars($apt['UNITNUMBER']) . " (Floor " 
                                   . htmlspecialchars($apt['FLOORNUMBER']) . ") - ₱" 
                                   . number_format($apt['MONTHLYRENT'], 2) . "</option>";
                            }
                            oci_free_statement($vacant_stmt);
                            ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success">Assign</button>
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
            <form method="POST" action="update_maintenance.php">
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
                    
                    <div class="mb-3">
                        <label>Payment Status</label>
                        <select name="payment_status" class="form-select" required>
                            <option value="Unpaid">Unpaid</option>
                            <option value="Paid">Paid</option>
                        </select>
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