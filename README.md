# Brasil Dash

Aplicação Laravel da [Brasil Dash](https://brasildash.com.br), reunindo o site institucional, a administração de serviços e projetos, pagamentos e os módulos Dash Cortes e DashSports.

## Módulos e endereços

| Área | Endereço | Função |
| --- | --- | --- |
| Site principal | / | Apresentação, portfólio, serviços e contato |
| Administração Dash | /dashboard | Gestão de projetos e serviços, com permissão administrativa |
| Pagamentos | /pagamentos | Produtos, checkout e pedidos |
| Dash Cortes | /dashcortes | Estabelecimentos, agenda, clientes, assinaturas e suporte |
| DashSports | /dashsports | Professores, alunos, turmas, modalidades, partidas e campeonatos |

Os módulos compartilham a aplicação Laravel, o banco configurado e a APP_KEY. As contas da Dash, do Dash Cortes e do DashSports têm autenticação própria. O Dash Cortes usa tabelas dashcortes_*; o DashSports usa dashsports_*.

## Tecnologias

- PHP 8.3 ou superior e Laravel 13.
- Composer para dependências PHP.
- Node.js compatível com Vite 7 e npm para os assets do site principal.
- Blade, Tailwind CSS, Alpine.js e Vite no site principal.
- SQLite na configuração de exemplo.
- Asaas para os fluxos de pagamento configurados na aplicação.

## Instalação local

Em uma instalação nova:

    composer install
    php -r "file_exists('.env') || copy('.env.example', '.env');"

Configure o .env com a URL local, banco, e-mail e integrações necessárias. Para SQLite, crie o arquivo antes das migrations:

    php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
    php artisan key:generate
    php artisan migrate
    npm ci
    npm run build
    php artisan serve

A geração da APP_KEY é somente para uma instalação nova. Em uma instalação existente, preserve a chave e o .env.

Para desenvolvimento do frontend, execute npm run dev em outro terminal. O Herd também pode servir o projeto localmente.

## Contas e primeiro acesso

### Dash principal

Cadastre a conta em /register e atribua a permissão administrativa pelo terminal:

    php artisan user:make-admin seu-email@exemplo.com

### Dash Cortes

- Cadastro de estabelecimento: /dashcortes/empresa/cadastro
- Login da equipe: /dashcortes/login
- Administração: /dashcortes/admin
- Vitrine: /dashcortes/{slug}

Para criar o administrador do módulo:

    php artisan dashcortes:admin seu-email@exemplo.com

Configuração de assinaturas, Asaas, webhooks e scheduler: [guia do Dash Cortes](docs/dashcortes-deploy.md).

### DashSports

- Apresentação: /dashsports
- Cadastro de professor: /dashsports/professor/cadastro
- Login de professor: /dashsports/professor/login
- Painel de professor: /dashsports/professor/dashboard
- Login de aluno: /dashsports/aluno/login
- Painel de aluno: /dashsports/aluno/dashboard

Os professores cadastram os alunos pelo painel de participantes. O módulo mantém o modelo original de uma organização compartilhada: todos os professores administram as mesmas turmas e campeonatos. Não há isolamento entre escolas.

Os painéis com atualização automática consultam o servidor a cada 15 segundos, com autenticação. Esta integração não exige Reverb ou WebSocket. Os arquivos ficam em public/dashsports-assets.

Detalhes: [guia do DashSports](docs/dashsports-deploy.md).

## Atualização de uma instalação existente

Confirme que a versão desejada já foi enviada ao GitHub e faça backup consistente do banco e dos uploads antes de atualizar. Na pasta da aplicação:

    git pull --ff-only origin main
    composer install --no-dev --prefer-dist --optimize-autoloader
    php artisan config:clear
    php artisan migrate --force
    php artisan route:clear
    php artisan view:clear

Pare se algum comando falhar. Se houver alterações no frontend principal, gere os assets com npm ci e npm run build no ambiente de build e publique public/build.

A integração do DashSports acrescenta 12 migrations para tabelas próprias e não requer novas dependências ou novo build do Vite. Inclua public/dashsports-assets na publicação.

Preserve o .env, a APP_KEY, o banco e o .htaccess da hospedagem. Não use migrate:fresh em uma instalação com dados. O servidor deve encaminhar as requisições para public/index.php.

Em produção, configure APP_ENV=production, APP_DEBUG=false e APP_URL=https://brasildash.com.br, sem acrescentar os caminhos dos módulos. As credenciais reais de banco, e-mail e pagamentos ficam no .env e não devem ser enviadas ao Git.

O Dash Cortes utiliza o scheduler; mantenha a execução de php artisan schedule:run a cada minuto, conforme seu guia. Inclua storage/app/private/dashcortes/fotos-lojas nos backups.

## Sitemap e publicação

O sitemap inclui /dashsports e pode ser consultado em /sitemap.xml. A rota administrativa /gerar-sitemap atualiza o arquivo estático public/sitemap.xml.

Alterações locais, envio ao GitHub e implantação no servidor são etapas distintas. A presença de código neste projeto não confirma que ele já esteja no domínio público.

## Verificação

    php artisan test
    php artisan test tests/Feature/DashCortesIntegrationTest.php
    php artisan test tests/Feature/DashSports
    php artisan route:list --path=dashcortes
    php artisan route:list --path=dashsports

Os testes usam SQLite em memória. A cobertura inclui autenticação, permissões, isolamento de contas, agendamentos e suporte do Dash Cortes, além de partidas, campeonatos, rankings e notificações do DashSports. Credenciais e serviços externos reais precisam de validação no ambiente de implantação.
