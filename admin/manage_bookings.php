<?php
$pageTitle = "Manage Bookings";
$activePage = "bookings";
require_once __DIR__ . '/includes/admin_init.php';
require_once dirname(__DIR__) . '/includes/notification_helper.php';

adminRequireAuth();

/* =========================================================
   ADMIN BOOKING ACTIONS
   New website bookings start as Pending.
   Only admin can change Pending -> Confirmed.
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');

    if (!adminVerifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {

        adminSetFlash(
            'Your session expired. Refresh the page and try again.',
            'danger'
        );
    } elseif ($bookingId <= 0) {

        adminSetFlash(
            'Invalid booking selected.',
            'danger'
        );
    } else {

        try {

            $stmt = $pdo->prepare(
                "SELECT
                    b.booking_id,
                    b.customer_id,
                    b.booking_status,
                    s.show_date,
                    s.show_time,
                    s.hall_name,
                    m.title AS movie_title
                 FROM bookings b
                 LEFT JOIN showtimes s
                    ON s.showtime_id = b.showtime_id
                 LEFT JOIN movies m
                    ON m.movie_id = s.movie_id
                 WHERE b.booking_id = ?
                 LIMIT 1"
            );

            $stmt->execute([$bookingId]);
            $bookingRow = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$bookingRow) {
                throw new RuntimeException('Booking not found.');
            }

            $currentStatus =
                (string) ($bookingRow['booking_status'] ?? '');

            $bookingCustomerId =
                (int) ($bookingRow['customer_id'] ?? 0);

            if ($action === 'confirm') {


                if ($currentStatus !== 'Pending') {

                    throw new RuntimeException(
                        'Only pending bookings can be confirmed.'
                    );
                }



                // Update booking status

                $stmt = $pdo->prepare("
                 UPDATE bookings

                 SET booking_status = 'Confirmed'

                 WHERE booking_id = ?"
                );


                $stmt->execute([
                    $bookingId
                ]);




                // Customer confirmation notification

                cinebookCreateNotification(
                    $pdo,
                    $bookingCustomerId,
                    'booking',
                    'Booking Confirmed',
                    'Booking #'
                        . $bookingId
                        . ' has been confirmed by CineBook. Your ticket is now available.',
                    'my_bookings.php?booking_id=' . $bookingId
                );



                adminSetFlash(
                    'Booking #'
                        . $bookingId
                        . ' confirmed successfully.',
                    'success'
                );

                /*
     * Create showtime notification
     */

                if (
                    !empty($bookingRow['show_date'])
                    &&
                    !empty($bookingRow['show_time'])
                ) {


                    $showTimestamp = strtotime(
                        $bookingRow['show_date']
                            . ' '
                            . $bookingRow['show_time']
                    );


                    $showtimeText = $showTimestamp !== false
                        ? date(
                            'M j, Y · g:i A',
                            $showTimestamp
                        )
                        : trim(
                            (string)$bookingRow['show_date']
                                . ' '
                                . (string)$bookingRow['show_time']
                        );



                    $movieTitle = trim(
                        (string)($bookingRow['movie_title'] ?? 'Movie')
                    );


                    if ($movieTitle === '') {

                        $movieTitle = 'Movie';
                    }



                    $hallName = trim(
                        (string)($bookingRow['hall_name'] ?? '')
                    );



                    $showtimeMessage =
                        $movieTitle
                        . ' is scheduled for '
                        . $showtimeText;



                    if ($hallName !== '') {

                        $showtimeMessage .=
                            ' in '
                            . $hallName;
                    }


                    $showtimeMessage .= '.';



                    cinebookCreateNotification(
                        $pdo,
                        $bookingCustomerId,
                        'showtime',
                        'Showtime Information',
                        $showtimeMessage,
                        'my_bookings.php?booking_id=' . $bookingId
                    );
                }



                adminSetFlash(
                    'Booking #' . $bookingId . ' confirmed successfully.',
                    'success'
                );
            } elseif ($action === 'cancel') {

                if ($currentStatus === 'Cancelled') {
                    throw new RuntimeException(
                        'This booking is already cancelled.'
                    );
                }

                $pdo->beginTransaction();

                $releaseStmt = $pdo->prepare(
                    "UPDATE seats s
                     INNER JOIN booking_seats bs
                        ON bs.seat_id = s.seat_id
                     SET s.status = 'Available'
                     WHERE bs.booking_id = ?"
                );

                $releaseStmt->execute([$bookingId]);

                $cancelStmt = $pdo->prepare(
                    "UPDATE bookings
                     SET booking_status = 'Cancelled'
                     WHERE booking_id = ?"
                );

                $cancelStmt->execute([$bookingId]);
                $pdo->commit();

                cinebookCreateNotification(
                    $pdo,
                    $bookingCustomerId,
                    'booking',
                    'Booking Cancelled',
                    'Booking #'
                        . $bookingId
                        . ' was cancelled by CineBook. The reserved seats are available again.',
                    'my_bookings.php?booking_id=' . $bookingId
                );

                adminSetFlash(
                    'Booking #' . $bookingId . ' cancelled successfully.',
                    'success'
                );
            } else {

                throw new RuntimeException(
                    'Invalid booking action.'
                );
            }
        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            adminSetFlash(
                $e instanceof RuntimeException
                    ? $e->getMessage()
                    : 'The booking could not be updated.',
                'danger'
            );
        }
    }

    $returnQuery = adminReturnQuery([
        'q' => trim((string) ($_POST['return_q'] ?? '')),
        'status' => (string) ($_POST['return_status'] ?? 'all'),
    ]);

    adminRedirect(
        'manage_bookings.php'
            . ($returnQuery !== '' ? '?' . $returnQuery : '')
    );
}


