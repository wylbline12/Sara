/** Chamadas do editor do site público (SARA) para /api/site. */

export interface Campo {
  rotulo: string;
  tipo: "texto" | "area" | "longo" | "url" | "imagem" | "sim" | "opcao" | "lista" | "ancora";
  ajuda?: string;
  exemplo?: string;
  opcoes?: Record<string, string>;
  /** Campos de cada item de uma lista (horários, fotos, cartões, perguntas). */
  itens?: Record<string, Campo>;
  adicionar?: string;
}
export type Catalogo = Record<string, { nome: string; ajuda?: string; campos: Record<string, Campo> }>;

export type Item = Record<string, string>;

export type Bloco = { tipo: string } & Record<string, string | boolean | Item[]>;

export interface PaginaResumo {
  id: number;
  titulo: string;
  slug: string;
  url: string;
  status: "rascunho" | "publicada";
  inicial: boolean;
  noMenu: boolean;
  ordem: number;
  seoTitulo: string;
  seoDescricao: string;
  atualizadoEm: string;
  tipo: "pagina" | "post";
  resumo: string;
  capa: string;
  publicadoEm: string | null;
}

export interface Pagina extends PaginaResumo {
  blocos: Bloco[];
}

export interface DadosDaPagina {
  tipo: "pagina" | "post";
  id?: number | null;
  resumo: string;
  capa: string;
  titulo: string;
  slug: string;
  status: "rascunho" | "publicada";
  inicial: boolean;
  noMenu: boolean;
  seoTitulo: string;
  seoDescricao: string;
  blocos: Bloco[];
}

export interface ItemDoMenu {
  tipo: "pagina" | "link";
  id: number;
  titulo: string;
  url: string;
  slug: string;
  publicada: boolean;
}

export interface DadosDaAparencia {
  tema: string;
}

export interface ResumoDoSite {
  igreja: { id: number; nome: string };
  site: {
    titulo: string;
    descricao: string;
    dominio: string;
    publicado: boolean;
    existe: boolean;
    redes: Record<string, string>;
    aoVivo: string;
  } & DadosDaAparencia;
  paginas: PaginaResumo[];
  menu: ItemDoMenu[];
  blocos: Catalogo;
  comuns: Record<string, Campo>;
  aparencia: {
    temas: Record<string, { nome: string; descricao: string }>;
    redes: { id: string; nome: string }[];
  };
}

export class ErroDoSite extends Error {
  status: number;

  constructor(mensagem: string, status: number) {
    super(mensagem);
    this.name = "ErroDoSite";
    this.status = status;
  }
}

