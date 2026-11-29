'use strict';


document.addEventListener(
    'DOMContentLoaded',
    function () {

        const hero =
            document.getElementById(
                'heroSlider'
            );


        if (!hero) {
            return;
        }


        if (
            hero.dataset
                .heroAnimationReady ===
            'true'
        ) {
            return;
        }


        hero.dataset
            .heroAnimationReady =
            'true';


        const slides =
            Array.from(
                hero.querySelectorAll(
                    '.carousel-item'
                )
            );


        const indicators =
            Array.from(
                hero.querySelectorAll(
                    '[data-hero-index]'
                )
            );


        const previousButton =
            document.getElementById(
                'heroPrev'
            );


        const nextButton =
            document.getElementById(
                'heroNext'
            );


        if (
            slides.length === 0
        ) {
            return;
        }


        const reduceMotion =
            window.matchMedia
            &&
            window.matchMedia(
                '(prefers-reduced-motion: reduce)'
            ).matches;


        /*
        =====================================================
        TEXT ANIMATION
        =====================================================
        */

        function cancelAnimations(
            element
        ) {

            if (!element) {
                return;
            }


            if (
                typeof
                element.getAnimations ===
                'function'
            ) {

                element
                    .getAnimations()
                    .forEach(
                        function (
                            animation
                        ) {

                            animation.cancel();

                        }
                    );
            }

        }


        function animateElement(
            element,
            frames,
            options
        ) {

            if (!element) {
                return;
            }


            cancelAnimations(
                element
            );


            if (
                reduceMotion
                ||
                typeof
                element.animate !==
                'function'
            ) {

                element.style.opacity =
                    '1';


                element.style.transform =
                    'none';


                return;
            }


            element.animate(
                frames,
                options
            );

        }


        function animateHeroText(
            slide
        ) {

            if (!slide) {
                return;
            }


            const badge =
                slide.querySelector(
                    '.carousel-caption .badge'
                );


            const title =
                slide.querySelector(
                    '.carousel-caption h1'
                );


            const description =
                slide.querySelector(
                    '.carousel-caption p'
                );


            const buttons =
                slide.querySelector(
                    '.carousel-caption .hero-buttons'
                )
                ||
                slide.querySelector(
                    '.carousel-caption .d-flex.flex-wrap'
                );


            animateElement(
                badge,
                [
                    {
                        opacity: 0,
                        transform:
                            'translateY(-25px)'
                    },
                    {
                        opacity: 1,
                        transform:
                            'translateY(0)'
                    }
                ],
                {
                    duration:
                        450,

                    easing:
                        'ease-out',

                    fill:
                        'both'
                }
            );


            animateElement(
                title,
                [
                    {
                        opacity: 0,
                        transform:
                            'translateX(-50px)'
                    },
                    {
                        opacity: 1,
                        transform:
                            'translateX(0)'
                    }
                ],
                {
                    duration:
                        650,

                    delay:
                        100,

                    easing:
                        'ease-out',

                    fill:
                        'both'
                }
            );


            animateElement(
                description,
                [
                    {
                        opacity: 0,
                        transform:
                            'translateY(25px)'
                    },
                    {
                        opacity: 1,
                        transform:
                            'translateY(0)'
                    }
                ],
                {
                    duration:
                        600,

                    delay:
                        220,

                    easing:
                        'ease-out',

                    fill:
                        'both'
                }
            );


            animateElement(
                buttons,
                [
                    {
                        opacity: 0,
                        transform:
                            'translateY(25px)'
                    },
                    {
                        opacity: 1,
                        transform:
                            'translateY(0)'
                    }
                ],
                {
                    duration:
                        600,

                    delay:
                        340,

                    easing:
                        'ease-out',

                    fill:
                        'both'
                }
            );

        }


        /*
        =====================================================
        FIRST SLIDE
        =====================================================
        */

        let firstActive =
            hero.querySelector(
                '.carousel-item.active'
            );


        if (!firstActive) {

            firstActive =
                slides[0];


            firstActive.classList.add(
                'active'
            );
        }


        animateHeroText(
            firstActive
        );


        /*
        =====================================================
        BOOTSTRAP CAROUSEL
        =====================================================

        HTML data-bs-target / data-bs-slide controls
        Previous, Next and indicators.

        Do NOT add duplicate click handlers here.
        =====================================================
        */

        if (
            typeof window.bootstrap !==
                'undefined'
            &&
            window.bootstrap.Carousel
        ) {

            const carousel =
                window.bootstrap.Carousel
                    .getOrCreateInstance(
                        hero,
                        {
                            interval:
                                5000,

                            wrap:
                                true,

                            touch:
                                true,

                            pause:
                                false,

                            keyboard:
                                true
                        }
                    );


            hero.addEventListener(
                'slide.bs.carousel',
                function () {

                    /*
                     * Optional hook.
                     * No preventDefault here.
                     */
                }
            );


            hero.addEventListener(
                'slid.bs.carousel',
                function (event) {

                    animateHeroText(
                        event.relatedTarget
                    );

                }
            );


            /*
            -------------------------------------------------
            Make sure autoplay starts.
            -------------------------------------------------
            */

            carousel.cycle();


            /*
            -------------------------------------------------
            Tab visibility
            -------------------------------------------------
            */

            document.addEventListener(
                'visibilitychange',
                function () {

                    if (
                        document.hidden
                    ) {

                        carousel.pause();


                    } else {

                        carousel.cycle();
                    }

                }
            );


            return;
        }


        /*
        =====================================================
        FALLBACK CAROUSEL
        Used only when Bootstrap Carousel JS is unavailable.
        =====================================================
        */

        let currentIndex =
            slides.findIndex(
                function (slide) {

                    return slide.classList
                        .contains(
                            'active'
                        );

                }
            );


        if (
            currentIndex < 0
        ) {

            currentIndex =
                0;
        }


        let timer =
            null;


        let touchStartX =
            null;


        let touchStartY =
            null;


        let paused =
            false;


        function normalizeIndex(
            index
        ) {

            return (
                index +
                slides.length
            )
            %
            slides.length;
        }


        /*
        =====================================================
        SHOW SLIDE
        =====================================================
        */

        function showSlide(
            requestedIndex
        ) {

            const newIndex =
                normalizeIndex(
                    requestedIndex
                );


            slides.forEach(
                function (
                    slide,
                    slideIndex
                ) {

                    const active =
                        slideIndex ===
                        newIndex;


                    slide.classList.toggle(
                        'active',
                        active
                    );


                    if (active) {

                        slide.removeAttribute(
                            'aria-hidden'
                        );


                    } else {

                        slide.setAttribute(
                            'aria-hidden',
                            'true'
                        );
                    }

                }
            );


            indicators.forEach(
                function (
                    indicator,
                    indicatorIndex
                ) {

                    const active =
                        indicatorIndex ===
                        newIndex;


                    indicator.classList.toggle(
                        'active',
                        active
                    );


                    if (active) {

                        indicator.setAttribute(
                            'aria-current',
                            'true'
                        );


                    } else {

                        indicator.removeAttribute(
                            'aria-current'
                        );
                    }

                }
            );


            currentIndex =
                newIndex;


            animateHeroText(
                slides[
                    currentIndex
                ]
            );

        }


        /*
        =====================================================
        TIMER
        =====================================================
        */

        function stopCarousel() {

            if (
                timer !==
                null
            ) {

                clearInterval(
                    timer
                );


                timer =
                    null;
            }

        }


        function startCarousel() {

            stopCarousel();


            if (
                slides.length <= 1
                ||
                paused
                ||
                document.hidden
            ) {

                return;
            }


            timer =
                setInterval(
                    function () {

                        showSlide(
                            currentIndex + 1
                        );

                    },
                    5000
                );

        }


        function restartCarousel() {

            stopCarousel();


            window.setTimeout(
                startCarousel,
                250
            );

        }


        /*
        =====================================================
        PREVIOUS
        =====================================================
        */

        if (previousButton) {

            previousButton.addEventListener(
                'click',
                function (event) {

                    event.preventDefault();


                    showSlide(
                        currentIndex - 1
                    );


                    restartCarousel();

                }
            );
        }


        /*
        =====================================================
        NEXT
        =====================================================
        */

        if (nextButton) {

            nextButton.addEventListener(
                'click',
                function (event) {

                    event.preventDefault();


                    showSlide(
                        currentIndex + 1
                    );


                    restartCarousel();

                }
            );
        }


        /*
        =====================================================
        INDICATORS
        =====================================================
        */

        indicators.forEach(
            function (
                indicator,
                fallbackIndex
            ) {

                indicator.addEventListener(
                    'click',
                    function (event) {

                        event.preventDefault();


                        const dataIndex =
                            Number(
                                indicator.dataset
                                    .heroIndex
                            );


                        const newIndex =
                            Number.isInteger(
                                dataIndex
                            )
                                ? dataIndex
                                : fallbackIndex;


                        showSlide(
                            newIndex
                        );


                        restartCarousel();

                    }
                );

            }
        );


        /*
        =====================================================
        TOUCH SWIPE
        =====================================================
        */

        hero.addEventListener(
            'touchstart',
            function (event) {

                if (
                    event.touches.length !==
                    1
                ) {
                    return;
                }


                touchStartX =
                    event.touches[0]
                        .clientX;


                touchStartY =
                    event.touches[0]
                        .clientY;


                paused =
                    true;


                stopCarousel();

            },
            {
                passive:
                    true
            }
        );


        hero.addEventListener(
            'touchend',
            function (event) {

                if (
                    touchStartX ===
                    null
                    ||
                    touchStartY ===
                    null
                    ||
                    event.changedTouches
                        .length ===
                    0
                ) {

                    paused =
                        false;


                    startCarousel();


                    return;
                }


                const deltaX =
                    event.changedTouches[0]
                        .clientX
                    -
                    touchStartX;


                const deltaY =
                    event.changedTouches[0]
                        .clientY
                    -
                    touchStartY;


                touchStartX =
                    null;


                touchStartY =
                    null;


                if (
                    Math.abs(
                        deltaX
                    ) >= 45
                    &&
                    Math.abs(
                        deltaX
                    )
                    >
                    Math.abs(
                        deltaY
                    )
                ) {

                    if (
                        deltaX < 0
                    ) {

                        showSlide(
                            currentIndex + 1
                        );


                    } else {

                        showSlide(
                            currentIndex - 1
                        );
                    }
                }


                paused =
                    false;


                restartCarousel();

            },
            {
                passive:
                    true
            }
        );


        /*
        =====================================================
        HOVER
        =====================================================
        */

        hero.addEventListener(
            'mouseenter',
            function () {

                paused =
                    true;


                stopCarousel();

            }
        );


        hero.addEventListener(
            'mouseleave',
            function () {

                paused =
                    false;


                startCarousel();

            }
        );


        /*
        =====================================================
        VISIBILITY
        =====================================================
        */

        document.addEventListener(
            'visibilitychange',
            function () {

                if (
                    document.hidden
                ) {

                    stopCarousel();


                } else {

                    startCarousel();
                }

            }
        );


        /*
        =====================================================
        START FALLBACK
        =====================================================
        */

        showSlide(
            currentIndex
        );


        startCarousel();

    }
);