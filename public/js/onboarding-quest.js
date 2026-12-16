// Sign-up quest: one question per screen, progress and XP that fill as people answer.
(function () {
    const quest = document.querySelector('[data-quest]');
    if (!quest) return;

    const form = quest.querySelector('form');
    const steps = [...quest.querySelectorAll('[data-step]')];
    const bar = quest.querySelector('[data-quest-bar]');
    const stepLabel = quest.querySelector('[data-quest-step]');
    const xp = quest.querySelector('[data-quest-xp]');
    const search = quest.querySelector('[data-trade-search]');
    const other = quest.querySelector('#trade-other');
    const country = quest.querySelector('#setup-country');
    let current = 0;

    const copy = {
        artisan: ['What’s your trade?', 'Customers nearby search by trade and area, so this is how they find you.', 'Your trade', 'Next: a quick listing so customers can book you.'],
        freelancer: ['What’s your skill?', 'Tech, creative or professional: we’ll show gigs and jobs that match.', 'Your main skill', 'Next: your profile, then your first pitch.'],
        buyer: ['What do you need help with?', 'Optional. We’ll show you the right people first.', 'Help you need (optional)', 'Next: post your job free or browse people near you.'],
        earner: ['Where are you based?', 'We’ll show tasks you can do from where you are.', '', 'Next: pick your first paid task.'],
        task_creator: ['Where is your business?', 'We’ll suggest the right audience for your campaign.', '', 'Next: create your first campaign.'],
        digital_seller: ['Where are you based?', 'So buyers know where you are.', '', 'Next: publish your first product.'],
        growth_seller: ['What do you offer?', 'Helps businesses find your services.', 'Your main service', 'Next: create your first growth package.'],
    };

    quest.classList.add('sq-js');

    function path() {
        const checked = form.querySelector('input[name=path]:checked');
        return checked ? checked.value : null;
    }

    function earned() {
        let points = 0;
        if (path()) points += 20;
        if (!path()) return 0;
        if (form.querySelector('input[name=trade]:checked') || (other && other.value.trim()) || !copy[path()][2]) points += 15;
        if ((form.querySelector('#setup-city') || {}).value) points += 15;
        return Math.min(points, 50);
    }

    function show(index) {
        current = Math.max(0, Math.min(index, steps.length - 1));
        steps.forEach((step, i) => step.classList.toggle('is-active', i === current));
        bar.style.width = ((current + 1) / steps.length * 100) + '%';
        stepLabel.textContent = 'Step ' + (current + 1) + ' of ' + steps.length;
        xp.textContent = current === steps.length - 1 ? 50 : earned();
        const top = quest.getBoundingClientRect().top + window.scrollY - 80;
        if (window.scrollY > top) window.scrollTo({ top, behavior: 'smooth' });
    }

    function applyPath() {
        const p = path();
        const text = copy[p] || copy.freelancer;
        quest.querySelector('[data-trade-title]').textContent = text[0];
        quest.querySelector('[data-trade-sub]').textContent = text[1];
        quest.querySelector('[data-finish-text]').textContent = text[3];
        const tradeField = quest.querySelector('[data-trade-field]');
        tradeField.hidden = !text[2];
        quest.querySelector('[data-trade-label]').textContent = text[2] || '';
        filterTrades();
    }

    // Artisans see hands-on trades, online workers see online and professional skills; hirers see everything.
    function audience() {
        const p = path();
        if (p === 'artisan') return 'hands';
        if (p === 'freelancer' || p === 'growth_seller' || p === 'digital_seller') return 'online';
        return null;
    }

    function filterTrades() {
        const want = audience();
        const term = search ? search.value.trim().toLowerCase() : '';
        quest.querySelectorAll('[data-trade]').forEach((chip) => {
            const fits = !want || chip.dataset.audience === want;
            chip.hidden = !fits || (term !== '' && !chip.dataset.trade.includes(term));
            if (!fits) chip.querySelector('input').checked = false;
        });
        quest.querySelectorAll('[data-group]').forEach((group) => {
            let next = group.nextElementSibling, visible = false;
            while (next && !next.matches('[data-group]')) { if (!next.hidden) visible = true; next = next.nextElementSibling; }
            group.hidden = !visible;
        });
    }

    function syncCountry() {
        const ng = !country || country.value === 'NG';
        quest.querySelectorAll('[data-ng-only]').forEach((el) => { el.hidden = !ng; });
    }

    form.addEventListener('change', (event) => {
        if (event.target.name === 'path') {
            applyPath();
            event.target.closest('.sq-tile')?.classList.add('sq-pop');
            setTimeout(() => show(1), 260);
        }
        if (event.target.name === 'trade' && other) other.value = '';
        if (event.target === country) syncCountry();
        xp.textContent = earned();
    });

    quest.querySelectorAll('[data-next]').forEach((button) => button.addEventListener('click', () => {
        if (current === 0 && !path()) {
            steps[0].classList.add('sq-shake');
            setTimeout(() => steps[0].classList.remove('sq-shake'), 400);
            return;
        }
        show(current + 1);
    }));
    quest.querySelectorAll('[data-prev]').forEach((button) => button.addEventListener('click', () => show(current - 1)));

    if (search) {
        search.addEventListener('input', () => {
            filterTrades();
            const term = search.value.trim();
            if (other && term && !quest.querySelector('[data-trade]:not([hidden])')) other.value = term;
        });
    }
    if (other) other.addEventListener('input', () => {
        if (other.value.trim()) form.querySelectorAll('input[name=trade]').forEach((r) => { r.checked = false; });
        xp.textContent = earned();
    });

    applyPath();
    syncCountry();
    show(form.querySelector('.sq-error') && path() ? 1 : 0);
})();
