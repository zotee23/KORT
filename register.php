<?php
require_once 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'] === 'manager' ? 'manager' : 'player';
    $preferred_sport = $_POST['preferred_sport'];
    $skill_level = $_POST['skill_level'];

    if (empty($full_name) || empty($email) || empty($password)) {
        $error = "All required fields must be completed.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        $check_sql = "SELECT user_id FROM dbo.KORT_Users WHERE email = ?";
        $check_stmt = sqlsrv_query($conn, $check_sql, array($email));

        if ($check_stmt && sqlsrv_fetch_array($check_stmt, SQLSRV_FETCH_ASSOC)) {
            $error = "An account with this email already exists.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $insert_sql = "INSERT INTO dbo.KORT_Users (full_name, email, password_hash, role, preferred_sport, skill_level)
                           VALUES (?, ?, ?, ?, ?, ?)";
            $params = array($full_name, $email, $password_hash, $role, $preferred_sport, $skill_level);
            $insert_stmt = sqlsrv_query($conn, $insert_sql, $params);

            if ($insert_stmt) {
                header("Location: login.php?registered=1");
                exit();
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}

include 'header.php';
?>

<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-6 col-md-8">
        <div class="editorial-card p-4 p-md-5">
          <p class="section-label mb-1">Membership</p>
          <h1 class="h3 fw-bold text-uppercase mb-4">Create KORT Account</h1>

          <?php if ($error): ?>
            <div class="alert alert-danger rounded-0 small"><?php echo htmlspecialchars($error); ?></div>
          <?php endif; ?>

          <form method="POST" action="register.php">
            <div class="mb-3">
              <label class="form-label small text-uppercase fw-semibold">Full Name</label>
              <input type="text" name="full_name" class="form-control" required>
            </div>

            <div class="mb-3">
              <label class="form-label small text-uppercase fw-semibold">Email Address</label>
              <input type="email" name="email" class="form-control" required>
            </div>

            <div class="mb-3">
              <label class="form-label small text-uppercase fw-semibold">Password</label>
              <input type="password" name="password" class="form-control" minlength="6" required>
            </div>

            <div class="row g-3 mb-4">
              <div class="col-md-4">
                <label class="form-label small text-uppercase fw-semibold">Account Role</label>
                <select name="role" class="form-select">
                  <option value="player">Player</option>
                  <option value="manager">Facility Manager</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small text-uppercase fw-semibold">Preferred Sport</label>
                <select name="preferred_sport" class="form-select">
                  <option value="Pickleball">Pickleball</option>
                  <option value="Badminton">Badminton</option>
                  <option value="Tennis">Tennis</option>
                  <option value="Basketball">Basketball</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small text-uppercase fw-semibold">Skill Level</label>
                <select name="skill_level" class="form-select">
                  <option value="Beginner">Beginner</option>
                  <option value="Intermediate" selected>Intermediate</option>
                  <option value="Advanced">Advanced</option>
                  <option value="Pro">Pro</option>
                </select>
              </div>
            </div>

            <button type="submit" class="btn btn-kort-primary w-100">Create Account</button>
          </form>

          <p class="small text-muted text-center mt-4 mb-0">
            Already registered? <a href="login.php" class="text-dark fw-semibold">Sign in here</a>
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include 'footer.php'; ?>