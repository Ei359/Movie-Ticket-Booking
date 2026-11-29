<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/notification_helper.php';


/* =========================================================
   CURRENT PAGE
========================================================= */

$currentPage =
    basename(
        $_SERVER['PHP_SELF']
    );


/* =========================================================
   LOGIN STATUS
========================================================= */

$isLoggedIn =
    !empty(
        $_SESSION['customer_id']
    );


$customerName =
    trim(
        (string) (
            $_SESSION['customer_name']
            ?? 'Account'
        )
    );


if ($customerName === '') {
    $customerName = 'Account';
}


/* =========================================================
   PAGE STATES
========================================================= */

$isHome =
    $currentPage ===
    'index.php';


$isMovies =
    in_array(
        $currentPage,
        [
            'movies.php',
            'movie_details.php'
        ],
        true
    );


$isShowtimes =
    in_array(
        $currentPage,
        [
            'showtimes.php',
            'booking.php',
            'select_seats.php',
            'checkout.php',
            'payment.php'
        ],
        true
    );


$isAbout =
    $currentPage ===
    'about.php';


$isContact =
    $currentPage ===
    'contact.php';


$isMessages =
    $currentPage ===
    'messages.php';


$isNotifications =
    $currentPage ===
    'notifications.php';


$isLogin =
    $currentPage ===
    'login.php';


$isRegister =
    $currentPage ===
    'register.php';


$isSettings =
    $currentPage ===
    'settings.php';


$isMyBookings =
    $currentPage ===
    'my_bookings.php';


$isAccountArea =
    $isSettings
    ||
    $isMyBookings
    ||
    $isMessages
    ||
    $isNotifications;


/* =========================================================
   UNREAD NOTIFICATIONS
========================================================= */

$navbarUnreadNotifications = 0;

if ($isLoggedIn) {
    $navbarUnreadNotifications =
        cinebookUnreadNotificationCount(
            $pdo,
            (int) $_SESSION['customer_id']
        );
}


/* =========================================================
   THEME
========================================================= */

$sessionTheme =
    isset(
        $_SESSION['customer_theme']
    )
        ? (string)
          $_SESSION['customer_theme']
        : '';


/* =========================================================
   NAV LINKS
========================================================= */

$mainLinks = [

    [
        'index.php',
        'Home',
        $isHome
    ],

    [
        'movies.php',
        'Movies',
        $isMovies
    ],

    [
        'showtimes.php',
        'Showtimes',
        $isShowtimes
    ],

    [
        'about.php',
        'About',
        $isAbout
    ],

    [
        'contact.php',
        'Contact',
        $isContact
    ]

];

?>


<!-- =========================================================
     NAVBAR STYLE
========================================================= -->

