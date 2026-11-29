"use strict";

/*
=========================================================
 CINEBOOK - REGISTRATION SUCCESS POPUP
=========================================================
=========================================================
*/

(function () {

    /*
    =====================================================
    WAIT FOR PAGE
    =====================================================
    */

    function initializeRegistrationSuccess() {

        /*
        =================================================
        CHECK REGISTRATION STATUS
        =================================================
        */

        if (
            typeof registrationSuccess === "undefined" ||
            !registrationSuccess
        ) {
            return;
        }


        /*
        =================================================
        CUSTOMER NAME
        =================================================
        */

        const customerName =
            typeof registeredName !== "undefined" &&
            registeredName
                ? String(registeredName).trim()
                : "New Member";


        /*
        =================================================
        REMOVE EXISTING ALERT
        =================================================
        */

        const existingAlert =
            document.getElementById(
                "cinebookRegistrationSuccess"
            );


        if (existingAlert) {

            existingAlert.remove();

        }


        /*
        =================================================
        CREATE ALERT
        =================================================
        */

        const alertBox =
            document.createElement("div");


        alertBox.id =
            "cinebookRegistrationSuccess";


        alertBox.setAttribute(
            "role",
            "alert"
        );


        alertBox.setAttribute(
            "aria-live",
            "polite"
        );


        /*
        =================================================
        MAIN STYLE
        =================================================
        */

        Object.assign(
            alertBox.style,
            {

                position: "fixed",

                top: "85px",

                left: "50%",

                width: "min(92vw, 520px)",

                zIndex: "99999",

                background:
                    "var(--bs-body-bg, #212529)",

                color:
                    "var(--bs-body-color, #f8f9fa)",

                border:
                    "1px solid rgba(255, 193, 7, 0.55)",

                borderRadius: "18px",

                boxShadow:
                    "0 18px 50px rgba(0, 0, 0, 0.30)",

                padding: "20px",

                opacity: "0",

                transform:
                    "translate(-50%, -25px)",

                transition:
                    "opacity 0.4s ease, transform 0.4s ease",

                overflow: "hidden"

            }
        );


        /*
        =================================================
        ESCAPE CUSTOMER NAME
        Prevent HTML injection.
        =================================================
        */

        function escapeHTML(value) {

            const temporaryElement =
                document.createElement("div");


            temporaryElement.textContent =
                value;


            return temporaryElement.innerHTML;

        }


        /*
        =================================================
        ALERT HTML
        =================================================
        */

        alertBox.innerHTML = `

            <div
                style="
                    display:flex;
                    align-items:flex-start;
                    gap:15px;
                "
            >

                <!-- SUCCESS ICON -->

                <div
                    style="
                        width:50px;
                        height:50px;
                        min-width:50px;
                        border-radius:50%;
                        display:flex;
                        align-items:center;
                        justify-content:center;
                        background:rgba(25,135,84,.14);
                        color:#198754;
                        font-size:23px;
                    "
                    aria-hidden="true"
                >

                    <i
                        class="fa-solid fa-circle-check"
                    ></i>

                </div>


                <!-- MESSAGE -->

                <div
                    style="
                        flex:1;
                        min-width:0;
                    "
                >

                    <div
                        style="
                            font-size:18px;
                            font-weight:700;
                            line-height:1.35;
                            margin-bottom:6px;
                        "
                    >

                        Welcome to CineBook! 

                    </div>


                    <div
                        style="
                            font-size:14px;
                            line-height:1.55;
                            opacity:.92;
                        "
                    >

                        Your account has been created
                        successfully,
                        <strong>
                            ${escapeHTML(customerName)}
                        </strong>!

                    </div>


                    <div
                        style="
                            font-size:13px;
                            line-height:1.5;
                            opacity:.70;
                            margin-top:5px;
                        "
                    >

                        You're now signed in and ready
                        to book your favourite movies. 

                    </div>

                </div>


                <!-- CLOSE BUTTON -->

                <button
                    type="button"
                    id="cinebookRegistrationClose"
                    aria-label="Close notification"
                    title="Close"
                    style="
                        border:0;
                        background:transparent;
                        color:inherit;
                        opacity:.60;
                        font-size:23px;
                        line-height:1;
                        cursor:pointer;
                        padding:0;
                        margin:0;
                    "
                >

                    &times;

                </button>

            </div>


            <!-- PROGRESS BAR -->

            <div
                style="
                    height:3px;
                    width:100%;
                    background:rgba(255,193,7,.14);
                    border-radius:20px;
                    overflow:hidden;
                    margin-top:17px;
                "
            >

                <div
                    id="cinebookRegistrationProgress"
                    style="
                        width:100%;
                        height:100%;
                        background:#ffc107;
                        transform-origin:left center;
                        transform:scaleX(1);
                    "
                ></div>

            </div>

        `;


        /*
        =================================================
        ADD ALERT TO PAGE
        =================================================
        */

        document.body.appendChild(
            alertBox
        );


        /*
        =================================================
        SHOW ANIMATION
        =================================================
        */

        requestAnimationFrame(
            function () {

                alertBox.style.opacity =
                    "1";

                alertBox.style.transform =
                    "translate(-50%, 0)";

            }
        );


        /*
        =================================================
        DISPLAY TIME
        8 SECONDS
        =================================================
        */

        const displayDuration =
            8000;


        /*
        =================================================
        PROGRESS BAR
        =================================================
        */

        const progressBar =
            document.getElementById(
                "cinebookRegistrationProgress"
            );


        if (progressBar) {

            progressBar.style.transition =
                `transform ${displayDuration}ms linear`;


            requestAnimationFrame(
                function () {

                    progressBar.style.transform =
                        "scaleX(0)";

                }
            );

        }


        /*
        =================================================
        CLOSE FUNCTION
        =================================================
        */

        let closing =
            false;


        function closeNotification() {

            /*
            Prevent double execution.
            */

            if (closing) {

                return;

            }


            closing = true;


            /*
            Fade out.
            */

            alertBox.style.opacity =
                "0";


            alertBox.style.transform =
                "translate(-50%, -25px)";


            /*
            Remove from DOM.
            */

            setTimeout(
                function () {

                    if (
                        alertBox &&
                        alertBox.parentNode
                    ) {

                        alertBox.remove();

                    }

                },
                400
            );

        }


        /*
        =================================================
        CLOSE BUTTON
        =================================================
        */

        const closeButton =
            document.getElementById(
                "cinebookRegistrationClose"
            );


        if (closeButton) {

            closeButton.addEventListener(
                "click",
                closeNotification
            );

        }


        /*
        =================================================
        AUTOMATIC CLOSE
        =================================================
        */

        setTimeout(
            closeNotification,
            displayDuration
        );

    }


    /*
    =====================================================
    START AFTER DOM IS READY
    =====================================================
    */

    if (
        document.readyState === "loading"
    ) {

        document.addEventListener(
            "DOMContentLoaded",
            initializeRegistrationSuccess
        );

    } else {

        initializeRegistrationSuccess();

    }

})();