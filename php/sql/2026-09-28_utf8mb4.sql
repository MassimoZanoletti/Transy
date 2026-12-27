-- Conversione delle tabelle bbs_* da latin1 a utf8mb4 (MySQL 5.6, MyISAM).
--
-- Situazione di partenza (diagnosi del 2026-09-28): connessione PDO latin1 (DSN senza charset) e colonne
-- latin1, quindi nessuna conversione: le colonne contengono i byte UTF-8 inviati da PHP (es. "e accentata"
-- = C3 A8 salvata come due caratteri latin1). Per questo NON si usa "CONVERT TO CHARACTER SET", che
-- convertirebbe quei byte una seconda volta: ogni colonna di testo passa prima a un tipo binario (i byte
-- restano identici) e poi a utf8mb4 (gli stessi byte vengono letti come UTF-8).
-- bbs_matchevent e' gia' utf8mb4 e non contiene testi non ASCII: non va toccata.
--
-- ORDINE DEL DEPLOY (farlo quando l'app non e' in uso, non durante una partita):
--   1. backup completo del database (phpMyAdmin > Esporta);
--   2. eseguire questo script;
--   3. SUBITO DOPO caricare database.php con "charset=utf8mb4" nel DSN: tra il punto 2 e il punto 3 le
--      letture dei testi con accenti restituiscono JSON non valido.
--
-- Nessun indice supera il limite MyISAM di 1000 byte: l'unico indice su un testo e' bbs_seasons.tenant
-- (tenantid_link, nome varchar(50) = 200 byte in utf8mb4).

-- ---------------------------------------------------------------------------------------------------------
-- Passo 1: testo latin1 -> binario (stessi byte)
-- ---------------------------------------------------------------------------------------------------------

ALTER TABLE bbs_bench
   MODIFY dbgmatch VARBINARY(255) NOT NULL,
   MODIFY dbgcoach VARBINARY(255) NOT NULL;

ALTER TABLE bbs_champ
   MODIFY nome   VARBINARY(50) NOT NULL,
   MODIFY abbrev VARBINARY(10) NOT NULL;

ALTER TABLE bbs_coach
   MODIFY nome VARBINARY(50) NOT NULL;

ALTER TABLE bbs_log
   MODIFY timecode   VARBINARY(30)  NOT NULL,
   MODIFY username   VARBINARY(50)  NOT NULL,
   MODIFY operation  VARBINARY(50)  NOT NULL,
   MODIFY parameters VARBINARY(255) NOT NULL;

ALTER TABLE bbs_matchheader
   MODIFY title           VARBINARY(50)  NOT NULL,
   MODIFY matchnumber     VARBINARY(20)  NOT NULL,
   MODIFY matchdate       VARBINARY(20)  NOT NULL,
   MODIFY giornata        VARBINARY(10)  NOT NULL,
   MODIFY location        VARBINARY(20)  NOT NULL,
   MODIFY myteamcolor     VARBINARY(20)  NOT NULL,
   MODIFY oppoteamcolor   VARBINARY(20)  NOT NULL,
   MODIFY arbitro1        VARBINARY(50)  NOT NULL,
   MODIFY arbitro2        VARBINARY(50)  NOT NULL,
   MODIFY myteamtimeout   VARBINARY(10)  NOT NULL,
   MODIFY oppoteamtimeout VARBINARY(10)  NOT NULL,
   MODIFY matchstatus     VARBINARY(8)   NOT NULL,
   MODIFY myteamincampo   VARBINARY(20)  NOT NULL,
   MODIFY oppoteamincampo VARBINARY(20)  NOT NULL,
   MODIFY exportedfile    VARBINARY(256) NOT NULL,
   MODIFY matcheventsfile BLOB           NOT NULL,
   MODIFY matchdatafile   BLOB           NOT NULL;

ALTER TABLE bbs_matchroster
   MODIFY playnumber VARBINARY(10)  NOT NULL,
   MODIFY dbgmatch   VARBINARY(255) NOT NULL COMMENT 'nome del match',
   MODIFY dbgplayer  VARBINARY(255) NOT NULL COMMENT 'nome del giocatore',
   MODIFY type       VARBINARY(255) NOT NULL;

ALTER TABLE bbs_phase
   MODIFY nome         VARBINARY(50)  NOT NULL,
   MODIFY abbrev       VARBINARY(10)  NOT NULL,
   MODIFY exportfolder VARBINARY(255) NOT NULL;

ALTER TABLE bbs_player
   MODIFY cognome  VARBINARY(20)  NOT NULL,
   MODIFY nome     VARBINARY(20)  NOT NULL,
   MODIFY nomedisp VARBINARY(20)  NOT NULL,
   MODIFY ruolo    VARBINARY(20)  NOT NULL,
   MODIFY numero   VARBINARY(10)  NOT NULL,
   MODIFY foto     VARBINARY(255) NOT NULL;

