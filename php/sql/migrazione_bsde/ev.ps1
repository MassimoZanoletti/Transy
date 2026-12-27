$cn = New-Object System.Data.OleDb.OleDbConnection("Provider=Microsoft.ACE.OLEDB.16.0;Data Source=$PSScriptRoot\old.mdb;Mode=Read"); $cn.Open()
$c = New-Object System.Data.OleDb.OleDbCommand("SELECT MatchEventsFile FROM MatchHeader WHERE ID=284", $cn)
$v = $c.ExecuteScalar()
if ($v -is [byte[]]) { $s = [System.Text.Encoding]::UTF8.GetString($v) } else { $s = [string]$v }
[System.IO.File]::WriteAllText("$PSScriptRoot\ev284.txt", $s)
"type: " + $v.GetType().Name
$cn.Close()
