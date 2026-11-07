import {ChangeDetectorRef, Component, OnInit} from '@angular/core';
import {Router} from "@angular/router";
import {firstValueFrom} from "rxjs";
import {ButtonModule} from "primeng/button";
import {DividerModule} from "primeng/divider";
import {TableModule} from "primeng/table";
import {FormsModule} from "@angular/forms";
import {SelectButtonModule} from "primeng/selectbutton";
import {
   IDSChamp,
   IDSMatchHeader,
   IDSTeam,
   MessDlgData,
   TDSMatchRoster
} from "../../models/datamod";
import {TCurrMatch} from "../../common/curr-match";
import {TOperationList} from "../../common/operation";
import {TempoStr, TTiriStat} from "../../common/statistiche";
import {
   AccumulaGiocatori,
   BoxPartita,
   MediePartite,
   QuartiGiocati,
   RicostruisciPartita,
   RigaPartita,
   RigaQuarto,
   TotaliPartite,
   TGiocatoreStatCamp,
   TRigaStatCamp,
   DatiPartita
} from "../../common/statistiche-campionato";
import {MatchheaderService} from "../../services/matchheader.service";
import {MatchrosterService} from "../../services/matchroster.service";
import {TeamService} from "../../services/team.service";
import {MatchSyncService} from "../../services/match-sync.service";
import {MessageDialogService} from "../../services/message-dialog.service";
import {PdfSaveService} from "../../services/pdf-save.service";
import { UnaAllaVolta } from '../../common/una-alla-volta';
import {BoxVuoto, CalcolaFourFactors, MiglioreFF, NetRtg, NumFF, SommaBox, TabellaFourFactorsPdf, TBoxSquadra, TFourFactors} from "../../common/four-factors";
import {FourFactorsCompComponent} from "../../common/four-factors-comp/four-factors-comp.component";
import {TabellaQuintettiPdf, TQuintettoStat} from "../../common/quintetti";
import {QuintettiCompComponent} from "../../common/quintetti-comp/quintetti-comp.component";
import {CoppieOnoffCompComponent} from "../../common/coppie-onoff-comp/coppie-onoff-comp.component";
import {MatriceCoppie, MatriceCoppiePdf, OnOff, TabellaOnOffPdf} from "../../common/coppie-onoff";
import {COLORE_LORO, COLORE_NOI_PDF, MinutiDiGioco, SerieDifferenza} from "../../common/grafico-differenza";
import {
   AccumulaTimeout,
   EsitiTimeout,
   InvertiEsito,
   InvertiParziale,
   MIN_PARZIALE,
   Parziali,
   RiepilogoVuoto,
   TabelleParzialiTimeoutPdf,
   TParziale,
   TRiepilogoTimeout
} from "../../common/parziali-timeout";
import {ParzialiTimeoutCompComponent} from "../../common/parziali-timeout-comp/parziali-timeout-comp.component";
import {CalcolaClutch, ClutchVuoto, SommaClutch, TabelleClutchPdf, TClutch} from "../../common/clutch";
import {ClutchCompComponent} from "../../common/clutch-comp/clutch-comp.component";
import {CalcolaUsage, DisegnaUsagePdf, MinSecondiCampionato, TabellaUsagePdf, TUsageSquadra} from "../../common/usage";
import {UsageCompComponent} from "../../common/usage-comp/usage-comp.component";
import {CalcolaRadar, PagineRadarPdf, TRadar} from "../../common/radar";
import {RadarCompComponent} from "../../common/radar-comp/radar-comp.component";
import {AndamentoGiocatori, TabellaSparklinePdf, TAndamentoGiocatore} from "../../common/andamento-giocatori";
import {AndamentoGiocatoriCompComponent} from "../../common/andamento-giocatori-comp/andamento-giocatori-comp.component";
import {ConfrontoVintePerse, TabelleConfrontoPdf, TConfronto, TPartitaConfronto} from "../../common/confronto";
import {ConfrontoCompComponent} from "../../common/confronto-comp/confronto-comp.component";
import {CalcolaZone, CaricaImmagineCampo, PaginaZonePdf, SommaZone, TMappaZone, ZoneVuote} from "../../common/zone-tiro";
import {ZoneTiroCompComponent} from "../../common/zone-tiro-comp/zone-tiro-comp.component";
import {DatiAndamento, DisegnaAndamentoPdf, TMetricaAndamento} from "../../common/andamento-campionato";
import {AndamentoCampionatoCompComponent} from "../../common/andamento-campionato-comp/andamento-campionato-comp.component";
import {TestoTooltip, TooltipSvgDirective} from "../../common/tooltip-svg.directive";
import {CreaTorta, PathFetta, PercFetta, PoligonoFetta, PuntoTorta, TFettaTorta, TTorta} from "../../common/torte-quarti";
import {PreparaFontPdf} from "../../common/font-pdf";



// Dati passati dalla finestra "Statistiche campionato" della Dashboard (router state)
export interface TStatCampionatoParams
{
   team: IDSTeam;
   champ: IDSChamp;
   matches: Array<IDSMatchHeader>;
   quarti?: boolean;           // sotto ogni partita, una riga per ciascun quarto giocato
}



@Component ({
               selector:    'app-stat-campionato-page',
               standalone:  true,
               imports: [
                  ButtonModule,
                  TooltipSvgDirective,
                  DividerModule,
                  TableModule,
                  FourFactorsCompComponent,
                  QuintettiCompComponent,
                  CoppieOnoffCompComponent,
                  ParzialiTimeoutCompComponent,
                  ClutchCompComponent,
                  UsageCompComponent,
                  RadarCompComponent,
                  AndamentoGiocatoriCompComponent,
                  ConfrontoCompComponent,
                  ZoneTiroCompComponent,
                  AndamentoCampionatoCompComponent,
                  FormsModule,
                  SelectButtonModule
               ],
               templateUrl: './stat-campionato-page.component.html',
               styleUrl:    './stat-campionato-page.component.css'
            })
