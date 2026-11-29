
<?php
/**
 * CineBook — credential-free DEMO checkout.
 *
 * No real payments are processed.
 * No bank card details, CVVs, passwords,
 * wallet phone numbers or wallet PINs are collected.
 *
 * Required existing files:
 * includes/db.php
 * includes/notification_helper.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/notification_helper.php';

function paymentEscape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function paymentGetSelectedSeats(
    PDO $pdo,
    int $showtimeId,
    array $seatIds,
    bool $forUpdate = false
): array {
    if (!$seatIds) {
        return [];
    }

    $placeholders = implode(
        ',',
        array_fill(0, count($seatIds), '?')
    );

    $sql = "
        SELECT
            seat_id,
            showtime_id,
            seat_number,
            seat_type,
            capacity,
            price,
            status
        FROM seats
        WHERE showtime_id = ?
        AND seat_id IN ($placeholders)
        ORDER BY
            LEFT(seat_number, 1) ASC,
            CAST(SUBSTRING(seat_number, 2) AS UNSIGNED) ASC,
            seat_number ASC
    ";

    if ($forUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute(
        array_merge([$showtimeId], $seatIds)
    );

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function paymentTotals(array $seats): array
{
    $amount = 0.0;
    $guests = 0;
    $numbers = [];

    foreach ($seats as $seat) {
        $amount += (float) ($seat['price'] ?? 0);

        $guests += max(
            1,
            (int) ($seat['capacity'] ?? 1)
        );

        $numbers[] = (string) (
            $seat['seat_number'] ?? ''
        );
    }

    return [
        'amount' => $amount,
        'guests' => $guests,
        'numbers' => $numbers
    ];
}

function paymentReference(): string
{
    return 'MOCK-'
        . date('Ymd-His')
        . '-'
        . strtoupper(bin2hex(random_bytes(3)));
}

/* -----------------------------------------
   LOGIN REQUIRED
----------------------------------------- */

if (empty($_SESSION['customer_id'])) {
    $_SESSION['redirect_after_login'] = 'payment.php';

    header('Location: login.php');
    exit;
}

$customerId = (int) $_SESSION['customer_id'];

$customerName = (string) (
    $_SESSION['customer_name'] ?? 'Customer'
);

/* -----------------------------------------
   LOAD CHECKOUT
----------------------------------------- */

$checkout = $_SESSION['mock_checkout'] ?? null;

if (!is_array($checkout)) {
    header('Location: movies.php');
    exit;
}

$movieId = (int) ($checkout['movie_id'] ?? 0);

$showtimeId = (int) (
    $checkout['showtime_id'] ?? 0
);

$checkoutCreatedAt = (int) (
    $checkout['created_at'] ?? 0
);

$rawSeatIds = $checkout['seat_ids'] ?? [];

if (!is_array($rawSeatIds)) {
    $rawSeatIds = [];
}

$seatIds = array_values(
    array_unique(
        array_filter(
            array_map('intval', $rawSeatIds),
            static fn(int $id): bool => $id > 0
        )
    )
);

if (
    $movieId < 1 ||
    $showtimeId < 1 ||
    !$seatIds ||
    count($seatIds) > 100
) {
    unset($_SESSION['mock_checkout']);

    header('Location: movies.php');
    exit;
}

/* -----------------------------------------
   CHECKOUT EXPIRES AFTER 30 MINUTES
----------------------------------------- */

if (
    $checkoutCreatedAt > 0 &&
    time() - $checkoutCreatedAt > 1800
) {
    unset($_SESSION['mock_checkout']);

    header(
        'Location: showtimes.php?id=' . $movieId
    );
    exit;
}

$bookingUrl =
    'booking.php?id='
    . $movieId
    . '&showtime_id='
    . $showtimeId;

$errorMessage = '';
$showtime = false;
$seats = [];

/* -----------------------------------------
   LOAD MOVIE AND SELECTED SEATS
----------------------------------------- */

