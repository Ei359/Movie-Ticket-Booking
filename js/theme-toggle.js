document.addEventListener("DOMContentLoaded", function () {

    const root = document.documentElement;

    const button =
        document.getElementById("themeToggle");

    const icon =
        document.getElementById("themeIcon");


    /*
    ------------------------------------------
    Get saved theme
    ------------------------------------------
    */

    const savedTheme =
        localStorage.getItem("cinebook-theme");


    /*
    ------------------------------------------
    Detect device theme
    ------------------------------------------
    */

    const prefersDark =
        window.matchMedia &&
        window.matchMedia(
            "(prefers-color-scheme: dark)"
        ).matches;


    /*
    ------------------------------------------
    Choose first theme
    ------------------------------------------
    */

    const initialTheme =
        savedTheme ||
        (prefersDark ? "dark" : "light");


    root.setAttribute(
        "data-bs-theme",
        initialTheme
    );


    /*
    ------------------------------------------
    Update icon
    ------------------------------------------
    */

    function updateIcon() {

        if (!icon) {
            return;
        }


        const darkMode =
            root.getAttribute(
                "data-bs-theme"
            ) === "dark";


        if (darkMode) {

            icon.className =
                "fa-solid fa-sun";


            if (button) {

                button.title =
                    "Switch to light mode";

            }

        } else {

            icon.className =
                "fa-solid fa-moon";


            if (button) {

                button.title =
                    "Switch to dark mode";

            }

        }

    }


    updateIcon();


    /*
    ------------------------------------------
    Toggle
    ------------------------------------------
    */

    if (!button) {
        return;
    }


    button.addEventListener(
        "click",
        function () {

            const currentTheme =
                root.getAttribute(
                    "data-bs-theme"
                );


            const newTheme =
                currentTheme === "dark"
                    ? "light"
                    : "dark";


            root.setAttribute(
                "data-bs-theme",
                newTheme
            );


            localStorage.setItem(
                "cinebook-theme",
                newTheme
            );


            updateIcon();

        }
    );

});