/* =========================================================
   FILTER
========================================================= */

$q = trim((string) ($_GET['q'] ?? ''));
$status = (string) ($_GET['status'] ?? 'all');

$allowedStatuses = [
    'all',
    'Pending',
    'Confirmed',
    'Cancelled'
];

if (!in_array($status, $allowedStatuses, true)) {
    $status = 'all';
}

$where = [];
$params = [];

if ($q !== '') {

    $where[] =
        '(CAST(b.booking_id AS CHAR) LIKE ?
          OR c.name LIKE ?
          OR c.email LIKE ?
          OR m.title LIKE ?
          OR s.hall_name LIKE ?)';

    $search = '%' . $q . '%';

    $params = [
        $search,
        $search,
        $search,
        $search,
        $search
    ];
}

if ($status !== 'all') {
    $where[] = 'b.booking_status = ?';
    $params[] = $status;
}

$whereSql =
    $where
    ? ' WHERE ' . implode(' AND ', $where)
    : '';


/* =========================================================
   LOAD BOOKINGS
========================================================= */

$stmt = $pdo->prepare(
    'SELECT
        b.booking_id,
        b.booking_status,
        b.created_at,
        b.updated_at,

        c.customer_id,
        c.name AS customer_name,
        c.email,
        c.phone,

        s.showtime_id,
        s.show_date,
        s.show_time,
        s.hall_name,

        m.movie_id,
        m.title,

        COUNT(DISTINCT bs.booking_seat_id) AS seat_count,
        COALESCE(SUM(bs.ticket_price), 0) AS total_amount,

        GROUP_CONCAT(
            DISTINCT st.seat_number
            ORDER BY st.seat_number
            SEPARATOR ", "
        ) AS seat_numbers

     FROM bookings b

     LEFT JOIN customers c
        ON c.customer_id = b.customer_id

     LEFT JOIN showtimes s
        ON s.showtime_id = b.showtime_id

     LEFT JOIN movies m
        ON m.movie_id = s.movie_id

     LEFT JOIN booking_seats bs
        ON bs.booking_id = b.booking_id

     LEFT JOIN seats st
        ON st.seat_id = bs.seat_id'
        . $whereSql .
        ' GROUP BY
        b.booking_id,
        b.booking_status,
        b.created_at,
        b.updated_at,
        c.customer_id,
        c.name,
        c.email,
        c.phone,
        s.showtime_id,
        s.show_date,
        s.show_time,
        s.hall_name,
        m.movie_id,
        m.title

      ORDER BY
        b.booking_id DESC'
);

$stmt->execute($params);

$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =========================================================
   COUNTS
========================================================= */

$totalBookings =
    (int) $pdo
        ->query('SELECT COUNT(*) FROM bookings')
        ->fetchColumn();

$pendingBookings =
    (int) $pdo
        ->query("SELECT COUNT(*) FROM bookings WHERE booking_status = 'Pending'")
        ->fetchColumn();

$confirmedBookings =
    (int) $pdo
        ->query("SELECT COUNT(*) FROM bookings WHERE booking_status = 'Confirmed'")
        ->fetchColumn();

$cancelledBookings =
    (int) $pdo
        ->query("SELECT COUNT(*) FROM bookings WHERE booking_status = 'Cancelled'")
        ->fetchColumn();

