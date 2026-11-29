<?php

/* =========================================================
   SESSION
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
   session_start();
}


/* =========================================================
   ALREADY LOGGED IN
========================================================= */

if (!empty($_SESSION['customer_id'])) {

   header('Location: index.php');

   exit;
}


/* =========================================================
   DATABASE
========================================================= */

require 'includes/db.php';

$pdo->setAttribute(
   PDO::ATTR_ERRMODE,
   PDO::ERRMODE_EXCEPTION
);


/* =========================================================
   DEFAULT VALUES
========================================================= */

$message = '';

$email = '';

$lock_remaining = 0;

$showUnlockedAlert = false;


/* =========================================================
   HELPER
========================================================= */

function loginEscape($value): string
{
   return htmlspecialchars(
      (string)$value,
      ENT_QUOTES,
      'UTF-8'
   );
}


/* =========================================================
   ALERT MESSAGE
========================================================= */

function showMessage(
   string $type,
   string $title,
   string $text
): string {

   $icons = [

      'success' =>
      'fa-circle-check',

      'warning' =>
      'fa-triangle-exclamation',

      'danger' =>
      'fa-circle-exclamation'

   ];


   $icon =
      $icons[$type]
      ??
      'fa-circle-exclamation';


   return '

<div
class="
alert
alert-' . $type . '
alert-dismissible
fade
show
rounded-4
shadow-sm
"
>

<div
class="
d-flex
align-items-start
gap-3
"
>

<i
class="
fa-solid
' . $icon . '
fa-lg
mt-1
"
></i>

<div>

<div class="fw-bold">

' . $title . '

</div>

<div class="small">

' . $text . '

</div>

</div>

</div>

<button
type="button"
class="btn-close"
data-bs-dismiss="alert"
></button>

</div>

';
}


/* =========================================================
   HTTPS CHECK
========================================================= */

function loginIsHttps(): bool
{

   if (
      !empty($_SERVER['HTTPS'])
      &&
      strtolower($_SERVER['HTTPS']) !== 'off'
   ) {

      return true;
   }


   if (
      isset($_SERVER['SERVER_PORT'])
      &&
      $_SERVER['SERVER_PORT'] == 443
   ) {

      return true;
   }


   return false;
}


/* =========================================================
   SAFE LOGIN REDIRECT
========================================================= */

function getSafeLoginRedirect(): string
{

   $default =
      'index.php';


   $redirect =
      $_SESSION['redirect_after_login']
      ??
      $default;


   unset(
      $_SESSION['redirect_after_login']
   );


   if (!is_string($redirect)) {

      return $default;
   }


   $redirect =
      trim($redirect);


   if ($redirect === '') {

      return $default;
   }


   /* prevent header injection */

   if (
      strpos($redirect, "\r") !== false
      ||
      strpos($redirect, "\n") !== false
   ) {

      return $default;
   }


   /* reject external URLs */

   if (
      preg_match(
         '#^(?:https?:)?//#i',
         $redirect
      )
   ) {

      return $default;
   }


   $parts =
      parse_url($redirect);


   if ($parts === false) {

      return $default;
   }


   if (
      isset($parts['scheme'])
      ||
      isset($parts['host'])
      ||
      isset($parts['user'])
      ||
      isset($parts['pass'])
   ) {

      return $default;
   }


   $path =
      $parts['path']
      ??
      '';


   if (
      $path === ''
      ||
      str_starts_with($path, '/')
      ||
      str_contains($path, '..')
   ) {

      return $default;
   }


   if ($path === 'profile.php') {

      return 'settings.php';
   }


   $allowed = [

      'index.php',

      'booking.php',

      'payment.php',

      'settings.php',

      'my_bookings.php',

      'messages.php',

      'notifications.php'

   ];


   if (
      !in_array(
         $path,
         $allowed,
         true
      )
   ) {

      return $default;
   }


   return $redirect;
}


