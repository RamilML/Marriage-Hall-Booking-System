<?php

declare(strict_types=1);

return [
    'mode' => $_ENV['INTEGRATION_MODE'] ?? 'database',
    'stub_path' => $_ENV['STUB_DATA_PATH'] ?? 'storage/stub_data.json',
    'tables' => [
        'venues' => [
            'table' => 'venues',
            'owners_table' => 'venue_owners',
            'columns' => [
                'id' => 'id',
                'owner_id' => 'owner_id',
                'name_ru' => 'name_ru',
                'name_kg' => 'name_kg',
                'description_ru' => 'description_ru',
                'description_kg' => 'description_kg',
                'city' => 'city',
                'district' => 'district',
                'address' => 'address',
                'capacity_min' => 'capacity_min',
                'capacity_max' => 'capacity_max',
                'price_per_person' => 'price_per_person',
                'status' => 'status',
                'rejection_reason' => 'rejection_reason',
                'moderated_by' => 'moderated_by',
                'moderated_at' => 'moderated_at',
                'created_at' => 'created_at',
                'updated_at' => 'updated_at',
            ],
        ],
        'bookings' => [
            'table' => 'bookings',
            'venues_table' => 'venues',
            'columns' => [
                'id' => 'id',
                'user_id' => 'user_id',
                'venue_id' => 'venue_id',
                'venue_name_ru' => 'venue_name_ru',
                'venue_name_kg' => 'venue_name_kg',
                'hall_name' => 'hall_name',
                'event_date' => 'event_date',
                'guests_count' => 'guests_count',
                'total_price' => 'total_price',
                'status' => 'status',
                'notes' => 'notes',
                'cancellation_reason' => 'cancellation_reason',
                'cancelled_at' => 'cancelled_at',
                'created_at' => 'created_at',
                'updated_at' => 'updated_at',
            ],
        ],
    ],
];
