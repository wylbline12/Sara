/**
 * Formulário do relatório do encontro da célula, no painel e no portal do membro: esconde a
 * parte do encontro quando ele não aconteceu, conta os presentes, acrescenta visitantes e exige
 * o consentimento quando algum visitante tem nome.
 */

// No portal o i18next pode não estar iniciado: aí a chave, que já está em português, é usada.
const t = (texto, opcoes = {}) => {
  const traduzido = window.i18next?.isInitialized ? window.i18next.t(texto, opcoes) : "";
  if (typeof traduzido === "string" && traduzido !== "" && !traduzido.includes("{{")) return traduzido;
  return texto.replace(/\{\{(\w+)\}\}/g, (_, chave) => String(opcoes[chave] ?? ""));
};

export function iniciarRelatorioDaCelula(formulario) {
  if (!formulario) return;

  const doEncontro = document.getElementById("celulaDoEncontro");
  const aconteceu = () => formulario.querySelector('input[name="realizada"]:checked')?.value !== "0";
  formulario.querySelectorAll('input[name="realizada"]').forEach((radio) => {
    radio.addEventListener("change", () => {
      if (doEncontro) doEncontro.hidden = !aconteceu();
    });
  });

  const caixas = Array.from(formulario.querySelectorAll('input[name="presentes[]"]'));
  const contagem = document.getElementById("celulaContagem");
  const contar = () => {
    if (!contagem) return;
    const marcados = caixas.filter((caixa) => caixa.checked).length;
    contagem.textContent = t("{{presentes}} de {{total}} presentes", { presentes: marcados, total: caixas.length });
  };
  caixas.forEach((caixa) => {
    caixa.addEventListener("change", contar);
  });
  contar();

  document.getElementById("celulaMarcarTodos")?.addEventListener("click", () => {
    const todos = caixas.every((caixa) => caixa.checked);
    caixas.forEach((caixa) => {
      caixa.checked = !todos;
    });
    contar();
  });

  const consentimento = document.getElementById("celulaConsentiram");
  const exigirConsentimento = () => {
    if (!consentimento) return;
    const comNome = Array.from(formulario.querySelectorAll('input[name="visitante_nome[]"]')).some(
      (campo) => campo.value.trim() !== "",
    );
    consentimento.required = comNome && aconteceu();
  };
  formulario.addEventListener("input", exigirConsentimento);
  formulario.addEventListener("change", exigirConsentimento);

  const lista = document.getElementById("celulaVisitantes");
  const modelo = document.getElementById("celulaVisitanteModelo");
  document.getElementById("celulaMaisVisitante")?.addEventListener("click", () => {
    if (!lista || !modelo) return;
    const linha = modelo.content.firstElementChild?.cloneNode(true);
    if (!linha) return;
    const numero = lista.children.length + 1;
    const [nome, telefone] = Array.from(linha.querySelectorAll("input"));
    nome?.setAttribute("aria-label", t("Nome do visitante {{n}}", { n: numero }));
    telefone?.setAttribute("aria-label", t("Telefone do visitante {{n}}", { n: numero }));
    lista.appendChild(linha);
    nome?.focus();
  });
}
