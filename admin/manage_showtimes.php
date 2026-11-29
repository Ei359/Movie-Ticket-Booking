<?php
$pageTitle = "Manage Showtimes";
$activePage = "showtimes";
require_once __DIR__ . '/includes/admin_init.php';
adminRequireAuth();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_showtime'])) {
    $movieId = (int) ($_POST['movie_id'] ?? 0);
    $showDate = trim((string) ($_POST['show_date'] ?? ''));
    $showTime = trim((string) ($_POST['show_time'] ?? ''));
    $hallName = trim((string) ($_POST['hall_name'] ?? ''));
    $templateShowtimeId = (int) ($_POST['template_showtime_id'] ?? 0);

    if (!adminVerifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        adminSetFlash('Your session expired. Refresh the page and try again.', 'danger');
    } elseif ($movieId <= 0 || $showDate === '' || $showTime === '' || $hallName === '') {
        adminSetFlash('Movie, date, time and hall are required.', 'danger');
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT COUNT(*) FROM movies WHERE movie_id = ?');
            $stmt->execute([$movieId]);
            if ((int) $stmt->fetchColumn() !== 1) {
                throw new RuntimeException('Selected movie does not exist.');
            }

            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM showtimes
                 WHERE movie_id = ? AND show_date = ? AND show_time = ? AND hall_name = ?'
            );
            $stmt->execute([$movieId, $showDate, $showTime, $hallName]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new RuntimeException('That movie already has the same date, time and hall showtime.');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO showtimes (movie_id, show_date, show_time, hall_name)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$movieId, $showDate, $showTime, $hallName]);
            $newShowtimeId = (int) $pdo->lastInsertId();
            $clonedSeats = 0;

            if ($templateShowtimeId > 0) {
                $stmt = $pdo->prepare(
                    'SELECT seat_number, seat_type, capacity, price
                     FROM seats
                     WHERE showtime_id = ?
                     ORDER BY seat_id ASC'
                );
                $stmt->execute([$templateShowtimeId]);
                $templateSeats = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (!$templateSeats) {
                    throw new RuntimeException('The selected seat template has no seats.');
                }

                $insertSeat = $pdo->prepare(
                    "INSERT INTO seats (showtime_id, seat_number, seat_type, capacity, price, status)
                     VALUES (?, ?, ?, ?, ?, 'Available')"
                );

                foreach ($templateSeats as $seat) {
                    $insertSeat->execute([
                        $newShowtimeId,
                        $seat['seat_number'],
                        $seat['seat_type'],
                        $seat['capacity'],
                        $seat['price'],
                    ]);
                    $clonedSeats++;
                }
            }

            $pdo->commit();

            $message = 'Showtime added successfully.';
            if ($clonedSeats > 0) {
                $message .= ' ' . $clonedSeats . ' seats were copied from the template.';
            } else {
                $message .= ' Add seats from Manage Seats before customers book it.';
            }
            adminSetFlash($message);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            adminSetFlash(
                $e instanceof RuntimeException ? $e->getMessage() : 'The showtime could not be added.',
                'danger'
            );
        }
    }

    adminRedirect('manage_showtimes.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_showtime'])) {
    $showtimeId = (int) ($_POST['showtime_id'] ?? 0);

    if (!adminVerifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        adminSetFlash('Your session expired. Refresh the page and try again.', 'danger');
        adminRedirect('manage_showtimes.php');
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE showtime_id = ?');
        $stmt->execute([$showtimeId]);
        if ((int) $stmt->fetchColumn() > 0) {
            throw new RuntimeException('This showtime cannot be deleted because it has booking history.');
        }

        $stmt = $pdo->prepare('DELETE FROM seats WHERE showtime_id = ?');
        $stmt->execute([$showtimeId]);

        $stmt = $pdo->prepare('DELETE FROM showtimes WHERE showtime_id = ?');
        $stmt->execute([$showtimeId]);
        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('Showtime not found.');
        }

        $pdo->commit();
        adminSetFlash('Showtime deleted successfully.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        adminSetFlash(
            $e instanceof RuntimeException ? $e->getMessage() : 'The showtime could not be deleted.',
            'danger'
        );
    }

    adminRedirect('manage_showtimes.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$date = trim((string) ($_GET['date'] ?? ''));

$movies = $pdo->query('SELECT movie_id, title, status FROM movies ORDER BY title ASC')->fetchAll(PDO::FETCH_ASSOC);

$templateStmt = $pdo->query(
    'SELECT s.showtime_id, s.show_date, s.show_time, s.hall_name, m.title,
            COUNT(st.seat_id) AS seat_count
     FROM showtimes s
     INNER JOIN movies m ON m.movie_id = s.movie_id
     LEFT JOIN seats st ON st.showtime_id = s.showtime_id
     GROUP BY s.showtime_id, s.show_date, s.show_time, s.hall_name, m.title
     HAVING COUNT(st.seat_id) > 0
     ORDER BY s.show_date DESC, s.show_time DESC'
);
$seatTemplates = $templateStmt->fetchAll(PDO::FETCH_ASSOC);

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(m.title LIKE ? OR s.hall_name LIKE ?)';
    $search = '%' . $q . '%';
    $params[] = $search;
    $params[] = $search;
}
if ($date !== '') {
    $where[] = 's.show_date = ?';
    $params[] = $date;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    'SELECT
        s.showtime_id, s.movie_id, s.show_date, s.show_time, s.hall_name,
        m.title, m.status AS movie_status,
        COUNT(DISTINCT st.seat_id) AS seat_count,
        COUNT(DISTINCT b.booking_id) AS booking_count
     FROM showtimes s
     INNER JOIN movies m ON m.movie_id = s.movie_id
     LEFT JOIN seats st ON st.showtime_id = s.showtime_id
     LEFT JOIN bookings b ON b.showtime_id = s.showtime_id'
        . $whereSql .
        ' GROUP BY s.showtime_id, s.movie_id, s.show_date, s.show_time, s.hall_name, m.title, m.status
      ORDER BY s.show_date DESC, s.show_time DESC, m.title ASC'
);
$stmt->execute($params);
$showtimes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalShowtimes = (int) $pdo->query('SELECT COUNT(*) FROM showtimes')->fetchColumn();
$upcomingShowtimes = (int) $pdo->query("SELECT COUNT(*) FROM showtimes WHERE TIMESTAMP(show_date, show_time) >= NOW()")->fetchColumn();
$flash = adminGetFlash();

