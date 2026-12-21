/**
 * Identidade visual (SARA): mantém o seletor de cor e o campo #RRGGBB iguais e repinta a
 * pré-visualização do painel e do site enquanto o administrador escolhe. Só "Salvar" grava.
 */

type Rgb = [number, number, number];

const CAMPOS = ["primaria", "secundaria", "destaque"] as const;
type Campo = (typeof CAMPOS)[number];

function normalizar(valor: string): string | null {
  let hex = valor.trim().replace(/^#/, "");
  if (/^[0-9a-f]{3}$/i.test(hex)) {
    hex = hex
      .split("")
      .map((c) => c + c)
      .join("");
  }
  return /^[0-9a-f]{6}$/i.test(hex) ? `#${hex.toLowerCase()}` : null;
}

function rgb(hex: string): Rgb {
  return [1, 3, 5].map((i) => Number.parseInt(hex.slice(i, i + 2), 16)) as Rgb;
}

function paraHex(cor: Rgb): string {
  return `#${cor.map((v) => v.toString(16).padStart(2, "0")).join("")}`;
}

function luminancia(cor: Rgb): number {
  const [r, g, b] = cor.map((v) => {
    const c = v / 255;
    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
  });
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

function contraste(a: Rgb, b: Rgb): number {
  const [la, lb] = [luminancia(a), luminancia(b)];
  return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
}

/** A mesma conta de Paleta::da() no servidor: escurece até o texto branco ter contraste AA. */
function forte(hex: string): string {
  const base = rgb(hex);
  let atual = base;
  for (let passo = 0; passo <= 20; passo++) {
    const peso = passo / 20;
    atual = base.map((v) => Math.round(v * (1 - peso))) as Rgb;
    if (contraste(atual, [255, 255, 255]) >= 4.5) {
      break;
    }
  }
  return paraHex(atual);
}

function textoSobre(hex: string): string {
  const cor = rgb(hex);
  return contraste(cor, [255, 255, 255]) >= contraste(cor, [24, 36, 51]) ? "#ffffff" : "#182433";
}

function iniciar(): void {
  const form = document.getElementById("identidadeForm") as HTMLFormElement | null;
  const previa = document.getElementById("identidadePrevia");
  if (!form || !previa) {
    return;
  }
  const padrao = form.dataset.primariaPadrao ?? "#2fb344";
  const texto = (campo: Campo) => form.querySelector<HTMLInputElement>(`#${campo}`) as HTMLInputElement;
  const seletor = (campo: Campo) =>
    form.querySelector<HTMLInputElement>(`[data-seletor-de="${campo}"]`) as HTMLInputElement;

  const repintar = (): void => {
    const primaria = normalizar(texto("primaria").value) ?? padrao;
    const secundaria = normalizar(texto("secundaria").value) ?? primaria;
    const destaque = normalizar(texto("destaque").value) ?? primaria;
    previa.style.setProperty("--iv-primaria", primaria);
    previa.style.setProperty("--iv-primaria-texto", textoSobre(primaria));
    previa.style.setProperty("--iv-primaria-forte", forte(primaria));
    previa.style.setProperty("--iv-secundaria", secundaria);
    previa.style.setProperty("--iv-secundaria-forte", forte(secundaria));
    previa.style.setProperty("--iv-destaque", destaque);
    for (const campo of CAMPOS) {
      const valor = normalizar(texto(campo).value);
      seletor(campo).value = valor ?? (campo === "primaria" ? padrao : primaria);
      texto(campo).classList.toggle("is-invalid", texto(campo).value.trim() !== "" && valor === null);
    }
  };

  for (const campo of CAMPOS) {
    seletor(campo).addEventListener("input", () => {
      texto(campo).value = seletor(campo).value;
      repintar();
    });
    texto(campo).addEventListener("input", repintar);
  }
  for (const botao of form.querySelectorAll<HTMLButtonElement>("[data-limpar]")) {
    botao.addEventListener("click", () => {
      const campo = botao.dataset.limpar as Campo;
      texto(campo).value = "";
      repintar();
    });
  }

  const nome = form.querySelector<HTMLInputElement>("#nomeExibicao");
  nome?.addEventListener("input", () => {
    const valor = nome.value.trim() || nome.placeholder || "Emauz";
    for (const alvo of previa.querySelectorAll<HTMLElement>("[data-previa-nome]")) {
      alvo.textContent = valor;
    }
  });

  const arquivo = form.querySelector<HTMLInputElement>("#logo");
  const remover = form.querySelector<HTMLInputElement>("#removerLogo");
  const logoDoSite = previa.querySelector<HTMLImageElement>("[data-previa-logo]");
  const nomeDoSite = previa.querySelector<HTMLElement>(".sara-iv-site-nome");
  const mostrarLogo = (url: string | null): void => {
    if (!logoDoSite || !nomeDoSite) {
      return;
    }
    if (url) {
      logoDoSite.src = url;
    }
    logoDoSite.classList.toggle("d-none", !url);
    nomeDoSite.classList.toggle("d-none", Boolean(url));
  };
  const logoSalva = logoDoSite && !logoDoSite.classList.contains("d-none") ? logoDoSite.src : null;
  arquivo?.addEventListener("change", () => {
    const escolhido = arquivo.files?.[0];
    if (remover) {
      remover.checked = false;
    }
    mostrarLogo(escolhido ? URL.createObjectURL(escolhido) : logoSalva);
  });
  remover?.addEventListener("change", () => {
    mostrarLogo(remover.checked ? null : logoSalva);
  });

  const arquivoEscuro = form.querySelector<HTMLInputElement>("#logoEscura");
  const removerEscura = form.querySelector<HTMLInputElement>("#removerLogoEscura");
  const logoEscura = form.querySelector<HTMLImageElement>("#identidadeLogoEscuraAtual");
  const semLogoEscura = form.querySelector<HTMLElement>("#identidadeSemLogoEscura");
  const logoEscuraSalva = logoEscura && !logoEscura.classList.contains("d-none") ? logoEscura.src : null;
  const mostrarLogoEscura = (url: string | null): void => {
    if (!logoEscura || !semLogoEscura) {
      return;
    }
    if (url) {
      logoEscura.src = url;
    }
    logoEscura.classList.toggle("d-none", !url);
    semLogoEscura.classList.toggle("d-none", Boolean(url));
  };
  arquivoEscuro?.addEventListener("change", () => {
    const escolhido = arquivoEscuro.files?.[0];
    if (removerEscura) {
      removerEscura.checked = false;
    }
    mostrarLogoEscura(escolhido ? URL.createObjectURL(escolhido) : logoEscuraSalva);
  });
  removerEscura?.addEventListener("change", () => {
    mostrarLogoEscura(removerEscura.checked ? null : logoEscuraSalva);
  });

  repintar();
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", iniciar);
} else {
  iniciar();
}
