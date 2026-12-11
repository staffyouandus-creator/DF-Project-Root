<?php
declare(strict_types=1);
/** Contact form shared by the five hub homepages. Server submission in /tools/contact.php. */
require_once __DIR__ . '/http-policy.php';
function df_contact_session(): void {
    df_start_contact_session();
}
function df_render_contact_form(string $lang, ?string $returnUrl = null): string {
    df_contact_session();
    if (empty($_SESSION['df_contact_csrf'])) $_SESSION['df_contact_csrf'] = bin2hex(random_bytes(24));
    $privacyUrl = df_config()['privacy_url'];
    $text = [
        'it'=>['eyebrow'=>'PARLIAMONE','heading'=>'Hai una domanda? Scrivici.','lead'=>'Domande sul sito, suggerimenti, segnalazioni o collaborazioni? Scrivi al team DealFinder.','name'=>'Nome','email'=>'Email','subject'=>'Oggetto','message'=>'Messaggio','namePh'=>'Come ti chiami?','emailPh'=>'nome@esempio.it','subjectPh'=>'Di cosa vuoi parlarci?','messagePh'=>'Raccontaci come possiamo aiutarti…','privacy'=>'Ho letto l’informativa privacy e acconsento al trattamento dei dati per ricevere una risposta.','send'=>'Invia messaggio','success'=>'Messaggio inviato. Grazie per averci scritto!','error'=>'Invio non riuscito. Riprova o scrivici a dealfinder@altervista.org.','invalid'=>'Controlla i campi richiesti e riprova.','rate'=>'Hai già inviato un messaggio di recente. Riprova fra qualche minuto.'],
        'en'=>['eyebrow'=>'GET IN TOUCH','heading'=>'Have a question? Write to us.','lead'=>'Need help with an extension, have feedback or a partnership idea? Contact the DealFinder team.','name'=>'Name','email'=>'Email','subject'=>'Subject','message'=>'Message','namePh'=>'Your name','emailPh'=>'name@example.com','subjectPh'=>'What is it about?','messagePh'=>'Tell us how we can help…','privacy'=>'I have read the privacy policy and agree to the processing of my data in order to receive a reply.','send'=>'Send message','success'=>'Message sent. Thanks for getting in touch!','error'=>'Could not send your message. Please try again or email dealfinder@altervista.org.','invalid'=>'Check the required fields and try again.','rate'=>'You recently sent a message. Please try again in a few minutes.'],
        'de'=>['eyebrow'=>'KONTAKT','heading'=>'Fragen? Schreib uns.','lead'=>'Fragen zu Erweiterungen, Vorschläge oder Kooperationen? Kontaktiere das DealFinder-Team.','name'=>'Name','email'=>'E-Mail','subject'=>'Betreff','message'=>'Nachricht','namePh'=>'Dein Name','emailPh'=>'name@beispiel.de','subjectPh'=>'Worum geht es?','messagePh'=>'Wie können wir helfen?','privacy'=>'Ich habe die Datenschutzerklärung gelesen und stimme der Verarbeitung meiner Daten zur Beantwortung zu.','send'=>'Nachricht senden','success'=>'Nachricht gesendet. Vielen Dank!','error'=>'Versand fehlgeschlagen. Bitte versuche es erneut oder schreibe an dealfinder@altervista.org.','invalid'=>'Bitte prüfe die Pflichtfelder.','rate'=>'Du hast kürzlich eine Nachricht gesendet. Bitte warte ein paar Minuten.'],
        'es'=>['eyebrow'=>'CONTACTO','heading'=>'¿Tienes alguna pregunta? Escríbenos.','lead'=>'¿Dudas sobre una extensión, sugerencias o colaboraciones? Contacta con DealFinder.','name'=>'Nombre','email'=>'Correo electrónico','subject'=>'Asunto','message'=>'Mensaje','namePh'=>'Tu nombre','emailPh'=>'nombre@ejemplo.com','subjectPh'=>'¿Sobre qué quieres escribir?','messagePh'=>'Cuéntanos cómo podemos ayudarte…','privacy'=>'He leído la política de privacidad y acepto el tratamiento de mis datos para recibir una respuesta.','send'=>'Enviar mensaje','success'=>'Mensaje enviado. ¡Gracias por escribirnos!','error'=>'No se pudo enviar. Inténtalo de nuevo o escribe a dealfinder@altervista.org.','invalid'=>'Revisa los campos obligatorios.','rate'=>'Ya has enviado un mensaje recientemente. Espera unos minutos.'],
        'fr'=>['eyebrow'=>'CONTACT','heading'=>'Une question ? Écrivez-nous.','lead'=>'Une question sur une extension, une suggestion ou une collaboration ? Contactez DealFinder.','name'=>'Nom','email'=>'E-mail','subject'=>'Objet','message'=>'Message','namePh'=>'Votre nom','emailPh'=>'nom@exemple.fr','subjectPh'=>'Quel est le sujet ?','messagePh'=>'Comment pouvons-nous vous aider ?','privacy'=>'J’ai lu la politique de confidentialité et j’accepte le traitement de mes données pour recevoir une réponse.','send'=>'Envoyer le message','success'=>'Message envoyé. Merci de nous avoir contactés !','error'=>'Envoi impossible. Réessayez ou écrivez à dealfinder@altervista.org.','invalid'=>'Vérifiez les champs obligatoires.','rate'=>'Vous avez envoyé un message récemment. Réessayez dans quelques minutes.'],
        'nl'=>['eyebrow'=>'NEEM CONTACT OP','heading'=>'Heb je een vraag? Stuur ons een bericht.','lead'=>'Vragen over de website, suggesties, meldingen of samenwerking? Neem contact op met DealFinder.','name'=>'Naam','email'=>'E-mailadres','subject'=>'Onderwerp','message'=>'Bericht','namePh'=>'Hoe heet je?','emailPh'=>'naam@voorbeeld.nl','subjectPh'=>'Waar gaat het over?','messagePh'=>'Vertel ons waarmee we je kunnen helpen…','privacy'=>'Ik heb het privacybeleid gelezen en ga akkoord met de verwerking van mijn gegevens om een antwoord te ontvangen.','send'=>'Bericht verzenden','success'=>'Bericht verzonden. Bedankt!','error'=>'Verzenden mislukt. Probeer het opnieuw of mail naar dealfinder@altervista.org.','invalid'=>'Controleer de verplichte velden en probeer het opnieuw.','rate'=>'Je hebt onlangs al een bericht verstuurd. Probeer het over een paar minuten opnieuw.'],
        'pl'=>['eyebrow'=>'SKONTAKTUJ SIĘ Z NAMI','heading'=>'Masz pytanie? Napisz do nas.','lead'=>'Pytania o stronę, sugestie, zgłoszenia lub współpraca? Skontaktuj się z zespołem DealFinder.','name'=>'Imię i nazwisko','email'=>'Adres e-mail','subject'=>'Temat','message'=>'Wiadomość','namePh'=>'Jak się nazywasz?','emailPh'=>'nazwa@przyklad.pl','subjectPh'=>'Czego dotyczy wiadomość?','messagePh'=>'Opisz, w czym możemy pomóc…','privacy'=>'Zapoznałem(-am) się z polityką prywatności i wyrażam zgodę na przetwarzanie moich danych w celu otrzymania odpowiedzi.','send'=>'Wyślij wiadomość','success'=>'Wiadomość wysłana. Dziękujemy!','error'=>'Nie udało się wysłać wiadomości. Spróbuj ponownie lub napisz na dealfinder@altervista.org.','invalid'=>'Sprawdź wymagane pola i spróbuj ponownie.','rate'=>'Wiadomość została już niedawno wysłana. Spróbuj ponownie za kilka minut.'],
    ][$lang] ?? [];
    $h=static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8');
    $status = isset($_GET['contact']) && is_string($_GET['contact']) ? $_GET['contact'] : '';
    $notice = in_array($status,['success','error','invalid','rate'],true) ? '<p class="contact-notice '.($status==='success'?'is-success':'is-error').'" role="status">'.$h($text[$status]).'</p>' : '';
    $toggle = [
      'it'=>['Apri modulo contatti','Chiudi modulo contatti'],
      'en'=>['Open contact form','Close contact form'],
      'de'=>['Kontaktformular öffnen','Kontaktformular schließen'],
      'es'=>['Abrir formulario de contacto','Cerrar formulario de contacto'],
      'fr'=>['Ouvrir le formulaire de contact','Fermer le formulaire de contact'],
      'nl'=>['Contactformulier openen','Contactformulier sluiten'],
      'pl'=>['Otwórz formularz kontaktowy','Zamknij formularz kontaktowy'],
    ][$lang] ?? ['Open contact form','Close contact form'];
    ob_start();
    ?>
<section class="section legacy-contact-section df-hub-contact" id="contatti" aria-labelledby="df-contact-section-heading">
 <div class="shell">
  <div class="section-header df-portal-section-header df-contact-section-header motion-item is-visible"><span class="section-kicker"><?= $h($text['eyebrow']) ?></span><h2 id="df-contact-section-heading"><?= $h($lang === 'it' ? 'Contatti' : $text['heading']) ?></h2><div class="colored-line" aria-hidden="true"></div><p class="section-description"><?= $h($text['lead']) ?></p></div>
  <div class="legacy-contact-box">
   <button class="contact-button" id="hubContactToggle" type="button" aria-expanded="false" aria-controls="expandedContactForm"
           data-label-open="<?= $h($toggle[0]) ?>" data-label-close="<?= $h($toggle[1]) ?>">
     <svg class="df-contact-envelope" viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>
     <span class="visually-hidden" data-contact-toggle-label><?= $h($toggle[0]) ?></span>
   </button>
   <div class="expanded-contact-form" id="expandedContactForm" hidden>
    <div class="contact-inner">
     <p class="df-contact-form-prompt" id="contact-title"><?= $h($text['heading']) ?></p>
     <form class="contact-form" action="/tools/contact.php" method="post" accept-charset="UTF-8">
      <?= $notice ?>
      <input type="hidden" name="csrf" value="<?= $h($_SESSION['df_contact_csrf']) ?>">
      <input type="hidden" name="lang" value="<?= $h($lang) ?>">
      <?php if ($returnUrl !== null): ?><input type="hidden" name="return_url" value="<?= $h($returnUrl) ?>"><?php endif; ?>
      <div class="contact-honeypot" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
      <div class="contact-fields">
       <label><?= $h($text['name']) ?><input name="name" required minlength="2" maxlength="90" autocomplete="name" placeholder="<?= $h($text['namePh']) ?>"></label>
       <label><?= $h($text['email']) ?><input type="email" name="email" required maxlength="254" autocomplete="email" placeholder="<?= $h($text['emailPh']) ?>"></label>
      </div>
      <label><?= $h($text['subject']) ?><input name="subject" required maxlength="140" placeholder="<?= $h($text['subjectPh']) ?>"></label>
      <label><?= $h($text['message']) ?><textarea name="message" rows="5" required minlength="10" maxlength="5000" placeholder="<?= $h($text['messagePh']) ?>"></textarea></label>
      <label class="contact-consent"><input type="checkbox" name="privacy" value="1" required><span><?= $h($text['privacy']) ?> <a href="<?= $h($privacyUrl) ?>" rel="nofollow noopener" target="_blank">↗</a></span></label>
      <button class="btn contact-submit" type="submit"><?= $h($text['send']) ?> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></button>
     </form>
    </div>
   </div>
  </div>
 </div>
</section>
    <?php
    return (string)ob_get_clean();
}
