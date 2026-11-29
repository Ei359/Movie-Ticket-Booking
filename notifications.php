<?php

/* =========================================================
   SESSION
========================================================= */

if (
    session_status()
    === PHP_SESSION_NONE
) {

    session_start();
}


/* =========================================================
   DATABASE
========================================================= */

require 'includes/db.php';

require_once
    'includes/notification_helper.php';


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
        'notifications.php';


    header(
        'Location: login.php'
    );


    exit;
}


/* =========================================================
   CUSTOMER
========================================================= */

$customerId =
    (int)
    $_SESSION[
        'customer_id'
    ];


/* =========================================================
   ESCAPE
========================================================= */

function notificationEscape(
    $value
): string {

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/* =========================================================
   SAFE INTERNAL LINK
========================================================= */

function notificationSafeLink(
    ?string $link
): ?string {

    if ($link === null) {

        return null;
    }


    $link =
        trim($link);


    if (
        $link === ''
        ||
        str_contains(
            $link,
            '..'
        )
        ||
        str_starts_with(
            $link,
            '/'
        )
        ||
        preg_match(
            '#^(?:https?:)?//#i',
            $link
        )
    ) {

        return null;
    }


    $parts =
        parse_url(
            $link
        );


    if (
        $parts === false
        ||
        isset(
            $parts['scheme']
        )
        ||
        isset(
            $parts['host']
        )
    ) {

        return null;
    }


    $allowedPages = [

        'my_bookings.php',
        'messages.php',
        'settings.php',
        'movies.php',
        'showtimes.php'

    ];


    $path =
        (string) (
            $parts['path']
            ?? ''
        );


    return
        in_array(
            $path,
            $allowedPages,
            true
        )
            ? $link
            : null;
}


/* =========================================================
   CSRF TOKEN
========================================================= */

if (
    empty(
        $_SESSION[
            'notification_csrf_token'
        ]
    )
) {

    $_SESSION[
        'notification_csrf_token'
    ] =
        bin2hex(
            random_bytes(32)
        );
}


$csrfToken =
    (string)
    $_SESSION[
        'notification_csrf_token'
    ];


/* =========================================================
   NOTIFICATION ACTIONS
========================================================= */

if (
    $_SERVER[
        'REQUEST_METHOD'
    ] === 'POST'
) {

    $postedToken =
        (string) (
            $_POST[
                'csrf_token'
            ]
            ?? ''
        );


    $action =
        trim(
            (string) (
                $_POST[
                    'action'
                ]
                ?? ''
            )
        );


    if (
        $postedToken === ''
        ||
        !hash_equals(
            $csrfToken,
            $postedToken
        )
    ) {

        $_SESSION[
            'notification_flash'
        ] = [

            'type' =>
                'danger',

            'message' =>
                'Your session expired. Refresh the page and try again.'

        ];


    } else {

        try {

            /* =============================================
               MARK ONE AS READ
            ============================================== */

            if (
                $action ===
                'mark_read'
            ) {

                $notificationId =
                    (int) (
                        $_POST[
                            'notification_id'
                        ]
                        ?? 0
                    );


                if (
                    $notificationId > 0
                ) {

                    $stmt =
                        $pdo->prepare(
                            "
                            UPDATE notifications

                            SET is_read = 1

                            WHERE notification_id = ?

                            AND customer_id = ?
                            "
                        );


                    $stmt->execute([

                        $notificationId,
                        $customerId

                    ]);
                }


            /* =============================================
               MARK ALL AS READ
            ============================================== */

            } elseif (
                $action ===
                'mark_all_read'
            ) {

                $stmt =
                    $pdo->prepare(
                        "
                        UPDATE notifications

                        SET is_read = 1

                        WHERE customer_id = ?

                        AND is_read = 0
                        "
                    );


                $stmt->execute([
                    $customerId
                ]);


                $_SESSION[
                    'notification_flash'
                ] = [

                    'type' =>
                        'success',

                    'message' =>
                        'All notifications were marked as read.'

                ];


            /* =============================================
               DELETE
            ============================================== */

            } elseif (
                $action ===
                'delete'
            ) {

                $notificationId =
                    (int) (
                        $_POST[
                            'notification_id'
                        ]
                        ?? 0
                    );


                if (
                    $notificationId > 0
                ) {

                    $stmt =
                        $pdo->prepare(
                            "
                            DELETE FROM notifications

                            WHERE notification_id = ?

                            AND customer_id = ?
                            "
                        );


                    $stmt->execute([

                        $notificationId,
                        $customerId

                    ]);
                }
            }


        } catch (Throwable $e) {

            $_SESSION[
                'notification_flash'
            ] = [

                'type' =>
                    'danger',

                'message' =>
                    'Unable to update notifications.'

            ];
        }
    }


    $_SESSION[
        'notification_csrf_token'
    ] =
        bin2hex(
            random_bytes(32)
        );


    header(
        'Location: notifications.php'
    );


    exit;
}


/* =========================================================
   FLASH
========================================================= */

$flash =
    $_SESSION[
        'notification_flash'
    ]
    ?? null;


unset(
    $_SESSION[
        'notification_flash'
    ]
);


/* =========================================================
   LOAD NOTIFICATIONS
========================================================= */

$notifications = [];

$loadError = '';


try {

    $stmt =
        $pdo->prepare(
            "
            SELECT

                notification_id,
                notification_type,
                title,
                message,
                link,
                is_read,
                created_at

            FROM notifications

            WHERE customer_id = ?

            ORDER BY
                created_at DESC,
                notification_id DESC
            "
        );


    $stmt->execute([
        $customerId
    ]);


    $notifications =
        $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );


} catch (Throwable $e) {

    $loadError =
        'Unable to load notifications. Please try again.';
}


