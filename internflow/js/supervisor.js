/**
 * InternFlow - Supervisor Domain Controller & API Client
 */

window.Supervisor = {
  // Fetch Dashboard Aggregation
  async getDashboardData() {
    const res = await window.App.apiCall('dashboard/supervisor.php');
    return res.success ? res.data : null;
  },

  // Create New Intern Account
  async createIntern(formData) {
    const payload = Object.assign({ role: 'intern' }, formData);
    const res = await window.App.apiCall('users/create.php', 'POST', payload);
    return res;
  },

  // Create Additional Supervisor Account
  async createSupervisor(formData) {
    const payload = Object.assign({ role: 'supervisor' }, formData);
    const res = await window.App.apiCall('users/create.php', 'POST', payload);
    return res;
  },

  // Render Intern Cards for interns.html
  async renderInternCards(containerId, filterText = '', statusFilter = 'all') {
    const container = document.getElementById(containerId);
    if (!container) return;

    container.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:32px;"><i class="fas fa-spinner fa-spin"></i> Loading interns...</div>';

    let query = ['role=intern'];
    if (statusFilter !== 'all') query.push(`status=${encodeURIComponent(statusFilter)}`);
    if (filterText) query.push(`search=${encodeURIComponent(filterText)}`);

    const res = await window.App.apiCall('users/list.php?' + query.join('&'));
    const interns = res.success ? (res.data.users || []) : [];

    if (interns.length === 0) {
      container.innerHTML = `
        <div style="grid-column: 1 / -1; text-align:center; padding:48px 20px;">
          <div style="width:64px; height:64px; border-radius:50%; background:#F1F5F9; color:#94A3B8; font-size:1.8rem; display:flex; align-items:center; justify-content:center; margin:0 auto 16px;">
            <i class="fas fa-user-slash"></i>
          </div>
          <h4 style="font-weight:700; font-size:1.1rem; color:var(--text-primary); margin-bottom:4px;">No interns found</h4>
          <p style="font-size:0.875rem; color:var(--text-secondary);">Try adjusting your search criteria or create a new intern.</p>
        </div>
      `;
      return;
    }

    container.innerHTML = interns.map(intern => {
      const initials = window.App.getInitials(intern.full_name);

      return `
        <div class="card" style="padding:22px; display:flex; flex-direction:column; justify-content:space-between; margin-bottom:0;">
          <div>
            <div style="display:flex; align-items:flex-start; justify-content:space-between; margin-bottom:14px;">
              <div style="display:flex; align-items:center; gap:12px;">
                <div class="avatar avatar-lg">${initials}</div>
                <div>
                  <h4 style="font-weight:700; font-size:1.05rem; color:var(--text-primary);">${intern.full_name}</h4>
                  <div style="font-size:0.8rem; color:var(--text-secondary);">${intern.internship_position || 'Intern'}</div>
                </div>
              </div>
              <span class="badge ${intern.status === 'active' ? 'badge-active' : 'badge-inactive'}">${intern.status}</span>
            </div>

            <div style="font-size:0.825rem; color:var(--text-secondary); display:flex; flex-direction:column; gap:6px; margin-bottom:16px;">
              <div><i class="fas fa-envelope" style="width:18px; color:var(--text-muted);"></i> ${intern.email}</div>
              <div><i class="fas fa-university" style="width:18px; color:var(--text-muted);"></i> ${intern.university || 'N/A'}</div>
              <div><i class="fas fa-calendar" style="width:18px; color:var(--text-muted);"></i> ${window.App.formatDate(intern.start_date)} - ${window.App.formatDate(intern.end_date)}</div>
            </div>

            <div style="margin-bottom:16px;">
              <div style="display:flex; justify-content:space-between; font-size:0.825rem; font-weight:600; margin-bottom:6px;">
                <span>Overall Progress</span>
                <span style="color:var(--primary); font-weight:700;">${intern.overall_progress || 0}%</span>
              </div>
              <div class="progress-bar">
                <div class="progress-fill" style="width:${intern.overall_progress || 0}%"></div>
              </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:8px; background:var(--border-light); padding:10px; border-radius:var(--radius); text-align:center; margin-bottom:18px;">
              <div>
                <div style="font-size:1.1rem; font-weight:800; color:var(--text-primary);">${intern.total_tasks || 0}</div>
                <div style="font-size:0.7rem; color:var(--text-muted); font-weight:600;">Total</div>
              </div>
              <div>
                <div style="font-size:1.1rem; font-weight:800; color:#F59E0B;">${intern.active_tasks || 0}</div>
                <div style="font-size:0.7rem; color:var(--text-muted); font-weight:600;">Active</div>
              </div>
              <div>
                <div style="font-size:1.1rem; font-weight:800; color:#10B981;">${intern.completed_tasks || 0}</div>
                <div style="font-size:0.7rem; color:var(--text-muted); font-weight:600;">Done</div>
              </div>
            </div>
          </div>

          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button class="btn btn-primary btn-sm" style="flex:1;" onclick="window.location.href='profile.html?id=${intern.id}'"><i class="fas fa-user"></i> View Profile</button>
            <button class="btn btn-secondary btn-sm" onclick="window.location.href='tasks.html?intern_id=${intern.id}'"><i class="fas fa-list-check"></i> Tasks</button>
            <button class="btn btn-secondary btn-sm" onclick="resetInternPassword(${intern.id}, '${intern.full_name}')" title="Reset Password"><i class="fas fa-key"></i></button>
          </div>
        </div>
      `;
    }).join('');
  },

  // Reset Password for Intern
  async resetInternPassword(userId) {
    const res = await window.App.apiCall('users/reset-password.php', 'POST', { user_id: userId });
    return res;
  }
};