export class StatCampionatoPageComponent implements OnInit
{
   public team: IDSTeam | null = null;
   public champ: IDSChamp | null = null;
   public matches: Array<IDSMatchHeader> = [];
   public righe: Array<TRigaStatCamp> = [];
   // righe mostrate (tabella e PDF): le partite e, sotto quelle aperte, i loro quarti
   public righeTabella: Array<TRigaStatCamp> = [];
   // con il dettaglio per quarto ogni partita si può aprire per vederne i quarti (all'inizio tutte chiuse)
   public dettaglioQuarti: boolean = false;
   private quartiPartita = new Map<TRigaStatCamp, Array<TRigaStatCamp>> ();
   private partiteAperte = new Set<TRigaStatCamp> ();
   public totali: TRigaStatCamp | null = null;
   public medie: TRigaStatCamp | null = null;
   // totali e medie di ciascun quarto (Q1.., Et1..), sotto quelli generali (anche senza il dettaglio per quarto)
   public totaliQuarti: Array<{ totali: TRigaStatCamp, medie: TRigaStatCamp }> = [];
   // grafici a torta: quanto contribuisce ciascun quarto a punti fatti, subiti e differenza (sui totali)
   public torte: Array<TTorta> = [];
   // Four Factors sulle partite selezionate (totali delle due squadre) e di ciascuna partita
   public fourFactors: TFourFactors | null = null;
   public ffPartite: Array<{ riga: TRigaStatCamp, ff: TFourFactors }> = [];
   public readonly NumFF = NumFF;
   public readonly MiglioreFF = MiglioreFF;
   public readonly NetRtg = NetRtg;
   public giocatori: Array<TGiocatoreStatCamp> = [];
   // quintetti della squadra sommati sulle partite selezionate, in ordine di minuti
   public quintetti: Array<TQuintettoStat> = [];
   // per giocatore: durata delle partite in cui era a referto (% di minuti in campo nella tabella On/Off)
   public secondiPartite = new Map<number, number> ();
   // timeout delle due parti sommati sulle partite e parziali più ampi (i primi PARZIALI_MOSTRATI per squadra)
   public riepilogoTimeout: { noi: TRiepilogoTimeout, loro: TRiepilogoTimeout } | null = null;
   public parzialiCamp: Array<{ partita: string, p: TParziale }> = [];
   public contaParziali: { fatti: number, subiti: number } = { fatti: 0, subiti: 0 };
   // finali punto a punto sommati sulle partite selezionate
   public clutch: TClutch | null = null;
   // usage ed efficienza dei giocatori sulle partite selezionate
   public usage: TUsageSquadra | null = null;
   // radar dei giocatori (confronto con la media della squadra)
   public radar: TRadar | null = null;
   // andamento stagionale dei giocatori (valori partita per partita)
   public andamentoGiocatori: TAndamentoGiocatore[] = [];
   // confronto fra partite vinte e perse
   public confronto: TConfronto | null = null;
   public readonly MIN_PARZIALE = MIN_PARZIALE;
   private readonly PARZIALI_MOSTRATI = 10;
   // tiri a zone sulle partite selezionate: fatti dalla squadra e subiti (tiri degli avversari)
   public zoneFatti: TMappaZone | null = null;
   public zoneSubiti: TMappaZone | null = null;
   public vistaZone: 'fatti' | 'subiti' = 'fatti';
   public readonly opzioniZone = [{ label: 'Tiri fatti', value: 'fatti' }, { label: 'Tiri subiti', value: 'subiti' }];
   public readonly ALTEZZA_ZONE = 'min(539px, calc(100vh - 220px))';
   // colonne dei giocatori con il valore più alto in verde: valore confrontato (arrotondato come mostrato),
   // null = giocatore escluso dal confronto
   private readonly valoriGioc: Record<string, (g: TGiocatoreStatCamp) => number | null> = {
      min:    g => g.secondi,
      minPar: g => Math.round (g.secondi / Math.max (1, g.partite)),
      pti:    g => g.punti,
      pPar:   g => Math.round (10 * g.punti / Math.max (1, g.partite)) / 10,
      // percentuali: chi ha tentato quel tiro una volta sola non entra in classifica
      tl:     g => this.PercClassifica (g.tl),
      t2:     g => this.PercClassifica (g.t2),
      t3:     g => this.PercClassifica (g.t3),
      tdc:    g => this.PercClassifica (g.tdc)
   };
   private maxGioc: Record<string, { min: number, max: number }> = {};
   // seconda tabella dei giocatori: valore confrontato per ogni colonna (null = cella vuota, esclusa dal
   // confronto) e se il valore più alto è il migliore (falli fatti e palle perse: il contrario)
   private readonly colonneGioc2: Record<string, { val: (g: TGiocatoreStatCamp) => number | null, altoVerde: boolean, solo?: 'valore-migliore' | 'valore-peggiore' }> = {
      ff:     { val: g => this.ValNonZero (g.ff),                  altoVerde: false, solo: 'valore-peggiore' },
      ffP:    { val: g => this.ValPerPartita (g, g.ff),            altoVerde: false, solo: 'valore-peggiore' },
      fs:     { val: g => this.ValNonZero (g.fs),                  altoVerde: true, solo: 'valore-migliore' },
      fsP:    { val: g => this.ValPerPartita (g, g.fs),            altoVerde: true, solo: 'valore-migliore' },
      rd:     { val: g => this.ValNonZero (g.rd),                  altoVerde: true, solo: 'valore-migliore' },
      ra:     { val: g => this.ValNonZero (g.ra),                  altoVerde: true, solo: 'valore-migliore' },
      rt:     { val: g => this.ValNonZero (g.rd + g.ra),           altoVerde: true, solo: 'valore-migliore' },
      rP:     { val: g => this.ValPerPartita (g, g.rd + g.ra),     altoVerde: true, solo: 'valore-migliore' },
      pp:     { val: g => this.ValNonZero (g.pp),                  altoVerde: false, solo: 'valore-peggiore' },
      ppP:    { val: g => this.ValPerPartita (g, g.pp),            altoVerde: false, solo: 'valore-peggiore' },
      pr:     { val: g => this.ValNonZero (g.pr),                  altoVerde: true, solo: 'valore-migliore' },
      prP:    { val: g => this.ValPerPartita (g, g.pr),            altoVerde: true, solo: 'valore-migliore' },
      as:     { val: g => this.ValNonZero (g.as),                  altoVerde: true, solo: 'valore-migliore' },
      asP:    { val: g => this.ValPerPartita (g, g.as),            altoVerde: true, solo: 'valore-migliore' },
      pir:    { val: g => this.ValNonZero (g.pir),                 altoVerde: true },
      pirP:   { val: g => this.ValPerPartita (g, g.pir),           altoVerde: true },
      pm:     { val: g => this.ValNonZero (g.pm),                  altoVerde: true },
      pmP:    { val: g => this.ValPerPartita (g, g.pm),            altoVerde: true }
   };
   private minMaxGioc2: Record<string, { min: number, max: number }> = {};
   // colonne delle percentuali nell'ordine della tabella (TL, T2, T3, TdC)
   public readonly colonneTiri: string[] = ['tl', 't2', 't3', 'tdc'];
   public elaborazione: boolean = false;
   // minimo e massimo per colonna, sulle sole righe delle partite (per i colori)
   private minMax: Record<string, { min: number, max: number }> = {};


   constructor (public router: Router,
                private cdr: ChangeDetectorRef,
                private servMatchHeader: MatchheaderService,
                private servMatchRoster: MatchrosterService,
                private servTeam: TeamService,
                private matchSync: MatchSyncService,
                private messageDialogService: MessageDialogService,
                private pdfSave: PdfSaveService)
   {
      // la pagina si raggiunge solo dalla finestra di selezione delle partite: senza i suoi dati
      // (URL scritto a mano, refresh) si torna alla Dashboard
      const params: TStatCampionatoParams | undefined = this.router.getCurrentNavigation ()?.extras.state as TStatCampionatoParams | undefined;
      if ((params) && (params.team) && (params.champ) && (params.matches))
      {
         this.team = params.team;
         this.champ = params.champ;
         this.matches = params.matches;
         this.dettaglioQuarti = Boolean (params.quarti);
      }
      else
         setTimeout (() => this.router.navigate (['/']));
   }


   // arrivando dalla finestra di selezione l'elaborazione parte da sola (il bottone resta per rifarla)
   ngOnInit (): void
   {
      if (this.team)
         this.ElaboraStatistiche ();
   }


