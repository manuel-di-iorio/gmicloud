<?php
/**
 * ds-code — web component wrapper for code blocks.
 * Client-side usage: <ds-code code="…"></ds-code>.
 */
function ui_code($code, $options = []) {
  $class = $options['class'] ?? '';
  $inner = '<pre class="ds-code ds-codeblock ' . htmlspecialchars($class) . '"><code>' . $code . '</code></pre>';
  return ui_component('ds-code', [], $inner);
}
