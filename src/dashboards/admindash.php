<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../Controller/AdmindashController.php';
require_once __DIR__ . '/../Core/partials/header.php';

use Controller\AdmindashController;

if (!function_exists('h')) {
    function h(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}

$admindash_controller = new AdmindashController();

$flash_message       = $admindash_controller->handle_post_actions_controller();
$dashboard_viewmodel = $admindash_controller->dashboard_viewmodel_controller();

$dashboard_counts    = (array)($dashboard_viewmodel['counts'] ?? []);
$dashboard_lists     = (array)($dashboard_viewmodel['lists'] ?? []);
$classes_list        = (array)($dashboard_viewmodel['classes'] ?? []);
$gender_list         = (array)($dashboard_viewmodel['gender_list'] ?? []);
$teachers_list       = (array)($dashboard_viewmodel['teachers_basic'] ?? []);
$selected_data       = (array)($dashboard_viewmodel['selected'] ?? ['class_name' => '', 'class_id' => null]);

$courses_by_class    = (array)($dashboard_viewmodel['courses_by_class'] ?? []);
$students_by_class   = (array)($dashboard_viewmodel['students_by_class'] ?? []);
$schedules_by_class  = (array)($dashboard_viewmodel['schedules_by_class'] ?? []);

$courses_for_class   = (array)($dashboard_viewmodel['courses_for_class'] ?? []);
$schedule_viewmodel  = (array)($dashboard_viewmodel['schedule'] ?? ['days'=>[], 'timeLabels'=>[], 'timeMeta'=>[], 'map'=>[]]);

$days_list           = (array)($schedule_viewmodel['days'] ?? []);
$time_labels         = (array)($schedule_viewmodel['timeLabels'] ?? []);
$time_meta           = (array)($schedule_viewmodel['timeMeta'] ?? []);
$schedule_map        = (array)($schedule_viewmodel['map'] ?? []);

$target_rows = (array)($dashboard_viewmodel['targets'] ?? []);
$announcement_category_rows = (array)($dashboard_viewmodel['announcement_categories'] ?? []);
$announcement_rows = (array)($dashboard_viewmodel['announcements'] ?? []);

// Cards
$cards = [
    ['key' => 'teachers', 'title' => 'Teachers',   'img' => '../images/dashboardImage/teachers.png'],
    ['key' => 'admins',   'title' => 'S. Members', 'img' => '../images/dashboardImage/staff.png'],
    ['key' => 'students', 'title' => 'Students',   'img' => '../images/dashboardImage/students.png'],
    ['key' => 'parents',  'title' => 'Parents',    'img' => '../images/dashboardImage/family.png'],
];

$success_message = '';
if (($flash_message['success'] ?? false) === true && (string)($flash_message['message'] ?? '') !== '') {
    $success_message = (string)$flash_message['message'];
}

function class_info_container(
    array $selected_data,
    array $courses_for_class,
    array $time_labels,
    array $days_list,
    array $schedule_map,
    array $time_meta,
    array $dashboard_lists,
    int $outer_tab,
    bool $is_active
): void {
    $classId   = (int)($selected_data['class_id'] ?? 0);
    $className = (string)($selected_data['class_name'] ?? '');
    $students_rows = (array)($dashboard_lists['students'] ?? []);

    $outerActiveClass = $is_active ? 'classesContentContainerActive' : '';
    ?>
    <div class="classes-content-container <?= h($outerActiveClass) ?>"
         data-tab="<?= (int)$outer_tab ?>"
         data-class-id="<?= (int)$classId ?>">

      <div class="classes-buttons-info-container">
        <button class="class-button-tab-info button is-active" data-tab="1" type="button">Basic Info</button>
        <button class="class-button-tab-info button" data-tab="2" type="button">Courses</button>
        <button class="class-button-tab-info button" data-tab="3" type="button">Schedule</button>
        <button class="class-button-tab-info button" data-tab="4" type="button">Students</button>
      </div>

      <!-- Basic Info -->
      <div class="classes-content-info-container classInfoActiveContent" data-tab="1">
        <div class="basic-info-container">
          <div class="basic-info">
            <span><?= h($className) ?></span>
            <h2>Academic Year: 2025-2026</h2>
          </div>
        </div>
      </div>

      <!-- Courses -->
      <div class="classes-content-info-container" data-tab="2">
        <button class="new-course button js-new-course" type="button" data-class-id="<?= (int)$classId ?>">
          Add a New Course <i class="fa-solid fa-plus cross"></i>
        </button>

        <div class="courses-container">
          <table class="courses-table">
            <thead>
              <tr>
                <th>Course Code</th>
                <th>Course Name</th>
                <th>Teacher</th>
                <th>Coefficient</th>
                <th>Description</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($courses_for_class)): ?>
                <tr><td colspan="6">No courses for this class yet.</td></tr>
              <?php else: ?>
                <?php foreach ($courses_for_class as $row): ?>
                  <tr>
                    <td><?= h((string)($row['course_code'] ?? '')) ?></td>
                    <td><?= h((string)($row['course_name'] ?? '')) ?></td>
                    <td><?= h((string)($row['teacher_fullname'] ?? '')) ?></td>
                    <td><?= h((string)($row['coefficient'] ?? '')) ?></td>
                    <td><?= h((string)($row['description'] ?? '')) ?></td>
                    <td>
                      <div class="button-container">
                        <button class="edit edit-course-btn" type="button"
                          data-course-id="<?= (int)($row['course_id'] ?? 0) ?>"
                          data-course-name="<?= h((string)($row['course_name'] ?? '')) ?>"
                          data-course-coef="<?= h((string)($row['coefficient'] ?? '')) ?>"
                          data-course-desc="<?= h((string)($row['description'] ?? '')) ?>"
                          data-class-id="<?= (int)($row['class_id'] ?? 0) ?>"
                          data-teacher-id="<?= (int)($row['teacher_id'] ?? 0) ?>">
                          <i class="fa-solid fa-pen"></i>
                        </button>

                        <button class="delete delete-course-btn" type="button"
                          data-course-id="<?= (int)($row['course_id'] ?? 0) ?>"
                          data-course-name="<?= h((string)($row['course_name'] ?? '')) ?>">
                          <i class="fa-solid fa-trash"></i>
                        </button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Schedule -->
      <div class="classes-content-info-container schedule-container" data-tab="3">
        <?php if (empty($time_labels) || empty($days_list)): ?>
          <p>No schedule data yet.</p>
        <?php else: ?>
          <table class="courses-table">
            <thead>
              <tr>
                <th>Time</th>
                <?php foreach ($days_list as $day_name): ?>
                  <th><?= h((string)$day_name) ?></th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($time_labels as $time_id => $label): ?>
                <?php
                  $start_time = (string)($time_meta[$time_id]['start'] ?? '');
                  $end_time   = (string)($time_meta[$time_id]['end'] ?? '');
                ?>
                <tr>
                  <td><?= h((string)$label) ?></td>
                  <?php foreach ($days_list as $day_name): ?>
                    <?php
                      $value = (string)($schedule_map[$time_id][$day_name] ?? '');
                      $cell_class = '';

                      if ($value === '') {
                        if ($start_time === '08:00' && $end_time === '10:00') {
                          $value = 'Flag / Exercises';
                          $cell_class = 'schedule-flag';
                        } elseif ($start_time === '12:00' && $end_time === '13:00') {
                          $value = 'Break';
                          $cell_class = 'schedule-break';
                        } elseif ($start_time === '15:00' && $end_time === '15:30') {
                          $value = 'Break';
                          $cell_class = 'schedule-break';
                        }
                      }
                    ?>
                    <td class="<?= h($cell_class) ?>"><?= h($value === '' ? '—' : $value) ?></td>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>

      <!-- Students -->
      <div class="classes-content-info-container" data-tab="4">
        <button class="new-course button js-new-student" type="button" data-class-id="<?= (int)$classId ?>">
          Add a New Student <i class="fa-solid fa-plus cross"></i>
        </button>

        <div class="student-container">
          <table class="courses-table students-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>First Name</th>
                <th>Last Name</th>
                <th>Class ID</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($students_rows)): ?>
                <tr><td colspan="7">No students registered yet for this class.</td></tr>
              <?php else: ?>
                <?php foreach ($students_rows as $row): ?>
                  <tr>
                    <td><?= (int)($row['student_id'] ?? 0) ?></td>
                    <td><?= h((string)($row['first_name'] ?? '')) ?></td>
                    <td><?= h((string)($row['last_name'] ?? '')) ?></td>
                    <td><?= (int)($row['class_id'] ?? 0) ?></td>
                    <td><?= h((string)($row['email'] ?? '')) ?></td>
                    <td><?= h((string)($row['phone'] ?? '')) ?></td>
                    <td>
                      <div class="button-container">
                        <button class="edit edit-student-btn" type="button"
                          data-student-id="<?= (int)($row['student_id'] ?? 0) ?>"
                          data-student-fname="<?= h((string)($row['first_name'] ?? '')) ?>"
                          data-student-lname="<?= h((string)($row['last_name'] ?? '')) ?>"
                          data-student-email="<?= h((string)($row['email'] ?? '')) ?>"
                          data-student-phone="<?= h((string)($row['phone'] ?? '')) ?>"
                          data-student-class-id="<?= (int)($row['class_id'] ?? 0) ?>">
                          <i class="fa-solid fa-pen"></i>
                        </button>

                        <button class="delete delete-student-btn" type="button"
                          data-student-id="<?= (int)($row['student_id'] ?? 0) ?>"
                          data-student-name="<?= h((string)(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))) ?>">
                          <i class="fa-solid fa-trash"></i>
                        </button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
    <?php
}
?>

