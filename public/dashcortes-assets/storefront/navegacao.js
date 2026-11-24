const menuLoja = document.querySelector('.store-menu');
const telaMobile = window.matchMedia('(max-width: 800px)');

if (menuLoja) {
    const ajustarMenu = () => {
        menuLoja.open = !telaMobile.matches;
    };

    ajustarMenu();
    telaMobile.addEventListener('change', ajustarMenu);

    menuLoja.addEventListener('click', (evento) => {
        if (telaMobile.matches && evento.target.closest('a')) menuLoja.open = false;
    });

    document.addEventListener('click', (evento) => {
        if (telaMobile.matches && !menuLoja.contains(evento.target)) menuLoja.open = false;
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && telaMobile.matches && menuLoja.open) {
            menuLoja.open = false;
            menuLoja.querySelector('summary').focus();
        }
    });
}
