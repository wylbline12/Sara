/**
 * Gabinete pastoral (SARA): confirmações, campo de pessoa com busca e o filtro de pastor que
 * aplica sozinho.
 */

import "./gabinete.css";
import { initConfirmForms } from "../common/confirm-forms";
import { initAllPersonSelects } from "../common/person-select";

initConfirmForms();

document.addEventListener("change", (event) => {
  const campo = event.target.closest("[data-gabinete-auto-submit]");
  if (campo?.form) {
    campo.form.requestSubmit();
  }
});

if (window.CRM?.onLocalesReady) {
  window.CRM.onLocalesReady(() => initAllPersonSelects());
} else {
  document.addEventListener("DOMContentLoaded", () => initAllPersonSelects());
}
