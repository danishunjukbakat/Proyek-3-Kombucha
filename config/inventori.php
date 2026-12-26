<?php
return [
    'batches' => [
        'table' => 'batches',
        'id' => 'id',
        'code' => 'batch_no',                       // kode batch
        'fallback_code' => ['batch_code', 'code'],
        'date' => 'production_date',                // tanggal produksi (filter rentang RPT-01)
        'status' => 'status',
        'done_status' => 'selesai',                 // nilai status batch Selesai (tidak peduli huruf besar/kecil)
    ],
];
