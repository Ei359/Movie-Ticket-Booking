'use strict';


document.addEventListener(
    'DOMContentLoaded',
    function () {

        const slider =
            document.getElementById(
                'featuredMovieScroll'
            );


        const previousButton =
            document.getElementById(
                'featuredPrev'
            );


        const nextButton =
            document.getElementById(
                'featuredNext'
            );


        if (!slider) {
            return;
        }


        /* =====================================================
           PREVENT DUPLICATE INITIALIZATION
        ====================================================== */

        if (
            slider.dataset
                .featuredReady ===
            'true'
        ) {

            return;
        }


        slider.dataset
            .featuredReady =
            'true';


        const originalCards =
            Array.from(
                slider.querySelectorAll(
                    '[data-featured-card]'
                )
            );


        if (
            originalCards.length ===
            0
        ) {

            return;
        }


        /* =====================================================
           SETTINGS
        ====================================================== */

        const AUTO_SPEED =
            35;
        // pixels per second


        const USER_PAUSE =
            1800;
        // pause after clicking arrows


        let paused =
            false;


        let manualPause =
            false;


        let resumeTimer =
            null;


        let animationFrame =
            null;


        let previousTimestamp =
            null;


        let originalGroupWidth =
            0;


        /* =====================================================
           SCROLL AREA
        ====================================================== */

        slider.classList.remove(
            'overflow-hidden'
        );


        slider.style.overflowX =
            'auto';


        slider.style.overflowY =
            'hidden';


        slider.style.scrollBehavior =
            'auto';


        slider.style.scrollbarWidth =
            'none';


        slider.style.msOverflowStyle =
            'none';


        slider.style.webkitOverflowScrolling =
            'touch';


        /* =====================================================
           HIDE SCROLLBAR
        ====================================================== */

        if (
            !document.getElementById(
                'cinebookFeaturedScrollStyle'
            )
        ) {

            const style =
                document.createElement(
                    'style'
                );


            style.id =
                'cinebookFeaturedScrollStyle';


            style.textContent = `

                #featuredMovieScroll::-webkit-scrollbar {
                    display: none;
                }

                #featuredMovieScroll {
                    scrollbar-width: none;
                    -ms-overflow-style: none;
                }

            `;


            document.head.appendChild(
                style
            );
        }


        /* =====================================================
           MEASURE ORIGINAL CARDS
        ====================================================== */

        function calculateOriginalWidth() {

            if (
                originalCards.length ===
                0
            ) {

                originalGroupWidth =
                    0;


                return;
            }


            const first =
                originalCards[0];


            const last =
                originalCards[
                    originalCards.length - 1
                ];


            const firstLeft =
                first.offsetLeft;


            const lastRight =
                last.offsetLeft
                +
                last.offsetWidth;


            const computed =
                window.getComputedStyle(
                    slider
                );


            const gap =
                parseFloat(
                    computed.columnGap
                    ||
                    computed.gap
                    ||
                    '0'
                )
                ||
                0;


            originalGroupWidth =
                (
                    lastRight
                    -
                    firstLeft
                )
                +
                gap;

        }


        calculateOriginalWidth();


        /* =====================================================
           CLONE ORIGINAL MOVIES

           We clone enough movies so auto scrolling
           always has content to move through.
        ====================================================== */

        function createCloneSet() {

            originalCards.forEach(
                function (card) {

                    const clone =
                        card.cloneNode(
                            true
                        );


                    clone.setAttribute(
                        'data-featured-clone',
                        'true'
                    );


                    clone.setAttribute(
                        'aria-hidden',
                        'true'
                    );


                    slider.appendChild(
                        clone
                    );

                }
            );

        }


        /*
         * At least two duplicate sets.
         */

        createCloneSet();

        createCloneSet();


        /*
         * If the monitor is very wide,
         * keep cloning until there is enough
         * scrolling content.
         */

        let safetyCounter =
            0;


        while (
            slider.scrollWidth <
                slider.clientWidth * 2.5
            &&
            safetyCounter < 5
        ) {

            createCloneSet();


            safetyCounter++;
        }


        /* =====================================================
           PAUSE HELPERS
        ====================================================== */

        function pauseTemporarily(
            duration
        ) {

            manualPause =
                true;


            if (
                resumeTimer !==
                null
            ) {

                clearTimeout(
                    resumeTimer
                );
            }


            resumeTimer =
                setTimeout(
                    function () {

                        manualPause =
                            false;


                        resumeTimer =
                            null;

                    },
                    duration
                    ||
                    USER_PAUSE
                );

        }


        function isPaused() {

            return (
                paused
                ||
                manualPause
                ||
                document.hidden
            );
        }


        /* =====================================================
           INFINITE LOOP RESET
        ====================================================== */

        function normalizePosition() {

            if (
                originalGroupWidth <=
                0
            ) {

                return;
            }


            /*
             * Once first original group has passed,
             * jump back by exactly one group.

             * Because duplicated cards look identical,
             * customer cannot see the jump.
             */

            while (
                slider.scrollLeft >=
                originalGroupWidth
            ) {

                slider.scrollLeft -=
                    originalGroupWidth;
            }


            while (
                slider.scrollLeft <
                0
            ) {

                slider.scrollLeft +=
                    originalGroupWidth;
            }

        }


        /* =====================================================
           AUTO SCROLL
        ====================================================== */

        function autoScroll(
            timestamp
        ) {

            if (
                previousTimestamp ===
                null
            ) {

                previousTimestamp =
                    timestamp;
            }


            const elapsed =
                Math.min(
                    timestamp
                    -
                    previousTimestamp,
                    50
                );


            previousTimestamp =
                timestamp;


            if (
                !isPaused()
                &&
                slider.scrollWidth >
                    slider.clientWidth
            ) {

                slider.scrollLeft +=
                    (
                        AUTO_SPEED
                        *
                        elapsed
                    )
                    /
                    1000;


                normalizePosition();
            }


            animationFrame =
                requestAnimationFrame(
                    autoScroll
                );

        }


        animationFrame =
            requestAnimationFrame(
                autoScroll
            );


        /* =====================================================
           CARD WIDTH
        ====================================================== */

        function getCardScrollAmount() {

            const firstCard =
                slider.querySelector(
                    '[data-featured-card]'
                );


            if (!firstCard) {

                return (
                    slider.clientWidth
                    *
                    0.7
                );
            }


            const styles =
                window.getComputedStyle(
                    slider
                );


            const gap =
                parseFloat(
                    styles.columnGap
                    ||
                    styles.gap
                    ||
                    '0'
                )
                ||
                0;


            return (
                firstCard.offsetWidth
                +
                gap
            );

        }


        /* =====================================================
           SMOOTH MANUAL SCROLL
        ====================================================== */

        function manualScroll(
            amount
        ) {

            pauseTemporarily(
                USER_PAUSE
            );


            slider.style.scrollBehavior =
                'smooth';


            slider.scrollBy({

                left:
                    amount,

                behavior:
                    'smooth'

            });


            /*
             * Return to instant mode
             * so auto-scroll remains smooth.
             */

            setTimeout(
                function () {

                    slider.style.scrollBehavior =
                        'auto';


                    normalizePosition();

                },
                550
            );

        }


        /* =====================================================
           PREVIOUS BUTTON
        ====================================================== */

        if (previousButton) {

            previousButton.addEventListener(
                'click',
                function (event) {

                    event.preventDefault();


                    if (
                        slider.scrollLeft <
                        getCardScrollAmount()
                    ) {

                        slider.scrollLeft +=
                            originalGroupWidth;
                    }


                    manualScroll(
                        -getCardScrollAmount()
                    );

                }
            );
        }


        /* =====================================================
           NEXT BUTTON
        ====================================================== */

        if (nextButton) {

            nextButton.addEventListener(
                'click',
                function (event) {

                    event.preventDefault();


                    manualScroll(
                        getCardScrollAmount()
                    );

                }
            );
        }


        /* =====================================================
           HOVER

           Pause so movie cards remain easy to click.
        ====================================================== */

        slider.addEventListener(
            'mouseenter',
            function () {

                paused =
                    true;

            }
        );


        slider.addEventListener(
            'mouseleave',
            function () {

                paused =
                    false;

            }
        );


        /* =====================================================
           CLICK
        ====================================================== */

        slider.addEventListener(
            'pointerdown',
            function () {

                pauseTemporarily(
                    1500
                );

            }
        );


        slider.addEventListener(
            'click',
            function () {

                pauseTemporarily(
                    1200
                );

            }
        );


        /* =====================================================
           TOUCH
        ====================================================== */

        slider.addEventListener(
            'touchstart',
            function () {

                paused =
                    true;

            },
            {
                passive:
                    true
            }
        );


        slider.addEventListener(
            'touchend',
            function () {

                paused =
                    false;


                pauseTemporarily(
                    1200
                );


                normalizePosition();

            },
            {
                passive:
                    true
            }
        );


        /* =====================================================
           FOCUS
        ====================================================== */

        slider.addEventListener(
            'focusin',
            function () {

                paused =
                    true;

            }
        );


        slider.addEventListener(
            'focusout',
            function () {

                paused =
                    false;


                pauseTemporarily(
                    700
                );

            }
        );


        /* =====================================================
           RESIZE
        ====================================================== */

        let resizeTimer =
            null;


        window.addEventListener(
            'resize',
            function () {

                if (
                    resizeTimer !==
                    null
                ) {

                    clearTimeout(
                        resizeTimer
                    );
                }


                resizeTimer =
                    setTimeout(
                        function () {

                            calculateOriginalWidth();


                            normalizePosition();

                        },
                        200
                    );

            }
        );


        /* =====================================================
           TAB VISIBILITY
        ====================================================== */

        document.addEventListener(
            'visibilitychange',
            function () {

                previousTimestamp =
                    null;

            }
        );


        /* =====================================================
           CLEANUP
        ====================================================== */

        window.addEventListener(
            'pagehide',
            function () {

                if (
                    animationFrame !==
                    null
                ) {

                    cancelAnimationFrame(
                        animationFrame
                    );
                }


                if (
                    resumeTimer !==
                    null
                ) {

                    clearTimeout(
                        resumeTimer
                    );
                }

            }
        );

    }
);