$pageTitle = 'Manage Showtimes';
$activePage = 'showtimes';
$pageScript = 'management';
include __DIR__ . '/includes/admin_header.php';
?>
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
    <div>
        <div class="small text-body-secondary text-uppercase fw-semibold mb-1">Scheduling</div>
        <h1 class="display-6 fw-bold mb-2">Manage Showtimes</h1>
        <p class="text-body-secondary mb-0">Create, edit and remove movie schedules. Booking history is protected.</p>
    </div>
    <a href="dashboard.php" class="btn btn-outline-secondary">Dashboard</a>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= adminEscape($flash['type'] ?? 'info') ?> alert-dismissible fade show" role="alert">
        <?= adminEscape($flash['message'] ?? '') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="small text-body-secondary text-uppercase fw-semibold mb-2">Total Showtimes</div>
                <div class="h2 fw-bold mb-0"><?= number_format($totalShowtimes) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="small text-body-secondary text-uppercase fw-semibold mb-2">Upcoming</div>
                <div class="h2 fw-bold mb-0"><?= number_format($upcomingShowtimes) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-body border-bottom px-4 py-3">
        <h2 class="h5 fw-bold mb-1">Add Showtime</h2>
        <p class="small text-body-secondary mb-0">Optionally copy an existing seat layout into the new showtime.</p>
    </div>
    <div class="card-body p-4">
        <form method="POST" class="row g-3 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= adminEscape(adminCsrfToken()) ?>">
            <div class="col-lg-4">
                <label class="form-label fw-semibold" for="movie_id">Movie</label>
                <select class="form-select" id="movie_id" name="movie_id" required>
                    <option value="">Select movie</option>
                    <?php foreach ($movies as $movie): ?>
                        <option value="<?= (int) $movie['movie_id'] ?>"><?= adminEscape($movie['title'] . ' — ' . $movie['status']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-lg-2"><label class="form-label fw-semibold" for="show_date">Date</label><input class="form-control" id="show_date" type="date" name="show_date" required></div>
            <div class="col-sm-6 col-lg-2"><label class="form-label fw-semibold" for="show_time">Time</label><input class="form-control" id="show_time" type="time" name="show_time" required></div>
            <div class="col-lg-4"><label class="form-label fw-semibold" for="hall_name">Hall</label><input class="form-control" id="hall_name" name="hall_name" placeholder="Cinema Hall" maxlength="100" required></div>
            <div class="col-lg-10">
                <label class="form-label fw-semibold" for="template_showtime_id">Seat Layout Template</label>
                <select class="form-select" id="template_showtime_id" name="template_showtime_id">
                    <option value="0">No template — add seats manually later</option>
                    <?php foreach ($seatTemplates as $template): ?>
                        <option value="<?= (int) $template['showtime_id'] ?>">
                            <?= adminEscape($template['title'] . ' · ' . $template['hall_name'] . ' · ' . $template['show_date'] . ' ' . substr((string) $template['show_time'], 0, 5) . ' · ' . $template['seat_count'] . ' seats') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 d-grid"><button type="submit" name="add_showtime" value="1" class="btn btn-warning fw-semibold">Add Showtime</button></div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-lg-7"><label class="form-label fw-semibold" for="q">Search</label><input class="form-control" id="q" type="search" name="q" value="<?= adminEscape($q) ?>" placeholder="Movie or hall..."></div>
            <div class="col-lg-3"><label class="form-label fw-semibold" for="date">Date</label><input class="form-control" id="date" type="date" name="date" value="<?= adminEscape($date) ?>"></div>
            <div class="col-lg-2 d-grid"><button class="btn btn-outline-secondary" type="submit">Filter</button></div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-body border-bottom px-4 py-3">
        <h2 class="h5 fw-bold mb-0">Showtime List</h2>
    </div>
    <?php if ($showtimes): ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Movie</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Hall</th>
                        <th class="text-center">Seats</th>
                        <th class="text-center">Bookings</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($showtimes as $show): ?>
                        <?php $hasBookings = (int) $show['booking_count'] > 0; ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold"><?= adminEscape($show['title']) ?></div><span class="badge <?= $show['movie_status'] === 'Now Showing' ? 'text-bg-success' : 'text-bg-warning' ?>"><?= adminEscape($show['movie_status']) ?></span>
                            </td>
                            <td><?= adminEscape(date('M j, Y', strtotime($show['show_date']))) ?></td>
                            <td><?= adminEscape(date('g:i A', strtotime($show['show_time']))) ?></td>
                            <td><?= adminEscape($show['hall_name']) ?></td>
                            <td class="text-center"><?= number_format((int) $show['seat_count']) ?></td>
                            <td class="text-center"><?= number_format((int) $show['booking_count']) ?></td>
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-2 flex-wrap">
                                    <a href="edit_showtime.php?id=<?= (int) $show['showtime_id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <a href="manage_seats.php?showtime_id=<?= (int) $show['showtime_id'] ?>" class="btn btn-sm btn-outline-secondary">Seats</a>
                                    <?php if ($hasBookings): ?>
                                        <button class="btn btn-sm btn-outline-secondary" disabled title="Booking history exists">Has Bookings</button>
                                    <?php else: ?>
                                        <form method="POST" data-confirm-form="Delete this showtime and all of its unused seats? This cannot be undone.">
                                            <input type="hidden" name="csrf_token" value="<?= adminEscape(adminCsrfToken()) ?>">
                                            <input type="hidden" name="showtime_id" value="<?= (int) $show['showtime_id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger" type="submit" name="delete_showtime" value="1">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="text-center p-5 text-body-secondary">No showtimes found.</div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>