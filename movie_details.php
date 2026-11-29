<?php

require "includes/db.php";


/* =========================================================
   HELPERS
========================================================= */

function movieDetailsEscape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


/* =========================================================
   YOUTUBE EMBED URL
========================================================= */

function movieDetailsYoutubeEmbedUrl(
    string $url
): ?string {

    $url = trim($url);

    if ($url === '') {
        return null;
    }


    $parts =
        parse_url($url);


    if (!$parts) {
        return null;
    }


    $host =
        strtolower(
            $parts['host']
                ?? ''
        );


    $path =
        trim(
            $parts['path']
                ?? '',
            '/'
        );


    $videoId = '';


    /* =====================================================
       youtu.be/VIDEO_ID
    ====================================================== */

    if (
        $host === 'youtu.be'
        ||
        $host === 'www.youtu.be'
    ) {

        $videoId =
            explode(
                '/',
                $path
            )[0]
            ?? '';
    }


    /* =====================================================
       youtube.com
    ====================================================== */ elseif (
        $host === 'youtube.com'
        ||
        $host === 'www.youtube.com'
        ||
        $host === 'm.youtube.com'
    ) {

        /* =============================================
           youtube.com/watch?v=VIDEO_ID
        ============================================== */

        if (
            isset($parts['query'])
        ) {

            parse_str(
                $parts['query'],
                $query
            );


            if (
                !empty($query['v'])
            ) {

                $videoId =
                    (string)
                    $query['v'];
            }
        }


        /* =============================================
           youtube.com/embed/VIDEO_ID
        ============================================== */

        if (
            $videoId === ''
            &&
            str_starts_with(
                $path,
                'embed/'
            )
        ) {

            $videoId =
                substr(
                    $path,
                    strlen(
                        'embed/'
                    )
                );
        }


        /* =============================================
           youtube.com/shorts/VIDEO_ID
        ============================================== */

        if (
            $videoId === ''
            &&
            str_starts_with(
                $path,
                'shorts/'
            )
        ) {

            $videoId =
                substr(
                    $path,
                    strlen(
                        'shorts/'
                    )
                );
        }
    }


    $videoId =
        trim(
            explode(
                '?',
                $videoId
            )[0]
                ?? ''
        );


    $videoId =
        trim(
            explode(
                '&',
                $videoId
            )[0]
                ?? ''
        );


    /* =====================================================
       VALIDATE VIDEO ID
    ====================================================== */

    if (
        $videoId === ''
        ||
        !preg_match(
            '/^[A-Za-z0-9_-]{6,20}$/',
            $videoId
        )
    ) {

        return null;
    }


    return
        'https://www.youtube-nocookie.com/embed/'
        .
        rawurlencode(
            $videoId
        );
}


/* =========================================================
   DIRECT VIDEO
========================================================= */

function movieDetailsIsDirectVideo(
    string $url
): bool {

    $url =
        trim($url);


    if ($url === '') {
        return false;
    }


    $path =
        parse_url(
            $url,
            PHP_URL_PATH
        );


    if (!$path) {
        return false;
    }


    $extension =
        strtolower(
            pathinfo(
                $path,
                PATHINFO_EXTENSION
            )
        );


    return in_array(
        $extension,
        [
            'mp4',
            'webm',
            'ogg'
        ],
        true
    );
}


/* =========================================================
   GET + VALIDATE MOVIE ID
========================================================= */

$id =
    filter_input(
        INPUT_GET,
        'id',
        FILTER_VALIDATE_INT
    );


if (
    !$id
    ||
    $id < 1
) {

    header(
        "Location: movies.php"
    );

    exit;
}


/* =========================================================
   GET MOVIE
========================================================= */

