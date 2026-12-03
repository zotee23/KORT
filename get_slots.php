<?php
require_once 'db.php';
header('Content-Type: application/json');

$court_id = isset($_GET['court_id']) ? (int)$_GET['court_id'] : 0;
$date = isset($_GET['date']) ? trim($_GET['date']) : '';

if ($court_id <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['error' => 'Invalid court or date.']);
    exit();
}

$court_stmt = sqlsrv_query($conn, "SELECT open_time, close_time, status FROM dbo.KORT_Courts WHERE court_id = ?", array($court_id));
$court = sqlsrv_fetch_array($court_stmt, SQLSRV_FETCH_ASSOC);

if (!$court) {
    echo json_encode(['error' => 'Court not found.']);
    exit();
}

$open_hour = (int)substr($court['open_time'], 0, 2);
$close_hour = (int)substr($court['close_time'], 0, 2);

$busy_ranges = [];

$b_stmt = sqlsrv_query(
    $conn,
    "SELECT start_time, end_time FROM dbo.KORT_Bookings WHERE court_id = ? AND booking_date = ? AND status <> 'Cancelled'",
    array($court_id, $date)
);
while ($r = sqlsrv_fetch_array($b_stmt, SQLSRV_FETCH_ASSOC)) {
    $busy_ranges[] = [
        'start' => substr($r['start_time'], 0, 5),
        'end' => substr($r['end_time'], 0, 5),
        'reason' => 'Booked'
    ];
}

$blk_stmt = sqlsrv_query(
    $conn,
    "SELECT start_time, end_time, reason FROM dbo.KORT_CourtBlocks WHERE court_id = ? AND block_date = ?",
    array($court_id, $date)
);
while ($r = sqlsrv_fetch_array($blk_stmt, SQLSRV_FETCH_ASSOC)) {
    $busy_ranges[] = [
        'start' => substr($r['start_time'], 0, 5),
        'end' => substr($r['end_time'], 0, 5),
        'reason' => 'Blocked: ' . $r['reason']
    ];
}

$op_stmt = sqlsrv_query(
    $conn,
    "SELECT start_time, end_time FROM dbo.KORT_OpenPlaySessions WHERE court_id = ? AND session_date = ? AND status <> 'Cancelled'",
    array($court_id, $date)
);
while ($r = sqlsrv_fetch_array($op_stmt, SQLSRV_FETCH_ASSOC)) {
    $busy_ranges[] = [
        'start' => substr($r['start_time'], 0, 5),
        'end' => substr($r['end_time'], 0, 5),
        'reason' => 'Open Play'
    ];
}

$slots = [];
for ($h = $open_hour; $h < $close_hour; $h++) {
    $slot_start = str_pad($h, 2, '0', STR_PAD_LEFT) . ":00";
    $slot_end = str_pad($h + 1, 2, '0', STR_PAD_LEFT) . ":00";
    $available = ($court['status'] === 'Active');
    $reason = $available ? 'Available' : 'Maintenance';

    if ($available) {
        foreach ($busy_ranges as $range) {
            if ($range['start'] < $slot_end && $range['end'] > $slot_start) {
                $available = false;
                $reason = $range['reason'];
                break;
            }
        }
    }

    $slots[] = [
        'hour' => $h,
        'start' => $slot_start,
        'end' => $slot_end,
        'label' => date("g:i A", strtotime($slot_start)) . " - " . date("g:i A", strtotime($slot_end)),
        'available' => $available,
        'reason' => $reason
    ];
}

echo json_encode(['slots' => $slots]);
?>