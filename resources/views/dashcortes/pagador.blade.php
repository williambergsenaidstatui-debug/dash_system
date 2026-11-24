<label>CPF ou CNPJ (somente números) <input name="cpf_cnpj" inputmode="numeric" required pattern="[0-9]{11}|[0-9]{14}"></label>
@if($metodo)
    <input type="hidden" name="metodo" value="{{ $metodo }}">
@else
    <label>Forma de pagamento <select name="metodo"><option value="PIX">Pix</option><option value="CREDIT_CARD">Cartão</option></select></label>
@endif
<button type="submit" class="button button-gold">Gerar cobrança</button>
