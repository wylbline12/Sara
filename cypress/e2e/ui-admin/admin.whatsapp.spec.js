/// <reference types="cypress" />

const configurar = (nome, valor) =>
    cy.makePrivateAdminAPICall("POST", `/admin/api/system/config/${nome}`, { value: valor }, 200);

describe("WhatsApp da igreja", () => {
    afterEach(() => {
        configurar("bWhatsAppAtivo", "0");
    });

    it("tem a conta em Configurações e a fila em Ministérios", () => {
        configurar("bWhatsAppAtivo", "1");
        configurar("sWhatsAppNumeroId", "123456");
        configurar("sWhatsAppModelo", "aviso_escala");
        cy.setupAdminSession({ forceLogin: true });

        cy.visit("/admin/settings");
        cy.get("#whatsappSettings").should("contain", "Ligar o WhatsApp da igreja").and("contain", "Token de acesso");

        cy.visit("/admin/ministry-settings");
        cy.get("#whatsappSettingsPanel").should("not.exist");
        cy.get("#whatsapp-conta").should("have.attr", "href").and("match", /\/admin\/settings#whatsappSettings$/);
        cy.get("#whatsapp-fila").should("contain", "na fila");
    });

    it("roda a fila pela API para qualquer usuário autenticado", () => {
        cy.makePrivateUserAPICall("POST", "/api/whatsapp/processar", null, 200).then((resp) => {
            expect(resp.body).to.have.all.keys("enviadas", "falharam", "adiadas", "pendentes");
            expect(resp.body.enviadas).to.eq(0);
        });
        cy.request({ method: "POST", url: "/api/whatsapp/processar", failOnStatusCode: false })
            .its("status")
            .should("eq", 401);
    });
});
