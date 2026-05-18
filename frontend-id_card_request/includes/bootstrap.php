<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api.php';
require_once __DIR__ . '/layout.php';

function flash_message(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function pull_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}

function normalize_role_name(string $roleName): string
{
    $normalized = strtolower(trim($roleName));

    return match ($normalized) {
        'student affairs officer' => 'student_affairs',
        'csis officer' => 'csis',
        default => 'student',
    };
}

function primary_role_from_user(array $user): string
{
    $roles = $user['roles'] ?? [];

    foreach ($roles as $roleRow) {
        $roleName = $roleRow['role']['role_name'] ?? $roleRow['role_name'] ?? null;

        if ($roleName) {
            return normalize_role_name($roleName);
        }
    }

    return 'student';
}

function login_user(array $user, string $role, ?string $token, array $profile): void
{
    $_SESSION['auth'] = [
        'user' => $user,
        'role' => $role,
        'token' => $token,
        'profile' => $profile,
    ];
}

function current_auth(): ?array
{
    return $_SESSION['auth'] ?? null;
}

function current_user(): ?array
{
    return current_auth()['user'] ?? null;
}

function current_role(): string
{
    return current_auth()['role'] ?? 'student';
}

function current_token(): ?string
{
    return current_auth()['token'] ?? null;
}

function current_profile(): array
{
    return current_auth()['profile'] ?? [];
}

function logout_current_user(): void
{
    unset($_SESSION['auth']);
}

function require_authentication(): void
{
    if (!current_auth()) {
        flash_message('error', 'Please sign in to continue.');
        header('Location: ' . frontend_url('login.php'));
        exit;
    }
}

function redirect_by_role(string $role): void
{
    $destination = $role === 'student'
        ? frontend_url('studentdashboard.php')
        : frontend_url('administration.php', ['page' => role_default_page($role)]);

    header('Location: ' . $destination);
    exit;
}

function attempt_portal_login(string $username, string $password): bool
{
    $apiLogin = api_auth_login($username, $password);

    if ($apiLogin['ok'] && !empty($apiLogin['data']['data']['user'])) {
        $user = $apiLogin['data']['data']['user'];
        $token = $apiLogin['data']['data']['token'] ?? null;
        $role = primary_role_from_user($user);
        $profile = build_profile_from_api_user($user, $role, $token);

        login_user($user, $role, $token, $profile);
        flash_message('success', 'Signed in through the Laravel API.');

        return true;
    }

    $message = $apiLogin['error'] ?? 'Invalid sign in.';
    flash_message('error', $message);

    return false;
}

