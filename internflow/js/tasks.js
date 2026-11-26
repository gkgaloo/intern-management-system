/**
 * InternFlow - Task Management & API Client
 */

window.Tasks = {
  // Fetch Tasks with filters
  async getAll(filters = {}) {
    let query = [];
    if (filters.status && filters.status !== 'all') query.push(`status=${encodeURIComponent(filters.status)}`);
    if (filters.priority && filters.priority !== 'all') query.push(`priority=${encodeURIComponent(filters.priority)}`);
    if (filters.category && filters.category !== 'all') query.push(`category=${encodeURIComponent(filters.category)}`);
    if (filters.intern_id) query.push(`intern_id=${encodeURIComponent(filters.intern_id)}`);
    if (filters.search) query.push(`search=${encodeURIComponent(filters.search)}`);

    const qStr = query.length ? '?' + query.join('&') : '';
    const res = await window.App.apiCall('tasks/list.php' + qStr);
    return res.success ? (res.data.tasks || []) : [];
  },

  // Fetch Task Details
  async getById(id) {
    const res = await window.App.apiCall(`tasks/view.php?id=${id}`);
    if (res.success && res.data) {
      return res.data;
    }
    return null;
  },

  // Create Task (Supervisor)
  async create(data) {
    const res = await window.App.apiCall('tasks/create.php', 'POST', data);
    return res;
  },

  // Update Task Properties (Supervisor)
  async update(id, data) {
    const payload = Object.assign({ id }, data);
    const res = await window.App.apiCall('tasks/update.php', 'POST', payload);
    return res;
  },

  // Update Task Progress (Intern)
  async updateProgress(taskId, progress, description = '') {
    const res = await window.App.apiCall('tasks/update-progress.php', 'POST', {
      task_id: taskId,
      progress: parseInt(progress, 10),
      description
    });
    return res;
  },

  // Delete Task (Supervisor)
  async delete(id) {
    const res = await window.App.apiCall('tasks/delete.php', 'POST', { id });
    return res;
  },

  // Badges
  renderStatusBadge(status) {
    const map = {
      'pending': { label: 'Pending', cls: 'badge-pending' },
      'in_progress': { label: 'In Progress', cls: 'badge-in-progress' },
      'in-progress': { label: 'In Progress', cls: 'badge-in-progress' },
      'submitted': { label: 'Submitted', cls: 'badge-submitted' },
      'under_review': { label: 'Under Review', cls: 'badge-under-review' },
      'under-review': { label: 'Under Review', cls: 'badge-under-review' },
      'revision_required': { label: 'Revision Required', cls: 'badge-revision-required' },
      'revision-required': { label: 'Revision Required', cls: 'badge-revision-required' },
      'completed': { label: 'Completed', cls: 'badge-completed' },
      'overdue': { label: 'Overdue', cls: 'badge-priority-urgent' }
    };
    const item = map[status] || { label: status, cls: 'badge-pending' };
    return `<span class="badge ${item.cls}">${item.label}</span>`;
  },

  renderPriorityBadge(priority) {
    const map = {
      'urgent': { label: 'Urgent', cls: 'badge-priority-urgent' },
      'high': { label: 'High', cls: 'badge-priority-high' },
      'medium': { label: 'Medium', cls: 'badge-priority-medium' },
      'low': { label: 'Low', cls: 'badge-priority-low' }
    };
    const item = map[priority] || { label: priority, cls: 'badge-priority-medium' };
    return `<span class="badge ${item.cls}">${item.label}</span>`;
  }
};