/* =========================================================
   LOGIN RETURN CONTEXT
========================================================= */

$returnAfterLogin =
   $_SESSION['redirect_after_login']
   ??
   '';


$returnMessage = '';


if (
   is_string($returnAfterLogin)
) {

   if (
      stripos(
         $returnAfterLogin,
         'booking.php'
      )
      !== false
   ) {

      $returnMessage =
         'Sign in to continue your selected-seat booking.';
   } elseif (
      stripos(
         $returnAfterLogin,
         'payment.php'
      )
      !== false
   ) {

      $returnMessage =
         'Sign in to continue to your payment checkout.';
   } elseif (
      stripos(
         $returnAfterLogin,
         'settings.php'
      )
      !== false
      ||
      stripos(
         $returnAfterLogin,
         'profile.php'
      )
      !== false
   ) {

      $returnMessage =
         'Sign in to continue to your account settings.';
   } elseif (
      stripos(
         $returnAfterLogin,
         'my_bookings.php'
      )
      !== false
   ) {

      $returnMessage =
         'Sign in to view and manage your bookings.';
   } elseif (
      stripos(
         $returnAfterLogin,
         'messages.php'
      )
      !== false
   ) {

      $returnMessage =
         'Sign in to view your CineBook messages.';
   } elseif (
      stripos(
         $returnAfterLogin,
         'notifications.php'
      )
      !== false
   ) {

      $returnMessage =
         'Sign in to view your CineBook notifications.';
   }
}


/* =========================================================
   FLASH LOGIN MESSAGE
========================================================= */

if (
   isset(
      $_SESSION['login_message']
   )
) {

   $message =
      (string)
      $_SESSION['login_message'];


   unset(
      $_SESSION['login_message']
   );
}


/* =========================================================
   FAILED LOGIN EMAIL
========================================================= */

$oldEmail = '';


if (
   isset(
      $_SESSION['login_old_email']
   )
) {

   $oldEmail =
      trim(
         (string)
         $_SESSION['login_old_email']
      );


   unset(
      $_SESSION['login_old_email']
   );
}


/* =========================================================
   LOGIN SECURITY
========================================================= */

$lock_remaining = 0;

$accountLocked = false;


/* =========================================================
   CSRF TOKEN
========================================================= */

if (
   empty($_SESSION['login_csrf_token'])
) {

   $_SESSION['login_csrf_token']
      =
      bin2hex(
         random_bytes(32)
      );
}


/* =========================================================
   FAILED EMAIL PRIORITY
========================================================= */

if (
   $oldEmail !== ''
) {

   $email =
      strtolower(
         $oldEmail
      );
}


/* =========================================================
   CHECK EXISTING DATABASE LOCK
========================================================= */

