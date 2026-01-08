# ==============================================================================
# Deployment Preparation Script for Apache Shared Hosting (Hostinger)
# ==============================================================================
# This script prepares the build for direct upload to public_html/
# Run: .\prepare-deploy.ps1
# Then upload contents of deploy/ folder to public_html/ (not the folder itself)
# ==============================================================================

Write-Host "`n=== Building Production Files ===" -ForegroundColor Cyan
npm run build

if ($LASTEXITCODE -ne 0) {
    Write-Host "`n✗ Build failed!" -ForegroundColor Red
    exit 1
}

Write-Host "`n=== Preparing Deployment Folder ===" -ForegroundColor Cyan

# Create clean deploy directory
$deployDir = "deploy"
if (Test-Path $deployDir) {
    Remove-Item $deployDir -Recurse -Force
}
New-Item -ItemType Directory -Path $deployDir | Out-Null

# Copy all built files from dist/ to deploy/
Write-Host "Copying built files from dist/ to deploy/..." -ForegroundColor Yellow
Copy-Item "dist\*" -Destination $deployDir -Recurse -Force

# Verify .htaccess is present
if (Test-Path "$deployDir\.htaccess") {
    Write-Host "✓ .htaccess found" -ForegroundColor Green
} else {
    Write-Host "✗ .htaccess missing! Copying from public/" -ForegroundColor Red
    Copy-Item "public\.htaccess" -Destination $deployDir -Force
}

# Verify index.html is present
if (Test-Path "$deployDir\index.html") {
    Write-Host "✓ index.html found" -ForegroundColor Green
} else {
    Write-Host "✗ index.html missing!" -ForegroundColor Red
    exit 1
}

# Show deployment structure
Write-Host "`n=== Deployment Structure ===" -ForegroundColor Cyan
Get-ChildItem $deployDir | Select-Object Name, Length | Format-Table -AutoSize

Write-Host "`n=== DEPLOYMENT READY ===" -ForegroundColor Green
Write-Host "Upload CONTENTS of 'deploy/' folder to 'public_html/' on Hostinger" -ForegroundColor Yellow
Write-Host "Do NOT upload the 'deploy' folder itself, only its contents!" -ForegroundColor Yellow
Write-Host "`nYour deployment should look like:" -ForegroundColor Cyan
Write-Host "  public_html/" -ForegroundColor White
Write-Host "    - .htaccess" -ForegroundColor Green
Write-Host "    - index.html" -ForegroundColor Green
Write-Host "    - assets/" -ForegroundColor Green
Write-Host "    - manifest.json" -ForegroundColor Green
Write-Host "    - [other files]" -ForegroundColor Green
Write-Host ""
