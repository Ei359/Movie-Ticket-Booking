<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'includes/db.php';


/* =========================================================
   HELPERS
========================================================= */

function bookingEscape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function isPremiumHall(string $hallName): bool
{
    return strcasecmp(
        trim($hallName),
        'Premium Hall'
    ) === 0;
}


function bookingSeatIsCouple(array $seat): bool
{
    $capacity =
        max(
            1,
            (int) (
                $seat['capacity']
                ?? 1
            )
        );


    $seatType =
        (string) (
            $seat['seat_type']
            ?? ''
        );


    return
        $capacity > 1

        ||

        stripos(
            $seatType,
            'Couple'
        ) !== false;
}


/* =========================================================
   PREMIUM HALL

   A1 A2 | A3 A4
   B1 B2 | B3 B4
   C1 C2 | C3 C4
   D1 D2 | D3 D4
========================================================= */

function premiumSeatFilterSql(
    bool $isPremium
): string {

    if (!$isPremium) {
        return '';
    }


    return "
        AND LEFT(seat_number, 1)
            IN ('A', 'B', 'C', 'D')

        AND CAST(
            SUBSTRING(
                seat_number,
                2
            )
            AS UNSIGNED
        )
        BETWEEN 1 AND 4
    ";
}


/* =========================================================
   GET SEATS
========================================================= */

function getBookingSeats(
    PDO $pdo,
    int $showtimeId,
    bool $isPremium
): array {

    $premiumFilter =
        premiumSeatFilterSql(
            $isPremium
        );


    $stmt =
        $pdo->prepare("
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

            $premiumFilter

            ORDER BY
                LEFT(seat_number, 1) ASC,

                CAST(
                    SUBSTRING(
                        seat_number,
                        2
                    )
                    AS UNSIGNED
                ) ASC,

                seat_number ASC
        ");


    $stmt->execute([
        $showtimeId
    ]);


    return $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );
}


/* =========================================================
   GET SELECTED SEATS
========================================================= */