   // Ricalcola da zero la tabella, rileggendo roster ed eventi di ogni partita selezionata
   async ElaboraStatistiche ()
   {
      if ((!this.team) || (this.elaborazione))
         return;
      const teamId: number = Number(this.team.id);
      this.elaborazione = true;
      try
      {
         const righe: Array<TRigaStatCamp> = [];
         const quartiPartita = new Map<TRigaStatCamp, Array<TRigaStatCamp>> ();
         const righeQuarti: Array<TRigaStatCamp> = [];
         const giocatori = new Map<number, TGiocatoreStatCamp> ();
         const boxNoi: TBoxSquadra = BoxVuoto ();
         const boxLoro: TBoxSquadra = BoxVuoto ();
         const ffPartite: Array<{ riga: TRigaStatCamp, ff: TFourFactors }> = [];
         let minutiTot = 0;
         const quintetti = new Map<string, TQuintettoStat> ();
         const toNoi = RiepilogoVuoto ();
         const toLoro = RiepilogoVuoto ();
         const parziali: Array<{ partita: string, p: TParziale }> = [];
         const zoneFatti = ZoneVuote ();
         const clutch = ClutchVuoto ();
         const partiteConfronto: Array<TPartitaConfronto> = [];
         const zoneSubiti = ZoneVuote ();
         for (const mh of this.matches)
         {
            const [rosterData, { events }] = await Promise.all ([
               firstValueFrom (this.servMatchRoster.getAllData (mh.id)),
               this.matchSync.LoadMatchEvents (mh.id)
            ]);
            const roster: Array<TDSMatchRoster> = ((rosterData) && (rosterData.elements)) ? rosterData.elements : [];
            const cm = new TCurrMatch (this.servMatchHeader, this.servMatchRoster, this.servTeam);
            const opList = await TOperationList.Create ();
            const ops = RicostruisciPartita (cm, roster, events, (ev, my, opp) => this.matchSync.EventToOperation (ev, my, opp), opList);
            const riga = RigaPartita (mh, cm, teamId);
            righe.push (riga);
            quartiPartita.set (riga, []);
            const box = BoxPartita (mh, cm, teamId);
            SommaBox (boxNoi, box.noi);
            SommaBox (boxLoro, box.loro);
            const minuti = MinutiDiGioco (QuartiGiocati (ops));
            minutiTot += minuti;
            ffPartite.push ({ riga, ff: CalcolaFourFactors (box.noi, box.loro, 1, minuti) });
            // data e partita per il tooltip della colonna "Part" dei quintetti
            const datiPartita = DatiPartita (riga, this.team?.nome ?? '');
            AccumulaGiocatori (giocatori, quintetti, mh, cm, ops, teamId, righe.length - 1, datiPartita);
            // parziali e timeout: la serie è sempre dal punto di vista di MyTeam della partita, si gira se la
            // squadra scelta è l'altra
            const isMy = (Number (mh.myTeamId_link) === teamId);
            SommaClutch (clutch, CalcolaClutch (ops, [...(cm.myTeam ()?.Roster ?? []), ...(cm.oppTeam ()?.Roster ?? [])], isMy,
                                                { quarto: 0, tempo: 0, quartoGiocato: () => false }), datiPartita);
            const nostra = isMy ? cm.myTeam () : cm.oppTeam ();
            const avversaria = isMy ? cm.oppTeam () : cm.myTeam ();
            SommaZone (zoneFatti, CalcolaZone (nostra?.Roster ?? [], nostra?.tiriSquadra () ?? []));
            SommaZone (zoneSubiti, CalcolaZone (avversaria?.Roster ?? [], avversaria?.tiriSquadra () ?? []));
            const serie = SerieDifferenza (ops, QuartiGiocati (ops), { quarto: 0, tempo: 0, quartoGiocato: () => false });
            const esiti = EsitiTimeout (serie).map (e => isMy ? e : InvertiEsito (e));
            AccumulaTimeout (toNoi, esiti, true);
            AccumulaTimeout (toLoro, esiti, false);
            for (const p of Parziali (serie))
               parziali.push ({ partita: `${riga.data} ${riga.squadra}`, p: isMy ? p : InvertiParziale (p) });
            // per quarto: la partita rigiocata ogni volta con le sole azioni di quel quarto. Servono sempre
            // (totali/medie per quarto e grafici a torta); le righe sotto la partita solo se aperta (dettaglio per quarto)
            const difQuarti: Array<number | null> = [null, null, null, null];
            for (const q of QuartiGiocati (ops))
            {
               const cmQ = new TCurrMatch (this.servMatchHeader, this.servMatchRoster, this.servTeam);
               RicostruisciPartita (cmQ, roster, events, (ev, my, opp) => this.matchSync.EventToOperation (ev, my, opp), await TOperationList.Create (), q);
               const rigaQ = RigaQuarto (mh, cmQ, teamId, q);
               righeQuarti.push (rigaQ);
               if (q <= 4)
                  difQuarti[q - 1] = rigaQ.dif;
               quartiPartita.get (riga)!.push (rigaQ);
            }
            partiteConfronto.push ({ indice: righe.length - 1, riga, noi: box.noi, loro: box.loro, minuti, difQuarti });
         }
         this.righe = righe;
         this.fourFactors = (righe.length > 0) ? CalcolaFourFactors (boxNoi, boxLoro, righe.length, minutiTot) : null;
         this.ffPartite = ffPartite;
         this.quintetti = [...quintetti.values ()].sort ((a, b) => b.secondi - a.secondi);
         this.riepilogoTimeout = { noi: toNoi, loro: toLoro };
         this.zoneFatti = zoneFatti;
         this.clutch = clutch;
         this.usage = CalcolaUsage (
            [...giocatori.values ()].map (g => ({ id: g.id, numero: g.numero, nome: g.nome, secondi: g.secondi, partite: g.partite,
                                                  punti: g.punti, fga: g.tdc.tentati, fta: g.tl.tentati, pp: g.pp })),
            { punti: boxNoi.punti, fga: boxNoi.t2.tentati + boxNoi.t3.tentati, fta: boxNoi.tl.tentati, pp: boxNoi.pp },
            MinSecondiCampionato (righe.length));
         this.radar = CalcolaRadar ([...giocatori.values ()], this.usage, MinSecondiCampionato (righe.length));
         this.andamentoGiocatori = AndamentoGiocatori ([...giocatori.values ()], righe.length);
         this.confronto = ConfrontoVintePerse (partiteConfronto, [...giocatori.values ()]);
         this.zoneSubiti = zoneSubiti;
         this.contaParziali = { fatti: parziali.filter (x => x.p.myTeam).length, subiti: parziali.filter (x => !x.p.myTeam).length };
         const piuAmpi = (nostri: boolean) => parziali.filter (x => x.p.myTeam === nostri)
            .sort ((a, b) => b.p.punti - a.p.punti).slice (0, this.PARZIALI_MOSTRATI);
         this.parzialiCamp = [...piuAmpi (true), ...piuAmpi (false)];
         this.quartiPartita = quartiPartita;
         this.partiteAperte.clear ();
         this.AggiornaRigheTabella ();
         this.minMax = {};
         for (const col of ['puntiF', 'puntiS', 'dif', 'ff', 'fs', 'rd', 'ra', 'rt', 'pp', 'pr', 'as', 'pir'] as const)
         {
            const valori = righe.map (r => r[col]);
            this.minMax[col] = { min: Math.min (...valori), max: Math.max (...valori) };
         }
         // percentuali: escluse le partite senza tentativi (cella vuota)
         for (const col of ['tl', 't2', 't3'] as const)
         {
            const valori = righe.map (r => this.PercVal (r[col])).filter ((v): v is number => v !== null);
            if (valori.length > 0)
               this.minMax[col] = { min: Math.min (...valori), max: Math.max (...valori) };
         }
         this.totali = TotaliPartite (righe);
         this.medie = MediePartite (this.totali, righe.length);
         // per ogni quarto le righe di quel quarto di tutte le partite; la media è sulle partite in cui
         // quel quarto è stato giocato (conta per i supplementari)
         const perQuarto = new Map<number, Array<TRigaStatCamp>> ();
         for (const r of righeQuarti)
            perQuarto.set (r.quarto!, [...(perQuarto.get (r.quarto!) ?? []), r]);
         this.totaliQuarti = [...perQuarto.entries ()].sort ((a, b) => a[0] - b[0]).map (([, rq]) =>
         {
            const tot = { ...TotaliPartite (rq), squadra: `TOTALI ${rq[0].casaTrasf}` };
            return { totali: tot, medie: { ...MediePartite (tot, rq.length), squadra: `MEDIA ${rq[0].casaTrasf}` } };
         });
         const valoriQuarti = (f: (r: TRigaStatCamp) => number) =>
            new Map ([...perQuarto.entries ()].map (([q, rq]) => [q, rq.reduce ((acc, r) => acc + f (r), 0)]));
         this.torte = [
            CreaTorta ('Punti fatti', valoriQuarti (r => r.puntiF)),
            CreaTorta ('Punti subiti', valoriQuarti (r => r.puntiS), true),
            CreaTorta ('Differenza punti', valoriQuarti (r => r.dif))
         ];
         // giocatori in ordine di nome
         this.secondiPartite = new Map ([...giocatori.values ()].map (g => [g.id, g.secondiPartite]));
         this.giocatori = [...giocatori.values ()].sort ((a, b) => a.nome.localeCompare (b.nome, 'it', { sensitivity: 'base' }));
         // massimi per le colonne di minuti e punti dei giocatori (valori come mostrati)
         this.maxGioc = {};
         for (const [col, val] of Object.entries (this.valoriGioc))
         {
            const valori = this.giocatori.map (val).filter ((v): v is number => v !== null);
            if (valori.length > 0)
               this.maxGioc[col] = { min: Math.min (...valori), max: Math.max (...valori) };
         }
         this.minMaxGioc2 = {};
         for (const [col, def] of Object.entries (this.colonneGioc2))
         {
            const valori = this.giocatori.map (def.val).filter ((v): v is number => v !== null);
            if (valori.length > 0)
               this.minMaxGioc2[col] = { min: Math.min (...valori), max: Math.max (...valori) };
         }
      }
      catch (err)
      {
         const dlgData: MessDlgData = {
            title:      'ERRORE',
            subtitle:   'Errore durante l\'elaborazione delle statistiche',
            message:    `${JSON.stringify(err,null,3)}`,
            messtype:   'error',
            btncaption: 'Chiudi'
         };
         this.messageDialogService.showMessage (dlgData, '600px');
      }
      finally
      {
         this.elaborazione = false;
         // le letture degli eventi finiscono in callback di IndexedDB, fuori dalla change detection di Angular
         this.cdr.detectChanges ();
      }
   }


