(function () {
    'use strict';

    const dateTarget =
        document.getElementById(
            'adminCurrentDate'
        );

    if (dateTarget) {

        dateTarget.textContent =
            new Intl.DateTimeFormat(
                undefined,
                {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                }
            ).format(
                new Date()
            );
    }


    const successAlert =
        document.querySelector(
            '[data-auto-close-success]'
        );

    if (
        successAlert &&
        window.bootstrap
    ) {

        window.setTimeout(
            function () {

                const alert =
                    bootstrap.Alert
                        .getOrCreateInstance(
                            successAlert
                        );

                alert.close();

            },
            5000
        );
    }
})();