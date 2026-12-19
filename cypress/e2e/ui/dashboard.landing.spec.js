/// <reference types="cypress" />

import { basePath } from "../../support/urls";

describe("Dashboard tabs and main dashboard", () => {
    const resetLanding = () =>
        cy.window().then((win) =>
            cy.request({ method: "POST", url: `/api/user/${win.CRM.userId}/setting/ui.landing`, body: { value: "painel" } }),
        );

    it("redirects signed-out dashboard requests to sign-in and keeps the old URL working", () => {
        cy.clearCookies();
        cy.request({ url: "/session/dashboard", followRedirect: false }).then((response) => {
            expect(response.status).to.eq(302);
            expect(response.headers.location).to.eq(`${basePath()}/dashboard`);
        });
        cy.request({ url: "/dashboard", followRedirect: false }).then((response) => {
            expect(response.status).to.eq(302);
            expect(response.headers.location).to.match(/\/(session\/(begin)?|portal\/login)$/);
        });
    });

    it("shows an administrator every dashboard", () => {
        cy.setupAdminSession();
        cy.visit("people/dashboard");
        ["Início", "People", "Groups", "Sunday School", "Events", "Finance", "Deposits", "Admin"].forEach((tab) => cy.get("#dashboardSwitch").should("contain", tab));
        cy.get("#dashboardSwitch .nav-link.active").invoke("text").then((text) => expect(text.trim()).to.eq("People"));
        cy.get("#setupDataBanner").should("not.exist");
        // The Finance pill must carry the trailing slash: the bare /finance path is a real
        // directory, and Apache's DirectorySlash redirect rewrites it with the server's
        // internal port on proxied installs (#11928).
        cy.contains("#dashboardSwitch .nav-link", /^\s*Finance\s*$/).should("have.attr", "href").and("match", /\/finance\/$/);
    });

    it("shows finance-only staff People and Finance, and no group dashboards", () => {
        cy.setupFinanceOnlySession();
        cy.visit("people/dashboard");
        cy.get("#dashboardSwitch").should("contain", "Início").and("contain", "Finance").and("contain", "Deposits").and("not.contain", "Groups").and("not.contain", "Sunday School").and("not.contain", "Admin");
    });

    it("opens on the Início dashboard when no main dashboard is set", () => {
        cy.setupAdminSession();
        cy.visit("people/dashboard");
        resetLanding();
        cy.visit("dashboard");
        cy.location("pathname").should("match", /\/v2\/painel$/);
        cy.get("#setLandingPage").should("be.disabled").and("contain", "Your main dashboard");
    });

    it("lets a user choose another dashboard as the one they open on", () => {
        cy.setupFinanceOnlySession();
        cy.visit("finance/");
        cy.get("#setLandingPage").should("not.be.disabled").click();
        cy.get("#setLandingPage").should("be.disabled").and("contain", "Your main dashboard");

        cy.visit("dashboard");
        cy.location("pathname").should("match", /\/finance\/?$/);
        cy.contains("#sidebar .nav-link", /^\s*Dashboard\s*$/).should("have.attr", "href", `${basePath()}/dashboard`);

        cy.visit("v2/painel");
        cy.get("#setLandingPage").click();
        cy.get("#setLandingPage").should("be.disabled");
        cy.visit("dashboard");
        cy.location("pathname").should("match", /\/v2\/painel$/);
    });

    it("lets finance staff open Deposits from the tabs and make it their main dashboard", () => {
        cy.setupFinanceOnlySession();
        cy.visit("finance/deposit/search");
        cy.get("#dashboardSwitch .nav-link.active").invoke("text").then((text) => expect(text.trim()).to.eq("Deposits"));
        cy.get("#setLandingPage").click();
        cy.get("#setLandingPage").should("be.disabled");
        cy.visit("dashboard");
        cy.location("pathname").should("match", /\/finance\/deposit\/search$/);
        cy.visit("v2/painel");
        cy.get("#setLandingPage").click();
        cy.get("#setLandingPage").should("be.disabled");
    });

    it("sends the Dashboard link to the new main dashboard on the very next click", () => {
        cy.setupFinanceOnlySession();
        cy.visit("finance/");
        cy.get("#setLandingPage").click();
        cy.get("#setLandingPage").should("be.disabled");
        cy.contains("#sidebar .nav-link", /^\s*Dashboard\s*$/).click();
        cy.location("pathname").should("match", /\/finance\/?$/);
        cy.visit("v2/painel");
        cy.get("#setLandingPage").click();
        cy.get("#setLandingPage").should("be.disabled");
        cy.contains("#sidebar .nav-link", /^\s*Dashboard\s*$/).click();
        cy.location("pathname").should("match", /\/v2\/painel$/);
    });

    it("lets a user set their dashboard settings from /account/ and applies them", () => {
        const choose = (id, setting, value) => {
            cy.intercept("POST", `**/setting/${setting}`).as(setting);
            cy.get(id).select(value);
            cy.wait(`@${setting}`);
            cy.visit("account/#tab-appearance");
            cy.get(id).should("have.value", value);
        };
        cy.setupFinanceOnlySession();
        cy.visit("account/#tab-appearance");
        cy.get("#settingLanding option").should("have.length.gte", 3);
        choose("#settingLanding", "ui.landing", "finance");
        choose("#settingFinanceRange", "ui.dashboard.finance.range", "days:90");
        cy.visit("dashboard");
        cy.location("pathname").should("match", /\/finance\/?$/);
        cy.get("#finance-range").should("have.value", "days:90");
        cy.visit("account/#tab-appearance");
        choose("#settingLanding", "ui.landing", "painel");
        choose("#settingFinanceRange", "ui.dashboard.finance.range", "fy");
    });

    it("falls back to Início when the saved dashboard is no longer allowed", () => {
        cy.setupFinanceOnlySession();
        cy.visit("people/dashboard");
        cy.window().then((win) =>
            cy.request({ method: "POST", url: `/api/user/${win.CRM.userId}/setting/ui.landing`, body: { value: "groups" } }),
        );
        cy.visit("dashboard");
        cy.location("pathname").should("match", /\/v2\/painel$/);
        resetLanding();
    });
});
