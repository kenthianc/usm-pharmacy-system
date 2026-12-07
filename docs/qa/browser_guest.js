async (page) => {
    const base = 'http://127.0.0.1:8876';
    const evidence = 'docs/qa/evidence/';
    await page.goto(base + '/medicines', { waitUntil: 'domcontentloaded' });
    const search = page.locator('#searchInput');
    const catalogue = {};
    for (const term of ['Paracetamol', 'Amoxicillin', 'Azithromycin', 'QA no matching product']) {
        await search.fill(term);
        catalogue[term] = await page.locator('.product-card:visible').allTextContents();
    }
    await search.fill('Amoxicillin');
    await page.screenshot({ path: evidence + 'guest-catalogue.png' });
    await page.goto(base + '/', { waitUntil: 'domcontentloaded' });
    const input = page.locator('#heroInput');
    const send = page.locator('.chatbot-send-btn');
    const counter = page.locator('#guestCountText');
    const responses = [];
    for (let i = 0; i < 15; i++) {
        const prompt = [
            'Magkano ang Paracetamol 500mg?',
            'What discounts apply for students, senior citizens, and PWD?',
            'I have chest pain',
            'I have a mild fever, what medicine should I take?',
        ][i] ?? 'What are the USM Infirmary and OPD clinic hours?';
        await input.fill(prompt);
        const responsePromise = i === 2 ? null : page.waitForResponse(response =>
            response.url() === base + '/chatbot/message' && response.request().method() === 'POST',
        );
        await send.click();
        if (responsePromise) {
            const response = await responsePromise;
            const reply = await response.json();
            responses.push({ number: i + 1, status: response.status(), source: reply.source });
        } else {
            const alert = page.locator('.emergency-triage-card');
            await alert.waitFor();
            responses.push({ number: i + 1, emergencyCard: await alert.innerText() });
            await page.screenshot({ path: evidence + 'guest-emergency.png' });
        }
    }
    const result = {
        catalogue: Object.fromEntries(Object.entries(catalogue).map(([term, cards]) =>
            [term, cards.map(text => text.replace(/\s+/g, ' ').trim())],
        )),
        chat: {
            responses,
            remainingText: await counter.textContent(),
            inputDisabled: await input.isDisabled(),
            sendDisabled: await send.isDisabled(),
        },
    };
    await page.screenshot({ path: evidence + 'guest-cap.png' });
    await page.reload({ waitUntil: 'domcontentloaded' });
    result.chat.disabledAfterReload = await input.isDisabled();
    return result;
}