$stmt =
    $pdo->prepare("
        SELECT *
        FROM movies
        WHERE movie_id = ?
        LIMIT 1
    ");


$stmt->execute([
    $id
]);


$movie =
    $stmt->fetch(
        PDO::FETCH_ASSOC
    );


/* =========================================================
   MOVIE NOT FOUND
========================================================= */

if (!$movie) {

    include "includes/header.php";

    include "includes/navbar.php";

?>

    <main class="bg-body">

        <div class="container py-5">

            <div
                class="
                    bg-body-tertiary
                    border
                    border-secondary-subtle
                    rounded-4
                    text-center
                    p-5
                ">

                <div
                    class="
                        d-inline-flex
                        align-items-center
                        justify-content-center
                        bg-warning-subtle
                        text-warning-emphasis
                        rounded-circle
                        mb-3
                    "
                    style="
                        width:80px;
                        height:80px;
                    ">

                    <i
                        class="
                            fa-solid
                            fa-film
                            fa-2x
                        "></i>

                </div>


                <h2
                    class="
                        fw-bold
                        mb-2
                    ">

                    Movie Not Found

                </h2>


                <p
                    class="
                        text-body-secondary
                        mb-4
                    ">

                    The movie you are looking for
                    is not available.

                </p>


                <a
                    href="movies.php"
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
                            fa-arrow-left
                            me-2
                        "></i>

                    Back to Movies

                </a>

            </div>

        </div>

    </main>


<?php

    include "includes/footer.php";

    exit;
}


/* =========================================================
   PREPARE MOVIE DATA
========================================================= */

$movieId =
    (int) (
        $movie['movie_id']
        ?? 0
    );


$movieTitle =
    trim(
        (string) (
            $movie['title']
            ?? ''
        )
    );


$movieStatus =
    trim(
        (string) (
            $movie['status']
            ?? ''
        )
    );


$moviePoster =
    trim(
        (string) (
            $movie['poster']
            ?? ''
        )
    );


$movieDescription =
    trim(
        (string) (
            $movie['description']
            ?? ''
        )
    );


$movieDuration =
    trim(
        (string) (
            $movie['duration']
            ?? ''
        )
    );


$movieLanguage =
    trim(
        (string) (
            $movie['language']
            ?? ''
        )
    );


$movieTrailer =
    trim(
        (string) (
            $movie['trailer']
            ?? ''
        )
    );


$releaseDate =
    trim(
        (string) (
            $movie['release_date']
            ?? ''
        )
    );


$movieGenres =
    array_values(
        array_filter(
            array_map(
                'trim',
                explode(
                    ',',
                    (string) (
                        $movie['genre']
                        ?? ''
                    )
                )
            )
        )
    );


/* =========================================================
   TRAILER TYPE
========================================================= */

$youtubeEmbedUrl =
    movieDetailsYoutubeEmbedUrl(
        $movieTrailer
    );


$isDirectVideo =
    movieDetailsIsDirectVideo(
        $movieTrailer
    );


$hasTrailer =
    $youtubeEmbedUrl !== null
    ||
    $isDirectVideo;


/* =========================================================
   STATUS STYLE
========================================================= */

if (
    $movieStatus ===
    'Now Showing'
) {

    $statusClass =
        'bg-danger text-white';

    $statusIcon =
        'fa-circle-play';
} elseif (
    $movieStatus ===
    'Coming Soon'
) {

    $statusClass =
        'bg-primary text-white';

    $statusIcon =
        'fa-calendar-days';
} else {

    $statusClass =
        'bg-secondary text-white';

    $statusIcon =
        'fa-film';
}


/* =========================================================
   RELEASE DATE
========================================================= */

$releaseDateDisplay =
    'TBA';


if (
    $releaseDate !== ''
) {

    $releaseTimestamp =
        strtotime(
            $releaseDate
        );


    if (
        $releaseTimestamp
        !== false
    ) {

        $releaseDateDisplay =
            date(
                'M j, Y',
                $releaseTimestamp
            );
    } else {

        $releaseDateDisplay =
            $releaseDate;
    }
}


/* =========================================================
   RELATED MOVIES
========================================================= */

$recommendMovies = [];


if (
    !empty($movieGenres)
) {

    $genreConditions = [];


    $recommendParams = [
        $movieStatus,
        $movieId
    ];


    foreach (
        $movieGenres
        as $genreItem
    ) {

        $genreConditions[] = "
            FIND_IN_SET(
                ?,
                REPLACE(
                    genre,
                    ' ',
                    ''
                )
            ) > 0
        ";


        $recommendParams[] =
            str_replace(
                ' ',
                '',
                $genreItem
            );
    }


    $recommendSql = "

        SELECT *

        FROM movies

        WHERE status = ?

          AND movie_id != ?

          AND (

            "
        .
        implode(
            " OR ",
            $genreConditions
        )
        .
        "

          )

        ORDER BY
            created_at DESC,
            movie_id DESC

        LIMIT 4
    ";


    $recommendStmt =
        $pdo->prepare(
            $recommendSql
        );


    $recommendStmt->execute(
        $recommendParams
    );


    $recommendMovies =
        $recommendStmt->fetchAll(
            PDO::FETCH_ASSOC
        );
}


/* =========================================================
   FALLBACK RELATED MOVIES
========================================================= */

if (
    empty($recommendMovies)
) {

    $recommendStmt =
        $pdo->prepare("
            SELECT *
            FROM movies

            WHERE status = ?

              AND movie_id != ?

            ORDER BY
                created_at DESC,
                movie_id DESC

            LIMIT 4
        ");


    $recommendStmt->execute([
        $movieStatus,
        $movieId
    ]);


    $recommendMovies =
        $recommendStmt->fetchAll(
            PDO::FETCH_ASSOC
        );
}


/* =========================================================
   HEADER
========================================================= */

include "includes/header.php";

include "includes/navbar.php";

?>


<main class="bg-body">

    <div class="container py-5">


        <!-- =================================================
     BACK
================================================== -->

        <div class="mb-4">

            <button
                onclick="history.back()"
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
                fa-arrow-left
                me-2
            "></i>

                Back

            </button>

        </div>

        <!-- =================================================
             MOVIE DETAILS
        ================================================== -->

        <section
            class="
                card
                movie-card
                border
                border-secondary-subtle
                shadow-lg
                rounded-4
                overflow-hidden
                bg-body
            ">

            <div class="row g-0">


                <!-- =============================================
                     POSTER
                ============================================== -->

                <div
                    class="
                        col-lg-4
                        bg-body-tertiary
                    ">

                    <div
                        class="
                            h-100
                            position-relative
                            overflow-hidden
                        ">

                        <img
                            src="uploads/posters/<?= movieDetailsEscape(
                                                        $moviePoster
                                                    ) ?>"
                            alt="<?= movieDetailsEscape(
                                        $movieTitle
                                    ) ?>"
                            class="
                                w-100
                                h-100
                                object-fit-cover
                                movie-poster
                            "
                            style="
                                min-height:560px;
                            ">


                        <span
                            class="
                                position-absolute
                                bottom-0
                                start-0
                                m-3
                                badge
                                rounded-pill
                                px-3
                                py-2
                                shadow
                                <?= $statusClass ?>
                            ">

                            <i
                                class="
                                    fa-solid
                                    <?= $statusIcon ?>
                                    me-1
                                "></i>

                            <?= movieDetailsEscape(
                                $movieStatus
                            ) ?>

                        </span>

                    </div>

                </div>



                <!-- =============================================
                     INFORMATION
                ============================================== -->

                <div class="col-lg-8">

                    <div
                        class="
                            card-body
                            p-4
                            p-lg-5
                        ">


                        <!-- TITLE -->

                        <div class="mb-4">

                            <div
                                class="
                                    text-warning
                                    fw-bold
                                    small
                                    text-uppercase
                                ">

                                <i
                                    class="
                                        fa-solid
                                        fa-clapperboard
                                        me-1
                                    "></i>

                                Movie Details

                            </div>


                            <h1
                                class="
                                    fw-bold
                                    mt-2
                                    mb-3
                                ">

                                <?= movieDetailsEscape(
                                    $movieTitle
                                ) ?>

                            </h1>



                            <!-- GENRES -->

                            <div
                                class="
                                    d-flex
                                    flex-wrap
                                    gap-2
                                ">

                                <?php if (
                                    $movieGenres
                                ): ?>

                                    <?php foreach (
                                        $movieGenres
                                        as $genreItem
                                    ): ?>

                                        <span
                                            class="
                                                badge
                                                bg-primary-subtle
                                                text-primary
                                                rounded-pill
                                                px-3
                                                py-2
                                                fw-normal
                                            ">

                                            <?= movieDetailsEscape(
                                                $genreItem
                                            ) ?>

                                        </span>

                                    <?php endforeach; ?>


                                <?php else: ?>

                                    <span
                                        class="
                                            small
                                            text-body-secondary
                                        ">

                                        Genre not available

                                    </span>

                                <?php endif; ?>

                            </div>

                        </div>



                        <!-- =========================================
                             QUICK INFO
                        ========================================== -->

                        <div
                            class="
                                row
                                g-3
                                mb-4
                            ">


                            <!-- DURATION -->

                            <div class="col-md-4">

                                <div
                                    class="
                                        bg-body-tertiary
                                        border
                                        border-secondary-subtle
                                        rounded-3
                                        p-3
                                        h-100
                                    ">

                                    <div
                                        class="
                                            small
                                            text-body-secondary
                                            mb-2
                                        ">

                                        <i
                                            class="
                                                fa-regular
                                                fa-clock
                                                text-warning
                                                me-2
                                            "></i>

                                        Duration

                                    </div>


                                    <div class="fw-bold">

                                        <?= movieDetailsEscape(
                                            $movieDuration
                                                !== ''
                                                ? $movieDuration
                                                : 'TBA'
                                        ) ?>

                                    </div>

                                </div>

                            </div>



                            <!-- LANGUAGE -->

                            <div class="col-md-4">

                                <div
                                    class="
                                        bg-body-tertiary
                                        border
                                        border-secondary-subtle
                                        rounded-3
                                        p-3
                                        h-100
                                    ">

                                    <div
                                        class="
                                            small
                                            text-body-secondary
                                            mb-2
                                        ">

                                        <i
                                            class="
                                                fa-solid
                                                fa-language
                                                text-warning
                                                me-2
                                            "></i>

                                        Language

                                    </div>


                                    <div class="fw-bold">

                                        <?= movieDetailsEscape(
                                            $movieLanguage
                                                !== ''
                                                ? $movieLanguage
                                                : 'TBA'
                                        ) ?>

                                    </div>

                                </div>

                            </div>



                            <!-- DATE -->

                            <div class="col-md-4">

                                <div
                                    class="
                                        bg-body-tertiary
                                        border
                                        border-secondary-subtle
                                        rounded-3
                                        p-3
                                        h-100
                                    ">

                                    <div
                                        class="
                                            small
                                            text-body-secondary
                                            mb-2
                                        ">

                                        <i
                                            class="
                                                fa-regular
                                                fa-calendar
                                                text-warning
                                                me-2
                                            "></i>

                                        Release Date

                                    </div>


                                    <div class="fw-bold">

                                        <?= movieDetailsEscape(
                                            $releaseDateDisplay
                                        ) ?>

                                    </div>

                                </div>

                            </div>

                        </div>



                        <!-- =========================================
                             ABOUT
                        ========================================== -->

                        <div
                            class="
                                bg-body-tertiary
                                border
                                border-secondary-subtle
                                rounded-4
                                p-4
                                mb-4
                            ">

                            <h5
                                class="
                                    fw-bold
                                    mb-3
                                ">

                                <i
                                    class="
                                        fa-solid
                                        fa-align-left
                                        text-warning
                                        me-2
                                    "></i>

                                About Movie

                            </h5>


                            <p
                                class="
                                    text-body-secondary
                                    lh-lg
                                    mb-0
                                ">

                                <?php if (
                                    $movieDescription
                                    !== ''
                                ): ?>

                                    <?= nl2br(
                                        movieDetailsEscape(
                                            $movieDescription
                                        )
                                    ) ?>

                                <?php else: ?>

                                    Description is not
                                    available for this movie.

                                <?php endif; ?>

                            </p>

                        </div>



                        <!-- =========================================
                             ACTION
                        ========================================== -->

                        <?php if (
                            $movieStatus ===
                            'Now Showing'
                        ): ?>

                            <a
                                href="showtimes.php?id=<?= $movieId ?>"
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
                                        fa-clock
                                        me-2
                                    "></i>

                                Select Showtime

                            </a>


                        <?php elseif (
                            $movieStatus ===
                            'Coming Soon'
                        ): ?>

                            <button
                                type="button"
                                class="
                                    btn
                                    btn-primary
                                    rounded-pill
                                    px-4
                                    fw-semibold
                                "
                                disabled>

                                <i
                                    class="
                                        fa-solid
                                        fa-calendar-days
                                        me-2
                                    "></i>

                                Coming Soon

                            </button>

                        <?php endif; ?>


                    </div>

                </div>

            </div>

        </section>



        <!-- =================================================
             TRAILER
        ================================================== -->

        <section
            id="trailerSection"
            class="mt-5">

            <div
                class="
                    d-flex
                    justify-content-between
                    align-items-end
                    flex-wrap
                    gap-2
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

                        Preview

                    </span>


                    <h2
                        class="
                            h3
                            fw-bold
                            mt-1
                            mb-1
                        ">

                        Official Trailer

                    </h2>

                </div>

            </div>



            <?php if (
                $youtubeEmbedUrl
                !== null
            ): ?>

                <!-- =========================================
                     YOUTUBE EMBED
                ========================================== -->

                <div
                    class="
                        card
                        border
                        border-secondary-subtle
                        shadow-sm
                        rounded-4
                        overflow-hidden
                        bg-dark
                    ">

                    <div
                        class="
                            ratio
                            ratio-16x9
                        ">

                        <iframe
                            src="<?= movieDetailsEscape(
                                        $youtubeEmbedUrl
                                    ) ?>"
                            title="<?= movieDetailsEscape(
                                        $movieTitle
                                    ) ?> Trailer"
                            loading="lazy"
                            allow="
                                accelerometer;
                                autoplay;
                                clipboard-write;
                                encrypted-media;
                                gyroscope;
                                picture-in-picture;
                                web-share
                            "
                            allowfullscreen
                            referrerpolicy="strict-origin-when-cross-origin"
                            class="border-0"></iframe>

                    </div>

                </div>


            <?php elseif (
                $isDirectVideo
            ): ?>

                <!-- =========================================
                     MP4 / WEBM / OGG
                ========================================== -->

                <div
                    class="
                        card
                        border
                        border-secondary-subtle
                        shadow-sm
                        rounded-4
                        overflow-hidden
                        bg-dark
                    ">

                    <video
                        class="w-100"
                        controls
                        preload="metadata">

                        <source
                            src="<?= movieDetailsEscape(
                                        $movieTrailer
                                    ) ?>">

                        Your browser does not
                        support video playback.

                    </video>

                </div>


            <?php else: ?>

                <!-- =========================================
                     NO TRAILER
                ========================================== -->

                <div
                    class="
                        bg-body-tertiary
                        border
                        border-secondary-subtle
                        rounded-4
                        text-center
                        p-5
                    ">

                    <i
                        class="
                            fa-solid
                            fa-video-slash
                            fa-2x
                            text-warning
                            mb-3
                        "></i>


                    <h3
                        class="
                            h5
                            fw-bold
                        ">

                        Trailer Not Available

                    </h3>


                    <p
                        class="
                            text-body-secondary
                            mb-0
                        ">

                        No trailer has been
                        added for this movie.

                    </p>

                </div>

            <?php endif; ?>

        </section>



        <!-- =================================================
             RECOMMENDED
        ================================================== -->

        <section class="mt-5">


            <div class="mb-4">

                <span
                    class="
                        text-warning
                        fw-bold
                        small
                        text-uppercase
                    ">

                    Recommended

                </span>


                <h3
                    class="
                        fw-bold
                        mt-1
                        mb-1
                    ">

                    You May Also Like

                </h3>


                <p
                    class="
                        text-body-secondary
                        mb-0
                    ">

                    More movies related
                    to your current selection.

                </p>

            </div>



            <?php if (
                $recommendMovies
            ): ?>

                <div
                    class="
                        row
                        row-cols-1
                        row-cols-sm-2
                        row-cols-lg-4
                        g-4
                    ">


                    <?php foreach (
                        $recommendMovies
                        as $item
                    ): ?>


                        <?php

                        $relatedId =
                            (int) (
                                $item['movie_id']
                                ?? 0
                            );


                        $relatedGenres =
                            array_values(
                                array_filter(
                                    array_map(
                                        'trim',
                                        explode(
                                            ',',
                                            (string) (
                                                $item['genre']
                                                ?? ''
                                            )
                                        )
                                    )
                                )
                            );


                        $relatedStatus =
                            trim(
                                (string) (
                                    $item['status']
                                    ?? ''
                                )
                            );


                        if (
                            $relatedStatus ===
                            'Now Showing'
                        ) {

                            $relatedStatusClass =
                                'bg-danger text-white';

                            $relatedStatusIcon =
                                'fa-circle-play';
                        } elseif (
                            $relatedStatus ===
                            'Coming Soon'
                        ) {

                            $relatedStatusClass =
                                'bg-primary text-white';

                            $relatedStatusIcon =
                                'fa-calendar-days';
                        } else {

                            $relatedStatusClass =
                                'bg-secondary text-white';

                            $relatedStatusIcon =
                                'fa-film';
                        }

                        ?>


                        <div class="col">

                            <article
                                class="
                                    card
                                    movie-card
                                    border
                                    border-secondary-subtle
                                    shadow-sm
                                    rounded-4
                                    overflow-hidden
                                    h-100
                                    bg-body
                                    position-relative
                                ">


                                <div
                                    class="
                                        position-relative
                                        bg-body-tertiary
                                        overflow-hidden
                                    ">

                                    <img
                                        src="uploads/posters/<?= movieDetailsEscape(
                                                                    $item['poster']
                                                                        ?? ''
                                                                ) ?>"
                                        class="
                                            w-100
                                            object-fit-cover
                                            movie-poster
                                        "
                                        alt="<?= movieDetailsEscape(
                                                    $item['title']
                                                        ?? 'Movie Poster'
                                                ) ?>"
                                        height="320"
                                        loading="lazy">


                                    <span
                                        class="
                                            position-absolute
                                            bottom-0
                                            start-0
                                            m-2
                                            badge
                                            rounded-pill
                                            px-2
                                            py-2
                                            shadow-sm
                                            <?= $relatedStatusClass ?>
                                        ">

                                        <i
                                            class="
                                                fa-solid
                                                <?= $relatedStatusIcon ?>
                                                me-1
                                            "></i>

                                        <?= movieDetailsEscape(
                                            $relatedStatus
                                        ) ?>

                                    </span>

                                </div>



                                <div
                                    class="
                                        card-body
                                        p-3
                                    ">

                                    <h5
                                        class="
                                            fw-bold
                                            text-truncate
                                            mb-3
                                        ">

                                        <a
                                            href="movie_details.php?id=<?= $relatedId ?>"
                                            class="
                                                text-body
                                                text-decoration-none
                                                stretched-link
                                            ">

                                            <?= movieDetailsEscape(
                                                $item['title']
                                                    ?? ''
                                            ) ?>

                                        </a>

                                    </h5>



                                    <div
                                        class="
                                            d-flex
                                            flex-wrap
                                            gap-1
                                        ">

                                        <?php foreach (
                                            $relatedGenres
                                            as $genreItem
                                        ): ?>

                                            <span
                                                class="
                                                    badge
                                                    bg-primary-subtle
                                                    text-primary
                                                    rounded-pill
                                                    fw-normal
                                                ">

                                                <?= movieDetailsEscape(
                                                    $genreItem
                                                ) ?>

                                            </span>

                                        <?php endforeach; ?>

                                    </div>

                                </div>

                            </article>

                        </div>


                    <?php endforeach; ?>

                </div>


            <?php else: ?>

                <div
                    class="
                        bg-body-tertiary
                        border
                        border-secondary-subtle
                        rounded-4
                        text-center
                        p-4
                        text-body-secondary
                    ">

                    No related movies found.

                </div>

            <?php endif; ?>

        </section>

    </div>

</main>


<script src="js/movie-hover.js"></script>


<?php

include "includes/footer.php";

?>