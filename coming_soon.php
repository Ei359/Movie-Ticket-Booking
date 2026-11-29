<?php

require "includes/db.php";

include "includes/header.php";
include "includes/navbar.php";


// =====================================
// GET VALUES
// =====================================

$search = $_GET['search'] ?? "";

$genre = $_GET['genre'] ?? "All";

$sort = $_GET['sort'] ?? "latest";


// ONLY COMING SOON

$status = "Coming Soon";




// =====================================
// PAGINATION
// =====================================

$limit = 8;

$page = max(1, intval($_GET['page'] ?? 1));

$offset = ($page - 1) * $limit;




// =====================================
// MOVIE QUERY
// =====================================

$sql = "

SELECT *

FROM movies

WHERE status = ?

";


$params = [

    $status

];




// SEARCH

if (!empty($search)) {

    $sql .= " AND title LIKE ? ";

    $params[] = "%" . $search . "%";
}



// GENRE

if ($genre != "All") {

    $sql .= " AND genre LIKE ? ";

    $params[] = "%" . $genre . "%";
}




// SORT

switch ($sort) {


    case "rating":

        $sql .= " ORDER BY rating DESC";

        break;


    case "release":

        $sql .= " ORDER BY release_date ASC";

        break;


    case "name":

        $sql .= " ORDER BY title ASC";

        break;


    default:

        $sql .= " ORDER BY release_date ASC";

        break;
}



$sql .= " LIMIT $limit OFFSET $offset";




$stmt = $pdo->prepare($sql);

$stmt->execute($params);


$movies = $stmt->fetchAll(PDO::FETCH_ASSOC);





// =====================================
// COUNT
// =====================================


$countSql = "

SELECT COUNT(*)

FROM movies

WHERE status = ?

";


$countParams = [

    $status

];




if (!empty($search)) {


    $countSql .= " AND title LIKE ? ";

    $countParams[] = "%" . $search . "%";
}




if ($genre != "All") {


    $countSql .= " AND genre LIKE ? ";

    $countParams[] = "%" . $genre . "%";
}



$countStmt = $pdo->prepare($countSql);

$countStmt->execute($countParams);


$totalMovies = $countStmt->fetchColumn();


$totalPages = ceil($totalMovies / $limit);



?>



