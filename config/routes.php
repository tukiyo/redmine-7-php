<?php
declare(strict_types=1);

use Redmine\Core\Router;
use Redmine\Controllers\WelcomeController;
use Redmine\Controllers\AccountController;
use Redmine\Controllers\MyController;
use Redmine\Controllers\ProjectsController;
use Redmine\Controllers\IssuesController;
use Redmine\Controllers\GanttsController;
use Redmine\Controllers\CalendarsController;
use Redmine\Controllers\ActivitiesController;
use Redmine\Controllers\VersionsController;
use Redmine\Controllers\TimelogController;
use Redmine\Controllers\WikiController;
use Redmine\Controllers\NewsController;
use Redmine\Controllers\DocumentsController;
use Redmine\Controllers\FilesController;
use Redmine\Controllers\BoardsController;
use Redmine\Controllers\AttachmentsController;
use Redmine\Controllers\ReportsController;
use Redmine\Controllers\SearchController;
use Redmine\Controllers\AdminController;
use Redmine\Controllers\UsersController;
use Redmine\Controllers\GroupsController;
use Redmine\Controllers\RolesController;
use Redmine\Controllers\TrackersController;
use Redmine\Controllers\IssueStatusesController;
use Redmine\Controllers\WorkflowsController;
use Redmine\Controllers\CustomFieldsController;
use Redmine\Controllers\EnumerationsController;
use Redmine\Controllers\SettingsController;
use Redmine\Controllers\WebhooksController;
use Redmine\Controllers\ReactionsController;