$flash = adminGetFlash();

$pageTitle = 'Manage Bookings';
$activePage = 'bookings';
$pageScript = 'management';

include __DIR__ . '/includes/admin_header.php';
?>


<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">

    <div>
        <div class="small text-body-secondary text-uppercase fw-semibold mb-1">
            Customers
        </div>

        <h1 class="display-6 fw-bold mb-2">
            Manage Bookings
        </h1>

        <p class="text-body-secondary mb-0">
            New website bookings remain Pending until an administrator confirms them.
        </p>
    </div>

    <a href="dashboard.php" class="btn btn-outline-secondary">
        Dashboard
    </a>

</div>


<?php if ($flash): ?>

    <div class="alert alert-<?= adminEscape($flash['type'] ?? 'info') ?> alert-dismissible fade show">
        <?= adminEscape($flash['message'] ?? '') ?>

        <button
            class="btn-close"
            type="button"
            data-bs-dismiss="alert"></button>
    </div>

<?php endif; ?>


<!-- COUNTS -->

<div class="row g-3 mb-4">

    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="small text-body-secondary text-uppercase fw-semibold mb-2">
                    Total Bookings
                </div>
                <div class="h2 fw-bold mb-0">
                    <?= number_format($totalBookings) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="small text-body-secondary text-uppercase fw-semibold mb-2">
                    Pending
                </div>
                <div class="h2 fw-bold text-warning mb-0">
                    <?= number_format($pendingBookings) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="small text-body-secondary text-uppercase fw-semibold mb-2">
                    Confirmed
                </div>
                <div class="h2 fw-bold text-success mb-0">
                    <?= number_format($confirmedBookings) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="small text-body-secondary text-uppercase fw-semibold mb-2">
                    Cancelled
                </div>
                <div class="h2 fw-bold text-danger mb-0">
                    <?= number_format($cancelledBookings) ?>
                </div>
            </div>
        </div>
    </div>

</div>


<!-- FILTER -->

<div class="card border-0 shadow-sm mb-4">

    <div class="card-body p-4">

        <form method="GET" class="row g-3 align-items-end">

            <div class="col-lg-8">
                <label for="q" class="form-label fw-semibold">
                    Search
                </label>

                <input
                    id="q"
                    class="form-control"
                    type="search"
                    name="q"
                    value="<?= adminEscape($q) ?>"
                    placeholder="Booking ID, customer, email, movie or hall...">
            </div>

            <div class="col-lg-2">
                <label for="status" class="form-label fw-semibold">
                    Status
                </label>

                <select id="status" class="form-select" name="status">

                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>
                        All
                    </option>

                    <option value="Pending" <?= $status === 'Pending' ? 'selected' : '' ?>>
                        Pending
                    </option>

                    <option value="Confirmed" <?= $status === 'Confirmed' ? 'selected' : '' ?>>
                        Confirmed
                    </option>

                    <option value="Cancelled" <?= $status === 'Cancelled' ? 'selected' : '' ?>>
                        Cancelled
                    </option>

                </select>
            </div>

            <div class="col-lg-2 d-grid">
                <button class="btn btn-outline-secondary" type="submit">
                    Filter
                </button>
            </div>

        </form>

    </div>

</div>


<!-- BOOKING TABLE -->

