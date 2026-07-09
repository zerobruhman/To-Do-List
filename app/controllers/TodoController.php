<?php
require_once __DIR__ . "/../models/TodoModel.php";
require_once __DIR__ . "/../middleware/AuthMiddleware.php";

class TodoController {
    private $todomodel;

    public function __construct()
    {
        $this->todomodel = new TodoModel();
    }
    public function index($error = null) {
        AuthMiddleware::check();
        
        $user_id = $_SESSION['user_id'];

        $page = $_GET['page'] ?? 1;
        $limit = 5;
        $offset = ($page - 1) * $limit;
        $search = $_GET['search'] ?? '';

        $todos = $this->todomodel->getAll($user_id, $limit, $offset, $search);
        $totalTodosperPage = count($todos);
        $totalTodos = $this->todomodel->countAll($user_id);
        $totalPageswithsearch = $this->todomodel->countSearch($user_id, $search);
        $totalPages = ceil($totalPageswithsearch / $limit);

        require __DIR__ . "/../views/todo/index.php";
    }
    public function store() {
        $error = null;
        $judul = $_POST['judul'] ?? '';
        $deskripsi = $_POST['deskripsi'] ?? '';
        $user_id = $_SESSION['user_id'];

        $error = $this->verifyJudul($judul);

        if (empty($error)) {
            $this->todomodel->createTodo($user_id, $judul, $deskripsi);
            header("Location: index.php?action=todo");
            exit();
        }
        $this->index($error);
    }
    public function toggleStatus() {
        $todo_id = $_POST['todo_id'] ?? '';
        $user_id = $_SESSION['user_id'];
        $todo = $this->todomodel->findById($todo_id);
        $page = $_POST['page'] ?? 1;

        $statusbaru = ($todo['status'] == 'pending') ? 'selesai' : 'pending';
        $this->todomodel->updateStatus($todo_id, $statusbaru);
        header("Location: index.php?action=todo&page=$page");
        exit;
    }
    public function deleteTodo() {
        $todo_id = $_POST['todo_id'] ?? '';
        $user_id = $_SESSION['user_id'] ?? '';
        
        $this->todomodel->delete($todo_id, $user_id);
        header("Location: index.php?action=todo");
        exit;
    }
    public function updateTodo() {
        AuthMiddleware::check();

        $error = null;

        $todo_id = $_POST['todo_id'] ?? '';

        if (isset($_POST['edit-task'])) {
            $data = [
               'judul' => $_POST['judul'] ?? '',
               'deskripsi' => $_POST['deskripsi'] ?? '',
               'id' => $todo_id,
               'user_id' => $_SESSION['user_id'] ?? ''
            ];
            $error = $this->verifyJudul($data['judul']);
            if (empty($error)) {
                $this->todomodel->update($data);
                header("Location: index.php?action=todo");
                exit;
            }
        }
        $todo = $this->todomodel->findById($todo_id);

        require __DIR__ . "/../views/todo/edit.php";
    }
    private function verifyJudul(string $judul) {
        if (empty(trim($judul)))
            return "Judul tolong di isi";
    }
}
?>