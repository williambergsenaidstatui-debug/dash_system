@if(session('dashcortes_acesso_suporte'))
    <aside class="aviso-acesso-suporte" role="status" data-expira-em="{{ session('acesso_suporte.expira_em') }}">
        <span>Você está acessando esta conta para suporte. O acesso termina em <strong data-contagem>10:00</strong>.</span>
        <form method="post" action="{{ route('dashcortes.acesso-suporte.encerrar') }}">
            @csrf
            <button type="submit">Voltar ao admin agora</button>
        </form>
    </aside>
    <style>
        .aviso-acesso-suporte{position:fixed;top:0;left:0;right:0;z-index:10000;box-sizing:border-box;width:100%;display:flex;justify-content:center;align-items:center;gap:1rem;flex-wrap:wrap;padding:.7rem 1rem;background:#fff2cc;color:#342500;border-bottom:2px solid #b7791f;font:600 14px/1.4 system-ui,sans-serif}
        .aviso-acesso-suporte form{margin:0}.aviso-acesso-suporte button{padding:.45rem .75rem;border:0;border-radius:.35rem;background:#342500;color:white;font:inherit;cursor:pointer}
        @media(max-width:900px){.aviso-acesso-suporte{position:relative;z-index:0;justify-content:flex-start;gap:.5rem}.aviso-acesso-suporte button{min-height:44px}}
    </style>
    <script>
        (() => {
            const aviso = document.querySelector('.aviso-acesso-suporte');
            if (!aviso) return;
            const fim = Number(aviso.dataset.expiraEm) * 1000;
            const relogio = aviso.querySelector('[data-contagem]');
            let intervalo = null;
            const reservarEspaco = () => {
                document.body.style.paddingTop = getComputedStyle(aviso).position === 'fixed' ? `${aviso.offsetHeight}px` : '';
            };
            const encerrar = () => aviso.querySelector('form').requestSubmit();
            const atualizar = () => {
                const segundos = Math.max(0, Math.ceil((fim - Date.now()) / 1000));
                relogio.textContent = `${Math.floor(segundos / 60)}:${String(segundos % 60).padStart(2, '0')}`;
                if (segundos === 0) {
                    window.clearInterval(intervalo);
                    encerrar();
                }
            };
            reservarEspaco();
            window.addEventListener('resize', reservarEspaco);
            atualizar();
            intervalo = window.setInterval(atualizar, 1000);
        })();
    </script>
@endif
