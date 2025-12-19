const CACHE_NAME = 'mtz-eventos-v1';
const urlsToCache = [
  './mtz-pwa-app.html',
  './',
  'https://accounts.google.com/gsi/client'
];

// INSTALL - Cachear arquivos essenciais
self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      return cache.addAll(urlsToCache).catch((err) => {
        console.log('Alguns arquivos não puderam ser cacheados:', err);
        return Promise.resolve();
      });
    })
  );
  self.skipWaiting();
});

// ACTIVATE - Limpar caches antigos
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((cacheNames) => {
      return Promise.all(
        cacheNames.map((cacheName) => {
          if (cacheName !== CACHE_NAME) {
            return caches.delete(cacheName);
          }
        })
      );
    })
  );
  self.clients.claim();
});

// FETCH - Servir do cache quando offline
self.addEventListener('fetch', (event) => {
  // Ignorar requisições de extensões do Chrome e protocolos não-HTTP
  if (event.request.url.startsWith('chrome-extension://') || 
      !event.request.url.startsWith('http')) {
    return;
  }

  event.respondWith(
    caches.match(event.request).then((response) => {
      if (response) {
        return response;
      }

      return fetch(event.request).then((response) => {
        // Não cachear respostas inválidas
        if (!response || response.status !== 200 || response.type === 'error') {
          return response;
        }

        // Clonar a resposta
        const responseToCache = response.clone();

        // Tentar cachear, mas ignorar erros (ex: chrome-extension)
        caches.open(CACHE_NAME).then((cache) => {
          cache.put(event.request, responseToCache).catch(() => {
            // Silenciosamente ignorar erros de cache
          });
        });

        return response;
      }).catch(() => {
        // Offline - tentar servir do cache
        return caches.match(event.request).then((cachedResponse) => {
          return cachedResponse || new Response('Offline - página não disponível', {
            status: 503,
            statusText: 'Service Unavailable',
            headers: new Headers({
              'Content-Type': 'text/plain'
            })
          });
        });
      });
    })
  );
});

// MESSAGE - Sincronizar dados
self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});

console.log('✅ Service Worker carregado com sucesso!');