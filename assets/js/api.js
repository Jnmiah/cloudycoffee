"use strict";

const apiButton = document.querySelector("#loadApiData");
const apiOutput = document.querySelector("#apiOutput");

if (apiButton && apiOutput) {
    apiButton.addEventListener("click", async function () {
        apiButton.disabled = true;
        apiOutput.textContent = "Loading JSON data...";

        try {
            const response = await fetch(
                "https://jsonplaceholder.typicode.com/todos/1"
            );

            if (!response.ok) {
                throw new Error(`HTTP error ${response.status}`);
            }

            const data = await response.json();

            apiOutput.textContent =
                `Returned title: ${data.title}`;
        } catch (error) {
            console.error(error);
            apiOutput.textContent =
                "The public web-service data could not be loaded.";
        } finally {
            apiButton.disabled = false;
        }
    });
}