return function (Router $r): void {
    // Health & Welcome
    $r->get('/up', [WelcomeController::class, 'health']);
    $r->get('/robots', [WelcomeController::class, 'robots']);
    $r->get('/', [WelcomeController::class, 'index']);

    // Authentication & Account
    $r->match(['GET', 'POST'], '/login', [AccountController::class, 'login']);
    $r->match(['GET', 'POST'], '/logout', [AccountController::class, 'logout']);
    $r->match(['GET', 'POST'], '/account/register', [AccountController::class, 'register']);

    // My Page & My Account
    $r->get('/my', [MyController::class, 'index']);
    $r->get('/my/page', [MyController::class, 'page']);
    $r->match(['GET', 'POST', 'PUT'], '/my/account', [MyController::class, 'account']);
    $r->match(['GET', 'POST'], '/my/password', [MyController::class, 'password']);
    $r->get('/my/api_key', [MyController::class, 'apiKey']);
    $r->post('/my/api_key', [MyController::class, 'resetApiKey']);

    // Global Activity, Gantt, Calendar, Search, News, Time entries
    $r->get('/activity', [ActivitiesController::class, 'index']);
    $r->get('/issues/gantt', [GanttsController::class, 'show']);
    $r->get('/issues/calendar', [CalendarsController::class, 'show']);
    $r->get('/search', [SearchController::class, 'index']);
    $r->post('/preview/text', [WelcomeController::class, 'previewText']);

    // Reactions (Redmine 7.0)
    $r->post('/reactions', [ReactionsController::class, 'toggle']);

    // Global Issues
    $r->get('/issues', [IssuesController::class, 'index']);
    $r->get('/issues/new', [IssuesController::class, 'newForm']);
    $r->post('/issues', [IssuesController::class, 'create']);
    $r->get('/issues/:id(\d+)', [IssuesController::class, 'show']);
    $r->get('/issues/:id(\d+)/edit', [IssuesController::class, 'edit']);
    $r->match(['POST', 'PUT', 'PATCH'], '/issues/:id(\d+)', [IssuesController::class, 'update']);
    $r->delete('/issues/:id(\d+)', [IssuesController::class, 'destroy']);
    $r->post('/issues/:id(\d+)/delete', [IssuesController::class, 'destroy']);
    $r->get('/issues/:id(\d+)/copy', [IssuesController::class, 'copy']);
    $r->post('/issues/:id(\d+)/watch', [IssuesController::class, 'toggleWatch']);
    $r->post('/issues/:id(\d+)/relations', [IssuesController::class, 'addRelation']);
    $r->post('/issues/:id(\d+)/relations/:rel_id(\d+)/delete', [IssuesController::class, 'deleteRelation']);
    $r->post('/issues/:id(\d+)/journals/:journal_id(\d+)/delete', [IssuesController::class, 'deleteJournal']);
    $r->get('/issues/:issue_id(\d+)/time_entries/new', [TimelogController::class, 'newForm']);
    $r->post('/issues/:issue_id(\d+)/time_entries', [TimelogController::class, 'create']);

    // Global Time Entries
    $r->get('/time_entries', [TimelogController::class, 'index']);
    $r->get('/time_entries/report', [TimelogController::class, 'report']);
    $r->get('/time_entries/new', [TimelogController::class, 'newForm']);
    $r->post('/time_entries', [TimelogController::class, 'create']);
    $r->get('/time_entries/:id(\d+)/edit', [TimelogController::class, 'edit']);
    $r->match(['POST', 'PUT', 'PATCH'], '/time_entries/:id(\d+)', [TimelogController::class, 'update']);
    $r->delete('/time_entries/:id(\d+)', [TimelogController::class, 'destroy']);
    $r->post('/time_entries/:id(\d+)/delete', [TimelogController::class, 'destroy']);

    // Global News
    $r->get('/news', [NewsController::class, 'index']);
    $r->get('/news/:id(\d+)', [NewsController::class, 'show']);
    $r->get('/news/:id(\d+)/edit', [NewsController::class, 'edit']);
    $r->match(['POST', 'PUT', 'PATCH'], '/news/:id(\d+)', [NewsController::class, 'update']);
    $r->post('/news/:id(\d+)/delete', [NewsController::class, 'destroy']);
    $r->post('/news/:id(\d+)/comments', [NewsController::class, 'addComment']);
    $r->post('/news/:id(\d+)/comments/:comment_id(\d+)/delete', [NewsController::class, 'deleteComment']);

    // Versions (standalone)
    $r->get('/versions/:id(\d+)', [VersionsController::class, 'show']);
    $r->get('/versions/:id(\d+)/edit', [VersionsController::class, 'edit']);
    $r->match(['POST', 'PUT', 'PATCH'], '/versions/:id(\d+)', [VersionsController::class, 'update']);
    $r->post('/versions/:id(\d+)/delete', [VersionsController::class, 'destroy']);

    // Documents (standalone)
    $r->get('/documents/:id(\d+)', [DocumentsController::class, 'show']);
    $r->get('/documents/:id(\d+)/edit', [DocumentsController::class, 'edit']);
    $r->match(['POST', 'PUT', 'PATCH'], '/documents/:id(\d+)', [DocumentsController::class, 'update']);
    $r->post('/documents/:id(\d+)/delete', [DocumentsController::class, 'destroy']);
    $r->post('/documents/:id(\d+)/add_attachment', [DocumentsController::class, 'addAttachment']);

    // Boards / Messages (standalone)
    $r->match(['GET', 'POST'], '/boards/:board_id(\d+)/topics/new', [BoardsController::class, 'newTopic']);
    $r->get('/boards/:board_id(\d+)/topics/:id(\d+)', [BoardsController::class, 'showTopic']);
    $r->post('/boards/:board_id(\d+)/topics/:id(\d+)/replies', [BoardsController::class, 'reply']);
    $r->match(['GET', 'POST'], '/boards/:board_id(\d+)/topics/:id(\d+)/edit', [BoardsController::class, 'editMessage']);
    $r->post('/boards/:board_id(\d+)/topics/:id(\d+)/destroy', [BoardsController::class, 'destroyMessage']);

    // Attachments
    $r->get('/attachments/:id(\d+)', [AttachmentsController::class, 'show']);
    $r->get('/attachments/download/:id(\d+)', [AttachmentsController::class, 'download']);
    $r->get('/attachments/download/:id(\d+)/:filename', [AttachmentsController::class, 'download']);
    $r->post('/attachments/:id(\d+)/delete', [AttachmentsController::class, 'destroy']);
    $r->delete('/attachments/:id(\d+)', [AttachmentsController::class, 'destroy']);

    // Projects
    $r->get('/projects', [ProjectsController::class, 'index']);
    $r->get('/projects/new', [ProjectsController::class, 'newForm']);
    $r->post('/projects', [ProjectsController::class, 'create']);
    $r->get('/projects/:id', [ProjectsController::class, 'show']);
    $r->match(['POST', 'PUT', 'PATCH'], '/projects/:id', [ProjectsController::class, 'update']);
    $r->delete('/projects/:id', [ProjectsController::class, 'destroy']);
    $r->post('/projects/:id/delete', [ProjectsController::class, 'destroy']);
    $r->post('/projects/:id/close', [ProjectsController::class, 'close']);
    $r->post('/projects/:id/reopen', [ProjectsController::class, 'reopen']);
    $r->post('/projects/:id/archive', [ProjectsController::class, 'archive']);
    $r->post('/projects/:id/unarchive', [ProjectsController::class, 'unarchive']);

    // Project Settings & Sub-resources
    $r->get('/projects/:id/settings', [ProjectsController::class, 'settings']);
    $r->get('/projects/:id/settings/:tab', [ProjectsController::class, 'settings']);
    $r->post('/projects/:id/members', [ProjectsController::class, 'addMember']);
    $r->post('/projects/:id/members/:member_id(\d+)/update', [ProjectsController::class, 'updateMember']);
    $r->post('/projects/:id/members/:member_id(\d+)/delete', [ProjectsController::class, 'deleteMember']);
    $r->post('/projects/:id/categories', [ProjectsController::class, 'addCategory']);
    $r->post('/projects/:id/categories/:cat_id(\d+)/delete', [ProjectsController::class, 'deleteCategory']);
    $r->post('/projects/:id/modules', [ProjectsController::class, 'updateModules']);

    // Project-scoped modules
    $r->get('/projects/:project_id/activity', [ActivitiesController::class, 'index']);
    $r->get('/projects/:project_id/roadmap', [VersionsController::class, 'index']);
    $r->get('/projects/:project_id/versions', [VersionsController::class, 'index']);
    $r->get('/projects/:project_id/versions/new', [VersionsController::class, 'newForm']);
    $r->post('/projects/:project_id/versions', [VersionsController::class, 'create']);

    $r->get('/projects/:project_id/issues', [IssuesController::class, 'index']);
    $r->get('/projects/:project_id/issues/new', [IssuesController::class, 'newForm']);
    $r->post('/projects/:project_id/issues', [IssuesController::class, 'create']);
    $r->get('/projects/:project_id/issues/gantt', [GanttsController::class, 'show']);
    $r->get('/projects/:project_id/issues/calendar', [CalendarsController::class, 'show']);
    $r->get('/projects/:project_id/issues/report', [ReportsController::class, 'issueReport']);

    $r->get('/projects/:project_id/time_entries', [TimelogController::class, 'index']);
    $r->get('/projects/:project_id/time_entries/report', [TimelogController::class, 'report']);
    $r->get('/projects/:project_id/time_entries/new', [TimelogController::class, 'newForm']);
    $r->post('/projects/:project_id/time_entries', [TimelogController::class, 'create']);

    $r->get('/projects/:project_id/news', [NewsController::class, 'index']);
    $r->get('/projects/:project_id/news/new', [NewsController::class, 'newForm']);
    $r->post('/projects/:project_id/news', [NewsController::class, 'create']);

    $r->get('/projects/:project_id/documents', [DocumentsController::class, 'index']);
    $r->get('/projects/:project_id/documents/new', [DocumentsController::class, 'newForm']);
    $r->post('/projects/:project_id/documents', [DocumentsController::class, 'create']);

    $r->get('/projects/:project_id/files', [FilesController::class, 'index']);
    $r->get('/projects/:project_id/files/new', [FilesController::class, 'newForm']);
    $r->post('/projects/:project_id/files', [FilesController::class, 'create']);

    $r->get('/projects/:project_id/boards', [BoardsController::class, 'index']);
    $r->get('/projects/:project_id/boards/new', [BoardsController::class, 'newBoard']);
    $r->post('/projects/:project_id/boards', [BoardsController::class, 'createBoard']);
    $r->get('/projects/:project_id/boards/:id(\d+)', [BoardsController::class, 'showBoard']);
    $r->post('/projects/:project_id/boards/:id(\d+)/delete', [BoardsController::class, 'destroyBoard']);

    $r->get('/projects/:project_id/search', [SearchController::class, 'index']);

    // Wiki routes (order matters: specific routes before :title)
    $r->get('/projects/:project_id/wiki', [WikiController::class, 'show']);
    $r->get('/projects/:project_id/wiki/index', [WikiController::class, 'index']);
    $r->get('/projects/:project_id/wiki/date_index', [WikiController::class, 'dateIndex']);
    $r->post('/projects/:project_id/wiki/new', [WikiController::class, 'createRedirect']);
    $r->get('/projects/:project_id/wiki/:title/edit', [WikiController::class, 'edit']);
    $r->match(['POST', 'PUT', 'PATCH'], '/projects/:project_id/wiki/:title', [WikiController::class, 'update']);
    $r->get('/projects/:project_id/wiki/:title/history', [WikiController::class, 'history']);
    $r->get('/projects/:project_id/wiki/:title/diff', [WikiController::class, 'diff']);
    $r->match(['GET', 'POST'], '/projects/:project_id/wiki/:title/rename', [WikiController::class, 'rename']);
    $r->post('/projects/:project_id/wiki/:title/protect', [WikiController::class, 'protect']);
    $r->post('/projects/:project_id/wiki/:title/delete', [WikiController::class, 'destroy']);
    $r->post('/projects/:project_id/wiki/:title/add_attachment', [WikiController::class, 'addAttachment']);
    $r->get('/projects/:project_id/wiki/:title/:version(\d+)', [WikiController::class, 'show']);
    $r->get('/projects/:project_id/wiki/:title', [WikiController::class, 'show']);

    // Users (public profile + admin CRUD)
    $r->get('/users', [UsersController::class, 'index']);
    $r->get('/users/new', [UsersController::class, 'newForm']);
    $r->post('/users', [UsersController::class, 'create']);
    $r->get('/users/:id(\d+)', [UsersController::class, 'show']);
    $r->get('/users/:id(\d+)/edit', [UsersController::class, 'edit']);
    $r->match(['POST', 'PUT', 'PATCH'], '/users/:id(\d+)', [UsersController::class, 'update']);
    $r->post('/users/:id(\d+)/delete', [UsersController::class, 'destroy']);
    $r->post('/users/:id(\d+)/lock', [UsersController::class, 'toggleLock']);

    // Admin panel
    $r->get('/admin', [AdminController::class, 'index']);
    $r->get('/admin/projects', [AdminController::class, 'projects']);
    $r->get('/admin/info', [AdminController::class, 'info']);
    $r->post('/admin/default_configuration', [AdminController::class, 'defaultConfiguration']);

    // Groups
    $r->get('/groups', [GroupsController::class, 'index']);
    $r->get('/groups/new', [GroupsController::class, 'newForm']);
    $r->post('/groups', [GroupsController::class, 'create']);
    $r->get('/groups/:id(\d+)/edit', [GroupsController::class, 'edit']);
    $r->match(['POST', 'PUT', 'PATCH'], '/groups/:id(\d+)', [GroupsController::class, 'update']);
    $r->post('/groups/:id(\d+)/delete', [GroupsController::class, 'destroy']);
    $r->post('/groups/:id(\d+)/users', [GroupsController::class, 'addUsers']);
    $r->post('/groups/:id(\d+)/users/:user_id(\d+)/delete', [GroupsController::class, 'removeUser']);

    // Roles & Permissions
    $r->get('/roles', [RolesController::class, 'index']);
    $r->get('/roles/new', [RolesController::class, 'newForm']);
    $r->post('/roles', [RolesController::class, 'create']);
    $r->get('/roles/permissions', [RolesController::class, 'permissions']);
    $r->post('/roles/permissions', [RolesController::class, 'updatePermissions']);
    $r->get('/roles/:id(\d+)/edit', [RolesController::class, 'edit']);
    $r->match(['POST', 'PUT', 'PATCH'], '/roles/:id(\d+)', [RolesController::class, 'update']);
    $r->post('/roles/:id(\d+)/delete', [RolesController::class, 'destroy']);

    // Trackers
    $r->get('/trackers', [TrackersController::class, 'index']);
    $r->get('/trackers/new', [TrackersController::class, 'newForm']);
    $r->post('/trackers', [TrackersController::class, 'create']);
    $r->get('/trackers/:id(\d+)/edit', [TrackersController::class, 'edit']);
    $r->match(['POST', 'PUT', 'PATCH'], '/trackers/:id(\d+)', [TrackersController::class, 'update']);
    $r->post('/trackers/:id(\d+)/delete', [TrackersController::class, 'destroy']);

    // Issue Statuses
    $r->get('/issue_statuses', [IssueStatusesController::class, 'index']);
    $r->get('/issue_statuses/new', [IssueStatusesController::class, 'newForm']);
    $r->post('/issue_statuses', [IssueStatusesController::class, 'create']);
    $r->get('/issue_statuses/:id(\d+)/edit', [IssueStatusesController::class, 'edit']);
    $r->match(['POST', 'PUT', 'PATCH'], '/issue_statuses/:id(\d+)', [IssueStatusesController::class, 'update']);
    $r->post('/issue_statuses/:id(\d+)/delete', [IssueStatusesController::class, 'destroy']);

    // Workflows
    $r->get('/workflows', [WorkflowsController::class, 'edit']);
    $r->get('/workflows/edit', [WorkflowsController::class, 'edit']);
    $r->match(['POST', 'PATCH'], '/workflows/update', [WorkflowsController::class, 'update']);

    // Custom Fields
    $r->get('/custom_fields', [CustomFieldsController::class, 'index']);
    $r->get('/custom_fields/new', [CustomFieldsController::class, 'newForm']);
    $r->post('/custom_fields', [CustomFieldsController::class, 'create']);
    $r->get('/custom_fields/:id(\d+)/edit', [CustomFieldsController::class, 'edit']);
    $r->match(['POST', 'PUT', 'PATCH'], '/custom_fields/:id(\d+)', [CustomFieldsController::class, 'update']);
    $r->post('/custom_fields/:id(\d+)/delete', [CustomFieldsController::class, 'destroy']);

    // Enumerations
    $r->get('/enumerations', [EnumerationsController::class, 'index']);
    $r->get('/enumerations/new', [EnumerationsController::class, 'newForm']);
    $r->post('/enumerations', [EnumerationsController::class, 'create']);
    $r->get('/enumerations/:id(\d+)/edit', [EnumerationsController::class, 'edit']);
    $r->match(['POST', 'PUT', 'PATCH'], '/enumerations/:id(\d+)', [EnumerationsController::class, 'update']);
    $r->post('/enumerations/:id(\d+)/delete', [EnumerationsController::class, 'destroy']);

    // Settings
    $r->get('/settings', [SettingsController::class, 'edit']);
    $r->match(['GET', 'POST'], '/settings/edit', [SettingsController::class, 'edit']);

    // Webhooks (Redmine 7.0)
    $r->get('/webhooks', [WebhooksController::class, 'index']);
    $r->get('/webhooks/new', [WebhooksController::class, 'newForm']);
    $r->post('/webhooks', [WebhooksController::class, 'create']);
    $r->get('/webhooks/:id(\d+)/edit', [WebhooksController::class, 'edit']);
    $r->match(['POST', 'PUT', 'PATCH'], '/webhooks/:id(\d+)', [WebhooksController::class, 'update']);
    $r->post('/webhooks/:id(\d+)/delete', [WebhooksController::class, 'destroy']);
};
