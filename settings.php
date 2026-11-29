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


$pdo->setAttribute(
    PDO::ATTR_ERRMODE,
    PDO::ERRMODE_EXCEPTION
);


/* =========================================================
   CONFIG
========================================================= */

$defaultProfileImage =
    'default.png';


$uploadDirectory =
    __DIR__
    .
    '/uploads/profiles/';


/* =========================================================
   HELPERS
========================================================= */

function settingsEscape($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function settingsLength($value)
{
    return function_exists(
        'mb_strlen'
    )
        ? mb_strlen(
            $value,
            'UTF-8'
        )
        : strlen(
            $value
        );
}


function settingsProfileFilePath(
    $filename
) {

    return
        __DIR__
        .
        '/uploads/profiles/'
        .
        basename(
            (string) $filename
        );
}


function settingsProfileWebPath(
    $filename
) {

    return
        'uploads/profiles/'
        .
        rawurlencode(
            basename(
                (string) $filename
            )
        );
}


function settingsTableExists(
    PDO $pdo,
    $tableName
) {

    try {

        $stmt =
            $pdo->prepare("
                SELECT COUNT(*)

                FROM information_schema.TABLES

                WHERE TABLE_SCHEMA = DATABASE()

                  AND TABLE_NAME = ?
            ");


        $stmt->execute([
            $tableName
        ]);


        return
            (int)
            $stmt->fetchColumn()
            >
            0;


    } catch (Throwable $e) {

        return false;
    }
}


function settingsColumnExists(
    PDO $pdo,
    $tableName,
    $columnName
) {

    try {

        $stmt =
            $pdo->prepare("
                SELECT COUNT(*)

                FROM information_schema.COLUMNS

                WHERE TABLE_SCHEMA = DATABASE()

                  AND TABLE_NAME = ?

                  AND COLUMN_NAME = ?
            ");


        $stmt->execute([
            $tableName,
            $columnName
        ]);


        return
            (int)
            $stmt->fetchColumn()
            >
            0;


    } catch (Throwable $e) {

        return false;
    }
}


function settingsEnsureUploadDirectory(
    $directory
) {

    if (
        !is_dir(
            $directory
        )
        &&
        !mkdir(
            $directory,
            0755,
            true
        )
        &&
        !is_dir(
            $directory
        )
    ) {

        throw new RuntimeException(
            'Unable to create the profile photo folder.'
        );
    }


    if (
        !is_writable(
            $directory
        )
    ) {

        throw new RuntimeException(
            'The profile photo folder is not writable.'
        );
    }
}


function settingsUploadErrorMessage(
    $code
) {

    switch (
        (int) $code
    ) {

        case UPLOAD_ERR_OK:

            return '';


        case UPLOAD_ERR_INI_SIZE:

        case UPLOAD_ERR_FORM_SIZE:

            return
                'The selected profile photo is too large.';


        case UPLOAD_ERR_PARTIAL:

            return
                'The profile photo was only partially uploaded.';


        case \UPLOAD_ERR_NO_FILE:

            return
                'No profile photo was selected.';


        case UPLOAD_ERR_NO_TMP_DIR:

            return
                'The server temporary upload directory is missing.';


        case UPLOAD_ERR_CANT_WRITE:

            return
                'The server could not save the uploaded photo.';


        case UPLOAD_ERR_EXTENSION:

            return
                'A PHP extension stopped the upload.';


        default:

            return
                'The profile photo could not be uploaded.';
    }
}


/* =========================================================
   LOGIN REQUIRED
========================================================= */

if (
    empty(
        $_SESSION['customer_id']
    )
) {

    $_SESSION[
        'redirect_after_login'
    ] =
        'settings.php';


    header(
        'Location: login.php'
    );


    exit;
}


$customerId =
    (int)
    $_SESSION['customer_id'];


/* =========================================================
   CSRF
========================================================= */

if (
    empty(
        $_SESSION[
            'settings_csrf_token'
        ]
    )
) {

    $_SESSION[
        'settings_csrf_token'
    ] =
        bin2hex(
            random_bytes(32)
        );
}


/* =========================================================
   FLASH MESSAGE
========================================================= */

$successMessage =
    isset(
        $_SESSION[
            'settings_success'
        ]
    )
        ? (string)
          $_SESSION[
              'settings_success'
          ]
        : '';


unset(
    $_SESSION[
        'settings_success'
    ]
);


$errorMessage =
    '';


$errorSection =
    '';


$submittedAction =
    '';


/* =========================================================
   LOAD CUSTOMER
========================================================= */

try {

    $stmt =
        $pdo->prepare("
            SELECT
                customer_id,
                name,
                email,
                password,
                profile_image

            FROM customers

            WHERE customer_id = ?

            LIMIT 1
        ");


    $stmt->execute([
        $customerId
    ]);


    $customer =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


} catch (Throwable $e) {

    $customer =
        false;
}


if (
    !$customer
) {

    unset(
        $_SESSION[
            'customer_id'
        ],
        $_SESSION[
            'customer_name'
        ],
        $_SESSION[
            'customer_email'
        ]
    );


    $_SESSION[
        'redirect_after_login'
    ] =
        'settings.php';


    header(
        'Location: login.php'
    );


    exit;
}


/* =========================================================
   DEFAULT PROFILE IMAGE
========================================================= */

$storedPhoto =
    trim(
        (string) (
            $customer[
                'profile_image'
            ]
            ??
            ''
        )
    );


if (
    $storedPhoto ===
    ''
) {

    try {

        $stmt =
            $pdo->prepare("
                UPDATE customers

                SET profile_image = ?

                WHERE customer_id = ?
            ");


        $stmt->execute([
            $defaultProfileImage,
            $customerId
        ]);


    } catch (Throwable $e) {

        /* UI still falls back to default image. */
    }


    $customer[
        'profile_image'
    ] =
        $defaultProfileImage;
}


/* =========================================================
   SETTINGS DEFAULTS
========================================================= */

$settings = [

    'theme'
        =>
    'system',

    'booking_notifications'
        =>
    1,

    'showtime_notifications'
        =>
    1,

    'payment_notifications'
        =>
    1,

    'promotion_notifications'
        =>
    0

];


$settingsAvailable =
    settingsTableExists(
        $pdo,
        'customer_settings'
    );


/* =========================================================
   LOAD CUSTOMER SETTINGS
========================================================= */

if (
    $settingsAvailable
) {

    try {

        $stmt =
            $pdo->prepare("
                SELECT
                    theme,
                    booking_notifications,
                    showtime_notifications,
                    payment_notifications,
                    promotion_notifications

                FROM customer_settings

                WHERE customer_id = ?

                LIMIT 1
            ");


        $stmt->execute([
            $customerId
        ]);


        $storedSettings =
            $stmt->fetch(
                PDO::FETCH_ASSOC
            );


        if (
            $storedSettings
        ) {

            $settings =
                array_merge(
                    $settings,
                    $storedSettings
                );


        } else {

            $stmt =
                $pdo->prepare("
                    INSERT INTO customer_settings
                        (customer_id)

                    VALUES (?)
                ");


            $stmt->execute([
                $customerId
            ]);
        }


    } catch (Throwable $e) {

        $settingsAvailable =
            false;
    }
}


/* =========================================================
   THEME SESSION
========================================================= */

$_SESSION[
    'customer_theme'
] =
    (string)
    $settings[
        'theme'
    ];


/* =========================================================
   POST MAX SIZE
========================================================= */

if (
    $_SERVER[
        'REQUEST_METHOD'
    ]
    ===
    'POST'
    &&
    empty(
        $_POST
    )
    &&
    empty(
        $_FILES
    )
    &&
    !empty(
        $_SERVER[
            'CONTENT_LENGTH'
        ]
    )
) {

    $errorMessage =
        'The submitted data is larger than the server allows.';


    $errorSection =
        'personal';
}


/* =========================================================
   POST
========================================================= */

if (
    $_SERVER[
        'REQUEST_METHOD'
    ]
    ===
    'POST'
    &&
    $errorMessage ===
    ''
) {

    $submittedAction =
        trim(
            (string) (
                $_POST[
                    'action'
                ]
                ??
                ''
            )
        );


    $csrf =
        (string) (
            $_POST[
                'csrf_token'
            ]
            ??
            ''
        );


    /* =====================================================
       CSRF
    ====================================================== */

    if (
        $csrf === ''
        ||
        empty(
            $_SESSION[
                'settings_csrf_token'
            ]
        )
        ||
        !hash_equals(
            $_SESSION[
                'settings_csrf_token'
            ],
            $csrf
        )
    ) {

        $errorMessage =
            'Your session expired. Refresh the page and try again.';


        $errorSection =
            'personal';


    /* =====================================================
       SAVE PROFILE
    ====================================================== */

    } elseif (
        $submittedAction ===
        'save_profile'
    ) {

        $errorSection =
            'personal';


        $name =
            trim(
                (string) (
                    $_POST[
                        'name'
                    ]
                    ??
                    ''
                )
            );


        $email =
            trim(
                (string) (
                    $_POST[
                        'email'
                    ]
                    ??
                    ''
                )
            );


        if (
            $name === ''
        ) {

            $errorMessage =
                'Please enter your full name.';


        } elseif (
            settingsLength(
                $name
            )
            <
            2
        ) {

            $errorMessage =
                'Your name must contain at least 2 characters.';


        } elseif (
            settingsLength(
                $name
            )
            >
            100
        ) {

            $errorMessage =
                'Your name is too long.';


        } elseif (
            !filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            )
        ) {

            $errorMessage =
                'Please enter a valid email address.';


        } elseif (
            strlen(
                $email
            )
            >
            255
        ) {

            $errorMessage =
                'Your email address is too long.';


        } else {

            $newImageName =
                null;


            $newImagePath =
                null;


            try {

                /* =========================================
                   DUPLICATE EMAIL
                ========================================== */

                $stmt =
                    $pdo->prepare("
                        SELECT customer_id

                        FROM customers

                        WHERE email = ?

                          AND customer_id <> ?

                        LIMIT 1
                    ");


                $stmt->execute([
                    $email,
                    $customerId
                ]);


                if (
                    $stmt->fetchColumn()
                ) {

                    throw new RuntimeException(
                        'That email address is already linked to another account.'
                    );
                }


                /* =========================================
                   OLD PHOTO
                ========================================== */

                $oldImageName =
                    trim(
                        (string) (
                            $customer[
                                'profile_image'
                            ]
                            ??
                            $defaultProfileImage
                        )
                    );


                if (
                    $oldImageName ===
                    ''
                ) {

                    $oldImageName =
                        $defaultProfileImage;
                }


                /* =========================================
                   UPLOAD
                ========================================== */

                $upload =
                    $_FILES[
                        'profile_image'
                    ]
                    ??
                    null;


                $uploadError =
                    is_array(
                        $upload
                    )
                        ? (int) (
                            $upload[
                                'error'
                            ]
                            ??
                            \UPLOAD_ERR_NO_FILE
                        )
                        : \UPLOAD_ERR_NO_FILE;


                if (
                    $uploadError !==
                        \UPLOAD_ERR_NO_FILE
                ) {

                    settingsEnsureUploadDirectory(
                        $uploadDirectory
                    );


                    if (
                        $uploadError !==
                        UPLOAD_ERR_OK
                    ) {

                        throw new RuntimeException(
                            settingsUploadErrorMessage(
                                $uploadError
                            )
                        );
                    }


                    $fileSize =
                        (int) (
                            $upload[
                                'size'
                            ]
                            ??
                            0
                        );


                    if (
                        $fileSize <=
                        0
                    ) {

                        throw new RuntimeException(
                            'The selected profile photo is empty.'
                        );
                    }


                    if (
                        $fileSize >
                        2
                        *
                        1024
                        *
                        1024
                    ) {

                        throw new RuntimeException(
                            'Profile photo must be 2 MB or smaller.'
                        );
                    }


                    $temporaryFile =
                        (string) (
                            $upload[
                                'tmp_name'
                            ]
                            ??
                            ''
                        );


                    if (
                        $temporaryFile === ''
                        ||
                        !is_uploaded_file(
                            $temporaryFile
                        )
                    ) {

                        throw new RuntimeException(
                            'Invalid profile photo upload.'
                        );
                    }


                    $imageInfo =
                        @getimagesize(
                            $temporaryFile
                        );


                    if (
                        $imageInfo ===
                        false
                    ) {

                        throw new RuntimeException(
                            'The selected file is not a valid image.'
                        );
                    }


                    $mimeType =
                        strtolower(
                            (string) (
                                $imageInfo[
                                    'mime'
                                ]
                                ??
                                ''
                            )
                        );


                    $allowedTypes = [

                        'image/jpeg'
                            =>
                        'jpg',

                        'image/png'
                            =>
                        'png',

                        'image/webp'
                            =>
                        'webp'

                    ];


                    if (
                        !isset(
                            $allowedTypes[
                                $mimeType
                            ]
                        )
                    ) {

                        throw new RuntimeException(
                            'Only JPG, PNG and WEBP images are allowed.'
                        );
                    }


                    $newImageName =
                        'customer_'
                        .
                        $customerId
                        .
                        '_'
                        .
                        bin2hex(
                            random_bytes(12)
                        )
                        .
                        '.'
                        .
                        $allowedTypes[
                            $mimeType
                        ];


                    $newImagePath =
                        $uploadDirectory
                        .
                        $newImageName;


                    if (
                        !move_uploaded_file(
                            $temporaryFile,
                            $newImagePath
                        )
                        ||
                        !is_file(
                            $newImagePath
                        )
                    ) {

                        throw new RuntimeException(
                            'Unable to save your profile photo.'
                        );
                    }
                }


                /* =========================================
                   UPDATE DATABASE
                ========================================== */

                $pdo->beginTransaction();


                try {

                    if (
                        $newImageName !==
                        null
                    ) {

                        $stmt =
                            $pdo->prepare("
                                UPDATE customers

                                SET
                                    name = ?,
                                    email = ?,
                                    profile_image = ?

                                WHERE customer_id = ?
                            ");


                        $stmt->execute([
                            $name,
                            $email,
                            $newImageName,
                            $customerId
                        ]);


                    } else {

                        $stmt =
                            $pdo->prepare("
                                UPDATE customers

                                SET
                                    name = ?,
                                    email = ?

                                WHERE customer_id = ?
                            ");


                        $stmt->execute([
                            $name,
                            $email,
                            $customerId
                        ]);
                    }


                    $pdo->commit();


                } catch (Throwable $e) {

                    if (
                        $pdo->inTransaction()
                    ) {

                        $pdo->rollBack();
                    }


                    if (
                        $newImagePath !==
                        null
                        &&
                        is_file(
                            $newImagePath
                        )
                    ) {

                        @unlink(
                            $newImagePath
                        );
                    }


                    throw $e;
                }


                /* =========================================
                   DELETE OLD PHOTO
                ========================================== */

                if (
                    $newImageName !==
                    null
                    &&
                    $oldImageName !==
                    ''
                    &&
                    $oldImageName !==
                    $defaultProfileImage
                    &&
                    $oldImageName !==
                    $newImageName
                ) {

                    $oldImagePath =
                        settingsProfileFilePath(
                            $oldImageName
                        );


                    if (
                        is_file(
                            $oldImagePath
                        )
                    ) {

                        @unlink(
                            $oldImagePath
                        );
                    }
                }


                /* =========================================
                   UPDATE SESSION
                ========================================== */

                $_SESSION[
                    'customer_name'
                ] =
                    $name;


                $_SESSION[
                    'customer_email'
                ] =
                    $email;


                $_SESSION[
                    'settings_success'
                ] =
                    $newImageName !==
                    null
                        ?
                        'Your profile and photo have been updated.'
                        :
                        'Your personal information has been updated.';


                $_SESSION[
                    'settings_csrf_token'
                ] =
                    bin2hex(
                        random_bytes(32)
                    );


                header(
                    'Location: settings.php#personal'
                );


                exit;


            } catch (RuntimeException $e) {

                $errorMessage =
                    $e->getMessage();


                $customer[
                    'name'
                ] =
                    $name;


                $customer[
                    'email'
                ] =
                    $email;


            } catch (Throwable $e) {

                if (
                    $newImagePath !==
                    null
                    &&
                    is_file(
                        $newImagePath
                    )
                ) {

                    @unlink(
                        $newImagePath
                    );
                }


                $errorMessage =
                    'Unable to update your personal information right now.';


                $customer[
                    'name'
                ] =
                    $name;


                $customer[
                    'email'
                ] =
                    $email;
            }
        }


    /* =====================================================
       REMOVE PROFILE PHOTO
    ====================================================== */

    } elseif (
        $submittedAction ===
        'remove_photo'
    ) {

        $errorSection =
            'personal';


        try {

            $stmt =
                $pdo->prepare("
                    SELECT profile_image

                    FROM customers

                    WHERE customer_id = ?

                    LIMIT 1
                ");


            $stmt->execute([
                $customerId
            ]);


            $databaseImage =
                trim(
                    (string)
                    $stmt->fetchColumn()
                );


            $pdo->beginTransaction();


            $stmt =
                $pdo->prepare("
                    UPDATE customers

                    SET profile_image = ?

                    WHERE customer_id = ?
                ");


            $stmt->execute([
                $defaultProfileImage,
                $customerId
            ]);


            /* =============================================
               VERIFY
            ============================================== */

            $stmt =
                $pdo->prepare("
                    SELECT profile_image

                    FROM customers

                    WHERE customer_id = ?

                    LIMIT 1
                ");


            $stmt->execute([
                $customerId
            ]);


            $savedImage =
                trim(
                    (string)
                    $stmt->fetchColumn()
                );


            if (
                $savedImage !==
                $defaultProfileImage
            ) {

                throw new RuntimeException(
                    'Unable to reset the profile photo.'
                );
            }


            $pdo->commit();


            /* =============================================
               DELETE OLD CUSTOM PHOTO
            ============================================== */

            if (
                $databaseImage !==
                ''
                &&
                $databaseImage !==
                $defaultProfileImage
            ) {

                $oldImagePath =
                    settingsProfileFilePath(
                        $databaseImage
                    );


                if (
                    is_file(
                        $oldImagePath
                    )
                ) {

                    @unlink(
                        $oldImagePath
                    );
                }
            }


            $_SESSION[
                'settings_success'
            ] =
                'Your profile photo has been removed.';


            $_SESSION[
                'settings_csrf_token'
            ] =
                bin2hex(
                    random_bytes(32)
                );


            header(
                'Location: settings.php#personal'
            );


            exit;


        } catch (Throwable $e) {

            if (
                $pdo->inTransaction()
            ) {

                $pdo->rollBack();
            }


            $errorMessage =
                'Unable to remove your profile photo right now.';
        }


    /* =====================================================
       CHANGE PASSWORD
    ====================================================== */

    } elseif (
        $submittedAction ===
        'change_password'
    ) {

        $errorSection =
            'security';


        $currentPassword =
            (string) (
                $_POST[
                    'current_password'
                ]
                ??
                ''
            );


        $newPassword =
            (string) (
                $_POST[
                    'new_password'
                ]
                ??
                ''
            );


        $confirmPassword =
            (string) (
                $_POST[
                    'confirm_password'
                ]
                ??
                ''
            );


        if (
            $currentPassword ===
            ''
            ||
            $newPassword ===
            ''
            ||
            $confirmPassword ===
            ''
        ) {

            $errorMessage =
                'Please complete all password fields.';


        } elseif (
            !password_verify(
                $currentPassword,
                (string)
                $customer[
                    'password'
                ]
            )
        ) {

            $errorMessage =
                'Your current password is incorrect.';


        } elseif (
            strlen(
                $newPassword
            )
            >
            255
        ) {

            $errorMessage =
                'Your new password is too long.';


        } elseif (
            !preg_match(
                '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&^#()_\-+=])[A-Za-z\d@$!%*?&^#()_\-+=]{8,}$/',
                $newPassword
            )
        ) {

            $errorMessage =
                'Use at least 8 characters with uppercase, lowercase, a number and a special character.';


        } elseif (
            $newPassword !==
            $confirmPassword
        ) {

            $errorMessage =
                'The new passwords do not match.';


        } elseif (
            password_verify(
                $newPassword,
                (string)
                $customer[
                    'password'
                ]
            )
        ) {

            $errorMessage =
                'Your new password must be different from your current password.';


        } else {

            try {

                $newPasswordHash =
                    password_hash(
                        $newPassword,
                        PASSWORD_DEFAULT
                    );


                if (
                    $newPasswordHash ===
                    false
                ) {

                    throw new RuntimeException(
                        'Unable to secure the new password.'
                    );
                }


                $stmt =
                    $pdo->prepare("
                        UPDATE customers

                        SET password = ?

                        WHERE customer_id = ?
                    ");


                $stmt->execute([
                    $newPasswordHash,
                    $customerId
                ]);


                session_regenerate_id(
                    true
                );


                $_SESSION[
                    'settings_csrf_token'
                ] =
                    bin2hex(
                        random_bytes(32)
                    );


                $_SESSION[
                    'settings_success'
                ] =
                    'Your password has been updated.';


                header(
                    'Location: settings.php#security'
                );


                exit;


            } catch (Throwable $e) {

                $errorMessage =
                    'Unable to update your password right now.';
            }
        }


    /* =====================================================
       SAVE PREFERENCES
    ====================================================== */

    } elseif (
        $submittedAction ===
        'save_preferences'
    ) {

        $errorSection =
            'preferences';


        if (
            !$settingsAvailable
        ) {

            $errorMessage =
                'Preferences are unavailable because the customer_settings table has not been created.';


        } else {

            $theme =
                (string) (
                    $_POST[
                        'theme'
                    ]
                    ??
                    'system'
                );


            if (
                !in_array(
                    $theme,
                    [
                        'system',
                        'light',
                        'dark'
                    ],
                    true
                )
            ) {

                $theme =
                    'system';
            }


            $bookingNotifications =
                isset(
                    $_POST[
                        'booking_notifications'
                    ]
                )
                    ? 1
                    : 0;


            $showtimeNotifications =
                isset(
                    $_POST[
                        'showtime_notifications'
                    ]
                )
                    ? 1
                    : 0;


            $paymentNotifications =
                isset(
                    $_POST[
                        'payment_notifications'
                    ]
                )
                    ? 1
                    : 0;


            $promotionNotifications =
                isset(
                    $_POST[
                        'promotion_notifications'
                    ]
                )
                    ? 1
                    : 0;


            try {

                $stmt =
                    $pdo->prepare("
                        INSERT INTO customer_settings (
                            customer_id,
                            theme,
                            booking_notifications,
                            showtime_notifications,
                            payment_notifications,
                            promotion_notifications
                        )

                        VALUES (
                            ?,
                            ?,
                            ?,
                            ?,
                            ?,
                            ?
                        )

                        ON DUPLICATE KEY UPDATE

                            theme =
                                VALUES(theme),

                            booking_notifications =
                                VALUES(booking_notifications),

                            showtime_notifications =
                                VALUES(showtime_notifications),

                            payment_notifications =
                                VALUES(payment_notifications),

                            promotion_notifications =
                                VALUES(promotion_notifications)
                    ");


                $stmt->execute([
                    $customerId,
                    $theme,
                    $bookingNotifications,
                    $showtimeNotifications,
                    $paymentNotifications,
                    $promotionNotifications
                ]);


                $_SESSION[
                    'customer_theme'
                ] =
                    $theme;


                $_SESSION[
                    'settings_success'
                ] =
                    'Your preferences have been saved.';


                $_SESSION[
                    'settings_csrf_token'
                ] =
                    bin2hex(
                        random_bytes(32)
                    );


                header(
                    'Location: settings.php#preferences'
                );


                exit;


            } catch (Throwable $e) {

                $errorMessage =
                    'Unable to save your preferences right now.';
            }
        }


    /* =====================================================
       DELETE ACCOUNT
    ====================================================== */

    } elseif (
        $submittedAction ===
        'delete_account'
    ) {

        $errorSection =
            'account';


        $deletePassword =
            (string) (
                $_POST[
                    'delete_password'
                ]
                ??
                ''
            );


        $deleteConfirmation =
            strtoupper(
                trim(
                    (string) (
                        $_POST[
                            'delete_confirmation'
                        ]
                        ??
                        ''
                    )
                )
            );


        if (
            $deletePassword ===
            ''
        ) {

            $errorMessage =
                'Enter your current password to continue.';


        } elseif (
            !password_verify(
                $deletePassword,
                (string)
                $customer[
                    'password'
                ]
            )
        ) {

            $errorMessage =
                'Your current password is incorrect.';


        } elseif (
            $deleteConfirmation !==
            'DELETE'
        ) {

            $errorMessage =
                'Type DELETE to confirm account deletion.';


        } else {

            $customerEmail =
                (string)
                $customer[
                    'email'
                ];


            $customerPhoto =
                trim(
                    (string) (
                        $customer[
                            'profile_image'
                        ]
                        ??
                        ''
                    )
                );


            try {

                $pdo->beginTransaction();


                /* =========================================
                   GET CUSTOMER SEATS
                ========================================== */

                $stmt =
                    $pdo->prepare("
                        SELECT DISTINCT
                            bs.seat_id

                        FROM booking_seats bs

                        INNER JOIN bookings b
                            ON b.booking_id =
                               bs.booking_id

                        WHERE b.customer_id = ?

                          AND b.booking_status
                              IN (
                                  'Pending',
                                  'Confirmed'
                              )

                        FOR UPDATE
                    ");


                $stmt->execute([
                    $customerId
                ]);


                $seatIds =
                    $stmt->fetchAll(
                        PDO::FETCH_COLUMN
                    );


                /* =========================================
                   RELEASE SEATS
                ========================================== */

                if (
                    !empty(
                        $seatIds
                    )
                ) {

                    $seatIds =
                        array_map(
                            'intval',
                            $seatIds
                        );


                    $placeholders =
                        implode(
                            ',',
                            array_fill(
                                0,
                                count(
                                    $seatIds
                                ),
                                '?'
                            )
                        );


                    $stmt =
                        $pdo->prepare("
                            UPDATE seats

                            SET status =
                                'Available'

                            WHERE seat_id
                                IN (
                                    $placeholders
                                )
                        ");


                    $stmt->execute(
                        $seatIds
                    );
                }


                /* =========================================
                   CONTACT MESSAGES
                ========================================== */

                if (
                    settingsTableExists(
                        $pdo,
                        'contact_messages'
                    )
                    &&
                    settingsColumnExists(
                        $pdo,
                        'contact_messages',
                        'customer_id'
                    )
                ) {

                    $stmt =
                        $pdo->prepare("
                            DELETE FROM contact_messages

                            WHERE customer_id = ?
                        ");


                    $stmt->execute([
                        $customerId
                    ]);
                }


                /* =========================================
                   NEWSLETTER
                ========================================== */

                if (
                    settingsTableExists(
                        $pdo,
                        'newsletter_subscribers'
                    )
                    &&
                    settingsColumnExists(
                        $pdo,
                        'newsletter_subscribers',
                        'email'
                    )
                ) {

                    $stmt =
                        $pdo->prepare("
                            DELETE FROM newsletter_subscribers

                            WHERE email = ?
                        ");


                    $stmt->execute([
                        $customerEmail
                    ]);
                }


                /* =========================================
                   BOOKINGS
                ========================================== */

                $stmt =
                    $pdo->prepare("
                        DELETE FROM bookings

                        WHERE customer_id = ?
                    ");


                $stmt->execute([
                    $customerId
                ]);


                /* =========================================
                   CUSTOMER
                ========================================== */

                $stmt =
                    $pdo->prepare("
                        DELETE FROM customers

                        WHERE customer_id = ?
                    ");


                $stmt->execute([
                    $customerId
                ]);


                if (
                    $stmt->rowCount()
                    !==
                    1
                ) {

                    throw new RuntimeException(
                        'Unable to delete the account.'
                    );
                }


                $pdo->commit();


                /* =========================================
                   REMOVE CUSTOM PROFILE IMAGE
                ========================================== */

                if (
                    $customerPhoto !==
                    ''
                    &&
                    $customerPhoto !==
                    $defaultProfileImage
                ) {

                    $photoPath =
                        settingsProfileFilePath(
                            $customerPhoto
                        );


                    if (
                        is_file(
                            $photoPath
                        )
                    ) {

                        @unlink(
                            $photoPath
                        );
                    }
                }


                /* =========================================
                   CLEAR SESSION
                ========================================== */

                $_SESSION =
                    [];


                if (
                    ini_get(
                        'session.use_cookies'
                    )
                ) {

                    $params =
                        session_get_cookie_params();


                    setcookie(
                        session_name(),
                        '',
                        time() - 42000,
                        $params[
                            'path'
                        ],
                        $params[
                            'domain'
                        ],
                        $params[
                            'secure'
                        ],
                        $params[
                            'httponly'
                        ]
                    );
                }


                session_destroy();


                header(
                    'Location: index.php?account_deleted=1'
                );


                exit;


            } catch (Throwable $e) {

                if (
                    $pdo->inTransaction()
                ) {

                    $pdo->rollBack();
                }


                $errorMessage =
                    'Unable to delete your account right now.';
            }
        }


    } else {

        $errorMessage =
            'Invalid account action.';


        $errorSection =
            'personal';
    }
}


/* =========================================================
   RELOAD CUSTOMER
========================================================= */

try {

    $stmt =
        $pdo->prepare("
            SELECT
                customer_id,
                name,
                email,
                password,
                profile_image

            FROM customers

            WHERE customer_id = ?

            LIMIT 1
        ");


    $stmt->execute([
        $customerId
    ]);


    $latestCustomer =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    if (
        $latestCustomer
        &&
        $submittedAction !==
        'save_profile'
    ) {

        $customer =
            $latestCustomer;
    }


} catch (Throwable $e) {

    /* Keep current data */
}


/* =========================================================
   RELOAD SETTINGS
========================================================= */

if (
    $settingsAvailable
) {

    try {

        $stmt =
            $pdo->prepare("
                SELECT
                    theme,
                    booking_notifications,
                    showtime_notifications,
                    payment_notifications,
                    promotion_notifications

                FROM customer_settings

                WHERE customer_id = ?

                LIMIT 1
            ");


        $stmt->execute([
            $customerId
        ]);


        $latestSettings =
            $stmt->fetch(
                PDO::FETCH_ASSOC
            );


        if (
            $latestSettings
        ) {

            $settings =
                array_merge(
                    $settings,
                    $latestSettings
                );
        }


    } catch (Throwable $e) {

        /* Keep current settings */
    }
}


/* =========================================================
   BOOKING STATISTICS
========================================================= */

$totalBookings =
    0;


$confirmedBookings =
    0;


try {

    $stmt =
        $pdo->prepare("
            SELECT

                COUNT(*)
                    AS total_bookings,

                COALESCE(
                    SUM(
                        CASE

                            WHEN booking_status =
                                'Confirmed'

                            THEN 1

                            ELSE 0

                        END
                    ),
                    0
                )
                    AS confirmed_bookings

            FROM bookings

            WHERE customer_id = ?
        ");


    $stmt->execute([
        $customerId
    ]);


    $stats =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    if (
        $stats
    ) {

        $totalBookings =
            (int) (
                $stats[
                    'total_bookings'
                ]
                ??
                0
            );


        $confirmedBookings =
            (int) (
                $stats[
                    'confirmed_bookings'
                ]
                ??
                0
            );
    }


} catch (Throwable $e) {

    /* Keep zero */
}


/* =========================================================
   PROFILE IMAGE DISPLAY
========================================================= */

$storedProfileImage =
    trim(
        (string) (
            $customer[
                'profile_image'
            ]
            ??
            $defaultProfileImage
        )
    );


if (
    $storedProfileImage ===
    ''
) {

    $storedProfileImage =
        $defaultProfileImage;
}


$isDefaultProfileImage =
    $storedProfileImage ===
    $defaultProfileImage;


$displayProfileImage =
    $storedProfileImage;


$displayProfileImagePath =
    settingsProfileFilePath(
        $displayProfileImage
    );


if (
    !is_file(
        $displayProfileImagePath
    )
) {

    $displayProfileImage =
        $defaultProfileImage;


    $displayProfileImagePath =
        settingsProfileFilePath(
            $defaultProfileImage
        );
}


$profileImageExists =
    is_file(
        $displayProfileImagePath
    );


$profileImageUrl =
    settingsProfileWebPath(
        $displayProfileImage
    );


/* =========================================================
   HEADER
========================================================= */

include 'includes/header.php';

include 'includes/navbar.php';

?>


<main
    id="settingsPage"

    class="
        bg-body
        min-vh-100
    "

    data-error-section="<?= settingsEscape(
        $errorMessage !== ''
            ? $errorSection
            : ''
    ) ?>"

    data-theme="<?= settingsEscape(
        $settings[
            'theme'
        ]
    ) ?>"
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

        <div class="container py-4 py-lg-5">

            <div
                class="
                    d-flex
                    flex-column
                    flex-lg-row
                    align-items-lg-center
                    justify-content-between
                    gap-4
                "
            >

                <div>

                    <div
                        class="
                            d-inline-flex
                            align-items-center
                            gap-2
                            bg-warning-subtle
                            text-warning-emphasis
                            rounded-pill
                            px-3
                            py-2
                            small
                            fw-semibold
                            mb-3
                        "
                    >

                        <i
                            class="
                                fa-solid
                                fa-gear
                            "
                        ></i>

                        My Account

                    </div>


                    <h1
                        class="
                            display-6
                            fw-bold
                            mb-2
                        "
                    >

                        Account Settings

                    </h1>


                    <p
                        class="
                            fs-5
                            text-body-secondary
                            mb-0
                        "
                    >

                        Manage your personal information,
                        security, preferences and account.

                    </p>

                </div>


                <a
                    href="movies.php"

                    class="
                        btn
                        btn-warning
                        rounded-pill
                        px-4
                        py-2
                        fw-semibold
                        align-self-start
                        align-self-lg-center
                    "
                >

                    <i
                        class="
                            fa-solid
                            fa-film
                            me-2
                        "
                    ></i>

                    Browse Movies

                </a>

            </div>

        </div>

    </section>


    <div
        class="
            container
            py-4
            py-lg-5
        "
    >


        <!-- =================================================
             SUCCESS
        ================================================== -->

        <?php if (
            $successMessage !== ''
        ): ?>

            <div
                class="
                    alert
                    alert-success
                    alert-dismissible
                    fade
                    show
                    border-0
                    rounded-4
                    shadow-sm
                    mb-4
                "

                role="alert"
            >

                <div
                    class="
                        d-flex
                        align-items-center
                        gap-3
                    "
                >

                    <span
                        class="
                            bg-success
                            text-white
                            rounded-circle
                            d-inline-flex
                            align-items-center
                            justify-content-center
                            flex-shrink-0
                        "

                        style="
                            width:40px;
                            height:40px;
                        "
                    >

                        <i
                            class="
                                fa-solid
                                fa-check
                            "
                        ></i>

                    </span>


                    <div>

                        <div
                            class="
                                fw-bold
                            "
                        >

                            Changes saved

                        </div>


                        <div class="small">

                            <?= settingsEscape(
                                $successMessage
                            ) ?>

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

        <?php endif; ?>


        <!-- =================================================
             ERROR
        ================================================== -->

        <?php if (
            $errorMessage !== ''
        ): ?>

            <div
                class="
                    alert
                    alert-danger
                    alert-dismissible
                    fade
                    show
                    border-0
                    rounded-4
                    shadow-sm
                    mb-4
                "

                role="alert"
            >

                <div
                    class="
                        d-flex
                        align-items-center
                        gap-3
                    "
                >

                    <span
                        class="
                            bg-danger
                            text-white
                            rounded-circle
                            d-inline-flex
                            align-items-center
                            justify-content-center
                            flex-shrink-0
                        "

                        style="
                            width:40px;
                            height:40px;
                        "
                    >

                        <i
                            class="
                                fa-solid
                                fa-exclamation
                            "
                        ></i>

                    </span>


                    <div>

                        <div class="fw-bold">

                            Something went wrong

                        </div>


                        <div class="small">

                            <?= settingsEscape(
                                $errorMessage
                            ) ?>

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

        <?php endif; ?>


        <div
            class="
                row
                g-4
                align-items-start
            "
        >


            <!-- =================================================
                 LEFT SIDEBAR
            ================================================== -->

            <div class="col-xl-4">

                <aside
                    class="
                        card
                        border
                        border-secondary-subtle
                        rounded-4
                        shadow-sm
                        overflow-hidden
                        sticky-xl-top
                    "

                    style="
                        top:100px;
                    "
                >

                    <!-- PROFILE -->

                    <div
                        class="
                            text-center
                            bg-body
                            p-4
                            p-lg-5
                            border-bottom
                            border-secondary-subtle
                        "
                    >

                        <div
                            class="
                                position-relative
                                d-inline-block
                            "
                        >

                            <?php if (
                                $profileImageExists
                            ): ?>

                                <img
                                    src="<?= settingsEscape(
                                        $profileImageUrl
                                    ) ?>"

                                    alt="Profile Photo"

                                    width="128"

                                    height="128"

                                    class="
                                        rounded-circle
                                        object-fit-cover
                                        border
                                        border-4
                                        border-warning
                                        shadow-sm
                                    "
                                >

                            <?php else: ?>

                                <div
                                    class="
                                        rounded-circle
                                        bg-warning-subtle
                                        text-warning-emphasis
                                        d-inline-flex
                                        align-items-center
                                        justify-content-center
                                        border
                                        border-4
                                        border-warning
                                    "

                                    style="
                                        width:128px;
                                        height:128px;
                                    "
                                >

                                    <i
                                        class="
                                            fa-solid
                                            fa-user
                                            fa-3x
                                        "
                                    ></i>

                                </div>

                            <?php endif; ?>


                            <span
                                class="
                                    position-absolute
                                    bottom-0
                                    end-0
                                    bg-success
                                    rounded-circle
                                    border
                                    border-3
                                    border-body
                                "

                                style="
                                    width:24px;
                                    height:24px;
                                "
                            ></span>

                        </div>


                        <h2
                            class="
                                h4
                                fw-bold
                                mt-3
                                mb-1
                            "
                        >

                            <?= settingsEscape(
                                $customer[
                                    'name'
                                ]
                            ) ?>

                        </h2>


                        <div
                            class="
                                small
                                text-body-secondary
                                text-break
                            "
                        >

                            <?= settingsEscape(
                                $customer[
                                    'email'
                                ]
                            ) ?>

                        </div>


                        <span
                            class="
                                badge
                                bg-success-subtle
                                text-success-emphasis
                                rounded-pill
                                px-3
                                mt-3
                            "
                        >

                            <i
                                class="
                                    fa-solid
                                    fa-circle-check
                                    me-1
                                "
                            ></i>

                            Active Account

                        </span>

                    </div>


                    <!-- STATS -->

                    <div
                        class="
                            bg-body-tertiary
                            p-3
                            border-bottom
                            border-secondary-subtle
                        "
                    >

                        <div
                            class="
                                row
                                g-2
                                text-center
                            "
                        >

                            <div class="col-4">

                                <div
                                    class="
                                        bg-body
                                        border
                                        border-secondary-subtle
                                        rounded-3
                                        p-3
                                        h-100
                                    "
                                >

                                    <div class="fw-bold">

                                        #<?= $customerId ?>

                                    </div>


                                    <small
                                        class="
                                            text-body-secondary
                                        "
                                    >

                                        ID

                                    </small>

                                </div>

                            </div>


                            <div class="col-4">

                                <div
                                    class="
                                        bg-body
                                        border
                                        border-secondary-subtle
                                        rounded-3
                                        p-3
                                        h-100
                                    "
                                >

                                    <div
                                        class="
                                            fw-bold
                                            fs-5
                                        "
                                    >

                                        <?= $totalBookings ?>

                                    </div>


                                    <small
                                        class="
                                            text-body-secondary
                                        "
                                    >

                                        Bookings

                                    </small>

                                </div>

                            </div>


                            <div class="col-4">

                                <div
                                    class="
                                        bg-body
                                        border
                                        border-secondary-subtle
                                        rounded-3
                                        p-3
                                        h-100
                                    "
                                >

                                    <div
                                        class="
                                            fw-bold
                                            fs-5
                                            text-success
                                        "
                                    >

                                        <?= $confirmedBookings ?>

                                    </div>


                                    <small
                                        class="
                                            text-body-secondary
                                        "
                                    >

                                        Confirmed

                                    </small>

                                </div>

                            </div>

                        </div>

                    </div>


                    <!-- SETTINGS LINKS -->

                    <div class="p-3">

                        <div
                            class="
                                small
                                text-body-secondary
                                fw-bold
                                text-uppercase
                                px-2
                                mb-2
                            "
                        >

                            Settings

                        </div>


                        <nav
                            class="
                                nav
                                nav-pills
                                flex-column
                                gap-1
                            "
                        >

                            <a
                                href="#personal"

                                class="
                                    nav-link
                                    account-settings-link
                                    text-body
                                    rounded-3
                                    py-3
                                    px-3
                                "
                            >

                                <i
                                    class="
                                        fa-regular
                                        fa-user
                                        text-warning
                                        me-3
                                    "
                                ></i>

                                Personal Information

                            </a>


                            <a
                                href="#security"

                                class="
                                    nav-link
                                    account-settings-link
                                    text-body
                                    rounded-3
                                    py-3
                                    px-3
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-shield-halved
                                        text-warning
                                        me-3
                                    "
                                ></i>

                                Password & Security

                            </a>


                            <a
                                href="#preferences"

                                class="
                                    nav-link
                                    account-settings-link
                                    text-body
                                    rounded-3
                                    py-3
                                    px-3
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-sliders
                                        text-warning
                                        me-3
                                    "
                                ></i>

                                Preferences

                            </a>


                            <a
                                href="#account"

                                class="
                                    nav-link
                                    account-settings-link
                                    text-body
                                    rounded-3
                                    py-3
                                    px-3
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-user-gear
                                        text-warning
                                        me-3
                                    "
                                ></i>

                                Account

                            </a>

                        </nav>


                        <hr
                            class="
                                border-secondary-subtle
                                my-3
                            "
                        >


                        <a
                            href="my_bookings.php"

                            class="
                                btn
                                btn-warning
                                rounded-pill
                                w-100
                                fw-semibold
                                mb-2
                            "
                        >

                            <i
                                class="
                                    fa-solid
                                    fa-ticket
                                    me-2
                                "
                            ></i>

                            My Bookings

                        </a>


                        <a
                            href="messages.php"

                            class="
                                btn
                                btn-outline-secondary
                                rounded-pill
                                w-100
                                fw-semibold
                            "
                        >

                            <i
                                class="
                                    fa-regular
                                    fa-message
                                    me-2
                                "
                            ></i>

                            Messages

                        </a>

                    </div>

                </aside>

            </div>


            <!-- =================================================
                 RIGHT SIDE
            ================================================== -->

            <div class="col-xl-8">


                <!-- =================================================
                     PERSONAL INFORMATION
                ================================================== -->

                <section
                    id="personal"

                    class="
                        card
                        border
                        border-secondary-subtle
                        rounded-4
                        shadow-sm
                        overflow-hidden
                        mb-4
                        settings-section
                    "
                >

                    <div
                        class="
                            card-header
                            bg-body
                            border-bottom
                            border-secondary-subtle
                            p-4
                        "
                    >

                        <div
                            class="
                                d-flex
                                align-items-center
                                gap-3
                            "
                        >

                            <span
                                class="
                                    bg-warning-subtle
                                    text-warning-emphasis
                                    rounded-circle
                                    d-inline-flex
                                    align-items-center
                                    justify-content-center
                                    flex-shrink-0
                                "

                                style="
                                    width:48px;
                                    height:48px;
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-user-pen
                                    "
                                ></i>

                            </span>


                            <div>

                                <h2
                                    class="
                                        h5
                                        fw-bold
                                        mb-1
                                    "
                                >

                                    Personal Information

                                </h2>


                                <p
                                    class="
                                        small
                                        text-body-secondary
                                        mb-0
                                    "
                                >

                                    Update your profile photo,
                                    name and email address.

                                </p>

                            </div>

                        </div>

                    </div>


                    <!-- PROFILE FORM -->

                    <form
                        method="POST"

                        action="settings.php#personal"

                        enctype="multipart/form-data"

                        id="personalInformationForm"

                        novalidate
                    >

                        <input
                            type="hidden"

                            name="csrf_token"

                            value="<?= settingsEscape(
                                $_SESSION[
                                    'settings_csrf_token'
                                ]
                            ) ?>"
                        >


                        <input
                            type="hidden"

                            name="action"

                            value="save_profile"
                        >


                        <div class="card-body p-4">


                            <!-- PHOTO -->

                            <div
                                class="
                                    d-flex
                                    flex-column
                                    flex-sm-row
                                    align-items-sm-center
                                    gap-4
                                    pb-4
                                    mb-4
                                    border-bottom
                                    border-secondary-subtle
                                "
                            >

                                <?php if (
                                    $profileImageExists
                                ): ?>

                                    <img
                                        src="<?= settingsEscape(
                                            $profileImageUrl
                                        ) ?>"

                                        alt="Profile Preview"

                                        id="profilePreview"

                                        width="96"

                                        height="96"

                                        class="
                                            rounded-circle
                                            object-fit-cover
                                            border
                                            border-3
                                            border-warning
                                            shadow-sm
                                            flex-shrink-0
                                        "
                                    >

                                <?php else: ?>

                                    <img
                                        src=""

                                        alt="Profile Preview"

                                        id="profilePreview"

                                        width="96"

                                        height="96"

                                        class="
                                            rounded-circle
                                            object-fit-cover
                                            border
                                            border-3
                                            border-warning
                                            shadow-sm
                                            flex-shrink-0
                                            d-none
                                        "
                                    >

                                <?php endif; ?>


                                <div
                                    id="profilePlaceholder"

                                    class="
                                        <?= $profileImageExists
                                            ? 'd-none'
                                            : 'd-flex'
                                        ?>
                                        rounded-circle
                                        bg-warning-subtle
                                        text-warning-emphasis
                                        align-items-center
                                        justify-content-center
                                        flex-shrink-0
                                    "

                                    style="
                                        width:96px;
                                        height:96px;
                                    "
                                >

                                    <i
                                        class="
                                            fa-solid
                                            fa-user
                                            fa-2x
                                        "
                                    ></i>

                                </div>


                                <div class="flex-grow-1">

                                    <div
                                        class="
                                            fw-bold
                                            mb-1
                                        "
                                    >

                                        Profile Photo

                                    </div>


                                    <p
                                        class="
                                            small
                                            text-body-secondary
                                            mb-3
                                        "
                                    >

                                        JPG, PNG or WEBP.
                                        Maximum file size: 2 MB.

                                    </p>


                                    <input
                                        type="file"

                                        class="form-control"

                                        id="profileImage"

                                        name="profile_image"

                                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                    >

                                </div>

                            </div>


                            <!-- NAME + EMAIL -->

                            <div class="row g-4">

                                <div class="col-md-6">

                                    <label
                                        for="settingsName"

                                        class="
                                            form-label
                                            fw-semibold
                                        "
                                    >

                                        Full Name

                                    </label>


                                    <div class="input-group">

                                        <span
                                            class="
                                                input-group-text
                                                bg-body-tertiary
                                            "
                                        >

                                            <i
                                                class="
                                                    fa-regular
                                                    fa-user
                                                    text-warning
                                                "
                                            ></i>

                                        </span>


                                        <input
                                            type="text"

                                            class="form-control"

                                            id="settingsName"

                                            name="name"

                                            value="<?= settingsEscape(
                                                $customer[
                                                    'name'
                                                ]
                                            ) ?>"

                                            minlength="2"

                                            maxlength="100"

                                            autocomplete="name"

                                            required
                                        >

                                    </div>

                                </div>


                                <div class="col-md-6">

                                    <label
                                        for="settingsEmail"

                                        class="
                                            form-label
                                            fw-semibold
                                        "
                                    >

                                        Email Address

                                    </label>


                                    <div class="input-group">

                                        <span
                                            class="
                                                input-group-text
                                                bg-body-tertiary
                                            "
                                        >

                                            <i
                                                class="
                                                    fa-regular
                                                    fa-envelope
                                                    text-warning
                                                "
                                            ></i>

                                        </span>


                                        <input
                                            type="email"

                                            class="form-control"

                                            id="settingsEmail"

                                            name="email"

                                            value="<?= settingsEscape(
                                                $customer[
                                                    'email'
                                                ]
                                            ) ?>"

                                            maxlength="255"

                                            autocomplete="email"

                                            required
                                        >

                                    </div>

                                </div>

                            </div>

                        </div>


                        <div
                            class="
                                card-footer
                                bg-body-tertiary
                                border-top
                                border-secondary-subtle
                                p-4
                            "
                        >

                            <div
                                class="
                                    d-flex
                                    justify-content-end
                                "
                            >

                                <button
                                    type="submit"

                                    id="savePersonalButton"

                                    class="
                                        btn
                                        btn-warning
                                        rounded-pill
                                        px-4
                                        fw-bold
                                    "
                                >

                                    <i
                                        class="
                                            fa-solid
                                            fa-check
                                            me-2
                                        "
                                    ></i>

                                    Save Changes

                                </button>

                            </div>

                        </div>

                    </form>


                    <!-- REMOVE PHOTO -->

                    <?php if (
                        !$isDefaultProfileImage
                    ): ?>

                        <div
                            class="
                                border-top
                                border-secondary-subtle
                                p-4
                            "
                        >

                            <div
                                class="
                                    d-flex
                                    flex-column
                                    flex-md-row
                                    justify-content-between
                                    align-items-md-center
                                    gap-3
                                "
                            >

                                <div>

                                    <div
                                        class="
                                            fw-semibold
                                        "
                                    >

                                        Remove profile photo

                                    </div>


                                    <div
                                        class="
                                            small
                                            text-body-secondary
                                        "
                                    >

                                        Your account will use
                                        the default profile picture.

                                    </div>

                                </div>


                                <form
                                    method="POST"

                                    action="settings.php#personal"

                                    id="removePhotoForm"
                                >

                                    <input
                                        type="hidden"

                                        name="csrf_token"

                                        value="<?= settingsEscape(
                                            $_SESSION[
                                                'settings_csrf_token'
                                            ]
                                        ) ?>"
                                    >


                                    <input
                                        type="hidden"

                                        name="action"

                                        value="remove_photo"
                                    >


                                    <button
                                        type="submit"

                                        id="removePhotoButton"

                                        class="
                                            btn
                                            btn-outline-danger
                                            rounded-pill
                                            px-4
                                        "
                                    >

                                        <i
                                            class="
                                                fa-regular
                                                fa-trash-can
                                                me-2
                                            "
                                        ></i>

                                        Remove Photo

                                    </button>

                                </form>

                            </div>

                        </div>

                    <?php endif; ?>

                </section>


                <!-- =================================================
                     PASSWORD & SECURITY
                ================================================== -->

                <section
                    id="security"

                    class="
                        card
                        border
                        border-secondary-subtle
                        rounded-4
                        shadow-sm
                        overflow-hidden
                        mb-4
                        settings-section
                    "
                >

                    <div
                        class="
                            card-header
                            bg-body
                            border-bottom
                            border-secondary-subtle
                            p-4
                        "
                    >

                        <div
                            class="
                                d-flex
                                align-items-center
                                gap-3
                            "
                        >

                            <span
                                class="
                                    bg-warning-subtle
                                    text-warning-emphasis
                                    rounded-circle
                                    d-inline-flex
                                    align-items-center
                                    justify-content-center
                                    flex-shrink-0
                                "

                                style="
                                    width:48px;
                                    height:48px;
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-shield-halved
                                    "
                                ></i>

                            </span>


                            <div>

                                <h2
                                    class="
                                        h5
                                        fw-bold
                                        mb-1
                                    "
                                >

                                    Password & Security

                                </h2>


                                <p
                                    class="
                                        small
                                        text-body-secondary
                                        mb-0
                                    "
                                >

                                    Update your password
                                    and protect your account.

                                </p>

                            </div>

                        </div>

                    </div>


                    <form
                        method="POST"

                        action="settings.php#security"

                        id="changePasswordForm"

                        novalidate
                    >

                        <input
                            type="hidden"

                            name="csrf_token"

                            value="<?= settingsEscape(
                                $_SESSION[
                                    'settings_csrf_token'
                                ]
                            ) ?>"
                        >


                        <input
                            type="hidden"

                            name="action"

                            value="change_password"
                        >


                        <div class="card-body p-4">


                            <div class="mb-4">

                                <label
                                    for="currentPassword"

                                    class="
                                        form-label
                                        fw-semibold
                                    "
                                >

                                    Current Password

                                </label>


                                <div class="input-group">

                                    <span
                                        class="
                                            input-group-text
                                            bg-body-tertiary
                                        "
                                    >

                                        <i
                                            class="
                                                fa-solid
                                                fa-lock
                                                text-warning
                                            "
                                        ></i>

                                    </span>


                                    <input
                                        type="password"

                                        class="form-control"

                                        id="currentPassword"

                                        name="current_password"

                                        autocomplete="current-password"

                                        placeholder="Enter your current password"

                                        required
                                    >


                                    <button
                                        type="button"

                                        class="
                                            btn
                                            btn-outline-secondary
                                            password-toggle
                                        "

                                        data-password-target="currentPassword"

                                        aria-label="Show password"
                                    >

                                        <i
                                            class="
                                                fa-regular
                                                fa-eye
                                            "
                                        ></i>

                                    </button>

                                </div>

                            </div>


                            <div class="row g-4">


                                <div class="col-md-6">

                                    <label
                                        for="newPassword"

                                        class="
                                            form-label
                                            fw-semibold
                                        "
                                    >

                                        New Password

                                    </label>


                                    <div class="input-group">

                                        <span
                                            class="
                                                input-group-text
                                                bg-body-tertiary
                                            "
                                        >

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-key
                                                    text-warning
                                                "
                                            ></i>

                                        </span>


                                        <input
                                            type="password"

                                            class="form-control"

                                            id="newPassword"

                                            name="new_password"

                                            minlength="8"

                                            maxlength="255"

                                            autocomplete="new-password"

                                            placeholder="Create new password"

                                            required
                                        >


                                        <button
                                            type="button"

                                            class="
                                                btn
                                                btn-outline-secondary
                                                password-toggle
                                            "

                                            data-password-target="newPassword"

                                            aria-label="Show password"
                                        >

                                            <i
                                                class="
                                                    fa-regular
                                                    fa-eye
                                                "
                                            ></i>

                                        </button>

                                    </div>

                                </div>


                                <div class="col-md-6">

                                    <label
                                        for="confirmPassword"

                                        class="
                                            form-label
                                            fw-semibold
                                        "
                                    >

                                        Confirm New Password

                                    </label>


                                    <div class="input-group">

                                        <span
                                            class="
                                                input-group-text
                                                bg-body-tertiary
                                            "
                                        >

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-check
                                                    text-warning
                                                "
                                            ></i>

                                        </span>


                                        <input
                                            type="password"

                                            class="form-control"

                                            id="confirmPassword"

                                            name="confirm_password"

                                            minlength="8"

                                            maxlength="255"

                                            autocomplete="new-password"

                                            placeholder="Confirm new password"

                                            required
                                        >


                                        <button
                                            type="button"

                                            class="
                                                btn
                                                btn-outline-secondary
                                                password-toggle
                                            "

                                            data-password-target="confirmPassword"

                                            aria-label="Show password"
                                        >

                                            <i
                                                class="
                                                    fa-regular
                                                    fa-eye
                                                "
                                            ></i>

                                        </button>

                                    </div>


                                    <div
                                        id="passwordMatchMessage"

                                        class="
                                            small
                                            mt-2
                                            d-none
                                        "
                                    ></div>

                                </div>

                            </div>


                            <!-- PASSWORD RULES -->

                            <div
                                class="
                                    bg-body-tertiary
                                    border
                                    border-secondary-subtle
                                    rounded-4
                                    p-3
                                    mt-4
                                "
                            >

                                <div
                                    class="
                                        small
                                        fw-bold
                                        mb-3
                                    "
                                >

                                    Password requirements

                                </div>


                                <div
                                    class="
                                        row
                                        g-2
                                        small
                                    "
                                >

                                    <div class="col-sm-6">

                                        <div
                                            id="ruleLength"

                                            class="
                                                text-body-secondary
                                            "
                                        >

                                            <i
                                                class="
                                                    fa-regular
                                                    fa-circle
                                                    me-2
                                                "
                                            ></i>

                                            At least 8 characters

                                        </div>

                                    </div>


                                    <div class="col-sm-6">

                                        <div
                                            id="ruleUpper"

                                            class="
                                                text-body-secondary
                                            "
                                        >

                                            <i
                                                class="
                                                    fa-regular
                                                    fa-circle
                                                    me-2
                                                "
                                            ></i>

                                            Uppercase letter

                                        </div>

                                    </div>


                                    <div class="col-sm-6">

                                        <div
                                            id="ruleLower"

                                            class="
                                                text-body-secondary
                                            "
                                        >

                                            <i
                                                class="
                                                    fa-regular
                                                    fa-circle
                                                    me-2
                                                "
                                            ></i>

                                            Lowercase letter

                                        </div>

                                    </div>


                                    <div class="col-sm-6">

                                        <div
                                            id="ruleNumber"

                                            class="
                                                text-body-secondary
                                            "
                                        >

                                            <i
                                                class="
                                                    fa-regular
                                                    fa-circle
                                                    me-2
                                                "
                                            ></i>

                                            Number

                                        </div>

                                    </div>


                                    <div class="col-sm-6">

                                        <div
                                            id="ruleSpecial"

                                            class="
                                                text-body-secondary
                                            "
                                        >

                                            <i
                                                class="
                                                    fa-regular
                                                    fa-circle
                                                    me-2
                                                "
                                            ></i>

                                            Special character

                                        </div>

                                    </div>

                                </div>

                            </div>

                        </div>


                        <div
                            class="
                                card-footer
                                bg-body-tertiary
                                border-top
                                border-secondary-subtle
                                p-4
                            "
                        >

                            <div
                                class="
                                    d-flex
                                    justify-content-end
                                "
                            >

                                <button
                                    type="submit"

                                    id="changePasswordButton"

                                    class="
                                        btn
                                        btn-warning
                                        rounded-pill
                                        px-4
                                        fw-bold
                                    "
                                >

                                    <i
                                        class="
                                            fa-solid
                                            fa-key
                                            me-2
                                        "
                                    ></i>

                                    Update Password

                                </button>

                            </div>

                        </div>

                    </form>

                </section>


                <!-- =================================================
                     PREFERENCES
                ================================================== -->

                <section
                    id="preferences"

                    class="
                        card
                        border
                        border-secondary-subtle
                        rounded-4
                        shadow-sm
                        overflow-hidden
                        mb-4
                        settings-section
                    "
                >

                    <div
                        class="
                            card-header
                            bg-body
                            border-bottom
                            border-secondary-subtle
                            p-4
                        "
                    >

                        <div
                            class="
                                d-flex
                                align-items-center
                                gap-3
                            "
                        >

                            <span
                                class="
                                    bg-warning-subtle
                                    text-warning-emphasis
                                    rounded-circle
                                    d-inline-flex
                                    align-items-center
                                    justify-content-center
                                    flex-shrink-0
                                "

                                style="
                                    width:48px;
                                    height:48px;
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-sliders
                                    "
                                ></i>

                            </span>


                            <div>

                                <h2
                                    class="
                                        h5
                                        fw-bold
                                        mb-1
                                    "
                                >

                                    Preferences

                                </h2>


                                <p
                                    class="
                                        small
                                        text-body-secondary
                                        mb-0
                                    "
                                >

                                    Personalize your
                                    CineBook experience.

                                </p>

                            </div>

                        </div>

                    </div>


                    <form
                        method="POST"

                        action="settings.php#preferences"

                        id="preferencesForm"
                    >

                        <input
                            type="hidden"

                            name="csrf_token"

                            value="<?= settingsEscape(
                                $_SESSION[
                                    'settings_csrf_token'
                                ]
                            ) ?>"
                        >


                        <input
                            type="hidden"

                            name="action"

                            value="save_preferences"
                        >


                        <div class="card-body p-4">


                            <?php if (
                                !$settingsAvailable
                            ): ?>

                                <div
                                    class="
                                        alert
                                        alert-warning
                                        rounded-3
                                    "
                                >

                                    <i
                                        class="
                                            fa-solid
                                            fa-database
                                            me-2
                                        "
                                    ></i>

                                    Preferences require the

                                    <strong>
                                        customer_settings
                                    </strong>

                                    table.

                                </div>

                            <?php endif; ?>


                            <!-- =====================================
                                 APPEARANCE
                            ====================================== -->

                            <div
                                class="
                                    pb-4
                                    mb-4
                                    border-bottom
                                    border-secondary-subtle
                                "
                            >

                                <h3
                                    class="
                                        h6
                                        fw-bold
                                        mb-1
                                    "
                                >

                                    Appearance

                                </h3>


                                <p
                                    class="
                                        small
                                        text-body-secondary
                                        mb-3
                                    "
                                >

                                    Choose how CineBook
                                    looks on your device.

                                </p>


                                <?php

                                $themeOptions = [

                                    'system' => [
                                        'fa-laptop',
                                        'System Default',
                                        'Match your device'
                                    ],

                                    'light' => [
                                        'fa-sun',
                                        'Light Mode',
                                        'Always use light'
                                    ],

                                    'dark' => [
                                        'fa-moon',
                                        'Dark Mode',
                                        'Always use dark'
                                    ]

                                ];

                                ?>


                                <div class="row g-3">

                                    <?php foreach (
                                        $themeOptions
                                        as
                                        $themeValue
                                        =>
                                        $themeInfo
                                    ): ?>

                                        <div class="col-md-4">

                                            <input
                                                type="radio"

                                                class="
                                                    btn-check
                                                    theme-option
                                                "

                                                name="theme"

                                                id="theme_<?= settingsEscape(
                                                    $themeValue
                                                ) ?>"

                                                value="<?= settingsEscape(
                                                    $themeValue
                                                ) ?>"

                                                <?= $settings[
                                                    'theme'
                                                ]
                                                ===
                                                $themeValue
                                                    ? 'checked'
                                                    : ''
                                                ?>

                                                <?= !$settingsAvailable
                                                    ? 'disabled'
                                                    : ''
                                                ?>
                                            >


                                            <label
                                                for="theme_<?= settingsEscape(
                                                    $themeValue
                                                ) ?>"

                                                class="
                                                    btn
                                                    btn-outline-secondary
                                                    rounded-4
                                                    text-start
                                                    w-100
                                                    h-100
                                                    p-3
                                                "
                                            >

                                                <i
                                                    class="
                                                        fa-solid
                                                        <?= settingsEscape(
                                                            $themeInfo[0]
                                                        ) ?>
                                                        text-warning
                                                        fs-4
                                                        d-block
                                                        mb-3
                                                    "
                                                ></i>


                                                <span
                                                    class="
                                                        fw-bold
                                                        d-block
                                                    "
                                                >

                                                    <?= settingsEscape(
                                                        $themeInfo[1]
                                                    ) ?>

                                                </span>


                                                <small
                                                    class="
                                                        text-body-secondary
                                                    "
                                                >

                                                    <?= settingsEscape(
                                                        $themeInfo[2]
                                                    ) ?>

                                                </small>

                                            </label>

                                        </div>

                                    <?php endforeach; ?>

                                </div>

                            </div>


                            <!-- =====================================
                                 LANGUAGE
                            ====================================== -->

                            <div
                                class="
                                    pb-4
                                    mb-4
                                    border-bottom
                                    border-secondary-subtle
                                "
                            >

                                <h3
                                    class="
                                        h6
                                        fw-bold
                                        mb-1
                                    "
                                >

                                    Language

                                </h3>


                                <p
                                    class="
                                        small
                                        text-body-secondary
                                        mb-3
                                    "
                                >

                                    Language used throughout
                                    CineBook.

                                </p>


                                <div
                                    class="
                                        d-flex
                                        justify-content-between
                                        align-items-center
                                        gap-3
                                        border
                                        border-secondary-subtle
                                        rounded-4
                                        p-3
                                        mb-2
                                    "
                                >

                                    <div
                                        class="
                                            d-flex
                                            align-items-center
                                            gap-3
                                        "
                                    >

                                        <span
                                            class="
                                                bg-body-tertiary
                                                rounded-circle
                                                d-inline-flex
                                                align-items-center
                                                justify-content-center
                                                flex-shrink-0
                                            "

                                            style="
                                                width:42px;
                                                height:42px;
                                            "
                                        >

                                            <i
                                                class="
                                                    fa-solid
                                                    fa-language
                                                    text-warning
                                                "
                                            ></i>

                                        </span>


                                        <div>

                                            <div
                                                class="
                                                    fw-semibold
                                                "
                                            >

                                                English

                                            </div>


                                            <div
                                                class="
                                                    small
                                                    text-body-secondary
                                                "
                                            >

                                                Current language

                                            </div>

                                        </div>

                                    </div>


                                    <span
                                        class="
                                            badge
                                            bg-success-subtle
                                            text-success-emphasis
                                            rounded-pill
                                        "
                                    >

                                        Current

                                    </span>

                                </div>


                                <div
                                    class="
                                        d-flex
                                        justify-content-between
                                        align-items-center
                                        gap-3
                                        border
                                        border-secondary-subtle
                                        rounded-4
                                        p-3
                                    "
                                >

                                    <div>

                                        <div
                                            class="
                                                fw-semibold
                                            "
                                        >

                                            Other Languages

                                        </div>


                                        <div
                                            class="
                                                small
                                                text-body-secondary
                                            "
                                        >

                                            More languages will
                                            be available in the future.

                                        </div>

                                    </div>


                                    <span
                                        class="
                                            badge
                                            bg-body-tertiary
                                            text-body-secondary
                                            border
                                            rounded-pill
                                        "
                                    >

                                        Coming Soon

                                    </span>

                                </div>

                            </div>


                            <!-- =====================================
                                 NOTIFICATIONS
                            ====================================== -->

                            <div>

                                <h3
                                    class="
                                        h6
                                        fw-bold
                                        mb-1
                                    "
                                >

                                    Notifications

                                </h3>


                                <p
                                    class="
                                        small
                                        text-body-secondary
                                        mb-3
                                    "
                                >

                                    Choose which updates
                                    you want to receive.

                                </p>


                                <?php

                                $notificationOptions = [

                                    'booking_notifications' => [
                                        'fa-ticket',
                                        'Booking Confirmations',
                                        'Receive updates when a booking is confirmed.'
                                    ],

                                    'showtime_notifications' => [
                                        'fa-clock',
                                        'Showtime Updates',
                                        'Receive showtime details when a booking is confirmed.'
                                    ],

                                    'payment_notifications' => [
                                        'fa-credit-card',
                                        'Payment Updates',
                                        'Receive payment and transaction updates.'
                                    ]

                                ];

                                ?>


                                <?php foreach (
                                    $notificationOptions
                                    as
                                    $notificationKey
                                    =>
                                    $notification
                                ): ?>

                                    <div
                                        class="
                                            d-flex
                                            justify-content-between
                                            align-items-center
                                            gap-3
                                            py-3
                                            border-bottom
                                            border-secondary-subtle
                                        "
                                    >

                                        <div
                                            class="
                                                d-flex
                                                align-items-start
                                                gap-3
                                            "
                                        >

                                            <span
                                                class="
                                                    bg-body-tertiary
                                                    rounded-circle
                                                    d-inline-flex
                                                    align-items-center
                                                    justify-content-center
                                                    flex-shrink-0
                                                "

                                                style="
                                                    width:42px;
                                                    height:42px;
                                                "
                                            >

                                                <i
                                                    class="
                                                        fa-solid
                                                        <?= settingsEscape(
                                                            $notification[0]
                                                        ) ?>
                                                        text-warning
                                                    "
                                                ></i>

                                            </span>


                                            <div>

                                                <label
                                                    for="<?= settingsEscape(
                                                        $notificationKey
                                                    ) ?>"

                                                    class="
                                                        fw-semibold
                                                    "
                                                >

                                                    <?= settingsEscape(
                                                        $notification[1]
                                                    ) ?>

                                                </label>


                                                <div
                                                    class="
                                                        small
                                                        text-body-secondary
                                                    "
                                                >

                                                    <?= settingsEscape(
                                                        $notification[2]
                                                    ) ?>

                                                </div>

                                            </div>

                                        </div>


                                        <div
                                            class="
                                                form-check
                                                form-switch
                                                m-0
                                            "
                                        >

                                            <input
                                                type="checkbox"

                                                role="switch"

                                                class="
                                                    form-check-input
                                                    notification-switch
                                                "

                                                id="<?= settingsEscape(
                                                    $notificationKey
                                                ) ?>"

                                                name="<?= settingsEscape(
                                                    $notificationKey
                                                ) ?>"

                                                <?= (int)
                                                    $settings[
                                                        $notificationKey
                                                    ]
                                                    ===
                                                    1
                                                        ? 'checked'
                                                        : ''
                                                ?>

                                                <?= !$settingsAvailable
                                                    ? 'disabled'
                                                    : ''
                                                ?>
                                            >

                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        </div>


                        <div
                            class="
                                card-footer
                                bg-body-tertiary
                                border-top
                                border-secondary-subtle
                                p-4
                            "
                        >

                            <div
                                class="
                                    d-flex
                                    justify-content-end
                                "
                            >

                                <button
                                    type="submit"

                                    id="savePreferencesButton"

                                    class="
                                        btn
                                        btn-warning
                                        rounded-pill
                                        px-4
                                        fw-bold
                                    "

                                    <?= !$settingsAvailable
                                        ? 'disabled'
                                        : ''
                                    ?>
                                >

                                    <i
                                        class="
                                            fa-solid
                                            fa-check
                                            me-2
                                        "
                                    ></i>

                                    Save Preferences

                                </button>

                            </div>

                        </div>

                    </form>

                </section>


                <!-- =================================================
                     ACCOUNT
                ================================================== -->

                <section
                    id="account"

                    class="
                        card
                        border
                        border-secondary-subtle
                        rounded-4
                        shadow-sm
                        overflow-hidden
                        settings-section
                    "
                >

                    <div
                        class="
                            card-header
                            bg-body
                            border-bottom
                            border-secondary-subtle
                            p-4
                        "
                    >

                        <div
                            class="
                                d-flex
                                align-items-center
                                gap-3
                            "
                        >

                            <span
                                class="
                                    bg-warning-subtle
                                    text-warning-emphasis
                                    rounded-circle
                                    d-inline-flex
                                    align-items-center
                                    justify-content-center
                                    flex-shrink-0
                                "

                                style="
                                    width:48px;
                                    height:48px;
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-user-gear
                                    "
                                ></i>

                            </span>


                            <div>

                                <h2
                                    class="
                                        h5
                                        fw-bold
                                        mb-1
                                    "
                                >

                                    Account

                                </h2>


                                <p
                                    class="
                                        small
                                        text-body-secondary
                                        mb-0
                                    "
                                >

                                    Manage your current
                                    session and account access.

                                </p>

                            </div>

                        </div>

                    </div>


                    <div class="card-body p-4">


                        <!-- SIGN OUT -->

                        <div
                            class="
                                d-flex
                                flex-column
                                flex-md-row
                                justify-content-between
                                align-items-md-center
                                gap-3
                                pb-4
                            "
                        >

                            <div>

                                <div
                                    class="
                                        fw-semibold
                                    "
                                >

                                    Sign Out

                                </div>


                                <div
                                    class="
                                        small
                                        text-body-secondary
                                    "
                                >

                                    Sign out of your
                                    CineBook account on this browser.

                                </div>

                            </div>


                            <a
                                href="logout.php"

                                class="
                                    btn
                                    btn-outline-secondary
                                    rounded-pill
                                    px-4
                                    fw-semibold
                                "
                            >

                                <i
                                    class="
                                        fa-solid
                                        fa-right-from-bracket
                                        me-2
                                    "
                                ></i>

                                Sign Out

                            </a>

                        </div>


                        <hr
                            class="
                                border-secondary-subtle
                                my-0
                                mb-4
                            "
                        >


                        <!-- DELETE -->

                        <div
                            class="
                                bg-danger-subtle
                                border
                                border-danger-subtle
                                rounded-4
                                p-4
                            "
                        >

                            <div
                                class="
                                    d-flex
                                    flex-column
                                    flex-md-row
                                    justify-content-between
                                    align-items-md-center
                                    gap-4
                                "
                            >

                                <div>

                                    <div
                                        class="
                                            text-danger
                                            fw-bold
                                            small
                                            text-uppercase
                                            mb-1
                                        "
                                    >

                                        Danger Zone

                                    </div>


                                    <h3
                                        class="
                                            h6
                                            fw-bold
                                            mb-1
                                        "
                                    >

                                        Delete Account

                                    </h3>


                                    <p
                                        class="
                                            small
                                            text-body-secondary
                                            mb-0
                                        "
                                    >

                                        Permanently delete your
                                        CineBook account and booking
                                        history. This cannot be undone.

                                    </p>

                                </div>


                                <button
                                    type="button"

                                    class="
                                        btn
                                        btn-danger
                                        rounded-pill
                                        px-4
                                        fw-semibold
                                        flex-shrink-0
                                    "

                                    data-bs-toggle="modal"

                                    data-bs-target="#deleteAccountModal"
                                >

                                    <i
                                        class="
                                            fa-regular
                                            fa-trash-can
                                            me-2
                                        "
                                    ></i>

                                    Delete Account

                                </button>

                            </div>

                        </div>

                    </div>

                </section>

            </div>

        </div>

    </div>

</main>


<!-- =========================================================
     DELETE ACCOUNT MODAL
========================================================= -->

<div
    class="
        modal
        fade
    "

    id="deleteAccountModal"

    tabindex="-1"

    aria-labelledby="deleteAccountModalLabel"

    aria-hidden="true"
>

    <div
        class="
            modal-dialog
            modal-dialog-centered
        "
    >

        <div
            class="
                modal-content
                border
                border-secondary-subtle
                rounded-4
                shadow-lg
            "
        >

            <div
                class="
                    modal-header
                    border-bottom
                    border-secondary-subtle
                    p-4
                "
            >

                <div>

                    <div
                        class="
                            text-danger
                            fw-bold
                            small
                            text-uppercase
                            mb-1
                        "
                    >

                        Permanent Action

                    </div>


                    <h2
                        class="
                            modal-title
                            h5
                            fw-bold
                        "

                        id="deleteAccountModalLabel"
                    >

                        Delete your account?

                    </h2>

                </div>


                <button
                    type="button"

                    class="btn-close"

                    data-bs-dismiss="modal"

                    aria-label="Close"
                ></button>

            </div>


            <form
                method="POST"

                action="settings.php#account"

                id="deleteAccountForm"

                novalidate
            >

                <input
                    type="hidden"

                    name="csrf_token"

                    value="<?= settingsEscape(
                        $_SESSION[
                            'settings_csrf_token'
                        ]
                    ) ?>"
                >


                <input
                    type="hidden"

                    name="action"

                    value="delete_account"
                >


                <div class="modal-body p-4">

                    <div
                        class="
                            alert
                            alert-danger
                            rounded-3
                        "
                    >

                        <i
                            class="
                                fa-solid
                                fa-triangle-exclamation
                                me-2
                            "
                        ></i>

                        <strong>
                            This cannot be undone.
                        </strong>

                        Your account and booking history
                        will be permanently deleted.

                    </div>


                    <div class="mb-3">

                        <label
                            for="deletePassword"

                            class="
                                form-label
                                fw-semibold
                            "
                        >

                            Current Password

                        </label>


                        <div class="input-group">

                            <input
                                type="password"

                                class="form-control"

                                id="deletePassword"

                                name="delete_password"

                                autocomplete="current-password"

                                placeholder="Enter your current password"

                                required
                            >


                            <button
                                type="button"

                                class="
                                    btn
                                    btn-outline-secondary
                                    password-toggle
                                "

                                data-password-target="deletePassword"

                                aria-label="Show password"
                            >

                                <i
                                    class="
                                        fa-regular
                                        fa-eye
                                    "
                                ></i>

                            </button>

                        </div>

                    </div>


                    <div>

                        <label
                            for="deleteConfirmation"

                            class="
                                form-label
                                fw-semibold
                            "
                        >

                            Type
                            <strong>DELETE</strong>
                            to confirm

                        </label>


                        <input
                            type="text"

                            class="form-control"

                            id="deleteConfirmation"

                            name="delete_confirmation"

                            autocomplete="off"

                            placeholder="DELETE"

                            required
                        >

                    </div>

                </div>


                <div
                    class="
                        modal-footer
                        border-top
                        border-secondary-subtle
                        p-4
                    "
                >

                    <button
                        type="button"

                        class="
                            btn
                            btn-outline-secondary
                            rounded-pill
                            px-4
                        "

                        data-bs-dismiss="modal"
                    >

                        Cancel

                    </button>


                    <button
                        type="submit"

                        id="deleteAccountButton"

                        class="
                            btn
                            btn-danger
                            rounded-pill
                            px-4
                            fw-bold
                        "

                        disabled
                    >

                        <i
                            class="
                                fa-regular
                                fa-trash-can
                                me-2
                            "
                        ></i>

                        Delete My Account

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<?php

/* =========================================================
   SETTINGS JS
========================================================= */

$settingsJsVersion =
    is_file(
        __DIR__
        .
        '/js/settings.js'
    )
        ?
        (int)
        filemtime(
            __DIR__
            .
            '/js/settings.js'
        )
        :
        time();

?>


<script
    src="js/settings.js?v=<?= $settingsJsVersion ?>"
></script>


<?php

include 'includes/footer.php';

?>