async function pedir<T>(caminho: string, metodo = "GET", corpo?: unknown): Promise<T> {
  const resposta = await fetch(`${window.CRM?.root ?? ""}/api/site${caminho}`, {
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
    const mensagem = (dados as { message?: string } | null)?.message ?? "";
    throw new ErroDoSite(mensagem, resposta.status);
  }
  return dados as T;
}

export const resumoDoSite = (): Promise<ResumoDoSite> => pedir("");

export const salvarSite = (dados: {
  titulo: string;
  descricao: string;
  dominio: string;
  publicado: boolean;
  redes: Record<string, string>;
  aoVivo: string;
}): Promise<ResumoDoSite> => pedir("", "PUT", dados);

export const salvarMenu = (itens: ItemDoMenu[]): Promise<ResumoDoSite> =>
  pedir("/menu", "PUT", {
    itens: itens.map((i) =>
      i.tipo === "pagina" ? { tipo: "pagina", id: i.id } : { tipo: "link", titulo: i.titulo, url: i.url },
    ),
  });

export const salvarAparencia = (dados: DadosDaAparencia): Promise<ResumoDoSite> => pedir("/aparencia", "PUT", dados);

export const previaDaAparencia = (dados: DadosDaAparencia): Promise<{ html: string }> =>
  pedir("/previa-aparencia", "POST", dados);

export const listarPosts = (): Promise<{ posts: PaginaResumo[]; site: { existe: boolean } }> => pedir("/posts");

export const carregarModeloDoInicio = (): Promise<{ titulo: string; blocos: Bloco[] }> => pedir("/inicio-modelo");

export const carregarPagina = (id: number): Promise<{ pagina: Pagina }> => pedir(`/paginas/${id}`);

export const salvarPagina = (id: number | null, dados: DadosDaPagina): Promise<{ pagina: Pagina }> =>
  id === null ? pedir("/paginas", "POST", dados) : pedir(`/paginas/${id}`, "PUT", dados);

export interface VersaoResumo {
  id: number;
  criadoEm: string;
  autor: string;
  titulo: string;
  status: string;
}

export type VersaoDaPagina = Pick<
  DadosDaPagina,
  "titulo" | "slug" | "status" | "seoTitulo" | "seoDescricao" | "resumo" | "capa" | "blocos"
>;

export const listarVersoes = (id: number): Promise<{ versoes: VersaoResumo[] }> => pedir(`/paginas/${id}/versoes`);

export const carregarVersao = (id: number, versao: number): Promise<{ versao: VersaoDaPagina }> =>
  pedir(`/paginas/${id}/versoes/${versao}`);

export const excluirPagina = (id: number): Promise<unknown> => pedir(`/paginas/${id}`, "DELETE");

export const previaDaPagina = (dados: DadosDaPagina): Promise<{ html: string }> => pedir("/previa", "POST", dados);

export interface DadosDaPregacao {
  titulo: string;
  slug: string;
  data: string;
  pregador: string;
  serie: string;
  passagem: string;
  video: string;
  audio: string;
  resumo: string;
  capa: string;
  status: "rascunho" | "publicada";
}

export interface Pregacao extends DadosDaPregacao {
  id: number;
  url: string;
}

export const listarPregacoes = (): Promise<{ pregacoes: Pregacao[]; series: string[]; site: { existe: boolean } }> =>
  pedir("/pregacoes");

export const carregarPregacao = (id: number): Promise<{ pregacao: Pregacao }> => pedir(`/pregacoes/${id}`);

export const salvarPregacao = (id: number | null, dados: DadosDaPregacao): Promise<{ pregacao: Pregacao }> =>
  id === null ? pedir("/pregacoes", "POST", dados) : pedir(`/pregacoes/${id}`, "PUT", dados);

export const excluirPregacao = (id: number): Promise<unknown> => pedir(`/pregacoes/${id}`, "DELETE");

export const previaDaPregacao = (dados: DadosDaPregacao): Promise<{ html: string }> =>
  pedir("/previa-pregacao", "POST", dados);

export interface MensagemDoSite {
  id: number;
  tipo: string;
  tipoNome: string;
  nome: string;
  email: string;
  telefone: string;
  whatsapp: string;
  mensagem: string;
  comoConheceu: string;
  ministerio: string;
  celula: string;
  bairro: string;
  privado: boolean;
  pagina: string;
  status: "nova" | "atendida";
  pessoaUrl: string;
  criadoEm: string;
}

export const listarMensagens = (
  tipo: string,
  status: string,
): Promise<{ mensagens: MensagemDoSite[]; novas: Record<string, number>; tipos: { id: string; nome: string }[] }> =>
  pedir(`/mensagens?${new URLSearchParams({ tipo, status }).toString()}`);

export const marcarMensagem = (id: number, status: "nova" | "atendida"): Promise<{ mensagem: MensagemDoSite }> =>
  pedir(`/mensagens/${id}`, "PUT", { status });

export const cadastrarDaMensagem = (id: number): Promise<{ mensagem: MensagemDoSite }> =>
  pedir(`/mensagens/${id}/pessoa`, "POST", {});

export const excluirMensagem = (id: number): Promise<unknown> => pedir(`/mensagens/${id}`, "DELETE");

export interface Midia {
  id: number;
  nome: string;
  alt: string;
  url: string;
  miniatura: string;
  largura: number;
  altura: number;
  bytes: number;
  criadoEm: string;
}

export const listarMidias = (): Promise<{ midias: Midia[]; limite: number }> => pedir("/midia");

export const descreverMidia = (id: number, alt: string): Promise<{ midia: Midia }> =>
  pedir(`/midia/${id}`, "PUT", { alt });

export const excluirMidia = (id: number): Promise<unknown> => pedir(`/midia/${id}`, "DELETE");

/** Envia uma imagem; o progresso vai de 0 a 1. Usa XHR porque fetch não informa o progresso do envio. */
export function enviarMidia(arquivo: File, progresso: (fracao: number) => void): Promise<{ midia: Midia }> {
  return new Promise((resolver, rejeitar) => {
    const xhr = new XMLHttpRequest();
    xhr.open("POST", `${window.CRM?.root ?? ""}/api/site/midia`);
    xhr.setRequestHeader("Accept", "application/json");
    xhr.withCredentials = true;
    xhr.upload.addEventListener("progress", (evento) => {
      if (evento.lengthComputable) {
        progresso(evento.loaded / evento.total);
      }
    });
    xhr.addEventListener("load", () => {
      let dados: unknown = null;
      try {
        dados = JSON.parse(xhr.responseText);
      } catch {
        dados = null;
      }
      if (xhr.status >= 200 && xhr.status < 300) {
        resolver(dados as { midia: Midia });
      } else {
        rejeitar(new ErroDoSite((dados as { message?: string } | null)?.message ?? "", xhr.status));
      }
    });
    xhr.addEventListener("error", () => rejeitar(new ErroDoSite("", 0)));
    const corpo = new FormData();
    corpo.append("arquivo", arquivo);
    xhr.send(corpo);
  });
}
