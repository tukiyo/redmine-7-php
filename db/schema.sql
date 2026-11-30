-- Redmine 7.0.3 PHP 8 Port - SQLite3 Schema
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS schema_migrations (
    version TEXT PRIMARY KEY NOT NULL,
    applied_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    login TEXT NOT NULL DEFAULT '',
    hashed_password TEXT NOT NULL DEFAULT '',
    firstname TEXT NOT NULL DEFAULT '',
    lastname TEXT NOT NULL DEFAULT '',
    admin INTEGER NOT NULL DEFAULT 0,
    status INTEGER NOT NULL DEFAULT 1, -- 1: active, 2: registered, 3: locked
    last_login_on TEXT DEFAULT NULL,
    language TEXT DEFAULT 'ja',
    created_on TEXT NOT NULL,
    updated_on TEXT NOT NULL,
    type TEXT NOT NULL DEFAULT 'User', -- 'User' or 'Group'
    mail_notification TEXT NOT NULL DEFAULT 'only_my_events',
    must_change_passwd INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX IF NOT EXISTS idx_users_login ON users(login);
CREATE INDEX IF NOT EXISTS idx_users_type ON users(type);

CREATE TABLE IF NOT EXISTS email_addresses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    address TEXT NOT NULL,
    is_default INTEGER NOT NULL DEFAULT 0,
    notify INTEGER NOT NULL DEFAULT 1,
    created_on TEXT NOT NULL,
    updated_on TEXT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_email_addresses_user_id ON email_addresses(user_id);

CREATE TABLE IF NOT EXISTS groups_users (
    group_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    PRIMARY KEY (group_id, user_id),
    FOREIGN KEY (group_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL DEFAULT 0,
    action TEXT NOT NULL DEFAULT '',
    value TEXT NOT NULL DEFAULT '',
    created_on TEXT NOT NULL,
    updated_on TEXT DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE UNIQUE INDEX IF NOT EXISTS idx_tokens_value ON tokens(value);

CREATE TABLE IF NOT EXISTS projects (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL DEFAULT '',
    description TEXT DEFAULT '',
    homepage TEXT DEFAULT '',
    is_public INTEGER NOT NULL DEFAULT 1,
    parent_id INTEGER DEFAULT NULL,
    created_on TEXT NOT NULL,
    updated_on TEXT NOT NULL,
    identifier TEXT NOT NULL UNIQUE,
    status INTEGER NOT NULL DEFAULT 1, -- 1: active, 5: closed, 9: archived
    inherit_members INTEGER NOT NULL DEFAULT 0,
    default_version_id INTEGER DEFAULT NULL,
    default_assigned_to_id INTEGER DEFAULT NULL,
    FOREIGN KEY (parent_id) REFERENCES projects(id) ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_projects_parent_id ON projects(parent_id);

CREATE TABLE IF NOT EXISTS enabled_modules (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);
CREATE UNIQUE INDEX IF NOT EXISTS idx_enabled_modules_proj_name ON enabled_modules(project_id, name);

CREATE TABLE IF NOT EXISTS roles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL DEFAULT '',
    position INTEGER DEFAULT 1,
    assignable INTEGER DEFAULT 1,
    builtin INTEGER NOT NULL DEFAULT 0, -- 0: custom, 1: non-member, 2: anonymous
    permissions TEXT DEFAULT '[]',
    issues_visibility TEXT NOT NULL DEFAULT 'default',
    users_visibility TEXT NOT NULL DEFAULT 'all',
    time_entries_visibility TEXT NOT NULL DEFAULT 'all'
);

CREATE TABLE IF NOT EXISTS members (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    project_id INTEGER NOT NULL,
    created_on TEXT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);
CREATE UNIQUE INDEX IF NOT EXISTS idx_members_user_project ON members(user_id, project_id);

CREATE TABLE IF NOT EXISTS member_roles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    member_id INTEGER NOT NULL,
    role_id INTEGER NOT NULL,
    inherited_from INTEGER DEFAULT NULL,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_member_roles_member ON member_roles(member_id);

CREATE TABLE IF NOT EXISTS issue_statuses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL DEFAULT '',
    description TEXT DEFAULT '',
    is_closed INTEGER NOT NULL DEFAULT 0,
    position INTEGER DEFAULT 1,
    default_done_ratio INTEGER DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS trackers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL DEFAULT '',
    description TEXT DEFAULT '',
    position INTEGER DEFAULT 1,
    is_in_roadmap INTEGER NOT NULL DEFAULT 1,
    default_status_id INTEGER DEFAULT NULL,
    FOREIGN KEY (default_status_id) REFERENCES issue_statuses(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS projects_trackers (
    project_id INTEGER NOT NULL,
    tracker_id INTEGER NOT NULL,
    PRIMARY KEY (project_id, tracker_id),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (tracker_id) REFERENCES trackers(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS enumerations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL DEFAULT '',
    position INTEGER DEFAULT 1,
    is_default INTEGER NOT NULL DEFAULT 0,
    type TEXT NOT NULL, -- IssuePriority, DocumentCategory, TimeEntryActivity
    active INTEGER NOT NULL DEFAULT 1,
    project_id INTEGER DEFAULT NULL,
    parent_id INTEGER DEFAULT NULL
);
CREATE INDEX IF NOT EXISTS idx_enumerations_type ON enumerations(type);

CREATE TABLE IF NOT EXISTS workflows (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    tracker_id INTEGER NOT NULL DEFAULT 0,
    old_status_id INTEGER NOT NULL DEFAULT 0,
    new_status_id INTEGER NOT NULL DEFAULT 0,
    role_id INTEGER NOT NULL DEFAULT 0,
    assignee INTEGER NOT NULL DEFAULT 0,
    author INTEGER NOT NULL DEFAULT 0,
    type TEXT DEFAULT 'WorkflowTransition',
    field_name TEXT DEFAULT NULL,
    rule TEXT DEFAULT NULL
);
CREATE INDEX IF NOT EXISTS idx_workflows_role_tracker ON workflows(role_id, tracker_id);

CREATE TABLE IF NOT EXISTS versions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL,
    name TEXT NOT NULL DEFAULT '',
    description TEXT DEFAULT '',
    effective_date TEXT DEFAULT NULL,
    created_on TEXT NOT NULL,
    updated_on TEXT NOT NULL,
    wiki_page_title TEXT DEFAULT '',
    status TEXT NOT NULL DEFAULT 'open', -- open, locked, closed
    sharing TEXT NOT NULL DEFAULT 'none',
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_versions_project ON versions(project_id);

CREATE TABLE IF NOT EXISTS issue_categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL,
    name TEXT NOT NULL DEFAULT '',
    assigned_to_id INTEGER DEFAULT NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS issues (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    tracker_id INTEGER NOT NULL,
    project_id INTEGER NOT NULL,
    subject TEXT NOT NULL DEFAULT '',
    description TEXT DEFAULT '',
    due_date TEXT DEFAULT NULL,
    category_id INTEGER DEFAULT NULL,
    status_id INTEGER NOT NULL,
    assigned_to_id INTEGER DEFAULT NULL,
    priority_id INTEGER NOT NULL,
    fixed_version_id INTEGER DEFAULT NULL,
    author_id INTEGER NOT NULL,
    lock_version INTEGER NOT NULL DEFAULT 0,
    created_on TEXT NOT NULL,
    updated_on TEXT NOT NULL,
    start_date TEXT DEFAULT NULL,
    done_ratio INTEGER NOT NULL DEFAULT 0,
    estimated_hours REAL DEFAULT NULL,
    parent_id INTEGER DEFAULT NULL,
    root_id INTEGER DEFAULT NULL,
    is_private INTEGER NOT NULL DEFAULT 0,
    closed_on TEXT DEFAULT NULL,
    FOREIGN KEY (tracker_id) REFERENCES trackers(id),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (status_id) REFERENCES issue_statuses(id),
    FOREIGN KEY (priority_id) REFERENCES enumerations(id),
    FOREIGN KEY (author_id) REFERENCES users(id),
    FOREIGN KEY (assigned_to_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (category_id) REFERENCES issue_categories(id) ON DELETE SET NULL,
    FOREIGN KEY (fixed_version_id) REFERENCES versions(id) ON DELETE SET NULL,
    FOREIGN KEY (parent_id) REFERENCES issues(id) ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_issues_project ON issues(project_id);
CREATE INDEX IF NOT EXISTS idx_issues_status ON issues(status_id);
CREATE INDEX IF NOT EXISTS idx_issues_assigned ON issues(assigned_to_id);
CREATE INDEX IF NOT EXISTS idx_issues_author ON issues(author_id);
CREATE INDEX IF NOT EXISTS idx_issues_parent ON issues(parent_id);

CREATE TABLE IF NOT EXISTS issue_relations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    issue_from_id INTEGER NOT NULL,
    issue_to_id INTEGER NOT NULL,
    relation_type TEXT NOT NULL DEFAULT 'relates',
    delay INTEGER DEFAULT NULL,
    FOREIGN KEY (issue_from_id) REFERENCES issues(id) ON DELETE CASCADE,
    FOREIGN KEY (issue_to_id) REFERENCES issues(id) ON DELETE CASCADE
);
CREATE UNIQUE INDEX IF NOT EXISTS idx_issue_relations_pair ON issue_relations(issue_from_id, issue_to_id);

CREATE TABLE IF NOT EXISTS journals (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    journalized_id INTEGER NOT NULL,
    journalized_type TEXT NOT NULL DEFAULT 'Issue',
    user_id INTEGER NOT NULL,
    notes TEXT DEFAULT '',
    created_on TEXT NOT NULL,
    updated_on TEXT DEFAULT NULL,
    private_notes INTEGER NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
CREATE INDEX IF NOT EXISTS idx_journals_target ON journals(journalized_type, journalized_id);

CREATE TABLE IF NOT EXISTS journal_details (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    journal_id INTEGER NOT NULL,
    property TEXT NOT NULL DEFAULT 'attr',
    prop_key TEXT NOT NULL DEFAULT '',
    old_value TEXT DEFAULT NULL,
    value TEXT DEFAULT NULL,
    FOREIGN KEY (journal_id) REFERENCES journals(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_journal_details_journal ON journal_details(journal_id);

CREATE TABLE IF NOT EXISTS watchers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    watchable_type TEXT NOT NULL,
    watchable_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE UNIQUE INDEX IF NOT EXISTS idx_watchers_unique ON watchers(watchable_type, watchable_id, user_id);

CREATE TABLE IF NOT EXISTS time_entries (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL,
    author_id INTEGER DEFAULT NULL,
    user_id INTEGER NOT NULL,
    issue_id INTEGER DEFAULT NULL,
    hours REAL NOT NULL,
    comments TEXT DEFAULT '',
    activity_id INTEGER NOT NULL,
    spent_on TEXT NOT NULL,
    tyear INTEGER NOT NULL,
    tmonth INTEGER NOT NULL,
    tweek INTEGER NOT NULL,
    created_on TEXT NOT NULL,
    updated_on TEXT NOT NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (issue_id) REFERENCES issues(id) ON DELETE SET NULL,
    FOREIGN KEY (activity_id) REFERENCES enumerations(id)
);
CREATE INDEX IF NOT EXISTS idx_time_entries_project ON time_entries(project_id);
CREATE INDEX IF NOT EXISTS idx_time_entries_issue ON time_entries(issue_id);
CREATE INDEX IF NOT EXISTS idx_time_entries_spent_on ON time_entries(spent_on);

CREATE TABLE IF NOT EXISTS news (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL,
    title TEXT NOT NULL DEFAULT '',
    summary TEXT DEFAULT '',
    description TEXT DEFAULT '',
    author_id INTEGER NOT NULL,
    created_on TEXT NOT NULL,
    comments_count INTEGER NOT NULL DEFAULT 0,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS comments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commented_type TEXT NOT NULL,
    commented_id INTEGER NOT NULL,
    author_id INTEGER NOT NULL,
    content TEXT NOT NULL DEFAULT '',
    created_on TEXT NOT NULL,
    updated_on TEXT NOT NULL,
    FOREIGN KEY (author_id) REFERENCES users(id)
);
CREATE INDEX IF NOT EXISTS idx_comments_target ON comments(commented_type, commented_id);

CREATE TABLE IF NOT EXISTS documents (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL,
    category_id INTEGER NOT NULL,
    title TEXT NOT NULL DEFAULT '',
    description TEXT DEFAULT '',
    created_on TEXT NOT NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES enumerations(id)
);

CREATE TABLE IF NOT EXISTS boards (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL,
    name TEXT NOT NULL DEFAULT '',
    description TEXT DEFAULT '',
    position INTEGER DEFAULT 1,
    topics_count INTEGER NOT NULL DEFAULT 0,
    messages_count INTEGER NOT NULL DEFAULT 0,
    last_message_id INTEGER DEFAULT NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    board_id INTEGER NOT NULL,
    parent_id INTEGER DEFAULT NULL,
    subject TEXT NOT NULL DEFAULT '',
    content TEXT DEFAULT '',
    author_id INTEGER NOT NULL,
    replies_count INTEGER NOT NULL DEFAULT 0,
    last_reply_id INTEGER DEFAULT NULL,
    created_on TEXT NOT NULL,
    updated_on TEXT NOT NULL,
    locked INTEGER NOT NULL DEFAULT 0,
    sticky INTEGER NOT NULL DEFAULT 0,
    FOREIGN KEY (board_id) REFERENCES boards(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES messages(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id)
);
CREATE INDEX IF NOT EXISTS idx_messages_board ON messages(board_id);

CREATE TABLE IF NOT EXISTS wikis (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL UNIQUE,
    start_page TEXT NOT NULL DEFAULT 'Wiki',
    status INTEGER NOT NULL DEFAULT 1,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS wiki_pages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    wiki_id INTEGER NOT NULL,
    title TEXT NOT NULL,
    created_on TEXT NOT NULL,
    protected INTEGER NOT NULL DEFAULT 0,
    parent_id INTEGER DEFAULT NULL,
    FOREIGN KEY (wiki_id) REFERENCES wikis(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES wiki_pages(id) ON DELETE SET NULL
);
CREATE UNIQUE INDEX IF NOT EXISTS idx_wiki_pages_wiki_title ON wiki_pages(wiki_id, title);

CREATE TABLE IF NOT EXISTS wiki_contents (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    page_id INTEGER NOT NULL UNIQUE,
    author_id INTEGER DEFAULT NULL,
    text TEXT DEFAULT '',
    comments TEXT DEFAULT '',
    updated_on TEXT NOT NULL,
    version INTEGER NOT NULL DEFAULT 1,
    FOREIGN KEY (page_id) REFERENCES wiki_pages(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS wiki_content_versions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    wiki_content_id INTEGER NOT NULL,
    page_id INTEGER NOT NULL,
    author_id INTEGER DEFAULT NULL,
    data TEXT DEFAULT '',
    comments TEXT DEFAULT '',
    updated_on TEXT NOT NULL,
    version INTEGER NOT NULL,
    FOREIGN KEY (wiki_content_id) REFERENCES wiki_contents(id) ON DELETE CASCADE,
    FOREIGN KEY (page_id) REFERENCES wiki_pages(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_wiki_versions_page ON wiki_content_versions(page_id, version);

CREATE TABLE IF NOT EXISTS attachments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    container_id INTEGER DEFAULT NULL,
    container_type TEXT DEFAULT NULL,
    filename TEXT NOT NULL DEFAULT '',
    disk_filename TEXT NOT NULL DEFAULT '',
    filesize INTEGER NOT NULL DEFAULT 0,
    content_type TEXT DEFAULT 'application/octet-stream',
    digest TEXT NOT NULL DEFAULT '',
    downloads INTEGER NOT NULL DEFAULT 0,
    author_id INTEGER NOT NULL DEFAULT 0,
    created_on TEXT NOT NULL,
    description TEXT DEFAULT ''
);
CREATE INDEX IF NOT EXISTS idx_attachments_container ON attachments(container_type, container_id);

CREATE TABLE IF NOT EXISTS custom_fields (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    type TEXT NOT NULL DEFAULT 'IssueCustomField',
    name TEXT NOT NULL DEFAULT '',
    field_format TEXT NOT NULL DEFAULT 'string', -- string, text, int, float, list, date, bool, link
    possible_values TEXT DEFAULT '',
    regexp TEXT DEFAULT '',
    min_length INTEGER DEFAULT NULL,
    max_length INTEGER DEFAULT NULL,
    is_required INTEGER NOT NULL DEFAULT 0,
    is_for_all INTEGER NOT NULL DEFAULT 1,
    is_filter INTEGER NOT NULL DEFAULT 0,
    position INTEGER DEFAULT 1,
    searchable INTEGER NOT NULL DEFAULT 0,
    default_value TEXT DEFAULT '',
    visible INTEGER NOT NULL DEFAULT 1,
    description TEXT DEFAULT ''
);

CREATE TABLE IF NOT EXISTS custom_values (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    customized_type TEXT NOT NULL,
    customized_id INTEGER NOT NULL,
    custom_field_id INTEGER NOT NULL,
    value TEXT DEFAULT '',
    FOREIGN KEY (custom_field_id) REFERENCES custom_fields(id) ON DELETE CASCADE
);
CREATE UNIQUE INDEX IF NOT EXISTS idx_custom_values_unique ON custom_values(customized_type, customized_id, custom_field_id);

CREATE TABLE IF NOT EXISTS queries (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER DEFAULT NULL,
    name TEXT NOT NULL DEFAULT '',
    filters TEXT DEFAULT '{}',
    user_id INTEGER NOT NULL DEFAULT 0,
    column_names TEXT DEFAULT '[]',
    sort_criteria TEXT DEFAULT '[]',
    group_by TEXT DEFAULT NULL,
    type TEXT NOT NULL DEFAULT 'IssueQuery',
    visibility INTEGER NOT NULL DEFAULT 0, -- 0: private, 2: public
    options TEXT DEFAULT '{}'
);

CREATE TABLE IF NOT EXISTS settings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    value TEXT DEFAULT '',
    updated_on TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS reactions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reactable_type TEXT NOT NULL,
    reactable_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    created_on TEXT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE UNIQUE INDEX IF NOT EXISTS idx_reactions_unique ON reactions(reactable_type, reactable_id, user_id);

CREATE TABLE IF NOT EXISTS webhooks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    url TEXT NOT NULL,
    secret TEXT DEFAULT '',
    events TEXT NOT NULL DEFAULT '[]',
    project_ids TEXT NOT NULL DEFAULT '[]',
    active INTEGER NOT NULL DEFAULT 1,
    created_on TEXT NOT NULL,
    updated_on TEXT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
