/**
 * Painel de início (SARA): o usuário reordena os cartões arrastando (ou pelas setas, no teclado e
 * no celular), esconde os que não quer e mostra de volta. A ordem fica salva para cada papel.
 */

import "./painel.css";
import { confirmAction } from "../common/confirm-action";
import { notifyError } from "../common/notify";
import { escapeAttribute, escapeHtml } from "../ministries/components/ui";

const t = (texto: string, opcoes?: Record<string, unknown>): string => i18next.t(texto, opcoes);

const CHAVE_EDITANDO = "sara-painel-editando";

class Painel {
  private readonly grade: HTMLElement;
  private readonly papel: string;
  private readonly ajuda: HTMLElement | null;
  private readonly ocultos: HTMLElement | null;
  private readonly botao: HTMLButtonElement | null;
  private readonly restaurar: HTMLButtonElement | null;
  private editando = false;
  private arrastado: HTMLElement | null = null;
  private espera: number | undefined;

  constructor(grade: HTMLElement) {
    this.grade = grade;
    this.papel = grade.dataset.papel ?? "pastor";
    this.ajuda = document.getElementById("painelAjuda");
    this.ocultos = document.getElementById("painelOcultos");
    this.botao = document.getElementById("painelPersonalizar") as HTMLButtonElement | null;
    this.restaurar = document.getElementById("painelRestaurar") as HTMLButtonElement | null;
  }

  iniciar(): void {
    this.botao?.addEventListener("click", () => this.alternar(!this.editando));
    this.restaurar?.addEventListener("click", () => this.restaurarPadrao());
    this.ocultos?.addEventListener("click", (evento) => {
      const botao = (evento.target as HTMLElement).closest<HTMLButtonElement>("[data-mostrar]");
      if (botao) {
        this.mostrar(botao.dataset.mostrar ?? "");
      }
    });
    this.grade.addEventListener("click", (evento) => this.aoClicar(evento));
    this.ligarArraste();

    if (sessionStorage.getItem(CHAVE_EDITANDO) === this.papel) {
      sessionStorage.removeItem(CHAVE_EDITANDO);
      this.alternar(true);
    }
  }

  private cartoes(): HTMLElement[] {
    return Array.from(this.grade.querySelectorAll<HTMLElement>(".sara-painel-cartao"));
  }

  private codigosOcultos(): string[] {
    return Array.from(this.ocultos?.querySelectorAll<HTMLElement>("[data-mostrar]") ?? []).map(
      (b) => b.dataset.mostrar ?? "",
    );
  }

  private alternar(editando: boolean): void {
    this.editando = editando;
    this.grade.classList.toggle("sara-painel-editando", editando);
    if (this.ajuda) {
      this.ajuda.hidden = !editando;
    }
    for (const cartao of this.cartoes()) {
      cartao.draggable = editando;
      const controles = cartao.querySelector<HTMLElement>(".sara-painel-controles");
      if (controles) {
        controles.hidden = !editando;
      }
    }
    if (this.botao) {
      this.botao.setAttribute("aria-pressed", String(editando));
      this.botao.classList.toggle("btn-primary", editando);
      const rotulo = this.botao.querySelector("[data-rotulo]");
      if (rotulo) {
        rotulo.textContent = editando ? t("Concluir") : t("Personalizar");
      }
    }
  }

  private aoClicar(evento: MouseEvent): void {
    const alvo = evento.target as HTMLElement;
    const cartao = alvo.closest<HTMLElement>(".sara-painel-cartao");
    if (!this.editando || !cartao) {
      return;
    }
    const mover = alvo.closest<HTMLElement>("[data-mover]");
    if (mover) {
      evento.preventDefault();
      this.mover(cartao, Number(mover.dataset.mover), mover);
      return;
    }
    if (alvo.closest("[data-ocultar]")) {
      evento.preventDefault();
      this.ocultar(cartao);
      return;
    }
    if (alvo.closest("a")) {
      evento.preventDefault();
    }
  }

  private mover(cartao: HTMLElement, passo: number, botao: HTMLElement): void {
    const lista = this.cartoes();
    const destino = lista.indexOf(cartao) + passo;
    if (destino < 0 || destino >= lista.length) {
      return;
    }
    const vizinho = lista[destino];
    if (passo < 0) {
      vizinho.before(cartao);
    } else {
      vizinho.after(cartao);
    }
    botao.focus();
    this.salvarDepois();
  }

