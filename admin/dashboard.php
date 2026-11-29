<?php
$pageTitle = "Dashboard";
$activePage = "dashboard";
require_once __DIR__ . '/includes/admin_init.php';
adminRequireAuth();

function dashboardCount(PDO $pdo, string $sql): int
{
    try {
        return (int) $pdo->query($sql)->fetchColumn();
    } catch (Throwable) {
        return 0;
    }
}

$totalMovies = dashboardCount($pdo, 'SELECT COUNT(*) FROM movies');
$upcomingShowtimes = dashboardCount($pdo, 'SELECT COUNT(*) FROM showtimes WHERE TIMESTAMP(show_date, show_time) >= NOW()');
$todaysBookings = dashboardCount($pdo, 'SELECT COUNT(*) FROM bookings WHERE DATE(created_at) = CURDATE()');
$unrepliedReviews = dashboardCount($pdo, "SELECT COUNT(*) FROM customer_reviews WHERE admin_reply IS NULL OR TRIM(admin_reply) = ''");

$todaysRevenue = 0.0;
try {
    $stmt = $pdo->query(
        'SELECT COALESCE(SUM(bs.ticket_price), 0)
         FROM bookings b
         INNER JOIN booking_seats bs ON bs.booking_id = b.booking_id
         WHERE b.booking_status = "Confirmed"
           AND DATE(b.created_at) = CURDATE()'
    );
    $todaysRevenue = (float) $stmt->fetchColumn();
} catch (Throwable) {
    $todaysRevenue = 0.0;
}

$recentBookings = [];
try {
    $stmt = $pdo->query(
        'SELECT
            b.booking_id, b.booking_status, b.created_at,
            c.name AS customer_name,
            m.title,
            s.show_date, s.show_time, s.hall_name,
            COALESCE(SUM(bs.ticket_price), 0) AS total_amount
         FROM bookings b
         LEFT JOIN customers c ON c.customer_id = b.customer_id
         LEFT JOIN showtimes s ON s.showtime_id = b.showtime_id
         LEFT JOIN movies m ON m.movie_id = s.movie_id
         LEFT JOIN booking_seats bs ON bs.booking_id = b.booking_id
         GROUP BY b.booking_id, b.booking_status, b.created_at, c.name, m.title, s.show_date, s.show_time, s.hall_name
         ORDER BY b.created_at DESC, b.booking_id DESC
         LIMIT 6'
    );
    $recentBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable) {
    $recentBookings = [];
}

$recentReviews = [];
try {
    $stmt = $pdo->query(
        'SELECT review_id, customer_name, review, rating, admin_reply, status
         FROM customer_reviews
         ORDER BY review_id DESC
         LIMIT 5'
    );
    $recentReviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable) {
    $recentReviews = [];
}

$flash = adminGetFlash();
$pageTitle = 'Dashboard';
$activePage = 'dashboard';
$pageScript = 'dashboard';
include __DIR__ . '/includes/admin_header.php';
?>
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
    <div>
        <div class="small text-body-secondary mb-1" id="adminCurrentDate"></div>
        <h1 class="display-6 fw-bold mb-2">Dashboard</h1>
        <p class="text-body-secondary mb-0">Operational overview of CineBook movies, schedules, bookings and customer feedback.</p>
    </div>
    <div class="d-flex flex-wrap gap-2"><a href="add_movie.php" class="btn btn-warning fw-semibold px-4">Add Movie</a><a href="manage_showtimes.php" class="btn btn-outline-secondary px-4">Showtimes</a><a href="manage_bookings.php" class="btn btn-outline-secondary px-4">Bookings</a></div>
</div>

