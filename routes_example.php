<?php

/**
 * Пример маршрутов для Proxmox VE API в Laravel
 * 
 * Добавьте эти маршруты в ваш файл routes/api.php или routes/web.php
 * в зависимости от того, как вы планируете использовать API
 */

use App\Http\Controllers\ProxmoxController;
use Illuminate\Support\Facades\Route;

// Группа маршрутов для Proxmox API
Route::prefix('proxmox')->name('proxmox.')->group(function () {
    
    // Проверка подключения
    Route::get('test-connection', [ProxmoxController::class, 'testConnection'])
        ->name('test-connection');
    
    // Информация о кластере
    Route::get('cluster/stats', [ProxmoxController::class, 'getClusterStats'])
        ->name('cluster.stats');
    
    // Узлы кластера
    Route::get('nodes', [ProxmoxController::class, 'getNodes'])
        ->name('nodes.index');
    
    // Хранилища
    Route::get('storage', [ProxmoxController::class, 'getStorageInfo'])
        ->name('storage.index');
    
    // Шаблоны
    Route::get('templates', [ProxmoxController::class, 'getAvailableTemplates'])
        ->name('templates.index');
    
    // Виртуальные машины
    Route::prefix('vms')->name('vms.')->group(function () {
        // Список всех ВМ
        Route::get('/', [ProxmoxController::class, 'getVirtualMachines'])
            ->name('index');
        
        // Создание ВМ из шаблона
        Route::post('/', [ProxmoxController::class, 'createVirtualMachine'])
            ->name('create');
        
        // Операции с конкретной ВМ
        Route::prefix('{vmid}')->group(function () {
            // Получить детальную информацию
            Route::get('/', [ProxmoxController::class, 'getResourceDetails'])
                ->name('show');
            
            // Получить статус
            Route::get('status', [ProxmoxController::class, 'getResourceStatus'])
                ->name('status');
            
            // Получить конфигурацию
            Route::get('config', [ProxmoxController::class, 'getResourceConfig'])
                ->name('config.show');
            
            // Обновить конфигурацию
            Route::put('config', [ProxmoxController::class, 'updateResourceConfig'])
                ->name('config.update');
            
            // Управление состоянием (start, stop, reboot)
            Route::post('manage', [ProxmoxController::class, 'manageResource'])
                ->name('manage');
            
            // Создать снапшот
            Route::post('snapshots', [ProxmoxController::class, 'createSnapshot'])
                ->name('snapshots.create');
            
            // Клонировать ВМ
            Route::post('clone', [ProxmoxController::class, 'cloneResource'])
                ->name('clone');
            
            // Удалить ВМ
            Route::delete('/', [ProxmoxController::class, 'deleteResource'])
                ->name('delete');
        });
    });
    
    // Контейнеры
    Route::prefix('containers')->name('containers.')->group(function () {
        // Список всех контейнеров
        Route::get('/', [ProxmoxController::class, 'getContainers'])
            ->name('index');
        
        // Создание контейнера из шаблона
        Route::post('/', [ProxmoxController::class, 'createContainer'])
            ->name('create');
        
        // Операции с конкретным контейнером
        Route::prefix('{vmid}')->group(function () {
            // Получить детальную информацию
            Route::get('/', [ProxmoxController::class, 'getResourceDetails'])
                ->name('show');
            
            // Получить статус
            Route::get('status', [ProxmoxController::class, 'getResourceStatus'])
                ->name('status');
            
            // Получить конфигурацию
            Route::get('config', [ProxmoxController::class, 'getResourceConfig'])
                ->name('config.show');
            
            // Обновить конфигурацию
            Route::put('config', [ProxmoxController::class, 'updateResourceConfig'])
                ->name('config.update');
            
            // Управление состоянием (start, stop, reboot)
            Route::post('manage', [ProxmoxController::class, 'manageResource'])
                ->name('manage');
            
            // Создать снапшот
            Route::post('snapshots', [ProxmoxController::class, 'createSnapshot'])
                ->name('snapshots.create');
            
            // Клонировать контейнер
            Route::post('clone', [ProxmoxController::class, 'cloneResource'])
                ->name('clone');
            
            // Удалить контейнер
            Route::delete('/', [ProxmoxController::class, 'deleteResource'])
                ->name('delete');
        });
    });
    
    // Универсальные маршруты для ресурсов (ВМ и контейнеры)
    Route::prefix('resources')->name('resources.')->group(function () {
        // Получить информацию о ресурсе по VMID
        Route::get('{vmid}', [ProxmoxController::class, 'getResourceDetails'])
            ->name('show');
        
        // Получить статус ресурса
        Route::get('{vmid}/status', [ProxmoxController::class, 'getResourceStatus'])
            ->name('status');
        
        // Управление состоянием ресурса
        Route::post('{vmid}/manage', [ProxmoxController::class, 'manageResource'])
            ->name('manage');
        
        // Создать снапшот ресурса
        Route::post('{vmid}/snapshots', [ProxmoxController::class, 'createSnapshot'])
            ->name('snapshots.create');
        
        // Клонировать ресурс
        Route::post('{vmid}/clone', [ProxmoxController::class, 'cloneResource'])
            ->name('clone');
        
        // Удалить ресурс
        Route::delete('{vmid}', [ProxmoxController::class, 'deleteResource'])
            ->name('delete');
    });
});

