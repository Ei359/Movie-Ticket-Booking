<?php
$pageTitle = "Manage Seats";
$activePage = "seats";
require_once __DIR__ . '/includes/admin_init.php';
adminRequireAuth();

$selectedShowtimeId = max(0, (int) ($_GET['showtime_id'] ?? $_POST['showtime_id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_seat'])) {
    $showtimeId = (int) ($_POST['showtime_id'] ?? 0);
    $seatNumber = strtoupper(trim((string) ($_POST['seat_number'] ?? '')));
    $seatType = trim((string) ($_POST['seat_type'] ?? ''));
    $capacity = max(1, (int) ($_POST['capacity'] ?? 1));
    $price = (float) ($_POST['price'] ?? 0);

    if (!adminVerifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        adminSetFlash('Your session expired. Refresh and try again.', 'danger');
    } elseif ($showtimeId <= 0 || $seatNumber === '' || $seatType === '' || $price < 0) {
        adminSetFlash('Showtime, seat number, seat type and a valid price are required.', 'danger');
    } else {
        try {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM seats WHERE showtime_id = ? AND seat_number = ?');
            $stmt->execute([$showtimeId, $seatNumber]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new RuntimeException('That seat number already exists for this showtime.');
            }

            $stmt = $pdo->prepare(
                "INSERT INTO seats (showtime_id, seat_number, seat_type, capacity, price, status)
                 VALUES (?, ?, ?, ?, ?, 'Available')"
            );
            $stmt->execute([$showtimeId, $seatNumber, $seatType, $capacity, $price]);
            adminSetFlash('Seat ' . $seatNumber . ' added successfully.');
        } catch (Throwable $e) {
            adminSetFlash($e instanceof RuntimeException ? $e->getMessage() : 'The seat could not be added.', 'danger');
        }
    }

    adminRedirect('manage_seats.php?showtime_id=' . max(0, $showtimeId));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_seat'])) {
    $seatId = (int) ($_POST['seat_id'] ?? 0);
    $showtimeId = (int) ($_POST['showtime_id'] ?? 0);
    $seatType = trim((string) ($_POST['seat_type'] ?? ''));
    $capacity = max(1, (int) ($_POST['capacity'] ?? 1));
    $price = (float) ($_POST['price'] ?? 0);

    if (!adminVerifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        adminSetFlash('Your session expired. Refresh and try again.', 'danger');
    } elseif ($seatId <= 0 || $seatType === '' || $price < 0) {
        adminSetFlash('Invalid seat update.', 'danger');
    } else {
        try {
            $stmt = $pdo->prepare('UPDATE seats SET seat_type = ?, capacity = ?, price = ? WHERE seat_id = ?');
            $stmt->execute([$seatType, $capacity, $price, $seatId]);
            adminSetFlash('Seat updated successfully.');
        } catch (Throwable $e) {
            adminSetFlash('The seat could not be updated. Check the seat type allowed by your database.', 'danger');
        }
    }

    adminRedirect('manage_seats.php?showtime_id=' . max(0, $showtimeId));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_seat'])) {
    $seatId = (int) ($_POST['seat_id'] ?? 0);
    $showtimeId = (int) ($_POST['showtime_id'] ?? 0);

    if (!adminVerifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        adminSetFlash('Your session expired. Refresh and try again.', 'danger');
    } else {
        try {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM booking_seats WHERE seat_id = ?');
            $stmt->execute([$seatId]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new RuntimeException('This seat cannot be deleted because it has booking history.');
            }

            $stmt = $pdo->prepare('DELETE FROM seats WHERE seat_id = ?');
            $stmt->execute([$seatId]);
            adminSetFlash($stmt->rowCount() === 1 ? 'Seat deleted successfully.' : 'Seat not found.', $stmt->rowCount() === 1 ? 'success' : 'warning');
        } catch (Throwable $e) {
            adminSetFlash($e instanceof RuntimeException ? $e->getMessage() : 'The seat could not be deleted.', 'danger');
        }
    }

    adminRedirect('manage_seats.php?showtime_id=' . max(0, $showtimeId));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['release_orphans'])) {
    $showtimeId = (int) ($_POST['showtime_id'] ?? 0);

    if (!adminVerifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        adminSetFlash('Your session expired. Refresh and try again.', 'danger');
    } elseif ($showtimeId <= 0) {
        adminSetFlash('Select a showtime first.', 'danger');
    } else {
        try {
            $stmt = $pdo->prepare(
                "UPDATE seats s
                 SET s.status = 'Available'
                 WHERE s.showtime_id = ?
                   AND s.status = 'Booked'
                   AND NOT EXISTS (
                       SELECT 1
                       FROM booking_seats bs
                       INNER JOIN bookings b ON b.booking_id = bs.booking_id
                       WHERE bs.seat_id = s.seat_id
                         AND b.booking_status IN ('Pending', 'Confirmed')
                   )"
            );
            $stmt->execute([$showtimeId]);
            adminSetFlash(number_format($stmt->rowCount()) . ' orphaned booked seat(s) released.');
        } catch (Throwable $e) {
            adminSetFlash('Orphaned seats could not be released.', 'danger');
        }
    }

    adminRedirect('manage_seats.php?showtime_id=' . max(0, $showtimeId));
}

