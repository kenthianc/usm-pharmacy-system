async (page) => {
    const base = 'http://127.0.0.1:8876';
    const evidence = 'docs/qa/evidence/';
    const roles = /* QA_SESSION_CREDENTIALS */ {};
    const result = {};

    async function visit(path) {
        return page.goto(base + path, { waitUntil: 'domcontentloaded' });
    }

    async function login(role) {
        await page.context().clearCookies();
        await visit('/login');
        await page.getByLabel('Institutional Email').fill(roles[role][0]);
        await page.getByLabel('Password', { exact: true }).fill(roles[role][1]);
        await Promise.all([
            page.waitForURL(base + roles[role][2], { waitUntil: 'domcontentloaded' }),
            page.getByRole('button', { name: 'Sign In to Portal' }).click(),
        ]);
    }

    await login('admission');
    await visit('/admission/beds');
    const filterResult = {};
    for (const filter of ['occupied', 'maintenance']) {
        await page.locator(`a[href*="status=${filter}"]`).first().click();
        await page.waitForURL(url => url.searchParams.get('status') === filter);
        filterResult[filter] = await page.locator('h4:visible').allTextContents();
    }
    await page.screenshot({ path: evidence + 'admission-bed-filter.png' });
    await visit('/admission/patients?search=QA-EMPLOYEE');
    const admissionLink = page.locator('a[href*="/admission/admit/"]').first();
    await admissionLink.click();
    const form = page.locator('form[action$="/admission/admit"]');
    await form.locator('[name="respiratory_status"]').selectOption('Infectious Respiratory Case (Isolation Required)');
    const bed = form.locator('[name="bed_id"]');
    const emergencyOption = bed.locator('option').filter({ hasText: /ER-Bay 1.*Bed 03/ }).first();
    const emergencyValue = await emergencyOption.getAttribute('value');
    const emergencySelectable = await emergencyOption.isEnabled();
    await bed.selectOption(emergencyValue);
    await form.locator('[name="chief_complaint"]').fill('QA synthetic isolation workflow');
    await form.locator('[name="endorsement_notes"]').fill('QA isolation control check');
    await Promise.all([
        page.waitForURL(base + '/admission', { waitUntil: 'domcontentloaded' }),
        form.locator('button[type="submit"]').click(),
    ]);
    result.admission = {
        statusFilterBedCards: filterResult,
        infectiousEmergencyBedEnabled: emergencySelectable,
        infectiousEmergencyBedValue: emergencyValue,
        savedPage: await page.title(),
    };

    await login('nurse');
    result.nurse = {
        navigation: await page.locator('nav a:visible').allTextContents(),
    };
    await visit('/nurse/chart/11/medication-summary');
    await page.screenshot({ path: evidence + 'nurse-medication-summary.png' });
    const summary = await page.locator('body').innerText();
    result.nurse.medicationSummary = {
        batch: summary.includes('BATCH-PCM-2026A'),
        medicine: summary.includes('Paracetamol'),
        unitPrice: /unit price/i.test(summary),
        dateLabel: /date/i.test(summary),
        hasPrintButton: await page.getByRole('button', { name: /print/i }).count(),
    };
    await page.pdf({ path: evidence + 'nurse-medication-summary.pdf', format: 'A4' });

    await login('pharmacist');
    const queue = await page.locator('body').innerText();
    const rxPage = await visit('/pos/3');
    const dossier = await page.locator('body').innerText();
    result.pharmacy = {
        queueShowsFifo: /FIFO Priority/i.test(queue),
        queueButtons: await page.getByRole('button').allTextContents().then(text => text
            .map(entry => entry.trim()).filter(entry => /all|outpatient|inpatient|dossier|allerg/i.test(entry))),
        prescriptionPageStatus: rxPage.status(),
        allergyLabel: /allerg/i.test(dossier),
    };
    await visit('/pos');
    await page.getByRole('button', { name: /Point of Sale|Counter & OTC Sale|OTC Terminal/i }).first().click();
    const pos = await page.locator('body').innerText();
    result.pharmacy.cashTenderLabel = /cash tender|cash received|change due/i.test(pos);
    await visit('/inventory/risk-engine');
    const stockTab = page.getByRole('button', { name: /Stockout Risk/i }).first();
    if (await stockTab.count()) {
        await stockTab.click();
    }
    const risk = await page.locator('body').innerText();
    result.pharmacy.risk = {
        selectors: await page.locator('select:visible').allTextContents(),
        riskTabs: await page.getByRole('button', { name: /stockout|expiry|overview/i }).allTextContents(),
        tierFilterControls: await page.getByRole('button', { name: /^(High|Moderate|Low)( Risk)?$/i }).count(),
        DOH: /DOH|days.on.hand/i.test(risk),
    };
    await page.screenshot({ path: evidence + 'risk-hub.png' });

    await login('admin');
    await visit('/admin/audit-logs');
    result.admin = { auditFilterFields: await page.locator('select:visible').evaluateAll(
        fields => fields.map(field => field.name),
    ) };
    await visit('/admin/reports');
    result.admin.reportHasPrint = await page.getByRole('button', { name: /print|pdf/i }).count();
    await page.pdf({ path: evidence + 'admin-print-report.pdf', format: 'A4' });
    return result;
}
