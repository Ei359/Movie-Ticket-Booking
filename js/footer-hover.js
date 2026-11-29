document.addEventListener("DOMContentLoaded", function () {

    /*
    =====================================================
    FOOTER NORMAL LINKS
    Quick Links + My Account + Bottom Links
    =====================================================
    */

    const footerLinks =
        document.querySelectorAll(
            "footer a:not(.btn)"
        );


    footerLinks.forEach(function (link) {

        const icon =
            link.querySelector("i");


        /*
        -----------------------------------------
        Setup
        -----------------------------------------
        */

        link.style.setProperty(
            "transition",
            "color 0.25s ease, transform 0.25s ease"
        );

        link.style.setProperty(
            "display",
            "inline-block"
        );

        link.style.setProperty(
            "cursor",
            "pointer"
        );


        if (icon) {

            icon.style.setProperty(
                "transition",
                "color 0.25s ease, transform 0.25s ease"
            );

        }


        /*
        -----------------------------------------
        HOVER
        -----------------------------------------
        */

        link.addEventListener(
            "mouseenter",
            function () {

                /*
                !important is required because
                Bootstrap text-white-50 uses !important
                */

                link.style.setProperty(
                    "color",
                    "#ffc107",
                    "important"
                );


                link.style.setProperty(
                    "transform",
                    "translateX(6px)"
                );


                if (icon) {

                    icon.style.setProperty(
                        "color",
                        "#ffffff",
                        "important"
                    );


                    icon.style.setProperty(
                        "transform",
                        "scale(1.15)"
                    );

                }

            }
        );


        /*
        -----------------------------------------
        LEAVE
        -----------------------------------------
        */

        link.addEventListener(
            "mouseleave",
            function () {

                /*
                Remove inline override.
                Bootstrap original class returns.
                */

                link.style.removeProperty(
                    "color"
                );


                link.style.setProperty(
                    "transform",
                    "translateX(0)"
                );


                if (icon) {

                    icon.style.removeProperty(
                        "color"
                    );


                    icon.style.setProperty(
                        "transform",
                        "scale(1)"
                    );

                }

            }
        );

    });



    /*
    =====================================================
    YELLOW BUTTONS
    =====================================================
    */

    const warningButtons =
        document.querySelectorAll(
            "footer .btn-warning"
        );


    warningButtons.forEach(function (button) {

        button.style.setProperty(
            "transition",
            "background-color 0.25s ease, " +
            "border-color 0.25s ease, " +
            "color 0.25s ease, " +
            "transform 0.25s ease, " +
            "box-shadow 0.25s ease"
        );


        button.style.setProperty(
            "cursor",
            "pointer"
        );


        button.addEventListener(
            "mouseenter",
            function () {

                button.style.setProperty(
                    "background-color",
                    "#ffca2c",
                    "important"
                );


                button.style.setProperty(
                    "border-color",
                    "#ffca2c",
                    "important"
                );


                button.style.setProperty(
                    "color",
                    "#000000",
                    "important"
                );


                button.style.setProperty(
                    "transform",
                    "translateY(-4px)"
                );


                button.style.setProperty(
                    "box-shadow",
                    "0 0.75rem 1.5rem rgba(255,193,7,0.25)"
                );

            }
        );


        button.addEventListener(
            "mouseleave",
            function () {

                button.style.removeProperty(
                    "background-color"
                );

                button.style.removeProperty(
                    "border-color"
                );

                button.style.removeProperty(
                    "color"
                );

                button.style.removeProperty(
                    "transform"
                );

                button.style.removeProperty(
                    "box-shadow"
                );

            }
        );

    });



    /*
    =====================================================
    OUTLINE YELLOW BUTTONS
    =====================================================
    */

    const outlineButtons =
        document.querySelectorAll(
            "footer .btn-outline-warning"
        );


    outlineButtons.forEach(function (button) {

        button.style.setProperty(
            "transition",
            "background-color 0.25s ease, " +
            "color 0.25s ease, " +
            "transform 0.25s ease"
        );


        button.style.setProperty(
            "cursor",
            "pointer"
        );


        button.addEventListener(
            "mouseenter",
            function () {

                button.style.setProperty(
                    "background-color",
                    "#ffc107",
                    "important"
                );


                button.style.setProperty(
                    "color",
                    "#000000",
                    "important"
                );


                button.style.setProperty(
                    "transform",
                    "translateY(-3px)"
                );

            }
        );


        button.addEventListener(
            "mouseleave",
            function () {

                button.style.removeProperty(
                    "background-color"
                );

                button.style.removeProperty(
                    "color"
                );

                button.style.removeProperty(
                    "transform"
                );

            }
        );

    });



    /*
    =====================================================
    SOCIAL / OTHER BUTTONS
    =====================================================
    */

    const otherButtons =
        document.querySelectorAll(
            "footer .btn:not(.btn-warning):not(.btn-outline-warning)"
        );


    otherButtons.forEach(function (button) {

        button.style.setProperty(
            "transition",
            "transform 0.25s ease, filter 0.25s ease"
        );


        button.style.setProperty(
            "cursor",
            "pointer"
        );


        button.addEventListener(
            "mouseenter",
            function () {

                button.style.setProperty(
                    "transform",
                    "translateY(-3px) scale(1.07)"
                );


                button.style.setProperty(
                    "filter",
                    "brightness(1.25)"
                );

            }
        );


        button.addEventListener(
            "mouseleave",
            function () {

                button.style.removeProperty(
                    "transform"
                );


                button.style.removeProperty(
                    "filter"
                );

            }
        );

    });

});