function build_profile_from_api_user(array $user, string $role, ?string $token): array
{
    $profile = [
        'role_key' => $role,
        'role_name' => match ($role) {
            'student_affairs' => 'Student Affairs Officer',
            'csis' => 'CSIS Officer',
            default => 'Student',
        },
        'display_name' => trim((string) ($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
        'menu_name' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
        'short_name' => strtoupper((string) ($user['first_name'] ?? 'USER')),
        'first_name' => $user['first_name'] ?? 'Portal',
        'last_name' => $user['last_name'] ?? 'User',
        'email' => (string) ($user['email'] ?? ''),
        'reg_number' => $user['reg_number'] ?? null,
        'photo_path' => $user['photo_path'] ?? '',
        'programme_name' => 'N/A',
        'entry_year' => (string) ($user['entry_year'] ?? 'N/A'),
        'matric_number' => 'N/A',
        'staff_id'=>'N/A',
    ];

    $apiData = api_future_student_profile($token);

    
    //Extract staff_id from the user object loaded by your backend
    if (!empty($user['staff'])) {
        $profile['staff_id'] = (string) ($user['staff']['staff_id'] ?? 'N/A');
    }

    //logic for additional student/staff data
    $apiData = api_future_student_profile($token);
    
    if (is_array($apiData)) {
        // --- STUDENT DATA ---
        if (!empty($apiData['student'])) {
            $studentObj = is_array($apiData['student']) && isset($apiData['student'][0]) 
                ? $apiData['student'][0] 
                : $apiData['student'];
            
            $profile['matric_number'] = (string) ($studentObj['matric_number'] ?? 'N/A');
            
            if (isset($studentObj['programme_data']['programme_name'])) {
                $profile['programme_name'] = (string) $studentObj['programme_data']['programme_name'];
            }
        }

        // --- STAFF DATA (If not already found in step 1) ---
        if ($profile['staff_id'] === 'N/A' && !empty($apiData['staff'])) {
            $profile['staff_id'] = (string) ($apiData['staff']['staff_id'] ?? 'N/A');
        }
    }

    return $profile;

}

function role_default_page(string $role): string
{
    return match ($role) {
        'student_affairs' => 'review-dashboard',
        'csis' => 'production-queue',
        default => 'student-overview',
    };
}

function fetch_portal_notifications(): array
{
    $profile = current_profile();

    $recipientId = $profile['reg_number'] ?? null;

    if (!$recipientId || !current_token()) {
        return [];
    }

    $response = api_get('notifications?recipient_id=' . urlencode((string) $recipientId), current_token());

    return $response['ok'] ? ($response['data']['data'] ?? []) : [];
}

function fetch_student_applications(): array
{
    $profile = current_profile();

    if (!current_token()) {
        return [];
    }

    $matricNumber = $profile['matric_number'] ?? null;
    if (!$matricNumber) {
        return [];
    }

    $path = 'applications?matric=' . urlencode((string) $matricNumber);
    $response = api_get($path, current_token());

    return $response['ok'] ? ($response['data']['data'] ?? []) : [];
}

function fetch_staff_applications(array $filters = []): array
{
    $query = $filters === [] ? '' : ('?' . http_build_query($filters));
    $response = api_get('applications' . $query, current_token());
    $applications = $response['ok'] ? ($response['data']['data'] ?? []) : [];

    if (!empty($filters['status'])) {
        $applications = array_values(array_filter($applications, static fn(array $application): bool => ($application['status'] ?? '') === $filters['status']));
    }

    return $applications;
}

function find_application_by_id(int $applicationId): ?array
{
    $response = api_get('applications/' . $applicationId, current_token());

    return $response['ok'] ? ($response['data']['data'] ?? null) : null;
}

function fetch_payment_for_application(int $applicationId): ?array
{
    $response = api_get('payments?application_id=' . $applicationId, current_token());

    return $response['ok'] ? ($response['data']['data'][0] ?? null) : null;
}

function fetch_printers(): array
{
    $response = api_get('printers', current_token());

    return $response['ok'] ? ($response['data']['data'] ?? []) : [];
}

function fetch_offices(): array
{
    $response = api_get('offices', current_token());
    return $response['ok'] ? ($response['data']['data'] ?? []) : [];
}

function handle_portal_action(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $action = (string) ($_POST['action'] ?? '');

    if (!$action) {
        return;
    }

    $role = current_role();

    match ($role) {
        'student' => handle_student_action($action),
        'student_affairs' => handle_affairs_action($action),
        'csis' => handle_csis_action($action),
        default => null,
    };
}

function handle_student_action(string $action): void
{
    switch ($action) {
        case 'student_submit_application':
            student_submit_application();
            break;
        case 'student_cancel_application':
            student_cancel_application();
            break;
        case 'student_record_payment':
            student_record_payment();
            break;
        case 'student_acknowledge_pickup':
            student_acknowledge_pickup();
            break;
    }
}

function handle_affairs_action(string $action): void
{
    switch ($action) {
        case 'affairs_approve':
            affairs_approve_application();
            break;
        case 'affairs_reject':
            affairs_reject_application();
            break;
    }
}

function handle_csis_action(string $action): void
{
    switch ($action) {
        case 'csis_mark_ready':
            csis_mark_ready_for_pickup();
            break;
        case 'csis_close_case':
            csis_close_application();
            break;
    }
}

function redirect_back(array $query = []): void
{
    $target = $_POST['redirect_to'] ?? $_SERVER['REQUEST_URI'] ?? frontend_url('administration.php');

    if ($query !== []) {
        $parsed = parse_url($target);
        parse_str($parsed['query'] ?? '', $existingQuery);
        $target = ($parsed['path'] ?? 'administration.php') . '?' . http_build_query(array_merge($existingQuery, $query));
    }

    header('Location: ' . $target);
    exit;
}

function uploaded_document_payload(string $field, string $kind): ?array
{
    $file = $_FILES[$field] ?? null;

    if (!$file || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $future = api_future_upload($file, $kind, current_token());

    if ($future) {
        return [
            'path' => $future['path'] ?? $future['file_path'] ?? null,
            'mime_type' => $future['mime_type'] ?? ($file['type'] ?? 'application/octet-stream'),
            'size_bytes' => (int) ($future['size_bytes'] ?? ($file['size'] ?? 0)),
            'is_mock' => false,
        ];
    }

    return null;
}

function student_submit_application(): void
{
    $profile = current_profile();
    $applicationType = (string) ($_POST['application_type'] ?? '');
    $matricNumber = trim((string) ($profile['matric_number'] ?? ''));

    if (!in_array($applicationType, ['lost_stolen', 'damaged'], true)) {
        flash_message('error', 'Select a valid replacement reason.');
        redirect_back();
    }

    if ($matricNumber === '') {
        flash_message('error', 'Student profile is incomplete. Matric number is required.');
        redirect_back();
    }

    $photo = uploaded_document_payload('passport_photo', 'photo');

    if (!$photo || empty($photo['path'])) {
        flash_message('error', 'A passport photograph is required before submission.');
        redirect_back();
    }

    $document = uploaded_document_payload('supporting_document', 'document');
    $payload = [
        'matric_number' => $matricNumber,
        'application_type' => $applicationType,
        'photo_path' => $photo['path'],
        'photo_size_bytes' => $photo['size_bytes'],
        'photo_mime_type' => $photo['mime_type'],
        'document_type' => $_POST['document_type'] !== '' ? $_POST['document_type'] : null,
        'document_path' => $document['path'] ?? null,
        'document_size_bytes' => $document['size_bytes'] ?? null,
        'document_mime_type' => $document['mime_type'] ?? null,
    ];

    $response = api_post('applications', $payload, current_token());

    if ($response['ok']) {
        $applicationId = (int) ($response['data']['data']['application_id'] ?? 0);
        flash_message('success', 'Application submitted successfully.');
        redirect_back(['page' => 'student-detail', 'application_id' => $applicationId]);
    }

    flash_message('error', $response['error'] ?? 'Unable to submit the application.');
    redirect_back();
}

function student_cancel_application(): void
{
    $applicationId = (int) ($_POST['application_id'] ?? 0);

    if ($applicationId <= 0) {
        flash_message('error', 'Select an application to cancel.');
        redirect_back();
    }

    $response = api_patch('applications/' . $applicationId . '/cancel', [], current_token());
    flash_message($response['ok'] ? 'success' : 'error', $response['ok'] ? 'Application cancelled.' : ($response['error'] ?? 'Unable to cancel the application.'));
    redirect_back(['page' => 'student-detail', 'application_id' => $applicationId]);
}

function student_record_payment(): void
{
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $feeAmount = (float) ($_POST['fee_amount'] ?? 0);
    $paymentMethod = (string) ($_POST['payment_method'] ?? 'paystack_card');

    if ($applicationId <= 0 || $feeAmount <= 0) {
        flash_message('error', 'Payment details are incomplete.');
        redirect_back();
    }

    $response = api_post('payments', [
        'application_id' => $applicationId,
        'fee_amount' => $feeAmount,
        'payment_method' => $paymentMethod,
        'gateway_transaction_id' => 'FRONTEND-' . date('YmdHis'),
    ], current_token());

    flash_message($response['ok'] ? 'success' : 'error', $response['ok'] ? 'Payment recorded successfully.' : ($response['error'] ?? 'Unable to record payment.'));
    redirect_back(['page' => 'student-receipt', 'application_id' => $applicationId]);
}

function student_acknowledge_pickup(): void
{
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $profile = current_profile();

    if ($applicationId <= 0) {
        flash_message('error', 'Select an application first.');
        redirect_back();
    }

    $response = api_post('acknowledgements', [
        'application_id' => $applicationId,
        'matric_number' => $profile['matric_number'] ?? '',
        'method' => 'portal',
    ], current_token());

    flash_message($response['ok'] ? 'success' : 'error', $response['ok'] ? 'Acknowledgement recorded.' : ($response['error'] ?? 'Unable to record acknowledgement.'));
    redirect_back(['page' => 'student-pickup', 'application_id' => $applicationId]);
}

function affairs_approve_application(): void
{
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $fee = (float) ($_POST['approved_fee'] ?? 0);
    $profile = current_profile();
    $staffId = (string) ($profile['staff_id'] ?? '');

    if ($applicationId <= 0 || $fee <= 0 || $staffId === '0') {
        flash_message('error', 'Application, fee, and valid reviewer staff id are required.');
        redirect_back();
    }

    $response = api_patch('applications/' . $applicationId . '/approve', [
        'reviewed_by' => $staffId,
        'approved_fee' => $fee,
    ], current_token());

    flash_message($response['ok'] ? 'success' : 'error', $response['ok'] ? 'Application approved.' : ($response['error'] ?? 'Unable to approve application.'));
    redirect_back(['page' => 'review-dashboard', 'application_id' => $applicationId]);
}


function affairs_reject_application(): void
{
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $reason = trim((string) ($_POST['rejection_reason'] ?? ''));
    $profile = current_profile();
    
    
    $staffId = (string) ($profile['staff_id'] ?? '');

    
    if ($applicationId <= 0 || $reason === '') {
        flash_message('error', 'Application ID and rejection reason are required.');
        redirect_back();
    }

    if ($staffId === '' || $staffId === '0' || $staffId === 'N/A') {
        flash_message('error', 'Your staff profile is incomplete. Staff ID is required to process rejections. Please log out and sign in again.');
        redirect_back();
    }

    $response = api_patch('applications/' . $applicationId . '/reject', [
        'reviewed_by' => $staffId,  
        'staff_id' => $staffId,
        'rejection_reason' => $reason,
    ], current_token());

    flash_message($response['ok'] ? 'success' : 'error', $response['ok'] ? 'Application rejected.' : ($response['error'] ?? 'Unable to reject application.'));
    redirect_back(['page' => 'review-dashboard', 'application_id' => $applicationId]);
}

function csis_mark_ready_for_pickup(): void
{
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $profile = current_profile();
    $staffId = (string) ($profile['staff_id'] ?? '');
    $payload = [
        'set_by' => $staffId,
        'pickup_date' => (string) ($_POST['pickup_date'] ?? ''),
        'time_window_start' => (string) ($_POST['time_window_start'] ?? '') . ':00',
        'time_window_end' => (string) ($_POST['time_window_end'] ?? '') . ':00',
        'pickup_location' => (int) ($_POST['pickup_location'] ?? 0),
        'collection_instructions' => trim((string) ($_POST['collection_instructions'] ?? '')),
    ];

    if ($applicationId <= 0 || $payload['pickup_date'] === '' || $payload['pickup_location'] <= 0 || $staffId === '0') {
        flash_message('error', 'Pickup date, time window, location, and valid CSIS staff id are required.');
        redirect_back();
    }

    $response = api_patch('applications/' . $applicationId . '/ready-for-pickup', $payload, current_token());
    flash_message($response['ok'] ? 'success' : 'error', $response['ok'] ? 'Application marked as ready for pickup.' : ($response['error'] ?? 'Unable to update application.'));
    redirect_back(['page' => 'production-queue', 'application_id' => $applicationId]);
}

function csis_close_application(): void
{
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $profile = current_profile();
    $staffId = (string) ($profile['staff_id'] ?? '');

    if ($applicationId <= 0 || $staffId === '0') {
        flash_message('error', 'Select an application and ensure CSIS staff id is available.');
        redirect_back();
    }

    $response = api_patch('applications/' . $applicationId . '/close', [
        'closed_by' => $staffId,
    ], current_token());

    flash_message($response['ok'] ? 'success' : 'error', $response['ok'] ? 'Application closed.' : ($response['error'] ?? 'Unable to close the application.'));
    redirect_back(['page' => 'production-queue', 'application_id' => $applicationId]);
}
