(function () {
    'use strict';

    const posterInput =
        document.getElementById(
            'poster'
        );

    const posterPreview =
        document.getElementById(
            'posterPreview'
        );

    const posterPlaceholder =
        document.getElementById(
            'posterPlaceholder'
        );

    const description =
        document.getElementById(
            'description'
        );

    const descriptionCount =
        document.getElementById(
            'descriptionCount'
        );


    function updateDescriptionCount() {

        if (
            description &&
            descriptionCount
        ) {

            descriptionCount.textContent =
                description.value.length
                + ' / 5000';
        }
    }


    if (description) {

        description.addEventListener(
            'input',
            updateDescriptionCount
        );

        updateDescriptionCount();
    }


    if (
        !posterInput ||
        !posterPreview ||
        !posterPlaceholder
    ) {
        return;
    }


    posterInput.addEventListener(
        'change',
        function () {

            const file =
                posterInput.files &&
                posterInput.files[0];


            if (!file) {

                posterPreview.removeAttribute(
                    'src'
                );

                posterPreview.classList.add(
                    'd-none'
                );

                posterPlaceholder
                    .classList.remove(
                        'd-none'
                    );

                return;
            }


            if (
                !file.type.startsWith(
                    'image/'
                )
            ) {

                posterInput.value = '';

                posterPreview.removeAttribute(
                    'src'
                );

                posterPreview.classList.add(
                    'd-none'
                );

                posterPlaceholder
                    .classList.remove(
                        'd-none'
                    );

                return;
            }


            const reader =
                new FileReader();


            reader.addEventListener(
                'load',
                function () {

                    posterPreview.src =
                        reader.result;

                    posterPreview
                        .classList.remove(
                            'd-none'
                        );

                    posterPlaceholder
                        .classList.add(
                            'd-none'
                        );
                }
            );


            reader.readAsDataURL(
                file
            );
        }
    );
})();