<?php

namespace App\Http\Controllers;

use App\Models\Deposit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DepositController extends Controller
{
    /**
     * Sham Cash settings loaded from config (a single payment method for now).
     */
    private function shamcashConfig(): array
    {
        return [
            'account_number' => config('shamcash.account_number'),
            'recipient_name' => config('shamcash.recipient_name'),
            'instructions'   => config('shamcash.instructions'),
        ];
    }

    /**
     * Generate a unique reference code for a deposit request.
     */
    private function generateReferenceCode(): string
    {
        do {
            $code = 'DEP-' . strtoupper(bin2hex(random_bytes(4)));
        } while (Deposit::where('reference_code', $code)->exists());

        return $code;
    }

    /**
     * Create a deposit request with status pending (without changing the balance).
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:1',
        ]);

        $deposit = Deposit::create([
            'user_id'        => Auth::id(),
            'amount'         => $data['amount'],
            'reference_code' => $this->generateReferenceCode(),
            'status'         => 'pending',
        ]);

        return response()->json([
            'status'   => true,
            'message'  => 'Deposit request created. Please transfer the amount and submit the transaction number.',
            'data'     => $deposit,
            'shamcash' => $this->shamcashConfig(),
        ], 201);
    }

    /**
     * Submit a Sham Cash transaction number for a deposit request.
     */
    public function submitTransaction(Request $request, int $id)
    {
        $deposit = Deposit::where('id', $id)->where('user_id', Auth::id())->first();

        if (!$deposit) {
            return response()->json([
                'status'  => false,
                'message' => 'Deposit request not found.',
            ], 404);
        }

        if ($deposit->status !== 'pending') {
            return response()->json([
                'status'  => false,
                'message' => 'This request has already been reviewed.',
            ], 400);
        }

        $data = $request->validate([
            'transaction_number' => 'required|string|max:255|unique:deposits,transaction_number',
        ], [
            'transaction_number.unique' => 'This transaction number has already been used.',
        ]);

        $deposit->update(['transaction_number' => $data['transaction_number']]);

        return response()->json([
            'status'  => true,
            'message' => 'Transaction number submitted. Awaiting admin approval.',
            'data'    => $deposit,
        ], 200);
    }

    /**
     * List the current user's deposit requests plus the Sham Cash settings.
     */
    public function myDeposits()
    {
        $deposits = Deposit::where('user_id', Auth::id())->latest()->get();

        return response()->json([
            'status'   => true,
            'data'     => $deposits,
            'shamcash' => $this->shamcashConfig(),
        ], 200);
    }

    /**
     * Admin: list all deposit requests with optional status filtering.
     */
    public function index(Request $request)
    {
        $deposits = Deposit::with(['user:id,name,email', 'reviewer:id,name'])
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data'   => $deposits,
        ], 200);
    }

    /**
     * Admin: approve a deposit and add the amount to the balance (only once).
     */
    public function approve(int $id)
    {
        DB::beginTransaction();
        try {
            $deposit = Deposit::where('id', $id)->lockForUpdate()->first();

            if (!$deposit) {
                DB::rollBack();

                return response()->json([
                    'status'  => false,
                    'message' => 'Deposit request not found.',
                ], 404);
            }

            if ($deposit->status !== 'pending') {
                DB::rollBack();

                return response()->json([
                    'status'  => false,
                    'message' => 'This request has already been reviewed.',
                ], 400);
            }

            $user = User::where('id', $deposit->user_id)->lockForUpdate()->first();
            if ($user) {
                $user->increment('userBalance', $deposit->amount);
            }

            $deposit->status = 'approved';
            $deposit->rejection_reason = null;
            $deposit->reviewed_by = Auth::id();
            $deposit->reviewed_at = now();
            $deposit->save();

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Deposit approved and the amount was added to the user balance.',
                'data'    => $deposit->fresh(),
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Admin: reject a deposit request with a reason.
     */
    public function reject(Request $request, int $id)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        $deposit = Deposit::find($id);

        if (!$deposit) {
            return response()->json([
                'status'  => false,
                'message' => 'Deposit request not found.',
            ], 404);
        }

        if ($deposit->status !== 'pending') {
            return response()->json([
                'status'  => false,
                'message' => 'This request has already been reviewed.',
            ], 400);
        }

        $deposit->update([
            'status'           => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'reviewed_by'      => Auth::id(),
            'reviewed_at'      => now(),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Deposit request rejected.',
            'data'    => $deposit,
        ], 200);
    }
}
