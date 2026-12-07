<?php

// Маршруты разбиты по модулям: routes/modules/*.php подключаются автоматически.
foreach (glob(__DIR__.'/modules/*.php') as $file) {
    require $file;
}
