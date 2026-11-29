"use strict";

document.addEventListener("DOMContentLoaded", function () {

  /* =====================================================
     FORM ELEMENTS
  ====================================================== */

  const form =
    document.getElementById("registerForm");

  const password =
    document.getElementById("registerPassword");

  const confirmPassword =
    document.getElementById("confirmPassword");

  const registerButton =
    document.getElementById("registerButton");

  const name =
    document.getElementById("registerName");

  const email =
    document.getElementById("registerEmail");

  const phone =
    document.getElementById("registerPhone");

  const terms =
    document.getElementById("terms");


  /*
     Stop if the registration form is not available.
  */

  if (
    !form ||
    !password ||
    !confirmPassword
  ) {
    return;
  }


  /* =====================================================
     PASSWORD SHOW / HIDE
  ====================================================== */

  function setupPasswordToggle(
    buttonId,
    input
  ) {

    const button =
      document.getElementById(buttonId);


    if (!button) {
      return;
    }


    button.addEventListener(
      "click",
      function () {

        const showing =
          input.type === "text";


        input.type =
          showing
            ? "password"
            : "text";


        const icon =
          button.querySelector("i");


        if (icon) {

          icon.classList.toggle(
            "fa-eye",
            showing
          );

          icon.classList.toggle(
            "fa-eye-slash",
            !showing
          );

        }


        button.setAttribute(
          "aria-pressed",
          showing
            ? "false"
            : "true"
        );


        button.setAttribute(
          "aria-label",
          showing
            ? "Show password"
            : "Hide password"
        );


        input.focus();

      }
    );

  }


  setupPasswordToggle(
    "toggleRegisterPassword",
    password
  );


  setupPasswordToggle(
    "toggleConfirmPassword",
    confirmPassword
  );


  /* =====================================================
     PASSWORD REQUIREMENT ELEMENTS
  ====================================================== */

  const ruleElements = {

    length:
      document.getElementById(
        "passwordRuleLength"
      ),

    uppercase:
      document.getElementById(
        "passwordRuleUppercase"
      ),

    lowercase:
      document.getElementById(
        "passwordRuleLowercase"
      ),

    number:
      document.getElementById(
        "passwordRuleNumber"
      ),

    special:
      document.getElementById(
        "passwordRuleSpecial"
      )

  };


  const requirementCount =
    document.getElementById(
      "passwordRequirementCount"
    );


  const readyMessage =
    document.getElementById(
      "passwordReadyMessage"
    );


  const strengthText =
    document.getElementById(
      "passwordStrengthText"
    );


  const passwordLockIcon =
    document.getElementById(
      "registerPasswordLockIcon"
    );


  const confirmLockIcon =
    document.getElementById(
      "confirmPasswordLockIcon"
    );


  /* =====================================================
     PASSWORD RULES
  ====================================================== */

  function getRules(value) {

    return {

      length:
        value.length >= 8 &&
        value.length <= 72,

      uppercase:
        /[A-Z]/.test(value),

      lowercase:
        /[a-z]/.test(value),

      number:
        /[0-9]/.test(value),

      special:
        /[@$!%*?&^#()_\-+=]/.test(value)

    };

  }


  /* =====================================================
     PASSWORD RULE UI
  ====================================================== */

  function setRuleState(
    element,
    passed
  ) {

    if (!element) {
      return;
    }


    const icon =
      element.querySelector(
        ".password-rule-icon"
      );


    if (!icon) {
      return;
    }


    element.classList.remove(
      "text-body-secondary",
      "text-success"
    );


    icon.classList.remove(
      "fa-regular",
      "fa-circle",
      "fa-solid",
      "fa-circle-check",
      "text-success"
    );


    if (passed) {

      element.classList.add(
        "text-success"
      );


      icon.classList.add(
        "fa-solid",
        "fa-circle-check",
        "text-success"
      );

    } else {

      element.classList.add(
        "text-body-secondary"
      );


      icon.classList.add(
        "fa-regular",
        "fa-circle"
      );

    }

  }


  /* =====================================================
     RESET STRENGTH BADGE
  ====================================================== */

  function resetStrengthBadge() {

    if (!strengthText) {
      return;
    }


    strengthText.classList.remove(

      "bg-body-tertiary",

      "text-body-secondary",

      "border-secondary-subtle",

      "bg-danger-subtle",

      "text-danger-emphasis",

      "border-danger-subtle",

      "bg-warning-subtle",

      "text-warning-emphasis",

      "border-warning-subtle",

      "bg-info-subtle",

      "text-info-emphasis",

      "border-info-subtle",

      "bg-success-subtle",

      "text-success-emphasis",

      "border-success-subtle"

    );

  }


  /* =====================================================
     PASSWORD STRENGTH
  ====================================================== */

  function updateStrength(
    passedCount,
    value
  ) {

    if (!strengthText) {
      return;
    }


    resetStrengthBadge();


    if (value.length === 0) {

      strengthText.textContent =
        "Start typing";


      strengthText.classList.add(
        "bg-body-tertiary",
        "text-body-secondary",
        "border-secondary-subtle"
      );


      return;

    }


    if (passedCount <= 1) {

      strengthText.textContent =
        "Weak";


      strengthText.classList.add(
        "bg-danger-subtle",
        "text-danger-emphasis",
        "border-danger-subtle"
      );

    }

    else if (
      passedCount <= 3
    ) {

      strengthText.textContent =
        "Getting better";


      strengthText.classList.add(
        "bg-warning-subtle",
        "text-warning-emphasis",
        "border-warning-subtle"
      );

    }

    else if (
      passedCount === 4
    ) {

      strengthText.textContent =
        "Strong";


      strengthText.classList.add(
        "bg-info-subtle",
        "text-info-emphasis",
        "border-info-subtle"
      );

    }

    else {

      strengthText.textContent =
        "Excellent";


      strengthText.classList.add(
        "bg-success-subtle",
        "text-success-emphasis",
        "border-success-subtle"
      );

    }

  }


  /* =====================================================
     REQUIREMENT COUNT
  ====================================================== */

  function updateRequirementCount(
    passedCount
  ) {

    if (!requirementCount) {
      return;
    }


    requirementCount.textContent =
      passedCount +
      " / 5 complete";


    requirementCount.classList.remove(

      "bg-body",

      "text-body-secondary",

      "border-secondary-subtle",

      "bg-success-subtle",

      "text-success-emphasis",

      "border-success-subtle"

    );


    if (
      passedCount === 5
    ) {

      requirementCount.classList.add(

        "bg-success-subtle",

        "text-success-emphasis",

        "border-success-subtle"

      );

    }

    else {

      requirementCount.classList.add(

        "bg-body",

        "text-body-secondary",

        "border-secondary-subtle"

      );

    }

  }


  /* =====================================================
     PASSWORD VALIDATION
  ====================================================== */

  function updatePasswordRequirements() {

    const value =
      password.value;


    const rules =
      getRules(value);


    let passedCount = 0;


    Object.keys(rules).forEach(
      function (key) {

        const passed =
          rules[key];


        if (passed) {
          passedCount++;
        }


        setRuleState(
          ruleElements[key],
          passed
        );

      }
    );


    const allValid =
      passedCount === 5;


    updateRequirementCount(
      passedCount
    );


    updateStrength(
      passedCount,
      value
    );


    if (readyMessage) {

      readyMessage.classList.toggle(
        "d-none",
        !allValid
      );

    }


    password.classList.remove(
      "is-valid",
      "is-invalid"
    );


    if (
      value.length > 0 &&
      allValid
    ) {

      password.classList.add(
        "is-valid"
      );

    }


    if (passwordLockIcon) {

      passwordLockIcon.classList.remove(
        "text-warning",
        "text-success"
      );


      passwordLockIcon.classList.add(

        allValid &&
        value.length > 0

          ? "text-success"

          : "text-warning"

      );

    }


    updatePasswordMatch();


    return allValid;

  }


  /* =====================================================
     PASSWORD MATCH
  ====================================================== */

  const matchMessage =
    document.getElementById(
      "passwordMatchMessage"
    );


  const matchText =
    document.getElementById(
      "passwordMatchText"
    );


  const matchIcon =
    document.getElementById(
      "passwordMatchIcon"
    );


  function updatePasswordMatch() {

    const mainValue =
      password.value;


    const confirmValue =
      confirmPassword.value;


    confirmPassword.classList.remove(
      "is-valid",
      "is-invalid"
    );


    if (confirmLockIcon) {

      confirmLockIcon.classList.remove(
        "text-warning",
        "text-success",
        "text-danger"
      );


      confirmLockIcon.classList.add(
        "text-warning"
      );

    }


    if (
      confirmValue.length === 0
    ) {

      if (matchMessage) {

        matchMessage.classList.add(
          "d-none"
        );

      }


      return false;

    }


    const matches =
      mainValue === confirmValue;


    if (matchMessage) {

      matchMessage.classList.remove(
        "d-none",
        "text-body-secondary",
        "text-success",
        "text-danger"
      );

    }


    if (matches) {

      confirmPassword.classList.add(
        "is-valid"
      );


      if (matchMessage) {

        matchMessage.classList.add(
          "text-success"
        );

      }


      if (matchIcon) {

        matchIcon.className =
          "fa-solid fa-circle-check text-success me-1";

      }


      if (matchText) {

        matchText.textContent =
          "Passwords match.";

      }


      if (confirmLockIcon) {

        confirmLockIcon.classList.remove(
          "text-warning",
          "text-danger"
        );


        confirmLockIcon.classList.add(
          "text-success"
        );

      }

    }

    else {

      confirmPassword.classList.add(
        "is-invalid"
      );


      if (matchMessage) {

        matchMessage.classList.add(
          "text-danger"
        );

      }


      if (matchIcon) {

        matchIcon.className =
          "fa-solid fa-circle-xmark text-danger me-1";

      }


      if (matchText) {

        matchText.textContent =
          "Passwords do not match yet.";

      }


      if (confirmLockIcon) {

        confirmLockIcon.classList.remove(
          "text-warning",
          "text-success"
        );


        confirmLockIcon.classList.add(
          "text-danger"
        );

      }

    }


    return matches;

  }


  /* =====================================================
     PASSWORD EVENTS
  ====================================================== */

  password.addEventListener(
    "input",
    updatePasswordRequirements
  );


  confirmPassword.addEventListener(
    "input",
    updatePasswordMatch
  );


  /* =====================================================
   NAME VALIDATION
   ONLY A-Z / a-z
====================================================== */

if (name) {

    name.addEventListener("input", function () {

        /* Allow only English letters and spaces */
        this.value =
            this.value.replace(
                /[^A-Za-z ]/g,
                ""
            );

        this.classList.remove(
            "is-valid",
            "is-invalid"
        );

        const message =
            document.getElementById(
                "registerNameMessage"
            );

        if (message) {

            message.classList.remove(
                "text-danger",
                "text-success"
            );

            message.textContent =
                "Enter your name using A-Z only.";
        }

    });


    name.addEventListener("blur", function () {

        const value =
            name.value.trim();

        const message =
            document.getElementById(
                "registerNameMessage"
            );

        name.classList.remove(
            "is-valid",
            "is-invalid"
        );


        /* Only A-Z / a-z and spaces */

        const valid =
            /^[A-Za-z ]{3,100}$/.test(
                value
            );


        if (valid) {

            /* GREEN TICK */

            name.classList.add(
                "is-valid"
            );

            if (message) {

                message.classList.remove(
                    "text-danger"
                );

                message.classList.add(
                    "text-success"
                );

                message.textContent =
                    "Name is valid.";
            }

        } else {

            /* RED ERROR */

            name.classList.add(
                "is-invalid"
            );

            if (message) {

                message.classList.remove(
                    "text-success"
                );

                message.classList.add(
                    "text-danger"
                );

                message.textContent =
                    "Please enter 3-100 characters using A-Z only.";
            }

        }

    });

}

  /* =====================================================
     EMAIL VALIDATION FUNCTION
  ====================================================== */

  function isValidComEmail(value) {

    return /^[A-Z0-9._%+-]+@[A-Z0-9.-]+\.com$/i.test(
      value.trim()
    );

  }


  /* =====================================================
     EMAIL VALIDATION
     MUST END WITH .COM
  ====================================================== */

  if (email) {

    email.addEventListener(
      "input",
      function () {

        email.classList.remove(
          "is-valid",
          "is-invalid"
        );


        const message =
          document.getElementById(
            "registerEmailMessage"
          );


        if (message) {

          message.classList.remove(
            "text-danger",
            "text-success"
          );

          message.textContent =
            "Please use a valid email address ending with .com.";

        }

      }
    );


    email.addEventListener(
      "blur",
      function () {

        const value =
          email.value.trim();


        const message =
          document.getElementById(
            "registerEmailMessage"
          );


        email.classList.remove(
          "is-valid",
          "is-invalid"
        );


        /* EMPTY EMAIL */

        if (
          value === ""
        ) {

          email.classList.add(
            "is-invalid"
          );


          if (message) {

            message.classList.remove(
              "text-success"
            );

            message.classList.add(
              "text-danger"
            );

            message.textContent =
              "Please enter your email address.";

          }

          return;

        }


        /* CHECK EMAIL */

        const valid =
          email.checkValidity() &&
          isValidComEmail(
            value
          );


        if (valid) {

          /*
             GREEN TICK

             Do NOT show success text.
          */

          email.classList.add(
            "is-valid"
          );


          if (message) {

            message.classList.remove(
              "text-danger",
              "text-success"
            );

            message.textContent =
              "";

          }

        }

        else {

          /*
             RED ERROR
          */

          email.classList.add(
            "is-invalid"
          );


          if (message) {

            message.classList.remove(
              "text-success"
            );

            message.classList.add(
              "text-danger"
            );

            message.textContent =
              "Please use a valid email address ending with .com.";

          }

        }

      }
    );

  }


  /* =====================================================
     PHONE - MYANMAR MOBILE FORMAT

     REQUIRED:
     09xxxxxxxxx

     EXACTLY 11 DIGITS
  ====================================================== */

  if (phone) {

    phone.addEventListener(
      "input",
      function () {

        /*
          Numbers only
        */

        this.value =
          this.value.replace(
            /\D/g,
            ""
          );


        /*
          Maximum 11 digits
        */

        if (
          this.value.length > 11
        ) {

          this.value =
            this.value.substring(
              0,
              11
            );

        }


        /*
          Remove validation
          while typing
        */

        this.classList.remove(
          "is-valid",
          "is-invalid"
        );


        const message =
          document.getElementById(
            "registerPhoneMessage"
          );


        if (message) {

          message.classList.remove(
            "text-danger",
            "text-success"
          );

          message.textContent =
            "Please enter an 11-digit phone number.";

        }

      }
    );


    phone.addEventListener(
      "blur",
      function () {

        const value =
          phone.value.trim();


        const message =
          document.getElementById(
            "registerPhoneMessage"
          );


        phone.classList.remove(
          "is-valid",
          "is-invalid"
        );


        /*
          Myanmar mobile format:

          09xxxxxxxxx

          Exactly 11 digits
        */

        const valid =
          /^09[0-9]{9}$/.test(
            value
          );


        if (valid) {

          /*
            GREEN TICK
          */

          phone.classList.add(
            "is-valid"
          );


          if (message) {

            message.classList.remove(
              "text-danger"
            );

            message.classList.add(
              "text-success"
            );

            message.textContent =
              "Phone number is valid.";

          }

        }

        else {

          /*
            RED ERROR
          */

          phone.classList.add(
            "is-invalid"
          );


          if (message) {

            message.classList.remove(
              "text-success"
            );

            message.classList.add(
              "text-danger"
            );

            message.textContent =
              "Please enter an 11-digit phone number.";

          }

        }

      }
    );

  }


  /* =====================================================
     TERMS VALIDATION
  ====================================================== */

  if (terms) {

    terms.addEventListener(
      "change",
      function () {

        const termsMessage =
          document.getElementById(
            "termsMessage"
          );


        if (
          this.checked
        ) {

          this.classList.remove(
            "is-invalid"
          );


          if (termsMessage) {

            termsMessage.classList.add(
              "d-none"
            );

          }

        }

        else {

          if (termsMessage) {

            termsMessage.classList.remove(
              "d-none"
            );

          }

        }

      }
    );

  }


  /* =====================================================
     FORM SUBMIT
  ====================================================== */

  form.addEventListener(
    "submit",
    function (event) {

      /*
        Password
      */

      const passwordValid =
        updatePasswordRequirements();


      /*
        Confirm password
      */

      const passwordsMatch =
        updatePasswordMatch();


      /* =================================================
         PHONE
      ================================================== */

      let phoneValid =
        true;


      if (phone) {

        phoneValid =
          /^09[0-9]{9}$/.test(
            phone.value.trim()
          );


        phone.classList.remove(
          "is-valid",
          "is-invalid"
        );


        if (phoneValid) {

          phone.classList.add(
            "is-valid"
          );

        }

        else {

          phone.classList.add(
            "is-invalid"
          );


          const phoneMessage =
            document.getElementById(
              "registerPhoneMessage"
            );


          if (phoneMessage) {

            phoneMessage.classList.remove(
              "text-success"
            );

            phoneMessage.classList.add(
              "text-danger"
            );

            phoneMessage.textContent =
              "Please enter an 11-digit phone number.";

          }

        }

      }


      /* =================================================
         TERMS
      ================================================== */

      let termsValid =
        true;


      if (terms) {

        termsValid =
          terms.checked;


        const termsMessage =
          document.getElementById(
            "termsMessage"
          );


        if (!termsValid) {

          terms.classList.add(
            "is-invalid"
          );


          if (termsMessage) {

            termsMessage.classList.remove(
              "d-none"
            );

          }

        }

        else {

          terms.classList.remove(
            "is-invalid"
          );


          if (termsMessage) {

            termsMessage.classList.add(
              "d-none"
            );

          }

        }

      }


      /* =================================================
         NAME
      ================================================== */

      let nameValid =
        true;


      if (name) {

        const value =
          name.value.trim();


        nameValid =
          value.length >= 3 &&
          value.length <= 100;


        name.classList.remove(
          "is-valid",
          "is-invalid"
        );


        if (nameValid) {

          name.classList.add(
            "is-valid"
          );

        }

        else {

          name.classList.add(
            "is-invalid"
          );


          const nameMessage =
            document.getElementById(
              "registerNameMessage"
            );


          if (nameMessage) {

            nameMessage.classList.remove(
              "text-success"
            );

            nameMessage.classList.add(
              "text-danger"
            );

            nameMessage.textContent =
              "Please enter at least 3 characters.";

          }

        }

      }


      /* =================================================
         EMAIL
         MUST END WITH .COM
      ================================================== */

      let emailValid =
        true;


      if (email) {

        emailValid =
          email.checkValidity() &&
          isValidComEmail(
            email.value.trim()
          );


        email.classList.remove(
          "is-valid",
          "is-invalid"
        );


        if (emailValid) {

          /*
            GREEN TICK

            No success text.
          */

          email.classList.add(
            "is-valid"
          );


          const emailMessage =
            document.getElementById(
              "registerEmailMessage"
            );


          if (emailMessage) {

            emailMessage.classList.remove(
              "text-danger",
              "text-success"
            );

            emailMessage.textContent =
              "";

          }

        }

        else {

          email.classList.add(
            "is-invalid"
          );


          const emailMessage =
            document.getElementById(
              "registerEmailMessage"
            );


          if (emailMessage) {

            emailMessage.classList.remove(
              "text-success"
            );

            emailMessage.classList.add(
              "text-danger"
            );

            emailMessage.textContent =
              "Please use a valid email address ending with .com.";

          }

        }

      }


      /* =================================================
         FINAL VALIDATION
      ================================================== */

      if (

        !form.checkValidity() ||

        !passwordValid ||

        !passwordsMatch ||

        !phoneValid ||

        !termsValid ||

        !nameValid ||

        !emailValid

      ) {

        event.preventDefault();


        event.stopPropagation();


        form.classList.add(
          "was-validated"
        );


        /* =================================================
           FOCUS FIRST INVALID FIELD
        ================================================== */

        if (
          !nameValid &&
          name
        ) {

          name.focus();

        }

        else if (
          !emailValid &&
          email
        ) {

          email.focus();

        }

        else if (
          !phoneValid &&
          phone
        ) {

          phone.focus();

        }

        else if (
          !passwordValid
        ) {

          password.focus();

        }

        else if (
          !passwordsMatch
        ) {

          confirmPassword.focus();

        }

        else if (
          !termsValid &&
          terms
        ) {

          terms.focus();

        }


        return;

      }


      /* =================================================
         SUBMITTING STATE
      ====================================================== */

      if (registerButton) {

        registerButton.disabled =
          true;


        registerButton.setAttribute(
          "aria-busy",
          "true"
        );


        registerButton.innerHTML =

          '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>' +

          "Creating Account...";

      }

    }
  );


  /* =====================================================
     INITIAL STATE
  ====================================================== */

  updatePasswordRequirements();

  updatePasswordMatch();


  /* =====================================================
     RESTORE NAME VALIDATION
  ====================================================== */

  if (
    name &&
    name.value.trim() !== ""
  ) {

    const nameValid =
      name.value.trim().length >= 3 &&
      name.value.trim().length <= 100;


    name.classList.add(
      nameValid
        ? "is-valid"
        : "is-invalid"
    );


    const nameMessage =
      document.getElementById(
        "registerNameMessage"
      );


    if (nameMessage) {

      if (nameValid) {

        nameMessage.classList.remove(
          "text-danger"
        );

        nameMessage.classList.add(
          "text-success"
        );

        nameMessage.textContent =
          "Name is valid.";

      }

      else {

        nameMessage.classList.remove(
          "text-success"
        );

        nameMessage.classList.add(
          "text-danger"
        );

        nameMessage.textContent =
          "Please enter at least 3 characters.";

      }

    }

  }


  /* =====================================================
     RESTORE EMAIL VALIDATION
     MUST BE .COM
  ====================================================== */

  if (
    email &&
    email.value.trim() !== ""
  ) {

    const initialEmailValid =
      email.checkValidity() &&
      isValidComEmail(
        email.value
      );


    email.classList.add(
      initialEmailValid
        ? "is-valid"
        : "is-invalid"
    );


    const emailMessage =
      document.getElementById(
        "registerEmailMessage"
      );


    if (emailMessage) {

      if (initialEmailValid) {

        /*
          Keep green tick.
          Remove success text.
        */

        emailMessage.classList.remove(
          "text-danger",
          "text-success"
        );

        emailMessage.textContent =
          "";

      }

      else {

        emailMessage.classList.remove(
          "text-success"
        );

        emailMessage.classList.add(
          "text-danger"
        );

        emailMessage.textContent =
          "Please use a valid email address ending with .com.";

      }

    }

  }


  /* =====================================================
     RESTORE PHONE VALIDATION
  ====================================================== */

  if (
    phone &&
    phone.value !== ""
  ) {

    phone.value =
      phone.value.replace(
        /\D/g,
        ""
      );


    if (
      phone.value.length > 11
    ) {

      phone.value =
        phone.value.substring(
          0,
          11
        );

    }


    const phoneValid =
      /^09[0-9]{9}$/.test(
        phone.value
      );


    phone.classList.add(
      phoneValid
        ? "is-valid"
        : "is-invalid"
    );


    const phoneMessage =
      document.getElementById(
        "registerPhoneMessage"
      );


    if (phoneMessage) {

      if (phoneValid) {

        phoneMessage.classList.remove(
          "text-danger"
        );

        phoneMessage.classList.add(
          "text-success"
        );

        phoneMessage.textContent =
          "Phone number is valid.";

      }

      else {

        phoneMessage.classList.remove(
          "text-success"
        );

        phoneMessage.classList.add(
          "text-danger"
        );

        phoneMessage.textContent =
          "Please enter an 11-digit phone number.";

      }

    }

  }

});