$showtimes = $pdo->query(
    'SELECT s.showtime_id, s.show_date, s.show_time, s.hall_name, m.title
     FROM showtimes s
     INNER JOIN movies m ON m.movie_id = s.movie_id
     ORDER BY s.show_date DESC, s.show_time DESC, m.title ASC'
)->fetchAll(PDO::FETCH_ASSOC);

$selectedShowtime = null;
$seats = [];
$totalSeats = 0;
$availableSeats = 0;
$bookedSeats = 0;

if ($selectedShowtimeId > 0) {
    $stmt = $pdo->prepare(
        'SELECT s.showtime_id, s.show_date, s.show_time, s.hall_name, m.title
         FROM showtimes s
         INNER JOIN movies m ON m.movie_id = s.movie_id
         WHERE s.showtime_id = ? LIMIT 1'
    );
    $stmt->execute([$selectedShowtimeId]);
    $selectedShowtime = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($selectedShowtime) {
        $stmt = $pdo->prepare(
            'SELECT
                s.seat_id, s.seat_number, s.seat_type, s.capacity, s.price, s.status,
                COUNT(DISTINCT bs.booking_seat_id) AS history_count,
                COUNT(DISTINCT CASE WHEN b.booking_status IN ("Pending", "Confirmed") THEN b.booking_id END) AS active_booking_count
             FROM seats s
             LEFT JOIN booking_seats bs ON bs.seat_id = s.seat_id
             LEFT JOIN bookings b ON b.booking_id = bs.booking_id
             WHERE s.showtime_id = ?
             GROUP BY s.seat_id, s.seat_number, s.seat_type, s.capacity, s.price, s.status
             ORDER BY LEFT(s.seat_number, 1), CAST(SUBSTRING(s.seat_number, 2) AS UNSIGNED), s.seat_number'
        );
        $stmt->execute([$selectedShowtimeId]);
        $seats = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totalSeats = count($seats);
        foreach ($seats as $seat) {
            if ((string) $seat['status'] === 'Available') {
                $availableSeats++;
            } elseif ((string) $seat['status'] === 'Booked') {
                $bookedSeats++;
            }
        }
    }
}

$flash = adminGetFlash();
$pageTitle = 'Manage Seats';
$activePage = 'seats';
$pageScript = 'management';
include __DIR__ . '/includes/admin_header.php';
?>
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
    <div><div class="small text-body-secondary text-uppercase fw-semibold mb-1">Seat Inventory</div><h1 class="display-6 fw-bold mb-2">Manage Seats</h1><p class="text-body-secondary mb-0">Manage seat inventory, pricing and orphaned booked-seat states.</p></div>
    <a href="manage_showtimes.php" class="btn btn-outline-secondary">Showtimes</a>
</div>

<?php if ($flash): ?><div class="alert alert-<?= adminEscape($flash['type'] ?? 'info') ?> alert-dismissible fade show"><?= adminEscape($flash['message'] ?? '') ?><button class="btn-close" type="button" data-bs-dismiss="alert"></button></div><?php endif; ?>

<div class="card border-0 shadow-sm mb-4"><div class="card-body p-4"><form method="GET" class="row g-3 align-items-end"><div class="col-lg-10"><label for="showtime_id" class="form-label fw-semibold">Showtime</label><select id="showtime_id" class="form-select" name="showtime_id" required><option value="">Select a showtime</option><?php foreach ($showtimes as $show): ?><option value="<?= (int) $show['showtime_id'] ?>" <?= $selectedShowtimeId === (int) $show['showtime_id'] ? 'selected' : '' ?>><?= adminEscape($show['title'] . ' · ' . $show['show_date'] . ' ' . substr((string) $show['show_time'], 0, 5) . ' · ' . $show['hall_name']) ?></option><?php endforeach; ?></select></div><div class="col-lg-2 d-grid"><button class="btn btn-warning fw-semibold" type="submit">Load Seats</button></div></form></div></div>

