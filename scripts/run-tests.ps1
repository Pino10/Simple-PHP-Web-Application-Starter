#!/usr/bin/env pwsh
# Helper to build the test image, install composer deps and run PHPUnit inside Docker
param()

$root = Split-Path -Parent $MyInvocation.MyCommand.Definition
Set-Location $root

Write-Host "Building test image..."
docker compose build tests

Write-Host "Running composer install inside test container (mounted volume)..."
docker compose run --rm tests composer install --no-interaction

Write-Host "Running PHPUnit..."
docker compose run --rm tests vendor/bin/phpunit --testdox

Write-Host "Done."
