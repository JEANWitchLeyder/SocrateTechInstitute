<?php
declare(strict_types=1);

namespace Service;

require_once __DIR__ . '/../Repository/AdmindashRepo.php';

use Repository\AdmindashRepo;

final class AdmindashService
{
    private AdmindashRepo $repo;

    public function __construct()
    {
        $this->repo = new AdmindashRepo();
    }

    // Dashboard view model
    public function build_dashboard_viewmodel_service(?string $selected_class_name): array
    {
        
        $classes_list = $this->repo->list_classes_repo();

        if ($selected_class_name === null || $selected_class_name === '') {
            $selected_class_name = (string)($classes_list[0]['class_name'] ?? '');
        }

        $selected_class_id = $selected_class_name !== ''
            ? $this->repo->class_id_by_name_repo($selected_class_name)
            : null;

        $dashboard_counts = [
            'admins'   => $this->repo->count_table('admins'),
            'teachers' => $this->repo->count_table('teachers'),
            'students' => $this->repo->count_table('students'),
            'parents'  => $this->repo->count_table('parents'),
            'classes'  => $this->repo->count_table('classes'),
            'courses'  => $this->repo->count_table('courses'),
        ];

        $admins_list   = $this->repo->list_admins_repo(25);
        $teachers_list = $this->repo->list_teachers_repo(25);
        $students_list = $this->repo->list_students_repo(25);
        $parents_list  = $this->repo->list_parents_repo(25);

        $teachers_basic_list          = $this->repo->list_teachers_basic_repo();
        $targets_list                 = $this->repo->list_targets_repo();
        $announcement_categories_list = $this->repo->list_announcement_categories_repo();
        
        $announcements_list           = $this->repo->list_announcements_repo(25);

        $courses_for_class = $selected_class_id
            ? $this->repo->course_details_per_class_repo($selected_class_id)
            : [];

        $schedule_viewmodel = $selected_class_id
            ? $this->build_schedule_viewmodel_service($selected_class_id)
            : $this->empty_schedule_viewmodel();

        return [
            'counts' => $dashboard_counts,

            'lists' => [
                'admins'   => $admins_list,
                'teachers' => $teachers_list,
                'students' => $students_list,
                'parents'  => $parents_list,
            ],

            'classes'                 => $classes_list,
            'teachers_basic'          => $teachers_basic_list,
            'targets'                 => $targets_list,
            'announcement_categories' => $announcement_categories_list,
            'announcements'           => $announcements_list,

            'selected' => [
                'class_name' => $selected_class_name,
                'class_id'   => $selected_class_id,
            ],

            'courses_for_class' => $courses_for_class,
            'schedule'          => $schedule_viewmodel,
        ];
    }

    private function empty_schedule_viewmodel(): array
    {
        return [
            'days'       => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
            'timeLabels' => [],
            'timeMeta'   => [],
            'map'        => [],
        ];
    }

    // Schedule view model
    public function build_schedule_viewmodel_service(int $class_id): array
    {
        $day_rows  = $this->repo->list_times_repo(5);
        $days_list = [];

        foreach ($day_rows as $dr) {
            $name = trim((string)($dr['day_name'] ?? ''));
            if ($name !== '') {
                $days_list[] = $name;
            }
        }

        if (empty($days_list)) {
            $days_list = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
        }

        $time_rows   = $this->repo->list_times_repo();
        $time_labels = [];
        $time_meta   = [];

        foreach ($time_rows as $time_row) {
            $time_id    = (int)($time_row['time_id'] ?? 0);
            $start_time = trim((string)($time_row['start_time'] ?? ''));
            $end_time   = trim((string)($time_row['end_time'] ?? ''));

            if ($time_id <= 0) {
                continue;
            }

            $time_labels[$time_id] = $start_time . ' - ' . $end_time;
            $time_meta[$time_id] = [
                'start' => $start_time,
                'end'   => $end_time,
            ];
        }

        $schedule_rows = $this->repo->schedule_rows_by_class_id_repo($class_id);

        $schedule_map = [];
        foreach ($schedule_rows as $sr) {
            $time_id  = (int)($sr['time_id'] ?? 0);
            $day_name = trim((string)($sr['day_name'] ?? ''));

            if ($time_id <= 0 || $day_name === '') {
                continue;
            }

            $course_name      = trim((string)($sr['course_name'] ?? ''));
            $teacher_fullname = trim((string)($sr['teacher_fullname'] ?? ''));

            $cell_value = $course_name;
            if ($teacher_fullname !== '') {
                $cell_value .= ' — ' . $teacher_fullname;
            }

            $schedule_map[$time_id][$day_name] = $cell_value;
        }

        return [
            'days'       => $days_list,
            'timeLabels' => $time_labels,
            'timeMeta'   => $time_meta,
            'map'        => $schedule_map,
        ];
    }

