/// <reference types="cypress" />

describe("Privacidade: auditoria LGPD", () => {
    const marca = Date.now().toString(36).toUpperCase();
    const hoje = new Date();
    const doisDigitos = (n) => String(n).padStart(2, "0");
    const iso = `${hoje.getFullYear()}-${doisDigitos(hoje.getMonth() + 1)}-${doisDigitos(hoje.getDate())}`;

    beforeEach(() => {
        cy.setupAdminSession();
    });

    it("records a new bill and lists it under the finance filter", () => {
        cy.visit("v2/financeiro/nova");
        cy.get("#financeiroDescricao").type(`Auditoria ${marca}`);
        cy.get("#financeiroValor").type("45,00");
        cy.get("#financeiroVencimento").clear().type(iso);
        cy.get("#financeiroNova button[type=submit]").click();
        cy.get("#crm-global-message").should("have.attr", "data-message", "Conta lançada.");

        cy.visit("v2/privacidade/acessos?tipo=financeiro&acao=criar");
        cy.get(".page-title").should("contain", "Auditoria");
        cy.get("#acessosTipo").should("have.value", "financeiro");
        cy.get("#acessosAcao").should("have.value", "criar");
        cy.get("#privacidadeAcessos tbody tr")
            .first()
            .should("contain", "Criou")
            .and("contain", "Financeiro")
            .and("contain", "Conta #");
    });

    it("records a member export", () => {
        cy.request("/admin/api/database/people/export/chmeetings").its("status").should("eq", 200);

        cy.visit("v2/privacidade/acessos?tipo=exportacao_membros");
        cy.get("#privacidadeAcessos tbody tr")
            .first()
            .should("contain", "Exportou")
            .and("contain", "Exportação de membros")
            .and("contain", "ChMeetings");
    });

    it("opens from the Admin menu", () => {
        cy.visit("admin/");
        cy.get(`a[href$="/v2/privacidade/acessos"]`).first().click({ force: true });
        cy.url().should("include", "/v2/privacidade/acessos");
        cy.get("#privacidadeFiltroAcessos").should("be.visible");
    });
});
