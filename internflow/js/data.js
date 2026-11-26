/**
 * AppDiv InternFlow - Core Mock Data System
 * Persists dynamically to localStorage
 */

window.AppDivDefaultData = {
  users: [
    {
      id: 'usr_001',
      name: 'Raju Mesfin',
      email: 'raju@internflow.com',
      password: 'Admin@1234',
      role: 'supervisor',
      phone: '+251 911 234 567',
      department: 'AppDiv System Development',
      position: 'Senior Engineering Supervisor',
      status: 'active',
      avatar: null,
      createdAt: '2026-01-15T08:00:00Z',
      isFirstLogin: false,
      bio: 'Lead software development mentor at AppDiv. 8+ years supervising engineering internships and systems development.'
    },
    {
      id: 'usr_002',
      name: 'Geleta Korma',
      email: 'geleta@internflow.com',
      password: 'Intern@1234',
      role: 'intern',
      phone: '+251 922 345 678',
      university: 'Addis Ababa University',
      department: 'Software Engineering',
      position: 'Frontend Engineering Intern',
      supervisorId: 'usr_001',
      status: 'active',
      startDate: '2026-06-01',
      endDate: '2026-08-31',
      avatar: null,
      createdAt: '2026-05-28T10:00:00Z',
      isFirstLogin: false,
      overallProgress: 68,
      bio: 'Final year Software Engineering student passionate about modern JavaScript, UI/UX architecture, and systems engineering.'
    },
    {
      id: 'usr_003',
      name: 'Hana Tesfaye',
      email: 'hana@internflow.com',
      password: 'Temp@1234',
      role: 'intern',
      phone: '+251 933 456 789',
      university: 'HilCoE School of Computer Science',
      department: 'Computer Science',
      position: 'Backend Engineering Intern',
      supervisorId: 'usr_001',
      status: 'active',
      startDate: '2026-07-01',
      endDate: '2026-09-30',
      avatar: null,
      createdAt: '2026-07-01T09:00:00Z',
      isFirstLogin: true,
      overallProgress: 25,
      tempPassword: 'Temp@1234',
      bio: 'Backend enthusiast specializing in relational database design and PHP API architecture.'
    }
  ],

  tasks: [
    {
      id: 'task_001',
      title: 'Build Weather Application',
      description: 'Create a responsive weather web application that displays real-time weather, a 5-day forecast, and allows live city search using OpenWeatherMap API.',
      assignedTo: 'usr_002',
      assignedBy: 'usr_001',
      priority: 'high',
      category: 'Frontend Development',
      status: 'under-review',
      startDate: '2026-07-10',
      dueDate: '2026-08-26',
      progress: 85,
      expectedOutcome: 'Fully interactive responsive web app with geolocation, error cards, and smooth forecast transitions.',
      instructions: '1. Register API key on OpenWeatherMap.\n2. Construct responsive HTML5 & CSS3 layout.\n3. Implement asynchronous JavaScript fetch requests.\n4. Handle offline/error states.\n5. Commit code to GitHub and submit preview screenshots.',
      createdAt: '2026-07-10T09:00:00Z',
      updatedAt: '2026-08-24T08:30:00Z'
    },
    {
      id: 'task_002',
      title: 'Design Internship Dashboard',
      description: 'Design and implement the SaaS dashboard UI layout with modern sidebar navigation, top navigation, status badges, and interactive task trackers.',
      assignedTo: 'usr_002',
      assignedBy: 'usr_001',
      priority: 'urgent',
      category: 'UI/UX & Frontend',
      status: 'in-progress',
      startDate: '2026-08-01',
      dueDate: '2026-08-28',
      progress: 60,
      expectedOutcome: 'High quality CSS design system without third-party frameworks, complete responsiveness across desktop, tablet, and mobile.',
      instructions: '1. Build CSS custom properties design tokens.\n2. Implement responsive grid layouts.\n3. Add SVG circular progress meters.\n4. Test modal dialogues and notification toasts.',
      createdAt: '2026-08-01T09:00:00Z',
      updatedAt: '2026-08-23T14:00:00Z'
    },
    {
      id: 'task_003',
      title: 'Create MySQL Database Schema',
      description: 'Design a normalized 3NF relational database schema for user accounts, task assignments, submission files, supervisor feedback, and activity logs.',
      assignedTo: 'usr_002',
      assignedBy: 'usr_001',
      priority: 'medium',
      category: 'Database Architecture',
      status: 'completed',
      startDate: '2026-06-15',
      dueDate: '2026-06-30',
      progress: 100,
      expectedOutcome: 'Executable SQL schema script with foreign key constraints, indexing, and complete ER Diagram diagram.',
      instructions: '1. Draft entity relational diagram in 3NF.\n2. Write structured DDL scripts with InnoDB engine.\n3. Add sample seed records for testing.\n4. Export PDF documentation.',
      createdAt: '2026-06-15T09:00:00Z',
      updatedAt: '2026-07-01T10:00:00Z'
    },
    {
      id: 'task_004',
      title: 'Implement PHP Authentication System',
      description: 'Develop a secure session-based authentication backend in PHP with password hashing using BCRYPT, role checking middleware, and CSRF token protection.',
      assignedTo: 'usr_002',
      assignedBy: 'usr_001',
      priority: 'urgent',
      category: 'Backend & Security',
      status: 'revision-required',
      startDate: '2026-08-05',
      dueDate: '2026-08-25',
      progress: 70,
      expectedOutcome: 'PHP auth module with session management, input validation, and PDO prepared statements.',
      instructions: '1. Implement PDO database wrapper.\n2. Replace any raw queries with prepared statements.\n3. Regenerate session IDs upon successful login.\n4. Provide unit tests.',
      createdAt: '2026-08-05T09:00:00Z',
      updatedAt: '2026-08-22T11:00:00Z'
    },
    {
      id: 'task_005',
      title: 'Create Project Documentation',
      description: 'Compile full technical documentation, user guides, API references, and architecture overview for university presentation and company review.',
      assignedTo: 'usr_002',
      assignedBy: 'usr_001',
      priority: 'low',
      category: 'Technical Documentation',
      status: 'pending',
      startDate: '2026-08-25',
      dueDate: '2026-08-31',
      progress: 0,
      expectedOutcome: 'Comprehensive PDF technical manual and project slide deck.',
      instructions: '1. Format Markdown README and specifications.\n2. Document database schema and relationships.\n3. Include screenshots and workflow walkthrough diagrams.',
      createdAt: '2026-08-23T09:00:00Z',
      updatedAt: '2026-08-23T09:00:00Z'
    }
  ],

  submissions: [
    {
      id: 'sub_001',
      taskId: 'task_003',
      submittedBy: 'usr_002',
      submissionNumber: 1,
      progress: 100,
      description: 'Completed the MySQL database schema in 3NF. Normalized all entities and created indexes. ER diagram and schema.sql are attached.',
      files: [
        { name: 'appdiv_schema.sql', type: 'sql', size: '32 KB' },
        { name: 'er_diagram_v1.png', type: 'image', size: '1.4 MB' },
        { name: 'database_docs.pdf', type: 'pdf', size: '840 KB' }
      ],
      githubUrl: 'https://github.com/appdiv/intern-db-schema',
      status: 'approved',
      submittedAt: '2026-06-30T15:30:00Z'
    },
    {
      id: 'sub_002',
      taskId: 'task_004',
      submittedBy: 'usr_002',
      submissionNumber: 1,
      progress: 70,
      description: 'Built the core login and logout PHP handlers with session storage. Ready for security review.',
      files: [
        { name: 'auth_controller.php', type: 'code', size: '18 KB' },
        { name: 'login_flow_demo.png', type: 'image', size: '620 KB' }
      ],
      githubUrl: 'https://github.com/appdiv/php-auth-module',
      status: 'revision-required',
      feedback: 'The basic flow works, but please refactor raw SQL queries into PDO prepared statements and add CSRF token validation.',
      submittedAt: '2026-08-21T09:00:00Z'
    },
    {
      id: 'sub_003',
      taskId: 'task_001',
      submittedBy: 'usr_002',
      submissionNumber: 2,
      progress: 85,
      description: 'Integrated OpenWeatherMap 5-day API, added responsive mobile forecast cards, and resolved API error handling states.',
      files: [
        { name: 'weather_desktop_preview.png', type: 'image', size: '950 KB' },
        { name: 'weather_mobile_preview.png', type: 'image', size: '420 KB' },
        { name: 'api_documentation.pdf', type: 'pdf', size: '1.1 MB' }
      ],
      githubUrl: 'https://github.com/appdiv/intern-weather-app',
      status: 'under-review',
      submittedAt: '2026-08-24T08:30:00Z'
    }
  ],

  comments: [
    {
      id: 'cmt_001',
      taskId: 'task_001',
      authorId: 'usr_001',
      text: 'Good initial progress on the weather application. Please ensure you handle cases where the user inputs an invalid city gracefully.',
      createdAt: '2026-08-15T10:15:00Z'
    },
    {
      id: 'cmt_002',
      taskId: 'task_001',
      authorId: 'usr_002',
      text: 'Thank you Raju! I added a try-catch block and designed an error feedback card whenever a city is not found.',
      createdAt: '2026-08-16T14:30:00Z'
    },
    {
      id: 'cmt_003',
      taskId: 'task_001',
      authorId: 'usr_001',
      text: 'Great. Please push your latest changes to GitHub and submit for review once the 5-day forecast grid is responsive.',
      createdAt: '2026-08-20T09:00:00Z'
    },
    {
      id: 'cmt_004',
      taskId: 'task_001',
      authorId: 'usr_002',
      text: 'Updated version 2 has been submitted for review! Included screenshots and repository link.',
      createdAt: '2026-08-24T08:30:00Z'
    },
    {
      id: 'cmt_005',
      taskId: 'task_004',
      authorId: 'usr_001',
      text: 'Please prioritize refactoring the auth queries to PDO prepared statements to ensure protection against SQL injection.',
      createdAt: '2026-08-21T11:30:00Z'
    },
    {
      id: 'cmt_006',
      taskId: 'task_004',
      authorId: 'usr_002',
      text: 'Understood. Refactoring is in progress. I will resubmit this afternoon.',
      createdAt: '2026-08-21T13:00:00Z'
    }
  ],

  feedback: [
    {
      id: 'fb_001',
      taskId: 'task_003',
      submissionId: 'sub_001',
      fromId: 'usr_001',
      toId: 'usr_002',
      text: 'Outstanding database design work! The 3NF normalization is spot-on, relationships are clean, and indexing is well planned. Approved for production use.',
      createdAt: '2026-07-01T11:00:00Z'
    },
    {
      id: 'fb_002',
      taskId: 'task_004',
      submissionId: 'sub_002',
      fromId: 'usr_001',
      toId: 'usr_002',
      text: 'Good foundation on the auth workflow. However, revision is required: 1) Convert SQL statements to parameterized PDO queries. 2) Implement session regeneration on login. 3) Add password complexity checks.',
      createdAt: '2026-08-21T11:00:00Z'
    }
  ],

  notifications: [
    {
      id: 'notif_001',
      userId: 'usr_002',
      type: 'task_assigned',
      title: 'New Task Assigned',
      description: 'Raju Mesfin assigned you: "Build Weather Application"',
      icon: 'fa-tasks',
      iconBg: '#EEF2FF',
      iconColor: '#4F46E5',
      read: true,
      link: 'task-detail.html?id=task_001',
      createdAt: '2026-07-10T09:05:00Z'
    },
    {
      id: 'notif_002',
      userId: 'usr_002',
      type: 'revision',
      title: 'Revision Requested',
      description: 'Your submission for "Implement PHP Authentication System" requires revision.',
      icon: 'fa-rotate-left',
      iconBg: '#FEE2E2',
      iconColor: '#EF4444',
      read: false,
      link: 'task-detail.html?id=task_004',
      createdAt: '2026-08-21T11:05:00Z'
    },
    {
      id: 'notif_003',
      userId: 'usr_002',
      type: 'comment',
      title: 'New Task Comment',
      description: 'Raju Mesfin commented on "Build Weather Application".',
      icon: 'fa-comment',
      iconBg: '#EEF2FF',
      iconColor: '#4F46E5',
      read: false,
      link: 'task-detail.html?id=task_001',
      createdAt: '2026-08-24T08:00:00Z'
    },
    {
      id: 'notif_004',
      userId: 'usr_001',
      type: 'submission',
      title: 'New Submission for Review',
      description: 'Geleta Korma submitted "Build Weather Application" (85% progress).',
      icon: 'fa-upload',
      iconBg: '#EDE9FE',
      iconColor: '#8B5CF6',
      read: false,
      link: 'reviews.html?id=sub_003',
      createdAt: '2026-08-24T08:35:00Z'
    }
  ],

  activityLog: [
    { id: 'act_001', userId: 'usr_002', action: 'submitted "Build Weather Application" (Submission #2 — 85%)', type: 'submission', taskId: 'task_001', createdAt: '2026-08-24T08:30:00Z' },
    { id: 'act_002', userId: 'usr_002', action: 'uploaded progress screenshots for Weather App', type: 'upload', taskId: 'task_001', createdAt: '2026-08-24T08:25:00Z' },
    { id: 'act_003', userId: 'usr_001', action: 'requested revision on "Implement PHP Authentication System"', type: 'review', taskId: 'task_004', createdAt: '2026-08-21T11:00:00Z' },
    { id: 'act_004', userId: 'usr_002', action: 'submitted "Implement PHP Authentication System" (Submission #1)', type: 'submission', taskId: 'task_004', createdAt: '2026-08-21T09:00:00Z' },
    { id: 'act_005', userId: 'usr_001', action: 'approved "Create MySQL Database Schema"', type: 'approved', taskId: 'task_003', createdAt: '2026-07-01T11:00:00Z' },
    { id: 'act_006', userId: 'usr_001', action: 'created intern account for Geleta Korma', type: 'account_created', createdAt: '2026-05-28T10:00:00Z' }
  ]
};

