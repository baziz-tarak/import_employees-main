<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

// Database configuration
$host = 'localhost';
$dbname = 'employee_management';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        // Get all employees or a specific employee
        if(isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $employee = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode($employee);
        } else {
            $stmt = $pdo->query("SELECT * FROM employees");
            $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($employees);
        }
        break;
        
    case 'POST':
        // Create a new employee
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validation des données requises
        if (!isset($input['name']) || !isset($input['position']) || !isset($input['department']) || !isset($input['birthDate'])) {
            echo json_encode(['error' => 'Missing required fields']);
            break;
        }
        
        $stmt = $pdo->prepare("INSERT INTO employees (name, position, department, salary, status, email, phone, hireDate, recruitmentDate, lastGradeDate, birthDate) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $input['name'],
            $input['position'],
            $input['department'],
            isset($input['salary']) ? $input['salary'] : 0,
            isset($input['status']) ? $input['status'] : 'Active',
            isset($input['email']) ? $input['email'] : null,
            isset($input['phone']) ? $input['phone'] : null,
            isset($input['hireDate']) ? $input['hireDate'] : null,
            isset($input['recruitmentDate']) ? $input['recruitmentDate'] : null,
            isset($input['lastGradeDate']) ? $input['lastGradeDate'] : null,
            $input['birthDate']
        ]);
        $id = $pdo->lastInsertId();
        
        // Récupérer l'employé créé
        $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
        $stmt->execute([$id]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode($employee);
        break;
        
    case 'PUT':
        // Update an employee
        if(isset($_GET['id'])) {
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Validation des données requises
            if (!isset($input['name']) || !isset($input['position']) || !isset($input['department']) || !isset($input['birthDate'])) {
                echo json_encode(['error' => 'Missing required fields']);
                break;
            }
            
            $stmt = $pdo->prepare("UPDATE employees SET name=?, position=?, department=?, salary=?, status=?, email=?, phone=?, hireDate=?, recruitmentDate=?, lastGradeDate=?, birthDate=? WHERE id=?");
            $stmt->execute([
                $input['name'],
                $input['position'],
                $input['department'],
                isset($input['salary']) ? $input['salary'] : 0,
                isset($input['status']) ? $input['status'] : 'Active',
                isset($input['email']) ? $input['email'] : null,
                isset($input['phone']) ? $input['phone'] : null,
                isset($input['hireDate']) ? $input['hireDate'] : null,
                isset($input['recruitmentDate']) ? $input['recruitmentDate'] : null,
                isset($input['lastGradeDate']) ? $input['lastGradeDate'] : null,
                $input['birthDate'],
                $_GET['id']
            ]);
            
            // Récupérer l'employé mis à jour
            $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $employee = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo json_encode($employee);
        } else {
            echo json_encode(['error' => 'Employee ID is required for update']);
        }
        break;
        
    case 'DELETE':
        // Delete an employee
        if(isset($_GET['id'])) {
            // Vérifier d'abord si l'employé existe
            $stmt = $pdo->prepare("SELECT id FROM employees WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $employee = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($employee) {
                $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
                $stmt->execute([$_GET['id']]);
                echo json_encode(['success' => true, 'message' => 'Employee deleted successfully']);
            } else {
                echo json_encode(['error' => 'Employee not found']);
            }
        } else {
            echo json_encode(['error' => 'Employee ID is required for deletion']);
        }
        break;
        
    default:
        echo json_encode(['error' => 'Method not supported']);
        break;
}
?>