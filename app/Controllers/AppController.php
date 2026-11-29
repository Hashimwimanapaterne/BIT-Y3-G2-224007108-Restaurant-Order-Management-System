<?php

class AppController
{
    private UserModel $users;
    private MenuItemModel $menuItems;
    private TableModel $tables;
    private OrderModel $orders;

    public function __construct()
    {
        $pdo = db();
        $this->users = new UserModel($pdo);
        $this->menuItems = new MenuItemModel($pdo);
        $this->tables = new TableModel($pdo);
        $this->orders = new OrderModel($pdo);
    }

    public function refreshCurrentUser(): bool
    {
        $user = $this->users->find(current_user_id());
        if (!$user) {
            return false;
        }

        $_SESSION['user'] = [
            'user_id' => (int)$user['user_id'],
            'username' => $user['username'],
            'role' => $user['role'],
        ];
        return true;
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            if (!empty($_SESSION['user'])) {
                redirect('dashboard');
            }
            render('login', ['pageTitle' => 'Sign in']);
            return;
        }

        verify_csrf();
        $login = trim((string)($_POST['login'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $user = $this->users->findForLogin($login);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            render('login', [
                'pageTitle' => 'Sign in',
                'error' => 'The username/email or password is incorrect.',
                'login' => $login,
            ]);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'user_id' => (int)$user['user_id'],
            'username' => $user['username'],
            'role' => $user['role'],
        ];
        flash('success', 'Welcome, ' . $user['username'] . '.');
        redirect('dashboard');
    }

    public function logout(): void
    {
        verify_csrf();
        $_SESSION = [];
        session_regenerate_id(true);
        flash('success', 'You have signed out.');
        redirect('login');
    }

    public function dashboard(): void
    {
        $isManager = ($_SESSION['user']['role'] ?? '') === 'manager';
        $isKitchen = ($_SESSION['user']['role'] ?? '') === 'kitchen';
        render('dashboard', [
            'pageTitle' => 'Dashboard',
            'todaySales' => $isManager ? $this->orders->todaySales() : null,
            'statuses' => $isManager ? $this->orders->countByStatus() : [],
            'recentOrders' => $isManager
                ? array_slice($this->orders->all(), 0, 5)
                : ($isKitchen ? $this->orders->forPreparation() : $this->orders->forWaiter(current_user_id())),
        ]);
    }

    public function profile(): void
    {
        $record = $this->users->find(current_user_id());
        if (!$record) {
            $_SESSION = [];
            session_regenerate_id(true);
            flash('error', 'Your account is no longer available. Sign in again.');
            redirect('login');
        }
        render('profile', [
            'pageTitle' => 'My profile',
            'input' => ['username' => $record['username'], 'email' => $record['email']],
            'errors' => [],
        ]);
    }

    public function saveProfile(): void
    {
        verify_csrf();
        $id = current_user_id();
        $input = [
            'username' => trim((string)($_POST['username'] ?? '')),
            'email' => trim((string)($_POST['email'] ?? '')),
            'current_password' => (string)($_POST['current_password'] ?? ''),
            'new_password' => (string)($_POST['new_password'] ?? ''),
            'confirm_password' => (string)($_POST['confirm_password'] ?? ''),
        ];

        $errors = [];
        if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $input['username'])) {
            $errors['username'] = 'Use 3–40 letters, numbers, dots, dashes, or underscores.';
        } elseif ($this->users->isTaken('username', $input['username'], $id)) {
            $errors['username'] = 'That username is already in use.';
        }
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL) || strlen($input['email']) > 254) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif ($this->users->isTaken('email', $input['email'], $id)) {
            $errors['email'] = 'That email address is already in use.';
        }

        $passwordHash = $this->users->passwordHash($id);
        if (!$passwordHash || !password_verify($input['current_password'], $passwordHash)) {
            $errors['current_password'] = 'Enter your current password to confirm these changes.';
        }
        if ($input['new_password'] !== '' && strlen($input['new_password']) < 10) {
            $errors['new_password'] = 'Use a password with at least 10 characters.';
        }
        if ($input['new_password'] !== $input['confirm_password']) {
            $errors['confirm_password'] = 'The new passwords do not match.';
        }

        $profileInput = ['username' => $input['username'], 'email' => $input['email']];
        if ($errors) {
            render('profile', ['pageTitle' => 'My profile', 'input' => $profileInput, 'errors' => $errors]);
            return;
        }

        try {
            $newPasswordHash = $input['new_password'] === ''
                ? null
                : password_hash($input['new_password'], PASSWORD_DEFAULT);
            $this->users->updateProfile($id, $input['username'], $input['email'], $newPasswordHash);
            if ($newPasswordHash !== null) {
                session_regenerate_id(true);
            }
            flash('success', 'Your profile has been updated.');
            redirect('profile');
        } catch (PDOException $exception) {
            error_log('Profile update failed: ' . $exception->getMessage());
            render('profile', [
                'pageTitle' => 'My profile',
                'input' => $profileInput,
                'errors' => ['form' => 'Your profile could not be saved. Check that the username and email are unique.'],
            ]);
        }
    }

    public function users(): void
    {
        require_manager();
        render('users/index', ['pageTitle' => 'Users', 'users' => $this->users->all()]);
    }

    public function userForm(): void
    {
        require_manager();
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
        $record = $id > 0 ? $this->users->find($id) : null;
        if ($id > 0 && !$record) {
            flash('error', 'User not found.');
            redirect('users');
        }

        render('users/form', [
            'pageTitle' => $id > 0 ? 'Edit user' : 'Add user',
            'record' => $record,
            'input' => $record ?: ['username' => '', 'email' => '', 'role' => 'waiter'],
            'errors' => [],
        ]);
    }

    public function saveUser(): void
    {
        require_manager();
        verify_csrf();
        $id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT) ?: 0;
        $input = [
            'username' => trim((string)($_POST['username'] ?? '')),
            'email' => trim((string)($_POST['email'] ?? '')),
            'role' => (string)($_POST['role'] ?? ''),
            'password' => (string)($_POST['password'] ?? ''),
        ];
        $record = $id > 0 ? $this->users->find($id) : null;
        if ($id > 0 && !$record) {
            flash('error', 'User not found.');
            redirect('users');
        }

        $errors = [];
        if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $input['username'])) {
            $errors['username'] = 'Use 3–40 letters, numbers, dots, dashes, or underscores.';
        } elseif ($this->users->isTaken('username', $input['username'], $id)) {
            $errors['username'] = 'That username is already in use.';
        }
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL) || strlen($input['email']) > 254) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif ($this->users->isTaken('email', $input['email'], $id)) {
            $errors['email'] = 'That email address is already in use.';
        }
        if (!in_array($input['role'], ['manager', 'waiter', 'kitchen'], true)) {
            $errors['role'] = 'Choose a valid role.';
        }
        if (($id === 0 && strlen($input['password']) < 10) || ($input['password'] !== '' && strlen($input['password']) < 10)) {
            $errors['password'] = 'Use a password with at least 10 characters.';
        }
        if ($id > 0 && $record['role'] === 'manager' && $input['role'] !== 'manager'
            && $this->users->managerCount() <= 1) {
            $errors['role'] = 'At least one manager account must remain.';
        }

        if ($errors) {
            render('users/form', [
                'pageTitle' => $id > 0 ? 'Edit user' : 'Add user',
                'record' => $record,
                'input' => $input,
                'errors' => $errors,
            ]);
            return;
        }

        try {
            $passwordHash = $input['password'] === '' ? null : password_hash($input['password'], PASSWORD_DEFAULT);
            if ($id > 0) {
                $this->users->update($id, $input['username'], $input['email'], $input['role'], $passwordHash);
                flash('success', 'User updated.');
            } else {
                $this->users->create(
                    $input['username'],
                    $input['email'],
                    (string)$passwordHash,
                    $input['role']
                );
                flash('success', 'User created.');
            }
            redirect('users');
        } catch (PDOException $exception) {
            error_log('User save failed: ' . $exception->getMessage());
            render('users/form', [
                'pageTitle' => $id > 0 ? 'Edit user' : 'Add user',
                'record' => $record,
                'input' => $input,
                'errors' => ['form' => 'The user could not be saved. Check that the username and email are unique.'],
            ]);
        }
    }

    public function deleteUser(): void
    {
        require_manager();
        verify_csrf();
        $id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT) ?: 0;
        $record = $id > 0 ? $this->users->find($id) : null;
        if (!$record) {
            flash('error', 'User not found.');
            redirect('users');
        }
        if ($id === current_user_id()) {
            flash('error', 'You cannot delete the account you are signed in with.');
            redirect('users');
        }
        if ($record['role'] === 'manager' && $this->users->managerCount() <= 1) {
            flash('error', 'At least one manager account must remain.');
            redirect('users');
        }

        try {
            $this->users->delete($id);
            flash('success', 'User deleted.');
        } catch (PDOException $exception) {
            error_log('User delete failed: ' . $exception->getMessage());
            flash('error', 'This user is referenced by an order and cannot be deleted.');
        }
        redirect('users');
    }

    public function menuItems(): void
    {
        render('menu/index', ['pageTitle' => 'Menu items', 'items' => $this->menuItems->all()]);
    }

    public function menuForm(): void
    {
        require_manager();
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
        $record = $id > 0 ? $this->menuItems->find($id) : null;
        if ($id > 0 && !$record) {
            flash('error', 'Menu item not found.');
            redirect('menu-items');
        }
        render('menu/form', [
            'pageTitle' => $id > 0 ? 'Edit menu item' : 'Add menu item',
            'record' => $record,
            'input' => $record ?: ['name' => '', 'category' => '', 'price' => '', 'available' => 1],
            'errors' => [],
        ]);
    }

    public function saveMenuItem(): void
    {
        require_manager();
        verify_csrf();
        $id = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT) ?: 0;
        $input = [
            'name' => trim((string)($_POST['name'] ?? '')),
            'category' => trim((string)($_POST['category'] ?? '')),
            'price' => trim((string)($_POST['price'] ?? '')),
            'available' => (string)($_POST['available'] ?? ''),
        ];
        $record = $id > 0 ? $this->menuItems->find($id) : null;
        if ($id > 0 && !$record) {
            flash('error', 'Menu item not found.');
            redirect('menu-items');
        }

        $errors = [];
        if ($input['name'] === '' || strlen($input['name']) > 100) {
            $errors['name'] = 'Enter a name of at most 100 characters.';
        }
        if ($input['category'] === '' || strlen($input['category']) > 50) {
            $errors['category'] = 'Enter a category of at most 50 characters.';
        }
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $input['price']) || (float)$input['price'] <= 0) {
            $errors['price'] = 'Enter a price greater than zero with up to two decimal places.';
        }
        if (!in_array($input['available'], ['0', '1'], true)) {
            $errors['available'] = 'Choose whether this item is available.';
        }

        if ($errors) {
            render('menu/form', [
                'pageTitle' => $id > 0 ? 'Edit menu item' : 'Add menu item',
                'record' => $record,
                'input' => $input,
                'errors' => $errors,
            ]);
            return;
        }

        try {
            $price = number_format((float)$input['price'], 2, '.', '');
            if ($id > 0) {
                $this->menuItems->update($id, $input['name'], $input['category'], $price, (int)$input['available']);
                flash('success', 'Menu item updated.');
            } else {
                $this->menuItems->create($input['name'], $input['category'], $price, (int)$input['available']);
                flash('success', 'Menu item created.');
            }
            redirect('menu-items');
        } catch (PDOException $exception) {
            error_log('Menu item save failed: ' . $exception->getMessage());
            render('menu/form', [
                'pageTitle' => $id > 0 ? 'Edit menu item' : 'Add menu item',
                'record' => $record,
                'input' => $input,
                'errors' => ['form' => 'The menu item could not be saved.'],
            ]);
        }
    }

    public function deleteMenuItem(): void
    {
        require_manager();
        verify_csrf();
        $id = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT) ?: 0;
        if ($id < 1 || !$this->menuItems->find($id)) {
            flash('error', 'Menu item not found.');
        } else {
            $this->menuItems->delete($id);
            flash('success', 'Menu item deleted.');
        }
        redirect('menu-items');
    }

    public function apiMenu(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $rawSearch = $_GET['search'] ?? '';
        if (!is_string($rawSearch) || strlen($rawSearch) > 80) {
            http_response_code(400);
            echo json_encode(['message' => 'Search must be a string of at most 80 characters.']);
            return;
        }
        $search = trim($rawSearch);
        $items = $this->menuItems->search($search);
        echo json_encode(
            ['data' => $items, 'meta' => ['count' => count($items)]],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }

    public function tables(): void
    {
        require_manager();
        render('tables/index', ['pageTitle' => 'Restaurant tables', 'tables' => $this->tables->all()]);
    }

    public function tableForm(): void
    {
        require_manager();
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
        $record = $id > 0 ? $this->tables->find($id) : null;
        if ($id > 0 && !$record) {
            flash('error', 'Table not found.');
            redirect('tables');
        }
        render('tables/form', [
            'pageTitle' => $id > 0 ? 'Edit table' : 'Add table',
            'record' => $record,
            'input' => $record ?: ['table_number' => '', 'capacity' => 2, 'status' => 'available'],
            'errors' => [],
        ]);
    }

    public function saveTable(): void
    {
        require_manager();
        verify_csrf();
        $id = filter_input(INPUT_POST, 'table_id', FILTER_VALIDATE_INT) ?: 0;
        $input = [
            'table_number' => trim((string)($_POST['table_number'] ?? '')),
            'capacity' => trim((string)($_POST['capacity'] ?? '')),
            'status' => (string)($_POST['status'] ?? ''),
        ];
        $record = $id > 0 ? $this->tables->find($id) : null;
        if ($id > 0 && !$record) {
            flash('error', 'Table not found.');
            redirect('tables');
        }

        $errors = [];
        if ($input['table_number'] === '' || strlen($input['table_number']) > 20) {
            $errors['table_number'] = 'Enter a table number of at most 20 characters.';
        } elseif ($this->tables->isTaken($input['table_number'], $id)) {
            $errors['table_number'] = 'That table number is already in use.';
        }
        if (!ctype_digit($input['capacity']) || (int)$input['capacity'] < 1 || (int)$input['capacity'] > 255) {
            $errors['capacity'] = 'Capacity must be a whole number from 1 to 255.';
        }
        if (!in_array($input['status'], ['available', 'occupied', 'reserved'], true)) {
            $errors['status'] = 'Choose a valid table status.';
        }

        if ($errors) {
            render('tables/form', [
                'pageTitle' => $id > 0 ? 'Edit table' : 'Add table',
                'record' => $record,
                'input' => $input,
                'errors' => $errors,
            ]);
            return;
        }

        try {
            if ($id > 0) {
                $this->tables->update($id, $input['table_number'], (int)$input['capacity'], $input['status']);
                flash('success', 'Table updated.');
            } else {
                $this->tables->create($input['table_number'], (int)$input['capacity'], $input['status']);
                flash('success', 'Table created.');
            }
            redirect('tables');
        } catch (PDOException $exception) {
            error_log('Table save failed: ' . $exception->getMessage());
            render('tables/form', [
                'pageTitle' => $id > 0 ? 'Edit table' : 'Add table',
                'record' => $record,
                'input' => $input,
                'errors' => ['form' => 'The table could not be saved. Check that its number is unique.'],
            ]);
        }
    }

    public function deleteTable(): void
    {
        require_manager();
        verify_csrf();
        $id = filter_input(INPUT_POST, 'table_id', FILTER_VALIDATE_INT) ?: 0;
        try {
            $deleted = $id > 0 ? $this->tables->delete($id) : 0;
            flash($deleted ? 'success' : 'error', $deleted ? 'Table deleted.' : 'Table not found.');
        } catch (PDOException $exception) {
            error_log('Table delete failed: ' . $exception->getMessage());
            flash('error', 'This table is referenced by an order and cannot be deleted.');
        }
        redirect('tables');
    }

    public function orders(): void
    {
        $rawSearch = $_GET['search'] ?? '';
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        if (strlen($search) > 80) {
            $search = substr($search, 0, 80);
        }
        $role = $_SESSION['user']['role'] ?? '';
        $waiterId = $role === 'waiter' ? current_user_id() : null;

        render('orders/index', [
            'pageTitle' => 'Orders',
            'orders' => $this->orders->search($search, $waiterId, $role === 'kitchen'),
            'search' => $search,
        ]);
    }

    public function orderForm(): void
    {
        require_order_management();
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
        $record = $id > 0 ? $this->orders->find($id) : null;
        if ($id > 0 && (!$record || (!$this->isManager() && (int)$record['waiter_user_id'] !== current_user_id()))) {
            flash('error', 'Order not found.');
            redirect('orders');
        }

        $input = $record ?: [
            'table_id' => '',
            'waiter_user_id' => current_user_id(),
            'order_time' => date('Y-m-d\TH:i'),
            'status' => 'new',
            'total_amount' => '0.00',
        ];
        $this->renderOrderForm($record, $input, [], $id > 0 ? 'Edit order' : 'Create order');
    }

    public function saveOrder(): void
    {
        require_order_management();
        verify_csrf();
        $id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT) ?: 0;
        $record = $id > 0 ? $this->orders->find($id) : null;
        if ($id > 0 && (!$record || (!$this->isManager() && (int)$record['waiter_user_id'] !== current_user_id()))) {
            flash('error', 'Order not found.');
            redirect('orders');
        }
        $waiterId = $this->isManager()
            ? (filter_input(INPUT_POST, 'waiter_user_id', FILTER_VALIDATE_INT) ?: 0)
            : current_user_id();
        $input = [
            'table_id' => trim((string)($_POST['table_id'] ?? '')),
            'waiter_user_id' => (string)$waiterId,
            'order_time' => trim((string)($_POST['order_time'] ?? '')),
            'status' => (string)($_POST['status'] ?? ''),
            'total_amount' => trim((string)($_POST['total_amount'] ?? '')),
        ];

        $errors = [];
        $tableId = filter_var($input['table_id'], FILTER_VALIDATE_INT);
        if (!$tableId || !$this->tables->find((int)$tableId)) {
            $errors['table_id'] = 'Choose an existing restaurant table.';
        }
        $waiter = $this->users->find($waiterId);
        if (!$waiter || $waiter['role'] !== 'waiter') {
            $errors['waiter_user_id'] = 'Choose an existing waiter.';
        }
        $date = preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $input['order_time'])
            ? DateTime::createFromFormat('Y-m-d\TH:i', $input['order_time'])
            : false;
        if (!$date || $date->format('Y-m-d\TH:i') !== $input['order_time']) {
            $errors['order_time'] = 'Enter a valid order date and time.';
        }
        if (!in_array($input['status'], ['new', 'preparing', 'ready', 'served', 'cancelled'], true)) {
            $errors['status'] = 'Choose a valid order status.';
        }
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $input['total_amount'])) {
            $errors['total_amount'] = 'Enter a non-negative total with up to two decimal places.';
        }

        if ($errors) {
            $this->renderOrderForm($record, $input, $errors, $id > 0 ? 'Edit order' : 'Create order');
            return;
        }

        try {
            $orderTime = $date->format('Y-m-d H:i:s');
            $total = number_format((float)$input['total_amount'], 2, '.', '');
            if ($id > 0) {
                $this->orders->update($id, (int)$tableId, $waiterId, $orderTime, $input['status'], $total);
                flash('success', 'Order updated.');
            } else {
                $this->orders->create((int)$tableId, $waiterId, $orderTime, $input['status'], $total);
                flash('success', 'Order created.');
            }
            redirect('orders');
        } catch (PDOException $exception) {
            error_log('Order save failed: ' . $exception->getMessage());
            $this->renderOrderForm(
                $record,
                $input,
                ['form' => 'The order could not be saved. Check that the selected table and waiter still exist.'],
                $id > 0 ? 'Edit order' : 'Create order'
            );
        }
    }

    public function deleteOrder(): void
    {
        require_order_management();
        verify_csrf();
        $id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT) ?: 0;
        $record = $id > 0 ? $this->orders->find($id) : null;
        if (!$record || (!$this->isManager() && (int)$record['waiter_user_id'] !== current_user_id())) {
            flash('error', 'Order not found.');
        } else {
            $this->orders->delete($id);
            flash('success', 'Order deleted.');
        }
        redirect('orders');
    }

    public function savePreparationStatus(): void
    {
        require_kitchen();
        verify_csrf();
        $id = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT) ?: 0;
        $record = $id > 0 ? $this->orders->find($id) : null;
        $status = (string)($_POST['status'] ?? '');
        $allowedTransitions = ['new' => 'preparing', 'preparing' => 'ready'];

        if (!$record || !isset($allowedTransitions[$record['status']])
            || $allowedTransitions[$record['status']] !== $status) {
            flash('error', 'That preparation status change is not available.');
            redirect('orders');
        }

        if (!$this->orders->updatePreparationStatus($id, $record['status'], $status)) {
            flash('error', 'The order changed before your update. Refresh the preparation list and try again.');
            redirect('orders');
        }

        flash('success', 'Order marked ' . $status . '.');
        redirect('orders');
    }

    private function renderOrderForm(?array $record, array $input, array $errors, string $title): void
    {
        $waiters = array_values(array_filter(
            $this->users->all(),
            static function (array $user): bool {
                return $user['role'] === 'waiter';
            }
        ));
        render('orders/form', [
            'pageTitle' => $title,
            'record' => $record,
            'input' => $input,
            'errors' => $errors,
            'tables' => $this->tables->all(),
            'waiters' => $waiters,
            'manager' => $this->isManager(),
        ]);
    }

    private function isManager(): bool
    {
        return ($_SESSION['user']['role'] ?? '') === 'manager';
    }
}
