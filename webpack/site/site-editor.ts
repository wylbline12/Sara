/**
 * Editor do site público (SARA): a página com a configuração do site e a lista de páginas, e o
 * editor de uma página por blocos com pré-visualização ao lado. Nada é gravado sem "Salvar
 * rascunho" ou "Publicar"; a pré-visualização monta a página com o que está no formulário.
 */

import { notifyError, notifySuccess } from "../common/notify";
import { escapeAttribute, escapeHtml } from "../ministries/components/ui";
import { EditorDePagina } from "./editor-de-pagina";
import { EditorDeAparencia } from "./site-aparencia";
import { ErroDoSite, listarPosts, type PaginaResumo, resumoDoSite, salvarSite } from "./site-api";
import { ListaDeMensagens } from "./site-mensagens";
import { EditorDeMenu } from "./site-menu";
import { EditorDePregacao, iniciarPregacoes } from "./site-pregacoes";

const t = (texto: string, opcoes?: Record<string, unknown>): string => i18next.t(texto, opcoes);
const raiz = (): string => window.CRM?.root ?? "";

function mensagemDe(erro: unknown): string {
  return erro instanceof ErroDoSite && erro.message ? erro.message : t("Não foi possível salvar. Tente de novo.");
}

function campoDeTexto(id: string): HTMLInputElement | HTMLTextAreaElement {
  return document.getElementById(id) as HTMLInputElement | HTMLTextAreaElement;
}

function marcado(id: string): HTMLInputElement {
  return document.getElementById(id) as HTMLInputElement;
}

// ---------- Página "Site da igreja" ----------

function linhaDaPagina(p: PaginaResumo): string {
  const status =
    p.status === "publicada"
      ? `<span class="badge bg-success-lt">${escapeHtml(t("Publicada"))}</span>`
      : `<span class="badge bg-secondary-lt">${escapeHtml(t("Rascunho"))}</span>`;
  const inicial = p.inicial ? `<span class="badge bg-primary-lt">${escapeHtml(t("Inicial"))}</span>` : "";
  return `
    <a class="list-group-item list-group-item-action d-flex align-items-center gap-2" href="${escapeAttribute(`${raiz()}/v2/site/paginas/${p.id}`)}">
      <span class="flex-grow-1 text-truncate">
        <span class="d-block fw-medium text-truncate">${escapeHtml(p.titulo)}</span>
        <span class="d-block text-body-secondary small text-truncate">${escapeHtml(p.inicial ? "/" : `/${p.slug}`)}</span>
      </span>
      ${inicial}${status}
    </a>`;
}

async function iniciarSite(): Promise<void> {
  const lista = document.getElementById("sitePaginasLista");
  const form = document.getElementById("siteConfig") as HTMLFormElement | null;
  if (!lista || !form) {
    return;
  }
  const menu = new EditorDeMenu();
  const preencher = (resumo: Awaited<ReturnType<typeof resumoDoSite>>): void => {
    campoDeTexto("siteTitulo").value = resumo.site.titulo;
    campoDeTexto("siteDescricao").value = resumo.site.descricao;
    campoDeTexto("siteDominio").value = resumo.site.dominio;
    campoDeTexto("siteAoVivo").value = resumo.site.aoVivo;
    marcado("sitePublicado").checked = resumo.site.publicado;
    for (const campo of form.querySelectorAll<HTMLInputElement>("[data-rede]")) {
      campo.value = resumo.site.redes[campo.dataset.rede ?? ""] ?? "";
    }
    menu.carregar(resumo);
    const inicial = resumo.paginas.find((p) => p.inicial);
    const cartao = document.getElementById("siteInicial");
    const editar = document.getElementById("siteInicialEditar") as HTMLAnchorElement | null;
    const explicacao = document.getElementById("siteInicialTexto");
    if (cartao && editar && explicacao) {
      cartao.classList.remove("d-none");
      editar.href = inicial
        ? `${raiz()}/v2/site/paginas/${inicial.id}`
        : `${raiz()}/v2/site/paginas/nova?modelo=inicio`;
      explicacao.textContent = inicial
        ? inicial.status === "publicada"
          ? t("Arraste os blocos, troque textos e fotos e publique.")
          : t(
              "A página inicial está em rascunho. Enquanto não for publicada, o site mostra a página montada com os dados do sistema.",
            )
        : t(
            "O site mostra uma página montada com os dados do sistema. Edite para mudar qualquer texto, foto ou seção, arrastar os blocos e publicar.",
          );
    }
    lista.innerHTML =
      resumo.paginas.length === 0
        ? `<div class="list-group-item text-body-secondary">${escapeHtml(t("Nenhuma página ainda. Comece pela página inicial."))}</div>`
        : resumo.paginas.map(linhaDaPagina).join("");
  };
  try {
    preencher(await resumoDoSite());
  } catch (erro) {
    lista.innerHTML = `<div class="list-group-item text-danger">${escapeHtml(mensagemDe(erro))}</div>`;
    return;
  }
  form.addEventListener("submit", async (evento) => {
    evento.preventDefault();
    const botao = document.getElementById("siteSalvar") as HTMLButtonElement;
    botao.disabled = true;
    try {
      preencher(
        await salvarSite({
          titulo: campoDeTexto("siteTitulo").value,
          descricao: campoDeTexto("siteDescricao").value,
          dominio: campoDeTexto("siteDominio").value,
          aoVivo: campoDeTexto("siteAoVivo").value,
          publicado: marcado("sitePublicado").checked,
          redes: Object.fromEntries(
            [...form.querySelectorAll<HTMLInputElement>("[data-rede]")].map((c) => [c.dataset.rede ?? "", c.value]),
          ),
        }),
      );
      notifySuccess(t("Configuração do site salva."));
    } catch (erro) {
      notifyError(mensagemDe(erro));
    } finally {
      botao.disabled = false;
    }
  });
}

