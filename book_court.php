<?php
require_once 'db.php';

$court_id = isset($_GET['court_id']) ? (int)$_GET['court_id'] : (isset($_POST['court_id']) ? (int)$_POST['court_id'] : 0);

$court_stmt = sqlsrv_query(
    $conn,
    "SELECT c.*, v.venue_name, v.location, v.description
     FROM dbo.KORT_Courts c
     JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
     WHERE c.court_id = ?",
    array($court_id)
);
$court = sqlsrv_fetch_array($court_stmt, SQLSRV_FETCH_ASSOC);

if (!$court) {
    header("Location: courts.php");
    exit();
}

$error = "";
$confirmed_booking = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();

    $booking_date = trim($_POST['booking_date']);
    $start_time = trim($_POST['start_time']);
    $end_time = trim($_POST['end_time']);
    $user_id = $_SESSION['user_id'];

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $booking_date) || empty($start_time) || empty($end_time)) {
        $error = "Please select a valid date and at least one time slot.";
    } elseif ($booking_date < date('Y-m-d')) {
        $error = "Cannot book a date in the past.";
    } elseif ($start_time >= $end_time) {
        $error = "End time must be after start time.";
    } else {
        $start_sql = $start_time . ":00";
        $end_sql = $end_time . ":00";

        $conflict = false;

        $c1 = sqlsrv_query(
            $conn,
            "SELECT booking_id FROM dbo.KORT_Bookings WHERE court_id = ? AND booking_date = ? AND status <> 'Cancelled' AND start_time < ? AND end_time > ?",
            array($court_id, $booking_date, $end_sql, $start_sql)
        );
        if ($c1 && sqlsrv_fetch_array($c1, SQLSRV_FETCH_ASSOC)) {
            $conflict = true;
            $error = "One or more selected hours are already reserved.";
        }

        if (!$conflict) {
            $c2 = sqlsrv_query(
                $conn,
                "SELECT block_id FROM dbo.KORT_CourtBlocks WHERE court_id = ? AND block_date = ? AND start_time < ? AND end_time > ?",
                array($court_id, $booking_date, $end_sql, $start_sql)
            );
            if ($c2 && sqlsrv_fetch_array($c2, SQLSRV_FETCH_ASSOC)) {
                $conflict = true;
                $error = "Selected hours overlap a facility maintenance or holiday block.";
            }
        }

        if (!$conflict) {
            $c3 = sqlsrv_query(
                $conn,
                "SELECT session_id FROM dbo.KORT_OpenPlaySessions WHERE court_id = ? AND session_date = ? AND status <> 'Cancelled' AND start_time < ? AND end_time > ?",
                array($court_id, $booking_date, $end_sql, $start_sql)
            );
            if ($c3 && sqlsrv_fetch_array($c3, SQLSRV_FETCH_ASSOC)) {
                $conflict = true;
                $error = "Selected hours overlap a scheduled Open Play session.";
            }
        }

        if (!$conflict) {
            $hours = ((int)substr($end_time, 0, 2)) - ((int)substr($start_time, 0, 2));
            $total_amount = $hours * (float)$court['hourly_rate'];
            $receipt_no = generate_receipt("KRT");

            $ins = sqlsrv_query(
                $conn,
                "INSERT INTO dbo.KORT_Bookings (receipt_no, user_id, court_id, booking_date, start_time, end_time, total_amount, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'Confirmed')",
                array($receipt_no, $user_id, $court_id, $booking_date, $start_sql, $end_sql, $total_amount)
            );

            if ($ins) {
                $confirmed_booking = [
                    'receipt_no' => $receipt_no,
                    'booking_date' => $booking_date,
                    'start_time' => $start_time,
                    'end_time' => $end_time,
                    'hours' => $hours,
                    'total_amount' => $total_amount
                ];
            } else {
                $error = "Failed to complete reservation. Please try again.";
            }
        }
    }
}

include 'header.php';
?>

