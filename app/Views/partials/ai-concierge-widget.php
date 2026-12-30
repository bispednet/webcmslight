<div class="ai-concierge" data-ai-concierge>

    <!-- ── Chat panel ──────────────────────────────────────────────────────── -->
    <section class="ai-concierge__panel" data-ai-panel hidden
             aria-label="Bisped WhatsApp guidato" role="dialog" id="guided-chat">

        <header class="ai-concierge__header">
            <div class="ai-concierge__avatar">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="#fff"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            </div>
            <div class="ai-concierge__header-info">
                <strong>Bisped</strong>
                <span data-ai-agent-subtitle>WhatsApp guidato</span>
            </div>
            <button type="button" class="ai-concierge__header-close" data-ai-close aria-label="Chiudi">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </header>

        <div class="ai-concierge__messages" data-ai-messages aria-live="polite"></div>

        <div class="ai-concierge__status" role="status" data-ai-status></div>
        <form class="ai-concierge__form" data-ai-form>
            <input type="text" maxlength="1500" autocomplete="off"
                   placeholder="Scrivi il problema..." aria-label="Messaggio">
            <button type="submit" class="ai-concierge__send-btn" aria-label="Invia">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
            </button>
        </form>

        <div class="ai-concierge__actions" data-ai-handoff-container hidden>
            <p class="ai-concierge__handoff-note"><?= $isEnglish ? 'Review and send the message in WhatsApp.' : 'Controlla e invia il messaggio su WhatsApp.' ?></p>
            <a class="ai-concierge__handoff" data-ai-handoff target="_blank" rel="noopener noreferrer">Apri WhatsApp</a>
        </div>

        <div class="ai-concierge__privacy">
            <label><input type="checkbox" name="consent_privacy">
                <?= $isEnglish ? 'I agree to be contacted about this request (optional).' : 'Accetto di essere ricontattato per questa richiesta (facoltativo).' ?>
            </label>
            <a href="/legal#privacy-policy" target="_blank" rel="noopener">Privacy</a>
            <p><?= $isEnglish ? 'Do not share documents, bank details or sensitive information.' : 'Non inserire documenti, IBAN o dati sensibili qui.' ?></p>
        </div>
    </section>

    <!-- ── Launcher: icona flottante rotonda ──────────────────────────────── -->
    <button type="button" class="ai-concierge__launcher" data-ai-open aria-expanded="false" aria-controls="guided-chat"
            aria-label="Scrivici su WhatsApp">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white" width="30" height="30"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
        <span class="ai-concierge__pulse"></span>
    </button>

</div>
