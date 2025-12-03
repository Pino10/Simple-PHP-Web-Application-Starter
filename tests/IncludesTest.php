<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf_functions.php';
require_once __DIR__ . '/../includes/dashboard_functions.php';
require_once __DIR__ . '/../includes/error_handler.php';
require_once __DIR__ . '/../includes/rate_limit.php';

use function PHPUnit\Framework\assertStringContainsString;

// Fake DB classes to simulate mysqli behaviour used by dashboard functions
class FakeResult
{
    private $data;
    public function __construct($data)
    {
        $this->data = $data;
    }
    public function fetch_all($mode = MYSQLI_ASSOC)
    {
        return $this->data;
    }
    public function fetch_assoc()
    {
        return $this->data;
    }
}

class FakeStmt
{
    private $sql;
    public function __construct($sql)
    {
        $this->sql = $sql;
    }
    public function bind_param() { return true; }
    public function execute() { return true; }
    public function get_result()
    {
        // UNION recent activity query
        if (stripos($this->sql, "SELECT 'task' as type") !== false || stripos($this->sql, 'UNION ALL') !== false) {
            return new FakeResult([
                ['type' => 'task', 'title' => 'Task X', 'created_at' => date('Y-m-d H:i:s')],
                ['type' => 'project', 'title' => 'Proj Y', 'created_at' => date('Y-m-d H:i:s')]
            ]);
        }
        // Decide return based on SQL contents
        if (stripos($this->sql, 'SELECT id, name') !== false) {
            return new FakeResult([
                ['id' => 1, 'name' => 'Proj A', 'status' => 'active']
            ]);
        }

        if (stripos($this->sql, 'SELECT id, title') !== false) {
            return new FakeResult([
                ['id' => 2, 'title' => 'Task 1', 'status' => 'pending']
            ]);
        }

        if (stripos($this->sql, 'FROM notifications') !== false) {
            return new FakeResult([
                ['id' => 5, 'message' => 'Note', 'created_at' => date('Y-m-d H:i:s')]
            ]);
        }

        // Count queries
        if (stripos($this->sql, 'COUNT(*)') !== false) {
            if (stripos($this->sql, 'FROM projects') !== false) {
                return new FakeResult(['count' => 2]);
            }
            if (stripos($this->sql, "status = 'completed'") !== false) {
                return new FakeResult(['count' => 3]);
            }
            if (stripos($this->sql, "status = 'pending'") !== false) {
                return new FakeResult(['count' => 1]);
            }
        }

        return new FakeResult([]);
    }
    public function close() { }
}

class FakeConn
{
    public function prepare($sql)
    {
        return new FakeStmt($sql);
    }
}

it('generates and verifies csrf tokens', function () {
    // ensure session array exists
    if (!isset($_SESSION)) {
        $_SESSION = [];
    }

    $token = generate_csrf_token();
    expect(is_string($token))->toBeTrue();
    expect(strlen($token))->toBe(64);
    expect(verify_csrf_token($token))->toBeTrue();
    expect(verify_csrf_token(''))->toBeFalse();
    expect(verify_csrf_token('invalid'))->toBeFalse();
});

it('returns projects, tasks and notifications from dashboard functions', function () {
    $conn = new FakeConn();
    $projects = get_user_projects($conn, 1, 5);
    expect(count($projects))->toBeGreaterThan(0);

    $tasks = get_user_tasks($conn, 1, 5);
    expect(count($tasks))->toBeGreaterThan(0);

    $notes = get_user_notifications($conn, 1, 5);
    expect(count($notes))->toBeGreaterThan(0);

    $summary = get_user_activity_summary($conn, 1);
    expect($summary['total_projects'])->toBe(2);
    expect($summary['completed_tasks'])->toBe(3);
    expect($summary['pending_tasks'])->toBe(1);
});

it('logs activity and handles errors', function () {
    $activityLog = __DIR__ . '/../logs/activity.log';
    $errorLog = __DIR__ . '/../logs/error.log';

    if (file_exists($activityLog)) { unlink($activityLog); }
    if (file_exists($errorLog)) { unlink($errorLog); }

    log_activity(777, 'test-action');
    $contents = file_get_contents($activityLog);
    expect(strpos($contents, 'User ID: 777 - Action: test-action'))->not->toBeFalse();

    // Call the custom error handler directly
    custom_error_handler(E_USER_WARNING, 'boom', __FILE__, __LINE__);
    $err = file_get_contents($errorLog);
    expect(strpos($err, 'Error ['))->not->toBeFalse();
});

it('enforces rate limiting files and reset works', function () {
    $ip = '127.0.0.1';
    // ensure clean
    reset_login_attempts($ip);

    // perform max attempts
    for ($i = 1; $i <= 5; $i++) {
        $ok = check_rate_limit($ip, 'login', 5, 3600);
        expect($ok)->toBeTrue();
    }

    // Next attempt should fail
    $ok = check_rate_limit($ip, 'login', 5, 3600);
    expect($ok)->toBeFalse();

    // Reset and try again
    reset_login_attempts($ip);
    $ok = check_rate_limit($ip, 'login', 5, 3600);
    expect($ok)->toBeTrue();
});