<?php if ($success_message !== ''): ?>
  <div class="success-toast">
    <?= h($success_message) ?>
  </div>
<?php endif; ?>

<?php if (!empty($flash_message['errors'] ?? [])): ?>
  <div class="flash-error">
    <strong>Errors:</strong>
    <ul>
      <?php foreach (($flash_message['errors'] ?? []) as $error_item): ?>
        <li><?= h((string)$error_item) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<section class="dashboard-container">
  <aside id="sidebar">
    <div class="dashboard-logo-container">
      <a href="index.html"><img src="images/logowhite.png" alt=""></a>
    </div>

    <button class="dashboard-tab-button" data-tab="1">Overview/Analytics</button>
    <button class="dashboard-tab-button" data-tab="2">User Management</button>
    <button class="dashboard-tab-button" data-tab="3">Classes & Courses</button>
    <button class="dashboard-tab-button" data-tab="4">Documents & Admissions</button>
    <button class="dashboard-tab-button" data-tab="5">Announcements / Notifications</button>
    <button class="dashboard-tab-button" data-tab="6">System Settings</button>
  </aside>

  <main id="main-content">
    <div class="dashboards-header-outer-container">
      <div class="dashboards-header">
        <div class="dashboards-header-left">
          <h1>Welcome to STI</h1>
        </div>

        <div class="dashboard-middle-header">
          <form action="" class="search-form">
            <input type="search" placeholder="Search students, teachers, classes...">
            <button type="submit"><i class="fa-brands fa-searchengin"></i></button>
          </form>
        </div>

        <div class="dashboards-header-right">
          <span>Academic Year: 2025-2026</span>
          <div class="dashboard-icons-container">
            <i class="fa-solid fa-user"></i>
            <i class="fa-solid fa-bell"></i>
            <i class="fa-solid fa-gear"></i>
            <i class="fa-solid fa-question"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 1 -->
    <div class="dashboard-tabs-content dashboards-content-active" data-tab="1">
      <div class="dashboard-card-outer-container">
        <div class="dashboard-card-container">
          <?php foreach ($cards as $card_item): ?>
            <div class="card-child">
              <div class="card-child-left">
                <img src="<?= h($card_item['img']) ?>" alt="">
              </div>
              <div class="card-child-right">
                <span><?= (int)($dashboard_counts[$card_item['key']] ?? 0) ?></span>
                <h2><?= h($card_item['title']) ?></h2>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="socratetech-statistic">
        <div class="socratetech-statistic-left">
          <h1>Attendance Rate</h1>
          <div id="chart"></div>
        </div>
        <div class="socratetech-statistic-right">
          <h1>Performance Statistics</h1>
          <div id="performanceChart"></div>
        </div>
      </div>
    </div>

    <!-- TAB 2 -->
    <div class="dashboard-tabs-content" data-tab="2">
      <div class="user-management-tab-container">

        <div class="user-management-button-container">
          <button class="user-management-tab-button" data-tab="1">Admins</button>
          <button class="user-management-tab-button" data-tab="2">Teachers</button>
          <button class="user-management-tab-button" data-tab="3">Students</button>
          <button class="user-management-tab-button" data-tab="4">Parents</button>
        </div>

        <?php
          $admin_rows   = (array)($dashboard_lists['admins'] ?? []);
          $teacher_rows = (array)($dashboard_lists['teachers'] ?? []);
          $student_rows = (array)($dashboard_lists['students'] ?? []);
          $parent_rows  = (array)($dashboard_lists['parents'] ?? []);
        ?>

        <div class="user-management-content-container userManagementActiveContentContainer" data-tab="1">
          <div class="admin-table-container">
            <table class="table-container">
              <thead>
                <tr>
                  <th>Admin ID</th>
                  <th>Username</th>
                  <th>Email</th>
                  <th>Created</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($admin_rows)): ?>
                  <?php foreach ($admin_rows as $row): ?>
                    <tr>
                      <td><?= (int)($row['admin_id'] ?? 0) ?></td>
                      <td><?= h((string)($row['username'] ?? '')) ?></td>
                      <td><?= h((string)($row['email'] ?? '')) ?></td>
                      <td><?= h((string)($row['created_at'] ?? '')) ?></td>
                      <td>
                        <div class="button-container">
                          <button class="edit edit-user-btn"
                            data-user-type="admins"
                            data-user-id="<?= (int)($row['admin_id'] ?? 0) ?>"
                            data-user-email="<?= h((string)($row['email'] ?? '')) ?>">
                            <i class="fa-solid fa-pen"></i>
                          </button>
                          <button class="delete delete-user-btn"
                            data-user-type="admins"
                            data-user-id="<?= (int)($row['admin_id'] ?? 0) ?>">
                            <i class="fa-solid fa-trash"></i>
                          </button>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr><td colspan="5">No data available</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="user-management-content-container" data-tab="2">
          <div class="admin-table-container">
            <table class="table-container">
              <thead>
                <tr>
                  <th>Teacher ID</th>
                  <th>Last Name</th>
                  <th>First Name</th>
                  <th>Email</th>
                  <th>Phone</th>
                  <th>Created</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($teacher_rows)): ?>
                  <?php foreach ($teacher_rows as $row): ?>
                    <tr>
                      <td><?= (int)($row['teacher_id'] ?? 0) ?></td>
                      <td><?= h((string)($row['last_name'] ?? '')) ?></td>
                      <td><?= h((string)($row['first_name'] ?? '')) ?></td>
                      <td><?= h((string)($row['email'] ?? '')) ?></td>
                      <td><?= h((string)($row['phone'] ?? '')) ?></td>
                      <td><?= h((string)($row['created_at'] ?? '')) ?></td>
                      <td>
                        <div class="button-container">
                          <button class="edit edit-user-btn"
                            data-user-type="teachers"
                            data-user-id="<?= (int)($row['teacher_id'] ?? 0) ?>"
                            data-user-email="<?= h((string)($row['email'] ?? '')) ?>">
                            <i class="fa-solid fa-pen"></i>
                          </button>
                          <button class="delete delete-user-btn"
                            data-user-type="teachers"
                            data-user-id="<?= (int)($row['teacher_id'] ?? 0) ?>">
                            <i class="fa-solid fa-trash"></i>
                          </button>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr><td colspan="7">No data available</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="user-management-content-container" data-tab="3">
          <div class="admin-table-container">
            <table class="table-container">
              <thead>
                <tr>
                  <th>Student ID</th>
                  <th>First Name</th>
                  <th>Last Name</th>
                  <th>Class ID</th>
                  <th>Email</th>
                  <th>Phone</th>
                  <th>Created</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($student_rows)): ?>
                  <?php foreach ($student_rows as $row): ?>
                    <tr>
                      <td><?= (int)($row['student_id'] ?? 0) ?></td>
                      <td><?= h((string)($row['first_name'] ?? '')) ?></td>
                      <td><?= h((string)($row['last_name'] ?? '')) ?></td>
                      <td><?= (int)($row['class_id'] ?? 0) ?></td>
                      <td><?= h((string)($row['email'] ?? '')) ?></td>
                      <td><?= h((string)($row['phone'] ?? '')) ?></td>
                      <td><?= h((string)($row['created_at'] ?? '')) ?></td>
                      <td>
                        <div class="button-container">
                          <button class="edit edit-student-btn"
                            data-student-id="<?= (int)($row['student_id'] ?? 0) ?>"
                            data-student-fname="<?= h((string)($row['first_name'] ?? '')) ?>"
                            data-student-lname="<?= h((string)($row['last_name'] ?? '')) ?>"
                            data-student-email="<?= h((string)($row['email'] ?? '')) ?>"
                            data-student-phone="<?= h((string)($row['phone'] ?? '')) ?>"
                            data-student-class-id="<?= (int)($row['class_id'] ?? 0) ?>">
                            <i class="fa-solid fa-pen"></i>
                          </button>
                          <button class="delete delete-student-btn"
                            data-student-id="<?= (int)($row['student_id'] ?? 0) ?>"
                            data-student-name="<?= h((string)(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))) ?>">
                            <i class="fa-solid fa-trash"></i>
                          </button>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr><td colspan="8">No data available</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="user-management-content-container" data-tab="4">
          <div class="admin-table-container">
            <table class="table-container">
              <thead>
                <tr>
                  <th>Parent ID</th>
                  <th>First Name</th>
                  <th>Last Name</th>
                  <th>Email</th>
                  <th>Phone</th>
                  <th>Created</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($parent_rows)): ?>
                  <?php foreach ($parent_rows as $row): ?>
                    <tr>
                      <td><?= (int)($row['parent_id'] ?? 0) ?></td>
                      <td><?= h((string)($row['first_name'] ?? '')) ?></td>
                      <td><?= h((string)($row['last_name'] ?? '')) ?></td>
                      <td><?= h((string)($row['email'] ?? '')) ?></td>
                      <td><?= h((string)($row['phone'] ?? '')) ?></td>
                      <td><?= h((string)($row['created_at'] ?? '')) ?></td>
                      <td>
                        <div class="button-container">
                          <button class="edit edit-user-btn"
                            data-user-type="parents"
                            data-user-id="<?= (int)($row['parent_id'] ?? 0) ?>"
                            data-user-email="<?= h((string)($row['email'] ?? '')) ?>">
                            <i class="fa-solid fa-pen"></i>
                          </button>
                          <button class="delete delete-user-btn"
                            data-user-type="parents"
                            data-user-id="<?= (int)($row['parent_id'] ?? 0) ?>">
                            <i class="fa-solid fa-trash"></i>
                          </button>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr><td colspan="7">No data available</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>

    <div class="dashboard-tabs-content" data-tab="3">
      <div class="classes-main-container">

        <div class="classes-buttons-tab-container">
          <?php foreach ($classes_list as $i => $c): ?>
            <button class="class-button-tab button <?= $i === 0 ? 'is-active' : '' ?>"
                    data-tab="<?= (int)($i + 1) ?>"
                    type="button">
              <?= h((string)($c['class_name'] ?? 'Class')) ?>
            </button>
          <?php endforeach; ?>
        </div>

        <?php foreach ($classes_list as $i => $classRow): ?>
          <?php
            $classId = (int)($classRow['class_id'] ?? 0);

            $courses_for_this_class = !empty($courses_by_class)
              ? (array)($courses_by_class[$classId] ?? [])
              : (array)$courses_for_class;

            if (!empty($students_by_class)) {
                $students_for_this_class = (array)($students_by_class[$classId] ?? []);
            } else {
                $all_students = (array)($dashboard_lists['students'] ?? []);
                $students_for_this_class = array_values(array_filter($all_students, function ($r) use ($classId) {
                    return (int)($r['class_id'] ?? 0) === $classId;
                }));
            }
            $lists_for_this_class = ['students' => $students_for_this_class];

            $schedule_vm = !empty($schedules_by_class)
              ? (array)($schedules_by_class[$classId] ?? ['days'=>[], 'timeLabels'=>[], 'timeMeta'=>[], 'map'=>[]])
              : (array)$schedule_viewmodel;

            $days_list_this    = (array)($schedule_vm['days'] ?? []);
            $time_labels_this  = (array)($schedule_vm['timeLabels'] ?? []);
            $time_meta_this    = (array)($schedule_vm['timeMeta'] ?? []);
            $schedule_map_this = (array)($schedule_vm['map'] ?? []);

            $outer_tab = (int)($i + 1);
            $is_active = ($i === 0);
          ?>

          <?php
            class_info_container(
              (array)$classRow,
              $courses_for_this_class,
              $time_labels_this,
              $days_list_this,
              $schedule_map_this,
              $time_meta_this,
              $lists_for_this_class,
              $outer_tab,
              $is_active
            );
          ?>
        <?php endforeach; ?>

      </div>
    </div>

    <div class="dashboard-tabs-content" data-tab="4">Documents & Admissions…</div>
       <!-------Announcement System------->
       <div class="dashboard-tabs-content dashboard-content-outer-container" data-tab="5">
       <div class="announcement-system">
  <div class="announcement-tab-button-container classes-buttons-info-container">
    <button class="announcement-tab-button button is-active" data-tab="1" type="button">New Announcement</button>
    <button class="announcement-tab-button button" data-tab="2" type="button">Past Announcement</button>
  </div>

  <div class="announcement-tab-content announcement-tab-content-active" data-tab="1">
  <section class="announcement-form-wrapper">
    <form action="" method="POST" enctype="multipart/form-data" class="announcement-form-container">

      <input type="hidden" name="action" value="create_announcement">
      <input type="hidden" name="scope_mode" value="selected">

      <section class="announcement-left-part">
        <input type="text" name="announcement_title" placeholder="Announcement Title">

        <div class="announcement-select-container">
          <select name="target_type">
            <option value="">Select Target</option>
            <?php foreach ($target_rows as $row): ?>
              <option value="<?= (int)($row['target_id'] ?? 0) ?>">
                <?= h((string)($row['target_content'] ?? '')) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <select name="announcement_category">
            <option value="">Announcement Category</option>
            <?php foreach ($announcement_category_rows as $row): ?>
              <option value="<?= (int)($row['announcement_category_id'] ?? 0) ?>">
                <?= h((string)($row['announcement_category'] ?? '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="publish-wrapper">
        <label for="">Publish At</label>
        <input type="datetime-local" name="publish_at">
        </div>
        <div class="expire-wrapper">
        <label for="">Expire At</label>
        <input type="datetime-local" name="expire_at">
        </div>
         
        <div class="announcement-target-items"></div>
      </section>

      <section class="announcement-right-part">
        <textarea name="announcement_content" class="announcement-content" placeholder="Write the Announcement"></textarea>
        <input type="file" name="announcement_file">
        <button type="submit" name="announcement_button" class="button announcement_button">Publish</button>
      </section>

    </form>
  </section>
</div>

  <div class="announcement-tab-content" data-tab="2">
  <div class="admin-table-container">
            <table class="table-container">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Title</th>
                  <th>Content</th>
                  <th>Sender</th>
                  <th>Publish at</th>
                  <th>Expire at</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
  <?php if (!empty($announcement_rows)): ?>
    <?php foreach ($announcement_rows as $row): ?>
      <tr>
        <td><?= (int)($row['announcement_id'] ?? 0) ?></td>
        <td><?= h((string)($row['title'] ?? '')) ?></td>
        <td><?= h((string)($row['content'] ?? '')) ?></td>
        <td><?= h((string)($row['sender_email'] ?? '')) ?></td>
        <td><?= h((string)($row['publish_at'] ?? '')) ?></td>
        <td><?= h((string)($row['expire_at'] ?? '')) ?></td>
        <td>
          <div class="button-container">
            <button class="edit" type="button">
              <i class="fa-solid fa-pen"></i>
            </button>
            <button class="delete" type="button">
              <i class="fa-solid fa-trash"></i>
            </button>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
  <?php else: ?>
    <tr><td colspan="7">No announcements available</td></tr>
  <?php endif; ?>
</tbody>
            </table>
          </div>
  </div>
</div>
</div>
</div>
    <div class="dashboard-tabs-content" data-tab="6">System Settings…</div>

  </main>
</section>

<!-----The Modals---->
<section class="modal-container" id="editCourseModal">
    <div class="modal-form-container">
      <span class="close-x" id="closeEditCourseModal"><i class="fa-solid fa-xmark"></i></span>
      <div class="modal-title">
        <h2>Edit Course</h2>
      </div>

      <form action="" method="POST" id="editCourseForm">
        <div class="input-group">
          <input type="hidden" name="course_id" id="editCourseId">

          <select name="class_id" id="editClassId" required>
            <option value="">Select a class</option>
            <?php foreach ($classesList as $cls): ?>
              <option value="<?= (int)$cls['class_id']; ?>"><?= h($cls['class_name']); ?></option>
            <?php endforeach; ?>
          </select>

          <input
            type="text"
            name="course_name"
            id="editCourseName"
            placeholder="Course Name"
            required>

          <select name="teacher_id" id="editTeacherId" required>
            <option value="">Select a teacher</option>
            <?php foreach ($teachersList as $t): ?>
              <option value="<?= (int)$t['teacher_id']; ?>">
                <?= h($t['last_name'] . ' ' . $t['first_name']); ?>
              </option>
            <?php endforeach; ?>
          </select>

          <input
            type="number"
            name="coefficient"
            id="editCoefficient"
            placeholder="Coefficient"
            required>

          <textarea name="description" id="editDescription" placeholder="Course Description (optional)"></textarea>

          <button type="submit" name="edit_course" class="button">Save</button>
        </div>
      </form>
    </div>
  </section>

  <section class="modal-container" id="deleteCourseModal">
    <div class="modal-form-container">
      <span class="close-x" id="closeDeleteCourseModal"><i class="fa-solid fa-xmark"></i></span>
      <div class="modal-title">
        <h2>Delete Course</h2>
      </div>
      <p id="deleteCourseText">Are you sure you want to delete this course?</p>
      <form action="" method="POST">
        <input type="hidden" name="course_id" id="deleteCourseId">
        <button type="submit" name="delete_course" class="button">Yes, delete</button>
      </form>
    </div>
  </section>

  <section class="modal-container" id="addStudentModal">
    <div class="modal-form-container">
      <span class="close-x" id="closeAddStudentModal"><i class="fa-solid fa-xmark"></i></span>
      <div class="modal-title">
        <h2>Add a New Student</h2>
      </div>

      <form action="" method="POST">
        <div class="input-group">
          <input type="text" name="first_name" placeholder="First Name" required>
          <input type="text" name="last_name" placeholder="Last Name" required>

          <select name="class_id" id="addStudentClassId" required>
            <option value="">Select Class</option>
            <?php foreach ($classesList as $cls): ?>
              <option value="<?= (int)$cls['class_id']; ?>"><?= h($cls['class_name']); ?></option>
            <?php endforeach; ?>
          </select>

          <select name="gender_id" required>
            <option value="">Select Gender</option>
            <?php foreach ($genderList as $g): ?>
              <option value="<?= (int)$g['gender_id']; ?>"><?= h($g['gender_name']); ?></option>
            <?php endforeach; ?>
          </select>

          <input type="date" name="date_of_birth" placeholder="Date of Birth">
          <input type="text" name="phone" placeholder="Phone">
          <input type="email" name="email" placeholder="Email">
          <input type="text" name="place_of_birth" placeholder="Place of Birth">
          <input type="text" name="address" placeholder="Address">
          <input type="number" name="age" placeholder="Age">

          <button type="submit" name="add_student" class="button">Save</button>
        </div>
      </form>
    </div>
  </section>


  <section class="modal-container" id="editStudentModal">
    <div class="modal-form-container">
      <span class="close-x" id="closeEditStudentModal"><i class="fa-solid fa-xmark"></i></span>
      <div class="modal-title">
        <h2>Edit Student</h2>
      </div>

      <form action="" method="POST">
        <div class="input-group">
          <input type="hidden" name="student_id" id="editStudentId">

          <input type="text" name="first_name" id="editStudentFname" placeholder="First Name">
          <input type="text" name="last_name" id="editStudentLname" placeholder="Last Name">

          <select name="class_id" id="editStudentClassId" required>
            <option value="">Select Class</option>
            <?php foreach ($classesList as $cls): ?>
              <option value="<?= (int)$cls['class_id']; ?>"><?= h($cls['class_name']); ?></option>
            <?php endforeach; ?>
          </select>

          <select name="gender_id" id="editStudentGenderId" required>
            <option value="">Select Gender</option>
            <?php foreach ($genderList as $g): ?>
              <option value="<?= (int)$g['gender_id']; ?>"><?= h($g['gender_name']); ?></option>
            <?php endforeach; ?>
          </select>

          <input type="date" name="date_of_birth" id="editStudentDob" placeholder="Date of Birth">
          <input type="text" name="phone" id="editStudentPhone" placeholder="Phone">
          <input type="email" name="email" id="editStudentEmail" placeholder="Email">
          <input type="text" name="place_of_birth" id="editStudentPlace" placeholder="Place of Birth">
          <input type="text" name="address" id="editStudentAddress" placeholder="Address">
          <input type="number" name="age" id="editStudentAge" placeholder="Age">

          <button type="submit" name="edit_student" class="button">Save</button>
        </div>
      </form>
    </div>
  </section>


  <section class="modal-container" id="deleteStudentModal">
    <div class="modal-form-container">
      <span class="close-x" id="closeDeleteStudentModal"><i class="fa-solid fa-xmark"></i></span>
      <div class="modal-title">
        <h2>Delete Student</h2>
      </div>
      <p id="deleteStudentText">Are you sure you want to delete this student?</p>
      <form action="" method="POST" class="input-group">
        <input type="hidden" name="student_id" id="deleteStudentId">
        <button type="submit" name="delete_student" class="button">Yes, delete</button>
      </form>
    </div>
  </section>

  <section class="modal-container" id="editUserModal">
    <div class="modal-form-container">
      <span class="close-x" id="closeEditUserModal"><i class="fa-solid fa-xmark"></i></span>
      <div class="modal-title">
        <h2>Edit User</h2>
      </div>
      <form action="" method="POST">
        <div class="input-group">
          <input type="hidden" name="user_id" id="editUserId">
          <input type="hidden" name="user_type" id="editUserType">
          <input type="email" name="email" id="editUserEmail" placeholder="Email" required>
          <button type="submit" name="edit_user" class="button">Save</button>
        </div>
      </form>
    </div>
  </section>

  <section class="modal-container" id="deleteUserModal">
    <div class="modal-form-container">
      <span class="close-x" id="closeDeleteUserModal"><i class="fa-solid fa-xmark"></i></span>
      <div class="modal-title">
        <h2>Delete User</h2>
      </div>
      <p id="deleteUserText">Are you sure you want to delete this user?</p>
      <form action="" method="POST" class="input-group">
        <input type="hidden" name="user_id" id="deleteUserId">
        <input type="hidden" name="user_type" id="deleteUserType">
        <button type="submit" name="delete_user" class="button">Yes, delete</button>
      </form>
    </div>
  </section>

<script src="../js/script2.js"></script>
<script src="../js/script.js"></script>

<script>
  document.addEventListener("DOMContentLoaded", () => {
  const announcementSystem = document.querySelector(".announcement-system");

  if (!announcementSystem) return;

  const buttons = announcementSystem.querySelectorAll(".announcement-tab-button");
  const contents = announcementSystem.querySelectorAll(".announcement-tab-content");

  function activate(tab) {
    buttons.forEach(btn => btn.classList.remove("is-active"));
    contents.forEach(content => content.classList.remove("announcement-tab-content-active"));

    const activeButton = announcementSystem.querySelector(`.announcement-tab-button[data-tab="${tab}"]`);
    const activeContent = announcementSystem.querySelector(`.announcement-tab-content[data-tab="${tab}"]`);

    if (activeButton) activeButton.classList.add("is-active");
    if (activeContent) activeContent.classList.add("announcement-tab-content-active");
  }

  activate("1");

  buttons.forEach(btn => {
    btn.addEventListener("click", () => {
      activate(btn.dataset.tab);
    });
  });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>

<?php
$footer_path = __DIR__ . '/../Core/partials/footer.php';
?>

<script src="../../assets/js/script2.js"></script>
<script src="../../assets/js/script.js"></script>
