<?php
declare(strict_types=1);

namespace Repository;

require_once __DIR__ . '/../Core/database/Database.php';

use database\Database;

//use PDOException; if i didn't use backslash before PDOException , i should use this 

use PDO;
use PDOException;

final class AdmindashRepo
{
    private PDO $conn;

    public function __construct()
    {
        $db = new Database();
        $this->conn = $db->getConnection();
    }
    
    // UI cards

    public function count_table(string $key): int
    {

        $map = [
            'admins'     => ['table' => 'admin',       'id' => 'admin_id'],
            'admin'      => ['table' => 'admin',       'id' => 'admin_id'],

            'teachers'   => ['table' => 'teachers',    'id' => 'teacher_id'],
            'students'   => ['table' => 'students',    'id' => 'student_id'],
            'parents'    => ['table' => 'parents',     'id' => 'parent_id'],

            'classes'    => ['table' => 'classes',     'id' => 'class_id'],
            'courses'    => ['table' => 'courses',     'id' => 'course_id'],

            'times'      => ['table' => 'time_slots',  'id' => 'time_id'],
            'time_slots' => ['table' => 'time_slots',  'id' => 'time_id'],

            'schedule'   => ['table' => 'schedule',    'id' => 'schedule_id'],
        ];

        if (!isset($map[$key])) {
            return 0;
        }

        $table = $map[$key]['table'];
        $idCol = $map[$key]['id'];

        $sql = "SELECT COUNT($idCol) AS c FROM $table";

        try {
            $stmt = $this->conn->query($sql);
            $row  = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
            return (int)($row['c'] ?? 0);
        } catch (\PDOException $e) {
            return 0;
        }
    }

