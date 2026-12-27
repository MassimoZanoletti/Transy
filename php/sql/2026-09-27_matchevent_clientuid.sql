-- Sincronizzazione eventi partita da Transy (api_matchevent.php, operation=sync):
-- identificativo generato dal client per rendere idempotente il reinvio dello stesso evento
-- (es. richiesta arrivata al server ma risposta persa per mancanza di connessione).
-- Nullable: gli eventi inseriti senza clientuid (vecchie chiamate, migrazione dal Delphi) restano validi;
-- in MySQL l'indice UNIQUE ammette più righe con valore NULL.

ALTER TABLE bbs_matchevent
   ADD COLUMN clientuid VARCHAR(36) NULL DEFAULT NULL;

ALTER TABLE bbs_matchevent
   ADD UNIQUE INDEX ux_matchevent_clientuid (clientuid);
