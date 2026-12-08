/// <reference types="cypress" />

describe("Início: painel por papel", () => {
    it("shows an administrator all four roles, Pastor first", () => {
        cy.setupAdminSession();
        cy.visit("v2/painel");
        cy.get("#painelPapeis [data-papel]").then((papeis) => {
            expect([...papeis].map((p) => p.dataset.papel)).to.deep.eq(["pastor", "lider", "secretaria", "tesouraria"]);
        });
        cy.get("#painelPapeis .active").should("have.attr", "data-papel", "pastor");
        cy.get("#painelIndicadores .card").should("have.length", 4);
        cy.get("#painelAniversarios").should("exist");
    });

    it("switches to each role and shows its panels", () => {
        cy.setupAdminSession();
        const paineis = { lider: "#painelVagas", secretaria: "#painelPessoas", tesouraria: "#painelDepositos" };
        Object.entries(paineis).forEach(([papel, painel]) => {
            cy.visit(`v2/painel?papel=${papel}`);
            cy.get("#painelPapeis .active").should("have.attr", "data-papel", papel);
            cy.get("#painelIndicadores .card").should("have.length", 4);
            cy.get(painel).should("exist");
        });
    });

    it("opens finance-only staff on Tesouraria and never shows a role they cannot open", () => {
        cy.setupFinanceOnlySession();
        cy.visit("v2/painel");
        cy.get("#painelPapeis .active").should("have.attr", "data-papel", "tesouraria");
        cy.get("#painelDepositos").should("exist");

        cy.visit("v2/painel?papel=lider");
        cy.get("#painelPapeis [data-papel=lider]").should("not.exist");
        cy.get("#painelVagas").should("not.exist");
    });

    it("gives staff with no role permissions the Pastor overview only", () => {
        cy.setupNoFinanceSession();
        cy.visit("v2/painel?papel=tesouraria");
        cy.get("#painelDepositos").should("not.exist");
        cy.get("#painelIndicadores .card").should("have.length", 4);
    });
});