    // Courses
    private function clean_course_payload(array $post_data): array
    {
        return [
            'course_code' => trim((string)($post_data['course_code'] ?? '')),
            'course_name' => trim((string)($post_data['course_name'] ?? '')),
            'coefficient' => (float)($post_data['coefficient'] ?? 1),
            'description' => trim((string)($post_data['description'] ?? '')),
            'class_id'    => (int)($post_data['class_id'] ?? 0),
            'teacher_id'  => (int)($post_data['teacher_id'] ?? 0),
        ];
    }

    private function validate_course_payload(array $payload): array
    {
        $errors = [];

        if ($payload['course_code'] === '') {
            $errors[] = 'Course code is required';
        }
        if ($payload['course_name'] === '') {
            $errors[] = 'Course name is required';
        }
        if ($payload['class_id'] <= 0) {
            $errors[] = 'Class is required';
        }
        if ($payload['teacher_id'] <= 0) {
            $errors[] = 'Teacher is required';
        }
        if ($payload['coefficient'] <= 0) {
            $errors[] = 'Coefficient must be > 0';
        }

        return $errors;
    }

    public function create_course_service(array $post_data): array
    {
        $payload = $this->clean_course_payload($post_data);
        $errors  = $this->validate_course_payload($payload);

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $ok = $this->repo->create_course_repo($payload);

        return [
            'success' => $ok,
            'errors'  => $ok ? [] : ['DB insert failed'],
        ];

    }

    public function update_course_service(int $course_id, array $post_data): array
    {
        if ($course_id <= 0) {
            return ['success' => false, 'errors' => ['Invalid course id']];
        }

        $payload = $this->clean_course_payload($post_data);
        $errors  = $this->validate_course_payload($payload);

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $ok = $this->repo->update_course_repo($course_id, $payload);

        return [
            'success' => $ok,
            'errors'  => $ok ? [] : ['DB update failed'],
        ];
    }

    public function delete_course_service(int $course_id): array
    {
        if ($course_id <= 0) {
            return ['success' => false, 'errors' => ['Invalid course id']];
        }

        $ok = $this->repo->delete_course_repo($course_id);

        return [
            'success' => $ok,
            'errors'  => $ok ? [] : ['DB delete failed'],
        ];
    }

    // Schedule
    public function upsert_schedule_cell_service(int $class_id, int $time_id, int $day_id, int $course_id): array
    {
        if ($class_id <= 0 || $time_id <= 0 || $day_id <= 0 || $course_id <= 0) {
            return ['success' => false, 'errors' => ['Invalid schedule parameters']];
        }

        $ok = $this->repo->upsert_schedule_cell_repo($class_id, $time_id, $day_id, $course_id);

        return [
            'success' => $ok,
            'errors'  => $ok ? [] : ['DB schedule upsert failed'],
        ];
    }

    public function delete_schedule_cell_service(int $class_id, int $time_id, int $day_id): array
    {
        if ($class_id <= 0 || $time_id <= 0 || $day_id <= 0) {
            return ['success' => false, 'errors' => ['Invalid schedule parameters']];
        }

        $ok = $this->repo->delete_schedule_cell_repo($class_id, $time_id, $day_id);

        return [
            'success' => $ok,
            'errors'  => $ok ? [] : ['DB schedule delete failed'],
        ];
    }

    // Students
    public function create_student_service(array $post_data): array
    {
        $payload = $this->clean_student_payload($post_data);
        $errors  = $this->validate_student_payload($payload);

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $ok = $this->repo->create_student_repo($payload);

        return [
            'success' => $ok,
            'errors'  => $ok ? [] : ['DB insert failed'],
        ];
    }

    public function update_student_service(int $student_id, array $post_data): array
    {
        if ($student_id <= 0) {
            return ['success' => false, 'errors' => ['Invalid student id']];
        }

        $payload = $this->clean_student_payload($post_data);
        $errors  = $this->validate_student_payload($payload);

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $ok = $this->repo->update_student_repo($student_id, $payload);

        return [
            'success' => $ok,
            'errors'  => $ok ? [] : ['DB update failed'],
        ];
    }

    public function delete_student_service(int $student_id): array
    {
        if ($student_id <= 0) {
            return ['success' => false, 'errors' => ['Invalid student id']];
        }

        $ok = $this->repo->delete_student_repo($student_id);

        return [
            'success' => $ok,
            'errors'  => $ok ? [] : ['DB delete failed'],
        ];
    }

