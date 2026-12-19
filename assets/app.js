import './stimulus_bootstrap.js';
import './styles/app.css';
import './styles/login.css';

const passwordToggle = document.querySelector('.login-password-toggle');

if (passwordToggle) {
    const password = document.getElementById('password');
    passwordToggle.hidden = false;

    passwordToggle.addEventListener('click', () => {
        const showPassword = password.type === 'password';
        password.type = showPassword ? 'text' : 'password';
        passwordToggle.textContent = showPassword ? 'Ukryj' : 'Pokaż';
        passwordToggle.setAttribute('aria-label', passwordToggle.textContent + ' hasło');
    });
}
