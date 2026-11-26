/**
 * InternFlow - Authentication & Session Client
 * Communicates with real PHP 8+ Session Backend
 */

window.Auth = {
  csrfToken: '',

  // Login Handler (PHP API)
  async login(email, password, rememberMe = false) {
    try {
      const res = await fetch(window.getApiUrl('auth/login.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({ email, password, remember_me: rememberMe })
      });

      const data = await res.json();

      if (data.success) {
        this.setCsrfToken(data.data.csrf_token || '');
        if (rememberMe) {
          localStorage.setItem('appdiv_remembered_email', email);
        } else {
          localStorage.removeItem('appdiv_remembered_email');
        }

        // Cache lightweight user info for fast synchronous UI rendering
        localStorage.setItem('appdiv_user', JSON.stringify(data.data.user));
        return {
          success: true,
          user: data.data.user,
          redirect: data.data.redirect
        };
      } else {
        return {
          success: false,
          message: data.message || 'Login failed. Please verify your credentials.'
        };
      }
    } catch (err) {
      console.error('Login error:', err);
      return {
        success: false,
        message: 'Network error or PHP server unreachable. Please check Apache/MySQL.'
      };
    }
  },

  // Check Session Status from PHP
  async checkSession() {
    try {
      const res = await fetch(window.getApiUrl('auth/check-session.php'), {
        method: 'GET',
        credentials: 'include'
      });

      if (!res.ok) {
        return null;
      }

      const data = await res.json();
      if (data.success && data.data.user) {
        this.setCsrfToken(data.data.csrf_token || '');
        localStorage.setItem('appdiv_user', JSON.stringify(data.data.user));
        return data.data.user;
      }
      return null;
    } catch (err) {
      console.error('Session check error:', err);
      return null;
    }
  },

  getCsrfToken() {
    if (this.csrfToken) return this.csrfToken;
    return sessionStorage.getItem('appdiv_csrf_token') || localStorage.getItem('appdiv_csrf_token') || '';
  },

  setCsrfToken(token) {
    if (!token) return;
    this.csrfToken = token;
    sessionStorage.setItem('appdiv_csrf_token', token);
    localStorage.setItem('appdiv_csrf_token', token);
  },

  // Get cached user or null
  getCachedUser() {
    const raw = localStorage.getItem('appdiv_user');
    return raw ? JSON.parse(raw) : null;
  },

  // Change Password
  async changePassword(currentPassword, newPassword, confirmPassword = '') {
    try {
      const res = await fetch(window.getApiUrl('auth/change-password.php'), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': this.csrfToken
        },
        credentials: 'include',
        body: JSON.stringify({
          current_password: currentPassword,
          new_password: newPassword,
          confirm_password: confirmPassword || newPassword,
          csrf_token: this.csrfToken
        })
      });

      const data = await res.json();
      return data;
    } catch (err) {
      return { success: false, message: 'Server communication error.' };
    }
  },

  // Request Password Reset Simulation
  async requestPasswordReset(email) {
    try {
      const res = await fetch(window.getApiUrl('auth/reset-password.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'request', email })
      });
      return await res.json();
    } catch (err) {
      return { success: false, message: 'Network error.' };
    }
  },

  // Finalize Reset Password
  async resetPassword(email, newPassword) {
    try {
      const res = await fetch(window.getApiUrl('auth/reset-password.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'reset', email, new_password: newPassword })
      });
      return await res.json();
    } catch (err) {
      return { success: false, message: 'Network error.' };
    }
  },

  // Logout
  async logout() {
    try {
      await fetch(window.getApiUrl('auth/logout.php'), {
        method: 'POST',
        credentials: 'include'
      });
    } catch (e) {
      // Proceed with client cleanup
    }

    localStorage.removeItem('appdiv_user');
    window.location.href = window.getLoginPath();
  },

  // Verify Auth on page load
  async checkAuth(requiredRole = null) {
    const user = await this.checkSession();
    if (!user) {
      localStorage.removeItem('appdiv_user');
      window.location.href = window.getLoginPath();
      return null;
    }

    // First login check
    if (user.must_change_password === 1 && !window.location.pathname.includes('change-password.html')) {
      window.location.href = window.location.pathname.includes('/pages/') ? '../change-password.html' : 'change-password.html';
      return null;
    }

    // Role check
    if (requiredRole && user.role !== requiredRole) {
      window.location.href = user.role === 'supervisor' ? window.getPagePath('supervisor-dashboard.html') : window.getPagePath('intern-dashboard.html');
      return null;
    }

    return user;
  },

  getRememberedEmail() {
    return localStorage.getItem('appdiv_remembered_email') || '';
  }
};

// URL Navigation Helpers
window.getApiUrl = function(endpoint) {
  const isPages = window.location.pathname.includes('/pages/');
  const base = isPages ? '../api/' : 'api/';
  return base + endpoint.replace(/^\//, '');
};

window.getLoginPath = function() {
  return window.location.pathname.includes('/pages/') ? '../login.html' : 'login.html';
};

window.getPagePath = function(pageName) {
  return window.location.pathname.includes('/pages/') ? pageName : 'pages/' + pageName;
};
