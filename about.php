<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   DATABASE
========================================================= */

require 'includes/db.php';


/* =========================================================
   ESCAPE
========================================================= */

function aboutEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/* =========================================================
   ABOUT GROUPS
========================================================= */

$aboutData = [

    'purpose' =>
        [],

    'feature' =>
        [],

    'booking_step' =>
        [],

    'benefit' =>
        [],

    'team' =>
        [],

    'technology' =>
        [],

    'security' =>
        []

];


$aboutDatabaseError =
    false;


/* =========================================================
   LOAD ABOUT DATA
========================================================= */

try {

    $aboutStatement =
        $pdo->prepare("
            SELECT
                item_id,
                item_type,
                title,
                subtitle,
                description,
                icon,
                image,
                badge_text,
                sort_order,
                is_featured

            FROM about_items

            WHERE status = 'Active'

            ORDER BY
                item_type ASC,
                sort_order ASC,
                item_id ASC
        ");


    $aboutStatement->execute();


    $aboutRows =
        $aboutStatement->fetchAll(
            PDO::FETCH_ASSOC
        );


    foreach (
        $aboutRows
        as
        $row
    ) {

        $type =
            $row[
                'item_type'
            ]
            ?? '';


        if (
            isset(
                $aboutData[
                    $type
                ]
            )
        ) {

            $aboutData[
                $type
            ][] =
                $row;
        }
    }


} catch (
    PDOException $e
) {

    $aboutDatabaseError =
        true;
}


/* =========================================================
   HEADER + NAVBAR
========================================================= */

include 'includes/header.php';

include 'includes/navbar.php';

?>


<main
    class="
        bg-body
        text-body
        min-vh-100
    "
>


    <!-- =====================================================
         HERO
    ====================================================== -->

    <section
        class="
            bg-body-tertiary
            border-bottom
            border-secondary-subtle
            py-5
        "
    >

        <div
            class="
                container
                py-lg-4
            "
        >

            <div
                class="
                    row
                    g-5
                    align-items-center
                "
            >


                <!-- HERO CONTENT -->

                <div
                    class="
                        col-lg-7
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

                    </span>


                    <h1
                        class="
                            display-4
                            fw-bold
                            mb-3
                        "
                    >

                        A simpler way to
                        plan your movie experience

                    </h1>


                    <p
                        class="
                            fs-5
                            text-body-secondary
                            mb-4
                        "
                    >

                        CineBook connects movie discovery,
                        showtimes, cinema halls, seat selection,
                        checkout and booking management in one
                        convenient reservation system.

                    </p>


                    <div
                        class="
                            d-flex
                            flex-wrap
                            gap-3
                        "
                    >

                        <a
                            href="movies.php"

                            class="
                                btn
                                btn-warning
                                btn-lg
                                rounded-pill
                                fw-bold
                                px-4
                            "
                        >

                            <i
                                class="
                                    fa-solid
                                    fa-film
                                    me-2
                                "
                            ></i>

                            Browse Movies

                        </a>


                        <?php if (
                            !empty(
                                $_SESSION[
                                    'customer_id'
                                ]
                            )
                        ): ?>

                            <a
                                href="my_bookings.php"

                                class="
                                    btn
                                    btn-outline-secondary
                                    btn-lg
                                    rounded-pill
                                    fw-semibold
                                    px-4
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-ticket
                                        me-2
                                    "
                                ></i>

                                My Bookings

                            </a>

                        <?php else: ?>

                            <a
                                href="register.php"

                                class="
                                    btn
                                    btn-outline-secondary
                                    btn-lg
                                    rounded-pill
                                    fw-semibold
                                    px-4
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-user-plus
                                        me-2
                                    "
                                ></i>

                                Create Account

                            </a>

                        <?php endif; ?>


                    </div>

                </div>


                <!-- HERO CARD -->

                <div
                    class="
                        col-lg-5
                    "
                >

                    <div
                        class="
                            card
                            bg-body
                            border
                            border-secondary-subtle
                            rounded-4
                            shadow-lg
                        "
                    >

                        <div
                            class="
                                card-body
                                p-4
                                p-md-5
                            "
                        >

                            <div
                                class="
                                    text-center
                                    mb-4
                                "
                            >

                                <div
                                    class="
                                        bg-warning
                                        text-dark
                                        rounded-circle
                                        d-inline-flex
                                        align-items-center
                                        justify-content-center
                                        p-4
                                        mb-3
                                    "
                                >

                                    <i
                                        class="
                                            fa-solid
                                            fa-ticket
                                            fa-3x
                                        "
                                    ></i>

                                </div>


                                <h2
                                    class="
                                        h3
                                        fw-bold
                                        mb-1
                                    "
                                >

                                    CineBook

                                </h2>


                                <p
                                    class="
                                        text-body-secondary
                                        mb-0
                                    "
                                >

                                    Movie Ticket Reservation System

                                </p>

                            </div>


                            <div
                                class="
                                    row
                                    g-3
                                "
                            >


                                <div class="col-6">

                                    <div
                                        class="
                                            bg-body-tertiary
                                            border
                                            border-secondary-subtle
                                            rounded-4
                                            p-3
                                            text-center
                                            h-100
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-film
                                                text-warning
                                                fa-lg
                                                mb-2
                                            "
                                        ></i>

                                        <div class="fw-semibold small">
                                            Movies
                                        </div>

                                    </div>

                                </div>


                                <div class="col-6">

                                    <div
                                        class="
                                            bg-body-tertiary
                                            border
                                            border-secondary-subtle
                                            rounded-4
                                            p-3
                                            text-center
                                            h-100
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-clock
                                                text-warning
                                                fa-lg
                                                mb-2
                                            "
                                        ></i>

                                        <div class="fw-semibold small">
                                            Showtimes
                                        </div>

                                    </div>

                                </div>


                                <div class="col-6">

                                    <div
                                        class="
                                            bg-body-tertiary
                                            border
                                            border-secondary-subtle
                                            rounded-4
                                            p-3
                                            text-center
                                            h-100
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-chair
                                                text-warning
                                                fa-lg
                                                mb-2
                                            "
                                        ></i>

                                        <div class="fw-semibold small">
                                            Seats
                                        </div>

                                    </div>

                                </div>


                                <div class="col-6">

                                    <div
                                        class="
                                            bg-body-tertiary
                                            border
                                            border-secondary-subtle
                                            rounded-4
                                            p-3
                                            text-center
                                            h-100
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-ticket
                                                text-warning
                                                fa-lg
                                                mb-2
                                            "
                                        ></i>

                                        <div class="fw-semibold small">
                                            Bookings
                                        </div>

                                    </div>

                                </div>


                            </div>

                        </div>

                    </div>

                </div>


            </div>

        </div>

    </section>


    <!-- =====================================================
         DATABASE ERROR
    ====================================================== -->

    <?php if (
        $aboutDatabaseError
    ): ?>

        <section class="py-4 bg-body">

            <div class="container">

                <div
                    class="
                        alert
                        alert-warning
                        rounded-4
                        mb-0
                    "
                >

                    <i
                        class="
                            fa-solid
                            fa-triangle-exclamation
                            me-2
                        "
                    ></i>

                    About page information could not be loaded.
                    Please check that the
                    <strong>about_items</strong>
                    table has been imported correctly.

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =====================================================
         INTRODUCTION
    ====================================================== -->

    <section
        class="
            bg-body
            py-5
        "
    >

        <div
            class="
                container
                py-lg-3
            "
        >

            <div
                class="
                    row
                    g-5
                    align-items-center
                "
            >


                <div class="col-lg-5">

                    <div
                        class="
                            bg-body-tertiary
                            border
                            border-secondary-subtle
                            rounded-4
                            p-4
                            p-md-5
                        "
                    >

                        <div
                            class="
                                bg-warning-subtle
                                text-warning-emphasis
                                rounded-circle
                                d-inline-flex
                                p-4
                                mb-4
                            "
                        >

                            <i
                                class="
                                    fa-solid
                                    fa-lightbulb
                                    fa-2x
                                "
                            ></i>

                        </div>


                        <h2
                            class="
                                h3
                                fw-bold
                                mb-3
                            "
                        >

                            Why CineBook?

                        </h2>


                        <p
                            class="
                                text-body-secondary
                                mb-0
                            "
                        >

                            Movie booking should be simple.
                            CineBook connects the important
                            parts of a reservation so customers
                            can complete their booking in one place.

                        </p>

                    </div>

                </div>


                <div class="col-lg-7">

                    <span
                        class="
                            text-warning
                            fw-bold
                            small
                        "
                    >

                        WHO WE ARE

                    </span>


                    <h2
                        class="
                            display-6
                            fw-bold
                            mt-2
                            mb-3
                        "
                    >

                        Built around the
                        customer booking journey

                    </h2>


                    <p
                        class="
                            fs-5
                            text-body-secondary
                            mb-4
                        "
                    >

                        CineBook provides an organized way
                        to discover movies, choose a suitable
                        showtime, select seats and complete
                        a reservation.

                    </p>


                    <p
                        class="
                            text-body-secondary
                            mb-4
                        "
                    >

                        Customers can also create an account,
                        manage their profile and return later
                        to review their booking information.

                    </p>


                    <div class="row g-3">

                        <div class="col-sm-6">

                            <div
                                class="
                                    d-flex
                                    align-items-center
                                    gap-3
                                "
                            >

                                <span
                                    class="
                                        bg-success-subtle
                                        text-success-emphasis
                                        rounded-circle
                                        p-2
                                    "
                                >

                                    <i class="fa-solid fa-check"></i>

                                </span>

                                <span class="fw-semibold">
                                    Movie Information
                                </span>

                            </div>

                        </div>


                        <div class="col-sm-6">

                            <div
                                class="
                                    d-flex
                                    align-items-center
                                    gap-3
                                "
                            >

                                <span
                                    class="
                                        bg-success-subtle
                                        text-success-emphasis
                                        rounded-circle
                                        p-2
                                    "
                                >

                                    <i class="fa-solid fa-check"></i>

                                </span>

                                <span class="fw-semibold">
                                    Showtime Selection
                                </span>

                            </div>

                        </div>


                        <div class="col-sm-6">

                            <div
                                class="
                                    d-flex
                                    align-items-center
                                    gap-3
                                "
                            >

                                <span
                                    class="
                                        bg-success-subtle
                                        text-success-emphasis
                                        rounded-circle
                                        p-2
                                    "
                                >

                                    <i class="fa-solid fa-check"></i>

                                </span>

                                <span class="fw-semibold">
                                    Interactive Seats
                                </span>

                            </div>

                        </div>


                        <div class="col-sm-6">

                            <div
                                class="
                                    d-flex
                                    align-items-center
                                    gap-3
                                "
                            >

                                <span
                                    class="
                                        bg-success-subtle
                                        text-success-emphasis
                                        rounded-circle
                                        p-2
                                    "
                                >

                                    <i class="fa-solid fa-check"></i>

                                </span>

                                <span class="fw-semibold">
                                    Booking Management
                                </span>

                            </div>

                        </div>

                    </div>

                </div>


            </div>

        </div>

    </section>


    <!-- =====================================================
         PURPOSE
    ====================================================== -->

    <?php if (
        !empty(
            $aboutData[
                'purpose'
            ]
        )
    ): ?>

        <section
            class="
                bg-body-tertiary
                border-top
                border-bottom
                border-secondary-subtle
                py-5
            "
        >

            <div class="container py-lg-3">

                <div class="text-center mb-5">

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
                        "
                    >

                        <i
                            class="
                                fa-solid
                                fa-bullseye
                                me-2
                            "
                        ></i>

                        Our Purpose

                    </span>


                    <h2
                        class="
                            display-6
                            fw-bold
                            mb-2
                        "
                    >

                        What guides CineBook

                    </h2>


                    <p
                        class="
                            text-body-secondary
                            mb-0
                        "
                    >

                        Simplicity, clarity and convenience
                        throughout the booking experience.

                    </p>

                </div>


                <div class="row g-4">

                    <?php foreach (
                        $aboutData[
                            'purpose'
                        ]
                        as
                        $item
                    ): ?>

                        <div class="col-lg-4">

                            <article
                                class="
                                    card
                                    bg-body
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
                                            bg-warning-subtle
                                            text-warning-emphasis
                                            rounded-4
                                            d-inline-flex
                                            p-3
                                            mb-3
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                <?= aboutEscape(
                                                    $item[
                                                        'icon'
                                                    ]
                                                ) ?>
                                                fa-xl
                                            "
                                        ></i>

                                    </div>


                                    <h3 class="h5 fw-bold">

                                        <?= aboutEscape(
                                            $item[
                                                'title'
                                            ]
                                        ) ?>

                                    </h3>


                                    <p
                                        class="
                                            text-body-secondary
                                            mb-0
                                        "
                                    >

                                        <?= aboutEscape(
                                            $item[
                                                'description'
                                            ]
                                        ) ?>

                                    </p>

                                </div>

                            </article>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =====================================================
         FUNCTIONS & FEATURES
    ====================================================== -->

    <?php if (
        !empty(
            $aboutData[
                'feature'
            ]
        )
    ): ?>

        <section class="bg-body py-5">

            <div class="container py-lg-3">

                <div
                    class="
                        row
                        align-items-end
                        g-3
                        mb-5
                    "
                >

                    <div class="col-lg">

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
                            "
                        >

                            <i
                                class="
                                    fa-solid
                                    fa-gears
                                    me-2
                                "
                            ></i>

                            System Functions

                        </span>


                        <h2
                            class="
                                display-6
                                fw-bold
                                mb-2
                            "
                        >

                            CineBook Functions & Features

                        </h2>


                        <p
                            class="
                                text-body-secondary
                                mb-0
                            "
                        >

                            Important functions available
                            throughout the CineBook system.

                        </p>

                    </div>


                    <div class="col-lg-auto">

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

                            <?= count(
                                $aboutData[
                                    'feature'
                                ]
                            ) ?>

                            Features

                        </span>

                    </div>

                </div>


                <div class="row g-4">

                    <?php foreach (
                        $aboutData[
                            'feature'
                        ]
                        as
                        $item
                    ): ?>

                        <div
                            class="
                                col-md-6
                                col-xl-4
                            "
                        >

                            <article
                                class="
                                    card
                                    bg-body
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
                                            d-flex
                                            align-items-start
                                            gap-3
                                        "
                                    >

                                        <div
                                            class="
                                                bg-warning-subtle
                                                text-warning-emphasis
                                                border
                                                border-warning-subtle
                                                rounded-4
                                                d-inline-flex
                                                p-3
                                                flex-shrink-0
                                            "
                                        >

                                            <i
                                                class="
                                                    fa-solid
                                                    <?= aboutEscape(
                                                        $item[
                                                            'icon'
                                                        ]
                                                    ) ?>
                                                    fa-lg
                                                "
                                            ></i>

                                        </div>


                                        <div>

                                            <h3
                                                class="
                                                    h5
                                                    fw-bold
                                                    mb-2
                                                "
                                            >

                                                <?= aboutEscape(
                                                    $item[
                                                        'title'
                                                    ]
                                                ) ?>

                                            </h3>


                                            <p
                                                class="
                                                    text-body-secondary
                                                    small
                                                    mb-0
                                                "
                                            >

                                                <?= aboutEscape(
                                                    $item[
                                                        'description'
                                                    ]
                                                ) ?>

                                            </p>

                                        </div>

                                    </div>

                                </div>

                            </article>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =====================================================
         BOOKING JOURNEY
    ====================================================== -->

    <?php if (
        !empty(
            $aboutData[
                'booking_step'
            ]
        )
    ): ?>

        <section
            class="
                bg-body-tertiary
                border-top
                border-bottom
                border-secondary-subtle
                py-5
            "
        >

            <div class="container py-lg-3">

                <div class="text-center mb-5">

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
                        "
                    >

                        <i
                            class="
                                fa-solid
                                fa-route
                                me-2
                            "
                        ></i>

                        Booking Journey

                    </span>


                    <h2
                        class="
                            display-6
                            fw-bold
                            mb-2
                        "
                    >

                        How CineBook Works

                    </h2>


                    <p
                        class="
                            text-body-secondary
                            mb-0
                        "
                    >

                        Complete a reservation
                        in a few simple steps.

                    </p>

                </div>


                <div class="row g-4">

                    <?php foreach (
                        $aboutData[
                            'booking_step'
                        ]
                        as
                        $item
                    ): ?>

                        <div
                            class="
                                col-md-6
                                col-xl-3
                            "
                        >

                            <article
                                class="
                                    card
                                    bg-body
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    shadow-sm
                                    h-100
                                "
                            >

                                <div class="card-body p-4">

                                    <?php if (
                                        !empty(
                                            $item[
                                                'badge_text'
                                            ]
                                        )
                                    ): ?>

                                        <span
                                            class="
                                                badge
                                                bg-warning
                                                text-dark
                                                rounded-pill
                                                mb-3
                                            "
                                        >

                                            <?= aboutEscape(
                                                $item[
                                                    'badge_text'
                                                ]
                                            ) ?>

                                        </span>

                                    <?php endif; ?>


                                    <div
                                        class="
                                            bg-warning-subtle
                                            text-warning-emphasis
                                            rounded-circle
                                            d-inline-flex
                                            p-3
                                            mb-3
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                <?= aboutEscape(
                                                    $item[
                                                        'icon'
                                                    ]
                                                ) ?>
                                                fa-xl
                                            "
                                        ></i>

                                    </div>


                                    <h3 class="h5 fw-bold">

                                        <?= aboutEscape(
                                            $item[
                                                'title'
                                            ]
                                        ) ?>

                                    </h3>


                                    <p
                                        class="
                                            text-body-secondary
                                            small
                                            mb-0
                                        "
                                    >

                                        <?= aboutEscape(
                                            $item[
                                                'description'
                                            ]
                                        ) ?>

                                    </p>

                                </div>

                            </article>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =====================================================
         BENEFITS
    ====================================================== -->

    <?php if (
        !empty(
            $aboutData[
                'benefit'
            ]
        )
    ): ?>

        <section class="bg-body py-5">

            <div class="container py-lg-3">

                <div
                    class="
                        row
                        g-5
                        align-items-center
                    "
                >


                    <div class="col-lg-4">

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
                            "
                        >

                            <i
                                class="
                                    fa-solid
                                    fa-star
                                    me-2
                                "
                            ></i>

                            Why CineBook

                        </span>


                        <h2
                            class="
                                display-6
                                fw-bold
                                mb-3
                            "
                        >

                            Designed for a better
                            booking experience

                        </h2>


                        <p
                            class="
                                text-body-secondary
                                mb-0
                            "
                        >

                            CineBook focuses on making
                            every stage of booking clear
                            and easy to manage.

                        </p>

                    </div>


                    <div class="col-lg-8">

                        <div class="row g-3">

                            <?php foreach (
                                $aboutData[
                                    'benefit'
                                ]
                                as
                                $item
                            ): ?>

                                <div class="col-md-6">

                                    <article
                                        class="
                                            card
                                            bg-body-tertiary
                                            border
                                            border-secondary-subtle
                                            rounded-4
                                            h-100
                                        "
                                    >

                                        <div class="card-body p-4">

                                            <div
                                                class="
                                                    d-flex
                                                    align-items-start
                                                    gap-3
                                                "
                                            >

                                                <div
                                                    class="
                                                        bg-warning-subtle
                                                        text-warning-emphasis
                                                        rounded-circle
                                                        p-3
                                                        flex-shrink-0
                                                    "
                                                >

                                                    <i
                                                        class="
                                                            fa-solid
                                                            <?= aboutEscape(
                                                                $item[
                                                                    'icon'
                                                                ]
                                                            ) ?>
                                                        "
                                                    ></i>

                                                </div>


                                                <div>

                                                    <h3
                                                        class="
                                                            h6
                                                            fw-bold
                                                            mb-2
                                                        "
                                                    >

                                                        <?= aboutEscape(
                                                            $item[
                                                                'title'
                                                            ]
                                                        ) ?>

                                                    </h3>


                                                    <p
                                                        class="
                                                            text-body-secondary
                                                            small
                                                            mb-0
                                                        "
                                                    >

                                                        <?= aboutEscape(
                                                            $item[
                                                                'description'
                                                            ]
                                                        ) ?>

                                                    </p>

                                                </div>

                                            </div>

                                        </div>

                                    </article>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    </div>


                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =====================================================
         PEOPLE BEHIND CINEBOOK
    ====================================================== -->

    <?php if (
        !empty(
            $aboutData[
                'team'
            ]
        )
    ): ?>

        <section
            class="
                bg-body-tertiary
                border-top
                border-bottom
                border-secondary-subtle
                py-5
            "
        >

            <div class="container py-lg-3">

                <div
                    class="
                        row
                        justify-content-center
                        mb-5
                    "
                >

                    <div
                        class="
                            col-lg-8
                            text-center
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
                                mb-3
                            "
                        >

                            <i
                                class="
                                    fa-solid
                                    fa-users
                                    me-2
                                "
                            ></i>

                            Our Team

                        </span>


                        <h2
                            class="
                                display-6
                                fw-bold
                                mb-3
                            "
                        >

                            People Behind CineBook

                        </h2>


                        <p
                            class="
                                text-body-secondary
                                mb-0
                            "
                        >

                            Planning, development, design,
                            database management and system
                            testing come together to create CineBook.

                        </p>

                    </div>

                </div>


                <div
                    class="
                        row
                        g-4
                        justify-content-center
                    "
                >

                    <?php foreach (
                        $aboutData[
                            'team'
                        ]
                        as
                        $member
                    ): ?>

                        <div
                            class="
                                col-md-6
                                col-lg-4
                            "
                        >

                            <article
                                class="
                                    card
                                    bg-body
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
                                            d-flex
                                            align-items-center
                                            gap-3
                                            mb-4
                                        "
                                    >


                                        <!-- PROFILE IMAGE / ICON -->

                                        <?php if (
                                            !empty(
                                                $member[
                                                    'image'
                                                ]
                                            )
                                        ): ?>

                                            <img
                                                src="<?= aboutEscape(
                                                    $member[
                                                        'image'
                                                    ]
                                                ) ?>"

                                                alt="<?= aboutEscape(
                                                    $member[
                                                        'title'
                                                    ]
                                                ) ?>"

                                                class="
                                                    rounded-circle
                                                    border
                                                    border-secondary-subtle
                                                    object-fit-cover
                                                "

                                                width="80"

                                                height="80"
                                            >

                                        <?php else: ?>

                                            <div
                                                class="
                                                    <?= !empty(
                                                        $member[
                                                            'is_featured'
                                                        ]
                                                    )
                                                        ? 'bg-warning text-dark'
                                                        : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'
                                                    ?>
                                                    rounded-circle
                                                    d-inline-flex
                                                    align-items-center
                                                    justify-content-center
                                                    p-4
                                                    flex-shrink-0
                                                "
                                            >

                                                <i
                                                    class="
                                                        fa-solid
                                                        <?= aboutEscape(
                                                            $member[
                                                                'icon'
                                                            ]
                                                        ) ?>
                                                        fa-xl
                                                    "
                                                ></i>

                                            </div>

                                        <?php endif; ?>


                                        <!-- MEMBER -->

                                        <div>

                                            <h3
                                                class="
                                                    h5
                                                    fw-bold
                                                    mb-1
                                                "
                                            >

                                                <?= aboutEscape(
                                                    $member[
                                                        'title'
                                                    ]
                                                ) ?>

                                            </h3>


                                            <span
                                                class="
                                                    badge
                                                    bg-warning-subtle
                                                    text-warning-emphasis
                                                    border
                                                    border-warning-subtle
                                                    rounded-pill
                                                "
                                            >

                                                <?= aboutEscape(
                                                    $member[
                                                        'subtitle'
                                                    ]
                                                ) ?>

                                            </span>

                                        </div>

                                    </div>


                                    <p
                                        class="
                                            text-body-secondary
                                            small
                                            mb-0
                                        "
                                    >

                                        <?= aboutEscape(
                                            $member[
                                                'description'
                                            ]
                                        ) ?>

                                    </p>


                                    <?php if (
                                        !empty(
                                            $member[
                                                'is_featured'
                                            ]
                                        )
                                    ): ?>

                                        <div
                                            class="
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
                                                "
                                            >

                                                <i
                                                    class="
                                                        fa-solid
                                                        fa-star
                                                        text-warning
                                                        me-1
                                                    "
                                                ></i>

                                                <?= aboutEscape(
                                                    $member[
                                                        'badge_text'
                                                    ]
                                                    ?: 'Team Lead'
                                                ) ?>

                                            </span>

                                        </div>

                                    <?php endif; ?>


                                </div>

                            </article>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =====================================================
         TECHNOLOGIES
    ====================================================== -->

    <?php if (
        !empty(
            $aboutData[
                'technology'
            ]
        )
    ): ?>

        <section class="bg-body py-5">

            <div class="container py-lg-3">

                <div class="text-center mb-5">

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
                        "
                    >

                        <i
                            class="
                                fa-solid
                                fa-code
                                me-2
                            "
                        ></i>

                        Technology

                    </span>


                    <h2
                        class="
                            display-6
                            fw-bold
                            mb-2
                        "
                    >

                        Technologies Behind CineBook

                    </h2>


                    <p
                        class="
                            text-body-secondary
                            mb-0
                        "
                    >

                        Frontend, backend and database
                        technologies work together
                        throughout the system.

                    </p>

                </div>


                <div
                    class="
                        row
                        g-4
                        justify-content-center
                    "
                >

                    <?php foreach (
                        $aboutData[
                            'technology'
                        ]
                        as
                        $item
                    ): ?>

                        <div
                            class="
                                col-md-6
                                col-xl-3
                            "
                        >

                            <article
                                class="
                                    card
                                    bg-body-tertiary
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    h-100
                                "
                            >

                                <div
                                    class="
                                        card-body
                                        p-4
                                        text-center
                                    "
                                >

                                    <i
                                        class="
                                            <?= aboutEscape(
                                                $item[
                                                    'icon'
                                                ]
                                            ) ?>
                                            fa-3x
                                            text-warning
                                            mb-3
                                        "
                                    ></i>


                                    <h3
                                        class="
                                            h5
                                            fw-bold
                                            mb-1
                                        "
                                    >

                                        <?= aboutEscape(
                                            $item[
                                                'title'
                                            ]
                                        ) ?>

                                    </h3>


                                    <?php if (
                                        !empty(
                                            $item[
                                                'subtitle'
                                            ]
                                        )
                                    ): ?>

                                        <div
                                            class="
                                                small
                                                text-body-secondary
                                                fw-semibold
                                                mb-3
                                            "
                                        >

                                            <?= aboutEscape(
                                                $item[
                                                    'subtitle'
                                                ]
                                            ) ?>

                                        </div>

                                    <?php endif; ?>


                                    <p
                                        class="
                                            text-body-secondary
                                            small
                                            mb-0
                                        "
                                    >

                                        <?= aboutEscape(
                                            $item[
                                                'description'
                                            ]
                                        ) ?>

                                    </p>

                                </div>

                            </article>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =====================================================
         SECURITY / SYSTEM
    ====================================================== -->

    <?php if (
        !empty(
            $aboutData[
                'security'
            ]
        )
    ): ?>

        <section
            class="
                bg-body-tertiary
                border-top
                border-bottom
                border-secondary-subtle
                py-5
            "
        >

            <div class="container py-lg-3">

                <div
                    class="
                        row
                        g-5
                        align-items-center
                    "
                >


                    <div class="col-lg-4">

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
                            "
                        >

                            <i
                                class="
                                    fa-solid
                                    fa-shield-halved
                                    me-2
                                "
                            ></i>

                            Account & System

                        </span>


                        <h2
                            class="
                                display-6
                                fw-bold
                                mb-3
                            "
                        >

                            Supporting a reliable
                            booking process

                        </h2>


                        <p
                            class="
                                text-body-secondary
                                mb-0
                            "
                        >

                            CineBook includes account,
                            validation and system functions
                            that support the complete
                            reservation process.

                        </p>

                    </div>


                    <div class="col-lg-8">

                        <div class="row g-3">

                            <?php foreach (
                                $aboutData[
                                    'security'
                                ]
                                as
                                $item
                            ): ?>

                                <div class="col-md-6">

                                    <article
                                        class="
                                            card
                                            bg-body
                                            border
                                            border-secondary-subtle
                                            rounded-4
                                            h-100
                                        "
                                    >

                                        <div class="card-body p-4">

                                            <i
                                                class="
                                                    fa-solid
                                                    <?= aboutEscape(
                                                        $item[
                                                            'icon'
                                                        ]
                                                    ) ?>
                                                    text-warning
                                                    fa-xl
                                                    mb-3
                                                "
                                            ></i>


                                            <h3
                                                class="
                                                    h6
                                                    fw-bold
                                                    mb-2
                                                "
                                            >

                                                <?= aboutEscape(
                                                    $item[
                                                        'title'
                                                    ]
                                                ) ?>

                                            </h3>


                                            <p
                                                class="
                                                    text-body-secondary
                                                    small
                                                    mb-0
                                                "
                                            >

                                                <?= aboutEscape(
                                                    $item[
                                                        'description'
                                                    ]
                                                ) ?>

                                            </p>

                                        </div>

                                    </article>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    </div>


                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =====================================================
         FINAL CTA
    ====================================================== -->

    <section class="bg-body py-5">

        <div class="container">

            <div
                class="
                    card
                    bg-body-tertiary
                    border
                    border-warning-subtle
                    rounded-4
                    shadow-sm
                "
            >

                <div
                    class="
                        card-body
                        p-4
                        p-md-5
                    "
                >

                    <div
                        class="
                            row
                            g-4
                            align-items-center
                        "
                    >


                        <div class="col-md-auto">

                            <div
                                class="
                                    bg-warning
                                    text-dark
                                    rounded-circle
                                    d-inline-flex
                                    p-4
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-clapperboard
                                        fa-2x
                                    "
                                ></i>

                            </div>

                        </div>


                        <div class="col-md">

                            <span
                                class="
                                    text-warning
                                    fw-bold
                                    small
                                "
                            >

                                START YOUR MOVIE JOURNEY

                            </span>


                            <h2
                                class="
                                    h3
                                    fw-bold
                                    mt-1
                                    mb-2
                                "
                            >

                                Find your next movie
                                on CineBook

                            </h2>


                            <p
                                class="
                                    text-body-secondary
                                    mb-0
                                "
                            >

                                Browse movies, choose a
                                showtime and select your
                                preferred seats.

                            </p>

                        </div>


                        <div class="col-md-auto">

                            <a
                                href="movies.php"

                                class="
                                    btn
                                    btn-warning
                                    btn-lg
                                    rounded-pill
                                    fw-bold
                                    px-4
                                "
                            >

                                Browse Movies

                                <i
                                    class="
                                        fa-solid
                                        fa-arrow-right
                                        ms-2
                                    "
                                ></i>

                            </a>

                        </div>


                    </div>

                </div>

            </div>

        </div>

    </section>


</main>


<?php

include 'includes/footer.php';

?>