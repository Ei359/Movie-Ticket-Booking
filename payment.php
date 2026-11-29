<?php

if (
    session_status()
    ===
    PHP_SESSION_NONE
) {
    session_start();
}

require 'includes/db.php';
require_once 'includes/notification_helper.php';


/* =========================================================
   HELPERS
========================================================= */

function paymentEscape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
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


    $placeholders =
        implode(
            ',',
            array_fill(
                0,
                count($seatIds),
                '?'
            )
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

        AND seat_id
            IN ($placeholders)

        ORDER BY

            LEFT(
                seat_number,
                1
            ) ASC,

            CAST(
                SUBSTRING(
                    seat_number,
                    2
                )
                AS UNSIGNED
            ) ASC,

            seat_number ASC
    ";


    if ($forUpdate) {

        $sql .=
            ' FOR UPDATE';
    }


    $stmt =
        $pdo->prepare(
            $sql
        );


    $stmt->execute(
        array_merge(
            [$showtimeId],
            $seatIds
        )
    );


    return $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );
}


function paymentTotals(
    array $seats
): array {

    $amount =
        0.00;


    $guests =
        0;


    $numbers =
        [];


    foreach (
        $seats
        as $seat
    ) {

        $amount +=
            (float) (
                $seat[
                    'price'
                ]
                ?? 0
            );


        $guests +=
            max(
                1,
                (int) (
                    $seat[
                        'capacity'
                    ]
                    ?? 1
                )
            );


        $numbers[] =
            (string) (
                $seat[
                    'seat_number'
                ]
                ?? ''
            );
    }


    return [

        'amount' =>
            $amount,

        'guests' =>
            $guests,

        'numbers' =>
            $numbers

    ];
}


function paymentReference(): string
{
    return
        'MOCK-'
        .
        date(
            'Ymd-His'
        )
        .
        '-'
        .
        strtoupper(
            bin2hex(
                random_bytes(3)
            )
        );
}


/* =========================================================
   LOGIN REQUIRED
========================================================= */

if (
    empty(
        $_SESSION[
            'customer_id'
        ]
    )
) {

    $_SESSION[
        'redirect_after_login'
    ] =
        'payment.php';


    header(
        'Location: login.php'
    );


    exit;
}


/* =========================================================
   CHECKOUT
========================================================= */

$checkout =
    $_SESSION[
        'mock_checkout'
    ]
    ?? null;


if (
    !is_array(
        $checkout
    )
) {

    header(
        'Location: movies.php'
    );


    exit;
}


$movieId =
    (int) (
        $checkout[
            'movie_id'
        ]
        ?? 0
    );


$showtimeId =
    (int) (
        $checkout[
            'showtime_id'
        ]
        ?? 0
    );


$seatIds =
    $checkout[
        'seat_ids'
    ]
    ?? [];


$checkoutCreatedAt =
    (int) (
        $checkout[
            'created_at'
        ]
        ?? 0
    );


if (
    !is_array(
        $seatIds
    )
) {

    $seatIds = [];
}


$seatIds =
    array_values(
        array_unique(
            array_filter(

                array_map(
                    'intval',
                    $seatIds
                ),

                static fn (
                    int $id
                ): bool =>
                    $id > 0
            )
        )
    );


if (
    $movieId < 1

    ||

    $showtimeId < 1

    ||

    !$seatIds
) {

    unset(
        $_SESSION[
            'mock_checkout'
        ]
    );


    header(
        'Location: movies.php'
    );


    exit;
}


/* =========================================================
   EXPIRE CHECKOUT AFTER 30 MINUTES
========================================================= */

if (
    $checkoutCreatedAt > 0

    &&

    (
        time()
        -
        $checkoutCreatedAt
    )
    >
    1800
) {

    unset(
        $_SESSION[
            'mock_checkout'
        ]
    );


    header(
        'Location: showtimes.php?id='
        .
        $movieId
    );


    exit;
}


