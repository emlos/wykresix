import './stimulus_bootstrap.js';
import './styles/app.css';
import './styles/login.css';
import './registration.js';

for (const passwordToggle of document.querySelectorAll('[data-password-toggle]')) {
    const password = document.getElementById(passwordToggle.getAttribute('aria-controls'));
    passwordToggle.hidden = false;

    passwordToggle.addEventListener('click', () => {
        const showPassword = password.type === 'password';
        password.type = showPassword ? 'text' : 'password';
        passwordToggle.textContent = showPassword ? 'Ukryj' : 'Pokaż';
        passwordToggle.setAttribute('aria-label', passwordToggle.textContent + ' ' + (passwordToggle.dataset.passwordName || 'hasło'));
    });
}