    //User management
    public function list_admins_repo(int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));

        $sql = "
            SELECT
                admin_id,
                CONCAT(admin_firstname, ' ', admin_lastname) AS username,
                email,
                '' AS created_at
            FROM admin
            ORDER BY admin_id DESC
            LIMIT $limit
        ";

        try {
            $stmt = $this->conn->query($sql);
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (\PDOException $e) {
            return [];
        }
    }

    public function list_teachers_repo(int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));

        $sql = "
            SELECT
                t.teacher_id,
                t.first_name,
                t.last_name,
                t.email,
                t.phone,
                COALESCE(u.created_at, '') AS created_at
            FROM teachers t
            LEFT JOIN users u ON u.user_id = t.user_id
            ORDER BY t.teacher_id DESC
            LIMIT $limit
        ";

        try {
            $stmt = $this->conn->query($sql);
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (\PDOException $e) {
            return [];
        }
    }

    public function list_students_repo(int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));

        $sql = "
            SELECT
                student_id,
                first_name,
                last_name,
                email,
                phone,
                class_id,
                '' AS created_at
            FROM students
            ORDER BY student_id DESC
            LIMIT $limit
        ";

        try {
            $stmt = $this->conn->query($sql);
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (\PDOException $e) {
            return [];
        }
    }

    public function list_parents_repo(int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));

        $sql = "
            SELECT
                parent_id,
                first_name,
                last_name,
                email,
                phone,
                '' AS created_at
            FROM parents
            ORDER BY parent_id DESC
            LIMIT $limit
        ";

        try {
            $stmt = $this->conn->query($sql);
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (\PDOException $e) {
            return [];
        }
    }

   //Classes and courses
    public function list_classes_repo(): array
    {
        $sql = "
            SELECT class_id, class_name
            FROM classes
            ORDER BY class_id ASC
        ";

        try {
            $stmt = $this->conn->query($sql);
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (\PDOException $e) {
            return [];
        }
    }

    public function class_id_by_name_repo(string $class_name): ?int
    {
        $sql = "SELECT class_id FROM classes WHERE class_name = :class_name LIMIT 1";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':class_name', $class_name, PDO::PARAM_STR);
            $stmt->execute();

            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return isset($row['class_id']) ? (int)$row['class_id'] : null;
        } catch (\PDOException $e) {
            return null;
        }
    }

    public function list_teachers_basic_repo(): array
    {
        $sql = "
            SELECT teacher_id, first_name, last_name
            FROM teachers
            ORDER BY last_name ASC, first_name ASC
        ";

        try {
            $stmt = $this->conn->query($sql);
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (\PDOException $e) {
            return [];
        }
    }

    public function course_details_per_class_repo(int $class_id): array
    {
        $sql = "
            SELECT
                c.course_id,
                c.course_code,
                c.course_name,
                c.coefficient,
                c.description,
                c.class_id,
                c.teacher_id,
                CONCAT(t.last_name, ' ', t.first_name) AS teacher_fullname
            FROM courses c
            INNER JOIN teachers t ON c.teacher_id = t.teacher_id
            WHERE c.class_id = :class_id
            ORDER BY c.course_id ASC
        ";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':class_id', $class_id, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            return [];
        }
    }

    public function create_course_repo(array $payload): bool
    {
        $sql = "
            INSERT INTO courses (course_code, course_name, coefficient, description, class_id, teacher_id)
            VALUES (:course_code, :course_name, :coefficient, :description, :class_id, :teacher_id)
        ";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':course_code', (string)($payload['course_code'] ?? ''), PDO::PARAM_STR);
            $stmt->bindValue(':course_name', (string)($payload['course_name'] ?? ''), PDO::PARAM_STR);
            $stmt->bindValue(':coefficient', (string)($payload['coefficient'] ?? '1'), PDO::PARAM_STR);
            $stmt->bindValue(':description', (string)($payload['description'] ?? ''), PDO::PARAM_STR);
            $stmt->bindValue(':class_id', (int)($payload['class_id'] ?? 0), PDO::PARAM_INT);
            $stmt->bindValue(':teacher_id', (int)($payload['teacher_id'] ?? 0), PDO::PARAM_INT);

            return $stmt->execute();
        } catch (\PDOException $e) {
            return false;
        }
    }

    public function update_course_repo(int $course_id, array $payload): bool
    {
        $sql = "
            UPDATE courses
            SET course_code = :course_code,
                course_name = :course_name,
                coefficient = :coefficient,
                description = :description,
                class_id    = :class_id,
                teacher_id  = :teacher_id
            WHERE course_id = :course_id
            LIMIT 1
        ";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':course_id', $course_id, PDO::PARAM_INT);
            $stmt->bindValue(':course_code', (string)($payload['course_code'] ?? ''), PDO::PARAM_STR);
            $stmt->bindValue(':course_name', (string)($payload['course_name'] ?? ''), PDO::PARAM_STR);
            $stmt->bindValue(':coefficient', (string)($payload['coefficient'] ?? '1'), PDO::PARAM_STR);
            $stmt->bindValue(':description', (string)($payload['description'] ?? ''), PDO::PARAM_STR);
            $stmt->bindValue(':class_id', (int)($payload['class_id'] ?? 0), PDO::PARAM_INT);
            $stmt->bindValue(':teacher_id', (int)($payload['teacher_id'] ?? 0), PDO::PARAM_INT);

            return $stmt->execute();
        } catch (\PDOException $e) {
            return false;
        }
    }

    public function delete_course_repo(int $course_id): bool
    {
        $sql = "DELETE FROM courses WHERE course_id = :course_id LIMIT 1";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':course_id', $course_id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (\PDOException $e) {
            return false;
        }
    }

    //Time slots , Schedule
    public function list_times_repo(): array
{
    $sql_query = "
        SELECT time_id, start_time, end_time
        FROM time_slots
        ORDER BY start_time ASC
    ";

    try {
        $stmt = $this->conn->query($sql_query);
        return $stmt ? $stmt->fetchAll(\PDO::FETCH_ASSOC) : [];
    } catch (\PDOException $exception_instance) {
        return [];
    }
}

    public function schedule_rows_by_class_id_repo(int $class_id): array
{
    $sql_query = "
        SELECT 
            s.schedule_id,
            s.class_id,
            s.time_id,
            s.day_id,
            d.day_name,
            s.course_id,
            c.course_name,
            c.course_code,
            CONCAT(t.last_name, ' ', t.first_name) AS teacher_fullname
        FROM schedule s
        INNER JOIN days d     ON s.day_id = d.day_id
        INNER JOIN courses c  ON s.course_id = c.course_id
        INNER JOIN teachers t ON c.teacher_id = t.teacher_id
        WHERE s.class_id = :class_id
        ORDER BY s.time_id ASC, s.day_id ASC, s.schedule_id ASC
    ";

    try {
        $query_stmt = $this->conn->prepare($sql_query);
        $query_stmt->bindValue(':class_id', $class_id, \PDO::PARAM_INT);
        $query_stmt->execute();
        return $query_stmt->fetchAll(\PDO::FETCH_ASSOC);
    } catch (\PDOException $exception_instance) {
        return [];
    }
}

