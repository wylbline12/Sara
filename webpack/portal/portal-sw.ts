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

interface EventoDePush extends EventoDeEspera {
  readonly data: { json(): unknown } | null;
}

interface Aviso {
  readonly data?: { url?: string };
  close(): void;
}

interface EventoDeClique extends EventoDeEspera {
  readonly notification: Aviso;
}

interface Janela {
  readonly url: string;
  focus(): Promise<unknown>;
  navigate(url: string): Promise<unknown>;
}

interface Trabalhador {
  readonly registration: {
    readonly scope: string;
    showNotification(titulo: string, opcoes: Record<string, unknown>): Promise<void>;
  };
  readonly clients: {
    claim(): Promise<void>;
    matchAll(opcoes: { type: "window"; includeUncontrolled: boolean }): Promise<Janela[]>;
    openWindow(url: string): Promise<unknown>;
  };
  skipWaiting(): Promise<void>;
  addEventListener(tipo: "install" | "activate", ouvinte: (evento: EventoDeEspera) => void): void;
  addEventListener(tipo: "fetch", ouvinte: (evento: EventoDeBusca) => void): void;
  addEventListener(tipo: "push", ouvinte: (evento: EventoDePush) => void): void;
  addEventListener(tipo: "notificationclick", ouvinte: (evento: EventoDeClique) => void): void;
}

const trabalhador = self as unknown as Trabalhador;
const VERSAO = "sara-portal-3";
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

interface Mensagem {
  titulo?: string;
  corpo?: string;
  url?: string;
  marca?: string;
}

trabalhador.addEventListener("push", (evento) => {
  let mensagem: Mensagem = {};
  try {
    mensagem = (evento.data?.json() as Mensagem) ?? {};
  } catch {
    // A message the worker cannot read still shows, with the portal's name.
  }
  const escopo = trabalhador.registration.scope;
  evento.waitUntil(
    trabalhador.registration.showNotification(mensagem.titulo || "Portal", {
      body: mensagem.corpo ?? "",
      icon: new URL("app/icone-192.png", escopo).href,
      badge: new URL("app/icone-192-mascara.png", escopo).href,
      tag: mensagem.marca || undefined,
      data: { url: mensagem.url || escopo },
      lang: "pt-BR",
    }),
  );
});

trabalhador.addEventListener("notificationclick", (evento) => {
  evento.notification.close();
  const escopo = trabalhador.registration.scope;
  const destino = new URL(evento.notification.data?.url ?? escopo, escopo);
  if (destino.origin !== location.origin) {
    return;
  }
  evento.waitUntil(
    trabalhador.clients.matchAll({ type: "window", includeUncontrolled: true }).then(async (janelas) => {
      const aberta = janelas.find((j) => new URL(j.url).pathname.startsWith(new URL(escopo).pathname));
      if (aberta) {
        await aberta.navigate(destino.href);
        await aberta.focus();
        return;
      }
      await trabalhador.clients.openWindow(destino.href);
    }),
  );
});
