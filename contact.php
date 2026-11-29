<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   DATABASE
========================================================= */

require 'includes/db.php';


/* =========================================================
   HELPERS
========================================================= */

function contactEscape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function contactLength(string $value): int
{
    return function_exists('mb_strlen')
        ? mb_strlen($value, 'UTF-8')
        : strlen($value);
}


function contactRedirect(
    string $location = 'contact.php'
): void {

    header(
        'Location: ' . $location
    );

    exit;
}


function contactSaveOld(array $data): void
{
    $_SESSION['contact_old'] = [
        'category' => $data['category'] ?? 'General',
        'subject'  => $data['subject'] ?? '',
        'message'  => $data['message'] ?? ''
    ];
}


function contactSetFlash(
    string $type,
    string $title,
    string $message
): void {

    $_SESSION['contact_flash'] = [
        'type'    => $type,
        'title'   => $title,
        'message' => $message
    ];
}


function contactReference(
    int $contactId
): string {

    return 'CB-' . str_pad(
        (string) $contactId,
        6,
        '0',
        STR_PAD_LEFT
    );
}


/* =========================================================
   CATEGORIES
========================================================= */

$categories = [
    'General',
    'Movie Information',
    'Booking',
    'Seat Selection',
    'Payment',
    'Account',
    'Technical Support',
    'Other'
];


/* =========================================================
   QUICK TOPICS
========================================================= */

$supportTopics = [

    [
        'category' => 'Booking',
        'label'    => 'Booking',
        'icon'     => 'fa-ticket'
    ],

    [
        'category' => 'Seat Selection',
        'label'    => 'Seats',
        'icon'     => 'fa-chair'
    ],

    [
        'category' => 'Payment',
        'label'    => 'Payment',
        'icon'     => 'fa-credit-card'
    ],

    [
        'category' => 'Account',
        'label'    => 'Account',
        'icon'     => 'fa-user-shield'
    ],

    [
        'category' => 'Technical Support',
        'label'    => 'Technical',
        'icon'     => 'fa-screwdriver-wrench'
    ]

];


/* =========================================================
   LOGIN STATUS
========================================================= */

$isLoggedIn =
    !empty($_SESSION['customer_id']);


$customerId =
    $isLoggedIn
    ? (int) $_SESSION['customer_id']
    : 0;


/* =========================================================
   LOGIN / REGISTER ACTION
========================================================= */

$contactAction =
    trim(
        (string) (
            $_GET['action']
            ?? ''
        )
    );


if (
    !$isLoggedIn
    &&
    $contactAction === 'login'
) {

    $_SESSION['redirect_after_login'] =
        'contact.php';


    contactRedirect(
        'login.php'
    );
}


if (
    !$isLoggedIn
    &&
    $contactAction === 'register'
) {

    $_SESSION['redirect_after_login'] =
        'contact.php';


    contactRedirect(
        'register.php'
    );
}


/* =========================================================
   CUSTOMER
========================================================= */

$customerName = '';

$customerEmail = '';

$customerValid = false;


