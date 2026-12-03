<?php
require_once 'db.php';

$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();

    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $session_id = isset($_POST['session_id']) ? (int)$_POST['session_id'] : 0;
    $user_id = $_SESSION['user_id'];

    if ($action === 'join' && $session_id > 0) {
        $slots_requested = max(1, (int)$_POST['slots_booked']);

        $s_stmt = sqlsrv_query(
            $conn,
            "SELECT s.max_slots, s.fee_per_slot, s.status,
                    (SELECT COALESCE(SUM(r.slots_booked), 0)
                     FROM dbo.KORT_OpenPlayRegistrations r
                     WHERE r.session_id = s.session_id AND r.status = 'Joined') AS booked_slots
             FROM dbo.KORT_OpenPlaySessions s
             WHERE s.session_id = ?",
            array($session_id)
        );
        $sess = sqlsrv_fetch_array($s_stmt, SQLSRV_FETCH_ASSOC);

        if (!$sess || $sess['status'] === 'Cancelled') {
            $error = "This Open Play session is no longer available.";
        } else {
            $remaining = $sess['max_slots'] - $sess['booked_slots'];

            $dup = sqlsrv_query(
                $conn,
                "SELECT reg_id FROM dbo.KORT_OpenPlayRegistrations WHERE session_id = ? AND user_id = ? AND status = 'Joined'",
                array($session_id, $user_id)
            );

            if ($dup && sqlsrv_fetch_array($dup, SQLSRV_FETCH_ASSOC)) {
                $error = "You are already registered for this session. Leave first to adjust your slot count.";
            } elseif ($slots_requested > $remaining) {
                $error = "Only {$remaining} slot(s) remain for this session.";
            } else {
                $total_fee = $slots_requested * (float)$sess['fee_per_slot'];
                $receipt_no = generate_receipt("KRT-OP");

                $ins = sqlsrv_query(
                    $conn,
                    "INSERT INTO dbo.KORT_OpenPlayRegistrations (receipt_no, session_id, user_id, slots_booked, total_fee, status)
                     VALUES (?, ?, ?, ?, ?, 'Joined')",
                    array($receipt_no, $session_id, $user_id, $slots_requested, $total_fee)
                );

                if ($ins) {
                    if ($remaining - $slots_requested <= 0) {
                        sqlsrv_query($conn, "UPDATE dbo.KORT_OpenPlaySessions SET status = 'Full' WHERE session_id = ?", array($session_id));
                    }
                    $message = "Reserved {$slots_requested} slot(s) successfully. Receipt No: {$receipt_no}";
                } else {
                    $error = "Unable to join session. Please try again.";
                }
            }
        }
    } elseif ($action === 'leave' && $session_id > 0) {
        $upd = sqlsrv_query(
            $conn,
            "UPDATE dbo.KORT_OpenPlayRegistrations SET status = 'Cancelled' WHERE session_id = ? AND user_id = ? AND status = 'Joined'",
            array($session_id, $user_id)
        );

        if ($upd) {
            sqlsrv_query($conn, "UPDATE dbo.KORT_OpenPlaySessions SET status = 'Open' WHERE session_id = ? AND status = 'Full'", array($session_id));
            $message = "You have left the Open Play session and released your slot(s).";
        }
    }
}

$group_by = (isset($_GET['group']) && $_GET['group'] === 'venue') ? 'venue' : 'date';
$sport_filter = isset($_GET['sport']) ? trim($_GET['sport']) : '';

$order_sql = $group_by === 'venue'
    ? "ORDER BY v.venue_name ASC, s.session_date ASC, s.start_time ASC"
    : "ORDER BY s.session_date ASC, s.start_time ASC";

$sql = "SELECT s.*, c.court_name, c.sport_type, v.venue_name, v.location
        FROM dbo.KORT_OpenPlaySessions s
        JOIN dbo.KORT_Courts c ON s.court_id = c.court_id
        JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
        WHERE s.status <> 'Cancelled' AND s.session_date >= CAST(GETDATE() AS DATE)";
$params = [];

if ($sport_filter !== '') {
    $sql .= " AND c.sport_type = ?";
    $params[] = $sport_filter;
}

$sql .= " " . $order_sql;
$sessions_stmt = sqlsrv_query($conn, $sql, $params);

