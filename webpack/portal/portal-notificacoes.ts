/**
 * Notificações no celular: o convite do início e a seção de Aparelhos
 * (partials/notificacoes.html.twig). Os textos vêm prontos do Twig em data-texto-*.
 */
import { postPortalJSON } from "./portal-forms";
import { portalToast } from "./portal-toast";

const ADIADO = "sara-notificacoes-adiado";
const DUAS_SEMANAS = 14 * 24 * 60 * 60 * 1000;

type Situacao = "sem-suporte" | "iphone" | "bloqueadas" | "ligadas" | "desligadas";

function bytesDaChave(chave: string): Uint8Array<ArrayBuffer> {
  const base64 = (chave + "=".repeat((4 - (chave.length % 4)) % 4)).replace(/-/g, "+").replace(/_/g, "/");
  const binario = atob(base64);
  const bytes = new Uint8Array(new ArrayBuffer(binario.length));
  for (let i = 0; i < binario.length; i++) {
    bytes[i] = binario.charCodeAt(i);
  }
  return bytes;
}

function instalado(): boolean {
  return (
    window.matchMedia("(display-mode: standalone)").matches ||
    (navigator as Navigator & { standalone?: boolean }).standalone === true
  );
}

function ehIos(): boolean {
  return (
    /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === "MacIntel" && navigator.maxTouchPoints > 1)
  );
}

function suportado(): boolean {
  return window.isSecureContext && "serviceWorker" in navigator && "PushManager" in window && "Notification" in window;
}

async function inscricaoAtual(): Promise<PushSubscription | null> {
  const registro = await navigator.serviceWorker.ready;
  return registro.pushManager.getSubscription();
}

async function situacao(): Promise<Situacao> {
  if (ehIos() && !instalado()) {
    return "iphone";
  }
  if (!suportado()) {
    return "sem-suporte";
  }
  if (Notification.permission === "denied") {
    return "bloqueadas";
  }
  return (await inscricaoAtual()) ? "ligadas" : "desligadas";
}

function adiado(): boolean {
  try {
    return Date.now() - Number(localStorage.getItem(ADIADO) ?? 0) < DUAS_SEMANAS;
  } catch {
    return false;
  }
}

function csrf(secao: HTMLElement): string {
  return secao.querySelector<HTMLInputElement>('input[name="csrf_token"]')?.value ?? "";
}

class Notificacoes {
  private readonly ligar: HTMLButtonElement | null;
  private readonly desligar: HTMLButtonElement | null;
  private readonly teste: HTMLButtonElement | null;
  private readonly estado: HTMLElement | null;
  private readonly textoInicial: string;

  constructor(private readonly secao: HTMLElement) {
    this.ligar = secao.querySelector("[data-notificacoes-ligar]");
    this.desligar = secao.querySelector("[data-notificacoes-desligar]");
    this.teste = secao.querySelector("[data-notificacoes-teste]");
    this.estado = secao.querySelector("[data-notificacoes-estado]");
    this.textoInicial = this.estado?.textContent?.trim() ?? "";
    this.ligar?.addEventListener("click", () => this.aoLigar());
    this.desligar?.addEventListener("click", () => this.aoDesligar());
    this.teste?.addEventListener("click", () => this.aoTestar());
    secao.querySelector("[data-notificacoes-adiar]")?.addEventListener("click", () => {
      try {
        localStorage.setItem(ADIADO, String(Date.now()));
      } catch {
        // Private mode: the card comes back next time.
      }
      secao.hidden = true;
    });
  }

  private get convite(): boolean {
    return this.secao.dataset.notificacoes === "convite";
  }

  private texto(nome: string): string {
    return this.secao.getAttribute(`data-texto-${nome}`) ?? "";
  }

  async mostrar(): Promise<void> {
    const agora = await situacao();
    if (this.convite) {
      this.secao.hidden = agora !== "desligadas" || adiado();
    }
    const mensagens: Record<Situacao, string> = {
      "sem-suporte": this.texto("sem-suporte"),
      iphone: this.texto("iphone"),
      bloqueadas: this.texto("bloqueadas"),
      ligadas: this.texto("ligadas"),
      desligadas: this.textoInicial,
    };
    if (this.estado) {
      this.estado.textContent = mensagens[agora];
    }
    if (this.ligar) this.ligar.hidden = agora !== "desligadas";
    if (this.desligar) this.desligar.hidden = agora !== "ligadas";
    if (this.teste) this.teste.hidden = agora !== "ligadas";
  }

  /** The server may have forgotten this device (expired, other account): tell it again. */
  async reafirmar(): Promise<void> {
    if ((await situacao()) !== "ligadas") {
      return;
    }
    const inscricao = await inscricaoAtual();
    if (inscricao) {
      await postPortalJSON(
        this.secao.dataset.ligar ?? "",
        inscricao.toJSON() as Record<string, unknown>,
        csrf(this.secao),
      ).catch(() => undefined);
    }
  }

  private async aoLigar(): Promise<void> {
    if (!this.ligar) return;
    this.ligar.disabled = true;
    try {
      const permissao = await Notification.requestPermission();
      if (permissao !== "granted") {
        await this.mostrar();
        return;
      }
      const registro = await navigator.serviceWorker.ready;
      const inscricao =
        (await registro.pushManager.getSubscription()) ??
        (await registro.pushManager.subscribe({
          userVisibleOnly: true,
          applicationServerKey: bytesDaChave(this.secao.dataset.chave ?? ""),
        }));
      const resposta = await postPortalJSON(
        this.secao.dataset.ligar ?? "",
        inscricao.toJSON() as Record<string, unknown>,
        csrf(this.secao),
      );
      if (!resposta.ok) {
        await inscricao.unsubscribe();
        portalToast(resposta.data.message || this.texto("erro"), "danger");
      } else {
        portalToast(this.texto("ligou"), "success");
        if (this.convite) {
          this.secao.hidden = true;
        }
      }
    } catch {
      portalToast(this.texto("erro"), "danger");
    } finally {
      this.ligar.disabled = false;
      await this.mostrar();
    }
  }

  private async aoDesligar(): Promise<void> {
    const inscricao = await inscricaoAtual();
    if (inscricao) {
      await postPortalJSON(this.secao.dataset.desligar ?? "", { endpoint: inscricao.endpoint }, csrf(this.secao)).catch(
        () => undefined,
      );
      await inscricao.unsubscribe();
    }
    portalToast(this.texto("desligou"), "info");
    await this.mostrar();
  }

  private async aoTestar(): Promise<void> {
    if (!this.teste) return;
    this.teste.disabled = true;
    const resposta = await postPortalJSON(this.secao.dataset.teste ?? "", {}, csrf(this.secao));
    this.teste.disabled = false;
    portalToast(
      resposta.ok ? this.texto("teste") : resposta.data.message || this.texto("erro"),
      resposta.ok ? "success" : "danger",
    );
  }
}

export function iniciarNotificacoes(): void {
  const secoes = document.querySelectorAll<HTMLElement>("[data-notificacoes]");
  secoes.forEach((secao, i) => {
    const notificacoes = new Notificacoes(secao);
    notificacoes.mostrar().catch(() => undefined);
    if (i === 0) {
      notificacoes.reafirmar().catch(() => undefined);
    }
  });
}