function getSelectedBookingSeats(
    PDO $pdo,
    int $showtimeId,
    array $seatIds,
    bool $isPremium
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


    $premiumFilter =
        premiumSeatFilterSql(
            $isPremium
        );


    $stmt =
        $pdo->prepare("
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

            $premiumFilter
        ");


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


/* =========================================================
   GROUP SEATS
========================================================= */

function groupBookingSeatsByRow(
    array $seats
): array {

    $rows = [];


    foreach ($seats as $seat) {

        preg_match(
            '/^([A-Za-z]+)/',
            (string) (
                $seat['seat_number']
                ?? ''
            ),
            $matches
        );


        $row =
            strtoupper(
                $matches[1]
                ?? 'OTHER'
            );


        if (!isset($rows[$row])) {
            $rows[$row] = [];
        }


        $rows[$row][] =
            $seat;
    }


    return $rows;
}


/* =========================================================
   PRICE DISPLAY
========================================================= */

function buildBookingPriceDisplay(
    array $seatRows,
    bool $isPremium
): array {

    /* PREMIUM */

    if ($isPremium) {

        $prices = [];


        foreach (
            $seatRows
            as $rowSeats
        ) {

            foreach (
                $rowSeats
                as $seat
            ) {

                $prices[] =
                    (float) (
                        $seat['price']
                        ?? 0
                    );
            }
        }


        if (!$prices) {
            return [];
        }


        return [

            'Premium Sofa' => [

                'min' =>
                    min($prices),

                'max' =>
                    max($prices)

            ]

        ];
    }


    /* NORMAL */

    $result = [];

    $couplePrices = [];


    foreach (
        $seatRows
        as $rowName => $rowSeats
    ) {

        $singlePrices = [];


        foreach (
            $rowSeats
            as $seat
        ) {

            $price =
                (float) (
                    $seat['price']
                    ?? 0
                );


            if (
                bookingSeatIsCouple(
                    $seat
                )
            ) {

                $couplePrices[] =
                    $price;

            } else {

                $singlePrices[] =
                    $price;
            }
        }


        if ($singlePrices) {

            $result[
                'Row ' . $rowName
            ] = [

                'min' =>
                    min($singlePrices),

                'max' =>
                    max($singlePrices)

            ];
        }
    }


    if ($couplePrices) {

        $result[
            'Couple Sofa'
        ] = [

            'min' =>
                min($couplePrices),

            'max' =>
                max($couplePrices)

        ];
    }


    return $result;
}


/* =========================================================
   IDS
========================================================= */

$movieId =
    filter_input(
        INPUT_GET,
        'id',
        FILTER_VALIDATE_INT
    );


$showtimeId =
    filter_input(
        INPUT_GET,
        'showtime_id',
        FILTER_VALIDATE_INT
    );


if (
    !$movieId
    ||
    $movieId < 1
) {

    header(
        'Location: movies.php'
    );

    exit;
}


if (
    !$showtimeId
    ||
    $showtimeId < 1
) {

    header(
        'Location: showtimes.php?id='
        .
        (int) $movieId
    );

    exit;
}


/* =========================================================
   BOOKING URL
========================================================= */

$returnUrl =
    'booking.php?id='
    .
    (int) $movieId
    .
    '&showtime_id='
    .
    (int) $showtimeId;


/* =========================================================
   LOGIN RETURN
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
        $returnUrl;
}


/* =========================================================
   LOAD SHOWTIME
========================================================= */

$errorMessage = '';

$showtime = false;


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


} catch (
    Throwable $e
) {

    $errorMessage =
        'Unable to load the selected showtime.';
}


/* =========================================================
   SHOWTIME NOT FOUND
========================================================= */

if (!$showtime) {

    include 'includes/header.php';

    include 'includes/navbar.php';

    ?>

    <main class="bg-body">

        <div class="container py-5">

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

                    <div
                        class="
                            bg-warning-subtle
                            text-warning-emphasis
                            d-inline-flex
                            rounded-circle
                            p-4
                            mb-3
                        "
                    >

                        <i
                            class="
                                fa-solid
                                fa-triangle-exclamation
                                fa-2x
                            "
                        ></i>

                    </div>


                    <h2 class="fw-bold">

                        Showtime Not Available

                    </h2>


                    <p class="text-body-secondary">

                        <?= bookingEscape(
                            $errorMessage
                            ?:
                            'The selected showtime could not be found.'
                        ) ?>

                    </p>


                    <button
                        type="button"

                        id="historyBackButton"

                        data-fallback-url="showtimes.php?id=<?= (int) $movieId ?>"

                        class="
                            btn
                            btn-warning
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

            </div>

        </div>

    </main>


    <script src="js/booking.js"></script>


    <?php

    include 'includes/footer.php';

    exit;
}


/* =========================================================
   HALL
========================================================= */

$hallName =
    trim(
        (string) (
            $showtime[
                'hall_name'
            ]
            ??
            'Hall 1'
        )
    );


$isPremium =
    isPremiumHall(
        $hallName
    );


/* =========================================================
   CSRF
========================================================= */

if (
    empty(
        $_SESSION[
            'booking_csrf_token'
        ]
    )
) {

    $_SESSION[
        'booking_csrf_token'
    ] =
        bin2hex(
            random_bytes(32)
        );
}


/* =========================================================
   RESTORE AFTER LOGIN
========================================================= */

$postedSeatIds = [];


if (
    !empty(
        $_SESSION[
            'pending_booking'
        ]
    )

    &&

    is_array(
        $_SESSION[
            'pending_booking'
        ]
    )
) {

    $pending =
        $_SESSION[
            'pending_booking'
        ];


    if (
        (int) (
            $pending[
                'movie_id'
            ]
            ?? 0
        )
        ===
        (int) $movieId

        &&

        (int) (
            $pending[
                'showtime_id'
            ]
            ?? 0
        )
        ===
        (int) $showtimeId

        &&

        is_array(
            $pending[
                'seat_ids'
            ]
            ?? null
        )
    ) {

        $postedSeatIds =
            array_values(
                array_unique(
                    array_filter(

                        array_map(
                            'intval',
                            $pending[
                                'seat_ids'
                            ]
                        ),

                        static fn (
                            int $id
                        ): bool =>
                            $id > 0
                    )
                )
            );
    }
}


/* =========================================================
   FORM SUBMIT
========================================================= */

if (
    $_SERVER[
        'REQUEST_METHOD'
    ]
    ===
    'POST'
) {

    $csrf =
        (string) (
            $_POST[
                'csrf_token'
            ]
            ?? ''
        );


    $selectedIds =
        $_POST[
            'seat_ids'
        ]
        ?? [];


    if (
        !is_array(
            $selectedIds
        )
    ) {

        $selectedIds = [];
    }


    $postedSeatIds =
        array_values(
            array_unique(
                array_filter(

                    array_map(
                        'intval',
                        $selectedIds
                    ),

                    static fn (
                        int $id
                    ): bool =>
                            $id > 0
                )
            )
        );


    /* VALIDATE */

    if (
        $csrf === ''

        ||

        empty(
            $_SESSION[
                'booking_csrf_token'
            ]
        )

        ||

        !hash_equals(
            $_SESSION[
                'booking_csrf_token'
            ],
            $csrf
        )
    ) {

        $errorMessage =
            'Your booking session expired. Please refresh the page.';


    } elseif (
        !$postedSeatIds
    ) {

        $errorMessage =
            'Please select at least one seat.';


    } elseif (
        count(
            $postedSeatIds
        ) > 10
    ) {

        $errorMessage =
            'You can select a maximum of 10 seat units.';


    } else {


        try {

            $previewSeats =
                getSelectedBookingSeats(
                    $pdo,
                    $showtimeId,
                    $postedSeatIds,
                    $isPremium
                );


            if (
                count(
                    $previewSeats
                )
                !==
                count(
                    $postedSeatIds
                )
            ) {

                throw new RuntimeException(
                    'One or more selected seats are invalid.'
                );
            }


            foreach (
                $previewSeats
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
                        'One selected seat is no longer available.'
                    );
                }
            }


            /* =================================================
               GUEST -> LOGIN
            ================================================= */

            if (
                empty(
                    $_SESSION[
                        'customer_id'
                    ]
                )
            ) {

                $_SESSION[
                    'pending_booking'
                ] = [

                    'movie_id' =>
                        (int) $movieId,

                    'showtime_id' =>
                        (int) $showtimeId,

                    'seat_ids' =>
                        $postedSeatIds

                ];


                $_SESSION[
                    'redirect_after_login'
                ] =
                    $returnUrl;


                header(
                    'Location: login.php'
                );


                exit;
            }


            /* =================================================
               LOGGED IN -> MOCK PAYMENT

               Do not create booking yet.
            ================================================= */

            $_SESSION[
                'mock_checkout'
            ] = [

                'movie_id' =>
                    (int) $movieId,

                'showtime_id' =>
                    (int) $showtimeId,

                'seat_ids' =>
                    $postedSeatIds,

                'created_at' =>
                    time()

            ];


            unset(
                $_SESSION[
                    'pending_booking'
                ]
            );


            header(
                'Location: payment.php'
            );


            exit;


        } catch (
            Throwable $e
        ) {

            $errorMessage =
                $e->getMessage();
        }
    }
}


