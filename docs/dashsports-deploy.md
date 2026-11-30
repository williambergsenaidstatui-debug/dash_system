# DashSports dentro da Dash

O projeto do arquivo Paulo-main.zip foi integrado ao Laravel da Dash. A página principal fica em https://brasildash.com.br/dashsports; todos os formulários, painéis e links do módulo usam esse prefixo. O site principal e o Dash Cortes continuam nas suas rotas.

## Publicação

Depois de enviar os arquivos desta integração ao servidor, faça um backup consistente do banco e execute na pasta da aplicação:

    php artisan migrate --force
    php artisan config:clear
    php artisan route:clear
    php artisan view:clear

As 12 migrations criam e configuram somente tabelas dashsports_*. Não execute migrate:fresh. Preserve o .env, a APP_KEY e o .htaccess da aplicação principal. Mantenha APP_URL=https://brasildash.com.br, sem o sufixo /dashsports.

O módulo não acrescenta dependências Composer ou NPM e não exige um novo build do Vite. Inclua public/dashsports-assets na publicação. As páginas mantêm Bootstrap e ícones via CDN, como no projeto original.

## Acessos

- Apresentação: /dashsports
- Cadastro de professor: /dashsports/professor/cadastro
- Login de professor: /dashsports/professor/login
- Painel de professor: /dashsports/professor/dashboard
- Login de aluno: /dashsports/aluno/login
- Painel de aluno: /dashsports/aluno/dashboard
- Apresentação do projeto: /dashsports/paulao

Professores cadastram alunos no painel de participantes. As contas de professores e alunos usam autenticação própria e não dão acesso administrativo à Dash ou ao Dash Cortes. Sair do DashSports preserva as sessões dos outros módulos.

O comportamento original é de uma escola/organização compartilhada: todos os professores cadastrados administram as mesmas turmas e campeonatos. Não há isolamento de dados entre escolas. O cadastro público de professores foi mantido conforme o projeto recebido.

As turmas padrão do projeto são criadas pelas migrations. O ZIP não contém banco com usuários e partidas para importar; cadastros de outra instalação devem ser migrados separadamente.

## Atualização dos painéis

O ZIP usava Laravel Reverb. Nesta integração, notificações do aluno, jogos e ranking da sua sala, ranking de alunos e resumo do placar individual são atualizados por consultas autenticadas a cada 15 segundos. Não é necessário configurar WebSocket ou um processo adicional na hospedagem. Abas ocultas pausam as consultas; formulários de pontuação não são substituídos, preservando edições em andamento.

## Endereço e Google

A página inicial do DashSports tem URL canônica e consta no /sitemap.xml dinâmico. Caso o servidor publique um arquivo public/sitemap.xml estático, gere-o novamente pela rota administrativa /gerar-sitemap após a publicação. A integração prepara o endereço no site; a publicação no servidor e a indexação do Google são etapas externas e não são executadas automaticamente pela alteração local.

## Verificações

    php artisan test
    php artisan route:list --path=dashsports

Os testes usam banco em memória e cobrem os fluxos originais de modalidades, participantes, partidas, pontuação, cartões, campeonatos e rankings, além de páginas públicas, prefixo, login/logout, separação de sessões, permissões de alunos, limite de tentativas e isolamento de notificações.
