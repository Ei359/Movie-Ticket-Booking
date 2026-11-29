(function () {

"use strict";


const savedTheme =
localStorage.getItem("admin-theme") || "light";


document.documentElement.setAttribute(
    "data-bs-theme",
    savedTheme
);



window.changeTheme = function(theme){


    document.documentElement.setAttribute(
        "data-bs-theme",
        theme
    );


    localStorage.setItem(
        "admin-theme",
        theme
    );


    updateThemeButton(theme);

};



function updateThemeButton(theme){


document.querySelectorAll(".theme-btn")
.forEach(function(button){


button.classList.remove(
    "btn-light",
    "btn-dark",
    "btn-outline-light"
);



if(button.dataset.theme === theme){


button.classList.add(
    "btn-light"
);


}else{


button.classList.add(
    "btn-outline-light"
);


}


});


}



document.addEventListener(
"DOMContentLoaded",
function(){

updateThemeButton(savedTheme);

});



})();