# Run migrations locally (PowerShell)
# Requires: mysql client installed and in PATH
param(
  [string]$User = 'root',
  [string]$Database = 'innsync_db'
)

Write-Host "Running migrations against $Database as $User"
$schema = Join-Path $PSScriptRoot '..\database\emeldas_innsync_schema.sql'
$seed = Join-Path $PSScriptRoot '..\database\migrations\002_seed_roles_permissions.sql'

if (-Not (Test-Path $schema)) { Write-Error "Schema file not found: $schema"; exit 1 }

mysql -u $User -p $Database < $schema
mysql -u $User -p $Database < $seed

Write-Host "Migrations complete."
