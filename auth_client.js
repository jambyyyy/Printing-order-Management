(function(){
  const $ = (s, c=document) => c.querySelector(s);

  async function api(url, data) {
    const isGet = !data;
    const res = await fetch(url, {
      method: isGet ? 'GET' : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: isGet ? undefined : JSON.stringify(data),
      credentials: 'same-origin',
    });
    const json = await res.json().catch(()=>({ ok:false, error:'Invalid JSON' }));
    if (!res.ok || json.ok === false) {
      throw new Error(json.error || res.statusText);
    }
    return json;
  }

  window.handleLogin = async function handleLogin(ev) {
    ev.preventDefault();
    const fd = new FormData(ev.target);
    const usernameOrEmail = fd.get('email') || fd.get('username');
    const password = fd.get('password');

    try {
      const out = await api('auth_login.php', { username: usernameOrEmail, email: usernameOrEmail, password });
      $('#authModal')?.classList.remove('active');

      if (out.role === 'admin') {
        fetch('dashboard_admin.php', { method: 'HEAD' })
          .then(r => { location.href = r.ok ? 'dashboard_admin.php' : 'dashboard_admin.html'; })
          .catch(() => { location.href = 'dashboard_admin.html'; });
      } else {
        location.href = 'dashboard_julbert.html';
      }
    } catch (e) {
      alert(e.message || 'Login failed');
    }
  };

  window.handleSignup = async function handleSignup(ev) {
    ev.preventDefault();
    const fd = new FormData(ev.target);
    const data = Object.fromEntries(fd.entries());
    try {
      await api('auth_register.php', data);
      $('#authModal')?.classList.remove('active');
      location.href = 'dashboard_julbert.html';
    } catch (e) {
      alert(e.message || 'Registration failed');
    }
  };

  window.logout = async function logout() {
    try {
      await api('auth_logout.php');
      location.href = 'index.html';
    } catch (e) {
      alert('Logout failed');
    }
  };

  document.addEventListener('DOMContentLoaded', async () => {
    try {
      const me = await api('me.php');
      if (me.user) {
        const btn = document.querySelector('.btn-login, .btn-account');
        if (btn) btn.innerHTML = `<span></span><span>${me.user.role === 'admin' ? 'Admin' : 'My Account'}</span>`;
      }
    } catch {}
  });
})();