public function upsert_schedule_cell_repo(int $class_id, int $time_id, int $day_id, int $course_id): bool
{
    $update_sql = "
        UPDATE schedule
        SET course_id = :course_id
        WHERE class_id = :class_id
          AND time_id  = :time_id
          AND day_id   = :day_id
        LIMIT 1
    ";

    try {
        $update_stmt = $this->conn->prepare($update_sql);
        $update_stmt->bindValue(':course_id', $course_id, \PDO::PARAM_INT);
        $update_stmt->bindValue(':class_id', $class_id, \PDO::PARAM_INT);
        $update_stmt->bindValue(':time_id', $time_id, \PDO::PARAM_INT);
        $update_stmt->bindValue(':day_id', $day_id, \PDO::PARAM_INT);
        $update_stmt->execute();

        if ($update_stmt->rowCount() > 0) {
            return true;
        }

        $insert_sql = "
            INSERT INTO schedule (class_id, time_id, day_id, course_id)
            VALUES (:class_id, :time_id, :day_id, :course_id)
        ";

        $insert_stmt = $this->conn->prepare($insert_sql);
        $insert_stmt->bindValue(':class_id', $class_id, \PDO::PARAM_INT);
        $insert_stmt->bindValue(':time_id', $time_id, \PDO::PARAM_INT);
        $insert_stmt->bindValue(':day_id', $day_id, \PDO::PARAM_INT);
        $insert_stmt->bindValue(':course_id', $course_id, \PDO::PARAM_INT);

        return $insert_stmt->execute();
    } catch (\PDOException $exception_instance) {
        return false;
    }
}

