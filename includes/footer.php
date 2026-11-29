<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   CURRENT PAGE
========================================================= */

$footerCurrentPage =
    basename(
        $_SERVER['PHP_SELF']
        ?? ''
    );


/* =========================================================
   LOGIN STATUS
========================================================= */

$footerIsLoggedIn =
    !empty(
        $_SESSION['customer_id']
    );


$footerCustomerName =
    trim(
        (string) (
            $_SESSION['customer_name']
            ?? 'Customer'
        )
    );


if ($footerCustomerName === '') {

    $footerCustomerName =
        'Customer';
}


/* =========================================================
   ESCAPE
========================================================= */

if (
    !function_exists(
        'footerEscape'
    )
) {

    function footerEscape(
        $value
    ) {

        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}


/* =========================================================
   ACTIVE ACCOUNT PAGES
========================================================= */

$footerIsSettings =
    $footerCurrentPage ===
    'settings.php';


$footerIsBookings =
    $footerCurrentPage ===
    'my_bookings.php';


$footerIsMessages =
    $footerCurrentPage ===
    'messages.php';


$footerIsLogin =
    $footerCurrentPage ===
    'login.php';


$footerIsRegister =
    $footerCurrentPage ===
    'register.php';

?>


<!-- =========================================================
     CINEBOOK FOOTER
========================================================= -->

<footer
    class="
        text-white
        mt-5
        border-top
        border-warning
    "

    style="
        background-color:#211612;
    "
>


    <!-- =====================================================
         MAIN FOOTER
    ====================================================== -->

    <div class="container py-5">


        <!-- =================================================
             TOP CARDS
        ================================================== -->

        <div class="row g-4">


            <!-- =================================================
                 ABOUT CINEBOOK
            ================================================== -->

            <div class="col-lg-5 col-md-6">

                <div
                    class="
                        border
                        rounded-4
                        p-4
                        h-100
                        shadow-sm
                    "

                    style="
                        background-color:#30211B;
                        border-color:#5A3C30 !important;
                    "
                >

                    <h5
                        class="
                            fw-bold
                            text-warning
                            mb-3
                        "
                    >

                        <i
                            class="
                                fa-solid
                                fa-clapperboard
                                me-2
                            "
                        ></i>

                        About CineBook

                    </h5>


                    <p class="text-white-50">

                        CineBook makes cinema booking simple.

                        Discover movies, check showtimes
                        and reserve your favourite seats
                        online with a fast and convenient
                        booking experience.

                    </p>


                    <!-- =========================================
                         FEATURES
                    ========================================== -->

                    <div
                        class="
                            d-flex
                            flex-column
                            gap-3
                            mt-4
                        "
                    >

                        <div class="text-white-50">

                            <i
                                class="
                                    fa-solid
                                    fa-circle-check
                                    text-warning
                                    me-2
                                "
                            ></i>

                            Easy online booking

                        </div>


                        <div class="text-white-50">

                            <i
                                class="
                                    fa-solid
                                    fa-circle-check
                                    text-warning
                                    me-2
                                "
                            ></i>

                            Secure reservation

                        </div>


                        <div class="text-white-50">

                            <i
                                class="
                                    fa-solid
                                    fa-circle-check
                                    text-warning
                                    me-2
                                "
                            ></i>

                            Fast seat selection

                        </div>

                    </div>


                    <!-- =========================================
                         SOCIAL MEDIA
                    ========================================== -->

                    <div
                        class="
                            d-flex
                            gap-2
                            mt-4
                        "
                    >


                        <!-- FACEBOOK -->

                        <a
                            href="https://facebook.com"

                            target="_blank"

                            rel="noopener noreferrer"

                            class="
                                btn
                                btn-outline-light
                                btn-sm
                                rounded-circle
                            "

                            aria-label="Facebook"
                        >

                            <i
                                class="
                                    fa-brands
                                    fa-facebook-f
                                "
                            ></i>

                        </a>


                        <!-- INSTAGRAM -->

                        <a
                            href="https://instagram.com"

                            target="_blank"

                            rel="noopener noreferrer"

                            class="
                                btn
                                btn-outline-warning
                                btn-sm
                                rounded-circle
                            "

                            aria-label="Instagram"
                        >

                            <i
                                class="
                                    fa-brands
                                    fa-instagram
                                "
                            ></i>

                        </a>


                        <!-- YOUTUBE -->

                        <a
                            href="https://youtube.com"

                            target="_blank"

                            rel="noopener noreferrer"

                            class="
                                btn
                                btn-outline-danger
                                btn-sm
                                rounded-circle
                            "

                            aria-label="YouTube"
                        >

                            <i
                                class="
                                    fa-brands
                                    fa-youtube
                                "
                            ></i>

                        </a>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 QUICK LINKS
            ================================================== -->

            <div class="col-lg-3 col-md-6">

                <div
                    class="
                        border
                        rounded-4
                        p-4
                        h-100
                        shadow-sm
                    "

                    style="
                        background-color:#30211B;
                        border-color:#5A3C30 !important;
                    "
                >

                    <h5
                        class="
                            fw-bold
                            text-warning
                            mb-4
                        "
                    >

                        <i
                            class="
                                fa-solid
                                fa-link
                                me-2
                            "
                        ></i>

                        Quick Links

                    </h5>


                    <ul class="list-unstyled mb-0">


                        <!-- HOME -->

                        <li class="mb-3">

                            <a
                                href="index.php"

                                class="
                                    text-decoration-none
                                    text-white-50
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-house
                                        text-warning
                                        me-2
                                    "
                                ></i>

                                Home

                            </a>

                        </li>


                        <!-- MOVIES -->

                        <li class="mb-3">

                            <a
                                href="movies.php"

                                class="
                                    text-decoration-none
                                    text-white-50
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-film
                                        text-warning
                                        me-2
                                    "
                                ></i>

                                Movies

                            </a>

                        </li>


                        <!-- SHOWTIMES -->

                        <li class="mb-3">

                            <a
                                href="showtimes.php"

                                class="
                                    text-decoration-none
                                    text-white-50
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-clock
                                        text-warning
                                        me-2
                                    "
                                ></i>

                                Showtimes

                            </a>

                        </li>


                        <!-- ABOUT -->

                        <li class="mb-3">

                            <a
                                href="about.php"

                                class="
                                    text-decoration-none
                                    text-white-50
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-circle-info
                                        text-warning
                                        me-2
                                    "
                                ></i>

                                About

                            </a>

                        </li>

                    </ul>

                </div>

            </div>


            <!-- =================================================
                 ACCOUNT
            ================================================== -->

            <div class="col-lg-4 col-md-12">

                <div
                    class="
                        border
                        rounded-4
                        p-4
                        h-100
                        shadow-sm
                    "

                    style="
                        background-color:#30211B;
                        border-color:#5A3C30 !important;
                    "
                >


                    <!-- =================================================
                         GUEST
                    ================================================== -->

                    <?php if (!$footerIsLoggedIn): ?>


                        <div
                            class="
                                d-flex
                                align-items-center
                                gap-3
                                mb-4
                            "
                        >

                            <span
                                class="
                                    d-inline-flex
                                    align-items-center
                                    justify-content-center
                                    bg-warning
                                    text-dark
                                    rounded-circle
                                    flex-shrink-0
                                    p-3
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-user
                                    "
                                ></i>

                            </span>


                            <div>

                                <h5
                                    class="
                                        fw-bold
                                        text-warning
                                        mb-1
                                    "
                                >

                                    My Account

                                </h5>


                                <small class="text-white-50">

                                    Sign in to manage your
                                    CineBook account.

                                </small>

                            </div>

                        </div>


                        <div
                            class="
                                d-flex
                                flex-column
                                gap-2
                            "
                        >


                            <!-- LOGIN -->

                            <a
                                href="login.php"

                                class="
                                    d-flex
                                    align-items-center
                                    gap-3
                                    text-decoration-none
                                    rounded-3
                                    p-3
                                    border

                                    <?= $footerIsLogin
                                        ? 'border-warning text-warning'
                                        : 'border-secondary text-white-50'
                                    ?>
                                "

                                <?= $footerIsLogin
                                    ? 'aria-current="page"'
                                    : ''
                                ?>
                            >

                                <span
                                    class="
                                        text-warning
                                    "
                                >

                                    <i
                                        class="
                                            fa-solid
                                            fa-right-to-bracket
                                        "
                                    ></i>

                                </span>


                                <div>

                                    <div
                                        class="
                                            fw-semibold
                                            <?= $footerIsLogin
                                                ? 'text-warning'
                                                : 'text-white'
                                            ?>
                                        "
                                    >

                                        Login

                                    </div>


                                    <small class="text-white-50">

                                        Access your account

                                    </small>

                                </div>

                            </a>


                            <!-- REGISTER -->

                            <a
                                href="register.php"

                                class="
                                    d-flex
                                    align-items-center
                                    gap-3
                                    text-decoration-none
                                    rounded-3
                                    p-3
                                    border

                                    <?= $footerIsRegister
                                        ? 'border-warning text-warning'
                                        : 'border-secondary text-white-50'
                                    ?>
                                "

                                <?= $footerIsRegister
                                    ? 'aria-current="page"'
                                    : ''
                                ?>
                            >

                                <span class="text-warning">

                                    <i
                                        class="
                                            fa-solid
                                            fa-user-plus
                                        "
                                    ></i>

                                </span>


                                <div>

                                    <div
                                        class="
                                            fw-semibold
                                            <?= $footerIsRegister
                                                ? 'text-warning'
                                                : 'text-white'
                                            ?>
                                        "
                                    >

                                        Create Account

                                    </div>


                                    <small class="text-white-50">

                                        Join CineBook

                                    </small>

                                </div>

                            </a>


                            <!-- MESSAGES -->

                            <a
                                href="messages.php"

                                class="
                                    d-flex
                                    align-items-center
                                    gap-3
                                    text-decoration-none
                                    rounded-3
                                    p-3
                                    border
                                    border-secondary
                                    text-white-50
                                "
                            >

                                <span class="text-warning">

                                    <i
                                        class="
                                            fa-regular
                                            fa-message
                                        "
                                    ></i>

                                </span>


                                <div>

                                    <div
                                        class="
                                            fw-semibold
                                            text-white
                                        "
                                    >

                                        Messages

                                    </div>


                                    <small class="text-white-50">

                                        Login required to view
                                        your support messages

                                    </small>

                                </div>

                            </a>

                        </div>


                    <!-- =================================================
                         LOGGED IN
                    ================================================== -->

                    <?php else: ?>


                        <!-- =============================================
                             SIGNED IN CUSTOMER
                        ============================================== -->

                        <div
                            class="
                                d-flex
                                align-items-center
                                gap-3
                                mb-4
                            "
                        >

                            <span
                                class="
                                    d-inline-flex
                                    align-items-center
                                    justify-content-center
                                    bg-warning
                                    text-dark
                                    rounded-circle
                                    flex-shrink-0
                                    p-3
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-user
                                    "
                                ></i>

                            </span>


                            <div class="overflow-hidden">

                                <small
                                    class="
                                        text-white-50
                                        d-block
                                    "
                                >

                                    Signed in as

                                </small>


                                <h5
                                    class="
                                        fw-bold
                                        text-warning
                                        text-truncate
                                        mb-0
                                    "
                                >

                                    <?= footerEscape(
                                        $footerCustomerName
                                    ) ?>

                                </h5>

                            </div>

                        </div>


                        <div
                            class="
                                d-flex
                                flex-column
                                gap-2
                            "
                        >


                            <!-- =========================================
                                 ACCOUNT SETTINGS
                            ========================================== -->

                            <a
                                href="settings.php"

                                class="
                                    d-flex
                                    align-items-center
                                    gap-3
                                    text-decoration-none
                                    rounded-3
                                    p-3
                                    border

                                    <?= $footerIsSettings
                                        ? 'border-warning'
                                        : 'border-secondary'
                                    ?>
                                "

                                <?= $footerIsSettings
                                    ? 'aria-current="page"'
                                    : ''
                                ?>
                            >

                                <span class="text-warning">

                                    <i
                                        class="
                                            fa-solid
                                            fa-gear
                                        "
                                    ></i>

                                </span>


                                <div>

                                    <div
                                        class="
                                            fw-semibold

                                            <?= $footerIsSettings
                                                ? 'text-warning'
                                                : 'text-white'
                                            ?>
                                        "
                                    >

                                        Account Settings

                                    </div>


                                    <small class="text-white-50">

                                        Profile, password
                                        and preferences

                                    </small>

                                </div>

                            </a>


                            <!-- =========================================
                                 MY BOOKINGS
                            ========================================== -->

                            <a
                                href="my_bookings.php"

                                class="
                                    d-flex
                                    align-items-center
                                    gap-3
                                    text-decoration-none
                                    rounded-3
                                    p-3
                                    border

                                    <?= $footerIsBookings
                                        ? 'border-warning'
                                        : 'border-secondary'
                                    ?>
                                "

                                <?= $footerIsBookings
                                    ? 'aria-current="page"'
                                    : ''
                                ?>
                            >

                                <span class="text-warning">

                                    <i
                                        class="
                                            fa-solid
                                            fa-ticket
                                        "
                                    ></i>

                                </span>


                                <div>

                                    <div
                                        class="
                                            fw-semibold

                                            <?= $footerIsBookings
                                                ? 'text-warning'
                                                : 'text-white'
                                            ?>
                                        "
                                    >

                                        My Bookings

                                    </div>


                                    <small class="text-white-50">

                                        View your movie tickets

                                    </small>

                                </div>

                            </a>


                            <!-- =========================================
                                 MESSAGES
                            ========================================== -->

                            <a
                                href="messages.php"

                                class="
                                    d-flex
                                    align-items-center
                                    gap-3
                                    text-decoration-none
                                    rounded-3
                                    p-3
                                    border

                                    <?= $footerIsMessages
                                        ? 'border-warning'
                                        : 'border-secondary'
                                    ?>
                                "

                                <?= $footerIsMessages
                                    ? 'aria-current="page"'
                                    : ''
                                ?>
                            >

                                <span class="text-warning">

                                    <i
                                        class="
                                            fa-regular
                                            fa-message
                                        "
                                    ></i>

                                </span>


                                <div>

                                    <div
                                        class="
                                            fw-semibold

                                            <?= $footerIsMessages
                                                ? 'text-warning'
                                                : 'text-white'
                                            ?>
                                        "
                                    >

                                        Messages

                                    </div>


                                    <small class="text-white-50">

                                        View support requests
                                        and updates

                                    </small>

                                </div>

                            </a>


                          
                            <hr
                                class="
                                    border-secondary
                                    my-2
                                "
                            >


                            <!-- =========================================
                                 LOGOUT
                            ========================================== -->

                            <a
                                href="logout.php"

                                class="
                                    d-flex
                                    align-items-center
                                    gap-3
                                    text-decoration-none
                                    rounded-3
                                    p-3
                                    border
                                    border-danger
                                    text-danger
                                "
                            >

                                <span>

                                    <i
                                        class="
                                            fa-solid
                                            fa-right-from-bracket
                                        "
                                    ></i>

                                </span>


                                <div>

                                    <div class="fw-semibold">

                                        Sign Out

                                    </div>


                                    <small class="text-white-50">

                                        Sign out of CineBook

                                    </small>

                                </div>

                            </a>

                        </div>


                    <?php endif; ?>

                </div>

            </div>

        </div>


        <!-- =====================================================
             FIND CINEBOOK
        ====================================================== -->

        <div class="mt-4">

            <div
                class="
                    border
                    rounded-4
                    p-4
                    shadow-sm
                "

                style="
                    background-color:#30211B;
                    border-color:#5A3C30 !important;
                "
            >


                <!-- =================================================
                     HEADER
                ================================================== -->

                <div
                    class="
                        d-flex
                        flex-column
                        flex-md-row
                        justify-content-between
                        align-items-md-center
                        gap-3
                        mb-4
                    "
                >

                    <div>

                        <h4
                            class="
                                fw-bold
                                text-warning
                                mb-1
                            "
                        >

                            <i
                                class="
                                    fa-solid
                                    fa-location-dot
                                    me-2
                                "
                            ></i>

                            Find CineBook

                        </h4>


                        <p
                            class="
                                text-white-50
                                mb-0
                            "
                        >

                            Visit our cinema or contact
                            the CineBook team.

                        </p>

                    </div>


                    <a
                        href="contact.php"

                        class="
                            btn
                            btn-outline-warning
                            rounded-pill
                            px-4
                        "
                    >

                        <i
                            class="
                                fa-solid
                                fa-headset
                                me-2
                            "
                        ></i>

                        Contact Us

                    </a>

                </div>


                <!-- =================================================
                     CONTACT + MAP
                ================================================== -->

                <div
                    class="
                        row
                        g-4
                        align-items-stretch
                    "
                >


                    <!-- =============================================
                         CONTACT INFORMATION
                    ============================================== -->

                    <div class="col-lg-5">

                        <div
                            class="
                                d-flex
                                flex-column
                                gap-3
                                h-100
                            "
                        >


                            <!-- LOCATION -->

                            <div
                                class="
                                    border
                                    rounded-4
                                    p-3
                                    d-flex
                                    align-items-center
                                    gap-3
                                "

                                style="
                                    background-color:#1B120F;
                                    border-color:#5A3C30 !important;
                                "
                            >

                                <span
                                    class="
                                        bg-warning
                                        text-dark
                                        rounded-circle
                                        p-3
                                        d-flex
                                        justify-content-center
                                        align-items-center
                                        flex-shrink-0
                                    "
                                >

                                    <i
                                        class="
                                            fa-solid
                                            fa-location-dot
                                        "
                                    ></i>

                                </span>


                                <div>

                                    <small
                                        class="
                                            text-white-50
                                            d-block
                                            mb-1
                                        "
                                    >

                                        Cinema Location

                                    </small>


                                    <a
                                        href="https://www.google.com/maps/search/?api=1&query=Yangon,Myanmar"

                                        target="_blank"

                                        rel="noopener noreferrer"

                                        class="
                                            text-decoration-none
                                            text-white
                                            fw-semibold
                                        "
                                    >

                                        Yangon, Myanmar

                                    </a>

                                </div>

                            </div>


                            <!-- PHONE -->

                            <div
                                class="
                                    border
                                    rounded-4
                                    p-3
                                    d-flex
                                    align-items-center
                                    gap-3
                                "

                                style="
                                    background-color:#1B120F;
                                    border-color:#5A3C30 !important;
                                "
                            >

                                <span
                                    class="
                                        bg-success
                                        text-white
                                        rounded-circle
                                        p-3
                                        d-flex
                                        justify-content-center
                                        align-items-center
                                        flex-shrink-0
                                    "
                                >

                                    <i
                                        class="
                                            fa-solid
                                            fa-phone
                                        "
                                    ></i>

                                </span>


                                <div>

                                    <small
                                        class="
                                            text-white-50
                                            d-block
                                            mb-1
                                        "
                                    >

                                        Call Us

                                    </small>


                                    <a
                                        href="tel:+959662456642"

                                        class="
                                            text-decoration-none
                                            text-white
                                            fw-semibold
                                        "
                                    >

                                        +959 662 456 642

                                    </a>

                                </div>

                            </div>


                            <!-- EMAIL -->

                            <div
                                class="
                                    border
                                    rounded-4
                                    p-3
                                    d-flex
                                    align-items-center
                                    gap-3
                                "

                                style="
                                    background-color:#1B120F;
                                    border-color:#5A3C30 !important;
                                "
                            >

                                <span
                                    class="
                                        bg-danger
                                        text-white
                                        rounded-circle
                                        p-3
                                        d-flex
                                        justify-content-center
                                        align-items-center
                                        flex-shrink-0
                                    "
                                >

                                    <i
                                        class="
                                            fa-solid
                                            fa-envelope
                                        "
                                    ></i>

                                </span>


                                <div class="overflow-hidden">

                                    <small
                                        class="
                                            text-white-50
                                            d-block
                                            mb-1
                                        "
                                    >

                                        Email Us

                                    </small>


                                    <a
                                        href="contact.php"

                                        class="
                                            text-decoration-none
                                            text-white
                                            fw-semibold
                                            text-break
                                        "
                                    >

                                        support@cinebook.com

                                    </a>

                                </div>

                            </div>


                            <!-- OPENING HOURS -->

                            <div
                                class="
                                    border
                                    rounded-4
                                    p-3
                                    d-flex
                                    align-items-center
                                    gap-3
                                    flex-grow-1
                                "

                                style="
                                    background-color:#1B120F;
                                    border-color:#5A3C30 !important;
                                "
                            >

                                <span
                                    class="
                                        bg-info
                                        text-dark
                                        rounded-circle
                                        p-3
                                        d-flex
                                        justify-content-center
                                        align-items-center
                                        flex-shrink-0
                                    "
                                >

                                    <i
                                        class="
                                            fa-solid
                                            fa-clock
                                        "
                                    ></i>

                                </span>


                                <div>

                                    <small
                                        class="
                                            text-white-50
                                            d-block
                                            mb-1
                                        "
                                    >

                                        Opening Hours

                                    </small>


                                    <a
                                        href="showtimes.php"

                                        class="
                                            text-decoration-none
                                            text-white
                                            fw-semibold
                                        "
                                    >

                                        Daily • 9:00 AM - 11:00 PM

                                    </a>

                                </div>

                            </div>

                        </div>

                    </div>


                    <!-- =============================================
                         MAP
                    ============================================== -->

                    <div class="col-lg-7">

                        <div
                            class="
                                rounded-4
                                overflow-hidden
                                border
                                h-100
                                shadow-sm
                            "

                            style="
                                background-color:#1B120F;
                                border-color:#5A3C30 !important;
                            "
                        >

                            <div class="ratio ratio-16x9">

                                <iframe
                                    src="https://www.google.com/maps?q=Yangon,Myanmar&output=embed"

                                    title="CineBook Cinema Location in Yangon"

                                    loading="lazy"

                                    referrerpolicy="no-referrer-when-downgrade"

                                    allowfullscreen
                                ></iframe>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- =================================================
                     MAP BOTTOM BAR
                ================================================== -->

                <div
                    class="
                        d-flex
                        flex-column
                        flex-md-row
                        justify-content-between
                        align-items-md-center
                        gap-3
                        mt-4
                        pt-3
                        border-top
                    "

                    style="
                        border-color:#5A3C30 !important;
                    "
                >

                    <div class="text-white-50">

                        <i
                            class="
                                fa-solid
                                fa-map-pin
                                text-warning
                                me-2
                            "
                        ></i>


                        <span
                            class="
                                text-white
                                fw-semibold
                            "
                        >

                            CineBook Cinema

                        </span>


                        <span class="mx-2">
                            •
                        </span>

                        Yangon, Myanmar

                    </div>


                    <a
                        href="https://www.google.com/maps/search/?api=1&query=Yangon,Myanmar"

                        target="_blank"

                        rel="noopener noreferrer"

                        class="
                            btn
                            btn-warning
                            rounded-pill
                            px-4
                            fw-semibold
                            shadow-sm
                        "
                    >

                        <i
                            class="
                                fa-solid
                                fa-map-location-dot
                                me-2
                            "
                        ></i>

                        Open In Google Maps

                    </a>

                </div>

            </div>

        </div>

    </div>


    <!-- =====================================================
         BOTTOM FOOTER
    ====================================================== -->

    <div
        class="border-top"

        style="
            background-color:#140D0B;
            border-color:#5A3C30 !important;
        "
    >

        <div class="container py-3">

            <div
                class="
                    d-flex
                    flex-column
                    flex-md-row
                    justify-content-between
                    align-items-center
                    gap-3
                "
            >


                <!-- COPYRIGHT -->

                <div
                    class="
                        text-white-50
                        text-center
                        text-md-start
                    "
                >

                    © <?= date('Y') ?>

                    <a
                        href="index.php"

                        class="
                            text-warning
                            fw-bold
                            text-decoration-none
                        "
                    >

                        CineBook

                    </a>

                    . All Rights Reserved.

                </div>


                <!-- =================================================
                     BOTTOM LINKS
                ================================================== -->

                <div class="small">

                    <a
                        href="index.php"

                        class="
                            text-white-50
                            text-decoration-none
                            me-3
                        "
                    >

                        Home

                    </a>


                    <a
                        href="movies.php"

                        class="
                            text-white-50
                            text-decoration-none
                            me-3
                        "
                    >

                        Movies

                    </a>


                    <a
                        href="showtimes.php"

                        class="
                            text-white-50
                            text-decoration-none
                            me-3
                        "
                    >

                        Showtimes

                    </a>


                    <?php if ($footerIsLoggedIn): ?>


                        <a
                            href="settings.php"

                            class="
                                text-white-50
                                text-decoration-none
                                me-3
                            "
                        >

                            Settings

                        </a>


                        <a
                            href="messages.php"

                            class="
                                text-white-50
                                text-decoration-none
                                me-3
                            "
                        >

                            Messages

                        </a>


                    <?php else: ?>


                        <a
                            href="login.php"

                            class="
                                text-white-50
                                text-decoration-none
                                me-3
                            "
                        >

                            Login

                        </a>


                    <?php endif; ?>


                    <a
                        href="contact.php"

                        class="
                            text-white-50
                            text-decoration-none
                        "
                    >

                        Contact

                    </a>

                </div>

            </div>

        </div>

    </div>

</footer>


<!-- =========================================================
     FLOATING LIGHT / DARK MODE
========================================================= -->

<button
    type="button"

    id="themeToggle"

    class="
        btn
        btn-warning
        rounded-circle
        shadow-lg
        position-fixed
        bottom-0
        end-0
        m-4
        p-3
        d-flex
        align-items-center
        justify-content-center
        z-3
    "

    aria-label="Switch light and dark mode"

    title="Change theme"
>

    <i
        id="themeIcon"

        class="
            fa-solid
            fa-moon
            fa-lg
        "
    ></i>

</button>


<!-- =========================================================
     JAVASCRIPT
========================================================= -->

<script src="js/bootstrap.bundle.min.js"></script>

<script src="js/sweetalert2.min.js"></script>

<script src="js/theme-toggle.js?v=40"></script>

<script src="js/footer-hover.js?v=2"></script>