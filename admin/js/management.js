(function () {

    'use strict';


    document
        .querySelectorAll(
            '[data-confirm-form]'
        )
        .forEach(
            function (form) {

                form.addEventListener(
                    'submit',
                    function (event) {

                        const message =
                            form.dataset.confirmForm
                            || 'Are you sure?';


                        if (
                            !window.confirm(
                                message
                            )
                        ) {

                            event.preventDefault();

                        }

                    }
                );

            }
        );

})();