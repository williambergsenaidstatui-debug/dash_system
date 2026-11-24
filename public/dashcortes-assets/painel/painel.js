const copiar = document.querySelector('#copiar-link');
copiar?.addEventListener('click', async () => {
    const link = document.querySelector('#link-publico');
    const status = document.querySelector('#copiar-status');
    try {
        await navigator.clipboard.writeText(link.value);
        status.textContent = 'Link copiado.';
    } catch {
        link.focus();
        link.select();
        status.textContent = 'Link selecionado. Copie para compartilhar.';
    }
});

const menuPainel = document.querySelector('#menu-painel');
const abrirMenu = document.querySelector('[data-menu-abrir]');
const fecharMenu = document.querySelectorAll('[data-menu-fechar]');
const fundoMenu = document.querySelector('.sidebar-fundo');
const conteudoPainel = document.querySelector('#conteudo');
const mobilePainel = window.matchMedia('(max-width: 900px)');

function definirMenu(aberto, devolverFoco = false) {
    const mostrar = aberto && mobilePainel.matches;
    document.body.classList.toggle('menu-aberto', mostrar);
    abrirMenu.setAttribute('aria-expanded', String(mostrar));
    menuPainel.inert = mobilePainel.matches && !mostrar;
    conteudoPainel.inert = mostrar;
    fundoMenu.hidden = !mostrar;
    if (mostrar) menuPainel.querySelector('.sidebar-fechar').focus();
    else if (devolverFoco && mobilePainel.matches) abrirMenu.focus();
}

if (menuPainel && abrirMenu && fundoMenu && conteudoPainel) {
    abrirMenu.addEventListener('click', () => definirMenu(true));
    fecharMenu.forEach((controle) => controle.addEventListener('click', () => definirMenu(false, true)));
    document.addEventListener('keydown', (evento) => {
        if (!document.body.classList.contains('menu-aberto')) return;
        if (evento.key === 'Escape') {
            definirMenu(false, true);
            return;
        }
        if (evento.key === 'Tab') {
            const focaveis = [...menuPainel.querySelectorAll('a[href], button:not(:disabled)')];
            const primeiro = focaveis[0];
            const ultimo = focaveis.at(-1);
            if (evento.shiftKey && document.activeElement === primeiro) {
                evento.preventDefault();
                ultimo.focus();
            } else if (!evento.shiftKey && document.activeElement === ultimo) {
                evento.preventDefault();
                primeiro.focus();
            }
        }
    });
    mobilePainel.addEventListener('change', () => definirMenu(false, menuPainel.contains(document.activeElement)));
    window.addEventListener('pageshow', (evento) => {
        if (evento.persisted) definirMenu(false, true);
    });
    definirMenu(false);
    document.body.classList.add('menu-pronto');
}

document.querySelectorAll('[data-lista]').forEach((lista) => {
    const itens = lista.querySelector('[data-itens]');
    const adicionar = lista.querySelector('[data-adicionar]');
    const vazio = lista.querySelector('[data-vazio]');
    const template = lista.querySelector('template');
    let indice = Date.now();

    const atualizar = () => {
        vazio.hidden = itens.childElementCount > 0;
        adicionar.disabled = itens.childElementCount >= Number(lista.dataset.limite);
    };

    adicionar.addEventListener('click', () => {
        const item = template.content.cloneNode(true);
        const campos = item.querySelectorAll('input');
        campos.forEach((campo) => {
            campo.name = campo.name.replace('__indice__', String(indice));
        });
        indice += 1;
        itens.append(item);
        campos[0].focus();
        atualizar();
    });

    itens.addEventListener('click', (evento) => {
        const remover = evento.target.closest('[data-remover]');
        if (remover) {
            remover.closest('[data-item]').remove();
            atualizar();
            adicionar.focus();
        }
    });

    atualizar();
});

document.querySelectorAll('[data-herdar]').forEach((herdar) => {
    const horarios = herdar.form.querySelector('[data-horarios]');
    const atualizar = () => {
        horarios.hidden = herdar.checked;
        horarios.querySelectorAll('input').forEach((campo) => { campo.disabled = herdar.checked; });
    };

    herdar.addEventListener('change', atualizar);
    atualizar();
});

document.querySelectorAll('[data-foco-x], [data-foco-y]').forEach((campo) => campo.addEventListener('input', () => {
    const eixo = campo.hasAttribute('data-foco-x') ? 'x' : 'y';
    campo.form.querySelector(`[data-foco-${eixo}-valor]`).textContent = `${campo.value}%`;
}));