/* =========================================================
   LOAD SEATS
========================================================= */

try {

    $seats =
        getBookingSeats(
            $pdo,
            $showtimeId,
            $isPremium
        );


} catch (
    Throwable $e
) {

    $seats = [];


    if (
        $errorMessage === ''
    ) {

        $errorMessage =
            'Unable to load seat information.';
    }
}


/* =========================================================
   GROUP
========================================================= */

$seatRows =
    groupBookingSeatsByRow(
        $seats
    );


/* =========================================================
   COUNTS
========================================================= */

$availableSeatIds = [];

$availableCount = 0;

$bookedCount = 0;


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
        ===
        'Available'
    ) {

        $availableCount++;


        $availableSeatIds[
            (int)
            $seat[
                'seat_id'
            ]
        ] =
            true;


    } else {

        $bookedCount++;
    }
}


/* =========================================================
   REMOVE STALE IDS
========================================================= */

$postedSeatIds =
    array_values(
        array_filter(

            $postedSeatIds,

            static fn (
                int $seatId
            ): bool =>
                isset(
                    $availableSeatIds[
                        $seatId
                    ]
                )
        )
    );


/* =========================================================
   PRICES
========================================================= */

$priceDisplay =
    buildBookingPriceDisplay(
        $seatRows,
        $isPremium
    );


/* =========================================================
   COUPLE AREA
========================================================= */

$firstCoupleRow =
    null;


if (!$isPremium) {

    foreach (
        $seatRows
        as $rowName => $rowSeats
    ) {

        foreach (
            $rowSeats
            as $seat
        ) {

            if (
                bookingSeatIsCouple(
                    $seat
                )
            ) {

                $firstCoupleRow =
                    $rowName;

                break 2;
            }
        }
    }
}


/* =========================================================
   GENRES
========================================================= */

$genres =
    array_values(
        array_filter(
            array_map(
                'trim',

                explode(
                    ',',

                    (string) (
                        $showtime[
                            'genre'
                        ]
                        ?? ''
                    )
                )
            )
        )
    );


/* =========================================================
   CUSTOMER
========================================================= */

$isLoggedIn =
    !empty(
        $_SESSION[
            'customer_id'
        ]
    );


$customerName =
    (string) (
        $_SESSION[
            'customer_name'
        ]
        ??
        'Customer'
    );


include 'includes/header.php';

include 'includes/navbar.php';

?>


