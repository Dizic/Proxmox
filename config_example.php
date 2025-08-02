<?php

/**
 * Пример конфигурационного файла для Proxmox VE API
 * 
 * Скопируйте этот файл в config/proxmox.php и настройте параметры
 */

return [
    /*
    |--------------------------------------------------------------------------
    | Proxmox VE Host
    |--------------------------------------------------------------------------
    |
    | URL вашего Proxmox VE сервера включая протокол и порт
    | Пример: https://proxmox.example.com:8006
    |
    */
    'host' => env('PROXMOX_HOST', 'https://proxmox.local:8006'),

    /*
    |--------------------------------------------------------------------------
    | Аутентификация
    |--------------------------------------------------------------------------
    |
    | Настройки для подключения к Proxmox VE API
    |
    */
    'auth' => [
        // Имя пользователя
        'username' => env('PROXMOX_USERNAME', 'root'),
        
        // Пароль пользователя
        'password' => env('PROXMOX_PASSWORD'),
        
        // Домен аутентификации (pam, pve, ldap, ad)
        'realm' => env('PROXMOX_REALM', 'pam'),
        
        // Настройки для API токенов (альтернатива паролю)
        'token' => [
            'id' => env('PROXMOX_TOKEN_ID'),
            'secret' => env('PROXMOX_TOKEN_SECRET'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | SSL настройки
    |--------------------------------------------------------------------------
    |
    | Настройки проверки SSL сертификатов
    |
    */
    'ssl' => [
        // Проверять SSL сертификат
        'verify' => env('PROXMOX_VERIFY_SSL', false),
        
        // Путь к CA сертификату (если нужен)
        'ca_cert' => env('PROXMOX_CA_CERT'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Настройки подключения
    |--------------------------------------------------------------------------
    |
    | Дополнительные параметры HTTP клиента
    |
    */
    'connection' => [
        // Таймаут подключения в секундах
        'timeout' => env('PROXMOX_TIMEOUT', 30),
        
        // Таймаут чтения в секундах
        'read_timeout' => env('PROXMOX_READ_TIMEOUT', 60),
        
        // Количество попыток переподключения
        'retry_attempts' => env('PROXMOX_RETRY_ATTEMPTS', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | Настройки по умолчанию
    |--------------------------------------------------------------------------
    |
    | Значения по умолчанию для создания ресурсов
    |
    */
    'defaults' => [
        // Настройки ВМ по умолчанию
        'vm' => [
            'memory' => 1024,
            'cores' => 1,
            'sockets' => 1,
            'ostype' => 'l26',
            'net0' => 'virtio,bridge=vmbr0',
            'ide2' => 'none,media=cdrom',
        ],
        
        // Настройки контейнеров по умолчанию
        'container' => [
            'memory' => 512,
            'cores' => 1,
            'net0' => 'name=eth0,bridge=vmbr0,ip=dhcp',
            'ostype' => 'ubuntu',
        ],
        
        // Узел по умолчанию
        'node' => env('PROXMOX_DEFAULT_NODE', 'proxmox'),
        
        // Хранилище по умолчанию
        'storage' => env('PROXMOX_DEFAULT_STORAGE', 'local-lvm'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Кэширование
    |--------------------------------------------------------------------------
    |
    | Настройки кэширования для улучшения производительности
    |
    */
    'cache' => [
        // Включить кэширование
        'enabled' => env('PROXMOX_CACHE_ENABLED', true),
        
        // Время жизни кэша в секундах
        'ttl' => env('PROXMOX_CACHE_TTL', 300),
        
        // Префикс ключей кэша
        'prefix' => 'proxmox_',
    ],

    /*
    |--------------------------------------------------------------------------
    | Логирование
    |--------------------------------------------------------------------------
    |
    | Настройки логирования API запросов
    |
    */
    'logging' => [
        // Включить логирование
        'enabled' => env('PROXMOX_LOG_ENABLED', false),
        
        // Канал логирования
        'channel' => env('PROXMOX_LOG_CHANNEL', 'default'),
        
        // Логировать запросы
        'log_requests' => env('PROXMOX_LOG_REQUESTS', true),
        
        // Логировать ответы
        'log_responses' => env('PROXMOX_LOG_RESPONSES', false),
        
        // Логировать ошибки
        'log_errors' => env('PROXMOX_LOG_ERRORS', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Шаблоны
    |--------------------------------------------------------------------------
    |
    | Предустановленные шаблоны для быстрого создания ресурсов
    |
    */
    'templates' => [
        'vms' => [
            'ubuntu-server' => [
                'name' => 'Ubuntu Server',
                'memory' => 2048,
                'cores' => 2,
                'ostype' => 'l26',
                'net0' => 'virtio,bridge=vmbr0',
                'scsi0' => 'local-lvm:32',
                'ide2' => 'local:iso/ubuntu-20.04.3-live-server-amd64.iso,media=cdrom',
            ],
            'windows-server' => [
                'name' => 'Windows Server',
                'memory' => 4096,
                'cores' => 2,
                'ostype' => 'win10',
                'net0' => 'virtio,bridge=vmbr0',
                'scsi0' => 'local-lvm:64',
                'ide2' => 'local:iso/windows-server-2019.iso,media=cdrom',
            ],
        ],
        
        'containers' => [
            'ubuntu-container' => [
                'ostemplate' => 'local:vztmpl/ubuntu-20.04-standard_20.04-1_amd64.tar.gz',
                'memory' => 1024,
                'cores' => 1,
                'net0' => 'name=eth0,bridge=vmbr0,ip=dhcp',
                'rootfs' => 'local-lvm:8',
            ],
            'debian-container' => [
                'ostemplate' => 'local:vztmpl/debian-11-standard_11.0-1_amd64.tar.gz',
                'memory' => 512,
                'cores' => 1,
                'net0' => 'name=eth0,bridge=vmbr0,ip=dhcp',
                'rootfs' => 'local-lvm:4',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Ограничения
    |--------------------------------------------------------------------------
    |
    | Ограничения для предотвращения создания слишком больших ресурсов
    |
    */
    'limits' => [
        'vm' => [
            'max_memory' => 32768, // МБ
            'max_cores' => 16,
            'max_disk' => 1024, // ГБ
        ],
        'container' => [
            'max_memory' => 8192, // МБ
            'max_cores' => 8,
            'max_disk' => 256, // ГБ
        ],
    ],
];