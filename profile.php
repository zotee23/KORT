<?php
require_once 'db.php';
require_login();

$user_id = $_SESSION['user_id'];
$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $preferred_sport = $_POST['preferred_sport'];
    $skill_level = $_POST['skill_level'];

    $cur_stmt = sqlsrv_query($conn, "SELECT avatar FROM dbo.KORT_Users WHERE user_id = ?", array($user_id));
    $cur_row = sqlsrv_fetch_array($cur_stmt, SQLSRV_FETCH_ASSOC);
    $avatar_filename = $cur_row['avatar'];

    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            $error = "Avatar must be a JPG, PNG, or WEBP image.";
        } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
            $error = "Avatar file size must be under 2MB.";
        } else {
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            $new_name = "uploads/avatar_" . $user_id . "." . $ext;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $new_name)) {
                $avatar_filename = $new_name;
            } else {
                $error = "Failed to save uploaded avatar.";
            }
        }
    }

    if (empty($error)) {
        $update_sql = "UPDATE dbo.KORT_Users SET full_name = ?, preferred_sport = ?, skill_level = ?, avatar = ? WHERE user_id = ?";
        $update_stmt = sqlsrv_query($conn, $update_sql, array($full_name, $preferred_sport, $skill_level, $avatar_filename, $user_id));

        if ($update_stmt) {
            $_SESSION['full_name'] = $full_name;
            $_SESSION['avatar'] = $avatar_filename;
            $message = "Profile updated successfully.";
        } else {
            $error = "Unable to update profile.";
        }
    }
}

$stmt = sqlsrv_query($conn, "SELECT full_name, email, role, avatar, preferred_sport, skill_level, created_at FROM dbo.KORT_Users WHERE user_id = ?", array($user_id));
$user = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

$has_avatar = !empty($user['avatar']) && $user['avatar'] !== 'default.png' && file_exists($user['avatar']);

include 'header.php';
?>

<section class="py-5">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-4">
        <div class="navy-backdrop p-4 p-md-5 text-center h-100 d-flex flex-column justify-content-center align-items-center">
          <?php if ($has_avatar): ?>
            <img src="<?php echo htmlspecialchars($user['avatar']) . '?v=' . time(); ?>" alt="Profile Avatar" class="mb-3" style="width: 120px; height: 120px; object-fit: cover; border: 2px solid #ffffff;">
          <?php else: ?>
            <div class="mb-3 d-flex align-items-center justify-content-center bg-white text-dark fw-bold editorial-font" style="width: 120px; height: 120px; font-size: 2.5rem;">
              <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
            </div>
          <?php endif; ?>

          <span class="badge-kort mb-2" style="background-color: var(--kort-crimson); color: #ffffff;">
            <?php echo htmlspecialchars($user['role']); ?>
          </span>
          <h2 class="h4 fw-bold text-uppercase mb-1"><?php echo htmlspecialchars($user['full_name']); ?></h2>
          <p class="small mb-4" style="color: #cbd5e1;"><?php echo htmlspecialchars($user['email']); ?></p>

          <div class="w-100 border-top pt-3 text-start small" style="border-color: rgba(255,255,255,0.2) !important;">
            <div class="d-flex justify-content-between mb-2">
              <span style="color: #94a3b8;">Preferred Sport</span>
              <span class="fw-semibold"><?php echo htmlspecialchars($user['preferred_sport']); ?></span>
            </div>
            <div class="d-flex justify-content-between mb-2">
              <span style="color: #94a3b8;">Skill Level</span>
              <span class="fw-semibold"><?php echo htmlspecialchars($user['skill_level']); ?></span>
            </div>
            <div class="d-flex justify-content-between">
              <span style="color: #94a3b8;">Member Since</span>
              <span class="fw-semibold"><?php echo date("M Y", strtotime($user['created_at'])); ?></span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-8">
        <div class="editorial-card p-4 p-md-5">
          <p class="section-label mb-1">Account Settings</p>
          <h1 class="h3 fw-bold text-uppercase mb-4">Edit Profile</h1>

          <?php if ($message): ?>
            <div class="alert alert-success rounded-0 small"><?php echo htmlspecialchars($message); ?></div>
          <?php endif; ?>

          <?php if ($error): ?>
            <div class="alert alert-danger rounded-0 small"><?php echo htmlspecialchars($error); ?></div>
          <?php endif; ?>

          <form method="POST" action="profile.php" enctype="multipart/form-data">
            <div class="mb-3">
              <label class="form-label small text-uppercase fw-semibold">Full Name</label>
              <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label small text-uppercase fw-semibold">Preferred Sport</label>
                <select name="preferred_sport" class="form-select">
                  <?php
                  $sports = ['Pickleball', 'Badminton', 'Tennis', 'Basketball'];
                  foreach ($sports as $sport) {
                      $sel = $user['preferred_sport'] === $sport ? 'selected' : '';
                      echo "<option value=\"$sport\" $sel>$sport</option>";
                  }
                  ?>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label small text-uppercase fw-semibold">Skill Level</label>
                <select name="skill_level" class="form-select">
                  <?php
                  $levels = ['Beginner', 'Intermediate', 'Advanced', 'Pro'];
                  foreach ($levels as $level) {
                      $sel = $user['skill_level'] === $level ? 'selected' : '';
                      echo "<option value=\"$level\" $sel>$level</option>";
                  }
                  ?>
                </select>
              </div>
            </div>

            <div class="mb-4">
              <label class="form-label small text-uppercase fw-semibold">Profile Avatar (JPG, PNG, WEBP — Max 2MB)</label>
              <input type="file" name="avatar" class="form-control" accept=".jpg,.jpeg,.png,.webp">
            </div>

            <button type="submit" class="btn btn-kort-primary">Save Changes</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include 'footer.php'; ?>