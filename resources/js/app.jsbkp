
import forge from 'node-forge';

document.addEventListener('DOMContentLoaded', () => {

    /**
     * Reusable RSA password encryption.
     */
    function encryptPasswordFields(form, fieldIds) {

        const publicKeyInput = document.getElementById('public-key');

        if (!publicKeyInput || !publicKeyInput.value) {
            throw new Error('Encryption public key is missing.');
        }

        const publicKey = forge.pki.publicKeyFromPem(
            publicKeyInput.value
        );

        fieldIds.forEach((fieldId) => {

            const input = document.getElementById(fieldId);

            if (!input || !input.value) {
                throw new Error('A required password field is missing.');
            }

            const encryptedPassword = publicKey.encrypt(
                input.value,
                'RSAES-PKCS1-V1_5'
            );

            input.value = forge.util.encode64(encryptedPassword);
        });
    }

    /**
     * Login form encryption.
     */
    const loginForm = document.getElementById('login-form');

    if (loginForm) {

        loginForm.addEventListener('submit', (event) => {

            try {
                encryptPasswordFields(loginForm, [
                    'password'
                ]);

            } catch (error) {

                event.preventDefault();

                console.error('Login encryption failed.');
                alert('Unable to encrypt password. Please refresh the page.');
            }
        });
    }

    /**
     * Password change form encryption.
     */
    const passwordChangeForm = document.getElementById(
        'password-change-form'
    );

    if (passwordChangeForm) {

        passwordChangeForm.addEventListener('submit', (event) => {

            try {
                encryptPasswordFields(passwordChangeForm, [
                    'current-password',
                    'new-password',
                    'new-password-confirmation'
                ]);

            } catch (error) {

                event.preventDefault();

                console.error('Password change encryption failed.');
                alert('Unable to encrypt passwords. Please refresh the page.');
            }
        });
    }

});
