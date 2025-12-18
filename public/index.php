<?php
// public/index.php

// ---------------------------------------------------------
// 1. CONFIGURATIE & CORE LADEN
// ---------------------------------------------------------
require_once __DIR__ . '/../app/Config/config.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Auth.php';       
require_once __DIR__ . '/../app/Core/Router.php';
require_once __DIR__ . '/../app/Core/Helpers.php';     

// ---------------------------------------------------------
// 2. CONTROLLERS LADEN
// ---------------------------------------------------------
require_once __DIR__ . '/../app/Modules/Auth/AuthController.php';
require_once __DIR__ . '/../app/Modules/FileManager/FileManagerController.php';
require_once __DIR__ . '/../app/Modules/FileManager/FolderController.php';
require_once __DIR__ . '/../app/Modules/FileManager/FileController.php';
require_once __DIR__ . '/../app/Modules/Collections/AlbumController.php';
require_once __DIR__ . '/../app/Modules/Collections/CategoryController.php';
require_once __DIR__ . '/../app/Modules/Collections/TagController.php';
require_once __DIR__ . '/../app/Modules/Dashboard/SettingsController.php';
require_once __DIR__ . '/../app/Modules/Dashboard/DashboardController.php';
require_once __DIR__ . '/../app/Modules/Social/FriendController.php';
require_once __DIR__ . '/../app/Modules/Sharing/ShareController.php';
require_once __DIR__ . '/../app/Modules/FileRequest/RequestController.php';
require_once __DIR__ . '/../app/Modules/Converter/ConverterController.php';
require_once __DIR__ . '/../app/Modules/Admin/AdminController.php';
require_once __DIR__ . '/../app/Modules/Admin/AdminUsersController.php';
require_once __DIR__ . '/../app/Modules/Admin/AdminRolesController.php';
require_once __DIR__ . '/../app/Modules/Admin/AdminSettingsController.php';
require_once __DIR__ . '/../app/Modules/Admin/AdminToolsController.php';

// ---------------------------------------------------------
// 3. ROUTES DEFINIËREN
// ---------------------------------------------------------
$router = new Router();

// AUTH
$router->get('/login', 'AuthController', 'showLoginForm');
$router->post('/login', 'AuthController', 'handleLogin');
$router->get('/register', 'AuthController', 'showRegisterForm');
$router->post('/register', 'AuthController', 'handleRegister');
$router->get('/logout', 'AuthController', 'logout');

// DASHBOARD & FILE MANAGER
$router->get('/', 'FileManagerController', 'index'); 
$router->get('/dashboard', 'DashboardController', 'index');
$router->get('/favorites', 'FileManagerController', 'favorites');
$router->get('/trash', 'FileManagerController', 'trash');

// FILES
$router->post('/file/upload', 'FileController', 'upload');
$router->get('/file/download', 'FileController', 'download');
$router->post('/file/delete', 'FileController', 'softDelete');
$router->post('/file/permanentdelete', 'FileController', 'permanentDelete');
$router->post('/file/restore', 'FileController', 'restore');
$router->post('/file/rename', 'FileController', 'rename');
$router->post('/file/favorite', 'FileController', 'toggleFavorite');
$router->post('/file/move', 'FileController', 'move'); 
$router->post('/file/paste', 'FileController', 'handlePaste');
$router->get('/file/search', 'FileController', 'search'); 

// FOLDERS
$router->post('/folder/create', 'FolderController', 'create');
$router->post('/folder/delete', 'FolderController', 'delete');
$router->post('/folder/permanentdelete', 'FolderController', 'permanentDelete');
$router->post('/folder/restore', 'FolderController', 'restore');
$router->post('/folder/rename', 'FolderController', 'rename');
$router->get('/folder/count', 'FolderController', 'count');
$router->post('/folder/empty', 'FolderController', 'empty');

// SOCIAL
$router->get('/folder/collaborators', 'FolderController', 'collaborators');
$router->post('/folder/collaborate/add', 'FolderController', 'addCollaborator');
$router->post('/folder/collaborate/remove', 'FolderController', 'removeCollaborator');
$router->post('/folder/collaborate/update', 'FolderController', 'updateCollaborator');
$router->get('/friends/search', 'FriendController', 'search');
$router->get('/friends/list', 'FriendController', 'list');
$router->post('/friends/add', 'FriendController', 'add');
$router->post('/friends/accept', 'FriendController', 'accept');
$router->post('/friends/delete', 'FriendController', 'delete');
$router->get('/shared', 'ShareController', 'index');
$router->get('/shared/sent', 'ShareController', 'sent');
$router->post('/share/create', 'ShareController', 'create');
$router->post('/share/revoke', 'ShareController', 'revoke');
$router->post('/share/leave', 'ShareController', 'leave');
$router->get('/share/download', 'ShareController', 'publicDownload'); 
$router->post('/request/create', 'RequestController', 'create');
$router->post('/request/upload', 'RequestController', 'handleUpload');

