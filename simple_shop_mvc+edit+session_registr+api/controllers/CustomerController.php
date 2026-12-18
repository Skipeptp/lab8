<?php
class CustomerController extends Controller {
    private $customerModel;
    
    public function __construct($database, $auth) {
        parent::__construct($database, $auth);
        $this->customerModel = new Customer($this->db);
    }
    
    public function index() {
        $this->auth->requireAdmin();
        
        $message = $this->getMessage();
        
        // Создание покупателя
        if ($_POST && isset($_POST['create'])) {
            if ($this->customerModel->create($_POST + ['phone' => '', 'address' => ''])) {
                $this->setMessage("Покупатель успешно создан!", "success");
                $this->redirect('customers');
            } else {
                $message = ["text" => "Ошибка при создании покупателя!", "type" => "danger"];
            }
        }
        
        // Редактирование покупателя
        if ($_POST && isset($_POST['update'])) {
            if ($this->customerModel->update((int)$_POST['id'], $_POST + ['phone' => '', 'address' => ''])) {
                $this->setMessage("Покупатель успешно обновлен!", "success");
                $this->redirect('customers');
            } else {
                $message = ["text" => "Ошибка при обновлении покупателя!", "type" => "danger"];
            }
        }
        
        // Удаление покупателя
        if (isset($_GET['delete_id'])) {
            if ($this->customerModel->delete((int)$_GET['delete_id'])) {
                $this->setMessage("Покупатель успешно удален!", "success");
                $this->redirect('customers');
            } else {
                $message = ["text" => "Ошибка при удалении покупателя!", "type" => "danger"];
            }
        }
        
        $customers = $this->customerModel->read();
        
        $this->view('customers/index', [
            'customers' => $customers,
            'message' => $message
        ]);
    }
    
    public function edit() {
        $this->auth->requireAdmin();
        
        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $customer = $this->customerModel->getById($id);
        
        if (!$customer) {
            $this->redirect('customers');
        }
        
        $this->view('customers/edit', [
            'customer' => $customer
        ]);
    }
}
?>