public function delete_schedule_cell_repo(int $class_id, int $time_id, int $day_id): bool
{
    $sql_query = "
        DELETE FROM schedule
        WHERE class_id = :class_id
          AND time_id  = :time_id
          AND day_id   = :day_id
        LIMIT 1
    ";

    try {
        $query_stmt = $this->conn->prepare($sql_query);
        $query_stmt->bindValue(':class_id', $class_id, \PDO::PARAM_INT);
        $query_stmt->bindValue(':time_id', $time_id, \PDO::PARAM_INT);
        $query_stmt->bindValue(':day_id', $day_id, \PDO::PARAM_INT);
        return $query_stmt->execute();
    } catch (\PDOException $exception_instance) {
        return false;
    }
}

    //Students CRUD
    public function create_student_repo(array $payload): bool
    {
        $sql = "
            INSERT INTO students (first_name, last_name, email, phone, class_id)
            VALUES (:first_name, :last_name, :email, :phone, :class_id)
        ";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':first_name', (string)($payload['first_name'] ?? ''), PDO::PARAM_STR);
            $stmt->bindValue(':last_name',  (string)($payload['last_name'] ?? ''), PDO::PARAM_STR);
            $stmt->bindValue(':email',      (string)($payload['email'] ?? ''), PDO::PARAM_STR);
            $stmt->bindValue(':phone',      (string)($payload['phone'] ?? ''), PDO::PARAM_STR);
            $stmt->bindValue(':class_id',   (int)($payload['class_id'] ?? 0), PDO::PARAM_INT);

            return $stmt->execute();
        } catch (\PDOException $e) {
            return false;
        }
    }

    public function update_student_repo(int $student_id, array $payload): bool
    {
        $sql = "
            UPDATE students
            SET first_name = :first_name,
                last_name  = :last_name,
                email      = :email,
                phone      = :phone,
                class_id   = :class_id
            WHERE student_id = :student_id
            LIMIT 1
        ";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':student_id', $student_id, PDO::PARAM_INT);
            $stmt->bindValue(':first_name', (string)($payload['first_name'] ?? ''), PDO::PARAM_STR);
            $stmt->bindValue(':last_name',  (string)($payload['last_name'] ?? ''), PDO::PARAM_STR);
            $stmt->bindValue(':email',      (string)($payload['email'] ?? ''), PDO::PARAM_STR);
            $stmt->bindValue(':phone',      (string)($payload['phone'] ?? ''), PDO::PARAM_STR);
            $stmt->bindValue(':class_id',   (int)($payload['class_id'] ?? 0), PDO::PARAM_INT);

            return $stmt->execute();
        } catch (\PDOException $e) {
            return false;
        }
    }

    public function delete_student_repo(int $student_id): bool
    {
        $sql = "DELETE FROM students WHERE student_id = :student_id LIMIT 1";

        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':student_id', $student_id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (\PDOException $e) {
            return false;
        }
    }


    //Announcement system

    public function create_announcement_repo(array $payload): int|false
    {
        $sql = "INSERT INTO announcement
                (title, content, category_id, sender_user_id, publish_at, expire_at, created_at)
                VALUES
                (:title, :content, :category_id, :sender_user_id, :publish_at, :expire_at, :created_at)";
    
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':title', (string)$payload['title'], PDO::PARAM_STR);
            $stmt->bindValue(':content', (string)$payload['content'], PDO::PARAM_STR);
            $stmt->bindValue(':category_id', (int)$payload['category_id'], PDO::PARAM_INT);
            $stmt->bindValue(':sender_user_id', (int)$payload['sender_user_id'], PDO::PARAM_INT);
            $stmt->bindValue(':publish_at', (string)$payload['publish_at'], PDO::PARAM_STR);
            $stmt->bindValue(':expire_at',$payload['expire_at'] !== '' ? (string)$payload['expire_at'] : null,$payload['expire_at'] !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL
            );
            $stmt->bindValue(':created_at', (string)$payload['created_at'], PDO::PARAM_STR);
    
            $stmt->execute();
    
            return (int)$this->conn->lastInsertId();
        } catch (\PDOException $e) {
            die('DB Error: ' . $e->getMessage());
        }
     }

     public function announcement_category(string $announcement_category){
     $sql = "INSERT INTO announcement_category(announcement_category) 
        VALUES(:announcement_category)";
     try{
     $stmt = $this->conn->prepare($sql);
     $stmt->bindValue(':announcement_category', $announcement_category, PDO::PARAM_STR);
     
     $stmt->execute();
     }catch (\PDOException $e) {
        die('DB Error: ' . $e->getMessage());
    }
}

     public function create_announcement_file_repo(array $payload): bool
      {
       $sql = "INSERT INTO announcement_files
            (announcement_id, file_name, file_path, file_type)
            VALUES
            (:announcement_id, :file_name, :file_path, :file_type)";

    try {
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':announcement_id', (int)$payload['announcement_id'], PDO::PARAM_INT);
        $stmt->bindValue(':file_name', (string)$payload['file_name'], PDO::PARAM_STR);
        $stmt->bindValue(':file_path', (string)$payload['file_path'], PDO::PARAM_STR);
        $stmt->bindValue(':file_type', (string)$payload['file_type'], PDO::PARAM_STR);

        return $stmt->execute();
    } catch (\PDOException $e) {
        die('DB Error: ' . $e->getMessage());
    }
    }

