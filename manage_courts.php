<?php
require_once 'db.php';
require_manager();

$manager_id = $_SESSION['user_id'];
$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'add_venue') {
        $venue_name = trim($_POST['venue_name']);
        $location = trim($_POST['location']);
        $description = trim($_POST['description']);
        $venue_image = trim($_POST['venue_image']);
        if ($venue_image === '') {
            $venue_image = 'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?auto=format&fit=crop&w=1000&q=80';
        }

        if ($venue_name === '' || $location === '') {
            $error = "Venue name and location are required.";
        } else {
            $stmt = sqlsrv_query(
                $conn,
                "INSERT INTO dbo.KORT_Venues (manager_id, venue_name, location, description, venue_image) VALUES (?, ?, ?, ?, ?)",
                array($manager_id, $venue_name, $location, $description, $venue_image)
            );
            $message = $stmt ? "Venue added successfully." : "Unable to add venue.";
        }
    } elseif ($action === 'save_court') {
        $court_id = isset($_POST['court_id']) ? (int)$_POST['court_id'] : 0;
        $venue_id = (int)$_POST['venue_id'];
        $court_name = trim($_POST['court_name']);
        $sport_type = $_POST['sport_type'];
        $hourly_rate = (float)$_POST['hourly_rate'];
        $open_time = trim($_POST['open_time']);
        $close_time = trim($_POST['close_time']);
        $status = $_POST['status'] === 'Maintenance' ? 'Maintenance' : 'Active';
        $court_image = trim($_POST['court_image']);
        if ($court_image === '') {
            $court_image = 'https://images.unsplash.com/photo-1554068865-24cecd4e34b8?auto=format&fit=crop&w=900&q=80';
        }

        $open_sql = strlen($open_time) === 5 ? $open_time . ":00" : $open_time;
        $close_sql = strlen($close_time) === 5 ? $close_time . ":00" : $close_time;

        if ($court_name === '' || $hourly_rate <= 0 || $open_sql >= $close_sql) {
            $error = "Check court name, hourly rate, and operating hours.";
        } else {
            if ($court_id > 0) {
                $stmt = sqlsrv_query(
                    $conn,
                    "UPDATE c
                     SET c.venue_id = ?, c.court_name = ?, c.sport_type = ?, c.hourly_rate = ?, c.open_time = ?, c.close_time = ?, c.court_image = ?, c.status = ?
                     FROM dbo.KORT_Courts c
                     JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
                     WHERE c.court_id = ? AND v.manager_id = ?",
                    array($venue_id, $court_name, $sport_type, $hourly_rate, $open_sql, $close_sql, $court_image, $status, $court_id, $manager_id)
                );
                $message = $stmt ? "Court updated successfully." : "Failed to update court.";
            } else {
                $stmt = sqlsrv_query(
                    $conn,
                    "INSERT INTO dbo.KORT_Courts (venue_id, court_name, sport_type, hourly_rate, open_time, close_time, court_image, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                    array($venue_id, $court_name, $sport_type, $hourly_rate, $open_sql, $close_sql, $court_image, $status)
                );
                $message = $stmt ? "Court created successfully." : "Failed to create court.";
            }
        }
    } elseif ($action === 'delete_court') {
        $court_id = (int)$_POST['court_id'];
        sqlsrv_query(
            $conn,
            "DELETE c
             FROM dbo.KORT_Courts c
             JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
             WHERE c.court_id = ? AND v.manager_id = ?",
            array($court_id, $manager_id)
        );
        $message = "Court deleted.";
    }
}

$edit_court = null;
if (isset($_GET['edit_court'])) {
    $eid = (int)$_GET['edit_court'];
    $e_stmt = sqlsrv_query(
        $conn,
        "SELECT c.*
         FROM dbo.KORT_Courts c
         JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
         WHERE c.court_id = ? AND v.manager_id = ?",
        array($eid, $manager_id)
    );
    $edit_court = sqlsrv_fetch_array($e_stmt, SQLSRV_FETCH_ASSOC);
}

$venues_stmt = sqlsrv_query($conn, "SELECT * FROM dbo.KORT_Venues WHERE manager_id = ? ORDER BY venue_name ASC", array($manager_id));
$venues = [];
while ($v = sqlsrv_fetch_array($venues_stmt, SQLSRV_FETCH_ASSOC)) {
    $venues[] = $v;
}

