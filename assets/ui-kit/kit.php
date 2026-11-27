<?php
/**
 * GMI UI Kit — web component entry point.
 *
 * Every helper below renders a `<ds-*>` custom element defined in
 * /assets/ui-kit/components/. The element wraps the same `.ds-*` markup the
 * helper used to print, so pages look and behave the same without JavaScript
 * and the tag itself is what a future React/other app will use.
 */

/**
 * Renders a web component host.
 *
 * @param string $tag    Custom element name, e.g. 'ds-button'.
 * @param array  $attrs  Attributes: false/null are skipped, true prints a bare attribute.
 * @param string $inner  Server-rendered light DOM used as progressive enhancement.
 */
function ui_component(string $tag, array $attrs = [], string $inner = ''): string {
    $out = '<' . $tag;
    foreach ($attrs as $name => $value) {
        if ($value === null || $value === false || $value === '') {
            continue;
        }
        if ($value === true) {
            $out .= ' ' . $name;
            continue;
        }
        $out .= ' ' . $name . '="' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '"';
    }
    return $out . '>' . $inner . '</' . $tag . '>';
}

require_once __DIR__ . '/Button/button.php';
require_once __DIR__ . '/Card/card.php';
require_once __DIR__ . '/Alert/alert.php';
require_once __DIR__ . '/Icon/icon.php';
require_once __DIR__ . '/PageHeader/page-header.php';
require_once __DIR__ . '/EmptyState/empty-state.php';
require_once __DIR__ . '/StatCard/stat-card.php';
require_once __DIR__ . '/Input/input.php';
require_once __DIR__ . '/FileUpload/file-upload.php';
require_once __DIR__ . '/Modal/modal.php';
require_once __DIR__ . '/Tabs/tabs.php';
require_once __DIR__ . '/Accordion/accordion.php';
require_once __DIR__ . '/Badge/badge.php';
require_once __DIR__ . '/Toggle/toggle.php';
require_once __DIR__ . '/Paginator/paginator.php';
require_once __DIR__ . '/Checkbox/checkbox.php';
require_once __DIR__ . '/CodeBlock/codeblock.php';
require_once __DIR__ . '/Skeleton/skeleton.php';
require_once __DIR__ . '/ActionsMenu/actions-menu.php';
require_once __DIR__ . '/Toast/toast.php';
require_once __DIR__ . '/Spinner/spinner.php';
require_once __DIR__ . '/Tutorial/tutorial.php';