<style>

    /* =====================================================
       NAVBAR
    ====================================================== */

    .cinebook-navbar {
        transition:
            background-color 0.2s ease,
            border-color 0.2s ease;
    }


    /* =====================================================
       BRAND
    ====================================================== */

    .cinebook-brand-logo {
        transition:
            transform 0.25s ease;
    }


    .cinebook-brand:hover .cinebook-brand-logo {
        transform:
            rotate(-4deg)
            scale(1.05);
    }


    /* =====================================================
       MAIN NAVIGATION
    ====================================================== */

    .cinebook-nav-link {
        position: relative;

        transition:
            color 0.2s ease;
    }


    .cinebook-nav-link::after {

        content: "";

        position: absolute;

        left: 50%;

        bottom: 3px;

        width: 0;

        height: 2px;

        background:
            var(--bs-warning);

        border-radius: 999px;

        transform:
            translateX(-50%);

        transition:
            width 0.22s ease;
    }


    .cinebook-nav-link:hover {

        color:
            var(--bs-warning)
            !important;
    }


    .cinebook-nav-link:hover::after,
    .cinebook-nav-link.is-active::after {

        width:
            calc(
                100% - 1.5rem
            );
    }


    /* =====================================================
       LOGIN BUTTON
    ====================================================== */

    .cinebook-login-btn {

        border:
            1px solid
            var(--bs-border-color);

        background:
            transparent;

        color:
            var(--bs-body-color);

        transition:
            background-color 0.2s ease,
            color 0.2s ease,
            border-color 0.2s ease,
            transform 0.2s ease;
    }


    .cinebook-login-btn:hover {

        background:
            var(--bs-warning-bg-subtle);

        border-color:
            var(--bs-warning);

        color:
            var(--bs-warning-text-emphasis);

        transform:
            translateY(-2px);
    }


    .cinebook-login-btn.is-active {

        background:
            var(--bs-warning);

        border-color:
            var(--bs-warning);

        color:
            #212529;

        box-shadow:
            0 0 0 0.15rem
            rgba(
                255,
                193,
                7,
                0.15
            );
    }


    .cinebook-login-btn.is-active:hover {

        background:
            var(--bs-warning);

        color:
            #212529;

        transform:
            translateY(-1px);
    }


    /* =====================================================
       REGISTER BUTTON
    ====================================================== */

    .cinebook-register-btn {

        border:
            1px solid
            var(--bs-warning);

        background:
            transparent;

        color:
            var(--bs-body-color);

        transition:
            background-color 0.2s ease,
            color 0.2s ease,
            border-color 0.2s ease,
            transform 0.2s ease;
    }


    .cinebook-register-btn:hover {

        background:
            var(--bs-warning);

        border-color:
            var(--bs-warning);

        color:
            #212529;

        transform:
            translateY(-2px);
    }


    .cinebook-register-btn.is-active {

        background:
            var(--bs-warning);

        border-color:
            var(--bs-warning);

        color:
            #212529;

        box-shadow:
            0 0 0 0.15rem
            rgba(
                255,
                193,
                7,
                0.15
            );
    }


    .cinebook-register-btn.is-active:hover {

        background:
            var(--bs-warning);

        color:
            #212529;

        transform:
            translateY(-1px);
    }


    /* =====================================================
       ACTIVE DOT
    ====================================================== */

    .cinebook-active-dot {

        width:
            6px;

        height:
            6px;

        background:
            #212529;

        border-radius:
            50%;

        display:
            inline-block;

        vertical-align:
            middle;
    }


    /* =====================================================
       ACCOUNT BUTTON
    ====================================================== */

    .cinebook-account-btn {

        transition:
            background-color 0.2s ease,
            border-color 0.2s ease,
            transform 0.2s ease;
    }


    .cinebook-account-btn:hover {

        background:
            var(--bs-tertiary-bg)
            !important;

        border-color:
            var(--bs-warning)
            !important;

        transform:
            translateY(-1px);
    }


    .cinebook-account-btn.is-active {

        background:
            var(--bs-warning-bg-subtle)
            !important;

        border-color:
            var(--bs-warning)
            !important;
    }


    /* =====================================================
       ACCOUNT DROPDOWN
    ====================================================== */

    .cinebook-dropdown-item {

        transition:
            background-color 0.15s ease,
            color 0.15s ease,
            transform 0.15s ease;
    }


    .cinebook-dropdown-item:hover {

        background:
            var(--bs-warning-bg-subtle);

        color:
            var(--bs-warning-text-emphasis);

        transform:
            translateX(2px);
    }


    /* =====================================================
       MOBILE
    ====================================================== */

    @media (max-width: 991.98px) {

        .cinebook-nav-link::after {
            display: none;
        }


        .cinebook-nav-link {

            border-radius:
                0.75rem;

            padding:
                0.75rem
                1rem
                !important;
        }


        .cinebook-nav-link:hover,
        .cinebook-nav-link.is-active {

            background:
                var(--bs-warning-bg-subtle);
        }


        .cinebook-login-btn,
        .cinebook-register-btn,
        .cinebook-account-btn {

            width:
                100%;
        }


        .cinebook-account-btn {

            justify-content:
                space-between
                !important;
        }


        /* =================================================
           FIX MOBILE ACCOUNT DROPDOWN
        ================================================== */

        .cinebook-account-btn + .dropdown-menu {

            position:
                static !important;

            transform:
                none !important;

            width:
                100% !important;

            min-width:
                0 !important;

            margin-top:
                0.5rem !important;

            margin-bottom:
                0.5rem !important;

            box-shadow:
                none !important;

            border-radius:
                0.75rem !important;
        }


        /* Make dropdown items comfortable to tap */

        .cinebook-account-btn + .dropdown-menu
        .cinebook-dropdown-item {

            padding-top:
                0.75rem !important;

            padding-bottom:
                0.75rem !important;
        }


        /* Keep the profile section visible */

        .cinebook-account-btn + .dropdown-menu
        .dropdown-item {

            white-space:
                normal;
        }

    }


    /* =====================================================
       VERY SMALL MOBILE SCREENS
    ====================================================== */

    @media (max-width: 575.98px) {

        .cinebook-account-btn {

            width:
                100% !important;
        }


        .cinebook-account-btn + .dropdown-menu {

            width:
                100% !important;

            min-width:
                0 !important;
        }

    }

