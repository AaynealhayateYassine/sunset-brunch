<?php

/**
 * Back-office: manage the brunch menu shown on the landing page.
 *   GET  /dishes               list
 *   GET  /dishes/create        form     POST /dishes/create      save
 *   GET  /dishes/edit/{id}     form     POST /dishes/edit/{id}   save
 *   POST /dishes/toggle/{id}   show / hide on the website
 *   POST /dishes/delete/{id}
 */
class Dishes extends AdminController
{
    private const IMAGE_DIR = APPROOT . '/../public/img/menu';
    private const IMAGE_WIDTH = 600;
    private const IMAGE_HEIGHT = 450;

    private MenuItem $menu;

    public function __construct()
    {
        $this->requireLogin(); // every page of this controller is protected
        $this->menu = $this->model('MenuItem');
    }

    public function index()
    {
        $dishes = $this->menu->findAll();

        $this->adminView('dishes/index', 'Menu', [
            'section' => 'menu',
            'dishes' => $dishes,
            'activeCount' => count(array_filter($dishes, fn($d) => $d->is_active)),
        ]);
    }

    public function create()
    {
        $dish = ['name' => '', 'description' => '', 'price' => '', 'sort_order' => $this->menu->nextSortOrder(), 'is_active' => 1];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requirePostWithCsrf();
            [$dish, $errors] = $this->validate($_POST);

            // Only handle the file once the text fields are valid (no orphan files)
            if (!$errors) {
                try {
                    $dish['image'] = ImageUploader::save($_FILES['image'] ?? [], self::IMAGE_DIR, self::IMAGE_WIDTH, self::IMAGE_HEIGHT);
                } catch (InvalidArgumentException $e) {
                    $errors['image'] = $e->getMessage();
                }
            }

            if (!$errors) {
                $id = $this->menu->create($dish);
                flash('success', "“{$dish['name']}” was added to the menu.");
                redirect('dishes#dish-' . $id);
            }
        }

        $this->renderForm('Add a dish', $dish, $errors, null);
    }

    public function edit(string $id)
    {
        $existing = $this->findOr404($id);
        $dish = (array) $existing;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requirePostWithCsrf();
            [$dish, $errors] = $this->validate($_POST);

            // A new image is optional when editing
            $newImage = null;
            $hasUpload = ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            if (!$errors && $hasUpload) {
                try {
                    $newImage = ImageUploader::save($_FILES['image'], self::IMAGE_DIR, self::IMAGE_WIDTH, self::IMAGE_HEIGHT);
                    $dish['image'] = $newImage;
                } catch (InvalidArgumentException $e) {
                    $errors['image'] = $e->getMessage();
                }
            }

            if (!$errors) {
                $this->menu->update($existing->id, $dish);
                if ($newImage) {
                    ImageUploader::delete(self::IMAGE_DIR, $existing->image); // old file no longer used
                }
                flash('success', "“{$dish['name']}” was updated.");
                redirect('dishes#dish-' . $existing->id);
            }
        }

        $this->renderForm('Edit dish', $dish, $errors, $existing);
    }

    public function toggle(string $id)
    {
        $this->requirePostWithCsrf();
        $dish = $this->findOr404($id);

        $this->menu->setActive($dish->id, !$dish->is_active);
        flash('success', $dish->is_active
            ? "“{$dish->name}” is now hidden from the website."
            : "“{$dish->name}” is now visible on the website.");
        redirect('dishes#dish-' . $dish->id);
    }

    public function delete(string $id)
    {
        $this->requirePostWithCsrf();
        $dish = $this->findOr404($id);

        $this->menu->delete($dish->id);
        ImageUploader::delete(self::IMAGE_DIR, $dish->image);
        flash('success', "“{$dish->name}” was deleted.");
        redirect('dishes');
    }

    /* ------------------------------------------------------------------
       Helpers
       ------------------------------------------------------------------ */

    private function renderForm(string $title, array $dish, array $errors, ?object $existing): void
    {
        if ($errors) {
            http_response_code(422);
        }
        $this->adminView('dishes/form', $title, [
            'section' => 'menu',
            'heading' => $title,
            'dish' => $dish,
            'errors' => $errors,
            'existing' => $existing,
            'action' => URLROOT . '/dishes/' . ($existing ? 'edit/' . (int) $existing->id : 'create'),
        ]);
    }

    private function findOr404(string $id): object
    {
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $dish = $id ? $this->menu->find($id) : false;

        if (!$dish) {
            http_response_code(404);
            require APPROOT . '/views/pages/404.php';
            exit;
        }
        return $dish;
    }

    /**
     * @return array{0: array, 1: array<string, string>} [clean dish data, errors by field]
     */
    private function validate(array $input): array
    {
        $get = fn(string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        $errors = [];

        $name = preg_replace('/\s+/u', ' ', $get('name'));
        if (!mb_check_encoding($name, 'UTF-8') || mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $errors['name'] = 'Please enter a name (2 to 80 characters).';
        }

        $description = $get('description');
        if (!mb_check_encoding($description, 'UTF-8') || mb_strlen($description) < 5 || mb_strlen($description) > 255) {
            $errors['description'] = 'Please enter a short description (5 to 255 characters).';
        }

        // Accept "75", "75.5", "75,50" (French keyboards use a comma)
        $priceInput = str_replace(',', '.', $get('price'));
        if (!preg_match('/^\d{1,5}(\.\d{1,2})?$/', $priceInput) || (float) $priceInput <= 0) {
            $errors['price'] = 'Please enter a price in MAD, e.g. 75 or 72.50.';
        }

        $sortOrder = filter_var($get('sort_order'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 9999]]);
        if ($sortOrder === false) {
            $errors['sort_order'] = 'Please enter a whole number between 0 and 9999.';
        }

        $dish = [
            'name' => $name,
            'description' => $description,
            'price' => isset($errors['price']) ? $get('price') : number_format((float) $priceInput, 2, '.', ''),
            'sort_order' => $sortOrder === false ? $get('sort_order') : $sortOrder,
            'is_active' => isset($input['is_active']) ? 1 : 0,
        ];

        return [$dish, $errors];
    }
}