<div class="card border-0 shadow-sm">

    <div class="card-header bg-body border-bottom px-4 py-3">
        <h2 class="h5 fw-bold mb-0">
            Booking Records
        </h2>
    </div>


    <?php if ($bookings): ?>

        <div class="table-responsive">

            <table class="table align-middle mb-0">

                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Booking</th>
                        <th>Customer</th>
                        <th>Movie / Showtime</th>
                        <th>Seats</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th class="pe-4">Admin Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($bookings as $booking): ?>

                        <?php

                        $bookingId =
                            (int) $booking['booking_id'];

                        $bookingStatus =
                            (string) $booking['booking_status'];

                        if ($bookingStatus === 'Confirmed') {
                            $statusClass = 'text-bg-success';
                        } elseif ($bookingStatus === 'Cancelled') {
                            $statusClass = 'text-bg-danger';
                        } else {
                            $statusClass = 'text-bg-warning';
                        }

                        ?>

                        <tr>

                            <td class="ps-4">

                                <div class="fw-semibold">
                                    #<?= $bookingId ?>
                                </div>

                                <div class="small text-body-secondary">
                                    <?= adminEscape(
                                        date(
                                            'M j, Y g:i A',
                                            strtotime($booking['created_at'])
                                        )
                                    ) ?>
                                </div>

                            </td>


                            <td>

                                <div class="fw-semibold">
                                    <?= adminEscape(
                                        $booking['customer_name']
                                            ?? 'Unknown Customer'
                                    ) ?>
                                </div>

                                <div class="small text-body-secondary">
                                    <?= adminEscape(
                                        $booking['email']
                                            ?? ''
                                    ) ?>
                                </div>

                            </td>


                            <td>

                                <div class="fw-semibold">
                                    <?= adminEscape(
                                        $booking['title']
                                            ?? 'Unavailable Movie'
                                    ) ?>
                                </div>

                                <div class="small text-body-secondary">

                                    <?php if (!empty($booking['show_date'])): ?>

                                        <?= adminEscape(
                                            date(
                                                'M j, Y',
                                                strtotime($booking['show_date'])
                                            )
                                        ) ?>

                                        ·

                                        <?= adminEscape(
                                            date(
                                                'g:i A',
                                                strtotime($booking['show_time'])
                                            )
                                        ) ?>

                                        ·

                                        <?= adminEscape(
                                            $booking['hall_name']
                                                ?? ''
                                        ) ?>

                                    <?php else: ?>
                                        Showtime unavailable
                                    <?php endif; ?>

                                </div>

                            </td>


                            <td>

                                <div>
                                    <?= adminEscape(
                                        $booking['seat_numbers']
                                            ?: '—'
                                    ) ?>
                                </div>

                                <div class="small text-body-secondary">
                                    <?= number_format(
                                        (int) $booking['seat_count']
                                    ) ?> seat unit(s)
                                </div>

                            </td>


                            <td class="fw-semibold">
                                <?= adminMoney(
                                    $booking['total_amount']
                                ) ?>
                            </td>


                            <td>
                                <span class="badge <?= $statusClass ?>">
                                    <?= adminEscape($bookingStatus) ?>
                                </span>
                            </td>


                            <td class="pe-4">

                                <?php if ($bookingStatus === 'Pending'): ?>

                                    <div class="d-flex flex-wrap gap-2">

                                        <form
                                            method="POST"
                                            data-confirm-form="Confirm this booking?">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= adminEscape(adminCsrfToken()) ?>">

                                            <input
                                                type="hidden"
                                                name="booking_id"
                                                value="<?= $bookingId ?>">

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="confirm">

                                            <input
                                                type="hidden"
                                                name="return_q"
                                                value="<?= adminEscape($q) ?>">

                                            <input
                                                type="hidden"
                                                name="return_status"
                                                value="<?= adminEscape($status) ?>">

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-success fw-semibold">
                                                Confirm
                                            </button>

                                        </form>


                                        <form
                                            method="POST"
                                            data-confirm-form="Cancel this booking?">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= adminEscape(adminCsrfToken()) ?>">

                                            <input
                                                type="hidden"
                                                name="booking_id"
                                                value="<?= $bookingId ?>">

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="cancel">

                                            <input
                                                type="hidden"
                                                name="return_q"
                                                value="<?= adminEscape($q) ?>">

                                            <input
                                                type="hidden"
                                                name="return_status"
                                                value="<?= adminEscape($status) ?>">

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-outline-danger">
                                                Cancel
                                            </button>

                                        </form>

                                    </div>


                                <?php elseif ($bookingStatus === 'Confirmed'): ?>

                                    <form
                                        method="POST"
                                        data-confirm-form="Cancel this confirmed booking?">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= adminEscape(adminCsrfToken()) ?>">

                                        <input
                                            type="hidden"
                                            name="booking_id"
                                            value="<?= $bookingId ?>">

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="cancel">

                                        <input
                                            type="hidden"
                                            name="return_q"
                                            value="<?= adminEscape($q) ?>">

                                        <input
                                            type="hidden"
                                            name="return_status"
                                            value="<?= adminEscape($status) ?>">

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-outline-danger">
                                            Cancel Booking
                                        </button>

                                    </form>


                                <?php else: ?>

                                    <span class="small text-body-secondary">
                                        No action
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>


    <?php else: ?>

        <div class="text-center p-5 text-body-secondary">
            No bookings found.
        </div>

    <?php endif; ?>

</div>


<div class="alert alert-info border-0 mt-4 mb-0">
    <strong>Booking flow:</strong>
    website booking → Pending → admin confirms → Confirmed.
    Cancelled bookings release their seats.
</div>


<?php
include __DIR__ . '/includes/admin_footer.php';
?>