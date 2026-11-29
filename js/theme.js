document.addEventListener("DOMContentLoaded", function () {

    const html = document.documentElement;
    const themeBtn = document.getElementById("themeBtn");


    const savedTheme = localStorage.getItem("theme") || "light";

    setTheme(savedTheme);



    if(themeBtn){

        themeBtn.addEventListener("click",function(){

            let current =
            html.getAttribute("data-bs-theme");


            if(current==="light"){

                setTheme("dark");

            }
            else{

                setTheme("light");

            }

        });

    }



    function setTheme(theme){

        html.setAttribute(
            "data-bs-theme",
            theme
        );


        localStorage.setItem(
            "theme",
            theme
        );



        if(themeBtn){

            if(theme==="dark"){

                themeBtn.innerHTML =
                '<i class="fa-solid fa-sun"></i>';

            }
            else{

                themeBtn.innerHTML =
                '<i class="fa-solid fa-moon"></i>';

            }

        }

    }


});