<?php

namespace Kanboard\Plugin\URLCapitan;

use Kanboard\Core\Plugin\Base;
use Kanboard\Plugin\URLCapitan\Helper\CapitanUrlHelper;

/**
 * Keeps links short. Core builds a clean link only when the passed parameters match a route exactly,
 * so one extra parameter turns /board/3 into /?controller=BoardViewController&action=show&project_id=3.
 * This plugin swaps the builder for one that keeps the clean path and appends the extra parameters.
 */
class Plugin extends Base
{
    /**
     * Pages core leaves as query URLs (no route) that open as a full page.
     * Each row: path, controller, action. Mirrored in docs/ROUTES.md. Hard cap: 40.
     */
    public static function routes()
    {
        return array(
            array('analytics/estimated-vs-actual-time/:project_id', 'AnalyticController', 'timeComparison'),
            array('analytics/estimated-vs-actual-column/:project_id', 'AnalyticController', 'estimatedVsActualByColumn'),
            array('users/search', 'UserListController', 'search'),
            array('user/:user_id/2fa/setup', 'TwoFactorController', 'show'),
            array('settings/database/download', 'ConfigController', 'downloadDb'),
            array('settings/database/optimize', 'ConfigController', 'optimizeDb'),
            array('settings/token/:type', 'ConfigController', 'token'),
            array('settings/database/upload', 'ConfigController', 'uploadDb'),
            array('keyboard-shortcuts', 'DocumentationController', 'shortcuts'),
            array('project/:project_id/share/:switch', 'ProjectViewController', 'updateSharing'),
            array('project/:project_id/import/template', 'TaskImportController', 'template'),
            array('project/:project_id/swimlane/:swimlane_id/enable', 'SwimlaneController', 'enable'),
            array('project/:project_id/swimlane/:swimlane_id/disable', 'SwimlaneController', 'disable'),
            array('project/:project_id/permissions/user/remove/:user_id', 'ProjectPermissionController', 'removeUser'),
            array('project/:project_id/permissions/group/remove/:group_id', 'ProjectPermissionController', 'removeGroup'),
            array('users/import/template', 'UserImportController', 'template'),
            array('user/:user_id/unlock', 'UserCredentialController', 'unlock'),
            array('user/:user_id/api/generate', 'UserApiAccessController', 'generate'),
            array('user/:user_id/api/remove', 'UserApiAccessController', 'remove'),
            array('user/:user_id/avatar/remove', 'AvatarFileController', 'remove'),
            array('user/show/:user_id/password-resets', 'UserViewController', 'passwordReset'),
        );
    }

    /**
     * Extra paths that open an existing page when someone types them. Links never use these (the page's own route
     * is registered first and wins). Each row: path, controller, action.
     */
    public static function aliases()
    {
        return array(
            array('settings/webhooks', 'ConfigController', 'webhook'),
        );
    }

    /**
     * Pages of other plugins that have no route of their own. A row is used only when that plugin's folder is
     * installed. Each row: plugin folder, plugin key used in links, path, controller, action.
     */
    public static function pluginRoutes()
    {
        return array(
            array('Wiki', 'Wiki', 'settings/wiki', 'ConfigController', 'show'),
            array('FrappeGantt', 'FrappeGantt', 'settings/gantt', 'ConfigController', 'show'),
            array('FrappeGantt', 'FrappeGantt', 'project/:project_id/settings/gantt', 'ProjectSettingsController', 'show'),
            array('Calendar', 'Calendar', 'settings/calendar', 'ConfigController', 'show'),
            array('Calendar', 'Calendar', 'my-calendar', 'CalendarController', 'user'),
            array('Calendar', 'Calendar', 'project/:project_id/calendar', 'CalendarController', 'project'),
            array('SortBoardByDates', 'SortBoardByDates', 'project/:project_id/settings/board-sort', 'SortBoardByDatesConfigController', 'show'),
        );
    }

    public function initialize()
    {
        if (ENABLE_URL_REWRITE) {
            // Try now: the url helper is still free here. Once any plugin uses it, Kanboard's helper container locks the key.
            try {
                $this->helper->register('url', CapitanUrlHelper::class);
            } catch (\Exception $e) {
                // Locked already. applyOverrides() deals with it.
            }

            // Routes must exist now: Kanboard looks up the requested path before app.bootstrap fires, so a route added
            // later would show up in links but never open.
            $this->registerRoutes();
        }

        // Priority -1000 runs after every plugin's own onStartup (priority 0), whatever order the plugins were scanned in.
        $this->dispatcher->addListener('app.bootstrap', array($this, 'applyOverrides'), -1000);
    }

    public function applyOverrides()
    {
        if (! ENABLE_URL_REWRITE) {
            return;
        }

        // Another plugin replaced the helper after us, or the key was locked before we ran: take it back.
        if (! ($this->helper->url instanceof CapitanUrlHelper)) {
            $this->takeOverHelper();
        }
    }

    /**
     * Replace the url helper even when its key is locked. Helper keeps its registry in a private Pimple container,
     * and Pimple allows unset() on a locked key, so the key is cleared there and registered again.
     * Objects that already hold the old helper keep it. Everything that asks for it later gets this one.
     */
    private function takeOverHelper()
    {
        try {
            $property = new \ReflectionProperty('Kanboard\Core\Helper', 'helpers');
            $property->setAccessible(true);
            $registry = $property->getValue($this->helper);
            unset($registry['url']);
            $this->helper->register('url', CapitanUrlHelper::class);

            return true;
        } catch (\Throwable $e) {
            $this->logger->error('URLCapitan: could not replace the url helper ('.get_class($e).': '.$e->getMessage().'). Core links are unchanged.');

            return false;
        }
    }

    public function registerRoutes()
    {
        foreach (array_slice(self::routes(), 0, 40) as $row) {
            list($path, $controller, $action) = $row;
            preg_match_all('/:([a-z_]+)/', $path, $m);
            $keys = array_fill_keys($m[1], 'x');

            // A route for the same page that core or an earlier plugin already holds keeps winning.
            if ($this->route->findUrl($controller, $action, $keys) !== '') {
                continue;
            }

            $this->route->addRoute($path, $controller, $action);
        }

        foreach (self::aliases() as $row) {
            $this->route->addRoute($row[0], $row[1], $row[2]);
        }

        foreach (self::pluginRoutes() as $row) {
            list($folder, $key, $path, $controller, $action) = $row;

            if (! is_dir(PLUGINS_DIR.DIRECTORY_SEPARATOR.$folder)) {
                continue;
            }

            preg_match_all('/:([a-z_]+)/', $path, $m);
            $keys = array_fill_keys($m[1], 'x');

            if ($this->route->findUrl($controller, $action, $keys, $key) !== '') {
                continue;
            }

            $this->route->addRoute($path, $controller, $action, $key);
        }
    }

    public function getPluginName()
    {
        return 'URLCapitan';
    }

    public function getPluginDescription()
    {
        return t('Clean links for every page. Replaces Kanboard\'s link builder so a link keeps its short form when a skin or plugin adds a parameter.');
    }

    public function getPluginAuthor()
    {
        return 'Christefano Reyes';
    }

    public function getPluginVersion()
    {
        return '1.0.0';
    }

    public function getPluginHomepage()
    {
        return 'https://github.com/christefano/URLCapitan';
    }

    public function getCompatibleVersion()
    {
        return '>=1.2.54';
    }
}
