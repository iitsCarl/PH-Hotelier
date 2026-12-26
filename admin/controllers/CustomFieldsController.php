<?php

namespace DevCarl\Admin\Controllers;

use DevCarl\Admin\Core\Helpers;
use DevCarl\Common\Services\CustomFields;
use DevCarl\Common\Services\Csrf;

/**
 * The custom fields of a module (module=article&view=fields): their list, in their order, and the form of a field
 * (&field=id, 0 for a new one). For the administrators, in a module whose config.xml sets customfields="1".
 * The tables are created here on a site updated from a version without them.
 */
class CustomFieldsController extends ModuleController
{
    /** @var CustomFields */
    private $store;

    /**
     * @param string $action Unused: the actions are posted as field_action.
     * @param string $display Unused.
     */
    public function fields($action = '', $display = '')
    {
        if (($_SESSION['user']['type'] ?? '') !== 'administrator' || empty($this->module->customFields) || $this->pms_db === false) {
            Helpers::err404('Unknown or forbidden module');
        }
        $this->store = new CustomFields($this->pms_db);
        $available = $this->store->ensureSchema();

        $languages = $this->languages();
        $langIds = array_map('intval', array_column($languages, 'id'));
        $defaultLang = (int) PMS_DEFAULT_LANG;
        $editing = isset($_GET['field']) && is_numeric($_GET['field']) ? max(0, (int) $_GET['field']) : null;
        $input = null;
        $errors = [];

        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST' && $available) {
            $fieldAction = is_string($_POST['field_action'] ?? null) ? $_POST['field_action'] : '';
            $valid = !(defined('PMS_DEMO') && PMS_DEMO == 1) && Csrf::verifyToken('post');
            if ($fieldAction === 'reorder') {
                $order = is_array($_POST['order'] ?? null) ? $_POST['order'] : [];
                $this->json(['success' => $valid && $this->store->reorder(MODULE, $order)]);
            }
            if (defined('PMS_DEMO') && PMS_DEMO == 1) {
                $_SESSION['msg_error'][] = 'This action is disabled in the demo mode';
            } elseif (!$valid) {
                $_SESSION['msg_error'][] = $this->adminContext->texts['BAD_TOKEN1'];
            } elseif ($fieldAction === 'delete') {
                $deleted = $this->store->delete(MODULE, (int) ($_POST['id'] ?? 0));
                $_SESSION[$deleted ? 'msg_success' : 'msg_error'][] = $this->adminContext->texts[$deleted ? 'DELETE_SUCCESS' : 'DELETE_ERROR'];
                $this->redirect();
            } elseif ($fieldAction === 'save') {
                $input = $this->postedField();
                if (!MULTILINGUAL) {
                    $input['multi'] = 0;
                }
                $result = $this->store->save(MODULE, $input, (int) $editing, $defaultLang, $langIds);
                if ($result['errors'] === []) {
                    $_SESSION['msg_success'][] = $this->adminContext->texts[(int) $editing > 0 ? 'UPDATE_SUCCESS' : 'ADD_SUCCESS'];
                    $this->redirect();
                }
                $errors = $result['errors'];
                $_SESSION['msg_error'][] = $this->adminContext->texts['FORM_ERRORS'];
            }
        }

        $definitions = $available ? $this->store->definitions(MODULE) : [];
        $field = null;
        if ($editing !== null) {
            $current = $editing > 0 ? ($definitions[$editing] ?? null) : null;
            if ($editing > 0 && $current === null) {
                $_SESSION['msg_error'][] = $this->adminContext->texts['CUSTOM_FIELD_NOT_FOUND'] ?? 'This field no longer exists.';
                $this->redirect();
            }
            if ($input !== null) {
                [$field] = $this->store->clean(MODULE, $input, $current, $defaultLang, $langIds);
                if ($current === null) {
                    $field['name'] = is_string($input['name'] ?? null) ? $input['name'] : $field['name'];
                }
            } else {
                $field = $current ?? $this->store->clean(MODULE, ['type' => 'text'], null, $defaultLang, $langIds)[0];
                if ($current === null) {
                    $field['name'] = '';
                }
            }
        }

        $script = PMS_ADMIN_FOLDER . '/assets/js/custom-fields.js';
        $this->assets['assets_js'][] = DOCBASE . $script . '?v=' . (int) @filemtime(SYSBASE . $script);
        $this->viewData = array_merge($this->viewData, [
            'customFieldsAvailable' => $available,
            'definitions' => $definitions,
            'field' => $field,
            'fieldErrors' => $errors,
            'languages' => $languages,
            'defaultLang' => $defaultLang,
            'objectVariable' => MODULE === 'page' ? '$myPage' : '$my' . ucfirst(MODULE),
            'csrf_token' => Csrf::generateToken()
        ]);
        $this->render('custom_fields', 'module', $this->module->name);
    }

    /**
     * Languages of the site, the main one first; a module that is not translated has the main one alone.
     *
     * @return array<int,array{id: int, title: string, image: string}>
     */
    private function languages(): array
    {
        $languages = [];
        foreach ($this->adminContext->languages as $language) {
            $id = (int) ($language['id'] ?? 0);
            if ($id > 0) {
                $languages[$id] = ['id' => $id, 'title' => (string) $language['title'], 'image' => (string) ($language['image'] ?? '')];
            }
        }
        $default = (int) PMS_DEFAULT_LANG;
        $main = $languages[$default] ?? ['id' => $default, 'title' => '', 'image' => ''];
        unset($languages[$default]);

        return MULTILINGUAL ? array_merge([$main], array_values($languages)) : [$main];
    }

    /**
     * The values of the form of a field.
     */
    private function postedField(): array
    {
        $field = [];
        foreach (['label', 'options'] as $key) {
            $field[$key] = is_array($_POST[$key] ?? null) ? $_POST[$key] : [];
        }
        foreach (['type', 'name', 'help', 'unit'] as $key) {
            $field[$key] = is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
        }
        $field['shown'] = ($_POST['shown'] ?? '') === '1';
        if (array_key_exists('multi', $_POST)) {
            $field['multi'] = ($_POST['multi'] ?? '') === '1';
        }

        return $field;
    }

    private function redirect(): void
    {
        header('Location: module=' . rawurlencode(MODULE) . '&view=fields', true, 303);
        exit;
    }

    private function json(array $data): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data);
        exit;
    }
}
