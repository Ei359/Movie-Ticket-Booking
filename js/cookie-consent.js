'use strict';


document.addEventListener(
    'DOMContentLoaded',
    function () {

        /* =====================================================
           SETTINGS
        ====================================================== */

        const STORAGE_KEY =
            'cinebook_cookie_consent_v2';


        const TOKEN_KEY =
            'cinebook_visitor_token_v1';


        /*
         * Initial banner delay:
         * 1 second after page loads.
         */

        const FIRST_SHOW_DELAY =
            1000;


        /*
         * DEMO:
         * Re-show after 3 minutes.
         *
         * 3 * 60 * 1000 = 180000 ms
         */

        const CONSENT_DURATION =
            3
            *
            60
            *
            1000;


        /*
         * Production example:
         *
         * const CONSENT_DURATION =
         *     30 * 24 * 60 * 60 * 1000;
         *
         * = 30 days
         */


        const banner =
            document.getElementById(
                'cookieConsentBanner'
            );


        const essentialButton =
            document.getElementById(
                'cookieEssentialButton'
            );


        const acceptAllButton =
            document.getElementById(
                'cookieAcceptAllButton'
            );


        if (!banner) {
            return;
        }


        let expiryTimer =
            null;


        let opening =
            false;


        /* =====================================================
           CREATE TOKEN
        ====================================================== */

        function createToken() {

            if (
                window.crypto
                &&
                typeof
                window.crypto.randomUUID ===
                    'function'
            ) {

                return window.crypto
                    .randomUUID();
            }


            return (
                Date.now()
                    .toString(36)
                +
                '-'
                +
                Math.random()
                    .toString(36)
                    .substring(2)
                +
                Math.random()
                    .toString(36)
                    .substring(2)
            );

        }


        /* =====================================================
           VISITOR TOKEN
        ====================================================== */

        function getVisitorToken() {

            let token =
                null;


            try {

                token =
                    localStorage.getItem(
                        TOKEN_KEY
                    );


            } catch (error) {

                token =
                    null;
            }


            if (!token) {

                token =
                    createToken();


                try {

                    localStorage.setItem(
                        TOKEN_KEY,
                        token
                    );


                } catch (error) {

                }
            }


            return token;

        }


        /* =====================================================
           GET LOCAL CONSENT
        ====================================================== */

        function getConsent() {

            try {

                const raw =
                    localStorage.getItem(
                        STORAGE_KEY
                    );


                if (!raw) {
                    return null;
                }


                const value =
                    JSON.parse(
                        raw
                    );


                if (
                    !value
                    ||
                    ![
                        'Essential',
                        'All'
                    ].includes(
                        value.choice
                    )
                    ||
                    !value.expiresAt
                ) {

                    return null;
                }


                return value;


            } catch (error) {

                return null;
            }

        }


        /* =====================================================
           REMOVE OLD CONSENT
        ====================================================== */

        function clearConsent() {

            try {

                localStorage.removeItem(
                    STORAGE_KEY
                );


            } catch (error) {

            }

        }


        /* =====================================================
           IS EXPIRED
        ====================================================== */

        function isExpired(
            consent
        ) {

            if (
                !consent
                ||
                !consent.expiresAt
            ) {

                return true;
            }


            return (
                Date.now()
                >=
                Number(
                    consent.expiresAt
                )
            );

        }


        /* =====================================================
           SAVE LOCAL
        ====================================================== */

        function saveLocal(
            choice
        ) {

            const now =
                Date.now();


            const consent = {

                choice:
                    choice,

                essential:
                    true,

                analytics:
                    choice ===
                    'All',

                marketing:
                    choice ===
                    'All',

                savedAt:
                    now,

                expiresAt:
                    now
                    +
                    CONSENT_DURATION

            };


            try {

                localStorage.setItem(
                    STORAGE_KEY,
                    JSON.stringify(
                        consent
                    )
                );


            } catch (error) {

            }


            return consent;

        }


        /* =====================================================
           SAVE DATABASE
        ====================================================== */

        async function saveDatabase(
            choice
        ) {

            try {

                const response =
                    await fetch(
                        'save_cookie_consent.php',
                        {

                            method:
                                'POST',

                            credentials:
                                'same-origin',

                            headers: {

                                'Content-Type':
                                    'application/json'

                            },

                            body:
                                JSON.stringify({

                                    visitor_token:
                                        getVisitorToken(),

                                    choice:
                                        choice

                                })

                        }
                    );


                if (!response.ok) {

                    return false;
                }


                const result =
                    await response.json();


                return Boolean(
                    result.success
                );


            } catch (error) {

                /*
                 * Local storage continues working
                 * even if database save fails.
                 */

                return false;
            }

        }


        /* =====================================================
           SHOW BANNER
        ====================================================== */

        function showBanner() {

            if (
                opening
                ||
                !banner.classList.contains(
                    'd-none'
                )
            ) {

                return;
            }


            opening =
                true;


            banner.classList.remove(
                'd-none'
            );


            banner.style.opacity =
                '0';


            banner.style.transform =
                'translateY(30px)';


            banner.style.transition =
                'opacity .3s ease, transform .3s ease';


            requestAnimationFrame(
                function () {

                    requestAnimationFrame(
                        function () {

                            banner.style.opacity =
                                '1';


                            banner.style.transform =
                                'translateY(0)';


                            opening =
                                false;

                        }
                    );

                }
            );

        }


        /* =====================================================
           HIDE BANNER
        ====================================================== */

        function hideBanner() {

            banner.style.opacity =
                '0';


            banner.style.transform =
                'translateY(30px)';


            setTimeout(
                function () {

                    banner.classList.add(
                        'd-none'
                    );

                },
                300
            );

        }


        /* =====================================================
           ENABLE BUTTONS
        ====================================================== */

        function enableButtons() {

            if (essentialButton) {

                essentialButton.disabled =
                    false;
            }


            if (acceptAllButton) {

                acceptAllButton.disabled =
                    false;
            }

        }


        /* =====================================================
           DISABLE BUTTONS
        ====================================================== */

        function disableButtons() {

            if (essentialButton) {

                essentialButton.disabled =
                    true;
            }


            if (acceptAllButton) {

                acceptAllButton.disabled =
                    true;
            }

        }


        /* =====================================================
           SCHEDULE RE-SHOW

           This makes banner return automatically
           after 3 minutes.
        ====================================================== */

        function scheduleExpiry(
            consent
        ) {

            if (
                expiryTimer !==
                null
            ) {

                clearTimeout(
                    expiryTimer
                );


                expiryTimer =
                    null;
            }


            const remaining =
                Math.max(
                    0,
                    Number(
                        consent.expiresAt
                    )
                    -
                    Date.now()
                );


            expiryTimer =
                setTimeout(
                    function () {

                        clearConsent();


                        enableButtons();


                        showBanner();


                        window.dispatchEvent(
                            new CustomEvent(
                                'cinebook:cookie-expired'
                            )
                        );

                    },
                    remaining
                );

        }


        /* =====================================================
           COMPLETE CHOICE
        ====================================================== */

        function choose(
            choice
        ) {

            if (
                ![
                    'Essential',
                    'All'
                ].includes(
                    choice
                )
            ) {

                return;
            }


            disableButtons();


            const consent =
                saveLocal(
                    choice
                );


            /*
             * Save DB without blocking UI.
             */

            saveDatabase(
                choice
            );


            hideBanner();


            scheduleExpiry(
                consent
            );


            window.dispatchEvent(
                new CustomEvent(
                    'cinebook:cookie-choice',
                    {
                        detail:
                            consent
                    }
                )
            );


            setTimeout(
                function () {

                    window.dispatchEvent(
                        new CustomEvent(
                            'cinebook:cookie-ready',
                            {
                                detail:
                                    consent
                            }
                        )
                    );

                },
                650
            );

        }


        /* =====================================================
           ESSENTIAL
        ====================================================== */

        if (essentialButton) {

            essentialButton.addEventListener(
                'click',
                function () {

                    choose(
                        'Essential'
                    );

                }
            );
        }


        /* =====================================================
           ACCEPT ALL
        ====================================================== */

        if (acceptAllButton) {

            acceptAllButton.addEventListener(
                'click',
                function () {

                    choose(
                        'All'
                    );

                }
            );
        }


        /* =====================================================
           INITIAL CHECK
        ====================================================== */

        const existing =
            getConsent();


        if (
            existing
            &&
            !isExpired(
                existing
            )
        ) {

            /*
             * User already chose.
             * Keep banner hidden.
             */

            scheduleExpiry(
                existing
            );


            setTimeout(
                function () {

                    window.dispatchEvent(
                        new CustomEvent(
                            'cinebook:cookie-ready',
                            {
                                detail:
                                    existing
                            }
                        )
                    );

                },
                400
            );


        } else {

            /*
             * Consent missing or expired.
             */

            clearConsent();


            setTimeout(
                showBanner,
                FIRST_SHOW_DELAY
            );
        }


        /* =====================================================
           OTHER TAB CHANGED LOCAL STORAGE
        ====================================================== */

        window.addEventListener(
            'storage',
            function (event) {

                if (
                    event.key !==
                    STORAGE_KEY
                ) {

                    return;
                }


                const consent =
                    getConsent();


                if (
                    consent
                    &&
                    !isExpired(
                        consent
                    )
                ) {

                    hideBanner();


                    scheduleExpiry(
                        consent
                    );


                } else {

                    clearConsent();


                    enableButtons();


                    showBanner();
                }

            }
        );


        /* =====================================================
           CLEANUP
        ====================================================== */

        window.addEventListener(
            'pagehide',
            function () {

                if (
                    expiryTimer !==
                    null
                ) {

                    clearTimeout(
                        expiryTimer
                    );
                }

            }
        );

    }
);