try {
    $stmt = $pdo->prepare("
        SELECT
            sh.showtime_id,
            sh.movie_id,
            sh.show_date,
            sh.show_time,
            sh.hall_name,
            m.title,
            m.poster,
            m.genre,
            m.duration,
            m.language
        FROM showtimes sh
        INNER JOIN movies m
            ON m.movie_id = sh.movie_id
        WHERE sh.showtime_id = ?
        AND sh.movie_id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $showtimeId,
        $movieId
    ]);

    $showtime = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$showtime) {
        throw new RuntimeException(
            'The selected showtime could not be found.'
        );
    }

    $seats = paymentGetSelectedSeats(
        $pdo,
        $showtimeId,
        $seatIds
    );

    if (count($seats) !== count($seatIds)) {
        throw new RuntimeException(
            'One or more selected seats are invalid. Please select your seats again.'
        );
    }

    foreach ($seats as $seat) {
        if (($seat['status'] ?? '') !== 'Available') {
            throw new RuntimeException(
                'Seat '
                . ($seat['seat_number'] ?? '')
                . ' is no longer available. Please select seats again.'
            );
        }
    }

} catch (RuntimeException $e) {
    $errorMessage = $e->getMessage();

} catch (Throwable $e) {
    error_log(
        'CineBook demo checkout load failed: '
        . $e->getMessage()
    );

    $errorMessage =
        'Unable to load checkout details. Please try again later.';
}

/* -----------------------------------------
   CALCULATE TOTAL
----------------------------------------- */

$summary = paymentTotals($seats);

$totalAmount = (float) $summary['amount'];
$guestCount = (int) $summary['guests'];
$seatNumbers = $summary['numbers'];

/* -----------------------------------------
   CSRF PROTECTION
----------------------------------------- */

if (empty($_SESSION['payment_csrf_token'])) {
    $_SESSION['payment_csrf_token'] =
        bin2hex(random_bytes(32));
}

/* -----------------------------------------
   DEMO PAYMENT METHODS
----------------------------------------- */

// These existing values are preserved for
// compatibility with your payment reports.

$validMethods = [
    'Card',
    'KBZPay',
    'WavePay'
];

$selectedMethod = 'Card';
$selectedOutcome = 'approved';

