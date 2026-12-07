<?php
// Les pages FORME passent par includes/api.php et l'API Node.
// Ce fichier ne se connecte plus à MariaDB.

throw new RuntimeException('La boutique utilise l’API FORME. Démarrez le backend Node, puis ouvrez les pages PHP.');
