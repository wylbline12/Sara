/**
 * Privacidade (SARA): confirmações e o campo de pessoa com busca.
 */

import "./privacidade.css";
import { initConfirmForms } from "../common/confirm-forms";
import { initAllPersonSelects } from "../common/person-select";

initConfirmForms();

if (window.CRM?.onLocalesReady) {
  window.CRM.onLocalesReady(() => initAllPersonSelects());
} else {
  document.addEventListener("DOMContentLoaded", () => initAllPersonSelects());
}
