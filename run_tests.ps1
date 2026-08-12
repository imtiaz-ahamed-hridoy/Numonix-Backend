$folders = @(
    "3. Ear Training API (Guest Flow)",
    "4. Learning Module",
    "5. Quiz Module",
    "6. Progress Dashboard",
    "7. Profile & Preferences",
    "8. Public & CMS",
    "10. Ear Training",
    "11. App Update Alerts"
)

$token = "1|ck1FjUmrScnvdceJ7ljv2Nma28HL90OzVe8GWiKjab355d41"

foreach ($folder in $folders) {
    Write-Host "`n================================================"
    Write-Host "Running tests for $folder..."
    Write-Host "================================================`n"
    newman run "c:\Users\Imtiaz\Herd\Leemcwest-Backend\Leemcwest.postman_collection.json" --folder "$folder" --env-var "token=$token" --insecure
}
