// Font dei PDF: Rubik, come nell'app. jsPDF conosce solo i font standard (helvetica, times, courier),
// quindi i TTF statici di Rubik (assets/fonts, in cache del service worker: funziona anche offline)
// vanno incorporati in ogni documento. Se il caricamento fallisce si ripiega su helvetica.
import type {jsPDF} from 'jspdf';


const FONT_PDF = 'Rubik';
const FONT_RISERVA = 'helvetica';

const FILE_FONT: { stile: string, file: string }[] = [
   { stile: 'normal',     file: 'Rubik_400Regular.ttf' },
   { stile: 'bold',       file: 'Rubik_700Bold.ttf' },
   { stile: 'italic',     file: 'Rubik_400Regular_Italic.ttf' },
   { stile: 'bolditalic', file: 'Rubik_700Bold_Italic.ttf' }
];

// i file (in base64) si scaricano una volta sola per sessione
let caricamento: Promise<string[]> | null = null;


async function Base64 (file: string): Promise<string>
{
   const risposta = await fetch(`assets/fonts/${file}`);
   if (!risposta.ok)
      throw new Error(`Font ${file}: HTTP ${risposta.status}`);
   const byte = new Uint8Array(await risposta.arrayBuffer());
   let binario = '';
   for (let i = 0; i < byte.length; i += 0x8000)
      binario += String.fromCharCode(...byte.subarray(i, i + 0x8000));
   return btoa(binario);
}


// Registra Rubik nel documento, lo rende il font corrente e quello predefinito delle tabelle di
// jspdf-autotable (che altrimenti usano helvetica). Restituisce il nome del font da passare a setFont.
export async function PreparaFontPdf (pdf: jsPDF): Promise<string>
{
   try
   {
      caricamento ??= Promise.all(FILE_FONT.map(f => Base64(f.file)));
      const dati = await caricamento;
      FILE_FONT.forEach((f, i) =>
      {
         pdf.addFileToVFS(f.file, dati[i]);
         pdf.addFont(f.file, FONT_PDF, f.stile);
      });
      pdf.setFont(FONT_PDF, 'normal');
      // equivale a pdf.autoTableSetDefaults(), senza dover applicare il plugin a jsPDF
      (pdf as any).__autoTableDocumentDefaults = { styles: { font: FONT_PDF } };
      return FONT_PDF;
   }
   catch (err)
   {
      console.error('Font PDF non caricato, uso helvetica', err);
      caricamento = null;
      return FONT_RISERVA;
   }
}
