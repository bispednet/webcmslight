<?php
declare(strict_types=1);

namespace App\Services\Telephony;

final class Guides
{
    /** Local advice, separate from the time-limited, in-store offers. */
    private const CONTENT = [
        'tim'=>[
            ['SIM, fibra e TIMVISION','Vuoi usare lo smartwatch senza telefono?','In negozio a Piombino verifichiamo se il tuo orologio supporta la rete mobile e quale SIM serve.','Annota marca e modello dell’orologio e del telefono.'],
            ['SIMs, fibre and TIMVISION','Want to leave your phone at home?','At our Piombino shop we check whether your watch supports mobile data and which SIM it needs.','Bring the model names of your watch and phone.'],
            ['smartwatch','sim','fibra','tv'],
        ],
        'fastweb'=>[
            ['Internet casa, mobile e luce','Vuoi riunire più servizi?','A Piombino verifichiamo copertura e costi delle tue linee, anche se oggi hai un contratto Vodafone.','Porta l’indirizzo da verificare e il costo mensile di ogni linea.'],
            ['Home internet, mobile and electricity','Thinking of bundling services?','Our Piombino team checks coverage and costs for your lines, including any existing Vodafone plan.','Bring the address to check and the monthly cost of each line.'],
            ['fibra','sim','energia'],
        ],
        'sky'=>[
            ['TV, streaming, Sky Wifi e mobile','Che cosa vuoi vedere?','In negozio a Piombino controlliamo i pacchetti per i programmi che segui e il costo dopo la promozione.','Annota i programmi o le competizioni che segui e il modello della TV.'],
            ['TV, streaming, Sky Wifi and mobile','What do you like to watch?','Our Piombino team checks which packages include your favourite shows and what you pay after the promotion.','Note your TV model and the shows or sports you follow.'],
            ['tv','fibra','sim'],
        ],
        'windtre'=>[
            ['Mobile, smartphone a rate ed energia','Quanto costa il telefono a rate?','A Piombino ti aiutiamo a distinguere il costo del piano da anticipo, rate e saldo finale dello smartphone.','Porta il riepilogo delle rate o, per luce e gas, il consumo annuo.'],
            ['Mobile, phone instalments and energy','What will your phone cost in total?','In Piombino we break down the deposit, instalments and final payment separately from your plan.','Bring your instalment summary or, for energy, your annual usage.'],
            ['telefono','sim','energia'],
        ],
        'iliad'=>[
            ['SIM, smartphone e fibra','Vuoi tenere il tuo numero?','A Piombino verifichiamo come trasferirlo, quanto costa la nuova SIM e se la fibra arriva a casa tua.','Annota il nome del tuo gestore e l’indirizzo per la verifica fibra.'],
            ['SIMs, smartphones and fibre','Want to keep your number?','Our Piombino team checks the transfer process, the new SIM cost and fibre availability at your address.','Note your current provider and the address for the fibre check.'],
            ['sim','fibra','telefono'],
        ],
        'kena'=>[
            ['SIM, eSIM e ricariche','SIM fisica o eSIM?','Nel negozio di Piombino verifichiamo la compatibilità del telefono e quanti giga puoi usare in viaggio.','Annota il modello del telefono e le destinazioni dei tuoi viaggi.'],
            ['SIMs, eSIMs and top-ups','Physical SIM or eSIM?','Visit our Piombino shop to check phone compatibility and how much mobile data you can use abroad.','Note your phone model and the countries you plan to visit.'],
            ['sim','telefono'],
        ],
        'very-mobile'=>[
            ['Cambio gestore, SIM e 5G','Da quale rete arrivi?','A Piombino controlliamo le condizioni per trasferire il numero e se il tuo telefono e la tua zona supportano il 5G.','Annota il gestore attuale e i giga usati nell’ultimo mese.'],
            ['Switching networks, SIMs and 5G','Which network are you on?','In Piombino we check number transfer terms, local 5G coverage and whether your phone supports 5G.','Note your current provider and last month’s mobile data usage.'],
            ['sim','telefono'],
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
