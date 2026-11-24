const form = document.querySelector('#agendamento');

if (form) {
    const services = [...form.querySelectorAll('input[name="servicos[]"]')];
    const stages = [...form.querySelectorAll('[data-stage]')];
    const steps = [...form.querySelectorAll('[data-step]')];
    const next = form.querySelector('#avancar');
    const back = form.querySelector('#voltar');
    const date = form.querySelector('#data');
    const dates = form.querySelector('#datas');
    const team = form.querySelector('#profissionais-reserva');
    const teamSelect = team.querySelector('select');
    const slots = form.querySelector('#vagas');
    const status = form.querySelector('#consulta');
    const professional = form.querySelector('#profissional');
    const start = form.querySelector('#inicio');
    const payment = form.querySelector('[data-formas-pagamento]');
    const free = form.querySelector('[data-pagamento-gratuito]');
    const currency = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
    const fullDate = new Intl.DateTimeFormat('pt-BR', { dateStyle: 'long', timeZone: 'UTC' });
    const weekday = new Intl.DateTimeFormat('pt-BR', { weekday: 'short', timeZone: 'UTC' });
    const storageKey = 'dashcortes:agendamento:' + new URL(form.action).pathname;
    const guest = form.dataset.guest === 'true';
    const customer = form.dataset.customer === 'true';
    const addServices = form.querySelector('[data-adicionar-servicos]');

    let stage = 0;
    let professionals = [];
    let pickedProfessional = null;
    let pickedAny = true;
    let pickedSlot = null;
    let controller;
    let submitting = false;
    let total = 0;

    const selectedServices = () => services.filter(input => input.checked);
    const labels = ['Escolher horário', 'Revisar agendamento', guest ? 'Entrar para confirmar' : 'Confirmar agendamento'];
    const selectedPayment = () => payment.querySelector('input:checked')?.value;
    const unavailablePayment = () => total > 0 && payment.dataset.disponivel !== 'true';

    function updateAction() {
        const online = stage === 2 && customer && total > 0 && ['pix', 'cartao'].includes(selectedPayment());
        next.firstChild.textContent = (online ? 'Reservar e pagar' : labels[stage]) + ' ';
        next.disabled = submitting || (stage === 0 && !selectedServices().length)
            || (stage === 1 && !pickedSlot) || (stage === 2 && ((!guest && !customer) || unavailablePayment()));
    }

    function renderSummary() {
        const selected = selectedServices();
        const eligible = selected.map(input => input.dataset.professionals.split(',').filter(Boolean))
            .reduce((common, ids) => common === null ? ids : common.filter(id => ids.includes(id)), null);
        for (const input of services) {
            const ids = input.dataset.professionals.split(',');
            input.disabled = !input.checked && eligible !== null
                && (selected.length >= 12 || !eligible.some(id => ids.includes(id)));
        }
        form.querySelector('[data-continuar-reserva]').hidden = selected.length === 0;
        const items = selected.map(input => {
            const item = document.createElement('li');
            const price = document.createElement('span');
            price.textContent = currency.format(Number(input.dataset.price) / 100);
            item.append(input.dataset.name, price);
            return item;
        });
        form.querySelector('#resumo-itens').replaceChildren(...items);
        form.querySelector('#resumo-vazio').hidden = items.length > 0;
        form.querySelector('#resumo-duracao').textContent = selected.reduce((sum, input) => sum + Number(input.dataset.minutes), 0) + ' min';
        total = selected.reduce((sum, input) => sum + Number(input.dataset.price), 0);
        form.querySelector('#resumo-total').textContent = currency.format(total / 100);
        form.querySelector('#servicos-escolhidos')?.replaceChildren(document.createTextNode(selected.map(input => input.dataset.name).join(' · ')));
        payment.hidden = payment.disabled = total === 0;
        free.hidden = total > 0;
        updateAction();
    }

    function showStage(index, focus = true) {
        stage = index;
        if (stage > 0) form.dataset.bookingOpen = 'true';
        else delete form.dataset.bookingOpen;
        document.body.classList.toggle('booking-open', stage > 0);
        stages.forEach((section, position) => section.hidden = position !== stage);
        steps.forEach((step, position) => {
            step.toggleAttribute('data-completed', position < stage);
            if (position === stage) step.setAttribute('aria-current', 'step');
            else step.removeAttribute('aria-current');
        });
        back.parentElement.hidden = stage === 0;
        if (focus) {
            if (stage === 0) form.scrollIntoView({ block: 'start' });
            else {
                form.scrollTop = 0;
                stages[stage].parentElement.scrollTop = 0;
            }
            stages[stage].querySelector('h2').focus({ preventScroll: true });
        }
        updateAction();
    }

    function choice(label, active, select) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'option';
        button.setAttribute('aria-pressed', String(active));
        button.textContent = label;
        button.addEventListener('click', select);
        return button;
    }

    function renderDates() {
        const anchor = new Date(form.dataset.today + 'T12:00:00Z');
        const selected = new Date(date.value + 'T12:00:00Z');
        if (selected > anchor) {
            const days = Math.floor((selected - anchor) / 86400000);
            anchor.setUTCDate(anchor.getUTCDate() + days - days % 7);
        }
        dates.replaceChildren(...Array.from({ length: 7 }, (_, index) => {
            const day = new Date(anchor);
            day.setUTCDate(day.getUTCDate() + index);
            const value = day.toISOString().slice(0, 10);
            const button = choice(String(day.getUTCDate()), date.value === value, () => {
                date.value = value;
                renderDates();
                loadSlots();
                dates.querySelector('[aria-pressed="true"]')?.focus();
            });
            const name = document.createElement('small');
            name.textContent = weekday.format(day).replace('.', '');
            button.prepend(name);
            button.setAttribute('aria-label', fullDate.format(day));
            return button;
        }));
    }

    function syncSelection() {
        professional.value = pickedProfessional?.id ?? '';
        start.value = pickedSlot?.inicio ?? '';
        updateAction();
    }

    function setActive(group, active) {
        for (const button of group.children) button.setAttribute('aria-pressed', String(button === active));
    }

    function renderSlots() {
        const availableSlots = pickedAny
            ? professionals.flatMap(person => person.vagas.map(slot => ({ ...slot, professional: person })))
                .sort((a, b) => a.inicio.localeCompare(b.inicio))
            : (pickedProfessional?.vagas ?? []).map(slot => ({ ...slot, professional: pickedProfessional }));
        const uniqueSlots = [...new Map(availableSlots.map(slot => [slot.inicio, slot])).values()];
        slots.replaceChildren(...uniqueSlots.map(slot => {
            const button = choice(slot.horario, pickedSlot?.inicio === slot.inicio, () => {
                pickedSlot = slot;
                pickedProfessional = slot.professional;
                setActive(slots, button);
                syncSelection();
            });
            return button;
        }));
        status.textContent = uniqueSlots.length
            ? 'Selecione um horário disponível.'
            : (pickedAny ? 'Nenhum profissional disponível para os serviços selecionados nesta data.' : 'Sem horários para este profissional nesta data.');
        syncSelection();
    }

    function renderProfessionals() {
        team.hidden = professionals.length <= 1;
        teamSelect.replaceChildren(
            new Option('Qualquer profissional', ''),
            ...professionals.map(person => new Option(person.nome, String(person.id))),
        );
        teamSelect.value = pickedAny ? '' : String(pickedProfessional.id);
        renderSlots();
    }

    teamSelect.addEventListener('change', () => {
        pickedProfessional = professionals.find(person => String(person.id) === teamSelect.value) ?? null;
        pickedAny = !pickedProfessional;
        pickedSlot = null;
        renderSlots();
    });
    async function loadSlots(previous) {
        const preferred = previous?.professional ?? (!pickedAny ? pickedProfessional?.id : null);
        controller?.abort();
        controller = new AbortController();
        const { signal } = controller;
        professionals = [];
        pickedProfessional = null;
        pickedSlot = null;
        team.hidden = true;
        slots.replaceChildren();
        syncSelection();

        if (!date.value || !date.checkValidity()) {
            status.textContent = 'Escolha uma data válida.';
            return;
        }

        const params = new URLSearchParams({ data: date.value });
        for (const input of selectedServices()) params.append('servicos[]', input.value);
        status.textContent = 'Consultando horários…';
        try {
            const response = await fetch(form.dataset.availability + '?' + params, { signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Não foi possível consultar os horários.');
            const data = await response.json();
            if (signal.aborted) return;
            professionals = data.profissionais;
            pickedProfessional = professionals.find(person => String(person.id) === String(preferred))
                ?? (professionals.length === 1 ? professionals[0] : null);
            pickedAny = !pickedProfessional;
            const allSlots = professionals.flatMap(person => person.vagas.map(slot => ({ ...slot, professional: person })));
            pickedSlot = allSlots.find(slot => slot.inicio === previous?.start
                && (!previous?.professional || String(slot.professional.id) === String(previous.professional))) ?? null;
            if (pickedSlot) { pickedProfessional = pickedSlot.professional; pickedAny = false; }
            renderProfessionals();
            if (previous?.start && !pickedSlot) {
                status.textContent = 'O horário escolhido não está mais disponível. Escolha outro horário.';
            }
            if (previous?.review && pickedSlot) review(false);
        } catch (error) {
            if (signal.aborted) return;
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.className = 'text-button';
            retry.textContent = 'Tentar novamente';
            retry.addEventListener('click', () => loadSlots(previous));
            status.replaceChildren('Não foi possível consultar os horários. ', retry);
        }
    }

    function review(focus = true) {
        form.querySelector('#revisao-servicos').textContent = selectedServices().map(input => input.dataset.name).join(', ');
        form.querySelector('#revisao-profissional').textContent = pickedProfessional.nome;
        form.querySelector('#revisao-horario').textContent = fullDate.format(new Date(date.value + 'T12:00:00Z')) + ' às ' + pickedSlot.horario;
        showStage(2, focus);
    }

    function snapshot() {
        return {
            services: selectedServices().map(input => input.value), date: date.value, professional: professional.value,
            start: start.value, payment: selectedPayment(), review: true,
        };
    }

    next.addEventListener('click', () => {
        if (stage === 0) {
            showStage(1);
            renderDates();
            loadSlots();
        } else if (stage === 1) {
            review();
        } else if (guest) {
            try { sessionStorage.setItem(storageKey, JSON.stringify(snapshot())); } catch {}
            window.location.assign(form.dataset.login);
        } else {
            form.requestSubmit();
        }
    });

    back.addEventListener('click', () => showStage(stage - 1));
    date.addEventListener('change', () => {
        renderDates();
        loadSlots();
    });
    for (const input of services) input.addEventListener('change', () => {
        renderSummary();
        if (input.checked && stage === 0) {
            showStage(1);
            renderDates();
            loadSlots();
        }
    });
    addServices?.addEventListener('click', () => showStage(0));
    form.querySelector('[data-continuar-reserva]').addEventListener('click', () => {
        showStage(1);
        renderDates();
        loadSlots();
    });
    payment.addEventListener('change', updateAction);

    form.addEventListener('submit', event => {
        if (stage !== 2 || !customer || !pickedSlot || submitting || unavailablePayment()) {
            event.preventDefault();
            return;
        }
        submitting = true;
        updateAction();
    });
    window.addEventListener('pageshow', () => {
        submitting = false;
        updateAction();
    });

    let previous;
    try {
        if (customer) previous = JSON.parse(sessionStorage.getItem(storageKey));
        if (previous) sessionStorage.removeItem(storageKey);
    } catch {}
    if (previous) {
        for (const input of services) input.checked = previous.services.includes(input.value);
        const restoredPayment = [...payment.querySelectorAll('input[type="radio"]')].find(input => input.value === previous.payment);
        if (restoredPayment && !restoredPayment.disabled) restoredPayment.checked = true;
        if (previous.date >= form.dataset.today) date.value = previous.date;
    } else if (start.value) {
        const selectedDate = new Intl.DateTimeFormat('sv-SE', { timeZone: 'America/Sao_Paulo' }).format(new Date(start.value));
        date.value = selectedDate >= form.dataset.today ? selectedDate : form.dataset.today;
        previous = { professional: professional.value, start: start.value, review: false };
    }
    renderSummary();
    if (previous && selectedServices().length) {
        showStage(1, false);
        renderDates();
        loadSlots(previous);
    }
}
