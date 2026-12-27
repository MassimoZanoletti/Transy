# Migrazione BSDE (Access) -> Transy (MySQL): una stagione con un campionato e tutte le sue fasi, nel tenant 2.
# Legge old.json + log eventi/snapshot XML di ogni partita (export.ps1, nella cartella di lavoro), verifica gli
# eventi contro lo snapshot statistico di BSDE e genera lo script SQL.
# Uso: python convert.py <cartella di lavoro> <file .sql da generare>
# (2026-10-03: stagione 6 / campionato 18 / fase 42; 2026-10-12: stagione 5 / campionato 15 / fasi 36 e 40)
import json, re, uuid, collections, os, sys

WORK = sys.argv[1]
SQL_OUT = sys.argv[2]
TENANT = 2
d = json.load(open(os.path.join(WORK, 'old.json'), encoding='utf-8'))

def blob(mh_id, kind):
    return open(os.path.join(WORK, f'{kind}{mh_id}.{"txt" if kind == "ev" else "xml"}'), encoding='utf-8').read()

def q(v):
    if v is None:
        return 'NULL'
    if isinstance(v, bool):
        return '1' if v else '0'
    if isinstance(v, (int, float)):
        return str(v)
    s = str(v).replace('\\', '\\\\').replace("'", "''")
    return f"'{s}'"

def color(bgr):
    # TColor Delphi = $00BBGGRR -> #RRGGBB
    v = int(bgr or 0)
    r, g, b = v & 0xFF, (v >> 8) & 0xFF, (v >> 16) & 0xFF
    return f'#{r:02X}{g:02X}{b:02X}'

def timeouts(s):
    s = (s or '').ljust(9, '0')[:9]
    return ''.join('X' if c == '1' else 'o' for c in s)

def snapshot(s):
    # '111000000' -> 'XX|XOO|OOOO' (formato TMatchTeam.GetTimeoutSnapshot)
    s = (s or '').ljust(9, '0')[:9]
    m = ['X' if c == '1' else 'O' for c in s]
    return f"{''.join(m[0:2])}|{''.join(m[2:5])}|{''.join(m[5:9])}"

# ------------------------------------------------------------------ snapshot XML (non è XML valido: regex)
def parse_xml(txt):
    teams = {}
    for side in ('MyTeam', 'OpponentTeam'):
        blk = re.search(rf'<{side}>(.*?)</{side}>', txt, re.S).group(1)
        players = {}
        for pm in re.finditer(r'<Player(\d+)>(.*?)</Player\1>', blk, re.S):
            pb = pm.group(2)
            g = lambda tag: re.search(rf'<{tag}>(.*?)</{tag}>', pb, re.S).group(1)
            falli = []
            for fm in re.finditer(r'<Fallo(\d+)>(.*?)</Fallo\1>', pb, re.S):
                fb = fm.group(2)
                fg = lambda tag: re.search(rf'<{tag}>(.*?)</{tag}>', fb).group(1)
                if fg('Commesso') == 'true':
                    falli.append({'quarto': int(fg('Quarto')), 'liberi': int(fg('NumLiberi')),
                                  'tecnico': fg('Tecnico') == 'true', 'intenz': fg('Intenzionale') == 'true',
                                  'antisp': fg('Antisportivo') == 'true', 'espuls': fg('Espulsione') == 'true'})
            realiz = []
            for rm in re.finditer(r'<Realizzazione(\d+)>(.*?)</Realizzazione\1>', pb, re.S):
                rb = rm.group(2)
                rg = lambda tag: int(re.search(rf'<{tag}>(.*?)</{tag}>', rb).group(1))
                realiz.append({'q': rg('Quarto'), 't': rg('Tempo'), 'tipo': rg('Tipo'), 'punti': rg('Punti'), 'x': rg('PosX'), 'y': rg('PosY')})
            players[int(g('PlayerRecID'))] = {
                'name': g('Name'), 'rd': int(g('RimbDifesa')), 'ra': int(g('RimbAttacco')), 'pp': int(g('PallePerse')),
                'pr': int(g('PalleRecuperate')), 'sts': int(g('StoppateSubite')), 'stf': int(g('StoppateFatte')),
                'as': int(g('Assist')), 'fs': int(g('FalliSubiti')), 'falli': falli, 'realiz': realiz}
        dati = re.search(r'<Dati>(.*?)</Dati>', blk, re.S).group(1)
        dg = lambda tag: int(re.search(rf'<{tag}>(.*?)</{tag}>', dati).group(1))
        teams[side] = {'players': players, 'pp': dg('PPerse'), 'pr': dg('Precuperate'), 'rd': dg('RimbDifesa'), 'ra': dg('RimbAttacco')}
    return teams