// Initialize AppData and sync with LocalStorage
window.AppData = {};

(function initAppData() {
  const keys = ['users', 'tasks', 'submissions', 'comments', 'feedback', 'notifications', 'activityLog'];
  const isInitialized = localStorage.getItem('appdiv_initialized');

  if (!isInitialized) {
    keys.forEach(k => {
      window.AppData[k] = JSON.parse(JSON.stringify(window.AppDivDefaultData[k]));
      localStorage.setItem('appdiv_' + k, JSON.stringify(window.AppData[k]));
    });
    localStorage.setItem('appdiv_initialized', 'true');
  } else {
    keys.forEach(k => {
      const saved = localStorage.getItem('appdiv_' + k);
      window.AppData[k] = saved ? JSON.parse(saved) : JSON.parse(JSON.stringify(window.AppDivDefaultData[k]));
    });
  }
})();

// Helper Methods on window.AppData
window.AppData.save = function() {
  const keys = ['users', 'tasks', 'submissions', 'comments', 'feedback', 'notifications', 'activityLog'];
  keys.forEach(k => {
    localStorage.setItem('appdiv_' + k, JSON.stringify(window.AppData[k]));
  });
};

window.AppData.getUserById = function(id) {
  return window.AppData.users.find(u => u.id === id);
};

