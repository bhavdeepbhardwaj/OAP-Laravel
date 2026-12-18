import forge from "node-forge";

document.addEventListener("DOMContentLoaded", () => {
    function encryptPasswordFields(form, fieldIds) {
        const publicKeyInput = form.querySelector("#public-key");

        if (!publicKeyInput?.value) {
            throw new Error("Encryption public key is missing.");
        }

        const publicKey = forge.pki.publicKeyFromPem(publicKeyInput.value);

        const encryptedFields = [];

        try {
            fieldIds.forEach((fieldId) => {
                const input = form.querySelector(`#${fieldId}`);

                if (!input || !input.value) {
                    throw new Error("Required password field is missing.");
                }

                const plainPassword = input.value;

                const encryptedPassword = publicKey.encrypt(
                    plainPassword,
                    "RSAES-PKCS1-V1_5",
                );

                const encodedPassword = forge.util.encode64(encryptedPassword);

                encryptedFields.push({
                    input,
                    plainPassword,
                });

                input.value = encodedPassword;
            });
        } catch (error) {
            // Restore original values if encryption fails.
            encryptedFields.forEach(({ input, plainPassword }) => {
                input.value = plainPassword;
            });

            throw error;
        }
    }

    function attachEncryption(formId, fieldIds, message) {
        const form = document.getElementById(formId);

        if (!form) return;

        let submitting = false;

        form.addEventListener("submit", (event) => {
            if (submitting) {
                event.preventDefault();
                return;
            }

            try {
                encryptPasswordFields(form, fieldIds);

                submitting = true;

                const submitButtons = form.querySelectorAll(
                    'button[type="submit"], input[type="submit"]',
                );

                submitButtons.forEach((button) => {
                    button.disabled = true;
                });
            } catch (error) {
                event.preventDefault();

                console.error(message, error);

                alert("Unable to encrypt password. Please refresh the page.");
            }
        });
    }

    attachEncryption("login-form", ["password"], "Login encryption failed.");

    attachEncryption(
        "password-change-form",
        ["current-password", "new-password", "new-password-confirmation"],
        "Password change encryption failed.",
    );
});
