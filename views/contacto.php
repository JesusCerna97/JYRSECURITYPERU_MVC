<?php
/*
 * VISTA: contacto
 * HTML del formulario. Lo carga controllers/contacto.php
 * (usa las variables $sent, $errors, $email, $subject y $message del controlador)
 */
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!--=============== FAVICON ===============-->
    <link rel="shortcut icon" href="/assets/img/icons/icono.svg" type="image/png">

    <!--=============== BOXICONS ===============-->
    <link href='/assets/plugin/components/boxicons/css/boxicons.min.css' rel='stylesheet'>

    <!--=============== REMIXICONS ===============-->
    <link href="/assets/plugin/components/remixicon/remixicon.css" rel="stylesheet">

    <!--=============== SWIPER CSS ===============-->
    <link rel="stylesheet" href="/assets/css/vendor/swiper-bundle.min.css">

    <!--=============== CSS ===============-->
    <link rel="stylesheet" href="/assets/dist/styles.min.css">

    <!--=============== plugin ===============-->
    <link rel="stylesheet" href="/assets/plugin/components/Font Awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="/assets/plugin/whatsapp-chat-support.css">

    <!--=============== GOOGLE RECAPTCHA v3 (la logica de envio esta en assets/js/modules/contact-form.js) ===============-->
    <?php $recaptchaJs = (($config['recaptcha']['method'] ?? '') === 'assessment') ? 'enterprise.js' : 'api.js'; ?>
    <script src="https://www.google.com/recaptcha/<?php echo $recaptchaJs; ?>?render=<?php echo esc($config['recaptcha']['site_key']); ?>" async defer></script>

    <title>CONTACTANOS | J & R SECURITY</title>
</head>

<body>
    <div id="header"></div>

    <main class="main">
        <div data-partial="/views/partials/page-hero.html"
            data-image="/assets/img/image/home.png"
            data-subtitle="Contacta nuestro servicio"
            data-title="para mayor<br><b>informaci&oacute;n.<br>cont&aacute;ctanos</b>"
            data-target="#maps"></div>
        <!--==================== ROUTE ====================-->
        <div class="route__container">
            <div class="route container">
                <ul class="route">
                    <li><a href="https://jyrsecurityperu.com/" class="route__link">J & R SECURITY </a>
                        <i class='bx bx-chevron-right'></i>
                    </li>
                    <li>Contacto</li>
                </ul>
            </div>
        </div>
        <div data-partial="/views/sections/contacto/maps.html"></div>

        <!-- Esta sección usa PHP (CSRF, valores del formulario, errores): por eso se queda aquí y no se carga por JS -->
        <!--==================== CONTACT ====================-->
        <section class="contact section container" id="contact">
            <div class="contact__container grid">
                <div class="contact__box">
                    <h2 class="section__title contact__title">
                        Comuníquese para <br> más información
                    </h2>

                    <div class="contact__data">
                        <div class="contact__information">
                            <h3 class="contact__subtitle">Central Telefónica</h3>
                            <span class="contact__description">
                                <i class="ri-phone-line contact__icon"></i>
                                <b>Venta 1:</b> +51 922 333 731
                            </span><br>
                            <span class="contact__description">
                                <i class="ri-phone-line contact__icon"></i>
                                <b>Venta 2:</b> +51 958 732 495
                            </span>
                        </div>

                        <div class="contact__information">
                            <h3 class="contact__subtitle">Escribe a nuestro correo</h3>
                            <span class="contact__description">
                                <i class="bx bx-at contact__icon"></i>
                                <b>COTIZACION:</b> <em>cotizaciones@jyrsecurityperu.com</em>
                            </span><br>
                            <span class="contact__description">
                                <i class="bx bx-at contact__icon"></i>
                                <b>VENTAS:</b> <em>ventas@jyrsecurityperu.com</em>
                            </span>
                        </div>
                    </div>
                </div>

                <form id="form_contact" action="/contacto" method="POST" class="contact__form" data-recaptcha-sitekey="<?php echo esc($config['recaptcha']['site_key']); ?>">
                    <!-- Seguridad: token CSRF y campo trampa para bots (las personas no lo ven) -->
                    <input type="hidden" name="csrf" value="<?php echo esc(csrfToken()); ?>">
                    <div class="contact__hp" aria-hidden="true">
                        <label>No rellenar este campo <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    </div>

                    <div class="contact__inputs">
                        <div class="contact__content">
                            <input name="email" type="email" placeholder=" " class="contact__input" value="<?php if (!$sent && isset($email)) {
                                                                                                                echo esc($email);
                                                                                                            } ?>" autocomplete="off">
                            <label for="" class="contact__label">Correo</label>
                        </div>

                        <div class="contact__content">
                            <input name="subject" type="text" placeholder=" " class="contact__input" value="<?php if (!$sent && isset($subject)) {
                                                                                                                echo esc($subject);
                                                                                                            } ?>" autocomplete="off">
                            <label for="" class="contact__label">Asunto</label>
                        </div>

                        <div class="contact__content contact__area">
                            <textarea name="message" placeholder=" " class="contact__input" autocomplete="off"><?php if (!$sent && isset($message)) {
                                                                                                                    echo esc($message);
                                                                                                                } ?></textarea>
                            <label for="" class="contact__label">Mensaje</label>
                        </div>
                    </div>

                    <div id="contact__response">
                        <?php if (!empty($errors)) : ?>
                            <div class="alert error">
                                <?php echo $errors; ?>
                            </div>
                            <br>
                        <?php elseif ($sent == true) : ?>
                            <div class="alert success">
                                <p style="margin: 0; line-height: 1.5em;">¡Gracias por enviar tu mensaje!</p>
                                <p style="margin: 0; line-height: 1.5em;">Nuestro equipo se contactará pronto.</p>
                            </div>
                            <br>
                        <?php endif; ?>
                    </div>

                    <button id="send" name="send" class="button button--flex" type="submit">
                        Enviar Mensaje
                        <i class="ri-arrow-right-up-line button__icon"></i>
                    </button>
                </form>
            </div>
        </section>

        <div data-partial="/views/partials/sponsors.html"></div>
    </main>

    <div id="footer"></div>
    <div id="scroll-up"></div>
    <div id="whatsapp"></div>

    <!-- Loader de partials -->
    <script src="/assets/js/load-partials.js"></script>

    <!-- Scripts del sitio (se cargan después de los partials) -->
    <script src="/assets/js/vendor/scrollreveal.min.js"></script>
    <script src="/assets/js/vendor/swiper-bundle.min.js"></script>
    <script src="/assets/dist/main.min.js"></script>
    <script src="/assets/plugin/components/jQuery/jquery-3.7.1.min.js"></script>
    <script src="/assets/plugin/components/moment/moment.min.js"></script>
    <script src="/assets/plugin/components/moment/moment-timezone-with-data.min.js"></script>
    <script src="/assets/plugin/whatsapp-chat-support.js"></script>
</body>

</html>