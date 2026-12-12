document.addEventListener("DOMContentLoaded", function () {

    const steps = document.querySelectorAll(".form-step");
    const indicators = document.querySelectorAll(".step");

    const form = document.getElementById("requestForm");
    const documentList = document.getElementById("documentList");

    let currentStep = 0;

    const money = new Intl.NumberFormat("en-PH", {
        style: "currency",
        currency: "PHP"
    });

    // DISPLAY CURRENT STEP

    function showStep(index) {

        steps.forEach((step, i) => {

            step.classList.toggle("active", i === index);
            step.hidden = i !== index;

        });

        indicators.forEach((step, i) => {

            step.classList.toggle("active", i === index);
            step.classList.toggle("completed", i < index);

        });

        const progress = ((index + 1) / steps.length) * 100;

        document.getElementById("progressBar")
            .style.width = progress + "%";

        document.getElementById("progressPercent")
            .textContent = progress + "%";

        document.getElementById("stepLabel")
            .textContent = `STEP 0${index + 1} / 04`;

    }

    // GET SELECTED PURPOSE

    function selectedPurpose() {
        return Array.from(document.querySelectorAll('input[name="typeid[]"]:checked')).map(x => Number(x.value));
    }
    function selectedDocuments() {
        return Array.from(documentList.querySelectorAll('input:checked')).map(input => {
            const doc = requestData.documents.find(d => Number(d.docid) === Number(input.value));
            return {...doc, typeid: Number(input.dataset.typeid)};
        });
    }

    // CALCULATE TOTAL FEE

    function calculateTotal() {

        const total = selectedDocuments().reduce(
            (sum, doc) => sum + Math.round(Number(doc.fee) * 100),
            0
        ) / 100;

        document.getElementById("totalFee")
            .textContent = money.format(total);

        document.getElementById("reviewTotal")
            .textContent = money.format(total);

        return total;

    }

    // LOAD DOCUMENTS BASED ON PURPOSE

    function loadDocuments() {

        const purposes = selectedPurpose();
        const previous = new Set(selectedDocuments().map(d => `${d.typeid}:${d.docid}`));
        documentList.replaceChildren();
        for (const typeid of purposes) {
            const heading = document.createElement('h3');
            heading.textContent = requestData.purposes.find(p => Number(p.typeid) === typeid).typename;
            documentList.appendChild(heading);
            const allowedIds = requestData.mappings.filter(m => Number(m.typeid) === typeid).flatMap(m => String(m.credentials_docs).split(',').map(Number));
            const available = requestData.documents.filter(d => allowedIds.includes(Number(d.docid)));
            available.forEach(doc => {
            const card = document.createElement("label");
            card.className = "document-card";

            const checkbox = document.createElement("input");

            checkbox.type = "checkbox";
            checkbox.name = `documents[${typeid}][]`;
            checkbox.dataset.typeid = typeid;
            checkbox.value = doc.docid;

            checkbox.checked = previous.has(`${typeid}:${doc.docid}`);

            const info = document.createElement("div");
            info.className = "document-info";

            const name = document.createElement("strong");
            name.textContent = doc.document;

            info.appendChild(name);

            const price = document.createElement("span");
            price.className = "document-price";

            price.textContent = money.format(Number(doc.fee));

            card.append(checkbox, info, price);

            documentList.appendChild(card);

            checkbox.addEventListener("change", calculateTotal);

        });

        if (available.length === 0) {

            const empty = document.createElement("p"); empty.textContent = "No documents available for this purpose."; documentList.appendChild(empty);

        }

        }
        calculateTotal();

    }

    // VALIDATE CURRENT STEP

    function validateStep() {

        const fields = steps[currentStep].querySelectorAll(
            "input, textarea, select"
        );

        for (const field of fields) {

            if (!field.checkValidity()) {

                field.reportValidity();
                return false;

            }

        }

        if (currentStep === 1 && !selectedPurpose().length) { alert("Select at least one purpose."); return false; }
        if (currentStep === 2 &&
            selectedPurpose().some(id => !selectedDocuments().some(d => d.typeid === id))) {

            alert("Please select at least one document.");

            return false;

        }

        return true;

    }

    // CREATE REVIEW INFORMATION

    function buildReview() {

        const review = document.getElementById("reviewDetails");

        review.replaceChildren();

        function addRow(label, value) {

            const row = document.createElement("div");
            row.className = "review-row";

            const heading = document.createElement("small");
            heading.textContent = label;

            const content = document.createElement("strong");
            content.textContent = value;

            row.append(heading, content);

            review.appendChild(row);

        }

        const purpose = requestData.purposes.filter(p => selectedPurpose().includes(Number(p.typeid))).map(p => p.typename).join(", ");

        addRow(
            "Full Name",
            document.getElementById("fullname").value
        );

        addRow(
            "Student ID",
            document.getElementById("idno").value
        );

        addRow(
            "Program",
            document.getElementById("programcode").value
        );

        addRow(
            "Year Graduated",
            document.getElementById("yeargraduated").value
        );

        addRow(
            "Mobile Number",
            document.getElementById("mobileno").value
        );

        addRow(
            "Messenger Name",
            document.getElementById("messengername").value
        );

        addRow(
            "Request Purpose",
            purpose
        );

        selectedDocuments().forEach(doc => {

            addRow(
                requestData.purposes.find(p => Number(p.typeid) === doc.typeid).typename + ": " + doc.document,
                money.format(Number(doc.fee))
            );

        });

        addRow(
            "Additional Comments",
            document.getElementById("comments").value || "None"
        );

        calculateTotal();

        document.getElementById("confirmRequest").checked = false;
        document.getElementById("submitRequest").disabled = true;

    }

    // CONTINUE BUTTON

    document.querySelectorAll(".next-step").forEach(button => {

        button.addEventListener("click", function () {

            if (!validateStep()) return;

            if (currentStep >= steps.length - 1) return;

            if (currentStep === 1) {
                loadDocuments();
            }

            if (currentStep === 2) {
                buildReview();
            }

            currentStep++;

            showStep(currentStep);

        });

    });

    // PREVIOUS BUTTON

    document.querySelectorAll(".prev-step").forEach(button => {

        button.addEventListener("click", function () {

            if (currentStep > 0) {

                currentStep--;

                showStep(currentStep);

            }

        });

    });

    // =====================================
// SUBMIT DOCUMENT REQUEST
// =====================================

const confirmRequest =
    document.getElementById("confirmRequest");

const submitRequest =
    document.getElementById("submitRequest");

const requestMessage =
    document.getElementById("requestMessage");

let submitting = false;

// Enable button after confirmation

confirmRequest.addEventListener("change", function () {

    submitRequest.disabled =
        submitting || !this.checked;

});

// Submit request to PHP API

form.addEventListener("submit", async function (event) {

    event.preventDefault();

    if (submitting) return;

    if (currentStep !== steps.length - 1) return;

    if (!form.reportValidity()) return;

    if (selectedDocuments().length === 0) {
        alert("Please select at least one document.");
        return;
    }

    if (!confirmRequest.checked) {

        requestMessage.style.color = "#f87171";

        requestMessage.textContent =
            "Please confirm your information.";

        return;
    }

    if (!window.confirm("Submit this credential request? Please verify your selections and fees.")) return;
    const formData = new FormData(form);

    formData.append("create_request", "1");

    submitting = true;
    submitRequest.disabled = true;

    requestMessage.style.color = "#c084fc";

    requestMessage.textContent =
        "Submitting your request...";

    let success = false;

    try {

        const response = await fetch(
            "api/api_controller.php",
            {
                method: "POST",
                body: formData
            }
        );

        if (!response.ok) {
            throw new Error("Server request failed.");
        }

        const result = await response.json();

        if (result.status === "success") {

            success = true;

            requestMessage.style.color = "#86efac";

            requestMessage.textContent =
                result.message;

            submitRequest.textContent =
                "Request Submitted";

            setTimeout(function () {

                window.location.href = "index.php";

            }, 1500);

        } else {

            requestMessage.style.color = "#f87171";

            requestMessage.textContent =
                result.message || "Unable to submit request.";

        }

    } catch (error) {

        console.error(error);

        requestMessage.style.color = "#f87171";

        requestMessage.textContent =
            "Server error. Check your request history before retrying.";

    } finally {

        if (!success) {
            submitting = false;
            submitRequest.disabled = !confirmRequest.checked;
        }

    }

});

showStep(0);

});