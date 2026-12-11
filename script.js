console.log("Happy Paws website loaded successfully!");

document.addEventListener("DOMContentLoaded", function () {

    const buttons = document.querySelectorAll(".btn");

    buttons.forEach(function (button) {

        button.addEventListener("click", function () {

            console.log("Explore Services clicked");

        });

    });

});