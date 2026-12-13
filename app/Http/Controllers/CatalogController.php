<?php

namespace App\Http\Controllers;

use App\Models\ActivityEntry;
use App\Models\Product;
use App\Models\ProductRestorationRequest;
use App\Models\User;
use App\Models\UserReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $products = Product::query()
            ->publiclyVisible()
            ->with('user')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('store_name', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return view('catalog.index', [
            'products' => $products,
            'search' => $search,
            'categories' => Product::publiclyVisible()->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless(
            auth()->id() === $product->user_id
                || auth()->user()?->isAdmin()
                || Product::publiclyVisible()->whereKey($product->getKey())->exists(),
            404
        );

        return view('catalog.show', ['product' => $product->load('user')]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->isVerifiedSeller(), 403, 'Produk hanya dapat dipublikasikan oleh pedagang berlisensi.');

        if ($user->products()->exists()) {
            return back()->withErrors(['catalog' => 'Anda sudah memasang katalog. Setiap pedagang hanya dapat memasang satu katalog.']);
        }

        $data = $request->validate($this->productRules());
        $images = [];

        try {
            foreach ($request->file('images', []) as $image) {
                $imagePath = $image->store('products', 'public');

                if (! is_string($imagePath) || $imagePath === '') {
                    throw new RuntimeException('Foto produk gagal disimpan. Silakan coba lagi.');
                }

                $images[] = $imagePath;
            }

            $product = DB::transaction(function () use ($user, $data, $images): ?Product {
                $lockedUser = $user->newQuery()->lockForUpdate()->findOrFail($user->getKey());

                abort_unless($lockedUser->isVerifiedSeller(), 403, 'Produk hanya dapat dipublikasikan oleh pedagang berlisensi.');

                if ($lockedUser->products()->exists()) {
                    return null;
                }

                $product = $lockedUser->products()->create([
                    ...$data,
                    'images' => $images,
                    'status' => 'published',
                ]);
                ActivityEntry::create([
                    'user_id' => $lockedUser->id,
                    'type' => 'info',
                    'message' => 'Produk "'.$product->name.'" dipublikasikan di Katalog TEFA.',
                ]);

                return $product;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($images);

            throw $exception;
        }

        if ($product === null) {
            Storage::disk('public')->delete($images);

            return back()->withErrors(['catalog' => 'Anda sudah memasang katalog. Setiap pedagang hanya dapat memasang satu katalog.']);
        }

        return redirect()->route('dashboard')->with('success', 'Katalog toko berhasil dipublikasikan.');
    }

    public function editProduct(Request $request, Product $product): View
    {
        $seller = $request->user();

        abort_unless($seller->isVerifiedSeller(), 403, 'Hanya pedagang dengan lisensi aktif yang dapat mengedit katalog.');

        $product = $seller->products()->with('restorationRequests')->findOrFail($product->getKey());

        abort_if(
            $product->restorationRequests->first()?->status === 'pending',
            422,
            'Katalog tidak dapat diedit selama pengajuan pemulihan sedang ditinjau.'
        );

        return view('catalog.edit', ['product' => $product]);
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->isVerifiedSeller(), 403, 'Hanya pedagang dengan lisensi aktif yang dapat mengedit katalog.');

        $data = $request->validate($this->productRules());
        $newImages = [];

        try {
            foreach ($request->file('images', []) as $image) {
                $imagePath = $image->store('products', 'public');

                if (! is_string($imagePath) || $imagePath === '') {
                    throw new RuntimeException('Foto produk gagal disimpan. Silakan coba lagi.');
                }

                $newImages[] = $imagePath;
            }

            $oldImages = DB::transaction(function () use ($data, $newImages, $product, $user): array {
                $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());

                abort_unless($lockedUser->isVerifiedSeller(), 403, 'Hanya pedagang dengan lisensi aktif yang dapat mengedit katalog.');

                $lockedProduct = $lockedUser->products()
                    ->lockForUpdate()
                    ->findOrFail($product->getKey());

                abort_if(
                    $lockedProduct->restorationRequests()->where('status', 'pending')->exists(),
                    422,
                    'Katalog tidak dapat diedit selama pengajuan pemulihan sedang ditinjau.'
                );

                $oldImages = $lockedProduct->images ?? [];
                $lockedProduct->update([
                    ...$data,
                    'images' => $newImages !== [] ? $newImages : $oldImages,
                ]);
                ActivityEntry::create([
                    'user_id' => $lockedUser->id,
                    'type' => 'info',
                    'message' => 'Pedagang memperbarui katalog produk "'.$lockedProduct->name.'".',
                ]);

                return $oldImages;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($newImages);

            throw $exception;
        }

        if ($newImages !== []) {
            Storage::disk('public')->delete($oldImages);
        }

        return redirect()->route('dashboard')->with('success', 'Perubahan katalog berhasil disimpan.');
    }

    public function storeRestorationRequest(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user->isVerifiedSeller(), 403, 'Hanya pedagang dengan lisensi aktif yang dapat mengajukan pemulihan katalog.');
        $data = $request->validate([
            'request_letter' => ['required', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($user, $product, $data): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());

            abort_unless($lockedUser->isVerifiedSeller(), 403, 'Hanya pedagang dengan lisensi aktif yang dapat mengajukan pemulihan katalog.');

            $lockedProduct = Product::query()
                ->where('user_id', $lockedUser->getKey())
                ->lockForUpdate()
                ->findOrFail($product->getKey());

            abort_unless($lockedProduct->status === 'hidden', 422, 'Hanya katalog yang disembunyikan yang dapat diajukan untuk pemulihan.');
            abort_unless(
                is_string($lockedProduct->restoration_terms) && trim($lockedProduct->restoration_terms) !== '',
                422,
                'Admin belum menulis syarat pemulihan untuk produk ini.'
            );

            abort_if(
                $lockedProduct->restorationRequests()->where('status', 'pending')->exists(),
                422,
                'Pengajuan pemulihan katalog ini masih menunggu keputusan admin.'
            );

            ProductRestorationRequest::create([
                'product_id' => $lockedProduct->id,
                'request_letter' => $data['request_letter'],
                'restoration_terms' => $lockedProduct->restoration_terms,
                'status' => 'pending',
            ]);
            ActivityEntry::create([
                'user_id' => $lockedUser->id,
                'type' => 'info',
                'message' => 'Pedagang mengajukan pemulihan katalog untuk produk "'.$lockedProduct->name.'".',
            ]);
        });

        return redirect()->route('dashboard')->with('success', 'Surat pengajuan pemulihan berhasil dikirim. Produk tetap tersembunyi sampai admin memutuskan.');
    }

    public function report(Request $request, Product $product): RedirectResponse
    {
        abort_unless(Product::publiclyVisible()->whereKey($product->getKey())->exists(), 404);
        abort_if($product->user_id === $request->user()->id, 403, 'Anda tidak dapat melaporkan produk sendiri.');
        $data = $request->validate([
            'reason' => ['required', 'string', 'in:Informasi tidak akurat,Produk terlarang,Produk ilegal atau berbahaya,Kontak mencurigakan,Lainnya'],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        $duplicate = UserReport::where('product_id', $product->id)
            ->where('reporter_id', $request->user()->id)
            ->where('status', 'pending')
            ->exists();
        if ($duplicate) {
            return back()->withErrors(['report' => 'Laporan untuk produk ini sudah dikirim dan sedang ditinjau.']);
        }

        UserReport::create([...$data, 'product_id' => $product->id, 'reporter_id' => $request->user()->id]);
        ActivityEntry::create([
            'user_id' => $request->user()->id,
            'type' => 'warning',
            'message' => 'Laporan baru untuk produk "'.$product->name.'".',
        ]);

        return back()->with('success', 'Terima kasih. Laporan Anda akan ditinjau oleh admin.');
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function productRules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'price_unit' => ['nullable', 'string', 'max:40'],
            'address' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