$roster_stmt = sqlsrv_query(
    $conn,
    "SELECT r.session_id, r.user_id, r.slots_booked, u.full_name, u.skill_level
     FROM dbo.KORT_OpenPlayRegistrations r
     JOIN dbo.KORT_Users u ON r.user_id = u.user_id
     WHERE r.status = 'Joined'
     ORDER BY r.joined_at ASC"
);

$rosters = [];
while ($r = sqlsrv_fetch_array($roster_stmt, SQLSRV_FETCH_ASSOC)) {
    $rosters[$r['session_id']][] = $r;
}

$grouped_sessions = [];
while ($s = sqlsrv_fetch_array($sessions_stmt, SQLSRV_FETCH_ASSOC)) {
    $key = $group_by === 'venue'
        ? $s['venue_name'] . ' — ' . $s['location']
        : date("l, F d, Y", strtotime($s['session_date']));
    $grouped_sessions[$key][] = $s;
}

include 'header.php';
?>

<section class="py-5">
  <div class="container">
    <div class="row align-items-end mb-4 gy-3">
      <div class="col-lg-6">
        <p class="section-label mb-1">Community Sessions</p>
        <h1 class="h2 fw-bold text-uppercase mb-0">Open Play Lineup</h1>
      </div>
      <div class="col-lg-6 d-flex flex-wrap justify-content-lg-end gap-2">
        <a href="open_play.php?group=date<?php echo $sport_filter ? '&sport=' . urlencode($sport_filter) : ''; ?>"
           class="btn <?php echo $group_by === 'date' ? 'btn-kort-primary' : 'btn-kort-outline'; ?> py-2 px-3">
          Group by Date
        </a>
        <a href="open_play.php?group=venue<?php echo $sport_filter ? '&sport=' . urlencode($sport_filter) : ''; ?>"
           class="btn <?php echo $group_by === 'venue' ? 'btn-kort-primary' : 'btn-kort-outline'; ?> py-2 px-3">
          Group by Venue
        </a>
        <form method="GET" action="open_play.php" class="d-inline-block">
          <input type="hidden" name="group" value="<?php echo htmlspecialchars($group_by); ?>">
          <select name="sport" class="form-select" onchange="this.form.submit()" style="min-width: 150px;">
            <option value="">All Sports</option>
            <?php
            foreach (['Pickleball', 'Badminton', 'Tennis', 'Basketball'] as $sp) {
                $sel = $sport_filter === $sp ? 'selected' : '';
                echo "<option value=\"$sp\" $sel>$sp</option>";
            }
            ?>
          </select>
        </form>
      </div>
    </div>

    <?php if ($message): ?>
      <div class="alert alert-success rounded-0 small"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
      <div class="alert alert-danger rounded-0 small"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (empty($grouped_sessions)): ?>
      <div class="editorial-card p-5 text-center">
        <p class="text-muted mb-0">No upcoming Open Play sessions found.</p>
      </div>
    <?php else: ?>
      <?php foreach ($grouped_sessions as $group_label => $sessions): ?>
        <div class="mb-5">
          <h2 class="h5 fw-bold text-uppercase pb-2 mb-4 border-bottom" style="letter-spacing: 0.12em;">
            <?php echo htmlspecialchars($group_label); ?>
          </h2>

          <div class="row g-4">
            <?php foreach ($sessions as $s):
              $sid = $s['session_id'];
              $players = isset($rosters[$sid]) ? $rosters[$sid] : [];
              $booked = 0;
              $user_joined_slots = 0;
              foreach ($players as $p) {
                  $booked += (int)$p['slots_booked'];
                  if (isset($_SESSION['user_id']) && $p['user_id'] == $_SESSION['user_id']) {
                      $user_joined_slots = (int)$p['slots_booked'];
                  }
              }
              $remaining = max(0, (int)$s['max_slots'] - $booked);
              $pct = $s['max_slots'] > 0 ? min(100, round(($booked / $s['max_slots']) * 100)) : 0;
              $time_label = date("g:i A", strtotime(substr($s['start_time'], 0, 8))) . " - " . date("g:i A", strtotime(substr($s['end_time'], 0, 8)));
            ?>
            <div class="col-lg-6">
              <div class="editorial-card p-4 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <div>
                    <span class="badge-kort text-white me-1" style="background-color: var(--kort-navy);"><?php echo htmlspecialchars($s['sport_type']); ?></span>
                    <span class="badge-kort bg-light text-dark border"><?php echo htmlspecialchars($s['skill_level']); ?></span>
                  </div>
                  <span class="small fw-bold text-uppercase" style="color: <?php echo $remaining > 0 ? 'var(--kort-crimson)' : '#6c757d'; ?>; letter-spacing: 0.08em;">
                    <?php echo $remaining > 0 ? "{$remaining} / {$s['max_slots']} Open" : "Session Full"; ?>
                  </span>
                </div>

                <h3 class="h5 fw-bold mb-2"><?php echo htmlspecialchars($s['title']); ?></h3>

                <div class="small text-muted mb-3">
                  <div><i class="fa-regular fa-calendar me-2"></i><?php echo date("M d, Y", strtotime($s['session_date'])); ?> &middot; <?php echo $time_label; ?></div>
                  <div><i class="fa-solid fa-location-dot me-2"></i><?php echo htmlspecialchars($s['venue_name']); ?> — <?php echo htmlspecialchars($s['court_name']); ?></div>
                </div>

                <div class="progress rounded-0 mb-3" style="height: 6px;">
                  <div class="progress-bar" role="progressbar" style="width: <?php echo $pct; ?>%; background-color: var(--kort-navy);"></div>
                </div>

                <div class="p-3 mb-4 flex-grow-1" style="background-color: var(--kort-surface); border: 1px solid var(--kort-border);">
                  <div class="small fw-bold text-uppercase mb-2" style="font-size: 0.72rem; letter-spacing: 0.1em;">
                    Registered Roster (<?php echo $booked; ?>/<?php echo $s['max_slots']; ?>)
                  </div>
                  <?php if (empty($players)): ?>
                    <p class="small text-muted mb-0">No players registered yet. Be the first to join.</p>
                  <?php else: ?>
                    <div class="d-flex flex-wrap gap-2">
                      <?php foreach ($players as $p): ?>
                        <span class="badge bg-white text-dark border rounded-0 fw-normal py-1 px-2">
                          <i class="fa-regular fa-user me-1 text-muted"></i><?php echo htmlspecialchars($p['full_name']); ?>
                          <?php if ($p['slots_booked'] > 1): ?>
                            <strong class="ms-1">(<?php echo (int)$p['slots_booked']; ?> slots)</strong>
                          <?php endif; ?>
                        </span>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>

                <div class="mt-auto pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-3">
                  <div>
                    <span class="fw-bold">PHP <?php echo number_format($s['fee_per_slot'], 2); ?></span>
                    <span class="text-muted small"> / slot</span>
                  </div>

                  <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="login.php" class="btn btn-kort-outline py-1 px-3">Sign In to Join</a>
                  <?php elseif ($user_joined_slots > 0): ?>
                    <form method="POST" action="open_play.php?group=<?php echo htmlspecialchars($group_by); ?>" class="d-flex align-items-center gap-2">
                      <input type="hidden" name="action" value="leave">
                      <input type="hidden" name="session_id" value="<?php echo $sid; ?>">
                      <span class="small text-success fw-semibold">Joined (<?php echo $user_joined_slots; ?>)</span>
                      <button type="submit" class="btn btn-kort-outline py-1 px-3">Leave</button>
                    </form>
                  <?php elseif ($remaining > 0): ?>
                    <form method="POST" action="open_play.php?group=<?php echo htmlspecialchars($group_by); ?>" class="d-flex align-items-center gap-2">
                      <input type="hidden" name="action" value="join">
                      <input type="hidden" name="session_id" value="<?php echo $sid; ?>">
                      <select name="slots_booked" class="form-select form-select-sm" style="width: 95px;">
                        <?php
                        $max_pick = min(5, $remaining);
                        for ($i = 1; $i <= $max_pick; $i++) {
                            echo "<option value=\"$i\">$i " . ($i === 1 ? "Slot" : "Slots") . "</option>";
                        }
                        ?>
                      </select>
                      <button type="submit" class="btn btn-kort-primary py-1 px-3">Join</button>
                    </form>
                  <?php else: ?>
                    <button type="button" class="btn btn-kort-outline py-1 px-3" disabled>Full</button>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>

<?php include 'footer.php'; ?>