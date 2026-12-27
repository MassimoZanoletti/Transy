-- Transy: aggiunge il tipo evento CHECKPOINT (segnaposto inserito dall'operatore durante la partita,
-- senza effetti sulle statistiche). Il valore va in fondo all'elenco: i valori esistenti non cambiano.
-- Tenere allineato con $EVENT_TYPES in api_matchevent.php.

ALTER TABLE bbs_matchevent
   MODIFY COLUMN eventtype ENUM('CLOCK_START','CLOCK_STOP','PERIOD_START','PERIOD_END','TIMEOUT','STARTING_FIVE',
                                'SUBSTITUTION','FOUL','FOUL_SUFFERED','SHOT','ASSIST','REBOUND','TURNOVER','STEAL',
                                'BLOCK','CHECKPOINT') NOT NULL;