<section class="py-5">
  <div class="container">
    <div class="mb-4">
      <a href="courts.php" class="text-dark text-decoration-none small text-uppercase fw-semibold" style="letter-spacing: 0.12em;">
        <i class="fa-solid fa-arrow-left me-2"></i>Back to Courts
      </a>
    </div>

    <?php if ($confirmed_booking): ?>
      <div class="row justify-content-center">
        <div class="col-lg-7">
          <div class="editorial-card p-4 p-md-5" id="receiptPrintArea">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
              <div>
                <p class="section-label mb-1">Reservation Confirmed</p>
                <h1 class="h3 fw-bold text-uppercase mb-0">Booking Receipt</h1>
              </div>
              <span class="badge-kort bg-success text-white">Confirmed</span>
            </div>

            <div class="row g-3 small mb-4">
              <div class="col-sm-6">
                <div class="text-muted text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.1em;">Receipt Number</div>
                <div class="fw-bold fs-6"><?php echo htmlspecialchars($confirmed_booking['receipt_no']); ?></div>
              </div>
              <div class="col-sm-6">
                <div class="text-muted text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.1em;">Player</div>
                <div class="fw-semibold"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
              </div>
              <div class="col-sm-6">
                <div class="text-muted text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.1em;">Venue &amp; Court</div>
                <div class="fw-semibold"><?php echo htmlspecialchars($court['venue_name']); ?></div>
                <div class="text-muted"><?php echo htmlspecialchars($court['court_name']); ?> (<?php echo htmlspecialchars($court['sport_type']); ?>)</div>
              </div>
              <div class="col-sm-6">
                <div class="text-muted text-uppercase" style="font-size: 0.7rem; letter-spacing: 0.1em;">Schedule</div>
                <div class="fw-semibold"><?php echo date("F d, Y", strtotime($confirmed_booking['booking_date'])); ?></div>
                <div class="text-muted">
                  <?php echo date("g:i A", strtotime($confirmed_booking['start_time'])) . " - " . date("g:i A", strtotime($confirmed_booking['end_time'])); ?>
                  (<?php echo $confirmed_booking['hours']; ?> hr<?php echo $confirmed_booking['hours'] > 1 ? 's' : ''; ?>)
                </div>
              </div>
            </div>

            <div class="p-3 d-flex justify-content-between align-items-center mb-4" style="background-color: var(--kort-surface); border: 1px solid var(--kort-border);">
              <span class="text-uppercase small fw-bold" style="letter-spacing: 0.1em;">Total Amount Due</span>
              <span class="fs-5 fw-bold" style="color: var(--kort-navy);">PHP <?php echo number_format($confirmed_booking['total_amount'], 2); ?></span>
            </div>

            <div class="d-flex flex-wrap gap-3">
              <a href="dashboard.php" class="btn btn-kort-primary">Go to My Bookings</a>
              <button type="button" onclick="window.print()" class="btn btn-kort-outline">
                <i class="fa-solid fa-print me-2"></i>Print Receipt
              </button>
            </div>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="row g-5">
        <div class="col-lg-5">
          <div class="editorial-card">
            <img src="<?php echo htmlspecialchars($court['court_image']); ?>" alt="<?php echo htmlspecialchars($court['court_name']); ?>" style="height: 280px;">
            <div class="p-4">
              <span class="badge-kort bg-dark text-white mb-2 d-inline-block"><?php echo htmlspecialchars($court['sport_type']); ?></span>
              <h1 class="h4 fw-bold mb-1"><?php echo htmlspecialchars($court['court_name']); ?></h1>
              <p class="small text-muted mb-3">
                <i class="fa-solid fa-location-dot me-1"></i><?php echo htmlspecialchars($court['venue_name']); ?> &middot; <?php echo htmlspecialchars($court['location']); ?>
              </p>
              <p class="small text-muted mb-4"><?php echo htmlspecialchars($court['description']); ?></p>
              <div class="border-top pt-3 d-flex justify-content-between align-items-center">
                <span class="small text-uppercase text-muted">Hourly Rate</span>
                <span class="fw-bold fs-5">PHP <?php echo number_format($court['hourly_rate'], 2); ?></span>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-7">
          <div class="editorial-card p-4 p-md-5">
            <p class="section-label mb-1">Time Slot Engine</p>
            <h2 class="h3 fw-bold text-uppercase mb-4">Select Date &amp; Hours</h2>

            <?php if ($error): ?>
              <div class="alert alert-danger rounded-0 small"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="book_court.php?court_id=<?php echo $court_id; ?>" id="bookingForm">
              <input type="hidden" name="court_id" value="<?php echo $court_id; ?>">
              <input type="hidden" name="start_time" id="startTimeInput">
              <input type="hidden" name="end_time" id="endTimeInput">

              <div class="mb-4">
                <label class="form-label small text-uppercase fw-semibold">Reservation Date</label>
                <input type="date" name="booking_date" id="bookingDate" class="form-control" min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>" required>
              </div>

              <div class="mb-2 d-flex justify-content-between align-items-center">
                <label class="form-label small text-uppercase fw-semibold mb-0">Available Time Slots</label>
                <span class="small text-muted">Click consecutive hours to extend</span>
              </div>

              <div id="slotsContainer" class="row g-2 mb-4">
                <div class="col-12 small text-muted">Loading available hours...</div>
              </div>

              <div class="p-3 mb-4" style="background-color: var(--kort-surface); border: 1px solid var(--kort-border);">
                <div class="d-flex justify-content-between small mb-1">
                  <span class="text-muted">Selected Schedule</span>
                  <span class="fw-semibold" id="summaryTime">None selected</span>
                </div>
                <div class="d-flex justify-content-between small mb-2">
                  <span class="text-muted">Duration</span>
                  <span class="fw-semibold" id="summaryHours">0 hrs</span>
                </div>
                <div class="d-flex justify-content-between border-top pt-2">
                  <span class="fw-bold text-uppercase small" style="letter-spacing: 0.1em;">Estimated Total</span>
                  <span class="fw-bold fs-5" style="color: var(--kort-navy);" id="summaryTotal">PHP 0.00</span>
                </div>
              </div>

              <?php if (isset($_SESSION['user_id'])): ?>
                <button type="submit" class="btn btn-kort-primary w-100" id="confirmBtn" disabled>Confirm Reservation</button>
              <?php else: ?>
                <a href="login.php" class="btn btn-kort-primary w-100">Sign In to Reserve This Court</a>
              <?php endif; ?>
            </form>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php if (!$confirmed_booking): ?>