<div class="container py-5">



    <!-- TITLE -->

    <div class="text-center mb-5">


        <h1 class="fw-bold text-body">

            Coming Soon Movies

        </h1>


        <p class="text-secondary">

            Discover upcoming movies and reserve your seats early.

        </p>


    </div>






    <!-- FILTER CARD -->


    <div class="card border-0 shadow rounded-4 mb-4 bg-body-tertiary">


        <div class="card-body p-4">



            <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">


                <div>


                    <h5 class="fw-bold text-body mb-1">


                        <i class="fa-solid fa-calendar-days text-warning me-2"></i>


                        Find Upcoming Movies


                    </h5>


                    <small class="text-secondary">

                        Search, filter and sort upcoming movies.

                    </small>


                </div>




                <span class="badge bg-warning text-dark rounded-pill px-3 py-2">


                    <i class="fa-solid fa-film me-1"></i>


                    <?= number_format($totalMovies) ?> Movies


                </span>


            </div>






            <form method="GET">


                <div class="row g-3 align-items-end">



                    <!-- SEARCH -->


                    <div class="col-lg-5">


                        <label class="form-label fw-semibold">

                            Movie Title

                        </label>


                        <div class="input-group">


                            <span class="input-group-text bg-warning border-warning">

                                <i class="fa-solid fa-search text-dark"></i>

                            </span>



                            <input

                                type="text"

                                name="search"

                                class="form-control bg-body text-body"

                                placeholder="Search upcoming movie..."

                                value="<?= htmlspecialchars($search) ?>">



                        </div>


                    </div>






                    <!-- GENRE -->


                    <div class="col-lg-2">


                        <label class="form-label fw-semibold">

                            Genre

                        </label>


                        <select

                            name="genre"

                            class="form-select bg-body text-body">



                            <option value="All">

                                All Genres

                            </option>



                            <?php

                            $genres = [

                                "Action",
                                "Adventure",
                                "Animation",
                                "Comedy",
                                "Crime",
                                "Drama",
                                "Family",
                                "Fantasy",
                                "Horror",
                                "Romance",
                                "Sci-Fi",
                                "Thriller"

                            ];


                            foreach ($genres as $g):

                            ?>


                                <option

                                    value="<?= $g ?>"

                                    <?= $genre == $g ? "selected" : "" ?>>


                                    <?= $g ?>


                                </option>


                            <?php endforeach; ?>


                        </select>


                    </div>








                    <!-- SORT -->


                    <div class="col-lg-2">


                        <label class="form-label fw-semibold">

                            Sort By

                        </label>


                        <select

                            name="sort"

                            class="form-select bg-body text-body">


                            <option value="latest">

                                Release Soon

                            </option>


                            <option value="rating"
                                <?= $sort == "rating" ? "selected" : "" ?>>

                                Highest Rating

                            </option>



                            <option value="release"
                                <?= $sort == "release" ? "selected" : "" ?>>

                                Release Date

                            </option>



                            <option value="name"
                                <?= $sort == "name" ? "selected" : "" ?>>

                                A-Z

                            </option>



                        </select>


                    </div>







                    <!-- BUTTONS -->


                    <div class="col-lg-3">


                        <label class="form-label d-none d-lg-block">

                            &nbsp;

                        </label>



                        <div class="d-grid gap-2 d-md-flex">



                            <button

                                type="submit"

                                class="btn btn-warning flex-fill fw-semibold rounded-pill">


                                <i class="fa-solid fa-filter me-2"></i>


                                Filter


                            </button>




                            <a

                                href="movies.php"

                                class="btn btn-outline-secondary rounded-pill">


                                <i class="fa-solid fa-rotate-left"></i>


                            </a>



                        </div>


                    </div>

                </div>

            </form>



        </div>


    </div>


    <!-- MOVIE GRID -->


    <div class="row g-4">


        <?php if (count($movies) > 0): ?>


            <?php foreach ($movies as $movie): ?>


                <div class="col-6 col-md-4 col-lg-3">

                    <div class="card movie-card h-100 border-0 shadow rounded-4 overflow-hidden bg-body">

                        <!-- Poster -->
                        <div class="position-relative overflow-hidden">

                            <img
                                src="uploads/posters/<?= htmlspecialchars($movie['poster']) ?>"
                                class="w-100 movie-poster"
                                alt="<?= htmlspecialchars($movie['title']) ?>"
                                style="height:360px;object-fit:cover;">

                            <!-- Rating -->
                            <span class="position-absolute top-0 end-0 m-3 badge rounded-pill bg-warning text-dark px-3 py-2">

                                <i class="fa-solid fa-star me-1"></i>

                                <?= htmlspecialchars($movie['rating']) ?>

                            </span>

                            <!-- Coming Soon -->
                            <span class="position-absolute bottom-0 start-0 m-3 badge rounded-pill bg-primary">

                                Coming Soon

                            </span>

                        </div>

                        <!-- Content -->
                        <div class="card-body p-3">

                            <h5 class="fw-bold text-body text-truncate mb-2">

                                <?= htmlspecialchars($movie['title']) ?>

                            </h5>

                            <!-- Genre -->
                            <div class="mb-3">

                                <?php
                                $movieGenres = explode(",", $movie['genre']);

                                foreach (array_slice($movieGenres, 0, 2) as $g):
                                ?>

                                    <span class="badge bg-primary-subtle text-primary rounded-pill me-1">

                                        <?= htmlspecialchars(trim($g)) ?>

                                    </span>

                                <?php endforeach; ?>

                            </div>

                            <!-- Duration -->
                            <div class="small text-secondary mb-2">

                                <i class="fa-solid fa-clock me-2 text-warning"></i>

                                <?= htmlspecialchars($movie['duration']) ?>

                            </div>

                            <!-- Language -->
                            <div class="small text-secondary mb-3">

                                <i class="fa-solid fa-language me-2 text-warning"></i>

                                <?= htmlspecialchars($movie['language']) ?>

                            </div>

                            <!-- Button -->
                            <a
                                href="movie_details.php?id=<?= $movie['movie_id'] ?>"
                                class="btn btn-warning rounded-pill w-100 fw-bold">

                                <i class="fa-solid fa-circle-info me-2"></i>

                                View Details

                            </a>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>


        <?php else: ?>


            <div class="text-center py-5">


                <i class="fa-solid fa-film fa-4x text-warning mb-3"></i>


                <h3 class="fw-bold">

                    No Upcoming Movies

                </h3>


                <p class="text-secondary">

                    Please check again later.

                </p>


            </div>


        <?php endif; ?>


    </div>






    <!-- PAGINATION -->


    <?php if ($totalPages > 1): ?>


        <nav class="mt-5">


            <ul class="pagination justify-content-center">


                <?php for ($i = 1; $i <= $totalPages; $i++): ?>


                    <li class="page-item <?= $page == $i ? "active" : "" ?>">


                        <a class="page-link rounded-pill mx-1"

                            href="?search=<?= urlencode($search) ?>&genre=<?= $genre ?>&sort=<?= $sort ?>&page=<?= $i ?>">


                            <?= $i ?>


                        </a>


                    </li>


                <?php endfor; ?>


            </ul>


        </nav>


    <?php endif; ?>



</div>



<?php include "includes/footer.php"; ?>