<?php
require_once 'db.php';
require_login();

$user_id = $_SESSION['user_id'];
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['cancel_booking_id'])) {
        $bid = (int)$_POST['cancel_booking_id'];
        sqlsrv_query(
            $conn,
            "UPDATE dbo.KORT_Bookings SET status = 'Cancelled' WHERE booking_id = ? AND user_id = ? AND status = 'Confirmed'",
            array($bid, $user_id)
        );
        $message = "Court reservation cancelled.";
    } elseif (isset($_POST['leave_reg_id'])) {
        $rid = (int)$_POST['leave_reg_id'];
        $sid = (int)$_POST['session_id'];
        sqlsrv_query(
            $conn,
            "UPDATE dbo.KORT_OpenPlayRegistrations SET status = 'Cancelled' WHERE reg_id = ? AND user_id = ?",
            array($rid, $user_id)
        );
        sqlsrv_query(
            $conn,
            "UPDATE dbo.KORT_OpenPlaySessions SET status = 'Open' WHERE session_id = ? AND status = 'Full'",
            array($sid)
        );
        $message = "Open Play registration cancelled.";
    }
}

$up_courts_stmt = sqlsrv_query(
    $conn,
    "SELECT b.*, c.court_name, c.sport_type, v.venue_name, v.location
     FROM dbo.KORT_Bookings b
     JOIN dbo.KORT_Courts c ON b.court_id = c.court_id
     JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
     WHERE b.user_id = ? AND b.status = 'Confirmed' AND b.booking_date >= CAST(GETDATE() AS DATE)
     ORDER BY b.booking_date ASC, b.start_time ASC",
    array($user_id)
);

$up_open_stmt = sqlsrv_query(
    $conn,
    "SELECT r.*, s.title, s.session_date, s.start_time, s.end_time, s.skill_level,
            c.court_name, c.sport_type, v.venue_name, v.location
     FROM dbo.KORT_OpenPlayRegistrations r
     JOIN dbo.KORT_OpenPlaySessions s ON r.session_id = s.session_id
     JOIN dbo.KORT_Courts c ON s.court_id = c.court_id
     JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
     WHERE r.user_id = ? AND r.status = 'Joined' AND s.session_date >= CAST(GETDATE() AS DATE)
     ORDER BY s.session_date ASC, s.start_time ASC",
    array($user_id)
);

$past_items = [];

$past_b_stmt = sqlsrv_query(
    $conn,
    "SELECT b.receipt_no, b.booking_date AS event_date, b.start_time, b.end_time, b.total_amount AS amount,
            b.status, c.court_name, c.sport_type, v.venue_name, v.location
     FROM dbo.KORT_Bookings b
     JOIN dbo.KORT_Courts c ON b.court_id = c.court_id
     JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
     WHERE b.user_id = ? AND (b.booking_date < CAST(GETDATE() AS DATE) OR b.status IN ('Completed', 'Cancelled'))",
    array($user_id)
);
while ($row = sqlsrv_fetch_array($past_b_stmt, SQLSRV_FETCH_ASSOC)) {
    $row['category'] = 'Court Rental';
    $row['title'] = $row['court_name'];
    $row['detail'] = $row['sport_type'] . ' Private Booking';
    $past_items[] = $row;
}

$past_op_stmt = sqlsrv_query(
    $conn,
    "SELECT r.receipt_no, s.session_date AS event_date, s.start_time, s.end_time, r.total_fee AS amount,
            r.status, r.slots_booked, s.title, c.court_name, c.sport_type, v.venue_name, v.location
     FROM dbo.KORT_OpenPlayRegistrations r
     JOIN dbo.KORT_OpenPlaySessions s ON r.session_id = s.session_id
     JOIN dbo.KORT_Courts c ON s.court_id = c.court_id
     JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
     WHERE r.user_id = ? AND (s.session_date < CAST(GETDATE() AS DATE) OR r.status = 'Cancelled')",
    array($user_id)
);
while ($row = sqlsrv_fetch_array($past_op_stmt, SQLSRV_FETCH_ASSOC)) {
    $row['category'] = 'Open Play';$row['detail'] = $row['slots_booked'] . ' Slot(s) — ' .$row['court_name'];
    $past_items[] =$row;
}

