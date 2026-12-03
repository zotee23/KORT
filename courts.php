<?php
require_once 'db.php';
include 'header.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$location = isset($_GET['location']) ? trim($_GET['location']) : '';
$sport = isset($_GET['sport']) ? trim($_GET['sport']) : '';

$loc_stmt = sqlsrv_query($conn, "SELECT DISTINCT location FROM dbo.KORT_Venues ORDER BY location ASC");
$locations = [];
while ($row = sqlsrv_fetch_array($loc_stmt, SQLSRV_FETCH_ASSOC)) {
    $locations[] = $row['location'];
}

$sql = "SELECT c.*, v.venue_name, v.location, v.description
        FROM dbo.KORT_Courts c
        JOIN dbo.KORT_Venues v ON c.venue_id = v.venue_id
        WHERE c.status = 'Active'";
$params = [];

if ($search !== '') {
    $sql .= " AND (c.court_name LIKE ? OR v.venue_name LIKE ? OR v.location LIKE ?)";
    $like = "%" . $search . "%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($location !== '') {
    $sql .= " AND v.location = ?";
    $params[] = $location;
}

if ($sport !== '') {
    $sql .= " AND c.sport_type = ?";
    $params[] = $sport;
}

$sql .= " ORDER BY v.venue_name ASC, c.court_name ASC";
$courts_stmt = sqlsrv_query($conn, $sql, $params);
?>

<section class="py-5">
  <div class="container">
    <div class="row align-items-end mb-4">
      <div class="col-lg-8">
        <p class="section-label mb-1">Catalog</p>
        <h1 class="h2 fw-bold text-uppercase mb-0">Venues &amp; Courts</h1>
      </div>
      <div class="col-lg-4 text-lg-end mt-2 mt-lg-0">
        <span class="small text-muted text-uppercase" style="letter-spacing: 0.12em;">Private Hourly Reservations</span>
      </div>
    </div>

    <div class="editorial-card p-4 mb-5" style="background-color: var(--kort-surface);">
      <form method="GET" action="courts.php" class="row g-3 align-items-end">
        <div class="col-md-4">
          <label class="form-label small text-uppercase fw-semibold">Search Court or Venue</label>
          <input type="text" name="search" class="form-control" placeholder="e.g. Acrylic North, BGC..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label small text-uppercase fw-semibold">Location</label>
          <select name="location" class="form-select">
            <option value="">All Locations</option>
            <?php foreach ($locations as $loc): ?>
              <option value="<?php echo htmlspecialchars($loc); ?>" <?php echo $location === $loc ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($loc); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label small text-uppercase fw-semibold">Sport</label>
          <select name="sport" class="form-select">
            <option value="">All Sports</option>
            <?php
            $sports = ['Pickleball', 'Badminton', 'Tennis', 'Basketball'];
            foreach ($sports as $sp) {
                $sel = $sport === $sp ? 'selected' : '';
                echo "<option value=\"$sp\" $sel>$sp</option>";
            }
            ?>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-kort-primary w-100">Filter</button>
          <a href="courts.php" class="btn btn-kort-outline px-3" title="Reset"><i class="fa-solid fa-rotate-left"></i></a>
        </div>
      </form>
    </div>

    <div class="row g-4">
      <?php
      $count = 0;
      while ($court = sqlsrv_fetch_array($courts_stmt, SQLSRV_FETCH_ASSOC)):
        $count++;
        $open_fmt = date("g:i A", strtotime(substr($court['open_time'], 0, 8)));
        $close_fmt = date("g:i A", strtotime(substr($court['close_time'], 0, 8)));
      ?>
      <div class="col-md-6 col-lg-4">
        <div class="editorial-card h-100 d-flex flex-column">
          <img src="<?php echo htmlspecialchars($court['court_image']); ?>" alt="<?php echo htmlspecialchars($court['court_name']); ?>">
          <div class="p-4 d-flex flex-column flex-grow-1">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="section-label">No. <?php echo str_pad($count, 2, '0', STR_PAD_LEFT); ?></span>
              <span class="badge-kort bg-dark text-white"><?php echo htmlspecialchars($court['sport_type']); ?></span>
            </div>
            <h2 class="h5 fw-bold mb-1"><?php echo htmlspecialchars($court['court_name']); ?></h2>
            <p class="small text-muted mb-2">
              <i class="fa-solid fa-location-dot me-1"></i><?php echo htmlspecialchars($court['venue_name']); ?> &middot; <?php echo htmlspecialchars($court['location']); ?>
            </p>
            <p class="small text-muted mb-3">
              <i class="fa-regular fa-clock me-1"></i><?php echo $open_fmt . " - " . $close_fmt; ?>
            </p>
            <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
              <span class="fw-bold">PHP <?php echo number_format($court['hourly_rate'], 2); ?><span class="text-muted fw-normal small"> / hr</span></span>
              <a href="book_court.php?court_id=<?php echo $court['court_id']; ?>" class="btn btn-kort-primary py-1 px-3">Book Slot</a>
            </div>
          </div>
        </div>
      </div>
      <?php endwhile; ?>

      <?php if ($count === 0): ?>
      <div class="col-12">
        <div class="editorial-card p-5 text-center">
          <p class="text-muted mb-3">No courts matched your current filter criteria.</p>
          <a href="courts.php" class="btn btn-kort-outline">Clear Filters</a>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include 'footer.php'; ?>