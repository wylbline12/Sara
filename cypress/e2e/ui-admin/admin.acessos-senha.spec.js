/// <reference types="cypress" />

describe("Acessos da igreja: senha provisória do novo usuário", () => {
    beforeEach(() => {
        cy.setupAdminSession();
    });

    afterEach(() => {
        cy.visit("v2/acessos");
        cy.get("#acessosLista form[action$='/revogar']").then(($forms) => {
            $forms.each((_, form) => {
                if (form.closest(".list-group-item").textContent.includes("cy-acesso-")) {
                    cy.wrap(form).find("button[type=submit]").click();
                }
            });
        });
    });

    it("uses the typed password and shows it with the email outcome", () => {
        const login = `cy-acesso-${Date.now()}`;
        cy.visit("v2/acessos");
        cy.get("#acessoPessoa option").eq(1).then(($opcao) => {
            cy.get("#acessoPessoa").select($opcao.val());
        });
        cy.get("#acessoLogin").type(login);
        cy.get("#acessoSenha").type("Provisoria2026");
        cy.get("#acessosNovo button[type=submit]").click();

        cy.get("#acessoSenhaNova").should("contain", login).and("contain", "Provisoria2026");
        cy.get("#acessoSenhaEmail").should("not.be.empty");
    });

    it("draws a password when none is typed", () => {
        const login = `cy-acesso-${Date.now()}`;
        cy.visit("v2/acessos");
        cy.get("#acessoPessoa option").eq(1).then(($opcao) => {
            cy.get("#acessoPessoa").select($opcao.val());
        });
        cy.get("#acessoLogin").type(login);
        cy.get("#acessosNovo button[type=submit]").click();

        cy.get("#acessoSenhaNova code").invoke("text").should("have.length.at.least", 8);
    });

    it("refuses a typed password shorter than the minimum", () => {
        cy.visit("v2/acessos");
        cy.get("#acessoSenha").invoke("removeAttr", "minlength");
        cy.get("#acessoPessoa option").eq(1).then(($opcao) => {
            cy.get("#acessoPessoa").select($opcao.val());
        });
        cy.get("#acessoLogin").type(`cy-acesso-${Date.now()}`);
        cy.get("#acessoSenha").type("abc");
        cy.get("#acessosNovo button[type=submit]").click();

        cy.get("#crm-global-message").should("have.attr", "data-message").and("contain", "pelo menos");
        cy.get("#acessoSenhaNova").should("not.exist");
    });
});