<script>
  const courtId = <?php echo $court_id; ?>;
  const hourlyRate = <?php echo (float)$court['hourly_rate']; ?>;
  const dateInput = document.getElementById('bookingDate');
  const slotsContainer = document.getElementById('slotsContainer');
  const startTimeInput = document.getElementById('startTimeInput');
  const endTimeInput = document.getElementById('endTimeInput');
  const summaryTime = document.getElementById('summaryTime');
  const summaryHours = document.getElementById('summaryHours');
  const summaryTotal = document.getElementById('summaryTotal');
  const confirmBtn = document.getElementById('confirmBtn');

  let currentSlots = [];
  let selectedHours = [];

  function formatHourLabel(hourInt) {
    const suffix = hourInt >= 12 ? 'PM' : 'AM';
    const h12 = hourInt % 12 === 0 ? 12 : hourInt % 12;
    return h12 + ':00 ' + suffix;
  }

  function padHour(hourInt) {
    return String(hourInt).padStart(2, '0') + ':00';
  }

  function updateSummary() {
    selectedHours.sort((a, b) => a - b);
    if (selectedHours.length === 0) {
      startTimeInput.value = '';
      endTimeInput.value = '';
      summaryTime.textContent = 'None selected';
      summaryHours.textContent = '0 hrs';
      summaryTotal.textContent = 'PHP 0.00';
      if (confirmBtn) confirmBtn.disabled = true;
      return;
    }

    const startH = selectedHours[0];
    const endH = selectedHours[selectedHours.length - 1] + 1;
    const count = selectedHours.length;
    const total = count * hourlyRate;

    startTimeInput.value = padHour(startH);
    endTimeInput.value = padHour(endH);
    summaryTime.textContent = formatHourLabel(startH) + ' - ' + formatHourLabel(endH);
    summaryHours.textContent = count + (count === 1 ? ' hr' : ' hrs');
    summaryTotal.textContent = 'PHP ' + total.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (confirmBtn) confirmBtn.disabled = false;
  }

  function handleSlotClick(hour) {
    if (selectedHours.includes(hour)) {
      if (hour === selectedHours[0] || hour === selectedHours[selectedHours.length - 1]) {
        selectedHours = selectedHours.filter(h => h !== hour);
      } else {
        selectedHours = [hour];
      }
    } else if (selectedHours.length === 0) {
      selectedHours = [hour];
    } else {
      const minH = selectedHours[0];
      const maxH = selectedHours[selectedHours.length - 1];
      if (hour === minH - 1 || hour === maxH + 1) {
        selectedHours.push(hour);
      } else {
        selectedHours = [hour];
      }
    }
    renderSlots();
    updateSummary();
  }

  function renderSlots() {
    slotsContainer.innerHTML = '';
    if (currentSlots.length === 0) {
      slotsContainer.innerHTML = '<div class="col-12 small text-muted">No operating hours available for this date.</div>';
      return;
    }

    currentSlots.forEach(slot => {
      const col = document.createElement('div');
      col.className = 'col-6 col-sm-4';

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'slot-btn' + (selectedHours.includes(slot.hour) ? ' selected' : '');
      btn.disabled = !slot.available;
      btn.innerHTML = slot.label + (slot.available ? '' : '<div style="font-size:0.65rem;font-weight:400;">' + slot.reason + '</div>');

      if (slot.available) {
        btn.addEventListener('click', () => handleSlotClick(slot.hour));
      }

      col.appendChild(btn);
      slotsContainer.appendChild(col);
    });
  }

  function loadSlots() {
    selectedHours = [];
    updateSummary();
    slotsContainer.innerHTML = '<div class="col-12 small text-muted">Checking availability...</div>';

    fetch('get_slots.php?court_id=' + courtId + '&date=' + encodeURIComponent(dateInput.value))
      .then(res => res.json())
      .then(data => {
        currentSlots = data.slots || [];
        renderSlots();
      })
      .catch(() => {
        slotsContainer.innerHTML = '<div class="col-12 small text-danger">Unable to load slots.</div>';
      });
  }

  dateInput.addEventListener('change', loadSlots);
  loadSlots();
</script>
<?php endif; ?>

<?php include 'footer.php'; ?>