(() => {
  'use strict';
  const form = document.getElementById('resetForm');
  const message = document.getElementById('resetMessage');
  let token = '';
  function readToken() {
    token = new URLSearchParams(window.location.hash.slice(1)).get('token') || '';
    // Keep reset secrets out of browser history and subsequent links.
    history.replaceState(null, '', location.pathname + location.search);
    form.reset();
    const valid = /^[a-f0-9]{64}$/.test(token);
    form.hidden = !valid;
    message.textContent = valid ? '' : 'This reset link is invalid. Please request another link.';
  }
  window.addEventListener('hashchange', readToken);
  readToken();
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const password = document.getElementById('newPassword').value;
    const confirmation = document.getElementById('confirmPassword').value;
    if (password !== confirmation) { message.textContent = 'Passwords do not match.'; return; }
    const button = form.querySelector('button');
    button.disabled = true;
    message.textContent = '';
    try {
      const response = await fetch('../../api/password_reset.php', {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content },
        body: JSON.stringify({ action: 'reset', token, password })
      });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'Unable to reset password.');
      form.reset(); form.hidden = true;
      message.textContent = result.message;
    } catch (error) {
      message.textContent = error.message || 'Unable to reset password. Please try again.';
      button.disabled = false;
    }
  });
})();
