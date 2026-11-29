document.addEventListener(
    'DOMContentLoaded',
    function () {

        const countElement =
            document.getElementById(
                'selectedSeatCount'
            );


        const guestElement =
            document.getElementById(
                'selectedGuestCount'
            );


        const listElement =
            document.getElementById(
                'selectedSeatList'
            );


        const totalElement =
            document.getElementById(
                'bookingTotal'
            );


        const confirmButton =
            document.getElementById(
                'confirmBookingButton'
            );


        const confirmButtonText =
            document.getElementById(
                'confirmBookingButtonText'
            );


        const bookingForm =
            document.getElementById(
                'bookingForm'
            );


        const historyBackButton =
            document.getElementById(
                'historyBackButton'
            );


        const maxUnits = 10;


        const originalButtonText =
            confirmButtonText
                ? confirmButtonText
                    .textContent
                    .trim()
                : 'Proceed';


        /* =========================================================
           EACH SHOWTIME HAS ITS OWN SAVED SELECTION
        ========================================================== */

        const seatHistoryKey =
            'cinebook_booking_seats:'
            +
            window.location.pathname
            +
            window.location.search;


        /* =========================================================
           MONEY
        ========================================================== */

        function money(value) {

            const amount =
                Number(value)
                ||
                0;


            return (
                amount.toLocaleString(
                    'en-US',
                    {
                        maximumFractionDigits:
                            0
                    }
                )
                +
                ' MMK'
            );
        }


        /* =========================================================
           GET SEATS
        ========================================================== */

        function getSeatCheckboxes() {

            return Array.from(
                document.querySelectorAll(
                    '.seat-checkbox'
                )
            );
        }


        function getSelectedSeats() {

            return getSeatCheckboxes()
                .filter(
                    function (
                        checkbox
                    ) {

                        return checkbox.checked;
                    }
                );
        }


        /* =========================================================
           SAVE SEATS FOR BACK / FORWARD
        ========================================================== */

        function saveSelectedSeatsToHistory() {

            try {

                const selectedSeatIds =
                    getSelectedSeats()
                        .map(
                            function (
                                checkbox
                            ) {

                                return String(
                                    checkbox.value
                                );
                            }
                        );


                if (
                    selectedSeatIds.length
                    ===
                    0
                ) {

                    sessionStorage.removeItem(
                        seatHistoryKey
                    );


                    return;
                }


                sessionStorage.setItem(
                    seatHistoryKey,

                    JSON.stringify(
                        selectedSeatIds
                    )
                );


            } catch (
                error
            ) {

                /* Ignore storage errors */
            }
        }


        /* =========================================================
           RESTORE SEATS
        ========================================================== */

        function restoreSelectedSeatsFromHistory() {

            const allSeats =
                getSeatCheckboxes();


            if (
                allSeats.length
                ===
                0
            ) {

                return;
            }


            /*
             * If PHP already restored seats after login,
             * PHP gets priority.
             */

            const alreadyChecked =
                allSeats.some(
                    function (
                        checkbox
                    ) {

                        return checkbox.checked;
                    }
                );


            if (
                alreadyChecked
            ) {

                saveSelectedSeatsToHistory();

                return;
            }


            try {

                const saved =
                    sessionStorage.getItem(
                        seatHistoryKey
                    );


                if (!saved) {
                    return;
                }


                const savedIds =
                    JSON.parse(
                        saved
                    );


                if (
                    !Array.isArray(
                        savedIds
                    )
                ) {

                    return;
                }


                const savedSet =
                    new Set(
                        savedIds.map(
                            function (
                                id
                            ) {

                                return String(
                                    id
                                );
                            }
                        )
                    );


                allSeats.forEach(
                    function (
                        checkbox
                    ) {

                        checkbox.checked =
                            savedSet.has(
                                String(
                                    checkbox.value
                                )
                            );
                    }
                );


            } catch (
                error
            ) {

                /* Ignore invalid saved data */
            }
        }


        /* =========================================================
           SEAT SORT
        ========================================================== */

        function splitSeatNumber(
            seatNumber
        ) {

            const value =
                String(
                    seatNumber
                    ||
                    ''
                )
                .trim()
                .toUpperCase();


            const match =
                value.match(
                    /^([A-Z]+)(\d+)$/
                );


            if (!match) {

                return {

                    row:
                        value,

                    number:
                        0

                };
            }


            return {

                row:
                    match[1],

                number:
                    Number(
                        match[2]
                    )
                    ||
                    0

            };
        }


        function sortSelectedSeats(
            seats
        ) {

            return seats
                .slice()
                .sort(
                    function (
                        first,
                        second
                    ) {

                        const a =
                            splitSeatNumber(
                                first.dataset
                                    .seatNumber
                            );


                        const b =
                            splitSeatNumber(
                                second.dataset
                                    .seatNumber
                            );


                        if (
                            a.row
                            !==
                            b.row
                        ) {

                            return a.row
                                .localeCompare(
                                    b.row
                                );
                        }


                        return (
                            a.number
                            -
                            b.number
                        );
                    }
                );
        }


        /* =========================================================
           SEAT VISUAL
        ========================================================== */

        function updateSeatVisual(
            checkbox
        ) {

            if (!checkbox) {
                return;
            }


            const label =
                document.querySelector(
                    'label[for="'
                    +
                    checkbox.id
                    +
                    '"]'
                );


            if (!label) {
                return;
            }


            const icon =
                label.querySelector(
                    '.seat-icon'
                );


            if (!icon) {
                return;
            }


            const normalIcon =
                checkbox.dataset
                    .seatIcon

                ||

                'fa-chair';


            icon.classList.remove(
                'fa-chair',
                'fa-couch',
                'fa-check'
            );


            if (
                checkbox.checked
            ) {

                icon.classList.add(
                    'fa-check'
                );


                label.setAttribute(
                    'aria-pressed',
                    'true'
                );


            } else {

                icon.classList.add(
                    normalIcon
                );


                label.setAttribute(
                    'aria-pressed',
                    'false'
                );
            }
        }


        function syncAllSeatVisuals() {

            getSeatCheckboxes()
                .forEach(
                    function (
                        checkbox
                    ) {

                        updateSeatVisual(
                            checkbox
                        );
                    }
                );
        }


        /* =========================================================
           EMPTY SUMMARY
        ========================================================== */

        function createEmptySummary() {

            const wrapper =
                document.createElement(
                    'div'
                );


            wrapper.className =
                'text-center text-body-secondary small py-3';


            const icon =
                document.createElement(
                    'i'
                );


            icon.className =
                'fa-solid fa-chair d-block mb-2';


            const text =
                document.createElement(
                    'span'
                );


            text.textContent =
                'Select an available seat.';


            wrapper.appendChild(
                icon
            );


            wrapper.appendChild(
                text
            );


            return wrapper;
        }


        /* =========================================================
           SUMMARY ITEM
        ========================================================== */

        function createSeatSummary(
            seatNumber,
            seatType,
            capacity,
            price,
            seatIcon
        ) {

            const wrapper =
                document.createElement(
                    'div'
                );


            wrapper.className =
                'bg-body border border-secondary-subtle rounded-3 px-3 py-2';


            const row =
                document.createElement(
                    'div'
                );


            row.className =
                'd-flex justify-content-between align-items-center gap-3';


            const left =
                document.createElement(
                    'div'
                );


            left.className =
                'd-flex align-items-center gap-2';


            const iconBox =
                document.createElement(
                    'span'
                );


            iconBox.className =
                'badge bg-warning-subtle text-warning-emphasis rounded-circle p-2';


            const icon =
                document.createElement(
                    'i'
                );


            icon.className =
                'fa-solid '
                +
                (
                    seatIcon
                    ||
                    'fa-chair'
                );


            iconBox.appendChild(
                icon
            );


            const info =
                document.createElement(
                    'div'
                );


            const title =
                document.createElement(
                    'div'
                );


            title.className =
                'fw-bold font-monospace';


            title.textContent =
                seatNumber;


            const meta =
                document.createElement(
                    'div'
                );


            meta.className =
                'small text-body-secondary';


            meta.textContent =
                seatType
                +
                ' · '
                +
                capacity
                +
                (
                    capacity === 1
                        ? ' guest'
                        : ' guests'
                );


            info.appendChild(
                title
            );


            info.appendChild(
                meta
            );


            left.appendChild(
                iconBox
            );


            left.appendChild(
                info
            );


            const priceBox =
                document.createElement(
                    'strong'
                );


            priceBox.className =
                'text-warning text-nowrap';


            priceBox.textContent =
                money(
                    price
                );


            row.appendChild(
                left
            );


            row.appendChild(
                priceBox
            );


            wrapper.appendChild(
                row
            );


            return wrapper;
        }


        /* =========================================================
           BUTTON
        ========================================================== */

        function updateConfirmButton(
            selectedCount
        ) {

            if (!confirmButton) {
                return;
            }


            confirmButton.disabled =
                selectedCount
                ===
                0;


            confirmButton.setAttribute(

                'aria-disabled',

                selectedCount === 0
                    ? 'true'
                    : 'false'
            );


            if (!confirmButtonText) {
                return;
            }


            confirmButtonText.textContent =
                selectedCount > 0

                    ? originalButtonText
                        +
                        ' · '
                        +
                        selectedCount

                    : originalButtonText;
        }


        /* =========================================================
           UPDATE SUMMARY
        ========================================================== */

        function updateBookingSummary(
            changedSeat = null
        ) {

            let selectedSeats =
                getSelectedSeats();


            if (
                selectedSeats.length
                >
                maxUnits
            ) {

                if (
                    changedSeat
                ) {

                    changedSeat.checked =
                        false;
                }


                selectedSeats =
                    getSelectedSeats();


                window.alert(
                    'You can select a maximum of 10 seat units.'
                );
            }


            syncAllSeatVisuals();


            selectedSeats =
                sortSelectedSeats(
                    selectedSeats
                );


            let guestCount =
                0;


            let totalPrice =
                0;


            if (
                listElement
            ) {

                listElement.innerHTML =
                    '';
            }


            selectedSeats.forEach(
                function (
                    checkbox
                ) {

                    const seatNumber =
                        checkbox.dataset
                            .seatNumber

                        ||

                        'Seat';


                    const seatType =
                        checkbox.dataset
                            .seatType

                        ||

                        'Single';


                    const rawCapacity =
                        Number(
                            checkbox.dataset
                                .capacity
                        );


                    const capacity =
                        Number.isFinite(
                            rawCapacity
                        )

                        &&

                        rawCapacity > 0

                            ? rawCapacity

                            : 1;


                    const rawPrice =
                        Number(
                            checkbox.dataset
                                .price
                        );


                    const price =
                        Number.isFinite(
                            rawPrice
                        )

                        &&

                        rawPrice >= 0

                            ? rawPrice

                            : 0;


                    const seatIcon =
                        checkbox.dataset
                            .seatIcon

                        ||

                        (
                            capacity > 1

                                ? 'fa-couch'

                                : 'fa-chair'
                        );


                    guestCount +=
                        capacity;


                    totalPrice +=
                        price;


                    if (
                        listElement
                    ) {

                        listElement
                            .appendChild(

                                createSeatSummary(
                                    seatNumber,
                                    seatType,
                                    capacity,
                                    price,
                                    seatIcon
                                )

                            );
                    }
                }
            );


            if (
                selectedSeats.length
                ===
                0

                &&

                listElement
            ) {

                listElement.appendChild(
                    createEmptySummary()
                );
            }


            if (
                countElement
            ) {

                countElement.textContent =
                    String(
                        selectedSeats.length
                    );
            }


            if (
                guestElement
            ) {

                guestElement.textContent =
                    String(
                        guestCount
                    );
            }


            if (
                totalElement
            ) {

                totalElement.textContent =
                    money(
                        totalPrice
                    );
            }


            updateConfirmButton(
                selectedSeats.length
            );


            saveSelectedSeatsToHistory();
        }


        /* =========================================================
           BACK
        ========================================================== */

        if (
            historyBackButton
        ) {

            historyBackButton.addEventListener(
                'click',
                function () {

                    saveSelectedSeatsToHistory();


                    if (
                        window.history.length
                        >
                        1
                    ) {

                        window.history.back();

                        return;
                    }


                    const fallbackUrl =
                        historyBackButton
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
           CHANGE
        ========================================================== */

        document.addEventListener(
            'change',
            function (
                event
            ) {

                const target =
                    event.target;


                if (
                    !target

                    ||

                    !target.classList

                    ||

                    !target.classList
                        .contains(
                            'seat-checkbox'
                        )
                ) {

                    return;
                }


                updateSeatVisual(
                    target
                );


                updateBookingSummary(
                    target
                );
            }
        );


        /* =========================================================
           TOOLTIPS
        ========================================================== */

        if (
            typeof bootstrap
            !==
            'undefined'

            &&

            bootstrap.Tooltip
        ) {

            document
                .querySelectorAll(
                    '[data-bs-toggle="tooltip"]'
                )
                .forEach(
                    function (
                        element
                    ) {

                        new bootstrap.Tooltip(
                            element,
                            {
                                trigger:
                                    'hover focus'
                            }
                        );
                    }
                );
        }


        /* =========================================================
           SUBMIT
        ========================================================== */

        if (
            bookingForm
        ) {

            bookingForm.addEventListener(
                'submit',
                function (
                    event
                ) {

                    const selectedSeats =
                        getSelectedSeats();


                    if (
                        selectedSeats.length
                        ===
                        0
                    ) {

                        event.preventDefault();


                        updateBookingSummary();


                        return;
                    }


                    saveSelectedSeatsToHistory();


                    /*
                     * IMPORTANT:
                     * Do not preventDefault here.
                     *
                     * Guest:
                     * booking.php -> login.php
                     *
                     * Logged in:
                     * booking.php -> payment.php
                     */


                    if (
                        confirmButton
                    ) {

                        confirmButton.disabled =
                            true;


                        confirmButton.innerHTML =
                            '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>'
                            +
                            'Processing...';
                    }
                }
            );
        }


        /* =========================================================
           INITIAL
        ========================================================== */

        restoreSelectedSeatsFromHistory();


        syncAllSeatVisuals();


        updateBookingSummary();


        window.addEventListener(
            'pageshow',
            function () {

                restoreSelectedSeatsFromHistory();


                syncAllSeatVisuals();


                updateBookingSummary();
            }
        );

    }
);