// Blood Connect - Donor and Receiver form validation.
// Form data is submitted to the matching PHP page after validation.

const profileForm = document.getElementById("profileForm");
const availabilityForm = document.getElementById("availabilityForm");
const searchForm = document.getElementById("searchBloodForm");
const requestForm = document.getElementById("requestBloodForm");

if (profileForm) {
    profileForm.addEventListener("submit", function (event) {
        clearErrors(profileForm);
        let valid = true;

        const fullName = document.getElementById("fullName");
        const email = document.getElementById("email");
        const phone = document.getElementById("phone");
        const address = document.getElementById("address");

        if (fullName.value.trim() === "") {
            showError(fullName, "Full name is required.");
            valid = false;
        } else if (!/^[A-Za-z ]+$/.test(fullName.value.trim())) {
            showError(fullName, "Only letters and spaces are allowed.");
            valid = false;
        }

        if (email.value.trim() === "") {
            showError(email, "Email is required.");
            valid = false;
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
            showError(email, "Invalid email address.");
            valid = false;
        }

        if (phone.value.trim() === "") {
            showError(phone, "Phone number is required.");
            valid = false;
        } else if (!/^01[0-9]{9}$/.test(phone.value.trim())) {
            showError(phone, "Phone number must start with 01 and contain 11 digits.");
            valid = false;
        }

        if (address.value.trim() !== "" && address.value.trim().length < 10) {
            showError(address, "Address must be at least 10 characters.");
            valid = false;
        }

        if (!valid) {
            event.preventDefault();
        }
    });
}

if (availabilityForm) {
    availabilityForm.addEventListener("submit", function (event) {
        clearErrors(availabilityForm);
        let valid = true;

        const preferredDate = document.getElementById("preferredDate");
        const timeSlot = document.getElementById("timeSlot");

        if (preferredDate.value === "") {
            showError(preferredDate, "Please select a preferred date.");
            valid = false;
        } else {
            const selectedDate = new Date(preferredDate.value + "T00:00:00");
            const today = new Date();
            today.setHours(0, 0, 0, 0);

            if (selectedDate < today) {
                showError(preferredDate, "Date cannot be in the past.");
                valid = false;
            }
        }

        if (timeSlot.value.trim() === "") {
            showError(timeSlot, "Please enter a time slot.");
            valid = false;
        } else if (!/^(0?[1-9]|1[0-2]):[0-5][0-9] ?(AM|PM)$/i.test(timeSlot.value.trim())) {
            showError(timeSlot, "Use this format: 10:00 AM");
            valid = false;
        }

        if (!valid) {
            event.preventDefault();
        }
    });
}

if (searchForm) {
    searchForm.addEventListener("submit", function (event) {
        clearErrors(searchForm);
        const unitsNeeded = document.getElementById("unitsNeeded");
        const quantity = Number(unitsNeeded.value);

        if (unitsNeeded.value.trim() === "" || !Number.isInteger(quantity) || quantity < 1) {
            showError(unitsNeeded, "Enter a valid quantity (minimum 1).");
            event.preventDefault();
        }
    });
}

if (requestForm) {
    requestForm.addEventListener("submit", function (event) {
        clearErrors(requestForm);
        let valid = true;

        const units = document.getElementById("requiredUnits");
        const hospital = document.getElementById("hospitalName");
        const reason = document.getElementById("reason");
        const quantity = Number(units.value);

        if (units.value.trim() === "" || !Number.isInteger(quantity) || quantity < 1) {
            showError(units, "Enter a valid quantity (minimum 1).");
            valid = false;
        }

        if (hospital.value.trim() !== "" && hospital.value.trim().length < 3) {
            showError(hospital, "Hospital name must be at least 3 characters.");
            valid = false;
        }

        if (reason.value.trim().length > 200) {
            showError(reason, "Notes cannot be more than 200 characters.");
            valid = false;
        }

        if (!valid) {
            event.preventDefault();
        }
    });
}

function showError(input, message) {
    input.classList.add("errorBorder");
    input.classList.remove("successBorder");

    let errorBox = document.getElementById(input.id + "Error");
    if (errorBox === null) {
        errorBox = document.createElement("small");
        errorBox.id = input.id + "Error";
        errorBox.className = "error";
        input.parentNode.appendChild(errorBox);
    }
    errorBox.textContent = message;
}

function clearErrors(form) {
    const errors = form.querySelectorAll(".error");
    errors.forEach(function (item) {
        item.textContent = "";
    });

    const fields = form.querySelectorAll("input, select, textarea");
    fields.forEach(function (field) {
        field.classList.remove("errorBorder");
        field.classList.remove("successBorder");
    });
}