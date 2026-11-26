/**
 * InternFlow - Global UI Engine & API Bridge
 */

window.App = {
  currentUser: null,

  // Page initialization lifecycle (Async)
  async initPage(requiredRole = null) {
    const user = await window.Auth.checkAuth(requiredRole);
    if (!user) return null;

    this.currentUser = user;
    this.initTheme();
    this.initSidebar();
    this.initTopnav(user);
    this.initModals();
    this.updateNotifBadge();

    return user;
  },

  // Central API Fetch Wrapper
  async apiCall(endpoint, method = 'GET', data = null, isMultipart = false) {
    const url = window.getApiUrl(endpoint);
    const options = {
      method: method.toUpperCase(),
      credentials: 'include',
      headers: {}
    };

    const token = window.Auth ? window.Auth.getCsrfToken() : '';
    if (token) {
      options.headers['X-CSRF-Token'] = token;
    }

    if (data !== null) {
      if (isMultipart || data instanceof FormData) {
        if (token && data instanceof FormData && !data.has('csrf_token')) {
          data.append('csrf_token', token);
        }
        options.body = data;
      } else if (typeof data === 'object') {
        const payload = Object.assign({}, data);
        if (token && !payload.csrf_token) {
          payload.csrf_token = token;
        }
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(payload);
      } else {
        options.body = data;
      }
    }

    try {
      const res = await fetch(url, options);

      if (res.status === 401) {
        this.showToast('Session expired. Redirecting to login...', 'error');
        setTimeout(() => window.location.href = window.getLoginPath(), 1200);
        return { success: false, message: 'Unauthorized' };
      }

      const json = await res.json();
      return json;
    } catch (err) {
      console.error(`API Call error to ${endpoint}:`, err);
      return { success: false, message: 'Server communication failed.' };
    }
  },

  // Toast Notification System
  showToast(message, type = 'info', duration = 3500) {
    let container = document.getElementById('toastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toastContainer';
      container.className = 'toast-container';
      document.body.appendChild(container);
    }

    const iconMap = {
      success: 'fa-circle-check',
      error: 'fa-circle-xmark',
      warning: 'fa-triangle-exclamation',
      info: 'fa-circle-info'
    };

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
      <i class="fas ${iconMap[type] || iconMap.info}" style="font-size:1.15rem; color: ${type === 'success' ? '#10B981' : type === 'error' ? '#EF4444' : type === 'warning' ? '#F59E0B' : '#4F46E5'}"></i>
      <div class="toast-message">${message}</div>
      <button class="toast-close" onclick="this.parentElement.remove()"><i class="fas fa-xmark"></i></button>
    `;

    container.appendChild(toast);

    setTimeout(() => {
      if (toast.parentElement) {
        toast.style.transition = 'all 0.3s ease';
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        setTimeout(() => toast.remove(), 300);
      }
    }, duration);
  },

  // Modal Manager
  showModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
      modal.classList.add('open');
      document.body.style.overflow = 'hidden';
    }
  },

  hideModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
      modal.classList.remove('open');
      document.body.style.overflow = '';
    }
  },

  initModals() {
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
      overlay.addEventListener('click', (e) => {
        if (e.target === overlay) {
          overlay.classList.remove('open');
          document.body.style.overflow = '';
        }
      });
    });

    document.querySelectorAll('.modal-close, [data-modal-close]').forEach(btn => {
      btn.addEventListener('click', () => {
        const overlay = btn.closest('.modal-overlay');
        if (overlay) {
          overlay.classList.remove('open');
          document.body.style.overflow = '';
        }
      });
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
        document.body.style.overflow = '';
      }
    });
  },

  // Confirmation Dialog
  showConfirm(title, message, onConfirm, onCancel, type = 'warning') {
    const existing = document.getElementById('appConfirmModal');
    if (existing) existing.remove();

    const icon = type === 'danger' ? 'fa-triangle-exclamation' : 'fa-circle-question';
    const iconColor = type === 'danger' ? '#EF4444' : '#F59E0B';
    const btnClass = type === 'danger' ? 'btn-danger' : 'btn-primary';

    const overlay = document.createElement('div');
    overlay.id = 'appConfirmModal';
    overlay.className = 'modal-overlay open';
    overlay.innerHTML = `
      <div class="modal" style="max-width:440px; text-align:center; padding:28px 24px;">
        <div style="width:54px; height:54px; border-radius:50%; background:${type === 'danger' ? '#FEF2F2' : '#FFFBEB'}; color:${iconColor}; font-size:1.6rem; display:flex; align-items:center; justify-content:center; margin:0 auto 16px;">
          <i class="fas ${icon}"></i>
        </div>
        <h3 style="font-size:1.25rem; font-weight:800; color:var(--text-primary); margin-bottom:8px;">${title}</h3>
        <p style="font-size:0.875rem; color:var(--text-secondary); line-height:1.5; margin-bottom:24px;">${message}</p>
        <div style="display:flex; justify-content:center; gap:12px;">
          <button class="btn btn-secondary" id="confirmCancelBtn">Cancel</button>
          <button class="btn ${btnClass}" id="confirmAcceptBtn">Confirm</button>
        </div>
      </div>
    `;

    document.body.appendChild(overlay);

    document.getElementById('confirmCancelBtn').onclick = () => {
      overlay.remove();
      if (typeof onCancel === 'function') onCancel();
    };

    document.getElementById('confirmAcceptBtn').onclick = () => {
      overlay.remove();
      if (typeof onConfirm === 'function') onConfirm();
    };
  },

  // Sidebar Controls
  initSidebar() {
    const isCollapsed = localStorage.getItem('appdiv_sidebar_collapsed') === 'true';
    const sidebar = document.getElementById('sidebar');
    if (sidebar && isCollapsed && window.innerWidth > 1024) {
      sidebar.classList.add('collapsed');
    }
  },

  toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;

    if (window.innerWidth <= 1024) {
      sidebar.classList.toggle('mobile-open');
    } else {
      sidebar.classList.toggle('collapsed');
      localStorage.setItem('appdiv_sidebar_collapsed', sidebar.classList.contains('collapsed'));
    }
  },

  setSidebarActive(pageName) {
    document.querySelectorAll('.nav-item').forEach(item => {
      if (item.getAttribute('data-page') === pageName) {
        item.classList.add('active');
      } else {
        item.classList.remove('active');
      }
    });
  },

  // Theme Management
  initTheme() {
    const savedTheme = localStorage.getItem('appdiv_theme') || 'light';
    if (savedTheme === 'dark') {
      document.body.classList.add('dark-mode');
    } else {
      document.body.classList.remove('dark-mode');
    }
  },

  toggleTheme() {
    const isDark = document.body.classList.toggle('dark-mode');
    localStorage.setItem('appdiv_theme', isDark ? 'dark' : 'light');
    this.showToast(`Switched to ${isDark ? 'Dark' : 'Light'} Mode`, 'info');
  },

  // Topnav Setup
  initTopnav(user) {
    const userNameEl = document.getElementById('userName');
    if (userNameEl) userNameEl.textContent = user.full_name || user.name;

    const userRoleEl = document.getElementById('userRole');
    if (userRoleEl) userRoleEl.textContent = user.role === 'supervisor' ? 'Lead Supervisor' : 'Intern';

    const avatarEl = document.getElementById('userAvatar');
    if (avatarEl) avatarEl.textContent = this.getInitials(user.full_name || user.name);

    const trigger = document.getElementById('userTrigger');
    const dropdown = document.getElementById('userDropdown');
    if (trigger && dropdown) {
      trigger.onclick = (e) => {
        e.stopPropagation();
        dropdown.classList.toggle('open');
      };
      document.addEventListener('click', () => dropdown.classList.remove('open'));
    }
  },

  async updateNotifBadge() {
    try {
      const res = await this.apiCall('notifications/list.php');
      if (res.success && res.data) {
        const badge = document.getElementById('notifBadge');
        if (badge) {
          const unread = res.data.unread_count || 0;
          if (unread > 0) {
            badge.style.display = 'block';
            badge.textContent = unread > 9 ? '9+' : unread;
          } else {
            badge.style.display = 'none';
          }
        }
      }
    } catch (e) {}
  },

  // Formatters
  formatDate(dateStr) {
    if (!dateStr) return 'N/A';
    const d = new Date(dateStr);
    if (isNaN(d.getTime())) return dateStr;
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
  },

  formatRelativeTime(dateStr) {
    if (!dateStr) return '';
    const now = new Date();
    const past = new Date(dateStr);
    const diffMs = now - past;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMins / 60);
    const diffDays = Math.floor(diffHours / 24);

    if (diffMins < 1) return 'Just now';
    if (diffMins < 60) return `${diffMins}m ago`;
    if (diffHours < 24) return `${diffHours}h ago`;
    if (diffDays === 1) return 'Yesterday';
    if (diffDays < 7) return `${diffDays}d ago`;
    return this.formatDate(dateStr);
  },

  getInitials(name) {
    if (!name) return '--';
    const parts = name.trim().split(' ');
    if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
  },

  setupPasswordToggle(inputSelector, buttonSelector) {
    const input = document.querySelector(inputSelector);
    const btn = document.querySelector(buttonSelector);
    if (!input || !btn) return;

    btn.onclick = (e) => {
      e.preventDefault();
      const isPassword = input.getAttribute('type') === 'password';
      input.setAttribute('type', isPassword ? 'text' : 'password');
      const icon = btn.querySelector('i');
      if (icon) {
        icon.className = isPassword ? 'fas fa-eye-slash' : 'fas fa-eye';
      }
    };
  }
};
