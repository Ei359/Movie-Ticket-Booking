<?php

require "includes/db.php";


/* =========================================================
   HELPERS
========================================================= */

function moviesEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function moviesUrl(array $params = []): string
{
    $params = array_filter(
        $params,
        static fn($value) =>
        $value !== null &&
            $value !== ''
    );

    return 'movies.php' .
        (
            !empty($params)
            ? '?' . http_build_query($params)
            : ''
        );
}


/* =========================================================
   GET ALL GENRES FROM DATABASE
========================================================= */

$genreStmt =
    $pdo->prepare("
        SELECT genre
        FROM movies
        WHERE genre IS NOT NULL
          AND genre <> ''
    ");

$genreStmt->execute();


$genreRows =
    $genreStmt->fetchAll(
        PDO::FETCH_COLUMN
    );


$genres = [];


foreach ($genreRows as $genreRow) {

    $genreParts =
        explode(
            ',',
            (string) $genreRow
        );


    foreach ($genreParts as $genrePart) {

        $genrePart =
            trim($genrePart);


        if (
            $genrePart !== '' &&
            !in_array(
                $genrePart,
                $genres,
                true
            )
        ) {

            $genres[] =
                $genrePart;
        }
    }
}


/* =========================================================
   SORT GENRES A-Z
========================================================= */

natcasesort($genres);

$genres =
    array_values($genres);


/* =========================================================
   FILTER OPTIONS
========================================================= */

$allowedStatuses = [

    'All',
    'Now Showing',
    'Coming Soon'

];


/*
|--------------------------------------------------------------------------
| SORT OPTIONS
|--------------------------------------------------------------------------
|
| Empty string = default ordering
| az           = A-Z
| za           = Z-A
|
*/

$allowedSorts = [

    '',
    'az',
    'za'

];


/* =========================================================
   GET VALUES
========================================================= */

$search =
    trim(
        $_GET['search'] ?? ''
    );


$selectedMovieId =
    isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

$genre =
    trim(
        $_GET['genre'] ?? 'All'
    );


$sort =
    trim(
        $_GET['sort'] ?? ''
    );


$status =
    trim(
        $_GET['status'] ?? 'All'
    );


/* =========================================================
   VALIDATE FILTERS
========================================================= */

if (
    $genre !== 'All' &&
    !in_array(
        $genre,
        $genres,
        true
    )
) {

    $genre = 'All';
}


if (
    !in_array(
        $status,
        $allowedStatuses,
        true
    )
) {

    $status = 'All';
}


if (
    !in_array(
        $sort,
        $allowedSorts,
        true
    )
) {

    $sort = '';
}


/* =========================================================
   BUILD FILTER QUERY
========================================================= */

$where = [];

$params = [];


/* =========================================================
   STATUS FILTER
========================================================= */

if ($status !== 'All') {

    $where[] =
        "status = ?";

    $params[] =
        $status;
}


/* =========================================================
   SEARCH FILTER
========================================================= */

if ($search !== '') {

    $where[] =
        "title LIKE ?";

    $params[] =
        '%' . $search . '%';
}


/* =========================================================
   GENRE FILTER
========================================================= */

if ($genre !== 'All') {

    $where[] = "
        FIND_IN_SET(
            REPLACE(?, ' ', ''),
            REPLACE(genre, ' ', '')
        )
    ";

    $params[] =
        $genre;
}


/* =========================================================
   WHERE SQL
========================================================= */

$whereSql =
    !empty($where)

    ? ' WHERE ' .
    implode(
        ' AND ',
        $where
    )

    : '';


/* =========================================================
   SORTING
========================================================= */

switch ($sort) {


    /* A-Z */

    case 'az':

        $orderBy =
            "title ASC,
             movie_id ASC";

        break;


    /* Z-A */

    case 'za':

        $orderBy =
            "title DESC,
             movie_id DESC";

        break;


    /* DEFAULT */

    default:

        $orderBy =
            "movie_id DESC";

        break;
}


/* =========================================================
   GET ALL MATCHING MOVIES
========================================================= */

/*
|--------------------------------------------------------------------------
| ALL MOVIES ON ONE PAGE
|--------------------------------------------------------------------------
|
| No LIMIT
| No OFFSET
| No pagination
|
*/

$sql = "
    SELECT *
    FROM movies
    {$whereSql}
    ORDER BY {$orderBy}
";


$stmt =
    $pdo->prepare(
        $sql
    );


$stmt->execute(
    $params
);


$movies =
    $stmt->fetchAll(
        PDO::FETCH_ASSOC
    );


$totalMovies =
    count($movies);


/* =========================================================
   PAGE TITLE
========================================================= */

if ($search !== '') {

    $pageTitle =
        'Search Results';

    $pageSubtitle =
        'Results for "' .
        $search .
        '"';
} elseif (
    $status === 'Now Showing'
) {

    $pageTitle =
        'Now Showing Movies';

    $pageSubtitle =
        'Movies currently playing at CineBook.';
} elseif (
    $status === 'Coming Soon'
) {

    $pageTitle =
        'Coming Soon Movies';

    $pageSubtitle =
        'Discover movies arriving soon at CineBook.';
} else {

    $pageTitle =
        'Explore Movies';

    $pageSubtitle =
        'Browse all movies, explore genres and find your next cinema experience.';
}


/* =========================================================
   HEADER + NAVBAR
========================================================= */

include "includes/header.php";

include "includes/navbar.php";

?>


<!-- =========================================================
     MOVIES PAGE
========================================================= -->

<main class="bg-body">

    <div class="container py-5">


        <!-- =====================================================
             PAGE HEADER
        ====================================================== -->

        <section
            class="
                bg-body-tertiary
                border
                border-secondary-subtle
                rounded-4
                p-4
                p-lg-5
                mb-4
            ">

            <div
                class="
                    row
                    align-items-center
                    g-4
                ">


                <!-- =================================================
                     TITLE
                ================================================== -->

                <div class="col-lg-6">

                    <div
                        class="
                            d-inline-flex
                            align-items-center
                            gap-2
                            text-warning
                            fw-semibold
                            small
                            text-uppercase
                            mb-2
                        ">

                        <i
                            class="
                                fa-solid
                                fa-clapperboard
                            "></i>

                        CineBook Movies

                    </div>


                    <h1
                        class="
                            fw-bold
                            text-body
                            mb-2
                        ">

                        <?= moviesEscape(
                            $pageTitle
                        ) ?>

                    </h1>


                    <p
                        class="
                            text-body-secondary
                            mb-0
                        ">

                        <?= moviesEscape(
                            $pageSubtitle
                        ) ?>

                    </p>

                </div>



                <!-- =================================================
                     STATUS BUTTONS
                ================================================== -->

                <div class="col-lg-6">

                    <div
                        class="
                            d-flex
                            flex-wrap
                            justify-content-lg-end
                            gap-2
                        ">


                        <!-- ALL MOVIES -->

                        <a
                            href="<?= moviesEscape(
                                        moviesUrl([
                                            'status' =>
                                            'All',

                                            'search' =>
                                            $search,

                                            'genre' =>
                                            $genre,

                                            'sort' =>
                                            $sort
                                        ])
                                    ) ?>"
                            class="
                                btn
                                rounded-pill
                                px-3

                                <?= $status === 'All'

                                    ? 'btn-warning text-dark shadow-sm'

                                    : 'btn-outline-warning'
                                ?>
                            ">

                            <i
                                class="
                                    fa-solid
                                    fa-film
                                    me-1
                                "></i>

                            All Movies

                        </a>



                        <!-- NOW SHOWING -->

                        <a
                            href="<?= moviesEscape(
                                        moviesUrl([
                                            'status' =>
                                            'Now Showing',

                                            'search' =>
                                            $search,

                                            'genre' =>
                                            $genre,

                                            'sort' =>
                                            $sort
                                        ])
                                    ) ?>"
                            class="
                                btn
                                rounded-pill
                                px-3

                                <?= $status ===
                                    'Now Showing'

                                    ? 'btn-danger text-white shadow-sm'

                                    : 'btn-outline-danger'
                                ?>
                            ">

                            <i
                                class="
                                    fa-solid
                                    fa-circle-play
                                    me-1
                                "></i>

                            Now Showing

                        </a>



                        <!-- COMING SOON -->

                        <a
                            href="<?= moviesEscape(
                                        moviesUrl([
                                            'status' =>
                                            'Coming Soon',

                                            'search' =>
                                            $search,

                                            'genre' =>
                                            $genre,

                                            'sort' =>
                                            $sort
                                        ])
                                    ) ?>"
                            class="
                                btn
                                rounded-pill
                                px-3

                                <?= $status ===
                                    'Coming Soon'

                                    ? 'btn-primary text-white shadow-sm'

                                    : 'btn-outline-primary'
                                ?>
                            ">

                            <i
                                class="
                                    fa-solid
                                    fa-calendar-days
                                    me-1
                                "></i>

                            Coming Soon

                        </a>


                    </div>

                </div>


            </div>

        </section>



        <!-- =====================================================
             FILTER PANEL
        ====================================================== -->

        <section
            class="
                bg-body-tertiary
                border
                border-secondary-subtle
                rounded-4
                shadow-sm
                p-4
                mb-5
            ">


            <!-- =================================================
                 FILTER HEADER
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
                ">

                <div>

                    <h5
                        class="
                            fw-bold
                            text-body
                            mb-1
                        ">

                        <span
                            class="
                                d-inline-flex
                                align-items-center
                                justify-content-center
                                bg-warning-subtle
                                text-warning-emphasis
                                rounded-circle
                                me-2
                            "
                            style="
                                width:36px;
                                height:36px;
                            ">

                            <i
                                class="
                                    fa-solid
                                    fa-filter
                                "></i>

                        </span>

                        Find Movies

                    </h5>


                    <small
                        class="
                            text-body-secondary
                        ">

                        Search by title, choose a genre or sort by movie name.

                    </small>

                </div>



                <!-- =================================================
                     MOVIE COUNT
                ================================================== -->

                <span
                    class="
                        badge
                        bg-warning
                        text-dark
                        rounded-pill
                        px-3
                        py-2
                        shadow-sm
                    ">

                    <i
                        class="
                            fa-solid
                            fa-film
                            me-1
                        "></i>


                    <?= number_format(
                        $totalMovies
                    ) ?>


                    <?= $totalMovies === 1
                        ? 'Movie'
                        : 'Movies'
                    ?>

                </span>

            </div>



            <!-- =================================================
                 FILTER FORM
            ================================================== -->

            <form
                method="GET"
                action="movies.php">

                <input
                    type="hidden"
                    name="status"
                    value="<?= moviesEscape(
                                $status
                            ) ?>">


                <div
                    class="
                        row
                        g-3
                        align-items-end
                    ">


                    <!-- =================================================
                         SEARCH
                    ================================================== -->

                    <div
                        class="
                            col-12
                            col-lg-5
                        ">

                        <label
                            for="movieSearch"
                            class="
                                form-label
                                fw-semibold
                                text-body
                            ">

                            Movie Title

                        </label>


                        <div
                            class="
                                input-group
                                shadow-sm
                            ">

                            <span
                                class="
                                    input-group-text
                                    bg-warning
                                    border-warning
                                    text-dark
                                ">

                                <i
                                    class="
                                        fa-solid
                                        fa-magnifying-glass
                                    "></i>

                            </span>


                            <input
                                id="movieSearch"
                                type="search"
                                name="search"
                                class="
                                    form-control
                                    bg-body
                                    text-body
                                    border-secondary-subtle
                                "
                                placeholder="Search movie title..."
                                value="<?= moviesEscape(
                                            $search
                                        ) ?>">

                        </div>

                    </div>



                    <!-- =================================================
                         GENRE
                    ================================================== -->

                    <div
                        class="
                            col-12
                            col-md-4
                            col-lg-2
                        ">

                        <label
                            for="movieGenre"
                            class="
                                form-label
                                fw-semibold
                                text-body
                            ">

                            Genre

                        </label>


                        <select
                            id="movieGenre"
                            name="genre"
                            class="
                                form-select
                                bg-body
                                text-body
                                border-secondary-subtle
                                shadow-sm
                            ">

                            <option
                                value="All"

                                <?= $genre === 'All'
                                    ? 'selected'
                                    : ''
                                ?>>

                                All Genres

                            </option>


                            <?php foreach (
                                $genres as $g
                            ): ?>

                                <option
                                    value="<?= moviesEscape(
                                                $g
                                            ) ?>"

                                    <?= $genre === $g
                                        ? 'selected'
                                        : ''
                                    ?>>

                                    <?= moviesEscape(
                                        $g
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>



                    <!-- =================================================
                         SORT BY
                    ================================================== -->

                    <div
                        class="
                            col-12
                            col-md-4
                            col-lg-3
                        ">

                        <label
                            for="movieSort"
                            class="
                                form-label
                                fw-semibold
                                text-body
                            ">

                            Sort By

                        </label>


                        <select
                            id="movieSort"
                            name="sort"
                            class="
                                form-select
                                bg-body
                                text-body
                                border-secondary-subtle
                                shadow-sm
                            ">


                            <!-- DEFAULT TEXT -->

                            <option
                                value=""

                                <?= $sort === ''
                                    ? 'selected'
                                    : ''
                                ?>>

                                Sort Movies

                            </option>



                            <!-- A-Z -->

                            <option
                                value="az"

                                <?= $sort === 'az'
                                    ? 'selected'
                                    : ''
                                ?>>

                                Movie Name (A-Z)

                            </option>



                            <!-- Z-A -->

                            <option
                                value="za"

                                <?= $sort === 'za'
                                    ? 'selected'
                                    : ''
                                ?>>

                                Movie Name (Z-A)

                            </option>


                        </select>

                    </div>



                    <!-- =================================================
                         BUTTONS
                    ================================================== -->

                    <div
                        class="
                            col-12
                            col-md-4
                            col-lg-2
                        ">

                        <div class="d-flex gap-2">

                            <button
                                type="submit"
                                class="
                                    btn
                                    btn-warning
                                    rounded-pill
                                    fw-semibold
                                    flex-fill
                                    shadow-sm
                                ">

                                <i
                                    class="
                                        fa-solid
                                        fa-filter
                                        me-1
                                    "></i>

                                Apply

                            </button>


                            <a
                                href="movies.php"
                                class="
                                    btn
                                    btn-outline-secondary
                                    rounded-pill
                                    shadow-sm
                                "
                                title="Reset filters"
                                aria-label="Reset filters">

                                <i
                                    class="
                                        fa-solid
                                        fa-rotate-left
                                    "></i>

                            </a>


                        </div>

                    </div>


                </div>

            </form>



            <!-- =================================================
                 ACTIVE FILTERS
            ================================================== -->

            <?php if (

                $search !== '' ||

                $genre !== 'All' ||

                $status !== 'All' ||

                $sort !== ''

            ): ?>

                <div
                    class="
                        border-top
                        border-secondary-subtle
                        mt-4
                        pt-3
                    ">

                    <div
                        class="
                            d-flex
                            flex-wrap
                            align-items-center
                            gap-2
                        ">

                        <small
                            class="
                                fw-semibold
                                text-body-secondary
                                me-1
                            ">

                            Active Filters:

                        </small>



                        <!-- =================================================
                             SEARCH
                        ================================================== -->

                        <?php if (
                            $search !== ''
                        ): ?>

                            <span
                                class="
                                    badge
                                    bg-body
                                    text-body
                                    border
                                    border-secondary-subtle
                                    rounded-pill
                                    px-3
                                    py-2
                                ">

                                <i
                                    class="
                                        fa-solid
                                        fa-magnifying-glass
                                        text-warning
                                        me-1
                                    "></i>

                                <?= moviesEscape(
                                    $search
                                ) ?>

                            </span>

                        <?php endif; ?>



                        <!-- =================================================
                             STATUS
                        ================================================== -->

                        <?php if (
                            $status !== 'All'
                        ): ?>

                            <span
                                class="
                                    badge
                                    rounded-pill
                                    px-3
                                    py-2
                                    shadow-sm

                                    <?= $status ===
                                        'Now Showing'

                                        ? 'bg-danger text-white'

                                        : 'bg-primary text-white'
                                    ?>
                                ">

                                <i
                                    class="
                                        fa-solid

                                        <?= $status ===
                                            'Now Showing'

                                            ? 'fa-circle-play'

                                            : 'fa-calendar-days'
                                        ?>

                                        me-1
                                    "></i>

                                <?= moviesEscape(
                                    $status
                                ) ?>

                            </span>

                        <?php endif; ?>



                        <!-- =================================================
                             GENRE
                        ================================================== -->

                        <?php if (
                            $genre !== 'All'
                        ): ?>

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
                                ">

                                <i
                                    class="
                                        fa-solid
                                        fa-tag
                                        me-1
                                    "></i>

                                <?= moviesEscape(
                                    $genre
                                ) ?>

                            </span>

                        <?php endif; ?>



                        <!-- =================================================
                             SORT
                        ================================================== -->

                        <?php if (
                            $sort === 'az'
                        ): ?>

                            <span
                                class="
                                    badge
                                    bg-body
                                    text-body
                                    border
                                    border-secondary-subtle
                                    rounded-pill
                                    px-3
                                    py-2
                                ">

                                <i
                                    class="
                                        fa-solid
                                        fa-arrow-down-a-z
                                        text-warning
                                        me-1
                                    "></i>

                                A-Z

                            </span>

                        <?php elseif (
                            $sort === 'za'
                        ): ?>

                            <span
                                class="
                                    badge
                                    bg-body
                                    text-body
                                    border
                                    border-secondary-subtle
                                    rounded-pill
                                    px-3
                                    py-2
                                ">

                                <i
                                    class="
                                        fa-solid
                                        fa-arrow-down-z-a
                                        text-warning
                                        me-1
                                    "></i>

                                Z-A

                            </span>

                        <?php endif; ?>



                        <!-- =================================================
                             CLEAR
                        ================================================== -->

                        <a
                            href="movies.php"
                            class="
                                text-warning
                                text-decoration-none
                                fw-semibold
                                small
                                ms-1
                            ">

                            Clear All

                        </a>


                    </div>

                </div>

            <?php endif; ?>


        </section>



        <!-- =====================================================
             CATALOGUE HEADER
        ====================================================== -->

        <div
            class="
                d-flex
                flex-column
                flex-sm-row
                justify-content-between
                align-items-sm-center
                gap-3
                mb-4
            ">

            <div>

                <h4
                    class="
                        fw-bold
                        text-body
                        mb-1
                    ">

                    Movie Catalogue

                </h4>


                <p
                    class="
                        text-body-secondary
                        mb-0
                    ">

                    <?php if (
                        $totalMovies > 0
                    ): ?>

                        Showing all

                        <strong class="text-body">

                            <?= number_format(
                                $totalMovies
                            ) ?>

                        </strong>


                        <?= $totalMovies === 1
                            ? 'movie'
                            : 'movies'
                        ?>


                    <?php else: ?>

                        No movies match your current filters.

                    <?php endif; ?>

                </p>

            </div>



            <!-- =================================================
                 CURRENT SORT
            ================================================== -->

            <?php if (
                $sort !== ''
            ): ?>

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
                    ">

                    <i
                        class="
                            fa-solid

                            <?= $sort === 'az'
                                ? 'fa-arrow-down-a-z'
                                : 'fa-arrow-down-z-a'
                            ?>

                            me-1
                        "></i>


                    <?= $sort === 'az'
                        ? 'A-Z'
                        : 'Z-A'
                    ?>

                </span>


            <?php else: ?>


                <span
                    class="
                        badge
                        bg-body-tertiary
                        text-body-secondary
                        border
                        border-secondary-subtle
                        rounded-pill
                        px-3
                        py-2
                    ">

                    <i
                        class="
                            fa-solid
                            fa-bars-staggered
                            text-warning
                            me-1
                        "></i>

                    Default Order

                </span>


            <?php endif; ?>


        </div>



        <!-- =====================================================
             MOVIE GRID
        ====================================================== -->

        <?php if (
            !empty($movies)
        ): ?>


            <!--
            =========================================================
            RESPONSIVE GRID

            Phone        = 1
            Small        = 2
            Desktop      = 3
            Large Screen = 4
            =========================================================
            -->

            <div
                class="
                    row
                    row-cols-1
                    row-cols-sm-2
                    row-cols-lg-3
                    row-cols-xl-4
                    g-4
                ">


                <?php foreach (
                    $movies as $movie
                ): ?>


                    <?php


                    /* =============================================
                       MOVIE GENRES
                    ============================================== */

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


                    $movieStatus =
                        $movie['status']
                        ?? '';


                    $movieId =
                        (int) (
                            $movie['movie_id']
                            ?? 0
                        );


                    ?>


                    <div
    id="movie-<?= (int)$movieId ?>"
    class="
        col
        movie-item
        <?= $selectedMovieId === $movieId 
            ? 'border border-warning rounded-4 p-2'
            : ''
        ?>
    "
>
                        <article
                            class="
                                card
                                movie-card
                                h-100
                                bg-body
                                border
                                border-secondary-subtle
                                rounded-4
                                overflow-hidden
                                shadow-sm
                                position-relative
                            ">


                            <!-- =====================================
                                 POSTER
                            ====================================== -->

                            <div
                                class="
                                    position-relative
                                    bg-body-tertiary
                                    overflow-hidden
                                ">

                                <img
                                    src="uploads/posters/<?= moviesEscape(
                                                                $movie['poster']
                                                                    ?? ''
                                                            ) ?>"
                                    alt="<?= moviesEscape(
                                                $movie['title']
                                                    ?? 'Movie Poster'
                                            ) ?>"
                                    class="
                                        w-100
                                        object-fit-cover
                                        movie-poster
                                    "
                                    height="360"
                                    loading="lazy">



                                <!-- =================================
                                     STATUS
                                ================================== -->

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
                                        shadow-sm

                                        <?= $movieStatus ===
                                            'Now Showing'

                                            ? 'bg-danger text-white'

                                            : 'bg-primary text-white'
                                        ?>
                                    ">

                                    <i
                                        class="
                                            fa-solid

                                            <?= $movieStatus ===
                                                'Now Showing'

                                                ? 'fa-circle-play'

                                                : 'fa-calendar-days'
                                            ?>

                                            me-1
                                        "></i>


                                    <?= moviesEscape(
                                        $movieStatus
                                    ) ?>

                                </span>


                            </div>



                            <!-- =====================================
                                 CARD BODY
                            ====================================== -->

                            <div
                                class="
                                    card-body
                                    p-4
                                ">


                                <!-- =================================
                                     TITLE
                                ================================== -->

                                <h5
                                    class="
                                        fw-bold
                                        text-body
                                        mb-3
                                    ">

                                    <a
                                        href="movie_details.php?id=<?= $movieId ?>"
                                        class="
                                            text-body
                                            text-decoration-none
                                            stretched-link
                                        "
                                        aria-label="View <?= moviesEscape(
                                                                $movie['title']
                                                                    ?? 'movie'
                                                            ) ?> details">

                                        <?= moviesEscape(
                                            $movie['title']
                                                ?? ''
                                        ) ?>

                                    </a>

                                </h5>



                                <!-- =================================
                                     GENRES
                                ================================== -->

                                <div class="mb-4">

                                    <div
                                        class="
                                            d-flex
                                            flex-wrap
                                            gap-2
                                        ">


                                        <?php if (
                                            !empty($movieGenres)
                                        ): ?>


                                            <?php foreach (
                                                $movieGenres
                                                as $movieGenre
                                            ): ?>

                                                <span
                                                    class="
                                                        badge
                                                        bg-warning-subtle
                                                        text-warning-emphasis
                                                        border
                                                        border-warning-subtle
                                                        rounded-pill
                                                        px-2
                                                        py-2
                                                        fw-normal
                                                    ">

                                                    <?= moviesEscape(
                                                        $movieGenre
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



                                <!-- =================================
                                     MOVIE INFORMATION
                                ================================== -->

                                <div
                                    class="
                                        bg-body-tertiary
                                        border
                                        border-secondary-subtle
                                        rounded-3
                                        p-3
                                    ">


                                    <!-- DURATION -->

                                    <div
                                        class="
                                            d-flex
                                            justify-content-between
                                            align-items-center
                                            gap-3
                                            pb-2
                                            mb-2
                                            border-bottom
                                            border-secondary-subtle
                                        ">

                                        <span
                                            class="
                                                text-body-secondary
                                                small
                                            ">

                                            <i
                                                class="
                                                    fa-regular
                                                    fa-clock
                                                    text-warning
                                                    me-2
                                                "></i>

                                            Duration

                                        </span>


                                        <span
                                            class="
                                                fw-semibold
                                                text-body
                                                small
                                                text-end
                                            ">

                                            <?= moviesEscape(
                                                $movie['duration']
                                                    ?? 'TBA'
                                            ) ?>

                                        </span>

                                    </div>



                                    <!-- LANGUAGE -->

                                    <div
                                        class="
                                            d-flex
                                            justify-content-between
                                            align-items-center
                                            gap-3
                                        ">

                                        <span
                                            class="
                                                text-body-secondary
                                                small
                                            ">

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-language
                                                    text-warning
                                                    me-2
                                                "></i>

                                            Language

                                        </span>


                                        <span
                                            class="
                                                fw-semibold
                                                text-body
                                                small
                                                text-end
                                            ">

                                            <?= moviesEscape(
                                                $movie['language']
                                                    ?? 'TBA'
                                            ) ?>

                                        </span>

                                    </div>


                                </div>


                            </div>


                        </article>

                    </div>


                <?php endforeach; ?>


            </div>



        <?php else: ?>


            <!-- =================================================
                 EMPTY STATE
            ================================================== -->

            <div
                class="
                    bg-body-tertiary
                    border
                    border-secondary-subtle
                    rounded-4
                    text-center
                    p-5
                ">

                <span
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
                        width:72px;
                        height:72px;
                    ">

                    <i
                        class="
                            fa-solid
                            fa-film
                            fa-2x
                        "></i>

                </span>


                <h3
                    class="
                        fw-bold
                        text-body
                        mb-2
                    ">

                    No Movies Found

                </h3>


                <p
                    class="
                        text-body-secondary
                        mb-4
                    ">

                    Try another movie title,
                    genre or movie status.

                </p>


                <a
                    href="movies.php"
                    class="
                        btn
                        btn-warning
                        rounded-pill
                        px-4
                        fw-semibold
                        shadow-sm
                    ">

                    <i
                        class="
                            fa-solid
                            fa-rotate-left
                            me-2
                        "></i>

                    View All Movies

                </a>


            </div>


        <?php endif; ?>


    </div>

</main>

<script src="js/movie_select.js"></script>
<script src="js/movie-hover.js"></script>


<?php include "includes/footer.php"; ?>