
rem Pubblica sul sito remoto i sorgenti PHP del backend (php\*.php).
rem Credenziali in .bin\publish.config (vedi publish.config.example).
rem Con -Prova controlla tutto senza caricare nulla.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0publish-php.ps1" %*

echo "FINE!"
