-- À exécuter une fois (phpMyAdmin > base foodloop > SQL), ou utiliser : php bin/console doctrine:schema:update --force
ALTER TABLE users ADD avatar VARCHAR(255) DEFAULT NULL;
ALTER TABLE etablissement ADD description LONGTEXT DEFAULT NULL;
