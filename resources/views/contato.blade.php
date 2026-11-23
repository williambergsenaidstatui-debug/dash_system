<x-dash-layout title="Contato | Dash Brasil" page-class="dash-contact" :detailed-footer="true">
    <main id="conteudo" class="contact-page">
        <section class="contact-hero dash-wrap">
            <div class="contact-hero__inner">
                <p class="dash-section-label">Contato</p>
                <h1>Vamos conversar<br>sobre <em>o seu projeto.</em></h1>
                <p class="contact-hero__sub">
                    Fale com nossa equipe para tirar d&uacute;vidas, solicitar um or&ccedil;amento ou iniciar uma nova solu&ccedil;&atilde;o digital.
                </p>
            </div>
        </section>

        <section class="contact-body dash-wrap">
            <aside class="channels">
                <h2 class="channels__title">Canais diretos</h2>

                <a href="mailto:dashbrasilds@gmail.com" class="channel-card" aria-label="Enviar e-mail">
                    <div class="channel-card__icon">
                        <i class="fas fa-envelope" aria-hidden="true"></i>
                    </div>
                    <div class="channel-card__info">
                        <span class="channel-card__label">E-mail</span>
                        <span class="channel-card__value">dashbrasilds@gmail.com</span>
                    </div>
                    <i class="fas fa-arrow-up-right-from-square channel-card__arrow" aria-hidden="true"></i>
                </a>

                <a
                    href="https://wa.me/5515998198163"
                    target="_blank"
                    rel="noreferrer"
                    class="channel-card"
                    aria-label="Falar no WhatsApp"
                >
                    <div class="channel-card__icon">
                        <i class="fab fa-whatsapp" aria-hidden="true"></i>
                    </div>
                    <div class="channel-card__info">
                        <span class="channel-card__label">WhatsApp</span>
                        <span class="channel-card__value">(15) 99819-8163</span>
                    </div>
                    <i class="fas fa-arrow-up-right-from-square channel-card__arrow" aria-hidden="true"></i>
                </a>

                <div class="channels__time">
                    <i class="fas fa-clock" aria-hidden="true"></i>
                    <span>Atendimento de segunda a sexta, das 9h &agrave;s 18h.</span>
                </div>
            </aside>

            <section class="form-wrap">
                <h2 class="form-wrap__title">Envie uma mensagem</h2>

                @if (session('success'))
                    <p class="form-note form-note--success">{{ session('success') }}</p>
                @endif

                @if ($errors->any())
                    <p class="form-note form-note--error">Revise os campos e tente novamente.</p>
                @endif

                <form class="contact-form" id="contactForm" method="POST" action="{{ route('contato.enviar') }}">
                    @csrf
                    <div class="form-row form-row--split">
                        <div class="form-group">
                            <label for="name">Nome</label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                placeholder="Seu nome"
                                required
                                autocomplete="name"
                            >
                        </div>

                        <div class="form-group">
                            <label for="email">E-mail</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="seu@email.com"
                                required
                                autocomplete="email"
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="subject">Assunto</label>
                        <select id="subject" name="subject" required>
                            <option value="" disabled selected>Selecione um assunto</option>
                            <option value="projeto">Novo projeto</option>
                            <option value="orcamento">Or&ccedil;amento</option>
                            <option value="suporte">Suporte</option>
                            <option value="parceria">Parceria</option>
                            <option value="outro">Outro</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="message">Mensagem</label>
                        <textarea
                            id="message"
                            name="message"
                            rows="5"
                            placeholder="Descreva brevemente o que voc&ecirc; precisa..."
                            required
                        ></textarea>
                    </div>

                    <button type="submit" class="form-submit dash-button" id="submitBtn">
                        <span id="btnText">Enviar mensagem</span>
                        <i class="fas fa-paper-plane" aria-hidden="true"></i>
                    </button>

                    <p class="form-note" id="formNote" aria-live="polite"></p>
                </form>
            </section>
        </section>
    </main>

</x-dash-layout>
