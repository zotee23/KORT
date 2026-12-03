<?php
require_once 'db.php';
require_manager();

$manager_id = $_SESSION['user_id'];
$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'update_status') {
        $booking_id = (int)$_POST['booking_id'];
        $new_status = $_POST['status'];
        if (in_array($new_status, ['Confirmed', 'Completed', 'Cancelled'])) {
            $sql = "UPDATE b
                    SET b.status = ?
                    FROM dbo.KORT_Bookings b
                    JOIN dbo.KORT_Courts c ON b.court_id = c.court_id
                    JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
                    WHERE b.booking_id = ? AND v.manager_id = ?";
            sqlsrv_query($conn, $sql, array($new_status, $booking_id, $manager_id));
            $message = "Booking status updated to {$new_status}.";
        }
    } elseif ($action === 'delete_booking') {
        $booking_id = (int)$_POST['booking_id'];
        $sql = "DELETE b
                FROM dbo.KORT_Bookings b
                JOIN dbo.KORT_Courts c ON b.court_id = c.court_id
                JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
                WHERE b.booking_id = ? AND v.manager_id = ?";
        sqlsrv_query($conn, $sql, array($booking_id, $manager_id));
        $message = "Booking record removed.";
    } elseif ($action === 'create_booking') {
        $player_id = (int)$_POST['user_id'];
        $court_id = (int)$_POST['court_id'];
        $booking_date = trim($_POST['booking_date']);
        $start_time = trim($_POST['start_time']);
        $end_time = trim($_POST['end_time']);

        if (empty($booking_date) || empty($start_time) || empty($end_time) || $start_time >= $end_time) {
            $error = "Please provide a valid date and ensure end time is after start time.";
        } else {
            $start_sql = strlen($start_time) === 5 ? $start_time . ":00" : $start_time;
            $end_sql = strlen($end_time) === 5 ? $end_time . ":00" : $end_time;

            $c_stmt = sqlsrv_query(
                $conn,
                "SELECT c.hourly_rate
                 FROM dbo.KORT_Courts c
                 JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
                 WHERE c.court_id = ? AND v.manager_id = ?",
                array($court_id, $manager_id)
            );
            $court_row = ($c_stmt) ? sqlsrv_fetch_array($c_stmt, SQLSRV_FETCH_ASSOC) : null;

            if (!$court_row) {
                $error = "Invalid court selected.";
            } else {
                $conflict = false;

                $chk1 = sqlsrv_query(
                    $conn,
                    "SELECT booking_id FROM dbo.KORT_Bookings WHERE court_id = ? AND booking_date = ? AND status <> 'Cancelled' AND start_time < ? AND end_time > ?",
                    array($court_id, $booking_date, $end_sql, $start_sql)
                );
                if ($chk1 && sqlsrv_fetch_array($chk1, SQLSRV_FETCH_ASSOC)) {
                    $conflict = true;
                    $error = "Selected hours overlap an existing court rental.";
                }

                if (!$conflict) {
                    $chk2 = sqlsrv_query(
                        $conn,
                        "SELECT block_id FROM dbo.KORT_CourtBlocks WHERE court_id = ? AND block_date = ? AND start_time < ? AND end_time > ?",
                        array($court_id, $booking_date, $end_sql, $start_sql)
                    );
                    if ($chk2 && sqlsrv_fetch_array($chk2, SQLSRV_FETCH_ASSOC)) {
                        $conflict = true;
                        $error = "Selected hours overlap a maintenance or holiday block.";
                    }
                }

                if (!$conflict) {
                    $chk3 = sqlsrv_query(
                        $conn,
                        "SELECT session_id FROM dbo.KORT_OpenPlaySessions WHERE court_id = ? AND session_date = ? AND status <> 'Cancelled' AND start_time < ? AND end_time > ?",
                        array($court_id, $booking_date, $end_sql, $start_sql)
                    );
                    if ($chk3 && sqlsrv_fetch_array($chk3, SQLSRV_FETCH_ASSOC)) {
                        $conflict = true;
                        $error = "Selected hours overlap a scheduled Open Play session.";
                    }
                }

                if (!$conflict) {
                    $hours = (strtotime($end_sql) - strtotime($start_sql)) / 3600;
                    $total_amount = round($hours * (float)$court_row['hourly_rate'], 2);
                    $receipt_no = generate_receipt("KRT");

                    $ins = sqlsrv_query(
                        $conn,
                        "INSERT INTO dbo.KORT_Bookings (receipt_no, user_id, court_id, booking_date, start_time, end_time, total_amount, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, 'Confirmed')",
                        array($receipt_no, $player_id, $court_id, $booking_date, $start_sql, $end_sql, $total_amount)
                    );

                    if ($ins) {
                        $message = "Court rental created. Receipt No: {$receipt_no}";
                    } else {
                        $error = "Unable to create booking.";
                    }
                }
            }
        }
    }
}

