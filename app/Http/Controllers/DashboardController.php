<?php

namespace App\Http\Controllers;

use App\Models\ActivityEntry;
use App\Models\LicenseApplication;
use App\Models\Product;
use App\Models\ProductRestorationRequest;
use App\Models\User;
use App\Models\UserReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            return view('dashboard', [
                'licenses' => LicenseApplication::with('user')->latest()->get(),
                'reports' => UserReport::with(['product', 'reporter'])->latest()->get(),
                'accounts' => User::withCount(['products', 'licenseApplications'])->latest()->get(),
                'products' => Product::with(['user', 'restorationTermsAuthor', 'restorationRequests'])->latest()->get(),
                'restorationRequests' => ProductRestorationRequest::with(['product.user', 'reviewer'])->latest()->get(),
                'activities' => ActivityEntry::with('user')->latest()->limit(20)->get(),
                'metrics' => [
                    'pendingLicenses' => LicenseApplication::where('status', 'pending')->count(),
                    'pendingReports' => UserReport::where('status', 'pending')->count(),
                    'pendingRestorationRequests' => ProductRestorationRequest::where('status', 'pending')->count(),
                    'licensedSellers' => LicenseApplication::where('status', 'approved')->distinct('user_id')->count('user_id'),
                    'visitors' => User::where('role', 'visitor')->count(),
                    'products' => Product::where('status', 'published')->count(),
                ],
            ]);
        }

        return view('dashboard', [
            'application' => $user->licenseApplications()->latest()->first(),
            'products' => $user->products()->with('restorationRequests')->latest()->get(),
            'reports' => UserReport::where('reporter_id', $user->id)->with('product')->latest()->get(),
            'catalogProducts' => Product::query()
                ->publiclyVisible()
                ->with('user')
                ->when($request->filled('q'), function ($query) use ($request): void {
                    $search = trim((string) $request->query('q'));
                    $query->where(function ($query) use ($search): void {
                        $query->where('store_name', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('category', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->paginate(9)
                ->withQueryString(),
            'catalogSearch' => trim((string) $request->query('q', '')),
        ]);
    }

    public function showLicenseApplication(Request $request): View
    {
        $user = $request->user();

        abort_if($user->isAdmin(), 403);

        return view('license', [
            'application' => $user->licenseApplications()->latest()->first(),
        ]);
    }

    public function submitLicense(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->isAdmin() || $user->hasActiveLicense(), 403);
        abort_if($user->licenseApplications()->where('status', 'pending')->exists(), 422, 'Pengajuan Anda masih menunggu verifikasi.');
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:120'],
            'categories' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $user->licenseApplications()->create($data);
        ActivityEntry::create([
            'user_id' => $user->id,
            'type' => 'info',
            'message' => 'Pengajuan lisensi baru untuk usaha "'.$data['business_name'].'".',
        ]);

        return redirect()->route('licenses.index')->with('success', 'Pengajuan lisensi berhasil dikirim dan menunggu verifikasi admin.');
    }

    public function approveLicense(Request $request, LicenseApplication $licenseApplication): RedirectResponse
    {
        abort_unless($licenseApplication->status === 'pending', 422, 'Pengajuan ini sudah ditinjau.');
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:1000']]);
        $licenseApplication->update([
            'status' => 'approved',
            'license_number' => 'TEFA-LIC-'.now()->format('Y').'-'.Str::upper(Str::random(6)),
            'admin_note' => $data['admin_note'] ?? null,
            'reviewed_at' => now(),
        ]);
        $licenseApplication->user()->update(['role' => 'seller']);
        $this->logAdminActivity('Lisensi '.$licenseApplication->license_number.' diterbitkan untuk '.$licenseApplication->user->name.'.', 'info');

        return back()->with('success', 'Lisensi pedagang berhasil diterbitkan.');
    }

    public function rejectLicense(Request $request, LicenseApplication $licenseApplication): RedirectResponse
    {
        abort_unless($licenseApplication->status === 'pending', 422, 'Pengajuan ini sudah ditinjau.');
        $data = $request->validate(['admin_note' => ['required', 'string', 'max:1000']]);
        $licenseApplication->update([...$data, 'status' => 'rejected', 'reviewed_at' => now()]);
        $this->logAdminActivity('Pengajuan lisensi untuk '.$licenseApplication->business_name.' ditolak.', 'warning');

        return back()->with('success', 'Pengajuan lisensi ditolak dan pemohon akan melihat catatan admin.');
    }

    public function revokeLicense(LicenseApplication $licenseApplication): RedirectResponse
    {
        DB::transaction(function () use ($licenseApplication): void {
            $user = User::query()->lockForUpdate()->findOrFail($licenseApplication->user_id);
            $lockedApplication = $user->licenseApplications()
                ->lockForUpdate()
                ->findOrFail($licenseApplication->getKey());

            abort_unless($lockedApplication->status === 'approved', 422, 'Lisensi ini tidak sedang aktif.');

            $lockedApplication->update(['status' => 'revoked', 'reviewed_at' => now()]);
            $user->update(['role' => 'visitor']);
            $user->products()->where('status', 'published')->update([
                'status' => 'hidden',
            ]);
            $this->logAdminActivity('Lisensi pedagang '.$lockedApplication->license_number.' dicabut.', 'important');
        });

        return back()->with('success', 'Lisensi dicabut dan katalog pedagang dinonaktifkan.');
    }

    public function reviewReport(UserReport $userReport): RedirectResponse
    {
        abort_unless($userReport->status === 'pending', 422, 'Laporan ini sudah ditinjau.');
        $userReport->update(['status' => 'reviewed', 'reviewed_at' => now()]);
        $this->logAdminActivity('Laporan untuk produk "'.($userReport->product?->name ?? 'dihapus').'" telah ditinjau.', 'info');

        return back()->with('success', 'Laporan ditandai telah ditinjau.');
    }

    public function dismissReport(UserReport $userReport): RedirectResponse
    {
        abort_unless($userReport->status === 'pending', 422, 'Laporan ini sudah ditinjau.');
        $userReport->update(['status' => 'dismissed', 'reviewed_at' => now()]);
        $this->logAdminActivity('Laporan pengguna ditolak setelah peninjauan.', 'info');

        return back()->with('success', 'Laporan ditolak.');
    }

    public function removeReportedProduct(UserReport $userReport): RedirectResponse
    {
        abort_unless($userReport->status === 'pending' && $userReport->product, 422, 'Laporan atau produk tidak tersedia.');
        $userReport->product->update([
            'status' => 'hidden',
        ]);
        $userReport->update(['status' => 'reviewed', 'reviewed_at' => now()]);
        $this->logAdminActivity('Katalog "'.$userReport->product->name.'" diturunkan setelah laporan pengguna.', 'important');

        return back()->with('success', 'Produk dihapus dari katalog publik.');
    }

    public function removeProduct(Product $product): RedirectResponse
    {
        abort_unless($product->status === 'published', 422, 'Produk sudah tidak tayang.');

        $product->update([
            'status' => 'hidden',
        ]);
        $this->logAdminActivity('Produk "'.$product->name.'" dihapus dari katalog publik oleh admin.', 'important');

        return back()->with('success', 'Produk dihapus dari katalog publik.');
    }

    public function approveRestorationRequest(Request $request, ProductRestorationRequest $productRestorationRequest): RedirectResponse
    {
        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $sellerId = Product::query()->whereKey($productRestorationRequest->product_id)->value('user_id');

        abort_if($sellerId === null, 404);

        DB::transaction(function () use ($data, $productRestorationRequest, $sellerId): void {
            $seller = User::query()->lockForUpdate()->findOrFail($sellerId);
            $product = Product::query()
                ->where('user_id', $seller->getKey())
                ->lockForUpdate()
                ->findOrFail($productRestorationRequest->product_id);
            $lockedRequest = ProductRestorationRequest::query()
                ->where('product_id', $product->getKey())
                ->lockForUpdate()
                ->findOrFail($productRestorationRequest->getKey());

            abort_unless($lockedRequest->status === 'pending', 422, 'Pengajuan pemulihan ini sudah diproses.');
            abort_unless($product->status === 'hidden', 422, 'Produk ini tidak lagi menunggu pemulihan.');
            abort_unless($seller->isVerifiedSeller(), 422, 'Pedagang harus memiliki lisensi aktif sebelum produk dapat dipulihkan.');

            $lockedRequest->update([
                'status' => 'approved',
                'admin_note' => $data['admin_note'] ?? null,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
            $product->update(['status' => 'published']);
            $this->logAdminActivity('Pengajuan pemulihan katalog untuk produk "'.$product->name.'" disetujui dan produk ditayangkan kembali.', 'info');
        });

        return redirect()->to(route('dashboard').'#katalog-admin')
            ->with('success', 'Pengajuan disetujui dan produk kembali ditayangkan.');
    }

    public function rejectRestorationRequest(Request $request, ProductRestorationRequest $productRestorationRequest): RedirectResponse
    {
        $data = $request->validate([
            'admin_note' => ['required', 'string', 'max:1000'],
        ]);
        $sellerId = Product::query()->whereKey($productRestorationRequest->product_id)->value('user_id');

        abort_if($sellerId === null, 404);

        DB::transaction(function () use ($data, $productRestorationRequest, $sellerId): void {
            $seller = User::query()->lockForUpdate()->findOrFail($sellerId);
            $product = Product::query()
                ->where('user_id', $seller->getKey())
                ->lockForUpdate()
                ->findOrFail($productRestorationRequest->product_id);
            $lockedRequest = ProductRestorationRequest::query()
                ->where('product_id', $product->getKey())
                ->lockForUpdate()
                ->findOrFail($productRestorationRequest->getKey());

            abort_unless($lockedRequest->status === 'pending', 422, 'Pengajuan pemulihan ini sudah diproses.');
            abort_unless($product->status === 'hidden', 422, 'Produk ini tidak lagi menunggu pemulihan.');

            $lockedRequest->update([
                'status' => 'rejected',
                'admin_note' => $data['admin_note'],
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);
            $this->logAdminActivity('Pengajuan pemulihan katalog untuk produk "'.$product->name.'" ditolak.', 'warning');
        });

        return back()->with('success', 'Pengajuan pemulihan ditolak. Produk tetap tersembunyi.');
    }

    public function setProductRestorationTerms(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'restoration_terms' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($data, $product): void {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->getKey());

            abort_unless($lockedProduct->status === 'hidden', 422, 'Syarat pemulihan hanya dapat ditulis untuk produk yang disembunyikan.');
            abort_if(
                $lockedProduct->restorationRequests()->where('status', 'pending')->exists(),
                422,
                'Selesaikan peninjauan pengajuan pemulihan sebelum mengubah syarat.'
            );

            $lockedProduct->update([
                'restoration_terms' => $data['restoration_terms'],
                'restoration_terms_updated_by' => auth()->id(),
                'restoration_terms_updated_at' => now(),
            ]);
            $this->logAdminActivity('Admin menulis atau memperbarui syarat pemulihan untuk produk "'.$lockedProduct->name.'".', 'info');
        });

        return back()->with('success', 'Syarat pemulihan berhasil dikirim kepada pedagang.');
    }

    private function logAdminActivity(string $message, string $type): void
    {
        ActivityEntry::create(['user_id' => auth()->id(), 'type' => $type, 'message' => $message]);
    }
}
