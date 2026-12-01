<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Routes are split by audience so each area can get its own middleware
| and prefixes as it is built out:
|
| - storefront.php: public pages anyone can visit (Phase 1)
| - customer.php:   signed-in customer area (Phase 3)
| - admin.php:      admin dashboard (Phase 2)
|
*/

require __DIR__.'/storefront.php';
require __DIR__.'/customer.php';
require __DIR__.'/admin.php';