if ($isLoggedIn) {

    try {

        $customerStmt =
            $pdo->prepare("
                SELECT
                    customer_id,
                    name,
                    email

                FROM customers

                WHERE customer_id = ?

                LIMIT 1
            ");


        $customerStmt->execute([
            $customerId
        ]);


        $customer =
            $customerStmt->fetch(
                PDO::FETCH_ASSOC
            );


        if ($customer) {

            $customerName =
                trim(
                    (string) (
                        $customer['name']
                        ?? ''
                    )
                );


            $customerEmail =
                trim(
                    (string) (
                        $customer['email']
                        ?? ''
                    )
                );


            $customerValid =
                $customerName !== ''
                &&
                filter_var(
                    $customerEmail,
                    FILTER_VALIDATE_EMAIL
                ) !== false;
        } else {

            unset(
                $_SESSION['customer_id']
            );


            $isLoggedIn = false;

            $customerId = 0;
        }
    } catch (Throwable $e) {

        $customerValid = false;
    }
}


/* =========================================================
   FORM VALUES
========================================================= */

$category = 'General';

$subject = '';

$message = '';


/* =========================================================
   FLASH
========================================================= */

$flash = null;


if (
    !empty($_SESSION['contact_flash'])
    &&
    is_array(
        $_SESSION['contact_flash']
    )
) {

    $flash =
        $_SESSION['contact_flash'];


    unset(
        $_SESSION['contact_flash']
    );
}


/* =========================================================
   RESTORE FORM
========================================================= */

if (
    $isLoggedIn
    &&
    !empty($_SESSION['contact_old'])
    &&
    is_array(
        $_SESSION['contact_old']
    )
) {

    $old =
        $_SESSION['contact_old'];


    $category =
        trim(
            (string) (
                $old['category']
                ?? 'General'
            )
        );


    $subject =
        trim(
            (string) (
                $old['subject']
                ?? ''
            )
        );


    $message =
        trim(
            (string) (
                $old['message']
                ?? ''
            )
        );


    unset(
        $_SESSION['contact_old']
    );
}


/* =========================================================
   CSRF
========================================================= */

if (
    $isLoggedIn
    &&
    empty($_SESSION['contact_csrf_token'])
) {

    $_SESSION['contact_csrf_token'] =
        bin2hex(
            random_bytes(32)
        );
}


/* =========================================================
   PROCESS FORM
========================================================= */

if (
    $_SERVER['REQUEST_METHOD']
    ===
    'POST'
) {

    /* =====================================================
       LOGIN REQUIRED
    ====================================================== */

    if (!$isLoggedIn) {

        contactSetFlash(
            'warning',
            'Sign In Required',
            'Please sign in before sending a support request.'
        );


        contactRedirect();
    }


    /* =====================================================
       FORM DATA
    ====================================================== */

    $csrfToken =
        (string) (
            $_POST['csrf_token']
            ?? ''
        );


    $category =
        trim(
            (string) (
                $_POST['category']
                ?? 'General'
            )
        );


    $subject =
        trim(
            (string) (
                $_POST['subject']
                ?? ''
            )
        );


    $message =
        trim(
            (string) (
                $_POST['message']
                ?? ''
            )
        );


    $oldData = [
        'category' => $category,
        'subject'  => $subject,
        'message'  => $message
    ];


    /* =====================================================
       CSRF
    ====================================================== */

    if (
        $csrfToken === ''
        ||
        empty($_SESSION['contact_csrf_token'])
        ||
        !hash_equals(
            $_SESSION['contact_csrf_token'],
            $csrfToken
        )
    ) {

        contactSaveOld(
            $oldData
        );


        contactSetFlash(
            'danger',
            'Session Expired',
            'Please refresh the page and send your request again.'
        );


        contactRedirect();
    }


    /* =====================================================
       CUSTOMER
    ====================================================== */

    if (!$customerValid) {

        contactSaveOld(
            $oldData
        );


        contactSetFlash(
            'danger',
            'Profile Information Required',
            'Your CineBook profile must contain a valid name and email address.'
        );


        contactRedirect();
    }


    /* =====================================================
       CATEGORY
    ====================================================== */

    if (
        !in_array(
            $category,
            $categories,
            true
        )
    ) {

        $category =
            'General';


        $oldData['category'] =
            'General';
    }


    /* =====================================================
       SUBJECT
    ====================================================== */

    if (
        contactLength($subject) < 3
        ||
        contactLength($subject) > 150
    ) {

        contactSaveOld(
            $oldData
        );


        contactSetFlash(
            'danger',
            'Invalid Subject',
            'Subject must contain between 3 and 150 characters.'
        );


        contactRedirect();
    }


    /* =====================================================
       MESSAGE
    ====================================================== */

    if (
        contactLength($message) < 10
        ||
        contactLength($message) > 5000
    ) {

        contactSaveOld(
            $oldData
        );


        contactSetFlash(
            'danger',
            'Invalid Message',
            'Your message must contain between 10 and 5000 characters.'
        );


        contactRedirect();
    }


    /* =====================================================
       RATE LIMIT
    ====================================================== */

    $now =
        time();


    $lastSubmit =
        !empty($_SESSION['last_contact_submit'])
        ? (int)
        $_SESSION['last_contact_submit']
        : 0;


    if (
        $lastSubmit > 0
        &&
        ($now - $lastSubmit) < 10
    ) {

        contactSaveOld(
            $oldData
        );


        contactSetFlash(
            'warning',
            'Please Wait',
            'Please wait a few seconds before sending another request.'
        );


        contactRedirect();
    }


    /* =====================================================
       SAVE
    ====================================================== */

    try {

        $insertStmt =
            $pdo->prepare("
                INSERT INTO contact_messages
                (
                    customer_id,
                    name,
                    email,
                    category,
                    subject,
                    message,
                    status
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    'New'
                )
            ");


        $insertStmt->execute([
            $customerId,
            $customerName,
            $customerEmail,
            $category,
            $subject,
            $message
        ]);


        $contactId =
            (int)
            $pdo->lastInsertId();


        $reference =
            contactReference(
                $contactId
            );


        unset(
            $_SESSION['contact_old']
        );


        $_SESSION['last_contact_submit'] =
            time();


        $_SESSION['contact_csrf_token'] =
            bin2hex(
                random_bytes(32)
            );


        /* =================================================
           MESSAGE SUCCESS
        ================================================= */

        $_SESSION['messages_flash'] = [

            'type' =>
            'success',

            'title' =>
            'Message Sent',

            'message' =>
            'Your support request was sent successfully.',

            'reference' =>
            $reference

        ];


        /* =================================================
           REDIRECT TO MESSAGES
        ================================================= */

        contactRedirect(
            'messages.php#messageList'
        );
    } catch (Throwable $e) {

        contactSaveOld(
            $oldData
        );


        contactSetFlash(
            'danger',
            'Unable to Send Request',
            'Your request could not be saved right now. Please try again.'
        );


        contactRedirect();
    }
}


/* =========================================================
   HEADER
========================================================= */

include 'includes/header.php';

include 'includes/navbar.php';

?>


<main
    class="
        bg-body
        text-body
        min-vh-100
    ">

    <!-- =====================================================
     FLOATING BACK BUTTON
===================================================== -->

    <div
        class="
        container
        pt-4
        text-end
    ">


        <a
            href="javascript:history.back();"

            class="
        btn
        btn-warning
        rounded-circle
        shadow-lg
        d-inline-flex
        align-items-center
        justify-content-center
    "

            style="
        width:52px;
        height:52px;
    "

            title="Go Back">


            <i
                class="
        fa-solid
        fa-arrow-left
        fa-lg
        text-dark
    "></i>


        </a>


    </div>
    <!-- =====================================================
         HERO
    ====================================================== -->

    <section
        class="
            bg-body-tertiary
            border-bottom
            border-secondary-subtle
            py-5
        ">

        <div class="container py-lg-3">

            <div
                class="
                    row
                    align-items-center
                    g-4
                ">

                <div class="col-lg-7">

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
                            mb-3
                        ">

                        <i
                            class="
                                fa-solid
                                fa-headset
                                me-2
                            "></i>

                        Customer Support

                    </span>


                    <h1
                        class="
                            display-5
                            fw-bold
                            mb-3
                        ">

                        Need help with CineBook?

                    </h1>


                    <p
                        class="
                            fs-5
                            text-body-secondary
                            mb-0
                        ">

                        Send a support request and
                        manage your messages from one place.

                    </p>

                </div>


                <?php if ($isLoggedIn): ?>

                    <div
                        class="
                            col-lg-5
                            text-lg-end
                        ">

                        <a
                            href="messages.php"

                            class="
                                btn
                                btn-outline-warning
                                rounded-pill
                                px-4
                            ">

                            <i
                                class="
                                    fa-regular
                                    fa-message
                                    me-2
                                "></i>

                            My Messages

                        </a>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </section>


    <!-- =====================================================
         FLASH
    ====================================================== -->

    <?php if ($flash): ?>

        <?php

        $flashType =
            in_array(
                $flash['type'] ?? '',
                [
                    'success',
                    'danger',
                    'warning',
                    'info'
                ],
                true
            )
            ? $flash['type']
            : 'info';

        ?>


        <section class="bg-body pt-4">

            <div class="container">

                <div
                    class="
                        alert
                        alert-<?= contactEscape(
                                    $flashType
                                ) ?>
                        alert-dismissible
                        fade
                        show
                        rounded-4
                        shadow-sm
                    "
                    role="alert">

                    <div
                        class="
                            d-flex
                            align-items-start
                            gap-3
                        ">

                        <i
                            class="
                                fa-solid
                                fa-circle-exclamation
                                mt-1
                            "></i>


                        <div>

                            <div class="fw-bold">

                                <?= contactEscape(
                                    $flash['title']
                                        ??
                                        ''
                                ) ?>

                            </div>


                            <div>

                                <?= contactEscape(
                                    $flash['message']
                                        ??
                                        ''
                                ) ?>

                            </div>

                        </div>

                    </div>


                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                        aria-label="Close"></button>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =====================================================
         GUEST
    ====================================================== -->

    <?php if (!$isLoggedIn): ?>

        <section class="bg-body py-5">

            <div class="container">

                <div
                    class="
                        row
                        justify-content-center
                    ">

                    <div
                        class="
                            col-lg-7
                            col-xl-6
                        ">

                        <div
                            class="
                                card
                                border
                                border-secondary-subtle
                                rounded-4
                                shadow-lg
                            ">

                            <div
                                class="
                                    card-body
                                    text-center
                                    p-5
                                ">

                                <div
                                    class="
                                        bg-warning
                                        text-dark
                                        rounded-circle
                                        d-inline-flex
                                        p-4
                                        mb-4
                                    ">

                                    <i
                                        class="
                                            fa-solid
                                            fa-user-lock
                                            fa-2x
                                        "></i>

                                </div>


                                <h2
                                    class="
                                        h3
                                        fw-bold
                                        mb-3
                                    ">

                                    Sign in to contact support

                                </h2>


                                <p
                                    class="
                                        text-body-secondary
                                        mb-4
                                    ">

                                    Only registered customers
                                    can submit and view support messages.

                                </p>


                                <a
                                    href="contact.php?action=login"

                                    class="
                                        btn
                                        btn-warning
                                        btn-lg
                                        rounded-4
                                        fw-bold
                                        w-100
                                        mb-3
                                    ">

                                    <i
                                        class="
                                            fa-solid
                                            fa-right-to-bracket
                                            me-2
                                        "></i>

                                    Sign In to Continue

                                </a>


                                <div
                                    class="
                                        text-body-secondary
                                    ">

                                    Don't have an account?

                                    <a
                                        href="contact.php?action=register"

                                        class="
                                            text-warning-emphasis
                                            fw-semibold
                                            text-decoration-none
                                        ">

                                        Create Account

                                    </a>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </section>


        <!-- =====================================================
         LOGGED-IN CUSTOMER
    ====================================================== -->

    <?php else: ?>

        <section
            class="
                bg-body
                py-5
            ">

            <div class="container">


                <!-- =================================================
                     IMPORTANT LAYOUT CHANGE

                     OLD:
                     left  = col-lg-4
                     form  = col-lg-7 col-xl-6
                     centered

                     NEW:
                     left  = col-lg-3
                     form  = col-lg-9

                     This moves account info left
                     and makes the form much wider.
                ================================================== -->

                <div
                    class="
                        row
                        g-4
                        align-items-start
                    ">


                    <!-- =================================================
                         LEFT CUSTOMER PANEL
                    ================================================== -->

                    <div class="col-lg-3">

                        <div
                            class="
                                card
                                bg-body
                                border
                                border-secondary-subtle
                                rounded-4
                                shadow-sm
                                overflow-hidden
                            ">


                            <!-- TOP -->

                            <div
                                class="
                                    bg-body-tertiary
                                    border-bottom
                                    border-secondary-subtle
                                    p-4
                                ">

                                <div
                                    class="
                                        bg-success-subtle
                                        text-success-emphasis
                                        rounded-circle
                                        d-inline-flex
                                        align-items-center
                                        justify-content-center
                                        p-3
                                        mb-3
                                    ">

                                    <i
                                        class="
                                            fa-solid
                                            fa-user-check
                                            fa-lg
                                        "></i>

                                </div>


                                <div
                                    class="
                                        small
                                        text-body-secondary
                                        mb-1
                                    ">

                                    Sending as

                                </div>


                                <h2
                                    class="
                                        h5
                                        fw-bold
                                        text-break
                                        mb-1
                                    ">

                                    <?= contactEscape(
                                        $customerName
                                    ) ?>

                                </h2>


                                <div
                                    class="
                                        small
                                        text-body-secondary
                                        text-break
                                    ">

                                    <?= contactEscape(
                                        $customerEmail
                                    ) ?>

                                </div>

                            </div>


                            <!-- BODY -->

                            <div
                                class="
                                    card-body
                                    p-4
                                ">

                                <div
                                    class="
                                        d-flex
                                        align-items-start
                                        gap-2
                                        mb-3
                                    ">

                                    <i
                                        class="
                                            fa-solid
                                            fa-circle-check
                                            text-success
                                            mt-1
                                        "></i>


                                    <div
                                        class="
                                            small
                                            text-body-secondary
                                        ">

                                        Your name and email
                                        are attached automatically.

                                    </div>

                                </div>


                                <div
                                    class="
                                        d-flex
                                        align-items-start
                                        gap-2
                                        mb-4
                                    ">

                                    <i
                                        class="
                                            fa-solid
                                            fa-shield-halved
                                            text-warning
                                            mt-1
                                        "></i>


                                    <div
                                        class="
                                            small
                                            text-body-secondary
                                        ">

                                        Never send passwords,
                                        card numbers, CVV,
                                        wallet PINs or banking credentials.

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>


                    <!-- =================================================
                         WIDE CONTACT FORM
                    ================================================== -->

                    <div class="col-lg-9">

                        <div
                            class="
                                card
                                border
                                border-secondary-subtle
                                rounded-4
                                shadow-lg
                                overflow-hidden
                            ">


                            <!-- HEADER -->

                            <div
                                class="
                                    card-header
                                    bg-body-tertiary
                                    border-bottom
                                    border-secondary-subtle
                                    p-4
                                ">

                                <div
                                    class="
                                        d-flex
                                        justify-content-between
                                        align-items-center
                                        gap-3
                                    ">

                                    <div>

                                        <div
                                            class="
                                                text-warning
                                                fw-bold
                                                small
                                            ">

                                            NEW MESSAGE

                                        </div>


                                        <h2
                                            class="
                                                h3
                                                fw-bold
                                                mt-1
                                                mb-1
                                            ">

                                            Contact Support

                                        </h2>


                                        <div
                                            class="
                                                text-body-secondary
                                                small
                                            ">

                                            Choose a topic,
                                            add details and send your message.

                                        </div>

                                    </div>


                                    <div
                                        class="
                                            bg-warning-subtle
                                            text-warning-emphasis
                                            rounded-circle
                                            d-none
                                            d-sm-inline-flex
                                            p-3
                                        ">

                                        <i
                                            class="
                                                fa-solid
                                                fa-headset
                                                fa-lg
                                            "></i>

                                    </div>

                                </div>

                            </div>


                            <!-- BODY -->

                            <div
                                class="
                                    card-body
                                    p-4
                                    p-xl-5
                                ">

                                <?php if (!$customerValid): ?>

                                    <div
                                        class="
                                            alert
                                            alert-warning
                                            rounded-4
                                        ">

                                        <div class="fw-bold mb-1">

                                            Profile information required

                                        </div>


                                        <div class="small">

                                            Please make sure your
                                            CineBook account has a
                                            valid name and email address.

                                        </div>

                                    </div>

                                <?php endif; ?>


                                <form
                                    method="POST"

                                    action="contact.php"

                                    id="contactForm"

                                    novalidate>

                                    <input
                                        type="hidden"

                                        name="csrf_token"

                                        value="<?= contactEscape(
                                                    $_SESSION['contact_csrf_token']
                                                ) ?>">


                                    <!-- =================================
                                         QUICK TOPIC
                                    ================================== -->

                                    <div class="mb-4">

                                        <div
                                            class="
                                                d-flex
                                                flex-column
                                                flex-md-row
                                                justify-content-between
                                                align-items-md-center
                                                gap-2
                                                mb-2
                                            ">

                                            <label
                                                class="
                                                    form-label
                                                    fw-semibold
                                                    mb-0
                                                ">

                                                Quick Topic

                                            </label>


                                            <span
                                                class="
                                                    small
                                                    text-body-secondary
                                                ">

                                                Selecting a topic updates
                                                Category and Subject.

                                            </span>

                                        </div>


                                        <div
                                            class="
                                                d-flex
                                                flex-wrap
                                                gap-2
                                            ">

                                            <?php foreach (
                                                $supportTopics
                                                as
                                                $topic
                                            ): ?>

                                                <button
                                                    type="button"

                                                    class="
                                                        btn
                                                        btn-outline-secondary
                                                        rounded-pill
                                                        px-3
                                                        contact-topic-button
                                                    "

                                                    data-contact-category="<?= contactEscape(
                                                                                $topic['category']
                                                                            ) ?>">

                                                    <i
                                                        class="
                                                            fa-solid
                                                            <?= contactEscape(
                                                                $topic['icon']
                                                            ) ?>
                                                            me-2
                                                        "></i>

                                                    <?= contactEscape(
                                                        $topic['label']
                                                    ) ?>

                                                </button>

                                            <?php endforeach; ?>

                                        </div>

                                    </div>


                                    <!-- =================================
                                         CATEGORY + SUBJECT
                                         SAME ROW ON DESKTOP
                                    ================================== -->

                                    <div
                                        class="
                                            row
                                            g-3
                                            mb-4
                                        ">


                                        <!-- CATEGORY -->

                                        <div
                                            class="
                                                col-md-5
                                            ">

                                            <label
                                                for="contactCategory"

                                                class="
                                                    form-label
                                                    fw-semibold
                                                ">

                                                Category

                                            </label>


                                            <select
                                                id="contactCategory"

                                                name="category"

                                                class="
                                                    form-select
                                                    form-select-lg
                                                    border-secondary-subtle
                                                ">

                                                <?php foreach (
                                                    $categories
                                                    as
                                                    $categoryOption
                                                ): ?>

                                                    <option
                                                        value="<?= contactEscape(
                                                                    $categoryOption
                                                                ) ?>"

                                                        <?= $category === $categoryOption
                                                            ? 'selected'
                                                            : ''
                                                        ?>>

                                                        <?= contactEscape(
                                                            $categoryOption
                                                        ) ?>

                                                    </option>

                                                <?php endforeach; ?>

                                            </select>

                                        </div>


                                        <!-- SUBJECT -->

                                        <div
                                            class="
                                                col-md-7
                                            ">

                                            <label
                                                for="contactSubject"

                                                class="
                                                    form-label
                                                    fw-semibold
                                                ">

                                                Subject

                                                <span class="text-danger">
                                                    *
                                                </span>

                                            </label>


                                            <input
                                                type="text"

                                                id="contactSubject"

                                                name="subject"

                                                class="
                                                    form-control
                                                    form-control-lg
                                                    border-secondary-subtle
                                                "

                                                value="<?= contactEscape(
                                                            $subject
                                                        ) ?>"

                                                minlength="3"

                                                maxlength="150"

                                                placeholder="Briefly describe your problem"

                                                required>


                                            <div
                                                class="
                                                    invalid-feedback
                                                ">

                                                Please enter a subject.

                                            </div>

                                        </div>

                                    </div>


                                    <!-- =================================
                                         MESSAGE
                                    ================================== -->

                                    <div class="mb-4">

                                        <div
                                            class="
                                                d-flex
                                                justify-content-between
                                                align-items-center
                                                gap-3
                                                mb-2
                                            ">

                                            <label
                                                for="contactMessage"

                                                class="
                                                    form-label
                                                    fw-semibold
                                                    mb-0
                                                ">

                                                Message

                                                <span class="text-danger">
                                                    *
                                                </span>

                                            </label>


                                            <span
                                                id="contactCharacterCount"

                                                class="
                                                    badge
                                                    bg-body-tertiary
                                                    text-body-secondary
                                                    border
                                                    border-secondary-subtle
                                                    rounded-pill
                                                ">

                                                <?= contactLength(
                                                    $message
                                                ) ?>

                                                / 5000

                                            </span>

                                        </div>


                                        <textarea
                                            id="contactMessage"

                                            name="message"

                                            class="
                                                form-control
                                                border-secondary-subtle
                                            "

                                            rows="6"

                                            minlength="10"

                                            maxlength="5000"

                                            placeholder="Explain your question or problem clearly. Add useful movie, booking, showtime or seat information when relevant..."

                                            required><?= contactEscape(
                                                            $message
                                                        ) ?></textarea>


                                        <div
                                            class="
                                                invalid-feedback
                                            ">

                                            Please enter at least
                                            10 characters.

                                        </div>

                                    </div>


                                    <!-- =================================
                                         BOTTOM INFO
                                    ================================== -->

                                    <div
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
                                                flex-column
                                                flex-md-row
                                                justify-content-between
                                                gap-2
                                            ">

                                            <div class="small">

                                                <i
                                                    class="
                                                        fa-solid
                                                        fa-user-check
                                                        text-success
                                                        me-2
                                                    "></i>

                                                Sending as

                                                <strong>

                                                    <?= contactEscape(
                                                        $customerName
                                                    ) ?>

                                                </strong>

                                            </div>


                                            <div
                                                class="
                                                    small
                                                    text-body-secondary
                                                ">

                                                <i
                                                    class="
                                                        fa-solid
                                                        fa-lock
                                                        me-1
                                                    "></i>

                                                Never include sensitive
                                                financial information.

                                            </div>

                                        </div>

                                    </div>


                                    <!-- =================================
                                         SUBMIT
                                    ================================== -->

                                    <div
                                        class="
                                            d-flex
                                            flex-column
                                            flex-md-row
                                            justify-content-between
                                            align-items-md-center
                                            gap-3
                                        ">

                                        <div
                                            class="
                                                text-body-secondary
                                                small
                                            ">

                                            <i
                                                class="
                                                    fa-regular
                                                    fa-message
                                                    me-1
                                                "></i>

                                            Your sent message will appear
                                            on the Messages page.

                                        </div>


                                        <button
                                            type="submit"

                                            id="contactSubmitButton"

                                            class="
                                                btn
                                                btn-warning
                                                btn-lg
                                                rounded-pill
                                                fw-bold
                                                px-5
                                            "

                                            <?= !$customerValid
                                                ? 'disabled data-permanent-disabled="true"'
                                                : ''
                                            ?>>

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-paper-plane
                                                    me-2
                                                "></i>

                                            Send Message

                                        </button>

                                    </div>

                                </form>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </section>

    <?php endif; ?>

</main>

<?php if ($isLoggedIn): ?>

    <?php
    $contactJsVersion =
        is_file(__DIR__ . '/js/contact.js')
        ? (int) filemtime(__DIR__ . '/js/contact.js')
        : 1;
    ?>

    <script src="js/contact.js?v=<?= $contactJsVersion ?>"></script>

<?php endif; ?>



<?php

include 'includes/footer.php';

?>