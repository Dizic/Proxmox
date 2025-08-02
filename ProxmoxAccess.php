<?php

namespace App\Lib;

/**
 * Класс для работы с пользователями и правами доступа Proxmox VE
 * 
 * Предоставляет методы для управления пользователями, группами, ролями и правами доступа
 * Документация: https://pve.proxmox.com/pve-docs/api-viewer/#/access
 */
class ProxmoxAccess
{
    protected $client;
    
    public function __construct(ProxmoxClient $client)
    {
        $this->client = $client;
    }
    
    // === ПОЛЬЗОВАТЕЛИ ===
    
    /**
     * Получить список пользователей
     * 
     * @param bool $enabled Только активные пользователи
     * @param bool $full Полная информация
     * @return array
     */
    public function getUsers(bool $enabled = null, bool $full = null): array
    {
        $params = [];
        if ($enabled !== null) $params['enabled'] = $enabled ? 1 : 0;
        if ($full !== null) $params['full'] = $full ? 1 : 0;
        
        return $this->client->get('/access/users', $params);
    }
    
    /**
     * Создать пользователя
     * 
     * @param array $userConfig Конфигурация пользователя
     * @return array
     */
    public function createUser(array $userConfig): array
    {
        return $this->client->post('/access/users', $userConfig);
    }
    
    /**
     * Получить информацию о пользователе
     * 
     * @param string $userid ID пользователя
     * @return array
     */
    public function getUser(string $userid): array
    {
        return $this->client->get("/access/users/{$userid}");
    }
    
    /**
     * Обновить пользователя
     * 
     * @param string $userid ID пользователя
     * @param array $config Новая конфигурация
     * @return array
     */
    public function updateUser(string $userid, array $config): array
    {
        return $this->client->put("/access/users/{$userid}", $config);
    }
    
    /**
     * Удалить пользователя
     * 
     * @param string $userid ID пользователя
     * @return array
     */
    public function deleteUser(string $userid): array
    {
        return $this->client->delete("/access/users/{$userid}");
    }
    
    /**
     * Изменить пароль пользователя
     * 
     * @param string $userid ID пользователя
     * @param string $password Новый пароль
     * @return array
     */
    public function changeUserPassword(string $userid, string $password): array
    {
        return $this->client->put("/access/password", [
            'userid' => $userid,
            'password' => $password
        ]);
    }
    
    /**
     * Получить токены пользователя
     * 
     * @param string $userid ID пользователя
     * @return array
     */
    public function getUserTokens(string $userid): array
    {
        return $this->client->get("/access/users/{$userid}/token");
    }
    
    /**
     * Создать токен для пользователя
     * 
     * @param string $userid ID пользователя
     * @param string $tokenid ID токена
     * @param array $tokenConfig Конфигурация токена
     * @return array
     */
    public function createUserToken(string $userid, string $tokenid, array $tokenConfig = []): array
    {
        return $this->client->post("/access/users/{$userid}/token/{$tokenid}", $tokenConfig);
    }
    
    /**
     * Получить информацию о токене
     * 
     * @param string $userid ID пользователя
     * @param string $tokenid ID токена
     * @return array
     */
    public function getUserToken(string $userid, string $tokenid): array
    {
        return $this->client->get("/access/users/{$userid}/token/{$tokenid}");
    }
    
    /**
     * Обновить токен пользователя
     * 
     * @param string $userid ID пользователя
     * @param string $tokenid ID токена
     * @param array $config Новая конфигурация
     * @return array
     */
    public function updateUserToken(string $userid, string $tokenid, array $config): array
    {
        return $this->client->put("/access/users/{$userid}/token/{$tokenid}", $config);
    }
    
    /**
     * Удалить токен пользователя
     * 
     * @param string $userid ID пользователя
     * @param string $tokenid ID токена
     * @return array
     */
    public function deleteUserToken(string $userid, string $tokenid): array
    {
        return $this->client->delete("/access/users/{$userid}/token/{$tokenid}");
    }
    
    // === ГРУППЫ ===
    
    /**
     * Получить список групп
     * 
     * @return array
     */
    public function getGroups(): array
    {
        return $this->client->get('/access/groups');
    }
    
    /**
     * Создать группу
     * 
     * @param array $groupConfig Конфигурация группы
     * @return array
     */
    public function createGroup(array $groupConfig): array
    {
        return $this->client->post('/access/groups', $groupConfig);
    }
    
    /**
     * Получить информацию о группе
     * 
     * @param string $groupid ID группы
     * @return array
     */
    public function getGroup(string $groupid): array
    {
        return $this->client->get("/access/groups/{$groupid}");
    }
    
    /**
     * Обновить группу
     * 
     * @param string $groupid ID группы
     * @param array $config Новая конфигурация
     * @return array
     */
    public function updateGroup(string $groupid, array $config): array
    {
        return $this->client->put("/access/groups/{$groupid}", $config);
    }
    
    /**
     * Удалить группу
     * 
     * @param string $groupid ID группы
     * @return array
     */
    public function deleteGroup(string $groupid): array
    {
        return $this->client->delete("/access/groups/{$groupid}");
    }
    
    // === РОЛИ ===
    
    /**
     * Получить список ролей
     * 
     * @return array
     */
    public function getRoles(): array
    {
        return $this->client->get('/access/roles');
    }
    
    /**
     * Создать роль
     * 
     * @param array $roleConfig Конфигурация роли
     * @return array
     */
    public function createRole(array $roleConfig): array
    {
        return $this->client->post('/access/roles', $roleConfig);
    }
    
