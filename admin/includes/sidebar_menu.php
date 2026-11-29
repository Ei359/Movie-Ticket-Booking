<?php

$activePage = $activePage ?? '';
$moviesOpen = $moviesOpen ?? false;


$movieMenuId = isset($mobile) && $mobile
    ? 'movieMenuMobile'
    : 'movieMenu';

?>


<div class="nav flex-column gap-2">


    <!-- DASHBOARD -->

    <a href="dashboard.php"
        class="nav-link rounded-3 d-flex align-items-center gap-2
<?= $activePage === 'dashboard'
    ? 'bg-white text-dark fw-semibold shadow-sm'
    : 'text-white' ?>">

        <i class="fa-solid fa-gauge"></i>

        Dashboard

    </a>




    <!-- MOVIES -->

    <a href="#<?= $movieMenuId ?>"
        data-bs-toggle="collapse"
        aria-expanded="<?= $moviesOpen ? 'true' : 'false' ?>"
        class="nav-link rounded-3 d-flex align-items-center gap-2 text-white">

        <i class="fa-solid fa-film"></i>

        Movies

    </a>



    <div id="<?= $movieMenuId ?>"
        class="collapse <?= $moviesOpen ? 'show' : '' ?>">


        <div class="ms-3">


            <a href="add_movie.php"
                class="nav-link rounded-3 small
<?= $activePage === 'add_movie'
    ? 'bg-white text-dark fw-semibold shadow-sm'
    : 'text-white-50' ?>">

                <i class="fa-solid fa-plus me-2"></i>

                Add Movie

            </a>




            <a href="manage_movies.php"
                class="nav-link rounded-3 small
<?= in_array(
    $activePage,
    [
        'manage_movies',
        'edit_movie'
    ],
    true
)
    ? 'bg-white text-dark fw-semibold shadow-sm'
    : 'text-white-50' ?>">

                <i class="fa-solid fa-list me-2"></i>

                Manage Movies

            </a>


        </div>

    </div>





    <!-- SHOWTIMES -->

    <a href="manage_showtimes.php"
        class="nav-link rounded-3 d-flex align-items-center gap-2
<?= $activePage === 'showtimes'
    ? 'bg-white text-dark fw-semibold shadow-sm'
    : 'text-white' ?>">

        <i class="fa-solid fa-calendar"></i>

        Showtimes

    </a>





    <!-- BOOKINGS -->

    <a href="manage_bookings.php"
        class="nav-link rounded-3 d-flex align-items-center gap-2
<?= $activePage === 'bookings'
    ? 'bg-white text-dark fw-semibold shadow-sm'
    : 'text-white' ?>">

        <i class="fa-solid fa-ticket"></i>

        Bookings

    </a>





    <!-- SEATS -->

    <a href="manage_seats.php"
        class="nav-link rounded-3 d-flex align-items-center gap-2
<?= $activePage === 'seats'
    ? 'bg-white text-dark fw-semibold shadow-sm'
    : 'text-white' ?>">

        <i class="fa-solid fa-chair"></i>

        Seats

    </a>





    <!-- REVIEWS -->

    <a href="reviews.php"
        class="nav-link rounded-3 d-flex align-items-center gap-2
<?= $activePage === 'reviews'
    ? 'bg-white text-dark fw-semibold shadow-sm'
    : 'text-white' ?>">

        <i class="fa-solid fa-star"></i>

        Reviews

    </a>





    <!-- MESSAGES -->

    <a href="manage_messages.php"
        class="nav-link rounded-3 d-flex align-items-center gap-2
<?= $activePage === 'messages'
    ? 'bg-white text-dark fw-semibold shadow-sm'
    : 'text-white' ?>">

        <i class="fa-solid fa-envelope"></i>

        Messages

    </a>





    <!-- REPORTS -->

    <a href="reports.php"
        class="nav-link rounded-3 d-flex align-items-center gap-2
<?= $activePage === 'reports'
    ? 'bg-white text-dark fw-semibold shadow-sm'
    : 'text-white' ?>">

        <i class="fa-solid fa-chart-line"></i>

        Reports

    </a>





    <hr class="border-secondary my-3">





    <!-- THEME -->

    <div class="text-white small mb-2">

        <i class="fa-solid fa-palette me-2"></i>

        Theme

    </div>


    <div class="d-flex gap-2">


        <button
            type="button"
            class="btn btn-sm theme-btn"
            data-theme="light"
            onclick="changeTheme('light')">

            <i class="fa-solid fa-sun me-1"></i>

            Light

        </button>



        <button
            type="button"
            class="btn btn-sm theme-btn"
            data-theme="dark"
            onclick="changeTheme('dark')">

            <i class="fa-solid fa-moon me-1"></i>

            Dark

        </button>


    </div>


    <hr class="border-secondary my-3">


    <!-- LOGOUT -->

    <a href="logout.php"
        class="nav-link rounded-3 d-flex align-items-center gap-2 text-danger">

        <i class="fa-solid fa-right-from-bracket"></i>

        Logout

    </a>



</div>