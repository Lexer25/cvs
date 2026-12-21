rem тест имитирут въезд ГРЗ H027BB799 чеерз ворота 
rem 11 - въезд
rem 10 - выезда

rem гаража 274

set key=3466813 
//set grz1=A196MP77  
set grz1=4499HC-1  
set grz2=Y595AX550




C:\xampp\php\php.exe c:\xampp\htdocs\cvs\modules\minion\minion --task=eventInsert --id=100


 C:\xampp\php\php.exe c:\xampp\htdocs\cvs\modules\minion\minion --task=sendKey --key=%grz1%	--id_gate=13
ping -n 3 127.0.0.1 > nul
 C:\xampp\php\php.exe c:\xampp\htdocs\cvs\modules\minion\minion --task=sendKey --key=%key%	--id_gate=13







C:\xampp\php\php.exe c:\xampp\htdocs\cvs\modules\minion\minion --task=eventInsert --id=101





	