# ------------------------------------------------------------------ log eventi
TIPI = {
    'TL no': ('SHOT', 'TL', 0), 'TL Ok': ('SHOT', 'TL', 1), 'T2 no': ('SHOT', 'T2', 0), 'T2 Ok': ('SHOT', 'T2', 1),
    'T3 no': ('SHOT', 'T3', 0), 'T3 No': ('SHOT', 'T3', 0), 'T3 Ok': ('SHOT', 'T3', 1),
    'FFatto': ('FOUL', None, None), 'FSubito': ('FOUL_SUFFERED', None, None),
    'Rimb Dif': ('REBOUND', 'DEF', None), 'Rimb Att': ('REBOUND', 'OFF', None),
    'P Persa': ('TURNOVER', None, None), 'P Recup': ('STEAL', None, None),
    'Stop Sub': ('BLOCK', 'SUBITA', None), 'Stop Fat': ('BLOCK', 'FATTA', None), 'Assist': ('ASSIST', None, None),
    'Sostit': ('SUBSTITUTION', None, None), 'Quintet': ('STARTING_FIVE', None, None),
    'TimeStart': ('CLOCK_START', None, None), 'TimeStop': ('CLOCK_STOP', None, None), 'Checkpoint': ('CHECKPOINT', None, None),
}

def parse_log(mh, roster):
    # numero di maglia (nella partita) -> id vecchio del giocatore, per squadra
    nums = {True: {}, False: {}}
    for r in roster:
        nums[bool(r['IsMyTeam'])][str(r['PlayNumber']).strip()] = r['LinkPlayer']
    def pid(my, num):
        num = (num or '').strip()
        if num == '':
            return None
        if num not in nums[my]:
            raise Exception(f'match {mh["ID"]}: numero {num} non nel roster ({"MyTeam" if my else "OppoTeam"})')
        return nums[my][num]
    evs = []
    for ln, line in enumerate(blob(mh['ID'], 'ev').splitlines(), 1):
        if not line.strip():
            continue
        f = line.split('|')
        qn = int(f[0][1:])
        mm, ss = f[1].split(':')
        t = int(mm) * 60 + int(ss)
        name = f[2].strip()
        if name not in TIPI:
            raise Exception(f'match {mh["ID"]} riga {ln}: tipo sconosciuto {name!r}')
        etype, sub, made = TIPI[name]
        ev = {'q': qn, 't': t, 'type': etype, 'my': True, 'p1': None, 'p2': None, 'sub': sub, 'shottype': None,
              'made': None, 'points': None, 'ft': None, 'x': None, 'y': None, 'desc': '', 'iparam': 0, 'line': ln, 'raw': line}
        if etype in ('CLOCK_START', 'CLOCK_STOP'):
            if f[3].strip().startswith('Qrt'):
                ev['iparam'] = 1
                ev['type'] = 'PERIOD_START' if etype == 'CLOCK_START' else 'PERIOD_END'
        elif etype == 'CHECKPOINT':
            ev['desc'] = 'CheckPoint'
        else:
            my = f[3].strip() == 'MyTeam'
            ev['my'] = my
            if etype == 'SUBSTITUTION':
                ev['p1'] = pid(my, f[4].strip()[3:])
                ev['p2'] = pid(my, f[5].strip()[2:])
            else:
                ev['p1'] = pid(my, f[4])
            if etype == 'SHOT':
                ev['shottype'] = sub
                ev['sub'] = None
                ev['made'] = made
                ev['points'] = {'TL': 1, 'T2': 2, 'T3': 3}[sub] if made else 0
                if sub != 'TL' and len(f) > 8 and ';' in f[8]:
                    x, y = (int(v) for v in f[8].split(';'))
                    if (x, y) != (-1, -1):
                        ev['x'], ev['y'] = x, y
            if etype == 'TURNOVER' and len(f) > 6:
                ev['desc'] = f[6].strip()
        evs.append(ev)
    return evs

