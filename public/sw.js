/* Service worker mínimo: guarda el armazón y las páginas visitadas.
   Sin conexión muestra /offline.html. No envía formularios pendientes: eso
   queda para una fase posterior (registro sin señal). */
const CACHE = 'ganaderia-v1';
const ARMAZON = ['/offline.html', '/assets/images/bobinonet.png'];

self.addEventListener('install', (evento) => {
    evento.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(ARMAZON)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (evento) => {
    evento.waitUntil(
        caches.keys().then((claves) => Promise.all(
            claves.filter((clave) => clave !== CACHE).map((clave) => caches.delete(clave))
        )).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (evento) => {
    const peticion = evento.request;

    if (peticion.method !== 'GET' || new URL(peticion.url).origin !== location.origin) {
        return;
    }

    evento.respondWith(
        fetch(peticion)
            .then((respuesta) => {
                const copia = respuesta.clone();
                caches.open(CACHE).then((cache) => cache.put(peticion, copia));
                return respuesta;
            })
            .catch(() => caches.match(peticion).then((guardada) => guardada || caches.match('/offline.html')))
    );
});