'use strict';


document.addEventListener(
    'DOMContentLoaded',
    function () {


        /* =========================================
           ELEMENTS
        ========================================== */

        const messageItems =
            Array.from(
                document.querySelectorAll(
                    '.message-item'
                )
            );


        const searchInput =
            document.getElementById(
                'messageSearch'
            );


        const searchClear =
            document.getElementById(
                'messageSearchClear'
            );


        const emptyState =
            document.getElementById(
                'messageEmptyFilter'
            );



        /* =========================================
           SEARCH MESSAGES
        ========================================== */

        function searchMessages() {

            if (!searchInput) {

                return;

            }


            const searchValue =
                searchInput.value
                    .trim()
                    .toLowerCase();


            let visibleMessages = 0;


            messageItems.forEach(
                function (item) {

                    const searchableText =
                        (
                            item.getAttribute(
                                'data-message-search'
                            )
                            || ''
                        )
                        .toLowerCase();


                    const matches =
                        searchValue === ''
                        ||
                        searchableText.includes(
                            searchValue
                        );


                    item.classList.toggle(
                        'd-none',
                        !matches
                    );


                    if (matches) {

                        visibleMessages++;

                    }

                }
            );


            if (emptyState) {

                emptyState.classList.toggle(
                    'd-none',
                    visibleMessages > 0
                );

            }

        }



        /* =========================================
           SEARCH INPUT
        ========================================== */

        if (searchInput) {

            searchInput.addEventListener(
                'input',
                searchMessages
            );

        }



        /* =========================================
           CLEAR SEARCH
        ========================================== */

        if (
            searchClear
            &&
            searchInput
        ) {

            searchClear.addEventListener(
                'click',
                function () {

                    searchInput.value = '';

                    searchMessages();

                    searchInput.focus();

                }
            );

        }



        /* =========================================
           COPY REFERENCE
        ========================================== */

        const copyButtons =
            document.querySelectorAll(
                '.message-copy-reference'
            );


        function fallbackCopy(text) {

            const textarea =
                document.createElement(
                    'textarea'
                );


            textarea.value = text;


            textarea.setAttribute(
                'readonly',
                ''
            );


            textarea.style.position =
                'fixed';


            textarea.style.left =
                '-9999px';


            document.body.appendChild(
                textarea
            );


            textarea.select();


            let copied = false;


            try {

                copied =
                    document.execCommand(
                        'copy'
                    );

            } catch (error) {

                copied = false;

            }


            textarea.remove();


            return copied;

        }



        function copyReference(text) {

            if (
                navigator.clipboard
                &&
                window.isSecureContext
            ) {

                return navigator.clipboard
                    .writeText(text)
                    .then(
                        function () {

                            return true;

                        }
                    )
                    .catch(
                        function () {

                            return fallbackCopy(
                                text
                            );

                        }
                    );

            }


            return Promise.resolve(
                fallbackCopy(text)
            );

        }



        copyButtons.forEach(
            function (button) {

                button.addEventListener(
                    'click',
                    function () {

                        const reference =
                            button.getAttribute(
                                'data-reference'
                            );


                        if (!reference) {

                            return;

                        }


                        const originalHtml =
                            button.innerHTML;


                        copyReference(
                            reference
                        )
                        .then(
                            function (copied) {

                                if (copied) {

                                    button.innerHTML =
                                        '<i class="fa-solid fa-check me-1"></i>Copied';


                                    button.classList.remove(
                                        'btn-outline-secondary'
                                    );


                                    button.classList.add(
                                        'btn-success'
                                    );

                                } else {

                                    button.innerHTML =
                                        '<i class="fa-solid fa-xmark me-1"></i>Copy Failed';

                                }


                                window.setTimeout(
                                    function () {

                                        button.innerHTML =
                                            originalHtml;


                                        button.classList.remove(
                                            'btn-success'
                                        );


                                        button.classList.add(
                                            'btn-outline-secondary'
                                        );

                                    },
                                    1500
                                );

                            }
                        );

                    }
                );

            }
        );


        /* =========================================
           VIEW / HIDE MESSAGE
        ========================================== */

        const detailButtons =
            document.querySelectorAll(
                '.message-details-button'
            );


        detailButtons.forEach(
            function (button) {

                const selector =
                    button.getAttribute(
                        'data-bs-target'
                    );


                if (!selector) {

                    return;

                }


                const target =
                    document.querySelector(
                        selector
                    );


                if (!target) {

                    return;

                }


                const label =
                    button.querySelector(
                        'span'
                    );


                const icon =
                    button.querySelector(
                        'i'
                    );



                /* =================================
                   SHOW
                ================================== */

                target.addEventListener(
                    'show.bs.collapse',
                    function () {

                        if (label) {

                            label.textContent =
                                'Hide Message';

                        }


                        if (icon) {

                            icon.classList.remove(
                                'fa-eye'
                            );


                            icon.classList.add(
                                'fa-eye-slash'
                            );

                        }

                    }
                );



                /* =================================
                   HIDE
                ================================== */

                target.addEventListener(
                    'hide.bs.collapse',
                    function () {

                        if (label) {

                            label.textContent =
                                'View Message';

                        }


                        if (icon) {

                            icon.classList.remove(
                                'fa-eye-slash'
                            );


                            icon.classList.add(
                                'fa-eye'
                            );

                        }

                    }
                );

            }
        );


        /* =========================================
           INITIAL STATE
        ========================================== */

        searchMessages();

    }
);