$q_courts = sqlsrv_query($conn, "SELECT COUNT(*) AS total FROM dbo.KORT_Courts c JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id WHERE v.manager_id = ?", array($manager_id));
$stat_courts = ($q_courts && ($r = sqlsrv_fetch_array($q_courts, SQLSRV_FETCH_ASSOC))) ? (int)$r['total'] : 0;

$q_bookings = sqlsrv_query($conn, "SELECT COUNT(*) AS total FROM dbo.KORT_Bookings b JOIN dbo.KORT_Courts c ON b.court_id = c.court_id JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id WHERE v.manager_id = ? AND b.status = 'Confirmed'", array($manager_id));
$stat_bookings = ($q_bookings && ($r = sqlsrv_fetch_array($q_bookings, SQLSRV_FETCH_ASSOC))) ? (int)$r['total'] : 0;

$q_sessions = sqlsrv_query($conn, "SELECT COUNT(*) AS total FROM dbo.KORT_OpenPlaySessions WHERE manager_id = ? AND status <> 'Cancelled' AND session_date >= CAST(GETDATE() AS DATE)", array($manager_id));
$stat_sessions = ($q_sessions && ($r = sqlsrv_fetch_array($q_sessions, SQLSRV_FETCH_ASSOC))) ? (int)$r['total'] : 0;

$q_rev_b = sqlsrv_query($conn, "SELECT COALESCE(SUM(b.total_amount), 0) AS total FROM dbo.KORT_Bookings b JOIN dbo.KORT_Courts c ON b.court_id = c.court_id JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id WHERE v.manager_id = ? AND b.status IN ('Confirmed', 'Completed')", array($manager_id));
$rev_bookings = ($q_rev_b && ($r = sqlsrv_fetch_array($q_rev_b, SQLSRV_FETCH_ASSOC))) ? (float)$r['total'] : 0.0;

$q_rev_op = sqlsrv_query($conn, "SELECT COALESCE(SUM(r.total_fee), 0) AS total FROM dbo.KORT_OpenPlayRegistrations r JOIN dbo.KORT_OpenPlaySessions s ON r.session_id = s.session_id WHERE s.manager_id = ? AND r.status = 'Joined'", array($manager_id));
$rev_open = ($q_rev_op && ($r = sqlsrv_fetch_array($q_rev_op, SQLSRV_FETCH_ASSOC))) ? (float)$r['total'] : 0.0;

$total_revenue = $rev_bookings + $rev_open;

$my_courts_stmt = sqlsrv_query(
    $conn,
    "SELECT c.court_id, c.court_name, c.sport_type, c.hourly_rate, v.venue_name
     FROM dbo.KORT_Courts c
     JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
     WHERE v.manager_id = ?
     ORDER BY v.venue_name ASC, c.court_name ASC",
    array($manager_id)
);

$players_stmt = sqlsrv_query($conn, "SELECT user_id, full_name, email FROM dbo.KORT_Users ORDER BY full_name ASC");

$bookings_stmt = sqlsrv_query(
    $conn,
    "SELECT b.*, u.full_name, u.email, c.court_name, c.sport_type, v.venue_name
     FROM dbo.KORT_Bookings b
     JOIN dbo.KORT_Users u ON b.user_id = u.user_id
     JOIN dbo.KORT_Courts c ON b.court_id = c.court_id
     JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
     WHERE v.manager_id = ?
     ORDER BY b.booking_date DESC, b.start_time DESC",
    array($manager_id)
);

include 'header.php';
?>

