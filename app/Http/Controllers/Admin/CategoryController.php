<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * CRUD kategori menu (khusus Koordinator, lihat CategoryPolicy & routes/web.php).
 * Kategori yang masih punya produk tidak bisa dihapus, hanya dinonaktifkan.
 */
class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::withCount('products')->orderBy('urutan')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.create', ['category' => new Category([
            'urutan' => (int) Category::max('urutan') + 1,
            'tampil_di_menu' => true,
            'aktif' => true,
        ])]);
    }

    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());

        return redirect()->route('internal.categories.index')->with('status', "Kategori \"{$category->nama}\" ditambahkan.");
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', ['category' => $category]);
    }

    public function update(SaveCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('internal.categories.index')->with('status', "Kategori \"{$category->nama}\" diperbarui.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        // Termasuk produk yang sudah dihapus: baris produk lama masih merujuk kategori ini.
        $jumlah = $category->products()->withTrashed()->count();

        if ($jumlah > 0) {
            return redirect()->route('internal.categories.index')
                ->withErrors(['hapus' => "Kategori \"{$category->nama}\" masih punya {$jumlah} produk, jadi tidak bisa dihapus. Nonaktifkan saja."]);
        }

        $category->delete();

        return redirect()->route('internal.categories.index')->with('status', "Kategori \"{$category->nama}\" dihapus.");
    }
}
