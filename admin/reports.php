<?php
$pageTitle = "Reports";
$activePage = "reports";
require_once __DIR__ . '/includes/admin_init.php';
adminRequireAuth();

$today = date('Y-m-d');
$defaultFrom = date('Y-m-01');
$from = trim((string) ($_GET['from'] ?? $defaultFrom));
$to = trim((string) ($_GET['to'] ?? $today));

$validDate = static function (string $value): bool {
    $date = DateTime::createFromFormat('Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
};

if (!$validDate($from)) {
    $from = $defaultFrom;
}
if (!$validDate($to)) {
    $to = $today;
}
if ($from > $to) {
    [$from, $to] = [$to, $from];
}

$fromDateTime = $from . ' 00:00:00';
$toDateTime = $to . ' 23:59:59';

$stmt = $pdo->prepare(
    'SELECT
        COUNT(*) AS total_bookings,
        SUM(CASE WHEN booking_status = "Confirmed" THEN 1 ELSE 0 END) AS confirmed_bookings,
        SUM(CASE WHEN booking_status = "Cancelled" THEN 1 ELSE 0 END) AS cancelled_bookings,
        SUM(CASE WHEN booking_status = "Pending" THEN 1 ELSE 0 END) AS pending_bookings
     FROM bookings
     WHERE created_at BETWEEN ? AND ?'
);
$stmt->execute([$fromDateTime, $toDateTime]);
$bookingStats = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

$stmt = $pdo->prepare(
    'SELECT COALESCE(SUM(bs.ticket_price), 0)
     FROM bookings b
     INNER JOIN booking_seats bs ON bs.booking_id = b.booking_id
     WHERE b.booking_status = "Confirmed"
       AND b.created_at BETWEEN ? AND ?'
);
$stmt->execute([$fromDateTime, $toDateTime]);
$confirmedRevenue = (float) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    'SELECT
        DATE(b.created_at) AS report_date,
        COUNT(DISTINCT b.booking_id) AS booking_count,
        COUNT(DISTINCT CASE WHEN b.booking_status = "Confirmed" THEN b.booking_id END) AS confirmed_count,
        COUNT(DISTINCT CASE WHEN b.booking_status = "Cancelled" THEN b.booking_id END) AS cancelled_count,
        COALESCE(SUM(CASE WHEN b.booking_status = "Confirmed" THEN bs.ticket_price ELSE 0 END), 0) AS revenue
     FROM bookings b
     LEFT JOIN booking_seats bs ON bs.booking_id = b.booking_id
     WHERE b.created_at BETWEEN ? AND ?
     GROUP BY DATE(b.created_at)
     ORDER BY report_date DESC'
);
$stmt->execute([$fromDateTime, $toDateTime]);
$dailyRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    'SELECT
        m.movie_id,
        m.title,
        COUNT(DISTINCT b.booking_id) AS booking_count,
        COUNT(DISTINCT CASE WHEN b.booking_status = "Confirmed" THEN b.booking_id END) AS confirmed_count,
        COALESCE(SUM(CASE WHEN b.booking_status = "Confirmed" THEN bs.ticket_price ELSE 0 END), 0) AS revenue
     FROM movies m
     LEFT JOIN showtimes s ON s.movie_id = m.movie_id
     LEFT JOIN bookings b ON b.showtime_id = s.showtime_id AND b.created_at BETWEEN ? AND ?
     LEFT JOIN booking_seats bs ON bs.booking_id = b.booking_id
     GROUP BY m.movie_id, m.title
     HAVING COUNT(DISTINCT b.booking_id) > 0
     ORDER BY confirmed_count DESC, revenue DESC, m.title ASC
     LIMIT 10'
);
$stmt->execute([$fromDateTime, $toDateTime]);
$popularMovies = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    'SELECT
        s.hall_name,
        COUNT(DISTINCT b.booking_id) AS booking_count,
        COALESCE(SUM(CASE WHEN b.booking_status = "Confirmed" THEN bs.ticket_price ELSE 0 END), 0) AS revenue
     FROM bookings b
     INNER JOIN showtimes s ON s.showtime_id = b.showtime_id
     LEFT JOIN booking_seats bs ON bs.booking_id = b.booking_id
     WHERE b.created_at BETWEEN ? AND ?
     GROUP BY s.hall_name
     ORDER BY revenue DESC, booking_count DESC'
);
$stmt->execute([$fromDateTime, $toDateTime]);
$hallRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalBookings = (int) ($bookingStats['total_bookings'] ?? 0);
$confirmedBookings = (int) ($bookingStats['confirmed_bookings'] ?? 0);
$cancelledBookings = (int) ($bookingStats['cancelled_bookings'] ?? 0);
$pendingBookings = (int) ($bookingStats['pending_bookings'] ?? 0);

