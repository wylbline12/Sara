/**
 * Portal do membro: o formulário em que o líder manda o relatório do encontro da célula.
 */
import { iniciarRelatorioDaCelula } from "../celulas/relatorio-da-celula";

document.addEventListener("DOMContentLoaded", () => {
  iniciarRelatorioDaCelula(document.getElementById("celulaRelatorio"));
});