<?php if ($selectedShowtime): ?>
    <div class="row g-3 mb-4">
        <div class="col-sm-4"><div class="card border-0 shadow-sm"><div class="card-body p-4"><div class="small text-body-secondary text-uppercase fw-semibold">Total Seats</div><div class="h2 fw-bold mb-0"><?= number_format($totalSeats) ?></div></div></div></div>
        <div class="col-sm-4"><div class="card border-0 shadow-sm"><div class="card-body p-4"><div class="small text-body-secondary text-uppercase fw-semibold">Available</div><div class="h2 fw-bold mb-0"><?= number_format($availableSeats) ?></div></div></div></div>
        <div class="col-sm-4"><div class="card border-0 shadow-sm"><div class="card-body p-4"><div class="small text-body-secondary text-uppercase fw-semibold">Booked</div><div class="h2 fw-bold mb-0"><?= number_format($bookedSeats) ?></div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-body border-bottom px-4 py-3"><h2 class="h5 fw-bold mb-1">Add Seat</h2><p class="small text-body-secondary mb-0"><?= adminEscape($selectedShowtime['title'] . ' · ' . $selectedShowtime['hall_name']) ?></p></div>
        <div class="card-body p-4">
            <form method="POST" class="row g-3 align-items-end">
                <input type="hidden" name="csrf_token" value="<?= adminEscape(adminCsrfToken()) ?>"><input type="hidden" name="showtime_id" value="<?= $selectedShowtimeId ?>">
                <div class="col-sm-6 col-lg-2"><label class="form-label fw-semibold" for="seat_number">Seat Number</label><input class="form-control" id="seat_number" name="seat_number" placeholder="A1" maxlength="20" required></div>
                <div class="col-sm-6 col-lg-4"><label class="form-label fw-semibold" for="seat_type">Seat Type</label><input class="form-control" id="seat_type" name="seat_type" placeholder="Use the same type as existing seats" maxlength="100" required></div>
                <div class="col-sm-6 col-lg-2"><label class="form-label fw-semibold" for="capacity">Capacity</label><input class="form-control" id="capacity" type="number" name="capacity" value="1" min="1" max="10" required></div>
                <div class="col-sm-6 col-lg-2"><label class="form-label fw-semibold" for="price">Price (MMK)</label><input class="form-control" id="price" type="number" name="price" min="0" step="1" required></div>
                <div class="col-lg-2 d-grid"><button class="btn btn-warning fw-semibold" type="submit" name="add_seat" value="1">Add Seat</button></div>
            </form>
        </div>
    </div>

    <div class="d-flex justify-content-end mb-3"><form method="POST" data-confirm-form="Release all seats marked Booked that no longer have an active Pending or Confirmed booking?"><input type="hidden" name="csrf_token" value="<?= adminEscape(adminCsrfToken()) ?>"><input type="hidden" name="showtime_id" value="<?= $selectedShowtimeId ?>"><button class="btn btn-outline-warning" type="submit" name="release_orphans" value="1">Release Orphaned Seats</button></form></div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-body border-bottom px-4 py-3"><h2 class="h5 fw-bold mb-0">Seat List</h2></div>
        <?php if ($seats): ?>
            <div class="table-responsive"><table class="table align-middle mb-0"><thead class="table-light"><tr><th class="ps-4">Seat</th><th>Status</th><th>Type</th><th>Capacity</th><th>Price</th><th class="text-end pe-4">Actions</th></tr></thead><tbody>
            <?php foreach ($seats as $seat): ?>
                <?php $editFormId = 'seat-edit-' . (int) $seat['seat_id']; ?>
                <tr>
                    <td class="ps-4 fw-semibold"><?= adminEscape($seat['seat_number']) ?></td>
                    <td><span class="badge <?= $seat['status'] === 'Available' ? 'text-bg-success' : 'text-bg-danger' ?>"><?= adminEscape($seat['status']) ?></span></td>
                    <td><input class="form-control form-control-sm" form="<?= adminEscape($editFormId) ?>" name="seat_type" value="<?= adminEscape($seat['seat_type']) ?>" required></td>
                    <td><input class="form-control form-control-sm" form="<?= adminEscape($editFormId) ?>" type="number" name="capacity" value="<?= (int) $seat['capacity'] ?>" min="1" max="10" required></td>
                    <td><input class="form-control form-control-sm" form="<?= adminEscape($editFormId) ?>" type="number" name="price" value="<?= adminEscape($seat['price']) ?>" min="0" step="1" required></td>
                    <td class="text-end pe-4">
                        <form id="<?= adminEscape($editFormId) ?>" method="POST" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= adminEscape(adminCsrfToken()) ?>">
                            <input type="hidden" name="showtime_id" value="<?= $selectedShowtimeId ?>">
                            <input type="hidden" name="seat_id" value="<?= (int) $seat['seat_id'] ?>">
                            <button class="btn btn-sm btn-outline-primary" type="submit" name="update_seat" value="1">Save</button>
                        </form>
                        <?php if ((int) $seat['history_count'] > 0): ?>
                            <button class="btn btn-sm btn-outline-secondary mt-1" disabled title="Booking history exists">Protected</button>
                        <?php else: ?>
                            <form method="POST" class="d-inline" data-confirm-form="Delete seat <?= adminEscape($seat['seat_number']) ?>? This cannot be undone.">
                                <input type="hidden" name="csrf_token" value="<?= adminEscape(adminCsrfToken()) ?>">
                                <input type="hidden" name="showtime_id" value="<?= $selectedShowtimeId ?>">
                                <input type="hidden" name="seat_id" value="<?= (int) $seat['seat_id'] ?>">
                                <button class="btn btn-sm btn-outline-danger mt-1" type="submit" name="delete_seat" value="1">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php else: ?><div class="text-center p-5 text-body-secondary">No seats exist for this showtime yet.</div><?php endif; ?>
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm"><div class="card-body p-5 text-center text-body-secondary">Select a showtime to manage its seats.</div></div>
<?php endif; ?>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