   // numero con al massimo un decimale, alla italiana (68,2 / 61)
   Num (valore: number): string
   {
      return valore.toLocaleString ('it-IT', { maximumFractionDigits: 1 });
   }


   // classe colore per il valore più alto/basso della colonna: altoVerde = il valore più alto è il migliore
   // (punti fatti, differenza), altrimenti il migliore è il più basso (punti subiti). Nessun colore se tutti
   // i valori della colonna sono uguali.
   ColoreMinMax (valore: number,
                 colonna: string,
                 altoVerde: boolean): string
   {
      const mm = this.minMax[colonna];
      if ((!mm) || (mm.min === mm.max))
         return '';
      if (valore === mm.max)
         return altoVerde ? 'valore-migliore' : 'valore-peggiore';
      if (valore === mm.min)
         return altoVerde ? 'valore-peggiore' : 'valore-migliore';
      return '';
   }


   ///////////////////////////////////////////////////////////////
   // Grafici a torta (SVG): torta di raggio RAGGIO_TORTA centrata in (0,0), etichette fuori dal bordo
   ///////////////////////////////////////////////////////////////

   public readonly RAGGIO_TORTA = 100;
   public readonly PathFetta = PathFetta;
   public readonly PercFetta = PercFetta;


   // posizione dell'etichetta di uno spicchio: fuori dal bordo, a metà dell'arco
   PosEtichetta (f: TFettaTorta): { x: number, y: number, ancora: string }
   {
      const [x, y] = PuntoTorta (0, 0, this.RAGGIO_TORTA + 22, (f.a0 + f.a1) / 2);
      return { x, y, ancora: (Math.abs (x) < 12) ? 'middle' : ((x > 0) ? 'start' : 'end') };
   }


   // valore col segno per la torta della differenza (+5 / -9), semplice per le altre
   // tooltip di uno spicchio: il quarto come titolo, sotto il valore (e se è a sfavore)
   TooltipFetta (torta: TTorta,
                 f: TFettaTorta,
                 differenza: boolean): string
   {
      return TestoTooltip (f.etichetta, [`${torta.titolo}: ${this.ValoreTorta (f.valore, differenza)} (${PercFetta (f)}%)` +
                                         (f.negativo ? ' - a sfavore' : '')]);
   }


   ValoreTorta (valore: number,
                differenza: boolean): string
   {
      return (differenza && (valore > 0)) ? `+${valore}` : `${valore}`;
   }


   // legenda: i quarti presenti in almeno una torta
   VociLegenda (): Array<{ etichetta: string, colore: string }>
   {
      const voci = new Map<string, string> ();
      for (const t of this.torte)
         for (const f of t.fette)
            voci.set (f.etichetta, f.colore);
      return [...voci.entries ()].map (([etichetta, colore]) => ({ etichetta, colore }));
   }


   // partite e, sotto quelle aperte, i loro quarti
   private AggiornaRigheTabella ()
   {
      this.righeTabella = this.righe.flatMap (r => this.partiteAperte.has (r) ? [r, ...(this.quartiPartita.get (r) ?? [])] : [r]);
   }


   PartitaApribile (r: TRigaStatCamp): boolean
   {
      return this.dettaglioQuarti && (r.quarto === undefined) && ((this.quartiPartita.get (r)?.length ?? 0) > 0);
   }


   PartitaAperta (r: TRigaStatCamp): boolean
   {
      return this.partiteAperte.has (r);
   }


   ApriChiudiPartita (r: TRigaStatCamp)
   {
      if (!this.partiteAperte.delete (r))
         this.partiteAperte.add (r);
      this.AggiornaRigheTabella ();
   }


   TutteAperte (): boolean
   {
      return (this.righe.length > 0) && (this.partiteAperte.size === this.righe.length);
   }


   ApriChiudiTutte ()
   {
      if (this.TutteAperte ())
         this.partiteAperte.clear ();
      else
         this.righe.forEach (r => this.partiteAperte.add (r));
      this.AggiornaRigheTabella ();
   }


   // righe in fondo alla tabella: totali e medie generali, poi quelli di ciascun quarto, ogni coppia
   // preceduta da una riga di stacco (null). Il dettaglio per quarto riguarda solo le righe delle partite
   RigheTotali (): Array<TRigaStatCamp | null>
   {
      if ((!this.totali) || (!this.medie))
         return [];
      return [this.totali, this.medie, ...this.totaliQuarti.flatMap (tq => [null, tq.totali, tq.medie])];
   }


   // colori migliore/peggiore solo sulle righe delle partite: i quarti non entrano nel confronto
   ColoreRiga (r: TRigaStatCamp,
               valore: number,
               colonna: string,
               altoVerde: boolean): string
   {
      return (r.quarto !== undefined) ? '' : this.ColoreMinMax (valore, colonna, altoVerde);
   }


   ColorePercRiga (r: TRigaStatCamp,
                   t: TTiriStat,
                   colonna: string): string
   {
      return (r.quarto !== undefined) ? '' : this.ColorePerc (t, colonna);
   }