usort($past_items, function ($a,$b) {
    return strcmp($b['event_date'],$a['event_date']);
});

include 'header.php';
?>

<section class="py-5">
  <div class="container">
    <div class="mb-4">
      <p class="section-label mb-1">Player Dashboard</p>
      <h1 class="h2 fw-bold text-uppercase mb-0">My Schedule &amp; Receipts</h1>
    </div>

    <?php if ($message): ?>
      <div class="alert alert-info rounded-0 small"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <ul class="nav nav-tabs mb-4" id="dashboardTabs" role="tablist">
      <li class="nav-item" role="presentation">
        <button class="nav-link active text-uppercase small fw-bold rounded-0 text-dark" data-bs-toggle="tab" data-bs-target="#tabCourts" type="button">
          Upcoming Court Rentals
        </button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link text-uppercase small fw-bold rounded-0 text-dark" data-bs-toggle="tab" data-bs-target="#tabOpenPlay" type="button">
          Upcoming Open Play
        </button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link text-uppercase small fw-bold rounded-0 text-dark" data-bs-toggle="tab" data-bs-target="#tabHistory" type="button">
          Past Activity &amp; Receipts
        </button>
      </li>
    </ul>

    <div class="tab-content">
      <div class="tab-pane fade show active" id="tabCourts">
        <div class="row g-4">
          <?php
          $has_courts = false;
          while ($b = sqlsrv_fetch_array($up_courts_stmt, SQLSRV_FETCH_ASSOC)):$has_courts = true;
            $t_range = date("g:i A", strtotime(substr($b['start_time'], 0, 8))) . " - " . date("g:i A", strtotime(substr($b['end_time'], 0, 8)));
          ?>
          <div class="col-md-6">
            <div class="editorial-card p-4 h-100 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge-kort bg-dark text-white"><?php echo htmlspecialchars($b['sport_type']); ?></span>
                <span class="small text-muted fw-semibold"><?php echo htmlspecialchars($b['receipt_no']); ?></span>
              </div>
              <h2 class="h5 fw-bold mb-1"><?php echo htmlspecialchars($b['court_name']); ?></h2>
              <p class="small text-muted mb-3">
                <i class="fa-solid fa-location-dot me-1"></i><?php echo htmlspecialchars($b['venue_name']); ?> &middot; <?php echo htmlspecialchars($b['location']); ?>
              </p>
              <p class="small mb-3">
                <i class="fa-regular fa-calendar me-2"></i><?php echo date("F d, Y", strtotime($b['booking_date'])); ?><br>
                <i class="fa-regular fa-clock me-2"></i><?php echo $t_range; ?>
              </p>
              <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                <span class="fw-bold">PHP <?php echo number_format($b['total_amount'], 2); ?></span>
                <div class="d-flex gap-2">
                  <button type="button" class="btn btn-kort-outline py-1 px-3"
                    onclick="showReceipt('<?php echo htmlspecialchars($b['receipt_no'], ENT_QUOTES); ?>', 'Court Rental', '<?php echo htmlspecialchars($b['court_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($b['venue_name'] . ' — ' .$b['location'], ENT_QUOTES); ?>', '<?php echo date('F d, Y', strtotime($b['booking_date'])); ?>', '<?php echo$t_range; ?>', '<?php echo number_format($b['total_amount'], 2); ?>', '<?php echo htmlspecialchars($b['status'], ENT_QUOTES); ?>')">
                    Receipt
                  </button>
                  <form method="POST" action="dashboard.php" onsubmit="return confirm('Cancel this court reservation?');">
                    <input type="hidden" name="cancel_booking_id" value="<?php echo $b['booking_id']; ?>">
                    <button type="submit" class="btn btn-outline-danger rounded-0 py-1 px-3 small text-uppercase">Cancel</button>
                  </form>
                </div>
              </div>
            </div>
          </div>
          <?php endwhile; ?>
          <?php if (!$has_courts): ?>
          <div class="col-12">
            <div class="editorial-card p-5 text-center">
              <p class="text-muted mb-3">You have no upcoming private court rentals.</p>
              <a href="courts.php" class="btn btn-kort-primary">Browse Courts</a>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="tab-pane fade" id="tabOpenPlay">
        <div class="row g-4">
          <?php
          $has_op = false;
          while ($op = sqlsrv_fetch_array($up_open_stmt, SQLSRV_FETCH_ASSOC)):$has_op = true;
            $t_range = date("g:i A", strtotime(substr($op['start_time'], 0, 8))) . " - " . date("g:i A", strtotime(substr($op['end_time'], 0, 8)));
          ?>
          <div class="col-md-6">
            <div class="editorial-card p-4 h-100 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge-kort text-white" style="background-color: var(--kort-navy);"><?php echo htmlspecialchars($op['sport_type']); ?></span>
                <span class="small fw-bold" style="color: var(--kort-crimson);"><?php echo (int)$op['slots_booked']; ?> Slot(s) Booked</span>
              </div>
              <h2 class="h5 fw-bold mb-1"><?php echo htmlspecialchars($op['title']); ?></h2>
              <p class="small text-muted mb-3">
                <i class="fa-solid fa-location-dot me-1"></i><?php echo htmlspecialchars($op['venue_name']); ?> — <?php echo htmlspecialchars($op['court_name']); ?>
              </p>
              <p class="small mb-3">
                <i class="fa-regular fa-calendar me-2"></i><?php echo date("F d, Y", strtotime($op['session_date'])); ?><br>
                <i class="fa-regular fa-clock me-2"></i><?php echo $t_range; ?>
              </p>
              <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                <span class="fw-bold">PHP <?php echo number_format($op['total_fee'], 2); ?></span>
                <div class="d-flex gap-2">
                  <button type="button" class="btn btn-kort-outline py-1 px-3"
                    onclick="showReceipt('<?php echo htmlspecialchars($op['receipt_no'], ENT_QUOTES); ?>', 'Open Play (<?php echo (int)$op['slots_booked']; ?> Slot/s)', '<?php echo htmlspecialchars($op['title'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($op['venue_name'] . ' — ' .$op['court_name'], ENT_QUOTES); ?>', '<?php echo date('F d, Y', strtotime($op['session_date'])); ?>', '<?php echo$t_range; ?>', '<?php echo number_format($op['total_fee'], 2); ?>', '<?php echo htmlspecialchars($op['status'], ENT_QUOTES); ?>')">
                    Receipt
                  </button>
                  <form method="POST" action="dashboard.php" onsubmit="return confirm('Leave this Open Play session?');">
                    <input type="hidden" name="leave_reg_id" value="<?php echo $op['reg_id']; ?>">
                    <input type="hidden" name="session_id" value="<?php echo $op['session_id']; ?>">
                    <button type="submit" class="btn btn-outline-danger rounded-0 py-1 px-3 small text-uppercase">Leave</button>
                  </form>
                </div>
              </div>
            </div>
          </div>
          <?php endwhile; ?>
          <?php if (!$has_op): ?>
          <div class="col-12">
            <div class="editorial-card p-5 text-center">
              <p class="text-muted mb-3">You have not joined any upcoming Open Play sessions.</p>
              <a href="open_play.php" class="btn btn-kort-primary">Explore Open Play</a>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="tab-pane fade" id="tabHistory">
        <div class="editorial-card">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
              <thead style="background-color: var(--kort-surface);">
                <tr class="text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.08em;">
                  <th class="p-3">Receipt No.</th>
                  <th class="p-3">Type</th>
                  <th class="p-3">Court / Session</th>
                  <th class="p-3">Date &amp; Time</th>
                  <th class="p-3">Amount</th>
                  <th class="p-3">Status</th>
                  <th class="p-3 text-end">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($past_items)): ?>
                  <tr>
                    <td colspan="7" class="text-center text-muted p-5">No past activity recorded yet.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($past_items as $item):$t_range = date("g:i A", strtotime(substr($item['start_time'], 0, 8))) . " - " . date("g:i A", strtotime(substr($item['end_time'], 0, 8)));
                  ?>
                  <tr>
                    <td class="p-3 fw-semibold"><?php echo htmlspecialchars($item['receipt_no']); ?></td>
                    <td class="p-3">
                      <span class="badge-kort bg-light text-dark border"><?php echo htmlspecialchars($item['category']); ?></span>
                    </td>
                    <td class="p-3">
                      <div class="fw-semibold"><?php echo htmlspecialchars($item['title']); ?></div>
                      <div class="text-muted"><?php echo htmlspecialchars($item['venue_name']); ?></div>
                    </td>
                    <td class="p-3">
                      <div><?php echo date("M d, Y", strtotime($item['event_date'])); ?></div>
                      <div class="text-muted"><?php echo $t_range; ?></div>
                    </td>
                    <td class="p-3 fw-bold">PHP <?php echo number_format($item['amount'], 2); ?></td>
                    <td class="p-3">
                      <span class="badge-kort <?php echo $item['status'] === 'Cancelled' ? 'bg-secondary' : 'bg-dark'; ?> text-white">
                        <?php echo htmlspecialchars($item['status']); ?>
                      </span>
                    </td>
                    <td class="p-3 text-end">
                      <button type="button" class="btn btn-kort-outline py-1 px-2"
                        onclick="showReceipt('<?php echo htmlspecialchars($item['receipt_no'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($item['category'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($item['title'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($item['venue_name'] . ' — ' .$item['location'], ENT_QUOTES); ?>', '<?php echo date('F d, Y', strtotime($item['event_date'])); ?>', '<?php echo$t_range; ?>', '<?php echo number_format($item['amount'], 2); ?>', '<?php echo htmlspecialchars($item['status'], ENT_QUOTES); ?>')">
                        View Receipt
                      </button>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<div class="modal fade" id="receiptModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-0 border-0">
      <div class="modal-body p-4 p-md-5" id="receiptPrintArea">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
          <div>
            <div class="kort-brand" style="font-size: 1.4rem;">KORT</div>
            <div class="small text-muted text-uppercase" style="letter-spacing: 0.1em;">Official Transaction Receipt</div>
          </div>
          <span id="rStatus" class="badge-kort bg-dark text-white"></span>
        </div>

        <div class="small mb-4">
          <div class="d-flex justify-content-between py-2 border-bottom">
            <span class="text-muted">Receipt No.</span>
            <strong id="rNo"></strong>
          </div>
          <div class="d-flex justify-content-between py-2 border-bottom">
            <span class="text-muted">Player</span>
            <span><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
          </div>
          <div class="d-flex justify-content-between py-2 border-bottom">
            <span class="text-muted">Category</span>
            <span id="rCategory"></span>
          </div>
          <div class="d-flex justify-content-between py-2 border-bottom">
            <span class="text-muted">Item</span>
            <span id="rTitle" class="text-end fw-semibold"></span>
          </div>
          <div class="d-flex justify-content-between py-2 border-bottom">
            <span class="text-muted">Venue</span>
            <span id="rVenue" class="text-end"></span>
          </div>
          <div class="d-flex justify-content-between py-2 border-bottom">
            <span class="text-muted">Date</span>
            <span id="rDate"></span>
          </div>
          <div class="d-flex justify-content-between py-2 border-bottom">
            <span class="text-muted">Time</span>
            <span id="rTime"></span>
          </div>
          <div class="d-flex justify-content-between pt-3 fs-6">
            <span class="fw-bold text-uppercase">Total Paid</span>
            <strong id="rAmount" style="color: var(--kort-navy);"></strong>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <button type="button" class="btn btn-kort-outline py-1 px-3" data-bs-dismiss="modal">Close</button>
          <button type="button" class="btn btn-kort-primary py-1 px-3" onclick="window.print()">
            <i class="fa-solid fa-print me-1"></i>Print
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  function showReceipt(no, category, title, venue, date, time, amount, status) {
    document.getElementById('rNo').textContent = no;
    document.getElementById('rCategory').textContent = category;
    document.getElementById('rTitle').textContent = title;
    document.getElementById('rVenue').textContent = venue;
    document.getElementById('rDate').textContent = date;
    document.getElementById('rTime').textContent = time;
    document.getElementById('rAmount').textContent = 'PHP ' + amount;
    document.getElementById('rStatus').textContent = status;

    const modal = new bootstrap.Modal(document.getElementById('receiptModal'));
    modal.show();
  }
</script>

<?php include 'footer.php'; ?>