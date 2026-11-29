<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


include 'includes/header.php';
include 'includes/navbar.php';

?>


<main class="bg-body-tertiary min-vh-100 py-5">


    <div class="container">
        <!-- =====================================================
     TOP BACK BUTTON
===================================================== -->

        <div class="mb-4">


            <a href="javascript:history.back();"

                class="
btn
btn-warning
rounded-circle
shadow-sm
d-inline-flex
align-items-center
justify-content-center
"

                style="
width:50px;
height:50px;
"

                title="Go Back">


                <i class="
fa-solid
fa-arrow-left
"></i>


            </a>


        </div>


        <!-- =====================================================
     HERO SECTION
=====================================================
-->

        <section class="
card
border-0
shadow-lg
rounded-4
overflow-hidden
mb-5
">


            <div class="card-body p-4 p-md-5">


                <div class="row align-items-center g-5">



                    <!-- LEFT CONTENT -->

                    <div class="col-lg-8">



                        <span class="
badge
bg-warning-subtle
text-warning-emphasis
rounded-pill
px-4
py-2
mb-3
">


                            <i class="
fa-solid
fa-shield-halved
me-2
"></i>


                            CineBook Privacy Centre


                        </span>





                        <h1 class="
display-4
fw-bold
text-body
">


                            Your Privacy.
                            <br>

                            Your Tickets.
                            <br>

                            Your Cinema Experience.


                        </h1>





                        <p class="
lead
text-body-secondary
mt-3
">


                            CineBook protects your personal information,
                            booking records and account security while
                            providing a safe online movie booking experience.


                        </p>





                        <div class="
d-flex
flex-wrap
gap-2
mt-4
">


                            <span class="
badge
bg-success-subtle
text-success-emphasis
rounded-pill
px-3
py-2
">


                                <i class="
fa-solid
fa-lock
me-1
"></i>


                                Secure Account


                            </span>




                            <span class="
badge
bg-primary-subtle
text-primary-emphasis
rounded-pill
px-3
py-2
">


                                <i class="
fa-solid
fa-ticket
me-1
"></i>


                                Protected Booking


                            </span>





                            <span class="
badge
bg-warning-subtle
text-warning-emphasis
rounded-pill
px-3
py-2
">


                                <i class="
fa-solid
fa-user-shield
me-1
"></i>


                                User Control


                            </span>



                        </div>


                    </div>






                    <!-- RIGHT ICON -->


                    <div class="col-lg-4 text-center">


                        <div class="
bg-warning-subtle
text-warning-emphasis
rounded-circle
d-inline-flex
align-items-center
justify-content-center
p-5
shadow-sm
">


                            <i class="
fa-solid
fa-film
fa-4x
"></i>


                        </div>





                        <div class="
mt-4
">


                            <span class="
badge
bg-success
rounded-pill
px-4
py-2
">


                                <i class="
fa-solid
fa-circle-check
me-2
"></i>


                                Privacy Protected


                            </span>


                        </div>




                        <p class="
small
text-body-secondary
mt-3
">


                            Safe • Simple • Reliable Cinema Booking


                        </p>



                    </div>



                </div>


            </div>


        </section>





        <!-- =====================================================
     PRIVACY SCORE
=====================================================
-->


        <section class="
card
border-0
shadow-sm
rounded-4
mb-5
">


            <div class="card-body p-4 p-md-5">


                <div class="row align-items-center g-4">



                    <div class="col-md-4 text-center">


                        <div class="
display-3
fw-bold
text-success
">

                            100%

                        </div>


                        <p class="
text-body-secondary
mb-0
">

                            Privacy Commitment

                        </p>



                    </div>





                    <div class="col-md-8">


                        <h3 class="fw-bold mb-4">


                            <i class="
fa-solid
fa-circle-check
text-success
me-2
"></i>


                            CineBook Privacy Promise


                        </h3>





                        <div class="row g-3">



                            <div class="col-md-6">


                                <div class="
border
rounded-4
p-3
h-100
">


                                    <i class="
fa-solid
fa-user-lock
text-warning
me-2
"></i>


                                    Account Security


                                </div>


                            </div>





                            <div class="col-md-6">


                                <div class="
border
rounded-4
p-3
h-100
">


                                    <i class="
fa-solid
fa-ticket
text-warning
me-2
"></i>


                                    Booking Protection


                                </div>


                            </div>





                            <div class="col-md-6">


                                <div class="
border
rounded-4
p-3
h-100
">


                                    <i class="
fa-solid
fa-database
text-warning
me-2
"></i>


                                    Secure Data Handling


                                </div>


                            </div>





                            <div class="col-md-6">


                                <div class="
border
rounded-4
p-3
h-100
">


                                    <i class="
fa-solid
fa-user-check
text-warning
me-2
"></i>


                                    User Control


                                </div>


                            </div>




                        </div>



                    </div>



                </div>


            </div>


        </section>

        <!-- =====================================================
     PRIVACY AREAS
=====================================================
-->


        <section class="
card
border-0
shadow-sm
rounded-4
mb-5
">


            <div class="card-body p-4 p-md-5">



                <h2 class="fw-bold mb-4">


                    <i class="