    private function clean_student_payload(array $post_data): array
    {
        return [
            'first_name' => trim((string)($post_data['first_name'] ?? '')),
            'last_name'  => trim((string)($post_data['last_name'] ?? '')),
            'email'      => trim((string)($post_data['email'] ?? '')),
            'phone'      => trim((string)($post_data['phone'] ?? '')),
            'class_id'   => (int)($post_data['class_id'] ?? 0),
        ];
    }

    private function validate_student_payload(array $payload): array
    {
        $errors = [];

        if ($payload['first_name'] === '') {
            $errors[] = 'First name is required';
        }
        if ($payload['last_name'] === '') {
            $errors[] = 'Last name is required';
        }
        if ($payload['class_id'] <= 0) {
            $errors[] = 'Class is required';
        }

        return $errors;
    }

    // Announcements
    public function create_announcement_service(array $post_data, array $file_data): array
    {
        $payload = $this->clean_announcement_payload($post_data);
        $errors  = $this->validate_announcement_payload($payload, $file_data);
    
        if (($payload['sender_user_id'] ?? 0) <= 0) {
            $errors[] = 'Session user_id is missing or invalid';
        }
    
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
    
        try {
            $this->repo->begin_transaction_repo();
    
            $announcement_id = $this->repo->create_announcement_repo($payload);

            if ($announcement_id === false) {
                $this->repo->rollback_transaction_repo();
            
                return [
                    'success' => false,
                    'errors'  => ['Unable to create the announcement. Please check the announcement data or database insert query.'],
                ];
            }
            if (!empty($file_data['announcement_file']['name'])) {
                $file_result = $this->save_announcement_file_service(
                    $announcement_id,
                    $file_data['announcement_file']
                );

                if (($file_result['success'] ?? false) !== true) {
                    $this->repo->rollback_transaction_repo();
                    return [
                        'success' => false,
                        'errors'  => (array)($file_result['errors'] ?? ['Failed to save file']),
                    ];
                }
            }

            $target_id = $this->repo->create_announcement_target_repo([
                'announcement_id' => $announcement_id,
                'target_type_id'  => $payload['target_type'],
                'scope_mode'      => $payload['scope_mode'],
            ]);

            if ($target_id === false) {
                $this->repo->rollback_transaction_repo();
                return ['success' => false, 'errors' => ['Failed to save target rule']];
            }

            if ($payload['scope_mode'] === 'selected') {
                foreach ($payload['target_items'] as $item_value_id) {
                    $ok = $this->repo->create_announcement_target_item_repo([
                        'announcement_target_id' => $target_id,
                        'item_type'              => $this->resolve_item_type_service($payload['target_type']),
                        'item_value_id'          => (int)$item_value_id,
                    ]);

                    if (!$ok) {
                        $this->repo->rollback_transaction_repo();
                        return ['success' => false, 'errors' => ['Failed to save target items']];
                    }
                }
            }

            $recipient_result = $this->generate_announcement_recipients_service($announcement_id, $payload);

            if (($recipient_result['success'] ?? false) !== true) {
                $this->repo->rollback_transaction_repo();
                return [
                    'success' => false,
                    'errors'  => (array)($recipient_result['errors'] ?? ['Failed to generate recipients']),
                ];
            }

            $this->repo->commit_transaction_repo();

            return ['success' => true, 'errors' => []];
        } catch (\Throwable $e) {
            $this->repo->rollback_transaction_repo();

            return ['success' => false, 'errors' => ['Unexpected system error']];
        }
    }

    private function clean_announcement_payload(array $post_data): array
    {
        return [
            'title'          => trim((string)($post_data['announcement_title'] ?? '')),
            'content'        => trim((string)($post_data['announcement_content'] ?? '')),
            'category_id'    => (int)($post_data['announcement_category'] ?? 0),
            'target_type'    => (int)($post_data['target_type'] ?? 0),
            'scope_mode'     => trim((string)($post_data['scope_mode'] ?? 'selected')),
            'target_items'   => array_map('intval', (array)($post_data['target_items'] ?? [])),
            'sender_user_id' => (int)($_SESSION['user_id'] ?? 0),
            'publish_at'     => trim((string)($post_data['publish_at'] ?? '')),
            'expire_at'      => trim((string)($post_data['expire_at'] ?? '')),
            'created_at'     => date('Y-m-d H:i:s'),
        ];
    }