</style>


<!-- =========================================================
     GLOBAL THEME
========================================================= -->

<script>

(function () {

    const sessionTheme =
        <?= json_encode(
            $sessionTheme
        ) ?>;


    const allowedThemes = [
        'system',
        'light',
        'dark'
    ];


    if (
        allowedThemes.indexOf(
            sessionTheme
        )
        !== -1
    ) {

        localStorage.setItem(
            'cinebook_theme',
            sessionTheme
        );
    }


    function getSystemTheme() {

        if (
            window.matchMedia
            &&
            window.matchMedia(
                '(prefers-color-scheme: dark)'
            ).matches
        ) {

            return 'dark';
        }


        return 'light';
    }


    function resolveTheme(
        preference
    ) {

        if (
            preference === 'light'
            ||
            preference === 'dark'
        ) {

            return preference;
        }


        return getSystemTheme();
    }


    function applyTheme() {

        const preference =
            localStorage.getItem(
                'cinebook_theme'
            )
            ||
            'system';


        document
            .documentElement
            .setAttribute(
                'data-bs-theme',
                resolveTheme(
                    preference
                )
            );
    }


    applyTheme();


    if (window.matchMedia) {

        const media =
            window.matchMedia(
                '(prefers-color-scheme: dark)'
            );


        const updateTheme =
            function () {

                const preference =
                    localStorage.getItem(
                        'cinebook_theme'
                    )
                    ||
                    'system';


                if (
                    preference ===
                    'system'
                ) {

                    applyTheme();
                }

            };


        if (
            typeof
            media.addEventListener
            ===
            'function'
        ) {

            media.addEventListener(
                'change',
                updateTheme
            );


        } else if (
            typeof
            media.addListener
            ===
            'function'
        ) {

            media.addListener(
                updateTheme
            );
        }
    }

})();

</script>


<!-- =========================================================
     NAVBAR
========================================================= -->

<nav
    class="
        navbar
        navbar-expand-lg
        bg-body
        border-bottom
        border-secondary-subtle
        sticky-top
        cinebook-navbar
    "