   // percentuale arrotondata al decimale mostrato (così il confronto min/max segue quanto si vede);
   // null se nessun tentativo
   PercVal (t: TTiriStat): number | null
   {
      return (t.tentati > 0) ? Math.round (1000 * t.realizzati / t.tentati) / 10 : null;
   }


   ColorePerc (t: TTiriStat,
               colonna: string): string
   {
      const v = this.PercVal (t);
      return (v === null) ? '' : this.ColoreMinMax (v, colonna, true);
   }


   Perc (t: TTiriStat): string
   {
      // sempre una cifra decimale (50,0)
      return (t.tentati > 0) ? (100 * t.realizzati / t.tentati).toLocaleString ('it-IT', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) : '';
   }


   ///////////////////////////////////////////////////////////////
   // Esportazione in PDF (A4 orizzontale): pagina 1 statistiche di squadra, pagina 2 le due tabelle dei
   // giocatori. Stessa impostazione dell'export del tab "Statistiche" della partita.
   ///////////////////////////////////////////////////////////////

   // Le tre torte su una pagina A4 orizzontale: spicchi come poligoni (jsPDF non ha archi) separati da un
   // bordo bianco, quarti persi (differenza negativa) tratteggiati su tutta l'area, etichette fuori dal bordo
   private DisegnaTortePdf (pdf: any,
                            font: string): void
   {
      // raggio contenuto: fra due torte vicine devono starci le etichette laterali di entrambe
      const r = 30;
      const cy = 90;
      const centri = [52, 148.5, 245];
      const rgb = (hex: string): [number, number, number] => [1, 3, 5].map (i => parseInt (hex.substring (i, i + 2), 16)) as [number, number, number];
      // stile null = solo il percorso, senza disegnarlo (per il ritaglio del tratteggio)
      const traccia = (f: TFettaTorta, cx: number, raggio: number, stile: string | null) =>
      {
         const punti = PoligonoFetta (f, cx, cy, raggio);
         const delta = punti.slice (1).map ((pt, k) => [pt[0] - punti[k][0], pt[1] - punti[k][1]]);
         pdf.lines (delta, punti[0][0], punti[0][1], [1, 1], stile, true);
      };
      this.torte.forEach ((torta, i) =>
      {
         const cx = centri[i];
         const differenza = (i === 2);
         pdf.setFont (font, 'bold');
         pdf.setFontSize (13);
         pdf.setTextColor (0, 0, 0);
         pdf.text (torta.titolo, cx, cy - r - 22, { align: 'center' });
         pdf.setFont (font, 'normal');
         pdf.setFontSize (10);
         pdf.text (`Totale: ${this.ValoreTorta (torta.totale, differenza)}`, cx, cy - r - 15, { align: 'center' });
         if (torta.fette.length === 0)
         {
            pdf.text ('nessun valore', cx, cy, { align: 'center' });
            return;
         }
         for (const f of torta.fette)
         {
            pdf.setFillColor (...rgb (f.colore));
            pdf.setDrawColor (255, 255, 255);
            pdf.setLineWidth (0.7);
            pdf.setLineDashPattern ([], 0);
            traccia (f, cx, r, 'FD');
         }
         // quarti persi: tratteggio diagonale su tutta l'area (righe tagliate sulla forma dello spicchio)
         for (const f of torta.fette.filter (x => x.negativo))
         {
            pdf.saveGraphicsState ();
            traccia (f, cx, r - 0.4, null);
            pdf.clip ();
            pdf.discardPath ();
            pdf.setDrawColor (40, 40, 40);
            pdf.setLineWidth (0.5);
            for (let d = -2 * r; d <= 2 * r; d += 2.2)
               pdf.line (cx + d - r, cy + r, cx + d + r, cy - r);
            pdf.restoreGraphicsState ();
         }
         // etichette fuori dal bordo: quarto, valore e percentuale
         pdf.setFontSize (8);
         for (const f of torta.fette)
         {
            const [x, y] = PuntoTorta (cx, cy, r + 5, (f.a0 + f.a1) / 2);
            const allinea = (Math.abs (x - cx) < 4) ? 'center' : ((x > cx) ? 'left' : 'right');
            pdf.setTextColor (0, 0, 0);
            pdf.setFont (font, 'bold');
            pdf.text (`${f.etichetta}  ${this.ValoreTorta (f.valore, differenza)}`, x, y, { align: allinea });
            pdf.setFont (font, 'normal');
            pdf.setTextColor (90, 90, 90);
            pdf.text (`${PercFetta (f)}%`, x, y + 3.5, { align: allinea });
         }
      });
      // legenda in basso
      let x = 20;
      const y = cy + r + 30;
      pdf.setFontSize (10);
      for (const v of this.VociLegenda ())
      {
         pdf.setFillColor (...rgb (v.colore));
         pdf.setDrawColor (0, 0, 0);
         pdf.setLineWidth (0.2);
         pdf.rect (x, y - 3.5, 4, 4, 'FD');
         pdf.setTextColor (0, 0, 0);
         pdf.text ((v.etichetta === 'Et') ? 'Supplementari' : v.etichetta, x + 6, y);
         x += (v.etichetta === 'Et') ? 34 : 18;
      }
      // quadratino tratteggiato: punti a sfavore
      pdf.setDrawColor (40, 40, 40);
      pdf.setLineWidth (0.2);
      pdf.rect (x + 6, y - 3.5, 4, 4, 'S');
      pdf.setLineWidth (0.4);
      for (const d of [1, 2, 3])
         pdf.line (x + 6 + d - 1, y + 0.5, x + 6 + d + 1, y - 3.5);
      pdf.text ('tratteggiato: a sfavore (punti subiti, quarti persi)', x + 12, y);
      pdf.setTextColor (90, 90, 90);
      pdf.setFontSize (8);
      pdf.text ("Valori sui totali delle partite selezionate; i supplementari sono sommati in un unico spicchio (Et). Nella differenza ogni spicchio e' grande quanto lo scarto del quarto.", 20, y + 8);
      pdf.setTextColor (0, 0, 0);
   }


