<?php
$pageTitle = "Messages";
$activePage = "messages";
require_once __DIR__
    . '/includes/admin_init.php';

require_once dirname(__DIR__)
    . '/includes/notification_helper.php';

adminRequireAuth();


/* =========================================================
   HELPERS
========================================================= */

function adminMessageReference(
    int $contactId
): string {

    return 'CB-' . str_pad(
        (string) $contactId,
        6,
        '0',
        STR_PAD_LEFT
    );
}


function adminMessageStatusLabel(
    string $status
): string {

    if ($status === 'New') {
        return 'Submitted';
    }

    return $status;
}


function adminMessageStatusClass(
    string $status
): string {

    switch ($status) {

        case 'New':
            return 'text-bg-primary';

        case 'Read':
            return 'text-bg-warning';

        case 'Replied':
            return 'text-bg-success';

        case 'Closed':
            return 'text-bg-secondary';

        default:
            return 'text-bg-light';
    }
}


/* =========================================================
   POST ACTIONS
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $contactId =
        (int) (
            $_POST['contact_id']
            ?? 0
        );


    $action =
        trim(
            (string) (
                $_POST['action']
                ?? ''
            )
        );


    $returnQ =
        trim(
            (string) (
                $_POST['return_q']
                ?? ''
            )
        );


    $returnStatus =
        trim(
            (string) (
                $_POST['return_status']
                ?? 'all'
            )
        );


    /* =====================================================
       CSRF
    ====================================================== */

    if (
        !adminVerifyCsrf(
            (string) (
                $_POST['csrf_token']
                ?? ''
            )
        )
    ) {

        adminSetFlash(
            'Your session expired. Refresh the page and try again.',
            'danger'
        );


    } elseif ($contactId <= 0) {

        adminSetFlash(
            'Invalid customer message.',
            'danger'
        );


    } else {

        try {

            /* =============================================
               CHECK MESSAGE
            ============================================== */

            $checkStmt =
                $pdo->prepare("
                    SELECT
                        contact_id,
                        customer_id,
                        status,
                        admin_reply
                    FROM contact_messages
                    WHERE contact_id = ?
                    LIMIT 1
                ");


            $checkStmt->execute([
                $contactId
            ]);


            $currentMessage =
                $checkStmt->fetch(
                    PDO::FETCH_ASSOC
                );


            if (!$currentMessage) {

                throw new RuntimeException(
                    'Customer message not found.'
                );

            }


            $currentStatus =
                (string) (
                    $currentMessage['status']
                    ?? 'New'
                );


            $messageCustomerId =
                (int) (
                    $currentMessage['customer_id']
                    ?? 0
                );


            /* =================================================
               SAVE REPLY
            ================================================== */

            if ($action === 'reply') {

                $adminReply =
                    trim(
                        (string) (
                            $_POST['admin_reply']
                            ?? ''
                        )
                    );


                if ($adminReply === '') {

                    throw new RuntimeException(
                        'Please enter a reply.'
                    );

                }


                if (
                    adminTextLength(
                        $adminReply
                    ) > 3000
                ) {

                    throw new RuntimeException(
                        'Reply is too long. Maximum 3000 characters.'
                    );

                }


                if (
                    $currentStatus === 'Closed'
                ) {

                    throw new RuntimeException(
                        'Reopen the message before replying.'
                    );

                }


                $replyStmt =
                    $pdo->prepare("
                        UPDATE contact_messages

                        SET
                            admin_reply = ?,
                            replied_at = NOW(),
                            status = 'Replied'

                        WHERE contact_id = ?
                    ");


                $replyStmt->execute([
                    $adminReply,
                    $contactId
                ]);


                /* =============================================
                   SUPPORT REPLY NOTIFICATION
                ============================================== */

                cinebookCreateNotification(
                    $pdo,
                    $messageCustomerId,
                    'support',
                    'CineBook Support Replied',
                    'CineBook Support replied to message '
                    . adminMessageReference($contactId)
                    . '.',
                    'messages.php'
                );


                adminSetFlash(
                    'Reply sent successfully.',
                    'success'
                );


            /* =================================================
               MARK READ
            ================================================== */

            } elseif (
                $action === 'read'
            ) {

                if (
                    $currentStatus === 'Closed'
                ) {

                    throw new RuntimeException(
                        'Closed messages cannot be marked as read.'
                    );

                }


                if (
                    $currentStatus !== 'Replied'
                ) {

                    $readStmt =
                        $pdo->prepare("
                            UPDATE contact_messages
                            SET status = 'Read'
                            WHERE contact_id = ?
                        ");


                    $readStmt->execute([
                        $contactId
                    ]);

                }


                adminSetFlash(
                    'Message marked as Read.',
                    'success'
                );


            /* =================================================
               CLOSE
            ================================================== */

            } elseif (
                $action === 'close'
            ) {

                if (
                    $currentStatus === 'Closed'
                ) {

                    throw new RuntimeException(
                        'This message is already closed.'
                    );

                }


                $closeStmt =
                    $pdo->prepare("
                        UPDATE contact_messages
                        SET status = 'Closed'
                        WHERE contact_id = ?
                    ");


                $closeStmt->execute([
                    $contactId
                ]);


                adminSetFlash(
                    'Message closed successfully.',
                    'success'
                );


            /* =================================================
               REOPEN
            ================================================== */

            } elseif (
                $action === 'reopen'
            ) {

                if (
                    $currentStatus !== 'Closed'
                ) {

                    throw new RuntimeException(
                        'Only closed messages can be reopened.'
                    );

                }


                $existingReply =
                    trim(
                        (string) (
                            $currentMessage[
                                'admin_reply'
                            ]
                            ?? ''
                        )
                    );


                $newStatus =
                    $existingReply !== ''
                        ? 'Replied'
                        : 'Read';


                $reopenStmt =
                    $pdo->prepare("
                        UPDATE contact_messages
                        SET status = ?
                        WHERE contact_id = ?
                    ");


                $reopenStmt->execute([
                    $newStatus,
                    $contactId
                ]);


                adminSetFlash(
                    'Message reopened successfully.',
                    'success'
                );


            } else {

                throw new RuntimeException(
                    'Invalid message action.'
                );

            }


        } catch (Throwable $e) {

            adminSetFlash(
                $e instanceof RuntimeException
                    ? $e->getMessage()
                    : 'Unable to update the message.',
                'danger'
            );

        }

    }


    /* =====================================================
       RETURN
    ====================================================== */

    $allowedReturnStatuses = [
        'all',
        'submitted',
        'read',
        'replied',
        'closed'
    ];


    if (
        !in_array(
            $returnStatus,
            $allowedReturnStatuses,
            true
        )
    ) {

        $returnStatus =
            'all';

    }


    $query =
        adminReturnQuery([
            'q' => $returnQ,
            'status' => $returnStatus
        ]);


    adminRedirect(
        'manage_messages.php'
        .
        (
            $query !== ''
                ? '?' . $query
                : ''
        )
        .
        '#message-'
        .
        $contactId
    );

}


/* =========================================================
   FILTER
========================================================= */

$q =
    trim(
        (string) (
            $_GET['q']
            ?? ''
        )
    );


$status =
    trim(
        (string) (
            $_GET['status']
            ?? 'all'
        )
    );


$allowedStatuses = [
    'all',
    'submitted',
    'read',
    'replied',
    'closed'
];


if (
    !in_array(
        $status,
        $allowedStatuses,
        true
    )
) {

    $status = 'all';

}


/* =========================================================
   WHERE
========================================================= */

$where = [];

$params = [];


if ($q !== '') {

    $where[] = "
        (
            CAST(contact_id AS CHAR) LIKE ?
            OR name LIKE ?
            OR email LIKE ?
            OR category LIKE ?
            OR subject LIKE ?
            OR message LIKE ?
            OR admin_reply LIKE ?
        )
    ";


    $search =
        '%' . $q . '%';


    $params = [
        $search,
        $search,
        $search,
        $search,
        $search,
        $search,
        $search
    ];

}


if ($status === 'submitted') {

    $where[] =
        "status = 'New'";

} elseif ($status === 'read') {

    $where[] =
        "status = 'Read'";

} elseif ($status === 'replied') {

    $where[] =
        "status = 'Replied'";

} elseif ($status === 'closed') {

    $where[] =
        "status = 'Closed'";

}


$whereSql =
    $where
        ? ' WHERE '
            . implode(
                ' AND ',
                $where
            )
        : '';


/* =========================================================
   LOAD MESSAGES
========================================================= */

$messageStmt =
    $pdo->prepare(
        "
        SELECT

            contact_id,
            customer_id,
            name,
            email,
            category,
            subject,
            message,
            admin_reply,
            replied_at,
            status,
            created_at,
            updated_at

        FROM contact_messages

        "
        .
        $whereSql
        .
        "

        ORDER BY
            created_at DESC,
            contact_id DESC
        "
    );


$messageStmt->execute(
    $params
);


$messages =
    $messageStmt->fetchAll(
        PDO::FETCH_ASSOC
    );


/* =========================================================
   STATISTICS
========================================================= */

$totalMessages =
    (int) $pdo
        ->query("
            SELECT COUNT(*)
            FROM contact_messages
        ")
        ->fetchColumn();


$submittedMessages =
    (int) $pdo
        ->query("
            SELECT COUNT(*)
            FROM contact_messages
            WHERE status = 'New'
        ")
        ->fetchColumn();


$readMessages =
    (int) $pdo
        ->query("
            SELECT COUNT(*)
            FROM contact_messages
            WHERE status = 'Read'
        ")
        ->fetchColumn();


$repliedMessages =
    (int) $pdo
        ->query("
            SELECT COUNT(*)
            FROM contact_messages
            WHERE status = 'Replied'
        ")
        ->fetchColumn();


$closedMessages =
    (int) $pdo
        ->query("
            SELECT COUNT(*)
            FROM contact_messages
            WHERE status = 'Closed'
        ")
        ->fetchColumn();


/* =========================================================
   PAGE
========================================================= */

$flash =
    adminGetFlash();


$pageTitle =
    'Manage Messages';


$activePage =
    'messages';


$pageScript =
    'management';


include __DIR__
    . '/includes/admin_header.php';

?>


<!-- =========================================================
     PAGE HEADER
========================================================= -->

<div
    class="
        d-flex
        flex-column
        flex-lg-row
        justify-content-between
        align-items-lg-end
        gap-3
        mb-4
    "
>

    <div>

        <div
            class="
                small
                text-body-secondary
                text-uppercase
                fw-semibold
                mb-1
            "
        >

            Customer Support

        </div>


        <h1
            class="
                display-6
                fw-bold
                mb-2
            "
        >

            Manage Messages

        </h1>


        <p
            class="
                text-body-secondary
                mb-0
            "
        >

            Read customer messages,
            send replies and manage status.

        </p>

    </div>


    <a
        href="dashboard.php"
        class="btn btn-outline-secondary"
    >

        Dashboard

    </a>

</div>



<!-- =========================================================
     FLASH
========================================================= -->

<?php if ($flash): ?>

    <div
        class="
            alert
            alert-<?= adminEscape(
                $flash['type']
                ?? 'info'
            ) ?>
            alert-dismissible
            fade
            show
        "
        role="alert"
    >

        <?= adminEscape(
            $flash['message']
            ?? ''
        ) ?>


        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
        ></button>

    </div>

<?php endif; ?>



<!-- =========================================================
     STATISTICS
========================================================= -->

<div
    class="
        row
        g-3
        mb-4
    "
>


    <!-- TOTAL -->

    <div
        class="
            col-6
            col-lg
        "
    >

        <div
            class="
                card
                border-0
                shadow-sm
                h-100
            "
        >

            <div class="card-body">

                <div
                    class="
                        small
                        text-body-secondary
                    "
                >

                    Total

                </div>


                <div
                    class="
                        h3
                        fw-bold
                        mb-0
                    "
                >

                    <?= $totalMessages ?>

                </div>

            </div>

        </div>

    </div>



    <!-- SUBMITTED -->

    <div
        class="
            col-6
            col-lg
        "
    >

        <div
            class="
                card
                border-0
                shadow-sm
                h-100
            "
        >

            <div class="card-body">

                <div
                    class="
                        small
                        text-body-secondary
                    "
                >

                    Submitted

                </div>


                <div
                    class="
                        h3
                        fw-bold
                        text-primary
                        mb-0
                    "
                >

                    <?= $submittedMessages ?>

                </div>

            </div>

        </div>

    </div>



    <!-- READ -->

    <div
        class="
            col-6
            col-lg
        "
    >

        <div
            class="
                card
                border-0
                shadow-sm
                h-100
            "
        >

            <div class="card-body">

                <div
                    class="
                        small
                        text-body-secondary
                    "
                >

                    Read

                </div>


                <div
                    class="
                        h3
                        fw-bold
                        text-warning
                        mb-0
                    "
                >

                    <?= $readMessages ?>

                </div>

            </div>

        </div>

    </div>



    <!-- REPLIED -->

    <div
        class="
            col-6
            col-lg
        "
    >

        <div
            class="
                card
                border-0
                shadow-sm
                h-100
            "
        >

            <div class="card-body">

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
                        h3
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



    <!-- CLOSED -->

    <div
        class="
            col-6
            col-lg
        "
    >

        <div
            class="
                card
                border-0
                shadow-sm
                h-100
            "
        >

            <div class="card-body">

                <div
                    class="
                        small
                        text-body-secondary
                    "
                >

                    Closed

                </div>


                <div
                    class="
                        h3
                        fw-bold
                        text-secondary
                        mb-0
                    "
                >

                    <?= $closedMessages ?>

                </div>

            </div>

        </div>

    </div>

</div>



<!-- =========================================================
     FILTER
========================================================= -->

<div
    class="
        card
        border-0
        shadow-sm
        mb-4
    "
>

    <div class="card-body">

        <form
            method="GET"
            class="
                row
                g-3
                align-items-end
            "
        >

            <div class="col-lg-8">

                <label
                    class="
                        form-label
                        fw-semibold
                    "
                    for="q"
                >

                    Search

                </label>


                <input
                    id="q"
                    type="search"
                    name="q"
                    class="form-control"
                    value="<?= adminEscape(
                        $q
                    ) ?>"
                    placeholder="Customer, email, subject, message or reply..."
                >

            </div>


            <div class="col-lg-2">

                <label
                    class="
                        form-label
                        fw-semibold
                    "
                    for="status"
                >

                    Status

                </label>


                <select
                    id="status"
                    name="status"
                    class="form-select"
                >

                    <option
                        value="all"
                        <?= $status === 'all'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        All
                    </option>

                    <option
                        value="submitted"
                        <?= $status === 'submitted'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        Submitted
                    </option>

                    <option
                        value="read"
                        <?= $status === 'read'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        Read
                    </option>

                    <option
                        value="replied"
                        <?= $status === 'replied'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        Replied
                    </option>

                    <option
                        value="closed"
                        <?= $status === 'closed'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        Closed
                    </option>

                </select>

            </div>


            <div
                class="
                    col-lg-2
                    d-grid
                "
            >

                <button
                    type="submit"
                    class="
                        btn
                        btn-outline-secondary
                    "
                >

                    Filter

                </button>

            </div>

        </form>

    </div>

</div>



<!-- =========================================================
     MESSAGES
========================================================= -->

<?php if (!$messages): ?>

    <div
        class="
            card
            border-0
            shadow-sm
        "
    >

        <div
            class="
                card-body
                text-center
                text-body-secondary
                p-5
            "
        >

            No customer messages found.

        </div>

    </div>


<?php else: ?>


    <div
        class="
            d-flex
            flex-column
            gap-4
        "
    >


        <?php foreach (
            $messages
            as $message
        ): ?>


            <?php

            $contactId =
                (int) (
                    $message['contact_id']
                    ?? 0
                );


            $reference =
                adminMessageReference(
                    $contactId
                );


            $messageStatus =
                (string) (
                    $message['status']
                    ?? 'New'
                );


            $statusLabel =
                adminMessageStatusLabel(
                    $messageStatus
                );


            $statusClass =
                adminMessageStatusClass(
                    $messageStatus
                );


            $adminReply =
                trim(
                    (string) (
                        $message['admin_reply']
                        ?? ''
                    )
                );

            ?>


            <div
                id="message-<?= $contactId ?>"
                class="
                    card
                    border-0
                    shadow-sm
                "
            >

                <!-- HEADER -->

                <div
                    class="
                        card-header
                        bg-body
                        px-4
                        py-3
                    "
                >

                    <div
                        class="
                            d-flex
                            flex-column
                            flex-md-row
                            justify-content-between
                            gap-3
                        "
                    >

                        <div>

                            <div
                                class="
                                    d-flex
                                    flex-wrap
                                    align-items-center
                                    gap-2
                                    mb-1
                                "
                            >

                                <strong>

                                    <?= adminEscape(
                                        $reference
                                    ) ?>

                                </strong>


                                <span
                                    class="
                                        badge
                                        <?= $statusClass ?>
                                        rounded-pill
                                    "
                                >

                                    <?= adminEscape(
                                        $statusLabel
                                    ) ?>

                                </span>

                            </div>


                            <div
                                class="
                                    small
                                    text-body-secondary
                                "
                            >

                                <?= adminEscape(
                                    $message['category']
                                    ?? 'General'
                                ) ?>

                            </div>

                        </div>


                        <?php if (
                            !empty(
                                $message['created_at']
                            )
                        ): ?>

                            <div
                                class="
                                    small
                                    text-body-secondary
                                "
                            >

                                <?= adminEscape(
                                    date(
                                        'M j, Y · g:i A',
                                        strtotime(
                                            $message[
                                                'created_at'
                                            ]
                                        )
                                    )
                                ) ?>

                            </div>

                        <?php endif; ?>

                    </div>

                </div>



                <div class="card-body p-4">

                    <div class="row g-4">


                        <!-- =====================================
                             CUSTOMER MESSAGE
                        ====================================== -->

                        <div class="col-lg-7">

                            <div
                                class="
                                    small
                                    text-body-secondary
                                    mb-1
                                "
                            >

                                Customer

                            </div>


                            <div
                                class="
                                    fw-bold
                                    mb-1
                                "
                            >

                                <?= adminEscape(
                                    $message['name']
                                    ?? 'Customer'
                                ) ?>

                            </div>


                            <div
                                class="
                                    small
                                    text-body-secondary
                                    mb-4
                                "
                            >

                                <?= adminEscape(
                                    $message['email']
                                    ?? ''
                                ) ?>

                            </div>



                            <div
                                class="
                                    small
                                    text-body-secondary
                                    mb-1
                                "
                            >

                                Subject

                            </div>


                            <h2
                                class="
                                    h5
                                    fw-bold
                                    mb-3
                                "
                            >

                                <?= adminEscape(
                                    $message['subject']
                                    ?? 'No Subject'
                                ) ?>

                            </h2>



                            <div
                                class="
                                    bg-body-tertiary
                                    border
                                    border-secondary-subtle
                                    rounded-3
                                    p-3
                                    text-break
                                "
                            >

                                <?= nl2br(
                                    adminEscape(
                                        $message['message']
                                        ?? ''
                                    )
                                ) ?>

                            </div>



                            <!-- EXISTING REPLY -->

                            <?php if (
                                $adminReply !== ''
                            ): ?>

                                <div
                                    class="
                                        mt-4
                                        border
                                        border-success-subtle
                                        bg-success-subtle
                                        rounded-3
                                        p-3
                                    "
                                >

                                    <div
                                        class="
                                            fw-bold
                                            text-success-emphasis
                                            mb-2
                                        "
                                    >

                                        CineBook Reply

                                    </div>


                                    <div
                                        class="
                                            text-body
                                            text-break
                                        "
                                    >

                                        <?= nl2br(
                                            adminEscape(
                                                $adminReply
                                            )
                                        ) ?>

                                    </div>


                                    <?php if (
                                        !empty(
                                            $message[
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

                                            Replied:

                                            <?= adminEscape(
                                                date(
                                                    'M j, Y · g:i A',
                                                    strtotime(
                                                        $message[
                                                            'replied_at'
                                                        ]
                                                    )
                                                )
                                            ) ?>

                                        </div>

                                    <?php endif; ?>

                                </div>

                            <?php endif; ?>

                        </div>



                        <!-- =====================================
                             ADMIN REPLY
                        ====================================== -->

                        <div class="col-lg-5">


                            <?php if (
                                $messageStatus !== 'Closed'
                            ): ?>

                                <div
                                    class="
                                        border
                                        border-secondary-subtle
                                        rounded-4
                                        p-3
                                        mb-3
                                    "
                                >

                                    <h3
                                        class="
                                            h6
                                            fw-bold
                                            mb-3
                                        "
                                    >

                                        <?= $adminReply !== ''
                                            ? 'Edit Reply'
                                            : 'Reply to Customer'
                                        ?>

                                    </h3>


                                    <form method="POST">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= adminEscape(
                                                adminCsrfToken()
                                            ) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="contact_id"
                                            value="<?= $contactId ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="reply"
                                        >

                                        <input
                                            type="hidden"
                                            name="return_q"
                                            value="<?= adminEscape(
                                                $q
                                            ) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="return_status"
                                            value="<?= adminEscape(
                                                $status
                                            ) ?>"
                                        >


                                        <textarea
                                            name="admin_reply"
                                            class="form-control"
                                            rows="6"
                                            maxlength="3000"
                                            required
                                            placeholder="Write a reply to the customer..."
                                        ><?= adminEscape(
                                            $adminReply
                                        ) ?></textarea>


                                        <div
                                            class="
                                                small
                                                text-body-secondary
                                                mt-2
                                                mb-3
                                            "
                                        >

                                            Maximum 3000 characters.

                                        </div>


                                        <button
                                            type="submit"
                                            class="
                                                btn
                                                btn-warning
                                                w-100
                                                fw-semibold
                                            "
                                        >

                                            <?= $adminReply !== ''
                                                ? 'Update Reply'
                                                : 'Send Reply'
                                            ?>

                                        </button>

                                    </form>

                                </div>


                            <?php else: ?>

                                <div
                                    class="
                                        alert
                                        alert-secondary
                                    "
                                >

                                    This message is closed.
                                    Reopen the message to send
                                    or edit a reply.

                                </div>

                            <?php endif; ?>



                            <!-- =================================
                                 ACTIONS
                            ================================== -->

                            <div
                                class="
                                    d-flex
                                    flex-column
                                    gap-2
                                "
                            >


                                <?php if (
                                    $messageStatus === 'New'
                                ): ?>

                                    <form method="POST">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= adminEscape(
                                                adminCsrfToken()
                                            ) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="contact_id"
                                            value="<?= $contactId ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="read"
                                        >

                                        <input
                                            type="hidden"
                                            name="return_q"
                                            value="<?= adminEscape(
                                                $q
                                            ) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="return_status"
                                            value="<?= adminEscape(
                                                $status
                                            ) ?>"
                                        >


                                        <button
                                            type="submit"
                                            class="
                                                btn
                                                btn-outline-warning
                                                w-100
                                            "
                                        >

                                            Mark as Read

                                        </button>

                                    </form>

                                <?php endif; ?>



                                <?php if (
                                    $messageStatus !== 'Closed'
                                ): ?>

                                    <form
                                        method="POST"
                                        data-confirm-form="Close this customer message?"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= adminEscape(
                                                adminCsrfToken()
                                            ) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="contact_id"
                                            value="<?= $contactId ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="close"
                                        >

                                        <input
                                            type="hidden"
                                            name="return_q"
                                            value="<?= adminEscape(
                                                $q
                                            ) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="return_status"
                                            value="<?= adminEscape(
                                                $status
                                            ) ?>"
                                        >


                                        <button
                                            type="submit"
                                            class="
                                                btn
                                                btn-outline-secondary
                                                w-100
                                            "
                                        >

                                            Close Message

                                        </button>

                                    </form>


                                <?php else: ?>

                                    <form
                                        method="POST"
                                        data-confirm-form="Reopen this customer message?"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= adminEscape(
                                                adminCsrfToken()
                                            ) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="contact_id"
                                            value="<?= $contactId ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="reopen"
                                        >

                                        <input
                                            type="hidden"
                                            name="return_q"
                                            value="<?= adminEscape(
                                                $q
                                            ) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="return_status"
                                            value="<?= adminEscape(
                                                $status
                                            ) ?>"
                                        >


                                        <button
                                            type="submit"
                                            class="
                                                btn
                                                btn-outline-primary
                                                w-100
                                            "
                                        >

                                            Reopen Message

                                        </button>

                                    </form>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


        <?php endforeach; ?>


    </div>


<?php endif; ?>


<?php

include __DIR__
    . '/includes/admin_footer.php';

?>