    /**
     * Получить информацию о роли
     * 
     * @param string $roleid ID роли
     * @return array
     */
    public function getRole(string $roleid): array
    {
        return $this->client->get("/access/roles/{$roleid}");
    }
    
    /**
     * Обновить роль
     * 
     * @param string $roleid ID роли
     * @param array $config Новая конфигурация
     * @return array
     */
    public function updateRole(string $roleid, array $config): array
    {
        return $this->client->put("/access/roles/{$roleid}", $config);
    }
    
    /**
     * Удалить роль
     * 
     * @param string $roleid ID роли
     * @return array
     */
    public function deleteRole(string $roleid): array
    {
        return $this->client->delete("/access/roles/{$roleid}");
    }
    
    // === ПРАВА ДОСТУПА (ACL) ===
    
    /**
     * Получить список прав доступа
     * 
     * @return array
     */
    public function getACL(): array
    {
        return $this->client->get('/access/acl');
    }
    
    /**
     * Обновить права доступа
     * 
     * @param array $aclConfig Конфигурация прав доступа
     * @return array
     */
    public function updateACL(array $aclConfig): array
    {
        return $this->client->put('/access/acl', $aclConfig);
    }
    
    /**
     * Предоставить права доступа
     * 
     * @param string $path Путь ресурса
     * @param string $users Пользователи (разделенные запятой)
     * @param string $roles Роли (разделенные запятой)
     * @param bool $propagate Наследование прав
     * @param string $groups Группы (разделенные запятой)
     * @return array
     */
    public function grantAccess(string $path, string $users = null, string $roles = null, bool $propagate = true, string $groups = null): array
    {
        $params = [
            'path' => $path,
            'propagate' => $propagate ? 1 : 0
        ];
        
        if ($users) $params['users'] = $users;
        if ($roles) $params['roles'] = $roles;
        if ($groups) $params['groups'] = $groups;
        
        return $this->client->put('/access/acl', $params);
    }
    
    /**
     * Отозвать права доступа
     * 
     * @param string $path Путь ресурса
     * @param string $users Пользователи
     * @param string $roles Роли
     * @param string $groups Группы
     * @return array
     */
    public function revokeAccess(string $path, string $users = null, string $roles = null, string $groups = null): array
    {
        $params = [
            'path' => $path,
            'delete' => 1
        ];
        
        if ($users) $params['users'] = $users;
        if ($roles) $params['roles'] = $roles;
        if ($groups) $params['groups'] = $groups;
        
        return $this->client->put('/access/acl', $params);
    }
    
    // === ДОМЕНЫ АУТЕНТИФИКАЦИИ ===
    
    /**
     * Получить список доменов аутентификации
     * 
     * @return array
     */
    public function getDomains(): array
    {
        return $this->client->get('/access/domains');
    }
    
    /**
     * Создать домен аутентификации
     * 
     * @param array $domainConfig Конфигурация домена
     * @return array
     */
    public function createDomain(array $domainConfig): array
    {
        return $this->client->post('/access/domains', $domainConfig);
    }
    
    /**
     * Получить информацию о домене
     * 
     * @param string $realm Имя домена
     * @return array
     */
    public function getDomain(string $realm): array
    {
        return $this->client->get("/access/domains/{$realm}");
    }
    
    /**
     * Обновить домен аутентификации
     * 
     * @param string $realm Имя домена
     * @param array $config Новая конфигурация
     * @return array
     */
    public function updateDomain(string $realm, array $config): array
    {
        return $this->client->put("/access/domains/{$realm}", $config);
    }
    
    /**
     * Удалить домен аутентификации
     * 
     * @param string $realm Имя домена
     * @return array
     */
    public function deleteDomain(string $realm): array
    {
        return $this->client->delete("/access/domains/{$realm}");
    }
    
    /**
     * Синхронизировать пользователей домена
     * 
     * @param string $realm Имя домена
     * @param array $syncConfig Конфигурация синхронизации
     * @return array
     */
    public function syncDomain(string $realm, array $syncConfig = []): array
    {
        return $this->client->post("/access/domains/{$realm}/sync", $syncConfig);
    }
    
    // === УТИЛИТЫ ===
    
    /**
     * Проверить права доступа пользователя
     * 
     * @param string $userid ID пользователя
     * @param string $path Путь ресурса
     * @param string $privs Права для проверки
     * @return array
     */
    public function checkUserPermissions(string $userid, string $path, string $privs): array
    {
        return $this->client->get('/access/permissions', [
            'userid' => $userid,
            'path' => $path,
            'privs' => $privs
        ]);
    }
    
    /**
     * Получить права пользователя
     * 
     * @param string $userid ID пользователя
     * @param string $path Путь ресурса (опционально)
     * @return array
     */
    public function getUserPermissions(string $userid, string $path = null): array
    {
        $params = ['userid' => $userid];
        if ($path) $params['path'] = $path;
        
        return $this->client->get('/access/permissions', $params);
    }
    
    /**
     * Получить текущего пользователя
     * 
     * @return array
     */
    public function getCurrentUser(): array
    {
        return $this->client->get('/access/users');
    }
    
    /**
     * Проверить существование пользователя
     * 
     * @param string $userid ID пользователя
     * @return bool
     */
    public function userExists(string $userid): bool
    {
        try {
            $this->getUser($userid);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Проверить существование группы
     * 
     * @param string $groupid ID группы
     * @return bool
     */
    public function groupExists(string $groupid): bool
    {
        try {
            $this->getGroup($groupid);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Проверить существование роли
     * 
     * @param string $roleid ID роли
     * @return bool
     */
    public function roleExists(string $roleid): bool
    {
        try {
            $this->getRole($roleid);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}