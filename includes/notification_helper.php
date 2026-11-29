<?php

/* =============================================================================================== */


/* =========================================================
   CHECK CUSTOMER NOTIFICATION SETTING
========================================================= */

function cinebookNotificationEnabled(
    PDO $pdo,
    int $customerId,
    string $type
): bool {

    if ($customerId <= 0) {

        return false;
    }


    /*
     * Support and system notifications
     * are always important.
     */
    if (
        in_array(
            $type,
            [
                'support',
                'system'
            ],
            true
        )
    ) {

        return true;
    }


    $columnMap = [

        'booking' =>
        'booking_notifications',

        'showtime' =>
        'showtime_notifications',

        'payment' =>
        'payment_notifications',

        'promotion' =>
        'promotion_notifications'

    ];


    if (
        !isset(
            $columnMap[$type]
        )
    ) {

        return true;
    }


    $column =
        $columnMap[$type];


    try {

        $stmt =
            $pdo->prepare(
                "
                SELECT
                    {$column}

                FROM customer_settings

                WHERE customer_id = ?

                LIMIT 1
                "
            );


        $stmt->execute([
            $customerId
        ]);


        $value =
            $stmt->fetchColumn();


        /*
         * No customer settings row.
         * Use default ON.
         */
        if ($value === false) {

            return true;
        }


        return
            (int) $value === 1;
    } catch (Throwable $e) {

        /*
         * Notification settings must not
         * break the website.
         */

        return true;
    }
}


/* =========================================================
   CREATE NOTIFICATION
========================================================= */

function cinebookCreateNotification(
    PDO $pdo,
    int $customerId,
    string $type,
    string $title,
    string $message,
    ?string $link = null
): bool {

    if ($customerId <= 0) {

        return false;
    }


    
    /*
   Temporarily disable customer setting check
   for booking notifications.
*/

if (
    $type !== 'booking'
    &&
    !cinebookNotificationEnabled(
        $pdo,
        $customerId,
        $type
    )
) {

    return false;

}


    $allowedTypes = [

        'booking',
        'showtime',
        'payment',
        'support',
        'promotion',
        'system'

    ];


    if (
        !in_array(
            $type,
            $allowedTypes,
            true
        )
    ) {

        $type =
            'system';
    }


    $title =
        trim($title);


    $message =
        trim($message);


    $link =
        $link !== null
        ? trim($link)
        : null;


    if (
        $title === ''
        ||
        $message === ''
    ) {

        return false;
    }


    if (
        strlen($title)
        > 150
    ) {

        $title =
            substr(
                $title,
                0,
                150
            );
    }


    if (
        strlen($message)
        > 500
    ) {

        $message =
            substr(
                $message,
                0,
                500
            );
    }


    if (
        $link !== null
        &&
        strlen($link) > 255
    ) {

        $link =
            substr(
                $link,
                0,
                255
            );
    }


    try {

    $checkStmt = $pdo->prepare(
        "
        SELECT notification_id
        FROM notifications
        WHERE customer_id = ?
          AND notification_type = ?
          AND title = ?
          AND message = ?
        LIMIT 1
        "
    );

    $checkStmt->execute([
        $customerId,
        $type,
        $title,
        $message
    ]);

    if ($checkStmt->fetchColumn() !== false) {

        // Notification already exists.
        return true;
    }


    /*
     * Create new notification.
     */
    $stmt = $pdo->prepare(
        "
        INSERT INTO notifications
        (
            customer_id,
            notification_type,
            title,
            message,
            link,
            is_read
        )

        VALUES
        (
            ?,
            ?,
            ?,
            ?,
            ?,
            0
        )
        "
    );


    $result = $stmt->execute([

        $customerId,
        $type,
        $title,
        $message,
        $link

    ]);


    if (!$result) {

        error_log(
            "Notification insert failed"
        );

        return false;
    }


    return true;

} catch (Throwable $e) {

    error_log(
        "Notification Error: "
        . $e->getMessage()
    );

    return false;
}
}


/* =========================================================
   UNREAD NOTIFICATION COUNT
========================================================= */

function cinebookUnreadNotificationCount(
    PDO $pdo,
    int $customerId
): int {

    if ($customerId <= 0) {

        return 0;
    }


    try {

        $stmt =
            $pdo->prepare(
                "
                SELECT COUNT(*)

                FROM notifications

                WHERE customer_id = ?

                AND is_read = 0
                "
            );


        $stmt->execute([
            $customerId
        ]);


        return
            (int)
            $stmt->fetchColumn();
    } catch (Throwable $e) {

        return 0;
    }
}


/* =========================================================
   NOTIFICATION ICON
========================================================= */

function cinebookNotificationIcon(
    string $type
): string {

    switch ($type) {

        case 'booking':

            return 'fa-ticket';


        case 'showtime':

            return 'fa-clock';


        case 'payment':

            return 'fa-credit-card';


        case 'support':

            return 'fa-message';


        case 'promotion':

            return 'fa-tags';


        default:

            return 'fa-bell';
    }
}