>

    <div
        class="
            container
            py-2
        "
    >


        <!-- =================================================
             BRAND
        ================================================== -->

        <a
            href="index.php"

            class="
                navbar-brand
                cinebook-brand
                d-flex
                align-items-center
                gap-2
                me-lg-4
            "
        >

            <div
                class="
                    cinebook-brand-logo
                    rounded-3
                    overflow-hidden
                    flex-shrink-0
                "

                style="
                    width:42px;
                    height:42px;
                "
            >

                <img
                    src="uploads/images/logo.jpg"

                    alt="CineBook"

                    width="42"

                    height="42"

                    class="
                        w-100
                        h-100
                        object-fit-cover
                    "
                >

            </div>


            <div>

                <div
                    class="
                        fs-5
                        fw-bold
                        lh-1
                        text-body
                    "
                >

                    Cine<span class="text-warning">Book</span>

                </div>


                <small
                    class="
                        text-body-secondary
                        d-none
                        d-xl-block
                    "

                    style="
                        font-size:11px;
                    "
                >

                    Your movie night starts here

                </small>

            </div>

        </a>


        <!-- =================================================
             MOBILE TOGGLE
        ================================================== -->

        <button
            class="
                navbar-toggler
                border
                border-secondary-subtle
                rounded-3
                shadow-none
                p-2
            "

            type="button"

            data-bs-toggle="collapse"

            data-bs-target="#navbarMenu"

            aria-controls="navbarMenu"

            aria-expanded="false"

            aria-label="Toggle navigation"
        >

            <span
                class="
                    navbar-toggler-icon
                "
            ></span>

        </button>


        <!-- =================================================
             MENU
        ================================================== -->

        <div
            class="
                collapse
                navbar-collapse
            "

            id="navbarMenu"
        >


            <!-- =================================================
                 MAIN NAVIGATION

                 Keep existing hover style.
            ================================================== -->

            <ul
                class="
                    navbar-nav
                    mx-lg-auto
                    align-items-lg-center
                    gap-lg-1
                    py-3
                    py-lg-0
                "
            >

                <?php foreach (
                    $mainLinks
                    as
                    $link
                ):

                    $href =
                        $link[0];

                    $label =
                        $link[1];

                    $active =
                        $link[2];

                ?>

                    <li class="nav-item">

                        <a
                            href="<?= htmlspecialchars(
                                $href,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"

                            class="
                                nav-link
                                cinebook-nav-link
                                px-lg-3
                                py-lg-3
                                fw-medium

                                <?= $active
                                    ? 'text-warning is-active'
                                    : 'text-body-secondary'
                                ?>
                            "

                            <?= $active
                                ? 'aria-current="page"'
                                : ''
                            ?>
                        >

                            <?= htmlspecialchars(
                                $label,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </a>

                    </li>

                <?php endforeach; ?>

            </ul>


            <hr
                class="
                    d-lg-none
                    border-secondary-subtle
                    my-2
                "
            >


            <!-- =================================================
                 RIGHT AREA
            ================================================== -->

            <div
                class="
                    d-grid
                    d-lg-flex
                    align-items-lg-center
                    gap-2
                    pb-3
                    pb-lg-0
                "
            >


                <!-- =================================================
                     GUEST

                     No extra Get Tickets button.
                ================================================== -->

                <?php if (
                    !$isLoggedIn
                ): ?>


                    <!-- LOGIN -->

                    <a
                        href="login.php"

                        class="
                            btn
                            cinebook-login-btn
                            rounded-3
                            px-3
                            py-2
                            fw-semibold

                            <?= $isLogin
                                ? 'is-active'
                                : ''
                            ?>
                        "

                        <?= $isLogin
                            ? 'aria-current="page"'
                            : ''
                        ?>
                    >

                        <i
                            class="
                                fa-regular
                                fa-user
                                me-2
                            "
                        ></i>


                        Login


                        <?php if (
                            $isLogin
                        ): ?>

                            <span
                                class="
                                    cinebook-active-dot
                                    ms-2
                                "
                            ></span>

                        <?php endif; ?>

                    </a>


                    <!-- REGISTER -->

                    <a
                        href="register.php"

                        class="
                            btn
                            cinebook-register-btn
                            rounded-3
                            px-3
                            py-2
                            fw-semibold

                            <?= $isRegister
                                ? 'is-active'
                                : ''
                            ?>
                        "

                        <?= $isRegister
                            ? 'aria-current="page"'
                            : ''
                        ?>
                    >

                        <i
                            class="
                                fa-solid
                                fa-user-plus
                                me-2
                            "
                        ></i>


                        Register


                        <?php if (
                            $isRegister
                        ): ?>

                            <span
                                class="
                                    cinebook-active-dot
                                    ms-2
                                "
                            ></span>

                        <?php endif; ?>

                    </a>


                <!-- =================================================
                     LOGGED IN ACCOUNT
                ================================================== -->

                <?php else: ?>


                    <!-- NOTIFICATION BELL -->

                    <a
                        href="notifications.php"
                        class="
                            btn
                            bg-body
                            border
                            border-secondary-subtle
                            rounded-3
                            position-relative
                            d-flex
                            align-items-center
                            justify-content-center
                            <?= $isNotifications
                                ? 'border-warning'
                                : ''
                            ?>
                        "
                        style="width:42px;height:42px;"
                        title="Notifications"
                        aria-label="Notifications"
                    >
                        <i
                            class="
                                fa-regular
                                fa-bell
                                <?= $isNotifications
                                    ? 'text-warning'
                                    : 'text-body'
                                ?>
                            "
                        ></i>

                        <?php if ($navbarUnreadNotifications > 0): ?>
                            <span
                                class="
                                    position-absolute
                                    top-0
                                    start-100
                                    translate-middle
                                    badge
                                    rounded-pill
                                    bg-danger
                                "
                            >
                                <?= $navbarUnreadNotifications > 9
                                    ? '9+'
                                    : $navbarUnreadNotifications
                                ?>

                                <span class="visually-hidden">
                                    unread notifications
                                </span>
                            </span>
                        <?php endif; ?>
                    </a>


                    <div class="dropdown">


                        <!-- ACCOUNT BUTTON -->

                        <button
                            class="
                                btn
                                cinebook-account-btn
                                bg-body
                                border
                                border-secondary-subtle
                                rounded-3
                                px-2
                                py-2
                                d-flex
                                align-items-center
                                justify-content-center
                                gap-2

                                <?= $isAccountArea
                                    ? 'is-active'
                                    : ''
                                ?>
                            "

                            type="button"

                            id="accountDropdown"

                            data-bs-toggle="dropdown"

                            aria-expanded="false"
                        >

                            <!-- USER ICON -->

                            <span
                                class="
                                    bg-warning-subtle
                                    text-warning-emphasis
                                    rounded-circle
                                    d-inline-flex
                                    align-items-center
                                    justify-content-center
                                    flex-shrink-0
                                "

                                style="
                                    width:32px;
                                    height:32px;
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-user
                                        small
                                    "
                                ></i>

                            </span>


                            <!-- USERNAME -->

                            <span
                                class="
                                    fw-semibold
                                    text-body
                                    text-truncate
                                "

                                style="
                                    max-width:120px;
                                "
                            >

                                <?= htmlspecialchars(
                                    $customerName,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </span>


                            <i
                                class="
                                    fa-solid
                                    fa-angle-down
                                    small
                                    text-body-secondary
                                    me-1
                                "
                            ></i>

                        </button>


                        <!-- =========================================
                             ACCOUNT DROPDOWN
                        ========================================== -->

                        <ul
                            class="
                                dropdown-menu
                                dropdown-menu-end
                                border
                                border-secondary-subtle
                                rounded-4
                                shadow
                                p-2
                                mt-2
                            "

                            aria-labelledby="accountDropdown"

                            style="
                                min-width:270px;
                            "
                        >


                            <!-- PROFILE INFO -->

                            <li>

                                <div
                                    class="
                                        d-flex
                                        align-items-center
                                        gap-3
                                        px-3
                                        py-3
                                    "
                                >

                                    <span
                                        class="
                                            bg-warning
                                            text-dark
                                            rounded-circle
                                            d-inline-flex
                                            align-items-center
                                            justify-content-center
                                            flex-shrink-0
                                        "

                                        style="
                                            width:42px;
                                            height:42px;
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-user
                                            "
                                        ></i>

                                    </span>


                                    <div
                                        class="
                                            overflow-hidden
                                        "
                                    >

                                        <small
                                            class="
                                                text-body-secondary
                                                d-block
                                            "
                                        >

                                            Signed in as

                                        </small>


                                        <div
                                            class="
                                                fw-bold
                                                text-body
                                                text-truncate
                                            "
                                        >

                                            <?= htmlspecialchars(
                                                $customerName,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </div>

                                    </div>

                                </div>

                            </li>


                            <li>

                                <hr
                                    class="
                                        dropdown-divider
                                        my-1
                                    "
                                >

                            </li>


                            <!-- SETTINGS -->

                            <li>

                                <a
                                    href="settings.php"

                                    class="
                                        dropdown-item
                                        cinebook-dropdown-item
                                        rounded-3
                                        px-3
                                        py-2

                                        <?= $isSettings
                                            ? 'bg-warning-subtle text-warning-emphasis fw-semibold'
                                            : ''
                                        ?>
                                    "

                                    <?= $isSettings
                                        ? 'aria-current="page"'
                                        : ''
                                    ?>
                                >

                                    <span
                                        class="
                                            d-inline-flex
                                            align-items-center
                                            justify-content-center
                                            me-3
                                        "

                                        style="
                                            width:20px;
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-gear
                                                text-warning
                                            "
                                        ></i>

                                    </span>

                                    Account Settings

                                </a>

                            </li>


                            <!-- MY BOOKINGS -->

                            <li>

                                <a
                                    href="my_bookings.php"

                                    class="
                                        dropdown-item
                                        cinebook-dropdown-item
                                        rounded-3
                                        px-3
                                        py-2

                                        <?= $isMyBookings
                                            ? 'bg-warning-subtle text-warning-emphasis fw-semibold'
                                            : ''
                                        ?>
                                    "

                                    <?= $isMyBookings
                                        ? 'aria-current="page"'
                                        : ''
                                    ?>
                                >

                                    <span
                                        class="
                                            d-inline-flex
                                            align-items-center
                                            justify-content-center
                                            me-3
                                        "

                                        style="
                                            width:20px;
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-ticket
                                                text-warning
                                            "
                                        ></i>

                                    </span>

                                    My Bookings

                                </a>

                            </li>


                            <!-- NOTIFICATIONS -->

                            <li>

                                <a
                                    href="notifications.php"

                                    class="
                                        dropdown-item
                                        cinebook-dropdown-item
                                        rounded-3
                                        px-3
                                        py-2

                                        <?= $isNotifications
                                            ? 'bg-warning-subtle text-warning-emphasis fw-semibold'
                                            : ''
                                        ?>
                                    "

                                    <?= $isNotifications
                                        ? 'aria-current="page"'
                                        : ''
                                    ?>
                                >

                                    <span
                                        class="
                                            d-inline-flex
                                            align-items-center
                                            justify-content-center
                                            me-3
                                        "
                                        style="width:20px;"
                                    >
                                        <i
                                            class="
                                                fa-regular
                                                fa-bell
                                                text-warning
                                            "
                                        ></i>
                                    </span>

                                    Notifications

                                    <?php if ($navbarUnreadNotifications > 0): ?>
                                        <span
                                            class="
                                                badge
                                                text-bg-danger
                                                rounded-pill
                                                float-end
                                                mt-1
                                            "
                                        >
                                            <?= $navbarUnreadNotifications > 9
                                                ? '9+'
                                                : $navbarUnreadNotifications
                                            ?>
                                        </span>
                                    <?php endif; ?>

                                </a>

                            </li>


                            <!-- MESSAGES -->

                            <li>

                                <a
                                    href="messages.php"

                                    class="
                                        dropdown-item
                                        cinebook-dropdown-item
                                        rounded-3
                                        px-3
                                        py-2

                                        <?= $isMessages
                                            ? 'bg-warning-subtle text-warning-emphasis fw-semibold'
                                            : ''
                                        ?>
                                    "

                                    <?= $isMessages
                                        ? 'aria-current="page"'
                                        : ''
                                    ?>
                                >

                                    <span
                                        class="
                                            d-inline-flex
                                            align-items-center
                                            justify-content-center
                                            me-3
                                        "

                                        style="
                                            width:20px;
                                        "
                                    >

                                        <i
                                            class="
                                                fa-regular
                                                fa-message
                                                text-warning
                                            "
                                        ></i>

                                    </span>

                                    Messages

                                </a>

                            </li>


                            <li>

                                <hr
                                    class="
                                        dropdown-divider
                                        my-1
                                    "
                                >

                            </li>


                            <!-- SIGN OUT -->

                            <li>

                                <a
                                    href="logout.php"

                                    class="
                                        dropdown-item
                                        cinebook-dropdown-item
                                        rounded-3
                                        px-3
                                        py-2
                                        text-danger
                                    "
                                >

                                    <span
                                        class="
                                            d-inline-flex
                                            align-items-center
                                            justify-content-center
                                            me-3
                                        "

                                        style="
                                            width:20px;
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-right-from-bracket
                                            "
                                        ></i>

                                    </span>

                                    Sign Out

                                </a>

                            </li>

                        </ul>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

</nav>