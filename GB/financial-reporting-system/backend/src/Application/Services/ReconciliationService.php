<?php

declare(strict_types=1);

namespace App\Application\Services;

final class ReconciliationService
{
    private $movements;
    private $journalEntries;

    public function __construct(MovementService $movements, JournalEntryService $journalEntries)
    {
        $this->movements = $movements;
        $this->journalEntries = $journalEntries;
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(int $analysisCaseId): array
    {
        $movements = $this->movements->listByAnalysisCase($analysisCaseId);
        $trialBalance = $this->journalEntries->trialBalance($analysisCaseId);

        $postedMovements = array_values(array_filter($movements, function (array $movement): bool {
            return ($movement['movement_status'] ?? '') === 'posted';
        }));
        $pendingMovements = array_values(array_filter($movements, function (array $movement): bool {
            return in_array(($movement['movement_status'] ?? ''), ['draft', 'approved'], true);
        }));

        $cashBalance = $this->balanceByCodePrefix($trialBalance, '1101');
        $receivableBalance = $this->balanceByCodePrefix($trialBalance, '1102');
        $supplierBalance = $this->balanceByCodePrefix($trialBalance, '2101');
        $inventoryBalance = $this->balanceByCodePrefix($trialBalance, '1201');

        return [
            'analysis_case_id' => $analysisCaseId,
            'cash' => [
                'posted_movements' => count(array_filter($postedMovements, function (array $movement): bool {
                    return in_array(($movement['movement_type'] ?? ''), ['sale', 'collection', 'payment'], true);
                })),
                'pending_movements' => count(array_filter($pendingMovements, function (array $movement): bool {
                    return in_array(($movement['movement_type'] ?? ''), ['sale', 'collection', 'payment'], true);
                })),
                'balance' => $cashBalance,
            ],
            'customers' => [
                'posted_movements' => count(array_filter($postedMovements, function (array $movement): bool {
                    return in_array(($movement['movement_type'] ?? ''), ['sale', 'collection'], true);
                })),
                'open_balance' => $receivableBalance,
            ],
            'suppliers' => [
                'posted_movements' => count(array_filter($postedMovements, function (array $movement): bool {
                    return in_array(($movement['movement_type'] ?? ''), ['purchase', 'payment'], true);
                })),
                'open_balance' => $supplierBalance,
            ],
            'inventory' => [
                'posted_movements' => count(array_filter($postedMovements, function (array $movement): bool {
                    return in_array(($movement['movement_type'] ?? ''), ['purchase', 'sale'], true);
                })),
                'book_balance' => $inventoryBalance,
            ],
            'exceptions' => [
                'pending_movements' => count($pendingMovements),
                'reversed_movements' => count(array_filter($movements, function (array $movement): bool {
                    return ($movement['movement_status'] ?? '') === 'reversed';
                })),
            ],
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $trialBalance
     */
    private function balanceByCodePrefix(array $trialBalance, string $prefix): float
    {
        $total = 0.0;

        foreach ($trialBalance as $row) {
            $code = (string) ($row['code'] ?? '');
            if (strncmp($code, $prefix, strlen($prefix)) === 0) {
                $total += (float) ($row['balance'] ?? 0);
            }
        }

        return round($total, 2);
    }
}
