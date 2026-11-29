document.addEventListener("DOMContentLoaded", function () {
  /* ==================================
   PASSWORD SHOW / HIDE
================================== */

  const password = document.getElementById("password");
  const toggle = document.getElementById("togglePassword");

  if (toggle && password) {
    toggle.addEventListener("click", function () {
      const icon = this.querySelector("i");

      if (password.type === "password") {
        password.type = "text";

        icon.className = "fa-solid fa-eye-slash";
      } else {
        password.type = "password";

        icon.className = "fa-solid fa-eye";
      }
    });
  }

  /* ==================================
   LIVE LOGIN LOCK SWEETALERT
================================== */

  if (typeof lockRemaining !== "undefined" && lockRemaining > 0) {
    const email = document.getElementById("email");

    const passwordInput = document.getElementById("password");

    const remember = document.getElementById("remember");

    const loginButton = document.getElementById("loginButton");

    const toggleButton = document.getElementById("togglePassword");

    /* Disable login form */

    [email, passwordInput, remember, loginButton, toggleButton].forEach(
      function (item) {
        if (item) {
          item.disabled = true;
        }
      },
    );

    let seconds = lockRemaining;

    Swal.fire({
      html: `

<div class="text-center">


<div class="mb-3">

<i class="
fa-solid
fa-lock
fa-3x
text-warning
"></i>

</div>



<h3 class="fw-bold">

Login Locked

</h3>



<p class="text-secondary mb-3">

Too many incorrect attempts.

</p>



<h1 class="
fw-bold
text-warning
">

<span id="lockTimer">

${seconds}

</span>s

</h1>



<small class="text-secondary">

remaining

</small>



<div class="
border-top
mt-4
pt-3
">


<i class="
fa-solid
fa-shield-halved
me-2
text-secondary
"></i>


<span class="text-secondary">

Please wait before trying again.

</span>


</div>


</div>

`,

      allowOutsideClick: false,

      allowEscapeKey: false,

      showConfirmButton: false,

      width: "360px",

      padding: "1.5rem",

      background:
        document.documentElement.getAttribute("data-bs-theme") === "dark"
          ? "#1e293b"
          : "#ffffff",

      color:
        document.documentElement.getAttribute("data-bs-theme") === "dark"
          ? "#ffffff"
          : "#212529",

      showClass: {
        popup: "animate__animated animate__fadeInDown",
      },

      hideClass: {
        popup: "animate__animated animate__fadeOutUp",
      },

      customClass: {
        popup: "rounded-4 shadow-lg",
      },
    });

    /* ==================================
   LIVE COUNTDOWN
================================== */

    const countdown = setInterval(function () {
      seconds--;

      const timer = document.getElementById("lockTimer");

      if (timer) {
        timer.innerHTML = seconds;
      }

      if (seconds <= 0) {
        clearInterval(countdown);

        Swal.close();

        /* Enable login form */

        [email, passwordInput, remember, loginButton, toggleButton].forEach(
          function (item) {
            if (item) {
              item.disabled = false;
            }
          },
        );

        /* Focus email */

        if (email) {
          email.focus();
        }

        /* Reset password icon */

        if (toggleButton) {
          const icon = toggleButton.querySelector("i");

          if (icon) {
            icon.className = "fa-solid fa-eye";
          }
        }

        /* Success popup */

        Swal.fire({
          icon: "success",

          title: "Login Available",

          text: "You can login again now.",

          timer: 2000,

          timerProgressBar: true,

          showConfirmButton: false,

          customClass: {
            popup: "rounded-4 shadow-lg",
          },
        });
      }
    }, 1000);
  }
});
