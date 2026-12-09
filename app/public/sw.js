// Service worker mínimo: permite instalar o site como app. Não guarda dados em cache (os saldos precisam estar sempre atualizados).
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', () => {});
