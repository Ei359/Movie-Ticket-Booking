'use strict';


document.addEventListener(
    'DOMContentLoaded',
    function () {

        /* =====================================================
           PAGE
        ====================================================== */

        const page =
            document.getElementById(
                'settingsPage'
            );


        /* =====================================================
           PROFILE ELEMENTS
        ====================================================== */

        const profileForm =
            document.getElementById(
                'profileForm'
            );


        const profileImage =
            document.getElementById(
                'profileImage'
            );


        const profilePreview =
            document.getElementById(
                'profilePreview'
            );


        const profilePlaceholder =
            document.getElementById(
                'profilePlaceholder'
            );


        const saveProfileButton =
            document.getElementById(
                'saveProfileButton'
            );


        const removePhotoForm =
            document.getElementById(
                'removePhotoForm'
            );


        const removePhotoButton =
            document.getElementById(
                'removePhotoButton'
            );


        /* =====================================================
           PASSWORD ELEMENTS
        ====================================================== */

        const passwordForm =
            document.getElementById(
                'changePasswordForm'
            );


        const newPassword =
            document.getElementById(
                'newPassword'
            );


        const confirmPassword =
            document.getElementById(
                'confirmPassword'
            );


        const passwordMatchMessage =
            document.getElementById(
                'passwordMatchMessage'
            );


        const changePasswordButton =
            document.getElementById(
                'changePasswordButton'
            );


        /* =====================================================
           PREFERENCES ELEMENTS
        ====================================================== */

        const preferencesForm =
            document.getElementById(
                'preferencesForm'
            );


        const savePreferencesButton =
            document.getElementById(
                'savePreferencesButton'
            );


        const notificationSwitches =
            document.querySelectorAll(
                '.notification-switch'
            );


        /* =====================================================
           DELETE ACCOUNT ELEMENTS
        ====================================================== */

        const deleteAccountForm =
            document.getElementById(
                'deleteAccountForm'
            );


        const deleteConfirmation =
            document.getElementById(
                'deleteConfirmation'
            );


        const deleteAccountButton =
            document.getElementById(
                'deleteAccountButton'
            );


        /* =====================================================
           BUTTON LOADING
        ====================================================== */

        function startLoading(
            button,
            message
        ) {

            if (!button) {

                return;
            }


            if (
                !button.dataset.originalHtml
            ) {

                button.dataset.originalHtml =
                    button.innerHTML;
            }


            button.disabled =
                true;


            button.innerHTML =
                '<span '
                +
                'class="spinner-border spinner-border-sm me-2" '
                +
                'aria-hidden="true">'
                +
                '</span>'
                +
                message;
        }


        function restoreButton(
            button
        ) {

            if (
                !button
                ||
                !button.dataset.originalHtml
            ) {

                return;
            }


            button.innerHTML =
                button.dataset.originalHtml;


            button.disabled =
                false;


            delete button.dataset.originalHtml;
        }


        /* =====================================================
           PROFILE PHOTO PREVIEW
        ====================================================== */

        if (
            profileImage
            &&
            profilePreview
        ) {

            profileImage.addEventListener(
                'change',
                function () {

                    const file =
                        profileImage.files
                        &&
                        profileImage.files.length
                            ? profileImage.files[0]
                            : null;


                    if (!file) {

                        return;
                    }


                    /* =========================================
                       MAX FILE SIZE = 2 MB
                    ========================================== */

                    if (
                        file.size
                        >
                        2 * 1024 * 1024
                    ) {

                        window.alert(
                            'Profile photo must be 2 MB or smaller.'
                        );


                        profileImage.value =
                            '';


                        return;
                    }


                    /* =========================================
                       IMAGE TYPE
                    ========================================== */

                    const allowedTypes = [

                        'image/jpeg',
                        'image/png',
                        'image/webp'

                    ];


                    if (
                        file.type
                        &&
                        !allowedTypes.includes(
                            file.type
                        )
                    ) {

                        window.alert(
                            'Choose a JPG, PNG or WEBP image.'
                        );


                        profileImage.value =
                            '';


                        return;
                    }


                    /* =========================================
                       IMAGE PREVIEW
                    ========================================== */

                    const reader =
                        new FileReader();


                    reader.onload =
                        function (event) {

                            profilePreview.src =
                                event.target.result;


                            profilePreview.classList.remove(
                                'd-none'
                            );


                            if (
                                profilePlaceholder
                            ) {

                                profilePlaceholder.classList.add(
                                    'd-none'
                                );
                            }
                        };


                    reader.readAsDataURL(
                        file
                    );
                }
            );
        }


        /* =====================================================
           SAVE PROFILE
        ====================================================== */

        if (
            profileForm
            &&
            saveProfileButton
        ) {

            profileForm.addEventListener(
                'submit',
                function (event) {

                    if (
                        !profileForm.checkValidity()
                    ) {

                        event.preventDefault();

                        event.stopPropagation();


                        profileForm.classList.add(
                            'was-validated'
                        );


                        const invalid =
                            profileForm.querySelector(
                                ':invalid'
                            );


                        if (invalid) {

                            invalid.focus();
                        }


                        return;
                    }


                    startLoading(
                        saveProfileButton,
                        'Saving...'
                    );
                }
            );
        }


        /* =====================================================
           REMOVE PROFILE PHOTO
        ====================================================== */

        if (
            removePhotoForm
            &&
            removePhotoButton
        ) {

            removePhotoForm.addEventListener(
                'submit',
                function (event) {

                    const confirmed =
                        window.confirm(
                            'Are you sure you want to remove your profile photo?'
                        );


                    if (!confirmed) {

                        event.preventDefault();

                        return;
                    }


                    startLoading(
                        removePhotoButton,
                        'Removing...'
                    );
                }
            );
        }


        /* =====================================================
           PASSWORD SHOW / HIDE
        ====================================================== */

        const toggleButtons =
            document.querySelectorAll(
                '.password-toggle'
            );


        toggleButtons.forEach(
            function (button) {

                button.addEventListener(
                    'click',
                    function () {

                        const targetId =
                            button.getAttribute(
                                'data-password-target'
                            );


                        const input =
                            document.getElementById(
                                targetId
                            );


                        if (!input) {

                            return;
                        }


                        const showing =
                            input.type ===
                            'text';


                        input.type =
                            showing
                                ? 'password'
                                : 'text';


                        const icon =
                            button.querySelector(
                                'i'
                            );


                        if (icon) {

                            icon.className =
                                showing
                                    ? 'fa-regular fa-eye'
                                    : 'fa-regular fa-eye-slash';
                        }
                    }
                );
            }
        );


        /* =====================================================
           PASSWORD REQUIREMENTS
        ====================================================== */

        const passwordRules = [

            {
                id:
                    'ruleLength',

                test:
                    function (value) {

                        return (
                            value.length >= 8
                        );
                    }
            },

            {
                id:
                    'ruleUpper',

                test:
                    function (value) {

                        return (
                            /[A-Z]/.test(
                                value
                            )
                        );
                    }
            },

            {
                id:
                    'ruleLower',

                test:
                    function (value) {

                        return (
                            /[a-z]/.test(
                                value
                            )
                        );
                    }
            },

            {
                id:
                    'ruleNumber',

                test:
                    function (value) {

                        return (
                            /\d/.test(
                                value
                            )
                        );
                    }
            },

            {
                id:
                    'ruleSpecial',

                test:
                    function (value) {

                        return (
                            /[@$!%*?&^#()_\-+=]/.test(
                                value
                            )
                        );
                    }
            }

        ];


        function renderRule(
            element,
            passed
        ) {

            if (!element) {

                return;
            }


            const icon =
                element.querySelector(
                    'i'
                );


            element.classList.toggle(
                'text-success',
                passed
            );


            element.classList.toggle(
                'text-body-secondary',
                !passed
            );


            if (icon) {

                icon.className =
                    passed
                        ? 'fa-solid fa-circle-check me-2'
                        : 'fa-regular fa-circle me-2';
            }
        }


        function validateNewPassword() {

            if (!newPassword) {

                return true;
            }


            const value =
                newPassword.value;


            /*
             * Empty is allowed before user starts typing.
             */
            if (value === '') {

                newPassword.setCustomValidity(
                    ''
                );


                passwordRules.forEach(
                    function (rule) {

                        renderRule(
                            document.getElementById(
                                rule.id
                            ),
                            false
                        );
                    }
                );


                return true;
            }


            let valid =
                true;


            passwordRules.forEach(
                function (rule) {

                    const passed =
                        rule.test(
                            value
                        );


                    renderRule(
                        document.getElementById(
                            rule.id
                        ),
                        passed
                    );


                    if (!passed) {

                        valid =
                            false;
                    }
                }
            );


            newPassword.setCustomValidity(
                valid
                    ? ''
                    : 'Password requirements are not complete.'
            );


            return valid;
        }


        /* =====================================================
           PASSWORD MATCH
        ====================================================== */

        function validatePasswordMatch() {

            if (
                !newPassword
                ||
                !confirmPassword
                ||
                !passwordMatchMessage
            ) {

                return true;
            }


            if (
                confirmPassword.value === ''
            ) {

                confirmPassword.setCustomValidity(
                    ''
                );


                passwordMatchMessage.className =
                    'small mt-2 d-none';


                passwordMatchMessage.textContent =
                    '';


                return true;
            }


            const match =
                newPassword.value
                ===
                confirmPassword.value;


            confirmPassword.setCustomValidity(
                match
                    ? ''
                    : 'Passwords do not match.'
            );


            passwordMatchMessage.className =
                match
                    ? 'small mt-2 text-success'
                    : 'small mt-2 text-danger';


            passwordMatchMessage.innerHTML =
                match
                    ?
                    '<i class="fa-solid fa-circle-check me-1"></i>'
                    +
                    'Passwords match.'
                    :
                    '<i class="fa-solid fa-circle-xmark me-1"></i>'
                    +
                    'Passwords do not match.';


            return match;
        }


        if (newPassword) {

            newPassword.addEventListener(
                'input',
                function () {

                    validateNewPassword();

                    validatePasswordMatch();
                }
            );
        }


        if (confirmPassword) {

            confirmPassword.addEventListener(
                'input',
                validatePasswordMatch
            );
        }


        /* =====================================================
           CHANGE PASSWORD
        ====================================================== */

        if (
            passwordForm
            &&
            changePasswordButton
        ) {

            passwordForm.addEventListener(
                'submit',
                function (event) {

                    validateNewPassword();

                    validatePasswordMatch();


                    if (
                        !passwordForm.checkValidity()
                    ) {

                        event.preventDefault();

                        event.stopPropagation();


                        passwordForm.classList.add(
                            'was-validated'
                        );


                        const invalid =
                            passwordForm.querySelector(
                                ':invalid'
                            );


                        if (invalid) {

                            invalid.focus();
                        }


                        return;
                    }


                    startLoading(
                        changePasswordButton,
                        'Updating...'
                    );
                }
            );
        }


        /* =====================================================
           THEME
        ====================================================== */

        function getSystemTheme() {

            if (
                window.matchMedia
                &&
                window.matchMedia(
                    '(prefers-color-scheme: dark)'
                ).matches
            ) {

                return 'dark';
            }


            return 'light';
        }


        function applyTheme(
            preference
        ) {

            let theme =
                preference;


            if (
                preference ===
                'system'
            ) {

                theme =
                    getSystemTheme();
            }


            if (
                theme !== 'light'
                &&
                theme !== 'dark'
            ) {

                theme =
                    'light';
            }


            document.documentElement.setAttribute(
                'data-bs-theme',
                theme
            );
        }


        const themeOptions =
            document.querySelectorAll(
                '.theme-option'
            );


        themeOptions.forEach(
            function (option) {

                option.addEventListener(
                    'change',
                    function () {

                        if (
                            option.checked
                        ) {

                            applyTheme(
                                option.value
                            );
                        }
                    }
                );
            }
        );


        const savedTheme =
            page
                ?
                page.getAttribute(
                    'data-theme'
                )
                :
                'system';


        if (savedTheme) {

            applyTheme(
                savedTheme
            );
        }


        /* =====================================================
           SYSTEM THEME CHANGE
        ====================================================== */

        if (
            window.matchMedia
        ) {

            const media =
                window.matchMedia(
                    '(prefers-color-scheme: dark)'
                );


            /*
             * Some older browsers do not support
             * addEventListener on MediaQueryList.
             */
            if (
                typeof media.addEventListener
                ===
                'function'
            ) {

                media.addEventListener(
                    'change',
                    function () {

                        const selectedSystem =
                            document.querySelector(
                                '.theme-option[value="system"]:checked'
                            );


                        if (selectedSystem) {

                            applyTheme(
                                'system'
                            );
                        }
                    }
                );
            }
        }


        /* =====================================================
           NOTIFICATION PREFERENCES

           No AJAX.
           No real-time update.

           The customer chooses ON/OFF and then
           clicks Save Preferences.
        ====================================================== */

        function updateNotificationAppearance(
            notificationSwitch
        ) {

            if (!notificationSwitch) {

                return;
            }


            const row =
                notificationSwitch.closest(
                    '[data-notification-row]'
                )
                ||
                notificationSwitch.closest(
                    '.d-flex'
                );


            if (row) {

                row.classList.toggle(
                    'opacity-75',
                    !notificationSwitch.checked
                );
            }
        }


        notificationSwitches.forEach(
            function (notificationSwitch) {

                updateNotificationAppearance(
                    notificationSwitch
                );


                notificationSwitch.addEventListener(
                    'change',
                    function () {

                        updateNotificationAppearance(
                            notificationSwitch
                        );
                    }
                );
            }
        );


        /* =====================================================
           SAVE PREFERENCES

           Saves normally through settings.php:
           - Theme
           - Booking notifications
           - Showtime notifications
           - Payment notifications
        ====================================================== */

        if (
            preferencesForm
            &&
            savePreferencesButton
        ) {

            preferencesForm.addEventListener(
                'submit',
                function (event) {

                    if (
                        !preferencesForm.checkValidity()
                    ) {

                        event.preventDefault();

                        event.stopPropagation();


                        preferencesForm.classList.add(
                            'was-validated'
                        );


                        return;
                    }


                    startLoading(
                        savePreferencesButton,
                        'Saving...'
                    );
                }
            );
        }


        /* =====================================================
           DELETE ACCOUNT BUTTON
        ====================================================== */

        function updateDeleteButton() {

            if (
                !deleteConfirmation
                ||
                !deleteAccountButton
            ) {

                return;
            }


            const value =
                deleteConfirmation
                    .value
                    .trim()
                    .toUpperCase();


            deleteAccountButton.disabled =
                value !==
                'DELETE';
        }


        if (deleteConfirmation) {

            deleteConfirmation.addEventListener(
                'input',
                updateDeleteButton
            );
        }


        /* =====================================================
           DELETE ACCOUNT
        ====================================================== */

        if (
            deleteAccountForm
            &&
            deleteAccountButton
        ) {

            deleteAccountForm.addEventListener(
                'submit',
                function (event) {

                    if (
                        !deleteAccountForm
                            .checkValidity()
                    ) {

                        event.preventDefault();

                        event.stopPropagation();


                        deleteAccountForm.classList.add(
                            'was-validated'
                        );


                        return;
                    }


                    if (
                        !deleteConfirmation
                        ||
                        deleteConfirmation
                            .value
                            .trim()
                            .toUpperCase()
                        !==
                        'DELETE'
                    ) {

                        event.preventDefault();

                        return;
                    }


                    const confirmed =
                        window.confirm(
                            'Permanently delete your CineBook account? This action cannot be undone.'
                        );


                    if (!confirmed) {

                        event.preventDefault();

                        return;
                    }


                    startLoading(
                        deleteAccountButton,
                        'Deleting...'
                    );
                }
            );
        }


        /* =====================================================
           SERVER ERROR SECTION
        ====================================================== */

        if (page) {

            const errorSection =
                page.getAttribute(
                    'data-error-section'
                );


            if (errorSection) {

                window.setTimeout(
                    function () {

                        const section =
                            document.getElementById(
                                errorSection
                            );


                        if (section) {

                            section.scrollIntoView({

                                behavior:
                                    'smooth',

                                block:
                                    'start'

                            });
                        }
                    },
                    150
                );
            }
        }


        /* =====================================================
           RESTORE BUTTONS AFTER BROWSER BACK
        ====================================================== */

        window.addEventListener(
            'pageshow',
            function () {

                restoreButton(
                    saveProfileButton
                );


                restoreButton(
                    removePhotoButton
                );


                restoreButton(
                    changePasswordButton
                );


                restoreButton(
                    savePreferencesButton
                );


                if (
                    deleteAccountButton
                    &&
                    deleteAccountButton
                        .dataset
                        .originalHtml
                ) {

                    restoreButton(
                        deleteAccountButton
                    );
                }


                updateDeleteButton();


                notificationSwitches.forEach(
                    function (
                        notificationSwitch
                    ) {

                        updateNotificationAppearance(
                            notificationSwitch
                        );
                    }
                );
            }
        );


        /* =====================================================
           INITIAL STATE
        ====================================================== */

        validateNewPassword();

        validatePasswordMatch();

        updateDeleteButton();

    }
);