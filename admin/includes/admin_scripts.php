<script src="../js/bootstrap.bundle.min.js"></script>

<script src="js/admin_theme.js"></script>


<?php

$pageScript = isset($pageScript)
    ? (string)$pageScript
    : '';


$allowedPageScripts = [

    'login',
    'dashboard',
    'add_movie',
    'management',
    'reviews'
];


if(
    in_array(
        $pageScript,
        $allowedPageScripts,
        true
    )
):

?>

<script src="js/<?= adminEscape($pageScript) ?>.js"></script>

<?php endif; ?>