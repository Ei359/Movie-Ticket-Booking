(function () {

    'use strict';


    /* =========================================
       CANCEL BOOKING
    ========================================== */

    const cancelButtons =
        document.querySelectorAll(
            '.cancel-booking-btn'
        );


    cancelButtons.forEach(function (button) {

        button.addEventListener(
            'click',
            function (event) {

                const confirmed =
                    confirm(
                        'Are you sure you want to cancel this booking?'
                    );


                if (!confirmed) {

                    event.preventDefault();

                }

            }
        );

    });



    /* =========================================
       DOWNLOAD VISUAL TICKET
    ========================================== */

    const downloadButtons =
        document.querySelectorAll(
            '.download-ticket-btn'
        );


    downloadButtons.forEach(function (button) {

        button.addEventListener(
            'click',
            function () {

                const bookingId =
                    button.dataset.bookingId || '';

                const movie =
                    button.dataset.movie || '';

                const hall =
                    button.dataset.hall || '';

                const showDate =
                    button.dataset.date || '';

                const showTime =
                    button.dataset.time || '';

                const seats =
                    button.dataset.seats || '';

                const guests =
                    button.dataset.guests || '';

                const amount =
                    button.dataset.amount || '0';

                const status =
                    button.dataset.status || 'Confirmed';


                createTicketImage(
                    bookingId,
                    movie,
                    hall,
                    showDate,
                    showTime,
                    seats,
                    guests,
                    amount,
                    status
                );

            }
        );

    });



    /* =========================================
       CREATE TICKET IMAGE
    ========================================== */

    function createTicketImage(
        bookingId,
        movie,
        hall,
        showDate,
        showTime,
        seats,
        guests,
        amount,
        status
    ) {

        const canvas =
            document.createElement('canvas');


        canvas.width = 900;
        canvas.height = 1350;


        const ctx =
            canvas.getContext('2d');


        /* =====================================
           BACKGROUND
        ====================================== */

        ctx.fillStyle = '#f3f4f6';

        ctx.fillRect(
            0,
            0,
            canvas.width,
            canvas.height
        );


        /* =====================================
           MAIN TICKET CARD
        ====================================== */

        drawRoundedRect(
            ctx,
            70,
            70,
            760,
            1210,
            35,
            '#ffffff'
        );


        /* =====================================
           HEADER
        ====================================== */

        ctx.textAlign = 'center';


        ctx.fillStyle = '#111827';

        ctx.font =
            'bold 48px Arial';

        ctx.fillText(
            'CINEBOOK',
            450,
            155
        );


        ctx.fillStyle = '#6b7280';

        ctx.font =
            '24px Arial';

        ctx.fillText(
            'MOVIE TICKET',
            450,
            200
        );


        /* =====================================
           SUCCESS ICON
        ====================================== */

        ctx.beginPath();

        ctx.arc(
            450,
            285,
            55,
            0,
            Math.PI * 2
        );

        ctx.fillStyle = '#16a34a';

        ctx.fill();


        ctx.fillStyle = '#ffffff';

        ctx.font =
            'bold 50px Arial';

        ctx.fillText(
            '✓',
            450,
            303
        );


        ctx.fillStyle = '#16a34a';

        ctx.font =
            'bold 28px Arial';

        ctx.fillText(
            status,
            450,
            380
        );


        /* =====================================
           TOTAL AMOUNT
        ====================================== */

        ctx.fillStyle = '#6b7280';

        ctx.font =
            '22px Arial';

        ctx.fillText(
            'TOTAL AMOUNT',
            450,
            435
        );


        ctx.fillStyle = '#111827';

        ctx.font =
            'bold 52px Arial';


        const formattedAmount =
            Number(amount).toLocaleString();


        ctx.fillText(
            formattedAmount + ' MMK',
            450,
            495
        );


        /* =====================================
           DIVIDER
        ====================================== */

        drawDashedLine(
            ctx,
            130,
            550,
            770,
            550
        );


        /* =====================================
           DETAILS
        ====================================== */

        let y = 615;


        drawRow(
            ctx,
            'Booking ID',
            '#' + bookingId,
            y
        );


        y += 75;


        drawRow(
            ctx,
            'Movie',
            movie,
            y
        );


        y += 75;


        drawRow(
            ctx,
            'Cinema Hall',
            hall,
            y
        );


        y += 75;


        drawRow(
            ctx,
            'Show Date',
            showDate,
            y
        );


        y += 75;


        drawRow(
            ctx,
            'Show Time',
            showTime,
            y
        );


        y += 75;


        drawRow(
            ctx,
            'Seats',
            seats,
            y
        );


        y += 75;


        drawRow(
            ctx,
            'Guests',
            guests,
            y
        );


        /* =====================================
           SECOND DIVIDER
        ====================================== */

        drawDashedLine(
            ctx,
            130,
            1140,
            770,
            1140
        );


        /* =====================================
           FOOTER
        ====================================== */

        ctx.textAlign = 'center';


        ctx.fillStyle = '#111827';

        ctx.font =
            'bold 22px Arial';

        ctx.fillText(
            'Thank you for choosing CineBook',
            450,
            1200
        );


        ctx.fillStyle = '#6b7280';

        ctx.font =
            '18px Arial';

        ctx.fillText(
            'Please present this ticket at the cinema.',
            450,
            1238
        );


        /* =====================================
           DOWNLOAD PNG
        ====================================== */

        const link =
            document.createElement('a');


        link.download =
            'CineBook_Ticket_'
            + bookingId
            + '.png';


        link.href =
            canvas.toDataURL(
                'image/png'
            );


        document.body.appendChild(
            link
        );


        link.click();


        link.remove();

    }



    /* =========================================
       DRAW DETAIL ROW
    ========================================== */

    function drawRow(
        ctx,
        label,
        value,
        y
    ) {

        ctx.textAlign = 'left';


        ctx.fillStyle = '#6b7280';

        ctx.font =
            '21px Arial';


        ctx.fillText(
            label,
            140,
            y
        );


        ctx.textAlign = 'right';


        ctx.fillStyle = '#111827';

        ctx.font =
            'bold 22px Arial';


        let displayValue =
            String(value);


        if (
            displayValue.length > 28
        ) {

            displayValue =
                displayValue.substring(
                    0,
                    25
                )
                + '...';

        }


        ctx.fillText(
            displayValue,
            760,
            y
        );

    }



    /* =========================================
       DASHED LINE
    ========================================== */

    function drawDashedLine(
        ctx,
        x1,
        y1,
        x2,
        y2
    ) {

        ctx.beginPath();


        ctx.setLineDash([
            10,
            10
        ]);


        ctx.moveTo(
            x1,
            y1
        );


        ctx.lineTo(
            x2,
            y2
        );


        ctx.strokeStyle =
            '#d1d5db';


        ctx.lineWidth = 2;


        ctx.stroke();


        ctx.setLineDash([]);

    }



    /* =========================================
       ROUNDED RECTANGLE
    ========================================== */

    function drawRoundedRect(
        ctx,
        x,
        y,
        width,
        height,
        radius,
        color
    ) {

        ctx.beginPath();


        ctx.moveTo(
            x + radius,
            y
        );


        ctx.lineTo(
            x + width - radius,
            y
        );


        ctx.quadraticCurveTo(
            x + width,
            y,
            x + width,
            y + radius
        );


        ctx.lineTo(
            x + width,
            y + height - radius
        );


        ctx.quadraticCurveTo(
            x + width,
            y + height,
            x + width - radius,
            y + height
        );


        ctx.lineTo(
            x + radius,
            y + height
        );


        ctx.quadraticCurveTo(
            x,
            y + height,
            x,
            y + height - radius
        );


        ctx.lineTo(
            x,
            y + radius
        );


        ctx.quadraticCurveTo(
            x,
            y,
            x + radius,
            y
        );


        ctx.closePath();


        ctx.fillStyle = color;


        ctx.fill();

    }

})();