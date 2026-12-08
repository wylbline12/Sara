/**
 * Filtros de pessoas (SARA): montar critérios, ver quem entra, salvar o filtro com um nome e pôr
 * as pessoas no carrinho para os envios.
 */

import { confirmAction } from "../common/confirm-action";
import { notifyError, notifySuccess } from "../common/notify";
import { escapeAttribute, escapeHtml } from "../ministries/components/ui";

const t = (texto: string, opcoes?: Record<string, unknown>): string => i18next.t(texto, opcoes);

interface Criterios {
  idadeMin: number | null;
  idadeMax: number | null;
  genero: number;
  classificacoes: number[];
  ministerio: string;
  grupo: number | null;
  presencaMin: number | null;
  presencaDias: number;
}

interface FiltroSalvo {
  id: number;
  nome: string;
  criterios: Criterios;
  resumo: string;
}

interface Opcao {
  id: number;
  nome: string;
}

interface Opcoes {
  classificacoes: Opcao[];
  grupos: Opcao[];
  ministerios: Opcao[];
  periodos: number[];
}

interface Pessoa {
  id: number;
  nome: string;
  idade: string;
  classificacao: string;
  telefone: string;
  email: string;
  url: string;
}

interface Resultado {
  total: number;
  pessoas: Pessoa[];
  resumo: string;
  limite: number;
}

class ErroDaApi extends Error {}

async function pedir<T>(caminho: string, metodo = "GET", corpo?: unknown): Promise<T> {
  const resposta = await fetch(`${window.CRM?.root ?? ""}/api/pessoas/filtros${caminho}`, {
    method: metodo,
    credentials: "same-origin",
    headers: { Accept: "application/json", "Content-Type": "application/json" },
    body: corpo === undefined ? undefined : JSON.stringify(corpo),
  });
  let dados: unknown = null;
  try {
    dados = await resposta.json();
  } catch {
    dados = null;
  }
  if (!resposta.ok) {
    throw new ErroDaApi(
      (dados as { message?: string } | null)?.message || t("Não foi possível salvar. Tente de novo."),
    );
  }
  return dados as T;
}

const mensagemDe = (erro: unknown): string =>
  erro instanceof Error && erro.message ? erro.message : t("Não foi possível salvar. Tente de novo.");

const el = <T extends HTMLElement>(id: string): T => document.getElementById(id) as T;

function numero(campo: HTMLInputElement): number | null {
  const valor = campo.value.trim();
  return valor === "" ? null : Number.parseInt(valor, 10);
}

class FiltrosDePessoas {
  private filtros: FiltroSalvo[] = [];
  private podeEditar = false;
  private atual: FiltroSalvo | null = null;
  private espera: number | undefined;
  private pedido = 0;

  private readonly form = el<HTMLFormElement>("filtroForm");
  private readonly idadeMin = el<HTMLInputElement>("filtroIdadeMin");
  private readonly idadeMax = el<HTMLInputElement>("filtroIdadeMax");
  private readonly genero = el<HTMLSelectElement>("filtroGenero");
  private readonly ministerio = el<HTMLSelectElement>("filtroMinisterio");
  private readonly grupo = el<HTMLSelectElement>("filtroGrupo");
  private readonly classificacoes = el<HTMLElement>("filtroClassificacoes");
  private readonly presencaMin = el<HTMLInputElement>("filtroPresencaMin");
  private readonly presencaDias = el<HTMLSelectElement>("filtroPresencaDias");
  private readonly nome = el<HTMLInputElement>("filtroNome");
  private readonly salvarComo = el<HTMLButtonElement>("filtroSalvarComo");
  private readonly carrinho = el<HTMLButtonElement>("filtroCarrinho");

  async iniciar(): Promise<void> {
    try {
      const [opcoes] = await Promise.all([pedir<Opcoes>("/opcoes"), this.carregarSalvos()]);
      this.montarOpcoes(opcoes);
    } catch (erro) {
      notifyError(mensagemDe(erro));
      return;
    }
    this.form.addEventListener("input", () => this.aoMudar());
    this.form.addEventListener("change", () => this.aoMudar());
    this.form.addEventListener("submit", (evento) => {
      evento.preventDefault();
      void this.salvar(this.atual?.id ?? null);
    });
    this.salvarComo.addEventListener("click", () => void this.salvar(null));
    this.carrinho.addEventListener("click", () => void this.porNoCarrinho());
    el("filtroNovo").addEventListener("click", () => this.abrir(null));
    el("filtrosSalvos").addEventListener("click", (evento) => this.aoClicarNaLista(evento.target as HTMLElement));
    this.abrir(null);
  }

