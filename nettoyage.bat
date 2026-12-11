@echo off
del /q "app\Http\Controllers\PassageController.php"
del /q "app\Http\Controllers\EmpruntController.php"
del /q "app\Http\Controllers\PenaliteController.php"
rmdir /s /q "resources\views\passages"
rmdir /s /q "resources\views\emprunts"
rmdir /s /q "resources\views\penalites"
del /q "resources\views\bibliothecaire\emprunts.blade.php"
del /q "resources\views\bibliothecaire\penalites.blade.php"
rmdir /s /q "resources\views\emails"
rmdir /s /q "app\Mail"
if exist resources\views\tableau-de-bord.blade.php del /q resources\views\tableau-de-bord.blade.php
