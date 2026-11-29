'use strict';


document.addEventListener(
    'DOMContentLoaded',
    function () {

        if (
            typeof newsletterFlash ===
                'undefined'
            ||
            !newsletterFlash
            ||
            !newsletterFlash.message
        ) {

            return;
        }


        let shown =
            false;


        function showNewsletterAlert() {

            if (shown) {
                return;
            }


            shown =
                true;


            const type =
                String(
                    newsletterFlash.type
                    ||
                    ''
                ).toLowerCase();


            const message =
                String(
                    newsletterFlash.message
                );


            if (
                typeof Swal ===
                    'undefined'
                ||
                typeof Swal.fire !==
                    'function'
            ) {

                alert(
                    message
                );


                return;
            }


            let icon =
                'info';


            let title =
                'CineBook';


            if (
                type ===
                'success'
            ) {

                icon =
                    'success';


                title =
                    'Subscribed!';


            } else if (
                type ===
                'error'
            ) {

                icon =
                    'error';


                title =
                    'Something went wrong';


            } else {

                icon =
                    'info';


                title =
                    'Subscription Update';
            }


            Swal.fire({

                icon:
                    icon,

                title:
                    title,

                text:
                    message,

                confirmButtonText:
                    'OK',

                allowOutsideClick:
                    true,

                allowEscapeKey:
                    true

            });

        }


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

        }


        if (
            cookieAlreadySaved
        ) {

            /*
             * Login popup may appear first,
             * so delay newsletter slightly more.
             */

            window.setTimeout(
                showNewsletterAlert,
                3400
            );


            return;
        }


        window.addEventListener(
            'cinebook:cookie-ready',
            function () {

                window.setTimeout(
                    showNewsletterAlert,
                    3400
                );

            },
            {
                once:
                    true
            }
        );

    }
);