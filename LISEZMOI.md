lancer composer
` composer install `

initialisation de la base 

` sqlite3 database/database.sqlite < database/schema.sql `

lancement des seeds
si php
` php database/seed.php `


si sql
` sqlite3 database/database.sqlite < database/seed.sql `
<!-- installer active-record pour les classes 
` composer require flightphp/active-record ` -->

