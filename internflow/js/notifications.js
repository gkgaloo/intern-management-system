/**
 * InternFlow - Notification Center Client
 */

window.Notifications = {
  async getAll() {
    const res = await window.App.apiCall('notifications/list.php');
    return res.success ? (res.data.notifications || []) : [];
  },

  async markAsRead(notifId) {
    const res = await window.App.apiCall('notifications/mark-read.php', 'POST', { id: parseInt(notifId, 10) });
    window.App.updateNotifBadge();
    return res;
  },

  async markAllAsRead() {
    const res = await window.App.apiCall('notifications/mark-all-read.php', 'POST', {});
    window.App.updateNotifBadge();
    return res;
  },

  async renderList(containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;

    container.innerHTML = '<div style="text-align:center; padding:32px;"><i class="fas fa-spinner fa-spin"></i> Loading notifications...</div>';

    const notifications = await this.getAll();

    if (notifications.length === 0) {
      container.innerHTML = `
        <div style="text-align:center; padding:48px 20px;">
          <div style="width:64px; height:64px; border-radius:50%; background:#F1F5F9; color:#94A3B8; font-size:1.8rem; display:flex; align-items:center; justify-content:center; margin:0 auto 16px;">
            <i class="fas fa-bell-slash"></i>
          </div>
          <h4 style="font-weight:700; font-size:1.1rem; color:var(--text-primary); margin-bottom:4px;">No notifications</h4>
          <p style="font-size:0.875rem; color:var(--text-secondary);">You're completely up to date with tasks and reviews.</p>
        </div>
      `;
      return;
    }

    const typeIcons = {
      task_assigned: { icon: 'fa-tasks', bg: '#EEF2FF', color: '#4F46E5' },
      submission: { icon: 'fa-upload', bg: '#EDE9FE', color: '#8B5CF6' },
      approval: { icon: 'fa-circle-check', bg: '#ECFDF5', color: '#10B981' },
      revision: { icon: 'fa-rotate-left', bg: '#FEF2F2', color: '#EF4444' },
      comment: { icon: 'fa-comment', bg: '#EEF2FF', color: '#4F46E5' },
      feedback: { icon: 'fa-comment-dots', bg: '#FFFBEB', color: '#F59E0B' },
      account_created: { icon: 'fa-user-check', bg: '#ECFDF5', color: '#10B981' }
    };

    container.innerHTML = notifications.map(item => {
      const cfg = typeIcons[item.type] || { icon: 'fa-bell', bg: '#F1F5F9', color: '#64748B' };
      const isUnread = item.is_read === 0;

      let link = '';
      if (item.related_task_id) {
        link = `task-detail.html?id=${item.related_task_id}`;
      } else if (item.related_submission_id) {
        link = `reviews.html?id=${item.related_submission_id}`;
      }

      return `
        <div class="notif-card" style="padding:16px 20px; border-bottom:1px solid var(--border); display:flex; align-items:flex-start; gap:14px; background:${isUnread ? 'var(--primary-light)' : 'transparent'}; cursor:pointer; transition:var(--transition);" onclick="window.Notifications.handleClick('${item.id}', '${link}')">
          <div style="width:42px; height:42px; border-radius:10px; background:${cfg.bg}; color:${cfg.color}; display:flex; align-items:center; justify-content:center; font-size:1.1rem; flex-shrink:0;">
            <i class="fas ${cfg.icon}"></i>
          </div>
          <div style="flex:1;">
            <div style="display:flex; align-items:center; justify-content:space-between;">
              <h5 style="font-size:0.925rem; font-weight:${isUnread ? '700' : '600'}; color:var(--text-primary);">${item.title}</h5>
              <span style="font-size:0.75rem; color:var(--text-muted);">${window.App.formatRelativeTime(item.created_at)}</span>
            </div>
            <p style="font-size:0.825rem; color:var(--text-secondary); margin-top:4px; line-height:1.4;">${item.message}</p>
          </div>
          ${isUnread ? '<div style="width:8px; height:8px; border-radius:50%; background:var(--primary); margin-top:6px; flex-shrink:0;"></div>' : ''}
        </div>
      `;
    }).join('');
  },

  async handleClick(notifId, link) {
    await this.markAsRead(notifId);
    if (link) {
      window.location.href = window.location.pathname.includes('/pages/') ? link : 'pages/' + link;
    }
  }
};
