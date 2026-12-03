<?php
require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = "";
$success = isset($_GET['registered']) ? "Account created. You may now sign in." : "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT user_id, full_name, password_hash, role, avatar FROM dbo.KORT_Users WHERE email = ?";
    $stmt = sqlsrv_query($conn, $sql, array($email));

    if ($stmt && ($user = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC))) {
        if (password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['avatar'] = $user['avatar'];

            header("Location: index.php");
            exit();
        } else {
            $error = "Invalid email or password.";
        }
    } else {
        $error = "Invalid email or password.";
    }
}

include 'header.php';
?>

<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-5 col-md-7">
        <div class="editorial-card p-4 p-md-5">
          <p class="section-label mb-1">Access</p>
          <h1 class="h3 fw-bold text-uppercase mb-4">Sign In to KORT</h1>

          <?php if ($success): ?>
            <div class="alert alert-success rounded-0 small"><?php echo htmlspecialchars($success); ?></div>
          <?php endif; ?>

          <?php if ($error): ?>
            <div class="alert alert-danger rounded-0 small"><?php echo htmlspecialchars($error); ?></div>
          <?php endif; ?>

          <form method="POST" action="login.php">
            <div class="mb-3">
              <label class="form-label small text-uppercase fw-semibold">Email Address</label>
              <input type="email" name="email" class="form-control" required>
            </div>

            <div class="mb-4">
              <label class="form-label small text-uppercase fw-semibold">Password</label>
              <input type="password" name="password" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-kort-primary w-100">Sign In</button>
          </form>

          <div class="mt-4 p-3 small" style="background-color: var(--kort-surface); border: 1px solid var(--kort-border);">
            <div class="fw-bold text-uppercase mb-1" style="font-size: 0.72rem; letter-spacing: 0.1em;">Demo Accounts</div>
            <div><strong>Player:</strong> player@kort.ph / password</div>
            <div><strong>Manager:</strong> manager@kort.ph / password</div>
          </div>

          <p class="small text-muted text-center mt-4 mb-0">
            New to KORT? <a href="register.php" class="text-dark fw-semibold">Create an account</a>
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include 'footer.php'; ?>