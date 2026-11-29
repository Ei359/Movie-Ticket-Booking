<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'includes/db.php';


/* =========================================================
   HELPERS
========================================================= */

function homeEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function homeCompactNumber(int $number): string
{
    if ($number >= 1000000) {

        $value = $number / 1000000;

        return (
            fmod($value, 1.0) === 0.0
            ? number_format($value, 0)
            : number_format($value, 1)
        ) . 'M+';
    }


    if ($number >= 1000) {

        $value = $number / 1000;

        return (
            fmod($value, 1.0) === 0.0
            ? number_format($value, 0)
            : number_format($value, 1)
        ) . 'K+';
    }


    return number_format($number) . '+';
}


/* =========================================================
   CSRF
========================================================= */

if (empty($_SESSION['home_csrf_token'])) {

    $_SESSION['home_csrf_token'] =
        bin2hex(
            random_bytes(32)
        );
}


/* =========================================================
   FLASH MESSAGES
========================================================= */

$loginSuccess =
    $_SESSION['login_success'] ?? '';

unset(
    $_SESSION['login_success']
);


/* =========================================================
   REGISTRATION SUCCESS FLASH
========================================================= */

$registrationSuccess =
    !empty($_SESSION['registration_success']);

$registeredName =
    (string) (
        $_SESSION['registered_name']
        ?? ''
    );

unset(
    $_SESSION['registration_success'],
    $_SESSION['registered_name'],
    $_SESSION['registered_email']
);


$newsletterFlash =
    $_SESSION['newsletter_flash']
    ?? null;

unset(
    $_SESSION['newsletter_flash']
);

$reviewFlash =
    $_SESSION['review_flash']
    ?? null;

unset(
    $_SESSION['review_flash']
);


/* =========================================================
   NEWSLETTER SUBSCRIPTION
========================================================= */

/* =========================================================
   CUSTOMER REVIEW SUBMISSION
   ========================================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['submit_review'])
) {

    if (empty($_SESSION['customer_id'])) {

        $_SESSION['review_flash'] = [
            'type' => 'error',
            'message' => 'Please login before writing a review.'
        ];

        header('Location: index.php#customerReviews');
        exit;
    }

    /* CSRF validation */
    $token = $_POST['csrf_token'] ?? '';

    if (
        empty($token) ||
        empty($_SESSION['home_csrf_token']) ||
        !hash_equals(
            $_SESSION['home_csrf_token'],
            $token
        )
    ) {

        $_SESSION['review_flash'] = [
            'type' => 'error',
            'message' => 'Your session expired. Please try again.'
        ];

        header('Location: index.php#customerReviews');
        exit;
    }

    $rating = (int) ($_POST['rating'] ?? 0);

    $reviewText = trim(
        (string) ($_POST['review'] ?? '')
    );

    if ($rating < 1 || $rating > 5) {

        $_SESSION['review_flash'] = [
            'type' => 'error',
            'message' => 'Please select a rating from 1 to 5 stars.'
        ];

        header('Location: index.php#customerReviews');
        exit;
    }

    if ($reviewText === '') {

        $_SESSION['review_flash'] = [
            'type' => 'error',
            'message' => 'Please write your review.'
        ];

        header('Location: index.php#customerReviews');
        exit;
    }

    if (mb_strlen($reviewText) > 1000) {

        $_SESSION['review_flash'] = [
            'type' => 'error',
            'message' => 'Your review must be 1000 characters or fewer.'
        ];

        header('Location: index.php#customerReviews');
        exit;
    }

    /*
     * Use the logged-in customer's session name if available.
     * This avoids assuming a particular name column in customers.
     */
    $customerName = trim(
        (string) (
            $_SESSION['customer_name']
            ?? $_SESSION['name']
            ?? $_SESSION['full_name']
            ?? 'CineBook Customer'
        )
    );

    if ($customerName === '') {
        $customerName = 'CineBook Customer';
    }

    try {

        $stmt = $pdo->prepare("
            INSERT INTO customer_reviews
            (
                customer_name,
                customer_role,
                review,
                rating,
                admin_reply,
                status
            )
            VALUES
            (
                ?,
                ?,
                ?,
                ?,
                NULL,
                'Active'
            )
        ");

        $stmt->execute([
            $customerName,
            'CineBook Customer',
            $reviewText,
            $rating
        ]);

        $_SESSION['review_flash'] = [
            'type' => 'success',
            'message' => 'Thank you! Your review has been submitted successfully.'
        ];

        $_SESSION['home_csrf_token'] = bin2hex(
            random_bytes(32)
        );

    } catch (PDOException $e) {

        $_SESSION['review_flash'] = [
            'type' => 'error',
            'message' => 'Your review could not be submitted. Please try again.'
        ];
    }

    header('Location: index.php#customerReviews');
    exit;
}


