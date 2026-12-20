// Global build entry for the site's classic `<script>` tag.
// The reusable implementation lives in /components/toast.js (ES module).
import {
  uiToastEnsureContainer,
  uiToast,
  uiToastDismiss,
  uiToastSuccess,
  uiToastError,
  uiToastWarning,
  uiToastInfo,
} from '../components/toast.js';

export {
  uiToastEnsureContainer,
  uiToast,
  uiToastDismiss,
  uiToastSuccess,
  uiToastError,
  uiToastWarning,
  uiToastInfo,
};

if (typeof window !== 'undefined') {
  Object.assign(window, {
    uiToastEnsureContainer,
    uiToast,
    uiToastDismiss,
    uiToastSuccess,
    uiToastError,
    uiToastWarning,
    uiToastInfo,
  });
}
