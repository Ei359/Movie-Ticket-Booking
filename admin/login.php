<?php

require_once __DIR__ . '/includes/admin_init.php';


if (adminIsLoggedIn()) {

    adminRedirect('dashboard.php');
}


$error = '';
$flash = adminGetFlash();
$username = '';



if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {


    $username = trim((string) ($_POST['username'] ?? ''));

    $password = (string) ($_POST['password'] ?? '');



    if (!adminVerifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {


        $error = 'Your session expired. Refresh the page and try again.';
    } elseif ($username === '' || $password === '') {


        $error = 'Enter your username and password.';
    } else {


        $stmt = $pdo->prepare(
            'SELECT admin_id, username, password
             FROM admins
             WHERE username = ?
             LIMIT 1'
        );


        $stmt->execute([$username]);


        $admin = $stmt->fetch(PDO::FETCH_ASSOC);



        $validPassword = false;

        $usesHash = false;



        if ($admin) {


            $storedPassword = (string)$admin['password'];


            $passwordInfo =
                password_get_info($storedPassword);



            $usesHash =
                !empty($passwordInfo['algo']);



            if ($usesHash) {


                $validPassword =
                    password_verify(
                        $password,
                        $storedPassword
                    );
            } else {


                $validPassword =
                    hash_equals(
                        $storedPassword,
                        $password
                    );
            }
        }




        if ($admin && $validPassword) {


            session_regenerate_id(true);



            $_SESSION['admin_id'] =
                (int)$admin['admin_id'];



            $_SESSION['admin_username'] =
                (string)$admin['username'];



            $_SESSION['admin_csrf_token'] =
                bin2hex(random_bytes(32));



            if (!$usesHash) {


                $newHash =
                    password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );


                if ($newHash !== false) {


                    $update =
                        $pdo->prepare(
                            'UPDATE admins
                             SET password=?
                             WHERE admin_id=?'
                        );


                    $update->execute([
                        $newHash,
                        (int)$admin['admin_id']
                    ]);
                }
            }



            adminSetFlash(
                'Welcome back, ' . $admin['username'] . '.'
            );


            adminRedirect(
                'dashboard.php'
            );
        }



        $error =
            'Invalid username or password.';
    }
}



$pageTitle = 'Admin Login';

$pageScript = 'login';

include __DIR__ . '/includes/admin_head.php';

?>



<main class="container py-4 py-lg-5 flex-grow-1 d-flex align-items-center">


    <div class="w-100">



        <!-- THEME -->

        <div class="d-flex justify-content-end mb-3">


            <div class="d-flex gap-2">


                <button
                    type="button"
                    class="btn btn-sm login-theme-btn"
                    data-theme="light"
                    onclick="changeTheme('light')">

                    <i class="fa-solid fa-sun me-1"></i>

                    Light

                </button>


                <button
                    type="button"
                    class="btn btn-sm login-theme-btn"
                    data-theme="dark"
                    onclick="changeTheme('dark')">

                    <i class="fa-solid fa-moon me-1"></i>

                    Dark

                </button>

            </div>


        </div>






        <div class="row justify-content-center">


            <div class="col-12 col-xl-9">



                <div class="card bg-body border-0 shadow-lg overflow-hidden">



                    <div class="row g-0">





                        <!-- LEFT PANEL -->

                        <div class="
col-lg-5
bg-body-secondary
text-body
p-4
p-lg-5
d-flex
flex-column
justify-content-between
">


                            <div>


                                <span class="badge text-bg-warning rounded-pill mb-4">

                                    CineBook Admin

                                </span>



                                <h1 class="display-6 fw-bold mb-3">

                                    Manage your cinema in one place.

                                </h1>



                                <p class="text-body-secondary">

                                    Add movies, review customer feedback and keep CineBook content up to date.

                                </p>


                            </div>



                            <div class="small text-body-secondary mt-5">

                                Authorized administrators only.

                            </div>


                        </div>







                        <!-- LOGIN PANEL -->


                        <div class="col-lg-7 bg-body p-4 p-lg-5">


                            <div class="mx-auto" style="max-width:460px;">



                                <div class="mb-4">


                                    <h2 class="h3 fw-bold">

                                        Welcome back

                                    </h2>


                                    <p class="text-body-secondary">

                                        Sign in to continue to the admin dashboard.

                                    </p>


                                </div>





                                <?php if ($flash): ?>

                                    <div class="alert alert-<?= adminEscape($flash['type'] ?? 'info') ?>">

                                        <?= adminEscape($flash['message'] ?? '') ?>

                                    </div>

                                <?php endif; ?>






                                <?php if ($error !== ''): ?>

                                    <div class="alert alert-danger">

                                        <?= adminEscape($error) ?>

                                    </div>

                                <?php endif; ?>







                                <form method="POST">


                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= adminEscape(adminCsrfToken()) ?>">





                                    <div class="mb-3">


                                        <label class="form-label fw-semibold">

                                            Username

                                        </label>


                                        <input
                                            class="form-control form-control-lg"
                                            type="text"
                                            name="username"
                                            value="<?= adminEscape($username) ?>"
                                            required
                                            autofocus>


                                    </div>






                                    <div class="mb-4">


                                        <label class="form-label fw-semibold">

                                            Password

                                        </label>



                                        <div class="input-group input-group-lg">


                                            <input
                                                class="form-control"
                                                id="password"
                                                type="password"
                                                name="password"
                                                required>



                                            <button
                                                class="btn btn-outline-secondary"
                                                id="togglePassword"
                                                type="button">

                                                Show

                                            </button>


                                        </div>


                                    </div>







                                    <button
                                        class="btn btn-warning btn-lg w-100 fw-semibold"
                                        name="login"
                                        type="submit">


                                        Sign In


                                    </button>




                                </form>






                                <div class="text-center mt-4">


                                    <a
                                        href="../index.php"
                                        class="text-decoration-none">

                                        Back to CineBook website

                                    </a>


                                </div>




                            </div>


                        </div>


                    </div>


                </div>


            </div>


        </div>


</main>



<?php include __DIR__ . '/includes/admin_scripts.php'; ?>


</body>

</html>