   @UnaAllaVolta()
   async EsportaPdf (): Promise<void>
   {
      if ((this.elaborazione) || (!this.team) || (!this.champ))
         return;
      // la finestra "Salva con nome" va aperta subito dopo il click, prima dell'elaborazione
      const destinazione = await this.pdfSave.ChiediDestinazione (`C_Statistiche_${this.team.nome}_${this.champ.nome}.pdf`);
      if (!destinazione)
         return;
      // senza elaborazione precedente si elabora adesso
      if (!this.totali)
         await this.ElaboraStatistiche ();
      if ((!this.totali) || (!this.medie) || (!this.team) || (!this.champ))
         return;
      const [{ default: jsPDF }, { default: autoTable }] = await Promise.all ([import ('jspdf'), import ('jspdf-autotable')]);
      const pdf = new jsPDF ('l', 'mm', 'a4');
      const pageWidth = 297;
      const font = await PreparaFontPdf(pdf);
      const nomeTeam = this.team.nome;
      const nomeCamp = this.champ.nome;

      // colori migliore/peggiore leggibili su carta bianca
      const cella = (testo: string, classe: string = ''): any =>
         ({ content: testo, styles: (classe === 'valore-migliore') ? { textColor: [0, 140, 0] }
                                  : (classe === 'valore-peggiore') ? { textColor: [210, 0, 0] } : {} });
      // linee verticali di separazione fra gruppi di colonne (bordo destro della colonna indicata)
      const separatoriDi = (separatori: Set<number>) => (data: any) =>
      {
         const fine = data.column.index + (data.cell.colSpan ?? 1) - 1;
         if (separatori.has (fine))
         {
            const { x, y: cy, width, height } = data.cell;
            pdf.setDrawColor (60, 60, 60);
            pdf.setLineWidth (0.4);
            pdf.line (x + width, cy, x + width, cy + height);
         }
      };
      const stile: any = {
         styles:             { font, halign: 'right' },
         headStyles:         { fillColor: [255, 190, 0], textColor: [0, 0, 0], fontStyle: 'bold', fontSize: 9, cellPadding: 0.6, halign: 'center' },
         bodyStyles:         { fontSize: 9, cellPadding: 0.6, fillColor: [255, 255, 255], textColor: [0, 0, 0] },
         alternateRowStyles: { fillColor: [221, 221, 221] },
         margin:             { left: 5, right: 5 },
         theme:              'grid'
      };
      const titolo = (testo: string, y: number) =>
      {
         pdf.setFontSize (16);
         pdf.setFont (font, 'bold');
         pdf.text (testo, pageWidth / 2, y, { align: 'center' });
      };
      const legenda = (y: number) =>
      {
         pdf.setFontSize (8);
         pdf.setFont (font, 'normal');
         pdf.setTextColor (0, 140, 0);
         pdf.text ('verde: valore migliore', 5, y);
         pdf.setTextColor (210, 0, 0);
         pdf.text ('rosso: valore peggiore', 45, y);
         pdf.setTextColor (0, 0, 0);
      };

      // righe dei quarti: corsivo grigio, su fondo leggermente più scuro
      const stileQuarto = { fontStyle: 'italic', textColor: [90, 90, 90], fillColor: [238, 238, 238], fontSize: 8 };

      // ---- pagina 1: statistiche di squadra ----
      titolo (`Statistiche di ${nomeTeam} per il campionato ${nomeCamp}`, 10);
      const rigaTot = (r: TRigaStatCamp, fill: number[]): any[] =>
      {
         const s = { fillColor: fill, textColor: [255, 255, 255], halign: 'right' };
         return [
            { content: r.squadra, colSpan: 5, styles: { ...s, fontStyle: 'bolditalic' } },
            ...[this.Num (r.puntiF), this.Num (r.puntiS), this.Num (r.dif),
                this.Num (r.tl.realizzati), this.Num (r.tl.tentati), this.Perc (r.tl),
                this.Num (r.t2.realizzati), this.Num (r.t2.tentati), this.Perc (r.t2),
                this.Num (r.t3.realizzati), this.Num (r.t3.tentati), this.Perc (r.t3),
                this.Num (r.ff), this.Num (r.fs),
                this.Num (r.rd), this.Num (r.ra), this.Num (r.rt), this.Num (r.pp), this.Num (r.pr), this.Num (r.as), this.Num (r.pir)]
               .map (v => ({ content: v, styles: s }))
         ];
      };
      autoTable (pdf, {
         startY: 15,
         head: [
            [{ content: '', colSpan: 5 }, { content: 'Risultato', colSpan: 3 }, { content: 'Liberi', colSpan: 3 },
             { content: 'T2', colSpan: 3 }, { content: 'T3', colSpan: 3 }, { content: 'Falli', colSpan: 2 },
             { content: 'Varie', colSpan: 7 }],
            ['Fase', '', 'Data', 'Squadra', 'C/T', 'F', 'S', 'Dif', 'S', 'T', '%', 'S', 'T', '%', 'S', 'T', '%',
             'F', 'S', 'RD', 'RA', 'RT', 'PP', 'PR', 'Ass', 'PIR']
         ],
         // totali e medie in fondo, dopo l'ultima partita (come nella tabella a video)
         foot: [
            rigaTot (this.totali, [82, 65, 13]),
            rigaTot (this.medie, [35, 99, 83]),
            // totali e medie dei singoli quarti, ogni quarto staccato dal precedente
            ...this.totaliQuarti.flatMap (tq => [
               [{ content: '', colSpan: 26, styles: { fillColor: [255, 255, 255], minCellHeight: 2, cellPadding: 0 } }],
               rigaTot (tq.totali, [82, 65, 13]),
               rigaTot (tq.medie, [35, 99, 83])
            ])
         ],
         showFoot: 'lastPage',
         body: this.righeTabella.map (r => [
            cella (r.fase), cella (r.giornata), cella (r.data), cella (r.squadra), cella (r.casaTrasf),
            cella (String (r.puntiF), this.ColoreRiga (r, r.puntiF, 'puntiF', true)),
            cella (String (r.puntiS), this.ColoreRiga (r, r.puntiS, 'puntiS', false)),
            cella (String (r.dif), this.ColoreRiga (r, r.dif, 'dif', true)),
            cella (String (r.tl.realizzati)), cella (String (r.tl.tentati)), cella (this.Perc (r.tl), this.ColorePercRiga (r, r.tl, 'tl')),
            cella (String (r.t2.realizzati)), cella (String (r.t2.tentati)), cella (this.Perc (r.t2), this.ColorePercRiga (r, r.t2, 't2')),
            cella (String (r.t3.realizzati)), cella (String (r.t3.tentati)), cella (this.Perc (r.t3), this.ColorePercRiga (r, r.t3, 't3')),
            cella (String (r.ff), this.ColoreRiga (r, r.ff, 'ff', false)),
            cella (String (r.fs), this.ColoreRiga (r, r.fs, 'fs', true)),
            cella (String (r.rd), this.ColoreRiga (r, r.rd, 'rd', true)),
            cella (String (r.ra), this.ColoreRiga (r, r.ra, 'ra', true)),
            cella (String (r.rt), this.ColoreRiga (r, r.rt, 'rt', true)),
            cella (String (r.pp), this.ColoreRiga (r, r.pp, 'pp', false)),
            cella (String (r.pr), this.ColoreRiga (r, r.pr, 'pr', true)),
            cella (String (r.as), this.ColoreRiga (r, r.as, 'as', true)),
            cella (String (r.pir), this.ColoreRiga (r, r.pir, 'pir', true))
         ].map (c => (r.quarto !== undefined) ? { ...c, styles: { ...c.styles, ...stileQuarto } } : c)),
         columnStyles: { 0: { halign: 'left' }, 1: { halign: 'left' }, 2: { halign: 'left' }, 3: { halign: 'left' }, 4: { halign: 'center' } },
         didDrawCell: separatoriDi (new Set ([4, 7, 10, 13, 16, 18])),
         ...stile
      });
      legenda ((pdf as any).lastAutoTable.finalY + 5);

      // ---- pagina 2: le due tabelle dei giocatori, subito dopo le statistiche di squadra ----
      pdf.addPage ();
      titolo (`Statistiche giocatori ${nomeTeam}`, 10);
      autoTable (pdf, {
         startY: 15,
         head: [['', 'Part', 'Min', 'Min/Par', 'Pti', 'P/Par', 'TLR', 'TLT', 'TL%', 'T2R', 'T2T', 'T2%',
                 'T3R', 'T3T', 'T3%', 'TdcR', 'TdcT', 'Tdc%']],
         body: this.giocatori.map (g => [
            cella (g.nome), cella (String (g.partite)),
            cella (this.MinTot (g), this.ColoreMaxGioc (g, 'min')),
            cella (this.MinPar (g), this.ColoreMaxGioc (g, 'minPar')),
            cella (this.Pti (g), this.ColoreMaxGioc (g, 'pti')),
            cella (this.PPar (g), this.ColoreMaxGioc (g, 'pPar')),
            ...[g.tl, g.t2, g.t3, g.tdc].flatMap ((t, i) => [
               cella (this.TiroNum (t, t.realizzati)), cella (this.TiroNum (t, t.tentati)),
               cella (this.TiroPerc (t), this.ColoreMaxGioc (g, this.colonneTiri[i]))
            ])
         ]),
         columnStyles: { 0: { halign: 'left', cellWidth: 35 } },
         didDrawCell: separatoriDi (new Set ([0, 1, 3, 5, 8, 11, 14])),
         ...stile
      });
      autoTable (pdf, {
         startY: (pdf as any).lastAutoTable.finalY + 6,
         head: [['', 'Part', 'FF', 'FF/P', 'FS', 'FS/P', 'RD', 'RA', 'RTot', 'R/P', 'PP', 'PP/P', 'PR', 'PR/P',
                 'Ass', 'As/P', 'PIR', 'PIR/P', '+/-', '+/-/P']],
         body: this.giocatori.map (g => [
            cella (g.nome), cella (String (g.partite)),
            cella (this.NumVuoto (g.ff), this.ColoreGioc2 (g, 'ff')), cella (this.PerPartita (g, g.ff), this.ColoreGioc2 (g, 'ffP')),
            cella (this.NumVuoto (g.fs), this.ColoreGioc2 (g, 'fs')), cella (this.PerPartita (g, g.fs), this.ColoreGioc2 (g, 'fsP')),
            cella (this.NumVuoto (g.rd), this.ColoreGioc2 (g, 'rd')), cella (this.NumVuoto (g.ra), this.ColoreGioc2 (g, 'ra')),
            cella (this.NumVuoto (g.rd + g.ra), this.ColoreGioc2 (g, 'rt')), cella (this.PerPartita (g, g.rd + g.ra), this.ColoreGioc2 (g, 'rP')),
            cella (this.NumVuoto (g.pp), this.ColoreGioc2 (g, 'pp')), cella (this.PerPartita (g, g.pp), this.ColoreGioc2 (g, 'ppP')),
            cella (this.NumVuoto (g.pr), this.ColoreGioc2 (g, 'pr')), cella (this.PerPartita (g, g.pr), this.ColoreGioc2 (g, 'prP')),
            cella (this.NumVuoto (g.as), this.ColoreGioc2 (g, 'as')), cella (this.PerPartita (g, g.as), this.ColoreGioc2 (g, 'asP')),
            cella (this.NumVuoto (g.pir), this.ColoreGioc2 (g, 'pir')), cella (this.PerPartita (g, g.pir), this.ColoreGioc2 (g, 'pirP')),
            cella (this.NumVuoto (g.pm), this.ColoreGioc2 (g, 'pm')), cella (this.PerPartita (g, g.pm), this.ColoreGioc2 (g, 'pmP'))
         ]),
         columnStyles: { 0: { halign: 'left', cellWidth: 35 } },
         didDrawCell: separatoriDi (new Set ([0, 1, 3, 5, 9, 11, 13, 15, 17])),
         ...stile
      });
      legenda ((pdf as any).lastAutoTable.finalY + 5);

      // ---- contributo dei quarti (torte) ----
      pdf.addPage ();
      titolo (`Contributo dei quarti - ${nomeTeam}`, 10);
      this.DisegnaTortePdf (pdf, font);

      // ---- Four Factors complessivi e partita per partita ----
      if (this.fourFactors)
      {
         pdf.addPage ();
         titolo (`Four Factors - ${nomeTeam}`, 10);
         const yFF = TabellaFourFactorsPdf (pdf, autoTable, this.fourFactors, nomeTeam, 'Avversari', 15, font);
         const ffCella = (v: number | null, meglio: boolean) => cella (NumFF (v), meglio ? 'valore-migliore' : '');
         autoTable (pdf, {
            startY: yFF + 8,
            head: [
               [{ content: '', colSpan: 4 }, { content: 'eFG%', colSpan: 2 }, { content: 'TOV%', colSpan: 2 }, { content: 'ORB%', colSpan: 2 },
                { content: 'TL/TdC', colSpan: 2 }, { content: 'Ritmo', colSpan: 2 }, { content: 'Per 100 possessi', colSpan: 3 }],
               ['Data', 'Squadra', 'C/T', 'Ris.', 'Noi', 'Avv', 'Noi', 'Avv', 'Noi', 'Avv', 'Noi', 'Avv', 'Poss', 'Pace', 'Fatti', 'Subiti', 'Net']
            ],
            body: this.ffPartite.map (({ riga, ff }) =>
            {
               const net = NetRtg (ff);
               return [
                  cella (riga.data), cella (riga.squadra), cella (riga.casaTrasf), cella (`${riga.puntiF}-${riga.puntiS}`),
                  ...ff.fattori.flatMap (f => [ffCella (f.noi, MiglioreFF (f) > 0), ffCella (f.loro, MiglioreFF (f) < 0)]),
                  cella (NumFF (ff.possessi)), cella (NumFF (ff.pace)), cella (NumFF (ff.offRtg)), cella (NumFF (ff.difRtg)),
                  cella (NumFF (net, true), ((net ?? 0) > 0) ? 'valore-migliore' : ((net ?? 0) < 0) ? 'valore-peggiore' : '')
               ];
            }),
            columnStyles: { 0: { halign: 'left' }, 1: { halign: 'left' }, 2: { halign: 'center' }, 3: { halign: 'center' } },
            didDrawCell: separatoriDi (new Set ([3, 5, 7, 9, 11, 13])),
            ...stile
         });
         pdf.setFontSize (8);
         pdf.setFont (font, 'normal');
         pdf.setTextColor (0, 140, 0);
         pdf.text ('verde: squadra messa meglio nel fattore (Net: positivo)', 5, (pdf as any).lastAutoTable.finalY + 5);
         pdf.setTextColor (0, 0, 0);
      }

      // ---- andamento partita per partita: quattro grafici (con almeno due partite) ----
      if (this.ffPartite.length >= 2)
      {
         pdf.addPage ();
         titolo (`Andamento partita per partita - ${nomeTeam}`, 10);
         const metriche: TMetricaAndamento[] = ['punti', 'diff', 'net', 'efg'];
         metriche.forEach ((m, i) =>
         {
            const x = 20 + (i % 2) * 140;
            const y = 26 + Math.floor (i / 2) * 92;
            DisegnaAndamentoPdf (pdf, DatiAndamento (this.ffPartite, m, nomeTeam), x, y, 120, 66, font, true);
         });
      }

      // ---- timeout e parziali ----
      if (this.riepilogoTimeout)
      {
         pdf.addPage ();
         titolo (`Timeout e parziali - ${nomeTeam}`, 10);
         const yPt = TabelleParzialiTimeoutPdf (pdf, autoTable, this.parzialiCamp, null, this.riepilogoTimeout, [nomeTeam, 'Avversari'], 18, font);
         pdf.setFontSize (9);
         pdf.setFont (font, 'normal');
         pdf.text (this.TestoContaParziali (), 5, yPt + 6);
      }

      // ---- finali punto a punto ----
      if (this.clutch && (this.clutch.secondi > 0))
      {
         pdf.addPage ();
         titolo (`Finali punto a punto (clutch) - ${nomeTeam}`, 10);
         const rgb = (hex: string) => [1, 3, 5].map (i => parseInt (hex.substring (i, i + 2), 16));
         const yCl = TabelleClutchPdf (pdf, autoTable, this.clutch, [nomeTeam, 'Avversari'], rgb (COLORE_NOI_PDF), rgb (COLORE_LORO), 16, font);
         if (this.clutch.quintetti.length > 0)
            TabellaQuintettiPdf (pdf, autoTable, this.clutch.quintetti, true, yCl, font);
      }

      // ---- confronto vinte/perse (con partite in entrambi i gruppi) ----
      if (this.confronto && (this.confronto.partiteA > 0) && (this.confronto.partiteB > 0))
      {
         pdf.addPage ();
         titolo (`Partite vinte e perse a confronto - ${nomeTeam}`, 10);
         TabelleConfrontoPdf (pdf, autoTable, this.confronto, 15, font);
      }

      // ---- tiri a zone: fatti e subiti (solo se c'è almeno un tiro con posizione) ----
      const pagineZone = [{ titolo: `Tiri fatti a zone - ${nomeTeam}`, m: this.zoneFatti },
                          { titolo: `Tiri subiti a zone - ${nomeTeam}`, m: this.zoneSubiti }]
         .filter (z => (z.m) && (z.m.conPosizione > 0));
      if (pagineZone.length > 0)
      {
         const campo = await CaricaImmagineCampo ();
         for (const z of pagineZone)
         {
            pdf.addPage ();
            titolo (z.titolo, 10);
            await PaginaZonePdf (pdf, autoTable, z.m!, campo, 10, 16, 175, font);
         }
      }

      // ---- volume ed efficienza: usage e tentativi di tiro per partita ----
      if (this.usage && (this.usage.giocatori.length > 0))
         for (const [asse, nome] of [['usage', 'Usage ed efficienza'], ['tiri', 'Tiri ed efficienza']] as const)
         {
            pdf.addPage ();
            titolo (`${nome} - ${nomeTeam}`, 10);
            DisegnaUsagePdf (pdf, this.usage, 22, 18, 120, 150, font, asse, true);
            TabellaUsagePdf (pdf, autoTable, this.usage, 18, 158, pageWidth - 158 - 5, font, true);
         }

      // ---- radar dei giocatori (8 per pagina) ----
      if (this.radar && (this.radar.giocatori.length > 0))
         PagineRadarPdf (pdf, this.radar, titolo, font);

      // ---- andamento stagionale dei giocatori: tabella con i mini-grafici (con almeno due partite) ----
      if ((this.andamentoGiocatori.length > 0) && (this.righe.length >= 2))
      {
         pdf.addPage ();
         titolo (`Andamento stagionale dei giocatori - ${nomeTeam}`, 10);
         TabellaSparklinePdf (pdf, autoTable, this.andamentoGiocatori, 15, font);
      }

      // ---- ultima pagina: quintetti ----
      if (this.quintetti.length > 0)
      {
         pdf.addPage ();
         titolo (`Quintetti ${nomeTeam}`, 10);
         TabellaQuintettiPdf (pdf, autoTable, this.quintetti, true, 15, font);

         pdf.addPage ();
         titolo (`On/Off e coppie ${nomeTeam}`, 10);
         const yOnOff = TabellaOnOffPdf (pdf, autoTable, OnOff (this.quintetti, this.secondiPartite), 15, font, true);
         MatriceCoppiePdf (pdf, autoTable, MatriceCoppie (this.quintetti), 'pm', yOnOff + 8, font);
      }

      await destinazione.Salva (pdf);
   }


