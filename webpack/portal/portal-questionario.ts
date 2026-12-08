/**
 * Portal do membro: perguntas condicionais na página de responder a um questionário.
 */
import { iniciarCondicoes } from "../questionarios/condicoes";

document.addEventListener("DOMContentLoaded", () => {
  for (const form of document.querySelectorAll<HTMLFormElement>(".portal-questionario-form")) {
    iniciarCondicoes(form);
  }
});
