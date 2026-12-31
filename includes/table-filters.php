<?php
/**
 * Renders a reusable table filters form.
 *
 * Usage:
 *  $fields = [
 *    [ 'name' => 'player', 'label' => 'Giocatore', 'type' => 'text', 'placeholder' => 'Nome giocatore' ],
 *    [ 'name' => 'date_from', 'label' => 'Da', 'type' => 'date' ],
 *  ];
 *  render_table_filters($fields, [
 *    'target' => '#players-results', // AJAX: selector of the element to replace
 *    'mode' => 'extract',            // 'extract' = full page response, 'content' = partial response
 *  ]);
 *
 * Supported field types: text, number, date, select, checkbox
 *
 * AJAX options:
 *  - target: CSS selector of the element whose content is replaced with the response.
 *  - mode: 'extract' (default) extracts the same selector from a full page response,
 *          'content' uses the whole response as partial content.
 *  - loading_target: optional selector for the element that shows the skeleton while loading.
 *  - ajax_params: extra hidden fields to append to the request (e.g. ['ajax' => '1']).
 *  - ajax: set to false to force a standard GET submit.
 */

/**
 * Outputs the skeleton template used by table-filters.js while a filtered table
 * is loading. It is rendered once per request (usually by the layout) so every
 * AJAX filter form on the page can reuse it.
 */
function render_table_filter_skeleton() {
    if (!empty($GLOBALS['ds_table_filter_skeleton_rendered'])) return;
    $GLOBALS['ds_table_filter_skeleton_rendered'] = true;
    echo '<template id="ds-filter-skeleton">' . ui_skeleton('table-row', 6) . '</template>';
}

