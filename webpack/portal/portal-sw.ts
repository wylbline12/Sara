/**
 * Service worker of the installable portal, served at /portal/app/sw.js with
 * the whole portal as its scope.
 *
 * Portal pages carry personal data and are sent `no-store`, so they are never
 * cached here: a page that cannot load shows the offline page instead. Only the
 * versioned bundles under /skin/ are kept, which makes the app open fast.
 */

interface EventoDeEspera extends Event {
  waitUntil(promessa: Promise<unknown>): void;
}

interface EventoDeBusca extends EventoDeEspera {
  readonly request: Request;
  respondWith(resposta: Promise<Response> | Response): void;
}

interface Trabalhador {
  readonly registration: { readonly scope: string };
  readonly clients: { claim(): Promise<void> };
  skipWaiting(): Promise<void>;
  addEventListener(tipo: "install" | "activate", ouvinte: (evento: EventoDeEspera) => void): void;
  addEventListener(tipo: "fetch", ouvinte: (evento: EventoDeBusca) => void): void;
}

const trabalhador = self as unknown as Trabalhador;
const VERSAO = "sara-portal-2";
const PAGINA_OFFLINE = new URL("app/offline", trabalhador.registration.scope).href;
const ARQUIVOS = `${VERSAO}-arquivos`;
const BASE = `${VERSAO}-base`;

/** Keeps the offline page and the stylesheet it links, so it opens with no connection. */
async function guardarPaginaOffline(): Promise<void> {
  const cache = await caches.open(BASE);
  const pagina = await fetch(new Request(PAGINA_OFFLINE, { cache: "reload" }));
  if (!pagina.ok) {
    return;
  }
  const html = await pagina.clone().text();
  await cache.put(PAGINA_OFFLINE, pagina);
  const estilo = /<link rel="stylesheet" href="([^"]+)"/.exec(html)?.[1];
  if (estilo) {
    await cache.add(new URL(estilo.replace(/&amp;/g, "&"), PAGINA_OFFLINE).href);
  }
}

trabalhador.addEventListener("install", (evento) => {
  evento.waitUntil(guardarPaginaOffline().then(() => trabalhador.skipWaiting()));
});

trabalhador.addEventListener("activate", (evento) => {
  evento.waitUntil(
    caches
      .keys()
      .then((nomes) =>
        Promise.all(
          nomes.filter((n) => n.startsWith("sara-portal-") && !n.startsWith(VERSAO)).map((n) => caches.delete(n)),
        ),
      )
      .then(() => trabalhador.clients.claim()),
  );
});

function ehArquivoDoSistema(url: URL): boolean {
  return url.origin === location.origin && url.pathname.includes("/skin/") && url.search !== "";
}

trabalhador.addEventListener("fetch", (evento) => {
  const pedido = evento.request;
  if (pedido.method !== "GET") {
    return;
  }
  if (pedido.mode === "navigate") {
    evento.respondWith(fetch(pedido).catch(async () => (await caches.match(PAGINA_OFFLINE)) ?? Response.error()));
    return;
  }
  const url = new URL(pedido.url);
  if (ehArquivoDoSistema(url)) {
    evento.respondWith(
      caches.open(ARQUIVOS).then(async (cache) => {
        const guardado = (await cache.match(pedido)) ?? (await caches.match(pedido));
        if (guardado) {
          return guardado;
        }
        const resposta = await fetch(pedido);
        if (resposta.ok) {
          cache.put(pedido, resposta.clone());
        }
        return resposta;
      }),
    );
  }
});
