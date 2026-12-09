/**
 * Salas e patrimônio (SARA): pede confirmação antes de cancelar ou dar baixa e transforma os campos
 * de pessoa em busca.
 */

import { initConfirmForms } from "../common/confirm-forms";
import { initAllPersonSelects } from "../common/person-select";

initConfirmForms();

if (window.CRM?.onLocalesReady) {
  window.CRM.onLocalesReady(() => initAllPersonSelects());
} else {
  document.addEventListener("DOMContentLoaded", () => initAllPersonSelects());
}