  private ocultar(cartao: HTMLElement): void {
    const codigo = cartao.dataset.codigo ?? "";
    const titulo = cartao.dataset.titulo ?? codigo;
    const proximo = cartao.nextElementSibling ?? cartao.previousElementSibling;
    cartao.remove();
    this.ocultos?.insertAdjacentHTML(
      "beforeend",
      `<button type="button" class="btn btn-sm" data-mostrar="${escapeAttribute(codigo)}"><i class="fa-solid fa-eye me-1"></i>${escapeHtml(titulo)}</button>`,
    );
    (proximo?.querySelector<HTMLElement>("[data-ocultar]") ?? this.botao)?.focus();
    void this.salvar();
  }

  private async mostrar(codigo: string): Promise<void> {
    const ordem = [...this.cartoes().map((c) => c.dataset.codigo ?? ""), codigo];
    const ocultos = this.codigosOcultos().filter((c) => c !== codigo);
    if (await this.salvar(ordem, ocultos)) {
      sessionStorage.setItem(CHAVE_EDITANDO, this.papel);
      window.location.reload();
    }
  }

  private restaurarPadrao(): void {
    confirmAction(
      t("Restaurar o painel padrão?"),
      t("A ordem volta a ser a original e os cartões ocultos aparecem de novo."),
      async () => {
        if (await this.pedir("DELETE")) {
          window.location.reload();
        }
      },
      { tone: "primary", confirmLabel: t("Restaurar"), cancelLabel: t("Cancelar") },
    );
  }

  private salvarDepois(): void {
    window.clearTimeout(this.espera);
    this.espera = window.setTimeout(() => void this.salvar(), 400);
  }

  private async salvar(ordem?: string[], ocultos?: string[]): Promise<boolean> {
    window.clearTimeout(this.espera);
    const corpo = {
      ordem: ordem ?? this.cartoes().map((c) => c.dataset.codigo ?? ""),
      ocultos: ocultos ?? this.codigosOcultos(),
    };
    const salvou = await this.pedir("PUT", corpo);
    if (salvou && this.restaurar) {
      this.restaurar.hidden = false;
    }
    return salvou;
  }

  private async pedir(metodo: "PUT" | "DELETE", corpo?: unknown): Promise<boolean> {
    try {
      const resposta = await fetch(`${window.CRM?.root ?? ""}/api/painel/${encodeURIComponent(this.papel)}/layout`, {
        method: metodo,
        credentials: "same-origin",
        headers: { Accept: "application/json", "Content-Type": "application/json" },
        body: corpo === undefined ? undefined : JSON.stringify(corpo),
      });
      if (!resposta.ok) {
        throw new Error(String(resposta.status));
      }
      return true;
    } catch {
      notifyError(t("Não foi possível salvar o painel. Tente de novo."));
      return false;
    }
  }

  private ligarArraste(): void {
    this.grade.addEventListener("dragstart", (evento) => {
      const cartao = (evento.target as HTMLElement).closest<HTMLElement>(".sara-painel-cartao");
      if (!this.editando || !cartao || !evento.dataTransfer) {
        return;
      }
      this.arrastado = cartao;
      evento.dataTransfer.effectAllowed = "move";
      evento.dataTransfer.setData("text/plain", cartao.dataset.codigo ?? "");
      window.requestAnimationFrame(() => cartao.classList.add("sara-arrastando"));
    });
    this.grade.addEventListener("dragover", (evento) => {
      const arrastado = this.arrastado;
      if (!arrastado) {
        return;
      }
      evento.preventDefault();
      const alvo = (evento.target as HTMLElement).closest<HTMLElement>(".sara-painel-cartao");
      if (!alvo || alvo === arrastado) {
        return;
      }
      const caixa = alvo.getBoundingClientRect();
      const mesmaLinha =
        evento.clientY > caixa.top + caixa.height * 0.25 && evento.clientY < caixa.bottom - caixa.height * 0.25;
      const antes = mesmaLinha
        ? evento.clientX < caixa.left + caixa.width / 2
        : evento.clientY < caixa.top + caixa.height / 2;
      if (antes) {
        alvo.before(arrastado);
      } else {
        alvo.after(arrastado);
      }
    });
    this.grade.addEventListener("drop", (evento) => {
      if (this.arrastado) {
        evento.preventDefault();
      }
    });
    this.grade.addEventListener("dragend", () => {
      if (!this.arrastado) {
        return;
      }
      this.arrastado.classList.remove("sara-arrastando");
      this.arrastado = null;
      void this.salvar();
    });
  }
}

function iniciar(): void {
  const grade = document.getElementById("painelCartoes");
  if (grade) {
    new Painel(grade).iniciar();
  }
}

if (typeof window.CRM?.onLocalesReady === "function") {
  window.CRM.onLocalesReady(iniciar);
} else {
  document.addEventListener("DOMContentLoaded", iniciar);
}