/* =========================================================
   NEWSLETTER SUBSCRIPTION
   ========================================================= */

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['newsletter_submit'])
) {

    $token =
        $_POST['csrf_token']
        ?? '';

    $email =
        strtolower(
            trim(
                $_POST['newsletter_email']
                    ?? ''
            )
        );


    if (
        empty($token) ||
        !hash_equals(
            $_SESSION['home_csrf_token'],
            $token
        )
    ) {

        $_SESSION['newsletter_flash'] = [
            'type' => 'error',
            'message' =>
            'Your session expired. Please try again.'
        ];
    } elseif (
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        $_SESSION['newsletter_flash'] = [
            'type' => 'error',
            'message' =>
            'Please enter a valid email address.'
        ];
    } elseif (
        strlen($email) > 100
    ) {

        $_SESSION['newsletter_flash'] = [
            'type' => 'error',
            'message' =>
            'Email address is too long.'
        ];
    } else {

        try {

            $stmt =
                $pdo->prepare("
                    SELECT
                        subscriber_id,
                        email,
                        status
                    FROM newsletter_subscribers
                    WHERE LOWER(email) = LOWER(?)
                    LIMIT 1
                ");


            $stmt->execute([
                $email
            ]);


            $subscriber =
                $stmt->fetch(
                    PDO::FETCH_ASSOC
                );


            if ($subscriber) {

                if (
                    strcasecmp(
                        (string) (
                            $subscriber['status']
                            ?? ''
                        ),
                        'Active'
                    ) === 0
                ) {

                    $_SESSION['newsletter_flash'] = [
                        'type' => 'info',
                        'message' =>
                        'This email is already subscribed to CineBook updates.'
                    ];
                } else {

                    $stmt =
                        $pdo->prepare("
                            UPDATE newsletter_subscribers
                            SET
                                email = ?,
                                status = 'Active',
                                subscribed_at = CURRENT_TIMESTAMP,
                                unsubscribed_at = NULL
                            WHERE subscriber_id = ?
                        ");


                    $stmt->execute([
                        $email,
                        $subscriber['subscriber_id']
                    ]);


                    $_SESSION['newsletter_flash'] = [
                        'type' => 'success',
                        'message' =>
                        'Welcome back! Your CineBook subscription is active again.'
                    ];
                }
            } else {

                $stmt =
                    $pdo->prepare("
                        INSERT INTO newsletter_subscribers
                        (
                            email,
                            status
                        )
                        VALUES
                        (
                            ?,
                            'Active'
                        )
                    ");


                $stmt->execute([
                    $email
                ]);


                $_SESSION['newsletter_flash'] = [
                    'type' => 'success',
                    'message' =>
                    'Thank you! You are now subscribed to CineBook updates.'
                ];
            }
        } catch (PDOException $e) {

            $_SESSION['newsletter_flash'] = [
                'type' => 'error',
                'message' =>
                'Subscription could not be completed. Please try again.'
            ];
        }
    }


    $_SESSION['home_csrf_token'] =
        bin2hex(
            random_bytes(32)
        );


    header(
        'Location: index.php#newsletter'
    );

    exit;
}


/* =========================================================
   NOW SHOWING
========================================================= */

$stmt =
    $pdo->prepare("
        SELECT *
        FROM movies
        WHERE status = 'Now Showing'
        ORDER BY created_at DESC
        LIMIT 6
    ");

$stmt->execute();

$movies =
    $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );


/* =========================================================
   COMING SOON
========================================================= */

$stmt =
    $pdo->prepare("
        SELECT *
        FROM movies
        WHERE status = 'Coming Soon'
        ORDER BY release_date ASC
    ");

$stmt->execute();

$comingMovies =
    $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );


/* =========================================================
   STATISTICS
========================================================= */


/* =========================================================
   NOW SHOWING COUNT
========================================================= */

$stmt =
    $pdo->prepare("
        SELECT COUNT(*)
        FROM movies
        WHERE status = 'Now Showing'
    ");

$stmt->execute();

$nowShowing =
    (int) $stmt->fetchColumn();


/* =========================================================
   REAL CUSTOMER COUNT
========================================================= */

$stmt =
    $pdo->prepare("
        SELECT COUNT(*)
        FROM customers
    ");

$stmt->execute();

$totalCustomers =
    (int) $stmt->fetchColumn();


$formattedCustomers =
    homeCompactNumber(
        $totalCustomers
    );


/* =========================================================
   HOMEPAGE CUSTOMER REVIEWS COUNT
   Uses customer_reviews because this is the same
   source used by the "What Our Customers Say" section.
========================================================= */

$stmt =
    $pdo->prepare("
        SELECT COUNT(*)
        FROM customer_reviews
        WHERE status = 'Active'
    ");

$stmt->execute();

$totalReviews =
    (int) $stmt->fetchColumn();


$formattedReviews =
    homeCompactNumber(
        $totalReviews
    );


/* =========================================================
   HOMEPAGE AVERAGE RATING
   Uses the same active customer review source.
========================================================= */

$stmt =
    $pdo->prepare("
        SELECT AVG(rating)
        FROM customer_reviews
        WHERE status = 'Active'
    ");

$stmt->execute();

$averageRatingValue =
    $stmt->fetchColumn();


$averageRating =
    $averageRatingValue !== null
    ? number_format(
        (float) $averageRatingValue,
        1
    )
    : null;


/* =========================================================
   AVAILABLE SHOWTIMES
   ONLY NOW SHOWING + FUTURE SHOWTIMES
========================================================= */

$stmt =
    $pdo->prepare("
        SELECT COUNT(*)
        FROM showtimes s
        INNER JOIN movies m
            ON m.movie_id = s.movie_id
        WHERE m.status = 'Now Showing'
          AND TIMESTAMP(
                s.show_date,
                s.show_time
              ) >= NOW()
    ");

$stmt->execute();

$upcomingShowtimes =
    (int) $stmt->fetchColumn();


/* =========================================================
   HERO SLIDERS
========================================================= */

$stmt =
    $pdo->prepare("
        SELECT *
        FROM sliders
        WHERE status = 'Active'
        ORDER BY sort_order ASC
        LIMIT 3
    ");

$stmt->execute();

$sliders =
    $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );

/* =========================================================
   HOMEPAGE SECTIONS
========================================================= */

$stmt =
    $pdo->prepare("
        SELECT *
        FROM homepage_sections
        ORDER BY id ASC
    ");

$stmt->execute();

$sections =
    $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );


$infoSection = null;

$searchSection = null;


foreach ($sections as $section) {

    if (
        ($section['type'] ?? '') === 'info' &&
        $infoSection === null
    ) {

        $infoSection =
            $section;
    }


    if (
        ($section['type'] ?? '') === 'search' &&
        $searchSection === null
    ) {

        $searchSection =
            $section;
    }
}


if (!$infoSection) {

    $infoSection = [

        'title' =>
        'Find Your Next Movie',

        'description' =>
        'Browse movies, check showtimes and reserve your favourite seats.'

    ];
}


if (!$searchSection) {

    $searchSection = [

        'placeholder' =>
        'Search movie title...',

        'button_text' =>
        'Search',

        'button_icon' =>
        'fa-solid fa-magnifying-glass'

    ];
}


/* =========================================================
   FEATURED MOVIES
========================================================= */

$stmt =
    $pdo->prepare("
        SELECT *
        FROM movies
        WHERE status = 'Now Showing'
        ORDER BY created_at DESC
        LIMIT 12
    ");

$stmt->execute();

$featuredMovies =
    $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );


/* =========================================================
   BOOKING STEPS
========================================================= */

$stmt =
    $pdo->prepare("
        SELECT *
        FROM booking_steps
        WHERE status = 'Active'
        ORDER BY sort_order ASC
    ");

$stmt->execute();

$bookingSteps =
    $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );


$bookingSteps =
    array_slice(
        $bookingSteps,
        0,
        4
    );


/* =========================================================
   WHY CHOOSE CINEBOOK
========================================================= */

$stmt =
    $pdo->prepare("
        SELECT *
        FROM why_choose_us
        WHERE status = 'Active'
        ORDER BY sort_order ASC
    ");

$stmt->execute();

$whyChoose =
    $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );


$whyChoose =
    array_slice(
        $whyChoose,
        0,
        3
    );


/* =========================================================
   CUSTOMER REVIEWS
========================================================= */

$stmt =
    $pdo->prepare("
        SELECT
            review_id,
            customer_name,
            customer_role,
            review,
            rating,
            admin_reply,
            sort_order,
            status
        FROM customer_reviews
        WHERE status = 'Active'
        ORDER BY sort_order ASC, review_id ASC
    ");

$stmt->execute();

$allTestimonials =
    $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );

$testimonials =
    array_slice(
        $allTestimonials,
        0,
        3
    );

$totalTestimonials =
    count(
        $allTestimonials
    );


$totalReplies =
    count(
        array_filter(
            $allTestimonials,
            static function (array $review): bool {
                return trim(
                    (string) ($review['admin_reply'] ?? '')
                ) !== '';
            }
        )
    );



/* =========================================================
   CTA
========================================================= */

$stmt =
    $pdo->prepare("
        SELECT *
        FROM call_to_action
        WHERE status = 'Active'
        LIMIT 1
    ");

$stmt->execute();

$cta =
    $stmt->fetch(
        PDO::FETCH_ASSOC
    );


if (!$cta) {

    $cta = [

        'title' =>
        'Ready For Your Next Movie?',

        'description' =>
        'Book your favourite movie tickets today.',

        'button_link' =>
        'movies.php',

        'button_text' =>
        'Book Tickets Now'

    ];
}


/* =========================================================
   NEWSLETTER
========================================================= */

$stmt =
    $pdo->prepare("
        SELECT *
        FROM newsletter_section
        WHERE status = 'Active'
        LIMIT 1
    ");

$stmt->execute();

$newsletter =
    $stmt->fetch(
        PDO::FETCH_ASSOC
    );


if (!$newsletter) {

    $newsletter = [

        'title' =>
        'Stay Updated',

        'description' =>
        'Subscribe for the latest movie updates.',

        'placeholder' =>
        'Enter your email',

        'button_text' =>
        'Subscribe'

    ];
}


/* =========================================================
   CHECK LOGGED-IN CUSTOMER NEWSLETTER STATUS
========================================================= */

$loggedInEmailSubscribed = false;


if (!empty($_SESSION['customer_id'])) {

    try {

        $stmt =
            $pdo->prepare("
                SELECT COUNT(*)
                FROM customers c
                INNER JOIN newsletter_subscribers ns
                    ON LOWER(TRIM(ns.email))
                     = LOWER(TRIM(c.email))
                WHERE c.customer_id = ?
                  AND ns.status = 'Active'
            ");


        $stmt->execute([
            (int) $_SESSION['customer_id']
        ]);


        $loggedInEmailSubscribed =
            (int) $stmt->fetchColumn() > 0;
    } catch (PDOException $e) {

        $loggedInEmailSubscribed = false;
    }
}


/* =========================================================
   NORMAL MOVIE CARD
========================================================= */

function homeMovieCard(
    array $movie
): void {
?>

    <div class="col">

        <a href="movies.php?id=<?= (int)$movie['movie_id'] ?>"
            class="text-decoration-none d-block h-100">

            <div
                class="
                    card
                    movie-card
                    h-100
                    border-0
                    shadow-sm
                    rounded-4
                    overflow-hidden
                    bg-body
                ">

                <img
                    src="uploads/posters/<?= homeEscape(
                                                $movie['poster'] ?? ''
                                            ) ?>"
                    alt="<?= homeEscape(
                                $movie['title']
                                    ?? 'Movie Poster'
                            ) ?>"
                    class="
                        card-img-top
                        w-100
                        object-fit-cover
                    "
                    height="285"
                    loading="lazy">


                <div
                    class="
                        card-body
                        text-center
                        p-2
                    ">

                    <h6
                        class="
                            fw-semibold
                            text-body
                            text-truncate
                            mb-0
                        "
                        title="<?= homeEscape(
                                    $movie['title'] ?? ''
                                ) ?>">

                        <?= homeEscape(
                            $movie['title'] ?? ''
                        ) ?>

                    </h6>

                </div>

            </div>

        </a>

    </div>

<?php
}


/* =========================================================
   FEATURED MOVIE CARD
========================================================= */

function featuredMovieCard(
    array $movie
): void {
?>

    <div
        class="
            flex-shrink-0
            col-5
            col-sm-4
            col-md-3
            col-lg-2
        "
        data-featured-card>

        <a href="movies.php?id=<?= (int)$movie['movie_id'] ?>"
            class="text-decoration-none d-block h-100">

            <div
                class="
                    card
                    movie-card
                    h-100
                    border-0
                    shadow-sm
                    rounded-4
                    overflow-hidden
                    bg-body
                ">

                <img
                    src="uploads/posters/<?= homeEscape(
                                                $movie['poster'] ?? ''
                                            ) ?>"
                    alt="<?= homeEscape(
                                $movie['title']
                                    ?? 'Movie Poster'
                            ) ?>"
                    class="
                        card-img-top
                        w-100
                        object-fit-cover
                    "
                    height="240"
                    loading="lazy">


                <div
                    class="
                        card-body
                        text-center
                        p-2
                    ">

                    <h6
                        class="
                            fw-semibold
                            text-body
                            text-truncate
                            mb-0
                        "
                        title="<?= homeEscape(
                                    $movie['title'] ?? ''
                                ) ?>">

                        <?= homeEscape(
                            $movie['title'] ?? ''
                        ) ?>

                    </h6>

                </div>

            </div>

        </a>

    </div>

<?php
}


/* =========================================================
   HEADER + NAVBAR
========================================================= */

include 'includes/header.php';

include 'includes/navbar.php';

?>


<!-- =========================================================
     HERO
========================================================= -->

<section class="bg-body">

    <?php if (!empty($sliders)): ?>

        <div
            id="heroSlider"
            class="
                carousel
                slide
                carousel-fade
            "
            data-bs-ride="carousel"
            data-bs-interval="5000"
            data-bs-wrap="true"
            data-bs-touch="true"
            data-bs-pause="false">


            <!-- =================================================
                 INDICATORS
            ================================================== -->

            <?php if (count($sliders) > 1): ?>

                <div class="carousel-indicators">

                    <?php foreach (
                        $sliders
                        as
                        $index => $slide
                    ): ?>

                        <button
                            type="button"

                            data-bs-target="#heroSlider"

                            data-bs-slide-to="<?= (int) $index ?>"

                            data-hero-index="<?= (int) $index ?>"

                            class="<?= $index === 0
                                        ? 'active'
                                        : ''
                                    ?>"

                            <?= $index === 0
                                ? 'aria-current="true"'
                                : ''
                            ?>

                            aria-label="Slide <?= (int) $index + 1 ?>"></button>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>


            <!-- =================================================
                 SLIDES
            ================================================== -->

            <div class="carousel-inner">

                <?php foreach (
                    $sliders
                    as
                    $index => $slide
                ): ?>

                    <div
                        class="
                            carousel-item

                            <?= $index === 0
                                ? 'active'
                                : ''
                            ?>
                        ">

                        <!-- =========================================
                             IMAGE
                        ========================================== -->

                        <img
                            src="uploads/images/<?= homeEscape(
                                                    $slide['image']
                                                        ?? ''
                                                ) ?>"

                            alt="<?= homeEscape(
                                        $slide['title']
                                            ?? 'CineBook'
                                    ) ?>"

                            class="
                                d-block
                                w-100
                                object-fit-cover
                            "

                            height="560"

                            <?= $index === 0
                                ? 'fetchpriority="high"'
                                : 'loading="lazy"'
                            ?>>


                        <!-- =========================================
                             CAPTION
                        ========================================== -->

                        <div
                            class="
                                carousel-caption
                                start-0
                                end-0
                                bottom-0
                                text-start
                                p-0
                            ">

                            <div
                                class="
                                    container
                                    pb-4
                                    pb-lg-5
                                ">

                                <div class="row">

                                    <div
                                        class="
                                            col-lg-7
                                            col-xl-6
                                        ">

                                        <div
                                            class="
                                                bg-dark
                                                bg-opacity-75
                                                rounded-4
                                                p-4
                                                p-lg-5
                                            ">


                                            <!-- BADGE -->

                                            <span
                                                class="
                                                    badge
                                                    bg-warning
                                                    text-dark
                                                    rounded-pill
                                                    mb-3
                                                ">

                                                <i
                                                    class="
                                                        fa-solid
                                                        fa-clapperboard
                                                        me-2
                                                    "></i>

                                                CineBook Cinema

                                            </span>


                                            <!-- TITLE -->

                                            <h1
                                                class="
                                                    display-5
                                                    fw-bold
                                                    text-white
                                                    mb-3
                                                ">

                                                <?= homeEscape(
                                                    $slide['title']
                                                        ?? ''
                                                ) ?>


                                                <?php if (
                                                    !empty($slide['highlight'])
                                                ): ?>

                                                    <span
                                                        class="
                                                            text-warning
                                                        ">

                                                        <?= homeEscape(
                                                            $slide['highlight']
                                                        ) ?>

                                                    </span>

                                                <?php endif; ?>

                                            </h1>


                                            <!-- DESCRIPTION -->

                                            <p
                                                class="
                                                    lead
                                                    text-white-50
                                                    mb-4
                                                ">

                                                <?= homeEscape(
                                                    $slide['description']
                                                        ?? ''
                                                ) ?>

                                            </p>


                                            <!-- BUTTONS -->

                                            <div
                                                class="
                                                    d-flex
                                                    flex-wrap
                                                    gap-2
                                                    hero-buttons
                                                ">


                                                <?php if (
                                                    !empty($slide['button1_text'])
                                                ): ?>

                                                    <a
                                                        href="<?= homeEscape(
                                                                    $slide['button1_link']
                                                                        ?? 'movies.php'
                                                                ) ?>"

                                                        class="
                                                            btn
                                                            btn-warning
                                                            btn-lg
                                                            rounded-pill
                                                            px-4
                                                            fw-semibold
                                                            position-relative
                                                        "

                                                        style="
                                                            z-index:20;
                                                        ">

                                                        <i
                                                            class="
                                                                fa-solid
                                                                fa-ticket
                                                                me-2
                                                            "></i>

                                                        <?= homeEscape(
                                                            $slide['button1_text']
                                                        ) ?>

                                                    </a>

                                                <?php endif; ?>


                                                <?php if (
                                                    !empty($slide['button2_text'])
                                                ): ?>

                                                    <a
                                                        href="<?= homeEscape(
                                                                    $slide['button2_link']
                                                                        ?? 'showtimes.php'
                                                                ) ?>"

                                                        class="
                                                            btn
                                                            btn-outline-light
                                                            btn-lg
                                                            rounded-pill
                                                            px-4
                                                            position-relative
                                                        "

                                                        style="
                                                            z-index:20;
                                                        ">

                                                        <?= homeEscape(
                                                            $slide['button2_text']
                                                        ) ?>

                                                    </a>

                                                <?php endif; ?>


                                            </div>

                                        </div>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>


            <!-- =================================================
                 CONTROLS
            ================================================== -->

            <?php if (count($sliders) > 1): ?>


                <!-- PREVIOUS -->

                <button
                    id="heroPrev"

                    type="button"

                    class="
                        carousel-control-prev
                    "

                    data-bs-target="#heroSlider"

                    data-bs-slide="prev"

                    aria-label="Previous slide">

                    <span
                        class="
                            carousel-control-prev-icon
                        "
                        aria-hidden="true"></span>

                    <span class="visually-hidden">

                        Previous

                    </span>

                </button>


                <!-- NEXT -->

                <button
                    id="heroNext"

                    type="button"

                    class="
                        carousel-control-next
                    "

                    data-bs-target="#heroSlider"

                    data-bs-slide="next"

                    aria-label="Next slide">

                    <span
                        class="
                            carousel-control-next-icon
                        "
                        aria-hidden="true"></span>

                    <span class="visually-hidden">

                        Next

                    </span>

                </button>


            <?php endif; ?>

        </div>


    <?php else: ?>


        <!-- =====================================================
             NO HERO
        ====================================================== -->

        <div class="container py-5">

            <div
                class="
                    bg-body-tertiary
                    rounded-4
                    text-center
                    p-5
                ">

                <span
                    class="
                        badge
                        bg-warning
                        text-dark
                        rounded-pill
                        mb-3
                    ">

                    CineBook Cinema

                </span>


                <h1
                    class="
                        display-5
                        fw-bold
                        text-body
                    ">

                    Your Cinema Experience Starts Here

                </h1>


                <p
                    class="
                        lead
                        text-body-secondary
                        mb-4
                    ">

                    Discover movies, check showtimes
                    and reserve your favourite seats.

                </p>


                <a
                    href="movies.php"

                    class="
                        btn
                        btn-warning
                        btn-lg
                        rounded-pill
                        px-4
                    ">

                    Browse Movies

                </a>

            </div>

        </div>

    <?php endif; ?>

</section>



<!-- =========================================================
     COMPACT SEARCH
========================================================= -->

<section
    class="
        bg-body-tertiary
        py-4
        border-bottom
    ">

    <div class="container">

        <div
            class="
                row
                align-items-center
                g-3
            ">

            <div class="col-lg-4">

                <h5
                    class="
                        fw-bold
                        text-body
                        mb-1
                    ">

                    <i
                        class="
                            fa-solid
                            fa-magnifying-glass
                            text-warning
                            me-2
                        "></i>


                    <?= homeEscape(
                        $infoSection['title']
                            ?? 'Find Your Next Movie'
                    ) ?>

                </h5>


                <p
                    class="
                        text-body-secondary
                        small
                        mb-0
                    ">

                    <?= homeEscape(
                        $infoSection['description']
                            ?? ''
                    ) ?>

                </p>

            </div>


            <div class="col-lg-8">

                <form
                    action="movies.php"
                    method="GET">

                    <div
                        class="
                            input-group
                            input-group-lg
                            shadow-sm
                        ">

                        <input
                            type="search"
                            name="search"
                            class="
                                form-control
                                bg-body
                                text-body
                            "
                            placeholder="<?= homeEscape(
                                                $searchSection['placeholder']
                                                    ?? 'Search movie title...'
                                            ) ?>"
                            required>


                        <button
                            type="submit"
                            class="
                                btn
                                btn-warning
                                fw-semibold
                                px-4
                            ">

                            <i
                                class="<?= homeEscape(
                                            $searchSection['button_icon']
                                                ?? 'fa-solid fa-magnifying-glass'
                                        ) ?> me-2"></i>


                            <?= homeEscape(
                                $searchSection['button_text']
                                    ?? 'Search'
                            ) ?>

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

