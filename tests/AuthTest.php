<?php
declare(strict_types=1);

// ITCS333 A6 — auth/security HTTP tests. DO NOT MODIFY.
use PHPUnit\Framework\TestCase;

final class AuthTest extends TestCase
{
    private static string $base;
    private static $server;
    private static string $dbPath;
    private array $cookies = [];

    public static function setUpBeforeClass(): void
    {
        $port = (int) (getenv('A6_PORT') ?: 8097);
        self::$base = "http://127.0.0.1:{$port}";
        self::$dbPath = sys_get_temp_dir() . '/itcs333_a6_test_' . uniqid() . '.sqlite';
        $docroot = realpath(__DIR__ . '/../public');
        $env = getenv();
        $env['DB_PATH'] = self::$dbPath;
        self::$server = proc_open(
            ['php', '-S', "127.0.0.1:{$port}", '-t', $docroot],
            [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
            $pipes,
            null,
            $env
        );
        for ($i = 0; $i < 100; $i++) {
            $c = @file_get_contents(self::$base . '/login.php');
            if ($c !== false) return;
            usleep(100000);
        }
        throw new \RuntimeException('dev server did not start');
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$server)) { proc_terminate(self::$server); proc_close(self::$server); }
        @unlink(self::$dbPath);
    }

    protected function setUp(): void
    {
        $this->cookies = [];
    }

    private function request(string $method, string $path, array $post = null): array
    {
        $header = "User-Agent: a6-test\r\n";
        foreach ($this->cookies as $c) $header .= "Cookie: {$c}\r\n";
        $opt = ['http' => ['method' => $method, 'header' => $header, 'ignore_errors' => true, 'follow_location' => 0]];
        if ($post !== null) {
            $opt['http']['header'] .= "Content-Type: application/x-www-form-urlencoded\r\n";
            $opt['http']['content'] = http_build_query($post);
        }
        $ctx = stream_context_create($opt);
        $body = file_get_contents(self::$base . $path, false, $ctx);
        $code = 0; $location = '';
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('#\s(\d{3})\s#', $h, $m) && $code === 0) $code = (int) $m[1];
            if (stripos($h, 'Set-Cookie:') === 0) {
                $pair = trim(explode(';', substr($h, 11))[0]);
                $name = explode('=', $pair)[0];
                $this->cookies = array_filter($this->cookies, fn($c) => !str_starts_with($c, $name . '='));
                $this->cookies[] = $pair;
            }
            if (stripos($h, 'Location:') === 0) $location = trim(substr($h, 9));
        }
        return [$code, (string) $body, $location];
    }

    private function extractCsrf(string $html): ?string
    {
        if (preg_match('/name="csrf[_-]?token"[^>]*value="([^"]+)"/i', $html, $m)) return $m[1];
        if (preg_match('/value="([^"]+)"[^>]*name="csrf[_-]?token"/i', $html, $m)) return $m[1];
        return null;
    }

    private function sessionId(): ?string
    {
        foreach ($this->cookies as $c) {
            if (str_starts_with($c, 'PHPSESSID=')) return substr($c, 10);
        }
        return null;
    }

    // 1. registration stores hashed password
    public function test_1_registration_hashes_password(): void
    {
        [, $html] = $this->request('GET', '/register.php');
        $token = $this->extractCsrf($html);
        $post = ['username' => 'student1', 'password' => 'S3cret!pass'];
        if ($token) $post['csrf_token'] = $token;
        $this->request('POST', '/register.php', $post);

        $pdo = new PDO('sqlite:' . self::$dbPath);
        $row = $pdo->query("SELECT password_hash FROM users WHERE username='student1'")->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($row, 'user should exist after registration');
        $this->assertStringStartsWith('$2y$', $row['password_hash'], 'password must be bcrypt-hashed');
        $this->assertTrue(password_verify('S3cret!pass', $row['password_hash']));
        $this->assertStringNotContainsString('S3cret!pass', $row['password_hash']);
    }

    // 2. login works / wrong creds rejected
    public function test_2_login_and_wrong_credentials(): void
    {
        // ensure user exists
        [, $reg] = $this->request('GET', '/register.php');
        $t = $this->extractCsrf($reg);
        $post = ['username' => 'loginuser', 'password' => 'Passw0rd!'];
        if ($t) $post['csrf_token'] = $t;
        $this->request('POST', '/register.php', $post);

        // wrong password
        [, $lhtml] = $this->request('GET', '/login.php');
        $lt = $this->extractCsrf($lhtml);
        $bad = ['username' => 'loginuser', 'password' => 'wrong'];
        if ($lt) $bad['csrf_token'] = $lt;
        [$bcode] = $this->request('POST', '/login.php', $bad);
        [$dcode] = $this->request('GET', '/dashboard.php');
        $this->assertContains($dcode, [301, 302], 'dashboard must redirect when not authenticated');

        // correct login
        [, $lhtml2] = $this->request('GET', '/login.php');
        $lt2 = $this->extractCsrf($lhtml2);
        $good = ['username' => 'loginuser', 'password' => 'Passw0rd!'];
        if ($lt2) $good['csrf_token'] = $lt2;
        [$gcode, , $loc] = $this->request('POST', '/login.php', $good);
        $this->assertContains($gcode, [301, 302, 303], 'successful login should redirect');
        [$d2] = $this->request('GET', '/dashboard.php');
        $this->assertSame(200, $d2, 'dashboard should be accessible after login');
    }

    // 3. session id regenerated on login
    public function test_3_session_regenerated(): void
    {
        [, $lhtml] = $this->request('GET', '/login.php'); // establishes pre-login session
        $before = $this->sessionId();
        $lt = $this->extractCsrf($lhtml);
        $post = ['username' => 'loginuser', 'password' => 'Passw0rd!'];
        if ($lt) $post['csrf_token'] = $lt;
        $this->request('POST', '/login.php', $post);
        $after = $this->sessionId();
        $this->assertNotNull($after, 'a session should exist after login');
        if ($before !== null) {
            $this->assertNotSame($before, $after, 'session id must be regenerated on login');
        } else {
            $this->assertTrue(true); // no pre-login session cookie was set; nothing to compare
        }
    }

    // 4. protected page guard
    public function test_4_protected_page(): void
    {
        $this->cookies = []; // anonymous
        [$code, , $loc] = $this->request('GET', '/dashboard.php');
        $this->assertContains($code, [301, 302]);
        $this->assertStringContainsString('login', strtolower($loc));
    }

    // 5. logout destroys session
    public function test_5_logout(): void
    {
        // login first
        [, $lhtml] = $this->request('GET', '/login.php');
        $lt = $this->extractCsrf($lhtml);
        $post = ['username' => 'loginuser', 'password' => 'Passw0rd!'];
        if ($lt) $post['csrf_token'] = $lt;
        $this->request('POST', '/login.php', $post);
        [$d] = $this->request('GET', '/dashboard.php');
        $this->assertSame(200, $d);

        // logout
        $this->request('GET', '/logout.php');
        [$d2] = $this->request('GET', '/dashboard.php');
        $this->assertContains($d2, [301, 302], 'after logout the dashboard must redirect');
    }

    // 6. CSRF token required
    public function test_6_csrf_required(): void
    {
        // POST login WITHOUT a token should be rejected (not 302 to dashboard)
        [$code] = $this->request('POST', '/login.php', ['username' => 'loginuser', 'password' => 'Passw0rd!']);
        // after a CSRF-less POST, dashboard must still be inaccessible
        [$d] = $this->request('GET', '/dashboard.php');
        $this->assertContains($d, [301, 302], 'login without CSRF token must not authenticate');
    }

    // 7. passwords never returned
    public function test_7_password_not_in_responses(): void
    {
        $secret = 'Sup3rSecret!';
        [, $reg] = $this->request('GET', '/register.php');
        $t = $this->extractCsrf($reg);
        $post = ['username' => 'leakuser', 'password' => $secret];
        if ($t) $post['csrf_token'] = $t;
        [$c1, $b1] = $this->request('POST', '/register.php', $post);
        [, $lhtml] = $this->request('GET', '/login.php');
        $lt = $this->extractCsrf($lhtml);
        $post2 = ['username' => 'leakuser', 'password' => $secret];
        if ($lt) $post2['csrf_token'] = $lt;
        [$c2, $b2] = $this->request('POST', '/login.php', $post2);
        [, $b3] = $this->request('GET', '/dashboard.php');
        foreach ([$b1, $b2, $b3] as $i => $body) {
            $this->assertStringNotContainsString($secret, $body, "response #{$i} must not contain the password");
        }
    }
}