// TOOLS & ADMIN
$router->post('/converter/init', 'ConverterController', 'init');
$router->post('/converter/zip', 'ConverterController', 'zip');
$router->get('/converter/process', 'ConverterController', 'process');
$router->get('/converter/status', 'ConverterController', 'status');
$router->post('/settings/update', 'SettingsController', 'update');
$router->post('/settings/password', 'SettingsController', 'updatePassword');
$router->get('/settings/storage-stats', 'SettingsController', 'getStorageStats');
$router->post('/settings/delete-account', 'SettingsController', 'deleteAccount');

$router->get('/admin', 'AdminController', 'index');
$router->get('/admin/roles', 'AdminRolesController', 'index');
$router->get('/admin/roles/create', 'AdminRolesController', 'create');
$router->post('/admin/roles/store', 'AdminRolesController', 'store');
$router->get('/admin/roles/edit', 'AdminRolesController', 'edit');
$router->post('/admin/roles/update', 'AdminRolesController', 'update');
$router->get('/admin/roles/delete', 'AdminRolesController', 'delete');
$router->get('/admin/users', 'AdminUsersController', 'index');
$router->get('/admin/users/create', 'AdminUsersController', 'create');
$router->post('/admin/users/create', 'AdminUsersController', 'store');
$router->get('/admin/users/edit', 'AdminUsersController', 'edit');
$router->post('/admin/users/update', 'AdminUsersController', 'update');
$router->get('/admin/users/delete', 'AdminUsersController', 'delete');
$router->post('/admin/users/bulk', 'AdminUsersController', 'bulkAction');
$router->get('/admin/users/impersonate', 'AdminUsersController', 'impersonate');
$router->get('/admin/settings', 'AdminSettingsController', 'index');
$router->post('/admin/settings/save', 'AdminSettingsController', 'save');
$router->get('/admin/tools', 'AdminToolsController', 'index');
$router->post('/admin/tools/delete-orphan', 'AdminToolsController', 'deleteOrphan');
$router->post('/admin/tools/delete-share', 'AdminToolsController', 'deleteShare');

// COLLECTIES
$router->get('/albums', 'AlbumController', 'index');
$router->get('/albums/list', 'AlbumController', 'list');
$router->post('/albums/create', 'AlbumController', 'create');
$router->post('/albums/delete', 'AlbumController', 'delete');
$router->post('/albums/update', 'AlbumController', 'update');
$router->post('/albums/attach', 'AlbumController', 'addFiles');
$router->post('/albums/detach', 'AlbumController', 'removeFile');
$router->post('/albums/set-cover', 'AlbumController', 'setCover');
$router->get('/categories', 'CategoryController', 'index');
$router->get('/categories/list', 'CategoryController', 'list');
$router->post('/categories/create', 'CategoryController', 'create');
$router->post('/categories/delete', 'CategoryController', 'delete');
$router->post('/categories/update', 'CategoryController', 'update');
$router->post('/categories/attach', 'CategoryController', 'addFiles');
$router->post('/categories/detach', 'CategoryController', 'removeFile');
$router->get('/tags/list', 'TagController', 'list');
$router->post('/tags/create', 'TagController', 'create');
$router->post('/tags/delete', 'TagController', 'delete');
$router->post('/tags/attach', 'TagController', 'attach');
$router->post('/tags/detach', 'TagController', 'detach');
$router->get('/tags/file', 'TagController', 'getFileTags'); 

// DYNAMISCHE ROUTES
$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$scriptDir = dirname($_SERVER['SCRIPT_NAME']);
if ($scriptDir !== '/' && $scriptDir !== '\\' && strpos($requestPath, $scriptDir) === 0) {
    $requestPath = substr($requestPath, strlen($scriptDir));
}
$requestPath = '/' . trim($requestPath, '/');
if ($requestPath === '') $requestPath = '/';

if (preg_match('#^/albums/(\d+)$#', $requestPath, $matches)) {
    $router->get($requestPath, 'AlbumController', 'detail', [$matches[1]]);
}
if (preg_match('#^/categories/(\d+)$#', $requestPath, $matches)) {
    $router->get($requestPath, 'CategoryController', 'detail', [$matches[1]]);
}
if (preg_match('#^/request/([a-zA-Z0-9]+)$#', $requestPath, $matches)) {
    $router->get($requestPath, 'RequestController', 'showPublicPage', [$matches[1]]);
}

$router->handleRequest();