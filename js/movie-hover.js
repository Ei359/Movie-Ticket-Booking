'use strict';


document.addEventListener(
    'DOMContentLoaded',
    function () {

        const reduceMotion =
            window.matchMedia
            &&
            window.matchMedia(
                '(prefers-reduced-motion: reduce)'
            ).matches;


        if (reduceMotion) {
            return;
        }


        /*
        =====================================================
        FEATURED MOVIES

        Event delegation supports cloned movie cards.
        =====================================================
        */

        const featuredSlider =
            document.getElementById(
                'featuredMovieScroll'
            );


        function activateCard(
            wrapper
        ) {

            if (!wrapper) {
                return;
            }


            const card =
                wrapper.querySelector(
                    '.movie-card'
                );


            const poster =
                wrapper.querySelector(
                    'img'
                );


            if (card) {

                card.style.transition =
                    'transform .3s ease, box-shadow .3s ease';


                card.style.transform =
                    'translateY(-7px)';


                card.style.boxShadow =
                    '0 1rem 2rem rgba(0,0,0,.18)';


                card.style.position =
                    'relative';


                card.style.zIndex =
                    '5';
            }


            if (poster) {

                poster.style.transition =
                    'transform .35s ease';


                poster.style.transform =
                    'scale(1.04)';
            }

        }


        function deactivateCard(
            wrapper
        ) {

            if (!wrapper) {
                return;
            }


            const card =
                wrapper.querySelector(
                    '.movie-card'
                );


            const poster =
                wrapper.querySelector(
                    'img'
                );


            if (card) {

                card.style.transform =
                    '';


                card.style.boxShadow =
                    '';


                card.style.position =
                    '';


                card.style.zIndex =
                    '';
            }


            if (poster) {

                poster.style.transform =
                    '';
            }

        }


        if (featuredSlider) {

            featuredSlider.addEventListener(
                'mouseover',
                function (event) {

                    const wrapper =
                        event.target.closest(
                            '[data-featured-card]'
                        );


                    if (!wrapper) {
                        return;
                    }


                    if (
                        event.relatedTarget
                        &&
                        wrapper.contains(
                            event.relatedTarget
                        )
                    ) {

                        return;
                    }


                    activateCard(
                        wrapper
                    );

                }
            );


            featuredSlider.addEventListener(
                'mouseout',
                function (event) {

                    const wrapper =
                        event.target.closest(
                            '[data-featured-card]'
                        );


                    if (!wrapper) {
                        return;
                    }


                    if (
                        event.relatedTarget
                        &&
                        wrapper.contains(
                            event.relatedTarget
                        )
                    ) {

                        return;
                    }


                    deactivateCard(
                        wrapper
                    );

                }
            );


            /*
            =================================================
            KEYBOARD ACCESS
            =================================================
            */

            featuredSlider.addEventListener(
                'focusin',
                function (event) {

                    const wrapper =
                        event.target.closest(
                            '[data-featured-card]'
                        );


                    activateCard(
                        wrapper
                    );

                }
            );


            featuredSlider.addEventListener(
                'focusout',
                function (event) {

                    const wrapper =
                        event.target.closest(
                            '[data-featured-card]'
                        );


                    if (!wrapper) {
                        return;
                    }


                    if (
                        event.relatedTarget
                        &&
                        wrapper.contains(
                            event.relatedTarget
                        )
                    ) {

                        return;
                    }


                    deactivateCard(
                        wrapper
                    );

                }
            );

        }


        /*
        =====================================================
        NORMAL MOVIE CARDS
        =====================================================
        */

        const movieCards =
            document.querySelectorAll(
                '.movie-card'
            );


        movieCards.forEach(
            function (card) {

                if (
                    card.closest(
                        '#featuredMovieScroll'
                    )
                ) {

                    return;
                }


                const poster =
                    card.querySelector(
                        'img'
                    );


                card.style.transition =
                    'transform .3s ease, box-shadow .3s ease';


                if (poster) {

                    poster.style.transition =
                        'transform .35s ease';
                }


                function enter() {

                    card.style.transform =
                        'translateY(-6px)';


                    card.style.boxShadow =
                        '0 .75rem 1.5rem rgba(0,0,0,.16)';


                    if (poster) {

                        poster.style.transform =
                            'scale(1.035)';
                    }

                }


                function leave() {

                    card.style.transform =
                        '';


                    card.style.boxShadow =
                        '';


                    if (poster) {

                        poster.style.transform =
                            '';
                    }

                }


                card.addEventListener(
                    'mouseenter',
                    enter
                );


                card.addEventListener(
                    'mouseleave',
                    leave
                );


                card.addEventListener(
                    'focusin',
                    enter
                );


                card.addEventListener(
                    'focusout',
                    leave
                );

            }
        );

    }
);