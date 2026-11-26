/**
 * InternFlow - Intern Domain Controller & API Client
 */

window.Intern = {
  // Fetch Dashboard Aggregation
  async getDashboardData() {
    const res = await window.App.apiCall('dashboard/intern.php');
    return res.success ? res.data : null;
  },

  // Circular Progress Gauge Renderer
  renderCircularGauge(svgId, percentage) {
    const svg = document.getElementById(svgId);
    if (!svg) return;

    const radius = 65;
    const circumference = 2 * Math.PI * radius;
    const val = Math.min(100, Math.max(0, percentage));
    const offset = circumference - (val / 100) * circumference;

    svg.innerHTML = `
      <circle cx="80" cy="80" r="${radius}" class="circular-gauge-bg"></circle>
      <circle cx="80" cy="80" r="${radius}" class="circular-gauge-fill"
        stroke-dasharray="${circumference}"
        stroke-dashoffset="${offset}"></circle>
    `;
  },

  // Render Intern Task Cards
  async renderTasks(containerId, statusFilter = 'all') {
    const container = document.getElementById(containerId);
    if (!container) return;

    container.innerHTML = '<div style="text-align:center; padding:32px;"><i class="fas fa-spinner fa-spin"></i> Loading assigned tasks...</div>';

    let tasks = await window.Tasks.getAll({ status: statusFilter });

    if (tasks.length === 0) {
      container.innerHTML = `
        <div style="text-align:center; padding:48px 20px; background:var(--card-bg); border-radius:var(--radius-md); border:1px solid var(--border);">
          <div style="width:64px; height:64px; border-radius:50%; background:#F1F5F9; color:#94A3B8; font-size:1.8rem; display:flex; align-items:center; justify-content:center; margin:0 auto 16px;">
            <i class="fas fa-clipboard-check"></i>
          </div>
          <h4 style="font-weight:700; font-size:1.1rem; color:var(--text-primary); margin-bottom:4px;">No tasks in this category</h4>
          <p style="font-size:0.875rem; color:var(--text-secondary);">Your task assignments from your supervisor will appear here.</p>
        </div>
      `;
      return;
    }

    container.innerHTML = tasks.map(task => {
      const isOverdue = task.status === 'overdue' || (task.status !== 'completed' && new Date(task.due_date) < new Date());
      return `
        <div class="card" style="padding:20px; cursor:pointer; margin-bottom:16px; transition:var(--transition);" onclick="window.location.href='task-detail.html?id=${task.id}'">
          <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
            <div style="display:flex; align-items:center; gap:8px;">
              ${window.Tasks.renderPriorityBadge(task.priority)}
              ${window.Tasks.renderStatusBadge(task.status)}
            </div>
            <span style="font-size:0.75rem; font-weight:600; color:var(--text-muted);">${task.category}</span>
          </div>

          <h4 style="font-size:1.05rem; font-weight:700; color:var(--text-primary); margin-bottom:6px;">${task.title}</h4>
          <p style="font-size:0.85rem; color:var(--text-secondary); line-height:1.45; margin-bottom:14px;">${task.description.substring(0, 120)}${task.description.length > 120 ? '...' : ''}</p>

          <div style="margin-bottom:14px;">
            <div style="display:flex; justify-content:space-between; font-size:0.8rem; font-weight:600; margin-bottom:4px;">
              <span>Progress</span>
              <span style="color:var(--primary); font-weight:700;">${task.progress}%</span>
            </div>
            <div class="progress-bar">
              <div class="progress-fill" style="width:${task.progress}%"></div>
            </div>
          </div>

          <div style="display:flex; align-items:center; justify-content:space-between; font-size:0.8rem; color:${isOverdue ? '#EF4444' : 'var(--text-secondary)'}; font-weight:${isOverdue ? '700' : '500'}; margin-bottom:12px;">
            <span><i class="fas fa-calendar-day" style="margin-right:4px;"></i> Due: ${window.App.formatDate(task.due_date)} ${isOverdue ? '(Overdue)' : ''}</span>
            <span style="color:var(--primary); font-weight:600;">Details <i class="fas fa-arrow-right" style="margin-left:4px;"></i></span>
          </div>

          <!-- Quick Action Buttons for Intern -->
          <div style="display:flex; gap:8px; flex-wrap:wrap; border-top:1px solid var(--border-light); padding-top:10px;" onclick="event.stopPropagation();">
            <button type="button" class="btn btn-github-action btn-sm" style="padding:4px 10px; font-size:0.75rem;" onclick="window.location.href='submissions.html?task_id=${task.id}&mode=github'" title="Submit GitHub repository link for this task">
              <i class="fab fa-github"></i> GitHub Repo
            </button>
            <button type="button" class="btn btn-screenshot-action btn-sm" style="padding:4px 10px; font-size:0.75rem;" onclick="window.location.href='submissions.html?task_id=${task.id}&mode=files'" title="Upload screenshots for this task">
              <i class="fas fa-camera"></i> Screenshots
            </button>
            <button type="button" class="btn btn-primary btn-sm" style="padding:4px 10px; font-size:0.75rem;" onclick="window.location.href='submissions.html?task_id=${task.id}&mode=full'" title="Submit full deliverable">
              <i class="fas fa-upload"></i> Submit Work
            </button>
          </div>
        </div>
      `;
    }).join('');
  }
};
