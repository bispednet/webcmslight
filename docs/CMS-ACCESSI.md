# Accessi al CMS Bisped

Il pannello usa `/login` e `/admin/dashboard`. Le pagine e le operazioni
passano dai middleware dichiarati in `public/admin.php`. Menu e viste
consultano `CmsAccess::allows($path, $method)` e `CmsAccess::isAdmin()`
dopo la verifica della sessione lato server.

| Funzione | Commesso | Amministratore |
| --- | --- | --- |
| Dashboard | Attività operative | Anche dati tecnici e accessi |
| Pratiche e campagne | Gestione pratiche, report e CSV | Anche inserimento costi |
| Marketing | Bozze, consultazione ed esportazione degli approvati | Anche approvazioni, profili e programmazione |
| Messaggi | Lettura e archiviazione | Sì |
| Appuntamenti | Consultazione, accettazione e rifiuto | Anche code, nuovi tentativi e collegamento Calendar se configurato |
| Catalogo, articoli e media | Consultazione e preparazione bozze social | Anche modifica e pubblicazione |
| Altri moduli e modifica diretta del sito | No | Sì |

Il cliente resta nell'area clienti. Le nuove sezioni del CMS sono riservate
all'amministratore finché non vengono abilitate esplicitamente per il
commesso. Le tre API di modifica diretta richiedono l'amministratore.
Per salvare un campo o un'immagine occorre anche attivare la modalità di
modifica.

## Identità e revoca

- La registrazione pubblica crea solo nuovi clienti. Per una mail già usata
  occorre accedere con il metodo esistente. La registrazione non reimposta
  password né modifica ruoli.
- Per l'accesso con password hanno precedenza gli indirizzi in `auth_users`
  nella configurazione privata. Preferire `password_hash` generato con
  `password_hash(..., PASSWORD_DEFAULT)` e rimuovere il vecchio campo
  `password` dopo la verifica. Se entrambi sono presenti vale solo l'hash.
  Per gli altri account valgono `users.status` e `user_roles` del database.
- Google verifica l'identità e la lista `google.admin_emails`. Le autorizzazioni
  Google non assegnano il ruolo amministratore alla password locale. Esaminare
  eventuali associazioni pregresse nella tabella dei ruoli. I wallet usano le
  liste configurate o, per il flusso storico, il wallet registrato in `admins`.
  La richiesta e la firma devono appartenere alla stessa sessione.
- Per revocare l'accesso aggiornare la sorgente che lo concede. Se la stessa
  persona accede in più modi, verificare ciascuna sorgente. Per interrompere
  tutte le sessioni CMS di un operatore eliminare le sue sole righe in
  `admin_sessions`. Il pannello ricontrolla validità e scadenza ad ogni
  richiesta. Durata massima otto ore, un'ora per il wallet storico. PHP può
  terminare prima le sessioni inattive.

## Rilascio e verifica

Non servono migrazioni. Al primo rilascio gli operatori devono eseguire un
nuovo accesso. Le nuove righe in `admin_sessions` contengono l'impronta del
token. Le righe pregresse non vengono convertite. Distribuire insieme il
backend, i template e il JavaScript aggiornato. Un cambio di account rinnova
la sessione e invalida i moduli aperti. Ricaricare le pagine nelle altre
schede. Anche l'uscita richiede un token CSRF valido.

```text
php -n scripts/test-cms-access.php
node scripts/dev/smoke-cms-access.mjs
```

La prima prova verifica la matrice delle rotte senza database o rete. La
seconda usa il laboratorio locale su 127.0.0.1, porta HTTP 18090 e MySQL
3307, database sintetico `bisped_refactor`. Usa il PHP di test indicato da
`BISPED_TEST_PHP` o quello del runtime locale. Crea e rimuove i propri
account, prova i cambi di identità, le autorizzazioni, il rinnovo dei token
e le revoche. Non effettua chiamate ai fornitori di identità esterni.
