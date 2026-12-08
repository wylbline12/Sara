/** Chamadas do editor do site público (SARA) para /api/site. */

export type Campo = { rotulo: string; tipo: "texto" | "area" | "longo" | "url" | "sim" | "horarios" };
export type Catalogo = Record<string, { nome: string; campos: Record<string, Campo> }>;

export interface Horario {
  dia: string;
  hora: string;
  descricao: string;
}

export type Bloco = { tipo: string } & Record<string, string | boolean | Horario[]>;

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
}

export interface Pagina extends PaginaResumo {
  blocos: Bloco[];
}

export interface DadosDaPagina {
  titulo: string;
  slug: string;
  status: "rascunho" | "publicada";
  inicial: boolean;
  noMenu: boolean;
  ordem: number;
  seoTitulo: string;
  seoDescricao: string;
  blocos: Bloco[];
}

export interface ResumoDoSite {
  igreja: { id: number; nome: string };
  site: { titulo: string; descricao: string; dominio: string; publicado: boolean; existe: boolean };
  paginas: PaginaResumo[];
  blocos: Catalogo;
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
}): Promise<ResumoDoSite> => pedir("", "PUT", dados);

export const carregarPagina = (id: number): Promise<{ pagina: Pagina }> => pedir(`/paginas/${id}`);

export const salvarPagina = (id: number | null, dados: DadosDaPagina): Promise<{ pagina: Pagina }> =>
  id === null ? pedir("/paginas", "POST", dados) : pedir(`/paginas/${id}`, "PUT", dados);

export const excluirPagina = (id: number): Promise<unknown> => pedir(`/paginas/${id}`, "DELETE");

export const previaDaPagina = (dados: DadosDaPagina): Promise<{ html: string }> => pedir("/previa", "POST", dados);
