@echo off
echo Starting StaySafe Hub Platform...
echo.
echo Make sure MySQL is running and database is created!
echo.
echo Starting PHP server on http://localhost:8000
echo.
php -S localhost:8000 -t .
