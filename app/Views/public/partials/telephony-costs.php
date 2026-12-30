<details class="phone-calc">
    <summary class="font-display"><?= $en?'Compare two plans':'Confronta due tariffe' ?></summary>
    <div data-compare hidden>
        <p><?= $en?'Use fixed monthly prices. Include activation, deposits and final payments under extras.':'Usa canoni mensili costanti. Negli extra somma attivazione, anticipo, eventuali rate residue e saldo finale.' ?></p>
        <label class="phone-provider">
            <span><?= $en?'Period':'Periodo' ?></span>
            <select data-months>
                <?php foreach ([12,24,30,36,48] as $n): ?>
                    <option value="<?= $n ?>"><?= $n ?> <?= $en?'months':'mesi' ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <div class="phone-comparison">
            <?php foreach ([($en?'Current plan':'Tariffa attuale'),($en?'New plan':'Nuova tariffa')] as $i=>$text): ?>
                <fieldset>
                    <legend><?= $text ?></legend>
                    <label><?= $en?'Monthly fee (€)':'Canone mensile (€)' ?>
                        <input type="text" inputmode="decimal" autocomplete="off" maxlength="9" placeholder="0,00" data-payment>
                    </label>
                    <label><?= $en?'Total extras (€)':'Extra totali (€)' ?>
                        <input type="text" inputmode="decimal" autocomplete="off" maxlength="9" placeholder="0,00" data-extras>
                    </label>
                    <span><?= $en?'Total':'Totale' ?> <strong data-total>—</strong></span>
                </fieldset>
            <?php endforeach ?>
        </div>
        <p aria-live="polite" data-result><?= $en?'Enter both monthly fees.':'Inserisci entrambi i canoni.' ?></p>
        <small><?= $en?'An estimate based only on what you entered. The figures stay on your device.':'Stima sui valori che inserisci. Gli importi restano sul dispositivo.' ?></small>
    </div>
    <noscript><p><?= $en?'Multiply each fee by the same number of months, then add all activation fees, deposits and remaining payments.':'Moltiplica i due canoni per lo stesso numero di mesi. Aggiungi a ciascuno attivazione, anticipo e importi residui.' ?></p></noscript>
</details>
