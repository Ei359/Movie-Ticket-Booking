'use strict';


document.addEventListener(
    'DOMContentLoaded',
    function () {

        if (
            typeof loginSuccess ===
                'undefined'
            ||
            !loginSuccess
        ) {

            return;
        }


        let shown =
            false;


        function showLoginWelcome() {

            if (shown) {
                return;
            }


            shown =
                true;


            const message =
                String(
                    loginSuccess
                );


            if (
                typeof Swal ===
                    'undefined'
                ||
                typeof Swal.fire !==
                    'function'
            ) {

                console.log(
                    message
                );


                return;
            }


            Swal.fire({

                icon:
                    'success',

                title:
                    'Welcome Back!',

                text:
                    message,

                confirmButtonText:
                    'Continue',

                timer:
                    3000,

                timerProgressBar:
                    true,

                allowOutsideClick:
                    true,

                allowEscapeKey:
                    true

            });

        }


        /* =====================================================
           COOKIE ALREADY SAVED
        ====================================================== */

        let cookieAlreadySaved =
            false;


        try {

            cookieAlreadySaved =
                Boolean(
                    localStorage.getItem(
                        'cinebook_cookie_consent_v1'
                    )
                );


        } catch (error) {

            cookieAlreadySaved =
                false;
        }


        if (
            cookieAlreadySaved
        ) {

            window.setTimeout(
                showLoginWelcome,
                700
            );


            return;
        }


        /* =====================================================
           FIRST VISIT

           Wait for cookie choice first.
        ====================================================== */

        window.addEventListener(
            'cinebook:cookie-ready',
            function () {

                window.setTimeout(
                    showLoginWelcome,
                    500
                );

            },
            {
                once:
                    true
            }
        );

    }
);