document.querySelectorAll('[data-galeria-painel]').forEach((galeria) => galeria.addEventListener('click', (evento) => {
    const botao = evento.target.closest('[data-mover-foto]');
    if (!botao) return;
    const foto = botao.closest('[data-galeria-item]');
    const vizinha = botao.dataset.moverFoto === 'cima' ? foto.previousElementSibling : foto.nextElementSibling;
    if (!vizinha) return;
    if (botao.dataset.moverFoto === 'cima') galeria.insertBefore(foto, vizinha);
    else galeria.insertBefore(vizinha, foto);
}));

const editorCores = document.querySelector('[data-cores-vitrine]');
if (editorCores) {
    const destaque = editorCores.querySelector('[name="cor"]');
    const fundo = editorCores.querySelector('[name="cor_fundo"]');
    const corTexto = editorCores.querySelector('[name="cor_texto"]');
    const aviso = editorCores.querySelector('#contraste-cores');
    const salvar = editorCores.querySelector('button[type="submit"]');
    const campos = [destaque, fundo, corTexto];
    const previa = editorCores.querySelector('[data-previa-cores]');
    const restaurar = editorCores.querySelector('[data-restaurar-cores]');
    const preto = '#000000';
    const branco = '#ffffff';

    // Mesmo cálculo usado pelo tema publicado em CoresVitrine.
    const canais = (hex) => hex.slice(1).match(/../g).map(canal => parseInt(canal, 16));
    const misturar = (origem, destino, peso) => {
        const coresDestino = canais(destino);
        return '#' + canais(origem).map((canal, indice) => Math.round(canal * (1 - peso) + coresDestino[indice] * peso)
            .toString(16).padStart(2, '0')).join('');
    };
    const luminancia = (hex) => {
        const [r, g, b] = canais(hex).map(canal => {
            const valor = canal / 255;
            return valor <= .04045 ? valor / 12.92 : ((valor + .055) / 1.055) ** 2.4;
        });
        return .2126 * r + .7152 * g + .0722 * b;
    };
    const contraste = (a, b) => {
        const primeira = luminancia(a) + .05;
        const segunda = luminancia(b) + .05;
        return Math.max(primeira, segunda) / Math.min(primeira, segunda);
    };
    const textoSobre = (cor) => contraste(cor, preto) >= contraste(cor, branco) ? preto : branco;

    function atualizarPrevia() {
        const cor = destaque.value;
        const base = fundo.value;
        let painel = '#e9dece';
        let texto = '#191715';
        let apoio = '#625c52';
        let link = '#343c2f';
        let textoBotao = '#f0e6d6';
        const contrasteValido = contraste(corTexto.value, base) >= 4.5;
        const personalizada = campos.some(campo => campo.value !== campo.dataset.padrao);
        aviso.hidden = contrasteValido;
        salvar.disabled = !contrasteValido;
        if (personalizada) {
            texto = contrasteValido ? corTexto.value : textoSobre(base);
            painel = misturar(base, texto, .05);
            if (contraste(painel, texto) < 4.5) {
                painel = base;
            }
            const comContraste = (tom) => {
                for (let peso = 0; peso < 1; peso += .1) {
                    const candidata = misturar(tom, texto, peso);
                    if (contraste(candidata, base) >= 4.5 && contraste(candidata, painel) >= 4.5) return candidata;
                }
                return texto;
            };
            apoio = comContraste(misturar(texto, base, .27));
            link = comContraste(cor);
            textoBotao = contraste(texto, cor) >= 4.5 ? texto : textoSobre(cor);
        }

        const estilos = {
            '--bg': base, '--accent': cor, '--panel': painel, '--text': texto, '--muted': apoio,
            '--accent-text': link, '--on-accent': textoBotao, 'color-scheme': textoSobre(base) === preto ? 'light' : 'dark',
        };
        for (const [propriedade, valor] of Object.entries(estilos)) previa.style.setProperty(propriedade, valor);
        for (const campo of campos) campo.closest('label').querySelector('output').textContent = campo.value.toUpperCase();
        restaurar.disabled = !personalizada;
    }

    editorCores.addEventListener('input', atualizarPrevia);
    restaurar.addEventListener('click', () => {
        for (const campo of campos) campo.value = campo.dataset.padrao;
        atualizarPrevia();
        destaque.focus();
    });
    restaurar.hidden = false;
    atualizarPrevia();
}