<?php if ($flash): ?><div class="alert alert-<?= adminEscape($flash['type'] ?? 'info') ?> alert-dismissible fade show" role="alert" <?= ($flash['type'] ?? '') === 'success' ? 'data-auto-close-success' : '' ?>><?= adminEscape($flash['message'] ?? '') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="small text-body-secondary fw-semibold text-uppercase mb-2">Movies</div>
                <div class="h2 fw-bold mb-1"><?= number_format($totalMovies) ?></div>
                <div class="small text-body-secondary">All movie records</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="small text-body-secondary fw-semibold text-uppercase mb-2">Upcoming Showtimes</div>
                <div class="h2 fw-bold mb-1"><?= number_format($upcomingShowtimes) ?></div>
                <div class="small text-body-secondary">Scheduled from now</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="small text-body-secondary fw-semibold text-uppercase mb-2">Today's Bookings</div>
                <div class="h2 fw-bold mb-1"><?= number_format($todaysBookings) ?></div>
                <div class="small text-body-secondary">Created today</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="small text-body-secondary fw-semibold text-uppercase mb-2">Today's Confirmed Revenue</div>
                <div class="h2 fw-bold mb-1"><?= adminMoney($todaysRevenue) ?></div>
                <div class="small text-body-secondary">Confirmed ticket value</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="small text-body-secondary fw-semibold text-uppercase mb-2">Reviews Waiting</div>
                <div class="h2 fw-bold mb-1"><?= number_format($unrepliedReviews) ?></div>
                <div class="small text-body-secondary">Without admin reply</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-body border-bottom px-4 py-3 d-flex justify-content-between align-items-center gap-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">Recent Bookings</h2>
                    <p class="small text-body-secondary mb-0">Latest customer booking activity.</p>
                </div><a href="manage_bookings.php" class="btn btn-sm btn-outline-secondary">View All</a>
            </div><?php if ($recentBookings): ?><div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Booking</th>
                                <th>Customer</th>
                                <th>Movie</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Amount</th>
                            </tr>
                        </thead>
                        <tbody><?php foreach ($recentBookings as $booking): ?><?php $status = (string) $booking['booking_status'];
                                                                                $class = $status === 'Confirmed' ? 'text-bg-success' : ($status === 'Cancelled' ? 'text-bg-danger' : 'text-bg-warning'); ?><tr>
                                <td class="ps-4">
                                    <div class="fw-semibold">#<?= (int) $booking['booking_id'] ?></div>
                                    <div class="small text-body-secondary"><?= adminEscape(date('M j, g:i A', strtotime($booking['created_at']))) ?></div>
                                </td>
                                <td><?= adminEscape($booking['customer_name'] ?? 'Unknown') ?></td>
                                <td>
                                    <div class="fw-semibold"><?= adminEscape($booking['title'] ?? 'Unavailable Movie') ?></div><?php if (!empty($booking['show_date'])): ?><div class="small text-body-secondary"><?= adminEscape($booking['show_date'] . ' · ' . substr((string) $booking['show_time'], 0, 5) . ' · ' . $booking['hall_name']) ?></div><?php endif; ?>
                                </td>
                                <td><span class="badge <?= $class ?>"><?= adminEscape($status) ?></span></td>
                                <td class="text-end pe-4 fw-semibold"><?= adminMoney($booking['total_amount']) ?></td>
                            </tr><?php endforeach; ?></tbody>
                    </table>
                </div><?php else: ?><div class="p-5 text-center text-body-secondary">No bookings yet.</div><?php endif; ?>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-body border-bottom px-4 py-3">
                <h2 class="h5 fw-bold mb-1">Quick Actions</h2>
                <p class="small text-body-secondary mb-0">Common administration tasks.</p>
            </div>
            <div class="card-body p-4">
                <div class="d-grid gap-3"><a href="manage_movies.php" class="btn btn-outline-secondary text-start py-3">Manage Movies</a><a href="manage_showtimes.php" class="btn btn-outline-secondary text-start py-3">Manage Showtimes</a><a href="manage_bookings.php" class="btn btn-outline-secondary text-start py-3">Manage Bookings</a><a href="manage_seats.php" class="btn btn-outline-secondary text-start py-3">Manage Seats</a><a href="reviews.php?filter=unreplied" class="btn btn-outline-secondary text-start py-3">Reply to Reviews</a><a href="reports.php" class="btn btn-warning text-start py-3 fw-semibold">View Reports</a></div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-body border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
        <div>
            <h2 class="h5 fw-bold mb-1">Recent Reviews</h2>
            <p class="small text-body-secondary mb-0">Latest customer feedback.</p>
        </div><a href="reviews.php" class="btn btn-sm btn-outline-secondary">Manage</a>
    </div><?php if ($recentReviews): ?><div class="list-group list-group-flush"><?php foreach ($recentReviews as $review): ?><?php $hasReply = trim((string) ($review['admin_reply'] ?? '')) !== ''; ?><div class="list-group-item px-4 py-3">
                <div class="d-flex justify-content-between gap-3">
                    <div>
                        <div class="fw-semibold mb-1"><?= adminEscape($review['customer_name'] ?? 'Customer') ?></div>
                        <div class="small text-body-secondary"><?= adminEscape(adminExcerpt($review['review'] ?? '', 180)) ?></div>
                    </div>
                    <div class="text-end flex-shrink-0">
                        <div class="small fw-semibold mb-1"><?= number_format((float) ($review['rating'] ?? 0), 1) ?>/5</div><span class="badge <?= $hasReply ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $hasReply ? 'Replied' : 'Waiting' ?></span>
                    </div>
                </div>
            </div><?php endforeach; ?></div><?php else: ?><div class="p-5 text-center text-body-secondary">No reviews yet.</div><?php endif; ?>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>