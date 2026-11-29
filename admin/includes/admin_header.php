<?php

require_once __DIR__ . '/admin_init.php';

adminRequireAuth();


$pageTitle = $pageTitle ?? 'Dashboard';
$activePage = $activePage ?? '';
$pageScript = $pageScript ?? '';



$moviesOpen = in_array(
    $activePage,
    [
        'add_movie',
        'manage_movies',
        'edit_movie'
    ],
    true
);


include __DIR__ . '/admin_head.php';

?>



<!-- MOBILE NAVBAR -->

<nav class="navbar navbar-dark bg-dark d-lg-none sticky-top shadow">

    <div class="container-fluid">


        <button
            class="btn btn-outline-light"
            data-bs-toggle="offcanvas"
            data-bs-target="#mobileSidebar">

            <i class="fa-solid fa-bars"></i>

        </button>



        <a href="dashboard.php"
           class="navbar-brand fw-bold">

            CineBook

            <span class="badge bg-warning text-dark">
                Admin
            </span>

        </a>


    </div>

</nav>






<!-- MOBILE SIDEBAR -->

<div class="offcanvas offcanvas-start text-bg-dark"
     id="mobileSidebar">


    <div class="offcanvas-header border-bottom">


        <h5 class="fw-bold">

            CineBook

            <span class="badge bg-warning text-dark">
                Admin
            </span>

        </h5>


        <button
            class="btn-close btn-close-white"
            data-bs-dismiss="offcanvas">

        </button>


    </div>





    <div class="offcanvas-body">


        <?php

        $mobile = true;

        include __DIR__.'/sidebar_menu.php';

        $mobile = false;

        ?>


    </div>


</div>








<!-- PAGE -->

<div class="container-fluid">

<div class="row">






<!-- DESKTOP SIDEBAR -->

<aside class="col-lg-2 d-none d-lg-block px-0">


<div
class="bg-dark text-white vh-100 position-fixed p-3 shadow overflow-auto"
style="width:16.6667%;"
>


    <a href="dashboard.php"
       class="text-decoration-none text-white d-flex align-items-center gap-2 mb-3">


        <span class="fs-4 fw-bold">
            CineBook
        </span>


        <span class="badge bg-warning text-dark">
            Admin
        </span>


    </a>



    <hr class="border-secondary">





    <?php include __DIR__.'/sidebar_menu.php'; ?>



</div>


</aside>







<!-- CONTENT -->

<main
class="col-lg-10 offset-lg-2 px-4 py-4 bg-body-tertiary"
style="min-height:100vh;"
>