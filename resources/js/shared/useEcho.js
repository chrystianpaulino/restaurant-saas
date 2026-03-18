import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

let echoInstance = null;

/**
 * Create a new Laravel Echo instance with the given auth token.
 * Disconnects any existing instance before creating a new one.
 *
 * @param {string} authToken - Bearer token for broadcasting auth
 * @returns {Echo} The Echo instance
 */
export function createEcho(authToken) {
  if (!authToken || typeof authToken !== 'string' || authToken.trim() === '') {
    throw new Error('Echo requires a valid auth token');
  }

  if (echoInstance) {
    echoInstance.disconnect();
  }

  window.Pusher = Pusher;

  echoInstance = new Echo({
    broadcaster: 'pusher',
    key: import.meta.env.VITE_PUSHER_APP_KEY || 'local-key',
    wsHost: import.meta.env.VITE_PUSHER_HOST || '127.0.0.1',
    wsPort: parseInt(import.meta.env.VITE_PUSHER_PORT || '6001', 10),
    wssPort: parseInt(import.meta.env.VITE_PUSHER_PORT || '6001', 10),
    forceTLS: (import.meta.env.VITE_PUSHER_SCHEME || 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
    cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER || 'mt1',
    authEndpoint: '/broadcasting/auth',
    auth: {
      headers: {
        Authorization: `Bearer ${authToken}`,
        Accept: 'application/json',
      },
    },
  });

  return echoInstance;
}

/**
 * Get the current Echo instance (may be null if not yet created).
 * @returns {Echo|null}
 */
export function getEcho() {
  return echoInstance;
}

/**
 * Disconnect and destroy the current Echo instance.
 */
export function disconnectEcho() {
  if (echoInstance) {
    echoInstance.disconnect();
    echoInstance = null;
  }
}
