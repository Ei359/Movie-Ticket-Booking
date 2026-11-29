<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   PAGE SETTINGS
========================================================= */

$backUrl =
    'register.php';


/* =========================================================
   LAYOUT
========================================================= */

include 'includes/header.php';

include 'includes/navbar.php';

?>


<main
    class="
        bg-body-tertiary
        min-vh-100
        py-5
    ">

    <!-- =================================================
     FLOATING BACK BUTTON
================================================= -->

    <div
        class="container position-relative">

        <a
            href="<?= htmlspecialchars(
                        $backUrl,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"

            class="
            btn
            btn-warning
            rounded-circle
            shadow-lg
            d-inline-flex
            align-items-center
            justify-content-center
        "

            style="
            width:50px;
            height:50px;
        "

            title="Back to Register">

            <i class="
            fa-solid
            fa-arrow-left
        "></i>

        </a>

    </div>

    <div class="container">


        <!-- =================================================
             PAGE INTRO
        ================================================== -->

        <div
            class="
                text-center
                mb-4
            ">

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
                    mb-3
                ">

                <i
                    class="
                        fa-solid
                        fa-file-contract
                        me-2
                    "></i>

                CineBook Policy

            </span>


            <h1
                class="
                    display-6
                    fw-bold
                    mb-2
                ">

                Terms and Conditions

            </h1>


            <p
                class="
                    text-body-secondary
                    mb-0
                ">

                Please read the following terms before
                creating and using your CineBook account.

            </p>

        </div>


        <!-- =================================================
             HERO
        ================================================== -->

        <section
            class="
                card
                border-0
                bg-dark
                text-white
                rounded-4
                shadow-lg
                overflow-hidden
                mb-4
            ">

            <div
                class="
                    card-body
                    p-4
                    p-md-5
                ">

                <div
                    class="
                        row
                        g-4
                        align-items-center
                    ">


                    <!-- ICON -->

                    <div
                        class="
                            col-md-auto
                            text-center
                        ">

                        <div
                            class="
                                bg-warning
                                text-dark
                                rounded-4
                                d-inline-flex
                                align-items-center
                                justify-content-center
                                p-4
                            ">

                            <i
                                class="
                                    fa-solid
                                    fa-file-shield
                                    fa-3x
                                "></i>

                        </div>

                    </div>


                    <!-- TEXT -->

                    <div class="col-md">

                        <span
                            class="
                                badge
                                bg-warning
                                text-dark
                                rounded-pill
                                px-3
                                py-2
                                mb-3
                            ">

                            <i
                                class="
                                    fa-solid
                                    fa-shield-halved
                                    me-2
                                "></i>

                            User Agreement

                        </span>


                        <h2
                            class="
                                h2
                                fw-bold
                                mb-3
                            ">

                            Using CineBook

                        </h2>


                        <p
                            class="
                                text-white-50
                                fs-5
                                mb-0
                            ">

                            These terms explain the rules for
                            account registration, movie booking,
                            seat selection, payments and account use.

                        </p>

                    </div>


                </div>

            </div>

        </section>


        <!-- =================================================
             IMPORTANT INFORMATION
        ================================================== -->

        <div
            class="
                alert
                alert-warning
                border-warning-subtle
                rounded-4
                shadow-sm
                mb-4
            ">

            <div
                class="
                    d-flex
                    align-items-start
                    gap-3
                ">

                <div
                    class="
                        bg-warning
                        text-dark
                        rounded-circle
                        d-inline-flex
                        align-items-center
                        justify-content-center
                        p-3
                        flex-shrink-0
                    ">

                    <i
                        class="
                            fa-solid
                            fa-circle-info
                        "></i>

                </div>


                <div>

                    <div
                        class="
                            fw-bold
                            mb-1
                        ">

                        Please Read Before Continuing

                    </div>


                    <div class="small">

                        By creating a CineBook account,
                        you confirm that you have read
                        and accepted the Terms and Conditions
                        shown on this page.

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             MAIN CONTENT
        ================================================== -->

        <div
            class="
                row
                g-4
                align-items-start
            ">


            <!-- =================================================
                 LEFT SUMMARY
            ================================================== -->

            <div
                class="
                    col-lg-4
                ">


                <!-- =================================================
                     QUICK SUMMARY CARD
                ================================================== -->

                <aside
                    class="
                        card
                        border
                        border-secondary-subtle
                        rounded-4
                        shadow-sm
                    ">

                    <div
                        class="
                            card-body
                            p-4
                        ">

                        <!-- HEADER -->

                        <div
                            class="
                                d-flex
                                align-items-center
                                gap-3
                                mb-4
                            ">

                            <div
                                class="
                                    bg-warning-subtle
                                    text-warning-emphasis
                                    rounded-circle
                                    d-inline-flex
                                    align-items-center
                                    justify-content-center
                                    p-3
                                ">

                                <i
                                    class="
                                        fa-solid
                                        fa-list-check
                                    "></i>

                            </div>


                            <div>

                                <h2
                                    class="
                                        h5
                                        fw-bold
                                        mb-1
                                    ">

                                    Quick Summary

                                </h2>


                                <div
                                    class="
                                        text-body-secondary
                                        small
                                    ">

                                    Important things to know

                                </div>

                            </div>

                        </div>


                        <!-- =================================================
                             ITEM 1
                        ================================================== -->

                        <div
                            class="
                                d-flex
                                align-items-start
                                gap-3
                                pb-3
                                mb-3
                                border-bottom
                                border-secondary-subtle
                            ">

                            <i
                                class="
                                    fa-solid
                                    fa-circle-check
                                    text-success
                                    mt-1
                                "></i>


                            <div>

                                <div
                                    class="
                                        fw-semibold
                                    ">

                                    Accurate Information

                                </div>


                                <div
                                    class="
                                        small
                                        text-body-secondary
                                    ">

                                    Provide correct details when
                                    creating your account.

                                </div>

                            </div>

                        </div>


                        <!-- =================================================
                             ITEM 2
                        ================================================== -->

                        <div
                            class="
                                d-flex
                                align-items-start
                                gap-3
                                pb-3
                                mb-3
                                border-bottom
                                border-secondary-subtle
                            ">

                            <i
                                class="
                                    fa-solid
                                    fa-circle-check
                                    text-success
                                    mt-1
                                "></i>


                            <div>

                                <div
                                    class="
                                        fw-semibold
                                    ">

                                    Seat Availability

                                </div>


                                <div
                                    class="
                                        small
                                        text-body-secondary
                                    ">

                                    Seats are checked again
                                    before booking confirmation.

                                </div>

                            </div>

                        </div>


                        <!-- =================================================
                             ITEM 3
                        ================================================== -->

                        <div
                            class="
                                d-flex
                                align-items-start
                                gap-3
                                pb-3
                                mb-3
                                border-bottom
                                border-secondary-subtle
                            ">

                            <i
                                class="
                                    fa-solid
                                    fa-circle-check
                                    text-success
                                    mt-1
                                "></i>


                            <div>

                                <div
                                    class="
                                        fw-semibold
                                    ">

                                    Payment Information

                                </div>


                                <div
                                    class="
                                        small
                                        text-body-secondary
                                    ">

                                    Do not enter real banking
                                    or wallet credentials.

                                </div>

                            </div>

                        </div>


                        <!-- =================================================
                             ITEM 4
                        ================================================== -->

                        <div
                            class="
                                d-flex
                                align-items-start
                                gap-3
                                pb-3
                                mb-3
                                border-bottom
                                border-secondary-subtle
                            ">

                            <i
                                class="
                                    fa-solid
                                    fa-circle-check
                                    text-success
                                    mt-1
                                "></i>


                            <div>

                                <div
                                    class="
                                        fw-semibold
                                    ">

                                    Account Security

                                </div>


                                <div
                                    class="
                                        small
                                        text-body-secondary
                                    ">

                                    Keep your account password private.

                                </div>

                            </div>

                        </div>


                        <!-- =================================================
                             ITEM 5
                        ================================================== -->

                        <div
                            class="
                                d-flex
                                align-items-start
                                gap-3
                            ">

                            <i
                                class="
                                    fa-solid
                                    fa-circle-check
                                    text-success
                                    mt-1
                                "></i>


                            <div>

                                <div
                                    class="
                                        fw-semibold
                                    ">

                                    Terms Acceptance

                                </div>


                                <div
                                    class="
                                        small
                                        text-body-secondary
                                    ">

                                    Agreement is required before
                                    account registration.

                                </div>

                            </div>

                        </div>


                    </div>

                </aside>


                <!-- =================================================
                     ACCOUNT INFORMATION
                ================================================== -->

                <div
                    class="
                        card
                        border
                        border-secondary-subtle
                        rounded-4
                        shadow-sm
                        mt-4
                    ">

                    <div
                        class="
                            card-body
                            p-4
                        ">

                        <div
                            class="
                                text-center
                            ">

                            <div
                                class="
                                    bg-warning-subtle
                                    text-warning-emphasis
                                    rounded-circle
                                    d-inline-flex
                                    align-items-center
                                    justify-content-center
                                    p-3
                                    mb-3
                                ">

                                <i
                                    class="
                                        fa-solid
                                        fa-user-shield
                                        fa-lg
                                    "></i>

                            </div>


                            <h3
                                class="
                                    h5
                                    fw-bold
                                    mb-2
                                ">

                                Your CineBook Account

                            </h3>


                            <p
                                class="
                                    text-body-secondary
                                    small
                                    mb-0
                                ">

                                Your account lets you book movies,
                                select seats and manage your
                                booking information.

                            </p>

                        </div>

                    </div>

                </div>


            </div>


            <!-- =================================================
                 RIGHT TERMS CARD
            ================================================== -->

            <div
                class="
                    col-lg-8
                ">

                <section
                    class="
                        card
                        border
                        border-secondary-subtle
                        rounded-4
                        shadow-sm
                        overflow-hidden
                    ">


                    <!-- =================================================
                         TERMS HEADER
                    ================================================== -->

                    <div
                        class="
                            card-header
                            bg-body
                            p-4
                        ">

                        <div
                            class="
                                d-flex
                                justify-content-between
                                align-items-center
                                gap-3
                            ">

                            <div>

                                <h2
                                    class="
                                        h4
                                        fw-bold
                                        mb-1
                                    ">

                                    Terms Details

                                </h2>


                                <div
                                    class="
                                        text-body-secondary
                                        small
                                    ">

                                    Select a section below to
                                    read the full details.

                                </div>

                            </div>


                            <div
                                class="
                                    bg-warning-subtle
                                    text-warning-emphasis
                                    rounded-circle
                                    d-inline-flex
                                    p-3
                                ">

                                <i
                                    class="
                                        fa-solid
                                        fa-scale-balanced
                                    "></i>

                            </div>

                        </div>

                    </div>


                    <!-- =================================================
                         ACCORDION
                    ================================================== -->

                    <div
                        class="
                            card-body
                            p-3
                            p-md-4
                        ">

                        <div
                            class="
                                accordion
                                accordion-flush
                            "

                            id="termsAccordion">


                            <!-- =================================================
                                 1. ACCOUNT REGISTRATION
                            ================================================== -->

                            <div
                                class="
                                    accordion-item
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    overflow-hidden
                                    mb-3
                                ">

                                <h2
                                    class="
                                        accordion-header
                                    ">

                                    <button
                                        class="
                                            accordion-button
                                            fw-semibold
                                        "

                                        type="button"

                                        data-bs-toggle="collapse"

                                        data-bs-target="#termOne"

                                        aria-expanded="true"

                                        aria-controls="termOne">

                                        <span
                                            class="
                                                bg-warning-subtle
                                                text-warning-emphasis
                                                rounded-circle
                                                d-inline-flex
                                                p-2
                                                me-3
                                            ">

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-user-plus
                                                "></i>

                                        </span>

                                        1. Account Registration

                                    </button>

                                </h2>


                                <div
                                    id="termOne"

                                    class="
                                        accordion-collapse
                                        collapse
                                        show
                                    "

                                    data-bs-parent="#termsAccordion">

                                    <div
                                        class="
                                            accordion-body
                                        ">

                                        <p
                                            class="
                                                text-body-secondary
                                                mb-2
                                            ">

                                            Users must provide accurate
                                            and valid information when
                                            creating a CineBook account.

                                        </p>


                                        <p
                                            class="
                                                text-body-secondary
                                                mb-0
                                            ">

                                            Account information may
                                            include the user's full name,
                                            email address, phone number
                                            and password.

                                        </p>

                                    </div>

                                </div>

                            </div>


                            <!-- =================================================
                                 2. MOVIE BOOKING
                            ================================================== -->

                            <div
                                class="
                                    accordion-item
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    overflow-hidden
                                    mb-3
                                ">

                                <h2
                                    class="
                                        accordion-header
                                    ">

                                    <button
                                        class="
                                            accordion-button
                                            collapsed
                                            fw-semibold
                                        "

                                        type="button"

                                        data-bs-toggle="collapse"

                                        data-bs-target="#termTwo"

                                        aria-expanded="false"

                                        aria-controls="termTwo">

                                        <span
                                            class="
                                                bg-warning-subtle
                                                text-warning-emphasis
                                                rounded-circle
                                                d-inline-flex
                                                p-2
                                                me-3
                                            ">

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-film
                                                "></i>

                                        </span>

                                        2. Movie Booking

                                    </button>

                                </h2>


                                <div
                                    id="termTwo"

                                    class="
                                        accordion-collapse
                                        collapse
                                    "

                                    data-bs-parent="#termsAccordion">

                                    <div
                                        class="
                                            accordion-body
                                            text-body-secondary
                                        ">

                                        CineBook allows customers
                                        to browse movies, choose a
                                        showtime, select available
                                        seats and complete a movie
                                        reservation.

                                    </div>

                                </div>

                            </div>


                            <!-- =================================================
                                 3. SEAT AVAILABILITY
                            ================================================== -->

                            <div
                                class="
                                    accordion-item
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    overflow-hidden
                                    mb-3
                                ">

                                <h2
                                    class="
                                        accordion-header
                                    ">

                                    <button
                                        class="
                                            accordion-button
                                            collapsed
                                            fw-semibold
                                        "

                                        type="button"

                                        data-bs-toggle="collapse"

                                        data-bs-target="#termThree"

                                        aria-expanded="false"

                                        aria-controls="termThree">

                                        <span
                                            class="
                                                bg-warning-subtle
                                                text-warning-emphasis
                                                rounded-circle
                                                d-inline-flex
                                                p-2
                                                me-3
                                            ">

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-chair
                                                "></i>

                                        </span>

                                        3. Seat Availability

                                    </button>

                                </h2>


                                <div
                                    id="termThree"

                                    class="
                                        accordion-collapse
                                        collapse
                                    "

                                    data-bs-parent="#termsAccordion">

                                    <div
                                        class="
                                            accordion-body
                                            text-body-secondary
                                        ">

                                        Seat availability may change
                                        while a reservation is being
                                        completed. CineBook checks
                                        selected seats again before
                                        confirming the booking.

                                    </div>

                                </div>

                            </div>


                            <!-- =================================================
                                 4. PAYMENT PROCESSING
                            ================================================== -->

                            <div
                                class="
                                    accordion-item
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    overflow-hidden
                                    mb-3
                                ">

                                <h2
                                    class="
                                        accordion-header
                                    ">

                                    <button
                                        class="
                                            accordion-button
                                            collapsed
                                            fw-semibold
                                        "

                                        type="button"

                                        data-bs-toggle="collapse"

                                        data-bs-target="#termFour"

                                        aria-expanded="false"

                                        aria-controls="termFour">

                                        <span
                                            class="
                                                bg-warning-subtle
                                                text-warning-emphasis
                                                rounded-circle
                                                d-inline-flex
                                                p-2
                                                me-3
                                            ">

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-credit-card
                                                "></i>

                                        </span>

                                        4. Payment Processing

                                    </button>

                                </h2>


                                <div
                                    id="termFour"

                                    class="
                                        accordion-collapse
                                        collapse
                                    "

                                    data-bs-parent="#termsAccordion">

                                    <div
                                        class="
                                            accordion-body
                                        ">

                                        <p
                                            class="
                                                text-body-secondary
                                                mb-3
                                            ">

                                            CineBook provides Card,
                                            KBZPay and WavePay options
                                            as part of the current
                                            booking checkout process.

                                        </p>


                                        <div
                                            class="
                                                alert
                                                alert-warning
                                                border-warning-subtle
                                                rounded-4
                                                mb-0
                                            ">

                                            <div
                                                class="
                                                    d-flex
                                                    align-items-start
                                                    gap-2
                                                ">

                                                <i
                                                    class="
                                                        fa-solid
                                                        fa-shield-halved
                                                        mt-1
                                                    "></i>


                                                <div class="small">

                                                    The current payment
                                                    process does not
                                                    charge real money.
                                                    Do not enter real
                                                    card information,
                                                    wallet PINs,
                                                    banking passwords
                                                    or other sensitive
                                                    financial credentials.

                                                </div>

                                            </div>

                                        </div>

                                    </div>

                                </div>

                            </div>


                            <!-- =================================================
                                 5. USER RESPONSIBILITY
                            ================================================== -->

                            <div
                                class="
                                    accordion-item
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    overflow-hidden
                                    mb-3
                                ">

                                <h2
                                    class="
                                        accordion-header
                                    ">

                                    <button
                                        class="
                                            accordion-button
                                            collapsed
                                            fw-semibold
                                        "

                                        type="button"

                                        data-bs-toggle="collapse"

                                        data-bs-target="#termFive"

                                        aria-expanded="false"

                                        aria-controls="termFive">

                                        <span
                                            class="
                                                bg-warning-subtle
                                                text-warning-emphasis
                                                rounded-circle
                                                d-inline-flex
                                                p-2
                                                me-3
                                            ">

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-user-shield
                                                "></i>

                                        </span>

                                        5. User Responsibility

                                    </button>

                                </h2>


                                <div
                                    id="termFive"

                                    class="
                                        accordion-collapse
                                        collapse
                                    "

                                    data-bs-parent="#termsAccordion">

                                    <div
                                        class="
                                            accordion-body
                                        ">

                                        <p
                                            class="
                                                text-body-secondary
                                                mb-2
                                            ">

                                            Users are responsible for
                                            keeping their CineBook
                                            account information secure.

                                        </p>


                                        <p
                                            class="
                                                text-body-secondary
                                                mb-0
                                            ">

                                            Passwords and login
                                            credentials should not be
                                            intentionally shared with
                                            another person.

                                        </p>

                                    </div>

                                </div>

                            </div>


                            <!-- =================================================
                                 6. PRIVACY
                            ================================================== -->

                            <div
                                class="
                                    accordion-item
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    overflow-hidden
                                    mb-3
                                ">

                                <h2
                                    class="
                                        accordion-header
                                    ">

                                    <button
                                        class="
                                            accordion-button
                                            collapsed
                                            fw-semibold
                                        "

                                        type="button"

                                        data-bs-toggle="collapse"

                                        data-bs-target="#termSix"

                                        aria-expanded="false"

                                        aria-controls="termSix">

                                        <span
                                            class="
                                                bg-warning-subtle
                                                text-warning-emphasis
                                                rounded-circle
                                                d-inline-flex
                                                p-2
                                                me-3
                                            ">

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-lock
                                                "></i>

                                        </span>

                                        6. Privacy and Personal Information

                                    </button>

                                </h2>


                                <div
                                    id="termSix"

                                    class="
                                        accordion-collapse
                                        collapse
                                    "

                                    data-bs-parent="#termsAccordion">

                                    <div
                                        class="
                                            accordion-body
                                            text-body-secondary
                                        ">

                                        Customer information stored
                                        by CineBook is used for account
                                        management, movie reservations,
                                        booking records and related
                                        CineBook functions.

                                    </div>

                                </div>

                            </div>


                            <!-- =================================================
                                 7. BOOKING RECORDS
                            ================================================== -->

                            <div
                                class="
                                    accordion-item
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    overflow-hidden
                                    mb-3
                                ">

                                <h2
                                    class="
                                        accordion-header
                                    ">

                                    <button
                                        class="
                                            accordion-button
                                            collapsed
                                            fw-semibold
                                        "

                                        type="button"

                                        data-bs-toggle="collapse"

                                        data-bs-target="#termSeven"

                                        aria-expanded="false"

                                        aria-controls="termSeven">

                                        <span
                                            class="
                                                bg-warning-subtle
                                                text-warning-emphasis
                                                rounded-circle
                                                d-inline-flex
                                                p-2
                                                me-3
                                            ">

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-ticket
                                                "></i>

                                        </span>

                                        7. Booking Records

                                    </button>

                                </h2>


                                <div
                                    id="termSeven"

                                    class="
                                        accordion-collapse
                                        collapse
                                    "

                                    data-bs-parent="#termsAccordion">

                                    <div
                                        class="
                                            accordion-body
                                            text-body-secondary
                                        ">

                                        Completed bookings may
                                        be stored in the customer's
                                        account so that movie,
                                        showtime, seat and booking
                                        information can be viewed later.

                                    </div>

                                </div>

                            </div>


                            <!-- =================================================
                                 8. BOOKING STATUS
                            ================================================== -->

                            <div
                                class="
                                    accordion-item
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    overflow-hidden
                                    mb-3
                                ">

                                <h2
                                    class="
                                        accordion-header
                                    ">

                                    <button
                                        class="
                                            accordion-button
                                            collapsed
                                            fw-semibold
                                        "

                                        type="button"

                                        data-bs-toggle="collapse"

                                        data-bs-target="#termEight"

                                        aria-expanded="false"

                                        aria-controls="termEight">

                                        <span
                                            class="
                                                bg-warning-subtle
                                                text-warning-emphasis
                                                rounded-circle
                                                d-inline-flex
                                                p-2
                                                me-3
                                            ">

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-calendar-check
                                                "></i>

                                        </span>

                                        8. Booking Status

                                    </button>

                                </h2>


                                <div
                                    id="termEight"

                                    class="
                                        accordion-collapse
                                        collapse
                                    "

                                    data-bs-parent="#termsAccordion">

                                    <div
                                        class="
                                            accordion-body
                                            text-body-secondary
                                        ">

                                        Booking records may contain
                                        Pending, Confirmed or Cancelled
                                        status depending on the current
                                        state of the reservation.

                                    </div>

                                </div>

                            </div>


                            <!-- =================================================
                                 9. SYSTEM AVAILABILITY
                            ================================================== -->

                            <div
                                class="
                                    accordion-item
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    overflow-hidden
                                    mb-3
                                ">

                                <h2
                                    class="
                                        accordion-header
                                    ">

                                    <button
                                        class="
                                            accordion-button
                                            collapsed
                                            fw-semibold
                                        "

                                        type="button"

                                        data-bs-toggle="collapse"

                                        data-bs-target="#termNine"

                                        aria-expanded="false"

                                        aria-controls="termNine">

                                        <span
                                            class="
                                                bg-warning-subtle
                                                text-warning-emphasis
                                                rounded-circle
                                                d-inline-flex
                                                p-2
                                                me-3
                                            ">

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-server
                                                "></i>

                                        </span>

                                        9. System Availability

                                    </button>

                                </h2>


                                <div
                                    id="termNine"

                                    class="
                                        accordion-collapse
                                        collapse
                                    "

                                    data-bs-parent="#termsAccordion">

                                    <div
                                        class="
                                            accordion-body
                                            text-body-secondary
                                        ">

                                        CineBook may occasionally
                                        be unavailable because of
                                        maintenance, technical issues
                                        or system updates.

                                    </div>

                                </div>

                            </div>


                            <!-- =================================================
                                 10. ACCEPTANCE OF TERMS
                            ================================================== -->

                            <div
                                class="
                                    accordion-item
                                    border
                                    border-success-subtle
                                    rounded-4
                                    overflow-hidden
                                ">

                                <h2
                                    class="
                                        accordion-header
                                    ">

                                    <button
                                        class="
                                            accordion-button
                                            collapsed
                                            fw-semibold
                                        "

                                        type="button"

                                        data-bs-toggle="collapse"

                                        data-bs-target="#termTen"

                                        aria-expanded="false"

                                        aria-controls="termTen">

                                        <span
                                            class="
                                                bg-success-subtle
                                                text-success-emphasis
                                                rounded-circle
                                                d-inline-flex
                                                p-2
                                                me-3
                                            ">

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-circle-check
                                                "></i>

                                        </span>

                                        10. Acceptance of Terms

                                    </button>

                                </h2>


                                <div
                                    id="termTen"

                                    class="
                                        accordion-collapse
                                        collapse
                                    "

                                    data-bs-parent="#termsAccordion">

                                    <div
                                        class="
                                            accordion-body
                                        ">

                                        <p
                                            class="
                                                text-body-secondary
                                                mb-3
                                            ">

                                            By selecting the Terms
                                            and Conditions checkbox
                                            on the registration page,
                                            the user confirms that
                                            they have read and accepted
                                            these Terms and Conditions.

                                        </p>


                                        <div
                                            class="
                                                alert
                                                alert-success
                                                border-success-subtle
                                                rounded-4
                                                mb-0
                                            ">

                                            <div
                                                class="
                                                    d-flex
                                                    align-items-start
                                                    gap-2
                                                ">

                                                <i
                                                    class="
                                                        fa-solid
                                                        fa-circle-check
                                                        mt-1
                                                    "></i>


                                                <div class="small">

                                                    Acceptance of these
                                                    Terms and Conditions
                                                    is required before
                                                    creating a CineBook
                                                    account.

                                                </div>

                                            </div>

                                        </div>

                                    </div>

                                </div>

                            </div>


                        </div>

                    </div>

                </section>

            </div>


        </div>


        <!-- =================================================
             ONLY BACK TO REGISTER AREA
        ================================================== -->

        <section
            class="
                card
                border
                border-warning-subtle
                rounded-4
                shadow-sm
                mt-4
            ">

            <div
                class="
                    card-body
                    p-4
                ">

                <div
                    class="
                        row
                        g-3
                        align-items-center
                    ">


                    <div class="col-md">

                        <div
                            class="
                                d-flex
                                align-items-center
                                gap-3
                            ">

                            <div
                                class="
                                    bg-warning-subtle
                                    text-warning-emphasis
                                    rounded-circle
                                    d-inline-flex
                                    align-items-center
                                    justify-content-center
                                    p-3
                                    flex-shrink-0
                                ">

                                <i
                                    class="
                                        fa-solid
                                        fa-user-plus
                                    "></i>

                            </div>


                            <div>

                                <h2
                                    class="
                                        h5
                                        fw-bold
                                        mb-1
                                    ">

                                    Ready to continue?

                                </h2>


                                <div
                                    class="
                                        text-body-secondary
                                        small
                                    ">

                                    Return to registration and
                                    accept the Terms and Conditions
                                    to continue creating your account.

                                </div>

                            </div>

                        </div>

                    </div>


                    <div
                        class="
                            col-md-auto
                        ">

                    </div>


                </div>

            </div>

        </section>


        <!-- =================================================
             PAGE FOOTER
        ================================================== -->

        <div
            class="
                text-center
                text-body-secondary
                small
                mt-4
            ">

            <i
                class="
                    fa-solid
                    fa-clapperboard
                    text-warning
                    me-1
                "></i>

            CineBook Movie Ticket Reservation System

        </div>


    </div>

</main>


<?php

include 'includes/footer.php';

?>