/// <reference types="cypress" />

/**
 * Portal do membro — carteirinha digital (SARA).
 *
 * Seed persona: Lena Black (pessoa 100), entrando pelo email.
 * O QR Code leva a uma página pública que mostra só nome, classificação e situação;
 * um código alterado não abre a ficha de ninguém.
 */
describe("Portal do membro — Carteirinha", () => {
    it("mostra a carteirinha e o QR Code confere sem login", () => {
        cy.signInAsMember(100);
        cy.visit("/portal/carteirinha");
        cy.get("#saraCarteirinha").should("contain", "Lena").and("contain", "000100");
        cy.get("#saraCarteirinha .sara-carteirinha-qr img").should("have.attr", "src").and("match", /^data:image\/svg\+xml/);

        cy.get("#saraCarteirinha")
            .invoke("attr", "data-validacao")
            .then((endereco) => {
                const caminho = new URL(endereco).pathname;
                cy.clearCookies();
                cy.visit(caminho);
                cy.get("#saraConferencia").should("have.attr", "data-situacao", "ativo").and("contain", "Lena");
                cy.get("#saraConferencia").should("not.contain", "@");

                const alterado = caminho.replace(/\/[0-9a-z]+-/, "/2s-");
                cy.request({ url: alterado, failOnStatusCode: false }).its("status").should("eq", 404);
                cy.visit(alterado, { failOnStatusCode: false });
                cy.get("#saraConferencia").should("have.attr", "data-situacao", "desconhecida");
            });
    });

    it("aparece no menu do portal", () => {
        cy.signInAsMember(100);
        cy.visit("/portal/");
        cy.get('a[href$="/portal/carteirinha"]').should("exist");
    });
});