fa-solid
fa-layer-group
text-warning
me-2
"></i>


                    Your Privacy Protection


                </h2>





                <div class="row g-4">



                    <?php


                    $privacyCards = [


                        [

                            "fa-user-shield",

                            "Account Protection",

                            "Your personal account details are securely managed.",

                            "primary"

                        ],



                        [

                            "fa-ticket",

                            "Ticket Security",

                            "Movie and booking information is protected.",

                            "warning"

                        ],



                        [

                            "fa-database",

                            "Data Safety",

                            "Customer information is handled responsibly.",

                            "success"

                        ],



                        [

                            "fa-user-check",

                            "Privacy Control",

                            "You have control over your personal information.",

                            "danger"

                        ]

                    ];





                    foreach ($privacyCards as $card) {


                    ?>



                        <div class="
col-md-6
col-lg-3
">


                            <div class="
card
border-0
shadow-sm
rounded-4
h-100
">



                                <div class="
card-body
text-center
p-4
">



                                    <div class="
bg-<?= $card[3] ?>-subtle
text-<?= $card[3] ?>-emphasis
rounded-circle
d-inline-flex
p-4
mb-3
">


                                        <i class="
fa-solid
<?= $card[0] ?>
fa-xl
"></i>


                                    </div>





                                    <h5 class="
fw-bold
">


                                        <?= $card[1] ?>


                                    </h5>





                                    <p class="
small
text-body-secondary
">


                                        <?= $card[2] ?>


                                    </p>





                                    <span class="
badge
bg-success-subtle
text-success-emphasis
rounded-pill
">


                                        <i class="
fa-solid
fa-circle-check
me-1
"></i>


                                        Active


                                    </span>




                                </div>


                            </div>


                        </div>



                    <?php

                    }

                    ?>



                </div>



            </div>


        </section>









        <!-- =====================================================
     BOOKING SECURITY JOURNEY
=====================================================
-->



        <section class="
card
border-0
shadow-sm
rounded-4
mb-5
">


            <div class="
card-body
p-4
p-md-5
">



                <h2 class="
fw-bold
text-center
mb-5
">


                    <i class="
fa-solid
fa-route
text-warning
me-2
"></i>


                    Your Secure Booking Journey


                </h2>






                <div class="
row
g-4
text-center
">





                    <div class="col-md-3">


                        <div class="
bg-primary-subtle
text-primary-emphasis
rounded-circle
d-inline-flex
p-4
mb-3
">


                            <i class="
fa-solid
fa-user-plus
fa-2x
"></i>


                        </div>



                        <h5 class="fw-bold">

                            Create Account

                        </h5>


                        <p class="
small
text-body-secondary
">


                            Your account information is securely stored.


                        </p>


                    </div>







                    <div class="col-md-3">


                        <div class="
bg-warning-subtle
text-warning-emphasis
rounded-circle
d-inline-flex
p-4
mb-3
">


                            <i class="
fa-solid
fa-film
fa-2x
"></i>


                        </div>



                        <h5 class="fw-bold">

                            Choose Movie

                        </h5>


                        <p class="
small
text-body-secondary
">


                            Movie and showtime information is processed safely.


                        </p>


                    </div>







                    <div class="col-md-3">


                        <div class="
bg-success-subtle
text-success-emphasis
rounded-circle
d-inline-flex
p-4
mb-3
">


                            <i class="
fa-solid
fa-chair
fa-2x
"></i>


                        </div>



                        <h5 class="fw-bold">

                            Select Seat

                        </h5>


                        <p class="
small
text-body-secondary
">


                            Seat information helps prevent booking conflicts.


                        </p>


                    </div>







                    <div class="col-md-3">


                        <div class="
bg-danger-subtle
text-danger-emphasis
rounded-circle
d-inline-flex
p-4
mb-3
">


                            <i class="
fa-solid
fa-ticket
fa-2x
"></i>


                        </div>



                        <h5 class="fw-bold">

                            Receive Ticket

                        </h5>


                        <p class="
small
text-body-secondary
">


                            Your ticket confirmation is safely provided.


                        </p>


                    </div>





                </div>


            </div>


        </section>









        <!-- =====================================================
     SECURITY FEATURES
=====================================================
-->



        <section class="
card
border-0
shadow-sm
rounded-4
mb-5
">


            <div class="
card-body
p-4
p-md-5
">



                <h2 class="fw-bold mb-4">


                    <i class="
fa-solid
fa-shield-halved
text-success
me-2
"></i>


                    How CineBook Keeps You Safe


                </h2>





                <div class="row g-4">





                    <div class="col-md-6">


                        <div class="
card
border-0
shadow-sm
rounded-4
h-100
">


                            <div class="card-body">


                                <h5 class="fw-bold">


                                    <i class="
fa-solid
fa-key
text-warning
me-2
"></i>


                                    Password Security


                                </h5>



                                <p class="
text-body-secondary
">


                                    Passwords are protected using secure authentication methods.


                                </p>



                            </div>


                        </div>


                    </div>







                    <div class="col-md-6">


                        <div class="