$bookingUrl =
    'booking.php?id='
    .
    $movieId
    .
    '&showtime_id='
    .
    $showtimeId;


$errorMessage =
    '';


$showtime =
    false;


$seats =
    [];


/* =========================================================
   LOAD DETAILS
========================================================= */

try {

    $stmt =
        $pdo->prepare("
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

                ON m.movie_id =
                   sh.movie_id

            WHERE sh.showtime_id = ?

            AND sh.movie_id = ?

            LIMIT 1
        ");


    $stmt->execute([
        $showtimeId,
        $movieId
    ]);


    $showtime =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    if (!$showtime) {

        throw new RuntimeException(
            'The selected showtime could not be found.'
        );
    }


    $seats =
        paymentGetSelectedSeats(
            $pdo,
            $showtimeId,
            $seatIds,
            false
        );


    if (
        count(
            $seats
        )
        !==
        count(
            $seatIds
        )
    ) {

        throw new RuntimeException(
            'One or more selected seats are invalid.'
        );
    }


    foreach (
        $seats
        as $seat
    ) {

        if (
            (
                $seat[
                    'status'
                ]
                ?? ''
            )
            !==
            'Available'
        ) {

            throw new RuntimeException(

                'Seat '
                .
                (
                    $seat[
                        'seat_number'
                    ]
                    ?? ''
                )
                .
                ' is no longer available. Please go back and choose again.'

            );
        }
    }


} catch (
    Throwable $e
) {

    $errorMessage =
        $e->getMessage();
}


/* =========================================================
   TOTAL
========================================================= */

$summary =
    paymentTotals(
        $seats
    );


$totalAmount =
    (float)
    $summary[
        'amount'
    ];


$guestCount =
    (int)
    $summary[
        'guests'
    ];


$seatNumbers =
    $summary[
        'numbers'
    ];


/* =========================================================
   CSRF
========================================================= */

if (
    empty(
        $_SESSION[
            'payment_csrf_token'
        ]
    )
) {

    $_SESSION[
        'payment_csrf_token'
    ] =
        bin2hex(
            random_bytes(32)
        );
}


/* =========================================================
   PAYMENT SUBMIT
========================================================= */

if (
    $_SERVER[
        'REQUEST_METHOD'
    ]
    ===
    'POST'

    &&

    $errorMessage === ''
) {

    $csrf =
        (string) (
            $_POST[
                'csrf_token'
            ]
            ?? ''
        );


    $paymentMethod =
        (string) (
            $_POST[
                'payment_method'
            ]
            ?? ''
        );


    /* =====================================================
       CSRF
    ====================================================== */

    if (
        $csrf === ''

        ||

        empty(
            $_SESSION[
                'payment_csrf_token'
            ]
        )

        ||

        !hash_equals(
            $_SESSION[
                'payment_csrf_token'
            ],
            $csrf
        )
    ) {

        $errorMessage =
            'Your payment session expired. Please refresh the page.';


    } elseif (
        !in_array(
            $paymentMethod,
            [
                'Card',
                'KBZPay',
                'WavePay'
            ],
            true
        )
    ) {

        $errorMessage =
            'Please choose a payment method.';


    } else {


        /* =================================================
           MOCK CARD
        ================================================= */

        if (
            $paymentMethod
            ===
            'Card'
        ) {

            $cardNumber =
                preg_replace(
                    '/\D+/',
                    '',
                    (string) (
                        $_POST[
                            'card_number'
                        ]
                        ?? ''
                    )
                );


            $cardExpiry =
                trim(
                    (string) (
                        $_POST[
                            'card_expiry'
                        ]
                        ?? ''
                    )
                );


            $cardCvv =
                preg_replace(
                    '/\D+/',
                    '',
                    (string) (
                        $_POST[
                            'card_cvv'
                        ]
                        ?? ''
                    )
                );


            $cardName =
                trim(
                    (string) (
                        $_POST[
                            'card_name'
                        ]
                        ?? ''
                    )
                );


            /* DECLINE TEST */

            if (
                $cardNumber
                ===
                '4000000000000002'
            ) {

                $errorMessage =
                    'Mock payment declined. Use 4242 4242 4242 4242 for a successful demo payment.';


            } elseif (
                $cardNumber
                !==
                '4242424242424242'
            ) {

                $errorMessage =
                    'For this demo, use card number 4242 4242 4242 4242.';


            } elseif (
                $cardName === ''
            ) {

                $errorMessage =
                    'Please enter the mock cardholder name.';


            } elseif (
                !preg_match(
                    '/^(0[1-9]|1[0-2])\/[0-9]{2}$/',
                    $cardExpiry
                )
            ) {

                $errorMessage =
                    'Use expiry MM/YY, for example 12/30.';


            } elseif (
                $cardCvv
                !==
                '123'
            ) {

                $errorMessage =
                    'For this demo, use CVV 123.';
            }


        /* =================================================
           MOCK WALLET
        ================================================= */

        } else {

            $walletPhone =
                preg_replace(
                    '/\D+/',
                    '',
                    (string) (
                        $_POST[
                            'wallet_phone'
                        ]
                        ?? ''
                    )
                );


            $walletPin =
                preg_replace(
                    '/\D+/',
                    '',
                    (string) (
                        $_POST[
                            'wallet_pin'
                        ]
                        ?? ''
                    )
                );


            if (
                !preg_match(
                    '/^09[0-9]{7,9}$/',
                    $walletPhone
                )
            ) {

                $errorMessage =
                    'Enter a demo phone number beginning with 09.';


            } elseif (
                $walletPin
                !==
                '1234'
            ) {

                $errorMessage =
                    'For this demo, use PIN 1234.';
            }
        }
    }


    /* =========================================================
       SUCCESS
    ========================================================= */

    if (
        $errorMessage
        ===
        ''
    ) {

        try {

            $pdo->beginTransaction();


            /* LOCK SEATS */

            $lockedSeats =
                paymentGetSelectedSeats(
                    $pdo,
                    $showtimeId,
                    $seatIds,
                    true
                );


            if (
                count(
                    $lockedSeats
                )
                !==
                count(
                    $seatIds
                )
            ) {

                throw new RuntimeException(
                    'One or more selected seats are invalid.'
                );
            }


            foreach (
                $lockedSeats
                as $seat
            ) {

                if (
                    (
                        $seat[
                            'status'
                        ]
                        ?? ''
                    )
                    !==
                    'Available'
                ) {

                    throw new RuntimeException(

                        'Seat '
                        .
                        (
                            $seat[
                                'seat_number'
                            ]
                            ?? ''
                        )
                        .
                        ' was booked by another customer. No payment was recorded.'

                    );
                }
            }


            /* FINAL DB TOTAL */

            $lockedSummary =
                paymentTotals(
                    $lockedSeats
                );


            $finalAmount =
                (float)
                $lockedSummary[
                    'amount'
                ];


            $finalGuests =
                (int)
                $lockedSummary[
                    'guests'
                ];


            /* =================================================
               CREATE BOOKING
            ================================================= */

            $bookingStmt =
                $pdo->prepare("
                    INSERT INTO bookings
                    (
                        customer_id,
                        showtime_id,
                        booking_status
                    )

                    VALUES
                    (
                        ?,
                        ?,
                        'Pending'
                    )
                ");


            $bookingStmt->execute([

                (int)
                $_SESSION[
                    'customer_id'
                ],

                $showtimeId

            ]);


            $bookingId =
    (int) $pdo->lastInsertId();


$customerId =
    (int) $_SESSION['customer_id'];


            /* =================================================
               BOOKING SEATS
            ================================================= */

            $bookingSeatStmt =
                $pdo->prepare("
                    INSERT INTO booking_seats
                    (
                        booking_id,
                        seat_id,
                        ticket_price
                    )

                    VALUES
                    (
                        ?,
                        ?,
                        ?
                    )
                ");


            foreach (
                $lockedSeats
                as $seat
            ) {

                $bookingSeatStmt
                    ->execute([

                        $bookingId,

                        (int)
                        $seat[
                            'seat_id'
                        ],

                        (float)
                        $seat[
                            'price'
                        ]

                    ]);
            }


            /* =================================================
               BOOK SEATS
            ================================================= */

            $placeholders =
                implode(
                    ',',
                    array_fill(
                        0,
                        count(
                            $seatIds
                        ),
                        '?'
                    )
                );


            $seatUpdate =
                $pdo->prepare("
                    UPDATE seats

                    SET status =
                        'Booked'

                    WHERE showtime_id = ?

                    AND seat_id
                        IN ($placeholders)

                    AND status =
                        'Available'
                ");


            $seatUpdate->execute(
                array_merge(
                    [$showtimeId],
                    $seatIds
                )
            );


            if (
                $seatUpdate->rowCount()
                !==
                count(
                    $seatIds
                )
            ) {

                throw new RuntimeException(
                    'Seat availability changed. No payment was recorded.'
                );
            }


            /* =================================================
               PAYMENT
            ================================================= */

            $transactionReference =
                paymentReference();


            $paymentStmt =
                $pdo->prepare("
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
                    (
                        ?,
                        ?,
                        ?,
                        'Paid',
                        ?,
                        NOW()
                    )
                ");


            $paymentStmt->execute([

                $bookingId,

                $finalAmount,

                $paymentMethod,

                $transactionReference

            ]);


            /* =================================================
               COMMIT
            ================================================= */

            /* =========================================================
   BOOKING PENDING NOTIFICATION
========================================================= */

$notificationCreated = cinebookCreateNotification(
    $pdo,
    (int) $_SESSION['customer_id'],
    'booking',
    'Booking Pending',
    'Your booking #'
    . $bookingId
    . ' has been created and is waiting for administration confirmation.',
    'my_bookings.php?booking_id=' . $bookingId
);


if (!$notificationCreated) {

    error_log(
        "Booking pending notification failed. Booking ID: "
        . $bookingId
        .
        " Customer ID: "
        . $_SESSION['customer_id']
    );

}
            $pdo->commit();


            /* =================================================
   BOOKING + PAYMENT NOTIFICATIONS
================================================= */


// Booking Pending Notification

cinebookCreateNotification(
    $pdo,
    (int) $_SESSION['customer_id'],
    'booking',
    'Booking Pending',
    'Your booking #'
    . $bookingId
    . ' has been created and is waiting for administration confirmation.',
    'my_bookings.php?booking_id=' . $bookingId
);



// Payment Successful Notification

cinebookCreateNotification(
    $pdo,
    (int) $_SESSION['customer_id'],
    'payment',
    'Payment Successful',
    'Payment for booking #'
    . $bookingId
    . ' was recorded successfully. Total: '
    . number_format($finalAmount, 0)
    . ' MMK.',
    'my_bookings.php?booking_id=' . $bookingId
);


            unset(
                $_SESSION[
                    'mock_checkout'
                ],
                $_SESSION[
                    'pending_booking'
                ]
            );


            $_SESSION[
                'payment_csrf_token'
            ] =
                bin2hex(
                    random_bytes(32)
                );


            $_SESSION[
                'booking_success'
            ] =

                'Mock payment successful. Booking #'
                .
                $bookingId
                .
                ' created for '
                .
                $finalGuests
                .
                ' guest(s). Status: Pending - waiting for admin confirmation. Total '
                .
                number_format(
                    $finalAmount,
                    0
                )
                .
                ' MMK. Ref: '
                .
                $transactionReference;


            header(
                'Location: my_bookings.php?booking_id='
                .
                $bookingId
                .
                '&payment=success'
            );


            exit;


        } catch (
            Throwable $e
        ) {

            if (
                $pdo->inTransaction()
            ) {

                $pdo->rollBack();
            }


            $errorMessage =
                $e->getMessage();
        }
    }
}


$customerName =
    (string) (
        $_SESSION[
            'customer_name'
        ]
        ?? 'Customer'
    );


include 'includes/header.php';

include 'includes/navbar.php';

?>


<main class="bg-body">

    <div class="container py-5">


        <!-- HEADER -->

        <div
            class="
                d-flex
                flex-column
                flex-md-row
                justify-content-between
                align-items-md-end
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

                    CineBook Mock Checkout

                </div>


                <h1 class="fw-bold mb-2">

                    Payment

                </h1>


                <p
                    class="
                        text-body-secondary
                        mb-0
                    "
                >

                    Demo payment only. No real money will be charged.

                </p>

            </div>


            <button
                type="button"

                id="paymentBackButton"

                data-fallback-url="<?= paymentEscape(
                    $bookingUrl
                ) ?>"

                class="
                    btn
                    btn-outline-secondary
                    rounded-pill
                    px-4
                "
            >

                <i
                    class="
                        fa-solid
                        fa-arrow-left
                        me-2
                    "
                ></i>

                Back

            </button>

        </div>


        <!-- ERROR -->

        <?php if (
            $errorMessage !== ''
        ): ?>

            <div
                class="
                    alert
                    alert-danger
                    rounded-4
                    shadow-sm
                "
            >

                <i
                    class="
                        fa-solid
                        fa-circle-exclamation
                        me-2
                    "
                ></i>

                <?= paymentEscape(
                    $errorMessage
                ) ?>

            </div>

        <?php endif; ?>


        <!-- DEMO INFORMATION -->

        <div
            class="
                alert
                alert-warning
                rounded-4
                shadow-sm
            "
        >

            <div
                class="
                    d-flex
                    align-items-start
                    gap-3
                "
            >

                <i
                    class="
                        fa-solid
                        fa-flask
                        fa-lg
                        mt-1
                    "
                ></i>


                <div>

                    <strong>

                        Mock Payment / Demo Mode

                    </strong>


                    <div class="small mt-1">

                        Card success:

                        <strong>
                            4242 4242 4242 4242
                        </strong>,

                        expiry

                        <strong>
                            12/30
                        </strong>,

                        CVV

                        <strong>
                            123
                        </strong>.

                        <br>

                        Card decline test:

                        <strong>
                            4000 0000 0000 0002
                        </strong>.

                        <br>

                        KBZPay / WavePay demo PIN:

                        <strong>
                            1234
                        </strong>.

                    </div>

                </div>

            </div>

        </div>


        <?php if (
            $showtime
            &&
            $seats
        ): ?>


            <div
                class="
                    row
                    g-4
                    align-items-start
                "
            >


                <!-- PAYMENT METHOD -->

                <div class="col-xl-8">

                    <section
                        class="
                            card
                            border
                            border-secondary-subtle
                            rounded-4
                            shadow-sm
                            overflow-hidden
                        "
                    >

                        <div
                            class="
                                card-header
                                bg-body
                                p-4
                            "
                        >

                            <div
                                class="
                                    d-flex
                                    justify-content-between
                                    align-items-center
                                    gap-3
                                    flex-wrap
                                "
                            >

                                <div>

                                    <h2
                                        class="
                                            h5
                                            fw-bold
                                            mb-1
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-credit-card
                                                text-warning
                                                me-2
                                            "
                                        ></i>

                                        Choose Payment Method

                                    </h2>


                                    <div
                                        class="
                                            small
                                            text-body-secondary
                                        "
                                    >

                                        All methods are simulated for the project demo.

                                    </div>

                                </div>


                                <span
                                    class="
                                        badge
                                        bg-warning-subtle
                                        text-warning-emphasis
                                        border
                                        border-warning-subtle
                                        rounded-pill
                                        px-3
                                        py-2
                                    "
                                >

                                    <i
                                        class="
                                            fa-solid
                                            fa-flask
                                            me-1
                                        "
                                    ></i>

                                    Demo Mode

                                </span>

                            </div>

                        </div>


                        <div class="card-body p-4">

                            <form
                                method="POST"
                                id="paymentForm"
                            >

                                <input
                                    type="hidden"

                                    name="csrf_token"

                                    value="<?= paymentEscape(
                                        $_SESSION[
                                            'payment_csrf_token'
                                        ]
                                    ) ?>"
                                >


                                <div
                                    class="
                                        row
                                        g-3
                                        mb-4
                                    "
                                >


                                    <!-- CARD -->

                                    <div class="col-md-4">

                                        <input
                                            type="radio"

                                            class="
                                                btn-check
                                                payment-method
                                            "

                                            name="payment_method"

                                            id="methodCard"

                                            value="Card"

                                            autocomplete="off"

                                            checked
                                        >


                                        <label
                                            class="
                                                btn
                                                btn-outline-warning
                                                w-100
                                                rounded-4
                                                p-3
                                            "

                                            for="methodCard"
                                        >

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-credit-card
                                                    fa-xl
                                                    d-block
                                                    mb-2
                                                "
                                            ></i>

                                            <strong>

                                                Card

                                            </strong>

                                        </label>

                                    </div>


                                    <!-- KBZ -->

                                    <div class="col-md-4">

                                        <input
                                            type="radio"

                                            class="
                                                btn-check
                                                payment-method
                                            "

                                            name="payment_method"

                                            id="methodKBZPay"

                                            value="KBZPay"

                                            autocomplete="off"
                                        >


                                        <label
                                            class="
                                                btn
                                                btn-outline-warning
                                                w-100
                                                rounded-4
                                                p-3
                                            "

                                            for="methodKBZPay"
                                        >

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-mobile-screen-button
                                                    fa-xl
                                                    d-block
                                                    mb-2
                                                "
                                            ></i>

                                            <strong>

                                                KBZPay

                                            </strong>

                                        </label>

                                    </div>


                                    <!-- WAVE -->

                                    <div class="col-md-4">

                                        <input
                                            type="radio"

                                            class="
                                                btn-check
                                                payment-method
                                            "

                                            name="payment_method"

                                            id="methodWavePay"

                                            value="WavePay"

                                            autocomplete="off"
                                        >


                                        <label
                                            class="
                                                btn
                                                btn-outline-warning
                                                w-100
                                                rounded-4
                                                p-3
                                            "

                                            for="methodWavePay"
                                        >

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-wallet
                                                    fa-xl
                                                    d-block
                                                    mb-2
                                                "
                                            ></i>

                                            <strong>

                                                WavePay

                                            </strong>

                                        </label>

                                    </div>

                                </div>


                                <!-- CARD FIELDS -->

                                <div id="cardPaymentFields">

                                    <div class="row g-3">


                                        <div class="col-12">

                                            <label
                                                for="cardName"
                                                class="
                                                    form-label
                                                    fw-semibold
                                                "
                                            >

                                                Cardholder Name

                                            </label>


                                            <input
                                                type="text"

                                                class="
                                                    form-control
                                                    form-control-lg
                                                    rounded-3
                                                "

                                                id="cardName"

                                                name="card_name"

                                                placeholder="Demo Customer"

                                                autocomplete="off"
                                            >

                                        </div>


                                        <div class="col-12">

                                            <label
                                                for="cardNumber"
                                                class="
                                                    form-label
                                                    fw-semibold
                                                "
                                            >

                                                Card Number

                                            </label>


                                            <div
                                                class="
                                                    input-group
                                                    input-group-lg
                                                "
                                            >

                                                <span
                                                    class="
                                                        input-group-text
                                                    "
                                                >

                                                    <i
                                                        class="
                                                            fa-solid
                                                            fa-credit-card
                                                            text-warning
                                                        "
                                                    ></i>

                                                </span>


                                                <input
                                                    type="text"

                                                    class="form-control"

                                                    id="cardNumber"

                                                    name="card_number"

                                                    value="4242 4242 4242 4242"

                                                    inputmode="numeric"

                                                    autocomplete="off"
                                                >

                                            </div>

                                        </div>


                                        <div class="col-md-6">

                                            <label
                                                for="cardExpiry"
                                                class="
                                                    form-label
                                                    fw-semibold
                                                "
                                            >

                                                Expiry

                                            </label>


                                            <input
                                                type="text"

                                                class="
                                                    form-control
                                                    form-control-lg
                                                    rounded-3
                                                "

                                                id="cardExpiry"

                                                name="card_expiry"

                                                value="12/30"

                                                placeholder="MM/YY"

                                                autocomplete="off"
                                            >

                                        </div>


                                        <div class="col-md-6">

                                            <label
                                                for="cardCvv"
                                                class="
                                                    form-label
                                                    fw-semibold
                                                "
                                            >

                                                CVV

                                            </label>


                                            <input
                                                type="password"

                                                class="
                                                    form-control
                                                    form-control-lg
                                                    rounded-3
                                                "

                                                id="cardCvv"

                                                name="card_cvv"

                                                value="123"

                                                maxlength="3"

                                                inputmode="numeric"

                                                autocomplete="off"
                                            >

                                        </div>

                                    </div>

                                </div>


                                <!-- WALLET -->

                                <div
                                    id="walletPaymentFields"
                                    class="d-none"
                                >

                                    <div
                                        class="
                                            alert
                                            alert-info
                                            rounded-4
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-circle-info
                                                me-2
                                            "
                                        ></i>

                                        This is a fake wallet confirmation.
                                        Do not enter your real wallet PIN.

                                    </div>


                                    <div class="row g-3">


                                        <div class="col-12">

                                            <label
                                                for="walletPhone"
                                                class="
                                                    form-label
                                                    fw-semibold
                                                "
                                            >

                                                Demo Phone Number

                                            </label>


                                            <input
                                                type="text"

                                                class="
                                                    form-control
                                                    form-control-lg
                                                    rounded-3
                                                "

                                                id="walletPhone"

                                                name="wallet_phone"

                                                value="09123456789"

                                                inputmode="tel"

                                                autocomplete="off"
                                            >

                                        </div>


                                        <div class="col-12">

                                            <label
                                                for="walletPin"
                                                class="
                                                    form-label
                                                    fw-semibold
                                                "
                                            >

                                                Mock PIN

                                            </label>


                                            <input
                                                type="password"

                                                class="
                                                    form-control
                                                    form-control-lg
                                                    rounded-3
                                                "

                                                id="walletPin"

                                                name="wallet_pin"

                                                value="1234"

                                                maxlength="4"

                                                inputmode="numeric"

                                                autocomplete="off"
                                            >

                                        </div>

                                    </div>

                                </div>


                                <button
                                    type="submit"

                                    id="payButton"

                                    class="
                                        btn
                                        btn-warning
                                        btn-lg
                                        rounded-pill
                                        w-100
                                        fw-semibold
                                        mt-4
                                    "
                                >

                                    <i
                                        class="
                                            fa-solid
                                            fa-lock
                                            me-2
                                        "
                                    ></i>

                                    Pay <?= number_format(
                                        $totalAmount,
                                        0
                                    ) ?> MMK

                                </button>


                                <div
                                    class="
                                        text-center
                                        text-body-secondary
                                        small
                                        mt-3
                                    "
                                >

                                    <i
                                        class="
                                            fa-solid
                                            fa-flask
                                            me-1
                                        "
                                    ></i>

                                    Mock transaction only — no real payment gateway is contacted.

                                </div>

                            </form>

                        </div>

                    </section>

                </div>


                <!-- SUMMARY -->

                <div class="col-xl-4">

                    <aside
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
                                card-header
                                bg-body
                                p-4
                            "
                        >

                            <h2
                                class="
                                    h5
                                    fw-bold
                                    mb-0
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

                                Payment Summary

                            </h2>

                        </div>


                        <div class="card-body p-4">


                            <div
                                class="
                                    alert
                                    alert-success
                                    py-2
                                    px-3
                                    small
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-user-check
                                        me-1
                                    "
                                ></i>

                                Paying as

                                <strong>

                                    <?= paymentEscape(
                                        $customerName
                                    ) ?>

                                </strong>

                            </div>


                            <div
                                class="
                                    d-flex
                                    justify-content-between
                                    gap-3
                                    py-2
                                    border-bottom
                                    border-secondary-subtle
                                "
                            >

                                <span class="text-body-secondary">

                                    Movie

                                </span>


                                <strong class="text-end">

                                    <?= paymentEscape(
                                        $showtime[
                                            'title'
                                        ]
                                        ?? ''
                                    ) ?>

                                </strong>

                            </div>


                            <div
                                class="
                                    d-flex
                                    justify-content-between
                                    gap-3
                                    py-2
                                    border-bottom
                                    border-secondary-subtle
                                "
                            >

                                <span class="text-body-secondary">

                                    Hall

                                </span>


                                <strong>

                                    <?= paymentEscape(
                                        $showtime[
                                            'hall_name'
                                        ]
                                        ?? ''
                                    ) ?>

                                </strong>

                            </div>


                            <div
                                class="
                                    d-flex
                                    justify-content-between
                                    gap-3
                                    py-2
                                    border-bottom
                                    border-secondary-subtle
                                "
                            >

                                <span class="text-body-secondary">

                                    Showtime

                                </span>


                                <strong class="text-end">

                                    <?= date(
                                        'd M Y',
                                        strtotime(
                                            (string)
                                            $showtime[
                                                'show_date'
                                            ]
                                        )
                                    ) ?>

                                    <br>


                                    <span class="text-warning">

                                        <?= date(
                                            'h:i A',
                                            strtotime(
                                                (string)
                                                $showtime[
                                                    'show_time'
                                                ]
                                            )
                                        ) ?>

                                    </span>

                                </strong>

                            </div>


                            <div
                                class="
                                    d-flex
                                    justify-content-between
                                    gap-3
                                    py-2
                                    border-bottom
                                    border-secondary-subtle
                                "
                            >

                                <span class="text-body-secondary">

                                    Seats

                                </span>


                                <strong class="text-end">

                                    <?= paymentEscape(
                                        implode(
                                            ', ',
                                            $seatNumbers
                                        )
                                    ) ?>

                                </strong>

                            </div>


                            <div
                                class="
                                    d-flex
                                    justify-content-between
                                    gap-3
                                    py-2
                                    border-bottom
                                    border-secondary-subtle
                                "
                            >

                                <span class="text-body-secondary">

                                    Guests

                                </span>


                                <strong>

                                    <?= $guestCount ?>

                                </strong>

                            </div>


                            <div
                                class="
                                    bg-warning-subtle
                                    border
                                    border-warning-subtle
                                    rounded-4
                                    p-3
                                    mt-3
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
                                        h3
                                        fw-bold
                                        text-warning
                                        mb-0
                                    "
                                >

                                    <?= number_format(
                                        $totalAmount,
                                        0
                                    ) ?>

                                    MMK

                                </div>

                            </div>


                            <div
                                class="
                                    text-center
                                    text-body-secondary
                                    small
                                    mt-3
                                "
                            >

                                Prices are rechecked from the database before confirmation.

                            </div>

                        </div>

                    </aside>

                </div>

            </div>

        <?php endif; ?>

    </div>

</main>


<script src="js/payment.js"></script>


<?php

include 'includes/footer.php';

?>