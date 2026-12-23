<?php
/**
 * ds-badge - web component for badges.
 */
function ui_badge($label, $variant = 'default', $options = []) {
  $icon = $options['icon'] ?? null;
  $class = $options['class'] ?? '';

  $map = [
    'default' => 'ds-badge--neutral', 'neutral' => 'ds-badge--neutral',
    'primary' => 'ds-badge--accent', 'accent' => 'ds-badge--accent',
    'success' => 'ds-badge--success', 'danger' => 'ds-badge--danger',
    'warning' => 'ds-badge--warning', 'info' => 'ds-badge--neutral',
  ];
  $variantClass = $map[$variant] ?? $map['default'];
  $iconHtml = $icon ? '<i class="' . htmlspecialchars($icon) . '"></i> ' : '';

  $inner = '<span class="' . trim("ds-badge $variantClass " . htmlspecialchars($class)) . '">' . $iconHtml . htmlspecialchars($label) . '</span>';

  return ui_component('ds-badge', ['variant' => $variant, 'icon' => $icon], $inner);
}
