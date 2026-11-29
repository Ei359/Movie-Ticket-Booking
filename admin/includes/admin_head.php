<?php

$pageTitle = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle
    : 'Admin';

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">


    <title>
        <?= adminEscape($pageTitle) ?> | CineBook Admin
    </title>



    <!-- APPLY SAVED THEME BEFORE PAGE LOAD -->

    <script>

        const savedTheme =
            localStorage.getItem("admin-theme") || "light";


        document.documentElement.setAttribute(
            "data-bs-theme",
            savedTheme
        );

    </script>



    <link rel="stylesheet" href="../css/bootstrap.min.css">

    <link rel="stylesheet" href="../css/all.min.css">


</head>


<body class="bg-body text-body min-vh-100 d-flex flex-column">