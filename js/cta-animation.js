'use strict';


document.addEventListener(
    'DOMContentLoaded',
    function () {

        const card =
            document.getElementById(
                'ctaCard'
            )
            ||
            document.querySelector(
                'section .card.border-warning'
            );


        if (!card) {
            return;
        }


        const reduceMotion =
            window.matchMedia
            &&
            window.matchMedia(
                '(prefers-reduced-motion: reduce)'
            ).matches;


        if (reduceMotion) {
            return;
        }


        card.style.opacity =
            '0';


        card.style.transform =
            'translateY(28px)';


        card.style.transition =
            'opacity .65s ease, transform .65s ease, box-shadow .25s ease';


        function reveal() {

            card.style.opacity =
                '1';


            card.style.transform =
                'translateY(0)';
        }


        if (
            'IntersectionObserver'
            in window
        ) {

            const observer =
                new IntersectionObserver(
                    function (
                        entries,
                        instance
                    ) {

                        entries.forEach(
                            function (entry) {

                                if (
                                    !entry.isIntersecting
                                ) {
                                    return;
                                }


                                reveal();


                                instance.unobserve(
                                    entry.target
                                );

                            }
                        );

                    },
                    {
                        threshold:
                            0.18
                    }
                );


            observer.observe(
                card
            );


        } else {

            reveal();
        }


        card.addEventListener(
            'mouseenter',
            function () {

                card.style.boxShadow =
                    '0 1.25rem 2.5rem rgba(0,0,0,.16)';

            }
        );


        card.addEventListener(
            'mouseleave',
            function () {

                card.style.boxShadow =
                    '';

            }
        );

    }
);