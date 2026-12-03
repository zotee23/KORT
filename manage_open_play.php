<?php
require_once 'db.php';
require_manager();

$manager_id = $_SESSION['user_id'];
$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'save_session') {
        $session_id = isset($_POST['session_id']) ? (int)$_POST['session_id'] : 0;
        $court_id = (int)$_POST['court_id'];
        $title = trim($_POST['title']);
        $session_date = trim($_POST['session_date']);
        $start_time = trim($_POST['start_time']);
        $end_time = trim($_POST['end_time']);
        $max_slots = max(2, (int)$_POST['max_slots']);
        $fee_per_slot = (float)$_POST['fee_per_slot'];
        $skill_level = $_POST['skill_level'];
        $status = in_array($_POST['status'], ['Open', 'Full', 'Cancelled']) ? $_POST['status'] : 'Open';

        $start_sql = strlen($start_time) === 5 ? $start_time . ":00" : $start_time;
        $end_sql = strlen($end_time) === 5 ? $end_time . ":00" : $end_time;

        if ($title === '' || $session_date === '' || $start_sql >= $end_sql || $fee_per_slot < 0) {
            $error = "Please check the session title, date, time range, and slot fee.";
        } else {
            $conflict = false;

            $c1 = sqlsrv_query(
                $conn,
                "SELECT booking_id FROM dbo.KORT_Bookings WHERE court_id = ? AND booking_date = ? AND status <> 'Cancelled' AND start_time < ? AND end_time > ?",
                array($court_id, $session_date, $end_sql, $start_sql)
            );
            if ($c1 && sqlsrv_fetch_array($c1, SQLSRV_FETCH_ASSOC)) {
                $conflict = true;
                $error = "This time overlaps an existing private court rental.";
            }

            if (!$conflict) {
                $c2 = sqlsrv_query(
                    $conn,
                    "SELECT block_id FROM dbo.KORT_CourtBlocks WHERE court_id = ? AND block_date = ? AND start_time < ? AND end_time > ?",
                    array($court_id, $session_date, $end_sql, $start_sql)
                );
                if ($c2 && sqlsrv_fetch_array($c2, SQLSRV_FETCH_ASSOC)) {
                    $conflict = true;
                    $error = "This time overlaps a maintenance or holiday block.";
                }
            }

            if (!$conflict) {
                if ($session_id > 0) {
                    $stmt = sqlsrv_query(
                        $conn,
                        "UPDATE dbo.KORT_OpenPlaySessions
                         SET court_id = ?, title = ?, session_date = ?, start_time = ?, end_time = ?, max_slots = ?, fee_per_slot = ?, skill_level = ?, status = ?
                         WHERE session_id = ? AND manager_id = ?",
                        array($court_id, $title, $session_date, $start_sql, $end_sql, $max_slots, $fee_per_slot, $skill_level, $status, $session_id, $manager_id)
                    );
                    $message = $stmt ? "Open Play session updated." : "Unable to update session.";
                } else {
                    $stmt = sqlsrv_query(
                        $conn,
                        "INSERT INTO dbo.KORT_OpenPlaySessions (court_id, manager_id, title, session_date, start_time, end_time, max_slots, fee_per_slot, skill_level, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                        array($court_id, $manager_id, $title, $session_date, $start_sql, $end_sql, $max_slots, $fee_per_slot, $skill_level, $status)
                    );
                    $message = $stmt ? "Open Play session published." : "Unable to publish session.";
                }
            }
        }
    } elseif ($action === 'delete_session') {
        $session_id = (int)$_POST['session_id'];
        sqlsrv_query($conn, "DELETE FROM dbo.KORT_OpenPlaySessions WHERE session_id = ? AND manager_id = ?", array($session_id, $manager_id));
        $message = "Open Play session deleted.";
    } elseif ($action === 'remove_player') {
        $reg_id = (int)$_POST['reg_id'];
        $session_id = (int)$_POST['session_id'];
        sqlsrv_query(
            $conn,
            "UPDATE r
             SET r.status = 'Cancelled'
             FROM dbo.KORT_OpenPlayRegistrations r
             JOIN dbo.KORT_OpenPlaySessions s ON r.session_id = s.session_id
             WHERE r.reg_id = ? AND s.manager_id = ?",
            array($reg_id, $manager_id)
        );
        sqlsrv_query(
            $conn,
            "UPDATE dbo.KORT_OpenPlaySessions SET status = 'Open' WHERE session_id = ? AND manager_id = ? AND status = 'Full'",
            array($session_id, $manager_id)
        );
        $message = "Player removed from roster.";
    }
}