ALTER TABLE bbs_quarter
   MODIFY num VARBINARY(5) NOT NULL;

ALTER TABLE bbs_seasons
   MODIFY nome   VARBINARY(50) NOT NULL,
   MODIFY abbrev VARBINARY(10) NOT NULL;

ALTER TABLE bbs_team
   MODIFY nome   VARBINARY(50)  NOT NULL,
   MODIFY abbrev VARBINARY(10)  NOT NULL,
   MODIFY logo   VARBINARY(255) NOT NULL;

ALTER TABLE bbs_tenant
   MODIFY nome VARBINARY(50) NOT NULL;

ALTER TABLE bbs_users
   MODIFY nome       VARBINARY(50) NOT NULL,
   MODIFY password   VARBINARY(50) NOT NULL,
   MODIFY ruolo_desc VARBINARY(20) NOT NULL;

-- ---------------------------------------------------------------------------------------------------------
-- Passo 2: binario -> utf8mb4 (stessi byte, letti come UTF-8) e charset predefinito della tabella
-- VARCHAR(n) in utf8mb4 conta caratteri, non byte: nessun valore esistente puo' essere troncato.
-- ---------------------------------------------------------------------------------------------------------

ALTER TABLE bbs_bench
   MODIFY dbgmatch VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY dbgcoach VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

ALTER TABLE bbs_champ
   MODIFY nome   VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY abbrev VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

ALTER TABLE bbs_coach
   MODIFY nome VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

ALTER TABLE bbs_log
   MODIFY timecode   VARCHAR(30)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY username   VARCHAR(50)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY operation  VARCHAR(50)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY parameters VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

ALTER TABLE bbs_matchheader
   MODIFY title           VARCHAR(50)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY matchnumber     VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY matchdate       VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY giornata        VARCHAR(10)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY location        VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY myteamcolor     VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY oppoteamcolor   VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY arbitro1        VARCHAR(50)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY arbitro2        VARCHAR(50)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY myteamtimeout   VARCHAR(10)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY oppoteamtimeout VARCHAR(10)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY matchstatus     VARCHAR(8)   CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY myteamincampo   VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY oppoteamincampo VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY exportedfile    VARCHAR(256) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY matcheventsfile TEXT         CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY matchdatafile   TEXT         CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

ALTER TABLE bbs_matchroster
   MODIFY playnumber VARCHAR(10)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY dbgmatch   VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT 'nome del match',
   MODIFY dbgplayer  VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL COMMENT 'nome del giocatore',
   MODIFY type       VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

ALTER TABLE bbs_phase
   MODIFY nome         VARCHAR(50)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY abbrev       VARCHAR(10)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY exportfolder VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

ALTER TABLE bbs_player
   MODIFY cognome  VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY nome     VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY nomedisp VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY ruolo    VARCHAR(20)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY numero   VARCHAR(10)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY foto     VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

-- bbs_quarter.status: il client (Transy) invia 'PLAYED' per un quarto concluso, ma l'enum prevedeva 'DONE':
-- MySQL (non strict) salvava silenziosamente una stringa vuota. Si aggiunge 'PLAYED' ('DONE' resta per
-- compatibilita') e le righe rimaste vuote diventano 'PLAYED'.
ALTER TABLE bbs_quarter
   MODIFY num    VARCHAR(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY status ENUM('NOTPLAYED','PLAYING','PLAYED','DONE') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'NOTPLAYED',
   DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

UPDATE bbs_quarter SET status = 'PLAYED' WHERE status = '';

ALTER TABLE bbs_seasons
   MODIFY nome   VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY abbrev VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

ALTER TABLE bbs_team
   MODIFY nome   VARCHAR(50)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY abbrev VARCHAR(10)  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY logo   VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

ALTER TABLE bbs_tenant
   MODIFY nome VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

ALTER TABLE bbs_users
   MODIFY nome       VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY password   VARCHAR(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   MODIFY ruolo_desc VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
   DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

-- ---------------------------------------------------------------------------------------------------------
-- Verifica (facoltativa): i byte devono essere invariati, "e accentata" = C3A8
-- ---------------------------------------------------------------------------------------------------------
-- SELECT nomedisp, HEX(nomedisp), LENGTH(nomedisp), CHAR_LENGTH(nomedisp) FROM bbs_player
--    WHERE LENGTH(nomedisp) <> CHAR_LENGTH(nomedisp);
-- (dopo la conversione "Deidonè M." deve avere CHAR_LENGTH 10 e LENGTH 11)
