"use strict";

const registrationForm = document.querySelector("#registrationForm");
const clientError = document.querySelector("#clientError");

if (registrationForm && clientError) {
    registrationForm.addEventListener("submit", function (event) {
        const name = document.querySelector("#name").value.trim();
        const email = document.querySelector("#email").value.trim();
        const password = document.querySelector("#password").value;
        const confirmPassword =
            document.querySelector("#confirmPassword").value;

        clientError.classList.add("hidden");
        clientError.textContent = "";

        let message = "";

        if (name.length < 2) {
            message = "Enter your full name.";
        } else if (!isValidEmail(email)) {
            message = "Enter a valid email address.";
        } else if (password.length < 8) {
            message = "Password must contain at least 8 characters.";
        } else if (password !== confirmPassword) {
            message = "The passwords do not match.";
        }

        if (message !== "") {
            event.preventDefault();
            clientError.textContent = message;
            clientError.classList.remove("hidden");
            clientError.scrollIntoView({
                behavior: "smooth",
                block: "center"
            });
        }
    });
}

function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}
