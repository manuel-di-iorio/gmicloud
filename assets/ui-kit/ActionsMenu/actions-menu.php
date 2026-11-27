<?php
/**
 * ds-actions-menu — web component for the row dropdown.
 * Client-side usage nests <button>/<a> children plus <hr data-divider>.
 */
function ui_actions_menu($actions, $options = []) {
  $id = $options['id'] ?? 'actions-menu-' . uniqid();
  $class = $options['class'] ?? '';
  $triggerIcon = $options['triggerIcon'] ?? 'fas fa-ellipsis-v';
  $triggerLabel = $options['triggerLabel'] ?? '';

  $html = '<div id="' . htmlspecialchars($id) . '" class="ds-actions ui-actions-menu ' . htmlspecialchars($class) . '">';
  $html .= '<button type="button" class="ds-actions__trigger ui-actions-menu__trigger" aria-expanded="false"' . ($triggerLabel ? ' aria-label="' . htmlspecialchars($triggerLabel) . '"' : '') . ($triggerLabel ? ' data-tippy-content="' . htmlspecialchars($triggerLabel) . '"' : '') . '>';
  $html .= '<i class="' . htmlspecialchars($triggerIcon) . '"></i>';
  $html .= '</button>';
  $html .= '<div class="ds-actions__dropdown ui-actions-menu__dropdown hidden">';

  foreach ($actions as $action) {
    if (isset($action['divider']) && $action['divider']) {
      $html .= '<div class="ds-actions__divider"></div>';
      continue;
    }
    $label = $action['label'] ?? '';
    $icon = $action['icon'] ?? '';
    $variant = $action['variant'] ?? 'default';
    $href = $action['href'] ?? null;
    $onclick = $action['onclick'] ?? '';
    $disabled = $action['disabled'] ?? false;
    $tooltip = $action['tooltip'] ?? '';
    $attrs = $action['attrs'] ?? [];
    $itemClass = isset($action['class']) ? ' ' . $action['class'] : '';

    $itemClasses = 'ds-actions__item' . ($variant === 'danger' ? ' ds-actions__item--danger' : '') . $itemClass;
    $attrStr = '';
    foreach ($attrs as $key => $value) $attrStr .= ' ' . htmlspecialchars($key) . '="' . htmlspecialchars($value) . '"';
    $iconHtml = $icon ? '<i class="' . htmlspecialchars($icon) . '"></i>' : '';
    $labelHtml = '<span>' . htmlspecialchars($label) . '</span>';
    $tipAttr = $tooltip ? ' data-tippy-content="' . htmlspecialchars($tooltip) . '"' : '';

    if ($disabled) {
      $html .= '<button type="button" class="' . $itemClasses . '" disabled' . $tipAttr . $attrStr . '>' . $iconHtml . $labelHtml . '</button>';
    } elseif ($href) {
      $html .= '<a href="' . htmlspecialchars($href) . '" class="' . $itemClasses . '"' . $tipAttr . $attrStr . '>' . $iconHtml . $labelHtml . '</a>';
    } else {
      $html .= '<button type="button" class="' . $itemClasses . '" onclick="' . htmlspecialchars($onclick) . '"' . $tipAttr . $attrStr . '>' . $iconHtml . $labelHtml . '</button>';
    }
  }

  $html .= '</div></div>';

  return ui_component('ds-actions-menu', [
    'trigger-icon' => $triggerIcon,
    'trigger-label' => $triggerLabel ?: null,
  ], $html);
}
