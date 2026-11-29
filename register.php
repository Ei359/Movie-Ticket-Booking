<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   ALREADY LOGGED IN
========================================================= */

if (!empty($_SESSION['customer_id'])) {

    header(
        'Location: settings.php'
    );

    exit;
}


/* =========================================================
   DATABASE
========================================================= */

require 'includes/db.php';


$pdo->setAttribute(
    PDO::ATTR_ERRMODE,
    PDO::ERRMODE_EXCEPTION
);


/* =========================================================
   DEFAULT VALUES
========================================================= */

$message = '';

$name = '';

$email = '';

$phone = '';

$terms = '';


/* =========================================================
   HELPERS
========================================================= */

function registerEscape(
    mixed $value
): string {

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function registerTextLength(
    string $value
): int {

    if (
        function_exists(
            'mb_strlen'
        )
    ) {

        return mb_strlen(
            $value,
            'UTF-8'
        );
    }


    return strlen(
        $value
    );
}


/* =========================================================
   ALERT
========================================================= */

function registerAlert(
    string $type,
    string $title,
    string $text
): string {

    $icon =
        'fa-circle-exclamation';


    if (
        $type ===
        'success'
    ) {

        $icon =
            'fa-circle-check';
    } elseif (
        $type ===
        'warning'
    ) {

        $icon =
            'fa-triangle-exclamation';
    }


    return '

        <div
            class="
                alert
                alert-' . registerEscape($type) . '
                alert-dismissible
                fade
                show
                rounded-4
                shadow-sm
            "

            role="alert"
        >

            <div
                class="
                    d-flex
                    align-items-start
                    gap-3
                "
            >

                <i
                    class="
                        fa-solid
                        ' . registerEscape($icon) . '
                        fa-lg
                        mt-1
                    "
                ></i>


                <div class="flex-grow-1">

                    <div
                        class="
                            fw-bold
                            mb-1
                        "
                    >

                        ' . registerEscape($title) . '

                    </div>


                    <div class="small">

                        ' . registerEscape($text) . '

                    </div>

                </div>

            </div>


            <button
                type="button"

                class="btn-close"

                data-bs-dismiss="alert"

                aria-label="Close"
            ></button>

        </div>

    ';
}


/* =========================================================
   SAVE OLD VALUES
========================================================= */

function saveOldRegisterValues(
    string $name,
    string $email,
    string $phone,
    string $terms
): void {

    $_SESSION['old_register'] = [

        'name' =>
        $name,

        'email' =>
        $email,

        'phone' =>
        $phone,

        'terms' =>
        $terms

    ];
}


/* =========================================================
   ERROR REDIRECT
========================================================= */

function registerErrorRedirect(
    string $type,
    string $title,
    string $text,
    string $name,
    string $email,
    string $phone,
    string $terms
): void {

    saveOldRegisterValues(
        $name,
        $email,
        $phone,
        $terms
    );


    $_SESSION['register_message'] =
        registerAlert(
            $type,
            $title,
            $text
        );


    header(
        'Location: register.php'
    );


    exit;
}


/* =========================================================
   FLASH MESSAGE
========================================================= */

if (
    isset(
        $_SESSION['register_message']
    )
) {

    $message =
        (string)
        $_SESSION['register_message'];


    unset(
        $_SESSION['register_message']
    );
}


/* =========================================================
   RESTORE OLD VALUES
========================================================= */

if (
    isset(
        $_SESSION['old_register']
    )

    &&

    is_array(
        $_SESSION['old_register']
    )
) {

    $oldRegister =
        $_SESSION['old_register'];


    $name =
        trim(
            (string) (
                $oldRegister['name']
                ?? ''
            )
        );


    $email =
        trim(
            (string) (
                $oldRegister['email']
                ?? ''
            )
        );


    $phone =
        trim(
            (string) (
                $oldRegister['phone']
                ?? ''
            )
        );


    $terms =
        (string) (
            $oldRegister['terms']
            ?? ''
        );


    unset(
        $_SESSION['old_register']
    );
}


/* =========================================================
   BOOKING / PAYMENT RETURN
========================================================= */

$returnAfterLogin =
    $_SESSION['redirect_after_login']
    ?? '';


$returnMessage =
    '';


if (
    is_string(
        $returnAfterLogin
    )
) {

    if (
        stripos(
            $returnAfterLogin,
            'booking.php'
        )
        !==
        false
    ) {

        $returnMessage =
            'Create your account, then sign in to continue your selected-seat booking.';
    } elseif (
        stripos(
            $returnAfterLogin,
            'payment.php'
        )
        !==
        false
    ) {

        $returnMessage =
            'Create your account, then sign in to continue your checkout.';
    }
}


/* =========================================================
   CSRF
========================================================= */

if (
    empty($_SESSION['register_csrf_token'])
) {

    $_SESSION['register_csrf_token'] =
        bin2hex(
            random_bytes(32)
        );
}


/* =========================================================
   REGISTER PROCESS
========================================================= */

if (
    $_SERVER['REQUEST_METHOD']
    ===
    'POST'
) {

    /* =====================================================
       FORM VALUES
    ====================================================== */

    $csrf =
        (string) (
            $_POST['csrf_token']
            ?? ''
        );


    $name =
        trim(
            (string) (
                $_POST['name']
                ?? ''
            )
        );


    $email =
        strtolower(
            trim(
                (string) (
                    $_POST['email']
                    ?? ''
                )
            )
        );


    $phone =
        preg_replace(
            '/\D+/',
            '',
            (string) (
                $_POST['phone']
                ?? ''
            )
        );


    /*
     * Never trim passwords.
     */

    $password =
        (string) (
            $_POST['password']
            ?? ''
        );


    $confirmPassword =
        (string) (
            $_POST['confirm_password']
            ?? ''
        );


    $terms =
        isset(
            $_POST['terms']
        )
        ? 'accepted'
        : '';


    /* =====================================================
       CSRF
    ====================================================== */

    if (
        $csrf === ''

        ||

        empty($_SESSION['register_csrf_token'])

        ||

        !hash_equals(
            $_SESSION['register_csrf_token'],
            $csrf
        )
    ) {

        registerErrorRedirect(

            'danger',

            'Session Expired',

            'Your registration session expired. Refresh the page and try again.',

            $name,

            $email,

            $phone,

            $terms

        );
    }


    /* =====================================================
       REQUIRED
    ====================================================== */

    if (
        $name === ''

        ||

        $email === ''

        ||

        $phone === ''

        ||

        $password === ''

        ||

        $confirmPassword === ''
    ) {

        registerErrorRedirect(

            'danger',

            'Missing Information',

            'Please complete all required fields.',

            $name,

            $email,

            $phone,

            $terms

        );
    }


    /* =====================================================
       NAME
    ====================================================== */

    $nameLength =
        registerTextLength(
            $name
        );


    if (
        $nameLength < 3

        ||

        $nameLength > 100
    ) {

        registerErrorRedirect(

            'danger',

            'Invalid Name',

            'Full name must contain between 3 and 100 characters.',

            $name,

            $email,

            $phone,

            $terms

        );
    }


    if (
        !preg_match(
            "/^[\p{L}\p{M} .'-]+$/u",
            $name
        )
    ) {

        registerErrorRedirect(

            'danger',

            'Invalid Name',

            'Please enter a valid full name.',

            $name,

            $email,

            $phone,

            $terms

        );
    }


    /* =================================================
   EMAIL VALIDATION
================================================= */

    if (
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
        ||
        !preg_match(
            '/^[A-Z0-9._%+-]+@[A-Z0-9.-]+\.com$/i',
            $email
        )
    ) {

        registerErrorRedirect(

            'danger',

            'Invalid Email',

            'Please enter a valid email address ending with .com.',

            $name,

            $email,

            $phone,

            $terms

        );
    }

    /* =====================================================
       PHONE
    ====================================================== */

    if (
        !preg_match(
            '/^09[0-9]{9}$/',
            $phone
        )
    ) {

        registerErrorRedirect(

            'danger',

            'Invalid Phone Number',

            'Phone number must be exactly 11 digits and start with 09.',

            $name,

            $email,

            $phone,

            $terms

        );
    }


    /* =====================================================
       PASSWORD LENGTH
    ====================================================== */

    if (
        strlen(
            $password
        )
        <
        8

        ||

        strlen(
            $password
        )
        >
        72
    ) {

        registerErrorRedirect(

            'danger',

            'Weak Password',

            'Password must contain between 8 and 72 characters.',

            $name,

            $email,

            $phone,

            $terms

        );
    }


    /* =====================================================
       LOWERCASE
    ====================================================== */

    if (
        !preg_match(
            '/[a-z]/',
            $password
        )
    ) {

        registerErrorRedirect(

            'danger',

            'Weak Password',

            'Password needs at least one lowercase letter.',

            $name,

            $email,

            $phone,

            $terms

        );
    }


    /* =====================================================
       UPPERCASE
    ====================================================== */

    if (
        !preg_match(
            '/[A-Z]/',
            $password
        )
    ) {

        registerErrorRedirect(

            'danger',

            'Weak Password',

            'Password needs at least one uppercase letter.',

            $name,

            $email,

            $phone,

            $terms

        );
    }


    /* =====================================================
       NUMBER
    ====================================================== */

    if (
        !preg_match(
            '/[0-9]/',
            $password
        )
    ) {

        registerErrorRedirect(

            'danger',

            'Weak Password',

            'Password needs at least one number.',

            $name,

            $email,

            $phone,

            $terms

        );
    }


    /* =====================================================
       SPECIAL CHARACTER
    ====================================================== */

    if (
        !preg_match(
            '/[@$!%*?&^#()_\-+=]/',
            $password
        )
    ) {

        registerErrorRedirect(

            'danger',

            'Weak Password',

            'Password needs at least one special character.',

            $name,

            $email,

            $phone,

            $terms

        );
    }


    /* =====================================================
       PASSWORD MATCH
    ====================================================== */

    if (
        !hash_equals(
            $password,
            $confirmPassword
        )
    ) {

        registerErrorRedirect(

            'danger',

            'Password Mismatch',

            'Password and Confirm Password do not match.',

            $name,

            $email,

            $phone,

            $terms

        );
    }


    /* =====================================================
       TERMS
    ====================================================== */

    if (
        $terms !==
        'accepted'
    ) {

        registerErrorRedirect(

            'danger',

            'Terms Required',

            'Please agree to the Terms and Privacy Policy.',

            $name,

            $email,

            $phone,

            $terms

        );
    }


    /* =====================================================
       DATABASE
    ====================================================== */

    try {

        /* =================================================
           EMAIL EXISTS
        ================================================= */

        $checkEmail =
            $pdo->prepare("
                SELECT
                    customer_id

                FROM customers

                WHERE LOWER(email) = LOWER(?)

                LIMIT 1
            ");


        $checkEmail->execute([
            $email
        ]);


        if (
            $checkEmail->fetchColumn()
        ) {

            registerErrorRedirect(

                'warning',

                'Email Already Registered',

                'This email already has a CineBook account. Please sign in instead.',

                $name,

                $email,

                $phone,

                $terms

            );
        }


        /* =================================================
           HASH PASSWORD
        ================================================= */

        $hashedPassword =
            password_hash(
                $password,
                PASSWORD_DEFAULT
            );


        if (
            $hashedPassword ===
            false
        ) {

            throw new RuntimeException(
                'Unable to hash password.'
            );
        }

        $insert =
            $pdo->prepare("
                INSERT INTO customers
                (
                    name,
                    email,
                    phone,
                    password
                )

                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?
                )
            ");


        $insert->execute([

            $name,

            $email,

            $phone,

            $hashedPassword

        ]);


        /* =================================================
   SUCCESS
   AUTO LOGIN + WELCOME MESSAGE
================================================= */

        unset(
            $_SESSION['old_register']
        );


        /* Get newly created customer ID */

        $customerId =
            (int) $pdo->lastInsertId();


        /* Prevent session fixation */

        session_regenerate_id(true);


        /* Auto login */

        $_SESSION['customer_id'] =
            $customerId;

        $_SESSION['customer_name'] =
            $name;

        $_SESSION['customer_email'] =
            $email;


        /* Homepage welcome popup */

        $_SESSION['registration_success'] =
            true;

        $_SESSION['registered_name'] =
            $name;


        /* Rotate CSRF */

        $_SESSION['register_csrf_token'] =
            bin2hex(
                random_bytes(32)
            );


        /* Go to homepage */

        header(
            'Location: index.php'
        );

        exit;
    } catch (
        PDOException $e
    ) {

        if (
            $e->getCode()
            ===
            '23000'
        ) {

            registerErrorRedirect(

                'warning',

                'Account Already Exists',

                'This email may already be registered. Please sign in instead.',

                $name,

                $email,

                $phone,

                $terms

            );
        }


        registerErrorRedirect(

            'danger',

            'Registration Failed',

            'Unable to create your account right now. Please try again.',

            $name,

            $email,

            $phone,

            $terms

        );
    } catch (
        Throwable $e
    ) {

        registerErrorRedirect(

            'danger',

            'Registration Failed',

            'Unable to create your account right now. Please try again.',

            $name,

            $email,

            $phone,

            $terms

        );
    }
}


/* =========================================================
   LAYOUT
========================================================= */

include 'includes/header.php';

include 'includes/navbar.php';

?>


<!-- =========================================================
     REGISTER PAGE
========================================================= -->

<main
    class="
        position-relative
        min-vh-100
        overflow-hidden
    "

    style="
        background-image:
            url('uploads/images/register-bg.png');

        background-size:
            cover;

        background-position:
            center;

        background-repeat:
            no-repeat;

        background-attachment:
            fixed;
    ">


    <!-- =====================================================
         DARK PHOTO OVERLAY
    ====================================================== -->

    <div
        class="
            position-absolute
            top-0
            start-0
            w-100
            h-100
            bg-dark
            opacity-75
        "></div>


    <!-- =====================================================
         PAGE CONTENT
    ====================================================== -->

    <div
        class="
            container
            position-relative
            py-5
        "

        style="
            z-index:1;
        ">

        <div
            class="
                row
                justify-content-center
            ">

            <div
                class="
                    col-md-10
                    col-lg-8
                    col-xl-7
                    col-xxl-6
                ">


                <!-- =================================================
                     TOP BRAND
                ================================================== -->

                <div
                    class="
                        text-center
                        text-white
                        mb-4
                    ">

                    <div
                        class="
                            d-inline-flex
                            align-items-center
                            justify-content-center
                            bg-warning
                            text-dark
                            rounded-circle
                            p-3
                            mb-3
                            shadow-lg
                        ">

                        <i
                            class="
                                fa-solid
                                fa-clapperboard
                                fa-xl
                            "></i>

                    </div>


                    <h1
                        class="
                            h2
                            fw-bold
                            mb-2
                        ">

                        Join CineBook

                    </h1>


                    <p
                        class="
                            text-white-50
                            mb-0
                        ">

                        Create your account and make
                        your next movie night easier.

                    </p>

                </div>


                <!-- =================================================
                     RETURN MESSAGE
                ================================================== -->

                <?php if (
                    $returnMessage !==
                    ''
                ): ?>

                    <div
                        class="
                            alert
                            alert-warning
                            border-warning
                            rounded-4
                            shadow
                            mb-4
                        ">

                        <div
                            class="
                                d-flex
                                align-items-start
                                gap-3
                            ">

                            <i
                                class="
                                    fa-solid
                                    fa-ticket
                                    mt-1
                                "></i>


                            <div>

                                <div
                                    class="
                                        fw-bold
                                        mb-1
                                    ">

                                    Continue your booking

                                </div>


                                <div class="small">

                                    <?= registerEscape(
                                        $returnMessage
                                    ) ?>

                                </div>

                            </div>

                        </div>

                    </div>

                <?php endif; ?>


                <!-- =================================================
                     SERVER MESSAGE
                ================================================== -->

                <?= $message ?>


                <!-- =================================================
                     REGISTER CARD
                ================================================== -->

                <div
                    class="
                        card
                        bg-body
                        text-body
                        border-0
                        rounded-4
                        shadow-lg
                        overflow-hidden
                    ">


                    <!-- =================================================
                         CARD HEADER
                    ================================================== -->

                    <div
                        class="
                            card-header
                            bg-body
                            border-bottom
                            border-secondary-subtle
                            p-4
                            p-md-5
                            pb-md-4
                        ">

                        <div
                            class="
                                d-flex
                                justify-content-between
                                align-items-start
                                gap-3
                            ">

                            <div>

                                <h2
                                    class="
                                        h4
                                        fw-bold
                                        text-body
                                        mb-1
                                    ">

                                    Create your account

                                </h2>


                                <div
                                    class="
                                        text-body-secondary
                                        small
                                    ">

                                    Enter your details below.

                                </div>

                            </div>


                            <span
                                class="
                                    badge
                                    bg-success-subtle
                                    text-success-emphasis
                                    border
                                    border-success-subtle
                                    rounded-pill
                                    px-3
                                    py-2
                                ">

                                <i
                                    class="
                                        fa-solid
                                        fa-shield-halved
                                        me-1
                                    "></i>

                                Secure

                            </span>

                        </div>

                    </div>


                    <!-- =================================================
                         CARD BODY
                    ================================================== -->

                    <div
                        class="
                            card-body
                            p-4
                            p-md-5
                        ">

                        <form
                            method="POST"

                            id="registerForm"

                            novalidate>


                            <!-- =================================================
                                 CSRF
                            ================================================== -->

                            <input
                                type="hidden"

                                id="registerCsrfToken"

                                name="csrf_token"

                                value="<?= registerEscape(
                                            $_SESSION['register_csrf_token']
                                        ) ?>">


                            <!-- =================================================
                                 FULL NAME
                            ================================================== -->

                            <div class="mb-4">

                                <label
                                    for="registerName"

                                    class="
                                        form-label
                                        fw-semibold
                                    ">

                                    Full Name

                                    <span class="text-danger">
                                        *
                                    </span>

                                </label>


                                <div
                                    class="
                                        input-group
                                        input-group-lg
                                    ">

                                    <span
                                        class="
                                            input-group-text
                                            bg-body-tertiary
                                            border-secondary-subtle
                                        ">

                                        <i
                                            id="registerNameIcon"

                                            class="
                                                fa-regular
                                                fa-user
                                                text-warning
                                            "></i>

                                    </span>


                                    <input
                                        type="text"

                                        id="registerName"

                                        name="name"

                                        value="<?= registerEscape(
                                                    $name
                                                ) ?>"

                                        class="
                                            form-control
                                            border-secondary-subtle
                                        "

                                        placeholder="Enter your full name"

                                        autocomplete="name"

                                        minlength="3"

                                        maxlength="100"

                                        required>

                                </div>


                                <div
                                    id="registerNameMessage"

                                    class="
                                        form-text
                                    ">

                                    Enter at least 3 characters.

                                </div>

                            </div>


                            <!-- ================================================= 
     EMAIL
