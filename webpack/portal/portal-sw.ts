/**
 * Service worker of the installable portal, served at /portal/app/sw.js with
 * the whole portal as its scope.
 *
 * Pages always come from the network. Each signed-in portal page the member
 * opens is also kept on this device for a week and served only when there is
 * no connection, marked so the page says it is the saved copy. Those copies are
 * personal, so they are dropped when the member signs out or the session ends
 * (a page redirects to sign-in), and never kept while an administrator views
 * the portal as someone else. The versioned bundles under /skin/ and the
 * theme's files are kept too, which makes the app open fast.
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

interface EventoDeMensagem extends EventoDeEspera {
  readonly data: unknown;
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
  addEventListener(tipo: "message", ouvinte: (evento: EventoDeMensagem) => void): void;
}

const trabalhador = self as unknown as Trabalhador;
const VERSAO = "sara-portal-4";
const PAGINA_OFFLINE = new URL("app/offline", trabalhador.registration.scope).href;
const ARQUIVOS = `${VERSAO}-arquivos`;
const BASE = `${VERSAO}-base`;
const PAGINAS = `${VERSAO}-paginas`;
const ESCOPO = new URL(trabalhador.registration.scope);
const VALIDADE_DA_COPIA = 7 * 24 * 60 * 60 * 1000;
const LIMITE_DE_PAGINAS = 40;
const SALVO_EM = "X-Sara-Salvo-Em";
const SEM_COPIA = "data-sem-copia-offline";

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
  return (
    url.origin === location.origin &&
    url.search !== "" &&
    (url.pathname.includes("/skin/") || url.pathname.startsWith(`${ESCOPO.pathname}theme/`))
  );
}

function ehTraducao(url: URL): boolean {
  return url.origin === location.origin && url.pathname.includes("/locale/i18n/");
}

/** A page of the signed-in portal. Sign-in, public and app pages are never kept. */
function paginaGuardavel(url: URL): boolean {
  if (url.origin !== location.origin || !url.pathname.startsWith(ESCOPO.pathname)) {
    return false;
  }
  const resto = url.pathname.slice(ESCOPO.pathname.length);
  return !/^(app|login|register|email-confirm|privacidade|carteirinha\/validar|theme)(\/|$)/.test(resto);
}

async function apagarPaginas(): Promise<void> {
  await caches.delete(PAGINAS);
}

async function guardarPagina(endereco: string, resposta: Response): Promise<void> {
  const tipo = resposta.headers.get("Content-Type") ?? "";
  if (resposta.status !== 200 || !tipo.includes("text/html")) {
    return;
  }
  const html = await resposta.text();
  if (html.includes(SEM_COPIA)) {
    return;
  }
  const cabecalhos = new Headers(resposta.headers);
  cabecalhos.set(SALVO_EM, String(Date.now()));
  const cache = await caches.open(PAGINAS);
  await cache.delete(endereco);
  await cache.put(endereco, new Response(html, { status: 200, headers: cabecalhos }));

  const chaves = await cache.keys();
  const agora = Date.now();
  let sobrando = chaves.length;
  for (const chave of chaves) {
    const guardada = await cache.match(chave);
    const salvoEm = Number(guardada?.headers.get(SALVO_EM) ?? 0);
    if (agora - salvoEm > VALIDADE_DA_COPIA || sobrando > LIMITE_DE_PAGINAS) {
      await cache.delete(chave);
      sobrando--;
    }
  }
}

/** The saved copy of a page, marked on <body> so the page says it is not live. */
async function copiaSalva(endereco: string): Promise<Response | undefined> {
  const guardada = await (await caches.open(PAGINAS)).match(endereco);
  const salvoEm = Number(guardada?.headers.get(SALVO_EM) ?? 0);
  if (!guardada || Date.now() - salvoEm > VALIDADE_DA_COPIA) {
    return undefined;
  }
  const html = (await guardada.text()).replace("<body", `<body data-salvo-em="${salvoEm}"`);
  return new Response(html, { status: 200, headers: guardada.headers });
}

async function navegar(evento: EventoDeBusca): Promise<Response> {
  const pedido = evento.request;
  const url = new URL(pedido.url);
  url.hash = "";
  try {
    const resposta = await fetch(pedido);
    if (resposta.redirected && !paginaGuardavel(new URL(resposta.url))) {
      await apagarPaginas();
    } else if (url.pathname.startsWith(`${ESCOPO.pathname}login`)) {
      await apagarPaginas();
    } else if (paginaGuardavel(url)) {
      evento.waitUntil(guardarPagina(url.href, resposta.clone()));
    }
    return resposta;
  } catch {
    return (
      (paginaGuardavel(url) ? await copiaSalva(url.href) : undefined) ??
      (await caches.match(PAGINA_OFFLINE)) ??
      Response.error()
    );
  }
}

trabalhador.addEventListener("fetch", (evento) => {
  const pedido = evento.request;
  if (pedido.method !== "GET") {
    return;
  }
  if (pedido.mode === "navigate") {
    evento.respondWith(navegar(evento));
    return;
  }
  const url = new URL(pedido.url);
  if (ehTraducao(url)) {
    evento.respondWith(
      fetch(pedido)
        .then(async (resposta) => {
          if (resposta.ok) {
            await (await caches.open(ARQUIVOS)).put(pedido, resposta.clone());
          }
          return resposta;
        })
        .catch(async () => (await caches.match(pedido)) ?? Response.error()),
    );
    return;
  }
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

trabalhador.addEventListener("message", (evento) => {
  if ((evento.data as { tipo?: string } | null)?.tipo === "apagar-paginas") {
    evento.waitUntil(apagarPaginas());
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