function render_table_filters(array $fields, array $options = []) {
    $filterNames = array_map(function($f){ return $f['name']; }, $fields);
    $resetPreserve = $options['reset_preserve'] ?? ['id', 'sort', 'dir'];
    $formAction = $options['action'] ?? '';

    $ajax = $options['ajax'] ?? true;
    $ajaxTarget = $options['target'] ?? null;
    $ajaxMode = $options['mode'] ?? 'extract';
    $ajaxLoadingTarget = $options['loading_target'] ?? null;
    $ajaxParams = $options['ajax_params'] ?? [];
    $isAjax = $ajax && $ajaxTarget;

    $exclude = array_merge($filterNames, ['page'], array_keys($ajaxParams));

    // Parameters injected by the matched route (path placeholders and route
    // defaults) already live in the URL path, so echoing them as hidden GET
    // fields only duplicates them (e.g. ?id=5) or overrides the active tab.
    $routeContextKeys = [];
    if (function_exists('gmi_route_definition')) {
        $routeName = (string)($GLOBALS['gmi_route']['name'] ?? '');
        if ($routeName !== '') {
            $routeDef = gmi_route_definition($routeName);
            if (is_array($routeDef)) {
                $routeContextKeys = array_values(array_unique(array_merge(
                    array_keys((array)($routeDef['get'] ?? [])),
                    array_keys((array)($routeDef['query'] ?? []))
                )));
            }
        }
    }

    $formActionPath = '';
    $formActionQuery = [];
    if ($formAction !== '') {
        $actionParts = parse_url($formAction);
        if (is_array($actionParts)) {
            $formActionPath = isset($actionParts['path']) ? (string)$actionParts['path'] : '';
            if (isset($actionParts['query'])) {
                parse_str((string)$actionParts['query'], $formActionQuery);
            }
        }
    }

    if ($isAjax) {
        // The layout uses this flag to load table-filters.js only on pages
        // that actually render an AJAX filter form.
        $GLOBALS['ds_table_filters_used'] = true;
        render_table_filter_skeleton();
    }

    echo '<form method="GET"' . ($formAction ? ' action="' . htmlspecialchars($formAction) . '"' : '');
    if ($isAjax) {
        echo ' data-ajax-filter="1"';
        echo ' data-ajax-target="' . htmlspecialchars($ajaxTarget) . '"';
        echo ' data-ajax-mode="' . htmlspecialchars($ajaxMode) . '"';
        if ($ajaxLoadingTarget) {
            echo ' data-ajax-loading-target="' . htmlspecialchars($ajaxLoadingTarget) . '"';
        }
        if (!empty($ajaxParams)) {
            // Also used by data-ajax-filter-link triggers (toggles, reset), whose
            // href does not carry the ajax flag.
            echo ' data-ajax-params="' . htmlspecialchars(http_build_query($ajaxParams)) . '"';
        }
    }
    echo ' class="ds-table-filters">';
    echo '<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">';

    foreach ($ajaxParams as $k => $v) {
        if (is_array($v)) {
            foreach ($v as $sub) {
                echo '<input type="hidden" name="' . htmlspecialchars($k) . '[]" value="' . htmlspecialchars($sub) . '">';
            }
            continue;
        }
        echo '<input type="hidden" name="' . htmlspecialchars($k) . '" value="' . htmlspecialchars($v) . '">';
    }

    // A GET form replaces the action query string with its fields, so any
    // query parameter present in the action URL (for example tab=games) must
    // also be rendered as a hidden field.
    $actionHiddenKeys = [];
    foreach ($formActionQuery as $k => $v) {
        if (in_array($k, array_keys($ajaxParams), true)) continue;
        $actionHiddenKeys[] = $k;
        if (is_array($v)) {
            foreach ($v as $sub) {
                echo '<input type="hidden" name="' . htmlspecialchars($k) . '[]" value="' . htmlspecialchars($sub) . '">';
            }
            continue;
        }
        echo '<input type="hidden" name="' . htmlspecialchars($k) . '" value="' . htmlspecialchars($v) . '">';
    }

    foreach ($_GET as $k => $v) {
        if (in_array($k, $exclude, true)) continue;
        if (in_array($k, $routeContextKeys, true)) continue;
        if (in_array($k, $actionHiddenKeys, true)) continue;
        if (is_array($v)) {
            foreach ($v as $sub) {
                echo '<input type="hidden" name="' . htmlspecialchars($k) . '[]" value="' . htmlspecialchars($sub) . '">';
            }
            continue;
        }
        echo '<input type="hidden" name="' . htmlspecialchars($k) . '" value="' . htmlspecialchars($v) . '">';
    }

    foreach ($fields as $field) {
        $name = $field['name'];
        $label = $field['label'] ?? ucfirst($name);
        $type = $field['type'] ?? 'text';
        $placeholder = $field['placeholder'] ?? '';
        $value = isset($_GET[$name]) ? $_GET[$name] : ($field['default'] ?? '');

        echo '<div>';
        if ($type !== 'checkbox') {
            echo '<label class="ds-field__label">' . htmlspecialchars($label) . '</label>';
        }

        if ($type === 'select' && isset($field['options']) && is_array($field['options'])) {
            echo '<select name="' . htmlspecialchars($name) . '" class="ds-select ds-input" style="height:2.5rem">';
            echo '<option value="">' . __('filter_all') . '</option>';
            foreach ($field['options'] as $optValue => $optLabel) {
                $sel = ((string)$optValue === (string)$value) ? ' selected' : '';
                echo '<option value="' . htmlspecialchars($optValue) . '"' . $sel . '>' . htmlspecialchars($optLabel) . '</option>';
            }
            echo '</select>';
        } elseif ($type === 'checkbox') {
            $checkboxValue = isset($field['value']) ? (string)$field['value'] : '1';
            $checked = ((string)$value === $checkboxValue || $value === true || $value === 1 || $value === 'on');
            echo ui_checkbox($name, $checked, [
                'label' => $label,
                'value' => $checkboxValue,
            ]);
        } else {
            $htmlType = 'text';
            if ($type === 'number') $htmlType = 'number';
            if ($type === 'date') $htmlType = 'date';
            echo '<input type="' . $htmlType . '" name="' . htmlspecialchars($name) . '" value="' . htmlspecialchars($value) . '" placeholder="' . htmlspecialchars($placeholder) . '" class="ds-input" style="height:2.5rem">';
        }

        echo '</div>';
    }

    echo '<div class="flex items-end">';
    echo '<div class="flex items-end gap-5">';
    echo ui_button(__('filter_apply'), 'primary', 'md', ['type' => 'submit']);

    $hasFilter = false;
    foreach ($fields as $field) {
        $name = $field['name'];
        if (isset($_GET[$name]) && $_GET[$name] !== '' && $_GET[$name] !== null) {
            $hasFilter = true;
            break;
        }
    }

    if ($hasFilter) {
        $resetParams = [];
        foreach ($resetPreserve as $k) {
            if (in_array($k, $routeContextKeys, true)) continue;
            if (isset($_GET[$k]) && $_GET[$k] !== '' && $_GET[$k] !== null) {
                $resetParams[$k] = $_GET[$k];
            }
        }
        $canonicalBase = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
        if ($formAction !== '') {
            $resetBase = $formActionPath !== '' ? $formActionPath : $canonicalBase;
            $resetQuery = array_merge($formActionQuery, $resetParams);
        } else {
            $resetBase = $canonicalBase;
            $resetQuery = $resetParams;
        }
        $resetUrl = $resetBase . (count($resetQuery) ? ('?' . http_build_query($resetQuery)) : '');
        echo ui_button(__('filter_reset'), 'secondary', 'md', ['icon' => 'fas fa-times', 'href' => $resetUrl, 'attrs' => $isAjax ? ['data-ajax-filter-reset' => '1'] : []]);
    }

    echo '</div>';
    echo '</div>';

    echo '</div>'; // close grid
    echo '</form>';
}