</section>



<!-- =========================================================
     FEATURED MOVIES
========================================================= -->

<section class="bg-body py-5">

    <div class="container">

        <div
            class="
                d-flex
                flex-column
                flex-md-row
                justify-content-between
                align-items-md-end
                gap-3
                mb-4
            ">

            <div>

                <span
                    class="
                        text-warning
                        fw-bold
                        small
                        text-uppercase
                    ">

                    Featured

                </span>


                <h2
                    class="
                        fw-bold
                        text-body
                        mb-1
                    ">

                    Featured Movies

                </h2>


                <p
                    class="
                        text-body-secondary
                        mb-0
                    ">

                    Popular movies showing now.

                </p>

            </div>


            <div
                class="
                    d-flex
                    align-items-center
                    gap-2
                ">

                <button
                    type="button"
                    id="featuredPrev"
                    class="
                        btn
                        btn-outline-warning
                        rounded-circle
                    "
                    aria-label="Previous movies">

                    <i
                        class="
                            fa-solid
                            fa-chevron-left
                        "></i>

                </button>


                <button
                    type="button"
                    id="featuredNext"
                    class="
                        btn
                        btn-outline-warning
                        rounded-circle
                    "
                    aria-label="Next movies">

                    <i
                        class="
                            fa-solid
                            fa-chevron-right
                        "></i>

                </button>


                <a
                    href="movies.php"
                    class="
                        btn
                        btn-warning
                        rounded-pill
                        px-4
                        fw-semibold
                    ">

                    View All

                </a>

            </div>

        </div>


        <?php if (!empty($featuredMovies)): ?>

            <div
                id="featuredMovieScroll"
                class="
                    d-flex
                    flex-nowrap
                    gap-3
                    overflow-hidden
                    pb-2
                ">

                <?php foreach ($featuredMovies as $movie): ?>

                    <?php featuredMovieCard($movie); ?>

                <?php endforeach; ?>

            </div>


        <?php else: ?>

            <div
                class="
                    alert
                    alert-secondary
                    rounded-4
                ">

                No featured movies are currently available.

            </div>

        <?php endif; ?>

    </div>

