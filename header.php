<?php
$current_page = basename($_SERVER['PHP_SELF']);
$current_sport = isset($_GET['sport']) ? $_GET['sport'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>KORT — Court Rentals & Open Play</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Montserrat:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
  <nav class="navbar navbar-expand-lg kort-navbar">
    <div class="container">
      <a class="kort-brand" href="index.php">K<span class="kort-o-macron">O</span>RT</a>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#kortNav" aria-controls="kortNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="kortNav">
        <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
          <li class="nav-item">
            <a class="nav-link kort-nav-link <?php echo $current_page === 'index.php' ? 'active' : ''; ?>" href="index.php">Home</a>
          </li>
          <li class="nav-item">
            <a class="nav-link kort-nav-link <?php echo $current_page === 'courts.php' ? 'active' : ''; ?>" href="courts.php">Courts</a>
          </li>
          <li class="nav-item">
            <a class="nav-link kort-nav-link <?php echo $current_page === 'open_play.php' ? 'active' : ''; ?>" href="open_play.php">Open Play</a>
          </li>
          <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'player'): ?>
          <li class="nav-item">
            <a class="nav-link kort-nav-link <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">My Bookings</a>
          </li>
          <?php endif; ?>
          <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'manager'): ?>
          <li class="nav-item">
            <a class="nav-link kort-nav-link <?php echo $current_page === 'manager_dashboard.php' ? 'active' : ''; ?>" href="manager_dashboard.php">Manager Console</a>
          </li>
          <?php endif; ?>
        </ul>

        <div class="d-flex align-items-center gap-3">
          <?php if (isset($_SESSION['user_id'])): ?>
            <a href="profile.php" class="kort-nav-link m-0 <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>">
              <i class="fa-regular fa-user me-1"></i><?php echo htmlspecialchars($_SESSION['full_name']); ?>
            </a>
            <a href="logout.php" class="btn btn-kort-outline py-1 px-3">Logout</a>
          <?php else: ?>
            <a href="login.php" class="kort-nav-link m-0">Login</a>
            <a href="register.php" class="btn btn-kort-primary py-1 px-3">Join</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </nav>

  <div class="kort-subbar d-none d-md-block">
    <div class="container d-flex justify-content-between align-items-center gap-3">
      <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'manager'): ?>
        <div class="flex-shrink-0">
          <a href="manage_courts.php" style="<?php echo $current_page === 'manage_courts.php' ? 'color: var(--kort-crimson);' : ''; ?>">Manage Courts</a>
          <a href="manage_open_play.php" style="<?php echo $current_page === 'manage_open_play.php' ? 'color: var(--kort-crimson);' : ''; ?>">Manage Open Play</a>
          <a href="block_hours.php" style="<?php echo $current_page === 'block_hours.php' ? 'color: var(--kort-crimson);' : ''; ?>">Block Hours</a>
        </div>
        <div class="text-muted text-nowrap">
          &bull; FACILITY CONSOLE &bull; REAL-TIME ROSTERS &amp; SLOT BLOCKS &bull;
        </div>
      <?php elseif ($current_page === 'courts.php'): ?>
        <div class="text-muted text-nowrap">
          METRO MANILA &bull; PRIVATE COURTS &amp; OPEN PLAY
        </div>
        <div class="text-nowrap">
          <span class="text-muted me-1">Sport</span>
          <a href="courts.php?sport=Pickleball" class="index-num" style="<?php echo $current_sport === 'Pickleball' ? 'color: var(--kort-crimson); border-color: var(--kort-crimson);' : ''; ?>">01 Pickleball</a>
          <a href="courts.php?sport=Badminton" class="index-num" style="<?php echo $current_sport === 'Badminton' ? 'color: var(--kort-crimson); border-color: var(--kort-crimson);' : ''; ?>">02 Badminton</a>
          <a href="courts.php?sport=Tennis" class="index-num" style="<?php echo $current_sport === 'Tennis' ? 'color: var(--kort-crimson); border-color: var(--kort-crimson);' : ''; ?>">03 Tennis</a>
          <a href="courts.php?sport=Basketball" class="index-num" style="<?php echo $current_sport === 'Basketball' ? 'color: var(--kort-crimson); border-color: var(--kort-crimson);' : ''; ?>">04 Basketball</a>
        </div>
      <?php else: ?>
        <div class="w-100 d-flex justify-content-between align-items-center text-muted text-nowrap">
          <span>METRO MANILA</span>
          <span>&bull;</span>
          <span>PRIVATE COURTS &amp; OPEN PLAY</span>
          <span>&bull;</span>
          <span>PICKLEBALL &middot; BADMINTON &middot; TENNIS &middot; BASKETBALL</span>
          <span>&bull;</span>
          <span>LIVE SLOT AVAILABILITY</span>
          <span>&bull;</span>
          <span>INSTANT RECEIPTS</span>
        </div>
      <?php endif; ?>
    </div>
  </div>
</header>