# Short links from your own plugin

*URLCapitan* has no hook, event, or API to call. You don't need one. It reads Kanboard's own route table, so a route you register the normal way gets short links with extra parameters for free.

## What to do

Register the route in `initialize()` (not `onStartup()`):

```php
public function initialize()
{
    $this->route->addRoute('/project/:project_id/reports', 'ReportController', 'show', 'MyPlugin');
}
```

Build links the normal way:

```php
$this->helper->url->to('ReportController', 'show', array('plugin' => 'MyPlugin', 'project_id' => 3, 'page' => 2));
```

With *URLCapitan* installed the link is `/project/3/reports?page=2`. Without it Kanboard falls back to the long form (`/?controller=ReportController&action=show&plugin=MyPlugin&project_id=3&page=2`). Your plugin works either way.

## Rules

1. **Use `initialize()`.** Kanboard looks up the requested path before `onStartup()` runs. A route added there shows up in links but never opens.
2. **Register the shortest route you want.** *URLCapitan* keeps the route that fits the most of a link's parameters. Anything left over goes after the `?`.
3. **Pass the plugin key.** Give `addRoute()` a plugin key as the fourth argument and send the same key as `plugin` in each link.
4. **Don't depend on *URLCapitan*.** Never call its classes. Don't list it as required in your docs. It only changes how links are built.

## Limits

- A link with more than six parameters uses Kanboard's long form.
- If two routes fit the same number of parameters, the first one registered wins.
- Links you build by hand (a string in a template or in JavaScript) never pass through the builder.
- With URL rewriting off, nothing changes.

## Asking for a route in *URLCapitan* itself

For a page of a plugin you don't maintain, open an issue or a pull request that adds one row to `Plugin::pluginRoutes()`. The row is used only when that plugin's folder is installed. The list is capped, so say why the page needs a short path.