card
border-0
shadow-sm
rounded-4
h-100
">


                            <div class="card-body">


                                <h5 class="fw-bold">


                                    <i class="
fa-solid
fa-database
text-warning
me-2
"></i>


                                    Database Protection


                                </h5>



                                <p class="
text-body-secondary
">


                                    Booking and account records are managed safely.


                                </p>



                            </div>


                        </div>


                    </div>







                    <div class="col-md-6">


                        <div class="
card
border-0
shadow-sm
rounded-4
h-100
">


                            <div class="card-body">


                                <h5 class="fw-bold">


                                    <i class="
fa-solid
fa-code
text-warning
me-2
"></i>


                                    Input Validation


                                </h5>



                                <p class="
text-body-secondary
">


                                    Information is checked before system processing.


                                </p>



                            </div>


                        </div>


                    </div>







                    <div class="col-md-6">


                        <div class="
card
border-0
shadow-sm
rounded-4
h-100
">


                            <div class="card-body">


                                <h5 class="fw-bold">


                                    <i class="
fa-solid
fa-user-lock
text-warning
me-2
"></i>


                                    Access Control


                                </h5>



                                <p class="
text-body-secondary
">


                                    Only authorised users can access protected areas.


                                </p>



                            </div>


                        </div>


                    </div>





                </div>


            </div>


        </section>
        <!-- =====================================================
     PRIVACY DETAILS
=====================================================
-->


        <section class="
card
border-0
shadow-sm
rounded-4
mb-5
">


            <div class="
card-body
p-4
p-md-5
">



                <div class="
d-flex
justify-content-between
align-items-center
flex-wrap
gap-3
mb-4
">


                    <h2 class="
fw-bold
mb-0
">


                        <i class="
fa-solid
fa-file-shield
text-warning
me-2
"></i>


                        Privacy Information


                    </h2>




                    <span class="
badge
bg-body-secondary
text-body-secondary
rounded-pill
px-3
py-2
">


                        <i class="
fa-solid
fa-calendar
me-1
"></i>


                        Updated August 2026


                    </span>



                </div>







                <div class="accordion" id="privacyAccordion">



                    <?php


                    $privacySections = [


                        "Information We Collect" =>

                        "We collect necessary information such as account details, contact information and booking records to provide CineBook services.",



                        "How We Use Your Information" =>

                        "Your information is used for account management, movie ticket booking, customer support and improving system performance.",



                        "Movie and Booking Information" =>

                        "Movie selections, showtimes, seats and booking references are stored to provide accurate ticket services.",



                        "Account Security" =>

                        "CineBook applies security practices to protect user accounts and reduce unauthorised access.",



                        "Payment Information" =>

                        "Payment information should only be provided through secure and authorised payment methods.",



                        "Cookies and Website Experience" =>

                        "Cookies may be used to improve website performance, remember preferences and enhance user experience.",



                        "Information Sharing" =>

                        "Personal information is not sold. Information is only shared when required for service operation or legal purposes.",



                        "Your Privacy Rights" =>

                        "Users may request updates or corrections to their personal information and manage their account settings."



                    ];



                    $i = 1;


                    foreach ($privacySections as $title => $text) {


                        $isFirst = ($i === 1);


                    ?>



                        <div class="
accordion-item
rounded-3
mb-2
overflow-hidden
">



                            <h2 class="accordion-header">


                                <button

                                    class="
accordion-button
fw-semibold
<?= $isFirst ? '' : 'collapsed' ?>
"
                                    type="button"

                                    data-bs-toggle="collapse"

                                    data-bs-target="#privacy<?= $i ?>">


                                    <?= $title ?>


                                </button>


                            </h2>





                            <div

                                id="privacy<?= $i ?>"

                                class="
accordion-collapse
collapse
<?= $isFirst ? 'show' : '' ?>
"

                                data-bs-parent="#privacyAccordion">


                                <div class="
accordion-body
text-body-secondary
">


                                    <?= $text ?>


                                </div>


                            </div>



                        </div>



                    <?php

                        $i++;
                    }

                    ?>



                </div>


            </div>


        </section>









        <!-- =====================================================
     PRIVACY SUPPORT
=====================================================
-->



        <section class="
card
border-0
shadow-sm
rounded-4
mb-5
">


            <div class="
card-body
text-center
p-5
">


                <div class="
bg-primary-subtle
text-primary-emphasis
rounded-circle
d-inline-flex
p-4
mb-3
">


                    <i class="
fa-solid
fa-headset
fa-2x
"></i>


                </div>





                <h3 class="fw-bold">


                    Need Privacy Support?


                </h3>




                <p class="
text-body-secondary
">


                    If you have questions about your account,
                    booking information or privacy settings,
                    CineBook support is ready to help.


                </p>





                <a href="contact.php"

                    class="
btn
btn-outline-warning
rounded-pill
px-4
fw-semibold
">


                    <i class="
fa-solid
fa-envelope
me-2
"></i>


                    Contact Support


                </a>




            </div>


        </section>

    </div>


</main>

<?php


include 'includes/footer.php';


?>