  private montarOpcoes(opcoes: Opcoes): void {
    const opcao = (valor: string | number, nome: string): string =>
      `<option value="${escapeAttribute(String(valor))}">${escapeHtml(nome)}</option>`;
    this.ministerio.innerHTML = [
      opcao("", t("Qualquer um")),
      opcao("algum", t("Serve em algum ministério")),
      opcao("nenhum", t("Não serve em nenhum")),
      ...opcoes.ministerios.map((m) => opcao(m.id, t("Serve em {{ministerio}}", { ministerio: m.nome }))),
    ].join("");
    this.grupo.innerHTML = [opcao("", t("Qualquer um")), ...opcoes.grupos.map((g) => opcao(g.id, g.nome))].join("");
    this.presencaDias.innerHTML = opcoes.periodos.map((d) => opcao(d, t("{{dias}} dias", { dias: d }))).join("");
    this.classificacoes.innerHTML = opcoes.classificacoes
      .map(
        (c) => `<label class="form-check form-check-inline">
          <input class="form-check-input" type="checkbox" value="${c.id}">
          <span class="form-check-label">${escapeHtml(c.nome)}</span>
        </label>`,
      )
      .join("");
  }

  private async carregarSalvos(): Promise<void> {
    const { filtros, podeEditar } = await pedir<{ filtros: FiltroSalvo[]; podeEditar: boolean }>("");
    this.filtros = filtros;
    this.podeEditar = podeEditar;
    el("filtroSalvarCampos").classList.toggle("d-none", !podeEditar);
    el("filtroSalvar").classList.toggle("d-none", !podeEditar);
    this.desenharSalvos();
  }

  private desenharSalvos(): void {
    const lista = el("filtrosSalvos");
    if (this.filtros.length === 0) {
      lista.innerHTML = `<div class="list-group-item text-body-secondary">${escapeHtml(
        t("Nenhum filtro salvo ainda. Monte um ao lado e dê um nome a ele."),
      )}</div>`;
      return;
    }
    lista.innerHTML = this.filtros
      .map((f) => {
        const ativo = this.atual?.id === f.id;
        const apagar = this.podeEditar
          ? `<button type="button" class="btn btn-sm btn-ghost-danger btn-icon" data-apagar="${f.id}" aria-label="${escapeAttribute(t("Apagar filtro"))}"><i class="fa-solid fa-trash-can"></i></button>`
          : "";
        return `<div class="list-group-item${ativo ? " active" : ""}">
          <div class="d-flex align-items-start gap-2">
            <button type="button" class="btn btn-link d-block text-wrap p-0 text-start text-reset text-decoration-none flex-grow-1" data-abrir="${f.id}"${ativo ? ' aria-current="true"' : ""}>
              <span class="d-block fw-semibold">${escapeHtml(f.nome)}</span>
              <span class="d-block small text-body-secondary">${escapeHtml(f.resumo)}</span>
            </button>
            ${apagar}
          </div>
        </div>`;
      })
      .join("");
  }

  private aoClicarNaLista(alvo: HTMLElement): void {
    const abrir = alvo.closest<HTMLElement>("[data-abrir]");
    if (abrir) {
      this.abrir(this.filtros.find((f) => f.id === Number(abrir.dataset.abrir)) ?? null);
      return;
    }
    const apagar = alvo.closest<HTMLElement>("[data-apagar]");
    if (apagar) {
      const filtro = this.filtros.find((f) => f.id === Number(apagar.dataset.apagar));
      if (filtro) {
        confirmAction(
          t("Apagar filtro"),
          escapeHtml(
            t("O filtro “{{nome}}” deixa de aparecer para toda a equipe. As pessoas não mudam.", { nome: filtro.nome }),
          ),
          () => void this.apagar(filtro),
        );
      }
    }
  }

  private abrir(filtro: FiltroSalvo | null): void {
    this.atual = filtro;
    const c = filtro?.criterios;
    this.idadeMin.value = c?.idadeMin?.toString() ?? "";
    this.idadeMax.value = c?.idadeMax?.toString() ?? "";
    this.genero.value = String(c?.genero ?? 0);
    this.ministerio.value = c?.ministerio ?? "";
    this.grupo.value = c?.grupo?.toString() ?? "";
    this.presencaMin.value = c?.presencaMin?.toString() ?? "";
    this.presencaDias.value = String(c?.presencaDias ?? 90);
    for (const caixa of this.classificacoes.querySelectorAll<HTMLInputElement>("input")) {
      caixa.checked = c?.classificacoes.includes(Number(caixa.value)) ?? false;
    }
    this.nome.value = filtro?.nome ?? "";
    el("filtroTitulo").textContent = filtro ? filtro.nome : t("Novo filtro");
    el("filtroSalvar").textContent = filtro ? t("Salvar alterações") : t("Salvar filtro");
    this.salvarComo.classList.toggle("d-none", !filtro || !this.podeEditar);
    this.desenharSalvos();
    void this.atualizar();
  }

