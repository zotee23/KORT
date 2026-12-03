<?php
require_once 'db.php';
require_manager();

$manager_id = $_SESSION['user_id'];
$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'add_block') {
        $court_id = (int)$_POST['court_id'];
        $block_date = trim($_POST['block_date']);
        $start_time = trim($_POST['start_time']);
        $end_time = trim($_POST['end_time']);
        $reason = trim($_POST['reason']);

        $start_sql = strlen($start_time) === 5 ? $start_time . ":00" : $start_time;
        $end_sql = strlen($end_time) === 5 ? $end_time . ":00" : $end_time;

        if ($block_date === '' || $reason === '' || $start_sql >= $end_sql) {
            $error = "Provide a valid date, reason, and ensure end time is after start time.";
        } else {
            $own = sqlsrv_query(
                $conn,
                "SELECT c.court_id FROM dbo.KORT_Courts c JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id WHERE c.court_id = ? AND v.manager_id = ?",
                array($court_id, $manager_id)
            );

            if ($own && sqlsrv_fetch_array($own, SQLSRV_FETCH_ASSOC)) {
                $stmt = sqlsrv_query(
                    $conn,
                    "INSERT INTO dbo.KORT_CourtBlocks (court_id, block_date, start_time, end_time, reason) VALUES (?, ?, ?, ?, ?)",
                    array($court_id, $block_date, $start_sql, $end_sql, $reason)
                );
                $message = $stmt ? "Court hours blocked successfully." : "Unable to add schedule block.";
            } else {
                $error = "Invalid court selected.";
            }
        }
    } elseif ($action === 'delete_block') {
        $block_id = (int)$_POST['block_id'];
        sqlsrv_query(
            $conn,
            "DELETE cb
             FROM dbo.KORT_CourtBlocks cb
             JOIN dbo.KORT_Courts c ON cb.court_id = c.court_id
             JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
             WHERE cb.block_id = ? AND v.manager_id = ?",
            array($block_id, $manager_id)
        );
        $message = "Schedule block removed. Hours are now open for booking.";
    }
}

$courts_stmt = sqlsrv_query(
    $conn,
    "SELECT c.court_id, c.court_name, c.sport_type, v.venue_name
     FROM dbo.KORT_Courts c
     JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
     WHERE v.manager_id = ?
     ORDER BY v.venue_name ASC, c.court_name ASC",
    array($manager_id)
);

$blocks_stmt = sqlsrv_query(
    $conn,
    "SELECT cb.*, c.court_name, c.sport_type, v.venue_name
     FROM dbo.KORT_CourtBlocks cb
     JOIN dbo.KORT_Courts c ON cb.court_id = c.court_id
     JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
     WHERE v.manager_id = ?
     ORDER BY cb.block_date DESC, cb.start_time ASC",
    array($manager_id)
);

include 'header.php';
?>

<section class="py-5">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
      <div>
        <p class="section-label mb-1">Availability Control</p>
        <h1 class="h2 fw-bold text-uppercase mb-0">Block Unavailable Hours</h1>
      </div>
      <a href="manager_dashboard.php" class="btn btn-kort-outline py-2 px-3">Back to Console</a>
    </div>

    <?php if ($message): ?>
      <div class="alert alert-success rounded-0 small"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="alert alert-danger rounded-0 small"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="row g-4">
      <div class="col-lg-5">
        <div class="editorial-card p-4" style="background-color: var(--kort-surface);">
          <h2 class="h5 fw-bold text-uppercase mb-3">Schedule Maintenance or Holiday</h2>
          <form method="POST" action="block_hours.php">
            <input type="hidden" name="action" value="add_block">

            <div class="mb-3">
              <label class="form-label small text-uppercase fw-semibold">Court</label>
              <select name="court_id" class="form-select" required>
                <?php while ($c = sqlsrv_fetch_array($courts_stmt, SQLSRV_FETCH_ASSOC)): ?>
                  <option value="<?php echo $c['court_id']; ?>">
                    <?php echo htmlspecialchars($c['venue_name'] . " — " . $c['court_name']); ?>
                  </option>
                <?php endwhile; ?>
              </select>
            </div>

            <div class="mb-3">
              <label class="form-label small text-uppercase fw-semibold">Date</label>
              <input type="date" name="block_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>" required>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-6">
                <label class="form-label small text-uppercase fw-semibold">Start Time</label>
                <input type="time" name="start_time" class="form-control" value="08:00" required>
              </div>
              <div class="col-6">
                <label class="form-label small text-uppercase fw-semibold">End Time</label>
                <input type="time" name="end_time" class="form-control" value="12:00" required>
              </div>
            </div>

            <div class="mb-4">
              <label class="form-label small text-uppercase fw-semibold">Reason</label>
              <input type="text" name="reason" class="form-control" placeholder="e.g. Holiday Closure, Surface Resealing" required>
            </div>

            <button type="submit" class="btn btn-kort-primary w-100">Block Time Range</button>
          </form>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="editorial-card">
          <div class="p-4 border-bottom">
            <h2 class="h5 fw-bold text-uppercase mb-0">Active Maintenance &amp; Holiday Blocks</h2>
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
              <thead style="background-color: var(--kort-surface);">
                <tr class="text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.08em;">
                  <th class="p-3">Court</th>
                  <th class="p-3">Date &amp; Hours</th>
                  <th class="p-3">Reason</th>
                  <th class="p-3 text-end">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $has_blocks = false;
                while ($blk = sqlsrv_fetch_array($blocks_stmt, SQLSRV_FETCH_ASSOC)):
                  $has_blocks = true;
                  $t_range = date("g:i A", strtotime(substr($blk['start_time'], 0, 8))) . " - " . date("g:i A", strtotime(substr($blk['end_time'], 0, 8)));
                ?>
                <tr>
                  <td class="p-3">
                    <div class="fw-semibold"><?php echo htmlspecialchars($blk['court_name']); ?></div>
                    <div class="text-muted"><?php echo htmlspecialchars($blk['venue_name']); ?></div>
                  </td>
                  <td class="p-3">
                    <div class="fw-semibold"><?php echo date("M d, Y", strtotime($blk['block_date'])); ?></div>
                    <div class="text-muted"><?php echo $t_range; ?></div>
                  </td>
                  <td class="p-3"><?php echo htmlspecialchars($blk['reason']); ?></td>
                  <td class="p-3 text-end">
                    <form method="POST" action="block_hours.php" onsubmit="return confirm('Remove this schedule block?');">
                      <input type="hidden" name="action" value="delete_block">
                      <input type="hidden" name="block_id" value="<?php echo $blk['block_id']; ?>">
                      <button type="submit" class="btn btn-outline-danger rounded-0 py-1 px-2"><i class="fa-solid fa-trash"></i></button>
                    </form>
                  </td>
                </tr>
                <?php endwhile; ?>
                <?php if (!$has_blocks): ?>
                  <tr>
                    <td colspan="4" class="text-center text-muted p-5">No unavailable hours blocked yet.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include 'footer.php'; ?>