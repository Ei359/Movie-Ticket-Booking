<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   LOGIN
========================================================= */

if (empty($_SESSION['customer_id'])) {

    $_SESSION['redirect_after_login'] =
        'messages.php';

    header(
        'Location: login.php'
    );

    exit;
}


/* =========================================================
   DATABASE
========================================================= */

require 'includes/db.php';


/* =========================================================
   HELPERS
========================================================= */

function messageEscape(
    $value
): string {

    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function messageReference(
    int $contactId
): string {

    return 'CB-' . str_pad(
        (string) $contactId,
        6,
        '0',
        STR_PAD_LEFT
    );
}


function messageDate(
    $value
): string {

    $timestamp =
        strtotime(
            (string) $value
        );


    if ($timestamp === false) {

        return '';

    }


    return date(
        'M j, Y · g:i A',
        $timestamp
    );
}


function messageExcerpt(
    string $message,
    int $length = 160
): string {

    $message =
        trim($message);


    if ($message === '') {

        return 'No message content.';

    }


    if (
        function_exists('mb_strlen')
        &&
        function_exists('mb_substr')
    ) {

        if (
            mb_strlen(
                $message,
                'UTF-8'
            ) <= $length
        ) {

            return $message;

        }


        return
            mb_substr(
                $message,
                0,
                $length,
                'UTF-8'
            )
            . '...';

    }


    if (
        strlen($message)
        <= $length
    ) {

        return $message;

    }


    return
        substr(
            $message,
            0,
            $length
        )
        . '...';
}


/* =========================================================
   CUSTOMER STATUS
========================================================= */

function messageStatusLabel(
    string $status
): string {

    if ($status === 'New') {

        return 'Submitted';

    }


    return $status;
}


function messageStatusClass(
    string $status
): string {

    switch ($status) {

        case 'New':

            return
                'bg-primary-subtle ' .
                'text-primary-emphasis';


        case 'Read':

            return
                'bg-warning-subtle ' .
                'text-warning-emphasis';


        case 'Replied':

            return
                'bg-success-subtle ' .
                'text-success-emphasis';


        case 'Closed':

            return
                'bg-secondary-subtle ' .
                'text-secondary-emphasis';


        default:

            return
                'bg-body-tertiary ' .
                'text-body-secondary';
    }
}


/* =========================================================
   CUSTOMER
========================================================= */

$customerId =
    (int) $_SESSION['customer_id'];


$customerName =
    (string) (
        $_SESSION['customer_name']
        ?? 'Customer'
    );


/* =========================================================
   FLASH
========================================================= */

$flash =
    $_SESSION['messages_flash']
    ?? null;


unset(
    $_SESSION['messages_flash']
);


/* =========================================================
   LOAD CUSTOMER MESSAGES
========================================================= */

$messages = [];

$loadError = '';


try {

    $messageStmt =
        $pdo->prepare("
            SELECT

                contact_id,
                category,
                subject,
                message,
                admin_reply,
                replied_at,
                status,
                created_at,
                updated_at

            FROM contact_messages

            WHERE customer_id = ?

            ORDER BY
                created_at DESC,
                contact_id DESC
        ");


    $messageStmt->execute([
        $customerId
    ]);


    $messages =
        $messageStmt->fetchAll(
            PDO::FETCH_ASSOC
        );


} catch (Throwable $e) {

    $loadError =
        'Unable to load messages. Please try again.';

}


/* =========================================================
   SUMMARY
========================================================= */

$totalMessages =
    count($messages);


$repliedMessages = 0;


foreach (
    $messages
    as $messageRow
) {

    if (
        (
            $messageRow['status']
            ?? ''
        ) === 'Replied'
    ) {

        $repliedMessages++;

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
        min-vh-100
    "
>


    <!-- =====================================================
         HEADER
    ====================================================== -->

    <section
        class="
            bg-body-tertiary
            border-bottom
            border-secondary-subtle
        "
    >

        <div class="container py-5">

            <div
                class="
                    row
                    align-items-center
                    g-4
                "
            >

                <div class="col-lg-8">

                    <span
                        class="
                            badge
                            bg-warning-subtle
                            text-warning-emphasis
                            rounded-pill
                            px-3
                            py-2
                            mb-3
                        "
                    >

                        CineBook Support

                    </span>


                    <h1
                        class="
                            display-5
                            fw-bold
                            mb-2
                        "
                    >

                        My Messages

                    </h1>


                    <p
                        class="
                            text-body-secondary
                            mb-0
                        "
                    >

                        Hello,

                        <strong>

                            <?= messageEscape(
                                $customerName
                            ) ?>

                        </strong>

                        — view support messages
                        and CineBook replies.

                    </p>

                </div>


                <div
                    class="
                        col-lg-4
                        text-lg-end
                    "
                >

                    <a
                        href="contact.php"
                        class="
                            btn
                            btn-warning
                            rounded-pill
                            fw-semibold
                            px-4
                        "
                    >

                        New Message

                    </a>

                </div>

            </div>

        </div>

    </section>



    <!-- =====================================================
         FLASH
    ====================================================== -->

    <?php if (
        is_array($flash)
        &&
        !empty(
            $flash['message']
        )
    ): ?>

        <section class="pt-4">

            <div class="container">

                <div
                    class="
                        alert
                        alert-success
                        rounded-4
                    "
                >

                    <?= messageEscape(
                        $flash['message']
                    ) ?>

                </div>

            </div>

        </section>

    <?php endif; ?>



    <!-- =====================================================
         SUMMARY
    ====================================================== -->

    <section class="py-4">

        <div class="container">

            <div class="row g-3">


                <div class="col-md-6">

                    <div
                        class="
                            card
                            border
                            border-secondary-subtle
                            shadow-sm
                            rounded-4
                        "
                    >

                        <div class="card-body p-4">

                            <div
                                class="
                                    small
                                    text-body-secondary
                                "
                            >

                                Total Messages

                            </div>


                            <div
                                class="
                                    h2
                                    fw-bold
                                    mb-0
                                "
                            >

                                <?= $totalMessages ?>

                            </div>

                        </div>

                    </div>

                </div>



                <div class="col-md-6">

                    <div
                        class="
                            card
                            border
                            border-secondary-subtle
                            shadow-sm
                            rounded-4
                        "
                    >

                        <div class="card-body p-4">

                            <div
                                class="
                                    small
                                    text-body-secondary
                                "
                            >

                                Replied

                            </div>


                            <div
                                class="
                                    h2
                                    fw-bold
                                    text-success
                                    mb-0
                                "
                            >

                                <?= $repliedMessages ?>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>



    <!-- =====================================================
         MESSAGE LIST
    ====================================================== -->

    <section class="pb-5">

        <div class="container">


            <?php if (
                $loadError !== ''
            ): ?>

                <div
                    class="
                        alert
                        alert-danger
                    "
                >

                    <?= messageEscape(
                        $loadError
                    ) ?>

                </div>


            <?php elseif (
                !$messages
            ): ?>

                <div
                    class="
                        card
                        border
                        rounded-4
                        shadow-sm
                    "
                >

                    <div
                        class="
                            card-body
                            text-center
                            p-5
                        "
                    >

                        <h2
                            class="
                                h4
                                fw-bold
                            "
                        >

                            No Messages Yet

                        </h2>


                        <p
                            class="
                                text-body-secondary
                            "
                        >

                            Submitted support messages
                            will appear here.

                        </p>


                        <a
                            href="contact.php"
                            class="
                                btn
                                btn-warning
                            "
                        >

                            Contact Support

                        </a>

                    </div>

                </div>


            <?php else: ?>


                <!-- SEARCH -->

                <div
                    class="
                        card
                        border
                        rounded-4
                        shadow-sm
                        mb-4
                    "
                >

                    <div class="card-body">

                        <div class="input-group">

                            <input
                                type="search"
                                id="messageSearch"
                                class="form-control"
                                placeholder="Search messages..."
                            >


                            <button
                                id="messageSearchClear"
                                type="button"
                                class="
                                    btn
                                    btn-outline-secondary
                                "
                            >

                                Clear

                            </button>

                        </div>

                    </div>

                </div>



                <div
                    class="
                        d-flex
                        flex-column
                        gap-4
                    "
                >


                    <?php foreach (
                        $messages
                        as $supportMessage
                    ): ?>


                        <?php

                        $contactId =
                            (int) (
                                $supportMessage[
                                    'contact_id'
                                ]
                                ?? 0
                            );


                        $reference =
                            messageReference(
                                $contactId
                            );


                        $category =
                            (string) (
                                $supportMessage[
                                    'category'
                                ]
                                ?? 'General'
                            );


                        $subject =
                            (string) (
                                $supportMessage[
                                    'subject'
                                ]
                                ?? 'No Subject'
                            );


                        $messageText =
                            (string) (
                                $supportMessage[
                                    'message'
                                ]
                                ?? ''
                            );


                        $adminReply =
                            trim(
                                (string) (
                                    $supportMessage[
                                        'admin_reply'
                                    ]
                                    ?? ''
                                )
                            );


                        $messageStatus =
                            (string) (
                                $supportMessage[
                                    'status'
                                ]
                                ?? 'New'
                            );


                        $displayStatus =
                            messageStatusLabel(
                                $messageStatus
                            );


                        $statusClass =
                            messageStatusClass(
                                $messageStatus
                            );


                        $collapseId =
                            'messageDetails'
                            . $contactId;


                        $searchText =
                            strtolower(
                                $reference
                                . ' '
                                . $category
                                . ' '
                                . $subject
                                . ' '
                                . $messageText
                                . ' '
                                . $adminReply
                            );

                        ?>


                        <article
                            class="
                                message-item
                                card
                                border
                                border-secondary-subtle
                                rounded-4
                                shadow-sm
                            "
                            data-message-search="<?= messageEscape(
                                $searchText
                            ) ?>"
                        >

                            <div class="card-body p-4">


                                <!-- TOP -->

                                <div
                                    class="
                                        d-flex
                                        flex-column
                                        flex-md-row
                                        justify-content-between
                                        gap-3
                                        mb-3
                                    "
                                >

                                    <div>

                                        <div
                                            class="
                                                d-flex
                                                flex-wrap
                                                gap-2
                                                mb-2
                                            "
                                        >

                                            <span
                                                class="
                                                    badge
                                                    <?= messageEscape(
                                                        $statusClass
                                                    ) ?>
                                                    rounded-pill
                                                "
                                            >

                                                <?= messageEscape(
                                                    $displayStatus
                                                ) ?>

                                            </span>


                                            <span
                                                class="
                                                    badge
                                                    bg-body-tertiary
                                                    text-body-secondary
                                                    border
                                                    rounded-pill
                                                "
                                            >

                                                <?= messageEscape(
                                                    $category
                                                ) ?>

                                            </span>

                                        </div>


                                        <h2
                                            class="
                                                h5
                                                fw-bold
                                                mb-2
                                            "
                                        >

                                            <?= messageEscape(
                                                $subject
                                            ) ?>

                                        </h2>


                                        <p
                                            class="
                                                text-body-secondary
                                                mb-0
                                            "
                                        >

                                            <?= messageEscape(
                                                messageExcerpt(
                                                    $messageText
                                                )
                                            ) ?>

                                        </p>

                                    </div>



                                    <div
                                        class="
                                            text-md-end
                                        "
                                    >

                                        <div
                                            class="
                                                small
                                                text-body-secondary
                                            "
                                        >

                                            Reference

                                        </div>


                                        <button
                                            type="button"
                                            class="
                                                btn
                                                btn-sm
                                                btn-outline-secondary
                                                message-copy-reference
                                            "
                                            data-reference="<?= messageEscape(
                                                $reference
                                            ) ?>"
                                        >

                                            <?= messageEscape(
                                                $reference
                                            ) ?>

                                        </button>

                                    </div>

                                </div>



                                <!-- SUPPORT REPLY -->

                                <?php if (
                                    $adminReply !== ''
                                ): ?>

                                    <div
                                        class="
                                            border
                                            border-success-subtle
                                            bg-success-subtle
                                            rounded-4
                                            p-3
                                            mb-3
                                        "
                                    >

                                        <div
                                            class="
                                                fw-bold
                                                text-success-emphasis
                                                mb-2
                                            "
                                        >

                                            CineBook Support Reply

                                        </div>


                                        <div
                                            class="
                                                text-body
                                                text-break
                                            "
                                        >

                                            <?= nl2br(
                                                messageEscape(
                                                    $adminReply
                                                )
                                            ) ?>

                                        </div>


                                        <?php if (
                                            !empty(
                                                $supportMessage[
                                                    'replied_at'
                                                ]
                                            )
                                        ): ?>

                                            <div
                                                class="
                                                    small
                                                    text-body-secondary
                                                    mt-2
                                                "
                                            >

                                                <?= messageEscape(
                                                    messageDate(
                                                        $supportMessage[
                                                            'replied_at'
                                                        ]
                                                    )
                                                ) ?>

                                            </div>

                                        <?php endif; ?>

                                    </div>

                                <?php endif; ?>



                                <!-- DETAILS BUTTON -->

                                <div
                                    class="
                                        border-top
                                        pt-3
                                        text-end
                                    "
                                >

                                    <button
                                        type="button"
                                        class="
                                            btn
                                            btn-outline-warning
                                            btn-sm
                                            message-details-button
                                        "
                                        data-bs-toggle="collapse"
                                        data-bs-target="#<?= messageEscape(
                                            $collapseId
                                        ) ?>"
                                    >

                                        <span>
                                            View Message
                                        </span>

                                    </button>

                                </div>



                                <!-- ORIGINAL FULL MESSAGE -->

                                <div
                                    id="<?= messageEscape(
                                        $collapseId
                                    ) ?>"
                                    class="collapse"
                                >

                                    <div
                                        class="
                                            bg-body-tertiary
                                            border
                                            rounded-4
                                            p-4
                                            mt-3
                                        "
                                    >

                                        <div
                                            class="
                                                fw-semibold
                                                mb-2
                                            "
                                        >

                                            Your Message

                                        </div>


                                        <div
                                            class="
                                                text-break
                                            "
                                        >

                                            <?= nl2br(
                                                messageEscape(
                                                    $messageText
                                                )
                                            ) ?>

                                        </div>


                                        <?php if (
                                            !empty(
                                                $supportMessage[
                                                    'created_at'
                                                ]
                                            )
                                        ): ?>

                                            <div
                                                class="
                                                    small
                                                    text-body-secondary
                                                    border-top
                                                    mt-3
                                                    pt-3
                                                "
                                            >

                                                Submitted:

                                                <?= messageEscape(
                                                    messageDate(
                                                        $supportMessage[
                                                            'created_at'
                                                        ]
                                                    )
                                                ) ?>

                                            </div>

                                        <?php endif; ?>

                                    </div>

                                </div>

                            </div>

                        </article>


                    <?php endforeach; ?>

                </div>



                <div
                    id="messageEmptyFilter"
                    class="
                        d-none
                        text-center
                        py-5
                    "
                >

                    <h3
                        class="
                            h5
                            fw-bold
                        "
                    >

                        No Matching Messages

                    </h3>

                </div>


            <?php endif; ?>

        </div>

    </section>

</main>


<script src="js/message.js"></script>


<?php

include 'includes/footer.php';

?>