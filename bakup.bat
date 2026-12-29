@echo off

set diretorio=%~dp0;

set str=%diretorio:\=_% 

FOR /f "tokens=1,2,3,4 delims=_" %%a IN ("%str%") do set a = %%a&set b = %%b&set c=%%c&set d=%%d

set fileback="%diretorio:~0,-1%back_%d%.sql"

echo creating database [ %d% ]..

mysql --user="root" --password=""  --init-command="create database if not exists %d%;";

echo retore back file %fileback%

mysql --user="root" --password="" %d% < %fileback%

echo database restored 
pause