// ---------- Blog ----------

async function iniciarBlog(): Promise<void> {
  const lista = document.getElementById("siteBlogLista") as HTMLElement;
  try {
    const { posts, site } = await listarPosts();
    if (!site.existe) {
      lista.innerHTML = `<div class="list-group-item">${escapeHtml(t("Salve a configuração do site antes de escrever posts."))} <a href="${escapeAttribute(`${raiz()}/v2/site`)}">${escapeHtml(t("Ir para o site da igreja"))}</a></div>`;
      return;
    }
    lista.innerHTML =
      posts.length === 0
        ? `<div class="list-group-item text-body-secondary">${escapeHtml(t('Nenhum post ainda. Use "Novo post" para escrever o primeiro.'))}</div>`
        : posts
            .map((p) => {
              const status =
                p.status === "publicada"
                  ? `<span class="badge bg-success-lt">${escapeHtml(t("Publicado"))}</span>`
                  : `<span class="badge bg-secondary-lt">${escapeHtml(t("Rascunho"))}</span>`;
              const data = p.publicadoEm
                ? new Date(`${p.publicadoEm}T12:00:00`).toLocaleDateString("pt-BR", {
                    day: "numeric",
                    month: "short",
                    year: "numeric",
                  })
                : t("Não publicado");
              return `
                <a class="list-group-item list-group-item-action d-flex align-items-center gap-3" href="${escapeAttribute(`${raiz()}/v2/site/posts/${p.id}`)}">
                  ${p.capa ? `<img src="${escapeAttribute(p.capa)}" alt="" class="sara-site-blog-capa">` : `<span class="sara-site-blog-capa sara-site-blog-sem-capa"><i class="fa-regular fa-newspaper" aria-hidden="true"></i></span>`}
                  <span class="flex-grow-1 text-truncate">
                    <span class="d-block fw-medium text-truncate">${escapeHtml(p.titulo)}</span>
                    <span class="d-block text-body-secondary small text-truncate">${escapeHtml(data)} · /blog/${escapeHtml(p.slug)}</span>
                  </span>
                  ${status}
                </a>`;
            })
            .join("");
  } catch (erro) {
    lista.innerHTML = `<div class="list-group-item text-danger">${escapeHtml(mensagemDe(erro))}</div>`;
  }
}

function iniciar(): void {
  if (document.getElementById("siteEditor")) {
    void iniciarSite();
  }
  if (document.getElementById("siteBlog")) {
    void iniciarBlog();
  }
  if (document.getElementById("siteMensagens")) {
    void new ListaDeMensagens().iniciar();
  }
  if (document.getElementById("sitePregacoes")) {
    void iniciarPregacoes();
  }
  if (document.getElementById("sermaoEditor")) {
    const dados = (window.CRM as { siteSermao?: { id: number | null } } | undefined)?.siteSermao;
    void new EditorDePregacao(dados?.id ?? null).iniciar();
  }
  if (document.getElementById("siteAparencia")) {
    void new EditorDeAparencia().iniciar();
  }
  if (document.getElementById("paginaEditor")) {
    const dados = (window.CRM as { sitePagina?: { id: number | null; tipo?: "pagina" | "post" } } | undefined)
      ?.sitePagina;
    void new EditorDePagina(dados?.id ?? null, dados?.tipo ?? "pagina").iniciar();
  }
}

if (window.CRM?.onLocalesReady) {
  window.CRM.onLocalesReady(iniciar);
} else {
  document.addEventListener("DOMContentLoaded", iniciar);
}
