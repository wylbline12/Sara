/// <reference types="cypress" />

const CHAVES = ["bOnboardingCompleto", "iPastorTitular", "bEnabledEmail", "bMemberSignIn", "sSMTPHost", "sPHPMailerSMTPSecure", "bSMTPAuth", "sSMTPUser"];
const ONBOARDING = /\/v2\/onboarding\/igreja$/;
const salvo = {};

const passo = (nome) => cy.location("pathname").should("match", new RegExp(`/v2/onboarding/${nome}$`));

describe("Assistente de configuração inicial", () => {
    before(() => {
        CHAVES.forEach((chave) => {
            cy.getSystemConfig(chave).then((valor) => {
                salvo[chave] = valor;
            });
        });
    });

    after(() => {
        cy.setupAdminSession();
        cy.getSystemConfig("iPastorTitular").then((id) => {
            if (id !== salvo.iPastorTitular && Number(id) > 0) {
                cy.cleanupPeople([id]);
            }
        });
        CHAVES.forEach((chave) => cy.restoreSystemConfig(chave, salvo[chave]));

        cy.visit("admin/igreja");
        cy.get("#nome").clear().type("Igreja Sede");
        ["endereco", "cidade", "uf", "telefone"].forEach((campo) => cy.get(`#${campo}`).clear());
        cy.get("#formIgreja button[type=submit]").click();

        cy.visit("admin/identidade-visual");
        ["primaria", "secundaria", "destaque"].forEach((campo) => cy.get(`#${campo}`).clear());
        cy.get("#identidadeForm button[type=submit]").click();
    });

    it("opens on an admin's sign-in until it is finished and walks the five steps", () => {
        cy.setSystemConfig("bOnboardingCompleto", 0);
        cy.freshAdminFormLogin();
        cy.location("pathname").should("match", ONBOARDING);
        cy.get(".page-title").should("contain", "Configuração inicial");
        cy.get("#onboardingPassos .step-item").should("have.length", 5);

        cy.get("#nome").clear().type("Igreja Assistente");
        cy.get("#cidade").clear().type("Cabo Frio");
        cy.get("#uf").clear().type("RJ");
        cy.get("#telefone").clear().type("(22) 99999-0000");
        cy.get("#onboardingSalvar").click();

        passo("cultos");
        cy.get("#crm-global-message").should("have.attr", "data-message", "Dados da igreja: salvo.");
        cy.get('#onboardingCultos tbody tr[data-culto="0"]').first().within(() => {
            cy.get('input[name$="[nome]"]').type("Culto de oração");
            cy.get('select[name$="[dia]"]').select("Wednesday");
        });
        cy.get("#onboardingSalvar").click();
        cy.get("#onboardingErros").should("contain", "Culto de oração: informe o horário");
        cy.get('#onboardingCultos tbody tr[data-culto="0"]').first().find('input[name$="[hora]"]').type("20:00");
        cy.get("#onboardingSalvar").click();

        passo("pastor");
        cy.request("/").its("body").should("contain", "Culto de oração");
        cy.get("#pastorNome").type("Josué");
        cy.get("#pastorSobrenome").type("Assistente");
        cy.get("#pastorEmail").type("pastor.assistente@example.com");
        cy.get("#onboardingSalvar").click();

        passo("email");
        cy.getSystemConfig("iPastorTitular").then((id) => {
            expect(Number(id)).to.be.greaterThan(0);
            cy.request(`/api/person/${id}`).its("body.FirstName").should("eq", "Josué");
        });
        cy.get("#servidor").clear().type(salvo.sSMTPHost);
        cy.get("#criptografia").select("");
        cy.get("#usuario").clear();
        cy.get("#onboardingSalvar").click();

        passo("cores");
        cy.getSystemConfig("bEnabledEmail").should("eq", "1");
        cy.get("#primaria").invoke("val", "#d63939").trigger("input");
        cy.get("#onboardingSalvar").click();

        cy.location("pathname").should("match", /\/v2\/painel$/);
        cy.get("#crm-global-message").should("have.attr", "data-message").and("contain", "Configuração inicial concluída");
        cy.get("#painelOnboarding").should("not.exist");
        cy.getSystemConfig("bOnboardingCompleto").should("eq", "1");

        cy.freshAdminFormLogin();
        cy.location("pathname").should("not.match", /\/v2\/onboarding/);
    });

    it("removes a weekly service and keeps the others", () => {
        cy.setupAdminSession();
        cy.visit("v2/onboarding/cultos");
        cy.get('#onboardingCultos input[name$="[nome]"]')
            .filter((_, input) => input.value === "Culto de oração")
            .closest("tr")
            .find('input[name$="[remover]"]')
            .check();
        cy.get("#onboardingSalvar").click();
        passo("pastor");
        cy.visit("v2/onboarding/cultos");
        cy.get('#onboardingCultos input[name$="[nome]"]').each((input) => expect(input.val()).not.to.eq("Culto de oração"));
        cy.get('#onboardingCultos input[name$="[nome]"]').first().should("not.have.value", "");
    });

    it("can be closed without saving and is only for administrators", () => {
        cy.setupAdminSession();
        cy.setSystemConfig("bOnboardingCompleto", 0);
        cy.visit("v2/painel");
        cy.get("#painelOnboarding a").click();
        cy.location("pathname").should("match", /\/v2\/onboarding\/\w+$/);
        cy.get("#onboardingNaoMostrar").click();
        cy.location("pathname").should("match", /\/v2\/painel$/);
        cy.getSystemConfig("bOnboardingCompleto").should("eq", "1");

        cy.setupStandardSession();
        cy.request({ url: "/v2/onboarding/igreja", failOnStatusCode: false, followRedirect: false }).its("status").should("be.oneOf", [302, 403]);
        cy.request({ url: "/v2/onboarding/nada", failOnStatusCode: false }).its("status").should("not.eq", 200);
    });
});
