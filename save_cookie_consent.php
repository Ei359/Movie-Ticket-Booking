<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/* =========================================================
   JSON RESPONSE
========================================================= */

header(
    'Content-Type: application/json; charset=utf-8'
);


/* =========================================================
   DATABASE
========================================================= */

require 'includes/db.php';


$pdo->setAttribute(
    PDO::ATTR_ERRMODE,
    PDO::ERRMODE_EXCEPTION
);


/* =========================================================
   POST ONLY
========================================================= */

if (
    $_SERVER['REQUEST_METHOD']
    !==
    'POST'
) {

    http_response_code(
        405
    );


    echo json_encode([
        'success' =>
            false,

        'message' =>
            'Method not allowed.'
    ]);


    exit;
}


/* =========================================================
   JSON BODY
========================================================= */

$raw =
    file_get_contents(
        'php://input'
    );


$data =
    json_decode(
        $raw,
        true
    );


if (
    !is_array(
        $data
    )
) {

    http_response_code(
        400
    );


    echo json_encode([
        'success' =>
            false,

        'message' =>
            'Invalid request.'
    ]);


    exit;
}


/* =========================================================
   INPUT
========================================================= */

$visitorToken =
    trim(
        (string) (
            $data['visitor_token']
            ??
            ''
        )
    );


$choice =
    trim(
        (string) (
            $data['choice']
            ??
            ''
        )
    );


/* =========================================================
   VALIDATION
========================================================= */

if (
    $visitorToken ===
        ''
    ||
    strlen(
        $visitorToken
    )
    >
    100
) {

    http_response_code(
        422
    );


    echo json_encode([
        'success' =>
            false,

        'message' =>
            'Invalid visitor token.'
    ]);


    exit;
}


if (
    !in_array(
        $choice,
        [
            'Essential',
            'All'
        ],
        true
    )
) {

    http_response_code(
        422
    );


    echo json_encode([
        'success' =>
            false,

        'message' =>
            'Invalid cookie choice.'
    ]);


    exit;
}


/* =========================================================
   COOKIE OPTIONS
========================================================= */

$essential =
    1;


$analytics =
    $choice ===
    'All'
        ? 1
        : 0;


$marketing =
    $choice ===
    'All'
        ? 1
        : 0;


/* =========================================================
   CUSTOMER
========================================================= */

$customerId =
    !empty(
        $_SESSION[
            'customer_id'
        ]
    )
        ? (int)
          $_SESSION[
              'customer_id'
          ]
        : null;


/* =========================================================
   DEMO EXPIRY

   3 minutes.

   PRODUCTION:
   Change MINUTE, 3
   to DAY, 30
========================================================= */

try {

    $stmt =
        $pdo->prepare("
            INSERT INTO cookie_consents
            (
                customer_id,
                visitor_token,
                consent_choice,
                essential_cookies,
                analytics_cookies,
                marketing_cookies,
                expires_at
            )

            VALUES
            (
                ?,
                ?,
                ?,
                ?,
                ?,
                ?,
                DATE_ADD(
                    NOW(),
                    INTERVAL 3 MINUTE
                )
            )

            ON DUPLICATE KEY UPDATE

                customer_id =
                    VALUES(
                        customer_id
                    ),

                consent_choice =
                    VALUES(
                        consent_choice
                    ),

                essential_cookies =
                    VALUES(
                        essential_cookies
                    ),

                analytics_cookies =
                    VALUES(
                        analytics_cookies
                    ),

                marketing_cookies =
                    VALUES(
                        marketing_cookies
                    ),

                expires_at =
                    DATE_ADD(
                        NOW(),
                        INTERVAL 3 MINUTE
                    ),

                updated_at =
                    CURRENT_TIMESTAMP
        ");


    $stmt->execute([
        $customerId,
        $visitorToken,
        $choice,
        $essential,
        $analytics,
        $marketing
    ]);


    echo json_encode([
        'success' =>
            true,

        'choice' =>
            $choice,

        'expires_in_seconds' =>
            180
    ]);


} catch (Throwable $e) {

    http_response_code(
        500
    );


    echo json_encode([
        'success' =>
            false,

        'message' =>
            'Unable to save cookie preference.'
    ]);
}