   ///////////////////////////////////////////////////////////////
   // Tabella dei giocatori: celle vuote invece degli zeri
   ///////////////////////////////////////////////////////////////

   // verde per il valore più alto della colonna (nessun colore se tutti uguali o se il massimo è zero)
   ColoreMaxGioc (g: TGiocatoreStatCamp,
                  colonna: string): string
   {
      const mm = this.maxGioc[colonna];
      if ((!mm) || (mm.max <= 0) || (mm.min === mm.max))
         return '';
      return (this.valoriGioc[colonna] (g) === mm.max) ? 'valore-migliore' : '';
   }


   private PercClassifica (t: TTiriStat): number | null
   {
      return (t.tentati >= 2) ? this.PercVal (t) : null;
   }


   MinTot (g: TGiocatoreStatCamp): string
   {
      return TempoStr (g.secondi);
   }


   MinPar (g: TGiocatoreStatCamp): string
   {
      return TempoStr (Math.round (g.secondi / Math.max (1, g.partite)));
   }


   // punti: vuoto se non ne ha fatti
   Pti (g: TGiocatoreStatCamp): string
   {
      return (g.punti > 0) ? String (g.punti) : '';
   }


   PPar (g: TGiocatoreStatCamp): string
   {
      return (g.punti > 0) ? this.Num (g.punti / Math.max (1, g.partite)) : '';
   }


