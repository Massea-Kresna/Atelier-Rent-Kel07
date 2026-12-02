<?php
declare(strict_types=1);

// Real HTTP requests, isolated PHP sessions, no application or browser session reuse.
require_once dirname(__DIR__) . '/Main.php';

function authCheck(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}

$fixture = sys_get_temp_dir() . '/atelier-auth-' . bin2hex(random_bytes(8));
mkdir($fixture, 0700);
$process = null;
$cookie = '';
$log = $fixture . '/server.log';

try {
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if ($socket === false) throw new RuntimeException('Cannot reserve HTTP test port: ' . $error);
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    $process = proc_open([
        PHP_BINARY,
        '-d', 'session.save_path=' . $fixture,
        '-d', 'session.name=ATELIERAUTH',
        '-d', 'session.serialize_handler=php_serialize',
        '-d', 'session.use_strict_mode=1',
        '-d', 'display_errors=0',
        '-d', 'log_errors=1',
        '-S', $address,
        '-t', dirname(__DIR__),
    ], [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('Cannot start isolated PHP HTTP server.');
    fclose($pipes[0]);
    $ready = false;
    $deadline = microtime(true) + 10;
    do {
        $probe = @stream_socket_client('tcp://' . $address, $errno, $error, 0.1);
        if ($probe !== false) {
            fclose($probe);
            $ready = true;
            break;
        }
        if (!proc_get_status($process)['running']) break;
        usleep(20000);
    } while (microtime(true) < $deadline);
    authCheck($ready, 'Isolated HTTP server did not become ready.');

    $request = function (string $method, string $path, array|string|null $data = null, array $headers = []) use ($address, &$cookie): array {
        $requestHeaders = ['Connection: close'];
        if ($cookie !== '') $requestHeaders[] = 'Cookie: ATELIERAUTH=' . $cookie;
        if (is_array($data)) {
            $requestHeaders[] = 'Content-Type: application/x-www-form-urlencoded';
            $data = http_build_query($data);
        }
        $context = stream_context_create(['http' => [
            'method' => $method,
            'header' => implode("\r\n", array_merge($requestHeaders, $headers)),
            'content' => $data ?? '',
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 5,
        ]]);
        $body = file_get_contents('http://' . $address . '/' . $path, false, $context);
        authCheck($body !== false, 'HTTP request failed: ' . $path);
        $status = 0;
        $location = null;
        foreach ($http_response_header as $header) {
            if (preg_match('/^HTTP\/\S+ (\d+)/', $header, $match)) $status = (int)$match[1];
            if (preg_match('/^Set-Cookie:\s*ATELIERAUTH=([^;]*)/i', $header, $match)) $cookie = $match[1];
            if (stripos($header, 'Location: ') === 0) $location = substr($header, 10);
        }
        return ['status' => $status, 'location' => $location, 'body' => $body];
    };
    $state = function () use ($fixture, &$cookie): array {
        authCheck($cookie !== '', 'Session cookie missing.');
        $data = file_get_contents($fixture . '/sess_' . $cookie);
        authCheck($data !== false, 'Isolated session missing.');
        return unserialize($data);
    };
    $fingerprint = function () use ($state): string {
        $session = $state();
        return hash('sha256', serialize([
            $session['catalog'], $session['customer'], $session['admin'], $session['activity_logs'],
        ]));
    };
    $tokenFrom = function (array $response): string {
        authCheck((bool)preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $response['body'], $match), 'CSRF form field missing.');
        return $match[1];
    };
    $json = function (array $data, ?string $token = null) use ($request): array {
        $headers = ['Content-Type: application/json'];
        if ($token !== null) $headers[] = 'X-CSRF-Token: ' . $token;
        return $request('POST', 'proses.php', json_encode($data, JSON_THROW_ON_ERROR), $headers);
    };
    $login = function (string $email, string $password, string $next, string $token) use ($request): array {
        return $request('POST', 'login.php', [
            'email' => $email, 'password' => $password, 'next' => $next, 'csrf_token' => $token,
        ]);
    };

    $response = $request('GET', 'index.php');
    authCheck($response['status'] === 200 && str_contains($response['body'], 'Tamu')
        && str_contains($response['body'], 'Lihat detail') && str_contains($response['body'], 'sewa.php?clothing_id=3')
        && !str_contains($response['body'], 'Reka Wardhana') && !str_contains($response['body'], 'nav-count-badge')
        && !str_contains($response['body'], 'href="admin.php"'), 'Initial public visit must be a guest with public collection/details.');
    authCheck(!isset($state()['authenticated_role']), 'Seeded Customer is not authenticated.');
    $initial = $fingerprint();
    authCheck($request('GET', 'index.php?q=NAVY')['status'] === 200, 'Guest search remains public.');
    $response = $request('GET', 'sewa.php?clothing_id=3');
    authCheck($response['status'] === 303 && $response['location'] === 'login.php?next=sewa.php%3Fclothing_id%3D3', 'Guest rental route preserves selected clothing.');
    foreach (['pembayaran.php?rental_id=1', 'pengembalian.php', 'invoice.php', 'admin.php'] as $path) {
        $response = $request('GET', $path);
        authCheck($response['status'] === 303 && str_starts_with($response['location'] ?? '', 'login.php?next='), 'Guest direct route blocked: ' . $path);
    }
    authCheck($request('GET', 'proses.php?action=reset_sistem')['status'] === 302, 'GET cannot execute transaction actions.');
    $response = $request('GET', 'login.php?next=sewa.php%3Fclothing_id%3D3');
    $token = $tokenFrom($response);
    foreach (['sewa_baru', 'proses_bayar', 'proses_pengembalian', 'tambah_stok', 'reset_sistem', 'logout'] as $action) {
        $response = $request('POST', 'proses.php', [
            'action' => $action, 'clothing_id' => 3, 'quantity' => 1, 'rental_days' => 2,
            'rental_id' => 1, 'jumlah_stok' => 5, 'csrf_token' => $token,
        ]);
        authCheck($response['status'] === 303, 'Guest POST blocked before mutation: ' . $action);
    }
    authCheck($json(['action' => 'update_profile', 'name' => 'Intruder'])['status'] === 401, 'Guest profile update returns JSON 401.');
    authCheck($request('POST', 'proses.php', ['action' => 'login', 'email' => 'reka@wardhana.id', 'password' => 'customer123'])['status'] === 415, 'Account API rejects form encoding.');
    authCheck($request('POST', 'proses.php', '{"action":"login"}', ['Content-Type: text/plain'])['status'] === 415, 'Account API rejects simple plain-text JSON.');
    authCheck($json(['action' => 'login', 'email' => 'reka@wardhana.id', 'password' => 'customer123'])['status'] === 403, 'JSON login requires CSRF header.');
    authCheck($login('reka@wardhana.id', 'customer123', 'sewa.php?clothing_id=3', 'invalid')['status'] === 403, 'Form login requires CSRF.');
    $response = $login('reka@wardhana.id', 'wrong', 'sewa.php?clothing_id=3', $token);
    authCheck($response['status'] === 401 && str_contains($response['body'], 'Email atau kata sandi salah')
        && str_contains($response['body'], 'name="next" value="sewa.php?clothing_id=3"'), 'Failed login retains error and safe selected-item destination.');
    authCheck($json(['action' => 'login', 'role' => 'customer', 'email' => 'reka@wardhana.id', 'password' => 'wrong'], $token)['status'] === 401, 'JSON login uses actual credentials.');
    authCheck(!isset($state()['authenticated_role']) && $fingerprint() === $initial, 'Guest requests and failed login cannot mutate domain state.');

    $oldCookie = $cookie;
    $response = $login('reka@wardhana.id', 'customer123', 'sewa.php?clothing_id=3', $token);
    authCheck($response['status'] === 303 && $response['location'] === 'sewa.php?clothing_id=3'
        && $cookie !== $oldCookie && $state()['authenticated_role'] === 'customer', 'Successful login regenerates session ID and returns to selected form.');
    authCheck($fingerprint() === $initial, 'Login must not create rental or reserve stock.');
    $response = $request('GET', 'sewa.php?clothing_id=3');
    authCheck($response['status'] === 200 && str_contains($response['body'], 'value="3" selected')
        && str_contains($response['body'], 'Reka Wardhana') && !str_contains($response['body'], 'href="admin.php"'), 'Authenticated Customer sees selected form, own identity, and no Admin navigation.');
    $token = $tokenFrom($response);
    authCheck($request('GET', 'sewa.php?clothing_id=3')['status'] === 200, 'Authentication persists across reload.');
    authCheck($request('GET', 'admin.php')['status'] === 403, 'Customer cannot inspect inventory management.');
    authCheck($request('POST', 'proses.php', ['action' => 'tambah_stok', 'clothing_id' => 3, 'jumlah_stok' => 5, 'csrf_token' => $token])['status'] === 403, 'Customer cannot restock.');
    foreach (['sewa_baru', 'proses_bayar', 'proses_pengembalian', 'reset_sistem', 'logout'] as $action) {
        authCheck($request('POST', 'proses.php', ['action' => $action, 'clothing_id' => 3, 'quantity' => 1, 'rental_days' => 2])['status'] === 403, 'State-changing action requires CSRF: ' . $action);
    }
    authCheck($json(['action' => 'update_profile', 'name' => 'Intruder'])['status'] === 403, 'Authenticated JSON profile update requires CSRF.');
    authCheck($fingerprint() === $initial, 'Role/CSRF rejections preserve domain state.');

    $response = $request('POST', 'proses.php', ['action' => 'sewa_baru', 'clothing_id' => 3, 'quantity' => 1, 'rental_days' => 2, 'csrf_token' => $token]);
    authCheck($response['status'] === 302 && $response['location'] === 'pembayaran.php?rental_id=1', 'Customer can explicitly create rental after login.');
    $session = $state();
    $rental = $session['customer']->viewRentalHistory()[0];
    authCheck(count($session['customer']->viewRentalHistory()) === 1 && $session['catalog'][2]->getStock() === 2
        && $rental->getCustomer() === $session['customer'] && $rental->getItems()[0]->getClothing() === $session['catalog'][2], 'Rental reserves correct item and retains session graph identity.');
    $booked = $fingerprint();
    authCheck($request('POST', 'proses.php', ['action' => 'logout', 'csrf_token' => $token])['status'] === 303, 'Logout is a protected POST.');
    authCheck(!isset($state()['authenticated_role']) && $fingerprint() === $booked, 'Logout clears only authentication, preserving history and stock.');
    $response = $request('GET', 'index.php');
    authCheck(!str_contains($response['body'], 'Reka Wardhana') && !str_contains($response['body'], 'nav-count-badge'), 'Guest chrome hides retained rental identity and counts.');
    foreach (['sewa.php', 'pembayaran.php?rental_id=1', 'pengembalian.php', 'invoice.php', 'admin.php'] as $path) {
        authCheck($request('GET', $path)['status'] === 303, 'Access revoked after logout: ' . $path);
    }
    authCheck($request('POST', 'proses.php', ['action' => 'proses_bayar', 'rental_id' => 1, 'metode_pembayaran' => 'transfer', 'csrf_token' => $token])['status'] === 303, 'Logged-out POST cannot pay retained rental.');
    authCheck($fingerprint() === $booked, 'Logged-out access cannot mutate retained rental.');

    $response = $json(['action' => 'login', 'role' => 'admin', 'email' => 'admin@atelier-rent.id', 'password' => 'admin123'], $token);
    authCheck($response['status'] === 200 && json_decode($response['body'], true)['role'] === 'Admin', 'JSON login shares valid seeded Admin authentication.');
    $response = $request('GET', 'admin.php');
    authCheck($response['status'] === 200 && str_contains($response['body'], 'Admin Reka') && str_contains($response['body'], 'href="admin.php"'), 'Admin sees management and correct identity.');
    authCheck($request('GET', 'sewa.php?clothing_id=3')['status'] === 403, 'Admin cannot impersonate Customer on booking route.');
    authCheck($request('POST', 'proses.php', ['action' => 'sewa_baru', 'clothing_id' => 3, 'quantity' => 1, 'rental_days' => 2, 'csrf_token' => $token])['status'] === 403, 'Admin booking POST is independently forbidden.');
    authCheck($fingerprint() === $booked, 'Forbidden Admin booking cannot reserve stock.');
    authCheck($request('POST', 'proses.php', ['action' => 'tambah_stok', 'clothing_id' => 3, 'jumlah_stok' => 1])['status'] === 403, 'Admin restock also requires CSRF.');
    authCheck($request('POST', 'proses.php', ['action' => 'tambah_stok', 'clothing_id' => 3, 'jumlah_stok' => 1, 'csrf_token' => $token])['status'] === 302
        && $state()['catalog'][2]->getStock() === 3, 'Authorized Admin restock succeeds.');
    authCheck($request('GET', 'pembayaran.php?rental_id=1')['status'] === 200, 'Admin can cashier existing Customer rental.');
    $response = $request('POST', 'proses.php', ['action' => 'proses_bayar', 'rental_id' => 1, 'metode_pembayaran' => 'transfer', 'bank_nama' => 'BCA', 'csrf_token' => $token]);
    authCheck($response['status'] === 302 && $request('GET', 'invoice.php?rental_id=1')['status'] === 200, 'Admin can pay and inspect existing rental invoice.');
    $rental = $state()['customer']->viewRentalHistory()[0];
    $response = $request('POST', 'proses.php', [
        'action' => 'proses_pengembalian', 'rental_id' => 1,
        'tanggal_kembali' => $rental->getPlannedReturnDate()->format('Y-m-d'),
        'kondisi_baju' => 'Baik', 'csrf_token' => $token,
    ]);
    $session = $state();
    $rental = $session['customer']->viewRentalHistory()[0];
    authCheck($response['status'] === 302 && $rental->getStatus() === 'RETURNED'
        && $rental->getReturn() !== null && $rental->getPaidAmount() === $rental->calculateTotal()
        && $session['catalog'][2]->getStock() === 4, 'Admin return preserves payment state and restores stock.');
    authCheck($json(['action' => 'update_profile', 'phone' => '08123'], $token)['status'] === 200
        && $state()['admin']->getPhone() === '08123', 'JSON profile update applies to current authenticated User.');

    // Login remains reachable while signed in, allowing Admin -> Customer without a loop.
    authCheck($request('GET', 'login.php?next=sewa.php%3Fclothing_id%3D3')['status'] === 200, 'Signed-in users can open role-switch login.');
    $response = $login('reka@wardhana.id', 'customer123', 'sewa.php?clothing_id=3', $token);
    authCheck($response['location'] === 'sewa.php?clothing_id=3' && $state()['authenticated_role'] === 'customer'
        && $request('GET', $response['location'])['status'] === 200, 'Actual Customer credentials switch Admin to Customer without redirect loop.');
    $retained = $fingerprint();
    $unsafe = [
        'https://example.com/steal', '//example.com', '/sewa.php', '../admin.php',
        'javascript:alert(1)', "sewa.php\r\nLocation: https://example.com", 'sewa.php%0d%0aX-Test:bad',
        'proses.php?action=reset_sistem', 'sewa.php?clothing_id=3&action=sewa_baru',
        'sewa.php?clothing_id=3#evil', 'admin.php?clothing_id=3', ['sewa.php'],
    ];
    foreach ($unsafe as $next) {
        $response = $request('POST', 'login.php', [
            'email' => 'reka@wardhana.id', 'password' => 'customer123', 'next' => $next, 'csrf_token' => $token,
        ]);
        authCheck($response['status'] === 303 && $response['location'] === 'index.php', 'Unsafe return destination must fall back to collection.');
    }
    authCheck($fingerprint() === $retained, 'Login/redirect handling never replays transaction POST.');
    authCheck($request('POST', 'proses.php', ['action' => 'reset_sistem', 'csrf_token' => $token])['status'] === 302, 'Authenticated CSRF-protected reset remains available.');
    $response = $request('GET', 'index.php');
    $session = $state();
    authCheck(!isset($session['authenticated_role']) && $session['customer']->viewRentalHistory() === []
        && $session['catalog'][2]->getStock() === 3 && str_contains($response['body'], 'Tamu'), 'Reset clears authentication and demo data.');
    echo "Authentication HTTP regression checks passed.\n";
} catch (Throwable $error) {
    throw new RuntimeException($error->getMessage() . "\nServer log:\n" . (@file_get_contents($log) ?: '(empty)'), 0, $error);
} finally {
    if (is_resource($process)) {
        proc_terminate($process);
        proc_close($process);
    }
    foreach (glob($fixture . '/*') ?: [] as $path) unlink($path);
    rmdir($fixture);
}