if (
   $email !== ''
) {

   try {

      $lockCheck =
         $pdo->prepare("

SELECT

lock_time,

login_attempts

FROM customers

WHERE LOWER(email)=LOWER(?)

LIMIT 1

");


      $lockCheck->execute([
         $email
      ]);


      $lockData =
         $lockCheck->fetch(
            PDO::FETCH_ASSOC
         );


      if (
         $lockData
         &&
         !empty($lockData['lock_time'])
      ) {

         $lockTimestamp =
            strtotime(
               (string)
               $lockData['lock_time']
            );


         /* =================================================
            ACCOUNT STILL LOCKED
         ================================================= */

         if (
            $lockTimestamp !== false
            &&
            $lockTimestamp > time()
         ) {

            $lock_remaining =
               $lockTimestamp - time();


            $accountLocked =
               true;


            /*
             * IMPORTANT:
             * Do NOT show a Bootstrap account-lock
             * alert here.
             *
             * The JavaScript countdown handles it.
             */

            $message = '';
         }


         /* =================================================
            ACCOUNT LOCK HAS EXPIRED
         ================================================= */ elseif (
            $lockTimestamp !== false
            &&
            $lockTimestamp <= time()
         ) {

            $resetExpiredLock =
               $pdo->prepare("

UPDATE customers

SET

login_attempts = 0,

lock_time = NULL

WHERE LOWER(email)=LOWER(?)

");


            $resetExpiredLock->execute([
               $email
            ]);


            $lock_remaining =
               0;


            $accountLocked =
               false;


            /*
             * Remove any previous lock message.
             */

            $message =
               '';


            /*
             * Tell JavaScript to show the
             * "You can login now" SweetAlert.
             */

            $showUnlockedAlert =
               true;
         }
      }
   } catch (
      Throwable $e
   ) {

      $lock_remaining =
         0;
   }
}


/* =========================================================
   LOGIN PROCESS
========================================================= */

if (
   $_SERVER['REQUEST_METHOD']
   ===
   'POST'
) {


   /* =====================================================
      CSRF CHECK
   ===================================================== */

   $csrf =
      (string)
      (
         $_POST['csrf_token']
         ??
         ''
      );


   if (
      $csrf === ''
      ||
      empty($_SESSION['login_csrf_token'])
      ||
      !hash_equals(
         $_SESSION['login_csrf_token'],
         $csrf
      )
   ) {

      $message =
         showMessage(
            'danger',
            'Session Expired',
            'Your login session expired. Refresh the page and try again.'
         );
   } else {


      /* =================================================
         INPUT
      ================================================= */

      $email =
         strtolower(
            trim(
               (string)
               (
                  $_POST['email']
                  ??
                  ''
               )
            )
         );


      $password =
         (string)
         (
            $_POST['password']
            ??
            ''
         );


      /* =================================================
         VALIDATION
      ================================================= */

      if (
         $email === ''
         ||
         $password === ''
      ) {

         $message =
            showMessage(
               'danger',
               'Missing Information',
               'Please enter email and password.'
            );
      } elseif (
         !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
         )
      ) {

         $message =
            showMessage(
               'danger',
               'Invalid Email',
               'Please enter a valid email address.'
            );
      } else {


         try {


            /* =====================================================
               FIND CUSTOMER
            ===================================================== */

            $stmt =
               $pdo->prepare("

SELECT

customer_id,

name,

email,

password,

login_attempts,

lock_time

FROM customers

WHERE LOWER(email)=LOWER(?)

LIMIT 1

");


            $stmt->execute([
               $email
            ]);


            $customer =
               $stmt->fetch(
                  PDO::FETCH_ASSOC
               );


            /* =====================================================
               DATABASE ACCOUNT LOCK CHECK
            ===================================================== */

            if (
               $customer
            ) {

               if (
                  !empty($customer['lock_time'])
               ) {

                  $lockTimestamp =
                     strtotime(
                        (string)
                        $customer['lock_time']
                     );


                  /* =================================================
                     STILL LOCKED
                  ================================================= */

                  if (
                     $lockTimestamp !== false
                     &&
                     $lockTimestamp > time()
                  ) {

                     $accountLocked =
                        true;


                     $lock_remaining =
                        $lockTimestamp
                        -
                        time();


                     /*
                      * No normal Bootstrap alert.
                      */

                     $message =
                        '';
                  }


                  /* =================================================
                     LOCK EXPIRED
                  ================================================= */ elseif (
                     $lockTimestamp !== false
                     &&
                     $lockTimestamp <= time()
                  ) {

                     $resetExpiredLock =
                        $pdo->prepare("

UPDATE customers

SET

login_attempts = 0,

lock_time = NULL

WHERE customer_id = ?

");


                     $resetExpiredLock->execute([
                        (int)
                        $customer['customer_id']
                     ]);


                     $customer['login_attempts'] =
                        0;


                     $customer['lock_time'] =
                        null;


                     $lock_remaining =
                        0;


                     $accountLocked =
                        false;
                  }
               }
            }


            /* =====================================================
               LOGIN SUCCESS
            ===================================================== */

            if (
               $customer
               &&
               !$accountLocked

               &&
               password_verify(
                  $password,
                  $customer['password']
               )
            ) {
               $resetSecurity =
                  $pdo->prepare("

               UPDATE customers
               SET
               login_attempts = 0,
               lock_time = NULL
               WHERE customer_id = ?
            ");

               $resetSecurity->execute([
                  (int)
                  $customer['customer_id']
               ]);

               session_regenerate_id(
                  true
               );


               $_SESSION['customer_id']
                  =
                  (int)
                  $customer['customer_id'];


               $_SESSION['customer_name']
                  =
                  $customer['name'];


               $_SESSION['customer_email']
                  =
                  $customer['email'];


               $_SESSION['login_success']
                  =
                  $customer['name'];


               $_SESSION['login_csrf_token']
                  =
                  bin2hex(
                     random_bytes(32)
                  );


               $redirect =
                  getSafeLoginRedirect();


               header(
                  'Location: '
                     .
                     $redirect
               );


               exit;
            }


            /* =====================================================
               LOGIN FAILED
            ===================================================== */ elseif (
               !$accountLocked
            ) {


               if (
                  $customer
               ) {


                  $currentAttempts =
                     (int)
                     (
                        $customer['login_attempts']
                        ??
                        0
                     );


                  $newAttempts =
                     $currentAttempts
                     +
                     1;

                  if (
                     $newAttempts >= 3
                  ) {


                     $lockUntil =
                        date(
                           'Y-m-d H:i:s',
                           time() + 30
                        );


                     $lockAccount =
                        $pdo->prepare("

                        UPDATE customers
                        SET
                        login_attempts = 3,
                        lock_time = ?
                        WHERE customer_id = ?
                        ");


                     $lockAccount->execute([
                        $lockUntil,
                        (int)
                        $customer['customer_id']
                     ]);


                     $_SESSION['login_old_email']
                        =
                        $email;


                     /*
                      * DO NOT SHOW A BOOTSTRAP
                      * ACCOUNT LOCK ALERT.
                      *
                      * JS will show the countdown.
                      */

                     $_SESSION['login_message']
                        =
                        '';


                     header(
                        'Location: login.php'
                     );


                     exit;
                  }


                  /* =============================================
                     SAVE FAILED ATTEMPT
                  ============================================== */

                  $updateAttempts =
                     $pdo->prepare("

UPDATE customers

SET

login_attempts = ?,

lock_time = NULL

WHERE customer_id = ?

");


                  $updateAttempts->execute([
                     $newAttempts,
                     (int)
                     $customer['customer_id']
                  ]);


                  $left =
                     3
                     -
                     $newAttempts;


                  $_SESSION['login_old_email']
                     =
                     $email;


                  $_SESSION['login_message']
                     =
                     showMessage(
                        'danger',
                        'Login Failed',
                        'Incorrect email or password. '
                           .
                           $left
                           .
                           ' attempt(s) remaining.'
                     );
               } else {


                  /*
                   * Don't reveal whether the email exists.
                   */

                  $_SESSION['login_old_email']
                     =
                     $email;


                  $_SESSION['login_message']
                     =
                     showMessage(
                        'danger',
                        'Login Failed',
                        'Incorrect email or password.'
                     );
               }


               header(
                  'Location: login.php'
               );


               exit;
            }
         } catch (
            Throwable $e
         ) {


            $message =
               showMessage(

                  'danger',

                  'Login Error',

                  'Unable to login right now. Please try again.'

               );
         }
      }
   }
}


/* =========================================================
   HEADER
========================================================= */

include 'includes/header.php';

include 'includes/navbar.php';

?>


<!-- =========================================================
     LOGIN PAGE
========================================================= -->

<main
   class="
bg-body-tertiary
min-vh-100
d-flex
align-items-center
py-5
">


   <div class="container">


      <div
         class="
card
border
rounded-4
shadow-lg
overflow-hidden
mx-auto
">


         <div class="row g-0">


            <!-- ============================================
                 LEFT CINEMA PANEL
            ============================================= -->


            <div
               class="
col-lg-6
bg-dark
text-white
position-relative
">


               <img

                  src="uploads/images/login-bg.jfif"

                  alt="Cinema"

                  class="
position-absolute
w-100
h-100
top-0
start-0
object-fit-cover
opacity-25
">


               <div
                  class="
position-relative
p-4
p-md-5
h-100
">


                  <div class="mb-5">


                     <div
                        class="
d-flex
align-items-center
gap-3
mb-4
">


                        <div
                           class="
bg-warning
text-dark
rounded-circle
p-3
">


                           <i class="
fa-solid
fa-clapperboard
fa-xl
"></i>


                        </div>


                        <div>


                           <h3
                              class="
fw-bold
mb-0
">

                              CineBook

                           </h3>


                           <small
                              class="
text-white-50
">

                              Movie Ticket Reservation

                           </small>


                        </div>


                     </div>


                     <span
                        class="
badge
bg-warning
text-dark
rounded-pill
px-3
py-2
">


                        <i class="
fa-solid
fa-film
me-2
"></i>


                        Your Movie Journey Starts Here


                     </span>


                  </div>


                  <h1
                     class="
display-5
fw-bold
">

                     Welcome Back To Cinema

                  </h1>


                  <p
                     class="
text-white-50
fs-5
">

                     Login to book seats, manage tickets
                     and continue your movie experience.

                  </p>


                  <div class="row g-3 mt-4">


                     <div class="col-12 col-xl-4">


                        <div
                           class="
border
border-secondary
rounded-4
p-3
">


                           <i class="
fa-solid
fa-chair
text-warning
mb-2
"></i>


                           <div class="fw-semibold">

                              Choose Seats

                           </div>


                           <small class="text-white-50">

                              Select your favourite seats.

                           </small>


                        </div>


                     </div>


                     <div class="col-12 col-xl-4">


                        <div
                           class="
border
border-secondary
rounded-4
p-3
">


                           <i class="
fa-solid
fa-ticket
text-warning
mb-2
"></i>


                           <div class="fw-semibold">

                              My Tickets

                           </div>


                           <small class="text-white-50">

                              Manage your bookings.

                           </small>


                        </div>


                     </div>


                     <div class="col-12 col-xl-4">


                        <div
                           class="
border
border-secondary
rounded-4
p-3
">


                           <i class="
fa-solid
fa-shield
text-warning
mb-2
"></i>


                           <div class="fw-semibold">

                              Secure

                           </div>


                           <small class="text-white-50">

                              Protected account.

                           </small>


                        </div>


                     </div>


                  </div>


               </div>


            </div>


            <!-- ============================================
                 RIGHT LOGIN PANEL
            ============================================= -->


            <div
               class="
col-lg-6
bg-body
">


               <div
                  class="
p-4
p-md-5
">


                  <span
                     class="
badge
bg-warning-subtle
text-warning-emphasis
rounded-pill
px-3
py-2
mb-3
">


                     <i class="
fa-solid
fa-user-lock
me-2
"></i>


                     Member Login


                  </span>


                  <h2
                     class="
fw-bold
mb-2
">

                     Welcome Back

                  </h2>


                  <p
                     class="
text-body-secondary
">

                     Sign in to continue your CineBook journey.

                  </p>


                  <?php if ($returnMessage !== ''): ?>


                     <div
                        class="
alert
alert-warning
rounded-4
">


                        <i class="
fa-solid
fa-arrow-right
me-2
"></i>


                        <?= loginEscape($returnMessage) ?>


                     </div>


                  <?php endif; ?>


                  <?= $message ?>


                  <form
                     method="POST"
                     id="loginForm">


                     <input

                        type="hidden"

                        name="csrf_token"

                        value="<?= loginEscape(
                                    $_SESSION['login_csrf_token']
                                 ) ?>">


                     <!-- EMAIL -->


                     <div class="mb-4">


                        <label
                           class="
form-label
fw-semibold
">

                           Email Address

                        </label>


                        <div
                           class="
input-group
input-group-lg
">


                           <span
                              class="
input-group-text
">


                              <i class="
fa-solid
fa-envelope
text-warning
"></i>


                           </span>


                           <input

                              type="email"

                              name="email"

                              id="email"

                              class="
form-control
"

                              placeholder="name@example.com"

                              value="<?= loginEscape($email) ?>"

                              required>


                        </div>


                     </div>


                     <!-- PASSWORD -->


                     <div class="mb-3">


                        <div
                           class="
d-flex
justify-content-between
">


                           <label
                              class="
form-label
fw-semibold
">

                              Password

                           </label>

                        </div>


                        <div
                           class="
input-group
input-group-lg
">


                           <span
                              class="
input-group-text
">


                              <i class="
fa-solid
fa-lock
text-warning
"></i>


                           </span>


                           <input

                              type="password"

                              name="password"

                              id="password"

                              class="
form-control
"

                              placeholder="Enter password"

                              required>


                           <button

                              type="button"

                              id="togglePassword"

                              class="
btn
btn-outline-secondary
">


                              <i class="
fa-solid
fa-eye
"></i>


                           </button>


                        </div>


                     </div>


                     <!-- SECURITY STATUS -->


                     <div
                        class="
d-flex
justify-content-between
align-items-center
flex-wrap
gap-3
mb-4
">


                        <span
                           class="
badge
bg-success-subtle
text-success-emphasis
rounded-pill
px-3
py-2
">


                           <i class="
fa-solid
fa-shield-halved
me-1
"></i>


                           Secure Login


                        </span>


                        <span
                           class="
small
text-body-secondary
">


                           <i class="
fa-solid
fa-lock
text-warning
me-1
"></i>


                           Your account is protected


                        </span>


                     </div>


                     <button

                        type="submit"

                        name="login"

                        value="1"

                        id="loginButton"

                        class="
btn
btn-warning
btn-lg
rounded-pill
w-100
fw-bold
py-3
"

                        <?= $lock_remaining > 0 ? 'disabled' : '' ?>>


                        <i class="
fa-solid
fa-right-to-bracket
me-2
"></i>


                        Login To CineBook


                     </button>


                  </form>


                  <div
                     class="
text-center
mt-4
">


                     <p class="text-body-secondary">

                        Don't have an account?

                     </p>


                     <a
                        href="register.php"

                        class="
btn
btn-outline-warning
rounded-pill
px-4
">


                        <i class="
fa-solid
fa-user-plus
me-2
"></i>


                        Create Account


                     </a>


                  </div>


                  <div
                     class="
text-center
small
text-body-secondary
mt-4
">


                     <i class="
fa-solid
fa-shield-halved
text-warning
me-1
"></i>


                     Your password is securely protected.


                  </div>


               </div>


            </div>


         </div>


      </div>


   </div>


</main>


<!-- =========================================================
     LOCK TIMER VALUE
========================================================= -->

<script>
   const lockRemaining =
      <?= (int)$lock_remaining ?>;

   const showUnlockedAlert =
      <?= $showUnlockedAlert ? 'true' : 'false' ?>;
</script>


<!-- =========================================================
     LOGIN JAVASCRIPT
========================================================= -->

<script

   src="js/login.js?v=<?=
                        is_file(__DIR__ . '/js/login.js')
                           ?
                           filemtime(__DIR__ . '/js/login.js')
                           :
                           time()
                        ?>"></script>


<?php

include 'includes/footer.php';

?>