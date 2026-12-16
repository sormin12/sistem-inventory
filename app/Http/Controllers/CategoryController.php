<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\LogsAudit;
use App\Http\Requests\Categories\StoreCategoryRequest;
use App\Http\Requests\Categories\UpdateCategoryRequest;
use App\Models\AuditLog;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CategoryController extends Controller
{
    use LogsAudit;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $parentFilter = trim((string) $request->query('parent_id', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $query = Category::query()
            ->with('parent')
            ->withCount(['children', 'items']);

        if ($search !== '') {
            $like = $this->likeOperator();
            $term = '%'.$search.'%';
            $query->where(function ($q) use ($like, $term): void {
                $q->where('code', $like, $term)
                    ->orWhere('name', $like, $term);
            });
        }

        if ($parentFilter === 'root') {
            $query->whereNull('parent_id');
        } elseif ($parentFilter !== '') {
            $query->where('parent_id', (int) $parentFilter);
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $categories = $query->orderBy('code')->paginate(12)->withQueryString();
        $parentOptions = Category::query()->whereNull('parent_id')->orderBy('name')->get();

        return view('categories.index', [
            'categories' => $categories,
            'parentOptions' => $parentOptions,
            'search' => $search,
            'parentFilter' => $parentFilter,
            'statusFilter' => $statusFilter,
            'totalCategories' => Category::query()->count(),
            'activeCategories' => Category::query()->where('is_active', true)->count(),
        ]);
    }

    public function create(): View
    {
        $parentOptions = Category::query()->where('is_active', true)->orderBy('name')->get();

        return view('categories.create', [
            'parentOptions' => $parentOptions,
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $category = DB::transaction(function () use ($validated, $request): Category {
            $created = Category::query()->create([
                'parent_id' => ! empty($validated['parent_id']) ? (int) $validated['parent_id'] : null,
                'code' => strtoupper(trim($validated['code'])),
                'name' => trim($validated['name']),
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            $this->recordAudit($request, AuditLog::ACTION_CREATE, 'categories', $created->id, null, [
                'parent_id' => $created->parent_id,
                'code' => $created->code,
                'name' => $created->name,
                'is_active' => $created->is_active,
            ]);

            return $created;
        });

        return redirect()
            ->route('categories.index')
            ->with('success', "Kategori {$category->name} ({$category->code}) berhasil ditambahkan.");
    }

    public function edit(Category $category): View
    {
        $excludedIds = $this->collectDescendantIds($category);
        $excludedIds[] = $category->id;

        $parentOptions = Category::query()
            ->whereNotIn('id', $excludedIds)
            ->orderBy('name')
            ->get();

        return view('categories.edit', [
            'category' => $category,
            'parentOptions' => $parentOptions,
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $validated = $request->validated();
        $parentId = ! empty($validated['parent_id']) ? (int) $validated['parent_id'] : null;

        if ($parentId !== null && in_array($parentId, $this->collectDescendantIds($category), true)) {
            return back()
                ->withInput()
                ->withErrors(['parent_id' => 'Tidak dapat memilih sub-kategori sebagai induk untuk menghindari siklus hierarki.']);
        }

        DB::transaction(function () use ($validated, $category, $parentId, $request): void {
            $oldValues = [
                'parent_id' => $category->parent_id,
                'code' => $category->code,
                'name' => $category->name,
                'is_active' => $category->is_active,
            ];

            $category->update([
                'parent_id' => $parentId,
                'code' => strtoupper(trim($validated['code'])),
                'name' => trim($validated['name']),
                'is_active' => (bool) ($validated['is_active'] ?? false),
            ]);

            $this->recordAudit($request, AuditLog::ACTION_UPDATE, 'categories', $category->id, $oldValues, [
                'parent_id' => $category->parent_id,
                'code' => $category->code,
                'name' => $category->name,
                'is_active' => $category->is_active,
            ]);
        });

        return redirect()
            ->route('categories.index')
            ->with('success', "Kategori {$category->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, Category $category): RedirectResponse
    {
        $oldStatus = $category->is_active;
        $newStatus = ! $oldStatus;

        DB::transaction(function () use ($category, $oldStatus, $newStatus, $request): void {
            $category->update(['is_active' => $newStatus]);

            $this->recordAudit($request, AuditLog::ACTION_UPDATE, 'categories', $category->id, [
                'is_active' => $oldStatus,
            ], [
                'is_active' => $newStatus,
            ]);
        });

        $label = $newStatus ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('categories.index')
            ->with('success', "Kategori {$category->name} berhasil {$label}.");
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        if ($category->children()->exists()) {
            return redirect()
                ->route('categories.index')
                ->with('error', "Kategori {$category->name} masih memiliki sub-kategori. Hapus atau pindahkan sub-kategori terlebih dahulu.");
        }

        if ($category->items()->exists()) {
            return redirect()
                ->route('categories.index')
                ->with('error', "Kategori {$category->name} masih terhubung dengan data barang. Nonaktifkan statusnya saja bila tidak dipakai lagi.");
        }

        DB::transaction(function () use ($category, $request): void {
            $oldValues = [
                'code' => $category->code,
                'name' => $category->name,
                'parent_id' => $category->parent_id,
            ];

            $category->update(['is_active' => false]);
            $category->delete();

            $this->recordAudit($request, AuditLog::ACTION_DELETE, 'categories', $category->id, $oldValues);
        });

        return redirect()
            ->route('categories.index')
            ->with('success', "Kategori {$category->name} berhasil dihapus.");
    }

    /**
     * Collect all descendant IDs of a category to prevent circular parent references.
     *
     * @return list<int>
     */
    private function collectDescendantIds(Category $category): array
    {
        $descendants = [];
        $queue = [$category->id];

        while ($queue !== []) {
            $childIds = Category::query()
                ->whereIn('parent_id', $queue)
                ->pluck('id')
                ->all();

            $newIds = array_values(array_diff($childIds, $descendants));
            if ($newIds === []) {
                break;
            }

            $descendants = array_merge($descendants, $newIds);
            $queue = $newIds;
        }

        return $descendants;
    }
}