window.AppData.getTaskById = function(id) {
  return window.AppData.tasks.find(t => t.id === id);
};

window.AppData.generateId = function(prefix) {
  return prefix + '_' + Date.now().toString(36) + '_' + Math.random().toString(36).substring(2, 6);
};

window.AppData.generateTempPassword = function() {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%';
  let pw = 'AppDiv@';
  for (let i = 0; i < 4; i++) {
    pw += chars.charAt(Math.floor(Math.random() * chars.length));
  }
  return pw;
};

window.AppData.addActivity = function(userId, action, type, taskId) {
  const item = {
    id: window.AppData.generateId('act'),
    userId,
    action,
    type,
    taskId: taskId || null,
    createdAt: new Date().toISOString()
  };
  window.AppData.activityLog.unshift(item);
  window.AppData.save();
};

window.AppData.addNotification = function(userId, type, title, description, icon, iconBg, iconColor, link) {
  const notif = {
    id: window.AppData.generateId('notif'),
    userId,
    type,
    title,
    description,
    icon: icon || 'fa-bell',
    iconBg: iconBg || '#EEF2FF',
    iconColor: iconColor || '#4F46E5',
    read: false,
    link: link || '',
    createdAt: new Date().toISOString()
  };
  window.AppData.notifications.unshift(notif);
  window.AppData.save();
};
