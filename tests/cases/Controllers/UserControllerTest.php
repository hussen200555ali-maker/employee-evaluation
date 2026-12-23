<?php
/**
 * CP-u2 (U1-A) focused controller tests for UserController.
 * Runs in isolated PHP-CLI processes because the controller exits/redirects.
 */

class UserControllerTest extends TestCase
{
    private string $prefix = 'u1a.uctest';
    private array $seededUserIds = [];
    private array $seededRoleIds = [];
    private array $seededPermissionIds = [];
    private array $seededEmployeeIds = [];

    public function tearDown(): void
    {
        $this->cleanup();
        parent::tearDown();
    }

    private function testDb(): \PDO
    {
        return new \PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
            DB_USER,
            DB_PASS,
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
        );
    }

    private function ensureSystemAdminRole(): int
    {
        $db = $this->testDb();
        $existing = (int)$db->query("SELECT id FROM roles WHERE name='Admin' AND is_system_role=1 ORDER BY id LIMIT 1")->fetchColumn();
        $this->assertGreaterThan(0, $existing, 'System Admin role must exist (Phase 1 baseline).');
        return $existing;
    }

    private function seedRole(string $suffix, array $permissionNames = []): int
    {
        $db = $this->testDb();
        $name = $this->prefix . '.' . $suffix . '.' . uniqid();
        $db->prepare("INSERT INTO roles (name, description, is_system_role) VALUES (?, ?, 0)")
           ->execute([$name, 'u1a temp role']);
        $roleId = (int)$db->lastInsertId();
        $this->seededRoleIds[] = $roleId;
        foreach ($permissionNames as $permName) {
            $permId = $this->ensurePermission($permName);
            $db->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (?, ?)")->execute([$roleId, $permId]);
        }
        return $roleId;
    }

    private function ensurePermission(string $name): int
    {
        $db = $this->testDb();
        $st = $db->prepare("SELECT id FROM permissions WHERE name = ? LIMIT 1");
        $st->execute([$name]);
        $id = (int)$st->fetchColumn();
        if ($id > 0) {
            return $id;
        }
        $db->prepare("INSERT INTO permissions (name, category) VALUES (?, 'u1a-test')")->execute([$name]);
        $id = (int)$db->lastInsertId();
        $this->seededPermissionIds[] = $id;
        return $id;
    }

    private function seedUser(string $suffix, int $roleId, array $overrides = []): int
    {
        $db = $this->testDb();
        $name = $this->prefix . '.' . $suffix . '.' . uniqid();
        $status = $overrides['status'] ?? 'active';
        $employeeId = $overrides['employee_id'] ?? null;
        $must = (int)($overrides['must_change_password'] ?? 0);
        $db->prepare('INSERT INTO users (username, email, password_hash, status, employee_id, must_change_password, permissions_version)
                      VALUES (?, ?, ?, ?, ?, ?, 1)')
            ->execute([$name, $name . '@test.local', password_hash('U1a#Pass123', PASSWORD_DEFAULT), $status, $employeeId, $must]);
        $id = (int)$db->lastInsertId();
        $db->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)')->execute([$id, $roleId]);
        $this->seededUserIds[] = $id;
        return $id;
    }

    private function seedEmployee(string $suffix): int
    {
        $db = $this->testDb();
        $name = $this->prefix . '.' . $suffix . '.' . uniqid();
        $db->prepare("INSERT INTO employees (emp_code, full_name, is_active) VALUES (?, ?, 1)")
           ->execute([$name, 'Emp ' . $suffix]);
        $id = (int)$db->lastInsertId();
        $this->seededEmployeeIds[] = $id;
        return $id;
    }

    private function countAction(string $action, ?int $entityId = null): int
    {
        $db = $this->testDb();
        if ($entityId === null) {
            $st = $db->prepare("SELECT COUNT(*) FROM audit_logs WHERE action = ? AND entity_type='users'");
            $st->execute([$action]);
        } else {
            $st = $db->prepare("SELECT COUNT(*) FROM audit_logs WHERE action = ? AND entity_type='users' AND entity_id = ?");
            $st->execute([$action, $entityId]);
        }
        return (int)$st->fetchColumn();
    }

    private function cleanup(): void
    {
        if (!db_available()) {
            $this->seededUserIds = [];
            $this->seededRoleIds = [];
            $this->seededPermissionIds = [];
            $this->seededEmployeeIds = [];
            return;
        }
        try {
            $db = $this->testDb();
            $ids = $this->seededUserIds;
            if ($ids !== []) {
                $ip = implode(',', array_fill(0, count($ids), '?'));
                $db->prepare("DELETE FROM audit_logs WHERE entity_type = 'users' AND entity_id IN ({$ip})")->execute($ids);
                $db->prepare("DELETE FROM notifications WHERE user_id IN ({$ip})")->execute($ids);
                $db->prepare("DELETE FROM csrf_tokens WHERE user_id IN ({$ip})")->execute($ids);
                $db->prepare("DELETE FROM password_history WHERE user_id IN ({$ip})")->execute($ids);
                $db->prepare("DELETE FROM user_roles WHERE user_id IN ({$ip})")->execute($ids);
                $db->prepare("DELETE FROM users WHERE id IN ({$ip})")->execute($ids);
            }
            if ($this->seededEmployeeIds !== []) {
                $ep = implode(',', array_fill(0, count($this->seededEmployeeIds), '?'));
                $db->prepare("DELETE FROM employees WHERE id IN ({$ep})")->execute($this->seededEmployeeIds);
            }
            if ($this->seededRoleIds !== []) {
                $rp = implode(',', array_fill(0, count($this->seededRoleIds), '?'));
                $db->prepare("DELETE FROM role_permissions WHERE role_id IN ({$rp})")->execute($this->seededRoleIds);
                $db->prepare("DELETE FROM user_roles WHERE role_id IN ({$rp})")->execute($this->seededRoleIds);
                $db->prepare("DELETE FROM roles WHERE id IN ({$rp})")->execute($this->seededRoleIds);
            }
            if ($this->seededPermissionIds !== []) {
                $pp = implode(',', array_fill(0, count($this->seededPermissionIds), '?'));
                $db->prepare("DELETE FROM role_permissions WHERE permission_id IN ({$pp})")->execute($this->seededPermissionIds);
                $db->prepare("DELETE FROM permissions WHERE id IN ({$pp})")->execute($this->seededPermissionIds);
            }
        } catch (\Throwable $e) {
            fwrite(STDERR, 'UserControllerTest cleanup: ' . $e->getMessage() . PHP_EOL);
        }
        $this->seededUserIds = [];
        $this->seededRoleIds = [];
        $this->seededPermissionIds = [];
        $this->seededEmployeeIds = [];
    }

    private function runController(string $method, array $post = [], string $actorRole = 'Admin', ?int $actorId = null): array
    {
        $script = $this->tempFile('php');
        $boot = var_export(APP_ROOT . '/tests/bootstrap.php', true);
        $methodExport = var_export($method, true);
        $postExport = var_export($post, true);
        $actorRoleExport = var_export($actorRole, true);
        $actorIdExport = var_export($actorId, true);
        file_put_contents($script, '<?php
require ' . $boot . ';
$_SESSION = [];
if (' . $actorIdExport . ' !== null) {
    $_SESSION["user_id"] = ' . $actorIdExport . ';
    $_SESSION["user_roles"] = [' . $actorRoleExport . '];
    if (' . $actorRoleExport . ' === "Admin") {
        \App\Core\Auth::refreshSessionPermissions();
    } else {
        $_SESSION["user_permissions"] = ["users.view","users.create","users.edit","users.delete"];
        $_SESSION["permissions_version"] = 1;
        $_SESSION["permissions_check_at"] = time();
    }
}
$_SERVER["REQUEST_METHOD"] = "POST";
$_SERVER["REMOTE_ADDR"] = "127.0.0.1";
$_POST = ' . $postExport . ';
try {
    $c = new \App\Controllers\Admin\UserController();
    $c->' . $method . '();
} catch (Throwable $e) {
    echo "EXC:" . $e->getMessage();
}
');
        return $this->runCli([$script]);
    }

    public function testUpdateRoleFailureAuditLog(): void
    {
        $this->skipIfDbUnavailable();
        $adminRole = $this->ensureSystemAdminRole();
        $actor  = $this->seedUser('actor', $adminRole);
        $targetRole = $this->seedRole('targetrole');
        $target = $this->seedUser('target', $targetRole);

        $before = $this->countAction('USER_ROLE_UPDATE_FAILED', $target);
        $res = $this->runController('updateRole', ['user_id' => $target, 'role_id' => 999999], 'Admin', $actor);
        $this->assertSame(0, $res['exit'], $res['stderr'] . $res['stdout']);
        $after = $this->countAction('USER_ROLE_UPDATE_FAILED', $target);
        $this->assertSame($before + 1, $after);
        $this->assertSame(0, $this->countAction('USER_ROLE_UPDATE', $target));
    }

    public function testNonAdminCannotAssignAdminRoleViaUpdateRole(): void
    {
        $this->skipIfDbUnavailable();
        $adminRole = $this->ensureSystemAdminRole();
        $editRole = $this->seedRole('editor', ['users.view','users.edit','users.create','users.delete']);
        $actor = $this->seedUser('editor', $editRole);
        $targetRole = $this->seedRole('stafflike');
        $target = $this->seedUser('victim', $targetRole);

        $res = $this->runController('updateRole', ['user_id' => $target, 'role_id' => $adminRole], 'Editor', $actor);
        $this->assertSame(0, $res['exit'], $res['stderr'] . $res['stdout']);

        $db = $this->testDb();
        $st = $db->prepare('SELECT role_id FROM user_roles WHERE user_id=? LIMIT 1');
        $st->execute([$target]);
        $this->assertSame($targetRole, (int)$st->fetchColumn(), 'role must remain unchanged');
        $this->assertSame(1, $this->countAction('USER_ROLE_UPDATE_BLOCKED_ADMIN_ONLY', $target));
    }

    public function testNonAdminCannotCreateAdminUser(): void
    {
        $this->skipIfDbUnavailable();
        $adminRole = $this->ensureSystemAdminRole();
        $editRole = $this->seedRole('creator', ['users.view','users.edit','users.create','users.delete']);
        $actor = $this->seedUser('creator', $editRole);

        $username = $this->prefix . '.new.' . uniqid();
        $res = $this->runController('store', [
            'username' => $username,
            'email' => $username . '@test.local',
            'password' => 'U1a#Pass123',
            'password_confirm' => 'U1a#Pass123',
            'role_id' => $adminRole,
            'employee_id' => '',
        ], 'Editor', $actor);
        $this->assertSame(0, $res['exit'], $res['stderr'] . $res['stdout']);

        $db = $this->testDb();
        $st = $db->prepare('SELECT COUNT(*) FROM users WHERE username=?');
        $st->execute([$username]);
        $this->assertSame(0, (int)$st->fetchColumn(), 'admin-role user must not be created');
        $this->assertTrue($this->countAction('USER_CREATE_BLOCKED_ADMIN_ONLY', null) >= 1, 'blocked-admin-create audit must be logged');
    }

    public function testDestroyBlockedWhenReportSnapshotReferenceExists(): void
    {
        $this->skipIfDbUnavailable();
        $adminRole = $this->ensureSystemAdminRole();
        $actor = $this->seedUser('deleter', $adminRole);
        $target = 11324; // demo_admin (live baseline): owns report_snapshots

        $before = $this->countAction('USER_DELETE_BLOCKED_REFERENCES', $target);
        $res = $this->runController('destroy', ['id' => $target], 'Admin', $actor);
        $this->assertSame(0, $res['exit'], $res['stderr'] . $res['stdout']);

        $db = $this->testDb();
        $st = $db->prepare('SELECT COUNT(*) FROM users WHERE id=?');
        $st->execute([$target]);
        $this->assertSame(1, (int)$st->fetchColumn(), 'demo_admin must not be deleted');
        $after = $this->countAction('USER_DELETE_BLOCKED_REFERENCES', $target);
        $this->assertSame($before + 1, $after, 'destroy must be blocked by report_snapshots reference');

        // cleanup audit row written by this test
        $db->prepare("DELETE FROM audit_logs WHERE action='USER_DELETE_BLOCKED_REFERENCES' AND entity_type='users' AND entity_id=? AND user_id=? ORDER BY id DESC LIMIT 1")
           ->execute([$target, $actor]);
    }

    public function testUpdateRejectsInvalidEmployeeId(): void
    {
        $this->skipIfDbUnavailable();
        $adminRole = $this->ensureSystemAdminRole();
        $actor = $this->seedUser('updater', $adminRole);
        $targetRole = $this->seedRole('updatetarget');
        $target = $this->seedUser('toedit', $targetRole);

        $db = $this->testDb();
        $st = $db->prepare('SELECT username,email,employee_id FROM users WHERE id=?');
        $st->execute([$target]);
        $before = $st->fetch(\PDO::FETCH_ASSOC);

        $res = $this->runController('update', [
            'id' => $target,
            'username' => $before['username'] . '_x',
            'email' => $before['email'],
            'employee_id' => 999999999,
            'password' => '',
            'password_confirm' => '',
        ], 'Admin', $actor);
        $this->assertSame(0, $res['exit'], $res['stderr'] . $res['stdout']);

        $st = $db->prepare('SELECT username,employee_id FROM users WHERE id=?');
        $st->execute([$target]);
        $after = $st->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame($before['username'], $after['username'], 'username must not change on invalid employee');
        $this->assertSame($before['employee_id'], $after['employee_id']);
        $this->assertSame(1, $this->countAction('USER_UPDATE_BLOCKED_INVALID_EMPLOYEE', $target));
    }

    public function testUpdateRejectsEmployeeLinkedToAnotherUser(): void
    {
        $this->skipIfDbUnavailable();
        $adminRole = $this->ensureSystemAdminRole();
        $actor = $this->seedUser('updater2', $adminRole);
        $emp1 = $this->seedEmployee('e1');
        $emp2 = $this->seedEmployee('e2');
        $role = $this->seedRole('role2');
        $other = $this->seedUser('other', $role, ['employee_id' => $emp1]);
        $target = $this->seedUser('target2', $role, ['employee_id' => $emp2]);

        $db = $this->testDb();
        $st = $db->prepare('SELECT username,email FROM users WHERE id=?');
        $st->execute([$target]);
        $before = $st->fetch(\PDO::FETCH_ASSOC);

        $res = $this->runController('update', [
            'id' => $target,
            'username' => $before['username'] . '_x',
            'email' => $before['email'],
            'employee_id' => $emp1, // already linked to $other
            'password' => '',
            'password_confirm' => '',
        ], 'Admin', $actor);
        $this->assertSame(0, $res['exit'], $res['stderr'] . $res['stdout']);

        $st = $db->prepare('SELECT employee_id FROM users WHERE id=?');
        $st->execute([$target]);
        $this->assertSame($emp2, (int)$st->fetchColumn(), 'employee_id must remain unchanged');
        $this->assertSame(1, $this->countAction('USER_UPDATE_BLOCKED_EMPLOYEE_TAKEN', $target));
        $this->assertGreaterThan(0, $other); // keep referenced
    }

    public function testNonAdminCannotDeleteAdminUser(): void
    {
        $this->skipIfDbUnavailable();
        $adminRole = $this->ensureSystemAdminRole();
        $editRole = $this->seedRole('deleter', ['users.view','users.edit','users.create','users.delete']);
        $actor = $this->seedUser('deleteractor', $editRole);
        $targetAdmin = $this->seedUser('adminTarget', $adminRole);

        $res = $this->runController('destroy', ['id' => $targetAdmin], 'Editor', $actor);
        $this->assertSame(0, $res['exit'], $res['stderr'] . $res['stdout']);

        $db = $this->testDb();
        $st = $db->prepare('SELECT COUNT(*) FROM users WHERE id=?');
        $st->execute([$targetAdmin]);
        $this->assertSame(1, (int)$st->fetchColumn(), 'admin user must not be deleted by non-admin');
        $this->assertSame(1, $this->countAction('USER_DELETE_BLOCKED_ADMIN_ONLY', $targetAdmin));
    }

    public function testForceLogoutBumpsVersionAndAudits(): void
    {
        $this->skipIfDbUnavailable();
        $adminRole = $this->ensureSystemAdminRole();
        $actor = $this->seedUser('fl_actor', $adminRole);
        $targetRole = $this->seedRole('fl_role');
        $target = $this->seedUser('fl_target', $targetRole);

        $db = $this->testDb();
        $st = $db->prepare('SELECT permissions_version FROM users WHERE id=?');
        $st->execute([$target]);
        $before = (int)$st->fetchColumn();

        $script = $this->tempFile('php');
        $boot = var_export(APP_ROOT . '/tests/bootstrap.php', true);
        $actorExport = var_export($actor, true);
        $targetExport = var_export($target, true);
        file_put_contents($script, '<?php
require ' . $boot . ';
$_SESSION = [];
$_SESSION["user_id"] = ' . $actorExport . ';
$_SESSION["user_roles"] = ["Admin"];
\App\Core\Auth::refreshSessionPermissions();
$_SERVER["REQUEST_METHOD"] = "POST";
$_SERVER["REMOTE_ADDR"] = "127.0.0.1";
$payload = json_encode(["user_id" => ' . $targetExport . ']);
$tmp = tempnam(sys_get_temp_dir(), "json");
file_put_contents($tmp, $payload);
class PhpInputOverrideForceLogout {
    public $context; private $pos=0; private $data="";
    public function stream_open($path,$mode,$options,&$opened){ if($path==="php://input"){ $this->data=file_get_contents($GLOBALS["tmp"]); $this->pos=0; return true;} return false; }
    public function stream_read($count){ $chunk=substr($this->data,$this->pos,$count); $this->pos+=strlen($chunk); return $chunk; }
    public function stream_eof(){ return $this->pos>=strlen($this->data); }
    public function stream_stat(){ return []; }
}
stream_wrapper_unregister("php");
stream_wrapper_register("php", "PhpInputOverrideForceLogout");
$GLOBALS["tmp"]=$tmp;
try {
    $c = new \App\Controllers\Admin\UserController();
    $c->forceLogout();
} catch (Throwable $e) {
    echo "EXC:" . $e->getMessage();
}
');
        $res = $this->runCli([$script]);
        $this->assertSame(0, $res['exit'], $res['stderr'] . $res['stdout']);

        $st = $db->prepare('SELECT permissions_version FROM users WHERE id=?');
        $st->execute([$target]);
        $after = (int)$st->fetchColumn();
        $this->assertSame($before + 1, $after, 'force logout must bump permissions_version');
        $this->assertSame(1, $this->countAction('USER_FORCE_LOGOUT', $target));
    }

    public function testNonAdminCannotForceLogoutAdminUser(): void
    {
        $this->skipIfDbUnavailable();
        $adminRole = $this->ensureSystemAdminRole();
        $editRole = $this->seedRole('fl_editor', ['users.view','users.edit','users.create','users.delete']);
        $actor = $this->seedUser('fl_editor_actor', $editRole);
        $targetAdmin = $this->seedUser('fl_admin_target', $adminRole);

        $db = $this->testDb();
        $st = $db->prepare('SELECT permissions_version FROM users WHERE id=?');
        $st->execute([$targetAdmin]);
        $before = (int)$st->fetchColumn();

        $script = $this->tempFile('php');
        $boot = var_export(APP_ROOT . '/tests/bootstrap.php', true);
        $actorExport = var_export($actor, true);
        $targetExport = var_export($targetAdmin, true);
        file_put_contents($script, '<?php
require ' . $boot . ';
$_SESSION = [];
$_SESSION["user_id"] = ' . $actorExport . ';
$_SESSION["user_roles"] = ["Editor"];
$_SESSION["user_permissions"] = ["users.view","users.create","users.edit","users.delete"];
$_SESSION["permissions_version"] = 1;
$_SESSION["permissions_check_at"] = time();
$_SERVER["REQUEST_METHOD"] = "POST";
$_SERVER["REMOTE_ADDR"] = "127.0.0.1";
$payload = json_encode(["user_id" => ' . $targetExport . ']);
$tmp = tempnam(sys_get_temp_dir(), "json");
file_put_contents($tmp, $payload);
class PhpInputOverrideForceLogout2 {
    public $context; private $pos=0; private $data="";
    public function stream_open($path,$mode,$options,&$opened){ if($path==="php://input"){ $this->data=file_get_contents($GLOBALS["tmp"]); $this->pos=0; return true;} return false; }
    public function stream_read($count){ $chunk=substr($this->data,$this->pos,$count); $this->pos+=strlen($chunk); return $chunk; }
    public function stream_eof(){ return $this->pos>=strlen($this->data); }
    public function stream_stat(){ return []; }
}
stream_wrapper_unregister("php");
stream_wrapper_register("php", "PhpInputOverrideForceLogout2");
$GLOBALS["tmp"]=$tmp;
try {
    $c = new \App\Controllers\Admin\UserController();
    $c->forceLogout();
} catch (Throwable $e) {
    echo "EXC:" . $e->getMessage();
}
');
        $res = $this->runCli([$script]);
        $this->assertSame(0, $res['exit'], $res['stderr'] . $res['stdout']);

        $st = $db->prepare('SELECT permissions_version FROM users WHERE id=?');
        $st->execute([$targetAdmin]);
        $after = (int)$st->fetchColumn();
        $this->assertSame($before, $after, 'non-admin must not force-logout admin user');
        $this->assertSame(0, $this->countAction('USER_FORCE_LOGOUT', $targetAdmin));
    }
}