</section>



<!-- =========================================================
     NOW SHOWING
========================================================= -->

<section
    id="nowShowing"
    class="
        bg-body-tertiary
        py-5
        border-top
        border-bottom
    ">

    <div class="container">

        <div
            class="
                d-flex
                flex-column
                flex-md-row
                justify-content-between
                align-items-md-end
                gap-3
                mb-4
            ">

            <div>

                <span
                    class="
                        badge
                        bg-danger
                        text-white
                        rounded-pill
                        mb-2
                    ">

                    <i
                        class="
                            fa-solid
                            fa-circle-play
                            me-1
                        "></i>

                    Now Playing

                </span>


                <h2
                    class="
                        fw-bold
                        text-body
                        mb-1
                    ">

                    Now Showing

                </h2>


                <p
                    class="
                        text-body-secondary
                        mb-0
                    ">

                    Choose a movie and book your seat.

                </p>

            </div>


            <a
                href="showtimes.php"
                class="
                    btn
                    btn-outline-warning
                    rounded-pill
                    px-4
                ">

                <i
                    class="
                        fa-solid
                        fa-clock
                        me-2
                    "></i>

                View Showtimes

            </a>

        </div>


        <?php if (!empty($movies)): ?>

            <div
                class="
                    row
                    row-cols-2
                    row-cols-sm-3
                    row-cols-md-4
                    row-cols-lg-5
                    row-cols-xl-6
                    g-3
                ">

                <?php foreach ($movies as $movie): ?>

                    <?php homeMovieCard($movie); ?>

                <?php endforeach; ?>

            </div>


        <?php else: ?>

            <div
                class="
                    alert
                    alert-secondary
                    rounded-4
                ">

                No movies are currently showing.

            </div>

        <?php endif; ?>

    </div>

</section>



<!-- =========================================================
     COMING SOON MOVIES
========================================================= -->

<section class="bg-body py-5">

    <div class="container">

        <div
            class="
                d-flex
                flex-column
                flex-md-row
                justify-content-between
                align-items-md-end
                gap-3
                mb-4
            ">

            <div>

                <span
                    class="
                        text-warning
                        fw-bold
                        small
                        text-uppercase
                    ">

                    Up Next

                </span>


                <h2
                    class="
                        fw-bold
                        text-body
                        mb-1
                    ">

                    Coming Soon

                </h2>


                <p
                    class="
                        text-body-secondary
                        mb-0
                    ">

                    See what's arriving next at CineBook.

                </p>

            </div>


            <a
                href="movies.php"
                class="
                    btn
                    btn-outline-warning
                    rounded-pill
                    px-4
                ">

                Explore Movies

            </a>

        </div>


        <?php if (!empty($comingMovies)): ?>

            <div
                class="
                    row
                    row-cols-2
                    row-cols-sm-3
                    row-cols-md-4
                    row-cols-lg-5
                    row-cols-xl-6
                    g-3
                ">

                <?php foreach ($comingMovies as $movie): ?>

                    <?php homeMovieCard($movie); ?>

                <?php endforeach; ?>

            </div>


        <?php else: ?>

            <div
                class="
                    alert
                    alert-secondary
                    rounded-4
                ">

                No coming-soon movies are currently available.

            </div>

        <?php endif; ?>

    </div>

</section>



<!-- =========================================================
     QUICK STATS
========================================================= -->

<section
    class="
        bg-body-tertiary
        py-4
        border-top
        border-bottom
        border-secondary-subtle
    ">

    <div class="container">

        <div
            class="
                row
                row-cols-2
                row-cols-md-3
                row-cols-xl-5
                g-4
                align-items-center
                justify-content-center
            ">


            <!-- NOW SHOWING -->

            <div class="col">

                <div
                    class="
                        d-flex
                        justify-content-center
                        align-items-center
                        gap-3
                    ">

                    <span
                        class="
                            d-inline-flex
                            align-items-center
                            justify-content-center
                            bg-warning-subtle
                            text-warning-emphasis
                            rounded-circle
                            flex-shrink-0
                        "
                        style="
                            width:48px;
                            height:48px;
                        ">

                        <i
                            class="
                                fa-solid
                                fa-film
                                fa-lg
                            "></i>

                    </span>


                    <div>

                        <div
                            class="
                                fs-4
                                fw-bold
                                text-body
                                lh-1
                                mb-1
                            ">

                            <?= number_format(
                                $nowShowing
                            ) ?>

                        </div>


                        <small class="text-body-secondary">

                            Now Showing

                        </small>

                    </div>

                </div>

            </div>



            <!-- CUSTOMERS -->

            <div class="col">

                <div
                    class="
                        d-flex
                        justify-content-center
                        align-items-center
                        gap-3
                    ">

                    <span
                        class="
                            d-inline-flex
                            align-items-center
                            justify-content-center
                            bg-body
                            text-success
                            border
                            border-secondary-subtle
                            rounded-circle
                            flex-shrink-0
                        "
                        style="
                            width:48px;
                            height:48px;
                        ">

                        <i
                            class="
                                fa-solid
                                fa-users
                                fa-lg
                            "></i>

                    </span>


                    <div>

                        <div
                            class="
                                fs-4
                                fw-bold
                                text-body
                                lh-1
                                mb-1
                            ">

                            <?= homeEscape(
                                $formattedCustomers
                            ) ?>

                        </div>


                        <small class="text-body-secondary">

                            Customers

                        </small>

                    </div>

                </div>

            </div>



            <!-- REVIEWS -->

            <div class="col">

                <div
                    class="
                        d-flex
                        justify-content-center
                        align-items-center
                        gap-3
                    ">

                    <span
                        class="
                            d-inline-flex
                            align-items-center
                            justify-content-center
                            bg-body
                            text-primary
                            border
                            border-secondary-subtle
                            rounded-circle
                            flex-shrink-0
                        "
                        style="
                            width:48px;
                            height:48px;
                        ">

                        <i
                            class="
                                fa-solid
                                fa-comments
                                fa-lg
                            "></i>

                    </span>


                    <div>

                        <div
                            class="
                                fs-4
                                fw-bold
                                text-body
                                lh-1
                                mb-1
                            ">

                            <?= homeEscape(
                                $formattedReviews
                            ) ?>

                        </div>


                        <small class="text-body-secondary">

                            Reviews

                        </small>

                    </div>

                </div>

            </div>


            <!-- RATING -->

            <div class="col">

                <div
                    class="
                        d-flex
                        justify-content-center
                        align-items-center
                        gap-3
                    ">

                    <span
                        class="
                            d-inline-flex
                            align-items-center
                            justify-content-center
                            bg-warning-subtle
                            text-warning-emphasis
                            border
                            border-warning-subtle
                            rounded-circle
                            flex-shrink-0
                        "
                        style="
                            width:48px;
                            height:48px;
                        ">

                        <i
                            class="
                                fa-solid
                                fa-star
                                fa-lg
                            "></i>

                    </span>


                    <div>

                        <div
                            class="
                                fs-4
                                fw-bold
                                text-body
                                lh-1
                                mb-1
                            ">

                            <?php if (
                                $averageRating !== null
                            ): ?>

                                <?= homeEscape(
                                    $averageRating
                                ) ?>/5

                            <?php else: ?>

                                N/A

                            <?php endif; ?>

                        </div>


                        <small class="text-body-secondary">

                            Rating

                        </small>

                    </div>

                </div>

            </div>


        </div>

    </div>