  private criterios(): Criterios {
    return {
      idadeMin: numero(this.idadeMin),
      idadeMax: numero(this.idadeMax),
      genero: Number(this.genero.value),
      classificacoes: [...this.classificacoes.querySelectorAll<HTMLInputElement>("input:checked")].map((c) =>
        Number(c.value),
      ),
      ministerio: this.ministerio.value,
      grupo: this.grupo.value === "" ? null : Number(this.grupo.value),
      presencaMin: numero(this.presencaMin),
      presencaDias: Number(this.presencaDias.value),
    };
  }

  private aoMudar(): void {
    window.clearTimeout(this.espera);
    this.espera = window.setTimeout(() => void this.atualizar(), 300);
  }

  private async atualizar(): Promise<void> {
    const pedido = ++this.pedido;
    try {
      const resultado = await pedir<Resultado>("/previa", "POST", { criterios: this.criterios() });
      if (pedido === this.pedido) {
        this.desenharResultado(resultado);
      }
    } catch (erro) {
      notifyError(mensagemDe(erro));
    }
  }

  private desenharResultado(resultado: Resultado): void {
    el("filtroTotal").textContent =
      resultado.total === 1
        ? t("1 pessoa")
        : t("{{total}} pessoas", { total: resultado.total.toLocaleString("pt-BR") });
    el("filtroResumo").textContent = resultado.resumo;
    this.carrinho.disabled = resultado.total === 0;
    const limite = el("filtroLimite");
    limite.classList.toggle("d-none", resultado.total <= resultado.limite);
    limite.textContent = t("Mostrando as primeiras {{limite}}. O carrinho recebe todas.", { limite: resultado.limite });
    const corpo = el("filtroPessoas");
    if (resultado.pessoas.length === 0) {
      corpo.innerHTML = `<tr><td colspan="5" class="text-body-secondary">${escapeHtml(t("Ninguém entra nesse filtro."))}</td></tr>`;
      return;
    }
    corpo.innerHTML = resultado.pessoas
      .map(
        (p) => `<tr>
          <td><a href="${escapeAttribute(p.url)}">${escapeHtml(p.nome)}</a></td>
          <td class="text-nowrap">${escapeHtml(p.idade)}</td>
          <td>${escapeHtml(p.classificacao)}</td>
          <td class="text-nowrap">${escapeHtml(p.telefone)}</td>
          <td class="text-break">${p.email ? `<a href="mailto:${escapeAttribute(p.email)}">${escapeHtml(p.email)}</a>` : ""}</td>
        </tr>`,
      )
      .join("");
  }

  private async salvar(id: number | null): Promise<void> {
    const nome = this.nome.value.trim();
    if (nome === "") {
      this.nome.focus();
      notifyError(t("Dê um nome ao filtro."));
      return;
    }
    try {
      const { filtro } = await pedir<{ filtro: FiltroSalvo }>(
        id === null ? "" : `/${id}`,
        id === null ? "POST" : "PUT",
        {
          nome,
          criterios: this.criterios(),
        },
      );
      await this.carregarSalvos();
      this.abrir(filtro);
      notifySuccess(t("Filtro salvo."));
    } catch (erro) {
      notifyError(mensagemDe(erro));
    }
  }

  private async apagar(filtro: FiltroSalvo): Promise<void> {
    try {
      await pedir(`/${filtro.id}`, "DELETE");
      await this.carregarSalvos();
      if (this.atual?.id === filtro.id) {
        this.abrir(null);
      }
      notifySuccess(t("Filtro apagado."));
    } catch (erro) {
      notifyError(mensagemDe(erro));
    }
  }

  private async porNoCarrinho(): Promise<void> {
    this.carrinho.disabled = true;
    try {
      const r = await pedir<{ adicionadas: number; jaEstavam: number; noCarrinho: number }>("/carrinho", "POST", {
        criterios: this.criterios(),
      });
      notifySuccess(
        t("{{adicionadas}} pessoas a mais no carrinho ({{total}} no total).", {
          adicionadas: r.adicionadas,
          total: r.noCarrinho,
        }),
      );
      (
        window.CRM as { cartManager?: { refreshCartCount?: () => void } } | undefined
      )?.cartManager?.refreshCartCount?.();
    } catch (erro) {
      notifyError(mensagemDe(erro));
    } finally {
      this.carrinho.disabled = false;
    }
  }
}

function iniciar(): void {
  if (document.getElementById("filtrosPessoas")) {
    void new FiltrosDePessoas().iniciar();
  }
}

if (window.CRM?.onLocalesReady) {
  window.CRM.onLocalesReady(iniciar);
} else {
  document.addEventListener("DOMContentLoaded", iniciar);
}
