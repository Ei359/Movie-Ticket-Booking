<?php
require_once __DIR__ . '/includes/admin_init.php';
adminRequireAuth();

$showtimeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$showtimeId || $showtimeId < 1) {
    adminSetFlash('Invalid showtime selected.', 'danger');
    adminRedirect('manage_showtimes.php');
}

$stmt = $pdo->prepare(
    'SELECT s.*, m.title
     FROM showtimes s
     INNER JOIN movies m ON m.movie_id = s.movie_id
     WHERE s.showtime_id = ? LIMIT 1'
);
$stmt->execute([$showtimeId]);
$showtime = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$showtime) {
    adminSetFlash('Showtime not found.', 'danger');
    adminRedirect('manage_showtimes.php');
}

$movies = $pdo->query('SELECT movie_id, title, status FROM movies ORDER BY title ASC')->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE showtime_id = ?');
$stmt->execute([$showtimeId]);
$bookingCount = (int) $stmt->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $movieId = (int) ($_POST['movie_id'] ?? 0);
    $showDate = trim((string) ($_POST['show_date'] ?? ''));
    $showTime = trim((string) ($_POST['show_time'] ?? ''));
    $hallName = trim((string) ($_POST['hall_name'] ?? ''));

    if (!adminVerifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        adminSetFlash('Your session expired. Refresh and try again.', 'danger');
    } elseif ($movieId <= 0 || $showDate === '' || $showTime === '' || $hallName === '') {
        adminSetFlash('Movie, date, time and hall are required.', 'danger');
    } else {
        try {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM movies WHERE movie_id = ?');
            $stmt->execute([$movieId]);
            if ((int) $stmt->fetchColumn() !== 1) {
                throw new RuntimeException('Selected movie does not exist.');
            }

            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM showtimes
                 WHERE movie_id = ? AND show_date = ? AND show_time = ? AND hall_name = ? AND showtime_id <> ?'
            );
            $stmt->execute([$movieId, $showDate, $showTime, $hallName, $showtimeId]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new RuntimeException('Another identical showtime already exists.');
            }

            $stmt = $pdo->prepare(
                'UPDATE showtimes SET movie_id = ?, show_date = ?, show_time = ?, hall_name = ? WHERE showtime_id = ?'
            );
            $stmt->execute([$movieId, $showDate, $showTime, $hallName, $showtimeId]);
            adminSetFlash('Showtime updated successfully.');
        } catch (Throwable $e) {
            adminSetFlash($e instanceof RuntimeException ? $e->getMessage() : 'Showtime could not be updated.', 'danger');
        }
    }

    adminRedirect('edit_showtime.php?id=' . (int) $showtimeId);
}

$flash = adminGetFlash();
$pageTitle = 'Edit Showtime';
$activePage = 'showtimes';
$pageScript = 'management';
include __DIR__ . '/includes/admin_header.php';
?>
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
    <div><div class="small text-body-secondary text-uppercase fw-semibold mb-1">Showtimes</div><h1 class="display-6 fw-bold mb-2">Edit Showtime</h1><p class="text-body-secondary mb-0">Update the scheduled movie, date, time or hall.</p></div>
    <a href="manage_showtimes.php" class="btn btn-outline-secondary">Back to Showtimes</a>
</div>

<?php if ($flash): ?><div class="alert alert-<?= adminEscape($flash['type'] ?? 'info') ?> alert-dismissible fade show"><?= adminEscape($flash['message'] ?? '') ?><button class="btn-close" type="button" data-bs-dismiss="alert"></button></div><?php endif; ?>

<?php if ($bookingCount > 0): ?>
    <div class="alert alert-warning"><strong>Booking history exists:</strong> editing the showtime changes what customers see in their existing booking details. Delete is blocked, but editing remains available.</div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4 p-lg-5">
        <form method="POST" class="row g-4">
            <input type="hidden" name="csrf_token" value="<?= adminEscape(adminCsrfToken()) ?>">
            <div class="col-lg-6">
                <label for="movie_id" class="form-label fw-semibold">Movie</label>
                <select id="movie_id" name="movie_id" class="form-select" required>
                    <?php foreach ($movies as $movie): ?>
                        <option value="<?= (int) $movie['movie_id'] ?>" <?= (int) $movie['movie_id'] === (int) $showtime['movie_id'] ? 'selected' : '' ?>><?= adminEscape($movie['title'] . ' — ' . $movie['status']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-lg-2"><label for="show_date" class="form-label fw-semibold">Date</label><input id="show_date" class="form-control" type="date" name="show_date" value="<?= adminEscape($showtime['show_date']) ?>" required></div>
            <div class="col-sm-6 col-lg-2"><label for="show_time" class="form-label fw-semibold">Time</label><input id="show_time" class="form-control" type="time" name="show_time" value="<?= adminEscape(substr((string) $showtime['show_time'], 0, 5)) ?>" required></div>
            <div class="col-lg-2"><label for="hall_name" class="form-label fw-semibold">Hall</label><input id="hall_name" class="form-control" name="hall_name" value="<?= adminEscape($showtime['hall_name']) ?>" maxlength="100" required></div>
            <div class="col-12 d-flex gap-2"><button class="btn btn-warning fw-semibold px-4" type="submit" name="save" value="1">Save Changes</button><a class="btn btn-outline-secondary px-4" href="manage_showtimes.php">Cancel</a></div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
