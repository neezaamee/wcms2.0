<?php

namespace App\Http\Controllers;

use App\Models\Challan;
use App\Models\MedicalRequest;
use App\Models\Payment;
use App\Models\PaymentAuditLog;
use App\Services\BankService;
use App\Services\CitizenNotificationDispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentReconciliationController extends Controller
{
    public function index(Request $request)
    {
        return view('app.payments.reconciliation', array_merge(
            $this->buildDashboardPayload($request),
            ['csvReport' => null]
        ));
    }

    public function reconcileCsv(Request $request)
    {
        $request->validate([
            'settlement_file' => 'required|file|mimes:csv,txt|max:5120',
            'auto_sync' => 'nullable|boolean',
        ]);

        $autoSync = $request->boolean('auto_sync') && $request->user()->hasRole(['super_admin', 'accountant']);
        $rows = $this->parseSettlementCsv($request->file('settlement_file')->getRealPath());

        $summary = [
            'total_rows' => 0,
            'matched' => 0,
            'missing_locally' => 0,
            'reconciled_now' => 0,
            'amount_mismatch' => 0,
            'not_found' => 0,
        ];
        $items = [];

        foreach ($rows as $row) {
            $rawPsid = preg_replace('/\D/', '', (string) ($row['psid'] ?? ''));
            if ($rawPsid === '') {
                continue;
            }

            $summary['total_rows']++;
            $txnId = trim((string) ($row['transaction_id'] ?: ('1LINK-REC-' . strtoupper(substr(md5($rawPsid . microtime()), 0, 8)))));
            $paidAmount = (float) ($row['amount'] ?? 0);

            $normalized = BankService::normalizePsid($rawPsid);
            $candidates = array_values(array_unique(array_merge(
                [$rawPsid, $normalized],
                array_map(fn (string $p) => $p . $normalized, BankService::getAllBankPrefixes())
            )));

            $challan = Challan::whereIn('psid', $candidates)->first();
            $medical = $challan ? null : MedicalRequest::withoutGlobalScope('jurisdiction')->whereIn('psid', $candidates)->first();
            $target = $challan ?? $medical;

            if (! $target) {
                $summary['not_found']++;
                $items[] = [
                    'psid' => $rawPsid,
                    'transaction_id' => $txnId,
                    'bank_amount' => $paidAmount,
                    'local_amount' => null,
                    'entity' => 'Unknown',
                    'outcome' => 'not_found',
                ];
                continue;
            }

            $expectedAmount = (float) ($challan ? $challan->fine_amount : $medical->amount);
            $entityLabel = $challan ? "Challan #{$challan->id}" : "Medical #{$medical->id}";

            if (abs($paidAmount - $expectedAmount) > 0.01) {
                $summary['amount_mismatch']++;
                $items[] = [
                    'psid' => $target->psid,
                    'transaction_id' => $txnId,
                    'bank_amount' => $paidAmount,
                    'local_amount' => $expectedAmount,
                    'entity' => $entityLabel,
                    'outcome' => 'amount_mismatch',
                ];
                continue;
            }

            if ($target->payment_status === 'paid') {
                $summary['matched']++;
                $items[] = [
                    'psid' => $target->psid,
                    'transaction_id' => $txnId,
                    'bank_amount' => $paidAmount,
                    'local_amount' => $expectedAmount,
                    'entity' => $entityLabel,
                    'outcome' => 'matched',
                ];
                continue;
            }

            if ($autoSync) {
                DB::transaction(function () use ($challan, $medical, $target, $normalized, $paidAmount, $txnId, $request) {
                    if ($challan) {
                        $challan->update([
                            'payment_status' => 'paid',
                            'status' => 'paid',
                            'transaction_id' => $txnId,
                        ]);
                    } else {
                        $medical->update(['payment_status' => 'paid']);
                    }

                    $payment = Payment::create([
                        'medical_request_id' => $medical?->id,
                        'challan_id' => $challan?->id,
                        'psid' => $target->psid,
                        'amount' => $paidAmount,
                        'transaction_id' => $txnId,
                        'payment_method' => 'bank_transfer',
                        'status' => 'success',
                        'payment_gateway_response' => ['source' => '1link_csv_reconciliation'],
                        'paid_at' => now(),
                    ]);

                    PaymentAuditLog::create([
                        'payment_id' => $payment->id,
                        'user_id' => $request->user()->id,
                        'action' => 'reconcile',
                        'old_status' => 'U',
                        'new_status' => 'P',
                        'reason' => "{$normalized}: Reconciled via 1Link settlement CSV (Txn {$txnId})",
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'metadata' => ['psid' => $target->psid, 'transaction_id' => $txnId],
                    ]);

                    CitizenNotificationDispatcher::notifyPaymentConfirmed($payment, $medical, $challan);
                });

                $summary['reconciled_now']++;
                $items[] = [
                    'psid' => $target->psid,
                    'transaction_id' => $txnId,
                    'bank_amount' => $paidAmount,
                    'local_amount' => $expectedAmount,
                    'entity' => $entityLabel,
                    'outcome' => 'reconciled_now',
                ];
            } else {
                $summary['missing_locally']++;
                $items[] = [
                    'psid' => $target->psid,
                    'transaction_id' => $txnId,
                    'bank_amount' => $paidAmount,
                    'local_amount' => $expectedAmount,
                    'entity' => $entityLabel,
                    'outcome' => 'missing_locally',
                ];
            }
        }

        return view('app.payments.reconciliation', array_merge(
            $this->buildDashboardPayload($request),
            [
                'csvReport' => [
                    'auto_sync' => $autoSync,
                    'summary' => $summary,
                    'items' => $items,
                ],
            ]
        ));
    }

    protected function buildDashboardPayload(Request $request): array
    {
        $today = today();

        $inquiriesToday = PaymentAuditLog::whereIn('action', ['inquiry', 'inquiry_1link'])
            ->whereDate('created_at', $today)
            ->count();
        $inquiriesTotal = PaymentAuditLog::whereIn('action', ['inquiry', 'inquiry_1link'])->count();

        $callbacksToday = PaymentAuditLog::whereIn('action', ['payment', 'payment_1link'])
            ->whereDate('created_at', $today)
            ->count();
        $callbacksTotal = PaymentAuditLog::whereIn('action', ['payment', 'payment_1link'])->count();

        $reconciledTotal = PaymentAuditLog::where('action', 'reconcile')->count();

        $discrepancyCount = Payment::withoutGlobalScope('jurisdiction')
            ->where('status', 'success')
            ->where(function ($q) {
                $q->whereHas('medicalRequest', fn ($mq) => $mq->withoutGlobalScope('jurisdiction')->where('payment_status', 'unpaid'))
                  ->orWhereHas('challan', fn ($cq) => $cq->where('payment_status', 'unpaid'));
            })
            ->count();

        $logsQuery = PaymentAuditLog::with(['payment', 'user'])->latest();

        if ($request->filled('action')) {
            $logsQuery->where('action', $request->query('action'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $logsQuery->where(function ($q) use ($search) {
                $q->where('reason', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        return [
            'inquiriesToday' => $inquiriesToday,
            'inquiriesTotal' => $inquiriesTotal,
            'callbacksToday' => $callbacksToday,
            'callbacksTotal' => $callbacksTotal,
            'reconciledTotal' => $reconciledTotal,
            'discrepancyCount' => $discrepancyCount,
            'auditLogs' => $logsQuery->paginate(15)->withQueryString(),
        ];
    }

    /**
     * Parse 1Link settlement CSV supporting header-mapped or positional (psid, transaction_id, amount) columns.
     *
     * @return array<int, array{psid: string, transaction_id: string, amount: float}>
     */
    protected function parseSettlementCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            return [];
        }

        $rows = [];
        $headerMap = null;
        $lineIndex = 0;

        while (($cols = fgetcsv($handle)) !== false) {
            if (empty(array_filter($cols, fn ($v) => trim((string) $v) !== ''))) {
                continue;
            }

            if ($lineIndex === 0) {
                $lineIndex++;
                $lower = array_map(fn ($c) => strtolower(trim((string) $c)), $cols);
                if (in_array('psid', $lower, true) || in_array('consumer_number', $lower, true)) {
                    $headerMap = [
                        'psid' => array_search('consumer_number', $lower, true) !== false
                            ? array_search('consumer_number', $lower, true)
                            : array_search('psid', $lower, true),
                        'transaction_id' => array_search('transaction_id', $lower, true) !== false
                            ? array_search('transaction_id', $lower, true)
                            : (array_search('stan', $lower, true) !== false ? array_search('stan', $lower, true) : 1),
                        'amount' => array_search('amount_paid', $lower, true) !== false
                            ? array_search('amount_paid', $lower, true)
                            : (array_search('amount', $lower, true) !== false ? array_search('amount', $lower, true) : 2),
                    ];
                    continue;
                }
            }

            $psidIdx = $headerMap['psid'] ?? 0;
            $txnIdx = $headerMap['transaction_id'] ?? 1;
            $amtIdx = $headerMap['amount'] ?? 2;

            $rows[] = [
                'psid' => trim((string) ($cols[$psidIdx] ?? '')),
                'transaction_id' => trim((string) ($cols[$txnIdx] ?? '')),
                'amount' => (float) preg_replace('/[^\d.]/', '', (string) ($cols[$amtIdx] ?? '0')),
            ];
            $lineIndex++;
        }

        fclose($handle);

        return $rows;
    }
}
