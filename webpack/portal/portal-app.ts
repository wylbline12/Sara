/**
 * The installable portal: registers the service worker that the manifest link
 * points to, offers to install the app (the card on the home page and the item
 * in the account menu), says when a page is the copy saved for offline use, and
 * drops those copies when the member signs out.
 */
import { iniciarNotificacoes } from "./portal-notificacoes";

interface PedidoDeInstalacao extends Event {
  readonly prompt: () => Promise<void>;
  readonly userChoice: Promise<{ outcome: "accepted" | "dismissed" }>;
}

const ADIADO = "sara-instalar-adiado";
const UM_MES = 30 * 24 * 60 * 60 * 1000;
const ANCORA_DO_CARTAO = "#portal-instalar";

function instalado(): boolean {
  return (
    window.matchMedia("(display-mode: standalone)").matches ||
    (navigator as Navigator & { standalone?: boolean }).standalone === true
  );
}

function adiado(): boolean {
  try {
    return Date.now() - Number(localStorage.getItem(ADIADO) ?? 0) < UM_MES;
  } catch {
    return false;
  }
}

function adiar(): void {
  try {
    localStorage.setItem(ADIADO, String(Date.now()));
  } catch {
    // Private mode: the card comes back next time, which is harmless.
  }
}

function ehIphone(): boolean {
  const ua = navigator.userAgent;
  const ios = /iPhone|iPad|iPod/.test(ua) || (navigator.platform === "MacIntel" && navigator.maxTouchPoints > 1);
  return ios && /Safari/.test(ua) && !/CriOS|FxiOS|EdgiOS/.test(ua);
}

function registrarTrabalhador(): void {
  const link = document.querySelector<HTMLLinkElement>('link[rel="manifest"][data-sw]');
  if (!link || !("serviceWorker" in navigator) || !window.isSecureContext) {
    return;
  }
  const { sw, escopo } = link.dataset;
  if (!sw || !escopo) {
    return;
  }
  navigator.serviceWorker.register(sw, { scope: escopo }).catch(() => {
    // Without the worker the portal still works; it just is not installable.
  });
}

function iniciarInstalacao(): void {
  const cartao = document.getElementById("portal-instalar");
  const itemDoMenu = document.getElementById("portalAccountInstalar") as HTMLButtonElement | null;
  if (instalado()) {
    return;
  }
  const sim = cartao?.querySelector<HTMLButtonElement>("[data-instalar-sim]");
  const nao = cartao?.querySelector<HTMLButtonElement>("[data-instalar-nao]");
  const passosIphone = cartao?.querySelector<HTMLElement>("[data-instalar-ios]");
  const pedidoPeloMenu = window.location.hash === ANCORA_DO_CARTAO;
  const mostrarCartao = (): boolean => cartao !== null && (pedidoPeloMenu || !adiado());
  let pedido: PedidoDeInstalacao | null = null;

  const esconderTudo = (): void => {
    if (cartao) {
      cartao.hidden = true;
    }
    if (itemDoMenu) {
      itemDoMenu.hidden = true;
    }
  };

  const instalar = async (): Promise<void> => {
    if (!pedido) {
      return;
    }
    await pedido.prompt();
    const { outcome } = await pedido.userChoice;
    pedido = null;
    if (outcome === "accepted") {
      esconderTudo();
    }
  };

  nao?.addEventListener("click", () => {
    adiar();
    if (cartao) {
      cartao.hidden = true;
    }
  });

  window.addEventListener("beforeinstallprompt", (evento) => {
    evento.preventDefault();
    pedido = evento as PedidoDeInstalacao;
    if (sim) {
      sim.hidden = false;
    }
    if (cartao && mostrarCartao()) {
      cartao.hidden = false;
    }
    if (itemDoMenu) {
      itemDoMenu.hidden = false;
    }
  });

  sim?.addEventListener("click", () => {
    void instalar();
  });

  itemDoMenu?.addEventListener("click", () => {
    if (pedido) {
      void instalar();
      return;
    }
    // Safari on the iPhone has no install prompt: the home card shows the steps.
    if (cartao) {
      cartao.hidden = false;
      cartao.scrollIntoView({ behavior: "smooth", block: "center" });
      return;
    }
    window.location.href = `${itemDoMenu.dataset.inicio ?? "/"}${ANCORA_DO_CARTAO}`;
  });

  window.addEventListener("appinstalled", esconderTudo);

  if (ehIphone()) {
    if (itemDoMenu) {
      itemDoMenu.hidden = false;
    }
    if (cartao && passosIphone && mostrarCartao()) {
      passosIphone.hidden = false;
      cartao.hidden = false;
      if (pedidoPeloMenu) {
        cartao.scrollIntoView({ block: "center" });
      }
    }
  }
}

/** The page is the copy the service worker saved on this device: say so, and since when. */
function iniciarAvisoOffline(): void {
  const salvoEm = Number(document.body.dataset.salvoEm ?? 0);
  const aviso = document.getElementById("portal-aviso-offline");
  const texto = aviso?.querySelector<HTMLElement>("[data-aviso-texto]");
  const atualizar = aviso?.querySelector<HTMLButtonElement>("[data-aviso-atualizar]");
  if (!salvoEm || !aviso || !texto) {
    return;
  }
  const quando = new Date(salvoEm).toLocaleString(document.documentElement.lang || undefined, {
    dateStyle: "short",
    timeStyle: "short",
  });
  texto.textContent = (aviso.dataset.texto ?? "").replace("%s", quando);
  aviso.hidden = false;

  const voltou = (): void => {
    texto.textContent = aviso.dataset.textoVoltou ?? "";
    if (atualizar) {
      atualizar.hidden = false;
    }
  };
  if (atualizar && navigator.onLine) {
    // Connected, but the portal did not answer: offer to try again right away.
    atualizar.hidden = false;
  }
  window.addEventListener("online", voltou);
  atualizar?.addEventListener("click", () => window.location.reload());
}

async function apagarCopiasOffline(): Promise<void> {
  if (!("caches" in window)) {
    return;
  }
  const nomes = await caches.keys();
  await Promise.all(
    nomes.filter((n) => n.startsWith("sara-portal-") && n.endsWith("-paginas")).map((n) => caches.delete(n)),
  );
}

/** Signing out drops the pages saved for offline use before leaving the portal. */
function iniciarSaida(): void {
  const sair = document.getElementById("portalAccountSignOut") as HTMLAnchorElement | null;
  if (!sair || !("caches" in window)) {
    return;
  }
  sair.addEventListener("click", (evento) => {
    evento.preventDefault();
    const destino = sair.href;
    const limite = new Promise<void>((resolver) => setTimeout(resolver, 1500));
    void Promise.race([apagarCopiasOffline().catch(() => undefined), limite]).then(() => {
      window.location.href = destino;
    });
  });
}

export function iniciarAplicativo(): void {
  registrarTrabalhador();
  iniciarInstalacao();
  iniciarAvisoOffline();
  iniciarSaida();
  iniciarNotificacoes();
}
