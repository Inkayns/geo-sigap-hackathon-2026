<?php

// Front-controller adapter untuk deployment Apache/XAMPP subdirectory (/geonova)
// Saat dijalankan dengan `php artisan serve`, Laravel tetap memakai public/index.php secara langsung.
require __DIR__.'/public/index.php';