</section>



<!-- =========================================================
     BOOKING EXPERIENCE
========================================================= -->

<section
    class="
        bg-body-tertiary
        py-5
        border-top
        border-bottom
    ">

    <div class="container">

        <div
            class="
                d-flex
                flex-column
                flex-lg-row
                justify-content-between
                align-items-lg-end
                gap-3
                mb-4
            ">

            <div>

                <span
                    class="
                        text-warning
                        fw-bold
                        small
                        text-uppercase
                    ">

                    Simple Booking

                </span>


                <h2
                    class="
                        fw-bold
                        text-body
                        mt-1
                        mb-2
                    ">

                    How To Book Your Ticket

                </h2>


                <p
                    class="
                        text-body-secondary
                        mb-0
                    ">

                    Four easy steps from choosing your movie
                    to enjoying your seat.

                </p>

            </div>

        </div>


        <?php if (!empty($bookingSteps)): ?>

            <div
                class="
                    bg-body
                    border
                    rounded-4
                    shadow-sm
                    p-4
                    p-lg-5
                ">

                <div class="row g-0">

                    <?php foreach (
                        $bookingSteps as $index => $step
                    ): ?>

                        <div
                            class="
                                col-6
                                col-lg-3

                                <?= $index < count($bookingSteps) - 1
                                    ? 'border-lg-end'
                                    : ''
                                ?>
                            ">

                            <div
                                class="
                                    h-100
                                    text-center
                                    px-2
                                    px-lg-4
                                    py-3
                                ">

                                <div
                                    class="
                                        text-warning
                                        fw-bold
                                        small
                                        mb-3
                                    ">

                                    0<?= homeEscape(
                                            $step['step_number']
                                                ?? ($index + 1)
                                        ) ?>

                                </div>


                                <span
                                    class="
                                        d-inline-flex
                                        align-items-center
                                        justify-content-center
                                        bg-warning-subtle
                                        text-warning
                                        rounded-circle
                                        mb-3
                                    "
                                    style="
                                        width:62px;
                                        height:62px;
                                    ">

                                    <i
                                        class="
                                            fa-solid
                                            <?= homeEscape(
                                                $step['icon']
                                                    ?? 'fa-ticket'
                                            ) ?>
                                            fa-xl
                                        "></i>

                                </span>


                                <h5
                                    class="
                                        fw-bold
                                        text-body
                                        mb-2
                                    ">

                                    <?= homeEscape(
                                        $step['title']
                                            ?? ''
                                    ) ?>

                                </h5>


                                <p
                                    class="
                                        text-body-secondary
                                        small
                                        mb-0
                                    ">

                                    <?= homeEscape(
                                        $step['description']
                                            ?? ''
                                    ) ?>

                                </p>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

        <?php endif; ?>



        <?php if (!empty($whyChoose)): ?>

            <?php

            $whyItems =
                array_slice(
                    $whyChoose,
                    0,
                    3
                );


            $defaultIcons = [
                'fa-bolt',
                'fa-shield-halved',
                'fa-chair'
            ];

            ?>


            <div
                class="
                    d-flex
                    flex-column
                    flex-md-row
                    justify-content-between
                    align-items-md-end
                    gap-3
                    mt-5
                    mb-3
                ">

                <div>

                    <span
                        class="
                            text-warning
                            fw-bold
                            small
                            text-uppercase
                        ">

                        Why CineBook?

                    </span>


                    <h3
                        class="
                            fw-bold
                            text-body
                            mt-1
                            mb-1
                        ">

                        A Better Booking Experience

                    </h3>


                    <p
                        class="
                            text-body-secondary
                            mb-0
                        ">

                        Simple features that make movie booking easier.

                    </p>

                </div>

            </div>



            <div class="row g-3">

                <?php foreach (
                    $whyItems as $index => $item
                ): ?>

                    <?php

                    $icon =
                        !empty($item['icon'])
                        ? $item['icon']
                        : $defaultIcons[$index % count($defaultIcons)];

                    ?>


                    <div class="col-md-4">

                        <div
                            class="
                                bg-body
                                border
                                rounded-4
                                p-4
                                h-100
                            ">

                            <div
                                class="
                                    d-flex
                                    align-items-start
                                    gap-3
                                ">

                                <span
                                    class="
                                        d-inline-flex
                                        align-items-center
                                        justify-content-center
                                        bg-warning
                                        text-dark
                                        rounded-circle
                                        flex-shrink-0
                                    "
                                    style="
                                        width:48px;
                                        height:48px;
                                    ">

                                    <i
                                        class="
                                            fa-solid
                                            <?= homeEscape(
                                                $icon
                                            ) ?>
                                        "></i>

                                </span>


                                <div>

                                    <h5
                                        class="
                                            fw-bold
                                            text-body
                                            mb-1
                                        ">

                                        <?= homeEscape(
                                            $item['title']
                                                ?? ''
                                        ) ?>

                                    </h5>


                                    <p
                                        class="
                                            text-body-secondary
                                            small
                                            mb-0
                                        ">

                                        <?= homeEscape(
                                            $item['description']
                                                ?? ''
                                        ) ?>

                                    </p>

                                </div>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


    </div>

</section>



<!-- =========================================================
     CUSTOMER REVIEWS
========================================================= -->

