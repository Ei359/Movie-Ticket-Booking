<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'includes/db.php';

/* =========================================================
   ESCAPE
========================================================= */

function myBookingEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/* =========================================================
   LOGIN REQUIRED
========================================================= */

if (empty($_SESSION['customer_id'])) {

    $_SESSION['redirect_after_login'] =
        'my_bookings.php';

    header('Location: login.php');
    exit;
}


/* =========================================================
   CUSTOMER
========================================================= */

$customerId =
    (int) $_SESSION['customer_id'];

$customerName =
    (string) (
        $_SESSION['customer_name']
        ?? 'Customer'
    );


/* =========================================================
   SIMPLE CANCEL BOOKING
   Assignment version - no real-time cutoff
========================================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    &&
    isset($_POST['cancel_booking'])
) {

    $bookingId =
        (int) (
            $_POST['booking_id']
            ?? 0
        );

    if ($bookingId <= 0) {

        $_SESSION['booking_cancel_flash'] = [
            'type' => 'danger',
            'message' => 'Invalid booking.'
        ];

        header('Location: my_bookings.php');
        exit;
    }

    try {

        $pdo->beginTransaction();

        $checkStmt =
            $pdo->prepare("
                SELECT
                    booking_id,
                    booking_status
                FROM bookings
                WHERE booking_id = ?
                  AND customer_id = ?
            ");

        $checkStmt->execute([
            $bookingId,
            $customerId
        ]);

        $bookingToCancel =
            $checkStmt->fetch(PDO::FETCH_ASSOC);

        if (!$bookingToCancel) {
            throw new RuntimeException('Booking not found.');
        }

        $currentStatus =
            (string) ($bookingToCancel['booking_status'] ?? '');

        if ($currentStatus === 'Cancelled') {
            throw new RuntimeException('This booking has already been cancelled.');
        }

        if (!in_array($currentStatus, ['Pending', 'Confirmed'], true)) {
            throw new RuntimeException('This booking cannot be cancelled.');
        }

        $releaseSeatStmt =
            $pdo->prepare("
                UPDATE seats s
                INNER JOIN booking_seats bs
                    ON bs.seat_id = s.seat_id
                SET s.status = 'Available'
                WHERE bs.booking_id = ?
            ");

        $releaseSeatStmt->execute([$bookingId]);

        $cancelStmt =
            $pdo->prepare("
                UPDATE bookings
                SET booking_status = 'Cancelled'
                WHERE booking_id = ?
                  AND customer_id = ?
            ");

        $cancelStmt->execute([
            $bookingId,
            $customerId
        ]);

        $pdo->commit();

        $_SESSION['booking_cancel_flash'] = [
            'type' => 'success',
            'message' => 'Booking #' . $bookingId . ' cancelled successfully.'
        ];

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $_SESSION['booking_cancel_flash'] = [
            'type' => 'danger',
            'message' => $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Unable to cancel booking.'
        ];
    }

    header('Location: my_bookings.php');
    exit;
}


/* =========================================================
   CANCELLATION FLASH
========================================================= */

$cancelFlash =
    $_SESSION['booking_cancel_flash']
    ?? null;

unset(
    $_SESSION['booking_cancel_flash']
);


/* =========================================================
   NEW BOOKING ID
========================================================= */

$selectedBookingId =
    filter_input(
        INPUT_GET,
        'booking_id',
        FILTER_VALIDATE_INT
    );


/* =========================================================
   SUCCESS MESSAGE
========================================================= */

$successMessage =
    (string) (
        $_SESSION['booking_success']
        ?? ''
    );

unset(
    $_SESSION['booking_success']
);


/* =========================================================
   LOAD CUSTOMER BOOKINGS

   LEFT JOIN is used so the booking can still appear even if
   related movie/showtime information has a problem.
========================================================= */

