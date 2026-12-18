const registrationPassword = document.querySelector('[data-register-password]');

if (registrationPassword) {
    const strength = document.querySelector('.password-strength');
    const strengthLabel = strength.querySelector('[data-strength-label]');
    strength.hidden = false;

    function updatePassword() {
        const password = registrationPassword.value;
        const length = Array.from(password).length;
        const rules = {
            length: length >= 8,
            uppercase: /\p{Lu}/u.test(password),
            digits: (password.match(/[0-9]/g) || []).length >= 2,
            special: /[\p{P}\p{S}]/u.test(password),
        };

        for (const [rule, met] of Object.entries(rules)) {
            document.querySelector('[data-rule="' + rule + '"]').classList.toggle('met', met);
        }

        const metCount = Object.values(rules).filter(Boolean).length;
        let level = 'empty';
        let label = 'Brak hasła';

        if (password && metCount < 4) {
            level = 'weak';
            label = 'Słabe';
        } else if (password && length < 12) {
            level = 'medium';
            label = 'Średnie';
        } else if (password) {
            level = 'strong';
            label = 'Silne';
        }

        strength.dataset.level = level;
        if (strengthLabel.textContent !== label) {
            strengthLabel.textContent = label;
        }
    }

    registrationPassword.addEventListener('input', updatePassword);
    updatePassword();
}