<section id="customerReviews" class="bg-body-tertiary py-5 border-top border-bottom">
    <div class="container">

        <div class="text-center mb-5">
            <span class="text-warning fw-bold small text-uppercase">Customer Reviews</span>
            <h2 class="fw-bold text-body mt-1 mb-2">What Our Customers Say</h2>
            <p class="text-body-secondary mb-0">Real experiences from CineBook customers.</p>
        </div>

        <!-- =====================================================
             WRITE A REVIEW
        ====================================================== -->

        <div class="card bg-body border border-secondary-subtle rounded-4 shadow-sm mb-5">

            <div class="card-body p-4 p-lg-5">

                <div class="text-center mb-4">
                    <div class="text-warning fw-bold small text-uppercase mb-2">
                        Share Your Experience
                    </div>

                    <h3 class="h4 fw-bold mb-2">
                        Write a Review
                    </h3>

                    <p class="text-body-secondary mb-0">
                        Tell us about your CineBook experience.
                    </p>
                </div>

                <?php if (!empty($reviewFlash)): ?>

                    <?php
                        $reviewFlashType =
                            ($reviewFlash['type'] ?? '') === 'success'
                            ? 'success'
                            : 'danger';
                    ?>

                    <div
                        class="alert alert-<?= homeEscape($reviewFlashType) ?> alert-dismissible fade show"
                        role="alert"
                    >
                        <?= homeEscape($reviewFlash['message'] ?? '') ?>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="alert"
                            aria-label="Close"
                        ></button>
                    </div>

                <?php endif; ?>


                <?php if (!empty($_SESSION['customer_id'])): ?>

                    <form
                        method="POST"
                        action="index.php#customerReviews"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= homeEscape($_SESSION['home_csrf_token']) ?>"
                        >

                        <!-- Rating -->

                        <div class="mb-4">

                            <label class="form-label fw-semibold">
                                Your Rating
                            </label>

                            <div
                                class="d-flex flex-wrap gap-2"
                                role="radiogroup"
                                aria-label="Your rating"
                            >

                                <?php for ($i = 1; $i <= 5; $i++): ?>

                                    <div>

                                        <input
                                            type="radio"
                                            class="btn-check"
                                            name="rating"
                                            id="customerRating<?= $i ?>"
                                            value="<?= $i ?>"
                                            required
                                        >

                                        <label
                                            class="btn btn-outline-warning rounded-circle"
                                            for="customerRating<?= $i ?>"
                                            style="
                                                width:45px;
                                                height:45px;
                                                padding:10px;
                                            "
                                        >
                                            <?= $i ?>
                                        </label>

                                    </div>

                                <?php endfor; ?>

                            </div>

                            <small class="text-body-secondary">
                                Select from 1 to 5 stars.
                            </small>

                        </div>


                        <!-- Review -->

                        <div class="mb-4">

                            <label
                                for="customerReviewText"
                                class="form-label fw-semibold"
                            >
                                Your Review
                            </label>

                            <textarea
                                id="customerReviewText"
                                name="review"
                                class="form-control"
                                rows="5"
                                maxlength="1000"
                                required
                                placeholder="Share your experience with CineBook..."
                            ></textarea>

                            <div class="form-text">
                                Maximum 1000 characters.
                            </div>

                        </div>


                        <!-- Submit -->

                        <div class="text-end">

                            <button
                                type="submit"
                                name="submit_review"
                                value="1"
                                class="btn btn-warning rounded-pill px-4 fw-semibold"
                            >
                                <i class="fa-solid fa-paper-plane me-2"></i>
                                Submit Review
                            </button>

                        </div>

                    </form>

                <?php else: ?>

                    <div class="text-center py-3">

                        <p class="text-body-secondary mb-3">
                            Please login to write a review.
                        </p>

                        <a
                            href="login.php"
                            class="btn btn-warning rounded-pill px-4"
                        >
                            <i class="fa-solid fa-right-to-bracket me-2"></i>
                            Login to Review
                        </a>

                    </div>

                <?php endif; ?>

            </div>

        </div>


        <?php if (!empty($testimonials)): ?>

            <!-- Homepage: first 3 reviews only -->
            <div class="row g-4 justify-content-center">

                <?php foreach ($testimonials as $review): ?>
                    <?php
                        $rating = max(0, min(5, (float) ($review['rating'] ?? 5)));
                        $fullStars = (int) floor($rating);
                        $hasHalfStar = ($rating - $fullStars) >= 0.5;
                    ?>

                    <div class="col-md-6 col-lg-4">
                        <div class="card bg-body border border-secondary-subtle rounded-4 shadow-sm h-100">
                            <div class="card-body p-4 d-flex flex-column">

                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="bg-warning-subtle text-warning rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                                         style="width:46px;height:46px;">
                                        <i class="fa-solid fa-user"></i>
                                    </div>

                                    <div class="min-w-0">
                                        <div class="fw-bold text-body">
                                            <?= homeEscape($review['customer_name'] ?? '') ?>
                                        </div>
                                        <small class="text-body-secondary">
                                            <?= homeEscape($review['customer_role'] ?? 'CineBook Customer') ?>
                                        </small>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                                    <i class="fa-solid fa-quote-left text-warning"></i>

                                    <div class="d-flex align-items-center gap-2">
                                        <div class="text-warning small" aria-label="Rating <?= number_format($rating, 1) ?> out of 5">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <?php if ($i <= $fullStars): ?>
                                                    <i class="fa-solid fa-star"></i>
                                                <?php elseif ($i === $fullStars + 1 && $hasHalfStar): ?>
                                                    <i class="fa-solid fa-star-half-stroke"></i>
                                                <?php else: ?>
                                                    <i class="fa-regular fa-star"></i>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                        </div>

                                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill">
                                            <?= number_format($rating, 1) ?>
                                        </span>
                                    </div>
                                </div>

                                <p class="text-body-secondary mb-0 lh-lg">
                                    “<?= homeEscape($review['review'] ?? '') ?>”
                                </p>

                                <?php if (!empty($review['admin_reply'])): ?>
                                    <div class="mt-4 pt-3 border-top border-secondary-subtle">
                                        <div class="d-flex align-items-start gap-2">
                                            <span class="text-warning mt-1">
                                                <i class="fa-solid fa-reply"></i>
                                            </span>

                                            <div>
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                    <strong class="text-body small">CineBook Team</strong>
                                                    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill">Official Reply</span>
                                                </div>
                                                <p class="text-body-secondary small mb-0 lh-lg">
                                                    <?= homeEscape($review['admin_reply']) ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                            </div>
                        </div>
                    </div>

                <?php endforeach; ?>

            </div>

            <?php if ($totalTestimonials > 3): ?>
                <div class="text-center mt-5">
                    <button type="button"
                            class="btn btn-warning rounded-pill px-4 py-2 fw-semibold shadow-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#allReviewsModal">
                        <i class="fa-solid fa-comments me-2"></i>
                        View All Reviews
                        <span class="badge bg-dark text-white rounded-pill ms-2">
                            <?= number_format($totalTestimonials) ?>
                        </span>
                    </button>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="text-center text-body-secondary py-5">
                <i class="fa-regular fa-comment-dots fa-2x mb-3"></i>
                <p class="mb-0">Customer reviews will appear here.</p>
            </div>
        <?php endif; ?>

    </div>
</section>


<!-- =========================================================
     ALL CUSTOMER REVIEWS MODAL
========================================================= -->

<div class="modal fade"
     id="allReviewsModal"
     tabindex="-1"
     aria-labelledby="allReviewsModalLabel"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content bg-body border border-secondary-subtle rounded-4 shadow-lg">

            <div class="modal-header border-secondary-subtle px-4 py-3">
                <div>
                    <div class="text-warning fw-bold small text-uppercase">Customer Reviews</div>
                    <h4 id="allReviewsModalLabel" class="fw-bold text-body mb-0">What Our Customers Say</h4>
                    <small class="text-body-secondary">
                        <?= number_format($totalTestimonials) ?> total reviews · <?= number_format($totalReplies) ?> official replies
                    </small>
                </div>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close"></button>
            </div>

            <div class="modal-body p-3 p-md-4 p-lg-5">

                <?php if (!empty($allTestimonials)): ?>

                    <!-- Clickable review filters -->
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-4" role="group" aria-label="Review filters">
                        <button type="button"
                                class="btn btn-warning rounded-pill px-3 review-filter-btn active"
                                data-review-filter="all">
                            <i class="fa-solid fa-comments me-2"></i>
                            All Reviews
                            <span class="badge bg-dark text-white rounded-pill ms-1">
                                <?= number_format($totalTestimonials) ?>
                            </span>
                        </button>

                        <button type="button"
                                class="btn btn-outline-warning rounded-pill px-3 review-filter-btn"
                                data-review-filter="replied">
                            <i class="fa-solid fa-reply me-2"></i>
                            Replies
                            <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill ms-1">
                                <?= number_format($totalReplies) ?>
                            </span>
                        </button>

                    </div>

                    <div id="reviewFilterSummary" class="small text-body-secondary mb-3" aria-live="polite">
                        Showing all <?= number_format($totalTestimonials) ?> reviews.
                    </div>

                    <div id="modalReviewsList">

                        <?php foreach ($allTestimonials as $review): ?>
                            <?php
                                $rating = max(0, min(5, (float) ($review['rating'] ?? 5)));
                                $fullStars = (int) floor($rating);
                                $hasHalfStar = ($rating - $fullStars) >= 0.5;
                                $hasAdminReply = trim((string) ($review['admin_reply'] ?? '')) !== '';
                            ?>

                            <article class="modal-review-item py-4 border-bottom border-secondary-subtle"
                                     data-reply-status="<?= $hasAdminReply ? 'replied' : 'unreplied' ?>">

                                <div class="row g-3 g-lg-4 align-items-start">

                                    <!-- Customer -->
                                    <div class="col-12 col-lg-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center flex-shrink-0"
                                                 style="width:48px;height:48px;">
                                                <i class="fa-solid fa-user"></i>
                                            </div>

                                            <div class="min-w-0">
                                                <div class="fw-bold text-body">
                                                    <?= homeEscape($review['customer_name'] ?? '') ?>
                                                </div>
                                                <small class="text-body-secondary">
                                                    <?= homeEscape($review['customer_role'] ?? 'CineBook Customer') ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Rating + Review -->
                                    <div class="col-12 col-lg-9">
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                            <div class="text-warning small" aria-label="Rating <?= number_format($rating, 1) ?> out of 5">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <?php if ($i <= $fullStars): ?>
                                                        <i class="fa-solid fa-star"></i>
                                                    <?php elseif ($i === $fullStars + 1 && $hasHalfStar): ?>
                                                        <i class="fa-solid fa-star-half-stroke"></i>
                                                    <?php else: ?>
                                                        <i class="fa-regular fa-star"></i>
                                                    <?php endif; ?>
                                                <?php endfor; ?>
                                            </div>

                                            <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill">
                                                <?= number_format($rating, 1) ?>
                                            </span>

                                            <?php if ($hasAdminReply): ?>
                                                <span class="badge bg-body-tertiary text-body-secondary border border-secondary-subtle rounded-pill">
                                                    <i class="fa-solid fa-check me-1"></i>
                                                    Replied
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <p class="text-body-secondary mb-0 lh-lg">
                                            <i class="fa-solid fa-quote-left text-warning me-2"></i>
                                            <?= homeEscape($review['review'] ?? '') ?>
                                        </p>

                                        <!-- Reply text appears here for replied reviews -->
                                        <?php if ($hasAdminReply): ?>
                                            <div class="mt-3 pt-3 border-top border-secondary-subtle">
                                                <div class="d-flex align-items-start gap-3">
                                                    <div class="rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center flex-shrink-0"
                                                         style="width:38px;height:38px;">
                                                        <i class="fa-solid fa-reply"></i>
                                                    </div>

                                                    <div class="flex-grow-1 min-w-0">
                                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                            <strong class="text-body">CineBook Team</strong>
                                                            <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill">Official Response</span>
                                                        </div>
                                                        <p class="text-body-secondary mb-0 lh-lg">
                                                            <?= homeEscape($review['admin_reply']) ?>
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>

                                    </div>
                                </div>
                            </article>

                        <?php endforeach; ?>

                    </div>

                    <div id="reviewFilterEmpty" class="d-none text-center text-body-secondary py-5">
                        <i class="fa-regular fa-comment-dots fa-2x mb-3"></i>
                        <p class="mb-0">No reviews match this filter.</p>
                    </div>

                <?php else: ?>
                    <div class="text-center text-body-secondary py-5">
                        <i class="fa-regular fa-comment-dots fa-2x mb-3"></i>
                        <p class="mb-0">No customer reviews available.</p>
                    </div>
                <?php endif; ?>

            </div>

            <div class="modal-footer border-secondary-subtle">
                <button type="button"
                        class="btn btn-warning rounded-pill px-4"
                        data-bs-dismiss="modal">
                    Close
                </button>
            </div>

        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('allReviewsModal');

    if (!modal) {
        return;
    }

    const buttons = modal.querySelectorAll('.review-filter-btn');
    const items = modal.querySelectorAll('.modal-review-item');
    const summary = modal.querySelector('#reviewFilterSummary');
    const emptyState = modal.querySelector('#reviewFilterEmpty');

    function setButtonState(activeButton) {
        buttons.forEach(function (button) {
            button.classList.remove('btn-warning', 'active');
            button.classList.add('btn-outline-warning');
        });

        activeButton.classList.remove('btn-outline-warning');
        activeButton.classList.add('btn-warning', 'active');
    }

    function applyFilter(filter, activeButton) {
        let visibleCount = 0;

        items.forEach(function (item) {
            const status = item.dataset.replyStatus;
            const show = filter === 'all' || status === filter;

            item.classList.toggle('d-none', !show);

            if (show) {
                visibleCount++;
            }
        });

        setButtonState(activeButton);

        if (summary) {
            if (filter === 'replied') {
                summary.textContent = 'Showing ' + visibleCount + ' reviews with official CineBook replies.';
            } else {
                summary.textContent = 'Showing all ' + visibleCount + ' reviews.';
            }
        }

        if (emptyState) {
            emptyState.classList.toggle('d-none', visibleCount !== 0);
        }
    }

    buttons.forEach(function (button) {
        button.addEventListener('click', function () {
            applyFilter(button.dataset.reviewFilter || 'all', button);
        });
    });
})();
</script>

