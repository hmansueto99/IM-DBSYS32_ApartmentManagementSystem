<?php 
session_start(); 
include('oci_connect.php'); 
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Apartment System Login</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="login-container">
  <div class="card shadow-lg p-4">
    <h3 class="text-center mb-3">Apartment Management System</h3>
    <p class="text-center text-muted mb-4">Login</p>

    <div id="alertBox"></div>
    <?php
      if (isset($_GET['status']) && $_GET['status'] == 'registered') {
        echo '<div class="alert alert-success">Registration successful! Please login.</div>';
      }
      if (isset($_GET['status']) && $_GET['status'] == 'error') {
        echo '<div class="alert alert-danger">' . htmlspecialchars($_GET['msg']) . '</div>';
      }
    ?>
    

    <!-- Login Form  -->
    <form method="POST" action="login_process.php">
      <div class="mb-3">
        <label>Email</label>
        <input type="email" name="email" id="email" class="form-control" required>
      </div>

      <div class="mb-3">
        <label>Password</label>
        <input type="password" name="password" id="password" class="form-control" required>
      </div>

      <div class="mb-3">
        <label>User Type</label>
        <select id="role" name="role" class="form-select" required>
          <option value="">-- Select Role --</option>
          <option value="admin">Admin</option>
          <option value="staff">Staff</option>
          <option value="tenant">Tenant</option>
        </select>
      </div>

      <button type="submit" class="btn btn-primary w-100">Login</button>
    </form>

    <p class="text-center mt-3">
      Don't have an account? <a href="#" data-bs-toggle="modal" data-bs-target="#registerModal">Register</a>
    </p>
  </div>
</div>

<!-- 🧾 Registration Modal -->
<div class="modal fade" id="registerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Register New User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="registerAlert"></div>

<form id="registerForm" method="POST" action="register.php">
  <div class="mb-3">
    <label>Full Name</label>
    <input type="text" name="full_name" id="reg_name" class="form-control" required>
  </div>

  <div class="mb-3">
    <label>Email</label>
    <input type="email" name="email" id="reg_email" class="form-control" required>
  </div>

  <div class="mb-3">
    <label>Phone Number</label>
    <input type="text" name="phone" id="reg_phone" class="form-control" placeholder="09123456789" required>
  </div>

  <div class="mb-3">
    <label>Password</label>
    <input type="password" name="password" id="reg_password" class="form-control" required>
  </div>

  <div class="mb-3">
    <label>User Type</label>
    <select name="role" id="reg_role" class="form-select" required>
      <option value="">-- Select Role --</option>
      <option value="staff">Staff</option>
      <option value="tenant">Tenant</option>
    </select>
  </div>

  <button type="submit" class="btn btn-success w-100" id="register_btn">Register</button>
</form>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  document.getElementById("register_btn").addEventListener("click", function(){
  registerForm.submit();
});
</script>

</body>
</html>