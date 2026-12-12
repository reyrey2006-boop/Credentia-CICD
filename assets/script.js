
$(document).ready(function () {

    const steps = $(".form-step");
    const indicators = $(".step");
    let currentStep = 0;

    // DISPLAY CURRENT STEP
    function showStep(index) {

        steps.removeClass("active");
        steps.eq(index).addClass("active");

        indicators.removeClass("active completed");

        indicators.each(function (i) {

            if (i < index) {
                $(this).addClass("completed");
            } else if (i === index) {
                $(this).addClass("active");
            }

        });

        let progress = ((index + 1) / steps.length) * 100;

        $("#progressBar").css("width", progress + "%");

        $("#stepLabel").text(
            "STEP 0" + (index + 1) + " / 03"
        );
    }

    // VALIDATE CURRENT STEP
    function validateStep() {

        let valid = true;

        steps.eq(currentStep)
            .find("input, select, textarea")
            .each(function () {

                if (!this.checkValidity()) {
                    this.reportValidity();
                    valid = false;
                    return false;
                }

            });

        return valid;
    }

    // CONTINUE BUTTON
    $(".next-step").on("click", function (e) {

        e.preventDefault();

        if (validateStep() && currentStep < steps.length - 1) {

            currentStep++;
            showStep(currentStep);

        }

    });

    // PREVIOUS BUTTON
    $(".prev-step").on("click", function (e) {

        e.preventDefault();

        if (currentStep > 0) {

            currentStep--;
            showStep(currentStep);

        }

    });

    // SHOW OR HIDE PASSWORD
    $("#togglePassword").on("click", function (e) {

        e.preventDefault();

        const password = $("#password");

        if (password.attr("type") === "password") {

            password.attr("type", "text");
            $(this).text("Hide");

        } else {

            password.attr("type", "password");
            $(this).text("Show");

        }

    });

    // REGISTRATION
    $("#registerForm").on("submit", function (e) {

        e.preventDefault();

        if (steps.length === 0) {
            $("#message").text(
                "Registration layout update is required."
            );
            return;
        }

        if (!validateStep()) {
            return;
        }

        if (currentStep < steps.length - 1) {

            currentStep++;
            showStep(currentStep);
            return;

        }

        // VALIDATE ALL REGISTRATION STEPS
        for (let i = 0; i < steps.length; i++) {

            const fields = steps.eq(i)
                .find("input, select, textarea")
                .toArray();

            const invalid = fields.find(
                field => !field.checkValidity()
            );

            if (invalid) {
                currentStep = i;
                showStep(i);
                invalid.reportValidity();
                return;
            }
        }

        const password = $("#password").val() || "";
        const confirmPassword = $("#confirmPassword").val();

        if (password.length < 8) {

            $("#message")
                .css("color", "#f87171")
                .text("Password must contain at least 8 characters.");

            return;
        }

        if (password !== confirmPassword) {

            $("#message")
                .css("color", "#f87171")
                .text("Passwords do not match.");

            return;
        }

        // DISABLE BUTTON WHILE PROCESSING
        const button = $(this).find('[type="submit"]');
        const originalText = button.html();

        button.prop("disabled", true)
            .text("Creating account...");

        $("#message")
            .css("color", "#c084fc")
            .text("Please wait...");

        // SEND DATA TO PHP API
        $.ajax({

            url: "api/api_controller.php",
            type: "POST",
            dataType: "json",

            data: {
                register: 1,
                idno: $("#idno").val(),
                fullname: $("#fullname").val(),
                bdate: $("#bdate").val(),
                yeargraduated: $("#yeargraduated").val(),
                programcode: $("#programcode").val(),
                emailaddress: $("#emailaddress").val(),
                password: password
            },

            success: function (response) {

                if (response.status === "success") {

                    $("#message")
                        .css("color", "#86efac")
                        .text(response.message);

                    setTimeout(function () {

                        window.location.href = "login.php";

                    }, 1500);

                } else {

                    $("#message")
                        .css("color", "#f87171")
                        .text(response.message);

                    button.prop("disabled", false)
                        .html(originalText);

                }

            },

            error: function (xhr, status, error) {

                $("#message")
                    .css("color", "#f87171")
                    .text("Server error. Please try again.");

                console.error(xhr.responseText);

                button.prop("disabled", false)
                    .html(originalText);

            }

        });

    });

    // INITIALIZE REGISTRATION
    if (steps.length > 0) {
        showStep(currentStep);
    }

});