<!-- =========================================================
     CTA + NEWSLETTER
========================================================= -->

<section
    id="newsletter"
    class="
        bg-body
        py-5
    ">

    <div class="container">

        <div
            class="
                border
                rounded-4
                overflow-hidden
                shadow-sm
            ">

            <div
                class="
                    row
                    g-0
                    align-items-stretch
                ">


                <!-- CTA -->

                <div
                    class="
                        col-lg-6
                        bg-warning-subtle
                    ">

                    <div
                        id="ctaCard"
                        class="
                            h-100
                            p-4
                            p-lg-5
                            d-flex
                            align-items-center
                        ">

                        <div
                            class="
                                w-100
                                text-center
                                text-lg-start
                            ">


                            <?php if (
                                isset(
                                    $_SESSION['customer_id']
                                )
                            ): ?>


                                <span
                                    class="
                                        d-inline-flex
                                        align-items-center
                                        justify-content-center
                                        bg-warning
                                        text-dark
                                        rounded-circle
                                        mb-3
                                    "
                                    style="
                                        width:56px;
                                        height:56px;
                                    ">

                                    <i
                                        class="
                                            fa-solid
                                            fa-ticket
                                            fa-lg
                                        "></i>

                                </span>


                                <div
                                    class="
                                        text-warning
                                        fw-bold
                                        small
                                        text-uppercase
                                        mb-2
                                    ">

                                    Ready To Watch?

                                </div>


                                <h2
                                    class="
                                        fw-bold
                                        text-body
                                        mb-2
                                    ">

                                    <?= homeEscape(
                                        $cta['title']
                                            ?? 'Ready For Your Next Movie?'
                                    ) ?>

                                </h2>


                                <p
                                    class="
                                        text-body-secondary
                                        mb-4
                                    ">

                                    <?= homeEscape(
                                        $cta['description']
                                            ?? 'Choose your movie, select a showtime and reserve your favourite seat.'
                                    ) ?>

                                </p>


                                <div
                                    class="
                                        d-flex
                                        flex-wrap
                                        justify-content-center
                                        justify-content-lg-start
                                        gap-2
                                    ">

                                    <a
                                        href="<?= homeEscape(
                                                    $cta['button_link']
                                                        ?? 'movies.php'
                                                ) ?>"
                                        class="
                                            btn
                                            btn-warning
                                            rounded-pill
                                            px-4
                                            fw-semibold
                                        ">

                                        <i
                                            class="
                                                fa-solid
                                                fa-ticket
                                                me-2
                                            "></i>

                                        <?= homeEscape(
                                            $cta['button_text']
                                                ?? 'Book Tickets Now'
                                        ) ?>

                                    </a>


                                    <a
                                        href="my_bookings.php"
                                        class="
                                            btn
                                            btn-outline-secondary
                                            rounded-pill
                                            px-4
                                            fw-semibold
                                        ">

                                        <i
                                            class="
                                                fa-solid
                                                fa-receipt
                                                me-2
                                            "></i>

                                        My Bookings

                                    </a>

                                </div>


                            <?php else: ?>


                                <span
                                    class="
                                        d-inline-flex
                                        align-items-center
                                        justify-content-center
                                        bg-warning
                                        text-dark
                                        rounded-circle
                                        mb-3
                                    "
                                    style="
                                        width:56px;
                                        height:56px;
                                    ">

                                    <i
                                        class="
                                            fa-solid
                                            fa-film
                                            fa-lg
                                        "></i>

                                </span>


                                <div
                                    class="
                                        text-warning
                                        fw-bold
                                        small
                                        text-uppercase
                                        mb-2
                                    ">

                                    Explore CineBook

                                </div>


                                <h2
                                    class="
                                        fw-bold
                                        text-body
                                        mb-2
                                    ">

                                    Your Next Movie Starts Here

                                </h2>


                                <p
                                    class="
                                        text-body-secondary
                                        mb-4
                                    ">

                                    Discover movies, check available
                                    showtimes and find the perfect film
                                    for your next cinema visit.

                                </p>


                                <div
                                    class="
                                        d-flex
                                        flex-wrap
                                        justify-content-center
                                        justify-content-lg-start
                                        gap-2
                                    ">

                                    <a
                                        href="movies.php"
                                        class="
                                            btn
                                            btn-warning
                                            rounded-pill
                                            px-4
                                            fw-semibold
                                        ">

                                        <i
                                            class="
                                                fa-solid
                                                fa-film
                                                me-2
                                            "></i>

                                        Browse Movies

                                    </a>


                                    <a
                                        href="showtimes.php"
                                        class="
                                            btn
                                            btn-outline-secondary
                                            rounded-pill
                                            px-4
                                            fw-semibold
                                        ">

                                        <i
                                            class="
                                                fa-regular
                                                fa-clock
                                                me-2
                                            "></i>

                                        View Showtimes

                                    </a>

                                </div>


                                <div
                                    class="
                                        mt-4
                                        pt-3
                                        border-top
                                        small
                                        text-body-secondary
                                    ">

                                    Ready to reserve a seat?

                                    <a
                                        href="login.php"
                                        class="
                                            text-warning
                                            fw-semibold
                                            text-decoration-none
                                            ms-1
                                        ">

                                        Login

                                    </a>


                                    <span class="mx-1">
                                        or
                                    </span>


                                    <a
                                        href="register.php"
                                        class="
                                            text-warning
                                            fw-semibold
                                            text-decoration-none
                                        ">

                                        Create Account

                                    </a>

                                </div>


                            <?php endif; ?>


                        </div>

                    </div>

                </div>



                <!-- NEWSLETTER -->

                <div
                    class="
                        col-lg-6
                        bg-body
                    ">

                    <div
                        class="
                            h-100
                            p-4
                            p-lg-5
                            d-flex
                            align-items-center
                        ">

                        <div class="w-100">


                            <div
                                class="
                                    text-center
                                    text-lg-start
                                ">

                                <span
                                    class="
                                        d-inline-flex
                                        align-items-center
                                        justify-content-center
                                        bg-body-tertiary
                                        text-warning
                                        rounded-circle
                                        mb-3
                                    "
                                    style="
                                        width:56px;
                                        height:56px;
                                    ">

                                    <i
                                        class="
                                            fa-regular
                                            fa-envelope
                                            fa-lg
                                        "></i>

                                </span>


                                <div
                                    class="
                                        text-warning
                                        fw-bold
                                        small
                                        text-uppercase
                                        mb-2
                                    ">

                                    CineBook Updates

                                </div>


                                <h3
                                    class="
                                        fw-bold
                                        text-body
                                        mb-2
                                    ">

                                    <?= homeEscape(
                                        $newsletter['title']
                                            ?? 'Stay Updated'
                                    ) ?>

                                </h3>


                                <p
                                    class="
                                        text-body-secondary
                                        mb-4
                                    ">

                                    <?= homeEscape(
                                        $newsletter['description']
                                            ?? 'Subscribe for the latest movie updates.'
                                    ) ?>

                                </p>

                            </div>


                            <?php if (
                                !empty($_SESSION['customer_id']) &&
                                $loggedInEmailSubscribed
                            ): ?>


                                <div
                                    class="
                                        text-warning
                                        fw-semibold
                                    ">

                                    Subscribed

                                </div>


                            <?php else: ?>


                                <form
                                    method="POST"
                                    action="index.php#newsletter">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= homeEscape(
                                                    $_SESSION['home_csrf_token']
                                                ) ?>">


                                    <div
                                        class="
                                            input-group
                                            input-group-lg
                                            shadow-sm
                                        ">

                                        <span
                                            class="
                                                input-group-text
                                                bg-body
                                            ">

                                            <i
                                                class="
                                                    fa-regular
                                                    fa-envelope
                                                    text-warning
                                                "></i>

                                        </span>


                                        <input
                                            type="email"
                                            name="newsletter_email"
                                            class="
                                                form-control
                                                bg-body
                                                text-body
                                            "
                                            placeholder="<?= homeEscape(
                                                                $newsletter['placeholder']
                                                                    ?? 'Enter your email'
                                                            ) ?>"
                                            required
                                            autocomplete="email">


                                        <button
                                            type="submit"
                                            name="newsletter_submit"
                                            class="
                                                btn
                                                btn-warning
                                                fw-semibold
                                                px-4
                                            ">

                                            <?= homeEscape(
                                                $newsletter['button_text']
                                                    ?? 'Subscribe'
                                            ) ?>

                                        </button>

                                    </div>

                                </form>


                                <div
                                    class="
                                        d-flex
                                        align-items-center
                                        gap-2
                                        mt-3
                                        small
                                        text-body-secondary
                                    ">

                                    <i
                                        class="
                                            fa-solid
                                            fa-lock
                                            text-warning
                                        "></i>


                                    <span>

                                        No spam. Only CineBook movie updates.

                                    </span>

                                </div>


                            <?php endif; ?>


                        </div>

                    </div>

                </div>


            </div>

        </div>

    </div>

