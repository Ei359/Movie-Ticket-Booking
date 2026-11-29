document.addEventListener("DOMContentLoaded", function () {


    const params = new URLSearchParams(
        window.location.search
    );


    const movieId = params.get("id");


    if (!movieId) {
        return;
    }



    let check = setInterval(function(){


        const movie =
            document.getElementById(
                "movie-" + movieId
            );



        if(movie){


            // Auto scroll

            movie.scrollIntoView({

                behavior: "smooth",

                block: "center"

            });



            // Cinema highlight style

            movie.style.position = "relative";

            movie.style.zIndex = "10";

            movie.style.transform =
                "scale(1.08)";


            movie.style.transition =
                "all 0.5s ease";


            movie.style.filter =
                "drop-shadow(0 0 20px rgba(255,193,7,0.9))";



            // Add glow overlay effect

            movie.style.outline =
                "4px solid #ffc107";


            movie.style.outlineOffset =
                "5px";



            // Remove after 5 seconds

            setTimeout(function(){


                movie.style.transform = "";

                movie.style.filter = "";

                movie.style.outline = "";

                movie.style.outlineOffset = "";

                movie.style.zIndex = "";


            },5000);



            clearInterval(check);


        }


    },300);



});