$pageTitle = 'Reports';
$activePage = 'reports';
$pageScript = '';
include __DIR__ . '/includes/admin_header.php';
?>
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
    <div>
        <div class="small text-body-secondary text-uppercase fw-semibold mb-1">Analytics</div>
        <h1 class="display-6 fw-bold mb-2">Booking & Revenue Reports</h1>
        <p class="text-body-secondary mb-0">Review booking activity and confirmed ticket value for a selected date range.</p>
    </div>
    <a href="dashboard.php" class="btn btn-outline-secondary">Dashboard</a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-sm-5"><label for="from" class="form-label fw-semibold">From</label><input id="from" class="form-control" type="date" name="from" value="<?= adminEscape($from) ?>"></div>
            <div class="col-sm-5"><label for="to" class="form-label fw-semibold">To</label><input id="to" class="form-control" type="date" name="to" value="<?= adminEscape($to) ?>"></div>
            <div class="col-sm-2 d-grid"><button class="btn btn-warning fw-semibold" type="submit">Run Report</button></div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="small text-body-secondary text-uppercase fw-semibold mb-2">Bookings</div>
                <div class="h2 fw-bold mb-0"><?= number_format($totalBookings) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="small text-body-secondary text-uppercase fw-semibold mb-2">Confirmed</div>
                <div class="h2 fw-bold mb-0"><?= number_format($confirmedBookings) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="small text-body-secondary text-uppercase fw-semibold mb-2">Pending</div>
                <div class="h2 fw-bold mb-0"><?= number_format($pendingBookings) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="small text-body-secondary text-uppercase fw-semibold mb-2">Cancelled</div>
                <div class="h2 fw-bold mb-0"><?= number_format($cancelledBookings) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-12 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="small text-body-secondary text-uppercase fw-semibold mb-2">Confirmed Revenue</div>
                <div class="h2 fw-bold mb-0"><?= adminMoney($confirmedRevenue) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-body border-bottom px-4 py-3">
                <h2 class="h5 fw-bold mb-0">Daily Performance</h2>
            </div><?php if ($dailyRows): ?><div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Date</th>
                                <th>Bookings</th>
                                <th>Confirmed</th>
                                <th>Cancelled</th>
                                <th class="text-end pe-4">Revenue</th>
                            </tr>
                        </thead>
                        <tbody><?php foreach ($dailyRows as $row): ?><tr>
                                    <td class="ps-4 fw-semibold"><?= adminEscape(date('M j, Y', strtotime($row['report_date']))) ?></td>
                                    <td><?= number_format((int) $row['booking_count']) ?></td>
                                    <td><?= number_format((int) $row['confirmed_count']) ?></td>
                                    <td><?= number_format((int) $row['cancelled_count']) ?></td>
                                    <td class="text-end pe-4 fw-semibold"><?= adminMoney($row['revenue']) ?></td>
                                </tr><?php endforeach; ?></tbody>
                    </table>
                </div><?php else: ?><div class="p-5 text-center text-body-secondary">No booking activity in this date range.</div><?php endif; ?>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-body border-bottom px-4 py-3">
                <h2 class="h5 fw-bold mb-0">Performance by Hall</h2>
            </div><?php if ($hallRows): ?><div class="list-group list-group-flush"><?php foreach ($hallRows as $row): ?><div class="list-group-item px-4 py-3 d-flex justify-content-between align-items-center gap-3">
                            <div>
                                <div class="fw-semibold"><?= adminEscape($row['hall_name']) ?></div>
                                <div class="small text-body-secondary"><?= number_format((int) $row['booking_count']) ?> bookings</div>
                            </div>
                            <div class="fw-semibold"><?= adminMoney($row['revenue']) ?></div>
                        </div><?php endforeach; ?></div><?php else: ?><div class="p-5 text-center text-body-secondary">No hall activity in this date range.</div><?php endif; ?>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-body border-bottom px-4 py-3">
        <h2 class="h5 fw-bold mb-1">Top Movies</h2>
        <p class="small text-body-secondary mb-0">Ranked by confirmed bookings, then confirmed ticket value.</p>
    </div><?php if ($popularMovies): ?><div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Movie</th>
                        <th>All Bookings</th>
                        <th>Confirmed</th>
                        <th class="text-end pe-4">Confirmed Revenue</th>
                    </tr>
                </thead>
                <tbody><?php foreach ($popularMovies as $movie): ?><tr>
                            <td class="ps-4 fw-semibold"><?= adminEscape($movie['title']) ?></td>
                            <td><?= number_format((int) $movie['booking_count']) ?></td>
                            <td><?= number_format((int) $movie['confirmed_count']) ?></td>
                            <td class="text-end pe-4 fw-semibold"><?= adminMoney($movie['revenue']) ?></td>
                        </tr><?php endforeach; ?></tbody>
            </table>
        </div><?php else: ?><div class="p-5 text-center text-body-secondary">No movie booking data in this date range.</div><?php endif; ?>
</div>

<div class="alert alert-info border-0 mt-4 mb-0"><strong>Revenue definition:</strong> this report sums saved <code>booking_seats.ticket_price</code> values for Confirmed bookings. Cancelled and Pending bookings are excluded from revenue.</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>