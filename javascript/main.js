document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("reservationForm");
  if (!form) {
    return;
  }

  const nameInput = document.getElementById("name");
  const emailInput = document.getElementById("email");
  const phoneInput = document.getElementById("phone");
  const dateInput = document.getElementById("date");
  const guestsInput = document.getElementById("guests");
  const mealInput = document.getElementById("meal");
  const requestsInput = document.getElementById("requests");
  const submitBtn = document.getElementById("submitBtn");
  const statusBox = document.getElementById("formStatus");

  const getTodayISO = () => {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, "0");
    const day = String(now.getDate()).padStart(2, "0");
    return `${year}-${month}-${day}`;
  };

  // Prevent selecting past dates in the date picker
  dateInput.min = getTodayISO();

  const setFieldError = (input, message) => {
    const errorEl = document.getElementById(`${input.id}Error`);
    if (errorEl) {
      errorEl.textContent = message;
    }
    if (message) {
      input.classList.add("is-invalid");
      input.setAttribute("aria-invalid", "true");
    } else {
      input.classList.remove("is-invalid");
      input.removeAttribute("aria-invalid");
    }
  };

  const showStatus = (type, message) => {
    statusBox.className = `form-status ${type}`;
    statusBox.textContent = message;
  };

  const clearStatus = () => {
    statusBox.className = "form-status";
    statusBox.textContent = "";
  };

  const validators = {
    name(value) {
      const trimmed = value.trim();
      if (!trimmed) {
        return "Please enter your full name.";
      }
      if (trimmed.length < 2) {
        return "Full name must be at least 2 characters.";
      }
      if (!/^[a-zA-Z\s.'-]+$/.test(trimmed)) {
        return "Full name may only contain letters, spaces, apostrophes, periods, or hyphens.";
      }
      return "";
    },

    email(value) {
      const trimmed = value.trim();
      if (!trimmed) {
        return "Please enter your email address.";
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(trimmed)) {
        return "Please enter a valid email address (e.g. name@example.com).";
      }
      return "";
    },

    phone(value) {
      const trimmed = value.trim();
      if (!trimmed) {
        return "Please enter your telephone number.";
      }
      const digitsOnly = trimmed.replace(/[\s\-()+]/g, "");
      if (!/^\d{9,15}$/.test(digitsOnly)) {
        return "Please enter a valid telephone number (9 to 15 digits, e.g. 0712 345 678).";
      }
      return "";
    },

    date(value) {
      if (!value) {
        return "Please choose a reservation date.";
      }
      if (value < getTodayISO()) {
        return "Reservation date cannot be in the past.";
      }
      return "";
    },

    guests(value) {
      const count = Number(value);
      if (!value || !Number.isInteger(count)) {
        return "Please enter the number of guests.";
      }
      if (count < 1 || count > 30) {
        return "Number of guests must be between 1 and 30.";
      }
      return "";
    },

    requests(value) {
      if (value.length > 500) {
        return "Special requests must not exceed 500 characters.";
      }
      return "";
    }
  };

  const validateField = (input) => {
    const rule = validators[input.id];
    if (!rule) {
      return true;
    }
    const errorMessage = rule(input.value);
    setFieldError(input, errorMessage);
    return !errorMessage;
  };

  const fieldsToValidate = [nameInput, emailInput, phoneInput, dateInput, guestsInput, requestsInput];

  fieldsToValidate.forEach((input) => {
    input.addEventListener("blur", () => validateField(input));
    input.addEventListener("input", () => {
      if (input.classList.contains("is-invalid")) {
        validateField(input);
      }
      clearStatus();
    });
  });

  mealInput.addEventListener("change", () => {
    setFieldError(mealInput, "");
    clearStatus();
  });

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    clearStatus();

    let firstInvalid = null;
    let allValid = true;

    for (const input of fieldsToValidate) {
      const isValid = validateField(input);
      if (!isValid) {
        allValid = false;
        if (!firstInvalid) {
          firstInvalid = input;
        }
      }
    }

    if (!allValid) {
      showStatus("error", "Please fix the highlighted fields before submitting your reservation.");
      firstInvalid.focus();
      return;
    }

    if (window.location.protocol === "file:") {
      showStatus(
        "error",
        "PHP reservations require a web server. Please open this site through XAMPP (http://localhost/mama-njeri/html/index.html)."
      );
      return;
    }

    submitBtn.disabled = true;
    submitBtn.textContent = "Submitting...";

    try {
      const response = await fetch(form.getAttribute("action"), {
        method: "POST",
        body: new FormData(form),
        headers: {
          Accept: "application/json"
        }
      });

      const data = await response.json();

      if (!response.ok || !data.success) {
        if (data.errors && typeof data.errors === "object") {
          Object.entries(data.errors).forEach(([fieldName, message]) => {
            const targetInput = document.getElementById(fieldName);
            if (targetInput) {
              setFieldError(targetInput, message);
            }
          });
        }
        showStatus("error", data.message || "Could not save your reservation. Please try again.");
        return;
      }

      const refText = data.reservationId ? ` (Reference #${data.reservationId})` : "";
      showStatus("success", `${data.message}${refText}`);
      form.reset();
      guestsInput.value = "2";
      dateInput.min = getTodayISO();
      fieldsToValidate.forEach((input) => setFieldError(input, ""));
      setFieldError(mealInput, "");
    } catch (error) {
      showStatus(
        "error",
        "Unable to reach the reservation server. Ensure Apache and MySQL are running in XAMPP."
      );
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = "Submit Reservation";
    }
  });
});