$edit_session = null;
if (isset($_GET['edit_session'])) {
    $esid = (int)$_GET['edit_session'];
    $e_stmt = sqlsrv_query($conn, "SELECT * FROM dbo.KORT_OpenPlaySessions WHERE session_id = ? AND manager_id = ?", array($esid, $manager_id));
    $edit_session = sqlsrv_fetch_array($e_stmt, SQLSRV_FETCH_ASSOC);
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

$sessions_stmt = sqlsrv_query(
    $conn,
    "SELECT s.*, c.court_name, c.sport_type, v.venue_name
     FROM dbo.KORT_OpenPlaySessions s
     JOIN dbo.KORT_Courts c ON s.court_id = c.court_id
     JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
     WHERE s.manager_id = ?
     ORDER BY s.session_date DESC, s.start_time DESC",
    array($manager_id)
);

$roster_stmt = sqlsrv_query(
    $conn,
    "SELECT r.reg_id, r.session_id, r.slots_booked, r.total_fee, r.receipt_no, u.full_name, u.skill_level
     FROM dbo.KORT_OpenPlayRegistrations r
     JOIN dbo.KORT_OpenPlaySessions s ON r.session_id = s.session_id
     JOIN dbo.KORT_Users u ON r.user_id = u.user_id
     WHERE s.manager_id = ? AND r.status = 'Joined'
     ORDER BY r.joined_at ASC",
    array($manager_id)
);

$rosters = [];
while ($r = sqlsrv_fetch_array($roster_stmt, SQLSRV_FETCH_ASSOC)) {
    $rosters[$r['session_id']][] = $r;
}

include 'header.php';
?>

<section class="py-5">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
      <div>
        <p class="section-label mb-1">Session Manager</p>
        <h1 class="h2 fw-bold text-uppercase mb-0">Manage Open Play</h1>
      </div>
      <a href="manager_dashboard.php" class="btn btn-kort-outline py-2 px-3">Back to Console</a>
    </div>

    <?php if ($message): ?>
      <div class="alert alert-success rounded-0 small"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="alert alert-danger rounded-0 small"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="editorial-card p-4 mb-5" style="background-color: var(--kort-surface);">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 fw-bold text-uppercase mb-0"><?php echo $edit_session ? 'Edit Open Play Session' : 'Create Open Play Session'; ?></h2>
        <?php if ($edit_session): ?>
          <a href="manage_open_play.php" class="small text-dark text-uppercase fw-semibold">Cancel Edit</a>
        <?php endif; ?>
      </div>

      <form method="POST" action="manage_open_play.php" class="row g-3">
        <input type="hidden" name="action" value="save_session">
        <input type="hidden" name="session_id" value="<?php echo $edit_session ? (int)$edit_session['session_id'] : 0; ?>">

        <div class="col-md-4">
          <label class="form-label small text-uppercase fw-semibold">Session Title</label>
          <input type="text" name="title" class="form-control" value="<?php echo $edit_session ? htmlspecialchars($edit_session['title']) : ''; ?>" placeholder="e.g. Sunday Morning Pickleball Queue" required>
        </div>

        <div class="col-md-4">
          <label class="form-label small text-uppercase fw-semibold">Court</label>
          <select name="court_id" class="form-select" required>
            <?php while ($c = sqlsrv_fetch_array($courts_stmt, SQLSRV_FETCH_ASSOC)): ?>
              <option value="<?php echo $c['court_id']; ?>" <?php echo ($edit_session && $edit_session['court_id'] == $c['court_id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($c['venue_name'] . " — " . $c['court_name'] . " (" . $c['sport_type'] . ")"); ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label small text-uppercase fw-semibold">Skill Level</label>
          <select name="skill_level" class="form-select">
            <?php foreach (['All Levels', 'Beginner', 'Intermediate', 'Advanced'] as $lvl): ?>
              <option value="<?php echo $lvl; ?>" <?php echo ($edit_session && $edit_session['skill_level'] === $lvl) ? 'selected' : ''; ?>><?php echo $lvl; ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label small text-uppercase fw-semibold">Date</label>
          <input type="date" name="session_date" class="form-control" value="<?php echo $edit_session ? htmlspecialchars($edit_session['session_date']) : date('Y-m-d'); ?>" required>
        </div>

        <div class="col-md-2">
          <label class="form-label small text-uppercase fw-semibold">Start Time</label>
          <input type="time" name="start_time" class="form-control" value="<?php echo $edit_session ? substr($edit_session['start_time'], 0, 5) : '18:00'; ?>" required>
        </div>

        <div class="col-md-2">
          <label class="form-label small text-uppercase fw-semibold">End Time</label>
          <input type="time" name="end_time" class="form-control" value="<?php echo $edit_session ? substr($edit_session['end_time'], 0, 5) : '20:00'; ?>" required>
        </div>

        <div class="col-md-1">
          <label class="form-label small text-uppercase fw-semibold">Slots</label>
          <input type="number" name="max_slots" class="form-control" min="2" max="40" value="<?php echo $edit_session ? (int)$edit_session['max_slots'] : 8; ?>" required>
        </div>

        <div class="col-md-2">
          <label class="form-label small text-uppercase fw-semibold">Fee / Slot</label>
          <input type="number" step="0.01" min="0" name="fee_per_slot" class="form-control" value="<?php echo $edit_session ? htmlspecialchars($edit_session['fee_per_slot']) : '250.00'; ?>" required>
        </div>

        <div class="col-md-2">
          <label class="form-label small text-uppercase fw-semibold">Status</label>
          <select name="status" class="form-select">
            <?php foreach (['Open', 'Full', 'Cancelled'] as $st): ?>
              <option value="<?php echo $st; ?>" <?php echo ($edit_session && $edit_session['status'] === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12">
          <button type="submit" class="btn btn-kort-primary">
            <?php echo $edit_session ? 'Update Open Play Session' : 'Publish Open Play Session'; ?>
          </button>
        </div>
      </form>
    </div>

    <h2 class="h4 fw-bold text-uppercase mb-3">Scheduled Sessions &amp; Rosters</h2>
    <div class="row g-4">
      <?php
      $has_sessions = false;
      while ($s = sqlsrv_fetch_array($sessions_stmt, SQLSRV_FETCH_ASSOC)):
        $has_sessions = true;
        $sid = $s['session_id'];
        $players = isset($rosters[$sid]) ? $rosters[$sid] : [];
        $booked = 0;
        foreach ($players as $p) {
            $booked += (int)$p['slots_booked'];
        }
        $time_label = date("g:i A", strtotime(substr($s['start_time'], 0, 8))) . " - " . date("g:i A", strtotime(substr($s['end_time'], 0, 8)));
      ?>
      <div class="col-12">
        <div class="editorial-card p-4">
          <div class="row align-items-center gy-3">
            <div class="col-lg-5">
              <div class="mb-1">
                <span class="badge-kort text-white me-1" style="background-color: var(--kort-navy);"><?php echo htmlspecialchars($s['sport_type']); ?></span>
                <span class="badge-kort bg-light text-dark border me-1"><?php echo htmlspecialchars($s['skill_level']); ?></span>
                <span class="badge-kort <?php echo $s['status'] === 'Open' ? 'bg-success' : ($s['status'] === 'Full' ? 'bg-dark' : 'bg-secondary'); ?> text-white"><?php echo htmlspecialchars($s['status']); ?></span>
              </div>
              <h3 class="h5 fw-bold mb-1"><?php echo htmlspecialchars($s['title']); ?></h3>
              <div class="small text-muted">
                <?php echo htmlspecialchars($s['venue_name']); ?> &middot; <?php echo htmlspecialchars($s['court_name']); ?>
              </div>
            </div>

            <div class="col-lg-3 small">
              <div class="fw-semibold"><?php echo date("M d, Y", strtotime($s['session_date'])); ?></div>
              <div class="text-muted"><?php echo $time_label; ?></div>
              <div class="mt-1"><strong><?php echo $booked; ?> / <?php echo (int)$s['max_slots']; ?></strong> slots &middot; PHP <?php echo number_format($s['fee_per_slot'], 2); ?>/slot</div>
            </div>

            <div class="col-lg-4 text-lg-end">
              <div class="d-inline-flex flex-wrap gap-2">
                <button class="btn btn-kort-outline py-1 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#roster<?php echo $sid; ?>">
                  Roster (<?php echo count($players); ?>)
                </button>
                <a href="manage_open_play.php?edit_session=<?php echo $sid; ?>" class="btn btn-kort-outline py-1 px-3">Edit</a>
                <form method="POST" action="manage_open_play.php" onsubmit="return confirm('Delete this Open Play session?');">
                  <input type="hidden" name="action" value="delete_session">
                  <input type="hidden" name="session_id" value="<?php echo $sid; ?>">
                  <button type="submit" class="btn btn-outline-danger rounded-0 py-1 px-2"><i class="fa-solid fa-trash"></i></button>
                </form>
              </div>
            </div>
          </div>

          <div class="collapse mt-4 pt-3 border-top" id="roster<?php echo $sid; ?>">
            <div class="small fw-bold text-uppercase mb-2" style="letter-spacing: 0.1em;">Registered Players</div>
            <?php if (empty($players)): ?>
              <p class="small text-muted mb-0">No players registered for this session.</p>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
                  <thead>
                    <tr class="text-muted text-uppercase" style="font-size: 0.7rem;">
                      <th>Receipt</th>
                      <th>Player Name</th>
                      <th>Skill Level</th>
                      <th>Slots</th>
                      <th>Fee</th>
                      <th class="text-end">Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($players as $p): ?>
                    <tr>
                      <td><?php echo htmlspecialchars($p['receipt_no']); ?></td>
                      <td class="fw-semibold"><?php echo htmlspecialchars($p['full_name']); ?></td>
                      <td><?php echo htmlspecialchars($p['skill_level']); ?></td>
                      <td><?php echo (int)$p['slots_booked']; ?></td>
                      <td>PHP <?php echo number_format($p['total_fee'], 2); ?></td>
                      <td class="text-end">
                        <form method="POST" action="manage_open_play.php" onsubmit="return confirm('Remove this player from the roster?');">
                          <input type="hidden" name="action" value="remove_player">
                          <input type="hidden" name="reg_id" value="<?php echo $p['reg_id']; ?>">
                          <input type="hidden" name="session_id" value="<?php echo $sid; ?>">
                          <button type="submit" class="btn btn-outline-danger rounded-0 py-0 px-2 small">Remove</button>
                        </form>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endwhile; ?>

      <?php if (!$has_sessions): ?>
        <div class="col-12">
          <div class="editorial-card p-5 text-center text-muted">No Open Play sessions scheduled yet.</div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include 'footer.php'; ?>