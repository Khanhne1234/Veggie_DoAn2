<?php

return [
    // v2 uses the current province/ward structure; v1 is the legacy three-level dataset.
    'version' => env('ADDRESS_LOCATION_VERSION', 'v2'),
];