<main class="bg-body">

    <div class="container py-5">


        <!-- PAGE HEADER -->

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

                    CineBook Reservation

                </div>


                <h1
                    class="
                        fw-bold
                        mb-2
                    "
                >

                    Choose Your Seats

                </h1>


                <p
                    class="
                        text-body-secondary
                        mb-0
                    "
                >

                    Select your preferred seats and review your booking.

                </p>

            </div>


            <button
                type="button"

                id="historyBackButton"

                data-fallback-url="showtimes.php?id=<?= (int) $movieId ?>"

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

                <?= bookingEscape(
                    $errorMessage
                ) ?>

            </div>

        <?php endif; ?>


        <!-- MOVIE INFO -->

        <section
            class="
                card
                border
                border-secondary-subtle
                rounded-4
                shadow-sm
                mb-4
            "
        >

            <div class="card-body p-4">

                <div
                    class="
                        row
                        g-4
                        align-items-center
                    "
                >

                    <div class="col-auto">

                        <?php if (
                            !empty(
                                $showtime[
                                    'poster'
                                ]
                            )
                        ): ?>

                            <img
                                src="uploads/posters/<?= bookingEscape(
                                    $showtime[
                                        'poster'
                                    ]
                                ) ?>"

                                alt="<?= bookingEscape(
                                    $showtime[
                                        'title'
                                    ]
                                    ??
                                    'Movie'
                                ) ?>"

                                width="96"

                                height="140"

                                class="
                                    rounded-3
                                    shadow-sm
                                    object-fit-cover
                                "
                            >

                        <?php else: ?>

                            <div
                                class="
                                    bg-body-tertiary
                                    border
                                    border-secondary-subtle
                                    rounded-3
                                    p-4
                                    text-warning
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-film
                                        fa-3x
                                    "
                                ></i>

                            </div>

                        <?php endif; ?>

                    </div>


                    <div class="col">

                        <div
                            class="
                                d-flex
                                flex-wrap
                                gap-2
                                mb-3
                            "
                        >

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
                                        fa-door-open
                                        me-1
                                    "
                                ></i>

                                <?= bookingEscape(
                                    $hallName
                                ) ?>

                            </span>


                            <span
                                class="
                                    badge
                                    bg-body-tertiary
                                    text-body
                                    border
                                    border-secondary-subtle
                                    rounded-pill
                                    px-3
                                    py-2
                                "
                            >

                                <i
                                    class="
                                        fa-regular
                                        fa-calendar
                                        text-warning
                                        me-1
                                    "
                                ></i>

                                <?= date(
                                    'D, d M Y',
                                    strtotime(
                                        (string)
                                        $showtime[
                                            'show_date'
                                        ]
                                    )
                                ) ?>

                            </span>


                            <span
                                class="
                                    badge
                                    bg-body-tertiary
                                    text-body
                                    border
                                    border-secondary-subtle
                                    rounded-pill
                                    px-3
                                    py-2
                                "
                            >

                                <i
                                    class="
                                        fa-regular
                                        fa-clock
                                        text-warning
                                        me-1
                                    "
                                ></i>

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

                        </div>


                        <h2
                            class="
                                h3
                                fw-bold
                                mb-2
                            "
                        >

                            <?= bookingEscape(
                                $showtime[
                                    'title'
                                ]
                                ?? ''
                            ) ?>

                        </h2>


                        <?php if ($genres): ?>

                            <div
                                class="
                                    d-flex
                                    flex-wrap
                                    gap-2
                                "
                            >

                                <?php foreach (
                                    $genres
                                    as $genre
                                ): ?>

                                    <span
                                        class="
                                            badge
                                            text-bg-secondary
                                            rounded-pill
                                        "
                                    >

                                        <?= bookingEscape(
                                            $genre
                                        ) ?>

                                    </span>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>

                    </div>


                    <?php if (
                        $priceDisplay
                    ): ?>

                        <div
                            class="
                                col-12
                                col-lg-auto
                            "
                        >

                            <div
                                class="
                                    bg-body-tertiary
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    p-3
                                "
                            >

                                <div class="fw-bold mb-2">

                                    <i
                                        class="
                                            fa-solid
                                            fa-tags
                                            text-warning
                                            me-2
                                        "
                                    ></i>

                                    Ticket Prices

                                </div>


                                <?php foreach (
                                    $priceDisplay
                                    as $label => $range
                                ): ?>

                                    <div
                                        class="
                                            d-flex
                                            justify-content-between
                                            gap-4
                                            small
                                            py-1
                                        "
                                    >

                                        <span
                                            class="
                                                text-body-secondary
                                            "
                                        >

                                            <?= bookingEscape(
                                                $label
                                            ) ?>

                                        </span>


                                        <strong
                                            class="
                                                text-warning
                                                text-nowrap
                                            "
                                        >

                                            <?php if (
                                                (float)
                                                $range[
                                                    'min'
                                                ]
                                                ===
                                                (float)
                                                $range[
                                                    'max'
                                                ]
                                            ): ?>

                                                <?= number_format(
                                                    (float)
                                                    $range[
                                                        'min'
                                                    ],
                                                    0
                                                ) ?>

                                            <?php else: ?>

                                                <?= number_format(
                                                    (float)
                                                    $range[
                                                        'min'
                                                    ],
                                                    0
                                                ) ?>

                                                -

                                                <?= number_format(
                                                    (float)
                                                    $range[
                                                        'max'
                                                    ],
                                                    0
                                                ) ?>

                                            <?php endif; ?>

                                            MMK

                                        </strong>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </section>


        <!-- BOOKING FORM -->

        <form
            method="POST"

            action="<?= bookingEscape(
                $returnUrl
            ) ?>"

            id="bookingForm"
        >

            <input
                type="hidden"

                name="csrf_token"

                value="<?= bookingEscape(
                    $_SESSION[
                        'booking_csrf_token'
                    ]
                ) ?>"
            >


            <!-- IMPORTANT:
                 always submitted even after JS disables button -->

            <input
                type="hidden"
                name="booking_submit"
                value="1"
            >


            <div
                class="
                    row
                    g-4
                    align-items-start
                "
            >


                <!-- SEAT PLAN -->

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
                                p-3
                                p-md-4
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

                                <div class="flex-grow-1">

                                    <h3
                                        class="
                                            h5
                                            fw-bold
                                            mb-1
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-couch
                                                text-warning
                                                me-2
                                            "
                                        ></i>

                                        Select Your Seats

                                    </h3>


                                    <div
                                        class="
                                            small
                                            text-body-secondary
                                        "
                                    >

                                        Select up to 10 seat units.

                                    </div>

                                </div>


                                <div
                                    class="
                                        d-flex
                                        flex-nowrap
                                        align-items-center
                                        gap-2
                                        text-nowrap
                                    "
                                >

                                    <span
                                        class="
                                            badge
                                            bg-body-tertiary
                                            text-warning
                                            border
                                            border-warning
                                            rounded-pill
                                            px-3
                                            py-2
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                <?= $isPremium
                                                    ? 'fa-couch'
                                                    : 'fa-chair'
                                                ?>
                                                me-1
                                            "
                                        ></i>

                                        Available

                                    </span>


                                    <span
                                        class="
                                            badge
                                            bg-warning
                                            text-dark
                                            rounded-pill
                                            px-3
                                            py-2
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-check
                                                me-1
                                            "
                                        ></i>

                                        Selected

                                    </span>


                                    <span
                                        class="
                                            badge
                                            bg-secondary
                                            text-white
                                            rounded-pill
                                            px-3
                                            py-2
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-lock
                                                me-1
                                            "
                                        ></i>

                                        Booked

                                    </span>

                                </div>

                            </div>

                        </div>


                        <div
                            class="
                                card-body
                                bg-body-tertiary
                                p-3
                                p-md-4
                            "
                        >

                            <div
                                class="
                                    bg-body
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    p-3
                                    p-md-4
                                "
                            >

                                <!-- SCREEN -->

                                <div
                                    class="
                                        text-center
                                        mb-4
                                    "
                                >

                                    <div
                                        class="
                                            text-body-secondary
                                            small
                                            text-uppercase
                                            fw-semibold
                                            mb-2
                                        "
                                    >

                                        Front

                                    </div>


                                    <div
                                        class="
                                            bg-dark
                                            text-white
                                            border
                                            border-secondary
                                            rounded-top-5
                                            py-2
                                            mx-auto
                                            col-11
                                            col-md-9
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-display
                                                me-2
                                            "
                                        ></i>

                                        <strong>

                                            SCREEN

                                        </strong>

                                    </div>


                                    <div
                                        class="
                                            small
                                            text-body-secondary
                                            mt-2
                                        "
                                    >

                                        All seats face this direction

                                    </div>

                                </div>


                                <?php if (
                                    !$seatRows
                                ): ?>

                                    <div
                                        class="
                                            alert
                                            alert-warning
                                            text-center
                                            mb-0
                                        "
                                    >

                                        No seats found for this showtime.

                                    </div>


                                <?php else: ?>


                                    <div
                                        class="
                                            overflow-auto
                                            pb-2
                                        "
                                    >

                                        <div
                                            class="
                                                d-flex
                                                flex-column
                                                align-items-center
                                                gap-2
                                                text-nowrap
                                            "
                                        >


                                            <?php foreach (
                                                $seatRows
                                                as $rowName => $rowSeats
                                            ): ?>


                                                <?php if (
                                                    !$isPremium

                                                    &&

                                                    $firstCoupleRow !== null

                                                    &&

                                                    $rowName ===
                                                    $firstCoupleRow
                                                ): ?>

                                                    <div
                                                        class="
                                                            w-100
                                                            text-center
                                                            pt-3
                                                            mt-2
                                                        "
                                                    >

                                                        <div
                                                            class="
                                                                border-top
                                                                border-secondary-subtle
                                                                mb-3
                                                            "
                                                        ></div>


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
                                                                    fa-couch
                                                                    me-1
                                                                "
                                                            ></i>

                                                            Couple Sofa Area

                                                        </span>

                                                    </div>

                                                <?php endif; ?>


                                                <?php

                                                $rowCount =
                                                    count(
                                                        $rowSeats
                                                    );


                                                $leftCount =
                                                    (int)
                                                    ceil(
                                                        $rowCount / 2
                                                    );


                                                $sections = [

                                                    array_slice(
                                                        $rowSeats,
                                                        0,
                                                        $leftCount
                                                    ),

                                                    array_slice(
                                                        $rowSeats,
                                                        $leftCount
                                                    )

                                                ];

                                                ?>


                                                <div
                                                    class="
                                                        d-flex
                                                        flex-nowrap
                                                        align-items-center
                                                        justify-content-center
                                                        py-1
                                                    "
                                                >


                                                    <?php foreach (
                                                        $sections
                                                        as $sectionIndex => $sectionSeats
                                                    ): ?>


                                                        <?php if (
                                                            $sectionIndex === 1
                                                        ): ?>

                                                            <div
                                                                class="
                                                                    vr
                                                                    mx-2
                                                                    mx-md-3
                                                                    opacity-25
                                                                "
                                                            ></div>

                                                        <?php endif; ?>


                                                        <div
                                                            class="
                                                                d-flex
                                                                flex-nowrap
                                                                align-items-center
                                                                gap-1
                                                            "
                                                        >


                                                            <?php foreach (
                                                                $sectionSeats
                                                                as $seat
                                                            ): ?>


                                                                <?php

                                                                $seatId =
                                                                    (int)
                                                                    $seat[
                                                                        'seat_id'
                                                                    ];


                                                                $seatNumber =
                                                                    (string) (
                                                                        $seat[
                                                                            'seat_number'
                                                                        ]
                                                                        ?? ''
                                                                    );


                                                                $seatType =
                                                                    (string) (
                                                                        $seat[
                                                                            'seat_type'
                                                                        ]
                                                                        ?? 'Single'
                                                                    );


                                                                $displaySeatType =
                                                                    $isPremium
                                                                    ? 'Premium Sofa'
                                                                    : $seatType;


                                                                $capacity =
                                                                    max(
                                                                        1,
                                                                        (int) (
                                                                            $seat[
                                                                                'capacity'
                                                                            ]
                                                                            ?? 1
                                                                        )
                                                                    );


                                                                $price =
                                                                    (float) (
                                                                        $seat[
                                                                            'price'
                                                                        ]
                                                                        ?? 0
                                                                    );


                                                                $available =
                                                                    (
                                                                        $seat[
                                                                            'status'
                                                                        ]
                                                                        ?? ''
                                                                    )
                                                                    ===
                                                                    'Available';


                                                                $couple =
                                                                    bookingSeatIsCouple(
                                                                        $seat
                                                                    );


                                                                $checked =
                                                                    $available

                                                                    &&

                                                                    in_array(
                                                                        $seatId,
                                                                        $postedSeatIds,
                                                                        true
                                                                    );


                                                                $baseIcon =
                                                                    $isPremium
                                                                    ? 'fa-couch'
                                                                    : (
                                                                        $couple
                                                                        ? 'fa-couch'
                                                                        : 'fa-chair'
                                                                    );

                                                                ?>


                                                                <?php if (
                                                                    $available
                                                                ): ?>


                                                                    <input
                                                                        type="checkbox"

                                                                        class="
                                                                            btn-check
                                                                            seat-checkbox
                                                                        "

                                                                        name="seat_ids[]"

                                                                        id="seat<?= $seatId ?>"

                                                                        value="<?= $seatId ?>"

                                                                        data-seat-number="<?= bookingEscape(
                                                                            $seatNumber
                                                                        ) ?>"

                                                                        data-seat-type="<?= bookingEscape(
                                                                            $displaySeatType
                                                                        ) ?>"

                                                                        data-capacity="<?= $capacity ?>"

                                                                        data-price="<?= bookingEscape(
                                                                            number_format(
                                                                                $price,
                                                                                2,
                                                                                '.',
                                                                                ''
                                                                            )
                                                                        ) ?>"

                                                                        data-seat-icon="<?= $baseIcon ?>"

                                                                        autocomplete="off"

                                                                        <?= $checked
                                                                            ? 'checked'
                                                                            : ''
                                                                        ?>
                                                                    >


                                                                    <label
                                                                        for="seat<?= $seatId ?>"

                                                                        class="
                                                                            btn
                                                                            btn-outline-warning
                                                                            btn-sm
                                                                            rounded-3
                                                                            fw-semibold
                                                                            font-monospace
                                                                            d-inline-flex
                                                                            align-items-center
                                                                            justify-content-center
                                                                            gap-1
                                                                            px-2
                                                                            py-2
                                                                        "

                                                                        data-bs-toggle="tooltip"

                                                                        data-bs-placement="top"

                                                                        data-bs-title="<?= bookingEscape(

                                                                            $seatNumber
                                                                            .
                                                                            ' · '
                                                                            .
                                                                            $displaySeatType
                                                                            .
                                                                            ' · '
                                                                            .
                                                                            $capacity
                                                                            .
                                                                            (
                                                                                $capacity === 1
                                                                                ? ' guest'
                                                                                : ' guests'
                                                                            )
                                                                            .
                                                                            ' · '
                                                                            .
                                                                            number_format(
                                                                                $price,
                                                                                0
                                                                            )
                                                                            .
                                                                            ' MMK'

                                                                        ) ?>"
                                                                    >

                                                                        <i
                                                                            class="
                                                                                fa-solid
                                                                                <?= $baseIcon ?>
                                                                                seat-icon
                                                                            "
                                                                        ></i>


                                                                        <span>

                                                                            <?= bookingEscape(
                                                                                $seatNumber
                                                                            ) ?>

                                                                        </span>

                                                                    </label>


                                                                <?php else: ?>


                                                                    <button
                                                                        type="button"

                                                                        class="
                                                                            btn
                                                                            btn-secondary
                                                                            btn-sm
                                                                            rounded-3
                                                                            fw-semibold
                                                                            font-monospace
                                                                            d-inline-flex
                                                                            align-items-center
                                                                            justify-content-center
                                                                            gap-1
                                                                            px-2
                                                                            py-2
                                                                            opacity-75
                                                                        "

                                                                        data-bs-toggle="tooltip"

                                                                        data-bs-placement="top"

                                                                        data-bs-title="<?= bookingEscape(
                                                                            $seatNumber
                                                                            .
                                                                            ' · Booked'
                                                                        ) ?>"

                                                                        disabled
                                                                    >

                                                                        <i
                                                                            class="
                                                                                fa-solid
                                                                                fa-lock
                                                                            "
                                                                        ></i>


                                                                        <span>

                                                                            <?= bookingEscape(
                                                                                $seatNumber
                                                                            ) ?>

                                                                        </span>

                                                                    </button>


                                                                <?php endif; ?>


                                                            <?php endforeach; ?>


                                                        </div>


                                                    <?php endforeach; ?>


                                                </div>


                                            <?php endforeach; ?>


                                        </div>

                                    </div>


                                    <div
                                        class="
                                            text-center
                                            border-top
                                            border-secondary-subtle
                                            mt-4
                                            pt-3
                                        "
                                    >

                                        <span
                                            class="
                                                small
                                                text-body-secondary
                                                text-uppercase
                                                fw-semibold
                                            "
                                        >

                                            Back of Cinema

                                        </span>

                                    </div>


                                <?php endif; ?>

                            </div>

                        </div>

                    </section>

                </div>


                <!-- BOOKING SUMMARY -->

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

                            <div
                                class="
                                    d-flex
                                    align-items-center
                                    justify-content-between
                                "
                            >

                                <h3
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

                                    Booking Summary

                                </h3>


                                <span
                                    class="
                                        badge
                                        bg-warning-subtle
                                        text-warning-emphasis
                                        rounded-pill
                                    "
                                >

                                    Live

                                </span>

                            </div>

                        </div>


                        <div class="card-body p-4">


                            <?php if (
                                $isLoggedIn
                            ): ?>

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
                                            fa-circle-check
                                            me-1
                                        "
                                    ></i>

                                    Booking as

                                    <strong>

                                        <?= bookingEscape(
                                            $customerName
                                        ) ?>

                                    </strong>

                                </div>

                            <?php else: ?>

                                <div
                                    class="
                                        alert
                                        alert-warning
                                        py-2
                                        px-3
                                        small
                                    "
                                >

                                    Select seats, then login to save your booking.

                                </div>

                            <?php endif; ?>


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

                                    <?= bookingEscape(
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

                                    <?= bookingEscape(
                                        $hallName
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


                            <div class="row g-2 my-2">

                                <div class="col-6">

                                    <div
                                        class="
                                            bg-success-subtle
                                            text-success-emphasis
                                            text-center
                                            rounded-3
                                            p-2
                                        "
                                    >

                                        <div class="small">

                                            Available

                                        </div>


                                        <strong>

                                            <?= $availableCount ?>

                                        </strong>

                                    </div>

                                </div>


                                <div class="col-6">

                                    <div
                                        class="
                                            bg-secondary-subtle
                                            text-secondary-emphasis
                                            text-center
                                            rounded-3
                                            p-2
                                        "
                                    >

                                        <div class="small">

                                            Booked

                                        </div>


                                        <strong>

                                            <?= $bookedCount ?>

                                        </strong>

                                    </div>

                                </div>

                            </div>


                            <div
                                class="
                                    bg-body-tertiary
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    p-3
                                    mt-3
                                "
                            >

                                <div
                                    class="
                                        d-flex
                                        justify-content-between
                                        mb-2
                                    "
                                >

                                    <span
                                        class="
                                            text-body-secondary
                                            small
                                        "
                                    >

                                        Selected Units

                                    </span>


                                    <span
                                        class="
                                            badge
                                            bg-warning
                                            text-dark
                                            rounded-pill
                                        "
                                    >

                                        <span id="selectedSeatCount">

                                            0

                                        </span>

                                        / 10

                                    </span>

                                </div>


                                <div
                                    class="
                                        d-flex
                                        justify-content-between
                                        mb-3
                                    "
                                >

                                    <span
                                        class="
                                            text-body-secondary
                                            small
                                        "
                                    >

                                        Guests

                                    </span>


                                    <strong id="selectedGuestCount">

                                        0

                                    </strong>

                                </div>


                                <div
                                    id="selectedSeatList"

                                    class="
                                        d-flex
                                        flex-column
                                        gap-2
                                    "
                                >

                                    <div
                                        class="
                                            text-center
                                            text-body-secondary
                                            small
                                            py-3
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-chair
                                                d-block
                                                mb-2
                                            "
                                        ></i>

                                        Select an available seat.

                                    </div>

                                </div>

                            </div>


                            <div
                                class="
                                    bg-warning-subtle
                                    border
                                    border-warning-subtle
                                    rounded-4
                                    p-3
                                    my-3
                                "
                            >

                                <div
                                    class="
                                        d-flex
                                        justify-content-between
                                        align-items-center
                                    "
                                >

                                    <div>

                                        <div
                                            class="
                                                small
                                                text-body-secondary
                                            "
                                        >

                                             Simulated Total

                                        </div>


                                        <div
                                            id="bookingTotal"

                                            class="
                                                h3
                                                fw-bold
                                                text-warning
                                                mb-0
                                            "
                                        >

                                            0 MMK

                                        </div>

                                    </div>


                                    <div
                                        class="
                                            bg-warning
                                            text-dark
                                            rounded-circle
                                            p-3
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-ticket
                                            "
                                        ></i>

                                    </div>

                                </div>

                            </div>


                            <button
                                type="submit"

                                id="confirmBookingButton"

                                class="
                                    btn
                                    btn-warning
                                    btn-lg
                                    rounded-pill
                                    w-100
                                    fw-semibold
                                "

                                disabled
                            >

                                <i
                                    class="
                                        fa-solid
                                        <?= $isLoggedIn
                                            ? 'fa-credit-card'
                                            : 'fa-right-to-bracket'
                                        ?>
                                        me-2
                                    "
                                ></i>


                                <span
                                    id="confirmBookingButtonText"
                                >

                                    <?= $isLoggedIn
                                        ? 'Continue to Demo Checkout'
                                        : 'Continue To Login'
                                    ?>

                                </span>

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
                                        fa-shield-halved
                                        me-1
                                    "
                                ></i>

                                 Seats and prices are verified before demo booking.

                            </div>

                        </div>

                    </aside>

                </div>

            </div>

        </form>

    </div>

</main>


<script src="js/booking.js"></script>


<?php

include 'includes/footer.php';

?>