public function create_announcement_target_repo(array $payload): int|false
     {
      $sql = "INSERT INTO announcement_targets
            (announcement_id, target_type_id, scope_mode)
            VALUES
            (:announcement_id, :target_type_id, :scope_mode)";

      try {
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':announcement_id', (int)$payload['announcement_id'], PDO::PARAM_INT);
        $stmt->bindValue(':target_type_id', (int)$payload['target_type_id'], PDO::PARAM_INT);
        $stmt->bindValue(':scope_mode', (string)$payload['scope_mode'], PDO::PARAM_STR);

        $stmt->execute();

        return (int)$this->conn->lastInsertId();
    } catch (\PDOException $e) {
        die('DB Error: ' . $e->getMessage());
    }
}

      public function create_announcement_target_item_repo(array $payload): bool
      {
        $sql = "INSERT INTO announcement_target_items
            (announcement_target_id, item_type, item_value_id)
            VALUES
            (:announcement_target_id, :item_type, :item_value_id)";

      try {
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':announcement_target_id', (int)$payload['announcement_target_id'], PDO::PARAM_INT);
        $stmt->bindValue(':item_type', (string)$payload['item_type'], PDO::PARAM_STR);
        $stmt->bindValue(':item_value_id', (int)$payload['item_value_id'], PDO::PARAM_INT);

        return $stmt->execute();
      } catch (\PDOException $e) {
        return false;
       }
      }

       public function begin_transaction_repo(): void
     {
      $this->conn->beginTransaction();
      }

     public function commit_transaction_repo(): void
      {
       $this->conn->commit();
      }

      public function rollback_transaction_repo(): void
      {
       if ($this->conn->inTransaction()) {
        $this->conn->rollBack();
       }
      }

     public function create_announcement_recipient_repo(array $payload): bool
     {
      $sql = "INSERT INTO announcement_recipients
            (announcement_id, recipient_type, recipient_user_id)
            VALUES
            (:announcement_id, :recipient_type, :recipient_user_id)";

     try {
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':announcement_id', (int)$payload['announcement_id'], PDO::PARAM_INT);
        $stmt->bindValue(':recipient_type', (string)$payload['recipient_type'], PDO::PARAM_STR);
        $stmt->bindValue(':recipient_user_id', (int)$payload['recipient_user_id'], PDO::PARAM_INT);

        return $stmt->execute();
     } catch (\PDOException $e) {
        die('DB Error: ' . $e->getMessage());
    }
     }

   public function list_all_class_ids_repo(): array
   {
    $sql = "SELECT class_id FROM classes ORDER BY class_id ASC";

    try {
        $stmt = $this->conn->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn($r) => (int)$r['class_id'], $rows);
    } catch (\PDOException $e) {
        return [];
    }
}
public function student_ids_by_class_ids_repo(array $class_ids): array
{
    if (empty($class_ids)) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($class_ids), '?'));
    $sql = "SELECT student_id FROM students WHERE class_id IN ($placeholders)";

    try {
        $stmt = $this->conn->prepare($sql);
        foreach ($class_ids as $index => $class_id) {
            $stmt->bindValue($index + 1, (int)$class_id, PDO::PARAM_INT);
        }
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(fn($r) => (int)$r['student_id'], $rows);
    }catch (\PDOException $e) {
        die('DB Error: ' . $e->getMessage());
    }
}

public function recipient_rows_by_group_id_repo(int $group_id): array
{
    try {
        return match ($group_id) {
            1 => $this->fetch_recipient_rows_from_table('parents', 'parent_id', 'parent'),
            2 => $this->fetch_recipient_rows_from_table('students', 'student_id', 'student'),
            3 => $this->fetch_recipient_rows_from_table('teachers', 'teacher_id', 'teacher'),
            4 => $this->fetch_recipient_rows_from_table('admins', 'admin_id', 'admin'),
            5 => array_merge(
                $this->fetch_recipient_rows_from_table('parents', 'parent_id', 'parent'),
                $this->fetch_recipient_rows_from_table('students', 'student_id', 'student'),
                $this->fetch_recipient_rows_from_table('teachers', 'teacher_id', 'teacher'),
                $this->fetch_recipient_rows_from_table('admins', 'admin_id', 'admin')
            ),
            default => []
        };
    } catch (\PDOException $e) {
        die('DB Error: ' . $e->getMessage());
    }
}

private function fetch_recipient_rows_from_table(string $table, string $id_column, string $type): array
{
    $sql = "SELECT {$id_column} AS recipient_user_id FROM {$table}";
    $stmt = $this->conn->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return array_map(function ($row) use ($type) {
        return [
            'recipient_type'    => $type,
            'recipient_user_id' => (int)$row['recipient_user_id'],
        ];
    }, $rows);
}

public function list_targets_repo(): array
{
    $sql = "SELECT target_id, target_content
            FROM target
            ORDER BY target_id ASC";

    try {
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }catch (\PDOException $e) {
        die('DB Error: ' . $e->getMessage());
    }
}

public function list_announcement_categories_repo(): array
{
    $sql = "SELECT announcement_category_id, announcement_category
            FROM announcement_category
            ORDER BY announcement_category_id ASC";

    try {
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    } catch (\PDOException $e) {
        die($e->getMessage());
    }
}
public function list_announcements_repo(int $limit = 25): array
{
    $sql = "SELECT
                a.announcement_id,
                a.title,
                a.content,
                u.email AS sender_email,
                a.publish_at,
                a.expire_at
            FROM announcement a
            INNER JOIN users u
                ON u.user_id = a.sender_user_id
            ORDER BY a.created_at DESC
            LIMIT :limit";

    try {
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    } catch (\PDOException $e) {
        die('DB Error: ' . $e->getMessage());
    }
}

}