/**
 * Примеры использования маршрутов:
 * 
 * GET /proxmox/test-connection - Проверить подключение к Proxmox
 * GET /proxmox/cluster/stats - Получить статистику кластера
 * GET /proxmox/nodes - Получить список узлов
 * GET /proxmox/storage - Получить информацию о хранилищах
 * GET /proxmox/templates - Получить доступные шаблоны
 * 
 * GET /proxmox/vms - Получить список всех ВМ
 * POST /proxmox/vms - Создать ВМ из шаблона
 * GET /proxmox/vms/100 - Получить детальную информацию о ВМ 100
 * GET /proxmox/vms/100/status - Получить статус ВМ 100
 * POST /proxmox/vms/100/manage - Управление ВМ 100 (start/stop/reboot)
 * POST /proxmox/vms/100/snapshots - Создать снапшот ВМ 100
 * POST /proxmox/vms/100/clone - Клонировать ВМ 100
 * DELETE /proxmox/vms/100 - Удалить ВМ 100
 * 
 * GET /proxmox/containers - Получить список всех контейнеров
 * POST /proxmox/containers - Создать контейнер из шаблона
 * GET /proxmox/containers/101 - Получить детальную информацию о контейнере 101
 * GET /proxmox/containers/101/status - Получить статус контейнера 101
 * POST /proxmox/containers/101/manage - Управление контейнером 101
 * POST /proxmox/containers/101/snapshots - Создать снапшот контейнера 101
 * POST /proxmox/containers/101/clone - Клонировать контейнер 101
 * DELETE /proxmox/containers/101 - Удалить контейнер 101
 * 
 * GET /proxmox/resources/100 - Получить информацию о ресурсе 100 (ВМ или контейнер)
 * POST /proxmox/resources/100/manage - Управление ресурсом 100
 */

/**
 * Примеры JSON запросов:
 * 
 * Создание ВМ:
 * POST /proxmox/vms
 * {
 *     "template": "ubuntu-server",
 *     "name": "test-vm",
 *     "memory": 2048,
 *     "cores": 2,
 *     "node": "pve1"
 * }
 * 
 * Создание контейнера:
 * POST /proxmox/containers
 * {
 *     "template": "ubuntu-container",
 *     "hostname": "test-container",
 *     "memory": 512,
 *     "cores": 1
 * }
 * 
 * Управление состоянием:
 * POST /proxmox/resources/100/manage
 * {
 *     "action": "start"
 * }
 * 
 * Создание снапшота:
 * POST /proxmox/resources/100/snapshots
 * {
 *     "snapname": "backup-before-update",
 *     "description": "Снапшот перед обновлением системы"
 * }
 * 
 * Клонирование:
 * POST /proxmox/resources/100/clone
 * {
 *     "newid": 200,
 *     "name": "cloned-vm",
 *     "full": true
 * }
 */

/**
 * Middleware для защиты маршрутов (опционально):
 * 
 * Route::prefix('proxmox')->middleware(['auth:api', 'throttle:60,1'])->group(function () {
 *     // Ваши маршруты здесь
 * });
 * 
 * Или для веб-интерфейса:
 * 
 * Route::prefix('proxmox')->middleware(['auth', 'verified'])->group(function () {
 *     // Ваши маршруты здесь
 * });
 */