# Team-20_Keyline
Main repo for COMP2003 module - group repository for the development of Keyline, a modular cybersecurity app


What needs to be installed to run the code:

- Docker
- mssql extension for vs code
- XAMPP
- Microsoft Drivers for PHP for SQL Server
- ODBC Driver 18 for SQL Server

After installing XMAPP, Place this folder into the following path: C:\xampp\htdocs

Step by step guide:

1. Install everything listed above
2. From the Microsoft Drivers for PHP for SQL Server, extract all the files and search for a file named "php_pdo_sqlsrv_85_nts_x64.dll"
3. Copy the file: "php_pdo_sqlsrv_85_nts_x64.dll", and paste it into the path C:\xampp\php\ext
4. Open C:\xampp\php\php.ini, find the lines starting with extension= 
5. At the bottom / last "extension=", add the following line: extension=php_pdo_sqlsrv_85_ts_x64.dll
6. Use this line in powershell to check it has loaded: C:\xampp\php\php.exe -m | findstr sqlsrv
7. Run Apache and MySQL on XAMPP
8. Use the link below to display the code on the browser

link when everything is working: http://localhost/Team-20_Keyline/register.php



Main reference for files register.php, login.php, welcome.php, logout.php, config.php and session.php:

https://dzone.com/articles/create-a-login-system-using-php