    private function validate_announcement_payload(array $payload, array $file_data): array
{
    $errors = [];

    if ($payload['title'] === '') {
        $errors['announcement_title'] = 'Please enter a title.';
    }

    if ($payload['content'] === '') {
        $errors['announcement_content'] = 'Please enter the announcement content.';
    }

    if ($payload['category_id'] <= 0) {
        $errors['announcement_category'] = 'Please choose a category.';
    }

    $allowed_targets = [1, 3, 4];
    if (!in_array($payload['target_type'], $allowed_targets, true)) {
        $errors['target_type'] = 'Please choose a valid target.';
    }

    $allowed_scope_modes = ['all', 'selected'];
    if (!in_array($payload['scope_mode'], $allowed_scope_modes, true)) {
        $errors['scope_mode'] = 'Invalid scope mode.';
    }

    if ($payload['publish_at'] === '') {
        $errors['publish_at'] = 'Please choose a publish date.';
    }

    if ($payload['expire_at'] !== '' && $payload['publish_at'] !== '') {
        if (strtotime($payload['expire_at']) < strtotime($payload['publish_at'])) {
            $errors['expire_at'] = 'Expire date must be after publish date.';
        }
    }

    if (!empty($file_data['announcement_file']['name'])) {
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        $file_name = (string)($file_data['announcement_file']['name'] ?? '');
        $extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $file_size = (int)($file_data['announcement_file']['size'] ?? 0);

        if (!in_array($extension, $allowed_extensions, true)) {
            $errors['announcement_file'] = 'Attachment must be JPG, PNG, WEBP, or PDF.';
        }

        if ($file_size > 3 * 1024 * 1024) {
            $errors['announcement_file'] = 'Attachment must be less than 3MB.';
        }
    }

    return $errors;
}
    private function resolve_item_type_service(int $target_type): string
    {
        return match ($target_type) {
            1 => 'class',
            3 => 'user',
            4 => 'group',
            default => ''
        };
    }

    private function save_announcement_file_service(int $announcement_id, array $file): array
    {
        if (empty($file['tmp_name'])) {
            return ['success' => true, 'errors' => []];
        }

        $original_name = (string)($file['name'] ?? '');
        $extension     = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
        $safe_name     = 'announcement_' . $announcement_id . '_' . time() . '.' . $extension;

        $upload_dir  = __DIR__ . '/../../public/uploads/announcements/';
        $public_path = 'uploads/announcements/' . $safe_name;

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $destination = $upload_dir . $safe_name;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            return ['success' => false, 'errors' => ['Failed to move uploaded file']];
        }

        $ok = $this->repo->create_announcement_file_repo([
            'announcement_id' => $announcement_id,
            'file_name'       => $safe_name,
            'file_path'       => $public_path,
            'file_type'       => (string)($file['type'] ?? ''),
        ]);

        if (!$ok) {
            return ['success' => false, 'errors' => ['Failed to save file metadata']];
        }

        return ['success' => true, 'errors' => []];
    }

    private function generate_announcement_recipients_service(int $announcement_id, array $payload): array
    {
        $target_type  = (int)$payload['target_type'];
        $scope_mode   = (string)$payload['scope_mode'];
        $target_items = (array)$payload['target_items'];

        // By Class
        if ($target_type === 1) {
            $class_ids = $scope_mode === 'all'
                ? $this->repo->list_all_class_ids_repo()
                : $target_items;

            $student_ids = $this->repo->student_ids_by_class_ids_repo($class_ids);

            foreach ($student_ids as $student_id) {
                $ok = $this->repo->create_announcement_recipient_repo([
                    'announcement_id'   => $announcement_id,
                    'recipient_type'    => 'student',
                    'recipient_user_id' => (int)$student_id,
                ]);

                if (!$ok) {
                    return ['success' => false, 'errors' => ['Failed to save student recipients']];
                }
            }

            return ['success' => true, 'errors' => []];
        }

        // By Specific User
        if ($target_type === 3) {
            foreach ($target_items as $user_id) {
                $ok = $this->repo->create_announcement_recipient_repo([
                    'announcement_id'   => $announcement_id,
                    'recipient_type'    => 'user',
                    'recipient_user_id' => (int)$user_id,
                ]);

                if (!$ok) {
                    return ['success' => false, 'errors' => ['Failed to save specific user recipients']];
                }
            }

            return ['success' => true, 'errors' => []];
        }

        // By Group
        if ($target_type === 4) {
            $group_ids = $scope_mode === 'all'
                ? [1, 2, 3, 4, 5]
                : $target_items;

            foreach ($group_ids as $group_id) {
                $group_recipients = $this->repo->recipient_rows_by_group_id_repo((int)$group_id);

                foreach ($group_recipients as $row) {
                    $ok = $this->repo->create_announcement_recipient_repo([
                        'announcement_id'   => $announcement_id,
                        'recipient_type'    => (string)($row['recipient_type'] ?? ''),
                        'recipient_user_id' => (int)($row['recipient_user_id'] ?? 0),
                    ]);

                    if (!$ok) {
                        return ['success' => false, 'errors' => ['Failed to save group recipients']];
                    }
                }
            }

            return ['success' => true, 'errors' => []];
        }

        return ['success' => false, 'errors' => ['Unsupported target type']];
    }
}