/**
 * Assistente com IA (SARA): resumo de pregação, post de blog e legendas. O texto volta para os
 * campos da tela; só "Salvar na pregação" e "Criar rascunho no blog" gravam alguma coisa.
 */

import { copyText } from "../common/copy-to-clipboard";
import { notifyError, notifySuccess } from "../common/notify";
import { escapeAttribute, escapeHtml } from "../ministries/components/ui";
import { carregarPregacao, ErroDoSite, salvarPagina, salvarPregacao } from "../site/site-api";

const t = (texto: string, opcoes?: Record<string, unknown>): string => i18next.t(texto, opcoes);
const raiz = (): string => window.CRM?.root ?? "";

interface ResumoDePregacao {
  resumo: string;
  post: { titulo: string; resumo: string; texto: string };
}

interface Legenda {
  texto: string;
  hashtags: string[];
}

async function pedirAoAssistente<T>(caminho: string, corpo: unknown): Promise<T> {
  const resposta = await fetch(`${raiz()}/api/assistente${caminho}`, {
    method: "POST",
    credentials: "same-origin",
    headers: { Accept: "application/json", "Content-Type": "application/json" },
    body: JSON.stringify(corpo),
  });
  let dados: unknown = null;
  try {
    dados = await resposta.json();
  } catch {
    dados = null;
  }
  if (!resposta.ok) {
    throw new ErroDoSite((dados as { message?: string } | null)?.message ?? "", resposta.status);
  }
  return dados as T;
}

function mensagemDe(erro: unknown): string {
  return erro instanceof ErroDoSite && erro.message
    ? erro.message
    : t("O assistente não conseguiu responder agora. Tente de novo em instantes.");
}

function campo(id: string): HTMLInputElement | HTMLTextAreaElement {
  return document.getElementById(id) as HTMLInputElement | HTMLTextAreaElement;
}

/** Desliga o botão e mostra que o assistente está escrevendo, até a promessa terminar. */
async function escrevendo<T>(botao: HTMLButtonElement, tarefa: () => Promise<T>): Promise<T> {
  const original = botao.innerHTML;
  botao.disabled = true;
  botao.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>${escapeHtml(t("Escrevendo…"))}`;
  try {
    return await tarefa();
  } finally {
    botao.disabled = false;
    botao.innerHTML = original;
  }
}

function sermaoEscolhido(): HTMLOptionElement | null {
  const select = document.getElementById("assistenteSermao") as HTMLSelectElement;
  const opcao = select.selectedOptions[0];
  return opcao && opcao.value !== "" ? opcao : null;
}

function iniciarPregacao(): void {
  const form = document.getElementById("assistentePregacao") as HTMLFormElement;
  const resultado = document.getElementById("assistentePregacaoResultado") as HTMLElement;
  const salvarResumo = document.getElementById("assistenteSalvarResumo") as HTMLButtonElement;
  let resumoDe: string | null = null;

  form.addEventListener("submit", (evento) => {
    evento.preventDefault();
    const opcao = sermaoEscolhido();
    const corpo = {
      anotacoes: campo("assistenteAnotacoes").value,
      titulo: opcao?.dataset.titulo ?? "",
      data: opcao?.dataset.data ?? "",
      pregador: opcao?.dataset.pregador ?? "",
      passagem: opcao?.dataset.passagem ?? "",
      serie: opcao?.dataset.serie ?? "",
    };
    const botao = document.getElementById("assistentePregacaoEscrever") as HTMLButtonElement;
    void escrevendo(botao, () => pedirAoAssistente<ResumoDePregacao>("/pregacao", corpo))
      .then((texto) => {
        campo("assistenteResumo").value = texto.resumo;
        campo("assistentePostTitulo").value = texto.post.titulo;
        campo("assistentePostResumo").value = texto.post.resumo;
        campo("assistentePostTexto").value = texto.post.texto;
        resumoDe = opcao?.value ?? null;
        salvarResumo.disabled = resumoDe === null;
        resultado.classList.remove("d-none");
        resultado.scrollIntoView({ behavior: "smooth", block: "start" });
      })
      .catch((erro) => notifyError(mensagemDe(erro)));
  });

  salvarResumo.addEventListener("click", () => {
    if (resumoDe === null) {
      return;
    }
    const id = Number(resumoDe);
    void escrevendo(salvarResumo, async () => {
      const { pregacao } = await carregarPregacao(id);
      const { id: _id, url: _url, ...dados } = pregacao;
      await salvarPregacao(id, { ...dados, resumo: campo("assistenteResumo").value });
    })
      .then(() => notifySuccess(t("Resumo salvo na pregação.")))
      .catch((erro) => notifyError(mensagemDe(erro)));
  });

  const criarPost = document.getElementById("assistenteCriarPost") as HTMLButtonElement;
  criarPost.addEventListener("click", () => {
    void escrevendo(criarPost, () =>
      salvarPagina(null, {
        tipo: "post",
        titulo: campo("assistentePostTitulo").value,
        resumo: campo("assistentePostResumo").value,
        capa: "",
        slug: "",
        status: "rascunho",
        inicial: false,
        noMenu: false,
        seoTitulo: "",
        seoDescricao: "",
        blocos: [{ tipo: "texto", titulo: "", texto: campo("assistentePostTexto").value }],
      }),
    )
      .then(({ pagina }) => {
        window.location.href = `${raiz()}/v2/site/posts/${pagina.id}`;
      })
      .catch((erro) => notifyError(mensagemDe(erro)));
  });
}

function cartaoDeLegenda(legenda: Legenda, indice: number): string {
  const hashtags = legenda.hashtags.map((h) => `#${h}`).join(" ");
  const completo = hashtags === "" ? legenda.texto : `${legenda.texto}\n\n${hashtags}`;
  return `
    <div class="col-12 col-lg-4">
      <div class="card h-100">
        <div class="card-body">
          <div class="text-body-secondary small mb-2">${escapeHtml(t("Opção {{n}}", { n: indice + 1 }))}</div>
          <div>${escapeHtml(legenda.texto).replace(/\n/g, "<br>")}</div>
          ${hashtags === "" ? "" : `<div class="text-primary mt-2">${escapeHtml(hashtags)}</div>`}
        </div>
        <div class="card-footer">
          <button type="button" class="btn btn-outline-secondary btn-sm" data-assistente-texto="${escapeAttribute(completo)}">
            <i class="fa-regular fa-copy me-1"></i>${escapeHtml(t("Copiar"))}
          </button>
        </div>
      </div>
    </div>`;
}

