# Migrazione BSDE (Access) -> Transy: esporta da una COPIA dell'MDB (old.mdb nella cartella di lavoro) la stagione,
# il campionato con tutte le sue fasi, squadre, giocatori, partite, roster e quarti in old.json; per ogni partita
# salva il log eventi (ev<ID>.txt) e lo snapshot statistico (data<ID>.xml) usati da convert.py.
# Uso: powershell -File export.ps1 -Work <cartella con old.mdb> -Season 5 -Champ 15
param([Parameter(Mandatory=$true)][string]$Work,
      [Parameter(Mandatory=$true)][int]$Season,
      [Parameter(Mandatory=$true)][int]$Champ)

$cn = New-Object System.Data.OleDb.OleDbConnection("Provider=Microsoft.ACE.OLEDB.16.0;Data Source=$Work\old.mdb;Mode=Read"); $cn.Open()
function Q($s){ $da=New-Object System.Data.OleDb.OleDbDataAdapter($s,$cn); $dt=New-Object System.Data.DataTable; [void]$da.Fill($dt)
  $rows=@(); foreach($r in $dt.Rows){ $o=[ordered]@{}; foreach($c in $dt.Columns){ $v=$r[$c.ColumnName]; if($v -is [DBNull]){$v=$null} elseif($v -is [byte[]]){$v=[System.Text.Encoding]::UTF8.GetString($v)} elseif($v -is [datetime]){$v=$v.ToString('yyyy-MM-dd')}; $o[$c.ColumnName]=$v }; $rows+= [pscustomobject]$o }; return ,$rows }

$fasi = "SELECT ID FROM Phase WHERE LinkChamp=$Champ"
$partite = "SELECT ID FROM MatchHeader WHERE LinkPhase IN ($fasi)"

$out=[ordered]@{}
$out.season = Q "SELECT * FROM Season WHERE ID=$Season"
$out.champ = Q "SELECT * FROM Championship WHERE ID=$Champ AND LinkSeason=$Season"
$out.phase = Q "SELECT * FROM Phase WHERE LinkChamp=$Champ ORDER BY ID"
$out.team = Q "SELECT * FROM Team WHERE LinkChamp=$Champ ORDER BY ID"
$out.player = Q "SELECT * FROM Player WHERE LinkTeam IN (SELECT ID FROM Team WHERE LinkChamp=$Champ) ORDER BY ID"
$out.matchheader = Q "SELECT * FROM MatchHeader WHERE LinkPhase IN ($fasi) ORDER BY PlayDate, ID"
$out.matchroster = Q "SELECT * FROM MatchRoster WHERE LinkMatchHeader IN ($partite) ORDER BY ID"
$out.quarter = Q "SELECT * FROM Quarter WHERE LinkMatchHeader IN ($partite) ORDER BY ID"

# i due blob di ogni partita vanno in file a parte (e non nel json)
foreach ($mh in $out.matchheader)
{
   foreach ($b in @(@('MatchEventsFile', 'ev', 'txt'), @('MatchDataFile', 'data', 'xml')))
   {
      [System.IO.File]::WriteAllText("$Work\$($b[1])$($mh.ID).$($b[2])", [string]$mh.($b[0]), (New-Object System.Text.UTF8Encoding $false))
      $mh.($b[0]) = $null
   }
}
[System.IO.File]::WriteAllText("$Work\old.json", ($out | ConvertTo-Json -Depth 5), (New-Object System.Text.UTF8Encoding $false))
"stagione $($out.season.Count), campionato $($out.champ.Count), fasi $($out.phase.Count), squadre $($out.team.Count), " +
"giocatori $($out.player.Count), partite $($out.matchheader.Count), roster $($out.matchroster.Count), quarti $($out.quarter.Count)"
$cn.Close()