</section>

<!-- =========================================================
     COOKIE CONSENT
========================================================= -->

<div
    id="cookieConsentBanner"

    class="
        position-fixed
        bottom-0
        start-0

        m-3

        col-11
        col-sm-8
        col-md-6
        col-lg-5
        col-xl-4

        z-2

        d-none
    "

    role="region"

    aria-label="Cookie preferences"

    aria-hidden="true">

    <div
        class="
            card
            bg-body
            text-body

            border
            border-warning
            border-2

            rounded-4
            shadow-lg

            overflow-hidden
        ">

        <div class="card-body p-4">


            <!-- =================================================
                 HEADER
            ================================================== -->

            <div
                class="
                    d-flex
                    align-items-start
                    gap-3
                    mb-4
                ">

                <div
                    class="
                        bg-warning-subtle
                        text-warning-emphasis

                        rounded-circle

                        p-3

                        flex-shrink-0
                    ">

                    <i
                        class="
                            fa-solid
                            fa-cookie-bite
                            fa-lg
                        "></i>

                </div>


                <div class="flex-grow-1">

                    <div
                        class="
                            d-flex
                            flex-wrap
                            align-items-center
                            gap-2
                            mb-1
                        ">

                        <h2
                            class="
                                h5
                                fw-bold
                                text-body
                                mb-0
                            ">

                            Cookie Preferences

                        </h2>


                        <span
                            class="
                                badge
                                rounded-pill

                                bg-warning-subtle
                                text-warning-emphasis
                            ">

                            CineBook

                        </span>

                    </div>


                    <p
                        class="
                            small
                            text-body-secondary
                            mb-0
                        ">

                        Choose how CineBook can use cookies
                        while you browse movies and reserve seats.

                    </p>

                </div>

            </div>


            <!-- =================================================
                 ESSENTIAL
            ================================================== -->

            <div
                class="
                    bg-body-tertiary
                    border
                    border-secondary-subtle

                    rounded-3

                    p-3
                    mb-2
                ">

                <div
                    class="
                        d-flex
                        justify-content-between
                        align-items-center
                        gap-3
                    ">

                    <div
                        class="
                            d-flex
                            align-items-center
                            gap-3
                        ">

                        <span
                            class="
                                text-warning
                            ">

                            <i
                                class="
                                    fa-solid
                                    fa-shield-halved
                                    fa-lg
                                "></i>

                        </span>


                        <div>

                            <div
                                class="
                                    fw-semibold
                                    text-body
                                ">

                                Essential Cookies

                            </div>


                            <small
                                class="
                                    text-body-secondary
                                ">

                                Login, session and booking

                            </small>

                        </div>

                    </div>


                    <span
                        class="
                            badge
                            rounded-pill

                            bg-success-subtle
                            text-success-emphasis
                        ">

                        Always On

                    </span>

                </div>

            </div>


            <!-- =================================================
                 OPTIONAL
            ================================================== -->

            <div
                class="
                    bg-body-tertiary
                    border
                    border-secondary-subtle

                    rounded-3

                    p-3
                    mb-3
                ">

                <div
                    class="
                        d-flex
                        justify-content-between
                        align-items-center
                        gap-3
                    ">

                    <div
                        class="
                            d-flex
                            align-items-center
                            gap-3
                        ">

                        <span
                            class="
                                text-warning
                            ">

                            <i
                                class="
                                    fa-solid
                                    fa-chart-line
                                    fa-lg
                                "></i>

                        </span>


                        <div>

                            <div
                                class="
                                    fw-semibold
                                    text-body
                                ">

                                Optional Cookies

                            </div>


                            <small
                                class="
                                    text-body-secondary
                                ">

                                Analytics and personalization

                            </small>

                        </div>

                    </div>


                    <span
                        class="
                            badge
                            rounded-pill

                            border
                            border-secondary-subtle

                            bg-body
                            text-body-secondary
                        ">

                        Your Choice

                    </span>

                </div>

            </div>

            <!-- =================================================
                 BUTTONS
            ================================================== -->

            <div
                class="
                    d-grid
                    d-sm-flex
                    gap-2
                ">

                <button
                    type="button"

                    id="cookieEssentialButton"

                    class="
                        btn
                        btn-outline-secondary

                        rounded-3

                        flex-sm-grow-1

                        fw-semibold
                    ">

                    Essential Only

                </button>


                <button
                    type="button"

                    id="cookieAcceptAllButton"

                    class="
                        btn
                        btn-warning

                        rounded-3

                        flex-sm-grow-1

                        fw-semibold
                    ">

                    <i
                        class="
                            fa-solid
                            fa-check
                            me-2
                        "></i>

                    Accept All

                </button>

            </div>

        </div>

    </div>

</div>

<script>
    const loginSuccess =
        <?= json_encode(
            $loginSuccess,
            JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
        ) ?>;


    const registrationSuccess =
        <?= json_encode(
            $registrationSuccess,
            JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
        ) ?>;


    const registeredName =
        <?= json_encode(
            $registeredName,
            JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
        ) ?>;


    const newsletterFlash =
        <?= json_encode(
            $newsletterFlash,
            JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
        ) ?>;
</script>


<?php

if (
    !function_exists(
        'homeScriptVersion'
    )
) {

    function homeScriptVersion(
        string $file
    ): int {

        $path =
            __DIR__
            .
            '/js/'
            .
            basename(
                $file
            );


        return is_file(
            $path
        )
            ? (int) filemtime(
                $path
            )
            : time();
    }
}

?>


<script
    src="js/hero-animation.js?v=<?= homeScriptVersion(
                                    'hero-animation.js'
                                ) ?>"></script>


<script
    src="js/movie-scroll.js?v=<?= homeScriptVersion(
                                    'movie-scroll.js'
                                ) ?>"></script>


<script
    src="js/movie-hover.js?v=<?= homeScriptVersion(
                                    'movie-hover.js'
                                ) ?>"></script>


<script
    src="js/cta-animation.js?v=<?= homeScriptVersion(
                                    'cta-animation.js'
                                ) ?>"></script>



<!-- =========================================================
     COOKIE
========================================================= -->

<script
    src="js/cookie-consent.js?v=<?= homeScriptVersion(
                                    'cookie-consent.js'
                                ) ?>"></script>


<!-- =========================================================
     ALERTS
========================================================= -->

<script
    src="js/login-success.js?v=<?= homeScriptVersion(
                                    'login-success.js'
                                ) ?>"></script>


<script
    src="js/registration-success.js?v=<?= homeScriptVersion(
                                            'registration-success.js'
                                        ) ?>"></script>


<script
    src="js/newsletter-alert.js?v=<?= homeScriptVersion(
                                        'newsletter-alert.js'
                                    ) ?>"></script>


<?php


include 'includes/footer.php';

?>