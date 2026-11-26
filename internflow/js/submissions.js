/**
 * InternFlow - Submissions, Reviews, Comments & Feedback Client
 */

window.Submissions = {
  // Fetch Submissions
  async getAll(filters = {}) {
    let query = [];
    if (filters.task_id) query.push(`task_id=${encodeURIComponent(filters.task_id)}`);
    if (filters.intern_id) query.push(`intern_id=${encodeURIComponent(filters.intern_id)}`);
    if (filters.status && filters.status !== 'all') query.push(`status=${encodeURIComponent(filters.status)}`);

    const qStr = query.length ? '?' + query.join('&') : '';
    const res = await window.App.apiCall('submissions/list.php' + qStr);
    return res.success ? (res.data.submissions || []) : [];
  },

  // View Submission Details
  async getById(id) {
    const res = await window.App.apiCall(`submissions/view.php?id=${id}`);
    return res.success ? res.data : null;
  },

  // Create Submission with file upload support
  async create(formData) {
    // formData can be a FormData instance (multipart) or JSON object
    const isMultipart = formData instanceof FormData;
    const res = await window.App.apiCall('submissions/create.php', 'POST', formData, isMultipart);
    return res;
  },

  // Review Submission (Supervisor Approve / Request Revision)
  async review(submissionId, action, feedback = '', rating = 5) {
    const res = await window.App.apiCall('submissions/review.php', 'POST', {
      submission_id: parseInt(submissionId, 10),
      action,
      feedback,
      rating: parseInt(rating, 10)
    });
    return res;
  },

  // Add Comment to Task
  async addComment(taskId, commentText) {
    const res = await window.App.apiCall('comments/create.php', 'POST', {
      task_id: parseInt(taskId, 10),
      comment: commentText
    });
    return res;
  },

  // Get Comments for Task
  async getComments(taskId) {
    const res = await window.App.apiCall(`comments/list.php?task_id=${taskId}`);
    return res.success ? (res.data.comments || []) : [];
  },

  // Get Feedback
  async getFeedback(internId = null) {
    const qStr = internId ? `?intern_id=${internId}` : '';
    const res = await window.App.apiCall('feedback/list.php' + qStr);
    return res.success ? (res.data.feedback || []) : [];
  }
};