$courts_stmt = sqlsrv_query(
    $conn,
    "SELECT c.*, v.venue_name, v.location
     FROM dbo.KORT_Courts c
     JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
     WHERE v.manager_id = ?
     ORDER BY v.venue_name ASC, c.court_name ASC",
    array($manager_id)
);

include 'header.php';
?>

<section class="py-5">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
      <div>
        <p class="section-label mb-1">Facility Inventory</p>
        <h1 class="h2 fw-bold text-uppercase mb-0">Manage Venues &amp; Courts</h1>
      </div>
      <a href="manager_dashboard.php" class="btn btn-kort-outline py-2 px-3">Back to Console</a>
    </div>

    <?php if ($message): ?>
      <div class="alert alert-success rounded-0 small"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="alert alert-danger rounded-0 small"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="row g-4 mb-5">
      <div class="col-lg-5">
        <div class="editorial-card p-4 h-100" style="background-color: var(--kort-surface);">
          <p class="section-label mb-1">Step 01</p>
          <h2 class="h5 fw-bold text-uppercase mb-3">Register New Venue</h2>
          <form method="POST" action="manage_courts.php">
            <input type="hidden" name="action" value="add_venue">
            <div class="mb-3">
              <label class="form-label small text-uppercase fw-semibold">Venue Name</label>
              <input type="text" name="venue_name" class="form-control" placeholder="e.g. KORT Cavite Pavilion" required>
            </div>
            <div class="mb-3">
              <label class="form-label small text-uppercase fw-semibold">Location</label>
              <input type="text" name="location" class="form-control" placeholder="e.g. Dasmarinas, Cavite" required>
            </div>
            <div class="mb-3">
              <label class="form-label small text-uppercase fw-semibold">Description</label>
              <textarea name="description" class="form-control" rows="2"></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label small text-uppercase fw-semibold">Venue Image URL (Optional)</label>
              <input type="url" name="venue_image" class="form-control" placeholder="https://...">
            </div>
            <button type="submit" class="btn btn-kort-outline w-100">Add Venue</button>
          </form>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="editorial-card p-4 h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <p class="section-label mb-1">Step 02</p>
              <h2 class="h5 fw-bold text-uppercase mb-0"><?php echo $edit_court ? 'Edit Court Details' : 'Add New Court'; ?></h2>
            </div>
            <?php if ($edit_court): ?>
              <a href="manage_courts.php" class="small text-dark text-uppercase fw-semibold">Cancel Edit</a>
            <?php endif; ?>
          </div>

          <?php if (empty($venues)): ?>
            <p class="small text-muted">Create a venue on the left before adding courts.</p>
          <?php else: ?>
            <form method="POST" action="manage_courts.php">
              <input type="hidden" name="action" value="save_court">
              <input type="hidden" name="court_id" value="<?php echo $edit_court ? (int)$edit_court['court_id'] : 0; ?>">

              <div class="row g-3 mb-3">
                <div class="col-md-6">
                  <label class="form-label small text-uppercase fw-semibold">Venue</label>
                  <select name="venue_id" class="form-select" required>
                    <?php foreach ($venues as $v): ?>
                      <option value="<?php echo $v['venue_id']; ?>" <?php echo ($edit_court && $edit_court['venue_id'] == $v['venue_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($v['venue_name']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label small text-uppercase fw-semibold">Court Name</label>
                  <input type="text" name="court_name" class="form-control" value="<?php echo $edit_court ? htmlspecialchars($edit_court['court_name']) : ''; ?>" placeholder="e.g. Court 05 - North" required>
                </div>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-md-4">
                  <label class="form-label small text-uppercase fw-semibold">Sport</label>
                  <select name="sport_type" class="form-select">
                    <?php foreach (['Pickleball', 'Badminton', 'Tennis', 'Basketball'] as $sp): ?>
                      <option value="<?php echo $sp; ?>" <?php echo ($edit_court && $edit_court['sport_type'] === $sp) ? 'selected' : ''; ?>><?php echo $sp; ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-4">
                  <label class="form-label small text-uppercase fw-semibold">Hourly Rate (PHP)</label>
                  <input type="number" step="0.01" min="50" name="hourly_rate" class="form-control" value="<?php echo $edit_court ? htmlspecialchars($edit_court['hourly_rate']) : '600.00'; ?>" required>
                </div>
                <div class="col-md-4">
                  <label class="form-label small text-uppercase fw-semibold">Status</label>
                  <select name="status" class="form-select">
                    <option value="Active" <?php echo ($edit_court && $edit_court['status'] === 'Active') ? 'selected' : ''; ?>>Active</option>
                    <option value="Maintenance" <?php echo ($edit_court && $edit_court['status'] === 'Maintenance') ? 'selected' : ''; ?>>Maintenance</option>
                  </select>
                </div>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-md-3">
                  <label class="form-label small text-uppercase fw-semibold">Open Time</label>
                  <input type="time" name="open_time" class="form-control" value="<?php echo $edit_court ? substr($edit_court['open_time'], 0, 5) : '06:00'; ?>" required>
                </div>
                <div class="col-md-3">
                  <label class="form-label small text-uppercase fw-semibold">Close Time</label>
                  <input type="time" name="close_time" class="form-control" value="<?php echo $edit_court ? substr($edit_court['close_time'], 0, 5) : '22:00'; ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small text-uppercase fw-semibold">Court Image URL</label>
                  <input type="url" name="court_image" class="form-control" value="<?php echo $edit_court ? htmlspecialchars($edit_court['court_image']) : ''; ?>" placeholder="https://...">
                </div>
              </div>

              <button type="submit" class="btn btn-kort-primary w-100">
                <?php echo $edit_court ? 'Update Court' : 'Save Court'; ?>
              </button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <h2 class="h4 fw-bold text-uppercase mb-3">Your Listed Courts</h2>
    <div class="editorial-card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead style="background-color: var(--kort-surface);">
            <tr class="text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.08em;">
              <th class="p-3">Court</th>
              <th class="p-3">Venue &amp; Location</th>
              <th class="p-3">Sport</th>
              <th class="p-3">Operating Hours</th>
              <th class="p-3">Rate / Hr</th>
              <th class="p-3">Status</th>
              <th class="p-3 text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $has_courts = false;
            while ($c = sqlsrv_fetch_array($courts_stmt, SQLSRV_FETCH_ASSOC)):
              $has_courts = true;
              $hours_label = date("g:i A", strtotime(substr($c['open_time'], 0, 8))) . " - " . date("g:i A", strtotime(substr($c['close_time'], 0, 8)));
            ?>
            <tr>
              <td class="p-3 fw-bold"><?php echo htmlspecialchars($c['court_name']); ?></td>
              <td class="p-3">
                <div><?php echo htmlspecialchars($c['venue_name']); ?></div>
                <div class="text-muted"><?php echo htmlspecialchars($c['location']); ?></div>
              </td>
              <td class="p-3"><span class="badge-kort bg-dark text-white"><?php echo htmlspecialchars($c['sport_type']); ?></span></td>
              <td class="p-3"><?php echo $hours_label; ?></td>
              <td class="p-3 fw-bold">PHP <?php echo number_format($c['hourly_rate'], 2); ?></td>
              <td class="p-3">
                <span class="badge-kort text-white <?php echo $c['status'] === 'Active' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                  <?php echo htmlspecialchars($c['status']); ?>
                </span>
              </td>
              <td class="p-3 text-end">
                <div class="d-inline-flex gap-1">
                  <a href="manage_courts.php?edit_court=<?php echo $c['court_id']; ?>" class="btn btn-kort-outline py-1 px-2">Edit</a>
                  <form method="POST" action="manage_courts.php" onsubmit="return confirm('Delete this court and its related schedules?');">
                    <input type="hidden" name="action" value="delete_court">
                    <input type="hidden" name="court_id" value="<?php echo $c['court_id']; ?>">
                    <button type="submit" class="btn btn-outline-danger rounded-0 py-1 px-2"><i class="fa-solid fa-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endwhile; ?>
            <?php if (!$has_courts): ?>
              <tr>
                <td colspan="7" class="text-center text-muted p-5">No courts created yet.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<?php include 'footer.php'; ?>