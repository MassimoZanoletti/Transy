# Pubblica i sorgenti PHP del backend (php\*.php) sul sito remoto via FTP/FTPS.
# Credenziali in .bin\publish.config, le stesse di publish.ps1; la cartella remota e' diversa (REMOTE_DIR_PHP).
# Carica e sovrascrive soltanto: non cancella mai nulla sul server. Le cartelle php\sql e php\TestApp non vengono caricate.
# Uso: publish-php.bat          pubblica
#      publish-php.bat -Prova   controlla file e collegamento ed elenca i PHP sul server, senza caricare nulla

param([switch] $Prova)

$ErrorActionPreference = 'Stop'
$root      = Split-Path -Parent $PSScriptRoot
$phpDir    = Join-Path $root 'php'
$cfgFile   = Join-Path $PSScriptRoot 'publish.config'
$curl      = Join-Path $env:SystemRoot 'System32\curl.exe'

if (-not (Test-Path $cfgFile))
{
   Write-Host "Manca $cfgFile : copia publish.config.example in publish.config e inserisci le credenziali." -ForegroundColor Red
   exit 1
}
if (-not (Test-Path $curl))
{
   $curl = 'curl.exe'
}

# Lettura configurazione (righe CHIAVE=valore, # per i commenti)
$cfg = @{}
foreach ($line in Get-Content $cfgFile)
{
   $t = $line.Trim()
   if (($t -eq '') -or $t.StartsWith('#'))
   {
      continue
   }
   $i = $t.IndexOf('=')
   if ($i -gt 0)
   {
      $cfg[$t.Substring(0, $i).Trim()] = $t.Substring($i + 1).Trim()
   }
}
foreach ($k in 'HOST', 'USER', 'PASSWORD')
{
   if (-not $cfg[$k])
   {
      Write-Host "In publish.config manca il valore di $k" -ForegroundColor Red
      exit 1
   }
}
if (-not $cfg['REMOTE_DIR_PHP'])
{
   $cfg['REMOTE_DIR_PHP'] = '/www.basketsarezzo.com/code/backend/bbs'
}
$useTls    = ($cfg['TLS'] -ne 'no')
$remoteDir = '/' + $cfg['REMOTE_DIR_PHP'].Trim('/')
$baseUrl   = "ftp://$($cfg['HOST'])$remoteDir"

# Solo i .php della cartella principale; database.php per primo, perche' gli altri lo includono
$files = @(Get-ChildItem -Path $phpDir -File |
           Where-Object { $_.Extension -eq '.php' } |
           Sort-Object @{ Expression = { $_.Name -ne 'database.php' } }, Name)
if ($files.Count -eq 0)
{
   Write-Host "Nessun file .php in $phpDir" -ForegroundColor Red
   exit 1
}

# database.php non e' in git: su un altro PC puo' mancare (resta valido quello sul server) o essere il modello non compilato
$dbFile = Join-Path $phpDir 'database.php'
if (-not (Test-Path $dbFile))
{
   Write-Host "Nota: manca php\database.php, sul server resta quello attuale." -ForegroundColor Yellow
}
elseif (Select-String -Path $dbFile -Pattern 'INDIRIZZO_SERVER_MYSQL' -SimpleMatch -Quiet)
{
   Write-Host "php\database.php e' il modello senza credenziali: compilarlo prima di pubblicare." -ForegroundColor Red
   exit 1
}

# Controllo di sintassi, se PHP e' installato: un errore qui bloccherebbe l'app in produzione
$php = Get-Command php -CommandType Application -ErrorAction SilentlyContinue | Select-Object -First 1
if ($php)
{
   $errori = 0
   foreach ($f in $files)
   {
      $esito = & $php.Source -l $f.FullName
      if ($LASTEXITCODE -ne 0)
      {
         Write-Host ($esito -join "`n") -ForegroundColor Red
         $errori++
      }
   }
   if ($errori -gt 0)
   {
      Write-Host "ERRORE: $errori file con errori di sintassi, non ho caricato nulla." -ForegroundColor Red
      exit 1
   }
   Write-Host "Sintassi PHP corretta."
}
else
{
   Write-Host "Nota: PHP non trovato nel PATH, controllo di sintassi saltato." -ForegroundColor Yellow
}

# Config temporanea di curl: credenziali e coppie file/URL (niente password sulla riga di comando,
# e una sola connessione riusata per tutti i file)
function CurlQuote ([string] $s)
{
   return '"' + $s.Replace('\', '\\').Replace('"', '\"') + '"'
}
$righe  = @()
$righe += 'user = ' + (CurlQuote ($cfg['USER'] + ':' + $cfg['PASSWORD']))
if ($Prova)
{
   $righe += 'url = ' + (CurlQuote ($baseUrl + '/'))
}
else
{
   foreach ($f in $files)
   {
      $righe += 'upload-file = ' + (CurlQuote $f.FullName)
      $righe += 'url = ' + (CurlQuote ($baseUrl + '/' + [uri]::EscapeDataString($f.Name)))
   }
}

# Senza --ftp-create-dirs: se la cartella remota e' sbagliata deve dare errore, non crearne una nuova
$tmpCfg   = Join-Path $env:TEMP ("transy-publish-php-" + [guid]::NewGuid().ToString('N') + '.cfg')
$curlArgs = @('--config', $tmpCfg, '--fail', '--fail-early', '--silent', '--show-error', '--connect-timeout', '20')
if (-not $Prova)
{
   $curlArgs += @('--write-out', "  %{url.path}\n")
}
if ($useTls)
{
   $curlArgs += '--ssl-reqd'
}

if ($Prova)
{
   Write-Host "PROVA: nessun file verra' caricato. File da pubblicare:"
   $files | ForEach-Object { Write-Host ("  {0,8}  {1}" -f $_.Length, $_.Name) }
   Write-Host "Contenuto attuale di $($cfg['HOST'])${remoteDir}:"
}
else
{
   Write-Host "Pubblicazione di $($files.Count) file da $phpDir"
   Write-Host "verso $($cfg['HOST'])$remoteDir $(if ($useTls) { '(FTPS)' } else { '(FTP non cifrato)' })"
}
try
{
   Set-Content -Path $tmpCfg -Value $righe -Encoding ASCII
   & $curl @curlArgs
   $rc = $LASTEXITCODE
}
finally
{
   Remove-Item $tmpCfg -Force -ErrorAction SilentlyContinue
}

if ($rc -ne 0)
{
   Write-Host "ERRORE: operazione non riuscita (codice curl $rc)" -ForegroundColor Red
   if (($rc -eq 7) -or ($rc -eq 28))
   {
      Write-Host "Server FTP non raggiungibile: se c'e' una VPN attiva (es. NordVPN) spegnila e riprova." -ForegroundColor Yellow
   }
   if ($rc -eq 9)
   {
      Write-Host "Cartella remota $remoteDir inesistente o non accessibile." -ForegroundColor Yellow
   }
   exit $rc
}
Write-Host $(if ($Prova) { 'Prova completata.' } else { 'Pubblicazione completata.' }) -ForegroundColor Green
