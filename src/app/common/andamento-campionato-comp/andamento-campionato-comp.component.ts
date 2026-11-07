import {Component, Input} from '@angular/core';
import {FormsModule} from '@angular/forms';
import {DropdownModule} from 'primeng/dropdown';
import {CheckboxModule} from 'primeng/checkbox';
import {SelectButtonModule} from 'primeng/selectbutton';
import {
   DatiAndamento,
   MEDIA_MOBILE,
   MediaMobile,
   METRICHE_ANDAMENTO,
   NumAndamento,
   ScalaY,
   TDatiAndamento,
   TMetricaAndamento,
   TPartitaAndamento
} from "../andamento-campionato";
import {COLORE_LORO, COLORE_NOI} from "../grafico-differenza";


// Media mobile: bianca tratteggiata; con più serie una versione molto chiara del colore di ciascuna, per distinguerle
const COLORE_MEDIA = '#e2e8f0';

function Schiarito (hex: string): string
{
   const c = [1, 3, 5].map(i => parseInt(hex.substring(i, i + 2), 16));
   return '#' + c.map(v => Math.round(v + (255 - v) * 0.6).toString(16).padStart(2, '0')).join('');
}


// Grafico dell'andamento partita per partita (pagina "Statistiche campionato"): una metrica scelta dal
// menu, con la media mobile facoltativa e il dettaglio della partita al passaggio del mouse/dito.
@Component({
   selector:    'app-andamento-campionato-comp',
   standalone:  true,
   imports:     [FormsModule, DropdownModule, CheckboxModule, SelectButtonModule],
   templateUrl: './andamento-campionato-comp.component.html',
   styleUrl:    './andamento-campionato-comp.component.css'
})
export class AndamentoCampionatoCompComponent
{
   @Input() set partite (p: TPartitaAndamento[])
   {
      this._partite = p ?? [];
      this.Prepara();
   }
   private _partite: TPartitaAndamento[] = [];
   @Input() set nomeNoi (n: string)
   {
      this._nomeNoi = n ?? '';
      this.Prepara();
   }
   private _nomeNoi = '';
   // in alternativa a partite/nomeNoi: metriche e dati forniti da fuori (es. andamento del singolo giocatore)
   @Input() set metricheEsterne (m: { value: string, label: string }[] | null)
   {
      if (!m)
         return;
      this.metriche = m;
      if (!m.some(x => x.value === this.metrica))
         this.metrica = m[0]?.value ?? '';
      this.Prepara();
   }
   @Input() set calcola (f: ((metrica: string) => TDatiAndamento) | null)
   {
      this._calcola = f;
      this.Prepara();
   }
   private _calcola: ((metrica: string) => TDatiAndamento) | null = null;

   public metriche: { value: string, label: string }[] = METRICHE_ANDAMENTO;
   public metrica: string = 'punti';
   public mediaMobile: boolean = true;
   public readonly MEDIA_MOBILE = MEDIA_MOBILE;
   // come si disegna il valore della singola partita (la media mobile è sempre tratteggiata)
   public stile: 'linea' | 'barre' = 'barre';
   public readonly stili = [{ label: 'Linea', value: 'linea' }, { label: 'Barre', value: 'barre' }];

   // area del grafico nel viewBox
   public readonly W = 900;
   public readonly H = 300;
   public readonly ML = 46;
   public readonly MR = 12;
   public readonly MT = 14;
   public readonly MB = 44;
   public readonly coloreSopra = COLORE_NOI;
   public readonly coloreSotto = COLORE_LORO;

   public dati: TDatiAndamento | null = null;
   public griglia: number[] = [];
   public linee: { colore: string, d: string, media: boolean }[] = [];
   public punti: { colore: string, x: number, y: number }[] = [];
   public barre: { x: number, y: number, w: number, h: number, colore: string }[] = [];
   public ogniEtichetta = 1;
   public hover: { i: number, x: number, righe: string[], aDestra: boolean } | null = null;
   private scala = { min: 0, max: 10, passo: 5 };