# ------------------------------------------------------------------ verifica eventi vs snapshot
def verifica(mh, evs, snap):
    problemi = []
    per = collections.defaultdict(collections.Counter)
    team = {True: collections.Counter(), False: collections.Counter()}
    for e in evs:
        key = {'REBOUND': 'rd' if e['sub'] == 'DEF' else 'ra', 'TURNOVER': 'pp', 'STEAL': 'pr', 'ASSIST': 'as',
               'FOUL_SUFFERED': 'fs', 'FOUL': 'ff'}.get(e['type'])
        if e['type'] == 'BLOCK':
            key = 'stf' if e['sub'] == 'FATTA' else 'sts'
        if e['type'] == 'SHOT':
            key = f"{e['shottype']}{'ok' if e['made'] else 'no'}"
        if key is None:
            continue
        if e['p1'] is None:
            team[e['my']][key] += 1
        else:
            per[e['p1']][key] += 1
    for side, my in (('MyTeam', True), ('OpponentTeam', False)):
        st = snap[side]
        for k in ('rd', 'ra', 'pp', 'pr'):
            if team[my][k] != st[k]:
                problemi.append(f'{side} (squadra) {k}: eventi {team[my][k]} / BSDE {st[k]}')
        for opid, p in st['players'].items():
            c = per.get(opid, collections.Counter())
            for k in ('rd', 'ra', 'pp', 'pr', 'as', 'fs', 'stf', 'sts'):
                if c[k] != p[k]:
                    problemi.append(f'{p["name"]} {k}: eventi {c[k]} / BSDE {p[k]}')
            if c['ff'] != len(p['falli']):
                problemi.append(f'{p["name"]} falli: eventi {c["ff"]} / BSDE {len(p["falli"])}')
            for tipo, tl in ((1, 'TL'), (2, 'T2'), (3, 'T3')):
                ok = sum(1 for r in p['realiz'] if r['tipo'] == tipo and r['punti'] > 0)
                no = sum(1 for r in p['realiz'] if r['tipo'] == tipo and r['punti'] == 0)
                if (c[tl + 'ok'], c[tl + 'no']) != (ok, no):
                    problemi.append(f'{p["name"]} {tl}: eventi {c[tl+"ok"]}/{c[tl+"ok"]+c[tl+"no"]} / BSDE {ok}/{ok+no}')
    return problemi

def togli_falli_doppi(evs, snap):
    # Il log BSDE a volte ripete la stessa riga di fallo (stesso giocatore, quarto e tempo) senza che il fallo
    # sia stato contato: se il giocatore ha nel log più falli che nello snapshot, si tolgono le righe identiche
    # alla precedente finché i conti tornano
    falli = {pid: len(p['falli']) for side in snap.values() for pid, p in side['players'].items()}
    conta = collections.Counter(e['p1'] for e in evs if e['type'] == 'FOUL' and e['p1'] is not None)
    scartati = []
    prev = None
    for e in list(evs):
        if e['type'] != 'FOUL':
            continue
        if prev and (e['raw'] == prev['raw']) and (conta[e['p1']] > falli.get(e['p1'], 0)):
            evs.remove(e)
            conta[e['p1']] -= 1
            scartati.append(e['raw'])
            continue
        prev = e
    return scartati