it('includes skip link and theme head output', function () {
    ob_start();
    include __DIR__ . '/../includes/skip_link.php';
    $skip = ob_get_clean();
    expect(stripos($skip, 'Skip to main content') !== false)->toBeTrue();

    ob_start();
    include __DIR__ . '/../includes/theme_head.php';
    $head = ob_get_clean();
    expect(stripos($head, 'css/style.css') !== false)->toBeTrue();
    expect(stripos($head, 'color-scheme') !== false)->toBeTrue();
});

it('covers database count, recent activity and login attempt functions', function () {
    // FakeConn already returns specific values for COUNT and recent activity
    $conn = new FakeConn();

    // Counts
    require_once __DIR__ . '/../includes/functions.php';
    $projCount = get_user_project_count($conn, 1);
    expect($projCount)->toBe(2);

    $completed = get_user_completed_task_count($conn, 1);
    expect($completed)->toBe(3);

    $pending = get_user_pending_task_count($conn, 1);
    expect($pending)->toBe(1);

    // Recent activity
    $recent = get_user_recent_activity($conn, 1, 5);
    expect(is_array($recent))->toBeTrue();
    expect(count($recent))->toBeGreaterThanOrEqual(0);

    // attempt_login: set PASSWORD_PEPPER and return a hashed password from fake conn
    if (!defined('PASSWORD_PEPPER')) {
        define('PASSWORD_PEPPER', 'tests-pepper');
    }

    // Create a fake conn that returns a user row for login
    $userStmt = new class {
        public function bind_param() { return true; }
        public function execute() { return true; }
        public function get_result() {
            $hash = password_hash('secret' . PASSWORD_PEPPER, PASSWORD_DEFAULT);
            return new class($hash) {
                public $num_rows = 1;
                private $hash;
                public function __construct($h) { $this->hash = $h; }
                public function fetch_assoc() { return ['id' => 9, 'fullname' => 'Test', 'password' => $this->hash]; }
            };
        }
        public function close() {}
    };

    $connLogin = new class($userStmt) {
        private $stmt;
        public function __construct($s) { $this->stmt = $s; }
        public function prepare($sql) { return $this->stmt; }
    };

    $user = attempt_login($connLogin, 'me@example.com', 'secret');
    expect($user)->not->toBeFalse();
    expect($user['id'])->toBe(9);
});

it('covers error handler branches for display_errors on and off', function () {
    $errorLog = __DIR__ . '/../logs/error.log';
    if (file_exists($errorLog)) { unlink($errorLog); }

    // display_errors = on (likely already set); call handler
    ini_set('display_errors', 1);
    ob_start();
    custom_error_handler(E_USER_NOTICE, 'notice-msg', __FILE__, __LINE__);
    $out1 = ob_get_clean();
    expect(stripos($out1, 'Error [') !== false)->toBeTrue();

    // display_errors = off -> small message
    ini_set('display_errors', 0);
    ob_start();
    custom_error_handler(E_USER_NOTICE, 'other-msg', __FILE__, __LINE__);
    $out2 = ob_get_clean();
    expect(stripos($out2, 'An error occurred') !== false)->toBeTrue();
});

it('covers rate limit expiry branch', function () {
    $ip = '127.0.0.2';
    $file = sys_get_temp_dir() . "/rate_limit_login_{$ip}.php";
    if (file_exists($file)) { unlink($file); }

    // create an expired file with old timestamp
    $old = ['count' => 2, 'timestamp' => time() - 3600];
    file_put_contents($file, '<?php return ' . var_export($old, true) . ';');

    // now check_rate_limit should reset count to 1 (<= max_attempts)
    $ok = check_rate_limit($ip, 'login', 5, 300);
    expect($ok)->toBeTrue();
    reset_login_attempts($ip);
});

it('attempt_login returns false for missing user and for wrong password', function () {
    if (!defined('PASSWORD_PEPPER')) {
        define('PASSWORD_PEPPER', 'tests-pepper');
    }

    // Case: no rows
    $stmtNo = new class {
        public function bind_param() {}
        public function execute() {}
        public function get_result() { return (object)['num_rows' => 0]; }
    };
    $connNo = new class($stmtNo) { private $s; public function __construct($s){$this->s=$s;} public function prepare($sql){return $this->s;} };
    $res = attempt_login($connNo, 'a@b.c', 'pw');
    expect($res)->toBeFalse();

    // Case: password wrong
    $stmtWrong = new class {
        public function bind_param() {}
        public function execute() {}
        public function get_result() {
            return new class {
                public $num_rows = 1;
                public function fetch_assoc() { return ['id'=>1,'fullname'=>'X','password'=>password_hash('other' . PASSWORD_PEPPER, PASSWORD_DEFAULT)]; }
            };
        }
    };
    $connWrong = new class($stmtWrong) { private $s; public function __construct($s){$this->s=$s;} public function prepare($sql){return $this->s;} };
    $res2 = attempt_login($connWrong, 'a@b.c', 'pw');
    expect($res2)->toBeFalse();
});

it('covers increment_login_attempts helper', function () {
    $ip = '127.0.0.3';
    reset_login_attempts($ip);
    increment_login_attempts($ip);
    $file = sys_get_temp_dir() . "/rate_limit_login_{$ip}.php";
    expect(file_exists($file))->toBeTrue();
    // cleanup
    reset_login_attempts($ip);
});
