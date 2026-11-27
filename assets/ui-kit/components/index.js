/**
 * GMI UI Kit — web components entry point.
 *
 * Loaded once from includes/layout.php as a module:
 *   <script type="module" src="/assets/ui-kit/components/index.js"></script>
 *
 * Every component is a framework-agnostic custom element in the light DOM, so
 * the same tag works in PHP templates today and in a future React/Vue app:
 *
 *   <ds-button variant="primary" size="md">Save</ds-button>
 *   <ds-card title="Card title" padding="md">…</ds-card>
 *   <ds-alert variant="warning" title="Heads up">…</ds-alert>
 */
import './button.js';
import './badge.js';
import './alert.js';
import './card.js';
import './stat-card.js';
import './spinner.js';
import './skeleton.js';
import './empty-state.js';
import './icon.js';
import './input.js';
import './file-upload.js';
import './text.js';
import './toggle.js';
import './paginator.js';
import './breadcrumbs.js';
import './page-header.js';
import './tabs.js';
import './accordion.js';
import './modal.js';
import './actions-menu.js';