def dettagli_falli(evs, snap):
    # k-esimo fallo del giocatore nel log <-> k-esimo fallo commesso nello snapshot (tipo e liberi)
    falli = {pid: list(p['falli']) for side in snap.values() for pid, p in side['players'].items()}
    idx = collections.Counter()
    avvisi = []
    for e in evs:
        if e['type'] != 'FOUL' or e['p1'] is None:
            continue
        lst = falli.get(e['p1'], [])
        k = idx[e['p1']]
        idx[e['p1']] += 1
        if k >= len(lst):
            e['sub'], e['ft'] = 'PERSONALE', 0
            avvisi.append(f'fallo senza dettagli: {e["raw"]}')
            continue
        fl = lst[k]
        if fl['quarto'] != e['q']:
            avvisi.append(f'fallo quarto diverso (log Q{e["q"]}, BSDE Q{fl["quarto"]}): {e["raw"]}')
        e['sub'] = 'ESPULSIONE' if fl['espuls'] else 'ANTISPORTIVO' if (fl['antisp'] or fl['intenz']) else 'TECNICO' if fl['tecnico'] else 'PERSONALE'
        e['ft'] = fl['liberi']
    return avvisi

# ------------------------------------------------------------------ SQL
out = []
w = out.append
s = d['season'][0]
c = d['champ'][0]
w(f"-- Migrazione BSDE -> Transy: stagione {s['DispName']}, campionato {c['DispName']} ({c['Abbrev']}), "
  f"fasi {', '.join(p['DispName'] for p in d['phase'])}, nel tenant {TENANT} \"Sarezzo\"")
w('-- Generato da convert.py. Eseguire UNA sola volta (crea righe nuove ad ogni esecuzione).')
w('SET NAMES utf8mb4;')
w('')
w(f"INSERT INTO bbs_seasons (nome, abbrev, tenantid_link) VALUES ({q(s['DispName'])}, {q(s['Abbrev'])}, {TENANT});")
w('SET @season = LAST_INSERT_ID();')
w(f"INSERT INTO bbs_champ (nome, abbrev, seasonid_link) VALUES ({q(c['DispName'])}, {q(c['Abbrev'])}, @season);")
w('SET @champ = LAST_INSERT_ID();')
for p in d['phase']:
    w(f"INSERT INTO bbs_phase (nome, abbrev, exportfolder, champid_link) VALUES ({q(p['DispName'])}, {q(p['Abbrev'])}, {q(p['ExcelExportFolder'] or '')}, @champ);")
    w(f"SET @phase_{p['ID']} = LAST_INSERT_ID();")
w('')
w('-- squadre')
for t in d['team']:
    w(f"INSERT INTO bbs_team (nome, abbrev, logo, champid_link) VALUES ({q(t['DispName'])}, {q(t['Abbrev'])}, {q(t['Logo'] or '')}, @champ);")
    w(f"SET @team_{t['ID']} = LAST_INSERT_ID();")
w('')
w('-- giocatori')
for pl in d['player']:
    w(f"INSERT INTO bbs_player (cognome, nome, nomedisp, anno, ruolo, numero, altezza, foto, teamid_link) VALUES "
      f"({q(pl['LastName'] or '')}, {q(pl['FirstName'] or '')}, {q(pl['DispName'])}, {int(pl['BirthYear'] or 0)}, '', "
      f"{q(str(pl['PlayNumber'] or ''))}, 0, '', @team_{pl['LinkTeam']});")
    w(f"SET @player_{pl['ID']} = LAST_INSERT_ID();")
w('')

# allenatori: nel vecchio DB sono testo nell'intestazione partita; una riga bbs_coach per (squadra, nome)
coaches = {}
for mh in d['matchheader']:
    for team_id, n in ((mh['LinkMyTeam'], mh['MyCoach1']), (mh['LinkMyTeam'], mh['MyCoach2']),
                       (mh['LinkOpponentTeam'], mh['OppCoach1']), (mh['LinkOpponentTeam'], mh['OppCoach2'])):
        n = (n or '').strip()
        if n and (team_id, n) not in coaches:
            coaches[(team_id, n)] = len(coaches) + 1
