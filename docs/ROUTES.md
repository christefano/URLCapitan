# Routes URLCapitan adds

These pages open as full pages (or run a link you select) but have no short route. URLCapitan adds one for each.

A route is skipped when the page already has one. Routes are added only when URL rewriting is on. The list lives in `Plugin::routes()` and `Plugin::pluginRoutes()`.

## Kanboard pages

| Short path | Controller | Action | Notes |
|---|---|---|---|
| `analytics/estimated-vs-actual-time/:project_id` | AnalyticController | timeComparison | The page number rides along as `?page=2`. |
| `analytics/estimated-vs-actual-column/:project_id` | AnalyticController | estimatedVsActualByColumn |  |
| `users/search` | UserListController | search | The search term rides along as `?search=bob`. |
| `user/:user_id/2fa/setup` | TwoFactorController | show |  |
| `settings/database/download` | ConfigController | downloadDb | The link carries `?csrf_token=`. |
| `settings/database/optimize` | ConfigController | optimizeDb | The link carries `?csrf_token=`. |
| `settings/token/:type` | ConfigController | token | The link carries `?csrf_token=`. |
| `settings/database/upload` | ConfigController | uploadDb |  |
| `keyboard-shortcuts` | DocumentationController | shortcuts |  |
| `project/:project_id/share/:switch` | ProjectViewController | updateSharing | The link carries `?csrf_token=`. |
| `project/:project_id/import/template` | TaskImportController | template |  |
| `project/:project_id/swimlane/:swimlane_id/enable` | SwimlaneController | enable | The link carries `?csrf_token=`. |
| `project/:project_id/swimlane/:swimlane_id/disable` | SwimlaneController | disable | The link carries `?csrf_token=`. |
| `project/:project_id/permissions/user/remove/:user_id` | ProjectPermissionController | removeUser | The link carries `?csrf_token=`. |
| `project/:project_id/permissions/group/remove/:group_id` | ProjectPermissionController | removeGroup | The link carries `?csrf_token=`. |
| `users/import/template` | UserImportController | template |  |
| `user/:user_id/unlock` | UserCredentialController | unlock | The link carries `?csrf_token=`. |
| `user/:user_id/api/generate` | UserApiAccessController | generate | The link carries `?csrf_token=`. |
| `user/:user_id/api/remove` | UserApiAccessController | remove | The link carries `?csrf_token=`. |
| `user/:user_id/avatar/remove` | AvatarFileController | remove | The link carries `?csrf_token=`. |
| `user/show/:user_id/password-resets` | UserViewController | passwordReset |  |

## Pages from other plugins

Each row is used only when that plugin's folder is installed.

| Plugin | Short path | Page |
|---|---|---|
| [Wiki](https://github.com/funktechno/kanboard-plugin-wiki) | `settings/wiki` | ConfigController::show |
| [FrappeGantt](https://github.com/jarbid/kanboard_frappe-Gantt) | `settings/gantt` | ConfigController::show |
| [FrappeGantt](https://github.com/jarbid/kanboard_frappe-Gantt) | `project/:project_id/settings/gantt` | ProjectSettingsController::show |
| [Calendar](https://codeberg.org/abu/Calendar) | `settings/calendar` | ConfigController::show |
| [Calendar](https://codeberg.org/abu/Calendar) | `my-calendar` | CalendarController::user |
| [Calendar](https://codeberg.org/abu/Calendar) | `project/:project_id/calendar` | CalendarController::project |
| [SortBoardByDates](https://github.com/manne65-hd/kanboard-SortBoardByDates) | `project/:project_id/settings/board-sort` | SortBoardByDatesConfigController::show |

## Typed aliases

These open an existing page when someone types them. Links never use them.

| Typed path | Opens |
|---|---|
| `settings/webhooks` | `settings/webhook` |

## Left long on purpose

Pop-up forms (create, edit, confirm), background requests (autocomplete, board reload), image links (avatars), and form saves stay long. Nobody copies or shares those.

Links a skin or plugin builds by hand never pass through Kanboard's link builder. Those need a route (or a fix) in the plugin that builds them.
