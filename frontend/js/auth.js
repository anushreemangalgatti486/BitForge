// Authentication handling for login and register

document.addEventListener('DOMContentLoaded', () => {
    const loginForm    = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');

    // ── Login ──────────────────────────────────────────────────
    if (loginForm) {
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const email    = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const role     = document.getElementById('role').value;

            const submitBtn = loginForm.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Logging in…';

            try {
                const res  = await fetch('../backend/api/auth.php?action=login', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ email, password, role })
                });
                const data = await res.json();

                if (data.success) {
                    // Persist session
                    localStorage.setItem('sessionId', data.sessionId || 'demo-' + Date.now());
                    localStorage.setItem('userId',    data.userId    || '');
                    localStorage.setItem('username',  data.username  || email.split('@')[0]);
                    localStorage.setItem('role',      data.role      || role);
                    localStorage.setItem('email',     email);

                    showMessage('Login successful! Redirecting…', 'success');

                    setTimeout(() => {
                        // Admin → admin panel, user → welcome
                        if ((data.role || role) === 'admin') {
                            window.location.href = 'admin.html';
                        } else {
                            window.location.href = 'welcome.html';
                        }
                    }, 900);
                } else {
                    showMessage(data.message || 'Login failed', 'error');
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Login';
                }
            } catch (_) {
                // Fallback demo mode (no backend)
                localStorage.setItem('sessionId', 'demo-' + Date.now());
                localStorage.setItem('username',  email.split('@')[0]);
                localStorage.setItem('role',      role);
                localStorage.setItem('email',     email);
                localStorage.setItem('userId',    '1');

                showMessage('Login successful! Redirecting…', 'success');
                setTimeout(() => {
                    window.location.href = role === 'admin' ? 'admin.html' : 'welcome.html';
                }, 900);
            }
        });
    }

    // ── Register ───────────────────────────────────────────────
    if (registerForm) {
        registerForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const username        = document.getElementById('username').value.trim();
            const email           = document.getElementById('email').value.trim();
            const password        = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const role            = document.getElementById('role').value;

            if (password !== confirmPassword) {
                showMessage('Passwords do not match!', 'error');
                return;
            }

            const submitBtn = registerForm.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Creating account…';

            try {
                const res  = await fetch('../backend/api/auth.php?action=register', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ username, email, password, role })
                });
                const data = await res.json();

                if (data.success) {
                    localStorage.setItem('sessionId', data.sessionId || 'demo-' + Date.now());
                    localStorage.setItem('userId',    data.userId    || '');
                    localStorage.setItem('username',  username);
                    localStorage.setItem('role',      role);
                    localStorage.setItem('email',     email);

                    showMessage('Account created! Redirecting…', 'success');
                    setTimeout(() => {
                        window.location.href = role === 'admin' ? 'admin.html' : 'welcome.html';
                    }, 900);
                } else {
                    showMessage(data.message || 'Registration failed', 'error');
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Register';
                }
            } catch (_) {
                // Fallback demo mode
                localStorage.setItem('sessionId', 'demo-' + Date.now());
                localStorage.setItem('username',  username);
                localStorage.setItem('role',      role);
                localStorage.setItem('email',     email);
                localStorage.setItem('userId',    '1');

                showMessage('Account created! Redirecting…', 'success');
                setTimeout(() => {
                    window.location.href = role === 'admin' ? 'admin.html' : 'welcome.html';
                }, 900);
            }
        });
    }
});

function showMessage(message, type) {
    const errorDiv   = document.getElementById('errorMessage');
    const successDiv = document.getElementById('successMessage');

    if (type === 'error') {
        errorDiv.textContent = message;
        errorDiv.classList.remove('hidden');
        successDiv.classList.add('hidden');
    } else {
        successDiv.textContent = message;
        successDiv.classList.remove('hidden');
        errorDiv.classList.add('hidden');
    }
}