<section class="py-5">
  <div class="container">
    <div class="mb-4">
      <p class="section-label mb-1">Facility Operations</p>
      <h1 class="h2 fw-bold text-uppercase mb-0">Manager Console</h1>
    </div>

    <?php if ($message): ?>
      <div class="alert alert-success rounded-0 small"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="alert alert-danger rounded-0 small"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="row g-3 mb-5">
      <div class="col-6 col-lg-3">
        <div class="editorial-card p-4">
          <div class="section-label mb-1">Listed Courts</div>
          <div class="fs-2 fw-bold editorial-font"><?php echo $stat_courts; ?></div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="editorial-card p-4">
          <div class="section-label mb-1">Confirmed Rentals</div>
          <div class="fs-2 fw-bold editorial-font"><?php echo $stat_bookings; ?></div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="editorial-card p-4">
          <div class="section-label mb-1">Active Open Play</div>
          <div class="fs-2 fw-bold editorial-font"><?php echo $stat_sessions; ?></div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="navy-backdrop p-4 h-100">
          <div class="small text-uppercase mb-1" style="letter-spacing: 0.14em; color: #cbd5e1; font-size: 0.72rem;">Total Revenue</div>
          <div class="fs-4 fw-bold editorial-font">PHP <?php echo number_format($total_revenue, 2); ?></div>
        </div>
      </div>
    </div>

    <div class="editorial-card p-4 mb-5" style="background-color: var(--kort-surface);">
      <h2 class="h5 fw-bold text-uppercase mb-3">Create Court Rental (Walk-In / Manual)</h2>
      <form method="POST" action="manager_dashboard.php" class="row g-3 align-items-end">
        <input type="hidden" name="action" value="create_booking">
        <div class="col-md-3">
          <label class="form-label small text-uppercase fw-semibold">Player</label>
          <select name="user_id" class="form-select" required>
            <?php while ($players_stmt && ($p = sqlsrv_fetch_array($players_stmt, SQLSRV_FETCH_ASSOC))): ?>
              <option value="<?php echo $p['user_id']; ?>">
                <?php echo htmlspecialchars($p['full_name']); ?> (<?php echo htmlspecialchars($p['email']); ?>)
              </option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label small text-uppercase fw-semibold">Court</label>
          <select name="court_id" class="form-select" required>
            <?php while ($my_courts_stmt && ($mc = sqlsrv_fetch_array($my_courts_stmt, SQLSRV_FETCH_ASSOC))): ?>
              <option value="<?php echo $mc['court_id']; ?>">
                <?php echo htmlspecialchars($mc['venue_name'] . " — " . $mc['court_name']); ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label small text-uppercase fw-semibold">Date</label>
          <input type="date" name="booking_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
        </div>
        <div class="col-md-1">
          <label class="form-label small text-uppercase fw-semibold">Start</label>
          <input type="time" name="start_time" class="form-control" value="18:00" step="3600" required>
        </div>
        <div class="col-md-1">
          <label class="form-label small text-uppercase fw-semibold">End</label>
          <input type="time" name="end_time" class="form-control" value="20:00" step="3600" required>
        </div>
        <div class="col-md-2">
          <button type="submit" class="btn btn-kort-primary w-100">Add Rental</button>
        </div>
      </form>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="h4 fw-bold text-uppercase mb-0">Court Rental Bookings</h2>
    </div>

    <div class="editorial-card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead style="background-color: var(--kort-surface);">
            <tr class="text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.08em;">
              <th class="p-3">Receipt</th>
              <th class="p-3">Player</th>
              <th class="p-3">Court &amp; Venue</th>
              <th class="p-3">Schedule</th>
              <th class="p-3">Amount</th>
              <th class="p-3">Status</th>
              <th class="p-3 text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $has_rows = false;
            while ($bookings_stmt && ($b = sqlsrv_fetch_array($bookings_stmt, SQLSRV_FETCH_ASSOC))):
              $has_rows = true;
              $t_range = date("g:i A", strtotime(substr($b['start_time'], 0, 8))) . " - " . date("g:i A", strtotime(substr($b['end_time'], 0, 8)));
              $badge_class = $b['status'] === 'Confirmed' ? 'bg-success' : ($b['status'] === 'Completed' ? 'bg-dark' : 'bg-secondary');
            ?>
            <tr>
              <td class="p-3 fw-semibold"><?php echo htmlspecialchars($b['receipt_no']); ?></td>
              <td class="p-3">
                <div class="fw-semibold"><?php echo htmlspecialchars($b['full_name']); ?></div>
                <div class="text-muted"><?php echo htmlspecialchars($b['email']); ?></div>
              </td>
              <td class="p-3">
                <div class="fw-semibold"><?php echo htmlspecialchars($b['court_name']); ?></div>
                <div class="text-muted"><?php echo htmlspecialchars($b['venue_name']); ?></div>
              </td>
              <td class="p-3">
                <div><?php echo date("M d, Y", strtotime($b['booking_date'])); ?></div>
                <div class="text-muted"><?php echo $t_range; ?></div>
              </td>
              <td class="p-3 fw-bold">PHP <?php echo number_format($b['total_amount'], 2); ?></td>
              <td class="p-3">
                <span class="badge-kort text-white <?php echo $badge_class; ?>"><?php echo htmlspecialchars($b['status']); ?></span>
              </td>
              <td class="p-3 text-end">
                <div class="d-inline-flex gap-1">
                  <form method="POST" action="manager_dashboard.php" class="d-inline-flex gap-1">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="booking_id" value="<?php echo $b['booking_id']; ?>">
                    <select name="status" class="form-select form-select-sm" style="width: 115px;">
                      <option value="Confirmed" <?php echo $b['status'] === 'Confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                      <option value="Completed" <?php echo $b['status'] === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                      <option value="Cancelled" <?php echo $b['status'] === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                    <button type="submit" class="btn btn-kort-outline py-1 px-2">Save</button>
                  </form>
                  <form method="POST" action="manager_dashboard.php" onsubmit="return confirm('Delete this booking record permanently?');">
                    <input type="hidden" name="action" value="delete_booking">
                    <input type="hidden" name="booking_id" value="<?php echo $b['booking_id']; ?>">
                    <button type="submit" class="btn btn-outline-danger rounded-0 py-1 px-2" title="Delete"><i class="fa-solid fa-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endwhile; ?>
            <?php if (!$has_rows): ?>
              <tr>
                <td colspan="7" class="text-center text-muted p-5">No court bookings found for your venues yet.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<?php include 'footer.php'; ?>