w('-- allenatori')
for (team_id, n), k in coaches.items():
    w(f"INSERT INTO bbs_coach (nome, teamid_link) VALUES ({q(n)}, @team_{team_id});")
    w(f"SET @coach_{k} = LAST_INSERT_ID();")
coach = lambda team_id, n: f"@coach_{coaches[(team_id, n.strip())]}" if (n or '').strip() else '0'
w('')

report = []
tot_eventi = 0
for mh in d['matchheader']:
    mid = mh['ID']
    roster = [r for r in d['matchroster'] if r['LinkMatchHeader'] == mid]
    snap = parse_xml(blob(mid, 'data'))
    evs = parse_log(mh, roster)
    scartati = togli_falli_doppi(evs, snap)
    problemi = verifica(mh, evs, snap)
    avvisi = dettagli_falli(evs, snap)
    report.append((mh['Title'], len(evs), problemi, avvisi + [f'scartato fallo doppio: {x}' for x in scartati]))

    w(f"-- ===================== partita {mh['Title']}")
    w("INSERT INTO bbs_matchheader (phaseid_link, myteamid_link, oppoteamid_link, title, matchnumber, matchdate, athome, "
      "arbitro1, arbitro2, mycoach1id_link, mycoach2id_link, oppocoach1id_link, oppocoach2id_link, myteamdelta, oppoteamdelta, "
      "myteamcolor, oppoteamcolor, location, giornata, myteamtimeout, oppoteamtimeout, matchstatus, matcheventsfile, "
      "matchdatafile, myteamincampo, oppoteamincampo, myteampoints, oppoteampoints, exportedfile) VALUES (")
    w(f"   @phase_{mh['LinkPhase']}, @team_{mh['LinkMyTeam']}, @team_{mh['LinkOpponentTeam']}, {q(mh['Title'])}, {q(str(mh['Number']))}, "
      f"{q(mh['PlayDate'])}, {q(bool(mh['Home']))}, {q(mh['Referee1'] or '')}, {q(mh['Referee2'] or '')}, "
      f"{coach(mh['LinkMyTeam'], mh['MyCoach1'])}, {coach(mh['LinkMyTeam'], mh['MyCoach2'])}, "
      f"{coach(mh['LinkOpponentTeam'], mh['OppCoach1'])}, {coach(mh['LinkOpponentTeam'], mh['OppCoach2'])}, "
      f"{int(mh['MyResultDelta'] or 0)}, {int(mh['OppResultDelta'] or 0)}, {q(color(mh['MyTeamColor']))}, {q(color(mh['OppTeamColor']))}, "
      f"{q(mh['Location'] or '')}, {q(mh['Day'] or '')}, {q(timeouts(mh['MyTeamTimeout']))}, {q(timeouts(mh['OppoTeamTimeout']))}, "
      f"'Termin', '', '', '', '', {int(mh['MyTeamPoints'] or 0)}, {int(mh['OppTeamPoints'] or 0)}, '');")
    w(f"SET @mh_{mid} = LAST_INSERT_ID();")
    for r in roster:
        w(f"INSERT INTO bbs_matchroster (matchheaderid_link, playerid_link, playnumber, capitano, ismyteam, quintetto, dbgmatch, dbgplayer, type) "
          f"VALUES (@mh_{mid}, @player_{r['LinkPlayer']}, {q(str(r['PlayNumber']))}, {q(bool(r['Captain']))}, {q(bool(r['IsMyTeam']))}, "
          f"{q(bool(r['Quintetto']))}, {q(r['DbgMatch'] or '')}, {q(r['DbgPlayer'] or '')}, '');")
    # quarti giocati, con punteggio progressivo (nel vecchio DB i punti sono quelli del singolo quarto)
    qrts = sorted([x for x in d['quarter'] if x['LinkMatchHeader'] == mid and x['Status'] > 0], key=lambda x: x['Num'])
    my_tot = opp_tot = 0
    for x in qrts:
        w(f"INSERT INTO bbs_quarter (matchheaderid_link, num, isregular, status, myteamstartpoint, oppoteamstartpoint, myteamcurrpoint, "
          f"oppoteamcurrpoint, myteamfouls, oppoteamfouls, myteambonus, oppoteambonus, timeremaining) VALUES (@mh_{mid}, {x['Num']}, "
          f"{q(x['Num'] <= 4)}, 'PLAYED', {my_tot}, {opp_tot}, {my_tot + x['MyTeamCurrPoint']}, {opp_tot + x['OppTeamCurrPoint']}, "
          f"{x['MyTeamFouls']}, {x['OppTeamFouls']}, {q(bool(x['MyTeamBonus']))}, {q(bool(x['OppTeamBonus']))}, 0);")
        w(f"SET @q_{mid}_{x['Num']} = LAST_INSERT_ID();")
        my_tot += x['MyTeamCurrPoint']
        opp_tot += x['OppTeamCurrPoint']
    # timeout: nel log BSDE non ci sono; un evento TIMEOUT per squadra alla fine dell'ultimo quarto con la
    # situazione finale (come la registra Transy dopo l'OK nella dialog timeout)
    last = evs[-1]
    for my, ts in ((True, mh['MyTeamTimeout']), (False, mh['OppoTeamTimeout'])):
        if '1' in (ts or ''):
            snp = snapshot(ts)
            a, b, c3 = snp.split('|')
            evs.append({'q': last['q'], 't': last['t'], 'type': 'TIMEOUT', 'my': my, 'p1': None, 'p2': None, 'sub': snp,
                        'shottype': None, 'made': None, 'points': None, 'ft': None, 'x': None, 'y': None,
                        'desc': f'1T {a} 2T {b} Supl {c3}', 'desc2': f'OO|OOO|OOOO>{snp}', 'iparam': 0})
    seq = collections.Counter()
    for e in evs:
        if e['q'] not in [x['Num'] for x in qrts]:
            raise Exception(f'match {mid}: evento in un quarto non giocato: {e}')
        seq[e['q']] += 1000
        extra = json.dumps({'desc': e['desc'], 'desc2': e.get('desc2', ''), 'iParam': e['iparam']}, separators=(',', ':'))
        w("INSERT INTO bbs_matchevent (matchheaderid_link, quarterid_link, seq, timeremaining, eventtype, ismyteam, playerid_link, "
          "player2id_link, subtype, shottype, made, points, ftawarded, courtx, courty, extra, clientuid) VALUES ("
          f"@mh_{mid}, @q_{mid}_{e['q']}, {seq[e['q']]}, {e['t']}, {q(e['type'])}, {q(e['my'])}, "
          f"{'@player_' + str(e['p1']) if e['p1'] else 'NULL'}, {'@player_' + str(e['p2']) if e['p2'] else 'NULL'}, "
          f"{q(e['sub'])}, {q(e['shottype'])}, {q(e['made'])}, {q(e['points'])}, {q(e['ft'])}, {q(e['x'])}, {q(e['y'])}, "
          f"{q(extra)}, {q(str(uuid.uuid4()))});")
        tot_eventi += 1
    w('')

w("SELECT @season AS season, @champ AS champ, " + ', '.join(f"@phase_{p['ID']} AS phase_{p['ID']}" for p in d['phase']) + ";")
open(SQL_OUT, 'w', encoding='utf-8', newline='\n').write('\n'.join(out) + '\n')

print(f"squadre {len(d['team'])}, giocatori {len(d['player'])}, allenatori {len(coaches)}, partite {len(d['matchheader'])}, "
      f"roster {len(d['matchroster'])}, eventi {tot_eventi}")
for title, n, problemi, avvisi in report:
    print(f'\n== {title}: {n} righe di log')
    print('  differenze eventi/BSDE:', 'nessuna' if not problemi else '')
    for x in problemi: print('   -', x)
    print('  avvisi falli:', 'nessuno' if not avvisi else '')
    for x in avvisi: print('   -', x)
