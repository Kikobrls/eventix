<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Repositories\CategoryRepository;

class CategoryController extends Controller
{
    public function index(): void
    {
        $this->adminView('admin.categories', [
            'title' => 'Kategori Event',
            'categories' => (new CategoryRepository())->all(),
        ]);
    }

    public function store(): void
    {
        $repository = new CategoryRepository();
        $name = (string) input('name', '');
        $slug = $this->slugify((string) input('slug', '') ?: $name);
        if ($name === '') {
            flash('error', 'Nama kategori wajib diisi.');
            $this->redirect('/admin/categories');
        }
        if ($repository->slugExists($slug)) {
            $slug .= '-' . strtolower(bin2hex(random_bytes(2)));
        }
        $repository->create($name, $slug, (string) input('description', ''), (bool) input('is_active', 1));
        $this->logActivity('category.created', 'Kategori "' . $name . '" dibuat');
        flash('success', 'Kategori berhasil ditambahkan.');
        $this->redirect('/admin/categories');
    }

    public function update(array $params): void
    {
        $id = (int) $params['id'];
        $repository = new CategoryRepository();
        $category = $repository->find($id);
        if (!$category) {
            $this->redirect('/admin/categories');
        }
        $name = (string) input('name', '');
        $slug = $this->slugify((string) input('slug', '') ?: $name);
        $repository->update($id, $name, $slug, (string) input('description', ''), (bool) input('is_active', 0));
        $this->logActivity('category.updated', 'Kategori #' . $id . ' diperbarui');
        flash('success', 'Kategori berhasil diperbarui.');
        $this->redirect('/admin/categories');
    }

    public function destroy(array $params): void
    {
        $id = (int) $params['id'];
        if (!(new CategoryRepository())->delete($id)) {
            flash('error', 'Kategori masih digunakan oleh event sehingga tidak dapat dihapus.');
            $this->redirect('/admin/categories');
        }
        $this->logActivity('category.deleted', 'Kategori #' . $id . ' dihapus');
        flash('success', 'Kategori berhasil dihapus.');
        $this->redirect('/admin/categories');
    }

    private function slugify(string $value): string
    {
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $value) ?? '', '-'));
        return $slug !== '' ? $slug : 'kategori-' . strtolower(bin2hex(random_bytes(2)));
    }
}
