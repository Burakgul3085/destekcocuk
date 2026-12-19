<?php

return [
    // Yazılmazsa açıktır. Yalnız yerel geliştirmede kapatılır.
    'two_factor_required' => (bool) env('PANEL_2FA_REQUIRED', true),
];
