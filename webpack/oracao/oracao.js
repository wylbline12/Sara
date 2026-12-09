/**
 * Pedidos de oração (SARA): confirmações e os campos de pessoa com busca.
 */

import "./oracao.css";
import { initConfirmForms } from "../common/confirm-forms";
import { initAllPersonSelects } from "../common/person-select";

initConfirmForms();

if (window.CRM?.onLocalesReady) {
  window.CRM.onLocalesReady(() => initAllPersonSelects());
} else {
  document.addEventListener("DOMContentLoaded", () => initAllPersonSelects());
}
