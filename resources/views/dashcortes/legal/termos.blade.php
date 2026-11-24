@extends('dashcortes.legal.layout')

@section('title', 'Termos de Uso')

@section('content')
<h1>Termos de Uso</h1>
<p><strong>Minuta atualizada em 17 de novembro de 2026.</strong> Estes termos descrevem as regras de uso do DashCortes, uma plataforma de páginas públicas e gestão de agendamentos para barbearias e salões.</p>

<h2>Uso da plataforma</h2>
<p>Ao criar ou usar uma conta, você concorda em fornecer informações corretas, manter a segurança das credenciais e usar o serviço de acordo com a lei e com estes termos. Não use a plataforma para publicar conteúdo ilegal, violar direitos de terceiros, tentar acessar contas ou dados alheios, ou prejudicar o funcionamento do serviço.</p>

<h2>Contas de estabelecimentos</h2>
<p>O estabelecimento é responsável pelas informações de sua vitrine, preços, serviços, equipe, horários, disponibilidade e regras de atendimento e cancelamento. Deve ter autorização para publicar os dados e imagens que enviar, inclusive imagens de profissionais e clientes. O estabelecimento deve manter seus dados de acesso protegidos e informar prontamente qualquer uso não autorizado.</p>

<h2>Reservas e atendimento</h2>
<p>A reserva é solicitada pelo cliente a um estabelecimento específico. O estabelecimento é responsável pela prestação do serviço, confirmação, alteração, cancelamento e comunicação sobre o atendimento. A plataforma organiza a disponibilidade informada pelo estabelecimento e não presta serviços de barbearia ou salão.</p>

<h2>Pagamentos e assinatura</h2>
<p>O pagamento de um serviço pode ocorrer no estabelecimento ou, quando habilitado, por meio de cobrança online processada pelo Asaas. A disponibilidade, confirmação e conciliação de pagamentos online dependem dos serviços do processador. As condições referentes ao atendimento e à devolução de valores pagos por serviços devem ser informadas pelo estabelecimento, observada a legislação aplicável.</p>
<p>A assinatura do DashCortes é contratada pelo estabelecimento pelo preço, periodicidade e vencimento apresentados na plataforma no momento da contratação. O estabelecimento deve acompanhar o vencimento e manter os dados de cobrança atualizados.</p>

<h2>Atraso no pagamento e cancelamento da assinatura</h2>
<p>Se uma mensalidade não for paga até o vencimento, o estabelecimento terá sete dias corridos, contados a partir do dia seguinte ao vencimento, para regularizar o pagamento. Encerrado esse prazo sem pagamento, a assinatura será cancelada por inadimplência e o acesso às funcionalidades que dependem dela será interrompido.</p>
<p>O cancelamento da assinatura não implica a exclusão imediata dos dados da conta. A conservação e a eliminação de dados seguem o Aviso de Privacidade e as obrigações legais aplicáveis. O estabelecimento deve tratar diretamente com seus clientes os atendimentos e pagamentos já assumidos.</p>

<h2>Cancelamento solicitado e reembolsos</h2>
<p>O estabelecimento pode solicitar o cancelamento da assinatura pelo suporte da plataforma. Não há reembolso comercial, integral ou proporcional, de mensalidades por desistência, falta de uso ou cancelamento solicitado pelo estabelecimento.</p>
<p>Essa regra preserva os direitos de restituição previstos em lei, inclusive o direito de arrependimento nas contratações a distância quando aplicável, cobranças indevidas e outras situações em que a devolução seja legalmente exigida. As solicitações serão analisadas conforme as circunstâncias da contratação e a legislação aplicável.</p>

<h2>Disponibilidade e alterações</h2>
<p>Buscamos manter a plataforma disponível, mas podem ocorrer interrupções para manutenção, falha de rede, indisponibilidade de fornecedores ou eventos fora do nosso controle. Podemos corrigir ou alterar funcionalidades, comunicando mudanças relevantes quando necessário.</p>

<h2>Suspensão e encerramento</h2>
<p>Podemos limitar ou suspender contas em caso de risco à segurança, fraude, inadimplência conforme as condições da assinatura, violação destes termos ou obrigação legal. O titular pode deixar de usar o serviço e solicitar o encerramento da conta pelo canal de privacidade; informações sujeitas a obrigações legais ou necessárias para exercício regular de direitos poderão ser preservadas pelo prazo aplicável.</p>

<h2>Privacidade e contato</h2>
<p>O tratamento de dados pessoais está descrito no <a href="{{ route('dashcortes.privacidade') }}">Aviso de Privacidade</a>. Para dúvidas ou solicitações, use o canal informado naquele aviso.</p>

<h2>Identificação da plataforma e vigência</h2>
<p>Estes termos são regidos pelas leis brasileiras. Fica resguardado o foro legalmente competente. A versão vigente e sua data serão publicadas nesta página.</p>
<p class="notice">Minuta em preparação. A identificação jurídica, o endereço e o contato do responsável ainda precisam ser preenchidos. O prazo de regularização de sete dias descrito acima também precisa ser compatibilizado com as regras de acesso e cobrança da plataforma antes da vigência desta versão.</p>
@endsection
