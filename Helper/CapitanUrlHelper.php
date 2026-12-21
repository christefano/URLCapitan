<?php

namespace Kanboard\Plugin\URLCapitan\Helper;

use Kanboard\Helper\UrlHelper;

/**
 * Link builder that keeps the clean path when extra parameters are passed.
 *
 * Core asks the route table for a path only with the full parameter set. This helper first does the same
 * (so every link core already makes clean stays byte-identical), then tries smaller parameter sets,
 * largest first, and appends the parameters it left out as a query string.
 */
class CapitanUrlHelper extends UrlHelper
{
    /** More parameters than this: skip the subset search and use core's query form. */
    const MAX_PARAMS = 6;

    /** @var array shape key => list of parameter names used by the path, or null when nothing matches */
    private $memo = array();

    protected function build($separator, $controller, $action, array $params = array(), $csrf = false, $anchor = '', $absolute = false)
    {
        if (! ENABLE_URL_REWRITE) {
            return parent::build($separator, $controller, $action, $params, $csrf, $anchor, $absolute);
        }

        $path = $this->route->findUrl($controller, $action, $params);

        if ($path !== '') {
            // Exact match: core's own result.
            return parent::build($separator, $controller, $action, $params, $csrf, $anchor, $absolute);
        }

        $used = $this->solve($controller, $action, $params);

        if ($used === null) {
            return parent::build($separator, $controller, $action, $params, $csrf, $anchor, $absolute);
        }

        $fixed = array_intersect_key($params, array_flip($used));
        if (isset($params['plugin'])) {
            $fixed['plugin'] = $params['plugin'];
        }

        $path = $this->route->findUrl($controller, $action, $fixed);
        $qs = array_diff_key($params, $fixed);
        unset($qs['plugin']);

        if ($csrf) {
            $qs['csrf_token'] = $this->token->getCSRFToken();
        }

        if (! empty($qs)) {
            $path .= '?'.http_build_query($qs, '', $separator);
        }

        return ($absolute ? $this->base() : $this->dir()).$path.(empty($anchor) ? '' : '#'.$anchor);
    }

    /** Number of distinct parameter shapes solved so far (read by the tests). */
    public function memoSize()
    {
        return count($this->memo);
    }

    /**
     * Find the largest parameter subset the route table accepts.
     *
     * @return array|null names to keep in the path, or null for no match
     */
    private function solve($controller, $action, array $params)
    {
        $plugin = isset($params['plugin']) ? $params['plugin'] : '';
        unset($params['plugin']);
        $keys = array_keys($params);
        sort($keys);

        $memoKey = $plugin.'|'.$controller.'|'.$action.'|'.implode(',', $keys);

        if (array_key_exists($memoKey, $this->memo)) {
            return $this->memo[$memoKey];
        }

        $found = null;

        if (count($keys) <= self::MAX_PARAMS) {
            for ($size = count($keys) - 1; $size >= 0 && $found === null; $size--) {
                foreach ($this->combinations($keys, $size) as $subset) {
                    $probe = array_fill_keys($subset, 'x');
                    if ($plugin !== '') {
                        $probe['plugin'] = $plugin;
                    }
                    if ($this->route->findUrl($controller, $action, $probe) !== '') {
                        $found = $subset;
                        break;
                    }
                }
            }
        }

        return $this->memo[$memoKey] = $found;
    }

    /**
     * @return array list of subsets (each a list of names) of the given size
     */
    private function combinations(array $items, $size)
    {
        if ($size === 0) {
            return array(array());
        }

        if ($size > count($items)) {
            return array();
        }

        $result = array();
        $first = array_shift($items);

        foreach ($this->combinations($items, $size - 1) as $rest) {
            array_unshift($rest, $first);
            $result[] = $rest;
        }

        return array_merge($result, $this->combinations($items, $size));
    }
}
