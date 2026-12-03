<?php
require_once 'db.php';
include 'header.php';

$stats_sql = "SELECT
    (SELECT COUNT(*)
     FROM dbo.KORT_Bookings
     WHERE status <> 'Cancelled') +
    (SELECT COALESCE(SUM(slots_booked), 0)
     FROM dbo.KORT_OpenPlayRegistrations
     WHERE status = 'Joined') AS total_bookings,
    (SELECT COUNT(*)
     FROM dbo.KORT_Courts
     WHERE status = 'Active') AS active_courts,
    (SELECT COUNT(*)
     FROM dbo.KORT_OpenPlaySessions
     WHERE status <> 'Cancelled' AND session_date >= CAST(GETDATE() AS DATE)) AS open_plays";
$stats_stmt = sqlsrv_query($conn, $stats_sql);
$stats = $stats_stmt ? sqlsrv_fetch_array($stats_stmt, SQLSRV_FETCH_ASSOC) : null;

$total_bookings_count = $stats ? (int)$stats['total_bookings'] : 0;
$active_courts_count = $stats ? (int)$stats['active_courts'] : 0;
$open_plays_count = $stats ? (int)$stats['open_plays'] : 0;

$total_bookings_display = $total_bookings_count < 10 ? str_pad((string)$total_bookings_count, 2, '0', STR_PAD_LEFT) : number_format($total_bookings_count);
$active_courts_display = $active_courts_count < 10 ? str_pad((string)$active_courts_count, 2, '0', STR_PAD_LEFT) : number_format($active_courts_count);
$open_plays_display = $open_plays_count < 10 ? str_pad((string)$open_plays_count, 2, '0', STR_PAD_LEFT) : number_format($open_plays_count);

$courts_sql = "SELECT TOP 3 c.*, v.venue_name, v.location
               FROM dbo.KORT_Courts c
               JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
               WHERE c.status = 'Active'
               ORDER BY c.court_id ASC";
$courts_stmt = sqlsrv_query($conn, $courts_sql);

$sessions_sql = "SELECT TOP 3 s.*, c.court_name, c.sport_type, v.venue_name, v.location,
                        (SELECT COALESCE(SUM(r.slots_booked), 0)
                         FROM dbo.KORT_OpenPlayRegistrations r
                         WHERE r.session_id = s.session_id AND r.status = 'Joined') AS booked_slots
                 FROM dbo.KORT_OpenPlaySessions s
                 JOIN dbo.KORT_Courts c ON s.court_id = c.court_id
                 JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
                 WHERE s.status <> 'Cancelled' AND s.session_date >= CAST(GETDATE() AS DATE)
                 ORDER BY s.session_date ASC, s.start_time ASC";
$sessions_stmt = sqlsrv_query($conn, $sessions_sql);
?>

<section class="editorial-hero">
  <div class="container position-relative">
    <div class="row g-0 align-items-stretch">
      <div class="col-lg-6 pe-lg-4 d-flex flex-column justify-content-between">
        <div class="mb-4">
          <p class="section-label mb-2">Edition 01 — Metro Manila</p>
          <h1 class="fw-bold text-uppercase mb-3" style="font-size: 2.6rem; line-height: 1.15;">
            FIND SPACE.<br> STEP IN.<br>PLAY ON.
          </h1>
          <p class="text-muted mb-4" style="max-width: 460px;">
            Reserve private courts or join live Open Play sessions across the city. Real Time slots, zero friction and instant confirmation.
          </p>
          <div class="d-flex flex-wrap gap-3">
            <a href="courts.php" class="btn btn-kort-primary">Book a Court</a>
            <a href="open_play.php" class="btn btn-kort-outline">Explore Open Play</a>
          </div>
        </div>
        <div class="mt-3">
          <img src="https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?auto=format&fit=crop&w=1000&q=80" alt="KORT Pickleball Court" class="editorial-photo" style="height: 300px;">
        </div>
      </div>

      <div class="col-lg-5 mt-4 mt-lg-0">
        <div class="navy-backdrop h-100 p-4 p-md-5 d-flex flex-column justify-content-between">
          <div>
            <span class="badge-kort bg-white text-dark mb-3 d-inline-block">New Season 2026</span>
            <h2 class="h4 text-uppercase fw-bold mb-2">KORT SCHEDULER</h2>

            <div class="hero-stat-grid">
              <div class="hero-stat-item ps-2">
                <div class="hero-stat-number"><?php echo htmlspecialchars($total_bookings_display); ?></div>
                <div class="hero-stat-label">Total Bookings</div>
              </div>
              <div class="hero-stat-item px-2">
                <div class="hero-stat-number"><?php echo htmlspecialchars($active_courts_display); ?></div>
                <div class="hero-stat-label">Active Courts</div>
              </div>
              <div class="hero-stat-item ps-2">
                <div class="hero-stat-number"><?php echo htmlspecialchars($open_plays_display); ?></div>
                <div class="hero-stat-label">Open Plays</div>
              </div>
            </div>
          </div>
          <img src="https://images.unsplash.com/photo-1554068865-24cecd4e34b8?auto=format&fit=crop&w=900&q=80" alt="KORT Court Architecture" class="editorial-photo" style="height: 260px;">
          <div class="d-flex justify-content-between align-items-center pt-4 mt-3 border-top" style="border-color: rgba(255,255,255,0.2) !important;">
            <span class="small text-uppercase" style="letter-spacing: 0.14em; color: #cbd5e1;">04 Disciplines</span>
            <span class="small text-uppercase fw-semibold" style="letter-spacing: 0.14em; color: #cbd5e1;">Live Availability</span>
          </div>
        </div>
      </div>

      <div class="col-lg-1 d-none d-lg-flex justify-content-end align-items-start pt-2">
        <div class="vertical-tag">DETAIL</div>
      </div>
    </div>
  </div>
