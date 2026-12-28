<?php

namespace DevCarl\Admin\Modules\User\Controllers;

use DevCarl\Admin\Controllers\ModuleController;
use DevCarl\Admin\Models\AdminContext;
use DevCarl\Common\Services\AuthHandler;
use DevCarl\Common\Services\Csrf;
use DevCarl\Common\Services\DemoMode;
use DevCarl\Common\Services\RolePermissions;
use DevCarl\Common\Utils\DbUtils;
use PDO;

/**
 * Custom User accounts & granular Role Permissions screen
 * (module=user&view=list).
 */
class ListController extends ModuleController
{
    public function list($action = '', $display = '', $render = true)
    {
        if (!$this->adminContext->can('user', 'view') && ($_SESSION['user']['type'] ?? '') !== 'administrator') {
            AdminContext::denyAccess();
        }

        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
            if (!Csrf::verifyToken('post')) {
                $_SESSION['msg_error'][] = 'Invalid security token. Please refresh the page.';
            } else {
                $this->handlePost();
            }
            $tab = in_array((string) ($_POST['tab'] ?? ''), ['staff', 'guests', 'roles'], true) ? (string) $_POST['tab'] : 'roles';
            $roleParam = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($_POST['role'] ?? '')));
            $redirect = 'module=user&view=list&tab=' . rawurlencode($tab) . ($roleParam !== '' ? '&role=' . rawurlencode($roleParam) : '');
            header('Location: ' . DOCBASE . PMS_ADMIN_FOLDER . '/' . $redirect);
            exit;
        }

        $activeRoles = AuthHandler::adminRoles();
        $roleMeta = RolePermissions::roleMeta($activeRoles);
        $trashExclusion = $this->pms_db instanceof PDO ? DbUtils::dbTrashExclusion($this->pms_db, 'user', 'pm_user') : '';
        $sql = 'SELECT id, firstname, lastname, email, login, type, checked, add_date, edit_date FROM pm_user'
            . ($trashExclusion !== '' ? ' WHERE ' . $trashExclusion : '')
            . ' ORDER BY type = \'administrator\' DESC, id ASC';
        $allUsers = [];
        if ($this->pms_db instanceof PDO) {
            $stmt = $this->pms_db->query($sql);
            $allUsers = $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        }

        $staffUsers = [];
        $guestUsers = [];
        $roleCounts = array_fill_keys(array_keys($roleMeta), 0);
        $demoIds = DemoMode::settings()['demo_user_ids'] ?? [];
        foreach ($allUsers as $u) {
            $t = strtolower((string) ($u['type'] ?? 'registered'));
            $u['is_demo'] = in_array((int) $u['id'], $demoIds, true);
            if ($t === 'registered') {
                $guestUsers[] = $u;
            } else {
                $staffUsers[] = $u;
                if (isset($roleCounts[$t])) {
                    $roleCounts[$t]++;
                }
            }
        }

        $catalog = RolePermissions::catalog();
        $allKeys = RolePermissions::allKeys();
        $rolePerms = [];
        $roleDefaults = [];
        $roleHasOverride = [];
        foreach (array_keys($roleMeta) as $rKey) {
            $rolePerms[$rKey] = RolePermissions::get($this->pms_db, $rKey);
            $roleDefaults[$rKey] = RolePermissions::roleDefaults($rKey);
            $roleHasOverride[$rKey] = RolePermissions::hasOverride($this->pms_db, $rKey);
        }

        $tab = (string) ($_GET['tab'] ?? 'staff');
        if (!in_array($tab, ['staff', 'guests', 'roles'], true)) {
            $tab = 'staff';
        }
        $selectedRole = strtolower((string) ($_GET['role'] ?? ''));
        if (!isset($roleMeta[$selectedRole])) {
            $selectedRole = (string) (array_key_first($roleMeta) ?? 'manager');
        }

        $this->viewData = array_merge($this->viewData, [
            'staffUsers' => $staffUsers,
            'guestUsers' => $guestUsers,
            'roleMeta' => $roleMeta,
            'roleCounts' => $roleCounts,
            'permCatalog' => $catalog,
            'permTotal' => count($allKeys),
            'rolePerms' => $rolePerms,
            'roleDefaults' => $roleDefaults,
            'roleHasOverride' => $roleHasOverride,
            'activeTab' => $tab,
            'selectedRole' => $selectedRole,
            'csrf_token' => Csrf::generateToken(),
        ]);

        $this->render('list', 'module', $this->module->name);
    }

    private function handlePost(): void
    {
        if (($_SESSION['user']['type'] ?? '') !== 'administrator') {
            $_SESSION['msg_error'][] = 'Only administrators can modify role permissions or user accounts.';
            return;
        }
        if (DemoMode::isLockedSession()) {
            $_SESSION['msg_error'][] = 'Demo account: role permissions and user accounts cannot be changed.';
            return;
        }

        $do = (string) ($_POST['do'] ?? '');
        $role = strtolower(preg_replace('/[^a-z0-9_]/', '', (string) ($_POST['role'] ?? '')));
        $validRoles = array_keys(RolePermissions::roleMeta(AuthHandler::adminRoles()));

        if ($do === 'save_role_permissions') {
            if (!in_array($role, $validRoles, true)) {
                $_SESSION['msg_error'][] = 'Invalid role selected.';
                return;
            }
            $keys = is_array($_POST['permissions'] ?? null) ? array_map('strval', $_POST['permissions']) : [];
            if (RolePermissions::save($this->pms_db, $role, $keys)) {
                $label = RolePermissions::roleMeta(AuthHandler::adminRoles())[$role]['label'] ?? ucfirst($role);
                $_SESSION['msg_success'][] = sprintf('Permissions saved for %s (%d enabled).', $label, count(array_intersect($keys, RolePermissions::allKeys())));
            } else {
                $_SESSION['msg_error'][] = 'Could not save role permissions.';
            }
            return;
        }

        if ($do === 'reset_role_permissions') {
            if (!in_array($role, $validRoles, true)) {
                $_SESSION['msg_error'][] = 'Invalid role selected.';
                return;
            }
            RolePermissions::reset($this->pms_db, $role);
            $label = RolePermissions::roleMeta(AuthHandler::adminRoles())[$role]['label'] ?? ucfirst($role);
            $_SESSION['msg_success'][] = sprintf('%s permissions reset to recommended hospitality defaults.', $label);
            return;
        }

        if ($do === 'toggle_status' && $this->pms_db instanceof PDO) {
            $uid = (int) ($_POST['user_id'] ?? 0);
            $next = (int) ($_POST['status'] ?? 1) === 1 ? 1 : 0;
            if ($uid > 0 && $uid !== (int) ($_SESSION['user']['id'] ?? 0)) {
                $stmt = $this->pms_db->prepare('UPDATE pm_user SET checked = :st, edit_date = :now WHERE id = :id');
                if ($stmt !== false && $stmt->execute([':st' => $next, ':now' => time(), ':id' => $uid])) {
                    $_SESSION['msg_success'][] = $next === 1 ? 'Account enabled.' : 'Account disabled.';
                }
            }
        }
    }
}