   // realizzati/tentati: vuoti se quel tipo di tiro non è mai stato tentato
   TiroNum (t: TTiriStat,
            valore: number): string
   {
      return (t.tentati > 0) ? String (valore) : '';
   }


   TiroPerc (t: TTiriStat): string
   {
      const p = this.Perc (t);
      return (p !== '') ? `${p}%` : '';
   }


   // colore migliore/peggiore per una colonna della seconda tabella dei giocatori (stesse regole di ColoreMinMax);
   // solo: evidenziato solo il migliore o solo il peggiore (falli subiti, rimbalzi, palle recuperate, assist: pochi
   // non è un demerito; falli fatti, palle perse: pochi non è un merito)
   ColoreGioc2 (g: TGiocatoreStatCamp,
                colonna: string): string
   {
      const def = this.colonneGioc2[colonna];
      const mm = this.minMaxGioc2[colonna];
      const v = def?.val (g);
      if ((!mm) || (v === null) || (v === undefined) || (mm.min === mm.max))
         return '';
      let classe = '';
      if (v === mm.max)
         classe = def.altoVerde ? 'valore-migliore' : 'valore-peggiore';
      else if (v === mm.min)
         classe = def.altoVerde ? 'valore-peggiore' : 'valore-migliore';
      return ((def.solo) && (classe !== def.solo)) ? '' : classe;
   }


   private ValNonZero (valore: number): number | null
   {
      return (valore !== 0) ? valore : null;
   }


   // media per partita arrotondata ai due decimali mostrati; null se il totale è zero (cella vuota)
   private ValPerPartita (g: TGiocatoreStatCamp,
                          totale: number): number | null
   {
      return (totale !== 0) ? Math.round (100 * totale / Math.max (1, g.partite)) / 100 : null;
   }


   // media per partita, sempre con due decimali (1,50); vuota se il totale è zero
   PerPartita (g: TGiocatoreStatCamp,
               totale: number): string
   {
      if (totale === 0)
         return '';
      return (totale / Math.max (1, g.partite)).toLocaleString ('it-IT', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
   }


   // totale vuoto se zero
   NumVuoto (valore: number): string
   {
      return (valore !== 0) ? String (valore) : '';
   }


   // "Parziali di almeno 8 punti: fatti 12 (1,5 a partita), subiti 9 (1,1 a partita); sotto i più ampi"
   TestoContaParziali (): string
   {
      const n = Math.max (1, this.righe.length);
      return `Parziali di almeno ${MIN_PARZIALE} punti: fatti ${this.contaParziali.fatti} (${this.Num (this.contaParziali.fatti / n)} a partita), ` +
             `subiti ${this.contaParziali.subiti} (${this.Num (this.contaParziali.subiti / n)} a partita). In tabella i ${this.PARZIALI_MOSTRATI} più ampi per parte.`;
   }


   ZoneMostrate (): TMappaZone | null
   {
      return (this.vistaZone === 'fatti') ? this.zoneFatti : this.zoneSubiti;
   }


   TornaDashboard ()
   {
      this.router.navigate (['/']);
   }
}
