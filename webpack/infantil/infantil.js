/**
 * Check-in infantil (SARA): mostra o campo "outra pessoa" só quando é ela quem deixa a criança,
 * e abre a impressão das etiquetas assim que elas aparecem.
 */

import "./etiquetas.css";

function iniciarResponsavel() {
  const outro = document.getElementById("infantilOutro");
  const opcoes = document.querySelectorAll('#infantilResponsaveis input[name="responsavel"]');
  if (!outro || opcoes.length === 0) return;
  const campo = document.getElementById("infantilOutroResponsavel");
  const mostrar = () => {
    const escolhido = document.querySelector('#infantilResponsaveis input[name="responsavel"]:checked')?.value;
    const eOutro = escolhido === "0";
    outro.hidden = !eOutro;
    campo.required = eOutro;
  };
  for (const opcao of opcoes) opcao.addEventListener("change", mostrar);
  mostrar();
}

function iniciarImpressao() {
  const pagina = document.getElementById("infantilEtiquetas");
  if (!pagina) return;
  document.getElementById("infantilImprimir")?.addEventListener("click", () => window.print());
  const chave = `sara-etiquetas-${window.location.pathname}`;
  if (!sessionStorage.getItem(chave)) {
    sessionStorage.setItem(chave, "1");
    window.setTimeout(() => window.print(), 400);
  }
}

document.addEventListener("DOMContentLoaded", () => {
  iniciarResponsavel();
  iniciarImpressao();
});
