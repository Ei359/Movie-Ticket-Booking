document.addEventListener(
    'DOMContentLoaded',
    function () {

        /* =========================================================
           ELEMENTS
        ========================================================== */

        const methodInputs =
            Array.from(
                document.querySelectorAll(
                    '.payment-method'
                )
            );


        const cardFields =
            document.getElementById(
                'cardPaymentFields'
            );


        const walletFields =
            document.getElementById(
                'walletPaymentFields'
            );


        const paymentForm =
            document.getElementById(
                'paymentForm'
            );


        const payButton =
            document.getElementById(
                'payButton'
            );


        const backButton =
            document.getElementById(
                'paymentBackButton'
            );


        const cardNumber =
            document.getElementById(
                'cardNumber'
            );


        const cardExpiry =
            document.getElementById(
                'cardExpiry'
            );


        const cardCvv =
            document.getElementById(
                'cardCvv'
            );


        const walletPhone =
            document.getElementById(
                'walletPhone'
            );


        const walletPin =
            document.getElementById(
                'walletPin'
            );


        /* =========================================================
           STORE ORIGINAL PAY BUTTON

           Used when browser Back/Forward restores page.
        ========================================================== */

        const originalPayButtonHtml =
            payButton
                ? payButton.innerHTML
                : '';


        /* =========================================================
           SELECTED PAYMENT METHOD
        ========================================================== */

        function getSelectedPaymentMethod() {

            const selected =
                document.querySelector(
                    '.payment-method:checked'
                );


            return selected
                ? selected.value
                : 'Card';
        }


        /* =========================================================
           SHOW CORRECT PAYMENT FIELDS
        ========================================================== */

        function updatePaymentFields() {

            const method =
                getSelectedPaymentMethod();


            const cardSelected =
                method === 'Card';


            /* =============================================
               CARD
            ============================================== */

            if (cardFields) {

                cardFields
                    .classList
                    .toggle(
                        'd-none',
                        !cardSelected
                    );
            }


            /* =============================================
               WALLET
            ============================================== */

            if (walletFields) {

                walletFields
                    .classList
                    .toggle(
                        'd-none',
                        cardSelected
                    );
            }


            /* =============================================
               REQUIRED FIELDS

               Only currently visible method should be
               required in the browser.
            ============================================== */

            if (
                cardNumber
            ) {

                cardNumber.required =
                    cardSelected;
            }


            if (
                cardExpiry
            ) {

                cardExpiry.required =
                    cardSelected;
            }


            if (
                cardCvv
            ) {

                cardCvv.required =
                    cardSelected;
            }


            const cardName =
                document.getElementById(
                    'cardName'
                );


            if (
                cardName
            ) {

                cardName.required =
                    cardSelected;
            }


            if (
                walletPhone
            ) {

                walletPhone.required =
                    !cardSelected;
            }


            if (
                walletPin
            ) {

                walletPin.required =
                    !cardSelected;
            }
        }


        /* =========================================================
           PAYMENT METHOD CHANGE
        ========================================================== */

        methodInputs.forEach(
            function (
                input
            ) {

                input.addEventListener(
                    'change',
                    function () {

                        updatePaymentFields();
                    }
                );
            }
        );


        /* =========================================================
           FORMAT CARD NUMBER

           4242424242424242
           becomes
           4242 4242 4242 4242
        ========================================================== */

        if (
            cardNumber
        ) {

            cardNumber.addEventListener(
                'input',
                function () {

                    let value =
                        cardNumber.value
                            .replace(
                                /\D/g,
                                ''
                            )
                            .slice(
                                0,
                                16
                            );


                    value =
                        value.replace(
                            /(.{4})/g,
                            '$1 '
                        )
                        .trim();


                    cardNumber.value =
                        value;
                }
            );
        }


        /* =========================================================
           FORMAT EXPIRY

           1230 -> 12/30
        ========================================================== */

        if (
            cardExpiry
        ) {

            cardExpiry.addEventListener(
                'input',
                function () {

                    let value =
                        cardExpiry.value
                            .replace(
                                /\D/g,
                                ''
                            )
                            .slice(
                                0,
                                4
                            );


                    if (
                        value.length > 2
                    ) {

                        value =
                            value.slice(
                                0,
                                2
                            )
                            +
                            '/'
                            +
                            value.slice(
                                2
                            );
                    }


                    cardExpiry.value =
                        value;
                }
            );
        }


        /* =========================================================
           CVV NUMBERS ONLY
        ========================================================== */

        if (
            cardCvv
        ) {

            cardCvv.addEventListener(
                'input',
                function () {

                    cardCvv.value =
                        cardCvv.value
                            .replace(
                                /\D/g,
                                ''
                            )
                            .slice(
                                0,
                                3
                            );
                }
            );
        }


        /* =========================================================
           WALLET PHONE NUMBERS ONLY
        ========================================================== */

        if (
            walletPhone
        ) {

            walletPhone.addEventListener(
                'input',
                function () {

                    walletPhone.value =
                        walletPhone.value
                            .replace(
                                /\D/g,
                                ''
                            )
                            .slice(
                                0,
                                11
                            );
                }
            );
        }


        /* =========================================================
           WALLET PIN NUMBERS ONLY
        ========================================================== */

        if (
            walletPin
        ) {

            walletPin.addEventListener(
                'input',
                function () {

                    walletPin.value =
                        walletPin.value
                            .replace(
                                /\D/g,
                                ''
                            )
                            .slice(
                                0,
                                4
                            );
                }
            );
        }


        /* =========================================================
           PAYMENT BACK BUTTON
        ========================================================== */

        if (
            backButton
        ) {

            backButton.addEventListener(
                'click',
                function () {

                    if (
                        window.history.length
                        >
                        1
                    ) {

                        window.history.back();


                        return;
                    }


                    const fallbackUrl =
                        backButton
                            .dataset
                            .fallbackUrl

                        ||

                        'movies.php';


                    window.location.href =
                        fallbackUrl;
                }
            );
        }


        /* =========================================================
           PAYMENT FORM SUBMIT
        ========================================================== */

        if (
            paymentForm
        ) {

            paymentForm.addEventListener(
                'submit',
                function (
                    event
                ) {

                    /* =============================================
                       BROWSER VALIDATION
                    ============================================== */

                    if (
                        !paymentForm.checkValidity()
                    ) {

                        event.preventDefault();


                        paymentForm.reportValidity();


                        return;
                    }


                    /* =============================================
                       DO NOT PREVENT NORMAL POST

                       PHP needs the POST to:
                       - validate payment
                       - create booking
                       - create booking_seats
                       - create payment
                       - mark seats Booked
                    ============================================== */


                    if (
                        payButton
                    ) {

                        payButton.disabled =
                            true;


                        payButton.innerHTML =
                            '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>'
                            +
                            'Processing Mock Payment...';
                    }
                }
            );
        }


        /* =========================================================
           BROWSER BACK / FORWARD

           If browser restores payment.php from cache,
           don't leave Pay button disabled.
        ========================================================== */

        window.addEventListener(
            'pageshow',
            function () {

                if (
                    payButton
                ) {

                    payButton.disabled =
                        false;


                    if (
                        originalPayButtonHtml
                        !==
                        ''
                    ) {

                        payButton.innerHTML =
                            originalPayButtonHtml;
                    }
                }


                updatePaymentFields();
            }
        );


        /* =========================================================
           INITIAL
        ========================================================== */

        updatePaymentFields();

    }
);