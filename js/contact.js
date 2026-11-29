'use strict';


document.addEventListener(
    'DOMContentLoaded',
    function () {

        /* =====================================================
           FORM
        ====================================================== */

        const form =
            document.getElementById(
                'contactForm'
            );


        if (!form) {
            return;
        }


        /* =====================================================
           ELEMENTS
        ====================================================== */

        const categorySelect =
            document.getElementById(
                'contactCategory'
            );


        const subjectInput =
            document.getElementById(
                'contactSubject'
            );


        const messageInput =
            document.getElementById(
                'contactMessage'
            );


        const characterCount =
            document.getElementById(
                'contactCharacterCount'
            );


        const submitButton =
            document.getElementById(
                'contactSubmitButton'
            );


        const topicButtons =
            Array.from(
                document.querySelectorAll(
                    '.contact-topic-button'
                )
            );


        /* =====================================================
           SUBJECT FOR EACH CATEGORY
        ====================================================== */

        const subjectSuggestions = {

            'General':
                'General support question',

            'Movie Information':
                'Question about movie information',

            'Booking':
                'Question about my booking',

            'Seat Selection':
                'Help with seat selection',

            'Payment':
                'Question about payment',

            'Account':
                'Help with my CineBook account',

            'Technical Support':
                'Technical problem with CineBook',

            'Other':
                'Other support question'

        };


        /* =====================================================
           CHARACTER COUNTER
        ====================================================== */

        function updateCharacterCount() {

            if (
                !messageInput
                ||
                !characterCount
            ) {
                return;
            }


            const length =
                Array.from(
                    messageInput.value
                ).length;


            characterCount.textContent =
                length
                +
                ' / 5000';
        }


        if (messageInput) {

            updateCharacterCount();


            messageInput.addEventListener(
                'input',
                updateCharacterCount
            );
        }


        /* =====================================================
           UPDATE ACTIVE QUICK TOPIC BUTTON
        ====================================================== */

        function updateTopicButtons() {

            if (!categorySelect) {
                return;
            }


            topicButtons.forEach(
                function (button) {

                    const buttonCategory =
                        button.getAttribute(
                            'data-contact-category'
                        )
                        ||
                        '';


                    const isActive =
                        buttonCategory
                        ===
                        categorySelect.value;


                    /* =========================================
                       ACTIVE BUTTON
                    ========================================= */

                    button.classList.toggle(
                        'btn-warning',
                        isActive
                    );


                    button.classList.toggle(
                        'text-dark',
                        isActive
                    );


                    /* =========================================
                       INACTIVE BUTTON
                    ========================================= */

                    button.classList.toggle(
                        'btn-outline-secondary',
                        !isActive
                    );


                    button.setAttribute(
                        'aria-pressed',
                        isActive
                            ? 'true'
                            : 'false'
                    );

                }
            );
        }


        /* =====================================================
           SET CATEGORY + SUBJECT TOGETHER

           IMPORTANT FIX:
           Every Quick Topic click calls this function.

           It ALWAYS changes:
           1. Category
           2. Subject

           There is no:
           subjectInput.value === ''
           condition.
        ====================================================== */

        function applyQuickTopic(
            selectedCategory
        ) {

            if (
                !selectedCategory
                ||
                !categorySelect
                ||
                !subjectInput
            ) {
                return;
            }


            /* =================================================
               CHECK CATEGORY EXISTS
            ================================================= */

            const optionExists =
                Array.from(
                    categorySelect.options
                ).some(
                    function (option) {

                        return (
                            option.value
                            ===
                            selectedCategory
                        );

                    }
                );


            if (!optionExists) {
                return;
            }


            /* =================================================
               CHANGE CATEGORY EVERY TIME
            ================================================= */

            categorySelect.value =
                selectedCategory;


            /* =================================================
               CHANGE SUBJECT EVERY TIME

               THIS IS THE IMPORTANT FIX.
            ================================================= */

            subjectInput.value =
                subjectSuggestions[
                    selectedCategory
                ]
                ||
                '';


            /* =================================================
               TRIGGER INPUT EVENTS

               We intentionally do NOT dispatch
               category "change" here.

               That avoids multiple handlers fighting
               with one another.
            ================================================= */

            categorySelect.dispatchEvent(
                new Event(
                    'input',
                    {
                        bubbles: true
                    }
                )
            );


            subjectInput.dispatchEvent(
                new Event(
                    'input',
                    {
                        bubbles: true
                    }
                )
            );


            /* =================================================
               CLEAR VALIDATION
            ================================================= */

            categorySelect.classList.remove(
                'is-invalid'
            );


            subjectInput.classList.remove(
                'is-invalid'
            );


            /* =================================================
               UPDATE BUTTON STYLE
            ================================================= */

            updateTopicButtons();

        }


        /* =====================================================
           QUICK TOPIC CLICK

           Booking
           → Booking + Question about my booking

           Seats
           → Seat Selection + Help with seat selection

           Payment
           → Payment + Question about payment

           This works every single click.
        ====================================================== */

        topicButtons.forEach(
            function (button) {

                button.addEventListener(
                    'click',
                    function (event) {

                        event.preventDefault();


                        const selectedCategory =
                            button.getAttribute(
                                'data-contact-category'
                            )
                            ||
                            '';


                        applyQuickTopic(
                            selectedCategory
                        );

                    }
                );

            }
        );


        /* =====================================================
           MANUAL CATEGORY CHANGE

           If Category dropdown is changed manually,
           update Subject too.
        ====================================================== */

        if (categorySelect) {

            categorySelect.addEventListener(
                'change',
                function () {

                    const selectedCategory =
                        categorySelect.value;


                    if (
                        subjectInput
                        &&
                        Object.prototype.hasOwnProperty.call(
                            subjectSuggestions,
                            selectedCategory
                        )
                    ) {

                        subjectInput.value =
                            subjectSuggestions[
                                selectedCategory
                            ];


                        subjectInput.dispatchEvent(
                            new Event(
                                'input',
                                {
                                    bubbles: true
                                }
                            )
                        );
                    }


                    updateTopicButtons();

                }
            );


            /* =================================================
               INITIAL BUTTON STATE ONLY

               Do not change the subject when page loads.
            ================================================= */

            updateTopicButtons();

        }


        /* =====================================================
           VALIDATION
        ====================================================== */

        const formFields =
            form.querySelectorAll(
                'input, select, textarea'
            );


        formFields.forEach(
            function (field) {

                field.addEventListener(
                    'input',
                    function () {

                        if (
                            field.checkValidity()
                        ) {

                            field.classList.remove(
                                'is-invalid'
                            );
                        }

                    }
                );


                field.addEventListener(
                    'change',
                    function () {

                        if (
                            field.checkValidity()
                        ) {

                            field.classList.remove(
                                'is-invalid'
                            );
                        }

                    }
                );

            }
        );


        /* =====================================================
           SUBMIT
        ====================================================== */

        if (submitButton) {

            form.addEventListener(
                'submit',
                function (event) {

                    /* =========================================
                       TRIM SUBJECT
                    ========================================= */

                    if (subjectInput) {

                        subjectInput.value =
                            subjectInput.value.trim();
                    }


                    /* =========================================
                       TRIM MESSAGE
                    ========================================= */

                    if (messageInput) {

                        messageInput.value =
                            messageInput.value.trim();


                        updateCharacterCount();
                    }


                    /* =========================================
                       FORM VALIDATION
                    ========================================= */

                    if (
                        !form.checkValidity()
                    ) {

                        event.preventDefault();

                        event.stopPropagation();


                        form.classList.add(
                            'was-validated'
                        );


                        const firstInvalid =
                            form.querySelector(
                                ':invalid'
                            );


                        if (firstInvalid) {

                            firstInvalid.scrollIntoView({
                                behavior: 'smooth',
                                block: 'center'
                            });


                            window.setTimeout(
                                function () {

                                    firstInvalid.focus();

                                },
                                200
                            );
                        }


                        return;
                    }


                    /* =========================================
                       LOADING BUTTON
                    ========================================= */

                    submitButton.disabled =
                        true;


                    submitButton.innerHTML =
                        '<span '
                        +
                        'class="spinner-border spinner-border-sm me-2" '
                        +
                        'aria-hidden="true">'
                        +
                        '</span>'
                        +
                        'Sending...';

                }
            );
        }


        /* =====================================================
           BROWSER BACK
        ====================================================== */

        window.addEventListener(
            'pageshow',
            function () {

                if (!submitButton) {
                    return;
                }


                if (
                    submitButton.hasAttribute(
                        'data-permanent-disabled'
                    )
                ) {

                    submitButton.disabled =
                        true;


                    return;
                }


                submitButton.disabled =
                    false;


                submitButton.innerHTML =
                    '<i '
                    +
                    'class="fa-solid fa-paper-plane me-2">'
                    +
                    '</i>'
                    +
                    'Send Message';

            }
        );

    }
);