function iniciarLegendas(): void {
  const form = document.getElementById("assistenteLegendas") as HTMLFormElement;
  const resultado = document.getElementById("assistenteLegendasResultado") as HTMLElement;
  form.addEventListener("submit", (evento) => {
    evento.preventDefault();
    const corpo = {
      assunto: campo("assistenteAssunto").value,
      rede: (document.getElementById("assistenteRede") as HTMLSelectElement).value,
      tom: (document.getElementById("assistenteTom") as HTMLSelectElement).value,
    };
    const botao = document.getElementById("assistenteLegendasEscrever") as HTMLButtonElement;
    void escrevendo(botao, () => pedirAoAssistente<{ opcoes: Legenda[] }>("/legendas", corpo))
      .then(({ opcoes }) => {
        resultado.innerHTML = opcoes.map(cartaoDeLegenda).join("");
      })
      .catch((erro) => notifyError(mensagemDe(erro)));
  });
}

function copiar(texto: string): void {
  void copyText(texto).then((ok) =>
    ok ? notifySuccess(t("Texto copiado.")) : notifyError(t("Não foi possível copiar. Selecione o texto e copie.")),
  );
}

function iniciar(): void {
  if (!document.getElementById("assistente")) {
    return;
  }
  iniciarPregacao();
  iniciarLegendas();
  document.addEventListener("click", (evento) => {
    const alvo = (evento.target as HTMLElement).closest<HTMLElement>(
      "[data-assistente-copiar], [data-assistente-texto]",
    );
    if (!alvo) {
      return;
    }
    const doCampo = alvo.dataset.assistenteCopiar;
    copiar(doCampo ? campo(doCampo).value : (alvo.dataset.assistenteTexto ?? ""));
  });
}

if (window.CRM?.onLocalesReady) {
  window.CRM.onLocalesReady(iniciar);
} else {
  document.addEventListener("DOMContentLoaded", iniciar);
}
