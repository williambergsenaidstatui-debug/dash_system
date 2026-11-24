@extends('dashcortes.legal.layout')

@section('title', 'Privacidade')

@section('content')
<h1>Aviso de Privacidade</h1>
<p><strong>Minuta atualizada em 17 de novembro de 2026.</strong> Este aviso explica como o DashCortes trata dados pessoais quando você cria uma conta, agenda um serviço ou administra um estabelecimento pela plataforma.</p>

<h2>Quem trata os dados</h2>
<p>O DashCortes oferece ferramentas para estabelecimentos publicarem serviços e gerenciarem reservas. Em geral, o estabelecimento decide como usa os dados para prestar o serviço reservado; o DashCortes trata os dados necessários para operar a plataforma, manter contas, agenda, suporte e pagamentos. O papel de cada parte depende da finalidade concreta do tratamento.</p>

<h2>Dados usados</h2>
<ul>
    <li>Dados de conta: nome, e-mail, telefone e credenciais de acesso protegidas por hash.</li>
    <li>Dados de reserva: estabelecimento, profissional, serviços escolhidos, data, horário, valor e estado do agendamento.</li>
    <li>Dados de cobrança: método, valor, vencimento, estado e identificadores de pagamento. Para cobranças online, dados fiscais e de pagamento são enviados ao Asaas; o DashCortes não armazena o número do cartão.</li>
    <li>Dados de estabelecimentos: endereço e telefone comerciais, serviços, horários, profissionais e imagens fornecidas para a vitrine.</li>
    <li>Dados de atendimento e segurança: mensagens de suporte, registros técnicos, sessão e informações necessárias para proteger contas e prevenir uso indevido.</li>
</ul>

<h2>Para que usamos os dados</h2>
<p>Usamos os dados para criar e proteger contas, exibir vitrines, calcular disponibilidade, registrar e administrar reservas, processar ou conciliar cobranças, atender solicitações, cumprir obrigações legais e manter a segurança e o funcionamento do serviço.</p>
<p>Conforme a finalidade, o tratamento pode se apoiar na execução do contrato ou de procedimentos solicitados pelo titular, no cumprimento de obrigações legais, no exercício regular de direitos e em interesses legítimos relacionados à segurança e ao funcionamento da plataforma, avaliados em relação aos direitos dos titulares. Quando o tratamento depender de consentimento, ele será solicitado para a finalidade específica e poderá ser revogado.</p>

<h2>Compartilhamento</h2>
<p>Os dados de uma reserva são disponibilizados ao estabelecimento responsável por atendê-la. Quando há pagamento online, os dados necessários à cobrança são enviados ao Asaas, que processa o pagamento segundo seus próprios termos e avisos de privacidade. Dados também podem ser tratados por provedores de hospedagem, banco de dados, e-mail e segurança contratados para operar a plataforma, com acesso limitado às suas funções.</p>

<h2>Retenção e segurança</h2>
<p>Mantemos os dados enquanto a conta e os serviços estiverem ativos e pelo tempo necessário para as finalidades descritas, obrigações legais, prevenção de fraude e exercício regular de direitos. Aplicamos controles técnicos e administrativos compatíveis com o serviço, incluindo proteção de credenciais e controle de acesso. Nenhuma transmissão ou armazenamento pode ser garantido como absolutamente seguro.</p>

<h2>Seus direitos e solicitações</h2>
<p>Você pode solicitar confirmação e acesso aos dados, correção, informação sobre compartilhamento, portabilidade quando aplicável, oposição ou eliminação nos casos previstos na legislação. A exclusão pode ser limitada quando a guarda for necessária para cumprir obrigações legais ou preservar direitos. Podemos pedir informações razoáveis para confirmar sua identidade e encaminhar o pedido ao estabelecimento quando ele for responsável pela finalidade específica.</p>
@if(config('dashcortes.privacidade_email'))
    <p>Para exercer seus direitos ou tirar dúvidas sobre privacidade, escreva para <a href="mailto:{{ config('dashcortes.privacidade_email') }}">{{ config('dashcortes.privacidade_email') }}</a>.</p>
@else
    <p class="notice">O canal de privacidade ainda precisa ser configurado antes da publicação. A equipe responsável deve definir um e-mail monitorado e preencher <code>DASHCORTES_PRIVACIDADE_EMAIL</code> no ambiente de produção.</p>
@endif
<p>Ao receber uma solicitação, a equipe deve registrar a data, confirmar a identidade sem coletar dados excessivos, identificar quem decide sobre o tratamento, responder ao titular e documentar eventual retenção necessária. Não envie senhas, dados completos de cartão ou documentos por e-mail.</p>

<h2>Cookies e armazenamento no navegador</h2>
<p>A plataforma usa cookies e armazenamento necessários para autenticação, segurança e funcionamento. Também pode guardar temporariamente no navegador os serviços e horários selecionados para permitir a retomada de uma reserva após o login.</p>

<h2>Análise de visitas</h2>
<p>Está prevista a adoção de uma ferramenta de análise de visitas para compreender o uso do site e melhorar a navegação. O fornecedor e a configuração ainda estão em definição. Esta previsão não significa que a coleta analítica já esteja ativa.</p>
<p>Antes da ativação, este aviso deverá identificar a ferramenta, os dados efetivamente coletados, a finalidade, a base legal, os destinatários, os prazos de retenção e eventual transferência internacional. Caso sejam usados cookies ou identificadores opcionais com base em consentimento, serão oferecidas opções para aceitar, recusar e alterar a escolha, sem condicionar o acesso às funcionalidades essenciais à aceitação da análise.</p>

<h2>Atualizações deste aviso</h2>
<p>Este aviso pode ser atualizado quando os fluxos de dados ou os serviços mudarem. A data da versão mais recente ficará indicada no início da página, e alterações relevantes serão comunicadas de forma adequada.</p>
<p class="notice">Antes de publicar, complete a identificação jurídica e o canal de contato do operador da plataforma, confirme os fornecedores e prazos de retenção reais e revise este texto com assessoria especializada em privacidade.</p>
@endsection
