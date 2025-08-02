<?php

namespace App\Http\Controllers;

use App\Services\ProxmoxService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;

/**
 * Пример контроллера для работы с Proxmox VE API
 * 
 * Демонстрирует основные операции с виртуальными машинами,
 * контейнерами и кластером через REST API
 */
class ProxmoxController extends Controller
{
    protected $proxmoxService;
    
    public function __construct(ProxmoxService $proxmoxService)
    {
        $this->proxmoxService = $proxmoxService;
    }
    
    /**
     * Получить статистику кластера
     * 
     * @return JsonResponse
     */
    public function getClusterStats(): JsonResponse
    {
        try {
            $stats = $this->proxmoxService->getClusterStats();
            
            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка получения статистики кластера',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Получить список всех узлов
     * 
     * @return JsonResponse
     */
    public function getNodes(): JsonResponse
    {
        try {
            $nodes = $this->proxmoxService->getNodes();
            
            return response()->json([
                'success' => true,
                'data' => $nodes
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка получения списка узлов',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Получить список всех виртуальных машин
     * 
     * @return JsonResponse
     */
    public function getVirtualMachines(): JsonResponse
    {
        try {
            $vms = $this->proxmoxService->getAllVMs();
            
            return response()->json([
                'success' => true,
                'data' => $vms
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка получения списка виртуальных машин',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Получить список всех контейнеров
     * 
     * @return JsonResponse
     */
    public function getContainers(): JsonResponse
    {
        try {
            $containers = $this->proxmoxService->getAllContainers();
            
            return response()->json([
                'success' => true,
                'data' => $containers
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка получения списка контейнеров',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Получить детальную информацию о ресурсе
     * 
     * @param int $vmid
     * @return JsonResponse
     */
    public function getResourceDetails(int $vmid): JsonResponse
    {
        try {
            $details = $this->proxmoxService->getResourceDetails($vmid);
            
            return response()->json([
                'success' => true,
                'data' => $details
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Ошибка получения информации о ресурсе {$vmid}",
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Создать виртуальную машину из шаблона
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function createVirtualMachine(Request $request): JsonResponse
    {
        $request->validate([
            'template' => 'required|string',
            'name' => 'required|string|max:255',
            'node' => 'sometimes|string',
            'memory' => 'sometimes|integer|min:64',
            'cores' => 'sometimes|integer|min:1|max:32',
            'disk_size' => 'sometimes|string'
        ]);
        
        try {
            $overrides = $request->only(['name', 'node', 'memory', 'cores', 'disk_size']);
            
            $result = $this->proxmoxService->createVMFromTemplate(
                $request->input('template'),
                $overrides
            );
            
            return response()->json([
                'success' => true,
                'message' => 'Виртуальная машина успешно создана',
                'data' => $result
            ], 201);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка создания виртуальной машины',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Создать контейнер из шаблона
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function createContainer(Request $request): JsonResponse
    {
        $request->validate([
            'template' => 'required|string',
            'hostname' => 'required|string|max:255',
            'node' => 'sometimes|string',
            'memory' => 'sometimes|integer|min:16',
            'cores' => 'sometimes|integer|min:1|max:32',
            'rootfs' => 'sometimes|string'
        ]);
        
        try {
            $overrides = $request->only(['hostname', 'node', 'memory', 'cores', 'rootfs']);
            
            $result = $this->proxmoxService->createContainerFromTemplate(
                $request->input('template'),
                $overrides
            );
            
            return response()->json([
                'success' => true,
                'message' => 'Контейнер успешно создан',
                'data' => $result
            ], 201);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка создания контейнера',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Управление состоянием ресурса
     * 
     * @param Request $request
     * @param int $vmid
     * @return JsonResponse
     */
    public function manageResource(Request $request, int $vmid): JsonResponse
    {
        $request->validate([
            'action' => 'required|string|in:start,stop,reboot'
        ]);
        
        try {
            $result = $this->proxmoxService->manageResource(
                $vmid,
                $request->input('action')
            );
            
            return response()->json([
                'success' => true,
                'message' => "Действие {$request->input('action')} выполнено для ресурса {$vmid}",
                'data' => $result
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Ошибка выполнения действия для ресурса {$vmid}",
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Получить статус ресурса
     * 
     * @param int $vmid
     * @return JsonResponse
     */
    public function getResourceStatus(int $vmid): JsonResponse
    {
        try {
            $status = $this->proxmoxService->getResourceStatus($vmid);
            
            return response()->json([
                'success' => true,
                'data' => $status
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Ошибка получения статуса ресурса {$vmid}",
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Создать снапшот ресурса
     * 
     * @param Request $request
     * @param int $vmid
     * @return JsonResponse
     */
    public function createSnapshot(Request $request, int $vmid): JsonResponse
    {
        $request->validate([
            'snapname' => 'required|string|max:255',
            'description' => 'sometimes|string|max:500'
        ]);
        
        try {
            $result = $this->proxmoxService->createSnapshot(
                $vmid,
                $request->input('snapname'),
                $request->input('description', '')
            );
            
            return response()->json([
                'success' => true,
                'message' => "Снапшот {$request->input('snapname')} создан для ресурса {$vmid}",
                'data' => $result
            ], 201);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Ошибка создания снапшота для ресурса {$vmid}",
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Удалить ресурс
     * 
     * @param int $vmid
     * @return JsonResponse
     */
    public function deleteResource(int $vmid): JsonResponse
    {
        try {
            $result = $this->proxmoxService->getProxmoxInstance()->delete($vmid);
            
            return response()->json([
                'success' => true,
                'message' => "Ресурс {$vmid} успешно удален",
                'data' => $result
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Ошибка удаления ресурса {$vmid}",
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Получить информацию о хранилищах
     * 
     * @return JsonResponse
     */
    public function getStorageInfo(): JsonResponse
    {
        try {
            $storage = $this->proxmoxService->getStorageInfo();
            
            return response()->json([
                'success' => true,
                'data' => $storage
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка получения информации о хранилищах',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Получить доступные шаблоны
     * 
     * @return JsonResponse
     */
    public function getAvailableTemplates(): JsonResponse
    {
        try {
            $templates = $this->proxmoxService->getAvailableTemplates();
            
            return response()->json([
                'success' => true,
                'data' => $templates
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка получения списка шаблонов',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Проверить подключение к Proxmox
     * 
     * @return JsonResponse
     */
    public function testConnection(): JsonResponse
    {
        try {
            $isConnected = $this->proxmoxService->testConnection();
            
            return response()->json([
                'success' => $isConnected,
                'message' => $isConnected ? 'Подключение к Proxmox VE успешно' : 'Не удалось подключиться к Proxmox VE',
                'connected' => $isConnected
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка проверки подключения',
                'error' => $e->getMessage(),
                'connected' => false
            ], 500);
        }
    }
    
    /**
     * Получить конфигурацию ресурса
     * 
     * @param int $vmid
     * @return JsonResponse
     */
    public function getResourceConfig(int $vmid): JsonResponse
    {
        try {
            $config = $this->proxmoxService->getProxmoxInstance()->getConfig($vmid);
            
            return response()->json([
                'success' => true,
                'data' => $config
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Ошибка получения конфигурации ресурса {$vmid}",
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Обновить конфигурацию ресурса
     * 
     * @param Request $request
     * @param int $vmid
     * @return JsonResponse
     */
    public function updateResourceConfig(Request $request, int $vmid): JsonResponse
    {
        try {
            $config = $request->all();
            
            // Удаляем служебные поля Laravel
            unset($config['_token'], $config['_method']);
            
            $result = $this->proxmoxService->getProxmoxInstance()->updateConfig($vmid, $config);
            
            return response()->json([
                'success' => true,
                'message' => "Конфигурация ресурса {$vmid} обновлена",
                'data' => $result
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Ошибка обновления конфигурации ресурса {$vmid}",
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Клонировать ресурс
     * 
     * @param Request $request
     * @param int $vmid
     * @return JsonResponse
     */
    public function cloneResource(Request $request, int $vmid): JsonResponse
    {
        $request->validate([
            'newid' => 'required|integer',
            'name' => 'sometimes|string|max:255',
            'target' => 'sometimes|string',
            'full' => 'sometimes|boolean'
        ]);
        
        try {
            $proxmox = $this->proxmoxService->getProxmoxInstance();
            $resource = $proxmox->findVM($vmid);
            
            if (!$resource) {
                throw new Exception("Ресурс с ID {$vmid} не найден");
            }
            
            $options = $request->only(['name', 'target', 'full']);
            
            if ($resource['type'] === 'qemu') {
                $result = $proxmox->qemu->cloneVM(
                    $resource['node'],
                    $vmid,
                    $request->input('newid'),
                    $options
                );
            } elseif ($resource['type'] === 'lxc') {
                $result = $proxmox->lxc->cloneContainer(
                    $resource['node'],
                    $vmid,
                    $request->input('newid'),
                    $options
                );
            } else {
                throw new Exception("Неподдерживаемый тип ресурса: {$resource['type']}");
            }
            
            return response()->json([
                'success' => true,
                'message' => "Ресурс {$vmid} клонирован в {$request->input('newid')}",
                'data' => $result
            ], 201);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => "Ошибка клонирования ресурса {$vmid}",
                'error' => $e->getMessage()
            ], 500);
        }
    }
}