================================================== -->

                            <div class="mb-4">

                                <label
                                    for="registerEmail"
                                    class="
            form-label
            fw-semibold
        ">

                                    Email Address

                                    <span class="text-danger">
                                        *
                                    </span>

                                </label>


                                <!-- EMAIL INPUT -->

                                <div
                                    class="
            input-group
            input-group-lg
        ">

                                    <span
                                        class="
                input-group-text
                bg-body-tertiary
                border-secondary-subtle
            ">

                                        <i
                                            id="registerEmailIcon"

                                            class="
                    fa-regular
                    fa-envelope
                    text-warning
                "></i>

                                    </span>


                                    <input
                                        type="email"

                                        id="registerEmail"

                                        name="email"

                                        value="<?= registerEscape(
                                                    $email
                                                ) ?>"

                                        class="
                form-control
                border-secondary-subtle
            "

                                        placeholder="name@example.com"

                                        autocomplete="email"

                                        maxlength="255"

                                        required>

                                </div>


                                <!-- .COM INFORMATION -->

                                <div
                                    class="
            form-text
            mt-2
        ">

                                    Please use an email address ending with
                                    <strong>.com</strong>.

                                </div>


                                <!-- EMAIL STATUS -->

                                <div
                                    id="emailAvailabilityMessage"

                                    class="
            form-text
            d-flex
            align-items-center
            gap-1
            mt-1
        "

                                    aria-live="polite">

                                    <i
                                        id="emailAvailabilityIcon"

                                        class="
                fa-solid
                fa-circle-info
            "></i>


                                    <span
                                        id="emailAvailabilityText">

                                        You'll use this email to sign in.

                                    </span>

                                </div>

                            </div>

                            <!-- =================================================
                                 PHONE
                            ================================================== -->

                            <div class="mb-4">

                                <label
                                    for="registerPhone"

                                    class="
                                        form-label
                                        fw-semibold
                                    ">

                                    Phone Number

                                    <span class="text-danger">
                                        *
                                    </span>

                                </label>


                                <div
                                    class="
                                        input-group
                                        input-group-lg
                                    ">

                                    <span
                                        class="
                                            input-group-text
                                            bg-body-tertiary
                                            border-secondary-subtle
                                        ">

                                        <i
                                            id="registerPhoneIcon"

                                            class="
                                                fa-solid
                                                fa-phone
                                                text-warning
                                            "></i>

                                    </span>


                                    <input
                                        type="tel"

                                        id="registerPhone"

                                        name="phone"

                                        value="<?= registerEscape(
                                                    $phone
                                                ) ?>"

                                        class="
                                            form-control
                                            border-secondary-subtle
                                        "

                                        placeholder="09xxxxxxxxx"

                                        inputmode="numeric"

                                        autocomplete="tel"

                                        minlength="11"

                                        maxlength="11"

                                        required>

                                </div>


                                <div
                                    id="registerPhoneMessage"

                                    class="
                                        form-text
                                    ">

                                    Please enter an 11-digit phone number.

                                </div>

                            </div>


                            <hr
                                class="
                                    border-secondary-subtle
                                    my-4
                                ">


                            <!-- =================================================
                                 PASSWORD TITLE
                            ================================================== -->

                            <div
                                class="
                                    d-flex
                                    flex-wrap
                                    justify-content-between
                                    align-items-center
                                    gap-2
                                    mb-3
                                ">

                                <div>

                                    <div
                                        class="
                                            fw-bold
                                            text-body
                                        ">

                                        Create Password

                                    </div>


                                    <small
                                        class="
                                            text-body-secondary
                                        ">

                                        Choose a secure password.

                                    </small>

                                </div>


                                <span
                                    id="passwordStrengthText"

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

                                    Start typing

                                </span>

                            </div>


                            <!-- =================================================
                                 PASSWORD
                            ================================================== -->

                            <div class="mb-3">

                                <label
                                    for="registerPassword"

                                    class="
                                        form-label
                                        fw-semibold
                                    ">

                                    Password

                                    <span class="text-danger">
                                        *
                                    </span>

                                </label>


                                <div
                                    class="
                                        input-group
                                        input-group-lg
                                    ">

                                    <span
                                        class="
                                            input-group-text
                                            bg-body-tertiary
                                            border-secondary-subtle
                                        ">

                                        <i
                                            id="registerPasswordLockIcon"

                                            class="
                                                fa-solid
                                                fa-lock
                                                text-warning
                                            "></i>

                                    </span>


                                    <input
                                        type="password"

                                        id="registerPassword"

                                        name="password"

                                        class="
                                            form-control
                                            border-secondary-subtle
                                        "

                                        placeholder="Create password"

                                        autocomplete="new-password"

                                        minlength="8"

                                        maxlength="72"

                                        aria-describedby="
                                            passwordRequirements
                                            passwordStrengthText
                                        "

                                        required>


                                    <button
                                        type="button"

                                        id="toggleRegisterPassword"

                                        class="
                                            btn
                                            btn-outline-secondary
                                            border-secondary-subtle
                                        "

                                        aria-label="Show password"

                                        aria-pressed="false">

                                        <i
                                            class="
                                                fa-solid
                                                fa-eye
                                            "></i>

                                    </button>

                                </div>

                            </div>


                            <!-- =================================================
                                 PASSWORD REQUIREMENTS
                            ================================================== -->

                            <div
                                id="passwordRequirements"

                                class="
                                    bg-body-tertiary
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    p-3
                                    mb-4
                                ">

                                <div
                                    class="
                                        d-flex
                                        justify-content-between
                                        align-items-center
                                        gap-2
                                        mb-3
                                    ">

                                    <small
                                        class="
                                            fw-semibold
                                            text-body
                                        ">

                                        Password requirements

                                    </small>


                                    <span
                                        id="passwordRequirementCount"

                                        class="
                                            badge
                                            bg-body
                                            text-body-secondary
                                            border
                                            border-secondary-subtle
                                            rounded-pill
                                        ">

                                        0 / 5 complete

                                    </span>

                                </div>


                                <div class="row g-2">


                                    <!-- LENGTH -->

                                    <div class="col-sm-6">

                                        <div
                                            id="passwordRuleLength"

                                            class="
                                                d-flex
                                                align-items-center
                                                gap-2
                                                small
                                                text-body-secondary
                                            ">

                                            <i
                                                class="
                                                    password-rule-icon
                                                    fa-regular
                                                    fa-circle
                                                "></i>

                                            <span>
                                                8+ characters
                                            </span>

                                        </div>

                                    </div>


                                    <!-- UPPERCASE -->

                                    <div class="col-sm-6">

                                        <div
                                            id="passwordRuleUppercase"

                                            class="
                                                d-flex
                                                align-items-center
                                                gap-2
                                                small
                                                text-body-secondary
                                            ">

                                            <i
                                                class="
                                                    password-rule-icon
                                                    fa-regular
                                                    fa-circle
                                                "></i>

                                            <span>
                                                Uppercase letter
                                            </span>

                                        </div>

                                    </div>


                                    <!-- LOWERCASE -->

                                    <div class="col-sm-6">

                                        <div
                                            id="passwordRuleLowercase"

                                            class="
                                                d-flex
                                                align-items-center
                                                gap-2
                                                small
                                                text-body-secondary
                                            ">

                                            <i
                                                class="
                                                    password-rule-icon
                                                    fa-regular
                                                    fa-circle
                                                "></i>

                                            <span>
                                                Lowercase letter
                                            </span>

                                        </div>

                                    </div>


                                    <!-- NUMBER -->

                                    <div class="col-sm-6">

                                        <div
                                            id="passwordRuleNumber"

                                            class="
                                                d-flex
                                                align-items-center
                                                gap-2
                                                small
                                                text-body-secondary
                                            ">

                                            <i
                                                class="
                                                    password-rule-icon
                                                    fa-regular
                                                    fa-circle
                                                "></i>

                                            <span>
                                                Number
                                            </span>

                                        </div>

                                    </div>


                                    <!-- SPECIAL -->

                                    <div class="col-12">

                                        <div
                                            id="passwordRuleSpecial"

                                            class="
                                                d-flex
                                                align-items-center
                                                gap-2
                                                small
                                                text-body-secondary
                                            ">

                                            <i
                                                class="
                                                    password-rule-icon
                                                    fa-regular
                                                    fa-circle
                                                "></i>

                                            <span>
                                                Special character
                                            </span>

                                        </div>

                                    </div>

                                </div>


                                <!-- COMPLETE -->

                                <div
                                    id="passwordReadyMessage"

                                    class="
                                        alert
                                        alert-success
                                        border-success-subtle
                                        rounded-3
                                        py-2
                                        px-3
                                        small
                                        mt-3
                                        mb-0
                                        d-none
                                    ">

                                    <i
                                        class="
                                            fa-solid
                                            fa-circle-check
                                            me-1
                                        "></i>

                                    Your password meets all requirements.

                                </div>

                            </div>


                            <!-- =================================================
                                 CONFIRM PASSWORD
                            ================================================== -->

                            <div class="mb-4">

                                <label
                                    for="confirmPassword"

                                    class="
                                        form-label
                                        fw-semibold
                                    ">

                                    Confirm Password

                                    <span class="text-danger">
                                        *
                                    </span>

                                </label>


                                <div
                                    class="
                                        input-group
                                        input-group-lg
                                    ">

                                    <span
                                        class="
                                            input-group-text
                                            bg-body-tertiary
                                            border-secondary-subtle
                                        ">

                                        <i
                                            id="confirmPasswordLockIcon"

                                            class="
                                                fa-solid
                                                fa-lock
                                                text-warning
                                            "></i>

                                    </span>


                                    <input
                                        type="password"

                                        id="confirmPassword"

                                        name="confirm_password"

                                        class="
                                            form-control
                                            border-secondary-subtle
                                        "

                                        placeholder="Re-enter password"

                                        autocomplete="new-password"

                                        minlength="8"

                                        maxlength="72"

                                        required>


                                    <button
                                        type="button"

                                        id="toggleConfirmPassword"

                                        class="
                                            btn
                                            btn-outline-secondary
                                            border-secondary-subtle
                                        "

                                        aria-label="Show confirmation password"

                                        aria-pressed="false">

                                        <i
                                            class="
                                                fa-solid
                                                fa-eye
                                            "></i>

                                    </button>

                                </div>


                                <!-- MATCH STATUS -->

                                <div
                                    id="passwordMatchMessage"

                                    class="
                                        small
                                        text-body-secondary
                                        mt-2
                                        d-none
                                    "

                                    aria-live="polite">

                                    <i
                                        id="passwordMatchIcon"

                                        class="
                                            fa-regular
                                            fa-circle
                                            me-1
                                        "></i>


                                    <span
                                        id="passwordMatchText">

                                        Passwords must match.

                                    </span>

                                </div>

                            </div>


                            <!-- =================================================
                                 TERMS
                            ================================================== -->

                            <div
                                class="
                                    bg-body-tertiary
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    p-3
                                    mb-4
                                ">

                                <div class="form-check">

                                    <input
                                        type="checkbox"

                                        class="
                                            form-check-input
                                        "

                                        name="terms"

                                        id="terms"

                                        value="accepted"

                                        <?= $terms === 'accepted'
                                            ? 'checked'
                                            : ''
                                        ?>

                                        required>


                                    <label
                                        for="terms"

                                        class="
                                            form-check-label
                                            small
                                        ">

                                        I agree to the

                                        <a
                                            href="terms.php"

                                            class="
                                                text-warning-emphasis
                                                fw-bold
                                                text-decoration-none
                                            ">

                                            Terms and Conditions

                                        </a>

                                        and

                                        <a
                                            href="privacy.php"

                                            class="
                                                text-warning-emphasis
                                                fw-bold
                                                text-decoration-none
                                            ">

                                            Privacy Policy

                                        </a>.

                                    </label>

                                </div>


                                <div
                                    id="termsMessage"

                                    class="
                                        small
                                        text-danger
                                        mt-2
                                        d-none
                                    ">

                                    <i
                                        class="
                                            fa-solid
                                            fa-circle-exclamation
                                            me-1
                                        "></i>

                                    Please accept the Terms and Privacy Policy.

                                </div>

                            </div>


                            <!-- =================================================
                                 SUBMIT
                            ================================================== -->

                            <button
                                type="submit"

                                id="registerButton"

                                name="register"

                                value="1"

                                class="
                                    btn
                                    btn-warning
                                    btn-lg
                                    rounded-3
                                    fw-bold
                                    w-100
                                    py-3
                                    shadow-sm
                                ">

                                <i
                                    class="
                                        fa-solid
                                        fa-user-plus
                                        me-2
                                    "></i>

                                Create Account

                            </button>


                            <!-- =================================================
                                 SECURITY MESSAGE
                            ================================================== -->

                            <div
                                class="
                                    text-center
                                    text-body-secondary
                                    small
                                    mt-3
                                ">

                                <i
                                    class="
                                        fa-solid
                                        fa-shield-halved
                                        text-success
                                        me-1
                                    "></i>

                                Secure registration.
                                Your password is stored as a secure hash.

                            </div>


                            <!-- =================================================
                                 LOGIN
                            ================================================== -->

                            <div
                                class="
                                    border-top
                                    border-secondary-subtle
                                    text-center
                                    pt-4
                                    mt-4
                                ">

                                <span
                                    class="
                                        text-body-secondary
                                    ">

                                    Already have an account?

                                </span>


                                <a
                                    href="login.php"

                                    class="
                                        text-warning-emphasis
                                        fw-bold
                                        text-decoration-none
                                        ms-1
                                    ">

                                    Sign In

                                    <i
                                        class="
                                            fa-solid
                                            fa-arrow-right
                                            ms-1
                                            small
                                        "></i>

                                </a>

                            </div>

                        </form>

                    </div>

                </div>


                <!-- =================================================
                     BOTTOM HELP
                ================================================== -->

                <div
                    class="
                        text-center
                        mt-4
                    ">

                    <a
                        href="contact.php"

                        class="
                            text-white
                            text-decoration-none
                            small
                        ">

                        <i
                            class="
                                fa-solid
                                fa-headset
                                text-warning
                                me-1
                            "></i>

                        Need help creating your account?

                        <span class="fw-semibold">

                            Contact Support

                        </span>

                    </a>

                </div>

            </div>

        </div>

    </div>

</main>


<!-- =========================================================
     REGISTER JS
========================================================= -->

<script
    src="js/register.js?v=<?= is_file(
                                __DIR__
                                    .
                                    '/js/register.js'
                            )
                                ? (int) filemtime(
                                    __DIR__
                                        .
                                        '/js/register.js'
                                )
                                : time()
                            ?>"></script>


<?php

include 'includes/footer.php';

?>