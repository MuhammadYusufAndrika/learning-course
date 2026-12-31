<?php

// Route tiap modul ada di app/Modules/{Modul}/routes/api.php.
foreach (glob(app_path('Modules/*/routes/api.php')) ?: [] as $file) {
    require $file;
}
