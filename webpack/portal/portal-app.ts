/**
 * The installable portal: registers the service worker that the manifest link
 * points to, and runs the "install the app" card on the home page.
 */
import { iniciarNotificacoes } from "./portal-notificacoes";

interface PedidoDeInstalacao extends Event {
  readonly prompt: () => Promise<void>;
  readonly userChoice: Promise<{ outcome: "accepted" | "dismissed" }>;
}

const ADIADO = "sara-instalar-adiado";
const UM_MES = 30 * 24 * 60 * 60 * 1000;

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

function iniciarCartao(): void {
  const cartao = document.getElementById("portal-instalar");
  if (!cartao || instalado() || adiado()) {
    return;
  }
  const sim = cartao.querySelector<HTMLButtonElement>("[data-instalar-sim]");
  const nao = cartao.querySelector<HTMLButtonElement>("[data-instalar-nao]");
  const passosIphone = cartao.querySelector<HTMLElement>("[data-instalar-ios]");
  let pedido: PedidoDeInstalacao | null = null;

  nao?.addEventListener("click", () => {
    adiar();
    cartao.hidden = true;
  });

  window.addEventListener("beforeinstallprompt", (evento) => {
    evento.preventDefault();
    pedido = evento as PedidoDeInstalacao;
    if (sim) {
      sim.hidden = false;
    }
    cartao.hidden = false;
  });

  sim?.addEventListener("click", async () => {
    if (!pedido) {
      return;
    }
    await pedido.prompt();
    const { outcome } = await pedido.userChoice;
    pedido = null;
    if (outcome === "accepted") {
      cartao.hidden = true;
    }
  });

  window.addEventListener("appinstalled", () => {
    cartao.hidden = true;
  });

  if (ehIphone() && passosIphone) {
    passosIphone.hidden = false;
    cartao.hidden = false;
  }
}

export function iniciarAplicativo(): void {
  registrarTrabalhador();
  iniciarCartao();
  iniciarNotificacoes();
}
