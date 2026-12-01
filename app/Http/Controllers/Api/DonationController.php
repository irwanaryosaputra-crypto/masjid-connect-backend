<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\DonationCampaign;
use Illuminate\Http\Request;
use App\Services\DonationCampaignStatusService;

class DonationController extends Controller
{
    // ==========================================
    // INDEX DONASI
    // ==========================================
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'super_admin') {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin tidak memiliki akses ke data donasi masjid'
            ], 403);
        }

        $donations = Donation::with('campaign')
            ->whereHas('campaign', function ($query) use ($user) {
                $query->where('mosque_id', $user->mosque_id);
            })
            ->orderBy('donated_at', 'desc')
            ->get()
            ->map(function ($donation) {
                $donation->proof_url = $donation->proof
                    ? asset('storage/' . $donation->proof)
                    : null;

                return $donation;
            });

        return response()->json([
            'success' => true,
            'data' => $donations
        ]);
    }


    // ==========================================
    // TAMBAH DONASI / INFAQ
    // ==========================================
    public function store(Request $request, DonationCampaignStatusService $campaignStatus)
    {
        $user = $request->user();

        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin Masjid yang dapat menambahkan donasi'
            ], 403);
        }

        $validated = $request->validate([
            'campaign_id' => 'required|exists:donation_campaigns,id',
            'amount' => 'required|numeric|min:1',
            'donor_name' => 'nullable|string|max:255',
            'is_anonymous' => 'nullable|boolean',
            'payment_method' => 'required|in:cash,qris,transfer',
            'proof' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,pdf|max:5120',
            'donated_at' => 'nullable|date',
            'status' => 'sometimes|in:pending,verified',
        ]);

        $campaign = DonationCampaign::where('id', $validated['campaign_id'])
            ->where('mosque_id', $user->mosque_id)
            ->first();

        if (!$campaign) {
            return response()->json([
                'success' => false,
                'message' => 'Campaign donasi tidak ditemukan atau bukan milik masjid Anda'
            ], 404);
        }
// Perbarui status program berdasarkan total donasi terverifikasi.
$this->syncCampaignStatus($campaign->id);

$campaign->refresh();

// Tolak donasi jika program sudah selesai.
if ($campaign->status !== 'active') {
    return response()->json([
        'success' => false,
        'message' => 'Program donasi sudah selesai atau tidak aktif.'
    ], 422);
}
        // Hitung total donasi yang sudah terverifikasi.
        $totalTerkumpul = Donation::where('campaign_id', $campaign->id)
            ->where('status', 'verified')
            ->sum('amount');

        // Jika target sudah tercapai, tutup program.
if ($totalTerkumpul >= $campaign->target_amount) {
    $this->syncCampaignStatus($campaign->id);

    return response()->json([
        'success' => false,
        'message' => 'Program donasi sudah mencapai target dan tidak menerima donasi baru.'
    ], 422);
}

        if ($campaign->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Program donasi ini sudah tidak aktif.'
            ], 422);
        }

        $proofPath = null;

        if ($request->hasFile('proof')) {
            $proofPath = $request->file('proof')
                ->store('donation-proofs', 'public');
        }

        $donation = Donation::create([
    'campaign_id' => $campaign->id,
    'amount' => $validated['amount'],
    'donor_name' => $validated['donor_name'] ?? null,
    'is_anonymous' => $validated['is_anonymous'] ?? false,
    'payment_method' => $validated['payment_method'],
    'proof' => $proofPath,

    // Gunakan status dari request, default tetap pending
    'status' => $validated['status'] ?? 'pending',

    'donated_at' => $validated['donated_at'] ?? now(),
]);

        return response()->json([
            'success' => true,
            'message' => 'Donasi berhasil ditambahkan dan menunggu verifikasi',
            'data' => $donation
        ], 201);
    }


    // ==========================================
    // UPDATE / VERIFIKASI DONASI
    // ==========================================
    public function update(Request $request, $id, DonationCampaignStatusService $campaignStatus)
    {
        $user = $request->user();

        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin Masjid yang dapat mengubah data donasi.'
            ], 403);
        }

        $donation = Donation::where('id', $id)
            ->whereHas('campaign', function ($query) use ($user) {
                $query->where('mosque_id', $user->mosque_id);
            })
            ->first();

        if (!$donation) {
            return response()->json([
                'success' => false,
                'message' => 'Data donasi tidak ditemukan atau bukan milik masjid Anda.'
            ], 404);
        }

        $validated = $request->validate([
            'campaign_id' => 'required|integer|exists:donation_campaigns,id',
            'amount' => 'required|numeric|min:1',
            'donor_name' => 'required|string|max:255',
            'is_anonymous' => 'nullable|boolean',
            'status' => 'required|in:pending,verified,rejected',
        ]);

        $campaign = DonationCampaign::where('id', $validated['campaign_id'])
            ->where('mosque_id', $user->mosque_id)
            ->first();

        if (!$campaign) {
            return response()->json([
                'success' => false,
                'message' => 'Program donasi tidak ditemukan atau bukan milik masjid Anda.'
            ], 404);
        }

        // Jangan pindahkan donasi ke program lain yang sudah selesai.
        if (
            $campaign->id != $donation->campaign_id &&
            $campaign->status !== 'active'
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat memindahkan donasi ke program yang sudah tidak aktif.'
            ], 422);
        }

        // Simpan ID program lama sebelum data diperbarui.
$oldCampaignId = $donation->campaign_id;

$donation->update([
    'campaign_id' => $campaign->id,
    'amount' => $validated['amount'],
    'donor_name' => $validated['donor_name'],
    'is_anonymous' => $validated['is_anonymous'] ?? false,
    'status' => $validated['status'],
]);

// Hitung ulang status program lama dan program baru.
$this->syncCampaignStatus($oldCampaignId);

if ($oldCampaignId != $campaign->id) {
    $this->syncCampaignStatus($campaign->id);
}

        return response()->json([
            'success' => true,
            'message' => 'Data donasi berhasil diperbarui.',
            'data' => $donation->load('campaign')
        ]);
    }


    // ==========================================
    // OTOMATISASI STATUS CAMPAIGN
    // ==========================================
    private function syncCampaignStatus($campaignId)
    {
        $campaign = DonationCampaign::find($campaignId);

        if (!$campaign) {
            return;
        }

        $totalTerkumpul = Donation::where('campaign_id', $campaign->id)
            ->where('status', 'verified')
            ->sum('amount');

        $target = (float) $campaign->target_amount;

        if ($totalTerkumpul >= $target) {
            $campaign->update([
                'status' => 'completed'
            ]);
        } elseif ($campaign->status === 'completed') {
            // Buka kembali jika total terverifikasi turun di bawah target.
            $campaign->update([
                'status' => 'active'
            ]);
        }
    }


}
