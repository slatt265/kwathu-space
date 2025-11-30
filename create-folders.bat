@echo off
echo Creating KwathuSpace Frontend Project Structure...

REM Create directory structure
mkdir kwathuspace-frontend
cd kwathuspace-frontend
mkdir css\components
mkdir css\utilities
mkdir js\components
mkdir js\utils
mkdir images\icons
mkdir pages\dashboard

REM Create CSS files
echo Creating CSS files...
cd css
type nul > style.css
cd components
type nul > header.css
type nul > hero.css
type nul > listings.css
type nul > forms.css
type nul > footer.css
cd ..\utilities
type nul > variables.css
type nul > reset.css
type nul > responsive.css
cd ..\..

REM Create JavaScript files
echo Creating JavaScript files...
cd js
type nul > main.js
cd components
type nul > auth.js
type nul > search.js
type nul > listings.js
type nul > dashboard.js
cd ..\utils
type nul > helpers.js
type nul > api.js
cd ..\..

REM Create HTML files
echo Creating HTML files...
type nul > index.html
cd pages
type nul > buy.html
type nul > rent.html
type nul > land.html
type nul > agents.html
type nul > blog.html
type nul > contact.html
type nul > signup.html
type nul > login.html
cd dashboard
type nul > index.html
type nul > profile.html
type nul > listings.html
type nul > payments.html
cd ..\..

REM Create image placeholders
echo Creating image placeholders...
cd images
type nul > logo.svg
type nul > hero-bg.jpg
cd ..

REM Create README
type nul > README.md

echo.
echo Project structure created successfully!
echo.
dir /s
pause