/* =========================================================
   COUNTS
========================================================= */

$totalNotifications =
    count(
        $notifications
    );


$unreadNotifications =
    0;


foreach (
    $notifications
    as $notification
) {

    if (
        (int) (
            $notification[
                'is_read'
            ]
            ?? 0
        )
        === 0
    ) {

        $unreadNotifications++;
    }
}


/* =========================================================
   HEADER
========================================================= */

include 'includes/header.php';

include 'includes/navbar.php';

?>


<main
    class="
        bg-body
        min-vh-100
    "
>


    <!-- =====================================================
         PAGE HEADER
    ====================================================== -->

    <section
        class="
            bg-body-tertiary
            border-bottom
            border-secondary-subtle
        "
    >

        <div
            class="
                container
                py-5
            "
        >

            <div
                class="
                    d-flex
                    flex-column
                    flex-lg-row
                    justify-content-between
                    align-items-lg-end
                    gap-3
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

                        CineBook Updates

                    </div>


                    <h1
                        class="
                            display-5
                            fw-bold
                            mb-2
                        "
                    >

                        Notifications

                    </h1>


                    <p
                        class="
                            text-body-secondary
                            mb-0
                        "
                    >

                        View booking,
                        payment,
                        showtime and
                        support updates.

                    </p>

                </div>



                <?php if (
                    $unreadNotifications
                    > 0
                ): ?>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= notificationEscape(
                                $csrfToken
                            ) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="mark_all_read"
                        >


                        <button
                            type="submit"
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
                                    fa-check-double
                                    me-2
                                "
                            ></i>

                            Mark All Read

                        </button>

                    </form>

                <?php endif; ?>

            </div>

        </div>

    </section>



    <!-- =====================================================
         CONTENT
    ====================================================== -->

    <section class="py-4">

        <div class="container">


            <!-- FLASH -->

            <?php if (
                is_array($flash)
                &&
                !empty(
                    $flash['message']
                )
            ): ?>


                <?php

                $flashType =
                    (string) (
                        $flash['type']
                        ?? 'info'
                    );


                if (
                    !in_array(
                        $flashType,
                        [
                            'success',
                            'danger',
                            'warning',
                            'info'
                        ],
                        true
                    )
                ) {

                    $flashType =
                        'info';
                }

                ?>


                <div
                    class="
                        alert
                        alert-<?= notificationEscape(
                            $flashType
                        ) ?>
                        rounded-4
                    "
                >

                    <?= notificationEscape(
                        $flash['message']
                    ) ?>

                </div>

            <?php endif; ?>



            <!-- =================================================
                 SUMMARY
            ================================================== -->

            <div
                class="
                    row
                    g-3
                    mb-4
                "
            >

                <div class="col-md-6">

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

                        <div class="card-body p-4">

                            <div
                                class="
                                    small
                                    text-body-secondary
                                "
                            >

                                Total Notifications

                            </div>


                            <div
                                class="
                                    h2
                                    fw-bold
                                    mb-0
                                "
                            >

                                <?= $totalNotifications ?>

                            </div>

                        </div>

                    </div>

                </div>



                <div class="col-md-6">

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

                        <div class="card-body p-4">

                            <div
                                class="
                                    small
                                    text-body-secondary
                                "
                            >

                                Unread

                            </div>


                            <div
                                class="
                                    h2
                                    fw-bold
                                    text-warning
                                    mb-0
                                "
                            >

                                <?= $unreadNotifications ?>

                            </div>

                        </div>

                    </div>

                </div>

            </div>



            <!-- =================================================
                 ERROR
            ================================================== -->

            <?php if (
                $loadError !== ''
            ): ?>

                <div
                    class="
                        alert
                        alert-danger
                        rounded-4
                    "
                >

                    <?= notificationEscape(
                        $loadError
                    ) ?>

                </div>



            <!-- =================================================
                 EMPTY
            ================================================== -->

            <?php elseif (
                !$notifications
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

                        <div
                            class="
                                bg-warning-subtle
                                text-warning-emphasis
                                rounded-circle
                                d-inline-flex
                                align-items-center
                                justify-content-center
                                mb-3
                            "

                            style="
                                width:72px;
                                height:72px;
                            "
                        >

                            <i
                                class="
                                    fa-regular
                                    fa-bell
                                    fa-2x
                                "
                            ></i>

                        </div>


                        <h2
                            class="
                                h4
                                fw-bold
                            "
                        >

                            No Notifications Yet

                        </h2>


                        <p
                            class="
                                text-body-secondary
                                mb-0
                            "
                        >

                            Booking,
                            payment and support
                            updates will appear here.

                        </p>

                    </div>

                </div>



            <!-- =================================================
                 LIST
            ================================================== -->

            <?php else: ?>

                <div
                    class="
                        d-flex
                        flex-column
                        gap-3
                    "
                >


                    <?php foreach (
                        $notifications
                        as $notification
                    ): ?>


                        <?php

                        $notificationId =
                            (int) (
                                $notification[
                                    'notification_id'
                                ]
                                ?? 0
                            );


                        $type =
                            (string) (
                                $notification[
                                    'notification_type'
                                ]
                                ?? 'system'
                            );


                        $isRead =
                            (int) (
                                $notification[
                                    'is_read'
                                ]
                                ?? 0
                            )
                            ===
                            1;


                        $icon =
                            cinebookNotificationIcon(
                                $type
                            );


                        $safeLink =
                            notificationSafeLink(
                                $notification[
                                    'link'
                                ]
                                ?? null
                            );


                        $timestamp =
                            strtotime(
                                (string) (
                                    $notification[
                                        'created_at'
                                    ]
                                    ?? ''
                                )
                            );

                        ?>


                        <article
                            class="
                                card
                                rounded-4
                                shadow-sm

                                <?= $isRead
                                    ? 'border border-secondary-subtle'
                                    : 'border border-warning'
                                ?>
                            "
                        >

                            <div class="card-body p-4">

                                <div
                                    class="
                                        d-flex
                                        gap-3
                                    "
                                >


                                    <!-- ICON -->

                                    <div
                                        class="
                                            bg-warning-subtle
                                            text-warning-emphasis
                                            rounded-circle
                                            d-flex
                                            align-items-center
                                            justify-content-center
                                            flex-shrink-0
                                        "

                                        style="
                                            width:50px;
                                            height:50px;
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                <?= notificationEscape(
                                                    $icon
                                                ) ?>
                                            "
                                        ></i>

                                    </div>



                                    <div class="flex-grow-1">


                                        <!-- TOP -->

                                        <div
                                            class="
                                                d-flex
                                                flex-column
                                                flex-md-row
                                                justify-content-between
                                                gap-2
                                                mb-2
                                            "
                                        >

                                            <div>

                                                <div
                                                    class="
                                                        d-flex
                                                        flex-wrap
                                                        align-items-center
                                                        gap-2
                                                        mb-1
                                                    "
                                                >

                                                    <h2
                                                        class="
                                                            h5
                                                            fw-bold
                                                            mb-0
                                                        "
                                                    >

                                                        <?= notificationEscape(
                                                            $notification[
                                                                'title'
                                                            ]
                                                            ?? ''
                                                        ) ?>

                                                    </h2>


                                                    <?php if (
                                                        !$isRead
                                                    ): ?>

                                                        <span
                                                            class="
                                                                badge
                                                                text-bg-warning
                                                                rounded-pill
                                                            "
                                                        >

                                                            Unread

                                                        </span>

                                                    <?php endif; ?>

                                                </div>


                                                <div
                                                    class="
                                                        small
                                                        text-body-secondary
                                                        text-capitalize
                                                    "
                                                >

                                                    <?= notificationEscape(
                                                        $type
                                                    ) ?>

                                                </div>

                                            </div>


                                            <div
                                                class="
                                                    small
                                                    text-body-secondary
                                                "
                                            >

                                                <?= $timestamp
                                                    ?
                                                    notificationEscape(
                                                        date(
                                                            'M j, Y · g:i A',
                                                            $timestamp
                                                        )
                                                    )
                                                    :
                                                    ''
                                                ?>

                                            </div>

                                        </div>



                                        <!-- MESSAGE -->

                                        <p
                                            class="
                                                text-body-secondary
                                                mb-3
                                            "
                                        >

                                            <?= notificationEscape(
                                                $notification[
                                                    'message'
                                                ]
                                                ?? ''
                                            ) ?>

                                        </p>



                                        <!-- ACTIONS -->

                                        <div
                                            class="
                                                d-flex
                                                flex-wrap
                                                gap-2
                                            "
                                        >


                                            <!-- VIEW DETAILS -->

                                            <?php if (
                                                $safeLink
                                                !== null
                                            ): ?>

                                                <a
                                                    href="<?= notificationEscape(
                                                        $safeLink
                                                    ) ?>"

                                                    class="
                                                        btn
                                                        btn-sm
                                                        btn-warning
                                                        fw-semibold
                                                    "
                                                >

                                                    View Details

                                                </a>

                                            <?php endif; ?>



                                            <!-- MARK READ -->

                                            <?php if (
                                                !$isRead
                                            ): ?>

                                                <form method="POST">

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?= notificationEscape(
                                                            $csrfToken
                                                        ) ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="notification_id"
                                                        value="<?= $notificationId ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="action"
                                                        value="mark_read"
                                                    >


                                                    <button
                                                        type="submit"
                                                        class="
                                                            btn
                                                            btn-sm
                                                            btn-outline-secondary
                                                        "
                                                    >

                                                        Mark Read

                                                    </button>

                                                </form>

                                            <?php endif; ?>



                                            <!-- DELETE -->

                                            <form
                                                method="POST"

                                                onsubmit="
                                                    return confirm(
                                                        'Delete this notification?'
                                                    );
                                                "
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= notificationEscape(
                                                        $csrfToken
                                                    ) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="notification_id"
                                                    value="<?= $notificationId ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="delete"
                                                >


                                                <button
                                                    type="submit"
                                                    class="
                                                        btn
                                                        btn-sm
                                                        btn-outline-danger
                                                    "
                                                >

                                                    Delete

                                                </button>

                                            </form>

                                        </div>

                                    </div>

                                </div>

                            </div>

                        </article>


                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    </section>

</main>


<?php

include 'includes/footer.php';

?>