/* -----------------------------------------
   PROCESS DEMO PAYMENT
----------------------------------------- */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    $errorMessage === ''
) {
    $csrf = (string) (
        $_POST['csrf_token'] ?? ''
    );

    $selectedMethod = (string) (
        $_POST['payment_method'] ?? ''
    );

    $selectedOutcome = (string) (
        $_POST['demo_outcome'] ?? ''
    );

    if (
        $csrf === '' ||
        !hash_equals(
            (string) $_SESSION['payment_csrf_token'],
            $csrf
        )
    ) {
        $errorMessage =
            'Your session expired. Please reload the page and try again.';

    } elseif (
        !in_array(
            $selectedMethod,
            $validMethods,
            true
        )
    ) {
        $errorMessage =
            'Please select a demonstration payment method.';

    } elseif (
        !in_array(
            $selectedOutcome,
            ['approved', 'declined'],
            true
        )
    ) {
        $errorMessage =
            'Please select a demonstration outcome.';

    } elseif ($selectedOutcome === 'declined') {

        // No booking or payment is recorded.

        $errorMessage =
            'Demo payment declined as requested. '
            . 'No booking was created and no money was charged.';

    } else {

        try {
            $pdo->beginTransaction();

            /* LOCK SELECTED SEATS */

            $lockedSeats = paymentGetSelectedSeats(
                $pdo,
                $showtimeId,
                $seatIds,
                true
            );

            if (
                count($lockedSeats) !== count($seatIds)
            ) {
                throw new RuntimeException(
                    'One or more seats are no longer available. No booking was created.'
                );
            }

            foreach ($lockedSeats as $seat) {
                if (
                    ($seat['status'] ?? '') !== 'Available'
                ) {
                    throw new RuntimeException(
                        'Seat '
                        . ($seat['seat_number'] ?? '')
                        . ' was booked by another customer. No booking was created.'
                    );
                }
            }

            /* RECHECK DATABASE PRICES */

            $lockedSummary = paymentTotals(
                $lockedSeats
            );

            $finalAmount = (float) (
                $lockedSummary['amount']
            );

            $finalGuests = (int) (
                $lockedSummary['guests']
            );

            /* CREATE PENDING BOOKING */

            $bookingStmt = $pdo->prepare("
                INSERT INTO bookings
                    (
                        customer_id,
                        showtime_id,
                        booking_status
                    )
                VALUES
                    (?, ?, 'Pending')
            ");

            $bookingStmt->execute([
                $customerId,
                $showtimeId
            ]);

            $bookingId = (int) (
                $pdo->lastInsertId()
            );

            /* SAVE BOOKED SEATS */

            $bookingSeatStmt = $pdo->prepare("
                INSERT INTO booking_seats
                    (
                        booking_id,
                        seat_id,
                        ticket_price
                    )
                VALUES (?, ?, ?)
            ");

            foreach ($lockedSeats as $seat) {
                $bookingSeatStmt->execute([
                    $bookingId,
                    (int) $seat['seat_id'],
                    (float) $seat['price']
                ]);
            }

            /* UPDATE SEAT AVAILABILITY */

            $placeholders = implode(
                ',',
                array_fill(
                    0,
                    count($seatIds),
                    '?'
                )
            );

            $seatUpdate = $pdo->prepare("
                UPDATE seats
                SET status = 'Booked'
                WHERE showtime_id = ?
                AND seat_id IN ($placeholders)
                AND status = 'Available'
            ");

            $seatUpdate->execute(
                array_merge(
                    [$showtimeId],
                    $seatIds
                )
            );

            if (
                $seatUpdate->rowCount()
                !== count($seatIds)
            ) {
                throw new RuntimeException(
                    'Seat availability changed. No booking was created.'
                );
            }

            /* RECORD SIMULATED PAYMENT */

            $transactionReference =
                paymentReference();

            // 'Paid' remains the database status
            // for compatibility with existing reports.
            // No real payment gateway is contacted.

            $paymentStmt = $pdo->prepare("
                INSERT INTO payments
                    (
                        booking_id,
                        amount,
                        payment_method,
                        payment_status,
                        transaction_reference,
                        paid_at
                    )
                VALUES
                    (?, ?, ?, 'Paid', ?, NOW())
            ");

            $paymentStmt->execute([
                $bookingId,
                $finalAmount,
                $selectedMethod,
                $transactionReference
            ]);

            /* COMMIT BOOKING */

            $pdo->commit();

            /* CUSTOMER NOTIFICATIONS */

            // Notifications are sent after commit.
            // A notification failure must not undo
            // an already committed booking.

            try {
                $bookingLink =
                    'my_bookings.php?booking_id='
                    . $bookingId;

                cinebookCreateNotification(
                    $pdo,
                    $customerId,
                    'booking',
                    'Booking Pending',
                    'Your booking #'
                    . $bookingId
                    . ' is waiting for administrator confirmation.',
                    $bookingLink
                );

                cinebookCreateNotification(
                    $pdo,
                    $customerId,
                    'payment',
                    'Demo Payment Recorded',
                    'A simulated payment of '
                    . number_format($finalAmount, 0)
                    . ' MMK was recorded for booking #'
                    . $bookingId
                    . '. No real money was charged.',
                    $bookingLink
                );

            } catch (Throwable $notificationError) {
                error_log(
                    'CineBook notification failed: '
                    . $notificationError->getMessage()
                );
            }

            /* CLEAR CHECKOUT SESSION */

            unset(
                $_SESSION['mock_checkout'],
                $_SESSION['pending_booking']
            );

            $_SESSION['payment_csrf_token'] =
                bin2hex(random_bytes(32));

            $_SESSION['booking_success'] =
                'Demo payment completed. Booking #'
                . $bookingId
                . ' created for '
                . $finalGuests
                . ' guest(s). '
                . 'Status: Pending administrator confirmation. '
                . 'Simulated total: '
                . number_format($finalAmount, 0)
                . ' MMK. Ref: '
                . $transactionReference
                . '. No real money was charged.';

            header(
                'Location: my_bookings.php?booking_id='
                . $bookingId
                . '&payment=success'
            );

            exit;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                'CineBook demo checkout failed: '
                . $e->getMessage()
            );

            $errorMessage =
                $e instanceof RuntimeException
                    ? $e->getMessage()
                    : 'Unable to complete the demo booking. Please try again.';
        }
    }
}

/* -----------------------------------------
   PAGE HEADER
----------------------------------------- */

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';

?>

<main class="bg-body">

    <div class="container py-5">

        <!-- PAGE TITLE -->

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">

            <div>
                <div class="text-warning fw-bold small text-uppercase mb-1">
                    CineBook Educational Demo
                </div>

                <h1 class="fw-bold mb-2">
                    Demo Checkout
                </h1>

                <p class="text-body-secondary mb-0">
                    No real transactions. No card numbers, CVVs,
                    passwords or wallet PINs required.
                </p>
            </div>

            <a
                href="<?= paymentEscape($bookingUrl) ?>"
                class="btn btn-outline-secondary rounded-pill px-4"
            >
                <i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>
                Back to Booking
            </a>

        </div>

        <!-- ERROR MESSAGE -->

        <?php if ($errorMessage !== ''): ?>

            <div class="alert alert-danger rounded-4 shadow-sm" role="alert">

                <i class="fa-solid fa-circle-exclamation me-2" aria-hidden="true"></i>

                <?= paymentEscape($errorMessage) ?>

            </div>

        <?php endif; ?>

        <!-- DEMO NOTICE -->

        <div class="alert alert-warning rounded-4 shadow-sm d-flex gap-3 align-items-start" role="note">

            <i class="fa-solid fa-flask fa-lg mt-1" aria-hidden="true"></i>

            <div>

                <strong>
                    Simulation Only — No Real Payment
                </strong>

                <div class="small mt-1">

                    This is a student project. Every payment method
                    below is fictional for testing.

                    Do not enter any real banking or card information.

                    Nothing will be charged.

                    You can test an approved or declined outcome
                    without entering financial credentials.

                </div>

            </div>

        </div>

        <!-- CHECKOUT CONTENT -->

        <?php if ($showtime && $seats): ?>

            <div class="row g-4 align-items-start">

                <!-- LEFT: DEMO PAYMENT -->

                <div class="col-xl-8">

                    <section class="card border border-secondary-subtle rounded-4 shadow-sm overflow-hidden">

                        <div class="card-header bg-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-2">

                            <div>

                                <h2 class="h5 fw-bold mb-1">

                                    <i class="fa-solid fa-ticket text-warning me-2" aria-hidden="true"></i>

                                    Select a Demo Payment Method

                                </h2>

                                <div class="small text-body-secondary">

                                    For display only; no payment services are connected.

                                </div>

                            </div>

                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-2">

                                <i class="fa-solid fa-flask me-1" aria-hidden="true"></i>

                                Demo Mode

                            </span>

                        </div>

                        <div class="card-body p-4">

                            <form method="post" id="paymentForm">

                                <!-- CSRF TOKEN -->

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= paymentEscape($_SESSION['payment_csrf_token']) ?>"
                                >

                                <!-- SIMULATION METHOD -->

                                <fieldset>

                                    <legend class="h6 fw-semibold mb-3">
                                        Simulation Method
                                    </legend>

                                    <div class="row g-3 mb-4">

                                        <!-- DEMO CARD -->

                                        <div class="col-md-4">

                                            <input
                                                type="radio"
                                                class="btn-check"
                                                name="payment_method"
                                                id="methodCard"
                                                value="Card"
                                                <?= $selectedMethod === 'Card' ? 'checked' : '' ?>
                                                required
                                            >

                                            <label
                                                class="btn btn-outline-warning w-100 rounded-4 p-3"
                                                for="methodCard"
                                            >

                                                <i class="fa-solid fa-credit-card fa-xl d-block mb-2" aria-hidden="true"></i>

                                                <strong>
                                                    Demo Card
                                                </strong>

                                                <span class="d-block small mt-1">
                                                    No card details
                                                </span>

                                            </label>

                                        </div>

                                        <!-- DEMO WALLET A -->

                                        <div class="col-md-4">

                                            <input
                                                type="radio"
                                                class="btn-check"
                                                name="payment_method"
                                                id="methodKBZPay"
                                                value="KBZPay"
                                                <?= $selectedMethod === 'KBZPay' ? 'checked' : '' ?>
                                                required
                                            >

                                            <label
                                                class="btn btn-outline-warning w-100 rounded-4 p-3"
                                                for="methodKBZPay"
                                            >

                                                <i class="fa-solid fa-mobile-screen-button fa-xl d-block mb-2" aria-hidden="true"></i>

                                                <strong>
                                                    Demo Wallet A
                                                </strong>

                                                <span class="d-block small mt-1">
                                                    No wallet login
                                                </span>

                                            </label>

                                        </div>

                                        <!-- DEMO WALLET B -->

                                        <div class="col-md-4">

                                            <input
                                                type="radio"
                                                class="btn-check"
                                                name="payment_method"
                                                id="methodWavePay"
                                                value="WavePay"
                                                <?= $selectedMethod === 'WavePay' ? 'checked' : '' ?>
                                                required
                                            >

                                            <label
                                                class="btn btn-outline-warning w-100 rounded-4 p-3"
                                                for="methodWavePay"
                                            >

                                                <i class="fa-solid fa-wallet fa-xl d-block mb-2" aria-hidden="true"></i>

                                                <strong>
                                                    Demo Wallet B
                                                </strong>

                                                <span class="d-block small mt-1">
                                                    No wallet PIN
                                                </span>

                                            </label>

                                        </div>

                                    </div>

                                </fieldset>

                                <!-- APPROVED OR DECLINED TEST -->

                                <fieldset class="mb-3">

                                    <legend class="h6 fw-semibold mb-3">
                                        Test Outcome
                                    </legend>

                                    <div class="form-check mb-2">

                                        <input
                                            class="form-check-input"
                                            type="radio"
                                            name="demo_outcome"
                                            id="outcomeApproved"
                                            value="approved"
                                            <?= $selectedOutcome === 'approved' ? 'checked' : '' ?>
                                            required
                                        >

                                        <label
                                            class="form-check-label"
                                            for="outcomeApproved"
                                        >

                                            <strong>
                                                Approved Simulation
                                            </strong>

                                            <span class="text-body-secondary small">
                                                — Creates a pending booking and mock payment record
                                            </span>

                                        </label>

                                    </div>

                                    <div class="form-check">

                                        <input
                                            class="form-check-input"
                                            type="radio"
                                            name="demo_outcome"
                                            id="outcomeDeclined"
                                            value="declined"
                                            <?= $selectedOutcome === 'declined' ? 'checked' : '' ?>
                                            required
                                        >

                                        <label
                                            class="form-check-label"
                                            for="outcomeDeclined"
                                        >

                                            <strong>
                                                Declined Simulation
                                            </strong>

                                            <span class="text-body-secondary small">
                                                — Creates no booking or payment record
                                            </span>

                                        </label>

                                    </div>

                                </fieldset>

                                <!-- SIMULATE BUTTON -->

                                <button
                                    type="submit"
                                    id="payButton"
                                    class="btn btn-warning btn-lg rounded-pill w-100 fw-semibold mt-3"
                                >

                                    <i class="fa-solid fa-flask me-2" aria-hidden="true"></i>

                                    Simulate Payment —
                                    <?= number_format($totalAmount, 0) ?> MMK

                                </button>

                                <p class="text-center text-body-secondary small mt-3 mb-0">

                                    No payment gateway is contacted.
                                    No actual money changes hands.

                                </p>

                            </form>

                        </div>

                    </section>

                </div>

                <!-- RIGHT: BOOKING SUMMARY -->

                <div class="col-xl-4">

                    <aside class="card border border-secondary-subtle rounded-4 shadow-sm">

                        <div class="card-header bg-body p-4">

                            <h2 class="h5 fw-bold mb-0">

                                <i class="fa-solid fa-receipt text-warning me-2" aria-hidden="true"></i>

                                Booking Summary

                            </h2>

                        </div>

                        <div class="card-body p-4">

                            <!-- CUSTOMER -->

                            <div class="alert alert-success py-2 px-3 small">

                                <i class="fa-solid fa-user-check me-1" aria-hidden="true"></i>

                                Booking as

                                <strong>
                                    <?= paymentEscape($customerName) ?>
                                </strong>

                            </div>

                            <!-- MOVIE -->

                            <div class="d-flex justify-content-between gap-3 py-2 border-bottom border-secondary-subtle">

                                <span class="text-body-secondary">
                                    Movie
                                </span>

                                <strong class="text-end">
                                    <?= paymentEscape($showtime['title'] ?? '') ?>
                                </strong>

                            </div>

                            <!-- HALL -->

                            <div class="d-flex justify-content-between gap-3 py-2 border-bottom border-secondary-subtle">

                                <span class="text-body-secondary">
                                    Hall
                                </span>

                                <strong>
                                    <?= paymentEscape($showtime['hall_name'] ?? '') ?>
                                </strong>

                            </div>

                            <!-- SHOWTIME -->

                            <div class="d-flex justify-content-between gap-3 py-2 border-bottom border-secondary-subtle">

                                <span class="text-body-secondary">
                                    Showtime
                                </span>

                                <strong class="text-end">

                                    <?= paymentEscape(
                                        date(
                                            'd M Y',
                                            strtotime(
                                                (string) $showtime['show_date']
                                            )
                                        )
                                    ) ?>

                                    <br>

                                    <span class="text-warning">

                                        <?= paymentEscape(
                                            date(
                                                'h:i A',
                                                strtotime(
                                                    (string) $showtime['show_time']
                                                )
                                            )
                                        ) ?>

                                    </span>

                                </strong>

                            </div>

                            <!-- SEATS -->

                            <div class="d-flex justify-content-between gap-3 py-2 border-bottom border-secondary-subtle">

                                <span class="text-body-secondary">
                                    Seats
                                </span>

                                <strong class="text-end">

                                    <?= paymentEscape(
                                        implode(', ', $seatNumbers)
                                    ) ?>

                                </strong>

                            </div>

                            <!-- GUESTS -->

                            <div class="d-flex justify-content-between gap-3 py-2 border-bottom border-secondary-subtle">

                                <span class="text-body-secondary">
                                    Guests
                                </span>

                                <strong>
                                    <?= $guestCount ?>
                                </strong>

                            </div>

                            <!-- TOTAL -->

                            <div class="bg-warning-subtle border border-warning-subtle rounded-4 p-3 mt-3">

                                <div class="small text-body-secondary">
                                    Simulated Total
                                </div>

                                <div class="h3 fw-bold text-warning mb-0">

                                    <?= number_format(
                                        $totalAmount,
                                        0
                                    ) ?> MMK

                                </div>

                            </div>

                            <p class="text-center text-body-secondary small mt-3 mb-0">

                                Prices and seat availability are
                                rechecked in the database before booking.

                            </p>

                        </div>

                    </aside>

                </div>

            </div>

        <?php endif; ?>

    </div>

</main>

<!-- FORM SUBMISSION PROTECTION -->

<script>
(function () {
    const form = document.getElementById('paymentForm');
    const button = document.getElementById('payButton');

    if (!form || !button) {
        return;
    }

    form.addEventListener('submit', function () {
        button.disabled = true;
        button.textContent = 'Processing demo booking...';
    });
})();
</script>

<?php
include __DIR__ . '/includes/footer.php';
?>
