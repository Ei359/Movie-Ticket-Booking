(function () {
    'use strict';

    document
        .querySelectorAll(
            '[data-reply-textarea]'
        )
        .forEach(
            function (textarea) {

                const form =
                    textarea.closest(
                        'form'
                    );

                const count =
                    form
                        ? form.querySelector(
                            '[data-reply-count]'
                        )
                        : null;

                const clearButton =
                    form
                        ? form.querySelector(
                            '[data-clear-reply]'
                        )
                        : null;


                function updateCount() {

                    if (count) {

                        count.textContent =
                            textarea.value.length
                            + ' / 3000';
                    }
                }


                textarea.addEventListener(
                    'input',
                    updateCount
                );


                updateCount();


                if (clearButton) {

                    clearButton
                        .addEventListener(
                            'click',
                            function () {

                                textarea.value = '';

                                updateCount();

                                textarea.focus();
                            }
                        );
                }
            }
        );


    document
        .querySelectorAll('[data-confirm-form]')
        .forEach(function (form) {
            form.addEventListener('submit', function (event) {
                const message = form.dataset.confirmForm || 'Are you sure?';

                if (!window.confirm(message)) {
                    event.preventDefault();
                }
            });
        });
})();