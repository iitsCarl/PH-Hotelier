<?php

use DevCarl\Common\Utils\HtmlUtils;

debug_backtrace() || die('Direct access not permitted');

$e = static fn($v): string => HtmlUtils::escape((string) $v);
$roleCount = count($roleMeta);
$totalPerms = (int) $permTotal;

$initials = static function (array $u): string {
    $f = trim((string) ($u['firstname'] ?? ''));
    $l = trim((string) ($u['lastname'] ?? ''));
    if ($f !== '' || $l !== '') {
        return strtoupper(mb_substr($f, 0, 1) . mb_substr($l, 0, 1));
    }
    return strtoupper(mb_substr((string) ($u['login'] ?? 'U'), 0, 2));
};
?>
<style>
.ua-shell { padding-bottom: 5rem; }
.ua-eyebrow { font-size: .72rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #f59e2d; margin-bottom: .15rem; }
.ua-title { font-size: 1.75rem; font-weight: 800; letter-spacing: -.02em; margin-bottom: .15rem; color: var(--bs-body-color, #0f172a); }
.ua-subtitle { font-size: .92rem; color: var(--bs-secondary-color, #64748b); margin-bottom: 1.15rem; }

/* Segmented Pill Tabs */
.ua-tabs { display: inline-flex; flex-wrap: wrap; gap: .35rem; padding: .35rem; border-radius: .95rem; background: var(--bs-body-bg, #fff); border: 1px solid rgba(15, 23, 42, .09); margin-bottom: 1.25rem; }
.ua-tab { border: 0; background: transparent; color: var(--bs-secondary-color, #475569); font-weight: 700; font-size: .86rem; padding: .5rem .95rem; border-radius: .7rem; display: inline-flex; align-items: center; gap: .5rem; cursor: pointer; transition: all .15s; text-decoration: none; }
.ua-tab:hover { background: rgba(15, 23, 42, .05); color: var(--bs-body-color, #0f172a); }
.ua-tab.is-active { background: #2563eb; color: #fff; box-shadow: 0 4px 12px rgba(37, 99, 235, .28); }
.ua-tab__count { font-size: .72rem; font-weight: 800; padding: .15rem .48rem; border-radius: 999px; background: rgba(15, 23, 42, .08); color: inherit; }
.ua-tab.is-active .ua-tab__count { background: rgba(255, 255, 255, .24); color: #fff; }

/* Card shell */
.ua-card { border: 1px solid rgba(15, 23, 42, .09); border-radius: 1.1rem; background: var(--bs-body-bg, #fff); box-shadow: 0 6px 22px rgba(15, 23, 42, .04); overflow: hidden; }
.ua-role-panel { padding: 1.15rem 1.25rem; margin-bottom: 1rem; }

/* Role Selector Grid */
.ua-role-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: .8rem; margin-top: .9rem; }
.ua-role-card { position: relative; border: 1.5px solid rgba(15, 23, 42, .1); border-radius: .95rem; padding: .95rem 1rem; background: var(--bs-tertiary-bg, #f8fafc); cursor: pointer; transition: all .15s; text-align: left; display: flex; flex-direction: column; gap: .4rem; }
.ua-role-card:hover { border-color: rgba(37, 99, 235, .45); transform: translateY(-1px); }
.ua-role-card.is-selected { border-color: #10b981; background: rgba(16, 185, 129, .06); box-shadow: 0 0 0 3px rgba(16, 185, 129, .14); }
.ua-role-card__dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; flex: none; }
.ua-role-card__count { font-size: .72rem; font-weight: 800; padding: .15rem .5rem; border-radius: 999px; background: rgba(15, 23, 42, .08); color: var(--bs-body-color, #334155); }
.ua-role-card.is-selected .ua-role-card__count { background: #10b981; color: #fff; }
.ua-role-card__desc { font-size: .78rem; color: var(--bs-secondary-color, #64748b); line-height: 1.38; flex: 1; }
.ua-role-card__foot { font-size: .73rem; color: var(--bs-secondary-color, #64748b); font-weight: 600; display: flex; align-items: center; justify-content: space-between; }

/* Category Accordion Cards */
.ua-cat { margin-bottom: .9rem; }
.ua-cat__head { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .95rem 1.2rem; cursor: pointer; user-select: none; }
.ua-cat__head:hover { background: rgba(15, 23, 42, .02); }
.ua-cat__icon { width: 32px; height: 32px; border-radius: .65rem; display: inline-flex; align-items: center; justify-content: center; background: rgba(16, 185, 129, .14); color: #059669; font-size: .95rem; flex: none; }
.ua-cat__badge { font-size: .72rem; font-weight: 800; padding: .12rem .5rem; border-radius: 999px; background: rgba(16, 185, 129, .14); color: #059669; }
.ua-cat__badge.is-empty { background: rgba(15, 23, 42, .07); color: #64748b; }
.ua-cat__chev { transition: transform .2s; color: #64748b; }
.ua-cat.is-collapsed .ua-cat__chev { transform: rotate(-90deg); }
.ua-cat.is-collapsed .ua-cat__body { display: none; }
.ua-cat__body { border-top: 1px solid rgba(15, 23, 42, .07); padding: 1rem 1.2rem; }

/* Sub-group cards inside category */
.ua-grp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(255px, 1fr)); gap: .8rem; }
.ua-grp { border: 1px solid rgba(15, 23, 42, .09); border-radius: .9rem; padding: .9rem; background: var(--bs-tertiary-bg, #f8fafc); }
.ua-grp__head { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .7rem; padding-bottom: .5rem; border-bottom: 1px solid rgba(15, 23, 42, .06); }
.ua-grp__title { font-size: .82rem; font-weight: 800; color: var(--bs-body-color, #0f172a); display: flex; align-items: center; gap: .45rem; min-width: 0; }
.ua-grp__items { display: flex; flex-direction: column; gap: .45rem; }
.ua-perm-item { display: flex; align-items: flex-start; gap: .55rem; font-size: .81rem; line-height: 1.32; cursor: pointer; padding: .2rem .25rem; border-radius: .45rem; }
.ua-perm-item:hover { background: rgba(16, 185, 129, .06); }
.ua-perm-item .form-check-input { margin-top: .1rem; flex: none; accent-color: #10b981; cursor: pointer; }
.ua-perm-item .form-check-input:checked { background-color: #10b981; border-color: #10b981; }
.ua-select-all { font-size: .75rem; font-weight: 700; color: var(--bs-secondary-color, #64748b); display: inline-flex; align-items: center; gap: .38rem; cursor: pointer; white-space: nowrap; }
.ua-select-all .form-check-input:checked,
.ua-select-all .form-check-input:indeterminate { background-color: #10b981; border-color: #10b981; }

/* Sticky Footer Action Bar */
.ua-sticky-bar { position: sticky; bottom: .75rem; z-index: 1020; border: 1px solid rgba(15, 23, 42, .12); border-radius: 1rem; padding: .8rem 1.2rem; background: var(--bs-body-bg, #fff); box-shadow: 0 12px 32px rgba(15, 23, 42, .16); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; margin-top: 1.15rem; }
.ua-enabled-pill { font-size: .76rem; font-weight: 800; padding: .25rem .65rem; border-radius: 999px; background: rgba(16, 185, 129, .14); color: #059669; }

/* User Table */
.ua-avatar { width: 36px; height: 36px; border-radius: .7rem; display: inline-flex; align-items: center; justify-content: center; font-size: .8rem; font-weight: 800; background: #16243d; color: #f59e2d; flex: none; }
.ua-table th { font-size: .71rem; text-transform: uppercase; letter-spacing: .06em; color: var(--bs-secondary-color, #64748b); background: var(--bs-tertiary-bg, #f8fafc); padding: .78rem 1rem; }
.ua-table td { padding: .85rem 1rem; vertical-align: middle; }
.ua-admin-pill { font-size: .71rem; font-weight: 800; padding: .22rem .65rem; border-radius: 999px; background: #7c3aed; color: #fff; }

/* Dark Mode (matches reference screenshot!) */
html.dark .ua-tabs,
html.dark .ua-card,
html.dark .ua-sticky-bar { background: #1e2430; border-color: rgba(255, 255, 255, .1); }
html.dark .ua-role-card,
html.dark .ua-grp { background: #171c26; border-color: rgba(255, 255, 255, .09); }
html.dark .ua-role-card.is-selected { background: rgba(16, 185, 129, .09); border-color: #10b981; }
html.dark .ua-cat__body,
html.dark .ua-grp__head,
html.dark .ua-table th { border-color: rgba(255, 255, 255, .08); }
html.dark .ua-table th { background: rgba(255, 255, 255, .04); }
html.dark .ua-tab:hover { background: rgba(255, 255, 255, .06); color: #fff; }
html.dark .ua-role-card__count,
html.dark .ua-cat__badge.is-empty { background: rgba(255, 255, 255, .09); color: #cbd5e1; }
html.dark .ua-avatar { background: rgba(245, 158, 45, .18); color: #f59e2d; }
</style>

<div class="container-fluid">
    <div class="row">
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-5 pt-4 ua-shell">
            <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-2">
                <div>
                    <div class="ua-eyebrow">Administration</div>
                    <h1 class="ua-title">User accounts</h1>
                    <p class="ua-subtitle mb-0">Manage staff logins, guest accounts, and customize every role's feature permissions.</p>
                </div>
                <a href="module=user&amp;view=form&amp;id=0" class="btn btn-primary">
                    <i class="fa-light fa-user-plus me-1"></i>New Account
                </a>
            </div>

            <div class="alert-container">
                <div class="alert alert-success alert-dismissible fade show" role="alert"></div>
                <div class="alert alert-warning alert-dismissible fade show" role="alert"></div>
                <div class="alert alert-danger alert-dismissible fade show" role="alert"></div>
            </div>

            <nav class="ua-tabs" role="tablist" aria-label="User account sections">
                <button type="button" class="ua-tab<?php echo $activeTab === 'staff' ? ' is-active' : ''; ?>" data-ua-tab="staff">
                    Staff Accounts <span class="ua-tab__count"><?php echo count($staffUsers); ?></span>
                </button>
                <button type="button" class="ua-tab<?php echo $activeTab === 'guests' ? ' is-active' : ''; ?>" data-ua-tab="guests">
                    Guests / Customers <span class="ua-tab__count"><?php echo count($guestUsers); ?></span>
                </button>
                <button type="button" class="ua-tab<?php echo $activeTab === 'roles' ? ' is-active' : ''; ?>" data-ua-tab="roles">
                    Role Permissions <span class="ua-tab__count"><?php echo $roleCount; ?></span>
                </button>
            </nav>

            <!-- TAB 1: Staff Accounts -->
            <section data-ua-pane="staff" class="<?php echo $activeTab === 'staff' ? '' : 'd-none'; ?>">
                <div class="card ua-card">
                    <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <strong class="small text-uppercase text-muted">Administration Staff (<?php echo count($staffUsers); ?>)</strong>
                        <input type="search" class="form-control form-control-sm" style="max-width:260px" placeholder="Search staff…" data-ua-search="staff">
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0 ua-table">
                            <thead>
                                <tr><th>User</th><th>Login / Email</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($staffUsers as $u):
                                    $fullName = trim((string) ($u['firstname'] ?? '') . ' ' . (string) ($u['lastname'] ?? '')) ?: (string) $u['login'];
                                    $searchHay = strtolower($fullName . ' ' . $u['login'] . ' ' . $u['email'] . ' ' . $u['type']);
                                    $isOn = (int) ($u['checked'] ?? 0) === 1;
                                    $isSelf = (int) $u['id'] === (int) ($_SESSION['user']['id'] ?? 0);
                                ?>
                                    <tr data-ua-row="staff" data-hay="<?php echo $e($searchHay); ?>">
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="ua-avatar"><?php echo $e($initials($u)); ?></span>
                                                <div>
                                                    <div class="fw-bold">
                                                        <?php echo $e($fullName); ?>
                                                        <?php if (!empty($u['is_demo'])): ?><span class="badge bg-warning text-dark ms-1">Demo</span><?php endif; ?>
                                                    </div>
                                                    <?php if ($isSelf): ?><span class="small text-muted">Current session</span><?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="small font-monospace fw-semibold"><?php echo $e($u['login']); ?></div>
                                            <div class="small text-muted"><?php echo $e($u['email']); ?></div>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $u['type'] === 'administrator' ? 'bg-primary text-white' : 'bg-light text-dark border'; ?>">
                                                <?php echo $e($adminContext->roleLabel((string) $u['type'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge rounded-pill <?php echo $isOn ? 'bg-success text-white' : 'bg-secondary text-white'; ?>">
                                                <?php echo $isOn ? 'Active' : 'Disabled'; ?>
                                            </span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <div class="d-inline-flex gap-1">
                                                <a href="module=user&amp;view=form&amp;id=<?php echo (int) $u['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fa-light fa-pen me-1"></i>Edit</a>
                                                <?php if (!$isSelf): ?>
                                                    <form method="post" action="module=user&amp;view=list" class="d-inline">
                                                        <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                                                        <input type="hidden" name="do" value="toggle_status">
                                                        <input type="hidden" name="tab" value="staff">
                                                        <input type="hidden" name="user_id" value="<?php echo (int) $u['id']; ?>">
                                                        <input type="hidden" name="status" value="<?php echo $isOn ? 0 : 1; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary" title="<?php echo $isOn ? 'Disable account' : 'Enable account'; ?>">
                                                            <i class="fa-light fa-<?php echo $isOn ? 'ban' : 'check'; ?>"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- TAB 2: Guests / Customers -->
            <section data-ua-pane="guests" class="<?php echo $activeTab === 'guests' ? '' : 'd-none'; ?>">
                <div class="card ua-card">
                    <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <strong class="small text-uppercase text-muted">Registered Guests (<?php echo count($guestUsers); ?>)</strong>
                        <input type="search" class="form-control form-control-sm" style="max-width:260px" placeholder="Search guests…" data-ua-search="guests">
                    </div>
                    <?php if ($guestUsers === []): ?>
                        <div class="text-center py-5 text-muted">No registered guest accounts yet.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0 ua-table">
                                <thead>
                                    <tr><th>Guest</th><th>Email / Login</th><th>Joined</th><th>Status</th><th class="text-end">Actions</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($guestUsers as $u):
                                        $fullName = trim((string) ($u['firstname'] ?? '') . ' ' . (string) ($u['lastname'] ?? '')) ?: (string) $u['login'];
                                        $isOn = (int) ($u['checked'] ?? 0) === 1;
                                    ?>
                                        <tr data-ua-row="guests" data-hay="<?php echo $e(strtolower($fullName . ' ' . $u['email'] . ' ' . $u['login'])); ?>">
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="ua-avatar"><?php echo $e($initials($u)); ?></span>
                                                    <span class="fw-bold"><?php echo $e($fullName); ?><?php if (!empty($u['is_demo'])): ?> <span class="badge bg-warning text-dark ms-1">Demo</span><?php endif; ?></span>
                                                </div>
                                            </td>
                                            <td class="small"><?php echo $e($u['email']); ?></td>
                                            <td class="small text-muted"><?php echo !empty($u['add_date']) ? $e(date('M j, Y', (int) $u['add_date'])) : '—'; ?></td>
                                            <td><span class="badge rounded-pill <?php echo $isOn ? 'bg-success text-white' : 'bg-secondary text-white'; ?>"><?php echo $isOn ? 'Active' : 'Disabled'; ?></span></td>
                                            <td class="text-end"><a href="module=user&amp;view=form&amp;id=<?php echo (int) $u['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fa-light fa-pen me-1"></i>Edit</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- TAB 3: Role Permissions (Matches User Accounts Reference Layout!) -->
            <section data-ua-pane="roles" class="<?php echo $activeTab === 'roles' ? '' : 'd-none'; ?>">
                <div class="card ua-card ua-role-panel">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="fw-bold">Select staff role to configure</span>
                                <span class="ua-admin-pill">Admin always has full access</span>
                            </div>
                            <div class="small text-muted">Choose a role below and toggle exactly which pages and actions that role can access.</div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <input type="search" class="form-control form-control-sm" style="width:190px" id="ua-perm-filter" placeholder="Filter permissions…">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="ua-expand-all">Expand all</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="ua-collapse-all">Collapse all</button>
                        </div>
                    </div>

                    <div class="ua-role-grid">
                        <?php foreach ($roleMeta as $rKey => $meta):
                            $enabledCnt = count(array_filter($rolePerms[$rKey] ?? []));
                            $staffCnt = (int) ($roleCounts[$rKey] ?? 0);
                            $isSel = ($rKey === $selectedRole);
                        ?>
                            <button type="button" class="ua-role-card<?php echo $isSel ? ' is-selected' : ''; ?>" data-ua-role-btn="<?php echo $e($rKey); ?>">
                                <div class="d-flex align-items-center justify-content-between gap-2 w-100">
                                    <span class="fw-bold d-inline-flex align-items-center gap-2">
                                        <span class="ua-role-card__dot" style="background:<?php echo $e($meta['dot']); ?>"></span>
                                        <?php echo $e($meta['label']); ?>
                                    </span>
                                    <span class="ua-role-card__count" data-ua-role-badge="<?php echo $e($rKey); ?>"><?php echo $enabledCnt; ?>/<?php echo $totalPerms; ?></span>
                                </div>
                                <div class="ua-role-card__desc"><?php echo $e($meta['description']); ?></div>
                                <div class="ua-role-card__foot">
                                    <span><?php echo $staffCnt; ?> staff account<?php echo $staffCnt === 1 ? '' : 's'; ?></span>
                                    <?php if (!empty($roleHasOverride[$rKey])): ?>
                                        <span class="badge bg-info text-dark" style="font-size:.64rem">Custom</span>
                                    <?php endif; ?>
                                </div>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <form method="post" action="module=user&amp;view=list" id="ua-perm-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $e($csrf_token); ?>">
                    <input type="hidden" name="do" value="save_role_permissions" id="ua-perm-do">
                    <input type="hidden" name="tab" value="roles">
                    <input type="hidden" name="role" value="<?php echo $e($selectedRole); ?>" id="ua-perm-role">

                    <?php foreach ($permCatalog as $cat): ?>
                        <div class="card ua-card ua-cat" data-ua-cat="<?php echo $e($cat['id']); ?>">
                            <div class="ua-cat__head" data-ua-cat-toggle>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="ua-cat__icon"><i class="fa-light fa-<?php echo $e($cat['icon']); ?>"></i></span>
                                    <span class="fw-bold"><?php echo $e($cat['title']); ?></span>
                                    <span class="ua-cat__badge" data-ua-cat-badge="<?php echo $e($cat['id']); ?>">0/0</span>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <label class="ua-select-all" data-ua-stop-prop>
                                        <input type="checkbox" class="form-check-input mt-0" data-ua-cat-all="<?php echo $e($cat['id']); ?>">
                                        Select all
                                    </label>
                                    <i class="fa-light fa-chevron-down ua-cat__chev"></i>
                                </div>
                            </div>
                            <div class="ua-cat__body">
                                <div class="ua-grp-grid">
                                    <?php foreach ($cat['groups'] as $grp): ?>
                                        <div class="ua-grp" data-ua-grp="<?php echo $e($grp['id']); ?>">
                                            <div class="ua-grp__head">
                                                <div class="ua-grp__title">
                                                    <span class="text-truncate"><?php echo $e($grp['title']); ?></span>
                                                    <span class="ua-cat__badge" data-ua-grp-badge="<?php echo $e($grp['id']); ?>">0/0</span>
                                                </div>
                                                <label class="ua-select-all">
                                                    <input type="checkbox" class="form-check-input mt-0" data-ua-grp-all="<?php echo $e($grp['id']); ?>">
                                                    Select all
                                                </label>
                                            </div>
                                            <div class="ua-grp__items">
                                                <?php foreach ($grp['items'] as $item):
                                                    $k = $item['key'];
                                                    $checked = !empty($rolePerms[$selectedRole][$k]);
                                                ?>
                                                    <label class="ua-perm-item" data-ua-perm-label="<?php echo $e(strtolower($item['label'] . ' ' . $grp['title'] . ' ' . $cat['title'] . ' ' . $k)); ?>">
                                                        <input type="checkbox" class="form-check-input" name="permissions[]" value="<?php echo $e($k); ?>"
                                                               data-ua-perm="<?php echo $e($k); ?>"
                                                               data-ua-cat-id="<?php echo $e($cat['id']); ?>"
                                                               data-ua-grp-id="<?php echo $e($grp['id']); ?>"
                                                               <?php echo $checked ? 'checked' : ''; ?>>
                                                        <span><?php echo $e($item['label']); ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div class="ua-sticky-bar">
                        <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                            <span>An employee with no permissions can still sign in, but every section stays locked.</span>
                            <span class="ua-enabled-pill" id="ua-summary-pill">0 / <?php echo $totalPerms; ?> enabled</span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="ua-grant-all">Grant all</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="ua-clear-all">Clear all</button>
                            <button type="button" class="btn btn-sm btn-outline-warning" id="ua-reset-btn"><i class="fa-light fa-rotate-left me-1"></i>Reset</button>
                            <button type="submit" class="btn btn-sm btn-primary px-3"><i class="fa-light fa-floppy-disk me-1"></i>Update</button>
                        </div>
                    </div>
                </form>
            </section>
        </main>
    </div>
</div>

<script type="application/json" id="ua-role-data"><?php echo json_encode([
    'perms' => $rolePerms,
    'defaults' => $roleDefaults,
    'labels' => array_map(static fn($m) => $m['label'], $roleMeta),
    'total' => $totalPerms,
    'selected' => $selectedRole,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>

<script>
(function () {
    var dataEl = document.getElementById('ua-role-data');
    if (!dataEl) return;
    var state = JSON.parse(dataEl.textContent || '{}');
    var currentRole = state.selected || '';
    var form = document.getElementById('ua-perm-form');
    var roleInput = document.getElementById('ua-perm-role');
    var doInput = document.getElementById('ua-perm-do');
    var summaryPill = document.getElementById('ua-summary-pill');
    var allCheckboxes = Array.prototype.slice.call(document.querySelectorAll('[data-ua-perm]'));

    // Top-level pill tabs
    document.querySelectorAll('[data-ua-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = btn.getAttribute('data-ua-tab');
            document.querySelectorAll('[data-ua-tab]').forEach(function (b) { b.classList.toggle('is-active', b === btn); });
            document.querySelectorAll('[data-ua-pane]').forEach(function (p) { p.classList.toggle('d-none', p.getAttribute('data-ua-pane') !== target); });
            if (window.history && window.history.replaceState) {
                var url = new URL(window.location.href);
                url.searchParams.set('tab', target);
                window.history.replaceState(null, '', url.toString());
            }
        });
    });

    // Staff/Guest table search
    document.querySelectorAll('[data-ua-search]').forEach(function (inp) {
        var group = inp.getAttribute('data-ua-search');
        inp.addEventListener('input', function () {
            var q = inp.value.trim().toLowerCase();
            document.querySelectorAll('[data-ua-row="' + group + '"]').forEach(function (row) {
                row.style.display = (q === '' || (row.getAttribute('data-hay') || '').indexOf(q) !== -1) ? '' : 'none';
            });
        });
    });

    function syncCounts() {
        var totalChecked = 0;
        var catStats = {};
        var grpStats = {};
        allCheckboxes.forEach(function (cb) {
            var cId = cb.getAttribute('data-ua-cat-id');
            var gId = cb.getAttribute('data-ua-grp-id');
            if (!catStats[cId]) catStats[cId] = { checked: 0, total: 0 };
            if (!grpStats[gId]) grpStats[gId] = { checked: 0, total: 0 };
            catStats[cId].total++;
            grpStats[gId].total++;
            if (cb.checked) {
                totalChecked++;
                catStats[cId].checked++;
                grpStats[gId].checked++;
            }
        });

        Object.keys(catStats).forEach(function (cId) {
            var st = catStats[cId];
            var badge = document.querySelector('[data-ua-cat-badge="' + cId + '"]');
            if (badge) {
                badge.textContent = st.checked + '/' + st.total;
                badge.classList.toggle('is-empty', st.checked === 0);
            }
            var allCb = document.querySelector('[data-ua-cat-all="' + cId + '"]');
            if (allCb) {
                allCb.checked = st.checked === st.total && st.total > 0;
                allCb.indeterminate = st.checked > 0 && st.checked < st.total;
            }
        });

        Object.keys(grpStats).forEach(function (gId) {
            var st = grpStats[gId];
            var badge = document.querySelector('[data-ua-grp-badge="' + gId + '"]');
            if (badge) {
                badge.textContent = st.checked + '/' + st.total;
                badge.classList.toggle('is-empty', st.checked === 0);
            }
            var allCb = document.querySelector('[data-ua-grp-all="' + gId + '"]');
            if (allCb) {
                allCb.checked = st.checked === st.total && st.total > 0;
                allCb.indeterminate = st.checked > 0 && st.checked < st.total;
            }
        });

        var roleBadge = document.querySelector('[data-ua-role-badge="' + currentRole + '"]');
        if (roleBadge) roleBadge.textContent = totalChecked + '/' + state.total;
        if (summaryPill) {
            summaryPill.textContent = totalChecked + ' / ' + state.total + ' enabled for ' + ((state.labels && state.labels[currentRole]) || currentRole);
        }
    }

    function loadRole(role) {
        currentRole = role;
        if (roleInput) roleInput.value = role;
        if (doInput) doInput.value = 'save_role_permissions';
        var map = (state.perms && state.perms[role]) || {};
        allCheckboxes.forEach(function (cb) {
            cb.checked = !!map[cb.getAttribute('data-ua-perm')];
        });
        document.querySelectorAll('[data-ua-role-btn]').forEach(function (btn) {
            btn.classList.toggle('is-selected', btn.getAttribute('data-ua-role-btn') === role);
        });
        syncCounts();
    }

    document.querySelectorAll('[data-ua-role-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            loadRole(btn.getAttribute('data-ua-role-btn'));
        });
    });

    allCheckboxes.forEach(function (cb) {
        cb.addEventListener('change', function () {
            if (state.perms && state.perms[currentRole]) {
                state.perms[currentRole][cb.getAttribute('data-ua-perm')] = cb.checked;
            }
            syncCounts();
        });
    });

    // Category / Group Select All toggles
    document.querySelectorAll('[data-ua-cat-all]').forEach(function (allCb) {
        allCb.addEventListener('change', function () {
            var cId = allCb.getAttribute('data-ua-cat-all');
            allCheckboxes.forEach(function (cb) {
                if (cb.getAttribute('data-ua-cat-id') === cId) {
                    cb.checked = allCb.checked;
                    if (state.perms && state.perms[currentRole]) state.perms[currentRole][cb.getAttribute('data-ua-perm')] = cb.checked;
                }
            });
            syncCounts();
        });
    });
    document.querySelectorAll('[data-ua-grp-all]').forEach(function (allCb) {
        allCb.addEventListener('change', function () {
            var gId = allCb.getAttribute('data-ua-grp-all');
            allCheckboxes.forEach(function (cb) {
                if (cb.getAttribute('data-ua-grp-id') === gId) {
                    cb.checked = allCb.checked;
                    if (state.perms && state.perms[currentRole]) state.perms[currentRole][cb.getAttribute('data-ua-perm')] = cb.checked;
                }
            });
            syncCounts();
        });
    });

    // Prevent accordion toggle when clicking Select All inside header
    document.querySelectorAll('[data-ua-stop-prop]').forEach(function (el) {
        el.addEventListener('click', function (ev) { ev.stopPropagation(); });
    });

    // Accordion expand/collapse
    document.querySelectorAll('[data-ua-cat-toggle]').forEach(function (head) {
        head.addEventListener('click', function () {
            head.closest('.ua-cat').classList.toggle('is-collapsed');
        });
    });
    document.getElementById('ua-expand-all')?.addEventListener('click', function () {
        document.querySelectorAll('.ua-cat').forEach(function (c) { c.classList.remove('is-collapsed'); });
    });
    document.getElementById('ua-collapse-all')?.addEventListener('click', function () {
        document.querySelectorAll('.ua-cat').forEach(function (c) { c.classList.add('is-collapsed'); });
    });

    // Live permission filter
    document.getElementById('ua-perm-filter')?.addEventListener('input', function (ev) {
        var q = ev.target.value.trim().toLowerCase();
        document.querySelectorAll('.ua-cat').forEach(function (cat) {
            var catMatches = 0;
            cat.querySelectorAll('.ua-grp').forEach(function (grp) {
                var grpMatches = 0;
                grp.querySelectorAll('[data-ua-perm-label]').forEach(function (lbl) {
                    var ok = q === '' || (lbl.getAttribute('data-ua-perm-label') || '').indexOf(q) !== -1;
                    lbl.style.display = ok ? '' : 'none';
                    if (ok) grpMatches++;
                });
                grp.style.display = grpMatches > 0 ? '' : 'none';
                if (grpMatches > 0) catMatches++;
            });
            cat.style.display = catMatches > 0 ? '' : 'none';
            if (q !== '' && catMatches > 0) cat.classList.remove('is-collapsed');
        });
    });

    // Grant all / Clear all / Reset
    document.getElementById('ua-grant-all')?.addEventListener('click', function () {
        allCheckboxes.forEach(function (cb) {
            cb.checked = true;
            if (state.perms && state.perms[currentRole]) state.perms[currentRole][cb.getAttribute('data-ua-perm')] = true;
        });
        syncCounts();
    });
    document.getElementById('ua-clear-all')?.addEventListener('click', function () {
        allCheckboxes.forEach(function (cb) {
            cb.checked = false;
            if (state.perms && state.perms[currentRole]) state.perms[currentRole][cb.getAttribute('data-ua-perm')] = false;
        });
        syncCounts();
    });
    document.getElementById('ua-reset-btn')?.addEventListener('click', function () {
        if (!confirm('Reset ' + ((state.labels && state.labels[currentRole]) || currentRole) + ' back to its recommended hospitality default permissions?')) return;
        if (doInput) doInput.value = 'reset_role_permissions';
        if (form) form.submit();
    });

    syncCounts();
})();
</script>
