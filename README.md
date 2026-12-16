## 1.1 Panoramica dell'Applicazione

L'applicazione è un sistema gestionale web sviluppato in **PHP (MySQLi)** e **MySQL / MariaDB** per l'amministrazione dell'anagrafica dei dipendenti e degli account utente. Il sistema integra autenticazione multi-ruolo (RBAC), approvazione manuale delle registrazioni da parte dell'amministratore, operazioni CRUD complete sui dipendenti, caricamento e gestione delle foto profilo, filtri combinati su più campi e paginazione lato server.

## 1.2 Requisiti di Sistema e Stack Tecnologico

| **Componente** | **Tecnologia / Versione**                    | **Note Tecniche**                                                                          |
| -------------- | -------------------------------------------- | ------------------------------------------------------------------------------------------ |
| **Web Server** | Apache 2.4+ (XAMPP / WAMP / LAMP)            | Permessi di scrittura richiesti sulla cartella `assets/uploads/`                           |
| **Backend**    | PHP 8.0 o superiore                          | Estensioni richieste: `mysqli`, `gd` (per la verifica delle immagini con `getimagesize()`) |
| **Database**   | MySQL 5.7+ / MariaDB 10.4+                   | Charset `utf8mb4`, motore transazionale InnoDB                                             |
| **Frontend**   | HTML5, CSS3, JavaScript ES6, Bootstrap 4.5.2 | Font Awesome 4.7.0 e jQuery 3.5.1 per modali e tooltip                                     |

## 1.3 Struttura delle Directory del Progetto

| **Percorso File / Cartella**                                   | **Ruolo Funzionale**                                                                         |
| -------------------------------------------------------------- | -------------------------------------------------------------------------------------------- |
| `admin/admin.php`                                              | Dashboard amministratore con operazioni CRUD complete sugli utenti registrati                |
| `app/config.php`                                               | Parametri di connessione al database MySQLi e impostazione charset `utf8mb4`                 |
| `assets/uploads/`                                              | Cartella di destinazione per le immagini profilo caricate per i dipendenti                   |
| `assets/index.css`, `index.js`, `index_employees.css`          | Fogli di stile per login, modali, dashboard dipendenti e script di validazione client        |
| `employees/index.php`                                          | Tabella principale dei dipendenti con filtri multi-campo GET e paginazione (20 righe/pagina) |
| `employees/create.php`, `read.php`, `update.php`, `delete.php` | Pagine CRUD per inserimento, visualizzazione dettaglio, modifica ed eliminazione record      |
| `employees/error.php`                                          | Gestione errori                                                                              |
| `index.php`, `accedi.php`, `registrati.php`, `logout.php`      | Schermata di accesso, smistamento login (Utente/Admin/Anonimo), registrazione e logout       |
| `dipendenti.sql`                                               | Dump SQL completo per installazione pulita                                                   |

## 1.4 Installazione e Configurazione Rapida

1. **Posizionamento dei file:** Estrarre la cartella `php-crud` nella directory pubblica del web server (esempio: `C:\xampp\htdocs\php-crud` su Windows oppure `/var/www/html/php-crud` su Linux).
2. **Configurazione del Database:** Aprire **phpMyAdmin** e importare `dipendenti.sql` per una nuova installazione da zero (crea database, tabelle, 1001 record di test e utenti predefiniti).
3. **Verifica connessione (`app/config.php`):** Controllare che le costanti `DB_SERVER` (`localhost`), `DB_USERNAME` (`root`), `DB_PASSWORD` (`''`) e `DB_NAME` (`dipendenti`) corrispondano al proprio ambiente locale.
4. **Permessi cartella upload:** Verificare che la directory `assets/uploads/` esista e sia scrivibile dal server web per consentire il salvataggio delle immagini.
5. **Avvio:** Visitare [http://localhost/php-crud/index.php](http://localhost/php-crud/index.php) dal browser.

## 1.5 Matrice dei Ruoli e Permessi (RBAC)

| **Codice Ruolo** | **Etichetta**              | **Permessi su Dipendenti**                    |
| ---------------- | -------------------------- | --------------------------------------------- |
| **1**            | Utente / Anonimo           | Solo lettura (Lista, Filtri, Dettaglio)       |
| **2**            | Dipendente                 | Lettura + Creazione (`create.php`)            |
| **3**            | Admin                      | Lettura + Creazione + Modifica (`update.php`) |
| **4**            | Re del mondo / Super Admin | CRUD completo (+ `delete.php`)                |

## 1.6 Specifiche di Validazione e Sicurezza

- **Validazione Numero di Telefono:** Accetta esclusivamente numeri di cellulare italiani tramite espressione regolare `^(\\+39\\s?)?3\\d{2}[\\s\\-]?\\d{3}[\\s\\-]?\\d{4}$` (esempi validi: `+39 333 123 4567`, `333-123-4567`, `3331234567`).
- **Validazione Upload Immagini:** Limite massimo **2 MB** (2.097.152 byte), estensioni consentite jpg, jpeg, png, gif, webp, verifica effettiva del contenuto binario tramite `getimagesize()` e rinomina univoca con `uniqid("emp_", true)`.
- **Sicurezza Database:** Tutte le query SQL (inclusi i filtri dinamici e la paginazione) utilizzano _Prepared Statements_ (`mysqli_prepare`) per prevenire SQL Injection.
- **Sicurezza Sessioni e Form:** Password cifrate con `password_hash(..., PASSWORD_DEFAULT)`, rigenerazione dell'ID di sessione al login (`session_regenerate_id(true)`), protezione CSRF tramite token a 256 bit (`random_bytes(32)`) nella dashboard amministratore ed escape sistematico con `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` contro attacchi XSS.
