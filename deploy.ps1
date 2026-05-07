param (
    [string]$ProjectID = "hotelmanagement-495601",
    [string]$ServiceName = "staysafe-hub",
    [string]$Region = "us-central1"
)

Write-Host "===============================================" -ForegroundColor Cyan
Write-Host "  StaySafe Hub - Google Cloud Run Deployment  " -ForegroundColor Cyan
Write-Host "===============================================" -ForegroundColor Cyan

# 1. Check if gcloud is installed
if (-not (Get-Command "gcloud" -ErrorAction SilentlyContinue)) {
    Write-Host "`n[ERROR] Google Cloud SDK is not installed on your system." -ForegroundColor Red
    Write-Host "Please download and install it from here:" -ForegroundColor Yellow
    Write-Host "https://dl.google.com/dl/cloudsdk/channels/rapid/GoogleCloudSDKInstaller.exe`n" -ForegroundColor White
    Write-Host "After installing, restart your computer or terminal, and run this script again." -ForegroundColor Yellow
    
    # Try to open the link automatically
    Start-Process "https://cloud.google.com/sdk/docs/install#windows"
    exit
}

Write-Host "`n[1/4] Authenticating with Google Cloud..." -ForegroundColor Green
gcloud auth login

Write-Host "`n[2/4] Setting Project ID to $ProjectID..." -ForegroundColor Green
gcloud config set project $ProjectID

Write-Host "`n[3/4] Enabling Required APIs (Cloud Run & Cloud Build)..." -ForegroundColor Green
gcloud services enable run.googleapis.com cloudbuild.googleapis.com

Write-Host "`n[4/4] Building and Deploying to Cloud Run..." -ForegroundColor Green
Write-Host "This will take a few minutes. Please wait..." -ForegroundColor Yellow

# Deploy from source using Cloud Build
gcloud run deploy $ServiceName `
    --source . `
    --region $Region `
    --allow-unauthenticated `
    --set-env-vars="DB_HOST=YOUR_CLOUD_SQL_IP,DB_USER=root,DB_PASS=YOUR_PASSWORD,DB_NAME=staysafe"

Write-Host "`n===============================================" -ForegroundColor Cyan
Write-Host " Deployment Complete!" -ForegroundColor Green
Write-Host "===============================================" -ForegroundColor Cyan
Write-Host "IMPORTANT: You need to update the Environment Variables in the Cloud Console" -ForegroundColor Yellow
Write-Host "to point to your actual Google Cloud SQL Database IP and Password." -ForegroundColor Yellow