$bookingStmt =
    $pdo->prepare("
        SELECT

            b.booking_id,
            b.customer_id,
            b.showtime_id,
            b.booking_status,
            b.created_at,
            b.updated_at,

            sh.show_date,
            sh.show_time,
            sh.hall_name,

            CASE
                WHEN b.booking_status IN ('Pending', 'Confirmed')
                THEN 1
                ELSE 0
            END AS can_cancel,

            m.movie_id,
            m.title,
            m.poster,
            m.genre,
            m.duration,
            m.language

        FROM bookings b

        LEFT JOIN showtimes sh

            ON sh.showtime_id =
               b.showtime_id

        LEFT JOIN movies m

            ON m.movie_id =
               sh.movie_id

        WHERE b.customer_id = ?

        ORDER BY
            b.created_at DESC,
            b.booking_id DESC
    ");


$bookingStmt->execute([
    $customerId
]);


$bookings =
    $bookingStmt->fetchAll(
        PDO::FETCH_ASSOC
    );


/* =========================================================
   LOAD BOOKING SEATS

   ticket_price comes from booking_seats.

   IMPORTANT:
   Do NOT use seats.price for old bookings.

   Example:
   Booking saved A1 at 7,000 MMK.
   If A1 becomes 8,000 MMK later,
   this booking still shows 7,000 MMK.
========================================================= */

$seatStmt =
    $pdo->prepare("
        SELECT

            bs.booking_seat_id,
            bs.booking_id,
            bs.seat_id,
            bs.ticket_price,

            s.seat_number,
            s.seat_type,
            s.capacity,
            s.status AS current_seat_status

        FROM booking_seats bs

        INNER JOIN bookings b

            ON b.booking_id =
               bs.booking_id

        LEFT JOIN seats s

            ON s.seat_id =
               bs.seat_id

        WHERE b.customer_id = ?

        ORDER BY
            bs.booking_id DESC,

            LEFT(
                COALESCE(
                    s.seat_number,
                    ''
                ),
                1
            ),

            CAST(
                SUBSTRING(
                    COALESCE(
                        s.seat_number,
                        '0'
                    ),
                    2
                )
                AS UNSIGNED
            ),

            bs.booking_seat_id ASC
    ");


$seatStmt->execute([
    $customerId
]);


$seatRecords =
    $seatStmt->fetchAll(
        PDO::FETCH_ASSOC
    );


/* =========================================================
   GROUP SEATS BY BOOKING ID
========================================================= */

$bookingSeats = [];


foreach ($seatRecords as $seat) {

    $bookingId =
        (int) $seat['booking_id'];


    if (
        !isset(
            $bookingSeats[$bookingId]
        )
    ) {

        $bookingSeats[$bookingId] =
            [];
    }


    $bookingSeats[$bookingId][] =
        $seat;
}


/* =========================================================
   ACCOUNT TOTALS

   Cancelled bookings are kept as history, but they do not
   count toward active seats, guests, or Booking Value.
========================================================= */

$totalBookings =
    count($bookings);

$totalConfirmedBookings = 0;

$totalSeatUnits = 0;

$totalGuests = 0;

$totalSpent = 0.00;


foreach ($bookings as $booking) {

    $bookingId =
        (int) $booking['booking_id'];

    $status =
        (string) (
            $booking['booking_status']
            ?? 'Pending'
        );


    if ($status === 'Confirmed') {
        $totalConfirmedBookings++;
    }


    /*
     * Cancelled bookings stay visible in My Bookings,
     * but their amount is removed from Booking Value.
     */
    if ($status === 'Cancelled') {
        continue;
    }


    $items =
        $bookingSeats[$bookingId]
        ?? [];


    foreach ($items as $item) {

        $totalSeatUnits++;

        $totalGuests +=
            max(
                1,
                (int) (
                    $item['capacity']
                    ?? 1
                )
            );

        $totalSpent +=
            (float) (
                $item['ticket_price']
                ?? 0
            );
    }
}


/* =========================================================
   HEADER
========================================================= */

include 'includes/header.php';

include 'includes/navbar.php';

?>


<main class="bg-body">

    <div class="container py-5">


        <!-- =================================================
             PAGE HEADER
        ================================================== -->

        <div
            class="
                d-flex
                flex-column
                flex-lg-row
                justify-content-between
                align-items-lg-end
                gap-3
                mb-4
            "
        >

            <div>

                <div
                    class="
                        text-warning
                        fw-bold
                        small
                        text-uppercase
                        mb-1
                    "
                >

                    My CineBook Account

                </div>


                <h1
                    class="
                        fw-bold
                        text-body
                        mb-2
                    "
                >

                    My Bookings

                </h1>


                <p
                    class="
                        text-body-secondary
                        mb-0
                    "
                >

                    Hello,

                    <strong>

                        <?= myBookingEscape(
                            $customerName
                        ) ?>

                    </strong>

                    — view your saved cinema bookings here.

                </p>

            </div>


            <a
                href="movies.php"
                class="
                    btn
                    btn-warning
                    rounded-pill
                    px-4
                    fw-semibold
                "
            >

                <i
                    class="
                        fa-solid
                        fa-plus
                        me-2
                    "
                ></i>

                Book Another Movie

            </a>

        </div>


        <!-- =================================================
             SUCCESS
        ================================================== -->

        <?php if (
            $successMessage !== ''
        ): ?>

            <div
                class="
                    alert
                    alert-success
                    border-0
                    rounded-4
                    shadow-sm
                    mb-4
                "
            >

                <i
                    class="
                        fa-solid
                        fa-circle-check
                        me-2
                    "
                ></i>


                <?= myBookingEscape(
                    $successMessage
                ) ?>

            </div>

        <?php endif; ?>


        <!-- =================================================
             CANCELLATION MESSAGE
        ================================================== -->

        <?php if (
            is_array($cancelFlash)
            &&
            !empty($cancelFlash['message'])
        ): ?>

            <?php

            $cancelFlashType =
                (string) (
                    $cancelFlash['type']
                    ?? 'info'
                );


            if (
                !in_array(
                    $cancelFlashType,
                    ['success', 'danger', 'warning', 'info'],
                    true
                )
            ) {

                $cancelFlashType = 'info';
            }

            ?>

            <div
                class="
                    alert
                    alert-<?= myBookingEscape($cancelFlashType) ?>
                    border-0
                    rounded-4
                    shadow-sm
                    mb-4
                "
                role="alert"
            >

                <i
                    class="
                        fa-solid
                        <?= $cancelFlashType === 'success'
                            ? 'fa-circle-check'
                            : 'fa-circle-exclamation'
                        ?>
                        me-2
                    "
                ></i>

                <?= myBookingEscape(
                    $cancelFlash['message']
                ) ?>

            </div>

        <?php endif; ?>


        <!-- =================================================
             ACCOUNT SUMMARY
        ================================================== -->

        <div
            class="
                row
                g-3
                mb-5
            "
        >


            <!-- TOTAL BOOKINGS -->

            <div
                class="
                    col-6
                    col-lg-3
                "
            >

                <div
                    class="
                        card
                        border
                        border-secondary-subtle
                        rounded-4
                        shadow-sm
                        h-100
                    "
                >

                    <div
                        class="
                            card-body
                            p-4
                        "
                    >

                        <div
                            class="
                                d-flex
                                align-items-center
                                gap-3
                            "
                        >

                            <div
                                class="
                                    bg-warning-subtle
                                    text-warning-emphasis
                                    rounded-circle
                                    p-3
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-receipt
                                        fa-lg
                                    "
                                ></i>

                            </div>


                            <div>

                                <div
                                    class="
                                        text-body-secondary
                                        small
                                    "
                                >

                                    Bookings

                                </div>


                                <div
                                    class="
                                        h3
                                        fw-bold
                                        mb-0
                                    "
                                >

                                    <?= $totalBookings ?>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- CONFIRMED -->

            <div
                class="
                    col-6
                    col-lg-3
                "
            >

                <div
                    class="
                        card
                        border
                        border-secondary-subtle
                        rounded-4
                        shadow-sm
                        h-100
                    "
                >

                    <div
                        class="
                            card-body
                            p-4
                        "
                    >

                        <div
                            class="
                                d-flex
                                align-items-center
                                gap-3
                            "
                        >

                            <div
                                class="
                                    bg-success-subtle
                                    text-success-emphasis
                                    rounded-circle
                                    p-3
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-circle-check
                                        fa-lg
                                    "
                                ></i>

                            </div>


                            <div>

                                <div
                                    class="
                                        text-body-secondary
                                        small
                                    "
                                >

                                    Confirmed

                                </div>


                                <div
                                    class="
                                        h3
                                        fw-bold
                                        mb-0
                                    "
                                >

                                    <?= $totalConfirmedBookings ?>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- SEAT UNITS -->

            <div
                class="
                    col-6
                    col-lg-3
                "
            >

                <div
                    class="
                        card
                        border
                        border-secondary-subtle
                        rounded-4
                        shadow-sm
                        h-100
                    "
                >

                    <div
                        class="
                            card-body
                            p-4
                        "
                    >

                        <div
                            class="
                                d-flex
                                align-items-center
                                gap-3
                            "
                        >

                            <div
                                class="
                                    bg-primary-subtle
                                    text-primary-emphasis
                                    rounded-circle
                                    p-3
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-chair
                                        fa-lg
                                    "
                                ></i>

                            </div>


                            <div>

                                <div
                                    class="
                                        text-body-secondary
                                        small
                                    "
                                >

                                    Seat Units

                                </div>


                                <div
                                    class="
                                        h3
                                        fw-bold
                                        mb-0
                                    "
                                >

                                    <?= $totalSeatUnits ?>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- VALUE -->

            <div
                class="
                    col-6
                    col-lg-3
                "
            >

                <div
                    class="
                        card
                        border
                        border-secondary-subtle
                        rounded-4
                        shadow-sm
                        h-100
                    "
                >

                    <div
                        class="
                            card-body
                            p-4
                        "
                    >

                        <div
                            class="
                                text-body-secondary
                                small
                                mb-1
                            "
                        >

                            Booking Value

                        </div>


                        <div
                            class="
                                h4
                                fw-bold
                                text-warning
                                mb-0
                            "
                        >

                            <?= number_format(
                                $totalSpent,
                                0
                            ) ?>

                            MMK

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             NO BOOKINGS
        ================================================== -->

        <?php if (
            !$bookings
        ): ?>

            <div
                class="
                    card
                    border
                    border-secondary-subtle
                    rounded-4
                    shadow-sm
                "
            >

                <div
                    class="
                        card-body
                        text-center
                        p-5
                    "
                >

                    <i
                        class="
                            fa-solid
                            fa-ticket
                            fa-4x
                            text-warning
                            mb-3
                        "
                    ></i>


                    <h2
                        class="
                            h4
                            fw-bold
                        "
                    >

                        No Bookings Yet

                    </h2>


                    <p
                        class="
                            text-body-secondary
                            mb-4
                        "
                    >

                        Make a movie booking and it will appear here.

                    </p>


                    <a
                        href="movies.php"
                        class="
                            btn
                            btn-warning
                            rounded-pill
                            px-4
                            fw-semibold
                        "
                    >

                        Browse Movies

                    </a>

                </div>

            </div>


        <?php else: ?>


            <!-- =================================================
                 BOOKING CARDS
            ================================================== -->

            <div
                class="
                    d-flex
                    flex-column
                    gap-4
                "
            >


                <?php foreach (
                    $bookings
                    as $booking
                ): ?>


                    <?php


                    $bookingId =
                        (int)
                        $booking['booking_id'];


                    $items =
                        $bookingSeats[$bookingId]
                        ?? [];


                    /* =============================================
                       STATUS
                    ============================================== */

                    $bookingStatus =
                        (string) (
                            $booking['booking_status']
                            ?? 'Pending'
                        );


                    /* =============================================
                       TOTAL FOR THIS BOOKING

                       Keep the original seat records as history.
                       After cancellation the displayed amount is 0.
                    ============================================== */

                    $originalBookingTotal = 0.00;

                    $bookingGuests = 0;


                    foreach (
                        $items
                        as $item
                    ) {

                        $originalBookingTotal +=
                            (float) (
                                $item['ticket_price']
                                ?? 0
                            );

                        $bookingGuests +=
                            max(
                                1,
                                (int) (
                                    $item['capacity']
                                    ?? 1
                                )
                            );
                    }


                    $bookingTotal =
                        $bookingStatus === 'Cancelled'
                            ? 0.00
                            : $originalBookingTotal;


                    /* =============================================
                       SELECTED / NEW BOOKING
                    ============================================== */

                    $isNewBooking =

                        $selectedBookingId

                        &&

                        (int) $selectedBookingId
                        ===
                        $bookingId;


                    if (
                        $bookingStatus ===
                        'Confirmed'
                    ) {

                        $statusClass =
                            'bg-success-subtle text-success-emphasis';


                    } elseif (
                        $bookingStatus ===
                        'Cancelled'
                    ) {

                        $statusClass =
                            'bg-danger-subtle text-danger-emphasis';


                    } else {

                        $statusClass =
                            'bg-warning-subtle text-warning-emphasis';
                    }


                    $canCancel =
                        (int) (
                            $booking['can_cancel']
                            ?? 0
                        )
                        === 1;


                    $movieTitle =
                        (string) (
                            $booking['title']
                            ?? 'Movie'
                        );


                    $hallName =
                        (string) (
                            $booking['hall_name']
                            ?? 'Cinema Hall'
                        );


                    /* =============================================
                       DOWNLOAD TICKET INFORMATION
                    ============================================== */

                    $ticketSeatNumbers = [];

                    foreach ($items as $item) {

                        $ticketSeatNumbers[] =
                            (string) (
                                $item['seat_number']
                                ?? ('Seat #' . $item['seat_id'])
                            );
                    }


                    $ticketSeats =
                        $ticketSeatNumbers
                            ? implode(', ', $ticketSeatNumbers)
                            : 'N/A';


                    $ticketShowDate =
                        !empty($booking['show_date'])
                            ? date(
                                'd M Y',
                                strtotime($booking['show_date'])
                            )
                            : 'N/A';


                    $ticketShowTime =
                        !empty($booking['show_time'])
                            ? date(
                                'h:i A',
                                strtotime($booking['show_time'])
                            )
                            : 'N/A';


                    ?>


                    <article
                        id="booking<?= $bookingId ?>"
                        class="
                            card
                            rounded-4
                            shadow-sm
                            overflow-hidden

                            <?= $isNewBooking
                                ? 'border border-warning border-2'
                                : 'border border-secondary-subtle'
                            ?>
                        "
                    >


                        <!-- =========================================
                             HEADER
                        ========================================== -->

                        <div
                            class="
                                card-header
                                bg-body
                                p-3
                                p-md-4
                            "
                        >

                            <div
                                class="
                                    d-flex
                                    flex-column
                                    flex-md-row
                                    justify-content-between
                                    align-items-md-center
                                    gap-3
                                "
                            >

                                <div
                                    class="
                                        d-flex
                                        flex-wrap
                                        align-items-center
                                        gap-2
                                    "
                                >

                                    <strong>

                                        <i
                                            class="
                                                fa-solid
                                                fa-receipt
                                                text-warning
                                                me-2
                                            "
                                        ></i>

                                        Booking #

                                        <?= $bookingId ?>

                                    </strong>


                                    <?php if (
                                        $isNewBooking
                                    ): ?>

                                        <span
                                            class="
                                                badge
                                                bg-warning
                                                text-dark
                                                rounded-pill
                                            "
                                        >

                                            New Booking

                                        </span>

                                    <?php endif; ?>


                                    <?php if (
                                        !empty(
                                            $booking[
                                                'created_at'
                                            ]
                                        )
                                    ): ?>

                                        <span
                                            class="
                                                text-body-secondary
                                                small
                                            "
                                        >

                                            <?= date(
                                                'd M Y, h:i A',
                                                strtotime(
                                                    $booking[
                                                        'created_at'
                                                    ]
                                                )
                                            ) ?>

                                        </span>

                                    <?php endif; ?>

                                </div>


                                <span
                                    class="
                                        badge
                                        <?= $statusClass ?>
                                        rounded-pill
                                        px-3
                                        py-2
                                    "
                                >

                                    <?= myBookingEscape(
                                        $bookingStatus
                                    ) ?>

                                </span>

                                <?php if ($bookingStatus === 'Pending'): ?>
                                    <span class="small text-warning fw-semibold">
                                        Waiting for admin confirmation
                                    </span>
                                <?php endif; ?>

                            </div>

                        </div>


                        <!-- =========================================
                             BODY
                        ========================================== -->

                        <div
                            class="
                                card-body
                                p-4
                            "
                        >

                            <div
                                class="
                                    row
                                    g-4
                                "
                            >


                                <!-- =====================================
                                     MOVIE INFORMATION
                                ====================================== -->

                                <div class="col-lg-4">

                                    <div
                                        class="
                                            d-flex
                                            gap-3
                                        "
                                    >


                                        <?php if (
                                            !empty(
                                                $booking[
                                                    'poster'
                                                ]
                                            )
                                        ): ?>

                                            <img
                                                src="uploads/posters/<?= myBookingEscape(
                                                    $booking[
                                                        'poster'
                                                    ]
                                                ) ?>"
                                                alt="<?= myBookingEscape(
                                                    $movieTitle
                                                ) ?>"
                                                width="90"
                                                height="130"
                                                class="
                                                    rounded-3
                                                    shadow-sm
                                                    object-fit-cover
                                                    flex-shrink-0
                                                "
                                            >

                                        <?php else: ?>

                                            <div
                                                class="
                                                    bg-body-tertiary
                                                    border
                                                    border-secondary-subtle
                                                    rounded-3
                                                    d-flex
                                                    align-items-center
                                                    justify-content-center
                                                    p-4
                                                    flex-shrink-0
                                                "
                                            >

                                                <i
                                                    class="
                                                        fa-solid
                                                        fa-film
                                                        fa-2x
                                                        text-warning
                                                    "
                                                ></i>

                                            </div>

                                        <?php endif; ?>


                                        <div>

                                            <h2
                                                class="
                                                    h5
                                                    fw-bold
                                                    mb-3
                                                "
                                            >

                                                <?= myBookingEscape(
                                                    $movieTitle
                                                ) ?>

                                            </h2>


                                            <!-- HALL -->

                                            <div
                                                class="
                                                    text-body-secondary
                                                    small
                                                    mb-2
                                                "
                                            >

                                                <i
                                                    class="
                                                        fa-solid
                                                        fa-door-open
                                                        text-warning
                                                        me-2
                                                    "
                                                ></i>

                                                <?= myBookingEscape(
                                                    $hallName
                                                ) ?>

                                            </div>


                                            <!-- DATE -->

                                            <?php if (
                                                !empty(
                                                    $booking[
                                                        'show_date'
                                                    ]
                                                )
                                            ): ?>

                                                <div
                                                    class="
                                                        text-body-secondary
                                                        small
                                                        mb-2
                                                    "
                                                >

                                                    <i
                                                        class="
                                                            fa-regular
                                                            fa-calendar
                                                            text-warning
                                                            me-2
                                                        "
                                                    ></i>

                                                    <?= date(
                                                        'D, d M Y',
                                                        strtotime(
                                                            $booking[
                                                                'show_date'
                                                            ]
                                                        )
                                                    ) ?>

                                                </div>

                                            <?php endif; ?>


                                            <!-- TIME -->

                                            <?php if (
                                                !empty(
                                                    $booking[
                                                        'show_time'
                                                    ]
                                                )
                                            ): ?>

                                                <div
                                                    class="
                                                        text-body-secondary
                                                        small
                                                        mb-2
                                                    "
                                                >

                                                    <i
                                                        class="
                                                            fa-regular
                                                            fa-clock
                                                            text-warning
                                                            me-2
                                                        "
                                                    ></i>

                                                    <?= date(
                                                        'h:i A',
                                                        strtotime(
                                                            $booking[
                                                                'show_time'
                                                            ]
                                                        )
                                                    ) ?>

                                                </div>

                                            <?php endif; ?>


                                            <!-- LANGUAGE -->

                                            <?php if (
                                                !empty(
                                                    $booking[
                                                        'language'
                                                    ]
                                                )
                                            ): ?>

                                                <div
                                                    class="
                                                        text-body-secondary
                                                        small
                                                    "
                                                >

                                                    <i
                                                        class="
                                                            fa-solid
                                                            fa-language
                                                            text-warning
                                                            me-2
                                                        "
                                                    ></i>

                                                    <?= myBookingEscape(
                                                        $booking[
                                                            'language'
                                                        ]
                                                    ) ?>

                                                </div>

                                            <?php endif; ?>

                                        </div>

                                    </div>

                                </div>


                                <!-- =====================================
                                     SEATS
                                ====================================== -->

                                <div class="col-lg-5">

                                    <h3
                                        class="
                                            h6
                                            fw-bold
                                            mb-3
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-chair
                                                text-warning
                                                me-2
                                            "
                                        ></i>

                                        Booked Seats

                                    </h3>


                                    <?php if (
                                        !$items
                                    ): ?>

                                        <div
                                            class="
                                                alert
                                                alert-secondary
                                                py-2
                                                mb-0
                                            "
                                        >

                                            No seat records found for this booking.

                                        </div>


                                    <?php else: ?>


                                        <div
                                            class="
                                                d-flex
                                                flex-column
                                                gap-2
                                            "
                                        >


                                            <?php foreach (
                                                $items
                                                as $item
                                            ): ?>


                                                <?php

                                                $capacity =
                                                    max(
                                                        1,
                                                        (int) (
                                                            $item[
                                                                'capacity'
                                                            ]
                                                            ?? 1
                                                        )
                                                    );


                                                $seatNumber =
                                                    (string) (
                                                        $item[
                                                            'seat_number'
                                                        ]
                                                        ?? (
                                                            'Seat #'
                                                            .
                                                            $item[
                                                                'seat_id'
                                                            ]
                                                        )
                                                    );


                                                $seatType =
                                                    (string) (
                                                        $item[
                                                            'seat_type'
                                                        ]
                                                        ?? (
                                                            $capacity > 1
                                                            ? 'Couple'
                                                            : 'Single'
                                                        )
                                                    );


                                                $ticketPrice =
                                                    (float) (
                                                        $item[
                                                            'ticket_price'
                                                        ]
                                                        ?? 0
                                                    );


                                                ?>


                                                <div
                                                    class="
                                                        d-flex
                                                        justify-content-between
                                                        align-items-center
                                                        gap-3
                                                        bg-body-tertiary
                                                        border
                                                        border-secondary-subtle
                                                        rounded-3
                                                        px-3
                                                        py-2
                                                    "
                                                >

                                                    <div>

                                                        <div
                                                            class="
                                                                fw-bold
                                                            "
                                                        >

                                                            <i
                                                                class="
                                                                    fa-solid
                                                                    <?= $capacity > 1
                                                                        ? 'fa-couch'
                                                                        : 'fa-chair'
                                                                    ?>
                                                                    text-warning
                                                                    me-2
                                                                "
                                                            ></i>

                                                            <?= myBookingEscape(
                                                                $seatNumber
                                                            ) ?>

                                                        </div>


                                                        <div
                                                            class="
                                                                small
                                                                text-body-secondary
                                                            "
                                                        >

                                                            <?= myBookingEscape(
                                                                $seatType
                                                            ) ?>

                                                            ·

                                                            <?= $capacity ?>

                                                            <?= $capacity === 1
                                                                ? 'guest'
                                                                : 'guests'
                                                            ?>

                                                        </div>

                                                    </div>


                                                    <!-- SAVED BOOKING PRICE -->

                                                    <strong
                                                        class="
                                                            text-warning
                                                            text-nowrap
                                                        "
                                                    >

                                                        <?= number_format(
                                                            $ticketPrice,
                                                            0
                                                        ) ?>

                                                        MMK

                                                    </strong>

                                                </div>


                                            <?php endforeach; ?>


                                        </div>


                                    <?php endif; ?>

                                </div>


                                <!-- =====================================
                                     SUMMARY
                                ====================================== -->

                                <div class="col-lg-3">

                                    <div
                                        class="
                                            bg-body-tertiary
                                            border
                                            border-secondary-subtle
                                            rounded-4
                                            p-3
                                            h-100
                                        "
                                    >

                                        <div
                                            class="
                                                fw-bold
                                                mb-3
                                            "
                                        >

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-receipt
                                                    text-warning
                                                    me-2
                                                "
                                            ></i>

                                            Booking Summary

                                        </div>


                                        <!-- BOOKING ID -->

                                        <div
                                            class="
                                                d-flex
                                                justify-content-between
                                                gap-3
                                                small
                                                mb-2
                                            "
                                        >

                                            <span
                                                class="
                                                    text-body-secondary
                                                "
                                            >

                                                Booking ID

                                            </span>

                                            <strong>

                                                #<?= $bookingId ?>

                                            </strong>

                                        </div>


                                        <!-- SEAT UNITS -->

                                        <div
                                            class="
                                                d-flex
                                                justify-content-between
                                                gap-3
                                                small
                                                mb-2
                                            "
                                        >

                                            <span
                                                class="
                                                    text-body-secondary
                                                "
                                            >

                                                Seat Units

                                            </span>

                                            <strong>

                                                <?= count(
                                                    $items
                                                ) ?>

                                            </strong>

                                        </div>


                                        <!-- GUESTS -->

                                        <div
                                            class="
                                                d-flex
                                                justify-content-between
                                                gap-3
                                                small
                                                mb-2
                                            "
                                        >

                                            <span
                                                class="
                                                    text-body-secondary
                                                "
                                            >

                                                Guests

                                            </span>

                                            <strong>

                                                <?= $bookingGuests ?>

                                            </strong>

                                        </div>


                                        <!-- STATUS -->

                                        <div
                                            class="
                                                d-flex
                                                justify-content-between
                                                gap-3
                                                small
                                                mb-3
                                            "
                                        >

                                            <span
                                                class="
                                                    text-body-secondary
                                                "
                                            >

                                                Status

                                            </span>

                                            <strong>

                                                <?= myBookingEscape(
                                                    $bookingStatus
                                                ) ?>

                                            </strong>

                                        </div>


                                        <!-- TOTAL -->

                                        <div
                                            class="
                                                border-top
                                                border-secondary-subtle
                                                pt-3
                                            "
                                        >

                                            <div
                                                class="
                                                    small
                                                    text-body-secondary
                                                "
                                            >

                                                Total Amount

                                            </div>


                                            <div
                                                class="
                                                    h4
                                                    fw-bold
                                                    text-warning
                                                    mb-0
                                                "
                                            >

                                                <?= number_format(
                                                    $bookingTotal,
                                                    0
                                                ) ?>

                                                MMK

                                            </div>

                                        </div>


                                        <!-- DOWNLOAD TICKET -->

                                        <?php if ($bookingStatus === 'Confirmed'): ?>

                                            <div
                                                class="
                                                    border-top
                                                    border-secondary-subtle
                                                    mt-3
                                                    pt-3
                                                "
                                            >

                                                <button
                                                    type="button"
                                                    class="
                                                        btn
                                                        btn-warning
                                                        w-100
                                                        fw-semibold
                                                        download-ticket-btn
                                                    "
                                                    data-booking-id="<?= $bookingId ?>"
                                                    data-movie="<?= myBookingEscape($movieTitle) ?>"
                                                    data-hall="<?= myBookingEscape($hallName) ?>"
                                                    data-date="<?= myBookingEscape($ticketShowDate) ?>"
                                                    data-time="<?= myBookingEscape($ticketShowTime) ?>"
                                                    data-seats="<?= myBookingEscape($ticketSeats) ?>"
                                                    data-guests="<?= $bookingGuests ?>"
                                                    data-amount="<?= number_format($bookingTotal, 0, '.', '') ?>"
                                                    data-status="<?= myBookingEscape($bookingStatus) ?>"
                                                >

                                                    <i
                                                        class="
                                                            fa-solid
                                                            fa-download
                                                            me-2
                                                        "
                                                    ></i>

                                                    Download Ticket

                                                </button>

                                            </div>


                                        <?php elseif ($bookingStatus === 'Pending'): ?>

                                            <div
                                                class="
                                                    small
                                                    text-body-secondary
                                                    mt-3
                                                "
                                            >

                                                <i class="fa-solid fa-clock me-1"></i>

                                                Ticket will be available after admin confirmation.

                                            </div>

                                        <?php endif; ?>


                                        <!-- CANCEL SEATS -->

                                        <?php if ($canCancel): ?>

                                            <div
                                                class="
                                                    border-top
                                                    border-secondary-subtle
                                                    mt-3
                                                    pt-3
                                                "
                                            >

                                                <form method="POST">

                                                    <input
                                                        type="hidden"
                                                        name="booking_id"
                                                        value="<?= $bookingId ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        name="cancel_booking"
                                                        value="1"
                                                        class="
                                                            btn
                                                            btn-outline-danger
                                                            w-100
                                                            fw-semibold
                                                            cancel-booking-btn
                                                        "
                                                    >

                                                        <i
                                                            class="
                                                                fa-solid
                                                                fa-ban
                                                                me-2
                                                            "
                                                        ></i>

                                                        Cancel Booking

                                                    </button>

                                                </form>


                                                <div
                                                    class="
                                                        small
                                                        text-body-secondary
                                                        mt-2
                                                    "
                                                >
                                                    Cancels this booking and makes the seats available again.
                                                </div>

                                            </div>


                                        <?php elseif ($bookingStatus === 'Cancelled'): ?>

                                            <div
                                                class="
                                                    border-top
                                                    border-secondary-subtle
                                                    mt-3
                                                    pt-3
                                                "
                                            >

                                                <button
                                                    type="button"
                                                    class="btn btn-outline-secondary w-100"
                                                    disabled
                                                >
                                                    <i class="fa-solid fa-circle-xmark me-2"></i>
                                                    Seats Released
                                                </button>

                                            </div>


                                        <?php endif; ?>

                                    </div>

                                </div>


                            </div>

                        </div>

                    </article>


                <?php endforeach; ?>


            </div>


        <?php endif; ?>


    </div>

</main>


<?php

include 'includes/footer.php';

?>

<script src="js/my_bookings.js?v=3"></script>