document.addEventListener("DOMContentLoaded", function () {

    if (window.lucide) {
        lucide.createIcons();
    }

    const navLinks = document.querySelectorAll(".nav-link");

    navLinks.forEach(function (link) {

        link.addEventListener("click", function () {

            navLinks.forEach(function (item) {
                item.classList.remove("active");
            });

            link.classList.add("active");

        });

    });

    const requestButton = document.getElementById("newRequest");

    requestButton.addEventListener("click", function () {

        document.getElementById("requestMessage").textContent =
            "Document request functionality will be available after database integration.";

    });

});