   Prepara (): void
   {
      this.hover = null;
      if ((!this._calcola) && (this._partite.length === 0))
      {
         this.dati = null;
         return;
      }
      const dati = this._calcola ? this._calcola(this.metrica) : DatiAndamento(this._partite, this.metrica as TMetricaAndamento, this._nomeNoi);
      if (dati.etichette.length === 0)
      {
         this.dati = null;
         return;
      }
      this.dati = dati;
      this.scala = ScalaY(dati);
      this.griglia = [];
      for (let v = this.scala.min; v <= this.scala.max + 1e-9; v += this.scala.passo)
         this.griglia.push(Math.round(v * 1000) / 1000);
      this.ogniEtichetta = Math.max(1, Math.ceil(dati.etichette.length / 18));
      this.linee = [];
      this.punti = [];
      this.barre = [];
      if (dati.barre)
      {
         const larghezza = Math.min(28, 0.6 * (this.W - this.ML - this.MR) / dati.etichette.length);
         dati.serie[0].valori.forEach((v, i) =>
         {
            if ((v !== null) && (v !== 0))
               this.barre.push({ x: this.X(i) - larghezza / 2, w: larghezza, y: Math.min(this.Y(0), this.Y(v)), h: Math.abs(this.Y(v) - this.Y(0)), colore: (v > 0) ? this.coloreSopra : this.coloreSotto });
         });
         if (this.mediaMobile)
            this.linee.push({ colore: COLORE_MEDIA, d: this.Percorso(MediaMobile(dati.serie[0].valori)), media: true });
         return;
      }
      // barre: una per serie, affiancate attorno alla partita; partono dallo zero (o dal fondo se la scala non lo comprende)
      const gruppo = Math.min(28, 0.6 * (this.W - this.ML - this.MR) / dati.etichette.length);
      const larghezza = gruppo / dati.serie.length;
      const base = this.Y(Math.min(this.scala.max, Math.max(this.scala.min, 0)));
      dati.serie.forEach((s, k) =>
      {
         if (this.stile === 'barre')
            s.valori.forEach((v, i) =>
            {
               if (v !== null)
                  this.barre.push({ x: this.X(i) - gruppo / 2 + k * larghezza, w: Math.max(1, larghezza - 1),
                                    y: Math.min(base, this.Y(v)), h: Math.abs(base - this.Y(v)), colore: s.colore });
            });
         else
         {
            s.valori.forEach((v, i) => { if (v !== null) this.punti.push({ colore: s.colore, x: this.X(i), y: this.Y(v) }); });
            this.linee.push({ colore: s.colore, d: this.Percorso(s.valori), media: false });
         }
         if (this.mediaMobile)
            this.linee.push({ colore: (dati.serie.length === 1) ? COLORE_MEDIA : Schiarito(s.colore), d: this.Percorso(MediaMobile(s.valori)), media: true });
      });
   }


   X (i: number): number
   {
      const n = Math.max(1, this.dati?.etichette.length ?? 1);
      return this.ML + (this.W - this.ML - this.MR) * (i + 0.5) / n;
   }


   Y (v: number): number
   {
      return this.MT + (this.H - this.MT - this.MB) * (this.scala.max - v) / (this.scala.max - this.scala.min);
   }


   // spezzata che salta le partite senza valore
   private Percorso (valori: (number | null)[]): string
   {
      let d = '';
      let staccato = true;
      valori.forEach((v, i) =>
      {
         if (v === null)
         {
            staccato = true;
            return;
         }
         d += `${staccato ? 'M' : 'L'} ${this.X(i).toFixed(1)} ${this.Y(v).toFixed(1)} `;
         staccato = false;
      });
      return d;
   }


   Asse (v: number): string
   {
      return this.dati?.formato ? this.dati.formato(v) : NumAndamento(v, this.dati?.barre ?? false);
   }


   // puntatore -> partita più vicina, con i valori di tutte le serie (e la media mobile)
   Muovi (ev: PointerEvent): void
   {
      const dati = this.dati;
      const svg = (ev.currentTarget as SVGGraphicsElement).ownerSVGElement;
      const ctm = svg?.getScreenCTM();
      if ((!dati) || (!svg) || (!ctm))
         return;
      const pt = new DOMPoint(ev.clientX, ev.clientY).matrixTransform(ctm.inverse());
      const n = dati.etichette.length;
      const i = Math.max(0, Math.min(n - 1, Math.floor(n * (pt.x - this.ML) / (this.W - this.ML - this.MR))));
      const num = (v: number | null) => (v === null) ? '' : dati.formato ? dati.formato(v) : NumAndamento(v, dati.barre);
      const righe = [dati.dettagli[i], ...dati.serie.map(s =>
      {
         const media = this.mediaMobile ? MediaMobile(s.valori)[i] : null;
         return `${s.nome}: ${num(s.valori[i])}` + ((media !== null) ? ` (media ${MEDIA_MOBILE}: ${num(media)})` : '');
      })];
      this.hover = { i, x: this.X(i), righe, aDestra: this.X(i) < this.W * 0.6 };
   }


   Esci (): void
   {
      this.hover = null;
   }
}
