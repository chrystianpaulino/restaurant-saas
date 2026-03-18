import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router.js';

function escapeHtml(value) {
  return String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

function showFatalError(message) {
  const root = document.getElementById('admin-app');
  if (!root) return;

  const safeMessage = escapeHtml(message);
  root.innerHTML = `
    <div style="padding:24px; font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial;">
      <h1 style="font-size:20px; font-weight:700; margin-bottom:8px;">Admin Error</h1>
      <p style="color:#4b5563; margin:0 0 12px;">
        A tela nao conseguiu renderizar. Veja o console para detalhes.
      </p>
      <pre style="white-space:pre-wrap; background:#111827; color:#f9fafb; padding:12px; border-radius:12px;">
${safeMessage}
      </pre>
    </div>
  `;
}

const app = createApp(App);
app.config.errorHandler = (err, vm, info) => {
  // This helps Safari/debug sessions where the app would otherwise be blank.
  const msg = err?.message ?? String(err);
  console.error('[vue admin error]', msg, info);
  showFatalError(msg);
};

window.addEventListener(
  'error',
  (event) => {
    // event.message is usually enough for ReferenceError/TypeError issues.
    showFatalError(event?.message ?? 'JavaScript error');
  },
  { capture: true },
);

window.addEventListener(
  'unhandledrejection',
  (event) => {
    const reason = event?.reason;
    showFatalError(reason?.message ?? 'Unhandled promise rejection');
  },
  { capture: true },
);

app.use(createPinia());
app.use(router);
app.mount('#admin-app');
