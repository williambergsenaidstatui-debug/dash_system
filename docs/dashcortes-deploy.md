# DashCortes dentro da Dash

A aplicação usa o mesmo Laravel e `.env` da Dash. O site principal continua em `/`; a DashCortes atende `/dashcortes` e os arquivos estáticos ficam em `/dashcortes-assets`. Não copie outro projeto para dentro de `public` e não substitua o `.env` ou a `APP_KEY` da Dash.

## Atualização no servidor

Após enviar esta integração ao GitHub, faça um backup consistente do banco e dos arquivos enviados. Na pasta `dash_system`, execute:

```bash
git pull --ff-only origin main
php artisan migrate --force
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

Pare se algum comando falhar. As migrations criam tabelas `dashcortes_*` no banco já configurado. Não usam `migrate:fresh`, não alteram a tabela `users` da Dash e não importam dados do SQLite incluído no ZIP. O módulo não acrescenta dependências Composer ou NPM; seu CSS, JavaScript e imagens já ficam em `public/dashcortes-assets`.

Mantenha o `.htaccess` específico da hospedagem. As URLs novas usam o mesmo `public/index.php` do site, sem necessidade de outro domínio.

## Primeiro acesso

- Apresentação: `https://brasildash.com.br/dashcortes`
- Cadastro de estabelecimento: `/dashcortes/empresa/cadastro`
- Login da equipe: `/dashcortes/login`
- Administração: `/dashcortes/admin`
- Vitrine de cada estabelecimento: `/dashcortes/{slug}`

Crie o administrador com o comando abaixo. A senha é solicitada no terminal e não fica no histórico do shell:

```bash
php artisan dashcortes:admin seu-email@exemplo.com
```

As contas da Dash e da DashCortes são separadas, mesmo quando usam o mesmo e-mail. O cadastro de estabelecimento cria uma assinatura pendente; o administrador pode liberar acesso manualmente ou configurar cobrança. Para aparecer publicamente, a loja também precisa ser publicada no painel.

## Configuração no mesmo `.env`

`DB_*`, `MAIL_*` e `APP_KEY` são compartilhados. Mantenha `APP_URL=https://brasildash.com.br`, sem acrescentar `/dashcortes`.

```dotenv
DASHCORTES_RECEBIMENTO=direto
DASHCORTES_MENSALIDADE_CENTAVOS=5000
DASHCORTES_PRIVACIDADE_EMAIL=contato@brasildash.com.br
```

O valor padrão da mensalidade é R$ 50,00, como no projeto original, e pode ser ajustado no painel administrativo. `direto` permite que cada estabelecimento conecte a própria conta Asaas para receber seus agendamentos. A conta da plataforma recebe as mensalidades.

Por padrão a plataforma reutiliza `ASAAS_ACCESS_TOKEN` (ou `ASAAS_API_KEY`), `ASAAS_ENV`, as URLs e `ASAAS_WEBHOOK_TOKEN` da Dash. Para usar uma conta ou ambiente diferente, defina `DASHCORTES_ASAAS_API_KEY`, `DASHCORTES_ASAAS_URL` e `DASHCORTES_ASAAS_WEBHOOK_TOKEN`. O ambiente da URL deve corresponder à chave. Não defina overrides vazios se quiser herdar a configuração existente.

Cadastre um webhook adicional no Asaas apontando para `https://brasildash.com.br/dashcortes/webhooks/asaas`, com o token correspondente. Preserve o webhook usado pelo módulo de pagamentos da Dash. Confirme também os webhooks das contas dos estabelecimentos que receberão pagamentos online.

Configure o scheduler do Laravel no servidor, ajustando o caminho e o executável PHP:

```cron
* * * * * cd /caminho/dash_system && php artisan schedule:run >> /dev/null 2>&1
```

`dashcortes:conciliar` verifica cobranças pendentes e expira reservas a cada cinco minutos. Confira `php artisan schedule:list`. Pagamentos e e-mails reais dependem das credenciais do servidor e devem ser conferidos antes de abrir cadastros ao público.

## Dados do projeto original

O `.env`, o banco SQLite e arquivos de runtime do ZIP não são incorporados ao Git. Se houver clientes ou agendamentos reais na instalação antiga, faça uma migração de dados separada, preservando IDs e vínculos. Chaves Asaas criptografadas no banco antigo dependem da `APP_KEY` antiga e precisam ser recriptografadas ou reconectadas; não troque a `APP_KEY` da Dash.

As novas fotos são armazenadas no disco privado em `storage/app/private/dashcortes/fotos-lojas` e entregues por rotas com controle de acesso. Inclua esse diretório nos backups.

## Verificações

```bash
php artisan test
php artisan route:list --path=dashcortes
```

Os testes de integração usam banco em memória e cobrem páginas, cadastro, separação de contas, login/logout, recuperação de senha, agendamento, isolamento de reservas, suporte e autenticação do webhook.
