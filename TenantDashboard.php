<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'tenant') {
    header("Location: login.php");
    exit();
}

include('oci_connect.php');

// Get tenant's apartment info
$apt_info_sql = "SELECT A.* FROM Apartment A 
                INNER JOIN TENANT T ON A.ApartmentID = T.ApartmentID 
                WHERE T.TENANTID = :tenant_id";
$apt_info_stmt = oci_parse($conn, $apt_info_sql);
oci_bind_by_name($apt_info_stmt, ":tenant_id", $_SESSION['user_id']);
oci_execute($apt_info_stmt);
$my_apartment = oci_fetch_assoc($apt_info_stmt);
oci_free_statement($apt_info_stmt);

$monthly_rent = $my_apartment ? $my_apartment['MONTHLYRENT'] : 0;

// Get pending maintenance count
$pending_maint_sql = "SELECT COUNT(*) AS TOTAL FROM Maintenance 
                     WHERE TenantID = :tenant_id AND Status != 'Completed'";
$pending_maint_stmt = oci_parse($conn, $pending_maint_sql);
oci_bind_by_name($pending_maint_stmt, ":tenant_id", $_SESSION['user_id']);
oci_execute($pending_maint_stmt);
$pending_maintenance = oci_fetch_assoc($pending_maint_stmt)['TOTAL'];
oci_free_statement($pending_maint_stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenant Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background: #f4f6f9; }
        .sidebar {
            height: 100vh;
            background-color: #1f2937;
            padding-top: 20px;
            position: fixed;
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
            <h4 class="text-white text-center mb-4">Tenant Panel</h4>
            <a href="#overview">Dashboard</a>
            <a href="#apartment">My Apartment</a>
            <a href="#maintenance">Maintenance</a>
            <a href="#payments">Payments</a>
            <a href="logout.php" class="text-danger">Logout</a>
        </div>

        <!-- CONTENT -->
        <div class="col-md-10 main-content">

            <!-- NAVBAR -->
            <nav class="navbar navbar-light bg-white shadow-sm p-3 mb-4 rounded" id="overview">
                <span class="h4">Welcome, Tenant!</span>
                <span class="text-muted"><?php echo htmlspecialchars($_SESSION['email']); ?></span>
            </nav>

                <!-- SUCCESS/ERROR MESSAGES -->
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($_GET['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($_GET['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

            <!-- DASHBOARD CARDS -->
            <div class="row mb-4">
                <div class="col-md-4 mb-3">
                    <div class="card p-3 shadow-sm">
                        <h6>Monthly Rent</h6>
                        <h2 class="text-primary">₱<?php echo number_format($monthly_rent, 2); ?></h2>
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <div class="card p-3 shadow-sm">
                        <h6>Current Balance</h6>
                        <h2 class="text-danger">₱3,500</h2>
                        <small class="text-muted">Due: Feb 1, 2025</small>
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <div class="card p-3 shadow-sm">
                        <h6>Maintenance Requests</h6>
                        <h2 class="text-warning"><?php echo $pending_maintenance; ?> Pending</h2>
                    </div>
                </div>
            </div>

            <!-- MY APARTMENT INFO -->
            <div class="card shadow-sm mb-4" id="apartment">
                <div class="card-header bg-info text-white">
                    My Apartment
                </div>
                <div class="card-body">
                    <?php if ($my_apartment): ?>
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Building:</strong> <?php echo htmlspecialchars($my_apartment['BUILDINGNAME']); ?></p>
                                <p><strong>Unit Number:</strong> <?php echo htmlspecialchars($my_apartment['UNITNUMBER']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Floor:</strong> <?php echo htmlspecialchars($my_apartment['FLOORNUMBER']); ?></p>
                                <p><strong>Monthly Rent:</strong> ₱<?php echo number_format($my_apartment['MONTHLYRENT'], 2); ?></p>
                            </div>
                        </div>
                    <?php else: ?>
                        <p class='text-muted'>No apartment assigned yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- MAINTENANCE SECTION -->
            <div class="card shadow-sm mb-4" id="maintenance">
                <div class="card-header bg-warning d-flex justify-content-between align-items-center">
                    <span>My Maintenance Requests</span>
                    <button class="btn btn-dark btn-sm" data-bs-toggle="modal" data-bs-target="#requestModal">
                        + Submit Request
                    </button>
                </div>
                <div class="card-body">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Cost</th>
                                <th>Status</th>
                                <th>Payment</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $my_maint_sql = "SELECT * FROM Maintenance 
                                           WHERE TenantID = :tenant_id 
                                           ORDER BY RequestDate DESC";
                            $my_maint_stmt = oci_parse($conn, $my_maint_sql);
                            oci_bind_by_name($my_maint_stmt, ":tenant_id", $_SESSION['user_id']);
                            oci_execute($my_maint_stmt);
                            
                            while ($maint = oci_fetch_assoc($my_maint_stmt)) {
                                $status_badge = '';
                                switch($maint['STATUS']) {
                                    case 'Pending': $status_badge = 'bg-warning text-dark'; break;
                                    case 'In Progress': $status_badge = 'bg-info'; break;
                                    case 'Completed': $status_badge = 'bg-success'; break;
                                }
                                
                                $payment_badge = $maint['PAYMENTSTATUS'] == 'Paid' ? 'bg-success' : 'bg-danger';
                                
                                echo "<tr>";
                                echo "<td>" . date('M d, Y', strtotime($maint['REQUESTDATE'])) . "</td>";
                                echo "<td>" . htmlspecialchars($maint['DESCRIPTION']) . "</td>";
                                echo "<td>₱" . number_format($maint['COST'] ? $maint['COST'] : 0, 2) . "</td>";
                                echo "<td><span class='badge {$status_badge}'>" . htmlspecialchars($maint['STATUS']) . "</span></td>";
                                echo "<td><span class='badge {$payment_badge}'>" . htmlspecialchars($maint['PAYMENTSTATUS']) . "</span></td>";
                                echo "</tr>";
                            }
                            
                            oci_free_statement($my_maint_stmt);
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- PAYMENT HISTORY TABLE -->
            <div class="card shadow-sm" id="payments">
                <div class="card-header bg-primary text-white">
                    Payment History
                </div>
                <div class="card-body">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Payment Method</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Jan 18, 2025</td>
                                <td>₱2,500</td>
                                <td>Cash</td>
                                <td><span class="badge bg-success">Paid</span></td>
                            </tr>
                            <tr>
                                <td>Dec 18, 2024</td>
                                <td>₱2,500</td>
                                <td>Cash</td>
                                <td><span class="badge bg-success">Paid</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- MAINTENANCE REQUEST MODAL -->
<div class="modal fade" id="requestModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5>New Maintenance Request</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="submit_maintenance.php">
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>