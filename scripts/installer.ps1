# Installation et lancement de Go Pitchou! sous Windows (XAMPP).
# Utilisation : double-clic sur installer-windows.bat (première fois) ou lancer-windows.bat (ensuite).
param([switch]$SeulementLancer)

$ErrorActionPreference = 'Continue'   # on teste $LASTEXITCODE nous-mêmes (Stop casse la lecture des erreurs de mysql sous PowerShell 5)
$racine = Split-Path -Parent $PSScriptRoot
Set-Location $racine

$nomBase = 'go_pitchou_demo'
$compteApplication = 'pitchou_app'
$motDePasseApplication = 'pitchou_local'   # mot de passe local de test, jamais utilisé en ligne
$portDepart = 8000

function Arreter($message) {
    Write-Host ""
    Write-Host "ERREUR : $message" -ForegroundColor Red
    Read-Host "Appuie sur Entrée pour fermer"
    exit 1
}

function TrouverProgramme($nom, $cheminXampp) {
    if (Test-Path $cheminXampp) { return $cheminXampp }
    $commande = Get-Command $nom -ErrorAction SilentlyContinue
    if ($commande) { return $commande.Source }
    return $null
}

$php = TrouverProgramme 'php' 'C:\xampp\php\php.exe'
if (-not $php) { Arreter "PHP est introuvable. Installe XAMPP (C:\xampp) ou ajoute php au PATH." }

# Premier port libre à partir de 8000.
$port = $portDepart
while (Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue) { $port++ }

if (-not $SeulementLancer) {
    $mysql = TrouverProgramme 'mysql' 'C:\xampp\mysql\bin\mysql.exe'
    if (-not $mysql) { Arreter "mysql.exe est introuvable. Installe XAMPP (C:\xampp)." }

    # Connexion en root (sans mot de passe par défaut sous XAMPP).
    $argumentsRoot = @('-u', 'root', '--default-character-set=utf8mb4')
    & $mysql @argumentsRoot -e 'SELECT 1' *> $null
    if ($LASTEXITCODE -ne 0) {
        $saisie = Read-Host "Connexion à MySQL impossible sans mot de passe. Mot de passe root (laisser vide si MySQL n'est pas démarré)" -AsSecureString
        $motDePasseRoot = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($saisie))
        if ($motDePasseRoot) { $argumentsRoot += "-p$motDePasseRoot" }
        & $mysql @argumentsRoot -e 'SELECT 1' *> $null
        if ($LASTEXITCODE -ne 0) { Arreter "MySQL ne répond pas. Ouvre XAMPP, clique sur Start à côté de MySQL, puis relance ce script." }
    }

    # La base existe déjà : on prévient avant de l'effacer.
    $existe = & $mysql @argumentsRoot -N -e "SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='$nomBase'"
    if ($existe -eq '1') {
        $reponse = Read-Host "La base '$nomBase' existe déjà et va être EFFACÉE puis recréée. Continuer ? (o/N)"
        if ($reponse -notmatch '^[oOyY]') { Write-Host "Annulé, rien n'a été modifié."; Read-Host "Entrée pour fermer"; exit 0 }
    }

    foreach ($fichier in 'database/go_pitchou_complet.sql', 'database/donnees_test.sql') {
        Write-Host "Chargement de $fichier ..."
        & $mysql @argumentsRoot -e "source $fichier"
        if ($LASTEXITCODE -ne 0) { Arreter "Le fichier $fichier a échoué (voir le message ci-dessus)." }
    }

    Write-Host "Création du compte $compteApplication ..."
    $sqlCompte = "CREATE USER IF NOT EXISTS '$compteApplication'@'localhost' IDENTIFIED BY '$motDePasseApplication'; ALTER USER '$compteApplication'@'localhost' IDENTIFIED BY '$motDePasseApplication';"
    & $mysql @argumentsRoot -e $sqlCompte
    if ($LASTEXITCODE -ne 0) { Arreter "Création du compte $compteApplication impossible. Si l'erreur parle de 'Aria' ou 'crashed', la base système de MySQL est abîmée : copie le message à l'équipe." }
    & $mysql @argumentsRoot -e "source database/droits_pitchou_app.sql"
    if ($LASTEXITCODE -ne 0) { Arreter "Attribution des droits impossible (voir le message ci-dessus)." }
}

$env:PITCHOU_DB_PASSWORD = $motDePasseApplication

if (-not $SeulementLancer -and (Test-Path 'tests/tester.php')) {
    Write-Host "Vérifications ..."
    & $php 'tests/tester.php'
    if ($LASTEXITCODE -ne 0) { Write-Host "Certaines vérifications ont échoué (voir ci-dessus). Le site est lancé quand même." -ForegroundColor Yellow }
}

$adresse = "http://127.0.0.1:$port"
Write-Host ""
Write-Host "Site disponible sur $adresse (Ctrl+C ou fermer cette fenêtre pour l'arrêter)" -ForegroundColor Green
Start-Job { param($u) Start-Sleep -Seconds 2; Start-Process $u } -ArgumentList $adresse | Out-Null
& $php -S "127.0.0.1:$port"
