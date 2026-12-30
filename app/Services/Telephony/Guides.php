<?php
declare(strict_types=1);

namespace App\Services\Telephony;

final class Guides
{
    /** Local advice, separate from the time-limited, in-store offers. */
    private const CONTENT = [
        'tim'=>[
            ['SIM, fibra e TIMVISION','Telefono e orologio insieme?','Verifichiamo se il tuo smartwatch può usare la rete mobile senza il telefono vicino. Per la TV confrontiamo i contenuti che hai già con quelli del pacchetto.','Porta il modello esatto dell’orologio e l’elenco dei tuoi abbonamenti.'],
            ['SIM, fibre and TIMVISION','Phone and watch together?','We check if your watch can use mobile data without your phone nearby. For TV, we compare the package with the subscriptions you already have.','Bring the exact watch model and a list of your subscriptions.'],
            ['smartwatch','sim','tv'],
        ],
        'windtre'=>[
            ['Mobile, telefono a rate ed energia','Quanto paghi oltre alla rata?','Separiamo il costo dello smartphone dal piano mobile e verifichiamo anticipo, durata e importi finali. Per luce e gas confrontiamo anche i consumi.','Porta il riepilogo delle rate e, per l’energia, il consumo annuo.'],
            ['Mobile, phone instalments and energy','What do you pay on top of the instalment?','We separate the phone price from your plan and check the deposit, term and final charges. For energy, we also compare usage.','Bring your instalment summary and annual energy usage if relevant.'],
            ['telefono','sim','energia'],
        ],
        'iliad'=>[
            ['SIM, smartphone e fibra','Vuoi tenere il tuo numero?','Controlliamo il gestore di partenza e i costi della nuova SIM. Se scegli anche la fibra, verifichiamo la copertura al tuo indirizzo e le condizioni per abbinare le due linee.','Bastano il nome del tuo operatore e l’indirizzo dove vuoi la fibra.'],
            ['SIM, smartphones and fibre','Keeping your number?','We check your current network and the new SIM cost. For home internet we check coverage at your address and whether the two lines can be combined.','Bring your current network name and the address for the fibre check.'],
            ['sim','fibra','telefono'],
        ],
        'kena'=>[
            ['SIM, eSIM e ricariche','SIM fisica o eSIM?','Controlliamo la compatibilità del telefono e il metodo di ricarica. Se viaggi, confrontiamo i dati inclusi all’estero con quelli che usi in Italia.','Annota marca e modello del telefono e le destinazioni dei tuoi viaggi.'],
            ['SIM, eSIM and top-ups','Physical SIM or eSIM?','We check phone compatibility and how you prefer to top up. If you travel, we compare roaming data with your allowance in Italy.','Note your phone model and the countries you plan to visit.'],
            ['sim','telefono'],
        ],
        'very-mobile'=>[
            ['Cambio gestore, SIM e 5G','Da quale rete arrivi?','Il gestore di provenienza può cambiare le offerte disponibili. Verifichiamo le condizioni per trasferire il numero e se hai copertura e telefono adatti al 5G.','Porta il nome del gestore e i giga usati nell’ultimo mese.'],
            ['Switching networks, SIM and 5G','Which network are you on?','Your current provider may affect which deals you can get. We check number transfer terms, 5G coverage and device compatibility.','Bring your network name and last month’s mobile data usage.'],
            ['sim','telefono'],
        ],
        'fastweb'=>[
            ['Internet casa, mobile e luce','Conviene riunire più servizi?','Confrontiamo il prezzo delle linee separate con quello del pacchetto. Controlliamo anche cosa cambia se in futuro togli la SIM o la fornitura luce.','Porta il costo mensile di ogni linea e il consumo annuo in kWh.'],
            ['Home internet, mobile and electricity','Should you bundle your services?','We compare separate plans with the bundle and check what changes if you later remove the SIM or electricity service.','Bring each monthly line cost and annual electricity usage in kWh.'],
            ['fibra','sim','energia'],
        ],
        'sky'=>[
            ['TV, streaming, Sky Wifi e mobile','Che cosa vuoi vedere?','Partiamo da sport, cinema e serie che segui davvero. Verifichiamo la compatibilità della Smart TV, la connessione e il costo dopo la promozione.','Annota le competizioni o i programmi che segui e il modello della TV.'],
            ['TV, streaming, Sky Wifi and mobile','What do you want to watch?','Start with the sports, films and shows you follow. We check smart TV compatibility, your internet connection and the price after the promotion.','Note the competitions or shows you watch and your TV model.'],
            ['tv','fibra','sim'],
        ],
        'vodafone'=>[
            ['Piano mobile, smartphone e internet casa','Il telefono è ancora a rate?','Prima di cambiare tariffa controlliamo gli importi residui e gli eventuali sconti legati alla rete fissa. Poi confrontiamo il costo con e senza un nuovo dispositivo.','Porta l’ultima fattura e il numero di rate ancora da pagare.'],
            ['Mobile plans, smartphones and home internet','Still paying for your phone?','Before switching, we check remaining payments and any discounts tied to home internet. Then we compare costs with and without a new phone.','Bring your last bill and the number of instalments left.'],
            ['sim','telefono','fibra'],
        ],
    ];

    public static function for(string $slug,string $locale): array
    {
        if (!isset(self::CONTENT[$slug])) return Operators::guide($slug,$locale);
        $row=self::CONTENT[$slug];
        [$services,$question,$advice,$bring]=$row[$locale==='en'?1:0];
        return compact('services','question','advice','bring')+['needs'=>$row[2]];
    }
}
