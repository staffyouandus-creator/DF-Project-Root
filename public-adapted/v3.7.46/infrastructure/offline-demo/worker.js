/* Standalone local demonstration. No network request or cache operation. */
'use strict';
const loopback = ['localhost', '127.0.0.1', '[::1]'].includes(self.location.hostname);
const ownDirectory = new URL('./', self.location.href).href;
if (loopback && self.registration.scope === ownDirectory) {
  const sampleURL = new URL('offline-sample.txt', ownDirectory).href;
  self.addEventListener('fetch', event => {
    if (event.request.method !== 'GET' || event.request.url !== sampleURL) return;
    event.respondWith(new Response('Offline sample response.\n', {
      status: 200,
      headers: {'Content-Type': 'text/plain; charset=utf-8', 'Cache-Control': 'no-store'}
    }));
  });
}