</section>

<section class="py-5 border-top">
  <div class="container">
    <div class="mb-4">
      <p class="section-label mb-1">Lineup 01</p>
      <h2 class="h3 fw-bold text-uppercase mb-0">Featured Courts</h2>
    </div>

    <div class="row g-4">
      <?php $num = 1; while ($court = sqlsrv_fetch_array($courts_stmt, SQLSRV_FETCH_ASSOC)): ?>
      <div class="col-md-4">
        <div class="editorial-card h-100 d-flex flex-column">
          <img src="<?php echo htmlspecialchars($court['court_image']); ?>" alt="<?php echo htmlspecialchars($court['court_name']); ?>">
          <div class="p-4 d-flex flex-column flex-grow-1">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="section-label">No. 0<?php echo $num++; ?></span>
              <span class="badge-kort bg-dark text-white"><?php echo htmlspecialchars($court['sport_type']); ?></span>
            </div>
            <h3 class="h5 fw-bold mb-1"><?php echo htmlspecialchars($court['court_name']); ?></h3>
            <p class="text-muted small mb-3">
              <i class="fa-solid fa-location-dot me-1"></i><?php echo htmlspecialchars($court['venue_name']); ?> &middot; <?php echo htmlspecialchars($court['location']); ?>
            </p>
            <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
              <span class="fw-bold">PHP <?php echo number_format($court['hourly_rate'], 2); ?><span class="text-muted fw-normal small"> / hr</span></span>
              <a href="book_court.php?court_id=<?php echo $court['court_id']; ?>" class="btn btn-kort-primary py-1 px-3">Reserve</a>
            </div>
          </div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
  </div>
</section>

<section class="py-5" style="background-color: var(--kort-surface); border-top: 1px solid var(--kort-border);">
  <div class="container">
    <div class="mb-4">
      <p class="section-label mb-1">Lineup 02</p>
      <h2 class="h3 fw-bold text-uppercase mb-0">Upcoming Open Play</h2>
    </div>

    <div class="row g-4">
      <?php while ($session = sqlsrv_fetch_array($sessions_stmt, SQLSRV_FETCH_ASSOC)):
        $remaining = $session['max_slots'] - $session['booked_slots'];
      ?>
      <div class="col-md-4">
        <div class="editorial-card p-4 h-100 d-flex flex-column">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="badge-kort text-white" style="background-color: var(--kort-navy);"><?php echo htmlspecialchars($session['sport_type']); ?></span>
            <span class="small fw-semibold text-uppercase" style="letter-spacing: 0.08em; color: var(--kort-crimson);">
              <?php echo $remaining > 0 ? $remaining . ' Slots Left' : 'Full'; ?>
            </span>
          </div>
          <h3 class="h5 fw-bold mb-2"><?php echo htmlspecialchars($session['title']); ?></h3>
          <p class="small text-muted mb-1">
            <i class="fa-regular fa-calendar me-2"></i><?php echo date("M d, Y", strtotime($session['session_date'])); ?>
          </p>
          <p class="small text-muted mb-1">
            <i class="fa-regular fa-clock me-2"></i><?php echo date("g:i A", strtotime($session['start_time'])) . " - " . date("g:i A", strtotime($session['end_time'])); ?>
          </p>
          <p class="small text-muted mb-4">
            <i class="fa-solid fa-location-dot me-2"></i><?php echo htmlspecialchars($session['venue_name']); ?>
          </p>
          <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
            <span class="fw-bold">PHP <?php echo number_format($session['fee_per_slot'], 2); ?><span class="text-muted fw-normal small"> / slot</span></span>
            <a href="open_play.php" class="btn btn-kort-outline py-1 px-3">View Roster</a>
          </div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
  </div>
</section>

<?php include 'footer.php'; ?>